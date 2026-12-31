<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // second factor at the login and notes of the password and email hooks
  defined('NAVBAR_TITLE_LOGIN_AUTH') OR define('NAVBAR_TITLE_LOGIN_AUTH', 'Anmeldung best&auml;tigen');
  defined('CUSTOMERS_AUTH_LOGIN_HEADING') OR define('CUSTOMERS_AUTH_LOGIN_HEADING', 'Anmeldung best&auml;tigen');
  defined('CUSTOMERS_AUTH_LOGIN_TITLE') OR define('CUSTOMERS_AUTH_LOGIN_TITLE', 'Zweiter Faktor');
  defined('CUSTOMERS_AUTH_LOGIN_TEXT') OR define('CUSTOMERS_AUTH_LOGIN_TEXT', 'Geben Sie den 6-stelligen Code aus Ihrer Authenticator-App ein.');
  defined('CUSTOMERS_AUTH_LOGIN_LABEL_CODE') OR define('CUSTOMERS_AUTH_LOGIN_LABEL_CODE', 'Code');
  defined('CUSTOMERS_AUTH_LOGIN_ERROR_CODE') OR define('CUSTOMERS_AUTH_LOGIN_ERROR_CODE', 'Der Code stimmt nicht.');
  defined('CUSTOMERS_AUTH_LOGIN_ERROR_BLOCKED') OR define('CUSTOMERS_AUTH_LOGIN_ERROR_BLOCKED', 'Zu viele Versuche, bitte warten Sie einige Minuten. Nach weiteren Fehlversuchen dauert die Pause l&auml;nger.');
  defined('CUSTOMERS_AUTH_LOGIN_LINK_LOST') OR define('CUSTOMERS_AUTH_LOGIN_LINK_LOST', 'Zugang verloren?');
  defined('CUSTOMERS_AUTH_LOGIN_TEXT_LOST') OR define('CUSTOMERS_AUTH_LOGIN_TEXT_LOST', 'Ihr Konto hat keine Wiederherstellungscodes. Wenn Sie keinen Zugriff auf Ihre Authenticator-App oder Ihren Passkey haben, wenden Sie sich an den Shop-Betreiber.');
  defined('CUSTOMERS_AUTH_LOGIN_LINK_BACK') OR define('CUSTOMERS_AUTH_LOGIN_LINK_BACK', 'Zur&uuml;ck zur Code-Eingabe');
  defined('CUSTOMERS_AUTH_CONFIRM_REQUIRED_PASSWORD') OR define('CUSTOMERS_AUTH_CONFIRM_REQUIRED_PASSWORD', 'Bitte best&auml;tigen Sie zuerst Ihre Identit&auml;t, bevor Sie das Passwort &auml;ndern. <a href="%s">Identit&auml;t best&auml;tigen</a>');
  defined('CUSTOMERS_AUTH_CONFIRM_REQUIRED_ACCOUNT_EDIT') OR define('CUSTOMERS_AUTH_CONFIRM_REQUIRED_ACCOUNT_EDIT', 'Bitte best&auml;tigen Sie zuerst Ihre Identit&auml;t, bevor Sie die E-Mail-Adresse &auml;ndern. <a href="%s">Identit&auml;t best&auml;tigen</a>');
  defined('CUSTOMERS_AUTH_PASSWORD_REQUIRED_ACCOUNT_EDIT') OR define('CUSTOMERS_AUTH_PASSWORD_REQUIRED_ACCOUNT_EDIT', 'Ihr Konto hat derzeit kein Passwort. Bitte legen Sie zuerst eines fest, bevor Sie die E-Mail-Adresse &auml;ndern. <a href="%s">Passwort festlegen</a>');
  defined('CUSTOMERS_AUTH_LOGIN_PASSKEY_TITLE') OR define('CUSTOMERS_AUTH_LOGIN_PASSKEY_TITLE', 'Passkey');
  defined('CUSTOMERS_AUTH_LOGIN_PASSKEY_TEXT') OR define('CUSTOMERS_AUTH_LOGIN_PASSKEY_TEXT', 'Best&auml;tigen Sie die Anmeldung mit Ihrem Passkey.');
  defined('CUSTOMERS_AUTH_LOGIN_PASSKEY_TEXT_ONLY') OR define('CUSTOMERS_AUTH_LOGIN_PASSKEY_TEXT_ONLY', 'Best&auml;tigen Sie die Anmeldung mit Ihrem Passkey. Liegt er nicht auf diesem Ger&auml;t, w&auml;hlen Sie im Dialog Ihres Browsers &bdquo;Anderes Ger&auml;t&ldquo; und scannen Sie den QR-Code mit dem Ger&auml;t, auf dem der Passkey liegt. Oder verwenden Sie einen der Wiederherstellungscodes, die Sie beim Einrichten gesichert haben.');
  defined('CUSTOMERS_AUTH_LOGIN_PASSKEY_UNSUPPORTED') OR define('CUSTOMERS_AUTH_LOGIN_PASSKEY_UNSUPPORTED', 'Ihr Browser unterst&uuml;tzt keine Passkeys.');
  defined('CUSTOMERS_AUTH_LOGIN_ERROR_PASSKEY') OR define('CUSTOMERS_AUTH_LOGIN_ERROR_PASSKEY', 'Die Anmeldung mit dem Passkey ist fehlgeschlagen.');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_CORRECT_STRONG') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_CORRECT_STRONG', 'Ihr Konto ist mit einem zweiten Faktor gesch&uuml;tzt. Die E-Mail-Adresse l&auml;sst sich deshalb hier nicht &auml;ndern. Nutzen Sie den Best&auml;tigungslink an Ihre gespeicherte Adresse oder wenden Sie sich an uns.');
  defined('CUSTOMERS_AUTH_LOGIN_ERROR_NO_FACTOR') OR define('CUSTOMERS_AUTH_LOGIN_ERROR_NO_FACTOR', 'Der zweite Faktor Ihres Kontos steht unter dieser Adresse nicht zur Verf&uuml;gung. Bitte rufen Sie den Shop &uuml;ber die Hauptadresse auf oder wenden Sie sich an den Shop-Betreiber.');
  defined('CUSTOMERS_AUTH_LOGIN_PASSKEY_OTHER_HOST') OR define('CUSTOMERS_AUTH_LOGIN_PASSKEY_OTHER_HOST', 'Ihr Passkey ist f&uuml;r %s registriert und funktioniert unter dieser Adresse nicht. Melden Sie sich dort an oder nutzen Sie einen der anderen Wege unten.');
  defined('CUSTOMERS_AUTH_LOGIN_OR') OR define('CUSTOMERS_AUTH_LOGIN_OR', 'oder');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_OPTION') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_OPTION', 'Per E-Mail anmelden');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_HEADING') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_HEADING', 'Per E-Mail anmelden');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_TEXT') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_TEXT', 'Geben Sie Ihre E-Mail-Adresse ein. Wir schicken Ihnen eine E-Mail, mit der Sie sich anmelden k&ouml;nnen.');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_REQUEST_TITLE') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_REQUEST_TITLE', 'Anmelde-E-Mail anfordern');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_LABEL_ADDRESS') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_LABEL_ADDRESS', 'E-Mail-Adresse');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_ERROR_ADDRESS') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_ERROR_ADDRESS', 'Bitte geben Sie eine g&uuml;ltige E-Mail-Adresse ein.');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_SENT') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_SENT', 'Wenn ein passendes Konto existiert, haben wir eine E-Mail geschickt.');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_SENT_LINK') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_SENT_LINK', 'Wenn ein passendes Konto existiert, haben wir eine E-Mail mit einem Anmeldelink geschickt. &Ouml;ffnen Sie den Link, um sich anzumelden.');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_CODE_TITLE') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_CODE_TITLE', 'Code aus der E-Mail');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_CODE_TEXT') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_CODE_TEXT', 'Geben Sie den 8-stelligen Code aus der E-Mail ein. Enth&auml;lt die E-Mail auch einen Link, k&ouml;nnen Sie stattdessen diesen &ouml;ffnen. Der Code gilt nur in diesem Browser.');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_CODE_TEXT_LINK') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_CODE_TEXT_LINK', '&Ouml;ffnen Sie den Link in der E-Mail oder geben Sie hier den 8-stelligen Code ein, falls die E-Mail einen enth&auml;lt. Der Code gilt nur in diesem Browser.');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_CODE_LABEL') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_CODE_LABEL', 'Code');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_ERROR_CODE') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_ERROR_CODE', 'Der Code ist ung&uuml;ltig oder abgelaufen.');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_NEW') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_NEW', 'Neue E-Mail anfordern');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_LOGIN') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_LOGIN', 'Zur&uuml;ck zur Anmeldung');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_TITLE') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_TITLE', 'Anmeldung best&auml;tigen');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_TEXT') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_TEXT', 'Mit einem Klick auf &bdquo;Anmelden&ldquo; melden Sie sich in diesem Browser an.');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_ACCOUNT') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_ACCOUNT', 'Anmeldung f&uuml;r das Konto:');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_ERROR_LINK') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_ERROR_LINK', 'Der Link ist ung&uuml;ltig oder abgelaufen.');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_OPTION') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_OPTION', 'Kein Zugang mehr? Konto wiederherstellen');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_LINK_CODE') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_LINK_CODE', 'Gesicherten Wiederherstellungscode verwenden');
  defined('CUSTOMERS_AUTH_LOGIN_TEXT_LOST_CODES') OR define('CUSTOMERS_AUTH_LOGIN_TEXT_LOST_CODES', 'Wenn Sie keinen Zugriff auf Ihre Authenticator-App oder Ihren Passkey haben, k&ouml;nnen Sie sich mit einem Wiederherstellungscode anmelden. Das ist einer der Codes, die Sie beim Einrichten des zweiten Faktors gesichert haben. Per E-Mail kommt dieser Code nicht.');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_HEADING') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_HEADING', 'Konto wiederherstellen');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_TEXT') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_TEXT', 'Geben Sie Ihre E-Mail-Adresse ein. Wir schicken Ihnen einen Code, mit dem Sie Ihre Adresse best&auml;tigen. Danach brauchen Sie einen der Wiederherstellungscodes, die Sie beim Einrichten des zweiten Faktors gesichert haben, und richten ein neues Verfahren ein.');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_REQUEST_TITLE') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_REQUEST_TITLE', 'Code per E-Mail anfordern');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_MAIL_TITLE') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_MAIL_TITLE', 'Code aus der E-Mail');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_MAIL_TEXT') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_MAIL_TEXT', 'Geben Sie den 8-stelligen Code aus der E-Mail ein. Der Code gilt nur in diesem Browser.');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_CODE_TITLE') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_CODE_TITLE', 'Wiederherstellungscode');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_CODE_TEXT') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_CODE_TEXT', 'Geben Sie einen der Wiederherstellungscodes ein, die Sie beim Einrichten des zweiten Faktors gesichert haben, zum Beispiel ABCDE-23456. Jeder Code gilt nur einmal. Per E-Mail kommt dieser Code nicht.');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_CODE_TEXT_ONCE') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_CODE_TEXT_ONCE', 'Mit einem Wiederherstellungscode melden Sie sich einmalig ohne Passkey oder Authenticator-App an. Sie haben diese Codes beim Einrichten des zweiten Faktors gesichert, per E-Mail kommen sie nicht. Der Code ist danach verbraucht. Beispiel: ABCDE-23456.');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_CODE_LABEL') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_CODE_LABEL', 'Wiederherstellungscode');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_ERROR_CODE') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_ERROR_CODE', 'Der Wiederherstellungscode ist ung&uuml;ltig oder wurde schon verwendet.');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_ERROR_EXPIRED') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_ERROR_EXPIRED', 'Die Best&auml;tigung per E-Mail ist abgelaufen. Bitte beginnen Sie erneut.');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_ERROR_NO_CODES') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_ERROR_NO_CODES', 'Ihr Konto hat keine Wiederherstellungscodes. Bitte wenden Sie sich an den Shop-Betreiber.');

  // recovery by the support
  defined('CUSTOMERS_AUTH_LOGIN_SUPPORT_HEADING') OR define('CUSTOMERS_AUTH_LOGIN_SUPPORT_HEADING', 'Konto wiederherstellen');
  defined('CUSTOMERS_AUTH_LOGIN_SUPPORT_TITLE') OR define('CUSTOMERS_AUTH_LOGIN_SUPPORT_TITLE', 'Wiederherstellung durch den Support');
  defined('CUSTOMERS_AUTH_LOGIN_SUPPORT_TEXT') OR define('CUSTOMERS_AUTH_LOGIN_SUPPORT_TEXT', 'Der Support hat Ihre Identit&auml;t gepr&uuml;ft und die bisherigen Zug&auml;nge Ihres Kontos gesperrt. Mit einem Klick auf &bdquo;Weiter&ldquo; beginnen Sie die Wiederherstellung in diesem Browser. Danach richten Sie ein neues Verfahren ein.');
  defined('CUSTOMERS_AUTH_LOGIN_SUPPORT_ACCOUNT') OR define('CUSTOMERS_AUTH_LOGIN_SUPPORT_ACCOUNT', 'Wiederherstellung f&uuml;r das Konto:');
  defined('CUSTOMERS_AUTH_LOGIN_SUPPORT_ERROR_LINK') OR define('CUSTOMERS_AUTH_LOGIN_SUPPORT_ERROR_LINK', 'Der Link ist ung&uuml;ltig oder abgelaufen. Bitte wenden Sie sich erneut an den Support.');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_OFFLINE') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_OFFLINE', 'Der Shop ist gerade wegen Wartungsarbeiten geschlossen. Ihr Link oder Code wurde nicht verwendet. Bitte versuchen Sie es nach der Wartung erneut.');
  defined('CUSTOMERS_AUTH_LOGIN_SUPPORT_RESET_BLOCKED') OR define('CUSTOMERS_AUTH_LOGIN_SUPPORT_RESET_BLOCKED', 'F&uuml;r dieses Konto l&auml;uft eine Wiederherstellung durch den Support. Das Passwort l&auml;sst sich derzeit nicht zur&uuml;cksetzen. Bitte wenden Sie sich an den Support.');

  // repair access login_admin.php
  defined('CUSTOMERS_AUTH_REPAIR_CODE_LABEL') OR define('CUSTOMERS_AUTH_REPAIR_CODE_LABEL', 'Code der Authenticator-App');
  defined('CUSTOMERS_AUTH_REPAIR_CODE_HINT') OR define('CUSTOMERS_AUTH_REPAIR_CODE_HINT', 'Nur n&ouml;tig, wenn Ihr Konto einen zweiten Faktor verlangt: der 6-stellige Code aus der Authenticator-App. Ohne App geht auch einer der Wiederherstellungscodes, die Sie beim Einrichten gesichert haben. Per E-Mail kommt kein Code.');
  defined('CUSTOMERS_AUTH_REPAIR_PASSKEY_BUTTON') OR define('CUSTOMERS_AUTH_REPAIR_PASSKEY_BUTTON', 'Mit Passkey anmelden');
  defined('CUSTOMERS_AUTH_REPAIR_PASSKEY_OK') OR define('CUSTOMERS_AUTH_REPAIR_PASSKEY_OK', 'Passkey best&auml;tigt. Geben Sie E-Mail und Passwort ein und klicken Sie auf &bdquo;Anmelden&ldquo;.');
?>
