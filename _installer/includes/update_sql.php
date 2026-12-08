<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  $sql_queue = DIR_FS_INSTALLER.'update/complete.sql';
  if ($action == 'processnow') {
    unset($_SESSION['db_update']);
    if (!empty($sql_data_array) && !is_link($sql_queue)) {
      $queue_content = json_encode($sql_data_array, JSON_PRETTY_PRINT);
      if (is_string($queue_content) && @file_put_contents($sql_queue, $queue_content, LOCK_EX) === strlen($queue_content)) {
        $_SESSION['db_update'] = array(
          'starttime' => time(),
          'num_tables' => count($sql_data_array),
          'ready' => 0,
          'step' => 1,
          'start' => 0,
          'sql_hash' => hash('sha256', $queue_content),
        );
      }
    }
  }

  if ($action == 'sql_update_process') {
    $db_update = $_SESSION['db_update'] ?? array();
    if (!isset($db_update['start'], $db_update['num_tables'], $db_update['sql_hash'])) {
      echo json_encode(array('error' => ERROR_SQL_UPDATE_NO_FILE));
      exit();
    }

    if ($db_update['start'] < $db_update['num_tables']) {
      $queue_content = is_file($sql_queue) && !is_link($sql_queue) ? @file_get_contents($sql_queue) : false;
      if ($queue_content === false || $db_update['sql_hash'] !== hash('sha256', $queue_content)) {
        echo json_encode(array('error' => ERROR_SQL_UPDATE_NO_FILE));
        exit();
      }

      $queue = json_decode($queue_content, true);
      $entry = $queue[$db_update['start']] ?? null;
      if (!is_string($entry['source'] ?? null) || !is_string($entry['sql'] ?? null)) {
        echo json_encode(array('error' => ERROR_SQL_UPDATE_NO_FILE));
        exit();
      }

      $sql = base64_decode($entry['sql'], true);
      if ($sql === false) {
        echo json_encode(array('error' => ERROR_SQL_UPDATE_NO_FILE));
        exit();
      }

      if (execute_sql($sql) === false) {
        $log_filename = installer_log('FAILED SQL ('.$entry['source'].'): '.$sql);
        // Historical migration files expect the installer to continue after a statement fails.
        if ($entry['source'] === 'update_3.3.0_to_3.3.1.sql') {
          echo json_encode(array('error' => sprintf(ERROR_SQL_UPDATE_FAILED, $log_filename), 'retry' => true));
          exit();
        }
      }

      $db_update['start'] ++;
      $_SESSION['db_update'] = $db_update;
    }

    $sec = time() - $db_update['starttime']; 
    $time = sprintf('%d:%02d Min.', floor($sec/60), $sec % 60);

    $json_output = array();
    $json_output['aufruf'] = $db_update['start'];
    $json_output['nr'] = $db_update['start'];
    $json_output['num_tables'] = $db_update['num_tables'];
    $json_output['time'] = $time;

    $json_output = json_encode($json_output);
    echo $json_output;
    exit();
  }
