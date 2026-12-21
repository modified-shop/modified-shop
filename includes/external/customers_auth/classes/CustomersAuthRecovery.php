<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // recovery codes: 10 per account, stored as password hashes, each code works once
  class CustomersAuthRecovery {

    const COUNT = 10;
    const LENGTH = 10;
    // without 0, O, 1, I and L
    const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    // wrong codes per account: 5 within 15 minutes, then 5 minutes pause
    const ACCOUNT_MAX = 5;
    const ACCOUNT_WINDOW = 900;
    const ACCOUNT_PAUSE = 300;

    // the recovery session in $_SESSION['customers_auth_recovery'] lasts 30 minutes
    const SESSION_KEY = 'customers_auth_recovery';
    const SESSION_LIFETIME = 1800;
    // new passkeys one session may collect
    const PASSKEY_MAX = 5;
    // the new codes, encrypted, until the customer confirmed them
    const CODES_KEY = 'customers_auth_codes';

    private static $error = '';


    // replaces all codes, returns the 10 new codes in clear text (shown once)
    public static function generate($customers_id) {
      $customers_id = (int)$customers_id;
      if ($customers_id < 1) {
        return false;
      }

      $codes = array();
      $hashes = array();
      for ($i = 0; $i < self::COUNT; $i++) {
        $code = self::random_code();
        $codes[] = $code;
        $hashes[] = password_hash(self::normalize($code), PASSWORD_DEFAULT);
      }

      return (self::replace_codes($customers_id, $hashes, 0) ? $codes : false);
    }


    // new hashes first, then the old codes go: the account never ends up without codes
    // false keeps the old set; new rows that cannot be removed again go with the next set
    private static function replace_codes($customers_id, $hashes, $confirmed) {
      // rows of the set from an earlier call stay as they are: written again, a code used in between would be unused again
      $stored = ($confirmed ? self::stored_hashes($customers_id, $hashes) : array());
      if ($confirmed && count($hashes) > 0 && count($stored) === count($hashes)) {
        // old codes whose delete failed go now
        xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_AUTH_RECOVERY_CODES."
                            WHERE customers_id = '".$customers_id."'
                              AND code_hash NOT IN (".self::hash_list($hashes).")", 'db_link', $query_info);
        if ($query_info['success'] !== true) {
          return false;
        }
        return (CustomersAuthAccount::update($customers_id, array('recovery_time' => time(), 'recovery_confirmed' => 1)) === true);
      }

      // an unconfirmed set is marked first, so a failure afterwards can only ask for one confirmation more
      if (!$confirmed && CustomersAuthAccount::update($customers_id, array('recovery_confirmed' => 0)) !== true) {
        return false;
      }

      $ids = array();
      foreach ($hashes as $hash) {
        if (in_array($hash, $stored, true)) {
          continue;
        }
        xtc_db_query("INSERT INTO ".TABLE_CUSTOMERS_AUTH_RECOVERY_CODES."
                        (customers_id, code_hash, used_time)
                      VALUES
                        ('".$customers_id."', '".xtc_db_input($hash)."', NULL)", 'db_link', $query_info);
        if ($query_info['success'] !== true || $query_info['insert_id'] < 1) {
          self::drop_codes($customers_id, $ids);
          return false;
        }
        $ids[] = (int)$query_info['insert_id'];
      }
      if (count($ids) < 1) {
        return false;
      }

      xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_AUTH_RECOVERY_CODES."
                          WHERE customers_id = '".$customers_id."'
                            AND code_id < ".min($ids)."
                            AND code_hash NOT IN (".self::hash_list($hashes).")", 'db_link', $query_info);
      if ($query_info['success'] !== true) {
        self::drop_codes($customers_id, $ids);
        return false;
      }

      // the new set is in force; an unconfirmed set has its mark already, a confirmed one needs this update and the repeat writes it
      $updated = (CustomersAuthAccount::update($customers_id, array(
        'recovery_time' => time(),
        'recovery_confirmed' => ($confirmed ? 1 : 0),
      )) === true);
      return ($updated || !$confirmed);
    }


    // the hashes of the set that are stored for the account; a failed read throws
    private static function stored_hashes($customers_id, $hashes) {
      if (count($hashes) < 1) {
        return array();
      }
      $stored = array();
      $code_query = xtc_db_query("SELECT code_hash
                                    FROM ".TABLE_CUSTOMERS_AUTH_RECOVERY_CODES."
                                   WHERE customers_id = '".(int)$customers_id."'
                                     AND code_hash IN (".self::hash_list($hashes).")");
      while ($code = xtc_db_fetch_array($code_query)) {
        $stored[] = (string)$code['code_hash'];
      }
      // the end gives null, a failed read false
      if ($code === false) {
        throw new RuntimeException('customers_auth: the recovery codes of the account '.(int)$customers_id.' could not be read');
      }
      return array_values(array_unique($stored));
    }


    private static function hash_list($hashes) {
      $list = array();
      foreach ($hashes as $hash) {
        $list[] = "'".xtc_db_input($hash)."'";
      }
      return implode(', ', $list);
    }


    private static function drop_codes($customers_id, $ids) {
      if (count($ids) > 0) {
        xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_AUTH_RECOVERY_CODES."
                            WHERE customers_id = '".(int)$customers_id."'
                              AND code_id IN (".implode(', ', array_map('intval', $ids)).")");
      }
    }


    // one code in the display format XXXXX-XXXXX
    public static function random_code() {
      $code = '';
      for ($i = 0; $i < self::LENGTH; $i++) {
        $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
      }
      return substr($code, 0, 5).'-'.substr($code, 5);
    }


    // 10 characters of the alphabet or false
    public static function normalize($input) {
      if (!is_string($input)) {
        return false;
      }
      $code = strtoupper(preg_replace('/[\s\-]+/', '', $input));
      if (preg_match('/^['.self::ALPHABET.']{'.self::LENGTH.'}$/D', $code) !== 1) {
        return false;
      }
      return $code;
    }


    // 'ok', 'invalid' or 'blocked'
    public static function check($customers_id, $input) {
      $customers_id = (int)$customers_id;
      // a code in the wrong form is no guess: it takes no attempt
      if (self::normalize($input) === false) {
        return 'invalid';
      }
      // the attempt of the account is taken before the check, so parallel requests cannot exceed the limit
      if (CustomersAuthLimit::ip_blocked()
          || !CustomersAuthLimit::reserve('recovery', 'account', $customers_id, self::ACCOUNT_MAX, self::ACCOUNT_WINDOW, self::ACCOUNT_PAUSE)
          ) {
        return 'blocked';
      }

      // in state 1 (support recovery) and without a strong method no code works; the failure counts like any other
      try {
        $account = CustomersAuthAccount::get($customers_id);
        $void = (!empty($account['state']) || !CustomersAuthPolicy::has_strong_method($account));
      } catch (Throwable $e) {
        return 'invalid';
      }
      $code = (!$void ? self::normalize($input) : false);
      if ($code !== false) {
        $codes_query = xtc_db_query("SELECT code_id, code_hash
                                       FROM ".TABLE_CUSTOMERS_AUTH_RECOVERY_CODES."
                                      WHERE customers_id = '".$customers_id."'
                                        AND used_time IS NULL");
        while ($row = xtc_db_fetch_array($codes_query)) {
          if (password_verify($code, (string)$row['code_hash'])) {
            // the conditional update lets only one request use the code
            xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_RECOVERY_CODES."
                             SET used_time = ".CustomersAuthTime::sql(time())."
                           WHERE code_id = '".(int)$row['code_id']."'
                             AND customers_id = '".$customers_id."'
                             AND used_time IS NULL", 'db_link', $query_info);
            // a failed write is no wrong code, the IP is not counted
            if ($query_info['success'] !== true) {
              return 'invalid';
            }
            if ($query_info['affected_rows'] === 1) {
              CustomersAuthLimit::reset('recovery', 'account', $customers_id);
              // the last code is used: a required strong level asks for a new set with the next request (setup)
              self::reconcile($customers_id);
              return 'ok';
            }
            break;
          }
        }
        // the end gives null, a failed read false: no wrong code, the IP is not counted
        if ($row === false) {
          return 'invalid';
        }
      }

      $account_blocked = CustomersAuthLimit::blocked('recovery', 'account', $customers_id);
      $ip_blocked = CustomersAuthLimit::fail('login', 'ip', xtc_get_ip_address(), CustomersAuthLimit::IP_MAX, CustomersAuthLimit::IP_WINDOW, CustomersAuthLimit::IP_PAUSE);
      return (($account_blocked || $ip_blocked) ? 'blocked' : 'invalid');
    }


    public static function left($customers_id) {
      $left_query = xtc_db_query("SELECT COUNT(*) AS total
                                    FROM ".TABLE_CUSTOMERS_AUTH_RECOVERY_CODES."
                                   WHERE customers_id = '".(int)$customers_id."'
                                     AND used_time IS NULL");
      // COUNT(*) always gives a row
      $left = xtc_db_fetch_array($left_query);
      if (!is_array($left)) {
        throw new RuntimeException('customers_auth: the recovery codes of the account '.(int)$customers_id.' could not be counted');
      }
      return (int)$left['total'];
    }


    // a confirmed set without an unused code counts as no set: after the last code and at every strong sign-in,
    // so a set used up before the update or a failed write after the last code is caught later.
    // Check and write are one statement: a new set another session saves meanwhile has unused codes and stays confirmed
    public static function reconcile($customers_id) {
      $customers_id = (int)$customers_id;
      try {
        xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH."
                         SET recovery_confirmed = 0,
                             date_modified = ".CustomersAuthTime::sql(time())."
                       WHERE customers_id = '".$customers_id."'
                         AND recovery_confirmed > 0
                         AND NOT EXISTS (SELECT 1
                                           FROM ".TABLE_CUSTOMERS_AUTH_RECOVERY_CODES."
                                          WHERE customers_id = '".$customers_id."'
                                            AND used_time IS NULL)", 'db_link', $query_info);
      } catch (Throwable $e) {
        // the next strong sign-in tries again
      }
    }


    public static function confirm($customers_id) {
      return CustomersAuthAccount::update($customers_id, array('recovery_confirmed' => 1));
    }


    // codes only stand in for a strong method, without one they are void
    public static function clear($customers_id) {
      $customers_id = (int)$customers_id;
      if ($customers_id < 1) {
        return false;
      }
      xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_AUTH_RECOVERY_CODES."
                          WHERE customers_id = '".$customers_id."'", 'db_link', $query_info);
      if ($query_info['success'] !== true) {
        return false;
      }
      return CustomersAuthAccount::update($customers_id, array('recovery_time' => 0, 'recovery_confirmed' => 0));
    }


    // reason of the last failed finish(), for pages and tests
    public static function last_error() {
      return self::$error;
    }


    // $proof is 'password', 'email' or 'support'
    // everything new waits in this session; the database stays as it is until finish()
    public static function begin($customers_id, $proof) {
      $customers_id = (int)$customers_id;
      $_SESSION[self::SESSION_KEY] = array(
        'customers_id' => $customers_id,
        'proof' => (string)$proof,
        'started' => time(),
        'totp' => false,
        'passkeys' => array(),
        'code_hashes' => array(),
        'codes_confirmed' => false,
        'password' => '',
        // new passkeys get their own handle, so they do not replace an old passkey on the same authenticator
        'user_handle' => bin2hex(random_bytes(32)),
      );
      unset($_SESSION[CustomersAuthTotp::SETUP_KEY], $_SESSION[self::CODES_KEY]);

      // the marker of the session may exist already
      if (isset($_SESSION[CustomersAuthSession::KEY]['customers_id']) && (int)$_SESSION[CustomersAuthSession::KEY]['customers_id'] === $customers_id) {
        $_SESSION[CustomersAuthSession::KEY]['recovery_proof'] = (string)$proof;
      }
    }


    // the state of the recovery session or false; after 30 minutes it is gone with everything new
    // 'totp' tells whether a new app is confirmed, 'totp_pending' holds its encrypted secret,
    // 'password' the hash of a new password or ''
    public static function state() {
      if (!isset($_SESSION[self::SESSION_KEY]) || !is_array($_SESSION[self::SESSION_KEY])) {
        return false;
      }
      $state = $_SESSION[self::SESSION_KEY];
      $age = (isset($state['started']) ? time() - (int)$state['started'] : self::SESSION_LIFETIME + 1);
      if (!isset($state['customers_id'], $state['proof']) || (int)$state['customers_id'] < 1 || $age < 0 || $age > self::SESSION_LIFETIME) {
        unset($_SESSION[self::SESSION_KEY], $_SESSION[self::CODES_KEY]);
        return false;
      }

      $pending = (isset($state['totp']) && is_array($state['totp']) && isset($state['totp']['secret'], $state['totp']['step']) ? $state['totp'] : array());
      $state['totp'] = (count($pending) > 0);
      $state['totp_pending'] = $pending;

      $passkeys = array();
      if (isset($state['passkeys']) && is_array($state['passkeys'])) {
        foreach ($state['passkeys'] as $row) {
          if (is_array($row) && isset($row['credential_hash'])) {
            $passkeys[] = $row;
          }
        }
      }
      $state['passkeys'] = $passkeys;

      $hashes = (isset($state['code_hashes']) && is_array($state['code_hashes']) ? array_values($state['code_hashes']) : array());
      $state['code_hashes'] = $hashes;
      $state['codes_confirmed'] = (!empty($state['codes_confirmed']) && count($hashes) === self::COUNT);
      $state['password'] = ((isset($state['password']) && is_string($state['password'])) ? $state['password'] : '');
      $state['user_handle'] = ((isset($state['user_handle']) && is_string($state['user_handle']) && preg_match('/^[0-9a-f]{64}$/D', $state['user_handle']) === 1) ? $state['user_handle'] : '');
      return $state;
    }


    // the new passkeys this recovery holds, for the exclude list of the next registration
    public static function pending_passkeys($customers_id) {
      $state = self::state();
      if ($state === false || (int)$state['customers_id'] !== (int)$customers_id) {
        return array();
      }
      return $state['passkeys'];
    }


    // the user handle of the new passkeys of this recovery, binary, or false
    public static function user_handle($customers_id) {
      $state = self::state();
      if ($state === false || (int)$state['customers_id'] !== (int)$customers_id || $state['user_handle'] === '') {
        return false;
      }
      return hex2bin($state['user_handle']);
    }


    // true when this recovery may set a new password: the method is on for the account and the password was not
    // part of the proof. Without it an account with the app alone could not sign in after the recovery
    public static function password_allowed($customers_id) {
      $state = self::state();
      if ($state === false || (int)$state['customers_id'] !== (int)$customers_id || (string)$state['proof'] === 'password') {
        return false;
      }
      try {
        $customer = CustomersAuthPolicy::customer((int)$customers_id);
      } catch (Throwable $e) {
        return false;
      }
      return (is_array($customer) && CustomersAuthPolicy::method_enabled('password', CustomersAuthPolicy::is_admin($customer)));
    }


    // the new password waits as hash in the session, the account stays as it is; the caller has checked the password rules
    public static function set_password($customers_id, $password) {
      if (!self::password_allowed($customers_id) || !is_string($password) || $password === '') {
        return false;
      }
      if (!function_exists('xtc_encrypt_password') && defined('DIR_FS_INC')) {
        require_once(DIR_FS_INC.'xtc_encrypt_password.inc.php');
      }
      $hash = xtc_encrypt_password($password);
      if (!is_string($hash) || $hash === '') {
        return false;
      }
      $_SESSION[self::SESSION_KEY]['password'] = $hash;
      return true;
    }


    // the app of the customer is confirmed with its code: the secret waits in the session, the account stays as it is
    public static function add_totp($customers_id, $code) {
      $customers_id = (int)$customers_id;
      $state = self::state();
      if ($state === false || (int)$state['customers_id'] !== $customers_id) {
        return false;
      }

      $pending = CustomersAuthTotp::confirm_setup_pending($customers_id, $code);
      if ($pending === false) {
        return false;
      }
      $_SESSION[self::SESSION_KEY]['totp'] = $pending;
      return true;
    }


    public static function passkey_full() {
      $state = self::state();
      return ($state === false || count($state['passkeys']) >= self::PASSKEY_MAX);
    }


    // the registration of the customer is verified: the row waits in the session, the table stays as it is
    public static function add_passkey($customers_id, $credential, $name) {
      $customers_id = (int)$customers_id;
      self::$error = '';
      $state = self::state();
      if ($state === false || (int)$state['customers_id'] !== $customers_id || count($state['passkeys']) >= self::PASSKEY_MAX) {
        return self::fail('passkey');
      }

      $row = CustomersAuthPasskey::verify_registration($customers_id, $credential, $name);
      if ($row === false) {
        return self::fail('passkey');
      }
      foreach ($state['passkeys'] as $known) {
        if (hash_equals((string)$known['credential_hash'], (string)$row['credential_hash'])) {
          return self::fail('passkey');
        }
      }

      $_SESSION[self::SESSION_KEY]['passkeys'][] = $row;
      return true;
    }


    // new codes for the session: the hashes wait in the session, the clear text goes to the caller (shown once)
    public static function new_codes($customers_id) {
      $customers_id = (int)$customers_id;
      $state = self::state();
      if ($state === false || (int)$state['customers_id'] !== $customers_id) {
        return false;
      }

      $codes = array();
      $hashes = array();
      for ($i = 0; $i < self::COUNT; $i++) {
        $code = self::random_code();
        $codes[] = $code;
        $hashes[] = password_hash(self::normalize($code), PASSWORD_DEFAULT);
      }

      $_SESSION[self::SESSION_KEY]['code_hashes'] = $hashes;
      $_SESSION[self::SESSION_KEY]['codes_confirmed'] = false;
      return $codes;
    }


    // the customer saved the codes: the clear text leaves the session
    public static function confirm_codes($customers_id) {
      $state = self::state();
      if ($state === false || (int)$state['customers_id'] !== (int)$customers_id || count($state['code_hashes']) !== self::COUNT) {
        return false;
      }
      $_SESSION[self::SESSION_KEY]['codes_confirmed'] = true;
      unset($_SESSION[self::CODES_KEY]);
      return true;
    }


    // ends the recovery: the new access is written first, the old ones go after, then the password version;
    // a support recovery opens the account last
    // every statement is consistent on its own; a failure in between never locks the customer out and finish() can run again
    public static function finish($customers_id) {
      if (self::finish_steps($customers_id) !== true) {
        return false;
      }
      // 11. one notice for the whole recovery, after the lock
      CustomersAuthNotify::send((int)$customers_id, 'recovery_done');
      return true;
    }


    private static function finish_steps($customers_id) {
      self::$error = '';
      $locked = false;
      try {
        $customers_id = (int)$customers_id;
        $state = self::state();
        if ($state === false || (int)$state['customers_id'] !== $customers_id) {
          return self::fail('state');
        }
        // the support must not send a new link or release the account in the middle of the steps
        $locked = CustomersAuthLock::account($customers_id);
        if (!$locked) {
          return self::fail('lock');
        }
        $customer = CustomersAuthPolicy::customer($customers_id);
        if (!is_array($customer) || (string)$customer['account_type'] !== '0') {
          return self::fail('customer');
        }
        // a new support link or a release since the start of this request has ended the session
        if (!isset($_SESSION['customer_time']) || (int)$_SESSION['customer_time'] !== (int)$customer['customers_password_time']) {
          return self::fail('session');
        }

        // all checks come before the first write
        $account = CustomersAuthAccount::get($customers_id);
        // a release by the support ends every recovery that did not start with its link
        if (!empty($account['state']) && (string)$state['proof'] !== 'support') {
          return self::fail('session');
        }
        $admin = CustomersAuthPolicy::is_admin($customer);
        $staged = self::staged($customer, $account, $state);
        if ($staged['error'] !== '') {
          return self::fail($staged['error']);
        }
        $use_totp = $staged['totp'];
        $use_passkeys = $staged['passkeys'];
        // the old password stays only after the proof by password, otherwise a new one of this session replaces it
        $new_password = (((string)$state['proof'] !== 'password' && CustomersAuthPolicy::method_enabled('password', $admin)) ? (string)$state['password'] : '');
        if ($use_totp && !CustomersAuthTotp::pending_valid($customers_id, $state['totp_pending'])) {
          return self::fail('totp');
        }
        if (!$state['codes_confirmed'] || count($state['code_hashes']) !== self::COUNT) {
          return self::fail('codes');
        }

        // everything new is written before anything old goes, so a failed step leaves the old or the new ways in use
        // 1. an account without a passkey of this domain takes the new handle first: its first passkey here signs in as
        // soon as it is stored; passkeys of other domains go in step 8 anyway
        if (count($use_passkeys) > 0 && CustomersAuthPasskey::count($customers_id) < 1
            && ($state['user_handle'] === '' || CustomersAuthAccount::update($customers_id, array('user_handle' => $state['user_handle'])) !== true)
            )
        {
          return self::fail('passkey');
        }

        // 2. new passkeys: a row that exists already is a repeat of this call
        $keep = array();
        foreach ($use_passkeys as $row) {
          $passkey_id = CustomersAuthPasskey::store($customers_id, $row);
          // the first failure stops, the passkeys after it wait for the repeat
          if ($passkey_id === false || (int)$passkey_id < 1) {
            return self::fail('passkey');
          }
          $keep[] = (int)$passkey_id;
        }

        // 3. codes of the session replace the old ones
        if (!self::replace_codes($customers_id, $state['code_hashes'], 1)) {
          return self::fail('codes');
        }

        // 4. password: it stays when it was part of the proof, otherwise the new one or an unknown hash replaces it
        if ($new_password !== '') {
          xtc_db_query("UPDATE ".TABLE_CUSTOMERS."
                           SET customers_password = '".xtc_db_input($new_password)."'
                         WHERE customers_id = '".$customers_id."'", 'db_link', $query_info);
          if ($query_info['success'] !== true || CustomersAuthAccount::update($customers_id, array('password_removed' => 0)) !== true) {
            return self::fail('password');
          }
        } elseif ((string)$state['proof'] !== 'password' && empty($account['password_removed'])) {
          if (!function_exists('xtc_encrypt_password') && defined('DIR_FS_INC')) {
            require_once(DIR_FS_INC.'xtc_encrypt_password.inc.php');
          }
          xtc_db_query("UPDATE ".TABLE_CUSTOMERS."
                           SET customers_password = '".xtc_db_input(xtc_encrypt_password(bin2hex(random_bytes(32))))."'
                         WHERE customers_id = '".$customers_id."'", 'db_link', $query_info);
          if ($query_info['success'] !== true || CustomersAuthAccount::update($customers_id, array('password_removed' => 1)) !== true) {
            return self::fail('password');
          }
        }

        // 5. the new TOTP replaces the old one only now, so the old app signs in until the codes and the password are in;
        // an old one without a successor goes in step 7
        if ($use_totp && CustomersAuthTotp::write_pending($customers_id, $state['totp_pending']) !== true) {
          return self::fail('totp');
        }

        // 6. the handle of the new passkeys becomes the handle of the account: until here the old passkeys sign in,
        // from here the new ones, never none
        if (count($use_passkeys) > 0
            && ($state['user_handle'] === '' || CustomersAuthAccount::update($customers_id, array('user_handle' => $state['user_handle'])) !== true)
            )
        {
          return self::fail('passkey');
        }

        // 7. the old app without a successor: only now, so it still signs in while the handle, codes or password fail
        if (!$use_totp && CustomersAuthTotp::remove($customers_id) !== true) {
          return self::fail('totp');
        }

        // 8. old passkeys, in every rp_id: only now, so the last one still signs in while codes or password fail
        xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_AUTH_PASSKEYS."
                            WHERE customers_id = '".$customers_id."'".(!empty($keep) ? "
                              AND passkey_id NOT IN (".implode(', ', $keep).")" : ''), 'db_link', $query_info);
        if ($query_info['success'] !== true) {
          return self::fail('passkey');
        }

        // 9. password version: every other session ends, a pending address change and a reset link end with them
        if (!function_exists('xtc_password_time_update')) {
          require_once(DIR_FS_INC.'xtc_password_time_update.inc.php');
        }
        $version = xtc_password_time_update($customers_id, array(
          'customers_email_address_new' => '',
          'customers_email_request_key' => '',
          'customers_email_request_time' => 'null',
          'password_request_key' => '',
          'password_request_time' => 'null',
        ));
        // without the new version the old sessions stay valid: the customer must try again
        if ($version === false) {
          return self::fail('version');
        }
        // this session keeps the new version only while step 10 can fail, so the customer can repeat it
        $session_time = $_SESSION['customer_time'];
        $_SESSION['customer_time'] = $version;

        // 10. support recovery: only now the account is open again and the log gets 'completed'
        // a repeat after this step finds the account open and logs nothing twice
        if ((string)$state['proof'] === 'support' && !empty($account['state'])) {
          CustomersAuthSupport::complete($customers_id);
          // only a failed log may pass; with the account still locked the customer must try again
          $after = CustomersAuthAccount::get($customers_id);
          if (!empty($after['state'])) {
            return self::fail('support');
          }
        }
        // after the success this session ends like every other one
        $_SESSION['customer_time'] = $session_time;

        unset($_SESSION[self::SESSION_KEY], $_SESSION[self::CODES_KEY], $_SESSION[CustomersAuthTotp::SETUP_KEY]);
        return true;
      } catch (Throwable $e) {
        return self::fail('exception');
      } finally {
        if ($locked) {
          CustomersAuthLock::release();
        }
      }
    }


    // the rule of finish(): afterwards the account signs in and confirms with what is left, the old password only after
    // the proof by password, otherwise a new one of this session
    private static function ways_after($customer, $account, $state, $totp, $passkeys) {
      $password_method = CustomersAuthPolicy::method_enabled('password', CustomersAuthPolicy::is_admin($customer));
      $keep_password = (((string)$state['proof'] === 'password' && empty($account['password_removed']) && $password_method)
                        || ((string)$state['proof'] !== 'password' && $password_method && (string)$state['password'] !== ''));
      return CustomersAuthPolicy::keeps_ways($customer, $account, array('password' => $keep_password, 'passkeys' => $passkeys, 'passkeys_other' => 0, 'totp' => $totp));
    }


    // the new methods of the session as finish() takes them, with 'error' as the reason it would stop: a method that
    // the shop switched off meanwhile counts nothing and is not stored
    private static function staged($customer, $account, $state) {
      $admin = CustomersAuthPolicy::is_admin($customer);
      $staged = array('error' => '',
                      'totp' => ($state['totp'] && CustomersAuthPolicy::method_enabled('totp', $admin)),
                      'passkeys' => (CustomersAuthPolicy::method_enabled('passkey', $admin) ? $state['passkeys'] : array()),
                      );
      // a new passkey counts only where it signs in: the shop can use passkeys now, its domain is the current one and
      // it carries the handle that the account takes in step 6 of finish()
      foreach ($staged['passkeys'] as $row) {
        if (!CustomersAuthPasskey::available($admin) || CustomersAuthPasskey::rp_id() === '' || !isset($row['rp_id']) || (string)$row['rp_id'] !== CustomersAuthPasskey::rp_id()
            || $state['user_handle'] === '' || !isset($row['user_handle']) || !hash_equals($state['user_handle'], (string)$row['user_handle'])
            )
        {
          $staged['error'] = 'passkey';
          return $staged;
        }
      }
      if (!$staged['totp'] && count($staged['passkeys']) < 1) {
        $staged['error'] = 'method';
      } elseif (!self::ways_after($customer, $account, $state, $staged['totp'], count($staged['passkeys']))) {
        $staged['error'] = 'ways';
      }
      return $staged;
    }


    // the wizard: '' when finish() would take the new methods of the session, otherwise the reason it would stop
    public static function ready_error($customers_id) {
      $state = self::state();
      if ($state === false || (int)$state['customers_id'] !== (int)$customers_id) {
        return 'state';
      }
      $customer = CustomersAuthPolicy::customer((int)$customers_id);
      if (!is_array($customer)) {
        return 'customer';
      }
      $staged = self::staged($customer, CustomersAuthAccount::get((int)$customers_id), $state);
      return $staged['error'];
    }


    private static function fail($reason) {
      self::$error = $reason;
      return false;
    }

  }
