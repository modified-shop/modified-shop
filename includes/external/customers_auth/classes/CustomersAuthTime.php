<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // times of the module tables: DATETIME in local time like the shop, NULL means never;
  // PHP stays the only clock, the code works with unix times and converts at the database
  class CustomersAuthTime {

    // SQL value of a unix time: quoted DATETIME, NULL for 0 or less
    public static function sql($time) {
      $time = (int)$time;
      return ($time > 0 ? "'".date('Y-m-d H:i:s', $time)."'" : 'NULL');
    }


    // unix time of a DATETIME value from the database, 0 for NULL and invalid values
    public static function unix($value) {
      if (!is_string($value) || $value === '' || strpos($value, '0000-00-00') === 0) {
        return 0;
      }
      $time = strtotime($value);
      return ($time === false ? 0 : (int)$time);
    }

  }
