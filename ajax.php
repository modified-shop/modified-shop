<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2013-2016 [www.hackersolutions.com]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

// set the level of error reporting
@ini_set('display_errors', false);
error_reporting(0);

// prevent redirect to cart
define('DISPLAY_CART', 'false');

// Keep the request method and POST data of an AJAX call.
define('RUN_MODE_AJAX', true);

// use always session_id from URL for payment providers
define('SESSION_FORCE_COOKIE_USE', 'False');

// disable cache
if (!isset($_REQUEST['cache'])) {
  define('DB_CACHE', 'false');
  define('USE_CACHE', 'false');
}

if (isset($_REQUEST['speed'])) {
  // Start the clock for the page parse time log
  define('PAGE_PARSE_START_TIME', microtime(true));

  // configuration parameters
  if (file_exists('includes/local/configure.php')) {
    include_once('includes/local/configure.php');
  } else {
    include_once('includes/configure.php');
  }
} else {
  if (isset($_SERVER['REQUEST_METHOD'], $_GET['ext'], $_REQUEST['ext'])
      && $_SERVER['REQUEST_METHOD'] === 'POST'
      && $_GET['ext'] === 'get_shipping_methods'
      && $_REQUEST['ext'] === 'get_shipping_methods') {
    define('RUN_MODE_PAYPAL_SHIPPING_CALLBACK', true);
  }
  include_once('includes/application_top.php');
}

header('X-Content-Type-Options: nosniff');
header('Content-Type: text/plain');

if (!isset($_REQUEST['ext']) || !is_string($_REQUEST['ext'])) {
  die('no extension');
}

// check for extension
if (!isset($_REQUEST['ext'])) {
  die("no extension");
}

// extension
$ajax_ext = preg_replace("/[^a-z0-9\\.\\_]/i", "", $_REQUEST['ext']);

$ajax_ext_file = DIR_WS_INCLUDES . 'extra/ajax/' . $ajax_ext . '.php';

// Only send JSON or plain text.
$ajax_rt = (isset($_REQUEST['type']) && is_string($_REQUEST['type']) && strtolower($_REQUEST['type']) == 'plain') ? 'plain' : 'json';

// return error if file not exist or include it
!file_exists($ajax_ext_file) ? die('extension does not exist!') : include_once($ajax_ext_file);

// execute extension in ajax module dir
if (function_exists($ajax_ext)) {
  $response = $ajax_ext();
} elseif (class_exists($ajax_ext)) {
  $object =  new $ajax_ext;
  $method = isset($_REQUEST['method']) ? $_REQUEST['method'] : null;
  if ($method && method_exists($object, $method)) {
    $response = $object->$method();
  } elseif (method_exists($object, 'init')) {
    $response = $object->init($method);
  } else {
    die("method does not exist");
  }
} else {
  die("function or class does not exist");
}

// gzip compression
if (!isset($_REQUEST['speed'])
    && defined('GZIP_COMPRESSION')
    && GZIP_COMPRESSION == 'true' 
    && isset($ext_zlib_loaded)
    && $ext_zlib_loaded == true 
    && isset($ini_zlib_output_compression)
    && $ini_zlib_output_compression < 1
    && $encoding = xtc_check_gzip()
    )
{
  header('Content-Encoding: ' . $encoding);
}

if ($ajax_rt == 'json') {
  $response = json_encode($response);
  header('Content-Type: application/json');
} else {
  header('Content-Type: text/plain');
}

// response headers
header("Expires: Sun, 19 Nov 1978 05:00:00 GMT");
header("Last-Modified: " . gmdate('D, d M Y H:i:s') . " GMT");
header("Cache-Control: no-store, no-cache, must-revalidate");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// output
echo $response;

// gzip compression
if (!isset($_REQUEST['speed'])
    && defined('GZIP_COMPRESSION')
    && GZIP_COMPRESSION == 'true' 
    && isset($ext_zlib_loaded)
    && $ext_zlib_loaded == true 
    && isset($ini_zlib_output_compression)
    && $ini_zlib_output_compression < 1
    )
{
  xtc_gzip_output(GZIP_LEVEL);
}

// log parse time
if (defined('STORE_PAGE_PARSE_TIME') && STORE_PAGE_PARSE_TIME == 'true') {
  $parse_time = number_format((microtime(true) - PAGE_PARSE_START_TIME), 3);
  if ($parse_time >= STORE_PAGE_PARSE_TIME_THRESHOLD) {
    require_once(DIR_FS_INC.'strip_session_id_from_url.inc.php');
    error_log(date(STORE_PARSE_DATE_TIME_FORMAT) . ' [' . $parse_time . 's] ' . strip_session_id_from_url((string)getenv('REQUEST_URI'), array('sec', 'key')) . "\n", 3, DIR_FS_LOG.'mod_parsetime_'. date('Y-m-d') .'.log');
  }
}
