<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  require_once(DIR_FS_CATALOG.'includes/classes/order_bookings.php');

  function xtc_restock_order($order_id, $reactivate_product = true) {
    // the records of what comes back are marked, each with the same conditions
    $order_bookings = new order_bookings($order_id);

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
            xtc_db_query("UPDATE ".TABLE_PRODUCTS_ATTRIBUTES."
                             SET attributes_stock = attributes_stock + ".$order['products_quantity']." 
                           WHERE options_id = '" . $orders_attributes['orders_products_options_id'] . "'
                             AND options_values_id = '" . $orders_attributes['orders_products_options_values_id'] . "'
                             AND products_id = '" . $order['products_id'] . "'", 'db_link', $attributes_info);
            if (is_array($attributes_info) && $attributes_info['affected_rows'] > 0) {
              $order_bookings->mark_reverted(array('attributes'), $order['orders_products_id'], $orders_attributes['orders_products_attributes_id']);
            }
          } else {
            $products_update = false;
          }
        }
      }
      if ($products_update) {
        $set_sql = ($reactivate_product ? ' products_status = 1, ' : '');
        xtc_db_query("UPDATE ".TABLE_PRODUCTS."
                         SET ".$set_sql."
                             products_quantity = products_quantity + ".$order['products_quantity'].", 
                             products_ordered = products_ordered - ".$order['products_quantity']." 
                       WHERE products_id = '".$order['products_id']."'", 'db_link', $products_info);
        // a record shows given back only what came back
        if (is_array($products_info) && $products_info['affected_rows'] > 0) {
          $order_bookings->mark_reverted(array('products', 'products_ordered'), $order['orders_products_id']);
          if ($reactivate_product) {
            $order_bookings->mark_reverted(array('products_status'), null, $order['products_id']);
          }
        }
      }
    }
  }
