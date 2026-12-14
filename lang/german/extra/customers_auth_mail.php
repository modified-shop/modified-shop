<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // security notices of the customers_auth module, texts contain HTML entities
  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_PASSWORD_CHANGED') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_PASSWORD_CHANGED', 'Ihr Passwort wurde ge&auml;ndert');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_PASSWORD_CHANGED') OR define('CUSTOMERS_AUTH_MAIL_TEXT_PASSWORD_CHANGED', 'Das Passwort Ihres Kundenkontos wurde ge&auml;ndert. Alle anderen Anmeldungen wurden beendet.');

  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_PASSWORD_RESET') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_PASSWORD_RESET', 'Ihr Passwort wurde zur&uuml;ckgesetzt');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_PASSWORD_RESET') OR define('CUSTOMERS_AUTH_MAIL_TEXT_PASSWORD_RESET', 'Das Passwort Ihres Kundenkontos wurde &uuml;ber den Link zum Zur&uuml;cksetzen neu vergeben. Alle bestehenden Anmeldungen wurden beendet.');

  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_TOTP_ADDED') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_TOTP_ADDED', 'Authenticator-App f&uuml;r Ihr Konto eingerichtet');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_TOTP_ADDED') OR define('CUSTOMERS_AUTH_MAIL_TEXT_TOTP_ADDED', 'F&uuml;r Ihr Kundenkonto wurde eine Authenticator-App als zweiter Faktor eingerichtet. Alle anderen Anmeldungen wurden beendet.');

  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_TOTP_REMOVED') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_TOTP_REMOVED', 'Authenticator-App von Ihrem Konto entfernt');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_TOTP_REMOVED') OR define('CUSTOMERS_AUTH_MAIL_TEXT_TOTP_REMOVED', 'Die Authenticator-App wurde von Ihrem Kundenkonto entfernt. Alle anderen Anmeldungen wurden beendet.');

  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_TOTP_BLOCKED') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_TOTP_BLOCKED', 'Mehrere falsche Codes der Authenticator-App');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_TOTP_BLOCKED') OR define('CUSTOMERS_AUTH_MAIL_TEXT_TOTP_BLOCKED', 'Bei Ihrem Kundenkonto wurde mehrmals ein falscher Code der Authenticator-App eingegeben. Die Eingabe des Codes ist vor&uuml;bergehend gesperrt, jede weitere Sperre dauert l&auml;nger. Wer den Code eingeben konnte, kennt Ihr Passwort oder hat Zugriff auf Ihr Postfach. Haben Sie einen Passkey oder Wiederherstellungscodes, melden Sie sich damit weiterhin an.');

  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_RECOVERY_NEW') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_RECOVERY_NEW', 'Neue Wiederherstellungscodes f&uuml;r Ihr Konto');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_RECOVERY_NEW') OR define('CUSTOMERS_AUTH_MAIL_TEXT_RECOVERY_NEW', 'F&uuml;r Ihr Kundenkonto wurden neue Wiederherstellungscodes erzeugt. Die alten Codes sind ung&uuml;ltig. Alle anderen Anmeldungen wurden beendet.');

  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_PASSKEY_ADDED') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_PASSKEY_ADDED', 'Passkey f&uuml;r Ihr Konto hinzugef&uuml;gt');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_PASSKEY_ADDED') OR define('CUSTOMERS_AUTH_MAIL_TEXT_PASSKEY_ADDED', 'F&uuml;r Ihr Kundenkonto wurde ein Passkey hinzugef&uuml;gt. Alle anderen Anmeldungen wurden beendet.');

  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_PASSKEY_REMOVED') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_PASSKEY_REMOVED', 'Passkey von Ihrem Konto entfernt');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_PASSKEY_REMOVED') OR define('CUSTOMERS_AUTH_MAIL_TEXT_PASSKEY_REMOVED', 'Ein Passkey wurde von Ihrem Kundenkonto entfernt. Alle anderen Anmeldungen wurden beendet.');

  // switch for passkey or second factor only


  // login by e-mail and e-mail proof
  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_EMAIL_LOGIN') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_EMAIL_LOGIN', 'Ihre Anmeldung per E-Mail');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_EMAIL_LOGIN') OR define('CUSTOMERS_AUTH_MAIL_TEXT_EMAIL_LOGIN', 'Sie haben die Anmeldung per E-Mail angefordert.');


  // recovery by the customer
  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_RECOVERY_DONE') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_RECOVERY_DONE', 'Die Wiederherstellung Ihres Kontos ist abgeschlossen');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_RECOVERY_DONE') OR define('CUSTOMERS_AUTH_MAIL_TEXT_RECOVERY_DONE', 'Die Wiederherstellung Ihres Kundenkontos wurde abgeschlossen. Die bisherigen Passkeys, die bisherige Authenticator-App und alle bisherigen Wiederherstellungscodes sind ung&uuml;ltig. Alle Anmeldungen wurden beendet. Bitte melden Sie sich neu an.');
  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_RECOVERY_USED') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_RECOVERY_USED', 'Wiederherstellungscode verwendet');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_RECOVERY_USED') OR define('CUSTOMERS_AUTH_MAIL_TEXT_RECOVERY_USED', 'Mit einem Wiederherstellungscode wurde die Anmeldung bei Ihrem Kundenkonto best&auml;tigt. Der Code ist verbraucht. Es sind noch %d Wiederherstellungscodes &uuml;brig. Waren Sie das nicht, &auml;ndern Sie Ihr Passwort oder sichern Sie Ihr E-Mail-Postfach, je nachdem, womit Sie sich anmelden, und erzeugen Sie neue Codes.');

  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_RECOVERY_PROOF') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_RECOVERY_PROOF', 'Ihr Best&auml;tigungscode f&uuml;r die Wiederherstellung');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_RECOVERY_PROOF') OR define('CUSTOMERS_AUTH_MAIL_TEXT_RECOVERY_PROOF', 'Sie haben die Wiederherstellung Ihres Kundenkontos angefordert.');

  // recovery by the support
  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_SUPPORT_LINK') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_SUPPORT_LINK', 'Ihr Link zur Wiederherstellung des Kontos');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_SUPPORT_LINK') OR define('CUSTOMERS_AUTH_MAIL_TEXT_SUPPORT_LINK', 'Unser Support hat die Wiederherstellung Ihres Kundenkontos freigegeben. Bis Sie die Wiederherstellung abgeschlossen haben, ist das Konto gesperrt. Das bisherige Passwort, die Passkeys, die Authenticator-App und die Wiederherstellungscodes gelten nicht mehr.');
