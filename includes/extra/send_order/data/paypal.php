<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

$paypal_payment_method = array(
  'paypalpui',
  'paypalplus',
  'paypalclassic',
  'paypalcart',
  'paypallink',
  'paypalpluslink',
);

if (is_object($order) && in_array($order->info['payment_method'], $paypal_payment_method)) {

  // include needed classes
  require_once(DIR_FS_EXTERNAL.'paypal/classes/PayPalPayment.php');

  $paypal = new PayPalPayment($order->info['payment_method']);
  
  $tpl_file = DIR_FS_EXTERNAL.'paypal/templates/payment_info.html';
  if (is_file(DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/module/paypal/payment_info.html')) {
    $tpl_file = DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/module/paypal/payment_info.html';
  }

  if (strpos($order->info['payment_method'], 'link') !== false) {
    require_once (DIR_FS_CATALOG.'includes/classes/payment.php');
    $paypal_payment_info = array(
      array ('title' => payment::payment_title($order->info['payment_method'], $order->info['order_id'], $order->info['language']).': ', 
             'class' => $paypal->code,
             'fields' => array(array('title' => '',
                                     'field' => sprintf(constant('MODULE_PAYMENT_'.strtoupper($paypal->code).'_TEXT_SUCCESS'), $paypal->create_paypal_link($order->info['order_id'])),
                                     )
                               )
             )
    );
    
    $paypal_smarty = new Smarty();
    if (defined('RUN_MODE_ADMIN')) {
      $paypal_smarty->template_dir = DIR_FS_CATALOG.'templates';
      $paypal_smarty->compile_dir = DIR_FS_CATALOG.'templates_c';
      $paypal_smarty->config_dir = DIR_FS_CATALOG.'lang';
    }
    $paypal_smarty->caching = 0;
    $paypal_smarty->assign('PAYMENT_INFO', $paypal_payment_info);
    $paypal_smarty->assign('language', $order->info['language']);
    $payment_info_content = $paypal_smarty->fetch($tpl_file);

    $smarty->assign('PAYMENT_INFO_HTML', $payment_info_content);
    $smarty->assign('PAYMENT_INFO_TXT', sprintf(constant('MODULE_PAYMENT_'.strtoupper($paypal->code).'_TEXT_SUCCESS'), $paypal->create_paypal_link($order->info['order_id'], true)));

  } else {
    $paypal_payment_info = $paypal->get_payment_instructions($order->info['order_id']);
  
    if (is_array($paypal_payment_info)) {
      // the bank details come after the order, a confirmation sent before them lacks them
      $send_order_duty_markers[] = 'paypal_instructions';

      $paypal_smarty = new Smarty();
      if (defined('RUN_MODE_ADMIN')) {
        $paypal_smarty->template_dir = DIR_FS_CATALOG.'templates';
        $paypal_smarty->compile_dir = DIR_FS_CATALOG.'templates_c';
        $paypal_smarty->config_dir = DIR_FS_CATALOG.'lang';
      }
      $paypal_smarty->caching = 0;
      $paypal_smarty->assign('PAYMENT_INFO', $paypal_payment_info);
      $paypal_smarty->assign('language', $order->info['language']);
      
      $payment_info_content = $paypal_smarty->fetch($tpl_file);
  
      $smarty->assign('PAYMENT_INFO_HTML', $payment_info_content);
      $smarty->assign('PAYMENT_INFO_TXT', $payment_info_content);
    }
  }
  
}

if (isset($_SESSION['paypal_express_new_customer']) 
    && $_SESSION['paypal_express_new_customer'] == 'true'
    && !isset($send_by_admin)
    && is_object($order)
    ) 
{
  require_once (DIR_FS_INC.'xtc_random_charcode.inc.php');
  
  $vlcode = xtc_random_charcode(32);
  $link = xtc_href_link(FILENAME_PASSWORD_DOUBLE_OPT, 'action=verified&customers_id='.$order->customer['ID'].'&key='.$vlcode, 'SSL', false);

  // send_order.php stores the key once the mail went out, a skipped mail keeps the link of the last one
  if (isset($send_order_password_request_key)) {
    $send_order_password_request_key = hash('sha256', $vlcode);
  } else {
    $sql_data_array = array('password_request_key' => hash('sha256', $vlcode));
    xtc_db_perform(TABLE_CUSTOMERS, $sql_data_array, 'update', "customers_id = '" . $order->customer['ID'] . "'");
  }
  
  $smarty->assign('NEW_PASSWORD', $link);
}
