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
  
    $orders_array = array(
      'easycredit',
      'easyinvoice',
    );
    
    if (in_array($order->info['payment_method'], $orders_array)) {
      require_once(DIR_FS_EXTERNAL.'Teambank/classes/TeambankPayment.php');
      require_once(DIR_FS_INC.'use_idempotency_key.inc.php');
      require_once(DIR_FS_INC.'xtc_session_holds_lock.inc.php');
  
      $TeambankPayment = new TeambankPayment();
      $TeambankPayment->init($order->info['payment_method']);
  
      // action
      if (isset($_POST['cmd'])) {
        $idempotency_key = ((isset($_POST['idempotency_key']) && is_string($_POST['idempotency_key'])) ? $_POST['idempotency_key'] : '');
        switch ($_POST['cmd']) {
          case 'recheck':
            $recheck = $TeambankPayment->reset_pending_transaction($oID);
            if ($recheck === true) {
              $messageStack->add_session(TEXT_TEAMBANK_PENDING_SUCCESS, 'success');
            } elseif ($recheck === 'reversed') {
              $messageStack->add_session(TEXT_TEAMBANK_PENDING_REVERSED);
            } else {
              $messageStack->add_session(TEXT_TEAMBANK_PENDING_ERROR);
            }
            break;

          case 'capture':
            if (xtc_session_holds_lock() !== true) {
              // the session of this request is not saved, so the message goes to this page and not through a redirect
              $messageStack->add(TEXT_TEAMBANK_ERROR_BUSY, 'error');
              $teambank_action_busy = true;
              break;
            }
            if (use_idempotency_key($idempotency_key) !== true) {
              // a resent or outdated form, nothing goes to easyCredit
              // this request read the messages of the first send, without them the redirect would show the refusal alone
              foreach ($messageStack->errors as $type => $messages) {
                foreach ($messages as $message) {
                  $messageStack->add_session($message, $type);
                }
              }
              $messageStack->add_session(TEXT_TEAMBANK_ERROR_RESENT);
              break;
            }
            try {
              $TeambankPayment->ecMerchant->confirmShipment($_POST['transactionId'], ((isset($_POST['tracking'])) ? $_POST['tracking'] : null));
              $messageStack->add_session(TEXT_TEAMBANK_CAPTURED_SUCCESS, 'success');
            } catch (Exception $e) {
              $messageStack->add_session(TEXT_TEAMBANK_CAPTURED_ERROR);
            }
            break;
            
          case 'refund':
            if (xtc_session_holds_lock() !== true) {
              // the session of this request is not saved, so the message goes to this page and not through a redirect
              $messageStack->add(TEXT_TEAMBANK_ERROR_BUSY, 'error');
              $teambank_action_busy = true;
            } elseif (use_idempotency_key($idempotency_key) !== true) {
              // a resent or outdated form, nothing goes to easyCredit
              // this request read the messages of the first send, without them the redirect would show the refusal alone
              foreach ($messageStack->errors as $type => $messages) {
                foreach ($messages as $message) {
                  $messageStack->add_session($message, $type);
                }
              }
              $messageStack->add_session(TEXT_TEAMBANK_ERROR_RESENT);
            } elseif ($_POST['refund_price'] > 0) {
              $TransactionInformation = $TeambankPayment->ecMerchant->getTransaction($_POST['transactionId']);
              if ($_POST['refund_price'] <= $TransactionInformation->getOrderDetails()->getCurrentOrderValue()) {
                try {
                  $TeambankPayment->ecMerchant->cancelOrder($_POST['transactionId'], $_POST['refund_price']);
                  $messageStack->add_session(TEXT_TEAMBANK_REFUND_SUCCESS, 'success');
                } catch (Exception $e) {
                  $messageStack->add_session(TEXT_TEAMBANK_REFUND_ERROR);
                }
              } else {
                $messageStack->add_session(TEXT_TEAMBANK_ERROR_AMOUNT);
              }
            } else {
              $messageStack->add_session(TEXT_TEAMBANK_ERROR_AMOUNT);
            }
            break;
        }
      }
    }
  }
