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
  define('MODULE_CLEVERREACH_MAIL_RECONNECT_SUBJECT', 'CleverReach: please connect the service again');
  define('MODULE_CLEVERREACH_MAIL_RECONNECT_TEXT', "CleverReach refused to renew the access of the shop %1\$s.\n\nEnd of the current access: %2\$s. After that, newsletter subscriptions and unsubscriptions no longer reach CleverReach. An unsubscription in the shop then fails with an error message, so that no address is unsubscribed in the shop only while CleverReach keeps sending newsletters.\n\nConnect the service again in the administration on the CleverReach page with \"Connect with CleverReach\". This mail is sent only once.");
  define('MODULE_CLEVERREACH_MAIL_DATE_FORMAT', 'm/d/Y H:i');
