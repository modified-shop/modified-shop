<?php
/* --------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   --------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommercecoding standards (a typical file) www.oscommerce.com
   (c) 2006 xt:Commerce (csv_backend.php)

   Released under the GNU General Public License
   --------------------------------------------------------------*/

  require('includes/application_top.php');
  require(DIR_WS_CLASSES . 'import.php');
  require_once(DIR_FS_INC . 'xtc_format_filesize.inc.php');

  $action = (isset($_GET['action']) ? $_GET['action'] : '');

  // a language pack without these texts gets the English ones
  defined('CSV_EXPORT_FILENAME_TYPE_TITLE') OR define('CSV_EXPORT_FILENAME_TYPE_TITLE', 'File name of the export');
  defined('CSV_EXPORT_FILENAME_TYPE_DESC') OR define('CSV_EXPORT_FILENAME_TYPE_DESC', '<b>random</b>: Each export writes a file with a random name (export_ plus 32 characters, .csv) and deletes the previous random export after it. The name is shown on this page after the export.<br /><b>fixed</b>: The export uses the name from the next field.<br /><span style="color:#c00;">The export contains all products with stock and group prices and lies in the public /export directory. A fixed name can be guessed. Delete the file after you have fetched it.</span>');
  defined('CSV_EXPORT_FILENAME_TITLE') OR define('CSV_EXPORT_FILENAME_TITLE', 'Own file name');
  defined('CSV_EXPORT_FILENAME_DESC') OR define('CSV_EXPORT_FILENAME_DESC', 'Only with file name of the export <b>fixed</b>. A plain name with the extension .csv, e.g. export.csv. Names like export_ plus 32 characters (0-9, a-f) are reserved for the random export.');
  defined('TEXT_EXPORT_FILE') OR define('TEXT_EXPORT_FILE', 'The file is saved as');
  defined('ERROR_EXPORT_FILENAME') OR define('ERROR_EXPORT_FILENAME', 'The file name for the export is invalid. Allowed is a plain name with the extension .csv. Names like export_ plus 32 characters (0-9, a-f) are reserved for the random export.');
  defined('ERROR_EXPORT_SAVE_NAME') OR define('ERROR_EXPORT_SAVE_NAME', 'The name of the export file could not be saved. The export failed, the previous one is kept.');
  defined('ERROR_EXPORT_FILENAME_MODULE') OR define('ERROR_EXPORT_FILENAME_MODULE', 'The file name %s is the file of an export module in the export/ directory. Choose another own name. Nothing was written.');
  defined('WARNING_EXPORT_NEW_FILE') OR define('WARNING_EXPORT_NEW_FILE', 'The export file %s could not be deleted and could not be remembered. Delete it from the export/ directory.');
  defined('WARNING_EXPORT_OLD_FILES') OR define('WARNING_EXPORT_OLD_FILES', 'The earlier export files could not be deleted and stay in the export/ directory: %s. They are tried again with the next export.');
  defined('ERROR_EXPORT_FILE_TYPE') OR define('ERROR_EXPORT_FILE_TYPE', 'A link or folder with this name exists in the export/ directory. It is not overwritten.');

  // deletes a new random export file, a file that stays is added to the list the next export cleans up
  function csv_export_discard_file($filename) {
    global $messageStack;

    $file = DIR_FS_CATALOG.'export/'.$filename;
    if (@unlink($file)) {
      return true;
    }
    clearstatcache();
    if (!file_exists($file) && !is_link($file)) {
      return true;
    }
    $remembered = false;
    $last_query = xtc_db_query("select configuration_value from ".TABLE_CONFIGURATION." where configuration_key = 'CSV_EXPORT_LAST_FILE'");
    if ($last_query !== false && ($last = xtc_db_fetch_array($last_query))) {
      $entries = array();
      foreach (explode(',', $last['configuration_value']) as $entry) {
        $entry = trim($entry);
        if ($entry != '' && !in_array($entry, $entries)) {
          $entries[] = $entry;
        }
      }
      if (!in_array($filename, $entries)) {
        $entries[] = $filename;
      }
      $update_info = null;
      xtc_db_query("update ".TABLE_CONFIGURATION." set configuration_value = '".xtc_db_input(implode(',', $entries))."' where configuration_key = 'CSV_EXPORT_LAST_FILE'", 'db_link', $update_info);
      $remembered = (is_array($update_info) && $update_info['success'] === true);
    }
    $messageStack->add(sprintf(($remembered ? WARNING_EXPORT_OLD_FILES : WARNING_EXPORT_NEW_FILE), $filename), 'warning');
    return false;
  }

  switch ($action) {
    case 'upload':
      require(DIR_WS_INCLUDES.'upload_types.php');
      
      xtc_try_upload('file_upload', DIR_FS_CATALOG.'import/', '644', $accepted_file_extensions, $accepted_file_mime_types);
      xtc_redirect(xtc_href_link(FILENAME_CSV_BACKEND));
    break;

    case 'import':
      $select_file = (isset($_POST['select_file']) ? xtc_db_prepare_input($_POST['select_file']) : '');
      if ($select_file != '') {
        $handler = new xtcImport($select_file);
        $mapping = $handler->map_file($handler->generate_map());
        if (is_array($mapping)) {
          $import = $handler->import($mapping);
          // the bootstrap only checks the request, not the lines of the file
          if ($handler->contentRemoved === true) {
            $messageStack->add((defined('WARNING_ACTIVE_CONTENT_REMOVED') ? WARNING_ACTIVE_CONTENT_REMOVED : 'Warning: Active content was removed from the saved texts.'), 'warning');
          }
        } else {
          $import = array(array(), array('<b>ERROR:</b> could not read file: '.htmlspecialchars($select_file)), '');
        }
      }
    break;

    case 'export':
      require_once(DIR_FS_INC.'check_export_filename.inc.php');
      require_once(DIR_FS_INC.'check_export_target.inc.php');
      $export_random = (defined('CSV_EXPORT_FILENAME_TYPE') && CSV_EXPORT_FILENAME_TYPE == 'random');
      $export_pattern = '/^export_[0-9a-f]{32}\.csv$/D';
      if ($export_random) {
        // the export holds the whole catalogue in a public directory, so the name must not be guessable
        $export_filename = 'export_'.bin2hex(random_bytes(16)).'.csv';
      } else {
        $export_filename = (defined('CSV_EXPORT_FILENAME') ? trim(CSV_EXPORT_FILENAME) : 'export.csv');
      }
      // an own name must not be the file of an installed export module, that would overwrite its feed
      $module_file = false;
      if (!$export_random) {
        $module_query = xtc_db_query("select configuration_value from ".TABLE_CONFIGURATION." where configuration_group_id = '6' and configuration_key like 'MODULE\\_%\\_FILE'");
        if ($module_query === false) {
          $module_file = true;
        } else {
          while ($module = xtc_db_fetch_array($module_query)) {
            // a value can hold one name per language, like DE::a.csv||EN::b.csv
            foreach (preg_split('/\|\||::/', $module['configuration_value']) as $module_name) {
              if (trim($module_name) === $export_filename) {
                $module_file = true;
              }
            }
          }
        }
      }
      // the random names are reserved for the random export
      if (!check_export_filename($export_filename, array('csv')) || (!$export_random && preg_match($export_pattern, $export_filename))) {
        $import = array(array(), array('<b>ERROR:</b> '.ERROR_EXPORT_FILENAME), '');
      } elseif ($module_file === true) {
        $import = array(array(), array('<b>ERROR:</b> '.sprintf(ERROR_EXPORT_FILENAME_MODULE, '<b>'.encode_htmlspecialchars($export_filename).'</b>')), '');
      } elseif (!check_export_target(DIR_FS_CATALOG.'export/'.$export_filename)) {
        $import = array(array(), array('<b>ERROR:</b> '.ERROR_EXPORT_FILE_TYPE), '');
      } else {
        $handler = new xtcExport($export_filename);
        $import=$handler->exportProdFile();
        if (!is_array($import[1])) {
          $import[2] .= '<br />'.TEXT_EXPORT_FILE.' <b>export/'.encode_htmlspecialchars($export_filename).'</b>';
          if ($export_random) {
            // the new name is stored before the earlier files go, so a failed save loses no export
            $last_query = xtc_db_query("select configuration_value from ".TABLE_CONFIGURATION." where configuration_key = 'CSV_EXPORT_LAST_FILE'");
            $save_failed = ($last_query === false);
            if (!$save_failed && ($last = xtc_db_fetch_array($last_query))) {
              // the value lists the current file and the earlier ones that could not be deleted
              $remembered = array();
              foreach (explode(',', $last['configuration_value']) as $entry) {
                $entry = trim($entry);
                if ($entry != $export_filename && preg_match($export_pattern, $entry) && !in_array($entry, $remembered)) {
                  $remembered[] = $entry;
                }
              }
              $update_info = null;
              xtc_db_query("update ".TABLE_CONFIGURATION." set configuration_value = '".xtc_db_input(implode(',', array_merge(array($export_filename), $remembered)))."' where configuration_key = 'CSV_EXPORT_LAST_FILE'", 'db_link', $update_info);
              $save_failed = (!is_array($update_info) || $update_info['success'] !== true);
              if (!$save_failed && !empty($remembered)) {
                // only files this export wrote earlier go, the product export module uses the same names
                // a name leaves the list only when the directory listing shows its file is gone, a failed file check proves nothing
                $export_listing = @scandir(DIR_FS_CATALOG.'export/');
                $kept = array();
                foreach ($remembered as $entry) {
                  $entry_file = DIR_FS_CATALOG.'export/'.$entry;
                  if ((is_array($export_listing) && !in_array($entry, $export_listing, true)) || is_link($entry_file)) {
                    continue;
                  }
                  if (!@unlink($entry_file)) {
                    $kept[] = $entry;
                  }
                }
                xtc_db_query("update ".TABLE_CONFIGURATION." set configuration_value = '".xtc_db_input(implode(',', array_merge(array($export_filename), $kept)))."' where configuration_key = 'CSV_EXPORT_LAST_FILE'");
                if (!empty($kept)) {
                  $messageStack->add(sprintf(WARNING_EXPORT_OLD_FILES, implode(', ', $kept)), 'warning');
                }
              }
            }
            if ($save_failed) {
              // not remembered, so no later export could find the file
              csv_export_discard_file($export_filename);
              $import = array(array(), array('<b>ERROR:</b> '.ERROR_EXPORT_SAVE_NAME), '');
            }
          }
        } elseif ($export_random && is_file(DIR_FS_CATALOG.'export/'.$export_filename) && !is_link(DIR_FS_CATALOG.'export/'.$export_filename)) {
          // the failed export left an incomplete file, the earlier one stays
          csv_export_discard_file($export_filename);
        }
      }
    break;

    case 'save':
      $configuration_query = xtc_db_query("select configuration_key,configuration_id, configuration_value, use_function,set_function from " . TABLE_CONFIGURATION . " where configuration_group_id = '20' order by sort_order");

      while ($configuration = xtc_db_fetch_array($configuration_query)) {
        if (!isset($_POST[$configuration['configuration_key']])) {
          continue;
        }
        xtc_db_query("UPDATE ".TABLE_CONFIGURATION." SET configuration_value='".xtc_db_input($_POST[$configuration['configuration_key']])."' where configuration_key='".xtc_db_input($configuration['configuration_key'])."'");
      }
      xtc_redirect(xtc_href_link(FILENAME_CSV_BACKEND));
      break;
  }

  $cfg_group_query = xtc_db_query("select configuration_group_title from " . TABLE_CONFIGURATION_GROUP . " where configuration_group_id = '20'");
  $cfg_group = xtc_db_fetch_array($cfg_group_query);

require (DIR_WS_INCLUDES.'head.php');
?>
<script type="text/javascript" src="includes/general.js"></script>
</head>
<body>
  <!-- header //-->
  <?php require(DIR_WS_INCLUDES . 'header.php'); ?>
  <!-- header_eof //-->
  <!-- body //-->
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
        <div class="pageHeadingImage"><?php echo xtc_image(DIR_WS_ICONS.'heading/icon_content.png'); ?></div>
        <div class="flt-l">
        	<div class="pageHeading">CSV Import/Export<br></div>
          <div class="main pdg2 flt-l">Tools</div>
        </div>
        <div class="main pdg2 flt-l" style="margin-left:20px;">
          <a class="button" href="#" onclick="toggleBox('config');"><?php echo CSV_SETUP; ?></a>
        </div>
        <div class="clear div_box brd-none">
          <div id="config" class="longDescription">
          <?php echo xtc_draw_form('configuration', FILENAME_CSV_BACKEND, 'gID=20&action=save'); ?>
          <table class="tableConfig">
          <?php
            $configuration_query = xtc_db_query("select configuration_key,configuration_id, configuration_value, use_function,set_function from " . TABLE_CONFIGURATION . " where configuration_group_id = '20' order by sort_order");

            while ($configuration = xtc_db_fetch_array($configuration_query)) {
              if ($configuration['set_function']) {
                $value_field = xtc_call_set_function($configuration['set_function'], $configuration['configuration_value'], null, ENT_COMPAT);
                if ($value_field === false) {
                  // not a field function, the value stays editable as text
                  $value_field = xtc_draw_input_field($configuration['configuration_key'], $configuration['configuration_value'],'size=40').xtc_get_cfg_function_notice($configuration['set_function']);
                }
              } else {
                $value_field = xtc_draw_input_field($configuration['configuration_key'], $configuration['configuration_value'],'size=40');
              }

              // two switches in this group would share the label ids otherwise; only the ids change, a value may hold the same text
              if (strpos($value_field,'cfg_so_k') !== false) $value_field=preg_replace('/\b(id|for)="cfg_so_k/', '${1}="'.strtolower($configuration['configuration_key']), $value_field);
              if (strpos($value_field,'configuration_value') !== false) $value_field=str_replace('configuration_value',$configuration['configuration_key'],$value_field);

              // a row without language texts, e.g. before the database update removed it, shows its key
              $configuration_key_title = strtoupper($configuration['configuration_key'].'_TITLE');
              $configuration_key_desc = strtoupper($configuration['configuration_key'].'_DESC');
              $configuration_key_title = (defined($configuration_key_title) ? constant($configuration_key_title) : $configuration['configuration_key']);
              $configuration_key_desc = (defined($configuration_key_desc) ? constant($configuration_key_desc) : '&nbsp;');

              echo '<tr>
                      <td class="dataTableConfig col-left">'.$configuration_key_title.'</td>
                      <td class="dataTableConfig col-middle">'.$value_field.'</td>
                      <td class="dataTableConfig col-right">'.$configuration_key_desc.'</td>
                    </tr>';
            }
          ?>
          </table>
          <div class="clear mrg5 txta-r"><?php echo '<input type="submit" class="button" onclick="this.blur();" value="' . BUTTON_SAVE . '"/>'; ?></div>
          </form>
          </div>
          <?php
          if (isset($import)) {
            if (!empty($import[0])) {
              echo '<div class="success_message">';
              if (isset($import[0]['prod_new'])) echo 'new products:'.$import[0]['prod_new'].'<br />';
              if (isset($import[0]['cat_new'])) echo 'new categories:'.$import[0]['cat_new'].'<br />';
              if (isset($import[0]['prod_upd'])) echo 'updated products:'.$import[0]['prod_upd'].'<br />';
              if (isset($import[0]['cat_upd'])) echo 'updated categories:'.$import[0]['cat_upd'].'<br />';
              if (isset($import[0]['cat_touched'])) echo 'touched categories:'.$import[0]['cat_touched'].'<br />';
              if (isset($import[0]['prod_exp'])) echo 'products exported:'.$import[0]['prod_exp'].'<br />';
              if (isset($import[2])) echo $import[2];
              echo '</div>';
            }

            if (is_array($import[1]) && isset($import[1][0]) && $import[1][0] != ''){
              echo '<div class="error_message">';
              for ($i=0, $ic=count($import[1]); $i<$ic; $i++) {
                echo $import[1][$i].'<br />';
              }
              echo '</div>';
            }
          }
          ?>
          <div class="pageHeading mrg5">Import</div>
          <div class="div_box mrg5"><?php echo TEXT_IMPORT; ?>
            <div class="mrg5"><?php echo UPLOAD; ?></div>
    
            <?php echo xtc_draw_form('upload',FILENAME_CSV_BACKEND,'action=upload','post','enctype="multipart/form-data"');
            echo '<div class="mrg5">'.xtc_draw_file_field('file_upload').'</div>';
            echo '<div class="mrg5"><input type="submit" class="button" onclick="this.blur();" value="' . BUTTON_UPLOAD . '"/></div>';
            ?>
            </form>
     
            <div class="mrg5"><?php echo SELECT; ?></div>
    
            <?php
            $files = array();
            echo xtc_draw_form('import',FILENAME_CSV_BACKEND,'action=import','post','enctype="multipart/form-data"');
            if ($dir= opendir(DIR_FS_CATALOG.'import/')) {
              while (($file = readdir($dir)) !== false) {
                if (is_file(DIR_FS_CATALOG.'import/'.$file) and ($file !=".htaccess")) {
                  $size=filesize(DIR_FS_CATALOG.'import/'.$file);
                  $files[] = array( 'id' => $file, 'text' => $file.' | '.xtc_format_filesize($size));
                }
              }
              closedir($dir);
            }
            echo '<div class="mrg5">'.xtc_draw_pull_down_menu('select_file', array_merge(array(array('id'=>'', 'text' => TEXT_SELECT)), $files),'').'</div>';
            echo '<div class="mrg5"><input type="submit" class="button" onclick="this.blur();" value="' . BUTTON_IMPORT . '"/></div>';
            ?>
            </form>
          </div>
          
          <div class="pageHeading mrg5">Export</div>
          <div class="div_box mrg5"><?php echo TEXT_EXPORT; ?>
            <?php echo xtc_draw_form('export',FILENAME_CSV_BACKEND,'action=export','post','enctype="multipart/form-data"');
            $content=array();
            $content[]=array('id'=>'products','text'=>TEXT_PRODUCTS);
            echo '<div class="mrg5">'.xtc_draw_pull_down_menu('select_content',$content,'products').'</div>';
            echo '<div class="mrg5"><input type="submit" class="button" onclick="this.blur();" value="' . BUTTON_EXPORT . '"/></div>';
            ?>
            </form>
          </div>
          
        </div>
      </td>
    <!-- body_text_eof //-->
    </tr>
  </table>
<!-- body_eof //-->

<!-- footer //-->
<?php require(DIR_WS_INCLUDES . 'footer.php'); ?>
<!-- footer_eof //-->
</body>
</html>
<?php require(DIR_WS_INCLUDES . 'application_bottom.php'); ?>