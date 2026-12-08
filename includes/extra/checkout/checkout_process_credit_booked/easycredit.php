<?php
/* -----------------------------------------------------------------------------------------
   modified eCommerce Shopsoftware
   https://www.modified-shop.org
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  if (isset($payment_modules->selected_module)
      && isset($GLOBALS[$payment_modules->selected_module])
      && $GLOBALS[$payment_modules->selected_module] instanceof TeambankPayment
      && method_exists($GLOBALS[$payment_modules->selected_module], 'authorize_checkout_order')
      )
  {
    $GLOBALS[$payment_modules->selected_module]->authorize_checkout_order($insert_id, $checkout_nonce);
  }
