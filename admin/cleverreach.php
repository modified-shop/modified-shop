<?php
  /* --------------------------------------------------------------
   $Id: cleverreach.php 4200 2013-01-10 19:47:11Z Tomcraft1980 $

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   --------------------------------------------------------------
   based on: 
   (c) 2000-2001 The Exchange Project 
   (c) 2002-2003 osCommerce coding standards (a typical file) www.oscommerce.com
   (c) 2003  nextcommerce (start.php,1.5 2004/03/17); www.nextcommerce.org
   (c) 2003 XT-Commerce
   
   Released under the GNU General Public License 
   --------------------------------------------------------------*/

require ('includes/application_top.php');

if (defined('MODULE_CLEVERREACH_STATUS')) {
  // include needed classes
  require_once(DIR_FS_EXTERNAL.'CleverReach/classes/cleverreach_connection.php');
  include_once(DIR_FS_LANGUAGES.$_SESSION['language'].'/modules/system/cleverreach.php');

  $cleverreach = new cleverreach_connection();

  $action = ((isset($_GET['action']) && is_string($_GET['action'])) ? $_GET['action'] : '');
  switch ($action) {
    case 'connect':
      $return_url = xtc_href_link(FILENAME_CLEVERREACH, 'action=connect_return', 'SSL', false);
      if (strpos($return_url, 'https://') !== 0) {
        $messageStack->add_session(MODULE_CLEVERREACH_TEXT_CONNECT_HTTPS, 'error');
        xtc_redirect(xtc_href_link(FILENAME_CLEVERREACH));
      }
      $state = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
      $_SESSION['cleverreach_connect'] = array('state' => $state, 'time' => time());
      xtc_redirect($cleverreach->connect_url($return_url, $state, $_SESSION['language_code']));
      break;

    case 'connect_return':
      // the one-time state of this session stands in for the form token: CleverReach sends the merchant back by link
      $connect = ((isset($_SESSION['cleverreach_connect']) && is_array($_SESSION['cleverreach_connect'])) ? $_SESSION['cleverreach_connect'] : array());
      unset($_SESSION['cleverreach_connect']);

      if (!isset($connect['state'], $connect['time'], $_GET['state'])
          || !is_string($_GET['state'])
          || !hash_equals($connect['state'], $_GET['state'])
          || $connect['time'] < time() - cleverreach_connection::CONNECT_TTL
          )
      {
        $messageStack->add_session(MODULE_CLEVERREACH_TEXT_CONNECT_EXPIRED, 'error');
      } elseif (!isset($_GET['code']) || !is_string($_GET['code']) || $_GET['code'] == '') {
        $messageStack->add_session(MODULE_CLEVERREACH_TEXT_CONNECT_DENIED, 'error');
      } elseif ($cleverreach->exchange($_GET['code']) === true) {
        $messageStack->add_session(MODULE_CLEVERREACH_TEXT_CONNECTED, 'success');

        // without the webhook the shop misses unsubscriptions made at CleverReach, a failure keeps the connection;
        // a stored hook may belong to the connection before, CleverReach may have dropped it
        if (defined('MODULE_CLEVERREACH_WEBHOOK_TOKEN')) {
          $installed = $cleverreach->sync_webhook(true);
          if ($cleverreach->group_kept != '') {
            // saving the new group again moves the hook
            $messageStack->add_session(sprintf(MODULE_CLEVERREACH_TEXT_WEBHOOK_MOVE_ERROR, (int)$cleverreach->group_kept), 'warning');
          } elseif ($installed !== null) {
            $messageStack->add_session($cleverreach->webhook_text($installed), (($installed === true) ? 'success' : 'warning'));
          }
        }
      } else {
        $messageStack->add_session(sprintf(MODULE_CLEVERREACH_TEXT_CONNECT_ERROR, encode_htmlspecialchars($cleverreach->error_text())), 'error');
      }
      xtc_redirect(xtc_href_link(FILENAME_CLEVERREACH));
      break;

    case 'renew':
      if ($cleverreach->renew_now() === true) {
        $token = $cleverreach->token();
        $messageStack->add_session(sprintf(MODULE_CLEVERREACH_TEXT_RENEW_SUCCESS, xtc_datetime_short(date('Y-m-d H:i:s', $token['expires']))), 'success');
      } else {
        $messageStack->add_session(sprintf(MODULE_CLEVERREACH_TEXT_RENEW_ERROR, encode_htmlspecialchars($cleverreach->error_text())), 'error');
      }
      xtc_redirect(xtc_href_link(FILENAME_CLEVERREACH));
      break;

    case 'disconnect':
      if ($cleverreach->disconnect() === true) {
        $messageStack->add_session(MODULE_CLEVERREACH_TEXT_DISCONNECTED, 'success');
      } elseif ($cleverreach->changed === true) {
        $messageStack->add_session(MODULE_CLEVERREACH_TEXT_DISCONNECT_CHANGED, 'warning');
      } else {
        $messageStack->add_session(sprintf(MODULE_CLEVERREACH_TEXT_DISCONNECT_ERROR, encode_htmlspecialchars($cleverreach->error_text())), 'warning');
      }
      xtc_redirect(xtc_href_link(FILENAME_CLEVERREACH));
      break;
  }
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
        <div class="pageHeadingImage"><?php echo xtc_image(DIR_WS_ICONS.'heading/icon_modules.png'); ?></div>
        <div class="pageHeading pdg2">CleverReach</div>
        <div class="main">Modules</div>         
        <?php
        if (isset($cleverreach)) {
          $cleverreach_status = $cleverreach->status();
          $cleverreach_token = $cleverreach->token();
          ?>
          <table class="tableCenter">
            <tr>
              <td valign="middle" class="dataTableHeadingContent"><?php echo MODULE_CLEVERREACH_TEXT_CONNECTION; ?></td>
            </tr>
            <tr>
              <td class="main" style="padding:10px;">
                <?php
                if ($cleverreach_status == 'oauth' || $cleverreach_status == 'expired') {
                  if ($cleverreach_status == 'oauth') {
                    echo '<div class="success_message">'.sprintf(MODULE_CLEVERREACH_TEXT_STATUS_OAUTH, xtc_datetime_short(date('Y-m-d H:i:s', $cleverreach_token['connected'])), xtc_datetime_short(date('Y-m-d H:i:s', $cleverreach_token['expires']))).'</div><br />';
                  } else {
                    echo '<div class="error_message">'.MODULE_CLEVERREACH_TEXT_STATUS_EXPIRED.'</div><br />';
                  }
                  echo xtc_draw_form('cleverreach_renew', FILENAME_CLEVERREACH, 'action=renew', 'post', 'style="display:inline;"').xtc_button(MODULE_CLEVERREACH_TEXT_RENEW).'</form> ';
                  echo xtc_draw_form('cleverreach_disconnect', FILENAME_CLEVERREACH, 'action=disconnect', 'post', 'style="display:inline;"').xtc_button(MODULE_CLEVERREACH_TEXT_DISCONNECT).'</form>';
                } else {
                  $status_text = array(
                    'reconnect' => MODULE_CLEVERREACH_TEXT_STATUS_RECONNECT,
                    'legacy' => MODULE_CLEVERREACH_TEXT_STATUS_LEGACY,
                    'none' => MODULE_CLEVERREACH_TEXT_STATUS_NONE,
                  );
                  echo '<div class="'.(($cleverreach_status == 'none') ? 'info_message' : 'error_message').'">'.$status_text[$cleverreach_status].'</div><br />';
                  echo '<p>'.MODULE_CLEVERREACH_TEXT_CONNECT_INFO.'</p>';
                  echo xtc_button_link(MODULE_CLEVERREACH_TEXT_CONNECT, xtc_href_link(FILENAME_CLEVERREACH, 'action=connect'));
                  if ($cleverreach_status == 'reconnect') {
                    echo ' '.xtc_draw_form('cleverreach_disconnect', FILENAME_CLEVERREACH, 'action=disconnect', 'post', 'style="display:inline;"').xtc_button(MODULE_CLEVERREACH_TEXT_DISCONNECT).'</form>';
                  }
                }
                ?>
              </td>
            </tr>
          </table>
          <br />
          <?php
        }
        ?>
        <table class="tableCenter">
          <tr>
            <td valign="middle" class="dataTableHeadingContent" style="width:250px;">
              E-Mail Marketing
            </td>
            <td valign="middle" class="dataTableHeadingContent">
              <a href="<?php echo xtc_href_link('module_export.php', 'set=system&module=cleverreach'); ?>"><u>Einstellungen</u></a>  
            </td>
          </tr>
          <tr>
            <td colspan="2" style="border: 0px solid; border-color: #ffffff;">
              <table width="100%"  border="0" cellspacing="0" cellpadding="15">
                <tr>
                  <td>
                    <a href="http://www.cleverreach.de/" target="_blank">
                      <img src="images/bg_head.png" alt="Professionelles E-Mail Marketing f&uuml;r Ihren Online-Shop - Jetzt kostenlos &amp; unverbindlich testen!" border="0" style="margin-bottom:10px;" />
                    </a>
                    <table width="688" border="0" cellspacing="0" cellpadding="0" style="background:#fff;">
                      <tr>
                        <td colspan="2">
                          <h2 style="margin:10px 0 0 0;padding:3px 0 0 10px;height:37px;background:url(images/bg_hl.png) 0 5px no-repeat;font:bold 12px Arial, Verdana, Helvetica, sans-serif;color:#666;">CleverReach ist eine E-Mail Marketing Software f&uuml;r Ihre modified eCommerce Shopsoftware</h2>
                        </td>
                      </tr>
                      <tr>
                        <td>
                          <img src="images/screenshot_01.png" alt="CleverReach Screenshot 01" hspace="5" /><br />
                          <img src="images/screenshot_02.png" alt="CleverReach Screenshot 02" hspace="5" /><br />
                          <img src="images/screenshot_03.png" alt="CleverReach Screenshot 03" hspace="5" /><br />
                          <img src="images/screenshot_04.png" alt="CleverReach Screenshot 04" hspace="5" /><br />
                        </td>
                        <td valign="top" style="font:normal 11px Arial,Verdana, Helvetica, sans-serif;color:#666;">
                          <h3 style="margin:3px 0 0 0;font:bold 14px Arial,Verdana, Helvetica, sans-serif;color:#f60;">modified eCommerce Shopsoftware Schnittstelle</h3>
                          <p style="margin:3px 20px 15px 0;line-height:16px;text-align:justify;">Die Schnittstellen erm&ouml;glicht eine direkte Anbindung an Ihren Online-Shop. Ohne manuellen Aufwand werden Empf&auml;ngerdaten automatisiert in Ihren Account importiert.</p>
                          <h3 style="margin:3px 0 0 0;font:bold 14px Arial,Verdana, Helvetica, sans-serif;color:#f60;">Newsletter Versand</h3>
                          <p style="margin:3px 20px 15px 0;line-height:16px;text-align:justify;">Personalisierte oder unpersonalisierte Newsletter sofort oder zeitgesteuert vesenden. CleverReach bietet alle Funktionen, die man von einem anspruchsvollen Tool rund um den E-Mail Versand erwarten kann.</p>
                          <h3 style="margin:3px 0 0 0;font:bold 14px Arial,Verdana, Helvetica, sans-serif;color:#f60;">Autoresponder</h3>
                          <p style="margin:3px 20px 15px 0;line-height:16px;text-align:justify;">Automatisches Nachfassen, E-Mail-Serien und individuelle Zeitsteuerung bietet Ihnen der CleverReach Autoresponder.</p>
                          <h3 style="margin:3px 0 0 0;font:bold 14px Arial,Verdana, Helvetica, sans-serif;color:#f60;">Ausgefeilte Statistiken</h3>
                          <p style="margin:3px 20px 15px 0;line-height:16px;text-align:justify;">Die CleverReach Statistiken zeigen Ihnen &Ouml;ffnungsraten, Klicks pro Link, unzustellbare Abmeldungen und vieles mehr.</p>
                          <h3 style="margin:3px 0 0 0;font:bold 14px Arial,Verdana, Helvetica, sans-serif;color:#f60;">Sicherheit</h3>
                          <p style="margin:3px 20px 15px 0;line-height:16px;text-align:justify;">CleverReach ist Mitglied in der "Certified Senders Alliance" und dadurch bei den teilnehmenden Mail Providern auf der Positivliste.</p>  
                          <br />
                          <STRONG>Links:</STRONG><br />
                          <a href="http://www.cleverreach.de/" target="_blank">Weitere Informationen</a><br />
                          <a href="http://www.cleverreach.de/features" target="_blank">Leistungs&uuml;bersicht</a><br />
                        </td>
                      </tr>
                      <tr>
                        <td colspan="2" style="font:normal 11px Arial,Verdana, Helvetica, sans-serif;color:#666;">
                          <h2 style="margin:10px 0 0 0;padding:3px 0 0 10px;height:37px;background:url(images/bg_hl.png) 0 5px no-repeat;font:bold 12px Arial, Verdana, Helvetica, sans-serif;color:#666;">Jetzt kostenlos testen</h2>
                          <p style="margin:3px 20px 5px 10px;line-height:16px;text-align:justify;">CleverReach bietet Ihnen einen unverbindlichen und kostenlosen Testmonat inklusive Kontingent f&uuml;r Ihren Newsletter Versand.</p>
                          <a href="http://www.cleverreach.de/" target="_blank"><img src="images/but_test_free.png" alt="Hier klicken &amp; kostenlosen Testzugang anfordern" hspace="5" border="0" /></a>
                          <p style="margin:5px 20px 5px 10px;line-height:16px;text-align:justify;">Nach dem kostenlosen Test ist ein Versand schon ab 15,- &euro; m&ouml;glich und der Account monatlich k&uuml;ndbar.</p>
                        </td>
                      </tr>  
                    </table>
                  </td>
                </tr>
              </table>
            </td>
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