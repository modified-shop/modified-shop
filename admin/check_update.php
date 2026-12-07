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
  (c) 2003 nextcommerce (start.php,v 1.6 2003/08/19); www.nextcommerce.org
  (c) 2006 XT-Commerce (credits.php 1263 2005-09-30)

  Released under the GNU General Public License
--------------------------------------------------------------*/

require ('includes/application_top.php');
require_once(DIR_FS_INC.'admin_action_token.inc.php');
require_once(DIR_FS_INC.'filter_external_html.inc.php');

// include needed functions
require_once(DIR_FS_INC.'check_version_update.inc.php');

// include needed classes
require_once(DIR_FS_CATALOG.'includes/classes/modified_api.php');

$action = (isset($_GET['action']) ? $_GET['action'] : '');


  function rrmdir($dir) {
    $path = DIR_FS_CATALOG.rtrim($dir, DIRECTORY_SEPARATOR);
    if (is_link($path) || is_file($path)) {
      unlink($path);
    } elseif (is_dir($path)) {
      foreach (new DirectoryIterator($path) as $file) {
        if (!$file->isDot()) {
          rrmdir($dir.DIRECTORY_SEPARATOR.$file->getFilename());
        }
      }
      rmdir($path);
    }
  }

  function installer_package_url($url) {
    return is_string($url)
           && preg_match('~^https://(?:[A-Za-z0-9-]+\.)*modified-shop\.org(?:[/?][\x21-\x7E]*)?$~D', $url)
           && strpos($url, '\\') === false;
  }

  function installer_package_name($name) {
    return is_string($name) && preg_match('/^[A-Za-z0-9_][A-Za-z0-9._-]*\.zip$/D', $name);
  }

  function installer_package_fetch($url, $stream = null, $timeout = 10) {
    for ($redirects = 0; $redirects <= 5 && installer_package_url($url); $redirects++) {
      $handle = curl_init($url);
      if ($handle === false) {
        return false;
      }

      curl_setopt_array($handle, array(
        CURLOPT_RETURNTRANSFER => $stream === null,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_USERAGENT => 'modified.eCommerce.Shopsoftware'
      ));
      if ($stream !== null) {
        curl_setopt($handle, CURLOPT_FILE, $stream);
      }
      $result = curl_exec($handle);
      $status = curl_getinfo($handle, CURLINFO_HTTP_CODE);
      if ($result !== false && $status >= 200 && $status < 300) {
        return $result;
      }
      if ($result === false || $status < 300 || $status >= 400 || !defined('CURLINFO_REDIRECT_URL')) {
        return false;
      }

      $url = curl_getinfo($handle, CURLINFO_REDIRECT_URL);
      if ($stream !== null && (!ftruncate($stream, 0) || !rewind($stream))) {
        return false;
      }
    }

    return false;
  }

  function installer_package_extract($archive, $directory) {
    $zip = new ZipArchive();
    if ($zip->open($archive, ZipArchive::CHECKCONS) !== true) {
      return false;
    }

    for ($i = 0; $i < $zip->numFiles; $i++) {
      $entry = $zip->getNameIndex($i);
      if (!is_string($entry)
          || $entry === ''
          || strpbrk($entry, "\\:\x00") !== false
          || $entry[0] === '/'
          || preg_match('~(?:^|/)\.{1,2}(?:/|$)~', $entry)
          ) {
        $zip->close();
        return false;
      }

      if (method_exists($zip, 'getExternalAttributesIndex')
          && $zip->getExternalAttributesIndex($i, $system, $attributes)
          && $system == 3
          && (($attributes >> 16) & 0170000) == 0120000
          ) {
        $zip->close();
        return false;
      }
    }

    $extracted = $zip->extractTo($directory);
    return $zip->close() && $extracted;
  }

function install_update_package($response) {
  if (!isset($response['download'], $response['filename'])
      || !installer_package_url($response['download'])
      || !installer_package_name($response['filename'])
      ) {
    return defined('ERROR_UPDATE_NOT_POSSIBLE') ? ERROR_UPDATE_NOT_POSSIBLE : 'Automatic update is unavailable.';
  }

  $stage = 'download/installer-update';
  if (!@mkdir(DIR_FS_CATALOG.$stage, 0700)) {
    return defined('ERROR_CREATE_DIRECTORY') ? ERROR_CREATE_DIRECTORY : 'Could not create the update directory.';
  }

  $archive = DIR_FS_CATALOG.$stage.'/'.$response['filename'];
  $stream = @fopen($archive, 'wb');
  $downloaded = false;
  if ($stream !== false) {
    $downloaded = installer_package_fetch($response['download'], $stream);
    fclose($stream);
  }

  $destination = DIR_FS_CATALOG.'_installer';
  $previous = DIR_FS_CATALOG.$stage.'/previous';
  $extracted = DIR_FS_CATALOG.$stage.'/install';
  $replacement = $extracted.'/_installer';
  $error = false;

  if ($downloaded === false
      || !installer_package_extract($archive, $extracted)
      || !is_file($replacement.'/autoupdate.php')
      || !is_file($replacement.'/includes/application_top.php')
      ) {
    $error = defined('ERROR_CORRUPTED_FILE') ? ERROR_CORRUPTED_FILE : 'The updater package could not be read.';
  } elseif ((file_exists($destination) || is_link($destination)) && !rename($destination, $previous)) {
    $error = 'Could not move the existing installer.';
  } elseif (!rename($replacement, $destination)) {
    if ((file_exists($previous) || is_link($previous)) && !rename($previous, $destination)) {
      return 'Could not replace the installer. The previous installer is in download/installer-update/previous.';
    }
    $error = 'Could not install the updater package.';
  }

  rrmdir($stage);
  return $error;
}

if ($action === 'autoupdate') {
  if (!isset($_SERVER['REQUEST_METHOD'], $_POST['autoupdate'], $_POST['admin_action_token'])
      || $_SERVER['REQUEST_METHOD'] !== 'POST'
      || !admin_action_token($_POST['admin_action_token'])) {
    $messageStack->add_session((defined('ERROR_ADMIN_ACTION_TOKEN') ? ERROR_ADMIN_ACTION_TOKEN : 'The form has expired. Reload the page and try again.'), 'warning');
    xtc_redirect(xtc_href_link(basename($PHP_SELF)));
  }

  $error = defined('ERROR_UPDATE_NOT_POSSIBLE') ? ERROR_UPDATE_NOT_POSSIBLE : 'Automatic update is unavailable.';
  if (class_exists('ZipArchive') && function_exists('curl_init')) {
    modified_api::reset();
    $response = modified_api::request('modified/version/install/installer');
    if (is_array($response)) {
      $error = install_update_package($response);
    }
  }

  if ($error === false) {
    $_SESSION['auth'] = true;
    xtc_redirect(xtc_href_link('../_installer/autoupdate.php'));
  }
  $messageStack->add_session($error);
  xtc_redirect(xtc_href_link(basename($PHP_SELF)));
}

$content = check_version_update(false);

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
          <div class="pageHeadingImage"><?php echo xtc_image(DIR_WS_ICONS.'heading/icon_news.png'); ?></div>
          <div class="pageHeading pdg2"><?php echo HEADING_TITLE; ?></div>
          <span class="main"><?php echo HEADING_SUBTITLE; ?></span>
          <div class="clear"></div>
            
          <table class="tableCenter">      
            <tr>
              <td class="boxCenterLeft">
                <table class="tableBoxCenter collapse">
                  <?php            
                  foreach ($content['details'] as $heading => $modules) {
                    ?>
                    <tr class="dataTableHeadingRow">
                      <td class="dataTableHeadingContent"><?php echo filter_external_text((string)$heading, $_SESSION['language_charset']); ?></td>
                      <td class="dataTableHeadingContent txta-c" style="width:10%;"><?php echo TEXT_HEADING_INSTALLED; ?></td>
                      <td class="dataTableHeadingContent txta-c" style="width:10%;"><?php echo TEXT_HEADING_STATUS; ?></td>
                      <td class="dataTableHeadingContent txta-r" style="width:15%;"><?php echo TEXT_HEADING_VERSION_INTEGRATED; ?></td>
                      <td class="dataTableHeadingContent txta-r" style="width:15%;"><?php echo TEXT_HEADING_VERSION_AVAILABLE; ?></td>
                      <td class="dataTableHeadingContent txta-r" style="width:10%;"><?php echo TEXT_HEADING_ACTION; ?></td>
                    </tr>
                    <?php
                    foreach ($modules as $module => $data) {
                      if (!is_array($data) || !preg_match('/^[A-Za-z0-9_]+$/D', (string)$module)) {
                        continue;
                      }
                      if (!isset($data['path']) || is_file(DIR_FS_CATALOG.$data['path'])) {
                        $data['module'] = $module;
                
                        if ((!isset($_GET['module']) || (isset($_GET['module']) && ($_GET['module'] == $data['module']))) && !isset($mInfo)) {
                          $mInfo = new objectInfo($data);
                        }
  
                        if (isset($mInfo) && is_object($mInfo) && ($data['module'] == $mInfo->module) ) {
                          echo '<tr class="dataTableRowSelected" onmouseover="this.style.cursor=\'pointer\'" onclick="document.location.href=\'' . xtc_href_link(basename($PHP_SELF), 'module=' . $mInfo->module . '&action=edit') . '\'">' . "\n";
                        } else {
                          echo '<tr class="dataTableRow" onmouseover="this.className=\'dataTableRowOver\';this.style.cursor=\'pointer\'" onmouseout="this.className=\'dataTableRow\'" onclick="document.location.href=\'' . xtc_href_link(basename($PHP_SELF), 'module=' . $data['module']) . '\'">' . "\n";
                        }
                        ?>
                          <td class="dataTableContent"><?php echo filter_external_text((string)$data['title'], $_SESSION['language_charset']); ?></td>
                          <td class="dataTableContent txta-c">
                            <?php 
                            if ($data['installed'] == '1') {
                              echo xtc_image(DIR_WS_IMAGES . 'icon_status_green.gif', IMAGE_ICON_STATUS_INSTALLED, 12, 12, 'style="margin-left: 5px;"');
                            } elseif ($data['installed'] == '2') {
                              echo xtc_image(DIR_WS_IMAGES . 'icon_status_yellow.gif', IMAGE_ICON_STATUS_INACTIVE, 12, 12, 'style="margin-left: 5px;"');
                            } else {
                              echo xtc_image(DIR_WS_IMAGES . 'icon_status_red.gif', IMAGE_ICON_STATUS_NOT_INSTALLED, 12, 12, 'style="margin-left: 5px;"');
                            }
                            ?>
                          </td>
                          <td class="dataTableContent txta-c">
                            <?php 
                            if ($data['shop'] == 'undefined') {
                              echo xtc_image(DIR_WS_IMAGES . 'icon_status_yellow.gif', IMAGE_ICON_STATUS_UPDATE, 12, 12, 'style="margin-left: 5px;"');
                            } elseif ($data['update']) {
                              echo xtc_image(DIR_WS_IMAGES . 'icon_status_red.gif', IMAGE_ICON_STATUS_UPDATE, 12, 12, 'style="margin-left: 5px;"');
                            } else {
                              echo xtc_image(DIR_WS_IMAGES . 'icon_status_green.gif', IMAGE_ICON_STATUS_OK, 12, 12, 'style="margin-left: 5px;"');
                            }
                            ?>
                          </td>
                          <td class="dataTableContent txta-r"><?php echo filter_external_text((string)$data['shop'], $_SESSION['language_charset']); ?></td>
                          <td class="dataTableContent txta-r"><?php echo filter_external_text((string)$data['version'], $_SESSION['language_charset']); ?></td> 
                          <td class="dataTableContent txta-r"><?php if (isset($mInfo) && is_object($mInfo) && ($data['module'] == $mInfo->module) ) { echo xtc_image(DIR_WS_IMAGES . 'icon_arrow_right.gif', ICON_ARROW_RIGHT); } else { echo '<a href="' . xtc_href_link(basename($PHP_SELF), 'module=' . $data['module']) . '">' . xtc_image(DIR_WS_IMAGES . 'icon_arrow_grey.gif', IMAGE_ICON_INFO) . '</a>'; } ?>&nbsp;</td>
                        </tr>
                        <?php
                      }
                    }
                    echo '<tr><td colspan="5" style="height:35px;">&nbsp;</td></tr>';
                  }
                  ?>
                </table>
              </td>
              <?php
                $heading = array();
                $contents = array();
                switch ($action) {
                  default:
                    if (isset($mInfo) && is_object($mInfo)) {
                      $heading[] = array('text' => '<b>' . filter_external_text((string)$mInfo->title, $_SESSION['language_charset']) . '</b>');
                      // the update link of the shop is built here, a module link has to lead to modified-shop.org
                      if ($mInfo->module == 'shop') {
                        $mInfo->link = (($mInfo->link != '') ? xtc_href_link(basename($PHP_SELF), 'action=autoupdate') : '');
                      } else {
                        $mInfo->link = filter_external_text(filter_external_url((string)$mInfo->link, array('https'), true));
                      }
                      if ($mInfo->update) {
                        $contents[] = array('align' => 'center', 'text' => TEXT_INFO_UPDATE_NEEDED);
                        if ($mInfo->link != '') {
                          if ($mInfo->module == 'shop') {
                            $contents[] = array('align' => 'center', 'text' => xtc_draw_form('autoupdate', basename($PHP_SELF), 'action=autoupdate') . xtc_draw_hidden_field('autoupdate', '1') . xtc_draw_hidden_field('admin_action_token', admin_action_token()) . '<input type="submit" class="button" value="' . BUTTON_AUTOUPDATER . '"/></form>');
                          } else {
                            $contents[] = array('align' => 'center', 'text' => '<a class="button" target="_blank" onclick="this.blur();" href="' . $mInfo->link . '">' . BUTTON_MODULE_DOWNLOAD . '</a>');
                          }
                        }
                        $contents[] = array('align' => 'center', 'text' => '<a class="button" onclick="this.blur();" href="' . xtc_href_link('support.php', 'module='.$mInfo->module) . '">' . BUTTON_OFFER . '</a>');
                      } else {
                        $contents[] = array('align' => 'center', 'text' => TEXT_INFO_UPDATE_OK);
                        if ($mInfo->link != '') {
                          $contents[] = array('align' => 'center', 'text' => '<a class="button" target="_blank" onclick="this.blur();" href="' . $mInfo->link . '">' . BUTTON_MODULE_DOWNLOAD . '</a>');
                        }
                      }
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
  </body>
</html>
<?php require(DIR_WS_INCLUDES . 'application_bottom.php'); ?>