<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/


$error_files = array();
$ext_array = array('dev', 'all', 'err', 'shop', 'admin', 'none');
foreach($ext_array as $ext) {
  if (is_file(DIR_FS_CATALOG.'export/_error_reporting.'.$ext)) {
    $error_files[] = $ext;
  }
}
$LogLevel = mod_get_log_level($error_files);

// include needed class
require_once(DIR_FS_CATALOG.'includes/classes/class.logger.php');
$LoggingManager = new LoggingManager(DIR_FS_LOG.'mod_%s_'.((defined('RUN_MODE_ADMIN')) ? 'admin_' : '').'%s.log', 'modified', strtolower($LogLevel));


/**
 * check for LogLevel
 */
function mod_get_log_level($error_reporting_array) {
  $error_reporting = basename((string)array_shift($error_reporting_array));
    
  switch ($error_reporting) {
    case 'err':
      $LogLevel = 'ERROR';
      error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_WARNING);
      break;
    case 'shop':
    case 'admin':
      if (($error_reporting == 'admin' && defined('RUN_MODE_ADMIN')) 
          || ($error_reporting == 'shop' && !defined('RUN_MODE_ADMIN'))
          )
      {
        $LogLevel = 'WARNING';
        error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
      } else {
        $LogLevel = mod_get_log_level($error_reporting_array);
      }
      break;
    case 'dev':
      $LogLevel = 'DEBUG';
      @ini_set('display_errors', true);
      error_reporting(-1);
      break;
    case 'none':
      $LogLevel = 'NONE';
      error_reporting(0);
      break;
    default:
      $LogLevel = 'NOTICE';
      error_reporting(E_ALL);
      break;
  }
  
  return $LogLevel;
}

/**
 * Error handler, passes flow over the exception logger with new ErrorException.
 */
function mod_log_error($num, $str, $file, $line, $context=null)
{
  mod_log_exception_handler(new ErrorException($str, 0, $num, $file, $line));
}

/**
 * check if exception is an valid object
 */
function mod_log_exception_handler($e) {
  if (is_object($e)) {
    mod_log_exception($e);
  }
}

/**
 * Uncaught exception handler.
 */
function mod_log_exception($e)
{
  global $error_exceptions, $sql_error, $sql_query, $LoggingManager, $LogLevel;
  
  if (!is_object($LoggingManager)) {
    $LoggingManager = new LoggingManager(DIR_FS_LOG.'mod_%s_'.((defined('RUN_MODE_ADMIN')) ? 'admin_' : '').'%s.log', 'modified', strtolower($LogLevel));
  }
  
  if (strpos($e->getFile(), 'templates_c') !== false
      || strpos($e->getFile(), 'cache') !== false
      || $LogLevel === 'NONE') return;

  if (!is_array($error_exceptions)) {
    $error_exceptions = array();
  }

  if (is_object($e)) {
    $backtrace = $e->getTrace();
    $error = array();
    $error['number'] = (method_exists($e, 'getseverity') ? $e->getseverity() : 'UNDEFINED_ERROR');
    $error['name'] = (($error['number'] != 'UNDEFINED_ERROR') ? mod_error_level($error['number']) : 'ERROR');
    $error['line'] = $e->getLine();
    $error['file'] = $e->getFile();
    $error['message'] = $e->getMessage();
    $index = md5($error['name'].$error['line'].$error['file'].$error['message']);

    if (!isset($error_exceptions[$error['name']][$index])) {
      // pass the charset explicitly, the ini default_charset may hold a value the html functions reject
      $log_charset = function_exists('get_default_charset') ? get_default_charset() : 'UTF-8';
      $message = html_entity_decode($error['message'], ENT_QUOTES | ENT_SUBSTITUTE, $log_charset);

      $error_exceptions[$error['name']][$index] = sprintf(
        <<<'HTML'
        <table style="width: 1000px; display: inline-block;">
          <tr style="color:#000; background-color:#e6e6e6;"><th style="width:100px;">Type</th><td style="width:900px;">%s</td></tr>
          <tr style="color:#000; background-color:#F0F0F0;"><th>Message</th><td>%s</td></tr>
          <tr style="color:#000; background-color:#e6e6e6;"><th>File</th><td>%s</td></tr>
          <tr style="color:#000; background-color:#F0F0F0;"><th>Line</th><td>%s</td></tr>
        HTML,
        // an error message can carry request data, so escape everything that goes into the table
        htmlspecialchars($error['name'], ENT_QUOTES | ENT_SUBSTITUTE, $log_charset),
        htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, $log_charset),
        htmlspecialchars($error['file'], ENT_QUOTES | ENT_SUBSTITUTE, $log_charset),
        (int)$error['line']
      ) . PHP_EOL;
      $traceIndex = 0;
      foreach ($backtrace as $frame) {
        $file = $frame['file'] ?? null;
        if (!is_string($file)) {
          continue;
        }

        $location = isset($frame['line']) ? sprintf('%s called at Line %d', $file, $frame['line']) : $file;

        $error_exceptions[$error['name']][$index] .= sprintf(
          '  <tr style="color:#000; background-color:#e6e6e6;"><th>Backtrace #%d</th><td>%s</td></tr>%s',
          $traceIndex,
          htmlspecialchars($location, ENT_QUOTES | ENT_SUBSTITUTE, $log_charset),
          PHP_EOL
        );
        $traceIndex++;
      }
      $error_exceptions[$error['name']][$index] .= '</table>' . PHP_EOL;

      // write Logfile
      $LoggingManager->log($error['name'], $error['name'].' found for URL: ' . mod_error_url());
      $LoggingManager->log(
        $error['name'],
        $message . ' in File: ' . $error['file'] . ' on Line: ' . $error['line']
      );
      $traceIndex = 0;
      foreach ($backtrace as $frame) {
        $file = $frame['file'] ?? null;
        if (!is_string($file)) {
          continue;
        }

        $location = isset($frame['line']) ? sprintf('%s called at Line %d', $file, $frame['line']) : $file;

        $LoggingManager->log(
          $error['name'],
          sprintf('Backtrace #%d - %s', $traceIndex, $location)
        );
        $traceIndex++;
      }
    }
  }
}

/**
 * Checks for a fatal error, work around for set_error_handler not working on fatal errors.
 */
function mod_check_for_fatal()
{
  $error = error_get_last();
  if (is_array($error) && $error['type'] == E_ERROR) {
    mod_log_error($error['type'], $error['message'], $error['file'], $error['line']);
  }
}

/**
 * translate error number.
 */
function mod_error_level($type)
{
  switch($type) {
    case E_ERROR: // 1 //
      return 'ERROR';
    case E_WARNING: // 2 //
      return 'WARNING';
    case E_PARSE: // 4 //
      return 'INFO';
    case E_NOTICE: // 8 //
      return 'NOTICE';
    case E_CORE_ERROR: // 16 //
      return 'ERROR';
    case E_CORE_WARNING: // 32 //
      return 'WARNING';
    case E_CORE_ERROR: // 64 //
      return 'ERROR';
    case E_CORE_WARNING: // 128 //
      return 'WARNING';
    case E_USER_ERROR: // 256 //
      return 'ERROR';
    case E_USER_WARNING: // 512 //
      return 'WARNING';
    case E_USER_NOTICE: // 1024 //
      return 'CUSTOM';
    case E_RECOVERABLE_ERROR: // 4096 //
      return 'ERROR';
    case E_DEPRECATED: // 8192 //
      return 'DEBUG';
    case E_USER_DEPRECATED: // 16384 //
      return 'DEBUG';
  }
  return $type;
}


/**
 * clean url params
 */
function mod_error_url() {
  $uri = $_SERVER['REQUEST_URI'];
  if (strpos($uri, '?') !== false) {
    // the whole query is rebuilt and so encoded, a second ? must not keep raw input in the log
    $params = explode('?', $uri, 2);
    parse_str($params[1], $params_array);
    
    require_once(DIR_FS_CATALOG.'inc/get_session_name.inc.php');
    // also MODsid, the cookie of another shop on the parent domain carries a session id under that name
    if (isset($params_array['MODsid'])) unset($params_array['MODsid']);
    if (isset($params_array[get_session_name()])) unset($params_array[get_session_name()]);
    if (isset($params_array['sec'])) unset($params_array['sec']);
    // the access value of reset, confirmation and download links
    if (isset($params_array['key'])) unset($params_array['key']);
    
    $params[1] = http_build_query($params_array, '', '&');
    $uri = implode('?', $params);
  }
  // the path reaches the log as sent, so everything outside the URL characters is encoded
  $uri = preg_replace_callback('/[^A-Za-z0-9\/\-._~%!$&\'()*+,;=:@?#\[\]]/', function ($match) {
    return rawurlencode($match[0]);
  }, $uri);
  return $uri;
}


/**
 * set error functions.
 */
register_shutdown_function('mod_check_for_fatal');
set_error_handler('mod_log_error');
set_exception_handler('mod_log_exception_handler');
?>