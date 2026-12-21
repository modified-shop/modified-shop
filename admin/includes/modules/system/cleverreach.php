<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

defined( '_VALID_XTC' ) or die( 'Direct Access to this location is not allowed.' );

// include needed functions
class cleverreach {

  var $code;
  var $title;
  var $description;
  var $sort_order;
  var $enabled;
  var $_check;
  var $properties;

  function __construct() {
    $this->code = 'cleverreach';
    $this->title = MODULE_CLEVERREACH_TEXT_TITLE;
    $this->description = MODULE_CLEVERREACH_TEXT_DESCRIPTION;
    $this->sort_order = defined('MODULE_CLEVERREACH_SORT_ORDER') ? MODULE_CLEVERREACH_SORT_ORDER : '';
    $this->enabled = ((defined('MODULE_CLEVERREACH_STATUS') && MODULE_CLEVERREACH_STATUS == 'true') ? true : false);

    if (defined('MODULE_CLEVERREACH_WEBHOOK_TOKEN')) {
      $this->properties['button_update'] = '<a class="button btnbox" onclick="this.blur();" href="' . xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . 'system&module=' . $this->code . '&action=custom') . '">' . ((MODULE_CLEVERREACH_WEBHOOK_TOKEN == '') ? 'Webhook installieren' : 'Webhook deinstallieren') . '</a>';
      $this->properties['button_update'] .= '<a class="button btnbox" onclick="this.blur();" href="' . xtc_href_link(FILENAME_CLEVERREACH) . '">' . MODULE_CLEVERREACH_TEXT_CONNECTION . '</a>';

      // include needed classes
      require_once(DIR_FS_EXTERNAL.'CleverReach/classes/cleverreach_connection.php');

      $cleverreach = new cleverreach_connection();
      $status = $cleverreach->status();
      if ($status != 'oauth') {
        $status_text = array(
          'expired' => MODULE_CLEVERREACH_TEXT_STATUS_EXPIRED,
          'reconnect' => MODULE_CLEVERREACH_TEXT_STATUS_RECONNECT,
          'legacy' => MODULE_CLEVERREACH_TEXT_STATUS_LEGACY,
          'none' => MODULE_CLEVERREACH_TEXT_STATUS_NONE,
        );
        $this->description .= '<div class="' . (($status == 'none') ? 'info_message' : 'error_message') . '">' . $status_text[$status] . '</div>';
      }
    }
  }

  function custom() {
    global $messageStack, $LoggingManager;
    
    // include needed classes
    require_once(DIR_FS_EXTERNAL.'CleverReach/classes/cleverreach_connection.php');

    try {
      $cleverreach = new cleverreach_connection();
      $apiManager = $cleverreach->api();
  
      if ($apiManager !== null) {
        if (MODULE_CLEVERREACH_WEBHOOK_TOKEN == '') {
          $url = xtc_catalog_href_link('callback/cleverreach/webhook.php', '', 'SSL', false);    
          $data = $apiManager->registerWebhook($url, 'receiver', MODULE_CLEVERREACH_GROUP, MODULE_CLEVERREACH_WEBHOOK_VERIFY);
     
          if (isset($data['success'])) {
            xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                             SET configuration_value = '".xtc_db_input($data['call_token'])."'
                           WHERE configuration_key = 'MODULE_CLEVERREACH_WEBHOOK_TOKEN'");
          
            xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                             SET configuration_value = '".xtc_db_input($data['secret'])."'
                           WHERE configuration_key = 'MODULE_CLEVERREACH_WEBHOOK_SECRET'");        
          } else {
            // the answer of CleverReach can carry the address and the API credentials, only its status is logged
            $LoggingManager->log('ERROR', 'CleverReach webhook setup refused', array('status' => ((isset($data['error']['code'])) ? (int)$data['error']['code'] : 0)));
            $messageStack->add_session(MODULE_CLEVERREACH_TEXT_API_ERROR);
          }
        } elseif ($cleverreach->remove_webhook() === true) {
          xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                           SET configuration_value = ''
                         WHERE configuration_key = 'MODULE_CLEVERREACH_WEBHOOK_TOKEN'");
        
          xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                           SET configuration_value = ''
                         WHERE configuration_key = 'MODULE_CLEVERREACH_WEBHOOK_SECRET'");        
        } else {
          // the hook may still be registered, so the settings stay
          $messageStack->add_session(MODULE_CLEVERREACH_TEXT_WEBHOOK_REMOVE_ERROR);
        }  
      } else {
        $messageStack->add_session(MODULE_CLEVERREACH_TEXT_STATUS_NONE . (($cleverreach->error != '') ? ' (' . encode_htmlspecialchars($cleverreach->error_text()) . ')' : ''));
      }
    } catch (Throwable $e) {
      // no exception object or message, they can hold the API credentials and the answer of CleverReach
      $LoggingManager->log('ERROR', 'CleverReach webhook setup failed', array('type' => get_class($e), 'code' => $e->getCode(), 'file' => $e->getFile(), 'line' => $e->getLine()));
      $messageStack->add_session(MODULE_CLEVERREACH_TEXT_API_ERROR);
    }
  }
  
  function process($file) {

  }

  function display() {
    return array('text' => '<br /><div align="center">' . xtc_button(BUTTON_SAVE) .
                           xtc_button_link(BUTTON_CANCEL, xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $_GET['set'] . '&module=cleverreach')) . "</div>");
  }

  function check() {
    if (!isset($this->_check)) {
      if (defined('MODULE_CLEVERREACH_STATUS')) {
        $this->_check = true;
      } else {
        $check_query = xtc_db_query("SELECT configuration_value 
                                       FROM " . TABLE_CONFIGURATION . " 
                                      WHERE configuration_key = 'MODULE_CLEVERREACH_STATUS'");
        $this->_check = xtc_db_num_rows($check_query);
      }
    }
    return $this->_check;
  }
    
  function install() {
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value,  configuration_group_id, sort_order, set_function, date_added) VALUES ('MODULE_CLEVERREACH_STATUS', 'false',  '6', '1', 'xtc_cfg_select_option(array(\'true\', \'false\'), ', now())");
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value,  configuration_group_id, sort_order, use_function, date_added) VALUES ('MODULE_CLEVERREACH_GROUP', '',  '6', '1', '', now())");
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value,  configuration_group_id, sort_order, use_function, date_added) VALUES ('MODULE_CLEVERREACH_WEBHOOK_VERIFY', '".md5(time() . xtc_rand(0, 99999))."',  '6', '1', '', now())");
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value,  configuration_group_id, sort_order, use_function, date_added) VALUES ('MODULE_CLEVERREACH_WEBHOOK_SECRET', '',  '6', '1', '', now())");
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value,  configuration_group_id, sort_order, use_function, date_added) VALUES ('MODULE_CLEVERREACH_WEBHOOK_TOKEN', '',  '6', '1', '', now())");
  }

  function remove() {
    global $messageStack;

    // include needed classes
    require_once(DIR_FS_EXTERNAL.'CleverReach/classes/cleverreach_connection.php');

    // the app connection ends with the module, CleverReach would keep it otherwise
    $cleverreach = new cleverreach_connection();
    if ($cleverreach->disconnect() !== true) {
      if ($cleverreach->changed === true) {
        // a renewal or a new connection made meanwhile stays, and so does the module that holds it
        $messageStack->add_session(MODULE_CLEVERREACH_TEXT_REMOVE_CHANGED, 'warning');
        return;
      }
      $messageStack->add_session(sprintf(MODULE_CLEVERREACH_TEXT_DISCONNECT_ERROR, encode_htmlspecialchars($cleverreach->error_text())), 'warning');
    }

    // a connection saved after the disconnect stays, and so does the module
    if ($cleverreach->remove_settings() !== true) {
      $messageStack->add_session((($cleverreach->changed === true) ? MODULE_CLEVERREACH_TEXT_REMOVE_CHANGED : MODULE_CLEVERREACH_TEXT_REMOVE_BUSY), 'warning');
    }
  }

  function keys() {
    $key = array(
      'MODULE_CLEVERREACH_STATUS',
      'MODULE_CLEVERREACH_GROUP',
    );

    // deprecated: only a connection made before the app still has client ID and secret, connecting over the app clears both
    if (defined('MODULE_CLEVERREACH_CLIENT_ID') && defined('MODULE_CLEVERREACH_SECRET') && $this->legacy_keys() === true) {
      $key[] = 'MODULE_CLEVERREACH_CLIENT_ID';
      $key[] = 'MODULE_CLEVERREACH_SECRET';
    } elseif (!defined('MODULE_CLEVERREACH_CLIENT_ID') && !defined('MODULE_CLEVERREACH_SECRET') && $this->action() == 'backupconfirm') {
      $this->backup_legacy_empty();
    }

    return $key;
  }

  function action() {
    return ((isset($_GET['action']) && is_string($_GET['action'])) ? $_GET['action'] : '');
  }

  function legacy_keys() {
    // a restore keeps a connection made over the app, and both fields with it
    if ($this->action() == 'restoreconfirm') {
      return ($this->app_connected() === false);
    }
    // a backup takes both even when empty, so each backup records their state
    return (MODULE_CLEVERREACH_CLIENT_ID != '' || MODULE_CLEVERREACH_SECRET != '' || $this->action() == 'backupconfirm');
  }

  // a module installed without the two rows: its backup records both empty, as with empty rows, so an older backup of them is no longer the latest
  function backup_legacy_empty() {
    xtc_db_query("INSERT INTO ".TABLE_MODULE_BACKUP." (configuration_key, configuration_value, last_modified)
                       VALUES ('MODULE_CLEVERREACH_CLIENT_ID', '', NOW()),
                              ('MODULE_CLEVERREACH_SECRET', '', NOW())
                  ON DUPLICATE KEY UPDATE configuration_value = '', last_modified = NOW()");
  }

  function app_connected() {
    require_once(DIR_FS_EXTERNAL.'CleverReach/classes/cleverreach_connection.php');

    $cleverreach = new cleverreach_connection();
    $token = $cleverreach->token();
    return ($token['access_token'] != '' || $token['refresh_token'] != '');
  }

  function restore() {
    global $messageStack;

    // where both rows exist the keys took them, a newer installation has none and the restore creates none
    if (defined('MODULE_CLEVERREACH_CLIENT_ID') || defined('MODULE_CLEVERREACH_SECRET') || $this->app_connected() === true) {
      return;
    }
    $backup_query = xtc_db_query("SELECT configuration_key
                                    FROM ".TABLE_MODULE_BACKUP."
                                   WHERE configuration_key IN ('MODULE_CLEVERREACH_CLIENT_ID', 'MODULE_CLEVERREACH_SECRET')
                                     AND configuration_value != ''");
    if (xtc_db_num_rows($backup_query) > 0) {
      $messageStack->add_session(MODULE_CLEVERREACH_TEXT_RESTORE_LEGACY, 'warning');
    }
  }
}
