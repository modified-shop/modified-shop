<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  $sql_update = $_SESSION['installer_sql_update'] ?? array();
  if ($action == 'processnow') {
    $sql_prepared = false;
    if (!empty($sql_data_array) && ($sql_update['start'] ?? 0) >= ($sql_update['num_tables'] ?? 0)) {
      $queue_content = json_encode(array_map('base64_encode', $sql_data_array), JSON_PRETTY_PRINT);
      $temp_dir = realpath(sys_get_temp_dir());
      if (is_string($queue_content) && $temp_dir !== false) {
        $sql_plan = bin2hex(random_bytes(16));
        $sql_queue = @tempnam($temp_dir, 'modified-sql-');
        if ($sql_queue !== false) {
          if (@file_put_contents($sql_queue, $queue_content, LOCK_EX) === strlen($queue_content)) {
            $sql_update = array(
              'starttime' => time(),
              'num_tables' => count($sql_data_array),
              'start' => 0,
              'sql_plan' => $sql_plan,
              'sql_queue' => $sql_queue,
              'sql_hash' => hash('sha256', $queue_content),
            );
            $_SESSION['installer_sql_update'] = $sql_update;
            unset($_SESSION['visited']['system_updates'], $_SESSION['visited']['updatenow']);
            $_SESSION['visited']['sql_update'] = 'pending';
            $sql_prepared = true;
          } else {
            @unlink($sql_queue);
          }
        }
      }
    }
  }

  if ($action == 'sql_update_process') {
    $sql_plan = $_GET['sql_plan'] ?? null;
    if (!isset($sql_update['start'], $sql_update['num_tables'], $sql_update['sql_plan'], $sql_update['sql_hash'])
        || !is_string($sql_plan) || !hash_equals($sql_update['sql_plan'], $sql_plan)) {
      echo json_encode(array('error' => ERROR_SQL_UPDATE_NO_FILE));
      exit();
    }

    if ($sql_update['start'] < $sql_update['num_tables']) {
      $sql_queue = $sql_update['sql_queue'] ?? '';
      $queue_content = $sql_queue !== '' && !is_link($sql_queue) && is_file($sql_queue)
                       ? @file_get_contents($sql_queue) : false;
      $queue = ($queue_content === false) ? null : json_decode($queue_content, true);
      if (!is_array($queue) || !isset($queue[$sql_update['start']]) || !is_string($queue[$sql_update['start']])
          || $sql_update['sql_hash'] !== hash('sha256', $queue_content)) {
        echo json_encode(array('error' => ERROR_SQL_UPDATE_NO_FILE));
        exit();
      }

      $sql = base64_decode($queue[$sql_update['start']], true);
      if ($sql === false || execute_sql($sql) === false) {
        echo json_encode(array('error' => ERROR_SQL_UPDATE_FAILED, 'retry' => true));
        exit();
      }

      $sql_update['start'] ++;
      if ($sql_update['start'] == $sql_update['num_tables']) {
        @unlink($sql_queue);
        unset($sql_update['sql_queue']);
        $_SESSION['visited']['sql_update'] = 'sql_update';
      }
      $_SESSION['installer_sql_update'] = $sql_update;
    }

    $sec = time() - $sql_update['starttime'];
    $time = sprintf('%d:%02d Min.', floor($sec/60), $sec % 60);

    $json_output = array();
    $json_output['aufruf'] = $sql_update['start'];
    $json_output['nr'] = $sql_update['start'];
    $json_output['num_tables'] = $sql_update['num_tables'];
    $json_output['time'] = $time;

    $json_output = json_encode($json_output);
    echo $json_output;
    exit();
  }
