<?php
// Database schema checks for module installation, activation and the shop update.
function security_update_module_shop_version() { return '3.3.1'; }

function security_update_module_classes() {
  return array(
    'klarna_directbanktransfer' => 'klarna',
    'klarna_directdebit' => 'klarna',
    'klarna_paylater' => 'klarna',
    'klarna_paynow' => 'klarna',
    'klarna_payovertime' => 'klarna',
    'mcp_creditcard' => 'micropayment',
    'mcp_debit' => 'micropayment',
    'mcp_ebank2pay' => 'micropayment',
    'mcp_giropay' => 'micropayment',
    'mcp_paypal' => 'micropayment',
    'mcp_paysafecard' => 'micropayment',
    'mcp_prepay' => 'micropayment',
    'mcp_service' => 'micropayment',
    'payone_cc' => 'payone',
    'payone_cod' => 'payone',
    'payone_elv' => 'payone',
    'payone_installment' => 'payone',
    'payone_invoice' => 'payone',
    'payone_otrans' => 'payone',
    'payone_paydirekt' => 'payone',
    'payone_prepay' => 'payone',
    'payone_wlt' => 'payone',
    'paypal' => 'paypal',
    'paypalacdc' => 'paypal',
    'paypalapplepay' => 'paypal',
    'paypalbancontact' => 'paypal',
    'paypalblik' => 'paypal',
    'paypalcard' => 'paypal',
    'paypalcart' => 'paypal',
    'paypalclassic' => 'paypal',
    'paypaleps' => 'paypal',
    'paypalexpress' => 'paypal',
    'paypalgooglepay' => 'paypal',
    'paypalideal' => 'paypal',
    'paypallink' => 'paypal',
    'paypalmybank' => 'paypal',
    'paypalplus' => 'paypal',
    'paypalpluslink' => 'paypal',
    'paypalprzelewy' => 'paypal',
    'paypalpui' => 'paypal',
    'paypalsepa' => 'paypal',
    'paypalsubscription' => 'paypal',
    'paypaltrustly' => 'paypal',
    'shipcloud' => 'shipcloud',
    'zettle_categories' => 'zettle',
  );
}
function security_update_module_class_key($key) {
  if ($key === 'MODULE_SHIPCLOUD_STATUS') return 'shipcloud';
  if ($key === 'MODULE_CATEGORIES_ZETTLE_CATEGORIES_STATUS') return 'zettle_categories';
  if (preg_match('/^MODULE_PAYMENT_([A-Z0-9_]+)_STATUS$/D', $key, $matches)) return strtolower($matches[1]);
  return '';
}
function security_update_module_family($class) {
  foreach (array('paypal'=>'paypal', 'klarna'=>'klarna', 'mcp_'=>'micropayment', 'payone'=>'payone',
                 'zettle'=>'zettle', 'shipcloud'=>'shipcloud') as $prefix=>$family) {
    if (strpos($class, $prefix) === 0) return $family;
  }
  return '';
}

// A disabled module still owns its tables. Identify registered families from the shop configuration.
function security_update_module_states($version) {
  if ($version !== security_update_module_shop_version()) throw new Exception('Die Shopversion ist unbekannt.');
  $families = security_update_module_classes();
  $states = array_fill_keys(array_unique(array_values($families)), 'absent');
  $status = array();
  $lists = array();
  $rows = security_update_query("SELECT configuration_key, configuration_value FROM " . security_update_mt('configuration') .
                                " WHERE RIGHT(configuration_key,7)='_STATUS' OR configuration_key IN
                                  ('MODULE_PAYMENT_INSTALLED','MODULE_CATEGORIES_INSTALLED','MODULE_EXPORT_INSTALLED','MODULE_SYSTEM_INSTALLED')");
  while ($row = security_update_row($rows)) {
    $key = strtoupper($row['configuration_key']);
    $value = $row['configuration_value'];
    $classes = array();
    if (substr($key, -10) === '_INSTALLED') {
      foreach (explode(';', (string)$value) as $entry) {
        if (substr($entry, -4) === '.php') $classes[] = strtolower(substr($entry, 0, -4));
      }
      if (isset($lists[$key])) {
        // The module manager cannot choose reliably between two installed-module lists.
        foreach (array_merge($lists[$key], $classes) as $class) {
          $family = security_update_module_family($class);
          if ($family !== '') $states[$family] = 'unknown';
        }
      }
      $lists[$key] = $classes;
    } else {
      $class = security_update_module_class_key($key);
      $family = security_update_module_family($class);
      if ($family === '') continue;
      if (isset($status[$class]) || !is_string($value) || !in_array(strtolower($value), array('0','1','true','false'), true)) {
        $states[$family] = 'unknown';
      }
      $status[$class] = true;
      $classes[] = $class;
    }
    foreach ($classes as $class) {
      $family = security_update_module_family($class);
      if ($family === '') continue;
      if (!isset($families[$class])) {
        $states[$family] = 'unknown';
      } elseif ($states[$family] === 'absent') {
        $states[$family] = 'installed';
      }
    }
  }
  // The standalone PAYONE configuration page can install the schema before the first payment method.
  if ($states['payone'] === 'absent' && security_update_mone("SELECT 1 FROM information_schema.TABLES
      WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=" . security_update_mq(security_update_table('payone_config')))) {
    $states['payone'] = 'installed';
  }
  return $states;
}

function security_update_module_status($class) {
  $key = $class === 'shipcloud' ? 'MODULE_SHIPCLOUD_STATUS' : ($class === 'zettle_categories' ?
    'MODULE_CATEGORIES_ZETTLE_CATEGORIES_STATUS' : 'MODULE_PAYMENT_' . strtoupper($class) . '_STATUS');
  $rows = security_update_query('SELECT configuration_value FROM ' . security_update_mt('configuration') .
                               ' WHERE configuration_key=' . security_update_mq($key) . ' LIMIT 2');
  $row = security_update_row($rows);
  if (!$row) return 'absent';
  $value = $row['configuration_value'];
  if (security_update_row($rows) || !is_string($value) || !in_array(strtolower($value), array('0','1','true','false'), true)) {
    throw new Exception('Der gespeicherte Modulstatus ist nicht eindeutig.');
  }
  return $value;
}

function security_update_query($sql) {
  global $db_link;
  $result = is_object($db_link) && is_a($db_link, 'mysqli')
    ? @mysqli_query($db_link, $sql) : @mysql_query($sql, $db_link);
  if ($result === false) throw new Exception('Datenbankabfrage fehlgeschlagen.');
  return $result;
}
function security_update_row($result) {
  if (is_object($result)) return mysqli_fetch_assoc($result);
  return mysql_fetch_assoc($result);
}
function security_update_escape($value) {
  global $db_link;
  return is_object($db_link) && is_a($db_link, 'mysqli')
    ? mysqli_real_escape_string($db_link, $value) : mysql_real_escape_string($value, $db_link);
}
function security_update_ident($identifier) {
  if (!is_string($identifier) || $identifier === '' || strlen($identifier) > 64 || strpos($identifier,"\0") !== false) {
    throw new Exception('Ungültiger Tabellenname.');
  }
  return '`' . str_replace('`','``',$identifier) . '`';
}
function security_update_table($name) {
  $constant = 'TABLE_' . strtoupper($name);
  return defined($constant) ? constant($constant) : $name;
}
function security_update_module_stop($module, $reason) {
  if (!headers_sent()) {
    header('HTTP/1.1 409 Conflict');
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
  }
  echo '<!doctype html><meta charset="UTF-8"><title>Modul prüfen</title><h1>Modul prüfen</h1><p>';
  echo htmlspecialchars(strtoupper($module) . ': ' . $reason, ENT_QUOTES, 'UTF-8');
  echo '</p><p>Der Vorgang wurde angehalten. Prüfe die Datenbanktabellen und Einstellungen. Kehre anschließend zur Modulverwaltung zurück.</p>';
  exit;
}
function security_update_require_module($module, $installing) {
  $version = security_update_module_shop_version();
  try {
    if ($installing && $module === 'payone') {
      $row = security_update_mone("SELECT COUNT(*) AS n, SUM(TABLE_NAME='payone_config') AS config_present FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND LEFT(TABLE_NAME,7)='payone_'");
      if ($row['n'] && !$row['config_present']) {
        security_update_module_stop($module, 'Ein früherer Tabellenbestand ohne PAYONE-Konfiguration ist vorhanden. Prüfe diese Tabellen vor der Installation.');
      }
    }
    if ($installing) {
      $plan = security_update_mbuild($version, $module, true);
      if ($plan['blockers']) security_update_module_stop($module, implode(' ', $plan['blockers']));
    } else {
      security_update_mlocked($version, $module);
    }
  } catch (Exception $e) {
    security_update_module_stop($module, 'Die Datenbankprüfung ist fehlgeschlagen. ' .
      (strpos($e->getMessage(), 'SQLSTATE') === false && !is_a($e, 'mysqli_sql_exception') ? $e->getMessage() : 'Prüfe die Struktur und Berechtigungen.'));
  }
  return true;
}
function security_update_check_install($class) {
  $families = security_update_module_classes();
  $class = strtolower($class);
  if (isset($families[$class])) {
    security_update_require_module($families[$class], true);
  }
}

function security_update_check_activation($config, $selected = '') {
  $families = security_update_module_classes();
  foreach ($config as $key=>$value) {
    $class = security_update_module_class_key($key);
    if (!isset($families[$class]) || ($selected !== '' && $selected !== $class)) continue;
    $module = $families[$class];
    if (is_array($value)) security_update_module_stop($module, 'Der neue Modulstatus ist nicht eindeutig.');
    if (!is_string($value) || !in_array(strtolower($value), array('1','true'), true)) continue;
    try {
      $rows = security_update_query('SELECT configuration_value FROM ' . security_update_mt('configuration') .
                                    ' WHERE configuration_key=' . security_update_mq($key) . ' LIMIT 2');
      $row = security_update_row($rows);
      if ($row && (security_update_row($rows) || !is_string($row['configuration_value']) ||
          !in_array(strtolower($row['configuration_value']), array('0','1','false','true'), true))) {
        security_update_module_stop($module, 'Der gespeicherte Modulstatus ist nicht eindeutig.');
      }
      if ($row && $row['configuration_value'] === $value) {
        // Leave the active row alone, including if another administrator disables it during this save.
        unset($config[$key]);
        continue;
      }
    } catch (Exception $e) {
      security_update_module_stop($module, 'Der gespeicherte Modulstatus konnte nicht gelesen werden.');
    }
    security_update_require_module($module, false);
  }
  return $config;
}
function security_update_migration_data($version) {
  switch ($version) {
    case '3.3.1':
      return array('create'=>array('payone_transaction_credentials'=>array('ddl'=>'(
  orders_id INT UNSIGNED NOT NULL,
  txid VARCHAR(100) NOT NULL,
  portalid VARCHAR(64) NOT NULL,
  aid VARCHAR(64) NOT NULL,
  credential_hash CHAR(64) NOT NULL,
  created DATETIME DEFAULT NULL,
  PRIMARY KEY (orders_id, txid)
)','columns'=>array('orders_id'=>'INT UNSIGNED NOT NULL','txid'=>'VARCHAR(100) NOT NULL','portalid'=>'VARCHAR(64) NOT NULL','aid'=>'VARCHAR(64) NOT NULL','credential_hash'=>'CHAR(64) NOT NULL','created'=>'DATETIME DEFAULT NULL'),'indexes'=>array('PRIMARY'=>array(true,array('orders_id','txid')))),'paypal_webhook_event'=>array('ddl'=>'(
  event_id varchar(128) NOT NULL,
  orders_id int(11) NOT NULL,
  orders_status_history_id int(11) NOT NULL,
  date_added datetime NOT NULL,
  create_time bigint(20) DEFAULT NULL,
  last_entry int(11) NOT NULL DEFAULT 0,
  write_after int(11) NOT NULL DEFAULT -1,
  orders_status int(11) NOT NULL DEFAULT -1,
  notified tinyint(1) NOT NULL DEFAULT 0,
  summary text,
  PRIMARY KEY (event_id),
  KEY idx_date_added (date_added),
  KEY idx_orders_id (orders_id)
)','columns'=>array('event_id'=>'varchar(128) NOT NULL','orders_id'=>'int(11) NOT NULL','orders_status_history_id'=>'int(11) NOT NULL','date_added'=>'datetime NOT NULL','create_time'=>'bigint(20) DEFAULT NULL','last_entry'=>'int(11) NOT NULL DEFAULT 0','write_after'=>'int(11) NOT NULL DEFAULT -1','orders_status'=>'int(11) NOT NULL DEFAULT -1','notified'=>'tinyint(1) NOT NULL DEFAULT 0','summary'=>'text'),'indexes'=>array('PRIMARY'=>array(true,array('event_id')),'idx_date_added'=>array(false,array('date_added')),'idx_orders_id'=>array(false,array('orders_id')))),'shipcloud_order_events'=>array('ddl'=>'(
  shipcloud_event_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  orders_id INT NOT NULL,
  tracking_id INT NOT NULL,
  shipment_id VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  event_type VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  event_number INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (shipcloud_event_id),
  UNIQUE KEY shipcloud_order_event (orders_id, tracking_id, shipment_id, event_type, event_number)
)','columns'=>array('shipcloud_event_id'=>'INT UNSIGNED NOT NULL AUTO_INCREMENT','orders_id'=>'INT NOT NULL','tracking_id'=>'INT NOT NULL','shipment_id'=>'VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL','event_type'=>'VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL','event_number'=>'INT UNSIGNED NOT NULL','created_at'=>'DATETIME NOT NULL'),'indexes'=>array('PRIMARY'=>array(true,array('shipcloud_event_id')),'shipcloud_order_event'=>array(true,array('orders_id','tracking_id','shipment_id','event_type','event_number')))),'paypal_zettle_events'=>array('ddl'=>'(
  `event_hash` char(40) NOT NULL,
  `booked` int(1) NOT NULL DEFAULT 0,
  `date_added` datetime NOT NULL,
  PRIMARY KEY (`event_hash`),
  KEY `idx_date_added` (`date_added`)
) ENGINE=InnoDB','columns'=>array('event_hash'=>'char(40) NOT NULL','booked'=>'int(1) NOT NULL DEFAULT 0','date_added'=>'datetime NOT NULL'),'indexes'=>array('PRIMARY'=>array(true,array('event_hash')),'idx_date_added'=>array(false,array('date_added'))))),'modules'=>array('micropayment'=>array(),'klarna'=>array(),'payone'=>array('task'=>true),'paypal'=>array('payment_unique'=>true,'webhook'=>true,'normalize_ids'=>true),'shipcloud'=>array('external'=>true),'zettle'=>array('events'=>true,'product_key'=>true)));
  }
  throw new Exception('Die Shopversion ist unbekannt.');
}
// Use the same schema checks during installation, activation and the shop update.
function security_update_mq($value) {
  return "'" . security_update_escape($value) . "'";
}
function security_update_mt($logical) {
  return security_update_ident(security_update_table($logical));
}
function security_update_mone($sql) {
  return security_update_row(security_update_query($sql));
}
function security_update_mstart() {
  return array('tables'=>array(), 'steps'=>array(), 'blockers'=>array(), 'operations'=>array(), 'schema'=>array());
}
function security_update_mblock(&$p, $message) {
  if (!in_array($message, $p['blockers'], true)) $p['blockers'][] = $message;
}
function security_update_mstep(&$p, $label, $sql) {
  $p['steps'][] = $label;
  $p['operations'][] = $sql;
}
function security_update_mtable(&$p, $logical, $backup) {
  $name = security_update_table($logical);
  if ($backup && !in_array($name, $p['tables'], true)) $p['tables'][] = $name;
  if (array_key_exists($logical, $p['schema'])) return $p['schema'][$logical];
  $where = ' WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ' . security_update_mq($name);
  $row = security_update_mone('SELECT TABLE_TYPE,ENGINE FROM information_schema.TABLES' . $where);
  if (!$row) {
    $p['schema'][$logical] = false;
    return false;
  }
  if ($row['TABLE_TYPE'] != 'BASE TABLE') security_update_mblock($p, 'Als Tabelle erwartet: ' . $name . '. Bitte die Zuordnung prüfen.');
  $schema = array('engine'=>$row['ENGINE'], 'cols'=>array(), 'keys'=>array());
  $rows = security_update_query('SELECT COLUMN_NAME,COLUMN_TYPE,DATA_TYPE,IS_NULLABLE,CHARACTER_MAXIMUM_LENGTH,COLLATION_NAME,CHARACTER_SET_NAME,COLUMN_DEFAULT,EXTRA,COLUMN_COMMENT FROM information_schema.COLUMNS' . $where);
  while ($row = security_update_row($rows)) $schema['cols'][$row['COLUMN_NAME']] = $row;
  $rows = security_update_query('SELECT INDEX_NAME,COLUMN_NAME,SUB_PART,NON_UNIQUE FROM information_schema.STATISTICS' . $where . ' ORDER BY INDEX_NAME,SEQ_IN_INDEX');
  while ($row = security_update_row($rows)) {
    $index = $row['INDEX_NAME'];
    if (!isset($schema['keys'][$index])) $schema['keys'][$index] = array(!(int)$row['NON_UNIQUE'], array());
    $schema['keys'][$index][1][] = $row['SUB_PART'] === null ? $row['COLUMN_NAME'] : $row['COLUMN_NAME'] . '(' . $row['SUB_PART'] . ')';
  }
  $p['schema'][$logical] = $schema;
  return $schema;
}
function security_update_mbase(&$p, $table, $columns, $backup, $installing) {
  $schema = security_update_mtable($p, $table, $backup);
  if (!$schema && $installing) return false;
  if (!$schema || array_diff($columns, array_keys($schema['cols']))) {
    security_update_mblock($p, 'Die erwartete Tabelle oder eine benötigte Spalte fehlt: ' . security_update_table($table) . '. Bitte den Installationsstand prüfen.');
    return false;
  }
  return $schema;
}
function security_update_mdefault($val) {
  if ($val === null) return null;
  if (strtoupper($val) === 'NULL') return null;
  if (substr($val, 0, 1) === "'" && substr($val, -1) === "'") return str_replace("''", "'", substr($val, 1, -1));
  return $val;
}
function security_update_mtype($type) {
  return preg_replace('/\b(tinyint|smallint|mediumint|int|bigint)\([0-9]+\)/i', '$1', strtolower($type));
}
function security_update_mmatches($column, $definition) {
  $def = strtolower($definition);
  $parts = explode(' ', $def);
  $type = $parts[0] . (strpos($def, ' unsigned') !== false ? ' unsigned' : '');
  if (security_update_mtype($column['COLUMN_TYPE']) !== security_update_mtype($type)) return false;
  if (($column['IS_NULLABLE'] === 'NO') !== (strpos($def, 'not null') !== false)) return false;
  if ((strpos($column['EXTRA'], 'auto_increment') !== false) !== (strpos($def, 'auto_increment') !== false)) return false;
  if (stripos($column['EXTRA'], 'generated') !== false && strtoupper($column['EXTRA']) !== 'DEFAULT_GENERATED') return false;
  if (preg_match('/character set (\w+)/', $def, $m) && $column['CHARACTER_SET_NAME'] !== $m[1]) return false;
  if (preg_match('/collate (\w+)/', $def, $m) && $column['COLLATION_NAME'] !== $m[1]) return false;
  if (preg_match('/\bdefault\s+(\S+)/', $def, $m)) {
    $actual = security_update_mdefault($column['COLUMN_DEFAULT']);
    $wanted = security_update_mdefault($m[1]);
    if ($wanted === 'current_timestamp') return strtolower(rtrim((string)$actual, '()')) === $wanted;
    if ($actual !== $wanted) return false;
  }
  return true;
}
function security_update_mcol(&$p, $table, $schema, $col, $def, $canAdd) {
  if (!$schema) return;
  $label = security_update_table($table) . '.' . $col;
  if (!isset($schema['cols'][$col]) && $canAdd) {
    security_update_mstep($p, 'Spalte ergänzen: ' . $label, 'ALTER TABLE ' . security_update_mt($table) . ' ADD ' . security_update_ident($col) . ' ' . $def);
  } elseif (!isset($schema['cols'][$col]) || !security_update_mmatches($schema['cols'][$col], $def)) {
    security_update_mblock($p, 'Die Spalte ' . $label . ' weicht vom erwarteten Modul- oder Shopstand ab. Bitte die Definition prüfen.');
  }
}
function security_update_mhasindex($schema, $unique, $fields) {
  foreach ($schema['keys'] as $name=>$key) {
    if ($key[0] === $unique && $key[1] === $fields) return true;
  }
  return false;
}
function security_update_mkey(&$p, $table, $schema, $name, $unique, $fields, $canAdd) {
  // An equivalent full index with a different name implements the same constraint.
  if ($name === 'PRIMARY') {
    if (isset($schema['keys']['PRIMARY']) && $schema['keys']['PRIMARY'] === array(true, $fields)) return;
  } elseif (security_update_mhasindex($schema, $unique, $fields)) return;
  if (!$canAdd || isset($schema['keys'][$name])) {
    security_update_mblock($p, 'Der Index ' . security_update_table($table) . '.' . $name . ' fehlt oder hat eine abweichende Definition.');
    return;
  }
  $cols = array_map('security_update_ident', $fields);
  security_update_mstep($p, 'Index ergänzen: ' . security_update_table($table) . '.' . $name, 'ALTER TABLE ' . security_update_mt($table) . ' ADD ' . ($unique ? 'UNIQUE ' : '') . 'KEY ' . security_update_ident($name) . ' (' . implode(',', $cols) . ')');
}
function security_update_mcreate(&$p, $data, $table, $addCols, $addKeys) {
  $model = $data['create'][$table];
  $schema = security_update_mtable($p, $table, true);
  if (!$schema) {
    security_update_mstep($p, 'Tabelle anlegen: ' . security_update_table($table), 'CREATE TABLE ' . security_update_mt($table) . ' ' . $model['ddl']);
    return;
  }
  if ($table !== 'paypal_zettle_events' && stripos($model['ddl'], 'ENGINE=InnoDB') !== false && strcasecmp($schema['engine'], 'InnoDB') !== 0) {
    security_update_mblock($p, 'Die Tabelle ' . security_update_table($table) . ' benötigt InnoDB. Bitte die vorhandenen Daten prüfen.');
  }
  foreach ($model['columns'] as $col=>$def) security_update_mcol($p, $table, $schema, $col, $def, in_array($col, $addCols, true));
  foreach ($model['indexes'] as $name=>$key) security_update_mkey($p, $table, $schema, $name, $key[0], $key[1], in_array($name, $addKeys, true));
}
function security_update_mconfig(&$p, $key, $valueSql, $group, $sort, $functions) {
  $cols = array('configuration_key','configuration_value','configuration_group_id','sort_order','date_added');
  if ($functions) $cols = array_merge($cols, array('set_function','use_function'));
  if (!security_update_mbase($p, 'configuration', $cols, true, false)) return false;
  $where = ' WHERE configuration_key = ' . security_update_mq($key);
  $rows = security_update_query('SELECT configuration_value FROM ' . security_update_mt('configuration') . $where . ' LIMIT 2');
  $row = security_update_row($rows);
  if ($row) {
    if (security_update_row($rows)) security_update_mblock($p, 'Die Einstellung ' . $key . ' kommt mehrfach vor. Bitte die Einträge prüfen.');
    return $row;
  }
  $values = array(security_update_mq($key), $valueSql, (int)$group, (int)$sort, 'NOW()');
  if ($functions) {
    $values[] = security_update_mq($functions[0]);
    $values[] = $functions[1] === null ? 'NULL' : security_update_mq($functions[1]);
  }
  security_update_mstep($p, 'Einstellung ergänzen: ' . $key, 'INSERT INTO ' . security_update_mt('configuration') . ' (' . implode(',', $cols) . ') VALUES (' . implode(',', $values) . ')');
  return false;
}
// Only normalize the original PayPal ID columns. Keep the charset, collation and comment of each column.
function security_update_mpaypal_ids(&$p, $table, $schema) {
  // A custom unique index may allow many NULLs but only one empty value.
  foreach ($schema['keys'] as $index) {
    if ($index[0] && preg_grep('/^(payer_id|transaction_id)(?:\(|$)/i', $index[1])) return;
  }
  $set = $where = $modify = array();
  foreach (array('payer_id', 'transaction_id') as $field) {
    if (!isset($schema['cols'][$field])) return;
    $col = $schema['cols'][$field];
    if ($col['DATA_TYPE'] !== 'varchar' || $col['CHARACTER_MAXIMUM_LENGTH'] != 64 || $col['EXTRA'] !== '') return;
    if ($col['IS_NULLABLE'] !== 'YES') continue;
    if (!in_array(security_update_mdefault($col['COLUMN_DEFAULT']), array(null, ''), true)) return;

    $id = security_update_ident($field);
    $set[] = $id . " = COALESCE(" . $id . ", '')";
    $where[] = $id . ' IS NULL';
    $modify[] = 'MODIFY COLUMN ' . $id . ' VARCHAR(64) CHARACTER SET ' . security_update_ident($col['CHARACTER_SET_NAME']) .
                ' COLLATE ' . security_update_ident($col['COLLATION_NAME']) . " NOT NULL DEFAULT ''" .
                ($col['COLUMN_COMMENT'] !== '' ? ' COMMENT ' . security_update_mq($col['COLUMN_COMMENT']) : '');
  }
  if (!$modify) return;
  $quoted = security_update_mt($table);
  security_update_mstep($p, 'Fehlende PayPal-IDs vereinheitlichen', 'UPDATE ' . $quoted . ' SET ' . implode(', ', $set) . ' WHERE ' . implode(' OR ', $where));
  security_update_mstep($p, 'Leerwerte für neue PayPal-IDs festlegen', 'ALTER TABLE ' . $quoted . ' ' . implode(', ', $modify));
}
function security_update_mpaypal(&$p, $data, $flags, $installing) {
  $table = 'paypal_payment';
  $schema = security_update_mbase($p, $table, array('orders_id','payment_id'), true, $installing);
  if ($schema) {
    $col = $schema['cols']['payment_id'];
    if ($col['DATA_TYPE'] !== 'varchar' || $col['IS_NULLABLE'] !== 'NO' || $col['CHARACTER_MAXIMUM_LENGTH'] != 64) {
      security_update_mblock($p, 'Die PayPal-Zahlungszuordnung hat eine unbekannte Definition. Bitte den Modulstand prüfen.');
    } elseif (!security_update_mhasindex($schema, true, array('payment_id'))) {
      $quoted = security_update_mt($table);
      $duplicates = security_update_query('SELECT DISTINCT p.orders_id FROM ' . $quoted . ' p JOIN (SELECT payment_id FROM ' . $quoted . ' GROUP BY payment_id HAVING COUNT(*) > 1) d ON p.payment_id = d.payment_id ORDER BY p.orders_id LIMIT 21');
      $ids = array();
      while ($r = security_update_row($duplicates)) $ids[] = (string)(int)$r['orders_id'];
      if ($ids) {
        $more = count($ids) > 20 ? ' (weitere vorhanden)' : '';
        security_update_mblock($p, 'Mehrfache PayPal-Zahlungszuordnungen. Betroffene Bestellnummern: ' . implode(', ', array_slice($ids, 0, 20)) . $more . '. Bitte mit den Zahlungsbelegen abgleichen.');
      } elseif (isset($schema['keys']['idx_payment_id']) && $schema['keys']['idx_payment_id'] !== array(false,array('payment_id'))) {
        security_update_mblock($p, 'Der PayPal-Index idx_payment_id hat eine abweichende Definition. Bitte den Modulstand prüfen.');
      } else {
        $drop = isset($schema['keys']['idx_payment_id']) ? 'DROP INDEX idx_payment_id, ' : '';
        security_update_mstep($p, 'PayPal-Zahlungszuordnungen eindeutig machen', 'ALTER TABLE ' . $quoted . ' ' . $drop . 'ADD UNIQUE KEY idx_payment_id (payment_id)');
      }
    }
    if (!empty($flags['normalize_ids'])) security_update_mpaypal_ids($p, $table, $schema);
    if (!empty($flags['send_order'])) security_update_mcol($p, $table, $schema, 'send_order', 'INT NOT NULL DEFAULT 0', true);
  }
  security_update_mcreate($p, $data, 'paypal_webhook_event', array('create_time','last_entry','write_after','orders_status','notified','summary'), array('idx_orders_id'));
}
function security_update_mmodule(&$p, $data, $module, $installing) {
  if (!isset($data['modules'][$module])) throw new Exception('Das Modul ist unbekannt.');
  $flags = $data['modules'][$module];
  switch ($module) {
    case 'paypal':
      security_update_mpaypal($p, $data, $flags, $installing);
      break;
    case 'klarna':
      $schema = security_update_mbase($p, 'klarna_payments', array('orders_id','klarna_order_id'), true, $installing);
      foreach (array('fraud_status'=>16,'notify_token'=>64,'payment_method'=>32) as $col=>$length) {
        security_update_mcol($p, 'klarna_payments', $schema, $col, "VARCHAR(" . $length . ") NOT NULL DEFAULT ''", true);
      }
      foreach (array('PENDING','REJECTED') as $status) {
        security_update_mconfig($p, 'MODULE_PAYMENT_KLARNA_' . $status . '_STATUS_ID', "'0'", 6, 0, array('xtc_cfg_pull_down_order_statuses(', 'xtc_get_order_status_name'));
      }
      break;
    case 'micropayment':
      // These table names are literal in the method installer and callback.
      if (security_update_table('micropayment_log') !== 'micropayment_log' || security_update_table('micropayment_orders') !== 'micropayment_orders') {
        security_update_mblock($p, 'Die Micropayment-Tabellenzuordnung weicht vom Modul ab. Bitte den Modulstand prüfen.');
        break;
      }
      $schema = security_update_mbase($p, 'micropayment_log', array('id','order_id','auth','amount','function','created'), true, $installing);
      $logPresent = (bool)$schema;
      if ($schema) {
        security_update_mcol($p, 'micropayment_log', $schema, 'processed', 'TINYINT(1) NOT NULL DEFAULT 0', true);
        security_update_mkey($p, 'micropayment_log', $schema, 'PRIMARY', true, array('id'), false);
      }
      $schema = security_update_mbase($p, 'micropayment_orders', array('order_id','payment_method','createdon'), false, $installing);
      if ($schema) security_update_mkey($p, 'micropayment_orders', $schema, 'PRIMARY', true, array('order_id'), false);
      if ($installing && (!$logPresent || !$schema)) {
        $service = security_update_module_status('mcp_service');
        $existing = $logPresent ? 'micropayment_log' : 'micropayment_orders';
        if ($service !== 'absent' || (($logPresent || $schema) && security_update_mone('SELECT 1 FROM ' . security_update_mt($existing) . ' LIMIT 1'))) {
          security_update_mblock($p, 'Ein registrierter Micropayment-Dienst oder vorhandene Zahlungsdaten haben keine vollständigen Modultabellen. Bitte die Daten prüfen.');
        }
      }
      break;
    case 'payone':
      $required = array('payone_config'=>array('path','value'), 'payone_transactions'=>array('orders_id','txid','status','userid'),
                        'payone_txstatus'=>array('payone_txstatus_id','orders_id','received'),
                        'payone_txstatus_data'=>array('payone_txstatus_id','key','value'),
                        'payone_transactions_log'=>array('event_id','message','customers_id'));
      foreach ($required as $table=>$fields) {
        $schema = security_update_mbase($p, $table, $fields, $table === 'payone_transactions' && !empty($flags['transaction_type']), $installing);
        if ($table === 'payone_transactions' && !empty($flags['transaction_type'])) {
          security_update_mcol($p, $table, $schema, 'type', isset($schema['cols']['type']) ? 'VARCHAR(64) NOT NULL' : "VARCHAR(64) NOT NULL DEFAULT ''", true);
        }
      }
      security_update_mcreate($p, $data, 'payone_transaction_credentials', array(), array());
      if (!empty($flags['task'])) {
        $fields = array('time_next','time_offset','time_regularity','time_unit','status','edit','tasks');
        $schema = security_update_mbase($p, 'scheduled_tasks', $fields, true, false);
        if ($schema) {
          security_update_mkey($p, 'scheduled_tasks', $schema, 'idx_tasks', true, array('tasks'), false);
          if (!security_update_mone("SELECT tasks FROM " . security_update_mt('scheduled_tasks') . " WHERE tasks='payone_txstatus' LIMIT 1")) {
            security_update_mstep($p, 'PAYONE-Aufgabe registrieren', 'INSERT INTO ' . security_update_mt('scheduled_tasks') . ' (' . implode(',', $fields) . ") VALUES (0,0,1,'m',1,0,'payone_txstatus')");
          }
        }
      }
      break;
    case 'shipcloud':
      security_update_mbase($p, 'orders', array('orders_id'), false, false);
      $fields = array('orders_id','tracking_id','sc_id');
      if (!empty($flags['external'])) $fields[] = 'external';
      // shipcloud's installer adds its own sc_id to an existing shop table.
      if ($installing) $fields = array_diff($fields, array('sc_id','external'));
      security_update_mbase($p, 'orders_tracking', $fields, false, $installing);
      if (security_update_mtable($p, 'shipcloud_events', false)) security_update_mblock($p, 'Eine ältere shipcloud-Ereignistabelle ist vorhanden. Bitte die Einträge zuerst abgleichen.');
      security_update_mcreate($p, $data, 'shipcloud_order_events', array(), array());
      $schema = security_update_mbase($p, 'orders_status_history', array('orders_id'), true, false);
      if ($schema) {
        security_update_mcol($p, 'orders_status_history', $schema, 'shipcloud_event_id', 'INT UNSIGNED NULL', true);
        if (isset($schema['cols']['shipcloud_event_id']) && !security_update_mhasindex($schema, true, array('shipcloud_event_id'))) {
          $dup = security_update_mone('SELECT 1 FROM ' . security_update_mt('orders_status_history') . ' WHERE shipcloud_event_id IS NOT NULL GROUP BY shipcloud_event_id HAVING COUNT(*) > 1 LIMIT 1');
          if ($dup) security_update_mblock($p, 'Mehrere Einträge der Bestellhistorie verwenden dieselbe shipcloud-Ereignisnummer. Bitte die Einträge abgleichen.');
        }
        security_update_mkey($p, 'orders_status_history', $schema, 'shipcloud_event_id', true, array('shipcloud_event_id'), true);
      }
      break;
    case 'zettle':
      if (!empty($flags['events'])) {
        security_update_mcreate($p, $data, 'paypal_zettle_events', array(), array());
      }
      security_update_mzettle($p, $installing);
      break;
  }
}
function security_update_mzettle(&$p, $installing) {
  $table = 'paypal_zettle_to_products';
  $schema = security_update_mbase($p, $table, array('products_uuid','products_id','stock','status','bulk'), true, $installing);
  if ($schema) {
    $primary = isset($schema['keys']['PRIMARY']) ? $schema['keys']['PRIMARY'][1] : array();
    $old = $primary === array('products_uuid') && !isset($schema['cols']['zettle_id']);
    if ($old) {
      foreach (array('products_uuid'=>'VARCHAR(64) NOT NULL','products_id'=>'INT NOT NULL','stock'=>'INT NOT NULL','status'=>'INT NOT NULL','bulk'=>'INT NOT NULL') as $col=>$def) {
        security_update_mcol($p, $table, $schema, $col, $def, false);
      }
      $foreign = security_update_mone('SELECT 1 FROM information_schema.KEY_COLUMN_USAGE WHERE REFERENCED_TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME=' . security_update_mq(security_update_table($table)) . " AND REFERENCED_COLUMN_NAME='products_uuid' LIMIT 1");
      if ($foreign) security_update_mblock($p, 'Ein Fremdschlüssel verweist auf die bisherige Zettle-Produktkennung. Bitte die Zuordnung prüfen.');
      foreach ($schema['cols'] as $col) {
        if (stripos($col['EXTRA'], 'auto_increment') !== false) security_update_mblock($p, 'Die Zettle-Produkttabelle hat bereits eine andere automatische Nummerierung.');
      }
      security_update_mstep($p, 'Zettle-Produktzuordnungen nummerieren', 'ALTER TABLE ' . security_update_mt($table) . ' DROP PRIMARY KEY, ADD zettle_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST');
    } else {
      security_update_mkey($p, $table, $schema, 'PRIMARY', true, array('zettle_id'), false);
      security_update_mcol($p, $table, $schema, 'zettle_id', 'INT NOT NULL AUTO_INCREMENT', false);
    }
    foreach (array('products_uuid','bulk') as $col) security_update_mkey($p, $table, $schema, 'idx_' . $col, false, array($col), true);
  }
  $table = 'paypal_zettle_import';
  $schema = security_update_mbase($p, $table, array('zettle_id','import_uuid'), true, $installing);
  if ($schema) {
    security_update_mkey($p, $table, $schema, 'PRIMARY', true, array('zettle_id'), false);
    if (security_update_mmatches($schema['cols']['zettle_id'], 'INT NOT NULL')) {
      if (security_update_mone('SELECT 1 FROM ' . security_update_mt($table) . ' WHERE zettle_id <= 0 LIMIT 1')) {
        security_update_mblock($p, 'Zettle-Importnummern mit einem Wert bis null müssen vor einer automatischen Nummerierung geprüft werden.');
      } else {
        security_update_mstep($p, 'Zettle-Importnummer automatisch vergeben', 'ALTER TABLE ' . security_update_mt($table) . ' MODIFY zettle_id INT NOT NULL AUTO_INCREMENT');
      }
    } else {
      security_update_mcol($p, $table, $schema, 'zettle_id', 'INT NOT NULL AUTO_INCREMENT', false);
    }
  }
}
function security_update_mbuild($version, $module, $installing) {
  $data = security_update_migration_data($version);
  $p = security_update_mstart();
  security_update_mmodule($p, $data, $module, $installing);
  return $p;
}
function security_update_mpublic($p) {
  unset($p['schema'], $p['operations']);
  return $p;
}
function security_update_mlocked($version, $module) {
  $row = security_update_mone('SELECT DATABASE() AS db_name');
  $lock = security_update_mq('modified_sec_20261204_' . md5($row['db_name'] . '/' . security_update_table('configuration')));
  $acquired = security_update_mone('SELECT GET_LOCK(' . $lock . ',0) AS ok');
  if (!$acquired || $acquired['ok'] != 1) throw new Exception('Eine andere Datenbankaktualisierung ist aktiv. Bitte später erneut prüfen.');
  $mode = null;
  $error = false;
  $reason = '';
  try {
    $p = security_update_mbuild($version, $module, false);
    if ($p['blockers']) {
      $reason = implode(' ', $p['blockers']);
      throw new Exception($reason);
    }
    if ($p['operations']) {
      $row = security_update_mone('SELECT @@SESSION.sql_mode AS current_mode');
      $mode = $row['current_mode'];
      // Old shop tables may contain all-zero date defaults. Retain the other session modes.
      $compatible = array_diff(explode(',', $mode), array('TRADITIONAL','NO_ZERO_DATE','NO_ZERO_IN_DATE'));
      security_update_query('SET SESSION sql_mode=' . security_update_mq(implode(',', $compatible)));
      foreach ($p['operations'] as $i=>$sql) {
        $reason = 'Datenbankschritt fehlgeschlagen: ' . $p['steps'][$i] . '. Bitte im Wartungsmodus erneut prüfen.';
        security_update_query($sql);
      }
      $reason = '';
    }
    $p = security_update_mbuild($version, $module, false);
    if ($p['blockers'] || $p['steps']) {
      $reason = 'Die Abschlussprüfung der Datenbank meldet offene Schritte. Bitte den Shop im Wartungsmodus lassen.';
      throw new Exception($reason);
    }
  } catch (Exception $e) { $error = true; }
  if ($mode !== null) {
    try { security_update_query('SET SESSION sql_mode=' . security_update_mq($mode)); } catch (Exception $e) { $error = true; }
  }
  try { security_update_query('SELECT RELEASE_LOCK(' . $lock . ')'); } catch (Exception $e) { $error = true; }
  if ($error) throw new Exception($reason !== '' ? $reason : 'Die Datenbankaktualisierung ist fehlgeschlagen. Bitte die Datenbankverbindung und die Tabellen prüfen.');
  return security_update_mpublic($p);
}
function security_update_module_schema($module, $apply, $installing = false, &$reason = null) {
  $reason = '';
  try {
    $version = security_update_module_shop_version();
    if ($apply && !$installing) {
      security_update_mlocked($version, $module);
      return true;
    }
    $p = security_update_mbuild($version, $module, $installing);
    if ($p['blockers']) {
      $reason = implode(' ', $p['blockers']);
      return false;
    }
    return $installing || !$p['steps'];
  } catch (Exception $e) {
    $reason = is_a($e, 'mysqli_sql_exception') ? 'Bitte die Struktur und Datenbankberechtigungen prüfen.' : $e->getMessage();
    return false;
  }
}
