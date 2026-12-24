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

// for the caller: true sent or handed over before, null left out on purpose, false failed or never tried
$send_order_customer_mail = false;

// check if customer is allowed to send this order!
$order_query_check = xtc_db_query("SELECT customers_id
                                     FROM ".TABLE_ORDERS."
                                    WHERE orders_id='".(int)$insert_id."'");
$order_check = xtc_db_fetch_array($order_query_check);

if ((isset($send_order_customer_id)
     ? $send_order_customer_id == $order_check['customers_id']
     : (isset($_SESSION['customer_id']) && $_SESSION['customer_id'] == $order_check['customers_id'])
     ) || (isset($send_by_admin) && $send_by_admin == true)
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

  $order_total = $order->getTotalData($insert_id);
  $smarty->assign('order_data', $order->getOrderData($insert_id));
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
  // customer data must not add markup, text mails decode with ENT_NOQUOTES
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
  $smarty->assign('PHONE', encode_htmlspecialchars($order->customer['telephone'], ENT_NOQUOTES));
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

  // a hook names the duty of a mail it sends in place of the confirmation (never sepa_mail or *_copy),
  // and adds a marker for data the mail carries that came after the order, held in stored data of the order
  require_once(DIR_FS_CATALOG.'includes/classes/order_duties.php');
  $send_order_duty_class = order_duties::ORDER_MAIL;
  $send_order_duty_markers = array();

  // a hook hands the hash of the key behind a link in the customer mail, stored only when that mail goes out
  $send_order_password_request_key = '';

  // a link is released by a status reached after the order, one marker per link
  if (isset($dl) && is_array($dl)) {
    foreach ($dl as $send_order_duty_download) {
      if (isset($send_order_duty_download['allowed'], $send_order_duty_download['id']) && $send_order_duty_download['allowed'] === true) {
        $send_order_duty_markers[] = 'download:'.$send_order_duty_download['id'];
      }
    }
  }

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

  // runs before the mails so the confirmation can be left to afterbuy
  $afterbuy_sent = false;
  if (defined('MODULE_AFTERBUY_STATUS') && MODULE_AFTERBUY_STATUS == 'true') {
    require_once (DIR_WS_CLASSES.'afterbuy.php');
    $aBUY = new xtc_afterbuy_functions($insert_id);
    // set by send_order_mail(), the tax rates need the region of the order, not of the visitor
    if (isset($send_order_country_id, $send_order_zone_id)) {
      $aBUY->customer_country_id = $send_order_country_id;
      $aBUY->customer_zone_id = $send_order_zone_id;
    }
    if ($aBUY->order_send()) {
      $aBUY->process_order();
      // process_order() sets the flag order_send() reads, so it now reports whether afterbuy took the order
      $afterbuy_sent = !$aBUY->order_send();
    } else {
      $afterbuy_sent = true;
    }
  }

  // an automatic retry skips a mail handed over before unless it now carries a new marker, the administration always sends
  $send_order_duties = new order_duties($insert_id);
  $send_order_duty_forced = (isset($send_by_admin) && $send_by_admin == true);
  $send_order_duty_copy = order_duties::copy_class($send_order_duty_class);

  // send mail to admin, a retry of a failed confirmation sent it the first time already
  if (ORDER_EMAIL_SEND_COPY_TO_ADMIN == 'true'
      && !(isset($send_order_customer_only) && $send_order_customer_only === true)
      && $send_order_duties->locked($send_order_duty_copy, $send_order_duty_forced, 0, 0, $send_order_duty_markers) === false
      )
  {
    $send_order_duties->start($send_order_duty_copy);
    $send_order_duty_sent = xtc_php_mail(EMAIL_BILLING_ADDRESS,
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
    $send_order_duties->finish($send_order_duty_copy, $send_order_duty_sent, 0, 0, $send_order_duty_markers);
  }
  
  // send mail to customer
  $send_order_customer_mail = null;
  if (SEND_EMAILS == 'true' || (isset($send_by_admin) && $send_by_admin == true)) {
    // afterbuy sends the confirmation itself, a mail requested in the administration always
    // goes out, which is what send_order_mail() passes the flag on for
    $skip_order_mail = ($afterbuy_sent === true
                        && defined('MODULE_AFTERBUY_ORDER_MAIL')
                        && MODULE_AFTERBUY_ORDER_MAIL == 'false'
                        && !defined('RUN_MODE_ADMIN')
                        );

    // a confirmation handed over before counts as sent, so what the caller records for a sent mail follows
    $send_order_duty_locked = ($skip_order_mail === false && $send_order_duties->locked($send_order_duty_class, $send_order_duty_forced, 0, 0, $send_order_duty_markers) === true);
    if ($send_order_duty_locked === true) {
      $send_order_customer_mail = true;
    }

    if ($skip_order_mail === false && $send_order_duty_locked === false) {
      $send_order_duties->start($send_order_duty_class);
      $send_order_customer_mail = xtc_php_mail(EMAIL_BILLING_ADDRESS,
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
      // before finish(), a request ending in between leaves the duty unfinished, so the next call sends the mail again
      if ($send_order_customer_mail === true && $send_order_password_request_key != '') {
        xtc_db_perform(TABLE_CUSTOMERS, array('password_request_key' => $send_order_password_request_key), 'update', "customers_id = '".(int)$order->customer['ID']."'");
      }
      $send_order_duties->finish($send_order_duty_class, $send_order_customer_mail, 0, 0, $send_order_duty_markers);
    }

    if (isset($sepa_html_mail)
        && $send_order_duties->locked(order_duties::SEPA_MAIL, $send_order_duty_forced) === false
        )
    {
      $send_order_duties->start(order_duties::SEPA_MAIL);
      $send_order_duty_sent = xtc_php_mail(EMAIL_BILLING_ADDRESS,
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
      $send_order_duties->finish(order_duties::SEPA_MAIL, $send_order_duty_sent);
    }
  }
  unset($send_order_duties, $send_order_duty_class, $send_order_duty_copy, $send_order_duty_download, $send_order_duty_forced, $send_order_duty_locked, $send_order_duty_markers, $send_order_duty_sent, $send_order_password_request_key);

} else {
  $smarty->assign('language', $_SESSION['language']);
  $smarty->assign('ERROR', 'You are not allowed to view this order!');
  $smarty->display(CURRENT_TEMPLATE.'/module/error_message.html');
}
