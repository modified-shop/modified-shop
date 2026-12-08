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

// set the session name and save path
xtc_session_name('MODsid');
if (STORE_SESSIONS == 'files') {
  xtc_session_save_path(SESSION_WRITE_DIRECTORY);
}

$session_cookie_path = DIR_WS_CATALOG;
$session_cookie_domain = (xtc_not_null($current_domain) ? '.'.$current_domain : '');
$session_cookie_secure = (HTTP_SERVER == HTTPS_SERVER && $request_type == 'SSL');
$session_cookie_httponly = true;
$session_cookie_samesite = xtc_session_cookie_samesite($session_cookie_secure, 'Lax');

if (STORE_SESSIONS == 'mysql') {
  // check valid session_id
  if (isset($_GET[xtc_session_name()]) && !is_string($_GET[xtc_session_name()])) {
    redirect_invalid_session();
  }
  if ((SESSION_FORCE_COOKIE_USE != 'True' || defined('SESSION_ID_FROM_REQUEST'))
      && (!isset($_COOKIE[xtc_session_name()])
          || (SESSION_FORCE_COOKIE_USE != 'True' && ENABLE_SSL === true && $http_domain != $https_domain))
      && isset($_GET[xtc_session_name()]) && is_string($_GET[xtc_session_name()]) && $_GET[xtc_session_name()] != '') {
    $check_query = xtc_db_query("SELECT sesskey 
                                   FROM ".TABLE_SESSIONS." 
                                  WHERE sesskey = '".xtc_db_input(xtc_session_hash(preg_replace('/[^0-9a-zA-Z]/', '', $_GET[xtc_session_name()])))."'");
    if (xtc_db_num_rows($check_query) < 1) {
      redirect_invalid_session();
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
    xtc_setcookie(xtc_session_name(), '', time()-3600, '/', '.'.$domain, ((HTTP_SERVER == HTTPS_SERVER && $request_type == 'SSL') ? true : false), true, '');

    xtc_setcookie(xtc_session_name(), '', time()-3600, DIR_WS_CATALOG, '.'.$domain);    
    xtc_setcookie(xtc_session_name(), '', time()-3600, DIR_WS_CATALOG, '.'.$domain, ((HTTP_SERVER == HTTPS_SERVER && $request_type == 'SSL') ? true : false), true, '');
  }
}

// set the session cookie
set_session_cookie(0, $session_cookie_path, $session_cookie_domain, $session_cookie_secure, $session_cookie_httponly, $session_cookie_samesite);

// set the session ID if it exists
$session_id_from_request = false;
$session_id_from_url = false;
$session_handover = (SESSION_FORCE_COOKIE_USE != 'True' && ENABLE_SSL === true
                     && isset($http_domain, $https_domain) && $http_domain != $https_domain);
if ((SESSION_FORCE_COOKIE_USE != 'True' || defined('SESSION_ID_FROM_REQUEST'))
    && (!isset($_COOKIE[xtc_session_name()]) || $session_handover)) {
  $session_request_id = '';
  if (isset($_POST[xtc_session_name()]) && is_string($_POST[xtc_session_name()])
      && preg_match('/^[a-z0-9]+$/iD', $_POST[xtc_session_name()])) {
    $session_request_id = $_POST[xtc_session_name()];
  } elseif ($request_type == 'SSL' && isset($_GET[xtc_session_name()]) && is_string($_GET[xtc_session_name()])
            && preg_match('/^[a-z0-9]+$/iD', $_GET[xtc_session_name()])) {
    $session_request_id = $_GET[xtc_session_name()];
    $session_id_from_url = true;
  }

  if ($session_request_id !== '' && $session_handover) {
    if (!isset($_COOKIE[xtc_session_name()]) || $_COOKIE[xtc_session_name()] !== $session_request_id) {
      xtc_session_id($session_request_id);
      $session_id_from_request = true;
    }
  } elseif ($session_request_id !== ''
            && (SESSION_FORCE_COOKIE_USE != 'True' || !ini_get('session.use_trans_sid')
                || (ini_set('session.use_trans_sid', '0') !== false && !ini_get('session.use_trans_sid')))
            && ini_set('session.use_cookies', '0') !== false && !ini_get('session.use_cookies')) {
    xtc_session_id($session_request_id);
    $session_id_from_request = true;
  }
}

// start the session
$session_started = false;
$truncate_session_id = false;
// PayPal's server uses the same HTTPS URL session ID issued by the checkout.
$paypal_shipping_callback_session = (defined('RUN_MODE_PAYPAL_SHIPPING_CALLBACK')
                                     && $session_id_from_request && $session_id_from_url
                                     && !isset($_COOKIE[xtc_session_name()])
                                     );
if (CHECK_CLIENT_AGENT == 'true' && xtc_check_agent() == 1 && !$paypal_shipping_callback_session) {
  $truncate_session_id = true;
  $session_started = false;
  // Redirect search engines with session id to the same url without session id to prevent indexing session id urls
  if (stripos($_SERVER['REQUEST_URI'], xtc_session_name()) !== false 
      || preg_match('/XTCsid/i', $_SERVER['REQUEST_URI'])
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
