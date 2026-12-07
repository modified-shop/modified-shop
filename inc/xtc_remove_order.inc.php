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
    if ($revert === true && xtc_revert_order_bookings($order_id) === false) {
      return false;
    }
    if ($restock == 'on') {
      xtc_restock_order($order_id, $activate);
    }
    xtc_db_query("DELETE FROM ".TABLE_ORDERS." WHERE orders_id = '".(int)$order_id."'");
    xtc_db_query("DELETE FROM ".TABLE_ORDERS_PRODUCTS." WHERE orders_id = '".(int)$order_id."'");
    xtc_db_query("DELETE FROM ".TABLE_ORDERS_PRODUCTS_ATTRIBUTES." WHERE orders_id = '".(int)$order_id."'");
    xtc_db_query("DELETE FROM ".TABLE_ORDERS_STATUS_HISTORY." WHERE orders_id = '".(int)$order_id."'");
    xtc_db_query("DELETE FROM ".TABLE_ORDERS_TOTAL." WHERE orders_id = '".(int)$order_id."'");
    xtc_db_query("DELETE FROM ".TABLE_ORDERS_PRODUCTS_DOWNLOAD." WHERE orders_id = '".(int)$order_id."'");

    // A module may have removed its table, or an older schema may lack orders_id.
    if ((int)$order_id > 0) {
      $order_tables = array(TABLE_BANKTRANSFER, TABLE_ORDERS_RECALCULATE, TABLE_ORDERS_TRACKING);
      $table_query = xtc_db_query("SHOW TABLE STATUS");
      while ($table = xtc_db_fetch_array($table_query)) {
        $table_name = $table['Name'];
        if (!in_array($table_name, $order_tables, true) || (empty($table['Engine']) && empty($table['Type']))) {
          continue;
        }
        $table_identifier = "`".str_replace("`", "``", $table_name)."`";
        $column_query = xtc_db_query("SHOW COLUMNS FROM ".$table_identifier);
        while ($column = xtc_db_fetch_array($column_query)) {
          if ($column['Field'] === 'orders_id') {
            xtc_db_query("DELETE FROM ".$table_identifier." WHERE orders_id = '".(int)$order_id."'");
            break;
          }
        }
      }
    }
    xtc_db_query("DELETE FROM ".TABLE_COUPON_GV_QUEUE." WHERE order_id = '".(int)$order_id."'");
    xtc_db_query("DELETE FROM ".TABLE_ORDERS_BOOKINGS." WHERE orders_id = '".(int)$order_id."'");
  }
?>