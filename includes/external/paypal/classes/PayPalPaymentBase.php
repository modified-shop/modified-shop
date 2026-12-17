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
require_once(DIR_FS_EXTERNAL.'paypal/classes/PayPalCommon.php');

// include needed functions
require_once (DIR_FS_INC.'xtc_count_shipping_modules.inc.php');

defined('PAYPAL_PAYMENT_INDEX_RETRY') or define('PAYPAL_PAYMENT_INDEX_RETRY', 600);

// paypal_update() needs it even while an update has not replaced the payment classes yet
defined('TABLE_PAYPAL_TRACKING_STATE') OR define('TABLE_PAYPAL_TRACKING_STATE', 'paypal_tracking_state');
defined('TABLE_PAYPAL_WEBHOOK_EVENT') OR define('TABLE_PAYPAL_WEBHOOK_EVENT', 'paypal_webhook_event');


class PayPalPaymentBase extends PayPalCommon {

  var $code;
  var $title;
  var $info;
  var $description;
  var $extended_description;
  var $sort_order;
  var $enabled;
  var $order_status_success;
  var $order_status_rejected;
  var $order_status_pending;
  var $order_status_capture;
  var $order_status_tmp;
  var $tmpOrders;
  var $tmpStatus;
  var $loglevel;
  var $LoggingManager;

  // set while a wallet calculation runs for Google Pay, see wallet_coupon_minimum()
  static $wallet_coupon_check = false;

  // request state of the index retry, shared by every PayPal module class
  static $index_retry_since = null;
  static $index_retry_tried = false;
  
  var $_check;
  var $_check_install;
  var $paypal_version;
  var $admin_access_array;
  var $intent;
  var $transaction_type;
  var $free_shipping;
  var $free_shipping_value_over;
  var $paypal_config;
  var $numberFormat;

  function __construct() {

  }


  function init($class) {
    global $order;

    $this->code = $class;
    $this->paypal_version = '1.118';

    $this->admin_access_array = array(
      'paypal_info',
      'paypal_config',
      'paypal_module',
      'paypal_profile',
      'paypal_webhook',
      'paypal_banner',
    );

    $this->title = ((defined('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_TITLE')) ? constant('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_TITLE') : '');
    if ((defined('DIR_WS_INSTALLER') || defined('RUN_MODE_ADMIN')) && defined('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_ADMIN_TITLE')) {
      $this->title = constant('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_ADMIN_TITLE');
    }
    $this->info = ((defined('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_INFO')) ? constant('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_INFO') : '');
    $this->description = ((defined('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_DESCRIPTION')) ? constant('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_DESCRIPTION').((defined('RUN_MODE_ADMIN') && defined('MODULE_PAYMENT_'.strtoupper($this->code).'_LP')) ? constant('MODULE_PAYMENT_'.strtoupper($this->code).'_LP') : '') : '');
    $this->extended_description = ((defined('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_EXTENDED_DESCRIPTION')) ? constant('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_EXTENDED_DESCRIPTION') : '');
  
    $this->sort_order = ((defined('MODULE_PAYMENT_'.strtoupper($this->code).'_SORT_ORDER')) ? constant('MODULE_PAYMENT_'.strtoupper($this->code).'_SORT_ORDER') : '');
    $this->enabled = ((defined('MODULE_PAYMENT_'.strtoupper($this->code).'_STATUS') && constant('MODULE_PAYMENT_'.strtoupper($this->code).'_STATUS') == 'True') ? true : false);
  
    if ($this->check_install() === true) {
      $this->order_status_success = (int) (($this->get_config('PAYPAL_ORDER_STATUS_SUCCESS_ID') > 0) ? $this->get_config('PAYPAL_ORDER_STATUS_SUCCESS_ID') : DEFAULT_ORDERS_STATUS_ID);
      $this->order_status_rejected = (int) (($this->get_config('PAYPAL_ORDER_STATUS_REJECTED_ID') > 0) ? $this->get_config('PAYPAL_ORDER_STATUS_REJECTED_ID') : DEFAULT_ORDERS_STATUS_ID);
      $this->order_status_pending = (int) (($this->get_config('PAYPAL_ORDER_STATUS_PENDING_ID') > 0) ? $this->get_config('PAYPAL_ORDER_STATUS_PENDING_ID') : DEFAULT_ORDERS_STATUS_ID);
      $this->order_status_capture = (int) (($this->get_config('PAYPAL_ORDER_STATUS_CAPTURED_ID') > 0) ? $this->get_config('PAYPAL_ORDER_STATUS_CAPTURED_ID') : DEFAULT_ORDERS_STATUS_ID);
      $this->order_status_tmp = (int) (($this->get_config('PAYPAL_ORDER_STATUS_TMP_ID') > 0) ? $this->get_config('PAYPAL_ORDER_STATUS_TMP_ID') : DEFAULT_ORDERS_STATUS_ID);

      $this->tmpOrders = true;
      $this->tmpStatus = $this->order_status_tmp;

      $this->numberFormat = "%01.2f";
      $this->loglevel = $this->get_config('PAYPAL_LOG_LEVEL');
  
      $payment_sale = array(
        'paypalacdc',
        'paypalpui',
        'paypalsofort',
        'paypaltrustly',
        'paypalprzelewy',
        'paypalmybank',
        'paypalideal',
        'paypaleps',
        'paypalblik',
        'paypalbancontact',
        'paypalplus',
        'paypalpluslink',
      );
      $this->transaction_type = $this->get_config('PAYPAL_TRANSACTION_TYPE');
      if (in_array($this->code, $payment_sale)) {
        $this->transaction_type = 'sale';
      }

      $this->intent = 'CAPTURE';
      if ($this->transaction_type == 'authorize') {
        $this->intent = 'AUTHORIZE';
      }
    }
  
    if (is_object($order) && !defined('RUN_MODE_ADMIN')) {
      $this->update_status();
    }
    
    if ($this->check_install()) {
      if (version_compare($this->paypal_version, $this->get_config('PAYPAL_VERSION', false), '>')) {
        $this->paypal_update();
      } else {
        // an index migration that waited for a clean table is tried again
        $this->retry_unique_payment_index();
      }
    }
  }


  function update_status() {
    global $order;

    if (!isset($_SESSION['paypal_payment_forbidden'])) {
      $_SESSION['paypal_payment_forbidden'] = array();
    }
    
    if ($this->is_payment_forbidden()) {
      $this->enabled = false;
    }
    
    if ($this->enabled == true
        && defined('MODULE_PAYMENT_'.strtoupper($this->code).'_ZONE')
        && (int) constant('MODULE_PAYMENT_'.strtoupper($this->code).'_ZONE') > 0
        ) 
    {
      $check_flag = false;
      $check_query = xtc_db_query("SELECT zone_id 
                                     FROM ".TABLE_ZONES_TO_GEO_ZONES." 
                                    WHERE geo_zone_id = '".(int) constant('MODULE_PAYMENT_'.strtoupper($this->code).'_ZONE')."' 
                                      AND zone_country_id = '".$order->billing['country']['id']."' 
                                 ORDER BY zone_id");
      while($check = xtc_db_fetch_array($check_query)) {
        if ($check['zone_id'] < 1) {
          $check_flag = true;
          break;
        } elseif ($check['zone_id'] == $order->billing['zone_id']) {
          $check_flag = true;
          break;
        }
      }
      if ($check_flag == false) {
        $this->enabled = false;
      }
    }
  }

  
  // a module that kept an order with an unconfirmed payment takes no further payment in this session
  function is_payment_forbidden() {
    return (isset($_SESSION['paypal_payment_forbidden'])
            && is_array($_SESSION['paypal_payment_forbidden'])
            && in_array($this->code, $_SESSION['paypal_payment_forbidden'])
            );
  }


  function is_enabled() {
    global $product;

    if ($this->code == 'paypalexpress'
        && defined('MODULE_PRODUCTS_ABO_STATUS') 
        && MODULE_PRODUCTS_ABO_STATUS == 'true'
        )
    {
      if ($this->enabled === true
          && $_SESSION['cart']->count_contents()
          )
      {
        $products = $_SESSION['cart']->get_products();
        for ($i = 0, $n = sizeof($products); $i < $n; $i++) {
          if (isset ($products[$i]['attributes']) && is_array($products[$i]['attributes'])) {
            foreach ($products[$i]['attributes'] as $option => $value) {
              if ($option == (int)MODULE_PRODUCTS_ABO_OPTION_ID
                  && $value == (int)MODULE_PRODUCTS_ABO_VALUES_ID
                  )
              {
                $this->enabled = false;
              }
            }
          }
        }
      }

      if ($this->enabled === true
          && is_object($product)
          && $product->isProduct() === true 
          )
      {
        $check_query = xtc_db_query("SELECT *
                                       FROM ".TABLE_PRODUCTS_ATTRIBUTES."
                                      WHERE products_id = '".(int)$product->data['products_id']."'
                                        AND options_id = '".(int)MODULE_PRODUCTS_ABO_OPTION_ID."'
                                        AND options_values_id = '".(int)MODULE_PRODUCTS_ABO_VALUES_ID."'");
        if (xtc_db_num_rows($check_query) > 0) {
          $this->enabled = false;
        }
      }      
    }
    
    // the buttons outside the checkout follow the same block as the checkout
    if ($this->enabled === true
        && !$this->is_payment_forbidden()
        )
    {
      $unallowed_modules_string = $_SESSION['customers_status']['customers_status_payment_unallowed'];
      $unallowed_modules_string = preg_replace("'[\r\n\s]+'", '', $unallowed_modules_string);
      $unallowed_modules = explode(',', strtoupper($unallowed_modules_string));
      
      if (!in_array(strtoupper($this->code), $unallowed_modules)) {
        return true;
      }
    }
    
    return false;
  }
  
  
  function javascript_validation() {
    return false;
  }


  function selection() {    
    return array(
      'id' => $this->code, 
      'module' => $this->title, 
      'description' => $this->info,
    );
  }


  function payment_action() {
    return;
  }


  function use_express_checkout_confirmation() {
    if (in_array($this->code, array('paypalcart', 'paypalexpress'), true)) {
      return (defined('MODULE_PAYMENT_PAYPALEXPRESS_SHORT_CHECKOUT')
              && MODULE_PAYMENT_PAYPALEXPRESS_SHORT_CHECKOUT != 'False');
    }

    return (in_array($this->code, array('paypalapplepay', 'paypalgooglepay'), true)
            && isset($_SESSION['paypal']['wallet_express'])
            && $_SESSION['paypal']['wallet_express'] === true);
  }


  static function clear_wallet_checkout_state() {
    unset($_SESSION['paypal']);
    unset($_SESSION['payment_nonce']);

    if (isset($_SESSION['payment'])
        && in_array($_SESSION['payment'], array('paypalapplepay', 'paypalgooglepay'), true)
        )
    {
      unset($_SESSION['payment']);
    }
  }


  // what the order total modules write while calculating
  static function order_total_keys() {
    return array('cc_id', 'cot_gv', 'credit_covers', 'error_invalid_coupon_minimum_order');
  }


  // the checkout's choices and what the order total modules write while calculating
  static function wallet_context_keys() {
    return array_merge(
      array('sendto', 'billto', 'shipping', 'payment', 'delivery_zone', 'billing_zone'),
      self::order_total_keys()
    );
  }


  static function save_session_keys($session_keys) {
    $saved_session = array();
    foreach ($session_keys as $session_key) {
      if (array_key_exists($session_key, $_SESSION)) {
        $saved_session[$session_key] = $_SESSION[$session_key];
      }
    }

    return $saved_session;
  }


  static function restore_session_keys($session_keys, $saved_session) {
    foreach ($session_keys as $session_key) {
      unset($_SESSION[$session_key]);
      if (array_key_exists($session_key, $saved_session)) {
        $_SESSION[$session_key] = $saved_session[$session_key];
      }
    }
  }


  // Google Pay continues to the confirmation page, which drops a coupon redeemed in the cart once the goods alone miss
  // its minimum order (gift_cart.php, under the same condition), also where the coupon counts the shipping; Apple Pay
  // completes without it. The calculations call it once the order has taken the tax rates of a pickup location
  static function wallet_coupon_minimum() {
    if (self::$wallet_coupon_check === true
        && defined('ACTIVATE_GIFT_SYSTEM')
        && ACTIVATE_GIFT_SYSTEM == 'true'
        && ((defined('MODULE_ORDER_TOTAL_GV_STATUS') && MODULE_ORDER_TOTAL_GV_STATUS == 'true')
            || (defined('MODULE_ORDER_TOTAL_COUPON_STATUS') && MODULE_ORDER_TOTAL_COUPON_STATUS == 'true')
            )
        && isset($_SESSION['cc_post'])
        && isset($_SESSION['cart'])
        && is_object($_SESSION['cart'])
        && !(isset($_SESSION['cc_amount_min_order'])
             && $_SESSION['cc_amount_min_order'] <= $_SESSION['cart']->show_total()
             )
        )
    {
      unset($_SESSION['cc_id']);
    }
  }


  // a shipping quoted in the wallet sheet is only valid for the cart and the coupon it was quoted for
  static function wallet_quote_valid() {
    return (isset($_SESSION['paypal']['shipping_cartID'])
            && array_key_exists('shipping', $_SESSION['paypal'])
            && array_key_exists('shipping_cc_id', $_SESSION['paypal'])
            && isset($_SESSION['cart'])
            && is_object($_SESSION['cart'])
            && $_SESSION['paypal']['shipping_cartID'] == $_SESSION['cart']->cartID
            && $_SESSION['paypal']['shipping_cc_id'] == (isset($_SESSION['cc_id']) ? $_SESSION['cc_id'] : null));
  }


  // the wallet sheet is priced like a session without a checkout, with its own payment method and the shipping and
  // destination quoted in it; end_wallet_context() gives a running checkout its state back.
  // Without $price_class the caller builds the price class itself, the shipping quote once the address is known
  static function begin_wallet_context($payment_method, $price_class = true) {
    global $xtPrice;

    $checkout_session = array(
      'session' => self::save_session_keys(self::wallet_context_keys()),
      'xtPrice' => $xtPrice,
      'coupon_check' => self::$wallet_coupon_check,
    );

    // a context that fails to begin gives the checkout its state back, the callers' finally does not run yet
    $begun = false;
    try {
      // the wallet completes with the customer's default address, not with the addresses of the checkout
      unset($_SESSION['sendto']);
      unset($_SESSION['billto']);
      unset($_SESSION['billing_zone']);

      $_SESSION['payment'] = $payment_method;
      self::$wallet_coupon_check = ($payment_method == 'paypalgooglepay');

      // the order drops products that are no longer available and gives the cart a new ID; dropped up front, the
      // quote check and the choice of the tax address below see the cart the calculation prices. A product list the
      // request already loaded has dropped them then
      if (isset($_SESSION['cart']) && is_object($_SESSION['cart'])) {
        $_SESSION['cart']->get_products();
      }

      $wallet_quote = self::wallet_quote_valid();
      foreach (array('shipping', 'delivery_zone') as $wallet_key) {
        unset($_SESSION[$wallet_key]);
        if ($wallet_quote === true
            && array_key_exists($wallet_key, $_SESSION['paypal'])
            )
        {
          $_SESSION[$wallet_key] = $_SESSION['paypal'][$wallet_key];
        }
      }

      // an own price class: the page's took its tax rates from the checkout's address, and a pickup quoted in the
      // sheet writes the rates of its location into the one the calculation uses
      if ($price_class === true) {
        // the order writes its tax country into the session while it calculates; the page and the next wallet
        // calculation keep the country and region they had
        $checkout_session['country'] = self::save_session_keys(array('country', 'country_zone'));
        $xtPrice = new xtcPrice($_SESSION['currency'], $_SESSION['customers_status']['customers_status_id']);

        // a cart without shipping, downloads or gift vouchers only, is taxed by the default address the success
        // callback sets for it; as the delivery address it makes the price class read the address book, the
        // customer's country in the session stays old after an edit of that address
        if (isset($_SESSION['customer_id'])
            && isset($_SESSION['customer_default_address_id'])
            && isset($xtPrice->content_type)
            && (in_array($xtPrice->content_type, array('virtual', 'virtual_weight'), true)
                || $_SESSION['cart']->count_contents_virtual() == 0
                )
            )
        {
          $_SESSION['billto'] = $_SESSION['customer_default_address_id'];
          $_SESSION['sendto'] = $_SESSION['customer_default_address_id'];
          $xtPrice = new xtcPrice($_SESSION['currency'], $_SESSION['customers_status']['customers_status_id']);

          // outside the checkout pages the order takes its country from the session; the price class reads the
          // address only for a tax class, without one it keeps the customer's country of the session
          $address_query = xtc_db_query("SELECT entry_country_id,
                                                entry_zone_id
                                           FROM ".TABLE_ADDRESS_BOOK."
                                          WHERE address_book_id = '".(int)$_SESSION['customer_default_address_id']."'
                                            AND customers_id = '".(int)$_SESSION['customer_id']."'");
          if (xtc_db_num_rows($address_query) == 1) {
            $address = xtc_db_fetch_array($address_query);
            $_SESSION['country'] = (int)$address['entry_country_id'];
            $_SESSION['country_zone'] = array(
              'country_id' => (int)$address['entry_country_id'],
              'zone_id' => (int)$address['entry_zone_id'],
            );
          }
        }
      }

      $begun = true;
    } finally {
      if ($begun !== true) {
        self::end_wallet_context($checkout_session);
      }
    }

    return $checkout_session;
  }


  static function end_wallet_context($checkout_session) {
    global $xtPrice;

    self::restore_session_keys(self::wallet_context_keys(), $checkout_session['session']);
    if (array_key_exists('country', $checkout_session)) {
      self::restore_session_keys(array('country', 'country_zone'), $checkout_session['country']);
    }
    $xtPrice = $checkout_session['xtPrice'];
    self::$wallet_coupon_check = $checkout_session['coupon_check'];

    // an order total module like ot_coupon calculates the cart with the wallet's price class, and a product the
    // calculation dropped from the cart changes its sums; the cart keeps the sums of the page's price class
    if (isset($_SESSION['cart'])
        && is_object($_SESSION['cart'])
        && is_object($xtPrice)
        )
    {
      $_SESSION['cart']->calculate();
    }
  }


  function pre_confirmation_check() {
    global $order, $smarty, $total_weight, $total_count, $free_shipping;
    
    if ($this->use_express_checkout_confirmation() !== true) {
      return false;
    }

    if (isset($_SESSION['shipping'])) {
      $shipping = $_SESSION['shipping'];
      unset($_SESSION['shipping']);
    }
    
    // the check runs the order totals without the shipping; a coupon the wallet sheet counted with its shipping
    // would be dropped for the confirmation
    $wallet_confirmation = in_array($this->code, array('paypalapplepay', 'paypalgooglepay'), true);
    if ($wallet_confirmation === true) {
      $order_total_session = self::save_session_keys(self::order_total_keys());

      // the check builds its own order total modules, which keep their sums of a calculation without the shipping;
      // the confirmation calculates with the modules of the page
      $order_total_instances = array();
      foreach ($GLOBALS as $global_key => $global_value) {
        if (strpos($global_key, 'ot_') === 0 && is_object($global_value)) {
          $order_total_instances[$global_key] = $global_value;
        }
      }
    }

    $this->free_shipping = $this->calculate_total(3);

    if ($wallet_confirmation === true) {
      self::restore_session_keys(self::order_total_keys(), $order_total_session);
      foreach ($order_total_instances as $global_key => $global_value) {
        $GLOBALS[$global_key] = $global_value;
      }
    }
    
    if (isset($shipping)) {
      $_SESSION['shipping'] = $shipping;
    }
    
    // process the selected shipping method
    if (isset($_POST['action']) && ($_POST['action'] == 'process')) {
      // shipping_action.php reads the value as a string too, a crafted array takes the path of a missing selection
      if (isset($_POST['shipping']) && !is_string($_POST['shipping'])) {
        unset($_POST['shipping']);
      }
      if ((isset($_POST['shipping'])) && (strpos($_POST['shipping'], '_'))) {
        list ($module, $method) = explode('_', $_POST['shipping']);
      }

      $total_weight = $_SESSION['cart']->show_weight();
      $total_count = $_SESSION['cart']->count_contents();

      if ($order->delivery['country']['iso_code_2'] != '') {
        $_SESSION['delivery_zone'] = $order->delivery['country']['iso_code_2'];
      }

      if (isset($order->delivery['delivery_zone']) && $order->delivery['delivery_zone'] != '') {
        $_SESSION['delivery_zone'] = $order->delivery['delivery_zone'];
      }

      if ($order->billing['country']['iso_code_2'] != '') {
        $_SESSION['billing_zone'] = $order->billing['country']['iso_code_2'];
      }

      // load all enabled shipping modules
      require_once (DIR_WS_CLASSES.'shipping.php');
      $shipping_modules = new shipping;

      // a name like "this" must not become a global
      if (isset($module) && ($module == 'free' || in_array($module.'.php', $shipping_modules->modules))) {
        global ${$module};
      }
            
      $redirect_link = xtc_href_link(FILENAME_CHECKOUT_CONFIRMATION, xtc_get_all_get_params(array('conditions_message')), 'SSL');
      require(DIR_WS_INCLUDES.'shipping_action.php');
    }
    
    $this->confirmation();
  }


  function confirmation() {
    global $order, $smarty, $xtPrice, $main, $messageStack, $total_weight, $total_count, $free_shipping;
    
    if ($this->use_express_checkout_confirmation() !== true) {
      return false;
    }

    if ($order->delivery['country']['iso_code_2'] != '') {
      $_SESSION['delivery_zone'] = $order->delivery['country']['iso_code_2'];
    }

    if (isset($order->delivery['delivery_zone']) && $order->delivery['delivery_zone'] != '') {
      $_SESSION['delivery_zone'] = $order->delivery['delivery_zone'];
    }

    if ($order->billing['country']['iso_code_2'] != '') {
      $_SESSION['billing_zone'] = $order->billing['country']['iso_code_2'];
    }

    if (isset($_SESSION['shipping']) 
        && is_array($_SESSION['shipping']) 
        )
    {
      $class = substr($_SESSION['shipping']['id'], 0, strpos($_SESSION['shipping']['id'], '_'));
      if (isset($GLOBALS[$class])
          && is_object($GLOBALS[$class]) 
          && method_exists($GLOBALS[$class], 'address')
          && $order->billing['country']['iso_code_2'] != ''
          ) 
      {
        $_SESSION['delivery_zone'] = $order->billing['country']['iso_code_2'];
      }
    }

    $allowed_zones = explode(',', strtoupper(preg_replace("'[\r\n\s]+'",'',constant('MODULE_PAYMENT_' . strtoupper($this->code) . '_ALLOWED'))));
    $allowed_zones = array_filter($allowed_zones);

    if (isset($_SESSION['billing_zone']) 
        && count($allowed_zones) > 0
        && in_array($_SESSION['billing_zone'], $allowed_zones) != true
        )
    {
      $messageStack->add_session('global', ERROR_NO_PAYMENT_MODULE_SELECTED);
      if (isset($_SESSION['paypal']['wallet_express'])
          && $_SESSION['paypal']['wallet_express'] === true
          )
      {
        self::clear_wallet_checkout_state();
      }
      xtc_redirect(xtc_href_link((($this->code == 'paypalcart') ? FILENAME_CHECKOUT_SHIPPING : FILENAME_CHECKOUT_PAYMENT), '', 'SSL'));
    }
    
    $no_shipping = false;
    if ($order->content_type == 'virtual' || ($order->content_type == 'virtual_weight') || ($_SESSION['cart']->count_contents_virtual() == 0)) {
      $no_shipping = true;
    }

    $total_weight = $_SESSION['cart']->show_weight();
    $total_count = $_SESSION['cart']->count_contents();

    // load all enabled shipping modules
    require_once (DIR_WS_CLASSES . 'shipping.php');
    $shipping_modules = new shipping;

    // add unallowed payment / shipping
    if (defined('MODULE_EXCLUDE_PAYMENT_STATUS') && MODULE_EXCLUDE_PAYMENT_STATUS == 'True') {
      for ($i=1; $i<=MODULE_EXCLUDE_PAYMENT_NUMBER; $i++) {
        $payment_exclude = explode(',', constant('MODULE_EXCLUDE_PAYMENT_PAYMENT_'.$i));
        
        if (in_array($this->code, $payment_exclude)) {
          $shipping_exclude = explode(',', constant('MODULE_EXCLUDE_PAYMENT_SHIPPING_'.$i));
        
          for ($i=0, $n=count($shipping_modules->modules); $i<$n; $i++) {
            if (in_array(substr($shipping_modules->modules[$i], 0, -4), $shipping_exclude)) {
              unset($shipping_modules->modules[$i]);
            }
          }
        
        }
      }
    }
    
    $free_shipping = $this->free_shipping;
    $free_shipping_value_over = $this->free_shipping_value_over;
    
    // get all available shipping quotes
    $quotes = $shipping_modules->quote();
    //$quotes_count = $shipping_modules->count_modules();
    $quotes_count = xtc_count_shipping_modules();
    
    // if no shipping method has been selected, automatically select the cheapest method.
    // if the modules status was changed when none were available, to save on implementing
    // a javascript force-selection method, also automatically select the cheapest shipping
    // method if more than one module is now enabled
    if ($no_shipping == false
        && ((!isset($_SESSION['shipping']) && CHECK_CHEAPEST_SHIPPING_MODUL == 'true') 
            || (isset($_SESSION['shipping']) && ($_SESSION['shipping'] == false) && ($quotes_count == 1))
            )
        )
    {
      if ($free_shipping == true) {
        $_SESSION['shipping'] = array(
          'id' => 'free_free',
          'title' => FREE_SHIPPING_TITLE,
          'cost' => 0
        );
      } else {
        $_SESSION['shipping'] = $shipping_modules->cheapest();
      }
      $order = new order();
    }

    if ($no_shipping === true) $_SESSION['shipping'] = false;

    if (defined('SHOW_SELFPICKUP_FREE') && SHOW_SELFPICKUP_FREE == 'true') {
      if ($free_shipping == true) {
        $free_shipping = false;
        
        $ot_shipping = new ot_shipping();
        $quotes_array = $ot_shipping->quote();
        for ($i = 0, $n = sizeof($quotes); $i < $n; $i ++) {
          if (isset($GLOBALS[$quotes[$i]['id']])
              && is_object($GLOBALS[$quotes[$i]['id']])
              && method_exists($GLOBALS[$quotes[$i]['id']], 'display_free')
              )
          {
            if ($GLOBALS[$quotes[$i]['id']]->display_free() === true) {
              $quotes_array = array_merge($quotes_array, $shipping_modules->quote($quotes[$i]['id'], $quotes[$i]['methods'][0]['id']));
            }
          } elseif (strpos($quotes[$i]['id'], 'selfpickup') !== false) {
            $quotes_array = array_merge($quotes_array, $shipping_modules->quote($quotes[$i]['id'], $quotes[$i]['methods'][0]['id']));
          }
        }
        $quotes = $quotes_array;
      }
    }

    // build shipping block
    require(DIR_WS_INCLUDES.'shipping_block.php');
    
    if ($no_shipping === false) {
      $module_smarty->assign('FORM_SHIPPING_ACTION', xtc_draw_form('checkout_shipping', xtc_href_link(FILENAME_CHECKOUT_CONFIRMATION, xtc_get_all_get_params(), 'SSL')).xtc_draw_hidden_field('action', 'process'));
    
      $shipping_found = false;
      for ($i = 0, $n = sizeof($quotes); $i < $n; $i ++) {
        if (isset($quotes[$i]['methods'])
            && is_array($quotes[$i]['methods'])
            )
        {
          for ($j = 0, $n2 = sizeof($quotes[$i]['methods']); $j < $n2; $j ++) {
            if (isset($_SESSION['shipping']) 
                && is_array($_SESSION['shipping']) 
                && array_key_exists('id', $_SESSION['shipping'])
                && $quotes[$i]['id'].'_'.$quotes[$i]['methods'][$j]['id'] == $_SESSION['shipping']['id']
                )
            {
              $shipping_found = true;
              break;
            }
          }
        }
      }
      if ($shipping_found === false) {
        $module_smarty->assign('shipping_message', ERROR_CHECKOUT_SHIPPING_NO_METHOD);
        $module_smarty->assign('BUTTON_CONTINUE', xtc_image_submit('button_confirm.gif', IMAGE_BUTTON_CONFIRM));
      } elseif ($quotes_count > 1) {
        $module_smarty->assign('BUTTON_CONTINUE', xtc_image_submit('button_confirm.gif', IMAGE_BUTTON_CONFIRM));
      }
      $module_smarty->assign('FORM_END', '</form>');
    
      if ($no_shipping === false) {
        $module_smarty->assign('SHIPPING_BLOCK', $shipping_block);
      }
      
      if ($quotes_count == 0) {
        $_SESSION['shipping'] = '';
      }
      
      $module_smarty->assign('language', $_SESSION['language']);
      $module_smarty->caching = 0;

      $tpl_file = DIR_FS_EXTERNAL.'paypal/templates/shipping_block.html';
      if (is_file(DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/module/paypal/shipping_block.html')) {
        $tpl_file = DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/module/paypal/shipping_block.html';
      }
      $shipping_method = $module_smarty->fetch($tpl_file);
    
      $smarty->assign('SHIPPING_METHOD', $shipping_method);
    }
    $smarty->assign('SHIPPING_ADDRESS_EDIT', xtc_href_link(FILENAME_CHECKOUT_SHIPPING_ADDRESS, xtc_get_all_get_params(), 'SSL'));
    $smarty->assign('BILLING_ADDRESS_EDIT', xtc_href_link(FILENAME_CHECKOUT_PAYMENT_ADDRESS, xtc_get_all_get_params(), 'SSL'));

    $smarty->clear_assign('SHIPPING_EDIT');
    $smarty->clear_assign('PAYMENT_EDIT');
    //$smarty->clear_assign('PRODUCTS_EDIT');
  }


  function process_button() {
    global $smarty, $main, $messageStack;
    
    if ($this->use_express_checkout_confirmation() !== true) {
      return false;
    }

    $module_smarty = new Smarty();
    
    //check if display conditions on checkout page is true
    if (DISPLAY_REVOCATION_ON_CHECKOUT == 'true') {
      //revocation  
      $shop_content_data = $main->getContentData(REVOCATION_ID);
      $module_smarty->assign('REVOCATION', $shop_content_data['content_text']);
      $module_smarty->assign('REVOCATION_TITLE', $shop_content_data['content_heading']);
      $module_smarty->assign('REVOCATION_LINK', $main->getContentLink(REVOCATION_ID, MORE_INFO, 'SSL'));
      //agb
      $shop_content_data = $main->getContentData(3);
      $module_smarty->assign('AGB_TITLE', $shop_content_data['content_heading']);
      $module_smarty->assign('AGB_LINK', $main->getContentLink(3, MORE_INFO,'SSL'));
      $module_smarty->assign('TEXT_AGB_CHECKOUT', sprintf(TEXT_AGB_CHECKOUT, $main->getContentLink(3, MORE_INFO,'SSL'), $main->getContentLink(REVOCATION_ID, MORE_INFO,'SSL'), $main->getContentLink(2, MORE_INFO,'SSL')));
      //privacy
      $shop_content_data = $main->getContentData(2);
      $module_smarty->assign('PRIVACY', $shop_content_data['content_heading']);
      $module_smarty->assign('PRIVACY_TITLE', $shop_content_data['content_heading']);
      $module_smarty->assign('PRIVACY_LINK', $main->getContentLink(2, MORE_INFO,'SSL'));
    }

    //check if display conditions on checkout page is true
    if (DISPLAY_CONDITIONS_ON_CHECKOUT == 'true') {
      $shop_content_data = $main->getContentData(3);
      $module_smarty->assign('AGB', '<div class="agbframe">' . $shop_content_data['content_text'] . '</div>');
      $module_smarty->assign('AGB_LINK', $main->getContentLink(3, MORE_INFO,'SSL'));
      if ((defined('SIGN_CONDITIONS_ON_CHECKOUT') && SIGN_CONDITIONS_ON_CHECKOUT == 'true') || (!defined('SIGN_CONDITIONS_ON_CHECKOUT') && DISPLAY_CONDITIONS_ON_CHECKOUT == 'true')) {
        $module_smarty->assign('AGB_checkbox', '<input type="checkbox" value="conditions" name="conditions" id="conditions"'.(isset($_GET['step']) && $_GET['step'] == 'step2' ? ' checked="checked"' : '').' />');
      }
    }

    if (defined('DISPLAY_REVOCATION_VIRTUAL_ON_CHECKOUT')
        && DISPLAY_REVOCATION_VIRTUAL_ON_CHECKOUT == 'true'
        && ($_SESSION['cart']->content_type == 'virtual'
            || $_SESSION['cart']->content_type == 'mixed')
        )
    {
      $shop_content_data = $main->getContentData(REVOCATION_ID);
      $module_smarty->assign('REVOCATION', '<div class="agbframe">' . $shop_content_data['content_text'] . '</div>');
      $module_smarty->assign('REVOCATION_LINK', $main->getContentLink(REVOCATION_ID, MORE_INFO,'SSL'));
      $module_smarty->assign('REVOCATION_checkbox', '<input type="checkbox" value="revocation" name="revocation" id="revocation"'.(isset($_GET['step']) && $_GET['step'] == 'step2' ? ' checked="checked"' : '').' />');
    }

    if (defined('DISPLAY_PRIVACY_ON_CHECKOUT') && DISPLAY_PRIVACY_ON_CHECKOUT == 'true') {
      $shop_content_data = $main->getContentData(2);
      $module_smarty->assign('PRIVACY', '<div class="agbframe">' . $shop_content_data['content_text'] . '</div>');
      $module_smarty->assign('PRIVACY_LINK', $main->getContentLink(2, MORE_INFO,'SSL'));
      if (!defined('DISPLAY_PRIVACY_CHECK') || DISPLAY_PRIVACY_CHECK == 'true') {
        $module_smarty->assign('PRIVACY_checkbox', '<input type="checkbox" value="privacy" name="privacy" id="privacy"'.(isset($_GET['step']) && $_GET['step'] == 'step2' ? ' checked="checked"' : '').' />');
      }
    }

    $module_smarty->assign('COMMENTS', xtc_draw_textarea_field('comments', 'soft', '60', '5', isset($_SESSION['comments'])?$_SESSION['comments']:'') . xtc_draw_hidden_field('comments_added', 'YES'));
    $module_smarty->assign('ADR_checkbox', '<input type="checkbox" value="address" name="check_address" id="address" />');

    if ($messageStack->size('checkout_confirmation') > 0) {
      $smarty->assign('error_message', $messageStack->output('checkout_confirmation'));
    } elseif (isset($_SESSION['paypal_express_new_customer'])
              && !isset($_SESSION['paypal_express_new_customer_note'])
              )
    {
      $smarty->assign('error_message', TEXT_PAYPAL_CART_ACCOUNT_CREATED);
      $_SESSION['paypal_express_new_customer_note'] = 'true';
    }

    $module_smarty->assign('language', $_SESSION['language']);
    $module_smarty->caching = 0;
    
    $tpl_file = DIR_FS_EXTERNAL.'paypal/templates/comments_block.html';
    if (is_file(DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/module/paypal/comments_block.html')) {
      $tpl_file = DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/module/paypal/comments_block.html';
    }
    $process_button = $module_smarty->fetch($tpl_file);

    return $process_button;
  }


  function before_process() {
    global $messageStack, $order;

    if ($this->use_express_checkout_confirmation() !== true || isset($_SESSION['tmp_oID'])) {
      return false;
    }
        
    if (isset($_SESSION['payment']) 
        && $_SESSION['payment'] == $this->code
        && !isset($_SESSION['paypal']['process'])
        )
    {
      if (isset($_SESSION['paypal']['paymentId'])
          || isset($_SESSION['paypal']['OrderID'])
          )
      {
        $error = false;
        // Apple Pay orders straight from its payment sheet, no confirmation form is posted
        $sheet_order = ($this->code == 'paypalapplepay');
        // only the text of the comment field, an array would break the order insert
        if (isset($_POST['comments_added']) && $_POST['comments_added'] != ''
            && (!isset($_POST['comments']) || is_string($_POST['comments']))
            )
        {
          $_SESSION['comments'] = xtc_db_prepare_input((isset($_POST['comments'])) ? $_POST['comments'] : '');
          // checkout_process has built $order before this hook
          $order->info['comments'] = $_SESSION['comments'];
        }
        if ($sheet_order === false
            && ((defined('SIGN_CONDITIONS_ON_CHECKOUT') && SIGN_CONDITIONS_ON_CHECKOUT == 'true')
                || (!defined('SIGN_CONDITIONS_ON_CHECKOUT') && DISPLAY_CONDITIONS_ON_CHECKOUT == 'true')
                ) && (!isset($_POST['conditions']) || $_POST['conditions'] != 'conditions')
            )
        {
          $error = true;
          $messageStack->add_session('checkout_confirmation', str_replace('\n', '', ERROR_CONDITIONS_NOT_ACCEPTED));
        }
        if ($sheet_order === false
            && (!isset($_POST['check_address']) || $_POST['check_address'] != 'address')
            )
        {
          $error = true;
          $messageStack->add_session('checkout_confirmation', str_replace('\n', '', ERROR_ADDRESS_NOT_ACCEPTED));
        }

        $no_shipping = false;
        if ($order->content_type == 'virtual' || ($order->content_type == 'virtual_weight') || ($_SESSION['cart']->count_contents_virtual() == 0)) {
          $no_shipping = true;
        }
        if (!isset($_SESSION['shipping']) 
            || ($_SESSION['shipping'] !== false && !is_array($_SESSION['shipping']))
            || ($no_shipping === false && $_SESSION['shipping'] === false)
            ) 
        {
          // there is no page to choose the shipping on, the customer starts over in the cart
          if ($sheet_order === true) {
            self::clear_wallet_checkout_state();
            xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'payment_error='.$this->code, 'NONSSL'));
          }
          $error = true;
          $messageStack->add_session('checkout_confirmation', ERROR_CHECKOUT_SHIPPING_NO_METHOD);
        }
        if ($sheet_order === false
            && defined('DISPLAY_REVOCATION_VIRTUAL_ON_CHECKOUT')
            && DISPLAY_REVOCATION_VIRTUAL_ON_CHECKOUT == 'true'
            && ($_SESSION['cart']->content_type == 'virtual'
                || $_SESSION['cart']->content_type == 'mixed'
                )
            && (!isset($_POST['revocation']) || $_POST['revocation'] != 'revocation')
            )
        {
          $error = true;
          $messageStack->add_session('checkout_confirmation', str_replace('\n', '', ERROR_REVOCATION_NOT_ACCEPTED));
        }
        if ($sheet_order === false
            && defined('DISPLAY_PRIVACY_ON_CHECKOUT')
            && DISPLAY_PRIVACY_ON_CHECKOUT == 'true' 
            && (!defined('DISPLAY_PRIVACY_CHECK') || DISPLAY_PRIVACY_CHECK == 'true')
            && (!isset($_POST['privacy']) || $_POST['privacy'] != 'privacy')
            )
        {
          $error = true;
          $messageStack->add_session('checkout_confirmation', str_replace('\n', '', ERROR_PRIVACY_NOTICE_NOT_ACCEPTED));
        }
        
        if ($error === true) {
          xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_CONFIRMATION, xtc_get_all_get_params(array('conditions_message')).'conditions=true', 'SSL', true, false));
        }
      }

      if (in_array($this->code, array('paypalexpress', 'paypalapplepay', 'paypalgooglepay'), true)) {
        $PayPalOrder = $this->GetOrder($_SESSION['paypal']['OrderID']);
        
        if (!is_object($PayPalOrder)
            || !isset($PayPalOrder->status)
            || !in_array($PayPalOrder->status, array('COMPLETED', 'APPROVED'), true)
            )
        {
          unset($_SESSION['paypal']);
          xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
        }
      }
    } elseif (isset($_SESSION['paypal']['process'])) {
      xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_SUCCESS, '', 'SSL'));
    }
    
    $_SESSION['paypal']['process'] = true;
  }


  function before_send_order() {
    return false;
  }


  function after_process() {
    global $insert_id;

    $check_query = xtc_db_query("SELECT orders_status
                                   FROM ".TABLE_ORDERS." 
                                  WHERE orders_id = '".(int)$insert_id."'");
    $check = xtc_db_fetch_array($check_query);
  
    if ($check['orders_status'] != $this->order_status_pending) {
      $this->update_order('', $this->order_status_pending, $insert_id);    
    }
    unset($_SESSION['paypal']);
  }


  function success() {
    global $last_order;
  
    if (!isset($last_order) || $last_order == '') {
      return;
    }
    
    return $this->get_payment_instructions($last_order);
  }


  function set_number_format($currency) {
    $check_query = xtDBquery("SELECT *
                                FROM ".TABLE_CURRENCIES."
                               WHERE UPPER(code) = '".xtc_db_input(strtoupper($currency))."'");
    if (xtc_db_num_rows($check_query, true) > 0) {
      $check = xtc_db_fetch_array($check_query, true);
      $this->numberFormat = sprintf("%%01.%df", (int)$check['decimal_places']);
    }                          
  }
  
  
  function get_payment_instructions($orders_id) {
    // include needed functions
    if (!function_exists('xtc_date_short')) {
      require_once(DIR_FS_INC.'xtc_date_short.inc.php');
    }

    $payment_query = xtc_db_query("SELECT *
                                     FROM ".TABLE_PAYPAL_INSTRUCTIONS."
                                    WHERE orders_id = '".(int)$orders_id."'");
    if (xtc_db_num_rows($payment_query) > 0) {
      $payment = xtc_db_fetch_array($payment_query);
      
      $this->set_number_format($payment['currency']);
      
      $payment['amount'] = sprintf($this->numberFormat, round($payment['amount'], 2));
      $payment['date'] = xtc_date_short($payment['date']);

      $fields = array(
        array(
          'title' => TEXT_PAYPAL_INSTRUCTIONS_AMOUNT,
          'field' => $payment['amount'].' '.$payment['currency'],
        ),
        array(
          'title' => TEXT_PAYPAL_INSTRUCTIONS_REFERENCE,
          'field' => $payment['reference'],
        ),
        array(
          'title' => TEXT_PAYPAL_INSTRUCTIONS_PAYDATE,
          'field' => $payment['date'],
        ),
        array(
          'title' => TEXT_PAYPAL_INSTRUCTIONS_ACCOUNT,
          'field' => $payment['name'],
        ),
        array(
          'title' => TEXT_PAYPAL_INSTRUCTIONS_HOLDER,
          'field' => $payment['holder'],
        ),
        array(
          'title' => TEXT_PAYPAL_INSTRUCTIONS_IBAN,
          'field' => $payment['iban'],
        ),
        array(
          'title' => TEXT_PAYPAL_INSTRUCTIONS_BIC,
          'field' => $payment['bic'],
        ),
      );

      $title = sprintf(TEXT_PAYPAL_INSTRUCTIONS_CHECKOUT, $payment['amount'].' '.$payment['currency'], $payment['date']);
      if ($payment['date'] == '') {
        unset($fields[2]);
        $fields = array_values($fields);
        $title = sprintf(TEXT_PAYPAL_INSTRUCTIONS_CHECKOUT_SHORT, $payment['amount'].' '.$payment['currency']);
      }

      $success = array(
        array (
          'title' => $title,
          'class' => $this->code,
          'fields' => $fields
        ),
      );

      return $success;
    }

    return false;
  }


  function save_payment_instructions($orders_id, $payment = null) {
    // a payment the checkout has read does not depend on its saved reference; one without instructions needs no details
    if (is_object($payment)) {
      $payment = ((is_object($payment->getPaymentInstruction())) ? $this->get_payment_details($payment) : array());
    } else {
      $payment = $this->get_order_details($orders_id);
    }
  
    if (isset($payment['instruction'])) {
      
      $sql_data_array = array(
        'orders_id' => $orders_id,
        'method' => $payment['instruction']['type'],
        'amount' => $payment['instruction']['amount']['total'],
        'currency' => $payment['instruction']['amount']['currency'],
        'reference' => $payment['instruction']['reference'],
        // the shown date follows DATE_FORMAT, which strtotime() reads as month/day in English
        'date' => date('Y-m-d', strtotime((isset($payment['instruction']['due_date']) ? $payment['instruction']['due_date'] : $payment['instruction']['date']))),
        'name' => $payment['instruction']['bank']['name'],
        'holder' => $payment['instruction']['bank']['holder'],
        'iban' => $payment['instruction']['bank']['iban'],
        'bic' => $payment['instruction']['bank']['bic'],
      );
    
      xtc_db_perform(TABLE_PAYPAL_INSTRUCTIONS, $sql_data_array);
    }
  }
  
  
  function admin_order($oID) {
    return false;
  }


  function get_error() {
    $error = false;
    if (isset($_GET['payment_error']) && $_GET['payment_error'] == $this->code) {
      $message = decode_htmlentities(constant('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_ERROR_MESSAGE'));
      if (isset($_SESSION['paypal_payment_error'])) {
        if (defined('TEXT_PAYPAL_'.$_SESSION['paypal_payment_error'].'_ERROR')) {
          $message = decode_htmlentities(constant('TEXT_PAYPAL_'.$_SESSION['paypal_payment_error'].'_ERROR'));
        }
        unset($_SESSION['paypal_payment_error']);
      }
      $error = array(
        'title' => constant('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_ERROR_HEADING'),
        'error' => $message
      );
    }
    
    return $error;
  }


  function output_error() {
    return false;
  }


  function check() {
    if (!isset($this->_check)) {
      if (defined('MODULE_PAYMENT_'.strtoupper($this->code).'_STATUS')) {
        $this->_check = true;
      } else {
        $check_query = xtc_db_query("SELECT configuration_value 
                                       FROM ".TABLE_CONFIGURATION." 
                                      WHERE configuration_key = 'MODULE_PAYMENT_".strtoupper($this->code)."_STATUS'");
        $this->_check = xtc_db_num_rows($check_query);
      }
    }
    return $this->_check;
  }


  function check_install() {
    if (!isset($this->_check_install)) {
      if (defined('MODULE_PAYMENT_PAYPAL_SECRET')) {
        $this->_check_install = true;
      } else {
        $this->_check_install = false;
        $check_query = xtc_db_query("SHOW TABLES LIKE '".TABLE_PAYPAL_CONFIG."'");
        if (xtc_db_num_rows($check_query) > 0) {
          $this->_check_install = true;
        }
      }
    }
    return $this->_check_install;
  }
    
  
  function checkout_button() {
    global $PHP_SELF;
  
    if ($this->enabled === true
        && $_SESSION['cart']->show_total() > 0
        && (!isset($_SESSION['allow_checkout']) || $_SESSION['allow_checkout'] == 'true')
        ) 
    {
      $unallowed_modules = explode(',', $_SESSION['customers_status']['customers_status_payment_unallowed']);
      if (!in_array($this->code, $unallowed_modules)) {
        $image = ((is_file(DIR_FS_CATALOG.DIR_WS_ICONS.'epaypal_'.strtolower($_SESSION['language_code']).'.gif')) ? 'epaypal_'.strtolower($_SESSION['language_code']).'.gif' : 'epaypal_en.gif');
        $image = xtc_image_button(DIR_WS_ICONS.$image, '', 'id="paypalcartbutton"');
        $checkout_button = '<a href="'.xtc_href_link(basename($PHP_SELF), 'action=paypal_cart_checkout').'">'.$image.'</a>';

        return $checkout_button;
      }
    }
  }


  function product_checkout_button() {    
    if ($this->enabled === true) {
      $unallowed_modules = explode(',', $_SESSION['customers_status']['customers_status_payment_unallowed']);
      if (!in_array($this->code, $unallowed_modules)) {
        $image = ((is_file(DIR_FS_CATALOG.DIR_WS_ICONS.'epaypal_'.strtolower($_SESSION['language_code']).'.gif')) ? 'epaypal_'.strtolower($_SESSION['language_code']).'.gif' : 'epaypal_en.gif');
        $checkout_button = xtc_image_submit(DIR_WS_BASE.DIR_WS_ICONS.$image, IMAGE_BUTTON_IN_CART, 'id="paypalcartexpress" name="paypalcartexpress"');

        return $checkout_button;
      }
    }
  }


  function get_paypal_link_token($orders_id, $email) {
    $secret = ((defined('MODULE_PAYMENT_PAYPAL_SECRET')) ? MODULE_PAYMENT_PAYPAL_SECRET : '');
    return hash_hmac('sha256', $orders_id.'|'.$email, $secret);
  }


  function is_valid_paypal_link_token($key, $orders_id, $email) {
    if (!is_string($key)) {
      return false;
    }

    $token = $this->get_paypal_link_token($orders_id, $email);
    if (strlen($key) === 64) {
      return hash_equals($token, $key);
    }

    if (strlen($key) !== 32) {
      return false;
    }

    $migration_timestamp = (int)$this->get_config('PAYPAL_LINK_TOKEN_MIGRATION_TIMESTAMP', false);
    if ($migration_timestamp <= 0
        || time() > ($migration_timestamp + 30 * 24 * 60 * 60)
        )
    {
      return false;
    }

    $order_query = xtc_db_query("SELECT UNIX_TIMESTAMP(o.date_purchased) AS order_timestamp,
                                        (SELECT COUNT(*)
                                           FROM " . TABLE_PAYPAL_PAYMENT . " pp
                                          WHERE pp.orders_id = o.orders_id
                                            AND pp.transaction_id != '') AS completed_payments
                                   FROM " . TABLE_ORDERS . " o
                                  WHERE o.orders_id = '" . (int)$orders_id . "'
                                  LIMIT 1");
    if (xtc_db_num_rows($order_query) !== 1) {
      return false;
    }

    $order = xtc_db_fetch_array($order_query);
    if ((int)$order['order_timestamp'] >= $migration_timestamp
        || (int)$order['completed_payments'] > 0
        )
    {
      return false;
    }

    return hash_equals(md5($email), $key);
  }


  function create_paypal_link($orders_id = '', $cleanlink = false) {
    global $last_order, $PHP_SELF;
  
    if ($orders_id == '') {
      $orders_id = $last_order;
    }
      
    $check_query = xtc_db_query("SELECT *
                                   FROM ".TABLE_PAYPAL_PAYMENT."
                                  WHERE orders_id = '".(int)$orders_id."'");
  
    // the REST V1 class also knows a payment that is only noted in the order history; a failed read keeps the link
    if (xtc_db_num_rows($check_query) < 1
        && (!method_exists($this, 'has_payment_started') || $this->has_payment_started($orders_id, false) === false)
        )
    {
      require_once (DIR_WS_CLASSES . 'order.php');
      $order = new order($orders_id);
      $hash = $this->get_paypal_link_token($orders_id, $order->customer['email_address']);
      if (defined('RUN_MODE_ADMIN')) {
        $link = xtc_catalog_href_link('callback/paypal/'.$this->code.'.php', 'oID='.$orders_id.'&key='.$hash, 'SSL');
      } else {
        $link = xtc_href_link('callback/paypal/'.$this->code.'.php', 'oID='.$orders_id.'&key='.$hash, 'SSL');
      }
    
      if ($cleanlink === true) {
        return $link;
      }
      
      $image = ((is_file(DIR_FS_CATALOG.DIR_WS_ICONS.'epaypal_'.strtolower($_SESSION['language_code']).'.gif')) ? 'epaypal_'.strtolower($_SESSION['language_code']).'.gif' : 'epaypal_en.gif');
      if (basename($PHP_SELF) == FILENAME_CHECKOUT_SUCCESS) {
        $image = xtc_image_button(DIR_WS_ICONS.$image, '', 'id="paypalcartbutton"');
      } else {
        $image = '<img src="'.((ENABLE_SSL == true) ? HTTPS_SERVER : HTTP_SERVER).DIR_WS_CATALOG.DIR_WS_ICONS.$image.'" id="paypalcartbutton" />';
      }
      $checkout_button = '<a href="'.$link.'">'.$image.'</a>';

      return $checkout_button;
    }
  }

  
  function get_js_sdk($commit = 'true', $client_token = false, $user_token = false, $custom = false) {
    return get_paypal_js_sdk($this->get_config('PAYPAL_CLIENT_ID_'.strtoupper($this->get_config('PAYPAL_MODE'))), $_SESSION['currency'], $this->intent, $commit, $client_token, $user_token, $custom);
  }


  function get_client_error_token() {
    $secret = ((defined('MODULE_PAYMENT_PAYPAL_SECRET')) ? MODULE_PAYMENT_PAYPAL_SECRET : '');
    return hash_hmac('sha256', xtc_session_id().'|paypal_client_error', $secret);
  }


  function get_ajax_token($context = 'payment') {
    $secret = ((defined('MODULE_PAYMENT_PAYPAL_SECRET')) ? MODULE_PAYMENT_PAYPAL_SECRET : '');
    return hash_hmac('sha256', xtc_session_id().'|paypal_ajax|'.$context, $secret);
  }


  function is_valid_ajax_token($context = 'payment') {
    return (isset($_SERVER['REQUEST_METHOD'])
            && $_SERVER['REQUEST_METHOD'] == 'POST'
            && isset($_POST['paypal_ajax_token'])
            && is_string($_POST['paypal_ajax_token'])
            && hash_equals($this->get_ajax_token($context), $_POST['paypal_ajax_token']));
  }


  function order_requires_shipping($order = null) {
    $content_type = ((is_object($order) && isset($order->content_type)) ? $order->content_type : '');
    if ($content_type == ''
        && isset($_SESSION['cart'])
        && is_object($_SESSION['cart'])
        )
    {
      $content_type = $_SESSION['cart']->get_content_type();
    }

    if (in_array($content_type, array('virtual', 'virtual_weight'), true)) {
      return false;
    }
    if (isset($_SESSION['cart'])
        && is_object($_SESSION['cart'])
        && $_SESSION['cart']->count_contents_virtual() == 0
        )
    {
      return false;
    }

    return true;
  }


  function get_webhook_config_key($mode = '') {
    if ($mode == '') {
      $mode = $this->get_config('PAYPAL_MODE');
    }
    $client_id = $this->get_config('PAYPAL_CLIENT_ID_'.strtoupper($mode));

    return 'PAYPAL_WEBHOOK_ID_'.strtoupper($mode).'_'.substr(hash('sha256', $client_id), 0, 16);
  }


  function save_webhook_id($webhook_id) {
    $this->save_config(array(array('config_key' => $this->get_webhook_config_key(), 'config_value' => $webhook_id)));
    $this->delete_config('PAYPAL_WEBHOOK_ID');
  }


  function delete_webhook_id($webhook_id = null) {
    if ($webhook_id === null) {
      $this->delete_config($this->get_webhook_config_key());
      $this->delete_config('PAYPAL_WEBHOOK_ID');
      return;
    }

    // another webhook was deleted: the stored id stays
    xtc_db_query("DELETE FROM ".TABLE_PAYPAL_CONFIG."
                        WHERE config_key IN ('".xtc_db_input($this->get_webhook_config_key())."', 'PAYPAL_WEBHOOK_ID')
                          AND BINARY config_value = '".xtc_db_input($webhook_id)."'");
  }
  
  
  function verify_webhook_signature($headers, $body) {
    // a request without the PayPal headers must not lead to any call to PayPal
    $required_headers = array('PAYPAL-AUTH-ALGO', 'PAYPAL-CERT-URL', 'PAYPAL-TRANSMISSION-ID', 'PAYPAL-TRANSMISSION-SIG', 'PAYPAL-TRANSMISSION-TIME');
    foreach ($required_headers as $required_header) {
      if (!isset($headers[$required_header]) || $headers[$required_header] == '') {
        return false;
      }
    }

    // the body is part of the request to PayPal, it must be a JSON object
    if (!is_string($body) || !is_object(json_decode($body))) {
      return false;
    }

    $webhook_id = $this->get_config($this->get_webhook_config_key(), false);
    if ($webhook_id == '') {
      $webhook_id = $this->lookup_webhook_id();
    }
    if ($webhook_id == '') {
      $this->LoggingManager->log('DEBUG', 'WebhookVerification', array('error' => 'no webhook_id configured'));
      return false;
    }

    try {
      $apiContext = $this->apiContext();

      $signatureVerification = new \PayPal\Api\VerifyWebhookSignature();
      $signatureVerification->setAuthAlgo($headers['PAYPAL-AUTH-ALGO'])
                             ->setCertUrl($headers['PAYPAL-CERT-URL'])
                             ->setTransmissionId($headers['PAYPAL-TRANSMISSION-ID'])
                             ->setTransmissionSig($headers['PAYPAL-TRANSMISSION-SIG'])
                             ->setTransmissionTime($headers['PAYPAL-TRANSMISSION-TIME'])
                             ->setWebhookId($webhook_id)
                             ->setRequestBody($body);

      $output = $signatureVerification->post($apiContext);
    } catch (Exception $ex) {
      $this->LoggingManager->log('DEBUG', 'WebhookVerification', array('exception' => $ex));
      return false;
    }

    return ($output->getVerificationStatus() == 'SUCCESS');
  }


  function lookup_webhook_id() {
    // a failed lookup waits a minute, otherwise every webhook call would ask PayPal again;
    // PayPal repeats a delivery later than that, so a repeated delivery always gets a new lookup
    $retry_key = $this->get_webhook_config_key().'_LOOKUP';
    if ($this->webhook_lookup_waits($retry_key)) {
      return '';
    }

    // one lookup at a time per PayPal configuration, a parallel delivery waits for its result;
    // own connection: before MySQL 5.7.5 a second lock frees the session lock, and the lock ends with the connection
    $lock_link = is_object(xtc_db_connect(DB_SERVER, DB_SERVER_USERNAME, DB_SERVER_PASSWORD, DB_DATABASE, 'paypal_webhook_lock_link', false));
    if ($lock_link) {
      // named locks are server wide, the name carries the database
      $lock_query = xtc_db_query("SELECT GET_LOCK('".xtc_db_input('MODppw_'.md5(DB_DATABASE.'|'.$retry_key))."', 5) AS locked", 'paypal_webhook_lock_link');
      $lock = xtc_db_fetch_array($lock_query);
      if (is_array($lock) && $lock['locked'] === '0') {
        // the other lookup still runs, its result is used when it is there
        xtc_db_close('paypal_webhook_lock_link');

        return (string)$this->get_config($this->get_webhook_config_key(), false);
      }
      // without named locks on the server the lookup runs without one, like before
    }

    // the lookup this delivery waited for has saved the id or marked its failure
    $webhook_id = $this->get_config($this->get_webhook_config_key(), false);
    if ($webhook_id == '' && !$this->webhook_lookup_waits($retry_key)) {
      try {
        $apiContext = $this->apiContext();
        $WebhookList = \PayPal\Api\Webhook::getAll($apiContext);
        $webhooks = $WebhookList->getWebhooks();

        if (defined('RUN_MODE_ADMIN')) {
          $webhook_url = xtc_catalog_href_link('callback/paypal/webhook.php', '', 'SSL', false);
        } else {
          $webhook_url = xtc_href_link('callback/paypal/webhook.php', '', 'SSL', false);
        }
        for ($w=0, $z=count($webhooks); $w<$z; $w++) {
          if ($webhooks[$w]->getUrl() == $webhook_url) {
            $webhook_id = $webhooks[$w]->getId();
            $this->save_webhook_id($webhook_id);
            $this->delete_config($retry_key);
            break;
          }
        }
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'WebhookVerification', array('exception' => $ex));
      }

      if ($webhook_id == '') {
        // marked before the lock is given back, so a waiting delivery does not ask PayPal again
        $this->save_config(array(array('config_key' => $retry_key, 'config_value' => time())));
      }
    }

    if ($lock_link) {
      xtc_db_close('paypal_webhook_lock_link');
    }

    return (string)$webhook_id;
  }


  function webhook_lookup_waits($retry_key) {
    $last_attempt = (int)$this->get_config($retry_key, false);

    return ($last_attempt > (time() - 60) && $last_attempt <= time());
  }



  // id of the new history entry or false; the status goes first, writing it twice does no harm;
  // with $together a failed entry sets the previous status again, for a caller that is called again for both;
  // with $expected_status the status is written only while the order still has it, -1 and nothing written otherwise;
  // $unless_decided adds that no webhook event that sets a status is recorded for the order
  function update_order($comment, $orders_status, $orders_id, $notified = 0, $together = false, $expected_status = null, $unless_decided = false) {
    $previous = false;
    if ($expected_status !== null) {
      $previous = array('orders_status' => (int)$expected_status);
    } elseif ($together === true) {
      $status_query = xtc_db_query("SELECT orders_status
                                      FROM ".TABLE_ORDERS."
                                     WHERE orders_id = '".(int)$orders_id."'");
      $previous = (($status_query !== false && xtc_db_num_rows($status_query) > 0) ? xtc_db_fetch_array($status_query) : false);
    }

    $status_saved = false;
    $status_restored = false;
    $history_info = null;
    if ($together === false || is_array($previous)) {
      $guarded = ($expected_status !== null && (int)$expected_status != (int)$orders_status);
      $guard = '';
      if ($guarded === true) {
        $guard = " AND orders_status = '".(int)$expected_status."'";
        if ($unless_decided === true) {
          $guard .= " AND NOT EXISTS (SELECT 1
                                        FROM ".TABLE_PAYPAL_WEBHOOK_EVENT."
                                       WHERE orders_id = '".(int)$orders_id."'
                                         AND orders_status >= 0)";
        }
      }
      xtc_db_query("UPDATE ".TABLE_ORDERS."
                       SET orders_status = '".(int)$orders_status."',
                           last_modified = now()
                     WHERE orders_id = '".(int)$orders_id."'".$guard, 'db_link', $status_info);
      $status_saved = (is_array($status_info) && $status_info['success'] === true);
      if ($status_saved === true && $guarded === true && (int)$status_info['affected_rows'] < 1) {
        // the status changed since it was read or an event decides it, it stays
        return -1;
      }
    }

    if ($status_saved === true) {
      xtc_db_query("INSERT INTO ".TABLE_ORDERS_STATUS_HISTORY."
                                (orders_id, orders_status_id, date_added, customer_notified, comments)
                         VALUES ('".(int)$orders_id."', '".(int)$orders_status."', now(), '".(int)$notified."', '".xtc_db_input((string)$comment)."')", 'db_link', $history_info);
    }

    if (!is_array($history_info)
        || $history_info['success'] !== true
        || (int)$history_info['insert_id'] < 1
        )
    {
      if ($together === true && $status_saved === true && (int)$previous['orders_status'] != (int)$orders_status) {
        // only while no one else changed the status meanwhile
        xtc_db_query("UPDATE ".TABLE_ORDERS."
                         SET orders_status = '".(int)$previous['orders_status']."'
                       WHERE orders_id = '".(int)$orders_id."'
                         AND orders_status = '".(int)$orders_status."'", 'db_link', $restore_info);
        $status_restored = (is_array($restore_info) && $restore_info['success'] === true);
      }

      $this->LoggingManager->log('ERROR', 'Order status not saved', array(
        'orders_id' => (int)$orders_id,
        'orders_status' => (int)$orders_status,
        'status_saved' => $status_saved,
        'status_restored' => $status_restored,
        'comment' => (string)$comment,
      ));

      return false;
    }

    return (int)$history_info['insert_id'];
  }


  // id of a new history entry with the status the order has at this moment, or false; the status itself stays
  function add_order_history($comment, $orders_id, $notified = 0) {
    xtc_db_query("INSERT INTO ".TABLE_ORDERS_STATUS_HISTORY."
                              (orders_id, orders_status_id, date_added, customer_notified, comments)
                       SELECT orders_id, orders_status, now(), '".(int)$notified."', '".xtc_db_input((string)$comment)."'
                         FROM ".TABLE_ORDERS."
                        WHERE orders_id = '".(int)$orders_id."'", 'db_link', $history_info);

    if (!is_array($history_info)
        || $history_info['success'] !== true
        || (int)$history_info['insert_id'] < 1
        )
    {
      $this->LoggingManager->log('ERROR', 'Order history not saved', array(
        'orders_id' => (int)$orders_id,
        'comment' => (string)$comment,
      ));

      return false;
    }

    return (int)$history_info['insert_id'];
  }


  // PayPal accepts only its own carrier codes, every other name goes as OTHER
  function get_tracking_carrier($carrier_name) {
    // default carriers of the shop whose name is no PayPal code
    $carrier_aliases = array(
      'DEUTSCHE POST' => 'DEUTSCHE_DE',
      'POST' => 'DEUTSCHE_DE',
      'KUEHNE-NAGEL' => 'KUEHNE',
    );

    $carrier = strtoupper(trim($carrier_name));
    if (isset($carrier_aliases[$carrier])) {
      return array('carrier' => $carrier_aliases[$carrier]);
    }

    if (in_array($carrier, include(DIR_FS_EXTERNAL.'paypal/functions/PayPalTrackingCarriers.php'), true)) {
      return array('carrier' => $carrier);
    }

    return array(
      'carrier' => 'OTHER',
      'carrier_name_other' => mb_substr($this->encode_utf8(trim($carrier_name)), 0, 64, 'UTF-8'),
    );
  }


  // the shop entry stays after a cancellation, the scheduled task must not send it again
  function set_tracking_cancelled($tracking_id) {
    xtc_db_query("REPLACE INTO ".TABLE_PAYPAL_TRACKING_STATE."
                               (tracking_id, state, attempts, next_attempt, last_error, last_modified)
                        VALUES ('".(int)$tracking_id."', 'cancelled', '0', now(), '', now())");
  }


  function remove_order($orders_id) {
    $check_query = xtc_db_query("SELECT *
                                   FROM ".TABLE_ORDERS." 
                                  WHERE orders_id = '".(int)$orders_id."'");
    if (xtc_db_num_rows($check_query) > 0) {
      $check = xtc_db_fetch_array($check_query);
      if ($_SESSION['customer_id'] == $check['customers_id']) {
        if ($this->get_config('PAYPAL_REMOVE_ORDER_TMP') == '1') {
          require_once(DIR_FS_INC.'xtc_remove_order.inc.php');
          xtc_remove_order((int)$orders_id, ((STOCK_LIMITED == 'true') ? 'on' : false), ((STOCK_CHECKOUT_UPDATE_PRODUCTS_STATUS == 'true') ? true : false), true);
          $this->LoggingManager->log('INFO', 'Remove Order ID: '.$orders_id);
        } else {
          require_once(DIR_FS_INC.'xtc_restock_order.inc.php');
          require_once(DIR_FS_INC.'xtc_revert_order_bookings.inc.php');
          // as the removal above: only stock the checkout took, products switched on only where it switches them off
          if (STOCK_LIMITED == 'true') {
            xtc_restock_order((int)$orders_id, ((STOCK_CHECKOUT_UPDATE_PRODUCTS_STATUS == 'true') ? true : false));
          } else {
            // the checkout counts the sale also without stock management, only the count goes back
            require_once(DIR_FS_INC.'xtc_update_products_ordered_count.inc.php');
            $order_bookings = new order_bookings($orders_id);
            $products_query = xtc_db_query("SELECT orders_products_id,
                                                   products_id,
                                                   products_quantity
                                              FROM ".TABLE_ORDERS_PRODUCTS."
                                             WHERE orders_id = '".(int)$orders_id."'");
            while ($products = xtc_db_fetch_array($products_query)) {
              // the module is off when the checkout did not count, then there is no record either
              if (xtc_update_products_ordered_count($products['products_id'], (0 - (int)$products['products_quantity'])) === true) {
                $order_bookings->mark_reverted(array('products_ordered'), $products['orders_products_id']);
              }
            }
          }
          xtc_revert_order_bookings((int)$orders_id);
          $this->LoggingManager->log('INFO', 'Restock Order ID: '.$orders_id);
        }
      }
    }
  }


  function get_shipping_data($plain = false) {
    global $order, $xtPrice, $free_shipping, $total_weight, $total_count;
    
    if ($_SESSION['cart']->count_contents() > 0
        && $_SESSION['cart']->get_content_type() != 'virtual'
        )
    {
      require_once(DIR_WS_CLASSES.'shipping.php');
      require_once(DIR_WS_CLASSES.'product.php');
      require_once(DIR_WS_CLASSES.'order.php');
      require_once(DIR_FS_INC.'xtc_get_countries.inc.php');
            
      $countries_id = STORE_COUNTRY;
      if (isset($_SESSION['customer_country_id'])) {
        $countries = xtc_get_countriesList($_SESSION['customer_country_id']);
        if ($countries !== false) {
          $countries_id = $countries['countries_id'];
        }
      }
    
      if (isset($_SESSION['country'])) {
        $countries = xtc_get_countriesList($_SESSION['country']);
        $countries_id = (($countries !== false) ? $countries['countries_id'] : $countries_id);
      }
      $_SESSION['country'] = $countries_id;

      if ($plain === false || !isset($order) || !is_object($order)) {
        $order = new order();
      }
   
      $_SESSION['delivery_zone'] = $order->delivery['country']['iso_code_2'];
      if (isset($order->delivery['delivery_zone']) && $order->delivery['delivery_zone'] != '') {
        $_SESSION['delivery_zone'] = $order->delivery['delivery_zone'];
      }
    
      $total_weight = $_SESSION['cart']->show_weight();
      $total_count = $_SESSION['cart']->count_contents();

      // load all enabled shipping modules
      $shipping_modules = new shipping();

      $free_shipping = false;
      if (xtc_not_null(MODULE_ORDER_TOTAL_INSTALLED)) {
        require_once (DIR_WS_CLASSES . 'order_total.php');
        $order_total_modules = new order_total();
        $order_total_modules->process();
      }

      $quotes = $shipping_modules->quote();
      
      if ($plain === true) {
        return $quotes;
      }
      
      $shipping_data = $shipping_modules->cheapest();
      unset($_SESSION['delivery_zone']);
    
      if ($free_shipping === true) {
        $shipping_data = array(
          'cost' => 0,
          'total' => 0,
          'tax' => 0,
        );
      } elseif (is_array($shipping_data)) {
        $shipping_data['tax'] = 0;
        if ($_SESSION['customers_status']['customers_status_show_price_tax'] == 0 
            && $_SESSION['customers_status']['customers_status_add_tax_ot'] == 1
            ) 
        {
          $module = substr($shipping_data['id'], 0, strpos($shipping_data['id'], '_'));
          if (is_object($GLOBALS[$module]) && property_exists($GLOBALS[$module], 'tax_class')) {
            $shipping_tax = xtc_get_tax_rate($GLOBALS[$module]->tax_class, $order->delivery['country']['id'], $order->delivery['zone_id']);
            $shipping_data['tax'] = $xtPrice->xtcAddTax($shipping_data['cost'], $shipping_tax) - $shipping_data['cost'];
          }
        }      
      }
    
      return $shipping_data;
    }
  }


  function set_order_object() {
    global $order, $xtPrice;
    
    if (isset($_SESSION['shipping']) 
        && $_SESSION['shipping'] != false
        )
    {
      require_once (DIR_WS_CLASSES . 'shipping.php');
      $shipping_modules = new shipping($_SESSION['shipping']);
    }

    $order = new order();
    
    $_SESSION['delivery_zone'] = $order->delivery['country']['iso_code_2'];
    if (isset($order->delivery['delivery_zone']) && $order->delivery['delivery_zone'] != '') {
      $_SESSION['delivery_zone'] = $order->delivery['delivery_zone'];
    }

    self::wallet_coupon_minimum();

    if (xtc_not_null(MODULE_ORDER_TOTAL_INSTALLED)) {
      require_once (DIR_WS_CLASSES . 'order_total.php');
      $order_total_modules = new order_total();
      $order_total_modules->pre_confirmation_check();
      $order_total_modules->process();
    }
    
    return $order;
  }
  
  
  function install() {
    xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION." (configuration_key, configuration_value, configuration_group_id, sort_order, last_modified, date_added, use_function, set_function) VALUES ('MODULE_PAYMENT_".strtoupper($this->code)."_STATUS', 'True', '6', '1', NULL, now(), '', 'xtc_cfg_select_option(array(\'True\', \'False\'),' )");
    xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION." (configuration_key, configuration_value, configuration_group_id, sort_order, last_modified, date_added, use_function, set_function) VALUES ('MODULE_PAYMENT_".strtoupper($this->code)."_SORT_ORDER', '0', '6', '2', NULL, now(), '', '')");
    xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION." (configuration_key, configuration_value, configuration_group_id, sort_order, last_modified, date_added, use_function, set_function) VALUES ('MODULE_PAYMENT_".strtoupper($this->code)."_ALLOWED', '', '6', '3', NULL, now(), '', '')");
    xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION." (configuration_key, configuration_value, configuration_group_id, sort_order, last_modified, date_added, use_function, set_function) VALUES ('MODULE_PAYMENT_".strtoupper($this->code)."_ZONE', '0', '6', '4', NULL, now(), 'xtc_get_zone_class_title', 'xtc_cfg_pull_down_zone_classes(')");
    if ($this->code == 'paypalexpress') {
      xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION." (configuration_key, configuration_value, configuration_group_id, sort_order, last_modified, date_added, use_function, set_function) VALUES ('MODULE_PAYMENT_".strtoupper($this->code)."_SHORT_CHECKOUT', 'True', '6', '1', NULL, now(), '', 'xtc_cfg_select_option(array(\'True\', \'False\'),' )");
    }
    
    // scheduled task
    if (defined('TABLE_SCHEDULED_TASKS')) {
      $scheduled_query = xtc_db_query("SELECT *
                                         FROM ".TABLE_SCHEDULED_TASKS."
                                        WHERE tasks = 'paypal_tracking'");
      if (xtc_db_num_rows($scheduled_query) < 1) {
        xtc_db_query("INSERT INTO " . TABLE_SCHEDULED_TASKS . " (time_regularity, time_unit, status, tasks) VALUES ('1', 'h',  '1', 'paypal_tracking')");
      }
    }
    
    if (!defined('MODULE_PAYMENT_PAYPAL_SECRET')) {
      $check_query = xtc_db_query("SELECT * 
                                     FROM ".TABLE_CONFIGURATION." 
                                    WHERE configuration_key = 'MODULE_PAYMENT_PAYPAL_SECRET'");
      if (xtc_db_num_rows($check_query) < 1) {
        xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION." (configuration_key, configuration_value, configuration_group_id, sort_order, last_modified, date_added, use_function, set_function) VALUES ('MODULE_PAYMENT_PAYPAL_SECRET', '".md5(uniqid())."', '6', '3', NULL, now(), '', '')");
      }
    }
    
    xtc_db_query("CREATE TABLE IF NOT EXISTS ".TABLE_PAYPAL_PAYMENT." ( 
                    paypal_id int(11) NOT NULL auto_increment, 
                    orders_id int(11) NOT NULL default '0', 
                    payment_id varchar(64) NOT NULL default '', 
                    payer_id varchar(64) NOT NULL default '', 
                    transaction_id varchar(64) NOT NULL default '', 
                    send_order int(1) NOT NULL default '0', 
                    PRIMARY KEY (paypal_id), 
                    KEY idx_orders_id (orders_id),
                    UNIQUE KEY idx_payment_id (payment_id)
                  );");
  
    xtc_db_query("CREATE TABLE IF NOT EXISTS ".TABLE_PAYPAL_CONFIG." (
                    config_id int(11) NOT NULL auto_increment, 
                    config_key varchar(128) NOT NULL,
                    config_value text NOT NULL,
                    PRIMARY KEY (config_id), 
                    KEY idx_config_key (config_key)
                  );");

    xtc_db_query("CREATE TABLE IF NOT EXISTS ".TABLE_PAYPAL_INSTRUCTIONS." (
                    paypal_instructions_id int(11) NOT NULL auto_increment, 
                    orders_id int(11) NOT NULL DEFAULT '0',
                    method varchar(64) NOT NULL,
                    amount decimal(15,4) DEFAULT NULL,
                    currency varchar(8) DEFAULT NULL,
                    reference varchar(128) DEFAULT NULL,
                    date date DEFAULT NULL,
                    name varchar(128) DEFAULT NULL,
                    holder varchar(128) DEFAULT NULL,
                    iban varchar(34) DEFAULT NULL,
                    bic varchar(11) DEFAULT NULL,
                    PRIMARY KEY (paypal_instructions_id),
                    KEY idx_orders_id (orders_id)
                  );");

    xtc_db_query("CREATE TABLE IF NOT EXISTS ".TABLE_PAYPAL_TRACKING." (
                   tracking_id int(11) NOT NULL AUTO_INCREMENT,
                   orders_id int(11) NOT NULL,
                   transaction_id varchar(64) NOT NULL,
                   tracking_number varchar(64) NOT NULL,
                   carrier varchar(16) NOT NULL,
                   trackers_id varchar(128) NOT NULL,
                   date_added datetime NOT NULL,
                   PRIMARY KEY (tracking_id),
                   KEY idx_orders_id (orders_id)
                 );");

    xtc_db_query("CREATE TABLE IF NOT EXISTS ".TABLE_PAYPAL_TRACKING_STATE." (
                   tracking_id int(11) NOT NULL,
                   state varchar(16) NOT NULL,
                   attempts int(11) NOT NULL DEFAULT '0',
                   next_attempt datetime NOT NULL,
                   last_error varchar(255) NOT NULL DEFAULT '',
                   last_modified datetime NOT NULL,
                   PRIMARY KEY (tracking_id)
                 );");
  
    xtc_db_query("CREATE TABLE IF NOT EXISTS ".TABLE_PAYPAL_VAULT." (
                   paypal_id int(11) NOT NULL AUTO_INCREMENT,
                   customers_id int(11) NOT NULL,
                   paypal_customers_id varchar(64) NOT NULL,
                   vault_id varchar(64) NOT NULL,
                   payment_source varchar(8) NOT NULL,
                   PRIMARY KEY (paypal_id),
                   KEY idx_customers_id (customers_id),
                   KEY idx_paypal_customers_id (paypal_customers_id)
                 );");

    // accounts deleted while the module was not installed kept their rows
    $this->remove_orphan_customers();

    $this->webhook_event_table();

    $admin_query = xtc_db_query("SELECT * 
                                   FROM ".TABLE_ADMIN_ACCESS."
                                  LIMIT 1");
    $admin = xtc_db_fetch_array($admin_query);
    foreach ($this->admin_access_array as $admin_access) {
      if (!isset($admin[$admin_access])) {
        xtc_db_query("ALTER TABLE ".TABLE_ADMIN_ACCESS." ADD `".$admin_access."` INT(1) DEFAULT '0' NOT NULL");
        xtc_db_query("UPDATE ".TABLE_ADMIN_ACCESS." SET ".$admin_access." = '9' WHERE customers_id = 'groups' LIMIT 1");        
        xtc_db_query("UPDATE ".TABLE_ADMIN_ACCESS." SET ".$admin_access." = '1' WHERE customers_id = '1' LIMIT 1");        
        
        if (defined('RUN_MODE_ADMIN') && $_SESSION['customer_id'] > 1) {
          xtc_db_query("UPDATE ".TABLE_ADMIN_ACCESS." SET ".$admin_access." = '1' WHERE customers_id = '".$_SESSION['customer_id']."' LIMIT 1") ;
        }
      }
    }
  
    $status_query = xtc_db_query("SELECT *
                                    FROM ".TABLE_ORDERS_STATUS."
                                   LIMIT 1");
    $status = xtc_db_fetch_array($status_query);
    if (!isset($status['sort_order'])) {
      xtc_db_query("ALTER TABLE ".TABLE_ORDERS_STATUS." ADD `sort_order` int(11) NOT NULL DEFAULT '0'");
    }
  
    // check tabs
    if ($this->code == 'paypalplus') {
      if ($this->get_config('MODULE_PAYMENT_PAYPALPLUS_USE_TABS', false) == '') {
        $sql_data_array = array(
          'config_key' => 'MODULE_PAYMENT_PAYPALPLUS_USE_TABS',
          'config_value' => '1'
        );
        xtc_db_perform(TABLE_PAYPAL_CONFIG, $sql_data_array);
      }
    }

    // check express button
    if ($this->code == 'paypalcart') {
      if ($this->get_config('MODULE_PAYMENT_PAYPALCART_SHOW_PRODUCT', false) == '') {
        $sql_data_array = array(
          array(
            'config_key' => 'MODULE_PAYMENT_PAYPALCART_SHOW_PRODUCT',
            'config_value' => '1'
          ),
        );
        $this->save_config($sql_data_array);
      }
    }

    if ($this->code == 'paypalexpress') {
      if ($this->get_config('MODULE_PAYMENT_PAYPALEXPRESS_SAVE_PAYMENT', false) == '') {
        $sql_data_array = array(
          array(
            'config_key' => 'MODULE_PAYMENT_PAYPALEXPRESS_SAVE_PAYMENT',
            'config_value' => '1',
          ),
          array(
            'config_key' => 'MODULE_PAYMENT_PAYPALEXPRESS_SHOW_CART_BNPL',
            'config_value' => '1',
          ),
          array(
            'config_key' => 'MODULE_PAYMENT_PAYPALEXPRESS_SHOW_PRODUCT',
            'config_value' => '1',
          ),
          array(
            'config_key' => 'MODULE_PAYMENT_PAYPALEXPRESS_SHOW_PRODUCT_BNPL',
            'config_value' => '1',
          ),
          array(
            'config_key' => 'MODULE_PAYMENT_PAYPALEXPRESS_SHOW_BOX_CART',
            'config_value' => '1',
          ),
          array(
            'config_key' => 'MODULE_PAYMENT_PAYPALEXPRESS_SHOW_BOX_CART_BNPL',
            'config_value' => '1',
          ),
        );
        $this->save_config($sql_data_array);
      }
    }

    if ($this->code == 'paypalapplepay') {
      if ($this->get_config('MODULE_PAYMENT_PAYPALAPPLEPAY_SHOW_CART', false) == '') {
        $sql_data_array = array(
          array(
            'config_key' => 'MODULE_PAYMENT_PAYPALAPPLEPAY_SHOW_CART',
            'config_value' => '1',
          ),
        );
        $this->save_config($sql_data_array);
      }
      if ($this->get_config('MODULE_PAYMENT_PAYPALAPPLEPAY_SHOW_BOX_CART', false) == '') {
        $sql_data_array = array(
          array(
            'config_key' => 'MODULE_PAYMENT_PAYPALAPPLEPAY_SHOW_BOX_CART',
            'config_value' => '1',
          ),
        );
        $this->save_config($sql_data_array);
      }
    }

    if ($this->code == 'paypalgooglepay') {
      if ($this->get_config('MODULE_PAYMENT_PAYPALGOOGLEPAY_SHOW_CART', false) == '') {
        $sql_data_array = array(
          array(
            'config_key' => 'MODULE_PAYMENT_PAYPALGOOGLEPAY_SHOW_CART',
            'config_value' => '1',
          ),
        );
        $this->save_config($sql_data_array);
      }
      if ($this->get_config('MODULE_PAYMENT_PAYPALGOOGLEPAY_SHOW_BOX_CART', false) == '') {
        $sql_data_array = array(
          array(
            'config_key' => 'MODULE_PAYMENT_PAYPALGOOGLEPAY_SHOW_BOX_CART',
            'config_value' => '1',
          ),
        );
        $this->save_config($sql_data_array);
      }
    }

    // check 3D secure
    if ($this->code == 'paypalacdc') {
      if ($this->get_config('MODULE_PAYMENT_PAYPALACDC_EXTEND_CARDS', false) == '') {
        $sql_data_array = array(
          array(
            'config_key' => 'MODULE_PAYMENT_PAYPALACDC_EXTEND_CARDS',
            'config_value' => '0'
          ),
          array(
            'config_key' => 'MODULE_PAYMENT_PAYPALACDC_SAVE_PAYMENT',
            'config_value' => '1',
          ),
        );
        $this->save_config($sql_data_array);
      }
    }

    // set buttons
    if ($this->code == 'paypal') {
      if ($this->get_config('PAYPAL_BUTTON_LAYOUT', false) == '') {
        $sql_data_array = array(
          array(
            'config_key' => 'PAYPAL_BUTTON_LAYOUT',
            'config_value' => 'horizontal',
          ),
          array(
            'config_key' => 'PAYPAL_BUTTON_SHAPE',
            'config_value' => 'rect',
          ),
          array(
            'config_key' => 'PAYPAL_BUTTON_PRIMARY_COLOR',
            'config_value' => 'gold',
          ),
          array(
            'config_key' => 'PAYPAL_BUTTON_SECONDARY_COLOR',
            'config_value' => 'blue',
          ),
          array(
            'config_key' => 'PAYPAL_BUTTON_HEIGHT',
            'config_value' => '35',
          ),
          array(
            'config_key' => 'MODULE_PAYMENT_PAYPAL_SAVE_PAYMENT',
            'config_value' => '1',
          ),
          array(
            'config_key' => 'MODULE_PAYMENT_PAYPAL_SHOW_CHECKOUT_BNPL',
            'config_value' => '1',
          ),
        );
        $this->save_config($sql_data_array);
      }
    }
  }


  function remove() {
    $check_query = xtc_db_query("SELECT configuration_key 
                                   FROM ".TABLE_CONFIGURATION." 
                                  WHERE configuration_key LIKE 'MODULE_PAYMENT_PAYPAL%_STATUS'");
    if (xtc_db_num_rows($check_query) == 1) {
      //xtc_db_query("DROP TABLE IF EXISTS ".TABLE_PAYPAL_PAYMENT);
      //xtc_db_query("DROP TABLE IF EXISTS ".TABLE_PAYPAL_CONFIG);
      //xtc_db_query("DROP TABLE IF EXISTS ".TABLE_PAYPAL_INSTRUCTIONS);
      //xtc_db_query("DROP TABLE IF EXISTS ".TABLE_PAYPAL_TRACKING);

      $admin_query = xtc_db_query("SELECT * 
                                     FROM ".TABLE_ADMIN_ACCESS."
                                    LIMIT 1");
      $admin = xtc_db_fetch_array($admin_query);
      foreach ($this->admin_access_array as $admin_access) {
        if ($admin_access != 'paypal_info' 
            && $admin_access != 'paypal_module' 
            && isset($admin[$admin_access])
            )
        {
          xtc_db_query("ALTER TABLE ".TABLE_ADMIN_ACCESS." DROP COLUMN `".$admin_access."`");
        }
      }
      
      xtc_db_query("DELETE FROM ".TABLE_CONFIGURATION." WHERE configuration_key LIKE 'MODULE_PAYMENT_PAYPAL_SECRET'");

      // scheduled task
      if (defined('TABLE_SCHEDULED_TASKS')) {
        xtc_db_query("DELETE FROM " . TABLE_SCHEDULED_TASKS . " WHERE tasks = 'paypal_tracking'");
      }
    }

    xtc_db_query("DELETE FROM ".TABLE_CONFIGURATION." WHERE configuration_key LIKE 'MODULE_PAYMENT_".strtoupper($this->code)."\_%' AND configuration_key != 'MODULE_PAYMENT_PAYPAL_SECRET'");
  }


  function status_install($stati = '') {

    // install order status
    if (!is_array($stati) 
        || (is_array($stati) && count($stati) < 1)
        )
    {
      $stati = array(
        'PAYPAL_INST_ORDER_STATUS_TMP_NAME' => 'PAYPAL_ORDER_STATUS_TMP_ID',
        'PAYPAL_INST_ORDER_STATUS_SUCCESS_NAME' => 'PAYPAL_ORDER_STATUS_SUCCESS_ID',
        'PAYPAL_INST_ORDER_STATUS_PENDING_NAME' => 'PAYPAL_ORDER_STATUS_PENDING_ID',
        'PAYPAL_INST_ORDER_STATUS_CAPTURED_NAME' => 'PAYPAL_ORDER_STATUS_CAPTURED_ID',
        'PAYPAL_INST_ORDER_STATUS_REFUNDED_NAME' => 'PAYPAL_ORDER_STATUS_REFUNDED_ID',
        'PAYPAL_INST_ORDER_STATUS_REJECTED_NAME' => 'PAYPAL_ORDER_STATUS_REJECTED_ID',
      );
    }
    
    foreach($stati as $statusname => $statusid) {
      $languages_query = xtc_db_query("SELECT * 
                                         FROM " . TABLE_LANGUAGES . " 
                                     ORDER BY sort_order");
      while($languages = xtc_db_fetch_array($languages_query)) {
        if (file_exists(DIR_FS_LANGUAGES.$languages['directory'].'/admin/paypal_config.php')) {
          include(DIR_FS_LANGUAGES.$languages['directory'].'/admin/paypal_config.php');
        }
        if (isset(${$statusname}) && ${$statusname} != '') {
          $check_query = xtc_db_query("SELECT orders_status_id 
                                         FROM " . TABLE_ORDERS_STATUS . " 
                                        WHERE orders_status_name = '" .xtc_db_input(${$statusname}). "' 
                                          AND language_id = '".(int)$languages['languages_id']."' 
                                        LIMIT 1");
          $status = xtc_db_fetch_array($check_query);
          if (xtc_db_num_rows($check_query) < 1 || (isset(${$statusid}) && $status['orders_status_id'] != ${$statusid}) ) {
            if (!isset(${$statusid})) {
              $status_query = xtc_db_query("SELECT max(orders_status_id) as status_id FROM " . TABLE_ORDERS_STATUS);
              $status = xtc_db_fetch_array($status_query);
              ${$statusid} = $status['status_id'] + 1;
            }
            $check_query = xtc_db_query("SELECT orders_status_id 
                                           FROM " . TABLE_ORDERS_STATUS . " 
                                          WHERE orders_status_id = '".(int)${$statusid} ."' 
                                            AND language_id='".(int)$languages['languages_id']."'");
            if (xtc_db_num_rows($check_query) < 1) {
              $sql_data_array = array(
                'orders_status_id' => (int)${$statusid},
                'language_id' => (int)$languages['languages_id'],
                'orders_status_name' => ${$statusname},
              );
              xtc_db_perform(TABLE_ORDERS_STATUS, $sql_data_array);
              $sql_data_array = array(
                array(
                  'config_key' => $statusid,
                  'config_value' => (int)${$statusid},
                )
              );
              $this->save_config($sql_data_array);
            }
          } else {
            ${$statusid} = $status['orders_status_id'];
          }
        }
      }
    }

    // set success to wait
    $sql_data_array = array(
      array(
        'config_key' => 'PAYPAL_ORDER_STATUS_SUCCESS_ID',
        'config_value' => $this->get_config('PAYPAL_ORDER_STATUS_PENDING_ID', false),
      )
    );
    $this->save_config($sql_data_array);
  }
  
  
  // every PayPal module of a request would repeat the scan of the payment
  // table, so the retry runs once per request and, outside the admin where
  // the merchant has just cleaned up, only after PAYPAL_PAYMENT_INDEX_RETRY
  // seconds have passed since the last attempt
  function retry_unique_payment_index() {
    // the time of the last attempt is read once per request straight from
    // the table, because the sql cache would hand out a stale value long
    // after an attempt has moved it and so defeat the interval; the state
    // lives in the base class, a static inside this method would be one per
    // module class before PHP 8.1 and let every class scan once more
    if (self::$index_retry_since === null) {
      self::$index_retry_since = (int)$this->get_config('PAYPAL_PAYMENT_INDEX_PENDING', false);
    }

    if (self::$index_retry_since < 1 || self::$index_retry_tried === true) {
      return;
    }
    self::$index_retry_tried = true;

    if (!defined('RUN_MODE_ADMIN') && time() - self::$index_retry_since < PAYPAL_PAYMENT_INDEX_RETRY) {
      return;
    }

    $this->ensure_unique_payment_index();
  }


  // the unique index needs a table without duplicate payment ids, so it may
  // have to wait for the merchant to clean up and is tried again until it is
  // in place, while the old index stays until the new one really exists; the
  // pending marker holds the time of the last attempt
  function ensure_unique_payment_index() {
    $pending = ((int)$this->get_config('PAYPAL_PAYMENT_INDEX_PENDING', false) > 0);

    $index_exists = false;
    $index_unique = false;
    $index_query = xtc_db_query("SHOW INDEX FROM ".TABLE_PAYPAL_PAYMENT);
    while ($index = xtc_db_fetch_array($index_query)) {
      if ($index['Key_name'] != 'idx_payment_id') {
        continue;
      }

      $index_exists = true;
      if ($index['Non_unique'] == '0') {
        $index_unique = true;
      }
    }

    if ($index_unique === false) {
      $duplicate_query = xtc_db_query("SELECT payment_id
                                         FROM ".TABLE_PAYPAL_PAYMENT."
                                     GROUP BY payment_id
                                       HAVING COUNT(*) > 1");
      if (xtc_db_num_rows($duplicate_query) > 0) {
        if ($pending === false) {
          $this->LoggingManager->log('WARNING', 'Duplicate payment ids block the unique index', array(
            'table' => TABLE_PAYPAL_PAYMENT,
            'duplicates' => xtc_db_num_rows($duplicate_query),
          ));
        }
      } else {
        // one statement, so a unique key that fails leaves the old index alone
        $alter_query = xtc_db_query("ALTER TABLE ".TABLE_PAYPAL_PAYMENT." ".(($index_exists === true) ? "DROP INDEX idx_payment_id, " : "")."ADD UNIQUE KEY idx_payment_id (payment_id)");
        if ($alter_query !== false) {
          $index_unique = true;
        } else {
          $this->LoggingManager->log('WARNING', 'Unique index on payment_id could not be created', array(
            'table' => TABLE_PAYPAL_PAYMENT,
          ));
        }
      }
    }

    if ($index_unique === true) {
      if ($pending === true) {
        $this->delete_config('PAYPAL_PAYMENT_INDEX_PENDING');
        $this->LoggingManager->log('INFO', 'Unique index on payment_id created', array(
          'table' => TABLE_PAYPAL_PAYMENT,
        ));
      }
    } else {
      $this->save_config(array(
        array(
          'config_key' => 'PAYPAL_PAYMENT_INDEX_PENDING',
          'config_value' => time(),
        ),
      ));
    }

    return $index_unique;
  }


  // the event records of callback/paypal/webhook.php; true once table, columns and index are in place,
  // until then the webhook calls it again, so a step that failed during the update is repeated there
  function webhook_event_table() {
    xtc_db_query("CREATE TABLE IF NOT EXISTS ".TABLE_PAYPAL_WEBHOOK_EVENT." (
                   event_id varchar(128) NOT NULL,
                   orders_id int(11) NOT NULL,
                   orders_status_history_id int(11) NOT NULL,
                   date_added datetime NOT NULL,
                   create_time bigint(20) DEFAULT NULL,
                   last_entry int(11) NOT NULL DEFAULT '0',
                   write_after int(11) NOT NULL DEFAULT '-1',
                   orders_status int(11) NOT NULL DEFAULT '-1',
                   notified tinyint(1) NOT NULL DEFAULT '0',
                   summary text,
                   PRIMARY KEY (event_id),
                   KEY idx_date_added (date_added),
                   KEY idx_orders_id (orders_id)
                 );");

    // the webhook created this table before with four columns, its records keep create_time empty
    $complete = true;
    $table_array = array(
      array('column' => 'create_time', 'default' => "bigint(20) DEFAULT NULL"),
      array('column' => 'last_entry', 'default' => "int(11) NOT NULL DEFAULT '0'"),
      array('column' => 'write_after', 'default' => "int(11) NOT NULL DEFAULT '-1'"),
      array('column' => 'orders_status', 'default' => "int(11) NOT NULL DEFAULT '-1'"),
      array('column' => 'notified', 'default' => "tinyint(1) NOT NULL DEFAULT '0'"),
      array('column' => 'summary', 'default' => "text"),
    );
    foreach ($table_array as $table) {
      $check_query = xtc_db_query("SHOW COLUMNS FROM ".TABLE_PAYPAL_WEBHOOK_EVENT." LIKE '".xtc_db_input($table['column'])."'");
      if ($check_query === false) {
        return false;
      }
      if (xtc_db_num_rows($check_query) < 1) {
        xtc_db_query("ALTER TABLE ".TABLE_PAYPAL_WEBHOOK_EVENT." ADD ".$table['column']." ".$table['default']."", 'db_link', $alter_info);
        $complete = ($complete && is_array($alter_info) && $alter_info['success'] === true);
      }
    }
    $check_query = xtc_db_query("SHOW INDEX FROM ".TABLE_PAYPAL_WEBHOOK_EVENT." WHERE Key_name = 'idx_orders_id'");
    if ($check_query === false) {
      return false;
    }
    if (xtc_db_num_rows($check_query) < 1) {
      xtc_db_query("ALTER TABLE ".TABLE_PAYPAL_WEBHOOK_EVENT." ADD KEY idx_orders_id (orders_id)", 'db_link', $alter_info);
      $complete = ($complete && is_array($alter_info) && $alter_info['success'] === true);
    }

    if ($complete === true) {
      $this->save_config(array(
        array(
          'config_key' => 'PAYPAL_WEBHOOK_EVENT_TABLE',
          'config_value' => '1',
        ),
      ));
    }

    return $complete;
  }


  function remove_customer($customers_id) {
    // a later account with the same id must not get the stored payment methods
    return (xtc_db_query("DELETE FROM ".TABLE_PAYPAL_VAULT." WHERE customers_id = '".(int)$customers_id."'") !== false);
  }


  function remove_orphan_customers() {
    // deleted and guest accounts keep no stored payment methods
    return (xtc_db_query("DELETE v
                            FROM ".TABLE_PAYPAL_VAULT." v
                       LEFT JOIN ".TABLE_CUSTOMERS." c
                                 ON c.customers_id = v.customers_id
                           WHERE c.customers_id IS NULL
                              OR c.account_type = '1'") !== false);
  }


  function paypal_update() {
    $installed_paypal_version = $this->get_config('PAYPAL_VERSION', false);
    if ($installed_paypal_version != ''
        && version_compare($installed_paypal_version, '1.111', '<')
        && $this->get_config('PAYPAL_LINK_TOKEN_MIGRATION_TIMESTAMP', false) == ''
        )
    {
      $migration_query = xtc_db_query("SELECT UNIX_TIMESTAMP() AS migration_timestamp");
      $migration = xtc_db_fetch_array($migration_query);
      $this->save_config(array(
        array(
          'config_key' => 'PAYPAL_LINK_TOKEN_MIGRATION_TIMESTAMP',
          'config_value' => (int)$migration['migration_timestamp'],
        ),
      ));
    }

    $table_array = array(
      array('column' => 'transaction_id', 'default' => "varchar(64) NOT NULL DEFAULT ''"),
      array('column' => 'send_order', 'default' => "int(1) NOT NULL default '0'"),
    );
    foreach ($table_array as $table) {
      $check_query = xtc_db_query("SHOW COLUMNS FROM ".TABLE_PAYPAL_PAYMENT." LIKE '".xtc_db_input($table['column'])."'");
      if (xtc_db_num_rows($check_query) < 1) {
        xtc_db_query("ALTER TABLE ".TABLE_PAYPAL_PAYMENT." ADD ".$table['column']." ".$table['default']."");
      }
    }

    // one PayPal order may only ever result in one shop order
    $this->ensure_unique_payment_index();
    
    xtc_db_query("CREATE TABLE IF NOT EXISTS ".TABLE_PAYPAL_INSTRUCTIONS." (
                    paypal_instructions_id int(11) NOT NULL auto_increment, 
                    orders_id int(11) NOT NULL DEFAULT '0',
                    method varchar(64) NOT NULL,
                    amount decimal(15,4) DEFAULT NULL,
                    currency varchar(8) DEFAULT NULL,
                    reference varchar(128) DEFAULT NULL,
                    date date DEFAULT NULL,
                    name varchar(128) DEFAULT NULL,
                    holder varchar(128) DEFAULT NULL,
                    iban varchar(34) DEFAULT NULL,
                    bic varchar(11) DEFAULT NULL,
                    PRIMARY KEY (paypal_instructions_id),
                    KEY idx_orders_id (orders_id)
                  );");
    
    xtc_db_query("CREATE TABLE IF NOT EXISTS ".TABLE_PAYPAL_TRACKING." (
                   tracking_id int(11) NOT NULL AUTO_INCREMENT,
                   orders_id int(11) NOT NULL,
                   transaction_id varchar(64) NOT NULL,
                   tracking_number varchar(64) NOT NULL,
                   carrier varchar(16) NOT NULL,
                   trackers_id varchar(128) NOT NULL,
                   date_added datetime NOT NULL,
                   PRIMARY KEY (tracking_id),
                   KEY idx_orders_id (orders_id)
                 );");

    xtc_db_query("CREATE TABLE IF NOT EXISTS ".TABLE_PAYPAL_TRACKING_STATE." (
                   tracking_id int(11) NOT NULL,
                   state varchar(16) NOT NULL,
                   attempts int(11) NOT NULL DEFAULT '0',
                   next_attempt datetime NOT NULL,
                   last_error varchar(255) NOT NULL DEFAULT '',
                   last_modified datetime NOT NULL,
                   PRIMARY KEY (tracking_id)
                 );");

    xtc_db_query("CREATE TABLE IF NOT EXISTS ".TABLE_PAYPAL_VAULT." (
                   paypal_id int(11) NOT NULL AUTO_INCREMENT,
                   customers_id int(11) NOT NULL,
                   paypal_customers_id varchar(64) NOT NULL,
                   vault_id varchar(64) NOT NULL,
                   payment_source varchar(8) NOT NULL,
                   PRIMARY KEY (paypal_id),
                   KEY idx_customers_id (customers_id),
                   KEY idx_paypal_customers_id (paypal_customers_id)
                 );");

    // before 1.119 no deletion of an account removed its vault rows
    // a failed cleanup stops here: the steps above can repeat, the version stays and the next call runs it again
    if (version_compare($installed_paypal_version, '1.119', '<')
        && $this->remove_orphan_customers() !== true
        )
    {
      return;
    }

    $table_array = array(
      array('column' => 'method', 'default' => "varchar(64) NOT NULL AFTER orders_id"),
    );
    foreach ($table_array as $table) {
      $check_query = xtc_db_query("SHOW COLUMNS FROM ".TABLE_PAYPAL_INSTRUCTIONS." LIKE '".xtc_db_input($table['column'])."'");
      if (xtc_db_num_rows($check_query) < 1) {
        xtc_db_query("ALTER TABLE ".TABLE_PAYPAL_INSTRUCTIONS." ADD ".$table['column']." ".$table['default']."");
      }
    }

    $table_array = array(
      array('column' => 'trackers_id', 'default' => "varchar(128) NOT NULL AFTER carrier"),
    );
    foreach ($table_array as $table) {
      $check_query = xtc_db_query("SHOW COLUMNS FROM ".TABLE_PAYPAL_TRACKING." LIKE '".xtc_db_input($table['column'])."'");
      if (xtc_db_num_rows($check_query) < 1) {
        xtc_db_query("ALTER TABLE ".TABLE_PAYPAL_TRACKING." ADD ".$table['column']." ".$table['default']."");
      }
    }

    $this->webhook_event_table();

    // add new column
    $admin_query = xtc_db_query("SELECT * 
                                   FROM ".TABLE_ADMIN_ACCESS."
                                  LIMIT 1");
    $admin = xtc_db_fetch_array($admin_query);
    foreach ($this->admin_access_array as $admin_access) {
      if (!isset($admin[$admin_access])) {
        xtc_db_query("ALTER TABLE ".TABLE_ADMIN_ACCESS." ADD `".$admin_access."` INT(1) DEFAULT '0' NOT NULL");
        xtc_db_query("UPDATE ".TABLE_ADMIN_ACCESS." SET ".$admin_access." = '9' WHERE customers_id = 'groups' LIMIT 1");        
        xtc_db_query("UPDATE ".TABLE_ADMIN_ACCESS." SET ".$admin_access." = '1' WHERE customers_id = '1' LIMIT 1");        
        if (defined('RUN_MODE_ADMIN') && $_SESSION['customer_id'] > 1) {
          xtc_db_query("UPDATE ".TABLE_ADMIN_ACCESS." SET ".$admin_access." = '1' WHERE customers_id = '".$_SESSION['customer_id']."' LIMIT 1") ;
        }
      }
    }

    // drop old column
    $check_query = xtc_db_query("SHOW COLUMNS FROM ".TABLE_ADMIN_ACCESS." LIKE 'paypal_payment'");
    if (xtc_db_num_rows($check_query) == 1) {
      xtc_db_query("ALTER TABLE ".TABLE_ADMIN_ACCESS." DROP `paypal_payment`");
    }
    
    $sql_data_array = array(
      array(
        'config_key' => 'PAYPAL_VERSION',
        'config_value' => $this->paypal_version,
      )
    );
    $this->save_config($sql_data_array);
    
    if ($this->get_config('PAYPAL_INSTALLMENT_BANNER_PRODUCT_DISPLAY', false) == '') {
      $sql_data_array = array(
        array(
          'config_key' => 'PAYPAL_INSTALLMENT_BANNER_PRODUCT_DISPLAY',
          'config_value' => '1',
        ),
        array(
          'config_key' => 'PAYPAL_INSTALLMENT_BANNER_PRODUCT_LOGOTYPE',
          'config_value' => 'primary',
        ),
        array(
          'config_key' => 'PAYPAL_INSTALLMENT_BANNER_PRODUCT_LOGOPOSITION',
          'config_value' => 'left',
        ),
        array(
          'config_key' => 'PAYPAL_INSTALLMENT_BANNER_PRODUCT_TEXTCOLOR',
          'config_value' => 'black',
        ),
        array(
          'config_key' => 'PAYPAL_INSTALLMENT_BANNER_PRODUCT_TEXTSIZE',
          'config_value' => '12',
        )
      );
      $this->save_config($sql_data_array);
    }

    if ($this->get_config('PAYPAL_INSTALLMENT_BANNER_CART_DISPLAY', false) == '') {
      $sql_data_array = array(
        array(
          'config_key' => 'PAYPAL_INSTALLMENT_BANNER_CART_DISPLAY',
          'config_value' => '1',
        ),
        array(
          'config_key' => 'PAYPAL_INSTALLMENT_BANNER_CART_COLOR',
          'config_value' => 'white',
        ),
        array(
          'config_key' => 'PAYPAL_INSTALLMENT_BANNER_CART_SIZE',
          'config_value' => '8x1',
        )
      );
      $this->save_config($sql_data_array);
    }

    if ($this->get_config('PAYPAL_INSTALLMENT_BANNER_CHECKOUT_DISPLAY', false) == '') {
      $sql_data_array = array(
        array(
          'config_key' => 'PAYPAL_INSTALLMENT_BANNER_CHECKOUT_DISPLAY',
          'config_value' => '1',
        ),
        array(
          'config_key' => 'PAYPAL_INSTALLMENT_BANNER_CHECKOUT_COLOR',
          'config_value' => 'white',
        ),
        array(
          'config_key' => 'PAYPAL_INSTALLMENT_BANNER_CHECKOUT_SIZE',
          'config_value' => '8x1',
        )
      );
      $this->save_config($sql_data_array);
    }

    if ($this->get_config('PAYPAL_REMOVE_ORDER_TMP', false) == '') {
      $sql_data_array = array(
        array(
          'config_key' => 'PAYPAL_REMOVE_ORDER_TMP',
          'config_value' => '1',
        )
      );
      $this->save_config($sql_data_array);
    }
    
    if (!defined('MODULE_PAYMENT_PAYPAL_SECRET')) {
      $check_query = xtc_db_query("SELECT * 
                                     FROM ".TABLE_CONFIGURATION."
                                    WHERE configuration_key LIKE 'MODULE_PAYMENT_PAYPAL%_STATUS'"); 
      if (xtc_db_num_rows($check_query) > 0) {
        $check_query = xtc_db_query("SELECT * 
                                       FROM ".TABLE_CONFIGURATION." 
                                      WHERE configuration_key = 'MODULE_PAYMENT_PAYPAL_SECRET'");
        if (xtc_db_num_rows($check_query) < 1) {
          xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION." (configuration_key, configuration_value, configuration_group_id, sort_order, last_modified, date_added, use_function, set_function) VALUES ('MODULE_PAYMENT_PAYPAL_SECRET', '".md5(uniqid())."', '6', '3', NULL, now(), '', '')");
        }      
      }
    }
 
    if ((defined('MODULE_PAYMENT_PAYPALEXPRESS_STATUS') 
         || defined('MODULE_PAYMENT_PAYPALCART_STATUS')
         ) && !defined('MODULE_PAYMENT_PAYPALEXPRESS_SHORT_CHECKOUT')
        )
    {
      $check_query = xtc_db_query("SELECT * 
                                     FROM ".TABLE_CONFIGURATION." 
                                    WHERE configuration_key = 'MODULE_PAYMENT_PAYPALEXPRESS_SHORT_CHECKOUT'");
      if (xtc_db_num_rows($check_query) < 1) {
        xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION." (configuration_key, configuration_value, configuration_group_id, sort_order, last_modified, date_added, use_function, set_function) VALUES ('MODULE_PAYMENT_PAYPALEXPRESS_SHORT_CHECKOUT', 'True', '6', '1', NULL, now(), '', 'xtc_cfg_select_option(array(\'True\', \'False\'),' )");
      }
    }
   
    //check tables
    $check_query = xtc_db_query("SHOW COLUMNS FROM ".TABLE_PAYPAL_CONFIG." LIKE 'config_id'");
    if (xtc_db_num_rows($check_query) == 0) {
      xtc_db_query("ALTER TABLE ".TABLE_PAYPAL_CONFIG." ADD `config_id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST");
    }
    $check_query = xtc_db_query("SHOW COLUMNS FROM ".TABLE_PAYPAL_INSTRUCTIONS." LIKE 'paypal_inctructions_id'");
    if (xtc_db_num_rows($check_query) == 1) {
      xtc_db_query("ALTER TABLE ".TABLE_PAYPAL_INSTRUCTIONS." CHANGE `paypal_inctructions_id` `paypal_instructions_id` INT(11) NOT NULL AUTO_INCREMENT");
    }
    $check_query = xtc_db_query("SHOW COLUMNS FROM ".TABLE_PAYPAL_INSTRUCTIONS." LIKE 'paypal_instructions_id'");
    if (xtc_db_num_rows($check_query) == 0) {
      xtc_db_query("ALTER TABLE ".TABLE_PAYPAL_INSTRUCTIONS." ADD `paypal_instructions_id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST");
    }

    // remove ipn
    xtc_db_query("DROP TABLE IF EXISTS `paypal_ipn`");
    if (is_file(DIR_FS_CATALOG.'callback/paypal/paypalipn.php')) {
      unlink(DIR_FS_CATALOG.'callback/paypal/paypalipn.php');
    }
    
    // check scheduled tasks
    if (defined('TABLE_SCHEDULED_TASKS')) {
      $check_query = xtc_db_query("SELECT *
                                     FROM ".TABLE_SCHEDULED_TASKS."
                                    WHERE tasks = 'paypal_tracking'");
      if (xtc_db_num_rows($check_query) < 1) {                      
        xtc_db_query("INSERT INTO " . TABLE_SCHEDULED_TASKS . " (time_regularity, time_unit, status, tasks) VALUES ('1', 'h',  '1', 'paypal_tracking')");
      }
    }
    
    // reset zones, once for installations from before 1.87; a later update keeps the zones the merchant set
    $fixed_zones_modules_array = array(
      'paypalacdc',
      'paypalpui',
      'paypalexpress',
      'paypalsofort',
      'paypaltrustly',
      'paypalprzelewy',
      'paypalmybank',
      'paypalideal',
      'paypaleps',
      'paypalblik',
      'paypalbancontact',
    );
    if (version_compare($installed_paypal_version, '1.87', '<')) {
      foreach ($fixed_zones_modules_array as $zones_modules) {
        xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                         SET configuration_value = ''
                       WHERE configuration_key = 'MODULE_PAYMENT_".strtoupper($zones_modules)."_ZONE'");
      }
    }
    
    // set all files to be deleted                     
    $unlink_file = array(
      'callback/paypal/paypalinstallment.php',
      'includes/external/paypal/modules/installment.php',
      'includes/external/paypal/templates/presentment.html',
      'includes/external/paypal/templates/presentment_info.html',
      'includes/modules/order_total/ot_paypalinstallment_fee.php',
      'includes/modules/payment/paypalgiropay.php',
      'includes/modules/payment/paypalinstallment.php',
      'lang/english/modules/order_total/ot_paypalinstallment_fee.php',
      'lang/english/modules/payment/paypalgiropay.php',
      'lang/english/modules/payment/paypalinstallment.php',
      'lang/german/modules/order_total/ot_paypalinstallment_fee.php',
      'lang/german/modules/payment/paypalgiropay.php',
      'lang/german/modules/payment/paypalinstallment.php',
    );
  
    foreach ($unlink_file as $unlink) {
      if (trim($unlink) != '' && is_file(DIR_FS_CATALOG.$unlink)) {  
        unlink(DIR_FS_CATALOG.$unlink);
      }
    }
    
    // remove giropay
    xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key LIKE 'MODULE_PAYMENT_PAYPALGIROPAY_%'");
    if (xtc_db_affected_rows() > 0) {
      require_once(DIR_FS_INC.'update_module_configuration.inc.php');
      update_module_configuration('payment');
    }
    
    if (defined('MODULE_PAYMENT_PAYPALACDC_STATUS')) {
      if ($this->get_config('MODULE_PAYMENT_PAYPALACDC_EXTEND_CARDS', false) == '') {
        $sql_data_array = array(
          array(
            'config_key' => 'MODULE_PAYMENT_PAYPALACDC_EXTEND_CARDS',
            'config_value' => '0',
          )
        );
        $this->save_config($sql_data_array);
      }
      if ($this->get_config('MODULE_PAYMENT_PAYPALACDC_SAVE_PAYMENT', false) == '') {
        $sql_data_array = array(
          array(
            'config_key' => 'MODULE_PAYMENT_PAYPALACDC_SAVE_PAYMENT',
            'config_value' => '1',
          )
        );
        $this->save_config($sql_data_array);
      }
    }

    $this->delete_config('PAYPAL_INSTALLMENT_BANNER_DISPLAY');
    $this->delete_config('PAYPAL_INSTALLMENT_BANNER_COLOR');
    
    if ($this->get_config('PAYPAL_INSTALLMENT_BANNER_PRODUCT_DISPLAY', false) == '') {
      $sql_data_array = array(
        array(
          'config_key' => 'PAYPAL_INSTALLMENT_BANNER_PRODUCT_DISPLAY',
          'config_value' => '1',
        ),
        array(
          'config_key' => 'PAYPAL_INSTALLMENT_BANNER_PRODUCT_LOGOTYPE',
          'config_value' => 'primary',
        ),
        array(
          'config_key' => 'PAYPAL_INSTALLMENT_BANNER_PRODUCT_LOGOPOSITION',
          'config_value' => 'left',
        ),
        array(
          'config_key' => 'PAYPAL_INSTALLMENT_BANNER_PRODUCT_TEXTCOLOR',
          'config_value' => 'black',
        ),
        array(
          'config_key' => 'PAYPAL_INSTALLMENT_BANNER_PRODUCT_TEXTSIZE',
          'config_value' => '12',
        )
      );
      $this->save_config($sql_data_array);
    }

    if ($this->get_config('PAYPAL_INSTALLMENT_BANNER_CART_DISPLAY', false) == '') {
      $sql_data_array = array(
        array(
          'config_key' => 'PAYPAL_INSTALLMENT_BANNER_CART_DISPLAY',
          'config_value' => '1',
        ),
        array(
          'config_key' => 'PAYPAL_INSTALLMENT_BANNER_CART_COLOR',
          'config_value' => 'white',
        ),
        array(
          'config_key' => 'PAYPAL_INSTALLMENT_BANNER_CART_SIZE',
          'config_value' => '8x1',
        )
      );
      $this->save_config($sql_data_array);
    }

    if ($this->get_config('PAYPAL_INSTALLMENT_BANNER_CHECKOUT_DISPLAY', false) == '') {
      $sql_data_array = array(
        array(
          'config_key' => 'PAYPAL_INSTALLMENT_BANNER_CHECKOUT_DISPLAY',
          'config_value' => '1',
        ),
        array(
          'config_key' => 'PAYPAL_INSTALLMENT_BANNER_CHECKOUT_COLOR',
          'config_value' => 'white',
        ),
        array(
          'config_key' => 'PAYPAL_INSTALLMENT_BANNER_CHECKOUT_SIZE',
          'config_value' => '8x1',
        )
      );
      $this->save_config($sql_data_array);
    }

    // set buttons
    if ($this->get_config('PAYPAL_BUTTON_LAYOUT', false) == '') {
      $sql_data_array = array(
        array(
          'config_key' => 'PAYPAL_BUTTON_LAYOUT',
          'config_value' => 'horizontal',
        ),
        array(
          'config_key' => 'PAYPAL_BUTTON_SHAPE',
          'config_value' => 'rect',
        ),
        array(
          'config_key' => 'PAYPAL_BUTTON_PRIMARY_COLOR',
          'config_value' => 'gold',
        ),
        array(
          'config_key' => 'PAYPAL_BUTTON_SECONDARY_COLOR',
          'config_value' => 'blue',
        ),
        array(
          'config_key' => 'PAYPAL_BUTTON_HEIGHT',
          'config_value' => '35',
        )
      );
      $this->save_config($sql_data_array);
    }

    if (defined('MODULE_PAYMENT_PAYPALEXPRESS_STATUS')
        && $this->get_config('MODULE_PAYMENT_PAYPALEXPRESS_SHOW_BOX_CART', false) == ''
        )
    {
      $sql_data_array = array(
        array(
          'config_key' => 'MODULE_PAYMENT_PAYPALEXPRESS_SHOW_BOX_CART',
          'config_value' => '1',
        ),
        array(
          'config_key' => 'MODULE_PAYMENT_PAYPALEXPRESS_SHOW_BOX_CART_BNPL',
          'config_value' => '1',
        ),
      );
      $this->save_config($sql_data_array);
    }

    if (defined('MODULE_PAYMENT_PAYPALAPPLEPAY_STATUS')) {
      $sql_data_array = array();
      if ($this->get_config('MODULE_PAYMENT_PAYPALAPPLEPAY_SHOW_CART', false) == '') {
        $sql_data_array[] = array(
          'config_key' => 'MODULE_PAYMENT_PAYPALAPPLEPAY_SHOW_CART',
          'config_value' => '1',
        );
      }
      if ($this->get_config('MODULE_PAYMENT_PAYPALAPPLEPAY_SHOW_BOX_CART', false) == '') {
        $sql_data_array[] = array(
          'config_key' => 'MODULE_PAYMENT_PAYPALAPPLEPAY_SHOW_BOX_CART',
          'config_value' => '1',
        );
      }
      $this->save_config($sql_data_array);
    }

    if (defined('MODULE_PAYMENT_PAYPALGOOGLEPAY_STATUS')) {
      $sql_data_array = array();
      if ($this->get_config('MODULE_PAYMENT_PAYPALGOOGLEPAY_SHOW_CART', false) == '') {
        $sql_data_array[] = array(
          'config_key' => 'MODULE_PAYMENT_PAYPALGOOGLEPAY_SHOW_CART',
          'config_value' => '1',
        );
      }
      if ($this->get_config('MODULE_PAYMENT_PAYPALGOOGLEPAY_SHOW_BOX_CART', false) == '') {
        $sql_data_array[] = array(
          'config_key' => 'MODULE_PAYMENT_PAYPALGOOGLEPAY_SHOW_BOX_CART',
          'config_value' => '1',
        );
      }
      $this->save_config($sql_data_array);
    }
    
    // unlink association files
    if (is_file(DIR_FS_EXTERNAL.'paypal/templates/apple-developer-merchantid-domain-association.live')) {
      unlink(DIR_FS_EXTERNAL.'paypal/templates/apple-developer-merchantid-domain-association.live');
    }
    if (is_file(DIR_FS_EXTERNAL.'paypal/templates/apple-developer-merchantid-domain-association.sandbox')) {
      unlink(DIR_FS_EXTERNAL.'paypal/templates/apple-developer-merchantid-domain-association.sandbox');
    }
    
  }

}
