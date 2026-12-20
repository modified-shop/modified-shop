<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  define('MODULE_ADMIN_GATE_TEXT_TITLE', 'Admin-Passwortabfrage');
  define('MODULE_ADMIN_GATE_TEXT_DESCRIPTION', 'Fragt nach dem Login Benutzername und Passwort ab, bevor der Adminbereich erscheint. Ein Benutzer gilt f&uuml;r alle Admin-Konten oder nur f&uuml;r ausgew&auml;hlte. Benutzer verwalten Sie unter Konfiguration &gt; Admin-Passwortabfrage. Die Abfrage sch&uuml;tzt auch Dateimanager und Datenbank-Sicherung.<br /><br />Status und Benutzer stehen in Dateien, nicht in der Datenbank. Jeder Benutzer ist eine eigene Datei in <i>%2$s</i>.<br /><br />&Auml;nderungen am Modul erfordern das Adminrecht <i>admingate</i> und Ihr Login-Passwort. Die Installation gibt das Recht dem Hauptadmin mit der Kunden-ID 1 und dem Admin, der installiert.<br /><br />Kein Zugang mehr? L&ouml;schen Sie per FTP die Dateien in <i>%2$s</i>. Ohne Benutzer ist die Abfrage aus.');

  define('MODULE_ADMIN_GATE_STATUS_TITLE', 'Passwortabfrage aktivieren?');
  define('MODULE_ADMIN_GATE_STATUS_DESC', 'Ohne Abfrage reicht der normale Login. Zum Aktivieren braucht es mindestens einen Benutzer, der f&uuml;r Ihr Konto gilt.');
  define('MODULE_ADMIN_GATE_USERS_TITLE', 'Benutzer');
  define('MODULE_ADMIN_GATE_USER_TITLE', 'Benutzername');
  define('MODULE_ADMIN_GATE_USER_DESC', '3 bis 32 Zeichen: a-z, 0-9, Punkt, Minus, Unterstrich, am Anfang a-z oder 0-9.');
  define('MODULE_ADMIN_GATE_NEW_TITLE', 'Passwort');
  define('MODULE_ADMIN_GATE_NEW_DESC', 'Mindestens %d Zeichen, h&ouml;chstens 72 Bytes.');
  define('MODULE_ADMIN_GATE_NEW_KEEP_DESC', 'Leer lassen, um das Passwort zu behalten. Ein neues Passwort beendet die Sitzungen, die dieser Benutzer freigegeben hat.');
  define('MODULE_ADMIN_GATE_REPEAT_TITLE', 'Passwort wiederholen');
  define('MODULE_ADMIN_GATE_SCOPE_TITLE', 'Gilt f&uuml;r');
  define('MODULE_ADMIN_GATE_SCOPE_DESC', 'Ein Benutzer f&uuml;r alle Admin-Konten gibt jeden Admin frei. Ein Benutzer f&uuml;r ausgew&auml;hlte Konten gibt nur diese frei. Die Benutzer f&uuml;r alle Konten gelten zus&auml;tzlich. Nehmen Sie einem Benutzer ein Konto weg, fragen dessen Sitzungen beim n&auml;chsten Aufruf erneut.');
  define('MODULE_ADMIN_GATE_SCOPE_OPTION_ALL', 'Alle Admin-Konten');
  define('MODULE_ADMIN_GATE_SCOPE_OPTION_ACCOUNTS', 'Nur diese Admin-Konten:');
  define('MODULE_ADMIN_GATE_SCOPE_ALL', 'alle Admin-Konten');
  define('MODULE_ADMIN_GATE_SCOPE_NONE', 'kein Konto');
  define('MODULE_ADMIN_GATE_CONFIRM_TITLE', 'Best&auml;tigen');
  define('MODULE_ADMIN_GATE_CONFIRM_DESC', 'Ihr Login-Passwort. Pflicht f&uuml;r jede &Auml;nderung, auch zum Abschalten und Deinstallieren.');

  define('MODULE_ADMIN_GATE_HEADING_USER', 'Benutzer');
  define('MODULE_ADMIN_GATE_HEADING_SCOPE', 'Gilt f&uuml;r');
  define('MODULE_ADMIN_GATE_HEADING_STATE', 'Zustand');
  define('MODULE_ADMIN_GATE_HEADING_ACTION', 'Aktion');
  define('MODULE_ADMIN_GATE_TEXT_ACCOUNT_GONE', 'ID %d: kein Admin-Konto mehr');
  define('MODULE_ADMIN_GATE_TEXT_CREATED', 'Erstellt am:');
  define('MODULE_ADMIN_GATE_TEXT_CHANGED', 'Ge&auml;ndert am:');
  define('MODULE_ADMIN_GATE_TEXT_PAGE_NO_USERS', 'Noch kein Benutzer.');
  define('MODULE_ADMIN_GATE_TEXT_PAGE_NOT_INSTALLED', 'Das Modul ist nicht installiert. Installieren Sie es unter <a href="%s"><u>Module &gt; System Module</u></a>.');
  define('MODULE_ADMIN_GATE_TEXT_BUTTON_CONFIG', 'Konfiguration');
  define('MODULE_ADMIN_GATE_TEXT_USERS_SAVED', 'Die Benutzer der Admin-Passwortabfrage sind gespeichert.');
  define('MODULE_ADMIN_GATE_TEXT_INFO_HEADING_NEW', 'Neuer Benutzer');
  define('MODULE_ADMIN_GATE_TEXT_INFO_HEADING_EDIT', 'Benutzer bearbeiten');
  define('MODULE_ADMIN_GATE_TEXT_INFO_HEADING_DELETE', 'Benutzer l&ouml;schen');
  define('MODULE_ADMIN_GATE_TEXT_INFO_DELETE_INTRO', 'Wollen Sie diesen Benutzer wirklich l&ouml;schen? Sitzungen, die er freigegeben hat, fragen danach erneut.');

  define('MODULE_ADMIN_GATE_TEXT_USER_NO_HEADER', 'ohne erste Zeile &lt;?php exit; ?&gt;, das Modul erg&auml;nzt sie beim n&auml;chsten Login');
  define('MODULE_ADMIN_GATE_TEXT_USER_BAD_NAME', 'ung&uuml;ltiger Dateiname, kann sich nicht anmelden. Erlaubt sind 3 bis 32 Zeichen: a-z, 0-9, Punkt, Minus, Unterstrich, am Anfang a-z oder 0-9.');
  define('MODULE_ADMIN_GATE_TEXT_USER_BAD_HASH', 'kein g&uuml;ltiger Passwort-Hash, kann sich nicht anmelden');

  define('MODULE_ADMIN_GATE_TEXT_STATE_ON_NO_USERS', 'Die Abfrage ist eingeschaltet, l&auml;uft aber nicht: Es gibt keinen Benutzer.');
  define('MODULE_ADMIN_GATE_TEXT_STATE_USERS', 'Benutzer, die sich anmelden k&ouml;nnen: %1$d, davon f&uuml;r Ihr Konto: %2$d.');
  define('MODULE_ADMIN_GATE_TEXT_STATE_NO_USERS', 'Noch kein g&uuml;ltiger Benutzer. Legen Sie einen an, bevor Sie die Abfrage aktivieren.');
  define('MODULE_ADMIN_GATE_TEXT_STATE_INVALID', 'Die Datei %s ist ung&uuml;ltig. Die Abfrage sperrt den Adminbereich, bis Sie die Datei per FTP l&ouml;schen. Danach installieren Sie das Modul neu.');
  define('MODULE_ADMIN_GATE_TEXT_STATE_NO_HOOK', 'Die Abfrage l&auml;uft nicht: Die Datei includes/extra/modules/set_language_sessions/admin_gate.php fehlt.');
  define('MODULE_ADMIN_GATE_TEXT_STATE_NO_RIGHT', 'Ihrem Konto fehlt das Adminrecht <i>%s</i>. Ohne dieses Recht k&ouml;nnen Sie das Modul weder &auml;ndern noch deinstallieren. Ein Admin vergibt es Ihnen unter Kunden &gt; Adminrechte.');
  define('MODULE_ADMIN_GATE_TEXT_STATE_RIGHT_GONE', 'Das Adminrecht <i>%s</i> fehlt in der Datenbank, zum Beispiel nach dem Einspielen einer &auml;lteren Sicherung. Der Admin mit der Kunden-ID 1 stellt es wieder her: Bearbeiten &ouml;ffnen und speichern. Danach erscheint auch der Button Konfiguration wieder.');
  define('MODULE_ADMIN_GATE_TEXT_STATE_NO_RESTORE', 'Die Datenbank-Wiederherstellung pr&uuml;ft die Freigabe nicht: Die Datei admin/includes/extra/backup_restore/admin_gate.php fehlt.');
  define('MODULE_ADMIN_GATE_TEXT_REMOVE_INFO', 'Deinstallieren l&ouml;scht die Einstellungsdatei, alle Benutzer und das Adminrecht <i>admingate</i> und schaltet die Abfrage ab.');

  define('MODULE_ADMIN_GATE_TEXT_SAVED', 'Die Einstellungen der Admin-Passwortabfrage sind gespeichert.');
  define('MODULE_ADMIN_GATE_TEXT_SAVED_RELEASED', 'Ihre Sitzung bleibt freigegeben. Andere Sitzungen und jede neue Anmeldung fragen nach Benutzername und Passwort.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_TOKEN', 'Das Formular ist abgelaufen. Laden Sie die Seite neu und versuchen Sie es erneut. Nichts wurde ge&auml;ndert.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_CONFIRM', 'Das Login-Passwort ist falsch. Nichts wurde ge&auml;ndert.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_RIGHT', 'Ihrem Konto fehlt das Adminrecht <i>%s</i>. Nichts wurde ge&auml;ndert.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_BLOCKED', 'Zu viele Fehlversuche. Versuchen Sie es in %d Minuten erneut. Nichts wurde ge&auml;ndert.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_USER_NAME', 'Der Benutzername ist ung&uuml;ltig. Erlaubt sind 3 bis 32 Zeichen: a-z, 0-9, Punkt, Minus, Unterstrich, am Anfang a-z oder 0-9. Nichts wurde ge&auml;ndert.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_USER_EXISTS', 'Diesen Benutzer gibt es schon. W&auml;hlen Sie ihn in der Liste aus, um ihn zu bearbeiten. Nichts wurde ge&auml;ndert.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_USER_GONE', 'Diesen Benutzer gibt es nicht mehr. Nichts wurde ge&auml;ndert.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_SHORT', 'Das Passwort braucht mindestens %d Zeichen. Nichts wurde ge&auml;ndert.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_LONG', 'Das Passwort darf h&ouml;chstens 72 Bytes lang sein. Nichts wurde ge&auml;ndert.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_REPEAT', 'Die beiden Passw&ouml;rter stimmen nicht &uuml;berein. Nichts wurde ge&auml;ndert.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_NO_USER', 'Eine eingeschaltete Abfrage braucht mindestens einen g&uuml;ltigen Benutzer, der f&uuml;r Ihr Konto gilt. Sonst sperren Sie sich beim n&auml;chsten Login selbst aus. Nichts wurde ge&auml;ndert.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_NO_ACCOUNT', 'W&auml;hlen Sie mindestens ein Admin-Konto aus oder &bdquo;Alle Admin-Konten&ldquo;. Nichts wurde ge&auml;ndert.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_WRITE', 'Die Datei %s l&auml;sst sich nicht schreiben.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_DELETE', 'Die Datei %s l&auml;sst sich nicht l&ouml;schen. Pr&uuml;fen Sie die Rechte des Verzeichnisses.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_DIR', 'Das Verzeichnis %s ist f&uuml;r PHP nicht beschreibbar. Setzen Sie per FTP die Rechte, je nach Server 755 oder 777.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_ACCESS', 'PHP kann %s nicht lesen oder schreiben. Setzen Sie per FTP die Rechte.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_ATTEMPTS', 'PHP kann die Datei %s nicht lesen oder schreiben, oder sie ist besch&auml;digt. Setzen Sie per FTP die Rechte oder l&ouml;schen Sie die Datei.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_DATABASE', 'Die Datenbank hat einen Fehler gemeldet, Ihr Konto l&auml;sst sich nicht pr&uuml;fen. Versuchen Sie es sp&auml;ter erneut.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_ADD_RIGHT', 'Die Datenbank hat das Adminrecht <i>%s</i> nicht angelegt, deshalb wurde nichts gespeichert. Versuchen Sie es erneut.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_DROP_RIGHT', 'Das Modul ist entfernt, aber die Datenbank hat das Adminrecht <i>%s</i> nicht gel&ouml;scht. Installieren Sie das Modul erneut und entfernen Sie es danach wieder.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_PHP', 'Das Modul braucht PHP 5.6 oder neuer.');

  define('MODULE_ADMIN_GATE_TEXT_PROMPT_TITLE', 'Admin');
  define('MODULE_ADMIN_GATE_TEXT_PROMPT_USER', 'Benutzername');
  define('MODULE_ADMIN_GATE_TEXT_PROMPT_PASSWORD', 'Passwort');
  define('MODULE_ADMIN_GATE_TEXT_PROMPT_SUBMIT', 'Weiter');
  define('MODULE_ADMIN_GATE_TEXT_PROMPT_CANCEL', 'Abbrechen');
  define('MODULE_ADMIN_GATE_TEXT_PROMPT_ERROR', 'Benutzername oder Passwort falsch.');
  define('MODULE_ADMIN_GATE_TEXT_PROMPT_LOCKED', 'Die Einstellungen der Admin-Passwortabfrage sind ung&uuml;ltig. L&ouml;schen Sie die Datei %s per FTP, danach ist die Abfrage aus.');
  define('MODULE_ADMIN_GATE_TEXT_PROMPT_NO_USER', 'In %s liegt kein g&uuml;ltiger Benutzer. Legen Sie per FTP einen an oder l&ouml;schen Sie die Dateien dort, ohne Benutzer ist die Abfrage aus.');
  define('MODULE_ADMIN_GATE_TEXT_PROMPT_BLOCKED', 'Zu viele Fehlversuche. Die Abfrage ist f&uuml;r Ihr Konto noch %d Minuten gesperrt, Ihre Sitzung ist beendet.');
