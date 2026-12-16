<?php
/* -----------------------------------------------------------------------------------------
  $Id$

  modified eCommerce Shopsoftware
  http://www.modified-shop.org

  Copyright (c) 2009 - 2013 [www.modified-shop.org]
  -----------------------------------------------------------------------------------------
  based on:
  (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
  (c) 2002-2003 osCommerce www.oscommerce.com
  (c) 2003 nextcommerce www.nextcommerce.org
  (c) 2006 XT-Commerce (password_double_opt.php,v 1.0)

  Released under the GNU General Public License
  ---------------------------------------------------------------------------------------*/

define('VALID_REQUEST_TIME', 60*60);

// a reset link keeps only its action in $_GET before application_top.php: its redirect to cookie_usage.php passes
// the GET parameters on, and an extension may show its own page there (Semknox with q)
$password_reset_link = array();
foreach (array('customers_id', 'key') as $password_reset_field) {
  if (isset($_GET[$password_reset_field])) {
    $password_reset_link[$password_reset_field] = $_GET[$password_reset_field];
  }
}
if (count($password_reset_link) > 0) {
  $_GET = ((isset($_GET['action']) && is_string($_GET['action'])) ? array('action' => $_GET['action']) : array());
}

require ('includes/application_top.php');

if (isset ($_SESSION['customer_id'])) {
	xtc_redirect(xtc_href_link(FILENAME_ACCOUNT, '', 'SSL'));
}

// captcha
$use_captcha = array('password');
if (defined('MODULE_CAPTCHA_ACTIVE')) {
  $use_captcha = explode(',', MODULE_CAPTCHA_ACTIVE);
}
defined('MODULE_CAPTCHA_CODE_LENGTH') or define('MODULE_CAPTCHA_CODE_LENGTH', 6);

// include needed functions
require_once (DIR_FS_INC.'xtc_encrypt_password.inc.php');
require_once (DIR_FS_INC.'xtc_password_time_update.inc.php');
require_once (DIR_FS_INC.'xtc_random_charcode.inc.php');
require_once (DIR_FS_INC.'secure_form.inc.php');

// include needed classes
require_once (DIR_FS_EXTERNAL.'password_policy/password_policy.php');
require_once (DIR_WS_CLASSES.'modified_captcha.php');

// create smarty elements
$smarty = new Smarty();

$mod_captcha = $_mod_captcha_class::getInstance();

// default case
$case = 'double_opt';

// manipulated requests send the field as array
if (isset($_POST['email']) && !is_string($_POST['email'])) {
  $_POST['email'] = '';
}

if (isset($_GET['action']) 
    && $_GET['action'] == 'first_opt_in'
    && $_SERVER['REQUEST_METHOD'] == 'POST'
    )
{
  if (check_secure_form($_POST) === false) {
    if (in_array('password', $use_captcha)) {
      $messageStack->add('password_double_opt_in', TEXT_CODE_ERROR);
    } else {
      $messageStack->add('password_double_opt_in', TEXT_EMAIL_ERROR);
    }
  } elseif (xtc_not_null($_POST['email']) && (!in_array('password', $use_captcha) || $mod_captcha->validate((isset($_POST['vvcode'])) ? $_POST['vvcode'] : '') === true)) {
    $check_customer_query = xtc_db_query("SELECT customers_email_address, 
                                                 customers_id 
                                            FROM ".TABLE_CUSTOMERS." 
                                           WHERE customers_email_address = '".xtc_db_input($_POST['email'])."' 
                                             AND account_type != '1'");

    if (xtc_db_num_rows($check_customer_query) < 1) {
      $case = 'wrong_mail';
      $messageStack->add('password_double_opt_in', sprintf(TEXT_LINK_MAIL_SENDED, (VALID_REQUEST_TIME / 60)), 'success');
    } else {
      $case = 'first_opt_in';
      $messageStack->add('password_double_opt_in', sprintf(TEXT_LINK_MAIL_SENDED, (VALID_REQUEST_TIME / 60)), 'success');
      $check_customer = xtc_db_fetch_array($check_customer_query);

      $send_mail = true;
      foreach(auto_include(DIR_FS_CATALOG.'includes/extra/password_double_opt/password_double_opt_request/','php') as $file) require ($file);

      if ($send_mail === true) {
        $vlcode = xtc_random_charcode(32);

        // limits per account: 60 seconds between requests, 5 requests until 15 minutes pass without one
        $min_gap = date('Y-m-d H:i:s', time() - 60);
        $count_reset = date('Y-m-d H:i:s', time() - 15 * 60);
        $reset_expr = "(password_request_time IS NULL OR password_request_time <= '".$count_reset."')";

        // password_request_count comes first, MySQL evaluates the assignments left to right
        xtc_db_query("UPDATE ".TABLE_CUSTOMERS."
                         SET password_request_count = IF(".$reset_expr.", 1, password_request_count + 1),
                             password_request_key = '".xtc_db_input(hash('sha256', $vlcode))."',
                             password_request_time = '".date('Y-m-d H:i:s')."'
                       WHERE customers_id = '".(int)$check_customer['customers_id']."'
                         AND customers_email_address = '".xtc_db_input($check_customer['customers_email_address'])."'
                         AND (password_request_time IS NULL OR password_request_time <= '".$min_gap."')
                         AND (".$reset_expr." OR password_request_count < 5)");

        if (xtc_db_affected_rows() === 1) {
          $link = xtc_href_link(FILENAME_PASSWORD_DOUBLE_OPT, 'action=verified&customers_id='.$check_customer['customers_id'].'&key='.$vlcode, 'SSL', false);

          // assign language to template for caching
          $smarty->assign('language', $_SESSION['language']);
          $smarty->assign('tpl_path', HTTP_SERVER.DIR_WS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/');
          $smarty->assign('logo_path', HTTP_SERVER.DIR_WS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/img/');

          // assign vars
          $smarty->assign('EMAIL', $check_customer['customers_email_address']);
          $smarty->assign('LINK', $link);
          $smarty->assign('VALID_REQUEST_TIME', (VALID_REQUEST_TIME / 60));

          // dont allow cache
          $smarty->caching = 0;
          $smarty->assign('language', $_SESSION['language']);

          // create mails
          $html_mail = $smarty->fetch(CURRENT_TEMPLATE.'/mail/'.$_SESSION['language'].'/new_password_mail.html');
          $txt_mail = $smarty->fetch(CURRENT_TEMPLATE.'/mail/'.$_SESSION['language'].'/new_password_mail.txt');

          // send email
          xtc_php_mail(EMAIL_SUPPORT_ADDRESS,
                       EMAIL_SUPPORT_NAME,
                       $check_customer['customers_email_address'],
                       '',
                       '',
                       EMAIL_SUPPORT_REPLY_ADDRESS,
                       EMAIL_SUPPORT_REPLY_ADDRESS_NAME,
                       '',
                       '',
                       TEXT_EMAIL_PASSWORD_FORGOTTEN,
                       $html_mail,
                       $txt_mail,
                       1
                       );
        }
      }
    }
  } else {
    $case = 'code_error';
    if (in_array('password', $use_captcha)) {
      $messageStack->add('password_double_opt_in', TEXT_CODE_ERROR);
    } else {
      $messageStack->add('password_double_opt_in', TEXT_EMAIL_ERROR);
    }
  }
}

// Verification
if (isset ($_GET['action']) && $_GET['action'] == 'verified') {
  $case = 'second_opt_in';

  // each checked link has its own entry and the form names it, a form already shown stays valid when another link opens
  $password_reset_flows = array();
  if (isset($_SESSION['password_double_opt']['flows']) && is_array($_SESSION['password_double_opt']['flows'])) {
    $password_reset_flows = $_SESSION['password_double_opt']['flows'];
  }

  // the key leaves the address before a page shows, scripts of the page send it on (Google Analytics and others)
  if (isset($password_reset_link['key'])) {
    $password_reset_form = '';
    // a new round of links starts without the pages of the finished one
    $password_reset_seen = ((count($password_reset_flows) > 0 && isset($_SESSION['password_double_opt']['seen']) && is_array($_SESSION['password_double_opt']['seen'])) ? $_SESSION['password_double_opt']['seen'] : array());
    $password_reset_pending = ((isset($_SESSION['password_double_opt']['pending']) && is_array($_SESSION['password_double_opt']['pending'])) ? $_SESSION['password_double_opt']['pending'] : array());

    $customers_id = ((isset($password_reset_link['customers_id']) && is_string($password_reset_link['customers_id'])) ? (int)$password_reset_link['customers_id'] : 0);
    $key = (is_string($password_reset_link['key']) ? xtc_db_prepare_input($password_reset_link['key']) : '');

    $check_customer_query = xtc_db_query("SELECT customers_id,
                                                 password_request_key
                                            FROM ".TABLE_CUSTOMERS."
                                           WHERE customers_id = '".(int)$customers_id."'");
    $check_customer = xtc_db_fetch_array($check_customer_query);
    // a token stored before the update to hashed tokens is plain text until it expires
    if (xtc_db_num_rows($check_customer_query)
        && $key != ''
        && (string)$check_customer['password_request_key'] != ''
        && hash_equals((string)$check_customer['password_request_key'], ((strlen((string)$check_customer['password_request_key']) == 64) ? hash('sha256', $key) : $key))
        )
    {
      foreach ($password_reset_flows as $form_token => $flow) {
        if ((int)$flow['customers_id'] == (int)$check_customer['customers_id']) {
          // the same link opened again keeps the form already shown, an older link of the account counts no more
          if ((string)$flow['password_request_key'] === (string)$check_customer['password_request_key']) {
            $password_reset_form = (string)$form_token;
          }
          unset($password_reset_flows[$form_token]);
        }
      }
      if ($password_reset_form == '') {
        $password_reset_form = bin2hex(random_bytes(16));
      }
      // the session keeps the value of the account, it counts only while the account holds it
      $password_reset_flows[$password_reset_form] = array(
        'customers_id' => (int)$check_customer['customers_id'],
        'password_request_key' => (string)$check_customer['password_request_key'],
      );
    }
    // a failed link shows its notice, the forms of other links stay valid
    if (count($password_reset_flows) > 0) {
      // the handoff waits for the page right after the link, a failed link hands off no form
      $password_reset_pending[$password_reset_form] = time();
      $_SESSION['password_double_opt'] = array(
        'flows' => array_slice($password_reset_flows, -5, null, true),
        'pending' => $password_reset_pending,
        'seen' => $password_reset_seen,
      );
    } else {
      unset($_SESSION['password_double_opt']);
    }
    xtc_redirect(xtc_href_link(FILENAME_PASSWORD_DOUBLE_OPT, 'action=verified', 'SSL'));
  }

  // a sent form names its link, the page right after a link shows that link; the clean address cannot tell the tabs
  // apart, so a reload shows a form only while the session showed one link alone and never picks another account
  $password_reset_form = '';
  $password_reset_unclear = false;
  if (isset($_POST['action']) && $_POST['action'] == 'process') {
    $password_reset_form = ((isset($_POST['password_reset']) && is_string($_POST['password_reset'])) ? $_POST['password_reset'] : '');
  } elseif (isset($_SESSION['password_double_opt'])) {
    $password_reset_pending = ((isset($_SESSION['password_double_opt']['pending']) && is_array($_SESSION['password_double_opt']['pending'])) ? $_SESSION['password_double_opt']['pending'] : array());
    $password_reset_seen = ((isset($_SESSION['password_double_opt']['seen']) && is_array($_SESSION['password_double_opt']['seen'])) ? $_SESSION['password_double_opt']['seen'] : array());
    unset($_SESSION['password_double_opt']['pending']);
    // a handoff the redirect did not pick up at once belongs to no page
    foreach ($password_reset_pending as $pending_form => $pending_time) {
      if ((int)$pending_time < time() - 60) {
        unset($password_reset_pending[$pending_form]);
      }
    }
    if (count($password_reset_pending) == 1) {
      $password_reset_form = (string)key($password_reset_pending);
    } elseif (count($password_reset_pending) == 0
              && count($password_reset_seen) == 1
              && isset($password_reset_flows[(string)reset($password_reset_seen)])
              )
    {
      $password_reset_form = (string)reset($password_reset_seen);
    } elseif (count($password_reset_flows) > 0) {
      // overlapping links or another link shown before: the page picks no account
      $password_reset_unclear = true;
    }
    // every handed-off link counts as shown, also overlapping ones whose pages showed no form
    foreach (array_keys($password_reset_pending) as $pending_form) {
      if (!in_array((string)$pending_form, $password_reset_seen, true)) {
        $password_reset_seen[] = (string)$pending_form;
      }
    }
    $_SESSION['password_double_opt']['seen'] = array_slice($password_reset_seen, -5);
  }
  $password_reset_flow = ((($password_reset_form != '') && isset($password_reset_flows[$password_reset_form])) ? $password_reset_flows[$password_reset_form] : array());

  $customers_id = (isset($password_reset_flow['customers_id']) ? (int)$password_reset_flow['customers_id'] : 0);
  $check_customer_query = xtc_db_query("SELECT *
                                          FROM ".TABLE_CUSTOMERS." 
                                         WHERE customers_id = '".(int)$customers_id."'");
  $check_customer = xtc_db_fetch_array($check_customer_query);
  if (!xtc_db_num_rows($check_customer_query)
      || !isset($password_reset_flow['password_request_key'])
      || (string)$check_customer['password_request_key'] == ''
      || !hash_equals((string)$check_customer['password_request_key'], (string)$password_reset_flow['password_request_key'])
      )
  {
    unset($_SESSION['password_double_opt']['flows'][$password_reset_form]);
    $case = 'no_account';
    $messageStack->add('password_double_opt_in', (($password_reset_unclear === true) ? TEXT_PASSWORD_RESET_OPEN_LINK_AGAIN : TEXT_NO_ACCOUNT));
  } elseif (time() > (strtotime($check_customer['password_request_time']) + VALID_REQUEST_TIME)) {
    unset($_SESSION['password_double_opt']['flows'][$password_reset_form]);
    $case = 'double_opt';
    $messageStack->add('password_double_opt_in', TEXT_REQUEST_NOT_VALID);
  } else {
  
    if (isset ($_POST['action']) && ($_POST['action'] == 'process')) {

      $valid_params = array(
        'password_new',
        'password_confirmation',
      );

      // prepare variables
      foreach ($_POST as $key => $value) {
        if ((!isset(${$key}) || !is_object(${$key})) && in_array($key , $valid_params)) {
          ${$key} = (is_array($value) ? '' : xtc_db_prepare_input($value));
        }
      }

      $error = false;
      $policy = new password_policy();
      if (!$policy->validate($password_new)) {
        $error = true;
        foreach ($policy->get_errors() as $k => $error) {
          $messageStack->add('password_double_opt_in', $error);
        }
      }
      elseif ($password_new != $password_confirmation) {
        $error = true;
        $messageStack->add('password_double_opt_in', ENTRY_PASSWORD_ERROR_NOT_MATCHING);
      }

      foreach(auto_include(DIR_FS_CATALOG.'includes/extra/password_double_opt/password_double_opt_check_data/','php') as $file) require ($file);

      if ($error === false) {
        $sql_data_array = array(
          'customers_password' => xtc_encrypt_password($password_new),
          'password_request_key' => '',
          'password_request_time' => '',
          // a pending email change may come from someone who had the session
          'customers_email_address_new' => '',
          'customers_email_request_key' => '',
          'customers_email_request_time' => 'null',
          // the finished reset proves access to the mailbox
          'customers_email_verified' => 'now()',
          'customers_email_verify_key' => '',
          'customers_email_verify_time' => 'null',
          'customers_email_verify_count' => 0,
          'customers_last_modified' => 'now()',
        );
        // a parallel change of the token or the address makes this link invalid; the new password version ends all sessions
        if (xtc_password_time_update($check_customer['customers_id'], $sql_data_array, "password_request_key = '".xtc_db_input($check_customer['password_request_key'])."' AND customers_email_address = '".xtc_db_input($check_customer['customers_email_address'])."'") !== false) {
          unset($_SESSION['password_double_opt']['flows'][$password_reset_form]);

          foreach(auto_include(DIR_FS_CATALOG.'includes/extra/password_double_opt/password_double_opt_before_redirect/','php') as $file) require ($file);

          // redirect to login
          $messageStack->add_session('login', SUCCESS_PASSWORD_UPDATED, 'success');
          xtc_redirect(xtc_href_link(FILENAME_LOGIN, '', 'SSL'));
        }
        unset($_SESSION['password_double_opt']['flows'][$password_reset_form]);
        $case = 'no_account';
        $messageStack->add('password_double_opt_in', TEXT_NO_ACCOUNT);
      }
    }
  }
}

// build breadcrumb
$breadcrumb->add(NAVBAR_TITLE_PASSWORD_DOUBLE_OPT, xtc_href_link(FILENAME_PASSWORD_DOUBLE_OPT, '', 'SSL'));

// include header
require (DIR_WS_INCLUDES . 'header.php');

// include boxes
$display_mode = 'password';
require (DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/source/boxes.php');

switch ($case) {
  case 'second_opt_in':
    if ($messageStack->size('password_double_opt_in') > 0) {
      $smarty->assign('error_message', $messageStack->output('password_double_opt_in'));
    }
    $smarty->assign('FORM_ACTION', xtc_draw_form('password_double_opt_in', xtc_href_link(FILENAME_PASSWORD_DOUBLE_OPT, xtc_get_all_get_params(), 'SSL'), 'post').xtc_draw_hidden_field('action', 'process').xtc_draw_hidden_field('password_reset', $password_reset_form));
    $smarty->assign('INPUT_NEW', xtc_draw_password_fieldNote(array('name' => 'password_new', 'text' => (xtc_not_null(ENTRY_PASSWORD_NEW_TEXT) ? '<span class="inputRequirement">'.ENTRY_PASSWORD_NEW_TEXT.'</span>' : '')), '', 'autocomplete="new-password"'));
    $smarty->assign('INPUT_CONFIRM', xtc_draw_password_fieldNote(array('name' => 'password_confirmation', 'text' => (xtc_not_null(ENTRY_PASSWORD_CONFIRMATION_TEXT) ? '<span class="inputRequirement">'.ENTRY_PASSWORD_CONFIRMATION_TEXT.'</span>' : '')), '', 'autocomplete="new-password"'));
    $smarty->assign('BUTTON_BACK', '<a href="'.xtc_href_link(FILENAME_ACCOUNT, '', 'SSL').'">'.xtc_image_button('button_back.gif', IMAGE_BUTTON_BACK).'</a>');
    $smarty->assign('BUTTON_SUBMIT', xtc_image_submit('button_continue.gif', IMAGE_BUTTON_CONTINUE));
    $smarty->assign('BUTTON_SUBMIT_SAVE', xtc_image_submit('button_save.gif', IMAGE_BUTTON_SAVE));
    $smarty->assign('BUTTON_SUBMIT_UPDATE', xtc_image_submit('button_update.gif', IMAGE_BUTTON_UPDATE));
    $smarty->assign('FORM_END', '</form>');
    
    // dont allow cache
    $smarty->caching = 0;
    $smarty->assign('language', $_SESSION['language']);
    $main_content = $smarty->fetch(CURRENT_TEMPLATE.'/module/account_password.html');
    break;
    
  case 'code_error' :
  case 'wrong_mail' :
  case 'no_account' :
  case 'double_opt' :
  case 'first_opt_in' :
    if (in_array('password', $use_captcha)) {
      $smarty->assign('VVIMG', $mod_captcha->get_image_code());
      $smarty->assign('INPUT_CODE', $mod_captcha->get_input_code());
    }
    if ($messageStack->size('password_double_opt_in') > 0) {
      $smarty->assign('error_message', $messageStack->output('password_double_opt_in'));
    }
    if ($messageStack->size('password_double_opt_in', 'success') > 0) {
      $smarty->assign('success_message', $messageStack->output('password_double_opt_in', 'success'));
    }
    $smarty->assign('text_heading', HEADING_PASSWORD_FORGOTTEN);
    $smarty->assign('message', TEXT_PASSWORD_FORGOTTEN);
    $smarty->assign('SHOP_NAME', STORE_NAME);
    $smarty->assign('FORM_ACTION', xtc_draw_form('sign', xtc_href_link(FILENAME_PASSWORD_DOUBLE_OPT, 'action=first_opt_in', 'SSL')).secure_form('password_double_opt'));
    $smarty->assign('INPUT_EMAIL', xtc_draw_input_field('email', xtc_db_input(isset($_POST['email']) ? $_POST['email'] : ''), 'autocomplete="email"', 'text', false));
    $smarty->assign('BUTTON_SEND', xtc_image_submit('button_continue.gif', IMAGE_BUTTON_CONTINUE));
    $smarty->assign('FORM_END', '</form>');

    // dont allow cache
    $smarty->caching = 0;
    $smarty->assign('language', $_SESSION['language']);
    $main_content = $smarty->fetch(CURRENT_TEMPLATE.'/module/password_double_opt_in.html');
    break;
}

$smarty->assign('main_content', $main_content);

// dont allow cache
$smarty->caching = 0;
if (!defined('RM'))
  $smarty->load_filter('output', 'note');
$smarty->display(CURRENT_TEMPLATE.'/index.html');
include ('includes/application_bottom.php');