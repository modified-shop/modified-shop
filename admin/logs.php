<?php
  /* --------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   --------------------------------------------------------------
   Released under the GNU General Public License
   --------------------------------------------------------------*/
  
  require('includes/application_top.php');
  require_once(DIR_FS_INC.'admin_form_posted.inc.php');
  require_once(DIR_WS_FUNCTIONS.'log_files.php');
  
  $exts = logs_file_extensions();

  $action = (isset($_GET['action']) ? $_GET['action'] : '');
  if (xtc_not_null($action)) {
    switch ($action) {
      case 'download':
        $log_file = logs_file_path(isset($_GET['file']) ? $_GET['file'] : '');
        if ($log_file !== false) {
          if ($fp = fopen($log_file, 'rb')) {
            $buffer = stream_get_contents($fp);
            fclose($fp);
            header('Content-type: application/x-octet-stream');
            header('Content-disposition: attachment; filename=' . preg_replace('/[^a-zA-Z0-9_.-]/', '_', $_GET['file']));
            echo $buffer;
            exit;
          }
        }
        $messageStack->add(ERROR_DOWNLOAD_LINK_NOT_ACCEPTABLE, 'error');
        break;
        
      case 'deleteconfirm':
        // only a listed file, never a folder or the log directory itself
        $log_path = logs_file_path(isset($_GET['file']) ? $_GET['file'] : '');
        if (!admin_form_posted() || $log_path === false || !is_readable($log_path)) {
          xtc_redirect(xtc_href_link(FILENAME_LOGS));
        }

        // the entry itself and nothing below it, also when it was replaced since the check
        if (@unlink(DIR_FS_LOG . $_GET['file'])) {
          $messageStack->add_session(SUCCESS_LOG_DELETED, 'success');
          xtc_redirect(xtc_href_link(FILENAME_LOGS));
        }
        $messageStack->add(ERROR_FILE_NOT_REMOVEABLE, 'error');
        break;
        
      case 'dellog':
        if (!admin_form_posted()) {
          xtc_redirect(xtc_href_link(FILENAME_LOGS));
        }
        logs_delete_all();
        xtc_redirect(xtc_href_link(FILENAME_LOGS));
        break;
    }
  }

  // check if the backup directory exists
  $dir_ok = false;
  if (is_dir(DIR_FS_LOG)) {
    $dir_ok = true;
    if (!is_writeable(DIR_FS_LOG)) {
      $messageStack->add(ERROR_LOG_DIRECTORY_NOT_WRITEABLE, 'error');
    }
  } else {
    $messageStack->add(ERROR_LOG_DIRECTORY_DOES_NOT_EXIST, 'error');
  }

  require (DIR_WS_INCLUDES.'head.php');
?>  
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
          <div class="pageHeading pdg2 flt-l">
            <?php echo HEADING_TITLE; ?><br />
            <div class="main pdg2 flt-l">Tools</div>
          </div>
          <div class="main pdg2 flt-l" style="padding-left:30px;">
          <?php
            echo xtc_draw_form('configuration', FILENAME_LOGS, 'action=dellog');
            echo '<input type="submit" class="button" onclick="this.blur();" value="' . BUTTON_DELETE_LOGS . '"/></form>';
          ?>
          </div>
          <table class="tableCenter">
            <tr>
              <td class="boxCenterLeft">
                <table class="tableBoxCenter collapse">
                  <?php
                    if ($dir_ok) {
                      $dir = dir(DIR_FS_LOG);
                      $contents_array = array();
                      // a file named 0 must not end the listing
                      while (($file = $dir->read()) !== false) {
                        // the list offers only what the download can read
                        $log_path = logs_file_path($file);
                        if ($log_path !== false && is_readable($log_path)) {
                          foreach ($exts as $value) {
                            if (xtc_CheckExt($file, $value)) {
                              $contents_array[(date('Y-m-d', filemtime(rtrim($dir->path, '/').'/'.$file)))][] = $file;
                            }
                          }
                        }
                      }
                      ksort($contents_array);
                      $contents_array = array_reverse($contents_array);
                      if (count($contents_array) > 0) {
                        foreach ($contents_array as $date => $contents) {
                          ?>
                          <tr class="dataTableHeadingRow">
                            <td class="dataTableHeadingContent"><?php echo HEADING_TITLE; ?></td>
                            <td class="dataTableHeadingContent txta-c"><?php echo xtc_date_short($date); ?></td>
                            <td class="dataTableHeadingContent txta-r"><?php echo TABLE_HEADING_FILE_SIZE; ?></td>
                          </tr>
                          <?php
                          sort($contents);
                          for ($files = 0, $count = sizeof($contents); $files < $count; $files++) {
                            $entry = $contents[$files];
                            if ((!isset($_GET['file']) || ($_GET['file'] == $entry)) && !isset($buInfo)) {
                              $file_array['file'] = $entry;
                              $buInfo = new objectInfo($file_array);
                              // the object trims its values, the name stays as the directory has it
                              $buInfo->file = $entry;
                            }
                            if (isset($buInfo) && is_object($buInfo) && ($entry == $buInfo->file)) {
                              echo '<tr class="dataTableRowSelected" onmouseover="this.style.cursor=\'pointer\'">' . "\n";
                              $onclick_link = 'file=' . rawurlencode($buInfo->file) . '&action=download';
                            } else {
                              echo '<tr class="dataTableRow" onmouseover="this.className=\'dataTableRowOver\';this.style.cursor=\'pointer\'" onmouseout="this.className=\'dataTableRow\'">' . "\n";
                              $onclick_link = 'file=' . rawurlencode($entry);
                            }
                            ?>
                              <td class="dataTableContent" onclick="document.location.href='<?php echo xtc_href_link(FILENAME_LOGS, $onclick_link); ?>'"><?php echo '<a href="' . xtc_href_link(FILENAME_LOGS, 'action=download&file=' . rawurlencode($entry)) . '">' . xtc_image(DIR_WS_ICONS . 'file_download.gif', ICON_FILE_DOWNLOAD) . '</a>&nbsp;' . encode_htmlspecialchars($entry, ENT_COMPAT | ENT_SUBSTITUTE); ?></td>
                              <td class="dataTableContent txta-c" onclick="document.location.href='<?php echo xtc_href_link(FILENAME_LOGS, $onclick_link); ?>'"><?php echo date(PHP_DATE_TIME_FORMAT, filemtime(DIR_FS_LOG . $entry)); ?></td>
                              <td class="dataTableContent txta-r" onclick="document.location.href='<?php echo xtc_href_link(FILENAME_LOGS, $onclick_link); ?>'"><?php echo number_format(filesize(DIR_FS_LOG . $entry)); ?> bytes</td>
                            </tr>
                            <?php
                          }
                          echo '<tr><td colspan="3">&nbsp;</td></tr>';
                        }
                      } else {
                        ?>
                        <tr class="dataTableHeadingRow">
                          <td class="dataTableHeadingContent"><?php echo TABLE_HEADING_TITLE; ?></td>
                          <td class="dataTableHeadingContent txta-c"><?php echo TABLE_HEADING_FILE_DATE; ?></td>
                          <td class="dataTableHeadingContent txta-r"><?php echo TABLE_HEADING_FILE_SIZE; ?></td>
                        </tr>
                        <?php
                      }
                      $dir->close();
                    }
                  ?>
                </table>
                <div class="smallText pdg2 flt-l"><?php echo TEXT_LOG_DIRECTORY . ' ' . DIR_FS_LOG; ?></div>
              </td>
              <?php
                $heading = array();
                $contents = array();
                switch ($action) {
                  case 'delete':
                    // the file of the link can be gone by now
                    if (!isset($buInfo) || !is_object($buInfo)) {
                      break;
                    }
                    $heading[] = array('text' => '<b>' . encode_htmlspecialchars($buInfo->file, ENT_COMPAT | ENT_SUBSTITUTE) . '</b>');
                    $contents = array('form' => xtc_draw_form('delete', FILENAME_LOGS, 'file=' . rawurlencode($buInfo->file) . '&action=deleteconfirm'));
                    $contents[] = array('text' => TEXT_DELETE_INTRO);
                    $contents[] = array('text' => '<br /><b>' . encode_htmlspecialchars($buInfo->file, ENT_COMPAT | ENT_SUBSTITUTE) . '</b>');
                    $contents[] = array('align' => 'center', 'text' => '<br /><input type="submit" class="button" onclick="this.blur();" value="' . BUTTON_DELETE . '"/> <a class="button" onclick="this.blur();" href="' . xtc_href_link(FILENAME_LOGS, 'file=' . rawurlencode($buInfo->file)) . '">' . BUTTON_CANCEL . '</a><br/><br/>');
                    break;

                  default:
                    if (isset($buInfo) && is_object($buInfo)) {
                      $heading[] = array('text' => '<b>' . encode_htmlspecialchars($buInfo->file, ENT_COMPAT | ENT_SUBSTITUTE) . '</b>');
                      $contents[] = array('align' => 'center', 'text' => '<a class="button" onclick="this.blur();" href="' . xtc_href_link(FILENAME_LOGS, 'file=' . rawurlencode($buInfo->file) . '&action=delete') . '">' . BUTTON_DELETE . '</a>'. '&nbsp;<a class="button" onclick="this.blur();" href="' . xtc_href_link(FILENAME_LOGS, 'file=' . rawurlencode($buInfo->file) . '&action=download') . '">' . 'Download' . '</a><br/><br/>');
                    }
                    break;
                }
                if ( (xtc_not_null($heading)) && (xtc_not_null($contents)) ) {
                  echo '            <td class="boxRight">' . "\n";

                  $box = new box;
                  echo $box->infoBox($heading, $contents);
                  echo '            </td>' . "\n";
                }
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