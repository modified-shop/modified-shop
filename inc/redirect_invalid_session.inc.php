<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware - community made shopping
   http://www.modified-shop.org

   Copyright (c) 2009 - 2012 modified eCommerce Shopsoftware
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

// the address as the redirect reads it, its parameters without the session ones, and whether there were any
function parse_session_request_uri() {
  $uri = $_SERVER['REQUEST_URI'];
  if (strpos($uri,'?') === false && strpos($uri,'&') !== false) {
      $uri = substr_replace($uri, '?', strpos($uri, '&'), 1);
  }
  $uri = parse_url($uri);
  $params = array();
  $removed = false;
  if (isset($uri['query'])) {
    require_once(DIR_FS_INC.'get_session_name.inc.php');
    // without the names in use the redirect would point to the same address again
    $sid_keys = array_map('strtolower', array_merge(get_session_names(), array('xtcsid')));
    parse_str($uri['query'],$params);
    // compare the decoded names, a percent-encoded letter would hide the name in the raw query
    foreach(array_keys($params) as $key) {
      // a link with &amp;, e.g. from the Location header of the product redirect, brings amp;MODsid, also encoded
      if (in_array(preg_replace('/^(amp;)+/', '', strtolower($key)), $sid_keys)) {
        unset($params[$key]);
        $removed = true;
      }
    }
  }
  return array($uri, $params, $removed);
}

function redirect_invalid_session() {
  list($uri, $params) = parse_session_request_uri();
  $params = http_build_query($params);
  $location = (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . $uri['path'] . (xtc_not_null($params) ? '?' . $params : '');
  header("HTTP/1.0 301 Moved Permanently");
  header("Location: $location");
  exit();
}
?>