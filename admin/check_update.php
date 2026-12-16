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

// include needed functions
require_once(DIR_FS_INC.'check_version_update.inc.php');
require_once(DIR_FS_INC.'filter_external_html.inc.php');
require_once(DIR_FS_INC.'admin_action_token.inc.php');

// include needed classes
require_once(DIR_FS_CATALOG.'includes/classes/modified_api.php');

$action = (isset($_GET['action']) ? $_GET['action'] : '');

function rrmdir($dir) {
  $path = DIR_FS_CATALOG.rtrim($dir, DIRECTORY_SEPARATOR);
  // a link is removed itself, its target stays untouched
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

// writes the package into the stream and follows a redirect only to modified-shop.org over https
function check_update_fetch_package($url, $stream) {
  for ($redirects = 0; $redirects <= 5 && $url != ''; $redirects++) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_FILE, $stream);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_HEADER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    $result = curl_exec($ch);
    $httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($result !== false && $httpStatus >= 200 && $httpStatus < 300) {
      return true;
    }
    if ($result === false || $httpStatus < 300 || $httpStatus >= 400) {
      trigger_error('Could not download installer. Exit with Status: '.$httpStatus.((curl_errno($ch) > 0) ? ' ('.curl_error($ch).')' : ''), E_USER_WARNING);
      return false;
    }

    // the body of the redirect is no part of the package
    $url = filter_external_url(curl_getinfo($ch, CURLINFO_REDIRECT_URL), array('https'), true);
    if (!ftruncate($stream, 0) || !rewind($stream)) {
      return false;
    }
  }

  trigger_error('Could not download installer. The redirect was not accepted.', E_USER_WARNING);
  return false;
}

// false when the new installer is in place, else the message
function install_update_package($response) {
  // an existing stage may belong to another run, so it is neither reused nor deleted
  $stage = 'download/installer-update';
  if (!@mkdir(DIR_FS_CATALOG.$stage, 0700)) {
    return sprintf(ERROR_CREATE_UPDATE_STAGE, $stage);
  }

  // save install
  $downloaded = false;
  $fp = @fopen(DIR_FS_CATALOG.$stage.'/'.$response['filename'], 'wb');
  if ($fp !== false) {
    $downloaded = check_update_fetch_package($response['download'], $fp);
    fclose($fp);
  }
  if ($downloaded === false) {
    rrmdir($stage);
    return ERROR_UPDATE_NOT_POSSIBLE;
  }

  // extract install
  $extracted = false;
  $zip = new ZipArchive();
  if ($zip->open(DIR_FS_CATALOG.$stage.'/'.$response['filename']) === true) {
    $extracted = $zip->extractTo(DIR_FS_CATALOG.$stage.'/install');
    $zip->close();
  }

  // the old installer stays in place until the new one is complete
  $installer = DIR_FS_CATALOG.'_installer';
  $previous = DIR_FS_CATALOG.$stage.'/previous';
  $shoproot = DIR_FS_CATALOG.$stage.'/install/_installer';
  if ($extracted !== true
      || !is_file($shoproot.'/autoupdate.php')
      || !is_file($shoproot.'/includes/application_top.php')
      )
  {
    $error = ERROR_CORRUPTED_FILE;
  } elseif ((file_exists($installer) || is_link($installer)) && !rename($installer, $previous)) {
    $error = ERROR_MOVE_INSTALLER;
  } elseif (!rename($shoproot, $installer)) {
    if ((file_exists($previous) || is_link($previous)) && !rename($previous, $installer)) {
      // the stage keeps the old installer
      return sprintf(ERROR_RESTORE_INSTALLER, $stage.'/previous', $stage);
    }
    $error = ERROR_REPLACE_INSTALLER;
  } else {
    $error = false;
  }

  // cleanup, together with the old installer
  rrmdir($stage);

  return $error;
}

// the update starts from the form of this page only, with its own token also when the CSRF check is off
if (isset($_GET['action'])
    && $_GET['action'] == 'autoupdate'
    && isset($_POST['autoupdate'])
    && (!isset($_POST['admin_action_token']) || !admin_action_token($_POST['admin_action_token']))
    )
{
  $messageStack->add_session((defined('ERROR_ADMIN_ACTION_TOKEN') ? ERROR_ADMIN_ACTION_TOKEN : 'The form has expired. Reload the page and try again.'), 'warning');
  xtc_redirect(xtc_href_link(basename($PHP_SELF)));
}

if (isset($_GET['action'])
    && $_GET['action'] == 'autoupdate'
    && isset($_POST['autoupdate'])
    )
{
  if (class_exists('ZipArchive')) {
    modified_api::reset();
    $response = modified_api::request('modified/version/install/installer');
    
    // the package comes from modified-shop.org and is stored under its plain file name
    if (is_array($response) && isset($response['download'])) {
      $response['download'] = filter_external_url($response['download'], array('https'), true);
    }

    if (is_array($response)
        && isset($response['download'])
        && isset($response['filename'])
        && is_string($response['filename'])
        && preg_match('/^[A-Za-z0-9_][A-Za-z0-9._-]*\.zip$/D', $response['filename'])
        && strpos($response['download'], 'https://') === 0
        )
    {
      $error = install_update_package($response);
      if ($error === false) {
        // redirect
        $_SESSION['auth'] = true;
        xtc_redirect(xtc_href_link('../_installer/autoupdate.php'));
      }
      $messageStack->add_session($error);
      xtc_redirect(xtc_href_link(basename($PHP_SELF)));
    }
  }

  $messageStack->add_session(ERROR_UPDATE_NOT_POSSIBLE);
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
                      <td class="dataTableHeadingContent"><?php echo encode_htmlspecialchars((string)$heading); ?></td>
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
                          <td class="dataTableContent"><?php echo encode_htmlspecialchars((string)$data['title']); ?></td>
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
                          <td class="dataTableContent txta-r"><?php echo encode_htmlspecialchars((string)$data['shop']); ?></td>
                          <td class="dataTableContent txta-r"><?php echo encode_htmlspecialchars((string)$data['version']); ?></td> 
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
                      $heading[] = array('text' => '<b>' . encode_htmlspecialchars((string)$mInfo->title) . '</b>');
                      // the update link of the shop is built here, a module link has to lead to modified-shop.org
                      if ($mInfo->module == 'shop') {
                        $mInfo->link = (($mInfo->link != '') ? xtc_href_link(basename($PHP_SELF), 'action=autoupdate') : '');
                      } else {
                        $mInfo->link = encode_htmlspecialchars(filter_external_url((string)$mInfo->link, array('https'), true));
                      }
                      if ($mInfo->update) {
                        $contents[] = array('align' => 'center', 'text' => TEXT_INFO_UPDATE_NEEDED);
                        if ($mInfo->link != '') {
                          if ($mInfo->module == 'shop') {
                            $contents[] = array('align' => 'center', 'text' => xtc_draw_form('autoupdate', basename($PHP_SELF), 'action=autoupdate') . xtc_draw_hidden_field('autoupdate', '1') . xtc_draw_hidden_field('admin_action_token', admin_action_token()) . '<input type="submit" class="button" onclick="this.blur();" value="' . BUTTON_AUTOUPDATER . '"/></form>');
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