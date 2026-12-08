<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project (earlier name of osCommerce)
   (c) 2002-2003 osCommerce (gv_send.php,v 1.1.2.3 2003/05/12); www.oscommerce.com
   (c) 2006 XT-Commerce (gv_send.php 1034 2005-07-15)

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

require ('includes/application_top.php');

if (ACTIVATE_GIFT_SYSTEM != 'true') {
  xtc_redirect(FILENAME_DEFAULT);
}

// if the customer is not logged on, redirect them to the login page
if (!isset ($_SESSION['customer_id'])) {
  xtc_redirect(xtc_href_link(FILENAME_LOGIN, '', 'SSL'));
}

// include needed functions
require_once (DIR_FS_INC.'xtc_validate_email.inc.php');

// smarty
$smarty = new Smarty();

if (isset($_POST['back_x']) || isset($_POST['back_y']) || isset($_POST['back'])) {
  $_GET['action'] = '';
}

$valid_params = array(
  'to_name',
  'to_email',
  'amount',
  'message',
  'send_name',
);

// prepare variables
foreach ($_POST as $key => $value) {
  if ((!isset(${$key}) || !is_object(${$key})) && in_array($key , $valid_params)) {
    ${$key} = (is_array($value) ? '' : xtc_db_prepare_input($value));
  }
}

$error = false;
if (isset($_GET['action']) && $_GET['action'] == 'send') {
  if (xtc_validate_email($to_email) == false) {
    $error = true;
    $messageStack->add('gv_send', ERROR_ENTRY_EMAIL_ADDRESS_CHECK);
  }
  
  $gv_query = xtc_db_query("SELECT amount 
                              FROM ".TABLE_COUPON_GV_CUSTOMER." 
                             WHERE customer_id = '".(int)$_SESSION['customer_id']."'");
  $gv_result = xtc_db_fetch_array($gv_query);
  $gv_amount = number_format((float)xtc_input_validation($amount, 'amount'), (int)$xtPrice->currencies[$xtPrice->actualCurr]['decimal_places'], '.', '');
  $gv_debit = number_format((float)$xtPrice->xtcRemoveCurr($gv_amount), 4, '.', '');

  if ((float)$gv_debit <= 0 || (float)$gv_debit > 99999999999.9999
      || !is_array($gv_result)
      || (float)$gv_debit > (float)$gv_result['amount']
      )
  {
    $error = true;
    $messageStack->add('gv_send', ERROR_ENTRY_AMOUNT_CHECK);
  }
}


if (isset($_GET['action']) && $_GET['action'] == 'send' && !$error) {
  $gv_token_bytes = false;
  if (!isset($modified_session_handler) || !method_exists($modified_session_handler, 'holds_lock') || $modified_session_handler->holds_lock() !== false) {
    if (function_exists('random_bytes')) {
      try {
        $gv_token_bytes = random_bytes(32);
      } catch (Exception $e) {
        // Fail closed when the request cannot generate a secure token.
      }
    } elseif (function_exists('openssl_random_pseudo_bytes')) {
      $gv_token_bytes = openssl_random_pseudo_bytes(32, $gv_token_strong);
      if (!$gv_token_strong) {
        $gv_token_bytes = false;
      }
    }
  }
  if ($gv_token_bytes === false) {
    $error = true;
    $messageStack->add('gv_send', ENTRY_TOKEN_ERROR);
  } else {
    $gv_send_token = bin2hex($gv_token_bytes);
    if (!isset($_SESSION['gv_send_tokens']) || !is_array($_SESSION['gv_send_tokens'])) {
      $_SESSION['gv_send_tokens'] = array();
    }
    $_SESSION['gv_send_tokens'][$gv_send_token] = (int)$_SESSION['customer_id'];
    $_SESSION['gv_send_tokens'] = array_slice($_SESSION['gv_send_tokens'], -10, null, true);
  }
}

if (isset($_GET['action']) && $_GET['action'] == 'process') {
  $gv_send_token = (isset($_POST['gv_send_token']) && is_string($_POST['gv_send_token'])) ? $_POST['gv_send_token'] : '';
  if ((isset($modified_session_handler) && method_exists($modified_session_handler, 'holds_lock') && $modified_session_handler->holds_lock() === false)
      || !preg_match('/^[a-f0-9]{64}\z/', $gv_send_token)
      || !isset($_SESSION['gv_send_tokens'][$gv_send_token])
      || $_SESSION['gv_send_tokens'][$gv_send_token] !== (int)$_SESSION['customer_id']) {
    $error = true;
    $messageStack->add('gv_send', ENTRY_TOKEN_ERROR);
    $_GET['action'] = 'send';
  } else {
    unset($_SESSION['gv_send_tokens'][$gv_send_token]);
  }
}
if (isset($_GET['action']) && $_GET['action'] == 'process') {
  $gv_code = create_coupon_code(10);
  $gv_amount = number_format((float)xtc_input_validation($amount, 'amount'), (int)$xtPrice->currencies[$xtPrice->actualCurr]['decimal_places'], '.', '');
  $gv_debit = number_format((float)$xtPrice->xtcRemoveCurr($gv_amount), 4, '.', '');
  $gv_debited = false;
  $gv_debit_failed = false;
  $gv_booking_error = (defined('ERROR_GV_SEND_BOOKING') ? ERROR_GV_SEND_BOOKING : 'The voucher could not be booked. Please try again later.');
  if ((float)$gv_debit > 0 && (float)$gv_debit <= 99999999999.9999) {
    xtc_db_query("UPDATE ".TABLE_COUPON_GV_CUSTOMER."
                     SET amount = amount - ".$gv_debit."
                   WHERE customer_id = '".(int)$_SESSION['customer_id']."'
                     AND amount >= ".$gv_debit, 'db_link', $gv_debit_info);
    $gv_debit_failed = (!is_array($gv_debit_info) || $gv_debit_info['success'] !== true);
    $gv_debited = ($gv_debit_failed === false && $gv_debit_info['affected_rows'] == 1);
  }
  if ($gv_debited === true) {
    // The session marker disappears if the database connection is replaced.
    $gv_attempt = hash('sha256', $gv_code);
    xtc_db_query("SET @modified_gv_send_attempt = '".$gv_attempt."'", 'db_link', $gv_attempt_info);
    xtc_db_query("INSERT INTO ".TABLE_COUPONS." (coupon_type, coupon_code, date_created, coupon_amount)
                  VALUES ('G', '".xtc_db_input($gv_code)."', now(), '".$gv_debit."')", 'db_link', $gv_insert_info);
    $insert_id = ((is_array($gv_insert_info) && $gv_insert_info['success'] === true) ? (int)$gv_insert_info['insert_id'] : 0);
    if ($insert_id < 1) {
      $gv_errno = isset($gv_insert_info['errno']) ? (int)$gv_insert_info['errno'] : 0;
      $gv_refunded = false;
      if (is_array($gv_insert_info) && $gv_insert_info['success'] === false
          && $gv_attempt_info['success'] === true
          && ($gv_errno < 2000 || $gv_errno >= 3000)) {
        // Check the original SQL session and the absence of the coupon in the credit statement itself.
        // On MyISAM even a failed AFTER INSERT trigger can leave the coupon in the table.
        xtc_db_query("UPDATE ".TABLE_COUPON_GV_CUSTOMER."
                         SET amount = amount + ".$gv_debit."
                       WHERE customer_id = '".(int)$_SESSION['customer_id']."'
                         AND amount <= 99999999999.9999 - ".$gv_debit."
                         AND @modified_gv_send_attempt = '".$gv_attempt."'
                         AND NOT EXISTS (SELECT 1 FROM ".TABLE_COUPONS."
                                           WHERE coupon_code = '".xtc_db_input($gv_code)."')", 'db_link', $gv_refund_info);
        $gv_refunded = ($gv_refund_info['success'] === true && $gv_refund_info['affected_rows'] == 1);
      }
      if ($gv_refunded !== true) {
        error_log('Voucher send requires reconciliation: customer ' . (int)$_SESSION['customer_id']
                  . ', amount ' . $gv_debit . ', coupon SHA-256 ' . $gv_attempt . ', insert errno ' . $gv_errno);
      }
      $gv_debited = false;
      $gv_debit_failed = true;
    }
  }
  if ($gv_debited !== true) {
    $error = true;
    $messageStack->add('gv_send', ($gv_debit_failed ? $gv_booking_error : ERROR_ENTRY_AMOUNT_CHECK));
    $_GET['action'] = 'send';
  } else {
    $sql_data_array = array(
      'coupon_id' => $insert_id,
      'customer_id_sent' => $_SESSION['customer_id'],
      'sent_firstname' => $_SESSION['customer_first_name'],
      'sent_lastname' => $_SESSION['customer_last_name'],
      'emailed_to' => $to_email,
      'date_sent' => 'now()'
    );
    xtc_db_perform(TABLE_COUPON_EMAIL_TRACK, $sql_data_array);
    
    $gv_email_subject = sprintf(EMAIL_GV_TEXT_SUBJECT, $send_name);

    $smarty->assign('language', $_SESSION['language']);
    $smarty->assign('tpl_path', HTTP_SERVER.DIR_WS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/');    
    $smarty->assign('logo_path', HTTP_SERVER.DIR_WS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/img/');
    $smarty->assign('GIFT_LINK', xtc_href_link(FILENAME_GV_REDEEM, 'gv_no='.$gv_code, 'NONSSL', false));
    $gv_shown = $xtPrice->xtcFormat($xtPrice->xtcCalculateCurr($gv_debit), true);
    $smarty->assign('AMMOUNT', $gv_shown);
    $smarty->assign('AMOUNT', $gv_shown);
    $smarty->assign('GIFT_CODE', $gv_code);
    $smarty->assign('MESSAGE', encode_htmlspecialchars($message, ENT_NOQUOTES));
    $smarty->assign('NAME', encode_htmlspecialchars($to_name, ENT_NOQUOTES));
    $smarty->assign('FROM_NAME', encode_htmlspecialchars($send_name, ENT_NOQUOTES));

    // dont allow cache
    $smarty->caching = 0;

    $html_mail = $smarty->fetch(CURRENT_TEMPLATE.'/mail/'.$_SESSION['language'].'/send_gift_to_friend.html');
    $txt_mail = $smarty->fetch(CURRENT_TEMPLATE.'/mail/'.$_SESSION['language'].'/send_gift_to_friend.txt');

    // send mail
    xtc_php_mail(EMAIL_BILLING_ADDRESS, 
                 EMAIL_BILLING_NAME, 
                 $to_email, 
                 $to_name, 
                 '', 
                 EMAIL_BILLING_REPLY_ADDRESS, 
                 EMAIL_BILLING_REPLY_ADDRESS_NAME, 
                 '', 
                 '', 
                 $gv_email_subject, 
                 $html_mail, 
                 $txt_mail);

  }
}

// build breadcrumb
$breadcrumb->add(NAVBAR_GV_SEND);

// include header
require (DIR_WS_INCLUDES . 'header.php');

// include boxes
$display_mode = 'gv';
require (DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/source/boxes.php');

if (isset($_GET['action']) && $_GET['action'] == 'process') {
  $smarty->assign('action', 'process');
  $smarty->assign('LINK_DEFAULT', '<a href="'.xtc_href_link(FILENAME_DEFAULT, '', 'NONSSL').'">'.xtc_image_button('button_continue.gif', IMAGE_BUTTON_CONTINUE).'</a>');
}

elseif (isset($_GET['action']) && $_GET['action'] == 'send' && $error === false) {
  $smarty->assign('action', 'send');
  $send_name = $_SESSION['customer_first_name'].' '.$_SESSION['customer_last_name'];

  $smarty->assign('FORM_ACTION', xtc_draw_form('gv_process', xtc_href_link(FILENAME_GV_SEND, 'action=process', 'NONSSL'), 'post').xtc_draw_hidden_field('gv_send_token', $gv_send_token));
  $gv_shown = $xtPrice->xtcFormat($xtPrice->xtcCalculateCurr($gv_debit), true);
  $smarty->assign('MAIN_MESSAGE', sprintf(MAIN_MESSAGE, $gv_shown, encode_htmlspecialchars($to_name, ENT_COMPAT | (defined('ENT_SUBSTITUTE') ? ENT_SUBSTITUTE : 0)), encode_htmlspecialchars($to_email, ENT_COMPAT | (defined('ENT_SUBSTITUTE') ? ENT_SUBSTITUTE : 0)), encode_htmlspecialchars($to_name, ENT_COMPAT | (defined('ENT_SUBSTITUTE') ? ENT_SUBSTITUTE : 0)), $gv_shown, encode_htmlspecialchars($send_name, ENT_COMPAT | (defined('ENT_SUBSTITUTE') ? ENT_SUBSTITUTE : 0))));
  if ($message != '') {
    $smarty->assign('PERSONAL_MESSAGE', sprintf(PERSONAL_MESSAGE, encode_htmlspecialchars($send_name, ENT_COMPAT | (defined('ENT_SUBSTITUTE') ? ENT_SUBSTITUTE : 0))));
    $smarty->assign('POST_MESSAGE', encode_htmlspecialchars($message, ENT_COMPAT | (defined('ENT_SUBSTITUTE') ? ENT_SUBSTITUTE : 0)));
  }
  $smarty->assign('HIDDEN_FIELDS', xtc_draw_hidden_field('send_name', $send_name).xtc_draw_hidden_field('to_name', $to_name).xtc_draw_hidden_field('to_email', $to_email).xtc_draw_hidden_field('amount', $gv_amount).xtc_draw_hidden_field('message', $message));
  $smarty->assign('LINK_BACK', xtc_image_submit('button_back.gif', IMAGE_BUTTON_BACK, 'name=back').'</a>');
  $smarty->assign('LINK_SUBMIT', xtc_image_submit('button_send.gif', IMAGE_BUTTON_CONTINUE));
}

elseif (!isset($_GET['action']) || $_GET['action'] == '' || $error !== false) {
  $smarty->assign('action', '');
  $smarty->assign('FORM_ACTION', xtc_draw_form('gv_send', xtc_href_link(FILENAME_GV_SEND, 'action=send', 'NONSSL'), 'post'));
  $smarty->assign('LINK_SEND', xtc_href_link(FILENAME_GV_SEND, 'action=send', 'NONSSL'));
  $smarty->assign('INPUT_TO_NAME', xtc_draw_input_field('to_name', '', 'autocomplete="name"'));
  $smarty->assign('INPUT_EMAIL', xtc_draw_input_field('to_email', '', 'autocomplete="email"'));
  $smarty->assign('INPUT_AMOUNT', xtc_draw_input_field('amount', '', '', 'text', false));
  $smarty->assign('TEXTAREA_MESSAGE', xtc_draw_textarea_field('message', 'soft', 50, 15));
  $smarty->assign('LINK_SUBMIT', xtc_image_submit('button_continue.gif', IMAGE_BUTTON_CONTINUE));
}

if ($messageStack->size('gv_send') > 0) {
  $smarty->assign('error_message', $messageStack->output('gv_send'));
}

$smarty->assign('GV_FAQ_LINK', $main->getContentLink(6, MORE_INFO,'NONSSL'));
$smarty->assign('FORM_END', '</form>');
$smarty->assign('language', $_SESSION['language']);

$main_content = $smarty->fetch(CURRENT_TEMPLATE.'/module/gv_send.html');
$smarty->assign('main_content', $main_content);
$smarty->caching = 0;
if (!defined('RM'))
  $smarty->load_filter('output', 'note');
$smarty->display(CURRENT_TEMPLATE.'/index.html');
include ('includes/application_bottom.php');