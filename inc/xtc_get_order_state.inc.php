<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // the values are stored in orders and read by modules, the gaps leave room for later states
  defined('ORDER_CHECKOUT_STATE_NONE') or define('ORDER_CHECKOUT_STATE_NONE', 0);
  defined('ORDER_CHECKOUT_STATE_CREATED') or define('ORDER_CHECKOUT_STATE_CREATED', 10);
  defined('ORDER_CHECKOUT_STATE_BOOKED') or define('ORDER_CHECKOUT_STATE_BOOKED', 20);
  defined('ORDER_CHECKOUT_STATE_PARKED') or define('ORDER_CHECKOUT_STATE_PARKED', 30);
  defined('ORDER_CHECKOUT_STATE_COMPLETING') or define('ORDER_CHECKOUT_STATE_COMPLETING', 35);
  defined('ORDER_CHECKOUT_STATE_COMPLETED') or define('ORDER_CHECKOUT_STATE_COMPLETED', 40);
  defined('ORDER_CHECKOUT_STATE_REVERTING') or define('ORDER_CHECKOUT_STATE_REVERTING', 85);
  defined('ORDER_CHECKOUT_STATE_REVERTED') or define('ORDER_CHECKOUT_STATE_REVERTED', 90);

  defined('ORDER_PAYMENT_STATE_NONE') or define('ORDER_PAYMENT_STATE_NONE', 0);
  defined('ORDER_PAYMENT_STATE_REQUESTED') or define('ORDER_PAYMENT_STATE_REQUESTED', 10);
  defined('ORDER_PAYMENT_STATE_CUSTOMER_ACTION') or define('ORDER_PAYMENT_STATE_CUSTOMER_ACTION', 20);
  defined('ORDER_PAYMENT_STATE_UNKNOWN') or define('ORDER_PAYMENT_STATE_UNKNOWN', 30);
  defined('ORDER_PAYMENT_STATE_IN_REVIEW') or define('ORDER_PAYMENT_STATE_IN_REVIEW', 40);
  defined('ORDER_PAYMENT_STATE_AUTHORIZED') or define('ORDER_PAYMENT_STATE_AUTHORIZED', 50);
  defined('ORDER_PAYMENT_STATE_CAPTURED') or define('ORDER_PAYMENT_STATE_CAPTURED', 55);
  defined('ORDER_PAYMENT_STATE_DECLINED') or define('ORDER_PAYMENT_STATE_DECLINED', 60);

  // the columns come with the database update; files uploaded before it record no state
  function xtc_order_state_available() {
    static $available;

    if (!isset($available)) {
      $available = false;
      $columns = array();
      $columns_query = xtc_db_query("SHOW COLUMNS FROM ".TABLE_ORDERS." LIKE 'orders\_%state%'");
      if ($columns_query !== false) {
        while ($column = xtc_db_fetch_array($columns_query)) {
          $columns[] = $column['Field'];
        }
      }
      if (count(array_diff(array('orders_checkout_state', 'orders_payment_state', 'orders_payment_state_date'), $columns)) == 0) {
        $table_query = xtc_db_query("SHOW TABLES LIKE '".addcslashes(TABLE_ORDERS_STATE_LOG, '_%')."'");
        $available = ($table_query !== false && xtc_db_num_rows($table_query) > 0);
      }
    }

    return $available;
  }

  function xtc_get_order_state($orders_id) {
    if (!xtc_order_state_available()) {
      return false;
    }

    $state_query = xtc_db_query("SELECT orders_checkout_state,
                                        orders_payment_state,
                                        orders_payment_state_date,
                                        orders_date_finished
                                   FROM ".TABLE_ORDERS."
                                  WHERE orders_id = '".(int)$orders_id."'");
    if ($state_query === false || xtc_db_num_rows($state_query) < 1) {
      return false;
    }
    $state = xtc_db_fetch_array($state_query);

    return array(
      'checkout' => (int)$state['orders_checkout_state'],
      'payment' => (int)$state['orders_payment_state'],
      'payment_date' => $state['orders_payment_state_date'],
      'date_finished' => $state['orders_date_finished'],
    );
  }
?>