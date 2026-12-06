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
    $started = time();
    $xx_mins_ago = xtc_expire_whos_online(true);

    // the run counts by its result: no expired row left and the time stored
    $expired_query = xtc_db_query("SELECT session_id
                                     FROM ".TABLE_WHOS_ONLINE."
                                    WHERE time_last_click < '".$xx_mins_ago."'
                                    LIMIT 1");
    if ($expired_query === false || xtc_db_num_rows($expired_query) > 0) {
      return false;
    }

    // without the configuration row the storefront keeps its own cleanup
    if (!defined('WHOS_ONLINE_TASK_ACTIVE_UNTIL')) {
      return false;
    }

    $time_last_click = 900;
    if (defined('WHOS_ONLINE_TIME_LAST_CLICK')) {
      $time_last_click = (int)WHOS_ONLINE_TIME_LAST_CLICK;
    }

    // storefront requests skip their own cleanup until the next run is due plus one expiry time for a late run,
    // a deactivated or stopped task lets the time run out and the storefront cleans up again
    $task_query = xtc_db_query("SELECT time_next
                                  FROM ".TABLE_SCHEDULED_TASKS."
                                 WHERE tasks = 'whos_online_maintenance'
                                   AND status = 1");
    if ($task_query === false) {
      return false;
    }
    if (xtc_db_num_rows($task_query) > 0) {
      $task = xtc_db_fetch_array($task_query);
      // the scheduler stores the next run before it starts the task, an older time means that failed
      if ((int)$task['time_next'] <= $started) {
        return false;
      }
      $active_until = (int)$task['time_next'] + $time_last_click;
      $stored = xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                                 SET configuration_value = '".$active_until."'
                               WHERE configuration_key = 'WHOS_ONLINE_TASK_ACTIVE_UNTIL'");
      if ($stored === false) {
        return false;
      }
    }

    return true;
  }
