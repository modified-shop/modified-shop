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
  require_once (DIR_FS_INC.'xtc_random_name.inc.php');
  require_once (DIR_FS_INC.'xtc_unlink_temp_dir.inc.php');
  require_once (DIR_FS_INC.'readfile_chunked.inc.php');
  require_once (DIR_FS_INC.'xtc_get_shop_conf.inc.php'); 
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

  $sql_pending = ($_SESSION['visited']['sql_update'] ?? '') === 'pending';
  // a plan of the manual update runs at step 5 after the steps before it
  $sql_resume = $sql_pending && ($_SESSION['visited']['sql_update_origin'] ?? '') === 'autoupdate';
  $smarty->assign('BUTTON_DB_BACKUP', '<a href="'.xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=db_backup', $request_type).'" class="ActionLink" style="display:none">'.BUTTON_DB_BACKUP.'</a>');
  
  $smarty->assign('AUTOUPDATE', true);
  $smarty->assign('BUTTON_BACK', '<a href="'.xtc_href_link(DIR_WS_INSTALLER, 'action=shop', $request_type).'">'.BUTTON_SHOP.'</a>');
  if (!isset($_SESSION['template_request'])) {
    $start_action = 'uaction=update'.($sql_resume ? '&step=5' : '');
    $smarty->assign('FORM_ACTION', xtc_draw_form('autoupdate', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), $start_action, $request_type), 'post', 'name="db_backup"').xtc_draw_hidden_field(xtc_session_name(), xtc_session_id()));
    $smarty->assign('BUTTON_SUBMIT', '<button type="submit">'.($sql_resume ? BUTTON_UPDATE_CONTINUE : BUTTON_UPDATE).'</button>');
    $smarty->assign('FORM_END', '</form>');
  }

  $smarty->assign('LINK_DB_BACKUP', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=db_backup', $request_type));
  $smarty->assign('LINK_DB_RESTORE', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=db_restore', $request_type));
  $smarty->assign('LINK_DB_CONVERT', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=db_convert', $request_type));
  
  $smarty->assign('SITE', 'autoupdate');
  $smarty->assign('BUTTON_TEMPLATE_UPDATE', '<a target="_blank" href="https://www.modified-shop.org/wiki/Tutorial:_Template_eines_xt:Commerce_Shops_in_der_modified_eCommerce_Shopsoftware_weiter_verwenden">'.BUTTON_TEMPLATE_UPDATE.'</a>');
  $smarty->assign('BUTTON_REQUEST_UPDATE', '<a href="'.xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=request', $request_type).'">'.BUTTON_REQUEST_UPDATE.'</a>');
  
  $modulelist = array(
    array(
      'NAME' => TEXT_CHECK_UPDATE,
      'LINK' => 'javascript:void(0)',
      'BUTTON' => '<i class="fas fa-check"></i>',
      'VISITED' => false,
    ),
    array(
      'NAME' => TEXT_DO_UPDATE,
      'LINK' => 'javascript:void(0)',
      'BUTTON' => '<i class="fas fa-check"></i>',
      'VISITED' => false,
    ),
    array(
      'NAME' => TEXT_DELETE_FILES,
      'LINK' => 'javascript:void(0)',
      'BUTTON' => '<i class="fas fa-check"></i>',
      'VISITED' => false,
    ),
    array(
      'NAME' => TEXT_UPDATE_CONFIG,
      'LINK' => 'javascript:void(0)',
      'BUTTON' => '<i class="fas fa-check"></i>',
      'VISITED' => false,
    ),
    array(
      'NAME' => TEXT_SQL_UPDATE,
      'LINK' => 'javascript:void(0)',
      'BUTTON' => '<i class="fas fa-check"></i>',
      'VISITED' => false,
    ),
    array(
      'NAME' => TEXT_UPDATE_SYSTEM,
      'LINK' => 'javascript:void(0)',
      'BUTTON' => '<i class="fas fa-check"></i>',
      'VISITED' => false,
    ),
    array(
      'NAME' => TEXT_DB_UPDATE,
      'LINK' => 'javascript:void(0)',
      'BUTTON' => '<i class="fas fa-check"></i>',
      'VISITED' => false,
    ),
  );
  
  if (!isset($unlinked_files)) {
    $unlinked_files = array(
      'error' => array(
        'files' => array(),
        'dir' => array(),
      ),
      'success' => array(
        'files' => array(),
        'dir' => array(),
      ),
    );
  }

  if (isset($_GET['uaction'])) {
    $step = isset($_GET['step']) ? $_GET['step'] : 1;
    
    $smarty->clear_assign('LINK_DB_BACKUP');
    $smarty->clear_assign('LINK_DB_RESTORE');
    $smarty->clear_assign('LINK_SQL_MANUELL');
    $smarty->clear_assign('BUTTON_SUBMIT');
    $smarty->clear_assign('BUTTON_BACK');
    
    if (!isset($_SESSION['offline'])) {
      $_SESSION['offline'] = 1;
      // the setting itself: an admin or an allowed customer sees an offline shop online
      $shop_is_offline = (xtc_get_shop_conf('SHOP_OFFLINE') == 'checked');
      if (!$shop_is_offline) {
        $_SESSION['offline'] = 2;
        xtc_db_query("UPDATE shop_configuration
                         SET configuration_value = 'checked' 
                       WHERE configuration_key = 'SHOP_OFFLINE'");
      }
    }
    
    switch ($step) {
      case '1':
        // check for errors
        $error = false;

        // check requirements
        require_once('includes/check_requirements.php');
        
        // check permissions
        require_once('includes/check_permissions.php');
        
        // check versions
        $integrity_error = false;
        $shopversion = get_shop_version();
        $dbversion = get_database_version_installer();
        $_SESSION['dbversion'] = $dbversion['plain'];
        
        $requirement_array[] = array(
          'name' => 'DB VERSION',
          'version' => $dbversion['plain'],
          'version_min' => '',
          'version_max' => '',
          'status' => ($dbversion['plain'] == $shopversion)
        );
        
        $requirement_array[] = array(
          'name' => 'SHOP VERSION',
          'version' => $shopversion,
          'version_min' => '',
          'version_max' => '',
          'status' => ($dbversion['plain'] == $shopversion)
        );  

        if ($dbversion['plain'] != $shopversion) {   
          $integrity_error = true;
        }
        
        // check integrity; without usable checksums of the service no changed file is found and backed up, so an answer with an entry that is no checksum, e.g. an error, counts as missing
        $checksum_missing = (count(get_checksum_version()) < 1);
        foreach (get_checksum_version() as $checksum_file => $checksum_data) {
          if (substr($checksum_file, 0, 1) != '/' || !is_array($checksum_data) || !isset($checksum_data['checkSum']) || !is_string($checksum_data['checkSum']) || $checksum_data['checkSum'] == '') {
            $checksum_missing = true;
            break;
          }
        }
        $checksum_array = array();
        if ($checksum_missing === true) {
          $error = true;
          $messageStack->add('update', ERROR_CHECKSUM_VERSION);
          if (isset($_SESSION['offline']) && $_SESSION['offline'] == 2) {
            // only the regular end of the update switches the shop on again
            $messageStack->add('update', sprintf(ERROR_CHECKSUM_VERSION_OFFLINE, xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'uaction=update', $request_type)));
          }
        } else {
          $checksum_array = get_integrity();
        }
        if (count($checksum_array) > 0) {
          $integrity_error = true;
          $backup_content = create_backup($checksum_array);
          if ($backup_content === false) {
            $error = true;
            $messageStack->add('update', ERROR_BACKUP_DIFF);
          }
        }
        $requirement_array[] = array(
          'name' => 'FILE INTEGRITY',
          'version' => '',
          'version_min' => '',
          'version_max' => '',
          'status' => (count($checksum_array) == 0 && $checksum_missing === false)
        );
        
        if ($error === true || $integrity_error === true) {
          $smarty->assign('LINK_DB_BACKUP', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=db_backup', $request_type));
          $smarty->assign('LINK_DB_RESTORE', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=db_restore', $request_type));
        
          // list only failed and unknown requirements
          foreach ($requirement_array as $k => $requirement) {
            if ($requirement['status'] === true) {
              unset($requirement_array[$k]);
            }
          }

          $smarty->assign('REQUIREMENT_ARRAY', $requirement_array);
          $smarty->assign('PERMISSION_ARRAY', $permission_array);
          $smarty->clear_assign('FORM_ACTION');
          
          if ($error === false
              && isset($backup_content)
              && is_array($backup_content)
              )
          {
            $smarty->assign('backup_content', $backup_content);
          }
          
          $smarty->assign('language', $_SESSION['language']);
          $smarty->assign('UPDATE_ERROR', $smarty->fetch('error.html'));
          $smarty->clear_assign('error_message');
          
          if ($error !== true && $integrity_error === true && !isset($_SESSION['template_request'])) {
            $messageStack->add('update', sprintf(ERROR_FILE_INTEGRITY, count($checksum_array)));
            $smarty->assign('FORM_ACTION', xtc_draw_form('autoupdate', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'uaction=update&step=2', $request_type), 'post', 'name="db_backup"').xtc_draw_hidden_field(xtc_session_name(), xtc_session_id()));
            $smarty->assign('BUTTON_SUBMIT', '<button type="submit">'.BUTTON_UPDATE_CONTINUE.'</button>');
          }
          if ($error === true) {
            $messageStack->add('update', ERROR_AUTOUPDATE);
          }
          $smarty->assign('BUTTON_BACK', '<a href="'.xtc_href_link(DIR_WS_INSTALLER, 'action=shop', $request_type).'">'.BUTTON_SHOP.'</a>');
          $modulelist[$step - 1]['BUTTON'] = '<i class="fas fa-exclamation-triangle"></i>';
        } elseif (isset($db_server_version) && $db_server_version['valid'] === false) {
          // the notice on the database server needs a click, the form below goes on by itself
          $smarty->assign('FORM_ACTION', xtc_draw_form('autoupdate', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'uaction=update&step=2', $request_type), 'post', 'name="db_backup"').xtc_draw_hidden_field(xtc_session_name(), xtc_session_id()));
          $smarty->assign('BUTTON_SUBMIT', '<button type="submit">'.BUTTON_UPDATE_CONTINUE.'</button>');
          $modulelist[$step - 1]['BUTTON'] = '<i class="fas fa-exclamation-triangle"></i>';
        } else {
          $smarty->assign('FORM_ACTION', xtc_draw_form('autoupdateprocess', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'uaction=update&step=2', $request_type), 'post', 'name="db_backup"').xtc_draw_hidden_field(xtc_session_name(), xtc_session_id()));
          $modulelist[$step - 1]['BUTTON'] = '<i class="fas fa-clock fa-spin"></i>';
        }
        break;

      case '2':
        $update = update_shop();
        if ($update == false) {
          $smarty->assign('BUTTON_BACK', '<a href="'.xtc_href_link(DIR_WS_INSTALLER, 'action=shop', $request_type).'">'.BUTTON_SHOP.'</a>');
          $modulelist[$step - 1]['BUTTON'] = '<i class="fas fa-exclamation-triangle"></i>';
        } else {
          $smarty->assign('FORM_ACTION', xtc_draw_form('autoupdateprocess', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'uaction=update&step=3', $request_type), 'post', 'name="db_backup"').xtc_draw_hidden_field(xtc_session_name(), xtc_session_id()));
          $modulelist[$step - 1]['BUTTON'] = '<i class="fas fa-clock fa-spin"></i>';
        }
        break;

      case '3':
        $error = false;
        require_once('includes/delete_files.php');
        require_once('includes/delete_dirs.php');
        
        if ($error == true) {
          $smarty->assign('BUTTON_BACK', '<a href="'.xtc_href_link(DIR_WS_INSTALLER, 'action=shop', $request_type).'">'.BUTTON_SHOP.'</a>');
          $modulelist[$step - 1]['BUTTON'] = '<i class="fas fa-exclamation-triangle"></i>';
        } else {
          $smarty->assign('FORM_ACTION', xtc_draw_form('autoupdateprocess', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'uaction=update&step=4', $request_type), 'post', 'name="db_backup"').xtc_draw_hidden_field(xtc_session_name(), xtc_session_id()));
          $modulelist[$step - 1]['BUTTON'] = '<i class="fas fa-clock fa-spin"></i>';
        }
        break;

      case '4':
        include(DIR_FS_INSTALLER.'includes/update_configure.php');

        if ($error == true) {
          $smarty->assign('BUTTON_BACK', '<a href="'.xtc_href_link(DIR_WS_INSTALLER, 'action=shop', $request_type).'">'.BUTTON_SHOP.'</a>');
          $modulelist[$step - 1]['BUTTON'] = '<i class="fas fa-exclamation-triangle"></i>';
        } else {
          $smarty->assign('FORM_ACTION', xtc_draw_form('autoupdateprocess', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=processnow&uaction=update&step=5', $request_type), 'post', 'name="db_backup"').xtc_draw_hidden_field(xtc_session_name(), xtc_session_id()));
          $modulelist[$step - 1]['BUTTON'] = '<i class="fas fa-clock fa-spin"></i>';
        }
        break;

      case '5':
        $smarty->assign('FORM_ACTION', xtc_draw_form('autoupdateprocess', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'uaction=update&step=6', $request_type), 'post', 'name="db_backup"').xtc_draw_hidden_field(xtc_session_name(), xtc_session_id()));
        $modulelist[$step - 1]['BUTTON'] = '<i class="fas fa-clock fa-spin"></i>';

        if (($_GET['action'] ?? '') === 'sql_update_process') {
          echo json_encode(installer_process_sql_plan($_GET['sql_plan'] ?? null, true));
          exit();
        }

        $sql_error = null;
        $sql_plan = $_SESSION['installer_sql_update']['sql_plan'] ?? null;
        $sql_back = '<a href="'.xtc_href_link(DIR_WS_INSTALLER.'update.php', '', $request_type).'">'.BUTTON_BACK.'</a>';
        if ($sql_pending && $sql_plan === null) {
          $sql_error = ERROR_SQL_UPDATE_QUEUE_READ;
        } elseif (!$sql_pending) {
          $dbversion = get_database_version_installer();
          $sql_update_needed = installer_sql_update_needed($dbversion['plain']);
          // no update is missing, also for a database newer than the shop; an unfinished 3.3.1 file makes it true
          if ($sql_update_needed === false) {
            break;
          }
          if ($sql_update_needed === null) {
            $sql_error = ERROR_SQL_UPDATE_DATABASE_VERSION;
          } else {
            $sql_error = installer_prepare_sql_plan(installer_load_update_sql(get_update_sql_files($dbversion['plain'])), 'autoupdate');
          }
          $sql_plan = $_SESSION['installer_sql_update']['sql_plan'] ?? null;
        }
        if ($sql_error !== null) {
          $messageStack->add('update', $sql_error, 'error');
          $smarty->clear_assign('FORM_ACTION');
          $smarty->assign('BUTTON_BACK', $sql_back);
          if ($sql_error === ERROR_SQL_UPDATE_QUEUE_WRITE || $sql_error === ERROR_SQL_UPDATE_DATABASE_VERSION) {
            $smarty->assign('FORM_ACTION', xtc_draw_form('autoupdate', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=processnow&uaction=update&step=5', $request_type), 'post', 'name="db_backup"').xtc_draw_hidden_field(xtc_session_name(), xtc_session_id()));
            $smarty->assign('BUTTON_SUBMIT', '<button type="submit">'.BUTTON_UPDATE_CONTINUE.'</button>');
            $smarty->assign('FORM_END', '</form>');
          }
          $modulelist[$step - 1]['BUTTON'] = '<i class="fas fa-exclamation-triangle"></i>';
          break;
        }

        $javascript = '
          <script type="text/javascript">
            var debug = true;
            var continue_url = \''.xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'uaction=update&step='.$step, $request_type).'\';
            var button_back = \''.$sql_back.'\';
            var ajax_url = \''.xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=sql_update_process&uaction=update&step='.$step.'&sql_plan='.$sql_plan, $request_type).'\';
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
        // no way out while statements run, the script fills it on an error
        $smarty->assign('BUTTON_BACK', '<span id="button_back"></span>');
        $smarty->clear_assign('FORM_ACTION');
        break;

      case '6':
        include(DIR_FS_INSTALLER.'includes/update_system.php');
        if (count($system_update_error) > 0) {
          $messageStack->add('update', sprintf(ERROR_UPDATE_SYSTEM_ORPHANS, implode(', ', $system_update_error)).' '.TEXT_UPDATE_REOPEN_SHOP, 'error');
          $smarty->assign('FORM_ACTION', xtc_draw_form('autoupdate', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'uaction=update&step=6', $request_type), 'post', 'name="db_backup"').xtc_draw_hidden_field(xtc_session_name(), xtc_session_id()));
          $smarty->assign('BUTTON_SUBMIT', '<button type="submit">'.BUTTON_UPDATE_CONTINUE.'</button>');
          $smarty->assign('FORM_END', '</form>');
          $smarty->assign('BUTTON_BACK', '<a href="'.xtc_href_link(DIR_WS_INSTALLER, 'action=shop', $request_type).'">'.BUTTON_SHOP.'</a>');
          $modulelist[$step - 1]['BUTTON'] = '<i class="fas fa-exclamation-triangle"></i>';
          break;
        }

        $smarty->assign('FORM_ACTION', xtc_draw_form('autoupdateprocess', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=updatenow&uaction=update&step=7', $request_type), 'post', 'name="db_backup"').xtc_draw_hidden_field(xtc_session_name(), xtc_session_id()));
        $modulelist[$step - 1]['BUTTON'] = '<i class="fas fa-clock fa-spin"></i>';
        break;

      case '7':
        if ($sql_pending) {
          xtc_redirect(xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'uaction=update&step=5&installer_token='.installer_token(), $request_type));
        }
        $smarty->assign('FORM_ACTION', xtc_draw_form('autoupdateprocess', xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'uaction=update&step=8', $request_type), 'post', 'name="db_backup"').xtc_draw_hidden_field(xtc_session_name(), xtc_session_id()));
        $modulelist[$step - 1]['BUTTON'] = '<i class="fas fa-clock fa-spin"></i>';
        
        if ((isset($_GET['action']) && $_GET['action'] == 'updatenow') 
            || (isset($_GET['action']) && $_GET['action'] == 'doupdate')
            )
        {
          $action = (isset($_GET['action']) ? $_GET['action'] : '');
          if (isset($_POST['action']) && $_POST['action'] == 'updatenow') {
            $action = 'updatenow';
          }

          include(DIR_FS_INSTALLER.'includes/update_action.php');
          
          $javascript = '
          <script type="text/javascript">
            var debug = true;
            var continue_url = \''.xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'uaction=update&step=finish', $request_type).'\';
            var ajax_url = \''.xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=doupdate&uaction=update&step='.$step, $request_type).'\';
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
          $smarty->clear_assign('FORM_ACTION');
        }
        break;

      case 'finish':
        $smarty->assign('BUTTON_BACK', '<a href="'.xtc_href_link(DIR_WS_INSTALLER, 'action=shop', $request_type).'">'.BUTTON_SHOP.'</a>');
        $smarty->assign('FINISH_INFO', TEXT_AUTOUPDATER_FINISH_INFO);
        if (isset($_SESSION['installer_sql_update']['sql_notice'])) {
          $smarty->assign('SQL_UPDATE_NOTICE', $_SESSION['installer_sql_update']['sql_notice']);
          unset($_SESSION['installer_sql_update']['sql_notice']);
        }

        $notes = installer_api_request('modified/version/notes/'.$_SESSION['dbversion']);
        if (is_array($notes) && count($notes) > 0) {
          require_once(DIR_FS_INC.'filter_external_html.inc.php');
          $smarty->assign('NOTES', array_filter(array_map('filter_external_html', $notes), 'strlen'));
        }
                
        if (isset($_SESSION['offline'])
            && $_SESSION['offline'] == 2
            )
        {
          xtc_db_query("UPDATE shop_configuration
                           SET configuration_value = '' 
                         WHERE configuration_key = 'SHOP_OFFLINE'");
          unset($_SESSION['offline']);
        }
        break;
    }
    
    if ($step != 'finish') {
      foreach ($modulelist as $k => $v) {
        if ($k >= (int)$step) {
          $modulelist[$k]['BUTTON'] = '';
        }
      }
    }
  }

  if (isset($_GET['action'])) {
    switch ($_GET['action']) {
      case 'download':
        $filename = ((isset($_GET['file'])) ? $_GET['file'] : '');
        if (is_file(DIR_FS_CATALOG.DIR_ADMIN.'backups/'.$filename)) {
          if (function_exists('symlink')) {
            xtc_unlink_temp_dir(DIR_FS_DOWNLOAD_PUBLIC);
            $tempdir = xtc_random_name();
            umask(0000);
            mkdir(DIR_FS_DOWNLOAD_PUBLIC.$tempdir, 0777);
            if (!symlink(DIR_FS_CATALOG.DIR_ADMIN.'backups/'.$filename, DIR_FS_DOWNLOAD_PUBLIC.$tempdir.'/'.$filename)) {
              link(DIR_FS_CATALOG.DIR_ADMIN.'backups/'.$filename, DIR_FS_DOWNLOAD_PUBLIC.$tempdir.'/'.$filename); 
            }
            xtc_redirect(DIR_WS_DOWNLOAD_PUBLIC.$tempdir.'/'.$filename);
          } else {
            //Set chunk size for download
            $chunksize = 1 * (1024 * 1024);
            // Now send the file with header() magic
            header("Expires: Mon, 26 Nov 1962 00:00:00 GMT");
            header("Last-Modified: ".gmdate("D,d M Y H:i:s")." GMT");
            header("Cache-Control: no-cache, must-revalidate");
            header("Pragma: no-cache");
            header("Content-Type: Application/octet-stream");
            header("Content-Length: ".filesize(DIR_FS_CATALOG.DIR_ADMIN.'backups/'.$filename));
            header("Content-disposition: attachment; filename=\"".$filename."\"");
            // This will work on all systems, but will need considerable resources
            // We could also loop with fread($fp, 4096) to save memory
            readfile_chunked(DIR_FS_CATALOG.DIR_ADMIN.'backups/'.$filename, $chunksize);
            exit();
          }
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
  
  if (!isset($step)) {
    foreach ($modulelist as $k => $v) {
      $modulelist[$k]['BUTTON'] = '';
    }
  } 
  $smarty->assign('modulelist', $modulelist);

  $javascriptcheck = '
  <script type="text/javascript">
    $(document).ready(function(){	
      $(".ActionLink").show();	
      $("#autoupdateprocess").submit();
    });
  </script>
  ';
  $smarty->assign('JAVASCRIPTCHECK', $javascriptcheck);
  
  if ($messageStack->size('update') > 0) {
    $smarty->assign('error_message', $messageStack->output('update'));
  }
  // the update goes on with an old database server, every page of it keeps the notice; a warning of its own,
  // as an error it would hide the result of the steps
  if (!isset($db_server_version)) {
    $db_server_version = get_database_server_version_installer();
  }
  if ($db_server_version['valid'] === false) {
    $messageStack->add('update', sprintf(WARNING_DATABASE_VERSION_OLD, $db_server_version['name'], $db_server_version['version'], $db_server_version['name'], $db_server_version['min']), 'warning');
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
