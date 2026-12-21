<?php
/* --------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   --------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommerce(application_top.php,v 1.158 2003/03/22); www.oscommerce.com
   (c) 2003 nextcommerce (application_top.php,v 1.46 2003/08/24); www.nextcommerce.org
   (c) 2006 XT-Commerce (application_top.php 1323 2005-10-27) ; www.xt-commerce.com

   Released under the GNU General Public License
   --------------------------------------------------------------
   Third Party contribution:

   Customers Status v3.x  (c) 2002-2003 Copyright Elari elari@free.fr | www.unlockgsm.com/dload-osc/ | CVS : http://cvs.sourceforge.net/cgi-bin/viewcvs.cgi/elari/?sortby=date#dirlist

   Credit Class/Gift Vouchers/Discount Coupons (Version 5.10)
   http://www.oscommerce.com/community/contributions,282
   Copyright (c) Strider | Strider@oscworks.com
   Copyright (c) Nick Stanko of UkiDev.com, nick@ukidev.com
   Copyright (c) Andre ambidex@gmx.net
   Copyright (c) 2001,2002 Ian C Wilson http://www.phesis.org

   Released under the GNU General Public License
   --------------------------------------------------------------*/

//Run Mode
define('RUN_MODE_ADMIN',true);

// Start the clock for the page parse time log
define('PAGE_PARSE_START_TIME', microtime(true));

// set the level of error reporting
@ini_set('display_errors', false);
error_reporting(0);

// security
define('_VALID_XTC',true);

// Disable use_trans_sid as xtc_href_link() does this manually
if (function_exists('ini_set')) {
  @ini_set('session.use_trans_sid', 0);
}

// configuration parameters
if (file_exists('../includes/local/configure.php')) {
  include_once('../includes/local/configure.php');
} else {
  include_once('../includes/configure.php');
}

// minimum requirement
if (version_compare(PHP_VERSION, '8.0', '<')) {
  die('<h1>Minimum requirement PHP Version 8.0</h1>');
}

// default time zone
defined('DEFAULT_TIMEZONE') OR define('DEFAULT_TIMEZONE', 'Europe/Berlin');
date_default_timezone_set(DEFAULT_TIMEZONE);

// new error handling
if (is_file(DIR_FS_CATALOG.DIR_WS_INCLUDES.'error_reporting.php')) {
  require_once (DIR_FS_CATALOG.DIR_WS_INCLUDES.'error_reporting.php');
}

// active content in shop texts only with a file in includes/extra/configure/
defined('ADMIN_ALLOW_SCRIPT_CONTENT') OR define('ADMIN_ALLOW_SCRIPT_CONTENT', false);

// security inputfilter for GET/POST/COOKIE
require (DIR_FS_CATALOG.DIR_WS_CLASSES.'inputfilter.php');
$inputfilter = new Inputfilter();
$_GET = $inputfilter->validate($_GET);
$_POST = $inputfilter->validate($_POST);
$_REQUEST = $inputfilter->validate($_REQUEST);

// auto include
require_once (DIR_FS_INC . 'auto_include.inc.php');

// include the list of project filenames
require (DIR_FS_ADMIN.DIR_WS_INCLUDES.'filenames.php');

// project versison
require_once (DIR_WS_INCLUDES.'version.php');

define('TAX_DECIMAL_PLACES', 0);

// set the type of request (secure or not)
if (file_exists(DIR_WS_INCLUDES . 'request_type.php')) {
  include (DIR_WS_INCLUDES . 'request_type.php');
} else {
  $request_type = 'NONSSL';
}

// Base/PHP_SELF/SSL-PROXY
require_once(DIR_FS_INC . 'set_php_self.inc.php');
$PHP_SELF = set_php_self();

// list of project database tables
require_once(DIR_FS_CATALOG.DIR_WS_INCLUDES.'database_tables.php');

// Database
require_once (DIR_FS_INC.'db_functions_'.DB_MYSQL_TYPE.'.inc.php');
require_once (DIR_FS_INC.'db_functions.inc.php');

// include needed functions
require_once(DIR_FS_INC . 'xtc_get_ip_address.inc.php');
require_once(DIR_FS_INC . 'xtc_setcookie.inc.php');
require_once(DIR_FS_INC . 'xtc_validate_email.inc.php');
require_once(DIR_FS_INC . 'xtc_not_null.inc.php');
require_once(DIR_FS_INC . 'xtc_get_tax_rate.inc.php');
require_once(DIR_FS_INC . 'xtc_get_qty.inc.php');
require_once(DIR_FS_INC . 'xtc_get_top_level_domain.inc.php');
require_once(DIR_FS_INC . 'html_encoding.php'); //new function for PHP5.4
require_once(DIR_FS_INC . 'xtc_backup_restore_configuration.php');
require_once(DIR_FS_INC . 'xtc_check_agent.inc.php');
require_once(DIR_FS_INC . 'xtc_parse_category_path.inc.php');
require_once(DIR_FS_INC . 'xtc_input_validation.inc.php');
require_once(DIR_FS_INC . 'xtc_get_category_path.inc.php');
require_once(DIR_FS_INC . 'xtc_product_link.inc.php');
require_once(DIR_FS_INC . 'xtc_category_link.inc.php');
require_once(DIR_FS_INC . 'xtc_manufacturer_link.inc.php');
require_once(DIR_FS_INC . 'xtc_content_link.inc.php');
require_once(DIR_FS_INC . 'get_admin_access.inc.php');

// make a connection to the database... now
xtc_db_connect() or die('Unable to connect to database server!');

foreach(auto_include(DIR_FS_ADMIN.'includes/extra/functions/','php') as $file) require ($file);

// design layout (wide of boxes in pixels) (default: 125)
define('BOX_WIDTH', 125);

// set application wide parameters
define('DB_CACHE', 'false');

$duplicate_configuration = array();
require_once (DIR_FS_INC.'check_installed_modules.inc.php');
$configuration_query = xtc_db_query('select configuration_key as cfgKey, configuration_value as cfgValue from ' . TABLE_CONFIGURATION . '');
while ($configuration = xtc_db_fetch_array($configuration_query)) {
  if ($configuration['cfgKey'] != 'DB_CACHE' && $configuration['cfgKey'] != 'STORE_DB_TRANSACTIONS') {
    if (!defined($configuration['cfgKey'])) {
      define($configuration['cfgKey'], check_installed_modules($configuration['cfgKey'], stripslashes($configuration['cfgValue'])));
    } else {
      $duplicate_configuration[] = $configuration['cfgKey'];
    }
  }
}

foreach(auto_include(DIR_FS_ADMIN.'includes/extra/application_top/application_top_begin/','php') as $file) require ($file);

define('FILENAME_IMAGEMANIPULATOR', (defined('IMAGE_MANIPULATOR') ? IMAGE_MANIPULATOR : 'image_manipulator.php'));

// set the top level domains
$http_domain_arr = xtc_get_top_level_domain(HTTP_SERVER);
$https_domain_arr = xtc_get_top_level_domain(HTTPS_SERVER);
$http_domain = $http_domain_arr['domain'];
$https_domain = $https_domain_arr['domain'];
$current_domain = (($request_type == 'NONSSL') ? $http_domain : $https_domain);

// set the top level domains to delete
$current_domain_delete = (($request_type == 'NONSSL') ? $http_domain_arr['delete'] : $https_domain_arr['delete']);

// initialize the logger class
require(DIR_WS_CLASSES . 'logger.php');

// shopping cart class
require(DIR_WS_CLASSES . 'shopping_cart.php');

// define how the session functions will be used
require(DIR_WS_FUNCTIONS . 'sessions.php');

// set the session name and save path
// set the session cookie parameters
// set the session ID if it exists
// start the session
// Redirect search engines with session id to the same url without session id to prevent indexing session id urls
// check for Cookie usage
// check the Agent
include (DIR_FS_CATALOG.DIR_WS_MODULES.'set_session_and_cookie_parameters.php');

// set the language
include (DIR_FS_CATALOG.DIR_WS_MODULES.'set_language_sessions.php');

// general functions
require(DIR_WS_FUNCTIONS . 'general.php');

// define our general functions used application-wide
require(DIR_WS_FUNCTIONS . 'html_output.php');

// verify the ssl_session_id if the feature is enabled
// verify the browser user agent if the feature is enabled
// verify the IP address if the feature is enabled
// after the functions above, a failed check redirects with xtc_redirect() and xtc_catalog_href_link()
include (DIR_FS_CATALOG.DIR_WS_MODULES.'verify_session.php');

// the session language comes from the shop, the browser or the URL and may have no admin translation;
// the admin then uses a language that has its admin language files, the default language first
if (!is_file(DIR_FS_LANGUAGES . $_SESSION['language'] . '/admin/' . $_SESSION['language'] . '.php')
    || !is_file(DIR_FS_LANGUAGES . $_SESSION['language'] . '/admin/buttons.php')
    )
{
  $admin_language_query = xtc_db_query("SELECT languages_id,
                                               code,
                                               directory,
                                               language_charset
                                          FROM " . TABLE_LANGUAGES . "
                                      ORDER BY (code = '" . xtc_db_input(DEFAULT_LANGUAGE) . "') DESC,
                                               status_admin DESC,
                                               sort_order");
  while ($admin_language = xtc_db_fetch_array($admin_language_query)) {
    if (is_file(DIR_FS_LANGUAGES . $admin_language['directory'] . '/admin/' . $admin_language['directory'] . '.php')
        && is_file(DIR_FS_LANGUAGES . $admin_language['directory'] . '/admin/buttons.php')
        )
    {
      // only for this page, set_language_sessions.php gives the session its language back
      $_SESSION['language_shop'] = (int)$_SESSION['languages_id'];
      $_SESSION['language'] = $admin_language['directory'];
      $_SESSION['languages_id'] = $admin_language['languages_id'];
      $_SESSION['language_charset'] = $admin_language['language_charset'];
      $_SESSION['language_code'] = $admin_language['code'];
      set_session_charset();
      break;
    }
  }
}

// include the language translations
require_once(DIR_FS_LANGUAGES . $_SESSION['language'] . '/admin/'.$_SESSION['language'] . '.php');
require_once(DIR_FS_LANGUAGES . $_SESSION['language'] . '/admin/buttons.php');
$current_page = basename($PHP_SELF);
if (is_file(DIR_FS_LANGUAGES . $_SESSION['language'] . '/admin/' . $current_page)) {
  require_once(DIR_FS_LANGUAGES . $_SESSION['language'] . '/admin/' . $current_page);
}

if (isset($_SESSION['country'])) {
  unset($_SESSION['country']);
}

// the status call of the admin lock of the customer sign-in answers from the session, before the checks of the account
require_once(DIR_FS_EXTERNAL.'customers_auth/autoload.php');
CustomersAuthAdminLock::check_status();

// write customers status in session
require(DIR_FS_CATALOG.DIR_WS_INCLUDES.'write_customers_status.php');

// the admin shares the session of the shop, a recovery or setup session of the customer sign-in has no access here
require_once(DIR_FS_EXTERNAL.'customers_auth/autoload.php');
CustomersAuthSession::check(true);

// call from filemanager
if (defined('_IS_FILEMANAGER')) {
  // it leaves before the lock of the admin area at the end of this file
  CustomersAuthAdminLock::check_filemanager();
  return;
}

// check permission
if (is_file(DIR_FS_ADMIN.$current_page) == false || $_SESSION['customers_status']['customers_status_id'] !== '0') {
  xtc_redirect(xtc_catalog_href_link(FILENAME_LOGIN));
}

// setup our boxes
require(DIR_WS_CLASSES . 'table_block.php');
require(DIR_WS_CLASSES . 'box.php');

// initialize the message stack for output messages
require(DIR_WS_CLASSES . 'message_stack.php');
$messageStack = new messageStack();

if ($inputfilter->activeContentRemoved()) {
  $messageStack->add_session((defined('WARNING_ACTIVE_CONTENT_REMOVED') ? WARNING_ACTIVE_CONTENT_REMOVED : 'Warning: Active content was removed from the saved texts.'), 'warning');
}
if ($inputfilter->activeContentUnfiltered()) {
  $messageStack->add_session((defined('ERROR_ACTIVE_CONTENT_LIBRARY_MISSING') ? ERROR_ACTIVE_CONTENT_LIBRARY_MISSING : 'Error: includes/external/htmlpurifier/ is missing, the texts were saved unfiltered.'), 'error');
}

// verfiy CSRF Token
if (CSRF_TOKEN_SYSTEM == 'true') {
  require_once(DIR_FS_INC . 'csrf_token.inc.php');
}

// an action that changes data needs its posted form on the pages named in the rule
require_once(DIR_FS_INC . 'admin_action_rule.inc.php');
if (admin_action_rule($PHP_SELF) !== true) {
  $messageStack->add((defined('ERROR_ADMIN_ACTION_TOKEN') ? ERROR_ADMIN_ACTION_TOKEN : 'The form has expired. Reload the page and try again.'), 'error');
}

// split-page-results
require(DIR_WS_CLASSES . 'split_page_results.php');

// entry/item info classes
require(DIR_WS_CLASSES . 'object_info.php');

// file uploading class
require(DIR_WS_CLASSES . 'upload.php');

// content, product, category - sql group_check/fsk_lock
require (DIR_FS_CATALOG.DIR_WS_INCLUDES.'define_conditions.php');

// add_select
require (DIR_FS_CATALOG.DIR_WS_INCLUDES.'define_add_select.php');

// calculate category path
$cPath = isset($_GET['cPath']) ? $_GET['cPath'] : '';
if (strlen($cPath) > 0) {
  $cPath_array = xtc_parse_category_path($cPath);
  $current_category_id = end($cPath_array);
} else {
  $current_category_id = 0;
}

// check if a default currency is set
if (!defined('DEFAULT_CURRENCY')) {
  $messageStack->add(ERROR_NO_DEFAULT_CURRENCY_DEFINED, 'error');
}

// check if a default language is set
if (!defined('DEFAULT_LANGUAGE')) {
  $messageStack->add(ERROR_NO_DEFAULT_LANGUAGE_DEFINED, 'error');
}

// for Customers Status
xtc_get_customers_statuses();

$pagename = strtok($current_page, '.');
if (!isset($_SESSION['customer_id'])) {
  xtc_redirect(xtc_catalog_href_link(FILENAME_LOGIN));
}

xtc_check_permission($pagename);

// lock of the admin area after inactivity, after the token and the permission check
CustomersAuthAdminLock::check();

// set which precautions should be checked
defined('WARN_CONFIG_WRITEABLE') OR define('WARN_CONFIG_WRITEABLE', 'true');
defined('WARN_FILES_WRITEABLE') OR define('WARN_FILES_WRITEABLE', 'true');
defined('WARN_DIRS_WRITEABLE') OR define('WARN_DIRS_WRITEABLE', 'true');

foreach(auto_include(DIR_FS_ADMIN.'includes/extra/application_top/application_top_end/','php') as $file) require ($file);

//compatibility for modified eCommerce Shopsoftware 1.06 files
defined('DIR_WS_BASE') OR define('DIR_WS_BASE', '');
?>