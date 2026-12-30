<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // helpers of account_security.php and the calls of the other account pages; the callers check
  // CustomersAuthSession::active() first
  class CustomersAuthAccountPage {

    const CODES_KEY = 'customers_auth_codes';


    public static function url($parameters = '') {
      return xtc_href_link(FILENAME_ACCOUNT_SECURITY, $parameters, 'SSL');
    }


    // the views a GET of the page opens
    public static function views() {
      return array('confirm', 'totp_setup', 'totp_remove', 'recovery_new', 'recovery_show', 'recovery_download', 'recovery_print', 'passkey_add', 'passkey_remove', 'email_toggle', 'password', 'recovery_password');
    }


    // the requests of the passkey script, which names them in the address as well
    public static function json_actions() {
      return array('passkey_options', 'passkey_verify');
    }


    // only these values are valid targets after the confirmation
    public static function return_key($value) {
      // the page to delete a passkey carries its id, the page to switch an e-mail method its method and state
      if (is_string($value) && preg_match('/^(passkey_remove_[1-9][0-9]{0,9}|email_(on|off)_(email_link|email_code))$/D', $value) === 1) {
        return $value;
      }
      return (in_array($value, array('password', 'account_edit', 'security', 'password_set', 'totp_setup', 'totp_remove', 'passkey_add', 'recovery_new'), true) ? $value : 'security');
    }


    // $totp_setup: the app can be set up now
    public static function return_url($key, $customers_id, $totp_setup) {
      if (strpos($key, 'passkey_remove_') === 0) {
        return self::url('action=passkey_remove&passkey_id='.(int)substr($key, strlen('passkey_remove_')));
      }
      if (preg_match('/^email_(on|off)_(email_link|email_code)$/D', $key, $email_key) === 1) {
        return self::url('action=email_toggle&method='.$email_key[2].'&state='.$email_key[1]);
      }
      switch ($key) {
        case 'password':
          return xtc_href_link(FILENAME_ACCOUNT_PASSWORD, '', 'SSL');
        case 'account_edit':
          return xtc_href_link(FILENAME_ACCOUNT_EDIT, '', 'SSL');
        case 'password_set':
          return self::url('action=password');
        case 'totp_setup':
          // the POST that started the setup cannot be repeated, the confirmation starts it instead
          if ($totp_setup) {
            CustomersAuthTotp::start_setup($customers_id);
          }
          return self::url('action=totp_setup');
        case 'totp_remove':
        case 'passkey_add':
        case 'recovery_new':
          return self::url('action='.$key);
      }
      return self::url();
    }


    // a change needs a recent sign-in or confirmation; $strong asks for a passkey or a second factor
    public static function need_fresh($strong = false, $return = 'security') {
      global $messageStack;

      $fresh = (($strong === true) ? CustomersAuthSession::fresh_strong() : CustomersAuthSession::fresh());
      if (!$fresh) {
        $messageStack->add_session('account_security', (($strong === true) ? CUSTOMERS_AUTH_ACCOUNT_ERROR_FRESH_STRONG : CUSTOMERS_AUTH_ACCOUNT_ERROR_FRESH));
        xtc_redirect(self::url('action=confirm&return='.self::return_key($return)));
      }
    }


    // removing a way needs a proof of its own, the sign-in or a new method do not count
    public static function need_confirmed($return) {
      global $messageStack;

      if (!CustomersAuthSession::confirmed()) {
        $messageStack->add_session('account_security', CUSTOMERS_AUTH_ACCOUNT_ERROR_FRESH);
        xtc_redirect(self::url('action=confirm&return='.self::return_key($return)));
      }
    }


    // switching an e-mail method off takes a way like a removal, switching it on needs a recent sign-in
    public static function need_toggle_proof($method, $state) {
      if ($state == 'off') {
        self::need_confirmed('email_off_'.$method);
      }
      self::need_fresh(false, 'email_'.$state.'_'.$method);
    }


    // a value of a form as text; an array from a forged request counts as empty
    public static function input($values, $name) {
      return ((isset($values[$name]) && is_string($values[$name])) ? $values[$name] : '');
    }


    // a positive id of a form, else 0
    public static function id_input($values, $name) {
      $value = self::input($values, $name);
      return ((ctype_digit($value) && strlen($value) <= 10) ? (int)$value : 0);
    }


    // new codes wait in the session until the customer saved them, encrypted, so a session in the database holds no
    // clear text; false when they cannot be kept, the page then shows none
    public static function codes_store($customers_id, $codes) {
      $stored = (is_array($codes) ? CustomersAuthCrypto::encrypt(json_encode(array_values($codes)), 'codes|'.(int)$customers_id) : false);
      if (!is_string($stored)) {
        unset($_SESSION[self::CODES_KEY]);
        return false;
      }
      $_SESSION[self::CODES_KEY] = $stored;
      return true;
    }


    // the codes waiting in the session or false
    public static function codes($customers_id) {
      if (!isset($_SESSION[self::CODES_KEY]) || !is_string($_SESSION[self::CODES_KEY])) {
        return false;
      }
      $plain = CustomersAuthCrypto::decrypt($_SESSION[self::CODES_KEY], 'codes|'.(int)$customers_id);
      $codes = (is_string($plain) ? json_decode($plain, true) : null);
      return ((is_array($codes) && count($codes) > 0) ? $codes : false);
    }


    // a change ends the other sessions; an account row that is gone ends this one as well
    // $notice: the change is written, its notice goes out also when this session ends
    public static function end_other_sessions($customers_id, $json = false, $notice = '') {
      if (CustomersAuthSession::end_other_sessions($customers_id) !== false) {
        return;
      }
      CustomersAuthLock::release();
      if ($notice != '') {
        CustomersAuthNotify::send($customers_id, $notice);
      }
      if ($json === true) {
        CustomersAuthLogin::json(array('success' => false), 403);
      }
      CustomersAuthSession::end(false);
    }


    // marks the codes a page showed, its confirmation must name the same codes
    public static function codes_hash($codes) {
      return hash('sha256', implode("\n", (is_array($codes) ? $codes : array())));
    }


    // the message after a refused code of the app setup
    public static function totp_setup_error() {
      switch (CustomersAuthTotp::setup_error()) {
        case 'blocked':
          return CUSTOMERS_AUTH_ACCOUNT_ERROR_BLOCKED;
        case 'store':
          return CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_SAVE;
      }
      return CUSTOMERS_AUTH_ACCOUNT_ERROR_CODE;
    }


    // who asks for the strong protection: the text says it in the setup banner
    public static function duty_cause($customer) {
      if (!CustomersAuthPolicy::duty($customer)) {
        return '';
      }
      if (CustomersAuthPolicy::is_admin($customer)) {
        return 'admin';
      }
      return ((MODULE_CUSTOMERS_AUTH_STRONG_REQUIRED == 'true') ? 'shop' : 'group');
    }


    // reason why passkeys are not offered here, empty if they are
    public static function passkey_reason($admin) {
      if (strpos(HTTPS_SERVER, 'https://') !== 0 || ENABLE_SSL != true) {
        return CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNAVAILABLE_HTTPS;
      }
      if (!CustomersAuthPolicy::method_enabled('passkey', $admin)) {
        return CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNAVAILABLE_OFF;
      }
      if (!CustomersAuthPasskey::available($admin)) {
        return CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNAVAILABLE_OTHER;
      }
      if (!CustomersAuthPasskey::show_ui($admin)) {
        return sprintf(CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNAVAILABLE_HOST, encode_htmlspecialchars((string)parse_url(HTTPS_SERVER, PHP_URL_HOST), ENT_QUOTES));
      }
      return '';
    }


    // a passkey of the account in any domain or false; one of another domain counts for the level, so it can go here
    public static function passkey_find($customers_id, $passkey_id) {
      foreach (array_merge(CustomersAuthPasskey::listing($customers_id), CustomersAuthPasskey::listing_other($customers_id)) as $row) {
        if ((int)$row['passkey_id'] === (int)$passkey_id) {
          return $row;
        }
      }
      return false;
    }


    // a name from a form of the page arrives in its charset, the passkey table keeps UTF-8
    public static function passkey_name($value) {
      $name = trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', (is_string($value) ? $value : '')));
      if ($name !== '' && strtolower($_SESSION['language_charset']) != 'utf-8') {
        $name = encode_utf8($name, $_SESSION['language_charset'], true);
      }
      return $name;
    }


    // bytes like CustomersAuthPasskey::clean_name(), which cuts a longer name without a word
    public static function passkey_name_length($name) {
      return strlen($name);
    }


    // a stored name is UTF-8; outside UTF-8 its other characters go out as entities
    public static function name_html($name) {
      $html = htmlspecialchars((string)$name, ENT_QUOTES, 'UTF-8');
      if (strtolower($_SESSION['language_charset']) != 'utf-8') {
        $html = mb_encode_numericentity($html, array(0x80, 0x10FFFF, 0, 0x1FFFFF), 'UTF-8');
      }
      return $html;
    }


    // why the app cannot go: a passkey of another domain that would be left alone, or the required protection
    public static function totp_blocked_text($customer, $passkey_count, $passkey_count_all) {
      if (!CustomersAuthPolicy::duty($customer) && $passkey_count_all > $passkey_count) {
        return CUSTOMERS_AUTH_ACCOUNT_TOTP_REMOVE_BLOCKED_OTHER;
      }
      return CUSTOMERS_AUTH_ACCOUNT_TOTP_REMOVE_BLOCKED;
    }


    public static function passkey_blocked_text($customer, $account, $passkey_count, $passkey_count_all) {
      if (!empty($account['password_removed'])) {
        return CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_BLOCKED_PASSWORD;
      }
      // a passkey of another domain keeps the level strong: the page names it, removing that one first helps
      if (!CustomersAuthAccount::has_totp($account) && $passkey_count_all > $passkey_count) {
        return CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_BLOCKED_OTHER;
      }
      // without the passkey no way to sign in or to confirm would be left
      if (!CustomersAuthPolicy::keeps_ways($customer, $account, array('passkeys' => 0))) {
        return CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_BLOCKED_LOGIN;
      }
      return CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_BLOCKED_STRONG;
    }


    // the script reads the data attributes, the message element stays next to the button; $return goes with the
    // confirmation, so each page keeps its own target
    public static function passkey_button($mode, $label, $error, $name_field = '', $return = '') {
      $button = ' role="button" data-ca-passkey="'.$mode.'"'
              . ' data-ca-endpoint="'.htmlspecialchars(self::url(), ENT_QUOTES, 'UTF-8').'"'
              . ' data-ca-token="'.htmlspecialchars(CustomersAuthPasskey::endpoint_token($mode), ENT_QUOTES, 'UTF-8').'"'
              . ' data-ca-error="'.htmlspecialchars(CustomersAuthLogin::plain_text($error), ENT_QUOTES, 'UTF-8').'"';
      if ($name_field != '') {
        $button .= ' data-ca-name="'.$name_field.'"';
      }
      if ($return != '') {
        $button .= ' data-ca-return="'.htmlspecialchars($return, ENT_QUOTES, 'UTF-8').'"';
      }
      $button .= ' hidden="hidden" style="display:none"';
      $link = (($mode == 'register')
               ? CustomersAuthTemplate::link_button('#', 'button_continue.gif', 'button_customers_auth_passkey_create.gif', $label, $button)
               : CustomersAuthTemplate::link_button('#', 'button_continue.gif', 'button_customers_auth_passkey_confirm.gif', $label, $button));
      return $link.' <span data-ca-message="1" role="alert"></span>'
           . '<span data-ca-unsupported="1" hidden="hidden" style="display:none">'.CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNSUPPORTED.'</span>';
    }


    // an e-mail method may go off when the account keeps its ways with the other e-mail method alone
    public static function email_off_allowed($customer, $account, $method) {
      return CustomersAuthPolicy::keeps_ways($customer, $account, array('email' => CustomersAuthPolicy::email_login($customer, $account, $method)));
    }


    public static function json_error($text) {
      CustomersAuthLogin::json(array('success' => false, 'message' => CustomersAuthLogin::plain_text($text)));
    }


    // recovery session: the page shows the wizard only
    public static function recovery_mode() {
      return (isset($_SESSION[CustomersAuthSession::KEY]['mode']) && $_SESSION[CustomersAuthSession::KEY]['mode'] == 'recovery');
    }


    // the state of the recovery for this account or false (expired, missing or another account)
    public static function recovery_state($customers_id) {
      $state = CustomersAuthRecovery::state();
      if (!is_array($state) || !isset($state['customers_id']) || (int)$state['customers_id'] !== (int)$customers_id) {
        return false;
      }
      return $state;
    }


    // step 1 of the wizard: a new app or a new passkey waits in the session
    public static function recovery_step1($state) {
      return (!empty($state['totp']) || count($state['passkeys']) > 0);
    }


    // ends the session without destroy: the customer data goes, the id is renewed and the message waits in the new
    // session for the login page
    public static function recovery_end($text, $type, $redirect = true) {
      global $messageStack;

      if (isset($_SESSION['cart']) && is_object($_SESSION['cart'])) {
        $_SESSION['cart']->reset();
      }
      if (defined('MODULE_WISHLIST_SYSTEM_STATUS') && MODULE_WISHLIST_SYSTEM_STATUS == 'true' && isset($_SESSION['wishlist']) && is_object($_SESSION['wishlist'])) {
        $_SESSION['wishlist']->reset();
      }
      xtc_session_reset();
      $messageStack->add_session('login', $text, $type);
      xtc_session_recreate();

      if ($redirect === true) {
        xtc_redirect(xtc_href_link(CustomersAuthSession::login_page(), '', 'SSL'));
      }
    }


    // the message after a failed finish() of the wizard; a change by another session ends this one
    public static function finish_error($customers_id) {
      switch (CustomersAuthRecovery::last_error()) {
        case 'state':
          self::recovery_end(CUSTOMERS_AUTH_ACCOUNT_WIZARD_EXPIRED, 'error');
          break;
        case 'customer':
        case 'session':
          CustomersAuthSession::end(false);
          break;
        case 'lock':
          return CUSTOMERS_AUTH_ACCOUNT_ERROR_BUSY;
        case 'method':
          // the shop may have switched the new method off while the recovery was open
          return CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_METHOD_OFF;
        case 'ways':
          // without a way to sign in afterwards the page names what helps: a new password where the recovery may set one
          return (CustomersAuthRecovery::password_allowed($customers_id) ? CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_WAYS_PASSWORD : CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_WAYS);
        case 'passkey':
        case 'totp':
          return CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_RESTART;
      }
      return CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_FINISH;
    }


    // the regular account of this session; the other pages of the account leave guests to the shop
    private static function regular() {
      return (CustomersAuthSession::active()
              && isset($_SESSION['customer_id'], $_SESSION['account_type'])
              && $_SESSION['account_type'] == '0'
              );
    }


    // account_edit.php: a fresh confirmation replaces the current password for a new address
    public static function email_change_fresh() {
      return (self::regular() && CustomersAuthSession::fresh());
    }


    // account_edit.php and account_password.php: false adds the message what the account has to do first
    public static function change_allowed($stack, $text, $return) {
      global $messageStack;

      $note = self::change_note($text, $return);
      if ($note == '') {
        return true;
      }
      $messageStack->add($stack, $note);
      return false;
    }


    // an account with the strong level changes the address or the password only after a fresh confirmation, one without
    // a password sets a password first; an empty string when the current password is enough
    public static function change_note($text, $return) {
      if (!self::regular() || CustomersAuthSession::fresh()) {
        return '';
      }
      try {
        $customers_id = (int)$_SESSION['customer_id'];
        $customer = CustomersAuthPolicy::customer($customers_id);
        if (!is_array($customer)) {
          return '';
        }
        $account = CustomersAuthAccount::get($customers_id);
        if (CustomersAuthPolicy::required_level($customer, $account) == 'strong') {
          return sprintf($text, self::url('action=confirm&return='.self::return_key($return)));
        }
      } catch (RuntimeException $e) {
        return CUSTOMERS_AUTH_ACCOUNT_ERROR_READ;
      }
      return (!empty($account['password_removed']) ? CUSTOMERS_AUTH_ACCOUNT_PASSWORD_REMOVED_MENU : '');
    }


    // account_password.php: the lock holds until the end of the request, so the support and the recovery write before
    // or after the new password; a change by them since the start of the request has ended this session
    public static function password_change_allowed() {
      global $messageStack;

      if (!self::regular()) {
        return true;
      }
      if (!self::change_allowed('account_password', CUSTOMERS_AUTH_CONFIRM_REQUIRED_PASSWORD, 'password')) {
        return false;
      }
      if (!CustomersAuthLock::account((int)$_SESSION['customer_id'])) {
        $messageStack->add('account_password', CUSTOMERS_AUTH_ACCOUNT_ERROR_BUSY);
        return false;
      }
      try {
        $customer = CustomersAuthPolicy::customer((int)$_SESSION['customer_id']);
      } catch (RuntimeException $e) {
        CustomersAuthLock::release();
        $messageStack->add('account_password', CUSTOMERS_AUTH_ACCOUNT_ERROR_READ);
        return false;
      }
      if (!is_array($customer) || (int)$_SESSION['customer_time'] !== (int)$customer['customers_password_time']) {
        CustomersAuthLock::release();
        CustomersAuthSession::end(false);
      }
      return true;
    }


    // account_password.php: the owner learns of the new password; the mail goes out after the lock
    public static function password_changed() {
      if (self::regular()) {
        CustomersAuthLock::release();
        CustomersAuthNotify::send((int)$_SESSION['customer_id'], 'password_changed');
      }
    }


    // account_password.php asks for the current password; an account without one sets a new one on this page
    public static function password_removed_redirect() {
      if (!self::regular()) {
        return;
      }
      try {
        $account = CustomersAuthAccount::get((int)$_SESSION['customer_id']);
      } catch (RuntimeException $e) {
        return;
      }
      if (!empty($account['password_removed'])) {
        xtc_redirect(self::url('action=password'));
      }
    }
  }
