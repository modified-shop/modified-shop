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
    require_once(DIR_FS_EXTERNAL.'CleverReach/classes/cleverreach_connection.php');

    // a failure ends up in the newsletter class; without a connection there is no CleverReach account to keep in step, like a switched off module
    $cleverreach = new cleverreach_connection();
    if ($cleverreach->status() != 'none' && $cleverreach->remove_receiver($mail) !== true) {
      // the address would stay subscribed at CleverReach, so the shop keeps it subscribed as well
      throw new Exception('CleverReach unsubscribe rejected');
    }
  }
