<?php
/*
  modified eCommerce Shopsoftware
  Released under the GNU General Public License
*/

// This connection holds the order lock and performs all writes for the event.
function shipcloud_release_order_event() {
  if (isset($GLOBALS['shipcloud_event_main_link'])) {
    $GLOBALS['db_link'] = $GLOBALS['shipcloud_event_main_link'];
    unset($GLOBALS['shipcloud_event_main_link']);
  }
  if (isset($GLOBALS['shipcloud_event_link']) && is_object($GLOBALS['shipcloud_event_link'])) {
    xtc_db_close('shipcloud_event_link');
  }
}


// An event id is ready to write. False acknowledges an ended or already stored event.
// Null asks for another delivery because a required database operation failed.
function shipcloud_claim_order_event($tracking_id, $orders_id, $shipment, $type, $confirmed_count) {
  $tracking_id = (int)$tracking_id;
  $orders_id = (int)$orders_id;
  $confirmed_count = (int)$confirmed_count;
  if ($tracking_id < 1 || $orders_id < 1 || $confirmed_count < 1
      || !is_string($shipment) || trim($shipment) === '' || strlen($shipment) > 255
      || !is_string($type) || !preg_match('/^SHIPMENT\.[A-Z0-9_.]{1,54}\z/', $type)) {
    return false;
  }
  if (!is_object(xtc_db_connect(DB_SERVER, DB_SERVER_USERNAME, DB_SERVER_PASSWORD, DB_DATABASE, 'shipcloud_event_link', false))) {
    return null;
  }
  if (xtc_db_query("SET time_zone = '".date('P')."'", 'shipcloud_event_link') === false
      || xtc_db_query("SET SESSION sql_mode=''", 'shipcloud_event_link') === false) {
    shipcloud_release_order_event();
    return null;
  }

  $lock_key = 'MODsc_'.md5(DB_DATABASE.'|'.$orders_id);
  $lock_query = xtc_db_query("SELECT GET_LOCK('".$lock_key."', 10) AS locked", 'shipcloud_event_link');
  $lock = ($lock_query !== false) ? xtc_db_fetch_array($lock_query) : false;
  if (!is_array($lock) || (int)$lock['locked'] !== 1) {
    shipcloud_release_order_event();
    return null;
  }
  $GLOBALS['shipcloud_event_main_link'] = $GLOBALS['db_link'];
  $GLOBALS['db_link'] = $GLOBALS['shipcloud_event_link'];

  // The provider check can take time. Read the association again under the write lock.
  $tracking_query = xtc_db_query("SELECT t.tracking_id
                                    FROM ".TABLE_ORDERS_TRACKING." t
                                    JOIN ".TABLE_ORDERS." o ON o.orders_id = t.orders_id
                                   WHERE t.tracking_id = '".$tracking_id."'
                                     AND t.orders_id = '".$orders_id."'
                                     AND t.external = '1'
                                     AND t.sc_id = '".xtc_db_input($shipment)."'");
  if ($tracking_query === false || xtc_db_num_rows($tracking_query) !== 1) {
    shipcloud_release_order_event();
    return ($tracking_query === false) ? null : false;
  }

  $stamp = xtc_db_input($type);
  $shipment_id = xtc_db_input($shipment);
  $event_query = xtc_db_query("SELECT e.shipcloud_event_id, e.event_number, h.orders_status_history_id
                                 FROM shipcloud_order_events e
                            LEFT JOIN ".TABLE_ORDERS_STATUS_HISTORY." h
                                   ON h.shipcloud_event_id = e.shipcloud_event_id
                                  AND h.orders_id = e.orders_id
                                WHERE e.orders_id = '".$orders_id."'
                                  AND e.tracking_id = '".$tracking_id."'
                                  AND e.shipment_id = '".$shipment_id."'
                                  AND e.event_type = '".$stamp."'
                             ORDER BY e.event_number DESC
                                LIMIT 1");
  if ($event_query === false) {
    shipcloud_release_order_event();
    return null;
  }

  $last = xtc_db_fetch_array($event_query);
  $next = 1;
  if (is_array($last)) {
    $next = (int)$last['event_number'];
    if ($last['orders_status_history_id'] === null && $next <= $confirmed_count) {
      return (int)$last['shipcloud_event_id'];
    }
    ++$next;
  }
  if ($next > $confirmed_count) {
    shipcloud_release_order_event();
    return false;
  }

  // Incomplete deliveries reuse this event id. A history row carries the same id
  // in its INSERT, independent of the order's other history comments.
  xtc_db_query("INSERT INTO shipcloud_order_events (orders_id, tracking_id, shipment_id, event_type, event_number, created_at)
                   VALUES ('".$orders_id."', '".$tracking_id."', '".$shipment_id."', '".$stamp."', '".$next."', NOW())",
               'db_link', $receipt);
  if (!is_array($receipt) || $receipt['success'] !== true || (int)$receipt['insert_id'] < 1) {
    shipcloud_release_order_event();
    return null;
  }
  return (int)$receipt['insert_id'];
}


function shipcloud_store_order_event_history($event_id, $orders_id, $comments, $notify) {
  // Keep the order's current status even if an administrator changed it after confirmation.
  $query = "INSERT INTO ".TABLE_ORDERS_STATUS_HISTORY."
                   (orders_id, orders_status_id, date_added, customer_notified, comments, comments_sent, shipcloud_event_id)
                   SELECT o.orders_id, o.orders_status, NOW(), '".($notify ? 1 : 0)."',
                          '".xtc_db_input($comments)."', '0', e.shipcloud_event_id
                     FROM shipcloud_order_events e
                     JOIN ".TABLE_ORDERS." o ON o.orders_id = e.orders_id
                     JOIN ".TABLE_ORDERS_TRACKING." t ON t.tracking_id = e.tracking_id
                                                    AND t.orders_id = o.orders_id
                                                    AND t.external = '1'
                                                    AND t.sc_id = e.shipment_id
                    WHERE e.shipcloud_event_id = '".(int)$event_id."'
                      AND o.orders_id = '".(int)$orders_id."'";
  xtc_db_query($query, 'db_link', $history);

  return (is_array($history) && $history['success'] === true && (int)$history['affected_rows'] === 1);
}
