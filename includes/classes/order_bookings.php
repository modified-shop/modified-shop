<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // Every counter an order changes gets a record that keeps its amount and tells its state. The record is
  // written first, then one statement changes the counter and the state together, so a request that ends in
  // between leaves the counter as it was. The class takes no lock, it runs under the lock of its caller.
  class order_bookings {

    // kept in orders_bookings_version: the records of this order are written by this class
    const VERSION = 1;

    const OPEN = 10;
    const WORKING = 20;
    const BOOKED = 30;
    const UNCLEAR = 40;
    const CANCELLED = 50;
    const REVERTED = 70;

    const RESULT_BOOKED = 'booked';
    const RESULT_NOTHING = 'nothing';
    const RESULT_NOT_COVERED = 'not_covered';
    const RESULT_FAILED = 'failed';
    const RESULT_UNCLEAR = 'unclear';
    const RESULT_LOST = 'lost';

    var $orders_id;
    var $classes = array();
    var $booking_id = 0;
    var $unassigned = array();

    function __construct($orders_id) {
      $this->orders_id = (int)$orders_id;

      // t is the row of the counter, {value} the amount of the record; an assignment reads only columns
      // assigned after it, so assignment from left to right and simultaneous assignment give the same
      $this->classes = array(
        'products' => array(
          'table' => TABLE_PRODUCTS,
          'key' => 'products_id',
          'book' => "t.products_quantity = t.products_quantity - {value}",
        ),
        'products_ordered' => array(
          'table' => TABLE_PRODUCTS,
          'key' => 'products_id',
          'book' => "t.products_ordered = t.products_ordered + {value}",
          'active' => (!defined('MODULE_PRODUCTS_PURCHASED_HISTORY_STATUS') || MODULE_PRODUCTS_PURCHASED_HISTORY_STATUS != 'false'),
        ),
        // found by article, option and value as always, the attribute page numbers its rows anew;
        // the record refers to the option line of the order
        'attributes' => array(
          'table' => TABLE_PRODUCTS_ATTRIBUTES,
          'target' => array('products_id', 'options_id', 'options_values_id'),
          'book' => "t.attributes_stock = t.attributes_stock - {value}",
          // an option without stock keeps it as before, its record then holds nothing
          'book_where' => "t.attributes_stock IS NOT NULL",
        ),
        'products_status' => array(
          'table' => TABLE_PRODUCTS,
          'key' => 'products_id',
          'book' => "t.products_status = '0'",
          'book_where' => "t.products_status = '1' AND t.products_quantity < 1",
        ),
        'specials' => array(
          'table' => TABLE_SPECIALS,
          'key' => 'specials_id',
          // specials_sold_out marks a special the checkout switched off
          'book' => "t.specials_sold_out = IF(t.status = '1' AND t.specials_quantity - {value} < 1, '1', t.specials_sold_out),
                     t.status = IF(t.specials_quantity - {value} < 1, '0', t.status),
                     t.specials_quantity = t.specials_quantity - {value}",
          // only a special the checkout switched off comes back on, and only within its dates
          'revert' => "t.status = IF(t.status = '0'
                                     AND t.specials_sold_out = '1'
                                     AND t.specials_quantity + {value} > 0
                                     AND (t.start_date <= now() OR t.start_date IS NULL OR t.start_date = 0)
                                     AND (t.expires_date >= now() OR t.expires_date IS NULL OR t.expires_date = 0), '1', t.status),
                       t.specials_quantity = t.specials_quantity + {value}",
          // quantity 0 means unlimited, an active one stays so; the creation date tells the special from a later one
          // that got its id again
          'revert_where' => "NOT (t.status = '1' AND t.specials_quantity = 0)
                             AND t.specials_date_added <=> {reference_date}",
          'after_revert' => array($this, 'specials_back_on'),
          'legacy' => true,
        ),
        'ot_gv' => array(
          'table' => TABLE_COUPON_GV_CUSTOMER,
          'key' => 'customer_id',
          'book' => "t.amount = t.amount - {value}",
          // only a balance still covering it, so no other checkout spends it twice
          'cover' => "t.amount >= {value}",
          'revert' => "t.amount = t.amount + {value}",
          // only while the order still belongs to the account, a deleted id can belong to a new customer
          'revert_where' => "t.customer_id IN (SELECT customers_id
                                                 FROM ".TABLE_ORDERS."
                                                WHERE orders_id = '".$this->orders_id."')",
          'legacy' => true,
          // a debit without its record could not be given back
          'required' => true,
        ),
        // a redemption is a row of its own
        'ot_coupon' => array(
          'table' => TABLE_COUPON_REDEEM_TRACK,
          'key' => 'coupon_id',
          'row' => 'order_id',
        ),
      );

      // a file here only adds classes to $this->classes, it is read for every instance
      foreach(auto_include(DIR_FS_CATALOG.'includes/extra/modules/order_bookings/','php') as $file) require ($file);
    }


    // once per request: true, false without the columns, null when the check failed; null books as without
    // the columns, while a revert and the readers ask for the state, as a record given back keeps its amount;
    // if the columns are missing after all, their statements fail and give nothing back
    static function available() {
      static $checked = false;
      static $available = null;

      if ($checked === false) {
        $checked = true;
        $bookings_query = xtc_db_query("SHOW COLUMNS FROM ".TABLE_ORDERS_BOOKINGS." WHERE Field IN ('state', 'date_added', 'last_modified')");
        $orders_query = xtc_db_query("SHOW COLUMNS FROM ".TABLE_ORDERS." LIKE 'orders\\_bookings\\_version'");
        $bookings_rows = (($bookings_query !== false) ? xtc_db_num_rows($bookings_query) : false);
        $orders_rows = (($orders_query !== false) ? xtc_db_num_rows($orders_query) : false);
        // a result without rows to count, as a query hook may give it, is a failed check as well
        if (is_numeric($bookings_rows) && is_numeric($orders_rows)) {
          $available = ($bookings_rows == 3 && $orders_rows == 1);
        }
      }

      return $available;
    }


    // a record that holds its booking; without the columns a record given back has the value 0,
    // and so do older records whose state the column check added later
    static function held_sql($alias = 'ob') {
      return ((self::available() !== false) ? $alias.".state = '".self::BOOKED."' AND " : '').$alias.".value != 0";
    }


    // without a position the record gets the one written next, 0 keeps it without
    function book($class, $reference_id, $value, $orders_products_id = null, $target = array(), $reference_date = null) {
      $this->booking_id = 0;
      if ($this->orders_id < 1 || !isset($this->classes[$class]['book'])) {
        return self::RESULT_FAILED;
      }
      $definition = $this->classes[$class];
      if ((isset($definition['active']) && $definition['active'] !== true) || (float)$value <= 0) {
        return self::RESULT_NOTHING;
      }
      $value = number_format((float)$value, 4, '.', '');

      if (self::available() !== true) {
        return $this->book_legacy($class, $definition, $reference_id, $value, $orders_products_id, $target, $reference_date);
      }

      $booking_id = $this->insert_record($class, $reference_id, $value, $orders_products_id, $reference_date, self::WORKING);
      if ($booking_id < 1) {
        // without its record the counter changes as before, only a class that needs its record books nothing
        if (isset($definition['required'])) {
          return self::RESULT_FAILED;
        }
        return $this->book_legacy($class, $definition, $reference_id, $value, $orders_products_id, $target, $reference_date, false);
      }

      return $this->result($this->run_book($booking_id, $definition, $reference_id, $target, true));
    }


    // a class whose booking is a row of its own: record, row, state; a record of the same reference that a
    // request left open is taken up again
    function book_row($class, $reference_id, $data) {
      $this->booking_id = 0;
      if ($this->orders_id < 1 || !isset($this->classes[$class]['row'])) {
        return self::RESULT_FAILED;
      }
      $definition = $this->classes[$class];

      $booking_id = 0;
      if (self::available() === true) {
        $open_query = xtc_db_query("SELECT orders_bookings_id
                                      FROM ".TABLE_ORDERS_BOOKINGS."
                                     WHERE orders_id = '".$this->orders_id."'
                                       AND class = '".xtc_db_input($class)."'
                                       AND reference_id = '".(int)$reference_id."'
                                       AND state = '".self::WORKING."'
                                     LIMIT 1");
        // without an answer no record is written, a second one would claim the same row
        if ($open_query !== false) {
          $open = xtc_db_fetch_array($open_query);
          $booking_id = ((is_array($open)) ? (int)$open['orders_bookings_id'] : $this->insert_record($class, $reference_id, 1, 0, null, self::WORKING));
        }
        $this->booking_id = $booking_id;
      }

      // the row is written as before, also when its record cannot be written
      xtc_db_perform($definition['table'], $data, 'insert', '', 'db_link', $row_info);
      $written = (is_array($row_info) && $row_info['success'] === true);
      if ($booking_id > 0) {
        $this->set_state($booking_id, self::WORKING, (($written === true) ? self::BOOKED : self::UNCLEAR));
      }

      return (($written === true) ? self::RESULT_BOOKED : self::RESULT_FAILED);
    }


    // a record booked directly, for a debit taken before its record as orders written before this class need it
    function record($class, $reference_id, $value) {
      if ($this->orders_id < 1 || !isset($this->classes[$class])) {
        return false;
      }
      $value = number_format((float)$value, 4, '.', '');

      if (self::available() !== true) {
        $sql_data_array = array(
          'orders_id' => $this->orders_id,
          'orders_products_id' => 0,
          'class' => $class,
          'reference_id' => (int)$reference_id,
          'value' => $value,
        );
        return (xtc_db_perform(TABLE_ORDERS_BOOKINGS, $sql_data_array) !== false);
      }

      return ($this->insert_record($class, $reference_id, $value, 0, null, self::BOOKED) > 0);
    }


    // records a request wrote but did not book, booked now without the cover check of their class: the caller
    // decides that the debit is due, as the payment has the reduced total already; false if they could not be read
    function resume($class, $reference_id) {
      $results = array();
      if ($this->orders_id < 1 || self::available() === false || !isset($this->classes[$class]['key']) || !isset($this->classes[$class]['book'])) {
        return $results;
      }
      $definition = $this->classes[$class];

      $open_query = xtc_db_query("SELECT orders_bookings_id,
                                         value
                                    FROM ".TABLE_ORDERS_BOOKINGS."
                                   WHERE orders_id = '".$this->orders_id."'
                                     AND class = '".xtc_db_input($class)."'
                                     AND reference_id = '".(int)$reference_id."'
                                     AND state = '".self::WORKING."'");
      if ($open_query === false) {
        return false;
      }
      while ($open = xtc_db_fetch_array($open_query)) {
        $results[] = array(
          'value' => $open['value'],
          'result' => $this->result($this->run_book($open['orders_bookings_id'], $definition, $reference_id, array(), false)),
        );
      }

      return $results;
    }


    // the records booked before their position was written belong to it
    function assign($orders_products_id) {
      if ((int)$orders_products_id > 0 && count($this->unassigned) > 0) {
        xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                         SET orders_products_id = '".(int)$orders_products_id."'
                       WHERE orders_bookings_id IN ('".implode("', '", $this->unassigned)."')
                         AND orders_id = '".$this->orders_id."'
                         AND orders_products_id = '0'");
      }
      $this->unassigned = array();
    }


    // a record whose reference is written after its booking, as the option line of the order
    function reference($booking_id, $reference_id) {
      if ((int)$booking_id > 0 && (int)$reference_id > 0) {
        xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                         SET reference_id = '".(int)$reference_id."'
                       WHERE orders_bookings_id = '".(int)$booking_id."'
                         AND orders_id = '".$this->orders_id."'
                         AND reference_id = '0'");
      }
    }


    // articles this order sold out are switched off once its positions are booked; only an article that is
    // switched off now gets a record
    function book_sold_out($products_ids) {
      $products_ids = array_unique(array_filter(array_map('intval', (array)$products_ids)));
      if (count($products_ids) < 1) {
        return;
      }

      if (self::available() === true) {
        $products_query = xtc_db_query("SELECT products_id
                                          FROM ".TABLE_PRODUCTS."
                                         WHERE products_id IN (".implode(', ', $products_ids).")
                                           AND products_status = '1'
                                           AND products_quantity < 1");
        if ($products_query !== false) {
          while ($products = xtc_db_fetch_array($products_query)) {
            $this->book('products_status', $products['products_id'], 1);
          }
          return;
        }
      }

      // without the columns, or when the articles could not be read, they are switched off as before, without a record
      xtc_db_query("UPDATE ".TABLE_PRODUCTS."
                       SET products_status = '0'
                     WHERE products_id IN (".implode(', ', $products_ids).")
                       AND products_quantity < 1");
    }


    // gives back what the records of the classes hold; a position only gives back its own records
    function revert($classes, $orders_products_id = 0) {
      if ($this->orders_id < 1) {
        return;
      }

      $revert_classes = array();
      foreach ((array)$classes as $class) {
        if (!isset($this->classes[$class])) {
          continue;
        }
        if (isset($this->classes[$class]['row'])) {
          // rows of their own go back with the whole order, as before every row of it
          if ((int)$orders_products_id < 1) {
            $this->revert_rows($class, $this->classes[$class]);
          }
        } elseif (isset($this->classes[$class]['revert']) && isset($this->classes[$class]['key'])) {
          $revert_classes[] = xtc_db_input($class);
        }
      }
      if (count($revert_classes) < 1) {
        return;
      }

      // class is compared with literals only, the bookings table can have another collation
      $bookings_query = xtc_db_query("SELECT *
                                        FROM ".TABLE_ORDERS_BOOKINGS." ob
                                       WHERE ob.orders_id = '".$this->orders_id."'
                                         AND ob.class IN ('".implode("', '", $revert_classes)."')
                                         AND ".self::held_sql('ob')."
                                             ".(((int)$orders_products_id > 0) ? "AND ob.orders_products_id = '".(int)$orders_products_id."'" : ''));
      if ($bookings_query === false) {
        return;
      }
      while ($bookings = xtc_db_fetch_array($bookings_query)) {
        $definition = $this->classes[$bookings['class']];
        $reverted = ((self::available() !== false) ? $this->run_revert($bookings, $definition) : $this->revert_legacy($bookings, $definition));
        if ($reverted === true && isset($definition['after_revert']) && is_callable($definition['after_revert'])) {
          call_user_func($definition['after_revert'], $bookings, (int)$orders_products_id);
        }
      }
    }


    // records whose counter was given back outside this class, as the restock of the positions does
    function mark_reverted($classes, $orders_products_id = null, $reference_id = null) {
      if ($this->orders_id < 1 || self::available() === false) {
        return;
      }

      xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                       SET state = '".self::REVERTED."',
                           last_modified = now()
                     WHERE orders_id = '".$this->orders_id."'
                       AND class IN ('".implode("', '", array_map('xtc_db_input', (array)$classes))."')
                       AND state = '".self::BOOKED."'
                           ".(($orders_products_id !== null) ? "AND orders_products_id = '".(int)$orders_products_id."'" : '')."
                           ".(($reference_id !== null) ? "AND reference_id = '".(int)$reference_id."'" : ''));
    }


    function specials_back_on($bookings, $orders_products_id = 0) {
      // the mark only belongs to an inactive special
      xtc_db_query("UPDATE ".TABLE_SPECIALS."
                       SET specials_sold_out = '0'
                     WHERE specials_id = '".(int)$bookings['reference_id']."'
                       AND specials_sold_out = '1'
                       AND status = '1'", 'db_link', $active_info);
      if (is_array($active_info) && $active_info['affected_rows'] == 1) {
        // the special is on again, so modules like zettle can send its price
        $specials_query = xtc_db_query("SELECT specials_id,
                                               products_id
                                          FROM ".TABLE_SPECIALS."
                                         WHERE specials_id = '".(int)$bookings['reference_id']."'");
        $specials = xtc_db_fetch_array($specials_query);
        // the hooks see the variables they saw in xtc_revert_order_bookings()
        $order_id = $this->orders_id;
        foreach(auto_include(DIR_FS_CATALOG.'includes/extra/modules/revert_order_bookings_specials/','php') as $file) require ($file);
      }
    }


    function insert_record($class, $reference_id, $value, $orders_products_id, $reference_date, $state) {
      $sql_data_array = array(
        'orders_id' => $this->orders_id,
        'orders_products_id' => (int)$orders_products_id,
        'class' => $class,
        'reference_id' => (int)$reference_id,
        'value' => number_format((float)$value, 4, '.', ''),
        'state' => (int)$state,
        'date_added' => 'now()',
        'last_modified' => 'now()',
      );
      if (xtc_not_null($reference_date)) {
        $sql_data_array['reference_date'] = $reference_date;
      }
      xtc_db_perform(TABLE_ORDERS_BOOKINGS, $sql_data_array, 'insert', '', 'db_link', $insert_info);
      if (!is_array($insert_info) || $insert_info['success'] !== true || (int)$insert_info['insert_id'] < 1) {
        return 0;
      }

      $this->booking_id = (int)$insert_info['insert_id'];
      if ($orders_products_id === null) {
        $this->unassigned[] = $this->booking_id;
      }

      return $this->booking_id;
    }


    // the counter first: under MyISAM a server error inside the statement can leave the counter changed and the
    // record open, the error then marks the record as unclear
    function run_book($booking_id, $definition, $reference_id, $target, $cover) {
      $where = array();
      if (isset($definition['key'])) {
        // the row of the counter by its own key as well, so the statement starts on an index
        $where[] = "t.".$definition['key']." = '".(int)$reference_id."'";
      }
      if (isset($definition['book_where'])) {
        $where[] = $this->fill($definition['book_where'], 'ob.value');
      }
      if ($cover === true && isset($definition['cover'])) {
        $where[] = $this->fill($definition['cover'], 'ob.value');
      }

      xtc_db_query("UPDATE ".$definition['table']." t
                    STRAIGHT_JOIN ".TABLE_ORDERS_BOOKINGS." ob
                          ON ".$this->target_sql($definition, $target, 'ob.reference_id')."
                         SET ".$this->fill($definition['book'], 'ob.value').",
                             ob.state = '".self::BOOKED."',
                             ob.last_modified = now()
                       WHERE ob.orders_bookings_id = '".(int)$booking_id."'
                         AND ob.state = '".self::WORKING."'
                             ".((count($where) > 0) ? "AND ".implode(' AND ', $where) : ''), 'db_link', $book_info);

      if ($cover !== true
          && (!is_array($book_info) || $book_info['success'] !== true)
          && $this->shared_engine($definition['table']) === 'innodb'
          )
      {
        // InnoDB changes both rows or neither, so the record tells; one still open is taken up by the next return
        return $this->state($booking_id);
      }

      return $this->settle($booking_id, $book_info, self::WORKING, self::BOOKED);
    }


    // the record first: under MyISAM a server error inside the statement can leave the record closed and the
    // counter not given back, but never given back twice
    function run_revert($bookings, $definition) {
      $where = array("t.".$definition['key']." = '".(int)$bookings['reference_id']."'");
      if (isset($definition['revert_where'])) {
        $where[] = $this->fill($definition['revert_where'], 'ob.value');
      }

      xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS." ob
                    STRAIGHT_JOIN ".$definition['table']." t
                          ON t.".$definition['key']." = ob.reference_id
                         SET ".$this->fill($definition['revert'], 'ob.value').",
                             ob.state = '".self::REVERTED."',
                             ob.last_modified = now()
                       WHERE ob.orders_bookings_id = '".(int)$bookings['orders_bookings_id']."'
                         AND ob.state = '".self::BOOKED."'
                         AND ".implode(' AND ', $where), 'db_link', $revert_info);

      if (!is_array($revert_info) || $revert_info['success'] !== true) {
        // the record goes first: in one engine a record still in 30 left its counter as it was and the next
        // revert tries again; with two engines a rolled back record may hide a counter given back
        if ($this->shared_engine($definition['table']) === false) {
          $this->set_state($bookings['orders_bookings_id'], self::BOOKED, self::UNCLEAR);
        }
        return false;
      }

      // a target that is gone or changed takes nothing back, as before; its record then holds nothing
      return ($this->settle($bookings['orders_bookings_id'], $revert_info, self::BOOKED, self::REVERTED) === self::REVERTED);
    }


    // read only after a failed statement: the engine of the records and the counter, false if they differ or could
    // not be read
    function shared_engine($table) {
      $engines_query = xtc_db_query("SHOW TABLE STATUS WHERE Name IN ('".TABLE_ORDERS_BOOKINGS."', '".xtc_db_input($table)."')");
      if ($engines_query === false) {
        return false;
      }
      $engines = array();
      while ($engines_row = xtc_db_fetch_array($engines_query)) {
        $engines[] = strtolower((string)$engines_row['Engine']);
      }

      return ((count($engines) == 2 && $engines[0] == $engines[1]) ? $engines[0] : false);
    }


    // the state a statement left: its rows changed, its condition did not hold, or it failed
    function settle($booking_id, $info, $from, $to) {
      if (!is_array($info) || $info['success'] !== true) {
        // the counter may have changed under MyISAM
        $this->set_state($booking_id, $from, self::UNCLEAR);
        return self::UNCLEAR;
      }
      if ($info['affected_rows'] >= 1) {
        return $to;
      }

      // nothing changed: the condition did not hold or another request was first; only a record
      // still in its state is closed, it holds nothing
      if ($this->set_state($booking_id, $from, self::CANCELLED) === true) {
        return self::CANCELLED;
      }

      return $this->state($booking_id);
    }


    function state($booking_id) {
      $state_query = xtc_db_query("SELECT state
                                     FROM ".TABLE_ORDERS_BOOKINGS."
                                    WHERE orders_bookings_id = '".(int)$booking_id."'");
      $state = (($state_query !== false) ? xtc_db_fetch_array($state_query) : false);

      return ((is_array($state)) ? (int)$state['state'] : self::UNCLEAR);
    }


    function result($state) {
      switch ($state) {
        case self::BOOKED:
          return self::RESULT_BOOKED;
        case self::CANCELLED:
          return self::RESULT_NOT_COVERED;
        case self::WORKING:
          return self::RESULT_FAILED;
      }
      return self::RESULT_UNCLEAR;
    }


    function set_state($booking_id, $from, $to) {
      xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                       SET state = '".(int)$to."',
                           last_modified = now()
                     WHERE orders_bookings_id = '".(int)$booking_id."'
                       AND state = '".(int)$from."'", 'db_link', $state_info);

      return (is_array($state_info) && $state_info['affected_rows'] == 1);
    }


    // as before the columns: the counter, then a record for the classes that kept one
    function book_legacy($class, $definition, $reference_id, $value, $orders_products_id, $target, $reference_date, $record = true) {
      $where = array($this->target_sql($definition, $target, "'".(int)$reference_id."'"));
      if (isset($definition['book_where'])) {
        $where[] = $this->fill($definition['book_where'], $value);
      }
      if (isset($definition['cover'])) {
        $where[] = $this->fill($definition['cover'], $value);
      }

      xtc_db_query("UPDATE ".$definition['table']." t
                       SET ".$this->fill($definition['book'], $value)."
                     WHERE ".implode(' AND ', $where), 'db_link', $book_info);
      if (!is_array($book_info) || $book_info['success'] !== true) {
        return self::RESULT_FAILED;
      }
      if ($book_info['affected_rows'] < 1) {
        return self::RESULT_NOT_COVERED;
      }
      if ($record !== true || !isset($definition['legacy'])) {
        return self::RESULT_BOOKED;
      }

      $sql_data_array = array(
        'orders_id' => $this->orders_id,
        'orders_products_id' => (int)$orders_products_id,
        'class' => $class,
        'reference_id' => (int)$reference_id,
        'value' => $value,
      );
      if (xtc_not_null($reference_date)) {
        $sql_data_array['reference_date'] = $reference_date;
      }
      if (xtc_db_perform(TABLE_ORDERS_BOOKINGS, $sql_data_array) === false && isset($definition['required'])) {
        // without its record a removed order could not give it back, so it is undone
        xtc_db_query("UPDATE ".$definition['table']." t
                         SET ".$this->fill($definition['revert'], $value)."
                       WHERE ".$this->target_sql($definition, $target, "'".(int)$reference_id."'"), 'db_link', $undo_info);
        return ((is_array($undo_info) && $undo_info['affected_rows'] == 1) ? self::RESULT_FAILED : self::RESULT_LOST);
      }

      return self::RESULT_BOOKED;
    }


    // as before the columns: the record is claimed by its value 0, then the counter goes back
    function revert_legacy($bookings, $definition) {
      xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                       SET value = 0
                     WHERE orders_bookings_id = '".(int)$bookings['orders_bookings_id']."'
                       AND value != 0", 'db_link', $claim_info);
      if (!is_array($claim_info) || $claim_info['affected_rows'] != 1) {
        return false;
      }

      $value = number_format((float)$bookings['value'], 4, '.', '');
      $reference_date = ((xtc_not_null($bookings['reference_date'])) ? "'".xtc_db_input($bookings['reference_date'])."'" : 'NULL');
      $where = array("t.".$definition['key']." = '".(int)$bookings['reference_id']."'");
      if (isset($definition['revert_where'])) {
        $where[] = $this->fill($definition['revert_where'], $value, $reference_date);
      }

      xtc_db_query("UPDATE ".$definition['table']." t
                       SET ".$this->fill($definition['revert'], $value)."
                     WHERE ".implode(' AND ', $where), 'db_link', $revert_info);

      return (is_array($revert_info) && $revert_info['affected_rows'] == 1);
    }


    // a class with rows of its own: a record still open or booked counts as booked when its row exists and holds
    // nothing without it, as the coupon administration deletes the rows of a coupon; all rows of the order go back,
    // then their records
    function revert_rows($class, $definition) {
      if (self::available() !== false) {
        xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS." ob
                   LEFT JOIN ".$definition['table']." t
                             ON t.".$definition['row']." = ob.orders_id
                                AND t.".$definition['key']." = ob.reference_id
                         SET ob.state = IF(t.".$definition['key']." IS NULL, '".self::CANCELLED."', '".self::BOOKED."'),
                             ob.last_modified = now()
                       WHERE ob.orders_id = '".$this->orders_id."'
                         AND ob.class = '".xtc_db_input($class)."'
                         AND ob.state IN ('".self::WORKING."', '".self::BOOKED."')", 'db_link', $match_info);
        if (!is_array($match_info) || $match_info['success'] !== true) {
          // without the match a record still open may hold a row the delete takes
          $this->close_records($class, self::WORKING, self::UNCLEAR);
        }
      }

      xtc_db_query("DELETE FROM ".$definition['table']."
                          WHERE ".$definition['row']." = '".$this->orders_id."'", 'db_link', $delete_info);

      if (self::available() !== false && is_array($delete_info) && $delete_info['success'] === true) {
        $this->close_records($class, self::BOOKED, self::REVERTED);
      }
    }


    function close_records($class, $from, $to) {
      xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                       SET state = '".(int)$to."',
                           last_modified = now()
                     WHERE orders_id = '".$this->orders_id."'
                       AND class = '".xtc_db_input($class)."'
                       AND state = '".(int)$from."'");
    }


    function target_sql($definition, $target, $reference) {
      if (isset($definition['key'])) {
        return "t.".$definition['key']." = ".$reference;
      }

      $where = array();
      foreach ($definition['target'] as $column) {
        $where[] = "t.".$column." = '".((isset($target[$column])) ? (int)$target[$column] : 0)."'";
      }

      return implode(' AND ', $where);
    }


    function fill($sql, $value, $reference_date = 'ob.reference_date') {
      return str_replace(array('{value}', '{reference_date}'), array($value, $reference_date), $sql);
    }
  }
