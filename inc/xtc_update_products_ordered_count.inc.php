<?php
  /* --------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2025 [www.modified-shop.org]
   --------------------------------------------------------------
   Released under the GNU General Public License
   --------------------------------------------------------------*/

  // with an order the count is recorded as its booking; returns the ids of the records
  function xtc_update_products_ordered_count($products_id, $qty, $orders_id = 0) {    
    if (defined('MODULE_PRODUCTS_PURCHASED_HISTORY_STATUS') && MODULE_PRODUCTS_PURCHASED_HISTORY_STATUS == 'false') {
      return array();
    }

    $ordered_sql = "UPDATE ".TABLE_PRODUCTS."
                       SET products_ordered = products_ordered + ".sprintf('%d', $qty)."
                     WHERE products_id = '".xtc_get_prid($products_id)."'";
    if ((int)$orders_id > 0) {
      require_once(DIR_FS_INC.'xtc_order_booking.inc.php');
      $ordered_booking = xtc_order_booking_query(array(array('orders_id' => $orders_id, 'class' => 'products_ordered', 'reference_id' => xtc_get_prid($products_id), 'value' => sprintf('%d', $qty))), $ordered_sql);
      return $ordered_booking['ids'];
    }
    xtc_db_query($ordered_sql);

    return array();
  }
