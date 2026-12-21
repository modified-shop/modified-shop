<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // admin/backup_restore.php boots without the prompt and loads this through its auto_include;
  // no database: the restore replaces its tables
  require_once(DIR_FS_INC.'admin_gate_settings.inc.php');
  $admin_gate = admin_gate_settings();

  if ($admin_gate['installed'] === true
      && ($admin_gate['valid'] === false
          || ($admin_gate['active'] === true && !admin_gate_released($admin_gate))
          )
      )
  {
    unset($_SESSION['SECName'], $_SESSION['SECToken'], $_SESSION['restore']);
    die('Direct Access to this location is not allowed.');
  }
  unset($admin_gate);
