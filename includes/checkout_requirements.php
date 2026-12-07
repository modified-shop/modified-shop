<?php
  /* --------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   --------------------------------------------------------------
   Released under the GNU General Public License
   --------------------------------------------------------------*/

$current_page = basename($PHP_SELF);

require_once (DIR_FS_INC.'xtc_checkout_payment_recovery.inc.php');

if (in_array($current_page, array(FILENAME_CHECKOUT_SHIPPING, FILENAME_CHECKOUT_PAYMENT,
                                  FILENAME_CHECKOUT_CONFIRMATION, FILENAME_CHECKOUT_PROCESS), true)
    && xtc_checkout_payment_recovery_pending()) {
  $recovery_wait = xtc_href_link(FILENAME_SHOPPING_CART, 'checkout_error=review', 'SSL');
  session_abort();
  xtc_redirect($recovery_wait);
}
$checkout_position = array(
  'paypalplus_redirect.php'     => 0, 
  'paypalplus_comment.php'      => 0, 
  'checkout_shipping.php'       => 1,
  'checkout_payment.php'        => 2,
  'checkout_confirmation.php'   => 3,
  'checkout_process.php'        => 4,
  'checkout_payment_iframe.php' => 4,
);

// if there is nothing in the customers cart, redirect them to the shopping cart page
if ($_SESSION['cart']->count_contents() < 1) {
  // a repeated call may show the result of a completed checkout, so the order
  // the success page would show has to carry its completion marker; a return
  // whose cart went empty during the payment still has to complete
  if ($current_page == FILENAME_CHECKOUT_PROCESS
      && !isset($_SESSION['tmp_oID'])
      && isset($_SESSION['customer_id'])
      )
  {
    // the order the success page takes, a checkout stopped at its voucher debit is none
    $finished_query = xtc_db_query("SELECT orders_date_finished
                                      FROM ".TABLE_ORDERS."
                                     WHERE customers_id = '".(int)$_SESSION['customer_id']."'
                                       AND unix_timestamp(date_purchased) > (unix_timestamp(now()) - '".(int)SESSION_LIFE_CUSTOMERS."')
                                       AND NOT (orders_status = '0' AND orders_date_finished IS NULL
                                          AND NOT EXISTS (SELECT 1
                                                            FROM ".TABLE_ORDERS_PRODUCTS." op
                                                           WHERE op.orders_id = ".TABLE_ORDERS.".orders_id))
                                  ORDER BY orders_id DESC
                                     LIMIT 1");
    if (xtc_db_num_rows($finished_query) > 0) {
      $finished = xtc_db_fetch_array($finished_query);
      if (xtc_not_null($finished['orders_date_finished'])) {
        xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_SUCCESS, '', 'SSL'));
      }
    }
  }
	xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART));
}

// check if checkout is allowed
if (isset($_SESSION['allow_checkout']) && $_SESSION['allow_checkout'] == 'false') {
  xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART));
}

// if the customer is not logged on, redirect them to the login page
if (!isset($_SESSION['customer_id'])) {
  if (ACCOUNT_OPTIONS == 'guest') {
    xtc_redirect(xtc_href_link(FILENAME_CREATE_GUEST_ACCOUNT, '', 'SSL'));
  } else {
    xtc_redirect(xtc_href_link(FILENAME_LOGIN, '', 'SSL'));
  }
}

// no checkout if it is not allowed to see prices
if ($_SESSION['customers_status']['customers_status_show_price'] != '1') {
  xtc_redirect(xtc_href_link(FILENAME_DEFAULT,'','NONSSL'));
}

if ($_SESSION['customers_status']['customers_status_id'] == DEFAULT_CUSTOMERS_STATUS_ID_GUEST) {
  $products = $_SESSION['cart']->get_products();
  for ($i = 0, $n = sizeof($products); $i < $n; $i ++) {
    if (preg_match('/^GIFT/', addslashes($products[$i]['model']))) {
      $messageStack->add_session('shopping_cart', GUEST_VOUCHER_NOT_ALLOWED);
      xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, '', 'SSL'));
    }
  }
}

// Stock Check
// muss auf jeder Checkout-Seite geladen werden, damit gleichzeitige Bestellungen
// nicht zu minus Bestaenden fuehren !!!
if (STOCK_CHECK == 'true' 
    && STOCK_ALLOW_CHECKOUT != 'true' 
    && (!isset($_SESSION['tmp_oID']) 
        || (isset($_SESSION['tmp_oID']) && !is_numeric($_SESSION['tmp_oID']))
        )
    )
{
  $products = $_SESSION['cart']->get_products();
  for ($i = 0, $n = sizeof($products); $i < $n; $i++) {
    if (xtc_check_stock($products[$i]['id'], $_SESSION['cart']->get_stock_quantity($products[$i]['id']), $products[$i]['stock'])) {
      $_SESSION['any_out_of_stock'] = 1;
      xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART));
    }
    //products attributes
    if (ATTRIBUTE_STOCK_CHECK == 'true' && isset($products[$i]['attributes']) && is_array($products[$i]['attributes'])) {
      foreach ($products[$i]['attributes'] as $option => $value) {
        $attributes = $main->getAttributes($products[$i]['id'],$option,$value);
        if ($attributes['attributes_stock'] - $_SESSION['cart']->get_attribute_stock_quantity($products[$i]['id'], $option, $value) < 0) {
          $_SESSION['any_out_of_stock'] = 1;
          xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART));
        }
      }
    }
  }
}

// Stock Check Specials
// muss auf jeder Checkout-Seite geladen werden, damit gleichzeitige Bestellungen
// nicht zu einem Ueberkaufen der Sonderangebote fuehrt !!!
if (STOCK_CHECK_SPECIALS == 'true' 
    && STOCK_ALLOW_CHECKOUT != 'true'
    && (!isset($_SESSION['tmp_oID']) 
        || (isset($_SESSION['tmp_oID']) && !is_numeric($_SESSION['tmp_oID']))
        )
    )
{
  require_once (DIR_FS_INC.'check_stock_specials.inc.php');
  $products = $_SESSION['cart']->get_products();
  for ($i = 0, $n = sizeof($products); $i < $n; $i++) {
    if ($xtPrice->xtcCheckSpecial($products[$i]['id']) && check_stock_specials($products[$i]['id'], $_SESSION['cart']->get_products_quantity($products[$i]['id']))) {
      $_SESSION['any_out_of_stock'] = 1;
      xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART));
    }
  }  
}

// checkout only if minimum order value is reached
if ($_SESSION['customers_status']['customers_status_min_order'] != 0 && $xtPrice->xtcRemoveCurr($_SESSION['cart']->show_total()) < $_SESSION['customers_status']['customers_status_min_order'] ) {
  xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART));
}

// Checkout only when maximum order value is not reached
if ($_SESSION['customers_status']['customers_status_max_order'] != 0 && $xtPrice->xtcRemoveCurr($_SESSION['cart']->show_total()) > $_SESSION['customers_status']['customers_status_max_order'] ) {
  xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART));
}

require_once (DIR_FS_INC.'xtc_check_address_country.inc.php');
// A saved address must still be usable before the order is submitted.
if (isset($_SESSION['sendto'])
    && $_SESSION['sendto'] !== false
    && (!isset($_SESSION['tmp_oID']) || !is_numeric($_SESSION['tmp_oID']))
    && !in_array($_SESSION['cart']->get_content_type(), array('virtual', 'virtual_weight'), true)
    && $_SESSION['cart']->count_contents_virtual() > 0
    && !xtc_check_address_country($_SESSION['sendto'], $_SESSION['customer_id'])
    )
{
  xtc_forget_checkout_shipping_address();
  $messageStack->add_session('checkout_address', xtc_checkout_shipping_country_error());
  xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_SHIPPING_ADDRESS, '', 'SSL'));
}

// from checkout_payment
if ($checkout_position[$current_page] >= 2) {
  // avoid hack attempts during the checkout procedure by checking the internal cartID
  if (isset($_SESSION['cartID']) && $_SESSION['cart']->cartID != $_SESSION['cartID']) {
    xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_SHIPPING, '', 'SSL'));
  }
  // if no shipping method has been selected, redirect the customer to the shipping method selection page
  if (!isset($_SESSION['shipping'])) {
    xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_SHIPPING, '', 'SSL'));
  }
}

// from checkout_confirmation
if ($checkout_position[$current_page] >= 3) {
  if (!isset ($_SESSION['sendto'])) {
    xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, '', 'SSL'));
  }
}

// from checkout_process / checkout_payment_iframe
if ($checkout_position[$current_page] >= 4) {
  if (xtc_not_null(MODULE_PAYMENT_INSTALLED) && !isset($_SESSION['payment'])) {
    xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, '', 'SSL'));
  }
}

// a given up handover must not let the next attempt find its own order again
if (isset($checkout_position[$current_page])
    && ($checkout_position[$current_page] == 1 || $checkout_position[$current_page] == 2)
    && isset($_SESSION['tmp_oID'])
    )
{
  $_SESSION['payment_nonce'] = md5(uniqid((string)rand(), true));
}

// a checkout attempt needs its key even when no payment page was involved
if (isset($checkout_position[$current_page])
    && $checkout_position[$current_page] >= 3
    && (!isset($_SESSION['payment_nonce']) || $_SESSION['payment_nonce'] == '')
    )
{
  $_SESSION['payment_nonce'] = md5(uniqid((string)rand(), true));
}

foreach(auto_include(DIR_FS_CATALOG.'includes/extra/checkout/checkout_requirements/','php') as $file) require_once ($file);
?>