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
    && $_REQUEST['function'] === 'test'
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
    echo 'VERSION-SHOP: ' . $version . ' ; MOD: 2.3.0' . PHP_EOL;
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
        try {
            $this->processFunction();
        } catch (Exception $error) {
            error_log('Micropayment callback: '.$error->getMessage());
            $this->exitWithError(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_DATABASE_ERROR);
        }
        $this->sendStatus();
    }

    function sendStatus()
    {
        micropayment_helper::unlockOrder();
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

    function verifyRequest()
    {
        if (!defined('MODULE_PAYMENT_MCP_SERVICE_SECRET_FIELD') || !defined('MODULE_PAYMENT_MCP_SERVICE_SECRET_FIELD_VALUE')) {
            $this->exitWithError(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_INVALID_REQUEST);
        }

        $ok          = true;
        $data        = $_REQUEST;
        $secretField = MODULE_PAYMENT_MCP_SERVICE_SECRET_FIELD;
        $secretValue = MODULE_PAYMENT_MCP_SERVICE_SECRET_FIELD_VALUE;

        if($secretField === '' || $secretValue === '' || !isset($data[$secretField]) || !is_string($data[$secretField])) {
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
        return $ok;
    }

    function processFunction()
    {
        $function = $this->getParam('function', $this->allowedFunctions);
        $order_id = (int)$this->getParam('orderid', self::REGEX_INTEGER);
        $auth = $this->getParam('auth', self::REGEX_SIMPLE_TEXT);
        $amount = $this->getParam('amount', self::REGEX_INTEGER);
        if ($order_id < 1 || $order_id > 2147483647 || (float)$amount > 2147483647 || strlen($auth) > 64) {
            $this->exitWithError(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_INVALID_REQUEST);
        }
        $amount = (int)$amount;
        if (!micropayment_helper::lockOrder($order_id, 10)) {
            $this->exitWithError(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_LOCKED);
        }

        $order = micropayment_helper::eventOrder($order_id);
        micropayment_helper::requireEventSchema();
        $pending = micropayment_helper::pendingEvent($order_id);
        if ($pending !== false) {
            throw micropayment_helper::reconciliationError($order_id, $pending['id']);
        }
        if ($order === false) {
            if ($function === self::FUNCTION_EXPIRE
                && micropayment_helper::matchingEvent($order_id, $function, $auth, $amount, 1) !== false) {
                $this->returnStatus = self::STATUS_OK;
                return;
            }
            $this->exitWithError(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_INVALID_REQUEST);
        }
        if (!micropayment_helper::isPaymentClass($order['payment_method'])) {
            $this->exitWithError(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_INVALID_REQUEST);
        }

        if ($order['payment_class'] !== $order['payment_method']) {
            $this->recordPaymentChanged($order_id, $order, $function, $auth, $amount);
            $this->returnStatus = self::STATUS_OK;
            return;
        }

        $forward = in_array($function, array(self::FUNCTION_BILLING, self::FUNCTION_INIT), true);
        $once = $forward || in_array($function, array(self::FUNCTION_REFUND, self::FUNCTION_STORNO, self::FUNCTION_EXPIRE), true);
        if ($once) {
            if (micropayment_helper::matchingEvent($order_id, $function, $auth, $amount, 1) !== false) {
                $this->eventResponse($forward);
                return;
            }
            // An older attempt does not establish whether history, stock or mail was changed.
            $legacy_attempt = micropayment_helper::matchingEvent($order_id, $function, $auth, $amount, 0);
            if ($legacy_attempt !== false) {
                throw micropayment_helper::reconciliationError($order_id, $legacy_attempt['id']);
            }
        }

        list($status, $comment) = $this->eventDetails($function, $auth, $amount);
        $event_id = micropayment_helper::reserveEvent($order_id, $function, $auth, $amount);
        $where = $this->paymentWhere($order_id, $order);
        try {
            $this->writeEventHistory($where, $status, $comment);
            if ($function === self::FUNCTION_EXPIRE) {
                micropayment_helper::removePaymentOrder($order_id, $order['payment_class'], true, $event_id);
            } else {
                micropayment_helper::eventQuery("UPDATE ".TABLE_ORDERS." o JOIN micropayment_orders p ON p.order_id = o.orders_id
                                                    SET o.orders_status = ".(int)$status.", o.last_modified = NOW() WHERE ".$where, $info);
                if ($info['affected_rows'] != 1
                    && micropayment_helper::eventRow("SELECT o.orders_id FROM ".TABLE_ORDERS." o
                                                       JOIN micropayment_orders p ON p.order_id = o.orders_id
                                                      WHERE ".$where." AND o.orders_status = ".(int)$status) === false) {
                    throw new Exception('Micropayment status could not be saved');
                }
                micropayment_helper::finishEvent($event_id);
            }
        } catch (Exception $error) {
            throw micropayment_helper::reconciliationError($order_id, $event_id);
        }

        // The confirmation and Afterbuy run once the payment and its marker are durable.
        if ($function === self::FUNCTION_BILLING) {
            try {
                $this->sendNewOrderEmail();
            } catch (Exception $error) {
                error_log('Micropayment confirmation could not be sent for order '.$order_id);
            }
        }
        $this->eventResponse($forward);
    }

    function paymentWhere($order_id, $order)
    {
        return "o.orders_id = ".(int)$order_id."
                AND BINARY o.payment_class = ".micropayment_helper::eventQuote($order['payment_class'])."
                AND BINARY p.payment_method = ".micropayment_helper::eventQuote($order['payment_method']);
    }

    function writeEventHistory($where, $status, $comment)
    {
        micropayment_helper::eventQuery(
            "INSERT INTO ".TABLE_ORDERS_STATUS_HISTORY." (orders_id, orders_status_id, date_added, customer_notified, comments)
                  SELECT o.orders_id, ".(int)$status.", NOW(), 0, ".micropayment_helper::eventQuote($comment)."
                    FROM ".TABLE_ORDERS." o JOIN micropayment_orders p ON p.order_id = o.orders_id WHERE ".$where, $info
        );
        if ($info['affected_rows'] != 1) {
            throw new Exception('Micropayment order history could not be written');
        }
    }

    function recordPaymentChanged($order_id, $order, $function, $auth, $amount)
    {
        $currency = '';
        if (isset($_REQUEST['currency']) && is_string($_REQUEST['currency']) && preg_match(self::REGEX_SIMPLE_TEXT, $_REQUEST['currency'])) {
            $currency = $_REQUEST['currency'];
        }
        $comment = sprintf(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_PAYMENT_CHANGED,
            $function, $order['payment_class'], trim(($amount / 100).' '.$currency), $auth);
        if (micropayment_helper::eventRow("SELECT orders_status_history_id FROM ".TABLE_ORDERS_STATUS_HISTORY."
                                           WHERE orders_id = ".(int)$order_id." AND BINARY comments = ".micropayment_helper::eventQuote($comment)."
                                           LIMIT 1") === false) {
            $this->writeEventHistory($this->paymentWhere($order_id, $order)." AND o.orders_status = ".(int)$order['orders_status'],
                                     $order['orders_status'], $comment);
        }
    }

    function eventResponse($forward)
    {
        $this->returnStatus = self::STATUS_OK;
        if ($forward) {
            $this->returnUrl = xtc_href_link(FILENAME_CHECKOUT_PROCESS, '', 'SSL', true);
        }
    }

    function eventDetails($function, $auth, $amount)
    {
        $amount = $amount / 100;
        $currency = '';
        if (in_array($function, array(self::FUNCTION_BILLING, self::FUNCTION_REFUND, self::FUNCTION_BACKPAY,
                                      self::FUNCTION_PAYIN, self::FUNCTION_CHANGE), true)) {
            $currency = $this->getParam('currency', self::REGEX_SIMPLE_TEXT);
        }

        switch ($function) {
            case self::FUNCTION_BILLING:
                return array(MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PROCESSING_ID,
                             sprintf(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_BILLING, $amount, $currency, $auth));
            case self::FUNCTION_INIT:
                return array(MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PENDING_PAYMENT_ID,
                             sprintf(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_INIT, $this->getParam('expire', self::REGEX_SIMPLE_TEXT)));
            case self::FUNCTION_STORNO:
                return array(MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_CANCELLED_ID,
                             sprintf(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_STORNO, $auth));
            case self::FUNCTION_REFUND:
                $status = defined('MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_REFUNDED_ID')
                    ? MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_REFUNDED_ID : MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PAYMENT_REVIEW_ID;
                return array($status, sprintf(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_REFUND, $amount, $currency, $auth));
            case self::FUNCTION_EXPIRE:
                return array(MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_CANCELLED_ID, MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_EXPIRE);
            case self::FUNCTION_BACKPAY:
                return array(MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PAYMENT_REVIEW_ID,
                             sprintf(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_BACKPAY, $amount, $currency, $auth));
            case self::FUNCTION_PAYIN:
                return array(MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PARTPAY_ID,
                             sprintf(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_PAYIN, $amount, $currency, $auth));
            case self::FUNCTION_CHANGE:
                $paid = $this->getParam('paidamount', self::REGEX_INTEGER) / 100;
                $open = $this->getParam('openamount', self::REGEX_INTEGER) / 100;
                return array(MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PAYMENT_REVIEW_ID,
                             sprintf(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_CHANGE, $amount, $currency, $paid, $currency, $open, $currency, $auth));
            case self::FUNCTION_ERROR:
                $error_code = $this->getParam('errorcode', self::REGEX_SIMPLE_TEXT);
                $message = $this->getParam('errormessage', self::REGEX_SIMPLE_TEXT);
                return array(MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PAYMENT_REVIEW_ID,
                             sprintf(MODULE_PAYMENT_MCP_NOTIFICATION_MESSAGE_INFO, $error_code, $message));
        }
    }

    function sendNewOrderEmail()
    {
        $orders_id = (int)$this->getParam('orderid', self::REGEX_INTEGER);
        $orders_query = xtc_db_query("SELECT customers_id, customers_status, currency,
                                            customers_country_iso_code_2, delivery_state
                                       FROM ".TABLE_ORDERS."
                                      WHERE orders_id = '".$orders_id."'");
        if (xtc_db_num_rows($orders_query) < 1) {
            return;
        }
        $orders = xtc_db_fetch_array($orders_query);

        require_once(DIR_FS_CATALOG.'includes/classes/order.php');
        require_once(DIR_FS_CATALOG.'includes/classes/xtcPrice.php');
        global $order, $main, $xtPrice, $insert_id, $messageStack;

        // The mail, order and Afterbuy classes read the order context from globals.
        $mail_context = array($order, $main, $xtPrice, $insert_id);
        $insert_id = $orders_id;
        $send_order_customer_id = (int)$orders['customers_id'];
        $micropayment_customer_mail_sent = false;
        $mail_error = null;
        try {
            $order = null;
            $main = null;
            $xtPrice = new xtcPrice($orders['currency'], $orders['customers_status']);
            $smarty = new Smarty();

            // Afterbuy needs the order's tax region independently of the visitor session.
            if (AFTERBUY_ACTIVATED == 'true') {
                $country_query = xtc_db_query("SELECT countries_id
                                                FROM ".TABLE_COUNTRIES."
                                               WHERE countries_iso_code_2 = '".xtc_db_input($orders['customers_country_iso_code_2'])."'");
                $country = xtc_db_fetch_array($country_query);
                $send_order_country_id = $country ? (int)$country['countries_id'] : 0;
                $send_order_zone_id = -1;
                if ($send_order_country_id > 0) {
                    $zone_query = xtc_db_query("SELECT zone_id
                                                 FROM ".TABLE_ZONES."
                                                WHERE zone_name = '".xtc_db_input($orders['delivery_state'])."'
                                                  AND zone_country_id = '".$send_order_country_id."'");
                    $zone = xtc_db_fetch_array($zone_query);
                    if ($zone) {
                        $send_order_zone_id = (int)$zone['zone_id'];
                    }
                }
            }

            include (DIR_FS_CATALOG.'send_order.php');
        } catch (Throwable $mail_error) {
            // Restore the caller's globals before propagating the mail error.
        }
        list($order, $main, $xtPrice, $insert_id) = $mail_context;
        if ($mail_error !== null) {
            throw $mail_error;
        }

        // The merchant copy and Afterbuy can run even when customer mail is disabled.
        if ($micropayment_customer_mail_sent !== true) {
            return;
        }

        $orders_query = xtc_db_query("SELECT orders_status
                                       FROM ".TABLE_ORDERS."
                                      WHERE orders_id = '".$orders_id."'");
        if (xtc_db_num_rows($orders_query) < 1) {
            return;
        }
        $orders = xtc_db_fetch_array($orders_query);
        xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, array(
            'orders_id' => $orders_id,
            'orders_status_id' => (int)$orders['orders_status'],
            'date_added' => 'now()',
            'customer_notified' => 1,
            'comments' => 'new order email send by notification from micropayment',
        ));
    }
}

micropayment_callback::processRequest();
