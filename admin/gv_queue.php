<?php
   /* -----------------------------------------------------------------------------------------
   $Id$

   XT-Commerce - community made shopping
   http://www.xt-commerce.com

   Copyright (c) 2003 XT-Commerce
   -----------------------------------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project (earlier name of osCommerce)
   (c) 2002-2003 osCommerce (gv_queue.php,v 1.2.2.5 2003/05/05); www.oscommerce.com

   Released under the GNU General Public License
   -----------------------------------------------------------------------------------------
   Third Party contribution:

   Credit Class/Gift Vouchers/Discount Coupons (Version 5.10)
   http://www.oscommerce.com/community/contributions,282
   Copyright (c) Strider | Strider@oscworks.com
   Copyright (c  Nick Stanko of UkiDev.com, nick@ukidev.com
   Copyright (c) Andre ambidex@gmx.net
   Copyright (c) 2001,2002 Ian C Wilson http://www.phesis.org


   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/


  require('includes/application_top.php');
  
  //display per page
  $cfg_max_display_results_key = 'MAX_DISPLAY_GV_QUEUE_RESULTS';
  $page_max_display_results = xtc_cfg_save_max_display_results($cfg_max_display_results_key);
   
  require_once (DIR_FS_INC.'xtc_php_mail.inc.php');
  require_once (DIR_FS_INC.'admin_form_posted.inc.php');

  // initiate template engine for mail
  $smarty = new Smarty();

  require(DIR_WS_CLASSES . 'currencies.php');
  $currencies = new currencies();
  
  $action = (isset($_GET['action']) ? $_GET['action'] : '');
  $page = (isset($_GET['page']) ? (int)$_GET['page'] : 1);
  
  // these actions change data: they need a posted link with the token, a plain link is not enough
  if (in_array($action, array('releaseconfirm', 'deleteconfirm'), true)
      && !admin_form_posted()
      )
  {
    $messageStack->add_session((defined('ERROR_ADMIN_ACTION_TOKEN') ? ERROR_ADMIN_ACTION_TOKEN : 'The form has expired. Reload the page and try again.'), 'warning');
    xtc_redirect(xtc_href_link('gv_queue.php', xtc_get_all_get_params(array('action', 'gid'))));
  }

  switch ($action) {
    case 'releaseconfirm':
      $gv_query = xtc_db_query("SELECT * 
                                  FROM " . TABLE_COUPON_GV_QUEUE . " 
                                 WHERE unique_id='".(int)$_GET['gid']."'
                                   AND release_flag = 'N'");
      if ($gv_query === false) {
        $messageStack->add_session(ERROR_GV_QUEUE_RELEASE_FAILED, 'error');
        xtc_redirect(xtc_href_link('gv_queue.php', xtc_get_all_get_params(array('action', 'gid'))));
      }
      if (xtc_db_num_rows($gv_query) > 0) {
        $gv = xtc_db_fetch_array($gv_query);
                
        $gv_amount = $gv['amount'];
        
        // the mail is ready before anything is booked, so a template error leaves the entry in the queue
        //Let's build a message object using the email class
        $mail_query = xtc_db_query("SELECT *
                                      FROM " . TABLE_CUSTOMERS . " 
                                     WHERE customers_id = '" . $gv['customer_id'] . "'");
        $mail = xtc_db_fetch_array($mail_query);
        if (!is_array($mail)) {
          // the account was deleted, its id can belong to a new customer later
          $messageStack->add_session(ERROR_GV_QUEUE_RELEASE_FAILED, 'error');
          xtc_redirect(xtc_href_link('gv_queue.php', xtc_get_all_get_params(array('action', 'gid'))));
        }

        // assign language to template for caching
        $smarty->assign('language', $_SESSION['language']);
        $smarty->caching = 0;

        // set dirs manual
        $smarty->template_dir = DIR_FS_CATALOG.'templates';
        $smarty->compile_dir = DIR_FS_CATALOG.'templates_c';
        $smarty->config_dir = DIR_FS_CATALOG.'lang';

        $smarty->assign('tpl_path', HTTP_SERVER.DIR_WS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/');
        $smarty->assign('logo_path', HTTP_SERVER.DIR_WS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/img/');

        $smarty->assign('AMMOUNT',$currencies->format($gv_amount));
        $smarty->assign('NAME', encode_htmlspecialchars($mail['customers_firstname'].' '.$mail['customers_lastname'], ENT_NOQUOTES));
        $smarty->assign('GENDER', $mail['customers_gender']);
        $smarty->assign('FIRSTNAME', encode_htmlspecialchars($mail['customers_firstname'], ENT_NOQUOTES));
        $smarty->assign('LASTNAME', encode_htmlspecialchars($mail['customers_lastname'], ENT_NOQUOTES));

        require_once(DIR_FS_INC . 'xtc_template_render.inc.php');
        $html_mail = (string)xtc_template_render(function () use ($smarty) {
          return $smarty->fetch(CURRENT_TEMPLATE . '/admin/mail/'.$_SESSION['language'].'/gift_accepted.html');
        });
        $txt_mail = (string)xtc_template_render(function () use ($smarty) {
          return $smarty->fetch(CURRENT_TEMPLATE . '/admin/mail/'.$_SESSION['language'].'/gift_accepted.txt');
        });

        // create subject
        $order_subject = str_replace('{$nr}', $gv['order_id'], EMAIL_BILLING_SUBJECT_ORDER);
        $order_subject = str_replace('{$date}', xtc_date_long($gv['date_created']), $order_subject);
        $order_subject = str_replace('{$lastname}', $mail['customers_lastname'], $order_subject);
        $order_subject = str_replace('{$firstname}', $mail['customers_firstname'], $order_subject);

        $mail_args = array(EMAIL_BILLING_ADDRESS,
                           EMAIL_BILLING_NAME,
                           $mail['customers_email_address'],
                           $mail['customers_firstname'] . ' ' . $mail['customers_lastname'],
                           '',
                           EMAIL_BILLING_REPLY_ADDRESS,
                           EMAIL_BILLING_REPLY_ADDRESS_NAME,
                           '',
                           '',
                           $order_subject,
                           $html_mail,
                           $txt_mail);

        // the text is the body or the alternative of every mail, the html body counts only for html mails; the mail
        // function adds the signature and the withdrawal of the template, the send after the credit uses this result
        $mail_prepared = false;
        if ($txt_mail != '' && (EMAIL_USE_HTML != 'true' || $html_mail != '')) {
          $mail_prepared = xtc_template_render(function () use ($mail_args) {
            return call_user_func_array('xtc_php_mail', array_merge($mail_args, array(5, null, true)));
          });
        }
        if (!is_array($mail_prepared)) {
          $messageStack->add_session(ERROR_GV_QUEUE_RELEASE_MAIL, 'error');
          xtc_redirect(xtc_href_link('gv_queue.php', xtc_get_all_get_params(array('action', 'gid'))));
        }

        // the joined update needs the balance row; adding nothing changes no balance
        require_once(DIR_FS_INC . 'xtc_gv_account_credit.inc.php');
        if (xtc_gv_account_credit($gv['customer_id'], 0) !== true) {
          $messageStack->add_session(ERROR_GV_QUEUE_RELEASE_FAILED, 'error');
          xtc_redirect(xtc_href_link('gv_queue.php', xtc_get_all_get_params(array('action', 'gid'))));
        }
        // one statement releases the entry and credits the amount the mail names, on InnoDB an interrupted request leaves
        // both unchanged; only the request that switches the flag releases it, a second click or administrator finds it released
        xtc_db_query("UPDATE " . TABLE_COUPON_GV_QUEUE . " q
                        JOIN " . TABLE_COUPON_GV_CUSTOMER . " gv
                             ON gv.customer_id = q.customer_id
                         SET q.release_flag = 'Y',
                             gv.amount = gv.amount + q.amount
                       WHERE q.unique_id = '" . (int)$gv['unique_id'] . "'
                         AND q.release_flag = 'N'
                         AND q.amount = '" . xtc_db_input($gv_amount) . "'", 'db_link', $query_info);
        if (!is_array($query_info) || $query_info['success'] !== true) {
          // MyISAM keeps what a failed statement wrote before the error, in either table and in no fixed order
          $messageStack->add_session(sprintf(ERROR_GV_QUEUE_RELEASE_UNKNOWN, $gv['order_id'], $currencies->format($gv_amount), $gv['unique_id']), 'error');
          xtc_redirect(xtc_href_link('gv_queue.php', xtc_get_all_get_params(array('action', 'gid'))));
        }
        if ($query_info['affected_rows'] < 1) {
          // released by another request, or changed since it was read (a cancellation of the order sets the amount to 0)
          $check_query = xtc_db_query("SELECT release_flag
                                         FROM " . TABLE_COUPON_GV_QUEUE . "
                                        WHERE unique_id = '" . (int)$gv['unique_id'] . "'");
          $check = (($check_query !== false) ? xtc_db_fetch_array($check_query) : false);
          if ($check_query === false || (is_array($check) && $check['release_flag'] == 'N')) {
            $messageStack->add_session(sprintf(ERROR_GV_QUEUE_RELEASE_CHANGED, $gv['order_id'], $gv['unique_id']), 'error');
          }
          xtc_redirect(xtc_href_link('gv_queue.php', xtc_get_all_get_params(array('action', 'gid'))));
        }

        call_user_func_array('xtc_php_mail', array_merge($mail_args, array(5, null, $mail_prepared)));
      }
      xtc_redirect(xtc_href_link('gv_queue.php', xtc_get_all_get_params(array('action', 'gid'))));
      break;
    
    case 'deleteconfirm':
      xtc_db_query("DELETE FROM " . TABLE_COUPON_GV_QUEUE . " WHERE unique_id = '" . (int)$_GET['gid'] . "'");
      xtc_redirect(xtc_href_link('gv_queue.php', xtc_get_all_get_params(array('action', 'gid'))));
      break;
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
        <div class="pageHeadingImage"><?php echo xtc_image(DIR_WS_ICONS.'heading/icon_news.png'); ?></div>
        <div class="flt-l">
          <div class="pageHeading"><?php echo HEADING_TITLE; ?></div>              
        </div>    
        <table class="tableCenter">
          <tr>
            <td class="boxCenterLeft">
              <table class="tableBoxCenter collapse">
              <tr class="dataTableHeadingRow">
                <td class="dataTableHeadingContent"><?php echo TABLE_HEADING_CUSTOMERS; ?></td>
                <td class="dataTableHeadingContent txta-c"><?php echo TABLE_HEADING_ORDERS_ID; ?></td>
                <td class="dataTableHeadingContent txta-r"><?php echo TABLE_HEADING_VOUCHER_VALUE; ?></td>
                <td class="dataTableHeadingContent txta-r"><?php echo TABLE_HEADING_DATE_PURCHASED; ?></td>
                <td class="dataTableHeadingContent txta-r"><?php echo TABLE_HEADING_ACTION; ?>&nbsp;</td>
              </tr>
              <?php
                $gv_query_raw = "SELECT c.customers_firstname, 
                                        c.customers_lastname, 
                                        gv.unique_id, 
                                        gv.date_created, 
                                        gv.amount, 
                                        gv.order_id 
                                   FROM " . TABLE_CUSTOMERS . " c
                                   JOIN " . TABLE_COUPON_GV_QUEUE . " gv 
                                        ON gv.customer_id = c.customers_id
                                           AND gv.release_flag = 'N'";
                $gv_split = new splitPageResults($page, $page_max_display_results, $gv_query_raw, $gv_query_numrows);
                $gv_query = xtc_db_query($gv_query_raw);
                while ($gv_list = xtc_db_fetch_array($gv_query)) {
                  if ((!isset($_GET['gid']) || ($_GET['gid'] == $gv_list['unique_id'])) && !isset($gInfo)) {
                    $gInfo = new objectInfo($gv_list);
                  }
                  if (isset($gInfo) && is_object($gInfo) && $gv_list['unique_id'] == $gInfo->unique_id) {
                    echo '<tr class="dataTableRowSelected" onmouseover="this.style.cursor=\'pointer\'" onclick="document.location.href=\'' . xtc_href_link('gv_queue.php', xtc_get_all_get_params(array('gid', 'action')) . 'gid=' . $gInfo->unique_id . '&action=edit') . '\'">' . "\n";
                  } else {
                    echo '<tr class="dataTableRow" onmouseover="this.className=\'dataTableRowOver\';this.style.cursor=\'pointer\'" onmouseout="this.className=\'dataTableRow\'" onclick="document.location.href=\'' . xtc_href_link('gv_queue.php', xtc_get_all_get_params(array('gid', 'action')) . 'gid=' . $gv_list['unique_id']) . '\'">' . "\n";
                  }
                  ?>
                <td class="dataTableContent"><?php echo encode_htmlspecialchars($gv_list['customers_firstname'] . ' ' . $gv_list['customers_lastname']); ?></td>
                <td class="dataTableContent txta-c"><?php echo $gv_list['order_id']; ?></td>
                <td class="dataTableContent txta-r"><?php echo $currencies->format($gv_list['amount']); ?></td>
                <td class="dataTableContent txta-r"><?php echo xtc_datetime_short($gv_list['date_created']); ?></td>
                <td class="dataTableContent txta-r"><?php if (isset($gInfo) && is_object($gInfo) && $gv_list['unique_id'] == $gInfo->unique_id) { echo xtc_image(DIR_WS_IMAGES . 'icon_arrow_right.gif', ICON_ARROW_RIGHT); } else { echo '<a href="' . xtc_href_link(FILENAME_GV_QUEUE, 'page=' . $page . '&gid=' . $gv_list['unique_id']) . '">' . xtc_image(DIR_WS_IMAGES . 'icon_arrow_grey.gif', IMAGE_ICON_INFO) . '</a>'; } ?>&nbsp;</td>
              </tr>
              <?php
                }
              ?>
            </table>

            <div class="smallText pdg2 flt-l"><?php echo $gv_split->display_count($gv_query_numrows, $page_max_display_results, $page, TEXT_DISPLAY_NUMBER_OF_GIFT_VOUCHERS); ?></div>
            <div class="smallText pdg2 flt-r"><?php echo $gv_split->display_links($gv_query_numrows, $page_max_display_results, MAX_DISPLAY_PAGE_LINKS, $page); ?></div>
            <?php echo draw_input_per_page($PHP_SELF,$cfg_max_display_results_key,$page_max_display_results); ?>
          </td>
          <?php
            $heading = array();
            $contents = array();
            if (isset($gInfo) && is_object($gInfo)) {
              switch ($action) {
                case 'delete':
                  $heading[] = array('text' => '<b>[' . $gInfo->unique_id . '] ' . xtc_datetime_short($gInfo->date_created) . ' ' . $currencies->format($gInfo->amount).'</b>');
                  $contents[] = array('text' => TEXT_INFO_DELETE_INTRO);
                  $contents[] = array('align' => 'center', 'text' => '<a class="button" onclick="this.blur(); return postLink(this, event);" href="' . xtc_href_link('gv_queue.php', xtc_get_all_get_params(array('action', 'gid')).'action=deleteconfirm&gid='.$gInfo->unique_id, 'NONSSL').'">'. BUTTON_CONFIRM . '</a> <a class="button" onclick="this.blur();" href="' . xtc_href_link('gv_queue.php', xtc_get_all_get_params(array('action', 'gid')).'action=cancel&gid='.$gInfo->unique_id, 'NONSSL') . '">' . BUTTON_CANCEL . '</a>');
                  break;
                case 'release':
                  $heading[] = array('text' => '<b>[' . $gInfo->unique_id . '] ' . xtc_datetime_short($gInfo->date_created) . ' ' . $currencies->format($gInfo->amount).'</b>');
                  $contents[] = array('text' => TEXT_INFO_REDEEM_INTRO);
                  $contents[] = array('align' => 'center', 'text' => '<a class="button" onclick="this.blur(); return postLink(this, event);" href="' . xtc_href_link('gv_queue.php', xtc_get_all_get_params(array('action', 'gid')).'action=releaseconfirm&gid='.$gInfo->unique_id, 'NONSSL').'">'. BUTTON_CONFIRM . '</a> <a class="button" onclick="this.blur();" href="' . xtc_href_link('gv_queue.php', xtc_get_all_get_params(array('action', 'gid')).'action=cancel&gid='.$gInfo->unique_id, 'NONSSL') . '">' . BUTTON_CANCEL . '</a>');
                  break;
                default:
                  $heading[] = array('text' => '[' . $gInfo->unique_id . '] ' . xtc_datetime_short($gInfo->date_created) . ' ' . $currencies->format($gInfo->amount));
                  $contents[] = array('align' => 'center','text' => '<a class="button" onclick="this.blur();" href="' . xtc_href_link('gv_queue.php', xtc_get_all_get_params(array('action', 'gid')).'action=release&gid='.$gInfo->unique_id, 'NONSSL'). '">' . BUTTON_RELEASE . '</a> <a class="button" onclick="this.blur();" href="' . xtc_href_link('gv_queue.php', xtc_get_all_get_params(array('action', 'gid')).'action=delete&gid='.$gInfo->unique_id, 'NONSSL'). '">' . BUTTON_DELETE . '</a>');
                  break;
              }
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