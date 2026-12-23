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


defined('TABLE_PAYPAL_WEBHOOK_EVENT') or define('TABLE_PAYPAL_WEBHOOK_EVENT', 'paypal_webhook_event');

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
  var $paypal_order_locks = null;

  function __construct() {

  }


  function init($class) {
    global $order;

    $this->code = $class;
    $this->paypal_version = '1.109';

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
      $this->order_status_success = (($this->get_config('PAYPAL_ORDER_STATUS_SUCCESS_ID') > 0) ? $this->get_config('PAYPAL_ORDER_STATUS_SUCCESS_ID') : DEFAULT_ORDERS_STATUS_ID);
      $this->order_status_rejected = (($this->get_config('PAYPAL_ORDER_STATUS_REJECTED_ID') > 0) ? $this->get_config('PAYPAL_ORDER_STATUS_REJECTED_ID') : DEFAULT_ORDERS_STATUS_ID);
      $this->order_status_pending = (($this->get_config('PAYPAL_ORDER_STATUS_PENDING_ID') > 0) ? $this->get_config('PAYPAL_ORDER_STATUS_PENDING_ID') : DEFAULT_ORDERS_STATUS_ID);
      $this->order_status_capture = (($this->get_config('PAYPAL_ORDER_STATUS_CAPTURED_ID') > 0) ? $this->get_config('PAYPAL_ORDER_STATUS_CAPTURED_ID') : DEFAULT_ORDERS_STATUS_ID);
      $this->order_status_tmp = (($this->get_config('PAYPAL_ORDER_STATUS_TMP_ID') > 0) ? $this->get_config('PAYPAL_ORDER_STATUS_TMP_ID') : DEFAULT_ORDERS_STATUS_ID);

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
    
    if ($this->check_install() && version_compare($this->paypal_version, $this->get_config('PAYPAL_VERSION', false), '>')) {
      $this->paypal_update();
    }
  }


  function update_status() {
    global $order;

    if (!isset($_SESSION['paypal_payment_forbidden'])) {
      $_SESSION['paypal_payment_forbidden'] = array();
    }
    
    if (in_array($this->code, $_SESSION['paypal_payment_forbidden'])) {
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
    
    if ($this->enabled === true) {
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


  function pre_confirmation_check() {
    global $order, $smarty, $total_weight, $total_count, $free_shipping;
    
    if (!in_array($this->code, array('paypalcart', 'paypalexpress')) || MODULE_PAYMENT_PAYPALEXPRESS_SHORT_CHECKOUT == 'False') {
      return false;
    }

    if (isset($_SESSION['shipping'])) {
      $shipping = $_SESSION['shipping'];
      unset($_SESSION['shipping']);
    }
    
    $this->free_shipping = $this->calculate_total(3);
    
    if (isset($shipping)) {
      $_SESSION['shipping'] = $shipping;
    }
    
    // process the selected shipping method
    if (isset($_POST['action']) && ($_POST['action'] == 'process')) {
      if (isset($_POST['shipping']) && !is_string($_POST['shipping'])) {
        unset($_POST['shipping']);
      }
      if (isset($_POST['shipping']) && strpos($_POST['shipping'], '_') !== false) {
        list ($module, $method) = explode('_', $_POST['shipping'], 2);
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
      if (isset($module) && $_POST['shipping'] != 'free_free') {
        if (is_array($shipping_modules->modules) && in_array($module.'.php', $shipping_modules->modules, true)) {
          global ${$module};
        } else {
          unset($_POST['shipping']);
        }
      }
            
      $redirect_link = xtc_href_link(FILENAME_CHECKOUT_CONFIRMATION, xtc_get_all_get_params(array('conditions_message')), 'SSL');
      require(DIR_WS_INCLUDES.'shipping_action.php');
    }
    
    $this->confirmation();
  }


  function confirmation() {
    global $order, $smarty, $xtPrice, $main, $messageStack, $total_weight, $total_count, $free_shipping;
    
    if (!in_array($this->code, array('paypalcart', 'paypalexpress')) || MODULE_PAYMENT_PAYPALEXPRESS_SHORT_CHECKOUT == 'False') {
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
          } elseif ($quotes[$i]['id'] == 'selfpickup') {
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
    
    if (!in_array($this->code, array('paypalcart', 'paypalexpress')) || MODULE_PAYMENT_PAYPALEXPRESS_SHORT_CHECKOUT == 'False') {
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

    if (!in_array($this->code, array('paypalcart', 'paypalexpress')) || MODULE_PAYMENT_PAYPALEXPRESS_SHORT_CHECKOUT == 'False' || isset($_SESSION['tmp_oID'])) {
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
        if (isset($_POST['comments_added'])
            && is_string($_POST['comments_added'])
            && $_POST['comments_added'] != ''
            && (!isset($_POST['comments']) || is_string($_POST['comments']))
            )
        {
          $_SESSION['comments'] = xtc_db_prepare_input((isset($_POST['comments'])) ? $_POST['comments'] : '');
        }
        if (((defined('SIGN_CONDITIONS_ON_CHECKOUT') && SIGN_CONDITIONS_ON_CHECKOUT == 'true')
             || (!defined('SIGN_CONDITIONS_ON_CHECKOUT') && DISPLAY_CONDITIONS_ON_CHECKOUT == 'true')
             ) && (!isset($_POST['conditions']) || $_POST['conditions'] != 'conditions')
            )
        {
          $error = true;
          $messageStack->add_session('checkout_confirmation', str_replace('\n', '', ERROR_CONDITIONS_NOT_ACCEPTED));
        }
        if (!isset($_POST['check_address']) || $_POST['check_address'] != 'address') {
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
          $error = true;
          $messageStack->add_session('checkout_confirmation', ERROR_CHECKOUT_SHIPPING_NO_METHOD);
        }
        if (defined('DISPLAY_REVOCATION_VIRTUAL_ON_CHECKOUT')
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
        if (defined('DISPLAY_PRIVACY_ON_CHECKOUT') 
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

      if ($this->code == 'paypalexpress') {
        $PayPalOrder = $this->GetOrder($_SESSION['paypal']['OrderID']);
        
        if (isset($PayPalOrder->status) && !in_array($PayPalOrder->status, array('COMPLETED', 'APPROVED'))) {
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


  function save_payment_instructions($orders_id) {
    $payment = $this->get_order_details($orders_id);
  
    if (isset($payment['instruction'])) {
      
      $sql_data_array = array(
        'orders_id' => $orders_id,
        'method' => $payment['instruction']['type'],
        'amount' => $payment['instruction']['amount']['total'],
        'currency' => $payment['instruction']['amount']['currency'],
        'reference' => $payment['instruction']['reference'],
        'date' => date('Y-m-d', strtotime($payment['instruction']['date'])),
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
    if ((int)$orders_id <= 0 || !is_string($email) || $email === '' || !function_exists('hash_hmac')) {
      return '';
    }

    // Bind this key to the shop and to the active REST account.
    $mode = $this->get_config('PAYPAL_MODE');
    if (!in_array($mode, array('live', 'sandbox'), true)) {
      return '';
    }
    $credential = $this->get_config('PAYPAL_SECRET_'.strtoupper($mode));
    if (!is_string($credential) || $credential === '') {
      return '';
    }
    $secret = hash_hmac('sha256', 'modified-paypal-link|'.$mode.'|'.DB_DATABASE.'|'.TABLE_ORDERS, $credential);

    return hash_hmac('sha256', (int)$orders_id.'|'.$email, $secret);
  }


  function is_valid_paypal_link_token($key, $orders_id, $email) {
    if (!is_string($key) || !in_array(strlen($key), array(32, 64), true)) {
      return false;
    }
    $expected = $this->get_paypal_link_token($orders_id, $email);
    if ($expected === '') {
      return false;
    }

    if (strlen($key) === 32) {
      $migration_timestamp = (int)$this->get_config('PAYPAL_LINK_TOKEN_MIGRATION_TIMESTAMP', false);
      if ($migration_timestamp <= 0) {
        return false;
      }

      // Legacy email links were issued only for orders without a PayPal mapping.
      $check = xtc_db_query("SELECT o.orders_id
                               FROM ".TABLE_ORDERS." o
                              WHERE o.orders_id = '".(int)$orders_id."'
                                AND UNIX_TIMESTAMP(o.date_purchased) > 0
                                AND UNIX_TIMESTAMP(o.date_purchased) < ".$migration_timestamp."
                                AND UNIX_TIMESTAMP() >= ".$migration_timestamp."
                                AND UNIX_TIMESTAMP() < ".$migration_timestamp." + 2592000
                                AND NOT EXISTS (SELECT 1
                                                  FROM ".TABLE_PAYPAL_PAYMENT." p
                                                 WHERE p.orders_id = o.orders_id)
                              LIMIT 1");
      if (!$check || xtc_db_num_rows($check) != 1) {
        return false;
      }
      $expected = md5($email);
    }

    if (function_exists('hash_equals')) {
      return hash_equals($expected, $key);
    }
    // PHP before 5.6 has no hash_equals().
    $difference = 0;
    for ($i = 0, $length = strlen($expected); $i < $length; $i++) {
      $difference |= ord($expected[$i]) ^ ord($key[$i]);
    }
    return $difference === 0;
  }


  function create_paypal_link($orders_id = '', $cleanlink = false) {
    global $last_order, $PHP_SELF;
  
    if ($orders_id == '') {
      $orders_id = $last_order;
    }
      
    $check_query = xtc_db_query("SELECT *
                                   FROM ".TABLE_PAYPAL_PAYMENT."
                                  WHERE orders_id = '".(int)$orders_id."'");
  
    if (xtc_db_num_rows($check_query) < 1) {
      require_once (DIR_WS_CLASSES . 'order.php');
      $order = new order($orders_id);
      $hash = $this->get_paypal_link_token($orders_id, $order->customer['email_address']);
      if ($hash === '') {
        return '';
      }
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

    // A different webhook may have been stored while PayPal processed the deletion.
    xtc_db_query("DELETE FROM ".TABLE_PAYPAL_CONFIG."
                         WHERE config_key IN ('".xtc_db_input($this->get_webhook_config_key())."', 'PAYPAL_WEBHOOK_ID')
                           AND BINARY config_value = '".xtc_db_input($webhook_id)."'");
  }
  
  
  function verify_webhook_signature($headers, $body) {
    // a request without the PayPal headers must not lead to any call to PayPal
    $required_headers = array('PAYPAL-AUTH-ALGO', 'PAYPAL-CERT-URL', 'PAYPAL-TRANSMISSION-ID', 'PAYPAL-TRANSMISSION-SIG', 'PAYPAL-TRANSMISSION-TIME');
    foreach ($required_headers as $required_header) {
      if (!isset($headers[$required_header]) || !is_string($headers[$required_header]) || trim($headers[$required_header]) === '') {
        return false;
      }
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
      $lock = ($lock_query === false) ? false : xtc_db_fetch_array($lock_query);
      if (is_array($lock) && isset($lock['locked']) && (int)$lock['locked'] === 0) {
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
        if (!is_array($webhooks)) {
          $webhooks = array();
        }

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



  function get_paypal_mapping($payment_id) {
    if (!is_string($payment_id) || !preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $payment_id)) {
      return false;
    }

    $result = xtc_db_query("SELECT p.*, o.orders_id AS bound_order_id, o.orders_status, o.payment_class, o.customers_id, o.customers_country_iso_code_2
                              FROM ".TABLE_PAYPAL_PAYMENT." p
                              LEFT JOIN ".TABLE_ORDERS." o ON o.orders_id = p.orders_id
                             WHERE p.payment_id = '".xtc_db_input($payment_id)."'
                             LIMIT 2", 'db_link', $query_info);
    if ($result === false || xtc_db_num_rows($result) > 1) {
      return false;
    }
    $mapping = xtc_db_fetch_array($result);
    if (!$mapping) {
      return null;
    }

    // Older tables can contain SQL NULL until the corresponding ID is known.
    foreach (array('payer_id', 'transaction_id') as $field) {
      if (array_key_exists($field, $mapping) && $mapping[$field] === null) {
        $mapping[$field] = '';
      }
    }

    return (isset($mapping['bound_order_id']) && $mapping['payment_id'] === $payment_id) ? $mapping : false;
  }


  // Confirm the provider reference belongs to this order even after a duplicate-key result.
  function save_paypal_mapping($data, &$inserted = null, $existing_only = false) {
    $inserted = false;
    $orders_id = (int)$data['orders_id'];
    $payment_id = $data['payment_id'];
    if ($orders_id < 1) {
      return false;
    }

    $mapping = $this->get_paypal_mapping($payment_id);
    if ($mapping === false || (is_array($mapping) && (int)$mapping['orders_id'] !== $orders_id)) {
      return false;
    }

    $details = array();
    foreach (array('payer_id', 'transaction_id') as $field) {
      if (isset($data[$field]) && $data[$field] !== '') {
        if (!is_string($data[$field]) || strlen($data[$field]) > 64) {
          return false;
        }
        $details[$field] = $data[$field];
      }
    }

    if ($mapping === null) {
      if ($existing_only || !$this->paypal_order_available($orders_id)) {
        return false;
      }
      $columns = array('orders_id', 'payment_id');
      $values = array((string)$orders_id, "'".xtc_db_input($payment_id)."'");
      foreach ($details as $field => $value) {
        $columns[] = $field;
        $values[] = "'".xtc_db_input($value)."'";
      }
      if (isset($data['send_order'])) {
        $columns[] = 'send_order';
        $values[] = (string)(int)$data['send_order'];
      }
      $result = xtc_db_query("INSERT INTO ".TABLE_PAYPAL_PAYMENT."
                                  (".implode(', ', $columns).")
                           VALUES (".implode(', ', $values).")
                           ON DUPLICATE KEY UPDATE paypal_id = paypal_id", 'db_link', $query_info);
      if ($result === false) {
        return false;
      }
      $mapping = $this->get_paypal_mapping($payment_id);
      if (!is_array($mapping) || (int)$mapping['orders_id'] !== $orders_id) {
        return false;
      }
      $inserted = isset($query_info['insert_id'])
                  && (int)$query_info['insert_id'] > 0
                  && (int)$query_info['insert_id'] === (int)$mapping['paypal_id'];
    }

    $updates = array();
    $conditions = array();
    foreach ($details as $field => $value) {
      if ($mapping[$field] === $value) {
        continue;
      }
      if ($mapping[$field] !== '') {
        return false;
      }
      $escaped = xtc_db_input($value);
      $updates[] = $field." = '".$escaped."'";
      $conditions[] = "(".$field." IS NULL OR ".$field." = '' OR BINARY ".$field." = '".$escaped."')";
    }
    if (count($updates) > 0) {
      $result = xtc_db_query("UPDATE ".TABLE_PAYPAL_PAYMENT."
                                SET ".implode(', ', $updates)."
                              WHERE paypal_id = '".(int)$mapping['paypal_id']."'
                                AND orders_id = '".$orders_id."'
                                AND BINARY payment_id = '".xtc_db_input($payment_id)."'
                                AND ".implode(' AND ', $conditions), 'db_link', $query_info);
      if ($result === false) {
        return false;
      }
      $mapping = $this->get_paypal_mapping($payment_id);
      if (!is_array($mapping) || (int)$mapping['orders_id'] !== $orders_id) {
        return false;
      }
    }
    foreach ($details as $field => $value) {
      if ($mapping[$field] !== $value) {
        return false;
      }
    }

    return true;
  }


  function paypal_order_available($orders_id) {
    if ((int)$orders_id < 1) {
      return false;
    }

    $result = xtc_db_query("SELECT o.orders_id
                              FROM ".TABLE_ORDERS." o
                             WHERE o.orders_id = '".(int)$orders_id."'
                               AND NOT EXISTS (
                                     SELECT 1 FROM ".TABLE_ORDERS_STATUS_HISTORY." h
                                      WHERE h.orders_id = o.orders_id
                                        AND h.comments LIKE 'PayPal reconciliation required.%'
                                   )", 'db_link', $query_info);

    return $result !== false && xtc_db_num_rows($result) === 1;
  }


  function paypal_checkout_available($orders_id, $payment_id) {
    $recovery = isset($_SESSION['paypal_payment_recovery']) ? $_SESSION['paypal_payment_recovery'] : array();
    if (isset($recovery['orders_id'], $recovery['payment_id'])
        && ((int)$recovery['orders_id'] === (int)$orders_id || ($payment_id !== '' && $recovery['payment_id'] === $payment_id))
        )
    {
      return false;
    }

    return $this->paypal_order_available($orders_id)
           && ($payment_id === '' || $this->get_paypal_mapping($payment_id) === null);
  }


  // Retain a merchant reference even when the payment table cannot be written.
  function record_paypal_recovery($orders_id, $payment_id) {
    $orders_id = (int)$orders_id;
    $payment_id = is_string($payment_id) && preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $payment_id) ? $payment_id : '';
    $comment = 'PayPal reconciliation required. Order '.$orders_id.', PayPal reference '.$payment_id;
    error_log($comment);
    if ($orders_id > 0) {
      xtc_db_query("INSERT INTO ".TABLE_ORDERS_STATUS_HISTORY."
                              (orders_id, orders_status_id, date_added, customer_notified, comments)
                       SELECT o.orders_id, o.orders_status, NOW(), 0, '".xtc_db_input($comment)."'
                         FROM ".TABLE_ORDERS." o
                        WHERE o.orders_id = '".$orders_id."'
                          AND NOT EXISTS (
                                SELECT 1 FROM ".TABLE_ORDERS_STATUS_HISTORY." h
                                 WHERE h.orders_id = o.orders_id
                                   AND h.comments = '".xtc_db_input($comment)."'
                              )", 'db_link', $query_info);
    }
  }


  function stop_paypal_checkout($orders_id, $payment_id) {
    $_SESSION['paypal_payment_recovery'] = array('orders_id' => (int)$orders_id, 'payment_id' => $payment_id);
    $_SESSION['paypal_payment_error'] = 'PAYMENT_RECONCILIATION_REQUIRED';
    $this->record_paypal_recovery($orders_id, $payment_id);
    if ($this->paypal_order_locks !== null) {
      $this->release_paypal_order_locks();
    }
    xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
    exit;
  }


  // BOF - PayPal webhook event history and retry
  // Return the history id, false on a failed write, or -1 if the expected status changed.
  function update_order($comment, $orders_status, $orders_id, $notified = 0, $together = false, $expected_status = null) {
    $orders_id = (int)$orders_id;
    $orders_status = (int)$orders_status;
    $previous_status = $expected_status;
    if ($together && $previous_status === null) {
      $query = @xtc_db_query("SELECT orders_status FROM ".TABLE_ORDERS." WHERE orders_id = '".$orders_id."'", 'db_link', $info);
      if ($query === false || !($current = xtc_db_fetch_array($query))) {
        return false;
      }
      $previous_status = (int)$current['orders_status'];
    }

    $saved = @xtc_db_query("UPDATE ".TABLE_ORDERS."
                             SET orders_status = '".$orders_status."', last_modified = NOW()
                           WHERE orders_id = '".$orders_id."'".
                           ($previous_status === null ? '' : " AND orders_status = '".(int)$previous_status."'"), 'db_link', $info);
    if ($saved !== false) {
      if ($previous_status !== null && (int)$previous_status !== $orders_status && (int)$info['affected_rows'] === 0) {
        return -1;
      }
      $history_id = $this->add_order_history($comment, $orders_id, $notified, $orders_status);
      if ($history_id !== false) {
        return $history_id;
      }
      if ($together && (int)$previous_status !== $orders_status) {
        // On MyISAM there is no transaction. Restore only while the intended status is current.
        @xtc_db_query("UPDATE ".TABLE_ORDERS."
                         SET orders_status = '".(int)$previous_status."'
                       WHERE orders_id = '".$orders_id."' AND orders_status = '".$orders_status."'", 'db_link', $restore_info);
      }
    }

    $this->LoggingManager->log('ERROR', 'Order status not saved', array('orders_id' => $orders_id, 'orders_status' => $orders_status));
    return false;
  }


  // Use the status in the order row, optionally only while the expected status is still current.
  function add_order_history($comment, $orders_id, $notified = 0, $expected_status = null) {
    $saved = @xtc_db_query("INSERT INTO ".TABLE_ORDERS_STATUS_HISTORY."
                         (orders_id, orders_status_id, date_added, customer_notified, comments)
                   SELECT orders_id, orders_status, NOW(), '".(int)$notified."', '".xtc_db_input((string)$comment)."'
                     FROM ".TABLE_ORDERS."
                    WHERE orders_id = '".(int)$orders_id."'".
                    ($expected_status === null ? '' : " AND orders_status = '".(int)$expected_status."'"), 'db_link', $info);

    if ($saved === false || (int)$info['insert_id'] < 1) {
      $this->LoggingManager->log('ERROR', 'Order history not saved', array('orders_id' => (int)$orders_id));
      return false;
    }
    return (int)$info['insert_id'];
  }


  function lock_paypal_order($orders_id) {
    global $db_link;

    $name = $this->paypal_order_lock_name($orders_id);
    $query = @xtc_db_query("SELECT GET_LOCK('".$name."', 10) AS acquired", 'db_link', $info);
    $lock = ($query !== false ? xtc_db_fetch_array($query) : false);
    if (!is_array($lock) || (int)$lock['acquired'] !== 1) {
      return false;
    }

    if ($this->paypal_order_locks === null) {
      $this->paypal_order_locks = array();
      register_shutdown_function(array($this, 'release_paypal_order_locks'));
    }
    $this->paypal_order_locks[$name][] = array($db_link, $this->paypal_order_lock_thread_id($db_link));
    return true;
  }


  function unlock_paypal_order($orders_id) {
    $name = $this->paypal_order_lock_name($orders_id);
    if (empty($this->paypal_order_locks[$name])) {
      return;
    }

    $connection = end($this->paypal_order_locks[$name]);
    if ($this->release_paypal_order_lock($name, $connection)) {
      array_pop($this->paypal_order_locks[$name]);
    }
  }


  function release_paypal_order_locks() {
    foreach ($this->paypal_order_locks as $name => $connections) {
      foreach ($connections as $connection) {
        $this->release_paypal_order_lock($name, $connection);
      }
    }
    $this->paypal_order_locks = array();
  }


  function release_paypal_order_lock($name, $connection) {
    list($link, $thread_id) = $connection;
    if ($thread_id === 0 || $thread_id !== $this->paypal_order_lock_thread_id($link)) {
      return true;
    }

    $sql = "SELECT RELEASE_LOCK('".$name."')";
    try {
      return ($link instanceof mysqli ? @mysqli_query($link, $sql) : @mysql_query($sql, $link)) !== false;
    } catch (Exception $ex) {
      return false;
    }
  }


  function paypal_order_lock_thread_id($link) {
    if ($link instanceof mysqli) {
      try {
        return (int)@mysqli_thread_id($link);
      } catch (Error $ex) {
        // A closed mysqli connection can still be an object during shutdown.
        return 0;
      }
    }
    return is_resource($link) && function_exists('mysql_thread_id') ? (int)@mysql_thread_id($link) : 0;
  }


  function paypal_order_lock_name($orders_id) {
    return 'MODppwh_'.md5(DB_DATABASE.'|'.TABLE_ORDERS).'_'.(int)$orders_id;
  }


  function webhook_event_table() {
    @xtc_db_query("CREATE TABLE IF NOT EXISTS ".TABLE_PAYPAL_WEBHOOK_EVENT." (
                   event_id varchar(128) NOT NULL,
                   orders_id int(11) NOT NULL,
                   orders_status_history_id int(11) NOT NULL,
                   date_added datetime NOT NULL,
                   create_time bigint(20) DEFAULT NULL,
                   last_entry int(11) NOT NULL DEFAULT 0,
                   write_after int(11) NOT NULL DEFAULT -1,
                   orders_status int(11) NOT NULL DEFAULT -1,
                   notified tinyint(1) NOT NULL DEFAULT 0,
                   summary text,
                   PRIMARY KEY (event_id),
                   KEY idx_date_added (date_added),
                   KEY idx_orders_id (orders_id)
                 )", 'db_link', $info);

    if (!$this->ensure_paypal_columns(TABLE_PAYPAL_WEBHOOK_EVENT, array(
      'create_time' => 'bigint(20) DEFAULT NULL',
      'last_entry' => 'int(11) NOT NULL DEFAULT 0',
      'write_after' => 'int(11) NOT NULL DEFAULT -1',
      'orders_status' => 'int(11) NOT NULL DEFAULT -1',
      'notified' => 'tinyint(1) NOT NULL DEFAULT 0',
      'summary' => 'text'
    ))) {
      return false;
    }
    $index = "SHOW INDEX FROM ".TABLE_PAYPAL_WEBHOOK_EVENT." WHERE Key_name = 'idx_orders_id'";
    $query = @xtc_db_query($index, 'db_link', $info);
    if ($query === false) {
      return false;
    }
    if (xtc_db_num_rows($query) > 0
        || @xtc_db_query("ALTER TABLE ".TABLE_PAYPAL_WEBHOOK_EVENT." ADD KEY idx_orders_id (orders_id)", 'db_link', $info) !== false)
    {
      return true;
    }
    $query = @xtc_db_query($index, 'db_link', $info);
    return $query !== false && xtc_db_num_rows($query) > 0;
  }


  function ensure_paypal_columns($table, $columns) {
    $query = @xtc_db_query("SHOW COLUMNS FROM ".$table, 'db_link', $info);
    if ($query === false) {
      return false;
    }
    while ($column = xtc_db_fetch_array($query)) {
      unset($columns[$column['Field']]);
    }
    foreach ($columns as $name => $definition) {
      if (@xtc_db_query("ALTER TABLE ".$table." ADD ".$name." ".$definition, 'db_link', $info) === false) {
        $check = @xtc_db_query("SHOW COLUMNS FROM ".$table." WHERE Field = '".$name."'", 'db_link', $info);
        if ($check === false || xtc_db_num_rows($check) < 1) {
          return false;
        }
      }
    }
    return true;
  }


  function ensure_paypal_send_order() {
    return $this->ensure_paypal_columns(TABLE_PAYPAL_PAYMENT, array('send_order' => 'int(1) NOT NULL DEFAULT 0'));
  }
  // EOF - PayPal webhook event history and retry


  function remove_order($orders_id) {
    $check_query = xtc_db_query("SELECT * 
                                   FROM ".TABLE_ORDERS." 
                                  WHERE orders_id = '".(int)$orders_id."'");
    if (xtc_db_num_rows($check_query) > 0) {
      $check = xtc_db_fetch_array($check_query);
      if ($_SESSION['customer_id'] == $check['customers_id']) {
        if ($this->get_config('PAYPAL_REMOVE_ORDER_TMP') == '1') {
          require_once(DIR_FS_INC.'xtc_remove_order.inc.php');
          xtc_remove_order((int)$orders_id, ((STOCK_LIMITED == 'true') ? 'on' : false), true, true);
          $this->LoggingManager->log('INFO', 'Remove Order ID: '.$orders_id);
        } else {
          require_once(DIR_FS_INC.'xtc_restock_order.inc.php');
          require_once(DIR_FS_INC.'xtc_revert_order_bookings.inc.php');
          if (xtc_revert_order_bookings((int)$orders_id) === false) {
            return;
          }
          xtc_restock_order((int)$orders_id, true);
          $this->LoggingManager->log('INFO', 'Restock Order ID: '.$orders_id);
        }
      }
    }
  }


  function order_requires_shipping($order = null) {
    $content_type = (is_object($order) && isset($order->content_type)) ? $order->content_type : '';
    if ($content_type == '' && isset($_SESSION['cart']) && is_object($_SESSION['cart'])) {
      $content_type = $_SESSION['cart']->get_content_type();
    }

    return (!in_array($content_type, array('virtual', 'virtual_weight'), true)
            && (!isset($_SESSION['cart']) || !is_object($_SESSION['cart']) || $_SESSION['cart']->count_contents_virtual() != 0));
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

    if (xtc_not_null(MODULE_ORDER_TOTAL_INSTALLED)) {
      require_once (DIR_WS_CLASSES . 'order_total.php');
      $order_total_modules = new order_total();
      $order_total_modules->pre_confirmation_check();
      $order_total_modules->process();
    }
    
    return $order;
  }
  
  
  function install() {
    require_once(DIR_FS_INC . 'security_module_schema.inc.php');
    security_update_require_module('paypal', true);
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
    security_update_require_module('paypal', false);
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
    

    $this->webhook_event_table();
  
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
    
    // reset zones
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
    foreach ($fixed_zones_modules_array as $zones_modules) {
      xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                       SET configuration_value = ''
                     WHERE configuration_key = 'MODULE_PAYMENT_".strtoupper($zones_modules)."_ZONE'");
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
    
    // unlink association files
    if (is_file(DIR_FS_EXTERNAL.'paypal/templates/apple-developer-merchantid-domain-association.live')) {
      unlink(DIR_FS_EXTERNAL.'paypal/templates/apple-developer-merchantid-domain-association.live');
    }
    if (is_file(DIR_FS_EXTERNAL.'paypal/templates/apple-developer-merchantid-domain-association.sandbox')) {
      unlink(DIR_FS_EXTERNAL.'paypal/templates/apple-developer-merchantid-domain-association.sandbox');
    }
    
  }

}
