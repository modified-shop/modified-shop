<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  require_once(DIR_FS_INC.'xtc_order_booking.inc.php');

  // false when something stays booked because its record could not be claimed or the redemption not removed, a second
  // revert gives it back; also when a statement failed or a record could not leave its revert, it stays in doubt and the
  // order in sight
  function xtc_revert_order_bookings($order_id, $orders_products_id = 0) {
    if ((int)$order_id < 1) {
      return true;
    }

    // without the columns a record given back keeps value 0; without an answer nothing is given back,
    // value 0 would not tell a migrated record given back
    $tracked = xtc_order_bookings_tracked();
    if ($tracked === null) {
      return false;
    }

    $reverted = true;

    $bookings_where = '';
    if ($tracked === true) {
      // a kept record of a removed order whose number came again is not this order's
      $bookings_where .= " AND ".xtc_order_bookings_since_order($order_id);
    }
    if ((int)$orders_products_id > 0) {
      // a single position only gives back its specials quantity
      $bookings_where .= " AND orders_products_id = '".(int)$orders_products_id."'
                          AND class = 'specials'";
    } else {
      $coupon_fresh = array();
      $coupon_claimed = true;
      if ($tracked === true) {
        // a record not yet in its revert had no redemption when none is found; one already in it may have lost it in
        // the attempt that ended
        $coupon_query = xtc_db_query("SELECT orders_bookings_id
                                        FROM ".TABLE_ORDERS_BOOKINGS."
                                       WHERE orders_id = '".(int)$order_id."'
                                             ".$bookings_where."
                                         AND class = 'coupon'
                                         AND state IN ('".ORDER_BOOKING_STATE_WORKING."', '".ORDER_BOOKING_STATE_DONE."')");
        while ($coupon_query !== false && $coupon_booking = xtc_db_fetch_array($coupon_query)) {
          $coupon_fresh[] = (int)$coupon_booking['orders_bookings_id'];
        }
        // removing the redemption can be repeated, so a record an abort left in progress is taken along
        xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                         SET state = '".ORDER_BOOKING_STATE_REVERTING."',
                             last_modified = now()
                       WHERE orders_id = '".(int)$order_id."'
                             ".$bookings_where."
                         AND class = 'coupon'
                         AND state IN ('".ORDER_BOOKING_STATE_WORKING."', '".ORDER_BOOKING_STATE_DONE."', '".ORDER_BOOKING_STATE_REVERTING."', '".ORDER_BOOKING_STATE_REVERT_UNCLEAR."')", 'db_link', $coupon_claim_info);
        // a redemption whose record did not move stays, so the record still tells it is booked
        $coupon_claimed = (is_array($coupon_claim_info) && $coupon_claim_info['success'] === true);
      }
      if ($coupon_claimed === false) {
        $reverted = false;
      } else {
        // a redemption kept from a removed order whose number came again is older than this order, without the order
        // none is removed, as with the records
        xtc_db_query("DELETE FROM ".TABLE_COUPON_REDEEM_TRACK."
                            WHERE order_id = '".(int)$order_id."'
                                  ".(($tracked === true) ? "AND redeem_date >= (SELECT COALESCE(date_purchased, '1000-01-01 00:00:00') FROM ".TABLE_ORDERS." WHERE orders_id = '".(int)$order_id."')" : ''), 'db_link', $coupon_info);
        // the removal can be repeated, a second revert takes the records in doubt along; without the order it finds
        // no date to tell its redemption
        if (!is_array($coupon_info) || $coupon_info['success'] !== true) {
          $reverted = false;
        }
        if ($tracked === true) {
          // no redemption left to remove means none was written, a failed statement leaves it in doubt
          if (xtc_order_booking_settle($coupon_fresh, xtc_order_booking_outcome($coupon_info)) !== true) {
            $reverted = false;
          }
          // for one already in its revert a missing redemption may be the removal of the attempt that ended
          xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                           SET state = '".((xtc_order_booking_outcome($coupon_info) == ORDER_BOOKING_STATE_REVERTED) ? ORDER_BOOKING_STATE_REVERTED : ORDER_BOOKING_STATE_REVERT_UNCLEAR)."',
                               last_modified = now()
                         WHERE orders_id = '".(int)$order_id."'
                               ".$bookings_where."
                           AND class = 'coupon'
                           AND state = '".ORDER_BOOKING_STATE_REVERTING."'", 'db_link', $coupon_settle_info);
          if (!is_array($coupon_settle_info) || $coupon_settle_info['success'] !== true) {
            $reverted = false;
          }
        }
      }
    }

    if ($tracked === true) {
      xtc_order_booking_doubt($order_id, array('ot_gv', 'specials'), $orders_products_id);
    }

    $bookings_query = xtc_db_query("SELECT *
                                      FROM ".TABLE_ORDERS_BOOKINGS."
                                     WHERE orders_id = '".(int)$order_id."'
                                       AND class IN ('ot_gv', 'specials')
                                       AND ".(($tracked === true) ? "state = '".ORDER_BOOKING_STATE_DONE."'" : "value != 0")."
                                           ".$bookings_where);
    if ($bookings_query === false) {
      $reverted = false;
    }
    while ($bookings_query !== false && $bookings = xtc_db_fetch_array($bookings_query)) {
      // a record given back is claimed first, so neither a second run nor the order editor gives it twice
      if ($tracked === true) {
        if (xtc_order_booking_claim($bookings['orders_bookings_id']) !== true) {
          $reverted = false;
          continue;
        }
      } else {
        xtc_db_query("UPDATE ".TABLE_ORDERS_BOOKINGS."
                         SET value = 0
                       WHERE orders_bookings_id = '".(int)$bookings['orders_bookings_id']."'
                         AND value != 0", 'db_link', $claim_info);
        if (!is_array($claim_info) || $claim_info['affected_rows'] != 1) {
          if (!is_array($claim_info) || $claim_info['success'] !== true) {
            $reverted = false;
          }
          continue;
        }
      }

      $settle_state = ORDER_BOOKING_STATE_REVERT_UNCLEAR;
      $settled = false;
      switch ($bookings['class']) {
        case 'ot_gv':
          xtc_db_query("UPDATE ".TABLE_COUPON_GV_CUSTOMER."
                           SET amount = amount + ".number_format((float)$bookings['value'], 4, '.', '')."
                         WHERE customer_id = '".(int)$bookings['reference_id']."'", 'db_link', $gv_info);
          $settle_state = xtc_order_booking_outcome($gv_info);
          if ($settle_state == ORDER_BOOKING_STATE_REVERT_UNCLEAR) {
            $reverted = false;
          }
          break;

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
          // a special that got the id of the original again is left alone, a changed one takes nothing back
          if (!is_array($specials_info) || $specials_info['affected_rows'] != 1) {
            if (is_array($specials_info) && $specials_info['success'] === true) {
              $settle_state = ORDER_BOOKING_STATE_CANCELLED;
            } else {
              $reverted = false;
            }
            break;
          }
          $settle_state = ORDER_BOOKING_STATE_REVERTED;
          if ($tracked === true) {
            // the quantity is back, a failing hook below must not leave the record in its revert
            $settled = true;
            if (xtc_order_booking_settle($bookings['orders_bookings_id'], $settle_state) !== true) {
              $reverted = false;
            }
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

      // a record that stays in its revert is in doubt, the order stays with it
      if ($tracked === true && $settled !== true && xtc_order_booking_settle($bookings['orders_bookings_id'], $settle_state) !== true) {
        $reverted = false;
      }
    }

    return $reverted;
  }
?>