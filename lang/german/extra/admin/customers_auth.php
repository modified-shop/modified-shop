<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // lock of the admin area after inactivity: overlay and lock page
  define('CUSTOMERS_AUTH_LOCK_TITLE', 'Admin-Bereich gesperrt');
  define('CUSTOMERS_AUTH_LOCK_TEXT', 'Sie waren l&auml;ngere Zeit nicht aktiv. Best&auml;tigen Sie, dass Sie es sind. Die Seite und Ihre Eingaben bleiben unver&auml;ndert.');
  define('CUSTOMERS_AUTH_LOCK_TEXT_PAGE', 'Sie waren l&auml;ngere Zeit nicht aktiv. Best&auml;tigen Sie, dass Sie es sind, um weiterzuarbeiten.');
  define('CUSTOMERS_AUTH_LOCK_LABEL_PASSWORD', 'Passwort');
  define('CUSTOMERS_AUTH_LOCK_LABEL_CODE', 'Code der Authenticator-App');
  define('CUSTOMERS_AUTH_LOCK_BUTTON_UNLOCK', 'Entsperren');
  define('CUSTOMERS_AUTH_LOCK_BUTTON_PASSKEY', 'Mit Passkey entsperren');
  define('CUSTOMERS_AUTH_LOCK_OR', 'oder');
  define('CUSTOMERS_AUTH_LOCK_LOGOFF', 'Abmelden');
  define('CUSTOMERS_AUTH_LOCK_ERROR_PASSWORD', 'Das Passwort stimmt nicht.');
  define('CUSTOMERS_AUTH_LOCK_ERROR_CODE', 'Der Code stimmt nicht.');
  define('CUSTOMERS_AUTH_LOCK_ERROR_BLOCKED', 'Zu viele Fehlversuche. Warten Sie einige Minuten und versuchen Sie es dann noch einmal. Nach weiteren Fehlversuchen dauert die Pause l&auml;nger.');
  define('CUSTOMERS_AUTH_LOCK_ERROR_PASSKEY', 'Der Passkey wurde nicht akzeptiert.');
  define('CUSTOMERS_AUTH_LOCK_ERROR_NO_WAY', 'F&uuml;r dieses Konto gibt es hier keinen Weg zum Entsperren. Melden Sie sich ab und danach neu an.');
  define('CUSTOMERS_AUTH_LOCK_ERROR_REQUEST', 'Die Anfrage war nicht g&uuml;ltig. Versuchen Sie es noch einmal.');
  define('CUSTOMERS_AUTH_LOCK_ERROR_SESSION', 'Die Sitzung ist beendet. Melden Sie sich neu an.');
?>
