<?php
$file_contents = 
'<?php' . PHP_EOL .
'/* --------------------------------------------------------------' . PHP_EOL .
'   $Id$' . PHP_EOL .
'' . PHP_EOL .
'   modified eCommerce Shopsoftware' . PHP_EOL .
'   http://www.modified-shop.org' . PHP_EOL .
'' . PHP_EOL .
'   Copyright (c) 2009 - 2013 [www.modified-shop.org]' . PHP_EOL .
'   --------------------------------------------------------------' . PHP_EOL .
'   based on:' . PHP_EOL .
'   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)' . PHP_EOL .
'   (c) 2002-2003 osCommerce (configure.php,v 1.13 2003/02/10); www.oscommerce.com' . PHP_EOL .
'   (c) 2003 XT-Commerce (configure.php)' . PHP_EOL .
'' . PHP_EOL .
'   Released under the GNU General Public License' . PHP_EOL .
'   --------------------------------------------------------------*/' . PHP_EOL .
'' . PHP_EOL .
'  // Define the webserver and path parameters' . PHP_EOL .
'  // * DIR_FS_* = Filesystem directories (local/physical)' . PHP_EOL .
'  // * DIR_WS_* = Webserver directories (virtual/URL)' . PHP_EOL .
'' . PHP_EOL .
'  // global defines' . PHP_EOL .
'  defined(\'DIR_FS_DOCUMENT_ROOT\') OR define(\'DIR_FS_DOCUMENT_ROOT\', ' . var_export((string)DIR_FS_DOCUMENT_ROOT, true) . '); // absolute path' . PHP_EOL .
'  defined(\'DIR_FS_CATALOG\') OR define(\'DIR_FS_CATALOG\', DIR_FS_DOCUMENT_ROOT); // absolute path' . PHP_EOL .
'  defined(\'DIR_WS_CATALOG\') OR define(\'DIR_WS_CATALOG\', ' . var_export((string)DIR_WS_CATALOG, true) . '); // relative path' . PHP_EOL .
'' . PHP_EOL .
'  if (is_file(DIR_FS_CATALOG.\'inc/auto_include.inc.php\')' . PHP_EOL . 
'      && is_dir(DIR_FS_CATALOG.\'includes/extra/configure/\')' . PHP_EOL . 
'      )' . PHP_EOL . 
'  {' . PHP_EOL . 
'    // auto include' . PHP_EOL .
'    require_once (DIR_FS_CATALOG.\'inc/auto_include.inc.php\');' . PHP_EOL .
'' . PHP_EOL .
'    foreach(auto_include(DIR_FS_CATALOG.\'includes/extra/configure/\',\'php\') as $file) require_once ($file);' . PHP_EOL .
'  }'. PHP_EOL .
'' . PHP_EOL .
'  // define our database connection' . PHP_EOL .
'  defined(\'DB_MYSQL_TYPE\') OR define(\'DB_MYSQL_TYPE\', ' . var_export((string)$db_type, true) . '); // define mysql type set to \'mysql\' or \'mysqli\'' . PHP_EOL .
'  defined(\'DB_SERVER\') OR define(\'DB_SERVER\', ' . var_export((string)$db_server, true) . '); // eg, localhost - should not be empty for productive servers' . PHP_EOL .
'  defined(\'DB_SERVER_USERNAME\') OR define(\'DB_SERVER_USERNAME\', ' . var_export((string)$db_username, true) . ');' . PHP_EOL .
'  defined(\'DB_SERVER_PASSWORD\') OR define(\'DB_SERVER_PASSWORD\', ' . var_export((string)$db_password, true) . ');' . PHP_EOL .
'  defined(\'DB_DATABASE\') OR define(\'DB_DATABASE\', ' . var_export((string)$db_database, true) . ');' . PHP_EOL .
'  defined(\'DB_SERVER_CHARSET\') OR define(\'DB_SERVER_CHARSET\', ' . var_export((string)$db_charset, true) . '); // set db charset \'utf8\', \'utf8mb4\' or \'latin1\'' . PHP_EOL .
'  defined(\'DB_SERVER_ENGINE\') OR define(\'DB_SERVER_ENGINE\', ' . var_export((string)$db_engine, true) . '); // set db engine \'InnoDB\' or \'MyISAM\'' . PHP_EOL .
'  defined(\'USE_PCONNECT\') OR define(\'USE_PCONNECT\', ' . var_export((string)$db_pconnect, true) . '); // use persistent connections?' . PHP_EOL .
'' . PHP_EOL .
'  // server' . PHP_EOL .
'  defined(\'HTTP_SERVER\') OR define(\'HTTP_SERVER\', ' . var_export((string)$http_server, true) . '); // eg, http://localhost - should not be empty for productive servers' . PHP_EOL .
'  defined(\'HTTPS_SERVER\') OR define(\'HTTPS_SERVER\', ' . var_export((string)$https_server, true) . '); // eg, https://localhost - should not be empty for productive servers' . PHP_EOL .
'' . PHP_EOL .
'  // secure SSL' . PHP_EOL .
'  defined(\'ENABLE_SSL\') OR define(\'ENABLE_SSL\', ' . (($use_ssl == 'true') ? 'true' : 'false') . '); // secure webserver for checkout procedure?' . PHP_EOL .
'' . PHP_EOL .
'  // session handling' . PHP_EOL .
'  defined(\'STORE_SESSIONS\') OR define(\'STORE_SESSIONS\', ' . var_export((($session == 'user') ? 'mysql' : (string)$session), true) . '); // set to \'files\' for default php handler or set to custom handler like \'mysql\'' . PHP_EOL .                     
'  defined(\'SHOP_SESSION_NAME\') OR define(\'SHOP_SESSION_NAME\', ' . var_export((string)$session_name, true) . '); // name of the session cookie, MOD + 1 to 26 letters + sid - a shop below the domain of another shop needs a name of its own that appears nowhere else in its addresses, e.g. MODstagingsid' . PHP_EOL .
'' . PHP_EOL .
'  // timezone' . PHP_EOL .
'  defined(\'DEFAULT_TIMEZONE\') OR define(\'DEFAULT_TIMEZONE\', \'Europe/Berlin\');' . PHP_EOL .                     
'' . PHP_EOL .
'  // password pepper (store additionally in a safe place!)' . PHP_EOL .
'  defined(\'PASSWORD_HMAC\') OR define(\'PASSWORD_HMAC\', ' . var_export((string)$password_hmac, true) . '); // to be used to encrypt customer passwords hashes - ATTENTION: The loss of this password pepper leads to the fact that no customer can log in the store with his password any more, so store this password in a safe place if used!' . PHP_EOL .                     
'' . PHP_EOL .
'  if (DB_DATABASE != \'\') {' . PHP_EOL . 
'    // set admin directory DIR_ADMIN' . PHP_EOL . 
'    require_once(DIR_FS_CATALOG.\'inc/set_admin_directory.inc.php\');' . PHP_EOL .
'' . PHP_EOL .
'    // include standard settings' . PHP_EOL .
'    require_once(DIR_FS_CATALOG.(defined(\'RUN_MODE_ADMIN\')? DIR_ADMIN : \'\').\'includes/paths.php\');'. PHP_EOL .
'  }'. PHP_EOL .
'';
