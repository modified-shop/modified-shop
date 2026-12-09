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
    // xtc_session_name() takes letters only, MOD...sid keeps the name apart from every other request parameter of the shop
    if (defined('SHOP_SESSION_NAME')
        && is_string(SHOP_SESSION_NAME)
        && preg_match('/\AMOD[a-zA-Z]{1,26}sid\z/', SHOP_SESSION_NAME)
        )
    {
      return SHOP_SESSION_NAME;
    }

    return 'MODsid';
  }

  // MODsid is removed from addresses as well, an old link or the shop on the parent domain brings it along
  function get_session_names() {
    return array_values(array_unique(array(get_session_name(), 'MODsid')));
  }
