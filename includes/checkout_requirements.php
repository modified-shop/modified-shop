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
    // a running attempt has its key, then only its own order counts
    if (isset($_SESSION['payment_nonce']) && $_SESSION['payment_nonce'] != '') {
      $finished_where = "AND orders_ident_key = '".xtc_db_input($_SESSION['payment_nonce'])."'";
    } elseif (isset($_SESSION['last_order']) && (int)$_SESSION['last_order'] > 0) {
      $finished_where = "AND orders_id = '".(int)$_SESSION['last_order']."'";
    } else {
      $finished_where = "AND unix_timestamp(date_purchased) > (unix_timestamp(now()) - '".(int)SESSION_LIFE_CUSTOMERS."')";
    }
    $finished_query = xtc_db_query("SELECT orders_id,
                                           orders_date_finished
                                      FROM ".TABLE_ORDERS."
                                     WHERE customers_id = '".(int)$_SESSION['customer_id']."'
                                       ".$finished_where."
                                       AND NOT (orders_status = '0' AND orders_date_finished IS NULL)
                                  ORDER BY orders_id DESC
                                     LIMIT 1");
    if (xtc_db_num_rows($finished_query) > 0) {
      $finished = xtc_db_fetch_array($finished_query);
      if (is_array($finished) && xtc_not_null($finished['orders_date_finished'])) {
        // the success page shows the order of the attempt, not another one of the customer
        if (isset($_SESSION['payment_nonce']) && $_SESSION['payment_nonce'] != '') {
          $_SESSION['last_order'] = (int)$finished['orders_id'];
        }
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
    // cart positions of the same product or attribute draw on one stock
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

// a saved shipping address in a disabled country must not reach the order
require_once (DIR_FS_INC.'xtc_check_address_country.inc.php');
if (isset($_SESSION['sendto'])
    && $_SESSION['sendto'] !== false
    && (!isset($_SESSION['tmp_oID']) || !is_numeric($_SESSION['tmp_oID']))
    && xtc_check_address_country($_SESSION['sendto'], $_SESSION['customer_id']) === false
    && !in_array($_SESSION['cart']->get_content_type(), array('virtual', 'virtual_weight'))
    && $_SESSION['cart']->count_contents_virtual() > 0
    )
{
  unset($_SESSION['sendto']);
  unset($_SESSION['shipping']);
  // the PayPal short checkout needs an empty shipping for the position checks below
  if (isset($_SESSION['paypal']['PayerID']) && $_SESSION['paypal']['PayerID'] != '') {
    $_SESSION['shipping'] = '';
  }
  // a language pack without this text gets the English one
  defined('ERROR_CHECKOUT_SHIPPING_COUNTRY_DISABLED') OR define('ERROR_CHECKOUT_SHIPPING_COUNTRY_DISABLED', 'We do not ship to the country of the selected shipping address. Please choose another address.');
  $messageStack->add_session('checkout_address', ERROR_CHECKOUT_SHIPPING_COUNTRY_DISABLED);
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

// a new order that needs shipping only with a shipping cost; a return to an existing order is not checked
if ($current_page == FILENAME_CHECKOUT_PROCESS
    && (!isset($_SESSION['shipping']) || !is_array($_SESSION['shipping']) || !isset($_SESSION['shipping']['cost']))
    && (!isset($_SESSION['tmp_oID']) || !is_numeric($_SESSION['tmp_oID']))
    && !in_array($_SESSION['cart']->get_content_type(), array('virtual', 'virtual_weight'))
    && $_SESSION['cart']->count_contents_virtual() > 0
    )
{
  // the shipping page would mark the rejected selection again and skip the automatic selection
  unset($_SESSION['shipping']);
  $messageStack->add_session('checkout_shipping', ERROR_NO_SHIPPING_MODULE_SELECTED);
  xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_SHIPPING, '', 'SSL'));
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