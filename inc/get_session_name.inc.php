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

  // MODsid is removed from addresses as well, an old link or the shop on the parent domain brings it along.
  // The running name too, an extension can rename the session in the hook of set_session_and_cookie_parameters.php
  function get_session_names() {
    $names = array(get_session_name(), 'MODsid');
    if (function_exists('xtc_session_name') && is_string(xtc_session_name()) && xtc_session_name() != '') {
      $names[] = xtc_session_name();
    }

    return array_values(array_unique($names));
  }

  // a link with &amp; brings amp;MODsid, the redirect of older versions passed it on as amp%3Bmodsid.
  // Names in the frame MOD...sid count without case; a name from the session hook only as set, oid would hit oID
  function is_session_name($key) {
    $key = preg_replace('/^(amp;)+/', '', (string)$key);
    foreach (get_session_names() as $name) {
      if ($key === $name
          || (preg_match('/\AMOD[a-zA-Z]{0,26}sid\z/', $name) && strcasecmp($key, $name) == 0)
          )
      {
        return true;
      }
    }

    return false;
  }

  // the session cookie entry of the cookie consent module keeps the name it was installed with.
  // Without the configured name in the list, a name in the frame MOD...sid stands for it; a list that holds it stays as entered
  function cookie_consent_session_cookies($cookies_list) {
    $cookies = explode(',', (string)$cookies_list);
    if (in_array(get_session_name(), array_map('trim', $cookies), true)) {
      return $cookies_list;
    }
    $list = array();
    foreach ($cookies as $cookie) {
      if (preg_match('/\AMOD[a-zA-Z]{0,26}sid\z/', trim($cookie))) {
        $cookie = get_session_name();
      }
      if (!in_array($cookie, $list, true)) {
        $list[] = $cookie;
      }
    }

    return implode(',', $list);
  }
