<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

function installer_widen_security_column($table, $field, $apply = true) {
  $name = security_update_table($table);
  $column = security_update_mone('SHOW FULL COLUMNS FROM '.security_update_ident($name).' WHERE Field = '.security_update_mq($field));
  if (!$column || $column['Extra'] !== '') {
    throw new Exception($table.'.'.$field);
  }

  if ($field !== 'password_request_key') {
    if (!preg_match('/^decimal\((\d+),(\d+)\)( unsigned)?( zerofill)?$/iD', $column['Type'], $m)) {
      throw new Exception($table.'.'.$field);
    }
    $integer = max(11, (int)$m[1] - (int)$m[2]);
    $scale = max(4, (int)$m[2]);
    if ($integer + $scale === (int)$m[1] && $scale === (int)$m[2]) {
      return;
    }
    if ($integer + $scale > 65) {
      throw new Exception($table.'.'.$field);
    }
    $type = 'DECIMAL('.($integer + $scale).','.$scale.')'.(isset($m[3]) ? $m[3] : '').(isset($m[4]) ? $m[4] : '');
  } else {
    if (!preg_match('/^(var)?char\((\d+)\)$/iD', $column['Type'], $m)) {
      throw new Exception($table.'.'.$field);
    }
    if ((int)$m[2] >= 64) {
      return;
    }
    $type = 'VARCHAR(64) COLLATE '.security_update_ident($column['Collation']);
  }

  if (!$apply) {
    throw new Exception($table.'.'.$field);
  }
  $definition = $type.($column['Null'] === 'YES' ? ' NULL' : ' NOT NULL');
  $default = $column['Default'];
  if ($default !== null) {
    $definition .= ' DEFAULT '.security_update_mq($default);
  }
  if ($column['Comment'] !== '') {
    $definition .= ' COMMENT '.security_update_mq($column['Comment']);
  }
  security_update_query('ALTER TABLE '.security_update_ident($name).' MODIFY '.security_update_ident($field).' '.$definition);
}

function installer_update_paypal_link_timestamp($apply = true) {
  $key = 'PAYPAL_LINK_TOKEN_MIGRATION_TIMESTAMP';
  $row = security_update_mone('SELECT UNIX_TIMESTAMP() AS current_time_seconds');
  $now = $cutoff = (int)$row['current_time_seconds'];
  $global = security_update_mone('SELECT configuration_value FROM '.security_update_mt('configuration')
                              .' WHERE configuration_key = '.security_update_mq($key));
  $markers = array();
  if ($global) {
    $markers[] = $global['configuration_value'];
  }

  // Separately updated PayPal modules can already have an earlier cut-off in their own configuration.
  $paypal_table = security_update_table('paypal_config');
  if (security_update_mone('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '.security_update_mq($paypal_table))) {
    $rows = security_update_query('SELECT config_value FROM '.security_update_ident($paypal_table).' WHERE config_key = '.security_update_mq($key));
    while ($row = security_update_row($rows)) {
      $markers[] = $row['config_value'];
    }
  }
  foreach ($markers as $value) {
    if (!ctype_digit((string)$value) || (int)$value < 1 || (int)$value > $now + 300) {
      throw new Exception($key);
    }
    $cutoff = min($cutoff, (int)$value);
  }
  if (!$global || (int)$global['configuration_value'] !== $cutoff) {
    if (!$apply) {
      throw new Exception($key);
    }
    security_update_query('INSERT INTO '.security_update_mt('configuration').'
                            (configuration_key, configuration_value, configuration_group_id, sort_order, date_added)
                            VALUES ('.security_update_mq($key).', '.$cutoff.', 0, 0, NOW())
                            ON DUPLICATE KEY UPDATE configuration_value = LEAST(CAST(configuration_value AS UNSIGNED), '.$cutoff.')');
  }
}

function installer_check_security_files() {
  global $messageStack, $request_type;
  if (!is_file(DIR_FS_INC.'security_module_schema.inc.php') || get_shop_version() !== '3.3.1') {
    unset($_SESSION['visited']['system_updates'], $_SESSION['visited']['updatenow']);
    $messageStack->add_session('update', sprintf(TEXT_UPDATE_SECURITY_DATA_ERROR, 'Shop 3.3.1'), 'error');
    xtc_redirect(xtc_href_link(DIR_WS_INSTALLER.'update.php', '', $request_type));
  }
  require_once(DIR_FS_INC.'security_module_schema.inc.php');
}

function installer_update_security_phase() {
  $row = security_update_mone('SELECT version FROM '.security_update_mt('database_version').' ORDER BY id DESC LIMIT 1');
  if ($row && $row['version'] === 'MOD_3.3.1') {
    return 'complete';
  }
  if ($row && $row['version'] === 'MOD_3.3.0') {
    $row = security_update_mone("SELECT configuration_value FROM ".security_update_mt('configuration')." WHERE configuration_key = 'MODIFIED_UPDATE_3_3_1_STAGE'");
    return $row ? $row['configuration_value'] : '';
  }
  return '';
}

function installer_set_security_phase($phase) {
  security_update_query("UPDATE ".security_update_mt('configuration')." SET configuration_value = ".security_update_mq($phase)." WHERE configuration_key = 'MODIFIED_UPDATE_3_3_1_STAGE'");
}

function installer_update_sequence_error() {
  global $messageStack, $request_type;
  unset($_SESSION['visited']['system_updates'], $_SESSION['visited']['updatenow']);
  $messageStack->add_session('update', TEXT_UPDATE_SECURITY_SEQUENCE, 'error');
  xtc_redirect(xtc_href_link(DIR_WS_INSTALLER.'update.php', '', $request_type));
}

function installer_update_structure_query($sql) {
  $result = xtc_db_query($sql);
  if ($result === false && !empty($_SESSION['db_update']['security_331'])) {
    unset($_SESSION['visited']['updatenow']);
    http_response_code(409);
    exit(sprintf(TEXT_UPDATE_SECURITY_DATA_ERROR, 'SQL'));
  }
  return $result;
}

function installer_verify_security_update() {
  $fields = array(
    'orders_bookings' => array(
      'orders_bookings_id' => 'INT NOT NULL AUTO_INCREMENT',
      'orders_id' => 'INT NOT NULL',
      'orders_products_id' => 'INT NOT NULL DEFAULT 0',
      'class' => 'VARCHAR(32) NOT NULL',
      'reference_id' => 'INT NOT NULL',
      'reference_date' => 'DATETIME DEFAULT NULL',
    ),
    'specials' => array('specials_sold_out' => 'INT NOT NULL DEFAULT 0'),
    'customers' => array('password_request_count' => 'INT NOT NULL DEFAULT 0'),
    'orders_products_download' => array(
      'download_check_count' => 'INT NOT NULL DEFAULT 0',
      'download_check_time' => 'DATETIME DEFAULT NULL',
    ),
  );
  $plan = security_update_mstart();
  foreach ($fields as $table => $columns) {
    $schema = security_update_mtable($plan, $table, false);
    if (!$schema || !empty($plan['blockers'])) {
      throw new Exception($table);
    }
    foreach ($columns as $name => $definition) {
      if (!isset($schema['cols'][$name]) || !security_update_mmatches($schema['cols'][$name], $definition)) {
        throw new Exception($table.'.'.$name);
      }
    }
    if ($table === 'orders_bookings'
        && (!isset($schema['keys']['PRIMARY']) || $schema['keys']['PRIMARY'] !== array(true, array('orders_bookings_id'))
            || !security_update_mhasindex($schema, false, array('orders_id')))) {
      throw new Exception('orders_bookings.idx_orders_id');
    }
  }
  installer_widen_security_column('orders_bookings', 'value', false);
  installer_widen_security_column('coupon_gv_customer', 'amount', false);
  installer_widen_security_column('customers', 'password_request_key', false);
  installer_update_paypal_link_timestamp(false);

  $settings = security_update_mone("SELECT COUNT(*) AS ready FROM ".security_update_mt('configuration')."
                                     WHERE (configuration_key = 'SECURITY_SESSION_KEYS_20261127' AND configuration_value = '1')
                                        OR (configuration_key = 'ENTRY_PASSWORD_MAX_LENGTH' AND configuration_value REGEXP '^[0-9]+$' AND CAST(configuration_value AS UNSIGNED) > 0)
                                        OR (configuration_key = 'SMTP_VERIFY_CERTIFICATE' AND LOWER(configuration_value) IN ('true','false'))");
  if (!$settings || (int)$settings['ready'] !== 3) {
    throw new Exception('configuration');
  }
  foreach (security_update_module_states(security_update_module_shop_version()) as $module => $state) {
    if ($state === 'unknown' || ($state === 'installed' && !security_update_module_schema($module, false))) {
      throw new Exception(strtoupper($module));
    }
  }
}

function installer_finish_security_update() {
  // database_version holds history without a unique version index. Serialize the final insert on retries.
  $lock = security_update_mone("SELECT GET_LOCK(CONCAT('modified_331_', MD5(DATABASE())), 10) AS acquired");
  if (!$lock || (int)$lock['acquired'] !== 1) {
    throw new Exception('database_version');
  }
  try {
    $phase = installer_update_security_phase();
    if ($phase === 'system') {
      installer_verify_security_update();
      security_update_query("INSERT INTO ".security_update_mt('database_version')." (version, date_added)
                             SELECT 'MOD_3.3.1', NOW() FROM ".security_update_mt('configuration')."
                              WHERE configuration_key = 'MODIFIED_UPDATE_3_3_1_STAGE' AND configuration_value = 'system'");
    }
    if (installer_update_security_phase() !== 'complete') {
      throw new Exception('database_version');
    }
    security_update_query("DELETE FROM ".security_update_mt('configuration')." WHERE configuration_key = 'MODIFIED_UPDATE_3_3_1_STAGE'");
  } finally {
    security_update_query("SELECT RELEASE_LOCK(CONCAT('modified_331_', MD5(DATABASE())))");
  }
}
