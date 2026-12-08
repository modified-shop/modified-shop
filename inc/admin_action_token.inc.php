<?php
/* -----------------------------------------------------------------------------------------
   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  function admin_action_token($value = null) {
    if (!isset($_SESSION['admin_action_token'])
        || !is_string($_SESSION['admin_action_token'])
        || strlen($_SESSION['admin_action_token']) != 32
        )
    {
      // BOF - Compatibility with PHP before 7.0
      if (function_exists('random_bytes')) {
        $bytes = random_bytes(16);
      } else {
        $bytes = false;
        if (function_exists('openssl_random_pseudo_bytes')) {
          $strong = false;
          $bytes = openssl_random_pseudo_bytes(16, $strong);
          if (!$strong) {
            $bytes = false;
          }
        }
        if ($bytes === false && is_readable('/dev/urandom')) {
          $stream = fopen('/dev/urandom', 'rb');
          if ($stream !== false) {
            $bytes = fread($stream, 16);
            fclose($stream);
          }
        }
        if (!is_string($bytes) || strlen($bytes) !== 16) {
          return false;
        }
      }
      // EOF - Compatibility with PHP before 7.0
      $_SESSION['admin_action_token'] = bin2hex($bytes);
    }

    if ($value === null) {
      return $_SESSION['admin_action_token'];
    }

    $token = $_SESSION['admin_action_token'];
    if (!is_string($value) || strlen($value) !== strlen($token)) {
      return false;
    }

    // BOF - Compatibility with PHP before 5.6
    if (function_exists('hash_equals')) {
      return hash_equals($token, $value);
    }
    $difference = 0;
    for ($i = 0, $length = strlen($token); $i < $length; $i++) {
      $difference |= ord($token[$i]) ^ ord($value[$i]);
    }
    return $difference === 0;
    // EOF - Compatibility with PHP before 5.6
  }
