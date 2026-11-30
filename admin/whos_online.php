<?php
/* --------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   --------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommerce(whos_online.php,v 1.30 2002/11/22); www.oscommerce.com
   (c) 2003 nextcommerce (whos_online.php,v 1.9 2003/08/18); www.nextcommerce.org
   (c) 2006 XT-Commerce (whos_online.php 1133 2005-08-07)

   Released under the GNU General Public License
   --------------------------------------------------------------*/

  require('includes/application_top.php');
  
  // include needed classes
  require (DIR_FS_CATALOG.DIR_WS_CLASSES.'main.php');
  require (DIR_FS_CATALOG.DIR_WS_CLASSES.'xtcPrice.php');
  
  $page = (isset($_GET['page']) ? (int)$_GET['page'] : 1);

  $whosonline_status_array = array(
    array('id' => '1','text'=> CFG_TXT_YES),
    array('id' => '0','text'=> CFG_TXT_NO)
  );
  
  if (!defined('MODULE_WHOS_ONLINE_STATUS')) {
		xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, set_function, date_added) values ('MODULE_WHOS_ONLINE_STATUS', 'true',  '6', '0', 'xtc_cfg_select_option(array(\'true\', \'false\'), ', now())");
    define('MODULE_WHOS_ONLINE_STATUS', 'true');
  }
  
  if (isset($_GET['action']) && $_GET['action'] == 'save') {
    xtc_db_query("TRUNCATE " . TABLE_WHOS_ONLINE);
    xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                     SET configuration_value = '".(($_POST['whos_online'] == '1') ? 'true' : 'false')."'
                   WHERE configuration_key = 'MODULE_WHOS_ONLINE_STATUS'");
    xtc_redirect(xtc_href_link(basename($PHP_SELF)));
  }

  $main = new main();
  
  //display per page
  $cfg_max_display_results_key = 'MAX_DISPLAY_WHOS_ONLINE_RESULTS';
  $page_max_display_results = xtc_cfg_save_max_display_results($cfg_max_display_results_key);

  $time_last_click = 900;
  if (defined('WHOS_ONLINE_TIME_LAST_CLICK')) {
    $time_last_click = (int)WHOS_ONLINE_TIME_LAST_CLICK;
  }
  $xx_mins_ago = (time() - $time_last_click);

  // remove entries that have expired
  xtc_db_query("DELETE FROM " . TABLE_WHOS_ONLINE . " WHERE time_last_click < '" . $xx_mins_ago . "'");
  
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
        <div class="pageHeading"><?php echo HEADING_TITLE; ?></div>
        <div class="main pdg2 flt-l">Tools</div>
        <div class="smallText flt-l" style="margin: -15px 0 0 120px;">&nbsp;&nbsp;
          <?php
          if (defined('WHOS_ONLINE_TIME_LAST_CLICK_INFO')) {
            echo sprintf(WHOS_ONLINE_TIME_LAST_CLICK_INFO ,$time_last_click);
          }
          ?>
        </div>
        <div class="main pdg2 flt-l" style="margin:5px 0 0 128px;">
          <?php 
          echo xtc_draw_form('whos_online', basename($PHP_SELF), 'action=save', 'post').PHP_EOL;
          echo '<div class="flt-l" style="margin: 10px 0 0">'.PHP_EOL;
          echo TEXT_ACTIVATE_WHOS_ONLINE.PHP_EOL;
          echo '<div class="flt-r" style="margin: -6px 50px 0px 5px">'.PHP_EOL;
          echo draw_on_off_selection('whos_online', $whosonline_status_array, ((MODULE_WHOS_ONLINE_STATUS == 'true') ? true : false), 'onchange="this.form.submit();"').PHP_EOL;
          echo '</div>'.PHP_EOL;
          echo '</div>'.PHP_EOL;
          echo '</form>';
          ?>
        </div>
        <div class="main pdg2 flt-l" style="margin:10px 0 0 0;">
          <?php echo xtc_draw_form('status', basename($PHP_SELF), '', 'get'); ?>
          <?php
            $wo_statuses_array = array();
            $wo_statuses_array[] = array('id' => '-1', 'text' => TEXT_WHOS_ONLINE_STATUS_ALL);
            $wo_statuses_array[] = array('id' => '0', 'text' => TEXT_WHOS_ONLINE_STATUS_NULL);
            $wo_statuses_array[] = array('id' => '1', 'text' => TEXT_WHOS_ONLINE_STATUS_CART);
            $wo_statuses_array[] = array('id' => '2', 'text' => TEXT_WHOS_ONLINE_STATUS_VISITOR);
            $wo_statuses_array[] = array('id' => '3', 'text' => TEXT_WHOS_ONLINE_STATUS_BOT);
            echo TEXT_HEADING_STATUS . ' ' . xtc_draw_pull_down_menu('status', $wo_statuses_array, ((isset($_GET['status']) && xtc_not_null($_GET['status'])) ? (int)$_GET['status'] : ''), 'onchange="this.form.submit();"'); 
          ?>
          </form>        
        </div>
          
        <table class="tableCenter">
          <tr>
            <td class="boxCenterLeft">
              <table class="tableBoxCenter collapse">
                <tr class="dataTableHeadingRow">
                <td class="dataTableHeadingContent txta-c"><?php echo TABLE_HEADING_ONLINE; ?></td>
                <td class="dataTableHeadingContent txta-c"><?php echo TABLE_HEADING_CUSTOMER_ID; ?></td>
                <td class="dataTableHeadingContent txta-c"><?php echo TABLE_HEADING_FULL_NAME; ?></td>
                <td class="dataTableHeadingContent"><?php echo TABLE_HEADING_IP_ADDRESS; ?></td>
                <td class="dataTableHeadingContent txta-c"><?php echo TABLE_HEADING_ENTRY_TIME; ?></td>
                <td class="dataTableHeadingContent txta-c"><?php echo TABLE_HEADING_LAST_CLICK; ?></td>
                <td class="dataTableHeadingContent"><?php echo TABLE_HEADING_LAST_PAGE_URL; ?></td>
                <td class="dataTableHeadingContent"><?php echo TABLE_HEADING_HTTP_REFERER; ?></td>
              </tr>
              <?php
              $where = '';
              if (isset($_GET['status']) && (int)$_GET['status'] >= 0) {
                switch ($_GET['status']) {
                  case '0':
                  case '1':
                    $where = " WHERE cart_status = '".(int)$_GET['status']."'";
                    break;
                  case '2':
                    $where = " WHERE session_id NOT LIKE 'BOT%'";
                    break;
                  case '3':
                    $where = " WHERE session_id LIKE 'BOT%'";
                    break;
                }
              }
              $whos_online_query_raw = "SELECT customer_id,
                                               full_name,
                                               ip_address,
                                               time_entry,
                                               time_last_click,
                                               last_page_url,
                                               session_id,
                                               http_referer
                                          FROM " . TABLE_WHOS_ONLINE ."
                                               " . $where . "
                                      ORDER BY time_last_click desc";
              $whos_online_split = new splitPageResults($page, $page_max_display_results, $whos_online_query_raw, $whos_online_query_numrows);
              $whos_online_query = xtc_db_query($whos_online_query_raw);                        
              while ($whos_online = xtc_db_fetch_array($whos_online_query)) {
                $time_online = (time() - $whos_online['time_entry']);
                if ((!isset($_GET['info']) || (isset($_GET['info']) && ($_GET['info'] == $whos_online['session_id'] || str_replace('BOT', 'BOT|', $_GET['info']) == $whos_online['session_id']))) && !isset($info) ) {
                  $info = array(
                    'session_id' => $whos_online['session_id'],
                    'ip' => $whos_online['ip_address'],
                  );
                }
                if (isset($info) && $whos_online['session_id'] === $info['session_id']) {
                  echo '              <tr class="dataTableRowSelected">' . "\n";
                  } elseif (($whos_online['session_id'] == '') || (substr($whos_online['session_id'],0,1) == '[')) {
                    echo '              <tr class="dataTableRow">' . "\n";
                } else {
                  echo '              <tr class="dataTableRow" onmouseover="this.className=\'dataTableRowOver\';this.style.cursor=\'pointer\'" onmouseout="this.className=\'dataTableRow\'" onclick="document.location.href=\'' . xtc_href_link(FILENAME_WHOS_ONLINE, xtc_get_all_get_params(array('info', 'action')) . 'info=' . $whos_online['session_id'], 'NONSSL') . '\'">' . "\n";
                }

                // last_page_url
                if (preg_match('/^(.*)' . xtc_session_name() . '=[a-z,0-9]+[&]*(.*)/i', $whos_online['last_page_url'], $array)) {
                  $last_page_url = $array[1] . $array[2];
                } else {
                  $last_page_url = $whos_online['last_page_url'];
                }
                ?>
                <td class="dataTableContent txta-c"><?php echo gmdate('H:i:s', $time_online); ?></td>
                <td class="dataTableContent txta-c"><?php echo $whos_online['customer_id']; ?></td>
                <td class="dataTableContent txta-c"><?php echo encode_htmlspecialchars($whos_online['full_name']); ?></td>
                <td class="dataTableContent txta-c"><?php echo '<a href="'.WHOS_ONLINE_IP_WHOIS_SERVICE.$whos_online['ip_address'].'" style="font-weight:bold; text-decoration:underline;" target="_blank">'.$whos_online['ip_address'].'</a>'; ?></td>
                <td class="dataTableContent txta-c"><?php echo date('H:i:s', $whos_online['time_entry']); ?></td>
                <td class="dataTableContent txta-c"><?php echo date('H:i:s', $whos_online['time_last_click']); ?></td>
                <td class="dataTableContent"><?php echo encode_htmlspecialchars($last_page_url); ?>&nbsp;</td>
                <td class="dataTableContent"><?php echo encode_htmlspecialchars($whos_online['http_referer']); ?></td>
              </tr>
              <?php
                }
              ?>
              </table>
                
              <div class="smallText pdg2 flt-l"><?php echo $whos_online_split->display_count($whos_online_query_numrows, $page_max_display_results, $page, TEXT_DISPLAY_NUMBER_OF_WHOS_ONLINE); ?></div>
              <div class="smallText pdg2 flt-r"><?php echo $whos_online_split->display_links($whos_online_query_numrows, $page_max_display_results, MAX_DISPLAY_PAGE_LINKS, $page, xtc_get_all_get_params(array('page', 'info', 'action'))); ?></div>
              <?php echo draw_input_per_page($PHP_SELF,$cfg_max_display_results_key,$page_max_display_results); ?>
            </td>
          <?php
          $heading = array();
          $contents = array();
          if (isset($info)) {
            $heading[] = array('text' => '<strong>' . TABLE_HEADING_SHOPPING_CART . '</strong>');
            $session_data = '';
            
            //autoload new session addons 
            require_once(DIR_FS_INC.'auto_include.inc.php');
            foreach(auto_include(DIR_FS_ADMIN.'includes/extra/modules/whos_online/','php') as $file) require ($file);
            
            if (STORE_SESSIONS == 'mysql') {
              $session_data = $modified_session_handler->readHashWithoutLock($info['session_id']);
            } elseif (STORE_SESSIONS == 'files'
                      && $info['session_id'] != ''
                      && strpos($info['session_id'], 'BOT|') !== 0
                      )
            {
              // whos_online keeps only the hash, the file is found by hashing the file names, bots have no session
              $session_save_path = xtc_session_save_path();
              if (($session_dir = @opendir($session_save_path)) !== false) {
                while (($session_file = readdir($session_dir)) !== false) {
                  if (strpos($session_file, 'sess_') === 0
                      && xtc_session_hash(substr($session_file, 5)) === $info['session_id']
                      )
                  {
                    if (filesize($session_save_path . '/' . $session_file) > 0) {
                      $session_data = trim(file_get_contents($session_save_path . '/' . $session_file));
                    }
                    break;
                  }
                }
                closedir($session_dir);
              } else {
                // e.g. mode 1733, files can be read by name but not listed
                $session_dir_unreadable = true;
              }
            }
            $user_session = unserialize_session_data($session_data);
            
            if (is_array($user_session)) {
              
              $xtPrice = new xtcPrice($user_session['currency'], $user_session['customers_status']['customers_status_id']);
              
              $products = array();
              if (is_array($user_session['cart']->contents)) {  
                $products = $user_session['cart']->get_products();
              }
              for ($i = 0, $n = sizeof($products); $i < $n; $i++) {
                $contents[] = array('align' => 'right','text' => $products[$i]['quantity'] . ' x ' . $products[$i]['name']);
              }
              if (sizeof($products) > 0) {
                $contents[] = array('text' => xtc_draw_separator('pixel_black.gif', '100%', '1'));
                $contents[] = array('align' => 'right', 'text'  => '<span style="nobr">'.TEXT_SHOPPING_CART_SUBTOTAL . ' ' . $xtPrice->xtcFormat($user_session['cart']->total, true). '</span>');
              } else {
                $contents[] = array('text' => TEXT_EMPTY_CART);
              }
            }
            if ($user_session == 'ENCRYPTED') {
              $contents[] = array('text' => TEXT_SESSION_IS_ENCRYPTED);
            }
            if (isset($session_dir_unreadable)) {
              // a language pack without this text gets the English one
              defined('TEXT_SESSION_DIR_NOT_READABLE') OR define('TEXT_SESSION_DIR_NOT_READABLE', '<hr><b>Note</b>:<br />The basket contents may not be displayed.<br />The session directory cannot be listed (e.g. mode 1733).<br />The session file is searched by the hash of the session id, so the directory must be readable.');
              $contents[] = array('text' => TEXT_SESSION_DIR_NOT_READABLE);
            }
            $contents[] = array('align' => 'center', 'text' => '<a class="button" href="' . xtc_href_link(FILENAME_BLACKLIST_LOGS, 'action=new&ip='.$info['ip']) . '">'.BUTTON_BLACKLIST.'</a><br/><br/>');
          }
          if ((xtc_not_null($heading)) && (xtc_not_null($contents))) {
            echo '            <td class="boxRight" style="min-width:120px">' . "\n";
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