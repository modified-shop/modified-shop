<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // Do not follow an existing link or overwrite a directory at the final write path.
  function check_export_target($path) {
    return !is_link($path) && (!file_exists($path) || is_file($path));
  }
