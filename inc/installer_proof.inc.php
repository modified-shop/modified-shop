<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // the installer has a session storage of its own: what the shop confirmed for it is kept in the configuration,
  // under the session ID that the browser sends to both; it counts once and only for a short time
  function installer_proof_key($action, $session_id) {
    return 'INSTALLER_PROOF_'.substr(hash('sha256', $action.'|'.$session_id), 0, 32);
  }


  // in the shop, with its session; false if the proof could not be stored
  function installer_proof_set($action, $value = '') {
    $key = installer_proof_key($action, xtc_session_id());

    xtc_db_query("DELETE FROM ".TABLE_CONFIGURATION."
                        WHERE configuration_key = '".$key."'
                           OR (configuration_key LIKE 'INSTALLER\\_PROOF\\_%'
                               AND date_added < UTC_TIMESTAMP() - INTERVAL 5 MINUTE)");
    return (xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION." (configuration_key, configuration_value, configuration_group_id, sort_order, date_added)
                               VALUES ('".$key."', '".xtc_db_input($value)."', 6, 0, UTC_TIMESTAMP())") !== false);
  }


  // in the installer: the value, or false; $lifetime in seconds
  function installer_proof_take($action, $lifetime) {
    $name = xtc_session_name();
    if (!isset($_COOKIE[$name]) || !is_string($_COOKIE[$name]) || $_COOKIE[$name] == '') {
      return false;
    }

    $valid = "date_added >= UTC_TIMESTAMP() - INTERVAL ".(int)$lifetime." SECOND";
    $proof_query = xtc_db_query("SELECT configuration_id,
                                        configuration_value
                                   FROM ".TABLE_CONFIGURATION."
                                  WHERE configuration_key = '".installer_proof_key($action, $_COOKIE[$name])."'
                                    AND ".$valid);
    if (xtc_db_num_rows($proof_query) < 1) {
      return false;
    }
    $proof = xtc_db_fetch_array($proof_query);

    // only the request that removes this very row may use it: it may be used, replaced or too old by now
    xtc_db_query("DELETE FROM ".TABLE_CONFIGURATION."
                        WHERE configuration_id = '".(int)$proof['configuration_id']."'
                          AND ".$valid);
    return ((xtc_db_affected_rows() > 0) ? $proof['configuration_value'] : false);
  }
