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
          // changes made by this shop come back as events and are already booked
          if (isset($data['updated']['clientUuid']) && PayPalZettle::isOwnClient($data['updated']['clientUuid'])) {
            break;
          }

          if (xtc_db_query("DELETE FROM ".TABLE_PAYPAL_ZETTLE_EVENTS." WHERE booked IN (0, 1) AND date_added < (NOW() - INTERVAL 7 DAY)") === false) {
            header('HTTP/1.1 500 Internal Server Error');
            break;
          }

          $engine_query = xtc_db_query("SELECT COUNT(*) AS transactional_tables
                                         FROM information_schema.TABLES
                                        WHERE TABLE_SCHEMA = DATABASE()
                                          AND TABLE_NAME IN ('".xtc_db_input(TABLE_PRODUCTS)."',
                                                             '".xtc_db_input(TABLE_PAYPAL_ZETTLE_EVENTS)."')
                                          AND ENGINE = 'InnoDB'");
          if ($engine_query === false || !($engines = xtc_db_fetch_array($engine_query))) {
            header('HTTP/1.1 500 Internal Server Error');
            break;
          }
          $transactional = ((int)$engines['transactional_tables'] === 2);

          $event_failed = false;
          foreach ($data['balanceBefore'] as $k => $inventory) {
            $event_hash = sha1($request['payload'].'-'.$k);
            $balance = (float)$data['balanceAfter'][$k]['balance'];
            $quantity = (float)($balance - $inventory['balance']);
            $delta = (($quantity > 0) ? '+ ' : '- ').abs($quantity);
            $uuid = xtc_db_input($inventory['productUuid']);

            if (xtc_db_query("INSERT IGNORE INTO ".TABLE_PAYPAL_ZETTLE_EVENTS." (event_hash, date_added) VALUES ('".$event_hash."', NOW())") === false) {
              $event_failed = true;
              continue;
            }

            if ($transactional) {
              // Book and close the receipt in the same statement, including unchanged or unmapped stock.
              if (xtc_db_query("UPDATE ".TABLE_PAYPAL_ZETTLE_EVENTS." pze
                               LEFT JOIN ".TABLE_PAYPAL_ZETTLE_TO_PRODUCTS." pz2p
                                      ON pz2p.stock = 1 AND pz2p.products_uuid = '".$uuid."'
                               LEFT JOIN ".TABLE_PRODUCTS." p ON p.products_id = pz2p.products_id
                                     SET pze.booked = 1,
                                         p.products_quantity = IF(p.products_quantity != '".$balance."',
                                                                  p.products_quantity ".$delta.", p.products_quantity)
                                   WHERE pze.event_hash = '".$event_hash."' AND pze.booked = 0") === false) {
                $event_failed = true;
              }
              continue;
            }

            // Claim before a nontransactional write. A pending claim needs stock reconciliation after a failure.
            if (xtc_db_query("UPDATE ".TABLE_PAYPAL_ZETTLE_EVENTS." SET booked = 2 WHERE event_hash = '".$event_hash."' AND booked = 0", 'db_link', $claim) === false) {
              $event_failed = true;
              continue;
            }
            if ($claim['affected_rows'] != 1) {
              $receipt_query = xtc_db_query("SELECT booked FROM ".TABLE_PAYPAL_ZETTLE_EVENTS." WHERE event_hash = '".$event_hash."'");
              $receipt = ($receipt_query === false) ? false : xtc_db_fetch_array($receipt_query);
              if (!isset($receipt['booked']) || (int)$receipt['booked'] !== 1) {
                $event_failed = true;
              }
              continue;
            }

            if (xtc_db_query("UPDATE ".TABLE_PRODUCTS." p
                                JOIN ".TABLE_PAYPAL_ZETTLE_TO_PRODUCTS." pz2p ON pz2p.products_id = p.products_id
                                 SET p.products_quantity = p.products_quantity ".$delta."
                               WHERE pz2p.stock = 1 AND pz2p.products_uuid = '".$uuid."'
                                 AND p.products_quantity != '".$balance."'") === false
                || xtc_db_query("UPDATE ".TABLE_PAYPAL_ZETTLE_EVENTS." SET booked = 1 WHERE event_hash = '".$event_hash."' AND booked = 2") === false
                )
            {
              $event_failed = true;
            }
          }

          if ($event_failed === true) {
            header('HTTP/1.1 500 Internal Server Error');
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