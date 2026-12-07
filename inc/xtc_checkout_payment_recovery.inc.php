<?php
  /* --------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   --------------------------------------------------------------
   Released under the GNU General Public License
   --------------------------------------------------------------*/

// Keep the PayPal association context while the order needs reconciliation.
function xtc_checkout_payment_recovery_pending() {
  if (!isset($_SESSION['customer_id'], $_SESSION['tmp_oID'], $_SESSION['paypal_payment_recovery']['orders_id'])
      || (int)$_SESSION['tmp_oID'] < 1
      || (int)$_SESSION['paypal_payment_recovery']['orders_id'] !== (int)$_SESSION['tmp_oID']) {
    return false;
  }

  $recovery_query = xtc_db_query("SELECT orders_date_finished FROM ".TABLE_ORDERS."
                                 WHERE orders_id = '".(int)$_SESSION['tmp_oID']."'
                                   AND customers_id = '".(int)$_SESSION['customer_id']."'", 'db_link', $recovery_info);
  $recovery_order = $recovery_query !== false ? xtc_db_fetch_array($recovery_query) : false;
  if (!empty($recovery_order['orders_date_finished']) && $recovery_order['orders_date_finished'] !== '0000-00-00 00:00:00') {
    unset($_SESSION['paypal_payment_recovery']);
    return false;
  }

  return true;
}
