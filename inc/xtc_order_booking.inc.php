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

  // without all three columns (the structure sync adds them one by one) records work as before, value 0 marks a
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
        $tracked = (count(array_diff(array('state', 'date_added', 'last_modified'), $columns)) == 0);
      }
    }

    return $tracked;
  }

  // the record comes before the counter, so an abort between them leaves it in progress and in sight;
  // value counts in the direction of a sale, what the order editor gives back is negative
  function xtc_order_booking_start($orders_id, $class, $reference_id, $value, $orders_products_id = 0, $reference_date = null) {
    if ((int)$orders_id < 1 || xtc_order_bookings_tracked() !== true) {
      return false;
    }

    $sql_data_array = array(
      'orders_id' => (int)$orders_id,
      'orders_products_id' => (int)$orders_products_id,
      'class' => $class,
      'reference_id' => (int)$reference_id,
      'value' => $value,
      'state' => ORDER_BOOKING_STATE_WORKING,
      'date_added' => 'now()',
      'last_modified' => 'now()',
    );
    if ($reference_date !== null && xtc_not_null($reference_date)) {
      $sql_data_array['reference_date'] = $reference_date;
    }
    xtc_db_query("INSERT INTO ".TABLE_ORDERS_BOOKINGS." (".implode(', ', array_keys($sql_data_array)).")
                       VALUES (".implode(', ', array_map(function ($value) {
                                   return (($value === 'now()') ? 'now()' : "'".xtc_db_input($value)."'");
                                 }, $sql_data_array)).")", 'db_link', $start_info);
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
    $booking_ids = array();
    foreach ($bookings as $booking) {
      $booking_ids[] = xtc_order_booking_start($booking['orders_id'], $booking['class'], $booking['reference_id'], $booking['value'], ((isset($booking['orders_products_id'])) ? $booking['orders_products_id'] : 0));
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

    $disable_query = false;
    if ((int)$orders_id > 0 && xtc_order_bookings_tracked() === true) {
      // only a product still on gets a record, so the others cost none
      $disable_query = xtc_db_query("SELECT products_id
                                       FROM ".TABLE_PRODUCTS."
                                      WHERE products_id IN (".implode(', ', $products_ids).")
                                        AND products_quantity < 1
                                        AND products_status = '1'");
    }
    if ($disable_query === false) {
      xtc_db_query("UPDATE ".TABLE_PRODUCTS."
                       SET products_status = '0'
                     WHERE products_id IN (".implode(', ', $products_ids).")
                       AND products_quantity < 1");
      return;
    }

    while ($disable = xtc_db_fetch_array($disable_query)) {
      xtc_order_booking_query(xtc_order_booking_rows($orders_id, 0, 'products_status', $disable['products_id'], 1),
                              "UPDATE ".TABLE_PRODUCTS."
                                  SET products_status = '0'
                                WHERE products_id = '".(int)$disable['products_id']."'
                                  AND products_quantity < 1
                                  AND products_status = '1'");
    }
  }

  // a revert or a restock does not repeat a record an abort left in progress: its counter may have changed or not
  function xtc_order_booking_doubt($orders_id, $classes, $orders_products_id = 0) {
    xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                     SET state = IF(state = '".ORDER_BOOKING_STATE_WORKING."', '".ORDER_BOOKING_STATE_UNCLEAR."', '".ORDER_BOOKING_STATE_REVERT_UNCLEAR."'),
                         last_modified = now()
                   WHERE orders_id = '".(int)$orders_id."'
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

  // claims the records a statement for one position gives back, of one target when given; returns their ids
  function xtc_order_booking_claim_position($orders_id, $classes, $orders_products_id, $reference_id = null) {
    $booking_ids = array();
    $bookings_query = xtc_db_query("SELECT orders_bookings_id
                                      FROM ".TABLE_ORDERS_BOOKINGS."
                                     WHERE orders_id = '".(int)$orders_id."'
                                       AND orders_products_id = '".(int)$orders_products_id."'
                                       AND class IN ('".implode("', '", array_map('xtc_db_input', (array)$classes))."')
                                       AND state = '".ORDER_BOOKING_STATE_DONE."'
                                           ".(($reference_id !== null) ? "AND reference_id = '".(int)$reference_id."'" : ''));
    if ($bookings_query === false) {
      return $booking_ids;
    }
    while ($bookings = xtc_db_fetch_array($bookings_query)) {
      if (xtc_order_booking_claim($bookings['orders_bookings_id']) === true) {
        $booking_ids[] = (int)$bookings['orders_bookings_id'];
      }
    }

    return $booking_ids;
  }

  // 70 when the statement changed its target, 50 when the target is gone, 80 when it failed
  function xtc_order_booking_outcome($query_info) {
    if (!is_array($query_info) || $query_info['success'] !== true) {
      return ORDER_BOOKING_STATE_REVERT_UNCLEAR;
    }

    return (($query_info['affected_rows'] > 0) ? ORDER_BOOKING_STATE_REVERTED : ORDER_BOOKING_STATE_CANCELLED);
  }

  // only a record in its revert
  function xtc_order_booking_settle($booking_ids, $state) {
    $booking_ids = array_values(array_filter(array_map('intval', (array)$booking_ids)));
    if (count($booking_ids) < 1) {
      return;
    }

    xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                     SET state = '".(int)$state."',
                         last_modified = now()
                   WHERE orders_bookings_id IN ('".implode("', '", $booking_ids)."')
                     AND state = '".ORDER_BOOKING_STATE_REVERTING."'");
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

  // after the delete: a special that is gone takes nothing back, so a revert cannot book onto a special that got
  // its id again. One the delete left stays booked
  function xtc_order_bookings_retire_specials($specials_ids) {
    $specials_ids = array_values(array_filter(array_map('intval', (array)$specials_ids)));
    if (count($specials_ids) < 1 || xtc_order_bookings_tracked() !== true) {
      return;
    }

    $specials_query = xtc_db_query("SELECT specials_id FROM ".TABLE_SPECIALS." WHERE specials_id IN ('".implode("', '", $specials_ids)."')");
    if ($specials_query === false) {
      return;
    }
    while ($specials = xtc_db_fetch_array($specials_query)) {
      $specials_ids = array_diff($specials_ids, array((int)$specials['specials_id']));
    }
    if (count($specials_ids) < 1) {
      return;
    }

    xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                     SET state = '".ORDER_BOOKING_STATE_CANCELLED."',
                         last_modified = now()
                   WHERE class = 'specials'
                     AND reference_id IN ('".implode("', '", $specials_ids)."')
                     AND state = '".ORDER_BOOKING_STATE_DONE."'");
  }
?>
