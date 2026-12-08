<?php
/**
 *
 * @package    micropayment
 * @copyright  Copyright (c) 2022 Micropayment GmbH (http://www.micropayment.de)
 * @author     micropayment GmbH (TE) <support@micropayment.de>
 */
class micropayment_helper
{
    var $code;
    var $version;
    
    static $infoServiceDone = false;

    const HTTP_TIMEOUT = 5;
    const INFO_SERVICE_URL                   = 'http://webservices.micropayment.de/public/info/index.php';

    const CONFIG_NAME_CURRENT_VERSION         = 'MODULE_PAYMENT_MCP_SERVICE_CURRENT_VERSION';
    const CONFIG_NAME_REFRESH_INTERVAL        = 'MODULE_PAYMENT_MCP_SERVICE_REFRESH_INTERVAL';
    const CONFIG_NAME_BILLING_URL_CREDITCARD  = 'https://creditcard.micropayment.de/creditcard/event/';
    const CONFIG_NAME_BILLING_URL_DEBIT       = 'https://sepadirectdebit.micropayment.de/lastschrift/event/';
    const CONFIG_NAME_BILLING_URL_SOFORT      = 'https://directbanking.micropayment.de/sofort/event/';
    const CONFIG_NAME_BILLING_URL_PREPAY      = 'https://prepayment.micropayment.de/prepay/event/';
    const CONFIG_NAME_BILLING_URL_GIROPAY     = 'https://paydirekt.micropayment.de/paydirekt/event/';
    const CONFIG_NAME_BILLING_URL_PAYPAL      = 'https://paypal.micropayment.de/paypal/event/';
    const CONFIG_NAME_BILLING_URL_PAYSAFECARD = 'https://paysafecard.micropayment.de/paysafecard/event/';

    private function getShopSignatur()
    {
        require_once(DIR_FS_INC.'get_database_version.inc.php');
        $db_version = get_database_version();
        return 'modifiedshop:' . $db_version['full'] . ':' . $this->version;
    }

    function generateBillingUrl($order)
    {
        global $insert_id;
        $params = array(
            //'shop_version' => $this->getShopSignatur(),
            'currency'     => $order->info['currency'],
            'project'      => MODULE_PAYMENT_MCP_SERVICE_PROJECT_CODE,
            'amount'       => (round($order->info['pp_total'], 2) * 100),
            'orderid'      => $insert_id,
            'paytext'      => str_replace('#ORDER#',$insert_id,MODULE_PAYMENT_MCP_SERVICE_PAYTEXT),
            'theme'        => MODULE_PAYMENT_MCP_SERVICE_THEME,
            'MODsid'       => xtc_session_id(),
            'producttype'  => 'cart',
            'testmode'     => (bool)json_decode(strtolower(MODULE_PAYMENT_MCP_SERVICE_TESTMODE)),

            'mp_user_email'     => $order->customer['email_address'],
            'mp_user_firstname' => $order->customer['firstname'],
            'mp_user_surname'   => $order->customer['lastname'],
            'mp_user_address'   => $order->customer['street_address'],
            'mp_user_zip'       => $order->customer['postcode'],
            'mp_user_city'      => $order->customer['city']
        );

        if (defined('MODULE_PAYMENT_MCP_SERVICE_GFX') && MODULE_PAYMENT_MCP_SERVICE_GFX != null) {
            $params['gfx'] = MODULE_PAYMENT_MCP_SERVICE_GFX;
        }
        if (defined('MODULE_PAYMENT_MCP_SERVICE_BGGFX') && MODULE_PAYMENT_MCP_SERVICE_BGGFX != null) {
            $params['bggfx'] = MODULE_PAYMENT_MCP_SERVICE_BGGFX;
        }
        if (defined('MODULE_PAYMENT_MCP_SERVICE_BGCOLOR') && MODULE_PAYMENT_MCP_SERVICE_BGCOLOR) {
            $params['bgcolor'] = MODULE_PAYMENT_MCP_SERVICE_BGCOLOR;
        }

        $urlParams = http_build_query($params, null, '&');
        $seal = md5($urlParams . MODULE_PAYMENT_MCP_SERVICE_ACCESS_KEY);
        $urlParams .= '&seal=' . $seal;

        switch($this->code) {
            case 'mcp_creditcard':
                $url = self::CONFIG_NAME_BILLING_URL_CREDITCARD;
                break;
            case 'mcp_debit':
                $url = self::CONFIG_NAME_BILLING_URL_DEBIT;
                break;
            case 'mcp_prepay':
                $url = self::CONFIG_NAME_BILLING_URL_PREPAY;
                break;
            case 'mcp_ebank2pay':
            case 'mcp_sofort':
                $url = self::CONFIG_NAME_BILLING_URL_SOFORT;
                break;
            case 'mcp_paypal':
                $url = self::CONFIG_NAME_BILLING_URL_PAYPAL;
                break;
            case 'mcp_paysafecard':
                $url = self::CONFIG_NAME_BILLING_URL_PAYSAFECARD;
                break;
            case 'mcp_giropay':
                $url = self::CONFIG_NAME_BILLING_URL_GIROPAY;
                break;
            default: throw new Exception('UNKNOWN PAYMODULE'); break;
        }
        $url .= '?' . $urlParams;

        return $url;
    }
    function addToMicropaymentOrders($order_id,$payment_method)
    {
        xtc_db_query(
            sprintf(
                'INSERT INTO micropayment_orders (`order_id`,`payment_method`,`createdon`) VALUES ("%s","%s",NOW())',
                xtc_db_prepare_input($order_id),
                xtc_db_prepare_input($payment_method)
            )
        );
    }

    function addToMicropaymentLog($insert_id,$status)
    {
        xtc_db_query(
            sprintf(
                'INSERT INTO `micropayment_log` (`order_id`,`auth`,`amount`,`function`) VALUES ("%s","%s","%s","%s")',
                xtc_db_prepare_input($insert_id),
                xtc_db_prepare_input('no_auth'),
                xtc_db_prepare_input('0'),
                xtc_db_prepare_input('new')
            )
        );
    }

    function _createOrderStatus($id,$languageId,$title)
    {
        $check_query = xtc_db_query(
            sprintf(
                'SELECT `orders_status_id` FROM %s WHERE `language_id` = "%s" AND orders_status_name = "%s"',
                TABLE_ORDERS_STATUS,
                $languageId,
                $title
            )
        );
        $check_data = xtc_db_fetch_array($check_query);
        $exist = (isset($check_data['orders_status_id']))?$check_data['orders_status_id']:null;
        if(!$exist) {
            xtc_db_query(
                sprintf(
                    'INSERT INTO %s (`orders_status_id`,`language_id`,`orders_status_name`) VALUES ("%s","%s","%s")',
                    TABLE_ORDERS_STATUS,
                    $id,
                    $languageId,
                    $title
                )
            );
            return $id;
        } else {
            return $check_data['orders_status_id'];
        }
    }
    function getConfig($key)
    {
        $query = xtc_db_query("SELECT configuration_value FROM " . TABLE_CONFIGURATION . " WHERE `configuration_key` = '" . $key . "'");
        $result = xtc_db_fetch_array($query);
        if (!empty($result['configuration_value'])) {
            return $result['configuration_value'];
        } else {
            return null;
        }

    }

    // Return if the Submodul is the last vom Micropayment
    function isLastModul()
    {
        $check_query = xtc_db_query("SELECT configuration_key,configuration_value FROM " . TABLE_CONFIGURATION . " WHERE `configuration_key` LIKE 'MODULE_PAYMENT_MCP_%STATUS'");
        return (xtc_db_num_rows($check_query) > 1) ? false : true;

    }

    private function setConfig($name,$value)
    {
        xtc_db_query(
            'UPDATE `' . TABLE_CONFIGURATION . '`
                SET `configuration_value` = "' . xtc_db_prepare_input($value) . '" ,
                    `last_modified` = NOW()
            WHERE `configuration_key` = "' . $name . '"'
        );
    }

    function createConfigParameter(
        $configuration_key, $configuration_value, $configuration_group_id,$sort_order,
        $set_function = false,$use_function = false
    ) {

      // check if setting already exists
      $sql = 'SELECT * FROM `'.TABLE_CONFIGURATION.'` WHERE `configuration_key`= "'.addslashes($configuration_key).'" ';
      $res = xtc_db_query($sql);
      if (!empty($res->num_rows)) return true;

        if($set_function) {
            $queryTpl = '
              INSERT INTO `%s` (
                `configuration_key`,
                `configuration_value`,
                `configuration_group_id`,
                `sort_order`,
                `set_function`,
                `use_function`,
                `date_added`
              ) VALUES (
                "%s","%s","%s","%s","%s","%s",NOW()
            )';
            $query = sprintf(
                $queryTpl,
                TABLE_CONFIGURATION,
                $configuration_key,
                $configuration_value,
                $configuration_group_id,
                $sort_order,
                ($set_function)?$set_function:null,
                ($use_function)?$use_function:null
            );
        } else {
            $queryTpl = '
              INSERT INTO `%s` (
                `configuration_key`,
                `configuration_value`,
                `configuration_group_id`,
                `sort_order`,
                `date_added`
              ) VALUES (
                "%s","%s","%s","%s",NOW()
            )';
            $query = sprintf(
                $queryTpl,
                TABLE_CONFIGURATION,
                $configuration_key,
                $configuration_value,
                $configuration_group_id,
                $sort_order
            );
        }


        xtc_db_query($query);
    }

    // one holder per order, for notifications and the removal of unpaid orders; own connection:
    // a second lock frees the session lock before MySQL 5.7.5, and the lock ends with the request
    static function lockOrder($orderId, $timeout)
    {
        if (!is_object(xtc_db_connect(DB_SERVER, DB_SERVER_USERNAME, DB_SERVER_PASSWORD, DB_DATABASE, 'micropayment_lock_link', false))) {
            return false;
        }

        // named locks are server wide, the name carries the database
        $lock_query = xtc_db_query("SELECT GET_LOCK('".xtc_db_input('MODmcp_'.md5(DB_DATABASE.'|micropayment_orders').'_'.(int)$orderId)."', ".(int)$timeout.") AS order_lock", 'micropayment_lock_link');
        $lock = xtc_db_fetch_array($lock_query);
        if (!is_array($lock) || $lock['order_lock'] != '1') {
            self::unlockOrder();
            return false;
        }

        return true;
    }

    static function unlockOrder()
    {
        global $micropayment_lock_link;
        if (isset($micropayment_lock_link)) {
            xtc_db_close('micropayment_lock_link');
            $micropayment_lock_link = null;
        }
    }

    // New reservations use 2. Existing unconfirmed attempts use 0 and completed events use 1.
    const EVENT_PENDING = 2;

    static function eventQuery($sql, &$info = null)
    {
        $result = xtc_db_query($sql, 'db_link', $info);
        if ($result === false) {
            throw new Exception('Micropayment database query failed');
        }
        return $result;
    }

    static function eventRow($sql)
    {
        $query = self::eventQuery($sql);
        $row = xtc_db_fetch_array($query);
        return is_array($row) ? $row : false;
    }

    static function eventQuote($value)
    {
        return "'".xtc_db_input((string)$value)."'";
    }

    static function requireEventSchema()
    {
        $probe = "SHOW COLUMNS FROM micropayment_log LIKE 'processed'";
        if (self::eventRow($probe) === false) {
            // Different order locks can race to add the column. Its presence decides.
            $info = null;
            xtc_db_query("ALTER TABLE micropayment_log ADD processed TINYINT(1) NOT NULL DEFAULT 0", 'db_link', $info);
            if (self::eventRow($probe) === false) {
                throw new Exception('Micropayment processed column is unavailable');
            }
        }
    }

    static function eventOrder($order_id, $customer_id = null, $age = null)
    {
        $where = "o.orders_id = ".(int)$order_id;
        if ($customer_id !== null) {
            $where .= " AND o.customers_id = ".(int)$customer_id;
        }
        if ($age !== null) {
            $where .= " AND p.createdon <= DATE_SUB(NOW(), INTERVAL ".(int)$age." DAY)";
        }
        return self::eventRow("SELECT o.orders_status, o.payment_class, p.payment_method
                               FROM ".TABLE_ORDERS." o LEFT JOIN micropayment_orders p ON p.order_id = o.orders_id
                              WHERE ".$where);
    }

    static function isPaymentClass($payment_class)
    {
        return in_array($payment_class, array('mcp_creditcard', 'mcp_debit', 'mcp_ebank2pay', 'mcp_sofort',
                                              'mcp_giropay', 'mcp_paypal', 'mcp_paysafecard', 'mcp_prepay'), true);
    }

    static function pendingEvent($order_id)
    {
        return self::eventRow("SELECT id FROM micropayment_log WHERE order_id = ".(int)$order_id."
                               AND processed = ".self::EVENT_PENDING." ORDER BY id LIMIT 1");
    }

    static function matchingEvent($order_id, $function, $auth, $amount, $processed)
    {
        return self::eventRow("SELECT id FROM micropayment_log WHERE order_id = ".(int)$order_id."
                               AND `function` = ".self::eventQuote($function)."
                               AND BINARY auth = ".self::eventQuote($auth)." AND amount = ".(int)$amount."
                               AND processed = ".(int)$processed." ORDER BY id DESC LIMIT 1");
    }

    static function reserveEvent($order_id, $function, $auth, $amount)
    {
        self::eventQuery("INSERT INTO micropayment_log (order_id, auth, amount, `function`, processed)
                           VALUES (".(int)$order_id.", ".self::eventQuote($auth).", ".(int)$amount.",
                                  ".self::eventQuote($function).", ".self::EVENT_PENDING.")", $info);
        $event_id = (int)$info['insert_id'];
        if ($info['affected_rows'] != 1 || $event_id < 1
            || self::eventRow("SELECT id FROM micropayment_log WHERE id = ".$event_id." AND processed = ".self::EVENT_PENDING) === false) {
            throw new Exception('Micropayment event could not be reserved for order '.(int)$order_id);
        }
        return $event_id;
    }

    static function finishEvent($event_id)
    {
        $info = null;
        $event_id = (int)$event_id;
        $result = xtc_db_query("UPDATE micropayment_log SET processed = 1 WHERE id = ".$event_id."
                                AND processed = ".self::EVENT_PENDING, 'db_link', $info);
        if (($result === false || $info['affected_rows'] != 1)
            && self::eventRow("SELECT id FROM micropayment_log WHERE id = ".$event_id." AND processed = 1") === false) {
            throw new Exception('Micropayment event could not be marked as processed');
        }
    }

    static function reconciliationError($order_id, $event_id)
    {
        return new Exception('Order '.(int)$order_id.', event '.(int)$event_id.' requires reconciliation');
    }

    static function removableEventState($order_id, $allowed)
    {
        self::requireEventSchema();
        if (self::pendingEvent($order_id) !== false) {
            return false;
        }
        $last = self::eventRow("SELECT `function` FROM micropayment_log WHERE order_id = ".(int)$order_id."
                                 ORDER BY created DESC, id DESC LIMIT 1");
        return $last !== false && in_array($last['function'], $allowed, true);
    }

    static function removePaymentOrder($order_id, $payment_class, $clear_mapping, $event_id = null)
    {
        if ($event_id === null) {
            $event_id = self::reserveEvent($order_id, 'cleanup', '', 0);
        }
        try {
            $order = self::eventOrder($order_id);
            if ($order === false || $order['payment_class'] !== $payment_class || $order['payment_method'] !== $payment_class) {
                throw new Exception('Micropayment order assignment changed');
            }
            require_once(DIR_FS_INC.'xtc_remove_order.inc.php');
            if (xtc_remove_order($order_id, STOCK_LIMITED == 'true' ? 'on' : false, true, true) === false
                || self::eventOrder($order_id) !== false) {
                throw new Exception('Micropayment order removal failed');
            }

            // The core removal can return after a failed dependent DELETE on older databases.
            $order_tables = array(TABLE_ORDERS_PRODUCTS, TABLE_ORDERS_PRODUCTS_ATTRIBUTES, TABLE_ORDERS_STATUS_HISTORY,
                                  TABLE_ORDERS_TOTAL, TABLE_ORDERS_PRODUCTS_DOWNLOAD, TABLE_ORDERS_BOOKINGS);
            foreach ($order_tables as $table) {
                if (self::eventRow("SELECT orders_id FROM ".$table." WHERE orders_id = ".(int)$order_id." LIMIT 1") !== false) {
                    throw new Exception('Micropayment order removal is incomplete');
                }
            }
            if (self::eventRow("SELECT order_id FROM ".TABLE_COUPON_GV_QUEUE." WHERE order_id = ".(int)$order_id." LIMIT 1") !== false) {
                throw new Exception('Micropayment order removal is incomplete');
            }

            if ($clear_mapping) {
                self::eventQuery("DELETE FROM micropayment_orders WHERE order_id = ".(int)$order_id);
                self::eventQuery("DELETE FROM micropayment_log WHERE order_id = ".(int)$order_id." AND id <> ".(int)$event_id);
            }
            self::finishEvent($event_id);
        } catch (Exception $error) {
            throw self::reconciliationError($order_id, $event_id);
        }
    }

    function getLastEventFromMicropaymentLog($orderId)
    {
        $event = xtc_db_query(sprintf('SELECT `function` FROM `micropayment_log` WHERE `order_id` = "%s" ORDER BY `created` DESC, `id` DESC LIMIT 1',xtc_db_prepare_input($orderId)));
        $event = xtc_db_fetch_array($event);

        if(is_array($event) && isset($event['function'])) {
            return $event['function'];
        }

        return null;
    }

}