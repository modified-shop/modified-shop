<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

  require_once(DIR_FS_INC.'admin_gate_settings.inc.php');
  // the users page belongs to an installed module
  if (!is_file(admin_gate_file())) {
    return;
  }

  if (!defined('MENU_NAME_ADMIN_GATE')) {
    define('MENU_NAME_ADMIN_GATE', ((isset($_SESSION['language_code']) && $_SESSION['language_code'] == 'de') ? 'Admin-Passwortabfrage' : 'Admin password prompt'));
  }

  $add_contents[BOX_HEADING_CONFIGURATION][] = array(
    'admin_access_name' => 'admingate',
    'filename' => (defined('FILENAME_ADMIN_GATE') ? FILENAME_ADMIN_GATE : 'admingate.php'),
    'boxname' => MENU_NAME_ADMIN_GATE,
    'parameters' => '',
    'ssl' => '',
  );
