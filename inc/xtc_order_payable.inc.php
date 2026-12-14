<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // what is left to pay for an order once its order total modules ran, the amount of the total line of ot_total
  // without depending on that line being shown or sorted last: with net prices the tax is paid on top, unless the
  // customer group leaves it out of the total on a delivery abroad; rounded to the four decimals the order stores, so
  // a floating point rest of a covered order is nothing left
  function xtc_order_payable($order) {
    $payable = (float)$order->info['total'];

    if ($_SESSION['customers_status']['customers_status_show_price_tax'] == 0
        && ($_SESSION['customers_status']['customers_status_add_tax_ot'] == 1
            || (isset($order->delivery['country_id']) && $order->delivery['country_id'] == STORE_COUNTRY)
            )
        )
    {
      $payable += (float)$order->info['tax'];
    }

    return round($payable, 4);
  }
