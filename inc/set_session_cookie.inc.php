<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware - community made shopping
   http://www.modified-shop.org

   Copyright (c) 2009 - 2012 modified eCommerce Shopsoftware
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  function xtc_session_cookie_samesite($secure, $samesite) {
    $agent = isset($_SERVER['HTTP_USER_AGENT']) ? strtolower($_SERVER['HTTP_USER_AGENT']) : '';
    if ($samesite == 'Lax' && strpos($agent, 'safari') !== false && strpos($agent, 'chrome') === false) {
      $samesite = '';
    }
    if (!$secure && strcasecmp($samesite, 'None') === 0) {
      $samesite = 'Lax';
    }
    return $samesite;
  }

  function set_session_cookie($lifetime, $path, $domain, $secure = false, $httponly = false, $samesite = 'Lax') {
    $samesite = xtc_session_cookie_samesite($secure, $samesite);
    if (version_compare(PHP_VERSION, '7.3', '>=')) {
      session_set_cookie_params(array(
        'lifetime' => $lifetime,
        'path' => $path,
        'domain' => $domain,
        'secure' => $secure,
        'httponly' => $httponly,
        'samesite' => $samesite,
      ));
    } else {
      // Older PHP has no SameSite option for session cookies.
      if ($samesite !== '') {
        $path .= '; SameSite='.$samesite;
      }
      session_set_cookie_params($lifetime, $path, $domain, $secure, $httponly);
    }
  }
