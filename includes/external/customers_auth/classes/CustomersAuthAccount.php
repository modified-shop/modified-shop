<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // one row per account in customers_auth, created on the first write
  class CustomersAuthAccount {

    // column => type, the only columns update() writes; 'time' is a DATETIME column that PHP handles as unix time
    private static $columns = array(
      'user_handle' => 'string',
      'password_removed' => 'int',
      'email_link_off' => 'int',
      'email_code_off' => 'int',
      'totp_secret' => 'string',
      'totp_time' => 'time',
      'totp_last_step' => 'int',
      'recovery_time' => 'time',
      'recovery_confirmed' => 'int',
      'state' => 'int',
      'date_modified' => 'time',
    );


    // initial state without a row, no write
    public static function defaults($customers_id) {
      $account = array('customers_id' => (int)$customers_id);
      foreach (self::$columns as $column => $type) {
        $account[$column] = (($type == 'string') ? '' : 0);
      }
      $account['exists'] = false;
      return $account;
    }


    public static function get($customers_id) {
      $account = self::defaults($customers_id);

      $account_query = xtc_db_query("SELECT *
                                       FROM ".TABLE_CUSTOMERS_AUTH."
                                      WHERE customers_id = '".(int)$customers_id."'");
      // a failed read must not look like an account without a second factor: no row gives null, a failure false
      $row = xtc_db_fetch_array($account_query);
      if ($row === false) {
        throw new RuntimeException('customers_auth: the account '.(int)$customers_id.' could not be read');
      }
      if (!is_array($row)) {
        return $account;
      }

      foreach (self::$columns as $column => $type) {
        if (isset($row[$column])) {
          if ($type == 'time') {
            $account[$column] = CustomersAuthTime::unix($row[$column]);
          } else {
            $account[$column] = (($type == 'int') ? (int)$row[$column] : (string)$row[$column]);
          }
        }
      }
      $account['exists'] = true;
      return $account;
    }


    // idempotent, the unique handle is random and never the customer id; a failed insert throws like a failed read
    public static function ensure($customers_id) {
      $customers_id = (int)$customers_id;
      if ($customers_id < 1) {
        return self::defaults($customers_id);
      }

      if (!self::insert_row($customers_id)) {
        throw new RuntimeException('customers_auth: the account '.$customers_id.' could not be created');
      }
      return self::get($customers_id);
    }


    private static function insert_row($customers_id) {
      xtc_db_query("INSERT IGNORE INTO ".TABLE_CUSTOMERS_AUTH."
                      (customers_id, user_handle, totp_secret, date_modified)
                    VALUES
                      ('".(int)$customers_id."', '".xtc_db_input(bin2hex(random_bytes(32)))."', '', ".CustomersAuthTime::sql(time()).")", 'db_link', $query_info);
      return ($query_info['success'] === true);
    }


    // $fields: column => value, unknown columns are ignored; true only when the write went through
    public static function update($customers_id, $fields) {
      $customers_id = (int)$customers_id;
      if ($customers_id < 1 || !is_array($fields) || !self::insert_row($customers_id)) {
        return false;
      }

      $fields['date_modified'] = time();
      $set = array();
      foreach ($fields as $column => $value) {
        if (!isset(self::$columns[$column])) {
          continue;
        }
        if (self::$columns[$column] == 'time') {
          $set[] = $column." = ".CustomersAuthTime::sql($value);
        } else {
          $set[] = $column." = ".((self::$columns[$column] == 'int')
                                  ? max(0, (int)$value)
                                  : "'".xtc_db_input((string)$value)."'");
        }
      }

      xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH."
                       SET ".implode(', ', $set)."
                     WHERE customers_id = '".$customers_id."'", 'db_link', $query_info);
      return ($query_info['success'] === true);
    }


    public static function has_totp($account) {
      return (is_array($account)
              && isset($account['totp_time'], $account['totp_secret'])
              && (int)$account['totp_time'] > 0
              && (string)$account['totp_secret'] !== ''
              );
    }

  }
