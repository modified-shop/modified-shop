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
  $paypal = new PayPalPayment('paypalpluslink');

  if ($paypal->is_valid_paypal_link_token($_GET['key'], (int)$_GET['oID'], $order->customer['email_address'])) {

    if (!isset($_SESSION['customer_id'])) {
      $_SESSION['customers_status'] = get_customers_status_by_id($order->info['status']);
      $_SESSION['customers_status']['customers_status'] = $order->info['status'];
    }

    include_once(DIR_WS_LANGUAGES . $order->info['language'] . '/modules/payment/paypalpluslink.php');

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
        $messageStack->add_session('paypalpluslink', MODULE_PAYMENT_PAYPALPLUSLINK_TEXT_COMPLETED, 'success');
        xtc_redirect(xtc_href_link(FILENAME_ACCOUNT_HISTORY_INFO, 'order_id='.(int)$_GET['oID'], 'SSL'));
      } else {
        $messageStack->add_session('logoff', MODULE_PAYMENT_PAYPALPLUSLINK_TEXT_COMPLETED, 'success');
        xtc_redirect(xtc_href_link(FILENAME_LOGOFF, '', 'SSL'));
      }
    } else {      
      // create smarty elements
      $smarty = new Smarty();

      // include boxes
      $display_mode = 'paypal';
      require (DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/source/boxes.php');
    
      $breadcrumb->add(NAVBAR_TITLE_2_CHECKOUT_CONFIRMATION);

      require (DIR_WS_INCLUDES.'header.php');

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
      
      if (!$payment_started) {
        $approval = $paypal->payment_redirect(false, true, true);

        $javascript = '<script type="text/javascript">
        var ppp = PAYPAL.apps.PPP({	
          "approvalUrl": "'.$approval.'",
          "placeholder": "ppplus",
          "mode": "'.$paypal->get_config('PAYPAL_MODE').'",
          "language": "'.$_SESSION['language_code'].'_'.$order->billing['country_iso_2'].'",
          "country": "'.$order->billing['country_iso_2'].'",
          "buttonLocation": "outside",
          "preselection": "paypal",
          "useraction": "continue",
          "showLoadingIndicator": true,
          "showPuiOnSandbox": true
        });
        </script>'."\n";
        $smarty->assign('javascript', $javascript);

        if (isset($_GET['payment_error'])) {
          $error = $paypal->get_error();
          $smarty->assign('error_message',  $error['error']);
        }

        $smarty->assign('BUTTON_CONTINUE', '<a href="#" onclick="ppp.doCheckout(); return false;">'.xtc_image_button('button_continue.gif', IMAGE_BUTTON_CONTINUE).'</a>');
      } else {
        $smarty->assign('error_message',  (($payment_done) ? TEXT_PAYPAL_ERROR_ALREADY_PAID : TEXT_PAYPAL_PAYMENT_UNCONFIRMED_ERROR));
      }
      
      $cancel_link = xtc_href_link(FILENAME_LOGOFF, '', 'SSL');
      if (isset($_SESSION['customer_id'])) {
        $cancel_link = xtc_href_link(FILENAME_ACCOUNT_HISTORY_INFO, 'order_id='.(int)$_GET['oID'], 'SSL');
      } elseif ($payment_started && !$payment_done) {
        // the logoff page empties the cart of the guest, a blocked payment that is not confirmed leaves it alone
        $cancel_link = xtc_href_link(FILENAME_SHOPPING_CART, '', 'SSL');
      }
      $smarty->assign('BUTTON_BACK', '<a href="'.$cancel_link.'">'.xtc_image_button('button_back.gif', IMAGE_BUTTON_BACK).'</a>');
    
      $tpl_file = DIR_FS_EXTERNAL.'paypal/templates/ppp.html';
      if (is_file(DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/module/paypal/ppp.html')) {
        $tpl_file = DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/module/paypal/ppp.html';
      }
      $main_content = $smarty->fetch($tpl_file);
    
      $smarty->assign('main_content', $main_content);
      $smarty->assign('language', $_SESSION['language']);

      $smarty->caching = 0;
      if (!defined('RM'))
        //$smarty->load_filter('output', 'note');
      $smarty->display(CURRENT_TEMPLATE.'/index.html');
    }
  } else {
    die('Direct Access to this location is not allowed.');
  }
} else {
  die('Direct Access to this location is not allowed.');
}

include ('includes/application_bottom.php');
