<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  require_once(DIR_FS_INC.'xtc_restock_order.inc.php');
  require_once(DIR_FS_INC.'xtc_revert_order_bookings.inc.php');

  // false when the revert or the restock left something booked for a second attempt or a failed statement in doubt; the
  // order then stays, without it nothing would be left to give back from and its records out of sight. The revert first,
  // it can be repeated as a whole, then the restock, which leaves a counter booked whose record it cannot claim.
  // An order with a record in progress or in doubt stays as well unless $checked: a payment module or a cleanup run
  // would delete it with nobody to look at them, the admin deletes it after the message of a first attempt
  function xtc_remove_order($order_id, $restock = false, $activate = true, $revert = false, $checked = false) {
    if ($checked !== true && xtc_order_bookings_unsettled($order_id) !== false) {
      return false;
    }
    if ($revert === true && xtc_revert_order_bookings($order_id) === false) {
      return false;
    }
    if ($restock == 'on' && xtc_restock_order($order_id, $activate) === false) {
      return false;
    }
    // read before its row goes: records older than the order are kept ones of a removed order with this number
    $order_date_query = xtc_db_query("SELECT date_purchased FROM ".TABLE_ORDERS." WHERE orders_id = '".(int)$order_id."'");
    $order_date = (($order_date_query !== false) ? xtc_db_fetch_array($order_date_query) : false);
    xtc_db_query("DELETE FROM ".TABLE_ORDERS." WHERE orders_id = '".(int)$order_id."'");
    xtc_db_query("DELETE FROM ".TABLE_ORDERS_PRODUCTS." WHERE orders_id = '".(int)$order_id."'");
    xtc_db_query("DELETE FROM ".TABLE_ORDERS_PRODUCTS_ATTRIBUTES." WHERE orders_id = '".(int)$order_id."'");
    xtc_db_query("DELETE FROM ".TABLE_ORDERS_STATUS_HISTORY." WHERE orders_id = '".(int)$order_id."'");
    xtc_db_query("DELETE FROM ".TABLE_ORDERS_TOTAL." WHERE orders_id = '".(int)$order_id."'");
    xtc_db_query("DELETE FROM ".TABLE_ORDERS_PRODUCTS_DOWNLOAD." WHERE orders_id = '".(int)$order_id."'");
    xtc_db_query("DELETE FROM ".TABLE_ORDERS_RECALCULATE." WHERE orders_id = '".(int)$order_id."'");
    xtc_db_query("DELETE FROM ".TABLE_ORDERS_TRACKING." WHERE orders_id = '".(int)$order_id."'");
    xtc_db_query("DELETE FROM ".TABLE_BANKTRANSFER." WHERE orders_id = '".(int)$order_id."'");
    xtc_db_query("DELETE FROM ".TABLE_COUPON_GV_QUEUE." WHERE order_id = '".(int)$order_id."'");
    // a record in doubt or in progress stays as evidence for the shop, also without its order, and so does one the
    // revert could not claim; without an answer all stay, also without the order date
    require_once(DIR_FS_INC.'xtc_order_booking.inc.php');
    $bookings_tracked = xtc_order_bookings_tracked();
    if ($bookings_tracked === false || ($bookings_tracked === true && is_array($order_date))) {
      $bookings_keep = '';
      if ($bookings_tracked === true) {
        $bookings_keep = "AND state NOT IN ('".ORDER_BOOKING_STATE_WORKING."', '".ORDER_BOOKING_STATE_UNCLEAR."', '".ORDER_BOOKING_STATE_REVERTING."', '".ORDER_BOOKING_STATE_REVERT_UNCLEAR."')";
        if ($revert === true) {
          $bookings_keep .= " AND NOT (class IN ('ot_gv', 'specials') AND state = '".ORDER_BOOKING_STATE_DONE."')";
        }
        if (xtc_not_null($order_date['date_purchased'])) {
          $bookings_keep .= " AND (date_added IS NULL OR date_added >= '".xtc_db_input($order_date['date_purchased'])."')";
        }
      }
      xtc_db_query("DELETE FROM ".TABLE_ORDERS_BOOKINGS."
                          WHERE orders_id = '".(int)$order_id."'
                                ".$bookings_keep);
    }
    xtc_db_query("DELETE FROM ".TABLE_ORDERS_STATE_LOG." WHERE orders_id = '".(int)$order_id."'");

    // these tables come with the withdraw module and can be missing
    $withdraw_tables = array(TABLE_ORDERS_WITHDRAW, TABLE_ORDERS_WITHDRAW_PRODUCTS, TABLE_ORDERS_WITHDRAW_TOKEN);

    foreach ($withdraw_tables as $withdraw_table) {
      $table_query = xtc_db_query("SHOW TABLES LIKE '".str_replace('_', '\\_', $withdraw_table)."'");
      if (xtc_db_num_rows($table_query) > 0) {
        xtc_db_query("DELETE FROM ".$withdraw_table." WHERE orders_id = '".(int)$order_id."'");
      }
    }

    // the same for the guarantee label module, its tables survive an uninstall
    $guarantee_tables = array(TABLE_ORDERS_GUARANTEE, TABLE_ORDERS_PRODUCTS_GUARANTEE);

    foreach ($guarantee_tables as $guarantee_table) {
      $table_query = xtc_db_query("SHOW TABLES LIKE '".str_replace('_', '\\_', $guarantee_table)."'");
      if (xtc_db_num_rows($table_query) > 0) {
        xtc_db_query("DELETE FROM ".$guarantee_table." WHERE orders_id = '".(int)$order_id."'");
      }
    }

    // the payment rows of micropayment, also for an order its cleanup left to the admin: an order that gets the number
    // again could not write its own and would be taken as old
    $micropayment_tables = array('micropayment_orders', 'micropayment_log');

    foreach ($micropayment_tables as $micropayment_table) {
      $table_query = xtc_db_query("SHOW TABLES LIKE '".str_replace('_', '\\_', $micropayment_table)."'");
      if (xtc_db_num_rows($table_query) > 0) {
        xtc_db_query("DELETE FROM ".$micropayment_table." WHERE order_id = '".(int)$order_id."'");
      }
    }

    return true;
  }
?>