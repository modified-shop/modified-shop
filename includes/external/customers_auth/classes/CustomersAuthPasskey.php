<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // passkeys (WebAuthn): options, registration, login and management; rp_id and origin only come from HTTPS_SERVER
  // every statement is atomic on its own, there are no transactions
  class CustomersAuthPasskey {

    const CHALLENGE_KEY = 'customers_auth_challenge';
    const CHALLENGE_LIFETIME = 120;
    const TIMEOUT = 120;
    const NAME_MAX = 64;

    // size limits of the decoded browser fields, the CBOR parser of the library is recursive
    const MAX_CLIENT_DATA = 4096;
    const MAX_ATTESTATION = 8192;
    const MAX_AUTH_DATA = 2048;
    const MAX_SIGNATURE = 1024;
    const MAX_CREDENTIAL_ID = 1023;
    // the WebAuthn spec asks for at least 16 random bytes
    const MIN_CREDENTIAL_ID = 16;
    const MAX_USER_HANDLE = 64;

    // repair: the second factor of the repair access login_admin.php, like login for an admin without a session of the account
    private static $modes = array('login', 'register', 'confirm', 'repair');
    private static $transports = array('usb', 'nfc', 'ble', 'internal', 'hybrid', 'smart-card');
    private static $error = '';
    private static $customer = false;


    // host of HTTPS_SERVER, lower case; '' when it is missing, not usable or an IP address
    public static function rp_id() {
      $server = self::server();
      return $server['host'];
    }


    // https://<host>[:<port>], the port only when HTTPS_SERVER has a non-default one
    public static function origin() {
      $server = self::server();
      if ($server['host'] === '') {
        return '';
      }
      return 'https://'.$server['host'].($server['port'] > 0 ? ':'.$server['port'] : '');
    }


    public static function available($admin) {
      return (self::usable() && CustomersAuthPolicy::method_enabled('passkey', ($admin === true)));
    }


    // display decision only, the browser aborts on another host; not a security check
    public static function show_ui($admin) {
      if (!self::available($admin) || !isset($_SERVER['HTTP_HOST']) || !is_string($_SERVER['HTTP_HOST'])) {
        return false;
      }
      $host = strtolower(trim($_SERVER['HTTP_HOST']));
      $host = preg_replace('/:[0-9]+$/D', '', $host);
      return ($host !== '' && $host === self::rp_id());
    }


    // $mode: login, register, confirm or repair; '' for an unknown mode or without key
    public static function endpoint_token($mode) {
      if (!in_array($mode, self::$modes, true) || session_id() === '') {
        return '';
      }
      $key = CustomersAuthCrypto::subkey('endpoint');
      if ($key === false) {
        return '';
      }
      return self::b64u_encode(hash_hmac('sha256', session_id().'|passkey|'.$mode, $key, true));
    }


    public static function check_request($mode) {
      if (!in_array($mode, self::$modes, true)
          || !isset($_SERVER['REQUEST_METHOD'])
          || $_SERVER['REQUEST_METHOD'] !== 'POST'
          ) {
        return false;
      }

      $token = self::endpoint_token($mode);
      if ($token === '' || !isset($_POST['ca_token']) || !is_string($_POST['ca_token']) || !hash_equals($token, $_POST['ca_token'])) {
        return false;
      }

      return self::check_origin();
    }


    // POST from the own origin and no session id in the URL; the endpoint that hands out the token of the repair mode uses this alone
    public static function check_origin() {
      if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
        return false;
      }

      $origin = self::origin();
      $sent = (isset($_SERVER['HTTP_ORIGIN']) && is_string($_SERVER['HTTP_ORIGIN'])) ? $_SERVER['HTTP_ORIGIN'] : '';
      // a form POST of a page with Referrer-Policy no-referrer sends Origin null, the fetch metadata of the browser still shows the own origin
      $same_origin = ($sent === 'null' && isset($_SERVER['HTTP_SEC_FETCH_SITE']) && $_SERVER['HTTP_SEC_FETCH_SITE'] === 'same-origin');
      if ($origin === '' || (!$same_origin && !hash_equals($origin, $sent))) {
        return false;
      }

      // a session id in the URL would end up in logs and referrers
      $names = array('MODsid');
      if (session_name() !== '') {
        $names[] = session_name();
      }
      foreach ($names as $name) {
        if (isset($_GET[$name])) {
          return false;
        }
      }
      return true;
    }


    // options for navigator.credentials.create/get as array (binary values as Base64url), false when not possible
    public static function options($mode, $customers_id = 0) {
      self::$error = '';
      $customers_id = (int)$customers_id;

      if (!in_array($mode, self::$modes, true)) {
        return self::fail('mode');
      }
      // a new request replaces the open challenge of the mode
      self::drop_challenge($mode);

      if (!self::usable()) {
        return self::fail('unavailable');
      }

      $customer = false;
      $passkeys = array();
      $challenge_handle = '';
      if ($customers_id > 0) {
        try {
          $customer = self::regular_customer($customers_id);
        } catch (Throwable $e) {
          return self::fail_exception($e);
        }
        if ($customer === false || !CustomersAuthPolicy::method_enabled('passkey', CustomersAuthPolicy::is_admin($customer))) {
          return self::fail('account');
        }
        try {
          $passkeys = self::account_passkeys($customers_id);
        } catch (Throwable $e) {
          return self::fail_exception($e);
        }
      } elseif ($mode == 'repair') {
        // only admins use the repair access
        if (!CustomersAuthPolicy::method_enabled('passkey', true)) {
          return self::fail('account');
        }
      } elseif ($mode !== 'login'
                || (!CustomersAuthPolicy::method_enabled('passkey', false) && !CustomersAuthPolicy::method_enabled('passkey', true))
                ) {
        return self::fail('account');
      }

      try {
        $web = self::web();

        if ($mode == 'register') {
          $account = CustomersAuthAccount::ensure($customers_id);
          // in a recovery the new passkeys get the handle of the recovery, so the same authenticator keeps the old one
          $recovery = (isset($_SESSION['customers_auth']['mode']) && $_SESSION['customers_auth']['mode'] == 'recovery');
          $handle = ($recovery ? CustomersAuthRecovery::user_handle($customers_id) : self::user_handle($account));
          if ($handle === false) {
            return self::fail('user_handle');
          }
          $challenge_handle = bin2hex($handle);

          $email = self::utf8($customer['customers_email_address']);
          $display = self::utf8(trim($customer['customers_firstname'].' '.$customer['customers_lastname']));
          $args = $web->getCreateArgs($handle, $email, ($display !== '' ? $display : $email), self::TIMEOUT, 'required', 'required', null, array());
          $public_key = $args->publicKey;
          $public_key->pubKeyCredParams = self::cred_params();
          // the library adds a made-up extension member
          unset($public_key->extensions);
          $options = self::to_array($public_key);
          if ($options === false) {
            return self::fail('options');
          }
          // in a recovery the old passkeys go away, the same authenticator may create a new one;
          // the passkeys this recovery holds already are excluded, a second one must not replace them
          $options['excludeCredentials'] = self::descriptors($recovery ? CustomersAuthRecovery::pending_passkeys($customers_id) : $passkeys);
        } else {
          // a passkey with another handle than the account signs in nowhere, the browser must not offer it
          if ($customers_id > 0) {
            $passkeys = self::with_handle($passkeys, CustomersAuthAccount::get($customers_id));
          }
          if ($customers_id > 0 && count($passkeys) < 1) {
            return self::fail('no_passkey');
          }
          // confirm always works on a known account
          if ($mode == 'confirm' && $customers_id < 1) {
            return self::fail('account');
          }
          $args = $web->getGetArgs(array(), self::TIMEOUT, true, true, true, true, true, 'required');
          $options = self::to_array($args->publicKey);
          if ($options === false) {
            return self::fail('options');
          }
          if (count($passkeys) > 0) {
            $options['allowCredentials'] = self::descriptors($passkeys);
          }
        }

        if (!is_array($options)) {
          return self::fail('options');
        }

        if (!isset($_SESSION[self::CHALLENGE_KEY]) || !is_array($_SESSION[self::CHALLENGE_KEY])) {
          $_SESSION[self::CHALLENGE_KEY] = array();
        }
        $_SESSION[self::CHALLENGE_KEY][$mode] = array(
          'challenge' => self::b64u_encode($web->getChallenge()->getBinaryString()),
          'customers_id' => $customers_id,
          'time' => time(),
          'user_handle' => $challenge_handle,
        );
        return $options;
      } catch (Throwable $e) {
        return self::fail_exception($e);
      }
    }


    // $credential: decoded JSON of the browser; returns the new passkey_id or false
    public static function register($customers_id, $credential, $name) {
      $row = self::verify_registration($customers_id, $credential, $name);
      return ($row === false ? false : self::store($customers_id, $row));
    }


    // checks the registration like register() but writes nothing; returns the row to store or false
    // the recovery keeps the row in the session until finish() stores it
    public static function verify_registration($customers_id, $credential, $name) {
      self::$error = '';
      $customers_id = (int)$customers_id;

      // the challenge is gone after this call, whatever the result is
      $challenge = self::take_challenge('register', $customers_id, $challenge_handle);

      try {
        if ($challenge === false) {
          return self::fail('challenge');
        }

        $customer = self::regular_customer($customers_id);
        if ($customer === false) {
          return self::fail('account');
        }
        $admin = CustomersAuthPolicy::is_admin($customer);
        if (!self::available($admin)) {
          return self::fail('unavailable');
        }

        $raw_id = self::credential_id($credential);
        $client_data = self::response_field($credential, 'clientDataJSON', self::MAX_CLIENT_DATA);
        $attestation = self::response_field($credential, 'attestationObject', self::MAX_ATTESTATION);
        if ($raw_id === false || strlen($raw_id) < self::MIN_CREDENTIAL_ID || $client_data === false || $attestation === false) {
          return self::fail('credential');
        }

        $account = CustomersAuthAccount::ensure($customers_id);
        if (self::user_handle($account) === false) {
          return self::fail('user_handle');
        }
        // the passkey keeps the handle the authenticator got with the options; it must still be the one of the account
        // or, in a recovery, the one of the recovery
        $recovery = (isset($_SESSION['customers_auth']['mode']) && $_SESSION['customers_auth']['mode'] == 'recovery');
        $handle = ($recovery ? CustomersAuthRecovery::user_handle($customers_id) : self::user_handle($account));
        if ($handle === false || $challenge_handle === '' || !hash_equals(bin2hex($handle), $challenge_handle)) {
          return self::fail('user_handle');
        }

        self::check_client_data($client_data);
        $web = self::web();
        $data = $web->processCreate($client_data, $attestation, $challenge, true, true, true, true);
        self::check_attestation($attestation);
        self::check_backup_flags($data->isBackupEligible === true, $data->isBackedUp === true);

        if ($data->rpId !== self::rp_id()
            || $data->attestationFormat !== 'none'
            || $data->userVerified !== true
            || !is_string($data->credentialId)
            || !hash_equals($data->credentialId, $raw_id)
            || !self::public_key_valid($data->credentialPublicKey)
            ) {
          return self::fail('data');
        }

        $hash = hash('sha256', $raw_id);
        $exists_query = xtc_db_query("SELECT passkey_id
                                        FROM ".TABLE_CUSTOMERS_AUTH_PASSKEYS."
                                       WHERE credential_hash = '".xtc_db_input($hash)."'");
        // a failed lookup must not let a known credential pass as new
        $exists = xtc_db_num_rows($exists_query);
        if ($exists === false) {
          return self::fail('store');
        }
        if ($exists > 0) {
          return self::fail('duplicate');
        }

        $name = self::clean_name($name);
        if ($name === '') {
          $name = 'Passkey '.date('Y-m-d');
        }
        $sign_count = $web->getSignatureCounter();

        return array(
          'credential_hash' => $hash,
          'user_handle' => $challenge_handle,
          'credential_id' => self::b64u_encode($raw_id),
          'public_key' => (string)$data->credentialPublicKey,
          'sign_count' => (is_int($sign_count) ? max(0, $sign_count) : 0),
          'rp_id' => self::rp_id(),
          'name' => $name,
          'transports' => self::clean_transports($credential),
          'backup_eligible' => ($data->isBackupEligible === true ? 1 : 0),
          'date_added' => time(),
        );
      } catch (Throwable $e) {
        return self::fail_exception($e);
      }
    }


    // stores a verified row; returns the passkey_id or false
    // a row with the same credential and key for this account is a repeat of the same call and gives its id
    public static function store($customers_id, $row) {
      self::$error = '';
      $customers_id = (int)$customers_id;
      try {
        if ($customers_id < 1 || !is_array($row)
            || !isset($row['credential_hash'], $row['user_handle'], $row['credential_id'], $row['public_key'], $row['sign_count'], $row['rp_id'], $row['name'], $row['transports'], $row['backup_eligible'], $row['date_added'])
            || preg_match('/^[0-9a-f]{64}$/D', (string)$row['credential_hash']) !== 1
            || preg_match('/^[0-9a-f]{64}$/D', (string)$row['user_handle']) !== 1
            ) {
          return self::fail('store');
        }

        // INSERT IGNORE: the unique key on credential_hash decides a race between two requests
        xtc_db_query("INSERT IGNORE INTO ".TABLE_CUSTOMERS_AUTH_PASSKEYS."
                        (customers_id, user_handle, credential_hash, credential_id, public_key, sign_count, rp_id, name, transports, backup_eligible, date_added, last_used)
                      VALUES
                        ('".$customers_id."',
                         '".xtc_db_input((string)$row['user_handle'])."',
                         '".xtc_db_input((string)$row['credential_hash'])."',
                         '".xtc_db_input((string)$row['credential_id'])."',
                         '".xtc_db_input((string)$row['public_key'])."',
                         ".max(0, (int)$row['sign_count']).",
                         '".xtc_db_input((string)$row['rp_id'])."',
                         '".xtc_db_input((string)$row['name'])."',
                         '".xtc_db_input((string)$row['transports'])."',
                         ".((int)$row['backup_eligible'] === 1 ? 1 : 0).",
                         ".CustomersAuthTime::sql((int)$row['date_added']).",
                         NULL)", 'db_link', $query_info);
        if ($query_info['success'] !== true) {
          return self::fail('store');
        }
        if ($query_info['affected_rows'] === 1) {
          $passkey_id = $query_info['insert_id'];
          return ($passkey_id > 0 ? $passkey_id : self::fail('store'));
        }

        $same_query = xtc_db_query("SELECT passkey_id, public_key
                                      FROM ".TABLE_CUSTOMERS_AUTH_PASSKEYS."
                                     WHERE credential_hash = '".xtc_db_input((string)$row['credential_hash'])."'
                                       AND customers_id = '".$customers_id."'");
        $same = xtc_db_fetch_array($same_query);
        // a row of this credential with another key stays as it is
        return ((is_array($same) && hash_equals((string)$same['public_key'], (string)$row['public_key'])) ? (int)$same['passkey_id'] : self::fail('store'));
      } catch (Throwable $e) {
        return self::fail_exception($e);
      }
    }


    // $mode: login, confirm or repair; returns the customers_id or false, a failure counts for the IP limit login
    public static function authenticate($mode, $credential, $customers_id = 0) {
      self::$error = '';
      self::$customer = false;
      $customers_id = (int)$customers_id;

      if (!in_array($mode, array('login', 'confirm', 'repair'), true)) {
        return self::fail('mode');
      }

      // the challenge is gone after this call, whatever the result is
      $challenge = self::take_challenge($mode, $customers_id);

      try {
        if (function_exists('xtc_get_ip_address') && CustomersAuthLimit::ip_blocked()) {
          return self::fail('blocked');
        }
        // what the shop cannot do now (SSL, domain, key) is no wrong answer and does not count for the IP: it comes
        // before every check that counts
        if (!self::usable()) {
          return self::fail('unavailable');
        }
        // nor does the switch of the method where the block is known already: off in both blocks, the admin block of
        // a repair, the block of a known account
        if ((!self::available(false) && !self::available(true)) || ($mode == 'repair' && !self::available(true))) {
          return self::fail('unavailable');
        }
        if ($customers_id > 0) {
          $known = self::regular_customer($customers_id);
          if ($known !== false && !self::available(CustomersAuthPolicy::is_admin($known))) {
            return self::fail('unavailable');
          }
        }
        if ($challenge === false || ($mode == 'confirm' && $customers_id < 1)) {
          return self::failed('challenge');
        }

        $raw_id = self::credential_id($credential);
        $client_data = self::response_field($credential, 'clientDataJSON', self::MAX_CLIENT_DATA);
        $auth_data = self::response_field($credential, 'authenticatorData', self::MAX_AUTH_DATA);
        $signature = self::response_field($credential, 'signature', self::MAX_SIGNATURE);
        if ($raw_id === false || $client_data === false || $auth_data === false || $signature === false) {
          return self::failed('credential');
        }

        // the user handle is optional only when the account is known from the session
        $user_handle = '';
        if (isset($credential['response']['userHandle']) && $credential['response']['userHandle'] !== '') {
          $user_handle = self::b64u_decode($credential['response']['userHandle'], self::MAX_USER_HANDLE);
          if ($user_handle === false || $user_handle === '') {
            return self::failed('user_handle');
          }
        }
        if ($user_handle === '' && $customers_id < 1) {
          return self::failed('user_handle');
        }

        // 1. passkey by hash of the credential id
        $passkey_query = xtc_db_query("SELECT passkey_id,
                                              customers_id,
                                              user_handle,
                                              public_key,
                                              sign_count,
                                              rp_id,
                                              backup_eligible
                                         FROM ".TABLE_CUSTOMERS_AUTH_PASSKEYS."
                                        WHERE credential_hash = '".xtc_db_input(hash('sha256', $raw_id))."'");
        // no row gives null, a failure false; a failed read is no unknown passkey and does not count for the IP
        $passkey = xtc_db_fetch_array($passkey_query);
        if ($passkey === false) {
          return self::fail('store');
        }
        if (!is_array($passkey)) {
          return self::failed('unknown');
        }

        // 2. rp_id of the passkey
        if (self::rp_id() === '' || !hash_equals(self::rp_id(), (string)$passkey['rp_id'])) {
          return self::failed('rp_id');
        }

        // 5. a known account must be the owner
        if ($customers_id > 0 && (int)$passkey['customers_id'] !== $customers_id) {
          return self::failed('owner');
        }

        // 3. account of the passkey
        $customer = self::regular_customer((int)$passkey['customers_id']);
        if ($customer === false) {
          return self::failed('account');
        }
        $admin = CustomersAuthPolicy::is_admin($customer);
        // the switch of the method for the block of the account does not count for the IP either
        if (!self::available($admin)) {
          return self::fail('unavailable');
        }
        if ($mode == 'repair' && !$admin) {
          return self::failed('unavailable');
        }

        // 4. user handle of the account; no login while the support holds the account (state 1)
        $account = CustomersAuthAccount::get((int)$passkey['customers_id']);
        if (!empty($account['state'])) {
          return self::failed('state');
        }
        // the passkey must carry the handle of the account also when the browser sends none: a passkey of an
        // unfinished recovery does not sign in yet, one the recovery replaced no longer
        $handle = ($account['exists'] === true ? self::user_handle($account) : false);
        if ($handle === false || !hash_equals(bin2hex($handle), (string)$passkey['user_handle'])
            || ($user_handle !== '' && !hash_equals($handle, $user_handle))
            )
        {
          return self::failed('user_handle');
        }

        // 6. signature, flags, origin, rp_id hash and counter
        self::check_client_data($client_data);
        $web = self::web();
        $web->processGet($client_data, $auth_data, $signature, (string)$passkey['public_key'], $challenge, (int)$passkey['sign_count'], true, true);
        self::check_backup_flags((ord($auth_data[32]) & 0x08) !== 0, (ord($auth_data[32]) & 0x10) !== 0);

        // the flag BE (byte 32, bit 3) is fixed when the passkey is made; a changed value is refused
        if (((ord($auth_data[32]) & 0x08) ? 1 : 0) !== (int)$passkey['backup_eligible']) {
          return self::failed('backup_eligible');
        }

        // 7. counter and last use; the conditional update lets only one request take a counter value
        $sign_count = $web->getSignatureCounter();
        $sign_count = (is_int($sign_count) ? max(0, $sign_count) : 0);
        if ($sign_count > 0) {
          xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_PASSKEYS."
                           SET sign_count = ".$sign_count.",
                               last_used = ".CustomersAuthTime::sql(time())."
                         WHERE passkey_id = '".(int)$passkey['passkey_id']."'
                           AND sign_count < ".$sign_count, 'db_link', $query_info);
          // a failed write is no wrong answer and does not count for the IP
          if ($query_info['success'] !== true) {
            return self::fail('store');
          }
          if ($query_info['affected_rows'] !== 1) {
            return self::failed('counter');
          }
        } else {
          xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_PASSKEYS."
                           SET last_used = ".CustomersAuthTime::sql(time())."
                         WHERE passkey_id = '".(int)$passkey['passkey_id']."'", 'db_link', $query_info);
          if ($query_info['success'] !== true) {
            return self::fail('store');
          }
          // an unchanged last_used gives no affected row, so a removal in the meantime is looked up
          $exists_query = xtc_db_query("SELECT passkey_id
                                          FROM ".TABLE_CUSTOMERS_AUTH_PASSKEYS."
                                         WHERE passkey_id = '".(int)$passkey['passkey_id']."'");
          $exists = xtc_db_fetch_array($exists_query);
          if ($exists === false) {
            return self::fail('store');
          }
          if (!is_array($exists)) {
            return self::failed('removed');
          }
        }

        // the caller signs in with the account as it was before the check; a removal after it has a new password version
        self::$customer = $customer;
        return (int)$passkey['customers_id'];
      } catch (Throwable $e) {
        self::fail_exception($e);
        // only a wrong answer counts: the library throws WebAuthnException for it. A stored key it cannot read
        // (the only 'public key invalid'), a failed read of the classes and a PHP error are no wrong answer.
        // sodium throws for an Ed25519 signature of the wrong length; the library has fixed the key length before
        if (($e instanceof \lbuchs\WebAuthn\WebAuthnException
             && !($e->getCode() === \lbuchs\WebAuthn\WebAuthnException::INVALID_PUBLIC_KEY && $e->getMessage() === 'public key invalid'))
            || $e instanceof SodiumException
            )
        {
          self::count_failure();
        }
        return false;
      }
    }


    // passkeys of the account for the current rp_id
    public static function listing($customers_id) {
      $list = array();
      if (self::rp_id() === '') {
        return $list;
      }
      $list_query = xtc_db_query("SELECT passkey_id,
                                         name,
                                         date_added,
                                         last_used,
                                         backup_eligible
                                    FROM ".TABLE_CUSTOMERS_AUTH_PASSKEYS."
                                   WHERE customers_id = '".(int)$customers_id."'
                                     AND rp_id = '".xtc_db_input(self::rp_id())."'
                                ORDER BY date_added, passkey_id");
      while ($row = xtc_db_fetch_array($list_query)) {
        $list[] = array(
          'passkey_id' => (int)$row['passkey_id'],
          'name' => (string)$row['name'],
          'date_added' => CustomersAuthTime::unix($row['date_added']),
          'last_used' => CustomersAuthTime::unix($row['last_used']),
          'backup_eligible' => (int)$row['backup_eligible'],
        );
      }
      // the list decides whether a passkey may go, a failed read is no empty list: the end gives null, a failure false
      if ($row === false) {
        throw new RuntimeException('customers_auth: the passkeys of the account '.(int)$customers_id.' could not be read');
      }
      return $list;
    }


    // the options as an array; false when json_encode() refuses them, a later key would hide that
    private static function to_array($public_key) {
      $json = json_encode($public_key);
      if ($json === false) {
        return false;
      }
      $options = json_decode($json, true);
      return (is_array($options) ? $options : false);
    }


    // the options leave as JSON, which takes UTF-8 only; a name from a database in Latin-1 is converted
    private static function utf8($text) {
      $text = (string)$text;
      if ($text === '' || mb_check_encoding($text, 'UTF-8')) {
        return $text;
      }
      return (function_exists('encode_utf8') ? encode_utf8($text, '', true) : mb_convert_encoding($text, 'UTF-8', 'ISO-8859-15'));
    }


    // passkeys of the account for other domains: they set the level of the account but do not work at this address
    public static function listing_other($customers_id) {
      $list = array();
      $list_query = xtc_db_query("SELECT passkey_id,
                                         name,
                                         date_added,
                                         last_used,
                                         backup_eligible,
                                         rp_id
                                    FROM ".TABLE_CUSTOMERS_AUTH_PASSKEYS."
                                   WHERE customers_id = '".(int)$customers_id."'
                                     AND rp_id != '".xtc_db_input(self::rp_id())."'
                                ORDER BY rp_id, date_added, passkey_id");
      while ($row = xtc_db_fetch_array($list_query)) {
        $list[] = array(
          'passkey_id' => (int)$row['passkey_id'],
          'name' => (string)$row['name'],
          'date_added' => CustomersAuthTime::unix($row['date_added']),
          'last_used' => CustomersAuthTime::unix($row['last_used']),
          'backup_eligible' => (int)$row['backup_eligible'],
          'rp_id' => (string)$row['rp_id'],
        );
      }
      // the end gives null, a failed read false; a short list would hide passkeys of other domains
      if ($row === false) {
        throw new RuntimeException('customers_auth: the passkeys of the account '.(int)$customers_id.' could not be read');
      }
      return $list;
    }


    // passkeys of the account for the current rp_id, the ones this address can use
    public static function count($customers_id) {
      if (self::rp_id() === '') {
        return 0;
      }
      $count_query = xtc_db_query("SELECT COUNT(*) AS total
                                     FROM ".TABLE_CUSTOMERS_AUTH_PASSKEYS."
                                    WHERE customers_id = '".(int)$customers_id."'
                                      AND rp_id = '".xtc_db_input(self::rp_id())."'");
      // COUNT(*) always gives a row
      $count = xtc_db_fetch_array($count_query);
      if (!is_array($count)) {
        throw new RuntimeException('customers_auth: the passkeys of the account '.(int)$customers_id.' could not be counted');
      }
      return (int)$count['total'];
    }


    // the passkeys of the account for the current rp_id with the handle of the account whose key the shop can check
    // now (Ed25519 needs sodium); the others keep the level strong like passkeys of other domains, but sign in nowhere
    // $other: the same for the passkeys of the other domains, which sign in there
    public static function usable_ids($customers_id, $other = false) {
      $ids = array();
      if (self::rp_id() === '' || !self::openssl_ready()) {
        return $ids;
      }
      $account = CustomersAuthAccount::get($customers_id);
      $handle = ($account['exists'] === true ? self::user_handle($account) : false);
      if ($handle === false) {
        return $ids;
      }
      $key_query = xtc_db_query("SELECT passkey_id,
                                        public_key
                                   FROM ".TABLE_CUSTOMERS_AUTH_PASSKEYS."
                                  WHERE customers_id = '".(int)$customers_id."'
                                    AND rp_id ".(($other === true) ? '!=' : '=')." '".xtc_db_input(self::rp_id())."'
                                    AND user_handle = '".xtc_db_input(bin2hex($handle))."'");
      while ($row = xtc_db_fetch_array($key_query)) {
        if (self::public_key_valid($row['public_key'])) {
          $ids[] = (int)$row['passkey_id'];
        }
      }
      // the end gives null, a failed read false: a short list would let the last usable passkey go
      if ($row === false) {
        throw new RuntimeException('customers_auth: the passkeys of the account '.(int)$customers_id.' could not be read');
      }
      return $ids;
    }


    public static function count_usable($customers_id) {
      return count(self::usable_ids($customers_id));
    }


    // passkeys of the account for every rp_id: on a shop with several domains a passkey of one domain
    // still sets the level of the account on the others, only listing() and the login stay with the rp_id
    public static function count_all($customers_id) {
      $count_query = xtc_db_query("SELECT COUNT(*) AS total
                                     FROM ".TABLE_CUSTOMERS_AUTH_PASSKEYS."
                                    WHERE customers_id = '".(int)$customers_id."'");
      // a failed count must not look like an account without passkeys; COUNT(*) always gives a row
      $count = xtc_db_fetch_array($count_query);
      if (!is_array($count)) {
        throw new RuntimeException('customers_auth: the passkeys of the account '.(int)$customers_id.' could not be counted');
      }
      return (int)$count['total'];
    }


    // the domains (rp_id) the passkeys of the account belong to
    public static function hosts($customers_id) {
      $hosts = array();
      $hosts_query = xtc_db_query("SELECT DISTINCT rp_id
                                     FROM ".TABLE_CUSTOMERS_AUTH_PASSKEYS."
                                    WHERE customers_id = '".(int)$customers_id."'
                                 ORDER BY rp_id");
      while ($row = xtc_db_fetch_array($hosts_query)) {
        if ((string)$row['rp_id'] !== '') {
          $hosts[] = (string)$row['rp_id'];
        }
      }
      if ($row === false) {
        throw new RuntimeException('customers_auth: the passkey domains of the account '.(int)$customers_id.' could not be read');
      }
      return $hosts;
    }


    // only for a passkey of the own account; the name is cut to 64 bytes
    public static function rename($customers_id, $passkey_id, $name) {
      $name = self::clean_name($name);
      if ($name === '' || !self::owned($customers_id, $passkey_id)) {
        return false;
      }
      xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_PASSKEYS."
                       SET name = '".xtc_db_input($name)."'
                     WHERE passkey_id = '".(int)$passkey_id."'
                       AND customers_id = '".(int)$customers_id."'", 'db_link', $query_info);
      return ($query_info['success'] === true);
    }


    // only for a passkey of the own account; the caller checks CustomersAuthPolicy::can_remove_passkey()
    public static function remove($customers_id, $passkey_id) {
      if (!self::owned($customers_id, $passkey_id)) {
        return false;
      }
      xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_AUTH_PASSKEYS."
                          WHERE passkey_id = '".(int)$passkey_id."'
                            AND customers_id = '".(int)$customers_id."'", 'db_link', $query_info);
      return ($query_info['affected_rows'] === 1);
    }


    // short reason of the last failure for tests and debugging, never for output to a user
    public static function last_error() {
      return self::$error;
    }


    // the account row of the last successful authenticate(), read before the signature check, or false
    public static function last_customer() {
      return self::$customer;
    }


    // true for a passkey of the account (any rp_id)
    public static function owned($customers_id, $passkey_id) {
      if ((int)$passkey_id < 1 || (int)$customers_id < 1) {
        return false;
      }
      $owned_query = xtc_db_query("SELECT passkey_id
                                     FROM ".TABLE_CUSTOMERS_AUTH_PASSKEYS."
                                    WHERE passkey_id = '".(int)$passkey_id."'
                                      AND customers_id = '".(int)$customers_id."'");
      return (xtc_db_num_rows($owned_query) > 0);
    }


    // prerequisites without the per-block setting
    // available() without the passkey switch of a block; the settings page checks new switches against it
    public static function usable() {
      $server = self::server();
      return ($server['host'] !== ''
              && $server['https'] === true
              && defined('ENABLE_SSL')
              && (ENABLE_SSL === true || ENABLE_SSL === 'true')
              && self::openssl_ready()
              && CustomersAuthSession::active()
              && CustomersAuthCrypto::available()
              );
    }


    // what the library and the check of a key call: its constructor stops without openssl_open or SHA-256, a signature
    // needs the key functions and openssl_verify; a host can switch off single functions of a loaded extension
    private static function openssl_ready() {
      foreach (array('openssl_open', 'openssl_get_md_methods', 'openssl_get_curve_names', 'openssl_pkey_get_public', 'openssl_pkey_get_details', 'openssl_verify') as $function) {
        if (!function_exists($function)) {
          return false;
        }
      }
      return in_array('SHA256', array_map('strtoupper', openssl_get_md_methods()), true);
    }


    private static function server() {
      $server = array('host' => '', 'port' => 0, 'https' => false);
      if (!defined('HTTPS_SERVER') || !is_string(HTTPS_SERVER)) {
        return $server;
      }
      $parts = parse_url(trim(HTTPS_SERVER));
      if (!is_array($parts) || !isset($parts['host']) || !is_string($parts['host'])) {
        return $server;
      }
      // a path (SSL proxy) means a host the shop shares with others, the passkeys would belong to all of them
      if (isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
          || (isset($parts['path']) && $parts['path'] !== '' && $parts['path'] !== '/')
          )
      {
        return $server;
      }

      $host = $parts['host'];
      // the browser sends a domain with umlauts in its ASCII form (punycode), nontransitional like the URL standard
      // (ß stays ß, older ICU versions make ss of it by default); without intl it cannot be compared
      if (preg_match('/[^\x00-\x7F]/', $host) === 1) {
        $host = (function_exists('idn_to_ascii') ? idn_to_ascii($host, IDNA_NONTRANSITIONAL_TO_ASCII, INTL_IDNA_VARIANT_UTS46) : false);
        if (!is_string($host)) {
          return $server;
        }
      }
      $host = strtolower($host);
      // an rpId must be a domain, not an IP address; the browser keeps a dot at the end in host and origin, the shop
      // compares the domain as configured, so it has none, also not from a full stop of another script (。)
      if ($host === '' || $host[0] === '[' || $host[0] === '.' || substr($host, -1) === '.' || filter_var($host, FILTER_VALIDATE_IP) !== false) {
        return $server;
      }

      $server['host'] = $host;
      $server['https'] = (isset($parts['scheme']) && strtolower((string)$parts['scheme']) === 'https');
      // the browser leaves the default port out of the origin
      if (isset($parts['port']) && (int)$parts['port'] > 0 && (int)$parts['port'] !== 443) {
        $server['port'] = (int)$parts['port'];
      }
      return $server;
    }


    // customer array for a regular account, else false
    private static function regular_customer($customers_id) {
      if ((int)$customers_id < 1) {
        return false;
      }
      $customer = CustomersAuthPolicy::customer($customers_id);
      if (!is_array($customer) || (string)$customer['account_type'] !== '0') {
        return false;
      }
      return $customer;
    }


    // WebAuthn server of the library: only attestation none; check_client_data() holds the origin to the shop
    private static function web() {
      $name = (defined('STORE_NAME') && is_string(STORE_NAME) ? trim(html_entity_decode(self::utf8(STORE_NAME), ENT_QUOTES, 'UTF-8')) : '');
      return new \lbuchs\WebAuthn\WebAuthn(($name !== '' ? $name : self::rp_id()), self::rp_id(), array('none'), true);
    }


    // the checks below add to the library, which stays unchanged; a failure throws its exception like a wrong answer
    // the origin must be the one of the shop, the library only compares the end of the host; no cross-origin frame.
    // It runs before the library, which throws a TypeError for an Android origin without key hashes
    private static function check_client_data($client_data) {
      $client = json_decode($client_data);
      if (!is_object($client) || !property_exists($client, 'origin') || $client->origin !== self::origin()) {
        throw new \lbuchs\WebAuthn\WebAuthnException('invalid origin', \lbuchs\WebAuthn\WebAuthnException::INVALID_ORIGIN);
      }
      if (property_exists($client, 'crossOrigin') && $client->crossOrigin !== false) {
        throw new \lbuchs\WebAuthn\WebAuthnException('invalid crossOrigin', \lbuchs\WebAuthn\WebAuthnException::INVALID_ORIGIN);
      }
    }


    // the format none carries no statement: attStmt must be an empty map
    private static function check_attestation($attestation) {
      $object = \lbuchs\WebAuthn\CBOR\CborDecoder::decode($attestation);
      if (!is_array($object) || !isset($object['fmt'], $object['attStmt']) || $object['fmt'] !== 'none'
          || !is_array($object['attStmt']) || count($object['attStmt']) !== 0
          )
      {
        throw new \lbuchs\WebAuthn\WebAuthnException('invalid attestation statement', \lbuchs\WebAuthn\WebAuthnException::INVALID_DATA);
      }
    }


    // BS (backed up) only together with BE (backup eligible)
    private static function check_backup_flags($eligible, $backed_up) {
      if ($backed_up && !$eligible) {
        throw new \lbuchs\WebAuthn\WebAuthnException('invalid backup flags: BS set without BE', \lbuchs\WebAuthn\WebAuthnException::INVALID_DATA);
      }
    }


    // EdDSA only with sodium, the library verifies Ed25519 with it
    private static function cred_params() {
      $params = array(
        array('type' => 'public-key', 'alg' => -7),
        array('type' => 'public-key', 'alg' => -257),
      );
      if (function_exists('sodium_crypto_sign_verify_detached')) {
        $params[] = array('type' => 'public-key', 'alg' => -8);
      }
      return $params;
    }


    // 32 byte user handle of the account, false when the stored value is not 64 hex characters
    private static function user_handle($account) {
      if (!is_array($account) || !isset($account['user_handle']) || preg_match('/^[0-9a-f]{64}$/D', (string)$account['user_handle']) !== 1) {
        return false;
      }
      return hex2bin($account['user_handle']);
    }


    private static function account_passkeys($customers_id) {
      $rows = array();
      if (self::rp_id() === '') {
        return $rows;
      }
      $passkey_query = xtc_db_query("SELECT credential_id,
                                            transports,
                                            user_handle
                                       FROM ".TABLE_CUSTOMERS_AUTH_PASSKEYS."
                                      WHERE customers_id = '".(int)$customers_id."'
                                        AND rp_id = '".xtc_db_input(self::rp_id())."'
                                   ORDER BY passkey_id");
      while ($row = xtc_db_fetch_array($passkey_query)) {
        $rows[] = $row;
      }
      // an incomplete list would leave out passkeys the authenticator must exclude
      if ($row === false) {
        throw new RuntimeException('customers_auth: the passkeys of the account '.(int)$customers_id.' could not be read');
      }
      return $rows;
    }


    // allowCredentials/excludeCredentials entries
    // the rows of account_passkeys() with the handle of the account
    private static function with_handle($rows, $account) {
      $handle = ((is_array($account) && $account['exists'] === true) ? self::user_handle($account) : false);
      $kept = array();
      foreach ($rows as $row) {
        if ($handle !== false && hash_equals(bin2hex($handle), (string)$row['user_handle'])) {
          $kept[] = $row;
        }
      }
      return $kept;
    }


    private static function descriptors($rows) {
      $list = array();
      foreach ($rows as $row) {
        $entry = array('type' => 'public-key', 'id' => (string)$row['credential_id']);
        $transports = array();
        foreach (explode(',', (string)$row['transports']) as $transport) {
          if (in_array($transport, self::$transports, true)) {
            $transports[] = $transport;
          }
        }
        if (count($transports) > 0) {
          $entry['transports'] = $transports;
        }
        $list[] = $entry;
      }
      return $list;
    }


    // allowed transports of the browser response, unique, comma separated
    private static function clean_transports($credential) {
      $result = array();
      if (isset($credential['response']['transports']) && is_array($credential['response']['transports'])) {
        foreach ($credential['response']['transports'] as $transport) {
          if (is_string($transport) && in_array($transport, self::$transports, true) && !in_array($transport, $result, true)) {
            $result[] = $transport;
          }
        }
      }
      return implode(',', $result);
    }


    // name without control characters, at most 64 characters; '' when empty or not UTF-8
    private static function clean_name($name) {
      if (!is_string($name) || preg_match('//u', $name) !== 1) {
        return '';
      }
      $name = preg_replace('/[\x00-\x1F\x7F]+/', ' ', $name);
      // characters beyond the BMP (emoji) fit only a utf8mb4 connection, utf8 would store them as ? or refuse the row
      if (!defined('DB_SERVER_CHARSET') || strtolower((string)DB_SERVER_CHARSET) !== 'utf8mb4') {
        $name = preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $name);
      }
      $name = trim(preg_replace('/\s+/u', ' ', $name));
      // bytes, not characters: a connection in Latin-1 counts every byte as a character of the column
      if (function_exists('mb_strcut')) {
        return trim(mb_strcut($name, 0, self::NAME_MAX, 'UTF-8'));
      }
      preg_match('/^.{0,'.self::NAME_MAX.'}/us', $name, $match);
      $name = $match[0];
      while (strlen($name) > self::NAME_MAX) {
        $name = preg_replace('/.$/us', '', $name);
      }
      return trim($name);
    }


    // the key must be usable: P-256, RSA from 2048 bit or Ed25519 with sodium
    private static function public_key_valid($pem) {
      if (!is_string($pem)) {
        return false;
      }

      if (function_exists('sodium_crypto_sign_verify_detached')
          && preg_match('/BEGIN PUBLIC KEY-+\s+([^-]+)\s*-+END PUBLIC KEY/i', $pem, $match) === 1
          ) {
        $der = base64_decode($match[1], false);
        if (is_string($der) && strlen($der) === 44 && strpos($der, "\x30\x2a\x30\x05\x06\x03\x2b\x65\x70\x03\x21\x00") === 0) {
          return true;
        }
      }

      $key = openssl_pkey_get_public($pem);
      if ($key === false) {
        return false;
      }
      $details = openssl_pkey_get_details($key);
      if (!is_array($details)) {
        return false;
      }
      if ($details['type'] === OPENSSL_KEYTYPE_EC) {
        return (isset($details['ec']['curve_name']) && $details['ec']['curve_name'] === 'prime256v1');
      }
      // the library reads RSA keys with a modulus of 256 bytes only
      if ($details['type'] === OPENSSL_KEYTYPE_RSA) {
        return ((int)$details['bits'] === 2048);
      }
      return false;
    }


    // raw credential id of rawId, must be equal to id; false on any problem
    private static function credential_id($credential) {
      if (!is_array($credential)
          || !isset($credential['type'], $credential['id'], $credential['rawId'], $credential['response'])
          || $credential['type'] !== 'public-key'
          || !is_array($credential['response'])
          ) {
        return false;
      }
      $raw_id = self::b64u_decode($credential['rawId'], self::MAX_CREDENTIAL_ID);
      $id = self::b64u_decode($credential['id'], self::MAX_CREDENTIAL_ID);
      if ($raw_id === false || $id === false || $raw_id === '' || !hash_equals($raw_id, $id)) {
        return false;
      }
      return $raw_id;
    }


    private static function response_field($credential, $field, $max) {
      if (!isset($credential['response'][$field])) {
        return false;
      }
      $value = self::b64u_decode($credential['response'][$field], $max);
      return (($value === false || $value === '') ? false : $value);
    }


    private static function b64u_encode($binary) {
      return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }


    // strict Base64url, false for other characters, bad length or more than $max decoded bytes
    private static function b64u_decode($value, $max) {
      if (!is_string($value) || $value === '') {
        return false;
      }
      $value = rtrim($value, '=');
      if (strlen($value) > (int)ceil($max * 4 / 3) + 4
          || strlen($value) % 4 === 1
          || preg_match('/^[A-Za-z0-9_-]+$/D', $value) !== 1
          ) {
        return false;
      }
      $binary = base64_decode(strtr($value, '-_', '+/').str_repeat('=', (4 - strlen($value) % 4) % 4), true);
      return ((is_string($binary) && strlen($binary) <= $max) ? $binary : false);
    }


    private static function drop_challenge($mode) {
      if (isset($_SESSION[self::CHALLENGE_KEY]) && is_array($_SESSION[self::CHALLENGE_KEY])) {
        unset($_SESSION[self::CHALLENGE_KEY][$mode]);
        if (count($_SESSION[self::CHALLENGE_KEY]) < 1) {
          unset($_SESSION[self::CHALLENGE_KEY]);
        }
      } else {
        unset($_SESSION[self::CHALLENGE_KEY]);
      }
    }


    // removes the challenge in every case; binary challenge or false when it is missing, old or of another account;
    // $user_handle gets the handle a registration gave the authenticator (hex) or ''
    private static function take_challenge($mode, $customers_id, &$user_handle = null) {
      $user_handle = '';
      $entry = (isset($_SESSION[self::CHALLENGE_KEY][$mode]) ? $_SESSION[self::CHALLENGE_KEY][$mode] : false);
      self::drop_challenge($mode);

      if (!is_array($entry)
          || !isset($entry['challenge'], $entry['customers_id'], $entry['time'])
          || !is_string($entry['challenge'])
          || (int)$entry['customers_id'] !== (int)$customers_id
          ) {
        return false;
      }
      $age = time() - (int)$entry['time'];
      if ($age < 0 || $age > self::CHALLENGE_LIFETIME) {
        return false;
      }
      if (isset($entry['user_handle']) && is_string($entry['user_handle']) && preg_match('/^[0-9a-f]{64}$/D', $entry['user_handle']) === 1) {
        $user_handle = $entry['user_handle'];
      }
      return self::b64u_decode($entry['challenge'], 64);
    }


    private static function fail($reason) {
      self::$error = (string)$reason;
      return false;
    }


    // a failed login or confirmation counts for the IP limit
    private static function failed($reason) {
      self::count_failure();
      return self::fail($reason);
    }


    private static function count_failure() {
      if (function_exists('xtc_get_ip_address')) {
        CustomersAuthLimit::fail('login', 'ip', xtc_get_ip_address(), CustomersAuthLimit::IP_MAX, CustomersAuthLimit::IP_WINDOW, CustomersAuthLimit::IP_PAUSE);
      }
    }


    // the messages of the library are fixed texts, other exceptions only give their class
    private static function fail_exception($e) {
      $reason = ($e instanceof \lbuchs\WebAuthn\WebAuthnException ? $e->getMessage() : get_class($e));
      self::$error = substr(preg_replace('/[^A-Za-z0-9 :_.\\\\-]/', '', (string)$reason), 0, 80);
      return false;
    }

  }
