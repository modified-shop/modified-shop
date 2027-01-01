<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

define('HEADING_TITLE', 'Customer sign-in');
define('HEADING_SUBTITLE', 'Sign-in methods and mandatory protection');

define('TAB_CUSTOMERS', 'Customers');
define('TAB_ADMINS', 'Admins');
define('TAB_CHECK', 'Check');
define('TAB_DATA', 'Data');

define('TABLE_HEADING_SETTING', 'Setting');
define('TABLE_HEADING_VALUE', 'Value');
define('TABLE_HEADING_INFO', 'Note');
define('TABLE_HEADING_CHECK', 'Check');
define('TABLE_HEADING_RESULT', 'Result');
define('TABLE_HEADING_METHOD', 'Method');
define('TABLE_HEADING_DEPENDENT', 'Accounts that depend on the customer sign-in');
define('TABLE_HEADING_KEY', 'Key');
define('TABLE_HEADING_RETENTION', 'Retention');

define('TEXT_ENABLED', 'On');
define('TEXT_BLOCK_CUSTOMERS', 'Customers');
define('TEXT_BLOCK_ADMINS', 'Admins');
define('TEXT_UNIT_MINUTES', 'minutes');
define('TEXT_UNIT_MONTHS', 'months');
define('TEXT_STATE_OK', 'OK');
define('TEXT_STATE_WARN', 'Note');
define('TEXT_STATE_ERROR', 'Problem');
define('TEXT_SETTING_ON', 'Switched on.');
define('TEXT_SETTING_OFF', 'Switched off.');

define('TEXT_CUSTOMERS_INFO', 'These settings apply to all customer accounts (all customer groups except Admin). Checks count regular accounts only, no guests.');
define('TEXT_ADMINS_INFO', 'These settings apply to accounts of the customer group Admin. Checks count regular accounts only.');

define('TEXT_METHOD_PASSWORD', 'Password');
define('TEXT_METHOD_PASSWORD_INFO', 'Sign-in with e-mail address and password.');
define('TEXT_METHOD_TOTP', 'TOTP');
define('TEXT_METHOD_TOTP_INFO', 'Second factor with an authenticator app.');
define('TEXT_METHOD_PASSKEY', 'Passkeys');
define('TEXT_METHOD_PASSKEY_INFO', 'Sign-in with a passkey. Needs HTTPS and openssl.');
define('TEXT_METHOD_EMAIL_LINK', 'Magic link');
define('TEXT_METHOD_EMAIL_LINK_INFO', 'Sign-in with a link by e-mail. The link confirms an open e-mail address.');
define('TEXT_METHOD_EMAIL_CODE', 'E-mail code');
define('TEXT_METHOD_EMAIL_CODE_INFO', 'Sign-in with a code by e-mail. The code confirms an open e-mail address.');

define('TEXT_LABEL_STRONG_REQUIRED', 'Mandatory protection');
define('TEXT_STRONG_REQUIRED_CUSTOMERS_INFO', 'All customers must also protect their account with TOTP or a passkey. Only possible while TOTP or passkeys are on.');
define('TEXT_STRONG_REQUIRED_ADMINS_INFO', 'All admins must also protect their account with TOTP or a passkey. Only possible while TOTP or passkeys are on.');
define('TEXT_LABEL_STRONG_GROUPS', 'Mandatory groups');
define('TEXT_STRONG_GROUPS_INFO', 'Mandatory protection applies to the ticked customer groups only. The Admin group is not part of this list. Saving removes deleted groups from the list.');
define('TEXT_LABEL_ADMIN_LOCK', 'Lock after inactivity');
define('TEXT_ADMIN_LOCK_INFO', 'After this time without activity the administration locks the session. Allowed: 5 to 60 minutes. The time must be at least 2 seconds below the admin session life (SESSION_LIFE_ADMIN, currently %d seconds).');

define('SUCCESS_SAVED', 'The settings are saved.');
define('ERROR_RANGE', '%s: Enter a whole number from %d to %d.');
define('ERROR_LOCK_SESSION_LIFE', 'Lock after inactivity: %1$d minutes are too long. The lock time must be at least 2 seconds below SESSION_LIFE_ADMIN (%3$d seconds), so %2$d minutes at most.');
define('ERROR_GROUP_UNKNOWN', 'Mandatory groups: at least one customer group is unknown.');
define('ERROR_ADMINS_RIGHT', 'The settings for admin accounts can only be changed by administrators with the right for the admin rights.');
define('TEXT_ADMINS_RIGHT', 'Only administrators with the right for the admin rights can change these settings.');
define('ERROR_SETTING_MISSING', 'Settings are missing in the database: %s. Run the database update of the shop.');
define('ERROR_STRONG_WITHOUT_METHOD', '%s: Mandatory protection needs TOTP or passkeys. Switch one of them on or switch the requirement off.');
define('ERROR_STRONG_UNAVAILABLE', '%s: Mandatory protection needs a method the accounts can set up in this shop. TOTP needs the key of the customer sign-in and the method password. Passkeys need the key, HTTPS with a domain as the address of the shop and openssl. The tab &quot;Check&quot; shows what is missing.');
define('ERROR_RECOVERY_IN_USE', '%s: This change cannot be saved. %d accounts wait for the recovery by the support and set up a new method in it. That needs passkeys at the address of the shop or TOTP together with the password.');
define('ERROR_NO_LOGIN_METHOD', '%s: At least one sign-in method must stay on: password, magic link, e-mail code or passkeys.');
define('ERROR_NO_LOGIN_METHOD_MAIL', '%s: Sending e-mails is switched off (E-Mail Options, &quot;Send E-Mails&quot;). Without password and passkeys no sign-in method would remain, because magic link and e-mail code need the mail.');
define('ERROR_TOTP_IN_USE', '%s: TOTP cannot be switched off. %d accounts have set up TOTP.');
define('ERROR_PASSKEY_IN_USE', '%s: Passkeys cannot be switched off. %d accounts without a password sign in with passkeys.');
define('ERROR_EMAIL_IN_USE', '%s: Magic link and e-mail code cannot both be switched off. %d accounts without a password and without a passkey sign in by e-mail.');
define('ERROR_PASSWORD_IN_USE', '%s: The password cannot be switched off this way. %d accounts would have no way to sign in (no passkey, no usable e-mail sign-in).');
define('ERROR_NO_CONFIRM_WAY', '%s: Without the password and without passkeys an authenticator app could never be removed. Only the password with a code or a passkey confirms a security change. Switch passkeys on or TOTP off.');
define('TEXT_PASSKEY_NOT_COUNTED', 'Passkeys are switched on but do not count here: they need the key of the customer sign-in, HTTPS with a domain as the address of the shop and openssl. The tab &quot;Check&quot; shows what is missing.');
define('ERROR_PASSWORD_TOTP_IN_USE', '%s: The password cannot be switched off this way. %d accounts with TOTP but without a usable passkey could confirm nothing afterwards. The e-mail code is not enough for them.');
define('ERROR_WAYS_IN_USE', '%s: This change cannot be saved. %d accounts would have no way left to sign in or to confirm a change.');
define('TEXT_WAYS_NOT_RECHECKED', 'The number is approximate: it comes from the database only and may be too high. The page checks each account one by one only up to %d accounts.');
define('TEXT_WAYS_RECHECK_FAILED', 'The number is approximate: it comes from the database only and may be too high. The accounts could not be checked one by one.');

define('TEXT_CHECK_MODULE', 'Status');
define('TEXT_MODULE_ON', 'The customer sign-in is switched on.');
define('TEXT_MODULE_OFF', 'The customer sign-in is switched off. The methods apply only once it is switched on.');
define('TEXT_CHECK_HTTPS', 'HTTPS');
define('TEXT_HTTPS_OK', 'HTTPS_SERVER starts with https:// and ENABLE_SSL is on.');
define('TEXT_HTTPS_MISSING', 'HTTPS_SERVER must start with https:// and ENABLE_SSL must be on. Without HTTPS there are no passkeys.');
define('TEXT_CHECK_PASSKEY', 'Passkeys');
define('TEXT_PASSKEY_OK', 'Passkeys are usable for the domain %s.');
define('TEXT_PASSKEY_UNAVAILABLE', 'Passkeys are not usable at this address (HTTPS_SERVER: %s). Reasons:');
define('TEXT_PASSKEY_REASON_STATUS', 'The customer sign-in is switched off.');
define('TEXT_PASSKEY_REASON_OFF', 'Passkeys are switched off for customers and admins.');
define('TEXT_PASSKEY_REASON_HOST', 'HTTPS_SERVER holds no valid domain.');
define('TEXT_PASSKEY_REASON_USER', 'HTTPS_SERVER holds a user name or a password.');
define('TEXT_PASSKEY_REASON_QUERY', 'HTTPS_SERVER holds a query (?) or a fragment (#).');
define('TEXT_PASSKEY_REASON_PATH', 'HTTPS_SERVER holds a path, for example with an SSL proxy. The shop then shares the domain with others, and the passkeys would belong to all of them.');
define('TEXT_PASSKEY_REASON_DOT', 'The domain in HTTPS_SERVER ends with a dot. Enter the domain without a dot at the end.');
define('TEXT_PASSKEY_REASON_IP', 'HTTPS_SERVER holds an IP address. Passkeys need a domain.');
define('TEXT_PASSKEY_REASON_IDN', 'The domain holds umlauts or other special characters, and the PHP extension intl is missing. Without it the domain cannot be checked.');
define('TEXT_PASSKEY_REASON_HTTPS', 'HTTPS_SERVER does not start with https:// or ENABLE_SSL is off.');
define('TEXT_PASSKEY_REASON_OPENSSL', 'The PHP extension openssl is missing.');
define('TEXT_PASSKEY_REASON_KEY', 'The key of the customer sign-in is missing (see &quot;Key&quot;).');
define('TEXT_PASSKEY_REASON_OTHER', 'The server does not provide all functions of openssl that passkeys need, for example disabled functions or no SHA-256.');
define('TEXT_CHECK_OPENSSL', 'openssl');
define('TEXT_CHECK_SODIUM', 'sodium');
define('TEXT_EXTENSION_LOADED', 'The PHP extension is loaded.');
define('TEXT_OPENSSL_MISSING', 'The PHP extension openssl is missing. Without it there is neither TOTP nor passkeys.');
define('TEXT_SODIUM_MISSING', 'The PHP extension sodium is missing. Without it passkeys with an Ed25519 key cannot be checked. All other methods work without it.');
define('TEXT_CHECK_KEY', 'Key');
define('TEXT_KEY_NONE', 'There is no key. TOTP and passkeys are not available.');
define('TEXT_KEY_CONSTANT', 'The key comes from CUSTOMERS_AUTH_SECRET (current version %d).');
define('TEXT_KEY_FILE', 'The key is in the key file of the customer sign-in (current version %d).');
define('TEXT_KEY_LOST', 'The key file is missing, but TOTP secrets are stored. Without the key, passkeys and e-mail codes fail for all accounts too. Preferred: restore includes/external/customers_auth/secret/secret.php from the backup. If there is no backup, create a new key on the "Data" tab. All TOTP setups and the recovery codes of accounts without a passkey are lost then.');
define('TEXT_CHECK_PASSWORD', 'Password values');
define('TEXT_PASSWORD_OK', 'Minimum length at least 15, no required character classes.');
define('TEXT_PASSWORD_DEVIATION', 'Recommended: a minimum length of at least 15 and no required character classes. Current values (recommendation in brackets):');
define('TEXT_CHECK_PASSWORD_HMAC', 'PASSWORD_HMAC');
define('TEXT_PASSWORD_HMAC_SET', 'PASSWORD_HMAC is set.');
define('TEXT_PASSWORD_HMAC_EMPTY', 'PASSWORD_HMAC is empty. Passwords then count up to 72 bytes only.');
define('TEXT_CHECK_EMAIL_VERIFY', 'E-mail verification (ACCOUNT_EMAIL_VERIFY)');
define('TEXT_EMAIL_VERIFY', 'Current value: %s. Magic link and e-mail code also work while the confirmation is open and confirm the address.');
define('TEXT_CHECK_EMAIL_CHANGE_VERIFY', 'Verification when the e-mail address changes (ACCOUNT_EMAIL_CHANGE_VERIFY)');
define('TEXT_CHECK_INFO', 'This page only checks and changes nothing. You set the named values in the configuration of the shop.');

define('TEXT_DATA_ACCOUNTS', 'Regular accounts');
define('TEXT_DATA_PASSWORD', 'Password not removed');
define('TEXT_DATA_TOTP', 'TOTP set up');
define('TEXT_DATA_PASSKEY', 'Accounts with at least one passkey');
define('TEXT_DATA_PASSKEYS_TOTAL', 'Passkeys in total');
define('TEXT_DATA_EMAIL_LINK', 'Magic link not switched off by the account');
define('TEXT_DATA_EMAIL_CODE', 'E-mail code not switched off by the account');
define('TEXT_DATA_INFO', 'Password, magic link and e-mail code count the setting of the accounts. Whether an account can use the method also depends on the switches in the tabs &quot;Customers&quot; and &quot;Admins&quot;, for magic link and e-mail code also on the sending of e-mails.');

define('TEXT_DEPENDENT_PASSWORD_REMOVED', 'Password removed');
define('TEXT_DEPENDENT_TOTP', 'TOTP set up');
define('TEXT_DEPENDENT_RECOVERY', 'Recovery by support open');
define('TEXT_DEPENDENT_PASSKEY', 'Password removed, with passkey');
define('TEXT_DEPENDENT_STRONG_PASSKEY', 'Passkey and password, without TOTP');
define('TEXT_DEPENDENT_ALL', 'Accounts in total that depend on the customer sign-in');
define('TEXT_DEPENDENT_INFO', 'While such accounts exist, the customer sign-in cannot be switched off. An account counts once, even if several rows apply. The row "Passkey and password" counts accounts with a passkey and a password that have no TOTP and are not in support recovery. The passkey makes their sign-in strong; without it the account would fall back to the password. Emergency exit: set MODULE_CUSTOMERS_AUTH_STATUS to false in the database. Then only the password counts.');

define('TEXT_KEY_SOURCE', 'Source');
define('TEXT_KEY_SOURCE_CONSTANT', 'Constant CUSTOMERS_AUTH_SECRET');
define('TEXT_KEY_SOURCE_FILE', 'Key file');
define('TEXT_KEY_SOURCE_NONE', 'No key');
define('TEXT_KEY_VERSION', 'Current version (existing versions)');
define('TEXT_KEY_OUTDATED', 'TOTP secrets with an older key version');
define('TEXT_KEY_ERROR', 'Error');
define('TEXT_KEY_FILE_INFO', 'A new key version re-encrypts all TOTP secrets right away. Old versions stay for decryption. "Re-encrypt secrets" only appears when secrets with an old version are left afterwards, for example after an error.');
define('TEXT_KEY_CONSTANT_INFO', 'The key comes from the constant. You change it by hand there, here you can only re-encrypt.');
define('BUTTON_KEY_NEW_VERSION', 'Add new key version');
define('BUTTON_KEY_REENCRYPT', 'Re-encrypt secrets');
define('SUCCESS_KEY_ADDED', 'Key version %d is added.');
define('SUCCESS_REENCRYPTED', 'Re-encrypted: %d TOTP secrets.');
define('ERROR_REENCRYPT_FAILED', 'Re-encrypting failed for %d TOTP secrets, re-encrypted: %d. The failed secrets stay unchanged.');
define('ERROR_KEY_UNAVAILABLE', 'The key is not available (openssl or key missing).');
define('ERROR_KEY_SOURCE', 'A new key version can only be added when the key is in the key file.');
define('ERROR_KEY_LOCK', 'A key change is already running. Try again in a minute.');
define('ERROR_KEY_ADD', 'The new key version could not be added.');
define('TEXT_KEY_REPLACE_INFO', 'Discard the TOTP setups only if the key file cannot be found any more. The page deletes all stored TOTP secrets and the recovery codes of all accounts without a passkey and then creates a new key file. Passkeys and the recovery codes of accounts with a passkey stay. Accounts with mandatory protection and without a passkey land in the setup mode afterwards. This cannot be undone.');
define('TEXT_KEY_REPLACE_CONFIRM', 'I understand that all TOTP setups and the recovery codes of accounts without a passkey are lost and the customers have to set them up again.');
define('BUTTON_KEY_REPLACE', 'Create new key and discard TOTP setups');
define('TEXT_KEY_REPLACE_CONSTANT', 'The key is meant to come from the constant CUSTOMERS_AUTH_SECRET, but it is empty. Check the constant in the configuration. This page creates no key.');
define('TEXT_KEY_REPLACE_NOT_WRITABLE', 'The folder includes/external/customers_auth/secret/ is not writable for the web server. Check the permissions, then a new key can be created here.');
define('SUCCESS_KEY_REPLACED', 'The new key is created. Discarded TOTP setups: %d. The recovery codes of accounts without a passkey are deleted.');
define('ERROR_KEY_REPLACE_FAILED', 'Discarded TOTP setups: %d. After that the recovery codes of accounts without a passkey could not be deleted or the key file could not be written. Check the permissions of includes/external/customers_auth/secret/ and the error log.');
define('ERROR_KEY_REPLACE_CONFIRM', 'Tick the box to confirm discarding the TOTP setups and the recovery codes.');
define('ERROR_KEY_REPLACE_NOT_LOST', 'The key is not lost. Nothing was changed.');
define('ERROR_KEY_REPLACE_CONSTANT', 'The key is meant to come from the constant CUSTOMERS_AUTH_SECRET. Check the constant. Nothing was changed.');
define('ERROR_KEY_REPLACE_NOT_WRITABLE', 'The folder includes/external/customers_auth/secret/ is not writable. Nothing was changed.');

define('TEXT_LABEL_LOG_MONTHS', 'Retention of the support log');
define('TEXT_LOG_MONTHS_INFO', 'The scheduled task deletes older entries. Allowed: 1 to 120 months. The log holds %d entries right now.');

define('TABLE_HEADING_STATUS', 'Status');
define('TEXT_STATUS_SHORT_ON', 'switched on');
define('TEXT_STATUS_SHORT_OFF', 'switched off');
define('TEXT_STATUS_ON', '<b>The customer sign-in is switched on.</b> The methods and duties of the tabs "Customers" and "Admins" apply, as well as the admin lock after inactivity and the second factor in the repair access. It can only be switched off while no account depends on it ("Data" tab).');
define('TEXT_STATUS_OFF', '<b>The customer sign-in is switched off.</b> Customers and admins sign in with e-mail address and password only. Check the settings and the "Check" tab before you switch it on. If the key is missing, switching on creates it. Switching on ends every session that began without the customer sign-in, yours too. Customers and admins sign in again afterwards.');
define('TEXT_STATUS_RIGHT', 'Only administrators with the right for the admin rights can switch the customer sign-in on and off.');
define('BUTTON_SWITCH_ON', 'Switch on');
define('BUTTON_SWITCH_OFF', 'Switch off');
define('SUCCESS_STATUS_ON', 'The customer sign-in is switched on.');
define('SUCCESS_STATUS_OFF', 'The customer sign-in is switched off.');
define('ERROR_STATUS_RIGHT', 'Only administrators with the right for the admin rights can switch the customer sign-in on and off. Nothing was changed.');
define('ERROR_STATUS_HTTPS', 'The customer sign-in can only be switched on with HTTPS. HTTPS_SERVER must start with https:// and ENABLE_SSL must be on.');
define('ERROR_STATUS_OPENSSL', 'The customer sign-in cannot be switched on without the PHP extension openssl.');
define('ERROR_STATUS_KEY_LOST', 'The customer sign-in cannot be switched on because the key is lost. Restore includes/external/customers_auth/secret/secret.php from the backup or create a new key on the "Data" tab.');
define('ERROR_STATUS_KEY', 'The customer sign-in cannot be switched on without a usable key. The "Check" tab names the reason.');
define('ERROR_STATUS_SETTINGS', 'The stored settings do not allow switching on. Correct them on the tabs "Customers" and "Admins":');
define('ERROR_STATUS_DEPENDENT', 'The customer sign-in cannot be switched off. Accounts that depend on it: %1$d (%2$d without password, %3$d with TOTP, %4$d in support recovery, of these %5$d with passkey and without password; %6$d more with passkey and password).');
define('ERROR_STATUS_READ', 'The dependent accounts could not be read. The customer sign-in stays switched on.');
define('ERROR_STATUS_EMERGENCY', 'Emergency exit: set MODULE_CUSTOMERS_AUTH_STATUS to false in the table configuration. Then only the password counts. Accounts without a password stay locked, accounts with TOTP or passkey lose this protection.');

define('TEXT_KEY_CREATE_INFO', 'There is no key and no stored TOTP secret. Create a key here, otherwise switching on creates it. The page deletes the recovery codes of accounts without a passkey then, because without TOTP they protect nothing any more.');
define('BUTTON_KEY_CREATE', 'Create key');
define('SUCCESS_KEY_CREATED', 'The key is created.');
define('ERROR_KEY_CREATE_BLOCKED', 'A key can only be created here when there is no key and no stored TOTP secret. Nothing was changed.');
define('ERROR_KEY_CREATE_FAILED', 'The key could not be created. Check the permissions of includes/external/customers_auth/secret/ and the error log.');
define('ERROR_KEY_RIGHT', 'Only administrators with the right for the admin rights can create, renew or replace the key. Nothing was changed.');
define('TEXT_KEY_RIGHT', 'Only administrators with the right for the admin rights can create, renew or replace the key.');
