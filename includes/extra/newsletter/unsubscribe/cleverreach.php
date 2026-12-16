<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  use CleverReach\ApiManager;
  use CleverReach\Http\Guzzle as HttpAdapter;
 
  // without credentials there is no CleverReach account to keep in step, like a switched off module
  if (defined('MODULE_CLEVERREACH_STATUS') && MODULE_CLEVERREACH_STATUS == 'true'
      && MODULE_CLEVERREACH_CLIENT_ID != '' && MODULE_CLEVERREACH_SECRET != ''
      )
  {
    //include needed functions
    require_once(DIR_FS_EXTERNAL.'GuzzleHttp/functions_include.php');
    require_once(DIR_FS_EXTERNAL.'GuzzleHttp/Promise/functions_include.php');
    require_once(DIR_FS_EXTERNAL.'GuzzleHttp/Psr7/functions_include.php');
    
    require_once(DIR_FS_EXTERNAL.'CleverReach/autoload.php');
       
    // a slow API must not hold the shop request, a failure ends up in the newsletter class
    $cleverreach_adapter_config = array('connect_timeout' => 5, 'timeout' => 10);
    $httpAdapter = new HttpAdapter(array('adapter_config' => $cleverreach_adapter_config));
    
    $response = $httpAdapter->authorize(MODULE_CLEVERREACH_CLIENT_ID, MODULE_CLEVERREACH_SECRET);
    
    if (isset($response['access_token'])) {
      $httpAdapter = new HttpAdapter(array('access_token' => $response['access_token'], 'adapter_config' => $cleverreach_adapter_config));
    
      $apiManager = new ApiManager($httpAdapter);
        
      $result = $apiManager->deleteSubscriber($mail, MODULE_CLEVERREACH_GROUP);
      // the adapter returns a rejected request as data; a receiver that is already gone counts as removed
      if (isset($result['error']) && (!isset($result['error']['code']) || $result['error']['code'] != 404)) {
        throw new Exception('CleverReach unsubscribe rejected', ((isset($result['error']['code'])) ? (int)$result['error']['code'] : 0));
      }
    } else {
      // the address would stay subscribed at CleverReach, so the shop keeps it subscribed as well
      throw new Exception('CleverReach authorization failed');
    }
  }
