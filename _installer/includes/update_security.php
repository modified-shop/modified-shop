<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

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

function installer_check_security_files() {
  global $messageStack, $request_type;
  if (!is_file(DIR_FS_INC.'security_module_schema.inc.php') || get_shop_version() !== '3.3.1') {
    unset($_SESSION['visited']['system_updates'], $_SESSION['visited']['updatenow']);
    $messageStack->add_session('update', sprintf(TEXT_UPDATE_SECURITY_DATA_ERROR, 'Shop 3.3.1'), 'error');
    xtc_redirect(xtc_href_link(DIR_WS_INSTALLER.'update.php', '', $request_type));
  }
  require_once(DIR_FS_INC.'security_module_schema.inc.php');
}
