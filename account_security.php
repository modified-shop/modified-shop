<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

include ('includes/application_top.php');

// include needed functions
require_once (DIR_FS_INC.'xtc_encrypt_password.inc.php');
require_once (DIR_FS_INC.'xtc_password_time_update.inc.php');
require_once (DIR_FS_INC.'secure_form.inc.php');
require_once (DIR_FS_INC.'clear_checkout_session.inc.php');
require_once (DIR_FS_INC.'xtc_date_short.inc.php');

// same lifetime of the confirmation link as in create_account.php
define('EMAIL_VERIFY_VALID_TIME', 24*60*60);

$json_action = CustomersAuthAccountPage::input((isset($_GET['action']) ? $_GET : $_POST), 'action');
$json_request = in_array($json_action, array('passkey_options', 'passkey_verify'), true);

if (!isset($_SESSION['customer_id'])) {
  // the passkey script cannot follow the redirect, it shows the message
  if ($json_request) {
    CustomersAuthAccountPage::json_error(CUSTOMERS_AUTH_ACCOUNT_ERROR_SIGNED_OUT);
  }
  xtc_redirect(xtc_href_link(FILENAME_LOGIN, '', 'SSL'));
}

// regular accounts only, and only with the customer sign-in switched on
if (!CustomersAuthSession::active()
    || !isset($_SESSION['account_type'])
    || $_SESSION['account_type'] != '0'
    )
{
  xtc_redirect(xtc_href_link(FILENAME_ACCOUNT, '', 'SSL'));
}

// secrets and codes must not be cached
header('Cache-Control: no-store');

$customers_id = (int)$_SESSION['customer_id'];
$is_post = ($_SERVER['REQUEST_METHOD'] == 'POST');

try {
  // every change runs under the lock of the account and reads the state there; a change by another
  // session in the meantime (recovery, support, removal) has ended this one
  if ($is_post && !CustomersAuthLock::account($customers_id)) {
    if ($json_request) {
      CustomersAuthAccountPage::json_error(CUSTOMERS_AUTH_ACCOUNT_ERROR_BUSY);
    }
    $messageStack->add_session('account_security', CUSTOMERS_AUTH_ACCOUNT_ERROR_BUSY);
    xtc_redirect(CustomersAuthAccountPage::url());
  }

  $customer = CustomersAuthPolicy::customer($customers_id);
  if ($customer === false) {
    CustomersAuthLock::release();
    xtc_redirect(xtc_href_link(FILENAME_ACCOUNT, '', 'SSL'));
  }
  if ($is_post && (!isset($_SESSION['customer_time']) || (int)$_SESSION['customer_time'] !== (int)$customer['customers_password_time'])) {
    CustomersAuthLock::release();
    if ($json_request) {
      CustomersAuthLogin::json(array('success' => false), 403);
    }
    CustomersAuthSession::end(false);
  }

  $customers_admin = CustomersAuthPolicy::is_admin($customer);
  $totp_enabled = (CustomersAuthPolicy::method_enabled('totp', $customers_admin) && CustomersAuthCrypto::available());
  $account = CustomersAuthAccount::get($customers_id);
  $has_totp = CustomersAuthAccount::has_totp($account);
  // a passkey of another domain of the shop counts for the protection, only the passkeys of this domain confirm here
  $passkey_count = CustomersAuthPasskey::count($customers_id);
  $passkey_count_all = CustomersAuthPasskey::count_all($customers_id);
  $has_strong = CustomersAuthPolicy::has_strong_method($account);
  // without a usable password and a strong method the e-mail login may set up the first one; the app only where the
  // account keeps a way to confirm with it, otherwise a passkey comes first
  $first_method = CustomersAuthPolicy::first_method_by_email($customer, $account);
  $first_totp = ($first_method && CustomersAuthPolicy::keeps_ways($customer, $account, array('totp' => true)));

  // recovery session: an expired or foreign state ends the session, the old accesses stay valid
  $recovery_mode = CustomersAuthAccountPage::recovery_mode();
  $recovery_state = ($recovery_mode ? CustomersAuthAccountPage::recovery_state($customers_id) : false);
  $totp_after_passkey = ($first_method && !$first_totp && !$recovery_mode);

  if ($recovery_mode && $recovery_state === false) {
    CustomersAuthLock::release();
    CustomersAuthAccountPage::recovery_end(CUSTOMERS_AUTH_ACCOUNT_WIZARD_EXPIRED, 'error', !$json_request);
    CustomersAuthAccountPage::json_error(CUSTOMERS_AUTH_ACCOUNT_WIZARD_EXPIRED);
  }

  // JSON endpoints of the passkey script, they answer before any page output
  if ($json_request) {
    $json_mode = CustomersAuthAccountPage::input($_POST, 'mode');
    // the recovery session only registers, it confirms nothing
    if ($recovery_mode && $json_mode != 'register') {
      CustomersAuthLogin::json(array('success' => false), 403);
    }
    if (!$is_post
        || !in_array($json_mode, array('register', 'confirm'), true)
        || !CustomersAuthPasskey::available($customers_admin)
        || !CustomersAuthPasskey::check_request($json_mode)
        )
    {
      CustomersAuthLogin::json(array('success' => false), 403);
    }

    if ($json_mode == 'register' && !$recovery_mode && !$first_method && !CustomersAuthSession::fresh()) {
      CustomersAuthAccountPage::json_error(CUSTOMERS_AUTH_ACCOUNT_ERROR_FRESH);
    }
    if ($json_mode == 'register' && $recovery_mode && CustomersAuthRecovery::passkey_full()) {
      CustomersAuthAccountPage::json_error(CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_PASSKEY_MAX);
    }
    if ($json_mode == 'confirm') {
      $json_ways = CustomersAuthPolicy::confirm_ways($customer, $account);
      if (!$json_ways['passkey']) {
        CustomersAuthAccountPage::json_error(CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_UNAVAILABLE);
      }
    }

    if ($json_action == 'passkey_options') {
      $json_options = CustomersAuthPasskey::options($json_mode, $customers_id);
      if (!is_array($json_options)) {
        CustomersAuthAccountPage::json_error(CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_UNAVAILABLE);
      }
      CustomersAuthLogin::json(array('success' => true, 'options' => $json_options));
    }

    $json_error = (($json_mode == 'register') ? CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_ADD : CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_CONFIRM);
    $json_credential = json_decode(CustomersAuthAccountPage::input($_POST, 'credential'), true);
    if (!is_array($json_credential)) {
      CustomersAuthAccountPage::json_error($json_error);
    }

    if ($json_mode == 'confirm') {
      // a wrong passkey counts for the IP limit inside the class, a blocked IP is not tried again
      if (CustomersAuthLimit::ip_blocked()) {
        CustomersAuthAccountPage::json_error(CUSTOMERS_AUTH_ACCOUNT_ERROR_BLOCKED);
      }
      if ((int)CustomersAuthPasskey::authenticate('confirm', $json_credential, $customers_id) !== $customers_id) {
        CustomersAuthAccountPage::json_error($json_error);
      }
      // a passkey is a strong proof
      CustomersAuthSession::set_fresh(true);
      $json_return = CustomersAuthAccountPage::return_key(CustomersAuthAccountPage::input($_POST, 'return'));
      // the script opens the address itself, so it needs the plain & of a link without HTML escaping
      CustomersAuthLogin::json(array('success' => true, 'next' => str_replace('&amp;', '&', CustomersAuthAccountPage::return_url($json_return, $customers_id, ($totp_enabled && !$has_totp)))));
    }

    // the script sends the name as UTF-8
    $json_name = trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', CustomersAuthAccountPage::input($_POST, 'name')));
    if ($json_name == '') {
      $json_name = CustomersAuthLogin::plain_text(CUSTOMERS_AUTH_ACCOUNT_PASSKEY_DEFAULT_NAME).' '.xtc_date_short(date('Y-m-d H:i:s'));
    }

    // the recovery session keeps the verified passkey for finish(), writes nothing and sends no notice
    if ($recovery_mode) {
      if (CustomersAuthRecovery::add_passkey($customers_id, $json_credential, $json_name) !== true) {
        CustomersAuthAccountPage::json_error($json_error);
      }
      $messageStack->add_session('account_security', CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSKEY_DONE, 'success');
      CustomersAuthLogin::json(array('success' => true, 'next' => str_replace('&amp;', '&', CustomersAuthAccountPage::url())));
    }

    if (CustomersAuthPasskey::register($customers_id, $json_credential, $json_name) === false) {
      CustomersAuthAccountPage::json_error($json_error);
    }

    CustomersAuthAccountPage::end_other_sessions($customers_id, true, 'passkey_added');
    // the passkey makes the level strong: this session goes on as a strong one; the first method came without a
    // proof, so it makes the session no fresher than it was
    CustomersAuthSession::set_level('strong');
    CustomersAuthSession::keep_fresh_strong();
    $messageStack->add_session('account_security', CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADD_DONE, 'success');

    // the first strong method comes with new codes for the case that it is lost; older codes count for nothing
    $json_next = CustomersAuthAccountPage::url();
    try {
      if (!$has_strong || CustomersAuthRecovery::left($customers_id) == 0) {
        $json_codes = CustomersAuthRecovery::generate($customers_id);
        if (is_array($json_codes) && CustomersAuthAccountPage::codes_store($customers_id, $json_codes)) {
          $json_next = CustomersAuthAccountPage::url('action=recovery_show');
        } else {
          $messageStack->add_session('account_security', CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_CODES);
        }
      }
    } finally {
      // the passkey is stored even when the codes fail; the mail goes out after the lock
      CustomersAuthLock::release();
      CustomersAuthNotify::send($customers_id, 'passkey_added');
    }
    CustomersAuthLogin::json(array('success' => true, 'next' => str_replace('&amp;', '&', $json_next)));
  }

  // create smarty elements
  $smarty = new Smarty();

  // setup and recovery allow only this page, so a template leaves its account navigation out
  $smarty->assign('ACCOUNT_RESTRICTED', (isset($_SESSION[CustomersAuthSession::KEY]['mode']) && in_array($_SESSION[CustomersAuthSession::KEY]['mode'], array('setup', 'recovery'), true)));

  // clear session
  clear_checkout_session();

  $action = CustomersAuthAccountPage::input(($is_post ? $_POST : $_GET), 'action');

  $post_actions = array(
    'confirm' => 'confirm',
    'totp_setup' => 'overview',
    'totp_setup_confirm' => 'totp_setup',
    'totp_remove' => 'totp_remove',
    'recovery_new' => 'recovery_new',
    'recovery_confirm' => 'recovery_show',
    'passkey_rename' => 'overview',
    'passkey_remove' => 'passkey_remove',
    'email_toggle' => 'email_toggle',
    'verify_resend' => 'overview',
    'password_set' => 'password',
    'recovery_generate' => 'overview',
    'recovery_finish' => 'overview',
    'recovery_password' => 'recovery_password',
  );
  $get_views = array('confirm', 'totp_setup', 'totp_remove', 'recovery_new', 'recovery_show', 'recovery_download', 'recovery_print', 'passkey_add', 'passkey_remove', 'email_toggle', 'password', 'recovery_password');

  $view = 'overview';

  // recovery session: only the steps of the wizard, everything else goes back to it
  $recovery_views = array('totp_setup', 'passkey_add', 'recovery_show', 'recovery_download', 'recovery_print', 'recovery_password');
  if ($recovery_mode) {
    $recovery_allowed = ($is_post
                         ? array('totp_setup', 'totp_setup_confirm', 'recovery_generate', 'recovery_confirm', 'recovery_finish', 'recovery_password')
                         : $recovery_views
                         );
    if ($action != '' && !in_array($action, $recovery_allowed, true)) {
      CustomersAuthLock::release();
      $messageStack->add_session('account_security', CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_BLOCKED);
      xtc_redirect(CustomersAuthAccountPage::url());
    }
  }

  if ($is_post) {
    if (!isset($post_actions[$action])) {
      $action = '';
    } elseif (check_secure_form($_POST) === false) {
      // newer codes from another tab took the token: the page shows them with the reason
      $token_codes = (($action == 'recovery_confirm') ? CustomersAuthAccountPage::codes($customers_id) : false);
      $messageStack->add('account_security', (($token_codes !== false && !hash_equals(CustomersAuthAccountPage::codes_hash($token_codes), CustomersAuthAccountPage::input($_POST, 'codes')))
                                              ? CUSTOMERS_AUTH_ACCOUNT_RECOVERY_CODES_CHANGED
                                              : ENTRY_TOKEN_ERROR));
      $view = $post_actions[$action];
      $action = '';
    }
  } elseif (in_array($action, $get_views, true)) {
    $view = $action;
    $action = '';
  } else {
    $action = '';
  }

  // every change comes in through POST, a GET only shows
  switch ($action) {
    case 'confirm':
      $view = 'confirm';
      $confirm_return = CustomersAuthAccountPage::return_key(CustomersAuthAccountPage::input($_POST, 'return'));
      $confirm_password = xtc_db_prepare_input(CustomersAuthAccountPage::input($_POST, 'password'));
      $confirm_code = xtc_db_prepare_input(CustomersAuthAccountPage::input($_POST, 'totp_code'));

      // only the ways of the policy are accepted, the password alone never meets the strong level
      $confirm_ways = CustomersAuthPolicy::confirm_ways($customer, $account);
      if (!$confirm_ways['password'] && !$confirm_ways['password_totp']) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_ERROR_CONFIRM_WAY);
        break;
      }

      // the attempt is taken before the check, so parallel requests cannot exceed the limit
      $result = CustomersAuthSession::check_password($customers_id, $confirm_password, $customer['customers_password']);
      if ($result != 'ok') {
        $messageStack->add('account_security', (($result == 'blocked') ? CUSTOMERS_AUTH_ACCOUNT_ERROR_BLOCKED : CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSWORD));
        break;
      }

      // the code is checked after the password, so a wrong password does not use up a code
      if (!$confirm_ways['password']) {
        $result = CustomersAuthTotp::check_account($customers_id, $confirm_code);
        if ($result != 'ok') {
          $messageStack->add('account_security', (($result == 'blocked') ? CUSTOMERS_AUTH_ACCOUNT_ERROR_BLOCKED : CUSTOMERS_AUTH_ACCOUNT_ERROR_CODE));
          break;
        }
      }

      // the password with the code is a strong proof, the password alone is not
      CustomersAuthLock::release();
      CustomersAuthSession::set_fresh(!$confirm_ways['password']);
      xtc_redirect(CustomersAuthAccountPage::return_url($confirm_return, $customers_id, ($totp_enabled && !$has_totp)));
      break;

    case 'totp_setup':
      if (!$totp_enabled) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_ERROR_METHOD_OFF);
        break;
      }
      // in the recovery the old app counts as lost and the new one replaces it
      if ($has_totp && !$recovery_mode) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_ERROR_HAS_TOTP);
        break;
      }
      if ($totp_after_passkey) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_TOTP_PASSKEY_FIRST);
        break;
      }
      CustomersAuthLock::release();
      if (!$recovery_mode && !$first_totp) {
        CustomersAuthAccountPage::need_fresh(false, 'totp_setup');
      }
      CustomersAuthTotp::start_setup($customers_id);
      xtc_redirect(CustomersAuthAccountPage::url('action=totp_setup'));
      break;

    case 'totp_setup_confirm':
      $view = 'totp_setup';
      if (!$totp_enabled || ($has_totp && !$recovery_mode)) {
        $view = 'overview';
        $messageStack->add('account_security', (($has_totp && !$recovery_mode) ? CUSTOMERS_AUTH_ACCOUNT_ERROR_HAS_TOTP : CUSTOMERS_AUTH_ACCOUNT_ERROR_METHOD_OFF));
        break;
      }
      if ($totp_after_passkey) {
        $view = 'overview';
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_TOTP_PASSKEY_FIRST);
        break;
      }
      if (!$recovery_mode && !$first_totp && !CustomersAuthSession::fresh()) {
        CustomersAuthLock::release();
        CustomersAuthAccountPage::need_fresh(false, 'totp_setup');
      }

      $setup_code = xtc_db_prepare_input(CustomersAuthAccountPage::input($_POST, 'totp_code'));
      if (CustomersAuthTotp::setup_secret($customers_id) === false) {
        $view = 'overview';
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_SETUP_EXPIRED);
        break;
      }
      // the recovery session keeps the new app for finish(): nothing is written, no notice, no session ends
      $setup_ok = ($recovery_mode
                   ? CustomersAuthRecovery::add_totp($customers_id, $setup_code)
                   : CustomersAuthTotp::confirm_setup($customers_id, $setup_code));
      if ($setup_ok !== true) {
        $messageStack->add('account_security', CustomersAuthAccountPage::totp_setup_error());
        break;
      }

      if ($recovery_mode) {
        CustomersAuthLock::release();
        $messageStack->add_session('account_security', CUSTOMERS_AUTH_ACCOUNT_WIZARD_TOTP_DONE, 'success');
        xtc_redirect(CustomersAuthAccountPage::url());
      }

      CustomersAuthAccountPage::end_other_sessions($customers_id, false, 'totp_added');
      // the app makes the level strong: this session goes on as a strong one; the first method came without a
      // proof, so it makes the session no fresher than it was
      CustomersAuthSession::set_level('strong');
      CustomersAuthSession::keep_fresh_strong();

      // the first strong method comes with new codes for the case that the app is lost, written under the lock;
      // older codes count for nothing
      $setup_next = CustomersAuthAccountPage::url();
      try {
        if (!$has_strong || CustomersAuthRecovery::left($customers_id) == 0) {
          $setup_codes = CustomersAuthRecovery::generate($customers_id);
          if (is_array($setup_codes) && CustomersAuthAccountPage::codes_store($customers_id, $setup_codes)) {
            $setup_next = CustomersAuthAccountPage::url('action=recovery_show');
          } else {
            $messageStack->add_session('account_security', CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_CODES);
          }
        }
      } finally {
        // the app is set up even when the codes fail; the mail goes out after the lock
        CustomersAuthLock::release();
        CustomersAuthNotify::send($customers_id, 'totp_added');
      }
      $messageStack->add_session('account_security', CUSTOMERS_AUTH_ACCOUNT_SETUP_DONE, 'success');
      xtc_redirect($setup_next);
      break;

    case 'totp_remove':
      $view = 'overview';
      if (!$has_totp) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_ERROR_NO_TOTP);
        break;
      }
      if (!CustomersAuthSession::confirmed()) {
        CustomersAuthLock::release();
        CustomersAuthAccountPage::need_confirmed('totp_remove');
      }
      if (!CustomersAuthPolicy::can_remove_totp($customer, $account)) {
        $messageStack->add('account_security', CustomersAuthAccountPage::totp_blocked_text($customer, $passkey_count, $passkey_count_all));
        break;
      }
      if (CustomersAuthTotp::remove($customers_id) !== true) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_SAVE);
        break;
      }
      // the removal holds: a failed read below must not keep the other sessions, the proof or the notice
      CustomersAuthAccountPage::end_other_sessions($customers_id, false, 'totp_removed');
      CustomersAuthSession::use_confirmation();

      // without a strong method the codes count for nothing; a code still waiting in the session goes as well
      try {
        if (!CustomersAuthPolicy::has_strong_method(CustomersAuthAccount::get($customers_id))) {
          CustomersAuthRecovery::clear($customers_id);
          unset($_SESSION[CustomersAuthAccountPage::CODES_KEY]);
        }
      } finally {
        // the mail goes out after the lock
        CustomersAuthLock::release();
        CustomersAuthNotify::send($customers_id, 'totp_removed');
      }
      $messageStack->add_session('account_security', CUSTOMERS_AUTH_ACCOUNT_REMOVE_DONE, 'success');
      xtc_redirect(CustomersAuthAccountPage::url());
      break;

    case 'recovery_new':
      $view = 'overview';
      if (!$has_strong) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_ERROR_NO_STRONG);
        break;
      }
      if (!CustomersAuthSession::fresh_strong()) {
        CustomersAuthLock::release();
        CustomersAuthAccountPage::need_fresh(true, 'recovery_new');
      }

      $new_codes = CustomersAuthRecovery::generate($customers_id);
      if (!is_array($new_codes)) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_CODES);
        break;
      }
      // the codes are written: the other sessions end under the lock, the mail goes out after it
      CustomersAuthAccountPage::end_other_sessions($customers_id, false, 'recovery_new');
      CustomersAuthLock::release();
      if (!CustomersAuthAccountPage::codes_store($customers_id, $new_codes)) {
        $messageStack->add_session('account_security', CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_CODES);
      }
      CustomersAuthNotify::send($customers_id, 'recovery_new');
      xtc_redirect(CustomersAuthAccountPage::url('action=recovery_show'));
      break;

    case 'recovery_confirm':
      $view = 'recovery_show';
      $confirm_codes = CustomersAuthAccountPage::codes($customers_id);
      if ($confirm_codes === false) {
        $view = 'overview';
        break;
      }
      // the confirmation holds for the codes the page showed; newer codes from another tab are shown first
      if (!hash_equals(CustomersAuthAccountPage::codes_hash($confirm_codes), CustomersAuthAccountPage::input($_POST, 'codes'))) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_RECOVERY_CODES_CHANGED);
        break;
      }
      if (!isset($_POST['codes_saved']) || $_POST['codes_saved'] != '1') {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_RECOVERY_SAVED_ERROR);
        break;
      }

      // in the recovery the codes are not in the database yet, finish() writes them
      if ($recovery_mode) {
        if (!CustomersAuthRecovery::confirm_codes($customers_id)) {
          $view = 'overview';
          break;
        }
      } elseif (CustomersAuthRecovery::confirm($customers_id) !== true) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_SAVE);
        break;
      }
      unset($_SESSION[CustomersAuthAccountPage::CODES_KEY]);
      CustomersAuthLock::release();
      $messageStack->add_session('account_security', CUSTOMERS_AUTH_ACCOUNT_RECOVERY_SAVED_DONE, 'success');
      xtc_redirect(CustomersAuthAccountPage::url());
      break;

    case 'recovery_generate':
      $view = 'overview';
      if (!$recovery_mode) {
        break;
      }
      if (!CustomersAuthAccountPage::recovery_step1($recovery_state)) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_STEP1);
        break;
      }
      // the codes of this session are confirmed, a second set is no step
      if (!empty($recovery_state['codes_confirmed'])) {
        break;
      }

      $recovery_codes = CustomersAuthRecovery::new_codes($customers_id);
      if (!is_array($recovery_codes) || count($recovery_codes) < 1 || !CustomersAuthAccountPage::codes_store($customers_id, $recovery_codes)) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_CODES);
        break;
      }
      CustomersAuthLock::release();
      xtc_redirect(CustomersAuthAccountPage::url('action=recovery_show'));
      break;

    case 'recovery_password':
      $view = 'recovery_password';
      // only the recovery session sets a password this way, and only where the password was not its proof
      if (!$recovery_mode || !CustomersAuthRecovery::password_allowed($customers_id)) {
        $view = 'overview';
        break;
      }

      require_once (DIR_FS_EXTERNAL.'password_policy/password_policy.php');
      $password_new = xtc_db_prepare_input(CustomersAuthAccountPage::input($_POST, 'password_new'));
      $password_confirmation = xtc_db_prepare_input(CustomersAuthAccountPage::input($_POST, 'password_confirmation'));

      // same check and same messages as account_password.php
      $policy = new password_policy();
      if (!$policy->validate($password_new)) {
        foreach ($policy->get_errors() as $policy_error) {
          $messageStack->add('account_security', $policy_error);
        }
        break;
      }
      if ($password_new !== $password_confirmation) {
        $messageStack->add('account_security', ENTRY_PASSWORD_ERROR_NOT_MATCHING);
        break;
      }

      // the password waits in the session, finish() writes it with everything else
      if (CustomersAuthRecovery::set_password($customers_id, $password_new) !== true) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_FINISH);
        break;
      }
      CustomersAuthLock::release();
      $messageStack->add_session('account_security', CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSWORD_NEW_DONE, 'success');
      xtc_redirect(CustomersAuthAccountPage::url());
      break;

    case 'recovery_finish':
      $view = 'overview';
      if (!$recovery_mode) {
        break;
      }
      if (!CustomersAuthAccountPage::recovery_step1($recovery_state)) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_STEP1);
        break;
      }
      if (empty($recovery_state['codes_confirmed'])) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_STEP2);
        break;
      }
      // finish() takes the lock itself and checks the session again
      CustomersAuthLock::release();
      if (CustomersAuthRecovery::finish($customers_id) !== true) {
        $messageStack->add('account_security', CustomersAuthAccountPage::finish_error($customers_id));
        break;
      }

      // the session ends and the login page shows the message
      CustomersAuthAccountPage::recovery_end(CUSTOMERS_AUTH_ACCOUNT_WIZARD_DONE, 'success');
      break;

    case 'passkey_rename':
      $view = 'overview';
      $passkey_id = CustomersAuthAccountPage::id_input($_POST, 'passkey_id');
      $passkey_name = CustomersAuthAccountPage::passkey_name(CustomersAuthAccountPage::input($_POST, 'passkey_name'));
      $passkey_length = CustomersAuthAccountPage::passkey_name_length($passkey_name);
      if ($passkey_length < 1 || $passkey_length > 64) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_NAME);
        break;
      }
      $passkey_row = CustomersAuthAccountPage::passkey_find($customers_id, $passkey_id);
      if ($passkey_row === false) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_NOT_FOUND);
        break;
      }
      // the same name is no change and needs no write
      if ($passkey_row['name'] !== $passkey_name && CustomersAuthPasskey::rename($customers_id, $passkey_id, $passkey_name) !== true) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_SAVE);
        break;
      }
      CustomersAuthLock::release();
      $messageStack->add_session('account_security', CUSTOMERS_AUTH_ACCOUNT_PASSKEY_RENAME_DONE, 'success');
      xtc_redirect(CustomersAuthAccountPage::url());
      break;

    case 'passkey_remove':
      $view = 'overview';
      $passkey_id = CustomersAuthAccountPage::id_input($_POST, 'passkey_id');
      if (CustomersAuthAccountPage::passkey_find($customers_id, $passkey_id) === false) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_NOT_FOUND);
        break;
      }
      if (!CustomersAuthSession::confirmed()) {
        CustomersAuthLock::release();
        CustomersAuthAccountPage::need_confirmed('passkey_remove_'.$passkey_id);
      }
      if (!CustomersAuthPolicy::can_remove_passkey($customer, $account, $passkey_id)) {
        $messageStack->add('account_security', CustomersAuthAccountPage::passkey_blocked_text($customer, $account, $passkey_count, $passkey_count_all));
        break;
      }
      if (CustomersAuthPasskey::remove($customers_id, $passkey_id) !== true) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_SAVE);
        break;
      }
      // the removal holds: a failed read below must not keep the other sessions, the proof or the notice
      CustomersAuthAccountPage::end_other_sessions($customers_id, false, 'passkey_removed');
      CustomersAuthSession::use_confirmation();

      // without a strong method the codes count for nothing; a code still waiting in the session goes as well
      try {
        if (!CustomersAuthPolicy::has_strong_method(CustomersAuthAccount::get($customers_id))) {
          CustomersAuthRecovery::clear($customers_id);
          unset($_SESSION[CustomersAuthAccountPage::CODES_KEY]);
        }
      } finally {
        // the mail goes out after the lock
        CustomersAuthLock::release();
        CustomersAuthNotify::send($customers_id, 'passkey_removed');
      }
      $messageStack->add_session('account_security', CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_DONE, 'success');
      xtc_redirect(CustomersAuthAccountPage::url());
      break;

    case 'email_toggle':
      $view = 'overview';
      $toggle_method = CustomersAuthAccountPage::input($_POST, 'method');
      $toggle_state = CustomersAuthAccountPage::input($_POST, 'state');
      if (!in_array($toggle_method, array('email_link', 'email_code'), true) || !in_array($toggle_state, array('on', 'off'), true)) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_ERROR_EMAIL_ACTION);
        break;
      }
      if (!CustomersAuthPolicy::method_enabled($toggle_method, $customers_admin)) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_ERROR_METHOD_OFF);
        break;
      }
      // switching off takes a way like a removal and needs a proof of its own
      $toggle_off = ($toggle_state == 'off');
      if (!($toggle_off ? CustomersAuthSession::confirmed() : CustomersAuthSession::fresh())) {
        CustomersAuthLock::release();
        CustomersAuthAccountPage::need_toggle_proof($toggle_method, $toggle_state);
      }

      // the state is already as asked, nothing to write
      if ((!empty($account[$toggle_method.'_off'])) === $toggle_off) {
        CustomersAuthLock::release();
        xtc_redirect(CustomersAuthAccountPage::url());
      }
      if ($toggle_off && !CustomersAuthAccountPage::email_off_allowed($customer, $account, $toggle_method)) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_EMAIL_OFF_BLOCKED);
        break;
      }
      if (CustomersAuthAccount::update($customers_id, array($toggle_method.'_off' => ($toggle_off ? 1 : 0))) !== true) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_ERROR_EMAIL_ACTION);
        break;
      }

      CustomersAuthAccountPage::end_other_sessions($customers_id);
      CustomersAuthLock::release();
      if ($toggle_off) {
        CustomersAuthSession::use_confirmation();
      }
      $messageStack->add_session('account_security', ($toggle_off ? CUSTOMERS_AUTH_ACCOUNT_EMAIL_OFF_DONE : CUSTOMERS_AUTH_ACCOUNT_EMAIL_ON_DONE), 'success');
      xtc_redirect(CustomersAuthAccountPage::url());
      break;

    case 'verify_resend':
      $view = 'overview';
      CustomersAuthLock::release();
      // the answer is the same whether a mail went out or not, so it tells nothing about the limits
      CustomersAuthVerify::resend($customers_id, (isset($_SESSION['customer_time']) ? (int)$_SESSION['customer_time'] : -1));
      $messageStack->add_session('account_security', sprintf(SUCCESS_EMAIL_VERIFY_RESENT, (EMAIL_VERIFY_VALID_TIME / 3600)), 'success');
      xtc_redirect(CustomersAuthAccountPage::url());
      break;

    case 'password_set':
      $view = 'password';
      if (empty($account['password_removed'])) {
        $view = 'overview';
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_PASSWORD_NOT_REMOVED);
        break;
      }
      $password_strong = (CustomersAuthPolicy::required_level($customer, $account) == 'strong');
      if (!$first_method && !(($password_strong === true) ? CustomersAuthSession::fresh_strong() : CustomersAuthSession::fresh())) {
        CustomersAuthLock::release();
        CustomersAuthAccountPage::need_fresh($password_strong, 'password_set');
      }

      require_once (DIR_FS_EXTERNAL.'password_policy/password_policy.php');
      $password_new = xtc_db_prepare_input(CustomersAuthAccountPage::input($_POST, 'password_new'));
      $password_confirmation = xtc_db_prepare_input(CustomersAuthAccountPage::input($_POST, 'password_confirmation'));

      // same check and same messages as account_password.php
      $policy = new password_policy();
      if (!$policy->validate($password_new)) {
        foreach ($policy->get_errors() as $policy_error) {
          $messageStack->add('account_security', $policy_error);
        }
        break;
      }
      if ($password_new !== $password_confirmation) {
        $messageStack->add('account_security', ENTRY_PASSWORD_ERROR_NOT_MATCHING);
        break;
      }

      // like account_password.php: a new password version ends the other sessions, a pending address change and a
      // reset link end with it
      $customer_time = xtc_password_time_update($customers_id, array(
        'customers_password' => xtc_encrypt_password($password_new),
        'customers_email_address_new' => '',
        'customers_email_request_key' => '',
        'customers_email_request_time' => 'null',
        'password_request_key' => '',
        'password_request_time' => 'null',
        'customers_last_modified' => 'now()',
      ), "customers_password_time = '".(int)$_SESSION['customer_time']."'");
      if ($customer_time === false) {
        CustomersAuthLock::release();
        CustomersAuthSession::end(false);
      }
      $_SESSION['customer_time'] = $customer_time;
      xtc_db_query("UPDATE ".TABLE_CUSTOMERS_INFO."
                       SET customers_info_date_account_last_modified = now()
                     WHERE customers_info_id = '".$customers_id."'");
      $password_mark = CustomersAuthAccount::update($customers_id, array('password_removed' => 0));
      // the password is set, the owner learns of it even when the mark stays; the mail goes out after the lock
      CustomersAuthLock::release();
      CustomersAuthNotify::send($customers_id, 'password_changed');
      // the mark stays on a failed write, so the page offers to set the password again
      if ($password_mark !== true) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_SAVE);
        break;
      }

      $messageStack->add_session('account_security', CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_DONE, 'success');
      xtc_redirect(CustomersAuthAccountPage::url());
      break;
  }
  CustomersAuthLock::release();

  // the recovery session shows the wizard or one of its steps
  if ($recovery_mode && !in_array($view, $recovery_views, true)) {
    $view = 'overview';
  }

  // checks of the views, a GET only shows what is already there
  switch ($view) {
    case 'totp_setup':
      if (!$totp_enabled || ($has_totp && !$recovery_mode)) {
        $messageStack->add('account_security', (($has_totp && !$recovery_mode) ? CUSTOMERS_AUTH_ACCOUNT_ERROR_HAS_TOTP : CUSTOMERS_AUTH_ACCOUNT_ERROR_METHOD_OFF));
        $view = 'overview';
        break;
      }
      if ($totp_after_passkey) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_TOTP_PASSKEY_FIRST);
        $view = 'overview';
        break;
      }
      if (!$recovery_mode && !$first_totp) {
        CustomersAuthAccountPage::need_fresh(false, 'totp_setup');
      }
      if (CustomersAuthTotp::setup_secret($customers_id) === false) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_SETUP_EXPIRED);
        $view = 'overview';
      }
      break;

    case 'totp_remove':
    case 'recovery_new':
      if (($view == 'totp_remove' && !$has_totp) || ($view == 'recovery_new' && !$has_strong)) {
        $messageStack->add('account_security', (($view == 'totp_remove') ? CUSTOMERS_AUTH_ACCOUNT_ERROR_NO_TOTP : CUSTOMERS_AUTH_ACCOUNT_ERROR_NO_STRONG));
        $view = 'overview';
        break;
      }
      if ($view == 'totp_remove') {
        CustomersAuthAccountPage::need_confirmed('totp_remove');
      } else {
        // like the action: new codes need a strong proof
        CustomersAuthAccountPage::need_fresh(true, $view);
      }
      break;

    case 'passkey_add':
      $passkey_reason = CustomersAuthAccountPage::passkey_reason($customers_admin);
      if ($passkey_reason != '') {
        $messageStack->add('account_security', $passkey_reason);
        $view = 'overview';
        break;
      }
      if (!$recovery_mode && !$first_method) {
        CustomersAuthAccountPage::need_fresh(false, 'passkey_add');
      }
      break;

    case 'passkey_remove':
      // after a failed token check the id comes with the POST
      $remove_passkey_id = CustomersAuthAccountPage::id_input((isset($_GET['passkey_id']) ? $_GET : $_POST), 'passkey_id');
      $remove_passkey = CustomersAuthAccountPage::passkey_find($customers_id, $remove_passkey_id);
      if ($remove_passkey === false) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_NOT_FOUND);
        $view = 'overview';
        break;
      }
      CustomersAuthAccountPage::need_confirmed('passkey_remove_'.$remove_passkey_id);
      break;

    case 'email_toggle':
      // after a failed token check the values come with the POST
      $toggle_method = CustomersAuthAccountPage::input((isset($_GET['method']) ? $_GET : $_POST), 'method');
      $toggle_state = CustomersAuthAccountPage::input((isset($_GET['state']) ? $_GET : $_POST), 'state');
      if (!in_array($toggle_method, array('email_link', 'email_code'), true) || !in_array($toggle_state, array('on', 'off'), true)) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_ERROR_EMAIL_ACTION);
        $view = 'overview';
        break;
      }
      if (!CustomersAuthPolicy::method_enabled($toggle_method, $customers_admin)) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_ERROR_METHOD_OFF);
        $view = 'overview';
        break;
      }
      // the state is already as asked, e.g. after a second tab
      if ((!empty($account[$toggle_method.'_off'])) === ($toggle_state == 'off')) {
        $view = 'overview';
        break;
      }
      CustomersAuthAccountPage::need_toggle_proof($toggle_method, $toggle_state);
      break;

    case 'password':
      if (empty($account['password_removed'])) {
        $messageStack->add('account_security', CUSTOMERS_AUTH_ACCOUNT_PASSWORD_NOT_REMOVED);
        $view = 'overview';
        break;
      }
      if (!$first_method) {
        CustomersAuthAccountPage::need_fresh((CustomersAuthPolicy::required_level($customer, $account) == 'strong'), 'password_set');
      }
      break;

    case 'recovery_show':
    case 'recovery_download':
    case 'recovery_print':
      $view_codes = CustomersAuthAccountPage::codes($customers_id);
      if ($view_codes === false) {
        $view = 'overview';
      }
      break;

    case 'recovery_password':
      if (!$recovery_mode || !CustomersAuthRecovery::password_allowed($customers_id)) {
        $view = 'overview';
      }
      break;
  }

  // a failed check of a step lands on the wizard
  if ($recovery_mode && $view == 'overview') {
    $view = 'recovery';
  }

  // the codes as text file, from the session only
  if ($view == 'recovery_download') {
    $shop_name = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(STORE_NAME)), '-');
    if ($shop_name == '') {
      $shop_name = 'shop';
    }

    $file_lines = array(
      CustomersAuthLogin::plain_text(CUSTOMERS_AUTH_ACCOUNT_RECOVERY_FILE_TITLE).' - '.decode_htmlentities(STORE_NAME, ENT_QUOTES),
      sprintf(CustomersAuthLogin::plain_text(CUSTOMERS_AUTH_ACCOUNT_RECOVERY_FILE_ACCOUNT), $customer['customers_email_address']),
      CustomersAuthLogin::plain_text(CUSTOMERS_AUTH_ACCOUNT_RECOVERY_FILE_HINT),
      '',
    );
    foreach ($view_codes as $recovery_code) {
      $file_lines[] = $recovery_code;
    }

    header('Content-Type: text/plain; charset='.$_SESSION['language_charset']);
    header('Content-Disposition: attachment; filename="'.$shop_name.'-recovery-codes.txt"');
    header('X-Content-Type-Options: nosniff');
    echo implode("\n", $file_lines)."\n";
    exit;
  }

  // the codes on a page of their own that prints itself, from the session only
  if ($view == 'recovery_print') {
    $print_codes = array();
    foreach ($view_codes as $recovery_code) {
      $print_codes[] = htmlspecialchars($recovery_code, ENT_QUOTES, 'UTF-8');
    }
    $print_smarty = new Smarty();
    $print_smarty->caching = 0;
    $print_smarty->assign('LANGUAGE_CODE', encode_htmlspecialchars($_SESSION['language_code'], ENT_QUOTES));
    $print_smarty->assign('CHARSET', encode_htmlspecialchars($_SESSION['language_charset'], ENT_QUOTES));
    $print_smarty->assign('TITLE', CUSTOMERS_AUTH_ACCOUNT_RECOVERY_FILE_TITLE);
    $print_smarty->assign('SHOP', encode_htmlspecialchars(STORE_NAME, ENT_QUOTES));
    $print_smarty->assign('ACCOUNT', sprintf(CUSTOMERS_AUTH_ACCOUNT_RECOVERY_FILE_ACCOUNT, encode_htmlspecialchars($customer['customers_email_address'], ENT_QUOTES)));
    // the codes on the page were just created
    $print_smarty->assign('DATE', sprintf(CUSTOMERS_AUTH_ACCOUNT_RECOVERY_CREATED, xtc_date_short(date('Y-m-d H:i:s'))));
    $print_smarty->assign('HINT', CUSTOMERS_AUTH_ACCOUNT_RECOVERY_PRINT_HINT);
    $print_smarty->assign('CODES', $print_codes);

    header('Content-Type: text/html; charset='.$_SESSION['language_charset']);
    header('X-Content-Type-Options: nosniff');
    // without header.php the page needs its own frame protection
    header('X-Frame-Options: SAMEORIGIN');
    echo $print_smarty->fetch(CustomersAuthTemplate::page('account_security_recovery_print'));
    exit;
  }

  // build breadcrumb
  $breadcrumb->add(CUSTOMERS_AUTH_ACCOUNT_NAVBAR_1, xtc_href_link(FILENAME_ACCOUNT, '', 'SSL'));
  $breadcrumb->add(CUSTOMERS_AUTH_ACCOUNT_NAVBAR_2, CustomersAuthAccountPage::url());

  // optional parts the templates test with if, set before the real values
  foreach (array('success_message', 'error_message', 'INPUT_TOTP', 'RECOVERY_LEFT_TEXT', 'RECOVERY_CREATED_TEXT', 'LINK_RECOVERY_PENDING', 'PASSKEY_BUTTON', 'PASSKEY_NOTICE', 'PASSKEY_ADD', 'SCRIPT_PASSKEY', 'EMAIL_VERIFY_FORM', 'EMAIL_VERIFY_BUTTON', 'FORM_PASSWORD', 'INPUT_PASSWORD', 'CONFIRM_NO_WAY', 'SETUP_MODE', 'SETUP_CAUSE', 'SETUP_CODES_LINK', 'PASSKEY_STRONG_NOTE', 'BUTTON_PASSWORD_SET', 'RECOVERY_NOTE', 'PASSKEY_REMOVE_LAST', 'REMOVE_BLOCKED', 'PASSWORD_NEW', 'BUTTON_PASSWORD_NEW') as $optional_var) {
    $smarty->assign($optional_var, '');
  }

  // once after the sign-in with a recovery code: a device may be lost, the customer can replace its passkey now
  if (!empty($_SESSION[CustomersAuthSession::KEY]['recovery_notice'])) {
    unset($_SESSION[CustomersAuthSession::KEY]['recovery_notice']);
    $recovery_left = CustomersAuthRecovery::left($customers_id);
    $messageStack->add('account_security', sprintf(CUSTOMERS_AUTH_ACCOUNT_RECOVERY_LOGIN_NOTICE, $recovery_left).(($recovery_left <= 3) ? ' '.CUSTOMERS_AUTH_ACCOUNT_RECOVERY_LOGIN_FEW : ''), 'success');
  }

  // all texts of the page for the templates, keyed by the constant name without the prefix
  $texts = array();
  $constants = get_defined_constants(true);
  foreach ($constants['user'] as $constant_name => $constant_value) {
    if (strpos($constant_name, 'CUSTOMERS_AUTH_ACCOUNT_') === 0) {
      $texts[strtolower(substr($constant_name, strlen('CUSTOMERS_AUTH_ACCOUNT_')))] = $constant_value;
    }
  }
  // core label for the icon buttons of the templates
  $texts['button_delete'] = IMAGE_BUTTON_DELETE;

  $form_action = CustomersAuthAccountPage::url();
  $button_back = CustomersAuthTemplate::link_button(CustomersAuthAccountPage::url(), 'button_back.gif', '', IMAGE_BUTTON_BACK);
  $script_passkey = DIR_WS_BASE.DIR_WS_EXTERNAL.'customers_auth/javascript/customers_auth_passkey.js';
  $template = 'account_security';

  switch ($view) {
    case 'confirm':
      $template = 'account_security_confirm';
      if (!isset($confirm_return)) {
        $confirm_return = CustomersAuthAccountPage::return_key(CustomersAuthAccountPage::input((isset($_POST['return']) ? $_POST : $_GET), 'return'));
      }
      $smarty->assign('FORM_ACTION', xtc_draw_form('customers_auth_confirm', $form_action).xtc_draw_hidden_field('action', 'confirm').xtc_draw_hidden_field('return', $confirm_return).secure_form('customers_auth_account'));
      $confirm_ways = CustomersAuthPolicy::confirm_ways($customer, $account);
      $confirm_password_way = ($confirm_ways['password'] || $confirm_ways['password_totp']);
      $smarty->assign('FORM_PASSWORD', $confirm_password_way);
      $smarty->assign('INPUT_PASSWORD', xtc_draw_input_field('password', '', 'id="customers_auth_password" autocomplete="current-password" required="required"', 'password', false));
      if (!$confirm_ways['password'] && $confirm_ways['password_totp']) {
        $smarty->assign('INPUT_TOTP', xtc_draw_input_field('totp_code', '', 'id="customers_auth_totp_code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9 ]*" required="required"', 'text', false));
      }
      $smarty->assign('BUTTON_SUBMIT', CustomersAuthTemplate::button('button_continue.gif', 'button_confirm.gif', IMAGE_BUTTON_CONFIRM));
      $smarty->assign('BUTTON_BACK', $button_back);
      $smarty->assign('FORM_END', '</form>');

      if ($confirm_ways['passkey']) {
        $smarty->assign('PASSKEY_BUTTON', CustomersAuthAccountPage::passkey_button('confirm', CUSTOMERS_AUTH_BUTTON_PASSKEY, CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_CONFIRM, '', $confirm_return));
        $smarty->assign('SCRIPT_PASSKEY', $script_passkey);
      }
      // nothing to offer, the page says why instead of showing an empty form
      $smarty->assign('CONFIRM_NO_WAY', !($confirm_password_way || $confirm_ways['passkey']));
      break;

    case 'passkey_add':
      $template = 'account_security_passkey_add';
      $default_name = CustomersAuthLogin::plain_text(CUSTOMERS_AUTH_ACCOUNT_PASSKEY_DEFAULT_NAME).' '.xtc_date_short(date('Y-m-d H:i:s'));
      $smarty->assign('INPUT_NAME', '<input type="text" name="passkey_name" id="customers_auth_passkey_name" value="'.encode_htmlspecialchars($default_name, ENT_QUOTES).'" maxlength="64" autocomplete="off" />');
      $smarty->assign('PASSKEY_BUTTON', CustomersAuthAccountPage::passkey_button('register', IMAGE_BUTTON_CONTINUE, CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_ADD, 'customers_auth_passkey_name'));
      $smarty->assign('SCRIPT_PASSKEY', $script_passkey);
      // the first strong method ends the sign-in with the password alone
      if (!$has_strong) {
        $smarty->assign('PASSKEY_STRONG_NOTE', CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADD_STRONG_NOTE);
      }
      $smarty->assign('BUTTON_BACK', $button_back);
      break;

    case 'passkey_remove':
      $template = 'account_security_passkey_remove';
      $remove_allowed = CustomersAuthPolicy::can_remove_passkey($customer, $account, $remove_passkey_id);
      $smarty->assign('REMOVE_ALLOWED', $remove_allowed);
      $smarty->assign('PASSKEY_REMOVE_INTRO', sprintf(CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_INTRO, CustomersAuthAccountPage::name_html($remove_passkey['name'])));
      if ($remove_allowed) {
        // the last strong method: the level goes back to basic and the codes go with it
        if (!$has_totp && $passkey_count_all <= 1) {
          $smarty->assign('PASSKEY_REMOVE_LAST', CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_LAST);
        }
        $smarty->assign('FORM_ACTION', xtc_draw_form('customers_auth_passkey_remove', $form_action).xtc_draw_hidden_field('action', 'passkey_remove').xtc_draw_hidden_field('passkey_id', (string)$remove_passkey_id).secure_form('customers_auth_account'));
        $smarty->assign('BUTTON_SUBMIT', CustomersAuthTemplate::button('button_delete.gif', 'button_customers_auth_remove.gif', IMAGE_BUTTON_DELETE));
        $smarty->assign('FORM_END', '</form>');
      } else {
        $smarty->assign('REMOVE_BLOCKED', CustomersAuthAccountPage::passkey_blocked_text($customer, $account, $passkey_count, $passkey_count_all));
      }
      $smarty->assign('BUTTON_BACK', $button_back);
      break;

    case 'email_toggle':
      $template = 'account_security_email_toggle';
      $toggle_off = ($toggle_state == 'off');
      $toggle_allowed = (!$toggle_off || CustomersAuthAccountPage::email_off_allowed($customer, $account, $toggle_method));
      $smarty->assign('TOGGLE_HEADING', sprintf(($toggle_off ? CUSTOMERS_AUTH_ACCOUNT_EMAIL_OFF_HEADING : CUSTOMERS_AUTH_ACCOUNT_EMAIL_ON_HEADING), constant('CUSTOMERS_AUTH_ACCOUNT_'.strtoupper($toggle_method).'_TITLE')));
      $smarty->assign('TOGGLE_TEXT', constant('CUSTOMERS_AUTH_ACCOUNT_'.strtoupper($toggle_method).'_'.($toggle_off ? 'OFF' : 'ON').'_TEXT'));
      $smarty->assign('TOGGLE_ALLOWED', $toggle_allowed);
      if ($toggle_allowed) {
        $smarty->assign('FORM_ACTION', xtc_draw_form('customers_auth_email_toggle', $form_action).xtc_draw_hidden_field('action', 'email_toggle').xtc_draw_hidden_field('method', $toggle_method).xtc_draw_hidden_field('state', $toggle_state).secure_form('customers_auth_account'));
        $smarty->assign('BUTTON_SUBMIT', ($toggle_off
                                          ? CustomersAuthTemplate::button('button_update.gif', 'button_customers_auth_switch_off.gif', CUSTOMERS_AUTH_BUTTON_OFF)
                                          : CustomersAuthTemplate::button('button_update.gif', 'button_customers_auth_switch_on.gif', CUSTOMERS_AUTH_BUTTON_ON)));
        $smarty->assign('FORM_END', '</form>');
      } else {
        $smarty->assign('TOGGLE_BLOCKED', CUSTOMERS_AUTH_ACCOUNT_EMAIL_OFF_BLOCKED);
      }
      $smarty->assign('BUTTON_BACK', $button_back);
      break;

    case 'totp_setup':
      $template = 'account_security_totp_setup';
      $setup_secret = CustomersAuthTotp::setup_secret($customers_id);

      // the issuer must not contain a colon, it separates issuer and label
      $issuer = trim(str_replace(':', ' ', encode_utf8(decode_htmlentities(STORE_NAME, ENT_QUOTES), '', true)));
      $uri = CustomersAuthTotp::uri($setup_secret, $customer['customers_email_address'], $issuer);

      $smarty->assign('OTPAUTH_URI', htmlspecialchars($uri, ENT_QUOTES, 'UTF-8'));
      $smarty->assign('SECRET_TEXT', htmlspecialchars(trim(chunk_split($setup_secret, 4, ' ')), ENT_QUOTES, 'UTF-8'));
      $smarty->assign('SCRIPT_QRCODE', DIR_WS_BASE.DIR_WS_EXTERNAL.'customers_auth/javascript/qrcode.js');
      $smarty->assign('SCRIPT_TOTP', DIR_WS_BASE.DIR_WS_EXTERNAL.'customers_auth/javascript/customers_auth_totp.js');
      if ($recovery_mode && $has_totp) {
        $smarty->assign('RECOVERY_NOTE', CUSTOMERS_AUTH_ACCOUNT_WIZARD_TOTP_NOTE);
      }
      $smarty->assign('FORM_ACTION', xtc_draw_form('customers_auth_totp_setup', $form_action).xtc_draw_hidden_field('action', 'totp_setup_confirm').secure_form('customers_auth_account'));
      $smarty->assign('INPUT_CODE', xtc_draw_input_field('totp_code', '', 'id="customers_auth_totp_code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9 ]*" required="required"', 'text', false));
      $smarty->assign('BUTTON_SUBMIT', CustomersAuthTemplate::button('button_continue.gif', 'button_confirm.gif', IMAGE_BUTTON_CONFIRM));
      $smarty->assign('BUTTON_BACK', $button_back);
      $smarty->assign('FORM_END', '</form>');
      break;

    case 'totp_remove':
      $template = 'account_security_totp_remove';
      $remove_allowed = CustomersAuthPolicy::can_remove_totp($customer, $account);
      $smarty->assign('REMOVE_ALLOWED', $remove_allowed);
      if ($remove_allowed) {
        $smarty->assign('FORM_ACTION', xtc_draw_form('customers_auth_totp_remove', $form_action).xtc_draw_hidden_field('action', 'totp_remove').secure_form('customers_auth_account'));
        $smarty->assign('BUTTON_SUBMIT', CustomersAuthTemplate::button('button_delete.gif', 'button_customers_auth_remove.gif', IMAGE_BUTTON_DELETE));
        $smarty->assign('FORM_END', '</form>');
      } else {
        $texts['totp_remove_blocked'] = CustomersAuthAccountPage::totp_blocked_text($customer, $passkey_count, $passkey_count_all);
      }
      $smarty->assign('BUTTON_BACK', $button_back);
      break;

    case 'password':
    case 'recovery_password':
      $template = 'account_security_password';
      // in the recovery the password waits for the finish like everything else
      if ($view == 'recovery_password') {
        $texts['password_set_intro'] = CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSWORD_NEW_INTRO;
      }
      $smarty->assign('FORM_ACTION', xtc_draw_form('customers_auth_password_set', $form_action).xtc_draw_hidden_field('action', (($view == 'recovery_password') ? 'recovery_password' : 'password_set')).secure_form('customers_auth_account'));
      $smarty->assign('INPUT_NEW', xtc_draw_input_field('password_new', '', 'id="customers_auth_password_new" autocomplete="new-password" required="required"', 'password', false));
      $smarty->assign('INPUT_CONFIRM', xtc_draw_input_field('password_confirmation', '', 'id="customers_auth_password_confirmation" autocomplete="new-password" required="required"', 'password', false));
      $smarty->assign('PASSWORD_HINT', sprintf(CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_HINT, ENTRY_PASSWORD_MIN_LENGTH));
      $smarty->assign('BUTTON_SUBMIT', CustomersAuthTemplate::button('button_save.gif', '', IMAGE_BUTTON_SAVE));
      $smarty->assign('BUTTON_BACK', $button_back);
      $smarty->assign('FORM_END', '</form>');
      break;

    case 'recovery':
      $template = 'account_security_recovery';
      $wizard_step1 = CustomersAuthAccountPage::recovery_step1($recovery_state);
      // the new methods count as the finish counts them: one the shop switched off meanwhile, or one that leaves the
      // account without a way to sign in or to confirm, keeps the step open with the methods on offer
      $wizard_error = ($wizard_step1 ? CustomersAuthRecovery::ready_error($customers_id) : '');
      $wizard_ways = ($wizard_step1 && $wizard_error === '');
      $wizard_step2 = !empty($recovery_state['codes_confirmed']);
      $wizard_ready = ($wizard_step1 && $wizard_step2 && $wizard_ways);
      $wizard_minutes = max(1, (int)ceil((CustomersAuthRecovery::SESSION_LIFETIME - (time() - (int)$recovery_state['started'])) / 60));

      // after the support the old ways are blocked already and the password is gone
      if ((string)$recovery_state['proof'] == 'support') {
        $texts['wizard_intro'] = CUSTOMERS_AUTH_ACCOUNT_WIZARD_INTRO_SUPPORT;
        $texts['wizard_cancel_info'] = CUSTOMERS_AUTH_ACCOUNT_WIZARD_CANCEL_INFO_SUPPORT;
      }

      $smarty->assign('WIZARD_TIME', sprintf(CUSTOMERS_AUTH_ACCOUNT_WIZARD_TIME, $wizard_minutes));
      $smarty->assign('STEP1_DONE', $wizard_step1);
      $step1_more = '';
      if ($wizard_step1 && !$wizard_ways) {
        if ($wizard_error == 'ways') {
          $step1_more = (CustomersAuthRecovery::password_allowed($customers_id) ? CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_WAYS_PASSWORD : CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_WAYS);
        } else {
          $step1_more = CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_METHOD_OFF;
        }
      }
      $smarty->assign('STEP1_MORE', $step1_more);
      $smarty->assign('STEP2_DONE', $wizard_step2);
      $smarty->assign('STEP2_OPEN', ($wizard_step1 && !$wizard_step2));
      $smarty->assign('STEP3_READY', $wizard_ready);
      $smarty->assign('FORM_END', '</form>');

      // step 1: the old app counts as lost and the new one replaces it
      $step1_done_texts = array();
      if (!empty($recovery_state['totp'])) {
        $step1_done_texts[] = CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP1_DONE_TOTP;
      }
      if (count($recovery_state['passkeys']) > 0) {
        $step1_done_texts[] = sprintf(CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP1_DONE_PASSKEY, count($recovery_state['passkeys']));
      }
      $smarty->assign('STEP1_DONE_TEXTS', $step1_done_texts);
      $smarty->assign('TOTP_ENABLED', $totp_enabled);
      $smarty->assign('HAS_TOTP', $has_totp);
      if ($totp_enabled) {
        $smarty->assign('FORM_TOTP_SETUP', xtc_draw_form('customers_auth_totp_start', $form_action).xtc_draw_hidden_field('action', 'totp_setup').secure_form('customers_auth_account'));
        $smarty->assign('BUTTON_TOTP_SETUP', CustomersAuthTemplate::button('button_continue.gif', 'button_customers_auth_wizard_totp.gif', CUSTOMERS_AUTH_BUTTON_SETUP));
      }
      $passkey_reason = CustomersAuthAccountPage::passkey_reason($customers_admin);
      $smarty->assign('PASSKEY_NOTICE', $passkey_reason);
      if ($passkey_reason == '') {
        $smarty->assign('PASSKEY_ADD', CustomersAuthTemplate::link_button(CustomersAuthAccountPage::url('action=passkey_add'), 'button_continue.gif', 'button_customers_auth_passkey_add.gif', CUSTOMERS_AUTH_BUTTON_SETUP));
      }

      // step 2: codes of this session
      if ($wizard_step1 && !$wizard_step2) {
        if (CustomersAuthAccountPage::codes($customers_id) !== false) {
          $smarty->assign('LINK_CODES', CustomersAuthTemplate::link_button(CustomersAuthAccountPage::url('action=recovery_show'), 'button_continue.gif', 'button_customers_auth_codes_show.gif', IMAGE_BUTTON_CONTINUE));
        } else {
          $smarty->assign('FORM_CODES', xtc_draw_form('customers_auth_recovery_generate', $form_action).xtc_draw_hidden_field('action', 'recovery_generate').secure_form('customers_auth_account'));
          $smarty->assign('BUTTON_CODES', CustomersAuthTemplate::button('button_continue.gif', 'button_customers_auth_codes_create.gif', IMAGE_BUTTON_CONTINUE));
        }
      }

      // step 3 and the password: it stays only when it was part of the proof
      $smarty->assign('FORM_FINISH', xtc_draw_form('customers_auth_recovery_finish', $form_action).xtc_draw_hidden_field('action', 'recovery_finish').secure_form('customers_auth_account'));
      $smarty->assign('BUTTON_FINISH', CustomersAuthTemplate::button('button_continue.gif', 'button_customers_auth_recovery_finish.gif', IMAGE_BUTTON_CONFIRM, ($wizard_ready ? '' : 'disabled="disabled"')));
      $smarty->assign('PASSWORD_KEEP', ((string)$recovery_state['proof'] == 'password'));
      // a new password where the old one was not the proof: with the app alone the account could not sign in afterwards
      if (CustomersAuthRecovery::password_allowed($customers_id)) {
        $smarty->assign('PASSWORD_NEW', (((string)$recovery_state['password'] !== '') ? CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSWORD_NEW_DONE : CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSWORD_NEW_INFO));
        $smarty->assign('BUTTON_PASSWORD_NEW', CustomersAuthTemplate::link_button(CustomersAuthAccountPage::url('action=recovery_password'), 'button_continue.gif', 'button_customers_auth_password_set.gif', CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_LINK));
      }
      $smarty->assign('PASSWORD_VOID', (!in_array((string)$recovery_state['proof'], array('password', 'support'), true) && empty($account['password_removed'])));
      $smarty->assign('LINK_CANCEL_URL', xtc_href_link(FILENAME_LOGOFF, '', 'SSL'));
      $smarty->assign('LINK_CANCEL', CustomersAuthTemplate::link_button(xtc_href_link(FILENAME_LOGOFF, '', 'SSL'), 'button_back.gif', 'button_customers_auth_wizard_cancel.gif', CUSTOMERS_AUTH_ACCOUNT_WIZARD_CANCEL_BUTTON));
      break;

    case 'recovery_new':
      $template = 'account_security_recovery_new';
      $smarty->assign('FORM_ACTION', xtc_draw_form('customers_auth_recovery_new', $form_action).xtc_draw_hidden_field('action', 'recovery_new').secure_form('customers_auth_account'));
      $smarty->assign('BUTTON_SUBMIT', CustomersAuthTemplate::button('button_continue.gif', 'button_customers_auth_create.gif', IMAGE_BUTTON_CONFIRM));
      $smarty->assign('BUTTON_BACK', $button_back);
      $smarty->assign('FORM_END', '</form>');
      break;

    case 'recovery_show':
      $template = 'account_security_recovery_show';
      // in the recovery the new codes apply only with the finish
      if ($recovery_mode) {
        $texts['recovery_show_intro'] = CUSTOMERS_AUTH_ACCOUNT_WIZARD_CODES_INTRO;
      }
      $codes = array();
      foreach ($view_codes as $recovery_code) {
        $codes[] = htmlspecialchars($recovery_code, ENT_QUOTES, 'UTF-8');
      }
      $smarty->assign('CODES', $codes);
      $smarty->assign('BUTTON_DOWNLOAD', CustomersAuthTemplate::link_button(CustomersAuthAccountPage::url('action=recovery_download'), 'button_download.gif', '', CUSTOMERS_AUTH_ACCOUNT_RECOVERY_DOWNLOAD));
      $smarty->assign('BUTTON_PRINT', CustomersAuthTemplate::link_button(CustomersAuthAccountPage::url('action=recovery_print'), 'button_print.gif', '', CUSTOMERS_AUTH_ACCOUNT_RECOVERY_PRINT, ' target="_blank" rel="noopener"'));
      $smarty->assign('FORM_ACTION', xtc_draw_form('customers_auth_recovery_show', $form_action).xtc_draw_hidden_field('action', 'recovery_confirm').xtc_draw_hidden_field('codes', CustomersAuthAccountPage::codes_hash($view_codes)).secure_form('customers_auth_account'));
      $smarty->assign('INPUT_SAVED', xtc_draw_checkbox_field('codes_saved', '1', false, 'id="customers_auth_codes_saved"'));
      $smarty->assign('BUTTON_SUBMIT', CustomersAuthTemplate::button('button_continue.gif', 'button_confirm.gif', IMAGE_BUTTON_CONFIRM));
      $smarty->assign('FORM_END', '</form>');
      break;

    default:
      $template = 'account_security';
      $password_removed = !empty($account['password_removed']);
      $smarty->assign('PASSWORD_REMOVED', $password_removed);
      $smarty->assign('LINK_PASSWORD', '<a href="'.xtc_href_link(FILENAME_ACCOUNT_PASSWORD, '', 'SSL').'">'.CUSTOMERS_AUTH_ACCOUNT_PASSWORD_CHANGE.'</a>');
      if ($password_removed) {
        $smarty->assign('BUTTON_PASSWORD_SET', CustomersAuthTemplate::link_button(CustomersAuthAccountPage::url('action=password'), 'button_continue.gif', 'button_customers_auth_password_set.gif', CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_LINK));
      }

      // status of the level with its reason: a strong method of the account, else the duty of the shop
      $level_passkey = ($passkey_count_all > 0 && CustomersAuthPolicy::method_enabled('passkey', $customers_admin));
      $level_duty = CustomersAuthPolicy::duty($customer);
      if ($level_passkey && $has_totp) {
        $level_text = CUSTOMERS_AUTH_ACCOUNT_LEVEL_STRONG_BOTH;
      } elseif ($level_passkey) {
        $level_text = CUSTOMERS_AUTH_ACCOUNT_LEVEL_STRONG_PASSKEY;
      } elseif ($has_totp) {
        $level_text = CUSTOMERS_AUTH_ACCOUNT_LEVEL_STRONG_TOTP;
      } elseif ($level_duty) {
        $level_text = CUSTOMERS_AUTH_ACCOUNT_LEVEL_STRONG_DUTY;
      } else {
        $level_text = ($password_removed ? CUSTOMERS_AUTH_ACCOUNT_LEVEL_BASIC_NO_PASSWORD : CUSTOMERS_AUTH_ACCOUNT_LEVEL_BASIC);
      }
      $smarty->assign('LEVEL_STRONG', (CustomersAuthPolicy::required_level($customer, $account) == 'strong'));
      $smarty->assign('LEVEL_TEXT', $level_text);
      // the duty adds a line only when a method gives the reason already
      $smarty->assign('LEVEL_DUTY', ($level_duty && ($level_passkey || $has_totp)));

      // setup state: the account may only set up a strong method and save the codes
      if (isset($_SESSION[CustomersAuthSession::KEY]['mode']) && $_SESSION[CustomersAuthSession::KEY]['mode'] == 'setup') {
        $setup_cause = CustomersAuthAccountPage::duty_cause($customer);
        $setup_codes_done = ($has_strong && (int)$account['recovery_time'] > 0 && (int)$account['recovery_confirmed'] == 1);
        $smarty->assign('SETUP_MODE', true);
        $smarty->assign('SETUP_CAUSE', (($setup_cause != '') ? constant('CUSTOMERS_AUTH_ACCOUNT_SETUP_CAUSE_'.strtoupper($setup_cause)) : ''));
        $smarty->assign('SETUP_STEPS', array(
          array('text' => CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_STEP1, 'done' => $has_strong),
          array('text' => CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_STEP2, 'done' => $setup_codes_done),
          array('text' => CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_STEP3, 'done' => false),
        ));
        if (CustomersAuthAccountPage::codes($customers_id) !== false) {
          $smarty->assign('SETUP_CODES_LINK', '<a href="'.CustomersAuthAccountPage::url('action=recovery_show').'">'.CUSTOMERS_AUTH_ACCOUNT_RECOVERY_PENDING_LINK.'</a>');
        }
      }

      $smarty->assign('TOTP_ENABLED', $totp_enabled);
      $smarty->assign('HAS_TOTP', $has_totp);
      if ($has_totp) {
        $smarty->assign('TOTP_STATUS', sprintf(CUSTOMERS_AUTH_ACCOUNT_TOTP_ON, xtc_date_short(date('Y-m-d H:i:s', (int)$account['totp_time']))));
        $remove_allowed = CustomersAuthPolicy::can_remove_totp($customer, $account);
        $smarty->assign('REMOVE_ALLOWED', $remove_allowed);
        if ($remove_allowed) {
          $smarty->assign('TOTP_REMOVE_URL', CustomersAuthAccountPage::url('action=totp_remove'));
          $smarty->assign('BUTTON_TOTP_REMOVE', CustomersAuthTemplate::link_button(CustomersAuthAccountPage::url('action=totp_remove'), 'button_delete.gif', 'button_customers_auth_remove.gif', IMAGE_BUTTON_DELETE));
        } else {
          $texts['totp_remove_blocked'] = CustomersAuthAccountPage::totp_blocked_text($customer, $passkey_count, $passkey_count_all);
        }
      } elseif ($totp_enabled) {
        $smarty->assign('FORM_TOTP_SETUP', xtc_draw_form('customers_auth_totp_start', $form_action).xtc_draw_hidden_field('action', 'totp_setup').secure_form('customers_auth_account'));
        $smarty->assign('BUTTON_TOTP_SETUP', CustomersAuthTemplate::button('button_continue.gif', 'button_customers_auth_setup.gif', CUSTOMERS_AUTH_BUTTON_SETUP));
        $smarty->assign('FORM_END', '</form>');
      }

      // passkeys: the list shows whenever they are usable, adding needs the shop address
      $passkey_reason = CustomersAuthAccountPage::passkey_reason($customers_admin);
      $passkey_rows = array();
      $passkey_list_shown = CustomersAuthPasskey::available($customers_admin);
      if ($passkey_list_shown) {
        // a passkey without the handle of the account (a recovery that did not finish) or with a key the shop cannot
        // check signs in nowhere, the list says so
        $passkey_usable = array_merge(CustomersAuthPasskey::usable_ids($customers_id), CustomersAuthPasskey::usable_ids($customers_id, true));
        foreach (array_merge(CustomersAuthPasskey::listing($customers_id), CustomersAuthPasskey::listing_other($customers_id)) as $passkey) {
          $passkey_id = (int)$passkey['passkey_id'];
          if (!in_array($passkey_id, $passkey_usable, true)) {
            $passkey_used = CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNUSABLE;
          } elseif (isset($passkey['rp_id'])) {
            // a passkey of another domain names its address instead of the last use
            $passkey_used = sprintf(CUSTOMERS_AUTH_ACCOUNT_PASSKEY_OTHER_HOST, encode_htmlspecialchars($passkey['rp_id'], ENT_QUOTES));
          } elseif ((int)$passkey['last_used'] > 0) {
            $passkey_used = sprintf(CUSTOMERS_AUTH_ACCOUNT_PASSKEY_LAST_USED, xtc_date_short(date('Y-m-d H:i:s', (int)$passkey['last_used'])));
          } else {
            $passkey_used = CUSTOMERS_AUTH_ACCOUNT_PASSKEY_NEVER_USED;
          }
          $passkey_rows[] = array(
            'name' => CustomersAuthAccountPage::name_html($passkey['name']),
            'added' => sprintf(CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADDED_ON, xtc_date_short(date('Y-m-d H:i:s', (int)$passkey['date_added']))),
            'last_used' => $passkey_used,
            'form_rename' => xtc_draw_form('customers_auth_passkey_rename_'.$passkey_id, $form_action).xtc_draw_hidden_field('action', 'passkey_rename').xtc_draw_hidden_field('passkey_id', (string)$passkey_id).secure_form('customers_auth_account'),
            'input_name' => '<input type="text" name="passkey_name" id="customers_auth_passkey_name_'.$passkey_id.'" value="'.CustomersAuthAccountPage::name_html($passkey['name']).'" maxlength="64" autocomplete="off" aria-label="'.encode_htmlspecialchars(CustomersAuthLogin::plain_text(CUSTOMERS_AUTH_ACCOUNT_PASSKEY_NAME_LABEL), ENT_QUOTES).'" />',
            'button_rename' => CustomersAuthTemplate::button('button_update.gif', 'button_customers_auth_rename.gif', CUSTOMERS_AUTH_ACCOUNT_PASSKEY_RENAME_BUTTON),
            'remove_allowed' => CustomersAuthPolicy::can_remove_passkey($customer, $account, $passkey_id),
            'remove_blocked' => CustomersAuthAccountPage::passkey_blocked_text($customer, $account, $passkey_count, $passkey_count_all),
            'remove_url' => CustomersAuthAccountPage::url('action=passkey_remove&passkey_id='.$passkey_id),
            'button_remove' => CustomersAuthTemplate::link_button(CustomersAuthAccountPage::url('action=passkey_remove&passkey_id='.$passkey_id), 'button_delete.gif', 'button_customers_auth_remove.gif', IMAGE_BUTTON_DELETE),
          );
        }
      }
      $smarty->assign('PASSKEY_LIST_SHOWN', $passkey_list_shown);
      $smarty->assign('PASSKEYS', $passkey_rows);
      $smarty->assign('PASSKEY_NOTICE', $passkey_reason);
      if ($passkey_reason == '') {
        $smarty->assign('PASSKEY_ADD', CustomersAuthTemplate::link_button(CustomersAuthAccountPage::url('action=passkey_add'), 'button_continue.gif', 'button_customers_auth_passkey_add.gif', CUSTOMERS_AUTH_BUTTON_SETUP));
      }

      // sign-in by e-mail: status per method, switching needs a fresh confirmation; without a way to give one the
      // row says what comes first instead of a form that ends on the confirmation page
      $email_confirm_ways = CustomersAuthPolicy::confirm_ways($customer, $account);
      $email_confirm_way = ($email_confirm_ways['password'] || $email_confirm_ways['password_totp'] || $email_confirm_ways['passkey']);
      $email_rows = array();
      foreach (array('email_link', 'email_code') as $email_method) {
        $email_off = !empty($account[$email_method.'_off']);
        $email_row = array(
          'title' => constant('CUSTOMERS_AUTH_ACCOUNT_'.strtoupper($email_method).'_TITLE'),
          'desc' => constant('CUSTOMERS_AUTH_ACCOUNT_'.strtoupper($email_method).'_DESC'),
          'status' => '',
          'hint' => '',
          'form' => '',
          'button' => '',
        );
        // a method the shop cannot send counts as unavailable: no sign-in mail in the language, or no key for the code
        if (!CustomersAuthPolicy::method_enabled($email_method, $customers_admin)
            || !defined('SEND_EMAILS') || SEND_EMAILS != 'true'
            || !CustomersAuthEmailLogin::mail_ready()
            || ($email_method == 'email_code' && !CustomersAuthEmailLogin::code_ready())
            )
        {
          $email_row['status'] = CUSTOMERS_AUTH_ACCOUNT_EMAIL_STATUS_UNAVAILABLE;
        } else {
          $email_row['status'] = ($email_off ? CUSTOMERS_AUTH_ACCOUNT_EMAIL_STATUS_OFF : CUSTOMERS_AUTH_ACCOUNT_EMAIL_STATUS_ON);
          if (!$email_off && !CustomersAuthAccountPage::email_off_allowed($customer, $account, $email_method)) {
            $email_row['hint'] = CUSTOMERS_AUTH_ACCOUNT_EMAIL_OFF_BLOCKED;
          } elseif (!$email_confirm_way && !($email_off ? CustomersAuthSession::fresh() : CustomersAuthSession::confirmed())) {
            $email_row['hint'] = CUSTOMERS_AUTH_ACCOUNT_EMAIL_TOGGLE_NO_WAY;
          } else {
            // switching on happens at once, switching off first shows its page with the consequences
            $email_row['form'] = ($email_off
                                  ? xtc_draw_form('customers_auth_email_toggle_'.$email_method, $form_action).xtc_draw_hidden_field('action', 'email_toggle').xtc_draw_hidden_field('method', $email_method).xtc_draw_hidden_field('state', 'on').secure_form('customers_auth_account')
                                  : xtc_draw_form('customers_auth_email_toggle_'.$email_method, xtc_href_link(FILENAME_ACCOUNT_SECURITY, '', 'SSL', false), 'get').xtc_hide_session_id().xtc_draw_hidden_field('action', 'email_toggle').xtc_draw_hidden_field('method', $email_method).xtc_draw_hidden_field('state', 'off'));
            $email_row['button'] = ($email_off
                                    ? CustomersAuthTemplate::button('button_update.gif', 'button_customers_auth_switch_on.gif', CUSTOMERS_AUTH_BUTTON_ON)
                                    : CustomersAuthTemplate::button('button_update.gif', 'button_customers_auth_switch_off.gif', CUSTOMERS_AUTH_BUTTON_OFF));
          }
        }
        $email_rows[] = $email_row;
      }
      $smarty->assign('EMAIL_ROWS', $email_rows);
      // an unconfirmed address can ask for the mail again; the e-mail sign-in works meanwhile and confirms it
      $verify_pending = CustomersAuthVerify::pending($customers_id);
      $smarty->assign('EMAIL_UNVERIFIED_TEXT', ($verify_pending ? TEXT_EMAIL_VERIFY_PENDING : ''));
      $smarty->assign('EMAIL_VERIFY_PENDING', $verify_pending);
      if ($verify_pending) {
        $smarty->assign('EMAIL_VERIFY_FORM', xtc_draw_form('customers_auth_verify_resend', $form_action).xtc_draw_hidden_field('action', 'verify_resend').secure_form('customers_auth_account'));
        $smarty->assign('EMAIL_VERIFY_BUTTON', CustomersAuthTemplate::button('button_send.gif', 'button_customers_auth_verify_resend.gif', IMAGE_BUTTON_SEND));
      }

      $recovery_left = CustomersAuthRecovery::left($customers_id);
      $smarty->assign('SHOW_RECOVERY', ($has_strong || $recovery_left > 0));
      $smarty->assign('HAS_STRONG', $has_strong);
      if ($has_strong) {
        $smarty->assign('BUTTON_RECOVERY_NEW', CustomersAuthTemplate::link_button(CustomersAuthAccountPage::url('action=recovery_new'), 'button_update.gif', 'button_customers_auth_codes_new.gif', IMAGE_BUTTON_UPDATE));
      }
      $smarty->assign('RECOVERY_LEFT', $recovery_left);
      if ($recovery_left > 0 || (int)$account['recovery_time'] > 0) {
        $smarty->assign('RECOVERY_LEFT_TEXT', sprintf(CUSTOMERS_AUTH_ACCOUNT_RECOVERY_LEFT, $recovery_left));
      }
      if ((int)$account['recovery_time'] > 0) {
        $smarty->assign('RECOVERY_CREATED_TEXT', sprintf(CUSTOMERS_AUTH_ACCOUNT_RECOVERY_CREATED, xtc_date_short(date('Y-m-d H:i:s', (int)$account['recovery_time']))));
        $smarty->assign('RECOVERY_CONFIRMED', ((int)$account['recovery_confirmed'] == 1));
      }
      if (CustomersAuthAccountPage::codes($customers_id) !== false) {
        $smarty->assign('LINK_RECOVERY_PENDING', CustomersAuthAccountPage::url('action=recovery_show'));
        $smarty->assign('BUTTON_RECOVERY_PENDING', CustomersAuthTemplate::link_button(CustomersAuthAccountPage::url('action=recovery_show'), 'button_continue.gif', 'button_customers_auth_codes_pending.gif', CUSTOMERS_AUTH_ACCOUNT_RECOVERY_PENDING_LINK));
      }
      $smarty->assign('BUTTON_BACK', CustomersAuthTemplate::link_button(xtc_href_link(FILENAME_ACCOUNT, '', 'SSL'), 'button_back.gif', '', IMAGE_BUTTON_BACK));
      break;
  }
} catch (RuntimeException $e) {
  // a failed read of the sign-in data ends the request, the account page or the login says so
  CustomersAuthLock::release();
  if ($json_request) {
    CustomersAuthAccountPage::json_error(CUSTOMERS_AUTH_ACCOUNT_ERROR_READ);
  }
  // setup and recovery allow no other page, so the session ends there instead of a loop between the pages
  if (isset($_SESSION[CustomersAuthSession::KEY]['mode']) && in_array($_SESSION[CustomersAuthSession::KEY]['mode'], array('setup', 'recovery'), true)) {
    CustomersAuthAccountPage::recovery_end(CUSTOMERS_AUTH_ACCOUNT_ERROR_READ, 'error');
  }
  $messageStack->add_session('account', CUSTOMERS_AUTH_ACCOUNT_ERROR_READ);
  xtc_redirect(xtc_href_link(FILENAME_ACCOUNT, '', 'SSL'));
}

if ($messageStack->size('account_security') > 0) {
  $smarty->assign('error_message', $messageStack->output('account_security'));
}
if ($messageStack->size('account_security', 'success') > 0) {
  $smarty->assign('success_message', $messageStack->output('account_security', 'success'));
}
$smarty->assign('T', $texts);

// include header
require (DIR_WS_INCLUDES.'header.php');

// include boxes
$display_mode = 'account';
require (DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/source/boxes.php');
// the recovery session shows nothing of the account: no orders, cart, wishlist, name, group or admin link
if ($recovery_mode) {
  foreach (array('box_ADMIN', 'box_LOGIN', 'box_INFOBOX', 'box_GREETING', 'box_HISTORY', 'box_CART', 'box_WISHLIST') as $recovery_box) {
    $smarty->assign($recovery_box, null);
  }
}

$smarty->assign('language', $_SESSION['language']);
$smarty->caching = 0;
$main_content = $smarty->fetch(CustomersAuthTemplate::page($template));

$smarty->assign('language', $_SESSION['language']);
$smarty->assign('main_content', $main_content);
$smarty->caching = 0;
if (!defined('RM'))
  $smarty->load_filter('output', 'note');
$smarty->display(CURRENT_TEMPLATE.'/index.html');
include ('includes/application_bottom.php');
