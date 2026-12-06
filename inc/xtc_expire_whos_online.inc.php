<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // deletes by primary key, the order in which the click of a visitor locks its row; a delete over the time index deadlocks with that click on InnoDB
  // 100 rows a call, with $all until no expired row is left; returns the expiry limit it used
  function xtc_expire_whos_online($all = false) {
    $time_last_click = 900;
    if (defined('WHOS_ONLINE_TIME_LAST_CLICK')) {
      $time_last_click = (int)WHOS_ONLINE_TIME_LAST_CLICK;
    }
    $xx_mins_ago = (time() - $time_last_click);

    // the scheduled task whos_online_maintenance sets this time, until then it removes the expired rows for the storefront
    if ($all !== true
        && defined('WHOS_ONLINE_TASK_ACTIVE_UNTIL')
        && time() < (int)WHOS_ONLINE_TASK_ACTIVE_UNTIL
        )
    {
      return $xx_mins_ago;
    }

    do {
      $session_ids = array();
      $expired_query = xtc_db_query("SELECT session_id
                                       FROM " . TABLE_WHOS_ONLINE . "
                                      WHERE time_last_click < '" . $xx_mins_ago . "'
                                      LIMIT 100");
      while ($expired = xtc_db_fetch_array($expired_query)) {
        $session_ids[] = xtc_db_input($expired['session_id']);
      }
      if (count($session_ids) < 1) {
        break;
      }

      // the select locks nothing, a visitor who clicked since then keeps the row
      // without the hint the optimizer may still pick the time index or a full scan, the hint needs the multi-table form
      $deleted = xtc_db_query("DELETE wo
                                 FROM " . TABLE_WHOS_ONLINE . " wo FORCE INDEX (PRIMARY)
                                WHERE wo.session_id IN ('" . implode("', '", $session_ids) . "')
                                  AND wo.time_last_click < '" . $xx_mins_ago . "'");
    } while ($all === true && count($session_ids) == 100 && $deleted !== false);

    return $xx_mins_ago;
  }
