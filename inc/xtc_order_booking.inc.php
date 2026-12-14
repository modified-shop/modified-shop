<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // a booking keeps its amount, its state says whether it holds it, gave it back or is in doubt; gaps leave room
  defined('ORDER_BOOKING_STATE_OPEN') or define('ORDER_BOOKING_STATE_OPEN', 10);
  defined('ORDER_BOOKING_STATE_WORKING') or define('ORDER_BOOKING_STATE_WORKING', 20);
  defined('ORDER_BOOKING_STATE_DONE') or define('ORDER_BOOKING_STATE_DONE', 30);
  defined('ORDER_BOOKING_STATE_UNCLEAR') or define('ORDER_BOOKING_STATE_UNCLEAR', 40);
  defined('ORDER_BOOKING_STATE_CANCELLED') or define('ORDER_BOOKING_STATE_CANCELLED', 50);
  defined('ORDER_BOOKING_STATE_REVERTING') or define('ORDER_BOOKING_STATE_REVERTING', 60);
  defined('ORDER_BOOKING_STATE_REVERTED') or define('ORDER_BOOKING_STATE_REVERTED', 70);
  defined('ORDER_BOOKING_STATE_REVERT_UNCLEAR') or define('ORDER_BOOKING_STATE_REVERT_UNCLEAR', 80);

  // without all four columns (the structure sync adds them one by one) records work as before, value 0 marks a
  // revert. Null when the check failed, for the whole request, so a revert and the delete after it decide alike
  function xtc_order_bookings_tracked() {
    static $checked = false, $tracked = null;

    if ($checked === false) {
      $checked = true;
      $columns_query = xtc_db_query("SHOW COLUMNS FROM ".TABLE_ORDERS_BOOKINGS);
      if ($columns_query !== false) {
        $columns = array();
        while ($column = xtc_db_fetch_array($columns_query)) {
          $columns[] = $column['Field'];
        }
        $tracked = (count(array_diff(array('state', 'date_added', 'last_modified', 'reference_name'), $columns)) == 0);
      }
    }

    return $tracked;
  }

  // records kept from a removed order whose number came again are older than this order, records from before the
  // update carry no date. An order without a date has no limit, without the order no dated record counts; only with
  // the columns
  function xtc_order_bookings_since_order($orders_id, $alias = '') {
    return "(".$alias."date_added IS NULL OR ".$alias."date_added >= (SELECT COALESCE(date_purchased, '1000-01-01 00:00:00') FROM ".TABLE_ORDERS." WHERE orders_id = '".(int)$orders_id."'))";
  }

  // the record comes before the counter, so an abort between them leaves it in progress and in sight;
  // value counts in the direction of a sale, what the order editor gives back is negative
  function xtc_order_booking_start($orders_id, $class, $reference_id, $value, $orders_products_id = 0, $reference_date = null, $state = ORDER_BOOKING_STATE_WORKING) {
    if ((int)$orders_id < 1 || xtc_order_bookings_tracked() !== true) {
      return false;
    }

    $sql_data_array = array(
      'orders_id' => (int)$orders_id,
      'orders_products_id' => (int)$orders_products_id,
      'class' => $class,
      'reference_id' => (int)$reference_id,
      'value' => $value,
      'state' => (int)$state,
      'last_modified' => 'now()',
    );
    if ($reference_date !== null && xtc_not_null($reference_date)) {
      $sql_data_array['reference_date'] = $reference_date;
    }
    // never before its order: when the clock goes back an hour, a record written after it would count as older
    xtc_db_query("INSERT INTO ".TABLE_ORDERS_BOOKINGS." (".implode(', ', array_keys($sql_data_array)).", date_added)
                       VALUES (".implode(', ', array_map(function ($value) {
                                   return (($value === 'now()') ? 'now()' : "'".xtc_db_input($value)."'");
                                 }, $sql_data_array)).",
                               GREATEST(now(), COALESCE((SELECT date_purchased FROM ".TABLE_ORDERS." WHERE orders_id = '".(int)$orders_id."'), now())))", 'db_link', $start_info);
    if (!is_array($start_info) || $start_info['success'] !== true) {
      return false;
    }

    return (int)$start_info['insert_id'];
  }

  // a record another request has moved on keeps its state
  function xtc_order_booking_finish($booking_id, $applied) {
    if ((int)$booking_id < 1) {
      return false;
    }

    xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                     SET state = '".(($applied === true) ? ORDER_BOOKING_STATE_DONE : ORDER_BOOKING_STATE_CANCELLED)."',
                         last_modified = now()
                   WHERE orders_bookings_id = '".(int)$booking_id."'
                     AND state = '".ORDER_BOOKING_STATE_WORKING."'", 'db_link', $finish_info);

    return (is_array($finish_info) && $finish_info['affected_rows'] == 1);
  }

  // one statement with its records: the records first, then the statement, then their state from its outcome.
  // A failed statement changed nothing; returns whether it changed a row. $open leaves the records in progress
  // for the caller to finish
  function xtc_order_booking_query($bookings, $sql, $open = false) {
    return xtc_order_booking_run(xtc_order_booking_begin($bookings, false), $sql, $open);
  }

  // the records of a statement written ahead of it, for one that runs only once a row of the order is gone: an abort
  // in between leaves them in progress and in sight. $required: false when one could not be written while records are
  // kept or that is unknown, those written are closed with nothing and the caller keeps the row
  function xtc_order_booking_begin($bookings, $required = true) {
    $booking_ids = array();
    foreach ($bookings as $booking) {
      $booking_id = xtc_order_booking_start($booking['orders_id'], $booking['class'], $booking['reference_id'], $booking['value'], ((isset($booking['orders_products_id'])) ? $booking['orders_products_id'] : 0));
      if ($booking_id === false && $required === true && xtc_order_bookings_tracked() !== false) {
        xtc_order_booking_run($booking_ids, false);
        return false;
      }
      $booking_ids[] = $booking_id;
    }

    return $booking_ids;
  }

  // the records of a position, or of one of its option rows, keep the name the order details show before the row goes:
  // a record names its option only by that row. False when that failed while records are kept or that is unknown, the
  // caller keeps the row
  function xtc_order_booking_name($orders_id, $orders_products_id, $orders_products_attributes_id = 0) {
    $tracked = xtc_order_bookings_tracked();
    if ($tracked !== true) {
      return ($tracked === false);
    }

    $name_query = xtc_db_query("SELECT ob.orders_bookings_id,
                                       ob.reference_id,
                                       op.products_name,
                                       opa.products_options,
                                       opa.products_options_values
                                  FROM ".TABLE_ORDERS_BOOKINGS." ob
                                  JOIN ".TABLE_ORDERS_PRODUCTS." op
                                       ON op.orders_products_id = ob.orders_products_id
                                          AND op.orders_id = ob.orders_id
                             LEFT JOIN ".TABLE_ORDERS_PRODUCTS_ATTRIBUTES." opa
                                       ON opa.orders_products_attributes_id = ob.reference_id
                                          AND opa.orders_products_id = ob.orders_products_id
                                          AND ob.class = 'attributes_stock'
                                 WHERE ob.orders_id = '".(int)$orders_id."'
                                   AND ob.orders_products_id = '".(int)$orders_products_id."'
                                   AND ob.reference_name IS NULL
                                   AND ".xtc_order_bookings_since_order($orders_id, 'ob.')."
                                       ".(((int)$orders_products_attributes_id > 0) ? "AND ob.class = 'attributes_stock' AND ob.reference_id = '".(int)$orders_products_attributes_id."'" : ''));
    if ($name_query === false) {
      return false;
    }
    while ($name = xtc_db_fetch_array($name_query)) {
      // the name is put together here: the tables of an older shop may not share a collation
      xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                       SET reference_name = LEFT('".xtc_db_input(xtc_order_booking_label($name))."', 255)
                     WHERE orders_bookings_id = '".(int)$name['orders_bookings_id']."'", 'db_link', $name_info);
      if (!is_array($name_info) || $name_info['success'] !== true) {
        return false;
      }
    }

    return true;
  }

  // the target of a record as the order details show it
  function xtc_order_booking_label($booking) {
    return ((xtc_not_null($booking['products_name'])) ? $booking['products_name'].' ' : '').((xtc_not_null($booking['products_options'])) ? '('.$booking['products_options'].': '.$booking['products_options_values'].')' : '#'.(int)$booking['reference_id']);
  }

  // the statement of records written ahead, their state from its outcome. Without a statement (false) the row stayed:
  // the records are closed with nothing, so a restock does not count their amount as given back or not
  function xtc_order_booking_run($booking_ids, $sql, $open = false) {
    if ($sql === false) {
      $booking_ids = array_values(array_filter(array_map('intval', (array)$booking_ids)));
      if (count($booking_ids) > 0) {
        xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                         SET state = '".ORDER_BOOKING_STATE_CANCELLED."',
                             value = 0,
                             last_modified = now()
                       WHERE orders_bookings_id IN ('".implode("', '", $booking_ids)."')
                         AND state = '".ORDER_BOOKING_STATE_WORKING."'");
      }

      return array(
        'applied' => false,
        'ids' => $booking_ids,
      );
    }

    xtc_db_query($sql, 'db_link', $booking_info);
    $applied = (is_array($booking_info) && $booking_info['success'] === true && $booking_info['affected_rows'] > 0);

    foreach ($booking_ids as $booking_id) {
      if ($booking_id !== false && $open !== true) {
        xtc_order_booking_finish($booking_id, $applied);
      }
    }

    return array(
      'applied' => $applied,
      'ids' => array_values(array_filter($booking_ids)),
    );
  }

  // the records of one statement for one target, none for a change of zero
  function xtc_order_booking_rows($orders_id, $orders_products_id, $classes, $reference_id, $value) {
    $bookings = array();
    if ($value != 0) {
      foreach ((array)$classes as $class) {
        $bookings[] = array('orders_id' => $orders_id, 'orders_products_id' => $orders_products_id, 'class' => $class, 'reference_id' => $reference_id, 'value' => $value);
      }
    }

    return $bookings;
  }

  // the checkout books stock before it writes the position, so the records of a position get its id afterwards
  function xtc_order_booking_assign($booking_ids, $orders_products_id) {
    $booking_ids = array_values(array_filter(array_map('intval', (array)$booking_ids)));
    if (count($booking_ids) < 1 || (int)$orders_products_id < 1) {
      return;
    }

    xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                     SET orders_products_id = '".(int)$orders_products_id."'
                   WHERE orders_bookings_id IN ('".implode("', '", $booking_ids)."')
                     AND orders_products_id = 0");
  }

  // an option stock record names the option row of the order, the attribute page gives the shop's rows new ids;
  // the checkout books the option before it writes that row, so the record stays in progress until it names it
  function xtc_order_booking_reference($booking_ids, $reference_id, $applied) {
    $booking_ids = array_values(array_filter(array_map('intval', (array)$booking_ids)));
    if (count($booking_ids) < 1 || (int)$reference_id < 1) {
      return;
    }

    xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                     SET reference_id = '".(int)$reference_id."',
                         state = '".(($applied === true) ? ORDER_BOOKING_STATE_DONE : ORDER_BOOKING_STATE_CANCELLED)."',
                         last_modified = now()
                   WHERE orders_bookings_id IN ('".implode("', '", $booking_ids)."')
                     AND state = '".ORDER_BOOKING_STATE_WORKING."'");
  }

  // one product at a time, so a record names what this order switched off; it follows the fixed-value switch
  function xtc_order_disable_products($orders_id, $products_ids) {
    $products_ids = array_values(array_unique(array_filter(array_map('intval', (array)$products_ids))));
    if (count($products_ids) < 1) {
      return;
    }

    if ((int)$orders_id < 1 || xtc_order_bookings_tracked() !== true) {
      xtc_db_query("UPDATE ".TABLE_PRODUCTS."
                       SET products_status = '0'
                     WHERE products_id IN (".implode(', ', $products_ids).")
                       AND products_quantity < 1");
      return;
    }

    // only a product still on gets a record, so the others cost none; without that answer each gets one
    $disable_query = xtc_db_query("SELECT products_id
                                     FROM ".TABLE_PRODUCTS."
                                    WHERE products_id IN (".implode(', ', $products_ids).")
                                      AND products_quantity < 1
                                      AND products_status = '1'");
    if ($disable_query !== false) {
      $products_ids = array();
      while ($disable = xtc_db_fetch_array($disable_query)) {
        $products_ids[] = (int)$disable['products_id'];
      }
    }

    foreach ($products_ids as $products_id) {
      xtc_order_booking_query(xtc_order_booking_rows($orders_id, 0, 'products_status', $products_id, 1),
                              "UPDATE ".TABLE_PRODUCTS."
                                  SET products_status = '0'
                                WHERE products_id = '".(int)$products_id."'
                                  AND products_quantity < 1
                                  AND products_status = '1'");
    }
  }

  // whether a record of the order is in progress or in doubt, null when it cannot tell; none without the columns
  function xtc_order_bookings_unsettled($orders_id) {
    $tracked = xtc_order_bookings_tracked();
    if ($tracked !== true) {
      return (($tracked === false) ? false : null);
    }

    $unsettled_query = xtc_db_query("SELECT orders_bookings_id
                                       FROM ".TABLE_ORDERS_BOOKINGS."
                                      WHERE orders_id = '".(int)$orders_id."'
                                        AND ".xtc_order_bookings_since_order($orders_id)."
                                        AND state IN ('".ORDER_BOOKING_STATE_WORKING."', '".ORDER_BOOKING_STATE_UNCLEAR."', '".ORDER_BOOKING_STATE_REVERTING."', '".ORDER_BOOKING_STATE_REVERT_UNCLEAR."')
                                      LIMIT 1");
    if ($unsettled_query === false) {
      return null;
    }

    return (xtc_db_num_rows($unsettled_query) > 0);
  }

  // a revert or a restock does not repeat a record an abort left in progress: its counter may have changed or not
  function xtc_order_booking_doubt($orders_id, $classes, $orders_products_id = 0) {
    xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                     SET state = IF(state = '".ORDER_BOOKING_STATE_WORKING."', '".ORDER_BOOKING_STATE_UNCLEAR."', '".ORDER_BOOKING_STATE_REVERT_UNCLEAR."'),
                         last_modified = now()
                   WHERE orders_id = '".(int)$orders_id."'
                     AND ".xtc_order_bookings_since_order($orders_id)."
                     AND class IN ('".implode("', '", array_map('xtc_db_input', $classes))."')
                     AND state IN ('".ORDER_BOOKING_STATE_WORKING."', '".ORDER_BOOKING_STATE_REVERTING."')
                         ".(((int)$orders_products_id > 0) ? "AND orders_products_id = '".(int)$orders_products_id."'" : ''));
  }

  // only one request gives a record back
  function xtc_order_booking_claim($booking_id) {
    xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                     SET state = '".ORDER_BOOKING_STATE_REVERTING."',
                         last_modified = now()
                   WHERE orders_bookings_id = '".(int)$booking_id."'
                     AND state = '".ORDER_BOOKING_STATE_DONE."'", 'db_link', $claim_info);

    return (is_array($claim_info) && $claim_info['affected_rows'] == 1);
  }

  // claims the booked records of one counter of a position, of one target with $by_reference, and tells what goes
  // back: the quantity of the position less its records that went back, are going back, found no target or booked
  // nothing, so nothing goes back twice, nothing never taken and nothing onto a target created again. Records booked or
  // in doubt from the checkout count as taken, as an order from before the update. What goes back beyond the booked
  // records gets a record in its revert first, so the records hold all that went back, an abort leaves it in sight and
  // a second attempt does not give it again; a failed claim closes it with nothing. Without a quantity, for the
  // switch-off, only what is booked once one went back; one that changed nothing does not keep the product off. False
  // when it cannot tell: the selection failed or the records could not be claimed or written; the caller skips the
  // statement
  function xtc_order_booking_claim_counter($orders_id, $class, $orders_products_id, $reference_id, $quantity = null, $by_reference = false) {
    $claim = array('ids' => array(), 'value' => 0, 'by_records' => false);
    $bookings_query = xtc_db_query("SELECT orders_bookings_id,
                                           state,
                                           value
                                      FROM ".TABLE_ORDERS_BOOKINGS."
                                     WHERE orders_id = '".(int)$orders_id."'
                                       AND ".xtc_order_bookings_since_order($orders_id)."
                                       AND orders_products_id = '".(int)$orders_products_id."'
                                       AND class = '".xtc_db_input($class)."'
                                           ".(($by_reference === true) ? "AND reference_id = '".(int)$reference_id."'" : ''));
    if ($bookings_query === false) {
      return false;
    }
    $booked = 0;
    $closed = 0;
    while ($bookings = xtc_db_fetch_array($bookings_query)) {
      if (in_array((int)$bookings['state'], array(ORDER_BOOKING_STATE_REVERTING, ORDER_BOOKING_STATE_REVERTED, ORDER_BOOKING_STATE_REVERT_UNCLEAR))) {
        $claim['by_records'] = true;
      }
      if (in_array((int)$bookings['state'], array(ORDER_BOOKING_STATE_CANCELLED, ORDER_BOOKING_STATE_REVERTING, ORDER_BOOKING_STATE_REVERTED, ORDER_BOOKING_STATE_REVERT_UNCLEAR))) {
        $closed += (int)$bookings['value'];
      }
      if ($bookings['state'] == ORDER_BOOKING_STATE_DONE) {
        $claim['ids'][] = (int)$bookings['orders_bookings_id'];
        $booked += (int)$bookings['value'];
      }
    }
    $difference_id = false;
    if ($quantity === null) {
      if ($claim['by_records'] === true) {
        $claim['value'] = $booked;
      }
    } else {
      $claim['value'] = (int)$quantity - $closed;
      // before the claim, so a request at the same time counts it or loses the claim
      if ($claim['value'] != $booked) {
        $difference_id = xtc_order_booking_start($orders_id, $class, $reference_id, $claim['value'] - $booked, $orders_products_id, null, ORDER_BOOKING_STATE_REVERTING);
        if ($difference_id === false) {
          return false;
        }
      }
    }
    if (count($claim['ids']) > 0) {
      // all records of the counter in one statement, so an abort cannot leave one in its revert before the statement
      xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                       SET state = '".ORDER_BOOKING_STATE_REVERTING."',
                           last_modified = now()
                     WHERE orders_bookings_id IN ('".implode("', '", $claim['ids'])."')
                       AND state = '".ORDER_BOOKING_STATE_DONE."'", 'db_link', $claim_info);
      if (!is_array($claim_info) || $claim_info['affected_rows'] != count($claim['ids'])) {
        // nothing goes back, so the record of the difference gave nothing and the next attempt counts the quantity again;
        // a record this request moved anyway, as another request took one of them, stays in its revert, in doubt
        if ($difference_id !== false) {
          xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                           SET state = '".ORDER_BOOKING_STATE_CANCELLED."',
                               value = 0,
                               last_modified = now()
                         WHERE orders_bookings_id = '".(int)$difference_id."'
                           AND state = '".ORDER_BOOKING_STATE_REVERTING."'");
        }
        return false;
      }
    }
    if ($difference_id !== false) {
      $claim['ids'][] = $difference_id;
    }

    return $claim;
  }

  // the statement of a claimed counter, its records follow its outcome; with nothing left to give back they are closed.
  // Returns the state they got, 80 also when they could not be closed and stay in their revert
  function xtc_order_booking_give_back($claim, $sql) {
    if ($claim['value'] == 0) {
      return ((xtc_order_booking_settle($claim['ids'], ORDER_BOOKING_STATE_REVERTED) === true) ? ORDER_BOOKING_STATE_REVERTED : ORDER_BOOKING_STATE_REVERT_UNCLEAR);
    }

    xtc_db_query($sql, 'db_link', $give_back_info);
    $give_back_state = xtc_order_booking_outcome($give_back_info);
    if (xtc_order_booking_settle($claim['ids'], $give_back_state) !== true) {
      return ORDER_BOOKING_STATE_REVERT_UNCLEAR;
    }

    return $give_back_state;
  }

  // 70 when the statement changed its target, 50 when the target is gone, 80 when it failed
  function xtc_order_booking_outcome($query_info) {
    if (!is_array($query_info) || $query_info['success'] !== true) {
      return ORDER_BOOKING_STATE_REVERT_UNCLEAR;
    }

    return (($query_info['affected_rows'] > 0) ? ORDER_BOOKING_STATE_REVERTED : ORDER_BOOKING_STATE_CANCELLED);
  }

  // only a record in its revert; false when one of them stays in it, failed or moved by another request, so in doubt
  function xtc_order_booking_settle($booking_ids, $state) {
    $booking_ids = array_values(array_filter(array_map('intval', (array)$booking_ids)));
    if (count($booking_ids) < 1) {
      return true;
    }

    xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                     SET state = '".(int)$state."',
                         last_modified = now()
                   WHERE orders_bookings_id IN ('".implode("', '", $booking_ids)."')
                     AND state = '".ORDER_BOOKING_STATE_REVERTING."'", 'db_link', $settle_info);

    return (is_array($settle_info) && $settle_info['success'] === true && $settle_info['affected_rows'] == count($booking_ids));
  }

  // the specials of a product, read before the product delete removes them; none without the columns
  function xtc_order_bookings_product_specials($products_id) {
    $specials_ids = array();
    if ((int)$products_id < 1 || xtc_order_bookings_tracked() !== true) {
      return $specials_ids;
    }

    $specials_query = xtc_db_query("SELECT specials_id FROM ".TABLE_SPECIALS." WHERE products_id = '".(int)$products_id."'");
    while ($specials = xtc_db_fetch_array($specials_query)) {
      $specials_ids[] = (int)$specials['specials_id'];
    }

    return $specials_ids;
  }

  // before the delete: the booked records of the specials go into their revert, so a request that ends before they are
  // closed leaves them in doubt, not booked. Returns what xtc_order_bookings_retire_specials() needs after the delete
  function xtc_order_bookings_claim_specials($specials_ids) {
    $claim = array('specials' => array(), 'bookings' => array(), 'exact' => false);
    $specials_ids = array_values(array_unique(array_filter(array_map('intval', (array)$specials_ids))));
    if (count($specials_ids) < 1 || xtc_order_bookings_tracked() !== true) {
      return $claim;
    }
    $claim['specials'] = $specials_ids;

    $bookings_query = xtc_db_query("SELECT orders_bookings_id,
                                           reference_id
                                      FROM ".TABLE_ORDERS_BOOKINGS."
                                     WHERE class = 'specials'
                                       AND reference_id IN ('".implode("', '", $specials_ids)."')
                                       AND state = '".ORDER_BOOKING_STATE_DONE."'");
    if ($bookings_query === false) {
      return $claim;
    }
    while ($bookings = xtc_db_fetch_array($bookings_query)) {
      $claim['bookings'][(int)$bookings['orders_bookings_id']] = (int)$bookings['reference_id'];
    }
    if (count($claim['bookings']) > 0) {
      xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                       SET state = '".ORDER_BOOKING_STATE_REVERTING."',
                           last_modified = now()
                     WHERE orders_bookings_id IN ('".implode("', '", array_keys($claim['bookings']))."')
                       AND state = '".ORDER_BOOKING_STATE_DONE."'", 'db_link', $claim_info);
      // only when every record moved are all records in their revert this request's own
      $claim['exact'] = (is_array($claim_info) && $claim_info['affected_rows'] == count($claim['bookings']));
    }

    return $claim;
  }

  // after the delete: the records of a special that is gone are closed, so a revert cannot book onto a special that
  // got its id again. Those of a special the delete left go back to booked, unless another request moved one of them
  function xtc_order_bookings_retire_specials($claim) {
    if (!is_array($claim) || !isset($claim['specials']) || count($claim['specials']) < 1) {
      return;
    }

    // without an answer the records stay in their revert, in doubt
    $specials_query = xtc_db_query("SELECT specials_id FROM ".TABLE_SPECIALS." WHERE specials_id IN ('".implode("', '", $claim['specials'])."')");
    if ($specials_query === false) {
      return;
    }
    $specials_left = array();
    while ($specials = xtc_db_fetch_array($specials_query)) {
      $specials_left[] = (int)$specials['specials_id'];
    }

    $specials_gone = array_values(array_diff($claim['specials'], $specials_left));
    if (count($specials_gone) > 0) {
      // also a booked record the claim missed; one in its revert only when this claim moved it, another may have
      // been given back by a revert that ended
      $claimed_gone = array_keys(array_intersect($claim['bookings'], $specials_gone));
      xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                       SET state = '".ORDER_BOOKING_STATE_CANCELLED."',
                           last_modified = now()
                     WHERE class = 'specials'
                       AND reference_id IN ('".implode("', '", $specials_gone)."')
                       AND (state = '".ORDER_BOOKING_STATE_DONE."'".((count($claimed_gone) > 0) ? "
                            OR (state = '".ORDER_BOOKING_STATE_REVERTING."' AND orders_bookings_id IN ('".implode("', '", $claimed_gone)."'))" : '').")");
    }
    if (count($specials_left) > 0 && $claim['exact'] === true) {
      xtc_order_booking_settle(array_keys(array_intersect($claim['bookings'], $specials_left)), ORDER_BOOKING_STATE_DONE);
    }
  }
?>
