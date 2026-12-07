<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  require_once (DIR_FS_INC.'strip_session_id_from_url.inc.php');

  function xtc_tracking_is_password_reset($parts) {
    return isset($parts['path']) && basename($parts['path']) == FILENAME_PASSWORD_DOUBLE_OPT;
  }

  function xtc_tracking_clean_referer($url) {
    if (xtc_tracking_is_password_reset(parse_url($url))) {
      return substr($url, 0, strcspn($url, '?#'));
    }
    return strip_session_id_from_url($url, array('key'));
  }
