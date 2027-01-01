<?php
  /* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   --------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommerce(modules.php,v 1.45 2003/05/28); www.oscommerce.com
   (c) 2003 nextcommerce (modules.php,v 1.23 2003/08/19); www.nextcommerce.org
   (c) 2006 xt:Commerce (module_export.php)
   --------------------------------------------------------------
   Contribution
   image_processing_step (step-by-step Variante B) by INSEH 2008-03-26
   image_processing_new_step (mit leeren Verzeichnissen step-by-step Variante C) by INSEH 2008-03-26
   image_processing_new_step2 (mit leeren Verzeichnissen step-by-step Variante D) by INSEH 2008-03-26

   Released under the GNU General Public License
   --------------------------------------------------------------*/

  require('includes/application_top.php');

  // include needed functions
  require_once(DIR_FS_INC.'update_module_configuration.inc.php');
  require_once(DIR_FS_INC.'admin_form_posted.inc.php');
  require_once(DIR_FS_INC.'xtc_module_settings_lock.inc.php');

  if (!is_writeable(DIR_FS_CATALOG . 'export/')) {
    $messageStack->add(ERROR_EXPORT_FOLDER_NOT_WRITEABLE, 'error');
  }

  // set default file extension
  $file_extension = '.php';

  if (isset($_GET['error'])) {
    $map='error';
    if ($_GET['kind']=='success') $map='success';
    $messageStack->add(encode_htmlspecialchars($_GET['error']), $map);
  }

  // both end up in links and paths; set keeps the dash like the input filter, own module groups may use it
  $set = ((isset($_GET['set']) && is_string($_GET['set'])) ? preg_replace('/[^A-Za-z0-9_-]/', '', $_GET['set']) : '');
  // the same check as the initialisation below, which skips values like NULL
  if (!xtc_not_null($set)) {
    $set = 'export';
  }
  $module_class = ((isset($_GET['module']) && is_string($_GET['module'])) ? preg_replace('/[^A-Za-z0-9_]/', '', $_GET['module']) : '');
  // included modules read the request themselves, so they get the checked values as well
  if (isset($_GET['set'])) {
    $_GET['set'] = $set;
  }
  if (isset($_GET['module'])) {
    $_GET['module'] = $module_class;
  }
  $box = (isset($_GET['box']) ? true : false);

  if (xtc_not_null($set)) {
    switch ($set) {
      case 'system':
        $module_type = 'system';
        $module_directory = DIR_FS_ADMIN.DIR_WS_MODULES . 'system/';
        $module_directory_include = DIR_WS_ADMIN.DIR_WS_MODULES . 'system/';
        $module_key = 'MODULE_SYSTEM_INSTALLED';
        define('HEADING_TITLE', HEADING_TITLE_MODULES_SYSTEM);
        break;
      case 'export':
      default:
        $module_type = 'export';
        $module_directory = DIR_FS_ADMIN.DIR_WS_MODULES . 'export/';
        $module_directory_include = DIR_WS_ADMIN.DIR_WS_MODULES . 'export/';
        $module_key = 'MODULE_EXPORT_INSTALLED';
        define('HEADING_TITLE', HEADING_TITLE_MODULES_EXPORT);
        break;
    }

    if (!defined($module_key)) {
      $sql_data_array = array(
        'configuration_key' => $module_key,
        'configuration_value' => '',
        'configuration_group_id' => '6',
        'sort_order' => 0,
        'date_added' => 'now()',
      );
      xtc_db_perform(TABLE_CONFIGURATION, $sql_data_array);
      xtc_redirect(xtc_href_link(FILENAME_MODULE_EXPORT, xtc_get_all_get_params()));
    }
  }
  $action = (isset($_GET['action']) ? $_GET['action'] : '');
  // these actions load the module without a check, so it has to be part of the group
  if (in_array($action, array('save', 'edit', 'module_processing_do', 'ready'), true) && !is_file($module_directory . basename($module_class) . $file_extension)) {
    xtc_redirect(xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set));
  }

  if (xtc_not_null($action)) {
    //load language file for action
    if (is_file(DIR_FS_LANGUAGES . $_SESSION['language'] . '/modules/' . $module_type . '/' . basename($module_class) . '.php')) {
      include_once(DIR_FS_LANGUAGES . $_SESSION['language'] . '/modules/' . $module_type . '/' . basename($module_class) . '.php');
    }
    switch ($action) {
      //BOF NEW MODULE PROCESSING
      case 'module_processing_do':
        // the saved form starts the first step by redirect and leaves one entry for it, every further step is posted
        if (!admin_form_posted()) {
          $pending = array_search($module_class, isset($_SESSION['module_processing']) ? $_SESSION['module_processing'] : array(), true);
          if ($pending === false) {
            $messageStack->add_session(ERROR_ADMIN_ACTION_TOKEN, 'error');
            xtc_redirect(xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $module_class));
          }
          unset($_SESSION['module_processing'][$pending]);
        }
        $class = basename($module_class);
        include($module_directory . $class . $file_extension);
        $module = instantiate_class($class);
        $module->process($_GET['file']);
        $get_params = isset($module->get_params) ? $module->get_params : '';
        //convert params array to params string
        $params = convert_params_array_to_string($get_params);
        $modulelink = xtc_href_link(FILENAME_MODULE_EXPORT, $params);
        $recursive_call = isset($module->recursive_call) ? $module->recursive_call : '';
        $infotext = isset($module->infotext) ? $module->infotext : '';
        break;
      //EOF NEW MODULE PROCESSING
      case 'save':
        $class = basename($module_class);
        // held up to process(), so a save, backup or restore of this module elsewhere cannot mix its values in
        if (!xtc_module_settings_lock($module_type, $class)) {
          $messageStack->add_session(ERROR_MODULE_SETTINGS_LOCKED, 'error');
          xtc_redirect(xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $module_class . '&action=edit'));
        }
        include_once($module_directory . $class . $file_extension);
        $module = instantiate_class($class);
        $file = '';

        // only a submitted form may write, this is also the condition the CSRF check runs on
        if (isset($_POST) && is_array($_POST) && count($_POST) > 0) {
          // the constants are those of the request start, under the lock a module can read what it replaces
          if (method_exists($module, 'prepare_settings_change') && $module->prepare_settings_change('save') === false) {
            xtc_module_settings_lock($module_type, $class, true);
            $messageStack->add_session(ERROR_MODULE_SETTINGS_PREPARE, 'error');
            xtc_redirect(xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $module_class . '&action=edit'));
          }
          $configuration = (isset($_POST['configuration']) && is_array($_POST['configuration'])) ? $_POST['configuration'] : array();

          // a multi checkbox posts nothing when nothing is selected, so its key would never
          // reach the save loop and the previous value would survive; keys hidden through
          // keys_dispnone are never rendered, so they must keep their stored value
          $module_keys = method_exists($module, 'keys') ? (array)$module->keys() : array();
          if (isset($module->keys_dispnone)) {
            $module_keys = array_diff($module_keys, (array)$module->keys_dispnone);
          }

          // the form only shows these keys of this module, others must not be written through it
          $configuration = array_intersect_key($configuration, array_flip($module_keys));
          foreach (xtc_cfg_get_multi_checkbox_keys($module_keys) as $checkbox_key) {
            if (!isset($configuration[$checkbox_key])) {
              $configuration[$checkbox_key] = '';
            }
          }

          // resolve every value first, a module may reject the result before anything is written
          $config_values = array();
          foreach ($configuration as $key => $value) {
            if (is_array($configuration[$key])) {
              // multi language config
              $keys = array_keys($configuration[$key]);
              if (gettype(array_shift($keys)) == 'string') {
                require_once(DIR_FS_INC.'merge_multi_language_value.inc.php');
                $stored_query = xtc_db_query("SELECT configuration_value
                                                FROM " . TABLE_CONFIGURATION . "
                                               WHERE configuration_key = '" . xtc_db_input($key) . "'");
                $stored = xtc_db_fetch_array($stored_query);
                $value = merge_multi_language_value($configuration[$key], (isset($stored['configuration_value']) ? $stored['configuration_value'] : ''));
              } else {
                $value = implode(',', $configuration[$key]);
              }
            }
            $config_values[$key] = $value;
          }

          if (method_exists($module, 'validate_configuration')) {
            $configuration_error = $module->validate_configuration($config_values);
            if (xtc_not_null($configuration_error)) {
              xtc_module_settings_lock($module_type, $class, true);
              $messageStack->add_session($configuration_error);
              xtc_redirect(xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $module_class . '&action=edit'));
            }
          }

          foreach ($config_values as $key => $value) {
            xtc_db_query("UPDATE " . TABLE_CONFIGURATION . "
                             SET configuration_value = '" . xtc_db_input($value) . "',
                                 last_modified = NOW()
                           WHERE configuration_key = '" . xtc_db_input($key) . "'");
            if (@strpos($key,'FILE') !== false) $file = $value;
          }
        }
        //BOF NEW MODULE PROCESSING
        if (isset($_POST['process']) && $_POST['process'] == 'module_processing_do') {
          // the steps run in requests of their own
          xtc_module_settings_lock($module_type, $class, true);
          $get_params = isset($module->get_params) ? $module->get_params : array();
          //add post params to get params
          $post_params = isset($module->post_params) ? $module->post_params : array();
          foreach ($post_params as $key => $pparam) {
            $get_params[$pparam] = $_POST[$pparam];
          }
          //convert params array to params string
          $params = convert_params_array_to_string($get_params);          
          if (trim($params) != '') {
            $_SESSION['module_processing'][] = $module_class;
            xtc_redirect(xtc_href_link(FILENAME_MODULE_EXPORT,$params));
          } else {
            $messageStack->add(ERROR_PARAMETERS_NOT_SET, 'error');//PARAMETER ERROR
          }
        //EOF NEW MODULE PROCESSING
        } else {
          $module->process($file);
          xtc_module_settings_lock($module_type, $class, true);
          xtc_redirect(xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $module_class));
        }
        break;

      case 'oauth_return':
        // the mail provider sends the merchant back by link, the callback has checked the state of this session
        if (!isset($_GET['oauth_callback'], $_SESSION['xoauth_callback_response']['module'])
            || $_SESSION['xoauth_callback_response']['module'] !== $module_class
            )
        {
          $messageStack->add_session(ERROR_ADMIN_ACTION_TOKEN, 'error');
          xtc_redirect(xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $module_class));
        }
        unset($_GET['oauth_action']);
        $action = 'custom';
        // no break
      case 'install':
      case 'update':
      case 'backupconfirm':
      case 'removeconfirm':
      case 'restoreconfirm':
      case 'custom':
        $class = basename($module_class);
        if (is_file($module_directory . $class . $file_extension)) {
          include($module_directory . $class . $file_extension);
          $module = instantiate_class($class);
          if ($action == 'install') {
            $module->install();
          } elseif ($action == 'removeconfirm') {
            $module->remove();
          } elseif ($action == 'update') {
            // update keys
            if (method_exists($module,'update')) {              
              $message = $module->update();
              if ($message !== false) {
                $messageStack->add_session((($message != '') ? $message : MODULE_UPDATE_CONFIRM), 'success');
              }
            }
          } elseif ($action == 'backupconfirm') {            
            // save values
            if (xtc_module_settings_lock($module_type, $class)) {
              xtc_backup_configuration($module->keys());
              xtc_module_settings_lock($module_type, $class, true);
              $messageStack->add_session(MODULE_BACKUP_CONFIRM, 'success');
            } else {
              $messageStack->add_session(ERROR_MODULE_SETTINGS_LOCKED, 'error');
            }
          } elseif ($action == 'restoreconfirm') {
            // reset backup values 
            if (xtc_module_settings_lock($module_type, $class)) {
              if (method_exists($module, 'prepare_settings_change') && $module->prepare_settings_change('restore') === false) {
                xtc_module_settings_lock($module_type, $class, true);
                $messageStack->add_session(ERROR_MODULE_SETTINGS_PREPARE, 'error');
              } else {
                xtc_restore_configuration($module->keys());
                // a module may keep state outside its keys in line with the restored values
                if (method_exists($module, 'restore')) {
                  $module->restore();
                }
                xtc_module_settings_lock($module_type, $class, true);
                $messageStack->add_session(MODULE_RESTORE_CONFIRM, 'success');
              }
            } else {
              $messageStack->add_session(ERROR_MODULE_SETTINGS_LOCKED, 'error');
            }
          } elseif ($action == 'custom') {
            // call custom method
            if (method_exists($module,'custom')) {
              $module->custom(); 
            }
          }

        }
        xtc_redirect(xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $module_class));
        break;
    }
  }

  //########## FUNCTIONS ##########//

  function get_module_info($module) {
    $module_info = array('code' => $module->code,
                         'title' => $module->title,
                         'description' => $module->description,
                         'extended_description' => isset($module->extended_description) ? $module->extended_description : '',
                         'status' => $module->check());
    $module_info['properties'] = isset($module->properties) ? $module->properties : array();
    $module_info['keys_dispnone'] = isset($module->keys_dispnone) ? $module->keys_dispnone : array();
    $module_keys = method_exists($module,'keys') ? $module->keys() : array();

    $keys_extra = array();
    if (!empty($module_keys)) {
      $key_value_query = xtc_db_query("SELECT configuration_key,
                                              configuration_value,
                                              use_function,
                                              set_function
                                         FROM " . TABLE_CONFIGURATION . "
                                        WHERE configuration_key IN ('" . implode("', '", $module_keys) . "')
                                     ORDER BY FIELD(configuration_key, '".implode("', '", $module_keys)."')");
      while ($key_value = xtc_db_fetch_array($key_value_query)) {
        $keys_extra[$key_value['configuration_key']] = array(
          'title' => constant(strtoupper($key_value['configuration_key'] .'_TITLE')),
          'description' => constant(strtoupper($key_value['configuration_key'] .'_DESC')),
          'value' => $key_value['configuration_value'],
          'use_function' => $key_value['use_function'],
          'set_function' => $key_value['set_function'],
        );
      }
    }
    $module_info['keys'] = $keys_extra;
    
    return $module_info;
  }

  function create_directory_array($module_directory,$file_extension) {
    global $module, $module_type;
  
    $directory_array = array(
      0 => array(),
      1 => array(),
    );
    $alphabet = range('A', 'Z');
  
    foreach(auto_include($module_directory,substr($file_extension, 1)) as $file) {
      $filename = basename($file);
    
      if (is_file(DIR_FS_LANGUAGES . $_SESSION['language'] . '/modules/' . $module_type . '/' . $filename)) {
        include_once(DIR_FS_LANGUAGES . $_SESSION['language'] . '/modules/' . $module_type . '/' . $filename);
      }
    
      include_once($module_directory . $filename);

      $class = substr($filename, 0, strpos($filename, '.'));
      if (class_exists($class)) {
        $module = instantiate_class($class);

        if (is_object($module) && method_exists($module,'check')) {
          $title = strtoupper(preg_replace('/[^A-Za-z]/', '', $module->title));
          $module->sort_order = array_search($title[0], $alphabet);
          if ($module instanceof $class && $module->check() > 0) {
            $directory_array[0][get_module_configuration_sorting($directory_array[0], $module->sort_order)] = $filename;
          } else {
            $directory_array[1][get_module_configuration_sorting($directory_array[1], $module->sort_order)] = $filename;
          }
        }
        
        unset($module);
      }
    }
  
    if (isset($directory_array[0])) {
      ksort($directory_array[0]);
      $directory_array[0] = array_values($directory_array[0]);
    }
  
    if (isset($directory_array[1])) {
      ksort($directory_array[1]);
      $directory_array[1] = array_values($directory_array[1]);
    }
    $directory_array = array_filter($directory_array);
  
    return $directory_array;
  }

  function convert_params_array_to_string($params_array)
  {
    $params = array();
    foreach ($params_array as $key => $value) {
      if (is_array($value)) {
        foreach ($value as $key2 => $value2) {
          $params[] = $key.'_'.strtolower($key2) .'='. $value2;
        }
      } else {
        $params[] = $key .'='. $value;
      }
    }
    $params_string = implode('&', $params);
    return $params_string;
  }

  function check_update_needed($module_type) {
    global $module_directory, $messageStack;
    
    $installed_array = explode(';', constant('MODULE_'.strtoupper($module_type).'_INSTALLED'));
    $info = array();
    if (count($installed_array) > 0) {
      foreach ($installed_array as $file) {
        if (is_file($module_directory . $file)) {
          if (is_file(DIR_FS_LANGUAGES . $_SESSION['language'] . '/modules/' . $module_type . '/' . $file)) {
            include_once(DIR_FS_LANGUAGES . $_SESSION['language'] . '/modules/' . $module_type . '/' . $file);
          }
          include_once($module_directory . $file);
          $class = substr($file, 0, strpos($file, '.'));
          if (class_exists($class)) {
            $module = instantiate_class($class);
            if ($module instanceof $class && $module->check() > 0) {     
              $key_array = $module->keys();     
              foreach ($key_array as $key) {
                if (!defined($key)) {
                  $info[] = '<li>'.$module->title.' ('.$class.')</li>';
                  break;
                }
              }
            }
          }
        }
      }
    }
    return $info;
  }

  function instantiate_class($class) {
    static $module_array;
    
    if (!isset($module_array)) $module_array = array();
    
    if (!isset($module_array[$class]) || !is_object($module_array[$class])) {
      $module_array[$class] = new $class;
    }
    
    return $module_array[$class];
  }

require (DIR_WS_INCLUDES.'head.php');
if (xtc_not_null($action) && !$box) {
  echo '<link href="includes/css/module_box_full.css" rel="stylesheet" type="text/css" />';
  if (is_file('includes/css/'.basename($module_class).'.css')) {
    echo '<link href="includes/css/'.basename($module_class).'.css" rel="stylesheet" type="text/css" />';
  }
}
require (DIR_WS_INCLUDES.'javascript/jquery.module_links.js.php');
?>
</head>
<body>
    <!-- header //-->
    <?php require(DIR_WS_INCLUDES . 'header.php'); ?>
    <!-- header_eof //-->
    <!-- body //-->
    <?php
    //BOF NEW MODULE PROCESSING
    echo isset($modulelink) ? xtc_draw_form('modul_continue',FILENAME_MODULE_EXPORT, $params, 'post') : '';
    
    echo isset($recursive_call) ? $recursive_call : '';
    //EOF NEW MODULE PROCESSING
    ?>
    <table class="tableBody">
      <tr>
        <?php //left_navigation
        if (USE_ADMIN_TOP_MENU == 'false') {
          echo '<td class="columnLeft2">'.PHP_EOL;
          echo '<!-- left_navigation //-->'.PHP_EOL;       
          require_once(DIR_WS_INCLUDES . 'column_left.php');
          echo '<!-- left_navigation eof //-->'.PHP_EOL; 
          echo '</td>'.PHP_EOL;      
        }
        ?>
        <!-- body_text //-->
        <td class="boxCenter">
          <div class="pageHeadingImage"><?php echo xtc_image(DIR_WS_ICONS.'heading/icon_modules.png'); ?></div>
          <div class="pageHeading pdg2"><?php echo HEADING_TITLE; ?><br /></div>
          <div class="main">Modules</div>
          <table class="tableCenter">
            <tr>
              <?php 
                if(!xtc_not_null($action) || $box) {
                  $info = check_update_needed($module_type);
                  if (count($info) > 0) {
                    echo '<div class="error_message">'.TEXT_MODULE_UPDATE_NEEDED.'<ul>'.implode('', $info).'</ul></div>';
                  }
                  ?>
                    <td class="boxCenterLeft">
                      <table class="tableBoxCenter collapse">
                        <?php
                        $directories_array = create_directory_array($module_directory,$file_extension);
                        $installed_modules = array();
                        $spacer = false;
                        foreach ($directories_array as $key => $directory_array) {
                          if ($spacer) echo '<tr><td colspan="4" style="height:35px;">&nbsp;</td></tr>'.PHP_EOL;
                          ?>
                          <tr class="dataTableHeadingRow sub">
                            <td colspan="4" class="dataTableHeadingContent txta-c" ><?php echo (($key == 0) ? TABLE_HEADING_MODULES_INSTALLED : TABLE_HEADING_MODULES_NOT_INSTALLED); ?></td>
                          </tr>
                          <tr class="dataTableHeadingRow">
                            <td class="dataTableHeadingContent"><?php echo TABLE_HEADING_MODULES; ?></td>
                            <td class="dataTableHeadingContent"><?php echo TABLE_HEADING_FILENAME; ?></td>
                            <td class="dataTableHeadingContent txta-c"><?php echo TABLE_HEADING_STATUS; ?>&nbsp;</td>
                            <td class="dataTableHeadingContent txta-r"><?php echo TABLE_HEADING_ACTION; ?> </td>
                          </tr>
                          <?php
                          for ($i = 0, $n = sizeof($directory_array); $i < $n; $i++) {
                            $file = $directory_array[$i];
                            if (is_file(DIR_FS_LANGUAGES . $_SESSION['language'] . '/modules/' . $module_type . '/' . $file)) {
                              include_once(DIR_FS_LANGUAGES . $_SESSION['language'] . '/modules/' . $module_type . '/' . $file);
                            }
                            include_once($module_directory . $file);
                            $class = substr($file, 0, strrpos($file, '.'));
                            if (class_exists($class)) {
                              $module = instantiate_class($class);
                              if ($module->check() > 0) {
                                $installed_modules[$module->sort_order][] = $file;
                                sort($installed_modules[$module->sort_order]);
                              }
                              if (($module_class == '' || (isset($module_class) && ($module_class == $class))) && !isset($mInfo)) {
                                $module_info = get_module_info($module);
                                $mInfo = new objectInfo($module_info);
                              }

                              if (isset($mInfo) && is_object($mInfo) && ($class == $mInfo->code)) {
                                if ($module->check() > 0) {
                                  $tr_attribute = 'class="dataTableRowSelected" onmouseover="this.style.cursor=\'pointer\'" onclick="document.location.href=\'' . xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $class . '&action=edit') . '\'"';
                                } else {
                                  $tr_attribute = 'class="dataTableRowSelected"';
                                }
                              } else {
                                $tr_attribute = 'class="dataTableRow" onmouseover="this.className=\'dataTableRowOver\';this.style.cursor=\'pointer\'" onmouseout="this.className=\'dataTableRow\'" onclick="document.location.href=\'' . xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $class) . '\'"';
                              }
                                ?>
                                <tr <?php echo $tr_attribute;?>>
                                <td class="dataTableContent"><?php echo $module->title; ?></td>
                                <td class="dataTableContent"><?php echo str_replace('.php','',$file); ?></td>
                                <td class="dataTableContent  txta-c">
                                  <?php
                                    if ($module->check() > 0) {
                                      if (isset($module->enabled) && $module->enabled) {
                                        echo xtc_image(DIR_WS_IMAGES . 'icon_lager_green.gif', BUTTON_STATUS_ON);
                                      } else {
                                        echo xtc_image(DIR_WS_IMAGES . 'icon_lager_red.gif', BUTTON_STATUS_OFF);
                                      }
                                    }
                                  ?>
                                  &nbsp;
                                </td>
                                <td class="dataTableContent txta-r"><?php if (isset($mInfo) && is_object($mInfo) && ($class == $mInfo->code) ) { echo xtc_image(DIR_WS_IMAGES . 'icon_arrow_right.gif', ICON_ARROW_RIGHT); } else { echo '<a href="' . xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $class) . '">' . xtc_image(DIR_WS_IMAGES . 'icon_arrow_grey.gif', IMAGE_ICON_INFO) . '</a>'; } ?> </td>
                              </tr>
                              <?php
                            }
                          }
                          $spacer = true;
                        }
                        if ($spacer) echo '<tr><td colspan="4">&nbsp;</td></tr>'.PHP_EOL;
                        
                        ksort($installed_modules);
                        $installed_modules = array_reduce($installed_modules, 'array_merge', array());
                        $check_query = xtc_db_query("select configuration_value from " . TABLE_CONFIGURATION . " where configuration_key = '" . $module_key . "'");
                        if (xtc_db_num_rows($check_query)) {
                          $check = xtc_db_fetch_array($check_query);
                          if ($check['configuration_value'] != implode(';', $installed_modules)) {
                            xtc_db_query("update " . TABLE_CONFIGURATION . " set configuration_value = '" . implode(';', $installed_modules) . "', last_modified = now() where configuration_key = '" . $module_key . "'");
                          }
                        } else {
                          xtc_db_query("insert into " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) values ( '" . $module_key . "', '" . implode(';', $installed_modules) . "','6', '0', now())");
                        }
                        ?>
                      </table>
                      <div class="smallText pdg2"><?php echo TEXT_MODULE_DIRECTORY . $module_directory_include; ?></div>
                    </td>
                    <?php
                }
                //BOC BOX RIGHT
                $heading = array();
                $contents = array();
                switch ($action) {
                  case 'module_processing_do':
                  case 'ready':
                  case 'edit':
                    if (isset($module_class) && !isset($mInfo)) {
                      $heading = array();
                      $contents = array();
                      $class = basename($module_class);
                      if (is_file(DIR_FS_LANGUAGES . $_SESSION['language'] . '/modules/' . $module_type . '/' . $class . '.php')) {
                        include_once(DIR_FS_LANGUAGES . $_SESSION['language'] . '/modules/' . $module_type . '/' . $class . '.php');
                      }
                      include($module_directory . $class . '.php');
                      if (class_exists($class)) {
                        $module = instantiate_class($class);
                        $module_info = get_module_info($module);
                        $mInfo = new objectInfo($module_info);
                      }
                    }
                    $keys = '';
                    
                    foreach ($mInfo->keys_dispnone as $key => $value) {
                      unset($mInfo->keys[$value]);
                    }
                    
                    foreach ($mInfo->keys as $key => $value) {
                      $keys .= '<b>' . $value['title'] . '</b>' . (($value['description'] != '') ? '<br />' . $value['description'] : '').'<br />';
                      if ($value['set_function']) {
                        $set_field = xtc_call_set_function($value['set_function'], $value['value'], $key);
                        if ($set_field === false) {
                          // not a field function, the value stays editable as text
                          $set_field = xtc_draw_input_field('configuration[' . $key . ']', $value['value'], 'class="inputModule"').xtc_get_cfg_function_notice($value['set_function']);
                        }
                        $keys .= $set_field;
                      } else {
                        $keys .= xtc_draw_input_field('configuration[' . $key . ']', $value['value'], 'class="inputModule"');
                      }
                      $keys .= '<br /><br />';
                    }
                    $keys = substr($keys, 0, strrpos($keys, '<br /><br />'));
                    $heading[] = array('text' => '<b>' . $mInfo->title . '</b>');
                    $contents = array('form' => (isset($mInfo->properties['form_edit']) ? $mInfo->properties['form_edit'] : xtc_draw_form('modules', FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $mInfo->code . '&action=save','post') ) . xtc_draw_hidden_field('module_save', '1'));
                    $contents[] = array('text' => $keys);
                    // display module fields
                    $contents[] = $module->display();                          
                    break;

                  case 'restore':
                    $heading[] = array('text' => '<b>' . $mInfo->title . '</b>');
                    $contents = array ('form' => (isset($mInfo->properties['form_restore']) ? $mInfo->properties['form_restore'] : xtc_draw_form('modules', FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $module_class . '&action=restoreconfirm')));
                    $contents[] = array ('text' => '<br />'.TEXT_INFO_MODULE_RESTORE);
                    if (isset($mInfo->properties['restore']) && count($mInfo->properties['restore']) > 0) {
                      foreach($mInfo->properties['restore'] as $key) {
                        $contents[] = array ('text' => '<br />'.$key);
                      }
                    }
                    $contents[] = array ('align' => 'center', 'text' => '<br /><input type="submit" class="button" onclick="this.blur();" value="'. BUTTON_RESTORE .'"><a class="button" onclick="this.blur();" href="'.xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $module_class).'">' . BUTTON_CANCEL . '</a>');
                    break;
                  case 'backup':
                    $heading[] = array('text' => '<b>' . $mInfo->title . '</b>');
                    $contents = array ('form' => (isset($mInfo->properties['form_backup']) ? $mInfo->properties['form_backup'] : xtc_draw_form('modules', FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $module_class . '&action=backupconfirm')));
                    $contents[] = array ('text' => '<br />'.TEXT_INFO_MODULE_BACKUP);
                    if (isset($mInfo->properties['backup']) && count($mInfo->properties['backup']) > 0) {
                      foreach($mInfo->properties['backup'] as $key) {
                        $contents[] = array ('text' => '<br />'.$key);
                      }
                    }
                    $contents[] = array ('align' => 'center', 'text' => '<br /><input type="submit" class="button" onclick="this.blur();" value="'. BUTTON_BACKUP .'"><a class="button" onclick="this.blur();" href="'.xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $module_class).'">' . BUTTON_CANCEL . '</a><br/><br/>');
                    break;
                  case 'remove':
                    $heading[] = array('text' => '<b>' . $mInfo->title . '</b>');
                    $contents = array ('form' => (isset($mInfo->properties['form_remove']) ? $mInfo->properties['form_remove'] : xtc_draw_form('modules', FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $module_class . '&action=removeconfirm')));
                    $contents[] = array ('text' => '<br />'.TEXT_INFO_MODULE_REMOVE);
                    if (isset($mInfo->properties['remove']) && count($mInfo->properties['remove']) > 0) {
                      foreach($mInfo->properties['remove'] as $key) {
                        $contents[] = array ('text' => '<br />'.$key);
                      }
                    }
                    $contents[] = array ('align' => 'center', 'text' => '<br /><input type="submit" class="button" onclick="this.blur();" value="'. BUTTON_MODULE_REMOVE .'"><a class="button" onclick="this.blur();" href="'.xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $module_class).'">' . BUTTON_CANCEL . '</a><br/><br/>');
                    break;

                  default:
                    if (isset($mInfo) && is_object($mInfo)) {
                      $heading[] = array('text' => '<b>' . $mInfo->title . ($mInfo->status > 1 ? ' '.sprintf(MULTIPLE_INSTALLATION,$mInfo->status) : '') . '</b>');
                      if ($mInfo->status != '0') {
                        $keys = '';
                        // hidden keys are backed up as well
                        $has_keys = (count($mInfo->keys) > 0);
                        foreach ($mInfo->keys_dispnone as $key => $value) {
                          unset($mInfo->keys[$value]);
                        }
                        foreach ($mInfo->keys as $value) {
                          $keys .= '<b>' . $value['title'] . '</b><br />';
                          if ($value['use_function']) {
                            $keys .= xtc_call_use_function($value['use_function'], $value['value']);
                          } else {
                            $keys .=  encode_htmlspecialchars((strlen($value['value']) > 30) ? substr(strip_tags($value['value']),0,30) . ' ...' : $value['value'], ENT_COMPAT | ENT_SUBSTITUTE);
                          }
                          $keys .= '<br /><br />';
                        }
                        $btn_edit = isset($mInfo->properties['btn_edit']) && trim($mInfo->properties['btn_edit']) != '' ? $mInfo->properties['btn_edit'] : (($set == 'system') ? BUTTON_EDIT : BUTTON_START);
                        $keys = substr($keys, 0, strrpos($keys, '<br /><br />'));
                        $contents[] = array('align' => 'center', 'text' => (!isset($mInfo->properties['process_key']) || (isset($mInfo->properties['process_key']) && $mInfo->properties['process_key'] == 1)
                                                                             ? '<a class="button btnbox" onclick="this.blur();" href="' . xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $mInfo->code . '&action=edit') . '">' . $btn_edit . '</a>'
                                                                             : '').
                                                                           // a module without configuration keys has nothing to back up, unless it brings its own form
                                                                           ((!isset($mInfo->properties['process_key']) || (isset($mInfo->properties['process_key']) && $mInfo->properties['process_key'] == 1)) && ($has_keys || isset($mInfo->properties['form_backup']))
                                                                             ?
                                                                           '<a class="button btnbox" onclick="this.blur();" href="' . xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $mInfo->code . '&action=backup&box=1') . '">' . BUTTON_BACKUP . '</a>'
                                                                            : '').
                                                                           ((!isset($mInfo->properties['process_key']) || (isset($mInfo->properties['process_key']) && $mInfo->properties['process_key'] == 1)) && ($has_keys || isset($mInfo->properties['form_restore']))
                                                                             ?
                                                                           '<a class="button btnbox" onclick="this.blur();" href="' . xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $mInfo->code . '&action=restore&box=1') . '">' . BUTTON_RESTORE . '</a>'
                                                                            : '').
                                                                           '<a class="button btnbox" onclick="this.blur();" href="' . xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $mInfo->code . '&action=remove&box=1') . '">' . BUTTON_MODULE_REMOVE . '</a>'.
                                                                           (isset($mInfo->properties['button_update']) ? $mInfo->properties['button_update'] : '')
                                                                            );
                        $contents[] = array('text' => '<br />' . $mInfo->description);
                        $contents[] = array('text' => '<br />' . $keys);
                      } else {
                        $contents[] = array('align' => 'center', 'text' => '<a class="button btnbox" onclick="this.blur(); return postLink(this, event);" href="' . xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set. '&module=' . $mInfo->code . '&action=install') . '">' . BUTTON_MODULE_INSTALL . '</a>');
                        $contents[] = array('text' => '<br />' . $mInfo->description);
                      }
                    }                        
                    break;
                }

                if ( (xtc_not_null($heading)) && (xtc_not_null($contents)) ) {
                  echo '            <td class="boxRight">' . PHP_EOL;
                  echo '<div class="modulbox">' . PHP_EOL;
                  $box = new box;
                   echo $box->infoBox($heading, $contents);
                  //BOF NEW MODULE PROCESSING
                  if ($action=='module_processing_do') {
                    echo $infotext;
                  }

                  if ($action=='ready') {
                    echo sprintf(MODULE_STEP_READY_STYLE_TEXT,(isset($module->ready_text) ? $module->ready_text : ''));
                    echo sprintf(MODULE_STEP_READY_STYLE_BACK,xtc_button_link(BUTTON_BACK, xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set . '&module='.$mInfo->code))) ;
                  }
                  //EOF NEW MODULE PROCESSING
                  if (isset($mInfo->properties['add_content'])) {
                    echo $mInfo->properties['add_content'];
                  }               
                  echo '</div>' . PHP_EOL;      
                  echo '            </td>'  . PHP_EOL;
                }
                //EOC BOX RIGHT
                ?>
            </tr>
          </table>      
        </td>
        <!-- body_text_eof //-->
      </tr>
    </table>
    <!-- body_eof //-->
    <!-- footer //-->
    <?php require(DIR_WS_INCLUDES . 'footer.php'); ?>
    <!-- footer_eof //-->
    <br />
  </body>
</html>
<?php require(DIR_WS_INCLUDES . 'application_bottom.php'); ?>