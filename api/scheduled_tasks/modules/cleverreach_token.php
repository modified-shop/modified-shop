<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // a shop without newsletter traffic would lose the CleverReach connection when the refresh token runs out,
  // a module switched off for a while keeps it too
  function cron_cleverreach_token() {
    if (!defined('MODULE_CLEVERREACH_STATUS')) {
      return true;
    }

    // include needed classes
    require_once(DIR_FS_EXTERNAL.'CleverReach/classes/cleverreach_connection.php');

    $cleverreach = new cleverreach_connection();
    return $cleverreach->renew_due();
  }
