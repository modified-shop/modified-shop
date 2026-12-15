<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // also without an installed module: an uninstall keeps paypal_vault, a reinstall would offer its rows again
  require_once(DIR_FS_EXTERNAL.'paypal/classes/PayPalPayment.php');

  $paypal_customer = new PayPalPayment('paypal');
  if ($paypal_customer->check_install() === true
      && $paypal_customer->remove_customer($customers_id) === false
      )
  {
    $customers_delete_error = true;
  }
