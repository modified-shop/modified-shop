<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  define('MODULE_CLEVERREACH_TEXT_TITLE', 'CleverReach - professionelles E-Mail Marketing');
  define('MODULE_CLEVERREACH_TEXT_DESCRIPTION', 'Die Schnittstelle erm&ouml;glicht eine direkte Anbindung an Ihren Online-Shop. Ohne manuellen Aufwand werden Empf&auml;ngerdaten automatisiert in Ihren Account importiert.<hr noshade>');
  define('MODULE_CLEVERREACH_STATUS_TITLE', 'Modul aktivieren?');
  define('MODULE_CLEVERREACH_STATUS_DESC', 'CleverReach Newslettersystem aktivieren<br/><b>Wichtig:</b> Es ist daf&uuml;r eine <a href="http://www.cleverreach.de/frontend/" target="_blank"><strong><u>Registrierung bei CleverReach</u></strong></a> erforderlich.');
  define('MODULE_CLEVERREACH_CLIENT_ID_TITLE', 'CleverReach API Client ID (veraltet)');
  define('MODULE_CLEVERREACH_CLIENT_ID_DESC', 'Nur f&uuml;r die veraltete Anbindung. Verbinden Sie den Dienst stattdessen &uuml;ber &bdquo;Mit CleverReach verbinden&ldquo;, danach entf&auml;llt das Feld.');
  define('MODULE_CLEVERREACH_SECRET_TITLE', 'CleverReach API Secret (veraltet)');
  define('MODULE_CLEVERREACH_SECRET_DESC', 'Nur f&uuml;r die veraltete Anbindung. Verbinden Sie den Dienst stattdessen &uuml;ber &bdquo;Mit CleverReach verbinden&ldquo;, danach entf&auml;llt das Feld.');
  define('MODULE_CLEVERREACH_GROUP_TITLE', 'CleverReach Gruppen ID');
  define('MODULE_CLEVERREACH_GROUP_DESC', 'Tragen Sie hier die Gruppen ID f&uuml;r den Newsletter ein.');


  define('MODULE_CLEVERREACH_TEXT_CONNECTION', 'Verbindung zu CleverReach');
  define('MODULE_CLEVERREACH_TEXT_CONNECT', 'Mit CleverReach verbinden');
  define('MODULE_CLEVERREACH_TEXT_RENEW', 'Erneuerung testen');
  define('MODULE_CLEVERREACH_TEXT_DISCONNECT', 'Verbindung trennen');
  define('MODULE_CLEVERREACH_TEXT_STATUS_OAUTH', 'Der Shop ist seit %s &uuml;ber die CleverReach-App von modified verbunden. Der Zugang gilt bis %s und wird automatisch erneuert.');
  define('MODULE_CLEVERREACH_TEXT_STATUS_EXPIRED', 'Der Zugang zu CleverReach ist abgelaufen und konnte nicht erneuert werden. Newsletter-Anmeldungen und -Abmeldungen erreichen CleverReach so nicht. Testen Sie die Erneuerung, den Grund nennt das Fehlerlog des Shops. Hilft das nicht, trennen Sie die Verbindung und verbinden Sie den Dienst neu.');
  define('MODULE_CLEVERREACH_TEXT_STATUS_RECONNECT', 'CleverReach hat die Erneuerung des Zugangs abgelehnt. Bitte verbinden Sie den Dienst &uuml;ber &bdquo;Mit CleverReach verbinden&ldquo; neu.');
  define('MODULE_CLEVERREACH_TEXT_STATUS_LEGACY', 'Der Shop nutzt noch die veraltete Anbindung mit API Client ID und Secret. Bitte verbinden Sie den Dienst &uuml;ber &bdquo;Mit CleverReach verbinden&ldquo; neu. Danach braucht der Shop Client ID und Secret nicht mehr. Die veraltete Anbindung entf&auml;llt in einer k&uuml;nftigen Version.');
  define('MODULE_CLEVERREACH_TEXT_RESTORE_LEGACY', 'Die Sicherung enth&auml;lt API Client ID und Secret der veralteten Anbindung. Der Shop hat beide nicht wiederhergestellt, weil das neu installierte Modul diese Felder nicht mehr hat. Bitte verbinden Sie den Dienst &uuml;ber &bdquo;Mit CleverReach verbinden&ldquo; neu.');
  define('MODULE_CLEVERREACH_TEXT_STATUS_NONE', 'Der Shop ist nicht mit CleverReach verbunden.');
  define('MODULE_CLEVERREACH_TEXT_CONNECT_INFO', 'Sie werden zu CleverReach weitergeleitet und geben dort den Zugriff f&uuml;r den Shop frei.');
  define('MODULE_CLEVERREACH_TEXT_CONNECT_HTTPS', 'Die Verbindung braucht eine Admin-Adresse mit https.');
  define('MODULE_CLEVERREACH_TEXT_CONNECTED', 'Der Shop ist jetzt mit CleverReach verbunden.');
  define('MODULE_CLEVERREACH_TEXT_CONNECT_EXPIRED', 'Die Verbindung wurde nicht hergestellt, die Anfrage ist abgelaufen oder ung&uuml;ltig. Bitte starten Sie &bdquo;Mit CleverReach verbinden&ldquo; erneut.');
  define('MODULE_CLEVERREACH_TEXT_CONNECT_DENIED', 'Die Verbindung wurde nicht hergestellt, der Zugriff wurde bei CleverReach nicht freigegeben.');
  define('MODULE_CLEVERREACH_TEXT_CONNECT_ERROR', 'Die Verbindung wurde nicht hergestellt (%s).');
  define('MODULE_CLEVERREACH_TEXT_RENEW_SUCCESS', 'Der Zugang wurde erneuert und gilt jetzt bis %s.');
  define('MODULE_CLEVERREACH_TEXT_RENEW_ERROR', 'Der Zugang konnte nicht erneuert werden (%s).');
  define('MODULE_CLEVERREACH_TEXT_DISCONNECTED', 'Die Verbindung zu CleverReach wurde getrennt.');
  define('MODULE_CLEVERREACH_TEXT_DISCONNECT_ERROR', 'Der Shop hat die Verbindung entfernt, CleverReach konnte aber nicht benachrichtigt werden (%s). Entfernen Sie den Zugriff bei Bedarf in Ihrem CleverReach-Konto.');
  // plain text without entities, the admin encodes the error it is part of
  define('MODULE_CLEVERREACH_TEXT_DISCONNECT_WEBHOOK', 'der Webhook des Shops ist bei CleverReach noch eingetragen, entfernen Sie ihn in Ihrem CleverReach-Konto');
  define('MODULE_CLEVERREACH_TEXT_API_ERROR', 'Die Anfrage an CleverReach ist fehlgeschlagen. Bitte versuchen Sie es sp&auml;ter erneut.');
  // plain text without entities, the admin encodes the error it is part of
  define('MODULE_CLEVERREACH_TEXT_REASON_UNREACHABLE', 'CleverReach oder der Verbindungsdienst hat nicht wie erwartet geantwortet');
  define('MODULE_CLEVERREACH_TEXT_REASON_REFUSED', 'CleverReach hat die Anfrage abgelehnt');
  define('MODULE_CLEVERREACH_TEXT_REASON_NO_REFRESH_TOKEN', 'CleverReach hat kein Refresh-Token ausgegeben');
  define('MODULE_CLEVERREACH_TEXT_REASON_NOT_CONNECTED', 'der Shop ist nicht verbunden');
  define('MODULE_CLEVERREACH_TEXT_REASON_REMOVED', 'das Modul wurde zwischenzeitlich entfernt');
  define('MODULE_CLEVERREACH_TEXT_REASON_BUSY', 'die gespeicherte Verbindung war gerade belegt, bitte versuchen Sie es erneut');
  define('MODULE_CLEVERREACH_TEXT_DISCONNECT_CHANGED', 'Die Verbindung zu CleverReach hat sich w&auml;hrenddessen ge&auml;ndert (Erneuerung oder neue Verbindung). Der Shop hat die neue Verbindung nicht getrennt. Trennen Sie sie bei Bedarf erneut oder entfernen Sie den Zugang in Ihrem CleverReach-Konto.');
  define('MODULE_CLEVERREACH_TEXT_REMOVE_CHANGED', 'Die Verbindung zu CleverReach hat sich w&auml;hrenddessen ge&auml;ndert (Erneuerung oder neue Verbindung). Das Modul bleibt deshalb installiert. Entfernen Sie es bei Bedarf erneut.');
  define('MODULE_CLEVERREACH_TEXT_REMOVE_BUSY', 'Die gespeicherte Verbindung war gerade belegt. Das Modul bleibt deshalb installiert. Entfernen Sie es bitte erneut.');
  define('MODULE_CLEVERREACH_TEXT_WEBHOOK_MOVE_ERROR', 'Der Webhook konnte bei CleverReach nicht auf die neue Gruppe umgestellt werden und gilt weiter f&uuml;r die Gruppe %s. Die neue Gruppen ID bleibt gespeichert. Bitte speichern Sie die Einstellungen sp&auml;ter erneut, dann stellt der Shop den Webhook um.');
  define('MODULE_CLEVERREACH_TEXT_WEBHOOK_PENDING', 'Der Webhook gilt noch f&uuml;r die Gruppe %s, eingestellt ist die Gruppe %s. Bitte speichern Sie die Einstellungen erneut, dann stellt der Shop den Webhook um.');
  define('MODULE_CLEVERREACH_TEXT_WEBHOOK_SUPERSEDED', 'W&auml;hrend dieser Speicherung hat eine andere Speicherung die Gruppen ID auf %s ge&auml;ndert. Diese Gruppe bleibt eingestellt.');
  define('MODULE_CLEVERREACH_TEXT_WEBHOOK_CLEAR_ERROR', 'Der Webhook konnte bei CleverReach nicht entfernt werden und gilt weiter f&uuml;r die Gruppe %s. Bitte speichern Sie die Einstellungen sp&auml;ter erneut, dann entfernt der Shop den Webhook.');
  define('MODULE_CLEVERREACH_TEXT_WEBHOOK_PENDING_REMOVAL', 'Der Webhook gilt noch f&uuml;r die Gruppe %s, eingestellt ist keine Gruppe. Bitte speichern Sie die Einstellungen erneut, dann entfernt der Shop den Webhook.');
  define('MODULE_CLEVERREACH_TEXT_WEBHOOK_PENDING_ACCOUNT', 'Der Webhook geh&ouml;rt noch zur API Client ID %s, eingestellt ist die API Client ID %s. Bitte pr&uuml;fen Sie API Client ID, API Secret und Gruppen ID und speichern Sie die Einstellungen erneut, dann meldet der Shop den Webhook f&uuml;r die eingestellte Client ID an.');
  define('MODULE_CLEVERREACH_TEXT_WEBHOOK_SUPERSEDED_CLEARED', 'W&auml;hrend dieser Speicherung hat eine andere Speicherung die Gruppen ID geleert. Die Gruppen ID bleibt leer.');
  define('MODULE_CLEVERREACH_TEXT_WEBHOOK_INSTALLED', 'Der Webhook ist bei CleverReach eingetragen. Abmeldungen bei CleverReach &uuml;bernimmt der Shop jetzt automatisch.');
  define('MODULE_CLEVERREACH_TEXT_WEBHOOK_INSTALL_ERROR', 'Der Webhook konnte bei CleverReach nicht eingetragen werden (%s). Ohne ihn erf&auml;hrt der Shop nichts von Abmeldungen bei CleverReach. CleverReach muss den Shop dazu &ouml;ffentlich &uuml;ber https erreichen. Speichern Sie die Moduleinstellungen sp&auml;ter erneut, dann versucht der Shop es noch einmal.');
  define('MODULE_CLEVERREACH_TEXT_WEBHOOK_NO_GROUP', 'Es ist keine Gruppe eingestellt, deshalb ist noch kein Webhook eingetragen. Der Shop tr&auml;gt ihn ein, sobald Sie die Gruppen ID in den Moduleinstellungen speichern.');
  define('MODULE_CLEVERREACH_TEXT_WEBHOOK_OLD_ACCOUNT', 'Der Shop konnte seinen Webhook beim bisherigen CleverReach-Konto nicht entfernen. Weil API Client ID und Secret ersetzt sind, versucht er es nicht erneut. Bitte entfernen Sie den Webhook dort selbst.');
  define('MODULE_CLEVERREACH_TEXT_WEBHOOK_INACTIVE', 'Das Modul ist nicht aktiviert, deshalb ist noch kein Webhook eingetragen. Der Shop tr&auml;gt ihn ein, sobald Sie das Modul in den Moduleinstellungen aktivieren.');
