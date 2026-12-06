<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware - community made shopping
   http://www.modified-shop.org

   Copyright (c) 2009 - 2012 modified eCommerce Shopsoftware
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // the return from a payment provider completes its order with this selection, so it stays while one is running;
  // a page that puts the selection back itself passes false
  function clear_checkout_session($keep_return = true) {
    if ($keep_return === true && isset($_SESSION['tmp_oID']) && is_numeric($_SESSION['tmp_oID'])) {
      return;
    }

    unset($_SESSION['sendto']);
    unset($_SESSION['billto']);
    unset($_SESSION['shipping']);
    unset($_SESSION['payment']);
    unset($_SESSION['delivery_zone']);
    unset($_SESSION['billing_zone']);
  }
