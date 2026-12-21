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
  define('CUSTOMERS_AUTH_LOCK_TITLE', 'Admin area locked');
  define('CUSTOMERS_AUTH_LOCK_TEXT', 'You have been inactive for a while. Confirm that it is you. The page and your input stay as they are.');
  define('CUSTOMERS_AUTH_LOCK_TEXT_PAGE', 'You have been inactive for a while. Confirm that it is you to carry on.');
  define('CUSTOMERS_AUTH_LOCK_LABEL_PASSWORD', 'Password');
  define('CUSTOMERS_AUTH_LOCK_LABEL_CODE', 'Code of the authenticator app');
  define('CUSTOMERS_AUTH_LOCK_BUTTON_UNLOCK', 'Unlock');
  define('CUSTOMERS_AUTH_LOCK_BUTTON_PASSKEY', 'Unlock with passkey');
  define('CUSTOMERS_AUTH_LOCK_OR', 'or');
  define('CUSTOMERS_AUTH_LOCK_LOGOFF', 'Log off');
  define('CUSTOMERS_AUTH_LOCK_ERROR_PASSWORD', 'The password is not correct.');
  define('CUSTOMERS_AUTH_LOCK_ERROR_CODE', 'The code is not correct.');
  define('CUSTOMERS_AUTH_LOCK_ERROR_BLOCKED', 'Too many failed attempts. Wait a few minutes and try again. After further failed attempts the pause lasts longer.');
  define('CUSTOMERS_AUTH_LOCK_ERROR_PASSKEY', 'The passkey was not accepted.');
  define('CUSTOMERS_AUTH_LOCK_ERROR_NO_WAY', 'This account has no way to unlock here. Log off and sign in again.');
  define('CUSTOMERS_AUTH_LOCK_ERROR_REQUEST', 'The request was not valid. Try again.');
  define('CUSTOMERS_AUTH_LOCK_ERROR_SESSION', 'The session has ended. Sign in again.');
?>
