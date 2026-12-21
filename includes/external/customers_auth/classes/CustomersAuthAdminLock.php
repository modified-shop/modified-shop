<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // lock of the admin area after inactivity: the check of each admin request, the lock page, the markup of the
  // overlay script and its endpoints. The endpoints sit on start.php: the permission check of the admin runs before
  // the lock, and every admin may open that page. Nothing happens while the function is off
  class CustomersAuthAdminLock {

    // the actions of the endpoints, on start.php?ca_lock=1 only
    private static $actions = array('unlock', 'unlock_options', 'unlock_verify', 'lock_status', 'passkey_options', 'passkey_verify');
    const DIALOG = 'includes/modules/filemanager/dialog.php';
    private static $ways;
    // head() writes the overlay only on pages of the admin bootstrap; backup_restore.php boots on its own
    private static $checked = false;


    // end of admin/includes/application_top.php, after the token and the permission check
    public static function check() {
      self::$checked = true;
      if (!CustomersAuthSession::active() || !isset($_SESSION['customer_id'])) {
        // pages opened before the switch went off still ask; their script stops on this answer
        if (self::on_endpoint()) {
          // the form of a lock page that stayed open goes back to the page
          if (!self::xhr()) {
            xtc_redirect(self::return_url());
          }
          self::json(array('success' => false, 'customers_auth_off' => true));
        }
        return;
      }

      $xhr = self::xhr();
      $was_locked = !empty($_SESSION[CustomersAuthSession::KEY]['admin_locked']);

      // without a real request for the lifetime of the session the admin is signed out instead of asked to unlock,
      // however the shop stores its sessions: file sessions live on until their garbage collection. Before the request
      // counts as activity, the lifetime may end before the lock sets in
      if (CustomersAuthSession::admin_idle() >= self::session_life()) {
        if ($xhr) {
          xtc_session_destroy();
          self::json(array('success' => false, 'customers_auth_ended' => true));
        }
        CustomersAuthSession::end(true);
      }

      // an Ajax POST is a step the admin started (backup, image processing, file manager), an Ajax GET may run in the background
      $locked = CustomersAuthSession::admin_lock_check($xhr && !self::post());
      $action = self::action();

      if ($action != '' && CustomersAuthSession::admin_lock_applies()) {
        self::endpoint($action, $locked, $xhr, ($locked && !$was_locked));
      }

      if ($locked) {
        if ($xhr) {
          self::json(array('customers_auth_locked' => true), 403);
        }
        self::return_set();
        self::page();
      }
    }


    // admin/includes/application_top.php before the checks of the account: the status call of the overlay reads the
    // session only. A tab in the background must not end the session, e.g. while a restore rewrites the account or the settings
    public static function check_status() {
      if (self::action() != 'lock_status'
          || self::post()
          || !self::xhr()
          || !isset($_SESSION['customer_id'])
          )
      {
        return;
      }
      if (CustomersAuthSession::active() && CustomersAuthSession::admin_lock_applies()) {
        self::check();
      }
      // other sessions get the checks of the bootstrap; the real status, after a page of the shop customers_status_id holds DEFAULT_CUSTOMERS_STATUS_ID_ADMIN
      if (!isset($_SESSION['customers_status']['customers_status']) || (string)$_SESSION['customers_status']['customers_status'] !== '0') {
        return;
      }
      // the switch is off or the lock no longer applies: the script stops, the next page of the admin checks the account
      if (session_status() === PHP_SESSION_ACTIVE) {
        session_abort();
      }
      self::json(array('success' => false, 'customers_auth_off' => true));
    }


    // the file manager and backup_db.php leave application_top.php before its end; the scripts behind their pages
    // cannot show the lock page and get 403
    public static function check_filemanager() {
      global $PHP_SELF;

      if (!CustomersAuthSession::active()
          || !isset($_SESSION['customer_id'])
          || !isset($_SESSION['customers_status']['customers_status_id'])
          || (string)$_SESSION['customers_status']['customers_status_id'] !== '0'
          )
      {
        return;
      }

      // backup_db.php calls itself with ajax=1
      $page = (in_array(basename($PHP_SELF), array('backup_db.php', 'dialog.php'), true) && !isset($_GET['ajax']) && !self::xhr());
      if (!$page && !CustomersAuthSession::admin_allowed()) {
        self::json(array('success' => false, 'customers_auth_locked' => true), 403);
      }
      self::check();
    }


    // inc/csrf_token.inc.php: the status call must not renew the token of the open page, the passkey calls carry
    // their own token (session, origin), and a background call of a locked page keeps the token for the unlock
    public static function csrf_exempt() {
      if (!isset($_SESSION['customer_id'])
          || !isset($_SERVER['REQUEST_METHOD'])
          || !is_array($_GET)
          || !is_array($_POST)
          )
      {
        return false;
      }

      $action = ((isset($_GET['action']) && is_string($_GET['action'])) ? $_GET['action'] : '');
      // also with the switch off: check() answers the endpoints then without doing anything
      if (self::on_endpoint()) {
        return (($_SERVER['REQUEST_METHOD'] === 'GET' && $action == 'lock_status' && count($_POST) == 0)
                || ($_SERVER['REQUEST_METHOD'] === 'POST'
                    && in_array($action, array('unlock_options', 'unlock_verify', 'passkey_options', 'passkey_verify'), true)
                    && isset($_POST['ca_token'])
                    )
                );
      }
      return ($_SERVER['REQUEST_METHOD'] === 'GET' && count($_POST) == 0 && self::xhr() && CustomersAuthSession::admin_locked_now());
    }


    // style and script tags for the head of every admin page; '' without a lockable session
    public static function head() {
      if (!self::$checked || !CustomersAuthSession::admin_lock_applies() || !isset($_SESSION[CustomersAuthSession::KEY]['admin_activity'])) {
        return '';
      }

      $ways = self::ways();
      $texts = array();
      foreach (array('title' => 'TITLE', 'text' => 'TEXT', 'password' => 'LABEL_PASSWORD', 'code' => 'LABEL_CODE',
                     'unlock' => 'BUTTON_UNLOCK', 'passkey' => 'BUTTON_PASSKEY', 'or' => 'OR', 'logoff' => 'LOGOFF',
                     'error_password' => 'ERROR_PASSWORD', 'error_code' => 'ERROR_CODE', 'error_blocked' => 'ERROR_BLOCKED',
                     'error_passkey' => 'ERROR_PASSKEY', 'error_no_way' => 'ERROR_NO_WAY', 'error_request' => 'ERROR_REQUEST',
                     'error_session' => 'ERROR_SESSION') as $key => $name) {
        $texts[$key] = self::plain(constant('CUSTOMERS_AUTH_LOCK_'.$name));
      }

      $csrf = (CSRF_TOKEN_SYSTEM == 'true' && isset($_SESSION['CSRFName'], $_SESSION['CSRFToken']));
      $attributes = array(
        'src' => DIR_WS_EXTERNAL.'customers_auth/javascript/customers_auth_admin.js',
        'data-ca-admin-remaining' => (string)CustomersAuthSession::admin_lock_remaining(),
        'data-ca-admin-endpoint' => self::endpoint_url(),
        'data-ca-admin-logoff' => xtc_catalog_href_link(FILENAME_LOGOFF, '', 'SSL', false),
        'data-ca-admin-login' => xtc_catalog_href_link(CustomersAuthSession::login_page(), '', 'SSL', false),
        'data-ca-admin-password' => ($ways['password'] ? '1' : '0'),
        'data-ca-admin-totp' => ($ways['totp'] ? '1' : '0'),
        'data-ca-admin-passkey' => ($ways['passkey'] ? '1' : '0'),
        'data-ca-admin-passkey-token' => ($ways['passkey'] ? CustomersAuthPasskey::endpoint_token('confirm') : ''),
        'data-ca-admin-csrf-name' => ($csrf ? $_SESSION['CSRFName'] : ''),
        'data-ca-admin-csrf-token' => ($csrf ? $_SESSION['CSRFToken'] : ''),
        'data-ca-admin-texts' => json_encode($texts),
      );
      $tag = '<script defer';
      foreach ($attributes as $name => $value) {
        $tag .= ' '.$name.'="'.htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8').'"';
      }
      $tag .= '></script>';

      $html = '<style>'.self::css().'</style>'.PHP_EOL;
      $html .= $tag.PHP_EOL;
      if ($ways['passkey']) {
        // after the overlay script: the passkey script binds the button that script builds
        $html .= '<script defer src="'.htmlspecialchars(DIR_WS_EXTERNAL.'customers_auth/javascript/customers_auth_passkey.js', ENT_QUOTES, 'UTF-8').'"></script>'.PHP_EOL;
      }
      return $html;
    }


    private static function xhr() {
      return (isset($_SERVER['HTTP_X_REQUESTED_WITH'])
              && is_string($_SERVER['HTTP_X_REQUESTED_WITH'])
              && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
              );
    }


    private static function post() {
      return (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST');
    }


    private static function on_endpoint() {
      global $PHP_SELF;

      return (basename($PHP_SELF) == FILENAME_START && isset($_GET['ca_lock']) && $_GET['ca_lock'] === '1');
    }


    // the name of an endpoint action or ''
    private static function action() {
      $action = ((isset($_GET['action']) && is_string($_GET['action'])) ? $_GET['action'] : '');
      return ((in_array($action, self::$actions, true) && self::on_endpoint()) ? $action : '');
    }


    // language constants hold HTML entities, JSON and data attributes need plain text
    private static function plain($text) {
      return html_entity_decode((string)$text, ENT_QUOTES, 'UTF-8');
    }


    private static function json($data, $status = 200) {
      if ($status != 200) {
        http_response_code($status);
      }
      header('Content-Type: application/json; charset=utf-8');
      header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
      header('X-Content-Type-Options: nosniff');
      echo json_encode($data);
      exit;
    }


    // the ways to unlock, from the policy: password, totp (with the password) and passkey; a failed read offers none
    private static function ways() {
      if (!isset(self::$ways)) {
        self::$ways = array('password' => false, 'totp' => false, 'passkey' => false);
        try {
          $customer = CustomersAuthPolicy::customer((int)$_SESSION['customer_id']);
          if (CustomersAuthPolicy::is_admin($customer)) {
            $confirm = CustomersAuthPolicy::confirm_ways($customer, CustomersAuthAccount::get((int)$_SESSION['customer_id']));
            self::$ways['password'] = ($confirm['password'] || $confirm['password_totp']);
            self::$ways['totp'] = $confirm['password_totp'];
            self::$ways['passkey'] = ($confirm['passkey'] && CustomersAuthPasskey::endpoint_token('confirm') !== '');
          }
        } catch (Throwable $e) {
          self::$ways = array('password' => false, 'totp' => false, 'passkey' => false);
        }
      }
      return self::$ways;
    }


    // the page and query of a blocked request, kept to return there after the unlock
    private static function return_set() {
      global $PHP_SELF;

      // a refused call of the lock itself keeps the page that was blocked first
      if (isset($_GET['ca_lock'])) {
        return;
      }

      $query = '';
      // a request with an action is not repeated, and a lost post comes back as the plain page
      if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'GET' && !isset($_GET['action']) && !isset($_GET['saction'])) {
        $params = $_GET;
        unset($params['ca_lock'], $params[xtc_session_name()]);
        $query = http_build_query($params);
        if (strlen($query) > 1000) {
          $query = '';
        }
      }
      $file = basename($PHP_SELF);
      // the pages of check_filemanager(): backup_db.php runs only with an action, the dialog lives below includes/
      if ($file == 'backup_db.php') {
        $file = FILENAME_BACKUP;
        $query = '';
      } elseif ($file == 'dialog.php') {
        $file = self::DIALOG;
      }
      $_SESSION['customers_auth_lock_return'] = array('file' => $file, 'query' => $query);
    }


    private static function return_url() {
      $file = FILENAME_START;
      $query = '';
      if (isset($_SESSION['customers_auth_lock_return']['file'], $_SESSION['customers_auth_lock_return']['query'])
          && is_string($_SESSION['customers_auth_lock_return']['file'])
          && (preg_match('/^[a-z0-9_]+\.php$/D', $_SESSION['customers_auth_lock_return']['file']) === 1
              || $_SESSION['customers_auth_lock_return']['file'] === self::DIALOG
              )
          && is_file(DIR_FS_ADMIN.$_SESSION['customers_auth_lock_return']['file'])
          )
      {
        $file = $_SESSION['customers_auth_lock_return']['file'];
        $query = preg_replace('/[\x00-\x20]/', '', (string)$_SESSION['customers_auth_lock_return']['query']);
      }
      return xtc_href_link($file, $query);
    }


    private static function endpoint_url() {
      return DIR_WS_ADMIN.FILENAME_START.'?ca_lock=1';
    }


    // seconds without a request after which the shop ends the session of an admin, read like includes/functions/sessions.php
    private static function session_life() {
      return max(60, (defined('SESSION_LIFE_ADMIN') ? (int)SESSION_LIFE_ADMIN : (int)SESSION_LIFE_ADMIN_DEFAULT));
    }


    private static function csrf_field() {
      if (CSRF_TOKEN_SYSTEM == 'true' && isset($_SESSION['CSRFName'], $_SESSION['CSRFToken'])) {
        return '<input type="hidden" name="'.htmlspecialchars($_SESSION['CSRFName'], ENT_QUOTES, 'UTF-8').'" value="'.htmlspecialchars($_SESSION['CSRFToken'], ENT_QUOTES, 'UTF-8').'">';
      }
      return '';
    }


    private static function css() {
      return '.ca-lock{position:fixed;top:0;right:0;bottom:0;left:0;z-index:2147483000;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.7);font-family:Verdana,Arial,sans-serif;font-size:12px;color:#000}'
        .'.ca-lock[hidden]{display:none}'
        .'.ca-lock-box{box-sizing:border-box;width:380px;max-width:92vw;max-height:92vh;overflow:auto;padding:20px 24px;background:#fff;border:1px solid #333;border-radius:4px;box-shadow:0 4px 24px rgba(0,0,0,.5)}'
        .'.ca-lock-box:focus{outline:none}'
        .'.ca-lock-box h2{margin:0 0 10px;font-size:16px}'
        .'.ca-lock-box p{margin:0 0 12px;line-height:1.5}'
        .'.ca-lock-box label{display:block;margin:0 0 4px;font-weight:bold}'
        .'.ca-lock-box input[type=password],.ca-lock-box input[type=text]{box-sizing:border-box;display:block;width:100%;margin:0 0 12px;padding:6px 8px;font-size:13px;border:1px solid #999;border-radius:3px}'
        .'.ca-lock-box button{display:block;box-sizing:border-box;width:240px;max-width:100%;margin:0 0 8px;padding:6px 15px;font-size:11px;line-height:15px;font-weight:bold;color:#ddd;background:#444;border:1px solid #333;border-radius:4px;cursor:pointer}'
        .'.ca-lock-box button:hover{color:#fff;background:#333}'
        .'.ca-lock-box button[disabled]{opacity:.6;cursor:default}'
        .'.ca-lock-box button.ca-lock-passkey{color:#fff;background:#43c875;border-color:#35a862}'
        .'.ca-lock-box button.ca-lock-passkey:hover{color:#fff;background:#35a862}'
        .'.ca-lock-box .ca-lock-or{display:flex;align-items:center;width:240px;max-width:100%;margin:0 0 8px;font-size:10px;line-height:15px;color:#666;text-transform:uppercase}'
        .'.ca-lock-box .ca-lock-or:before,.ca-lock-box .ca-lock-or:after{content:"";flex:1;border-top:1px solid #d9d9d9}'
        .'.ca-lock-box .ca-lock-or:before{margin:0 10px 0 10%}'
        .'.ca-lock-box .ca-lock-or:after{margin:0 10% 0 10px}'
        .'.ca-lock-box .ca-lock-or[hidden]{display:none}'
        .'.ca-lock-box [data-ca-message]{min-height:1.5em;color:#a94442}'
        .'.ca-lock-box a{font-size:12px;text-decoration:underline}'
        .'.ca-lock-page{min-height:100vh;background:#eee}';
    }


    // the lock page: standalone, no admin menu; an Ajax call gets the JSON answer with 403 instead
    private static function page($message = '') {
      $ways = self::ways();
      $charset = ((isset($_SESSION['language_charset']) && is_string($_SESSION['language_charset'])) ? $_SESSION['language_charset'] : 'utf-8');
      $endpoint = htmlspecialchars(self::endpoint_url(), ENT_QUOTES, 'UTF-8');
      $logoff = htmlspecialchars(xtc_catalog_href_link(FILENAME_LOGOFF, '', 'SSL', false), ENT_QUOTES, 'UTF-8');

      // no error status: a server that replaces error answers of PHP (nginx fastcgi_intercept_errors,
      // Apache ProxyErrorOverride) would show its own error page and the admin could not unlock
      header('Content-Type: text/html; charset='.$charset);
      header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
      header('X-Frame-Options: SAMEORIGIN');
      header('X-Content-Type-Options: nosniff');

      echo '<!DOCTYPE html>'.PHP_EOL;
      echo '<html lang="'.htmlspecialchars((isset($_SESSION['language_code']) ? $_SESSION['language_code'] : 'en'), ENT_QUOTES, 'UTF-8').'">'.PHP_EOL;
      echo '<head>'.PHP_EOL;
      echo '<meta charset="'.htmlspecialchars($charset, ENT_QUOTES, 'UTF-8').'">'.PHP_EOL;
      echo '<meta name="viewport" content="width=device-width, initial-scale=1">'.PHP_EOL;
      echo '<meta name="robots" content="noindex, nofollow">'.PHP_EOL;
      echo '<title>'.CUSTOMERS_AUTH_LOCK_TITLE.'</title>'.PHP_EOL;
      echo '<style>'.self::css().'</style>'.PHP_EOL;
      echo '</head>'.PHP_EOL;
      echo '<body class="ca-lock-page" style="margin:0">'.PHP_EOL;
      echo '<div class="ca-lock">'.PHP_EOL;
      echo '<div class="ca-lock-box" role="main">'.PHP_EOL;
      echo '<h2>'.CUSTOMERS_AUTH_LOCK_TITLE.'</h2>'.PHP_EOL;
      echo '<p>'.CUSTOMERS_AUTH_LOCK_TEXT_PAGE.'</p>'.PHP_EOL;

      if (!$ways['password'] && !$ways['passkey']) {
        $message = CUSTOMERS_AUTH_LOCK_ERROR_NO_WAY;
      }

      if ($ways['password']) {
        echo '<form method="post" action="'.$endpoint.'&amp;action=unlock" autocomplete="off">'.PHP_EOL;
        echo self::csrf_field().PHP_EOL;
        echo '<label for="ca-lock-password">'.CUSTOMERS_AUTH_LOCK_LABEL_PASSWORD.'</label>'.PHP_EOL;
        echo '<input type="password" id="ca-lock-password" name="password" autocomplete="current-password" autofocus>'.PHP_EOL;
        if ($ways['totp']) {
          echo '<label for="ca-lock-code">'.CUSTOMERS_AUTH_LOCK_LABEL_CODE.'</label>'.PHP_EOL;
          echo '<input type="text" id="ca-lock-code" name="totp_code" inputmode="numeric" autocomplete="one-time-code" maxlength="10">'.PHP_EOL;
        }
        echo '<button type="submit">'.CUSTOMERS_AUTH_LOCK_BUTTON_UNLOCK.'</button>'.PHP_EOL;
        echo '</form>'.PHP_EOL;
      }

      if ($ways['passkey']) {
        // same order as on the login pages: the button of the form, "or", the passkey
        if ($ways['password']) {
          echo '<p class="ca-lock-or" data-ca-with-passkey="1" hidden>'.CUSTOMERS_AUTH_LOCK_OR.'</p>'.PHP_EOL;
        }
        echo '<button type="button" class="ca-lock-passkey" data-ca-passkey="confirm" data-ca-endpoint="'.$endpoint.'" data-ca-token="'.htmlspecialchars(CustomersAuthPasskey::endpoint_token('confirm'), ENT_QUOTES, 'UTF-8').'" data-ca-error="'.htmlspecialchars(self::plain(CUSTOMERS_AUTH_LOCK_ERROR_PASSKEY), ENT_QUOTES, 'UTF-8').'" hidden>'.CUSTOMERS_AUTH_LOCK_BUTTON_PASSKEY.'</button>'.PHP_EOL;
      }

      echo '<p role="alert" data-ca-message>'.$message.'</p>'.PHP_EOL;
      echo '<p><a href="'.$logoff.'">'.CUSTOMERS_AUTH_LOCK_LOGOFF.'</a></p>'.PHP_EOL;
      echo '</div>'.PHP_EOL;
      echo '</div>'.PHP_EOL;
      // once the session has ended nothing is left to unlock: the script leaves for the login. No timed reload,
      // it would load a page of the admin while a restore in another tab keeps the session alive
      echo '<script src="'.htmlspecialchars(DIR_WS_EXTERNAL.'customers_auth/javascript/customers_auth_lock_page.js', ENT_QUOTES, 'UTF-8').'"'
          .' data-ca-lock-endpoint="'.$endpoint.'"'
          .' data-ca-lock-login="'.htmlspecialchars(xtc_catalog_href_link(CustomersAuthSession::login_page(), '', 'SSL', false), ENT_QUOTES, 'UTF-8').'"></script>'.PHP_EOL;
      if ($ways['passkey']) {
        echo '<script src="'.htmlspecialchars(DIR_WS_EXTERNAL.'customers_auth/javascript/customers_auth_passkey.js', ENT_QUOTES, 'UTF-8').'"></script>'.PHP_EOL;
      }
      echo '</body>'.PHP_EOL;
      echo '</html>';
      exit;
    }


    // the answers of the endpoints; they end the request
    // $persist: the status call set the lock just now, so this one call is written back
    private static function endpoint($action, $locked, $xhr, $persist) {
      $customers_id = (int)$_SESSION['customer_id'];
      $post = (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST');

      if ($action == 'lock_status') {
        if ($post) {
          self::json(array('success' => false), 405);
        }
        $status = array(
          'success' => true,
          'locked' => $locked,
          'remaining' => ($locked ? 0 : CustomersAuthSession::admin_lock_remaining()),
          'csrf_name' => ((isset($_SESSION['CSRFName']) && is_string($_SESSION['CSRFName'])) ? $_SESSION['CSRFName'] : ''),
          'csrf_token' => ((isset($_SESSION['CSRFToken']) && is_string($_SESSION['CSRFToken'])) ? $_SESSION['CSRFToken'] : ''),
        );
        // the background call only reads: written back, it would move the end of the session with every call and an
        // admin who is away would never be signed out. Only the call that sets the lock is stored, so the lock holds
        // even when the minutes of the setting grow afterwards
        if ($persist !== true && session_status() === PHP_SESSION_ACTIVE) {
          session_abort();
        }
        self::json($status);
      }

      if (!$post) {
        if ($xhr) {
          self::json(array('success' => false), 405);
        }
        self::page();
      }

      if ($action == 'unlock') {
        // application_top_end loads Smarty after the lock, the notice mail of a blocked code needs it; the request ends here
        if (!class_exists('Smarty', false)) {
          defined('TEMPLATE_ENGINE') OR define('TEMPLATE_ENGINE', 'smarty_2');
          require_once(DIR_FS_EXTERNAL.'smarty/'.TEMPLATE_ENGINE.'/Smarty.class.php');
        }
        // the admin token was checked before; a failed check removed $_POST and the action
        $password = (isset($_POST['password']) && is_string($_POST['password'])) ? xtc_db_prepare_input($_POST['password']) : '';
        $code = (isset($_POST['totp_code']) && is_string($_POST['totp_code'])) ? xtc_db_prepare_input($_POST['totp_code']) : '';
        $result = CustomersAuthSession::admin_unlock_password($customers_id, $password, $code);
        if ($result == 'ok') {
          if ($xhr) {
            self::json(array('success' => true));
          }
          xtc_redirect(self::return_url());
        }
        $texts = array('password' => 'ERROR_PASSWORD', 'code' => 'ERROR_CODE', 'blocked' => 'ERROR_BLOCKED', 'way' => 'ERROR_NO_WAY');
        $text = constant('CUSTOMERS_AUTH_LOCK_'.(isset($texts[$result]) ? $texts[$result] : 'ERROR_REQUEST'));
        if ($xhr) {
          self::json(array(
            'success' => false,
            'message' => self::plain($text),
            'csrf_name' => ((isset($_SESSION['CSRFName']) && is_string($_SESSION['CSRFName'])) ? $_SESSION['CSRFName'] : ''),
            'csrf_token' => ((isset($_SESSION['CSRFToken']) && is_string($_SESSION['CSRFToken'])) ? $_SESSION['CSRFToken'] : ''),
          ));
        }
        self::page($text);
      }

      // passkey: JSON calls of the passkey script, protected by its token, the origin and the session
      $mode = (isset($_POST['mode']) && is_string($_POST['mode'])) ? $_POST['mode'] : '';
      $ways = self::ways();
      if ($mode !== 'confirm'
          || !$ways['passkey']
          || !CustomersAuthPasskey::available(true)
          || !CustomersAuthPasskey::check_request('confirm')
          )
      {
        self::json(array('success' => false), 403);
      }

      if ($action == 'unlock_options' || $action == 'passkey_options') {
        $options = CustomersAuthPasskey::options('confirm', $customers_id);
        if (!is_array($options)) {
          self::json(array('success' => false, 'message' => self::plain(CUSTOMERS_AUTH_LOCK_ERROR_PASSKEY)));
        }
        self::json(array('success' => true, 'options' => $options));
      }

      // verify
      $credential = json_decode((string)(isset($_POST['credential']) ? $_POST['credential'] : ''), true);
      $error = array('success' => false, 'message' => self::plain(CUSTOMERS_AUTH_LOCK_ERROR_PASSKEY));
      if (!is_array($credential)) {
        self::json($error);
      }
      // a wrong passkey counts for the IP limit inside the class, a blocked IP is not tried again
      if (CustomersAuthLimit::ip_blocked()) {
        self::json(array('success' => false, 'message' => self::plain(CUSTOMERS_AUTH_LOCK_ERROR_BLOCKED)));
      }
      if ((int)CustomersAuthPasskey::authenticate('confirm', $credential, $customers_id) !== $customers_id) {
        self::json($error);
      }
      // a passkey is a strong proof
      CustomersAuthSession::admin_unlock(true);
      // the overlay closes by itself, the lock page goes back to the blocked page
      $next = ((isset($_GET['ca_overlay']) && $_GET['ca_overlay'] === '1') ? '#customers_auth_unlocked' : self::return_url());
      self::json(array('success' => true, 'next' => $next));
    }

  }
