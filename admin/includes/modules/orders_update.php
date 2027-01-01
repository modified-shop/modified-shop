<?php
 /*-------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   --------------------------------------------------------------
   Released under the GNU General Public License
   --------------------------------------------------------------*/
   
  defined( '_VALID_XTC' ) or die( 'Direct Access to this location is not allowed.' );
  
  // one checked number for the update, the mail and the history: a status that exists, anything else keeps the status
  $status = ((is_scalar($status) && ctype_digit((string)$status)) ? (int)$status : (int)$order->info['orders_status_id']);
  if ($status != (int)$order->info['orders_status_id']
      && xtc_db_num_rows(xtc_db_query("SELECT orders_status_id
                                        FROM ".TABLE_ORDERS_STATUS."
                                       WHERE orders_status_id = '".$status."'
                                       LIMIT 1")) < 1
      )
  {
    $status = (int)$order->info['orders_status_id'];
  }

  if ($order->info['orders_status_id'] != $status || $comments != '' || $email_preview) {
    $customer_notified = 0;
    if ((isset($_POST['notify']) && $_POST['notify'] == 'on') || $email_preview) {
      $notify_comments = (isset($_POST['notify_comments']) && $_POST['notify_comments'] == 'on') ? $comments : '';        
      //fallback gender modified < 2.00
      if (!isset($order->customer['gender']) || empty($order->customer['gender'])) {
        $gender_query = xtc_db_query("SELECT customers_gender
                                        FROM " . TABLE_CUSTOMERS . "
                                       WHERE customers_id = '" .$order->customer['id']. "'");
        if (xtc_db_num_rows($gender_query) > 0) {
          $gender_array = xtc_db_fetch_array($gender_query);
          $order->customer['gender'] = $gender_array['customers_gender'];
        }
      } 
      $smarty->assign('GENDER', $order->customer['gender']);
      $smarty->assign('FIRSTNAME',encode_htmlspecialchars($order->customer['firstname'] != '' ? $order->customer['firstname'] : $order->customer['name'], ENT_NOQUOTES));
      $smarty->assign('LASTNAME',encode_htmlspecialchars($order->customer['lastname'] != '' ? $order->customer['lastname'] : $order->customer['name'], ENT_NOQUOTES));
    
      if (defined('MODULE_GUARANTEE_LABELS_STATUS') && MODULE_GUARANTEE_LABELS_STATUS == 'true') {
        require_once(DIR_FS_INC.'guarantee_labels_order.inc.php');
        // the texts of the order data in the language of the mail, an old order may have none stored
        guarantee_labels_language($order->info['language']);
      }

      $smarty->assign('order', $order);
      $smarty->assign('order_data', $order->getOrderData($oID));

      $smarty->assign('tpl_path',DIR_WS_BASE.'templates/'.CURRENT_TEMPLATE.'/');
      $smarty->assign('logo_path', HTTP_SERVER.DIR_WS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/img/');
      $smarty->assign('NAME', encode_htmlspecialchars($order->customer['name'], ENT_NOQUOTES));
      $smarty->assign('ORDER_NR', $order->info['order_id']);
      $smarty->assign('ORDER_ID', $oID);
      // send no order link to guest accounts; marketplace imports mark them only by the group
      // nor for an order of a deleted account, it has no account page any more
      if ($order->info['account_type'] != '1'
          && (in_array($order->info['orders_source'], array('shop', 'admin'))
              || $order->customer['status'] != DEFAULT_CUSTOMERS_STATUS_ID_GUEST
              )
          && (int)$order->customer['ID'] > 0
          )
      {
        if (defined('RUN_MODE_ADMIN')) {
          $order_link = xtc_catalog_href_link(FILENAME_CATALOG_ACCOUNT_HISTORY_INFO, 'order_id='.$oID, 'SSL');
        } else {
          $order_link = xtc_href_link(FILENAME_ACCOUNT_HISTORY_INFO, 'order_id='.$oID, 'SSL', false);
        }
        $smarty->assign('ORDER_LINK', $order_link);
      }
      // track & trace
      $tracking_array = get_tracking_link($oID, $lang_code, ((isset($_POST['tracking_id']) && is_array($_POST['tracking_id'])) ? $_POST['tracking_id'] : array('0')));
      $smarty->assign('PARCEL_COUNT', count($tracking_array));
      $smarty->assign('PARCEL_ARRAY', $tracking_array);
    
      $smarty->assign('ORDER_DATE', xtc_date_long($order->info['date_purchased']));
      $smarty->assign('NOTIFY_COMMENTS', nl2br(encode_htmlspecialchars($notify_comments, ENT_NOQUOTES)));
      // the name in the language of the order, without one or with an empty one there that of another language
      $order_status_name = '';
      if (isset($orders_status_lang_array[$lang][$status]) && $orders_status_lang_array[$lang][$status] != '') {
        $order_status_name = $orders_status_lang_array[$lang][$status];
      } elseif (isset($orders_status_lang_array) && is_array($orders_status_lang_array)) {
        foreach ($orders_status_lang_array as $status_names) {
          if (isset($status_names[$status]) && $status_names[$status] != '') {
            $order_status_name = $status_names[$status];
            break;
          }
        }
      }
      $smarty->assign('ORDER_STATUS', $order_status_name);
      $smarty->assign('ORDER_STATUS_ID', $status);

      // assign language
      $smarty->assign('language', $order->info['language']);
    
      // set dirs manual
      $smarty->caching = 0;
      $smarty->template_dir = DIR_FS_CATALOG.'templates';
      $smarty->compile_dir = DIR_FS_CATALOG.'templates_c';
      $smarty->config_dir = DIR_FS_CATALOG.'lang';
    
      $html_mail = $smarty->fetch(CURRENT_TEMPLATE.'/admin/mail/'.$order->info['language'].'/change_order_mail.html');
      $txt_mail = $smarty->fetch(CURRENT_TEMPLATE.'/admin/mail/'.$order->info['language'].'/change_order_mail.txt');
      $order_subject_search = array('{$nr}', '{$date}', '{$lastname}', '{$firstname}');
      $order_subject_replace = array($oID, xtc_date_long($order->info['date_purchased']), $order->customer['lastname'], $order->customer['firstname']);
      $order_subject = str_replace($order_subject_search, $order_subject_replace, EMAIL_BILLING_SUBJECT);

      foreach(auto_include(DIR_FS_ADMIN.'includes/extra/modules/orders/orders_update/','php') as $file) require ($file);

      //EMAIL PREVIEW
      include(DIR_FS_ADMIN.'includes/modules/email_preview.php');

      // a part that could not be built, or nothing in the part the mail is sent with: no update, it can be repeated
      if (!is_string($html_mail)
          || !is_string($txt_mail)
          || trim((EMAIL_USE_HTML == 'true') ? $html_mail : $txt_mail) == ''
          )
      {
        $order_updated = false;
        $order_mail_error = true;
        if (defined('RUN_MODE_ADMIN')) {
          $messageStack->add_session(ERROR_ORDER_MAIL_NOT_BUILT, 'error');
        }
        return;
      }

      $customer_notified = 1;
    }

    // after the mail is built: an error in it leaves the status as it was
    if (!$email_preview) {  
      // a comment alone leaves the status column alone, a change made in the meantime stays
      xtc_db_query("UPDATE ".TABLE_ORDERS."
                       SET ".(($order->info['orders_status_id'] != $status) ? "orders_status = ".(int)$status."," : '')."
                           last_modified = now()
                     WHERE orders_id = '".(int)$oID."'");
    }

    // the entry is stored before the mail goes out: an update whose entry fails sends nothing,
    // its repeat would send the mail a second time. Only a stored entry counts as an update
    $sql_data_array = array(
      'orders_id' => $oID,
      'orders_status_id' => $status,
      'date_added' => 'now()',
      'customer_notified' => $customer_notified,
      'comments' => $comments,
      'comments_sent' => ((isset($_POST['notify_comments']) && $_POST['notify_comments'] == 'on') ? 1 : 0)
    );
    $order_updated = (xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY,$sql_data_array) !== false);

    // without its entry a new status goes back: the same update can be repeated and then gets entry and mail
    if ($order_updated !== true && !$email_preview && $order->info['orders_status_id'] != $status) {
      xtc_db_query("UPDATE ".TABLE_ORDERS."
                       SET orders_status = '".(int)$order->info['orders_status_id']."'
                     WHERE orders_id = '".(int)$oID."'
                       AND orders_status = '".(int)$status."'");
    }

    if ($customer_notified == 1 && $order_updated === true) {
      xtc_php_mail(EMAIL_BILLING_ADDRESS,
                   EMAIL_BILLING_NAME,
                   $order->customer['email_address'],
                   $order->customer['name'],
                   '',
                   EMAIL_BILLING_REPLY_ADDRESS,
                   EMAIL_BILLING_REPLY_ADDRESS_NAME,
                   '',
                   '',
                   $order_subject,
                   $html_mail,
                   $txt_mail,
                   3
                   );
                 
      //send copy to admin
      if (defined('STATUS_EMAIL_SENT_COPY_TO_ADMIN') && STATUS_EMAIL_SENT_COPY_TO_ADMIN == 'true') {
        xtc_php_mail(EMAIL_BILLING_ADDRESS,
                     EMAIL_BILLING_NAME,
                     EMAIL_BILLING_ADDRESS,
                     STORE_NAME,
                     EMAIL_BILLING_FORWARDING_STRING,
                     $order->customer['email_address'],
                     $order->customer['name'],
                     '',
                     '',
                     $order_subject,
                     $html_mail,
                     $txt_mail,
                     4
                     );
      }
    }
  }
?>