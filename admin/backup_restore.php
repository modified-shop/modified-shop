<?php
  /* --------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   --------------------------------------------------------------
   based on:
   (c) 2011 web28 - www.rpa-com.de

   Released under the GNU General Public License
   --------------------------------------------------------------*/

  define ('_VALID_XTC', true);
  define('RUN_MODE_ADMIN',true);

  // no error reporting
  error_reporting(0);

  // Set the local configuration parameters
  if (file_exists('../includes/local/configure.php')) {
    include('../includes/local/configure.php');
  } else {
    require('../includes/configure.php');
  }

  // new error handling
  if (is_file(DIR_FS_CATALOG.DIR_WS_INCLUDES.'error_reporting.php')) {
    require_once (DIR_FS_CATALOG.DIR_WS_INCLUDES.'error_reporting.php');
  }

  // include functions
  require_once(DIR_FS_INC.'auto_include.inc.php');
  require_once(DIR_FS_ADMIN.DIR_WS_INCLUDES.'filenames.php');
  require_once(DIR_FS_INC.'set_php_self.inc.php');
  $PHP_SELF = set_php_self();
  require_once(DIR_FS_INC.'html_encoding.php');
  require_once(DIR_FS_CATALOG . DIR_WS_INCLUDES . 'database_tables.php');
  require_once(DIR_FS_ADMIN.DIR_WS_FUNCTIONS.'general.php');

  // Database
  require_once(DIR_FS_INC.'db_functions_'.DB_MYSQL_TYPE.'.inc.php');
  require_once(DIR_FS_INC.'db_functions.inc.php');
  
  xtc_db_connect() or die('Unable to connect to database server!');

  // set application wide parameters
  define('DB_CACHE', 'false');
  // the restore shows SQL errors itself, the error mail would query tables that are being restored
  define('EMAIL_SQL_ERRORS', 'false');
  $duplicate_configuration = array();
  require_once (DIR_FS_INC.'check_installed_modules.inc.php');
  $configuration_query = xtc_db_query('select configuration_key as cfgKey, configuration_value as cfgValue from ' . TABLE_CONFIGURATION . '');
  while ($configuration = xtc_db_fetch_array($configuration_query)) {
    if ($configuration['cfgKey'] != 'DB_CACHE' && $configuration['cfgKey'] != 'STORE_DB_TRANSACTIONS' && $configuration['cfgKey'] != 'EMAIL_SQL_ERRORS') {
      if (!defined($configuration['cfgKey'])) {
        define($configuration['cfgKey'], check_installed_modules($configuration['cfgKey'], stripslashes($configuration['cfgValue'])));
      } else {
        $duplicate_configuration[] = $configuration['cfgKey'];
      }
    }
  }

  //Start Session
  require(DIR_WS_FUNCTIONS . 'sessions.php');

  // set the session name and save path
  require_once(DIR_FS_INC.'get_session_name.inc.php');
  xtc_session_name(get_session_name());
  if (STORE_SESSIONS == 'files') {
    define('SESSION_WRITE_DIRECTORY', sys_get_temp_dir());
    xtc_session_save_path(SESSION_WRITE_DIRECTORY);
  }
  $session_started = xtc_session_start();  
  
  // verfiy SECURE Token, the restore steps are only accepted as POST with it
  if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    die('Direct Access to this location is not allowed.');
  } elseif (isset($_GET['action']) && $_GET['action'] === 'restoredb') {
    // a step carries the token of its restore, another restore form may renew SECToken meanwhile
    if (!isset($_POST['restore_token'], $_SESSION['restore']['admin_token'])
        || !is_string($_POST['restore_token'])
        || !hash_equals($_SESSION['restore']['admin_token'], $_POST['restore_token'])
        )
    {
      die('Direct Access to this location is not allowed.');
    }
  } elseif (isset($_SESSION['SECName']) && isset($_SESSION['SECToken'])) {
    if (isset($_POST[$_SESSION['SECName']])) {
      if (!is_string($_POST[$_SESSION['SECName']]) || !hash_equals((string)$_SESSION['SECToken'], $_POST[$_SESSION['SECName']])) {
        trigger_error("SECToken manipulation.\n".implode(', ', array_keys($_POST)), E_USER_WARNING);
        unset($_POST);
        unset($_GET['action']);
        unset($_GET['saction']);
        die('Direct Access to this location is not allowed.');

      }
    } else {
      trigger_error("SECToken not defined.\n".implode(', ', array_keys($_POST)), E_USER_WARNING);
      unset($_POST);
      unset($_GET['action']);
      unset($_GET['saction']);
      die('Direct Access to this location is not allowed.');
    }
  } else {
    die('Direct Access to this location is not allowed.');
  }
  
  // this page boots without the admin extensions, a check of the request hooks in here
  foreach(auto_include(DIR_FS_ADMIN.'includes/extra/backup_restore/','php') as $file) require ($file);

  // set the language
  if (!isset($_SESSION['language']) || isset($_GET['language']) || (isset($_SESSION['language']) && !isset($_SESSION['language_charset']))) {
    require_once (DIR_WS_CLASSES.'language.php');
    if (isset($_GET['language'])) {
      $_GET['language'] = xtc_input_validation($_GET['language'], 'lang');
      $lng = new language($_GET['language']);
    } elseif (isset($_SESSION['language'])) {
      $lng = new language(xtc_input_validation($_SESSION['language'], 'lang'));
    } else {
      $lng = new language(xtc_input_validation(DEFAULT_LANGUAGE, 'lang'));
      if (defined('USE_BROWSER_LANGUAGE') && USE_BROWSER_LANGUAGE == 'true') {
        $lng->get_browser_language();
      }
    }
    $_SESSION['language'] = $lng->language['directory'];
    $_SESSION['languages_id'] = $lng->language['id'];
    $_SESSION['language_charset'] = $lng->language['language_charset'];
    $_SESSION['language_code'] = $lng->language['code'];
  }

  // set default charset
  set_session_charset();

  // Global entries for the <html> tag
  define('HTML_PARAMS','dir="ltr" lang="de"');
  @setlocale(LC_TIME, 'de_DE.UTF-8' ,'de_DE@euro', 'de_DE', 'de-DE', 'de', 'ge', 'de_DE.ISO_8859-1', 'German','de_DE.ISO_8859-15');

  // include the language translations
  require(DIR_FS_LANGUAGES . $_SESSION['language'] . '/admin/buttons.php');
  if (is_file(DIR_FS_LANGUAGES . $_SESSION['language'] . '/admin/'.'backup_db.php')) {
    include(DIR_FS_LANGUAGES . $_SESSION['language'] . '/admin/'. 'backup_db.php');
  }

  if (!defined('TITLE')) {
    define('TITLE', HEADING_TITLE);
  }
  include ('includes/functions/db_functions.php');

  $action = (isset($_GET['action']) ? $_GET['action'] : '');
  // only the restore: the backup has its own page, and the page script would go on with an aborted restore
  if (!in_array($action, array('restorenow', 'restoredb'), true)) {
    die('Direct Access to this location is not allowed.');
  }

  // checked before the first table changes, from the database like the admin bootstrap: this page never refreshes the session
  if ($action == 'restorenow') {
    require_once(DIR_FS_INC.'get_admin_access.inc.php');
    require_once(DIR_FS_EXTERNAL.'customers_auth/autoload.php');
    $restore_customer_id = (isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : 0);
    $restore_customer_query = xtc_db_query("SELECT customers_status,
                                                   customers_password_time
                                              FROM ".TABLE_CUSTOMERS."
                                             WHERE customers_id = '".$restore_customer_id."'");
    $restore_customer = xtc_db_fetch_array($restore_customer_query);
    $access_permission = get_admin_access($restore_customer_id, false);
    if (!is_array($restore_customer)
        || (string)$restore_customer['customers_status'] !== '0'
        // a new password ends the sessions from before
        || !isset($_SESSION['customer_time'])
        || $_SESSION['customer_time'] != $restore_customer['customers_password_time']
        || !isset($access_permission['backup'])
        || $access_permission['backup'] != '1'
        // a locked admin area of the customer sign-in starts no restore; the steps of a running restore are not stopped
        || CustomersAuthSession::admin_lock_check(false)
        )
    {
      die('Direct Access to this location is not allowed.');
    }
  }

  // a step only continues a restore that this page started for the same account, never one of the installer
  if ($action == 'restoredb'
      && (!isset($_SESSION['restore']['admin_customer_id'])
          || !isset($_SESSION['customer_id'])
          || $_SESSION['restore']['admin_customer_id'] !== (int)$_SESSION['customer_id']
          )
      )
  {
    die('Direct Access to this location is not allowed.');
  }

  // the steps of a restore are activity of the admin, also after a delay: the restore does not run into the sign-out of the admin lock
  if ($action == 'restoredb') {
    require_once(DIR_FS_EXTERNAL.'customers_auth/autoload.php');
    CustomersAuthSession::admin_restore_step();
  }

  //Animierte Gif-Datei und Hinweistext
  $info_wait = '<img src="images/loading.gif"> '. TEXT_INFO_WAIT ;
  $button_back = '';

  include ('includes/db_actions.php');
  
  if ($action == 'restorenow' && isset($_SESSION['restore']) && is_array($_SESSION['restore'])) {
    $_SESSION['restore']['admin_customer_id'] = $restore_customer_id;
    $_SESSION['restore']['admin_token'] = bin2hex(random_bytes(16));
  }

  require (DIR_WS_INCLUDES.'head.php');
?>
<link rel="stylesheet" type="text/css" href="includes/css/backup_db.css">
<script type="text/javascript">
  //Check if jQuery is loaded
  !window.jQuery && document.write('<script src="includes/javascript/jquery-1.8.3.min.js" type="text/javascript"><\/script>');
  $(document).ready(function() {
    document.title = "<?php echo HEADING_TITLE; ?>";
  });
</script>
</head>
  <body>
    <table class="tableBody">
      <tr>
        <!-- body_text //-->
         <td class="boxCenter"> 
           <div class="pageHeading pdg2"><?php echo HEADING_TITLE; ?></div>
           <div class="main txta-c">
             <div id="info_text" class="pageHeading txta-c mrg10"><?php echo $info_text; ?></div>
             <div id="info_wait" class="pageHeading txta-c mrg10" style="margin-top:20px;"><?php echo $info_wait; ?></div>
             <div style="clear:both;"></div>
             <div class="process_wrapper" style="display:none;">
                  <div class="process_inner_wrapper">
                    <div id="backup_process"></div>
                  </div>
                  <div id="backup_precents">0%</div>
                </div>
             <div id="data_ok" class="main txta-c" style="margin-top:30px;"></div>
             <div id="button_back" class="main txta-c" style="margin-top:20px;"></div>
             <div id="button_log" class="main txta-c" style="margin-top:10px;"></div>
             <div style="clear:both"></div>
          </div>       
        </td>
        <!-- body_text_eof //-->
      </tr>
    </table>
    <!-- body_eof //-->
    <?php
    require (DIR_WS_INCLUDES.'javascript/jquery.backup_restore.js.php');
    ?>
  </body>
</html>