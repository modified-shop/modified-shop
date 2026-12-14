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
    && $_SESSION['customers_status']['customers_status'] == 0
    )
{
    $age = MODULE_PAYMENT_MCP_SERVICE_EXPIRE_DAYS;
    if($age < 3 ) {
        $age = 3;
    }
    // a payment row kept from a removed order whose number came again has the old date, so the order needs its own age
    $query = xtc_db_query(
        sprintf(
            'SELECT *, `micropayment_orders`.`payment_method` `mcp_payment_method`,
                (SELECT `function` FROM `micropayment_log` WHERE `order_id` = `micropayment_orders`.`order_id` ORDER BY `created` DESC, `id` DESC LIMIT 1) `mcp_status` FROM micropayment_orders
             LEFT JOIN `orders` ON `orders`.`orders_id` = `micropayment_orders`.`order_id`
             WHERE `micropayment_orders`.`createdon` <= DATE_SUB(NOW(),INTERVAL %1$s DAY)
               AND `orders`.`date_purchased` <= DATE_SUB(NOW(),INTERVAL %1$s DAY)
             ',
            $age
        )
    );
    while($data = xtc_db_fetch_array($query)) {
        if($data['mcp_status'] != 'new') {
            continue;
        } elseif($data['orders_status'] != 1 && $data['orders_status'] != MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PENDING_PAYMENT_ID) {
            continue;
        } elseif($data['payment_class'] !== $data['mcp_payment_method']) {
            // moved to another payment method in the admin
            continue;
        } else {
            // a running notification holds the order and logs its event first, so it is read again under the lock
            if (!micropayment_helper::lockOrder($data['order_id'], 0)) {
                continue;
            }
            $check_query = xtc_db_query(
                sprintf(
                    'SELECT `o`.`orders_status`,
                        (SELECT `function` FROM `micropayment_log` WHERE `order_id` = `o`.`orders_id` ORDER BY `created` DESC, `id` DESC LIMIT 1) `mcp_status` FROM %s `o`
                     WHERE `o`.`orders_id` = "%s"',
                    TABLE_ORDERS,
                    (int)$data['order_id']
                )
            );
            $check = xtc_db_fetch_array($check_query);
            if (!is_array($check) || $check['mcp_status'] != 'new' || ($check['orders_status'] != 1 && $check['orders_status'] != MODULE_PAYMENT_MCP_SERVICE_ORDER_STATUS_PENDING_PAYMENT_ID)) {
                micropayment_helper::unlockOrder($data['order_id']);
                continue;
            }
            require_once(DIR_FS_INC.'xtc_remove_order.inc.php');
            // an order the delete keeps stays in the list, so the next run tries again; one with records in doubt stays
            // for the shop to check
            if (xtc_remove_order((int)$data['order_id'], ((STOCK_LIMITED == 'true') ? 'on' : false), ((STOCK_CHECKOUT_UPDATE_PRODUCTS_STATUS == 'true') ? true : false), true) !== false) {
                xtc_db_query(sprintf('DELETE FROM micropayment_orders WHERE order_id = "%s"',$data['order_id']));
                xtc_db_query(sprintf('DELETE FROM micropayment_log WHERE order_id = "%s"',$data['order_id']));
            }
            micropayment_helper::unlockOrder($data['order_id']);
        }
    }
    echo 'Incomplete orders which are ' . $age . ' days old have been removed.<a href="javascript:void(0);" onclick="self.close();return false;">Click here to return to your shop backend.</a>';
}
