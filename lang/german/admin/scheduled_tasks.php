<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License 
   ---------------------------------------------------------------------------------------*/

  define('HEADING_TITLE', 'Geplante Aufgaben');

  define('TABLE_HEADING_TASKS', 'Aufgabe');
  define('TABLE_HEADING_TIME_NEXT', 'N&auml;chste Ausf&uuml;hrung');
  define('TABLE_HEADING_INTERVAL', 'Intervall');
  define('TABLE_HEADING_STATUS', 'Status');
  define('TABLE_HEADING_ACTION', 'Aktion');

  define('TEXT_INFO_HEADING_EDIT_TASKS', 'Aufgabe bearbeiten');
  define('TEXT_INFO_EDIT_INTRO', 'Bitte f&uuml;hren Sie alle notwendigen &Auml;nderungen durch');

  define('TEXT_INFO_LAST_EXECUTED', 'letzte Ausf&uuml;hrung am:');
  define('TEXT_INFO_LAST_DURATION', 'Ausf&uuml;hrungszeit:');

  define('TEXT_INFO_TIME_REGULARITY', ' Wiederhole Aufgabe jede(n):');
  define('TEXT_INFO_TIME_UNIT', 'Einheit:');
  define('TEXT_INFO_TIME_OFFSET', 'Startzeit:');

  define('TEXT_TIME_MINUTE', 'Minute(n)');
  define('TEXT_TIME_HOUR', 'Stunde(n)');
  define('TEXT_TIME_DAY', 'Tag(e)');
  define('TEXT_TIME_WEEK', 'Woche(n)');

  define('TEXT_INFO_ONETIME', 'Wird einmalig ausgef&uuml;hrt');
  define('TEXT_INFO_INTERVALL', 'Beginnt um %s, wiederholt sich alle %s');
  define('TEXT_DISPLAY_NUMBER_OF_SCHEDULED_TASKS', 'Angezeigt werden <b>%d</b> bis <b>%d</b> (von insgesamt <b>%d</b> Aufgaben)');

  define('TEXT_HEADING_TASKS_STATUS_BANNERS', 'Banners Status');
  define('TEXT_INFO_TASKS_STATUS_BANNERS', 'Banner werden auf ihre G&uuml;ltigkeit gepr&uuml;ft');

  define('TEXT_HEADING_TASKS_STATUS_SPECIALS', 'Sonderangebote Status');
  define('TEXT_INFO_TASKS_STATUS_SPECIALS', 'Sonderangebote werden auf ihre G&uuml;ltigkeit gepr&uuml;ft');

  define('TEXT_HEADING_TASKS_DB_MAINTENANCE', 'Datenbank optimieren');
  define('TEXT_INFO_TASKS_DB_MAINTENANCE', 'Die Datenbank wird analysiert und optimiert');

  define('TEXT_HEADING_TASKS_DB_BACKUP', 'Datenbank Backup erstellen');
  define('TEXT_INFO_TASKS_DB_BACKUP', 'Datenbank Backup wird erstellt');

  define('TEXT_HEADING_TASKS_LOGS_MAINTENANCE', 'Logfiles bereinigen');
  define('TEXT_INFO_TASKS_LOGS_MAINTENANCE', 'Logfiles &auml;lter als 7 Tage werden gel&ouml;scht');

  define('TEXT_HEADING_TASKS_EXPORT_SITEMAP', 'Sitemap erstellen');
  define('TEXT_INFO_TASKS_EXPORT_SITEMAP', 'Die Sitemap wird neu erstellt. (Das Export Modul <a href="'.xtc_href_link(FILENAME_MODULE_EXPORT, 'set=export&module=sitemaporg').'"><b>XML Sitemap.org</b></a> muss aktiviert sein.)');

  define('TEXT_HEADING_TASKS_ADMINLOG_MAINTENANCE', 'Admin Log');
  define('TEXT_INFO_TASKS_ADMINLOG_MAINTENANCE', 'Admin Log bereinigen');

  define('TEXT_HEADING_TASKS_EASYCREDIT_TXSTATUS', 'Zahlungsstatus easyCredit');
  define('TEXT_INFO_TASKS_EASYCREDIT_TXSTATUS', 'Offene easyCredit-Vorg&auml;nge werden mit dem Zahlungsdienst abgeglichen');

  define('TEXT_HEADING_TASKS_CURRENCIES_UPDATE', 'W&auml;hrungen aktualisieren');
  define('TEXT_INFO_TASKS_CURRENCIES_UPDATE', 'Die W&auml;hrungskurse werden aktualisiert');

  define('TEXT_HEADING_TASKS_CUSTOMERS_IP_MAINTENANCE', 'Kunden IP Log');
  define('TEXT_INFO_TASKS_CUSTOMERS_IP_MAINTENANCE', 'Kunden IP Log bereinigen bis auf das letzte Jahr');

  define('TEXT_HEADING_TASKS_GUEST_ACCOUNT_MAINTENANCE', 'Gast-Konten bereinigen');
  define('TEXT_INFO_TASKS_GUEST_ACCOUNT_MAINTENANCE', 'L&ouml;scht Gast-Konten nach Ablauf der Frist (Bestelldaten bleiben erhalten). Greift nur, wenn "L&ouml;schen von Gast-Konten" aktiviert ist, nach der dort unter "L&ouml;schen von Gast-Konten nach X Tagen" hinterlegten Anzahl an Tagen.');

  define('TEXT_HEADING_TASKS_TAX_EU_MAINTENANCE', 'OSS Steuers&auml;tze aktualisieren');
  define('TEXT_INFO_TASKS_TAX_EU_MAINTENANCE', 'Gleicht die Steuers&auml;tze mit der modified API ab. Greift nur, wenn das System-Modul <i>tax_eu</i> aktiviert ist.');

  define('TEXT_HEADING_TASKS_WHOS_ONLINE_MAINTENANCE', 'Wer ist Online bereinigen');
  define('TEXT_INFO_TASKS_WHOS_ONLINE_MAINTENANCE', 'Entfernt abgelaufene Eintr&auml;ge aus "Wer ist Online". Solange die Aufgabe l&auml;uft, l&ouml;schen Seitenaufrufe im Shop keine Eintr&auml;ge mehr.');

  define('TEXT_HEADING_TASKS_CUSTOMERS_AUTH_CLEANUP', 'Kunden-Anmeldung aufr&auml;umen');
  define('TEXT_INFO_TASKS_CUSTOMERS_AUTH_CLEANUP', 'L&ouml;scht abgelaufene Anforderungen (Links und Codes per E-Mail), abgelaufene Sperrz&auml;hler, die Anmeldedaten gel&ouml;schter Kunden und Eintr&auml;ge des Support-Protokolls, die &auml;lter als die eingestellte Aufbewahrung sind.');

  define('TEXT_HEADING_TASKS_CLEVERREACH_TOKEN', 'CleverReach-Verbindung erneuern');
  define('TEXT_INFO_TASKS_CLEVERREACH_TOKEN', 'Erneuert den Zugang zu CleverReach, bevor er abl&auml;uft. Ohne diese Aufgabe verf&auml;llt die Verbindung, wenn der Shop l&auml;nger keine Newsletter-An- oder Abmeldung an CleverReach &uuml;bertr&auml;gt. Greift nur, wenn das System-Modul <i>cleverreach</i> installiert und &uuml;ber &bdquo;Mit CleverReach verbinden&ldquo; verbunden ist.');
