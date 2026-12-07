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
  
  // include needed functions
  require_once(DIR_FS_INC.'get_external_content.inc.php');

  // include needed classes
  require_once(DIR_FS_EXTERNAL.'paypal/classes/PayPalZettle.php');
  
  if (defined('MODULE_CATEGORIES_ZETTLE_CATEGORIES_STATUS')
      && MODULE_CATEGORIES_ZETTLE_CATEGORIES_STATUS == 'true'
      )
  {
    $request_json = get_external_content('php://input', 3, false);
    $request = json_decode($request_json, true);
  
    if (isset($request['payload'])) {
      // a new subscription sends a test message, it changes nothing
      if (isset($request['eventName']) && $request['eventName'] == 'TestMessage') {
        die();
      }

      // an incomplete request never reaches the key lookup, the timestamp has the ISO 8601 form of Zettle
      $signature = (isset($_SERVER['HTTP_X_IZETTLE_SIGNATURE']) ? $_SERVER['HTTP_X_IZETTLE_SIGNATURE'] : '');
      if (!is_string($signature)
          || !preg_match('/^[0-9a-fA-F]{64}\z/', $signature)
          || !is_string($request['payload'])
          || !isset($request['timestamp'])
          || !is_string($request['timestamp'])
          || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(\.\d+)?(Z|[+-]\d{2}:?\d{2})\z/', $request['timestamp'])
          )
      {
        header('HTTP/1.1 401 Unauthorized');
        die();
      }

      $signing_key = defined('MODULE_CATEGORIES_ZETTLE_CATEGORIES_SIGNING_KEY') ? MODULE_CATEGORIES_ZETTLE_CATEGORIES_SIGNING_KEY : '';
      $signed = ($signing_key != '' && PayPalZettle::isValidSignature($request, $signature, $signing_key));

      // no key yet, or the subscription was created again and signs with a new one: one lookup in 15 minutes.
      // Stored keys are read again after a day, a subscription that is gone or changed loses its key
      if (PayPalZettle::signingKeyLookupAllowed($signed === true)) {
        // Zettle waits 10 seconds for the answer to a delivery: the token and the list get 3 seconds each,
        // a redirect is not followed
        $PayPalZettle = new PayPalZettle(3, false);
        $lookup_key = $PayPalZettle->saveSigningKey();
        // without an answer from Zettle the stored keys decide
        if ($lookup_key !== false) {
          $signing_key = $lookup_key;
          $signed = ($signing_key != '' && PayPalZettle::isValidSignature($request, $signature, $signing_key));
        }
      }

      // Zettle repeats the event, so a missing key does not lose it
      if ($signed !== true) {
        header(($signing_key == '') ? 'HTTP/1.1 503 Service Unavailable' : 'HTTP/1.1 401 Unauthorized');
        die();
      }

      // deliveries end after about 73 hours, the booked events are kept for 7 days
      $event_time = strtotime($request['timestamp']);
      if ($event_time === false || $event_time < (time() - 4 * 86400)) {
        die();
      }

      $data = json_decode($request['payload'], true);

      // only the timestamp and the payload are signed, an event sent under another name is ignored
      if (!isset($request['eventName']) || !PayPalZettle::isEventPayload($request['eventName'], $data)) {
        die();
      }
      
      switch ($request['eventName']) {
        case 'InventoryBalanceChanged':
          if (isset($data['balanceBefore'])
              && is_array($data['balanceBefore'])
              && isset($data['balanceAfter'])
              && is_array($data['balanceAfter'])
              )
          {
            foreach ($data['balanceBefore'] as $k => $inventory) {
              $check_query = xtc_db_query("SELECT *
                                             FROM ".TABLE_PAYPAL_ZETTLE_TO_PRODUCTS." pz2p
                                             JOIN ".TABLE_PRODUCTS." p
                                                  ON p.products_id = pz2p.products_id
                                            WHERE pz2p.stock = 1
                                              AND pz2p.products_uuid = '".xtc_db_input($inventory['productUuid'])."'
                                              AND p.products_quantity != '".(float)$data['balanceAfter'][$k]['balance']."'");
              if (xtc_db_num_rows($check_query) > 0) {
                $check = xtc_db_fetch_array($check_query);
            
                $quantity = (float)($data['balanceAfter'][$k]['balance'] - $inventory['balance']);
            
                xtc_db_query("UPDATE ".TABLE_PRODUCTS."
                                 SET products_quantity = products_quantity ".(($quantity > 0) ? '+ ' : '- ').abs($quantity)."
                               WHERE products_id = '".(int)$check['products_id']."'");
              }
            }
          }
          break;
        
        case 'InventoryTrackingStarted':
          xtc_db_query("UPDATE ".TABLE_PAYPAL_ZETTLE_TO_PRODUCTS."
                           SET stock = 1
                         WHERE products_uuid = '".xtc_db_input($data['productUuid'])."'");
          break;
  
        case 'InventoryTrackingStopped':
          xtc_db_query("UPDATE ".TABLE_PAYPAL_ZETTLE_TO_PRODUCTS."
                           SET stock = 0
                         WHERE products_uuid = '".xtc_db_input($data['productUuid'])."'");
          break;
        
        case 'ProductDeleted':
          xtc_db_query("DELETE FROM ".TABLE_PAYPAL_ZETTLE_TO_PRODUCTS."
                              WHERE products_uuid = '".xtc_db_input($data['uuid'])."'");
          break;
      }  
    }
  }