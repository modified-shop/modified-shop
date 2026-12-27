<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  function installer_sql_database_version() {
    // Older versions have no date_added field and one migration temporarily empties the table.
    $query = xtc_db_query("SELECT * FROM ".TABLE_DATABASE_VERSION." ORDER BY id DESC LIMIT 1");
    if ($query === false) {
      return null;
    }
    $row = xtc_db_fetch_array($query);
    return $row ? array($row['id'], $row['version'], $row['date_added'] ?? null) : array();
  }


  function installer_sql_queue_path($plan) {
    return DIR_FS_INSTALLER.'update/modified-sql-'.$plan.'.php';
  }


  function installer_discard_sql_plan($keep_pending = false) {
    $plan = $_SESSION['installer_sql_update']['sql_plan'] ?? '';
    if (preg_match('/^[a-f0-9]{32}$/D', $plan)) {
      $path = installer_sql_queue_path($plan);
      if (is_file($path) && !is_link($path)) {
        @unlink($path);
      }
    }
    unset($_SESSION['installer_sql_update'], $_SESSION['visited']['system_updates'], $_SESSION['visited']['updatenow']);
    if ($keep_pending) {
      $_SESSION['visited']['sql_update'] = 'pending';
    } else {
      unset($_SESSION['visited']['sql_update']);
    }
  }


  // The automatic update starts on the old shop, before the schema helper is installed.
  function installer_paypal_preflight() {
    if (is_file(DIR_FS_INC.'security_module_schema.inc.php')) {
      require_once(DIR_FS_INC.'security_module_schema.inc.php');
    }
    if (function_exists('security_update_module_states') && function_exists('security_update_module_shop_version')) {
      try {
        $modules = security_update_module_states(security_update_module_shop_version());
      } catch (Exception $e) {
        return ERROR_UPDATE_PAYPAL_CHECK;
      }
      if ($modules['paypal'] !== 'installed') {
        return null;
      }
    } else {
      // Only the bundled 3.3.0 payment classes own these tables. Ignore similarly named add-ons.
      $classes = array(
        'paypal', 'paypalacdc', 'paypalapplepay', 'paypalbancontact', 'paypalblik', 'paypalcard',
        'paypalcart', 'paypalclassic', 'paypaleps', 'paypalexpress', 'paypalgooglepay', 'paypalideal',
        'paypallink', 'paypalmybank', 'paypalplus', 'paypalpluslink', 'paypalprzelewy', 'paypalpui',
        'paypalsepa', 'paypalsubscription', 'paypaltrustly',
      );
      $installed = defined('MODULE_PAYMENT_INSTALLED') ? explode(';', strtolower(MODULE_PAYMENT_INSTALLED)) : array();
      $registered = false;
      foreach ($classes as $class) {
        if (in_array($class.'.php', $installed, true) || defined('MODULE_PAYMENT_'.strtoupper($class).'_STATUS')) {
          $registered = true;
          break;
        }
      }
      if (!$registered) {
        return null;
      }
    }

    $table = defined('TABLE_PAYPAL_PAYMENT') ? TABLE_PAYPAL_PAYMENT : 'paypal_payment';
    $columns = xtc_db_query("SELECT COUNT(*) AS n FROM information_schema.COLUMNS
                              WHERE TABLE_SCHEMA = DATABASE()
                                AND TABLE_NAME = '".xtc_db_input($table)."'
                                AND COLUMN_NAME IN ('orders_id', 'payment_id')");
    if (!$columns || (int)xtc_db_fetch_array($columns)['n'] !== 2) {
      return ERROR_UPDATE_PAYPAL_CHECK;
    }

    // Match the system update, including empty IDs and repeated rows for a single order.
    $table = '`'.str_replace('`', '``', $table).'`';
    $duplicates = xtc_db_query("SELECT p.orders_id, MAX(p.payment_id = '') AS empty_id
                                  FROM ".$table." p
                                  JOIN (SELECT payment_id FROM ".$table."
                                      GROUP BY payment_id HAVING COUNT(*) > 1) d
                                    ON p.payment_id = d.payment_id
                              GROUP BY p.orders_id
                              ORDER BY p.orders_id LIMIT 21");
    if (!$duplicates) {
      return ERROR_UPDATE_PAYPAL_CHECK;
    }
    $ids = array();
    $empty_id = false;
    while ($row = xtc_db_fetch_array($duplicates)) {
      $ids[] = (int)$row['orders_id'];
      $empty_id = $empty_id || !empty($row['empty_id']);
    }
    if ($ids) {
      $orders = implode(', ', array_slice($ids, 0, 20));
      $message = (count($ids) === 1) ? ERROR_UPDATE_PAYPAL_SINGLE_ORDER : ERROR_UPDATE_PAYPAL_DUPLICATES;
      return sprintf($message, $orders.(count($ids) > 20 ? ' ...' : ''))
             . ($empty_id ? ' '.ERROR_UPDATE_PAYPAL_EMPTY_ID : '')
             . ' '.ERROR_UPDATE_PAYPAL_RECONCILE;
    }
    return null;
  }


  function installer_prepare_sql_plan($sql_data_array) {
    if (empty($sql_data_array)) {
      return ERROR_SQL_UPDATE_NO_FILE;
    }
    if (($_SESSION['visited']['sql_update'] ?? '') === 'pending') {
      return ERROR_SQL_UPDATE_QUEUE_READ;
    }

    $version = installer_sql_database_version();
    if (empty($version)) {
      return ERROR_SQL_UPDATE_DATABASE_VERSION;
    }
    $paypal_error = installer_paypal_preflight();
    if ($paypal_error !== null) {
      return $paypal_error;
    }
    $queue = json_encode($sql_data_array, JSON_PRETTY_PRINT);
    if ($queue === false) {
      return ERROR_SQL_UPDATE_QUEUE_WRITE;
    }

    try {
      $plan = bin2hex(random_bytes(16));
      $sql_update = array(
        'starttime' => time(),
        'num_tables' => count($sql_data_array),
        'start' => 0,
        'sql_plan' => $plan,
        'sql_database_version' => $version,
      );
      $encrypted = false;
      if (function_exists('openssl_get_cipher_methods') && function_exists('openssl_encrypt')
          && function_exists('openssl_decrypt') && in_array('aes-256-gcm', openssl_get_cipher_methods(), true)) {
        $key = random_bytes(32);
        $iv = random_bytes(12);
        $encrypted = openssl_encrypt($queue, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
      }
    } catch (Exception $e) {
      return ERROR_SQL_UPDATE_QUEUE_WRITE;
    }

    if ($encrypted !== false) {
      // A PHP request returns 404. A static server can only return authenticated ciphertext.
      $queue = '<?php http_response_code(404); exit; // '.base64_encode($iv.$tag.$encrypted);
      $path = installer_sql_queue_path($plan);
      if (!is_dir(dirname($path)) || !is_readable(dirname($path)) || !is_writable(dirname($path))) {
        return ERROR_SQL_UPDATE_QUEUE_WRITE;
      }
      $previous_umask = umask(0077);
      try {
        $file = @fopen($path, 'xb');
      } finally {
        umask($previous_umask);
      }
      if ($file === false) {
        return ERROR_SQL_UPDATE_QUEUE_WRITE;
      }
      $bytes = @fwrite($file, $queue);
      $closed = @fclose($file);
      if ($bytes !== strlen($queue) || !$closed) {
        @unlink($path);
        return ERROR_SQL_UPDATE_QUEUE_WRITE;
      }
      $sql_update['sql_key'] = $key;
    } else {
      // When OpenSSL is unavailable, the configured PHP session stores the queue privately.
      $sql_update['sql_data'] = $queue;
    }
    $sql_update['sql_hash'] = hash('sha256', $queue);
    $_SESSION['installer_sql_update'] = $sql_update;
    unset($_SESSION['visited']['system_updates'], $_SESSION['visited']['updatenow']);
    $_SESSION['visited']['sql_update'] = 'pending';
    return null;
  }


  function installer_read_sql_plan($sql_update) {
    if (isset($sql_update['sql_key'])) {
      $path = installer_sql_queue_path($sql_update['sql_plan']);
      $queue = (!is_link($path) && is_file($path)) ? @file_get_contents($path) : false;
    } else {
      $queue = $sql_update['sql_data'] ?? false;
    }
    if (!is_string($queue) || !hash_equals($sql_update['sql_hash'], hash('sha256', $queue))) {
      return null;
    }
    if (isset($sql_update['sql_key'])) {
      $prefix = '<?php http_response_code(404); exit; // ';
      $data = base64_decode(substr($queue, strlen($prefix)), true);
      if ($data === false || strlen($data) <= 28 || !function_exists('openssl_decrypt')) {
        return null;
      }
      $queue = openssl_decrypt(substr($data, 28), 'aes-256-gcm', $sql_update['sql_key'], OPENSSL_RAW_DATA,
                               substr($data, 0, 12), substr($data, 12, 16));
    }
    return is_string($queue) ? json_decode($queue, true) : null;
  }


  function installer_process_sql_plan($plan) {
    $sql_update = $_SESSION['installer_sql_update'] ?? array();
    if (!isset($sql_update['start'], $sql_update['num_tables'], $sql_update['sql_plan'], $sql_update['sql_hash'])
        || !is_string($plan) || !hash_equals($sql_update['sql_plan'], $plan)) {
      return array('error' => ERROR_SQL_UPDATE_QUEUE_READ);
    }

    if ($sql_update['start'] < $sql_update['num_tables']) {
      $version = installer_sql_database_version();
      if (!is_array($version)) {
        return array('error' => ERROR_SQL_UPDATE_DATABASE_VERSION, 'retry' => true);
      }
      if (!isset($sql_update['sql_database_version'])) {
        return array('error' => ERROR_SQL_UPDATE_QUEUE_READ);
      }
      if ($sql_update['sql_database_version'] !== $version) {
        installer_discard_sql_plan();
        return array('error' => ERROR_SQL_UPDATE_DATABASE_CHANGED);
      }

      $queue = installer_read_sql_plan($sql_update);
      $entry = $queue[$sql_update['start']] ?? null;
      if (!isset($entry['source'], $entry['sql']) || !is_string($entry['source']) || !is_string($entry['sql'])) {
        return array('error' => ERROR_SQL_UPDATE_QUEUE_READ);
      }
      $sql = base64_decode($entry['sql'], true);
      if ($sql === false) {
        return array('error' => ERROR_SQL_UPDATE_QUEUE_READ);
      }

      // The first request may arrive long after the plan was prepared.
      if ($sql_update['start'] === 0) {
        $paypal_error = installer_paypal_preflight();
        if ($paypal_error !== null) {
          return array('error' => $paypal_error, 'retry' => true);
        }
      }
      $executed = execute_sql($sql);
      if ($executed === false) {
        $log_filename = installer_log('FAILED SQL ('.$entry['source'].'): '.$sql);
      }
      $updated_version = installer_sql_database_version();
      if (!is_array($updated_version) || ($executed === false && $updated_version !== $version)) {
        // A statement may already have changed the database. Do not retry at an uncertain position.
        installer_discard_sql_plan(true);
        return array('error' => ERROR_SQL_UPDATE_DATABASE_UNKNOWN);
      }
      if ($executed === false
          && in_array($entry['source'], array('update_3.3.0_to_3.3.1.sql', 'update_3.3.1_to_3.3.2.sql'), true)) {
        return array('error' => sprintf(ERROR_SQL_UPDATE_FAILED, $log_filename), 'retry' => true);
      }

      $sql_update['sql_database_version'] = $updated_version;
      $sql_update['start'] ++;
      if ($sql_update['start'] == $sql_update['num_tables']) {
        installer_discard_sql_plan();
        unset($sql_update['sql_key'], $sql_update['sql_data']);
        $_SESSION['visited']['sql_update'] = 'sql_update';
      }
      $_SESSION['installer_sql_update'] = $sql_update;
    }

    $sec = time() - $sql_update['starttime'];
    return array(
      'aufruf' => $sql_update['start'],
      'nr' => $sql_update['start'],
      'num_tables' => $sql_update['num_tables'],
      'time' => sprintf('%d:%02d Min.', floor($sec/60), $sec % 60),
    );
  }
