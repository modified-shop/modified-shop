<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommerce; www.oscommerce.com
   (c) 2003      nextcommerce; www.nextcommerce.org
   (c) 2006      xt:Commerce; www.xt-commerce.com

   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

if(preg_match('#' . basename(__FILE__) . '#', $_SERVER['PHP_SELF'])) {
  die('Direct Access to this location is not allowed.');
}

// check if customer is allowed to send this order!
$order_query_check = xtc_db_query("SELECT customers_id
                                     FROM ".TABLE_ORDERS."
                                    WHERE orders_id='".(int)$insert_id."'");
$order_check = xtc_db_fetch_array($order_query_check);

if ((isset($send_order_customer_id)
     ? (isset($order_check['customers_id']) && (int)$send_order_customer_id === (int)$order_check['customers_id'])
     : (isset($_SESSION['customer_id'])
        && (int)$_SESSION['customer_id'] === (int)$order_check['customers_id']))
    || (isset($send_by_admin) && $send_by_admin == true)
    )
{
  $order = new order($insert_id);

  if (isset($send_by_admin)) {
    $xtPrice = new xtcPrice($order->info['currency'], $order->info['status']);
  }

  if (!isset($main) || !is_object($main)) {
    require_once (DIR_FS_CATALOG.'includes/classes/main.php');
    $main = new main($order->info['languages_id']);
  }

  $smarty->assign('address_label_customer', xtc_address_format($order->customer['format_id'], $order->customer, 1, '', '<br />'));
  $smarty->assign('address_label_shipping', xtc_address_format($order->delivery['format_id'], $order->delivery, 1, '', '<br />'));
  $smarty->assign('address_label_payment', xtc_address_format($order->billing['format_id'], $order->billing, 1, '', '<br />'));
  $smarty->assign('csID', $order->customer['csID']);

  $order_total = $order->getTotalData($insert_id, true);
  $smarty->assign('order_data', $order->getOrderData($insert_id, true));
  $smarty->assign('order_total', $order_total['data']);

  // assign language to template for caching
  $smarty->assign('language', $order->info['language']);
  $smarty->assign('tpl_path', HTTP_SERVER.DIR_WS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/');
  $smarty->assign('logo_path', HTTP_SERVER.DIR_WS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/img/');
  $smarty->assign('oID', $order->info['order_id']);

  //shipping method
  $shipping_class = explode('_', $order->info['shipping_class']);
  if ($order->info['shipping_class'] != '' && $shipping_class[0] != 'free') {
    include_once (DIR_FS_CATALOG . 'lang/'.$order->info['language'].'/modules/shipping/'.$shipping_class[0].'.php');
    $shipping_method = constant(strtoupper('MODULE_SHIPPING_'.$shipping_class[0].'_TEXT_TITLE'));
  } else {
    include_once (DIR_FS_CATALOG . 'lang/'.$order->info['language'].'/modules/order_total/ot_shipping.php');
    $shipping_method = FREE_SHIPPING_TITLE;
  }
  $smarty->assign('SHIPPING_METHOD', $shipping_method);
  $smarty->assign('SHIPPING_CLASS', $shipping_class[0]);
  
  //payment method
  $payment_method = $payment_class = '';
  if ($order->info['payment_method'] != '' && $order->info['payment_method'] != 'no_payment') {    
    require_once (DIR_FS_CATALOG.'includes/classes/payment.php');
    $payment_method = payment::payment_title($order->info['payment_method'], $order->info['order_id'], $order->info['language']);
    $payment_class = $order->info['payment_class'];
  }
  $smarty->assign('PAYMENT_METHOD', $payment_method);
  $smarty->assign('PAYMENT_CLASS', $payment_class);
  
  $smarty->assign('DATE', xtc_date_long($order->info['date_purchased']));
  $smarty->assign('NAME', encode_htmlspecialchars($order->customer['name'], ENT_NOQUOTES));
  $smarty->assign('GENDER', $order->customer['gender']);
  $smarty->assign('CITY', encode_htmlspecialchars($order->customer['city'], ENT_NOQUOTES));
  $smarty->assign('POSTCODE', encode_htmlspecialchars($order->customer['postcode'], ENT_NOQUOTES));
  $smarty->assign('STATE', encode_htmlspecialchars($order->customer['state'], ENT_NOQUOTES));
  $smarty->assign('COUNTRY', $order->customer['country']);
  $smarty->assign('COMPANY', encode_htmlspecialchars($order->customer['company'], ENT_NOQUOTES));
  $smarty->assign('STREET', encode_htmlspecialchars($order->customer['street_address'], ENT_NOQUOTES));
  $smarty->assign('FIRSTNAME', encode_htmlspecialchars($order->customer['firstname'], ENT_NOQUOTES));
  $smarty->assign('LASTNAME', encode_htmlspecialchars($order->customer['lastname'], ENT_NOQUOTES));

  $smarty->assign('COMMENTS', encode_htmlspecialchars($order->info['comments'], ENT_NOQUOTES));
  $smarty->assign('EMAIL', encode_htmlspecialchars($order->customer['email_address'], ENT_NOQUOTES));
  $smarty->assign('PHONE',encode_htmlspecialchars($order->customer['telephone'], ENT_NOQUOTES));
  $smarty->assign('vatID', encode_htmlspecialchars($order->customer['vat_id'], ENT_NOQUOTES));

  // PAYMENT MODUL TEXTS
  $payment_method_array = array('eustandardtransfer','moneyorder');
  if (in_array($order->info['payment_method'],$payment_method_array)) {
    $payment_text = defined('MODULE_PAYMENT_'.strtoupper($order->info['payment_method']).'_TEXT_DESCRIPTION') ? sprintf(constant('MODULE_PAYMENT_'.strtoupper($order->info['payment_method']).'_TEXT_DESCRIPTION'), $insert_id, $xtPrice->xtcFormatCurrency($order->info['pp_total'])) : '';
    $smarty->assign('PAYMENT_INFO_HTML', $payment_text);
    $smarty->assign('PAYMENT_INFO_TXT', str_replace("<br />", "\n", $payment_text));
  }
  
  // Cash on Delivery
  if ($order->info['payment_method'] == 'cod' && (defined('MODULE_PAYMENT_COD_DISPLAY_INFO') && MODULE_PAYMENT_COD_DISPLAY_INFO == 'True')) {
    $smarty->assign('PAYMENT_INFO_HTML', MODULE_PAYMENT_COD_TEXT_INFO);
    $smarty->assign('PAYMENT_INFO_TXT', str_replace("<br />", "\n", MODULE_PAYMENT_COD_TEXT_INFO));
  }
  
  //allow duty-note in email
  $smarty->assign('DELIVERY_DUTY_INFO', $main->getDeliveryDutyInfo($order->delivery['country_iso_2']));

  //absolute image path
  $smarty->assign('img_path', HTTP_SERVER.DIR_WS_CATALOG.DIR_WS_IMAGES.'product_images/'. (defined('SHOW_IMAGES_IN_EMAIL_DIR')? SHOW_IMAGES_IN_EMAIL_DIR : 'thumbnail').'_images/');
  
  // dont allow cache
  $smarty->caching = 0;

  // revocation to email 
  require_once (DIR_FS_INC . 'get_lang_id_by_directory.inc.php');
  $lang_id = ((isset($order->info['languages_id']) && $order->info['languages_id'] != '0')  ? $order->info['languages_id'] : get_lang_id_by_directory($order->info['language']));
  $shop_content_data = $main->getContentData(REVOCATION_ID, $lang_id, $order->info['status']);
  //Image path correction - absolute path needed
  $shop_content_data = str_replace('src="'.DIR_WS_CATALOG.'images/', 'src="'.((ENABLE_SSL === true) ? HTTPS_SERVER : HTTP_SERVER).DIR_WS_CATALOG.'images/', $shop_content_data);
  $smarty->assign('REVOCATION_HTML', ((isset($shop_content_data['content_text'])) ? $shop_content_data['content_text'] : ''));
  $smarty->assign('REVOCATION_TXT', ((isset($shop_content_data['content_text'])) ? $shop_content_data['content_text'] : ''));

  // agb to email 
  $shop_content_data = $main->getContentData(3, $lang_id, $order->info['status']);
  //Image path correction - absolute path needed
  $shop_content_data = str_replace('src="'.DIR_WS_CATALOG.'images/', 'src="'.((ENABLE_SSL === true) ? HTTPS_SERVER : HTTP_SERVER).DIR_WS_CATALOG.'images/', $shop_content_data);
  $smarty->assign('AGB_HTML', ((isset($shop_content_data['content_text'])) ? $shop_content_data['content_text'] : ''));
  $smarty->assign('AGB_TXT', ((isset($shop_content_data['content_text'])) ? $shop_content_data['content_text'] : ''));

  // privacy policy to email 
  $shop_content_data = $main->getContentData(2, $lang_id, $order->info['status']);
  //Image path correction - absolute path needed
  $shop_content_data = str_replace('src="'.DIR_WS_CATALOG.'images/', 'src="'.((ENABLE_SSL === true) ? HTTPS_SERVER : HTTP_SERVER).DIR_WS_CATALOG.'images/', $shop_content_data);
  $smarty->assign('PRIVACY_POLICY_HTML', ((isset($shop_content_data['content_text'])) ? $shop_content_data['content_text'] : ''));
  $smarty->assign('PRIVACY_POLICY_TXT', ((isset($shop_content_data['content_text'])) ? $shop_content_data['content_text'] : ''));


  if (DOWNLOAD_ENABLED == 'true') {
    $send_order = true;
    $_GET['order_id'] = $order->info['order_id'];
    include (DIR_WS_MODULES.'downloads.php');
  }

  //email attachments
  $email_attachments = defined('EMAIL_BILLING_ATTACHMENTS') ? EMAIL_BILLING_ATTACHMENTS : '';

  foreach(auto_include(DIR_FS_CATALOG.'includes/extra/send_order/data/','php') as $file) require ($file);
  
  $smarty->caching = 0;
  $html_mail = $smarty->fetch(CURRENT_TEMPLATE.'/mail/'.$order->info['language'].'/order_mail.html');
  $txt_mail = $smarty->fetch(CURRENT_TEMPLATE.'/mail/'.$order->info['language'].'/order_mail.txt');
  
  // create subject
  $order_subject = str_replace('{$nr}', $insert_id, EMAIL_BILLING_SUBJECT_ORDER);
  $order_subject = str_replace('{$date}', xtc_date_long($order->info['date_purchased']), $order_subject); // Tomcraft - 2011-12-28 - Use date_puchased instead of current date in E-Mail subject
  $order_subject = str_replace('{$lastname}', $order->customer['lastname'], $order_subject);
  $order_subject = str_replace('{$firstname}', $order->customer['firstname'], $order_subject);

  foreach(auto_include(DIR_FS_CATALOG.'includes/extra/send_order/mail/','php') as $file) require ($file);
    
  // send mail to admin
  // BOF - PayPal webhook customer-only retry
  if (ORDER_EMAIL_SEND_COPY_TO_ADMIN == 'true'
      && empty($paypal_webhook_mail_customer_only)) {
  // EOF - PayPal webhook customer-only retry
    xtc_php_mail(EMAIL_BILLING_ADDRESS,
                 EMAIL_BILLING_NAME,
                 EMAIL_BILLING_ADDRESS,
                 STORE_NAME,
                 EMAIL_BILLING_FORWARDING_STRING,
                 $order->customer['email_address'],
                 $order->customer['firstname'].' '.$order->customer['lastname'],
                 $email_attachments,
                 '',
                 $order_subject,
                 $html_mail,
                 $txt_mail,
                 4
                 );
  }
  
  // send mail to customer
  // BOF - PayPal webhook transport result
  if (isset($paypal_webhook_mail_customer_only)) {
    $paypal_webhook_mail_customer_sent = null;
  }
  if (isset($paypal_webhook_mail_customer_only) ? SEND_EMAILS == 'true' : (SEND_EMAILS == 'true' || (isset($send_by_admin) && $send_by_admin == true))) {
    $paypal_webhook_mail_result = xtc_php_mail(EMAIL_BILLING_ADDRESS,
                 EMAIL_BILLING_NAME,
                 $order->customer['email_address'],
                 $order->customer['firstname'].' '.$order->customer['lastname'],
                 '',
                 EMAIL_BILLING_REPLY_ADDRESS,
                 EMAIL_BILLING_REPLY_ADDRESS_NAME,
                 $email_attachments,
                 '',
                 $order_subject,
                 $html_mail,
                 $txt_mail,
                 2
                 );
    if (isset($paypal_webhook_mail_customer_only)) {
      $paypal_webhook_mail_customer_sent = ($paypal_webhook_mail_result === true);
    }
    if (isset($micropayment_customer_mail_sent)) {
      $micropayment_customer_mail_sent = ($paypal_webhook_mail_result === true);
    }
    unset($paypal_webhook_mail_result);
    // EOF - PayPal webhook transport result
                 
    if (isset($sepa_html_mail) && empty($paypal_webhook_mail_customer_only)) {
      xtc_php_mail(EMAIL_BILLING_ADDRESS,
                   EMAIL_BILLING_NAME,
                   $banktransfer_owner_email,
                   $banktransfer_owner,
                   '',
                   EMAIL_BILLING_REPLY_ADDRESS,
                   EMAIL_BILLING_REPLY_ADDRESS_NAME,
                   '',
                   '',
                   $order_subject,
                   $sepa_html_mail,
                   $sepa_txt_mail,
                   2
                 );
    }
  }

  // BOF - PayPal webhook customer-only retry
  if (AFTERBUY_ACTIVATED == 'true'
      && empty($paypal_webhook_mail_customer_only)) {
  // EOF - PayPal webhook customer-only retry
    require_once (DIR_WS_CLASSES.'afterbuy.php');
    $aBUY = new xtc_afterbuy_functions($insert_id);
    if (isset($send_order_country_id, $send_order_zone_id)) {
      $aBUY->customer_country_id = $send_order_country_id;
      $aBUY->customer_zone_id = $send_order_zone_id;
    }
    if ($aBUY->order_send())
      $aBUY->process_order();
  }

  if (isset($send_by_admin)) {
    $customer_notified = '1';
    $orders_status_id = ($order->info['orders_status'] < 1) ? DEFAULT_ORDERS_STATUS_ID : $order->info['orders_status'];
    $comments = encode_utf8(decode_htmlentities(COMMENT_SEND_ORDER_BY_ADMIN));
    
    if (defined('MODULE_ORDER_MAIL_STEP_STATUS')
        && MODULE_ORDER_MAIL_STEP_STATUS == 'true'
        )
    {
      if ($action == 'send') {
        $orders_status_id = ($order->info['orders_status'] != MODULE_ORDER_MAIL_STEP_ORDERS_STATUS_ID) ? MODULE_ORDER_MAIL_STEP_ORDERS_STATUS_ID : $order->info['orders_status'];
        $messageStack->add_session(SUCCESS_ORDER_SEND, 'success');
      } else {
        $comments = encode_utf8(decode_htmlentities(COMMENT_SEND_ORDER_MAIL_STEP));
        $messageStack->add_session(SUCCESS_ORDER_MAIL_STEP_SEND, 'success');
      }
    } else {
      $messageStack->add_session(SUCCESS_ORDER_SEND, 'success');
    }
    
    $sql_data_array = array(
      'orders_status' => (int)$orders_status_id,
      'last_modified' => 'now()'
    );     
    xtc_db_perform(TABLE_ORDERS,$sql_data_array,'update',"orders_id = '".(int)$insert_id."'");
    
    $sql_data_array = array(
      'orders_id' => (int)$insert_id,
      'orders_status_id' => (int)$orders_status_id,
      'date_added' => 'now()',
      'customer_notified' => $customer_notified,
      'comments' => $comments,
    );  
    xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY,$sql_data_array);
    
    if (!isset($redirect_to_admin)) {
      if (isset($_GET['site']) && $_GET['site'] == 1) {
        xtc_redirect(xtc_href_link(FILENAME_ORDERS, 'oID='.$_GET['oID'].'&action=edit'));
      } else {
        xtc_redirect(xtc_href_link(FILENAME_ORDERS, 'oID='.$_GET['oID']));
      }
    }
  }
} else {
  $smarty->assign('language', $_SESSION['language']);
  $smarty->assign('ERROR', 'You are not allowed to view this order!');
  $smarty->display(CURRENT_TEMPLATE.'/module/error_message.html');
}
