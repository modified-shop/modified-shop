<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/
  

  require_once ('includes/application_top.php');

  // Database
  $db_type = get_mysql_type();
  require_once (DIR_FS_INC.'db_functions_'.$db_type.'.inc.php');
  require_once (DIR_FS_INC.'db_functions.inc.php');

  // include needed classes
  require_once (DIR_WS_CLASSES.'modified_api.php');

  // include needed functions
  require_once (DIR_FS_INC.'xtc_php_mail.inc.php');

  // make a connection to the database... now
  xtc_db_connect() or die('Unable to connect to database server!');

  // load configuration
  $configuration_query = xtc_db_query('SELECT configuration_key, configuration_value FROM '.TABLE_CONFIGURATION);
  while ($configuration = xtc_db_fetch_array($configuration_query)) {
    defined($configuration['configuration_key']) OR define($configuration['configuration_key'], installer_check_installed_modules($configuration['configuration_key'], stripslashes($configuration['configuration_value'])));
  }

  // language
  require_once(DIR_FS_INSTALLER.'lang/'.$_SESSION['language'].'.php');
  require_once(DIR_FS_INSTALLER.'includes/update_sql.php');
 
  if (!isset($_SESSION['visited'])) $_SESSION['visited'] = array();
  
  // smarty
  $smarty = new Smarty();
  $smarty->setTemplateDir(__DIR__.'/templates')
         ->registerResource('file', new EvaledFileResource())
         ->setConfigDir(__DIR__.'/lang')
         ->SetCaching(0);

  if (isset($_GET['action'])
      && $_GET['action'] == 'request'
      )
  {
    $response = get_update_request(installer_api_request('modified/support/'.$_SESSION['language_code']));
    
    if ($response === false) {
      $messageStack->add_session('update', TEXT_AUTOUPDATER_SUPPORT_ALTERNATIVE);
    } else {
      $message_array = array(
        'PHP Version' => phpversion(),
        'Shop Domain' => HTTP_SERVER.DIR_WS_CATALOG,
        'Shop Version' => get_shop_version(),
        'Template' => CURRENT_TEMPLATE,
      );
    
      $message = '';
      foreach ($message_array as $k => $v) {
        $message .= $k . ': ' . xtc_db_prepare_input($v). "\n";
      }
  
      xtc_php_mail(EMAIL_SUPPORT_ADDRESS, 
                   EMAIL_SUPPORT_NAME, 
                   $response['address'], 
                   $response['name'], 
                   EMAIL_SUPPORT_FORWARDING_STRING, 
                   EMAIL_SUPPORT_REPLY_ADDRESS, 
                   EMAIL_SUPPORT_REPLY_ADDRESS_NAME, 
                   '', 
                   '', 
                   $response['templatesubject'].STORE_NAME, 
                   nl2br(encode_htmlspecialchars($message)), 
                   $message);
    
      if ($response['success'] != '') {
        $messageStack->add_session('update', $response['success'], 'success');
      }
    }

    $_SESSION['template_request'] = true;
    xtc_redirect(xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), '', $request_type));
  }

  $smarty->assign('LINK_DB_BACKUP', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=db_backup', $request_type));
  $smarty->assign('LINK_DB_RESTORE', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=db_restore', $request_type));
  $smarty->assign('LINK_DB_CONVERT', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=db_convert', $request_type));
  $smarty->assign('LINK_SQL_MANUELL', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=sql_manuell', $request_type));
  $smarty->assign('BUTTON_BACK', '<a href="'.xtc_href_link(DIR_WS_INSTALLER.'index.php', '', $request_type).'">'.BUTTON_BACK.'</a>');

  $smarty->assign('SITE', 'update');
  $smarty->assign('BUTTON_TEMPLATE_UPDATE', '<a target="_blank" href="https://www.modified-shop.org/wiki/Tutorial:_Template_eines_xt:Commerce_Shops_in_der_modified_eCommerce_Shopsoftware_weiter_verwenden">'.BUTTON_TEMPLATE_UPDATE.'</a>');
  $smarty->assign('BUTTON_REQUEST_UPDATE', '<a href="'.xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=request', $request_type).'">'.BUTTON_REQUEST_UPDATE.'</a>');
  
  $modulelist = array(
    array(
      'NAME' => TEXT_DELETE_FILES,
      'LINK' => xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=delete_files', $request_type),
      'BUTTON' => BUTTON_DELETE_FILES,
      'VISITED' => in_array('delete_files', $_SESSION['visited']),
    ),
    array(
      'NAME' => TEXT_UPDATE_CONFIG,
      'LINK' => xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=configure', $request_type),
      'BUTTON' => BUTTON_CONFIGURE,
      'VISITED' => in_array('configure', $_SESSION['visited']),
    ),
    array(
      'NAME' => TEXT_SQL_UPDATE,
      'LINK' => xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=sql_update', $request_type),
      'BUTTON' => BUTTON_SQL_UPDATE,
      'VISITED' => in_array('sql_update', $_SESSION['visited']),
    ),
    array(
      'NAME' => TEXT_UPDATE_SYSTEM,
      'LINK' => xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=system_updates', $request_type),
      'BUTTON' => BUTTON_SYSTEM_UPDATES,
      'VISITED' => in_array('system_updates', $_SESSION['visited']),
    ),
    array(
      'NAME' => TEXT_DB_UPDATE,
      'LINK' => xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=updatenow', $request_type),
      'BUTTON' => BUTTON_DB_UPDATE,
      'VISITED' => in_array('updatenow', $_SESSION['visited']),
    ),
  );
  $smarty->assign('modulelist', $modulelist);
    
  if (isset($_GET['action'])) {
    switch ($_GET['action']) {
      case 'system_updates':
        include(DIR_FS_INSTALLER.'includes/update_system.php');
        if (count($system_update_error) > 0) {
          // an earlier successful run in this session must not keep the step checked
          unset($_SESSION['visited']['system_updates']);
          $messageStack->add_session('update', sprintf(ERROR_UPDATE_SYSTEM_ORPHANS, implode(', ', $system_update_error)), 'error');
        } else {
          $_SESSION['visited']['system_updates'] = 'system_updates';
          $messageStack->add_session('update', TEXT_UPDATE_SYSTEM_SUCCESS, 'success');
        }
        xtc_redirect(xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), '', $request_type));
        break;
        
      case 'configure':
        include(DIR_FS_INSTALLER.'includes/update_configure.php');
        if ($error === true) {
          $messageStack->add_session('update', TEXT_CONFIGURE_ERROR, 'error');
        } else {
          $_SESSION['visited']['configure'] = 'configure';
          $messageStack->add_session('update', TEXT_CONFIGURE_SUCCESS, 'success');
        }
        xtc_redirect(xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), '', $request_type));
        break;

      case 'delete_files':
        // check for errors
        $error = false;
  
        // set all files to be deleted
        require_once('includes/delete_files.php');

        // set all directories to be deleted
        require_once('includes/delete_dirs.php');
  
        if ($error === true) {
          if (count($unlinked_files['error']['files']) > 0) {
            $output = '<ul>';
            foreach ($unlinked_files['error']['files'] as $files) {
              $output .= '<li>'.$files.'</li>';
            }
            $output .= '</ul>';
            $messageStack->add_session('update', TEXT_DELETE_FILES_ERROR.$output, 'error');
          }
          if (count($unlinked_files['error']['dir']) > 0) {
            $output = '<ul>';
            foreach ($unlinked_files['error']['dir'] as $dir) {
              $output .= '<li>'.$dir.'</li>';
            }
            $output .= '</ul>';
            $messageStack->add_session('update', TEXT_DELETE_DIR_ERROR.$output, 'error');
          }
        } else {
          $_SESSION['visited']['delete_files'] = 'delete_files';
          $messageStack->add_session('update', TEXT_DELETE_FILES_SUCCESS, 'success');
        }
        xtc_redirect(xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), '', $request_type));
        break;
    
      case 'sql_update':
      case 'sql_update_confirm':
      case 'sql_update_process':
        if ($_GET['action'] === 'sql_update_process') {
          echo json_encode(installer_process_sql_plan($_GET['sql_plan'] ?? null));
          exit();
        }

        $sql_pending = ($_SESSION['visited']['sql_update'] ?? '') === 'pending';
        $sql_plan = $_SESSION['installer_sql_update']['sql_plan'] ?? null;
        $sql_files_array = array();
        $sql_update_needed = false;
        if (!$sql_pending) {
          $dbversion = get_database_version_installer();
          $sql_update_needed = installer_sql_update_needed($dbversion['plain']);
          if ($sql_update_needed === null) {
            $messageStack->add('update', ERROR_SQL_UPDATE_DATABASE_VERSION, 'error');
          } else {
            $sql_files_array = get_update_sql_files($dbversion['plain']);
            // a database that needs an update without a complete file chain is no finished update
            if (count($sql_files_array) < 1 && $sql_update_needed) {
              $messageStack->add('update', ERROR_SQL_UPDATE_NO_FILE, 'error');
            }
          }
        } elseif ($sql_plan === null) {
          $messageStack->add('update', ERROR_SQL_UPDATE_QUEUE_READ, 'error');
        }

        // form
        $smarty->assign('FORM_ACTION', xtc_draw_form('sql_update', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=sql_update_confirm', $request_type), 'post').xtc_draw_hidden_field('action', 'processnow').xtc_draw_hidden_field(xtc_session_name(), xtc_session_id()));
        $smarty->assign('BUTTON_SUBMIT', '<button type="submit">'.BUTTON_SUBMIT.'</button>');
        $smarty->assign('BUTTON_BACK', '<a href="'.xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), '', $request_type).'">'.BUTTON_BACK.'</a>');
        $smarty->assign('FORM_END', '</form>');

        // with an unknown database state the version error above is the answer
        if (!$sql_pending && $sql_update_needed !== null && ($_POST['action'] ?? '') === 'processnow') {
          if (empty($sql_files_array) || !isset($_POST['sql_files']) || $_POST['sql_files'] !== $sql_files_array) {
            $messageStack->add_session('update', ERROR_SQL_UPDATE_NO_FILE, 'error');
            xtc_redirect(xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=sql_update&installer_token='.installer_token(), $request_type));
          }
          $sql_error = installer_prepare_sql_plan(installer_load_update_sql($sql_files_array));
          $sql_pending = $sql_error === null;
          $sql_plan = $sql_pending ? $_SESSION['installer_sql_update']['sql_plan'] : null;
          if (!$sql_pending) {
            $messageStack->add('update', $sql_error, 'error');
          }
        }

        if ($sql_pending && $sql_plan !== null) {
          $javascript = '
          <script type="text/javascript">
            var debug = true;
            var button_back = \'<a href="'.xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), '', $request_type).'">'.BUTTON_BACK.'</a>\';
            var ajax_url = \''.xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=sql_update_process&sql_plan='.$sql_plan, $request_type).'\';
            var maxReloads = '.UPDATE_MAX_RELOADS.';
          </script>
          ';

          ob_start();
          $process = 'sql_update';
          require(DIR_FS_INSTALLER.'templates/javascript/jquery.database.js.php');
          $javascript .= ob_get_contents();
          ob_end_clean();
          $smarty->assign('JAVASCRIPT', $javascript);

          $smarty->assign('PROCESSING', 'db_update');
          $smarty->clear_assign('BUTTON_SUBMIT');
          $smarty->clear_assign('BUTTON_BACK');
        }
        
        $sql_data_array = array();
        if (count($sql_files_array) > 0) {
          foreach ($sql_files_array as $file) {
            $sql_data_array[] = array(
              'NAME' => $file,
              'CHECKBOX' => xtc_draw_hidden_field('sql_files[]', $file),
            );
          }
          $smarty->assign('sql_data_array', $sql_data_array);
        } else {
          $smarty->clear_assign('BUTTON_SUBMIT');   
        }
        $smarty->assign('UPDATE_ACTION', 'sql_update');
        break;
        
      case 'sql_manuell':
      case 'sql_manuell_confirm':
        if ($_GET['action'] == 'sql_manuell_confirm') {
          if (isset($_POST['sql']) && $_POST['sql'] != '') {
            $sql_data_array = sql_update($_POST['sql'], true);
            if (count($sql_data_array) > 0) {
              foreach ($sql_data_array as $index => $sql) {
                if (execute_sql($sql) === false) {
                  $log_filename = installer_log('FAILED SQL (manual statement '.($index + 1).')');
                  $messageStack->add_session('update', sprintf(ERROR_SQL_UPDATE_FAILED, $log_filename), 'error');
                  break;
                }
              }
            }
          }
          xtc_redirect(xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=sql_manuell&installer_token='.installer_token(), $request_type));
        }
        $smarty->assign('UPDATE_ACTION', 'sql_manuell');
        $smarty->assign('SQL_MANUELL', xtc_draw_textarea_field('sql', 'soft', '60', '5'));

        // form
        $smarty->assign('FORM_ACTION', xtc_draw_form('sql_manuell', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=sql_manuell_confirm', $request_type), 'post').xtc_draw_hidden_field(xtc_session_name(), xtc_session_id()));
        $smarty->assign('BUTTON_SUBMIT', '<button type="submit">'.BUTTON_SUBMIT.'</button>');
        $smarty->assign('BUTTON_BACK', '<a href="'.xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), '', $request_type).'">'.BUTTON_BACK.'</a>');
        $smarty->assign('FORM_END', '</form>');
        break;
      
      case 'db_update':
      case 'doupdate':
      case 'updatenow':
        // form
        $smarty->assign('BUTTON_BACK', '<a href="'.xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), '', $request_type).'">'.BUTTON_BACK.'</a>');

        $smarty->assign('UPDATE_ACTION', 'db_update');
        if ((isset($_GET['action']) && $_GET['action'] == 'updatenow') 
            || (isset($_GET['action']) && $_GET['action'] == 'doupdate')
            )
        {
          $action = (isset($_GET['action']) ? $_GET['action'] : '');

          include(DIR_FS_INSTALLER.'includes/update_action.php');
          
          $javascript = '
          <script type="text/javascript">
            var debug = true;
            var button_back = \'<a href="'.xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), '', $request_type).'">'.BUTTON_BACK.'</a>\';
            var ajax_url = \''.xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=doupdate', $request_type).'\';
            var maxReloads = '.UPDATE_MAX_RELOADS.';
          </script>
          ';

          ob_start();
          $process = 'update';
          require(DIR_FS_INSTALLER.'templates/javascript/jquery.database.js.php');
          $javascript .= ob_get_contents();
          ob_end_clean();
          $smarty->assign('JAVASCRIPT', $javascript);

          $smarty->assign('PROCESSING', 'db_update');
          $smarty->clear_assign('BUTTON_BACK');
          $_SESSION['visited']['updatenow'] = 'updatenow';
        }
        break;
        
      case 'db_backup':
      case 'readdb':        
        // form
        $smarty->assign('FORM_ACTION', xtc_draw_form('db_backup', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=db_backup', $request_type), 'post', 'name="db_backup"').xtc_draw_hidden_field('action', 'backupnow').xtc_draw_hidden_field(xtc_session_name(), xtc_session_id()));
        $smarty->assign('BUTTON_SUBMIT', '<button type="submit">'.BUTTON_SUBMIT.'</button>');
        $smarty->assign('BUTTON_BACK', '<a href="'.xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), '', $request_type).'">'.BUTTON_BACK.'</a>');
        $smarty->assign('FORM_END', '</form>');
        
        $smarty->assign('INPUT_COMPRESS_GZIP', xtc_draw_radio_field('compress', 'gzip', (function_exists('gzopen')), 'id="compress_gzip"'));
        $smarty->assign('INPUT_COMPRESS_RAW', xtc_draw_radio_field('compress', 'no', (!function_exists('gzopen')), 'id="compress_raw"'));        
        $smarty->assign('INPUT_REMOVE_COLLATE', xtc_draw_checkbox_field('remove_collate', 'yes', false, 'id="remove_collate"'));
        $smarty->assign('INPUT_REMOVE_ENGINE', xtc_draw_checkbox_field('remove_engine', 'yes', false, 'id="remove_engine"'));
        $smarty->assign('INPUT_COMPLETE_INSERTS', xtc_draw_checkbox_field('complete_inserts', 'yes', true, 'id="complete_inserts"'));
        $smarty->assign('INPUT_SINGLE_FILES', xtc_draw_checkbox_field('single_files', 'yes', true, 'id="single_files"'));

        $type_array = array();
        $type_array[] = array('id' => 'all', 'text' => TEXT_DB_BACKUP_ALL);
        $type_array[] = array('id' => 'custom', 'text' => TEXT_DB_BACKUP_CUSTOM);
        $smarty->assign('INPUT_BACKUP_TYPE', xtc_draw_pull_down_menu('backup_type', $type_array, 'all', 'id="backup_type"'));
                              
        $tables_data = array();
        $tables_data[] = array(
          'CHECKBOX' => xtc_draw_checkbox_field('backup_all_tables', 'on', false, 'id="backup_all_tables"'),
          'TABLE' => TEXT_DB_SELECT_ALL,
          'ID' => 'backup_all_tables'
        );
        $tables_query = xtc_db_query("SHOW TABLES FROM `".DB_DATABASE."`");
        while ($tables = xtc_db_fetch_array($tables_query)) {
          $tables_data[] = array(
            'CHECKBOX' => xtc_draw_checkbox_field('backup_tables[]', $tables['Tables_in_'.DB_DATABASE], false, 'id="'.$tables['Tables_in_'.DB_DATABASE].'"'),
            'TABLE' => $tables['Tables_in_'.DB_DATABASE],
            'ID' => $tables['Tables_in_'.DB_DATABASE],
          );
        }
        $smarty->assign('BACKUP_TABLES_ARRAY', $tables_data);

        $utf8_query = xtc_db_query("SHOW TABLE STATUS WHERE Name='customers'");
        $utf8_array = xtc_db_fetch_array($utf8_query);
        $check_utf8 = (strpos($utf8_array['Collation'], 'utf8') === false ? false : true);
        
        if (!$check_utf8) {
          $smarty->assign('INPUT_UFT8_CONVERT', xtc_draw_checkbox_field('utf8-convert', 'yes', false, 'id="utf8-convert"'));
        }

        $smarty->assign('UPDATE_ACTION', 'db_backup');
        if ((isset($_POST['action']) && $_POST['action'] == 'backupnow') 
            || (isset($_GET['action']) && $_GET['action'] == 'readdb')
            )
        {
          define('_VALID_XTC', true);
          $action = (isset($_GET['action']) ? $_GET['action'] : '');
          if (isset($_POST['action']) && $_POST['action'] == 'backupnow') {
            $action = 'backupnow';
          }

          include (DIR_FS_CATALOG.DIR_ADMIN.'includes/functions/db_functions.php');
          include (DIR_FS_CATALOG.DIR_ADMIN.'includes/db_actions.php');
          
          $javascript = '
          <script type="text/javascript">
            var debug = true;
            var button_back = \'<a href="'.xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), '', $request_type).'">'.BUTTON_BACK.'</a>\';
            var ajax_url = \''.xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=readdb', $request_type).'\';
            var maxReloads = '.MAX_RELOADS.';
          </script>
          ';

          ob_start();
          $process = 'backup';
          require(DIR_FS_INSTALLER.'templates/javascript/jquery.database.js.php');
          $javascript .= ob_get_contents();
          ob_end_clean();
          $smarty->assign('JAVASCRIPT', $javascript);
          
          $smarty->assign('PROCESSING', 'db_backup');
          $smarty->clear_assign('BUTTON_SUBMIT');
          $smarty->clear_assign('BUTTON_BACK');
        }
        break;

      case 'db_restore':
      case 'restoredb':
        // form
        $smarty->assign('FORM_ACTION', xtc_draw_form('db_backup', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=db_restore', $request_type), 'post', 'name="db_backup"').xtc_draw_hidden_field('action', 'restorenow').xtc_draw_hidden_field(xtc_session_name(), xtc_session_id()));
        $smarty->assign('BUTTON_SUBMIT', '<button type="submit">'.BUTTON_SUBMIT.'</button>');
        $smarty->assign('BUTTON_BACK', '<a href="'.xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), '', $request_type).'">'.BUTTON_BACK.'</a>');
        $smarty->assign('FORM_END', '</form>');

        defined('_VALID_XTC') or define('_VALID_XTC', true);
        include_once (DIR_FS_CATALOG.DIR_ADMIN.'includes/functions/db_functions.php');
        // an installer that is newer than the files of the shop has the checks of the entries only after the update
        $backup_checks = function_exists('backup_entry_stat');

        $sql_data_array = array();
        $sql_files_array = array();
        $dir = opendir(DIR_FS_BACKUP);
        while($file = readdir($dir)) {
          if ($backup_checks === true) {
            // only a file or folder of the backup directory itself is offered, as on the backup page of the administration
            $entry_stat = backup_entry_stat($file);
            if ($entry_stat === false || (!$entry_stat['is_file'] && !$entry_stat['is_dir'])) {
              continue;
            }
            $backup_file = ($entry_stat['is_file'] && (substr($file, -4) == '.sql' || substr($file, -3) == '.gz'));
          } else {
            $backup_file = (is_file($file) && strpos($file, '.sql') !== false || strpos($file, '.gz') !== false);
          }
          if ($backup_file) {
            $sql_files_array[] = $file;
          } else {
            $schema = check_schema($file);
            if ($schema != '') {
              $sql_files_array[] = $file;
            }
          }
        }
        rsort($sql_files_array);
        
        foreach ($sql_files_array as $file) {
          if ($backup_checks === true) {
            $entry_stat = backup_entry_stat($file);
            if ($entry_stat === false) {
              continue;
            }
            $mtime = $entry_stat['mtime'];
          } else {
            $mtime = filemtime(DIR_FS_BACKUP.$file);
          }
          $sql_data_array[] = array(
            'NAME' => $file,
            'MTIME' => $mtime,
            'SIZE' => calculate_filesize($file).' bytes',
            'DATE' => date('Y-m-d H:i:s', $mtime),
            'CHECKBOX' => xtc_draw_radio_field('restore_file', $file, false, 'id="'.$file.'"'),
          );
        }
           
        $smarty->assign('UPDATE_ACTION', 'db_restore');
        $smarty->assign('sql_data_array', $sql_data_array);
        
        if ((isset($_POST['action']) && $_POST['action'] == 'restorenow' && isset($_POST['restore_file'])) 
            || (isset($_GET['action']) && $_GET['action'] == 'restoredb')
            )
        {
          $action = (isset($_GET['action']) ? $_GET['action'] : '');
          if (isset($_POST['action']) && $_POST['action'] == 'restorenow') {
            unset($_SESSION['restore']);
            $action = 'restorenow';
            $_GET['file'] = $_POST['restore_file'];
          } elseif (isset($_SESSION['dump']) && isset($_SESSION['dump']['file'])) {
            $_GET['file'] = basename($_SESSION['dump']['file']);
          }
          
          if (!isset($_SESSION['restore'])) {
            $utf8_query = xtc_db_query("SHOW TABLE STATUS WHERE Name='customers'");
            $utf8_array = xtc_db_fetch_array($utf8_query);
            $check_utf8 = (strpos($utf8_array['Collation'], 'utf8') === false ? false : true);
  
            $restore['restore_dir'] = '';
            $file_array = array('readable' => false);
            if ($backup_checks === true) {
              $entry_stat = backup_entry_stat(isset($_GET['file']) ? $_GET['file'] : '');
              if ($entry_stat !== false && $entry_stat['is_dir']) {
                $restore['restore_dir'] = $_GET['file'];
                $schema = check_schema($_GET['file']);
                if ($schema != '') {
                  $file_array = getBackupData($schema, $_GET['file'].'/');
                }
              } elseif ($entry_stat !== false && $entry_stat['is_file']) {
                $file_array = getBackupData($_GET['file']);
              }

              // the conversion is decided by what the backup says about itself: one that cannot be read is not restored
              if ($file_array['readable'] !== true) {
                if ($action == 'restoredb') {
                  // a step without a running restore, as before
                  die('Direct Access to this location is not allowed.');
                }
                $messageStack->add_session('update', TEXT_DB_RESTORE_FILE_ERROR, 'error');
                xtc_redirect(xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=db_restore&installer_token='.installer_token(), $request_type));
              }
            } elseif (isset($_GET['file']) && is_dir(DIR_FS_BACKUP.$_GET['file'])) {
              $restore['restore_dir'] = $_GET['file'];
              $schema = check_schema($_GET['file']);
              if ($schema != '') {
                $file_array = getBackupData($schema, $_GET['file'].'/');
              }
            } elseif (isset($_GET['file'])) {
              $file_array = getBackupData($_GET['file']);
            }
  
            if (!$check_utf8 && isset($file_array['charset']) && $file_array['charset'] == 'utf8') {
              $_POST['utf8-convert'] = 'yes';
            }
            
            // only a backup folder has files to choose from: for a single file the restore would take every file of the directory
            if ($restore['restore_dir'] != '') {
              $_POST['restore_type'] = 'all';
              $_POST['restore_dir'] = $restore['restore_dir'];
            }
          } else {
            $_GET['file'] = $_SESSION['restore']['restore_file'];
          }

          // Replace the previous database's update state when the restore starts importing. Older shop files also import a linked backup.
          if ($action === 'restoredb' && ($_SESSION['restore']['aufruf'] ?? null) === 0
              && isset($_SESSION['restore']['file']) && is_file($_SESSION['restore']['file'])
              && is_readable($_SESSION['restore']['file'])) {
            installer_discard_sql_plan();
            unset($_SESSION['db_update']);
            // the accounts come back during the restore, the next steps would ask for the sign-in
            $_SESSION['auth'] = true;
          }

          include (DIR_FS_CATALOG.DIR_ADMIN.'includes/db_actions.php');
          
          $javascript = '
          <script type="text/javascript">
            var debug = true;
            var button_back = \'<a href="'.xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), '', $request_type).'">'.BUTTON_BACK.'</a>\';
            var ajax_url = \''.xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=restoredb', $request_type).'\';
            var maxReloads = '.MAX_RELOADS.';
          </script>
          ';

          ob_start();
          $process = 'restore';
          require(DIR_FS_INSTALLER.'templates/javascript/jquery.database.js.php');
          $javascript .= ob_get_contents();
          ob_end_clean();
          $smarty->assign('JAVASCRIPT', $javascript);
          
          $smarty->assign('PROCESSING', 'db_restore');
          $smarty->clear_assign('BUTTON_SUBMIT');
          $smarty->clear_assign('BUTTON_BACK');
        }
        break;

      case 'db_convert':
      case 'convertdb':        
        // form
        $smarty->assign('FORM_ACTION', xtc_draw_form('db_convert', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=db_convert', $request_type), 'post', 'name="db_convert"').xtc_draw_hidden_field('action', 'convertnow').xtc_draw_hidden_field(xtc_session_name(), xtc_session_id()));
        $smarty->assign('BUTTON_SUBMIT', '<button type="submit">'.BUTTON_SUBMIT.'</button>');
        $smarty->assign('BUTTON_BACK', '<a href="'.xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), '', $request_type).'">'.BUTTON_BACK.'</a>');
        $smarty->assign('FORM_END', '</form>');
        
        // database 
        $default_query = xtc_db_query("SELECT @@character_set_database as dbcharset");
        $default = xtc_db_fetch_array($default_query);

        $db_engine_array = array(
          array('id' => 'MyISAM', 'text' => 'MyISAM'),
          array('id' => 'InnoDB', 'text' => 'InnoDB'),
        );
        
        $db_charset = 'latin1';
        $db_engine = 'MyISAM';
        
        $db_charset_array = array(
          array('id' => 'latin1', 'text' => 'ISO-8859-15'),
        );
        $check_query = xtc_db_query("SHOW COLLATION WHERE CHARSET = 'utf8mb4'");
        if (xtc_db_num_rows($check_query) > 0) {
          array_unshift($db_charset_array, array('id' => 'utf8mb4', 'text' => 'UTF-8 MB4'));
          if ($default['dbcharset'] == 'utf8mb4') {
            $db_charset = 'utf8mb4';
            $db_engine = 'InnoDB';
          }
        }
        $check_query = xtc_db_query("SHOW COLLATION WHERE CHARSET IN (".get_charset_in_list('utf8').")");
        if (xtc_db_num_rows($check_query) > 0) {
          array_unshift($db_charset_array, array('id' => 'utf8', 'text' => 'UTF-8'));
          if (in_array($default['dbcharset'], get_charset_names('utf8'))) {
            $db_charset = 'utf8';
          }
        }
        
        $smarty->assign('INPUT_DB_CHARSET', xtc_draw_pull_down_menuNote(array ('name' => 'db_charset'), $db_charset_array, $db_charset));
        $smarty->assign('INPUT_DB_ENGINE', xtc_draw_pull_down_menuNote(array ('name' => 'db_engine'), $db_engine_array, $db_engine));
        
        $javascriptdbcheck = '
        <script type="text/javascript">
          $(document).ready(function(){	
            $("select[name=\"db_charset\"]").on("change", function(){
              if ($(this).val() == "utf8mb4") {
                $("select[name=\"db_engine\"]").val("InnoDB");
              }
            });
            $("select[name=\"db_engine\"]").on("change", function(){
              if ($(this).val() == "MyISAM"
                  && $("select[name=\"db_charset\"]").val() == "utf8mb4"
                  )
              {
                $("select[name=\"db_charset\"] option").each(function(i){
                  if ($(this).val() != "utf8mb4") {
                    $("select[name=\"db_charset\"]").val($(this).val());
                    return false;
                  }
                });
              }
            });
          });
        </script>
        ';
        $smarty->assign('JAVASCRIPTDBCHECK', $javascriptdbcheck);

        $smarty->assign('UPDATE_ACTION', 'db_convert');
        // both values go into configure.php and into the statements: only those the form offers,
        // with anything else nothing is written or started and the form is shown again
        $convert_now = (isset($_POST['action']) && $_POST['action'] == 'convertnow');
        $convert_values = ($convert_now === true
                           && isset($_POST['db_charset'])
                           && in_array($_POST['db_charset'], array('latin1', 'utf8', 'utf8mb4'), true)
                           && isset($_POST['db_engine'])
                           && in_array($_POST['db_engine'], array('MyISAM', 'InnoDB'), true)
                           // as in the form and in the installation: utf8mb4 needs InnoDB
                           && ($_POST['db_charset'] != 'utf8mb4' || $_POST['db_engine'] == 'InnoDB')
                           );
        if ($convert_values === true
            || ($convert_now === false && isset($_GET['action']) && $_GET['action'] == 'convertdb')
            )
        {
          define('_VALID_XTC', true);
          $action = (isset($_GET['action']) ? $_GET['action'] : '');
          if ($convert_values === true) {
            $action = 'convertnow';

            $new_db_charset = $_POST['db_charset'];
            $new_db_engine = $_POST['db_engine'];
            include(DIR_FS_INSTALLER.'includes/update_configure.php');             
          }

          include (DIR_FS_CATALOG.DIR_ADMIN.'includes/functions/db_functions.php');
          include (DIR_FS_CATALOG.DIR_ADMIN.'includes/db_actions.php');
          
          $javascript = '
          <script type="text/javascript">
            var debug = true;
            var button_back = \'<a href="'.xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), '', $request_type).'">'.BUTTON_BACK.'</a>\';
            var ajax_url = \''.xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=convertdb', $request_type).'\';
            var maxReloads = '.MAX_RELOADS.';
          </script>
          ';

          ob_start();
          $process = 'convert';
          require(DIR_FS_INSTALLER.'templates/javascript/jquery.database.js.php');
          $javascript .= ob_get_contents();
          ob_end_clean();
          $smarty->assign('JAVASCRIPT', $javascript);
          
          $smarty->assign('PROCESSING', 'db_convert');
          $smarty->clear_assign('BUTTON_SUBMIT');
          $smarty->clear_assign('BUTTON_BACK');
        }
        break;
    }
  }

  $javascriptcheck = '
  <script type="text/javascript">
    $(document).ready(function(){	
      $(".ActionLink").show();	
    });
  </script>
  ';
  $smarty->assign('JAVASCRIPTCHECK', $javascriptcheck);
  
  // checks  
  require_once('includes/checks.php');
  if ($error === true) {
    $smarty->clear_assign('LINK_SQL_MANUELL');
  }
  // a warning of its own, as an error it would hide the result of the update steps
  if (isset($db_server_version) && $db_server_version['valid'] === false) {
    $messageStack->add('update', sprintf(WARNING_DATABASE_VERSION_OLD, $db_server_version['name'], $db_server_version['version'], $db_server_version['name'], $db_server_version['min']), 'warning');
  }
  
  if ($messageStack->size('update') > 0) {
    $smarty->assign('error_message', $messageStack->output('update'));
  }
  if ($messageStack->size('update', 'warning') > 0) {
    $smarty->assign('warning_message', $messageStack->output('update', 'warning'));
  }
  if ($messageStack->size('update', 'success') > 0) {
    $smarty->assign('success_message', $messageStack->output('update', 'success'));
  }

  $smarty->assign('language', $_SESSION['language']);
  $module_content = $smarty->fetch('update.html');

  require ('includes/header.php');
  $smarty->assign('module_content', $module_content);
  $smarty->assign('logo', xtc_href_link(DIR_WS_INSTALLER.'images/logo_head.png', '', $request_type));

  if (!defined('RM')) {
    $smarty->load_filter('output', 'note');
  }
  $smarty->display('index.html');
  require_once ('includes/application_bottom.php');