<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

// like login_admin.php: the pages work while the shop is offline
defined('_MODIFIED_SHOP_LOGIN') OR define('_MODIFIED_SHOP_LOGIN', 1);

// no page of the sign-in goes into the history
$forbidden_history_sites = array('login_auth.php');

// a sign-in link keeps only its action in $_GET before application_top.php: its redirect to cookie_usage.php passes
// the GET parameters on, and an extension may show its own page there (Semknox with q)
$customers_auth_link_request = array();
foreach (array('id', 'key') as $customers_auth_field) {
  if (isset($_GET[$customers_auth_field])) {
    $customers_auth_link_request[$customers_auth_field] = $_GET[$customers_auth_field];
  }
}
if (count($customers_auth_link_request) > 0) {
  $_GET = ((isset($_GET['action']) && is_string($_GET['action'])) ? array('action' => $_GET['action']) : array());
  // a session that ends in application_top.php opens the link again in a new one, not the login
  $relogin_same_page = true;
}

include ('includes/application_top.php');

// include needed functions
require_once (DIR_FS_INC.'secure_form.inc.php');

// the page of a link holds its key in the address, no referrer leaves it; headers.php keeps a policy that is set already.
// The other pages keep the policy of the shop, with no-referrer a browser sends their POST with the origin null
if (count($customers_auth_link_request) > 0) {
  header('Referrer-Policy: no-referrer');
}
// the pages hold codes and tokens, nothing of them stays in a cache
header('Cache-Control: no-store');

$customers_auth_action = '';
if (isset($_GET['action']) && is_string($_GET['action'])) {
  $customers_auth_action = $_GET['action'];
} elseif (isset($_POST['action']) && is_string($_POST['action'])) {
  $customers_auth_action = $_POST['action'];
}

// the repair access login_admin.php confirms its second factor with a passkey; nobody is signed in
if (isset($_POST['mode']) && $_POST['mode'] === 'repair' && in_array($customers_auth_action, array('passkey_token', 'passkey_options', 'passkey_verify'), true)) {
  CustomersAuthRepair::passkey($customers_auth_action, $session_started);
}

// passkey login, with or without the password before: the script asks for the options and the verification,
// then the browser posts once to passkey_complete
if (in_array($customers_auth_action, array('passkey_options', 'passkey_verify', 'passkey_complete'), true)) {
  $customers_auth_ready = (CustomersAuthSession::active()
                           && $session_started != false
                           && !isset($_SESSION['customer_id'])
                           && CustomersAuthPasskey::check_request('login')
                           );

  if (!$customers_auth_ready) {
    if ($customers_auth_action == 'passkey_complete') {
      xtc_redirect(CustomersAuthLogin::login_link());
    }
    CustomersAuthLogin::json(array('success' => false), 403);
  }

  $customers_auth_error = array('success' => false, 'message' => CustomersAuthLogin::plain_text(CUSTOMERS_AUTH_LOGIN_ERROR_PASSKEY));

  // the page of the second factor asks for a passkey of the pending account, every other page for a login of its own
  $customers_auth_pending = false;
  $customers_auth_pending_id = 0;
  if ($customers_auth_action != 'passkey_complete' && isset($_GET['factor']) && $_GET['factor'] === '1') {
    $customers_auth_pending = CustomersAuthSession::pending();
    $customers_auth_pending_id = (is_array($customers_auth_pending) ? (int)$customers_auth_pending['customers_id'] : 0);
    if ($customers_auth_pending_id < 1) {
      CustomersAuthLogin::json($customers_auth_error);
    }
  }

  if ($customers_auth_action == 'passkey_options') {
    $customers_auth_options = false;
    if ($customers_auth_pending_id > 0) {
      $customers_auth_customer = CustomersAuthLogin::customer($customers_auth_pending_id);
      if (is_array($customers_auth_customer) && CustomersAuthPasskey::show_ui(CustomersAuthPolicy::is_admin($customers_auth_customer))) {
        $customers_auth_options = CustomersAuthPasskey::options('login', $customers_auth_pending_id);
      }
    } elseif (CustomersAuthPasskey::show_ui(false) || CustomersAuthPasskey::show_ui(true)) {
      $customers_auth_options = CustomersAuthPasskey::options('login');
    }

    if (!is_array($customers_auth_options)) {
      CustomersAuthLogin::json($customers_auth_error);
    }
    CustomersAuthLogin::json(array('success' => true, 'options' => $customers_auth_options));
  }

  if ($customers_auth_action == 'passkey_verify') {
    $customers_auth_credential = (isset($_POST['credential']) && is_string($_POST['credential'])) ? json_decode($_POST['credential'], true) : null;

    // the challenge is used up on every call, a failure counts for the IP limit
    $customers_auth_id = CustomersAuthPasskey::authenticate('login', (is_array($customers_auth_credential) ? $customers_auth_credential : array()), $customers_auth_pending_id);
    $customers_auth_customer = (($customers_auth_id !== false && (int)$customers_auth_id > 0) ? CustomersAuthLogin::passkey_account((int)$customers_auth_id) : false);
    if (!CustomersAuthLogin::unchanged($customers_auth_customer, CustomersAuthPasskey::last_customer())) {
      $customers_auth_customer = false;
    }

    // a password changed after the first step voids the partial login
    if (is_array($customers_auth_customer)
        && is_array($customers_auth_pending)
        && ((int)$customers_auth_customer['customers_id'] !== $customers_auth_pending_id
            || (int)$customers_auth_customer['customers_password_time'] !== (int)$customers_auth_pending['password_time'])
        )
    {
      $customers_auth_customer = false;
    }

    if (!is_array($customers_auth_customer)) {
      unset($_SESSION['customers_auth_passkey_ok']);
      CustomersAuthLogin::json($customers_auth_error);
    }

    $_SESSION['customers_auth_passkey_ok'] = array(
      'customers_id' => (int)$customers_auth_customer['customers_id'],
      'password_time' => (int)$customers_auth_customer['customers_password_time'],
      'time' => time(),
    );
    CustomersAuthLogin::json(array(
      'success' => true,
      'next' => xtc_href_link(FILENAME_LOGIN_AUTH, 'action=passkey_complete', 'SSL', false),
      'post' => true,
      'token' => CustomersAuthPasskey::endpoint_token('login'),
    ));
  }

  // without the session lock the login cannot get a new session id, the mark stays for another try
  if (!CustomersAuthSession::renewable()) {
    $messageStack->add_session('login', xtc_session_renew_error());
    xtc_redirect(CustomersAuthLogin::login_link());
  }

  // passkey_complete: the mark of passkey_verify is valid for 60 seconds and only once
  $customers_auth_ok = (isset($_SESSION['customers_auth_passkey_ok']) && is_array($_SESSION['customers_auth_passkey_ok'])) ? $_SESSION['customers_auth_passkey_ok'] : false;
  unset($_SESSION['customers_auth_passkey_ok']);

  $check_customer = false;
  if (is_array($customers_auth_ok)
      && isset($customers_auth_ok['customers_id'], $customers_auth_ok['password_time'], $customers_auth_ok['time'])
      && time() - (int)$customers_auth_ok['time'] >= 0
      && time() - (int)$customers_auth_ok['time'] <= 60
      )
  {
    $check_customer = CustomersAuthLogin::passkey_account((int)$customers_auth_ok['customers_id']);
  }

  if (!is_array($check_customer) || (int)$check_customer['customers_password_time'] !== (int)$customers_auth_ok['password_time']) {
    CustomersAuthSession::clear_pending();
    $messageStack->add_session('login', CUSTOMERS_AUTH_LOGIN_ERROR_PASSKEY);
    xtc_redirect(CustomersAuthLogin::login_link());
  }

  CustomersAuthSession::clear_pending();
  CustomersAuthSession::mark_login((int)$check_customer['customers_id'], 'strong', 'passkey');
  CustomersAuthLogin::back_to_last_page();

  // sets the session of the customer under a new session id and redirects
  require (DIR_WS_INCLUDES.'login_customer.php');

  // back here only without a new session id: no login took place
  CustomersAuthSession::clear();
  $messageStack->add_session('login', xtc_session_renew_error());
  xtc_redirect(CustomersAuthLogin::login_link());
}

if (isset($_SESSION['customer_id'])) {
  xtc_redirect(xtc_href_link(FILENAME_ACCOUNT, '', 'SSL'));
}

if (!CustomersAuthSession::active() || $session_started == false) {
  xtc_redirect(CustomersAuthLogin::login_link());
}

// sign-in by email: the pages need no partial login
$customers_auth_email_action = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  if (isset($_POST['action']) && is_string($_POST['action'])) {
    $customers_auth_email_action = $_POST['action'];
  }
} elseif (isset($_GET['action']) && is_string($_GET['action'])) {
  $customers_auth_email_action = $_GET['action'];
}

if (in_array($customers_auth_email_action, array('email', 'email_code', 'email_link'), true)) {
  if (!CustomersAuthEmailLogin::available(false) && !CustomersAuthEmailLogin::available(true)) {
    xtc_redirect(CustomersAuthLogin::login_link());
  }

  defined('MODULE_CAPTCHA_LOGIN_NUM') OR define('MODULE_CAPTCHA_LOGIN_NUM', 2);
  defined('MODULE_CAPTCHA_CODE_LENGTH') OR define('MODULE_CAPTCHA_CODE_LENGTH', 6);

  require_once (DIR_FS_INC.'xtc_validate_email.inc.php');
  require_once (DIR_WS_CLASSES.'modified_captcha.php');
  $mod_captcha = $_mod_captcha_class::getInstance();

  if (!isset($_SESSION['customers_login_tries'])) {
    $_SESSION['customers_login_tries'] = 0;
  }

  $customers_auth_email_post = ($_SERVER['REQUEST_METHOD'] == 'POST');
  $customers_auth_email_customer_id = 0;
  $customers_auth_email_method = '';

  // id and key of the link: from the mail link, taken from $_GET above, or as fields of the confirmation
  $customers_auth_email_link_id = 0;
  $customers_auth_email_link_token = '';
  if ($customers_auth_email_action == 'email_link') {
    $customers_auth_link_source = ($customers_auth_email_post ? $_POST : $customers_auth_link_request);
    if (isset($customers_auth_link_source['id'], $customers_auth_link_source['key'])
        && is_string($customers_auth_link_source['id'])
        && is_string($customers_auth_link_source['key'])
        && preg_match('/^[0-9]{1,10}$/D', $customers_auth_link_source['id'])
        && (int)$customers_auth_link_source['id'] > 0
        && preg_match('/^[A-Za-z0-9_-]{1,128}$/D', $customers_auth_link_source['key'])
        )
    {
      $customers_auth_email_link_id = (int)$customers_auth_link_source['id'];
      $customers_auth_email_link_token = $customers_auth_link_source['key'];
    }

    // the confirmation takes this token instead of secure_form(), it is valid at once
    if (!isset($_SESSION['customers_auth_email_form']) || !is_string($_SESSION['customers_auth_email_form'])) {
      $_SESSION['customers_auth_email_form'] = bin2hex(random_bytes(16));
    }
  }

  if ($customers_auth_email_post) {
    if ($customers_auth_email_action == 'email_link') {
      $customers_auth_email_form = ($customers_auth_email_link_id < 1
                                    || (isset($_POST['ca_form'])
                                        && is_string($_POST['ca_form'])
                                        && hash_equals($_SESSION['customers_auth_email_form'], $_POST['ca_form'])
                                        )
                                    );
    } else {
      $customers_auth_email_form = (check_secure_form($_POST) !== false);
    }

    if (!$customers_auth_email_form) {
      $messageStack->add('login_auth', ENTRY_TOKEN_ERROR);
    } elseif ($customers_auth_email_action == 'email') {
      $customers_auth_captcha = $mod_captcha->validate((isset($_POST['vvcode']) && is_string($_POST['vvcode'])) ? $_POST['vvcode'] : '');
      $customers_auth_captcha_error = ($_SESSION['customers_login_tries'] >= MODULE_CAPTCHA_LOGIN_NUM && $customers_auth_captcha !== true);

      // every request counts for the captcha
      $_SESSION['customers_login_tries'] ++;

      $customers_auth_email_address = (isset($_POST['email_address']) && is_string($_POST['email_address'])) ? trim($_POST['email_address']) : '';
      if ($customers_auth_captcha_error) {
        $messageStack->add('login_auth', TEXT_WRONG_CODE);
      } elseif ($customers_auth_email_address === '' || strlen($customers_auth_email_address) > 255 || !xtc_validate_email($customers_auth_email_address)) {
        $messageStack->add('login_auth', CUSTOMERS_AUTH_LOGIN_EMAIL_ERROR_ADDRESS);
      } else {
        // the answer is the same for every address; without codes in either block only the link comes
        CustomersAuthEmailLogin::request($customers_auth_email_address);
        if (CustomersAuthEmailLogin::code_ready()
            && (CustomersAuthPolicy::method_enabled('email_code', false) || CustomersAuthPolicy::method_enabled('email_code', true))
            )
        {
          $messageStack->add_session('login_auth', CUSTOMERS_AUTH_LOGIN_EMAIL_SENT, 'success');
          xtc_redirect(xtc_href_link(FILENAME_LOGIN_AUTH, 'action=email_code', 'SSL'));
        }
        $messageStack->add_session('login_auth', CUSTOMERS_AUTH_LOGIN_EMAIL_SENT_LINK, 'success');
        xtc_redirect(xtc_href_link(FILENAME_LOGIN_AUTH, 'action=email', 'SSL'));
      }
    } elseif ($customers_auth_email_action == 'email_code') {
      $customers_auth_email_code = (isset($_POST['email_code']) && is_string($_POST['email_code'])) ? preg_replace('/[^0-9]/', '', $_POST['email_code']) : '';

      $customers_auth_email_result = false;
      if (!CustomersAuthSession::renewable()) {
        // the login could not get a new session id, the code stays
        $customers_auth_email_result = 'session';
      } elseif (strlen($customers_auth_email_code) == 8) {
        $customers_auth_email_result = CustomersAuthEmailLogin::consume_code($customers_auth_email_code);
      }
      if (is_array($customers_auth_email_result)
          && isset($customers_auth_email_result['result'], $customers_auth_email_result['customers_id'])
          && $customers_auth_email_result['result'] === 'ok'
          && (int)$customers_auth_email_result['customers_id'] > 0
          )
      {
        $customers_auth_email_customer_id = (int)$customers_auth_email_result['customers_id'];
        $customers_auth_email_method = 'email_code';
      } elseif ($customers_auth_email_result === 'session') {
        $messageStack->add('login_auth', xtc_session_renew_error());
      } else {
        $messageStack->add('login_auth', CUSTOMERS_AUTH_LOGIN_EMAIL_ERROR_CODE);
      }
    } elseif ($customers_auth_email_action == 'email_link' && $customers_auth_email_link_id > 0 && !CustomersAuthSession::renewable()) {
      // the login could not get a new session id, the link stays and the page offers it again
      $messageStack->add('login_auth', xtc_session_renew_error());
    } elseif ($customers_auth_email_action == 'email_link') {
      $customers_auth_email_result = false;
      if ($customers_auth_email_link_id > 0) {
        $customers_auth_email_result = CustomersAuthEmailLogin::consume_link($customers_auth_email_link_id, $customers_auth_email_link_token);
      }
      unset($_SESSION['customers_auth_email_form']);
      if ($customers_auth_email_result !== false && (int)$customers_auth_email_result > 0) {
        $customers_auth_email_customer_id = (int)$customers_auth_email_result;
        $customers_auth_email_method = 'email_link';
      } else {
        // used up, expired or wrong: the page offers a new email
        $customers_auth_email_link_id = 0;
        $customers_auth_email_link_token = '';
      }
    }
  }

  // proof by email given: the strong method follows or the login is complete
  if ($customers_auth_email_customer_id > 0) {
    $check_customer = CustomersAuthLogin::customer($customers_auth_email_customer_id);
    if (!CustomersAuthLogin::unchanged($check_customer, CustomersAuthEmailLogin::last_customer())) {
      $check_customer = false;
    }

    $customers_auth_second_factor = false;
    try {
      $customers_auth_email_account = (is_array($check_customer) ? CustomersAuthAccount::get((int)$check_customer['customers_id']) : false);

      // the method may have been switched off since the request
      if (!is_array($check_customer) || CustomersAuthEmailLogin::allowed($check_customer, $customers_auth_email_account, $customers_auth_email_method) !== true) {
        $check_customer = false;
      } else {
        // email never counts as strong, the second factor follows on the page of the partial login
        $customers_auth_second_factor = (CustomersAuthPolicy::required_level($check_customer, $customers_auth_email_account) == 'strong'
                                         && CustomersAuthPolicy::has_strong_method($customers_auth_email_account)
                                         );
      }
    } catch (RuntimeException $e) {
      $check_customer = false;
    }

    if (!is_array($check_customer)) {
      if ($customers_auth_email_method == 'email_code') {
        $messageStack->add('login_auth', CUSTOMERS_AUTH_LOGIN_EMAIL_ERROR_CODE);
      } else {
        $customers_auth_email_link_id = 0;
        $customers_auth_email_link_token = '';
      }
    } elseif ($customers_auth_second_factor) {
      if (xtc_session_renew() === true) {
        CustomersAuthSession::set_pending((int)$check_customer['customers_id'], $check_customer['customers_password_time'], 'email');
        xtc_redirect(xtc_href_link(FILENAME_LOGIN_AUTH, '', 'SSL'));
      }
      $messageStack->add('login_auth', xtc_session_renew_error());
    } else {
      CustomersAuthSession::clear_pending();
      CustomersAuthSession::mark_login((int)$check_customer['customers_id'], 'basic', $customers_auth_email_method);
      CustomersAuthLogin::back_to_last_page();

      // sets the session of the customer under a new session id and redirects
      require (DIR_WS_INCLUDES.'login_customer.php');

      // back here only without a new session id: no login took place
      CustomersAuthSession::clear();
      $messageStack->add('login_auth', xtc_session_renew_error());
    }
  }

  // create smarty elements
  $smarty = new Smarty();

  // build breadcrumb
  $breadcrumb->add(CUSTOMERS_AUTH_LOGIN_EMAIL_HEADING, xtc_href_link(FILENAME_LOGIN_AUTH, 'action=email', 'SSL'));

  // the offline shop shows the page alone, without header and boxes; so does the page of a link, whose address holds
  // its key: no script of the header or of an extension reads it there
  $customers_auth_email_alone = (CustomersAuthLogin::offline() || $customers_auth_email_action == 'email_link');
  if (!$customers_auth_email_alone) {
    require (DIR_WS_INCLUDES.'header.php');

    $display_mode = 'login';
    require (DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/source/boxes.php');
  }

  if ($messageStack->size('login_auth') > 0) {
    $smarty->assign('error_message', $messageStack->output('login_auth'));
  }
  if ($messageStack->size('login_auth', 'success') > 0) {
    $smarty->assign('success_message', $messageStack->output('login_auth', 'success'));
  }

  $smarty->assign('HEADING', CUSTOMERS_AUTH_LOGIN_EMAIL_HEADING);
  $smarty->assign('LINK_LOGIN', CustomersAuthLogin::login_link());
  $smarty->assign('TEXT_LOGIN', CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_LOGIN);
  $smarty->assign('LINK_NEW', xtc_href_link(FILENAME_LOGIN_AUTH, 'action=email', 'SSL'));
  $smarty->assign('TEXT_NEW', CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_NEW);
  $smarty->assign('FORM_END', '</form>');

  if ($customers_auth_email_action == 'email_code') {
    $smarty->assign('TITLE', CUSTOMERS_AUTH_LOGIN_EMAIL_CODE_TITLE);
    // an account may get the link alone, e.g. codes for admins only; the text fits both mails
    $smarty->assign('TEXT', ((CustomersAuthPolicy::method_enabled('email_link', false) || CustomersAuthPolicy::method_enabled('email_link', true)) ? CUSTOMERS_AUTH_LOGIN_EMAIL_CODE_TEXT_LINK : CUSTOMERS_AUTH_LOGIN_EMAIL_CODE_TEXT));
    $smarty->assign('LABEL_CODE', CUSTOMERS_AUTH_LOGIN_EMAIL_CODE_LABEL);
    $smarty->assign('FORM_ACTION', xtc_draw_form('login_auth_email_code', xtc_href_link(FILENAME_LOGIN_AUTH, '', 'SSL')).xtc_draw_hidden_field('action', 'email_code').secure_form('customers_auth_email'));
    $smarty->assign('INPUT_CODE', xtc_draw_input_field('email_code', '', 'id="customers_auth_email_code" inputmode="numeric" autocomplete="one-time-code" maxlength="8" autofocus', 'text', false));
    $smarty->assign('BUTTON_SUBMIT', CustomersAuthTemplate::button('button_continue.gif', '', IMAGE_BUTTON_CONTINUE));
    $customers_auth_email_template = 'login_auth_email_code';
  } elseif ($customers_auth_email_action == 'email_link') {
    // a call of the link only reads: the page asks for the click, the POST uses the link up
    $customers_auth_email_valid = ($customers_auth_email_link_id > 0
                                   && CustomersAuthEmailLogin::link_valid($customers_auth_email_link_id, $customers_auth_email_link_token) === true
                                   );
    $smarty->assign('LINK_VALID', $customers_auth_email_valid ? '1' : '');
    $smarty->assign('TITLE', CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_TITLE);
    $smarty->assign('TEXT', CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_TEXT);
    $smarty->assign('TEXT_INVALID', CUSTOMERS_AUTH_LOGIN_EMAIL_ERROR_LINK);
    if ($customers_auth_email_valid) {
      $smarty->assign('TEXT_ACCOUNT', CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_ACCOUNT);
      $smarty->assign('ACCOUNT_ADDRESS', CustomersAuthLogin::mask_address($customers_auth_email_link_id));
      $smarty->assign('FORM_ACTION', xtc_draw_form('login_auth_email_link', xtc_href_link(FILENAME_LOGIN_AUTH, '', 'SSL')).xtc_draw_hidden_field('action', 'email_link').xtc_draw_hidden_field('id', (string)$customers_auth_email_link_id).xtc_draw_hidden_field('key', $customers_auth_email_link_token).xtc_draw_hidden_field('ca_form', $_SESSION['customers_auth_email_form']));
      $smarty->assign('BUTTON_SUBMIT', CustomersAuthTemplate::button('button_login.gif', '', IMAGE_BUTTON_LOGIN));
    }
    $customers_auth_email_template = 'login_auth_email_link';
  } else {
    $smarty->assign('TEXT', CUSTOMERS_AUTH_LOGIN_EMAIL_TEXT);
    $smarty->assign('LABEL_EMAIL', CUSTOMERS_AUTH_LOGIN_EMAIL_LABEL_ADDRESS);
    $smarty->assign('FORM_ACTION', xtc_draw_form('login_auth_email', xtc_href_link(FILENAME_LOGIN_AUTH, '', 'SSL')).xtc_draw_hidden_field('action', 'email').secure_form('customers_auth_email'));
    $smarty->assign('INPUT_EMAIL', xtc_draw_input_field('email_address', '', 'id="customers_auth_email_address" autocomplete="email" autofocus', 'email', false));
    $smarty->assign('BUTTON_SUBMIT', CustomersAuthTemplate::button('button_send.gif', '', IMAGE_BUTTON_SEND));

    // captcha like the login
    if ($_SESSION['customers_login_tries'] >= MODULE_CAPTCHA_LOGIN_NUM) {
      $smarty->assign('LABEL_CAPTCHA', TEXT_IMG_VVCODE);
      $smarty->assign('VVIMG', $mod_captcha->get_image_code());
      $smarty->assign('INPUT_CODE', $mod_captcha->get_input_code());
    }
    $customers_auth_email_template = 'login_auth_email';
  }

  $smarty->assign('language', $_SESSION['language']);

  $smarty->caching = 0;
  $main_content = $smarty->fetch(CustomersAuthTemplate::page($customers_auth_email_template));

  // the page alone is complete, the footer of the shop has no place on it
  if ($customers_auth_email_alone) {
    CustomersAuthLogin::display_alone($smarty, $main_content);
    exit;
  }

  $smarty->assign('language', $_SESSION['language']);
  $smarty->assign('main_content', $main_content);
  $smarty->caching = 0;
  if (!defined('RM'))
    $smarty->load_filter('output', 'note');
  $smarty->display(CURRENT_TEMPLATE.'/index.html');
  include ('includes/application_bottom.php');
  exit;
}

// recovery by the support: the link asks for the click, the POST uses it up and opens the recovery session
if ($customers_auth_email_action == 'support') {
  $customers_auth_support_post = ($_SERVER['REQUEST_METHOD'] == 'POST');

  // id and key of the link: from the mail link, taken from $_GET above, or as fields of the confirmation
  $customers_auth_support_id = 0;
  $customers_auth_support_token = '';
  $customers_auth_support_read_error = false;
  $customers_auth_link_source = ($customers_auth_support_post ? $_POST : $customers_auth_link_request);
  if (isset($customers_auth_link_source['id'], $customers_auth_link_source['key'])
      && is_string($customers_auth_link_source['id'])
      && is_string($customers_auth_link_source['key'])
      && preg_match('/^[0-9]{1,10}$/D', $customers_auth_link_source['id'])
      && (int)$customers_auth_link_source['id'] > 0
      && preg_match('/^[A-Za-z0-9_-]{1,128}$/D', $customers_auth_link_source['key'])
      )
  {
    $customers_auth_support_id = (int)$customers_auth_link_source['id'];
    $customers_auth_support_token = $customers_auth_link_source['key'];
  }

  // the confirmation takes this token instead of secure_form(), it is valid at once
  if (!isset($_SESSION['customers_auth_support_form']) || !is_string($_SESSION['customers_auth_support_form'])) {
    $_SESSION['customers_auth_support_form'] = bin2hex(random_bytes(16));
  }

  if ($customers_auth_support_post && $customers_auth_support_id > 0) {
    if (!isset($_POST['ca_form'])
        || !is_string($_POST['ca_form'])
        || !hash_equals($_SESSION['customers_auth_support_form'], $_POST['ca_form'])
        )
    {
      $messageStack->add('login_auth', ENTRY_TOKEN_ERROR);
    } elseif (!CustomersAuthSession::renewable()) {
      // the login could not get a new session id, the link stays and the page offers it again
      $messageStack->add('login_auth', xtc_session_renew_error());
    } elseif (CustomersAuthLogin::offline_for($customers_auth_support_id)
              && CustomersAuthSupport::link_valid($customers_auth_support_id, $customers_auth_support_token) === true
              )
    {
      // the wizard cannot open while the shop is offline for the account, a valid link stays for later;
      // a wrong one goes on to consume_link() and counts there like any other
      $messageStack->add('login_auth', CUSTOMERS_AUTH_LOGIN_RECOVERY_OFFLINE);
    } else {
      // the click uses the link up, a second call or a forged one finds nothing
      $customers_auth_support_result = CustomersAuthSupport::consume_link($customers_auth_support_id, $customers_auth_support_token);
      $customers_auth_support_error = CustomersAuthSupport::last_error();
      $check_customer = (($customers_auth_support_result !== false && (int)$customers_auth_support_result > 0) ? CustomersAuthLogin::customer((int)$customers_auth_support_result) : false);

      // a new link of the support in the meantime has a new password version
      if (CustomersAuthLogin::unchanged($check_customer, CustomersAuthSupport::last_customer())) {
        // the recovery session only leads to the wizard on the account page
        unset($_SESSION['customers_auth_support_form']);
        CustomersAuthSession::clear_pending();
        unset($_SESSION['customers_auth_recovery_proof']);
        CustomersAuthRecovery::begin((int)$check_customer['customers_id'], 'support');
        CustomersAuthSession::mark_login((int)$check_customer['customers_id'], 'basic', 'recovery');
        CustomersAuthLogin::to_account_security();

        // sets the session of the customer under a new session id and redirects
        require (DIR_WS_INCLUDES.'login_customer.php');

        // back here only without a new session id: no login took place
        CustomersAuthSession::clear();
        $messageStack->add('login_auth', xtc_session_renew_error());
      }

      if ($customers_auth_support_error == 'blocked') {
        // the pause of the IP leaves the link unused, the page offers it again
        $messageStack->add('login_auth', CUSTOMERS_AUTH_LOGIN_ERROR_BLOCKED);
      } elseif (in_array($customers_auth_support_error, array('store', 'exception'), true)) {
        // a failed read or write is no wrong link
        $customers_auth_support_read_error = true;
      } else {
        // used up, expired or wrong: the page names the support
        $customers_auth_support_id = 0;
        $customers_auth_support_token = '';
      }
    }
  }

  // a call of the link only reads: the page asks for the click, the POST uses the link up
  $customers_auth_support_valid = ($customers_auth_support_id > 0
                                   && CustomersAuthSupport::link_valid($customers_auth_support_id, $customers_auth_support_token) === true
                                   );
  // a failed read is no wrong link: without the form the page names the read error once, in place of the link text
  $customers_auth_support_text_invalid = CUSTOMERS_AUTH_LOGIN_SUPPORT_ERROR_LINK;
  if ($customers_auth_support_id > 0 && !$customers_auth_support_valid && CustomersAuthSupport::last_error() == 'exception') {
    $customers_auth_support_text_invalid = CUSTOMERS_AUTH_ACCOUNT_ERROR_READ;
  } elseif ($customers_auth_support_read_error) {
    $messageStack->add('login_auth', CUSTOMERS_AUTH_ACCOUNT_ERROR_READ);
  }

  // create smarty elements
  $smarty = new Smarty();

  if ($messageStack->size('login_auth') > 0) {
    $smarty->assign('error_message', $messageStack->output('login_auth'));
  }

  $smarty->assign('HEADING', CUSTOMERS_AUTH_LOGIN_SUPPORT_HEADING);
  $smarty->assign('LINK_VALID', $customers_auth_support_valid ? '1' : '');
  $smarty->assign('TITLE', CUSTOMERS_AUTH_LOGIN_SUPPORT_TITLE);
  $smarty->assign('TEXT', CUSTOMERS_AUTH_LOGIN_SUPPORT_TEXT);
  $smarty->assign('TEXT_INVALID', $customers_auth_support_text_invalid);
  $smarty->assign('LINK_LOGIN', CustomersAuthLogin::login_link());
  $smarty->assign('TEXT_LOGIN', CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_LOGIN);
  $smarty->assign('FORM_END', '</form>');
  if ($customers_auth_support_valid) {
    $smarty->assign('TEXT_ACCOUNT', CUSTOMERS_AUTH_LOGIN_SUPPORT_ACCOUNT);
    $smarty->assign('ACCOUNT_ADDRESS', CustomersAuthLogin::mask_address($customers_auth_support_id));
    $smarty->assign('FORM_ACTION', xtc_draw_form('login_auth_support', xtc_href_link(FILENAME_LOGIN_AUTH, '', 'SSL')).xtc_draw_hidden_field('action', 'support').xtc_draw_hidden_field('id', (string)$customers_auth_support_id).xtc_draw_hidden_field('key', $customers_auth_support_token).xtc_draw_hidden_field('ca_form', $_SESSION['customers_auth_support_form']));
    $smarty->assign('BUTTON_SUBMIT', CustomersAuthTemplate::button('button_continue.gif', 'button_customers_auth_support_start.gif', IMAGE_BUTTON_CONTINUE));
  }

  $smarty->assign('language', $_SESSION['language']);

  $smarty->caching = 0;
  $main_content = $smarty->fetch(CustomersAuthTemplate::page('login_auth_support'));

  // like the page of the e-mail link: the address holds the key, no script of the header or of an extension reads it
  CustomersAuthLogin::display_alone($smarty, $main_content);
  exit;
}

// recovery without the second factor: after the password or the e-mail login a recovery code replaces it once,
// after the proof by e-mail the code opens the recovery session
if (in_array($customers_auth_email_action, array('recovery', 'recovery_mail_code', 'recovery_code'), true)) {
  // only the code after the password or the e-mail login works without the proof by e-mail
  if ($customers_auth_email_action != 'recovery_code' && !CustomersAuthLogin::recovery_by_mail()) {
    xtc_redirect(CustomersAuthLogin::login_link());
  }

  defined('MODULE_CAPTCHA_LOGIN_NUM') OR define('MODULE_CAPTCHA_LOGIN_NUM', 2);
  defined('MODULE_CAPTCHA_CODE_LENGTH') OR define('MODULE_CAPTCHA_CODE_LENGTH', 6);

  require_once (DIR_FS_INC.'xtc_validate_email.inc.php');
  require_once (DIR_WS_CLASSES.'modified_captcha.php');
  $mod_captcha = $_mod_captcha_class::getInstance();

  if (!isset($_SESSION['customers_login_tries'])) {
    $_SESSION['customers_login_tries'] = 0;
  }

  $customers_auth_recovery_post = ($_SERVER['REQUEST_METHOD'] == 'POST');
  $customers_auth_recovery_customer = false;
  $customers_auth_recovery_proof = '';
  $customers_auth_recovery_pending = false;

  if ($customers_auth_email_action == 'recovery_code') {
    try {
      $customers_auth_recovery_pending = CustomersAuthSession::pending();
      if (is_array($customers_auth_recovery_pending)) {
        $customers_auth_recovery_customer = CustomersAuthLogin::customer((int)$customers_auth_recovery_pending['customers_id']);

        // a changed password voids the partial login
        if (!is_array($customers_auth_recovery_customer)
            || (int)$customers_auth_recovery_customer['customers_password_time'] !== (int)$customers_auth_recovery_pending['password_time']
            )
        {
          CustomersAuthSession::clear_pending();
          xtc_redirect(CustomersAuthLogin::login_link('action=relogin'));
        }
        if (CustomersAuthRecovery::left((int)$customers_auth_recovery_customer['customers_id']) < 1) {
          $messageStack->add_session('login_auth', CUSTOMERS_AUTH_LOGIN_RECOVERY_ERROR_NO_CODES);
          xtc_redirect(xtc_href_link(FILENAME_LOGIN_AUTH, '', 'SSL'));
        }
        $customers_auth_recovery_proof = (($customers_auth_recovery_pending['proof'] == 'email') ? 'email' : 'password');
      } else {
        // the proof by e-mail is valid for 10 minutes; a changed address or password since then voids it
        $customers_auth_recovery_mark = ((isset($_SESSION['customers_auth_recovery_proof']) && is_array($_SESSION['customers_auth_recovery_proof'])) ? $_SESSION['customers_auth_recovery_proof'] : false);
        // neither a proof by e-mail nor a partial login: the partial login has expired, the sign-in starts again
        if ($customers_auth_recovery_mark === false) {
          xtc_redirect(CustomersAuthLogin::login_link('action=relogin'));
        }
        // the shop may have switched off the mails or lost the key since the proof
        if (!CustomersAuthLogin::recovery_by_mail()) {
          unset($_SESSION['customers_auth_recovery_proof']);
          xtc_redirect(CustomersAuthLogin::login_link());
        }
        if (is_array($customers_auth_recovery_mark)
            && isset($customers_auth_recovery_mark['customers_id'], $customers_auth_recovery_mark['time'])
            && time() - (int)$customers_auth_recovery_mark['time'] >= 0
            && time() - (int)$customers_auth_recovery_mark['time'] <= 600
            )
        {
          $customers_auth_recovery_customer = CustomersAuthLogin::customer((int)$customers_auth_recovery_mark['customers_id']);
        }
        if (!CustomersAuthLogin::unchanged($customers_auth_recovery_customer, $customers_auth_recovery_mark)) {
          unset($_SESSION['customers_auth_recovery_proof']);
          $messageStack->add_session('login_auth', CUSTOMERS_AUTH_LOGIN_RECOVERY_ERROR_EXPIRED);
          xtc_redirect(xtc_href_link(FILENAME_LOGIN_AUTH, 'action=recovery', 'SSL'));
        }
        $customers_auth_recovery_proof = 'email';
      }
    } catch (RuntimeException $e) {
      CustomersAuthSession::clear_pending();
      $messageStack->add_session('login', TEXT_LOGIN_ERROR);
      xtc_redirect(CustomersAuthLogin::login_link());
    }
  }

  if ($customers_auth_recovery_post) {
    if (check_secure_form($_POST) === false) {
      $messageStack->add('login_auth', ENTRY_TOKEN_ERROR);
    } elseif ($customers_auth_email_action == 'recovery') {
      $customers_auth_captcha = $mod_captcha->validate((isset($_POST['vvcode']) && is_string($_POST['vvcode'])) ? $_POST['vvcode'] : '');
      $customers_auth_captcha_error = ($_SESSION['customers_login_tries'] >= MODULE_CAPTCHA_LOGIN_NUM && $customers_auth_captcha !== true);

      // every request counts for the captcha
      $_SESSION['customers_login_tries'] ++;

      $customers_auth_email_address = (isset($_POST['email_address']) && is_string($_POST['email_address'])) ? trim($_POST['email_address']) : '';
      if ($customers_auth_captcha_error) {
        $messageStack->add('login_auth', TEXT_WRONG_CODE);
      } elseif ($customers_auth_email_address === '' || strlen($customers_auth_email_address) > 255 || !xtc_validate_email($customers_auth_email_address)) {
        $messageStack->add('login_auth', CUSTOMERS_AUTH_LOGIN_EMAIL_ERROR_ADDRESS);
      } else {
        // the answer is the same for every address
        unset($_SESSION['customers_auth_recovery_proof']);
        CustomersAuthEmailLogin::request_recovery($customers_auth_email_address);
        $messageStack->add_session('login_auth', CUSTOMERS_AUTH_LOGIN_EMAIL_SENT, 'success');
        xtc_redirect(xtc_href_link(FILENAME_LOGIN_AUTH, 'action=recovery_mail_code', 'SSL'));
      }
    } elseif ($customers_auth_email_action == 'recovery_mail_code') {
      $customers_auth_recovery_code = (isset($_POST['recovery_mail_code']) && is_string($_POST['recovery_mail_code'])) ? preg_replace('/[^0-9]/', '', $_POST['recovery_mail_code']) : '';

      $customers_auth_recovery_result = false;
      if (strlen($customers_auth_recovery_code) == 8) {
        $customers_auth_recovery_result = CustomersAuthEmailLogin::consume_recovery($customers_auth_recovery_code);
      }
      $customers_auth_recovery_customer = CustomersAuthEmailLogin::last_customer();
      if (is_array($customers_auth_recovery_result)
          && isset($customers_auth_recovery_result['result'], $customers_auth_recovery_result['customers_id'])
          && $customers_auth_recovery_result['result'] === 'ok'
          && (int)$customers_auth_recovery_result['customers_id'] > 0
          && is_array($customers_auth_recovery_customer)
          && (int)$customers_auth_recovery_customer['customers_id'] === (int)$customers_auth_recovery_result['customers_id']
          )
      {
        // the proof replaces an older partial login; it holds the row as read before the code was used up
        CustomersAuthSession::clear_pending();
        $_SESSION['customers_auth_recovery_proof'] = array(
          'customers_id' => (int)$customers_auth_recovery_customer['customers_id'],
          'customers_password_time' => (int)$customers_auth_recovery_customer['customers_password_time'],
          'customers_email_address' => (string)$customers_auth_recovery_customer['customers_email_address'],
          'time' => time(),
        );
        xtc_redirect(xtc_href_link(FILENAME_LOGIN_AUTH, 'action=recovery_code', 'SSL'));
      }
      $messageStack->add('login_auth', CUSTOMERS_AUTH_LOGIN_EMAIL_ERROR_CODE);
    } elseif ($customers_auth_email_action == 'recovery_code') {
      $customers_auth_recovery_input = (isset($_POST['recovery_code']) && is_string($_POST['recovery_code'])) ? substr(trim($_POST['recovery_code']), 0, 64) : '';

      // the login could not get a new session id, the code is neither used nor counted as a failure
      $customers_auth_recovery_result = 'session';
      if (!is_array($customers_auth_recovery_pending) && CustomersAuthLogin::offline_for((int)$customers_auth_recovery_customer['customers_id'])) {
        // the wizard cannot open while the shop is offline for the account, the code stays for later
        $customers_auth_recovery_result = 'offline';
      } elseif (CustomersAuthSession::renewable()) {
        $customers_auth_recovery_result = CustomersAuthRecovery::check((int)$customers_auth_recovery_customer['customers_id'], $customers_auth_recovery_input);
      }

      if ($customers_auth_recovery_result === 'ok') {
        $check_customer = $customers_auth_recovery_customer;
        CustomersAuthSession::clear_pending();
        unset($_SESSION['customers_auth_recovery_proof']);

        if (is_array($customers_auth_recovery_pending)) {
          // partial login: the code replaces the second factor once, no recovery session and no wizard
          CustomersAuthSession::mark_login((int)$check_customer['customers_id'], 'strong', (($customers_auth_recovery_proof == 'email') ? 'email_recovery' : 'password_recovery'));
          // the device with the passkey may be lost: the code confirms its removal on the account page right away
          CustomersAuthSession::set_fresh(true);
          $_SESSION[CustomersAuthSession::KEY]['recovery_notice'] = 1;
          CustomersAuthNotify::send((int)$check_customer['customers_id'], 'recovery_used');
        } else {
          // the recovery session only leads to the wizard on the account page
          CustomersAuthRecovery::begin((int)$check_customer['customers_id'], $customers_auth_recovery_proof);
          CustomersAuthSession::mark_login((int)$check_customer['customers_id'], 'basic', 'recovery');
        }
        CustomersAuthLogin::to_account_security();

        // sets the session of the customer under a new session id and redirects
        require (DIR_WS_INCLUDES.'login_customer.php');

        // back here only without a new session id: no login took place
        CustomersAuthSession::clear();
        $messageStack->add('login_auth', xtc_session_renew_error());
      } elseif ($customers_auth_recovery_result === 'session') {
        $messageStack->add('login_auth', xtc_session_renew_error());
      } elseif ($customers_auth_recovery_result === 'offline') {
        $messageStack->add('login_auth', CUSTOMERS_AUTH_LOGIN_RECOVERY_OFFLINE);
      } elseif ($customers_auth_recovery_result === 'blocked') {
        $messageStack->add('login_auth', CUSTOMERS_AUTH_LOGIN_ERROR_BLOCKED);
      } else {
        $messageStack->add('login_auth', CUSTOMERS_AUTH_LOGIN_RECOVERY_ERROR_CODE);
      }
    }
  }

  // create smarty elements
  $smarty = new Smarty();

  // build breadcrumb
  $breadcrumb->add(CUSTOMERS_AUTH_LOGIN_RECOVERY_HEADING, xtc_href_link(FILENAME_LOGIN_AUTH, 'action=recovery', 'SSL'));

  // the offline shop shows the page alone, without header and boxes
  if (!CustomersAuthLogin::offline()) {
    require (DIR_WS_INCLUDES.'header.php');

    $display_mode = 'login';
    require (DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/source/boxes.php');
  }

  if ($messageStack->size('login_auth') > 0) {
    $smarty->assign('error_message', $messageStack->output('login_auth'));
  }
  if ($messageStack->size('login_auth', 'success') > 0) {
    $smarty->assign('success_message', $messageStack->output('login_auth', 'success'));
  }

  $smarty->assign('HEADING', CUSTOMERS_AUTH_LOGIN_RECOVERY_HEADING);
  $smarty->assign('LINK_LOGIN', CustomersAuthLogin::login_link());
  $smarty->assign('TEXT_LOGIN', CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_LOGIN);
  $smarty->assign('LINK_NEW', xtc_href_link(FILENAME_LOGIN_AUTH, 'action=recovery', 'SSL'));
  $smarty->assign('TEXT_NEW', CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_NEW);
  $smarty->assign('FORM_END', '</form>');

  if ($customers_auth_email_action == 'recovery_mail_code') {
    $smarty->assign('TITLE', CUSTOMERS_AUTH_LOGIN_RECOVERY_MAIL_TITLE);
    $smarty->assign('TEXT', CUSTOMERS_AUTH_LOGIN_RECOVERY_MAIL_TEXT);
    $smarty->assign('LABEL_CODE', CUSTOMERS_AUTH_LOGIN_EMAIL_CODE_LABEL);
    $smarty->assign('FORM_ACTION', xtc_draw_form('login_auth_recovery_mail_code', xtc_href_link(FILENAME_LOGIN_AUTH, '', 'SSL')).xtc_draw_hidden_field('action', 'recovery_mail_code').secure_form('customers_auth_recovery'));
    $smarty->assign('INPUT_CODE', xtc_draw_input_field('recovery_mail_code', '', 'id="customers_auth_recovery_mail_code" inputmode="numeric" autocomplete="one-time-code" maxlength="8" autofocus', 'text', false));
    $smarty->assign('BUTTON_SUBMIT', CustomersAuthTemplate::button('button_continue.gif', '', IMAGE_BUTTON_CONTINUE));
    $customers_auth_recovery_template = 'login_auth_recovery_mail_code';
  } elseif ($customers_auth_email_action == 'recovery_code') {
    $smarty->assign('TITLE', CUSTOMERS_AUTH_LOGIN_RECOVERY_CODE_TITLE);
    $smarty->assign('TEXT', (is_array($customers_auth_recovery_pending) ? CUSTOMERS_AUTH_LOGIN_RECOVERY_CODE_TEXT_ONCE : CUSTOMERS_AUTH_LOGIN_RECOVERY_CODE_TEXT));
    $smarty->assign('LABEL_CODE', CUSTOMERS_AUTH_LOGIN_RECOVERY_CODE_LABEL);
    $smarty->assign('FORM_ACTION', xtc_draw_form('login_auth_recovery_code', xtc_href_link(FILENAME_LOGIN_AUTH, '', 'SSL')).xtc_draw_hidden_field('action', 'recovery_code').secure_form('customers_auth_recovery'));
    $smarty->assign('INPUT_CODE', xtc_draw_input_field('recovery_code', '', 'id="customers_auth_recovery_code" autocomplete="off" autocapitalize="characters" autocorrect="off" spellcheck="false" maxlength="32" placeholder="XXXXX-XXXXX" autofocus', 'text', false));
    $smarty->assign('BUTTON_SUBMIT', CustomersAuthTemplate::button('button_continue.gif', '', IMAGE_BUTTON_CONTINUE));
    if (is_array($customers_auth_recovery_pending)) {
      $smarty->assign('LINK_BACK', xtc_href_link(FILENAME_LOGIN_AUTH, '', 'SSL'));
      $smarty->assign('TEXT_BACK', CUSTOMERS_AUTH_LOGIN_LINK_BACK);
    }
    $customers_auth_recovery_template = 'login_auth_recovery_code';
  } else {
    $smarty->assign('TEXT', CUSTOMERS_AUTH_LOGIN_RECOVERY_TEXT);
    $smarty->assign('LABEL_EMAIL', CUSTOMERS_AUTH_LOGIN_EMAIL_LABEL_ADDRESS);
    $smarty->assign('FORM_ACTION', xtc_draw_form('login_auth_recovery', xtc_href_link(FILENAME_LOGIN_AUTH, '', 'SSL')).xtc_draw_hidden_field('action', 'recovery').secure_form('customers_auth_recovery'));
    $smarty->assign('INPUT_EMAIL', xtc_draw_input_field('email_address', '', 'id="customers_auth_email_address" autocomplete="email" autofocus', 'email', false));
    $smarty->assign('BUTTON_SUBMIT', CustomersAuthTemplate::button('button_send.gif', '', IMAGE_BUTTON_SEND));

    // captcha like the login
    if ($_SESSION['customers_login_tries'] >= MODULE_CAPTCHA_LOGIN_NUM) {
      $smarty->assign('LABEL_CAPTCHA', TEXT_IMG_VVCODE);
      $smarty->assign('VVIMG', $mod_captcha->get_image_code());
      $smarty->assign('INPUT_CODE', $mod_captcha->get_input_code());
    }
    $customers_auth_recovery_template = 'login_auth_recovery';
  }

  $smarty->assign('language', $_SESSION['language']);

  $smarty->caching = 0;
  $main_content = $smarty->fetch(CustomersAuthTemplate::page($customers_auth_recovery_template));

  // the offline page is complete, the footer of the shop has no place on it
  if (CustomersAuthLogin::offline()) {
    CustomersAuthLogin::display_alone($smarty, $main_content);
    exit;
  }

  $smarty->assign('language', $_SESSION['language']);
  $smarty->assign('main_content', $main_content);
  $smarty->caching = 0;
  if (!defined('RM'))
    $smarty->load_filter('output', 'note');
  $smarty->display(CURRENT_TEMPLATE.'/index.html');
  include ('includes/application_bottom.php');
  exit;
}

// the partial login comes from login.php after the right password or from the email login
$customers_auth_pending = CustomersAuthSession::pending();
if (!is_array($customers_auth_pending)) {
  xtc_redirect(CustomersAuthLogin::login_link());
}

$check_customer = CustomersAuthLogin::customer((int)$customers_auth_pending['customers_id']);

// a changed password voids the partial login
if (!is_array($check_customer)
    || (int)$check_customer['customers_password_time'] !== (int)$customers_auth_pending['password_time']
    )
{
  CustomersAuthSession::clear_pending();
  xtc_redirect(CustomersAuthLogin::login_link('action=relogin'));
}

// the app and the passkeys this address can check; a stored app counts also while the method is switched off
try {
  $customers_auth_account = CustomersAuthAccount::get((int)$check_customer['customers_id']);
  $customers_auth_has_totp = CustomersAuthTotp::readable((int)$check_customer['customers_id'], $customers_auth_account);
  $customers_auth_has_passkey = (CustomersAuthPasskey::show_ui(CustomersAuthPolicy::is_admin($check_customer))
                                 && CustomersAuthPasskey::count_usable((int)$check_customer['customers_id']) > 0
                                 );
  // a recovery code replaces the second factor once
  $customers_auth_has_recovery = (CustomersAuthRecovery::left((int)$check_customer['customers_id']) > 0);

  // passkeys of another domain of the shop make the level strong but do not work here: the page names the domains
  $customers_auth_passkey_hosts = array();
  if (!$customers_auth_has_totp
      && !$customers_auth_has_passkey
      && CustomersAuthPolicy::method_enabled('passkey', CustomersAuthPolicy::is_admin($check_customer))
      )
  {
    $customers_auth_passkey_hosts = array_values(array_diff(CustomersAuthPasskey::hosts((int)$check_customer['customers_id']), array(CustomersAuthPasskey::rp_id())));
  }
} catch (RuntimeException $e) {
  CustomersAuthSession::clear_pending();
  $messageStack->add_session('login', TEXT_LOGIN_ERROR);
  xtc_redirect(CustomersAuthLogin::login_link());
}

// nothing left to confirm with at this address, e.g. only passkeys of another domain of the shop, and no code
// to replace it
if (!$customers_auth_has_totp && !$customers_auth_has_passkey && !$customers_auth_has_recovery) {
  CustomersAuthSession::clear_pending();
  $messageStack->add_session('login', ((count($customers_auth_passkey_hosts) > 0) ? sprintf(CUSTOMERS_AUTH_LOGIN_PASSKEY_OTHER_HOST, htmlspecialchars(implode(', ', $customers_auth_passkey_hosts), ENT_QUOTES, 'UTF-8')) : CUSTOMERS_AUTH_LOGIN_ERROR_NO_FACTOR));
  xtc_redirect(CustomersAuthLogin::login_link());
}

// the forms take this token instead of secure_form(), it is valid at once: a password manager may fill in
// and send the code within the wait of secure_form()
if (!isset($_SESSION['customers_auth_factor_form']) || !is_string($_SESSION['customers_auth_factor_form'])) {
  $_SESSION['customers_auth_factor_form'] = bin2hex(random_bytes(16));
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
  if (!isset($_POST['ca_form'])
      || !is_string($_POST['ca_form'])
      || !hash_equals($_SESSION['customers_auth_factor_form'], $_POST['ca_form'])
      )
  {
    $messageStack->add('login_auth', ENTRY_TOKEN_ERROR);
  } elseif ($_POST['action'] == 'cancel') {
    CustomersAuthSession::clear_pending();
    xtc_redirect(CustomersAuthLogin::login_link());
  } elseif ($_POST['action'] == 'totp') {
    $customers_auth_code = (isset($_POST['totp_code']) && is_string($_POST['totp_code'])) ? trim($_POST['totp_code']) : '';

    $customers_auth_result = 'invalid';
    if (!CustomersAuthSession::renewable()) {
      // the login could not get a new session id, the code is neither used nor counted as a failure
      $customers_auth_result = 'session';
    } elseif ($customers_auth_has_totp && $customers_auth_code !== '') {
      $customers_auth_result = CustomersAuthTotp::check_account((int)$check_customer['customers_id'], $customers_auth_code);
    }

    if ($customers_auth_result === 'ok') {
      CustomersAuthSession::clear_pending();
      CustomersAuthSession::mark_login((int)$check_customer['customers_id'], 'strong', (($customers_auth_pending['proof'] == 'email') ? 'email_totp' : 'password_totp'));
      CustomersAuthLogin::back_to_last_page();

      // sets the session of the customer under a new session id and redirects
      require (DIR_WS_INCLUDES.'login_customer.php');

      // back here only without a new session id: no login took place
      CustomersAuthSession::clear();
      $messageStack->add('login_auth', xtc_session_renew_error());
    } elseif ($customers_auth_result === 'session') {
      $messageStack->add('login_auth', xtc_session_renew_error());
    } elseif ($customers_auth_result === 'blocked') {
      $messageStack->add('login_auth', CUSTOMERS_AUTH_LOGIN_ERROR_BLOCKED);
    } else {
      $messageStack->add('login_auth', CUSTOMERS_AUTH_LOGIN_ERROR_CODE);
    }
  }
}

// create smarty elements
$smarty = new Smarty();

// build breadcrumb
$breadcrumb->add(NAVBAR_TITLE_LOGIN_AUTH, xtc_href_link(FILENAME_LOGIN_AUTH, '', 'SSL'));

// the offline shop shows the page alone, without header and boxes
if (!CustomersAuthLogin::offline()) {
  require (DIR_WS_INCLUDES.'header.php');

  $display_mode = 'login';
  require (DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/source/boxes.php');
}

// without a factor at this address only the recovery code is left, the page says why
if (!$customers_auth_has_totp && !$customers_auth_has_passkey) {
  $messageStack->add('login_auth', ((count($customers_auth_passkey_hosts) > 0) ? sprintf(CUSTOMERS_AUTH_LOGIN_PASSKEY_OTHER_HOST, htmlspecialchars(implode(', ', $customers_auth_passkey_hosts), ENT_QUOTES, 'UTF-8')) : CUSTOMERS_AUTH_LOGIN_ERROR_NO_FACTOR));
}
if ($messageStack->size('login_auth') > 0) {
  $smarty->assign('error_message', $messageStack->output('login_auth'));
}

$smarty->assign('HEADING', CUSTOMERS_AUTH_LOGIN_HEADING);
$smarty->assign('TITLE', CUSTOMERS_AUTH_LOGIN_TITLE);
$smarty->assign('TEXT', CUSTOMERS_AUTH_LOGIN_TEXT);
$smarty->assign('LABEL_CODE', CUSTOMERS_AUTH_LOGIN_LABEL_CODE);
$smarty->assign('HAS_TOTP', $customers_auth_has_totp ? '1' : '');
$smarty->assign('HAS_PASSKEY', $customers_auth_has_passkey ? '1' : '');

// lost the app or the passkey: the recovery code once, or the recovery of the account with the code and the e-mail
$smarty->assign('TEXT_LINK_LOST', CUSTOMERS_AUTH_LOGIN_LINK_LOST);
$smarty->assign('LINK_LOST', xtc_href_link(FILENAME_LOGIN_AUTH, 'action=lost', 'SSL'));
$smarty->assign('SHOW_LOST', (isset($_GET['action']) && $_GET['action'] == 'lost') ? '1' : '');
$smarty->assign('TEXT_LOST', ($customers_auth_has_recovery ? CUSTOMERS_AUTH_LOGIN_TEXT_LOST_CODES : CUSTOMERS_AUTH_LOGIN_TEXT_LOST));
$smarty->assign('LINK_BACK', xtc_href_link(FILENAME_LOGIN_AUTH, '', 'SSL'));
$smarty->assign('TEXT_BACK', CUSTOMERS_AUTH_LOGIN_LINK_BACK);
if ($customers_auth_has_recovery) {
  $smarty->assign('LINK_RECOVERY_CODE', xtc_href_link(FILENAME_LOGIN_AUTH, 'action=recovery_code', 'SSL'));
  $smarty->assign('TEXT_RECOVERY_CODE', CUSTOMERS_AUTH_LOGIN_RECOVERY_LINK_CODE);
  if (CustomersAuthLogin::recovery_by_mail()) {
    $smarty->assign('LINK_RECOVERY', xtc_href_link(FILENAME_LOGIN_AUTH, 'action=recovery', 'SSL'));
    $smarty->assign('TEXT_RECOVERY', CUSTOMERS_AUTH_LOGIN_RECOVERY_OPTION);
  }
}

$smarty->assign('FORM_ACTION', xtc_draw_form('login_auth', xtc_href_link(FILENAME_LOGIN_AUTH, '', 'SSL')).xtc_draw_hidden_field('action', 'totp').xtc_draw_hidden_field('ca_form', $_SESSION['customers_auth_factor_form']));
$smarty->assign('INPUT_CODE', xtc_draw_input_field('totp_code', '', 'id="customers_auth_totp_code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" autofocus', 'text', false));
$smarty->assign('BUTTON_SUBMIT', CustomersAuthTemplate::button('button_continue.gif', '', IMAGE_BUTTON_CONTINUE));
$smarty->assign('FORM_CANCEL', xtc_draw_form('login_auth_cancel', xtc_href_link(FILENAME_LOGIN_AUTH, '', 'SSL')).xtc_draw_hidden_field('action', 'cancel').xtc_draw_hidden_field('ca_form', $_SESSION['customers_auth_factor_form']));
$smarty->assign('BUTTON_CANCEL', CustomersAuthTemplate::button('button_back.gif', 'button_customers_auth_cancel.gif', IMAGE_BUTTON_BACK));
$smarty->assign('FORM_END', '</form>');

if ($customers_auth_has_passkey) {
  $smarty->assign('PASSKEY_TITLE', CUSTOMERS_AUTH_LOGIN_PASSKEY_TITLE);
  // only a passkey: the page names the ways without it
  $smarty->assign('PASSKEY_TEXT', ((!$customers_auth_has_totp && $customers_auth_has_recovery) ? CUSTOMERS_AUTH_LOGIN_PASSKEY_TEXT_ONLY : CUSTOMERS_AUTH_LOGIN_PASSKEY_TEXT));
  $smarty->assign('PASSKEY_UNSUPPORTED', CUSTOMERS_AUTH_LOGIN_PASSKEY_UNSUPPORTED);
  $smarty->assign('PASSKEY_BUTTON', CustomersAuthTemplate::link_button('#', 'button_login.gif', 'button_customers_auth_passkey_confirm.gif', CUSTOMERS_AUTH_BUTTON_PASSKEY, CustomersAuthLogin::passkey_attributes(CustomersAuthPasskey::endpoint_token('login'), true)));
  $smarty->assign('SCRIPT_PASSKEY', DIR_WS_BASE.DIR_WS_EXTERNAL.'customers_auth/javascript/customers_auth_passkey.js');
}

$smarty->assign('language', $_SESSION['language']);

$smarty->caching = 0;
$main_content = $smarty->fetch(CustomersAuthTemplate::page('login_auth'));

// the offline page is complete, the footer of the shop has no place on it
if (CustomersAuthLogin::offline()) {
  CustomersAuthLogin::display_alone($smarty, $main_content);
  exit;
}

$smarty->assign('language', $_SESSION['language']);
$smarty->assign('main_content', $main_content);
$smarty->caching = 0;
if (!defined('RM'))
  $smarty->load_filter('output', 'note');
$smarty->display(CURRENT_TEMPLATE.'/index.html');
include ('includes/application_bottom.php');
?>
