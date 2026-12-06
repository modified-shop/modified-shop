<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  require_once(DIR_FS_INC.'xtc_expire_whos_online.inc.php');

  function cron_whos_online_maintenance() {
    $xx_mins_ago = xtc_expire_whos_online(true);

    // storefront requests skip their own cleanup until the next run is due plus one expiry time for a late run,
    // a deactivated or stopped task lets the time run out and the storefront cleans up again
    $task_query = xtc_db_query("SELECT time_next
                                  FROM ".TABLE_SCHEDULED_TASKS."
                                 WHERE tasks = 'whos_online_maintenance'
                                   AND status = 1");
    if (xtc_db_num_rows($task_query) > 0) {
      $task = xtc_db_fetch_array($task_query);
      $active_until = (int)$task['time_next'] + (time() - $xx_mins_ago);
      xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                       SET configuration_value = '".$active_until."'
                     WHERE configuration_key = 'WHOS_ONLINE_TASK_ACTIVE_UNTIL'");
    }

    return true;
  }
