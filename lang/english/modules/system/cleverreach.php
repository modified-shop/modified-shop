<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  define('MODULE_CLEVERREACH_TEXT_TITLE', 'CleverReach - professional E-Mail marketing');
  define('MODULE_CLEVERREACH_TEXT_DESCRIPTION', 'The interface allows a direct connection to your online store. Without manual effort recipient data is automatically imported into your account.<hr noshade>');
  define('MODULE_CLEVERREACH_STATUS_TITLE', 'Enable Module?');
  define('MODULE_CLEVERREACH_STATUS_DESC', 'Activate CleverReach Newslettersystem<br/><b>Attention:</b> You have to <a href="http://www.cleverreach.de/frontend/" target="_blank"><strong><u>register at CleverReach</u></strong></a>.');
  define('MODULE_CLEVERREACH_CLIENT_ID_TITLE', 'CleverReach API Client ID (deprecated)');
  define('MODULE_CLEVERREACH_CLIENT_ID_DESC', 'Only for the deprecated connection. Connect the service with "Connect with CleverReach" instead, the field is gone after that.');
  define('MODULE_CLEVERREACH_SECRET_TITLE', 'CleverReach API Secret (deprecated)');
  define('MODULE_CLEVERREACH_SECRET_DESC', 'Only for the deprecated connection. Connect the service with "Connect with CleverReach" instead, the field is gone after that.');
  define('MODULE_CLEVERREACH_GROUP_TITLE', 'CleverReach Group ID');
  define('MODULE_CLEVERREACH_GROUP_DESC', 'Enter the Group ID for your Newsletter.');


  define('MODULE_CLEVERREACH_TEXT_CONNECTION', 'Connection to CleverReach');
  define('MODULE_CLEVERREACH_TEXT_CONNECT', 'Connect with CleverReach');
  define('MODULE_CLEVERREACH_TEXT_RENEW', 'Test renewal');
  define('MODULE_CLEVERREACH_TEXT_DISCONNECT', 'Disconnect');
  define('MODULE_CLEVERREACH_TEXT_STATUS_OAUTH', 'The shop has been connected through the CleverReach app of modified since %s. The access is valid until %s and is renewed automatically.');
  define('MODULE_CLEVERREACH_TEXT_STATUS_EXPIRED', 'The access to CleverReach has expired and could not be renewed. Newsletter subscriptions and unsubscriptions do not reach CleverReach. Test the renewal, the error log of the shop names the reason. If that does not help, disconnect and connect the service again.');
  define('MODULE_CLEVERREACH_TEXT_STATUS_RECONNECT', 'CleverReach refused to renew the access. Please connect the service again with "Connect with CleverReach".');
  define('MODULE_CLEVERREACH_TEXT_STATUS_LEGACY', 'The shop still uses the deprecated connection with API Client ID and Secret. Please connect the service again with "Connect with CleverReach". After that the shop no longer needs Client ID and Secret. The deprecated connection will be removed in a future version.');
  define('MODULE_CLEVERREACH_TEXT_RESTORE_LEGACY', 'The backup contains the API Client ID and Secret of the deprecated connection. The shop did not restore them, because the reinstalled module no longer has these fields. Please connect the service again with "Connect with CleverReach".');
  define('MODULE_CLEVERREACH_TEXT_STATUS_NONE', 'The shop is not connected to CleverReach.');
  define('MODULE_CLEVERREACH_TEXT_CONNECT_INFO', 'You are sent to CleverReach, where you allow the shop to access your account.');
  define('MODULE_CLEVERREACH_TEXT_CONNECT_HTTPS', 'The connection needs an admin address with https.');
  define('MODULE_CLEVERREACH_TEXT_CONNECTED', 'The shop is now connected to CleverReach.');
  define('MODULE_CLEVERREACH_TEXT_CONNECT_EXPIRED', 'The connection was not made, the request has expired or is invalid. Please start "Connect with CleverReach" again.');
  define('MODULE_CLEVERREACH_TEXT_CONNECT_DENIED', 'The connection was not made, the access was not allowed at CleverReach.');
  define('MODULE_CLEVERREACH_TEXT_CONNECT_ERROR', 'The connection was not made (%s).');
  define('MODULE_CLEVERREACH_TEXT_RENEW_SUCCESS', 'The access was renewed and is now valid until %s.');
  define('MODULE_CLEVERREACH_TEXT_RENEW_ERROR', 'The access could not be renewed (%s).');
  define('MODULE_CLEVERREACH_TEXT_DISCONNECTED', 'The connection to CleverReach was removed.');
  define('MODULE_CLEVERREACH_TEXT_DISCONNECT_ERROR', 'The shop removed the connection, but CleverReach could not be told (%s). If needed, remove the access in your CleverReach account.');
  // plain text without entities, the admin encodes the error it is part of
  define('MODULE_CLEVERREACH_TEXT_DISCONNECT_WEBHOOK', 'the webhook of the shop is still registered at CleverReach, remove it in your CleverReach account');
  define('MODULE_CLEVERREACH_TEXT_API_ERROR', 'The request to CleverReach failed. Please try again later.');
  // plain text without entities, the admin encodes the error it is part of
  define('MODULE_CLEVERREACH_TEXT_REASON_UNREACHABLE', 'CleverReach or the connection service did not answer as expected');
  define('MODULE_CLEVERREACH_TEXT_REASON_REFUSED', 'CleverReach refused the request');
  define('MODULE_CLEVERREACH_TEXT_REASON_NO_REFRESH_TOKEN', 'CleverReach did not issue a refresh token');
  define('MODULE_CLEVERREACH_TEXT_REASON_NOT_CONNECTED', 'the shop is not connected');
  define('MODULE_CLEVERREACH_TEXT_REASON_REMOVED', 'the module was removed in the meantime');
  define('MODULE_CLEVERREACH_TEXT_REASON_BUSY', 'the stored connection was busy, please try again');
  define('MODULE_CLEVERREACH_TEXT_DISCONNECT_CHANGED', 'The connection to CleverReach changed in the meantime (renewal or new connection). The shop did not disconnect the new connection. Disconnect it again if needed or remove the access in your CleverReach account.');
  define('MODULE_CLEVERREACH_TEXT_REMOVE_CHANGED', 'The connection to CleverReach changed in the meantime (renewal or new connection). The module therefore stays installed. Remove it again if needed.');
  define('MODULE_CLEVERREACH_TEXT_REMOVE_BUSY', 'The stored connection was busy. The module therefore stays installed. Please remove it again.');
  define('MODULE_CLEVERREACH_TEXT_WEBHOOK_MOVE_ERROR', 'The webhook could not be moved to the new group at CleverReach and still applies to group %s. The new group ID stays saved. Please save the settings again later and the shop moves the webhook.');
  define('MODULE_CLEVERREACH_TEXT_WEBHOOK_PENDING', 'The webhook still applies to group %s while group %s is set. Please save the settings again and the shop moves the webhook.');
  define('MODULE_CLEVERREACH_TEXT_WEBHOOK_SUPERSEDED', 'While this save ran, another save changed the group ID to %s. That group stays set.');
  define('MODULE_CLEVERREACH_TEXT_WEBHOOK_CLEAR_ERROR', 'The webhook could not be removed at CleverReach and still applies to group %s. Please save the settings again later and the shop removes the webhook.');
  define('MODULE_CLEVERREACH_TEXT_WEBHOOK_PENDING_REMOVAL', 'The webhook still applies to group %s while no group is set. Please save the settings again and the shop removes the webhook.');
  define('MODULE_CLEVERREACH_TEXT_WEBHOOK_PENDING_ACCOUNT', 'The webhook still belongs to API client ID %s while API client ID %s is set. Please check API client ID, API secret and group ID and save the settings again, then the shop registers the webhook for the client ID set.');
  define('MODULE_CLEVERREACH_TEXT_WEBHOOK_SUPERSEDED_CLEARED', 'While this save ran, another save cleared the group ID. The group ID stays empty.');
  define('MODULE_CLEVERREACH_TEXT_WEBHOOK_INSTALLED', 'The webhook is registered at CleverReach. The shop now takes over unsubscriptions made at CleverReach automatically.');
  define('MODULE_CLEVERREACH_TEXT_WEBHOOK_INSTALL_ERROR', 'The webhook could not be registered at CleverReach (%s). Without it the shop does not learn of unsubscriptions made at CleverReach. For this, CleverReach has to reach the shop publicly over https. Save the module settings again later and the shop tries once more.');
  define('MODULE_CLEVERREACH_TEXT_WEBHOOK_NO_GROUP', 'No group is set, so no webhook is registered yet. The shop registers it as soon as you save the group ID in the module settings.');
  define('MODULE_CLEVERREACH_TEXT_WEBHOOK_OLD_ACCOUNT', 'The shop could not remove its webhook from the previous CleverReach account. As the API Client ID and Secret are replaced, it does not try again. Please remove the webhook there yourself.');
  define('MODULE_CLEVERREACH_TEXT_WEBHOOK_INACTIVE', 'The module is not active, so no webhook is registered yet. The shop registers it as soon as you activate the module in the module settings.');
