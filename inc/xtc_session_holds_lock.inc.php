<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // a session read without its lock is not saved at the end of the request
  function xtc_session_holds_lock() {
    global $modified_session_handler;

    if (session_status() !== PHP_SESSION_ACTIVE
        || (STORE_SESSIONS == 'mysql' && (!is_object($modified_session_handler) || $modified_session_handler->holds_lock() !== true))
        )
    {
      return false;
    }

    return true;
  }
