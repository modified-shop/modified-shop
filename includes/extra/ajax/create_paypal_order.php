<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // include needed classes
  require_once(DIR_WS_CLASSES.'order.php');
  require_once(DIR_WS_CLASSES.'order_total.php');
  require_once(DIR_FS_EXTERNAL.'paypal/classes/PayPalPaymentV2.php');


  function create_paypal_order() {
    global $order;

    if (!paypal_valid_create_order_ajax_token()) {
      return false;
    }

    $allowed_payment_methods = array('paypal', 'paypalexpress', 'paypalacdc', 'paypalcard', 'paypalsepa');
    $payment_method = isset($_GET['payment_method']) ? $_GET['payment_method'] : (isset($_POST['payment_method']) ? $_POST['payment_method'] : 'paypal');
    if (!in_array($payment_method, $allowed_payment_methods, true)) {
      return false;
    }

    require_once (DIR_FS_INC.'xtc_checkout_payment_recovery.inc.php');
    if (xtc_checkout_payment_recovery_pending()) {
      return;
    }
    
    if (!isset($_SESSION['cart'])
        || $_SESSION['cart']->count_contents() <= 0
        )
    {
      return;
    }
    
    if (isset($_SESSION['cart']) && STOCK_ALLOW_CHECKOUT != 'true' && $_SESSION['cart']->has_stock_shortage()) {
      $_SESSION['any_out_of_stock'] = 1;
      return;
    }

    $paypal = new PayPalPaymentV2($payment_method);
    $order = $paypal->set_order_object();
        
    $payment_source = array();
    if (isset($_POST['save_payment']) 
        && $_POST['save_payment'] == 'save_payment'
        )
    {
      if ($paypal->code == 'paypalacdc') {
        $payment_source = array(
          'payment_source' => array(
            'card' => array(
              'attributes' => array(
                'vault' => array(
                  'store_in_vault' => 'ON_SUCCESS',
                ),
                'verification' => array(
                  'method' => 'SCA_WHEN_REQUIRED',
                )
              )
            )
          )
        );
      } else {
        $payment_source = array(
          'payment_source' => array(
            'paypal' => array(
              'attributes' => array(
                'vault' => array(
                  'store_in_vault' => 'ON_SUCCESS',
                  'usage_type' => 'MERCHANT',
                  'customer_type' => 'CONSUMER',
                  'permit_multiple_payment_tokens' => true,
                )
              )
            )
          )
        );
      }
      
      if (isset($_SESSION['customer_id'])) {
        $customer_id = $paypal->getCustomerId($_SESSION['customer_id']);
        
        if (!is_null($customer_id)) {
          $payment_source['payment_source']['paypal']['attributes']['customer'] = array(
            'id' => $customer_id
          );
        }
      }
    }
    
    $_SESSION['paypal'] = array(
      'cartID' => $_SESSION['cart']->cartID,
      'OrderID' => $paypal->CreateOrder($payment_source)
    );

    if (empty($_SESSION['paypal']['OrderID'])
        || ($paypal->code != 'paypalexpress' && $paypal->PatchOrder($_SESSION['paypal']['OrderID']) !== true)
        )
    {
      unset($_SESSION['paypal']);
      return;
    }
    
    return $_SESSION['paypal']['OrderID'];
  }
