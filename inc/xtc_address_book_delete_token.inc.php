<?php
/* -----------------------------------------------------------------------------------------
   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  function xtc_address_book_delete_token($address_id, $submitted = null) {
    $key = 'address_book_delete_confirmation';
    if (func_num_args() > 1) {
      if (!isset($_SESSION[$key])) {
        return false;
      }
      $confirmation = $_SESSION[$key];
      if (!is_string($submitted)
          || !preg_match('/^[a-f0-9]{32}\z/', $submitted)
          || $confirmation['customer_id'] !== (int)$_SESSION['customer_id']
          || $confirmation['address_id'] !== $address_id
          || $confirmation['expires'] <= time()
          )
      {
        return false;
      }

      $token = $confirmation['token'];
      // BOF - Compatibility with PHP before 5.6.
      if (function_exists('hash_equals')) {
        $valid = hash_equals($token, $submitted);
      } else {
        $difference = 0;
        for ($i = 0; $i < 32; $i++) {
          $difference |= ord($token[$i]) ^ ord($submitted[$i]);
        }
        $valid = ($difference === 0);
      }
      // EOF - Compatibility with PHP before 5.6.
      if ($valid) {
        unset($_SESSION[$key]);
      }
      return $valid;
    }

    if (function_exists('random_bytes')) {
      try {
        $bytes = random_bytes(16);
      } catch (Exception $exception) {
        return false;
      }
    } else {
      // BOF - Compatibility with PHP before 7.0.
      $bytes = false;
      if (function_exists('openssl_random_pseudo_bytes')) {
        $strong = false;
        $bytes = openssl_random_pseudo_bytes(16, $strong);
        if ($strong !== true) {
          $bytes = false;
        }
      }
      if (!is_string($bytes) || strlen($bytes) !== 16) {
        $device = @fopen('/dev/urandom', 'rb');
        if ($device !== false) {
          $stat = fstat($device);
          if (is_array($stat) && ($stat['mode'] & 0170000) === 0020000) {
            $bytes = fread($device, 16);
          }
          fclose($device);
        }
      }
      // EOF - Compatibility with PHP before 7.0.
    }

    if (!is_string($bytes) || strlen($bytes) !== 16) {
      return false;
    }
    $token = bin2hex($bytes);
    $_SESSION[$key] = array(
      'token' => $token,
      'customer_id' => (int)$_SESSION['customer_id'],
      'address_id' => $address_id,
      'expires' => time() + (defined('SESSION_LIFE_CUSTOMERS') ? (int)SESSION_LIFE_CUSTOMERS : 1800),
    );
    return $token;
  }
