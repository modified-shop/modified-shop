<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/
  
  
  include(DIR_FS_INSTALLER.'includes/update_data.php');
  require_once(DIR_FS_INSTALLER.'includes/update_security.php');
    
  if (isset($_SESSION['db_update'])) {
    $db_update = $_SESSION['db_update'];
  }
  
  
  if ($action == 'updatenow') {
    $db_update = array();
    unset($_SESSION['db_update']);
    
    $db_update['starttime'] = time();
    $db_update['num_tables'] = count($modified_sql_array);
    $db_update['ready'] = 0;
    $db_update['step'] = 1;
    $db_update['start'] = 0;

    installer_check_security_files();
    $security_phase = installer_update_security_phase();
    if ($security_phase !== 'complete' && $security_phase !== 'system') {
      installer_update_sequence_error();
    }
    $db_update['security_331'] = ($security_phase === 'system');
    unset($_SESSION['visited']['updatenow']);
    $_SESSION['db_update'] = $db_update;
    
    // drop table
    foreach ($modified_drop_table_array as $table) {
      installer_update_structure_query("DROP TABLE IF EXISTS ".$table);
    }
    if (!$db_update['security_331']) {
      installer_update_structure_query("TRUNCATE `sessions`");
    }
    clear_dir(DIR_FS_DOCUMENT_ROOT.'cache/');
    clear_dir(DIR_FS_DOCUMENT_ROOT.'templates_c/');
  }
  
  if ($action == 'doupdate'
      && $db_update['num_tables'] > $db_update['start']
      )
  {
    // update table
    for ($j=$db_update['start']; $j<($db_update['start'] + $db_update['step']); $j++) {
  
      $sql_array = array_slice($modified_sql_array, $j, $db_update['step']);

      foreach ($sql_array as $table => $data) {
  
        $data['create'] = get_sql_create_data($table);

        if ($data['create'] != '') {
          if (xtc_db_num_rows(installer_update_structure_query("SHOW TABLES LIKE '".$table."'")) != '1') { 
            installer_update_structure_query(str_replace('_mod_', '', $data['create']));
          } else {
  
            // create temp table
            installer_update_structure_query("DROP TABLE IF EXISTS `_mod_".$table."`");
            installer_update_structure_query($data['create']);

            // drop column
            $table_exists = array();
            $describe_query = installer_update_structure_query("DESCRIBE `".$table."`");
            while ($describe = xtc_db_fetch_array($describe_query)) {
              $table_exists[$describe['Field']] = $describe;      
            }

            if (isset($data['drop'])) {
              if (isset($data['drop']['col']) && is_array($data['drop']['col'])) {
                foreach ($data['drop']['col'] as $column) {
                  if (isset($table_exists[$column])) {
                    installer_update_structure_query("ALTER TABLE ".$table." DROP ".$column);
                    installer_log('Table '.$table.' Column '.$column.' DELETED');
                  }
                }
              }
            }
    
            // update/add column
            $table_exists = array();
            $describe_query = installer_update_structure_query("DESCRIBE `".$table."`");
            while ($describe = xtc_db_fetch_array($describe_query)) {
              $table_exists[$describe['Field']] = $describe;      
            }
              
            $count = 0;
            $table_check = array();
            $describe_query = installer_update_structure_query("DESCRIBE `_mod_".$table."`");
            while ($describe = xtc_db_fetch_array($describe_query)) {
              $table_check[$describe['Field']] = $describe;
      
              $table_check_pos[$describe['Field']] = $count;
              $table_check_pos[$count] = $describe['Field'];     
              $count ++;
            }
            
            $result_table = array_diff_assoc_recursive($table_check, $table_exists);

            if (count($result_table) < 1) {
              installer_log('Table '.$table.' OK');
            } else {
              $cnt = 0;
              foreach ($result_table as $key => $value) {
                if (isset($table_exists[$key])) {
                  // The system update widens these fields without narrowing custom definitions.
                  if (isset($result_table[$key]['Type'])
                      && !in_array($key, isset($data['preserve_type']) ? $data['preserve_type'] : array(), true)
                      ) {
                    $cnt ++;
                    installer_update_structure_query("ALTER TABLE `".$table."` MODIFY `".$key."` ".$table_check[$key]['Type'].(($table_check[$key]['Default'] != '') ? " DEFAULT '".$table_check[$key]['Default']."'" : "").((strtolower($table_check[$key]['Null']) == 'no') ? " NOT NULL" : "").(($table_check[$key]['Extra'] != '') ? " ".$table_check[$key]['Extra'] : ""));
                  }
                } else {
                  if (isset($data['rename']) && isset($data['rename'][$key])) {
                    $cnt ++;
                    installer_update_structure_query("ALTER TABLE `".$table."` CHANGE `".$data['rename'][$key]."` ".$key." ".$table_check[$key]['Type'].(($table_check[$key]['Default'] != '') ? " DEFAULT '".$table_check[$key]['Default']."'" : "").((strtolower($table_check[$key]['Null']) == 'no') ? " NOT NULL" : "").(($table_check[$key]['Extra'] != '') ? " ".$table_check[$key]['Extra'] : ""));
                  } else {
                    $cnt ++;
                    installer_update_structure_query("ALTER TABLE `".$table."` ADD `".$key."` ".$table_check[$key]['Type'].(($table_check[$key]['Default'] != '') ? " DEFAULT '".$table_check[$key]['Default']."'" : "").((strtolower($table_check[$key]['Null']) == 'no') ? " NOT NULL" : "").(($table_check[$key]['Extra'] != '') ? " ".(($table_check[$key]['Extra'] == 'auto_increment') ? 'PRIMARY KEY '.$table_check[$key]['Extra'] : $table_check[$key]['Extra']) : "").(($table_check_pos[$key] > 0) ? " AFTER `".$table_check_pos[($table_check_pos[$key] - 1)]."`" : " FIRST"));
                  }
                }
              }
              if ($cnt > 0) {
                installer_log('Table '.$table.' UPDATED');
              } else {
                installer_log('Table '.$table.' OK');
              }
            }
        
            // drop index
            $table_idx_exists = array();
            $index_query = installer_update_structure_query("SHOW INDEX FROM `".$table."`");
            while ($index = xtc_db_fetch_array($index_query)) {
              unset($index['Table']);
              unset($index['Cardinality']);
              $table_idx_exists[$index['Key_name']][] = $index;      
            }

            if (isset($data['drop'])) {
              if (isset($data['drop']['idx']) && is_array($data['drop']['idx'])) {
                foreach ($data['drop']['idx'] as $index) {
                  if (isset($table_idx_exists[$index])) {
                    installer_update_structure_query("ALTER TABLE `".$table."`".((strtoupper($index) == 'PRIMARY') ? " DROP PRIMARY KEY" : " DROP INDEX `".$index."`"));
                    installer_log('Table '.$table.' Index '.$index.' DELETED');
                  }
                }
              }
            }

            // add index
            $table_idx_check = array();
            $index_query = installer_update_structure_query("SHOW INDEX FROM `_mod_".$table."`");
            while ($index = xtc_db_fetch_array($index_query)) {
              unset($index['Table']);
              unset($index['Cardinality']);
              $table_idx_check[$index['Key_name']][] = $index;      
            }

            $table_idx_exists = array();
            $index_query = installer_update_structure_query("SHOW INDEX FROM `".$table."`");
            while ($index = xtc_db_fetch_array($index_query)) {
              unset($index['Table']);
              unset($index['Cardinality']);
              $table_idx_exists[$index['Key_name']][] = $index;      
            }

            $result_index = array_diff_assoc_recursive($table_idx_check, $table_idx_exists);

            if (count($result_index) < 1) {
              installer_log('Table '.$table.' Index OK');
            } else {
              foreach ($result_index as $key => $value) {
                if (isset($value[0])
                    && array_key_exists('Key_name', $value[0]) 
                    && !isset($table_idx_exists[$value[0]['Key_name']])
                    )
                {
                  $index_array = array();
                  for ($i=0, $n=count($value); $i<$n; $i++) {
                    $index_array[] = $value[$i]['Column_name'];
                  }
                  $index_error = false;
                  if ($value[0]['Non_unique'] == '0') {
                    $check_query = installer_update_structure_query("SELECT ".implode(", ", $index_array)." 
                                                   FROM `".$table."`
                                               GROUP BY ".implode(", ", $index_array)."
                                                 HAVING COUNT(*) > 1");
                    if (xtc_db_num_rows($check_query) > 0) {
                      $index_error = true;
                      installer_log('Table '.$table.' Index '.$value[0]['Key_name'].' NOT POSSIBLE', E_USER_WARNING);
                    }
                  }
                  if ($index_error === false) {
                    installer_update_structure_query("ALTER TABLE `".$table."` ADD ".((strtoupper($value[0]['Key_name']) == 'PRIMARY') ? 'PRIMARY KEY' : (($value[0]['Non_unique'] == '0') ? "UNIQUE" : "KEY")." ".$value[0]['Key_name'])." (".implode(", ", $index_array).")");
                    installer_log('Table '.$table.' Index '.$value[0]['Key_name'].' UPDATED');
                  }
                }
              }
            }
          
            // delete temp table
            installer_update_structure_query("DROP TABLE IF EXISTS `_mod_".$table."`");
          }
        } else {
          installer_log('Table '.$table.' structure NOT FOUND', E_USER_WARNING);
        }
      }
    }
    
    if (!empty($db_update['security_331']) && $db_update['start'] + 1 >= $db_update['num_tables']) {
      installer_check_security_files();
      try {
        installer_finish_security_update();
        $_SESSION['visited']['updatenow'] = 'updatenow';
      } catch (Exception $e) {
        unset($_SESSION['visited']['updatenow']);
        http_response_code(409);
        exit(sprintf(TEXT_UPDATE_SECURITY_DATA_ERROR, htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')).' '.TEXT_UPDATE_SECURITY_SEQUENCE);
      }
    }
    $db_update['start'] ++;
    $_SESSION['db_update'] = $db_update;
    
    $sec = time() - $db_update['starttime']; 
    $time = sprintf('%d:%02d Min.', floor($sec/60), $sec % 60);
    
    $json_output = array();
    $json_output['aufruf'] = $db_update['start'];
    $json_output['nr'] = $db_update['start'];
    $json_output['num_tables'] = $db_update['num_tables'];
    $json_output['time'] = $time;
    $json_output['actual_table'] = $table;
    
    $json_output = json_encode($json_output);
    echo $json_output;
    exit();
  }
