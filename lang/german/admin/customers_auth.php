<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

define('HEADING_TITLE', 'Kunden-Anmeldung');
define('HEADING_SUBTITLE', 'Anmeldeverfahren und Schutzpflicht');

define('TAB_CUSTOMERS', 'Kunden');
define('TAB_ADMINS', 'Admins');
define('TAB_CHECK', 'Pr&uuml;fung');
define('TAB_DATA', 'Daten');

define('TABLE_HEADING_SETTING', 'Einstellung');
define('TABLE_HEADING_VALUE', 'Wert');
define('TABLE_HEADING_INFO', 'Hinweis');
define('TABLE_HEADING_CHECK', 'Pr&uuml;fpunkt');
define('TABLE_HEADING_RESULT', 'Ergebnis');
define('TABLE_HEADING_METHOD', 'Verfahren');
define('TABLE_HEADING_DEPENDENT', 'Konten, die an der Kunden-Anmeldung h&auml;ngen');
define('TABLE_HEADING_KEY', 'Schl&uuml;ssel');
define('TABLE_HEADING_RETENTION', 'Aufbewahrung');

define('TEXT_ENABLED', 'Ein');
define('TEXT_BLOCK_CUSTOMERS', 'Kunden');
define('TEXT_BLOCK_ADMINS', 'Admins');
define('TEXT_UNIT_MINUTES', 'Minuten');
define('TEXT_UNIT_MONTHS', 'Monate');
define('TEXT_STATE_OK', 'In Ordnung');
define('TEXT_STATE_WARN', 'Hinweis');
define('TEXT_STATE_ERROR', 'Problem');
define('TEXT_SETTING_ON', 'Eingeschaltet.');
define('TEXT_SETTING_OFF', 'Ausgeschaltet.');

define('TEXT_CUSTOMERS_INFO', 'Diese Einstellungen gelten f&uuml;r alle Kundenkonten (Kundengruppen au&szlig;er Admin). Pr&uuml;fungen z&auml;hlen nur regul&auml;re Konten, keine G&auml;ste.');
define('TEXT_ADMINS_INFO', 'Diese Einstellungen gelten f&uuml;r Konten der Kundengruppe Admin. Pr&uuml;fungen z&auml;hlen nur regul&auml;re Konten.');

define('TEXT_METHOD_PASSWORD', 'Passwort');
define('TEXT_METHOD_PASSWORD_INFO', 'Anmeldung mit E-Mail-Adresse und Passwort.');
define('TEXT_METHOD_TOTP', 'TOTP');
define('TEXT_METHOD_TOTP_INFO', 'Zweiter Faktor mit einer Authenticator-App.');
define('TEXT_METHOD_PASSKEY', 'Passkeys');
define('TEXT_METHOD_PASSKEY_INFO', 'Anmeldung mit Passkey. Braucht HTTPS und openssl.');
define('TEXT_METHOD_EMAIL_LINK', 'Magic Link');
define('TEXT_METHOD_EMAIL_LINK_INFO', 'Anmeldung &uuml;ber einen Link per E-Mail. Der Link best&auml;tigt eine offene E-Mail-Adresse.');
define('TEXT_METHOD_EMAIL_CODE', 'E-Mail-Code');
define('TEXT_METHOD_EMAIL_CODE_INFO', 'Anmeldung &uuml;ber einen Code per E-Mail. Der Code best&auml;tigt eine offene E-Mail-Adresse.');

define('TEXT_LABEL_STRONG_REQUIRED', 'Schutzpflicht');
define('TEXT_STRONG_REQUIRED_CUSTOMERS_INFO', 'Alle Kunden m&uuml;ssen sich zus&auml;tzlich mit TOTP oder einem Passkey sch&uuml;tzen. Nur m&ouml;glich, wenn TOTP oder Passkeys eingeschaltet sind.');
define('TEXT_STRONG_REQUIRED_ADMINS_INFO', 'Alle Admins m&uuml;ssen sich zus&auml;tzlich mit TOTP oder einem Passkey sch&uuml;tzen. Nur m&ouml;glich, wenn TOTP oder Passkeys eingeschaltet sind.');
define('TEXT_LABEL_STRONG_GROUPS', 'Pflichtgruppen');
define('TEXT_STRONG_GROUPS_INFO', 'Die Schutzpflicht gilt nur f&uuml;r die markierten Kundengruppen. Die Gruppe Admin geh&ouml;rt nicht dazu. Gel&ouml;schte Gruppen entfernt das Speichern aus der Liste.');
define('TEXT_LABEL_ADMIN_LOCK', 'Sperre nach Inaktivit&auml;t');
define('TEXT_ADMIN_LOCK_INFO', 'Nach dieser Zeit ohne Aktivit&auml;t sperrt der Admin-Bereich die Sitzung. Erlaubt sind 5 bis 60 Minuten. Die Zeit muss mindestens 2 Sekunden unter der Admin-Sitzungsdauer liegen (SESSION_LIFE_ADMIN, aktuell %d Sekunden).');

define('SUCCESS_SAVED', 'Die Einstellungen sind gespeichert.');
define('ERROR_RANGE', '%s: Erlaubt ist eine ganze Zahl von %d bis %d.');
define('ERROR_LOCK_SESSION_LIFE', 'Sperre nach Inaktivit&auml;t: %1$d Minuten sind zu viel. Die Sperrzeit muss mindestens 2 Sekunden unter SESSION_LIFE_ADMIN (%3$d Sekunden) liegen, also h&ouml;chstens %2$d Minuten.');
define('ERROR_GROUP_UNKNOWN', 'Pflichtgruppen: Mindestens eine Kundengruppe ist unbekannt.');
define('ERROR_ADMINS_RIGHT', 'Die Einstellungen f&uuml;r Admin-Konten k&ouml;nnen nur Administratoren mit dem Recht f&uuml;r die Admin-Rechte &auml;ndern.');
define('TEXT_ADMINS_RIGHT', 'Nur Administratoren mit dem Recht f&uuml;r die Admin-Rechte k&ouml;nnen diese Einstellungen &auml;ndern.');
define('ERROR_SETTING_MISSING', 'Es fehlen Einstellungen in der Datenbank: %s. F&uuml;hren Sie das Datenbank-Update des Shops aus.');
define('ERROR_STRONG_WITHOUT_METHOD', '%s: Die Schutzpflicht braucht TOTP oder Passkeys. Schalten Sie eines der beiden Verfahren ein oder die Pflicht aus.');
define('ERROR_STRONG_UNAVAILABLE', '%s: Die Schutzpflicht braucht ein Verfahren, das die Konten im Shop einrichten k&ouml;nnen. TOTP braucht den Schl&uuml;ssel der Kunden-Anmeldung und das Verfahren Passwort. Passkeys brauchen den Schl&uuml;ssel, HTTPS mit einer Domain als Adresse des Shops und openssl. Der Reiter &bdquo;Pr&uuml;fung&ldquo; zeigt, was fehlt.');
define('ERROR_RECOVERY_IN_USE', '%s: Diese &Auml;nderung l&auml;sst sich so nicht speichern. %d Konten warten auf die Wiederherstellung durch den Support und richten dabei ein neues Verfahren ein. Daf&uuml;r braucht es Passkeys an der Adresse des Shops oder TOTP zusammen mit dem Passwort.');
define('ERROR_NO_LOGIN_METHOD', '%s: Es muss mindestens ein Anmeldeweg bleiben: Passwort, Magic Link, E-Mail-Code oder Passkeys.');
define('ERROR_NO_LOGIN_METHOD_MAIL', '%s: Der E-Mail-Versand ist ausgeschaltet (E-Mail Optionen, &bdquo;Senden von E-Mails&ldquo;). Ohne Passwort und Passkeys bliebe kein Anmeldeweg, denn Magic Link und E-Mail-Code brauchen den Versand.');
define('ERROR_TOTP_IN_USE', '%s: TOTP l&auml;sst sich nicht ausschalten. %d Konten haben TOTP eingerichtet.');
define('ERROR_PASSKEY_IN_USE', '%s: Passkeys lassen sich nicht ausschalten. %d Konten ohne Passwort melden sich mit Passkeys an.');
define('ERROR_EMAIL_IN_USE', '%s: Magic Link und E-Mail-Code lassen sich nicht beide ausschalten. %d Konten ohne Passwort und ohne Passkey melden sich per E-Mail an.');
define('ERROR_PASSWORD_IN_USE', '%s: Das Passwort l&auml;sst sich so nicht ausschalten. %d Konten h&auml;tten danach keinen Anmeldeweg (kein Passkey, keine nutzbare E-Mail-Anmeldung).');
define('ERROR_NO_CONFIRM_WAY', '%s: Ohne Passwort und ohne Passkeys l&auml;sst sich eine eingerichtete Authenticator-App nie mehr entfernen. Nur Passwort mit Code oder ein Passkey best&auml;tigen eine Sicherheits&auml;nderung. Schalten Sie Passkeys ein oder TOTP aus.');
define('TEXT_PASSKEY_NOT_COUNTED', 'Passkeys sind eingeschaltet, z&auml;hlen hier aber nicht: Sie brauchen den Schl&uuml;ssel der Kunden-Anmeldung, HTTPS mit einer Domain als Adresse des Shops und openssl. Der Reiter &bdquo;Pr&uuml;fung&ldquo; zeigt, was fehlt.');
define('ERROR_PASSWORD_TOTP_IN_USE', '%s: Das Passwort l&auml;sst sich so nicht ausschalten. %d Konten mit TOTP, aber ohne nutzbaren Passkey, k&ouml;nnten danach nichts mehr best&auml;tigen. Der E-Mail-Code gen&uuml;gt f&uuml;r sie nicht.');
define('ERROR_WAYS_IN_USE', '%s: Diese &Auml;nderung l&auml;sst sich so nicht speichern. %d Konten h&auml;tten danach keinen Weg mehr zum Anmelden oder zum Best&auml;tigen einer &Auml;nderung.');
define('TEXT_WAYS_NOT_RECHECKED', 'Die Zahl ist ungef&auml;hr: Sie stammt nur aus der Datenbank und kann zu hoch sein. Erst bis %d Konten pr&uuml;ft die Seite jedes Konto einzeln nach.');
define('TEXT_WAYS_RECHECK_FAILED', 'Die Zahl ist ungef&auml;hr: Sie stammt nur aus der Datenbank und kann zu hoch sein. Die Konten lie&szlig;en sich nicht einzeln nachpr&uuml;fen.');

define('TEXT_CHECK_MODULE', 'Status');
define('TEXT_MODULE_ON', 'Die Kunden-Anmeldung ist eingeschaltet.');
define('TEXT_MODULE_OFF', 'Die Kunden-Anmeldung ist ausgeschaltet. Die Verfahren gelten erst, wenn sie eingeschaltet ist.');
define('TEXT_CHECK_HTTPS', 'HTTPS');
define('TEXT_HTTPS_OK', 'HTTPS_SERVER beginnt mit https:// und ENABLE_SSL ist eingeschaltet.');
define('TEXT_HTTPS_MISSING', 'HTTPS_SERVER muss mit https:// beginnen und ENABLE_SSL muss eingeschaltet sein. Ohne HTTPS gibt es keine Passkeys.');
define('TEXT_CHECK_PASSKEY', 'Passkeys');
define('TEXT_PASSKEY_OK', 'Passkeys sind f&uuml;r die Domain %s nutzbar.');
define('TEXT_PASSKEY_UNAVAILABLE', 'Passkeys sind an dieser Adresse nicht nutzbar (HTTPS_SERVER: %s). Gr&uuml;nde:');
define('TEXT_PASSKEY_REASON_STATUS', 'Die Kunden-Anmeldung ist ausgeschaltet.');
define('TEXT_PASSKEY_REASON_OFF', 'Passkeys sind f&uuml;r Kunden und Admins ausgeschaltet.');
define('TEXT_PASSKEY_REASON_HOST', 'HTTPS_SERVER enth&auml;lt keine g&uuml;ltige Domain.');
define('TEXT_PASSKEY_REASON_USER', 'HTTPS_SERVER enth&auml;lt einen Benutzernamen oder ein Passwort.');
define('TEXT_PASSKEY_REASON_QUERY', 'HTTPS_SERVER enth&auml;lt eine Query (?) oder ein Fragment (#).');
define('TEXT_PASSKEY_REASON_PATH', 'HTTPS_SERVER enth&auml;lt einen Pfad, etwa bei einem SSL-Proxy. Dann teilt sich der Shop die Domain mit anderen, Passkeys geh&ouml;rten allen.');
define('TEXT_PASSKEY_REASON_DOT', 'Die Domain in HTTPS_SERVER endet mit einem Punkt. Tragen Sie die Domain ohne Punkt am Ende ein.');
define('TEXT_PASSKEY_REASON_IP', 'HTTPS_SERVER enth&auml;lt eine IP-Adresse. Passkeys brauchen eine Domain.');
define('TEXT_PASSKEY_REASON_IDN', 'Die Domain enth&auml;lt Umlaute oder andere Sonderzeichen, und die PHP-Erweiterung intl fehlt. Ohne sie l&auml;sst sich die Domain nicht pr&uuml;fen.');
define('TEXT_PASSKEY_REASON_HTTPS', 'HTTPS_SERVER beginnt nicht mit https:// oder ENABLE_SSL ist ausgeschaltet.');
define('TEXT_PASSKEY_REASON_OPENSSL', 'Die PHP-Erweiterung openssl fehlt.');
define('TEXT_PASSKEY_REASON_KEY', 'Der Schl&uuml;ssel der Kunden-Anmeldung fehlt (siehe &bdquo;Schl&uuml;ssel&ldquo;).');
define('TEXT_PASSKEY_REASON_OTHER', 'Der Server stellt nicht alle Funktionen von openssl bereit, die Passkeys brauchen, etwa gesperrte Funktionen oder kein SHA-256.');
define('TEXT_CHECK_OPENSSL', 'openssl');
define('TEXT_CHECK_SODIUM', 'sodium');
define('TEXT_EXTENSION_LOADED', 'Die PHP-Erweiterung ist geladen.');
define('TEXT_OPENSSL_MISSING', 'Die PHP-Erweiterung openssl fehlt. Ohne sie gibt es weder TOTP noch Passkeys.');
define('TEXT_SODIUM_MISSING', 'Die PHP-Erweiterung sodium fehlt. Ohne sie lassen sich Passkeys mit einem Ed25519-Schl&uuml;ssel nicht pr&uuml;fen. Alle anderen Verfahren arbeiten ohne sie.');
define('TEXT_CHECK_KEY', 'Schl&uuml;ssel');
define('TEXT_KEY_NONE', 'Es gibt keinen Schl&uuml;ssel. TOTP und Passkeys sind nicht verf&uuml;gbar.');
define('TEXT_KEY_CONSTANT', 'Der Schl&uuml;ssel kommt aus CUSTOMERS_AUTH_SECRET (aktuelle Version %d).');
define('TEXT_KEY_FILE', 'Der Schl&uuml;ssel liegt in der Schl&uuml;sseldatei der Kunden-Anmeldung (aktuelle Version %d).');
define('TEXT_KEY_LOST', 'Die Schl&uuml;sseldatei fehlt, es sind aber TOTP-Secrets gespeichert. Ohne Schl&uuml;ssel fallen auch Passkeys und E-Mail-Codes f&uuml;r alle Konten aus. Bevorzugt: Stellen Sie includes/external/customers_auth/secret/secret.php aus der Sicherung wieder her. Ist keine Sicherung da, legen Sie auf dem Reiter &bdquo;Daten&ldquo; einen neuen Schl&uuml;ssel an. Dann gehen alle TOTP-Einrichtungen und die Wiederherstellungscodes der Konten ohne Passkey verloren.');
define('TEXT_CHECK_PASSWORD', 'Passwortwerte');
define('TEXT_PASSWORD_OK', 'Mindestl&auml;nge mindestens 15, keine Pflicht f&uuml;r Zeichenklassen.');
define('TEXT_PASSWORD_DEVIATION', 'Empfohlen sind eine Mindestl&auml;nge von mindestens 15 und keine Pflicht f&uuml;r Zeichenklassen. Aktuell (Empfehlung in Klammern):');
define('TEXT_CHECK_PASSWORD_HMAC', 'PASSWORD_HMAC');
define('TEXT_PASSWORD_HMAC_SET', 'PASSWORD_HMAC ist gesetzt.');
define('TEXT_PASSWORD_HMAC_EMPTY', 'PASSWORD_HMAC ist leer. Dann z&auml;hlen Passw&ouml;rter nur bis 72 Byte.');
define('TEXT_CHECK_EMAIL_VERIFY', 'E-Mail-Best&auml;tigung (ACCOUNT_EMAIL_VERIFY)');
define('TEXT_EMAIL_VERIFY', 'Aktueller Wert: %s. Magic Link und E-Mail-Code funktionieren auch mit offener Best&auml;tigung und best&auml;tigen die Adresse.');
define('TEXT_CHECK_EMAIL_CHANGE_VERIFY', 'Best&auml;tigung bei &Auml;nderung der E-Mail-Adresse (ACCOUNT_EMAIL_CHANGE_VERIFY)');
define('TEXT_CHECK_INFO', 'Die Seite pr&uuml;ft nur und &auml;ndert nichts. Die genannten Werte stellen Sie in der Konfiguration des Shops ein.');

define('TEXT_DATA_ACCOUNTS', 'Regul&auml;re Konten');
define('TEXT_DATA_PASSWORD', 'Passwort nicht entfernt');
define('TEXT_DATA_TOTP', 'TOTP eingerichtet');
define('TEXT_DATA_PASSKEY', 'Konten mit mindestens einem Passkey');
define('TEXT_DATA_PASSKEYS_TOTAL', 'Passkeys insgesamt');
define('TEXT_DATA_EMAIL_LINK', 'Magic Link nicht vom Konto abgeschaltet');
define('TEXT_DATA_EMAIL_CODE', 'E-Mail-Code nicht vom Konto abgeschaltet');
define('TEXT_DATA_INFO', 'Passwort, Magic Link und E-Mail-Code z&auml;hlen die Einstellung der Konten. Ob ein Konto das Verfahren nutzen kann, h&auml;ngt zus&auml;tzlich von den Schaltern in den Reitern &bdquo;Kunden&ldquo; und &bdquo;Admins&ldquo; ab, bei Magic Link und E-Mail-Code auch vom E-Mail-Versand.');

define('TEXT_DEPENDENT_PASSWORD_REMOVED', 'Passwort entfernt');
define('TEXT_DEPENDENT_TOTP', 'TOTP eingerichtet');
define('TEXT_DEPENDENT_RECOVERY', 'Wiederherstellung durch den Support offen');
define('TEXT_DEPENDENT_PASSKEY', 'Passwort entfernt, mit Passkey');
define('TEXT_DEPENDENT_STRONG_PASSKEY', 'Passkey und Passwort, ohne TOTP');
define('TEXT_DEPENDENT_ALL', 'Konten insgesamt, die an der Kunden-Anmeldung h&auml;ngen');
define('TEXT_DEPENDENT_INFO', 'Solange es solche Konten gibt, l&auml;sst sich die Kunden-Anmeldung nicht ausschalten. Ein Konto z&auml;hlt nur einmal, auch wenn mehrere Zeilen zutreffen. Die Zeile &bdquo;Passkey und Passwort&ldquo; z&auml;hlt Konten mit Passkey und Passwort, die weder TOTP haben noch in der Support-Wiederherstellung stehen. Ihr Passkey macht die Anmeldung stark, ohne ihn fiele das Konto auf das Passwort zur&uuml;ck. Notabschaltung: MODULE_CUSTOMERS_AUTH_STATUS in der Datenbank auf false setzen. Dann gilt nur noch das Passwort.');

define('TEXT_KEY_SOURCE', 'Quelle');
define('TEXT_KEY_SOURCE_CONSTANT', 'Konstante CUSTOMERS_AUTH_SECRET');
define('TEXT_KEY_SOURCE_FILE', 'Schl&uuml;sseldatei');
define('TEXT_KEY_SOURCE_NONE', 'Kein Schl&uuml;ssel');
define('TEXT_KEY_VERSION', 'Aktuelle Version (vorhandene Versionen)');
define('TEXT_KEY_OUTDATED', 'TOTP-Secrets mit &auml;lterer Schl&uuml;sselversion');
define('TEXT_KEY_ERROR', 'Fehler');
define('TEXT_KEY_FILE_INFO', 'Eine neue Schl&uuml;sselversion verschl&uuml;sselt alle TOTP-Secrets sofort neu. Alte Versionen bleiben zum Entschl&uuml;sseln erhalten. &bdquo;Secrets neu verschl&uuml;sseln&ldquo; erscheint nur, wenn danach noch Secrets mit einer alten Version &uuml;brig sind, etwa nach einem Fehler.');
define('TEXT_KEY_CONSTANT_INFO', 'Der Schl&uuml;ssel kommt aus der Konstante. Einen Schl&uuml;sselwechsel nehmen Sie dort von Hand vor, hier ist nur das Neuverschl&uuml;sseln m&ouml;glich.');
define('BUTTON_KEY_NEW_VERSION', 'Neue Schl&uuml;sselversion anlegen');
define('BUTTON_KEY_REENCRYPT', 'Secrets neu verschl&uuml;sseln');
define('SUCCESS_KEY_ADDED', 'Die Schl&uuml;sselversion %d ist angelegt.');
define('SUCCESS_REENCRYPTED', 'Neu verschl&uuml;sselt: %d TOTP-Secrets.');
define('ERROR_REENCRYPT_FAILED', 'Neu verschl&uuml;sseln fehlgeschlagen bei %d TOTP-Secrets, neu verschl&uuml;sselt: %d. Die fehlerhaften Secrets bleiben unver&auml;ndert.');
define('ERROR_KEY_UNAVAILABLE', 'Der Schl&uuml;ssel ist nicht verf&uuml;gbar (openssl oder Schl&uuml;ssel fehlt).');
define('ERROR_KEY_SOURCE', 'Eine neue Schl&uuml;sselversion l&auml;sst sich nur anlegen, wenn der Schl&uuml;ssel in der Schl&uuml;sseldatei liegt.');
define('ERROR_KEY_LOCK', 'Ein Schl&uuml;sselwechsel l&auml;uft bereits. Versuchen Sie es in einer Minute noch einmal.');
define('ERROR_KEY_ADD', 'Die neue Schl&uuml;sselversion konnte nicht angelegt werden.');
define('TEXT_KEY_REPLACE_INFO', 'Verwerfen Sie die TOTP-Einrichtungen nur, wenn die Schl&uuml;sseldatei nicht mehr zu finden ist. Die Seite l&ouml;scht alle gespeicherten TOTP-Secrets und die Wiederherstellungscodes aller Konten ohne Passkey und legt danach eine neue Schl&uuml;sseldatei an. Passkeys und die Wiederherstellungscodes der Konten mit Passkey bleiben erhalten. Konten mit Schutzpflicht und ohne Passkey landen danach im Einrichtungsmodus. Das l&auml;sst sich nicht r&uuml;ckg&auml;ngig machen.');
define('TEXT_KEY_REPLACE_CONFIRM', 'Ich habe verstanden, dass alle TOTP-Einrichtungen und die Wiederherstellungscodes der Konten ohne Passkey verloren sind und die Kunden sie neu einrichten m&uuml;ssen.');
define('BUTTON_KEY_REPLACE', 'Neuen Schl&uuml;ssel anlegen und TOTP-Einrichtungen verwerfen');
define('TEXT_KEY_REPLACE_CONSTANT', 'Der Schl&uuml;ssel soll aus der Konstante CUSTOMERS_AUTH_SECRET kommen, sie ist aber leer. Pr&uuml;fen Sie die Konstante in der Konfiguration. Diese Seite legt keinen Schl&uuml;ssel an.');
define('TEXT_KEY_REPLACE_NOT_WRITABLE', 'Der Ordner includes/external/customers_auth/secret/ ist f&uuml;r den Webserver nicht beschreibbar. Pr&uuml;fen Sie die Rechte, dann l&auml;sst sich hier ein neuer Schl&uuml;ssel anlegen.');
define('SUCCESS_KEY_REPLACED', 'Der neue Schl&uuml;ssel ist angelegt. Verworfene TOTP-Einrichtungen: %d. Die Wiederherstellungscodes der Konten ohne Passkey sind gel&ouml;scht.');
define('ERROR_KEY_REPLACE_FAILED', 'Verworfene TOTP-Einrichtungen: %d. Danach lie&szlig;en sich die Wiederherstellungscodes der Konten ohne Passkey nicht l&ouml;schen oder die Schl&uuml;sseldatei nicht schreiben. Pr&uuml;fen Sie die Rechte von includes/external/customers_auth/secret/ und das Fehlerprotokoll.');
define('ERROR_KEY_REPLACE_CONFIRM', 'Setzen Sie das H&auml;kchen, um das Verwerfen der TOTP-Einrichtungen und der Wiederherstellungscodes zu best&auml;tigen.');
define('ERROR_KEY_REPLACE_NOT_LOST', 'Der Schl&uuml;ssel ist nicht verloren. Es wurde nichts ge&auml;ndert.');
define('ERROR_KEY_REPLACE_CONSTANT', 'Der Schl&uuml;ssel soll aus der Konstante CUSTOMERS_AUTH_SECRET kommen. Pr&uuml;fen Sie die Konstante. Es wurde nichts ge&auml;ndert.');
define('ERROR_KEY_REPLACE_NOT_WRITABLE', 'Der Ordner includes/external/customers_auth/secret/ ist nicht beschreibbar. Es wurde nichts ge&auml;ndert.');

define('TEXT_LABEL_LOG_MONTHS', 'Aufbewahrung des Support-Protokolls');
define('TEXT_LOG_MONTHS_INFO', 'Eintr&auml;ge, die &auml;lter sind, l&ouml;scht die geplante Aufgabe. Erlaubt sind 1 bis 120 Monate. Aktuell stehen %d Eintr&auml;ge im Protokoll.');

define('TABLE_HEADING_STATUS', 'Status');
define('TEXT_STATUS_SHORT_ON', 'eingeschaltet');
define('TEXT_STATUS_SHORT_OFF', 'ausgeschaltet');
define('TEXT_STATUS_ON', '<b>Die Kunden-Anmeldung ist eingeschaltet.</b> Es gelten die Verfahren und Schutzpflichten der Reiter &bdquo;Kunden&ldquo; und &bdquo;Admins&ldquo;, die Admin-Sperre nach Inaktivit&auml;t und der zweite Faktor im Reparaturzugang. Ausschalten l&auml;sst sie sich nur, solange kein Konto von ihr abh&auml;ngt (Reiter &bdquo;Daten&ldquo;).');
define('TEXT_STATUS_OFF', '<b>Die Kunden-Anmeldung ist ausgeschaltet.</b> Kunden und Admins melden sich nur mit E-Mail-Adresse und Passwort an. Pr&uuml;fen Sie vor dem Einschalten die Einstellungen und den Reiter &bdquo;Pr&uuml;fung&ldquo;. Fehlt der Schl&uuml;ssel, legt das Einschalten ihn an. Beim Einschalten enden alle Sitzungen, die ohne die Kunden-Anmeldung begonnen haben, auch Ihre. Kunden und Admins melden sich danach neu an.');
define('TEXT_STATUS_RIGHT', 'Nur Administratoren mit dem Recht f&uuml;r die Admin-Rechte k&ouml;nnen die Kunden-Anmeldung ein- und ausschalten.');
define('BUTTON_SWITCH_ON', 'Einschalten');
define('BUTTON_SWITCH_OFF', 'Ausschalten');
define('SUCCESS_STATUS_ON', 'Die Kunden-Anmeldung ist eingeschaltet.');
define('SUCCESS_STATUS_OFF', 'Die Kunden-Anmeldung ist ausgeschaltet.');
define('ERROR_STATUS_RIGHT', 'Die Kunden-Anmeldung k&ouml;nnen nur Administratoren mit dem Recht f&uuml;r die Admin-Rechte ein- und ausschalten. Es wurde nichts ge&auml;ndert.');
define('ERROR_STATUS_HTTPS', 'Die Kunden-Anmeldung l&auml;sst sich nur mit HTTPS einschalten. HTTPS_SERVER muss mit https:// beginnen und ENABLE_SSL muss eingeschaltet sein.');
define('ERROR_STATUS_OPENSSL', 'Die Kunden-Anmeldung l&auml;sst sich ohne die PHP-Erweiterung openssl nicht einschalten.');
define('ERROR_STATUS_KEY_LOST', 'Die Kunden-Anmeldung l&auml;sst sich nicht einschalten, weil der Schl&uuml;ssel verloren ist. Stellen Sie includes/external/customers_auth/secret/secret.php aus der Sicherung wieder her oder legen Sie auf dem Reiter &bdquo;Daten&ldquo; einen neuen Schl&uuml;ssel an.');
define('ERROR_STATUS_KEY', 'Die Kunden-Anmeldung l&auml;sst sich ohne nutzbaren Schl&uuml;ssel nicht einschalten. Den Grund nennt der Reiter &bdquo;Pr&uuml;fung&ldquo;.');
define('ERROR_STATUS_SETTINGS', 'Die gespeicherten Einstellungen erlauben das Einschalten nicht. Korrigieren Sie sie auf den Reitern &bdquo;Kunden&ldquo; und &bdquo;Admins&ldquo;:');
define('ERROR_STATUS_DEPENDENT', 'Die Kunden-Anmeldung l&auml;sst sich nicht ausschalten. Von ihr abh&auml;ngige Konten: %1$d (%2$d ohne Passwort, %3$d mit TOTP, %4$d in der Support-Wiederherstellung, davon %5$d mit Passkey ohne Passwort; au&szlig;erdem %6$d mit Passkey und Passwort).');
define('ERROR_STATUS_READ', 'Die abh&auml;ngigen Konten lie&szlig;en sich nicht lesen. Die Kunden-Anmeldung bleibt eingeschaltet.');
define('ERROR_STATUS_EMERGENCY', 'Notabschaltung: Setzen Sie MODULE_CUSTOMERS_AUTH_STATUS in der Tabelle configuration auf false. Danach gilt nur noch das Passwort. Konten ohne Passwort bleiben gesperrt, Konten mit TOTP oder Passkey verlieren diesen Schutz.');

define('TEXT_KEY_CREATE_INFO', 'Es gibt keinen Schl&uuml;ssel und keine gespeicherten TOTP-Secrets. Legen Sie hier einen Schl&uuml;ssel an, sonst legt ihn das Einschalten an. Dabei l&ouml;scht die Seite die Wiederherstellungscodes der Konten ohne Passkey, denn ohne TOTP sichern sie nichts mehr ab.');
define('BUTTON_KEY_CREATE', 'Schl&uuml;ssel anlegen');
define('SUCCESS_KEY_CREATED', 'Der Schl&uuml;ssel ist angelegt.');
define('ERROR_KEY_CREATE_BLOCKED', 'Ein Schl&uuml;ssel l&auml;sst sich hier nur anlegen, wenn es keinen Schl&uuml;ssel und keine gespeicherten TOTP-Secrets gibt. Es wurde nichts ge&auml;ndert.');
define('ERROR_KEY_CREATE_FAILED', 'Der Schl&uuml;ssel lie&szlig; sich nicht anlegen. Pr&uuml;fen Sie die Rechte von includes/external/customers_auth/secret/ und das Fehlerprotokoll.');
define('ERROR_KEY_RIGHT', 'Den Schl&uuml;ssel k&ouml;nnen nur Administratoren mit dem Recht f&uuml;r die Admin-Rechte anlegen, erneuern oder ersetzen. Es wurde nichts ge&auml;ndert.');
define('TEXT_KEY_RIGHT', 'Nur Administratoren mit dem Recht f&uuml;r die Admin-Rechte k&ouml;nnen den Schl&uuml;ssel anlegen, erneuern oder ersetzen.');
