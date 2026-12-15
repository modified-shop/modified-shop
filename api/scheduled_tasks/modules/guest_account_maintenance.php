<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  function cron_guest_account_maintenance() {
    // other software deletes accounts without xtc_remove_customer(), a new account can get the id their orders keep
    $orphan_query = xtc_db_query("SELECT o.orders_id,
                                         o.customers_id
                                    FROM ".TABLE_ORDERS." o
                               LEFT JOIN ".TABLE_CUSTOMERS." c
                                         ON c.customers_id = o.customers_id
                                   WHERE o.customers_id > 0
                                     AND c.customers_id IS NULL");
    if ($orphan_query === false) {
      return false;
    }
    // one failed statement does not stop the others, the run is not logged as done
    $completed = true;
    while ($orphan = xtc_db_fetch_array($orphan_query)) {
      if (xtc_db_query("UPDATE ".TABLE_ORDERS."
                           SET customers_id = 0
                         WHERE orders_id = '".(int)$orphan['orders_id']."'
                           AND customers_id = '".(int)$orphan['customers_id']."'") === false)
      {
        $completed = false;
      }
    }

    if (!defined('DELETE_GUEST_ACCOUNT') || DELETE_GUEST_ACCOUNT != 'true') {
      return $completed;
    }

    $days = (defined('DELETE_GUEST_ACCOUNT_DAYS') && (int)DELETE_GUEST_ACCOUNT_DAYS > 0) ? (int)DELETE_GUEST_ACCOUNT_DAYS : 1;
    $date_threshold = date('Y-m-d H:i:s', strtotime('-'.$days.' days'));

    $customers_query = xtc_db_query("SELECT c.customers_id
                                        FROM ".TABLE_CUSTOMERS." c
                                       WHERE c.account_type = 1
                                         AND c.customers_date_added < '".xtc_db_input($date_threshold)."'");
    if ($customers_query === false) {
      return false;
    }
    require_once (DIR_FS_INC.'xtc_remove_guest_customer.inc.php');
    while ($customers = xtc_db_fetch_array($customers_query)) {
      // null: the admin has converted the account since the query, it stays
      if (xtc_remove_guest_customer($customers['customers_id']) === false) {
        $completed = false;
      }
    }

    return $completed;
  }
