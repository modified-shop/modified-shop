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

  function xtc_revert_order_bookings($order_id, $orders_products_id = 0) {
    if ((int)$order_id < 1) {
      return;
    }

    $order_bookings = new order_bookings($order_id);
    if ((int)$orders_products_id > 0) {
      // a single position only gives back its specials quantity
      $order_bookings->revert(array('specials'), $orders_products_id);
    } else {
      $order_bookings->revert(array('ot_coupon', 'ot_gv', 'specials'));
    }
  }
?>