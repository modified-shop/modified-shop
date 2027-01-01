<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  require_once(DIR_FS_CATALOG.'includes/classes/order_duty.php');
  require_once(DIR_FS_CATALOG.'includes/classes/order_duty_rules.php');

  // one row per mail of an order; only a row done is acted on, a failed statement never holds up a mail
  class order_duties {

    const OPEN = 10;
    const WORKING = 20;
    const DONE = 30;
    const UNCLEAR = 40;
    const CANCELLED = 50;
    // 70 is kept for a duty taken back, as in order_bookings

    const ORDER_MAIL = 'order_mail';
    const ORDER_RECEIPT = 'order_receipt';
    const SEPA_MAIL = 'sepa_mail';

    const COLUMNS = array('orders_id', 'orders_products_id', 'class', 'reference_id', 'markers', 'state', 'attempts', 'completed', 'failed', 'date_added', 'date_completed', 'last_modified');

    // bytes of the stored list, below the 65535 of the column
    const MARKERS_LENGTH = 60000;

    var $orders_id;

    function __construct($orders_id) {
      $this->orders_id = (int)$orders_id;
    }


    // once per request: true, false without the table or its columns, null when the check failed
    static function available() {
      static $checked = false;
      static $available = null;

      if ($checked === false) {
        $checked = true;
        // the columns of a missing table would be a failed query, with its warning on every mail before the update
        $table_query = self::query("SHOW TABLES LIKE '".str_replace('_', '\\_', TABLE_ORDERS_DUTIES)."'");
        $table_rows = (($table_query !== false) ? xtc_db_num_rows($table_query) : false);
        if (is_numeric($table_rows) && $table_rows < 1) {
          $available = false;
        } elseif (is_numeric($table_rows)) {
          $columns_query = self::query("SHOW COLUMNS FROM ".TABLE_ORDERS_DUTIES." WHERE Field IN ('".implode("', '", self::COLUMNS)."')");
          $columns_rows = (($columns_query !== false) ? xtc_db_num_rows($columns_query) : false);
          if (is_numeric($columns_rows)) {
            $available = ($columns_rows == count(self::COLUMNS));
          }
        }
      }

      return $available;
    }


    // lower case only, the key compares without case and ORDER_MAIL would meet the row of order_mail
    static function valid_class($class) {
      return (is_string($class) && preg_match('/^[a-z][a-z0-9_]{0,31}$/D', $class) === 1);
    }


    // the copy to the shop follows the mail it copies, so a class with a copy has up to 27 characters
    static function copy_class($class) {
      return (is_string($class) ? $class.'_copy' : '');
    }


    // a marker names data a mail carries that came after the order, as module_data or module_data:id;
    // sorted, without doubles and cut to whole markers, so the compared list is the stored one
    static function markers($list, $report = true) {
      static $invalid = array();

      if (is_string($list)) {
        $list = (($list != '') ? explode(',', $list) : array());
      }
      $markers = array();
      if (is_array($list)) {
        foreach ($list as $marker) {
          if (is_string($marker) && preg_match('/^[a-z][a-z0-9_]{0,31}(:[a-z0-9_]{1,32})?$/D', $marker) === 1) {
            $markers[$marker] = $marker;
          } elseif ($report === true) {
            // a hook named a marker the list cannot hold, its data count as not there
            $name = (is_string($marker) ? $marker : gettype($marker));
            if (!isset($invalid[$name])) {
              $invalid[$name] = true;
              trigger_error('order_duties: invalid marker '.$name, E_USER_WARNING);
            }
          }
        }
      }
      sort($markers, SORT_STRING);

      $length = -1;
      foreach ($markers as $key => $marker) {
        $length += strlen($marker) + 1;
        if ($length > self::MARKERS_LENGTH) {
          $markers = array_slice($markers, 0, $key);
          break;
        }
      }
      return $markers;
    }


    // all rows of the order for the administration; a failed check still asks, a missing table shows nothing
    function rows() {
      if ($this->orders_id < 1 || self::available() === false) {
        return array();
      }
      return $this->select();
    }


    // read right before the mail; no row, no table or a failed read sends as before
    function locked($class, $forced = false, $orders_products_id = 0, $reference_id = 0, $markers = array()) {
      if ($this->orders_id < 1 || !self::valid_class($class) || self::available() !== true) {
        return false;
      }
      $duty = null;
      $stale = false;
      foreach ($this->select() as $row) {
        if ($row->current !== true) {
          $stale = true;
        } elseif ($row->class === $class
                  && $row->orders_products_id === (int)$orders_products_id
                  && $row->reference_id === (int)$reference_id
                  )
        {
          $duty = $row;
        }
      }
      // rows left by a deleted order whose number came back, else this order would never count as done
      if ($stale === true) {
        self::query("DELETE od
                       FROM ".TABLE_ORDERS_DUTIES." od
                       JOIN ".TABLE_ORDERS." o
                            ON o.orders_id = od.orders_id
                      WHERE od.orders_id = '".$this->orders_id."'
                        AND (o.date_purchased IS NULL OR od.date_added IS NULL OR od.date_added < o.date_purchased)");
      }
      return order_duty_rules::locks($duty, ($forced === true), self::markers($markers));
    }


    function start($class, $orders_products_id = 0, $reference_id = 0) {
      return $this->apply($class, order_duty_rules::START, $orders_products_id, $reference_id);
    }


    // true only for a mail handed to the mailer, which stores the markers it carried in place of those before
    function finish($class, $sent, $orders_products_id = 0, $reference_id = 0, $markers = array()) {
      return $this->apply($class, (($sent === true) ? order_duty_rules::SENT : order_duty_rules::FAILED), $orders_products_id, $reference_id, $markers);
    }


    function remove() {
      if ($this->orders_id < 1 || self::available() === false) {
        return false;
      }
      return (self::query("DELETE FROM ".TABLE_ORDERS_DUTIES." WHERE orders_id = '".$this->orders_id."'") !== false);
    }


    // one upsert per step, addressed by the key; only the state expression reads state
    private function apply($class, $event, $orders_products_id, $reference_id, $markers = array()) {
      static $invalid = array();

      if ($this->orders_id < 1 || !order_duty_rules::known($event)) {
        return false;
      }
      if (!self::valid_class($class)) {
        // a hook named a class the key cannot hold, its mail goes out without a row
        $name = (is_string($class) ? $class : gettype($class));
        if (!isset($invalid[$name])) {
          $invalid[$name] = true;
          trigger_error('order_duties: invalid class '.$name, E_USER_WARNING);
        }
        return false;
      }
      if (self::available() !== true) {
        return false;
      }
      $counter = order_duty_rules::counter($event);
      $date = order_duty_rules::date($event);

      // a start or a failure leaves the markers of the last mail handed over
      $markers_sql = '';
      if ($event === order_duty_rules::SENT) {
        $markers = implode(',', self::markers($markers));
        $markers_sql = (($markers != '') ? "'".xtc_db_input($markers)."'" : 'NULL');
      }

      return (self::query("INSERT INTO ".TABLE_ORDERS_DUTIES." (orders_id, class, orders_products_id, reference_id, ".(($markers_sql != '') ? 'markers, ' : '')."state, ".$counter.", date_added, ".(($date != '') ? $date.', ' : '')."last_modified)
                                VALUES ('".$this->orders_id."',
                                        '".xtc_db_input($class)."',
                                        '".(int)$orders_products_id."',
                                        '".(int)$reference_id."',
                                        ".(($markers_sql != '') ? $markers_sql.', ' : '')."
                                        '".(int)order_duty_rules::next(null, $event)."',
                                        1,
                                        now(),
                                        ".(($date != '') ? 'now(), ' : '')."now())
               ON DUPLICATE KEY UPDATE state = ".order_duty_rules::sql($event).",
                                       ".$counter." = ".$counter." + 1,
                                       ".(($markers_sql != '') ? 'markers = '.$markers_sql.', ' : '')."
                                       ".(($date != '') ? $date.' = now(), ' : '')."last_modified = now()") !== false);
    }


    // the join tells a row of this order from one left by a deleted order whose number came back
    private function select($where = '') {
      $duties = array();
      $duties_query = self::query("SELECT od.*,
                                          IF(o.date_purchased IS NOT NULL AND od.date_added >= o.date_purchased, 1, 0) AS current
                                     FROM ".TABLE_ORDERS_DUTIES." od
                                LEFT JOIN ".TABLE_ORDERS." o
                                          ON o.orders_id = od.orders_id
                                    WHERE od.orders_id = '".$this->orders_id."'
                                          ".(($where != '') ? 'AND '.$where : '')."
                                 ORDER BY od.orders_duties_id");
      if ($duties_query !== false) {
        while ($duty = xtc_db_fetch_array($duties_query)) {
          $duties[] = new order_duty($duty);
        }
      }
      return $duties;
    }


    // xtc_db_query() reports a failed statement and gives false, an error a query hook throws ends here the same way
    private static function query($sql) {
      try {
        return xtc_db_query($sql);
      } catch (Throwable $e) {
        trigger_error('order_duties: '.$e->getMessage(), E_USER_WARNING);
        return false;
      }
    }

  }
