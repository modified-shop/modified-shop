<?php
/**
 *
 * @package    micropayment
 * @copyright  Copyright (c) 2022 Micropayment GmbH (http://www.micropayment.de)
 * @author     micropayment GmbH (TE) <support@micropayment.de>
 */
chdir('../../');
require_once('includes/application_top.php');
$method_class_file = DIR_FS_EXTERNAL.'micropayment/class.micropayment_method.php';
require_once($method_class_file);

define('MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_INVALID_REQUEST','INVALID_REQUEST');
define('MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_INVALID_PARAMETER','INVALID_REQUEST %s');
define('MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_LOCKED','ORDER_LOCKED');
define('MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_DATABASE_ERROR','DATABASE_ERROR');
define('MODULE_PAYMENT_MCP_NOTIFICATION_STATUS_OK_URL','STATUS=%s' . PHP_EOL . 'FORWARD=%s' . PHP_EOL .' URL=%s' . PHP_EOL . 'TARGET=_top');
define('MODULE_PAYMENT_MCP_NOTIFICATION_STATUS_OK','STATUS=%s');
define('MODULE_PAYMENT_MCP_NOTIFICATION_STATUS_ERROR','STATUS=%s' . PHP_EOL . 'MESSAGE=%s');
define('MODULE_PAYMENT_MCP_NOTIFICATION_STATUS_ERROR_WORKFLOW','STATUS=ERROR' . PHP_EOL . 'MESSAGE=EVENT-WORKFLOW-ERROR: %s -> %s');

define('MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_BILLING','Payment complete. %s %s Auth %s');
define('MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_INIT','Prepayment, outstanding. Deadline till %s');
define('MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_STORNO','Order canceled. Auth %s');
define('MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_REFUND','Order refunded. Refund amount: %s %s. Auth %s');
define('MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_EXPIRE','Payment deadline has expired.');
define('MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_BACKPAY','Redeposit of %s %s. Auth %s');
define('MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_PAYIN','Receipt of payment from %s %s. Auth %s');
define('MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_CHANGE','Payment has been reducted by  %s %s, paid: %s %s, still open is %s %s. Auth %s');
define('MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_EVENT_CONFLICT','EVENT-WORKFLOW-FAILURE: The logical cycle has been interrupted . %s cannot follow %s. Auth Code: %s');
define('MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_INFO','ERR: %s - %s');
define('MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_PAYMENT_CHANGED','Notification %s not applied, it does not match the payment method %s of the order. Amount %s. Auth %s');


if (defined('MODULE_PAYMENT_MCP_SERVICE_STATUS') 
    && isset($_REQUEST['function']) 
    && $_REQUEST['function'] == 'test'
    )
{
    require_once(DIR_FS_INC.'get_database_version.inc.php');
    $db_version  = get_database_version();
    $version     = $db_version['full'];
    $accKey      = MODULE_PAYMENT_MCP_SERVICE_ACCESS_KEY;
    $accId       = MODULE_PAYMENT_MCP_SERVICE_ACCOUNT_ID;
    $secretField = MODULE_PAYMENT_MCP_SERVICE_SECRET_FIELD;
    $secretValue = MODULE_PAYMENT_MCP_SERVICE_SECRET_FIELD_VALUE;
    
    $lastRefresh = '-';
    $interval = '0';
    $refreshQuery = xtc_db_query('SELECT * 
                                    FROM '.TABLE_CONFIGURATION.' 
                                   WHERE configuration_key = "MODULE_PAYMENT_MCP_SERVICE_REFRESH_INTERVAL"');
    if (xtc_db_num_rows($refreshQuery) > 0) {
      $refresh = xtc_db_fetch_array($refreshQuery);
      
      $lastRefresh = $refresh['last_modified'];
      $interval = $refresh['configuration_value'];
    }
    
    echo '<pre>';
    echo 'MICROPAYMENT GATEWAY TEST FUNCTION' . PHP_EOL;
    echo 'VERSION-SHOP: ' . $version . ' ; MOD: 2.3.6' . PHP_EOL;
    echo 'ACCOUNT-ID: ' . ((strlen($accId) > 2) ? substr($accId, 0, 1).str_repeat('x', strlen($accId) - 2).substr($accId, -1) : str_repeat('x', strlen($accId))) . PHP_EOL;
    echo 'ACCESSKEY: ' . ((strlen($accKey) > 2) ? substr($accKey, 0, 1).str_repeat('x', strlen($accKey) - 2).substr($accKey, -1) : str_repeat('x', strlen($accKey))) . PHP_EOL;
    echo 'SECRET_FIELD: ' . ($secretField !== '' ? '***configured***' : '***not configured***') . PHP_EOL;
    echo 'SECRET_VALUE: ' . ($secretValue !== '' ? '***configured***' : '***not configured***') . PHP_EOL;
    echo 'LAST_REFRESH: ' . $lastRefresh . ' ; INTERVAL: ' . $interval . 's' . PHP_EOL;
    echo '</pre>';
    exit();
}

class micropayment_callback
{
    const FORWARD          = 1;
    const FUNCTION_STORNO  = 'storno';
    const FUNCTION_BILLING = 'billing';
    const FUNCTION_BACKPAY = 'backpay';
    const FUNCTION_REFUND  = 'refund';
    const FUNCTION_INIT    = 'init';
    const FUNCTION_PAYIN   = 'payin';
    const FUNCTION_EXPIRE  = 'expire';
    const FUNCTION_CHANGE  = 'change';
    const FUNCTION_ERROR   = 'error';

    const STATUS_OK    = 'ok';
    const STATUS_ERROR = 'error';

    const REGEX_SIMPLE_TEXT = '/^([a-zA-Z0-9 .?\[\]_\-\.\:\,]+)$/';
    const REGEX_INTEGER     = '/^[\d]{1,}$/';

    var $allowedFunctions = array(
        self::FUNCTION_STORNO,
        self::FUNCTION_BACKPAY,
        self::FUNCTION_BILLING,
        self::FUNCTION_REFUND,
        self::FUNCTION_INIT,
        self::FUNCTION_PAYIN,
        self::FUNCTION_EXPIRE,
        self::FUNCTION_CHANGE,
        self::FUNCTION_ERROR
    );

    var $returnUrl     = null;
    var $returnMessage = null;
    var $returnStatus  = null;
    var $writeFailed   = false;

    static function processRequest()
    {
        if(defined('MODULE_PAYMENT_MCP_SERVICE_STATUS')) {
            $obj = new self();
            $obj->process();
        }
    }

    function process()
    {
        if(!$this->verifyRequest()) {
            $this->exitWithError(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_INVALID_REQUEST);
        }
        if (!$this->isOwnHandover()) {
            // an event of an earlier order with this number, the order now under it stays as it is
            $this->returnStatus = self::STATUS_OK;
        } elseif ($this->isMicropaymentPayment()) {
            $this->processFunction();
        } else {
            $this->recordPaymentChanged();
        }
        $this->sendStatus();

        // Sending new order Emails
/*        if($this->getParam('function',self::REGEX_SIMPLE_TEXT) == self::FUNCTION_BILLING) {
            $order = $this->fetchOrder();
            $order = $order['order'];

        }*/
    }

    function sendStatus()
    {
        if($this->returnStatus == self::STATUS_OK) {
            if($this->returnUrl) {
                $result = sprintf(
                    MODULE_PAYMENT_MCP_NOTIFICATION_STATUS_OK_URL,
                    strtoupper($this->returnStatus),
                    self::FORWARD,
                    $this->returnUrl
                );
            } else {
                $result = sprintf(
                    MODULE_PAYMENT_MCP_NOTIFICATION_STATUS_OK,
                    strtoupper($this->returnStatus)
                );
            }
        } else {
            $result = sprintf(
                MODULE_PAYMENT_MCP_NOTIFICATION_STATUS_ERROR,
                strtoupper($this->returnStatus),
                urlencode($this->returnMessage)
            );
        }
        echo $result;
        exit();
    }

    /**
     * @param $key
     *
     * @param $allowed
     *
     * @return null|string
     */
    function getParam($key,$allowed)
    {
        if(isset($_REQUEST[$key]) && is_string($_REQUEST[$key])) {
            if(is_array($allowed) && in_array($_REQUEST[$key],$allowed,true)) {
                return $_REQUEST[$key];
            } elseif(!is_array($allowed) && preg_match($allowed,$_REQUEST[$key])) {
                return $_REQUEST[$key];
            } else {
                $this->exitWithError(sprintf(
                    MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_INVALID_PARAMETER,
                    $key)
                );
            }
        } else {
            $this->exitWithError(sprintf(
                MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_INVALID_PARAMETER,
                $key)
            );
        }
        $this->exitWithError(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_INVALID_REQUEST);
    }

    function exitWithError($error)
    {
        $this->returnStatus  = self::STATUS_ERROR;
        $this->returnMessage = $error;
        $this->sendStatus();
    }

    function exitSuccess()
    {
        $url = xtc_href_link(
            FILENAME_CHECKOUT_PROCESS,
            '',
            'SSL',
            true
        );

        echo sprintf(
            MODULE_PAYMENT_MCP_NOTIFICATION_STATUS_OK_URL,
            self::STATUS_OK,
            self::FORWARD,
            $url
        );
        exit();
    }

    function fetchOrder()
    {
        $order_query  = xtc_db_query(
            sprintf(
                'SELECT * FROM %s WHERE `orders_id` = "%s"',
                TABLE_ORDERS,
                xtc_db_prepare_input(
                    $this->getParam('orderid',
                        self::REGEX_INTEGER
                    )
                )
            )
        );

        $order = xtc_db_fetch_array($order_query);

        $total_query = xtc_db_query(
            sprintf(
                'SELECT `value` FROM %s WHERE `orders_id` = "%s"',
                TABLE_ORDERS_TOTAL,
                xtc_db_prepare_input(
                    $this->getParam('orderid',
                        self::REGEX_INTEGER
                    )
                )
            )
        );
        $total = xtc_db_fetch_array($total_query);
        $total = $total['value'];
        return array(
            'order' => $order,
            'total' => $total
        );
    }

    // the handover sends the date of its order; an event without it comes from a handover before that
    function isOwnHandover()
    {
        if (!isset($_REQUEST['orderdate'])) {
            return true;
        }
        $aOrder = $this->fetchOrder();

        return (is_array($aOrder['order'])
                && $this->getParam('orderdate',self::REGEX_INTEGER) === preg_replace('/[^0-9]/', '', (string)$aOrder['order']['date_purchased'])
                );
    }

    // the admin changes the payment method of an order, the mapping of the started payment stays
    function isMicropaymentPayment()
    {
        $aOrder = $this->fetchOrder();

        $mapping_query = xtc_db_query(
            sprintf(
                'SELECT `payment_method` FROM `micropayment_orders` WHERE `order_id` = "%s"',
                (int)$this->getParam('orderid',self::REGEX_INTEGER)
            )
        );
        $mapping = xtc_db_fetch_array($mapping_query);

        return (is_array($aOrder['order'])
                && is_array($mapping)
                && $mapping['payment_method'] === $aOrder['order']['payment_class']
                );
    }

    // only noted for the reconciliation, the order keeps its status
    function recordPaymentChanged()
    {
        $aOrder   = $this->fetchOrder();
        $currency = '';
        if (isset($_REQUEST['currency']) && is_string($_REQUEST['currency']) && preg_match(self::REGEX_SIMPLE_TEXT, $_REQUEST['currency'])) {
            $currency = $_REQUEST['currency'];
        }

        $comment = sprintf(
            MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_PAYMENT_CHANGED,
            $this->getParam('function',$this->allowedFunctions),
            $aOrder['order']['payment_class'],
            trim(($this->getParam('amount',self::REGEX_INTEGER)/100).' '.$currency),
            $this->getParam('auth',self::REGEX_SIMPLE_TEXT)
        );
        $sql_data_array = array(
            'orders_id'         => $this->getParam('orderid',self::REGEX_INTEGER),
            'orders_status_id'  => $aOrder['order']['orders_status'],
            'date_added'        => 'now()' ,
            'customer_notified' => 0,
            'comments'          => $comment
        );
        xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array);
        $this->returnStatus = self::STATUS_OK;
    }

    function verifyRequest()
    {
        $ok          = true;
        $data        = $_REQUEST;
        $secretField = MODULE_PAYMENT_MCP_SERVICE_SECRET_FIELD;
        $secretValue = MODULE_PAYMENT_MCP_SERVICE_SECRET_FIELD_VALUE;

        if(!isset($data[$secretField]) || !is_string($data[$secretField])) {
            $this->exitWithError(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_INVALID_REQUEST);
        }
        if(!hash_equals((string)$secretValue, $data[$secretField])) {
            $this->exitWithError(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_INVALID_REQUEST);
        }

        foreach($data as $key=>$value) {
            switch($key) {
                case 'auth':
                    if(!is_string($value) || !preg_match(self::REGEX_SIMPLE_TEXT,$value)) {
                        $this->exitWithError(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_INVALID_REQUEST);
                    }
                break;
                case 'orderid':
                    if(!is_string($value) || !preg_match(self::REGEX_INTEGER,$value)) {
                        $this->exitWithError(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_INVALID_REQUEST);
                    }
                break;
                case 'amount':
                    if(!is_string($value) || !preg_match(self::REGEX_INTEGER,$value)) {
                        $this->exitWithError(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_INVALID_REQUEST);
                    }
                break;
                case 'function':
                    if(!is_string($value) || !in_array($value,$this->allowedFunctions,true)) {
                        $this->exitWithError(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_INVALID_REQUEST);
                    }
                break;
            }
        }
        $order_query  = xtc_db_query(
            sprintf(
                'SELECT * FROM %s WHERE `orders_id` = "%s"',
                TABLE_ORDERS,
                xtc_db_prepare_input(
                    $this->getParam(
                        'orderid',
                        self::REGEX_INTEGER
                    )
                )
            )
        );

        if($ok && (xtc_db_num_rows($order_query) != 1)) {
            $this->exitWithError(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_INVALID_REQUEST);
        }
        return $ok;
    }

    function processFunction()
    {
        // one notification per order at a time, a redelivery waits for the first one
        if (!micropayment_helper::lockOrder($this->getParam('orderid',self::REGEX_INTEGER), 10)) {
            $this->exitWithError(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_LOCKED);
        }

        $aOrder    = $this->fetchOrder();
        $order     = $aOrder['order'];
        $lastEvent = $this->getLastEventFromMicropaymentLog();
        $function  = $this->getParam('function',$this->allowedFunctions);

        // a parallel expire may have removed the order while this one waited
        if (!is_array($order)) {
            $this->exitWithError(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_INVALID_REQUEST);
        }

        // a redelivery gets the same answer, its effects are not repeated
        $processed_column = $this->checkProcessedColumn();
        if ($processed_column === null) {
            // without the check a redelivery would be handled again
            $this->exitWithError(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_DATABASE_ERROR);
        }
        if ($processed_column && $this->isProcessedEvent($function)) {
            // a delivery after a failed state write sets it now, history and mails are not repeated
            if (!$this->setPaymentState($function, true)) {
                $this->exitWithError(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_DATABASE_ERROR);
            }
            $this->returnStatus = self::STATUS_OK;
            if (in_array($function, array(self::FUNCTION_BILLING, self::FUNCTION_INIT), true)) {
                $this->returnUrl = xtc_href_link(FILENAME_CHECKOUT_PROCESS, '', 'SSL',true);
            }
            return true;
        }

        // logged before it is handled, cleanup and payment selection keep an order with a running event
        $log_id = $this->addToMicropaymentLog($processed_column);
        if ($log_id === false) {
            $this->exitWithError(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_DATABASE_ERROR);
        }

        if(!$this->checkEventState($lastEvent,$function)) {
            $this->setOrderInConflict($lastEvent);
        }

        switch($function) {
            case self::FUNCTION_BILLING:
                $customer_notification = 0;
                $order_status          = MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PROCESSING_ID;
                $comment = sprintf(
                    MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_BILLING,
                    $this->getParam('amount',self::REGEX_INTEGER)/100,
                    $this->getParam('currency',self::REGEX_SIMPLE_TEXT),
                    $this->getParam('auth',self::REGEX_SIMPLE_TEXT)
                );
                $sql_data_array = array(
                    'orders_id'         => $this->getParam('orderid',self::REGEX_INTEGER),
                    'orders_status_id'  => $order_status,
                    'date_added'        => 'now()' ,
                    'customer_notified' => $customer_notification ,
                    'comments'          => $comment
                );
                $this->checkWrite(xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array));
                $this->checkWrite($this->setOrderStatus($this->getParam('orderid',self::REGEX_INTEGER),$order_status));

                // sent once the payment is recorded, a failed write is answered before the mail went out
                if (!$this->writeFailed) {
                    try {
                        $this->sendNewOrderEmail();
                    } catch(Exception $e) {
                        
                    }
                }

                $this->returnStatus = self::STATUS_OK;
                $this->returnUrl    = xtc_href_link(FILENAME_CHECKOUT_PROCESS, '', 'SSL',true);
            break;
            case self::FUNCTION_INIT:
                $order_status = MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PENDING_PAYMENT_ID;
                $comment      = sprintf(
                    MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_INIT,
                    $this->getParam('expire',self::REGEX_SIMPLE_TEXT),
                    $this->getParam('auth',self::REGEX_SIMPLE_TEXT)
                );
                $sql_data_array = array(
                    'orders_id'         => $this->getParam('orderid',self::REGEX_INTEGER),
                    'orders_status_id'  => $order_status,
                    'date_added'        => 'now()' ,
                    'customer_notified' => 0,
                    'comments'          => $comment
                );
                $this->checkWrite(xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array));
                $this->checkWrite($this->setOrderStatus($this->getParam('orderid',self::REGEX_INTEGER),$order_status));

                $this->returnStatus = self::STATUS_OK;
                $this->returnUrl    = xtc_href_link(FILENAME_CHECKOUT_PROCESS, '', 'SSL',true);
            break;
            case self::FUNCTION_STORNO:
                $order_status          = MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_CANCELLED_ID;
                $comment = sprintf(
                    MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_STORNO,
                    $this->getParam('auth',self::REGEX_SIMPLE_TEXT)
                );
                $sql_data_array = array(
                    'orders_id'         => $this->getParam('orderid',self::REGEX_INTEGER),
                    'orders_status_id'  => $order_status,
                    'date_added'        => 'now()' ,
                    'customer_notified' => 0,
                    'comments'          => $comment
                );
                $this->checkWrite(xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array));
                $this->checkWrite($this->setOrderStatus($this->getParam('orderid',self::REGEX_INTEGER),$order_status));
                $this->returnStatus = self::STATUS_OK;
            break;
            case self::FUNCTION_REFUND:
                $order_status          = MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_REFUNDED_ID;
                $comment = sprintf(
                    MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_REFUND,
                    ($this->getParam('amount',self::REGEX_INTEGER)/100),
                    $this->getParam('currency',self::REGEX_SIMPLE_TEXT),
                    $this->getParam('auth',self::REGEX_SIMPLE_TEXT)
                );
                $sql_data_array = array(
                    'orders_id'         => $this->getParam('orderid',self::REGEX_INTEGER),
                    'date_added'        => 'now()' ,
                    'orders_status_id'  => $order_status,
                    'customer_notified' => 0,
                    'comments'          => $comment
                );
                $this->checkWrite(xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array));
                $this->checkWrite($this->setOrderStatus($this->getParam('orderid',self::REGEX_INTEGER),$order_status));
                $this->returnStatus = self::STATUS_OK;
            break;
            case self::FUNCTION_EXPIRE:
                $order_status = MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_CANCELLED_ID;
                $order_id     = $this->getParam('orderid',self::REGEX_INTEGER);
                $comment      = sprintf(
                    MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_EXPIRE,
                    $this->getParam('auth',self::REGEX_SIMPLE_TEXT)
                );

                $sql_data_array = array(
                    'orders_id'         => $order_id,
                    'orders_status_id'  => $order_status,
                    'date_added'        => 'now()' ,
                    'customer_notified' => 0,
                    'comments'          => $comment
                );
                xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array);

                require_once(DIR_FS_INC.'xtc_remove_order.inc.php');
                xtc_remove_order((int)$order_id, ((STOCK_LIMITED == 'true') ? 'on' : false), ((STOCK_CHECKOUT_UPDATE_PRODUCTS_STATUS == 'true') ? true : false), true);
                xtc_db_query(sprintf('DELETE FROM micropayment_orders WHERE order_id = "%s"',$order_id));
                xtc_db_query(sprintf('DELETE FROM micropayment_log WHERE order_id = "%s"',$order_id));
                $this->returnStatus = self::STATUS_OK;
            break;
            case self::FUNCTION_BACKPAY:
                $order_status          = MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PAYMENT_REVIEW_ID;
                $comment = sprintf(
                    MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_BACKPAY,
                    ($this->getParam('amount',self::REGEX_INTEGER)/100),
                    $this->getParam('currency',self::REGEX_SIMPLE_TEXT),
                    $this->getParam('auth',self::REGEX_SIMPLE_TEXT)
                );
                $sql_data_array = array(
                    'orders_id'         => $this->getParam('orderid',self::REGEX_INTEGER),
                    'orders_status_id'  => $order_status,
                    'date_added'        => 'now()' ,
                    'customer_notified' => 0,
                    'comments'          => $comment
                );
                $this->checkWrite(xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array));
                $this->checkWrite($this->setOrderStatus($this->getParam('orderid',self::REGEX_INTEGER),$order_status));
                $this->returnStatus = self::STATUS_OK;
            break;
            case self::FUNCTION_PAYIN:
                $order_status = MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PARTPAY_ID;
                $comment = sprintf(
                    MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_PAYIN,
                    ($this->getParam('amount',self::REGEX_INTEGER)/100),
                    $this->getParam('currency',self::REGEX_SIMPLE_TEXT),
                    $this->getParam('auth',self::REGEX_SIMPLE_TEXT)
                );

                $sql_data_array = array(
                    'orders_id'         => $this->getParam('orderid',self::REGEX_INTEGER),
                    'orders_status_id'  => $order_status,
                    'date_added'        => 'now()',
                    'customer_notified' => 0,
                    'comments'          => $comment
                );
                $this->checkWrite(xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array));
                $this->checkWrite($this->setOrderStatus($this->getParam('orderid',self::REGEX_INTEGER),$order_status));
                $this->returnStatus = self::STATUS_OK;
            break;
            case self::FUNCTION_CHANGE:
                $order_status = MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PAYMENT_REVIEW_ID;
                $comment = sprintf(
                    MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_CHANGE,
                    ($this->getParam('amount',self::REGEX_INTEGER)/100),$this->getParam('currency',self::REGEX_SIMPLE_TEXT),
                    ($this->getParam('paidamount',self::REGEX_INTEGER)/100),$this->getParam('currency',self::REGEX_SIMPLE_TEXT),
                    ($this->getParam('openamount',self::REGEX_INTEGER)/100),$this->getParam('currency',self::REGEX_SIMPLE_TEXT),
                    $this->getParam('auth',self::REGEX_SIMPLE_TEXT)
                );

                $sql_data_array = array(
                    'orders_id'         => $this->getParam('orderid',self::REGEX_INTEGER),
                    'orders_status_id'  => $order_status,
                    'date_added'        => 'now()' ,
                    'customer_notified' => 0,
                    'comments'          => $comment
                );
                $this->checkWrite(xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array));
                $this->checkWrite($this->setOrderStatus($this->getParam('orderid',self::REGEX_INTEGER),$order_status));
                $this->returnStatus = self::STATUS_OK;
            break;
            case self::FUNCTION_ERROR:
                $order_status = MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PAYMENT_REVIEW_ID;
                $comment = sprintf(
                    MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_INFO,
                    $this->getParam('errorcode',self::REGEX_SIMPLE_TEXT),
                    $this->getParam('errormessage',self::REGEX_SIMPLE_TEXT)
                );

                $sql_data_array = array(
                    'orders_id'         => $this->getParam('orderid',self::REGEX_INTEGER),
                    'orders_status_id'  => $order_status,
                    'date_added'        => 'now()' ,
                    'customer_notified' => 0,
                    'comments'          => $comment
                );
                $this->checkWrite(xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array));
                $this->checkWrite($this->setOrderStatus($this->getParam('orderid',self::REGEX_INTEGER),$order_status));
                $this->returnStatus = self::STATUS_OK;
                break;
            default:
                $this->returnStatus = self::STATUS_ERROR;
            break;
        }

        // a failed write leaves the event unmarked, the next delivery applies it again
        if ($this->writeFailed) {
            $this->exitWithError(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_DATABASE_ERROR);
        }
        // the return completes the checkout only with this state, see micropayment_method::before_process()
        $state_saved = ($this->returnStatus != self::STATUS_OK || $this->setPaymentState($function));
        // expire removed the log
        $marked = true;
        if ($processed_column && $this->returnStatus == self::STATUS_OK && $function != self::FUNCTION_EXPIRE) {
            xtc_db_query(sprintf('UPDATE `micropayment_log` SET `processed` = 1 WHERE `id` = "%s"', (int)$log_id), 'db_link', $mark_info);
            $marked = ($mark_info['success'] === true && $mark_info['affected_rows'] == 1);
        }
        // the event is marked, its next delivery only sets the state; without the order state columns the mark is
        // what the return reads, an unmarked event is applied again by the next delivery
        if ($processed_column && ($state_saved !== true || ($marked !== true && xtc_order_state_available() !== true))) {
            $this->exitWithError(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_DATABASE_ERROR);
        }
        return true;
    }

    function addToMicropaymentLog($processed_column = false)
    {
        xtc_db_query(
            sprintf(
                'INSERT INTO micropayment_log (`order_id`,`auth`,`amount`,`function`%s) VALUES ("%s","%s","%s","%s"%s)',
                ($processed_column ? ',`processed`' : ''),
                xtc_db_prepare_input($this->getParam('orderid',self::REGEX_INTEGER)),
                xtc_db_prepare_input($this->getParam('auth',self::REGEX_SIMPLE_TEXT)),
                xtc_db_prepare_input($this->getParam('amount',self::REGEX_INTEGER)),
                xtc_db_prepare_input($this->getParam('function',$this->allowedFunctions)),
                ($processed_column ? ',0' : '')
            ),
            'db_link',
            $log_info
        );
        // result and id of this statement, the query hooks may run statements of their own and change the return value
        return ($log_info['success'] === true) ? (int)$log_info['insert_id'] : false;
    }

    function getLastEventFromMicropaymentLog()
    {
        $orderid = $this->getParam('orderid',self::REGEX_INTEGER);
        $event = xtc_db_query(sprintf('SELECT `function` FROM `micropayment_log` WHERE `order_id` = "%s" ORDER BY `created` DESC, `id` DESC LIMIT 1',xtc_db_prepare_input($orderid)));
        $event = xtc_db_fetch_array($event);

        if(is_array($event) && isset($event['function'])) {
            return $event['function'];
        }

        return null;
    }

    // older rows record attempts, the column marks the handled events; null when the table cannot be read
    function checkProcessedColumn()
    {
        $check_query = xtc_db_query("SHOW COLUMNS FROM `micropayment_log` LIKE 'processed'");
        if ($check_query === false) {
            return null;
        }
        if (xtc_db_num_rows($check_query) < 1) {
            // the versions before the column logged an event before they handled it, without checking the writes;
            // the default marks their rows in the same statement: reported, but a redelivery is handled again
            xtc_db_query("ALTER TABLE `micropayment_log` ADD `processed` TINYINT(1) NOT NULL DEFAULT 2");
            $check_query = xtc_db_query("SHOW COLUMNS FROM `micropayment_log` LIKE 'processed'");
            if ($check_query === false) {
                return null;
            }
        }
        $column = xtc_db_fetch_array($check_query);
        if (!is_array($column)) {
            return false;
        }
        // a row written without the column is not handled
        if ((string)$column['Default'] !== '0') {
            xtc_db_query("ALTER TABLE `micropayment_log` ALTER `processed` SET DEFAULT 0");
        }
        return true;
    }

    // the event workflow allows these once per transaction, an identical one is a redelivery
    function isProcessedEvent($function)
    {
        if (!in_array($function, array(self::FUNCTION_INIT, self::FUNCTION_BILLING, self::FUNCTION_REFUND, self::FUNCTION_STORNO), true)) {
            return false;
        }

        $auth   = $this->getParam('auth',self::REGEX_SIMPLE_TEXT);
        $amount = (int)$this->getParam('amount',self::REGEX_INTEGER);

        $event_query = xtc_db_query(
            sprintf(
                'SELECT `auth`, `amount` FROM `micropayment_log` WHERE `order_id` = "%s" AND `function` = "%s" AND `processed` = 1',
                (int)$this->getParam('orderid',self::REGEX_INTEGER),
                xtc_db_input($function)
            )
        );
        while ($event = xtc_db_fetch_array($event_query)) {
            // compared here, the column collation ignores case and trailing spaces
            if ($event['auth'] === $auth && (int)$event['amount'] === $amount) {
                return true;
            }
        }

        return false;
    }

    function checkEventState($actualEvent,$newEvent)
    {
        return true;
        switch($actualEvent) {
            case 'new':
                if(!in_array($newEvent,array('init','billing','error'))) {
                    return false;
                }
            break;
            case self::FUNCTION_INIT:
                if(!in_array($newEvent,array('payin','expire','change','error'))) {
                    return false;
                }
            break;
            case self::FUNCTION_PAYIN:
                if(!in_array($newEvent,array('payin','billing','expire','change','error'))) {
                    return false;
                }
            break;
            case self::FUNCTION_BILLING:
                if(!in_array($newEvent,array('refund','storno','error'))) {
                    return false;
                }
            break;
            case self::FUNCTION_REFUND:
                if(!in_array($newEvent,array('storno','error'))) {
                    return false;
                }
            break;
            case self::FUNCTION_STORNO:
                if(!in_array($newEvent,array('backpay','error'))) {
                    return false;
                }
            break;
            case self::FUNCTION_BACKPAY:
                if(!in_array($newEvent,array('backpay','error'))) {
                    return false;
                }
            break;
            case self::FUNCTION_EXPIRE:
                if(!in_array($newEvent,array('refund','error'))) {
                    return false;
                }
            break;
            case self::FUNCTION_CHANGE:
                if(!in_array($newEvent,array('payin','expire','change','error'))) {
                    return false;
                }
            break;
            case self::FUNCTION_ERROR:
                return true;
            break;

        }
        return true;
    }

    function setOrderInConflict($old)
    {
        $order_id              = $this->getParam('orderid',self::REGEX_INTEGER);
        $order_status          = MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_CONFLICT_ID;
        $comment               = sprintf(
            MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_EVENT_CONFLICT,
            $this->getParam('function',self::REGEX_SIMPLE_TEXT),
            $old,
            $this->getParam('auth',self::REGEX_SIMPLE_TEXT)
        );


        $sql_data_array = array(
            'orders_id'         => $order_id,
            'orders_status_id'  => $order_status,
            'date_added'        => 'now()' ,
            'customer_notified' => 0,
            'comments'          => $comment
        );
        xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array);
        $this->setOrderStatus($order_id,$order_status);
        echo sprintf(
            MODULE_PAYMENT_MCP_NOTIFICATION_STATUS_ERROR_WORKFLOW,
            $old,
            $this->getParam('function',self::REGEX_SIMPLE_TEXT)
        );
        exit();
    }

    // billing is the payment, init the prepayment micropayment accepted, storno ends one before its payment;
    // a captured payment keeps its state, the other events change only the order status. The state is the one the
    // event and the processed events of the order stand for, a repair takes only the processed ones. False when the
    // order does not have the state afterwards
    function setPaymentState($function, $repair = false)
    {
        require_once(DIR_FS_INC.'xtc_set_order_state.inc.php');

        $states = array(
            self::FUNCTION_BILLING => ORDER_PAYMENT_STATE_CAPTURED,
            self::FUNCTION_INIT    => ORDER_PAYMENT_STATE_AUTHORIZED,
            self::FUNCTION_STORNO  => ORDER_PAYMENT_STATE_DECLINED,
        );
        if (!isset($states[$function])) {
            return true;
        }
        // files uploaded before the database update: there is no state to record, the return reads the marked event
        $state_available = xtc_order_state_available();
        if ($state_available === null) {
            return false;
        }
        if ($state_available === false) {
            return true;
        }

        $order_id = $this->getParam('orderid',self::REGEX_INTEGER);
        $reference = 'micropayment '.$function.' '.$this->getParam('auth',self::REGEX_SIMPLE_TEXT);
        // the processed events count as well, also one whose state is still missing; a redelivery is one of them
        $target = micropayment_helper::getLoggedPaymentState($order_id, (($repair === true) ? '' : $function));
        if ($target === null) {
            return false;
        }
        if ($target === (int)ORDER_PAYMENT_STATE_NONE) {
            return true;
        }
        if ($repair === true || $target !== (int)$states[$function]) {
            $reference .= ' (state from the processed events)';
        }

        // a storno ends the prepayment, an init delivered after it does not open it again
        $from = array();
        $accepted = array($target, (int)ORDER_PAYMENT_STATE_CAPTURED);
        if ($target === (int)ORDER_PAYMENT_STATE_AUTHORIZED) {
            $from = array('payment' => array(
                ORDER_PAYMENT_STATE_NONE,
                ORDER_PAYMENT_STATE_REQUESTED,
                ORDER_PAYMENT_STATE_CUSTOMER_ACTION,
                ORDER_PAYMENT_STATE_UNKNOWN,
                ORDER_PAYMENT_STATE_IN_REVIEW,
                ORDER_PAYMENT_STATE_AUTHORIZED,
            ));
            $accepted[] = (int)ORDER_PAYMENT_STATE_DECLINED;
        }
        xtc_set_order_state($order_id, $from, array('payment' => $target), 'callback', $reference);

        // read back, the setter also answers false for a state that was there already
        $state = xtc_get_order_state($order_id);
        if ($state === false) {
            return false;
        }

        return in_array($state['payment'], $accepted, true);
    }

    // xtc_db_query() reports a failed statement only by its result
    function checkWrite($result)
    {
        if ($result === false) {
            $this->writeFailed = true;
        }
    }

    function setOrderStatus($orderId,$status)
    {
        return xtc_db_query(
            sprintf(
                'UPDATE ' . TABLE_ORDERS . '
                SET `orders_status` = "%s",
                `last_modified` = NOW() WHERE `orders_id` = "%s"',
                xtc_db_prepare_input($status),
                xtc_db_prepare_input($orderId)
            )
        );
    }

    function sendNewOrderEmail()
    {
        require_once(DIR_FS_INC.'send_order_mail.inc.php');

        $orders_id = $this->getParam('orderid',self::REGEX_INTEGER);

        if (send_order_mail($orders_id) !== true) {
            return;
        }

        // send_order.php runs the afterbuy export and the merchant copy regardless of
        // SEND_EMAILS, so it has to be entered either way. Only the history entry
        // depends on the setting, or it would claim a mail that never went out.
        if (SEND_EMAILS != 'true') {
            return;
        }

        $orders_query = xtc_db_query(
            sprintf(
                'SELECT `orders_status` FROM ' . TABLE_ORDERS . ' WHERE `orders_id` = "%s"',
                xtc_db_prepare_input($orders_id)
            )
        );
        if (xtc_db_num_rows($orders_query) < 1) {
            return;
        }
        $orders = xtc_db_fetch_array($orders_query);

        $sql_data_array = array(
            'orders_id' => (int)$orders_id,
            'orders_status_id' => (int)(($orders['orders_status'] < 1) ? DEFAULT_ORDERS_STATUS_ID : $orders['orders_status']),
            'date_added' => 'now()',
            'customer_notified' => 1,
            'comments' => 'new order email send by notification from micropayment',
        );
        xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array);
    }
}

micropayment_callback::processRequest();
