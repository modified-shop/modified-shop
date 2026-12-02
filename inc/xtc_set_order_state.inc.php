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
    $states = array(
      'checkout' => array(
        ORDER_CHECKOUT_STATE_NONE,
        ORDER_CHECKOUT_STATE_CREATED,
        ORDER_CHECKOUT_STATE_BOOKED,
        ORDER_CHECKOUT_STATE_PARKED,
        ORDER_CHECKOUT_STATE_COMPLETING,
        ORDER_CHECKOUT_STATE_COMPLETED,
        ORDER_CHECKOUT_STATE_REVERTING,
        ORDER_CHECKOUT_STATE_REVERTED,
      ),
      'payment' => array(
        ORDER_PAYMENT_STATE_NONE,
        ORDER_PAYMENT_STATE_REQUESTED,
        ORDER_PAYMENT_STATE_CUSTOMER_ACTION,
        ORDER_PAYMENT_STATE_UNKNOWN,
        ORDER_PAYMENT_STATE_IN_REVIEW,
        ORDER_PAYMENT_STATE_AUTHORIZED,
        ORDER_PAYMENT_STATE_CAPTURED,
        ORDER_PAYMENT_STATE_DECLINED,
      ),
    );
    $columns = array(
      'checkout' => 'orders_checkout_state',
      'payment' => 'orders_payment_state',
    );

    if ((int)$orders_id < 1 || !is_array($from) || !is_array($to)) {
      return false;
    }

    foreach ($states as $key => $values) {
      if (isset($to[$key])
          && (!(is_int($to[$key]) || (is_string($to[$key]) && ctype_digit($to[$key])))
              || !in_array((int)$to[$key], $values, true))
          )
      {
        return false;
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
        if (isset($from[$key]) && !in_array($state[$key], array_map('intval', (array)$from[$key]), true)) {
          return false;
        }
        if (isset($to[$key]) && (int)$to[$key] != $state[$key]) {
          $change[$key] = (int)$to[$key];
        }
      }
      if (count($change) < 1) {
        return false;
      }

      // a captured payment is final
      if (isset($change['payment']) && $state['payment'] == ORDER_PAYMENT_STATE_CAPTURED) {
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
      if (!is_array($update_info) || $update_info['affected_rows'] != 1) {
        continue;
      }

      // the log is evidence, the order row is the truth: a failed entry does not undo the change
      $sql_data_array = array(
        'orders_id' => (int)$orders_id,
        'date_added' => 'now()',
        'actor' => substr((string)$actor, 0, 32),
        'checkout_state_old' => $state['checkout'],
        'checkout_state_new' => (isset($change['checkout']) ? $change['checkout'] : $state['checkout']),
        'payment_state_old' => $state['payment'],
        'payment_state_new' => (isset($change['payment']) ? $change['payment'] : $state['payment']),
        'reference' => substr((string)$reference, 0, 255),
      );
      xtc_db_perform(TABLE_ORDERS_STATE_LOG, $sql_data_array);

      return true;
    }

    return false;
  }
?>