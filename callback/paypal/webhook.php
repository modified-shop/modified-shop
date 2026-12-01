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


// the record of a PayPal event: history_id once its status is written; an open record holds the newest history entry
// of the order from its first delivery as a negative id; false when the record cannot be written or another delivery holds it
function paypal_webhook_event($event_id, $orders_id) {
  $event = array('history_id' => 0, 'reopened' => false, 'last_entry' => 0);
  if ($event_id == '') {
    return $event;
  }

  // created here so the check does not wait for a module update
  xtc_db_query("CREATE TABLE IF NOT EXISTS ".TABLE_PAYPAL_WEBHOOK_EVENT." (
                  event_id varchar(128) NOT NULL,
                  orders_id int(11) NOT NULL,
                  orders_status_history_id int(11) NOT NULL,
                  date_added datetime NOT NULL,
                  PRIMARY KEY (event_id),
                  KEY idx_date_added (date_added)
                );");

  $event_query = xtc_db_query("SELECT orders_status_history_id
                                 FROM ".TABLE_PAYPAL_WEBHOOK_EVENT."
                                WHERE event_id = '".xtc_db_input($event_id)."'");
  if (xtc_db_num_rows($event_query) > 0) {
    $recorded = xtc_db_fetch_array($event_query);
    if ((int)$recorded['orders_status_history_id'] > 0) {
      $event['history_id'] = (int)$recorded['orders_status_history_id'];
    } else {
      $event['reopened'] = true;
      $event['last_entry'] = -(int)$recorded['orders_status_history_id'];
    }

    return $event;
  }

  // recorded before any write, a later delivery then sees which entries came after this one
  xtc_db_query("INSERT IGNORE INTO ".TABLE_PAYPAL_WEBHOOK_EVENT."
                            (event_id, orders_id, orders_status_history_id, date_added)
                     SELECT '".xtc_db_input($event_id)."', '".(int)$orders_id."', -IFNULL(MAX(orders_status_history_id), 0), now()
                       FROM ".TABLE_ORDERS_STATUS_HISTORY."
                      WHERE orders_id = '".(int)$orders_id."'", 'db_link', $query_info);
  if (!is_array($query_info) || $query_info['success'] !== true || $query_info['affected_rows'] != 1) {
    return false;
  }

  return $event;
}


// writes status and history entry of an open event and marks it handled; returns the history id, 0 on failure
function paypal_webhook_event_status($paypal, $event_id, $event, $comment, $orders_status_id, $orders_id, $notified = 0) {
  if ($event['reopened'] === true) {
    // an entry after the first delivery is newer than this event, the order keeps its status
    $current_query = xtc_db_query("SELECT o.orders_status
                                     FROM ".TABLE_ORDERS." o
                                     JOIN ".TABLE_ORDERS_STATUS_HISTORY." osh
                                          ON osh.orders_id = o.orders_id
                                             AND osh.orders_status_history_id > '".(int)$event['last_entry']."'
                                    WHERE o.orders_id = '".(int)$orders_id."'
                                    LIMIT 1");
    if ($current_query === false) {
      return 0;
    }
    if (xtc_db_num_rows($current_query) > 0) {
      $current = xtc_db_fetch_array($current_query);
      $orders_status_id = $current['orders_status'];
    }

    // the earlier delivery sent the confirmation
    $notified_query = xtc_db_query("SELECT event_id
                                      FROM ".TABLE_PAYPAL_WEBHOOK_EVENT."
                                     WHERE event_id = '".xtc_db_input($event_id.'#notified')."'");
    if (xtc_db_num_rows($notified_query) > 0) {
      $notified = 1;
    }
  }

  $history_id = (int)$paypal->update_order($comment, $orders_status_id, $orders_id, $notified);

  if ($history_id < 1 && $notified == 1 && $event_id != '') {
    // the mail is out and goes no more, the next delivery still marks its entry as notified
    xtc_db_query("INSERT IGNORE INTO ".TABLE_PAYPAL_WEBHOOK_EVENT."
                              (event_id, orders_id, orders_status_history_id, date_added)
                       VALUES ('".xtc_db_input($event_id.'#notified')."', '".(int)$orders_id."', '0', now())");
  }

  if ($history_id > 0 && $event_id != '') {
    xtc_db_query("UPDATE ".TABLE_PAYPAL_WEBHOOK_EVENT."
                     SET orders_status_history_id = '".$history_id."'
                   WHERE event_id = '".xtc_db_input($event_id)."'");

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
  if (array_key_exists('parent_payment', $request['resource']) || array_key_exists('supplementary_data', $request['resource'])) {
    if (array_key_exists('parent_payment', $request['resource'])) {
      $payment_id = $request['resource']['parent_payment'];
      $version = 1;
    } else {
      $payment_id = $request['resource']['supplementary_data']['related_ids']['order_id'];
      $version = 2;
    }
  
    $check_query = xtc_db_query("SELECT p.*,
                                        o.orders_status,
                                        o.payment_class,
                                        o.customers_id,
                                        o.customers_country_iso_code_2
                                   FROM ".TABLE_PAYPAL_PAYMENT." p
                                   JOIN ".TABLE_ORDERS." o
                                        ON o.orders_id = p.orders_id
                                  WHERE p.payment_id = '".xtc_db_input($payment_id)."'");
  
    if (xtc_db_num_rows($check_query) > 0) {
      $check = xtc_db_fetch_array($check_query);
      
      $notified = 0;
      $mail_output = '';
      $event_id = ((isset($request['id'])) ? (string)$request['id'] : '');

      // PayPal repeats an event for up to three days, its status is written only once
      $event = paypal_webhook_event($event_id, $check['orders_id']);

      if ($event === false) {
        // another delivery of this event is running or its record failed, PayPal delivers it again
        header("HTTP/1.0 503 Service Unavailable");
        header("Status: 503 Service Unavailable");
      } elseif ($version == 1) {
        $paypal = new PayPalPayment($check['payment_class']);
      } else {
        $paypal = new PayPalPaymentV2($check['payment_class']);
        $PayPalOrder = $paypal->GetOrder($check['payment_id']);
        
        if ($check['payment_class'] == 'paypalpui') {
          $paypal->FinishOrderPui($check['orders_id'], $PayPalOrder);
        } elseif ($check['transaction_id'] == '' && isset($PayPalOrder->purchase_units[0]->payments)) {
          // a payment left unconfirmed during checkout learns its id here
          foreach (array('captures', 'authorizations') as $payment_type) {
            if (isset($PayPalOrder->purchase_units[0]->payments->{$payment_type}[0]->id)) {
              xtc_db_query("UPDATE ".TABLE_PAYPAL_PAYMENT."
                               SET transaction_id = '".xtc_db_input($PayPalOrder->purchase_units[0]->payments->{$payment_type}[0]->id)."'
                             WHERE paypal_id = '".(int)$check['paypal_id']."'");
              break;
            }
          }
        }

        if (is_object($PayPalOrder)
            && isset($PayPalOrder->status)
            && $PayPalOrder->status == 'COMPLETED'
            && $check['send_order'] >= 1
            )
        {
          // send_order 2: the merchant copy went out already, retry the customer mail only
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

          if ($customer_mail_sent === true) {
            $notified = 1;
          }

          if ($mail_processed === true) {
            xtc_db_query("UPDATE ".TABLE_PAYPAL_PAYMENT."
                             SET send_order = 0
                           WHERE paypal_id = '".(int)$check['paypal_id']."'");
          } else {
            xtc_db_query("UPDATE ".TABLE_PAYPAL_PAYMENT."
                             SET send_order = 2
                           WHERE paypal_id = '".(int)$check['paypal_id']."'");

            header("HTTP/1.0 503 Service Unavailable");
            header("Status: 503 Service Unavailable");
          }
        } elseif ($check['send_order'] >= 1 && !isset($PayPalOrder->status)) {
          // without the order the pending mail stays undecided, PayPal has to deliver the event again
          header("HTTP/1.0 503 Service Unavailable");
          header("Status: 503 Service Unavailable");
        }
      }

      if ($event !== false && $event['history_id'] == 0) {
        $orders_status_id = $paypal->get_config($request['event_type']);
        if ($orders_status_id < 0) {
          $orders_status_id = $check['orders_status'];
        }

        if (paypal_webhook_event_status($paypal, $event_id, $event, $request['summary'], $orders_status_id, $check['orders_id'], $notified) < 1) {
          // the event stays open, PayPal delivers it again
          header("HTTP/1.0 503 Service Unavailable");
          header("Status: 503 Service Unavailable");
        }
      } elseif ($notified == 1) {
        // the order may have moved on since the event, only the notification is new
        xtc_db_query("UPDATE ".TABLE_ORDERS_STATUS_HISTORY."
                         SET customer_notified = 1
                       WHERE orders_status_history_id = '".(int)$event['history_id']."'");
      }

      // only after the status, its write can still answer 503
      echo $mail_output;
    } else {
      // order is missing
      header("HTTP/1.0 404 Not Found");
      header("Status: 404 Not Found");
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
        $check_query = xtc_db_query("SELECT p.*,
                                            o.orders_status,
                                            o.payment_class
                                       FROM ".TABLE_PAYPAL_PAYMENT." p
                                       JOIN ".TABLE_ORDERS." o
                                            ON o.orders_id = p.orders_id
                                      WHERE p.payment_id = '".xtc_db_input($request['resource']['id'])."'");
        if (xtc_db_num_rows($check_query) > 0) {
          $check = xtc_db_fetch_array($check_query);
          
          $paypal = new PayPalPaymentV2($check['payment_class']);
                
          $orders_status_id = $paypal->get_config($request['event_type']);
          if ($orders_status_id < 0) {
            $orders_status_id = $check['orders_status'];
          }
          
          $event_id = ((isset($request['id'])) ? (string)$request['id'] : '');
          $event = paypal_webhook_event($event_id, $check['orders_id']);
          if ($event === false
              || ($event['history_id'] == 0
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
