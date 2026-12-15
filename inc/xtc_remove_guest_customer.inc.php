<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  require_once(DIR_FS_INC.'xtc_customer_lock.inc.php');
  require_once(DIR_FS_INC.'xtc_remove_customer.inc.php');

  // removes the account only while it is a guest account, with $customer_time only the one of that session; the admin
  // converts an account under the same lock, so no write of the removal reaches an account that is no guest any more.
  // true when removed, null when it is no such guest account, false when the lock or a statement failed
  function xtc_remove_guest_customer($customers_id, $customer_time = null) {
    $customers_id = (int)$customers_id;
    if ($customers_id < 1 || xtc_customer_lock($customers_id) !== true) {
      return false;
    }

    $check_guest_query = xtc_db_query("SELECT customers_id
                                         FROM ".TABLE_CUSTOMERS."
                                        WHERE customers_id = '".$customers_id."'
                                          AND account_type = '1'".
                                          (($customer_time !== null) ? "
                                          AND customers_password_time = '".(int)$customer_time."'" : ''));
    if ($check_guest_query === false) {
      $removed = false;
    } elseif (xtc_db_num_rows($check_guest_query) == 1) {
      $removed = xtc_remove_customer($customers_id);
    } else {
      $removed = null;
    }
    xtc_customer_lock($customers_id, true);

    return $removed;
  }
