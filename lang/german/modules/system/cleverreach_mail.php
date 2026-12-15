<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // mail to the shop owner when CleverReach refuses the renewal, the texts contain HTML entities
  define('MODULE_CLEVERREACH_MAIL_RECONNECT_SUBJECT', 'CleverReach: Bitte verbinden Sie den Dienst neu');
  define('MODULE_CLEVERREACH_MAIL_RECONNECT_TEXT', "CleverReach hat die Erneuerung des Zugangs f&uuml;r den Shop %1\$s abgelehnt.\n\nAblauf des bisherigen Zugangs: %2\$s. Danach erreichen Newsletter-Anmeldungen und -Abmeldungen CleverReach nicht mehr. Eine Abmeldung im Shop schl&auml;gt dann mit einer Fehlermeldung fehl, damit keine Adresse nur im Shop abgemeldet ist, w&auml;hrend CleverReach weiter Newsletter verschickt.\n\nVerbinden Sie den Dienst im Adminbereich auf der Seite CleverReach &uuml;ber \"Mit CleverReach verbinden\" neu. Diese Mail wird nur einmal verschickt.");
  define('MODULE_CLEVERREACH_MAIL_DATE_FORMAT', 'd.m.Y H:i');
