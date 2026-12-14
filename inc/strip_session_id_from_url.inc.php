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
  function strip_session_id_from_url($url, $params = array(), $request = false) {
    // a request address of older versions can start its query with & instead of ?, as redirect_invalid_session() reads it;
    // in any other address, e.g. a referrer, a & before the ? belongs to the path
    if (($pos = strpos($url, '?')) === false && ($request !== true || ($pos = strpos($url, '&')) === false)) {
      return $url;
    }

    // the shop links with &, PHP also splits at every character of arg_separator.input, e.g. ;
    $separators = '&'.str_replace('&', '', (string)ini_get('arg_separator.input'));
    $parts = preg_split('/(['.preg_quote($separators, '/').'])/', substr($url, $pos + 1), -1, PREG_SPLIT_DELIM_CAPTURE);

    // ajax.php?speed loads no session functions, the names come from the configuration.
    // MODsid as well, another shop on the parent domain uses it for its session id
    require_once(DIR_FS_INC.'get_session_name.inc.php');
    $strip = (array)$params;
    $query = '';
    $kept = 0;
    foreach ($parts as $i => $part) {
      if ($i % 2 == 1) {
        continue;
      }
      // parse_str() decodes the name exactly like the request does
      $param = array();
      parse_str($part, $param);
      // a link with &amp; brings amp;key as well, see is_session_name();
      // the name as written too, parse_str() reads a hook name such as Shop+sid as Shop_sid
      if (is_session_name(substr($part, 0, strcspn($part, '=')))
          || count(array_filter(array_keys($param), 'is_session_name')) > 0
          || count(array_intersect(preg_replace('/^(amp;)+/', '', array_map('strval', array_keys($param))), $strip)) > 0
          )
      {
        continue;
      }
      $query .= (($kept > 0) ? $parts[$i - 1] : '').$part;
      $kept ++;
    }

    return substr($url, 0, $pos).(($kept > 0) ? $url[$pos].$query : '');
  }
