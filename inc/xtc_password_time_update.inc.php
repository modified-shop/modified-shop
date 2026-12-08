<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // Updates the account and advances its session version in the same statement.
  // Returns the new version, 0 if the version is unknown, or false if the write failed.
  function xtc_password_time_update($customers_id, $sql_data_array = array(), $parameters = '') {
    $where = "customers_id = '".(int)$customers_id."'".(($parameters != '') ? " AND ".$parameters : '');
    $set = array("customers_password_time = LAST_INSERT_ID(GREATEST(customers_password_time + 1, ".time()."))");
    $query_info = xtc_customer_profile_write($where, $sql_data_array, $set);
    if ($query_info === false || (int)$query_info['affected_rows'] !== 1) {
      return false;
    }
    return isset($query_info['insert_id']) ? (int)$query_info['insert_id'] : 0;
  }

  function xtc_customer_profile_write($where, $sql_data_array, $set = array()) {
    foreach ($sql_data_array as $column => $value) {
      switch ((string)$value) {
        case 'now()':
        case 'null':
          $set[] = $column." = ".$value;
          break;
        default:
          $set[] = $column." = '".xtc_db_input($value)."'";
          break;
      }
    }

    $query_info = null;
    $result = xtc_db_query("UPDATE ".TABLE_CUSTOMERS."
                             SET ".implode(", ", $set)."
                           WHERE ".$where, 'db_link', $query_info);
    return ($result !== false && is_array($query_info)) ? $query_info : false;
  }

  // Saves an account profile and ends its other sessions when login details change.
  // Returns true for a profile-only save, or the result of xtc_password_time_update().
  function xtc_customer_profile_update($customers_id, $sql_data_array, $parameters = '') {
    $where = "customers_id = '".(int)$customers_id."'".(($parameters != '') ? " AND ".$parameters : '');
    $query_info = null;
    $query = xtc_db_query("SELECT customers_email_address, customers_password_time
                            FROM ".TABLE_CUSTOMERS."
                           WHERE ".$where, 'db_link', $query_info);
    $account = ($query !== false) ? xtc_db_fetch_array($query) : false;
    if (!$account) {
      return false;
    }

    // Guard the write against other changes made after the account read.
    $guard = "customers_password_time = '".(int)$account['customers_password_time']."'"
            ." AND BINARY customers_email_address = BINARY '".xtc_db_input($account['customers_email_address'])."'";
    if (isset($sql_data_array['customers_password'])
        || $sql_data_array['customers_email_address'] !== $account['customers_email_address']) {
      $sql_data_array['password_request_key'] = '';
      $sql_data_array['password_request_time'] = 'null';
      return xtc_password_time_update($customers_id, $sql_data_array, (($parameters != '') ? $parameters." AND " : '').$guard);
    }

    // A profile-only save never needs to write the login address again.
    unset($sql_data_array['customers_email_address']);
    $where .= " AND ".$guard;
    $query_info = xtc_customer_profile_write($where, $sql_data_array);
    if ($query_info === false) {
      return false;
    }
    if ((int)$query_info['affected_rows'] === 1) {
      return true;
    }

    // MySQL reports zero changed rows for an update that saves unchanged values.
    $query = xtc_db_query("SELECT customers_id FROM ".TABLE_CUSTOMERS." WHERE ".$where, 'db_link', $query_info);
    return $query !== false && xtc_db_num_rows($query) === 1;
  }
