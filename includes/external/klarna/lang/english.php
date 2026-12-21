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
  'TEXT_KLARNA_ORDERS_HEADING' => 'Klarna Details',
  
  'TEXT_KLARNA_TRANSACTION' => 'Transaction',
  'TEXT_KLARNA_TRANSACTION_METHOD' => 'Payment method:',
  'TEXT_KLARNA_TRANSACTION_REFERENCE' => 'Order:',
  'TEXT_KLARNA_TRANSACTION_STATUS' => 'Status:',
  'TEXT_KLARNA_TRANSACTION_FRAUD_STATUS' => 'Fraud status:',
  'TEXT_KLARNA_TRANSACTIONS_TOTAL' => 'Total amount:',
  'TEXT_KLARNA_TRANSACTIONS_CAPTURED' => 'Captured:',
  'TEXT_KLARNA_TRANSACTIONS_REFUNDED' => 'Refunded:',
  'TEXT_KLARNA_TRANSACTIONS_REMAINING' => 'Not captured:',
  
  'TEXT_KLARNA_TRANSACTIONS_STATUS' => 'Activity log',
  'TEXT_KLARNA_CAPTURE' => 'Capture',
  'TEXT_KLARNA_REFUND' => 'Refund',
  'TEXT_KLARNA_TRANSACTION_ID' => 'ID:',
  'TEXT_KLARNA_TRANSACTION_TOTAL' => 'Amount:',
  'TEXT_KLARNA_TRANSACTION_REFERENCE' => 'Reference:',
  'TEXT_KLARNA_TRANSACTION_ERROR_AMOUNT' => 'Please enter a valid amount.',
  'TEXT_KLARNA_TRANSACTION_ERROR_RESENT' => 'This form is no longer valid, for example because it was already sent. Nothing was run. Please check the transactions before you try again.',
  'TEXT_KLARNA_TRANSACTION_ERROR_BUSY' => 'Your session was busy with another request, for example the first send of this form. This request ran nothing. Please open the order again and check the transactions before you try once more.',
  'TEXT_KLARNA_TRANSACTION_RELOAD' => 'Your session is busy with another request, so the payment actions are not available. Please reload the page.',

  'TEXT_KLARNA_TRANSACTION_CAPTURE' => 'The amount was captured.',
  'TEXT_KLARNA_TRANSACTION_REFUND' => 'The amount was refunded.',
  'TEXT_KLARNA_TRANSACTION_CANCEL' => 'The order was cancelled.',
  
  'TEXT_KLARNA_CAPTURE_AMOUNT' => 'Amount:',
  'TEXT_KLARNA_CAPTURE_MAX_AMOUNT' => 'Maximum amount:',

  'TEXT_KLARNA_REFUND_AMOUNT' => 'Amount:',
  'TEXT_KLARNA_REFUND_DESCRIPTION' => 'Comment:',
  'TEXT_KLARNA_REFUND_MAX_AMOUNT' => 'Maximum amount:',
  
  'TEXT_KLARNA_CAPTURE_SUBMIT' => 'Capture',
  'TEXT_KLARNA_REFUND_SUBMIT' => 'Refund',
  'TEXT_KLARNA_CANCEL_SUBMIT' => 'Cancel order',

  'TEXT_KLARNA_NO_INFORMATION' => 'No payment details available',
);

foreach ($lang_array as $key => $val) {
  defined($key) or define($key, $val);
}
