<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // page account_security.php of the module customers_auth
  defined('CUSTOMERS_AUTH_ACCOUNT_NAVBAR_1') OR define('CUSTOMERS_AUTH_ACCOUNT_NAVBAR_1', 'Ihr Konto');
  defined('CUSTOMERS_AUTH_ACCOUNT_NAVBAR_2') OR define('CUSTOMERS_AUTH_ACCOUNT_NAVBAR_2', 'Anmeldung und Sicherheit');
  defined('CUSTOMERS_AUTH_ACCOUNT_HEADING') OR define('CUSTOMERS_AUTH_ACCOUNT_HEADING', 'Anmeldung und Sicherheit');

  // labels of the buttons that differ from the shop standard
  defined('CUSTOMERS_AUTH_BUTTON_PASSKEY') OR define('CUSTOMERS_AUTH_BUTTON_PASSKEY', 'Mit Passkey');
  defined('CUSTOMERS_AUTH_BUTTON_SETUP') OR define('CUSTOMERS_AUTH_BUTTON_SETUP', 'Einrichten');
  defined('CUSTOMERS_AUTH_BUTTON_ON') OR define('CUSTOMERS_AUTH_BUTTON_ON', 'Einschalten');
  defined('CUSTOMERS_AUTH_BUTTON_OFF') OR define('CUSTOMERS_AUTH_BUTTON_OFF', 'Ausschalten');

  // overview
  defined('CUSTOMERS_AUTH_ACCOUNT_OVERVIEW_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_OVERVIEW_INTRO', 'Hier sehen Sie, wie Sie sich anmelden und wie Ihr Konto gesch&uuml;tzt ist.');
  defined('CUSTOMERS_AUTH_ACCOUNT_METHODS_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_METHODS_TITLE', 'Passkey und Authenticator-App');
  defined('CUSTOMERS_AUTH_ACCOUNT_METHODS_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_METHODS_INTRO', 'Beides macht Ihre Anmeldung stark. Ist ein Passkey oder eine Authenticator-App eingerichtet, reicht eine Anmeldung nur mit dem Passwort oder nur per E-Mail nicht mehr.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_DESC') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_DESC', 'Ein Passkey liegt auf Ihrem Ger&auml;t oder in Ihrem Passwort-Manager. Die Anmeldung erfolgt per Fingerabdruck, Gesichtserkennung oder Ger&auml;tesperre. Passkeys werden nicht zwischen allen Ger&auml;ten synchronisiert. Legen Sie deshalb f&uuml;r jedes Ger&auml;t, das Sie nutzen, einen eigenen Passkey an.');
  defined('CUSTOMERS_AUTH_ACCOUNT_TOTP_DESC') OR define('CUSTOMERS_AUTH_ACCOUNT_TOTP_DESC', 'Eine Authenticator-App zeigt alle 30 Sekunden einen 6-stelligen Code. Sie geben ihn bei der Anmeldung als zweiten Faktor ein.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_LINK_DESC') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_LINK_DESC', 'Wir schicken Ihnen einen Link per E-Mail. Er gilt nur einmal und 10 Minuten lang. Damit melden Sie sich ohne Passwort an.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_CODE_DESC') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_CODE_DESC', 'Wir schicken Ihnen einen 8-stelligen Code per E-Mail. Er gilt nur einmal und 10 Minuten lang. Sie geben ihn im selben Browser ein, in dem Sie sich anmelden.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_DESC') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_DESC', 'Jeder Wiederherstellungscode gilt nur einmal. Bewahren Sie die Codes sicher auf, zum Beispiel ausgedruckt. Damit kommen Sie in Ihr Konto, wenn Ihnen Passkey oder Authenticator-App fehlen.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_TITLE', 'Passwort');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET', 'Ein Passwort ist gesetzt.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_REMOVED') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_REMOVED', 'Kein Passwort. Sie melden sich ohne Passwort an.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_CHANGE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_CHANGE', 'Passwort &auml;ndern');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_REMOVED_MENU') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_REMOVED_MENU', 'Ihr Konto hat derzeit kein Passwort. &Uuml;ber &bdquo;Passwort &auml;ndern&ldquo; in der Kontonavigation legen Sie eines fest.');
  defined('CUSTOMERS_AUTH_ACCOUNT_LEVEL_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_LEVEL_TITLE', 'Schutzstufe');
  defined('CUSTOMERS_AUTH_ACCOUNT_LEVEL_STRONG_PASSKEY') OR define('CUSTOMERS_AUTH_ACCOUNT_LEVEL_STRONG_PASSKEY', 'Stark: Ihr Konto hat einen Passkey.');
  defined('CUSTOMERS_AUTH_ACCOUNT_LEVEL_STRONG_TOTP') OR define('CUSTOMERS_AUTH_ACCOUNT_LEVEL_STRONG_TOTP', 'Stark: Ihr Konto hat eine Authenticator-App.');
  defined('CUSTOMERS_AUTH_ACCOUNT_LEVEL_STRONG_BOTH') OR define('CUSTOMERS_AUTH_ACCOUNT_LEVEL_STRONG_BOTH', 'Stark: Ihr Konto hat einen Passkey und eine Authenticator-App.');
  defined('CUSTOMERS_AUTH_ACCOUNT_LEVEL_STRONG_DUTY') OR define('CUSTOMERS_AUTH_ACCOUNT_LEVEL_STRONG_DUTY', 'Stark: Dieser Shop verlangt f&uuml;r Ihr Konto einen Passkey oder einen zweiten Faktor.');
  defined('CUSTOMERS_AUTH_ACCOUNT_LEVEL_STRONG_INFO') OR define('CUSTOMERS_AUTH_ACCOUNT_LEVEL_STRONG_INFO', 'Eine Anmeldung nur mit dem Passwort oder nur per E-Mail reicht nicht aus.');
  defined('CUSTOMERS_AUTH_ACCOUNT_LEVEL_DUTY') OR define('CUSTOMERS_AUTH_ACCOUNT_LEVEL_DUTY', 'Der Shop verlangt diesen Schutz f&uuml;r Ihr Konto.');
  defined('CUSTOMERS_AUTH_ACCOUNT_LEVEL_BASIC') OR define('CUSTOMERS_AUTH_ACCOUNT_LEVEL_BASIC', 'Basis: Sie melden sich mit dem Passwort oder per E-Mail an, ohne zweiten Faktor. Mit einem Passkey oder einer Authenticator-App wird der Schutz stark.');
  defined('CUSTOMERS_AUTH_ACCOUNT_LEVEL_BASIC_NO_PASSWORD') OR define('CUSTOMERS_AUTH_ACCOUNT_LEVEL_BASIC_NO_PASSWORD', 'Basis: Ihr Konto hat keinen zweiten Faktor. Mit einem Passkey oder einer Authenticator-App wird der Schutz stark.');
  defined('CUSTOMERS_AUTH_ACCOUNT_TOTP_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_TOTP_TITLE', 'Authenticator-App');
  defined('CUSTOMERS_AUTH_ACCOUNT_TOTP_INFO') OR define('CUSTOMERS_AUTH_ACCOUNT_TOTP_INFO', 'Eine Authenticator-App erzeugt alle 30 Sekunden einen Code, den Sie bei der Anmeldung als zweiten Faktor eingeben.');
  defined('CUSTOMERS_AUTH_ACCOUNT_TOTP_OFF') OR define('CUSTOMERS_AUTH_ACCOUNT_TOTP_OFF', 'Nicht eingerichtet.');
  defined('CUSTOMERS_AUTH_ACCOUNT_TOTP_ON') OR define('CUSTOMERS_AUTH_ACCOUNT_TOTP_ON', 'Eingerichtet seit %s.');
  defined('CUSTOMERS_AUTH_ACCOUNT_TOTP_UNAVAILABLE') OR define('CUSTOMERS_AUTH_ACCOUNT_TOTP_UNAVAILABLE', 'Die Authenticator-App ist in diesem Shop nicht aktiviert.');
  defined('CUSTOMERS_AUTH_ACCOUNT_TOTP_REMOVE_BLOCKED') OR define('CUSTOMERS_AUTH_ACCOUNT_TOTP_REMOVE_BLOCKED', 'Sie k&ouml;nnen die Authenticator-App nicht entfernen, weil dieser Shop f&uuml;r Ihr Konto einen zweiten Faktor verlangt. Legen Sie zuerst einen Passkey an.');
  defined('CUSTOMERS_AUTH_ACCOUNT_TOTP_REMOVE_BLOCKED_OTHER') OR define('CUSTOMERS_AUTH_ACCOUNT_TOTP_REMOVE_BLOCKED_OTHER', 'Sie k&ouml;nnen die Authenticator-App nicht entfernen, solange Ihr Konto einen Passkey einer anderen Adresse hat: Ohne die App k&ouml;nnten Sie sich hier nicht mehr anmelden. Entfernen Sie zuerst diesen Passkey oder legen Sie einen Passkey f&uuml;r diese Adresse an.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_TITLE', 'Wiederherstellungscodes');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_NONE') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_NONE', 'Es sind keine Wiederherstellungscodes vorhanden.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_LEFT') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_LEFT', 'Unbenutzte Codes: %s');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_CREATED') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_CREATED', 'Erzeugt am %s.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_CONFIRMED_YES') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_CONFIRMED_YES', 'Sie haben best&auml;tigt, dass Sie die Codes gesichert haben.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_CONFIRMED_NO') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_CONFIRMED_NO', 'Sie haben die Sicherung der Codes noch nicht best&auml;tigt.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_PENDING') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_PENDING', 'Ihre neuen Codes warten noch auf Ihre Best&auml;tigung.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_PENDING_LINK') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_PENDING_LINK', 'Codes anzeigen');

  // confirmation
  defined('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_TITLE', 'Identit&auml;t best&auml;tigen');
  defined('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_INTRO', 'Bevor Sie Sicherheitseinstellungen &auml;ndern, best&auml;tigen Sie bitte Ihre Identit&auml;t. Die Best&auml;tigung gilt f&uuml;r f&uuml;nf Minuten.');
  defined('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_PASSWORD') OR define('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_PASSWORD', 'Ihr Passwort');
  defined('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_PASSWORD_FORGOT') OR define('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_PASSWORD_FORGOT', 'Passwort vergessen? Melden Sie sich ab und w&auml;hlen Sie bei der Anmeldung &bdquo;Passwort vergessen?&ldquo;.');
  defined('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_TOTP') OR define('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_TOTP', 'Code aus Ihrer Authenticator-App');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_FRESH') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_FRESH', 'Bitte best&auml;tigen Sie zuerst Ihre Identit&auml;t.');

  // authenticator app setup
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_TITLE', 'Authenticator-App einrichten');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_STEP1') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_STEP1', '1. Scannen Sie den QR-Code mit Ihrer Authenticator-App.');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_STEP1_MANUAL') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_STEP1_MANUAL', '1. Geben Sie diesen Schl&uuml;ssel in Ihrer Authenticator-App ein.');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_SECRET') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_SECRET', 'Schl&uuml;ssel zur manuellen Eingabe (zeitbasiert, 6 Stellen, 30 Sekunden):');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_QR_ALT') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_QR_ALT', 'QR-Code f&uuml;r die Authenticator-App');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_MULTI') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_MULTI', 'Sie k&ouml;nnen den QR-Code oder den Schl&uuml;ssel mit mehreren Ger&auml;ten erfassen, zum Beispiel mit Handy und Tablet. Alle zeigen dann dieselben Codes.');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_STEP2') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_STEP2', '2. Geben Sie den 6-stelligen Code aus der App ein.');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_CODE') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_CODE', 'Code');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_DONE', 'Die Authenticator-App ist eingerichtet. Alle anderen Sitzungen sind beendet.');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_EXPIRED') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_EXPIRED', 'Die Einrichtung ist abgelaufen. Bitte starten Sie sie erneut.');

  // removal of the authenticator app
  defined('CUSTOMERS_AUTH_ACCOUNT_REMOVE_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_REMOVE_TITLE', 'Authenticator-App entfernen');
  defined('CUSTOMERS_AUTH_ACCOUNT_REMOVE_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_REMOVE_INTRO', 'Danach melden Sie sich ohne App an: mit Ihrem Passkey, Ihrem Passwort oder per E-Mail, je nachdem, was in Ihrem Konto aktiv ist. Alle anderen Sitzungen werden beendet.');
  defined('CUSTOMERS_AUTH_ACCOUNT_REMOVE_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_REMOVE_DONE', 'Die Authenticator-App ist entfernt. Alle anderen Sitzungen sind beendet.');

  // recovery codes
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_NEW_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_NEW_TITLE', 'Neue Wiederherstellungscodes');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_NEW_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_NEW_INTRO', 'Neue Codes machen alle bisherigen Codes ung&uuml;ltig. Alle anderen Sitzungen werden beendet.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_SHOW_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_SHOW_TITLE', 'Ihre Wiederherstellungscodes');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_SHOW_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_SHOW_INTRO', 'Mit diesen Codes kommen Sie in Ihr Konto, wenn Sie Ihre Authenticator-App oder Ihre Passkeys nicht mehr haben. Jeder Code gilt nur einmal. Bewahren Sie die Codes sicher auf. Sie werden nur jetzt angezeigt.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_DOWNLOAD') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_DOWNLOAD', 'Herunterladen');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_PRINT') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_PRINT', 'Drucken');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_SAVED') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_SAVED', 'Ich habe die Codes gesichert.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_SAVED_ERROR') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_SAVED_ERROR', 'Bitte best&auml;tigen Sie, dass Sie die Codes gesichert haben.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_CODES_CHANGED') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_CODES_CHANGED', 'Inzwischen wurden neue Codes erstellt. Bitte sichern Sie die Codes, die jetzt angezeigt werden.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_SAVED_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_SAVED_DONE', 'Die Sicherung der Wiederherstellungscodes ist best&auml;tigt.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_FILE_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_FILE_TITLE', 'Wiederherstellungscodes');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_FILE_ACCOUNT') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_FILE_ACCOUNT', 'Konto: %s');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_FILE_HINT') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_FILE_HINT', 'Jeder Code gilt nur einmal. Bewahren Sie diese Datei sicher auf.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_PRINT_HINT') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_PRINT_HINT', 'Jeder Code gilt nur einmal. Bewahren Sie diesen Ausdruck sicher auf.');

  // general messages
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_CODE') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_CODE', 'Der Code stimmt nicht.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSWORD') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSWORD', 'Das Passwort stimmt nicht.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_BLOCKED') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_BLOCKED', 'Zu viele Versuche, bitte warten Sie einige Minuten. Nach weiteren Fehlversuchen dauert die Pause l&auml;nger.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSWORD_BLOCKED') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSWORD_BLOCKED', 'Zu viele Versuche, bitte warten Sie einige Minuten und versuchen Sie es dann erneut.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_METHOD_OFF') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_METHOD_OFF', 'Diese Funktion ist in diesem Shop nicht aktiviert.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_HAS_TOTP') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_HAS_TOTP', 'Die Authenticator-App ist bereits eingerichtet.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_NO_STRONG') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_NO_STRONG', 'Wiederherstellungscodes gibt es nur zusammen mit der Authenticator-App oder einem Passkey.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_NO_TOTP') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_NO_TOTP', 'Die Authenticator-App ist nicht eingerichtet.');

  // passkeys
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_TITLE', 'Passkeys');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_INFO') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_INFO', 'Mit einem Passkey melden Sie sich per Fingerabdruck, Gesichtserkennung oder Ger&auml;tesperre an. Ein Passkey z&auml;hlt als starkes Verfahren.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_NONE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_NONE', 'Sie haben noch keinen Passkey eingerichtet.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADDED_ON') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADDED_ON', 'Erstellt am %s');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_LAST_USED') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_LAST_USED', 'Zuletzt genutzt am %s');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_NEVER_USED') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_NEVER_USED', 'Noch nicht genutzt');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_OTHER_HOST') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_OTHER_HOST', 'Registriert f&uuml;r %s. Unter dieser Adresse funktioniert dieser Passkey nicht.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNUSABLE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNUSABLE', 'Mit diesem Passkey ist keine Anmeldung m&ouml;glich.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_NAME_LABEL') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_NAME_LABEL', 'Name');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_RENAME_BUTTON') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_RENAME_BUTTON', 'Umbenennen');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNAVAILABLE_HTTPS') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNAVAILABLE_HTTPS', 'Passkeys sind nicht verf&uuml;gbar, weil dieser Shop nicht f&uuml;r HTTPS eingerichtet ist.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNAVAILABLE_HOST') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNAVAILABLE_HOST', 'Passkeys funktionieren nur &uuml;ber die Shop-Adresse %s. Rufen Sie diese Seite &uuml;ber diese Adresse auf.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNAVAILABLE_OFF') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNAVAILABLE_OFF', 'Passkeys sind in diesem Shop nicht aktiviert.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNAVAILABLE_OTHER') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNAVAILABLE_OTHER', 'Passkeys sind auf diesem Server nicht verf&uuml;gbar.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNSUPPORTED') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNSUPPORTED', 'Ihr Browser unterst&uuml;tzt keine Passkeys.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADD_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADD_TITLE', 'Passkey hinzuf&uuml;gen');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADD_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADD_INTRO', 'Vergeben Sie einen Namen, an dem Sie den Passkey erkennen, zum Beispiel das Ger&auml;t. Danach fragt Ihr Browser nach dem Fingerabdruck, der Gesichtserkennung oder der Ger&auml;tesperre. Alle anderen Sitzungen werden beendet.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADD_STRONG_NOTE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADD_STRONG_NOTE', 'Nach dem Anlegen reicht eine Anmeldung nur mit dem Passwort oder nur per E-Mail nicht mehr. Sie melden sich mit dem Passkey an oder best&auml;tigen die Anmeldung mit dem Passkey.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADD_NAME') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADD_NAME', 'Name des Passkeys');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_DEFAULT_NAME') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_DEFAULT_NAME', 'Passkey');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADD_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADD_DONE', 'Der Passkey ist hinzugef&uuml;gt. Alle anderen Sitzungen sind beendet.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_RENAME_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_RENAME_DONE', 'Der Passkey ist umbenannt.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_DONE', 'Der Passkey ist entfernt. Alle anderen Sitzungen sind beendet.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_TITLE', 'Passkey l&ouml;schen');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_INTRO', 'M&ouml;chten Sie den Passkey &bdquo;%s&ldquo; l&ouml;schen? Danach meldet er Sie in diesem Shop nicht mehr an. Alle anderen Sitzungen werden beendet.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_DEVICE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_DEVICE', 'Auf Ihrem Ger&auml;t oder in Ihrem Passwort-Manager bleibt der Passkey gespeichert. L&ouml;schen Sie ihn dort ebenfalls, sonst bietet Ihr Browser ihn bei der Anmeldung weiter an.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_LAST') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_LAST', 'Das ist Ihr letzter Passkey. Danach melden Sie sich wieder allein mit dem Passwort oder per E-Mail an, und Ihre Wiederherstellungscodes verfallen.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_BLOCKED_PASSWORD') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_BLOCKED_PASSWORD', 'Sie k&ouml;nnen diesen Passkey nicht entfernen. Er ist Ihr einziger Zugang, weil das Passwort entfernt ist.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_BLOCKED_STRONG') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_BLOCKED_STRONG', 'Sie k&ouml;nnen diesen Passkey nicht entfernen, weil dieser Shop f&uuml;r Ihr Konto einen zweiten Faktor verlangt. Legen Sie zuerst einen weiteren Passkey oder die Authenticator-App an.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_BLOCKED_LOGIN') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_BLOCKED_LOGIN', 'Sie k&ouml;nnen den letzten Passkey nicht entfernen, weil Sie sich danach nicht mehr anmelden oder keine &Auml;nderung mehr best&auml;tigen k&ouml;nnten.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_BLOCKED_OTHER') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_BLOCKED_OTHER', 'Sie k&ouml;nnen diesen Passkey nicht entfernen, solange Ihr Konto noch einen Passkey einer anderen Adresse hat: Passwort oder E-Mail allein melden Sie hier dann nicht an. Entfernen Sie zuerst den Passkey der anderen Adresse oder richten Sie die Authenticator-App ein.');
  defined('CUSTOMERS_AUTH_ACCOUNT_TOTP_PASSKEY_FIRST') OR define('CUSTOMERS_AUTH_ACCOUNT_TOTP_PASSKEY_FIRST', 'Ohne Passwort best&auml;tigt sp&auml;ter nur ein Passkey eine &Auml;nderung. Richten Sie deshalb zuerst einen Passkey ein, danach k&ouml;nnen Sie die Authenticator-App hinzuf&uuml;gen.');
  defined('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_OR') OR define('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_OR', 'oder');
  defined('CUSTOMERS_AUTH_ACCOUNT_SUBLINE_CONFIRM') OR define('CUSTOMERS_AUTH_ACCOUNT_SUBLINE_CONFIRM', 'Sicherheitsabfrage');
  defined('CUSTOMERS_AUTH_ACCOUNT_SUBLINE_NOTE') OR define('CUSTOMERS_AUTH_ACCOUNT_SUBLINE_NOTE', 'Hinweis');
  defined('CUSTOMERS_AUTH_ACCOUNT_SUBLINE_PASSKEY_ADD') OR define('CUSTOMERS_AUTH_ACCOUNT_SUBLINE_PASSKEY_ADD', 'Ihr neuer Passkey');
  defined('CUSTOMERS_AUTH_ACCOUNT_SUBLINE_PASSWORD_SET') OR define('CUSTOMERS_AUTH_ACCOUNT_SUBLINE_PASSWORD_SET', 'Neues Passwort');
  defined('CUSTOMERS_AUTH_ACCOUNT_SUBLINE_RECOVERY_SHOW') OR define('CUSTOMERS_AUTH_ACCOUNT_SUBLINE_RECOVERY_SHOW', 'Ihre Wiederherstellungscodes');
  defined('CUSTOMERS_AUTH_ACCOUNT_SUBLINE_TOTP_SETUP') OR define('CUSTOMERS_AUTH_ACCOUNT_SUBLINE_TOTP_SETUP', 'App verbinden');
  defined('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_PASSKEY_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_PASSKEY_INTRO', 'Oder best&auml;tigen Sie mit Ihrem Passkey.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_UNAVAILABLE') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_UNAVAILABLE', 'Passkeys sind hier nicht verf&uuml;gbar.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_NAME') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_NAME', 'Bitte geben Sie einen Namen mit 1 bis 64 Zeichen ein. Umlaute und andere Sonderzeichen z&auml;hlen dabei mehrfach.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_NOT_FOUND') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_NOT_FOUND', 'Dieser Passkey wurde nicht gefunden.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_ADD') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_ADD', 'Der Passkey konnte nicht hinzugef&uuml;gt werden.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_CONFIRM') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_CONFIRM', 'Die Best&auml;tigung mit dem Passkey ist fehlgeschlagen.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_SAVE') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_SAVE', 'Die Aktion konnte nicht ausgef&uuml;hrt werden.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_BUSY') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_BUSY', 'Ihr Konto wird gerade ge&auml;ndert. Bitte versuchen Sie es gleich noch einmal.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_READ') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_READ', 'Die Sicherheitseinstellungen Ihres Kontos konnten gerade nicht geladen werden. Bitte versuchen Sie es in einigen Minuten erneut.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_SIGNED_OUT') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_SIGNED_OUT', 'Ihre Sitzung ist abgelaufen. Bitte melden Sie sich erneut an.');

  // sign-in by e-mail and confirmation with a code by e-mail
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_TITLE', 'Anmeldung per E-Mail');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_INFO') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_INFO', 'Sie k&ouml;nnen sich mit einem Link oder einem Code anmelden, den wir an Ihre E-Mail-Adresse schicken.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_LINK_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_LINK_TITLE', 'Anmeldelink');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_CODE_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_CODE_TITLE', 'E-Mail-Code');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_STATUS_ON') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_STATUS_ON', 'Eingeschaltet.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_STATUS_OFF') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_STATUS_OFF', 'Ausgeschaltet.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_STATUS_UNAVAILABLE') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_STATUS_UNAVAILABLE', 'Wird in diesem Shop nicht angeboten.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_UNVERIFIED') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_UNVERIFIED', 'Ihre E-Mail-Adresse ist noch nicht best&auml;tigt. Bitte klicken Sie auf den Link in der Best&auml;tigungsmail.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_UNVERIFIED_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_UNVERIFIED_TITLE', 'Ihre E-Mail-Adresse ist noch nicht best&auml;tigt.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_UNVERIFIED_INFO') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_UNVERIFIED_INFO', 'Bitte klicken Sie auf den Link in der Best&auml;tigungsmail.');
  defined('CUSTOMERS_AUTH_ACCOUNT_VERIFY_RESEND_HINT') OR define('CUSTOMERS_AUTH_ACCOUNT_VERIFY_RESEND_HINT', 'Sie haben die Best&auml;tigungsmail nicht erhalten? Wir senden sie Ihnen erneut.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_LOGIN_NOTICE') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_LOGIN_NOTICE', 'Sie haben sich mit einem Wiederherstellungscode angemeldet. Ist ein Ger&auml;t verloren gegangen? L&ouml;schen Sie den Passkey dieses Ger&auml;ts und richten Sie einen neuen Passkey oder eine Authenticator-App ein. &Uuml;brige Wiederherstellungscodes: %d.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_LOGIN_FEW') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_LOGIN_FEW', 'Es sind nur noch wenige Codes &uuml;brig. Erzeugen Sie neue Codes.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_OFF_BLOCKED') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_OFF_BLOCKED', 'Sie k&ouml;nnen dieses Verfahren nicht ausschalten, weil Ihnen sonst kein Weg zum Anmelden oder Best&auml;tigen bliebe.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_TOGGLE_NO_WAY') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_TOGGLE_NO_WAY', 'Zum Umschalten brauchen Sie eine Best&auml;tigung mit Ihrem Passwort oder einem Passkey. Legen Sie zuerst ein Passwort fest oder richten Sie einen Passkey ein.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_ON_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_ON_DONE', 'Das Verfahren ist eingeschaltet. Alle anderen Sitzungen sind beendet.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_OFF_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_OFF_DONE', 'Das Verfahren ist ausgeschaltet. Alle anderen Sitzungen sind beendet.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_OFF_HEADING') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_OFF_HEADING', '%s ausschalten');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_ON_HEADING') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_ON_HEADING', '%s einschalten');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_LINK_OFF_TEXT') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_LINK_OFF_TEXT', 'Danach k&ouml;nnen Sie sich nicht mehr mit einem Link per E-Mail anmelden. Ihre anderen Anmeldewege bleiben. Alle anderen Sitzungen werden beendet.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_CODE_OFF_TEXT') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_CODE_OFF_TEXT', 'Danach k&ouml;nnen Sie sich nicht mehr mit einem Code per E-Mail anmelden. Ihre anderen Anmeldewege bleiben. Alle anderen Sitzungen werden beendet.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_LINK_ON_TEXT') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_LINK_ON_TEXT', 'Danach k&ouml;nnen Sie sich auch mit einem Link per E-Mail anmelden. Ihr E-Mail-Postfach dient dann als Zugang zu Ihrem Konto, sch&uuml;tzen Sie es gut. Alle anderen Sitzungen werden beendet.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_CODE_ON_TEXT') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_CODE_ON_TEXT', 'Danach k&ouml;nnen Sie sich auch mit einem Code per E-Mail anmelden. Ihr E-Mail-Postfach dient dann als Zugang zu Ihrem Konto, sch&uuml;tzen Sie es gut. Alle anderen Sitzungen werden beendet.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_EMAIL_ACTION') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_EMAIL_ACTION', 'Die Aktion konnte nicht ausgef&uuml;hrt werden.');

  // setup state, strong protection is required and not yet set up
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_TITLE', 'Ihr Konto ist noch nicht freigeschaltet');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_TEXT') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_TEXT', 'Bevor Sie Ihr Konto nutzen k&ouml;nnen, richten Sie ein starkes Anmeldeverfahren ein. Bis dahin sind nur diese Seite und das Abmelden m&ouml;glich.');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_CAUSE_SHOP') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_CAUSE_SHOP', 'Dieser Shop verlangt f&uuml;r alle Konten einen Passkey oder einen zweiten Faktor.');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_CAUSE_GROUP') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_CAUSE_GROUP', 'Dieser Shop verlangt das f&uuml;r die Kundengruppe Ihres Kontos.');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_CAUSE_ADMIN') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_CAUSE_ADMIN', 'F&uuml;r Administrator-Konten sind ein Passkey oder ein zweiter Faktor Pflicht.');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_STEP1') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_STEP1', 'Richten Sie die Authenticator-App oder einen Passkey ein.');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_STEP2') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_STEP2', 'Sichern Sie die Wiederherstellungscodes und best&auml;tigen Sie die Sicherung.');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_STEP3') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_STEP3', 'Danach ist Ihr Konto frei.');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_DONE', 'erledigt');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_LOGOFF') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_LOGOFF', 'Sie k&ouml;nnen sich jederzeit abmelden. Bietet der Shop Gastbestellungen an, bestellen Sie nach dem Abmelden als Gast.');

  // confirmation by protection level
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_FRESH_STRONG') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_FRESH_STRONG', 'Bitte best&auml;tigen Sie zuerst Ihre Identit&auml;t mit einem Passkey oder mit dem Code Ihrer Authenticator-App.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_CONFIRM_WAY') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_CONFIRM_WAY', 'Diese Art der Best&auml;tigung reicht f&uuml;r Ihr Konto nicht aus.');
  defined('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_NO_WAY') OR define('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_NO_WAY', 'F&uuml;r Ihr Konto steht hier gerade keine Best&auml;tigung zur Verf&uuml;gung. Melden Sie sich ab und mit einem Passkey oder mit Ihrem zweiten Faktor neu an. Diese Anmeldung gilt f&uuml;nf Minuten lang als Best&auml;tigung. Eine Anmeldung nur mit dem Passwort oder nur per E-Mail reicht daf&uuml;r nicht. Haben Sie kein Passwort, w&auml;hlen Sie bei der Anmeldung &bdquo;Passwort vergessen?&ldquo;.');

  // set a new password
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_LINK') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_LINK', 'Passwort festlegen');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_TITLE', 'Passwort festlegen');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_INTRO', 'Legen Sie ein neues Passwort fest. Alle anderen Sitzungen werden beendet.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_HINT') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_HINT', 'Das Passwort braucht mindestens %s Zeichen.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_NEW') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_NEW', 'Neues Passwort');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_CONFIRMATION') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_CONFIRMATION', 'Passwort wiederholen');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_DONE', 'Das Passwort ist festgelegt. Alle anderen Sitzungen sind beendet.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_NOT_REMOVED') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_NOT_REMOVED', 'Sie haben ein Passwort. Zum &Auml;ndern nutzen Sie &bdquo;Passwort &auml;ndern&ldquo;.');

  // recovery wizard, the session after a recovery code
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_TITLE', 'Zugang wiederherstellen');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_INTRO', 'Sie haben sich mit einem Wiederherstellungscode angemeldet. Diese Sitzung dient nur der Wiederherstellung. Richten Sie ein neues Verfahren ein, sichern Sie neue Codes und schlie&szlig;en Sie die Wiederherstellung ab. Erst mit dem Abschluss gilt das Neue. Bis dahin bleibt Ihr Konto unver&auml;ndert.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_TIME') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_TIME', 'Diese Sitzung gilt noch h&ouml;chstens %d Minuten.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STATUS_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STATUS_DONE', 'erledigt');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STATUS_OPEN') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STATUS_OPEN', 'offen');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP1_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP1_TITLE', 'Schritt 1: Neues Anmeldeverfahren einrichten');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP1_INFO') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP1_INFO', 'Richten Sie eine Authenticator-App oder einen Passkey ein.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP1_TOTP_REPLACE') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP1_TOTP_REPLACE', 'Eine neue Authenticator-App ersetzt Ihre bisherige erst mit dem Abschluss der Wiederherstellung.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP1_DONE_TOTP') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP1_DONE_TOTP', 'Die neue Authenticator-App ist eingerichtet. Sie gilt erst nach dem Abschluss.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP1_DONE_PASSKEY') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP1_DONE_PASSKEY', 'Neue Passkeys: %d. Sie gelten erst nach dem Abschluss.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP2_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP2_TITLE', 'Schritt 2: Neue Wiederherstellungscodes sichern');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP2_INFO') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP2_INFO', 'Erzeugen Sie neue Codes, sichern Sie sie und best&auml;tigen Sie die Sicherung. Die neuen Codes ersetzen Ihre alten Codes erst mit dem Abschluss.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP2_NEEDS_STEP1') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP2_NEEDS_STEP1', 'Erledigen Sie zuerst Schritt 1.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP2_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP2_DONE', 'Die Sicherung der neuen Codes ist best&auml;tigt.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP3_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP3_TITLE', 'Schritt 3: Wiederherstellung abschlie&szlig;en');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP3_INFO') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP3_INFO', 'Erst beim Abschluss gelten Ihre neue Authenticator-App, Ihre neuen Passkeys und Ihre neuen Codes. Dann werden Ihre alten Passkeys, Ihre alte Authenticator-App und Ihre alten Codes ung&uuml;ltig. Alle Sitzungen enden, auch diese. Danach melden Sie sich neu an.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP3_WAIT') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP3_WAIT', 'Der Abschluss ist erst m&ouml;glich, wenn Schritt 1 und Schritt 2 erledigt sind.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_INTRO_SUPPORT') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_INTRO_SUPPORT', 'Sie haben die Wiederherstellung &uuml;ber den Link des Supports gestartet. Der Support hat Ihre bisherigen Zug&auml;nge schon gesperrt. Diese Sitzung dient nur der Wiederherstellung. Richten Sie ein neues Verfahren ein, sichern Sie neue Codes und schlie&szlig;en Sie die Wiederherstellung ab. Erst mit dem Abschluss gilt das Neue.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSWORD_KEEP') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSWORD_KEEP', 'Ihr Passwort bleibt g&uuml;ltig, weil Sie sich damit angemeldet haben.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSWORD_VOID') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSWORD_VOID', 'Ihr bisheriges Passwort wird beim Abschluss ung&uuml;ltig, weil es nicht Teil Ihres Nachweises war.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSWORD_NEW_INFO') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSWORD_NEW_INFO', 'Sie k&ouml;nnen hier ein neues Passwort festlegen. Es gilt mit dem Abschluss der Wiederherstellung. Mit der Authenticator-App allein melden Sie sich nicht an: Sie brauchen dazu ein Passwort, einen Passkey oder die Anmeldung per E-Mail, je nachdem, was in Ihrem Konto aktiv ist.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSWORD_NEW_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSWORD_NEW_DONE', 'Ihr neues Passwort ist vorgemerkt. Es gilt mit dem Abschluss der Wiederherstellung.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSWORD_NEW_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSWORD_NEW_INTRO', 'Legen Sie ein neues Passwort fest. Es gilt erst mit dem Abschluss der Wiederherstellung.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_CANCEL_BUTTON') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_CANCEL_BUTTON', 'Abbrechen und abmelden');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_CANCEL_INFO_SUPPORT') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_CANCEL_INFO_SUPPORT', 'Bei einem Abbruch vor dem Abschluss wird alles Neue verworfen und Ihr Konto bleibt gesperrt. Ist der Abschluss gescheitert, kann ein Teil der neuen Zug&auml;nge schon gelten; schlie&szlig;en Sie die Wiederherstellung dann erneut ab. Der Link des Supports gilt nur einmal, bitten Sie den Support dann um einen neuen Link.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_CANCEL_INFO') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_CANCEL_INFO', 'Bei einem Abbruch oder Ablauf der Sitzung vor dem Abschluss wird alles Neue verworfen. Ihre alten Passkeys, Ihre alte Authenticator-App und Ihre alten Codes bleiben g&uuml;ltig. Der benutzte Wiederherstellungscode bleibt verbraucht. Ist der Abschluss gescheitert, kann ein Teil der neuen Zug&auml;nge schon gelten; schlie&szlig;en Sie die Wiederherstellung dann erneut ab.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_TOTP_NOTE') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_TOTP_NOTE', 'Die neue App ersetzt Ihre bisherige Authenticator-App erst mit dem Abschluss der Wiederherstellung.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_TOTP_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_TOTP_DONE', 'Die neue Authenticator-App ist vorgemerkt. Sie gilt erst mit dem Abschluss der Wiederherstellung.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSKEY_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSKEY_DONE', 'Der neue Passkey ist vorgemerkt. Er gilt erst mit dem Abschluss der Wiederherstellung.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_BLOCKED') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_BLOCKED', 'Diese Aktion ist w&auml;hrend der Wiederherstellung nicht m&ouml;glich.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_PASSKEY_MAX') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_PASSKEY_MAX', 'In einer Wiederherstellung k&ouml;nnen Sie h&ouml;chstens 5 Passkeys einrichten.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_CODES_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_CODES_INTRO', 'Mit diesen Codes kommen Sie in Ihr Konto, wenn Sie Ihre Authenticator-App oder Ihre Passkeys nicht mehr haben. Jeder Code gilt nur einmal. Die neuen Codes gelten erst, wenn Sie die Wiederherstellung abschlie&szlig;en. Bewahren Sie sie sicher auf. Sie werden nur jetzt angezeigt.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_STEP1') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_STEP1', 'Richten Sie zuerst ein neues Anmeldeverfahren ein.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_STEP2') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_STEP2', 'Sichern Sie zuerst die neuen Wiederherstellungscodes und best&auml;tigen Sie die Sicherung.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_CODES') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_CODES', 'Die Codes konnten nicht erzeugt werden. Bitte versuchen Sie es erneut.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_METHOD_OFF') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_METHOD_OFF', 'Das gew&auml;hlte Anmeldeverfahren ist in diesem Shop inzwischen abgeschaltet. Richten Sie ein anderes Verfahren ein.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_WAYS') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_WAYS', 'Mit dieser Einrichtung k&ouml;nnten Sie sich danach nicht anmelden oder keine &Auml;nderung best&auml;tigen. Richten Sie bitte zus&auml;tzlich einen Passkey ein.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_WAYS_PASSWORD') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_WAYS_PASSWORD', 'Mit dieser Einrichtung k&ouml;nnten Sie sich danach nicht anmelden oder keine &Auml;nderung best&auml;tigen. Legen Sie ein neues Passwort fest oder richten Sie zus&auml;tzlich einen Passkey ein.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_FINISH') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_FINISH', 'Die Wiederherstellung konnte nicht abgeschlossen werden. Ein Teil der neuen Zug&auml;nge kann schon gelten. Bitte schlie&szlig;en Sie die Wiederherstellung gleich erneut ab.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_RESTART') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_RESTART', 'Ein neuer Zugang konnte nicht &uuml;bernommen werden. Bitte schlie&szlig;en Sie die Wiederherstellung noch einmal ab. Gelingt das wieder nicht, brechen Sie sie ab und beginnen Sie neu. Ein Teil der neuen Zug&auml;nge kann schon gelten.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_EXPIRED') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_EXPIRED', 'Die Wiederherstellung ist abgelaufen. Bitte beginnen Sie erneut. Haben Sie nicht versucht, sie abzuschlie&szlig;en, wurde alles Neue verworfen, und Ihre bisherigen Zug&auml;nge gelten weiter. Ist der Abschluss gescheitert, kann ein Teil der neuen Zug&auml;nge schon gelten.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_DONE', 'Die Wiederherstellung ist abgeschlossen. Bitte melden Sie sich neu an.');
?>
