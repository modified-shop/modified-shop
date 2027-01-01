<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/


  function scanDirectories($dir, $data_array) {
    if (!is_array($data_array)) {
      $data_array = array(
        'dirs' => array(),
        'files' => array(),
      );
    }

    foreach ((new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir))) as $file) {
      $filename = str_replace(DIR_FS_CATALOG, '', $file->getPathname());
      $filename = rtrim($filename, '.');
         
      if (is_file($file->getPathname()) !== false) {
        $data_array['files'][] = $filename;
      } else {
        if (!in_array($filename, $data_array['dirs'])) {
          $data_array['dirs'][] = $filename;
        }
      }
    }
    
    return $data_array;
  }
  
  
  function is_make_writeable($filename) {
    return (
      is_writable($filename)
      ? true
      : ( @chmod($filename, CHMOD_WRITEABLE) && is_writable($filename)
          ? true
          : false
        )
    );
  }
  

  function is_make_nonwriteable($filename) {
    return (
      !is_writable($filename)
      ? true
      : ( @chmod($filename, CHMOD_NONWRITEABLE) && !is_writable($filename)
          ? true
          : false
        )
    );
  }

  
  /**
   * installer_check_installed_modules()
   *
   * the lists of installed modules end up in include paths
   *
   * @param string $key configuration key
   * @param string $value configuration value
   * @return string the value, for a module list only its plain file names
   */
  function installer_check_installed_modules($key, $value) {
    static $keys = array(
      'MODULE_CATEGORIES_INSTALLED' => true,
      'MODULE_CHECKOUT_INSTALLED' => true,
      'MODULE_EXPORT_INSTALLED' => true,
      'MODULE_MAIN_INSTALLED' => true,
      'MODULE_ORDER_INSTALLED' => true,
      'MODULE_ORDER_TOTAL_INSTALLED' => true,
      'MODULE_PAYMENT_INSTALLED' => true,
      'MODULE_PRODUCT_INSTALLED' => true,
      'MODULE_SHIPPING_INSTALLED' => true,
      'MODULE_SHOPPING_CART_INSTALLED' => true,
      'MODULE_SYSTEM_INSTALLED' => true,
      'MODULE_XTCPRICE_INSTALLED' => true,
    );

    if (!isset($keys[$key]) || !is_string($value) || $value == '') {
      return $value;
    }

    $modules = array();
    foreach (explode(';', $value) as $module) {
      if (preg_match('/^[A-Za-z0-9_]+\.php$/D', $module)) {
        $modules[] = $module;
      }
    }

    return implode(';', $modules);
  }


  /**
   * get_update_request()
   *
   * @param mixed $response answer of the support endpoint
   * @return array|false recipient, subject and message of the update request, false if the answer does not fit
   */
  function get_update_request($response) {
    if (!is_array($response)
        || !isset($response['mail'], $response['stack'])
        || !is_array($response['mail'])
        || !is_array($response['stack'])
        || !isset($response['mail']['address'])
        || !is_string($response['mail']['address'])
        || !preg_match('/^[A-Za-z0-9._%+-]+@modified-shop\.org$/D', $response['mail']['address'])
        )
    {
      return false;
    }

    $request = array('address' => $response['mail']['address']);

    foreach (array('name', 'templatesubject') as $key) {
      $value = ((isset($response['mail'][$key]) && is_string($response['mail'][$key])) ? $response['mail'][$key] : '');
      $request[$key] = preg_replace('/[\x00-\x1F\x7F]+/', ' ', strip_tags($value));
    }

    // the message keeps its entities, anything else is text
    $success = ((isset($response['stack']['success']) && is_string($response['stack']['success'])) ? $response['stack']['success'] : '');
    $request['success'] = htmlspecialchars(strip_tags($success), ENT_QUOTES, 'UTF-8', false);

    return $request;
  }


  function rrmdir($dir) {
    global $unlinked_files, $error;
    
    $dir = rtrim($dir, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
    // a link is removed itself, its target stays untouched
    if (is_link(DIR_FS_DOCUMENT_ROOT.rtrim($dir, DIRECTORY_SEPARATOR))) {
      if (unlink(DIR_FS_DOCUMENT_ROOT.rtrim($dir, DIRECTORY_SEPARATOR)) === true) {
        $unlinked_files['success']['dir'][] = $dir;
      } else {
        $unlinked_files['error']['dir'][] = $dir;
        $error = true;
      }
      return;
    }
    $files = new DirectoryIterator(DIR_FS_DOCUMENT_ROOT.$dir);
    
    foreach ($files as $file) {
      $filename = $file->getFilename();
    
      if ($file->isDot() === false) {
        if(is_dir(DIR_FS_DOCUMENT_ROOT.$dir.$filename)) {
          rrmdir($dir.$filename);
        } else {
          if (unlink(DIR_FS_DOCUMENT_ROOT.$dir.$filename) === true) {
            $unlinked_files['success']['files'][] = $filename;
          } else {
            $unlinked_files['error']['files'][] = $filename;
            $error = true;
          }
        }
      }
    }

    if (rmdir(DIR_FS_DOCUMENT_ROOT.$dir) === true) {
      $unlinked_files['success']['dir'][] = $dir;
    } else {
      $unlinked_files['error']['dir'][] = $dir;
      $error = true;
    }
  }
  
  
  // both use the checks of admin/includes/functions/db_functions.php where the files of the shop have them already
  function check_schema($entry) {
    $schema = glob(DIR_FS_BACKUP . $entry . "/schema.{sql,sql.gz,gz,zip}", GLOB_BRACE);
    if (isset($schema[0]) && (!function_exists('backup_entry_path') || backup_entry_path(basename($schema[0]), $entry) !== false)) return basename($schema[0]);
  }


  function calculate_filesize($entry) {
    if (!function_exists('backup_entry_stat')) {
      if (is_dir(DIR_FS_BACKUP . $entry)) {
        $total = 0;
        foreach (glob(DIR_FS_BACKUP . $entry . "/*.{sql,gz,zip}", GLOB_BRACE) as $files) {
          $total += filesize($files);
        }
        return number_format($total);
      }
      return number_format(filesize(DIR_FS_BACKUP . $entry));
    }
    $stat = backup_entry_stat($entry);
    if ($stat !== false && $stat['is_dir']) {
      return number_format(backup_folder_size($entry, array('sql', 'gz', 'zip')));
    }
    return number_format(($stat !== false && $stat['is_file']) ? $stat['size'] : 0);
  }


  function remove_comments($sql, $remark) {
    $lines = explode("\n", $sql);
    $sql = '';
        
    $linecount = count($lines);
    $output = '';

    for ($i = 0; $i < $linecount; $i++)  {
      if (($i != ($linecount - 1)) || (strlen($lines[$i]) > 0)) {      
        if (isset($lines[$i][0]) && $lines[$i][0] != $remark) {
          $output .= $lines[$i] . "\n";
        } else {
          $output .= "\n";
        }
        $lines[$i] = '';
      }
    }      
    return $output;
  }
  
  
  function split_sql_file($sql, $delimiter) {

    //first remove comments
    $sql = remove_comments($sql, '#');
  
    // Split up our string into "possible" SQL statements.
    $tokens = explode($delimiter, $sql);

    $sql = '';
    $output = array();
    $matches = array();
  
    $token_count = count($tokens);
    for ($i = 0; $i < $token_count; $i++) {
  
      // Don't wanna add an empty string as the last thing in the array.
      if (($i != ($token_count - 1)) || (strlen($tokens[$i] > 0))) {
          
        // This is the total number of single quotes in the token.
        $total_quotes = preg_match_all("/'/", $tokens[$i], $matches);
        // Counts single quotes that are preceded by an odd number of backslashes, 
        // which means they're escaped quotes.
        $escaped_quotes = preg_match_all("/(?<!\\\\)(\\\\\\\\)*\\\\'/", $tokens[$i], $matches);
       
        $unescaped_quotes = $total_quotes - $escaped_quotes;
      
        // If the number of unescaped quotes is even, then the delimiter did NOT occur inside a string literal.
        if (($unescaped_quotes % 2) == 0) {
          // It's a complete sql statement.
          $output[] = trim($tokens[$i]);
          $tokens[$i] = '';
        } else {
          // incomplete sql statement. keep adding tokens until we have a complete one.
          // $temp will hold what we have so far.
          $temp = $tokens[$i] . $delimiter;
          $tokens[$i] = '';
        
          $complete_stmt = false;
        
          for ($j = $i + 1; (!$complete_stmt && ($j < $token_count)); $j++) {
            // This is the total number of single quotes in the token.
            $total_quotes = preg_match_all("/'/", $tokens[$j], $matches);
            // Counts single quotes that are preceded by an odd number of backslashes, 
            // which means they're escaped quotes.
            $escaped_quotes = preg_match_all("/(?<!\\\\)(\\\\\\\\)*\\\\'/", $tokens[$j], $matches);
         
            $unescaped_quotes = $total_quotes - $escaped_quotes;
         
            if (($unescaped_quotes % 2) == 1) {
              // odd number of unescaped quotes. In combination with the previous incomplete
              // statement(s), we now have a complete statement. (2 odds always make an even)
              $output[] = trim($temp . $tokens[$j]);
      
              $tokens[$j] = '';
              $temp = '';
            
              $complete_stmt = true;
              $i = $j;
            } else {
              // even number of unescaped quotes. We still don't have a complete statement. 
              // (1 odd and 1 even always make an odd)
              $temp .= $tokens[$j] . $delimiter;
              $tokens[$j] = '';
            }
          }
        }
      }
    }
    
    return $output;
  }
  
  
  function sql_update($file, $plain = false, $encode = true) {
    if ($plain === false) {
      $sql_file = @file_get_contents($file);
      if ($sql_file === false) {
        return array();
      }
    } else {
      $sql_file = $file;
    }
    $sql_array = split_sql_file($sql_file, ';');
    
    $sql_data_array = array();
    foreach ($sql_array as $sql) {
      if ($encode === true && strpos(DB_SERVER_CHARSET, 'utf8') !== false) {
        $sql = encode_utf8($sql, 'ISO-8859-1', true);
      }
      $sql_data_array[] = trim($sql);
    }
    
    return $sql_data_array;
  }


  function installer_load_update_sql($sql_files) {
    $sql_data_array = array();
    foreach ($sql_files as $name) {
      $path = DIR_FS_INSTALLER.'update/'.$name;
      if (!is_file($path) || is_link($path) || !is_readable($path)) {
        return array();
      }
      // as in the file: the runner encodes a statement for the connection when it runs it
      $sql_data = sql_update($path, false, false);
      if (empty($sql_data)) {
        return array();
      }
      foreach ($sql_data as $sql) {
        $sql_data_array[] = array('source' => $name, 'sql' => base64_encode($sql));
      }
    }
    return $sql_data_array;
  }
  
  
  function execute_sql($sql, &$written = null) {
    static $database_tables;

    // true once a write query is sent; a failed check query before it writes nothing
    $written = false;

    if ($sql === '') {
      return true;
    }
    
    if (!isset($database_tables)) {
      $tables_query = xtc_db_query("SHOW TABLES");
      if ($tables_query === false) {
        return false;
      }
      $database_tables = array();
      while ($tables = xtc_db_fetch_array($tables_query)) {
        // the column name carries the database name, whose case the server may change
        $database_tables[] = reset($tables);
      }
    }
    
    $execute = true;
    if (preg_match('#[\\\z\s]?(?:ALTER TABLE){1}[\\\Z\s]+([^ ]*)[\\\z\s]+(?:ADD PRIMARY KEY){1}[\\\z\s]+(.*)#', $sql, $matches)) {
      $table = preg_replace("'[\r\n\s]+'", '', str_replace('`', '', $matches[1]));
      
      if (in_array($table, $database_tables)) {
        $check_query = xtc_db_query("SHOW KEYS FROM `".$table."` WHERE Key_name = 'PRIMARY'");
        if ($check_query === false) {
          return false;
        }
        if (xtc_db_num_rows($check_query) > 0) {
          $add_sql = "ALTER TABLE `".$table."` DROP PRIMARY KEY";
          $written = true;
          if (xtc_db_query($add_sql) === false) {
            return false;
          }
          installer_log('EXECUTED SQL: '.$add_sql);
        }
      }
    } elseif (preg_match('#[\\\z\s]?(?:ALTER TABLE){1}[\\\Z\s]+([^ ]*)[\\\z\s]+(?:ADD UNIQUE KEY|ADD UNIQUE){1}[\\\z\s]+([^ ]*)[\\\z\s]+(.*)#', $sql, $matches)) {
      $table = preg_replace("'[\r\n\s]+'", '', str_replace('`', '', $matches[1]));
      $key = preg_replace("'[\r\n\s]+'", '', str_replace('`', '', $matches[2]));
      
      if (in_array($table, $database_tables)) {
        $check_query = xtc_db_query("SHOW KEYS FROM `".$table."` WHERE Key_name = '".$key."'");
        if ($check_query === false) {
          return false;
        }
        if (xtc_db_num_rows($check_query) > 0) {
          $check = xtc_db_fetch_array($check_query);
          if (strtolower($check['Key_name']) == strtolower($key)) {
            $add_sql = "ALTER TABLE `".$table."` DROP INDEX `".$check['Key_name']."`";
            $written = true;
            if (xtc_db_query($add_sql) === false) {
              return false;
            }
            installer_log('EXECUTED SQL: '.$add_sql);
          }
        }
      }
    } elseif (preg_match('#[\\\z\s]?(?:ALTER TABLE){1}[\\\Z\s]+([^ ]*)[\\\z\s]+(?:ADD|DROP INDEX){1}[\\\z\s]+([^ ]*)[\\\z\s]+([^ ]*)#', $sql, $matches)) {    
      $table = preg_replace("'[\r\n\s]+'", '', str_replace('`', '', $matches[1]));
      
      if (in_array($table, $database_tables)) {
        if (strtoupper($matches[2]) == 'INDEX') {
          $key = preg_replace("'[\r\n\s]+'", '', str_replace('`', '', $matches[3]));
        
          $check_query = xtc_db_query("SHOW KEYS FROM `".$table."` WHERE Key_name = '".$key."'");
          if ($check_query === false) {
            return false;
          }
          if (xtc_db_num_rows($check_query) > 0) {
            $check = xtc_db_fetch_array($check_query);
            if (strtolower($check['Key_name']) == strtolower($key)) {
              $add_sql = "ALTER TABLE `".$table."` DROP INDEX `".$check['Key_name']."`";
              $written = true;
              if (xtc_db_query($add_sql) === false) {
                return false;
              }
              installer_log('EXECUTED SQL: '.$add_sql);
            }
          }
          if (stripos(strtoupper($matches[0]), 'DROP INDEX') !== false) $execute = false;
        } elseif (stripos(strtoupper($matches[0]), 'ADD') !== false) {
          $column = preg_replace("'[\r\n\s]+'", '', str_replace('`', '', $matches[2]));
        
          $check_query = xtc_db_query("SHOW COLUMNS FROM `".$table."` LIKE '".$column."'");
          if ($check_query === false) {
            return false;
          }
          if (xtc_db_num_rows($check_query) > 0) {
            $execute = false;
          }
        }
      }
    } elseif (preg_match('#[\\\z\s]?(?:ALTER TABLE){1}[\\\Z\s]+([^ ]*)[\\\z\s]+(?:CHANGE){1}[\\\z\s]+([^ ]*)#', $sql, $matches)) {
      $table = preg_replace("'[\r\n\s]+'", '', str_replace('`', '', $matches[1]));

      if (in_array($table, $database_tables)) {
        $column = preg_replace("'[\r\n\s]+'", '', str_replace('`', '', $matches[2]));

        $check_query = xtc_db_query("SHOW COLUMNS FROM `".$table."` LIKE '".$column."'");
        if ($check_query === false) {
          return false;
        }
        if (xtc_db_num_rows($check_query) < 1) {
          $execute = false;
        }      
      }
    } elseif (preg_match('#[\\\z\s]?(?:ALTER TABLE){1}[\\\Z\s]+([^ ]*)[\\\z\s]+(?:DROP){1}[\\\z\s]+([^ ]*)#', $sql, $matches)) {
      $table = preg_replace("'[\r\n\s]+'", '', str_replace('`', '', $matches[1]));
      
      if (in_array($table, $database_tables)) {
        if (stripos(strtoupper($matches[0]), 'DROP') !== false) {
          $column = preg_replace("'[\r\n\s]+'", '', str_replace('`', '', $matches[2]));
        
          $check_query = xtc_db_query("SHOW COLUMNS FROM `".$table."` LIKE '".$column."'");
          if ($check_query === false) {
            return false;
          }
          if (xtc_db_num_rows($check_query) > 0) {
            $add_sql = "ALTER TABLE `".$table."` DROP `".$column."`";
            $written = true;
            if (xtc_db_query($add_sql) === false) {
              return false;
            }
            installer_log('EXECUTED SQL: '.$add_sql);
          }
          $execute = false;
        }
      }
    }

    if ($execute === true) {
      $written = true;
      if (xtc_db_query($sql) === false) {
        return false;
      }
      installer_log('EXECUTED SQL: '.$sql);
    } else {
      installer_log('NOT EXECUTED SQL: '.$sql);
    }
    return true;
  }
  
  
  function get_messagestack_size($class, $type) {
    $count = 0;
    if (isset($_SESSION['messageToStack'])) {
      $messages = array();
      for ($i=0, $n=sizeof($_SESSION['messageToStack']); $i<$n; $i++) {
        $messages[$_SESSION['messageToStack'][$i]['class']][$_SESSION['messageToStack'][$i]['type']][] = $_SESSION['messageToStack'][$i]['text'];        
      }
    }

    if (isset($messages[$class][$type])) {
      $count = count($messages[$class][$type]);
    }
      
    return $count;
  }
  
  
  function get_sql_create_data($table) {
    static $sql_data;

    if (!isset($sql_data) || $sql_data == '') {
      $sql_data = file_get_contents(DIR_FS_CATALOG.'_installer/includes/sql/modified.sql');
    }

    preg_match("/CREATE TABLE([\s]+)".$table."(.*?\);)/si", $sql_data, $sql_match);

    $result = '';
    if (isset($sql_match[2])) {
      $result = "CREATE TABLE _mod_".$table.$sql_match[2];
    }

    return $result;
  }
  
  
  function get_sql_column_definitions($table, $columns) {
    $create_query = xtc_db_query("SHOW CREATE TABLE `".$table."`");
    $create = xtc_db_fetch_array($create_query);

    $definitions = array();
    foreach (explode("\n", $create['Create Table']) as $line) {
      if (preg_match('/^\s+`([^`]+)` (.*?),?$/', $line, $match)) {
        $definition = $match[2];
        // without column charset the column keeps the charset of the existing table
        if (isset($columns[$match[1]])
            && strpos($definition, $columns[$match[1]]['Type']) === 0
            )
        {
          $type = $columns[$match[1]]['Type'];
          $definition = $type.preg_replace('/^(\s+(CHARACTER SET|COLLATE)\s+\w+)+/i', '', substr($definition, strlen($type)));
        }
        $definitions[$match[1]] = $definition;
      }
    }

    return $definitions;
  }
  
  
  // MODIFY to NOT NULL would turn NULL into the implicit default of the type, not the column default
  function set_sql_column_null_values($table, $column, $type, $definition) {
    $check_query = xtc_db_query("SELECT COUNT(*) AS total FROM `".$table."` WHERE `".$column."` IS NULL");
    $check = xtc_db_fetch_array($check_query);
    if ($check['total'] < 1) {
      return true;
    }

    // one fill value for all NULL rows would break a unique index, MyISAM keeps a failed UPDATE half done
    foreach (array($table, '_mod_'.$table) as $index_table) {
      $index_query = xtc_db_query("SHOW INDEX FROM `".$index_table."` WHERE Non_unique = 0 AND Column_name = '".xtc_db_input($column)."'");
      if (xtc_db_num_rows($index_query) > 0) {
        return false;
      }
    }

    if (preg_match("/^[^']*\sDEFAULT\s+('(?:[^']|'')*'|[^\s']+)/i", $definition, $match)) {
      $value = $match[1];
    } elseif (preg_match('/^(char|varchar|tinytext|text|mediumtext|longtext)\b/i', $type)) {
      $value = "''";
    } elseif (preg_match('/^(tinyint|smallint|mediumint|int|bigint|decimal|float|double)\b/i', $type)) {
      $value = '0';
    } else {
      return false;
    }

    if (xtc_db_query("UPDATE `".$table."` SET `".$column."` = ".$value." WHERE `".$column."` IS NULL") === false) {
      return false;
    }
    installer_log('Table '.$table.' Column '.$column.' '.$check['total'].' NULL values SET TO '.$value);

    return true;
  }
  
  
  function array_diff_assoc_recursive($array1, $array2) {
    $difference=array();

    foreach ($array1 as $key => $value) {
      if (is_array($value)) {
        if (!isset($array2[$key]) || !is_array($array2[$key])) {
          $difference[$key] = $value;
        } else {
          $new_diff = array_diff_assoc_recursive($value, $array2[$key]);
          if (!empty($new_diff)) {
            $difference[$key] = $new_diff;
          }
        }
      } elseif (!array_key_exists($key,$array2) || $array2[$key] !== $value) {
        $difference[$key] = $value;
      }
    }

    return $difference;
  }
  
  
  function clear_dir($dir, $basefiles = false) {
    $dir = rtrim($dir, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
    $ignore_files = array('.htaccess', 'index.html');
    if ($handle = opendir($dir)) {
      while (false !== ($file = readdir($handle))) {
        if ($file != "." && $file != "..") {
          if (is_dir($dir.$file)) {
            clear_dir($dir.$file, true);
            rmdir($dir.$file);
          } else {
            if (!$basefiles && in_array($file, $ignore_files)) {
              continue;
            }
            unlink($dir.$file);
          }
        }
      }
      closedir($handle);
    }
  }


  function get_document_root() {
    return rtrim(strato_document_root(),'/') . '/';   
  }
  
  
  function detectDocumentRoot() {
    $dir_fs_www_root = realpath(dirname(basename(__FILE__)) . "/..");
    if ($dir_fs_www_root == '') $dir_fs_www_root = '/';
    $dir_fs_www_root = str_replace(array('\\','//'), '/', $dir_fs_www_root);
    return $dir_fs_www_root;
  }


  function strato_document_root() {
    // subdomain entfernen
    $domain = $_SERVER["HTTP_HOST"];
    $tmp = explode ('.',$domain);
    if (count($tmp) > 2) {
      $domain = str_replace($tmp[0].'.','',$domain);
    }
    $document_root = str_replace($_SERVER["PHP_SELF"],'',$_SERVER["SCRIPT_FILENAME"]);
    //Unterverzeichnis ermitteln
    $tmp = explode(DIR_MODIFIED_INSTALLER, $_SERVER["PHP_SELF"]);
    $subdir = $tmp[0];
    //Prüfen ob Domain im Pfad enthalten ist, wenn nein Pfad Stratopfad erzeugen: /home/strato/www/ersten zwei_buchstaben/www.wunschname.de/htdocs/
    if(stristr($document_root, $domain) === FALSE) {
      //Korrektur Unterverzeichnis
      $htdocs = str_replace($_SERVER["SCRIPT_NAME"],'',$_SERVER["SCRIPT_FILENAME"]);
      if (strpos($htdocs, '/htdocs') !== false) {
        $htdocs = substr($htdocs, strpos($htdocs, '/htdocs'));
      } else {
        $htdocs = '/htdocs' . str_replace($_SERVER["DOCUMENT_ROOT"],'',$htdocs);
      }
      //MUSTER: /home/strato/www/wu/www.wunschname.de/htdocs/
      $document_root = '/home/strato/www/'.substr($domain, 0, 2). '/www.'.$domain.$htdocs.$subdir;
    } else {
      $document_root .= $subdir;
    }
    if (!is_dir($document_root)) {
      $document_root = detectDocumentRoot();
    }
    return $document_root;
  }
  
  
  function get_mysql_type() {
    if (function_exists('mysqli_connect')) {
      return 'mysqli';
    }
    
    return 'mysql';
  }


  function get_shop_version() {  
    require_once(DIR_FS_CATALOG.DIR_ADMIN.'includes/version.php');
    defined('PROJECT_VERSION_NO') OR define('PROJECT_VERSION_NO', PROJECT_MAJOR_VERSION . '.' . PROJECT_MINOR_VERSION);
    
    return PROJECT_VERSION_NO;
  }


  function installer_api_request($path) {
    if (!function_exists('curl_init')) {
      return array();
    }
    // the first update step still runs on the old core, whose API client switches the certificate check off
    modified_api::reset();
    if (method_exists('modified_api', 'setOptions')) {
      modified_api::setOptions(array(
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_FOLLOWLOCATION => false,
      ));
      $response = modified_api::request($path);
    } else {
      // the client of 2.0.5.0 takes no options and follows every redirect, so the request is sent here
      $ch = curl_init('https://api.modified-shop.org/'.ltrim($path, '/'));
      curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
      curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
      curl_setopt($ch, CURLOPT_TIMEOUT, 5);
      curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
      curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
      curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
      $result = curl_exec($ch);
      $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
      $response = (($status >= 200 && $status < 300 && is_string($result)) ? json_decode($result, true) : null);
      if (is_array($response)) {
        // as the client does, scripts and frames are taken out of the answer and every value becomes a text
        array_walk_recursive($response, function (&$value) {
          $value = preg_replace(array('/<script(.*?)>(.*?)<\/script>/is', '/<iframe(.*?)>(.*?)<\/iframe>/is'), '', (string)$value);
        });
      }
    }
    return is_array($response) ? $response : array();
  }


  // While the runner works on update_3.3.0_to_3.3.1.sql this row marks the file unfinished in the database.
  // It survives the installer session and comes back with a restored backup of the same state.
  function installer_sql_update_marker($set) {
    if ($set) {
      $marker_query = xtc_db_query("INSERT INTO ".TABLE_CONFIGURATION." (configuration_key, configuration_value, configuration_group_id, sort_order, date_added)
                                    SELECT 'INSTALLER_SQL_UPDATE_PENDING', 'update_3.3.0_to_3.3.1.sql', 6, 0, NOW() FROM DUAL
                                     WHERE NOT EXISTS (SELECT 1 FROM ".TABLE_CONFIGURATION." WHERE configuration_key = 'INSTALLER_SQL_UPDATE_PENDING')");
    } else {
      $marker_query = xtc_db_query("DELETE FROM ".TABLE_CONFIGURATION." WHERE configuration_key = 'INSTALLER_SQL_UPDATE_PENDING'");
    }
    return ($marker_query !== false);
  }


  // The version row is the first statement of update_3.3.0_to_3.3.1.sql. A stopped run leaves the
  // database on 3.3.1 without the changes of that file, so these checks follow its changes.
  // Each check is one that a complete run of the file meets, else the file would be offered again and again.
  // A statement without a visible effect (DELETE FROM whos_online) is covered by the marker row of the runner.
  // true: complete, false: changes missing, null: the database could not be read
  function installer_update_3_3_1_complete() {
    // one answer per request, so all callers act on the same state
    static $checked = false, $complete = null;
    if ($checked) {
      return $complete;
    }
    $checked = true;

    // expected count => query; CREATE TABLE IF NOT EXISTS only ensures the table
    $checks = array(
      array(0, "SELECT COUNT(*) AS n
                  FROM ".TABLE_CONFIGURATION."
                 WHERE configuration_key = 'INSTALLER_SQL_UPDATE_PENDING'"),
      array(1, "SELECT COUNT(*) AS n
                  FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = 'orders_bookings'"),
    );
    $required = array(
      'customers' => array('password_request_count'),
      'orders_products_download' => array('download_check_count', 'download_check_time'),
      'specials' => array('specials_sold_out'),
    );
    foreach ($required as $table => $fields) {
      $checks[] = array(count($fields), "SELECT COUNT(*) AS n
                                           FROM information_schema.COLUMNS
                                          WHERE TABLE_SCHEMA = DATABASE()
                                            AND TABLE_NAME = '".xtc_db_input($table)."'
                                            AND COLUMN_NAME IN ('".implode("', '", array_map('xtc_db_input', $fields))."')");
    }
    // older shops may hold a key twice, the file leaves such rows in place
    $checks[] = array(2, "SELECT COUNT(DISTINCT configuration_key) AS n
                            FROM ".TABLE_CONFIGURATION."
                           WHERE configuration_key IN ('SMTP_VERIFY_CERTIFICATE', 'ENTRY_PASSWORD_MAX_LENGTH')");
    // the file corrects a password limit of 0 to 72 in every row
    $checks[] = array(0, "SELECT COUNT(*) AS n
                            FROM ".TABLE_CONFIGURATION."
                           WHERE configuration_key = 'ENTRY_PASSWORD_MAX_LENGTH'
                             AND configuration_value REGEXP '^0+$'");

    // the last statements of the file remove the worldpay leftovers;
    // an installed module entry counts only while the update statement of the file would still change it
    $obsolete = array();
    foreach (array('JUNIOR_STATUS', 'JUNIOR_ALLOWED', 'JUNIOR_INSTALLATION_ID', 'JUNIOR_CALLBACK_PASSWORD', 'JUNIOR_MD5_PASSWORD',
                   'JUNIOR_TRANSACTION_METHOD', 'JUNIOR_TESTMODE', 'JUNIOR_ZONE', 'JUNIOR_PREPARE_ORDER_STATUS_ID',
                   'JUNIOR_ORDER_STATUS_ID', 'JUNIOR_SORT_ORDER', 'STATUS', 'ID', 'MODE', 'ALLOWED', 'USEMD5', 'MD5KEY',
                   'USEPREAUTH', 'PREAUTH', 'ZONE', 'SORT_ORDER', 'ORDER_STATUS_ID') as $suffix) {
      $obsolete[] = "'MODULE_PAYMENT_WORLDPAY_".$suffix."'";
    }
    $checks[] = array(0, "SELECT COUNT(*) AS n
                            FROM ".TABLE_CONFIGURATION."
                           WHERE configuration_key IN (".implode(', ', $obsolete).")
                              OR (configuration_key = 'MODULE_PAYMENT_INSTALLED'
                                  AND (FIND_IN_SET('worldpay_junior.php', REPLACE(configuration_value, ';', ',')) > 0
                                       OR FIND_IN_SET('worldpay.php', REPLACE(configuration_value, ';', ',')) > 0)
                                  AND configuration_value <> TRIM(BOTH ';' FROM REPLACE(REPLACE(CONCAT(';', configuration_value, ';'), ';worldpay_junior.php;', ';'), ';worldpay.php;', ';')))");

    foreach ($checks as $check) {
      $check_query = xtc_db_query($check[1]);
      $row = ($check_query !== false) ? xtc_db_fetch_array($check_query) : false;
      if (!is_array($row) || !isset($row['n'])) {
        return $complete = null;
      }
      if ((int)$row['n'] !== $check[0]) {
        return $complete = false;
      }
    }
    return $complete = true;
  }


  // the database is behind the shop or update_3.3.0_to_3.3.1.sql did not finish; null if that cannot be read
  function installer_sql_update_needed($database_version) {
    if (!is_string($database_version) || !preg_match('/^[0-9]+(?:\.[0-9]+)+$/D', $database_version)) {
      return null;
    }
    $shop_version = get_shop_version();
    if (in_array($database_version, array('3.3.1', '3.3.2'), true) && version_compare($shop_version, '3.3.1', '>=')) {
      $complete = installer_update_3_3_1_complete();
      if ($complete !== true) {
        return ($complete === null) ? null : true;
      }
    }
    return version_compare($database_version, $shop_version, '<');
  }


  function get_update_sql_files($database_version) {
    $shop_version = get_shop_version();
    if (!is_string($database_version) || !preg_match('/^[0-9]+(?:\.[0-9]+)+$/D', $database_version)) {
      return array();
    }

    // an unfinished update_3.3.0_to_3.3.1.sql is offered again, together with the later files;
    // the 3.3.2 file only writes its version row and can hide it
    $start_version = $database_version;
    if (in_array($database_version, array('3.3.1', '3.3.2'), true)) {
      $complete = installer_update_3_3_1_complete();
      if ($complete === null) {
        return array();
      }
      if ($complete === false) {
        $start_version = '3.3.0';
      }
    }
    if (version_compare($start_version, $shop_version, '>=')) {
      return array();
    }

    $names = installer_api_request('modified/version/update/'.$database_version);
    if (!is_array($names)) {
      return array();
    }
    $updates = array();
    foreach ($names as $name) {
      if (is_string($name) && preg_match('/^update_([0-9]+(?:\.[0-9]+)+)_to_([0-9]+(?:\.[0-9]+)+)\.sql$/D', $name, $match)) {
        if (isset($updates[$match[1]]) && $updates[$match[1]] !== $match[2]) {
          return array();
        }
        $updates[$match[1]] = $match[2];
      }
    }
    // The bundled maintenance steps are also used after a complete API chain to 3.3.0.
    foreach (array('3.3.0' => '3.3.1', '3.3.1' => '3.3.2') as $from => $to) {
      if (version_compare($shop_version, $to, '>=') && !isset($updates[$from])) {
        $updates[$from] = $to;
      }
    }

    $files = array();
    $database_version = $start_version;
    while (isset($updates[$database_version])) {
      $next = $updates[$database_version];
      $name = 'update_'.$database_version.'_to_'.$next.'.sql';
      $path = DIR_FS_INSTALLER.'update/'.$name;
      if (version_compare($next, $database_version, '<=') || version_compare($next, $shop_version, '>')
          || !is_file($path) || is_link($path) || !is_readable($path)) {
        return array();
      }
      $files[] = $name;
      if ($next === $shop_version) {
        return $files;
      }
      $database_version = $next;
    }
    return array();
  }


  function get_database_version_installer() {
    $check_query = xtc_db_query("SHOW COLUMNS FROM ".TABLE_DATABASE_VERSION." LIKE 'id'");
    if (xtc_db_num_rows($check_query) < 1) {
      xtc_db_query("ALTER TABLE `".TABLE_DATABASE_VERSION."` ADD `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST");
    }

    // The version can change during an update, even when the shop uses a shared SQL cache.
    $version_query = xtc_db_query("SELECT version FROM ".TABLE_DATABASE_VERSION." ORDER BY id DESC LIMIT 1");
    $version = xtc_db_fetch_array($version_query);
    return array(
      'plain' => preg_replace('/[^0-9\.]/', '', $version['version']),
      'full' => $version['version'],
    );
  }


  // the installer of an autoupdate runs before the new inc/ files are copied, so it keeps its own copy
  // needs DB_MYSQL_VERSION_MIN and DB_MARIADB_VERSION_MIN
  // valid: true, false, or null if the version is not recognized
  function get_database_server_version_installer() {
    $check_query = xtc_db_query("SELECT VERSION() AS version");
    $check = xtc_db_fetch_array($check_query);
    $full = ((is_array($check) && isset($check['version'])) ? (string)$check['version'] : '');

    $mariadb = (stripos($full, 'mariadb') !== false);
    if ($mariadb === true) {
      // MariaDB before 11.0 prepends 5.5.5- for the replication protocol
      $full = preg_replace('/^5\.5\.5-/', '', $full);
    }

    $version = '';
    if (preg_match('/^(\d+\.\d+\.\d+)/', $full, $matches)) {
      $version = $matches[1];
    }

    $min = (($mariadb === true) ? DB_MARIADB_VERSION_MIN : DB_MYSQL_VERSION_MIN);

    return array(
      'name' => (($mariadb === true) ? 'MariaDB' : 'MySQL'),
      'version' => $version,
      'full' => $full,
      'min' => $min,
      'valid' => (($version != '') ? version_compare($version, $min, '>=') : null),
    );
  }


  function get_checksum_install() {        
    $files_array = array();

    $version_array = get_checksum_version();
    if (is_array($version_array)) {
      foreach ($version_array as $file => $data) {
        $filename = ltrim($file, '/');
        if (substr($filename, 0, 6) == 'admin/') {
          $filename = substr_replace($filename, DIR_ADMIN, 0, 6);
        }

        if (is_file(DIR_FS_CATALOG.$filename)) {
          $files_array[$file] = array(
            'relativePath' => DIR_WS_CATALOG.$filename,
            'absolutePath' => DIR_FS_CATALOG.$filename,
            'filename' => basename($filename),
            'checkSum' => get_hash_from_file(DIR_FS_CATALOG.$filename),
          );
        }
      }
    }   
    ksort($files_array);
    
    return $files_array;
  }

  
  function get_hash_from_file($file) {
    return md5(preg_replace("'[\r\n\s]+'", '', file_get_contents($file)));
  }
  
  
  function get_checksum_version($version = '') {
    static $files_array;
    
    if (!isset($files_array)) {    
      if ($version == '') {
        $version = get_shop_version();
      }
      $files_array = installer_api_request('modified/version/check/'.$version);

      unset($files_array['/admin/images/graphs/banner_infobox-1.png']);
      unset($files_array['/images/banner/modified_banner_mobile.jpg']);
      unset($files_array['/images/banner/modified_banner_mobile.webp']);
      unset($files_array['/images/banner/modified_banner.jpg']);
      unset($files_array['/images/banner/modified_banner.webp']);
    }
    
    return $files_array;
  }


  function get_integrity() {
    $version_array = get_checksum_version();
    $installed_array = get_checksum_install();
    
    $checksum_array = array();
    foreach ($installed_array as $index => $data) {
      if (isset($version_array[$index])
          && $version_array[$index]['checkSum'] != $data['checkSum']
          )
      {
        $data['checkSumOrig'] = $version_array[$index]['checkSum'];      
        $checksum_array[] = $data;      
      }
    }
    
    return $checksum_array;
  }


  // stream of a backup that create_backup() wrote, the same regular file the name points to in the backup directory
  function installer_open_diff_backup($name) {
    if (!is_string($name) || !preg_match('/^backup_[0-9]{4}(?:-[0-9]{2}){5}_[0-9a-f]{32}\.zip$/D', $name)) {
      return false;
    }
    $directory = realpath(DIR_FS_CATALOG.DIR_ADMIN.'backups');
    if ($directory === false) {
      return false;
    }
    $path = $directory.DIRECTORY_SEPARATOR.$name;
    clearstatcache(true);
    if (realpath($path) !== $path || !is_file($path)) {
      return false;
    }
    $stream = @fopen($path, 'rb');
    if ($stream === false) {
      return false;
    }
    // the entry may have been replaced since the check
    clearstatcache(true);
    $opened = fstat($stream);
    $entry = @lstat($path);
    if (!is_array($opened)
        || !is_array($entry)
        || realpath($path) !== $path
        || ($entry['mode'] & 0170000) != 0100000
        || $opened['ino'] == 0
        || $opened['dev'] != $entry['dev']
        || $opened['ino'] != $entry['ino']
        )
    {
      fclose($stream);
      return false;
    }

    return $stream;
  }


  function create_backup($checksum_array) {
    global $PHP_SELF;
    
    if (count($checksum_array) > 0) {
      $checksum_backup_array = array();
      $backup_entry_array = array();
      $backup_checksum_array = array();
      foreach ($checksum_array as $index => $data) {
        $checksum_backup_array[$data['relativePath']] = array(
          'checkSum' => $data['checkSum'],
          'checkSumOrig' => $data['checkSumOrig'],
        );
        $backup_entry_array[$index] = ltrim(str_replace('\\', '/', $data['relativePath']), '/');
        $backup_checksum_array[$backup_entry_array[$index]] = $data['checkSum'];
      }
      ksort($checksum_backup_array);
      $checksum_backup = md5(serialize($checksum_backup_array));
      $backup_dir = DIR_FS_CATALOG.DIR_ADMIN.'backups/';
      $backup_file = false;
      $lock_handle = fopen($backup_dir.'backup_'.$checksum_backup.'.lock', 'c');

      if ($lock_handle === false || flock($lock_handle, LOCK_EX) === false) {
        if (is_resource($lock_handle)) {
          fclose($lock_handle);
        }
        return false;
      }

      try {
        $backup_files = glob($backup_dir.'backup_*_'.$checksum_backup.'.zip');

        if (is_array($backup_files) && count($backup_files) > 0) {
          sort($backup_files);
          foreach ($backup_files as $backup_path) {
            $zip = new ZipArchive();
            $valid_backup = $zip->open($backup_path, ZipArchive::CHECKCONS) === true;

            if ($valid_backup === true) {
              $valid_backup = $zip->numFiles === count($backup_entry_array);
              foreach ($backup_checksum_array as $backup_entry => $expected_checksum) {
                $backup_data = $zip->getFromName($backup_entry);
                if ($backup_data === false
                    || md5(preg_replace("'[\r\n\s]+'", '', $backup_data)) !== $expected_checksum
                    )
                {
                  $valid_backup = false;
                  break;
                }
              }
              $zip->close();
            }

            if ($valid_backup === true) {
              $backup_file = basename($backup_path);
              break;
            }

            unlink($backup_path);
          }
        }

        if ($backup_file === false) {
          $backup_file = 'backup_'.date('Y-m-d-H-i-s').'_'.$checksum_backup.'.zip';
          $backup_path = $backup_dir.$backup_file;
          $temporary_path = tempnam($backup_dir, 'backup_diff_');

          if ($temporary_path === false) {
            return false;
          }

          $zip = new ZipArchive();
          if ($zip->open($temporary_path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            unlink($temporary_path);
            return false;
          }

          foreach ($checksum_array as $index => $data) {
            if ($zip->addFile($data['absolutePath'], $backup_entry_array[$index]) === false) {
              $zip->close();
              unlink($temporary_path);
              return false;
            }
          }

          if ($zip->close() === false
              || rename($temporary_path, $backup_path) === false
              )
          {
            if (is_file($temporary_path)) {
              unlink($temporary_path);
            }
            return false;
          }
        }
      } finally {
        flock($lock_handle, LOCK_UN);
        fclose($lock_handle);
      }

      if ($backup_file === false || !is_file($backup_dir.$backup_file)) {
        return false;
      }

      $backup = array(array(
        'LINK' => xtc_href_link(DIR_WS_INSTALLER.basename($PHP_SELF), 'action=download&file='.$backup_file),
        'NAME' => $backup_file,
        'SIZE' => number_format(filesize($backup_dir.$backup_file)).' bytes',
        'DATE' => date(PHP_DATE_TIME_FORMAT, filemtime($backup_dir.$backup_file))
      ));

      return $backup;
    }   
    
    return false; 
  }


  function update_shop() {
    global $messageStack;
    
    $response = installer_api_request('modified/version/install/');

    // the package comes from modified-shop.org and is stored under its plain file name
    if (!is_array($response)
        || !isset($response['download'], $response['filename'])
        || !installer_package_url($response['download'])
        || !is_string($response['filename'])
        || !preg_match('/^[A-Za-z0-9_][A-Za-z0-9._-]*\.zip$/D', $response['filename'])
        )
    {
      $messageStack->add('update', ERROR_INVALID_UPDATE_DOWNLOAD);
      return false;
    }

    // an existing stage may belong to a running update, so it is neither reused nor deleted
    if (!@mkdir(DIR_FS_INSTALLER.'tmp', 0700)) {
      $messageStack->add('update', sprintf(ERROR_CREATE_UPDATE_STAGE, htmlspecialchars(DIR_WS_INSTALLER.'tmp', ENT_QUOTES, 'UTF-8')));
      return false;
    }

    try {
      // save install
      set_time_limit(0);
      $downloaded = false;
      $fp = @fopen(DIR_FS_INSTALLER.'tmp/'.$response['filename'], 'wb');
      if ($fp !== false) {
        $downloaded = installer_package_fetch($response['download'], $fp);
        fclose($fp);
      }

      // extract install
      $zip = new ZipArchive();
      if ($downloaded === false
          || $zip->open(DIR_FS_INSTALLER.'tmp/'.$response['filename']) !== true
          )
      {
        $messageStack->add('update', ERROR_INVALID_UPDATE_DOWNLOAD);
        return false;
      }
      $extracted = $zip->extractTo(DIR_FS_INSTALLER.'tmp/update');
      $zip->close();

      // process
      $shoproot = DIR_FS_INSTALLER.'tmp/update/'.substr($response['filename'], 0, -4).'/shoproot';
      if ($extracted !== true || !is_file($shoproot.'/index.php')) {
        $messageStack->add('update', ERROR_INVALID_UPDATE_DOWNLOAD);
        return false;
      }

      foreach ((new RecursiveIteratorIterator(new RecursiveDirectoryIterator($shoproot, RecursiveDirectoryIterator::SKIP_DOTS))) as $file) {
        $install_path = str_replace($shoproot, DIR_FS_CATALOG, $file->getPath());
        $install_path = rtrim($install_path, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        $install_path = str_replace(DIRECTORY_SEPARATOR.DIRECTORY_SEPARATOR, DIRECTORY_SEPARATOR, $install_path);
        $install_path = str_replace(DIR_FS_CATALOG.'admin/', DIR_FS_CATALOG.DIR_ADMIN, $install_path);

        if (strpos($install_path.$file->getFilename(), DIR_FS_CATALOG.'includes/configure.php') !== false
            || strpos($install_path.$file->getFilename(), DIR_FS_CATALOG.'includes/local/configure.php') !== false
            || strpos($install_path.$file->getFilename(), DIR_FS_INSTALLER) !== false
            || $install_path.$file->getFilename() === DIR_FS_CATALOG.'_installer.php'
            )
        {
          continue;
        }

        // the first failure stops the update before old files are deleted and the database is changed
        if (!is_dir($install_path) && !mkdir($install_path, 0755, true)) {
          $messageStack->add('update', sprintf(ERROR_UPDATE_COPY_DIR, htmlspecialchars(substr($install_path, strlen(DIR_FS_CATALOG)), ENT_QUOTES, 'UTF-8')));
          return false;
        }
        // across file systems rename() copies, and the copy would write into the target of a link
        if (is_link($install_path.$file->getFilename())) {
          $messageStack->add('update', sprintf(ERROR_UPDATE_COPY_LINK, htmlspecialchars(substr($install_path.$file->getFilename(), strlen(DIR_FS_CATALOG)), ENT_QUOTES, 'UTF-8')));
          return false;
        }
        if (!rename($file->getPathname(), $install_path.$file->getFilename())) {
          $messageStack->add('update', sprintf(ERROR_UPDATE_COPY_FILE, htmlspecialchars(substr($install_path.$file->getFilename(), strlen(DIR_FS_CATALOG)), ENT_QUOTES, 'UTF-8')));
          return false;
        }
      }
    } finally {
      if (is_dir(DIR_FS_INSTALLER.'tmp') || is_link(DIR_FS_INSTALLER.'tmp')) {
        rrmdir(DIR_WS_INSTALLER.'tmp');
      }
    }

    return true;
  }


  // the package comes from modified-shop.org, also after a redirect
  function installer_package_url($url) {
    return (is_string($url)
            && preg_match('/^https:\/\/(?:[A-Za-z0-9-]+\.)*modified-shop\.org(?:[\/?#][\x21-\x7E]*)?$/D', $url)
            && strpos($url, '\\') === false
            );
  }


  // writes the package into the stream and follows a redirect only to a package url
  function installer_package_fetch($url, $stream, $timeout = 600) {
    for ($redirects = 0; $redirects <= 5 && installer_package_url($url); $redirects++) {
      $ch = curl_init($url);
      if ($ch === false) {
        return false;
      }
      curl_setopt($ch, CURLOPT_FILE, $stream);
      curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
      curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
      curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
      curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
      curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
      curl_setopt($ch, CURLOPT_USERAGENT, 'modified.eCommerce.Shopsoftware');
      $result = curl_exec($ch);
      $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

      if ($result !== false && $status >= 200 && $status < 300) {
        return true;
      }
      if ($result === false || $status < 300 || $status >= 400) {
        return false;
      }

      // the body of the redirect is no part of the package
      $url = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
      if (!ftruncate($stream, 0) || !rewind($stream)) {
        return false;
      }
    }

    return false;
  }


  function get_session_handler() {
    $session = ini_get('session.save_handler');
    $check_query = xtc_db_query("SELECT * 
                                   FROM ".TABLE_CONFIGURATION." 
                                  WHERE configuration_key = 'STORE_SESSIONS_TMP'");
    if (xtc_db_num_rows($check_query) > 0) {
      $check = xtc_db_fetch_array($check_query);
      $session = $check['configuration_value'];
    }
    
    return $session;
  }
  
  
  function delete_session_handler() {
    xtc_db_query("DELETE FROM ".TABLE_CONFIGURATION." WHERE configuration_key = 'STORE_SESSIONS_TMP'");
  }


  function save_session_handler() {
    $configure = file_get_contents(file_exists(DIR_FS_CATALOG.'/includes/local/configure.php') ? DIR_FS_CATALOG.'/includes/local/configure.php' : DIR_FS_CATALOG.'/includes/configure.php');
    preg_match("/define\(\s*'STORE_SESSIONS'\s*,\s*'([^']*)'\s*\)/", $configure, $matches);
    
    delete_session_handler();
    
    $sql_data_array = array(
      'configuration_key' => 'STORE_SESSIONS_TMP',
      'configuration_value' => (($matches[1] != '') ? trim($matches[1]) : 'files'),
      'date_added' => 'now()'
    );
    xtc_db_perform(TABLE_CONFIGURATION, $sql_data_array);
  }


  function installer_log($messages) {
    $filename = 'mod_installer_info_'.date('Y-m-d').'.log';
    error_log($messages."\n", 3, DIR_FS_LOG.$filename);
    return $filename;
  }

  function get_charset_names($charset) {
    if ($charset == 'utf8' || $charset == 'utf8mb3') {
      return array('utf8', 'utf8mb3');
    }

    return array($charset);
  }


  function get_charset_in_list($charset) {
    $names = get_charset_names($charset);
    foreach ($names as $key => $name) {
      $names[$key] = "'".xtc_db_input($name)."'";
    }

    return implode(', ', $names);
  }


  /**
   * installer_token()
   *
   * @return string token of this installer session
   */
  function installer_token() {
    if (!isset($_SESSION['installer_token'])
        || !is_string($_SESSION['installer_token'])
        || strlen($_SESSION['installer_token']) != 32
        )
    {
      $_SESSION['installer_token'] = bin2hex(random_bytes(16));
    }

    return $_SESSION['installer_token'];
  }


  /**
   * installer_check_token()
   *
   * a request does something if it carries an action or posted fields
   *
   * @return bool false if the request came without the token and lost its action
   */
  function installer_check_token() {
    $token = installer_token();

    $sent = '';
    if (isset($_POST['installer_token']) && is_string($_POST['installer_token'])) {
      $sent = $_POST['installer_token'];
    } elseif (isset($_SERVER['HTTP_X_INSTALLER_TOKEN']) && is_string($_SERVER['HTTP_X_INSTALLER_TOKEN'])) {
      $sent = $_SERVER['HTTP_X_INSTALLER_TOKEN'];
    } elseif (isset($_GET['installer_token']) && is_string($_GET['installer_token'])) {
      $sent = $_GET['installer_token'];
    }
    unset($_POST['installer_token'], $_GET['installer_token']);

    if ((!isset($_GET['action']) && !isset($_GET['uaction']) && count($_POST) < 1)
        || hash_equals($token, $sent)
        )
    {
      return true;
    }

    unset($_GET['action'], $_GET['uaction'], $_GET['step']);
    $_POST = array();

    return false;
  }


  /**
   * installer_read_password()
   *
   * a password hashed or checked in another form does not match in login.php
   *
   * @param mixed $password posted password
   * @return string the password as login.php reads it
   */
  function installer_read_password($password) {
    if (!is_string($password)) {
      return '';
    }

    require_once(DIR_WS_CLASSES.'class.inputfilter.php');
    $InputFilter = new InputFilter();

    // the shop filters before its session starts, so without the charset of the session
    $language_charset = ((isset($_SESSION['language_charset'])) ? $_SESSION['language_charset'] : null);
    unset($_SESSION['language_charset']);
    try {
      $password = xtc_db_prepare_input($InputFilter->safeSQL($InputFilter->process($password)));
    } catch (Throwable $e) {
      // the filter fails in login.php as well
      $password = '';
    }
    if ($language_charset !== null) {
      $_SESSION['language_charset'] = $language_charset;
    }

    return $password;
  }


  /**
   * get_installer_session_name()
   *
   * the installer of an update can run next to the files of an older shop, which lack the helper
   *
   * @return string session name for the configure.php the installer writes
   */
  function get_installer_session_name() {
    if (is_file(DIR_FS_INC.'get_session_name.inc.php')) {
      require_once(DIR_FS_INC.'get_session_name.inc.php');
      return get_session_name();
    }

    return 'MODsid';
  }
