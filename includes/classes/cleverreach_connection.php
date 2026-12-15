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

    const RELAY_URL = 'https://api.modified-shop.org/partner/cleverreach/';
    const TOKEN_KEY = 'MODULE_CLEVERREACH_TOKEN';

    // renewed a day ahead, so an outage of the relay does not stop a token that is still valid
    const RENEW_BEFORE = 86400;
    const RENEW_BEFORE_TASK = 604800;

    // a connection started in the admin waits this long for the merchant at CleverReach
    const CONNECT_TTL = 900;

    var $error = '';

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
          throw new Exception('CleverReach token could not be renewed: '.$this->error);
        }
      } elseif ($token['access_token'] != '' && $token['expires'] > time()) {
        return $token['access_token'];
      }

      // refused and run out: an unsubscription must not end in the shop only
      if ($token['access_token'] != '') {
        throw new Exception('CleverReach refused the renewal, the shop has to be connected again');
      }

      if ($this->legacy()) {
        $response = $this->adapter()->authorize(MODULE_CLEVERREACH_CLIENT_ID, MODULE_CLEVERREACH_SECRET);
        if (isset($response['access_token'])) {
          return $response['access_token'];
        }
        if (isset($response['error_description']) && is_string($response['error_description'])) {
          $this->error = $response['error_description'];
        }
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
          $this->error = $result['error'];
          $this->log('CleverReach token renewal refused', array('error' => $result['error']));
          $new['refresh_token'] = '';
        } else {
          $this->error = $result['error'];
          $this->log('CleverReach token renewal failed', array('error' => $result['error']));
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
        $this->error = $result['error'];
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

      $check_query = xtc_db_query("SELECT configuration_id
                                     FROM ".TABLE_CONFIGURATION."
                                    WHERE configuration_key = '".self::TOKEN_KEY."'");
      if (xtc_db_num_rows($check_query) < 1) {
        xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION." (configuration_key, configuration_value, configuration_group_id, sort_order, date_added)
                           VALUES ('".self::TOKEN_KEY."', '', 6, 1, NOW())");
      }
      xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                       SET configuration_value = '".xtc_db_input($this->encode($token))."',
                           last_modified = NOW()
                     WHERE configuration_key = '".self::TOKEN_KEY."'");

      // client ID and secret are no longer used, the connection runs over the app from now on
      xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                       SET configuration_value = '',
                           last_modified = NOW()
                     WHERE configuration_key IN ('MODULE_CLEVERREACH_CLIENT_ID', 'MODULE_CLEVERREACH_SECRET')");

      return true;
    }


    /**
     * disconnect
     *
     * removes the webhook of the shop and revokes the token at CleverReach, the shop forgets the token in any case
     *
     * @return boolean  false when CleverReach could not be told
     */
    function disconnect() {
      $done = true;
      $token = $this->token();
      $hook = (defined('MODULE_CLEVERREACH_WEBHOOK_TOKEN') && MODULE_CLEVERREACH_WEBHOOK_TOKEN != '');
      $hook_removed = false;

      if ($token['refresh_token'] != '' || ($token['access_token'] != '' && $token['expires'] > time())) {
        $this->notify_refusal = false;
        try {
          $access_token = $this->access_token();
          if ($access_token !== null) {
            $adapter = $this->adapter($access_token);
            if ($hook === true) {
              // only the hook of this shop, in the documented form /{eventname}/{condition}: without the condition every shop on the account loses its hook
              $hook_removed = $this->delete($adapter, '/hooks/eventhook/receiver/'.(int)MODULE_CLEVERREACH_GROUP, array(404));
              if ($hook_removed !== true) {
                $done = false;
              }
            }
            // a token that is no longer valid needs no revoke
            if ($this->delete($adapter, '/v3/oauth/token', array(401)) !== true) {
              $done = false;
            }
          }
        } catch (Throwable $e) {
          $this->error = $e->getMessage();
          $this->log('CleverReach disconnect failed', $this->exception_context($e));
          $done = false;
        } finally {
          $this->notify_refusal = true;
        }
      }

      // the shop forgets the webhook token below, the merchant has to remove the hook at CleverReach then
      if ($hook === true && $hook_removed !== true) {
        $this->error = (($this->error != '') ? $this->error.'; ' : '').MODULE_CLEVERREACH_TEXT_DISCONNECT_WEBHOOK;
        $done = false;
      }

      xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                       SET configuration_value = '',
                           last_modified = NOW()
                     WHERE configuration_key IN ('".self::TOKEN_KEY."', 'MODULE_CLEVERREACH_WEBHOOK_TOKEN', 'MODULE_CLEVERREACH_WEBHOOK_SECRET')");

      return $done;
    }


    /**
     * legacy
     *
     * @return boolean  client ID and secret of a connection made before the app
     */
    private function legacy() {
      return (defined('MODULE_CLEVERREACH_CLIENT_ID') && MODULE_CLEVERREACH_CLIENT_ID != ''
              && defined('MODULE_CLEVERREACH_SECRET') && MODULE_CLEVERREACH_SECRET != ''
              );
    }


    /**
     * relay
     *
     * @param array $fields  grant of the token request
     * @return array  ok, with the tokens, or error and retry: true when the relay or CleverReach could not be reached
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
        return array('ok' => false, 'retry' => true, 'error' => $e->getMessage());
      }

      if ($response->getStatusCode() != 200 || !is_array($data) || !isset($data['ok'])) {
        return array('ok' => false, 'retry' => true, 'error' => 'relay status '.$response->getStatusCode());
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
      return array(
        'ok' => false,
        'retry' => !($data['ok'] === false && isset($data['retry']) && $data['retry'] === false),
        'error' => ((isset($data['error']) && is_string($data['error'])) ? $data['error'] : 'token_failed'),
      );
    }


    /**
     * delete
     *
     * by the status code: the adapter would turn a 4xx answer into data of a form CleverReach does not document
     *
     * @param HttpAdapter $adapter
     * @param string $path
     * @param array $accepted  status codes that count as done
     * @return boolean
     */
    private function delete($adapter, $path, $accepted) {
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

      $data = json_decode((string)$response->getBody(), true);
      $this->error = ((is_array($data) && isset($data['error']['message']) && is_string($data['error']['message'])) ? $data['error']['message'] : 'HTTP '.$status);
      $this->log('CleverReach disconnect refused', array('path' => $path, 'status' => $status, 'error' => $this->error));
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
     * @return boolean  false when the lock could not be had in time
     */
    private function lock($release = false) {
      if ($release === true) {
        xtc_db_query("SELECT RELEASE_LOCK('".xtc_db_input($this->lock_name())."')", 'cleverreach_lock_link');
        xtc_db_close('cleverreach_lock_link');
        return true;
      }

      if (!is_object(xtc_db_connect(DB_SERVER, DB_SERVER_USERNAME, DB_SERVER_PASSWORD, DB_DATABASE, 'cleverreach_lock_link', false))) {
        return false;
      }

      // longer than a renewal at the relay may take
      $lock_query = xtc_db_query("SELECT GET_LOCK('".xtc_db_input($this->lock_name())."', 15) AS cleverreach_lock", 'cleverreach_lock_link');
      $lock = (($lock_query !== false) ? xtc_db_fetch_array($lock_query) : false);
      if (is_array($lock) && isset($lock['cleverreach_lock']) && $lock['cleverreach_lock'] == '1') {
        return true;
      }

      // closing the connection lets go of a lock whose answer got lost
      xtc_db_close('cleverreach_lock_link');
      return false;
    }


    /**
     * lock_name
     *
     * named locks are server wide, the name carries the database of this shop
     *
     * @return string
     */
    private function lock_name() {
      return 'MODcr_'.md5(DB_DATABASE.'|'.TABLE_CONFIGURATION);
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
     * exception_context
     *
     * no exception object: its trace holds call arguments such as the tokens
     *
     * @param Throwable $e
     * @return array
     */
    private function exception_context($e) {
      return array('type' => get_class($e), 'message' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine());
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
