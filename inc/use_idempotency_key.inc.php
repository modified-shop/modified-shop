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
