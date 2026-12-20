<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  define('MODULE_ADMIN_GATE_TEXT_TITLE', 'Admin password prompt');
  define('MODULE_ADMIN_GATE_TEXT_DESCRIPTION', 'Asks for a user name and a password after the login, before the admin area opens. A user applies to every admin account or to selected ones only. You manage the users under Configuration &gt; Admin password prompt. The prompt also protects the file manager and the database backup.<br /><br />Status and users are kept in files, not in the database. Every user is a file of its own in <i>%2$s</i>.<br /><br />Changes to the module need the admin right <i>admingate</i> and your login password. Installing grants the right to the main admin with the customer ID 1 and to the installing admin.<br /><br />No access any more? Delete the files in <i>%2$s</i> via FTP. Without users the prompt is off.');

  define('MODULE_ADMIN_GATE_STATUS_TITLE', 'Enable the password prompt?');
  define('MODULE_ADMIN_GATE_STATUS_DESC', 'Without the prompt the normal login is enough. Enabling it needs at least one user that applies to your account.');
  define('MODULE_ADMIN_GATE_USERS_TITLE', 'Users');
  define('MODULE_ADMIN_GATE_USER_TITLE', 'User name');
  define('MODULE_ADMIN_GATE_USER_DESC', '3 to 32 characters: a-z, 0-9, dot, hyphen, underscore, starting with a-z or 0-9.');
  define('MODULE_ADMIN_GATE_NEW_TITLE', 'Password');
  define('MODULE_ADMIN_GATE_NEW_DESC', 'At least %d characters, at most 72 bytes.');
  define('MODULE_ADMIN_GATE_NEW_KEEP_DESC', 'Leave empty to keep the password. A new password ends the sessions this user released.');
  define('MODULE_ADMIN_GATE_REPEAT_TITLE', 'Repeat the password');
  define('MODULE_ADMIN_GATE_SCOPE_TITLE', 'Applies to');
  define('MODULE_ADMIN_GATE_SCOPE_DESC', 'A user for every admin account releases every admin. A user for selected accounts releases only these. The users for every account apply as well. Taking an account away from a user makes its sessions ask again at the next request.');
  define('MODULE_ADMIN_GATE_SCOPE_OPTION_ALL', 'Every admin account');
  define('MODULE_ADMIN_GATE_SCOPE_OPTION_ACCOUNTS', 'Only these admin accounts:');
  define('MODULE_ADMIN_GATE_SCOPE_ALL', 'every admin account');
  define('MODULE_ADMIN_GATE_SCOPE_NONE', 'no account');
  define('MODULE_ADMIN_GATE_CONFIRM_TITLE', 'Confirm');
  define('MODULE_ADMIN_GATE_CONFIRM_DESC', 'Your login password. Required for every change, also to switch the prompt off and to remove the module.');

  define('MODULE_ADMIN_GATE_HEADING_USER', 'User');
  define('MODULE_ADMIN_GATE_HEADING_SCOPE', 'Applies to');
  define('MODULE_ADMIN_GATE_HEADING_STATE', 'State');
  define('MODULE_ADMIN_GATE_HEADING_ACTION', 'Action');
  define('MODULE_ADMIN_GATE_TEXT_ACCOUNT_GONE', 'ID %d: no longer an admin account');
  define('MODULE_ADMIN_GATE_TEXT_CREATED', 'Created on:');
  define('MODULE_ADMIN_GATE_TEXT_CHANGED', 'Changed on:');
  define('MODULE_ADMIN_GATE_TEXT_PAGE_NO_USERS', 'No user yet.');
  define('MODULE_ADMIN_GATE_TEXT_PAGE_NOT_INSTALLED', 'The module is not installed. Install it under <a href="%s"><u>Modules &gt; System modules</u></a>.');
  define('MODULE_ADMIN_GATE_TEXT_BUTTON_CONFIG', 'Configuration');
  define('MODULE_ADMIN_GATE_TEXT_USERS_SAVED', 'The users of the admin password prompt are saved.');
  define('MODULE_ADMIN_GATE_TEXT_INFO_HEADING_NEW', 'New user');
  define('MODULE_ADMIN_GATE_TEXT_INFO_HEADING_EDIT', 'Edit user');
  define('MODULE_ADMIN_GATE_TEXT_INFO_HEADING_DELETE', 'Delete user');
  define('MODULE_ADMIN_GATE_TEXT_INFO_DELETE_INTRO', 'Do you really want to delete this user? Sessions it released ask again afterwards.');

  define('MODULE_ADMIN_GATE_TEXT_USER_NO_HEADER', 'without the first line &lt;?php exit; ?&gt;, the module adds it at the next login');
  define('MODULE_ADMIN_GATE_TEXT_USER_BAD_NAME', 'invalid file name, cannot log in. Allowed are 3 to 32 characters: a-z, 0-9, dot, hyphen, underscore, starting with a-z or 0-9.');
  define('MODULE_ADMIN_GATE_TEXT_USER_BAD_HASH', 'no valid password hash, cannot log in');

  define('MODULE_ADMIN_GATE_TEXT_STATE_ON_NO_USERS', 'The prompt is switched on but does not run: there is no user.');
  define('MODULE_ADMIN_GATE_TEXT_STATE_USERS', 'Users who can log in: %1$d, of these for your account: %2$d.');
  define('MODULE_ADMIN_GATE_TEXT_STATE_NO_USERS', 'No valid user yet. Add one before you enable the prompt.');
  define('MODULE_ADMIN_GATE_TEXT_STATE_INVALID', 'The file %s is invalid. The prompt locks the admin area until you delete the file via FTP. Then install the module again.');
  define('MODULE_ADMIN_GATE_TEXT_STATE_NO_HOOK', 'The prompt does not run: the file includes/extra/modules/set_language_sessions/admin_gate.php is missing.');
  define('MODULE_ADMIN_GATE_TEXT_STATE_NO_RIGHT', 'Your account lacks the admin right <i>%s</i>. Without it you can neither change nor remove the module. An admin grants it under Customers &gt; Admin rights.');
  define('MODULE_ADMIN_GATE_TEXT_STATE_RIGHT_GONE', 'The admin right <i>%s</i> is missing in the database, for example after restoring an older backup. The admin with customer ID 1 restores it: open Edit and save. The Configuration button then shows again.');
  define('MODULE_ADMIN_GATE_TEXT_STATE_NO_RESTORE', 'The database restore does not check the release: the file admin/includes/extra/backup_restore/admin_gate.php is missing.');
  define('MODULE_ADMIN_GATE_TEXT_REMOVE_INFO', 'Removing deletes the settings file, every user and the admin right <i>admingate</i> and switches the prompt off.');

  define('MODULE_ADMIN_GATE_TEXT_SAVED', 'The settings of the admin password prompt are saved.');
  define('MODULE_ADMIN_GATE_TEXT_SAVED_RELEASED', 'Your session stays released. Other sessions and every new login ask for user name and password.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_TOKEN', 'The form has expired. Reload the page and try again. Nothing was changed.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_CONFIRM', 'The login password is wrong. Nothing was changed.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_RIGHT', 'Your account lacks the admin right <i>%s</i>. Nothing was changed.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_BLOCKED', 'Too many failed attempts. Try again in %d minutes. Nothing was changed.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_USER_NAME', 'The user name is invalid. Allowed are 3 to 32 characters: a-z, 0-9, dot, hyphen, underscore, starting with a-z or 0-9. Nothing was changed.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_USER_EXISTS', 'This user exists already. Select it in the list to edit it. Nothing was changed.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_USER_GONE', 'This user does not exist any more. Nothing was changed.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_SHORT', 'The password needs at least %d characters. Nothing was changed.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_LONG', 'The password may be at most 72 bytes long. Nothing was changed.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_REPEAT', 'The two passwords do not match. Nothing was changed.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_NO_USER', 'A switched on prompt needs at least one valid user that applies to your account. Otherwise you lock yourself out at the next login. Nothing was changed.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_NO_ACCOUNT', 'Select at least one admin account or &quot;Every admin account&quot;. Nothing was changed.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_WRITE', 'The file %s cannot be written.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_DELETE', 'The file %s cannot be deleted. Check the permissions of the directory.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_DIR', 'PHP cannot write to the directory %s. Set its permissions via FTP, 755 or 777 depending on the server.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_ACCESS', 'PHP cannot read or write %s. Set its permissions via FTP.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_ATTEMPTS', 'PHP cannot read or write the file %s, or it is damaged. Set its permissions via FTP or delete the file.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_DATABASE', 'The database reported an error, your account cannot be checked. Try again later.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_ADD_RIGHT', 'The database did not add the admin right <i>%s</i>, so nothing was saved. Try again.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_DROP_RIGHT', 'The module is removed, but the database did not delete the admin right <i>%s</i>. Install the module again, then remove it once more.');
  define('MODULE_ADMIN_GATE_TEXT_ERROR_PHP', 'The module needs PHP 5.6 or newer.');

  define('MODULE_ADMIN_GATE_TEXT_PROMPT_TITLE', 'Admin');
  define('MODULE_ADMIN_GATE_TEXT_PROMPT_USER', 'User name');
  define('MODULE_ADMIN_GATE_TEXT_PROMPT_PASSWORD', 'Password');
  define('MODULE_ADMIN_GATE_TEXT_PROMPT_SUBMIT', 'Continue');
  define('MODULE_ADMIN_GATE_TEXT_PROMPT_CANCEL', 'Cancel');
  define('MODULE_ADMIN_GATE_TEXT_PROMPT_ERROR', 'Wrong user name or password.');
  define('MODULE_ADMIN_GATE_TEXT_PROMPT_LOCKED', 'The settings of the admin password prompt are invalid. Delete the file %s via FTP, the prompt is off afterwards.');
  define('MODULE_ADMIN_GATE_TEXT_PROMPT_NO_USER', 'There is no valid user in %s. Add one via FTP or delete the files there, without users the prompt is off.');
  define('MODULE_ADMIN_GATE_TEXT_PROMPT_BLOCKED', 'Too many failed attempts. The prompt is locked for your account for another %d minutes, your session has ended.');
