<?php
/* modified eCommerce Shopsoftware. Released under the GNU General Public License. */

function xtc_checkout_has_payable_total($order_totals, $order, $xtPrice) {
  // Match ot_total's tax treatment, including stores with ot_total disabled.
  if (!isset($order->info['total']) || !is_numeric($order->info['total'])) {
    return true;
  }
  $amount = $order->info['total'];
  if ($_SESSION['customers_status']['customers_status_show_price_tax'] == 0
      && ($_SESSION['customers_status']['customers_status_add_tax_ot'] == 1
          || $order->delivery['country_id'] == STORE_COUNTRY)
      )
  {
    $amount += $order->info['tax'];
  }
  $amount = $xtPrice->xtcFormat($amount, false);
  if (!is_numeric($amount) || !is_finite((float)$amount) || $amount > 0) {
    return true;
  }

  foreach ($order_totals as $total) {
    if ($total['code'] == 'ot_total'
        && (!is_numeric($total['value']) || !is_finite((float)$total['value']) || $total['value'] > 0)
        )
    {
      return true;
    }
  }

  return false;
}

function xtc_checkout_stored_order_needs_payment($orders_id, $customers_id) {
  // A resumed no-payment order uses the recorded amount before any credit was booked out of the wallet.
  $query = xtc_db_query("SELECT ot.value
                            FROM " . TABLE_ORDERS . " o
                            JOIN " . TABLE_ORDERS_TOTAL . " ot
                              ON ot.orders_id = o.orders_id AND ot.class = 'ot_total'
                           WHERE o.orders_id = '" . (int)$orders_id . "'
                             AND o.customers_id = '" . (int)$customers_id . "'
                             AND o.payment_class IN ('', 'no_payment')");
  if ($query === false || xtc_db_num_rows($query) != 1) {
    return true;
  }
  $total = xtc_db_fetch_array($query);

  return (!is_numeric($total['value']) || !is_finite((float)$total['value']) || $total['value'] > 0);
}
