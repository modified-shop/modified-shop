<?php
/* -----------------------------------------------------------------------------------------
   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  function admin_form_posted() {
    if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
      return false;
    }
    if (!defined('CSRF_TOKEN_SYSTEM') || CSRF_TOKEN_SYSTEM != 'true') {
      return true;
    }
    if (!isset($_SESSION['CSRFName'], $_SESSION['CSRFToken'], $_POST[$_SESSION['CSRFName']])
        || !is_string($_SESSION['CSRFToken']) || !is_string($_POST[$_SESSION['CSRFName']])) {
      return false;
    }

    $token = $_SESSION['CSRFToken'];
    $value = $_POST[$_SESSION['CSRFName']];
    // BOF - Compatibility with PHP before 5.6
    return function_exists('hash_equals') ? hash_equals($token, $value) : ($token === $value);
    // EOF - Compatibility with PHP before 5.6
  }
