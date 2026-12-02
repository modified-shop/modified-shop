<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/


chdir('../../');
include('includes/application_top.php');

// include needed functions
require_once(DIR_FS_INC.'get_external_content.inc.php');
require_once(DIR_FS_INC.'send_order_mail.inc.php');

// include needed classes
require_once(DIR_FS_EXTERNAL.'paypal/classes/PayPalPayment.php');
require_once(DIR_FS_EXTERNAL.'paypal/classes/PayPalPaymentV2.php');
require_once(DIR_WS_CLASSES.'order.php');

defined('TABLE_PAYPAL_WEBHOOK_EVENT') OR define('TABLE_PAYPAL_WEBHOOK_EVENT', 'paypal_webhook_event');


// the shop order linked with a PayPal order, false without one
function paypal_webhook_order($payment_id) {
  $check_query = xtc_db_query("SELECT p.*,
                                      o.orders_status,
                                      o.payment_class,
                                      o.customers_id,
                                      o.customers_country_iso_code_2
                                 FROM ".TABLE_PAYPAL_PAYMENT." p
                                 JOIN ".TABLE_ORDERS." o
                                      ON o.orders_id = p.orders_id
                                WHERE p.payment_id = '".xtc_db_input($payment_id)."'");
  if (xtc_db_num_rows($check_query) < 1) {
    return false;
  }

  return xtc_db_fetch_array($check_query);
}


// a Pay upon Invoice order without its link is found through its invoice id: the customer did not come back to
// the shop, or PayPal did not confirm the creation; the link is written here as the checkout writes it, send_order -1
// lets a checkout that is still running finish first
function paypal_webhook_link_invoice($payment_id, $resource) {
  if ((string)$payment_id == '') {
    return false;
  }

  $invoice_id = '';
  if (isset($resource['invoice_id'])) {
    $invoice_id = (string)$resource['invoice_id'];
  } elseif (isset($resource['purchase_units'][0]['invoice_id'])) {
    $invoice_id = (string)$resource['purchase_units'][0]['invoice_id'];
  }

  $paypal = new PayPalPaymentV2('paypalpui');
  $prefix = (string)$paypal->get_config('PAYPAL_CONFIG_INVOICE_PREFIX');
  if ($invoice_id == '' || ($prefix != '' && strpos($invoice_id, $prefix) !== 0)) {
    return false;
  }
  // PayPal accepts an invoice id once per account, so it names one order of this shop
  $orders_id = substr($invoice_id, strlen($prefix));
  if (!preg_match('/^[1-9][0-9]*$/', $orders_id)) {
    return false;
  }

  $order_query = xtc_db_query("SELECT orders_id,
                                      customers_email_address
                                 FROM ".TABLE_ORDERS."
                                WHERE orders_id = '".(int)$orders_id."'
                                  AND payment_class = 'paypalpui'");
  if ($order_query === false || xtc_db_num_rows($order_query) < 1) {
    return false;
  }
  $order = xtc_db_fetch_array($order_query);

  // an order linked to another PayPal order is not this one
  $link_query = xtc_db_query("SELECT paypal_id
                                FROM ".TABLE_PAYPAL_PAYMENT."
                               WHERE orders_id = '".(int)$orders_id."'");
  if ($link_query === false || xtc_db_num_rows($link_query) > 0) {
    return false;
  }

  // shops with one PayPal app share the events and may share invoice numbers when PayPal allows duplicates:
  // the PayPal order has to carry this invoice id and the e-mail address of this order
  $PayPalOrder = $paypal->GetOrder($payment_id);
  if (!is_object($PayPalOrder)
      || !isset($PayPalOrder->purchase_units[0]->invoice_id)
      || (string)$PayPalOrder->purchase_units[0]->invoice_id !== $invoice_id
      || !isset($PayPalOrder->payment_source->pay_upon_invoice->email)
      || strtolower(trim((string)$PayPalOrder->payment_source->pay_upon_invoice->email)) !== strtolower(trim((string)$order['customers_email_address']))
      )
  {
    return false;
  }

  xtc_db_query("INSERT IGNORE INTO ".TABLE_PAYPAL_PAYMENT."
                            (orders_id, payment_id, payer_id, transaction_id, send_order)
                     VALUES ('".(int)$orders_id."', '".xtc_db_input($payment_id)."', '', '', '-1')");

  // a delivery in between may have written it, the lookup decides
  return paypal_webhook_order($payment_id);
}


// the mail state of a link as saved now, null when it cannot be read
function paypal_webhook_send_order($paypal_id) {
  $state_query = xtc_db_query("SELECT send_order
                                 FROM ".TABLE_PAYPAL_PAYMENT."
                                WHERE paypal_id = '".(int)$paypal_id."'");
  if ($state_query === false || xtc_db_num_rows($state_query) < 1) {
    return null;
  }
  $state = xtc_db_fetch_array($state_query);

  return (int)$state['send_order'];
}


// books back what the checkout booked for a refused Pay upon Invoice order: stock and sales count, voucher balance,
// specials and the coupon track; the caller holds the claim send_order 4, so this runs once per order
function paypal_webhook_book_back($orders_id) {
  require_once(DIR_FS_INC.'xtc_restock_order.inc.php');
  require_once(DIR_FS_INC.'xtc_revert_order_bookings.inc.php');

  if (STOCK_LIMITED == 'true') {
    // a product the checkout switched off comes back on only as the admin storno does it
    xtc_restock_order((int)$orders_id, ((STOCK_CHECKOUT_UPDATE_PRODUCTS_STATUS == 'true') ? true : false));
  } elseif (!defined('MODULE_PRODUCTS_PURCHASED_HISTORY_STATUS') || MODULE_PRODUCTS_PURCHASED_HISTORY_STATUS != 'false') {
    // without limited stock the checkout counted the sale only, and only with the purchase history on
    $products_query = xtc_db_query("SELECT products_id,
                                           products_quantity
                                      FROM ".TABLE_ORDERS_PRODUCTS."
                                     WHERE orders_id = '".(int)$orders_id."'");
    while ($products = xtc_db_fetch_array($products_query)) {
      xtc_db_query("UPDATE ".TABLE_PRODUCTS."
                       SET products_ordered = products_ordered - ".(int)$products['products_quantity']."
                     WHERE products_id = '".(int)$products['products_id']."'");
    }
  }
  xtc_revert_order_bookings((int)$orders_id);
}


// one delivery per order at a time; the lock lives on a connection of its own like the checkout lock
// and ends with the request
function paypal_webhook_lock($orders_id) {
  if (!is_object(xtc_db_connect(DB_SERVER, DB_SERVER_USERNAME, DB_SERVER_PASSWORD, DB_DATABASE, 'paypal_webhook_lock_link', false))) {
    return false;
  }
  $lock_query = xtc_db_query("SELECT GET_LOCK('".xtc_db_input('MODppwh_'.md5(DB_DATABASE.'|'.TABLE_ORDERS).'_'.(int)$orders_id)."', 10) AS webhook_lock", 'paypal_webhook_lock_link');
  $lock = (($lock_query !== false) ? xtc_db_fetch_array($lock_query) : false);

  return (is_array($lock) && isset($lock['webhook_lock']) && $lock['webhook_lock'] == '1');
}


// the record of a PayPal event, false while another delivery writes it or when it cannot be written; an open record holds the newest history entry
// of the order from its first delivery, the time PayPal created the event in microseconds and the status it sets, -1 to keep
function paypal_webhook_event($paypal, $event_id, $orders_id, $create_time, $summary, $orders_status) {
  $time = ((trim((string)$create_time) != '') ? date_create((string)$create_time) : false);
  if ($time === false) {
    $time = date_create();
  }
  $event = array(
    'handled' => false,
    'history_id' => 0,
    'recorded' => false,
    'reopened' => false,
    'last_entry' => 0,
    'created' => (int)$time->format('U') * 1000000 + (int)$time->format('u'),
    'orders_status' => (($orders_status < 0) ? -1 : (int)$orders_status),
    'notified' => 0,
    'write_after' => -1,
  );
  if ($event_id == '') {
    return $event;
  }

  // the table is checked until the module update or a later delivery completed it
  if ($paypal->get_config('PAYPAL_WEBHOOK_EVENT_TABLE', false) != '1') {
    $paypal->webhook_event_table();
  }

  $event_query = xtc_db_query("SELECT *
                                 FROM ".TABLE_PAYPAL_WEBHOOK_EVENT."
                                WHERE event_id = '".xtc_db_input($event_id)."'");
  if (xtc_db_num_rows($event_query) > 0) {
    $recorded = xtc_db_fetch_array($event_query);
    $event['history_id'] = (int)$recorded['orders_status_history_id'];
    $event['notified'] = ((isset($recorded['notified'])) ? (int)$recorded['notified'] : 0);
    if (!isset($recorded['create_time']) || $event['history_id'] > 0) {
      // a record without create_time was written before these columns and counts as handled
      $event['handled'] = true;
    } else {
      $event['recorded'] = true;
      $event['reopened'] = true;
      $event['last_entry'] = (int)$recorded['last_entry'];
      $event['created'] = (int)$recorded['create_time'];
      $event['orders_status'] = (int)$recorded['orders_status'];
      $event['write_after'] = (int)$recorded['write_after'];
    }

    return $event;
  }

  // recorded before any write, a later delivery then sees which entries and events came after this one
  $claim_query = "INSERT IGNORE INTO ".TABLE_PAYPAL_WEBHOOK_EVENT."
                             (event_id, orders_id, orders_status_history_id, date_added, create_time, last_entry, write_after, orders_status, notified, summary)
                      SELECT '".xtc_db_input($event_id)."', '".(int)$orders_id."', 0, now(), '".$event['created']."', IFNULL(MAX(orders_status_history_id), 0), -1, '".$event['orders_status']."', 0, '".xtc_db_input((string)$summary)."'
                        FROM ".TABLE_ORDERS_STATUS_HISTORY."
                       WHERE orders_id = '".(int)$orders_id."'";
  xtc_db_query($claim_query, 'db_link', $query_info);
  if (!is_array($query_info) || $query_info['success'] !== true) {
    // table or columns may be missing while the module update is pending or one of its steps failed
    $paypal->webhook_event_table();
    xtc_db_query($claim_query, 'db_link', $query_info);
  }
  if (!is_array($query_info) || $query_info['success'] !== true) {
    // nothing is written that a later delivery could not check, PayPal delivers the event again
    $paypal->LoggingManager->log('ERROR', 'Webhook event not recorded', array('event_id' => $event_id, 'orders_id' => (int)$orders_id));

    return false;
  }
  if ($query_info['affected_rows'] != 1) {
    return false;
  }
  $event['recorded'] = true;

  // the newest history entry the claim stored, later entries are new to this event
  $claim_query = xtc_db_query("SELECT last_entry
                                 FROM ".TABLE_PAYPAL_WEBHOOK_EVENT."
                                WHERE event_id = '".xtc_db_input($event_id)."'");
  if ($claim_query === false || xtc_db_num_rows($claim_query) < 1) {
    return false;
  }
  $claim = xtc_db_fetch_array($claim_query);
  $event['last_entry'] = (int)$claim['last_entry'];

  return $event;
}


// the customer mail of an event went out; true once its record holds it
function paypal_webhook_event_notified($event_id) {
  if ($event_id == '') {
    return false;
  }
  xtc_db_query("UPDATE ".TABLE_PAYPAL_WEBHOOK_EVENT."
                   SET notified = 1
                 WHERE event_id = '".xtc_db_input($event_id)."'", 'db_link', $notified_info);

  return (is_array($notified_info) && $notified_info['success'] === true);
}


// the checkout completes a linked order seconds after the capture, an event PayPal created before that waits;
// a later one writes status and transaction id of a checkout that stopped, the confirmation stays with the checkout as before
function paypal_webhook_checkout_running($send_order, $create_time) {
  $created = strtotime((string)$create_time);

  return ((int)$send_order < 0 && $created !== false && $created > time() - 600);
}


// writes status and history entry of an open event and marks it handled; returns the history id, 0 on failure;
// an $orders_status_id below 0 keeps the current status; the record keeps the status the event applied, -1 when it kept it
function paypal_webhook_event_status($paypal, $event_id, $event, $comment, $orders_status_id, $orders_id, $notified = 0) {
  $target_status = (($orders_status_id < 0) ? -1 : (int)$orders_status_id);
  $keep_status = ($target_status < 0);

  if ($event['reopened'] === true) {
    if ($event['notified'] == 1) {
      $notified = 1;
    }

    // status and entry were written, only the record failed: the entry after this event's write point is its own;
    // a write point of -1 means the event never wrote or its write failed, 0 is the point of an empty history
    if ((int)$event['write_after'] >= 0) {
      $own_query = xtc_db_query("SELECT osh.orders_status_history_id,
                                        osh.orders_status_id
                                   FROM ".TABLE_ORDERS_STATUS_HISTORY." osh
                              LEFT JOIN ".TABLE_PAYPAL_WEBHOOK_EVENT." pwe
                                        ON pwe.orders_id = osh.orders_id
                                           AND pwe.orders_status_history_id = osh.orders_status_history_id
                                  WHERE osh.orders_id = '".(int)$orders_id."'
                                    AND osh.orders_status_history_id > '".(int)$event['write_after']."'
                                    AND osh.comments = '".xtc_db_input((string)$comment)."'
                                    AND pwe.event_id IS NULL
                               ORDER BY osh.orders_status_history_id
                                  LIMIT 1");
      if ($own_query === false) {
        return 0;
      }
      if (xtc_db_num_rows($own_query) > 0) {
        $own = xtc_db_fetch_array($own_query);
        if ($notified == 1) {
          xtc_db_query("UPDATE ".TABLE_ORDERS_STATUS_HISTORY."
                           SET customer_notified = 1
                         WHERE orders_status_history_id = '".(int)$own['orders_status_history_id']."'", 'db_link', $flag_info);
          if (!is_array($flag_info) || $flag_info['success'] !== true) {
            return 0;
          }
        }
        $applied_status = ((int)$own['orders_status_id'] == (int)$event['orders_status'] ? (int)$event['orders_status'] : -1);
        xtc_db_query("UPDATE ".TABLE_PAYPAL_WEBHOOK_EVENT."
                         SET orders_status_history_id = '".(int)$own['orders_status_history_id']."',
                             orders_status = '".$applied_status."'
                       WHERE event_id = '".xtc_db_input($event_id)."'", 'db_link', $record_info);
        if (!is_array($record_info) || $record_info['success'] !== true) {
          return 0;
        }

        return (int)$own['orders_status_history_id'];
      }
    }
  }

  // the status the decision rests on; a status someone changes before the write makes the event keep it
  $status_query = xtc_db_query("SELECT orders_status
                                  FROM ".TABLE_ORDERS."
                                 WHERE orders_id = '".(int)$orders_id."'");
  if ($status_query === false || xtc_db_num_rows($status_query) < 1) {
    return 0;
  }
  $status = xtc_db_fetch_array($status_query);
  $decision_status = (int)$status['orders_status'];

  if ($event['recorded'] === true && $keep_status === false) {
    // another event of the order that PayPal created later and that applied another status, events of the same time
    // apply in the order they are written
    $later_query = xtc_db_query("SELECT event_id
                                   FROM ".TABLE_PAYPAL_WEBHOOK_EVENT."
                                  WHERE orders_id = '".(int)$orders_id."'
                                    AND event_id <> '".xtc_db_input($event_id)."'
                                    AND orders_status_history_id > 0
                                    AND create_time > '".(int)$event['created']."'
                                    AND orders_status >= 0
                                    AND orders_status <> '".$target_status."'
                                  LIMIT 1");
    $others_query = xtc_db_query("SELECT orders_status_history_id,
                                         last_entry,
                                         write_after,
                                         summary,
                                         create_time,
                                         orders_status
                                    FROM ".TABLE_PAYPAL_WEBHOOK_EVENT."
                                   WHERE orders_id = '".(int)$orders_id."'
                                     AND event_id <> '".xtc_db_input($event_id)."'
                                     AND create_time IS NOT NULL");
    if ($later_query === false || $others_query === false) {
      return 0;
    }
    $newer = (xtc_db_num_rows($later_query) > 0);

    // a status change no PayPal event wrote counts after this event's first delivery began and after the first
    // delivery of an event PayPal created later, e.g. from the merchant; notes without a status change do not count
    $changed_after = (int)$event['last_entry'];
    $open_events = array();
    while ($other = xtc_db_fetch_array($others_query)) {
      if ((int)$other['create_time'] > (int)$event['created']) {
        $changed_after = min($changed_after, (int)$other['last_entry']);
      }
      if ((int)$other['orders_status_history_id'] == 0 && (int)$other['write_after'] >= 0) {
        $open_events[] = $other;
      }
    }

    $history_query = xtc_db_query("SELECT osh.orders_status_history_id,
                                          osh.orders_status_id,
                                          osh.comments,
                                          pwe.event_id
                                     FROM ".TABLE_ORDERS_STATUS_HISTORY." osh
                                LEFT JOIN ".TABLE_PAYPAL_WEBHOOK_EVENT." pwe
                                          ON pwe.orders_id = osh.orders_id
                                             AND pwe.orders_status_history_id = osh.orders_status_history_id
                                    WHERE osh.orders_id = '".(int)$orders_id."'
                                 ORDER BY osh.orders_status_history_id");
    if ($history_query === false) {
      return 0;
    }
    $changed = false;
    $previous_status = null;
    while ($entry = xtc_db_fetch_array($history_query)) {
      if ((string)$entry['event_id'] == '') {
        // the entry of an open event whose record failed: the first with its summary after its write point
        $open_entry = false;
        foreach ($open_events as $open_event) {
          if ((int)$open_event['write_after'] < (int)$entry['orders_status_history_id'] && (string)$open_event['summary'] === (string)$entry['comments']) {
            $open_entry = true;
            if ((int)$open_event['create_time'] > (int)$event['created']
                && (int)$open_event['orders_status'] >= 0
                && (int)$entry['orders_status_id'] == (int)$open_event['orders_status']
                && (int)$open_event['orders_status'] != $target_status
                )
            {
              $newer = true;
            }
            break;
          }
        }
        if ($open_entry === false
            && (int)$entry['orders_status_history_id'] > $changed_after
            && ($previous_status === null || (int)$entry['orders_status_id'] != $previous_status)
            )
        {
          $changed = true;
        }
      }
      $previous_status = (int)$entry['orders_status_id'];
    }

    if ($newer === true || $changed === true) {
      $keep_status = true;
    }
  }

  if ($event['recorded'] === true) {
    if ($target_status != $event['orders_status']) {
      // the setting changed since the first delivery
      xtc_db_query("UPDATE ".TABLE_PAYPAL_WEBHOOK_EVENT."
                       SET orders_status = '".$target_status."'
                     WHERE event_id = '".xtc_db_input($event_id)."'", 'db_link', $setting_info);
      if (!is_array($setting_info) || $setting_info['success'] !== true) {
        return 0;
      }
    }

    // the entry of this event follows its write point, a later delivery finds it there
    xtc_db_query("UPDATE ".TABLE_PAYPAL_WEBHOOK_EVENT."
                     SET write_after = (SELECT IFNULL(MAX(orders_status_history_id), 0)
                                          FROM ".TABLE_ORDERS_STATUS_HISTORY."
                                         WHERE orders_id = '".(int)$orders_id."')
                   WHERE event_id = '".xtc_db_input($event_id)."'", 'db_link', $write_info);
    if (!is_array($write_info) || $write_info['success'] !== true) {
      return 0;
    }
  }

  $applied_status = -1;
  if ($keep_status === true) {
    // the status stays as the order has it now, the event only adds its entry
    $history_id = (int)$paypal->add_order_history($comment, $orders_id, $notified);
  } else {
    // status and entry are written together or not at all, and only while the order still has the status the
    // decision rests on; otherwise that newer status stays
    $history_id = (int)$paypal->update_order($comment, $target_status, $orders_id, $notified, true, $decision_status);
    if ($history_id < 0) {
      $history_id = (int)$paypal->add_order_history($comment, $orders_id, $notified);
    } else {
      $applied_status = $target_status;
    }
  }

  if ($event['recorded'] === true) {
    if ($history_id < 1) {
      // nothing was written, the next delivery must not take an entry after this point for its own
      xtc_db_query("UPDATE ".TABLE_PAYPAL_WEBHOOK_EVENT."
                       SET write_after = -1
                     WHERE event_id = '".xtc_db_input($event_id)."'");

      return 0;
    }

    xtc_db_query("UPDATE ".TABLE_PAYPAL_WEBHOOK_EVENT."
                     SET orders_status_history_id = '".$history_id."',
                         orders_status = '".$applied_status."'
                   WHERE event_id = '".xtc_db_input($event_id)."'", 'db_link', $record_info);
    if (!is_array($record_info) || $record_info['success'] !== true) {
      // status and entry are saved, the next delivery takes over the entry
      return 0;
    }

    xtc_db_query("DELETE FROM ".TABLE_PAYPAL_WEBHOOK_EVENT."
                        WHERE date_added < DATE_SUB(now(), INTERVAL 30 DAY)");
  }

  return $history_id;
}

$request_json = get_external_content('php://input', 3, false);

$webhook_headers = array(
  'PAYPAL-AUTH-ALGO' => (isset($_SERVER['HTTP_PAYPAL_AUTH_ALGO']) ? $_SERVER['HTTP_PAYPAL_AUTH_ALGO'] : ''),
  'PAYPAL-CERT-URL' => (isset($_SERVER['HTTP_PAYPAL_CERT_URL']) ? $_SERVER['HTTP_PAYPAL_CERT_URL'] : ''),
  'PAYPAL-TRANSMISSION-ID' => (isset($_SERVER['HTTP_PAYPAL_TRANSMISSION_ID']) ? $_SERVER['HTTP_PAYPAL_TRANSMISSION_ID'] : ''),
  'PAYPAL-TRANSMISSION-SIG' => (isset($_SERVER['HTTP_PAYPAL_TRANSMISSION_SIG']) ? $_SERVER['HTTP_PAYPAL_TRANSMISSION_SIG'] : ''),
  'PAYPAL-TRANSMISSION-TIME' => (isset($_SERVER['HTTP_PAYPAL_TRANSMISSION_TIME']) ? $_SERVER['HTTP_PAYPAL_TRANSMISSION_TIME'] : ''),
);

$paypal_webhook_auth = new PayPalPayment('paypal');
if (!$paypal_webhook_auth->verify_webhook_signature($webhook_headers, $request_json)) {
  header("HTTP/1.0 403 Forbidden");
  header("Status: 403 Forbidden");
  exit();
}

$request = json_decode($request_json, true);

if (is_array($request)
    && isset($request['resource'])
    && is_array($request['resource'])
    )
{
  // the reversal of a Pay upon Invoice approval names its PayPal order in order_id
  $approval_reversed = (isset($request['event_type'])
                        && $request['event_type'] == 'CHECKOUT.PAYMENT-APPROVAL.REVERSED'
                        && isset($request['resource']['order_id'])
                        );
  if (array_key_exists('parent_payment', $request['resource']) || array_key_exists('supplementary_data', $request['resource']) || $approval_reversed) {
    if (array_key_exists('parent_payment', $request['resource'])) {
      $payment_id = $request['resource']['parent_payment'];
      $version = 1;
    } elseif ($approval_reversed) {
      $payment_id = $request['resource']['order_id'];
      $version = 2;
    } else {
      $payment_id = $request['resource']['supplementary_data']['related_ids']['order_id'];
      $version = 2;
    }
  
    $check = paypal_webhook_order($payment_id);
    if ($check === false && $version == 2) {
      $check = paypal_webhook_link_invoice($payment_id, $request['resource']);
    }
    if (is_array($check) && paypal_webhook_lock($check['orders_id']) !== true) {
      $check = 'locked';
    } elseif (is_array($check)) {
      // read again under the lock, a delivery before may have changed it
      $check = paypal_webhook_order($payment_id);
    }

    if ($check === 'locked') {
      // another delivery for this order is running, PayPal delivers this one again
      header("HTTP/1.0 503 Service Unavailable");
      header("Status: 503 Service Unavailable");
    } elseif (is_array($check)) {
      $notified = 0;
      $mail_output = '';
      $recovery_pending = false;
      $event_id = ((isset($request['id'])) ? (string)$request['id'] : '');

      if ($version == 1) {
        $paypal = new PayPalPayment($check['payment_class']);
      } else {
        $paypal = new PayPalPaymentV2($check['payment_class']);
      }
      $orders_status_id = $paypal->get_config($request['event_type']);

      // PayPal refused the invoice for good: without any setting for the event the order gets the rejected status of
      // the module, a setting "no change" (-1) is kept
      $invoice_refused = ($version == 2
                          && $check['payment_class'] == 'paypalpui'
                          && in_array($request['event_type'], array('PAYMENT.CAPTURE.DENIED', 'PAYMENT.CAPTURE.DECLINED', 'CHECKOUT.PAYMENT-APPROVAL.REVERSED'), true)
                          );
      if ($invoice_refused === true && (string)$orders_status_id == '') {
        $orders_status_id = (((int)$paypal->get_config('PAYPAL_ORDER_STATUS_REJECTED_ID') > 0) ? (int)$paypal->get_config('PAYPAL_ORDER_STATUS_REJECTED_ID') : -1);
      }
      // an invoice order that was booked back after a refusal keeps its status when PayPal reports more
      if ($invoice_refused === false
          && $version == 2
          && $check['payment_class'] == 'paypalpui'
          && (int)$check['send_order'] == 4
          )
      {
        $orders_status_id = -1;
        $paypal->LoggingManager->log('WARNING', 'Event for an invoice order booked back after a refusal', array('orders_id' => (int)$check['orders_id'], 'event_type' => $request['event_type']));
      }

      $event_comment = ((isset($request['summary'])) ? $request['summary'] : '');
      $event = false;
      if (!paypal_webhook_checkout_running($check['send_order'], ((isset($request['create_time'])) ? $request['create_time'] : ''))) {
        // PayPal repeats an event for up to three days, its status is written only once
        $event = paypal_webhook_event($paypal, $event_id, $check['orders_id'], ((isset($request['create_time'])) ? $request['create_time'] : ''), $request['summary'], $orders_status_id);
      }

      if ($event === false) {
        // the checkout or a simultaneous delivery of this event is still running, or the record cannot be written;
        // PayPal delivers the event again
        header("HTTP/1.0 503 Service Unavailable");
        header("Status: 503 Service Unavailable");
      } elseif ($version == 2) {
        $PayPalOrder = $paypal->GetOrder($check['payment_id']);
        
        if ($check['payment_class'] == 'paypalpui') {
          // a refused invoice gets no payment instructions, also not from a later event
          if ($invoice_refused === false && (int)$check['send_order'] != 4) {
            $paypal->FinishOrderPui($check['orders_id'], $PayPalOrder);
          }

          // a checkout that never came back leaves the order mail to the webhook, as after_process() does;
          // the state is read again, a return in between may have set it
          if ((int)$check['send_order'] < 0) {
            xtc_db_query("UPDATE ".TABLE_PAYPAL_PAYMENT."
                             SET send_order = 1
                           WHERE paypal_id = '".(int)$check['paypal_id']."'
                             AND send_order < 0");
            $check['send_order'] = paypal_webhook_send_order($check['paypal_id']);
            if ($check['send_order'] === null || $check['send_order'] < 0) {
              $recovery_pending = true;
            }
          }

          // send_order 4: refused and booked back, no mail; only the delivery that sets it books back, before any mail
          if ($invoice_refused === true && $recovery_pending === false) {
            if ((int)$check['send_order'] == 1) {
              xtc_db_query("UPDATE ".TABLE_PAYPAL_PAYMENT."
                               SET send_order = 4
                             WHERE paypal_id = '".(int)$check['paypal_id']."'
                               AND send_order = 1", 'db_link', $refused_info);
              if (is_array($refused_info) && $refused_info['success'] === true && (int)$refused_info['affected_rows'] == 1) {
                $check['send_order'] = 4;
                $paypal->LoggingManager->log('INFO', 'Invoice refused, stock and voucher are booked back', array('orders_id' => (int)$check['orders_id'], 'event_type' => $request['event_type']));
                paypal_webhook_book_back($check['orders_id']);
                // a storno with restock in the admin would book back a second time
                $event_comment = trim($event_comment.' - stock and voucher booked back');
              } else {
                $check['send_order'] = paypal_webhook_send_order($check['paypal_id']);
                if ($check['send_order'] === null || $check['send_order'] == 1) {
                  // not saved, PayPal delivers the event again
                  $recovery_pending = true;
                }
              }
            }
            if ($check['send_order'] !== null && !in_array((int)$check['send_order'], array(1, 4), true)) {
              // the order was confirmed already: the merchant decides, nothing is booked back
              $paypal->LoggingManager->log('WARNING', 'Invoice refused after the order mail, nothing booked back', array('orders_id' => (int)$check['orders_id'], 'send_order' => (int)$check['send_order']));
            }
          }
        } elseif ($request['event_type'] != 'CHECKOUT.PAYMENT-APPROVAL.REVERSED'
                  && ($check['transaction_id'] == '' || (int)$check['send_order'] < 0)
                  )
        {
          // a checkout that stopped after the payment or kept its order unconfirmed: the payment reference is
          // completed here, and the link released; the event stays open until PayPal shows the reference and both
          // are saved
          $recovery_pending = true;
          if (isset($PayPalOrder->status) && isset($PayPalOrder->purchase_units[0]->payments)) {
            foreach (array('captures', 'authorizations') as $payment_type) {
              if (isset($PayPalOrder->purchase_units[0]->payments->{$payment_type}[0]->id)) {
                xtc_db_query("UPDATE ".TABLE_PAYPAL_PAYMENT."
                                 SET transaction_id = '".xtc_db_input($PayPalOrder->purchase_units[0]->payments->{$payment_type}[0]->id)."',
                                     send_order = IF(send_order < 0, 0, send_order)
                               WHERE paypal_id = '".(int)$check['paypal_id']."'", 'db_link', $recovery_info);
                $recovery_pending = (!is_array($recovery_info) || $recovery_info['success'] !== true);
                break;
              }
            }
          }
        }

        if (is_object($PayPalOrder)
            && isset($PayPalOrder->status)
            && $PayPalOrder->status == 'COMPLETED'
            && in_array((int)$check['send_order'], array(1, 2), true)
            && $invoice_refused === false
            // a declined invoice capture can sit in a completed order, only a completed capture confirms the order
            && ($check['payment_class'] != 'paypalpui'
                || (isset($PayPalOrder->purchase_units[0]->payments->captures[0]->status)
                    && $PayPalOrder->purchase_units[0]->payments->captures[0]->status == 'COMPLETED'
                    )
                )
            )
        {
          // send_order 3 while the mail goes out, a delivery that ends in between sends no second one;
          // send_order 2: the merchant copy went out already, retry the customer mail only
          xtc_db_query("UPDATE ".TABLE_PAYPAL_PAYMENT."
                           SET send_order = 3
                         WHERE paypal_id = '".(int)$check['paypal_id']."'
                           AND send_order = '".(int)$check['send_order']."'", 'db_link', $sending_info);
          if (!is_array($sending_info) || $sending_info['success'] !== true || (int)$sending_info['affected_rows'] != 1) {
            // nothing went out, PayPal delivers the event again
            $recovery_pending = true;
          } else {
            $customer_mail_sent = false;
            $mail_output_level = ob_get_level();
            ob_start();
            try {
              $mail_processed = send_order_mail($check['orders_id'], false, ($check['send_order'] == 2), $customer_mail_sent);
            } finally {
              // buffered so a mail warning cannot send the headers before the 503
              $mail_output = '';
              while (ob_get_level() > $mail_output_level) {
                $mail_output = ob_get_clean().$mail_output;
              }
            }

            $mail_state = (($mail_processed === true) ? 0 : 2);
            if ($customer_mail_sent === true) {
              $notified = 1;
              // kept with the event before the mail state is released, so a later delivery still marks the entry;
              // without it the state stays 3, sent but not recorded, for the merchant to reconcile
              if ($event_id != '' && paypal_webhook_event_notified($event_id) !== true) {
                $mail_state = 3;
                $paypal->LoggingManager->log('ERROR', 'Order mail sent, notification not saved', array('orders_id' => (int)$check['orders_id'], 'event_id' => $event_id));
              }
            }

            xtc_db_query("UPDATE ".TABLE_PAYPAL_PAYMENT."
                             SET send_order = '".$mail_state."'
                           WHERE paypal_id = '".(int)$check['paypal_id']."'", 'db_link', $sent_info);
            if (!is_array($sent_info) || $sent_info['success'] !== true) {
              // send_order stays 3: no second mail, the merchant checks this order
              $paypal->LoggingManager->log('ERROR', 'Order mail state not saved', array('orders_id' => (int)$check['orders_id'], 'mail_processed' => $mail_processed));
            }

            if ($mail_processed !== true) {
              header("HTTP/1.0 503 Service Unavailable");
              header("Status: 503 Service Unavailable");
            }
          }
        } elseif (in_array((int)$check['send_order'], array(1, 2), true) && !isset($PayPalOrder->status)) {
          // without the order the pending mail stays undecided, PayPal has to deliver the event again
          header("HTTP/1.0 503 Service Unavailable");
          header("Status: 503 Service Unavailable");
        } elseif ((int)$check['send_order'] == 3) {
          $paypal->LoggingManager->log('ERROR', 'Order mail state unknown', array('orders_id' => (int)$check['orders_id']));
        }
      }

      if ($event !== false && $event['handled'] === false) {
        if ($recovery_pending === true
            || paypal_webhook_event_status($paypal, $event_id, $event, $event_comment, $orders_status_id, $check['orders_id'], $notified) < 1
            )
        {
          // the event stays open, PayPal delivers it again
          header("HTTP/1.0 503 Service Unavailable");
          header("Status: 503 Service Unavailable");
        }
      } elseif ($event !== false && ($notified == 1 || $event['notified'] == 1)) {
        // the order may have moved on since the event, only the notification is new; the record keeps it for a repair
        xtc_db_query("UPDATE ".TABLE_ORDERS_STATUS_HISTORY."
                         SET customer_notified = 1
                       WHERE orders_status_history_id = '".(int)$event['history_id']."'
                         AND customer_notified = 0", 'db_link', $flag_info);
        if (!is_array($flag_info) || $flag_info['success'] !== true) {
          header("HTTP/1.0 503 Service Unavailable");
          header("Status: 503 Service Unavailable");
        }
      }
      if ($recovery_pending === true) {
        // payment reference or mail state not saved, PayPal delivers the event again
        header("HTTP/1.0 503 Service Unavailable");
        header("Status: 503 Service Unavailable");
      }

      // only after the status, its write can still answer 503
      echo $mail_output;
    } else {
      // order is missing; a link whose shop order was removed has nothing left to do, PayPal stops repeating
      $orphan_query = xtc_db_query("SELECT p.orders_id,
                                           o.orders_id AS order_found
                                      FROM ".TABLE_PAYPAL_PAYMENT." p
                                 LEFT JOIN ".TABLE_ORDERS." o
                                           ON o.orders_id = p.orders_id
                                     WHERE p.payment_id = '".xtc_db_input((string)$payment_id)."'");
      if ($orphan_query === false) {
        // a failed read decides nothing, PayPal delivers the event again
        header("HTTP/1.0 503 Service Unavailable");
        header("Status: 503 Service Unavailable");
      } elseif (xtc_db_num_rows($orphan_query) < 1) {
        header("HTTP/1.0 404 Not Found");
        header("Status: 404 Not Found");
      } else {
        $orphan = xtc_db_fetch_array($orphan_query);
        if ($orphan['order_found'] !== null) {
          // the order is there, its lookup failed; PayPal delivers the event again
          header("HTTP/1.0 503 Service Unavailable");
          header("Status: 503 Service Unavailable");
        }
      }
    }
  } else {
    // webhook action
    switch ($request['event_type']) {
      case 'VAULT.PAYMENT-TOKEN.DELETED':
      case 'VAULT.PAYMENT-TOKEN.DELETION-INITIATED':
        xtc_db_query("DELETE FROM ".TABLE_PAYPAL_VAULT."
                            WHERE vault_id = '".xtc_db_input($request['resource']['id'])."'");
        break;
        
      case 'VAULT.PAYMENT-TOKEN.CREATED':
        if (isset($request['resource']['metadata']['order_id'])) {
          $orders_query = xtc_db_query("SELECT o.customers_id,
                                               o.payment_class
                                          FROM ".TABLE_PAYPAL_PAYMENT." p
                                          JOIN ".TABLE_ORDERS." o
                                               ON p.orders_id = o.orders_id
                                         WHERE p.payment_id = '".xtc_db_input($request['resource']['metadata']['order_id'])."'");
          if (xtc_db_num_rows($orders_query) > 0) {
            $orders = xtc_db_fetch_array($orders_query);
          
            $sql_data_array = array(
              'customers_id' => (int)$orders['customers_id'],
              'paypal_customers_id' => $request['resource']['customer']['id'],
              'vault_id' => $request['resource']['id'],
              'payment_source' => (($orders['payment_class'] == 'paypalacdc') ? 'card' : 'paypal')
            );
            xtc_db_perform(TABLE_PAYPAL_VAULT, $sql_data_array);
          }
        }
        break;
      
      default:
        $check = paypal_webhook_order($request['resource']['id']);
        if (is_array($check) && paypal_webhook_lock($check['orders_id']) !== true) {
          // another delivery for this order is running, PayPal delivers this one again
          header("HTTP/1.0 503 Service Unavailable");
          header("Status: 503 Service Unavailable");
          $check = false;
        } elseif (is_array($check)) {
          // read again under the lock, a delivery before may have changed it
          $check = paypal_webhook_order($request['resource']['id']);
        }
        if (is_array($check)) {
          $paypal = new PayPalPaymentV2($check['payment_class']);
                
          $orders_status_id = $paypal->get_config($request['event_type']);
          // an invoice order booked back after a refusal keeps its status
          if ($check['payment_class'] == 'paypalpui' && (int)$check['send_order'] == 4) {
            $orders_status_id = -1;
          }
          
          $event_id = ((isset($request['id'])) ? (string)$request['id'] : '');
          $event = false;
          if (!paypal_webhook_checkout_running($check['send_order'], ((isset($request['create_time'])) ? $request['create_time'] : ''))) {
            $event = paypal_webhook_event($paypal, $event_id, $check['orders_id'], ((isset($request['create_time'])) ? $request['create_time'] : ''), $request['summary'], $orders_status_id);
          }
          if ($event === false
              || ($event['handled'] === false
                  && paypal_webhook_event_status($paypal, $event_id, $event, $request['summary'], $orders_status_id, $check['orders_id']) < 1
                  )
              )
          {
            // the event stays open, PayPal delivers it again
            header("HTTP/1.0 503 Service Unavailable");
            header("Status: 503 Service Unavailable");
          }
        }
        break;
    }
  }
} else {
  // order is missing
  header("HTTP/1.0 404 Not Found");
  header("Status: 404 Not Found");
}
