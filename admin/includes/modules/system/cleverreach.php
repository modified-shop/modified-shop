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
      $this->properties['button_update'] = '<a class="button btnbox" onclick="this.blur();" href="' . xtc_href_link(FILENAME_CLEVERREACH) . '">' . MODULE_CLEVERREACH_TEXT_CONNECTION . '</a>';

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

      // a move CleverReach refused: the hook and the webhook receiver stay on the group before until a save moves it; without a usable connection the status above says what to do
      if (defined('MODULE_CLEVERREACH_WEBHOOK_GROUP') && MODULE_CLEVERREACH_STATUS == 'true' && $status != 'reconnect' && $status != 'none'
          && MODULE_CLEVERREACH_WEBHOOK_TOKEN != '' && MODULE_CLEVERREACH_WEBHOOK_GROUP != '' && MODULE_CLEVERREACH_GROUP != ''
          && MODULE_CLEVERREACH_WEBHOOK_GROUP != MODULE_CLEVERREACH_GROUP
          )
      {
        $this->description .= '<div class="error_message">' . sprintf(MODULE_CLEVERREACH_TEXT_WEBHOOK_PENDING, (int)MODULE_CLEVERREACH_WEBHOOK_GROUP, encode_htmlspecialchars(MODULE_CLEVERREACH_GROUP)) . '</div>';
      }
    }
  }

  function process($file) {
    // only after the settings form was saved: the webhook follows status and group
    if (!isset($_POST['configuration']) || !defined('MODULE_CLEVERREACH_WEBHOOK_TOKEN')) {
      return;
    }
    // the group of this save, another save may have stored its own meanwhile
    $this->update_webhook((isset($_POST['configuration']['MODULE_CLEVERREACH_GROUP']) && is_string($_POST['configuration']['MODULE_CLEVERREACH_GROUP'])) ? $_POST['configuration']['MODULE_CLEVERREACH_GROUP'] : null);
  }

  function restore() {
    // the restored group may be another one than the group of the hook
    if (defined('MODULE_CLEVERREACH_WEBHOOK_TOKEN')) {
      // the group of this restore, another save may have stored its own meanwhile
      $backup_query = xtc_db_query("SELECT configuration_value
                                      FROM ".TABLE_MODULE_BACKUP."
                                     WHERE configuration_key = 'MODULE_CLEVERREACH_GROUP'");
      $backup = xtc_db_fetch_array($backup_query);
      $this->update_webhook((is_array($backup)) ? $backup['configuration_value'] : null);
    }
  }

  function update_webhook($requested = null) {
    global $messageStack, $LoggingManager;

    // include needed classes
    require_once(DIR_FS_EXTERNAL.'CleverReach/classes/cleverreach_connection.php');

    $cleverreach = new cleverreach_connection();
    try {
      $synced = $cleverreach->sync_webhook(false, $requested);
    } catch (Throwable $e) {
      // no exception object or message, they can hold the API credentials and the answer of CleverReach
      $LoggingManager->log('ERROR', 'CleverReach webhook update failed', array('type' => get_class($e), 'code' => $e->getCode(), 'file' => $e->getFile(), 'line' => $e->getLine()));
      $messageStack->add_session(MODULE_CLEVERREACH_TEXT_API_ERROR, 'warning');
      return;
    }

    if ($cleverreach->hook_kept != '') {
      // saving the settings again moves the hook; a later save that overtook this one reports for itself, the module page names a group still waiting
      if ($cleverreach->superseded == '') {
        $messageStack->add_session(sprintf(MODULE_CLEVERREACH_TEXT_WEBHOOK_MOVE_ERROR, (int)$cleverreach->hook_kept), 'warning');
      }
    } elseif ($synced === true || ($synced === false && $cleverreach->error != 'inactive')) {
      // a module saved as inactive gets its hook when it is activated
      $messageStack->add_session($cleverreach->webhook_text($synced), (($synced === true) ? 'success' : 'warning'));
    }
    if ($cleverreach->superseded != '') {
      $messageStack->add_session(sprintf(MODULE_CLEVERREACH_TEXT_WEBHOOK_SUPERSEDED, encode_htmlspecialchars($cleverreach->superseded)), 'warning');
    }
    if ($cleverreach->account_hook_left === true) {
      $messageStack->add_session(MODULE_CLEVERREACH_TEXT_WEBHOOK_OLD_ACCOUNT, 'warning');
    }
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
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value,  configuration_group_id, sort_order, use_function, date_added) VALUES ('MODULE_CLEVERREACH_CLIENT_ID', '',  '6', '1', '', now())");
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value,  configuration_group_id, sort_order, use_function, date_added) VALUES ('MODULE_CLEVERREACH_SECRET', '',  '6', '1', '', now())");
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value,  configuration_group_id, sort_order, use_function, date_added) VALUES ('MODULE_CLEVERREACH_GROUP', '',  '6', '1', '', now())");
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value,  configuration_group_id, sort_order, use_function, date_added) VALUES ('MODULE_CLEVERREACH_WEBHOOK_VERIFY', '".md5(time() . xtc_rand(0, 99999))."',  '6', '1', '', now())");
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value,  configuration_group_id, sort_order, use_function, date_added) VALUES ('MODULE_CLEVERREACH_WEBHOOK_SECRET', '',  '6', '1', '', now())");
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value,  configuration_group_id, sort_order, use_function, date_added) VALUES ('MODULE_CLEVERREACH_WEBHOOK_TOKEN', '',  '6', '1', '', now())");
    // a request still registering the hook may have stored these after the module was removed
    foreach (array('MODULE_CLEVERREACH_WEBHOOK_GROUP', 'MODULE_CLEVERREACH_WEBHOOK_RENEW', 'MODULE_CLEVERREACH_WEBHOOK_CLIENT') as $key) {
      xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value,  configuration_group_id, sort_order, use_function, date_added) VALUES ('" . $key . "', '',  '6', '1', '', now())
                    ON DUPLICATE KEY UPDATE configuration_value = ''");
    }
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
      'MODULE_CLEVERREACH_CLIENT_ID',
      'MODULE_CLEVERREACH_SECRET',
    );

    return $key;
  }
}
