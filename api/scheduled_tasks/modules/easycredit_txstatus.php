<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  function cron_easycredit_txstatus() {
    $table_query = xtc_db_query("SHOW TABLES LIKE 'easycredit'");
    if ($table_query === false || xtc_db_num_rows($table_query) !== 1) {
      return false;
    }

    require_once(DIR_FS_EXTERNAL.'Teambank/classes/TeambankPayment.php');
    // the order mail needs the nova Smarty modifier and the shop texts, the callback bootstrap loads neither
    require_once(DIR_FS_INC.'xtc_date_short.inc.php');
    require_once(DIR_FS_CATALOG.'lang/'.$_SESSION['language'].'/'.$_SESSION['language'].'.php');

    $TeambankPayment = new TeambankPayment();

    return $TeambankPayment->process_pending_transactions();
  }
