<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // named lock on a connection of its own, see xtc_email_address_lock(): a second lock
  // on the session's connection would release the session lock on MySQL before 5.7.5,
  // and named locks are server wide
  class CustomersAuthLock {

    const LINK = 'customers_auth_lock_link';

    private static $lock_name = '';
    private static $shutdown = false;


    // only one lock per request; a second call while one is held returns false
    public static function get($name, $timeout = 10) {
      if (self::$lock_name != '') {
        return false;
      }
      if (!is_string($name) || $name === '' || !function_exists('xtc_db_connect') || !function_exists('xtc_db_query')) {
        return false;
      }

      $lock_name = 'MODca_'.md5(DB_DATABASE.'|'.$name);
      if (!is_object(xtc_db_connect(DB_SERVER, DB_SERVER_USERNAME, DB_SERVER_PASSWORD, DB_DATABASE, self::LINK, false))) {
        return false;
      }

      $lock_query = xtc_db_query("SELECT GET_LOCK('".xtc_db_input($lock_name, self::LINK)."', ".max(0, (int)$timeout).") AS customers_auth_lock", self::LINK);
      $lock = xtc_db_fetch_array($lock_query);
      if (is_array($lock) && isset($lock['customers_auth_lock']) && $lock['customers_auth_lock'] == '1') {
        self::$lock_name = $lock_name;
        // a redirect ends the request without release(); on a persistent connection the lock would outlive it
        if (self::$shutdown === false) {
          register_shutdown_function(array(__CLASS__, 'release'));
          self::$shutdown = true;
        }
        return true;
      }

      xtc_db_close(self::LINK);
      return false;
    }


    // removals on the account page, the support and the end of a recovery check and write one after the other
    public static function account($customers_id, $timeout = 10) {
      return self::get('account_'.(int)$customers_id, $timeout);
    }


    public static function release() {
      if (self::$lock_name != '') {
        // at shutdown xtc_redirect() and application_bottom have closed the main connection
        xtc_db_query("SELECT RELEASE_LOCK('".xtc_db_input(self::$lock_name, self::LINK)."')", self::LINK);
        xtc_db_close(self::LINK);
        self::$lock_name = '';
      }
      return true;
    }

  }
