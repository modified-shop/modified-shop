<?php
/* -----------------------------------------------------------------------------------------
   modified eCommerce Shopsoftware
   https://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  function admin_setting_input($name) {
    return (isset($_POST[$name]) && is_string($_POST[$name])) ? xtc_db_prepare_input($_POST[$name]) : '';
  }

  function admin_setting_column_length($table, $field) {
    $result = xtc_db_query("SHOW COLUMNS FROM ".$table." LIKE '".xtc_db_input($field)."'");
    $column = xtc_db_fetch_array($result);
    return (is_array($column) && preg_match('/^(?:var)?char\((\d+)\)/i', $column['Type'], $found)) ? (int)$found[1] : 0;
  }

  function admin_setting_code_error($code, $old_code, $table, $id_field, $id, $mode) {
    if ($old_code !== false && $code === $old_code) {
      return '';
    }
    $length = admin_setting_column_length($table, 'code');
    if ($code === '' || xtc_input_validation($code, $mode, '') !== $code || ($length > 0 && strlen($code) > $length)) {
      return ($length > 0) ? sprintf('The code is invalid or exceeds %d characters.', $length) : 'The code is invalid.';
    }
    $query = xtc_db_query("SELECT ".$id_field." FROM ".$table."
                            WHERE code = '".xtc_db_input($code)."'
                              AND ".$id_field." != '".(int)$id."'");
    return (xtc_db_num_rows($query) > 0) ? 'This code is already used.' : '';
  }

  function admin_setting_language_files($directory, $admin = false) {
    if (!is_string($directory) || $directory === '') {
      return false;
    }
    $prefix = DIR_FS_LANGUAGES.$directory.'/';
    return $admin
      ? (is_file($prefix.'admin/'.$directory.'.php') && is_file($prefix.'admin/buttons.php'))
      : is_file($prefix.$directory.'.php');
  }

  function admin_setting_language_errors($code, $directory, $image, $stored, $id, $mode) {
    $errors = array();
    $code_error = admin_setting_code_error($code, is_array($stored) ? $stored['code'] : false, TABLE_LANGUAGES, 'languages_id', $id, $mode);
    if ($code_error !== '') {
      $errors[] = $code_error;
    }

    $directory_changed = !is_array($stored) || $directory !== $stored['directory'];
    $set_default = isset($_POST['default']) && $_POST['default'] === 'on' && $code !== DEFAULT_LANGUAGE;
    $current_default = is_array($stored) && $stored['code'] === DEFAULT_LANGUAGE;
    if ($directory_changed) {
      $length = admin_setting_column_length(TABLE_LANGUAGES, 'directory');
      if (!preg_match('/^[A-Za-z0-9_.-]+$/D', $directory)
          || strpos($directory, '..') !== false
          || ($length > 0 && strlen($directory) > $length)
          || !admin_setting_language_files($directory)) {
        $errors[] = 'Use a language directory that contains the language file of the same name.';
      }
    } elseif ($set_default && !admin_setting_language_files($directory)) {
      $errors[] = 'The default language needs a shop language file.';
    }
    if (($set_default || ($current_default && $directory_changed)) && !admin_setting_language_files($directory, true)) {
      $errors[] = 'The default language needs the admin language file and buttons.php.';
    }

    if ($image !== '' && (!is_array($stored) || $image !== $stored['image'])) {
      $length = admin_setting_column_length(TABLE_LANGUAGES, 'image');
      require_once (DIR_FS_INC.'html_encoding.php');
      $image_length = function_exists('mb_strlen') ? mb_strlen($image, get_language_charset()) : strlen($image);
      if (strpbrk($image, "\"'<>#?\\") !== false
          || preg_match('/[\x00-\x1F\x7F]/', $image)
          || preg_match('#(^|/)\.\.(/|$)#', $image)
          || ($length > 0 && $image_length > $length)) {
        $errors[] = 'Use a valid relative path for the language image.';
      }
    }
    return $errors;
  }
