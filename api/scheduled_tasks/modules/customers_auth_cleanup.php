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
  function customers_auth_cleanup_support_links($now) {
    $link_query = xtc_db_query("SELECT customers_id, token_hash, target_email
                                  FROM ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                                 WHERE request_type = 'support_link'
                                   AND token_hash != ''
                                   AND expires IS NOT NULL
                                   AND expires < ".CustomersAuthTime::sql($now));
    $links = array();
    while ($link = xtc_db_fetch_array($link_query)) {
      $links[] = $link;
    }

    foreach ($links as $link) {
      // the conditional update lets only one run log the link, and not a link that was replaced meanwhile
      xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                       SET token_hash = '',
                           expires = NULL
                     WHERE customers_id = '".(int)$link['customers_id']."'
                       AND request_type = 'support_link'
                       AND token_hash = '".xtc_db_input($link['token_hash'])."'
                       AND expires < ".CustomersAuthTime::sql($now));
      if ((int)xtc_db_affected_rows() === 1) {
        xtc_db_query("INSERT INTO ".TABLE_CUSTOMERS_AUTH_SUPPORT_LOG."
                        (customers_id, admin_id, action, reason, target_email, date_added)
                      VALUES
                        ('".(int)$link['customers_id']."', 0, 'expired', '', '".xtc_db_input($link['target_email'])."', ".CustomersAuthTime::sql($now).")");
      }
    }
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
                                               WHERE c.customers_id = ".$table.".customers_id)");
        if ((int)xtc_db_affected_rows() < 1) {
          break;
        }
      }
    }
  }

  function cron_customers_auth_cleanup() {
    // runs also while the sign-in is off; the cronjob does not load the classes by itself
    require_once(DIR_FS_EXTERNAL.'customers_auth/autoload.php');

    $now = time();
    $deadline = microtime(true) + 10;

    customers_auth_cleanup_support_links($now);

    xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                        WHERE expires IS NOT NULL
                          AND expires < ".CustomersAuthTime::sql($now));

    xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_AUTH_LIMITS."
                        WHERE (blocked_until IS NULL OR blocked_until < ".CustomersAuthTime::sql($now).")
                          AND (first_time IS NULL OR first_time < ".CustomersAuthTime::sql($now - 86400).")");

    $months = ((int)MODULE_CUSTOMERS_AUTH_LOG_MONTHS > 0) ? min(120, (int)MODULE_CUSTOMERS_AUTH_LOG_MONTHS) : 24;
    xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_AUTH_SUPPORT_LOG."
                        WHERE date_added < ".CustomersAuthTime::sql($now - ($months * 30 * 86400)));

    customers_auth_cleanup_orphans($deadline);

    return true;
  }
?>
