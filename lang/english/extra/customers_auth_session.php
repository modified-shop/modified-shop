<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // redirect notices of the customers_auth module while a strong method must be set up, texts contain HTML entities
  defined('CUSTOMERS_AUTH_SETUP_REQUIRED') OR define('CUSTOMERS_AUTH_SETUP_REQUIRED', 'Additional protection is required for your account. First set up an authenticator app or a passkey and save your recovery codes. Until then, only this page is available.');
  defined('CUSTOMERS_AUTH_SETUP_GUEST_HINT') OR define('CUSTOMERS_AUTH_SETUP_GUEST_HINT', 'You can also sign out and place your order as a guest.');

  // redirect notice while the recovery session is open
  defined('CUSTOMERS_AUTH_RECOVERY_ACTIVE') OR define('CUSTOMERS_AUTH_RECOVERY_ACTIVE', 'The recovery of your account is in progress. Only this page is available until it is complete. You can also cancel the recovery and sign out.');
