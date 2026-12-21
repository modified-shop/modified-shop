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

  // one key per rendered form of a payment action, it goes to the provider as idempotency key
  function create_idempotency_key() {
    // a key of a session that is not saved would be refused, so there is none
    if (xtc_session_holds_lock() !== true) {
      return '';
    }

    // UUID version 4, the format Klarna recommends
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    $key = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));

    if (!isset($_SESSION['idempotency_keys']) || !is_array($_SESSION['idempotency_keys'])) {
      $_SESSION['idempotency_keys'] = array();
    }
    $_SESSION['idempotency_keys'][$key] = time();

    // every view of a payment panel adds keys, only the newest stay usable
    while (count($_SESSION['idempotency_keys']) > 50) {
      array_shift($_SESSION['idempotency_keys']);
    }

    return $key;
  }
