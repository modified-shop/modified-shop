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

    $time_last_click = 900;
    if (defined('WHOS_ONLINE_TIME_LAST_CLICK')) {
      $time_last_click = (int)WHOS_ONLINE_TIME_LAST_CLICK;
    }

    // a row the update could not create is created here, every run tries again
    if (!defined('WHOS_ONLINE_TASK_ACTIVE_UNTIL')) {
      xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION." (configuration_key, configuration_value, configuration_group_id, sort_order, date_added)
                         VALUES ('WHOS_ONLINE_TASK_ACTIVE_UNTIL', '0', 6, 0, NOW())
                    ON DUPLICATE KEY UPDATE configuration_key = configuration_key");
    }

    // storefront requests skip their own cleanup until the next run is due plus one expiry time for a late run,
    // a deactivated or stopped task lets the time run out and the storefront cleans up again
    $task_query = xtc_db_query("SELECT time_next
                                  FROM ".TABLE_SCHEDULED_TASKS."
                                 WHERE tasks = 'whos_online_maintenance'
                                   AND status = 1");
    if ($task_query === false || xtc_db_num_rows($task_query) < 1) {
      return false;
    }
    $task = xtc_db_fetch_array($task_query);

    // the scheduler stores the next run before it starts the task, an older time means that failed
    $time_next = (int)$task['time_next'];
    if ($time_next <= $started) {
      return false;
    }
    $active_until = $time_next + $time_last_click;

    // a task deactivated or dispatched again since the select keeps the stored time
    xtc_db_query("UPDATE ".TABLE_CONFIGURATION." c,
                         ".TABLE_SCHEDULED_TASKS." t
                     SET c.configuration_value = '".$active_until."'
                   WHERE c.configuration_key = 'WHOS_ONLINE_TASK_ACTIVE_UNTIL'
                     AND t.tasks = 'whos_online_maintenance'
                     AND t.status = 1
                     AND t.time_next = '".$time_next."'");

    $stored_query = xtc_db_query("SELECT configuration_value
                                    FROM ".TABLE_CONFIGURATION."
                                   WHERE configuration_key = 'WHOS_ONLINE_TASK_ACTIVE_UNTIL'");
    $stored = xtc_db_fetch_array($stored_query);

    return (is_array($stored) && (int)$stored['configuration_value'] == $active_until);
  }
