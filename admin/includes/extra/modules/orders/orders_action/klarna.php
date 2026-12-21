<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

if (isset($_GET['subaction']) 
    && $_GET['subaction'] == 'klarnaaction'
    ) 
{
  require_once (DIR_WS_CLASSES.'order.php');
  require_once(DIR_FS_EXTERNAL.'klarna/classes/KlarnaPayment.php');
  require_once(DIR_FS_INC.'use_idempotency_key.inc.php');
  require_once(DIR_FS_INC.'xtc_session_holds_lock.inc.php');

  $order = new order((int)$_GET['oID']);
  $klarna_payment = new KlarnaPayment($order->info['payment_method']);
  $order_id = $klarna_payment->get_klarna_order($order->info['order_id']);
  $amount = preg_replace('/[^0-9,.%]/', '', ((isset($_POST['amount']) && is_string($_POST['amount'])) ? $_POST['amount'] : ''));
  // the last separator marks the decimals, anything left non-numeric like % is rejected
  $amount_comma = strrpos($amount, ',');
  $amount_dot = strrpos($amount, '.');
  $amount_thousands = (preg_match('/^[1-9][0-9]{0,2}([.,][0-9]{3})+$/', $amount) && ($amount_comma === false || $amount_dot === false));
  $separator = (($amount_comma !== false) ? ',' : '.');
  if ($amount_thousands && substr_count($amount, $separator) == 1) {
    // a single separator before three digits is ambiguous with a currency of three or more decimals
    $currency_query = xtc_db_query("SELECT decimal_point,
                                           thousands_point,
                                           decimal_places
                                      FROM ".TABLE_CURRENCIES."
                                     WHERE code = '".xtc_db_input((isset($order->info['currency']) && is_string($order->info['currency'])) ? $order->info['currency'] : '')."'");
    if (xtc_db_num_rows($currency_query) > 0) {
      $currency = xtc_db_fetch_array($currency_query);
      if ((int)$currency['decimal_places'] >= 3) {
        $amount_thousands = ($separator == $currency['thousands_point'] && $separator != $currency['decimal_point']);
      }
    }
  }
  if ($amount_thousands) {
    // only thousand separators like 1.234 or 1,234,567
    $amount = str_replace(array('.', ','), '', $amount);
  } elseif ($amount_comma !== false && ($amount_dot === false || $amount_comma > $amount_dot)) {
    $amount = str_replace(array('.', ','), array('', '.'), $amount);
  } else {
    $amount = str_replace(',', '', $amount);
  }
  $amount = ((is_numeric($amount)) ? (float)$amount : 0);
  $idempotency_key = ((isset($_POST['idempotency_key']) && is_string($_POST['idempotency_key'])) ? $_POST['idempotency_key'] : '');
  
  if (xtc_session_holds_lock() !== true) {
    // the session of this request is not saved, so the message goes to this page and not through a redirect
    $messageStack->add(TEXT_KLARNA_TRANSACTION_ERROR_BUSY, 'error');
    // the order list of this answer builds its links from these
    unset($_GET['action'], $_GET['subaction']);
  } elseif (use_idempotency_key($idempotency_key) !== true) {
    // a resent or outdated form; a message of its first send that was not shown yet stays
    $_SESSION['klarna_error'] = ((isset($_SESSION['klarna_error']) && $_SESSION['klarna_error'] != '') ? $_SESSION['klarna_error'].'<br />' : '').TEXT_KLARNA_TRANSACTION_ERROR_RESENT;
  } elseif (isset($_POST['cancel_submit'])) {
    $_SESSION['klarna_success'] = $klarna_payment->cancelOrder($order_id);
  } else {
    if ($amount > 0) {
      switch ($_POST['cmd']) {
        case 'refund':
          $_SESSION['klarna_success'] = $klarna_payment->refundOrder($amount, $order_id, xtc_db_prepare_input($_POST['description']), $idempotency_key);
          break;

        case 'capture':
          $_SESSION['klarna_success'] = $klarna_payment->captureOrder($amount, $order_id, $idempotency_key);
          break;
      }
    } else {
      $_SESSION['klarna_error'] = TEXT_KLARNA_TRANSACTION_ERROR_AMOUNT;
    }
  }
  if (xtc_session_holds_lock() === true) {
    xtc_redirect(xtc_href_link(FILENAME_ORDERS, xtc_get_all_get_params(array('action', 'subaction')).'action=edit'));
  }
}
