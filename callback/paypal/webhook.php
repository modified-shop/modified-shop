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

// include needed classes
require_once(DIR_FS_EXTERNAL.'paypal/classes/PayPalPayment.php');
require_once(DIR_FS_EXTERNAL.'paypal/classes/PayPalPaymentV2.php');
require_once(DIR_WS_CLASSES.'order.php');
require_once(DIR_FS_CATALOG.'includes/classes/xtcPrice.php');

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

// BOF - PayPal webhook event history and retry
// Read the mapping again while holding the same order lock as the V2 checkout.
function paypal_webhook_mapping($paypal, $payment_id) {
  $mapping = $paypal->get_paypal_mapping($payment_id);
  if (!is_array($mapping)) {
    return $mapping;
  }
  $orders_id = (int)$mapping['orders_id'];
  if (!$paypal->lock_paypal_order($orders_id)) {
    return false;
  }
  $mapping = $paypal->get_paypal_mapping($payment_id);
  return (is_array($mapping) && (int)$mapping['orders_id'] === $orders_id) ? $mapping : false;
}


function paypal_webhook_retry() {
  header('HTTP/1.1 503 Service Unavailable');
  exit();
}


// Some shop database wrappers print warnings before returning a failed query result.
function paypal_webhook_discard_output($output) {
  return '';
}


function paypal_webhook_event($paypal, $request, $mapping) {
  if (!isset($request['id']) || !is_string($request['id']) || !preg_match('/^[A-Za-z0-9_-]{1,128}$/D', $request['id'])) {
    return false;
  }
  $event_id = $request['id'];
  $key = xtc_db_input($event_id);
  $orders_id = (int)$mapping['orders_id'];
  // The provider reference makes the history entry recoverable even if a separate MyISAM write fails.
  $summary = (isset($request['summary']) && is_string($request['summary'])) ? $request['summary'] : '';
  $comment = $summary."\nPayPal event ID: ".$event_id;
  $time = (isset($request['create_time']) && is_string($request['create_time']) && $request['create_time'] !== '')
          ? date_create($request['create_time']) : false;
  if ($time === false) {
    $time = date_create();
  }
  $created = $time->format('U').$time->format('u');
  // Check the schema first. A failed lookup can send an SQL error email before the table is created.
  $columns = xtc_db_query("SELECT COLUMN_NAME AS column_name
                             FROM information_schema.COLUMNS
                            WHERE TABLE_SCHEMA = DATABASE()
                              AND TABLE_NAME = '".xtc_db_input(TABLE_PAYPAL_WEBHOOK_EVENT)."'", 'db_link', $info);
  if ($columns === false) {
    return false;
  }
  $fields = array('event_id', 'orders_id', 'orders_status_history_id', 'create_time',
                  'last_entry', 'write_after', 'orders_status', 'notified', 'summary');
  $available = array();
  while ($column = xtc_db_fetch_array($columns)) {
    $available[] = strtolower($column['column_name']);
  }
  // Inserts also need date_added. Leave complete tables untouched.
  if (array_diff($fields, $available) || !in_array('date_added', $available, true)) {
    if (!is_callable(array($paypal, 'webhook_event_table')) || !$paypal->webhook_event_table()) {
      return false;
    }
  }

  $lookup = "SELECT ".implode(', ', $fields)."
               FROM ".TABLE_PAYPAL_WEBHOOK_EVENT." WHERE event_id = '".$key."'";
  $query = xtc_db_query($lookup, 'db_link', $info);
  if ($query === false) {
    return false;
  }
  $event = xtc_db_fetch_array($query);
  if (!$event) {
    $query = xtc_db_query("INSERT INTO ".TABLE_PAYPAL_WEBHOOK_EVENT."
                                 (event_id, orders_id, orders_status_history_id, date_added, create_time, last_entry, summary)
                          SELECT '".$key."', '".$orders_id."', 0, NOW(), '".$created."',
                                 IFNULL(MAX(orders_status_history_id), 0), '".xtc_db_input($comment)."'
                            FROM ".TABLE_ORDERS_STATUS_HISTORY."
                           WHERE orders_id = '".$orders_id."'", 'db_link', $info);
    if ($query === false) {
      return false;
    }
    $query = xtc_db_query($lookup, 'db_link', $info);
    $event = ($query !== false ? xtc_db_fetch_array($query) : false);
  }

  return (is_array($event) && $event['event_id'] === $event_id && (int)$event['orders_id'] === $orders_id) ? $event : false;
}


function paypal_webhook_keep_status($event, $target) {
  $orders_id = (int)$event['orders_id'];
  $key = xtc_db_input($event['event_id']);
  $query = xtc_db_query("SELECT h.orders_status_history_id, h.orders_status_id, e.event_id,
                                e.orders_status AS event_status,
                                e.create_time > '".$event['create_time']."' AS later
                           FROM ".TABLE_ORDERS_STATUS_HISTORY." h
                      LEFT JOIN ".TABLE_PAYPAL_WEBHOOK_EVENT." e
                             ON e.orders_id = h.orders_id
                            AND (e.orders_status_history_id = h.orders_status_history_id
                                 OR (e.orders_status_history_id = 0 AND e.write_after >= 0
                                     AND e.write_after < h.orders_status_history_id AND BINARY h.comments = e.summary))
                          WHERE h.orders_id = '".$orders_id."'
                       ORDER BY h.orders_status_history_id", 'db_link', $history_info);
  if ($query === false) {
    return null;
  }
  $later = xtc_db_query("SELECT MIN(last_entry) AS last_entry FROM ".TABLE_PAYPAL_WEBHOOK_EVENT."
                         WHERE orders_id = '".$orders_id."' AND event_id <> '".$key."'
                           AND create_time > '".$event['create_time']."'", 'db_link', $event_info);
  if ($later === false) {
    return null;
  }
  $after = (int)$event['last_entry'];
  $later = xtc_db_fetch_array($later);
  if (isset($later['last_entry'])) {
    $after = min($after, (int)$later['last_entry']);
  }
  $previous = null;
  while ($entry = xtc_db_fetch_array($query)) {
    $status = (int)$entry['orders_status_id'];
    if (isset($entry['event_id'])) {
      if ((int)$entry['later'] === 1 && (int)$entry['event_status'] === $status && $status !== $target) {
        return true;
      }
    } elseif ((int)$entry['orders_status_history_id'] > $after && $status !== $previous) {
      return true;
    }
    $previous = $status;
  }
  return false;
}


function paypal_webhook_save_status($paypal, $event, $target) {
  // The old four-column ledger contains only completed deliveries.
  if ($event['create_time'] === null || (int)$event['orders_status_history_id'] > 0) {
    return (int)$event['orders_status_history_id'];
  }
  $key = xtc_db_input($event['event_id']);
  $orders_id = (int)$event['orders_id'];
  $history_id = 0;
  $applied = -1;
  if ((int)$event['write_after'] >= 0) {
    $query = xtc_db_query("SELECT orders_status_history_id, orders_status_id
                            FROM ".TABLE_ORDERS_STATUS_HISTORY."
                           WHERE orders_id = '".$orders_id."' AND orders_status_history_id > '".(int)$event['write_after']."'
                             AND BINARY comments = '".xtc_db_input($event['summary'])."'
                           LIMIT 1", 'db_link', $info);
    if ($query === false) {
      return false;
    }
    if ($entry = xtc_db_fetch_array($query)) {
      $history_id = (int)$entry['orders_status_history_id'];
      $applied = ((int)$event['orders_status'] === (int)$entry['orders_status_id']) ? (int)$event['orders_status'] : -1;
    }
  }

  if ($history_id === 0) {
    $query = xtc_db_query("SELECT orders_status FROM ".TABLE_ORDERS." WHERE orders_id = '".$orders_id."'", 'db_link', $info);
    if ($query === false || !($current = xtc_db_fetch_array($query))) {
      return false;
    }
    $target = ($target !== '' && is_numeric($target) && $target >= 0) ? (int)$target : -1;
    $keep = $target < 0 ? true : paypal_webhook_keep_status($event, $target);
    if ($keep === null) {
      return false;
    }
    $target = $keep ? -1 : $target;
    $prepared = xtc_db_query("UPDATE ".TABLE_PAYPAL_WEBHOOK_EVENT."
                                 SET write_after = (SELECT IFNULL(MAX(orders_status_history_id), 0)
                                                      FROM ".TABLE_ORDERS_STATUS_HISTORY." WHERE orders_id = '".$orders_id."'),
                                     orders_status = '".$target."'
                               WHERE event_id = '".$key."'", 'db_link', $info);
    if ($prepared === false) {
      return false;
    }
    if ($target < 0) {
      $history_id = $paypal->add_order_history($event['summary'], $orders_id);
    } else {
      $history_id = $paypal->update_order($event['summary'], $target, $orders_id, 0, true, (int)$current['orders_status']);
      if ($history_id === -1) {
        $history_id = $paypal->add_order_history($event['summary'], $orders_id);
      } else {
        $applied = $target;
      }
    }
    if ($history_id === false) {
      return false;
    }
  }

  if (xtc_db_query("UPDATE ".TABLE_PAYPAL_WEBHOOK_EVENT."
                       SET orders_status_history_id = '".$history_id."', orders_status = '".$applied."'
                     WHERE event_id = '".$key."'", 'db_link', $info) === false)
  {
    return false;
  }
  xtc_db_query("DELETE FROM ".TABLE_PAYPAL_WEBHOOK_EVENT."
                 WHERE date_added < DATE_SUB(NOW(), INTERVAL 30 DAY)
                   AND (orders_status_history_id > 0 OR create_time IS NULL) AND notified <> 2", 'db_link', $info);
  return $history_id;
}


function paypal_webhook_record_mail($event, $state) {
  return xtc_db_query("UPDATE ".TABLE_PAYPAL_WEBHOOK_EVENT."
                         SET notified = '".(int)$state."'
                       WHERE event_id = '".xtc_db_input($event['event_id'])."'", 'db_link', $info) !== false;
}


function paypal_webhook_finish_mail($mapping, $history_id, $notified) {
  if ($notified === 1 && xtc_db_query("UPDATE ".TABLE_ORDERS_STATUS_HISTORY."
                         SET customer_notified = 1
                       WHERE orders_id = '".(int)$mapping['orders_id']."'
                         AND orders_status_history_id = '".(int)$history_id."'", 'db_link', $info) === false)
  {
    return false;
  }
  return paypal_webhook_release_payment($mapping, 3, 0);
}


// Use the linked order's mail and export context without putting a customer into the session.
function paypal_webhook_order_mail_context($mapping, $customer_only) {
  $query = xtc_db_query("SELECT customers_id, customers_status, currency
                           FROM ".TABLE_ORDERS."
                          WHERE orders_id = '".(int)$mapping['orders_id']."'", 'db_link', $info);
  if ($query === false || !($context = xtc_db_fetch_array($query))
      || (int)$context['customers_id'] !== (int)$mapping['customers_id']) {
    return false;
  }

  if (!$customer_only && AFTERBUY_ACTIVATED == 'true') {
    $country_query = xtc_db_query("SELECT countries_id
                                     FROM ".TABLE_COUNTRIES."
                                    WHERE countries_iso_code_2 = '".xtc_db_input($mapping['customers_country_iso_code_2'])."'", 'db_link', $country_info);
    $country = $country_query !== false ? xtc_db_fetch_array($country_query) : false;
    $context['country_id'] = $country ? (int)$country['countries_id'] : 0;
    $context['zone_id'] = -1;
    if ($context['country_id'] > 0) {
      $zones_query = xtc_db_query("SELECT z.zone_id
                                    FROM ".TABLE_ORDERS." o
                                    JOIN ".TABLE_ZONES." z ON z.zone_name = o.delivery_state
                                   WHERE o.orders_id = '".(int)$mapping['orders_id']."'
                                     AND z.zone_country_id = '".$context['country_id']."'", 'db_link', $zone_info);
      if ($zones_query !== false && ($zone = xtc_db_fetch_array($zones_query))) {
        $context['zone_id'] = (int)$zone['zone_id'];
      }
    }
  }
  return $context;
}


function paypal_webhook_send_order_mail($orders_id, $context, $paypal_webhook_mail_customer_only) {
  // The sender and its includes use these globals during mail rendering and Afterbuy export.
  $mail_globals = array('order', 'main', 'xtPrice', 'insert_id');
  $backup = array();
  foreach ($mail_globals as $name) {
    if (array_key_exists($name, $GLOBALS)) {
      $backup[$name] = $GLOBALS[$name];
    }
  }
  global $order, $main, $xtPrice, $insert_id, $messageStack, $action;

  $has_get_order_id = array_key_exists('order_id', $_GET);
  $get_order_id = $has_get_order_id ? $_GET['order_id'] : null;
  $mail_output_level = ob_get_level();
  $paypal_webhook_mail_customer_sent = false;
  ob_start();
  try {
    $order = null;
    $main = null;
    $xtPrice = new xtcPrice($context['currency'], $context['customers_status']);
    $insert_id = (int)$orders_id;
    $smarty = new Smarty();
    $send_order_customer_id = (int)$context['customers_id'];
    if (isset($context['country_id'], $context['zone_id'])) {
      $send_order_country_id = $context['country_id'];
      $send_order_zone_id = $context['zone_id'];
    }
    include(DIR_FS_CATALOG.'send_order.php');
  } finally {
    foreach ($mail_globals as $name) {
      if (array_key_exists($name, $backup)) {
        $GLOBALS[$name] = $backup[$name];
      } else {
        unset($GLOBALS[$name]);
      }
    }
    if ($has_get_order_id) {
      $_GET['order_id'] = $get_order_id;
    } else {
      unset($_GET['order_id']);
    }
    while (ob_get_level() > $mail_output_level) {
      ob_end_clean();
    }
  }
  return $paypal_webhook_mail_customer_sent;
}


function paypal_webhook_recover_reference($paypal, $mapping, $order, $provisional) {
  if (!is_object($order) || !isset($order->id) || $order->id !== $mapping['payment_id']) {
    return false;
  }
  if ($provisional && !$paypal->payment_matches_order($order, $mapping['payment_id'], (int)$mapping['orders_id'])) {
    return false;
  }
  foreach (array('captures', 'authorizations') as $type) {
    if (isset($order->purchase_units[0]->payments->{$type}[0]->id)) {
      $data = array(
        'orders_id' => $mapping['orders_id'],
        'payment_id' => $mapping['payment_id'],
        'transaction_id' => $order->purchase_units[0]->payments->{$type}[0]->id,
      );
      return $paypal->save_paypal_mapping($data, $inserted, true);
    }
  }
  return false;
}


function paypal_webhook_release_payment($mapping, $previous, $next) {
  return xtc_db_query("UPDATE ".TABLE_PAYPAL_PAYMENT."
                         SET send_order = '".(int)$next."'
                       WHERE paypal_id = '".(int)$mapping['paypal_id']."'
                         AND orders_id = '".(int)$mapping['orders_id']."'
                         AND BINARY payment_id = '".xtc_db_input($mapping['payment_id'])."'
                         AND send_order = '".(int)$previous."'", 'db_link', $info) !== false
         && (int)$info['affected_rows'] === 1;
}
ob_start('paypal_webhook_discard_output');
// EOF - PayPal webhook event history and retry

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
  
    $check = paypal_webhook_mapping($paypal_webhook_auth, $payment_id);
    if ($check === false) {
      header('HTTP/1.1 503 Service Unavailable');
      exit();
    }
    if (is_array($check)) {
      
      $notified = 0;
      
      $paypal = ($version == 1) ? new PayPalPayment($check['payment_class']) : new PayPalPaymentV2($check['payment_class']);
      $event = paypal_webhook_event($paypal, $request, $check);
      if ($event === false) {
        paypal_webhook_retry();
      }
      $provisional = isset($check['send_order']) && (int)$check['send_order'] === -1;
      if ($version == 2 && ($provisional || ($check['payment_class'] != 'paypalpui'
          && $check['transaction_id'] === '' && (int)$event['orders_status_history_id'] === 0 && $event['create_time'] !== null))) {
        if (!isset($PayPalOrder)) {
          $PayPalOrder = $paypal->GetOrder($check['payment_id']);
        }
        if (!paypal_webhook_recover_reference($paypal, $check, $PayPalOrder, $provisional)) {
          paypal_webhook_retry();
        }
      }
      $mail_state = isset($check['send_order']) ? (int)$check['send_order'] : 0;
      $mail_pending = in_array($mail_state, array(1, 2), true);
      if ($version == 2 && $mail_pending && $check['payment_class'] != 'paypalpui' && !isset($PayPalOrder)) {
        $PayPalOrder = $paypal->GetOrder($check['payment_id']);
      }
      if ($version == 2 && $check['payment_class'] == 'paypalpui'
          && ((int)$event['orders_status_history_id'] === 0 && $event['create_time'] !== null || $mail_pending)) {
        $PayPalOrder = $paypal->FinishOrderPui($check['orders_id']);
        if ($PayPalOrder === false) {
          paypal_webhook_retry();
        }
      }

      $history_id = paypal_webhook_save_status($paypal, $event, $paypal->get_config($request['event_type']));
      if ($history_id === false) {
        paypal_webhook_retry();
      }
      if ($provisional && !paypal_webhook_release_payment($check, -1, 0)) {
        paypal_webhook_retry();
      }
      if ($version == 2 && $mail_pending
          && (!isset($PayPalOrder->id, $PayPalOrder->status) || $PayPalOrder->id !== $check['payment_id'])) {
        paypal_webhook_retry();
      }
      if ($version == 2 && $mail_pending && $PayPalOrder->status === 'COMPLETED') {
        $mail_context = paypal_webhook_order_mail_context($check, $mail_state === 2);
        if ($history_id < 1 || $mail_context === false
            || !paypal_webhook_record_mail($event, 2) || !paypal_webhook_release_payment($check, $mail_state, 3)) {
          paypal_webhook_retry();
        }
        // Keep the reservation until the existing mail routine and all local writes have returned.
        header('HTTP/1.1 503 Service Unavailable');
        $paypal_webhook_mail_customer_sent = paypal_webhook_send_order_mail($check['orders_id'], $mail_context, $mail_state === 2);
        if ($paypal_webhook_mail_customer_sent === false) {
          // The existing sender reported a failed customer mail. Retry without the merchant copy or order export.
          if (!paypal_webhook_release_payment($check, 3, 2)) {
            error_log('PayPal order mail retry state not saved for order '.(int)$check['orders_id'].', event '.$event['event_id']);
          }
          paypal_webhook_retry();
        }
        $notified = ($paypal_webhook_mail_customer_sent === true ? 1 : 3);
        if (!paypal_webhook_record_mail($event, $notified) || !paypal_webhook_finish_mail($check, $history_id, $notified)) {
          error_log('PayPal order mail requires reconciliation for order '.(int)$check['orders_id'].', event '.$event['event_id']);
          paypal_webhook_retry();
        }
        header('HTTP/1.1 200 OK');
      } elseif ($version == 2 && $mail_state === 3 && (int)$event['notified'] > 0) {
        if ((int)$event['notified'] === 2 || !paypal_webhook_finish_mail($check, $history_id, (int)$event['notified'])) {
          error_log('PayPal order mail requires reconciliation for order '.(int)$check['orders_id'].', event '.$event['event_id']);
          paypal_webhook_retry();
        }
      }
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
          $orders = $paypal_webhook_auth->get_paypal_mapping($request['resource']['metadata']['order_id']);
          if ($orders === false) {
            header('HTTP/1.1 503 Service Unavailable');
            exit();
          }
          if (is_array($orders)) {
          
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
        $check = paypal_webhook_mapping($paypal_webhook_auth, $request['resource']['id']);
        if ($check === false) {
          header('HTTP/1.1 503 Service Unavailable');
          exit();
        }
        if (is_array($check)) {
          
          $paypal = new PayPalPaymentV2($check['payment_class']);
                
          $event = paypal_webhook_event($paypal, $request, $check);
          if ($event === false) {
            paypal_webhook_retry();
          }
          $provisional = isset($check['send_order']) && (int)$check['send_order'] === -1;
          if ($provisional) {
            if (!isset($PayPalOrder)) {
              $PayPalOrder = $paypal->GetOrder($check['payment_id']);
            }
            if (!paypal_webhook_recover_reference($paypal, $check, $PayPalOrder, $provisional)) {
              paypal_webhook_retry();
            }
          }

          $history_id = paypal_webhook_save_status($paypal, $event, $paypal->get_config($request['event_type']));
          if ($history_id === false) {
            paypal_webhook_retry();
          }
          if ($provisional && !paypal_webhook_release_payment($check, -1, 0)) {
            paypal_webhook_retry();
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
