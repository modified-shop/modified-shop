<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // page account_security.php of the module customers_auth
  defined('CUSTOMERS_AUTH_ACCOUNT_NAVBAR_1') OR define('CUSTOMERS_AUTH_ACCOUNT_NAVBAR_1', 'Your account');
  defined('CUSTOMERS_AUTH_ACCOUNT_NAVBAR_2') OR define('CUSTOMERS_AUTH_ACCOUNT_NAVBAR_2', 'Sign-in and security');
  defined('CUSTOMERS_AUTH_ACCOUNT_HEADING') OR define('CUSTOMERS_AUTH_ACCOUNT_HEADING', 'Sign-in and security');

  // labels of the buttons that differ from the shop standard
  defined('CUSTOMERS_AUTH_BUTTON_PASSKEY') OR define('CUSTOMERS_AUTH_BUTTON_PASSKEY', 'With passkey');
  defined('CUSTOMERS_AUTH_BUTTON_SETUP') OR define('CUSTOMERS_AUTH_BUTTON_SETUP', 'Set up');
  defined('CUSTOMERS_AUTH_BUTTON_ON') OR define('CUSTOMERS_AUTH_BUTTON_ON', 'Switch on');
  defined('CUSTOMERS_AUTH_BUTTON_OFF') OR define('CUSTOMERS_AUTH_BUTTON_OFF', 'Switch off');

  // overview
  defined('CUSTOMERS_AUTH_ACCOUNT_OVERVIEW_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_OVERVIEW_INTRO', 'Here you see how you sign in and how your account is protected.');
  defined('CUSTOMERS_AUTH_ACCOUNT_METHODS_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_METHODS_TITLE', 'Passkey and authenticator app');
  defined('CUSTOMERS_AUTH_ACCOUNT_METHODS_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_METHODS_INTRO', 'Both make your sign-in strong. Once a passkey or an authenticator app is set up, signing in with the password alone or by e-mail alone is no longer enough.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_DESC') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_DESC', 'A passkey is stored on your device or in your password manager. You sign in with a fingerprint, face recognition or your device lock. Passkeys are not synced between all devices, so set up a separate passkey for each device you use.');
  defined('CUSTOMERS_AUTH_ACCOUNT_TOTP_DESC') OR define('CUSTOMERS_AUTH_ACCOUNT_TOTP_DESC', 'An authenticator app shows a 6-digit code every 30 seconds. You enter it as a second factor when you sign in.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_LINK_DESC') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_LINK_DESC', 'We send you a link by e-mail. It works only once and for 10 minutes. With it you sign in without a password.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_CODE_DESC') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_CODE_DESC', 'We send you an 8-digit code by e-mail. It works only once and for 10 minutes. You enter it in the same browser in which you sign in.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_DESC') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_DESC', 'Each recovery code works only once. Keep the codes safe, for example printed out. They get you into your account if your passkey or authenticator app is missing.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_TITLE', 'Password');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET', 'A password is set.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_REMOVED') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_REMOVED', 'No password. You sign in without a password.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_CHANGE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_CHANGE', 'Change password');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_REMOVED_MENU') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_REMOVED_MENU', 'Your account currently has no password. Use &quot;Change password&quot; in the account navigation to set one.');
  defined('CUSTOMERS_AUTH_ACCOUNT_LEVEL_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_LEVEL_TITLE', 'Protection level');
  defined('CUSTOMERS_AUTH_ACCOUNT_LEVEL_STRONG_PASSKEY') OR define('CUSTOMERS_AUTH_ACCOUNT_LEVEL_STRONG_PASSKEY', 'Strong: Your account has a passkey.');
  defined('CUSTOMERS_AUTH_ACCOUNT_LEVEL_STRONG_TOTP') OR define('CUSTOMERS_AUTH_ACCOUNT_LEVEL_STRONG_TOTP', 'Strong: Your account has an authenticator app.');
  defined('CUSTOMERS_AUTH_ACCOUNT_LEVEL_STRONG_BOTH') OR define('CUSTOMERS_AUTH_ACCOUNT_LEVEL_STRONG_BOTH', 'Strong: Your account has a passkey and an authenticator app.');
  defined('CUSTOMERS_AUTH_ACCOUNT_LEVEL_STRONG_DUTY') OR define('CUSTOMERS_AUTH_ACCOUNT_LEVEL_STRONG_DUTY', 'Strong: This shop requires a passkey or a second factor for your account.');
  defined('CUSTOMERS_AUTH_ACCOUNT_LEVEL_STRONG_INFO') OR define('CUSTOMERS_AUTH_ACCOUNT_LEVEL_STRONG_INFO', 'Signing in with the password alone or by e-mail alone is not enough.');
  defined('CUSTOMERS_AUTH_ACCOUNT_LEVEL_DUTY') OR define('CUSTOMERS_AUTH_ACCOUNT_LEVEL_DUTY', 'The shop requires this protection for your account.');
  defined('CUSTOMERS_AUTH_ACCOUNT_LEVEL_BASIC') OR define('CUSTOMERS_AUTH_ACCOUNT_LEVEL_BASIC', 'Basic: You sign in with the password or by e-mail, without a second factor. A passkey or an authenticator app makes the protection strong.');
  defined('CUSTOMERS_AUTH_ACCOUNT_LEVEL_BASIC_NO_PASSWORD') OR define('CUSTOMERS_AUTH_ACCOUNT_LEVEL_BASIC_NO_PASSWORD', 'Basic: Your account has no second factor. A passkey or an authenticator app makes the protection strong.');
  defined('CUSTOMERS_AUTH_ACCOUNT_TOTP_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_TOTP_TITLE', 'Authenticator app');
  defined('CUSTOMERS_AUTH_ACCOUNT_TOTP_INFO') OR define('CUSTOMERS_AUTH_ACCOUNT_TOTP_INFO', 'An authenticator app creates a new code every 30 seconds. You enter it as a second factor when you sign in.');
  defined('CUSTOMERS_AUTH_ACCOUNT_TOTP_OFF') OR define('CUSTOMERS_AUTH_ACCOUNT_TOTP_OFF', 'Not set up.');
  defined('CUSTOMERS_AUTH_ACCOUNT_TOTP_ON') OR define('CUSTOMERS_AUTH_ACCOUNT_TOTP_ON', 'Set up since %s.');
  defined('CUSTOMERS_AUTH_ACCOUNT_TOTP_UNAVAILABLE') OR define('CUSTOMERS_AUTH_ACCOUNT_TOTP_UNAVAILABLE', 'The authenticator app is not enabled in this shop.');
  defined('CUSTOMERS_AUTH_ACCOUNT_TOTP_REMOVE_BLOCKED') OR define('CUSTOMERS_AUTH_ACCOUNT_TOTP_REMOVE_BLOCKED', 'You cannot remove the authenticator app because this shop requires a second factor for your account. Add a passkey first.');
  defined('CUSTOMERS_AUTH_ACCOUNT_TOTP_REMOVE_BLOCKED_OTHER') OR define('CUSTOMERS_AUTH_ACCOUNT_TOTP_REMOVE_BLOCKED_OTHER', 'You cannot remove the authenticator app while your account has a passkey of another address: without the app you could not sign in here anymore. Remove that passkey first or add a passkey for this address.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_TITLE', 'Recovery codes');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_NONE') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_NONE', 'There are no recovery codes.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_LEFT') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_LEFT', 'Unused codes: %s');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_CREATED') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_CREATED', 'Created on %s.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_CONFIRMED_YES') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_CONFIRMED_YES', 'You confirmed that you saved the codes.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_CONFIRMED_NO') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_CONFIRMED_NO', 'You have not yet confirmed that you saved the codes.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_PENDING') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_PENDING', 'Your new codes are waiting for your confirmation.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_PENDING_LINK') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_PENDING_LINK', 'Show codes');

  // confirmation
  defined('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_TITLE', 'Confirm your identity');
  defined('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_INTRO', 'Before you change security settings, please confirm your identity. The confirmation is valid for five minutes.');
  defined('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_PASSWORD') OR define('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_PASSWORD', 'Your password');
  defined('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_PASSWORD_FORGOT') OR define('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_PASSWORD_FORGOT', 'Forgot your password? Sign out and choose &quot;Forgot Password?&quot; when you sign in.');
  defined('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_TOTP') OR define('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_TOTP', 'Code from your authenticator app');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_FRESH') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_FRESH', 'Please confirm your identity first.');

  // authenticator app setup
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_TITLE', 'Set up the authenticator app');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_STEP1') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_STEP1', '1. Scan the QR code with your authenticator app.');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_STEP1_MANUAL') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_STEP1_MANUAL', '1. Enter this key in your authenticator app.');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_SECRET') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_SECRET', 'Key for manual entry (time-based, 6 digits, 30 seconds):');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_QR_ALT') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_QR_ALT', 'QR code for the authenticator app');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_MULTI') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_MULTI', 'You can scan the QR code or enter the key on several devices, for example your phone and your tablet. They will all show the same codes.');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_STEP2') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_STEP2', '2. Enter the 6-digit code from the app.');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_CODE') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_CODE', 'Code');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_DONE', 'The authenticator app is set up. All other sessions are ended.');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_EXPIRED') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_EXPIRED', 'The setup has expired. Please start it again.');

  // removal of the authenticator app
  defined('CUSTOMERS_AUTH_ACCOUNT_REMOVE_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_REMOVE_TITLE', 'Remove the authenticator app');
  defined('CUSTOMERS_AUTH_ACCOUNT_REMOVE_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_REMOVE_INTRO', 'Afterwards you sign in without the app: with your passkey, your password or by e-mail, depending on what is active in your account. All other sessions are ended.');
  defined('CUSTOMERS_AUTH_ACCOUNT_REMOVE_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_REMOVE_DONE', 'The authenticator app is removed. All other sessions are ended.');

  // recovery codes
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_NEW_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_NEW_TITLE', 'New recovery codes');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_NEW_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_NEW_INTRO', 'New codes make all earlier codes invalid. All other sessions are ended.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_SHOW_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_SHOW_TITLE', 'Your recovery codes');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_SHOW_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_SHOW_INTRO', 'These codes get you into your account if you no longer have your authenticator app or your passkeys. Each code works once. Keep the codes safe. They are shown only now.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_DOWNLOAD') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_DOWNLOAD', 'Download');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_PRINT') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_PRINT', 'Print');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_SAVED') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_SAVED', 'I have saved the codes.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_SAVED_ERROR') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_SAVED_ERROR', 'Please confirm that you have saved the codes.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_CODES_CHANGED') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_CODES_CHANGED', 'New codes were created in the meantime. Please save the codes shown now.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_SAVED_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_SAVED_DONE', 'You confirmed that the recovery codes are saved.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_FILE_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_FILE_TITLE', 'Recovery codes');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_FILE_ACCOUNT') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_FILE_ACCOUNT', 'Account: %s');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_FILE_HINT') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_FILE_HINT', 'Each code works once. Keep this file safe.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_PRINT_HINT') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_PRINT_HINT', 'Each code works once. Keep this printout safe.');

  // general messages
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_CODE') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_CODE', 'The code is not correct.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSWORD') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSWORD', 'The password is not correct.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_BLOCKED') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_BLOCKED', 'Too many attempts, please wait a few minutes. After further failed attempts the pause lasts longer.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSWORD_BLOCKED') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSWORD_BLOCKED', 'Too many attempts, please wait a few minutes and try again.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_METHOD_OFF') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_METHOD_OFF', 'This function is not enabled in this shop.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_HAS_TOTP') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_HAS_TOTP', 'The authenticator app is already set up.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_NO_STRONG') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_NO_STRONG', 'Recovery codes come only together with the authenticator app or a passkey.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_NO_TOTP') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_NO_TOTP', 'The authenticator app is not set up.');

  // passkeys
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_TITLE', 'Passkeys');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_INFO') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_INFO', 'With a passkey you sign in with your fingerprint, face recognition or device lock. A passkey counts as a strong method.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_NONE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_NONE', 'You have not set up a passkey yet.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADDED_ON') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADDED_ON', 'Created on %s');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_LAST_USED') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_LAST_USED', 'Last used on %s');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_NEVER_USED') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_NEVER_USED', 'Not used yet');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_OTHER_HOST') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_OTHER_HOST', 'Registered for %s. This passkey does not work at this address.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNUSABLE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNUSABLE', 'This passkey cannot be used to sign in.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_NAME_LABEL') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_NAME_LABEL', 'Name');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_RENAME_BUTTON') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_RENAME_BUTTON', 'Rename');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNAVAILABLE_HTTPS') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNAVAILABLE_HTTPS', 'Passkeys are not available because this shop is not set up to be reached over HTTPS.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNAVAILABLE_HOST') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNAVAILABLE_HOST', 'Passkeys only work on the shop address %s. Please open this page on that address.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNAVAILABLE_OFF') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNAVAILABLE_OFF', 'Passkeys are not enabled in this shop.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNAVAILABLE_OTHER') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNAVAILABLE_OTHER', 'Passkeys are not available on this server.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNSUPPORTED') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_UNSUPPORTED', 'Your browser does not support passkeys.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADD_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADD_TITLE', 'Add passkey');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADD_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADD_INTRO', 'Enter a name that helps you recognize the passkey, for example the device. Your browser then asks for your fingerprint, face recognition or device lock. All other sessions will end.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADD_STRONG_NOTE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADD_STRONG_NOTE', 'Once the passkey is created, signing in with the password alone or by e-mail alone is no longer enough. You sign in with the passkey or confirm the sign-in with it.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADD_NAME') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADD_NAME', 'Name of the passkey');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_DEFAULT_NAME') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_DEFAULT_NAME', 'Passkey');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADD_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_ADD_DONE', 'The passkey is added. All other sessions have ended.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_RENAME_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_RENAME_DONE', 'The passkey is renamed.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_DONE', 'The passkey is removed. All other sessions have ended.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_TITLE', 'Delete passkey');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_INTRO', 'Do you want to delete the passkey &quot;%s&quot;? After that it no longer signs you in to this shop. All other sessions are ended.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_DEVICE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_DEVICE', 'The passkey stays saved on your device or in your password manager. Delete it there as well, otherwise your browser keeps offering it when you sign in.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_LAST') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_LAST', 'This is your last passkey. After that you sign in with the password or by e-mail alone again, and your recovery codes expire.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_BLOCKED_PASSWORD') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_BLOCKED_PASSWORD', 'You cannot remove this passkey. It is your only way in because the password is removed.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_BLOCKED_STRONG') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_BLOCKED_STRONG', 'You cannot remove this passkey because this shop requires a second factor for your account. Add another passkey or the authenticator app first.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_BLOCKED_LOGIN') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_BLOCKED_LOGIN', 'You cannot remove your last passkey because afterwards you could not sign in or confirm a change anymore.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_BLOCKED_OTHER') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSKEY_REMOVE_BLOCKED_OTHER', 'You cannot remove this passkey while your account still has a passkey of another address: the password or the e-mail alone would not sign you in here then. Remove the passkey of the other address first or set up the authenticator app.');
  defined('CUSTOMERS_AUTH_ACCOUNT_TOTP_PASSKEY_FIRST') OR define('CUSTOMERS_AUTH_ACCOUNT_TOTP_PASSKEY_FIRST', 'Without a password only a passkey can confirm a change later. Set up a passkey first, then you can add the authenticator app.');
  defined('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_OR') OR define('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_OR', 'or');
  defined('CUSTOMERS_AUTH_ACCOUNT_SUBLINE_CONFIRM') OR define('CUSTOMERS_AUTH_ACCOUNT_SUBLINE_CONFIRM', 'Security check');
  defined('CUSTOMERS_AUTH_ACCOUNT_SUBLINE_NOTE') OR define('CUSTOMERS_AUTH_ACCOUNT_SUBLINE_NOTE', 'Note');
  defined('CUSTOMERS_AUTH_ACCOUNT_SUBLINE_PASSKEY_ADD') OR define('CUSTOMERS_AUTH_ACCOUNT_SUBLINE_PASSKEY_ADD', 'Your new passkey');
  defined('CUSTOMERS_AUTH_ACCOUNT_SUBLINE_PASSWORD_SET') OR define('CUSTOMERS_AUTH_ACCOUNT_SUBLINE_PASSWORD_SET', 'New password');
  defined('CUSTOMERS_AUTH_ACCOUNT_SUBLINE_RECOVERY_SHOW') OR define('CUSTOMERS_AUTH_ACCOUNT_SUBLINE_RECOVERY_SHOW', 'Your recovery codes');
  defined('CUSTOMERS_AUTH_ACCOUNT_SUBLINE_TOTP_SETUP') OR define('CUSTOMERS_AUTH_ACCOUNT_SUBLINE_TOTP_SETUP', 'Connect the app');
  defined('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_PASSKEY_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_PASSKEY_INTRO', 'Or confirm with your passkey.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_UNAVAILABLE') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_UNAVAILABLE', 'Passkeys are not available here.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_NAME') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_NAME', 'Please enter a name with 1 to 64 characters. Umlauts and other special characters count more than once.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_NOT_FOUND') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_NOT_FOUND', 'This passkey was not found.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_ADD') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_ADD', 'The passkey could not be added.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_CONFIRM') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_CONFIRM', 'The confirmation with the passkey failed.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_SAVE') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSKEY_SAVE', 'The action could not be carried out.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_BUSY') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_BUSY', 'Your account is being changed right now. Please try again in a moment.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_READ') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_READ', 'The security settings of your account could not be loaded just now. Please try again in a few minutes.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_SIGNED_OUT') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_SIGNED_OUT', 'Your session has ended. Please sign in again.');

  // sign-in by e-mail and confirmation with a code by e-mail
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_TITLE', 'Sign-in by e-mail');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_INFO') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_INFO', 'You can sign in with a link or a code that we send to your e-mail address.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_LINK_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_LINK_TITLE', 'Sign-in link');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_CODE_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_CODE_TITLE', 'E-mail code');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_STATUS_ON') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_STATUS_ON', 'Switched on.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_STATUS_OFF') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_STATUS_OFF', 'Switched off.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_STATUS_UNAVAILABLE') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_STATUS_UNAVAILABLE', 'Not offered in this shop.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_UNVERIFIED') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_UNVERIFIED', 'Your e-mail address is not confirmed yet. Please click the link in the confirmation e-mail.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_UNVERIFIED_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_UNVERIFIED_TITLE', 'Your e-mail address is not confirmed yet.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_UNVERIFIED_INFO') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_UNVERIFIED_INFO', 'Please click the link in the confirmation e-mail.');
  defined('CUSTOMERS_AUTH_ACCOUNT_VERIFY_RESEND_HINT') OR define('CUSTOMERS_AUTH_ACCOUNT_VERIFY_RESEND_HINT', 'Did not receive the confirmation e-mail? We can send it again.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_LOGIN_NOTICE') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_LOGIN_NOTICE', 'You signed in with a recovery code. Was a device lost? Delete the passkey of that device and set up a new passkey or an authenticator app. Recovery codes left: %d.');
  defined('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_LOGIN_FEW') OR define('CUSTOMERS_AUTH_ACCOUNT_RECOVERY_LOGIN_FEW', 'Only a few codes are left. Create new codes.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_OFF_BLOCKED') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_OFF_BLOCKED', 'You cannot switch this method off because you would have no way left to sign in or to confirm a change.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_TOGGLE_NO_WAY') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_TOGGLE_NO_WAY', 'Switching needs a confirmation with your password or a passkey. Please set a password or add a passkey first.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_ON_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_ON_DONE', 'The method is switched on. All other sessions have ended.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_OFF_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_OFF_DONE', 'The method is switched off. All other sessions have ended.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_OFF_HEADING') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_OFF_HEADING', '%s: switch off');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_ON_HEADING') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_ON_HEADING', '%s: switch on');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_LINK_OFF_TEXT') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_LINK_OFF_TEXT', 'After that you can no longer sign in with a link by e-mail. Your other ways to sign in stay. All other sessions are ended.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_CODE_OFF_TEXT') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_CODE_OFF_TEXT', 'After that you can no longer sign in with a code by e-mail. Your other ways to sign in stay. All other sessions are ended.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_LINK_ON_TEXT') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_LINK_ON_TEXT', 'After that you can also sign in with a link by e-mail. Your mailbox then gives access to your account, so keep it well protected. All other sessions are ended.');
  defined('CUSTOMERS_AUTH_ACCOUNT_EMAIL_CODE_ON_TEXT') OR define('CUSTOMERS_AUTH_ACCOUNT_EMAIL_CODE_ON_TEXT', 'After that you can also sign in with a code by e-mail. Your mailbox then gives access to your account, so keep it well protected. All other sessions are ended.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_EMAIL_ACTION') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_EMAIL_ACTION', 'The action could not be carried out.');

  // setup state, strong protection is required and not yet set up
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_TITLE', 'Your account is not yet released');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_TEXT') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_TEXT', 'Before you can use your account, set up a strong sign-in method. Until then only this page and signing out are available.');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_CAUSE_SHOP') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_CAUSE_SHOP', 'This shop requires a passkey or a second factor for all accounts.');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_CAUSE_GROUP') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_CAUSE_GROUP', 'This shop requires this for the customer group of your account.');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_CAUSE_ADMIN') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_CAUSE_ADMIN', 'A passkey or a second factor is mandatory for administrator accounts.');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_STEP1') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_STEP1', 'Set up the authenticator app or a passkey.');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_STEP2') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_STEP2', 'Save the recovery codes and confirm that you saved them.');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_STEP3') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_STEP3', 'After that your account is free to use.');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_DONE', 'done');
  defined('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_LOGOFF') OR define('CUSTOMERS_AUTH_ACCOUNT_SETUP_NOTICE_LOGOFF', 'You can sign out at any time. If the shop offers guest orders, you can order as a guest after signing out.');

  // confirmation by protection level
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_FRESH_STRONG') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_FRESH_STRONG', 'Please confirm your identity first with a passkey or with the code of your authenticator app.');
  defined('CUSTOMERS_AUTH_ACCOUNT_ERROR_CONFIRM_WAY') OR define('CUSTOMERS_AUTH_ACCOUNT_ERROR_CONFIRM_WAY', 'This kind of confirmation is not enough for your account.');
  defined('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_NO_WAY') OR define('CUSTOMERS_AUTH_ACCOUNT_CONFIRM_NO_WAY', 'There is no way to confirm your identity here at the moment. Sign out and sign in again with a passkey or with your second factor. That sign-in counts as a confirmation for five minutes. A sign-in with the password alone or by e-mail alone is not enough. If you have no password, choose &quot;Forgot Password?&quot; when you sign in.');

  // set a new password
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_LINK') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_LINK', 'Set password');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_TITLE', 'Set password');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_INTRO', 'Set a new password. All other sessions end.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_HINT') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_HINT', 'The password needs at least %s characters.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_NEW') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_NEW', 'New password');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_CONFIRMATION') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_CONFIRMATION', 'Repeat password');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_SET_DONE', 'The password is set. All other sessions have ended.');
  defined('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_NOT_REMOVED') OR define('CUSTOMERS_AUTH_ACCOUNT_PASSWORD_NOT_REMOVED', 'You have a password. To change it, use &quot;Change password&quot;.');

  // recovery wizard, the session after a recovery code
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_TITLE', 'Restore access');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_INTRO', 'You signed in with a recovery code. This session is for the recovery only. Set up a new method, save new codes and finish the recovery. The new items apply only once you finish. Until then your account stays unchanged.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_TIME') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_TIME', 'This session is valid for %d more minutes at most.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STATUS_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STATUS_DONE', 'done');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STATUS_OPEN') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STATUS_OPEN', 'open');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP1_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP1_TITLE', 'Step 1: Set up a new sign-in method');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP1_INFO') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP1_INFO', 'Set up an authenticator app or a passkey.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP1_TOTP_REPLACE') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP1_TOTP_REPLACE', 'A new authenticator app replaces your current one only when you finish the recovery.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP1_DONE_TOTP') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP1_DONE_TOTP', 'The new authenticator app is set up. It applies only after you finish.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP1_DONE_PASSKEY') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP1_DONE_PASSKEY', 'New passkeys: %d. They apply only after you finish.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP2_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP2_TITLE', 'Step 2: Save new recovery codes');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP2_INFO') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP2_INFO', 'Create new codes, save them and confirm that you saved them. The new codes replace your old codes only when you finish.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP2_NEEDS_STEP1') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP2_NEEDS_STEP1', 'Finish step 1 first.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP2_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP2_DONE', 'You confirmed that you saved the new codes.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP3_TITLE') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP3_TITLE', 'Step 3: Finish the recovery');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP3_INFO') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP3_INFO', 'Your new authenticator app, your new passkeys and your new codes apply only when you finish. Then your old passkeys, your old authenticator app and your old codes become invalid. All sessions end, including this one. Then you sign in again.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP3_WAIT') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_STEP3_WAIT', 'You can finish only when step 1 and step 2 are done.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_INTRO_SUPPORT') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_INTRO_SUPPORT', 'You started the recovery with the link from support. Support has already blocked your previous ways to sign in. This session is for the recovery only. Set up a new method, save new codes and finish the recovery. The new items apply only once you finish.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSWORD_KEEP') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSWORD_KEEP', 'Your password stays valid because you signed in with it.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSWORD_VOID') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSWORD_VOID', 'Your previous password becomes invalid when you finish, because it was not part of your proof.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSWORD_NEW_INFO') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSWORD_NEW_INFO', 'You can set a new password here. It applies when you finish the recovery. The authenticator app alone does not sign you in: you need a password, a passkey or the sign-in by e-mail for that, depending on what is active in your account.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSWORD_NEW_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSWORD_NEW_DONE', 'Your new password is noted. It applies when you finish the recovery.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSWORD_NEW_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSWORD_NEW_INTRO', 'Set a new password. It only applies when you finish the recovery.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_CANCEL_BUTTON') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_CANCEL_BUTTON', 'Cancel and sign out');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_CANCEL_INFO_SUPPORT') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_CANCEL_INFO_SUPPORT', 'If you cancel before you finish, everything new is discarded and your account stays locked. If finishing failed, part of the new access may already be in force; finish the recovery again instead. The support link works only once, so ask support for a new link then.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_CANCEL_INFO') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_CANCEL_INFO', 'If you cancel or the session expires before you finish, everything new is discarded. Your old passkeys, your old authenticator app and your old codes stay valid. The recovery code you used stays used up. If finishing failed, part of the new access may already be in force; finish the recovery again instead.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_TOTP_NOTE') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_TOTP_NOTE', 'The new app replaces your current authenticator app only when you finish the recovery.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_TOTP_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_TOTP_DONE', 'The new authenticator app is noted. It applies only when you finish the recovery.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSKEY_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_PASSKEY_DONE', 'The new passkey is noted. It applies only when you finish the recovery.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_BLOCKED') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_BLOCKED', 'This action is not possible during the recovery.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_PASSKEY_MAX') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_PASSKEY_MAX', 'During a recovery you can set up 5 passkeys at most.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_CODES_INTRO') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_CODES_INTRO', 'These codes get you into your account if you no longer have your authenticator app or your passkeys. Each code works once. The new codes apply only when you finish the recovery. Keep them safe. They are shown only now.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_STEP1') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_STEP1', 'Set up a new sign-in method first.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_STEP2') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_STEP2', 'Save the new recovery codes first and confirm that you saved them.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_CODES') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_CODES', 'The codes could not be created. Please try again.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_METHOD_OFF') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_METHOD_OFF', 'The sign-in method you set up has been switched off in this shop. Please set up another method.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_WAYS') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_WAYS', 'With this setup you could not sign in or confirm a change afterwards. Please add a passkey as well.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_WAYS_PASSWORD') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_WAYS_PASSWORD', 'With this setup you could not sign in or confirm a change afterwards. Set a new password or add a passkey as well.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_FINISH') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_FINISH', 'The recovery could not be finished. Part of the new access may already be in force. Please finish the recovery again right away.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_RESTART') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_ERROR_RESTART', 'A new way to sign in could not be taken over. Please finish the recovery once more. If it fails again, cancel it and start again. Part of the new access may already be in force.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_EXPIRED') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_EXPIRED', 'The recovery has expired. Please start again. If you did not try to finish it, everything new was discarded and your previous ways to sign in still apply. If finishing failed, part of the new access may already be in force.');
  defined('CUSTOMERS_AUTH_ACCOUNT_WIZARD_DONE') OR define('CUSTOMERS_AUTH_ACCOUNT_WIZARD_DONE', 'The recovery is finished. Please sign in again.');
?>
