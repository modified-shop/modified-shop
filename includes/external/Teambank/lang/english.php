<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/


  $lang_array = array(
    'TEXT_TEAMBANK_ORDERS_HEADING' => 'Teambank Details',
    'TEXT_TEAMBANK_PENDING_HEADING' => 'Needs attention',
    'TEXT_TEAMBANK_PENDING_INFO' => 'The automatic reconciliation handed this transaction over to you. The reason is in the order status history. Check its status with the payment service, then hand it back to the reconciliation. The order has to sit on the temporary order status of its payment module for that, so the reconciliation does not overwrite a decision that was already made.',
    'TEXT_TEAMBANK_PENDING_SUBMIT' => 'Reconcile again',
    'TEXT_TEAMBANK_PENDING_SUCCESS' => 'The transaction was handed back to the automatic reconciliation.',
    'TEXT_TEAMBANK_PENDING_ERROR' => 'The transaction could not be handed back. Put the order back on the temporary order status of its payment module first.',
    'TEXT_TEAMBANK_PENDING_REVERSED' => 'The order was cancelled, which set its totals to zero. It cannot go back to the reconciliation because of that. Settle the transaction with the payment service and place a new order if one is needed.',
    'TEXT_TEAMBANK_NO_INFORMATION' => 'No payment details available',
    
    'TEXT_TEAMBANK_TRANSACTION' => 'Payment details',
    'TEXT_TEAMBANK_TRANSACTION_STATE' => 'Status:',
    'TEXT_TEAMBANK_TRANSACTION_ID' => 'ID:',
    'TEXT_TEAMBANK_TRANSACTION_CUSTOMER' => 'Customer:',
    'TEXT_TEAMBANK_TRANSACTION_TOTAL' => 'Total amount:',
    'TEXT_TEAMBANK_TRANSACTION_REFUNDED' => 'Refunds',
    'TEXT_TEAMBANK_TRANSACTION_BALANCE' => 'Remaining amount:',
    'TEXT_TEAMBANK_TRANSACTION_CLEARING' => 'Paid on:',
    'TEXT_TEAMBANK_TRANSACTION_VALID' => 'Valid until:',
    
    'TEXT_TEAMBANK_TRANSACTIONS_STATUS' => 'Transactions',
    'TEXT_TEAMBANK_TRANSACTIONS_STATE' => 'Status:',
    'TEXT_TEAMBANK_TRANSACTIONS_ID' => 'ID:',
    'TEXT_TEAMBANK_TRANSACTIONS_AMOUNT' => 'Amount:',
    
    'TEXT_TEAMBANK_TRACKING_TRACE' => 'Track &amp; Trace',
    'TEXT_TEAMBANK_TRACKING_NO_INFO' => 'No shipping information available',
    'TEXT_TEAMBANK_TRACKING_SUBMIT' => 'Confirm shipment',

    'TEXT_TEAMBANK_CAPTURED_SUCCESS' => 'The shipment was confirmed to Teambank.',
    'TEXT_TEAMBANK_CAPTURED_ERROR' => 'The shipment could not be confirmed to Teambank.',

    'TEXT_TEAMBANK_REFUND' => 'Refund',
    'TEXT_TEAMBANK_REFUND_AMOUNT' => 'Amount:',
    'TEXT_TEAMBANK_REFUND_SUBMIT' => 'Refund',    
    'TEXT_TEAMBANK_REFUND_SUCCESS' => 'The refund was confirmed.',
    'TEXT_TEAMBANK_REFUND_ERROR' => 'The refund was not successful.',
    'TEXT_TEAMBANK_ERROR_AMOUNT' => 'Please enter a valid amount.',
    'TEXT_TEAMBANK_ERROR_RESENT' => 'This form is no longer valid, for example because it was already sent. Nothing was run. Please check the transactions before you try again.',
    'TEXT_TEAMBANK_ERROR_BUSY' => 'Your session was busy with another request, for example the first send of this form. This request ran nothing. Please open the order again and check the transactions before you try once more.',
    'TEXT_TEAMBANK_RELOAD' => 'Your session is busy with another request, so the payment actions are not available. Please reload the page.',
  );
  
  // define 
  foreach ($lang_array as $key => $val) {
    defined($key) or define($key, $val);
  }
