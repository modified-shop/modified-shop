<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // the steps of the password login in login.php and the options of the login forms; nothing happens while the
  // function is off
  class CustomersAuthLogin {

    // the password attempt of this request: '' none, 'reserved' counted until it succeeds, 'paused' or 'off'
    private static $attempt = '';

    // the ways form() offers: passkey button, its marker and script, email link; see missing_options()
    private static $ways = array();


    // before the password check; false makes the login fail with the general error, which covers a password that is
    // switched off and a pause of the account or the IP, so the answer reveals nothing
    public static function password_allowed($customer) {
      self::$attempt = '';
      if (!CustomersAuthSession::active()) {
        return true;
      }

      if (!CustomersAuthPolicy::method_enabled('password', CustomersAuthPolicy::is_admin($customer))) {
        self::$attempt = 'off';
        return false;
      }

      if (CustomersAuthLimit::ip_blocked()
          || !CustomersAuthLimit::reserve('password', 'account', (int)$customer['customers_id'], CustomersAuthLimit::PASSWORD_MAX, CustomersAuthLimit::PASSWORD_WINDOW, CustomersAuthLimit::PASSWORD_PAUSE)
          )
      {
        self::$attempt = 'paused';
        return false;
      }

      self::$attempt = 'reserved';
      return true;
    }


    // after a failed login: $customer is null for an unknown address; $password_right is true when only the captcha failed
    public static function failed($customer, $password_right) {
      $attempt = self::$attempt;
      self::$attempt = '';
      // a password that is switched off counts nothing
      if (!CustomersAuthSession::active() || $attempt == 'off') {
        return;
      }

      CustomersAuthLimit::fail('login', 'ip', xtc_get_ip_address(), CustomersAuthLimit::IP_MAX, CustomersAuthLimit::IP_WINDOW, CustomersAuthLimit::IP_PAUSE);

      if ($attempt == 'reserved') {
        // the reserved attempt stays a failure, a right password with a wrong captcha is no guess
        if ($password_right === true) {
          CustomersAuthLimit::reset('password', 'account', (int)$customer['customers_id']);
        }
      } elseif (is_array($customer) && $attempt != 'paused' && $password_right !== true) {
        // an error a hook of login_check_data raised before the reservation
        CustomersAuthLimit::fail('password', 'account', (int)$customer['customers_id'], CustomersAuthLimit::PASSWORD_MAX, CustomersAuthLimit::PASSWORD_WINDOW, CustomersAuthLimit::PASSWORD_PAUSE);
      }
    }


    // the right password of a login that waits for the confirmation of the address: the attempt was no guess.
    // An account with a strong method gets no new address after the password alone, see may_correct_address()
    public static function verify_pending($customer) {
      global $messageStack;

      self::$attempt = '';
      if (!CustomersAuthSession::active()) {
        return;
      }
      CustomersAuthLimit::reset('password', 'account', (int)$customer['customers_id']);
      if (!self::may_correct_address((int)$customer['customers_id'])) {
        $messageStack->add('login', CUSTOMERS_AUTH_LOGIN_EMAIL_CORRECT_STRONG);
      }
    }


    // create_account.php corrects the address of a waiting login after the password alone; an account with a strong
    // method would change its address without the second factor. A failed read counts as strong
    public static function may_correct_address($customers_id) {
      if (!CustomersAuthSession::active()) {
        return true;
      }
      try {
        return !CustomersAuthPolicy::has_strong_method(CustomersAuthAccount::get((int)$customers_id));
      } catch (RuntimeException $e) {
        return false;
      }
    }


    // password and captcha are right, login_customer.php follows. An account with a strong method waits for the second
    // factor on login_auth.php under a new session id; without one no login takes place
    public static function before_session($customer) {
      global $messageStack;

      self::$attempt = '';
      if (!CustomersAuthSession::active()) {
        return;
      }
      CustomersAuthLimit::reset('password', 'account', (int)$customer['customers_id']);

      try {
        $account = CustomersAuthAccount::get((int)$customer['customers_id']);
        $second_factor = (CustomersAuthPolicy::has_strong_method($account) && CustomersAuthPolicy::required_level($customer, $account) == 'strong');
      } catch (RuntimeException $e) {
        // without the state of the account the login cannot know what it needs
        $messageStack->add_session('login', TEXT_LOGIN_ERROR);
        xtc_redirect(xtc_href_link(CustomersAuthSession::login_page(), '', 'SSL'));
      }

      if ($second_factor) {
        if (xtc_session_renew() !== true) {
          $messageStack->add_session('login', xtc_session_renew_error());
          xtc_redirect(xtc_href_link(CustomersAuthSession::login_page(), '', 'SSL'));
        }
        CustomersAuthSession::set_pending((int)$customer['customers_id'], $customer['customers_password_time'], 'password');
        xtc_redirect(xtc_href_link(FILENAME_LOGIN_AUTH, '', 'SSL'));
      }

      CustomersAuthSession::clear_pending();
      CustomersAuthSession::mark_login((int)$customer['customers_id'], 'basic', 'password');
    }


    // login_customer.php comes back only when the session id could not be renewed: no login took place
    public static function not_signed_in() {
      if (CustomersAuthSession::active()) {
        CustomersAuthSession::clear();
      }
    }


    // the passkey button with autofill in the email field and the link to the email login, for the form of login.php
    // and the offline form of login_shop.php; returns the options page of the fallback with every way, or ''
    public static function form($smarty) {
      global $session_started;

      self::$ways = array();
      if (!CustomersAuthSession::active() || $session_started == false) {
        return '';
      }

      $token = '';
      if (CustomersAuthPasskey::show_ui(false) || CustomersAuthPasskey::show_ui(true)) {
        $token = (string)CustomersAuthPasskey::endpoint_token('login');
      }
      $email = (CustomersAuthEmailLogin::available(false) || CustomersAuthEmailLogin::available(true));
      // the way back for an account without access, the page tells nothing about the account
      $recovery = self::recovery_by_mail();

      $page = CustomersAuthTemplate::page('login_options');
      if ($page == '' || ($token === '' && !$email && !$recovery)) {
        return '';
      }

      $options = new Smarty();
      $options->caching = 0;

      if ($token !== '') {
        self::$ways['button'] = CustomersAuthTemplate::link_button('#', 'button_login.gif', 'button_customers_auth_passkey_login.gif', CUSTOMERS_AUTH_BUTTON_PASSKEY, self::passkey_attributes($token));
        self::$ways['marker'] = 'data-ca-token="'.htmlspecialchars($token, ENT_QUOTES, 'UTF-8').'"';
        self::$ways['script'] = DIR_WS_BASE.DIR_WS_EXTERNAL.'customers_auth/javascript/customers_auth_passkey.js';
        $options->assign('T_BUTTON', self::$ways['button']);
        $options->assign('SCRIPT_PASSKEY', self::$ways['script']);

        // the browser offers the passkeys of the shop in the email field
        $smarty->assign('INPUT_MAIL', xtc_draw_input_field('email_address', '', 'autocomplete="username webauthn"'));
      }

      if ($email) {
        self::$ways['link'] = xtc_href_link(FILENAME_LOGIN_AUTH, 'action=email', 'SSL');
        $options->assign('LINK_EMAIL', self::$ways['link']);
        $options->assign('T_EMAIL', CUSTOMERS_AUTH_LOGIN_EMAIL_OPTION);
      }

      if ($recovery) {
        self::$ways['recovery'] = xtc_href_link(FILENAME_LOGIN_AUTH, 'action=recovery', 'SSL');
        $options->assign('LINK_RECOVERY', self::$ways['recovery']);
        $options->assign('T_RECOVERY', CUSTOMERS_AUTH_LOGIN_RECOVERY_OPTION);
      }

      // a template with this page shows the passkey button in the column of the login button
      $buttons = CustomersAuthTemplate::page('login_buttons');
      if ($buttons != '' && $token !== '') {
        $options->assign('T_OR', CUSTOMERS_AUTH_LOGIN_OR);
        $smarty->assign('MODULE_login_buttons', $options->fetch($buttons));
        // the button is there, the options page would show it and load its script once more
        $options->assign('T_BUTTON', '');
        $options->assign('SCRIPT_PASSKEY', '');
      }

      $smarty->assign('MODULE_login_options', $options->fetch($page));
      return self::missing_options('');
    }


    // a login page whose template lacks a way that is switched on (an older or own module/login.html) gets it above
    // its content, so every way stays in reach, also without the password
    public static function add_options($main_content) {
      return self::missing_options($main_content).$main_content;
    }


    // the offline login page is a whole document: the missing ways follow its login form, else end the body
    public static function add_options_page($page) {
      $missing = self::missing_options($page);
      if ($missing == '') {
        return $page;
      }
      $missing = '<div style="clear:both;">'.$missing.'</div>';

      $form = stripos($page, '<form id="login"');
      $end = (($form !== false) ? stripos($page, '</form>', $form) : false);
      if ($end !== false) {
        $end += strlen('</form>');
      } else {
        $end = strripos($page, '</body>');
        if ($end === false) {
          return $page.$missing;
        }
      }
      return substr($page, 0, $end).$missing.substr($page, $end);
    }


    // the options page of the fallback with each way form() offers that $content does not show yet, or ''; the script
    // comes once per page, also for a button the template shows without it
    private static function missing_options($content) {
      if (count(self::$ways) == 0) {
        return '';
      }

      $options = new Smarty();
      $options->caching = 0;
      $missing = false;

      if (isset(self::$ways['button'])) {
        if (strpos($content, self::$ways['marker']) === false) {
          $options->assign('T_BUTTON', self::$ways['button']);
          $missing = true;
        }
        if (strpos($content, self::$ways['script']) === false) {
          $options->assign('SCRIPT_PASSKEY', self::$ways['script']);
          $missing = true;
        }
      }

      if (isset(self::$ways['link']) && strpos($content, self::$ways['link']) === false) {
        $options->assign('LINK_EMAIL', self::$ways['link']);
        $options->assign('T_EMAIL', CUSTOMERS_AUTH_LOGIN_EMAIL_OPTION);
        $missing = true;
      }

      if (isset(self::$ways['recovery']) && strpos($content, self::$ways['recovery']) === false) {
        $options->assign('LINK_RECOVERY', self::$ways['recovery']);
        $options->assign('T_RECOVERY', CUSTOMERS_AUTH_LOGIN_RECOVERY_OPTION);
        $missing = true;
      }

      return ($missing ? $options->fetch(DIR_FS_EXTERNAL.'customers_auth/templates/login_options.html') : '');
    }


    // the attributes customers_auth_passkey.js reads from a passkey button of the login; they start with a space
    // $factor: the button of the second factor, its endpoint takes only a passkey of the pending account
    public static function passkey_attributes($token, $factor = false) {
      return ' role="button" data-ca-passkey="login"'
             .' data-ca-endpoint="'.htmlspecialchars(xtc_href_link(FILENAME_LOGIN_AUTH, ($factor ? 'factor=1' : ''), 'SSL', false), ENT_QUOTES, 'UTF-8').'"'
             .' data-ca-token="'.htmlspecialchars((string)$token, ENT_QUOTES, 'UTF-8').'"'
             .' data-ca-error="'.htmlspecialchars(self::plain_text(CUSTOMERS_AUTH_LOGIN_ERROR_PASSKEY), ENT_QUOTES, 'UTF-8').'"'
             .' hidden="hidden" style="display:none"';
    }


    // language constants hold HTML entities, JSON and data attributes need plain text
    public static function plain_text($text) {
      return html_entity_decode((string)$text, ENT_QUOTES, 'UTF-8');
    }


    // answer of the passkey endpoints of login_auth.php, nothing else is sent
    public static function json($data, $status = 200) {
      if ($status != 200) {
        http_response_code($status);
      }
      header('Content-Type: application/json; charset=utf-8');
      header('Cache-Control: no-store');
      echo json_encode($data);
      exit;
    }


    // $before is the row read before the proof was used up; another password version or address means a change in the meantime
    public static function unchanged($customer, $before) {
      return (is_array($customer)
              && is_array($before)
              && (int)$customer['customers_id'] === (int)$before['customers_id']
              && (int)$customer['customers_password_time'] === (int)$before['customers_password_time']
              && (string)$customer['customers_email_address'] === (string)$before['customers_email_address']
              );
    }


    // the regular account behind a proof, false when there is none or it cannot be read
    public static function customer($customers_id) {
      $customer_query = xtc_db_query("SELECT *
                                        FROM ".TABLE_CUSTOMERS."
                                       WHERE customers_id = '".(int)$customers_id."'
                                         AND account_type = '0'");
      $customer = xtc_db_fetch_array($customer_query);
      return (is_array($customer) ? $customer : false);
    }


    // a regular account that may sign in with a passkey now; a passkey checks nothing of login.php, so the same gate
    // for an unconfirmed address applies here
    public static function passkey_account($customers_id) {
      $customer = self::customer($customers_id);
      if (!is_array($customer)
          || !CustomersAuthPolicy::method_enabled('passkey', CustomersAuthPolicy::is_admin($customer))
          )
      {
        return false;
      }
      if (defined('ACCOUNT_EMAIL_VERIFY')
          && ACCOUNT_EMAIL_VERIFY == 'required'
          && SEND_EMAILS == 'true'
          && empty($customer['customers_email_verified'])
          && !empty($customer['customers_email_verify_key'])
          )
      {
        return false;
      }
      return $customer;
    }


    // the offline shop shows the pages alone, without header and boxes
    public static function offline() {
      static $offline = null;
      if ($offline === null) {
        require_once (DIR_FS_INC.'xtc_get_shop_conf.inc.php');
        $offline = (get_shop_offline_status() === true);
      }
      return $offline;
    }


    // the page with the login form: the offline shop has it in login_admin.php, login.php only leads to the offline page
    public static function login_link($parameters = '') {
      return xtc_href_link((self::offline() ? 'login_admin.php' : FILENAME_LOGIN), $parameters, 'SSL');
    }


    // ma***@ex***.de: the confirmation page of a link shows which account it signs in
    public static function mask_address($customers_id) {
      $customer = self::customer($customers_id);
      $address = (is_array($customer) ? trim((string)$customer['customers_email_address']) : '');
      $at = strrpos($address, '@');
      if ($at === false || $at < 1) {
        return '';
      }
      $domain = substr($address, $at + 1);
      $dot = strrpos($domain, '.');
      $name = ($dot === false ? $domain : substr($domain, 0, $dot));
      $tld = ($dot === false ? '' : substr($domain, $dot));
      return htmlspecialchars(mb_substr(substr($address, 0, $at), 0, 2, 'UTF-8').'***@'.mb_substr($name, 0, 2, 'UTF-8').'***'.$tld, ENT_QUOTES, 'UTF-8');
    }


    // login_customer.php goes to the last page but one of the history. The pages of the sign-in are not in it, so the
    // last page gets a stand-in behind it; a login.php at the end is no page to go back to.
    public static function back_to_last_page() {
      $history = array();
      if (isset($_SESSION['tracking']['pageview_history']) && is_array($_SESSION['tracking']['pageview_history'])) {
        $history = array_values($_SESSION['tracking']['pageview_history']);
      }
      while (count($history) > 0 && basename((string)parse_url((string)end($history), PHP_URL_PATH)) == FILENAME_LOGIN) {
        array_pop($history);
      }
      $history[] = FILENAME_LOGIN_AUTH;
      $_SESSION['tracking']['pageview_history'] = $history;
    }


    // true while the shop is offline for the account, by the rules of get_shop_offline_status(): its recovery session
    // could reach no page; a failed read gives false, the next step reads the account again
    public static function offline_for($customers_id) {
      if (!function_exists('get_shop_configuration')) {
        require_once(DIR_FS_INC.'xtc_get_shop_conf.inc.php');
      }
      $configuration = get_shop_configuration();
      if (!isset($configuration['SHOP_OFFLINE']) || $configuration['SHOP_OFFLINE'] != 'checked') {
        return false;
      }
      try {
        $customer = CustomersAuthPolicy::customer((int)$customers_id);
      } catch (RuntimeException $e) {
        return false;
      }
      if (!is_array($customer) || (string)$customer['customers_status'] === '0') {
        return false;
      }
      $groups = (isset($configuration['SHOP_OFFLINE_ALLOWED_CUSTOMERS_GROUPS']) ? trim((string)$configuration['SHOP_OFFLINE_ALLOWED_CUSTOMERS_GROUPS']) : '');
      if ($groups != '' && strpos($groups, 'c_'.$customer['customers_status'].'_group') !== false) {
        return false;
      }
      $emails = (isset($configuration['SHOP_OFFLINE_ALLOWED_CUSTOMERS_EMAILS']) ? preg_replace("'[\r\n\s]+'", '', (string)$configuration['SHOP_OFFLINE_ALLOWED_CUSTOMERS_EMAILS']) : '');
      return !($emails != '' && in_array((string)$customer['customers_email_address'], explode(',', $emails), true));
    }


    // the recovery with the proof by e-mail needs the mails of the shop and the key of the module for the code
    public static function recovery_by_mail() {
      return (defined('SEND_EMAILS') && SEND_EMAILS == 'true' && CustomersAuthEmailLogin::code_ready());
    }


    // password_double_opt.php: while the support recovers the account no reset link goes out and none sets a password;
    // a failed read blocks as well. '' lets the reset go on, else 'support' or 'error'
    public static function reset_blocked($customers_id) {
      if (!CustomersAuthSession::active()) {
        return '';
      }
      try {
        $account = CustomersAuthAccount::get((int)$customers_id);
      } catch (RuntimeException $e) {
        return 'error';
      }
      return (empty($account['state']) ? '' : 'support');
    }


    // password_double_opt.php after the new password: the account has a known password again, the owner learns of it
    public static function password_reset($customer) {
      if (!CustomersAuthSession::active() || !is_array($customer) || (string)$customer['account_type'] !== '0') {
        return;
      }
      try {
        $account = CustomersAuthAccount::get((int)$customer['customers_id']);
        if (!empty($account['password_removed'])) {
          CustomersAuthAccount::update((int)$customer['customers_id'], array('password_removed' => 0));
        }
      } catch (RuntimeException $e) {
        // the mark stays, the security page offers to set the password
      }
      CustomersAuthNotify::send((int)$customer['customers_id'], 'password_reset');
    }


    // after a recovery code or the support link login_customer.php leads to the security page of the account
    public static function to_account_security() {
      $_SESSION['tracking']['pageview_history'] = array(FILENAME_ACCOUNT_SECURITY, FILENAME_LOGIN_AUTH);
    }


    // the content of a page of login_auth.php alone, in the layout of module/offline/login_shop.html, template file first
    public static function display_alone($smarty, $main_content) {
      $heading = (method_exists($smarty, 'getTemplateVars') ? $smarty->getTemplateVars('HEADING') : $smarty->get_template_vars('HEADING'));

      $smarty->assign('charset', $_SESSION['language_charset']);
      $smarty->assign('language', $_SESSION['language']);
      $smarty->assign('PAGE_TITLE', strip_tags(self::plain_text($heading)));
      $smarty->assign('main_content', $main_content);
      $smarty->caching = 0;

      // without header.php the page needs its own frame protection
      header('X-Frame-Options: SAMEORIGIN');

      $file = DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/module/offline/customers_auth_login.html';
      if (!is_file($file)) {
        $file = DIR_FS_EXTERNAL.'customers_auth/templates/offline/customers_auth_login.html';
      }
      $smarty->display($file);
    }

  }
