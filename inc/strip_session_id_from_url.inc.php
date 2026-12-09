<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // removes every parameter PHP reads as the session id, also encoded ones like %4DODsid or +MODsid, and those named in $params
  function strip_session_id_from_url($url, $params = array()) {
    // an address of older versions can start its query with & instead of ?, as redirect_invalid_session() reads it
    if (($pos = strpos($url, '?')) === false && ($pos = strpos($url, '&')) === false) {
      return $url;
    }

    // the shop links with &, PHP also splits at every character of arg_separator.input, e.g. ;
    $separators = '&'.str_replace('&', '', (string)ini_get('arg_separator.input'));
    $parts = preg_split('/(['.preg_quote($separators, '/').'])/', substr($url, $pos + 1), -1, PREG_SPLIT_DELIM_CAPTURE);

    // ajax.php?speed loads no session functions, the names come from the configuration.
    // MODsid as well, another shop on the parent domain uses it for its session id
    require_once(DIR_FS_INC.'get_session_name.inc.php');
    $strip = array_map('strtolower', array_merge((array)$params, get_session_names()));
    $query = '';
    $kept = 0;
    foreach ($parts as $i => $part) {
      if ($i % 2 == 1) {
        continue;
      }
      // parse_str() decodes the name exactly like the request does
      $param = array();
      parse_str($part, $param);
      // a link with &amp;, e.g. from the Location header of the product redirect, brings amp;MODsid, also encoded;
      // compared without case, the redirect of older versions wrote amp%3Bmodsid
      if (count(array_intersect(preg_replace('/^(amp;)+/', '', array_map('strtolower', array_keys($param))), $strip)) > 0) {
        continue;
      }
      $query .= (($kept > 0) ? $parts[$i - 1] : '').$part;
      $kept ++;
    }

    return substr($url, 0, $pos).(($kept > 0) ? $url[$pos].$query : '');
  }
