<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   based on:
   (c) 2008 Gambio OHG - login_admin.php 2008-08-10 gambio - http://www.gambio.de

   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/
  // USAGE: /login_admin.php?repair=seo_friendly
  // USAGE: /login_admin.php?repair=sess_write
  // USAGE: /login_admin.php?repair=sess_default
  // USAGE: /login_admin.php?repair=default_template
  // USAGE: /login_admin.php?repair=gzip_off

  // USAGE: /login_admin.php?show_error=none
  // USAGE: /login_admin.php?show_error=all
  // USAGE: /login_admin.php?show_error=shop
  // USAGE: /login_admin.php?show_error=admin

  // further documentation, see also:
  // http://www.modified-shop.org/wiki/Login_in_den_Administrationsbereich_nach_%C3%84nderungen_nicht_mehr_m%C3%B6glich

// Set the local configuration parameters - mainly for developers or the main-configure

defined( '_MODIFIED_SHOP_LOGIN' ) or die( 'Direct Access to this location is not allowed.' );
if (file_exists(dirname(__FILE__).'/local/configure.php')) {
  include(dirname(__FILE__).'/local/configure.php');
} else {
  require(dirname(__FILE__).'/configure.php');
}

// default time zone
defined('DEFAULT_TIMEZONE') OR define('DEFAULT_TIMEZONE', 'Europe/Berlin');
date_default_timezone_set(DEFAULT_TIMEZONE);

@ini_set('display_errors', false);
error_reporting(0);

// the form takes the password and the second factor, no other site shows it in a frame
header('X-Frame-Options: SAMEORIGIN');

// loading only necessary functions
require_once(DIR_FS_INC . 'xtc_not_null.inc.php');
require_once(DIR_FS_INC . 'xtc_draw_password_field.inc.php');
require_once(DIR_FS_INC . 'xtc_draw_input_field.inc.php');
require_once(DIR_FS_INC . 'xtc_parse_input_field_data.inc.php');
require_once(DIR_FS_INC . 'xtc_redirect.inc.php');
require_once(DIR_FS_INC . 'auto_include.inc.php');


$error = false;

//allowed repair options
$allwowed_repair_array = array('seo_friendly','sess_write','sess_default','default_template','gzip_off');

if (isset($_GET['repair']) && !empty($_GET['repair']) && !in_array($_GET['repair'],$allwowed_repair_array)) {
  $error = true;
}
if (isset($_POST['repair']) && !empty($_POST['repair']) && !in_array($_POST['repair'],$allwowed_repair_array)) {
  $error = true;
}
//show_error
$allowed_show_error_array = array('none','shop','admin','all');
if (isset($_GET['show_error']) && !empty($_GET['show_error']) && !in_array($_GET['show_error'],$allowed_show_error_array)) {
  $error = true;
}
if (isset($_POST['show_error']) && !empty($_POST['show_error']) && !in_array($_POST['show_error'],$allowed_show_error_array)) {
  $error = true;
}
//parameter error
if ($error === true) {
  unset($_GET['repair']);
  unset($_GET['show_error']);
  unset($_POST['repair']);
  unset($_POST['show_error']);
}

if(isset($_POST['repair'])  || isset($_POST['show_error'])) {

  // list of project database tables
  require (DIR_WS_INCLUDES.'database_tables.php');

  // Database
  require_once (DIR_FS_INC.'db_functions_'.DB_MYSQL_TYPE.'.inc.php');
  require_once (DIR_FS_INC.'db_functions.inc.php');
  
  require_once (DIR_FS_INC.'html_encoding.php');
  require_once (DIR_FS_INC.'xtc_not_null.inc.php');
  require_once (DIR_FS_INC.'xtc_validate_password.inc.php');
  require_once (DIR_FS_INC.'xtc_get_ip_address.inc.php');

  require_once (DIR_WS_CLASSES.'class.inputfilter.php');

  xtc_db_connect() or die('Unable to connect to database server!');

  //$_POST security
  $InputFilter = new InputFilter();
  $_POST = $InputFilter->process($_POST);
  $_POST = $InputFilter->safeSQL($_POST);
  
  $ip_address = xtc_get_ip_address();
  
  // brute force, only tries of the last 15 minutes count; unix time, so a daylight saving change does not shift the window
  $check_login_time = time();
  $check_login_window = "last_try > '".($check_login_time - 900)."'";
  $check_login_query = xtc_db_query("SELECT MAX(customers_login_tries) as login_tries
                                       FROM ".TABLE_CUSTOMERS_LOGIN."
                                      WHERE (customers_email_address = '".xtc_db_input($_POST['email_address'])."'
                                             OR customers_ip = '".xtc_db_input($ip_address)."')
                                        AND ".$check_login_window);
  $check_login = xtc_db_fetch_array($check_login_query);

  // wait before continue
  if ($check_login['login_tries'] >= 3) {
    die('Zu viele Fehlversuche. Bitte versuchen Sie es in 15 Minuten erneut.');
  }

  if ($check_login['login_tries'] > 0) {
    // update login tries
    xtc_db_query("UPDATE ".TABLE_CUSTOMERS_LOGIN." 
                     SET customers_login_tries = '".($check_login['login_tries'] + 1)."',
                         last_modified = NOW(),
                         last_try = '".$check_login_time."'
                   WHERE (customers_email_address = '".xtc_db_input($_POST['email_address'])."'
                          OR customers_ip = '".xtc_db_input($ip_address)."')
                     AND ".$check_login_window);
  } else {
    $sql_data_array = array(
      'customers_ip' => $ip_address,
      'customers_email_address' => $_POST['email_address'],
      'customers_login_tries' => ($check_login['login_tries'] + 1),
      'date_added' => 'now()',
      'last_try' => $check_login_time,
    );
    xtc_db_perform(TABLE_CUSTOMERS_LOGIN, $sql_data_array);
  }

  $check_customer_query = xtc_db_query("SELECT customers_id,
                                               customers_password,
                                               customers_email_address
                                          FROM ". TABLE_CUSTOMERS ."
                                         WHERE customers_email_address = '". xtc_db_input($_POST['email_address']) ."'
                                           AND customers_status = '0'");

  $check_customer = xtc_db_fetch_array($check_customer_query);

  // read as in login.php, escaped for SQL the password would not match its hash
  $password = ((isset($_POST['password']) && is_string($_POST['password'])) ? xtc_db_prepare_input($_POST['password']) : '');
  if (!xtc_validate_password($password, $check_customer['customers_password'], $check_customer['customers_id'])) {
    die('Zugriff verweigert. E-Mail und/oder Passwort falsch!');
  } else {
    foreach(auto_include(DIR_FS_CATALOG.'includes/extra/login_admin/login_admin_check_data/','php') as $file) require ($file);

    // the customer sign-in asks for the second factor of the admin account when the account needs it
    require_once(DIR_FS_EXTERNAL.'customers_auth/autoload.php');
    if (!CustomersAuthRepair::check($check_customer, $password)) {
      die('Zugriff verweigert. E-Mail und/oder Passwort falsch!');
    }

    if (isset($_POST['repair']) && xtc_not_null($_POST['repair'])) {
      // reset login
      xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_LOGIN."  
                          WHERE customers_email_address = '".xtc_db_input($check_customer['customers_email_address'])."'");
      
      xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_LOGIN."  
                          WHERE customers_ip = '".xtc_db_input($ip_address)."'");
      
      //repair options
      switch($_POST['repair']) {

        // turn off SEO friendy URLs
        case 'seo_friendly':
          xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                           SET configuration_value = 'false'
                         WHERE configuration_key = 'SEARCH_ENGINE_FRIENDLY_URLS'");
          die('Report: Die Einstellung "Suchmaschinenfreundliche URLs verwenden" wurde deaktiviert.');
          break;

        // reset session write directory
        case 'sess_write':
          xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                           SET configuration_value = '".DIR_FS_CATALOG.'cache'."'
                         WHERE configuration_key = 'SESSION_WRITE_DIRECTORY'");
          die('Report: SESSION_WRITE_DIRECTORY wurde auf das Cache-Verzeichnis zur&uuml;ckgesetzt.');
          break;

        // reset session behaviour to default values
        case 'sess_default':
          xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                           SET configuration_value = 'False'
                         WHERE configuration_key = 'SESSION_FORCE_COOKIE_USE'");
          xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                           SET configuration_value = 'False'
                         WHERE configuration_key = 'SESSION_CHECK_USER_AGENT'");
          xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                           SET configuration_value = 'False'
                         WHERE configuration_key = 'SESSION_CHECK_IP_ADDRESS'");
          // an admin whose network changes on every request could not log in at all
          xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                           SET configuration_value = 'False'
                         WHERE configuration_key = 'SESSION_CHECK_ADMIN_IP_ADDRESS'");
          xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                           SET configuration_value = 'False'
                         WHERE configuration_key = 'SESSION_RECREATE'");
          die('Report: Die Session-Einstellungen wurden auf die Standardwerte zur&uuml;ckgesetzt.');
          break;

        // set template to default template
        case 'default_template':
          xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                           SET configuration_value = 'tpl_modified_nova'
                         WHERE configuration_key = 'CURRENT_TEMPLATE'");
          die('Report: CURRENT_TEMPLATE wurde auf das Standardtemplate zur&uuml;ckgesetzt.');
          break;

        // turn off GZIP compression
        case 'gzip_off':
          xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                           SET configuration_value = 'false'
                         WHERE configuration_key = 'GZIP_COMPRESSION'");
          die('Report: GZIP_COMPRESSION wurde deaktiviert.');
          break;

        // unknown repair option
        default:
          die('Report: repair-Befehl ung&uuml;ltig.');
      }
    }
    //error_reporting
    if (isset($_POST['show_error']) && xtc_not_null($_POST['show_error'])) {

      $error_type = DIR_FS_DOCUMENT_ROOT . 'export/_error_reporting.' . $_POST['show_error'];
      $filenames = scandir(DIR_FS_DOCUMENT_ROOT . 'export/');
      foreach ($filenames as $filename) {
        if (strpos($filename, '_error_reporting')!== false) {
          $actual_reporting = $filename;
        }
      }
      if ($actual_reporting) {
        rename(DIR_FS_DOCUMENT_ROOT . 'export/'.$actual_reporting, $error_type);
        die('Report: error_reporting wurde ge&auml;ndert auf: '. $_POST['show_error']);
      } else {
        $errorHandle = fopen($error_type, 'w') or die('Report: error_reporting kann nicht ver&auml;ndert werden. ('. $_POST['show_error'].')');
        fclose($errorHandle);
        die('Report: error_reporting wurde ge&auml;ndert auf: '. $_POST['show_error']);
      }
    }
  }
}

?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8" />
<title>Administrator-Login</title>
<meta name="robots" content="noindex, nofollow, noodp" />
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
<style type="text/css">
<!--

* {
  box-sizing: border-box;
  margin:0;
  padding:0;
}
img {
  vertical-align:top;
  max-width:100%;
}

body {
  font-family: sans-serif, Tahoma;
  font-weight: 400;
  font-size:14px;
  line-height:22px;
  background-color:#fff;
  color:#333;
}

h1 {
  font-family: sans-serif, Tahoma;
  color:#444;
  font-weight:800;
  font-size:16px;
  line-height:20px;
  margin:0 0 15px 0;
  padding:0 42px 5px 0;
  border:#e1e1e1 solid;
  border-width:0 0 1px 0;
  text-transform:uppercase;
}

.field_item_1 {
  position:relative;
  width:100%;
  padding: 5px 0;
}
.field_text {
  display:block;
  font-size:11px;
  line-height:15px;
  padding: 0 1px 2px 1px;
  font-weight:600;
  white-space:nowrap;
  color:#555;
}
.field_item_1:focus-within .field_text {
  color:#333;
}

input {
  font-family: sans-serif, Tahoma;
  font-size:14px;
  line-height:20px;
  font-weight:400;
}
input[type=text], input[type=password], input[type=email] {
  color: #555;
  background-color:#f2f2f2;
  border-color: #d9d9d9;
  border-style: solid;
  border-width: 1px;
  vertical-align: middle;
  padding: 11px;
  border-radius: 4px;
  width:100%;
  -webkit-appearance: none;
  -moz-appearance: none;
  appearance: none;
  transition: all 0.3s ease-in-out;
  height:44px;
}
input[type=text]:hover, input[type=password]:hover, input[type=email]:hover {
  border-color: #999;
}
input[type=text]:focus, input[type=password]:focus, input[type=email]:focus {
  background-color:#fff;
  border-color: #999;
  color: #333;
  outline: 0 none;
}

#layout_adminlogin {
  position:relative;
  margin: 50px auto;
  padding:15px;
  background:#fff;
  border:solid #e1e1e1 1px;
  box-shadow: 0px 0px 15px #ccc;
  max-width:400px;
}
#layout_adminlogin a.help_adminlogin {
  position:absolute;
  width:32px;
  height:32px;
  outline:none;
  top:5px;
  right:10px;
  display:block;
}
#layout_adminlogin .login_buttons {
  display:flex;
  justify-content:space-between;
  align-items:center;
  margin: 10px 0 0 0;
}
#layout_adminlogin .login, #layout_adminlogin .cancel {
  font-family: sans-serif, Tahoma;
  cursor: pointer;
  text-align: center;
  text-decoration: none;
  font-size: 12px;
  line-height:18px;
  padding: 10px 25px;
  border-radius: 4px;
  border: solid 1px #333;
  font-weight:800;
  text-transform:uppercase;
}
#layout_adminlogin .login {
  outline: none;
  color: #fff;
  background: #333;
}
#layout_adminlogin .cancel {
  color: #333;
  background: #fff;
}
#layout_adminlogin .login:hover, #layout_adminlogin .cancel:hover {
  opacity:0.8;
}
-->
</style>
</head>
<body>
  <div id="layout_adminlogin">
    <a class="help_adminlogin" href="https://www.modified-shop.org/wiki/Login_in_den_Administrationsbereich_nach_%C3%84nderungen_nicht_mehr_m%C3%B6glich" rel="nofollow noopener" target="_blank"><img src="images/icons/question.png" width="32" height="32" title="Eingabehilfe und Reparaturoptionen" /></a>
    <h1>Administrator-Login</h1>
    <form name="login" method="post" action="<?php echo basename($PHP_SELF); ?>">
      <div class="field_item_1"><label><span class="field_text">E-Mail</span><input type="email" name="email_address" maxlength="50" /></label></div>
      <div class="field_item_1"><label><span class="field_text">Passwort</span><?php echo xtc_draw_password_field('password'); ?></label></div>
      <?php foreach(auto_include(DIR_FS_CATALOG.'includes/extra/login_admin/login_admin_form/','php') as $file) require ($file); ?>
      <?php
      require_once(DIR_FS_EXTERNAL.'customers_auth/autoload.php');
      echo CustomersAuthRepair::form();
      ?>
      <div class="login_buttons">
        <a class="cancel" href="<?php echo HTTP_SERVER . DIR_WS_CATALOG; ?>">Abbrechen</a>
        <input type="submit" class="login" name="Submit" value="Anmelden" />
      </div>
      <?php echo CustomersAuthRepair::form_passkey(); ?>
      <?php
      if (isset($_GET['repair']) && $_GET['repair']!='') {
        echo '<input type="hidden" name="repair" value="'. $_GET['repair'] .'" />';
      } elseif (isset($_GET['show_error']) && $_GET['show_error']!='') {
        echo '<input type="hidden" name="show_error" value="'. $_GET['show_error'] .'" />';
      }
      ?>
    </form>
  </div>
</body>
</html>