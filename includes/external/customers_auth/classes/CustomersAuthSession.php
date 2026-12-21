<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // login state of the module in $_SESSION['customers_auth']
  class CustomersAuthSession {

    const KEY = 'customers_auth';
    const PENDING_LIFETIME = 300;
    const FRESH_LIFETIME = 300;
    // the recovery session lasts 30 minutes
    const RECOVERY_LIFETIME = 1800;


    public static function active() {
      return (defined('MODULE_CUSTOMERS_AUTH_STATUS') && MODULE_CUSTOMERS_AUTH_STATUS == 'true');
    }


    // $level is 'basic' or 'strong', $method names the way of the login
    // the method 'recovery' opens the recovery session: it never has the strong level
    public static function mark_login($customers_id, $level, $method) {
      // a sign-in with a passkey, a second factor or a recovery code counts as a confirmation for FRESH_LIFETIME.
      // The password alone, the registration and an e-mail alone do not: a session taken over right after the
      // sign-in must not change the security settings or the address
      $fresh = in_array($method, array('passkey', 'password_totp', 'email_totp', 'password_recovery', 'email_recovery'), true);
      $strong = ($level == 'strong' && $method != 'recovery');
      $_SESSION[self::KEY] = array(
        'customers_id' => (int)$customers_id,
        'level' => ($strong ? 'strong' : 'basic'),
        'method' => (string)$method,
        'login_time' => time(),
        'fresh' => ($fresh ? time() : 0),
        'fresh_strong' => (($fresh && $strong) ? 1 : 0),
        'confirmed' => 0,
      );
      if ($strong) {
        CustomersAuthRecovery::reconcile($customers_id);
      }
      if ($method == 'recovery') {
        $state = CustomersAuthRecovery::state();
        $_SESSION[self::KEY]['mode'] = 'recovery';
        $_SESSION[self::KEY]['recovery_proof'] = (is_array($state) ? (string)$state['proof'] : '');
      }
    }


    // true in the recovery session, which gives no normal access to the account
    public static function recovery() {
      return (isset($_SESSION[self::KEY]['mode']) && $_SESSION[self::KEY]['mode'] == 'recovery');
    }


    // a login that went past the hooks of the module has no marker
    public static function marked() {
      return (isset($_SESSION['customer_id'])
              && isset($_SESSION[self::KEY]['customers_id'])
              && (int)$_SESSION[self::KEY]['customers_id'] === (int)$_SESSION['customer_id']
              && (int)$_SESSION[self::KEY]['customers_id'] > 0
              );
    }


    public static function clear() {
      unset($_SESSION[self::KEY]);
    }


    // partial login after the password, until the second factor is given; valid for 5 minutes
    public static function set_pending($customers_id, $password_time, $proof) {
      $_SESSION['customers_auth_pending'] = array(
        'customers_id' => (int)$customers_id,
        'password_time' => (int)$password_time,
        'proof' => (string)$proof,
        'started' => time(),
      );
    }


    public static function pending() {
      if (!isset($_SESSION['customers_auth_pending']) || !is_array($_SESSION['customers_auth_pending'])) {
        return false;
      }
      $pending = $_SESSION['customers_auth_pending'];
      $age = (isset($pending['started']) ? time() - (int)$pending['started'] : self::PENDING_LIFETIME + 1);
      if ($age < 0 || $age > self::PENDING_LIFETIME) {
        self::clear_pending();
        return false;
      }
      return $pending;
    }


    public static function clear_pending() {
      unset($_SESSION['customers_auth_pending']);
    }


    // xtc_session_renew() needs the session lock for a new id; checked before a proof is used up, so a login that
    // cannot take place leaves link, code and passkey as they are
    public static function renewable() {
      global $http_domain, $https_domain, $modified_session_handler;

      if ($http_domain != $https_domain) {
        return true;
      }
      if (session_status() !== PHP_SESSION_ACTIVE) {
        return false;
      }
      if (STORE_SESSIONS == 'mysql' && (!is_object($modified_session_handler) || $modified_session_handler->holds_lock() !== true)) {
        return false;
      }
      return true;
    }


    // fresh confirmation for security changes; $strong is true after password plus TOTP and after a passkey
    // $confirmed is false where a new method keeps the session fresh: only a proof of its own may remove a method
    public static function set_fresh($strong = false, $confirmed = true) {
      // the recovery session is never a fresh confirmation
      if (self::recovery()) {
        return;
      }
      if (isset($_SESSION[self::KEY]) && is_array($_SESSION[self::KEY])) {
        $_SESSION[self::KEY]['fresh'] = time();
        $_SESSION[self::KEY]['fresh_strong'] = (($strong === true) ? 1 : 0);
        $_SESSION[self::KEY]['confirmed'] = (($confirmed === true) ? 1 : 0);
      }
    }


    // a new method makes the session strong without a proof of its own: the time of the last proof stays
    public static function keep_fresh_strong() {
      if (self::fresh()) {
        $_SESSION[self::KEY]['fresh_strong'] = 1;
        $_SESSION[self::KEY]['confirmed'] = 0;
      }
    }


    public static function fresh() {
      if (self::recovery()) {
        return false;
      }
      if (!isset($_SESSION[self::KEY]['fresh']) || (int)$_SESSION[self::KEY]['fresh'] < 1) {
        return false;
      }
      $age = time() - (int)$_SESSION[self::KEY]['fresh'];
      return ($age >= 0 && $age <= self::FRESH_LIFETIME);
    }


    // a fresh confirmation that met the strong level
    public static function fresh_strong() {
      return (self::fresh() && !empty($_SESSION[self::KEY]['fresh_strong']));
    }


    // a fresh proof given for a change, not only the sign-in or a new method
    public static function confirmed() {
      return (self::fresh() && !empty($_SESSION[self::KEY]['confirmed']));
    }


    // a removal uses the proof up, the next one asks again
    public static function use_confirmation() {
      if (isset($_SESSION[self::KEY]) && is_array($_SESSION[self::KEY])) {
        $_SESSION[self::KEY]['confirmed'] = 0;
      }
    }


    public static function set_level($level) {
      if (isset($_SESSION[self::KEY]) && is_array($_SESSION[self::KEY])) {
        $_SESSION[self::KEY]['level'] = (($level == 'strong') ? 'strong' : 'basic');
      }
    }


    // all other sessions end at their next request, a pending address change and a reset link end with them, they may
    // come from one of those sessions; the current one takes the new value; false without the account
    public static function end_other_sessions($customers_id) {
      if (!function_exists('xtc_password_time_update')) {
        require_once(DIR_FS_INC.'xtc_password_time_update.inc.php');
      }
      $version = xtc_password_time_update($customers_id, array(
        'customers_email_address_new' => '',
        'customers_email_request_key' => '',
        'customers_email_request_time' => 'null',
        'password_request_key' => '',
        'password_request_time' => 'null',
      ));
      if ($version !== false && isset($_SESSION['customer_id']) && (int)$_SESSION['customer_id'] === (int)$customers_id) {
        $_SESSION['customer_time'] = $version;
      }
      return $version;
    }


    // the page with the login form for a visitor who is not signed in. While the shop is offline login.php
    // only leads to the offline page, the form is in login_admin.php
    public static function login_page() {
      $login = (defined('FILENAME_LOGIN') ? FILENAME_LOGIN : 'login.php');
      if (!function_exists('get_shop_configuration')) {
        require_once(DIR_FS_INC.'xtc_get_shop_conf.inc.php');
      }
      $configuration = get_shop_configuration();
      if (!isset($configuration['SHOP_OFFLINE']) || $configuration['SHOP_OFFLINE'] != 'checked') {
        return $login;
      }
      // the offline shop may stay open for the group of the guests
      $groups = (isset($configuration['SHOP_OFFLINE_ALLOWED_CUSTOMERS_GROUPS']) ? (string)$configuration['SHOP_OFFLINE_ALLOWED_CUSTOMERS_GROUPS'] : '');
      if (defined('DEFAULT_CUSTOMERS_STATUS_ID_GUEST') && strpos($groups, 'c_'.DEFAULT_CUSTOMERS_STATUS_ID_GUEST.'_group') !== false) {
        return $login;
      }
      return 'login_admin.php';
    }


    // ends the session the way write_customers_status.php does after a password change
    public static function end($admin_area) {
      xtc_session_destroy();
      if ($admin_area === true) {
        xtc_redirect(xtc_catalog_href_link(self::login_page(), 'action=relogin', 'SSL'));
      }
      // a page that opens a link from a mail opens again, in the new session
      if (!empty($GLOBALS['relogin_same_page']) && $_SERVER['REQUEST_METHOD'] == 'GET') {
        xtc_redirect(((isset($GLOBALS['request_type']) && $GLOBALS['request_type'] == 'SSL') ? HTTPS_SERVER : HTTP_SERVER).$_SERVER['REQUEST_URI']);
      }
      xtc_redirect(xtc_href_link(self::login_page(), 'action=relogin', 'SSL'));
    }


    // runs on every request of a logged in customer, in the shop and in the admin
    public static function check($admin_area) {
      global $PHP_SELF;

      if (!isset($_SESSION['customer_id'])) {
        return;
      }
      // the logoff must stay possible
      if ($admin_area !== true && isset($PHP_SELF) && basename($PHP_SELF) == FILENAME_LOGOFF) {
        // cart_actions.php would run an action of the address before the logoff; state() also knows a duty not stored yet
        if (isset($_GET['action']) && (self::recovery() || self::state() != 'ok')) {
          xtc_redirect(xtc_href_link(FILENAME_LOGOFF, '', 'SSL'));
        }
        return;
      }
      if (!self::active()) {
        // the recovery session has no sign-in behind it, without the module it would be a regular one
        if (self::recovery()) {
          self::end($admin_area);
        }
        return;
      }

      switch (self::state()) {
        case 'end':
          self::end($admin_area);
          break;
        case 'recovery':
          // the offline page sends the account page away too, which leaves the recovery no page: it ends
          if ($admin_area !== true && self::shop_offline()) {
            self::end($admin_area);
          }
          self::restrict_recovery($admin_area);
          break;
        case 'setup':
          // while the shop is offline for the session its offline page takes over, the duty waits for the end
          if ($admin_area !== true && self::shop_offline()) {
            // cart_actions.php would run an action of the address before the offline page, the duty still allows none
            if (isset($_GET['action'])) {
              xtc_redirect(xtc_href_link(FILENAME_DEFAULT));
            }
            break;
          }
          self::restrict_setup($admin_area);
          break;
      }
    }


    // the decision of 25_shopoffline.php for this session
    private static function shop_offline() {
      if (!function_exists('get_shop_offline_status')) {
        require_once(DIR_FS_INC.'xtc_get_shop_conf.inc.php');
      }
      return (get_shop_offline_status() === true);
    }


    // the decision of check() without its answer: 'ok', 'end', 'recovery' or 'setup'; it only stores the mode
    // reads at most the customer and the account row, the passkey count only when the decision needs it
    // a failed read ends the session, it never lets it pass
    public static function state() {
      if (!self::active() || !isset($_SESSION['customer_id'])) {
        return 'ok';
      }
      try {
        return self::decide_state();
      } catch (Throwable $e) {
        return 'end';
      }
    }


    private static function decide_state() {
      $type = self::account_type();
      // a failed read ends the session like the other reads of the check
      if ($type === false) {
        return 'end';
      }
      // guest accounts have no login
      if ($type != '0') {
        return 'ok';
      }
      if (!self::marked()) {
        return 'end';
      }
      // the recovery mode is never replaced by setup or normal
      if (self::recovery()) {
        return ((time() - (int)$_SESSION[self::KEY]['login_time'] > self::RECOVERY_LIFETIME) ? 'end' : 'recovery');
      }

      $customers_id = (int)$_SESSION['customer_id'];
      $customer = CustomersAuthPolicy::customer($customers_id);
      if (!is_array($customer)) {
        return 'ok';
      }
      $account = CustomersAuthAccount::get($customers_id);
      // while the support holds the account only its recovery session runs, see above
      if (!empty($account['state'])) {
        return 'end';
      }
      $required = CustomersAuthPolicy::required_level($customer, $account);
      $level = (($_SESSION[self::KEY]['level'] == 'strong') ? 'strong' : 'basic');
      $mode = ((isset($_SESSION[self::KEY]['mode']) && $_SESSION[self::KEY]['mode'] == 'setup') ? 'setup' : 'normal');

      $has_strong = false;
      if ($required == 'strong' && ($level != 'strong' || $mode == 'setup')) {
        $has_strong = CustomersAuthPolicy::has_strong_method($account);
      }

      $decision = self::decide($required, $level, $has_strong, $account['recovery_confirmed'], $mode);
      if ($decision['end'] === true) {
        return 'end';
      }
      // a setup needs a strong method the account page can set up; without one the duty waits
      if ($decision['mode'] == 'setup' && $level != 'strong' && !CustomersAuthPolicy::can_enroll(CustomersAuthPolicy::is_admin($customer))) {
        $decision['mode'] = 'normal';
      }
      if ($decision['mode'] != $mode) {
        $_SESSION[self::KEY]['mode'] = $decision['mode'];
      }
      return (($decision['mode'] == 'setup') ? 'setup' : 'ok');
    }


    // for admin calls that cannot show a page: true when check() lets the session pass and the lock is not set
    public static function admin_allowed() {
      return (self::state() == 'ok' && !self::admin_locked_now());
    }


    // the type of the session, read from the database when the session lacks it, so the check never falls out; false when the read fails
    private static function account_type() {
      if (isset($_SESSION['account_type'])) {
        return $_SESSION['account_type'];
      }
      try {
        $customer = (isset($_SESSION['customer_id']) ? CustomersAuthPolicy::customer((int)$_SESSION['customer_id']) : false);
      } catch (Throwable $e) {
        return false;
      }
      return (is_array($customer) ? (string)$customer['account_type'] : '');
    }


    // pure decision of the duty check: array('end' => bool, 'mode' => 'normal'|'setup')
    // $mode is the stored mode; $has_strong is only read when $required is strong
    public static function decide($required, $level, $has_strong, $recovery_confirmed, $mode) {
      $result = array('end' => false, 'mode' => 'normal');
      // setup only exists while a strong method is required
      if ($required != 'strong') {
        return $result;
      }

      $result['mode'] = (($mode == 'setup') ? 'setup' : 'normal');
      if ($level != 'strong') {
        if ($has_strong === true) {
          // the session came from a weaker proof than the account now requires
          $result['end'] = true;
          return $result;
        }
        $result['mode'] = 'setup';
      }
      // the setup is complete only with confirmed codes, also for a new strong sign-in
      if ($level == 'strong' && empty($recovery_confirmed)) {
        $result['mode'] = 'setup';
      }

      if ($result['mode'] == 'setup' && $has_strong === true && !empty($recovery_confirmed) && $level == 'strong') {
        $result['mode'] = 'normal';
      }
      return $result;
    }


    // the recovery session may use the account page and the logoff, the admin nothing; the duty rules do not apply
    private static function restrict_recovery($admin_area) {
      global $PHP_SELF;

      $page = (($admin_area !== true && isset($PHP_SELF)) ? basename($PHP_SELF) : '');
      if ($admin_area !== true
          && in_array($page, array(self::filename('FILENAME_ACCOUNT_SECURITY', 'account_security.php'), self::filename('FILENAME_LOGOFF', 'logoff.php')), true)
          && !self::foreign_action($page)
          )
      {
        return;
      }

      self::load_language();
      if (defined('CUSTOMERS_AUTH_RECOVERY_ACTIVE')) {
        self::notice(CUSTOMERS_AUTH_RECOVERY_ACTIVE, $admin_area);
      }

      $target = self::filename('FILENAME_ACCOUNT_SECURITY', 'account_security.php');
      if ($admin_area === true) {
        xtc_redirect(xtc_catalog_href_link($target, '', 'SSL'));
      }
      xtc_redirect(xtc_href_link($target, '', 'SSL'));
    }


    // an action in the address that is not one of the account page's: cart_actions.php would run it before the page
    private static function foreign_action($page) {
      if (!isset($_GET['action']) || $page != self::filename('FILENAME_ACCOUNT_SECURITY', 'account_security.php')) {
        return false;
      }
      return (!is_string($_GET['action']) || !in_array($_GET['action'], array_merge(CustomersAuthAccountPage::views(), CustomersAuthAccountPage::json_actions()), true));
    }


    // the setup mode may use the account page and the logoff, everything else leads there
    private static function restrict_setup($admin_area) {
      global $PHP_SELF;

      $page = (($admin_area !== true && isset($PHP_SELF)) ? basename($PHP_SELF) : '');
      if ($admin_area !== true
          && in_array($page, array(self::filename('FILENAME_ACCOUNT_SECURITY', 'account_security.php'), self::filename('FILENAME_LOGOFF', 'logoff.php')), true)
          && !self::foreign_action($page)
          )
      {
        return;
      }

      self::load_language();
      if (defined('CUSTOMERS_AUTH_SETUP_REQUIRED')) {
        self::notice(CUSTOMERS_AUTH_SETUP_REQUIRED, $admin_area);
      }
      if ($admin_area !== true
          && defined('CUSTOMERS_AUTH_SETUP_GUEST_HINT')
          && strpos($page, 'checkout_') === 0
          && defined('ACCOUNT_OPTIONS')
          && in_array(ACCOUNT_OPTIONS, array('guest', 'both'), true)
          )
      {
        self::notice(CUSTOMERS_AUTH_SETUP_GUEST_HINT, $admin_area);
      }

      $target = self::filename('FILENAME_ACCOUNT_SECURITY', 'account_security.php');
      if ($admin_area === true) {
        xtc_redirect(xtc_catalog_href_link($target, '', 'SSL'));
      }
      xtc_redirect(xtc_href_link($target, '', 'SSL'));
    }


    // lock of the admin area after inactivity; the state lives in the marker as admin_activity and admin_locked

    // minutes of inactivity, 5 to 60
    public static function admin_lock_minutes() {
      $minutes = (int)MODULE_CUSTOMERS_AUTH_ADMIN_LOCK;
      return min(60, max(5, $minutes));
    }


    // the lock applies to a marked, regular admin session; the recovery session has no admin access at all
    // $type: the account type read by the caller, so an unlock reads it only once
    public static function admin_lock_applies($type = null) {
      return (self::active()
              && self::marked()
              && !self::recovery()
              // a failed read counts as a regular account
              && in_array(($type === null ? self::account_type() : $type), array('0', 0, false), true)
              && isset($_SESSION['customers_status']['customers_status']) && $_SESSION['customers_status']['customers_status'] == '0'
              );
    }


    // reads the session only: true when the lock is set or the inactivity time has run out
    public static function admin_locked_now() {
      if (!self::admin_lock_applies()) {
        return false;
      }
      if (!empty($_SESSION[self::KEY]['admin_locked'])) {
        return true;
      }
      return (time() - self::admin_activity() > self::admin_lock_minutes() * 60);
    }


    // time of the last activity; before the first admin page the login time counts
    private static function admin_activity() {
      if (isset($_SESSION[self::KEY]['admin_activity'])) {
        return (int)$_SESSION[self::KEY]['admin_activity'];
      }
      return (isset($_SESSION[self::KEY]['login_time']) ? (int)$_SESSION[self::KEY]['login_time'] : time());
    }


    // seconds since the last activity of the admin, 0 where the lock does not apply
    public static function admin_idle() {
      if (!self::admin_lock_applies()) {
        return 0;
      }
      return max(0, time() - self::admin_activity());
    }


    // runs once per admin request; true when the session is locked
    // $is_xhr true: the request does not count as activity (an Ajax call in the background); a locked session never gets activity from a request
    public static function admin_lock_check($is_xhr) {
      if (!self::admin_lock_applies()) {
        return false;
      }
      if (!isset($_SESSION[self::KEY]['admin_activity'])) {
        $_SESSION[self::KEY]['admin_activity'] = self::admin_activity();
        $_SESSION[self::KEY]['admin_locked'] = 0;
      }
      if (self::admin_locked_now()) {
        $_SESSION[self::KEY]['admin_locked'] = 1;
        return true;
      }
      if ($is_xhr !== true) {
        $_SESSION[self::KEY]['admin_activity'] = time();
      }
      return false;
    }


    // a step of a restore the admin started: the session lasts to the end of the restore, a lock that is due stays set
    public static function admin_restore_step() {
      if (!self::admin_lock_applies()) {
        return;
      }
      if (self::admin_locked_now()) {
        $_SESSION[self::KEY]['admin_locked'] = 1;
      }
      $_SESSION[self::KEY]['admin_activity'] = time();
    }


    // seconds until the lock sets in, 0 when it is set
    public static function admin_lock_remaining() {
      if (!self::admin_lock_applies() || !empty($_SESSION[self::KEY]['admin_locked'])) {
        return 0;
      }
      $left = self::admin_lock_minutes() * 60 - (time() - self::admin_activity());
      return max(0, min(self::admin_lock_minutes() * 60, $left));
    }


    // $strong is true after password plus code and after a passkey
    public static function admin_unlock($strong) {
      // the lock holds on a failed read of the account type, the unlock does not go on; the type is read once
      $type = self::account_type();
      if ($type === false || !self::admin_lock_applies($type)) {
        return false;
      }
      $_SESSION[self::KEY]['admin_activity'] = time();
      $_SESSION[self::KEY]['admin_locked'] = 0;
      self::set_fresh($strong === true);
      return true;
    }


    // unlock with the password, plus the code of the second factor when the way needs it
    // result: ok, password, code, blocked or way; failures count for the limits of the login
    public static function admin_unlock_password($customers_id, $password, $code) {
      $customers_id = (int)$customers_id;
      $type = self::account_type();
      if ($type === false || !self::admin_lock_applies($type) || (int)$_SESSION[self::KEY]['customers_id'] !== $customers_id) {
        return 'way';
      }
      try {
        $customer = CustomersAuthPolicy::customer($customers_id);
      } catch (Throwable $e) {
        return 'way';
      }
      if (!CustomersAuthPolicy::is_admin($customer)) {
        return 'way';
      }
      // the switch of the module decides: with the password off for this kind of account it is no way
      if (!CustomersAuthPolicy::method_enabled('password', true)) {
        return 'way';
      }
      try {
        $ways = CustomersAuthPolicy::confirm_ways($customer, CustomersAuthAccount::get($customers_id));
      } catch (Throwable $e) {
        return 'way';
      }
      if (!$ways['password'] && !$ways['password_totp']) {
        return 'way';
      }

      $result = self::check_password($customers_id, $password, $customer['customers_password']);
      if ($result != 'ok') {
        return $result;
      }

      // the code is checked after the password, so a wrong password does not use up a code
      if ($ways['password_totp']) {
        $result = CustomersAuthTotp::check_account($customers_id, (string)$code);
        if ($result != 'ok') {
          return (($result == 'blocked') ? 'blocked' : 'code');
        }
      }

      return (self::admin_unlock($ways['password_totp']) ? 'ok' : 'way');
    }


    // 'ok', 'password' or 'blocked'; the attempt is taken before the check, so parallel requests cannot exceed the limit
    // a right password ends the count at once, whatever a second factor says afterwards
    public static function check_password($customers_id, $password, $hash) {
      $customers_id = (int)$customers_id;
      if (CustomersAuthLimit::ip_blocked()
          || !CustomersAuthLimit::reserve('password', 'account', $customers_id, CustomersAuthLimit::PASSWORD_MAX, CustomersAuthLimit::PASSWORD_WINDOW, CustomersAuthLimit::PASSWORD_PAUSE)
          )
      {
        return 'blocked';
      }

      require_once(DIR_FS_INC.'xtc_validate_password.inc.php');
      if (xtc_validate_password((string)$password, (string)$hash, $customers_id) !== true) {
        $blocked = CustomersAuthLimit::blocked('password', 'account', $customers_id);
        CustomersAuthLimit::fail('login', 'ip', xtc_get_ip_address(), CustomersAuthLimit::IP_MAX, CustomersAuthLimit::IP_WINDOW, CustomersAuthLimit::IP_PAUSE);
        return ($blocked ? 'blocked' : 'password');
      }

      CustomersAuthLimit::reset('password', 'account', $customers_id);
      return 'ok';
    }


    // the admin has no FILENAME_ constants of the shop pages
    private static function filename($constant, $default) {
      return (defined($constant) ? constant($constant) : $default);
    }


    // the message stack dedupes by md5 of the text; the admin has its own stack class, so it writes the session key directly
    private static function notice($message, $admin_area) {
      global $messageStack;

      if ($admin_area !== true && isset($messageStack) && is_object($messageStack) && method_exists($messageStack, 'add_session')) {
        $messageStack->add_session('account_security', $message);
        return;
      }
      $_SESSION['messageToStack']['account_security']['error'][md5($message)] = $message;
    }


    // the admin does not load the extra language files of the shop
    private static function load_language() {
      if (defined('CUSTOMERS_AUTH_SETUP_REQUIRED') && defined('CUSTOMERS_AUTH_RECOVERY_ACTIVE')) {
        return;
      }
      $language = (isset($_SESSION['language']) && is_string($_SESSION['language']) ? $_SESSION['language'] : 'english');
      if (!CustomersAuthTemplate::valid_language($language) || !defined('DIR_FS_CATALOG')) {
        return;
      }
      $file = DIR_FS_CATALOG.'lang/'.$language.'/extra/customers_auth_session.php';
      // require_once of a file PHP cannot read ends the request
      if (is_file($file) && is_readable($file)) {
        require_once($file);
      }
    }

  }
