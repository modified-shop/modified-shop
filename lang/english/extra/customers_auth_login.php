<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // second factor at the login and notes of the password and email hooks
  defined('NAVBAR_TITLE_LOGIN_AUTH') OR define('NAVBAR_TITLE_LOGIN_AUTH', 'Confirm sign-in');
  defined('CUSTOMERS_AUTH_LOGIN_HEADING') OR define('CUSTOMERS_AUTH_LOGIN_HEADING', 'Confirm sign-in');
  defined('CUSTOMERS_AUTH_LOGIN_TITLE') OR define('CUSTOMERS_AUTH_LOGIN_TITLE', 'Second factor');
  defined('CUSTOMERS_AUTH_LOGIN_TEXT') OR define('CUSTOMERS_AUTH_LOGIN_TEXT', 'Enter the 6-digit code from your authenticator app.');
  defined('CUSTOMERS_AUTH_LOGIN_LABEL_CODE') OR define('CUSTOMERS_AUTH_LOGIN_LABEL_CODE', 'Code');
  defined('CUSTOMERS_AUTH_LOGIN_ERROR_CODE') OR define('CUSTOMERS_AUTH_LOGIN_ERROR_CODE', 'The code is not correct.');
  defined('CUSTOMERS_AUTH_LOGIN_ERROR_BLOCKED') OR define('CUSTOMERS_AUTH_LOGIN_ERROR_BLOCKED', 'Too many attempts, please wait a few minutes. After further failed attempts the pause lasts longer.');
  defined('CUSTOMERS_AUTH_LOGIN_LINK_LOST') OR define('CUSTOMERS_AUTH_LOGIN_LINK_LOST', 'Lost access?');
  defined('CUSTOMERS_AUTH_LOGIN_TEXT_LOST') OR define('CUSTOMERS_AUTH_LOGIN_TEXT_LOST', 'Your account has no recovery codes. If you cannot reach your authenticator app or your passkey, please contact the shop owner.');
  defined('CUSTOMERS_AUTH_LOGIN_LINK_BACK') OR define('CUSTOMERS_AUTH_LOGIN_LINK_BACK', 'Back to code entry');
  defined('CUSTOMERS_AUTH_CONFIRM_REQUIRED_PASSWORD') OR define('CUSTOMERS_AUTH_CONFIRM_REQUIRED_PASSWORD', 'Please confirm your identity before you change the password. <a href="%s">Confirm identity</a>');
  defined('CUSTOMERS_AUTH_CONFIRM_REQUIRED_ACCOUNT_EDIT') OR define('CUSTOMERS_AUTH_CONFIRM_REQUIRED_ACCOUNT_EDIT', 'Please confirm your identity before you change the e-mail address. <a href="%s">Confirm identity</a>');
  defined('CUSTOMERS_AUTH_PASSWORD_REQUIRED_ACCOUNT_EDIT') OR define('CUSTOMERS_AUTH_PASSWORD_REQUIRED_ACCOUNT_EDIT', 'Your account has no password at the moment. Please set one before you change the e-mail address. <a href="%s">Set a password</a>');
  defined('CUSTOMERS_AUTH_LOGIN_PASSKEY_TITLE') OR define('CUSTOMERS_AUTH_LOGIN_PASSKEY_TITLE', 'Passkey');
  defined('CUSTOMERS_AUTH_LOGIN_PASSKEY_TEXT') OR define('CUSTOMERS_AUTH_LOGIN_PASSKEY_TEXT', 'Confirm the sign-in with your passkey.');
  defined('CUSTOMERS_AUTH_LOGIN_PASSKEY_TEXT_ONLY') OR define('CUSTOMERS_AUTH_LOGIN_PASSKEY_TEXT_ONLY', 'Confirm the sign-in with your passkey. If it is not on this device, choose &quot;Another device&quot; in the dialog of your browser and scan the QR code with the device that holds the passkey. Or use one of the recovery codes you saved during the setup.');
  defined('CUSTOMERS_AUTH_LOGIN_PASSKEY_UNSUPPORTED') OR define('CUSTOMERS_AUTH_LOGIN_PASSKEY_UNSUPPORTED', 'Your browser does not support passkeys.');
  defined('CUSTOMERS_AUTH_LOGIN_ERROR_PASSKEY') OR define('CUSTOMERS_AUTH_LOGIN_ERROR_PASSKEY', 'Signing in with the passkey failed.');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_CORRECT_STRONG') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_CORRECT_STRONG', 'Your account is protected by a second factor, so the e-mail address cannot be changed here. Use the confirmation link sent to your stored address or contact us.');
  defined('CUSTOMERS_AUTH_LOGIN_ERROR_NO_FACTOR') OR define('CUSTOMERS_AUTH_LOGIN_ERROR_NO_FACTOR', 'The second factor of your account is not available at this address. Please open the shop at its main address or contact the shop owner.');
  defined('CUSTOMERS_AUTH_LOGIN_PASSKEY_OTHER_HOST') OR define('CUSTOMERS_AUTH_LOGIN_PASSKEY_OTHER_HOST', 'Your passkey is registered for %s and does not work at this address. Please sign in there or use one of the other ways below.');
  defined('CUSTOMERS_AUTH_LOGIN_OR') OR define('CUSTOMERS_AUTH_LOGIN_OR', 'or');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_OPTION') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_OPTION', 'Sign in by e-mail');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_HEADING') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_HEADING', 'Sign in by e-mail');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_TEXT') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_TEXT', 'Enter your e-mail address. We will send you an e-mail that lets you sign in.');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_REQUEST_TITLE') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_REQUEST_TITLE', 'Request a sign-in e-mail');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_LABEL_ADDRESS') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_LABEL_ADDRESS', 'E-mail address');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_ERROR_ADDRESS') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_ERROR_ADDRESS', 'Please enter a valid e-mail address.');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_SENT') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_SENT', 'If a matching account exists, we have sent an e-mail.');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_SENT_LINK') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_SENT_LINK', 'If a matching account exists, we have sent an e-mail with a sign-in link. Open the link to sign in.');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_CODE_TITLE') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_CODE_TITLE', 'Code from the e-mail');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_CODE_TEXT') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_CODE_TEXT', 'Enter the 8-digit code from the e-mail. If the e-mail also contains a link, you can open it instead. The code works in this browser only.');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_CODE_TEXT_LINK') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_CODE_TEXT_LINK', 'Open the link in the e-mail, or enter the 8-digit code here if the e-mail contains one. The code works in this browser only.');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_CODE_LABEL') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_CODE_LABEL', 'Code');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_ERROR_CODE') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_ERROR_CODE', 'The code is invalid or has expired.');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_NEW') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_NEW', 'Request a new e-mail');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_LOGIN') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_LOGIN', 'Back to sign-in');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_TITLE') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_TITLE', 'Confirm sign-in');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_TEXT') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_TEXT', 'Click &quot;Login&quot; to sign in in this browser.');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_ACCOUNT') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_LINK_ACCOUNT', 'Signing in to the account:');
  defined('CUSTOMERS_AUTH_LOGIN_EMAIL_ERROR_LINK') OR define('CUSTOMERS_AUTH_LOGIN_EMAIL_ERROR_LINK', 'The link is invalid or has expired.');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_OPTION') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_OPTION', 'No longer have access? Recover your account');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_LINK_CODE') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_LINK_CODE', 'Use a saved recovery code');
  defined('CUSTOMERS_AUTH_LOGIN_TEXT_LOST_CODES') OR define('CUSTOMERS_AUTH_LOGIN_TEXT_LOST_CODES', 'If you cannot reach your authenticator app or your passkey, you can sign in with a recovery code. That is one of the codes you saved when you set up the second factor. This code is not sent by e-mail.');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_HEADING') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_HEADING', 'Recover your account');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_TEXT') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_TEXT', 'Enter your e-mail address. We will send you a code to confirm your address. After that you need one of the recovery codes you saved when you set up the second factor, and you set up a new method.');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_REQUEST_TITLE') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_REQUEST_TITLE', 'Request a code by e-mail');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_MAIL_TITLE') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_MAIL_TITLE', 'Code from the e-mail');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_MAIL_TEXT') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_MAIL_TEXT', 'Enter the 8-digit code from the e-mail. The code works in this browser only.');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_CODE_TITLE') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_CODE_TITLE', 'Recovery code');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_CODE_TEXT') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_CODE_TEXT', 'Enter one of the recovery codes you saved when you set up the second factor, for example ABCDE-23456. Each code works only once. This code is not sent by e-mail.');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_CODE_TEXT_ONCE') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_CODE_TEXT_ONCE', 'With a recovery code you sign in once without a passkey or authenticator app. You saved these codes when you set up the second factor, they are not sent by e-mail. The code is used up afterwards. Example: ABCDE-23456.');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_CODE_LABEL') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_CODE_LABEL', 'Recovery code');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_ERROR_CODE') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_ERROR_CODE', 'The recovery code is invalid or has already been used.');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_ERROR_EXPIRED') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_ERROR_EXPIRED', 'The confirmation by e-mail has expired. Please start again.');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_ERROR_NO_CODES') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_ERROR_NO_CODES', 'Your account has no recovery codes. Please contact the shop owner.');

  // recovery by the support
  defined('CUSTOMERS_AUTH_LOGIN_SUPPORT_HEADING') OR define('CUSTOMERS_AUTH_LOGIN_SUPPORT_HEADING', 'Recover your account');
  defined('CUSTOMERS_AUTH_LOGIN_SUPPORT_TITLE') OR define('CUSTOMERS_AUTH_LOGIN_SUPPORT_TITLE', 'Recovery by support');
  defined('CUSTOMERS_AUTH_LOGIN_SUPPORT_TEXT') OR define('CUSTOMERS_AUTH_LOGIN_SUPPORT_TEXT', 'Support has checked your identity and blocked the previous ways to sign in to your account. Click &quot;Next&quot; to begin the recovery in this browser. Then you set up a new method.');
  defined('CUSTOMERS_AUTH_LOGIN_SUPPORT_ACCOUNT') OR define('CUSTOMERS_AUTH_LOGIN_SUPPORT_ACCOUNT', 'Recovery of the account:');
  defined('CUSTOMERS_AUTH_LOGIN_SUPPORT_ERROR_LINK') OR define('CUSTOMERS_AUTH_LOGIN_SUPPORT_ERROR_LINK', 'The link is invalid or has expired. Please contact support again.');
  defined('CUSTOMERS_AUTH_LOGIN_RECOVERY_OFFLINE') OR define('CUSTOMERS_AUTH_LOGIN_RECOVERY_OFFLINE', 'The shop is closed for maintenance right now. Your link or code has not been used. Please try again after the maintenance.');
  defined('CUSTOMERS_AUTH_LOGIN_SUPPORT_RESET_BLOCKED') OR define('CUSTOMERS_AUTH_LOGIN_SUPPORT_RESET_BLOCKED', 'Support is recovering this account. The password cannot be reset right now. Please contact support.');

  // repair access login_admin.php
  defined('CUSTOMERS_AUTH_REPAIR_CODE_LABEL') OR define('CUSTOMERS_AUTH_REPAIR_CODE_LABEL', 'Code of the authenticator app');
  defined('CUSTOMERS_AUTH_REPAIR_CODE_HINT') OR define('CUSTOMERS_AUTH_REPAIR_CODE_HINT', 'Only needed if your account requires a second factor: the 6-digit code from the authenticator app. Without the app, one of the recovery codes you saved during the setup works as well. No code is sent by e-mail.');
  defined('CUSTOMERS_AUTH_REPAIR_PASSKEY_BUTTON') OR define('CUSTOMERS_AUTH_REPAIR_PASSKEY_BUTTON', 'Sign in with a passkey');
  defined('CUSTOMERS_AUTH_REPAIR_PASSKEY_OK') OR define('CUSTOMERS_AUTH_REPAIR_PASSKEY_OK', 'Passkey confirmed. Enter your e-mail and password and click &quot;Anmelden&quot;.');
?>
