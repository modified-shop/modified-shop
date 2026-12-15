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
      $apiManager->deleteSubscriber($mail, MODULE_CLEVERREACH_GROUP);
    }
  }
