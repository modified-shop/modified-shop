<?php
/* --------------------------------------------------------------
   $Id$   

   XT-Commerce - community made shopping
   http://www.xt-commerce.com

   Copyright (c) 2003 XT-Commerce
   --------------------------------------------------------------
   based on: 
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommerce(customers.php,v 1.13 2002/06/15); www.oscommerce.com 
   (c) 2003 nextcommerce (customers.php,v 1.8 2003/08/15); www.nextcommerce.org

   Released under the GNU General Public License 
   --------------------------------------------------------------*/

define('HEADING_TITLE', 'Kunden');
define('HEADING_TITLE_SEARCH', 'Suche:');

define('TABLE_HEADING_CUSTOMERSCID','Kundennummer');
define('TABLE_HEADING_FIRSTNAME', 'Vorname');
define('TABLE_HEADING_LASTNAME', 'Nachname');
define('TABLE_HEADING_COUNTRY_NAME', 'Land');
define('TABLE_HEADING_ACCOUNT_CREATED', 'erstellt am');
define('TABLE_HEADING_ACTION', 'Aktion');
define('TABLE_HEADING_EDIT','Edit');

define('TEXT_DATE_ACCOUNT_CREATED', 'Zugang erstellt am:');
define('TEXT_DATE_ACCOUNT_LAST_MODIFIED', 'letzte &Auml;nderung:');
define('TEXT_INFO_DATE_LAST_LOGON', 'letzte Anmeldung:');
define('TEXT_INFO_NUMBER_OF_LOGONS', 'Anzahl der Anmeldungen:');
define('TEXT_INFO_COUNTRY', 'Land:');
define('TEXT_INFO_NUMBER_OF_REVIEWS', 'Anzahl der Produktrezensionen:');
define('TEXT_DELETE_INTRO', 'Wollen Sie diesen Kunden wirklich l&ouml;schen?');
define('TEXT_DELETE_REVIEWS', '%s Rezension(en) l&ouml;schen');
define('TEXT_INFO_HEADING_DELETE_CUSTOMER', 'Kunden l&ouml;schen');
define('ERROR_CUSTOMERS_DELETE_FAILED', 'Diese Kunden konnten nicht vollst&auml;ndig gel&ouml;scht werden: %s. Die Konten bestehen weiter, einzelne Daten wie die Zuordnung der Bestellungen sind bereits entfernt. L&ouml;schen Sie die Konten erneut.');
define('ERROR_CUSTOMERS_DELETE_NEWSLETTER_FAILED', 'Diese Kunden wurden nicht gel&ouml;scht, weil die Abmeldung vom Newsletter fehlgeschlagen ist: %s. Die Konten bestehen mit ihren Bestellungen und Bewertungen weiter, die Ursache steht im Fehlerprotokoll. Versuchen Sie es sp&auml;ter erneut oder l&ouml;schen Sie die Konten ohne Newsletter-Abmeldung.');
define('TYPE_BELOW', 'Bitte unten eingeben');
define('PLEASE_SELECT', 'Ausw&auml;hlen');
define('HEADING_TITLE_STATUS','Kundengruppe');
define('TEXT_ALL_CUSTOMERS','Alle Gruppen');
define('TEXT_INFO_HEADING_STATUS_CUSTOMER','Kundengruppe');
define('TABLE_HEADING_NEW_VALUE','Neuer Status');
define('TABLE_HEADING_DATE_ADDED','Datum');
define('TEXT_NO_CUSTOMER_HISTORY','--Keine &Auml;nderung bisher--');
define('TABLE_HEADING_GROUPIMAGE','Icon');
define('ENTRY_MEMO','Memo');
define('TEXT_DATE','Datum');
define('TEXT_TITLE','Titel');
define('TEXT_POSTER','Verfasser');
define('ENTRY_PASSWORD_CUSTOMER','Passwort:');
define('TABLE_HEADING_ACCOUNT_TYPE','Konto');
define('TEXT_ACCOUNT','Ja');
define('TEXT_GUEST','Nein');
define('NEW_ORDER','Neue Bestellung?');
define('ENTRY_PAYMENT_UNALLOWED','Nicht erlaubte Zahlungsmodule:');
define('ENTRY_SHIPPING_UNALLOWED','Nicht erlaubte Versandmodule:');
define('ENTRY_NEW_PASSWORD','Neues Passwort:');

// NEU HINZUGEFUEGT 04.12.2008 - UMSATZANZEIGE BEI KUNDEN 03.12.2008
define('TABLE_HEADING_UMSATZ','Umsatz');

// BOF - web28 - 2010-05-28 - added  customers_email_address
define('TABLE_HEADING_EMAIL','E-Mail');
// EOF - web28 - 2010-05-28 - added  customers_email_address

define('TEXT_INFO_HEADING_ADRESS_BOOK', 'Adressbuch');
define('TEXT_INFO_DELETE', '<b>Diesen Adressbucheintrag l&ouml;schen?</b>');
define('TEXT_INFO_DELETE_DEFAULT', '<b>Dieser Adressbucheintrag kann nicht gel&ouml;scht werden!</b>'); 

define('TABLE_HEADING_AMOUNT','Guthaben');
define('WARNING_CUSTOMER_ALREADY_EXISTS', 'Das Gastkonto kann nicht in ein Kundenkonto umgewandelt werden. Diese E-Mail-Adresse wird bereits f&uuml;r ein Kundenkonto verwendet.');
define('TEXT_CONVERT_GUEST_ACCOUNT', 'Gastkonto in Kundenkonto umwandeln');
define('TEXT_KEEP_CUSTOMERS_STATUS', 'Bisherige Kundengruppe beibehalten');
define('ERROR_CUSTOMERS_STATUS_NOT_SAVED', 'Kundengruppe und Kontotyp von %s (Kunden-ID %s) wurden nicht ge&auml;ndert, weil das Speichern fehlgeschlagen ist. Bitte versuchen Sie es erneut.');
define('WARNING_CUSTOMERS_OWN_SESSION_VERSION', 'Die &Auml;nderung wurde gespeichert, die neue Sitzungsversion konnte aber nicht best&auml;tigt werden. Sie m&uuml;ssen sich eventuell neu anmelden.');

define('TEXT_INFO_HEADING_STATUS_NEW_ORDER','Neue Bestellung');
define('TEXT_INFO_PAYMENT','Zahlart:');
define('TEXT_INFO_SHIPPING','Versandart:');
define('TEXT_INFO_NO_SHIPPING','Keine Versandart verf&uuml;gbar. Installieren Sie ein Versandmodul mit Sprachdatei f&uuml;r diese Sprache, um eine Bestellung anzulegen.');
define('ERROR_NEW_ORDER_NO_DEFAULT_ADDRESS', 'F&uuml;r dieses Kundenkonto ist keine Standardadresse hinterlegt. Legen Sie im Adressbuch eine Standardadresse an, bevor Sie eine Bestellung anlegen.');
define('ERROR_NEW_ORDER_FAILED', 'Die Bestellung konnte nicht angelegt werden.');
define('WARNING_CUSTOMERS_STATUS_BUSY', 'Kundengruppe und Kontotyp mindestens eines Kontos wurden nicht ge&auml;ndert. Entweder bearbeitet gerade ein anderer Vorgang das Konto, z. B. das L&ouml;schen eines Gastkontos, oder die Datenbank hat keine weitere Verbindung zugelassen. Bitte versuchen Sie es erneut.');
define('TEXT_INFO_NEWSLETTER_AT_REGISTRATION', 'Newsletter bei Registrierung:');
define('TEXT_INFO_NEWSLETTER_STATUS', 'Newsletter abonniert:');

define('TEXT_ACTIVE_ELEMENT','Aktives Element');
define('TEXT_MARKED_ELEMENTS','Markierte Elemente');
define('TEXT_INFO_HEADING_DELETE_ELEMENTS', 'Elemente l&ouml;schen');
define('TEXT_INFO_HEADING_STATUS_ELEMENTS', 'Elemente Kundengruppe');
define('TEXT_DELETE_REVIEWS_ELEMENTS', 'Rezensionen l&ouml;schen');
define('TEXT_DELETE_NEWSLETTER', 'E-Mail-Adresse vom Newsletter abmelden');
define('TEXT_DELETE_NEWSLETTER_ELEMENTS', 'E-Mail-Adressen vom Newsletter abmelden');

define('TEXT_INFO_DATE','Datum');
define('TEXT_INFO_IP','IP');
define('TEXT_INFO_REFID','RefID');
?>