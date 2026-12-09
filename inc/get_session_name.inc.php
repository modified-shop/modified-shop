<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // a shop below the domain of another shop receives its cookie as well and needs a name of its own, see SHOP_SESSION_NAME in configure.php
  function get_session_name() {
    // PHP takes letters and digits with at least one letter
    if (defined('SHOP_SESSION_NAME')
        && is_string(SHOP_SESSION_NAME)
        && preg_match('/^[0-9a-zA-Z]*[a-zA-Z][0-9a-zA-Z]*$/', SHOP_SESSION_NAME)
        )
    {
      return SHOP_SESSION_NAME;
    }

    return 'MODsid';
  }
