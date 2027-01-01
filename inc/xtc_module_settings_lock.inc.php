<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2027 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  defined('MODULE_SETTINGS_LOCK_TIMEOUT') or define('MODULE_SETTINGS_LOCK_TIMEOUT', 30);

  // keeps a save, backup and restore of one module apart, on a connection of its own like xtc_customer_lock()
  function xtc_module_settings_lock($module_type, $module_class, $release = false) {
    static $lock_name = '';

    if ($release === true) {
      if ($lock_name != '') {
        xtc_db_query("SELECT RELEASE_LOCK('".xtc_db_input($lock_name)."')", 'module_settings_lock_link');
        xtc_db_close('module_settings_lock_link');
        $lock_name = '';
      }
      return true;
    }

    $module_type = (string)$module_type;
    $module_class = (string)$module_class;
    if ($module_type == '' || $module_class == '' || $lock_name != '') {
      return false;
    }

    // named locks are server wide, the name carries the database of this shop
    $name = 'MODcfg_'.md5(DB_DATABASE.'|'.TABLE_CONFIGURATION.'|'.$module_type.'|'.$module_class);
    if (!is_object(xtc_db_connect(DB_SERVER, DB_SERVER_USERNAME, DB_SERVER_PASSWORD, DB_DATABASE, 'module_settings_lock_link', false))) {
      return false;
    }
    // idle while a long process() runs, a short wait_timeout would drop the lock; MySQL 8 takes only an unsigned value
    xtc_db_query("SET SESSION wait_timeout = GREATEST(@@SESSION.wait_timeout, CAST(28800 AS UNSIGNED))", 'module_settings_lock_link');

    $lock_query = xtc_db_query("SELECT GET_LOCK('".xtc_db_input($name)."', ".max(0, (int)MODULE_SETTINGS_LOCK_TIMEOUT).") AS module_settings_lock", 'module_settings_lock_link');
    $lock = (($lock_query !== false) ? xtc_db_fetch_array($lock_query) : false);
    if (is_array($lock) && isset($lock['module_settings_lock']) && $lock['module_settings_lock'] == '1') {
      $lock_name = $name;
      return true;
    }

    // closing the connection lets go of a lock whose answer got lost
    xtc_db_close('module_settings_lock_link');
    return false;
  }
