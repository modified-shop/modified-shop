<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommerce(checkout_process.php,v 1.128 2003/05/28); www.oscommerce.com
   (c) 2003 nextcommerce (checkout_process.php,v 1.30 2003/08/24); www.nextcommerce.org
   (c) 2006 XT-Commerce (checkout_process.php 1277 2005-10-01)

   Released under the GNU General Public License
    ----------------------------------------------------------------------------------------
   Third Party contribution:

   Customers Status v3.x  (c) 2002-2003 Copyright Elari elari@free.fr | www.unlockgsm.com/dload-osc/ | CVS : http://cvs.sourceforge.net/cgi-bin/viewcvs.cgi/elari/?sortby=date#dirlist

   Credit Class/Gift Vouchers/Discount Coupons (Version 5.10)
   http://www.oscommerce.com/community/contributions,282
   Copyright (c) Strider | Strider@oscworks.com
   Copyright (c) Nick Stanko of UkiDev.com, nick@ukidev.com
   Copyright (c) Andre ambidex@gmx.net
   Copyright (c) 2001,2002 Ian C Wilson http://www.phesis.org

   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

// use always session_id from URL for payment providers
define('SESSION_FORCE_COOKIE_USE', 'False');

include ('includes/application_top.php');

// stock decrement for downloads
defined('STOCK_LIMITED_DOWNLOADS') or define('STOCK_LIMITED_DOWNLOADS', 'false');

defined('CHECKOUT_LOCK_TIMEOUT') or define('CHECKOUT_LOCK_TIMEOUT', 30);

// include needed functions
require_once (DIR_FS_INC.'xtc_address_label.inc.php');
require_once (DIR_FS_INC.'xtc_order_payable.inc.php');
require_once (DIR_FS_INC.'ip_clearing.inc.php');
require_once (DIR_FS_INC.'xtc_get_vpe_name.inc.php');
require_once (DIR_FS_INC.'xtc_update_products_ordered_count.inc.php');
require_once (DIR_FS_INC.'xtc_set_order_state.inc.php');
require_once (DIR_FS_INC.'xtc_order_lock.inc.php');
require_once (DIR_FS_INC.'xtc_order_booking.inc.php');

// initialize smarty
$smarty = new Smarty();

// a return completes its order only with the payment method of that order; a page in between may have chosen
// another one or none, and the payment page the requirements below send it to would drop the order. The order
// stays with the session for another return
$return_payment = '';
if (isset($_SESSION['tmp_oID']) && is_numeric($_SESSION['tmp_oID']) && isset($_SESSION['customer_id'])) {
  $return_query = xtc_db_query("SELECT payment_class
                                  FROM ".TABLE_ORDERS."
                                 WHERE orders_id = '".(int)$_SESSION['tmp_oID']."'
                                   AND customers_id = '".(int)$_SESSION['customer_id']."'");
  // the order is gone or not the customer's: the same end as further down, before the requirements send the
  // return elsewhere without the notice; only a counted result tells that
  $return_rows = (($return_query !== false) ? xtc_db_num_rows($return_query) : false);
  if ($return_rows !== false && $return_rows < 1) {
    unset($_SESSION['tmp_oID']);
    unset($_SESSION['payment_nonce']);
    unset($_SESSION['disable_products']);
    unset($_SESSION['shipping']);
    unset($_SESSION['payment']);

    xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'checkout_error=not_completed', 'SSL'));
  }
  $return_order = (($return_rows !== false) ? xtc_db_fetch_array($return_query) : false);
  // without an answer the order may be completed or still running, its customer is not told otherwise
  if (!is_array($return_order)) {
    xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'checkout_error=running', 'SSL'));
  }
  // the value the order stored for this selection, see order::cart()
  $session_payment = ((isset($_SESSION['payment']) && $_SESSION['payment'] != '') ? $_SESSION['payment'] : 'no_payment');
  if ($session_payment !== $return_order['payment_class']) {
    xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'checkout_error=not_completed', 'SSL'));
  }
  $return_payment = $return_order['payment_class'];
}

// the key of the attempt as the session had it before this post, the requirements create one where it is missing
$session_nonce = ((isset($_SESSION['payment_nonce'])) ? $_SESSION['payment_nonce'] : '');

require (DIR_WS_INCLUDES.'checkout_requirements.php');

// load selected payment module
require_once(DIR_WS_CLASSES.'payment.php');
// the confirmed selection, the constructor puts the only active module into the session
$confirmed_payment = ((isset($_SESSION['payment'])) ? $_SESSION['payment'] : '');
$payment_modules = new payment($_SESSION['payment']);

// only the module of a returning order checks its payment, without it loaded and active nothing would
if ($return_payment != ''
    && $return_payment != 'no_payment'
    && (!isset($payment_modules->selected_module)
        || !isset($GLOBALS[$payment_modules->selected_module])
        || !is_object($GLOBALS[$payment_modules->selected_module])
        || $GLOBALS[$payment_modules->selected_module]->enabled != true
        )
    )
{
  // the constructor may have put the only active module into the session, a later return needs the order's
  $_SESSION['payment'] = $return_payment;
  xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'checkout_error=not_completed', 'SSL'));
}

$wallet_express_checkout = (isset($_SESSION['paypal']['wallet_express'])
                            && $_SESSION['paypal']['wallet_express'] === true);
if ($wallet_express_checkout) {
  $selected_payment_module = isset($_SESSION['payment']) && is_string($_SESSION['payment']) ? $_SESSION['payment'] : '';
  if (!in_array($selected_payment_module, array('paypalapplepay', 'paypalgooglepay'), true)
      || !isset($GLOBALS[$selected_payment_module])
      || !is_object($GLOBALS[$selected_payment_module])
      || $GLOBALS[$selected_payment_module]->enabled !== true
      )
  {
    unset($_SESSION['paypal']);
    unset($_SESSION['payment_nonce']);
    unset($_SESSION['payment']);
    $messageStack->add_session('checkout_payment', ERROR_NO_PAYMENT_MODULE_SELECTED);
    xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, '', 'SSL'));
  }
}

// a payment module that switched itself off after the confirmation skips before_process(), no order without it
if (isset($payment_modules->selected_module)
    && isset($GLOBALS[$payment_modules->selected_module])
    && is_object($GLOBALS[$payment_modules->selected_module])
    && $GLOBALS[$payment_modules->selected_module]->enabled == false
    )
{
  $messageStack->add_session('global', ERROR_NO_PAYMENT_MODULE_SELECTED);
  xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, '', 'SSL'));
}

// a selection the constructor did not load has no payment step either, a rejected confirmation leaves it in the
// session; only no selection and no_payment get by without a module
$selected_payment = (isset($_SESSION['payment']) ? $_SESSION['payment'] : '');
if (!in_array($selected_payment, array('', 'no_payment'), true)
    && (!is_string($selected_payment)
        || !isset($payment_modules->selected_module)
        || $payment_modules->selected_module !== $selected_payment
        || !isset($GLOBALS[$selected_payment])
        || !is_object($GLOBALS[$selected_payment])
        )
    )
{
  unset($_SESSION['payment']);
  $messageStack->add_session('checkout_payment', ERROR_NO_PAYMENT_MODULE_SELECTED);
  xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, '', 'SSL'));
}

// if no shipping method has been selected, redirect the customer to the shipping page
if (!isset($_SESSION['shipping'])) {
  xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_SHIPPING, '', 'SSL'));
}

// load the selected shipping module
require_once(DIR_WS_CLASSES.'shipping.php');
$shipping_modules = new shipping($_SESSION['shipping']);

require_once(DIR_WS_CLASSES.'order.php');
$order = new order();

// the payment class was built before the order, a new order needs a payment method its restrictions allow; only
// a return whose order and payment method were confirmed above keeps the method of its order
if ($return_payment == ''
    && isset($_SESSION['payment'])
    && is_string($_SESSION['payment'])
    && !$payment_modules->is_allowed($_SESSION['payment'])
    )
{
  // the same cleanup as for an invalid wallet payment above
  if ($wallet_express_checkout) {
    unset($_SESSION['paypal']);
    unset($_SESSION['payment_nonce']);
  }
  unset($_SESSION['payment']);
  $messageStack->add_session('checkout_payment', ERROR_NO_PAYMENT_MODULE_SELECTED);
  xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, '', 'SSL'));
}

// one checkout attempt may only ever result in one order, and one order is
// only ever completed once: a return lines up behind the lock of its order,
// a new order behind the lock of its attempt until it holds its own order;
// both sit on the one lock connection of the request and end with it, and
// both come before the payment module, which may create the payment at its
// provider: a request that stops here has started nothing there
$checkout_lock = '';
$checkout_locked = false;
$checkout_held = '';
$checkout_nonce = ((isset($_SESSION['payment_nonce'])) ? $_SESSION['payment_nonce'] : '');
if (isset($_SESSION['tmp_oID']) && is_numeric($_SESSION['tmp_oID'])) {
  // a return is known by its order, the session may have lost its nonce
  $checkout_locked = (xtc_order_lock($_SESSION['tmp_oID'], CHECKOUT_LOCK_TIMEOUT) === true);
  if ($checkout_locked === true) {
    $checkout_held = xtc_order_lock_name($_SESSION['tmp_oID']);
  }
} elseif ($checkout_nonce != '') {
  if (xtc_order_lock_link() === true) {
    $lock_query = xtc_db_query("SELECT GET_LOCK('".xtc_db_input('MODchk_'.$checkout_nonce)."', ".(int)CHECKOUT_LOCK_TIMEOUT.") AS checkout_lock", 'order_lock_link');
    $lock = xtc_db_fetch_array($lock_query);
    $checkout_locked = (is_array($lock) && isset($lock['checkout_lock']) && $lock['checkout_lock'] == '1');
  }

  // never release a lock this request does not own
  if ($checkout_locked === true) {
    $checkout_lock = 'MODchk_'.$checkout_nonce;
  }
}

if (isset($_SESSION['tmp_oID']) && is_numeric($_SESSION['tmp_oID'])) {
  // a completed checkout is not completed again, its mail went out already
  $check_query = xtc_db_query("SELECT orders_date_finished
                                 FROM ".TABLE_ORDERS."
                                WHERE orders_id = '".(int)$_SESSION['tmp_oID']."'
                                  AND customers_id = '".(int)$_SESSION['customer_id']."'");

  // without an answer the order may be completed already, the payment module must not run for it again; only a
  // counted result tells that it is gone
  $check_rows = (($check_query !== false) ? xtc_db_num_rows($check_query) : false);
  if ($check_rows === false) {
    session_abort();
    xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'checkout_error=running', 'SSL'));
  }
  $check = (($check_rows > 0) ? xtc_db_fetch_array($check_query) : false);
  // a row without its fields leaves open whether the order is completed
  if ($check_rows > 0 && !is_array($check)) {
    session_abort();
    xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'checkout_error=running', 'SSL'));
  }

  if ($checkout_locked !== true
      || ($check !== false && xtc_not_null($check['orders_date_finished']))
      )
  {
    session_abort();

    // without the lock another request is completing this order right now
    if ($checkout_locked !== true) {
      xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'checkout_error=running', 'SSL'));
    }

    xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_SUCCESS, '', 'SSL'));
  }

  // the order of this return is gone or not the customer's, nothing may be completed for it
  if ($check === false) {
    unset($_SESSION['tmp_oID']);
    unset($_SESSION['payment_nonce']);
    unset($_SESSION['disable_products']);
    // a repeated call of the return needs a new selection, not a new order; the shipping page can pick a
    // shipping method on its own, the payment method only the customer
    unset($_SESSION['shipping']);
    unset($_SESSION['payment']);

    $messageStack->add_session('shopping_cart', TEXT_CHECKOUT_ORDER_NOT_FOUND, 'info');
    xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, '', 'SSL'));
  }
} elseif ($checkout_nonce != '') {
  // a stop is recorded in the checkout state of the order, without the state columns there is none to tell
  $check_query = xtc_db_query("SELECT o.orders_id,
                                      o.orders_status,
                                      o.orders_date_finished,
                                      ".((xtc_order_state_available() === true) ? "o.orders_checkout_state" : "'".ORDER_CHECKOUT_STATE_NONE."' AS orders_checkout_state")."
                                 FROM ".TABLE_ORDERS." o
                                WHERE o.customers_id = '".(int)$_SESSION['customer_id']."'
                                  AND o.orders_ident_key = '".xtc_db_input($checkout_nonce)."'");

  // without an answer the key may have its order already, the payment module must not start on it; only a counted
  // result tells that it has none
  $check_rows = (($check_query !== false) ? xtc_db_num_rows($check_query) : false);
  if ($check_rows === false) {
    session_abort();
    xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'checkout_error=running', 'SSL'));
  }
  $check = (($check_rows > 0) ? xtc_db_fetch_array($check_query) : false);
  // a row without its fields leaves open whether the key has its order
  if ($check_rows > 0 && !is_array($check)) {
    session_abort();
    xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'checkout_error=running', 'SSL'));
  }

  // this attempt has its order, and only a completed checkout is reported
  // as one: a missing marker means the payment is still running, gave up
  // or died, and none of that is a success
  if ($check !== false) {
    session_abort();

    if (!xtc_not_null($check['orders_date_finished'])) {
      // only the recorded stop ends an attempt, a new one starts on the payment page; status, items and history of a
      // running order can look like a stopped one until its bookings follow
      if ((int)$check['orders_checkout_state'] === (int)ORDER_CHECKOUT_STATE_REVERTED) {
        xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'checkout_error=not_completed', 'SSL'));
      }
      xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'checkout_error=running', 'SSL'));
    }

    xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_SUCCESS, '', 'SSL'));
  }

  // no order yet, but another request is creating it right now
  if ($checkout_locked !== true) {
    session_abort();
    xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'checkout_error=running', 'SSL'));
  }
}

// load the before_process function from the payment modules
$payment_modules->before_process();

// the payment module may have waited long for its provider, a server with a short wait_timeout may have closed the idle
// lock connection meanwhile and let go of the lock; a return completes only while it holds it, a new order finds out
// when it takes the lock of its order and stays as a stopped attempt
if ($checkout_held != '' && xtc_order_lock_held($checkout_held) !== true) {
  session_abort();
  xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'checkout_error=running', 'SSL'));
}

require_once(DIR_WS_CLASSES.'order_total.php');
$order_total_modules = new order_total();
$order_totals = $order_total_modules->process();

// a new order without payment needs nothing left to pay; the credit or coupon that covered it on the confirmation
// may have shrunk since; the amount is the one the payment page and the confirmation decide with, at the precision
// the order stores
if ($return_payment == ''
    && ($confirmed_payment === 'no_payment' || $order->info['payment_method'] == 'no_payment')
    && round(xtc_order_payable($order), 4) > 0
    )
{
  unset($_SESSION['payment']);
  unset($_SESSION['credit_covers']);
  $messageStack->add_session('checkout_payment', ERROR_NO_PAYMENT_MODULE_SELECTED);
  xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, '', 'SSL'));
}

// check if tmp order id exists
if (isset($_SESSION['tmp_oID']) && is_numeric($_SESSION['tmp_oID'])) {
  $tmp = false;
  $insert_id = $_SESSION['tmp_oID'];
} else {
  // a return confirmed above whose order left the session on the way was not checked as a new order
  if ($return_payment != '') {
    xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'checkout_error=not_completed', 'SSL'));
  }

  // check if tmp order need to be created
  if (isset(${$_SESSION['payment']}->form_action_url) && ${$_SESSION['payment']}->tmpOrders) {
    $tmp = true;
    $orders_status_id = ${$_SESSION['payment']}->tmpStatus;
  } else {
    $tmp = false;
  }

  if ($_SESSION['customers_status']['customers_status_ot_discount_flag'] == '1' 
      && $_SESSION['customers_status']['customers_status_ot_discount'] != '0.00'
      && defined('MODULE_ORDER_TOTAL_DISCOUNT_STATUS')
      && MODULE_ORDER_TOTAL_DISCOUNT_STATUS == 'true'
      ) 
  {
    $discount = $_SESSION['customers_status']['customers_status_ot_discount'];
  } else {
    $discount = '0.00';
  }

  $sql_data_array = array(
    'customers_id' => $_SESSION['customer_id'],
    'customers_name' => $order->customer['firstname'].' '.$order->customer['lastname'],
    'customers_firstname' => $order->customer['firstname'],
    'customers_lastname' => $order->customer['lastname'],
    'customers_gender' => $order->customer['gender'], 
    'customers_cid' => $order->customer['csID'],
    'customers_vat_id' => $_SESSION['customer_vat_id'],
    'customers_company' => $order->customer['company'],
    'customers_status' => $_SESSION['customers_status']['customers_status_id'],
    'customers_status_name' => $_SESSION['customers_status']['customers_status_name'],
    'customers_status_image' => $_SESSION['customers_status']['customers_status_image'],
    'customers_status_discount' => $discount,
    'customers_street_address' => $order->customer['street_address'],
    'customers_suburb' => $order->customer['suburb'],
    'customers_city' => $order->customer['city'],
    'customers_postcode' => $order->customer['postcode'],
    'customers_state' => ((isset($order->customer['state'])) ? $order->customer['state'] : ''),
    'customers_country' => $order->customer['country']['title'],
    'customers_telephone' => $order->customer['telephone'],
    'customers_email_address' => $order->customer['email_address'],
    'customers_country_iso_code_2' => $order->customer['country']['iso_code_2'],
    'customers_address_format_id' => $order->customer['format_id'],
    
    'delivery_name' => $order->delivery['firstname'].' '.$order->delivery['lastname'],
    'delivery_firstname' => $order->delivery['firstname'],
    'delivery_lastname' => $order->delivery['lastname'],
    'delivery_gender' => $order->delivery['gender'],
    'delivery_company' => $order->delivery['company'],
    'delivery_street_address' => $order->delivery['street_address'],
    'delivery_suburb' => $order->delivery['suburb'],
    'delivery_city' => $order->delivery['city'],
    'delivery_postcode' => $order->delivery['postcode'],
    'delivery_state' => ((isset($order->delivery['state'])) ? $order->delivery['state'] : ''),
    'delivery_country' => $order->delivery['country']['title'],
    'delivery_country_iso_code_2' => $order->delivery['country']['iso_code_2'],
    'delivery_address_format_id' => $order->delivery['format_id'],
    
    'billing_name' => $order->billing['firstname'].' '.$order->billing['lastname'],
    'billing_firstname' => $order->billing['firstname'],
    'billing_lastname' => $order->billing['lastname'],
    'billing_gender' => $order->billing['gender'],
    'billing_company' => $order->billing['company'],
    'billing_street_address' => $order->billing['street_address'],
    'billing_suburb' => $order->billing['suburb'],
    'billing_city' => $order->billing['city'],
    'billing_postcode' => $order->billing['postcode'],
    'billing_state' => ((isset($order->billing['state'])) ? $order->billing['state'] : ''),
    'billing_country' => $order->billing['country']['title'],
    'billing_country_iso_code_2' => $order->billing['country']['iso_code_2'],
    'billing_address_format_id' => $order->billing['format_id'],
    
    'payment_method' => $order->info['payment_method'],
    'payment_class' => $order->info['payment_class'],
    'shipping_method' => $order->info['shipping_method'],
    'shipping_class' => $order->info['shipping_class'],
    'date_purchased' => 'now()',
    'orders_status' => (($tmp == true) ? $orders_status_id : $order->info['order_status']),
    'currency' => $order->info['currency'],
    'currency_value' => $order->info['currency_value'],
    'account_type' => $_SESSION['account_type'],
    'conversion_type' => 1,
    'customers_ip' => ip_clearing($_SESSION['tracking']['ip']),
    'language' => $_SESSION['language'],
    'languages_id' => (int)$_SESSION['languages_id'],
    'comments' => $order->info['comments'],
    'content_type' => $order->content_type,
    'orders_source' => 'shop',
  );

  // refID
  $refID = '';
  if (isset($_SESSION['tracking']['refID'])) {
    $refID = $_SESSION['tracking']['refID'];
  } else {
    // with the module the account keeps its campaign only for the set number of days
    $campaign_join = '';
    if (defined('MODULE_CAMPAIGN_TRACKING_STATUS')
        && MODULE_CAMPAIGN_TRACKING_STATUS == 'true'
        && defined('MODULE_CAMPAIGN_TRACKING_ACCOUNT_DAYS')
        && (int)MODULE_CAMPAIGN_TRACKING_ACCOUNT_DAYS > 0
        )
    {
      $campaign_join = "JOIN ".TABLE_CUSTOMERS_INFO." ci
                             ON ci.customers_info_id = c.customers_id
                                AND ci.customers_info_date_account_created > DATE_SUB(NOW(), INTERVAL ".(int)MODULE_CAMPAIGN_TRACKING_ACCOUNT_DAYS." DAY)";
    }
    $campaign_query = xtc_db_query("SELECT cp.campaigns_refID
                                      FROM ".TABLE_CUSTOMERS." c
                                      JOIN ".TABLE_CAMPAIGNS." cp
                                           ON cp.campaigns_id = c.refferers_id
                                      ".$campaign_join."
                                     WHERE c.customers_id = '".(int)$_SESSION['customer_id']."'");
    if (xtc_db_num_rows($campaign_query) > 0) {
      $campaign = xtc_db_fetch_array($campaign_query);
      $refID = $campaign['campaigns_refID'];
    }
  }
  
  if ($refID != '') {
    $sql_data_array['campaign'] = $refID;
  }

  // the key lets a repeated attempt find this order instead of adding one
  if ($checkout_nonce != '') {
    $sql_data_array['orders_ident_key'] = $checkout_nonce;
  }
  
  // check if late or direct sale
  $customers_logon_query = xtc_db_query("SELECT customers_info_number_of_logons
                                           FROM ".TABLE_CUSTOMERS_INFO."
                                          WHERE customers_info_id  = '".(int)$_SESSION['customer_id']."'");
  $customers_logon = xtc_db_fetch_array($customers_logon_query);
  if ($customers_logon['customers_info_number_of_logons'] > 1) {
    $sql_data_array['conversion_type'] = 2;
  }
  
  // the order is created with its state, its bookings follow
  if (xtc_order_state_available()) {
    $sql_data_array['orders_checkout_state'] = ORDER_CHECKOUT_STATE_CREATED;
  }

  // the id of this insert, a query hook may write behind it on the same connection
  $insert_info = null;
  xtc_db_perform(TABLE_ORDERS, $sql_data_array, 'insert', '', 'db_link', $insert_info);
  $insert_id = ((is_array($insert_info) && isset($insert_info['insert_id'])) ? $insert_info['insert_id'] : xtc_db_insert_id());

  // the order is held until the request ends, also while the payment module asks for the money; nothing is booked
  // for an order this request cannot hold, and the session learns of the order only once it is held. No other
  // request knows the new number, so the checkout does not wait: the main connection would sit idle meanwhile, and a
  // short wait_timeout of the server could close it before the bookings
  if (xtc_order_lock($insert_id, 0) !== true) {
    $customer_id = (int)$_SESSION['customer_id'];
    // first, so the session stays as before the post even if the steps below fail
    session_abort();
    // a key this post created stays, a repeated post finds the stopped attempt by it; it goes only into the session as
    // it was, a read that lost its content would otherwise be written back without login and cart
    if ($checkout_nonce != '' && $checkout_nonce !== $session_nonce && session_start()) {
      if (isset($_SESSION['customer_id'])
          && (int)$_SESSION['customer_id'] === $customer_id
          && ((isset($_SESSION['payment_nonce'])) ? $_SESSION['payment_nonce'] : '') === $session_nonce
          )
      {
        $_SESSION['payment_nonce'] = $checkout_nonce;
      } else {
        session_abort();
      }
    }

    // so far its row is all there is of it; the row stays as the stopped attempt, its key keeps a repeated
    // submission from starting the payment module again, and status 0 keeps it out of the customer account
    $stop_info = null;
    xtc_db_query("UPDATE ".TABLE_ORDERS."
                     SET orders_status = '0',
                         last_modified = now()
                   WHERE orders_id = '".(int)$insert_id."'
                     AND customers_id = '".$customer_id."'
                     ".(($checkout_nonce != '') ? "AND orders_ident_key = '".xtc_db_input($checkout_nonce)."'" : ''), 'db_link', $stop_info);
    if (is_array($stop_info) && $stop_info['success'] === true && $stop_info['affected_rows'] == 1) {
      // the stop is recorded apart from any text, before the note that needs the language file
      xtc_set_order_state($insert_id, array('checkout' => ORDER_CHECKOUT_STATE_CREATED), array('checkout' => ORDER_CHECKOUT_STATE_REVERTED), 'checkout', 'order lock');
      // the payment module may have started the payment at its provider already, the note tells the shop
      $sql_data_array = array(
        'orders_id' => $insert_id,
        'orders_status_id' => 0,
        'date_added' => 'now()',
        'customer_notified' => 0,
        'comments' => TEXT_CHECKOUT_STOPPED_LOCK,
      );
      xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array);
    }
    xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'checkout_error=not_completed', 'SSL'));
  }

  // it carries the key of the attempt, a repeated attempt finds it without the lock of the attempt, which old servers
  // drop here anyway
  if ($checkout_lock != '') {
    xtc_db_query("SELECT RELEASE_LOCK('".xtc_db_input($checkout_lock)."')", 'order_lock_link');
    $checkout_lock = '';
  }
  // after the queries above, a request that ends on one of them leaves no return to this order in the session
  $_SESSION['tmp_oID'] = $insert_id;

  // the result of an earlier checkout is no longer the one to show
  unset($_SESSION['last_order']);

  // the order has its id, but nothing is booked yet
  foreach(auto_include(DIR_FS_CATALOG.'includes/extra/checkout/checkout_process_order_insert/','php') as $file) require ($file);

  for ($i = 0, $n = sizeof($order_totals); $i < $n; $i ++) {
    $sql_data_array = array(
      'orders_id' => $insert_id,
      'title' => $order_totals[$i]['title'],
      'text' => $order_totals[$i]['text'],
      'value' => $order_totals[$i]['value'],
      'class' => $order_totals[$i]['code'],
      'sort_order' => $order_totals[$i]['sort_order']
    );
    xtc_db_perform(TABLE_ORDERS_TOTAL, $sql_data_array);
  }

  // the credit is debited before the payment starts and before anything else is booked for the order,
  // so the provider never gets a deduction the balance does not cover
  $credit_booked = $order_total_modules->book_credit();
  if ($credit_booked !== true) {
    // a language pack without these texts gets the English ones
    defined('TEXT_GV_CHECKOUT_STOPPED_BALANCE') OR define('TEXT_GV_CHECKOUT_STOPPED_BALANCE', 'The checkout was stopped because the credit balance no longer covered the deduction. No balance was debited, the order has no items. Please cancel an authorization at the payment service.');
    defined('TEXT_GV_CHECKOUT_STOPPED_FAILED') OR define('TEXT_GV_CHECKOUT_STOPPED_FAILED', 'The checkout was stopped because the credit deduction could not be recorded. The balance is unchanged, the order has no items. Please cancel an authorization at the payment service.');
    defined('TEXT_GV_CHECKOUT_STOPPED_LOST') OR define('TEXT_GV_CHECKOUT_STOPPED_LOST', 'The checkout was stopped because the credit deduction could neither be recorded nor booked back. The deduction of this order is debited from the balance of the customer and has to be credited again, the order has no items. Please cancel an authorization at the payment service.');
    defined('ERROR_GV_BALANCE_CHANGED') OR define('ERROR_GV_BALANCE_CHANGED', 'Your credit balance has changed and no longer covers the deduction of this order. Please check your payment.');
    defined('ERROR_GV_BOOKING_FAILED') OR define('ERROR_GV_BOOKING_FAILED', 'Your credit balance could not be applied just now and is unchanged. Please try again.');
    defined('ERROR_GV_BOOKING_LOST') OR define('ERROR_GV_BOOKING_LOST', 'Your credit balance could not be applied just now. Please contact us so that we can check your balance.');
    // another checkout spent the balance after the totals were computed, or the debit could not be recorded;
    // the order keeps its row and totals with a note, a provider may know its number already and a debit
    // that could not be undone needs it to be found, nothing else is booked for it yet
    $credit_note = (($credit_booked === false) ? TEXT_GV_CHECKOUT_STOPPED_BALANCE : (($credit_booked === 'lost') ? TEXT_GV_CHECKOUT_STOPPED_LOST : TEXT_GV_CHECKOUT_STOPPED_FAILED));
    // status 0 keeps the stopped order out of the customer account and marks it in the administration
    xtc_db_query("UPDATE ".TABLE_ORDERS."
                     SET orders_status = '0'
                   WHERE orders_id = '".(int)$insert_id."'");
    $sql_data_array = array(
      'orders_id' => $insert_id,
      'orders_status_id' => 0,
      'date_added' => 'now()',
      'customer_notified' => 0,
      'comments' => $credit_note,
    );
    xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array);

    // the old key still finds this order, the next attempt needs its own
    unset($_SESSION['tmp_oID']);
    $_SESSION['payment_nonce'] = md5(uniqid((string)rand(), true));

    // the balance may cover less now, so the next confirmation decides on the payment again
    unset($_SESSION['credit_covers']);
    if (isset($_SESSION['payment']) && $_SESSION['payment'] == 'no_payment') {
      unset($_SESSION['payment']);
    }

    $credit_error = (($credit_booked === false) ? ERROR_GV_BALANCE_CHANGED : (($credit_booked === 'lost') ? ERROR_GV_BOOKING_LOST : ERROR_GV_BOOKING_FAILED));
    $messageStack->add_session('checkout_payment', $credit_error);
    xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, '', 'SSL'));
  }

  $sql_data_array = array(
    'orders_id' => $insert_id,
    'orders_status_id' => $order->info['order_status'],
    'date_added' => 'now()',
    'customer_notified' => 0,
    'comments' => $order->info['comments']
  );
  xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array);

  $_SESSION['disable_products'] = array();
  for ($i = 0, $n = sizeof($order->products); $i < $n; $i ++) {
    // the stock is booked before the position is written, its records get the position afterwards
    $position_bookings = array();

    // Stock Update
    if (STOCK_LIMITED == 'true') {
      $stock_download_check = (DOWNLOAD_ENABLED == 'true' && STOCK_LIMITED_DOWNLOADS == 'false');
      if ($stock_download_check) {
        $add_stock_query_raw = '';
        $products_attributes = $order->products[$i]['attributes'];
        if (is_array($products_attributes)) {
          $add_stock_query_raw .= " AND pa.options_id = '".$products_attributes[0]['option_id']."' AND pa.options_values_id = '".$products_attributes[0]['value_id']."'";
        }
        $stock_query_raw = "SELECT p.products_quantity, 
                                   pad.products_attributes_filename
                              FROM ".TABLE_PRODUCTS." p
                         LEFT JOIN ".TABLE_PRODUCTS_ATTRIBUTES." pa 
                                   ON p.products_id = pa.products_id
                                      ".$add_stock_query_raw."
                         LEFT JOIN ".TABLE_PRODUCTS_ATTRIBUTES_DOWNLOAD." pad 
                                   ON pa.products_attributes_id = pad.products_attributes_id
                             WHERE p.products_id = '".xtc_get_prid($order->products[$i]['id'])."'";
        // Will work with only one option for downloadable products
        // otherwise, we have to build the query dynamically with a loop
        $stock_query = xtc_db_query($stock_query_raw);
        $stock_values = xtc_db_fetch_array($stock_query);
      } else {
        $stock_values = false;
      }

      // a failed download check books nothing
      if (!$stock_download_check || is_array($stock_values)) {
        // do not decrement quantities if products_attributes_filename exists
        if (!$stock_download_check || !$stock_values['products_attributes_filename']) {
          // one statement, so two checkouts at the same time both take their units
          $stock_booking = xtc_order_booking_query(xtc_order_booking_rows($insert_id, 0, 'stock', xtc_get_prid($order->products[$i]['id']), (int)$order->products[$i]['qty']),
                                                   "UPDATE ".TABLE_PRODUCTS."
                                                       SET products_quantity = products_quantity - ".(int)$order->products[$i]['qty']."
                                                     WHERE products_id = '".xtc_get_prid($order->products[$i]['id'])."'");
          $position_bookings = array_merge($position_bookings, $stock_booking['ids']);
        }

        // the switch-off checks the stock in its own statement, so no separate read decides it
        if (STOCK_CHECKOUT_UPDATE_PRODUCTS_STATUS == 'true') {
          $_SESSION['disable_products'][] = xtc_get_prid($order->products[$i]['id']);
        }
      }
    }

    // update product ordered
    $position_bookings = array_merge($position_bookings, xtc_update_products_ordered_count($order->products[$i]['id'], $order->products[$i]['qty'], $insert_id));
    
    $sql_data_array = array(
      'orders_id' => $insert_id,
      'products_id' => xtc_get_prid($order->products[$i]['id']),
      'products_model' => $order->products[$i]['model'],
      'products_ean' => $order->products[$i]['ean'],
      'products_name' => $order->products[$i]['name'],
      'products_price' => $order->products[$i]['price'],
      'products_price_origin' => $order->products[$i]['price_origin'],
      'products_shipping_time' => strip_tags($order->products[$i]['shipping_time']),
      'products_discount_made' => $order->products[$i]['discount_allowed'],
      'final_price' => $order->products[$i]['final_price'],
      'products_tax' => $order->products[$i]['tax'],
      'products_quantity' => $order->products[$i]['qty'],
      'allow_tax' => $order->info['allow_tax'],
      'products_order_description' => $order->products[$i]['order_description'],
      'products_weight' => $order->products[$i]['weight'],
      'products_weight_origin' => $order->products[$i]['weight_origin'],
    );
    
    if ($order->products[$i]['vpe_status'] == 1) {
      $sql_data_array['products_vpe'] = xtc_get_vpe_name($order->products[$i]['vpe_id']);
      $sql_data_array['products_vpe_value'] = $order->products[$i]['vpe_value'];
    }
    
    foreach(auto_include(DIR_FS_CATALOG.'includes/extra/checkout/checkout_process_products/','php') as $file) require ($file);
    // the id of this insert, a query hook may write behind it on the same connection
    $products_insert_info = null;
    xtc_db_perform(TABLE_ORDERS_PRODUCTS, $sql_data_array, 'insert', '', 'db_link', $products_insert_info);
    $order_products_id = ((is_array($products_insert_info) && isset($products_insert_info['insert_id'])) ? $products_insert_info['insert_id'] : xtc_db_insert_id());
    xtc_order_booking_assign($position_bookings, $order_products_id);

    // update specials quantity
    if ($_SESSION['customers_status']['customers_status_specials'] == '1') {
      $specials_query = xtc_db_query("SELECT specials_id,
                                             products_id,
                                             specials_quantity,
                                             specials_date_added
                                        FROM ".TABLE_SPECIALS."
                                       WHERE products_id = '".xtc_get_prid($order->products[$i]['id'])."'
                                             ".SPECIALS_CONDITIONS);
      if (xtc_db_num_rows($specials_query)) {
        $specials = xtc_db_fetch_array($specials_query);
        if ($specials['specials_quantity'] != 0) {
          // the record comes first, without the state column it follows the update as before;
          // taken also without its record: the order editor gives a position without one back to every special
          $specials_booking_id = xtc_order_booking_start($insert_id, 'specials', $specials['specials_id'], (int)$order->products[$i]['qty'], $order_products_id, $specials['specials_date_added']);

          // one statement, so two checkouts at the same time both take their units
          // specials_sold_out marks a special the checkout switched off, assigned first to read the old values
          xtc_db_query("UPDATE ".TABLE_SPECIALS." 
                           SET specials_sold_out = IF(status = '1' AND specials_quantity - ".(int)$order->products[$i]['qty']." < 1, '1', specials_sold_out),
                               status = IF(specials_quantity - ".(int)$order->products[$i]['qty']." < 1, '0', status),
                               specials_quantity = specials_quantity - ".(int)$order->products[$i]['qty']."
                         WHERE specials_id = '".(int)$specials['specials_id']."' ", 'db_link', $specials_query_info);

          // a removed order gives the quantity back
          $specials_booked = (is_array($specials_query_info) && $specials_query_info['affected_rows'] == 1);
          if ($specials_booking_id !== false) {
            xtc_order_booking_finish($specials_booking_id, $specials_booked);
          } elseif ($specials_booked && xtc_order_bookings_tracked() !== true) {
            $booking_data_array = array(
              'orders_id' => $insert_id,
              'orders_products_id' => $order_products_id,
              'class' => 'specials',
              'reference_id' => $specials['specials_id'],
              'value' => (int)$order->products[$i]['qty'],
            );
            // the creation date tells this special from a later one that got its id again
            if (xtc_not_null($specials['specials_date_added'])) {
              $booking_data_array['reference_date'] = $specials['specials_date_added'];
            }
            xtc_db_perform(TABLE_ORDERS_BOOKINGS, $booking_data_array);
          }

          // read by the zettle hook in checkout_process_products_end, after the update,
          // so the last of two checkouts at the same time sees the sell-out
          $specials_quantity = ($specials['specials_quantity'] - $order->products[$i]['qty']);
          $specials_quantity_query = xtc_db_query("SELECT specials_quantity
                                                     FROM ".TABLE_SPECIALS."
                                                    WHERE specials_id = '".(int)$specials['specials_id']."'");
          $specials_quantity_array = xtc_db_fetch_array($specials_quantity_query);
          if (is_array($specials_quantity_array)) {
            $specials_quantity = (int)$specials_quantity_array['specials_quantity'];
          }
        }
      }
    }

    $order_total_modules->update_credit_account($i);

    $attributes_exist = '0';
    $products_ordered_attributes = '';
    if (isset($order->products[$i]['attributes'])) {
      $attributes_exist = '1';
      $order->products[$i]['attributes'] = array_values($order->products[$i]['attributes']); // reset keys for $j
      for ($j = 0, $n2 = sizeof($order->products[$i]['attributes']); $j < $n2; $j ++) {

        // update attribute stock
        $update_attr_stock = false;
        if (STOCK_LIMITED == 'true'
            && isset($order->products[$i]['attributes'][$j]['value_id'])
            && isset($order->products[$i]['attributes'][$j]['option_id'])
            ) 
        {
          $update_attr_stock = true;
          if (DOWNLOAD_ENABLED == 'true' && STOCK_LIMITED_DOWNLOADS == 'false') {
            $attr_stock_query = xtc_db_query("SELECT pad.products_attributes_filename
                                                FROM ".TABLE_PRODUCTS_ATTRIBUTES." pa 
                                                JOIN ".TABLE_PRODUCTS_ATTRIBUTES_DOWNLOAD." pad 
                                                     ON pa.products_attributes_id=pad.products_attributes_id
                                               WHERE pa.products_id = '".xtc_get_prid($order->products[$i]['id'])."'
                                                 AND pa.options_id = '".$order->products[$i]['attributes'][$j]['option_id']."'
                                                 AND pa.options_values_id = '".$order->products[$i]['attributes'][$j]['value_id']."'");
            $update_attr_stock = ((xtc_db_num_rows($attr_stock_query) > 0) ? false : true);
          }
        }
        
        // update attribute stock
        $attributes_booking = array('applied' => false, 'ids' => array());
        if ($update_attr_stock === true) {
          // its record stays in progress until it names the option row written below
          $attributes_booking = xtc_order_booking_query(xtc_order_booking_rows($insert_id, $order_products_id, 'attributes_stock', 0, (int)$order->products[$i]['qty']),
                                  "UPDATE ".TABLE_PRODUCTS_ATTRIBUTES."
                                      SET attributes_stock = attributes_stock - '".$order->products[$i]['qty']."'
                                    WHERE products_id = '".xtc_get_prid($order->products[$i]['id'])."'
                                      AND options_values_id = '".$order->products[$i]['attributes'][$j]['value_id']."'
                                      AND options_id = '".$order->products[$i]['attributes'][$j]['option_id']."'
                                  ", true);
        }

        // attributes
        $sql_data_array = array(
          'orders_id' => $insert_id,
          'orders_products_id' => $order_products_id,
          'products_options' => $order->products[$i]['attributes'][$j]['option'],
          'products_options_values' => $order->products[$i]['attributes'][$j]['value'],
          'attributes_model' => $order->products[$i]['attributes'][$j]['model'],
          'attributes_ean' => $order->products[$i]['attributes'][$j]['ean'],
          'options_values_price' => $order->products[$i]['attributes'][$j]['price'],
          'price_prefix' => $order->products[$i]['attributes'][$j]['prefix'],
          'options_values_weight' => $order->products[$i]['attributes'][$j]['weight'],
          'weight_prefix' => $order->products[$i]['attributes'][$j]['weight_prefix'],          
          'orders_products_options_id' => $order->products[$i]['attributes'][$j]['option_id'],
          'orders_products_options_values_id' => $order->products[$i]['attributes'][$j]['value_id'],
        );

        foreach(auto_include(DIR_FS_CATALOG.'includes/extra/checkout/checkout_process_attributes/','php') as $file) require ($file);
        // the id of this insert, a query hook may write behind it on the same connection
        xtc_db_perform(TABLE_ORDERS_PRODUCTS_ATTRIBUTES, $sql_data_array, 'insert', '', 'db_link', $attributes_insert_info);
        if (count($attributes_booking['ids']) > 0) {
          xtc_order_booking_reference($attributes_booking['ids'], ((is_array($attributes_insert_info)) ? $attributes_insert_info['insert_id'] : 0), $attributes_booking['applied']);
        }

        // attributes download
        if (DOWNLOAD_ENABLED == 'true') {
          $attributes_dl_query = xtc_db_query("SELECT pad.products_attributes_maxdays,
                                                      pad.products_attributes_maxcount,
                                                      pad.products_attributes_filename
                                                 FROM ".TABLE_PRODUCTS_ATTRIBUTES." pa
                                            LEFT JOIN ".TABLE_PRODUCTS_ATTRIBUTES_DOWNLOAD." pad
                                                   ON pa.products_attributes_id = pad.products_attributes_id
                                                WHERE pa.products_id = '".$order->products[$i]['id']."'
                                                  AND pa.options_id = '".$order->products[$i]['attributes'][$j]['option_id']."'
                                                  AND pa.options_values_id = '".$order->products[$i]['attributes'][$j]['value_id']."'
                                             ");
          $attributes_dl_array = xtc_db_fetch_array($attributes_dl_query);
          if (isset($attributes_dl_array['products_attributes_filename']) && xtc_not_null($attributes_dl_array['products_attributes_filename'])) {
            $sql_data_array = array(
              'orders_id' => $insert_id,
              'orders_products_id' => $order_products_id,
              'orders_products_filename' => $attributes_dl_array['products_attributes_filename'],
              'download_maxdays' => $attributes_dl_array['products_attributes_maxdays'],
              'download_count' => $attributes_dl_array['products_attributes_maxcount'],
              'download_key' => bin2hex(random_bytes(16))
            );
            
            foreach(auto_include(DIR_FS_CATALOG.'includes/extra/checkout/checkout_process_download/','php') as $file) require ($file);
            xtc_db_perform(TABLE_ORDERS_PRODUCTS_DOWNLOAD, $sql_data_array);
          }
        }

      }
    }

    foreach(auto_include(DIR_FS_CATALOG.'includes/extra/checkout/checkout_process_products_end/','php') as $file) require ($file);
  }

  foreach(auto_include(DIR_FS_CATALOG.'includes/extra/checkout/checkout_process_order/','php') as $file) require ($file);

  // totals, credit, stock and positions are written
  xtc_set_order_state($insert_id, array('checkout' => ORDER_CHECKOUT_STATE_CREATED), array('checkout' => ORDER_CHECKOUT_STATE_BOOKED), 'checkout');

  // redirect to payment service
  if ($tmp) {
    $sql_data_array = array(
      'orders_id' => $insert_id,
      'orders_status_id' => $orders_status_id,
      'date_added' => 'now()',
    );
    xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array);

    $payment_modules->payment_action();
  }
}

if (!$tmp) {
  // disable products
  if (count($_SESSION['disable_products']) > 0) {
    xtc_order_disable_products($insert_id, $_SESSION['disable_products']);
  }
  
  // apply customers gv
  $order_total_modules->apply_credit();

  // load the before_send_order function from the payment modules
  $disable_send_order = $payment_modules->before_send_order();
  
  // send order mail
  if ($disable_send_order !== true) {    
    if (SEND_EMAILS == 'true') {
      $orders_status_history_query = xtc_db_query("SELECT orders_status_history_id
                                                     FROM ".TABLE_ORDERS_STATUS_HISTORY." 
                                                    WHERE orders_id = '".(int)$insert_id."'
                                                 ORDER BY orders_status_history_id DESC 
                                                    LIMIT 1");
      $orders_status_history = xtc_db_fetch_array($orders_status_history_query);
    }
    include(DIR_FS_CATALOG.'send_order.php');

    // a failed confirmation did not notify the customer, one left to afterbuy did
    if (SEND_EMAILS == 'true' && $send_order_customer_mail !== false) {
      xtc_db_query("UPDATE ".TABLE_ORDERS_STATUS_HISTORY."
                       SET customer_notified = 1
                     WHERE orders_status_history_id = '".$orders_status_history['orders_status_history_id']."'");
    }
  }
  
  // load the after_process function from the payment modules
  $payment_modules->after_process();
  
  // reset shopping cart
  $_SESSION['cart']->reset(true);

  // unregister session variables used during checkout
  unset($_SESSION['sendto']);
  unset($_SESSION['billto']);
  unset($_SESSION['shipping']);
  unset($_SESSION['payment']);
  unset($_SESSION['payment_nonce']);
  unset($_SESSION['comments']);
  // the success page shows this order, not the newest one of the customer
  $_SESSION['last_order'] = (int)$insert_id;
  unset($_SESSION['tmp_oID']);
  unset($_SESSION['cc']);
  unset($_SESSION['disable_products']);
  
  $last_order = $insert_id;
  
  //GV Code Start
  if (isset($_SESSION['credit_covers'])) {
    unset($_SESSION['credit_covers']);
  }
  $order_total_modules->clear_posts();

  foreach(auto_include(DIR_FS_CATALOG.'includes/extra/checkout/checkout_process_end/','php') as $file) require ($file);

  // the checkout is complete, only now may a repeated attempt report it
  xtc_db_perform(TABLE_ORDERS, array('orders_date_finished' => 'now()'), 'update', "orders_id = '".(int)$insert_id."'");
  // only a booked order with its stored completion marker is recorded as completed, read as the return reads it;
  // a gap stays visible
  $finished_state = xtc_get_order_state($insert_id);
  if ($finished_state !== false && xtc_not_null($finished_state['date_finished'])) {
    xtc_set_order_state($insert_id, array('checkout' => ORDER_CHECKOUT_STATE_BOOKED), array('checkout' => ORDER_CHECKOUT_STATE_COMPLETED), 'checkout');
  }

  xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_SUCCESS, '', 'SSL'));
}
