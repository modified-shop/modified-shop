<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware - community made shopping
   http://www.modified-shop.org

   Copyright (c) 2009 - 2012 modified eCommerce Shopsoftware
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

// include needed function
require_once (DIR_FS_INC . 'xtc_create_password.inc.php');

if (defined('CSRF_TOKEN_EXCLUSIONS') && CSRF_TOKEN_EXCLUSIONS != '') {
  $user_exclusions  = preg_replace("'[\r\n\s]+'", '', CSRF_TOKEN_EXCLUSIONS);
  $user_exclusions = explode(',', $user_exclusions);
}

if (!isset($module_exclusions) || !is_array($module_exclusions)) {
  $module_exclusions = array();
}

// keep Token for popups, user_exclusions, module_exclusions
$CSRFKeep = false;
// a form without the token is only accepted on pages of external modules and own exclusions
$CSRFOptional = false;
if (defined('RUN_MODE_ADMIN')) {
  foreach(auto_include(DIR_FS_ADMIN.'includes/extra/csrf_exclusion/','php') as $file) require_once ($file);
  // the lock of the admin area: its status call keeps the token of the page, its passkey calls carry their own
  if (CustomersAuthAdminLock::csrf_exempt()) {
    $module_exclusions[] = basename($PHP_SELF);
  }
  
  $exclusions = array(
    'bill', 
    'haendlerbund', 
    'logs',
    'magnalister', 
    'popup', 
    'popup_memo',
    'print_order', 
    'print_packingslip', 
    'products_attributes', 
    'products_tags', 
    'validproducts', 
    'validcategories',
    'validmanufacturers',
  );
  $optional = array(
    'bill',
    'magnalister',
  );
  if (isset($user_exclusions) && is_array($user_exclusions)) {
    $exclusions = array_merge($exclusions, $user_exclusions);
    $optional = array_merge($optional, $user_exclusions);
  }
  if (isset($module_exclusions) && is_array($module_exclusions)) {
    $exclusions = array_merge($exclusions, $module_exclusions);
    $optional = array_merge($optional, $module_exclusions);
  }
  // an empty entry, e.g. from a trailing comma, would match every page
  foreach ($exclusions as $filename) {
    if (is_string($filename) && $filename != '' && strpos(basename($PHP_SELF), $filename) !== false) {
      $CSRFKeep = true;
    }
  }
  foreach ($optional as $filename) {
    if (is_string($filename) && $filename != '' && strpos(basename($PHP_SELF), $filename) !== false) {
      $CSRFOptional = true;
    }
  }
}

// verfiy CSRF Token
if (is_array($_POST) && count($_POST) > 0) {
  $error = false;
  if (isset($_POST[$_SESSION['CSRFName']])) {
    if ($_POST[$_SESSION['CSRFName']] != $_SESSION['CSRFToken']) {
      $error = CSRF_TOKEN_MANIPULATION;
    }
  } elseif ($CSRFOptional !== true) {
    $error = CSRF_TOKEN_NOT_DEFINED;
  }
  
  if ($error !== false) {
    // only the reason and the field names, the values may hold tokens, passwords or API keys
    trigger_error($error."\n".implode(', ', array_keys($_POST)), E_USER_WARNING);
    unset($_POST);
    unset($_GET['action']);
    unset($_GET['saction']);
    
    // create CSRF Token
    $_SESSION['CSRFName'] = 'x'.xtc_RandomString(5);
    $_SESSION['CSRFToken'] = xtc_RandomString(32);

    if (defined('RUN_MODE_ADMIN')) {
      $messageStack->add($error, 'warning');
    }
  }
} elseif ($CSRFKeep === false || !isset($_SESSION['CSRFName']) || !isset($_SESSION['CSRFToken'])) {
  // create CSRF Token, also on a page that keeps it when the session has none yet
  $_SESSION['CSRFName'] = 'x'.xtc_RandomString(5);
  $_SESSION['CSRFToken'] = xtc_RandomString(32);
}
