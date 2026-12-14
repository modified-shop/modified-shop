<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/


// compatibillity
defined('DIR_WS_BASE') OR define('DIR_WS_BASE', '');


// database tables
defined('TABLE_PAYPAL_PAYMENT') OR define('TABLE_PAYPAL_PAYMENT', 'paypal_payment');
defined('TABLE_PAYPAL_CONFIG') OR define('TABLE_PAYPAL_CONFIG', 'paypal_config');
defined('TABLE_PAYPAL_INSTRUCTIONS') OR define('TABLE_PAYPAL_INSTRUCTIONS', 'paypal_instructions');
defined('TABLE_PAYPAL_TRACKING') OR define('TABLE_PAYPAL_TRACKING', 'paypal_tracking');
defined('TABLE_PAYPAL_TRACKING_STATE') OR define('TABLE_PAYPAL_TRACKING_STATE', 'paypal_tracking_state');
defined('TABLE_PAYPAL_VAULT') OR define('TABLE_PAYPAL_VAULT', 'paypal_vault');


// include needed functions
include_once(DIR_FS_EXTERNAL.'paypal/functions/PayPalFunctions.php');
if (!function_exists('xtc_get_zone_code')) {
  require_once(DIR_FS_INC.'xtc_get_zone_code.inc.php');
}


// include needed classes
include_once(DIR_FS_EXTERNAL.'paypal/classes/PayPalPaymentBase.php');
require_once(DIR_FS_CATALOG.'includes/classes/class.logger.php');


// language
if (isset($_SESSION) && is_file(DIR_FS_EXTERNAL.'paypal/lang/'.$_SESSION['language'].'.php')) {
  require_once(DIR_FS_EXTERNAL.'paypal/lang/'.$_SESSION['language'].'.php');
} else {
  require_once(DIR_FS_EXTERNAL.'paypal/lang/english.php');
}


// used classes
use PayPal\Api\Sale;
use PayPal\Api\Capture;
use PayPal\Api\Authorization;
use PayPal\Api\Refund;
use PayPal\Api\Amount; 
use PayPal\Api\Details; 
use PayPal\Api\Item; 
use PayPal\Api\ItemList; 
use PayPal\Api\Payer; 
use PayPal\Api\PayerInfo; 
use PayPal\Api\Payment; 
use PayPal\Api\RedirectUrls; 
use PayPal\Api\Transaction;
use PayPal\Api\PaymentExecution;
use PayPal\Api\PatchRequest;
use PayPal\Api\Patch;
use PayPal\Api\Address;
use PayPal\Api\BaseAddress;
use PayPal\Api\ShippingAddress;
use PayPal\Api\PotentialPayerInfo;

use PayPal\Api\Currency;
use PayPal\Api\Presentment;
use PayPal\Api\CreditFinancing;

use PayPal\Api\Plans;
use PayPal\Api\BillingCycles;
use PayPal\Api\Frequency;
use PayPal\Api\PricingScheme;
use PayPal\Api\PricingSchemes;
use PayPal\Api\PaymentPreferences;
use PayPal\Api\Taxes;
use PayPal\Api\Product;

use PayPal\Api\Subscriptions;
use PayPal\Api\Subscriber;
use PayPal\Api\Name;
use PayPal\Api\ApplicationContext;
use PayPal\Api\PaymentMethod;


class PayPalPayment extends PayPalPaymentBase {

  var $code;
  var $loglevel;
  var $logmode;
  var $LoggingManager;
  var $order_status_success;
  var $order_status_pending;
  var $order_status_capture;
  var $order_status_tmp;

  var $details;
  var $amount;
  var $intent;
  var $transaction_type;
  // a capture request went out in this request, the checkout sends no second one
  var $capture_sent = false;
  // PayPal refused that capture by name, so it was not made
  var $capture_refused = false;

  // the ends of the history comments of a kept order and of a confirmed payment without its reference, a payment link looks for both;
  // a payment PayPal declined for good gets the third, its notes no longer block the link
  const UNCLEAR_PAYMENT_NOTE = ' - payment not confirmed, please check this order in PayPal';
  const MISSING_REFERENCE_NOTE = ' - payment confirmed, its reference could not be saved';
  const RELEASED_PAYMENT_NOTE = ' - payment declined by PayPal, the payment link is open again';
  
  function __construct($class) {  
    $this->loglevel = ((PayPalPaymentBase::check_install() === true) ? $this->get_config('PAYPAL_LOG_LEVEL') : 'INFO'); 
    $this->logmode = ((PayPalPaymentBase::check_install() === true) ? $this->get_config('PAYPAL_MODE') : 'paypal'); 
    $this->LoggingManager = new LoggingManager(DIR_FS_LOG.'mod_paypal_%s_'.((defined('RUN_MODE_ADMIN')) ? 'admin_' : '').'%s.log', $this->logmode, strtolower($this->loglevel));

    PayPalPaymentBase::init($class);
  }
   
  
  function payment_redirect($cart = false, $approval = false, $order_exists = false) {
    global $order, $xtPrice;
    
    // auth
    $apiContext = $this->apiContext();
  
    // set payment
    $payer = new Payer(); 
    $payer->setPaymentMethod('paypal');
        
    // set payer_info
    $payer_info = new PayerInfo();

    // set items
    $item = array();

    // set details
    $this->details = new Details(); 

    // set amount 
    $this->amount = new Amount(); 

    // set ItemList 
    $itemList = new ItemList(); 
    
    // set redirect
    $redirectUrls = new RedirectUrls(); 
    
    // set address
    $shipping_address = new ShippingAddress();      

    if ($cart === true) {
    
      $products = $_SESSION['cart']->get_products();
      for ($i = 0, $n = sizeof($products); $i < $n; $i ++) {
        $item[$i] = new Item(); 
        $item[$i]->setName($this->encode_utf8($products[$i]['name']))
                 ->setCurrency($_SESSION['currency']) 
                 ->setQuantity($products[$i]['quantity']) 
                 ->setPrice($products[$i]['price'])
                 ->setSku(($products[$i]['model'] != '') ? $products[$i]['model'] : $products[$i]['id']); 

        $this->details->setSubtotal($this->details->getSubtotal() + $products[$i]['final_price']);
      }    
    
      $total = $price = $_SESSION['cart']->show_total();
      if ($_SESSION['customers_status']['customers_status_ot_discount_flag'] == '1' 
          && $_SESSION['customers_status']['customers_status_ot_discount'] != '0.00'
          && defined('MODULE_ORDER_TOTAL_DISCOUNT_STATUS')
          && MODULE_ORDER_TOTAL_DISCOUNT_STATUS == 'true'
          ) 
      {
        if ($_SESSION['customers_status']['customers_status_show_price_tax'] == 0 
            && $_SESSION['customers_status']['customers_status_add_tax_ot'] == 1
            ) 
        {
          $price = $total - $_SESSION['cart']->show_tax(false);
        }
        $this->details->setDiscount($this->details->getDiscount() + ($xtPrice->xtcGetDC($price, $_SESSION['customers_status']['customers_status_ot_discount'])));
      }

      $this->amount->setTotal($total - $this->details->getDiscount());

      if ($_SESSION['customers_status']['customers_status_show_price_tax'] == 0 
          && $_SESSION['customers_status']['customers_status_add_tax_ot'] == 1
          && MODULE_SMALL_BUSINESS != 'true'
          ) 
      {
        foreach ($_SESSION['cart']->tax as $tax) {
          $this->details->setTax($this->details->getTax() + $tax['value']);
        }
        $total = $this->calc_total();
        $amount_total = $this->amount->getTotal();
      
        if ((string)$amount_total != (string)$total) {
          $this->details->setTax($this->details->getTax() + ($amount_total - $total));
        } 
      }
      
      // shipping cost        
      $shipping_data = $this->get_shipping_data();
      if (is_array($shipping_data)) {
        $shipping_cost = new Item(); 
        $shipping_cost->setName($this->encode_utf8(PAYPAL_EXP_VORL))
                      ->setCurrency($_SESSION['currency']) 
                      ->setQuantity(1) 
                      ->setPrice($shipping_data['total']); 

        $i = count($item);
        $item[$i] = $shipping_cost;

        $this->amount->setTotal($this->amount->getTotal() + (float)$shipping_data['total'] + (float)$shipping_data['tax']);
        $this->details->setTax($this->details->getTax() + (float)$shipping_data['tax']);
        $this->details->setSubtotal($this->amount->getTotal() - $this->details->getTax() + $this->details->getDiscount());
      }
      
      // set amount 
      $this->amount->setCurrency($_SESSION['currency'])
                   ->setDetails($this->details); 

      // set redirect
      $redirectUrls->setReturnUrl($this->link_encoding(xtc_href_link('callback/paypal/paypalcart.php', xtc_session_name().'='.xtc_session_id(), 'SSL')))
                   ->setCancelUrl($this->link_encoding(xtc_href_link(FILENAME_SHOPPING_CART, 'payment_error='.$this->code.'&'.xtc_session_name().'='.xtc_session_id(), 'SSL')));

    } else {
      
      $shipping_address->setRecipientName($this->encode_utf8($order->delivery['firstname'].' '.$order->delivery['lastname']))
                       ->setLine1($this->encode_utf8($order->delivery['street_address']))
                       ->setCity($this->encode_utf8($order->delivery['city']))
                       ->setCountryCode($this->encode_utf8((($order_exists === false) ? $order->delivery['country']['iso_code_2'] : $order->delivery['country_iso_2'])))
                       ->setPostalCode($this->encode_utf8($order->delivery['postcode']))
                       ->setState($this->encode_utf8(((isset($order->delivery['state']) && $order->delivery['state'] != '') ? xtc_get_zone_code($order->delivery['country_id'], $order->delivery['zone_id'], $order->delivery['state']) : '')));

      if (isset($order->delivery['company']) && $order->delivery['company'] != '') {
        $shipping_address->setLine2($this->encode_utf8($order->delivery['company']));
      }

      if ($order->delivery['suburb'] != '') {
        $shipping_address->setLine1($this->encode_utf8($order->delivery['street_address'].', '.$order->delivery['suburb']));
      }
      
      $subtotal = 0;
      for ($i = 0, $n = sizeof($order->products); $i < $n; $i ++) {
        $item[$i] = new Item(); 
        $item[$i]->setName($this->encode_utf8($order->products[$i]['name']))
                 ->setCurrency($order->info['currency']) 
                 ->setQuantity($order->products[$i]['qty']) 
                 ->setPrice($order->products[$i]['price'])
                 ->setSku(($order->products[$i]['model'] != '') ? $order->products[$i]['model'] : $order->products[$i]['id']); 
        
        if (isset($order->products[$i]['attributes'])) {
          $attributes_string = '';
          $order->products[$i]['attributes'] = array_values($order->products[$i]['attributes']);
          for ($j = 0, $n2 = sizeof($order->products[$i]['attributes']); $j < $n2; $j ++) {
            $attributes_string .= $order->products[$i]['attributes'][$j]['option'].': '.$order->products[$i]['attributes'][$j]['value'].', ';
          }
          $item[$i]->setName($this->encode_utf8($order->products[$i]['name'].' - '.substr($attributes_string, 0, -2)));
        }
        
        $subtotal += $order->products[$i]['price'] * $order->products[$i]['qty'];
      }
      
      // set totals
      if ($order_exists === false) {
        $order_totals = $this->calculate_total(2);
        $this->get_totals($order_totals, true, $subtotal);
      } else {
        $this->get_totals($order->totals);
      }
             
      // set amount 
      $this->amount->setCurrency($order->info['currency'])
                   ->setDetails($this->details);

      // set redirect
      if ($order_exists === false) {
        $redirectUrls->setReturnUrl($this->link_encoding(xtc_href_link(FILENAME_CHECKOUT_PROCESS, xtc_session_name().'='.xtc_session_id(), 'SSL', false)))
                     ->setCancelUrl($this->link_encoding(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code.'&'.xtc_session_name().'='.xtc_session_id(), 'SSL', false)));
      } else {
        $link_token = $this->get_paypal_link_token($order->info['order_id'], $order->customer['email_address']);
        $redirectUrls->setReturnUrl($this->link_encoding(xtc_href_link('callback/paypal/'.$this->code.'.php', 'oID='.$order->info['order_id'].'&key='.$link_token.'&'.xtc_session_name().'='.xtc_session_id(), 'SSL', false)))
                     ->setCancelUrl($this->link_encoding(xtc_href_link('callback/paypal/'.$this->code.'.php', 'payment_error='.$this->code.'&oID='.$order->info['order_id'].'&key='.$link_token.'&'.xtc_session_name().'='.xtc_session_id(), 'SSL', false)));
      }
    }
    
    if ($this->amount->getTotal() == 0) {
      return;
    }
    
    // set ItemList
    if ($this->get_config('PAYPAL_ADD_CART_DETAILS') == '0'
        || $this->check_discount() === true
        ) 
    { 
      $item = array();

      $item[0] = new Item(); 
      $item[0]->setName($this->encode_utf8(MODULE_PAYMENT_PAYPAL_TEXT_ORDER))
              ->setCurrency($_SESSION['currency']) 
              ->setQuantity(1) 
              ->setPrice($this->details->getSubtotal());
    
      if (isset($shipping_cost) && is_object($shipping_cost)) {
        $item[1] = $shipping_cost;
        $item[0]->setPrice($this->details->getSubtotal() - (float)$shipping_cost->getPrice());
      }    
    }
    $itemList->setItems($item);
    
    // profile
    $profile_data = $this->get_payment_profile_data();
    
    $profile_id = $profile_data['profile_id'];
    $address_override = $profile_data['address_override'];
        
    if (($cart === false 
         && $approval === false
         && $address_override === false) 
         || $order_exists === true
        ) 
    {
      $itemList->setShippingAddress($shipping_address);
    }
        
    // set transaction
    $transaction = new Transaction(); 
    $transaction->setAmount($this->amount) 
                ->setItemList($itemList) 
                ->setDescription($this->encode_utf8(STORE_NAME)) 
                ->setInvoiceNumber(uniqid());
    
    // set payment
    $payment = new Payment(); 
    $payment->setIntent($this->transaction_type) 
            ->setPayer($payer) 
            ->setRedirectUrls($redirectUrls) 
            ->setTransactions(array($transaction))
            ->setCreateTime(time());
            
    if (isset($profile_id) && $profile_id != '') {
      $payment->setExperienceProfileId($profile_id);
    }

    try { 
    
      $payment->create($apiContext);
      $_SESSION['paypal']['paymentId'] = $payment->getId();
      
      $approval_link = $payment->getApprovalLink();
      if ($approval === false) {
        xtc_redirect($approval_link);
      } else {
        return $approval_link;
      }
      
    } catch (Exception $ex) { 
      $this->LoggingManager->log('DEBUG', 'getApprovalLink', array('exception' => $ex));
      
      unset($_SESSION['paypal']);
      if ($cart === true) {
        xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'payment_error='.$this->code, 'SSL'));
      } elseif ($this->code != 'paypalplus') {
        xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
      }
    }
  }

  
  function patch_payment_paypalplus() {
    global $order, $order_total_modules;
        
    // auth
    $apiContext = $this->apiContext();
       
    try {
      // Get the payment Object by passing paymentId
      $payment = Payment::get($_SESSION['paypal']['paymentId'], $apiContext);
  
    } catch (Exception $ex) {
      $this->LoggingManager->log('DEBUG', 'Payment', array('exception' => $ex));
      
      unset($_SESSION['paypal']);
      xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
    }
    
    $patches_array = array();
    $patchRequest = new PatchRequest();
    
    // set details
    $this->details = new Details(); 

    // set amount 
    $this->amount = new Amount(); 
    
    // set totals      
    $order_totals = $order_total_modules->output_array();
    $this->get_totals($order_totals);
          
    $this->amount->setCurrency($order->info['currency'])
                 ->setDetails($this->details);
            
    $patch_amount = new Patch();
    $patch_amount->setOp('replace')
                 ->setPath('/transactions/0/amount')
                 ->setValue($this->amount);
    $patches_array[] = $patch_amount;

    // set ItemList
    if ($this->get_config('PAYPAL_ADD_CART_DETAILS') == '0'
        || $this->check_discount() === true
        ) 
    { 
      $item = array();
      $item[0] = new Item(); 
      $item[0]->setName($this->encode_utf8(MODULE_PAYMENT_PAYPAL_TEXT_ORDER))
              ->setCurrency($order->info['currency']) 
              ->setQuantity(1) 
              ->setPrice($this->details->getSubtotal()); 
    } else {
      for ($i = 0, $n = sizeof($order->products); $i < $n; $i ++) {
        $item[$i] = new Item(); 
        $item[$i]->setName($this->encode_utf8($order->products[$i]['name']))
                 ->setCurrency($order->info['currency']) 
                 ->setQuantity($order->products[$i]['qty']) 
                 ->setPrice($order->products[$i]['price'])
                 ->setSku(($order->products[$i]['model'] != '') ? $order->products[$i]['model'] : $order->products[$i]['id']); 

        if (isset($order->products[$i]['attributes'])) {
          $attributes_string = '';
          $order->products[$i]['attributes'] = array_values($order->products[$i]['attributes']);
          for ($j = 0, $n2 = sizeof($order->products[$i]['attributes']); $j < $n2; $j ++) {
            $attributes_string .= $order->products[$i]['attributes'][$j]['option'].': '.$order->products[$i]['attributes'][$j]['value'].', ';
          }
          $item[$i]->setName($this->encode_utf8($order->products[$i]['name'].' - '.substr($attributes_string, 0, -2)));
        }
      }
    }

    $patch_items = new Patch();
    $patch_items->setOp('replace')
                ->setPath('/transactions/0/item_list/items')
                ->setValue($item);
    $patches_array[] = $patch_items;
             

    // set payer_info
    $payer_info = new PayerInfo();

    // set payment address
    $payment_address = new Address();
    $payment_address->setLine1($this->encode_utf8($order->billing['street_address']))
                    ->setCity($this->encode_utf8($order->billing['city']))
                    ->setState($this->encode_utf8(((isset($order->billing['state']) && $order->billing['state'] != '') ? xtc_get_zone_code($order->billing['country_id'], $order->billing['zone_id'], $order->billing['state']) : '')))
                    ->setPostalCode($this->encode_utf8($order->billing['postcode']))
                    ->setCountryCode($this->encode_utf8($order->billing['country']['iso_code_2']));

    if (isset($order->billing['company']) && $order->billing['company'] != '') {
      $payment_address->setLine2($this->encode_utf8($order->billing['company']));
    }

    if ($order->billing['suburb'] != '') {
      $payment_address->setLine1($this->encode_utf8($order->billing['street_address'].', '.$order->billing['suburb']));
    }

    $payer_info->setBillingAddress($payment_address)
               ->setEmail($this->encode_utf8($order->customer['email_address']))
               ->setFirstName($this->encode_utf8($order->billing['firstname']))
               ->setLastName($this->encode_utf8($order->billing['lastname']));
    
    $patch_payment = new Patch();
    $patch_payment->setOp('add')
                  ->setPath('/payer/payer_info')
                  ->setValue($payer_info);
    $patches_array[] = $patch_payment;

    
    // set shipping address
    $shipping_address = new ShippingAddress();      
    
    if ($order->delivery === false) {
      $order->delivery = $order->billing;
    }
    $shipping_address->setRecipientName($this->encode_utf8($order->delivery['firstname'].' '.$order->delivery['lastname']))
                     ->setLine1($this->encode_utf8($order->delivery['street_address']))
                     ->setCity($this->encode_utf8($order->delivery['city']))
                     ->setCountryCode($this->encode_utf8($order->delivery['country']['iso_code_2']))
                     ->setPostalCode($this->encode_utf8($order->delivery['postcode']))
                     ->setState($this->encode_utf8(((isset($order->delivery['state']) && $order->delivery['state'] != '') ? xtc_get_zone_code($order->delivery['country_id'], $order->delivery['zone_id'], $order->delivery['state']) : '')));

    if (isset($order->delivery['company']) && $order->delivery['company'] != '') {
      $shipping_address->setLine2($this->encode_utf8($order->delivery['company']));
    }

    if ($order->delivery['suburb'] != '') {
      $shipping_address->setLine1($this->encode_utf8($order->delivery['street_address'].', '.$order->delivery['suburb']));
    }
    
    $patch_shipping = new Patch();
    $patch_shipping->setOp('add')
                   ->setPath('/transactions/0/item_list/shipping_address')
                   ->setValue($shipping_address);
    $patches_array[] = $patch_shipping;

    $patchRequest->setPatches($patches_array);
          
    try {
      // update payment
      $payment->update($patchRequest, $apiContext);      
    } catch (Exception $ex) {
      $this->LoggingManager->log('DEBUG', 'Patch', array('exception' => $ex));
      
      unset($_SESSION['paypal']);
      xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
    }
    
    $payment = Payment::get($_SESSION['paypal']['paymentId'], $apiContext);
  }
    
  
  function validate_payment_paypalcart() {
    
    // a direct call or an expired session carries no payment to validate
    if (!isset($_SESSION['paypal']['paymentId'])) {
      unset($_SESSION['paypal']);
      xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'payment_error='.$this->code, 'NONSSL'));
    }

    $error = false;
    $check_query = xtc_db_query("SELECT * 
                                   FROM ".TABLE_PAYPAL_PAYMENT."
                                  WHERE payment_id = '".xtc_db_input($_SESSION['paypal']['paymentId'])."'");
    if (xtc_db_num_rows($check_query) > 0) {
      $error = true;
    }
    
    if (isset($_GET['paymentId']) 
        && isset($_GET['PayerID']) 
        && $_SESSION['paypal']['paymentId'] == $_GET['paymentId']
        && $error == false
        ) 
    {
      // auth
      $apiContext = $this->apiContext();
         
      try {
        // Get the payment Object by passing paymentId
        $payment = Payment::get($_GET['paymentId'], $apiContext);
        $valid = true;
    
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'Payment', array('exception' => $ex));
        $valid = false;
      }
      
      if ($valid === true) {
      
        // PaymentExecution
        $execution = new PaymentExecution();
        $execution->setPayerId($_GET['PayerID']);
        
        // get customer
        $customer = $this->get_customer_data($payment);
                
        if (count($customer) > 0) {
          if (!isset($_SESSION['customer_id'])
              && isset($customer['info']['email_address']) 
              && $customer['info']['email_address'] != ''
              ) 
          {
            // PayPal payer data must not log in an existing customer account without password
            $this->create_account($customer, true);
          }

          if (!isset($_SESSION['customer_id'])) {
            // redirect
            unset($_SESSION['paypal']);
            xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'payment_error='.$this->code, 'NONSSL'));
          }
          
          // sendto
          $_SESSION['sendto'] = $this->get_shipping_address($_SESSION['customer_id'], $customer['delivery']);
          $_SESSION['delivery_zone'] = $customer['delivery']['delivery_country']['iso_code_2'];

        } elseif (!isset($_SESSION['customer_id'])) {
          // redirect
          unset($_SESSION['paypal']);
          xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'payment_error='.$this->code, 'NONSSL'));
        }
        
        // payer
        $_SESSION['paypal']['PayerID'] = $_GET['PayerID'];
        $_SESSION['paypal']['payment_modules'] = 'paypalcart.php';
      } else {
        // redirect
        unset($_SESSION['paypal']);
        xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'payment_error='.$this->code, 'NONSSL'));
      }
    } else {
      // redirect
      unset($_SESSION['paypal']);
      xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'payment_error='.$this->code, 'NONSSL'));
    }
  }


  function validate_payment_paypal() {
    global $insert_id;
    
    $error = false;
    $check_query = xtc_db_query("SELECT * 
                                   FROM ".TABLE_PAYPAL_PAYMENT."
                                  WHERE payment_id = '".xtc_db_input($_SESSION['paypal']['paymentId'])."'");
    if (xtc_db_num_rows($check_query) > 0) {
      $error = true;
    }
    
    if (isset($_GET['paymentId']) 
        && isset($_GET['PayerID']) 
        && $_SESSION['paypal']['paymentId'] == $_GET['paymentId']
        && $error == false
        ) 
    {
       // auth
      $apiContext = $this->apiContext();
      
      try {
        // Get the payment Object by passing paymentId
        $payment = Payment::get($_SESSION['paypal']['paymentId'], $apiContext);       
          
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'Payment', array('exception' => $ex));

        // redirect
        unset($_SESSION['paypal']);
        xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));      
      }
      
      $patchRequest = new PatchRequest();
      
      $patch_invoice = new Patch();
      $patch_invoice->setOp('replace')
                    ->setPath('/transactions/0/invoice_number')
                    ->setValue($this->get_config('PAYPAL_CONFIG_INVOICE_PREFIX').$insert_id);

      $patchRequest->setPatches(array($patch_invoice));     
      
      // profile
      $profile_data = $this->get_payment_profile_data();
      $address_override = $profile_data['address_override'];

      try {
        // update payment
        $payment->update($patchRequest, $apiContext);      

        // the address override needs the payment as PayPal holds it after the PATCH, the execute call needs only its id
        if ($address_override == true) {
          // Get the payment Object by passing paymentId
          $payment = Payment::get($_SESSION['paypal']['paymentId'], $apiContext);
        }

      } catch (Throwable $ex) {
        // an object where the SDK expects text ends in an Error of PHP, not an Exception
        $this->LoggingManager->log('DEBUG', 'Payment', array('exception' => $ex));
      }
    
      // payer
      $_SESSION['paypal']['PayerID'] = $_GET['PayerID'];
    
      // PaymentExecution
      $execution = new PaymentExecution();
      $execution->setPayerId($_SESSION['paypal']['PayerID']);

      // a read for another payment or without id gives no address
      if ($address_override == true && $payment->getId() === $_SESSION['paypal']['paymentId']) {
        // customer details    
        $sql_data_array = $this->get_customer_data($payment);
    
        // a read without a shipping address, e.g. an empty answer or an empty address, leaves the address of the order
        if (isset($sql_data_array['plain'])
            && is_string($sql_data_array['plain']['street_address']) && trim($sql_data_array['plain']['street_address']) != ''
            && (int)$sql_data_array['plain']['country_id'] > 0
            )
        {
          $sql_data_array['delivery']['delivery_country'] = $sql_data_array['delivery']['delivery_country']['title'];
          unset($sql_data_array['delivery']['delivery_country_id']);
          unset($sql_data_array['delivery']['delivery_zone_id']);
              
          xtc_db_perform(TABLE_ORDERS, $sql_data_array['delivery'], 'update', "orders_id = '".$insert_id."'");
        }
      }
      
      $execute_error = null;
      $execute_unreadable = false;
      // only the answer of the execute call confirms it: the call starts from an empty payment with the id of this checkout
      $payment = new Payment();
      $payment->setId($_SESSION['paypal']['paymentId']);
      // the SDK refuses a payment without its id before it sends the request, PayPal has not answered then
      $execute_sent = ((is_string($payment->getId())) ? (trim($payment->getId()) != '') : ($payment->getId() !== null));
      try {
        // Execute the payment
        $payment->execute($execution, $apiContext);
        
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'Execute', array('exception' => $ex));  
        // the SDK checks the answer after the request, e.g. a total that is no number: PayPal answered, its content is unknown
        if ($ex instanceof InvalidArgumentException && $execute_sent === true) {
          $execute_unreadable = true;
        } else {
          $execute_error = $ex;
        }
      } catch (Throwable $ex) {
        // an answer the SDK cannot map, e.g. an object as id, ends in an Error of PHP: PayPal answered, its content is unknown
        $this->LoggingManager->log('DEBUG', 'Execute', array('exception' => $ex));
        $execute_unreadable = true;
      }

      $executed_sale_id = $this->get_executed_sale_id($payment, $execute_error, $execute_unreadable);

      // an answer without the executed payment, e.g. an empty one, leaves the payment as it was read before; one for another payment confirms nothing
      if ($execute_error !== null || $execute_unreadable === true || $payment->getState() !== 'approved' || $payment->getId() !== $_SESSION['paypal']['paymentId']) {
        $payment = $this->check_failed_execute($execute_error, $apiContext, $executed_sale_id);
        if ($payment === false) {
          // the order is kept, the checkout completes it with the payment still open
          return;
        }
        if ($payment === null) {
          $this->remove_order($insert_id);
          unset($_SESSION['paypal']);
          xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
        }
      }

      // capture
      $captured_id = '';
      $auto_capture = (($this->transaction_type == 'order' || $this->transaction_type == 'authorize') && $this->get_config('PAYPAL_CAPTURE_MANUELL') == '0');
      if ($auto_capture === true) {
        $captured_id = $this->capture_payment($payment);
      }
  
      $sql_data_array = array(
        'orders_id' => $insert_id,
        'payment_id' => $_SESSION['paypal']['paymentId'],
        'payer_id' => $_SESSION['paypal']['PayerID'],
      );
      // the sale of the execute answer stays when the read below fails, the webhook does not add it later
      if ($this->transaction_type == 'sale') {
        $executed = $this->get_orders_status($payment);
        if (is_array($executed) && $executed['transaction_id'] != '') {
          $sql_data_array['transaction_id'] = $executed['transaction_id'];
        } elseif ($executed_sale_id != '') {
          // a check that confirms the payment without its sale keeps the one of the execute answer
          $sql_data_array['transaction_id'] = $executed_sale_id;
        }
      }
      // the capture of an authorization or an order stays the same way
      if (is_string($captured_id) && $captured_id != '') {
        $sql_data_array['transaction_id'] = $captured_id;
      }
      if (xtc_db_perform(TABLE_PAYPAL_PAYMENT, $sql_data_array) === false) {
        // PayPal confirmed the payment, so the order goes on; the history keeps the reference for the merchant and the payment link
        $this->add_order_history('Payment ID: '.$_SESSION['paypal']['paymentId'].self::MISSING_REFERENCE_NOTE, $insert_id);
      }

      $executed_payment = $payment;
      $payment = $this->read_payment($apiContext);
      // the instructions of PayPal Plus in the confirmed payment stay when the read fails or has none, so the order mail shows them;
      // without its transactions no resource is read while PayPal does not answer
      if (is_object($executed_payment->getPaymentInstruction())
          && ($payment === null || !is_object($payment->getPaymentInstruction()))
          )
      {
        $instructed = new Payment();
        $instructed->setId($executed_payment->getId())
                   ->setPaymentInstruction($executed_payment->getPaymentInstruction());
        try {
          $this->save_payment_instructions($insert_id, $instructed);
        } catch (Throwable $ex) {
          // an instruction the SDK cannot map ends in an Error of PHP, the order is kept all the same
          $this->LoggingManager->log('DEBUG', 'Payment', array('exception' => $ex));
        }
      }
      if ($payment === null) {
        $this->keep_unclear_payment($_SESSION['paypal']['paymentId'], ((isset($sql_data_array['transaction_id'])) ? $sql_data_array['transaction_id'] : ''));
        return;
      }
      $payment = $this->capture_late_authorization($payment, $captured_id, $auto_capture, $apiContext);
      if ($payment === null) {
        return;
      }
      
      $this->save_payment_instructions($insert_id, $payment);
      
      $status = $this->get_orders_status($payment);
      if ($status['status_id'] < 0) {
        $check_query = xtc_db_query("SELECT orders_status
                                       FROM ".TABLE_ORDERS." 
                                      WHERE orders_id = '".(int)$insert_id."'");
        $check = xtc_db_fetch_array($check_query);
        $status['status_id'] = $check['orders_status'];
      }
      $this->update_order($status['comment'], $status['status_id'], $insert_id);    

      // a payment without its transaction keeps the one the execute returned; a read that does not list the capture yet keeps the capture
      if ($status['transaction_id'] != '' && $captured_id == '') {
        xtc_db_query("UPDATE ".TABLE_PAYPAL_PAYMENT."
                         SET transaction_id = '".xtc_db_input($status['transaction_id'])."'
                       WHERE orders_id = '".$insert_id."'");
      }

    } else {
      // redirect
      unset($_SESSION['paypal']);
      xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
    }
  }


  function complete_cart($order_exists = true) {    
    global $insert_id;

    // check
    $check_query = xtc_db_query("SELECT * 
                                   FROM ".TABLE_PAYPAL_PAYMENT."
                                  WHERE payment_id = '".xtc_db_input($_SESSION['paypal']['paymentId'])."'");
    // a confirmed payment whose reference could not be saved is noted in the history of its order;
    // the order comment of the customer goes to the same history, a note with its text is not one of the module
    $noted_query = xtc_db_query("SELECT osh.comments AS note,
                                        o.comments AS order_comment
                                   FROM ".TABLE_ORDERS_STATUS_HISTORY." osh
                                   JOIN ".TABLE_ORDERS." o
                                        ON o.orders_id = osh.orders_id
                                  WHERE osh.orders_id = '".(int)$insert_id."'
                                    AND osh.comments IN ('".xtc_db_input('Payment ID: '.$_SESSION['paypal']['paymentId'].self::MISSING_REFERENCE_NOTE)."',
                                                         '".xtc_db_input('Payment ID: '.$_SESSION['paypal']['paymentId'].self::UNCLEAR_PAYMENT_NOTE)."')");
    $payment_noted = ($check_query !== false && xtc_db_num_rows($check_query) > 0);
    // a repeated return leaves the order of the payment as it is, only another order of the same payment is a duplicate;
    // the order a payment link pays is never one
    $duplicate_order = false;
    if ($payment_noted === true && !in_array($this->code, array('paypallink', 'paypalpluslink'))) {
      $duplicate_order = true;
      while ($check = xtc_db_fetch_array($check_query)) {
        if ((int)$check['orders_id'] === (int)$insert_id) {
          $duplicate_order = false;
        }
      }
    }
    if ($noted_query !== false) {
      while ($noted = xtc_db_fetch_array($noted_query)) {
        if ((string)$noted['note'] !== (string)$noted['order_comment']) {
          $payment_noted = true;
          $duplicate_order = false;
        }
      }
    }
    // without the answer of the check the payment may be executed already, a PATCH would fail and remove the order;
    // PayPal decides then: executed takes the duplicate path, created goes on, anything else keeps the order
    if ($payment_noted === false && ($check_query === false || $noted_query === false)) {
      $payment = $this->read_payment($this->apiContext());
      if ($payment === null
          || ($payment->getState() !== 'created' && $payment->getState() !== 'approved')
          )
      {
        // a sale the read already lists stays with the kept order
        $listed = ((is_object($payment) && $this->transaction_type == 'sale') ? $this->get_orders_status($payment) : null);
        $this->keep_unclear_payment($_SESSION['paypal']['paymentId'], ((is_array($listed)) ? $listed['transaction_id'] : ''));
        return;
      }
      $payment_noted = ($payment->getState() === 'approved');
    }
    if ($payment_noted === true) {
      if ($duplicate_order === true) {
        $status_id = $this->order_status_tmp;
        if ($status_id < 0) {
          $check_query = xtc_db_query("SELECT orders_status
                                         FROM ".TABLE_ORDERS." 
                                        WHERE orders_id = '".(int)$insert_id."'");
          $check = xtc_db_fetch_array($check_query);
          $status_id = $check['orders_status'];
        }
        $this->update_order('duplicate call, cancel', $status_id, $insert_id);    
      }

      return;    
    }

     // auth
    $apiContext = $this->apiContext();
    
    try {
      // Get the payment Object by passing paymentId
      // the payment a failed duplicate check has read in the state created is used as it is
      $payment = ((isset($payment) && is_object($payment)) ? $payment : Payment::get($_SESSION['paypal']['paymentId'], $apiContext));
      
    } catch (Exception $ex) {
      $this->LoggingManager->log('DEBUG', 'Payment', array('exception' => $ex));
      
      $this->return_to_payment_link($insert_id);
      $this->remove_order($insert_id);
      $this->unset_session_payment();
      unset($_SESSION['tmp_oID']);
      xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'payment_error='.$this->code, 'NONSSL'));
    }
    
    // set order
    $order = new order($insert_id);
    
    $patches_array = array();
    $patchRequest = new PatchRequest();

    // set payer_info
    $payer_info = new PayerInfo();

    // set payment address
    $payment_address = new Address();
    $payment_address->setLine1($this->encode_utf8($order->billing['street_address']))
                    ->setCity($this->encode_utf8($order->billing['city']))
                    ->setCountryCode($this->encode_utf8(((isset($order->billing['country_iso_2'])) ? $order->billing['country_iso_2'] : $order->billing['country']['iso_code_2'])))
                    ->setPostalCode($this->encode_utf8($order->billing['postcode']))
                    ->setState($this->encode_utf8(((isset($order->billing['state']) && $order->billing['state'] != '') ? xtc_get_zone_code(((isset($order->billing['country_id'])) ? $order->billing['country_id'] : 0), ((isset($order->billing['zone_id'])) ? $order->billing['zone_id'] : 0), $order->billing['state']) : '')));

    if (isset($order->billing['company']) && $order->billing['company'] != '') {
      $payment_address->setLine2($this->encode_utf8($order->billing['company']));
    }

    if ($order->billing['suburb'] != '') {
      $payment_address->setLine1($this->encode_utf8($order->billing['street_address'].', '.$order->billing['suburb']));
    }

    $payer_info->setBillingAddress($payment_address)
               ->setEmail($this->encode_utf8($order->customer['email_address']))
               ->setFirstName($this->encode_utf8($order->billing['firstname']))
               ->setLastName($this->encode_utf8($order->billing['lastname']));
    
    $patch_payment = new Patch();
    $patch_payment->setOp('add')
                  ->setPath('/payer/payer_info')
                  ->setValue($payer_info);
    $patches_array[] = $patch_payment;

    // set address
    $shipping_address = new ShippingAddress();      
    
    if ($order->delivery === false) {
      $order->delivery = $order->billing;
    }
    $shipping_address->setRecipientName($this->encode_utf8($order->delivery['firstname'].' '.$order->delivery['lastname']))
                     ->setLine1($this->encode_utf8($order->delivery['street_address']))
                     ->setCity($this->encode_utf8($order->delivery['city']))
                     ->setCountryCode($this->encode_utf8(((isset($order->delivery['country_iso_2'])) ? $order->delivery['country_iso_2'] : $order->delivery['country']['iso_code_2'])))
                     ->setPostalCode($this->encode_utf8($order->delivery['postcode']))
                     ->setState($this->encode_utf8(((isset($order->delivery['state']) && $order->delivery['state'] != '') ? xtc_get_zone_code(((isset($order->delivery['country_id'])) ? $order->delivery['country_id'] : 0), ((isset($order->delivery['zone_id'])) ? $order->delivery['zone_id'] : 0), $order->delivery['state']) : '')));

    if (isset($order->delivery['company']) && $order->delivery['company'] != '') {
      $shipping_address->setLine2($this->encode_utf8($order->delivery['company']));
    }

    if ($order->delivery['suburb'] != '') {
      $shipping_address->setLine1($this->encode_utf8($order->delivery['street_address'].', '.$order->delivery['suburb']));
    }

    $patch_shipping = new Patch();
    $patch_shipping->setOp('add')
                   ->setPath('/transactions/0/item_list/shipping_address')
                   ->setValue($shipping_address);
    $patches_array[] = $patch_shipping;
   
    $patch_invoice = new Patch();
    $patch_invoice->setOp('replace')
                  ->setPath('/transactions/0/invoice_number')
                  ->setValue($this->get_config('PAYPAL_CONFIG_INVOICE_PREFIX').$insert_id);
    $patches_array[] = $patch_invoice;
       
    // set details
    $this->details = new Details(); 

    // set amount 
    $this->amount = new Amount(); 
    
    // set totals
    $this->get_totals($order->totals);
          
    $this->amount->setCurrency($order->info['currency'])
                 ->setDetails($this->details);
    
    $patch_amount = new Patch();
    $patch_amount->setOp('replace')
                 ->setPath('/transactions/0/amount')
                 ->setValue($this->amount);
    $patches_array[] = $patch_amount;
    
    // set ItemList
    if ($this->get_config('PAYPAL_ADD_CART_DETAILS') == '0'
        || $this->check_discount() === true
        ) 
    { 
      $item = array();
      $item[0] = new Item(); 
      $item[0]->setName($this->encode_utf8(MODULE_PAYMENT_PAYPAL_TEXT_ORDER))
              ->setCurrency($order->info['currency']) 
              ->setQuantity(1) 
              ->setPrice($this->details->getSubtotal()); 
    } else {
      for ($i = 0, $n = sizeof($order->products); $i < $n; $i ++) {
        $item[$i] = new Item(); 
        $item[$i]->setName($this->encode_utf8($order->products[$i]['name']))
                 ->setCurrency($order->info['currency']) 
                 ->setQuantity($order->products[$i]['qty']) 
                 ->setPrice($order->products[$i]['price'])
                 ->setSku(($order->products[$i]['model'] != '') ? $order->products[$i]['model'] : $order->products[$i]['id']); 

        if (isset($order->products[$i]['attributes'])) {
          $attributes_string = '';
          $order->products[$i]['attributes'] = array_values($order->products[$i]['attributes']);
          for ($j = 0, $n2 = sizeof($order->products[$i]['attributes']); $j < $n2; $j ++) {
            $attributes_string .= $order->products[$i]['attributes'][$j]['option'].': '.$order->products[$i]['attributes'][$j]['value'].', ';
          }
          $item[$i]->setName($this->encode_utf8($order->products[$i]['name'].' - '.substr($attributes_string, 0, -2)));
        }
      }
    }

    $patch_items = new Patch();
    $patch_items->setOp('replace')
                ->setPath('/transactions/0/item_list/items')
                ->setValue($item);
    $patches_array[] = $patch_items;

    $patchRequest->setPatches($patches_array);     
    
    try {
      // update payment
      $payment->update($patchRequest, $apiContext);      

    } catch (Exception $ex) {
      $this->LoggingManager->log('DEBUG', 'Patch', array('exception' => $ex));

      if ($order_exists === false) {
        $this->unset_session_payment();
        xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
      }

      $this->return_to_payment_link($insert_id);
      $this->remove_order($insert_id);
      $this->unset_session_payment();
      unset($_SESSION['tmp_oID']);
      xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'payment_error='.$this->code, 'NONSSL'));
    }
    
    // the execute call needs only the payment id, so the payment is not read again after the PATCH

    // PaymentExecution
    $execution = new PaymentExecution();
    $execution->setPayerId($_SESSION['paypal']['PayerID']);

    $execute_error = null;
    $execute_unreadable = false;
    // only the answer of the execute call confirms it: the call starts from an empty payment with the id of this checkout
    $payment = new Payment();
    $payment->setId($_SESSION['paypal']['paymentId']);
    // the SDK refuses a payment without its id before it sends the request, PayPal has not answered then
    $execute_sent = ((is_string($payment->getId())) ? (trim($payment->getId()) != '') : ($payment->getId() !== null));
    try {
      // Execute the payment
      $payment->execute($execution, $apiContext);      

    } catch (Exception $ex) {
      $this->LoggingManager->log('DEBUG', 'Execute', array('exception' => $ex));
      // the SDK checks the answer after the request, e.g. a total that is no number: PayPal answered, its content is unknown
      if ($ex instanceof InvalidArgumentException && $execute_sent === true) {
        $execute_unreadable = true;
      } else {
        $execute_error = $ex;
      }
    } catch (Throwable $ex) {
      // an answer the SDK cannot map, e.g. an object as id, ends in an Error of PHP: PayPal answered, its content is unknown
      $this->LoggingManager->log('DEBUG', 'Execute', array('exception' => $ex));
      $execute_unreadable = true;
    }

    $executed_sale_id = $this->get_executed_sale_id($payment, $execute_error, $execute_unreadable);

    // an answer without the executed payment, e.g. an empty one, leaves the payment as it was read before; one for another payment confirms nothing
    if ($execute_error !== null || $execute_unreadable === true || $payment->getState() !== 'approved' || $payment->getId() !== $_SESSION['paypal']['paymentId']) {
      $payment = $this->check_failed_execute($execute_error, $apiContext, $executed_sale_id);
      if ($payment === false) {
        // the order is kept, the checkout completes it with the payment still open
        return;
      }
      if ($payment === null) {
        $this->return_to_payment_link($insert_id);
        $this->remove_order($insert_id);
        $this->unset_session_payment();
        $this->unset_tmp_order($insert_id);
        xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'payment_error='.$this->code, 'NONSSL'));
      }
    }

    // capture
    $captured_id = '';
    $auto_capture = (($this->transaction_type == 'order' || $this->transaction_type == 'authorize') && $this->get_config('PAYPAL_CAPTURE_MANUELL') == '0');
    if ($auto_capture === true) {
      $captured_id = $this->capture_payment($payment);
    }

    $sql_data_array = array(
      'orders_id' => $insert_id,
      'payment_id' => $_SESSION['paypal']['paymentId'],
      'payer_id' => $_SESSION['paypal']['PayerID'],
    );
    // the sale of the execute answer stays when the read below fails, the webhook does not add it later
    if ($this->transaction_type == 'sale') {
      $executed = $this->get_orders_status($payment);
      if (is_array($executed) && $executed['transaction_id'] != '') {
        $sql_data_array['transaction_id'] = $executed['transaction_id'];
      } elseif ($executed_sale_id != '') {
        // a check that confirms the payment without its sale keeps the one of the execute answer
        $sql_data_array['transaction_id'] = $executed_sale_id;
      }
    }
    // the capture of an authorization or an order stays the same way
    if (is_string($captured_id) && $captured_id != '') {
      $sql_data_array['transaction_id'] = $captured_id;
    }
    if (xtc_db_perform(TABLE_PAYPAL_PAYMENT, $sql_data_array) === false) {
      // PayPal confirmed the payment, so the order goes on; the history keeps the reference for the merchant and the payment link
      $this->add_order_history('Payment ID: '.$_SESSION['paypal']['paymentId'].self::MISSING_REFERENCE_NOTE, $insert_id);
    }

    $payment = $this->read_payment($apiContext);
    if ($payment === null) {
      $this->keep_unclear_payment($_SESSION['paypal']['paymentId'], ((isset($sql_data_array['transaction_id'])) ? $sql_data_array['transaction_id'] : ''));
      return;
    }
    $payment = $this->capture_late_authorization($payment, $captured_id, $auto_capture, $apiContext);
    if ($payment === null) {
      return;
    }

    $status = $this->get_orders_status($payment);
    if ($status['status_id'] < 0) {
      $check_query = xtc_db_query("SELECT orders_status
                                     FROM ".TABLE_ORDERS." 
                                    WHERE orders_id = '".(int)$insert_id."'");
      $check = xtc_db_fetch_array($check_query);
      $status['status_id'] = $check['orders_status'];
    }
    $this->update_order($status['comment'], $status['status_id'], $insert_id);    

    // a payment without its transaction keeps the one the execute returned; a read that does not list the capture yet keeps the capture
    if ($status['transaction_id'] != '' && $captured_id == '') {
      xtc_db_query("UPDATE ".TABLE_PAYPAL_PAYMENT."
                       SET transaction_id = '".xtc_db_input($status['transaction_id'])."'
                     WHERE orders_id = '".$insert_id."'");
    }
  }
    
  
  // the sale a readable execute answer for this payment already names, the webhook does not add it to a kept order later
  function get_executed_sale_id($payment, $execute_error, $execute_unreadable) {
    if ($execute_error !== null
        || $execute_unreadable === true
        || $this->transaction_type != 'sale'
        || $payment->getId() !== $_SESSION['paypal']['paymentId']
        )
    {
      return '';
    }
    $executed = $this->get_orders_status($payment);
    return ((is_array($executed)) ? $executed['transaction_id'] : '');
  }


  // PayPal decides after a failed or unreadable execute: the executed payment, false when the checkout keeps the order
  // with its payment still open, or null when PayPal did not execute it
  function check_failed_execute($exception, $apiContext, $transaction_id = '') {
    // PAYMENT_ALREADY_DONE answers the repeat of a request PayPal has processed
    $refused = !in_array($this->get_refusal_name($exception), array('', 'PAYMENT_ALREADY_DONE', 'RATE_LIMIT_REACHED'), true);

    $payment = $this->read_payment($apiContext);

    if ($payment === null) {
      if ($refused === false) {
        $this->keep_unclear_payment($_SESSION['paypal']['paymentId'], $transaction_id);
        return false;
      }
      return null;
    }

    if ($payment->getState() === 'approved') {
      return $payment;
    }

    // failed is the verdict of PayPal, created proves no execution only after a refusal:
    // after a timeout or an error of PayPal an accepted request may not show yet, any other state is still open at PayPal
    if ($payment->getState() !== 'failed'
        && ($payment->getState() !== 'created' || $refused === false)
        )
    {
      // a sale the check already lists stays with the kept order, else the one of the execute answer
      $checked = (($this->transaction_type == 'sale') ? $this->get_orders_status($payment) : null);
      $this->keep_unclear_payment($_SESSION['paypal']['paymentId'], ((is_array($checked) && $checked['transaction_id'] != '') ? $checked['transaction_id'] : $transaction_id));
      return false;
    }

    return null;
  }


  // a 4xx answer with an error name proves that PayPal refused the request, a timeout, a 5xx or an empty answer does not;
  // the name, or '' without a refusal; a rate limit (429) answers a request PayPal has not looked at
  function get_refusal_name($exception) {
    if (!($exception instanceof \PayPal\Exception\PayPalConnectionException)
        || $exception->getCode() < 400
        || $exception->getCode() >= 500
        || $exception->getCode() == 429
        )
    {
      return '';
    }
    $error = json_decode((string)$exception->getData(), true);
    $error_name = ((is_array($error) && isset($error['name']) && is_string($error['name'])) ? trim($error['name']) : '');

    // PayPal names an error in capitals and underscores, e.g. INSTRUMENT_DECLINED; anything else is no readable name
    return ((preg_match('/^[A-Z][A-Z0-9_]*$/', $error_name) === 1) ? $error_name : '');
  }


  // the payment at PayPal, or null when it cannot be read; the SDK returns an empty payment for an answer without JSON
  function read_payment($apiContext) {
    try {
      $payment = Payment::get($_SESSION['paypal']['paymentId'], $apiContext);

    } catch (Throwable $ex) {
      // an object where the SDK expects text ends in an Error of PHP, not an Exception
      $this->LoggingManager->log('DEBUG', 'Payment', array('exception' => $ex));
      return null;
    }

    // the SDK keeps the JSON type of a field, a state that is no text is not readable either; an answer for another payment says nothing about this one
    if (!is_string($payment->getId()) || $payment->getId() !== $_SESSION['paypal']['paymentId']
        || !is_string($payment->getState()) || $payment->getState() == ''
        )
    {
      $this->LoggingManager->log('DEBUG', 'Payment', array('unreadable' => $_SESSION['paypal']['paymentId']));
      return null;
    }

    return $payment;
  }


  // an authorization the final read lists first is captured now under the automatic policy, unless a capture went out before;
  // the payment as PayPal holds it afterwards, or null when the order is kept because that read fails
  function capture_late_authorization($payment, &$captured_id, $auto_capture, $apiContext) {
    global $insert_id;

    if ($auto_capture !== true || $captured_id != '' || $this->capture_sent === true) {
      return $payment;
    }

    $captured_id = $this->capture_payment($payment);
    if ($captured_id == '') {
      return $payment;
    }

    xtc_db_query("UPDATE ".TABLE_PAYPAL_PAYMENT."
                     SET transaction_id = '".xtc_db_input($captured_id)."'
                   WHERE orders_id = '".(int)$insert_id."'
                     AND payment_id = '".xtc_db_input($_SESSION['paypal']['paymentId'])."'");

    $captured = $this->read_payment($apiContext);
    if ($captured === null) {
      $this->keep_unclear_payment($_SESSION['paypal']['paymentId'], $captured_id);
      return null;
    }

    return $captured;
  }


  // PayPal gives a transaction id of letters, digits, hyphens and underscores, up to the 64 characters of the column; any other value is no id the shop can use
  function is_transaction_id($id) {
    return (is_string($id) && preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,63}$/D', $id) === 1);
  }


  // the checkout of the session owns its order only, a payment link pays the order of an earlier checkout
  function unset_tmp_order($orders_id) {
    if (isset($_SESSION['tmp_oID']) && (int)$_SESSION['tmp_oID'] === (int)$orders_id) {
      unset($_SESSION['tmp_oID']);
    }
  }


  // a payment link pays a completed order: a payment that is not made leaves it as it is, the link page offers the payment again
  function return_to_payment_link($orders_id) {
    global $messageStack;

    if (!in_array($this->code, array('paypallink', 'paypalpluslink'))) {
      return;
    }

    $this->unset_session_payment();
    // the link page logs a guest off, which empties the cart of the session: the guest gets the notice in the cart
    if ($this->code == 'paypallink' && !isset($_SESSION['customer_id'])) {
      $messageStack->add_session('shopping_cart', MODULE_PAYMENT_PAYPALLINK_TEXT_ERROR_MESSAGE);
      xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, '', 'SSL'));
    }
    $check_query = xtc_db_query("SELECT customers_email_address
                                   FROM ".TABLE_ORDERS."
                                  WHERE orders_id = '".(int)$orders_id."'");
    $check = xtc_db_fetch_array($check_query);
    $link_token = $this->get_paypal_link_token((int)$orders_id, ((is_array($check)) ? $check['customers_email_address'] : ''));
    xtc_redirect(xtc_href_link('callback/paypal/'.$this->code.'.php', 'payment_error='.$this->code.'&oID='.(int)$orders_id.'&key='.$link_token, 'SSL'));
  }


  // a payment link starts no second payment for an order with a payment: its reference, or the note written
  // when the reference could not be saved; a failed read returns $unreadable, the link page blocks then,
  // the link in mail and account stays, its page checks again
  function has_payment_started($orders_id, $unreadable = true) {
    $check_query = xtc_db_query("SELECT paypal_id
                                   FROM ".TABLE_PAYPAL_PAYMENT."
                                  WHERE orders_id = '".(int)$orders_id."'");
    if ($check_query === false) {
      return $unreadable;
    }
    if (xtc_db_num_rows($check_query) > 0) {
      return true;
    }

    $noted = $this->get_noted_payments($orders_id);
    if ($noted === false) {
      return $unreadable;
    }

    return (count($noted) > 0);
  }


  // the payments the history of an order notes as kept or without their reference and that are not released,
  // false when the history cannot be read; the order comment of the customer goes to the same history, a note with
  // its text is not one of the module; the REST V2 notes end the same way but name an Order ID, they belong to a
  // payment of the other module
  function get_noted_payments($orders_id) {
    $check_query = xtc_db_query("SELECT osh.comments AS note,
                                        o.comments AS order_comment
                                   FROM ".TABLE_ORDERS_STATUS_HISTORY." osh
                                   JOIN ".TABLE_ORDERS." o
                                        ON o.orders_id = osh.orders_id
                                  WHERE osh.orders_id = '".(int)$orders_id."'
                                    AND (osh.comments LIKE 'Payment ID: %".xtc_db_input(self::UNCLEAR_PAYMENT_NOTE)."'
                                         OR osh.comments LIKE 'Payment ID: %".xtc_db_input(self::MISSING_REFERENCE_NOTE)."'
                                         OR osh.comments LIKE 'Payment ID: %".xtc_db_input(self::RELEASED_PAYMENT_NOTE)."')");
    if ($check_query === false) {
      return false;
    }

    $noted = array();
    $released = array();
    while ($check = xtc_db_fetch_array($check_query)) {
      if ((string)$check['note'] === (string)$check['order_comment']) {
        continue;
      }
      foreach (array(self::UNCLEAR_PAYMENT_NOTE, self::MISSING_REFERENCE_NOTE, self::RELEASED_PAYMENT_NOTE) as $note_end) {
        if (substr((string)$check['note'], -strlen($note_end)) === $note_end) {
          $payment_id = substr((string)$check['note'], strlen('Payment ID: '), -strlen($note_end));
          if ($note_end == self::RELEASED_PAYMENT_NOTE) {
            $released[$payment_id] = true;
          } else {
            $noted[$payment_id] = true;
          }
          break;
        }
      }
    }

    return array_keys(array_diff_key($noted, $released));
  }


  // a payment PayPal declined for good opens the payment link of its order again; only that verdict for every payment
  // of the order releases it, an open, unreadable or paid one keeps the block; the history keeps each released payment
  function release_declined_payment($orders_id) {
    $payment_ids = $this->get_noted_payments($orders_id);
    $check_query = xtc_db_query("SELECT payment_id
                                   FROM ".TABLE_PAYPAL_PAYMENT."
                                  WHERE orders_id = '".(int)$orders_id."'");
    if ($payment_ids === false || $check_query === false) {
      return false;
    }
    while ($check = xtc_db_fetch_array($check_query)) {
      if (!in_array((string)$check['payment_id'], $payment_ids, true)) {
        $payment_ids[] = (string)$check['payment_id'];
      }
    }
    if (count($payment_ids) < 1) {
      return false;
    }

    $apiContext = $this->apiContext();
    foreach ($payment_ids as $payment_id) {
      try {
        $payment = Payment::get($payment_id, $apiContext);
      } catch (Throwable $ex) {
        $this->LoggingManager->log('DEBUG', 'Payment', array('exception' => $ex));
        return false;
      }
      if ($payment->getId() !== $payment_id || $payment->getState() !== 'failed') {
        return false;
      }
    }

    foreach ($payment_ids as $payment_id) {
      // the entry first: without it the note still blocks, without the deleted reference the reference does
      if ($this->add_order_history('Payment ID: '.$payment_id.self::RELEASED_PAYMENT_NOTE, $orders_id) === false) {
        return false;
      }
      xtc_db_query("DELETE FROM ".TABLE_PAYPAL_PAYMENT."
                          WHERE orders_id = '".(int)$orders_id."'
                            AND payment_id = '".xtc_db_input($payment_id)."'", 'db_link', $delete_info);
      if (!is_array($delete_info) || $delete_info['success'] !== true) {
        return false;
      }
    }

    return ($this->has_payment_started($orders_id) === false);
  }


  // a payment link pays an order of an earlier checkout, the session may hold the PayPal data of another checkout
  function unset_session_payment() {
    if (!in_array($this->code, array('paypallink', 'paypalpluslink'))) {
      unset($_SESSION['paypal']);
      return;
    }

    unset($_SESSION['paypal']['paymentId']);
    unset($_SESSION['paypal']['PayerID']);
    if (empty($_SESSION['paypal'])) {
      unset($_SESSION['paypal']);
    }
  }


  // the money may have moved, so the order and its PayPal reference stay; the checkout completes the order like one whose
  // payment is still open, the webhook adds the transaction later; a payment link leaves the order it pays as it is
  function keep_unclear_payment($payment_id, $transaction_id = '') {
    global $insert_id;

    $this->LoggingManager->log('WARNING', 'Payment not confirmed, order kept', array(
      'payment_id' => $payment_id,
      'orders_id' => ((isset($insert_id)) ? (int)$insert_id : 0),
    ));

    if (isset($insert_id) && (int)$insert_id > 0) {
      // one statement: older installs may lack the unique key on payment_id, a second row would block it
      $payer_id = ((isset($_SESSION['paypal']['PayerID'])) ? $_SESSION['paypal']['PayerID'] : '');
      $link_query = xtc_db_query("INSERT INTO ".TABLE_PAYPAL_PAYMENT." (orders_id, payment_id, payer_id, transaction_id)
                                       SELECT '".(int)$insert_id."',
                                              '".xtc_db_input($payment_id)."',
                                              '".xtc_db_input($payer_id)."',
                                              '".xtc_db_input($transaction_id)."'
                                         FROM DUAL
                                        WHERE NOT EXISTS (SELECT 1
                                                            FROM ".TABLE_PAYPAL_PAYMENT."
                                                           WHERE payment_id = '".xtc_db_input($payment_id)."')");
      if ($link_query === false) {
        $this->LoggingManager->log('ERROR', 'Payment link not saved', array('payment_id' => $payment_id, 'orders_id' => (int)$insert_id));
      }

      // the comment keeps the reference even when the link could not be saved; a failed status update writes no entry, then it follows alone
      $comment = 'Payment ID: '.$payment_id.self::UNCLEAR_PAYMENT_NOTE;
      if (in_array($this->code, array('paypallink', 'paypalpluslink'))) {
        // the order of a payment link keeps its status, only the note is added
        $this->add_order_history($comment, $insert_id);
      } elseif ($this->update_order($comment, $this->order_status_pending, $insert_id) === false) {
        $this->add_order_history($comment, $insert_id);
      }
    }

    // the checkout goes on with mail, export and its end, as for a payment PayPal reports as pending
    if (!in_array($this->code, array('paypallink', 'paypalpluslink'))) {
      return true;
    }

    // a payment link pays an order of an earlier checkout, the cart of this session does not belong to it
    $this->unset_session_payment();
    $this->unset_tmp_order($insert_id);

    // the notice goes in the link, so the shopping cart shows it also when the return came without the session cookie
    xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'checkout_error=payment_unconfirmed', 'SSL'));
  }


  // the webhook completes an order whose checkout saved no transaction: the transaction, the capture the automatic policy
  // still owes and the instructions of PayPal Plus; false when PayPal or the shop cannot be read or written now, PayPal
  // delivers the event again; with a saved transaction only the missing instructions are added; an event that reports a
  // transaction ($transaction_event) stays open until its transaction is saved, a read that lists none yet is behind;
  // the capture an event reports ($event_capture_id) is kept without a second capture
  function complete_kept_payment($orders_id, $paypal_id, $payment_id, $saved_transaction_id = '', $transaction_event = false, $event_capture_id = '') {
    try {
      $payment = Payment::get($payment_id, $this->apiContext());
    } catch (Throwable $ex) {
      $this->LoggingManager->log('DEBUG', 'Payment', array('exception' => $ex));
      return false;
    }
    if (!is_string($payment->getId()) || $payment->getId() !== $payment_id
        || !is_string($payment->getState()) || $payment->getState() == ''
        )
    {
      return false;
    }
    // only an executed payment has a transaction, a later event brings it
    if ($payment->getState() !== 'approved') {
      return ($saved_transaction_id != '' || $transaction_event !== true);
    }

    // the instructions before the transaction: a delivery that cannot save them leaves the transaction open, the next one tries again;
    // a payment link saves none, as in its checkout
    if ($this->code == 'paypalplus' && is_object($payment->getPaymentInstruction())) {
      $instructions = $this->has_payment_instructions($orders_id);
      if ($instructions === null) {
        return false;
      }
      if ($instructions === false) {
        // only the instructions, as in the checkout: no resource of the payment is read again
        $instructed = new Payment();
        $instructed->setId($payment->getId())
                   ->setPaymentInstruction($payment->getPaymentInstruction());
        try {
          $this->save_payment_instructions($orders_id, $instructed);
        } catch (Throwable $ex) {
          // an instruction the SDK cannot map ends in an Error of PHP
          $this->LoggingManager->log('DEBUG', 'Payment', array('exception' => $ex));
          return false;
        }
        if ($this->has_payment_instructions($orders_id) !== true) {
          return false;
        }
      }
    }

    if ($saved_transaction_id != '') {
      return true;
    }

    $transaction_id = '';
    if (in_array($payment->getIntent(), array('authorize', 'order'), true) && $this->get_config('PAYPAL_CAPTURE_MANUELL') == '0'
        && $this->is_transaction_id($event_capture_id)
        )
    {
      // the read may not list the capture of the event yet
      $transaction_id = $event_capture_id;
    } elseif (in_array($payment->getIntent(), array('authorize', 'order'), true) && $this->get_config('PAYPAL_CAPTURE_MANUELL') == '0') {
      // an authorization PayPal has captured already is not captured again, its capture is kept
      $this->capture_refused = false;
      $transaction_id = $this->capture_payment($payment, $orders_id);
      if ($transaction_id == '' && $this->capture_refused !== true) {
        // only a refused capture saves the authorization: a capture made without its answer, or one PayPal does not list yet
        // next to the captured authorization, leaves the event open; the next delivery reads the payment again
        return false;
      }
    }
    if ($transaction_id == '') {
      $status = $this->get_orders_status($payment);
      $transaction_id = ((is_array($status)) ? $status['transaction_id'] : '');
    }
    if ($transaction_id != '') {
      xtc_db_query("UPDATE ".TABLE_PAYPAL_PAYMENT."
                       SET transaction_id = '".xtc_db_input($transaction_id)."'
                     WHERE paypal_id = '".(int)$paypal_id."'
                       AND transaction_id = ''", 'db_link', $transaction_info);
      if (!is_array($transaction_info) || $transaction_info['success'] !== true) {
        return false;
      }
    }

    return ($transaction_id != '' || $transaction_event !== true);
  }


  // whether the order has saved payment instructions, null when that cannot be read
  function has_payment_instructions($orders_id) {
    $instruction_query = xtc_db_query("SELECT orders_id
                                         FROM ".TABLE_PAYPAL_INSTRUCTIONS."
                                        WHERE orders_id = '".(int)$orders_id."'");
    if ($instruction_query === false) {
      return null;
    }

    return (xtc_db_num_rows($instruction_query) > 0);
  }


  // a kept PayPal Plus order whose checkout saved its transaction but no instructions gets them from the webhook
  function is_kept_without_instructions($orders_id, $payment_id) {
    if ($this->code != 'paypalplus') {
      return false;
    }
    $noted = $this->get_noted_payments($orders_id);
    if ($noted === false || !in_array((string)$payment_id, $noted, true)) {
      return false;
    }

    return ($this->has_payment_instructions($orders_id) !== true);
  }


  // the history of a kept order notes its payment when the reference could not be saved; the reference comes back for
  // the one order whose number PayPal holds as the invoice number of this payment, else the merchant decides;
  // null when the history, PayPal or the reference cannot be read or written now, PayPal delivers the event again
  function recover_payment_reference($payment_id) {
    $check_query = xtc_db_query("SELECT osh.orders_id,
                                        osh.comments AS note,
                                        o.comments AS order_comment
                                   FROM ".TABLE_ORDERS_STATUS_HISTORY." osh
                                   JOIN ".TABLE_ORDERS." o
                                        ON o.orders_id = osh.orders_id
                                  WHERE osh.comments IN ('".xtc_db_input('Payment ID: '.$payment_id.self::UNCLEAR_PAYMENT_NOTE)."',
                                                         '".xtc_db_input('Payment ID: '.$payment_id.self::MISSING_REFERENCE_NOTE)."')");
    if ($check_query === false) {
      return null;
    }
    $orders = array();
    while ($check = xtc_db_fetch_array($check_query)) {
      if ((string)$check['note'] !== (string)$check['order_comment']) {
        $orders[(int)$check['orders_id']] = true;
      }
    }
    if (count($orders) != 1) {
      return false;
    }
    $orders_id = key($orders);
    // a released payment stays released
    $noted = $this->get_noted_payments($orders_id);
    if ($noted === false) {
      return null;
    }
    if (!in_array((string)$payment_id, $noted, true)) {
      return false;
    }

    try {
      $payment = Payment::get($payment_id, $this->apiContext());
      $transactions = $payment->getTransactions();
      $invoice_number = ((is_array($transactions) && isset($transactions[0]) && is_object($transactions[0])) ? $transactions[0]->getInvoiceNumber() : null);
      $payer = $payment->getPayer();
      $payer_info = ((is_object($payer)) ? $payer->getPayerInfo() : null);
      $payer_id = ((is_object($payer_info) && is_string($payer_info->getPayerId())) ? $payer_info->getPayerId() : '');
    } catch (Throwable $ex) {
      $this->LoggingManager->log('DEBUG', 'Payment', array('exception' => $ex));
      return null;
    }
    // an answer without this payment, e.g. an empty one, says nothing about its invoice number
    if ($payment->getId() !== $payment_id) {
      return null;
    }
    if (!is_string($invoice_number)
        || $invoice_number !== $this->get_config('PAYPAL_CONFIG_INVOICE_PREFIX').$orders_id
        )
    {
      $this->LoggingManager->log('ERROR', 'Payment reference not recovered', array('payment_id' => $payment_id, 'orders_id' => $orders_id));
      return false;
    }

    // one statement: older installs may lack the unique key on payment_id, a second row would block it
    xtc_db_query("INSERT INTO ".TABLE_PAYPAL_PAYMENT." (orders_id, payment_id, payer_id, transaction_id)
                       SELECT '".(int)$orders_id."',
                              '".xtc_db_input($payment_id)."',
                              '".xtc_db_input($payer_id)."',
                              ''
                         FROM DUAL
                        WHERE NOT EXISTS (SELECT 1
                                            FROM ".TABLE_PAYPAL_PAYMENT."
                                           WHERE payment_id = '".xtc_db_input($payment_id)."')", 'db_link', $insert_info);

    return ((is_array($insert_info) && $insert_info['success'] === true) ? true : null);
  }


  function capture_payment($payment, $order_id = '', $total = '', $final = true) {    
    global $insert_id;
    
    // the id of the capture, the checkout keeps it when the read of the payment fails afterwards
    $capture_id = '';

    if ($order_id == '') {
      $order_id = $insert_id;
    }
    
     // auth
    $apiContext = $this->apiContext();

    try {
      // get transaction
      $transactions = $payment->getTransactions();
      $relatedResources = ((is_array($transactions) && isset($transactions[0]) && is_object($transactions[0])) ? $transactions[0]->getRelatedResources() : null);
      // an approved payment PayPal lists without its resources yet has nothing to capture, the checkout still saves its reference
      if (!is_array($relatedResources)) {
        $relatedResources = array();
      }
      
      $resource = null;
      for ($i=0, $n=count($relatedResources); $i<$n; $i++) {
        $relatedResource = $relatedResources[$i];
        if ($relatedResource->__isset('sale')) {
          $resource = $relatedResource->getSale($relatedResource);
        } elseif ($relatedResource->__isset('order')) {
          $resource = $relatedResource->getOrder($relatedResource);
        } elseif ($relatedResource->__isset('authorization')) {
          $resource = $relatedResource->getAuthorization($relatedResource);
        }
        // a resource that names another payment as its parent is not captured for this payment, a later one of this payment is
        if (is_object($resource) && ($resource->getParentPayment() === null || $resource->getParentPayment() === $payment->getId())) {
          break;
        }
        $resource = null;
      }
      
      // without a resource to capture, or with one PayPal has captured in full or in part, the checkout sends no capture and keeps the last capture of this payment the read lists
      if (!defined('RUN_MODE_ADMIN') && (!is_object($resource) || in_array($resource->getState(), array('captured', 'partially_captured'), true))) {
        foreach ($relatedResources as $relatedResource) {
          if (is_object($relatedResource) && $relatedResource->__isset('capture')) {
            $listed = $relatedResource->getCapture();
            if (is_object($listed) && $this->is_transaction_id($listed->getId())
                && ($listed->getParentPayment() === null || $listed->getParentPayment() === $payment->getId())
                )
            {
              $capture_id = $listed->getId();
            }
          }
        }
      } elseif (is_object($resource)) {
        $this->amount = $resource->getAmount();
        $this->amount->__unset('details');

        if ($total != '' && $total > 0) {
          $this->amount->setTotal($total);
        }
  
        // set capture
        $capture = new Capture();
        $capture->setIsFinalCapture($final);
        $capture->setAmount($this->amount);

        // an automatic capture takes the whole authorization once: a repeated request returns the capture of the first one
        if (!defined('RUN_MODE_ADMIN') && $this->is_transaction_id($resource->getId())) {
          $apiContext->setRequestId(md5('capture'.$resource->getId()));
        }

        try {
          // capture
          $this->capture_sent = true;
          $captured = $resource->capture($capture, $apiContext);
          $success = true;
          // a capture that names another payment as its parent is not the one of this payment
          if (is_object($captured) && $captured->getParentPayment() !== null && $captured->getParentPayment() !== $payment->getId()) {
            $success = false;
          } elseif (is_object($captured) && $this->is_transaction_id($captured->getId())) {
            $capture_id = $captured->getId();
          }
          // only a completed capture is booked as captured, a pending one keeps its id and the status of the read
          if (!is_object($captured) || $captured->getState() !== 'completed') {
            $success = false;
          }
        } catch (Exception $ex) {
          $this->LoggingManager->log('DEBUG', 'Capture', array('exception' => $ex));
          $success = false;
          // AUTHORIZATION_ALREADY_COMPLETED and ORDER_ALREADY_COMPLETED report a capture made before, a read lists it;
          // DUPLICATE_REQUEST_ID and a conflict (409) answer a capture repeated with its request id while PayPal may still process the first one
          $this->capture_refused = ($ex->getCode() != 409 && !in_array($this->get_refusal_name($ex), array('', 'AUTHORIZATION_ALREADY_COMPLETED', 'ORDER_ALREADY_COMPLETED', 'RATE_LIMIT_REACHED', 'DUPLICATE_REQUEST_ID'), true));

          if (defined('RUN_MODE_ADMIN') && $ex instanceof \PayPal\Exception\PayPalConnectionException) {
            $error_json = $ex->getData();
            $error = json_decode($error_json, true);
        
            $_SESSION['pp_error'] = $error['message'];
          }
        }
      
        if ($success === true) {
          if ($this->order_status_capture < 0) {
            $check_query = xtc_db_query("SELECT orders_status
                                           FROM ".TABLE_ORDERS." 
                                          WHERE orders_id = '".(int)$order_id."'");
            $check = xtc_db_fetch_array($check_query);
            $this->order_status_capture = $check['orders_status'];
          }
          $this->update_order(TEXT_PAYPAL_CAPTURED, $this->order_status_capture, $order_id);      
        }
      }
    } catch (Exception $ex) {
      $this->LoggingManager->log('DEBUG', 'Capture', array('exception' => $ex));
    }

    return $capture_id;
  }


  function get_orders_status($payment) {
     // auth
    $apiContext = $this->apiContext();

    try {
      // get transaction
      $transactions = $payment->getTransactions();
      $relatedResources = ((is_array($transactions) && isset($transactions[0]) && is_object($transactions[0])) ? $transactions[0]->getRelatedResources() : null);

      // the SDK returns null for a payment without its sale yet, the webhook follows
      if (!is_array($relatedResources) || count($relatedResources) < 1) {
        return array(
          'status_id' => $this->order_status_pending,
          'comment' => 'Payment ID: '.$payment->getId().' - no transaction yet',
          'transaction_id' => '',
        );
      }
      // a refund carries its own id and state, the status and the transaction id come from the last entry that is no refund,
      // has a text id (the SDK keeps the JSON type) and names no other payment as its parent
      $resource = null;
      foreach (array_reverse($relatedResources) as $relatedResource) {
        if (!is_object($relatedResource)) {
          continue;
        }
        if ($relatedResource->__isset('sale')) {
          $resource = $relatedResource->getSale($relatedResource);
        }
        if ($relatedResource->__isset('capture')) {
          $resource = $relatedResource->getCapture($relatedResource);
        }
        if ($relatedResource->__isset('order')) {
          $resource = $relatedResource->getOrder($relatedResource);
        }
        if ($relatedResource->__isset('authorization')) {
          $resource = $relatedResource->getAuthorization($relatedResource);
        }
        if (is_object($resource) && $this->is_transaction_id($resource->getId())
            && ($resource->getParentPayment() === null || $resource->getParentPayment() === $payment->getId())
            )
        {
          break;
        }
        $resource = null;
      }

      // an empty entry carries no transaction either
      if (!is_object($resource)) {
        return array(
          'status_id' => $this->order_status_pending,
          'comment' => 'Payment ID: '.$payment->getId().' - no transaction yet',
          'transaction_id' => '',
        );
      }

      // the SDK keeps the JSON type of the state, only the text completed finishes the transaction
      $status_id = (($resource->getState() === 'completed') ? $this->order_status_success : $this->order_status_pending);

      return array(
        'status_id' => $status_id,
        'comment' => 'Transaction ID: '.$resource->getId(),
        'transaction_id' => $resource->getId(),
      );
      
    } catch (Exception $ex) {
      $this->LoggingManager->log('DEBUG', 'Transactions', array('exception' => $ex));
    }
  }


  function get_order_details($oID) {
    $orders_query = xtc_db_query("SELECT p.*,
                                         o.customers_address_format_id
                                    FROM ".TABLE_PAYPAL_PAYMENT." p
                                    JOIN ".TABLE_ORDERS." o
                                         ON p.orders_id = o.orders_id
                                   WHERE p.orders_id = '".(int)$oID."'");
    if (xtc_db_num_rows($orders_query) > 0) {
      $orders = xtc_db_fetch_array($orders_query);

      // auth
      $apiContext = $this->apiContext();

      try {
        // Get the payment Object by passing paymentId
        $payment = Payment::get($orders['payment_id'], $apiContext);
        $valid = true;
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'Payment', array('exception' => $ex));
        $valid = false;
      }
      
      if ($valid === true) {
        return $this->get_payment_details($payment);
      }
    } 
  }
  
  
  function get_transaction($id) {
    
    // auth
    $apiContext = $this->apiContext();
        
    try {
      $payment = Sale::get($id, $apiContext);
      $valid = true;
    } catch (Exception $ex) {
      $this->LoggingManager->log('DEBUG', 'Sale', array('exception' => $ex));
      $valid = false;
    }
    
    if ($valid === true) {
      return $payment;
    }

    try {
      $payment = Authorization::get($id, $apiContext);
      $valid = true;
    } catch (Exception $ex) {
      $this->LoggingManager->log('DEBUG', 'Authorization', array('exception' => $ex));
      $valid = false;
    }
    
    if ($valid === true) {
      return $payment;
    }

    try {
      $payment = Capture::get($id, $apiContext);
      $valid = true;
    } catch (Exception $ex) {
      $this->LoggingManager->log('DEBUG', 'Capture', array('exception' => $ex));
      $valid = false;
    }
    
    if ($valid === true) {
      return $payment;
    }

    try {
      $payment = Refund::get($id, $apiContext);
      $valid = true;
    } catch (Exception $ex) {
      $this->LoggingManager->log('DEBUG', 'Refund', array('exception' => $ex));
      $valid = false;
    }
    
    if ($valid === true) {
      return $payment;
    }
  }
  
  
  function get_payment_data($order_id) {
  
    $payment_array = array();
    $orders_query = xtc_db_query("SELECT p.*
                                    FROM ".TABLE_PAYPAL_PAYMENT." p
                                   WHERE p.orders_id = '".(int)$order_id."'");
    if (xtc_db_num_rows($orders_query) > 0) {
      $orders = xtc_db_fetch_array($orders_query);

       // auth
      $apiContext = $this->apiContext();
    
      try {
        // Get the payment Object by passing paymentId
        $payment = Payment::get($orders['payment_id'], $apiContext);

        // an answer for another payment says nothing about the payment of this order
        if ($payment->getId() !== $orders['payment_id']) {
          $this->LoggingManager->log('DEBUG', 'Payment', array('unreadable' => $orders['payment_id']));
          return $payment_array;
        }

        // customer details
        $payer = $payment->getPayer();
        if (is_object($payer)) {
          $payerinfo = $payer->getPayerInfo();
        }
        
        $payment_array = array(
          'id' => $payment->getId(),
          'payment_method' => ((is_object($payer)) ? $payer->getPaymentMethod() : ''),
          'email_address' => ((isset($payerinfo) && is_object($payerinfo)) ? $payerinfo->getEmail() : ''),
          'account_status' => ((is_object($payer)) ? $payer->getStatus() : ''),
          'intent' => $payment->getIntent(),
          'state' => $payment->getState(),
        );
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'Payment', array('exception' => $ex));
      }
    }
    
    return $payment_array;
  }


  function get_payment_details($payment, $order = false) {

    // auth
    $apiContext = $this->apiContext();

    // customer details
    $payer = $payment->getPayer();
    if (is_object($payer)) {
      $payerinfo = $payer->getPayerInfo();
    }
    $customer_data = $this->get_customer_data($payment);
        
    $payment_array = array(
      'id' => $payment->getId(),
      'payment_method' => ((is_object($payer)) ? $payer->getPaymentMethod() : ''),
      'email_address' => ((isset($payerinfo) && is_object($payerinfo)) ? $payerinfo->getEmail() : ''),
      'account_status' => ((is_object($payer)) ? $payer->getStatus() : ''),
      'intent' => $payment->getIntent(),
      'state' => $payment->getState(),
      'address' => ((isset($customer_data['plain'])) ? $customer_data['plain'] : array()),
      'total' => 0,
      'transactions' => array(),
    );

    if ($order === true) {
      $orders_query = xtc_db_query("SELECT orders_id
                                      FROM ".TABLE_PAYPAL_PAYMENT."
                                     WHERE payment_id = '".xtc_db_input($payment->getId())."'");
      $orders = xtc_db_fetch_array($orders_query);
      $payment_array['orders_id'] = $orders['orders_id'];
    }

    // set instruction
    $instruction = $payment->getPaymentInstruction();
    if (is_object($instruction)) {
      $payment_array['instruction'] = $this->parsePaymentInstruction($instruction);
    }
        
    // transaction
    $transactions = $payment->getTransactions();
    $transactions = ((is_array($transactions)) ? $transactions : array());

    for ($t=0, $z=count($transactions); $t<$z; $t++) {
      $transaction = $transactions[$t];
      $relatedResources = $transaction->getRelatedResources();
      // the SDK returns null for a payment without finance transactions
      $relatedResources = ((is_array($relatedResources)) ? $relatedResources : array());
      
      $x = 0;
      for ($i=0, $n=count($relatedResources); $i<$n; $i++) {

        $relatedResource = $relatedResources[$i];

        // an empty entry carries no transaction, the resource of the entry before must not count twice
        $resource = null;
        if (!is_object($relatedResource)) {
          continue;
        }
        if ($relatedResource->__isset('sale')) {
          $resource = $relatedResource->getSale($relatedResource);
        }
        if ($relatedResource->__isset('capture')) {
          $resource = $relatedResource->getCapture($relatedResource);
        }
        if ($relatedResource->__isset('order')) {
          $resource = $relatedResource->getOrder($relatedResource);
        }
        if ($relatedResource->__isset('authorization')) {
          $resource = $relatedResource->getAuthorization($relatedResource);
        }
        if ($relatedResource->__isset('refund')) {
          $resource = $relatedResource->getRefund($relatedResource);
        }
        // the read needs a text id, the SDK keeps the JSON type of the field; a resource of another payment is not shown with this one
        if (!is_object($resource) || !$this->is_transaction_id($resource->getId())
            || ($resource->getParentPayment() !== null && $resource->getParentPayment() !== $payment->getId())
            )
        {
          continue;
        }

        try {
          $object = $resource->get($resource->getId(), $apiContext);
          $valid = true;
        } catch (Throwable $ex) {
          // an object where the SDK expects text ends in an Error of PHP, not an Exception
          $this->LoggingManager->log('DEBUG', 'Transactions', array('exception' => $ex));
          $valid = false;
        }
        
        // a resource read with an empty answer has no amount, it is left out
        if ($valid === true && !is_object($object->getAmount())) {
          $valid = false;
        }

        // the read can name another payment where the embedded entry named none
        if ($valid === true && $object->getParentPayment() !== null && $object->getParentPayment() !== $payment->getId()) {
          $valid = false;
        }

        if ($valid === true) {
          // set amount
          $amount = $object->getAmount();
      
          // set reflect
          $reflect = new ReflectionClass($object);
          
          $type = strtolower($reflect->getShortName());
          
          if ($type == 'refund' 
              && $object->getState() == 'completed'
              && isset($payment_array['instruction'])
              ) 
          {
            $payment_array['instruction'] = $this->updatePaymentInstruction($payment_array['instruction'], $amount);
          }
          
          if ($type == 'sale'
              || $type == 'order'
              || $type == 'authorization'
              )
          {
            $payment_array['total'] = $amount->getTotal();
          }
          
          $payment_array['transactions'][$t]['relatedResource'][$x] = array(
            'id' => $object->getId(),
            'type' => $type,
            'date' => date('Y-m-d H:i:s', strtotime($object->getCreateTime())),
            'state' => $object->getState(),
            'total' => $amount->getTotal(),
            'currency' => $amount->getCurrency(),
            'valid' => ((method_exists($object, 'getValidUntil')) ? date('Y-m-d H:i:s', strtotime($object->getValidUntil())) : ''),          
            'payment' => ((method_exists($object, 'getPaymentMode')) ? $object->getPaymentMode() : ''),          
            'reason' => ((method_exists($object, 'getReasonCode')) ? $object->getReasonCode() : ''),  
          );
          
          $x ++;
        }
      }
    }
  
    return $payment_array;
  }
  

  function parsePaymentInstruction($instruction) {
    
    // include needed functions
    if (!function_exists('xtc_date_short')) {
      require_once(DIR_FS_INC.'xtc_date_short.inc.php');
    }
    
    // set amount
    $amount = $instruction->getAmount();
    
    // set banking
    $banking = $instruction->getRecipientBankingInstruction();
    
    $payment_array = array(
      'reference' => $instruction->getReferenceNumber(),
      'type' => $instruction->getInstructionType(),
      'amount' => array(
        'total' => $amount->getValue(),
        'currency' => $amount->getCurrency(),
      ),
      'date' => xtc_date_short($instruction->getPaymentDueDate()),
      'due_date' => $instruction->getPaymentDueDate(),
      'note' => $instruction->getNote(),
      'bank' => array(
        'name' => $banking->getBankName(),
        'holder' => $banking->getAccountHolderName(),
        'account' => $banking->getAccountNumber(),
        'iban' => $banking->getInternationalBankAccountNumber(),
        'bic' => $banking->getBankIdentifierCode(),
      ),
    );
    
    return $payment_array;
  }

  
  function updatePaymentInstruction($payment_array, $amount) {
    $payment_array['amount']['total'] += $amount->getTotal();
    return $payment_array;
  }
  
  
  function get_customer_data($payment) {
    
    $sql_data_array = array();
    $customer = null;
    $address = null;
    
    try {
      // customer details
      $payer = $payment->getPayer();
      if (is_object($payer)) {
        $customer = $payer->getPayerInfo();
      }
      if (is_object($customer)) {
        $address = $customer->getShippingAddress();
      }
      
      $valid = true;
    } catch (Exception $ex) {
      $this->LoggingManager->log('DEBUG', 'Payer', array('exception' => $ex));
      $valid = false;
    }
        
    if ($valid === true && is_object($address)) {
      $data = array(
        'name' => $customer->getFirstName() . ' ' . $customer->getLastName(),
        'company' => '',
        'firstname' => $customer->getFirstName(),
        'lastname' => $customer->getLastName(),
        'street_address' => $address->getLine1(),
        'suburb' => $address->getLine2(),
        'city' => $address->getCity(),
        'state' => $address->getState(),
        'postcode' => $address->getPostalCode(),
        'country_iso_code_2' => $address->getCountryCode(),
      );

      $country_iso_query = xtc_db_query("SELECT countries_id,
                                                countries_name,
                                                countries_iso_code_2,
                                                countries_iso_code_3
                                           FROM ".TABLE_COUNTRIES." 
                                          WHERE countries_iso_code_2 = '".xtc_db_input($data['country_iso_code_2'])."'");
      $country_iso = xtc_db_fetch_array($country_iso_query);
      $data['country_id'] = $country_iso['countries_id'];
      $data['country'] = array(
        'id' => $country_iso['countries_id'],
        'title' => $country_iso['countries_name'],
        'iso_code_2' => $country_iso['countries_iso_code_2'],
        'iso_code_3' => $country_iso['countries_iso_code_3'],
      );

      $data['zone_id'] = 0;
      $check_query = xtc_db_query("SELECT count(*) AS total 
                                     FROM ".TABLE_ZONES." 
                                    WHERE zone_country_id = '".(int)$data['country_id']."'");
      $check = xtc_db_fetch_array($check_query);
      $entry_state_has_zones = ($check['total'] > 0);
      if ($entry_state_has_zones == true) {
          $zone_query = xtc_db_query("SELECT DISTINCT zone_id
                                                 FROM ".TABLE_ZONES."
                                                WHERE zone_country_id = '".(int)$data['country_id'] ."'
                                                  AND (zone_id = '" . (int)$data['state'] . "'
                                                       OR zone_code = '" . xtc_db_input($data['state']) . "'
                                                       OR zone_name LIKE '" . xtc_db_input($data['state']) . "%'
                                                       )");
        if (xtc_db_num_rows($zone_query) == 1) {
          $zone = xtc_db_fetch_array($zone_query);
          $data['zone_id'] = $zone['zone_id'];
        } else {
          $data['state'] = '';
        }
      }
    
      foreach ($data as $key => $value) {
        $sql_data_array['customers']['customers_'.$key] = $value;
        $sql_data_array['delivery']['delivery_'.$key] = $value;
        $sql_data_array['payment']['payment_'.$key] = $value;
        $sql_data_array['plain'][$key] = $value;
      }
      $sql_data_array['info']['email_address'] = $customer->getEmail();
      $sql_data_array['info']['gender'] = $customer->getSalutation();
      $sql_data_array['info']['telephone'] = $customer->getPhone();
      $sql_data_array['info']['dob'] = $customer->getBirthDate();    
 
      if ($address->getRecipientName() != '') {
        $name = explode(' ', $address->getRecipientName());
        $sql_data_array['delivery']['delivery_name'] = $address->getRecipientName();
        $sql_data_array['delivery']['delivery_firstname'] = $sql_data_array['plain']['firstname'] = array_shift($name);
        $sql_data_array['delivery']['delivery_lastname'] = $sql_data_array['plain']['lastname'] = implode(' ', $name);
      }

      $sql_data_array = array_map(array($this, 'decode_utf8'), $sql_data_array);
    }
    
    return $sql_data_array;
  }
    
    
  function create_subscription() {
    global $order;
        
    // auth
    $apiContext = $this->apiContext();

    $subscriber_name = new Name();
    $subscriber_name->setGivenName($this->encode_utf8($order->customer['firstname']))
                    ->setSurname($this->encode_utf8($order->customer['lastname']));
    
    $shipping_address_name = new Name();
    $shipping_address_name->setFullName($this->encode_utf8($order->delivery['firstname'].' '.$order->delivery['lastname']));
    
    $address = new Address();
    $address->setAddressLine1($this->encode_utf8($order->delivery['street_address']))
            ->setAddressLine2($this->encode_utf8($order->delivery['suburb']))
            ->setAdminArea1('')
            ->setAdminArea2($this->encode_utf8($order->delivery['city']))
            ->setPostalCode($this->encode_utf8($order->delivery['postcode']))
            ->setCountryCode($this->encode_utf8($order->delivery['country']['iso_code_2']));
            
    $shipping_address = new ShippingAddress();
    $shipping_address->setName($shipping_address_name)
                     ->setAddress($address);
    
    $subscriber = new Subscriber();
    $subscriber->setName($subscriber_name)
               ->setEmailAddress($order->customer['email_address'])
               ->setShippingAddress($shipping_address);
    
    $shipping_cost = 0;
    $order_totals = $this->calculate_total(2);
    foreach ($order_totals as $totals) {
      if ($totals['code'] == 'ot_shipping') {
        $shipping_cost = round($totals['value'], 2);
      }
    }
    
    $shipping_amount = new Currency();
    $shipping_amount->setCurrencyCode('EUR')
                    ->setValue($shipping_cost);
    
    $payment_method = new PaymentMethod();
    $payment_method->setPayerSelected('PAYPAL')
                   ->setPayeePreferred('IMMEDIATE_PAYMENT_REQUIRED');
                   
    $locale_array = preg_split("/[-_]/", strtolower($_SESSION['language_code']));
    if (count($locale_array) == 1) {
      $locale_array[1] = $locale_array[0];
      if ($locale_array[1] == 'en') {
        $locale_array[1] = 'GB';
      }
    }

    $application_context = new ApplicationContext();
    $application_context->setBrandName($this->encode_utf8(STORE_NAME))
                        ->setLocale($locale_array[0].'-'.strtoupper($locale_array[1]))
                        ->setShippingPreference('SET_PROVIDED_ADDRESS')
                        ->setUserAction('SUBSCRIBE_NOW')
                        ->setPaymentMethod($payment_method)
                        ->setReturnUrl($this->link_encoding(xtc_href_link(FILENAME_CHECKOUT_PROCESS, xtc_session_name().'='.xtc_session_id(), 'SSL', false)))
                        ->setCancelUrl($this->link_encoding(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code.'&'.xtc_session_name().'='.xtc_session_id(), 'SSL', false)));
    
    $subscriptions = new Subscriptions();
    $subscriptions->setPlanId($_SESSION['cart']->plans[$order->products[0]['id']])
                  ->setQuantity($order->products[0]['qty'])
                  ->setShippingAmount($shipping_amount)
                  ->setSubscriber($subscriber)
                  ->setApplicationContext($application_context);
      
    try {
      $payment = $subscriptions->create($apiContext);
      
      $_SESSION['paypal']['paymentId'] = $payment->getId();      
      xtc_redirect($payment->getApprovalLink());
    } catch (Exception $ex) {      
      $this->LoggingManager->log('DEBUG', 'create_subscription', array('exception' => $ex));
      xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
    }
  }
  

  function cancel_subscription($oID) {    
    $orders_query = xtc_db_query("SELECT p.*
                                    FROM `paypal_subscription` p
                                   WHERE p.orders_id = '".(int)$oID."'");
    if (xtc_db_num_rows($orders_query) > 0) {
      $orders = xtc_db_fetch_array($orders_query);

      // auth
      $apiContext = $this->apiContext();
      
      $subscriptions = new Subscriptions();
    
      try {
        $subscriptions->cancel($orders['subscription_id'], $apiContext);
        return  true;
      } catch (Exception $ex) {       
        $this->LoggingManager->log('DEBUG', 'cancel_subscription', array('exception' => $ex));
        return false;
      }
    }
    
    return false;
  }
  
  
  function get_subscription_details($subscription_id) {
    // auth
    $apiContext = $this->apiContext();
    
    $subscriptions = new Subscriptions();
    
    try {
      $resonse = $subscriptions->get($subscription_id, $apiContext);
      return  $resonse;
    } catch (Exception $ex) { 
      $this->LoggingManager->log('DEBUG', 'get_subscription_details', array('exception' => $ex));
    }
  }


  function create_plans($data) {
    // auth
    $apiContext = $this->apiContext();
    
    $frequency = new Frequency();
    $frequency->setIntervalUnit($data['paypal_plan_interval'])
              ->setIntervalCount(1);
    
    $fixed_price = new Currency();
    $fixed_price->setCurrencyCode(DEFAULT_CURRENCY)
                ->setValue($data['paypal_plan_fixed_price']);

    $setup_fee = new Currency();
    $setup_fee->setCurrencyCode(DEFAULT_CURRENCY)
              ->setValue($data['paypal_plan_setup_fee']);
                   
    $pricing_scheme = new PricingScheme();
    $pricing_scheme->setFixedPrice($fixed_price);
    
    $billing_cycles[0] = new BillingCycles();
    $billing_cycles[0]->setPricingScheme($pricing_scheme)
                      ->setFrequency($frequency)
                      ->setTenureType('REGULAR')
                      ->setSequence(1)
                      ->setTotalCycles($data['paypal_plan_cycle']);
    
    $payment_preferences = new PaymentPreferences();
    $payment_preferences->setAutoBillOutstanding(true)
                        ->setSetupFee($setup_fee)
                        ->setSetupFeeFailureAction('CONTINUE')
                        ->setPaymentFailureThreshold(3);
    
    $taxes = new Taxes();
    $taxes->setPercentage($data['paypal_plan_tax'])
          ->setInclusive($data['paypal_plan_tax_include'] == 1 ? true : false);
          
    $plans = new Plans();
    $plans->setProductId(str_pad($data['products_id'], 6, 0, STR_PAD_LEFT))
          ->setName($this->encode_utf8($data['paypal_plan_name']))
          ->setStatus($data['paypal_plan_status'])
          ->setBillingCycles($billing_cycles)
          ->setPaymentPreferences($payment_preferences)
          ->setTaxes($taxes);
    
    try {
      $resonse = $plans->create($apiContext);
      
      $sql_data_array = array(
        'plan_id' => $resonse->getId(),
        'products_id' => $data['products_id'],
        'plan_status' => (($data['paypal_plan_status'] == 'ACTIVE') ? 1 : 0),
        'plan_name' => $data['paypal_plan_name'],
        'plan_interval' => $data['paypal_plan_interval'],
        'plan_cycle' => $data['paypal_plan_cycle'],
        'plan_price' => $data['paypal_plan_fixed_price'],
        'plan_fee' => $data['paypal_plan_setup_fee'],
        'plan_tax' => $data['paypal_plan_tax'],
        'plan_tax_included' => $data['paypal_plan_tax_include'],
      );
      xtc_db_perform('paypal_plan', $sql_data_array);
      
      return true;
    } catch (Exception $ex) { 
      $this->LoggingManager->log('DEBUG', 'create_plans', array('exception' => $ex));
      return false;
    }
  }


  function patch_plan($data) {
    // auth
    $apiContext = $this->apiContext();
    
    $plans = new Plans();
    $plans->setId($data['paypal_plan_id']);
    
    $patches_array = array();
    $patchRequest = new PatchRequest();

    $fixed_price = new Currency();
    $fixed_price->setCurrencyCode(DEFAULT_CURRENCY)
                ->setValue($data['paypal_plan_fixed_price']);

    $pricing_scheme = new PricingScheme();
    $pricing_scheme->setFixedPrice($fixed_price);

    $billing_cycles = new BillingCycles();
    $billing_cycles->setPricingScheme($pricing_scheme)
                   ->setBillingCycleSequence(1);

    $pricing_schemes = new PricingSchemes();
    $pricing_schemes->addPricingSchemes($billing_cycles);

    $setup_fee = new Currency();
    $setup_fee->setCurrencyCode(DEFAULT_CURRENCY)
              ->setValue($data['paypal_plan_setup_fee']);

    $patch_setup_fee = new Patch();
    $patch_setup_fee->setOp('replace')
                    ->setPath('/payment_preferences/setup_fee')
                    ->setValue($setup_fee);
    $patches_array[] = $patch_setup_fee;

    $patch_taxes = new Patch();
    $patch_taxes->setOp('replace')
                ->setPath('/taxes/percentage')
                ->setValue($data['paypal_plan_tax']);
    $patches_array[] = $patch_taxes;

    $patchRequest->setPatches($patches_array);
              
    try {
      // activate
      if ($data['paypal_plan_status_old'] != 'ACTIVE') {
        $plans->status_update('activate', $apiContext); 
      }
      
      // patch
      $plans->update($patchRequest, $apiContext);  
      
      // set correct status
      if ($data['paypal_plan_status'] != 'ACTIVE') {
        $plans->status_update('deactivate', $apiContext); 
      }

      // update price
      if ($data['paypal_plan_fixed_price'] != $data['paypal_plan_fixed_price_old']) {
        $plans->price_update($pricing_schemes, $apiContext);  
      }
      
      $sql_data_array = array(
        'plan_status' => (($data['paypal_plan_status'] == 'ACTIVE') ? 1 : 0),
        'plan_price' => $data['paypal_plan_fixed_price'],
        'plan_fee' => $data['paypal_plan_setup_fee'],
        'plan_tax' => $data['paypal_plan_tax'],
      );
      xtc_db_perform('paypal_plan', $sql_data_array, 'update', "plan_id = '".xtc_db_input($data['paypal_plan_id'])."'");

      return true;
    } catch (Exception $ex) {
      $this->LoggingManager->log('DEBUG', 'patch_plan', array('exception' => $ex));
      return false;
    }    
  } 
  
  
  function get_plan_details($id) {
    // auth
    $apiContext = $this->apiContext();
    
    $plans = new Plans();
    
    try {
      $resonse = $plans->get($id, $apiContext);
      return $resonse;      
    } catch (Exception $ex) { 
      $this->LoggingManager->log('DEBUG', 'get_plan_details', array('exception' => $ex));
    }
  }
  

  function get_all_plans($products_id) {
    // auth
    $apiContext = $this->apiContext();

    $params = array(
      'product_id' => str_pad($products_id, 6, 0, STR_PAD_LEFT),
      'page_size' => 20,
      'page' => 1
    );
    $plans = new Plans();
    
    try {
      $resonse = $plans::all($params, $apiContext);
      return $resonse;      
    } catch (Exception $ex) { 
      $this->LoggingManager->log('DEBUG', 'get_all_plans', array('exception' => $ex));
    }
  } 

  
  function create_product($data) {
    // auth
    $apiContext = $this->apiContext();
    
    $product = new Product();
    $product->setId(str_pad($data['products_id'], 6, 0, STR_PAD_LEFT))
            ->setName(substr($data['products_name'], 0, 126))
           // ->setDescription(substr($data['products_description'], 0, 255))
            ->setType($data['products_type']);
        
    try {
      $resonse = $product->create($apiContext);
      return true;
    } catch (Exception $ex) { 
      $this->LoggingManager->log('DEBUG', 'create_product', array('exception' => $ex));
      return false;
    }
  } 
  
  
  function get_product($products_id) {
    // auth
    $apiContext = $this->apiContext();
    
    $product = new Product();
    $products_id = str_pad($products_id, 6, 0, STR_PAD_LEFT);
    
    try {
      $resonse = $product->get($products_id, $apiContext);
      return $resonse;
      
    } catch (Exception $ex) { 
      $this->LoggingManager->log('DEBUG', 'get_product', array('exception' => $ex));
    }
  } 


  function patch_product($data) {
    // auth
    $apiContext = $this->apiContext();
    
    $product = new Product();
    $product->setId(str_pad($data['products_id'], 6, 0, STR_PAD_LEFT));
    
    $patches_array = array();
    $patchRequest = new PatchRequest();

    $patch_description = new Patch();
    $patch_description->setOp('replace')
                      ->setPath('/description')
                      ->setValue(substr($data['products_description'], 0, 255));
    $patches_array[] = $patch_description;

    $patchRequest->setPatches($patches_array);
          
    try {
      // update payment
      $product->update($patchRequest, $apiContext);  
      return true;   
    } catch (Exception $ex) {
      $this->LoggingManager->log('DEBUG', 'patch_product', array('exception' => $ex));
      return false;
    }    
  } 


}
