<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  if (defined('MODULE_CLEVERREACH_STATUS') && MODULE_CLEVERREACH_STATUS == 'true') {
    // include needed classes
    require_once(DIR_FS_CATALOG.'includes/classes/cleverreach_connection.php');

    // a failure ends up in the newsletter class
    $cleverreach = new cleverreach_connection();
    $apiManager = $cleverreach->api();

    if ($apiManager !== null) {
      $result = $apiManager->deleteSubscriber($mail, MODULE_CLEVERREACH_GROUP);
      // the adapter returns a rejected request as data; a receiver that is already gone counts as removed
      if (isset($result['error']) && (!isset($result['error']['code']) || $result['error']['code'] != 404)) {
        throw new Exception('CleverReach unsubscribe rejected', ((isset($result['error']['code'])) ? (int)$result['error']['code'] : 0));
      }
    } elseif ($cleverreach->status() != 'none') {
      // the address would stay subscribed at CleverReach, so the shop keeps it subscribed as well;
      // without a connection there is no CleverReach account to keep in step, like a switched off module
      throw new Exception('CleverReach authorization failed');
    }
  }
