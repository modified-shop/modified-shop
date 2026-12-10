<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // key handling and AES-256-GCM for the secrets of the module
  // stored format: v<key version>:base64(iv[12] . tag[16] . ciphertext)
  class CustomersAuthCrypto {

    const CIPHER = 'aes-256-gcm';
    const KEY_LENGTH = 32;
    const IV_LENGTH = 12;
    const TAG_LENGTH = 16;

    // test hook, set by set_test_source() only: array('constant' => ?string, 'file' => ?string)
    private static $test_source = null;


    // test hook for CLI tests: replaces the key constant (null = real constant)
    // and the key file path (null = real path); no argument or null resets
    public static function set_test_source($constant = false, $file = false) {
      if ($constant === false && $file === false) {
        self::$test_source = null;
        return;
      }
      self::$test_source = array(
        'constant' => $constant,
        'file' => $file,
      );
    }


    public static function key_status() {
      $keys = self::load_keys();
      $versions = array_keys($keys['keys']);

      return array(
        'source' => $keys['source'],
        'version' => ((!empty($versions)) ? max($versions) : 0),
        'versions' => $versions,
        'openssl' => self::openssl_available(),
        'error' => $keys['error'],
      );
    }


    public static function available() {
      if (!self::openssl_available()) {
        return false;
      }
      return (self::current_version(self::load_keys()) > 0);
    }


    // true when TOTP secrets are stored; a new key would make them unreadable
    public static function secrets_exist() {
      if (!function_exists('xtc_db_query')) {
        return false;
      }

      $secret_query = xtc_db_query("SELECT customers_id
                                      FROM ".TABLE_CUSTOMERS_AUTH."
                                     WHERE totp_secret != ''
                                     LIMIT 1");
      // a failed read (false) counts as stored secrets, so no new key replaces a lost one unseen
      $rows = xtc_db_num_rows($secret_query);
      return ($rows === false || $rows > 0);
    }


    // no key at all, but secrets that need one; an empty constant gives no key either
    public static function key_lost() {
      $keys = self::load_keys();
      return (($keys['source'] === 'none' || ($keys['source'] === 'constant' && self::constant_value() === '')) && self::secrets_exist());
    }


    // creates version 1 when neither the constant nor the file provides a key
    public static function create_key_file() {
      $keys = self::load_keys();
      if ($keys['source'] === 'constant') {
        return (self::current_version($keys) > 0);
      }
      if ($keys['source'] === 'file') {
        // an unreadable or broken file is never overwritten
        return (self::current_version($keys) > 0);
      }

      // the secrets are lost without the old key, so no new one is made
      if (self::secrets_exist()) {
        return false;
      }

      $key = self::random_key();
      if ($key === false) {
        return false;
      }

      $lock = self::lock_open();
      $written = self::write_key_file(array(1 => $key), true);
      self::lock_close($lock);

      if ($written !== true) {
        // a parallel request may have created it in between
        return (self::current_version(self::load_keys()) > 0);
      }
      return true;
    }


    // '' when a lost key may be replaced, else the reason: not_lost, constant or not_writable
    public static function replace_blocked() {
      if (!self::key_lost()) {
        return 'not_lost';
      }
      // a declared constant is the intended source, a new file would hide a wrong value
      if (self::constant_declared()) {
        return 'constant';
      }
      $dir = dirname(self::key_file());
      if (!is_dir($dir) || !is_writable($dir)) {
        return 'not_writable';
      }
      return '';
    }


    // lost key: discards every TOTP setup and the recovery codes it leaves without a strong method, then creates a new key file;
    // each step stands on its own, no transaction
    // returns array('status' => ok|failed|<reason of replace_blocked()>, 'discarded' => number of setups)
    public static function replace_lost_key() {
      $result = array('status' => self::replace_blocked(), 'discarded' => 0);
      // a repeat after a failed step finds no secrets any more, only the missing key
      if ($result['status'] === 'not_lost' && !self::constant_declared()) {
        $keys = self::load_keys();
        if ($keys['source'] === 'none') {
          $result['status'] = ((self::clear_void_codes() && self::create_key_file()) ? 'ok' : 'failed');
        }
        return $result;
      }
      if ($result['status'] !== '') {
        return $result;
      }

      // a row without secret and time is a consistent account without TOTP
      xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH."
                       SET totp_secret = '',
                           totp_time = NULL,
                           totp_last_step = 0
                     WHERE totp_secret != ''", 'db_link', $query_info);
      if ($query_info['success'] !== true) {
        $result['status'] = 'failed';
        return $result;
      }
      $result['discarded'] = $query_info['affected_rows'];

      $result['status'] = ((self::clear_void_codes() && self::create_key_file()) ? 'ok' : 'failed');
      return $result;
    }


    // codes only stand in for a strong method: without a key no account has an app, so one without a passkey has none
    private static function clear_void_codes() {
      xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_AUTH_RECOVERY_CODES."
                          WHERE NOT EXISTS (SELECT 1
                                              FROM ".TABLE_CUSTOMERS_AUTH_PASSKEYS." p
                                             WHERE p.customers_id = ".TABLE_CUSTOMERS_AUTH_RECOVERY_CODES.".customers_id)", 'db_link', $query_info);
      if ($query_info['success'] !== true) {
        return false;
      }
      xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH."
                       SET recovery_time = NULL,
                           recovery_confirmed = 0
                     WHERE (recovery_time IS NOT NULL OR recovery_confirmed != 0)
                       AND NOT EXISTS (SELECT 1
                                         FROM ".TABLE_CUSTOMERS_AUTH_PASSKEYS." p
                                        WHERE p.customers_id = ".TABLE_CUSTOMERS_AUTH.".customers_id)", 'db_link', $query_info);
      return ($query_info['success'] === true);
    }


    // appends a new key version to the file, returns its number
    public static function add_key_version() {
      $lock = self::lock_open();

      // read again under the lock, a parallel call must not lose its version
      $keys = self::load_keys();
      if ($keys['source'] !== 'file' || $keys['error'] != '' || empty($keys['keys'])) {
        self::lock_close($lock);
        return false;
      }

      $key = self::random_key();
      if ($key === false) {
        self::lock_close($lock);
        return false;
      }

      $version = max(array_keys($keys['keys'])) + 1;
      $keys['keys'][$version] = $key;
      $written = self::write_key_file($keys['keys'], false);
      self::lock_close($lock);

      return (($written === true) ? $version : false);
    }


    public static function encrypt($plain, $aad) {
      if (!is_string($plain) || !self::openssl_available()) {
        return false;
      }

      $keys = self::load_keys();
      $version = self::current_version($keys);
      if ($version < 1) {
        return false;
      }

      try {
        $iv = random_bytes(self::IV_LENGTH);
      } catch (Exception $e) {
        return false;
      }

      $tag = '';
      $cipher = openssl_encrypt($plain, self::CIPHER, $keys['keys'][$version], OPENSSL_RAW_DATA, $iv, $tag, (string)$aad, self::TAG_LENGTH);
      if ($cipher === false || strlen($tag) !== self::TAG_LENGTH) {
        return false;
      }

      return 'v'.$version.':'.base64_encode($iv.$tag.$cipher);
    }


    public static function decrypt($stored, $aad) {
      if (!self::openssl_available()) {
        return false;
      }

      $parsed = self::parse_stored($stored);
      if ($parsed === false) {
        return false;
      }

      $keys = self::load_keys();
      if (!isset($keys['keys'][$parsed['version']])) {
        return false;
      }

      $plain = openssl_decrypt($parsed['cipher'], self::CIPHER, $keys['keys'][$parsed['version']], OPENSSL_RAW_DATA, $parsed['iv'], $parsed['tag'], (string)$aad);
      return (($plain === false) ? false : $plain);
    }


    // new encryption with the current version, unchanged when already current
    public static function reencrypt($stored, $aad) {
      $parsed = self::parse_stored($stored);
      if ($parsed === false) {
        return false;
      }

      $keys = self::load_keys();
      $version = self::current_version($keys);
      if ($version < 1) {
        return false;
      }
      if ($parsed['version'] === $version) {
        return $stored;
      }

      $plain = self::decrypt($stored, $aad);
      if ($plain === false) {
        return false;
      }
      return self::encrypt($plain, $aad);
    }


    // purpose bound key for HMACs, derived from the current key;
    // the limit counters use the oldest version, so a key change does not reset them
    public static function subkey($purpose) {
      $keys = self::load_keys();
      $version = self::current_version($keys);
      if ($version < 1 || !is_string($purpose) || $purpose === '') {
        return false;
      }
      if ($purpose === 'limit') {
        $version = min(array_keys($keys['keys']));
      }

      return hash_hmac('sha256', $purpose, $keys['keys'][$version], true);
    }


    private static function openssl_available() {
      // a host can switch off single functions of a loaded extension; the check itself calls only what it found
      return (function_exists('openssl_encrypt')
              && function_exists('openssl_decrypt')
              && function_exists('random_bytes')
              && function_exists('openssl_get_cipher_methods')
              && in_array(self::CIPHER, openssl_get_cipher_methods(), true)
              );
    }


    private static function current_version($keys) {
      if ($keys['error'] != '' || empty($keys['keys'])) {
        return 0;
      }
      return max(array_keys($keys['keys']));
    }


    private static function random_key() {
      try {
        return random_bytes(self::KEY_LENGTH);
      } catch (Exception $e) {
        return false;
      }
    }


    private static function parse_stored($stored) {
      if (!is_string($stored) || !preg_match('/^v([1-9][0-9]{0,8}):([A-Za-z0-9+\/]+={0,2})$/D', $stored, $match)) {
        return false;
      }

      $raw = base64_decode($match[2], true);
      if ($raw === false || strlen($raw) < self::IV_LENGTH + self::TAG_LENGTH) {
        return false;
      }

      return array(
        'version' => (int)$match[1],
        'iv' => substr($raw, 0, self::IV_LENGTH),
        'tag' => substr($raw, self::IV_LENGTH, self::TAG_LENGTH),
        'cipher' => (string)substr($raw, self::IV_LENGTH + self::TAG_LENGTH),
      );
    }


    private static function key_file() {
      if (is_array(self::$test_source) && self::$test_source['file'] !== null) {
        return self::$test_source['file'];
      }
      return self::module_dir().'secret/secret.php';
    }


    private static function module_dir() {
      if (defined('DIR_FS_EXTERNAL')) {
        return DIR_FS_EXTERNAL.'customers_auth/';
      }
      return dirname(__DIR__).'/';
    }


    // true when CUSTOMERS_AUTH_SECRET is defined, also with an empty value
    private static function constant_declared() {
      if (is_array(self::$test_source) && self::$test_source['constant'] !== null) {
        return true;
      }
      return defined('CUSTOMERS_AUTH_SECRET');
    }


    private static function constant_value() {
      if (is_array(self::$test_source) && self::$test_source['constant'] !== null) {
        return trim((string)self::$test_source['constant']);
      }
      return ((defined('CUSTOMERS_AUTH_SECRET')) ? trim((string)CUSTOMERS_AUTH_SECRET) : '');
    }


    // returns array('source' => ..., 'keys' => array(version => binary key), 'error' => text)
    private static function load_keys() {
      $result = array('source' => 'none', 'keys' => array(), 'error' => '');

      // a declared constant is the source even when empty, a key file of an earlier setup must not take over unseen
      if (self::constant_declared()) {
        $result['source'] = 'constant';
        $constant = self::constant_value();
        if ($constant === '') {
          return self::key_error($result, 'CUSTOMERS_AUTH_SECRET: empty');
        }
        $entries = explode(',', $constant);
        foreach ($entries as $entry) {
          $entry = trim($entry);
          if (strpos($entry, ':') !== false) {
            list($version, $encoded) = explode(':', $entry, 2);
          } elseif (count($entries) === 1) {
            $version = '1';
            $encoded = $entry;
          } else {
            return self::key_error($result, 'CUSTOMERS_AUTH_SECRET: invalid format');
          }
          $key = self::decode_key($version, $encoded);
          if ($key === false || isset($result['keys'][(int)$version])) {
            return self::key_error($result, 'CUSTOMERS_AUTH_SECRET: invalid key or version');
          }
          $result['keys'][(int)$version] = $key;
        }
        ksort($result['keys']);
        return $result;
      }

      $file = self::key_file();
      if (!is_file($file)) {
        return $result;
      }

      $result['source'] = 'file';
      if (!is_readable($file)) {
        return self::key_error($result, 'key file is not readable');
      }

      // the file returns an array and prints nothing; output is discarded in any case
      ob_start();
      try {
        $data = include($file);
      } catch (Throwable $e) {
        $data = null;
      }
      ob_end_clean();

      if (!is_array($data) || empty($data)) {
        return self::key_error($result, 'key file is invalid');
      }
      foreach ($data as $version => $encoded) {
        $key = self::decode_key($version, $encoded);
        if ($key === false) {
          return self::key_error($result, 'key file contains an invalid key or version');
        }
        $result['keys'][(int)$version] = $key;
      }
      ksort($result['keys']);

      return $result;
    }


    private static function key_error($result, $message) {
      $result['keys'] = array();
      $result['error'] = $message;
      return $result;
    }


    private static function decode_key($version, $encoded) {
      if (!is_scalar($version) || !preg_match('/^[1-9][0-9]{0,8}$/D', (string)$version)) {
        return false;
      }
      if (!is_string($encoded)) {
        return false;
      }
      $key = base64_decode(trim($encoded), true);
      if ($key === false || strlen($key) !== self::KEY_LENGTH) {
        return false;
      }
      return $key;
    }


    // writes <file> atomically: temporary file in the same folder, then rename
    private static function write_key_file($keys, $create_only) {
      $file = self::key_file();
      $dir = dirname($file);
      if (!is_dir($dir) || !is_writable($dir)) {
        return false;
      }

      $lines = array();
      ksort($keys);
      foreach ($keys as $version => $key) {
        $lines[] = '  '.(int)$version.' => '.var_export(base64_encode($key), true).',';
      }
      $content = "<?php\n"
               . "// Generated by customers_auth. Never share, never commit, keep every version.\n"
               . "// Prints nothing when called in the web.\n"
               . "return array(\n".implode("\n", $lines)."\n);\n";

      try {
        $tmp = $dir.'/'.basename($file).'.'.bin2hex(random_bytes(8)).'.tmp';
      } catch (Exception $e) {
        return false;
      }

      $handle = @fopen($tmp, 'xb');
      if ($handle === false) {
        return false;
      }
      // 0600 only where PHP runs as the owner of the folder: there FTP and backups use the same user
      clearstatcache(true, $tmp);
      $owner = @fileowner($tmp);
      if ($owner !== false && $owner === @fileowner($dir) && !@chmod($tmp, 0600)) {
        fclose($handle);
        @unlink($tmp);
        return false;
      }
      $ok = (fwrite($handle, $content) === strlen($content));
      $ok = (fflush($handle) && $ok);
      $ok = (fclose($handle) && $ok);

      if ($ok !== true) {
        @unlink($tmp);
        return false;
      }

      if ($create_only === true) {
        // link() never replaces an existing file, so two parallel creators cannot overwrite each other
        if (is_file($file)) {
          @unlink($tmp);
          return false;
        }
        if (function_exists('link') && @link($tmp, $file)) {
          @unlink($tmp);
          $ok = true;
        } else {
          // rename() replaces a file: only where link() is not possible, never over the key of a faster creator
          clearstatcache(true, $file);
          $ok = (!is_file($file) && @rename($tmp, $file));
        }
      } else {
        $ok = @rename($tmp, $file);
      }

      if ($ok !== true) {
        @unlink($tmp);
        return false;
      }

      clearstatcache(true, $file);
      if (function_exists('opcache_invalidate')) {
        @opcache_invalidate($file, true);
      }
      return true;
    }


    // serializes key file changes; index.html in the same folder is never replaced
    private static function lock_open() {
      $lock_file = dirname(self::key_file()).'/index.html';
      if (!is_file($lock_file)) {
        return false;
      }
      $handle = @fopen($lock_file, 'rb');
      if ($handle === false) {
        return false;
      }
      if (!flock($handle, LOCK_EX)) {
        fclose($handle);
        return false;
      }
      return $handle;
    }


    private static function lock_close($handle) {
      if (is_resource($handle)) {
        flock($handle, LOCK_UN);
        fclose($handle);
      }
    }

  }
