<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // mail to the shop owner when CleverReach refuses the renewal, plain text
  define('MODULE_CLEVERREACH_MAIL_RECONNECT_SUBJECT', 'CleverReach: Bitte verbinden Sie den Dienst neu');
  define('MODULE_CLEVERREACH_MAIL_RECONNECT_TEXT', "CleverReach hat die Erneuerung des Zugangs für den Shop %1\$s abgelehnt.\n\nDer bisherige Zugang gilt bis %2\$s. Danach erreichen Newsletter-Anmeldungen und -Abmeldungen CleverReach nicht mehr. Eine Abmeldung im Shop schlägt dann mit einer Fehlermeldung fehl, damit keine Adresse nur im Shop abgemeldet ist, während CleverReach weiter Newsletter verschickt.\n\nVerbinden Sie den Dienst im Adminbereich auf der Seite CleverReach über „Mit CleverReach verbinden“ neu. Diese Mail wird nur einmal verschickt.");
  define('MODULE_CLEVERREACH_MAIL_DATE_FORMAT', 'd.m.Y H:i');
