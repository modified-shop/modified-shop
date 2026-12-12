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

  function xtc_remove_order($order_id, $restock = false, $activate = true, $revert = false) {
    if ($restock == 'on') {
      xtc_restock_order($order_id, $activate);
    }
    if ($revert === true) {
      xtc_revert_order_bookings($order_id);
    }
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
    // a record in doubt or in progress stays as evidence for the shop, also without its order; without an answer all stay
    require_once(DIR_FS_INC.'xtc_order_booking.inc.php');
    $bookings_tracked = xtc_order_bookings_tracked();
    if ($bookings_tracked !== null) {
      xtc_db_query("DELETE FROM ".TABLE_ORDERS_BOOKINGS."
                          WHERE orders_id = '".(int)$order_id."'
                                ".(($bookings_tracked === true) ? "AND state NOT IN ('".ORDER_BOOKING_STATE_WORKING."', '".ORDER_BOOKING_STATE_UNCLEAR."', '".ORDER_BOOKING_STATE_REVERTING."', '".ORDER_BOOKING_STATE_REVERT_UNCLEAR."')" : ''));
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
  }
?>