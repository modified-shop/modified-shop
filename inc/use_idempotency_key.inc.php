<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  require_once (DIR_FS_INC.'xtc_session_holds_lock.inc.php');

  // a key from create_idempotency_key() counts once, a resent form finds it used
  function use_idempotency_key($key) {
    // a session read without its lock may still hold a key that a running request used up
    if (xtc_session_holds_lock() !== true) {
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
