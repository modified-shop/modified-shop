<?php
/* -----------------------------------------------------------------------------------------
   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  function customers_manage_admins() {
    $customer_id = (isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : 0);
    // BOF - Backport for shops before 3.1.1, which have no get_admin_access()
    if (function_exists('get_admin_access')) {
      $admin_access = get_admin_access($customer_id);
    } else {
      $query = xtc_db_query("SELECT accounting
                              FROM ".TABLE_ADMIN_ACCESS."
                             WHERE customers_id = '".$customer_id."'");
      $admin_access = xtc_db_fetch_array($query);
    }
    // EOF - Backport for shops before 3.1.1
    return (isset($admin_access['accounting']) && $admin_access['accounting'] == 1);
  }

  function customers_account_locked($customers_id, $remove = false) {
    $customers_id = (int)$customers_id;
    if ($remove === true && $customers_id === 1) {
      return true;
    }
    if (($remove !== true && $customers_id === (int)$_SESSION['customer_id']) || customers_manage_admins()) {
      return false;
    }
    $query = xtc_db_query("SELECT customers_status
                            FROM ".TABLE_CUSTOMERS."
                           WHERE customers_id = '".$customers_id."'");
    $customer = xtc_db_fetch_array($query);
    return (is_array($customer) && (int)$customer['customers_status'] === 0);
  }

  function customers_admin_status_valid($status) {
    if (!is_scalar($status) || !ctype_digit((string)$status)) {
      return false;
    }
    $query = xtc_db_query("SELECT customers_status_id
                            FROM ".TABLE_CUSTOMERS_STATUS."
                           WHERE customers_status_id = '".(int)$status."'
                           LIMIT 1");
    return (xtc_db_num_rows($query) > 0);
  }

  function customers_admin_id_list($input) {
    $ids = array();
    foreach ((array)$input as $id) {
      if (is_scalar($id) && ctype_digit((string)$id) && (int)$id > 0) {
        $ids[(int)$id] = (int)$id;
      }
    }
    return array_values($ids);
  }
