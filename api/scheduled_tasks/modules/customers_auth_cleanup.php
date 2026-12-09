<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // an expired support link is logged once and its token is cleared; the account stays in state 1
  // false when a link is not logged yet: it keeps its expiry and the next run tries again
  function customers_auth_cleanup_support_links($now) {
    $link_query = xtc_db_query("SELECT customers_id, token_hash, expires, target_email
                                  FROM ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                                 WHERE request_type = 'support_link'
                                   AND expires IS NOT NULL
                                   AND expires < ".CustomersAuthTime::sql($now));
    if ($link_query === false) {
      return false;
    }
    $links = array();
    while ($link = xtc_db_fetch_array($link_query)) {
      $links[] = $link;
    }

    $ok = true;
    foreach ($links as $link) {
      $expires = CustomersAuthTime::unix($link['expires']);
      if ($expires < 2) {
        continue;
      }
      $row = "customers_id = '".(int)$link['customers_id']."' AND request_type = 'support_link'";

      // the conditional update lets only one run log the link, and not a link that was replaced meanwhile;
      // the changed expiry marks the claim, an empty token a link whose entry failed before
      xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                       SET token_hash = '',
                           expires = ".CustomersAuthTime::sql($expires - 1)."
                     WHERE ".$row."
                       AND token_hash = '".xtc_db_input($link['token_hash'])."'
                       AND expires = ".CustomersAuthTime::sql($expires), 'db_link', $query_info);
      if ($query_info['success'] !== true) {
        $ok = false;
        continue;
      }
      if ($query_info['affected_rows'] !== 1) {
        continue;
      }

      // an entry written after the expiry is this one: an earlier run stopped after it
      $logged_query = xtc_db_query("SELECT log_id
                                      FROM ".TABLE_CUSTOMERS_AUTH_SUPPORT_LOG."
                                     WHERE customers_id = '".(int)$link['customers_id']."'
                                       AND action = 'expired'
                                       AND date_added >= ".CustomersAuthTime::sql($expires)."
                                     LIMIT 1");
      if ($logged_query === false) {
        $ok = false;
        continue;
      }
      if (!is_array(xtc_db_fetch_array($logged_query))) {
        xtc_db_query("INSERT INTO ".TABLE_CUSTOMERS_AUTH_SUPPORT_LOG."
                        (customers_id, admin_id, action, reason, target_email, date_added)
                      VALUES
                        ('".(int)$link['customers_id']."', 0, 'expired', '', '".xtc_db_input($link['target_email'])."', ".CustomersAuthTime::sql($now).")", 'db_link', $query_info);
        if ($query_info['success'] !== true) {
          $ok = false;
          continue;
        }
      }

      xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                       SET expires = NULL
                     WHERE ".$row."
                       AND token_hash = ''
                       AND expires = ".CustomersAuthTime::sql($expires - 1), 'db_link', $query_info);
      if ($query_info['success'] !== true) {
        $ok = false;
      }
    }
    return $ok;
  }


  // rows of deleted customers: a reused ID would inherit passkeys, TOTP and codes; the support log is kept
  // Works in small batches and stops at the deadline, the next run goes on.
  function customers_auth_cleanup_orphans($deadline) {
    $tables = array('TABLE_CUSTOMERS_AUTH', 'TABLE_CUSTOMERS_AUTH_PASSKEYS', 'TABLE_CUSTOMERS_AUTH_RECOVERY_CODES', 'TABLE_CUSTOMERS_AUTH_REQUESTS');

    foreach ($tables as $name) {
      $table = constant($name);

      while (microtime(true) < $deadline) {
        $orphan_query = xtc_db_query("SELECT DISTINCT a.customers_id
                                        FROM ".$table." a
                                   LEFT JOIN ".TABLE_CUSTOMERS." c
                                          ON c.customers_id = a.customers_id
                                       WHERE c.customers_id IS NULL
                                       LIMIT 200");
        $ids = array();
        while ($orphan = xtc_db_fetch_array($orphan_query)) {
          $ids[] = (int)$orphan['customers_id'];
        }
        if (count($ids) < 1) {
          break;
        }

        // checked again in the delete: the ID may have been given to a new customer meanwhile
        xtc_db_query("DELETE FROM ".$table."
                            WHERE customers_id IN (".implode(',', $ids).")
                              AND NOT EXISTS (SELECT 1
                                                FROM ".TABLE_CUSTOMERS." c
                                               WHERE c.customers_id = ".$table.".customers_id)", 'db_link', $query_info);
        if ($query_info['affected_rows'] < 1) {
          break;
        }
      }
    }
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

    $ok = customers_auth_cleanup_support_links($now);

    // a request goes when its link is gone and its send counters no longer count; a support link only after its log entry
    xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                        WHERE (expires IS NULL OR (expires < ".CustomersAuthTime::sql($now)." AND request_type != 'support_link'))
                          AND (send_first IS NULL OR send_first < ".CustomersAuthTime::sql($now - CustomersAuthEmailLogin::SEND_WINDOW).")
                          AND (send_last IS NULL OR send_last < ".CustomersAuthTime::sql($now - CustomersAuthEmailLogin::SEND_GAP).")");

    xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_AUTH_LIMITS."
                        WHERE (blocked_until IS NULL OR blocked_until < ".CustomersAuthTime::sql($now).")
                          AND (first_time IS NULL OR first_time < ".CustomersAuthTime::sql($now - 86400).")");

    $months = ((int)MODULE_CUSTOMERS_AUTH_LOG_MONTHS > 0) ? min(120, (int)MODULE_CUSTOMERS_AUTH_LOG_MONTHS) : 24;
    xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_AUTH_SUPPORT_LOG."
                        WHERE date_added < ".CustomersAuthTime::sql(customers_auth_cleanup_months_ago($now, $months)));

    customers_auth_cleanup_orphans($deadline);

    return $ok;
  }
?>
