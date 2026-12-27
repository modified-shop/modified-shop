<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  function xtc_revert_order_bookings($order_id, $orders_products_id = 0) {
    if ((int)$order_id < 1) {
      return;
    }

    $bookings_where = '';
    if ((int)$orders_products_id > 0) {
      // a single position only gives back its specials quantity
      $bookings_where = " AND orders_products_id = '".(int)$orders_products_id."'
                          AND class = 'specials'";
    }

    $bookings_query = xtc_db_query("SELECT *
                                      FROM ".TABLE_ORDERS_BOOKINGS."
                                     WHERE orders_id = '".(int)$order_id."'
                                       AND class IN ('ot_gv', 'specials')
                                       AND value != 0
                                           ".$bookings_where);
    // Read the result before issuing writes on the same connection. The
    // legacy mysqli wrapper can surface a failed write again on the next fetch.
    $pending_bookings = array();
    while ($booking = xtc_db_fetch_array($bookings_query)) {
      $pending_bookings[] = $booking;
    }
    foreach ($pending_bookings as $bookings) {
      if ($bookings['class'] === 'ot_gv') {
        // For ot_gv, a dated open booking needs reconciliation before another attempt.
        if (isset($bookings['reference_date'])) {
          return false;
        }
        $gv_credit = number_format((float)$bookings['value'], 4, '.', '');
        // Both rows must roll back together if the credit fails.
        $engine_query = xtc_db_query("SHOW TABLE STATUS
                                       WHERE Name IN ('".xtc_db_input(TABLE_ORDERS_BOOKINGS)."', '".xtc_db_input(TABLE_COUPON_GV_CUSTOMER)."')", 'db_link', $engine_info);
        if ($engine_query === false || xtc_db_num_rows($engine_query) != 2) {
          return false;
        }
        $transactional = true;
        while ($table = xtc_db_fetch_array($engine_query)) {
          if (!isset($table['Engine']) || strcasecmp($table['Engine'], 'InnoDB') != 0) {
            $transactional = false;
          }
        }
        if ($transactional) {
          $reverted = xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS." ob
                                      JOIN ".TABLE_COUPON_GV_CUSTOMER." gv
                                        ON gv.customer_id = ob.reference_id
                                       SET gv.amount = gv.amount + ".$gv_credit.",
                                           ob.value = 0
                                     WHERE ob.orders_bookings_id = '".(int)$bookings['orders_bookings_id']."'
                                       AND ob.reference_id = '".(int)$bookings['reference_id']."'
                                       AND ob.class = 'ot_gv'
                                       AND ob.reference_date IS NULL
                                       AND ob.value = ".$gv_credit."
                                       AND gv.amount + ".$gv_credit." BETWEEN -99999999999.9999 AND 99999999999.9999", 'db_link', $revert_info);
          if ($reverted === false) {
            return false;
          }
          continue;
        }
        // Without a shared transaction, keep the amount until the credit is confirmed.
        $wallet_where = " WHERE customer_id = '".(int)$bookings['reference_id']."'
                           AND amount + ".$gv_credit." BETWEEN -99999999999.9999 AND 99999999999.9999";
        $booking_where = " WHERE orders_bookings_id = '".(int)$bookings['orders_bookings_id']."'
                            AND class = 'ot_gv'
                            AND reference_id = '".(int)$bookings['reference_id']."'
                            AND value = ".$gv_credit;
        $claimed = xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                                    SET reference_date = now()".$booking_where."
                                    AND reference_date IS NULL
                                    AND EXISTS (SELECT 1 FROM ".TABLE_COUPON_GV_CUSTOMER.$wallet_where.")", 'db_link', $claim_info);
        if ($claimed === false || !is_array($claim_info) || $claim_info['affected_rows'] != 1) {
          return false;
        }

        $refunded = xtc_db_query("UPDATE ".TABLE_COUPON_GV_CUSTOMER."
                                     SET amount = amount + ".$gv_credit.$wallet_where, 'db_link', $refund_info);
        if ($refunded === false || !is_array($refund_info) || $refund_info['success'] !== true) {
          // A non-transactional write can take effect despite an error. Never infer it from the balance.
          return false;
        }
        if ($refund_info['affected_rows'] == 0) {
          // Only a confirmed no-op is safe to retry automatically.
          xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                           SET reference_date = NULL".$booking_where, 'db_link', $release_info);
          return false;
        }
        $settled = xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                                    SET value = 0, reference_date = NULL".$booking_where, 'db_link', $settle_info);
        if ($settled === false || !is_array($settle_info) || $settle_info['affected_rows'] != 1) {
          return false;
        }
        continue;
      }

      // Claim each special once.
      xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                       SET value = 0
                     WHERE orders_bookings_id = '".(int)$bookings['orders_bookings_id']."'
                       AND value != 0", 'db_link', $claim_info);
      if (!is_array($claim_info) || $claim_info['affected_rows'] != 1) {
        continue;
      }

      switch ($bookings['class']) {
        case 'specials':
          // the creation date stored at checkout tells the special from a later one that got its id again
          $reference_date = ((isset($bookings['reference_date']) && xtc_not_null($bookings['reference_date'])) ? "'".xtc_db_input($bookings['reference_date'])."'" : 'NULL');
          // only a special the checkout switched off comes back on, and only within its dates
          // quantity 0 means unlimited, an active one stays so
          xtc_db_query("UPDATE ".TABLE_SPECIALS."
                           SET status = IF(status = '0'
                                           AND specials_sold_out = '1'
                                           AND specials_quantity + ".(int)$bookings['value']." > 0
                                           AND (start_date <= now() OR start_date IS NULL OR start_date = 0)
                                           AND (expires_date >= now() OR expires_date IS NULL OR expires_date = 0), '1', status),
                               specials_quantity = specials_quantity + ".(int)$bookings['value']."
                         WHERE specials_id = '".(int)$bookings['reference_id']."'
                           AND NOT (status = '1' AND specials_quantity = 0)
                           AND specials_date_added <=> ".$reference_date, 'db_link', $specials_info);
          // a special that got the id of the original again is left alone
          if (!is_array($specials_info) || $specials_info['affected_rows'] != 1) {
            break;
          }
          // the mark only belongs to an inactive special
          xtc_db_query("UPDATE ".TABLE_SPECIALS."
                           SET specials_sold_out = '0'
                         WHERE specials_id = '".(int)$bookings['reference_id']."'
                           AND specials_sold_out = '1'
                           AND status = '1'", 'db_link', $active_info);
          if (is_array($active_info) && $active_info['affected_rows'] == 1) {
            // the special is on again, so modules like zettle can send its price
            $specials_query = xtc_db_query("SELECT specials_id,
                                                   products_id
                                              FROM ".TABLE_SPECIALS."
                                             WHERE specials_id = '".(int)$bookings['reference_id']."'");
            $specials = xtc_db_fetch_array($specials_query);
            foreach(auto_include(DIR_FS_CATALOG.'includes/extra/modules/revert_order_bookings_specials/','php') as $file) require ($file);
          }
          break;
      }
    }

    if ((int)$orders_products_id > 0) {
      return true;
    }
    // Keep an order with an unreturned wallet debit available for another attempt.
    $open_query = xtc_db_query("SELECT orders_bookings_id
                                  FROM ".TABLE_ORDERS_BOOKINGS."
                                 WHERE orders_id = '".(int)$order_id."'
                                   AND class = 'ot_gv'
                                   AND value != 0
                                 LIMIT 1");
    if ($open_query === false || xtc_db_num_rows($open_query) > 0) {
      return false;
    }
    xtc_db_query("DELETE FROM ".TABLE_COUPON_REDEEM_TRACK."
                        WHERE order_id = '".(int)$order_id."'");
    return true;
  }
?>