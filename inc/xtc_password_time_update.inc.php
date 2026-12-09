<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // updates the account with the columns of $sql_data_array (values as in xtc_db_perform()) and a new password version,
  // which ends the other sessions; $parameters are further conditions of the update
  // the version is one higher than the stored one and at least the current time, so two changes in the same second
  // never share a value; LAST_INSERT_ID(expr) hands it to the insert id of this statement
  // returns the new version, or false when no row matched
  function xtc_password_time_update($customers_id, $sql_data_array = array(), $parameters = '') {
    $set = array("customers_password_time = LAST_INSERT_ID(GREATEST(customers_password_time + 1, ".time()."))");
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

    xtc_db_query("UPDATE ".TABLE_CUSTOMERS."
                     SET ".implode(",
                         ", $set)."
                   WHERE customers_id = '".(int)$customers_id."'".
                         (($parameters != '') ? " AND ".$parameters : ''), 'db_link', $query_info);
    // read before the query hooks, a statement of a hook changes both values on the connection
    if ($query_info['affected_rows'] != 1 || $query_info['insert_id'] < 1) {
      return false;
    }

    return (int)$query_info['insert_id'];
  }
