<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

define('HEADING_TITLE', 'Konto-Wiederherstellung');
define('HEADING_SUBTITLE', 'Freigabe durch den Support nach gepr&uuml;ftem Nachweis');

define('WARNING_MAIL_OFF', 'Der E-Mail-Versand ist ausgeschaltet. Ohne Mail bekommt der Kunde keinen Link, deshalb ist keine Freigabe m&ouml;glich.');
define('WARNING_AUTH_OFF', 'Die Kunden-Anmeldung ist ausgeschaltet. Der Link der Wiederherstellung funktioniert nur, wenn sie eingeschaltet ist, deshalb ist keine Freigabe m&ouml;glich.');

define('TABLE_HEADING_SEARCH', 'Konto suchen');
define('TEXT_SEARCH_LABEL', 'Kunden-ID oder E-Mail-Adresse');
define('TEXT_SEARCH_INFO', 'Die Suche findet nur regul&auml;re Konten, keine G&auml;ste. Weicht die Adresse im Pr&uuml;fprozess ab, &auml;ndern Sie sie vorher in der Kundenverwaltung. Das verwirft offene Anforderungen.');
define('BUTTON_SUPPORT_SEARCH', 'Suchen');
define('TEXT_NOT_FOUND', 'Es gibt kein regul&auml;res Konto zu dieser Eingabe.');

define('TABLE_HEADING_PROCESS', 'Pr&uuml;fprozess');
define('TEXT_PROCESS_INFO', 'Vorlage f&uuml;r den Pr&uuml;fprozess: geeignete und ungeeignete Nachweise, Vier-Augen-Prinzip, Dokumentation.');
define('TEXT_PROCESS_SHOW', 'Vorlage anzeigen');

define('TABLE_HEADING_ACCOUNT', 'Konto');
define('TEXT_LABEL_CUSTOMER', 'Kunde');
define('TEXT_LABEL_EMAIL', 'E-Mail-Adresse');
define('TEXT_LABEL_GROUP', 'Kundengruppe');
define('TEXT_LABEL_STATE', 'Zustand');
define('TEXT_STATE_OPEN', 'Normal');
define('TEXT_STATE_LOCKED', 'Gesperrt, Wiederherstellung durch den Support offen');
define('TEXT_LABEL_PASSWORD', 'Passwort');
define('TEXT_PASSWORD_SET', 'Gesetzt');
define('TEXT_PASSWORD_REMOVED', 'Entfernt');
define('TEXT_LABEL_PASSKEYS', 'Passkeys');
define('TEXT_LABEL_TOTP', 'Authenticator-App');
define('TEXT_LABEL_CODES', 'Wiederherstellungscodes (unbenutzt)');
define('TEXT_LABEL_LINK', 'Support-Link');
define('TEXT_LINK_VALID', 'G&uuml;ltig bis %s');
define('TEXT_LINK_NONE', 'Kein g&uuml;ltiger Link (benutzt, abgelaufen, ersetzt oder an eine fr&uuml;here Adresse gesendet)');
define('TEXT_YES', 'Ja');
define('TEXT_NO', 'Nein');
define('TEXT_ADMIN_ACCOUNT', 'Admin-Konto');

define('TABLE_HEADING_RELEASE', 'Wiederherstellung freigeben');
define('TEXT_RELEASE_INFO', 'Die Freigabe sperrt das Konto sofort. Alle Sitzungen enden. Passwort, Passkeys, Authenticator-App und Wiederherstellungscodes werden entfernt. Der Kunde bekommt einen Link an die Kontoadresse, der eine Stunde g&uuml;ltig ist, und richtet damit ein neues Verfahren ein. Nach dem &Ouml;ffnen des Links hat er daf&uuml;r 30 Minuten Zeit.');
define('TEXT_LABEL_TARGET', 'Zieladresse');
define('TEXT_LABEL_REASON', 'Begr&uuml;ndung');
define('TEXT_REASON_INFO', 'Pflichtfeld, mindestens %d und h&ouml;chstens %d Zeichen. Nennen Sie den gepr&uuml;ften Nachweis und wer ihn gepr&uuml;ft hat. Die Begr&uuml;ndung steht im Protokoll.');
define('TEXT_LABEL_CONFIRM', 'Best&auml;tigung');
define('TEXT_CONFIRM_ADDRESS', 'Die Adresse ist im Pr&uuml;fprozess best&auml;tigt.');
define('BUTTON_SUPPORT_RELEASE', 'Wiederherstellung freigeben');
define('TEXT_RESEND_INFO', 'Das Konto ist gesperrt. Ein neuer Link ersetzt den bisherigen, der alte Link wird ung&uuml;ltig. Eine Wiederherstellung, die der Kunde mit dem alten Link begonnen hat, endet. Fragen Sie den Kunden deshalb vorher, ob er sie abgebrochen hat. Auch f&uuml;r den neuen Link ist eine neue Begr&uuml;ndung n&ouml;tig.');
define('BUTTON_SUPPORT_RESEND', 'Neuen Link senden');

define('TEXT_DENIED_MAIN', 'Das Konto des Hauptadmins (ID 1) kann nicht freigegeben werden.');
define('TEXT_DENIED_ADMIN', 'Admin-Konten darf nur der Hauptadmin (ID 1) freigeben.');
define('TEXT_DENIED_GENERIC', 'Sie d&uuml;rfen dieses Konto nicht freigeben.');
define('TEXT_NO_RECOVERY_METHOD', 'Die Einstellungen der Kunden-Anmeldung lassen f&uuml;r diese Kontoart keine Wiederherstellung zu. Mit dem Link richtet der Kunde ein neues Verfahren ein. Daf&uuml;r braucht es Passkeys an der Adresse des Shops oder die Authenticator-App (TOTP) zusammen mit dem Passwort. Schalten Sie eines davon auf der Seite &bdquo;Kunden-Anmeldung&ldquo; ein.');

define('SUCCESS_RELEASED', 'Das Konto ist gesperrt. Der Link zur Wiederherstellung ging an %s.');
define('SUCCESS_RESENT', 'Der neue Link ging an %s. Der bisherige Link ist ung&uuml;ltig.');
define('ERROR_REASON', 'Die Begr&uuml;ndung muss mindestens %d Zeichen haben.');
define('ERROR_REASON_LONG', 'Die Begr&uuml;ndung darf h&ouml;chstens %d Zeichen haben.');
define('ERROR_CONFIRM', 'Best&auml;tigen Sie, dass die Adresse im Pr&uuml;fprozess best&auml;tigt ist.');
define('ERROR_DENIED', 'Sie d&uuml;rfen dieses Konto nicht freigeben.');
define('ERROR_CUSTOMER', 'Es gibt kein regul&auml;res Konto mit einer E-Mail-Adresse zu dieser ID.');
define('ERROR_STATE_LOCKED', 'Das Konto ist schon gesperrt. Senden Sie einen neuen Link.');
define('ERROR_STATE_OPEN', 'Das Konto ist nicht gesperrt. Geben Sie es zuerst frei.');
define('ERROR_STATE_WRITE', 'Das Konto konnte nicht gesperrt werden. Am Konto wurde nichts ge&auml;ndert.');
define('ERROR_MAIL_OFF', 'Der E-Mail-Versand ist ausgeschaltet. Es wurde nichts ge&auml;ndert.');
define('ERROR_AUTH_OFF', 'Die Kunden-Anmeldung ist ausgeschaltet. Es wurde nichts ge&auml;ndert.');
define('ERROR_METHOD', 'Die Einstellungen der Kunden-Anmeldung lassen f&uuml;r dieses Konto keine Wiederherstellung zu. Es wurde nichts ge&auml;ndert.');
define('ERROR_MAIL_TEXTS', 'F&uuml;r die Sprache des Kunden fehlen Mailtexte oder Vorlagen. Es wurde nichts ge&auml;ndert.');
define('ERROR_LOG', 'Der Protokolleintrag konnte nicht geschrieben werden. Am Konto wurde nichts ge&auml;ndert.');
define('ERROR_SUPPORT_MAIL', 'Das Konto ist gesperrt, aber die Mail konnte nicht verschickt werden. Der Link wurde verworfen. Pr&uuml;fen Sie den Mailversand und senden Sie einen neuen Link.');
define('ERROR_STORE', 'Das Konto ist gesperrt, aber der Link konnte nicht gespeichert werden. Senden Sie einen neuen Link.');
define('ERROR_HARDEN', 'Das Konto ist gesperrt, aber nicht alle bisherigen Zug&auml;nge des Kunden lie&szlig;en sich entfernen. Senden Sie einen neuen Link. Das wiederholt das Entfernen.');
define('ERROR_SESSION', 'Das Konto ist gesperrt, aber die Sitzungen des Kunden lie&szlig;en sich nicht beenden. Es ging kein neuer Link raus. Senden Sie einen neuen Link.');
define('ERROR_BUSY', 'Das Konto wird gerade ge&auml;ndert. Es wurde nichts ge&auml;ndert, versuchen Sie es gleich noch einmal.');
define('ERROR_EXCEPTION', 'Die Aktion ist mit einem Fehler abgebrochen, und der Zustand des Kontos ist nicht lesbar. Pr&uuml;fen Sie das Konto. Ist es gesperrt, senden Sie einen neuen Link.');
define('ERROR_EXCEPTION_LOCKED', 'Die Aktion ist mit einem Fehler abgebrochen. Das Konto ist gesperrt. Senden Sie einen neuen Link.');
define('ERROR_EXCEPTION_OPEN', 'Die Aktion ist mit einem Fehler abgebrochen. Das Konto ist nicht gesperrt. Am Konto wurde nichts ge&auml;ndert.');
define('ERROR_READ', 'Die Daten des Kontos konnten nicht gelesen werden. Es wurde nichts ge&auml;ndert. Pr&uuml;fen Sie die Datenbank und laden Sie die Seite neu.');
define('ERROR_LOG_READ', 'Das Protokoll des Kontos konnte nicht gelesen werden. Die angezeigte Liste ist unvollst&auml;ndig oder leer.');

define('TEXT_LOG_EMPTY', 'Zu diesem Konto gibt es keine Eintr&auml;ge.');
define('TEXT_LOG_LIMIT', 'Die Liste zeigt nur die neuesten %d Eintr&auml;ge. &Auml;ltere Eintr&auml;ge bleiben bis zum Ende der Aufbewahrungsfrist in der Datenbank.');
define('TABLE_HEADING_TIME', 'Zeit');
define('TABLE_HEADING_ACTION', 'Aktion');
define('TABLE_HEADING_ADMIN', 'Mitarbeiter');
define('TABLE_HEADING_REASON', 'Begr&uuml;ndung');
define('TABLE_HEADING_TARGET', 'Zieladresse');
define('TEXT_ACTION_RELEASE', 'Freigabe');
define('TEXT_ACTION_LINK_RESENT', 'Neuer Link');
define('TEXT_ACTION_COMPLETED', 'Abgeschlossen');
define('TEXT_ACTION_EXPIRED', 'Link abgelaufen');
define('TEXT_ADMIN_SYSTEM', 'System');
