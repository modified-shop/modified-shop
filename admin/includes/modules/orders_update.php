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
  
  $current_status = (int)$order->info['orders_status'];
  $status = (isset($status) && is_scalar($status) && ctype_digit((string)$status)) ? (int)$status : $current_status;
  if ($status != $current_status
      && xtc_db_num_rows(xtc_db_query("SELECT orders_status_id
                                        FROM ".TABLE_ORDERS_STATUS."
                                       WHERE orders_status_id = '".$status."'
                                       LIMIT 1")) < 1)
  {
    $status = $current_status;
  }
  if ($order->info['orders_status'] != $status || $comments != '' || $email_preview) {
    if (!empty($shipcloud_event_id)) {
      $order_updated = shipcloud_store_order_event_history(
        (int)$shipcloud_event_id, $oID, $comments, isset($_POST['notify']) && $_POST['notify'] === 'on'
      );
      if ($order_updated !== true) {
        return;
      }
      xtc_db_query("UPDATE ".TABLE_ORDERS." SET last_modified = NOW() WHERE orders_id = '".(int)$oID."'");
    }

    if (!$email_preview && empty($shipcloud_event_id)) {  
      xtc_db_query("UPDATE ".TABLE_ORDERS."
                       SET orders_status = ".(int)$status.",
                           last_modified = now()
                     WHERE orders_id = '".(int)$oID."'");
    }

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
    
      $smarty->assign('order', $order);
      $smarty->assign('order_data', $order->getOrderData($oID, true));

      $smarty->assign('tpl_path',DIR_WS_BASE.'templates/'.CURRENT_TEMPLATE.'/');
      $smarty->assign('logo_path', HTTP_SERVER.DIR_WS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/img/');
      $smarty->assign('NAME', encode_htmlspecialchars($order->customer['name'], ENT_NOQUOTES));
      $smarty->assign('ORDER_NR', $order->info['order_id']);
      $smarty->assign('ORDER_ID', $oID);
      //send no order link to customers with guest account
      if ($order->customer['status'] != DEFAULT_CUSTOMERS_STATUS_ID_GUEST) {
        $smarty->assign('ORDER_LINK', xtc_catalog_href_link(FILENAME_CATALOG_ACCOUNT_HISTORY_INFO, 'order_id='.$oID, 'SSL'));
      }
      // track & trace
      $tracking_array = get_tracking_link($oID, $lang_code, ((isset($_POST['tracking_id']) && is_array($_POST['tracking_id'])) ? $_POST['tracking_id'] : array('0')));
      $smarty->assign('PARCEL_COUNT', count($tracking_array));
      $smarty->assign('PARCEL_ARRAY', $tracking_array);
    
      $smarty->assign('ORDER_DATE', xtc_date_long($order->info['date_purchased']));
      $smarty->assign('NOTIFY_COMMENTS', nl2br(encode_htmlspecialchars($notify_comments, ENT_NOQUOTES)));
      $smarty->assign('ORDER_STATUS', isset($orders_status_lang_array[$lang][$status]) ? $orders_status_lang_array[$lang][$status] : '');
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

      $customer_notified = 1;
    }
    
    $sql_data_array = array(
      'orders_id' => $oID,
      'orders_status_id' => $status,
      'date_added' => 'now()',
      'customer_notified' => $customer_notified,
      'comments' => $comments,
      'comments_sent' => ((isset($_POST['notify_comments']) && $_POST['notify_comments'] == 'on') ? 1 : 0)
    );
    if (empty($shipcloud_event_id)) {
      xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY,$sql_data_array);
    }
    $order_updated = true;
  }
?>