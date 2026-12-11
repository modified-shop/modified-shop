<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // rows of deleted customers: a reused ID would inherit passkeys, TOTP and codes; the support log is kept
  // Works in small batches and stops at the deadline, the next run goes on. Every table gets one batch per run,
  // so a slow first table does not hold up the others. False when a read or a delete fails.
  function customers_auth_cleanup_orphans($deadline) {
    $tables = array('TABLE_CUSTOMERS_AUTH', 'TABLE_CUSTOMERS_AUTH_PASSKEYS', 'TABLE_CUSTOMERS_AUTH_RECOVERY_CODES', 'TABLE_CUSTOMERS_AUTH_REQUESTS');

    $ok = true;
    foreach ($tables as $name) {
      $table = constant($name);
      // a support link with an expiry waits for its log entry, after it the next run removes the row
      $keep = (($name == 'TABLE_CUSTOMERS_AUTH_REQUESTS') ? " AND (".$table.".request_type != 'support_link' OR ".$table.".expires IS NULL)" : '');

      do {
        $orphan_query = xtc_db_query("SELECT DISTINCT ".$table.".customers_id
                                        FROM ".$table."
                                   LEFT JOIN ".TABLE_CUSTOMERS." c
                                          ON c.customers_id = ".$table.".customers_id
                                       WHERE c.customers_id IS NULL".$keep."
                                       LIMIT 200");
        $ids = array();
        while ($orphan = xtc_db_fetch_array($orphan_query)) {
          $ids[] = (int)$orphan['customers_id'];
        }
        // the end gives null, a failed read false
        if ($orphan === false) {
          $ok = false;
          break;
        }
        if (count($ids) < 1) {
          break;
        }

        // checked again in the delete: the ID may have been given to a new customer meanwhile
        xtc_db_query("DELETE FROM ".$table."
                            WHERE customers_id IN (".implode(',', $ids).")".$keep."
                              AND NOT EXISTS (SELECT 1
                                                FROM ".TABLE_CUSTOMERS." c
                                               WHERE c.customers_id = ".$table.".customers_id)", 'db_link', $query_info);
        if ($query_info['success'] !== true) {
          $ok = false;
          break;
        }
        if ($query_info['affected_rows'] < 1) {
          break;
        }
      } while (microtime(true) < $deadline);
    }
    return $ok;
  }

  // the same time $months calendar months earlier; a day the month lacks becomes its last day, like MySQL does
  function customers_auth_cleanup_months_ago($now, $months) {
    $month = (int)date('n', $now) - (int)$months;
    $year = (int)date('Y', $now) + (int)floor(($month - 1) / 12);
    $month = ((($month - 1) % 12) + 12) % 12 + 1;
    $day = min((int)date('j', $now), (int)date('t', mktime(0, 0, 0, $month, 1, $year)));
    return mktime((int)date('G', $now), (int)date('i', $now), (int)date('s', $now), $month, $day, $year);
  }


  function cron_customers_auth_cleanup() {
    // runs also while the sign-in is off; the cronjob does not load the classes by itself
    require_once(DIR_FS_EXTERNAL.'customers_auth/autoload.php');

    $now = time();
    $deadline = microtime(true) + 10;

    // every step runs; a failed one makes the run fail and the next run repeats it
    $ok = CustomersAuthSupport::log_expired($now);

    // a request goes when its link is gone and its send counters no longer count; a support link only after its log entry
    xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                        WHERE (expires IS NULL OR (expires < ".CustomersAuthTime::sql($now)." AND request_type != 'support_link'))
                          AND (send_first IS NULL OR send_first < ".CustomersAuthTime::sql($now - CustomersAuthEmailLogin::SEND_WINDOW).")
                          AND (send_last IS NULL OR send_last < ".CustomersAuthTime::sql($now - CustomersAuthEmailLogin::SEND_GAP).")", 'db_link', $query_info);
    $ok = ($query_info['success'] === true && $ok);

    xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_AUTH_LIMITS."
                        WHERE (blocked_until IS NULL OR blocked_until < ".CustomersAuthTime::sql($now).")
                          AND (first_time IS NULL OR first_time < ".CustomersAuthTime::sql($now - 86400).")", 'db_link', $query_info);
    $ok = ($query_info['success'] === true && $ok);

    // an update may run the task before the settings of the module exist
    $months = (defined('MODULE_CUSTOMERS_AUTH_LOG_MONTHS') ? (int)MODULE_CUSTOMERS_AUTH_LOG_MONTHS : 0);
    $months = (($months > 0) ? min(120, $months) : 24);
    xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_AUTH_SUPPORT_LOG."
                        WHERE date_added < ".CustomersAuthTime::sql(customers_auth_cleanup_months_ago($now, $months)), 'db_link', $query_info);
    $ok = ($query_info['success'] === true && $ok);

    return (customers_auth_cleanup_orphans($deadline) && $ok);
  }
?>
