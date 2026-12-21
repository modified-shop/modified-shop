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
  
  'TEXT_KLARNA_TRANSACTION' => 'Transaktion',
  'TEXT_KLARNA_TRANSACTION_METHOD' => 'Zahlungsmethode:',
  'TEXT_KLARNA_TRANSACTION_REFERENCE' => 'Bestellung:',
  'TEXT_KLARNA_TRANSACTION_STATUS' => 'Status:',
  'TEXT_KLARNA_TRANSACTION_FRAUD_STATUS' => 'Betrugsstatus:',
  'TEXT_KLARNA_TRANSACTIONS_TOTAL' => 'Gesamtbetrag:',
  'TEXT_KLARNA_TRANSACTIONS_CAPTURED' => 'Aktiviert:',
  'TEXT_KLARNA_TRANSACTIONS_REFUNDED' => 'Zur&uuml;ckerstattet:',
  'TEXT_KLARNA_TRANSACTIONS_REMAINING' => 'Nicht aktiviert:',
  
  'TEXT_KLARNA_TRANSACTIONS_STATUS' => 'Aktivit&auml;tsprotokoll',
  'TEXT_KLARNA_CAPTURE' => 'Aktivierung',
  'TEXT_KLARNA_REFUND' => 'R&uuml;ckerstattung',
  'TEXT_KLARNA_TRANSACTION_ID' => 'ID:',
  'TEXT_KLARNA_TRANSACTION_TOTAL' => 'Betrag:',
  'TEXT_KLARNA_TRANSACTION_REFERENCE' => 'Referenz:',
  'TEXT_KLARNA_TRANSACTION_ERROR_AMOUNT' => 'Bitte geben Sie einen g&uuml;ltigen Betrag ein.',
  'TEXT_KLARNA_TRANSACTION_ERROR_RESENT' => 'This form is no longer valid, for example because it was already sent. Nothing was run. Please check the transactions before you try again.',
  'TEXT_KLARNA_TRANSACTION_ERROR_BUSY' => 'Your session was busy with another request, for example the first send of this form. This request ran nothing. Please open the order again and check the transactions before you try once more.',
  'TEXT_KLARNA_TRANSACTION_RELOAD' => 'Your session is busy with another request, so the payment actions are not available. Please reload the page.',

  'TEXT_KLARNA_TRANSACTION_CAPTURE' => 'Der Betrag wurde erfolgreich aktiviert.',
  'TEXT_KLARNA_TRANSACTION_REFUND' => 'Der Betrag wurde erfolgreich erstattet.',
  'TEXT_KLARNA_TRANSACTION_CANCEL' => 'Die Bestellung wurde erfolgreich storniert.',
  
  'TEXT_KLARNA_CAPTURE_AMOUNT' => 'Betrag:',
  'TEXT_KLARNA_CAPTURE_MAX_AMOUNT' => 'Maximaler Betrag:',

  'TEXT_KLARNA_REFUND_AMOUNT' => 'Betrag:',
  'TEXT_KLARNA_REFUND_DESCRIPTION' => 'Comment:',
  'TEXT_KLARNA_REFUND_MAX_AMOUNT' => 'Maximaler Betrag:',
  
  'TEXT_KLARNA_CAPTURE_SUBMIT' => 'Aktivieren',
  'TEXT_KLARNA_REFUND_SUBMIT' => 'R&uuml;ckerstatten',
  'TEXT_KLARNA_CANCEL_SUBMIT' => 'Bestellung Stornieren',

  'TEXT_KLARNA_NO_INFORMATION' => 'no paymentdetails available',
);

foreach ($lang_array as $key => $val) {
  defined($key) or define($key, $val);
}
