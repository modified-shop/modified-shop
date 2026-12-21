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
  'TEXT_PAYPAL_ORDERS_HEADING' => 'PayPal Details',
  'TEXT_PAYPAL_NO_INFORMATION' => 'Keine Zahlungsdetails vorhanden',
  
  // transaction
  'TEXT_PAYPAL_TRANSACTION' => 'Zahlungsdetails',
  'TEXT_PAYPAL_TRANSACTION_ACCOUNT_OWNER' => 'Kontoinhaber:',
  'TEXT_PAYPAL_TRANSACTION_ADDRESS' => 'Versandadresse:',
  'TEXT_PAYPAL_TRANSACTION_METHOD' => 'Zahlart:',
  'TEXT_PAYPAL_TRANSACTION_EMAIL' => 'E-Mail Adresse:',
  'TEXT_PAYPAL_TRANSACTION_ACCOUNT_STATE' => 'Account Status:',
  'TEXT_PAYPAL_TRANSACTION_INTENT' => 'Intent:',
  'TEXT_PAYPAL_TRANSACTION_STATE' => 'Status:',
  'TEXT_PAYPAL_TRANSACTION_ID' => 'ID:',
  'TEXT_PAYPAL_TRANSACTION_ACTION' => 'Aktion:',
  'TEXT_PAYPAL_TRANSACTION_SUBMIT' => 'L&ouml;schen',
  'TEXT_PAYPAL_TRANSACTION_CONFIRM' => 'Sind Sie sicher, dass Sie die PayPal Zahlungsinformationen l&ouml;schen wollen?',

  
  // transactions
  'TEXT_PAYPAL_TRANSACTIONS_STATUS' => 'Transaktionen',
  'TEXT_PAYPAL_TRANSACTIONS_PAYMENT' => 'Zahlung:',
  'TEXT_PAYPAL_TRANSACTIONS_REASON' => 'Grund:',
  'TEXT_PAYPAL_TRANSACTIONS_STATE' => 'Status:',
  'TEXT_PAYPAL_TRANSACTIONS_TOTAL' => 'Betrag:',
  'TEXT_PAYPAL_TRANSACTIONS_VALID' => 'G&uuml;ltig bis:',
  'TEXT_PAYPAL_TRANSACTIONS_ID' => 'ID:',
  'TEXT_PAYPAL_TRANSACTIONS_FEE' => 'Geb&uuml;hr:',
  
  
  // instruction
  'TEXT_PAYPAL_INSTRUCTIONS' => 'Zahlungsanweisung',
  'TEXT_PAYPAL_INSTRUCTIONS_CHECKOUT' => 'Bitte &uuml;berweisen Sie den Betrag von %s bis sp&auml;testens %s auf folgendes Konto:',
  'TEXT_PAYPAL_INSTRUCTIONS_CHECKOUT_SHORT' => 'Bitte &uuml;berweisen Sie den Betrag von %s auf folgendes Konto:',
  'TEXT_PAYPAL_INSTRUCTIONS_AMOUNT' => 'Betrag:',
  'TEXT_PAYPAL_INSTRUCTIONS_REFERENCE' => 'Verwendungszweck:',
  'TEXT_PAYPAL_INSTRUCTIONS_PAYDATE' => 'Zahlbar bis:',
  'TEXT_PAYPAL_INSTRUCTIONS_ACCOUNT' => 'Bank:',
  'TEXT_PAYPAL_INSTRUCTIONS_HOLDER' => 'Inhaber:',
  'TEXT_PAYPAL_INSTRUCTIONS_IBAN' => 'IBAN:',
  'TEXT_PAYPAL_INSTRUCTIONS_BIC' => 'BIC:',
  
  
  // refund
  'TEXT_PAYPAL_REFUND' => 'R&uuml;ckzahlung',
  'TEXT_PAYPAL_REFUND_LEFT' => 'Anzahl m&ouml;glicher R&uuml;ckzahlungen: ',
  'TEXT_PAYPAL_REFUND_COMMENT' => 'Kommentar:<br />(maximal 127 Zeichen)',
  'TEXT_PAYPAL_REFUND_AMOUNT' => 'Betrag:',
  'TEXT_PAYPAL_REFUND_SUBMIT' => 'R&uuml;ckzahlung',
  'TEXT_PAYPAL_REFUND_CAPTURE' => 'Einziehung:',
  
  
  // capture
  'TEXT_PAYPAL_CAPTURE' => 'Zahlung einziehen',
  'TEXT_PAYPAL_CAPTURE_LEFT' => 'Anzahl m&ouml;glicher Einziehungen: ',
  'TEXT_PAYPAL_CAPTURE_IS_FINAL' => 'Letzte Einziehung:',
  'TEXT_PAYPAL_CAPTURE_AMOUNT' => 'Betrag:',
  'TEXT_PAYPAL_CAPTURE_SUBMIT' => 'Zahlung einziehen',
  'TEXT_PAYPAL_CAPTURED' => 'Zahlung eingezogen',
  'TEXT_PAYPAL_CAPTURE_AUTHORIZE' => 'Authorisierung:',
  
  
  // tracking
  'TEXT_PAYPAL_TRACKING' => 'Tracking',
  'TEXT_PAYPAL_TRACKING_ID' => 'ID:',
  'TEXT_PAYPAL_TRACKING_STATE' => 'Status:',
  'TEXT_PAYPAL_TRACKING_CARRIER' => 'Versandart:',
  'TEXT_PAYPAL_TRACKING_ACTION' => 'Aktion',
  'TEXT_PAYPAL_TRACKING_TRACE' => 'Track &amp; Trace',
  'TEXT_PAYPAL_TRACKING_SUBMIT' => 'Sendungsnummer &uuml;bertragen',
  'TEXT_PAYPAL_TRACKING_CANCEL' => 'l&ouml;schen',
  'TEXT_PAYPAL_TRACKING_NOT_SENT' => 'Die Sendungsnummer konnte nicht an PayPal &uuml;bertragen werden.',
  'TEXT_PAYPAL_TRACKING_NO_CAPTURE' => 'F&uuml;r diese Zahlung gibt es noch keinen abgeschlossenen Einzug. Die Sendungsnummer kann erst danach an PayPal &uuml;bertragen werden.',
  

  // products
  'TEXT_PAYPAL_PRODUCTS_TYPE' => 'Produktart',
  'TEXT_PAYPAL_CREATE_PRODUCT' => 'Artikel erstellen',
  
  
  // subscriptions
  'TEXT_PAYPAL_SUBSCRIPTIONS_HEADING' => 'PayPal Abonnement',
  'TEXT_PAYPAL_PLANS' => 'Plan',
  'TEXT_PAYPAL_NEW_PLAN' => 'Neuer Plan',
  'TEXT_PAYPAL_PLAN_SAVE' => 'Plan erstellen',
  'TEXT_PAYPAL_PLAN_PATCH' => 'Plan aktualisieren',
  'TEXT_PAYPAL_PLAN_STATUS' => 'Status',
  'TEXT_PAYPAL_PLAN_NAME' => 'Bezeichnung',
  'TEXT_PAYPAL_PLAN_DAY_NAME_INFO' => 'Die Bezeichnung wird dem Kunden anzgeigt und kann nicht mehr ge&auml;ndert werden.',
  'TEXT_PAYPAL_PLAN_INTERVAL' => 'Zahlung',
  'TEXT_PAYPAL_PLAN_CYCLE' => 'Laufzeit',
  'TEXT_PAYPAL_PLAN_CYCLE_NO_LIMIT' => 'bis auf Widerruf',
  'TEXT_PAYPAL_PLAN_FIXED_PRICE' => 'Preis',
  'TEXT_PAYPAL_PLAN_SETUP_FEE' => 'Einrichtungsgeb&uuml;hr',
  'TEXT_PAYPAL_PLAN_TAX_CLASS' => 'Steuerklasse',
  'TEXT_PAYPAL_PLAN_TAX_INCLUDE' => 'Steuer enthalten',
  
  'TEXT_PAYPAL_PLAN_DAY' => 'T&auml;glich',
  'TEXT_PAYPAL_PLAN_WEEK' => 'W&ouml;chentlich',
  'TEXT_PAYPAL_PLAN_MONTH' => 'Monatlich',
  'TEXT_PAYPAL_PLAN_YEAR' => 'J&auml;hrlich',
  
  'TEXT_PAYPAL_NO_CHANGE' => 'kann nicht mehr ge&auml;ndert werden',
  'TEXT_ACTIVE' => 'Aktiviert',
  'TEXT_INACTIVE' => 'Deaktiviert',

  'TEXT_NONE' => '--keine--',
  'TEXT_YES' => 'ja',
  'TEXT_NO' => 'nein',
  
  'TEXT_PAYPAL_BILLING' => 'Zahlungen',
  'TEXT_PAYPAL_BILLING_OUTSTANDING' => 'offener Betrag:',
  'TEXT_PAYPAL_BILLING_CYCLES_COMPLETED' => 'Zahlungen erfolgt:',
  'TEXT_PAYPAL_BILLING_CYCLES_REMAINING' => 'Zahlungen offen:',
  'TEXT_PAYPAL_BILLING_CYCLES_TOTAL' => 'Zahlungen gesamt:',
  'TEXT_PAYPAL_BILLING_TIME_NEXT' => 'N&auml;chste Zahlung:',
  'TEXT_PAYPAL_BILLING_TIME_FINAL' => 'Letzte Zahlung:',
  'TEXT_PAYPAL_BILLING_FAILED' => 'Fehlgeschlagen:',
  'TEXT_PAYPAL_CANCEL' => 'Zahlungen abbrechen',
  'TEXT_PAYPAL_CANCEL_SUBMIT' => 'Best&auml;tigen',

  // error
  'TEXT_PAYPAL_ERROR_AMOUNT' => 'Bitte geben Sie einen Betrag ein.',
  'TEXT_PAYPAL_ERROR_RESENT' => 'Dieses Formular ist nicht mehr g&uuml;ltig, zum Beispiel weil es bereits gesendet wurde. Es wurde nichts ausgef&uuml;hrt. Bitte pr&uuml;fen Sie die Transaktionen, bevor Sie es erneut versuchen.',
  'TEXT_PAYPAL_ERROR_BUSY' => 'Ihre Sitzung war durch eine andere Anfrage belegt, zum Beispiel durch das erste Senden dieses Formulars. Diese Anfrage hat nichts ausgef&uuml;hrt. Bitte &ouml;ffnen Sie die Bestellung erneut und pr&uuml;fen Sie die Transaktionen, bevor Sie es noch einmal versuchen.',
  'TEXT_PAYPAL_RELOAD' => 'Ihre Sitzung ist gerade durch eine andere Anfrage belegt, deshalb stehen die Zahlungsaktionen nicht bereit. Bitte laden Sie die Seite neu.',
  'TEXT_PAYPAL_ERROR_ALREADY_PAID' => 'Wir haben Ihre Zahlung bereits erhalten. Vielen Dank!',
  'TEXT_PAYPAL_ERROR_NO_PLAN' => 'Bitte w&auml;hlen Sie einen Plan.',
  'TEXT_PAYPAL_ERROR_MAX_PRODUCTS' => 'Dieser Artikel kann nur alleine gekauft werden.',
  'TEXT_PAYPAL_ERROR_CANCEL' => 'Bei der Stornierung ist ein Fehler aufgetreten.',
  'TEXT_PAYPAL_ERROR_SUBSCRIPTION_PRODUCTS' => 'Sie haben einen Abo Artikel im Warenkorb welcher nur alleine gekauft werden kann.',
  'TEXT_PAYPAL_ERROR_NOT_AVAILABLE' => 'Diese Zahlart steht gerade nicht zur Verf&uuml;gung.<br>Bitte w&auml;hlen Sie eine andere Zahlart.',
  'TEXT_PAYPAL_ERROR_WEBHOOKS' => 'Damit PayPal ordnungsgem&auml;&szlig; funktioniert m&uuml;ssen die Webhooks installiert werden!',
  
  // diverse
  'MODULE_PAYMENT_PAYPAL_TEXT_ORDER' => 'Ihre Bestellung bei '.(defined('STORE_NAME') ? STORE_NAME : ''),

  // status
  'TEXT_PAYPAL_NO_STATUS_CHANGE' => 'keine Status&auml;nderung',
  
  // template
  'TEXT_PAYPALINSTALLMENT_HEADING' => 'Zahlen Sie bequem und einfach in monatlichen Raten',
  'TEXT_PAYPALINSTALLMENT_DESCRIPTION' => 'Ihre Ratenzahlung und den passenden Finanzierungsplan k&ouml;nnen Sie im Rahmen des Bestellprozesses ausw&auml;hlen. Ihr Antrag erfolgt komplett online und wird in wenigen Schritten hier im Shop abgeschlossen.',

  'TEXT_PAYPALINSTALLMENT_RATING_PLAN' => 'Finanzierung ab %s in %s Raten mit Ratenzahlung Powered by PayPal',
  'TEXT_PAYPALINSTALLMENT_RATING_PLAN_SHORT' => 'Finanzierung ab %s im Monat mit',

  'TEXT_PAYPALINSTALLMENT_LEGAL' => 'Repr&auml;sentatives Beispiel gem. &sect; 6a PAngV',
  'TEXT_PAYPALINSTALLMENT_NOMINAL_RATE' => 'fester Sollzinssatz',
  'TEXT_PAYPALINSTALLMENT_APR' => 'effektiver Jahreszins',
  'TEXT_PAYPALINSTALLMENT_TOTAL_COST' => 'Gesamtbetrag',
  'TEXT_PAYPALINSTALLMENT_TOTAL_NETTO' => 'Nettodarlehensbetrag',
  'TEXT_PAYPALINSTALLMENT_TOTAL_INTEREST' => 'Zinsbetrag',
  'TEXT_PAYPALINSTALLMENT_MONTHLY_PAYMENT' => 'monatliche Raten in H&ouml;he von je',

  'TEXT_PAYPALINSTALLMENT_NOTICE' => 'Finanzierung verf&uuml;gbar ab %s bis %s Warenkorbwert mit',
  'TEXT_PAYPALINSTALLMENT_NOTICE_PRODUCT' => 'Sie k&ouml;nnen diesen Artikel auch finanzieren!',
  'TEXT_PAYPALINSTALLMENT_NOTICE_CART' => 'Sie k&ouml;nnen diesen Warenkorb auch finanzieren!',
  'TEXT_PAYPALINSTALLMENT_NOTICE_PAYMENT' => 'Sie k&ouml;nnen diese Bestellung auch finanzieren!',
  
  'TEXT_PAYPALINSTALLMENT_CREDITOR' => 'Darlehensgeber',
  'TEXT_PAYPALINSTALLMENT_INFO_LINK' => 'Informationen zu m&ouml;glichen Raten',

  'TEXT_PAYPAL_INSTRUMENT_DECLINED_ERROR' => 'Das gew&auml;hlte Zahlungsmittel wurde entweder von PayPal oder von der Bank abgelehnt, oder es kann f&uuml;r diese Zahlung nicht verwendet werden.',
  'TEXT_PAYPAL_PAYMENT_UNCONFIRMED_ERROR' => 'Wir konnten Ihre PayPal-Zahlung nicht best&auml;tigen. Ihre Bestellung bleibt vorgemerkt. Bitte pr&uuml;fen Sie in Ihrem PayPal-Konto, ob der Betrag abgebucht wurde, bevor Sie erneut bezahlen.',
  'IMAGE_ICON_STATUS_YELLOW' => 'vor&uuml;bergehend nicht verf&uuml;gbar',
);


// define 
foreach ($lang_array as $key => $val) {
  defined($key) or define($key, $val);
}
?>