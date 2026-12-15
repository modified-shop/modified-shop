<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  require_once(DIR_FS_INC.'auto_include.inc.php');

  // the database can give a deleted id to a new account, nothing may point to the old one afterwards
  function xtc_remove_customer($customers_id) {
    $customers_id = (int)$customers_id;
    if ($customers_id < 1) {
      return false;
    }

    // kept for the shop, detached from the account
    // orders first: a later payment notification for them then finds no account to store data for
    $detach_array = array(
      "UPDATE ".TABLE_ORDERS." SET customers_id = 0 WHERE customers_id = '".$customers_id."'",
      "UPDATE ".TABLE_COUPON_GV_QUEUE." SET customer_id = 0 WHERE customer_id = '".$customers_id."'",
      "UPDATE ".TABLE_COUPON_REDEEM_TRACK." SET customer_id = 0 WHERE customer_id = '".$customers_id."'",
      "UPDATE ".TABLE_COUPON_EMAIL_TRACK." SET customer_id_sent = 0 WHERE customer_id_sent = '".$customers_id."'",
      "UPDATE ".TABLE_REVIEWS." SET customers_id = null WHERE customers_id = '".$customers_id."'",
      "UPDATE ".TABLE_NEWSLETTER_RECIPIENTS." SET customers_id = 0 WHERE customers_id = '".$customers_id."'",
      "UPDATE ".TABLE_CUSTOMERS_AUTH_SUPPORT_LOG." SET customers_id = 0 WHERE customers_id = '".$customers_id."'",
    );
    // a failed statement keeps the account, so the deletion can run again
    foreach ($detach_array as $query) {
      if (xtc_db_query($query) === false) {
        return false;
      }
    }

    // modules remove their own data while the account still exists, they get $customers_id
    // and set $customers_delete_error when a statement fails
    $customers_delete_error = false;
    foreach(auto_include(DIR_FS_CATALOG.'includes/extra/customers_delete/','php') as $file) require ($file);
    if ($customers_delete_error === true) {
      return false;
    }

    $delete_array = array(
      "DELETE FROM ".TABLE_CUSTOMERS_INFO." WHERE customers_info_id = '".$customers_id."'",
      "DELETE FROM ".TABLE_CUSTOMERS_IP." WHERE customers_id = '".$customers_id."'",
      "DELETE FROM ".TABLE_CUSTOMERS_MEMO." WHERE customers_id = '".$customers_id."'",
      "DELETE FROM ".TABLE_CUSTOMERS_STATUS_HISTORY." WHERE customers_id = '".$customers_id."'",
      "DELETE FROM ".TABLE_CUSTOMERS_BASKET." WHERE customers_id = '".$customers_id."'",
      "DELETE FROM ".TABLE_CUSTOMERS_BASKET_ATTRIBUTES." WHERE customers_id = '".$customers_id."'",
      "DELETE FROM ".TABLE_PRODUCTS_NOTIFICATIONS." WHERE customers_id = '".$customers_id."'",
      "DELETE FROM ".TABLE_WHOS_ONLINE." WHERE customer_id = '".$customers_id."'",
      "DELETE FROM ".TABLE_ADMIN_ACCESS." WHERE customers_id = '".$customers_id."'",
      "DELETE FROM ".TABLE_COUPON_GV_CUSTOMER." WHERE customer_id = '".$customers_id."'",
      "DELETE FROM ".TABLE_CUSTOMERS_AUTH." WHERE customers_id = '".$customers_id."'",
      "DELETE FROM ".TABLE_CUSTOMERS_AUTH_PASSKEYS." WHERE customers_id = '".$customers_id."'",
      "DELETE FROM ".TABLE_CUSTOMERS_AUTH_RECOVERY_CODES." WHERE customers_id = '".$customers_id."'",
      "DELETE FROM ".TABLE_CUSTOMERS_AUTH_REQUESTS." WHERE customers_id = '".$customers_id."'",
      "DELETE FROM ".TABLE_ADDRESS_BOOK." WHERE customers_id = '".$customers_id."'",
    );
    foreach ($delete_array as $query) {
      if (xtc_db_query($query) === false) {
        return false;
      }
    }

    // last and alone, without a rollback (MyISAM) every earlier failure keeps the account for a retry
    if (xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS." WHERE customers_id = '".$customers_id."'") === false) {
      return false;
    }

    return true;
  }
