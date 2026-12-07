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
  require_once(DIR_FS_INC.'admin_write_guard.inc.php');
  admin_write_guard('module_export.php');
  define('SECURITY_UPDATE_MODULE_PAGE', 'module_export.php');
  if (isset($_GET['action']) && $_GET['action'] === 'security_module_review') {
    require_once(DIR_FS_INC . 'security_module_schema.inc.php');
    security_update_review_confirm();
  }

  // include needed functions
  require_once(DIR_FS_INC.'update_module_configuration.inc.php');

  if (!is_writeable(DIR_FS_CATALOG . 'export/')) {
    $messageStack->add(ERROR_EXPORT_FOLDER_NOT_WRITEABLE, 'error');
  }

  // set default file extension
  $file_extension = '.php';

  if (isset($_GET['error'])) {
    $map='error';
    if ($_GET['kind']=='success') $map='success';
    $messageStack->add(is_string($_GET['error']) ? encode_htmlspecialchars($_GET['error'], ENT_QUOTES) : '', $map);
  }

  $set = (isset($_GET['set']) && is_string($_GET['set'])) ? preg_replace('/[^A-Za-z0-9_-]/', '', $_GET['set']) : '';
  if (!xtc_not_null($set)) {
    $set = 'export';
  }
  $module_class = (isset($_GET['module']) && is_string($_GET['module'])) ? preg_replace('/[^A-Za-z0-9_]/', '', $_GET['module']) : '';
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
  if (in_array($action, array('save', 'edit', 'module_processing_do', 'ready'), true) && (empty($module_directory) || !is_file($module_directory . $module_class . $file_extension))) {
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
      require_once(DIR_FS_INC.'check_export_filename.inc.php');
      $export_class = basename($module_class);
      if ($export_class == 'products_export'
          && isset($_POST['configuration']['MODULE_PRODUCTS_EXPORT_FILE'])
          && !check_export_filename($_POST['configuration']['MODULE_PRODUCTS_EXPORT_FILE'], array('csv'))
          ) {
        defined('MODULE_PRODUCTS_EXPORT_ERROR_FILENAME') OR define('MODULE_PRODUCTS_EXPORT_ERROR_FILENAME', 'The filename may only contain letters, digits, dots, hyphens and underscores and must end with .csv.');
        $messageStack->add_session(MODULE_PRODUCTS_EXPORT_ERROR_FILENAME);
        xtc_redirect(xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $module_class . '&action=edit'));
      }
      if ($export_class == 'sitemaporg' && isset($_POST['configuration']['MODULE_SITEMAPORG_FILE'])) {
        $sitemap_names = $_POST['configuration']['MODULE_SITEMAPORG_FILE'];
        if (!is_array($sitemap_names)) $sitemap_names = array($sitemap_names);
        foreach ($sitemap_names as $sitemap_name) {
          if ($sitemap_name !== '' && !check_export_filename($sitemap_name, array('xml'))) {
            defined('MODULE_SITEMAPORG_ERROR_FILENAME_FORMAT') OR define('MODULE_SITEMAPORG_ERROR_FILENAME_FORMAT', 'The filename may only contain letters, digits, dots, hyphens and underscores and must end with .xml.');
            $messageStack->add_session(MODULE_SITEMAPORG_ERROR_FILENAME_FORMAT);
            xtc_redirect(xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $module_class . '&action=edit'));
          }
        }
      }
        $class = basename($module_class);
        if ($class == '' || $module_directory == '' || !is_file($module_directory . $class . '.php')) {
          xtc_redirect(xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set));
        }
        if (is_file(DIR_FS_LANGUAGES . $_SESSION['language'] . '/modules/' . $module_type . '/' . $class . '.php')) {
          include_once(DIR_FS_LANGUAGES . $_SESSION['language'] . '/modules/' . $module_type . '/' . $class . '.php');
        }
        include_once($module_directory . $class . '.php');
        $module = instantiate_class($class);
        $module_keys = method_exists($module, 'keys') ? (array)$module->keys() : array();
        if (isset($module->keys_dispnone)) {
          $module_keys = array_diff($module_keys, (array)$module->keys_dispnone);
        }
        $configuration = (isset($_POST['configuration']) && is_array($_POST['configuration'])) ? $_POST['configuration'] : array();
        $configuration = array_intersect_key($configuration, array_flip($module_keys));
        require_once(DIR_FS_INC . 'security_module_schema.inc.php');
        $configuration = security_update_check_activation($configuration);

        $file = '';
        if (is_array($configuration)
            )
        {
          foreach ($configuration as $key => $value) {
            if (is_array($configuration[$key])) {
              // multi language config
              $keys = array_keys($configuration[$key]);
              if (gettype(array_shift($keys)) == 'string') {
                $config_value = array();
                foreach ($configuration[$key] as $k => $v) {
                  if (xtc_not_null($v)) {
                    $config_value[] =  $k . '::' . $v;
                  }
                }
                $value = implode('||', $config_value);
              } else {
                $value = implode(',', $configuration[$key]);
              }
            }
            xtc_db_query("UPDATE " . TABLE_CONFIGURATION . " 
                             SET configuration_value = '" . xtc_db_input($value) . "',
                                 last_modified = NOW()
                           WHERE configuration_key = '" . xtc_db_input($key) . "'");
            if (@strpos($key,'FILE') !== false) $file = $value;
          }
        }
        //BOF NEW MODULE PROCESSING
        if (isset($_POST['process']) && $_POST['process'] == 'module_processing_do') {
          $get_params = isset($module->get_params) ? $module->get_params : array();
          //add post params to get params
          $post_params = isset($module->post_params) ? $module->post_params : array();
          foreach ($post_params as $key => $pparam) {
            $get_params[$pparam] = $_POST[$pparam];
          }
          //convert params array to params string
          $params = convert_params_array_to_string($get_params);          
          if (trim($params) != '') {
            admin_write_continue(xtc_href_link(FILENAME_MODULE_EXPORT,$params));
          } else {
            $messageStack->add(ERROR_PARAMETERS_NOT_SET, 'error');//PARAMETER ERROR
          }
        //EOF NEW MODULE PROCESSING
        } else {
          $module->process($file);
          xtc_redirect(xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $module_class));
        }
        break;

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
            require_once(DIR_FS_INC . 'security_module_schema.inc.php');
            security_update_check_install(get_class($module));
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
            xtc_backup_configuration($module->keys());
            $messageStack->add_session(MODULE_BACKUP_CONFIRM, 'success');            
          } elseif ($action == 'restoreconfirm') {
            // reset backup values 
            xtc_restore_configuration($module->keys());
            $messageStack->add_session(MODULE_RESTORE_CONFIRM, 'success');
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
                                        WHERE configuration_key IN ('" . implode("', '", array_map('xtc_db_input', $module_keys)) . "')
                                     ORDER BY FIELD(configuration_key, '".implode("', '", array_map('xtc_db_input', $module_keys))."')");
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
  
    foreach(auto_include($module_directory, substr($file_extension, 1)) as $file) {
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
                        foreach ($directories_array as $directory_array) {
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
                              if ($module->check() > 0 && !isset($installed)) {
                                $installed = true;
                                ?>
                                <tr class="dataTableHeadingRow sub">
                                  <td colspan="3" class="dataTableHeadingContent txta-c" ><?php echo TABLE_HEADING_MODULES_INSTALLED; ?></td>
                                </tr>
                                <tr class="dataTableHeadingRow">
                                  <td class="dataTableHeadingContent"><?php echo TABLE_HEADING_MODULES; ?></td>
                                  <td class="dataTableHeadingContent"><?php echo TABLE_HEADING_FILENAME; ?></td>
                                  <td class="dataTableHeadingContent txta-c"><?php echo TABLE_HEADING_STATUS; ?>&nbsp;</td>
                                  <td class="dataTableHeadingContent txta-r"><?php echo TABLE_HEADING_ACTION; ?> </td>
                                </tr>
                                <?php
                              } elseif ($module->check() < 1 && !isset($deinstalled) && isset($installed)) {
                                $deinstalled = true;
                                ?>
                                <tr><td colspan="3" style="height:35px;">&nbsp;</td></tr>
                                <tr class="dataTableHeadingRow sub">
                                  <td colspan="3" class="dataTableHeadingContent txta-c" ><?php echo TABLE_HEADING_MODULES_NOT_INSTALLED; ?></td>
                                </tr>
                                <tr class="dataTableHeadingRow">
                                  <td class="dataTableHeadingContent"><?php echo TABLE_HEADING_MODULES; ?></td>
                                  <td class="dataTableHeadingContent"><?php echo TABLE_HEADING_FILENAME; ?></td>
                                  <td class="dataTableHeadingContent txta-c"><?php echo TABLE_HEADING_STATUS; ?>&nbsp;</td>
                                  <td class="dataTableHeadingContent txta-r"><?php echo TABLE_HEADING_ACTION; ?> </td>
                                </tr>
                                <?php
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
                        }
                        
                        ksort($installed_modules);
                        $installed_modules = array_reduce($installed_modules, 'array_merge', array());
                        $check_query = xtc_db_query("select configuration_value from " . TABLE_CONFIGURATION . " where configuration_key = '" . xtc_db_input($module_key) . "'");
                        if (xtc_db_num_rows($check_query)) {
                          $check = xtc_db_fetch_array($check_query);
                          if ($check['configuration_value'] != implode(';', $installed_modules)) {
                            xtc_db_query("update " . TABLE_CONFIGURATION . " set configuration_value = '" . implode(';', $installed_modules) . "', last_modified = now() where configuration_key = '" . xtc_db_input($module_key) . "'");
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
                    $contents = array('form' => (isset($mInfo->properties['form_edit']) ? $mInfo->properties['form_edit'] : xtc_draw_form('modules', FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $mInfo->code . '&action=save','post')));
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
                        foreach ($mInfo->keys_dispnone as $key => $value) {
                          unset($mInfo->keys[$value]);
                        }
                        foreach ($mInfo->keys as $value) {
                          $keys .= '<b>' . $value['title'] . '</b><br />';
                          if ($value['use_function']) {
                            $keys .= xtc_call_use_function($value['use_function'], $value['value']);
                          } else {
                            $keys .= encode_htmlspecialchars(((strlen($value['value']) > 30) ? substr(strip_tags($value['value']),0,30) . ' ...' : $value['value']), (ENT_COMPAT | (defined('ENT_SUBSTITUTE') ? constant('ENT_SUBSTITUTE') : 0)));
                          }
                          $keys .= '<br /><br />';
                        }
                        $btn_edit = isset($mInfo->properties['btn_edit']) && trim($mInfo->properties['btn_edit']) != '' ? $mInfo->properties['btn_edit'] : (($set == 'system') ? BUTTON_EDIT : BUTTON_START);
                        $keys = substr($keys, 0, strrpos($keys, '<br /><br />'));
                        $contents[] = array('align' => 'center', 'text' => (!isset($mInfo->properties['process_key']) || (isset($mInfo->properties['process_key']) && $mInfo->properties['process_key'] == 1)
                                                                             ? '<a class="button btnbox" onclick="this.blur();" href="' . xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $mInfo->code . '&action=edit') . '">' . $btn_edit . '</a>'
                                                                             : '').
                                                                           (!isset($mInfo->properties['process_key']) || (isset($mInfo->properties['process_key']) && $mInfo->properties['process_key'] == 1)
                                                                             ?
                                                                           '<a class="button btnbox" onclick="this.blur();" href="' . xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $mInfo->code . '&action=backup&box=1') . '">' . BUTTON_BACKUP . '</a>'.
                                                                           '<a class="button btnbox" onclick="this.blur();" href="' . xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $mInfo->code . '&action=restore&box=1') . '">' . BUTTON_RESTORE . '</a>'
                                                                            : '').
                                                                           '<a class="button btnbox" onclick="this.blur();" href="' . xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set . '&module=' . $mInfo->code . '&action=remove&box=1') . '">' . BUTTON_MODULE_REMOVE . '</a>'.
                                                                           (isset($mInfo->properties['button_update']) ? $mInfo->properties['button_update'] : '')
                                                                            );
                        $contents[] = array('text' => '<br />' . $mInfo->description);
                        $contents[] = array('text' => '<br />' . $keys);
                      } else {
                        $contents[] = array('align' => 'center', 'text' => '<a class="button btnbox" onclick="this.blur();" href="' . xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $set. '&module=' . $mInfo->code . '&action=install') . '">' . BUTTON_MODULE_INSTALL . '</a>');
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