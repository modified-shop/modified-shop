<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

define('HEADING_TITLE', 'Account recovery');
define('HEADING_SUBTITLE', 'Release by support after verified proof');

define('WARNING_MAIL_OFF', 'Sending e-mails is switched off. Without e-mail the customer gets no link, so a release is not possible.');
define('WARNING_AUTH_OFF', 'The customer sign-in is switched off. The recovery link only works while it is switched on, so a release is not possible.');

define('TABLE_HEADING_SEARCH', 'Find account');
define('TEXT_SEARCH_LABEL', 'Customer ID or e-mail address');
define('TEXT_SEARCH_INFO', 'The search finds regular accounts only, no guests. If the address differs in the verification process, change it in the customer management first. That discards open requests.');
define('BUTTON_SUPPORT_SEARCH', 'Search');
define('TEXT_NOT_FOUND', 'There is no regular account for this input.');

define('TABLE_HEADING_PROCESS', 'Verification process');
define('TEXT_PROCESS_INFO', 'Template for the verification process: suitable and unsuitable proofs, four-eyes principle, documentation.');
define('TEXT_PROCESS_SHOW', 'Show template');

define('TABLE_HEADING_ACCOUNT', 'Account');
define('TEXT_LABEL_CUSTOMER', 'Customer');
define('TEXT_LABEL_EMAIL', 'E-mail address');
define('TEXT_LABEL_GROUP', 'Customer group');
define('TEXT_LABEL_STATE', 'State');
define('TEXT_STATE_OPEN', 'Normal');
define('TEXT_STATE_LOCKED', 'Locked, recovery by support is open');
define('TEXT_LABEL_PASSWORD', 'Password');
define('TEXT_PASSWORD_SET', 'Set');
define('TEXT_PASSWORD_REMOVED', 'Removed');
define('TEXT_LABEL_PASSKEYS', 'Passkeys');
define('TEXT_LABEL_TOTP', 'Authenticator app');
define('TEXT_LABEL_CODES', 'Recovery codes (unused)');
define('TEXT_LABEL_LINK', 'Support link');
define('TEXT_LINK_VALID', 'Valid until %s');
define('TEXT_LINK_NONE', 'No valid link (used, expired, replaced or sent to an earlier address)');
define('TEXT_YES', 'Yes');
define('TEXT_NO', 'No');
define('TEXT_ADMIN_ACCOUNT', 'Admin account');

define('TABLE_HEADING_RELEASE', 'Release the recovery');
define('TEXT_RELEASE_INFO', 'The release locks the account at once. All sessions end. Password, passkeys, authenticator app and recovery codes are removed. The customer gets a link to the address of the account, valid for one hour, and sets up a new method with it. After opening the link the customer has 30 minutes for that.');
define('TEXT_LABEL_TARGET', 'Target address');
define('TEXT_LABEL_REASON', 'Reason');
define('TEXT_REASON_INFO', 'Required, at least %d and at most %d characters. Name the proof you checked and who checked it. The reason is part of the log.');
define('TEXT_LABEL_CONFIRM', 'Confirmation');
define('TEXT_CONFIRM_ADDRESS', 'The address is confirmed in the verification process.');
define('BUTTON_SUPPORT_RELEASE', 'Release the recovery');
define('TEXT_RESEND_INFO', 'The account is locked. A new link replaces the current one, the old link becomes invalid. A recovery the customer started with the old link ends. So ask the customer first whether they stopped it. This needs a new reason too.');
define('BUTTON_SUPPORT_RESEND', 'Send new link');

define('TEXT_DENIED_MAIN', 'The account of the main admin (ID 1) cannot be released.');
define('TEXT_DENIED_ADMIN', 'Only the main admin (ID 1) may release admin accounts.');
define('TEXT_DENIED_GENERIC', 'You may not release this account.');
define('TEXT_NO_RECOVERY_METHOD', 'The settings of the customer sign-in allow no recovery for this kind of account. With the link the customer sets up a new method. That needs passkeys at the address of the shop or the authenticator app (TOTP) together with the password. Switch one of them on at the page &quot;Customer sign-in&quot;.');

define('SUCCESS_RELEASED', 'The account is locked. The recovery link went to %s.');
define('SUCCESS_RESENT', 'The new link went to %s. The previous link is invalid.');
define('ERROR_REASON', 'The reason needs at least %d characters.');
define('ERROR_REASON_LONG', 'The reason may have at most %d characters.');
define('ERROR_CONFIRM', 'Confirm that the address is confirmed in the verification process.');
define('ERROR_DENIED', 'You may not release this account.');
define('ERROR_CUSTOMER', 'There is no regular account with an e-mail address for this ID.');
define('ERROR_STATE_LOCKED', 'The account is locked already. Send a new link.');
define('ERROR_STATE_OPEN', 'The account is not locked. Release it first.');
define('ERROR_STATE_WRITE', 'The account could not be locked. Nothing was changed on the account.');
define('ERROR_MAIL_OFF', 'Sending e-mails is switched off. Nothing was changed.');
define('ERROR_AUTH_OFF', 'The customer sign-in is switched off. Nothing was changed.');
define('ERROR_METHOD', 'The settings of the customer sign-in allow no recovery for this account. Nothing was changed.');
define('ERROR_MAIL_TEXTS', 'The e-mail texts or templates are missing for the language of the customer. Nothing was changed.');
define('ERROR_LOG', 'The log entry could not be written. Nothing was changed on the account.');
define('ERROR_SUPPORT_MAIL', 'The account is locked, but the e-mail could not be sent. The link was discarded. Check the e-mail setup and send a new link.');
define('ERROR_STORE', 'The account is locked, but the link could not be stored. Send a new link.');
define('ERROR_HARDEN', 'The account is locked, but not every earlier access of the customer could be removed. Send a new link. That repeats the removal.');
define('ERROR_SESSION', 'The account is locked, but the sessions of the customer could not be ended. No new link went out. Send a new link.');
define('ERROR_BUSY', 'The account is being changed right now. Nothing was changed, try again in a moment.');
define('ERROR_EXCEPTION', 'The action stopped with an error and the state of the account cannot be read. Check the account. If it is locked, send a new link.');
define('ERROR_EXCEPTION_LOCKED', 'The action stopped with an error. The account is locked. Send a new link.');
define('ERROR_EXCEPTION_OPEN', 'The action stopped with an error. The account is not locked. Nothing was changed on the account.');
define('ERROR_READ', 'The data of the account could not be read. Nothing was changed. Check the database and reload the page.');
define('ERROR_LOG_READ', 'The log of the account could not be read. The list shown is incomplete or empty.');

define('TEXT_LOG_EMPTY', 'There are no entries for this account.');
define('TEXT_LOG_LIMIT', 'The list shows only the newest %d entries. Older entries stay in the database until the end of the retention period.');
define('TABLE_HEADING_TIME', 'Time');
define('TABLE_HEADING_ACTION', 'Action');
define('TABLE_HEADING_ADMIN', 'Staff member');
define('TABLE_HEADING_REASON', 'Reason');
define('TABLE_HEADING_TARGET', 'Target address');
define('TEXT_ACTION_RELEASE', 'Release');
define('TEXT_ACTION_LINK_RESENT', 'New link');
define('TEXT_ACTION_COMPLETED', 'Completed');
define('TEXT_ACTION_EXPIRED', 'Link expired');
define('TEXT_ADMIN_SYSTEM', 'System');
