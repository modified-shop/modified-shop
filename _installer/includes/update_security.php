<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

function installer_security_sql_ready() {
  if (isset($_SESSION['visited']['sql_update']) && $_SESSION['visited']['sql_update'] === 'pending') {
    return false;
  }
  $version = get_database_version_installer();
  if ($version['plain'] !== get_shop_version()) {
    return false;
  }
  $required = array(
    'coupon_gv_customer' => array('amount'),
    'orders_bookings' => array('value'),
    'customers' => array('password_request_key', 'password_request_count'),
    'orders_products_download' => array('download_check_count', 'download_check_time'),
    'specials' => array('specials_sold_out'),
  );
  foreach ($required as $table => $fields) {
    $columns = security_update_mone('SELECT COUNT(*) AS n FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
                                      AND TABLE_NAME = '.security_update_mq(security_update_table($table)).'
                                      AND COLUMN_NAME IN ('.implode(',', array_map('security_update_mq', $fields)).')');
    if ((int)$columns['n'] !== count($fields)) {
      return false;
    }
  }
  if (isset($_SESSION['visited']['sql_update']) && $_SESSION['visited']['sql_update'] === 'sql_update') {
    return true;
  }

  // A new installer session can resume after the version row was written at the start of the SQL file.
  $config = security_update_mt('configuration');
  $settings = security_update_query("SELECT configuration_key, configuration_value FROM ".$config."
                                     WHERE configuration_key IN ('SMTP_VERIFY_CERTIFICATE','ENTRY_PASSWORD_MAX_LENGTH')");
  $found = array();
  while ($row = security_update_row($settings)) {
    $key = strtoupper($row['configuration_key']);
    if ($key === 'ENTRY_PASSWORD_MAX_LENGTH' && preg_match('/^0+$/D', (string)$row['configuration_value'])) {
      return false;
    }
    $found[$key] = true;
  }
  if (count($found) !== 2) {
    return false;
  }

  $obsolete = array(
    'JUNIOR_STATUS', 'JUNIOR_ALLOWED', 'JUNIOR_INSTALLATION_ID', 'JUNIOR_CALLBACK_PASSWORD', 'JUNIOR_MD5_PASSWORD',
    'JUNIOR_TRANSACTION_METHOD', 'JUNIOR_TESTMODE', 'JUNIOR_ZONE', 'JUNIOR_PREPARE_ORDER_STATUS_ID',
    'JUNIOR_ORDER_STATUS_ID', 'JUNIOR_SORT_ORDER', 'STATUS', 'ID', 'MODE', 'ALLOWED', 'USEMD5', 'MD5KEY',
    'USEPREAUTH', 'PREAUTH', 'ZONE', 'SORT_ORDER', 'ORDER_STATUS_ID',
  );
  $keys = array();
  foreach ($obsolete as $suffix) {
    $keys[] = security_update_mq('MODULE_PAYMENT_WORLDPAY_'.$suffix);
  }
  return !security_update_mone("SELECT 1 FROM ".$config."
                                 WHERE configuration_key IN (".implode(',', $keys).")
                                    OR (configuration_key = 'MODULE_PAYMENT_INSTALLED'
                                        AND (FIND_IN_SET('worldpay_junior.php', REPLACE(configuration_value, ';', ','))
                                             OR FIND_IN_SET('worldpay.php', REPLACE(configuration_value, ';', ','))))
                                 LIMIT 1");
}

function installer_widen_security_column($table, $field) {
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

// An unfamiliar payment registration may coexist with the standard PayPal module.
function installer_has_paypal_config() {
  $fields = security_update_mone("SELECT COUNT(*) AS n
                                    FROM information_schema.COLUMNS c
                                    JOIN information_schema.TABLES t USING (TABLE_SCHEMA, TABLE_NAME)
                                   WHERE c.TABLE_SCHEMA = DATABASE() AND c.TABLE_NAME = ".security_update_mq(security_update_table('paypal_config'))."
                                     AND t.TABLE_TYPE = 'BASE TABLE' AND c.COLUMN_NAME IN ('config_key','config_value')");
  if ((int)$fields['n'] !== 2) {
    return false;
  }
  $versions = security_update_query("SELECT DISTINCT BINARY config_value AS version FROM ".security_update_mt('paypal_config')."
                                      WHERE config_key = 'PAYPAL_VERSION' LIMIT 2");
  $row = security_update_row($versions);
  return $row && !security_update_row($versions) && preg_match('/^[0-9]+(?:\.[0-9]+)+$/D', (string)$row['version'])
         && trim($row['version'], '0.') !== '';
}

function installer_update_paypal_link_timestamp() {
  $paypal_table = security_update_table('paypal_config');
  if (!security_update_mone('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '.security_update_mq($paypal_table))) {
    return;
  }
  $paypal_config = security_update_ident($paypal_table);
  $database = security_update_mone('SELECT DATABASE() AS db_name');
  $lock = security_update_mq('modified_sec_20261204_' . md5($database['db_name'] . '/' . security_update_table('configuration')));
  $acquired = security_update_mone('SELECT GET_LOCK(' . $lock . ',0) AS ok');
  if (!$acquired || $acquired['ok'] != 1) {
    throw new Exception('PAYPAL_LINK_TOKEN_MIGRATION_TIMESTAMP');
  }

  try {
    $versions = security_update_query("SELECT DISTINCT BINARY config_value AS version FROM ".$paypal_config."
                                        WHERE config_key = 'PAYPAL_VERSION' LIMIT 2");
    $row = security_update_row($versions);
    if (!$row) {
      return;
    }
    if (security_update_row($versions) || !preg_match('/^[0-9]+(?:\.[0-9]+)+$/D', (string)$row['version'])
        || trim($row['version'], '0.') === '') {
      throw new Exception('PAYPAL_VERSION');
    }
    if (!version_compare($row['version'], '1.111', '<')) {
      return;
    }

    $key = security_update_mq('PAYPAL_LINK_TOKEN_MIGRATION_TIMESTAMP');
    $clock = security_update_mone('SELECT UNIX_TIMESTAMP() AS current_time_seconds');
    $now = $cutoff = (int)$clock['current_time_seconds'];
    $module_marker_exists = false;
    $queries = array(
      'paypal' => 'SELECT config_value FROM '.$paypal_config.' WHERE config_key = '.$key,
      'shop' => 'SELECT configuration_value AS config_value FROM '.security_update_mt('configuration').' WHERE configuration_key = '.$key,
    );
    foreach ($queries as $source => $query) {
      $rows = security_update_query($query);
      while ($row = security_update_row($rows)) {
        if ($source === 'paypal') {
          $module_marker_exists = true;
        }
        $value = $row['config_value'];
        if ($value === '') {
          continue;
        }
        if (!ctype_digit((string)$value) || (int)$value < 1 || (int)$value > $now) {
          throw new Exception('PAYPAL_LINK_TOKEN_MIGRATION_TIMESTAMP');
        }
        $cutoff = min($cutoff, (int)$value);
      }
    }

    $timestamp = security_update_mq((string)$cutoff);
    if ($module_marker_exists) {
      security_update_query('UPDATE '.$paypal_config.' SET config_value = '.$timestamp.' WHERE config_key = '.$key.' AND config_value <> '.$timestamp);
    } else {
      security_update_query('INSERT INTO '.$paypal_config.' (config_key, config_value) VALUES ('.$key.', '.$timestamp.')');
    }
  } finally {
    security_update_query('SELECT RELEASE_LOCK(' . $lock . ')');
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
