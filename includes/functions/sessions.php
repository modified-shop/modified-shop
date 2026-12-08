<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommerce(sessions.php,v 1.16 2003/04/02); www.oscommerce.com
   (c) 2003	nextcommerce (sessions.php,v 1.5 2003/08/13); www.nextcommerce.org
   (c) 2006 XT-Commerce (sessions.php 1195 2005-08-28)

   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  define('SESSION_LIFE_ADMIN_DEFAULT', 7200);

  $SESS_LIFE = ((defined('SESSION_LIFE_CUSTOMERS')) ? (int)SESSION_LIFE_CUSTOMERS : 1440);
  if (defined('RUN_MODE_ADMIN')) {
    $SESS_LIFE = defined('SESSION_LIFE_ADMIN') ? (int)SESSION_LIFE_ADMIN : (int)SESSION_LIFE_ADMIN_DEFAULT;
  }
  
  @ini_set("session.gc_maxlifetime", $SESS_LIFE);
  @ini_set("session.gc_probability", 100);
  @ini_set('session.cookie_httponly', true);
  
  foreach(auto_include(DIR_FS_CATALOG.'includes/extra/sessions/','php') as $file) require_once ($file);
  
  defined('SESSION_LOCK_TIMEOUT') or define('SESSION_LOCK_TIMEOUT', 30);

  if (STORE_SESSIONS == 'mysql') {
    class ModifiedSessionHandler implements SessionHandlerInterface {

      private $session_id = null;
      private $lock_acquired = false;

      function open(string $save_path, string $session_name): bool
      {
        return true;
      }

      function close(): bool
      {
        if ($this->lock_acquired && $this->session_id !== null) {
          xtc_db_query("SELECT RELEASE_LOCK('" . xtc_db_input('MODsid_' . xtc_session_hash($this->session_id)) . "')");
          $this->lock_acquired = false;
        }

        return true;
      }

      function read(string $session_id): string|false
      {
        global $LoggingManager;

        $this->session_id = $session_id;

        $lock_query = xtc_db_query("SELECT GET_LOCK('" . xtc_db_input('MODsid_' . xtc_session_hash($session_id)) . "', " . (int)SESSION_LOCK_TIMEOUT . ") AS session_lock");
        $lock_result = xtc_db_fetch_array($lock_query);
        $this->lock_acquired = (isset($lock_result['session_lock']) && $lock_result['session_lock'] == '1');

        if (!$this->lock_acquired && isset($LoggingManager)) {
          $LoggingManager->warning('Session lock could not be acquired within ' . SESSION_LOCK_TIMEOUT . 's, session changes will not be saved');
        }

        return $this->readWithoutLock($session_id);
      }

      function readWithoutLock(string $session_id): string|false
      {
        return $this->readHashWithoutLock(xtc_session_hash($session_id));
      }

      // for callers that only know the stored hash, such as whos_online
      function readHashWithoutLock(string $session_hash): string|false
      {
        $value_query = xtc_db_query("SELECT value
                                       FROM " . TABLE_SESSIONS . "
                                      WHERE sesskey = '" . xtc_db_input($session_hash) . "'
                                        AND expiry > '" . time() . "'");
        if (xtc_db_num_rows($value_query) == 1) {
          $value = xtc_db_fetch_array($value_query);

          if (isset($value['value']) && $value['value'] != '') {
            return base64_decode($value['value']);
          }
        }

        return '';
      }

      function write(string $session_id, string $val): bool
      {
        if (!$this->owns_lock($session_id)) {
          return true;
        }

        $this->save($session_id, $val, true);

        return true;
      }

      function destroy(string $session_id): bool
      {
        if (!$this->owns_lock($session_id)) {
          return true;
        }

        xtc_db_query("DELETE FROM " . TABLE_SESSIONS . " WHERE sesskey = '" . xtc_db_input(xtc_session_hash($session_id)) . "'");

        return true;
      }

      function recreate(string $old_session_id, string $new_session_id, string $session_data): bool
      {
        if (!$this->owns_lock($old_session_id)
            || !$this->save($new_session_id, $session_data, false)
            )
        {
          return false;
        }

        $result = xtc_db_query("DELETE FROM " . TABLE_SESSIONS . " WHERE sesskey = '" . xtc_db_input(xtc_session_hash($old_session_id)) . "'");
        if ($result === false) {
          xtc_db_query("DELETE FROM " . TABLE_SESSIONS . " WHERE sesskey = '" . xtc_db_input(xtc_session_hash($new_session_id)) . "'");

          return false;
        }

        return true;
      }

      function gc(int $maxlifetime): int|false 
      {
        $expired_before = time();
        if (defined('DELETE_GUEST_ACCOUNT') && DELETE_GUEST_ACCOUNT == 'true') {
          require_once(DIR_FS_INC.'xtc_read_session_fields.inc.php');
          $session_query = xtc_db_query("SELECT sesskey,
                                                value
                                           FROM " . TABLE_SESSIONS . "
                                          WHERE expiry < '" . $expired_before . "'");
          while ($session = xtc_db_fetch_array($session_query)) {
            $customer = xtc_read_session_fields(base64_decode($session['value'], true), array(
              'customer_id' => true,
              'account_type' => true,
            ));
            if (!isset($customer['customer_id'], $customer['account_type'])
                || !in_array($customer['account_type'], array(1, '1'), true)
                || (!is_int($customer['customer_id']) && !(is_string($customer['customer_id']) && preg_match('/^[0-9]+\z/', $customer['customer_id'])))
                || (int)$customer['customer_id'] < 1) {
              continue;
            }
            
            $customer_id = (int)$customer['customer_id'];
            // Check the current account type in the same statement that deletes the customer.
            xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS." WHERE customers_id = '".$customer_id."' AND account_type = 1", 'db_link', $guest_delete);
            if ($guest_delete['success'] === true && $guest_delete['affected_rows'] == 1) {
              xtc_db_query("DELETE FROM ".TABLE_ADDRESS_BOOK." WHERE customers_id = '".$customer_id."'");
              xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_INFO." WHERE customers_info_id = '".$customer_id."'");
              xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_IP." WHERE customers_id = '".$customer_id."'");
            }
          }                                       
        }
        xtc_db_query("DELETE FROM " . TABLE_SESSIONS . " WHERE expiry < '" . $expired_before . "'");
        
        return xtc_db_affected_rows();
      }

      public function holds_lock(): bool
      {
        return $this->owns_lock(session_id());
      }

      private function owns_lock(string $session_id): bool
      {
        return $this->lock_acquired && $this->session_id === $session_id;
      }

      private function save(string $session_id, string $val, bool $update): bool
      {
        global $SESS_LIFE;

        if (isset($_SESSION['customers_status']['customers_status'])
            && $_SESSION['customers_status']['customers_status'] == '0'
            )
        {
          $SESS_LIFE = defined('SESSION_LIFE_ADMIN') ? (int)SESSION_LIFE_ADMIN : (int)SESSION_LIFE_ADMIN_DEFAULT;
        }
        $expiry = time() + (int)$SESS_LIFE;
        $value = base64_encode($val);

        $query = "INSERT INTO " . TABLE_SESSIONS . " (sesskey, expiry, value)
                  VALUES ('". xtc_db_input(xtc_session_hash($session_id)) ."', '".(int)$expiry."', '".xtc_db_input($value)."')";
        if ($update) {
          $query .= " ON DUPLICATE KEY UPDATE expiry = '".(int)$expiry."', value = '".xtc_db_input($value)."'";
        }

        $result = xtc_db_query($query);

        return $result !== false && ($update || xtc_db_affected_rows() === 1);
      }
    }

    $modified_session_handler = new ModifiedSessionHandler();
    session_set_save_handler($modified_session_handler, true);
  }

  function xtc_session_start() {
    if (preg_replace('/[a-zA-Z0-9]/', '', session_id()) != '') {
      xtc_session_id(xtc_generate_session_id());
    }
    $temp = session_start();
        
    return $temp;
  }

  function xtc_session_is_registered($variable) {
    return isset($_SESSION[$variable]);
  }

  function xtc_session_id($sessid = '') {
    if (!empty($sessid)) {
      $tempSessid = $sessid;
      if (preg_replace('/[a-zA-Z0-9]/', '', $tempSessid) != '') {
       $sessid = xtc_generate_session_id();
      }
      return session_id($sessid);
    } else {
      return session_id();
    }
  }

  function xtc_session_name($name = '') {
    if (!empty($name)) {
      $tempName = $name;
      if (preg_replace('/[a-zA-Z]/', '', $tempName) == '') {
        return session_name($name);
      }
      return false;
    } else {
      return session_name();
    }
  }

  function xtc_session_destroy() {
    if (isset($_COOKIE[xtc_session_name()])) {
      $cookie_params = session_get_cookie_params();
      $cookie_path = explode(';', $cookie_params['path'], 2);
      $samesite = isset($cookie_params['samesite']) ? $cookie_params['samesite'] : '';
      xtc_setcookie(xtc_session_name(), '', time()-3600, $cookie_path[0], $cookie_params['domain'],
                    $cookie_params['secure'], $cookie_params['httponly'], $samesite);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
      return session_destroy();
    }
  }

  function xtc_session_save_path($path = '') {
    if (!empty($path)) {
      $path = realpath($path);
      if (strpos($path, '/') === false
          || !is_dir($path) 
          || !is_writeable($path)
          )
      {
        $path = sys_get_temp_dir();
      }      
      return session_save_path($path);
    } else {
      return session_save_path();
    }
  }

  // Account and checkout entries must finish the change of session id before writing an identity.
  function xtc_session_renew() {
    global $http_domain, $https_domain, $session_started;

    if ((function_exists('session_status') && session_status() !== PHP_SESSION_ACTIVE)
        || (!function_exists('session_status') && empty($session_started))
        || session_id() === '' || headers_sent()) {
      return false;
    }

    // Keep the shop-to-checkout handover across different SSL and non-SSL domains.
    if ($http_domain != $https_domain) {
      return true;
    }

    $previous_id = session_id();

    if (xtc_session_recreate() !== true || session_status() !== PHP_SESSION_ACTIVE || session_id() === $previous_id) {
      return false;
    }

    global $modified_session_handler;
    return STORE_SESSIONS != 'mysql'
           || (is_object($modified_session_handler) && $modified_session_handler->holds_lock());
  }

  function xtc_session_renew_error() {
    return (defined('TEXT_SESSION_RENEW_ERROR') ? TEXT_SESSION_RENEW_ERROR : 'Please try signing in again.');
  }

  function xtc_session_recreate() {
    global $http_domain, $https_domain, $modified_session_handler;

    if ($http_domain == $https_domain) {
      // backup old session
      $session_backup = $_SESSION;
      $old_session_id = xtc_session_id();

      if (STORE_SESSIONS == 'mysql') {
        $new_session_id = xtc_generate_session_id();
        $session_data = session_encode();
        if ($session_data === false
            || !$modified_session_handler->recreate($old_session_id, $new_session_id, $session_data)
            )
        {
          return false;
        }
        session_abort();
      } else {
        if (!session_destroy()) {
          return false;
        }
        $new_session_id = xtc_generate_session_id();
      }

      // set new session
      xtc_session_id($new_session_id);
      if (!xtc_session_start()) {
        return false;
      }
      $_SESSION = $session_backup;

      // update whos_online
      if (!defined('MODULE_WHOS_ONLINE_STATUS') || MODULE_WHOS_ONLINE_STATUS == 'true') {
        xtc_db_query("UPDATE " . TABLE_WHOS_ONLINE . "
                         SET session_id = '".xtc_db_input(xtc_session_hash($new_session_id))."'
                       WHERE session_id = '".xtc_db_input(xtc_session_hash($old_session_id))."'");
      }

      return true;
    }

    return false;
  }

  function xtc_session_hash($session_id) {
    return substr(hash('sha256', $session_id), 0, 32);
  }

  function xtc_generate_session_id() {
    require_once (DIR_FS_INC.'xtc_random_charcode.inc.php');
    
    $session_id = md5(xtc_random_charcode(256));
    if (STORE_SESSIONS == 'mysql') {
      $check_query = xtc_db_query("SELECT sesskey
                                     FROM " . TABLE_SESSIONS . "
                                    WHERE sesskey = '" . xtc_db_input(xtc_session_hash($session_id)) . "'");
      if (xtc_db_num_rows($check_query) > 0) {
        xtc_generate_session_id();
      }
    } else {
      xtc_session_id($session_id);
      xtc_session_start();
      if (count($_SESSION) > 0) {
        session_destroy();
        xtc_generate_session_id();
      }
      session_destroy();
    }
    return $session_id;
  }
  
  function xtc_session_reset() {
    $valid_session_array = array(
      'customers_status',
      'language',
      'languages_id',
      'language_charset',
      'language_code',
      'tracking',
      'currency',
      'cart',
    );

    if (defined('MODULE_WISHLIST_SYSTEM_STATUS') && MODULE_WISHLIST_SYSTEM_STATUS == 'true') {
      $valid_session_array[] = 'wishlist';
    }

    foreach ($_SESSION as $k => $v) {
      if (!in_array($k, $valid_session_array)) {
        unset($_SESSION[$k]);
      }
    }
  }
  
  function unserialize_session_data($session_data) {
    if (suhosin_check()) {
      return 'ENCRYPTED';
    }
  
    require_once(DIR_FS_INC.'xtc_read_session_fields.inc.php');
    return xtc_read_session_cart($session_data);
  }

  function suhosin_check() {
    if (extension_loaded('suhosin') && xtc_get_cfg_var('suhosin.session.encrypt')) {
      return true;      
    }
    return false;
  }

  function xtc_get_cfg_var($ini_option){
    try {
      $ini_option_value = get_cfg_var($ini_option);
    } catch (Exception $e) {
      $ini_option_value = ini_get($ini_option);
      trigger_error($e->getMessage(), E_WARNING);
    }       
    return $ini_option_value;
  }
