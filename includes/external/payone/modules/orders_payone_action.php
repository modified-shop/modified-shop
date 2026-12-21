<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

if (isset($oID) && $oID != '') {
  $order = new order($oID);

  // action
  $payone_payment_methods = array('payone', 
                                  'payone_cc', 
                                  'payone_otrans', 
                                  'payone_installment', 
                                  'payone_wlt', 
                                  'payone_elv', 
                                  'payone_prepay', 
                                  'payone_cod', 
                                  'payone_paydirekt', 
                                  'payone_invoice');
                                
  if (in_array($order->info['payment_method'], $payone_payment_methods)) {

    require_once (DIR_FS_EXTERNAL.'payone/lang/'.$order->info['language'].'.php');
    require_once (DIR_FS_EXTERNAL.'payone/classes/PayoneModified.php');
    require_once (DIR_FS_INC.'use_idempotency_key.inc.php');
    require_once (DIR_FS_INC.'xtc_session_holds_lock.inc.php');
    $payone = new PayoneModified();

    if (!is_array($_SESSION['orders_payone_messages'])) {
      $_SESSION['orders_payone_messages'] = array();
    }

    if ($_SERVER['REQUEST_METHOD'] == 'POST'
        && isset($_POST['cmd'])
        && in_array($_POST['cmd'], array('capture', 'refund'))
        && xtc_session_holds_lock() !== true
        )
    {
      // the session of this request is not saved, so the message goes to this page and not through a redirect
      $messageStack->add(PAYONE_ERROR_BUSY, 'error');
      $payone_action_busy = true;
    } elseif ($_SERVER['REQUEST_METHOD'] == 'POST'
        && isset($_POST['cmd'])
        && in_array($_POST['cmd'], array('capture', 'refund'))
        && use_idempotency_key((isset($_POST['idempotency_key']) && is_string($_POST['idempotency_key'])) ? $_POST['idempotency_key'] : '') !== true
        )
    {
      // a resent or outdated form, nothing goes to PAYONE
      $_SESSION['orders_payone_messages'][] = PAYONE_ERROR_FORM_RESENT;
    } elseif ($_SERVER['REQUEST_METHOD'] == 'POST') {
      if ($_POST['cmd'] == 'capture') {
        if (isset($_POST['positions'])) {
          $_POST['capture']['positions'] = $_POST['positions'];
        }
        $response = $payone->captureAmount($_POST['capture']);
        if ($response->getStatus() == 'ERROR') {
          $_SESSION['orders_payone_messages'][] = ERROR_OCCURED.": ".$response->getErrorcode().' '.$response->getErrormessage();
        } else {
          $_SESSION['orders_payone_messages'][] = AMOUNT_CAPTURED;
        }
      }
      if ($_POST['cmd'] == 'refund') {
        if (isset($_POST['positions'])) {
          $_POST['refund']['positions'] = $_POST['positions'];
        }
        $response = $payone->refundAmount($_POST['refund']);
        if ($response->getStatus() == 'ERROR') {
          $_SESSION['orders_payone_messages'][] = ERROR_OCCURED.": ".$response->getErrorcode().' '.$response->getErrormessage();
        } else {
          $_SESSION['orders_payone_messages'][] = AMOUNT_REFUNDED;
        }
      }
    }
  }
}
?>