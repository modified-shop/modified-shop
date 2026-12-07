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
require_once(DIR_FS_EXTERNAL.'klarna/classes/KlarnaAutoload.php');


class KlarnaPaymentBase extends KlarnaAutoload {

  var $code;
  var $title;
  var $info;
  var $description;
  var $extended_description;
  var $sort_order;
  var $enabled;
  var $order_status;
  var $_check;

  var $klarna_version;

  function __construct() {

  }


  function init() {    
    $this->klarna_version = '1.21';
    
    $this->title = defined('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_TITLE') ? constant('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_TITLE') : '';
    $this->description = defined('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_DESCRIPTION') ? constant('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_DESCRIPTION') : '';
    $this->sort_order = ((defined('MODULE_PAYMENT_'.strtoupper($this->code).'_SORT_ORDER')) ? constant('MODULE_PAYMENT_'.strtoupper($this->code).'_SORT_ORDER') : '');
    $this->enabled = ((defined('MODULE_PAYMENT_'.strtoupper($this->code).'_STATUS') && constant('MODULE_PAYMENT_'.strtoupper($this->code).'_STATUS') == 'True') ? true : false);
    $this->info = defined('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_INFO') ? constant('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_INFO') : '';
    $this->extended_description = defined('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_VERSION') ? constant('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_VERSION').$this->klarna_version : '';
    
    if ($this->check() > 0) {
      $this->order_status = DEFAULT_ORDERS_STATUS_ID;
      if ((int) constant('MODULE_PAYMENT_'.strtoupper($this->code).'_ORDER_STATUS_ID') > 0) {
        $this->order_status = constant('MODULE_PAYMENT_'.strtoupper($this->code).'_ORDER_STATUS_ID');
      }
    }
    
    KlarnaAutoload::register();
  }


  function update_status() {
    global $order, $PHP_SELF;
    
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
    
    if (isset($_SESSION['klarna'])) {
      if ($_SESSION['klarna']['sendto'] != $_SESSION['sendto']
          || $_SESSION['klarna']['sendto_id'] != $this->get_country_id($_SESSION['sendto'])
          || $_SESSION['klarna']['billto'] != $_SESSION['billto']
          || $_SESSION['klarna']['billto_id'] != $this->get_country_id($_SESSION['billto'])
          || ($_SESSION['klarna']['time_created'] + 3600) < time()
          || (isset($_SESSION['klarna']['currency']) && $_SESSION['klarna']['currency'] !== $_SESSION['currency'])
          )
      {
        unset($_SESSION['klarna']);
      }
    }
    
    if (!defined('RUN_MODE_ADMIN') 
        && !isset($_SESSION['klarna'])
        && strpos(basename($PHP_SELF), 'checkout') !== false
        && basename($PHP_SELF) != FILENAME_CHECKOUT_SUCCESS
        )
    {
      $this->getKlarnaSession();
    }
        
    if ($this->enabled == true
        && isset($_SESSION['klarna'])
        && array_key_exists('methods', $_SESSION['klarna'])
        && is_array($_SESSION['klarna']['methods'])
        )
    {
      $this->enabled = false;
      foreach ($_SESSION['klarna']['methods'] as $methods) {
        if ($this->klarna_code == $methods['identifier']) {
          $this->enabled = true;
          break;
        }
      }
      if ($this->enabled === false) {
        $this->logger->log('klarna', 'not available: '.$this->klarna_code, array('methods' => $_SESSION['klarna']['methods']));
      }
    } else {
      $this->enabled = false;
    }

    if ($this->enabled == true
        && isset($_SESSION['klarna'])
        && array_key_exists($this->klarna_code, $_SESSION['klarna'])
        && array_key_exists('show_form', $_SESSION['klarna'][$this->klarna_code])
        && $_SESSION['klarna'][$this->klarna_code]['show_form'] == 'false'
        )
    {
      $this->enabled = false;
    }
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
    if (isset($_SESSION['klarna'])) {
      $this->updateKlarnaSession($_SESSION['klarna']['session_id']);
    }
    return false;
  }


  function confirmation() {
    return false;
  }


  function process_button() {
    if (isset($_SESSION['klarna'])) {
      $order_array = $this->getOrderData();
      
      $js = '
        <script>
          var klarna_'.$this->klarna_code.'_result = false;
          
          window.klarnaAsyncCallback = function () {
            Klarna.Payments.init({
              client_token: "'.$_SESSION['klarna']['client_token'].'"
            });
          }
        
          window.onload = function() {
            $("#checkout_confirmation").on("submit", function(event) {
              if (klarna_'.$this->klarna_code.'_result == false) {
                event.preventDefault();
                
                Klarna.Payments.authorize({ 
                  payment_method_category: "'.$this->klarna_code.'", 
                  auto_finalize: false
                }, {
                  billing_address: 
                    '.json_encode($order_array['billing_address'], JSON_HEX_TAG | JSON_HEX_AMP).'
                  ,
                  shipping_address:
                    '.json_encode($order_array['shipping_address'], JSON_HEX_TAG | JSON_HEX_AMP).'
                  
                }, function(result) {
                  if (result.approved !== undefined
                      && result.approved === true
                      )
                  {
                    if (result.finalize_required === true) {
                      Klarna.Payments.finalize({
                        payment_method_category: "'.$this->klarna_code.'"
                      },
                      function(finalresult) {
                        $("#checkout_confirmation").append(\'<input type="hidden" name="klarna['.$this->klarna_code.'][payment_method]" value="'.$this->klarna_code.'">\');
                        $.each(finalresult, function (key, val) {
                          $("#checkout_confirmation").append(\'<input type="hidden" name="klarna['.$this->klarna_code.'][\'+key+\']" value="\'+val+\'">\');
                        });
                      
                        if (finalresult.authorization_token !== undefined) {
                          klarna_'.$this->klarna_code.'_result = true;
                          $("#checkout_confirmation").submit();
                        } else {
                          $(location).attr("href", "'.xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL').'");
                        }
                      });
                    } else {
                      $("#checkout_confirmation").append(\'<input type="hidden" name="klarna['.$this->klarna_code.'][payment_method]" value="'.$this->klarna_code.'">\');
                      $.each(result, function (key, val) {
                        $("#checkout_confirmation").append(\'<input type="hidden" name="klarna['.$this->klarna_code.'][\'+key+\']" value="\'+val+\'">\');
                      });
                      
                      klarna_'.$this->klarna_code.'_result = true;
                      $("#checkout_confirmation").submit();
                    }
                  } else {
                    $(location).attr("href", "'.xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL').'");
                  }
               });
              }
            });
          }
        </script>
        <script src="https://x.klarnacdn.net/kp/lib/v1/api.js" async></script>';
      
      return $js;
    }
  }


  function before_process() {
    global $order;

    if (isset($_POST['klarna']) && is_array($_POST['klarna'])) {
      // Only accept form data for the selected Klarna payment category.
      if (!isset($_SESSION['klarna']) || !is_array($_SESSION['klarna'])) {
        $_SESSION['klarna'] = array();
      }
      if (isset($_POST['klarna'][$this->klarna_code]) && is_array($_POST['klarna'][$this->klarna_code])) {
        $_SESSION['klarna'][$this->klarna_code] = $_POST['klarna'][$this->klarna_code];
      }
    }
    
    $authorization_token = ((isset($_SESSION['klarna'][$this->klarna_code]['authorization_token']))
                            ? $_SESSION['klarna'][$this->klarna_code]['authorization_token'] : null);
    if (!is_string($authorization_token) || !preg_match('/\A[A-Za-z0-9_-]{8,256}\z/', $authorization_token)
        || (isset($_SESSION['klarna']['currency']) && $_SESSION['klarna']['currency'] !== $_SESSION['currency'])) {
      unset($_SESSION['klarna'], $_SESSION['klarna_notify_token']);
      xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
      return;
    }

    try {
      $order_data = $this->getOrderData();
      if (!isset($order_data['merchant_urls']['notification'])) {
        throw new RuntimeException('Klarna notification token could not be generated');
      }
      $orders = new Klarna\Rest\Payments\Orders($this->connector, $authorization_token);
      $data = $orders->create($order_data);
      if (!isset($data['order_id']) || !is_string($data['order_id']) || $data['order_id'] === '') {
        throw new RuntimeException('Klarna did not return an order ID');
      }

      $fraud_status = ((isset($data['fraud_status']) && is_string($data['fraud_status']))
                       ? strtoupper($data['fraud_status']) : '');
      if (!in_array($fraud_status, array('ACCEPTED', 'REJECTED'), true)) {
        $fraud_status = 'PENDING';
      }
      $_SESSION['klarna']['order_id'] = $data['order_id'];
      $_SESSION['klarna']['fraud_status'] = $fraud_status;
      // Preserve the core status choice for normally accepted orders. The waiting/rejected
      // state must be visible from the first order write, even if capture cannot be scheduled yet.
      if ($fraud_status !== 'ACCEPTED' || ($this->capture_enabled() && !$this->fraud_schema_ready())) {
        $order->info['order_status'] = $this->get_initial_fraud_order_status($fraud_status);
      }
    } catch (Exception $e) {
      $this->logger->log('klarna', __FUNCTION__.': '.$e->getMessage());
      
      unset($_SESSION['klarna'], $_SESSION['klarna_notify_token']);
      xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
    }
    
    return false;
  }


  function before_send_order() {
    return false;
  }


  function after_process() {
    global $insert_id;

    $oID = (int)$insert_id;
    $order_status = $this->get_orders_status($oID);
    if (!isset($_SESSION['klarna']['order_id'])) {
      if ($order_status > 0 && $order_status != $this->order_status) {
        $this->update_order('', $this->order_status, $oID);
      }
      return;
    }

    $order_id = $_SESSION['klarna']['order_id'];
    $fraud_status = ((isset($_SESSION['klarna']['fraud_status'])) ? $_SESSION['klarna']['fraud_status'] : 'PENDING');
    $notify_token = ((isset($_SESSION['klarna_notify_token'])) ? $_SESSION['klarna_notify_token'] : '');
    $capture = ($fraud_status === 'ACCEPTED' && $this->capture_enabled());
    unset($_SESSION['klarna'], $_SESSION['klarna_notify_token']);

    if ($order_status < 1 || !$this->fraud_table_exists()) {
      $this->logger->log('klarna', 'The Klarna payment table or shop order is missing', array('orders_id' => $oID));
      return;
    }

    $columns_ready = $this->fraud_schema_ready();
    $state_query = xtc_db_query("SELECT klarna_order_id".(($columns_ready) ? ", fraud_status" : "")."
                                   FROM ".TABLE_KLARNA_PAYMENTS."
                                  WHERE orders_id = '".$oID."'");
    $state = xtc_db_fetch_array($state_query);
    $target_status = $this->get_initial_fraud_order_status($fraud_status);

    if (!is_array($state)) {
      // Finish the local status before making the Klarna row visible to the callback.
      if ($target_status != $order_status) {
        $this->change_new_orders_status($oID, $order_status, $target_status, '');
      }
      $state = array('orders_id' => $oID, 'klarna_order_id' => $order_id);
      if ($columns_ready) {
        $state['fraud_status'] = (($capture) ? 'CAPTURE_PENDING' : $fraud_status);
        $state['notify_token'] = $notify_token;
        $state['payment_method'] = ((isset($this->klarna_code)) ? $this->klarna_code : '');
      }
      if (!xtc_db_perform(TABLE_KLARNA_PAYMENTS, $state)) {
        return;
      }

      $comment = 'Klarna Order: '.$order_id.', fraud status: '.$fraud_status;
      if (!$columns_ready) {
        $comment .= ', payment review required. Apply the Klarna database update.';
        $this->logger->log('klarna', 'Klarna fraud schema is missing', array('orders_id' => $oID));
      }
      $this->insert_status_history($oID, $this->get_orders_status($oID), $comment);
    }

    if ($state['klarna_order_id'] !== $order_id) {
      return;
    }
    $this->updateMerchantReference($order_id, $oID, '');
    if ($this->code === 'klarna_checkout') {
      $result = $this->acknowledgeOrder($order_id);
      if ($result != '') {
        $this->insert_status_history($oID, $this->get_orders_status($oID), $result);
      }
    }

    // Only an order already accepted at creation reaches auto-capture from checkout.
    // Previously pending orders are handled by the callback or the admin order page.
    if ($capture && $columns_ready && $state['fraud_status'] === 'CAPTURE_PENDING') {
      $this->captureIfDue($oID, $order_id, $target_status, true);
    }
  }


  function success() {
    return false;
  }


	function get_error() {
		$error = false;
		if (isset($_GET['payment_error']) && $_GET['payment_error'] != '') {
			$error = array('title' => constant('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_ERROR_HEADING'),
			               'error' => decode_utf8(decode_htmlentities(constant('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_ERROR_MESSAGE')))
			               );
		}
		
		return $error;
	}


  function check() {
    if (!isset ($this->_check)) {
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


  function checkout_button() {  
    if ($this->enabled === true
        && $_SESSION['cart']->show_total() > 0
        && (!isset($_SESSION['allow_checkout']) || $_SESSION['allow_checkout'] == 'true')
        ) 
    {
      $unallowed_modules = explode(',', $_SESSION['customers_status']['customers_status_payment_unallowed']);
      if (!in_array($this->code, $unallowed_modules)) {
        $image = ((is_file(DIR_FS_CATALOG.DIR_WS_ICONS.'klarna_'.strtolower($_SESSION['language_code']).'.gif')) ? 'klarna_'.strtolower($_SESSION['language_code']).'.gif' : 'klarna_de.gif');
        $image = xtc_image_button(DIR_WS_ICONS.$image, '', 'id="klarnacartbutton"');
        $checkout_button = '<a href="'.xtc_href_link('checkout_klarna.php', '', 'SSL').'">'.$image.'</a>';

        return $checkout_button;
      }
    }
  }


  function get_method() {
    foreach ($_SESSION['klarna']['methods'] as $methods) {
      if ($this->klarna_code == $methods['identifier']) {
        return $methods;
        break;
      }
    }
  }


  function get_klarna_order($oID) {
    $check_query = xtc_db_query("SELECT klarna_order_id
                                   FROM ".TABLE_KLARNA_PAYMENTS."
                                  WHERE orders_id = '".(int)$oID."'");
    if (xtc_db_num_rows($check_query)) {
      $check = xtc_db_fetch_array($check_query);
      return $check['klarna_order_id'];
    }
  }


  function get_order() {
    global $order;
    
    $order_backup = $order;
    
    if (isset($_SESSION['shipping'])) {
      if (!class_exists('shipping')) {
        require_once (DIR_WS_CLASSES . 'shipping.php');
      }
      $shipping_modules = new shipping($_SESSION['shipping']);
    }
    
    if (!class_exists('order')) {
      require_once (DIR_WS_CLASSES . 'order.php');
    }
    $order = new order();
    
    if (!isset($order->delivery['country']['iso_code_2']) 
        || $order->delivery['country']['iso_code_2'] == ''
        )
    {
      $delivery_zone_query = xtc_db_query("SELECT *
                                             FROM ".TABLE_COUNTRIES."
                                            WHERE countries_id = '".(int)((isset($_SESSION['customer_country_id'])) ? $_SESSION['customer_country_id'] : STORE_COUNTRY)."'");
      $delivery_zone = xtc_db_fetch_array($delivery_zone_query);

      $order->delivery['country'] = array(
        'id' => $delivery_zone['countries_id'],
        'title' => $delivery_zone['countries_name'],
        'iso_code_2' => $delivery_zone['countries_iso_code_2'],
      );
      $order->delivery['country_id'] = $delivery_zone['countries_id'];
      $order->delivery['zone_id'] = 0;
    }

    if (!class_exists('order_total')) {
      require_once (DIR_WS_CLASSES . 'order_total.php');
    }
    $order_total_modules = new order_total();
    $order->totals = $order_total_modules->process();
    
    $result = $order;
    $order = $order_backup;
    
    return $result;
  }


  function update_order($comment, $orders_status, $orders_id) {
    $order_history_data = array(
      'orders_id' => (int)$orders_id,
      'orders_status_id' => (int)$orders_status,
      'date_added' => 'now()',
      'customer_notified' => '0',
      'comments' => $comment,
    );
    xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $order_history_data);
    
    xtc_db_query("UPDATE ".TABLE_ORDERS."
                     SET orders_status = '".(int)$orders_status."', 
                         last_modified = now() 
                   WHERE orders_id = '".(int)$orders_id."'");
  }


  public static function fraud_table_exists() {
    static $exists = null;
    if ($exists === null) {
      $query = xtc_db_query("SELECT TABLE_NAME
                              FROM information_schema.TABLES
                             WHERE TABLE_SCHEMA = DATABASE()
                               AND TABLE_NAME = '".xtc_db_input(TABLE_KLARNA_PAYMENTS)."'");
      $exists = (xtc_db_num_rows($query) === 1);
    }
    return $exists;
  }


  public static function fraud_schema_ready() {
    static $ready = null;
    if ($ready === null) {
      $query = xtc_db_query("SELECT COLUMN_NAME
                              FROM information_schema.COLUMNS
                             WHERE TABLE_SCHEMA = DATABASE()
                               AND TABLE_NAME = '".xtc_db_input(TABLE_KLARNA_PAYMENTS)."'
                               AND COLUMN_NAME IN ('fraud_status', 'notify_token', 'payment_method')");
      $ready = (xtc_db_num_rows($query) === 3);
    }
    return $ready;
  }


  function get_pending_status_id() {
    if (defined('MODULE_PAYMENT_KLARNA_PENDING_STATUS_ID') && (int)MODULE_PAYMENT_KLARNA_PENDING_STATUS_ID > 0) {
      return (int)MODULE_PAYMENT_KLARNA_PENDING_STATUS_ID;
    }
    return (int)DEFAULT_ORDERS_STATUS_ID;
  }


  function get_rejected_status_id() {
    return ((defined('MODULE_PAYMENT_KLARNA_REJECTED_STATUS_ID')) ? (int)MODULE_PAYMENT_KLARNA_REJECTED_STATUS_ID : 0);
  }


  function get_initial_fraud_order_status($fraud_status) {
    if ($fraud_status === 'ACCEPTED' && (!$this->capture_enabled() || $this->fraud_schema_ready())) {
      return ((isset($this->order_status) && (int)$this->order_status > 0) ? (int)$this->order_status : (int)DEFAULT_ORDERS_STATUS_ID);
    }
    if ($fraud_status === 'REJECTED' && $this->get_rejected_status_id() > 0) {
      return $this->get_rejected_status_id();
    }
    return $this->get_pending_status_id();
  }


  public static function fraud_payment_module($code) {
    return in_array($code, array('klarna_paylater', 'klarna_payovertime', 'klarna_directdebit',
                                 'klarna_directbanktransfer', 'klarna_paynow'), true);
  }


  function get_fraud_notification_url() {
    if (!isset($_SESSION['klarna_notify_token'])) {
      try {
        // BOF - compatibility with PHP 5.6 in shop version 2.0.6.0
        if (function_exists('random_bytes')) {
          $bytes = random_bytes(16);
        } elseif (function_exists('openssl_random_pseudo_bytes')) {
          $bytes = openssl_random_pseudo_bytes(16, $strong);
          if ($strong !== true) {
            return false;
          }
        } else {
          return false;
        }
        // EOF - compatibility with PHP 5.6 in shop version 2.0.6.0
      } catch (Exception $e) {
        return false;
      }
      if (!is_string($bytes) || strlen($bytes) !== 16) {
        return false;
      }
      $_SESSION['klarna_notify_token'] = bin2hex($bytes);
    }

    return xtc_href_link('callback/klarna/fraud_notification.php',
                         'token='.$_SESSION['klarna_notify_token'], 'SSL', false);
  }


  function parse_gender($language_code, $gender) {
    $gender_array = array(
      'de' => array(
        'Herr' => 'm',
        'Frau' => 'f',
      ),
      'en' => array(
        'Mr' => 'm',
        'Ms' => 'f',
        'Mrs' => 'fr',
        'Miss' => 'fs',
      ),
    );
    
    if (isset($gender_array[$language_code][$gender])) {
      return $gender_array[$language_code][$gender];
    }
    
    $gender_array[$language_code] = array_flip($gender_array[$language_code]);
    if (isset($gender_array[$language_code][$gender])) {
      return $gender_array[$language_code][$gender];
    }
  }


  function get_country_id($address_id) {
    $address_query = xtc_db_query("SELECT entry_country_id
                                     FROM ".TABLE_ADDRESS_BOOK."
                                    WHERE address_book_id = '".(int)$address_id."'");
    $address = xtc_db_fetch_array($address_query);
    
    return ((is_array($address)) ? $address['entry_country_id'] : 0);
  }


  function xtcAddTax($price, $tax) {
    $price += $price / 100 * $tax;
    return $price;
  }
  
  
  function format_amount($amount) {
    global $xtPrice;

    $amount = round($amount, 2);
    $amount = $amount * 100;
    
    return round($amount);
  }


  function install() {
    require_once(DIR_FS_INC . 'security_module_schema.inc.php');
    security_update_require_module('klarna', true);
    xtc_db_query("CREATE TABLE IF NOT EXISTS `".TABLE_KLARNA_PAYMENTS."` (
                    `orders_id` int(11) NOT NULL,
                    `klarna_order_id` varchar(256) NOT NULL,
                    `fraud_status` varchar(16) NOT NULL DEFAULT '',
                    `notify_token` varchar(64) NOT NULL DEFAULT '',
                    `payment_method` varchar(32) NOT NULL DEFAULT '',
                    PRIMARY KEY (`orders_id`),
                    KEY `idx_klarna_order_id` (`klarna_order_id`)
                  )");
    security_update_require_module('klarna', false);
    xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION." (configuration_key, configuration_value, configuration_group_id, sort_order, set_function, date_added) VALUES ('MODULE_PAYMENT_".strtoupper($this->code)."_STATUS', 'True', '6', '1', 'xtc_cfg_select_option(array(\'True\', \'False\'), ', now());");
    xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION." (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_PAYMENT_".strtoupper($this->code)."_ALLOWED', '',   '6', '0', now())");
    xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION." (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_PAYMENT_".strtoupper($this->code)."_SORT_ORDER', '0', '6', '0', now())");
    xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION." (configuration_key, configuration_value, configuration_group_id, sort_order, use_function, set_function, date_added) VALUES ('MODULE_PAYMENT_".strtoupper($this->code)."_ZONE', '0',  '6', '2', 'xtc_get_zone_class_title', 'xtc_cfg_pull_down_zone_classes(', now())");
    xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION." (configuration_key, configuration_value, configuration_group_id, sort_order, set_function, use_function, date_added) VALUES ('MODULE_PAYMENT_".strtoupper($this->code)."_ORDER_STATUS_ID', '0', '6', '0', 'xtc_cfg_pull_down_order_statuses(', 'xtc_get_order_status_name', now())");
    xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION." (configuration_key, configuration_value, configuration_group_id, sort_order, set_function, date_added) VALUES ('MODULE_PAYMENT_".strtoupper($this->code)."_CAPTURE', 'True', '6', '1', 'xtc_cfg_select_option(array(\'True\', \'False\'), ', now());");

    if (!defined('MODULE_PAYMENT_KLARNA_MERCHANT_ID')) {
      xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION." (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_PAYMENT_KLARNA_MERCHANT_ID', '', '6', '0', now())");    
    }
    if (!defined('MODULE_PAYMENT_KLARNA_SHARED_SECRET')) {
      xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION." (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_PAYMENT_KLARNA_SHARED_SECRET', '', '6', '0', now())");    
    }
    if (!defined('MODULE_PAYMENT_KLARNA_MODE')) {
      xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION." (configuration_key, configuration_value, configuration_group_id, sort_order, set_function, date_added) VALUES ('MODULE_PAYMENT_KLARNA_MODE', 'SANDBOX', '6', '1', 'xtc_cfg_select_option(array(\'SANDBOX\', \'LIVE\'), ', now());");
    }
    if (!defined('MODULE_PAYMENT_KLARNA_AJAX_SECRET')) {
      xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION." (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_PAYMENT_KLARNA_AJAX_SECRET', '".md5(uniqid())."', '6', '0', now())");    
    }
    

    // New installations also create the two shared fraud status settings.
    foreach (array('MODULE_PAYMENT_KLARNA_PENDING_STATUS_ID', 'MODULE_PAYMENT_KLARNA_REJECTED_STATUS_ID') as $config_key) {
      xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION."
                    (configuration_key, configuration_value, configuration_group_id, sort_order, set_function, use_function, date_added)
                    SELECT '".$config_key."', '0', 6, 0, 'xtc_cfg_pull_down_order_statuses(', 'xtc_get_order_status_name', NOW()
                    FROM DUAL
                     WHERE NOT EXISTS (SELECT 1 FROM ".TABLE_CONFIGURATION." WHERE configuration_key = '".$config_key."')");
    }
    
    $address_book_query = xtc_db_query("SELECT * 
                                          FROM ".TABLE_ADDRESS_BOOK."
                                         LIMIT 1");
    $address_book = xtc_db_fetch_array($address_book_query);
    if (!isset($address_book['account_type'])) {
      xtc_db_query("ALTER TABLE ".TABLE_ADDRESS_BOOK." ADD `account_type` INT(1) DEFAULT '0' NOT NULL");
    }
  }


  function remove() {
    $check_query = xtc_db_query("SELECT configuration_key 
                                   FROM ".TABLE_CONFIGURATION." 
                                  WHERE configuration_key LIKE 'MODULE_PAYMENT_KLARNA%_STATUS'");
    if (xtc_db_num_rows($check_query) == 1) {			
      xtc_db_query("DROP TABLE IF EXISTS ".TABLE_KLARNA_PAYMENTS);
    }

    xtc_db_query("DELETE FROM ".TABLE_CONFIGURATION." 
                        WHERE configuration_key LIKE 'MODULE_PAYMENT_".strtoupper($this->code)."\_%'");
  }


  function keys() {
    return array (
      'MODULE_PAYMENT_'.strtoupper($this->code).'_STATUS', 
      'MODULE_PAYMENT_'.strtoupper($this->code).'_ALLOWED', 
      'MODULE_PAYMENT_'.strtoupper($this->code).'_ZONE',
      'MODULE_PAYMENT_KLARNA_MERCHANT_ID',
      'MODULE_PAYMENT_KLARNA_SHARED_SECRET',
      'MODULE_PAYMENT_KLARNA_MODE',
      'MODULE_PAYMENT_KLARNA_PENDING_STATUS_ID',
      'MODULE_PAYMENT_KLARNA_REJECTED_STATUS_ID',
      'MODULE_PAYMENT_'.strtoupper($this->code).'_ORDER_STATUS_ID', 
      'MODULE_PAYMENT_'.strtoupper($this->code).'_SORT_ORDER', 
      'MODULE_PAYMENT_'.strtoupper($this->code).'_CAPTURE',
    );
  }

}