<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommerce(payment.php,v 1.36 2003/02/11); www.oscommerce.com
   (c) 2003 nextcommerce (payment.php,v 1.11 2003/08/17); www.nextcommerce.org
   (c) 2006 XT-Commerce (payment.php 41 2009-01-22)

   Released under the GNU General Public License
   -----------------------------------------------------------------------------------------
   Third Party contribution:

   Credit Class/Gift Vouchers/Discount Coupons (Version 5.10)
   http://www.oscommerce.com/community/contributions,282
   Copyright (c) Strider | Strider@oscworks.com
   Copyright (c) Nick Stanko of UkiDev.com, nick@ukidev.com
   Copyright (c) Andre ambidex@gmx.net
   Copyright (c) 2001,2002 Ian C Wilson http://www.phesis.org

   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // include needed functions
  require_once(DIR_FS_INC . 'xtc_count_payment_modules.inc.php');
  require_once(DIR_FS_INC . 'get_lang_constant_from_file.inc.php');

  class payment {

    var $modules;
    var $checkoutModules;
    var $selected_module;
    var $form_action_url;

    function __construct($module = '') {
      global $PHP_SELF,$order,$messageStack;

      require_once (DIR_FS_CATALOG.'includes/classes/checkoutModules.class.php');
      $this->checkoutModules = new checkoutModules();
      
      $this->modules = array();
      
      if (defined('MODULE_PAYMENT_INSTALLED') && xtc_not_null(MODULE_PAYMENT_INSTALLED)) {

        ## Klarna express
        // a failed Klarna order ends the express session
        if (isset($_GET['payment_error'])
            && $_GET['payment_error'] === 'klarna_express'
            && basename($PHP_SELF) == FILENAME_CHECKOUT_PAYMENT
            )
        {
          require_once(DIR_FS_EXTERNAL.'klarna/functions/klarna_express_language.php');
          klarna_express_include_language();
          if (isset($_SESSION['klarna']['express_flow'])) {
            unset($_SESSION['klarna']);
          }
          if (isset($_SESSION['payment']) && $_SESSION['payment'] === 'klarna_express') {
            unset($_SESSION['payment']);
          }
          $messageStack->add_session('checkout_payment', MODULE_PAYMENT_KLARNA_EXPRESS_TEXT_ERROR_MESSAGE);
        }

        $klarna_express = false;
        // the chosen method loads even with a dead session, update_status() disables it
        $klarna_express_chosen = ($module === 'klarna_express'
                                  && isset($_SESSION['payment'])
                                  && $_SESSION['payment'] === 'klarna_express'
                                  );
        if (isset($_SESSION['klarna']['express_flow']) || $klarna_express_chosen) {
          require_once(DIR_FS_CATALOG.'includes/modules/payment/klarna_express.php');
          $klarna_express = (klarna_express::express_enabled()
                             && ($klarna_express_chosen || klarna_express::express_session_valid())
                             );
        }

        ## Paypal
        $paypal_modules = false;
        if (isset($_SESSION['paypal'])
            && isset($_SESSION['paypal']['payment_modules'])
            && $_SESSION['paypal']['payment_modules'] != ''
           )
        {
          $modules = explode(';', $_SESSION['paypal']['payment_modules']);
          $paypal_modules = true;
        } elseif ($klarna_express === true) {
          // the customer chose the Klarna method in the express popup
          $modules = array('klarna_express.php');
        } else {
          $modules = explode(';', MODULE_PAYMENT_INSTALLED);
          
          $disable_modules = array(
            'paypalcart.php',
            'paypalexpress.php',
            // button and callback only, never a payment choice
            'klarna_express.php'
          );
          foreach ($disable_modules as $disable_module) {
            $key = array_search($disable_module, $modules);
            if ($key !== false) {
              unset($modules[$key]);
            }
          }
        }
        
        $module_directory = DIR_WS_MODULES . 'payment/';
        foreach($modules as $file) {
          $class = substr($file, 0, strrpos($file, '.'));
          $module_status = (defined('MODULE_PAYMENT_'. strtoupper($class) .'_STATUS') && strtolower(constant('MODULE_PAYMENT_'. strtoupper($class) .'_STATUS')) == 'true') ? true : false;
          if (is_file($module_directory . $file) && $module_status) {
            $this->modules[] = $file;
          }
        }
        unset($modules);
        
        //new module support
        $this->modules = $this->checkoutModules->payment_modules($this->modules);
        
        $include_modules = array();

        if (xtc_not_null($module) && in_array($module.'.php', $this->modules)) {
          $this->selected_module = $module;
          $include_modules[] = array(
            'class' => $module,
            'file' => $module.'.php'
          );
        } else {
          foreach ($this->modules as $value) {
            $class = substr($value, 0, strrpos($value, '.'));
            $include_modules[] = array(
              'class' => $class,
              'file' => $value
            );
          }
        }
        
        $unallowed_modules = $this->get_unallowed_modules();
        
        for ($i = 0, $n = sizeof($include_modules); $i < $n; $i++) {
          if (!in_array($include_modules[$i]['class'], $unallowed_modules)) {
            // check if zone is allowed to see module
            $allowed_zones = array();
            if (defined('MODULE_PAYMENT_' . strtoupper($include_modules[$i]['class']) . '_ALLOWED')
                && constant('MODULE_PAYMENT_' . strtoupper($include_modules[$i]['class']) . '_ALLOWED') != ''
                ) 
            {
              $allowed_zones = explode(',', strtoupper(preg_replace("'[\r\n\s]+'",'',constant('MODULE_PAYMENT_' . strtoupper($include_modules[$i]['class']) . '_ALLOWED'))));
              $allowed_zones = array_filter($allowed_zones);
            }
            
            $zone = isset($_SESSION['billing_zone']) ? $_SESSION['billing_zone'] : '';
            if (in_array($include_modules[$i]['class'], array('cod'))) {
              $zone = isset($_SESSION['delivery_zone']) ? $_SESSION['delivery_zone'] : '';
            }
            
            if (($zone != ''
                 && in_array($zone, $allowed_zones) == true
                 ) || count($allowed_zones) == 0
                )
            {
              if ($include_modules[$i]['file'] != 'no_payment') {
                if ($include_modules[$i]['class'] == 'klarna_express') {
                  require_once(DIR_FS_EXTERNAL.'klarna/functions/klarna_express_language.php');
                  klarna_express_include_language();
                } else {
                  include_once(DIR_WS_LANGUAGES . $_SESSION['language'] . '/modules/payment/' . $include_modules[$i]['file']);
                }
                include_once(DIR_WS_MODULES . 'payment/' . $include_modules[$i]['file']);
              }
              if (class_exists($include_modules[$i]['class'])) {
                $GLOBALS[$include_modules[$i]['class']] = new $include_modules[$i]['class'];
              }
            }
          }
        }

        // a shop restriction leaves no Klarna method, the normal list takes over
        if ($klarna_express === true
            && basename($PHP_SELF) == FILENAME_CHECKOUT_PAYMENT
            && xtc_count_payment_modules() == 0
            )
        {
          unset($GLOBALS['klarna_express']);
          klarna_express::discard_session();

          // the session is gone now, so this runs once
          require_once(DIR_FS_EXTERNAL.'klarna/functions/klarna_express_language.php');
          klarna_express_include_language();
          if (is_object($messageStack) && defined('MODULE_PAYMENT_KLARNA_EXPRESS_TEXT_ERROR_UNAVAILABLE')) {
            $messageStack->add_session('checkout_payment', MODULE_PAYMENT_KLARNA_EXPRESS_TEXT_ERROR_UNAVAILABLE);
          }
          $this->selected_module = '';
          $this->__construct();

          return;
        }

        // only the payment page may drop a PayPal restriction that lets no module through
        if ($paypal_modules === true
            && basename($PHP_SELF) == FILENAME_CHECKOUT_PAYMENT
            && xtc_count_payment_modules() == 0
            )
        {
          unset($_SESSION['paypal']);
          unset($_SESSION['payment']);
          unset($_SESSION['payment_nonce']);
          $this->selected_module = '';
          $this->__construct();

          return;
        }

        // if there is only one payment method, select it as default because in
        // checkout_confirmation.php the $payment variable is being assigned the
        // $HTTP_POST_VARS['payment'] value which will be empty (no radio button selection possible)
        // Do not preselect a payment method -> user interaction shall be required!
        // only the payment page preselects, a page that loads the module of a stored order must not choose it
        if ($module == ''
            && xtc_count_payment_modules() == 1
            && (!isset($_SESSION['payment']) 
                || !is_object($_SESSION['payment'])
                )
            // an order the credit or a coupon covers keeps its choice without payment, the checkout checks it
            && (!isset($_SESSION['payment']) || $_SESSION['payment'] !== 'no_payment')
            )
        {
          $_SESSION['payment'] = $include_modules[0]['class'];
        }

        if (xtc_not_null($module) 
            && in_array($module, $this->modules) 
            && isset($GLOBALS[$module]->form_action_url)
            ) 
        {
          $this->form_action_url = $GLOBALS[$module]->form_action_url;
        }
      }
    }

    // the payment modules the customer, the order and the shipping method exclude; the restrictions of the order
    // apply only once the order exists
    function get_unallowed_modules() {
      global $order;

      // unallowed modules
      $unallowed_modules_string = $_SESSION['customers_status']['customers_status_payment_unallowed'];

      // unallowed modules/Download
      if (isset($order) && is_object($order)) {
        if (isset($order->customer['payment_unallowed']) && trim($order->customer['payment_unallowed']) != '') {
          $unallowed_modules_string .= (($unallowed_modules_string != '') ? ',' : '').$order->customer['payment_unallowed'];
        }
        if ($order->content_type == 'virtual'
            || $order->content_type == 'virtual_weight'
            || $order->content_type == 'mixed'
            )
        {
          $unallowed_modules_string .= (($unallowed_modules_string != '') ? ',' : '').DOWNLOAD_UNALLOWED_PAYMENT;
        }
        if ($_SESSION['cart']->count_contents_virtual() != $_SESSION['cart']->count_contents()
            && defined('MODULE_ORDER_TOTAL_GV_UNALLOWED_PAYMENT')
            && MODULE_ORDER_TOTAL_GV_UNALLOWED_PAYMENT != ''
            )
        {
          $unallowed_modules_string .= (($unallowed_modules_string != '') ? ',' : '').MODULE_ORDER_TOTAL_GV_UNALLOWED_PAYMENT;
        }
      }

      // unallowed payment / shipping
      if (defined('MODULE_EXCLUDE_PAYMENT_STATUS')
          && MODULE_EXCLUDE_PAYMENT_STATUS == 'True'
          )
      {
        for ($i=1; $i<=MODULE_EXCLUDE_PAYMENT_NUMBER; $i++) {
          $shipping_exclude = explode(',', constant('MODULE_EXCLUDE_PAYMENT_SHIPPING_'.$i));
          if (isset($_SESSION['shipping'])
              && is_array($_SESSION['shipping'])
              && array_key_exists('id', $_SESSION['shipping'])
              && in_array(substr($_SESSION['shipping']['id'], 0, (strpos($_SESSION['shipping']['id'], '_'))), $shipping_exclude) !== false
              )
          {
            $unallowed_modules_string .= (($unallowed_modules_string != '') ? ',' : '').constant('MODULE_EXCLUDE_PAYMENT_PAYMENT_'.$i);
          }
        }
      }

      // unallowed modules as array
      $unallowed_modules_string = preg_replace("'[\r\n\s]+'",'',$unallowed_modules_string);
      $unallowed_modules = explode(',', $unallowed_modules_string);

      //new module support
      $unallowed_modules = $this->checkoutModules->unallowed_payment_modules($unallowed_modules);
      $unallowed_modules = array_filter($unallowed_modules);

      return $unallowed_modules;
    }

    // the pages that build the order after this class check the chosen module once it exists; no_payment stands
    // for an order the credit covers, the voucher modules decide that, a restriction never did
    function is_allowed($module) {
      if ($module == 'no_payment') {
        return true;
      }
      return !in_array($module, $this->get_unallowed_modules());
    }

    /* The following method is needed in the checkout_confirmation.php page
       due to a chicken and egg problem with the payment class and order class.
       The payment modules needs the order destination data for the dynamic status
       feature, and the order class needs the payment module title.
       The following method is a work-around to implementing the method in all
       payment modules available which would break the modules in the contributions
       section. This should be looked into again post 2.2.
     */
    function update_status() {
      if (is_array($this->modules)) {
        if (isset($GLOBALS[$this->selected_module]) 
            && is_object($GLOBALS[$this->selected_module])
            && method_exists($GLOBALS[$this->selected_module], 'update_status')
            ) 
        {
          $GLOBALS[$this->selected_module]->update_status();
        }
      }
    }

    function javascript_validation() {
      $js = '';
      if (is_array($this->modules)) {
        $js = '<script type="text/javascript"><!-- ' . "\n" .
              'function xtc_js_decode(str) {' . "\n" .
              '  return str.replace(/%([0-9A-Fa-f]{2})/g, function(m, hex) { return String.fromCharCode(parseInt(hex, 16)); });' . "\n" .
              '}' . "\n" .
              'function check_form_payment() {' . "\n" .
              '  var error = 0;' . "\n" .
              '  var error_message = xtc_js_decode("' . xtc_js_lang(JS_ERROR) . '");' . "\n" .
              '  var payment_value = null;' . "\n" .
              '  if (document.getElementById("checkout_payment").payment) {' . "\n" .
              '    if (document.getElementById("checkout_payment").payment.length) {' . "\n" .
              '      for (var i=0; i<document.getElementById("checkout_payment").payment.length; i++) {' . "\n" .
              '        if (document.getElementById("checkout_payment").payment[i].checked) {' . "\n" .
              '          payment_value = document.getElementById("checkout_payment").payment[i].value;' . "\n" .
              '        }' . "\n" .
              '      }' . "\n" .
              '    } else if (document.getElementById("checkout_payment").payment.checked) {' . "\n" .
              '      payment_value = document.getElementById("checkout_payment").payment.value;' . "\n" .
              '    } else if (document.getElementById("checkout_payment").payment.value) {' . "\n" .
              '      payment_value = document.getElementById("checkout_payment").payment.value;' . "\n" .
              '    }' . "\n" .
              '  }' . "\n\n";

        foreach ($this->modules as $value) {
          $class = substr($value, 0, strrpos($value, '.'));
          if (isset($GLOBALS[$class]) 
              && is_object($GLOBALS[$class]) 
              && $GLOBALS[$class]->enabled
              && method_exists($GLOBALS[$class], 'javascript_validation')
              ) 
          {
            $js .= $GLOBALS[$class]->javascript_validation();
          }
        }

        $js .= "\n" . '  if (document.getElementById("rd-cot_gv")) {' . "\n" .
               '    var gv_value = parseFloat(document.getElementById("rd-cot_gv").value);' . "\n" .
               '    var cot_value = 0;' . "\n" .
               '    if (document.getElementById("cot-cot_gv")) {' . "\n" .
               '      cot_value = parseFloat(document.getElementById("cot-cot_gv").value);' . "\n" .
               '    }' . "\n" .
               // only a credit the page marks as covering the order replaces the payment method
               '    if (document.getElementById("rd-cot_gv").checked && document.getElementById("cot-cot_gv")) {' . "\n" .
               '      if (gv_value >= cot_value) {' . "\n" .
               '        payment_value = "use_gv";' . "\n" .
               '        error = 0;' . "\n" .
               '        error_message = xtc_js_decode("' . xtc_js_lang(JS_ERROR) . '");' . "\n" .
               '      }' . "\n" .  
               '    }' . "\n" .       
               '  }' . "\n\n";

        if (DISPLAY_CONDITIONS_ON_CHECKOUT == 'true' && SIGN_CONDITIONS_ON_CHECKOUT == 'true') {
          $js .= "\n" . '  if (!document.getElementById("checkout_payment").conditions.checked) {' . "\n" .
                 '    error_message = error_message + xtc_js_decode("' . xtc_js_lang(JS_ERROR_CONDITIONS_NOT_ACCEPTED) . '");' . "\n" .
                 '    error = 1;' . "\n" .
                 '  }' . "\n\n";
        }

        if (DISPLAY_PRIVACY_ON_CHECKOUT == 'true' && DISPLAY_PRIVACY_CHECK == 'true') {
          $js .= "\n" . '  if (!document.getElementById("checkout_payment").privacy.checked) {' . "\n" .
                 '    error_message = error_message + xtc_js_decode("' . xtc_js_lang(JS_ERROR_PRIVACY_NOTICE_NOT_ACCEPTED) . '");' . "\n" .
                 '    error = 1;' . "\n" .
                 '  }' . "\n\n";
        }

        if (DISPLAY_REVOCATION_VIRTUAL_ON_CHECKOUT == 'true'
            && ($_SESSION['cart']->content_type == 'virtual'
                || $_SESSION['cart']->content_type == 'mixed')
            )
        {
          $js .= "\n" . '  if (!document.getElementById("checkout_payment").revocation.checked) {' . "\n" .
                 '    error_message = error_message + xtc_js_decode("' . xtc_js_lang(JS_ERROR_REVOCATION_NOT_ACCEPTED) . '");' . "\n" .
                 '    error = 1;' . "\n" .
                 '  }' . "\n\n";
        }
                
        $js .= "\n" . '  if (document.getElementById("gccover")) {' . "\n" .
               '     payment_value = "gccover";' . "\n" .
               '  }' . "\n\n"; 

        $js .= "\n" . '  if (document.getElementById("nopayment")) {' . "\n" .
               '     payment_value = "no_payment";' . "\n" .
               '  }' . "\n\n"; 
       
        $js .= "\n" . '  if (payment_value == null) {' . "\n" .
               '    error_message = error_message + xtc_js_decode("' . xtc_js_lang(JS_ERROR_NO_PAYMENT_MODULE_SELECTED) . '");' . "\n" .
               '    error = 1;' . "\n" .
               '  }' . "\n\n" .
               '  if (error == 1 && submitter != 1) {' . "\n" . 
               '    alert(error_message);' . "\n" .
               '    return false;' . "\n" .
               '  } else {' . "\n" .
               '    return true;' . "\n" .
               '  }' . "\n" .
               '}' . "\n" .
               '//--></script>' . "\n";
      }
      return $js;
    }

    function selection() {
      // rotate the payment nonce whenever the payment selection is presented
      $_SESSION['payment_nonce'] = md5(uniqid((string)rand(), true));

      $selection_array = array();
      if (is_array($this->modules)) {
        foreach ($this->modules as $value) {
          $class = substr($value, 0, strrpos($value, '.'));
          if (isset($GLOBALS[$class]) 
              && is_object($GLOBALS[$class])
              && $GLOBALS[$class]->enabled
              && method_exists($GLOBALS[$class], 'selection')
              ) 
          {
            $selection = $GLOBALS[$class]->selection();
            if (is_array($selection)) {
              $selection_array[] = $selection;
            }
          }
        }
      }
      return $selection_array;
    }

    function check_credit_covers() {
      global $credit_covers;
      return $credit_covers;
    }

    function pre_confirmation_check() {
      global $credit_covers, $payment_modules;
      
      if (is_array($this->modules)) {
        if (isset($GLOBALS[$this->selected_module]) 
            && is_object($GLOBALS[$this->selected_module]) 
            && $GLOBALS[$this->selected_module]->enabled
            ) 
        {
          if ($credit_covers) {
            $GLOBALS[$this->selected_module]->enabled = false;
            $GLOBALS[$this->selected_module] = NULL;
            $payment_modules = '';
          } else {
            if (method_exists($GLOBALS[$this->selected_module], 'pre_confirmation_check')) {
              $GLOBALS[$this->selected_module]->pre_confirmation_check();
            }
          }
        }
      }
    }

    function confirmation() {
      if (is_array($this->modules)) {
        if (isset($GLOBALS[$this->selected_module]) 
            && is_object($GLOBALS[$this->selected_module]) 
            && $GLOBALS[$this->selected_module]->enabled
            && method_exists($GLOBALS[$this->selected_module], 'confirmation')
            ) 
        {
          return $GLOBALS[$this->selected_module]->confirmation();
        }
      }
    }

    function process_button() {
      if (is_array($this->modules)) {
        if (isset($GLOBALS[$this->selected_module])
            && is_object($GLOBALS[$this->selected_module]) 
            && $GLOBALS[$this->selected_module]->enabled
            && method_exists($GLOBALS[$this->selected_module], 'process_button')
            )
        {
          return $GLOBALS[$this->selected_module]->process_button();
        }
      }
    }

    function before_process() {
      global $messageStack;

      // klarna_express orders only through its own before_process()
      if (isset($_SESSION['payment'])
          && $_SESSION['payment'] === 'klarna_express'
          && ($this->selected_module !== 'klarna_express'
              || !isset($GLOBALS['klarna_express'])
              || !is_object($GLOBALS['klarna_express'])
              || !$GLOBALS['klarna_express']->enabled
              )
          )
      {
        if (isset($_SESSION['klarna']['express_flow'])) {
          unset($_SESSION['klarna']);
        }
        unset($_SESSION['payment']);
        $messageStack->add_session('global', ERROR_NO_PAYMENT_MODULE_SELECTED);
        xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, '', 'SSL'));
      }

      if (is_array($this->modules)) {
        if (isset($GLOBALS[$this->selected_module])
            && is_object($GLOBALS[$this->selected_module]) 
            && $GLOBALS[$this->selected_module]->enabled
            && method_exists($GLOBALS[$this->selected_module], 'before_process')
            ) 
        {
          return $GLOBALS[$this->selected_module]->before_process();
        }
      }
    }

    function payment_action() {
      if (is_array($this->modules)) {
        if (isset($GLOBALS[$this->selected_module])
            && is_object($GLOBALS[$this->selected_module]) 
            && $GLOBALS[$this->selected_module]->enabled
            && method_exists($GLOBALS[$this->selected_module], 'payment_action')
            ) 
        {
          return $GLOBALS[$this->selected_module]->payment_action();
        }
      }
    }

    function before_send_order() {
      if (is_array($this->modules)) {
        if (isset($GLOBALS[$this->selected_module])
            && is_object($GLOBALS[$this->selected_module]) 
            && $GLOBALS[$this->selected_module]->enabled
            && method_exists($GLOBALS[$this->selected_module], 'before_send_order')
            ) 
        {
          return $GLOBALS[$this->selected_module]->before_send_order();
        }
      }
    }

    function after_process() {
      if (is_array($this->modules)) {
        if (isset($GLOBALS[$this->selected_module])
            && is_object($GLOBALS[$this->selected_module]) 
            && $GLOBALS[$this->selected_module]->enabled
            && method_exists($GLOBALS[$this->selected_module], 'after_process')
            ) 
        {
          return $GLOBALS[$this->selected_module]->after_process();
        }
      }
    }

    function success() {
      if (is_array($this->modules)) {
        if (isset($GLOBALS[$this->selected_module])
            && is_object($GLOBALS[$this->selected_module]) 
            && $GLOBALS[$this->selected_module]->enabled
            ) 
        {
          if (method_exists($GLOBALS[$this->selected_module], 'success')) {
            return $GLOBALS[$this->selected_module]->success();
          } else {
            return array();          
          }
        }
      }
    }

    function get_error() {
      if (is_array($this->modules)) {
        if (isset($GLOBALS[$this->selected_module])
            && is_object($GLOBALS[$this->selected_module]) 
            && $GLOBALS[$this->selected_module]->enabled
            && method_exists($GLOBALS[$this->selected_module], 'get_error')
            ) 
        {
          return $GLOBALS[$this->selected_module]->get_error();
        }
      }
    }

    function iframeAction() {
      if (is_array($this->modules)) {
        if (isset($GLOBALS[$this->selected_module])
            && is_object($GLOBALS[$this->selected_module]) 
            && $GLOBALS[$this->selected_module]->enabled
            && method_exists($GLOBALS[$this->selected_module], 'iframeAction')
            ) 
        {
          return $GLOBALS[$this->selected_module]->iframeAction();
        }
      }
    }

    function create_paypal_link() {
      if (is_array($this->modules)) {
        if (isset($GLOBALS[$this->selected_module])
            && is_object($GLOBALS[$this->selected_module])
            && $GLOBALS[$this->selected_module]->enabled
            && method_exists($GLOBALS[$this->selected_module], 'create_paypal_link')
            ) 
        {
          return $GLOBALS[$this->selected_module]->create_paypal_link();
        }
      }
    }

    function info() {
      if (is_array($this->modules)) {
        if (isset($GLOBALS[$this->selected_module])
            && is_object($GLOBALS[$this->selected_module]) 
            && $GLOBALS[$this->selected_module]->enabled
            ) 
        {
          if (method_exists($GLOBALS[$this->selected_module], 'info')) {
            return $GLOBALS[$this->selected_module]->info();
          } else {
            return array();          
          }
        }
      }
    }

    public static function payment_title($payment_method, $order_id = '', $language = '') {
      static $static_payment_array;

      if (!isset($static_payment_array)) {
        $static_payment_array = array();
      }
    
      if ($payment_method != '' && ($payment_method != 'no_payment' || defined('RUN_MODE_ADMIN'))) {
        if ($language == '') $language = (isset($_SESSION['language']) ? $_SESSION['language'] : '');
        if (!isset($static_payment_array[$payment_method][$language][(int)$order_id])) {
          if (is_file(DIR_FS_CATALOG . 'includes/modules/payment/' . $payment_method . '.php')) {
            $language_file = DIR_FS_CATALOG . 'lang/' . $language . '/modules/payment/' . $payment_method . '.php';
            // Klarna ships german and english only, an order in another language falls back to english
            if (strpos($payment_method, 'klarna') === 0 && !is_file($language_file)) {
              $language_file = DIR_FS_CATALOG . 'lang/english/modules/payment/' . $payment_method . '.php';
            }
            $title_constant = strtoupper('MODULE_PAYMENT_' . $payment_method . '_TEXT_TITLE');
            // another language defined the module texts already, they cannot be redefined and are read from the file
            $read_file = (defined($title_constant) && !in_array(realpath($language_file), get_included_files(), true));
            if (!defined($title_constant)) {
              include_once($language_file);
            }
            $title_text = (($read_file === true) ? get_lang_constant_from_file($language_file, $title_constant, array('klarna_code' => strtoupper($payment_method))) : false);
            if ($title_text === false && defined($title_constant)) {
              $title_text = constant($title_constant);
            }
            // a language pack without the module texts must not fatal
            $payment_name = (($title_text !== false)
              ? strip_tags($title_text)
              : ((strpos($payment_method, 'klarna') === 0) ? 'Klarna' : $payment_method)
            );

            if ($payment_method == 'paypalplus' && (int)$order_id > 0) {
              require_once(DIR_FS_EXTERNAL.'paypal/classes/PayPalInfo.php');
              $paypal = new PayPalInfo($payment_method);
              $payment_array = $paypal->get_payment_data($order_id);
              if (count($payment_array) > 0 && $payment_array['payment_method'] == 'pay_upon_invoice') {
                $invoice_text = (($read_file === true) ? get_lang_constant_from_file($language_file, 'MODULE_PAYMENT_PAYPALPLUS_INVOICE') : false);
                if ($invoice_text === false && defined('MODULE_PAYMENT_PAYPALPLUS_INVOICE')) {
                  $invoice_text = MODULE_PAYMENT_PAYPALPLUS_INVOICE;
                }
                if ($invoice_text !== false) {
                  $payment_name = $payment_name . ' - ' . $invoice_text;
                }
              }
            }
          } elseif ($payment_method == 'no_payment') {
            $payment_name = TEXT_NO_PAYMENT;
          } else {
            $payment_name = $payment_method;
          }
          
          // the way the customer paid inside Klarna
          if ((int)$order_id > 0 && strpos($payment_method, 'klarna') === 0) {
            require_once(DIR_FS_EXTERNAL.'klarna/functions/klarna_payment_code.php');
            if (in_array($payment_method, klarna_payment_modules(), true)) {
              $klarna_label = klarna_payment_method_label(klarna_order_payment_method($order_id), $language);
              // an old module already names its method, the label only shows when the shopper paid differently inside Klarna
              if ($klarna_label != ''
                  && (!in_array($payment_method, klarna_legacy_modules(), true)
                      || $klarna_label !== klarna_group_label($payment_method, $language)
                      )
                  )
              {
                $payment_name .= ' ('.$klarna_label.')';
              }
            }
          }
          $static_payment_array[$payment_method][$language][(int)$order_id] = $payment_name;
        }
        return $static_payment_array[$payment_method][$language][(int)$order_id];
      } else {
        return false;
      }
    }
    
  }
