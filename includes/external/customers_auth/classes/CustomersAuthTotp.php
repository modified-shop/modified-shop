<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // TOTP after RFC 6238: SHA1, 6 digits, 30 seconds, window -1/0/+1
  // a step is used once, the check runs on time(), never on the database time
  class CustomersAuthTotp {

    const DIGITS = 6;
    const PERIOD = 30;
    const WINDOW = 1;
    const SECRET_BYTES = 20;
    const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    // wrong codes per account: 5 within a day without a right one, then 5 minutes pause. Every further pause in a
    // row doubles, up to a day: six digits must not be open to hundreds of guesses a day for someone who has the
    // password. The window is a day, a shorter one would start over for whoever stays just below the maximum
    const ACCOUNT_MAX = 5;
    const ACCOUNT_WINDOW = 86400;
    const ACCOUNT_PAUSE = 300;
    const ACCOUNT_PAUSE_MAX = 86400;
    // the row of pauses ends with a right code or two days after its last pause
    const PAUSES_LIFETIME = 172800;

    // true while the attempt of this request is the last one before a pause
    private static $last_attempt = false;
    // why the last setup code was refused: 'blocked' while a pause runs, 'invalid' or 'store'; '' after a success
    private static $setup_error = '';

    const SETUP_KEY = 'customers_auth_totp_setup';
    // a secret that was shown is confirmed within this time, later the setup starts with a new one
    const SETUP_LIFETIME = 900;
    // purpose of the secret that waits in the recovery session
    const PENDING_AAD = 'recovery|';


    public static function generate_secret() {
      return self::base32_encode(random_bytes(self::SECRET_BYTES));
    }


    // RFC 4648 without padding
    public static function base32_encode($binary) {
      $binary = (string)$binary;
      $bits = '';
      $length = strlen($binary);
      for ($i = 0; $i < $length; $i++) {
        $bits .= str_pad(decbin(ord($binary[$i])), 8, '0', STR_PAD_LEFT);
      }

      $text = '';
      foreach (str_split($bits, 5) as $chunk) {
        $text .= self::ALPHABET[bindec(str_pad($chunk, 5, '0', STR_PAD_RIGHT))];
      }
      return $text;
    }


    // tolerates lower case, spaces and padding; false for anything else
    public static function base32_decode($text) {
      if (!is_string($text)) {
        return false;
      }
      $text = strtoupper(preg_replace('/[\s=]+/', '', $text));
      $length = strlen($text);
      // 1, 3 and 6 characters over a multiple of 8 cannot come from whole bytes
      if ($length < 1 || in_array($length % 8, array(1, 3, 6), true) || strspn($text, self::ALPHABET) !== $length) {
        return false;
      }

      $bits = '';
      for ($i = 0; $i < $length; $i++) {
        $bits .= str_pad(decbin(strpos(self::ALPHABET, $text[$i])), 5, '0', STR_PAD_LEFT);
      }

      $binary = '';
      foreach (str_split(substr($bits, 0, strlen($bits) - (strlen($bits) % 8)), 8) as $byte) {
        $binary .= chr(bindec($byte));
      }
      return $binary;
    }


    // code of one time step, false for an invalid secret
    public static function code($secret_base32, $step) {
      return self::code_digits($secret_base32, $step, self::DIGITS);
    }


    // the RFC 6238 vectors use 8 digits, so the length is a parameter
    public static function code_digits($secret_base32, $step, $digits) {
      $key = self::base32_decode((string)$secret_base32);
      if ($key === false) {
        return false;
      }

      // the counter stays below 2^32 for thousands of years, so the high word is 0
      $step = max(0, (int)$step);
      $hash = hash_hmac('sha1', pack('N2', 0, $step), $key, true);
      $offset = ord($hash[19]) & 0x0F;
      $value = ((ord($hash[$offset]) & 0x7F) << 24)
             | (ord($hash[$offset + 1]) << 16)
             | (ord($hash[$offset + 2]) << 8)
             | ord($hash[$offset + 3]);

      return str_pad((string)($value % (10 ** (int)$digits)), (int)$digits, '0', STR_PAD_LEFT);
    }


    // the code without spaces, false when it has not the form of a code
    private static function form($code) {
      if (!is_string($code) && !is_int($code)) {
        return false;
      }
      $code = preg_replace('/\s+/', '', (string)$code);
      return (preg_match('/^[0-9]{'.self::DIGITS.'}$/D', $code) === 1 ? $code : false);
    }


    // time step of the code, which must be greater than $last_step; false otherwise
    public static function match($secret_base32, $code, $last_step, $now = null) {
      $code = self::form($code);
      if ($code === false) {
        return false;
      }

      $current = (int)floor((($now === null) ? time() : (int)$now) / self::PERIOD);
      $found = false;
      // every step of the window is compared, the result does not depend on the order
      for ($step = $current - self::WINDOW; $step <= $current + self::WINDOW; $step++) {
        $expected = self::code($secret_base32, $step);
        if ($expected === false) {
          return false;
        }
        if (hash_equals($expected, $code) && $step > (int)$last_step && $step >= 0) {
          $found = $step;
        }
      }
      return $found;
    }


    public static function uri($secret_base32, $account_label, $issuer) {
      return 'otpauth://totp/'.rawurlencode((string)$issuer).':'.rawurlencode((string)$account_label)
             .'?secret='.rawurlencode((string)$secret_base32)
             .'&issuer='.rawurlencode((string)$issuer)
             .'&algorithm=SHA1&digits='.self::DIGITS.'&period='.self::PERIOD;
    }


    // 'ok', 'invalid' or 'blocked'
    public static function check_account($customers_id, $code) {
      $customers_id = (int)$customers_id;
      // a code in the wrong form is no guess: it takes no attempt
      if (self::form($code) === false) {
        self::$last_attempt = false;
        return 'invalid';
      }
      if (!self::reserve($customers_id)) {
        return 'blocked';
      }

      // in state 1 (support recovery) no TOTP logs in; the failure counts like any other
      try {
        $account = CustomersAuthAccount::get($customers_id);
      } catch (Throwable $e) {
        return 'invalid';
      }
      if (!CustomersAuthAccount::has_totp($account) || !empty($account['state'])) {
        return self::failed($customers_id);
      }
      // a secret that cannot be decrypted is no wrong code: no pause, no notice, no IP count
      $secret = CustomersAuthCrypto::decrypt($account['totp_secret'], (string)$customers_id);
      if ($secret === false) {
        self::$last_attempt = false;
        return 'invalid';
      }

      $step = self::match($secret, $code, $account['totp_last_step']);
      if ($step === false) {
        return self::failed($customers_id);
      }

      // the conditional update lets only one request use the step, and only while the app and the open state are unchanged
      xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH."
                       SET totp_last_step = ".(int)$step."
                     WHERE customers_id = '".$customers_id."'
                       AND totp_last_step < ".(int)$step."
                       AND totp_secret = '".xtc_db_input($account['totp_secret'])."'
                       AND state = 0", 'db_link', $query_info);
      // a failed write after a right code is no wrong code: no pause, no notice, no IP count
      if ($query_info['success'] !== true) {
        self::$last_attempt = false;
        return 'invalid';
      }
      if ($query_info['affected_rows'] !== 1) {
        return self::failed($customers_id);
      }

      self::succeeded($customers_id);
      return 'ok';
    }


    // returns the secret in clear text for the display, false without a usable key
    public static function start_setup($customers_id) {
      $secret = self::setup_secret($customers_id);
      if ($secret !== false) {
        return $secret;
      }

      $secret = self::generate_secret();
      $stored = CustomersAuthCrypto::encrypt($secret, 'setup|'.(int)$customers_id);
      if ($stored === false) {
        return false;
      }

      $_SESSION[self::SETUP_KEY] = array(
        'customers_id' => (int)$customers_id,
        'secret' => $stored,
        'started' => time(),
      );
      return $secret;
    }


    public static function setup_secret($customers_id) {
      if (!isset($_SESSION[self::SETUP_KEY]['customers_id'], $_SESSION[self::SETUP_KEY]['secret'])
          || (int)$_SESSION[self::SETUP_KEY]['customers_id'] !== (int)$customers_id
          ) {
        return false;
      }
      $age = (isset($_SESSION[self::SETUP_KEY]['started']) ? time() - (int)$_SESSION[self::SETUP_KEY]['started'] : self::SETUP_LIFETIME + 1);
      if ($age < 0 || $age > self::SETUP_LIFETIME) {
        unset($_SESSION[self::SETUP_KEY]);
        return false;
      }
      return CustomersAuthCrypto::decrypt((string)$_SESSION[self::SETUP_KEY]['secret'], 'setup|'.(int)$customers_id);
    }


    public static function confirm_setup($customers_id, $code) {
      $customers_id = (int)$customers_id;
      $result = self::verify_setup($customers_id, $code, (string)$customers_id);
      if ($result === false) {
        return false;
      }

      // a failed write keeps the setup in the session, the customer can confirm again
      if (CustomersAuthAccount::update($customers_id, array(
            'totp_secret' => $result['secret'],
            'totp_time' => time(),
            'totp_last_step' => $result['step'],
          )) !== true) {
        self::$setup_error = 'store';
        return false;
      }
      self::succeeded($customers_id);
      unset($_SESSION[self::SETUP_KEY]);
      return true;
    }


    // recovery: checks the code like confirm_setup() but writes nothing
    // returns array('secret' => encrypted for the purpose recovery, 'step' => time step) or false; finish() stores it
    public static function confirm_setup_pending($customers_id, $code) {
      $customers_id = (int)$customers_id;
      $result = self::verify_setup($customers_id, $code, self::PENDING_AAD.$customers_id);
      if ($result === false) {
        return false;
      }

      self::succeeded($customers_id);
      unset($_SESSION[self::SETUP_KEY]);
      return $result;
    }


    // writes the secret of confirm_setup_pending() to the account, encrypted for the account
    public static function write_pending($customers_id, $pending) {
      $customers_id = (int)$customers_id;
      if ($customers_id < 1 || !is_array($pending) || !isset($pending['secret'], $pending['step'])) {
        return false;
      }
      $secret = CustomersAuthCrypto::decrypt((string)$pending['secret'], self::PENDING_AAD.$customers_id);
      if ($secret === false || self::base32_decode($secret) === false) {
        return false;
      }
      // a repeat of finish() finds the secret in force: written again, a step used since then would count again
      $account = CustomersAuthAccount::get($customers_id);
      if (CustomersAuthAccount::has_totp($account)
          && CustomersAuthCrypto::decrypt((string)$account['totp_secret'], (string)$customers_id) === $secret
          )
      {
        return true;
      }
      $stored = CustomersAuthCrypto::encrypt($secret, (string)$customers_id);
      if ($stored === false) {
        return false;
      }

      return CustomersAuthAccount::update($customers_id, array(
        'totp_secret' => $stored,
        'totp_time' => time(),
        'totp_last_step' => max(0, (int)$pending['step']),
      ));
    }


    // a stored app that signs in now: check_account() takes no code while its secret cannot be decrypted
    public static function readable($customers_id, $account) {
      return (CustomersAuthAccount::has_totp($account)
              && CustomersAuthCrypto::decrypt((string)$account['totp_secret'], (string)(int)$customers_id) !== false
              );
    }


    // true when the pending secret can be read again
    public static function pending_valid($customers_id, $pending) {
      if (!is_array($pending) || !isset($pending['secret'], $pending['step'])) {
        return false;
      }
      $secret = CustomersAuthCrypto::decrypt((string)$pending['secret'], self::PENDING_AAD.(int)$customers_id);
      return ($secret !== false && self::base32_decode($secret) !== false);
    }


    // 'blocked' while the pause of the setup or of the IP runs, otherwise 'invalid' or 'store' after a refused code
    public static function setup_error() {
      return self::$setup_error;
    }


    // the code must fit the secret of the setup; the secret leaves encrypted for $aad
    private static function verify_setup($customers_id, $code, $aad) {
      self::$setup_error = 'invalid';
      // what can fail without a guess comes first, so no attempt is taken for it
      $secret = self::setup_secret($customers_id);
      if ($secret === false || self::form($code) === false) {
        return false;
      }
      $stored = CustomersAuthCrypto::encrypt($secret, $aad);
      if ($stored === false) {
        return false;
      }

      if (!self::reserve($customers_id, true)) {
        self::$setup_error = 'blocked';
        return false;
      }

      $step = self::match($secret, $code, 0);
      if ($step === false) {
        // a mistyped code of the own new app is no sign of a stranger: no growing pause, no notice
        self::$setup_error = self::failed($customers_id, false, 'totp_setup');
        return false;
      }
      self::$setup_error = '';
      return array('secret' => $stored, 'step' => $step);
    }


    public static function remove($customers_id) {
      return CustomersAuthAccount::update($customers_id, array(
        'totp_secret' => '',
        'totp_time' => 0,
        'totp_last_step' => 0,
      ));
    }


    // the IP pause is only read, the attempt of the account is taken before the check
    // the setup counts on its own with a pause that does not grow: a pause of the login must not stop a new app in
    // the recovery, and a mistyped code of the new app must not pause the login
    private static function reserve($customers_id, $setup = false) {
      self::$last_attempt = false;
      if (CustomersAuthLimit::ip_blocked()) {
        return false;
      }
      if ($setup) {
        return CustomersAuthLimit::reserve('totp_setup', 'account', $customers_id, self::ACCOUNT_MAX, self::SETUP_LIFETIME, self::ACCOUNT_PAUSE);
      }
      $pause = CustomersAuthLimit::grown_pause('totp', 'account', $customers_id, self::ACCOUNT_PAUSE, self::ACCOUNT_PAUSE_MAX);
      // without the pauses so far no attempt is taken
      if ($pause === false || !CustomersAuthLimit::reserve('totp', 'account', $customers_id, self::ACCOUNT_MAX, self::ACCOUNT_WINDOW, $pause)) {
        return false;
      }
      // the last attempt sets the pause already, a right code lifts it again
      self::$last_attempt = CustomersAuthLimit::blocked('totp', 'account', $customers_id);
      return true;
    }


    // a right code ends the count of the attempts and the row of pauses
    private static function succeeded($customers_id) {
      self::$last_attempt = false;
      CustomersAuthLimit::reset('totp', 'account', $customers_id);
      CustomersAuthLimit::reset('totp_pauses', 'account', $customers_id);
      CustomersAuthLimit::reset('totp_notice', 'account', $customers_id);
      CustomersAuthLimit::reset('totp_setup', 'account', $customers_id);
    }


    // the attempt of the account is counted already; the IP counts now, a failure that starts a pause is already 'blocked'
    private static function failed($customers_id, $count_pause = true, $action = 'totp') {
      $account_blocked = CustomersAuthLimit::blocked($action, 'account', $customers_id);
      if (self::$last_attempt === true && $count_pause === true) {
        CustomersAuthLimit::count_pause('totp', 'account', $customers_id, self::PAUSES_LIFETIME);
        // the owner hears of it once per row of pauses: whoever got this far has the first factor of the account.
        // A notice that could not be sent, e.g. on the repair page, goes out with the next pause.
        // The mark lives as long as the row, so a row that lasts longer sends no second notice.
        // A mark that cannot be read sends and sets nothing, the next pause asks again
        $noticed = CustomersAuthLimit::held('totp_notice', 'account', $customers_id);
        if ($noticed === true
            || ($noticed === false && CustomersAuthNotify::send($customers_id, 'totp_blocked') === true)
            )
        {
          CustomersAuthLimit::hold('totp_notice', 'account', $customers_id, self::PAUSES_LIFETIME);
        }
      }
      self::$last_attempt = false;
      $ip_blocked = CustomersAuthLimit::fail('login', 'ip', xtc_get_ip_address(), CustomersAuthLimit::IP_MAX, CustomersAuthLimit::IP_WINDOW, CustomersAuthLimit::IP_PAUSE);
      return (($account_blocked || $ip_blocked) ? 'blocked' : 'invalid');
    }

  }
