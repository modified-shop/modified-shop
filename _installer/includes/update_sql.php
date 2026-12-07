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
    unset($_SESSION['visited']['system_updates'], $_SESSION['visited']['updatenow']);
    $_SESSION['visited']['sql_update'] = 'pending';
    unset($_SESSION['db_update']);
    if (!empty($sql_data_array) && !is_link($sql_queue)) {
      $queue_content = json_encode(array_map('base64_encode', $sql_data_array), JSON_PRETTY_PRINT);
      if (@file_put_contents($sql_queue, $queue_content, LOCK_EX) === strlen($queue_content)) {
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
      $queue = ($queue_content === false) ? null : json_decode($queue_content, true);
      if (!is_array($queue) || !isset($queue[$db_update['start']]) || !is_string($queue[$db_update['start']])
          || $db_update['sql_hash'] !== hash('sha256', $queue_content)) {
        echo json_encode(array('error' => ERROR_SQL_UPDATE_NO_FILE));
        exit();
      }

      $sql = base64_decode($queue[$db_update['start']], true);
      if ($sql === false || execute_sql($sql) === false) {
        echo json_encode(array('error' => ERROR_SQL_UPDATE_FAILED, 'retry' => true));
        exit();
      }

      $db_update['start'] ++;
      if ($db_update['start'] == $db_update['num_tables']) {
        $_SESSION['visited']['sql_update'] = 'sql_update';
      }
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
