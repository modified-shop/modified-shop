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

  // false when nothing was given back because a record could not be claimed or the columns not checked; a second
  // restock gives it all
  function xtc_restock_order($order_id, $reactivate_product = true) {
    // the counters are given back as before, recomputed from the positions; the records of a position follow the
    // statement that gives its counters back, one an abort left in progress stays in doubt. A counter with records
    // given back and none booked is left alone, so a second restock does not give it twice. Without an answer
    // nothing is given back, as in the revert
    $tracked = xtc_order_bookings_tracked();
    if ($tracked === null) {
      return false;
    }
    if ($tracked === true) {
      xtc_order_booking_doubt($order_id, (($reactivate_product) ? array('stock', 'attributes_stock', 'products_ordered', 'products_status') : array('stock', 'attributes_stock', 'products_ordered')));
    }

    // every record is claimed before a counter changes, so a counter without records is not given back twice either
    $restock = array();
    $claimed = true;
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
        $claimed = false;
        continue;
      }
      if (xtc_db_num_rows($orders_attributes_query) > 0) {
        while ($orders_attributes = xtc_db_fetch_array($orders_attributes_query)) {
          if ($orders_attributes['orders_products_filename'] == '') {
            $attributes_ids = (($tracked === true) ? xtc_order_booking_claim_position($order_id, 'attributes_stock', $order['orders_products_id'], $orders_attributes['orders_products_attributes_id']) : array());
            if ($attributes_ids === false) {
              $claimed = false;
            } elseif ($attributes_ids !== null) {
              $restock[] = array('ids' => $attributes_ids,
                                 'sql' => "UPDATE ".TABLE_PRODUCTS_ATTRIBUTES."
                                              SET attributes_stock = attributes_stock + ".$order['products_quantity']." 
                                            WHERE options_id = '" . $orders_attributes['orders_products_options_id'] . "'
                                              AND options_values_id = '" . $orders_attributes['orders_products_options_values_id'] . "'
                                              AND products_id = '" . $order['products_id'] . "'");
            }
          } else {
            $products_update = false;
          }
        }
      }
      if ($products_update) {
        // the checkout books stock and sales count one by one, so each counter follows its own records
        $products_claims = array('stock' => array(), 'products_ordered' => array());
        if ($reactivate_product) {
          $products_claims['products_status'] = array();
        }
        if ($tracked === true) {
          $products_claims['stock'] = xtc_order_booking_claim_position($order_id, 'stock', $order['orders_products_id']);
          $products_claims['products_ordered'] = xtc_order_booking_claim_position($order_id, 'products_ordered', $order['orders_products_id']);
          if ($reactivate_product) {
            // the order switches a product off without a position
            $products_claims['products_status'] = xtc_order_booking_claim_position($order_id, 'products_status', 0, $order['products_id']);
          }
        }
        $products_ids = array();
        $set_sql = array();
        if ($products_claims['stock'] !== null) {
          $set_sql[] = "products_quantity = products_quantity + ".$order['products_quantity'];
        }
        if ($products_claims['products_ordered'] !== null) {
          $set_sql[] = "products_ordered = products_ordered - ".$order['products_quantity'];
        }
        // without a record of its own the product comes back on with its counters, as before
        if ($reactivate_product && $products_claims['products_status'] !== null && (count((array)$products_claims['products_status']) > 0 || count($set_sql) > 0)) {
          array_unshift($set_sql, "products_status = 1");
        }
        foreach ($products_claims as $claim_ids) {
          if ($claim_ids === false) {
            $claimed = false;
          } elseif (is_array($claim_ids)) {
            $products_ids = array_merge($products_ids, $claim_ids);
          }
        }
        if (count($set_sql) > 0 || count($products_ids) > 0) {
          $restock[] = array('ids' => $products_ids,
                             'sql' => "UPDATE ".TABLE_PRODUCTS."
                                          SET ".implode(', ', $set_sql)."
                                        WHERE products_id = '".$order['products_id']."'",
                             // a product already on again changes no row, it is no target gone
                             'status_only' => ($set_sql == array("products_status = 1")));
        }
      }
    }

    if ($claimed === false) {
      // the counters stay as they are and their records booked, the next restock tries again
      foreach ($restock as $restock_target) {
        xtc_order_booking_settle($restock_target['ids'], ORDER_BOOKING_STATE_DONE);
      }
      return false;
    }
    foreach ($restock as $restock_target) {
      xtc_db_query($restock_target['sql'], 'db_link', $restock_info);
      $restock_state = xtc_order_booking_outcome($restock_info);
      if (!empty($restock_target['status_only']) && $restock_state == ORDER_BOOKING_STATE_CANCELLED) {
        $restock_state = ORDER_BOOKING_STATE_REVERTED;
      }
      xtc_order_booking_settle($restock_target['ids'], $restock_state);
    }

    return true;
  }
