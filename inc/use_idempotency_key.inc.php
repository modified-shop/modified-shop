<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // a key from create_idempotency_key() counts once, a resent form finds it used
  function use_idempotency_key($key) {
    global $modified_session_handler;

    // a session read without its lock may still hold a key that a running request used up
    if (isset($modified_session_handler) && is_object($modified_session_handler) && $modified_session_handler->holds_lock() === false) {
      return false;
    }

    if (!is_string($key)
        || $key == ''
        || !isset($_SESSION['idempotency_keys'])
        || !is_array($_SESSION['idempotency_keys'])
        || !isset($_SESSION['idempotency_keys'][$key])
        )
    {
      return false;
    }
    unset($_SESSION['idempotency_keys'][$key]);

    return true;
  }
