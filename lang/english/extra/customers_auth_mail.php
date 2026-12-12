<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // security notices of the customers_auth module, texts contain HTML entities
  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_PASSWORD_CHANGED') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_PASSWORD_CHANGED', 'Your password was changed');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_PASSWORD_CHANGED') OR define('CUSTOMERS_AUTH_MAIL_TEXT_PASSWORD_CHANGED', 'The password of your customer account was changed. All other sessions were ended.');

  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_PASSWORD_RESET') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_PASSWORD_RESET', 'Your password was reset');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_PASSWORD_RESET') OR define('CUSTOMERS_AUTH_MAIL_TEXT_PASSWORD_RESET', 'The password of your customer account was set again with the reset link. All existing sessions were ended.');

  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_TOTP_ADDED') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_TOTP_ADDED', 'Authenticator app set up for your account');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_TOTP_ADDED') OR define('CUSTOMERS_AUTH_MAIL_TEXT_TOTP_ADDED', 'An authenticator app was set up as the second factor of your customer account. All other sessions were ended.');

  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_TOTP_REMOVED') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_TOTP_REMOVED', 'Authenticator app removed from your account');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_TOTP_REMOVED') OR define('CUSTOMERS_AUTH_MAIL_TEXT_TOTP_REMOVED', 'The authenticator app was removed from your customer account. All other sessions were ended.');

  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_TOTP_BLOCKED') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_TOTP_BLOCKED', 'Several wrong codes of the authenticator app');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_TOTP_BLOCKED') OR define('CUSTOMERS_AUTH_MAIL_TEXT_TOTP_BLOCKED', 'A wrong code of the authenticator app was entered several times for your customer account. Entering the code is blocked for a while, every further block lasts longer. Whoever was able to enter the code knows your password or has access to your mailbox. If you have a passkey or recovery codes, you can still sign in with them.');

  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_RECOVERY_NEW') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_RECOVERY_NEW', 'New recovery codes for your account');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_RECOVERY_NEW') OR define('CUSTOMERS_AUTH_MAIL_TEXT_RECOVERY_NEW', 'New recovery codes were created for your customer account. The old codes are no longer valid. All other sessions were ended.');

  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_PASSKEY_ADDED') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_PASSKEY_ADDED', 'Passkey added to your account');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_PASSKEY_ADDED') OR define('CUSTOMERS_AUTH_MAIL_TEXT_PASSKEY_ADDED', 'A passkey was added to your customer account. All other sessions were ended.');

  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_PASSKEY_REMOVED') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_PASSKEY_REMOVED', 'Passkey removed from your account');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_PASSKEY_REMOVED') OR define('CUSTOMERS_AUTH_MAIL_TEXT_PASSKEY_REMOVED', 'A passkey was removed from your customer account. All other sessions were ended.');

  // switch for passkey or second factor only


  // login by e-mail and e-mail proof
  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_EMAIL_LOGIN') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_EMAIL_LOGIN', 'Your sign-in by e-mail');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_EMAIL_LOGIN') OR define('CUSTOMERS_AUTH_MAIL_TEXT_EMAIL_LOGIN', 'You requested to sign in by e-mail.');


  // recovery by the customer
  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_RECOVERY_DONE') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_RECOVERY_DONE', 'The recovery of your account is complete');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_RECOVERY_DONE') OR define('CUSTOMERS_AUTH_MAIL_TEXT_RECOVERY_DONE', 'The recovery of your customer account is complete. The previous passkeys, the previous authenticator app and all previous recovery codes are no longer valid. All sessions were ended. Please sign in again.');
  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_RECOVERY_USED') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_RECOVERY_USED', 'Recovery code used');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_RECOVERY_USED') OR define('CUSTOMERS_AUTH_MAIL_TEXT_RECOVERY_USED', 'A recovery code confirmed the sign-in to your customer account. The code is used up. %d recovery codes are left. If this was not you, change your password or secure your mailbox, depending on how you sign in, and create new codes.');

  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_RECOVERY_PROOF') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_RECOVERY_PROOF', 'Your confirmation code for the recovery of your account');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_RECOVERY_PROOF') OR define('CUSTOMERS_AUTH_MAIL_TEXT_RECOVERY_PROOF', 'You requested the recovery of your customer account.');

  // recovery by the support
  defined('CUSTOMERS_AUTH_MAIL_SUBJECT_SUPPORT_LINK') OR define('CUSTOMERS_AUTH_MAIL_SUBJECT_SUPPORT_LINK', 'Your link to recover your account');
  defined('CUSTOMERS_AUTH_MAIL_TEXT_SUPPORT_LINK') OR define('CUSTOMERS_AUTH_MAIL_TEXT_SUPPORT_LINK', 'Our support team released the recovery of your customer account. The account stays locked until you have finished the recovery. The previous password, passkeys, authenticator app and recovery codes are no longer valid.');
