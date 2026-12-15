<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

chdir('../../');
include('includes/application_top.php');


// include needed classes
require_once(DIR_FS_EXTERNAL.'paypal/classes/PayPalPayment.php');                                      


if (isset($_GET['oID'])
    && is_numeric($_GET['oID'])
    && isset($_GET['key'])
    && is_string($_GET['key'])
    && in_array(strlen($_GET['key']), array(32, 64), true)
    )
{

  // include needed function
  require_once(DIR_FS_INC.'get_customers_status_by_id.inc.php');

  // include needed classes
  require_once (DIR_WS_CLASSES . 'order.php');

  $order = new order((int)$_GET['oID']);
  $paypal = new PayPalPayment('paypallink');

  if ($paypal->is_valid_paypal_link_token($_GET['key'], (int)$_GET['oID'], $order->customer['email_address'])) {

    if (!isset($_SESSION['customer_id'])) {
      $_SESSION['customers_status'] = get_customers_status_by_id($order->info['status']);
      $_SESSION['customers_status']['customers_status'] = $order->info['status'];
    }

    include_once(DIR_WS_LANGUAGES . $order->info['language'] . '/modules/payment/paypallink.php');

		// confirmed
		if (isset($_GET['PayerID']) && $_GET['PayerID'] != '' 
		    && isset($_GET['token']) && $_GET['token'] != '' 
		    && isset($_GET['paymentId']) && $_GET['paymentId'] != '' 
		    && isset($_SESSION['paypal']['paymentId'])
		    && $_GET['paymentId'] == $_SESSION['paypal']['paymentId']		
		    ) 
		{
		  $_SESSION['paypal']['PayerID'] = $_GET['PayerID'];
		  $insert_id = (int)$_GET['oID'];
      $paypal->complete_cart();
      
      if (isset($_SESSION['customer_id'])) {
        $messageStack->add_session('paypallink', MODULE_PAYMENT_PAYPALLINK_TEXT_COMPLETED, 'success');
        xtc_redirect(xtc_href_link(FILENAME_ACCOUNT_HISTORY_INFO, 'order_id='.(int)$_GET['oID'], 'SSL'));
      } else {
        $messageStack->add_session('logoff', MODULE_PAYMENT_PAYPALLINK_TEXT_COMPLETED, 'success');
        xtc_redirect(xtc_href_link(FILENAME_LOGOFF, '', 'SSL'));
      }
    } else {
      $payment_data = $paypal->get_payment_data($_GET['oID']);
      // a payment PayPal cannot be asked about now still blocks a second one
      $payment_started = (count($payment_data) > 0 || $paypal->has_payment_started($_GET['oID']));
      // only an executed payment is paid, a kept order may hold one PayPal shows as not executed; an answer without its id is not readable
      $payment_done = (isset($payment_data['state'], $payment_data['id']) && $payment_data['state'] === 'approved' && is_string($payment_data['id']) && $payment_data['id'] != '');
      // a payment PayPal declined for good opens the link again, the history keeps it; a read that showed another state needs no second one
      if ($payment_started && !$payment_done
          && (count($payment_data) < 1 || (isset($payment_data['state']) && $payment_data['state'] === 'failed'))
          && $paypal->release_declined_payment($_GET['oID']) === true
          )
      {
        $payment_started = false;
      }
      
      if (!isset($_GET['payment_error'])
          && !$payment_started
          )
      {
        $redirect = $paypal->payment_redirect(false, true, true);
        xtc_redirect($redirect);
      } else {
        // the cart page shows the notice without the account setting of the module and keeps the session with its cart;
        // the notice goes in the link, the link of the order mail may open without the session cookie
        if ($payment_started && !$payment_done) {
          xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'checkout_error=payment_unconfirmed', 'SSL'));
        }
        if (isset($_SESSION['customer_id'])) {
          if ($payment_started) {
            $messageStack->add_session('paypallink', TEXT_PAYPAL_ERROR_ALREADY_PAID);          
          } else {
            $messageStack->add_session('paypallink', MODULE_PAYMENT_PAYPALLINK_TEXT_ERROR_MESSAGE);
          }
          xtc_redirect(xtc_href_link(FILENAME_ACCOUNT_HISTORY_INFO, 'order_id='.(int)$_GET['oID'], 'SSL'));
        } else {
          if ($payment_started) {
            $messageStack->add_session('logoff', TEXT_PAYPAL_ERROR_ALREADY_PAID);          
          } else {
            $messageStack->add_session('logoff', MODULE_PAYMENT_PAYPALLINK_TEXT_ERROR_MESSAGE);
          }
          xtc_redirect(xtc_href_link(FILENAME_LOGOFF, '', 'SSL'));
        }      
      }
    }
  } else {
    die('Direct Access to this location is not allowed.');
  }
} else {
  die('Direct Access to this location is not allowed.');
}
?>
