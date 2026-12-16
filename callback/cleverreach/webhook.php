<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/


  chdir('../../');
  include('includes/application_top.php');

  use CleverReach\ApiManager;
  use CleverReach\Http\Guzzle as HttpAdapter;
     
  if (defined('MODULE_CLEVERREACH_STATUS') && MODULE_CLEVERREACH_STATUS == 'true') {
    if (isset($_GET['secret'])) {
      // CleverReach reads the answer as text; served as HTML a browser would render the echoed secret
      header('Content-Type: text/plain');
      echo sprintf('%s %s', MODULE_CLEVERREACH_WEBHOOK_VERIFY, $_GET['secret']);
    } elseif (defined('MODULE_CLEVERREACH_WEBHOOK_TOKEN')
              // without an installed webhook the token is empty, an empty header must not match it
              && MODULE_CLEVERREACH_WEBHOOK_TOKEN != ''
              && isset($_SERVER['HTTP_X_CR_CALLTOKEN'])
              && hash_equals(MODULE_CLEVERREACH_WEBHOOK_TOKEN, $_SERVER['HTTP_X_CR_CALLTOKEN'])
              )
    {
      //include needed functions
      require_once(DIR_FS_INC.'get_external_content.inc.php');
      require_once(DIR_FS_EXTERNAL.'GuzzleHttp/functions_include.php');
      require_once(DIR_FS_EXTERNAL.'GuzzleHttp/Promise/functions_include.php');
      require_once(DIR_FS_EXTERNAL.'GuzzleHttp/Psr7/functions_include.php');

      require_once(DIR_FS_EXTERNAL.'CleverReach/autoload.php');
      
      // include needed classes
      require_once (DIR_WS_CLASSES.'class.newsletter.php');

      $request_json = get_external_content('php://input', 3, false);
      $request = json_decode($request_json, true);
        
      if (isset($request['event'])) {
        try {
          $cleverreach_adapter_config = array('connect_timeout' => 5, 'timeout' => 10);
          $httpAdapter = new HttpAdapter(array('adapter_config' => $cleverreach_adapter_config));
          $response = $httpAdapter->authorize(MODULE_CLEVERREACH_CLIENT_ID, MODULE_CLEVERREACH_SECRET);
      
          if (isset($response['access_token'])) {
            $httpAdapter = new HttpAdapter(array('access_token' => $response['access_token'], 'adapter_config' => $cleverreach_adapter_config));
            $apiManager = new ApiManager($httpAdapter);
  
            switch ($request['event']) {
              case 'receiver.unsubscribed':              
              case 'receiver.deleted':
                if (isset($request['payload']['pool_id'])) {
                  $data = $apiManager->getSubscriber($request['payload']['pool_id'], MODULE_CLEVERREACH_GROUP);
                  if (!isset($data['email'])) {
                    // a receiver CleverReach no longer knows leaves nothing to apply
                    if (isset($data['error']['code']) && $data['error']['code'] == 404) {
                      break;
                    }
                    // the adapter returns a rejected request as data, the error status lets CleverReach send the event again
                    throw new Exception('CleverReach receiver lookup failed', ((isset($data['error']['code'])) ? (int)$data['error']['code'] : 0));
                  }
                  $mail = $data['email'];
                } else {
                  $mail = $apiManager->decode($request['payload']['email'], MODULE_CLEVERREACH_WEBHOOK_SECRET);
                }              

                $check_query = xtc_db_query("SELECT customers_email_address
                                               FROM ".TABLE_NEWSLETTER_RECIPIENTS."
                                              WHERE customers_email_address = '".xtc_db_input($mail)."'");
                if (xtc_db_num_rows($check_query) > 0) {      
                  $sql_data_array = array (
                    'mail_status' => '2',
                    'mail_key' => '',
                    'date_added' => '0000-00-00 00:00:00',
                    'ip_date_added' => '',
                    'date_confirmed' => '0000-00-00 00:00:00',
                    'ip_date_confirmed' => '',
                  );
                  xtc_db_perform(TABLE_NEWSLETTER_RECIPIENTS, $sql_data_array, 'update', "customers_email_address = '".xtc_db_input($mail)."'");

                  $sql_data_array = array(
                    'customers_email_address' => $mail,
                    'customers_action' => 'unsubscribe',
                    'ip_address' => 'Cleverreach',
                    'date_added' => 'now()'
                  );
                  xtc_db_perform(TABLE_NEWSLETTER_RECIPIENTS_HISTORY, $sql_data_array);
                }
                break;
            }
          } else {
            throw new Exception('CleverReach authorization failed');
          }
        } catch (Throwable $e) {
          // the event was not processed, so it gets no success status
          // no exception object or message, they can hold the API credentials and the address
          $LoggingManager->log('ERROR', 'CleverReach webhook failed', array('type' => get_class($e), 'code' => $e->getCode(), 'file' => $e->getFile(), 'line' => $e->getLine()));
          http_response_code(500);
        }
      }
    }
  }
