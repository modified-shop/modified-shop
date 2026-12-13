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

  function xtc_restock_order($order_id, $reactivate_product = true) {
    // the counters are given back as before, recomputed from the positions; the records of a position follow the
    // statement that gives its counters back, one an abort left in progress stays in doubt
    $tracked = (xtc_order_bookings_tracked() === true);
    if ($tracked === true) {
      xtc_order_booking_doubt($order_id, (($reactivate_product) ? array('stock', 'attributes_stock', 'products_ordered', 'products_status') : array('stock', 'attributes_stock', 'products_ordered')));
    }

    $order_query = xtc_db_query("SELECT orders_products_id, 
                                        products_id, 
                                        products_quantity 
                                   FROM ".TABLE_ORDERS_PRODUCTS." 
                                  WHERE orders_id = '".(int)$order_id."'");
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
      if (xtc_db_num_rows($orders_attributes_query) > 0) {
        while ($orders_attributes = xtc_db_fetch_array($orders_attributes_query)) {
          if ($orders_attributes['orders_products_filename'] == '') {
            $attributes_ids = (($tracked === true) ? xtc_order_booking_claim_position($order_id, 'attributes_stock', $order['orders_products_id'], $orders_attributes['orders_products_attributes_id']) : array());
            if ($attributes_ids !== false) {
              xtc_db_query("UPDATE ".TABLE_PRODUCTS_ATTRIBUTES."
                               SET attributes_stock = attributes_stock + ".$order['products_quantity']." 
                             WHERE options_id = '" . $orders_attributes['orders_products_options_id'] . "'
                               AND options_values_id = '" . $orders_attributes['orders_products_options_values_id'] . "'
                               AND products_id = '" . $order['products_id'] . "'", 'db_link', $attributes_info);
              xtc_order_booking_settle($attributes_ids, xtc_order_booking_outcome($attributes_info));
            }
          } else {
            $products_update = false;
          }
        }
      }
      if ($products_update) {
        $products_ids = array();
        if ($tracked === true) {
          $products_ids = xtc_order_booking_claim_position($order_id, array('stock', 'products_ordered'), $order['orders_products_id']);
          if ($products_ids !== false && $reactivate_product) {
            // the order switches a product off without a position
            $status_ids = xtc_order_booking_claim_position($order_id, 'products_status', 0, $order['products_id']);
            if ($status_ids === false) {
              xtc_order_booking_settle($products_ids, ORDER_BOOKING_STATE_DONE);
              $products_ids = false;
            } else {
              $products_ids = array_merge($products_ids, $status_ids);
            }
          }
        }
        // a position whose records cannot be claimed keeps its counters, the next restock tries again
        if ($products_ids !== false) {
          $set_sql = ($reactivate_product ? ' products_status = 1, ' : '');
          xtc_db_query("UPDATE ".TABLE_PRODUCTS."
                           SET ".$set_sql."
                               products_quantity = products_quantity + ".$order['products_quantity'].", 
                               products_ordered = products_ordered - ".$order['products_quantity']." 
                         WHERE products_id = '".$order['products_id']."'", 'db_link', $products_info);
          xtc_order_booking_settle($products_ids, xtc_order_booking_outcome($products_info));
        }
      }
    }
  }
