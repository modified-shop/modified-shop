<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  use CleverReach\ApiManager;
  use CleverReach\Http\Guzzle as HttpAdapter;

  // include needed functions
  require_once(DIR_FS_EXTERNAL.'GuzzleHttp/functions_include.php');
  require_once(DIR_FS_EXTERNAL.'GuzzleHttp/Promise/functions_include.php');
  require_once(DIR_FS_EXTERNAL.'GuzzleHttp/Psr7/functions_include.php');

  require_once(DIR_FS_EXTERNAL.'CleverReach/autoload.php');


  /**
   * cleverreach_connection
   *
   * the account is connected over the CleverReach app of modified, so CleverReach counts it as a partner account.
   * The relay on the modified API holds the app secret and exchanges code and refresh token, the shop keeps the tokens.
   * Shops connected before keep working with client ID and secret until the merchant connects again.
   */
  class cleverreach_connection {

    const RELAY_URL = 'https://api.modified-shop.org/cleverreach/';
    const TOKEN_KEY = 'MODULE_CLEVERREACH_TOKEN';
    const WEBHOOK_GROUP_KEY = 'MODULE_CLEVERREACH_WEBHOOK_GROUP';
    const WEBHOOK_RENEW_KEY = 'MODULE_CLEVERREACH_WEBHOOK_RENEW';
    const WEBHOOK_CLIENT_KEY = 'MODULE_CLEVERREACH_WEBHOOK_CLIENT';

    // renewed a day ahead, so an outage of the relay does not stop a token that is still valid
    const RENEW_BEFORE = 86400;
    const RENEW_BEFORE_TASK = 604800;

    // a connection started in the admin waits this long for the merchant at CleverReach
    const CONNECT_TTL = 900;

    // a code of this class (unreachable, refused, no_refresh_token, not_connected), never text of the relay or CleverReach
    var $error = '';

    // set by disconnect(): the stored connection changed meanwhile and was kept
    var $changed = false;

    // set by disconnect(): the webhook of the shop is still registered at CleverReach
    var $hook_left = false;

    // set by sync_webhook(): the hook could not move and stays registered for this group, the group saved waits for the next save
    var $hook_kept = '';

    // set by sync_webhook(): a later save or restore changed the group meanwhile, this one stays set; '' when it cleared the group, null when none did
    var $superseded = null;

    // set by sync_webhook(): the account before kept its hook, its credentials are replaced
    var $account_hook_left = false;

    // client ID and secret of a connection made before the app, and the group, as stored before this request wrote its own
    private $client_id = '';
    private $client_secret = '';
    private $prior_group = null;

    // false while the merchant disconnects: a refusal then needs no reconnect mail
    private $notify_refusal = true;

    private $adapter_config = array('connect_timeout' => 5, 'timeout' => 10);
    private $relay_url = self::RELAY_URL;


    function __construct() {
      // a test setup points both to its own services in includes/local/configure.php
      if (defined('CLEVERREACH_RELAY_URL')) {
        $this->relay_url = rtrim(CLEVERREACH_RELAY_URL, '/').'/';
      }
      if (defined('CLEVERREACH_API_URL')) {
        $this->adapter_config['base_uri'] = CLEVERREACH_API_URL;
      }
      $this->client_id = ((defined('MODULE_CLEVERREACH_CLIENT_ID')) ? (string)MODULE_CLEVERREACH_CLIENT_ID : '');
      $this->client_secret = ((defined('MODULE_CLEVERREACH_SECRET')) ? (string)MODULE_CLEVERREACH_SECRET : '');
      $this->prior_group = ((defined('MODULE_CLEVERREACH_GROUP')) ? (string)MODULE_CLEVERREACH_GROUP : null);
    }


    /**
     * prior_settings
     *
     * a save or a restore that read the stored settings under the lock of the module: they replace those of the request start
     *
     * @param string|null $client_id
     * @param string|null $client_secret
     * @param string|null $group  null without its row
     */
    function prior_settings($client_id, $client_secret, $group) {
      $this->client_id = (string)$client_id;
      $this->client_secret = (string)$client_secret;
      $this->prior_group = (($group !== null) ? (string)$group : null);
    }


    /**
     * status
     *
     * @return string  oauth, expired (renewals keep failing), reconnect (the renewal was refused), legacy (client ID and secret) or none
     */
    function status() {
      $token = $this->token();

      if ($token['refresh_token'] != '') {
        return (($token['expires'] > time()) ? 'oauth' : 'expired');
      }
      if ($token['access_token'] != '') {
        return 'reconnect';
      }
      if ($this->legacy()) {
        return 'legacy';
      }
      return 'none';
    }


    /**
     * token
     *
     * read from the database each time: a parallel request may have renewed it
     *
     * @return array
     */
    function token() {
      $token = array(
        'raw' => null,
        'access_token' => '',
        'refresh_token' => '',
        'expires' => 0,
        'connected' => 0,
      );

      $token_query = xtc_db_query("SELECT configuration_value
                                     FROM ".TABLE_CONFIGURATION."
                                    WHERE configuration_key = '".self::TOKEN_KEY."'");
      if (xtc_db_num_rows($token_query) > 0) {
        $token_data = xtc_db_fetch_array($token_query);
        $token['raw'] = $token_data['configuration_value'];

        $data = json_decode($token_data['configuration_value'], true);
        if (is_array($data)) {
          foreach (array('access_token', 'refresh_token') as $key) {
            $token[$key] = (isset($data[$key]) && is_string($data[$key])) ? $data[$key] : '';
          }
          foreach (array('expires', 'connected') as $key) {
            $token[$key] = isset($data[$key]) ? (int)$data[$key] : 0;
          }
        }
      }

      return $token;
    }


    /**
     * api
     *
     * @return ApiManager|null  null when the shop is not connected
     */
    function api() {
      $access_token = $this->access_token();
      if ($access_token === null) {
        return null;
      }

      return new ApiManager($this->adapter($access_token));
    }


    /**
     * adapter
     *
     * @param string|null $access_token
     * @return HttpAdapter
     */
    function adapter($access_token = null) {
      $config = array('adapter_config' => $this->adapter_config);
      if ($access_token !== null) {
        $config['access_token'] = $access_token;
      }

      return new HttpAdapter($config);
    }


    /**
     * access_token
     *
     * throws when the token runs out and the relay cannot be reached or CleverReach refused the renewal,
     * the caller keeps its data then
     *
     * @return string|null  null when the shop is not connected
     */
    function access_token() {
      $token = $this->token();

      if ($token['access_token'] != '' && $token['expires'] > time() + self::RENEW_BEFORE) {
        return $token['access_token'];
      }

      if ($token['refresh_token'] != '') {
        $renewed = $this->renew($token);
        if ($renewed !== false) {
          $token = $renewed;
        }
        if ($token['access_token'] != '' && $token['expires'] > time()) {
          return $token['access_token'];
        }
        if ($renewed === false) {
          throw new Exception('CleverReach token could not be renewed');
        }
      } elseif ($token['access_token'] != '' && $token['expires'] > time()) {
        return $token['access_token'];
      }

      // refused and run out: an unsubscription must not end in the shop only
      if ($token['access_token'] != '') {
        throw new Exception('CleverReach refused the renewal, the shop has to be connected again');
      }

      if ($this->legacy()) {
        $response = $this->adapter()->authorize($this->client_id, $this->client_secret);
        if (isset($response['access_token'])) {
          return $response['access_token'];
        }
        $this->error = 'refused';
      }

      return null;
    }


    /**
     * renew_due
     *
     * for the scheduled task: without traffic the refresh token would run out
     *
     * @return boolean  false when the renewal failed or the merchant has to connect again
     */
    function renew_due() {
      $token = $this->token();
      if ($token['refresh_token'] == '') {
        return ($token['access_token'] == '');
      }
      if ($token['expires'] > time() + self::RENEW_BEFORE_TASK) {
        return true;
      }

      $renewed = $this->renew($token);
      return ($renewed !== false && $renewed['refresh_token'] != '');
    }


    /**
     * renew_now
     *
     * the test in the admin: CleverReach allows the renewal right after the connection
     *
     * @return boolean
     */
    function renew_now() {
      $token = $this->token();
      if ($token['refresh_token'] == '') {
        $this->error = 'not_connected';
        return false;
      }

      $renewed = $this->renew($token);
      return ($renewed !== false && $renewed['refresh_token'] != '');
    }


    /**
     * renew
     *
     * @param array $token  as read by token()
     * @return array|false  the token now stored, false when the relay or CleverReach could not be reached
     */
    private function renew($token) {
      // one renewal at a time: a parallel request would send the refresh token this one uses up
      $locked = $this->lock();

      try {
        if ($locked === true) {
          $stored = $this->token();
          if ($stored['raw'] !== $token['raw']) {
            // renewed or disconnected by the request that held the lock before
            return $stored;
          }
        }

        $result = $this->relay(array('grant_type' => 'refresh_token', 'refresh_token' => $token['refresh_token']));

        $new = $token;
        if ($result['ok'] === true) {
          $new['access_token'] = $result['access_token'];
          if ($result['refresh_token'] != '') {
            $new['refresh_token'] = $result['refresh_token'];
          }
          $new['expires'] = time() + $result['expires_in'];
        } elseif ($result['retry'] === false) {
          // the merchant has to connect again, the access token serves until it runs out
          $this->error = $result['reason'];
          $this->log('CleverReach token renewal refused', $this->result_context($result));
          $new['refresh_token'] = '';
        } else {
          $this->error = $result['reason'];
          $this->log('CleverReach token renewal failed', $this->result_context($result));
          return false;
        }

        // only over the value read before: when a parallel request renewed first, its token stays
        $replaced = $this->replace($token['raw'], $new);
        if ($replaced !== true && $result['ok'] === true) {
          // without the lock a parallel request may have stored the refusal of the refresh token this renewal used up
          $stored = $this->token();
          if ($stored['refresh_token'] == '' && $stored['access_token'] === $token['access_token']) {
            $this->replace($stored['raw'], $new);
          }
        }
        if ($replaced === true && $result['ok'] !== true && $this->notify_refusal === true) {
          // the refusal clears the refresh token, so this runs once per refusal
          try {
            $this->notify($new);
          } catch (Throwable $e) {
            // the refusal is stored, a failing mail must not break the request; it is not sent again
            $this->log('CleverReach reconnect mail not sent', $this->exception_context($e));
          }
        }

        return $this->token();
      } finally {
        if ($locked === true) {
          $this->lock(true);
        }
      }
    }


    /**
     * connect_url
     *
     * the relay shows the shop address and sends the merchant on to CleverReach
     *
     * @param string $return_url  admin page that takes the code
     * @param string $state       one-time value of the admin session
     * @param string $language    language code of the admin
     * @return string
     */
    function connect_url($return_url, $state, $language) {
      return $this->relay_url.'connect/?'.http_build_query(array(
        'return_url' => $return_url,
        'state' => $state,
        'lang' => (($language == 'de') ? 'de' : 'en'),
      ), '', '&');
    }


    /**
     * exchange
     *
     * @param string $code  authorization code from CleverReach
     * @return boolean
     */
    function exchange($code) {
      $result = $this->relay(array('grant_type' => 'authorization_code', 'code' => $code));
      if ($result['ok'] !== true) {
        $this->error = $result['reason'];
        return false;
      }
      // without it the connection would end with the first access token
      if ($result['refresh_token'] == '') {
        $this->error = 'no_refresh_token';
        return false;
      }

      $token = array(
        'access_token' => $result['access_token'],
        'refresh_token' => $result['refresh_token'],
        'expires' => time() + $result['expires_in'],
        'connected' => time(),
      );

      // the module removal deletes the settings under the same lock: a connection saved after it would have no module
      $locked = $this->lock();
      $installed = false;
      try {
        // without the lock a removal may run at the same time, nothing is saved then
        if ($locked === true) {
          $check_query = xtc_db_query("SELECT configuration_key
                                         FROM ".TABLE_CONFIGURATION."
                                        WHERE configuration_key = 'MODULE_CLEVERREACH_STATUS'");
          $installed = ($check_query !== false && xtc_db_num_rows($check_query) > 0);
        }

        if ($installed === true) {
          // one statement: two connections made at once both find the row missing, the unique key would fail the second
          xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION." (configuration_key, configuration_value, configuration_group_id, sort_order, date_added)
                             VALUES ('".self::TOKEN_KEY."', '', 6, 1, NOW())
            ON DUPLICATE KEY UPDATE configuration_key = configuration_key");
          xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                           SET configuration_value = '".xtc_db_input($this->encode($token))."',
                               last_modified = NOW()
                         WHERE configuration_key = '".self::TOKEN_KEY."'");

          // client ID and secret are no longer used, the connection runs over the app from now on
          xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                           SET configuration_value = '',
                               last_modified = NOW()
                         WHERE configuration_key IN ('MODULE_CLEVERREACH_CLIENT_ID', 'MODULE_CLEVERREACH_SECRET')");
        }
      } finally {
        if ($locked === true) {
          $this->lock(true);
        }
      }

      if ($installed !== true) {
        // CleverReach would keep an app connection the shop no longer knows
        try {
          $this->delete($this->adapter($token['access_token']), '/v3/oauth/token', array(401), 'token revoke');
        } catch (Throwable $e) {
          $this->log('CleverReach disconnect failed', $this->exception_context($e));
        }
        $this->error = (($locked === true) ? 'removed' : 'busy');
        return false;
      }

      return true;
    }


    /**
     * disconnect
     *
     * removes the webhook of the shop and revokes the token at CleverReach, the shop forgets the token in any case,
     * unless the stored connection changed meanwhile (see $changed)
     *
     * @return boolean  false when CleverReach could not be told or the connection changed meanwhile
     */
    function disconnect() {
      $done = true;
      $this->changed = false;
      $this->hook_left = false;
      $token = $this->token();
      $raw = $token['raw'];
      $hook = (defined('MODULE_CLEVERREACH_WEBHOOK_TOKEN') && MODULE_CLEVERREACH_WEBHOOK_TOKEN != '');
      $hook_removed = false;

      if ($token['refresh_token'] != '' || ($token['access_token'] != '' && $token['expires'] > time())) {
        $this->notify_refusal = false;
        try {
          $access_token = $this->access_token();
          if ($access_token !== null) {
            // the value stored now belongs to the token used below, a renewal of this call is part of it
            $current = $this->token();
            $raw = $current['raw'];
            if ($current['access_token'] != '' && $current['access_token'] !== $access_token) {
              $this->changed = true;
            }

            $adapter = $this->adapter($access_token);
            if ($hook === true) {
              // only the hook of this shop, in the documented form /{eventname}/{condition}: without the condition every shop on the account loses its hook
              $hook_removed = $this->delete($adapter, '/hooks/eventhook/receiver/'.$this->hook_group(), array(404), 'webhook delete');
              if ($hook_removed !== true) {
                $done = false;
              }
            }
            // a token that is no longer valid needs no revoke
            if ($this->delete($adapter, '/v3/oauth/token', array(401), 'token revoke') !== true) {
              $done = false;
            }
          }
        } catch (Throwable $e) {
          $this->error = (($this->error != '') ? $this->error : 'unreachable');
          $this->log('CleverReach disconnect failed', $this->exception_context($e));
          $done = false;
        } finally {
          $this->notify_refusal = true;
        }
      }

      // a renewal or a new connection made meanwhile stays: only the value read before is cleared
      if ($this->changed !== true && $raw !== null && $this->clear_token($raw) !== true) {
        $this->changed = true;
      }
      if ($this->changed === true) {
        $done = false;
      }

      // the shop forgets the webhook token below, the merchant has to remove the hook at CleverReach then
      if ($hook === true && $hook_removed !== true && $this->changed !== true) {
        $this->hook_left = true;
        $done = false;
      }

      // a connection that stays keeps the settings of a hook that is still registered
      if ($this->changed !== true || $hook_removed === true) {
        xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                         SET configuration_value = '',
                             last_modified = NOW()
                       WHERE configuration_key IN ('MODULE_CLEVERREACH_WEBHOOK_TOKEN', 'MODULE_CLEVERREACH_WEBHOOK_SECRET', '".self::WEBHOOK_GROUP_KEY."', '".self::WEBHOOK_RENEW_KEY."', '".self::WEBHOOK_CLIENT_KEY."')");
      }

      return $done;
    }


    /**
     * install_webhook
     *
     * for the admin: CleverReach checks the address by calling the shop, which answers only while the module is active,
     * a shop it cannot reach gets no hook
     *
     * @param string|null $group  the group read together with the account this request uses, null for the one stored now
     * @return boolean  false when the module is inactive, no group is set, the shop is not connected or CleverReach did not register the hook
     */
    function install_webhook($group = null) {
      $group = (($group !== null) ? (string)$group : $this->setting('MODULE_CLEVERREACH_GROUP'));
      if ($this->setting('MODULE_CLEVERREACH_STATUS') != 'true') {
        $this->error = 'inactive';
        return false;
      }
      if ($group == '') {
        $this->error = 'no_group';
        return false;
      }

      try {
        $apiManager = $this->api();
        if ($apiManager === null) {
          $this->error = (($this->error != '') ? $this->error : 'not_connected');
          return false;
        }

        $data = $apiManager->registerWebhook(xtc_catalog_href_link('callback/cleverreach/webhook.php', '', 'SSL', false), 'receiver', $group, MODULE_CLEVERREACH_WEBHOOK_VERIFY);
      } catch (Throwable $e) {
        $this->error = 'unreachable';
        $this->log('CleverReach webhook setup failed', $this->exception_context($e));
        return false;
      }

      if (!isset($data['success'], $data['call_token'], $data['secret'])) {
        // the answer of CleverReach can carry the address and the API credentials, only its status is logged
        $this->error = 'refused';
        $this->log('CleverReach webhook setup refused', array('status' => ((isset($data['error']['code'])) ? (int)$data['error']['code'] : 0)));
        return false;
      }

      // one statement: a request ending midway must not leave the token of one hook with the group or client of another
      $this->setting_row(self::WEBHOOK_GROUP_KEY);
      $this->setting_row(self::WEBHOOK_CLIENT_KEY);
      xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                       SET configuration_value = CASE configuration_key
                                                   WHEN '".self::WEBHOOK_GROUP_KEY."' THEN '".xtc_db_input($group)."'
                                                   WHEN '".self::WEBHOOK_CLIENT_KEY."' THEN '".xtc_db_input($this->hook_client())."'
                                                   WHEN 'MODULE_CLEVERREACH_WEBHOOK_TOKEN' THEN '".xtc_db_input($data['call_token'])."'
                                                   ELSE '".xtc_db_input($data['secret'])."'
                                                 END
                     WHERE configuration_key IN ('".self::WEBHOOK_GROUP_KEY."', '".self::WEBHOOK_CLIENT_KEY."', 'MODULE_CLEVERREACH_WEBHOOK_TOKEN', 'MODULE_CLEVERREACH_WEBHOOK_SECRET')");

      return true;
    }


    /**
     * sync_webhook
     *
     * brings the hook in line with the module settings in the database: a stored hook of the group set stays without a request,
     * one of another group or another account moves, a missing one is registered
     *
     * @param boolean $renew  after a new connection: a stored hook may belong to the connection before, it is registered again
     * @param string|null $requested  the group the save of this request stored, null for the one stored now
     * @return boolean|null  null when there was nothing to do, otherwise the result of the registration (see $error, $hook_kept, $superseded and $account_hook_left)
     */
    function sync_webhook($renew = false, $requested = null) {
      $this->error = '';
      $this->hook_kept = '';
      $this->superseded = null;
      $this->account_hook_left = false;
      $requested = (($requested !== null) ? (string)$requested : $this->setting('MODULE_CLEVERREACH_GROUP'));

      // before the status and the lock, both can end this request early
      $this->adopt_hook();

      // stored before the lock: a request that cannot have it leaves the renewal to the next one
      if ($renew === true) {
        $this->renewal();
      }

      // the next connection registers the hook; an expired token is renewed by the request to CleverReach;
      // client ID and secret a save or a restore of this request stored count as well
      $status = $this->status();
      if ($status == 'none' && $this->stored_legacy() === true) {
        $status = 'legacy';
      }
      if ($status != 'oauth' && $status != 'expired' && $status != 'legacy') {
        return null;
      }

      // one request at a time, so the stored hook belongs to the group saved last; a lock of its own, a renewal inside takes the one of the connection
      if ($this->lock(false, '_webhook') !== true) {
        $this->error = 'busy';
        $synced = false;
      } else {
        try {
          $synced = $this->sync_webhook_locked();
        } finally {
          $this->lock(true, '_webhook');
        }
      }

      // only saves and restores write the group, the hook followed the later one or waits for it
      $group = $this->setting('MODULE_CLEVERREACH_GROUP');
      if ($group != $requested) {
        $this->superseded = $group;
      }

      return $synced;
    }


    /**
     * sync_webhook_locked
     *
     * @return boolean|null
     */
    private function sync_webhook_locked() {
      $installed = null;

      // a request that waited in vain for the lock left its group or renewal in the database, the one holding the lock follows them
      for ($pass = 0; $pass < 3; $pass++) {
        $left = false;
        $group = $this->setting('MODULE_CLEVERREACH_GROUP');
        $renew = $this->setting(self::WEBHOOK_RENEW_KEY);
        $account = $this->stored_account();
        $hook = ($this->setting('MODULE_CLEVERREACH_WEBHOOK_TOKEN') != '');

        // a hook registered with client ID and secret belongs to that client ID, a save or a restore may have stored another one
        $hook_client = $this->setting(self::WEBHOOK_CLIENT_KEY);
        $switched = ($hook === true && $account !== null && $hook_client != '' && $hook_client !== $account['client_id']);
        if ($account !== null && $switched !== true) {
          // the same account, maybe with a new secret
          $this->use_account($account);
        }

        if ($hook === true) {
          $hook_group = $this->setting(self::WEBHOOK_GROUP_KEY);
          if ($switched !== true && $renew == '' && $hook_group == $group) {
            return $installed;
          }

          $removed = false;
          // the account of the hook only with its own credentials, as this request read them
          if ($switched !== true || $this->client_id === $hook_client) {
            try {
              $removed = $this->remove_webhook();
            } catch (Throwable $e) {
              $this->error = 'unreachable';
              $this->log('CleverReach webhook delete failed', $this->exception_context($e));
              $removed = false;
            }
          }

          if ($removed !== true) {
            if ($switched !== true) {
              // a restore of another account meanwhile: the next pass removes with the credentials of the hook, read above
              if ($this->stored_account() !== $account) {
                $installed = false;
                continue;
              }

              // the hook and the webhook receiver stay on its group, the group saved and the renewal wait for the next save
              if ($hook_group != $group) {
                $this->hook_kept = (string)$this->hook_group();
              }
              return false;
            }

            // the shop keeps no replaced secret, the account before cannot be asked again
            if ($account['client_id'] == '' || $account['client_secret'] == '' || $group == '') {
              // without client ID and secret, or without a group, no hook follows the one before
              $this->account_hook_left = true;
              $this->forget_webhook();
            } else {
              // its hook stays stored until the stored account has one, settings mixed from two saves must not lose the reference to a working hook
              $left = true;
            }
          }
        }

        // a save or a restore during the removal: the next pass takes what it stored, an account registers only its own group
        if ($this->setting('MODULE_CLEVERREACH_GROUP') != $group || $this->stored_account() !== $account) {
          $this->error = 'busy';
          $installed = false;
          continue;
        }

        if ($account !== null) {
          $this->use_account($account);
        }

        $this->error = '';
        $installed = $this->install_webhook($group);
        if ($installed !== true) {
          // a save or a restore during the registration, or one half written when this pass read it: the next pass takes the pair stored now
          if ($this->setting('MODULE_CLEVERREACH_GROUP') != $group || $this->stored_account() !== $account) {
            continue;
          }
          return false;
        }

        if ($left === true) {
          $this->account_hook_left = true;
        }

        // only the renewal read above, one stored meanwhile is done by the next pass
        if ($renew != '') {
          xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                           SET configuration_value = ''
                         WHERE configuration_key = '".self::WEBHOOK_RENEW_KEY."'
                           AND configuration_value = '".xtc_db_input($renew)."'");
        }
      }

      return $installed;
    }


    /**
     * renewal
     *
     * marks the stored hook for a new registration, kept until one succeeds
     *
     * @return string  the mark, a later one replaces it
     */
    private function renewal() {
      $renew = md5(uniqid((string)mt_rand(), true));
      $this->store_setting(self::WEBHOOK_RENEW_KEY, $renew);

      return $renew;
    }


    /**
     * adopt_hook
     *
     * a hook registered before its group was stored with it is registered again once; until CleverReach confirms its removal
     * the group and the account before this request stand for it
     */
    private function adopt_hook() {
      if ($this->setting('MODULE_CLEVERREACH_WEBHOOK_TOKEN') == '' || $this->prior_group === null || $this->prior_group == '') {
        return;
      }

      // only where no group is stored yet, a request holding the lock may have stored one meanwhile
      $this->setting_row(self::WEBHOOK_GROUP_KEY);
      xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                       SET configuration_value = '".xtc_db_input($this->prior_group)."'
                     WHERE configuration_key = '".self::WEBHOOK_GROUP_KEY."'
                       AND configuration_value = ''");
      if (xtc_db_affected_rows() > 0) {
        $this->store_setting(self::WEBHOOK_CLIENT_KEY, $this->hook_client());
        $this->renewal();
      }
    }


    /**
     * stored_account
     *
     * @return array|null  client ID and secret stored now, null while the app connection authorizes
     */
    private function stored_account() {
      $token = $this->token();
      if ($token['access_token'] != '' || $token['refresh_token'] != '') {
        return null;
      }

      return array(
        'client_id' => $this->setting('MODULE_CLEVERREACH_CLIENT_ID'),
        'client_secret' => $this->setting('MODULE_CLEVERREACH_SECRET'),
      );
    }


    /**
     * stored_legacy
     *
     * @return boolean  client ID and secret are stored and authorize, without the app connection
     */
    private function stored_legacy() {
      $account = $this->stored_account();

      return ($account !== null && $account['client_id'] != '' && $account['client_secret'] != '');
    }


    /**
     * use_account
     *
     * @param array $account  as read by stored_account()
     */
    private function use_account($account) {
      $this->client_id = $account['client_id'];
      $this->client_secret = $account['client_secret'];
    }


    /**
     * hook_client
     *
     * @return string  the client ID a hook registered now belongs to, empty for the app connection
     */
    private function hook_client() {
      $token = $this->token();

      return (($token['access_token'] != '' || $token['refresh_token'] != '') ? '' : $this->client_id);
    }


    /**
     * store_setting
     *
     * @param string $key  a hidden setting of the hook
     * @param string $value
     */
    private function store_setting($key, $value) {
      $this->setting_row($key);
      xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                       SET configuration_value = '".xtc_db_input($value)."'
                     WHERE configuration_key = '".xtc_db_input($key)."'");
    }


    /**
     * setting_row
     *
     * @param string $key  a hidden setting of the hook
     */
    private function setting_row($key) {
      // shops from before have no row, one statement for two requests at once like the token
      xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION." (configuration_key, configuration_value, configuration_group_id, sort_order, date_added)
                         VALUES ('".xtc_db_input($key)."', '', 6, 1, NOW())
        ON DUPLICATE KEY UPDATE configuration_key = configuration_key");
    }


    /**
     * hook_group
     *
     * @return integer  the group the stored hook is registered for; for a hook from before the group was stored with it, the group before this request
     */
    private function hook_group() {
      $group = $this->setting(self::WEBHOOK_GROUP_KEY);
      return (int)(($group != '') ? $group : $this->prior_group);
    }


    /**
     * webhook_text
     *
     * for the admin after install_webhook()
     *
     * @param boolean $installed  its result
     * @return string
     */
    function webhook_text($installed) {
      if ($installed === true) {
        return MODULE_CLEVERREACH_TEXT_WEBHOOK_INSTALLED;
      }
      if ($this->error == 'inactive') {
        return MODULE_CLEVERREACH_TEXT_WEBHOOK_INACTIVE;
      }
      if ($this->error == 'no_group') {
        return MODULE_CLEVERREACH_TEXT_WEBHOOK_NO_GROUP;
      }

      return sprintf(MODULE_CLEVERREACH_TEXT_WEBHOOK_INSTALL_ERROR, encode_htmlspecialchars($this->error_text()));
    }


    /**
     * kept_text
     *
     * for the admin after sync_webhook() kept the hook on its group
     *
     * @return string
     */
    function kept_text() {
      // without a group the hook is removed, not moved
      return sprintf((($this->setting('MODULE_CLEVERREACH_GROUP') == '') ? MODULE_CLEVERREACH_TEXT_WEBHOOK_CLEAR_ERROR : MODULE_CLEVERREACH_TEXT_WEBHOOK_MOVE_ERROR), (int)$this->hook_kept);
    }


    /**
     * remove_webhook
     *
     * only the hook of this shop, in the documented form /{eventname}/{condition}, on the group it is registered for
     *
     * @return boolean  false when CleverReach did not confirm the removal, a hook that is gone counts as removed
     */
    function remove_webhook() {
      $access_token = $this->access_token();
      if ($access_token === null) {
        $this->error = 'not_connected';
        return false;
      }

      if ($this->delete($this->adapter($access_token), '/hooks/eventhook/receiver/'.$this->hook_group(), array(404), 'webhook delete') !== true) {
        // the hook may still be registered, so its settings stay
        return false;
      }

      $this->forget_webhook();

      return true;
    }


    /**
     * forget_webhook
     */
    private function forget_webhook() {
      xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                       SET configuration_value = ''
                     WHERE configuration_key IN ('MODULE_CLEVERREACH_WEBHOOK_TOKEN', 'MODULE_CLEVERREACH_WEBHOOK_SECRET', '".self::WEBHOOK_GROUP_KEY."', '".self::WEBHOOK_CLIENT_KEY."')");
    }


    /**
     * setting
     *
     * from the database: a request that saved the module settings still has the old constants
     *
     * @param string $key
     * @return string
     */
    function setting($key) {
      $setting_query = xtc_db_query("SELECT configuration_value
                                       FROM ".TABLE_CONFIGURATION."
                                      WHERE configuration_key = '".xtc_db_input($key)."'");
      $setting = (($setting_query !== false) ? xtc_db_fetch_array($setting_query) : false);

      return ((is_array($setting)) ? (string)$setting['configuration_value'] : '');
    }


    /**
     * remove_receiver
     *
     * by the HTTP status: the adapter hands back a refusal with an empty body like a success
     *
     * @param string $email
     * @return boolean  false when CleverReach did not confirm the removal, a receiver that is gone counts as removed
     */
    function remove_receiver($email) {
      $access_token = $this->access_token();
      if ($access_token === null) {
        $this->error = 'not_connected';
        return false;
      }

      // the path of deleteSubscriber() in the API manager
      return $this->delete($this->adapter($access_token), '/v3/groups.json/'.(int)MODULE_CLEVERREACH_GROUP.'/receivers/'.$email, array(404), 'receiver delete');
    }


    /**
     * remove_settings
     *
     * the last step of the module removal after disconnect(), under the lock a new connection is saved with
     *
     * @return boolean  false when a connection was saved after the disconnect or the lock could not be had, the settings stay then
     */
    function remove_settings() {
      $locked = $this->lock();
      // without the lock a new connection may be saved at the same time
      if ($locked !== true) {
        $this->error = 'busy';
        return false;
      }
      try {
        $token = $this->token();
        if ($token['raw'] !== null && $token['raw'] !== '') {
          $this->changed = true;
          return false;
        }

        xtc_db_query("DELETE FROM ".TABLE_CONFIGURATION." WHERE configuration_key LIKE 'MODULE_CLEVERREACH_%'");
        return true;
      } finally {
        if ($locked === true) {
          $this->lock(true);
        }
      }
    }


    /**
     * error_text
     *
     * for the admin: plain text from the language files, the error codes of this class never carry foreign text
     *
     * @return string
     */
    function error_text() {
      $reasons = array(
        'unreachable' => MODULE_CLEVERREACH_TEXT_REASON_UNREACHABLE,
        'refused' => MODULE_CLEVERREACH_TEXT_REASON_REFUSED,
        'no_refresh_token' => MODULE_CLEVERREACH_TEXT_REASON_NO_REFRESH_TOKEN,
        'not_connected' => MODULE_CLEVERREACH_TEXT_REASON_NOT_CONNECTED,
        'removed' => MODULE_CLEVERREACH_TEXT_REASON_REMOVED,
        'busy' => MODULE_CLEVERREACH_TEXT_REASON_BUSY,
      );

      $text = array();
      if ($this->error != '') {
        $text[] = (isset($reasons[$this->error]) ? $reasons[$this->error] : $reasons['unreachable']);
      }
      if ($this->hook_left === true) {
        $text[] = MODULE_CLEVERREACH_TEXT_DISCONNECT_WEBHOOK;
      }

      return implode('; ', $text);
    }


    /**
     * legacy
     *
     * @return boolean  client ID and secret of a connection made before the app
     */
    private function legacy() {
      return ($this->client_id != '' && $this->client_secret != '');
    }


    /**
     * relay
     *
     * @param array $fields  grant of the token request
     * @return array  ok, with the tokens, or reason (unreachable, refused), retry (true when the relay or CleverReach could not be reached),
     *                status (HTTP status of the relay, 0 without an answer) and type (class of the exception, if any)
     */
    private function relay($fields) {
      $client = new \GuzzleHttp\Client(array(
        'base_uri' => $this->relay_url,
        'connect_timeout' => $this->adapter_config['connect_timeout'],
        'timeout' => $this->adapter_config['timeout'],
        'http_errors' => false,
      ));

      try {
        $response = $client->request('POST', 'token/', array(
          'form_params' => $fields,
          'headers' => array('Accept' => 'application/json'),
        ));
        $data = json_decode((string)$response->getBody(), true);
      } catch (\GuzzleHttp\Exception\GuzzleException $e) {
        return array('ok' => false, 'retry' => true, 'reason' => 'unreachable', 'status' => 0, 'type' => get_class($e));
      }

      $status = $response->getStatusCode();
      if ($status != 200 || !is_array($data) || !isset($data['ok'])) {
        return array('ok' => false, 'retry' => true, 'reason' => 'unreachable', 'status' => $status, 'type' => '');
      }

      if ($data['ok'] === true && isset($data['access_token']) && is_string($data['access_token']) && $data['access_token'] != '') {
        return array(
          'ok' => true,
          'access_token' => $data['access_token'],
          'refresh_token' => ((isset($data['refresh_token']) && is_string($data['refresh_token'])) ? $data['refresh_token'] : ''),
          'expires_in' => ((isset($data['expires_in']) && (int)$data['expires_in'] > 0) ? (int)$data['expires_in'] : 2592000),
        );
      }

      // only a clear refusal ends the connection
      $retry = !($data['ok'] === false && isset($data['retry']) && $data['retry'] === false);
      return array('ok' => false, 'retry' => $retry, 'reason' => (($retry === true) ? 'unreachable' : 'refused'), 'status' => $status, 'type' => '');
    }


    /**
     * delete
     *
     * by the status code: the adapter would turn a 4xx answer into data of a form CleverReach does not document
     *
     * @param HttpAdapter $adapter
     * @param string $path
     * @param array $accepted  status codes that count as done
     * @param string $operation  name for the log
     * @return boolean
     */
    private function delete($adapter, $path, $accepted, $operation) {
      $response = $adapter->request('DELETE', $path, array(
        'headers' => array(
          'Authorization' => 'Bearer '.$adapter->getAccessToken(),
          'Accept' => 'application/json',
        ),
        'http_errors' => false,
      ));

      $status = $response->getStatusCode();
      if (($status >= 200 && $status < 300) || in_array($status, $accepted)) {
        return true;
      }

      $this->error = (($status >= 500) ? 'unreachable' : 'refused');
      $this->log('CleverReach request refused', array('operation' => $operation, 'status' => $status));
      return false;
    }


    /**
     * notify
     *
     * the shop owner learns of the refusal while the access token still serves
     *
     * @param array $token  as stored with the refusal
     */
    private function notify($token) {
      $language_query = xtc_db_query("SELECT directory
                                        FROM ".TABLE_LANGUAGES."
                                       WHERE code = '".xtc_db_input(DEFAULT_LANGUAGE)."'");
      $language = (($language_query !== false) ? xtc_db_fetch_array($language_query) : false);
      if (!is_array($language)) {
        $this->log('CleverReach reconnect mail not sent', array('reason' => 'default language missing'));
        return;
      }

      // a file of its own: the admin may have loaded the module texts already
      include_once(DIR_FS_CATALOG.'lang/'.$language['directory'].'/modules/system/cleverreach_mail.php');
      require_once(DIR_FS_INC.'xtc_php_mail.inc.php');
      require_once(DIR_FS_INC.'html_encoding.php');

      // the texts carry HTML entities, xtc_php_mail() decodes them for the plain part in the charset of the language
      $date = date(MODULE_CLEVERREACH_MAIL_DATE_FORMAT, $token['expires']);
      $sent = xtc_php_mail(STORE_OWNER_EMAIL_ADDRESS, STORE_OWNER, STORE_OWNER_EMAIL_ADDRESS, STORE_OWNER, '', STORE_OWNER_EMAIL_ADDRESS, STORE_OWNER, '', '',
                           MODULE_CLEVERREACH_MAIL_RECONNECT_SUBJECT,
                           nl2br(sprintf(MODULE_CLEVERREACH_MAIL_RECONNECT_TEXT, encode_htmlspecialchars(STORE_NAME), $date)),
                           sprintf(MODULE_CLEVERREACH_MAIL_RECONNECT_TEXT, STORE_NAME, $date), 5, null, false,
                           array('language' => $language['directory']));
      if ($sent === false) {
        $this->log('CleverReach reconnect mail not sent', array());
      }
    }


    /**
     * lock
     *
     * a named lock instead of a transaction; a connection of its own like xtc_customer_lock(), because old servers
     * keep one named lock per connection
     *
     * @param boolean $release
     * @param string $kind  a lock of its own beside the one of the connection
     * @return boolean  false when the lock could not be had in time
     */
    private function lock($release = false, $kind = '') {
      $link = 'cleverreach_lock_link'.$kind;
      if ($release === true) {
        xtc_db_query("SELECT RELEASE_LOCK('".xtc_db_input($this->lock_name($kind))."')", $link);
        xtc_db_close($link);
        return true;
      }

      if (!is_object(xtc_db_connect(DB_SERVER, DB_SERVER_USERNAME, DB_SERVER_PASSWORD, DB_DATABASE, $link, false))) {
        return false;
      }

      // longer than a renewal at the relay may take
      $lock_query = xtc_db_query("SELECT GET_LOCK('".xtc_db_input($this->lock_name($kind))."', 15) AS cleverreach_lock", $link);
      $lock = (($lock_query !== false) ? xtc_db_fetch_array($lock_query) : false);
      if (is_array($lock) && isset($lock['cleverreach_lock']) && $lock['cleverreach_lock'] == '1') {
        return true;
      }

      // closing the connection lets go of a lock whose answer got lost
      xtc_db_close($link);
      return false;
    }


    /**
     * lock_name
     *
     * named locks are server wide, the name carries the database of this shop
     *
     * @return string
     */
    private function lock_name($kind = '') {
      return 'MODcr'.$kind.'_'.md5(DB_DATABASE.'|'.TABLE_CONFIGURATION);
    }


    /**
     * log
     *
     * error level: the shipped log level drops warnings
     *
     * @param string $message
     * @param array $context
     */
    private function log($message, $context) {
      global $LoggingManager;

      $LoggingManager->log('ERROR', $message, $context);
    }


    /**
     * result_context
     *
     * @param array $result  failure as returned by relay()
     * @return array
     */
    private function result_context($result) {
      $context = array('status' => $result['status']);
      if ($result['type'] != '') {
        $context['type'] = $result['type'];
      }

      return $context;
    }


    /**
     * exception_context
     *
     * no exception object and no message: the trace holds call arguments such as the tokens, the message can hold
     * the address or parts of the answer of CleverReach
     *
     * @param Throwable $e
     * @return array
     */
    private function exception_context($e) {
      return array('type' => get_class($e), 'code' => $e->getCode(), 'file' => $e->getFile(), 'line' => $e->getLine());
    }


    /**
     * replace
     *
     * @param string|null $raw  stored value the change is based on
     * @param array $token
     * @return boolean  false when the stored value changed meanwhile
     */
    private function replace($raw, $token) {
      if ($raw === null) {
        return false;
      }

      xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                       SET configuration_value = '".xtc_db_input($this->encode($token))."',
                           last_modified = NOW()
                     WHERE configuration_key = '".self::TOKEN_KEY."'
                       AND configuration_value = '".xtc_db_input($raw)."'", 'db_link', $query_info);

      return ($query_info['success'] === true && $query_info['affected_rows'] > 0);
    }


    /**
     * clear_token
     *
     * @param string $raw  stored value the change is based on
     * @return boolean  false when the stored value changed meanwhile
     */
    private function clear_token($raw) {
      xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                       SET configuration_value = '',
                           last_modified = NOW()
                     WHERE configuration_key = '".self::TOKEN_KEY."'
                       AND configuration_value = '".xtc_db_input($raw)."'", 'db_link', $query_info);

      if ($query_info['success'] === true && $query_info['affected_rows'] > 0) {
        return true;
      }

      // nothing to clear when the value is empty or gone already
      $stored = $this->token();
      return ($stored['raw'] === null || $stored['raw'] === '');
    }


    /**
     * encode
     *
     * @param array $token
     * @return string
     */
    private function encode($token) {
      return json_encode(array(
        'access_token' => $token['access_token'],
        'refresh_token' => $token['refresh_token'],
        'expires' => (int)$token['expires'],
        'connected' => (int)$token['connected'],
      ));
    }
  }
