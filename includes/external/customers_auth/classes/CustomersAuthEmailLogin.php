<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // login by magic link and e-mail code, and the e-mail proof for a logged in account
  // a used link or code proves the mailbox: it confirms an address that is still open
  // table customers_auth_requests, key (customers_id, request_type); no secret is stored in clear text
  // every statement is atomic on its own, there are no transactions
  class CustomersAuthEmailLogin {

    const TYPE_LOGIN = 'email_login';
    const TYPE_RECOVERY = 'recovery_proof';

    const SESSION_LOGIN = 'customers_auth_email';
    const SESSION_RECOVERY = 'customers_auth_recovery_mail';

    // link and code are valid for 10 minutes
    const VALID = 600;

    // per account: 60 seconds between two requests, 5 requests in 15 minutes
    const SEND_GAP = 60;
    const SEND_MAX = 5;
    const SEND_WINDOW = 900;

    // per IP: 10 requests in 15 minutes, then 15 minutes pause
    const IP_MAX = 10;
    const IP_WINDOW = 900;
    const IP_PAUSE = 900;

    // wrong codes per account over all requests: 5 in 15 minutes, then 5 minutes pause
    const CODE_MAX = 5;
    const CODE_WINDOW = 900;
    const CODE_PAUSE = 300;

    // wrong codes against one request, the 5th clears the code
    const CODE_FAILS = 5;

    private static $error = '';
    private static $customer = false;


    // reason of the last failure, for pages and tests only, never for answers to strangers
    public static function last_error() {
      return self::$error;
    }


    // the account row of the last used link or code, read before it was used up, or false
    // the login takes the password version of this row, so a change in the meantime ends the new session
    public static function last_customer() {
      return self::$customer;
    }


    public static function available($admin) {
      return (defined('SEND_EMAILS') && SEND_EMAILS == 'true'
              && (CustomersAuthPolicy::method_enabled('email_link', ($admin === true))
                  || CustomersAuthPolicy::method_enabled('email_code', ($admin === true))
                  )
              );
    }


    // $method is email_link or email_code; an unconfirmed address is fine, a used link or code confirms it
    public static function allowed($customer, $account, $method) {
      if (!is_array($customer) || !in_array($method, array('email_link', 'email_code'), true)) {
        return false;
      }
      // the support recovery (state 1) leaves only the support link
      if (is_array($account) && !empty($account['state'])) {
        return false;
      }
      if (!isset($customer['account_type']) || (string)$customer['account_type'] !== '0'
          || !isset($customer['customers_email_address']) || trim((string)$customer['customers_email_address']) === ''
          ) {
        return false;
      }
      if (!CustomersAuthPolicy::method_enabled($method, CustomersAuthPolicy::is_admin($customer))) {
        return false;
      }
      return empty($account[$method.'_off']);
    }


    // always true, so the answer tells nothing about the account or a limit
    public static function request($email_address) {
      self::$error = '';
      try {
        $email = self::clean_email($email_address);
        $binding = bin2hex(random_bytes(16));
        $stored = self::process_request($email, $binding);
        self::remember(self::SESSION_LOGIN, array('email' => $email), $binding, $stored);
      } catch (Throwable $e) {
        self::$error = 'exception';
      }
      return true;
    }


    // read only, true for a known and not expired token of a request that is still allowed
    public static function link_valid($customers_id, $token) {
      self::$error = '';
      $token_hash = self::token_hash($token);
      if ($token_hash === false) {
        return false;
      }

      $customers_id = (int)$customers_id;
      try {
        $customer = CustomersAuthPolicy::customer($customers_id);
        if (!is_array($customer) || !self::allowed($customer, CustomersAuthAccount::get($customers_id), 'email_link')) {
          return false;
        }
      } catch (Throwable $e) {
        self::$error = 'exception';
        return false;
      }

      try {
        return self::link_matches($customers_id, $token_hash, $customer);
      } catch (Throwable $e) {
        self::$error = 'exception';
        return false;
      }
    }


    // the customers_id or false; a failure counts for the IP limit login
    public static function consume_link($customers_id, $token) {
      self::$error = '';
      self::$customer = false;
      try {
        $customers_id = (int)$customers_id;
        if (self::ip_blocked()) {
          return self::fail_link('blocked');
        }

        $token_hash = self::token_hash($token);
        $customer = CustomersAuthPolicy::customer($customers_id);
        if ($token_hash === false || !is_array($customer) || !self::allowed($customer, CustomersAuthAccount::get($customers_id), 'email_link')) {
          return self::fail_link('invalid');
        }

        // the link is checked and the address confirmed before the link is used up, so a failed confirmation keeps it
        if (!self::link_matches($customers_id, $token_hash, $customer)) {
          return self::fail_link('invalid');
        }
        if (!self::confirm_address($customers_id, $customer['customers_email_address'])) {
          self::$error = 'store';
          return false;
        }

        // one conditional update lets only one request use the link, and it ends the code too
        xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                         SET token_hash = '',
                             code_hash = '',
                             expires = NULL
                       WHERE customers_id = '".$customers_id."'
                         AND request_type = '".self::TYPE_LOGIN."'
                         AND token_hash = '".$token_hash."'
                         AND target_email = '".xtc_db_input(self::address_key($customer['customers_email_address']))."'
                         AND expires >= ".CustomersAuthTime::sql(time()), 'db_link', $query_info);
        // a failed write is no wrong link, the IP is not counted
        if ($query_info['success'] !== true) {
          self::$error = 'store';
          return false;
        }
        if ($query_info['affected_rows'] !== 1) {
          return self::fail_link('invalid');
        }
        self::$customer = $customer;
        return $customers_id;
      } catch (Throwable $e) {
        self::$error = 'exception';
        return false;
      }
    }


    // array('result' => 'ok'|'invalid'|'blocked', 'customers_id' => id or 0)
    public static function consume_code($code) {
      self::$error = '';
      try {
        $entry = self::session_entry(self::SESSION_LOGIN);
        $customers_id = 0;
        $scope = '';
        if (is_array($entry) && isset($entry['email'])) {
          $customers_id = self::find_customer_id($entry['email']);
          // an unknown address gets a limit of its own, so a limit tells nothing about the account
          $scope = ($customers_id > 0 ? (string)$customers_id : 'unknown|'.hash('sha256', self::address_key($entry['email'])));
        }
        return self::consume_entry(self::TYPE_LOGIN, self::SESSION_LOGIN, $entry, $customers_id, $scope, $code);
      } catch (Throwable $e) {
        self::$error = 'exception';
        return array('result' => 'invalid', 'customers_id' => 0);
      }
    }


    // proof of the address for the recovery; always true, so the answer tells nothing about the account or a limit
    // it does not need the e-mail login and no verified address, but a regular account with codes left and mails on
    public static function request_recovery($email_address) {
      self::$error = '';
      try {
        $email = self::clean_email($email_address);
        $binding = bin2hex(random_bytes(16));
        $stored = self::process_recovery($email, $binding);
        self::remember(self::SESSION_RECOVERY, array('email' => $email), $binding, $stored);
      } catch (Throwable $e) {
        self::$error = 'exception';
      }
      return true;
    }


    // array('result' => 'ok'|'invalid'|'blocked', 'customers_id' => id or 0)
    public static function consume_recovery($code) {
      self::$error = '';
      try {
        $entry = self::session_entry(self::SESSION_RECOVERY);
        $customers_id = 0;
        $scope = '';
        if (is_array($entry) && isset($entry['email'])) {
          $customers_id = self::find_customer_id($entry['email']);
          // an unknown address gets a limit of its own, so a limit tells nothing about the account
          $scope = ($customers_id > 0 ? (string)$customers_id : 'unknown|'.hash('sha256', self::address_key($entry['email'])));
        }
        return self::consume_entry(self::TYPE_RECOVERY, self::SESSION_RECOVERY, $entry, $customers_id, $scope, $code);
      } catch (Throwable $e) {
        self::$error = 'exception';
        return array('result' => 'invalid', 'customers_id' => 0);
      }
    }


    // true when a new request was stored, which replaces the binding of the session
    private static function process_request($email, $binding) {
      if (!self::available(false) && !self::available(true)) {
        self::$error = 'disabled';
        return false;
      }
      if (self::ip_blocked('email_request')) {
        self::$error = 'limit';
        return false;
      }
      if (!self::count_request()) {
        self::$error = 'limit';
        return false;
      }

      // the same work runs for an unknown address
      $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
      $code = self::new_code();
      $token_hash = hash('sha256', $token);
      $code_hash = self::code_hash(self::TYPE_LOGIN, $code, $binding);

      $customers_id = self::find_customer_id($email);
      if ($customers_id < 1) {
        self::$error = 'unknown';
        return false;
      }

      $customer = CustomersAuthPolicy::customer($customers_id);
      $account = CustomersAuthAccount::get($customers_id);
      $link_ok = self::allowed($customer, $account, 'email_link');
      $code_ok = (self::allowed($customer, $account, 'email_code') && $code_hash !== false);
      if (!$link_ok && !$code_ok) {
        self::$error = 'allowed';
        return false;
      }
      if (!self::available(CustomersAuthPolicy::is_admin($customer))) {
        self::$error = 'disabled';
        return false;
      }

      if (!self::gate($customers_id, self::TYPE_LOGIN)) {
        self::$error = 'limit';
        return false;
      }
      if (!self::store($customers_id,
                       self::TYPE_LOGIN,
                       ($link_ok ? $token_hash : ''),
                       ($code_ok ? $code_hash : ''),
                       $customer['customers_email_address'])
          ) {
        self::$error = 'store';
        return false;
      }

      // the request is stored already: an exception while the mail is built counts as a mail that did not go out
      try {
        $page = (defined('FILENAME_LOGIN_AUTH') ? FILENAME_LOGIN_AUTH : 'login_auth.php');
        $sent = self::send_mail('customers_auth_email_login', 'EMAIL_LOGIN', $customer, array(
                  'LINK' => ($link_ok ? self::href($page, 'action=email_link&id='.$customers_id.'&key='.$token) : ''),
                  'CODE' => ($code_ok ? $code : ''),
                ));
      } catch (Throwable $e) {
        $sent = false;
      }
      if (!$sent) {
        self::$error = 'mail';
        self::discard($customers_id, self::TYPE_LOGIN, ($link_ok ? $token_hash : ''), ($code_ok ? $code_hash : ''));
      }
      return true;
    }


    // true when a new request was stored, which replaces the binding of the session
    private static function process_recovery($email, $binding) {
      if (!defined('SEND_EMAILS') || SEND_EMAILS != 'true') {
        self::$error = 'disabled';
        return false;
      }
      if (self::ip_blocked('email_request')) {
        self::$error = 'limit';
        return false;
      }
      if (!self::count_request()) {
        self::$error = 'limit';
        return false;
      }

      // the same work runs for an unknown address
      $code = self::new_code();
      $code_hash = self::code_hash(self::TYPE_RECOVERY, $code, $binding);

      $customers_id = self::find_customer_id($email);
      if ($customers_id < 1) {
        self::$error = 'unknown';
        return false;
      }

      $customer = CustomersAuthPolicy::customer($customers_id);
      $account = CustomersAuthAccount::get($customers_id);
      if (!self::recovery_allowed($customer, $account)) {
        self::$error = 'allowed';
        return false;
      }
      if ($code_hash === false) {
        self::$error = 'store';
        return false;
      }

      if (!self::gate($customers_id, self::TYPE_RECOVERY)) {
        self::$error = 'limit';
        return false;
      }
      if (!self::store($customers_id, self::TYPE_RECOVERY, '', $code_hash, $customer['customers_email_address'])) {
        self::$error = 'store';
        return false;
      }

      try {
        $sent = self::send_mail('customers_auth_recovery_proof', 'RECOVERY_PROOF', $customer, array(
                  'LINK' => '',
                  'CODE' => $code,
                ));
      } catch (Throwable $e) {
        $sent = false;
      }
      if (!$sent) {
        self::$error = 'mail';
        self::discard($customers_id, self::TYPE_RECOVERY, '', $code_hash);
      }
      return true;
    }


    // a regular account with a mail address, with recovery codes left and not in the support recovery (state 1);
    // codes count only next to a strong method, like in CustomersAuthRecovery::check()
    private static function recovery_allowed($customer, $account) {
      return (is_array($customer)
              && is_array($account)
              && isset($customer['account_type']) && (string)$customer['account_type'] === '0'
              && isset($customer['customers_email_address']) && trim((string)$customer['customers_email_address']) !== ''
              && empty($account['state'])
              && CustomersAuthPolicy::has_strong_method($account)
              && CustomersAuthRecovery::left($customer['customers_id']) > 0
              );
    }


    // $entry is the checked session entry or false, $scope names the account for the limit
    private static function consume_entry($type, $session_key, $entry, $customers_id, $scope, $code) {
      $invalid = array('result' => 'invalid', 'customers_id' => 0);
      self::$customer = false;

      // a code in the wrong form is no guess: it takes no attempt
      if (self::clean_code($code) === false) {
        self::$error = 'code';
        return $invalid;
      }
      // the attempt of the account is taken before the check, so parallel requests cannot exceed the limit
      if (self::ip_blocked()
          || ($scope !== '' && !CustomersAuthLimit::reserve('email_code', 'account', $scope, self::CODE_MAX, self::CODE_WINDOW, self::CODE_PAUSE))
          ) {
        self::$error = 'blocked';
        return array('result' => 'blocked', 'customers_id' => 0);
      }
      if (!is_array($entry)) {
        self::$error = 'binding';
        return self::code_failed($scope, 0, $invalid);
      }

      $code = self::clean_code($code);
      $customer = ($customers_id > 0 ? CustomersAuthPolicy::customer($customers_id) : false);
      $row = null;
      $permitted = false;
      if (is_array($customer)) {
        $account = CustomersAuthAccount::get($customers_id);
        $permitted = ($type == self::TYPE_RECOVERY ? self::recovery_allowed($customer, $account) : self::allowed($customer, $account, 'email_code'));
      }
      if ($permitted) {
        $row_query = xtc_db_query("SELECT code_hash, expires, target_email
                                     FROM ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                                    WHERE customers_id = '".(int)$customers_id."'
                                      AND request_type = '".$type."'
                                      AND code_hash != ''
                                      AND expires >= ".CustomersAuthTime::sql(time()));
        // a failed read is no wrong code: counted against the request it could end a right one
        $row = xtc_db_fetch_array($row_query);
        if ($row === false) {
          self::$error = 'store';
          return $invalid;
        }
      }

      // the compare runs in every case
      $expected = ($code !== false ? self::code_hash($type, $code, $entry['binding']) : false);
      // a key that cannot be read is no wrong code: counted against the request it could end a right one
      if ($code !== false && $expected === false) {
        self::$error = 'key';
        return $invalid;
      }
      $stored = (is_array($row) ? (string)$row['code_hash'] : '');
      $match = hash_equals(($stored !== '' ? $stored : str_repeat('1', 64)), ($expected !== false ? $expected : str_repeat('0', 64)));

      if (!$match || !is_array($row) || !self::same_address($row['target_email'], $customer['customers_email_address'])) {
        self::$error = 'code';
        return self::code_failed($scope, $customers_id, $invalid, $type);
      }

      // confirmed before the code is used up, so a failed confirmation keeps the code
      if ($type != self::TYPE_RECOVERY && !self::confirm_address($customers_id, $customer['customers_email_address'])) {
        self::$error = 'store';
        return $invalid;
      }

      // one conditional update lets only one request use the code, and it ends the link too
      xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                       SET token_hash = '',
                           code_hash = '',
                           expires = NULL
                     WHERE customers_id = '".(int)$customers_id."'
                       AND request_type = '".$type."'
                       AND code_hash = '".$expected."'
                       AND expires >= ".CustomersAuthTime::sql(time()), 'db_link', $query_info);
      if ($query_info['success'] !== true) {
        self::$error = 'store';
        return $invalid;
      }
      if ($query_info['affected_rows'] !== 1) {
        self::$error = 'code';
        return self::code_failed($scope, $customers_id, $invalid, $type);
      }

      CustomersAuthLimit::reset('email_code', 'account', $scope);
      unset($_SESSION[$session_key]);
      self::$customer = $customer;
      return array('result' => 'ok', 'customers_id' => (int)$customers_id);
    }


    // counts a wrong code for the request and the IP, the account is counted by the reservation; the failure that starts a pause is already 'blocked'
    private static function code_failed($scope, $customers_id, $invalid, $type = '') {
      if ($customers_id > 0 && $type !== '') {
        // the code is set first: later assignments see the new count in MySQL
        xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                         SET code_hash = CASE WHEN code_fail_count + 1 >= ".self::CODE_FAILS." THEN '' ELSE code_hash END,
                             code_fail_count = code_fail_count + 1
                       WHERE customers_id = '".(int)$customers_id."'
                         AND request_type = '".$type."'
                         AND code_hash != ''");
      }

      $account_blocked = ($scope !== '' && CustomersAuthLimit::blocked('email_code', 'account', $scope));
      $ip_blocked = self::count_login_failure();
      if ($account_blocked || $ip_blocked) {
        return array('result' => 'blocked', 'customers_id' => 0);
      }
      return $invalid;
    }


    // like the password reset of the core; only an open address that is still the one of the request; false when the update fails
    private static function confirm_address($customers_id, $email_address) {
      xtc_db_query("UPDATE ".TABLE_CUSTOMERS."
                       SET customers_email_verified = '".date('Y-m-d H:i:s')."',
                           customers_email_verify_key = '',
                           customers_email_verify_time = null,
                           customers_email_verify_count = 0
                     WHERE customers_id = '".(int)$customers_id."'
                       AND customers_email_verified IS NULL
                       AND customers_email_address = '".xtc_db_input($email_address)."'", 'db_link', $query_info);
      return ($query_info['success'] === true);
    }


    // send limit per account: the conditional update decides, only affected_rows 1 may send
    private static function gate($customers_id, $type) {
      $customers_id = (int)$customers_id;
      $now = time();

      xtc_db_query("INSERT IGNORE INTO ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                      (customers_id, request_type, token_hash, code_hash, expires, code_fail_count, send_count, send_first, send_last, target_email)
                    VALUES
                      ('".$customers_id."', '".$type."', '', '', NULL, 0, 0, NULL, NULL, '')", 'db_link', $query_info);
      if ($query_info['success'] !== true) {
        return false;
      }

      // send_count is set first: later assignments see the new values in MySQL; NULL counts as an expired window
      $window_sql = CustomersAuthTime::sql($now - self::SEND_WINDOW);
      xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                       SET send_count = CASE WHEN (send_first IS NULL OR send_first < ".$window_sql.") THEN 1 ELSE send_count + 1 END,
                           send_first = CASE WHEN (send_first IS NULL OR send_first < ".$window_sql.") THEN ".CustomersAuthTime::sql($now)." ELSE send_first END,
                           send_last = ".CustomersAuthTime::sql($now)."
                     WHERE customers_id = '".$customers_id."'
                       AND request_type = '".$type."'
                       AND (send_last IS NULL OR send_last <= ".CustomersAuthTime::sql($now - self::SEND_GAP).")
                       AND (send_first IS NULL OR send_first < ".$window_sql." OR send_count < ".self::SEND_MAX.")", 'db_link', $query_info);
      return ($query_info['affected_rows'] === 1);
    }


    // the new request replaces the old one, the hashes of the old link and code are gone
    private static function store($customers_id, $type, $token_hash, $code_hash, $email) {
      xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                       SET token_hash = '".xtc_db_input($token_hash)."',
                           code_hash = '".xtc_db_input($code_hash)."',
                           expires = ".CustomersAuthTime::sql(time() + self::VALID).",
                           code_fail_count = 0,
                           target_email = '".xtc_db_input(self::address_key($email))."'
                     WHERE customers_id = '".(int)$customers_id."'
                       AND request_type = '".$type."'", 'db_link', $query_info);
      return ($query_info['affected_rows'] === 1);
    }


    // a request whose mail did not go out is void; the send counters stay, and a newer request is not touched.
    // The link finds the request, else the code: wrong codes in between may have emptied the code already
    private static function discard($customers_id, $type, $token_hash, $code_hash) {
      if ($token_hash === '' && $code_hash === '') {
        return;
      }
      xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                       SET token_hash = '',
                           code_hash = '',
                           expires = NULL
                     WHERE customers_id = '".(int)$customers_id."'
                       AND request_type = '".$type."'
                       AND ".($token_hash !== '' ? "token_hash = '".xtc_db_input($token_hash)."'" : "code_hash = '".xtc_db_input($code_hash)."'"), 'db_link', $query_info);
      if ($query_info['success'] !== true) {
        $result = 'the request could not be dropped and holds until it expires';
      } elseif ($query_info['affected_rows'] === 1) {
        $result = 'the request was dropped';
      } else {
        $result = 'a newer request or the wrong codes have replaced it already';
      }
      trigger_error('customers_auth: the mail of the request '.$type.' for the account '.(int)$customers_id.' was not sent, '.$result, E_USER_WARNING);
    }


    // a stored, not expired link of the request for the current address
    private static function link_matches($customers_id, $token_hash, $customer) {
      $row = self::load_row($customers_id, self::TYPE_LOGIN);
      return (is_array($row)
              && $row['token_hash'] !== ''
              && hash_equals($row['token_hash'], $token_hash)
              && CustomersAuthTime::unix($row['expires']) >= time()
              && self::same_address($row['target_email'], $customer['customers_email_address'])
              );
    }


    private static function load_row($customers_id, $type) {
      $row_query = xtc_db_query("SELECT token_hash, code_hash, expires, target_email
                                   FROM ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                                  WHERE customers_id = '".(int)$customers_id."'
                                    AND request_type = '".$type."'");
      // no row gives null, a failure false; a failed read is no wrong link
      $row = xtc_db_fetch_array($row_query);
      if ($row === false) {
        throw new RuntimeException('customers_auth: the request of the account '.(int)$customers_id.' could not be read');
      }
      return (is_array($row) ? $row : false);
    }


    // the binding changes only with a new request; a refused request keeps the code that still works
    private static function remember($key, $data, $binding, $stored) {
      $old = (isset($_SESSION[$key]) && is_array($_SESSION[$key]) ? $_SESSION[$key] : false);
      if (!$stored && is_array($old) && self::entry_valid($old)) {
        $same = true;
        foreach ($data as $name => $value) {
          if (!isset($old[$name]) || ($name === 'email' ? !self::same_address($old[$name], $value) : (string)$old[$name] !== (string)$value)) {
            $same = false;
          }
        }
        if ($same) {
          return;
        }
      }

      $_SESSION[$key] = $data + array('binding' => $binding, 'time' => time());
    }


    // the session entry when it is complete and not older than the validity, otherwise false
    private static function session_entry($key) {
      if (!isset($_SESSION[$key]) || !is_array($_SESSION[$key]) || !self::entry_valid($_SESSION[$key])) {
        return false;
      }
      return $_SESSION[$key];
    }


    private static function entry_valid($entry) {
      return (isset($entry['binding'], $entry['time'])
              && is_string($entry['binding'])
              && preg_match('/^[0-9a-f]{32}$/D', $entry['binding']) === 1
              && is_int($entry['time'])
              && $entry['time'] + self::VALID >= time()
              && $entry['time'] <= time() + 60
              );
    }


    // HMAC of the code with a key from the secret and the binding of the session; false without a key
    private static function code_hash($type, $code, $binding) {
      $purposes = array(self::TYPE_RECOVERY => 'recovery_proof');
      $key = CustomersAuthCrypto::subkey(isset($purposes[$type]) ? $purposes[$type] : 'email_code');
      if ($key === false || !is_string($binding)) {
        return false;
      }
      return hash_hmac('sha256', (string)$code, $key.$binding);
    }


    private static function new_code() {
      return sprintf('%08d', random_int(0, 99999999));
    }


    // 8 digits or false; spaces and hyphens from copy and paste are dropped
    private static function clean_code($code) {
      if (!is_string($code) && !is_int($code)) {
        return false;
      }
      $code = preg_replace('/[\s\-]+/', '', (string)$code);
      return (preg_match('/^[0-9]{8}$/D', $code) === 1 ? $code : false);
    }


    // SHA-256 of a token in the format of the module or false
    private static function token_hash($token) {
      if (!is_string($token) || preg_match('/^[A-Za-z0-9_\-]{43}$/D', $token) !== 1) {
        return false;
      }
      return hash('sha256', $token);
    }


    private static function clean_email($email_address) {
      if (!is_string($email_address)) {
        return '';
      }
      $email_address = trim($email_address);
      return (strlen($email_address) <= 255 ? $email_address : '');
    }


    // stored and compared in lower case, the database compares addresses without case too
    private static function address_key($email_address) {
      return strtolower(trim((string)$email_address));
    }


    private static function same_address($stored, $current) {
      return hash_equals(self::address_key($stored), self::address_key($current));
    }


    // 0 for an unknown address or an account that is not regular
    private static function find_customer_id($email_address) {
      $email_address = self::clean_email($email_address);
      if ($email_address === '') {
        return 0;
      }
      $customer_query = xtc_db_query("SELECT customers_id
                                        FROM ".TABLE_CUSTOMERS."
                                       WHERE customers_email_address = '".xtc_db_input($email_address)."'
                                         AND account_type = '0'
                                       LIMIT 1");
      // no row gives null, a failure false; a failed read is no unknown address
      $customer = xtc_db_fetch_array($customer_query);
      if ($customer === false) {
        throw new RuntimeException('customers_auth: the account of an address could not be read');
      }
      return (is_array($customer) ? (int)$customer['customers_id'] : 0);
    }


    // requests count against email_request, link and code attempts against login
    private static function ip_blocked($limit = 'login') {
      return (($limit === 'login') ? CustomersAuthLimit::ip_blocked() : CustomersAuthLimit::blocked($limit, 'ip', xtc_get_ip_address()));
    }


    // takes one request of the IP; false while the pause runs, the maximum is used or the count fails
    private static function count_request() {
      return CustomersAuthLimit::reserve('email_request', 'ip', xtc_get_ip_address(), self::IP_MAX, self::IP_WINDOW, self::IP_PAUSE);
    }


    private static function count_login_failure() {
      return CustomersAuthLimit::fail('login', 'ip', xtc_get_ip_address(), CustomersAuthLimit::IP_MAX, CustomersAuthLimit::IP_WINDOW, CustomersAuthLimit::IP_PAUSE);
    }


    private static function fail_link($reason) {
      self::$error = $reason;
      if ($reason !== 'blocked') {
        self::count_login_failure();
      }
      return false;
    }


    private static function href($page, $parameters) {
      return ((defined('RUN_MODE_ADMIN') && function_exists('xtc_catalog_href_link'))
              ? xtc_catalog_href_link($page, $parameters, 'SSL', false)
              : xtc_href_link($page, $parameters, 'SSL', false));
    }


    // the sign-in mail can be built in the language of the session, which send_mail() takes: its texts and both templates.
    // Without them an e-mail login is no way to sign in
    public static function mail_ready() {
      $language = self::mail_language();
      return (self::mail_texts('EMAIL_LOGIN', $language) !== false
              && CustomersAuthTemplate::mail('customers_auth_email_login', $language, 'html') !== ''
              && CustomersAuthTemplate::mail('customers_auth_email_login', $language, 'txt') !== ''
              );
    }


    // a code needs the key of the module for its HMAC; without it a request sends the link alone
    public static function code_ready() {
      return (CustomersAuthCrypto::subkey('email_code') !== false);
    }


    // $name is the mail template, $constant the part of the language constants
    private static function send_mail($name, $constant, $customer, $vars) {
      $language = self::mail_language();
      $texts = self::mail_texts($constant, $language);
      if ($texts === false) {
        return false;
      }

      $name_text = trim($customer['customers_firstname'].' '.$customer['customers_lastname']);
      return CustomersAuthMail::send($customer['customers_email_address'],
                                     $name_text,
                                     $texts['subject'],
                                     $name,
                                     $vars + array(
                                       'NAME' => $name_text,
                                       'INTRO' => $texts['text'],
                                       'VALID_MINUTES' => (int)(self::VALID / 60),
                                     ),
                                     $language
                                     );
    }


    private static function mail_language() {
      return ((isset($_SESSION['language']) && is_string($_SESSION['language'])) ? $_SESSION['language'] : 'english');
    }


    // subject and text of a mail or false; the shop has loaded the extra language files already, the admin has not
    private static function mail_texts($constant, $language) {
      $subject = 'CUSTOMERS_AUTH_MAIL_SUBJECT_'.$constant;
      $text = 'CUSTOMERS_AUTH_MAIL_TEXT_'.$constant;
      if (!defined($text)) {
        self::load_language($language);
      }
      if (!defined($subject) || !defined($text)) {
        return false;
      }
      return array('subject' => constant($subject), 'text' => constant($text));
    }


    private static function load_language($language) {
      if (!CustomersAuthTemplate::valid_language($language) || !defined('DIR_FS_CATALOG')) {
        return;
      }
      $file = DIR_FS_CATALOG.'lang/'.$language.'/extra/customers_auth_mail.php';
      // require_once of a file PHP cannot read ends the request
      if (is_file($file) && is_readable($file)) {
        require_once($file);
      }
    }

  }
