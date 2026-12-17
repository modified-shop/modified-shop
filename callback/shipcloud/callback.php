<?php
  /* --------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   --------------------------------------------------------------
   Released under the GNU General Public License 
  --------------------------------------------------------------*/

chdir('../../');
require_once('includes/application_top_callback.php');

// include needed classes
require_once(DIR_WS_CLASSES.'order.php');
require_once(DIR_WS_CLASSES.'xtcPrice.php');
require_once(DIR_FS_EXTERNAL.'shipcloud/class.shipcloud.php');

// include needed functions
require_once(DIR_FS_INC.'get_customers_status_by_id.inc.php');
require_once(DIR_FS_INC.'get_tracking_link.inc.php');
// Some mail templates register the date modifier themselves.
require_once(DIR_FS_INC.'xtc_date_short.inc.php');

// BOF - the storefront callback includes the admin notification module.
defined('DIR_FS_ADMIN') or define('DIR_FS_ADMIN', DIR_FS_CATALOG.DIR_ADMIN);
defined('FILENAME_CATALOG_ACCOUNT_HISTORY_INFO') or define('FILENAME_CATALOG_ACCOUNT_HISTORY_INFO', FILENAME_ACCOUNT_HISTORY_INFO);
if (!function_exists('xtc_catalog_href_link')) {
  function xtc_catalog_href_link($page, $parameters = '', $connection = 'NONSSL') {
    return xtc_href_link($page, $parameters, $connection, false, true, true, true);
  }
}
// EOF


// parse callback
$request = json_decode(file_get_contents("php://input"), true);

if (is_array($request)
    && isset($request['data']['id'])
    && is_string($request['data']['id'])
    && trim($request['data']['id']) !== '') {
  $shipcloud = new shipcloud();
  $shipcloud->LoggingManager->log('INFO', 'callback', array('exception' => $request));

  $orders_query = xtc_db_query("SELECT *
                                  FROM ".TABLE_ORDERS_TRACKING." ortr
                                  JOIN ".TABLE_CARRIERS." ca
                                       ON ortr.carrier_id = ca.carrier_id
                                 WHERE ortr.sc_id = '".xtc_db_input($request['data']['id'])."' AND ortr.external = '1'");
  if ($orders_query === false) {
    header('HTTP/1.1 503 Service Unavailable');
    exit();
  }
  if (xtc_db_num_rows($orders_query) === 1) {
    $orders = xtc_db_fetch_array($orders_query);
    
    // init order
    $order = new order($orders['orders_id']);

    $xtPrice = new xtcPrice($order->info['currency'], $order->info['status']);

    // get order language
    $lang_query = xtc_db_query("SELECT *
                                  FROM " . TABLE_LANGUAGES . "
                                 WHERE directory = '" . xtc_db_input($order->info['language']) . "'");
    $lang_array = xtc_db_fetch_array($lang_query);
    $lang = $lang_array['languages_id'];
    $lang_code = $lang_array['code'];
    $lang_charset = $lang_array['language_charset'];

    // orders status
    $orders_status_lang_array = array();
    $orders_status_query = xtc_db_query("SELECT orders_status_id,
                                                orders_status_name,
                                                language_id
                                           FROM ".TABLE_ORDERS_STATUS."
                                       ORDER BY sort_order");
    while ($orders_status = xtc_db_fetch_array($orders_status_query)) {
      $orders_status_lang_array[$orders_status['language_id']][$orders_status['orders_status_id']] = $orders_status['orders_status_name'];
    }

    // language translations
    require (DIR_WS_LANGUAGES.$order->info['language'].'/'. $order->info['language'] .'.php');
    require (DIR_WS_LANGUAGES.$order->info['language'].'/modules/system/shipcloud.php');

    // create smarty elements
    $smarty = new Smarty();

    // update order
    $oID = $order->info['orders_id'];
    $status = $order->info['orders_status_id'];
    $raw_event_type = isset($request['type']) ? $request['type'] : '';
    if (is_array($raw_event_type)) {
      $raw_event_type = isset($raw_event_type['value']) ? $raw_event_type['value'] : '';
    }
    $event_type = is_string($raw_event_type) ? strtoupper($raw_event_type) : '';
    if (strpos($event_type, 'SHIPMENT.') !== 0 || !defined($event_type)) {
      exit();
    }

    $confirmed_events = $shipcloud->get_tracking_events($orders['sc_id']);
    if ($confirmed_events === null) {
      header('HTTP/1.1 503 Service Unavailable');
      exit();
    }
    $confirmed_count = 0;
    if ($event_type === 'SHIPMENT.STATUS.DELETED') {
      $confirmed_count = ($confirmed_events === false) ? 1 : 0;
    } elseif (is_array($confirmed_events) && strpos($event_type, 'SHIPMENT.TRACKING.') === 0) {
      $event_status = strtolower(substr($event_type, 18));
      $confirmed_count = isset($confirmed_events[$event_status]) ? (int)$confirmed_events[$event_status] : 0;
    }
    if ($confirmed_count < 1) {
      exit();
    }

    require_once(DIR_FS_INC.'shipcloud_order_events.inc.php');
    $shipcloud_event_id = shipcloud_claim_order_event(
      $orders['tracking_id'], $orders['orders_id'], $orders['sc_id'], $event_type, $confirmed_count
    );
    if ($shipcloud_event_id === null) {
      header('HTTP/1.1 503 Service Unavailable');
      exit();
    }
    if ($shipcloud_event_id === false) {
      exit();
    }

    try {
      $status_query = xtc_db_query("SELECT orders_status
                                      FROM ".TABLE_ORDERS."
                                     WHERE orders_id = '".(int)$oID."'");
      $status_row = ($status_query === false) ? false : xtc_db_fetch_array($status_query);
      if (!is_array($status_row)) {
        header('HTTP/1.1 503 Service Unavailable');
        return;
      }
      $status = $status_row['orders_status'];
      $order->info['orders_status'] = $status;
      $order->info['orders_status_id'] = $status;
      $comments = decode_htmlentities(constant($event_type));
      $order_updated = false;
      $email_preview = false;
      $_POST['notify'] = ((MODULE_SHIPCLOUD_EMAIL == 'True' && MODULE_SHIPCLOUD_EMAIL_TYPE == 'Shop') ? 'on' : 'off');
      $_POST['notify_comments'] = 'off';
      $_POST['tracking_id'] = array((int)$orders['tracking_id']);
      defined('_VALID_XTC') or define('_VALID_XTC', true);
      include(DIR_FS_CATALOG.DIR_ADMIN.'includes/modules/orders_update.php');
    } catch (Throwable $error) {
      $shipcloud->LoggingManager->log('ERROR', 'callback', array('exception' => 'shipcloud order history or notification failed'));
    } finally {
      shipcloud_release_order_event();
    }
    if (empty($order_updated)) {
      header('HTTP/1.1 503 Service Unavailable');
    }
  }
}
