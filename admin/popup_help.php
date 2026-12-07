<?php
 /* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

define('RUN_MODE_ADMIN',true);
@ini_set('display_errors', false);
require('includes/configure.php');

foreach (array('lng', 'type', 'modul') as $parameter) {
  if (!isset($_GET[$parameter]) || !is_string($_GET[$parameter])
      || !preg_match('/\A[\w-]+\z/', $_GET[$parameter])) {
    die( 'No help file found!' );
  }
}

$languages_dir = realpath(DIR_FS_LANGUAGES);
if ($languages_dir === false) {
  die( 'No help file found!' );
}
$languages_dir = rtrim($languages_dir, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
$help_file = realpath($languages_dir.$_GET['lng'].'/modules/'.$_GET['type'].'/'.$_GET['modul'].'.php');

if ($help_file === false || strpos($help_file, $languages_dir) !== 0
    || substr($help_file, -4) !== '.php' || !is_file($help_file) || !is_readable($help_file)) {
  die( 'No help file found!' );
}

include($help_file);

if (defined(strtoupper('MODULE_'.$_GET['type'].'_'.str_ireplace('OT_','',$_GET['modul']).'_HELP_TEXT'))) {
  $const= constant(strtoupper('MODULE_'.$_GET['type'].'_'.str_ireplace('OT_','',$_GET['modul']).'_HELP_TEXT'));
} else {
  die( 'No help file found!' );
}
?>
<html>
<head>
 <title>Hilfe/Help</title>
 <link rel="stylesheet" type="text/css" href="includes/popup_help.css">
 <meta name="robots" content="noindex" />
</head>
<body>
 <div style="width:97%; padding:10px;">
  <?php echo (isset($const) ? $const : ''); ?>
 </div>
 <div style="width:97%; padding:10px; text-align:center;">
  <input type="button" value="Close Window" onclick="window.close()">
 </div>
</body>
</html>