<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

// include needed function
require_once(DIR_FS_INC.'xtc_setcookie.inc.php');
require_once(DIR_FS_INC.'set_session_cookie.inc.php');
require_once(DIR_FS_INC.'redirect_invalid_session.inc.php');
require_once(DIR_FS_INC.'get_session_name.inc.php');

// set the session name and save path
xtc_session_name(get_session_name());
if (STORE_SESSIONS == 'files') {
  xtc_session_save_path(SESSION_WRITE_DIRECTORY);
}

// compute the cookie attributes once so deletion and setting use the same values
$session_cookie_path = DIR_WS_CATALOG;
$session_cookie_domain = (xtc_not_null($current_domain) ? '.'.$current_domain : '');
$session_cookie_secure = ((HTTP_SERVER == HTTPS_SERVER && $request_type == 'SSL') ? true : false);
$session_cookie_httponly = true;
$session_cookie_samesite = 'Lax';

if (STORE_SESSIONS == 'mysql') {
  // check valid session_id
  if (isset($_GET[xtc_session_name()]) && $_GET[xtc_session_name()] != '') {
    // MODsid[]= arrives as an array, which is no session id
    if (!is_string($_GET[xtc_session_name()])) {
      redirect_invalid_session();
    }
    // next to a session cookie the ID of the URL is not used, an old one must not turn a POST into a redirect.
    // With separate domains for the shop and its SSL part it is used, see below
    if (!isset($_COOKIE[xtc_session_name()])
        || (SESSION_FORCE_COOKIE_USE != 'True' && ENABLE_SSL === true && $http_domain != $https_domain)
        )
    {
      $check_query = xtc_db_query("SELECT sesskey
                                     FROM ".TABLE_SESSIONS."
                                    WHERE sesskey = '".xtc_db_input(xtc_session_hash(preg_replace('/[^0-9a-zA-Z]/', '', $_GET[xtc_session_name()])))."'");
      if (xtc_db_num_rows($check_query) < 1) {
        redirect_invalid_session();
      }
    }
  }
  // delete expired cookie
  if (isset($_COOKIE[xtc_session_name()]) && is_string($_COOKIE[xtc_session_name()])) {
    $check_query = xtc_db_query("SELECT expiry
                                   FROM ".TABLE_SESSIONS."
                                  WHERE sesskey = '".xtc_db_input(xtc_session_hash(preg_replace('/[^0-9a-zA-Z]/', '', $_COOKIE[xtc_session_name()])))."'");
    if (xtc_db_num_rows($check_query) > 0) {
      $check = xtc_db_fetch_array($check_query);
      if (($check['expiry'] + (int)$SESS_LIFE) < time()) {
        xtc_setcookie(xtc_session_name(), '', time()-3600, $session_cookie_path, $session_cookie_domain, $session_cookie_secure, $session_cookie_httponly, $session_cookie_samesite);
      }
    }
  }
}

foreach(auto_include(DIR_FS_CATALOG.'includes/extra/modules/set_session_and_cookie_parameters/','php') as $file) require_once ($file);

// delete old cookie
if (is_array($current_domain_delete)
    && count($current_domain_delete) > 0
    && defined('SESSION_DELETE_OLD_COOKIES')
    && SESSION_DELETE_OLD_COOKIES == 'True'
    )
{
  foreach ($current_domain_delete as $domain) {
    xtc_setcookie(xtc_session_name(), '', time()-3600, '/', '.'.$domain);
    xtc_setcookie(xtc_session_name(), '', time()-3600, '/', '.'.$domain, $session_cookie_secure, true, '');

    xtc_setcookie(xtc_session_name(), '', time()-3600, $session_cookie_path, '.'.$domain);
    xtc_setcookie(xtc_session_name(), '', time()-3600, $session_cookie_path, '.'.$domain, $session_cookie_secure, true, '');
  }
}

// set the session cookie
set_session_cookie(0, $session_cookie_path, $session_cookie_domain, $session_cookie_secure, $session_cookie_httponly, $session_cookie_samesite);

// set the session ID if it exists
// an ID from the request never replaces the session cookie of the browser.
// A page can take it for itself with SESSION_ID_FROM_REQUEST while cookies stay required for its links and forms
$session_id_from_request = false;
// with separate domains for the shop and its SSL part the links hand the session over, as before:
// the ID of the request also counts beside a cookie of that domain and stays there as its cookie
$session_handover = (SESSION_FORCE_COOKIE_USE != 'True' && ENABLE_SSL === true && $http_domain != $https_domain);
if ((SESSION_FORCE_COOKIE_USE != 'True' || defined('SESSION_ID_FROM_REQUEST'))
    && (!isset($_COOKIE[xtc_session_name()]) || $session_handover === true)
    )
{
  // only a value that can be a session ID, an empty or broken one starts a normal session
  $session_request_id = '';
  if (isset($_POST[xtc_session_name()]) && is_string($_POST[xtc_session_name()]) && preg_match('/^[0-9a-zA-Z]+$/', $_POST[xtc_session_name()])) {
    $session_request_id = $_POST[xtc_session_name()];
  }
  elseif ($request_type == 'SSL' && isset($_GET[xtc_session_name()]) && is_string($_GET[xtc_session_name()]) && preg_match('/^[0-9a-zA-Z]+$/', $_GET[xtc_session_name()])) {
    $session_request_id = $_GET[xtc_session_name()];
  }
  if ($session_request_id != '' && $session_handover === true) {
    if (!isset($_COOKIE[xtc_session_name()]) || $session_request_id !== $_COOKIE[xtc_session_name()]) {
      xtc_session_id($session_request_id);
      $session_id_from_request = true;
    }
  }
  // it is not handed back as a cookie, a link must not bind a browser to a session;
  // where PHP keeps sending the cookie the ID is not taken at all
  elseif ($session_request_id != ''
          && @ini_set('session.use_cookies', '0') !== false
          && ini_get('session.use_cookies') != '1'
          )
  {
    xtc_session_id($session_request_id);
    $session_id_from_request = true;
  }
}

// start the session
$session_started = false;
$truncate_session_id = false;
// payment providers call ajax.php with the customer's session id, their HTTP clients are on the bot list
$ajax_session_in_url = (defined('RUN_MODE_AJAX')
                        && isset($_GET[xtc_session_name()])
                        && is_string($_GET[xtc_session_name()])
                        && $_GET[xtc_session_name()] != ''
                        );
if (CHECK_CLIENT_AGENT == 'true' && xtc_check_agent() == 1 && $ajax_session_in_url === false) {
  $truncate_session_id = true;
  $session_started = false;
  // Redirect search engines with session id to the same url without session id to prevent indexing session id urls
  // only a parameter redirect_invalid_session() removes counts, the name as text in a path or value would lead to the same address again
  $bot_session_keys = array_map('strtolower', array_merge(get_session_names(), array('XTCsid')));
  if (count(array_intersect(array_map('strtolower', array_keys($_GET)), $bot_session_keys)) > 0
      || (strpos($_SERVER['REQUEST_URI'], '?') === false
          && preg_match('/&(?:'.implode('|', $bot_session_keys).')(?![a-z])/i', $_SERVER['REQUEST_URI'])
          )
      )
  {
    redirect_invalid_session();
  }
} else {
  $session_started = xtc_session_start();
}

// check for Cookie usage
$cookie = false;
if (isset($_COOKIE[xtc_session_name()])) {
  if ($http_domain == $https_domain || ENABLE_SSL === false) {
    $cookie = true;
  }
}
