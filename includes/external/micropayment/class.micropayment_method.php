<?php
/**
 *
 * @package    micropayment
 * @copyright  Copyright (c) 2022 Micropayment GmbH (http://www.micropayment.de)
 * @author     micropayment GmbH (TE) <support@micropayment.de>
 */
require_once(dirname(__FILE__).'/class.micropayment_helper.php');
// Preserve service constants already loaded by a payment language file
if (!defined('MODULE_PAYMENT_MCP_SERVICE_TEXT_TITLE')) {
  include_once(dirname(__FILE__).'/../../../lang/'.$_SESSION['language'].'/modules/payment/mcp_service.php');
}

class micropayment_method extends micropayment_helper
{
    var $code;
    var $title;
    var $title_extern;
    var $info;
    var $tmpOrders;
    var $tmpStatus;
    var $form_action_url;
    var $_check;

    var $enabled = true;
    var $version = '2.3.6';
    var $rslcode = 'r120';
    var $get_url_called = false;


    function __construct()
    {
        global $order;
        
        $this->form_action_url = 'not_used';
        $this->tmpOrders = true;
        $this->tmpStatus = (int) ((defined('MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PENDING_PAYMENT_ID')) ? MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PENDING_PAYMENT_ID : DEFAULT_ORDERS_STATUS_ID);
        if (isset($this->code) && $this->code != '') {
          $this->check_enabled();
          $this->check();
          $this->add_setup_notices();
        }

        if (!defined('RUN_MODE_ADMIN') && is_object($order)) {
          $this->update_status();
        }
    }

    // into the module box: output while the module is built breaks the redirect of the module actions
    function add_setup_notices()
    {
        if (!defined('RUN_MODE_ADMIN') || !$this->check_is_service_installed()) {
            return;
        }

        if (!$this->getConfig('MODULE_PAYMENT_MCP_SERVICE_ACCOUNT_ID')) {
            $this->description .= sprintf(MODULE_PAYMENT_MCP_SERVICE_NO_ACCOUNT, MODULE_PAYMENT_MCP_SERVICE_CSS, $this->rslcode);
        }
        if (defined(self::CONFIG_NAME_CURRENT_VERSION) && version_compare($this->version, constant(self::CONFIG_NAME_CURRENT_VERSION), '<')) {
            $this->description .= sprintf(MODULE_PAYMENT_MCP_SERVICE_NEW_VERSION, MODULE_PAYMENT_MCP_SERVICE_CSS, constant(self::CONFIG_NAME_CURRENT_VERSION));
        }
    }

    function check()
    {
        if ($this->check_is_service_installed()) {
            $check_query = xtc_db_query("SELECT `configuration_value` FROM " . TABLE_CONFIGURATION . " WHERE `configuration_key` = 'MODULE_PAYMENT_" . strtoupper($this->code) . "_STATUS'");
            $this->_check = xtc_db_num_rows($check_query);
            return $this->_check;
        }
        return false;
    }

    function check_enabled()
    {
        $check_query = xtc_db_query("SELECT `configuration_value` FROM " . TABLE_CONFIGURATION . " WHERE `configuration_key` = 'MODULE_PAYMENT_" . strtoupper($this->code) . "_STATUS' AND configuration_value = 'True'");
        $check = xtc_db_num_rows($check_query);
        $this->enabled = ($check != 0) ? true : false;
        if(!$this->getConfig('MODULE_PAYMENT_MCP_SERVICE_ACCOUNT_ID')) {
            $this->enabled = false;
        }
        return $this->enabled;
    }

    function selection()
    {
        $selection = array(
            'id' => $this->code,
            'module' => (!empty($this->title_extern)) ? $this->title_extern : $this->title,
            'description' => $this->info
        );

        // orders of deleted accounts all carry customers_id 0, so a customer is needed
        if (isset($_GET['orderid']) && is_numeric($_GET['orderid'])
            && isset($_SESSION['customer_id']) && (int)$_SESSION['customer_id'] > 0
            )
        {
            // only an order of the customer of this session, the id in the address is anybody's to type
            $check_query = xtc_db_query("SELECT orders_status
                                           FROM " . TABLE_ORDERS . "
                                          WHERE orders_id = '" . (int)$_GET['orderid'] . "'
                                            AND customers_id = '" . (int)$_SESSION['customer_id'] . "'
                                          LIMIT 1");
            if ($result = xtc_db_fetch_array($check_query)) {
                if ($result['orders_status'] == MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PENDING_PAYMENT_ID) {
                    // a running notification holds the order, its event is read under the lock
                    if (self::lockOrder((int) $_GET['orderid'], 0)) {
                        if(isset($_GET['orderid']) && in_array($this->getLastEventFromMicropaymentLog((int) $_GET['orderid']),array('new','error'))) {
                            require_once(DIR_FS_INC.'xtc_remove_order.inc.php');
                            xtc_remove_order((int) $_GET['orderid'], ((STOCK_LIMITED == 'true') ? 'on' : false), ((STOCK_CHECKOUT_UPDATE_PRODUCTS_STATUS == 'true') ? true : false), true);
                        }
                        self::unlockOrder((int) $_GET['orderid']);
                    }
                    unset($_SESSION['tmp_oID']);
                }
            }
        }

        return $selection;
    }

    function confirmation()
    {
        $selection = array(
            'id'          => $this->code,
            'module'      => $this->title_extern,
            'description' => $this->info
        );
        return $selection;

    }

    function javascript_validation()
    {
        return true;
    }

    function process_button()
    {

    }

    function after_process()
    {
        return false;
    }

    public function payment_action()
    {
        global $insert_id;
        $order = new order($insert_id);
        $url = $this->generateBillingUrl($order);
        //echo '<pre>'.print_r($url,true).'</pre>'; exit();
        $this->addToMicropaymentOrders($insert_id,$this->code);
        $this->addToMicropaymentLog($insert_id,'new');

        xtc_redirect($url);
    }

    function before_process()
    {
        global $messageStack;

        // a return completes the order only after the callback processed the payment or the prepayment details
        if (isset($_SESSION['tmp_oID']) && is_numeric($_SESSION['tmp_oID'])) {
            $payment_state = $this->getPaymentState((int)$_SESSION['tmp_oID']);

            if ($payment_state === null) {
                // the order and the choice stay, sending the confirmation again only reads the state again
                require_once(DIR_FS_CATALOG.'lang/'.$_SESSION['language'].'/modules/payment/mcp_service.php');
                $messageStack->add_session('checkout_confirmation', MODULE_PAYMENT_MCP_SERVICE_TEXT_PAYMENT_CHECK_FAILED);
                xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_CONFIRMATION, 'conditions=true', 'SSL'));
            }

            // a missing order is left to checkout_process.php
            if ($payment_state !== false
                && !in_array($payment_state, array((int)ORDER_PAYMENT_STATE_AUTHORIZED, (int)ORDER_PAYMENT_STATE_CAPTURED), true)
                )
            {
                // the payment page starts a new checkout, a later return from micropayment needs the customer's choice
                unset($_SESSION['payment']);

                require_once(DIR_FS_CATALOG.'lang/'.$_SESSION['language'].'/modules/payment/mcp_service.php');
                $messageStack->add_session('checkout_payment', MODULE_PAYMENT_MCP_SERVICE_TEXT_PAYMENT_OPEN);
                xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, '', 'SSL'));
            }
        }

        return false;
    }

    // the payment state the callback set, for an order without one, as from before the update, the state its logged
    // events stand for; false when the order does not exist, null when it cannot be read
    function getPaymentState($orderId)
    {
        require_once(DIR_FS_INC.'xtc_get_order_state.inc.php');

        // one check for the whole decision, a failed one is a failed read
        $state_available = xtc_order_state_available();
        if ($state_available === null) {
            return null;
        }
        $state = (($state_available === true) ? xtc_get_order_state($orderId) : false);
        if ($state !== false) {
            if ($state['payment'] === (int)ORDER_PAYMENT_STATE_NONE) {
                // a callback that stopped before the state leaves its event unmarked, the order waits for the redelivery
                return micropayment_helper::getLoggedPaymentState($orderId, '', false, true);
            }
            return $state['payment'];
        }

        $check_query = xtc_db_query("SELECT orders_id FROM ".TABLE_ORDERS." WHERE orders_id = '".(int)$orderId."'");
        if ($check_query !== false && xtc_db_num_rows($check_query) < 1) {
            return false;
        }
        // without the columns of the database update only the events this version marked decide
        if ($check_query !== false && $state_available === false) {
            return micropayment_helper::getLoggedPaymentState($orderId, '', true);
        }

        return null;
    }

    function _after_process()
    {
        return false;
    }

    function before_send_order()
    {
        return true;
    }
    
    function update_status()
    {
        global $order;

        if (!$this->check()) {
            $this->enabled = false;
        }
        $minimumAmount = (float)$this->getConfig('MODULE_PAYMENT_'.$this->code.'_MINIMUM_AMOUNT');
        $maximumAmount = (float)$this->getConfig('MODULE_PAYMENT_'.$this->code.'_MAXIMUM_AMOUNT');
        $order_total = $order->info['total'];

        if (($minimumAmount > 0 && $order_total < $minimumAmount) || ($maximumAmount > 0 && $order_total > $maximumAmount)) {
            $this->enabled = false;
        }
    }

    function pre_confirmation_check()
    {
        if (empty($_SESSION['cart']->cartID)) {
            $_SESSION['cart']->cartID = $_SESSION['cart']->generate_cart_id();
        }
        return false;
    }

    protected function getOrCreateOrderStatusId($configurationKey, $germanTitle, $englishTitle)
    {
        $statusId = $this->getConfig($configurationKey);
        if ($statusId !== null) {
            return $statusId;
        }

        $lastStatusArray = xtc_db_query('SELECT MAX(`orders_status_id`) last_id FROM '.TABLE_ORDERS_STATUS);
        $lastStatus      = xtc_db_fetch_array($lastStatusArray);
        $statusId        = $lastStatus['last_id'] + 1;

        $this->_createOrderStatus($statusId, 2, $germanTitle);
        $statusId = $this->_createOrderStatus($statusId, 1, $englishTitle);
        $this->setConfig($configurationKey, $statusId);

        return $statusId;
    }

    function install()
    {
        if ($this->check_is_service_installed()) {
          // Reuse existing order status IDs when installing another Micropayment payment method
          $pendingPaymentId = $this->getOrCreateOrderStatusId('MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PENDING_PAYMENT_ID', MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PENDING_PAYMENT_GERMAN_TITLE, MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PENDING_PAYMENT_ENGLISH_TITLE);
          $processingId     = $this->getOrCreateOrderStatusId('MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PROCESSING_ID', MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PROCESSING_GERMAN_TITLE, MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PROCESSING_ENGLISH_TITLE);
          $cancelledId      = $this->getOrCreateOrderStatusId('MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_CANCELLED_ID', MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_CANCELLED_GERMAN_TITLE, MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_CANCELLED_ENGLISH_TITLE);
          $paymentReviewId  = $this->getOrCreateOrderStatusId('MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PAYMENT_REVIEW_ID', MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PAYMENT_REVIEW_GERMAN_TITLE, MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PAYMENT_REVIEW_ENGLISH_TITLE);
          $conflictId       = $this->getOrCreateOrderStatusId('MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_CONFLICT_ID', MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_CONFLICT_GERMAN_TITLE, MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_CONFLICT_ENGLISH_TITLE);
          $partPayId        = $this->getOrCreateOrderStatusId('MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PARTPAY_ID', MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PARTPAY_GERMAN_TITLE, MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PARTPAY_ENGLISH_TITLE);
          $refundedId       = $this->getOrCreateOrderStatusId('MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_REFUNDED_ID', MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_REFUNDED_GERMAN_TITLE, MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_REFUNDED_ENGLISH_TITLE);
        } else {
          require_once(dirname(__FILE__).'/../../../lang/'.$_SESSION['language'].'/modules/payment/mcp_service.php');
          
          $lastStatusArray = xtc_db_query('SELECT MAX(`orders_status_id`) last_id FROM '.TABLE_ORDERS_STATUS);
          $t               = xtc_db_fetch_array($lastStatusArray);
          $nextId          = $t['last_id'] + 1;

          $pendingPaymentId = $nextId + 1;
          $partPayId        = $nextId + 2;
          $processingId     = $nextId + 3;
          $cancelledId      = $nextId + 4;
          $paymentReviewId  = $nextId + 5;
          $conflictId       = $nextId + 6;
          $refundedId       = $nextId + 7;


          $this->_createOrderStatus($pendingPaymentId, 2, MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PENDING_PAYMENT_GERMAN_TITLE);
          $pendingPaymentId = $this->_createOrderStatus($pendingPaymentId, 1, MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PENDING_PAYMENT_ENGLISH_TITLE);

          $this->_createOrderStatus($partPayId, 2, MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PARTPAY_GERMAN_TITLE);
          $partPayId = $this->_createOrderStatus($partPayId, 1, MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PARTPAY_ENGLISH_TITLE);

          $this->_createOrderStatus($processingId, 2, MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PROCESSING_GERMAN_TITLE);
          $processingId = $this->_createOrderStatus($processingId, 1, MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PROCESSING_ENGLISH_TITLE);

          $this->_createOrderStatus($cancelledId, 2, MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_CANCELLED_GERMAN_TITLE);
          $cancelledId = $this->_createOrderStatus($cancelledId, 1, MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_CANCELLED_ENGLISH_TITLE);

          $this->_createOrderStatus($paymentReviewId, 2, MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PAYMENT_REVIEW_GERMAN_TITLE);
          $paymentReviewId = $this->_createOrderStatus($paymentReviewId, 1, MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PAYMENT_REVIEW_ENGLISH_TITLE);

          $this->_createOrderStatus($conflictId, 2, MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_CONFLICT_GERMAN_TITLE);
          $conflictId = $this->_createOrderStatus($conflictId, 1, MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_CONFLICT_ENGLISH_TITLE);

          $this->_createOrderStatus($refundedId, 2, MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_REFUNDED_GERMAN_TITLE);
          $refundedId = $this->_createOrderStatus($refundedId, 1, MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_REFUNDED_ENGLISH_TITLE);
        }

        $this->createConfigParameter('MODULE_PAYMENT_MCP_SERVICE_SORT_ORDER', '0', '6','0');
//        $this->createConfigParameter(self::CONFIG_NAME_BILLING_URL_CREDITCARD, '0', '6', '0');
//        $this->createConfigParameter(self::CONFIG_NAME_BILLING_URL_DEBIT, '0', '6', '0');
//        $this->createConfigParameter(self::CONFIG_NAME_BILLING_URL_SOFORT, '0', '6', '0');
//        $this->createConfigParameter(self::CONFIG_NAME_BILLING_URL_PREPAY, '0', '6', '0');
//        $this->createConfigParameter(self::CONFIG_NAME_REFRESH_INTERVAL, '0', '6', '0');
//        $this->createConfigParameter(self::CONFIG_NAME_CURRENT_VERSION, '2.1.0', '6', '0');
        $this->createConfigParameter('MODULE_PAYMENT_MCP_SERVICE_ACCOUNT_ID', '', '6', '0','');
        $this->createConfigParameter('MODULE_PAYMENT_MCP_SERVICE_ACCESS_KEY', '', '6', '0','');
        $this->createConfigParameter('MODULE_PAYMENT_MCP_SERVICE_PROJECT_CODE', '', '6', '0','');
        $this->createConfigParameter('MODULE_PAYMENT_MCP_SERVICE_PAYTEXT', '#ORDER#', '6', '0','');
        $this->createConfigParameter('MODULE_PAYMENT_MCP_SERVICE_THEME', 'x1', '6', '0','');
        $this->createConfigParameter('MODULE_PAYMENT_MCP_SERVICE_TESTMODE', 'True', '6', '0', 'xtc_cfg_select_option(array(\'True\',\'False\'),');
        $this->createConfigParameter('MODULE_PAYMENT_MCP_SERVICE_GFX', '', '6', '0','');
        $this->createConfigParameter('MODULE_PAYMENT_MCP_SERVICE_BGCOLOR', '', '6', '0','');
        $this->createConfigParameter('MODULE_PAYMENT_MCP_SERVICE_BGGFX', '', '6', '0','');
        $this->createConfigParameter('MODULE_PAYMENT_MCP_SERVICE_SECRET_FIELD', bin2hex(random_bytes(16)), '6', '0', '');
        $this->createConfigParameter('MODULE_PAYMENT_MCP_SERVICE_SECRET_FIELD_VALUE', bin2hex(random_bytes(32)), '6', '0', '');
        $this->createConfigParameter('MODULE_PAYMENT_MCP_SERVICE_STATUS', 'False', '6', '1', 'xtc_cfg_select_option(array(\'True\',\'False\'),');
        $this->createConfigParameter('MODULE_PAYMENT_MCP_SERVICE_EXPIRE_DAYS', '30', '6', '0','');
        $this->createConfigParameter('MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PENDING_PAYMENT_ID', $pendingPaymentId ,  '6', '0', 'xtc_cfg_pull_down_order_statuses(', 'xtc_get_order_status_name');
        $this->createConfigParameter('MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PROCESSING_ID', $processingId ,  '6', '0', 'xtc_cfg_pull_down_order_statuses(', 'xtc_get_order_status_name');
        $this->createConfigParameter('MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_CANCELLED_ID', $cancelledId ,  '6', '0', 'xtc_cfg_pull_down_order_statuses(', 'xtc_get_order_status_name');
        $this->createConfigParameter('MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PAYMENT_REVIEW_ID', $paymentReviewId ,  '6', '0', 'xtc_cfg_pull_down_order_statuses(', 'xtc_get_order_status_name');
        $this->createConfigParameter('MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_CONFLICT_ID', $conflictId,  '6', '0', 'xtc_cfg_pull_down_order_statuses(', 'xtc_get_order_status_name');
        $this->createConfigParameter('MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PARTPAY_ID', $partPayId,  '6', '0', 'xtc_cfg_pull_down_order_statuses(', 'xtc_get_order_status_name');
        $this->createConfigParameter('MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_REFUNDED_ID', $refundedId,  '6', '0', 'xtc_cfg_pull_down_order_statuses(', 'xtc_get_order_status_name');



        xtc_db_query("
            CREATE TABLE IF NOT EXISTS
              `micropayment_log` (
                  `id`       INT(11)     NOT NULL AUTO_INCREMENT PRIMARY KEY ,
                  `order_id` INT(11)     NOT NULL ,
                  `auth`     VARCHAR(64) NOT NULL ,
                  `amount`   INT(11)     NOT NULL ,
                  `function` VARCHAR(10) NOT NULL ,
                  `created`  TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP ,
                  `processed` TINYINT(1) NOT NULL DEFAULT 0 ,
                  INDEX (`order_id`)
              )"
        );
        xtc_db_query("
            CREATE TABLE IF NOT EXISTS
              `micropayment_orders` (
                  `order_id`        INT(11)     NOT NULL PRIMARY KEY,
                  `payment_method`  VARCHAR(20) NOT NULL,
                  `createdon`         TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP

              )"
        );

    }


    function check_is_service_installed()
    {
        $check_query = xtc_db_query("SELECT `configuration_value` FROM " . TABLE_CONFIGURATION . " WHERE `configuration_key` = 'MODULE_PAYMENT_MCP_SERVICE_STATUS'");
        return (xtc_db_num_rows($check_query) > 0) ? true : false;
    }

    function keys()
    {
        return array(
            'MODULE_PAYMENT_MCP_SERVICE_STATUS',
            'MODULE_PAYMENT_MCP_SERVICE_ACCOUNT_ID',
            'MODULE_PAYMENT_MCP_SERVICE_ACCESS_KEY',
            'MODULE_PAYMENT_MCP_SERVICE_PROJECT_CODE',
            'MODULE_PAYMENT_MCP_SERVICE_TESTMODE',
            'MODULE_PAYMENT_MCP_SERVICE_PAYTEXT',
            'MODULE_PAYMENT_MCP_SERVICE_THEME',
            'MODULE_PAYMENT_MCP_SERVICE_GFX',
            'MODULE_PAYMENT_MCP_SERVICE_BGGFX',
            'MODULE_PAYMENT_MCP_SERVICE_BGCOLOR',
            'MODULE_PAYMENT_MCP_SERVICE_EXPIRE_DAYS',
            'MODULE_PAYMENT_MCP_SERVICE_SECRET_FIELD',
            'MODULE_PAYMENT_MCP_SERVICE_SECRET_FIELD_VALUE',
            'MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PENDING_PAYMENT_ID',
            'MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PROCESSING_ID',
            'MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_CANCELLED_ID',
            'MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PAYMENT_REVIEW_ID',
            'MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_CONFLICT_ID',
            'MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PARTPAY_ID',
            'MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_REFUNDED_ID'
        );
    }


    function remove()
    {
        if ($this->isLastModul()) {
            xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE `configuration_key` LIKE 'MODULE_PAYMENT_MCP_SERVICE_%'");
        }
    }
}
