<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  require_once(DIR_FS_INC.'xtc_order_booking.inc.php');

  // false when a counter stayed booked because its records could not be claimed or written, the positions not read or the
  // columns not checked, a second restock gives back what is left; also when a statement failed or the checkout left a
  // counter without its position, its records stay in doubt and the order in sight. Without the columns only when the
  // positions could not be read: without records a second restock would give back again what this one gave
  function xtc_restock_order($order_id, $reactivate_product = true) {
    // the counters are given back as before, recomputed from the positions, until a record of theirs booked nothing,
    // found no target or went back, from then on only what is still booked; each counter follows its own records,
    // claimed right before its statement, so an abort leaves only that one in doubt. Without an answer nothing is given
    // back, as in the revert
    $tracked = xtc_order_bookings_tracked();
    if ($tracked === null) {
      return false;
    }
    $restocked = true;
    if ($tracked === true) {
      xtc_order_booking_doubt($order_id, (($reactivate_product) ? array('stock', 'attributes_stock', 'products_ordered', 'products_status') : array('stock', 'attributes_stock', 'products_ordered')));
      // the checkout books a position before it writes it, an abort between them leaves its records without one; they
      // may also belong to a position written without its id, so nothing goes back for them
      xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                       SET state = '".ORDER_BOOKING_STATE_REVERT_UNCLEAR."',
                           last_modified = now()
                     WHERE orders_id = '".(int)$order_id."'
                       AND ".xtc_order_bookings_since_order($order_id)."
                       AND orders_products_id = 0
                       AND class IN ('stock', 'attributes_stock', 'products_ordered')
                       AND state = '".ORDER_BOOKING_STATE_DONE."'", 'db_link', $unassigned_info);
      if (!is_array($unassigned_info) || $unassigned_info['success'] !== true || $unassigned_info['affected_rows'] > 0) {
        $restocked = false;
      }
    }

    $order_query = xtc_db_query("SELECT orders_products_id, 
                                        products_id, 
                                        products_quantity 
                                   FROM ".TABLE_ORDERS_PRODUCTS." 
                                  WHERE orders_id = '".(int)$order_id."'");
    if ($order_query === false) {
      return false;
    }
    while ($order = xtc_db_fetch_array($order_query)) {
      $products_update = true;
      $orders_attributes_query = xtc_db_query("SELECT pa.orders_products_attributes_id,
                                                      pa.orders_products_options_id,
                                                      pa.orders_products_options_values_id,
                                                      opd.orders_products_filename
                                                 FROM ".TABLE_ORDERS_PRODUCTS_ATTRIBUTES." pa
                                            LEFT JOIN ".TABLE_ORDERS_PRODUCTS_DOWNLOAD." opd 
                                                      ON opd.orders_products_id = pa.orders_products_id
                                                WHERE pa.orders_id = '" . (int)$order_id . "'
                                                  AND pa.orders_products_id = '" . $order['orders_products_id'] . "'");
      // without its options a position could give back stock a download never took
      if ($orders_attributes_query === false) {
        $restocked = false;
        continue;
      }
      if (xtc_db_num_rows($orders_attributes_query) > 0) {
        while ($orders_attributes = xtc_db_fetch_array($orders_attributes_query)) {
          if ($orders_attributes['orders_products_filename'] == '') {
            $attributes_claim = (($tracked === true) ? xtc_order_booking_claim_counter($order_id, 'attributes_stock', $order['orders_products_id'], $orders_attributes['orders_products_attributes_id'], $order['products_quantity'], true) : array('ids' => array(), 'value' => (int)$order['products_quantity']));
            if ($attributes_claim === false) {
              $restocked = false;
              continue;
            }
            if (xtc_order_booking_give_back($attributes_claim, "UPDATE ".TABLE_PRODUCTS_ATTRIBUTES."
                                                                   SET attributes_stock = attributes_stock ".sprintf('%+d', $attributes_claim['value'])." 
                                                                 WHERE options_id = '" . $orders_attributes['orders_products_options_id'] . "'
                                                                   AND options_values_id = '" . $orders_attributes['orders_products_options_values_id'] . "'
                                                                   AND products_id = '" . $order['products_id'] . "'") == ORDER_BOOKING_STATE_REVERT_UNCLEAR) {
              $restocked = false;
            }
          } else {
            $products_update = false;
          }
        }
      }
      if ($products_update) {
        $status_sql = '';
        if ($reactivate_product) {
          // the order switches a product off without a position; without a record of its own the product comes back on
          // with its counters, as before
          $status_claim = (($tracked === true) ? xtc_order_booking_claim_counter($order_id, 'products_status', 0, $order['products_id'], null, true) : array('ids' => array(), 'value' => 0, 'by_records' => false));
          if ($status_claim === false) {
            $restocked = false;
          } elseif (count($status_claim['ids']) > 0) {
            xtc_db_query("UPDATE ".TABLE_PRODUCTS."
                             SET products_status = 1
                           WHERE products_id = '".$order['products_id']."'", 'db_link', $status_info);
            $status_state = xtc_order_booking_outcome($status_info);
            // a product already on again changes no row, only one that is gone is no target
            if ($status_state == ORDER_BOOKING_STATE_CANCELLED) {
              $status_query = xtc_db_query("SELECT products_id FROM ".TABLE_PRODUCTS." WHERE products_id = '".$order['products_id']."'");
              $status_state = (($status_query === false) ? ORDER_BOOKING_STATE_REVERT_UNCLEAR : ((xtc_db_num_rows($status_query) > 0) ? ORDER_BOOKING_STATE_REVERTED : ORDER_BOOKING_STATE_CANCELLED));
            }
            xtc_order_booking_settle($status_claim['ids'], $status_state);
            if ($status_state == ORDER_BOOKING_STATE_REVERT_UNCLEAR) {
              $restocked = false;
            }
          } elseif ($status_claim['by_records'] === false) {
            $status_sql = "products_status = 1, ";
          }
        }
        // the checkout books stock and sales count one by one, so each counter has a statement of its own
        foreach (array('stock' => 'products_quantity', 'products_ordered' => 'products_ordered') as $class => $column) {
          $products_claim = (($tracked === true) ? xtc_order_booking_claim_counter($order_id, $class, $order['orders_products_id'], $order['products_id'], $order['products_quantity']) : array('ids' => array(), 'value' => (int)$order['products_quantity']));
          if ($products_claim === false) {
            $restocked = false;
            continue;
          }
          if (count($products_claim['ids']) < 1 && $products_claim['value'] == 0) {
            continue;
          }
          if (xtc_order_booking_give_back($products_claim, "UPDATE ".TABLE_PRODUCTS."
                                                               SET ".$status_sql.$column." = ".$column." ".sprintf('%+d', (($class == 'stock') ? $products_claim['value'] : -$products_claim['value']))."
                                                             WHERE products_id = '".$order['products_id']."'") == ORDER_BOOKING_STATE_REVERT_UNCLEAR) {
            $restocked = false;
          }
          if ($products_claim['value'] != 0) {
            $status_sql = '';
          }
        }
        // without records the product comes back on as before, also for a position of quantity 0
        if ($status_sql != '' && $tracked !== true) {
          xtc_db_query("UPDATE ".TABLE_PRODUCTS."
                           SET products_status = 1
                         WHERE products_id = '".$order['products_id']."'");
        }
      }
    }

    return (($tracked === true) ? $restocked : true);
  }
