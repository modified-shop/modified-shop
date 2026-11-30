<?php
/* --------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   --------------------------------------------------------------
   based on:
   (c) 2006 xt:Commerce; www.xt-commerce.com

   Released under the GNU General Public License
   --------------------------------------------------------------*/


define('IMPORT','Import');
define('EXPORT','Export');
define('UPLOAD','Datei auf Server laden');
define('SELECT','Zu importierende Datei auswaehlen und Import durchfuehren (/import Verzeichnis)');
define('SAVE','Auf Server Speichern (/export Verzeichnis)');
define('LOAD','Datei an Browser senden');
define('CSV_TEXTSIGN_TITLE','Texterkennungszeichen');
define('CSV_TEXTSIGN_DESC','Z.B. " &nbsp; | &nbsp;<span style="color:#c00;">Bei Semikolon als Trennzeichen sollte das Texterkennungszeichen auf " gesetzt werden!</span>');
define('CSV_SEPERATOR_TITLE','Trennzeichen');
define('CSV_SEPERATOR_DESC','Z.B. ; &nbsp; | &nbsp;<span style="color:#c00;">Wird das Eingabefeld leer gelassen wird beim Export/Import standardm&auml;&szlig;ig \\t (= Tab) benutzt!</span>');
define('COMPRESS_EXPORT_TITLE','Kompression');
define('COMPRESS_EXPORT_DESC','Kompression der exportierten Daten');
define('CSV_SETUP','Einstellungen');
define('TEXT_IMPORT','');
define('TEXT_PRODUCTS','Produkte');
define('TEXT_EXPORT','Exportierte Datei wird im /export Verzeichnis gespeichert. Den Dateinamen (zuf&auml;llig oder eigener Name) legen Sie in den Einstellungen fest.');
define('TEXT_EXPORT_FILE','Die Datei liegt unter');
define('CSV_CATEGORY_DEFAULT_TITLE','Kategorie f&uuml;r den Import');
define('CSV_CATEGORY_DEFAULT_DESC','Alle Artikel, die in der CSV-Importdatei <b>keine</b> Kategorie zugeordnet haben und noch nicht im Shop vorhanden sind, werden in diese Kategorie importiert.<br/><b>Wichtig:</b> Wenn Sie Artikel ohne Kategorie in der CSV-Importdatei nicht importieren m&ouml;chten, dann w&auml;hlen Sie Kategorie "Top" aus, da in diese Kategorie keine Artikel importiert werden.');
define('CSV_CAT_DEPTH_TITLE','Kategorietiefe');
define('CSV_CAT_DEPTH_DESC','Wie tief soll der Kategoriebaum gehen? (z.B. bei Standard-Einstellung 4: Hauptkategorie und drei Unterkategorien)<br />Diese Einstellung ist wichtig um die in der CSV angelegten Kategorien auch korrekt importiert zu bekommen. Das gleiche gilt f&uuml;r den Export.<br /><span style="color:#c00;">Mehr als 4 kann zu Performance-Einbu&szlig;en f&uuml;hren und ist evtl. nicht kundenfreundlich!');
define('CSV_EXPORT_FILENAME_TYPE_TITLE','Dateiname des Exports');
define('CSV_EXPORT_FILENAME_TYPE_DESC','<b>random</b>: Jeder Export schreibt eine Datei mit zuf&auml;lligem Namen (export_ plus 32 Zeichen, .csv) und l&ouml;scht danach den vorherigen zuf&auml;lligen Export. Der Name erscheint nach dem Export auf dieser Seite.<br /><b>fixed</b>: Der Export nutzt den Namen aus dem n&auml;chsten Feld.<br /><span style="color:#c00;">Der Export enth&auml;lt alle Artikel mit Bestand und Gruppenpreisen und liegt im &ouml;ffentlichen Verzeichnis /export. Ein feststehender Name ist erratbar. L&ouml;schen Sie die Datei nach dem Abruf.</span>');
define('CSV_EXPORT_FILENAME_TITLE','Eigener Dateiname');
define('CSV_EXPORT_FILENAME_DESC','Nur bei Dateiname des Exports <b>fixed</b>. Einfacher Name mit der Endung .csv, z.B. export.csv. Namen aus export_ und 32 Zeichen (0-9, a-f) sind f&uuml;r den zuf&auml;lligen Export reserviert.');
define('ERROR_EXPORT_FILENAME','Der Dateiname f&uuml;r den Export ist ung&uuml;ltig. Erlaubt ist ein einfacher Name mit der Endung .csv. Namen aus export_ und 32 Zeichen (0-9, a-f) sind f&uuml;r den zuf&auml;lligen Export reserviert.');
define('ERROR_EXPORT_FILE_TYPE','Unter diesem Namen liegt im Verzeichnis export/ ein Link oder Ordner. Er wird nicht &uuml;berschrieben.');
define('WARNING_EXPORT_OLD_FILES','Die fr&uuml;heren Exportdateien konnten nicht gel&ouml;scht werden und bleiben im Verzeichnis export/: %s. Beim n&auml;chsten Export wird es erneut versucht.');
define('ERROR_EXPORT_SAVE_NAME','Der Name der Exportdatei konnte nicht gespeichert werden. Der Export ist fehlgeschlagen, der vorherige bleibt erhalten.');
define('ERROR_EXPORT_FILENAME_MODULE','Der Dateiname %s ist die Datei eines Export-Moduls im Verzeichnis export/. W&auml;hlen Sie einen anderen eigenen Namen. Es wurde nichts geschrieben.');
define('WARNING_EXPORT_NEW_FILE','Die Exportdatei %s konnte nicht gel&ouml;scht und nicht vorgemerkt werden. L&ouml;schen Sie sie im Verzeichnis export/.');
?>