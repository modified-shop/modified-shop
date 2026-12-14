<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  if (!function_exists('encode_htmlspecialchars')) {
    require_once (DIR_FS_INC.'html_encoding.php');
  }


  function xtc_db_output($string) {
    return encode_htmlspecialchars($string);
  }


  function xtc_db_prepare_input($string) {
    if (is_string($string)) {
      $string = trim(stripslashes($string));
    } elseif (is_array($string)) {
      foreach ($string as $key => $value) {
        $string[$key] = xtc_db_prepare_input($value);
      }
    }
    
    return $string;
  }
  

  // $query_info, when passed, as xtc_db_query() fills it
  function xtc_db_perform($table, $data, $action = 'insert', $parameters = '', $link = 'db_link', &$query_info = null) {
    global ${$link};
    
    if (!is_array($data) || count($data) < 1) {
      // as for a failed query, a reused variable keeps nothing of an earlier statement
      $query_info = array('success' => false, 'affected_rows' => -1, 'insert_id' => 0);
      return false;
    }
        
    $sql_array = array();
    foreach ($data as $columns => $values) {
      switch ((string)$values) {
        case 'now()':
          $sql_array[$columns] = 'now()';
          break;
        case 'null':
          $sql_array[$columns] = 'null';
          break;
        default:
          $sql_array[$columns] = "'" . (($values != '') ? xtc_db_input($values) : '') . "'";
          break;
      }
    }

    if ($action == 'insert') {
      $query = 'INSERT INTO ' . $table . ' (' . implode(', ', array_keys($sql_array)) . ') VALUES (' . implode(', ', $sql_array) . ')';
    }
    
    if ($action == 'update') {
      $query = 'UPDATE ' . $table . ' SET ';
      foreach ($sql_array as $col => $val) {
        $query .= $col . ' = ' . $val . ', ';
      }
      $query = rtrim($query, ', ');
      if ($parameters != '') {
        $query .= ' WHERE ' . $parameters;
      }   
    }

    // xtc_db_query() reads the query info only when it is passed
    if (func_num_args() > 5) {
      return xtc_db_query($query, $link, $query_info);
    }

    return xtc_db_query($query, $link);
  }


  function xtDBquery($query, $cache_data = '', $link = 'db_link') {
    global ${$link}, $modified_cache;

    if (defined('DB_CACHE') && DB_CACHE == 'true') {
      if (!is_object($modified_cache)) {
        include(DIR_FS_CATALOG.'includes/modified_cache.php');
      }
      $result = xtc_db_queryCached($query, $cache_data, $link);
    } else {
      $result = xtc_db_query($query, $link);
    }
    
    return $result;
  }

  
  function xtc_db_queryCached($query, $cache_data, $link) {
    global ${$link}, $modified_cache;
    
    if (!is_object($modified_cache)) {
      include(DIR_FS_CATALOG.'includes/modified_cache.php');
    }

    if (!is_array($cache_data)) {
      $cache_data = array('prefix' => 'db');
    }
    if (!isset($cache_data['prefix'])) {
      $cache_data['prefix'] = 'db';
    }
    
    if (defined('STORE_DB_TRANSACTIONS') && STORE_DB_TRANSACTIONS == 'true') {    
      $queryStartTime = microtime(true);
    }
    
    $id = $cache_data['prefix'].'_'.md5(strtolower(preg_replace("'[\r\n\s]+'", '', $query)));
    $modified_cache->setID($id);
    
    $hit = false;
    $records = '';
    if ($modified_cache->isHit() === true) {
      $records = $modified_cache->get();
      $hit = true;
    }
    
    if (!is_array($records) || !isset($records['query'])) {
      // fetch data into array
      $records = array('query' => array());

      $result = xtc_db_query($query, $link);
      while ($record = xtc_db_fetch_array($result)) {
        $records['query'][] = $record;
      }
    
      $modified_cache->set($records);
      $modified_cache->setTags(array_merge(array('database', $cache_data['prefix']), ((isset($cache_data['tags'])) ? $cache_data['tags'] : array())));
    }
    
    if (defined('STORE_DB_TRANSACTIONS') && STORE_DB_TRANSACTIONS == 'true' && $hit === true) {
      $queryEndTime = microtime(true); 
      $processTime = number_format(round($queryEndTime - $queryStartTime, 3), 3, '.', '');
      if (defined('STORE_DB_SLOW_QUERY') && ((STORE_DB_SLOW_QUERY == 'true' && $processTime >= STORE_DB_SLOW_QUERY_TIME) || STORE_DB_SLOW_QUERY == 'false')) {
        xtc_db_slow_query_log($processTime, $query, 'QUERY CACHED');
      }
    }
    
    return $records['query'];
  }


  // quoted values of a statement become '?', unquoted numbers stay; diagnostics keep the form of the statement
  // a scan instead of a regular expression, which fails on long values and would drop the whole statement
  function xtc_db_mask_values($text) {
    $text = (string)$text;
    $length = strlen($text);
    $masked = '';
    $i = 0;
    while ($i < $length) {
      $plain = strcspn($text, '\'"', $i);
      $masked .= substr($text, $i, $plain);
      $i += $plain;
      if ($i >= $length) {
        break;
      }
      // the value ends at its quote, a backslash escapes the next character and a doubled quote stays inside
      $quote = $text[$i];
      $i ++;
      while ($i < $length) {
        $i += strcspn($text, '\\'.$quote, $i);
        if ($i >= $length) {
          break;
        }
        if ($text[$i] == '\\' || ($i + 1 < $length && $text[$i + 1] == $quote)) {
          $i += 2;
        } else {
          break;
        }
      }
      $i ++;
      $masked .= '\'?\'';
    }
    return $masked;
  }


  // a driver message quotes values without escaping them, an apostrophe of a value looks like the end of the quote;
  // so everything from the first to the last enclosing quote becomes '?', an apostrophe inside a word like doesn't stays
  function xtc_db_mask_error($text) {
    $text = (string)$text;
    $length = strlen($text);
    $first = -1;
    $last = -1;
    for ($i = 0; $i < $length; $i ++) {
      if ($text[$i] != '\'' && $text[$i] != '"') {
        continue;
      }
      if ($i > 0 && $i + 1 < $length && ctype_alpha($text[$i - 1]) && ctype_alpha($text[$i + 1])) {
        continue;
      }
      if ($first < 0) {
        $first = $i;
      }
      $last = $i;
    }
    if ($first < 0) {
      return $text;
    }
    return substr($text, 0, $first).'\'?\''.(($last > $first) ? substr($text, $last + 1) : '');
  }


  function xtc_db_slow_query_log($processTime, $query, $type) {
    $backtrace = debug_backtrace();
    
    $filename = DIR_FS_LOG.'mod_sql_'.((defined('RUN_MODE_ADMIN')) ? 'admin_' : '').strtolower(str_replace(' ', '_', $type)).'_'. date('Y-m-d') .'.log';
    error_log(date(STORE_PARSE_DATE_TIME_FORMAT) . ' ' . $type . ' found for URL: ' . mod_error_url(). "\n", 3, $filename);
    error_log(date(STORE_PARSE_DATE_TIME_FORMAT) . ' ' . $type . ' [' . $processTime . 's] ' . (($type == 'ERROR') ? xtc_db_mask_error($query) : xtc_db_mask_values($query)) . "\n", 3, $filename);
    $err = 0;
    for ($i=0, $n=count($backtrace); $i<$n; $i++) {
      if (isset($backtrace[$i]['file'])) {
        error_log(date(STORE_PARSE_DATE_TIME_FORMAT) . ' Backtrace #'.$err.' - '.$backtrace[$i]['file'].' called at Line '.$backtrace[$i]['line'] . "\n", 3, $filename);
        $err ++;
      }
    }
  }


  function xtc_db_data($data, $query = 'configuration') {
    foreach(auto_include(DIR_FS_CATALOG.'includes/extra/db_data/','php') as $file) require ($file);

    return $data;
  }
