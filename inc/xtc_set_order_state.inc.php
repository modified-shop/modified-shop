<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  require_once(DIR_FS_INC.'xtc_get_order_state.inc.php');

  // $from and $to hold 'checkout' and 'payment'; in $from null means any state, in $to it keeps the state.
  // Returns true only when this call changed the order, the caller decides which transitions are allowed.
  function xtc_set_order_state($orders_id, $from, $to, $actor, $reference = '') {
    // a state is an integer or a string of digits, anything else is none
    $state_value = function ($value) {
      return ((is_int($value) || (is_string($value) && ctype_digit($value))) ? (int)$value : false);
    };

    $states = array(
      'checkout' => array_map($state_value, array(
        ORDER_CHECKOUT_STATE_NONE,
        ORDER_CHECKOUT_STATE_CREATED,
        ORDER_CHECKOUT_STATE_BOOKED,
        ORDER_CHECKOUT_STATE_PARKED,
        ORDER_CHECKOUT_STATE_COMPLETING,
        ORDER_CHECKOUT_STATE_COMPLETED,
        ORDER_CHECKOUT_STATE_REVERTING,
        ORDER_CHECKOUT_STATE_REVERTED,
      )),
      'payment' => array_map($state_value, array(
        ORDER_PAYMENT_STATE_NONE,
        ORDER_PAYMENT_STATE_REQUESTED,
        ORDER_PAYMENT_STATE_CUSTOMER_ACTION,
        ORDER_PAYMENT_STATE_UNKNOWN,
        ORDER_PAYMENT_STATE_IN_REVIEW,
        ORDER_PAYMENT_STATE_AUTHORIZED,
        ORDER_PAYMENT_STATE_CAPTURED,
        ORDER_PAYMENT_STATE_DECLINED,
      )),
    );
    $columns = array(
      'checkout' => 'orders_checkout_state',
      'payment' => 'orders_payment_state',
    );

    if ((int)$orders_id < 1 || !is_array($from) || !is_array($to)) {
      return false;
    }

    $start = array();
    $target = array();
    foreach ($states as $key => $values) {
      if (isset($from[$key])) {
        // a value in $from that is no state matches nothing
        $start[$key] = array_map($state_value, (is_array($from[$key]) ? $from[$key] : array($from[$key])));
      }
      if (isset($to[$key])) {
        $target[$key] = $state_value($to[$key]);
        if ($target[$key] === false || !in_array($target[$key], $values, true)) {
          return false;
        }
      }
    }

    // a lost race reads the order again, the new state may no longer match $from
    for ($try = 0; $try < 3; $try ++) {
      $state = xtc_get_order_state($orders_id);
      if ($state === false) {
        return false;
      }

      $change = array();
      foreach ($columns as $key => $column) {
        if (isset($start[$key]) && !in_array($state[$key], $start[$key], true)) {
          return false;
        }
        if (isset($target[$key]) && $target[$key] !== $state[$key]) {
          $change[$key] = $target[$key];
        }
      }
      if (count($change) < 1) {
        return false;
      }

      // a captured payment is final
      if (isset($change['payment']) && $state['payment'] === $state_value(ORDER_PAYMENT_STATE_CAPTURED)) {
        return false;
      }

      $set = array();
      foreach ($change as $key => $value) {
        $set[] = $columns[$key]." = '".$value."'";
      }
      if (isset($change['payment'])) {
        $set[] = "orders_payment_state_date = now()";
      }

      // last_modified stays, interfaces read it as the time of the last edit
      xtc_db_query("UPDATE ".TABLE_ORDERS."
                       SET ".implode(', ', $set)."
                     WHERE orders_id = '".(int)$orders_id."'
                       AND orders_checkout_state = '".$state['checkout']."'
                       AND orders_payment_state = '".$state['payment']."'", 'db_link', $update_info);
      // a failed statement is no lost race, it would fail again
      if (!is_array($update_info) || $update_info['success'] !== true) {
        return false;
      }
      if ($update_info['affected_rows'] != 1) {
        continue;
      }

      // the log is evidence, the order row is the truth: a failed entry does not undo the change;
      // the shop connects without strict mode, so the database cuts a value longer than its column by characters
      xtc_db_query("INSERT INTO ".TABLE_ORDERS_STATE_LOG."
                                (orders_id, date_added, actor, checkout_state_old, checkout_state_new,
                                 payment_state_old, payment_state_new, reference)
                         VALUES ('".(int)$orders_id."', now(), '".xtc_db_input((string)$actor)."',
                                 '".$state['checkout']."', '".(isset($change['checkout']) ? $change['checkout'] : $state['checkout'])."',
                                 '".$state['payment']."', '".(isset($change['payment']) ? $change['payment'] : $state['payment'])."',
                                 '".xtc_db_input((string)$reference)."')");

      return true;
    }

    return false;
  }
?>