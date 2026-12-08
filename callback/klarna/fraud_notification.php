<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

header('Cache-Control: no-store');
if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Allow: POST');
  http_response_code(405);
  exit;
}

$token = ((isset($_GET['token']) && is_string($_GET['token'])) ? $_GET['token'] : '');
if (!preg_match('/\A[a-f0-9]{32,64}\z/', $token)) {
  http_response_code(403);
  exit;
}

$notification = json_decode(file_get_contents('php://input', false, null, 0, 16384), true);
if (!is_array($notification) || !isset($notification['order_id'])
    || !is_string($notification['order_id'])
    || !preg_match('/\A[A-Za-z0-9_-]{1,256}\z/', $notification['order_id'])) {
  http_response_code(400);
  exit;
}

chdir(dirname(__FILE__).'/../..');
require('includes/application_top_callback.php');
require_once(DIR_FS_EXTERNAL.'klarna/classes/KlarnaPayment.php');

if (!KlarnaPayment::fraud_schema_ready()) {
  http_response_code(503);
  exit;
}

$check_query = xtc_db_query("SELECT kp.orders_id,
                                    kp.notify_token,
                                    o.payment_method
                               FROM ".TABLE_KLARNA_PAYMENTS." kp
                               JOIN ".TABLE_ORDERS." o ON o.orders_id = kp.orders_id
                              WHERE kp.klarna_order_id = '".xtc_db_input($notification['order_id'])."'
                              LIMIT 2");
if (xtc_db_num_rows($check_query) !== 1) {
  http_response_code(503);
  exit;
}
$check = xtc_db_fetch_array($check_query);
if (!KlarnaPayment::fraud_payment_module($check['payment_method']) || !hash_equals($check['notify_token'], $token)) {
  http_response_code(403);
  exit;
}

$event_type = ((isset($notification['event_type']) && is_string($notification['event_type'])) ? $notification['event_type'] : '');
$payment = new KlarnaPayment($check['payment_method']);
http_response_code(($payment->resolveFraudStatus((int)$check['orders_id'], $event_type) === false) ? 503 : 200);
