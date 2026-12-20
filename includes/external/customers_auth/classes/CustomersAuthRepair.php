<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // repair access login_admin.php: after the password the second factor of the admin account, when the account needs
  // the strong level or the password is switched off for admins (then always, without a factor the access stays closed).
  // The page loads no configuration and no session; with the function off it works as before
  class CustomersAuthRepair {

    // a passkey of the account confirmed on login_auth.php, in the shop session of the browser
    const MARK = 'customers_auth_repair_ok';
    // seconds the mark counts
    const MARK_LIFETIME = 120;

    // 'off', 'ready' or 'failed'; failed: the function is on or unknown but could not be loaded, the access stays closed
    private static $state;


    // after the password check of login_admin.php; false closes the access
    public static function check($check_customer) {
      $state = self::state();
      if ($state == 'off') {
        return true;
      }
      if ($state != 'ready' || !is_array($check_customer) || !isset($check_customer['customers_id'], $_POST['password'])) {
        return false;
      }

      $customers_id = (int)$check_customer['customers_id'];
      try {
        // the lock holds until the repair is done; under it the account must still be an admin with the password that
        // login_admin.php checked (that check may have renewed the hash, so the input is checked again)
        $customer = (CustomersAuthLock::account($customers_id) ? CustomersAuthPolicy::customer($customers_id) : false);
        if (!CustomersAuthPolicy::is_admin($customer)
            || !xtc_validate_password(xtc_db_input($_POST['password']), $customer['customers_password'])
            )
        {
          return false;
        }

        $account = CustomersAuthAccount::get($customers_id);
        // while the support holds the account only its link works
        if (!empty($account['state'])) {
          return false;
        }
        if (CustomersAuthPolicy::method_enabled('password', true) && CustomersAuthPolicy::required_level($customer, $account) != 'strong') {
          return true;
        }

        $code = ((isset($_POST['customers_auth_code']) && is_string($_POST['customers_auth_code'])) ? trim($_POST['customers_auth_code']) : '');
        if ($code !== '') {
          $digits = preg_replace('/\s+/', '', $code);
          if (CustomersAuthTotp::readable($customers_id, $account) && preg_match('/^[0-9]{6}$/D', $digits) === 1) {
            if (CustomersAuthTotp::check_account($customers_id, $digits) === 'ok') {
              return true;
            }
          } elseif (CustomersAuthRecovery::normalize($code) !== false) {
            // the code is used up
            if (CustomersAuthRecovery::check($customers_id, $code) === 'ok') {
              return true;
            }
          }
        }

        return self::mark_take($customers_id);
      } catch (Throwable $e) {
        return false;
      }
    }


    // the field for the second factor and the passkey button inside the form of login_admin.php
    public static function form() {
      if (self::state() != 'ready') {
        return '';
      }

      // whether the account needs the second factor is not known before the password check, so the field is always there
      $html = '<table>
        <tr>
          <td><label class="fieldtext" for="customers_auth_code">'.CUSTOMERS_AUTH_REPAIR_CODE_LABEL.'</label><input type="text" name="customers_auth_code" id="customers_auth_code" aria-describedby="customers_auth_code_hint" maxlength="32" autocomplete="one-time-code" autocapitalize="characters" autocorrect="off" spellcheck="false" /><span id="customers_auth_code_hint" style="display:block;font-size:11px;line-height:15px;color:#777;">'.CUSTOMERS_AUTH_REPAIR_CODE_HINT.'</span></td>
        </tr>
      </table>
';

      // the button needs the domain of the passkeys; the token comes from login_auth.php, this page has no session.
      // Same order as on the login pages: the button of the form, "or", the passkey. The form prints its button
      // after this markup, so the order comes from the style
      if (CustomersAuthPasskey::show_ui(true)) {
        $html .= '<style type="text/css">
        #layout_adminlogin form { display:flex; flex-direction:column; }
        #layout_adminlogin form .login { order:1; float:none; align-self:flex-start; box-sizing:border-box; width:240px; max-width:100%; }
        #layout_adminlogin .customers_auth_repair_passkey { order:2; margin:0; width:240px; max-width:100%; }
        #layout_adminlogin .customers_auth_repair_passkey[hidden] { display:none; }
        #layout_adminlogin .customers_auth_repair_passkey p { margin:6px 0; font-size:11px; line-height:15px; }
        #layout_adminlogin .customers_auth_repair_passkey p.customers_auth_or { display:flex; align-items:center; font-size:10px; color:#666; text-transform:uppercase; }
        #layout_adminlogin .customers_auth_repair_passkey p.customers_auth_or:before, #layout_adminlogin .customers_auth_repair_passkey p.customers_auth_or:after { content:""; flex:1; border-top:1px solid #d9d9d9; }
        #layout_adminlogin .customers_auth_repair_passkey p.customers_auth_or:before { margin:0 10px 0 10%; }
        #layout_adminlogin .customers_auth_repair_passkey p.customers_auth_or:after { margin:0 10% 0 10px; }
        #layout_adminlogin .customers_auth_passkey_button { display:block; box-sizing:border-box; width:100%; font-family:Tahoma,sans-serif; font-size:16px; padding:2px 20px; color:#fff; background:#43c875; border:solid 1px #35a862; -webkit-border-radius:2px; border-radius:2px; cursor:pointer; }
        #layout_adminlogin .customers_auth_passkey_button:hover { background:#35a862; }
        #layout_adminlogin .customers_auth_passkey_button[hidden] { display:none; }
      </style>
      <div class="customers_auth_repair_passkey" data-ca-with-passkey="1" hidden="hidden">
        <p class="customers_auth_or">'.CUSTOMERS_AUTH_LOGIN_OR.'</p>
        <button type="button" class="customers_auth_passkey_button" hidden="hidden" data-ca-passkey="repair" data-ca-endpoint="'.htmlspecialchars(DIR_WS_CATALOG.'login_auth.php', ENT_QUOTES, 'UTF-8').'" data-ca-token="" data-ca-error="'.htmlspecialchars(CustomersAuthLogin::plain_text(CUSTOMERS_AUTH_LOGIN_ERROR_PASSKEY), ENT_QUOTES, 'UTF-8').'" data-ca-success="'.htmlspecialchars(CustomersAuthLogin::plain_text(CUSTOMERS_AUTH_REPAIR_PASSKEY_OK), ENT_QUOTES, 'UTF-8').'">'.CUSTOMERS_AUTH_REPAIR_PASSKEY_BUTTON.'</button>
        <p role="alert" aria-live="polite" data-ca-message="1"></p>
        <script src="'.htmlspecialchars(DIR_WS_CATALOG.DIR_WS_EXTERNAL.'customers_auth/javascript/customers_auth_passkey.js', ENT_QUOTES, 'UTF-8').'" defer="defer"></script>
      </div>
';
      }
      return $html;
    }


    // the passkey calls of login_auth.php in the mode repair; they need no login state, sign nobody in and end the request.
    // The page of the repair access has no session to read the token from, it asks for it with passkey_token
    public static function passkey($action, $session_started) {
      $ready = (CustomersAuthSession::active()
                && $session_started === true
                && ($action == 'passkey_token' ? CustomersAuthPasskey::check_origin() : CustomersAuthPasskey::check_request('repair'))
                );
      if (!$ready) {
        CustomersAuthLogin::json(array('success' => false), 403);
      }

      $error = array('success' => false, 'message' => CustomersAuthLogin::plain_text(CUSTOMERS_AUTH_LOGIN_ERROR_PASSKEY));
      if ($action == 'passkey_token') {
        if (!CustomersAuthPasskey::show_ui(true)) {
          CustomersAuthLogin::json($error);
        }
        CustomersAuthLogin::json(array('success' => true, 'token' => CustomersAuthPasskey::endpoint_token('repair')));
      }

      if ($action == 'passkey_options') {
        $options = (CustomersAuthPasskey::show_ui(true) ? CustomersAuthPasskey::options('repair') : false);
        if (!is_array($options)) {
          CustomersAuthLogin::json($error);
        }
        CustomersAuthLogin::json(array('success' => true, 'options' => $options));
      }

      // passkey_verify: the challenge is used up on every call, a failure counts for the IP limit
      $credential = ((isset($_POST['credential']) && is_string($_POST['credential'])) ? json_decode($_POST['credential'], true) : null);
      $customers_id = CustomersAuthPasskey::authenticate('repair', (is_array($credential) ? $credential : array()), 0);

      // the mark is no login: it only counts for the same admin account in the form of login_admin.php
      $customer = (($customers_id !== false && (int)$customers_id > 0) ? CustomersAuthLogin::customer((int)$customers_id) : false);
      if (!CustomersAuthPolicy::is_admin($customer) || !CustomersAuthLogin::unchanged($customer, CustomersAuthPasskey::last_customer())) {
        unset($_SESSION[self::MARK]);
        CustomersAuthLogin::json($error);
      }

      // the password version binds the mark: removing the passkey or another change voids it
      $_SESSION[self::MARK] = array(
        'customers_id' => (int)$customer['customers_id'],
        'password_time' => (int)$customer['customers_password_time'],
        'time' => time(),
      );
      CustomersAuthLogin::json(array('success' => true));
    }


    // what the checks need on a page without the bootstrap of the shop; once per request
    private static function state() {
      if (!isset(self::$state)) {
        try {
          require_once(DIR_WS_INCLUDES.'database_tables.php');
          require_once(DIR_FS_INC.'db_functions_'.DB_MYSQL_TYPE.'.inc.php');
          require_once(DIR_FS_INC.'db_functions.inc.php');
          require_once(DIR_FS_INC.'xtc_not_null.inc.php');
          require_once(DIR_FS_INC.'xtc_get_ip_address.inc.php');

          // the form comes before the first database access
          if (!isset($GLOBALS['db_link']) || !is_object($GLOBALS['db_link'])) {
            xtc_db_connect();
          }

          // only what the function and the session need
          $query = xtc_db_query("SELECT configuration_key, configuration_value
                                   FROM ".TABLE_CONFIGURATION."
                                  WHERE configuration_key LIKE 'MODULE\\_CUSTOMERS\\_AUTH\\_%'
                                     OR configuration_key IN ('SEND_EMAILS', 'STORE_NAME', 'SESSION_LIFE_CUSTOMERS', 'SESSION_LIFE_ADMIN', 'SESSION_WRITE_DIRECTORY')");
          // xtc_db_query() answers a failed read with false: unknown is not off
          if ($query === false) {
            throw new RuntimeException('configuration');
          }
          while ($row = xtc_db_fetch_array($query)) {
            $row = xtc_db_data($row);
            defined($row['configuration_key']) OR define($row['configuration_key'], stripslashes($row['configuration_value']));
          }

          if (!CustomersAuthSession::active()) {
            self::$state = 'off';
          } else {
            // the page is german
            require_once(DIR_FS_CATALOG.'lang/german/extra/customers_auth_login.php');
            self::$state = 'ready';
          }
        } catch (Throwable $e) {
          self::$state = 'failed';
        }
      }
      return self::$state;
    }


    // a passkey of the same account confirmed within MARK_LIFETIME, password version unchanged; reading uses it up.
    // The session is only read: no cookie is sent and the checks of the shop session are not run
    private static function mark_take($customers_id) {
      // sessions.php sets the lifetime for its save handler in the global scope
      global $SESS_LIFE;

      require_once(DIR_FS_INC.'get_session_name.inc.php');
      $name = get_session_name();
      if (!isset($_COOKIE[$name]) || !is_string($_COOKIE[$name]) || preg_match('/^[A-Za-z0-9]{16,128}$/D', $_COOKIE[$name]) !== 1) {
        return false;
      }
      if (session_status() !== PHP_SESSION_NONE || headers_sent()) {
        return false;
      }

      try {
        require_once(DIR_WS_FUNCTIONS.'sessions.php');

        // no cookie, no garbage collection: the shop session is only visited
        @ini_set('session.use_cookies', '0');
        @ini_set('session.gc_probability', '0');
        xtc_session_name($name);
        if (STORE_SESSIONS == 'files' && defined('SESSION_WRITE_DIRECTORY')) {
          xtc_session_save_path(SESSION_WRITE_DIRECTORY);
        }
        xtc_session_id($_COOKIE[$name]);
        if (xtc_session_start() !== true) {
          return false;
        }

        $mark = ((isset($_SESSION[self::MARK]) && is_array($_SESSION[self::MARK])) ? $_SESSION[self::MARK] : false);
        if ($mark === false) {
          session_abort();
          return false;
        }
        unset($_SESSION[self::MARK]);
        session_write_close();

        // a removal of the passkey or another change since the confirmation has a new password version
        $customer = CustomersAuthPolicy::customer((int)$customers_id);
        return (isset($mark['customers_id'], $mark['password_time'], $mark['time'])
                && is_array($customer)
                && (int)$mark['customers_id'] === (int)$customers_id
                && (int)$mark['password_time'] === (int)$customer['customers_password_time']
                && time() - (int)$mark['time'] >= 0
                && time() - (int)$mark['time'] <= self::MARK_LIFETIME
                );
      } catch (Throwable $e) {
        return false;
      }
    }

  }
