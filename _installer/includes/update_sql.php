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


  function installer_remove_abandoned_sql_plans() {
    // every statement of a running plan renews the time of its file, see installer_read_sql_plan()
    $limit = time() - 86400;
    // not glob(): it would read characters like [ ] * ? in the installation path as a pattern
    $files = @scandir(DIR_FS_INSTALLER.'update/');
    foreach (is_array($files) ? $files : array() as $file) {
      $path = DIR_FS_INSTALLER.'update/'.$file;
      if (preg_match('/^modified-sql-[a-f0-9]{32}\.php$/D', $file) && is_file($path) && !is_link($path)) {
        $time = @filemtime($path);
        if ($time !== false && $time < $limit) {
          @unlink($path);
        }
      }
    }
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
      unset($_SESSION['visited']['sql_update'], $_SESSION['visited']['sql_update_origin']);
    }
  }


  function installer_prepare_sql_plan($sql_data_array, $origin = 'update') {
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
    $queue = json_encode($sql_data_array, JSON_PRETTY_PRINT);
    if ($queue === false) {
      return ERROR_SQL_UPDATE_QUEUE_WRITE;
    }
    // The plan this session just finished, offered again at the version it ended on: stop once, a new start runs it.
    $repeat = hash('sha256', $queue);
    $finished = $_SESSION['installer_sql_update'] ?? array();
    if (isset($finished['sql_repeat'], $finished['start'], $finished['num_tables'], $finished['sql_database_version'])
        && $finished['start'] == $finished['num_tables'] && $finished['sql_database_version'] === $version
        && hash_equals($finished['sql_repeat'], $repeat)) {
      unset($_SESSION['installer_sql_update'], $_SESSION['visited']['sql_update'], $_SESSION['visited']['system_updates'], $_SESSION['visited']['updatenow']);
      return sprintf(ERROR_SQL_UPDATE_INCOMPLETE, installer_log('SQL UPDATE PLAN REPEATS THE FINISHED PLAN AT '.$version[1]));
    }
    installer_remove_abandoned_sql_plans();

    try {
      $plan = bin2hex(random_bytes(16));
      $sql_update = array(
        'starttime' => time(),
        'num_tables' => count($sql_data_array),
        'start' => 0,
        'sql_plan' => $plan,
        'sql_database_version' => $version,
        'sql_repeat' => $repeat,
        // the statements stay in the encoding of the update files until they run
        'sql_charset' => 'ISO-8859-1',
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
    // the autoupdate continues only a plan it built itself at step 5
    $_SESSION['visited']['sql_update_origin'] = $origin;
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
      // a plan in use is not abandoned
      @touch($path);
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
      // A database conversion can change the connection charset while the plan waits.
      if (isset($sql_update['sql_charset']) && strpos(DB_SERVER_CHARSET, 'utf8') !== false) {
        $sql = encode_utf8($sql, $sql_update['sql_charset'], true);
      }

      // This file writes its version row first. The marker row keeps it unfinished for a new session until its last statement ran.
      $marked_file = ($entry['source'] === 'update_3.3.0_to_3.3.1.sql');
      if ($marked_file && !installer_sql_update_marker(true)) {
        return array('error' => sprintf(ERROR_SQL_UPDATE_FAILED, installer_log('FAILED SQL: MARKER FOR '.$entry['source'])), 'retry' => true);
      }

      $executed = null;
      $written = false;
      // A version row that exists already is not written again (UNIQUE idx_version, no duplicate on a replay).
      if (preg_match('/^INSERT\s+INTO\s+`?database_version`?\s*\(\s*`?version`?\s*,\s*`?date_added`?\s*\)\s*VALUES\s*\(\s*\'([^\'`\\\\]+)\'\s*,\s*NOW\(\)\s*\)\s*;?$/iD', $sql, $version_row)) {
        $exists_query = xtc_db_query("SELECT 1 FROM ".TABLE_DATABASE_VERSION." WHERE version = '".xtc_db_input($version_row[1])."' LIMIT 1");
        if ($exists_query === false) {
          $executed = false;
        } elseif (xtc_db_num_rows($exists_query) > 0) {
          installer_log('NOT EXECUTED SQL: '.$sql);
          $executed = true;
        }
      }
      if ($executed === null) {
        $executed = execute_sql($sql, $written);
      }
      if ($executed === false) {
        $log_filename = installer_log('FAILED SQL ('.$entry['source'].'): '.$sql);
        if (!$written) {
          // a check query failed before anything was written: keep the position for a retry
          return array('error' => sprintf(ERROR_SQL_UPDATE_FAILED, $log_filename), 'retry' => true);
        }
      }
      // Only a written statement that names the version table can change the version.
      $updated_version = $version;
      if ($written && stripos($sql, 'database_version') !== false) {
        $updated_version = installer_sql_database_version();
        if (!is_array($updated_version) || ($executed === false && $updated_version !== $version)) {
          // The statement may already have changed the version. Do not retry at an uncertain position.
          installer_discard_sql_plan(true);
          return array('error' => ERROR_SQL_UPDATE_DATABASE_UNKNOWN);
        }
      }
      // Files from 3.3.0 on stop at a failed statement. Older files expect some statements to fail,
      // but not the one that writes the version: without it a finished plan would start again.
      if ($executed === false
          && (preg_match('/^\s*(?:(?:INSERT|REPLACE)\s+INTO|UPDATE)\s+`?database_version`?[\s(]/i', $sql)
              || (preg_match('/^update_([0-9]+(?:\.[0-9]+)+)_to_/', $entry['source'], $source_version)
                  && version_compare($source_version[1], '3.3.0', '>=')))) {
        return array('error' => sprintf(ERROR_SQL_UPDATE_FAILED, $log_filename), 'retry' => true);
      }

      // After the last statement of the file the marker goes; if that fails, the retry runs this repeatable statement again.
      $next = $queue[$sql_update['start'] + 1] ?? null;
      if ($marked_file && ($next['source'] ?? '') !== $entry['source'] && !installer_sql_update_marker(false)) {
        return array('error' => sprintf(ERROR_SQL_UPDATE_FAILED, installer_log('FAILED SQL: MARKER FOR '.$entry['source'])), 'retry' => true);
      }

      $sql_update['sql_database_version'] = $updated_version;
      $sql_update['start'] ++;
      if ($sql_update['start'] == $sql_update['num_tables']) {
        installer_discard_sql_plan();
        unset($sql_update['sql_key'], $sql_update['sql_data']);
        // The plan ends at the version of its last file; below it the next page would build the same plan again.
        if (preg_match('/_to_([0-9]+(?:\.[0-9]+)+)\.sql$/', $entry['source'], $target)
            && version_compare(preg_replace('/[^0-9\.]/', '', $updated_version[1] ?? ''), $target[1], '<')) {
          $sql_update['sql_error'] = sprintf(ERROR_SQL_UPDATE_INCOMPLETE, installer_log('SQL UPDATE ENDED AT '.($updated_version[1] ?? '').' BELOW '.$target[1]));
          // the error was shown, so a new start runs the plan without the repeat stop
          unset($sql_update['sql_repeat']);
          $_SESSION['installer_sql_update'] = $sql_update;
          return array('error' => $sql_update['sql_error']);
        }
        $_SESSION['visited']['sql_update'] = 'sql_update';
      }
      $_SESSION['installer_sql_update'] = $sql_update;
    } elseif (isset($sql_update['sql_error'])) {
      return array('error' => $sql_update['sql_error']);
    }

    $sec = time() - $sql_update['starttime'];
    return array(
      'aufruf' => $sql_update['start'],
      'nr' => $sql_update['start'],
      'num_tables' => $sql_update['num_tables'],
      'time' => sprintf('%d:%02d Min.', floor($sec/60), $sec % 60),
    );
  }
