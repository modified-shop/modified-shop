<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // fallbacks
  defined('DIR_FS_EXTERNAL') OR define('DIR_FS_EXTERNAL', DIR_FS_CATALOG.'includes/external/');
  defined('DIR_WS_EXTERNAL') OR define('DIR_WS_EXTERNAL', 'includes/external/');
  defined('DIR_FS_LOG') OR define('DIR_FS_LOG', DIR_FS_CATALOG.'log/');
  defined('DIR_WS_BASE') OR define('DIR_WS_BASE', '');
  defined('TEAMBANK_PENDING_TIMEOUT') OR define('TEAMBANK_PENDING_TIMEOUT', 24);
  // seconds a task run may hold a transaction before another run may take it over
  defined('TEAMBANK_CLAIM_TIMEOUT') OR define('TEAMBANK_CLAIM_TIMEOUT', 1800);
  
  // needed classes
  require_once(DIR_FS_EXTERNAL.'Teambank/autoload.php');
  require_once(DIR_FS_EXTERNAL.'Teambank/classes/TeambankStorage.php');
  
  //include needed functions
  require_once(DIR_FS_EXTERNAL.'GuzzleHttp/functions_include.php');
  require_once(DIR_FS_EXTERNAL.'GuzzleHttp/Promise/functions_include.php');
  require_once(DIR_FS_EXTERNAL.'GuzzleHttp/Psr7/functions_include.php');
  
  // language
  if (isset($_SESSION) && is_file(DIR_FS_EXTERNAL.'Teambank/lang/'.$_SESSION['language'].'.php')) {
    require_once(DIR_FS_EXTERNAL.'Teambank/lang/'.$_SESSION['language'].'.php');
  } else {
    require_once(DIR_FS_EXTERNAL.'Teambank/lang/english.php');
  }

  class TeambankPayment {

    var $code;
    var $version = '1.36';
    var $webshopId;
    var $token;
    var $secret;
    var $loglevel;
    
    var $ecCheckout;
    var $ecMerchant;
    var $ecTransactionApi;
    var $ecLogger;
    var $WebshopDetails;
    var $total_amount;
    var $authorized;
    var $preauthorized;
    var $settled;
    protected static $task_support_ready = false;
    
    function __construct() {}
    
    function init($class) {
      $this->code = $class;
      
      $this->webshopId = ((defined('MODULE_PAYMENT_'.strtoupper($this->code).'_SHOP_ID')) ? constant('MODULE_PAYMENT_'.strtoupper($this->code).'_SHOP_ID') : '');
      $this->token = ((defined('MODULE_PAYMENT_'.strtoupper($this->code).'_SHOP_TOKEN')) ? constant('MODULE_PAYMENT_'.strtoupper($this->code).'_SHOP_TOKEN') : '');
      $this->secret = ((defined('MODULE_PAYMENT_'.strtoupper($this->code).'_SHOP_SECRET')) ? constant('MODULE_PAYMENT_'.strtoupper($this->code).'_SHOP_SECRET') : '');
      $this->loglevel = ((defined('MODULE_PAYMENT_'.strtoupper($this->code).'_LOG_LEVEL')) ? constant('MODULE_PAYMENT_'.strtoupper($this->code).'_LOG_LEVEL') : 'error');
      
      $storage = new TeambankStorage();
      
      // mechant API
      $config = new \Teambank\EasyCreditApiV3\Configuration();
      $config->setHost('https://partner.easycredit-ratenkauf.de')
             ->setUsername($this->webshopId)
             ->setPassword($this->token)
             ->setAccessToken($this->secret);
      
      $LoggingManager = new LoggingManager(DIR_FS_LOG.'mod_teambank_transaction_%s_'.((defined('RUN_MODE_ADMIN')) ? 'admin_' : '').'%s.log', $class, strtolower($this->loglevel));
      $transactionApiInstance = new \Teambank\EasyCreditApiV3\Service\TransactionApi(
        new \Teambank\EasyCreditApiV3\Client($LoggingManager),
        $config
      );

      $this->ecMerchant = new \Teambank\EasyCreditApiV3\Integration\Merchant(
        $transactionApiInstance,
        $LoggingManager
      );

      // checkout API
      $config = new \Teambank\EasyCreditApiV3\Configuration();
      $config->setHost('https://ratenkauf.easycredit.de')
             ->setUsername($this->webshopId)
             ->setPassword($this->token)
             ->setAccessToken($this->secret);
      
      $transactionApiInstance = new \Teambank\EasyCreditApiV3\Service\TransactionApi(
        new \Teambank\EasyCreditApiV3\Client($LoggingManager),
        $config
      );
      $this->ecTransactionApi = $transactionApiInstance;
      
      $LoggingManager = new LoggingManager(DIR_FS_LOG.'mod_teambank_webshop_%s_'.((defined('RUN_MODE_ADMIN')) ? 'admin_' : '').'%s.log', $class, strtolower($this->loglevel));
      $webshopApiInstance = new \Teambank\EasyCreditApiV3\Service\WebshopApi(
        new \Teambank\EasyCreditApiV3\Client($LoggingManager),
        $config
      );
      
      $LoggingManager = new LoggingManager(DIR_FS_LOG.'mod_teambank_installment_%s_'.((defined('RUN_MODE_ADMIN')) ? 'admin_' : '').'%s.log', $class, strtolower($this->loglevel));
      $installmentplanApiInstance = new \Teambank\EasyCreditApiV3\Service\InstallmentplanApi(
        new \Teambank\EasyCreditApiV3\Client($LoggingManager),
        $config
      );

      $LoggingManager = new LoggingManager(DIR_FS_LOG.'mod_teambank_%s_'.((defined('RUN_MODE_ADMIN')) ? 'admin_' : '').'%s.log', $class, strtolower($this->loglevel));
      $this->ecLogger = $LoggingManager;
      $this->ecCheckout = new \Teambank\EasyCreditApiV3\Integration\Checkout(
        $webshopApiInstance,
        $transactionApiInstance,
        $installmentplanApiInstance,
        $storage,
        new \Teambank\EasyCreditApiV3\Integration\Util\AddressValidator(),
        new \Teambank\EasyCreditApiV3\Integration\Util\PrefixConverter(),
        $LoggingManager
      );
      
      if (!defined('RUN_MODE_ADMIN') && !defined('RUN_MODE_TASKS')) {
        // an error of the API must not stop the checkout, the client has logged it already
        try {
          $this->WebshopDetails = $this->ecCheckout->getWebshopDetails();
        } catch (\Exception $e) {
          $this->WebshopDetails = null;
          $this->enabled = false;
        }
      } else {
        $this->prepare_task_support();
      }
    }

    function custom() {
      global $messageStack;

      try {
        $this->ecCheckout->verifyCredentials($this->webshopId, $this->token, $this->secret);
      
        $messageStack->add_session(sprintf('%s credentials OK', $this->code), 'success');
      } catch (Exception $e) {
        $messageStack->add_session(sprintf('%s credentials invalid', $this->code));
      }
    }

    function javascript_validation() {
      return false;
    }
    
    function pre_confirmation_check() {
      
      if (isset($_GET['easycredit'])
          && $_GET['easycredit'] == 'true'
          )
      {
        $this->ecCheckout->restore();
        $TransactionInformation = $this->ecCheckout->loadTransaction();
        
        if ($TransactionInformation->getStatus() == \Teambank\EasyCreditApiV3\Model\TransactionInformation::STATUS_PREAUTHORIZED) {
          $TransactionSummary = $TransactionInformation->getDecision();
          
          $_SESSION['easycredit']['decision'] = array(
            'interest' => $TransactionSummary->getInterest(),
            'totalValue' => $TransactionSummary->getTotalValue(),
            'decisionOutcome' => $TransactionSummary->getDecisionOutcome(),
            'amortizationPlanText' => $TransactionSummary->getAmortizationPlanText(),
          );
          return true;
               
        } else {
          $this->payment_error_redirect();
        }
      }
      
      // load the selected shipping module
      require_once (DIR_WS_CLASSES . 'shipping.php');
      $shipping_modules = new shipping($_SESSION['shipping']);
      
      $this->payment_redirect();
    }

    function confirmation() {
      if (isset($_SESSION['easycredit']['decision'])
          && $_SESSION['easycredit']['decision']['amortizationPlanText'] != ''
          )
      {
        return array(
          'title' => $this->title,
          'fields' => array(
            array(
              'title' => $_SESSION['easycredit']['decision']['amortizationPlanText'],
            ),
          )
        );      
      }
      
      return false;                     
    }
  
    function process_button() {
      return false;
    }
  
    function before_process() {
      // a repeated run works with the transaction of its order, the session may hold a newer one;
      // only the module that started it can read it, easyCredit and easyInvoice have their own access
      $binding = (isset($_SESSION['tmp_oID'])
                  && isset($_SESSION['easycredit_order']['orders_id'])
                  && $_SESSION['easycredit_order']['orders_id'] == (int)$_SESSION['tmp_oID']
                  );
      $bound = ($binding === true
                && isset($_SESSION['easycredit_order']['code'])
                && $_SESSION['easycredit_order']['code'] == $this->code
                );
      $session_storage = ((isset($_SESSION['easycredit']['storage'])) ? $_SESSION['easycredit']['storage'] : array());
      if ($bound === true) {
        // the session keeps the active transaction until a status read selects the one of the order
        $_SESSION['easycredit']['storage'] = $_SESSION['easycredit_order']['storage'];
        $this->ecCheckout->restore();
        $_SESSION['easycredit']['storage'] = $session_storage;
      } else {
        // the order does not exist yet, its id goes to easyCredit with the authorization
        $this->ecCheckout->restore();
      }

      // a run that ended in the authorization left a bare order row, a repeated run cannot complete it;
      // a bound row was written by easyCredit or easyInvoice, whichever of them runs now
      $bare_order = false;
      if (isset($_SESSION['tmp_oID'])) {
        $bare_order = $this->find_bare_order($_SESSION['tmp_oID'], '', $binding);
      }
      // without the transaction of the row no status can end it
      if ($bare_order !== false && $bound !== true) {
        $this->keep_bare_order($bare_order);
      }

      try {
        $TransactionInformation = $this->read_transaction();
      } catch (Exception $e) {
        if ($bare_order !== false && $e instanceof \Teambank\EasyCreditApiV3\Integration\InitializationException) {
          // OPEN, DECLINED or EXPIRED end the attempt and the bare row with it, a missing token says nothing
          if (isset($_SESSION['easycredit_order']['storage']['token']) && $_SESSION['easycredit_order']['storage']['token'] != '') {
            $this->remove_bare_order($_SESSION['tmp_oID']);
          } else {
            $this->keep_bare_order($bare_order);
          }
        }
        // the transaction of a booked order has ended, a newer one in the session may still complete it, as on main
        if ($bound === true
            && $bare_order === false
            && $e instanceof \Teambank\EasyCreditApiV3\Integration\InitializationException
            && isset($session_storage['token'])
            && $session_storage['token'] != ''
            && (!isset($_SESSION['easycredit_order']['storage']['token']) || $session_storage['token'] != $_SESSION['easycredit_order']['storage']['token'])
            )
        {
          unset($_SESSION['easycredit_order']);

          return $this->before_process();
        }
        // without an answer a repeated run keeps its order for the next attempt, as main does
        if (isset($_SESSION['tmp_oID'])) {
          throw $e;
        }
        $this->payment_error_redirect();
      }
      if ($bare_order !== false) {
        $this->keep_bare_order($bare_order);
      }
      if ($bound === true) {
        $_SESSION['easycredit']['storage'] = $_SESSION['easycredit_order']['storage'];
      }
      // a repeated run may find the transaction authorized already
      $this->preauthorized = ($TransactionInformation->getStatus() == \Teambank\EasyCreditApiV3\Model\TransactionInformation::STATUS_PREAUTHORIZED);
      $this->authorized = ($TransactionInformation->getStatus() == \Teambank\EasyCreditApiV3\Model\TransactionInformation::STATUS_AUTHORIZED);
      
      return false;
    }

    function authorize_order($orders_id, $ident_key = '') {
      // checkout_process_order_insert: the outcome is settled before anything is booked for the order
      $this->settled = true;
      // no authorization for an order this attempt did not write
      if ($this->find_bare_order($orders_id, $ident_key) === false) {
        $this->abandon_attempt();
      }
      // a repeated run of this order needs its transaction, the payment page clears $_SESSION['easycredit']
      $_SESSION['easycredit_order'] = array(
        'orders_id' => (int)$orders_id,
        'code' => $this->code,
        'storage' => ((isset($_SESSION['easycredit']['storage'])) ? $_SESSION['easycredit']['storage'] : array()),
      );
      if ($this->authorized === true) {
        return;
      }

      $answer = $this->send_authorization($orders_id);
      $result = (($answer == 'refused') ? 'failed' : $this->poll_authorization($orders_id, ($answer == 'unclear')));
      if ($result == 'failed') {
        $this->remove_bare_order($orders_id);
        $this->payment_error_redirect();
      }
      // still open after the window, the order stays pending and the task decides
      $this->authorized = ($result == 'authorized');
    }

    function keep_bare_order($bare_order) {
      // the row keeps the number easyCredit may know, a new order would also skip the stock check
      $text = 'TEXT_'.strtoupper($this->code).'_CHECKOUT_ABORTED';
      $sql_data_array = array(
        'orders_id' => (int)$bare_order['orders_id'],
        'orders_status_id' => (int)$bare_order['orders_status'],
        'date_added' => 'now()',
        'customer_notified' => 0,
        'comments' => ((defined($text)) ? constant($text) : ''),
      );
      xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array);

      $this->abandon_attempt();
    }

    function abandon_attempt() {
      // the old key still finds the row of this attempt, the next attempt needs its own
      unset($_SESSION['tmp_oID'], $_SESSION['easycredit_order']);
      $_SESSION['payment_nonce'] = md5(uniqid((string)rand(), true));

      $this->payment_error_redirect();
    }

    function find_bare_order($orders_id, $ident_key = '', $any_module = false) {
      // a row of this customer and module without totals, nothing is booked for it yet
      if ((int)$orders_id < 1) {
        return false;
      }
      $check_query = xtc_db_query("SELECT o.orders_id,
                                          o.orders_status
                                     FROM ".TABLE_ORDERS." o
                                LEFT JOIN ".TABLE_ORDERS_TOTAL." ot
                                          ON ot.orders_id = o.orders_id
                                    WHERE o.orders_id = '".(int)$orders_id."'
                                      AND o.customers_id = '".(int)$_SESSION['customer_id']."'
                                      ".(($any_module !== true) ? "AND o.payment_method = '".xtc_db_input($this->code)."'" : "")."
                                      ".(($ident_key != '') ? "AND o.orders_ident_key = '".xtc_db_input($ident_key)."'" : "")."
                                      AND ot.orders_id IS NULL");
      return ((xtc_db_num_rows($check_query) > 0) ? xtc_db_fetch_array($check_query) : false);
    }

    function remove_bare_order($orders_id) {
      // nothing is booked for it yet, and the session must not lead a repeated run back to it
      require_once(DIR_FS_INC.'xtc_remove_order.inc.php');
      xtc_remove_order((int)$orders_id);
      unset($_SESSION['tmp_oID'], $_SESSION['easycredit_order']);
    }

    function send_authorization($orders_id) {
      // easyCredit shows the order id of the authorization as the order number
      try {
        $this->ecTransactionApi->apiPaymentV3TransactionTechnicalTransactionIdAuthorizationPostWithHttpInfo(
          $_SESSION['easycredit']['storage']['token'],
          new \Teambank\EasyCreditApiV3\Model\AuthorizationRequest(array('orderId' => (string)$orders_id))
        );
        return 'accepted';
      } catch (\Throwable $e) {
        try {
          $this->ecLogger->warning($e);
        } catch (\Throwable $log_error) {
          // an unwritable log must not stop the checkout between the order row and its bookings
        }
        // a 409 may mean the transaction is authorized or being authorized already
        $code = (($e instanceof \Teambank\EasyCreditApiV3\ApiException) ? (int)$e->getCode() : 0);
        return (($code >= 400 && $code < 500 && $code != 409) ? 'refused' : 'unclear');
      } finally {
        $this->keep_db_alive();
      }
    }

    function read_transaction() {
      // an answer may take the whole client timeout, the queries after it need a live link
      try {
        return $this->ecCheckout->loadTransaction();
      } finally {
        $this->keep_db_alive();
      }
    }

    function pause($microseconds) {
      // the database and the checkout lock get a query at least every 5 s
      while ($microseconds > 0) {
        $step = min($microseconds, 5000000);
        usleep($step);
        $microseconds -= $step;
        $this->keep_db_alive();
      }
    }

    function poll_authorization($orders_id, $retry) {
      // microseconds, the back-off grows by half a second per attempt
      $wait = 0;
      for ($i = 0; $i <= 10; $i ++) {
        $wait += $i * 500000;
        $this->pause($wait);

        try {
          $TransactionInformation = $this->read_transaction();
        } catch (\Teambank\EasyCreditApiV3\Integration\InitializationException $e) {
          // the SDK throws for DECLINED and EXPIRED instead of returning the status
          return 'failed';
        } catch (\Throwable $e) {
          // no answer is not a negative one, a still pending order goes to the task
          continue;
        }
        if ($TransactionInformation->getStatus() == \Teambank\EasyCreditApiV3\Model\TransactionInformation::STATUS_AUTHORIZED) {
          return 'authorized';
        }
        // after a lost answer the first request may never have arrived, the second answer cannot remove anything
        if ($retry === true && $i >= 3) {
          $retry = false;
          $this->send_authorization($orders_id);
        }
      }
      return 'pending';
    }
    
    function keep_db_alive() {
      // the polling may outlast wait_timeout, the bookings follow it and the order lock must hold
      static $reconnected = false;

      foreach (array('db_link', 'order_lock_link') as $link) {
        if (!isset($GLOBALS[$link]) || !is_object($GLOBALS[$link])) {
          continue;
        }
        try {
          $alive = (@mysqli_query($GLOBALS[$link], 'SELECT 1') !== false);
        } catch (\Throwable $e) {
          $alive = false;
        }
        // one attempt per request, a database that is really down must not hold the checkout
        if ($alive !== true && $link == 'db_link' && $reconnected !== true) {
          $reconnected = true;
          try {
            xtc_db_connect();
          } catch (\Throwable $e) {
            // the queries after the polling fail as they would on main
          }
        }
      }
    }
    
    function before_send_order() {
      global $insert_id;
      
      // a repeated run skips the insert, its order is booked and a failure is left to the polling
      if ($this->settled !== true && $this->authorized !== true) {
        if ($this->preauthorized === true) {
          $this->send_authorization($insert_id);
        }
        $result = $this->poll_authorization($insert_id, false);
        if ($result == 'failed') {
          require_once(DIR_FS_INC.'xtc_remove_order.inc.php');
          xtc_remove_order((int)$insert_id, ((STOCK_LIMITED == 'true') ? 'on' : false), ((STOCK_CHECKOUT_UPDATE_PRODUCTS_STATUS == 'true') ? true : false), true);
          unset($_SESSION['tmp_oID'], $_SESSION['easycredit_order']);

          $this->payment_error_redirect();
        }
        $this->authorized = ($result == 'authorized');
      }

      // the transaction can still be authorized after the polling window, so keep
      // the order pending and hold the mail back until the status is confirmed
      if ($this->authorized !== true) {
        return true;
      }
    }
    
    function after_process() {
      global $insert_id, $send_order_customer_mail;
      
      if (isset($this->order_status) && $this->order_status) {
        $orders_query = xtc_db_query("SELECT *
                                        FROM ".TABLE_ORDERS."
                                       WHERE orders_id = '".$insert_id."'");
        $orders = xtc_db_fetch_array($orders_query);
      
        if ($this->order_status != $orders['orders_status']) {
          $sql_data_array = array(
            'orders_id' => (int)$insert_id,
            'orders_status_id' => $this->order_status,
            'date_added' => 'now()',
          );
          xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array);
        }
        
        $status = (($this->authorized === true) ? $this->order_status_success : $this->order_status);
        $comments = constant('TEXT_'.strtoupper($this->code).'_TBAID').' '.$_SESSION['easycredit']['storage']['transaction_id'];
        if ($this->authorized !== true) {
          $comments .= "\n".constant('TEXT_'.strtoupper($this->code).'_AUTHORIZATION_PENDING');
        }
        
        xtc_db_query("UPDATE ".TABLE_ORDERS." 
                         SET orders_status = '".$status."' 
                       WHERE orders_id = '".(int)$insert_id."'");
        
        $sql_data_array = array (
          'orders_id' => $insert_id,
          'orders_status_id' => $status,
          'date_added' => 'now()',
          'customer_notified' => 0,
          'comments' => $comments,
        );
        xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array);

        $sql_data_array = array (
          'orders_id' => $insert_id,
          'tbaId' => $_SESSION['easycredit']['storage']['token'],
          'technicalTbaId' => $_SESSION['easycredit']['storage']['transaction_id'],
        );
        if ($this->has_pending_support() === true) {
          // an authorized order had its confirmation sent by the checkout, 2 hands one
          // that failed there to the task, without the merchant copy that went out
          $sql_data_array['authorized'] = (($this->authorized === true) ? 1 : 0);
          $sql_data_array['mail_sent'] = (($this->authorized === true) ? (($send_order_customer_mail === false) ? 2 : 1) : 0);
        }
        xtc_db_perform('easycredit', $sql_data_array);
      }
      
      $this->ecCheckout->clear();
      $this->ecCheckout->save();
      unset($_SESSION['easycredit'], $_SESSION['easycredit_order']);
    }

    function get_error() {
      if (isset($_GET['payment_error'])) {
        $error = array(
          'title' => constant('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_ERROR_HEADING'),
          'error' => constant('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_ERROR_MESSAGE'),
        );
        return $error;
      }
    }
  
    function check() {
      if (!isset ($this->_check)) {
        if (defined('MODULE_PAYMENT_'.strtoupper($this->code).'_STATUS') && !defined('RUN_MODE_ADMIN')) {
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

    function payment_redirect() {
      global $order, $messageStack;
  
      $this->total_amount = $this->calculate_total();
  
      $customer = new \Teambank\EasyCreditApiV3\Model\Customer([
        'gender' => (($order->customer['gender'] == 'm') ? \Teambank\EasyCreditApiV3\Model\Customer::GENDER_MR : (($order->customer['gender'] == 'f') ? \Teambank\EasyCreditApiV3\Model\Customer::GENDER_MRS : (($order->customer['gender'] == 'd') ? \Teambank\EasyCreditApiV3\Model\Customer::GENDER_DIVERS : \Teambank\EasyCreditApiV3\Model\Customer::GENDER_NO_GENDER))),
        'firstName' => $this->data_encoding($order->customer['firstname']),
        'lastName' => $this->data_encoding($order->customer['lastname']),
        'contact' => new \Teambank\EasyCreditApiV3\Model\Contact([
          'email' => $order->customer['email_address'],
          'phoneNumber' => $order->customer['telephone'],
        ])
      ]);
  
      $invoiceAddress = new \Teambank\EasyCreditApiV3\Model\Address([
        'address' => $this->data_encoding($order->billing['street_address']),
        'additionalAddressInformation' => $this->data_encoding($order->billing['suburb']),
        'zip' => $this->data_encoding($order->billing['postcode']),
        'city' => $this->data_encoding($order->billing['city']),
        'country' => $order->billing['country']['iso_code_2'],
      ]);
  
      $shippingAddress = new \Teambank\EasyCreditApiV3\Model\ShippingAddress([
        'firstName' => $this->data_encoding($order->delivery['firstname']),
        'lastName' => $this->data_encoding($order->delivery['lastname']),
        'address' => $this->data_encoding($order->delivery['street_address']),
        'additionalAddressInformation' => $this->data_encoding($order->delivery['suburb']),
        'zip' => $this->data_encoding($order->delivery['postcode']),
        'city' => $this->data_encoding($order->delivery['city']),
        'country' => $order->delivery['country']['iso_code_2'],
      ]);
  
      $redirectLinks = new \Teambank\EasyCreditApiV3\Model\RedirectLinks([
        'urlSuccess' => $this->link_encoding(xtc_href_link(FILENAME_CHECKOUT_CONFIRMATION, 'conditions=true&easycredit=true', 'SSL')),
        'urlCancellation' => $this->link_encoding(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, '', 'SSL')),
        'urlDenial' => $this->link_encoding(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL')),
      ]);
  
      $shopsystem = new \Teambank\EasyCreditApiV3\Model\Shopsystem([
        'shopSystemManufacturer' => 'modified eCommerce',
        'shopSystemModuleVersion' => $this->version,
      ]);
  
      $check_query = xtc_db_query("SELECT c.customers_date_added,
                                          count(o.orders_id) as total
                                     FROM ".TABLE_CUSTOMERS." c
                                LEFT JOIN ".TABLE_ORDERS." o
                                          ON o.customers_id = c.customers_id
                                    WHERE c.customers_id = '".(int)$_SESSION['customer_id']."'");
      $check = xtc_db_fetch_array($check_query);

      $customerRelationship = new \Teambank\EasyCreditApiV3\Model\CustomerRelationship([
        'customerStatus' => \Teambank\EasyCreditApiV3\Model\CustomerRelationship::CUSTOMER_STATUS_NEW_CUSTOMER,
        'customerSince' => new DateTime((strtotime($check['customers_date_added']) > 0) ? $check['customers_date_added'] : ''),
        'orderDoneWithLogin' => (($_SESSION['account_type'] == 0) ? true : false),
        'numberOfOrders' => $check['total'],
        'negativePaymentInformation' => \Teambank\EasyCreditApiV3\Model\CustomerRelationship::NEGATIVE_PAYMENT_INFORMATION_NO_PAYMENT_DISRUPTION,
        'riskyItemsInShoppingCart' => false,
      ]);
  
      $shoppingCartInformation = array();
      for ($i = 0, $n = sizeof($order->products); $i < $n; $i ++) {
        $shoppingCartInformation[] = new \Teambank\EasyCreditApiV3\Model\ShoppingCartInformationItem([
          'productName' => $this->data_encoding($order->products[$i]['name']),
          'quantity' => (int)$order->products[$i]['quantity'],
          'price' => sprintf("%01.2f", $order->products[$i]['final_price']),
          'articleNumber' => [
              new \Teambank\EasyCreditApiV3\Model\ArticleNumberItem([
                  'numberType' => 'id',
                  'number' => $order->products[$i]['id']
              ])
          ] 
        ]);
      }
      
      $payment_type = \Teambank\EasyCreditApiV3\Model\Transaction::PAYMENT_TYPE_INSTALLMENT_PAYMENT;
      if ($this->code == 'easyinvoice') {
        $payment_type = \Teambank\EasyCreditApiV3\Model\Transaction::PAYMENT_TYPE_BILL_PAYMENT;
      }
      
      $_SESSION['easycredit']['oID'] = md5(uniqid(mt_rand(), true).microtime(true));
      
      $Transaction = new \Teambank\EasyCreditApiV3\Model\Transaction([
          'orderDetails' => new \Teambank\EasyCreditApiV3\Model\OrderDetails([
            'orderValue' => sprintf("%01.2f", $this->total_amount),
            'orderId' => $_SESSION['easycredit']['oID'],
            'numberOfProductsInShoppingCart' => count($order->products),
            'invoiceAddress' => $invoiceAddress,
            'shippingAddress' => $shippingAddress,
            'shoppingCartInformation' => $shoppingCartInformation,
          ]),
          'shopsystem' => $shopsystem,
          'customer' => $customer,
          'customerRelationship' => $customerRelationship,
          'redirectLinks' => $redirectLinks,
          'paymentSwitchPossible' => false,
          'paymentType' => $payment_type,
      ]);
  
      try {
        $this->ecCheckout->start($Transaction);      
        $this->ecCheckout->save();
              
        xtc_redirect($this->ecCheckout->getRedirectUrl());
      } catch (Exception $e) {
        xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
      }
    }
  
    function payment_error_redirect() {
      $this->ecCheckout->clear();
      $this->ecCheckout->save();

      xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
    }
    
    function link_encoding($string) {
      $string = str_replace('&amp;', '&', $string);
      
      return $string;
    }
  
    function data_encoding($string) {
      $string = decode_htmlentities($string);
      $cur_encoding = detect_encoding($string);
      if ($cur_encoding == "UTF-8" && mb_check_encoding($string, "UTF-8")) {
        return $string;
      } else {
        return mb_convert_encoding($string, "UTF-8", $_SESSION['language_charset']);
      }
    }
  
    function calculate_total() {
      global $order, $xtPrice, $PHP_SELF;
      
      $order_backup = $order;
      $self_backup = $PHP_SELF;
      if (isset($_SESSION['payment'])) {
        $payment_backup = $_SESSION['payment'];
      }
      
      $PHP_SELF = FILENAME_CHECKOUT_CONFIRMATION;
      if (isset($_SESSION['shipping'])) {
        if (!class_exists('shipping')) {
          require_once (DIR_WS_CLASSES . 'shipping.php');
        }
        $shipping_modules = new shipping($_SESSION['shipping']);
      }
      
      if (!class_exists('order')) {
        require_once (DIR_WS_CLASSES . 'order.php');
      }
      $_SESSION['payment'] = $this->code;
      $order = new order();
      
      if (!class_exists('order_total')) {
        require_once (DIR_WS_CLASSES . 'order_total.php');
      }
      $order_total_modules = new order_total();
      $order_total = $order_total_modules->process();
      
      $total = $order->info['total'];
  
      $order = $order_backup;
      $PHP_SELF = $self_backup;    
      unset($_SESSION['payment']);
      if (isset($payment_backup)) {
        $_SESSION['payment'] = $payment_backup;
      }
  
      return $xtPrice->xtcFormat($total, false);
    }
    
    function install_task_support() {
      $migrate = false;
      if ($this->has_column('authorized') !== true) {
        xtc_db_query("ALTER TABLE `easycredit` ADD `authorized` TINYINT(1) NOT NULL DEFAULT 0");
        $migrate = true;
      }
      if ($this->has_column('mail_sent') !== true) {
        xtc_db_query("ALTER TABLE `easycredit` ADD `mail_sent` TINYINT(1) NOT NULL DEFAULT 0");
        $migrate = true;
      }
      if ($this->has_column('claimed') !== true) {
        xtc_db_query("ALTER TABLE `easycredit` ADD `claimed` DATETIME DEFAULT NULL");
      }

      if ($migrate === true) {
        // An order still parked on the temporary status of its own module is the only
        // kind worth a status lookup. The status has to be compared per module: a
        // status number that means "open" for one of them may mean something else
        // for the other.
        //
        // A module whose temporary and success status are the same, which is what
        // both of them ship with, says nothing through the status at all. There is no
        // other record of how the checkout ended either: it leaves a mail flag only
        // when SEND_EMAILS is on. Its orders all count as history, so an open one
        // waits for the merchant instead of the task mailing a customer, or a
        // merchant copy, a second time.
        $pending_status = array();
        foreach (array('easycredit', 'easyinvoice') as $module) {
          $constant = 'MODULE_PAYMENT_'.strtoupper($module).'_ORDER_STATUS_ID';
          $success_constant = 'MODULE_PAYMENT_'.strtoupper($module).'_ORDER_STATUS_SUCCESS_ID';
          if (!defined($constant) || (int)constant($constant) < 1) {
            continue;
          }
          if (defined($success_constant) && (int)constant($success_constant) === (int)constant($constant)) {
            continue;
          }
          $pending_status[] = "(o.payment_method = '".$module."'
                                AND o.orders_status = '".(int)constant($constant)."')";
        }

        // Everything else is history and keeps its mail flag set: whatever it
        // received, it received before the task existed. An order that is still open
        // never had its confirmation at all, since holding that back is exactly what
        // the pending path does, so both flags stay clear and the task finishes it.
        xtc_db_query("UPDATE `easycredit` e,
                             ".TABLE_ORDERS." o
                         SET e.authorized = 1,
                             e.mail_sent = 1
                       WHERE o.orders_id = e.orders_id
                         ".((count($pending_status) > 0) ? "AND NOT (".implode("
                              OR ", $pending_status).")" : ""));
      }

      // without the key the cancel status silently stays on the current one, and the
      // administration form has nothing to configure it with
      foreach (array('easycredit', 'easyinvoice') as $module) {
        if (!defined('MODULE_PAYMENT_'.strtoupper($module).'_STATUS')) {
          continue;
        }

        $check_query = xtc_db_query("SELECT configuration_key
                                       FROM ".TABLE_CONFIGURATION."
                                      WHERE configuration_key = 'MODULE_PAYMENT_".strtoupper($module)."_ORDER_STATUS_CANCEL_ID'");
        if (xtc_db_num_rows($check_query) < 1) {
          xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION." (configuration_key, configuration_value, configuration_group_id, sort_order, set_function, use_function, date_added) VALUES ('MODULE_PAYMENT_".strtoupper($module)."_ORDER_STATUS_CANCEL_ID', '".DEFAULT_ORDERS_STATUS_ID."', '6', '0', 'xtc_cfg_pull_down_order_statuses(', 'xtc_get_order_status_name', now())");
        }
      }

      xtc_db_query("INSERT INTO ".TABLE_SCHEDULED_TASKS."
                      (time_next, time_offset, time_regularity, time_unit, status, edit, tasks)
                    VALUES
                      (0, 0, 5, 'm', 1, 0, 'easycredit_txstatus')
                    ON DUPLICATE KEY UPDATE
                      time_regularity = VALUES(time_regularity),
                      time_unit = VALUES(time_unit),
                      status = VALUES(status),
                      edit = VALUES(edit)");
    }

    function remove_task_support() {
      // both modules share the task, so it only goes when the last one is removed
      $check_query = xtc_db_query("SELECT configuration_key
                                     FROM ".TABLE_CONFIGURATION."
                                    WHERE configuration_key IN ('MODULE_PAYMENT_EASYCREDIT_STATUS', 'MODULE_PAYMENT_EASYINVOICE_STATUS')");
      if (xtc_db_num_rows($check_query) < 1) {
        xtc_db_query("DELETE FROM ".TABLE_SCHEDULED_TASKS."
                            WHERE tasks = 'easycredit_txstatus'");
      }
    }

    function prepare_task_support() {
      // an installation updated without reinstalling the module has neither, so the
      // administration and the task itself bring them up to date
      if (self::$task_support_ready === true) {
        return true;
      }

      $this->install_task_support();

      if ($this->has_pending_support() !== true) {
        return false;
      }

      self::$task_support_ready = true;
      return true;
    }

    function has_column($column) {
      $check_query = xtc_db_query("SHOW COLUMNS FROM `easycredit` LIKE '".$column."'");
      return (xtc_db_num_rows($check_query) > 0);
    }

    function has_pending_support() {
      return ($this->has_column('authorized') === true
              && $this->has_column('mail_sent') === true
              && $this->has_column('claimed') === true
              );
    }

    function process_pending_transactions() {
      if ($this->prepare_task_support() !== true) {
        return false;
      }

      // the column names are the wrong way round: tbaId holds the technical id the
      // checkout endpoint expects, technicalTbaId holds the merchant transaction id
      // An order only waits for an answer while it sits on the temporary status of
      // its payment method. Anything else means the merchant has already decided:
      // xtc_reverse_order() cancels an order without touching this table, and
      // confirming it afterwards would write the success status over the
      // cancellation while the totals it zeroed stay at zero.
      $waiting = array();
      foreach (array('easycredit', 'easyinvoice') as $module) {
        $constant = 'MODULE_PAYMENT_'.strtoupper($module).'_ORDER_STATUS_ID';
        if (defined($constant) && (int)constant($constant) > 0) {
          $waiting[] = "(o.payment_method = '".$module."'
                         AND o.orders_status = '".(int)constant($constant)."')";
        }
      }
      if (count($waiting) < 1) {
        // nothing to look up, but an owed confirmation does not depend on that
        $this->process_unsent_mails();

        return true;
      }

      $pending_query = xtc_db_query("SELECT e.orders_id,
                                            e.tbaId,
                                            e.mail_sent,
                                            o.payment_method,
                                            o.orders_status,
                                            o.date_purchased
                                       FROM `easycredit` e
                                       JOIN ".TABLE_ORDERS." o
                                            ON o.orders_id = e.orders_id
                                      WHERE e.authorized = 0
                                        AND (".implode("
                                             OR ", $waiting).")
                                        AND ".$this->order_has_value('e.orders_id')."
                                   ORDER BY o.payment_method,
                                            e.orders_id");

      require_once(DIR_FS_INC.'send_order_mail.inc.php');

      $modules = array('easycredit', 'easyinvoice');
      $deadline = time() - (TEAMBANK_PENDING_TIMEOUT * 3600);
      $initialized = '';

      while ($pending = xtc_db_fetch_array($pending_query)) {
        if (!in_array($pending['payment_method'], $modules)) {
          continue;
        }

        if ($initialized != $pending['payment_method']) {
          if (!defined('MODULE_PAYMENT_'.strtoupper($pending['payment_method']).'_STATUS')) {
            continue;
          }
          $this->load_language($pending['payment_method']);
          $this->init($pending['payment_method']);
          $initialized = $pending['payment_method'];
        }

        // the merchant endpoint reports the billing status, only the checkout
        // endpoint tells whether the authorization itself went through
        $status = false;
        $failed = false;
        $unanswered = false;
        try {
          $TransactionInformation = $this->ecCheckout->loadTransaction($pending['tbaId']);
          $status = $TransactionInformation->getStatus();
        } catch (\Teambank\EasyCreditApiV3\Integration\InitializationException $e) {
          // OPEN, DECLINED or EXPIRED, the transaction will not complete any more
          $failed = true;
        } catch (Exception $e) {
          // No answer at all, which is not the same as a negative one: the service may
          // be down, or the transaction may be gone for good and answer 404 forever.
          $unanswered = true;
        }

        $expired = (strtotime($pending['date_purchased']) < $deadline);

        if ($unanswered === true) {
          // keep asking while there is time, then hand it over instead of cancelling
          // an order the provider may well have authorized
          if ($expired === true && $this->claim_pending_transaction($pending['orders_id']) === true) {
            $this->flag_pending_transaction($pending, 'AUTHORIZATION_UNKNOWN');
          }
          continue;
        }

        if ($status == \Teambank\EasyCreditApiV3\Model\TransactionInformation::STATUS_AUTHORIZED) {
          if ($this->claim_pending_transaction($pending['orders_id']) === true) {
            $this->confirm_pending_transaction($pending);
          }
        } elseif ($failed === true || $expired === true) {
          if ($this->claim_pending_transaction($pending['orders_id']) === true) {
            $this->cancel_pending_transaction($pending);
          }
        }
      }

      $this->process_unsent_mails();

      return true;
    }

    function process_unsent_mails() {
      // A run that died between settling the order and sending its confirmation, on a
      // broken template say, leaves the order finished and its mail missing. Nothing
      // above looks at those any more, because the order no longer sits on the status
      // the selection asks for, so they get a pass of their own. It needs no provider:
      // the transaction is authorized, only the mail is owed.
      // A confirmation the transport refused comes back here as well, on 2, since its
      // merchant copy already went out, and the retry sends the confirmation alone.
      // The order has to still be the one this pass settled. A cancellation between
      // the failed send and now leaves it on another status with its totals zeroed,
      // and confirming that to the customer is the one thing worse than a late mail.
      $settled = array();
      foreach (array('easycredit', 'easyinvoice') as $module) {
        $constant = 'MODULE_PAYMENT_'.strtoupper($module).'_ORDER_STATUS_SUCCESS_ID';
        if (defined($constant) && (int)constant($constant) > 0) {
          $settled[] = "(o.payment_method = '".$module."'
                         AND o.orders_status = '".(int)constant($constant)."')";
        }
      }
      if (count($settled) < 1) {
        return;
      }

      $unsent_query = xtc_db_query("SELECT e.orders_id,
                                           e.mail_sent,
                                           o.payment_method,
                                           o.orders_status
                                      FROM `easycredit` e
                                      JOIN ".TABLE_ORDERS." o
                                           ON o.orders_id = e.orders_id
                                     WHERE e.authorized = 1
                                       AND e.mail_sent IN (0, 2)
                                       AND (".implode("
                                            OR ", $settled).")
                                       AND ".$this->order_has_value('e.orders_id')."
                                  ORDER BY o.payment_method,
                                           e.orders_id");

      $modules = array('easycredit', 'easyinvoice');
      $language_loaded = '';

      while ($unsent = xtc_db_fetch_array($unsent_query)) {
        if (!in_array($unsent['payment_method'], $modules)) {
          continue;
        }
        if ($this->claim_unsent_mail($unsent['orders_id'], $unsent['orders_status'], $unsent['mail_sent']) !== true) {
          continue;
        }

        if ($language_loaded != $unsent['payment_method']) {
          $this->load_language($unsent['payment_method']);
          $language_loaded = $unsent['payment_method'];
        }

        if (send_order_mail($unsent['orders_id'], false, ($unsent['mail_sent'] == 2)) !== true) {
          // a run that took over after the claim expired may have sent it by now
          xtc_db_query("UPDATE `easycredit`
                           SET mail_sent = 2
                         WHERE orders_id = '".(int)$unsent['orders_id']."'
                           AND mail_sent = '".(int)$unsent['mail_sent']."'");
          continue;
        }

        $sql_data_array = array(
          'orders_id' => (int)$unsent['orders_id'],
          'orders_status_id' => (int)$unsent['orders_status'],
          'date_added' => 'now()',
          'customer_notified' => ((SEND_EMAILS == 'true') ? 1 : 0),
          'comments' => $this->get_task_text($unsent, 'AUTHORIZATION_CONFIRMED'),
        );
        xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array);

        xtc_db_query("UPDATE `easycredit`
                         SET mail_sent = 1
                       WHERE orders_id = '".(int)$unsent['orders_id']."'");
      }
    }

    function claim_unsent_mail($orders_id, $orders_status, $mail_sent) {
      // Everything this pass depends on has to hold at the moment the row is taken,
      // not when the list was read: the mail for the row before this one takes as
      // long as a mail takes, and a cancellation lands in that gap. So the order
      // status joins mail_sent in the condition instead of being checked once up
      // front, and a run that read the row earlier comes away empty. mail_sent has to
      // be the value read, it decides whether the merchant copy goes out.
      xtc_db_query("UPDATE `easycredit` e,
                           ".TABLE_ORDERS." o
                       SET e.claimed = now()
                     WHERE o.orders_id = e.orders_id
                       AND e.orders_id = '".(int)$orders_id."'
                       AND e.authorized = 1
                       AND e.mail_sent = '".(int)$mail_sent."'
                       AND o.orders_status = '".(int)$orders_status."'
                       AND ".$this->order_has_value('e.orders_id')."
                       AND (e.claimed IS NULL
                            OR e.claimed < '".date('Y-m-d H:i:s', (time() - TEAMBANK_CLAIM_TIMEOUT))."'
                            )");

      return (xtc_db_affected_rows() > 0);
    }

    function claim_pending_transaction($orders_id) {
      // Two cron runs can overlap. A single conditional update is atomic on every
      // engine the shop supports, so exactly one of them takes the row and the other
      // comes away empty. The reservation carries a timestamp rather than a state, so
      // a run that dies halfway through, on a broken mail template or a timeout, does
      // not lock the order out for good: the next run past the window takes it on.
      xtc_db_query("UPDATE `easycredit`
                       SET claimed = now()
                     WHERE orders_id = '".(int)$orders_id."'
                       AND authorized = 0
                       AND (claimed IS NULL
                            OR claimed < '".date('Y-m-d H:i:s', (time() - TEAMBANK_CLAIM_TIMEOUT))."'
                            )");

      return (xtc_db_affected_rows() > 0);
    }

    function order_has_value($orders_reference) {
      // The status cannot answer whether an order was cancelled. The cancellation form
      // preselects the status the order already has, so confirming it unchanged leaves
      // the status alone, and xtc_reverse_order() zeroes every total either way. What
      // is left of such an order is worth nothing, and neither module accepts an order
      // below its minimum amount, so this is the question to ask instead.
      return "EXISTS (SELECT 1
                        FROM ".TABLE_ORDERS_TOTAL." t
                       WHERE t.orders_id = ".$orders_reference."
                         AND t.value != 0)";
    }

    function claim_order_status($pending, $orders_status) {
      // The order status is the one thing the administration and the task both write,
      // and xtc_reverse_order() cancels an order without touching this table. Reading
      // it and writing it in two steps leaves a window in between, and sending the
      // mail there makes that window seconds wide, so the move happens in one
      // statement that only takes effect while the status still holds the value this
      // run started from.
      xtc_db_query("UPDATE ".TABLE_ORDERS."
                       SET orders_status = '".(int)$orders_status."',
                           last_modified = now()
                     WHERE orders_id = '".(int)$pending['orders_id']."'
                       AND orders_status = '".(int)$pending['orders_status']."'
                       AND ".$this->order_has_value("'".(int)$pending['orders_id']."'"));

      if (xtc_db_affected_rows() > 0) {
        return true;
      }

      // Nothing changed, which reads two ways: the condition did not hold, or it held
      // and the statement wrote what was already there. The latter needs both statuses
      // to be the same, so where they differ this is a merchant who got there first,
      // and reading the status back would mistake their success status for our own.
      if ((int)$orders_status !== (int)$pending['orders_status']) {
        return false;
      }

      // The value carries over as well. Both modules install with these two statuses
      // alike, so this is the ordinary path, and a cancellation that keeps the status
      // is exactly what the update above just refused to write.
      $orders_query = xtc_db_query("SELECT orders_status
                                      FROM ".TABLE_ORDERS."
                                     WHERE orders_id = '".(int)$pending['orders_id']."'
                                       AND ".$this->order_has_value("'".(int)$pending['orders_id']."'"));
      if (xtc_db_num_rows($orders_query) < 1) {
        return false;
      }
      $orders = xtc_db_fetch_array($orders_query);

      return ((int)$orders['orders_status'] === (int)$orders_status);
    }

    function flag_pending_transaction($pending, $key) {
      // leave the order alone and say so in its history, the merchant decides
      $orders_query = xtc_db_query("SELECT orders_status
                                      FROM ".TABLE_ORDERS."
                                     WHERE orders_id = '".(int)$pending['orders_id']."'");
      $orders = ((xtc_db_num_rows($orders_query) > 0) ? xtc_db_fetch_array($orders_query) : array('orders_status' => $pending['orders_status']));

      $sql_data_array = array(
        'orders_id' => (int)$pending['orders_id'],
        'orders_status_id' => (int)$orders['orders_status'],
        'date_added' => 'now()',
        'customer_notified' => 0,
        'comments' => $this->get_task_text($pending, $key),
      );
      xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array);

      xtc_db_query("UPDATE `easycredit`
                       SET authorized = 2
                     WHERE orders_id = '".(int)$pending['orders_id']."'");
    }

    function confirm_pending_transaction($pending) {
      $orders_status = $this->get_task_status($pending, 'ORDER_STATUS_SUCCESS_ID');

      // before the mail, not after: everything below takes the order as settled
      if ($this->claim_order_status($pending, $orders_status) !== true) {
        $this->flag_pending_transaction($pending, 'AUTHORIZATION_CONFLICT');
        return;
      }

      // record that before sending, so a mail that fails leaves the row on a state
      // that matches the order rather than one the task would pick up again
      xtc_db_query("UPDATE `easycredit`
                       SET authorized = 1
                     WHERE orders_id = '".(int)$pending['orders_id']."'");

      // send_order.php never ran for a pending order, so this is also where the
      // afterbuy export and the merchant copy happen, neither of which cares about
      // SEND_EMAILS. Only a confirmation that already went out stops it: the status
      // history cannot say so, because an ordinary status mail from the
      // administration sets customer_notified just as well.
      $sent = (($pending['mail_sent'] != 1) ? send_order_mail($pending['orders_id']) : false);
      $notified = ($sent === true && SEND_EMAILS == 'true');

      $sql_data_array = array(
        'orders_id' => (int)$pending['orders_id'],
        'orders_status_id' => $orders_status,
        'date_added' => 'now()',
        'customer_notified' => (($notified === true) ? 1 : 0),
        'comments' => $this->get_task_text($pending, 'AUTHORIZATION_CONFIRMED'),
      );
      xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array);

      if ($sent === true) {
        xtc_db_query("UPDATE `easycredit`
                         SET mail_sent = 1
                       WHERE orders_id = '".(int)$pending['orders_id']."'");
      } elseif ($pending['mail_sent'] != 1) {
        // the merchant copy is out, the unsent pass retries the confirmation alone
        // a run that took over after the claim expired may have sent it by now
        xtc_db_query("UPDATE `easycredit`
                         SET mail_sent = 2
                       WHERE orders_id = '".(int)$pending['orders_id']."'
                         AND mail_sent = '".(int)$pending['mail_sent']."'");
      }
    }

    function cancel_pending_transaction($pending) {
      // easyCredit offers no endpoint to cancel an open transaction, it expires on
      // its own, so the order is only marked and never removed
      $orders_status = $this->get_task_status($pending, 'ORDER_STATUS_CANCEL_ID');

      if ($this->claim_order_status($pending, $orders_status) !== true) {
        // its own wording: this path runs on a declined, an expired or a timed out
        // transaction, and the confirmed one would say the opposite of what happened
        $this->flag_pending_transaction($pending, 'AUTHORIZATION_CONFLICT_FAILED');
        return;
      }

      $sql_data_array = array(
        'orders_id' => (int)$pending['orders_id'],
        'orders_status_id' => $orders_status,
        'date_added' => 'now()',
        'customer_notified' => 0,
        'comments' => $this->get_task_text($pending, 'AUTHORIZATION_FAILED'),
      );
      xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array);

      xtc_db_query("UPDATE `easycredit`
                       SET authorized = -1
                     WHERE orders_id = '".(int)$pending['orders_id']."'");
    }

    function get_task_status($pending, $key) {
      // installations updated without reinstalling the module lack the newer keys
      $constant = 'MODULE_PAYMENT_'.strtoupper($pending['payment_method']).'_'.$key;
      return ((defined($constant) && (int)constant($constant) > 0) ? (int)constant($constant) : (int)$pending['orders_status']);
    }

    function get_task_text($pending, $key) {
      $constant = 'TEXT_'.strtoupper($pending['payment_method']).'_'.$key;
      return ((defined($constant)) ? constant($constant) : '');
    }

    function load_language($class) {
      $language = ((isset($_SESSION['language'])) ? basename((string)$_SESSION['language']) : 'german');
      $language_file = DIR_FS_CATALOG.'lang/'.$language.'/modules/payment/'.$class.'.php';
      if (!is_file($language_file)) {
        $language_file = DIR_FS_CATALOG.'lang/german/modules/payment/'.$class.'.php';
      }
      if (is_file($language_file)) {
        include_once($language_file);
      }
    }

    function get_pending_state($orders_id) {
      if ($this->has_pending_support() !== true) {
        return false;
      }

      $check_query = xtc_db_query("SELECT authorized
                                     FROM `easycredit`
                                    WHERE orders_id = '".(int)$orders_id."'");
      if (xtc_db_num_rows($check_query) < 1) {
        return false;
      }
      $check = xtc_db_fetch_array($check_query);

      return (int)$check['authorized'];
    }

    function reset_pending_transaction($orders_id) {
      // Hands a transaction the task gave up on back to it. Being handed over is not
      // enough on its own, since the order may have moved on since. Returns true when
      // the task has it again, 'reversed' for an order that was cancelled, and false
      // when it sits on any other status than the one that means "waiting".
      $orders_query = xtc_db_query("SELECT payment_method,
                                           orders_status
                                      FROM ".TABLE_ORDERS."
                                     WHERE orders_id = '".(int)$orders_id."'");
      if (xtc_db_num_rows($orders_query) < 1) {
        return false;
      }
      $orders = xtc_db_fetch_array($orders_query);

      // A cancellation zeroes every total of the order and nothing puts them back, so
      // an order that went through one cannot return to the task: confirming it would
      // send the customer a confirmation over zero. Neither module accepts an order
      // below its minimum amount, so nothing legitimate ends up here.
      $total_query = xtc_db_query("SELECT orders_total_id
                                     FROM ".TABLE_ORDERS_TOTAL."
                                    WHERE orders_id = '".(int)$orders_id."'
                                      AND value != 0
                                    LIMIT 1");
      if (xtc_db_num_rows($total_query) < 1) {
        return 'reversed';
      }

      $constant = 'MODULE_PAYMENT_'.strtoupper($orders['payment_method']).'_ORDER_STATUS_ID';
      if (!defined($constant)
          || (int)constant($constant) < 1
          || (int)$orders['orders_status'] !== (int)constant($constant)
          )
      {
        return false;
      }

      xtc_db_query("UPDATE `easycredit`
                       SET authorized = 0,
                           claimed = NULL
                     WHERE orders_id = '".(int)$orders_id."'
                       AND authorized = 2");

      return (xtc_db_affected_rows() > 0);
    }

    function get_order_info($orders_id) {
      $check_query = xtc_db_query("SELECT e.*
                                     FROM `easycredit` e
                                     JOIN ".TABLE_ORDERS." o
                                          ON o.orders_id = e.orders_id
                                    WHERE e.orders_id = '".(int)$orders_id."'");
      if (xtc_db_num_rows($check_query) > 0) {
        $check = xtc_db_fetch_array($check_query);
        
        try {
          $Transaction = $this->ecMerchant->getTransaction($check['technicalTbaId']);
          return $Transaction;
        } catch (Exception $e) {}
      }
      
      return false;
    }
    
  }