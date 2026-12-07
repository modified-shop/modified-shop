<?php
/**
 *
 * @package    micropayment
 * @copyright  Copyright (c) 2022 Micropayment GmbH (http://www.micropayment.de)
 * @author     micropayment GmbH (TE) <support@micropayment.de>
 */
chdir('../../');

// needed define
define('SESSION_FORCE_COOKIE_USE', 'False');

require_once('includes/application_top.php');

$method_class_file = DIR_FS_EXTERNAL.'micropayment/class.micropayment_method.php';
require_once($method_class_file);

if (defined('MODULE_PAYMENT_MCP_SERVICE_STATUS')
    && defined('MODULE_PAYMENT_MCP_SERVICE_EXPIRE_DAYS')
    && isset($_SESSION['customers_status']['customers_status'])
    && $_SESSION['customers_status']['customers_status'] == 0
    )
{
    $age = max(3, (int)MODULE_PAYMENT_MCP_SERVICE_EXPIRE_DAYS);
    $failed = false;
    try {
        $query = micropayment_helper::eventQuery("SELECT order_id FROM micropayment_orders
                                                   WHERE createdon <= DATE_SUB(NOW(), INTERVAL ".$age." DAY)");
        while ($candidate = xtc_db_fetch_array($query)) {
            $order_id = (int)$candidate['order_id'];
            if (!micropayment_helper::lockOrder($order_id, 0)) {
                continue;
            }
            try {
                $order = micropayment_helper::eventOrder($order_id, null, $age);
                if ($order !== false && micropayment_helper::isPaymentClass($order['payment_class'])
                    && $order['payment_class'] === $order['payment_method']
                    && in_array((int)$order['orders_status'], array(1, (int)MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PENDING_PAYMENT_ID), true)
                    && micropayment_helper::removableEventState($order_id, array('new'))) {
                    micropayment_helper::removePaymentOrder($order_id, $order['payment_class'], true);
                }
            } catch (Exception $error) {
                $failed = true;
                error_log('Micropayment cleanup: '.$error->getMessage());
            } finally {
                micropayment_helper::unlockOrder();
            }
        }
    } catch (Exception $error) {
        $failed = true;
        error_log('Micropayment cleanup: '.$error->getMessage());
    }
    if ($failed) {
        echo 'Some incomplete orders could not be removed.';
        exit();
    }
    echo 'Incomplete orders which are ' . $age . ' days old have been removed.<a href="javascript:void(0);" onclick="self.close();return false;">Click here to return to your shop backend.</a>';
}