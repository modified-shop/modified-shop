<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware - community made shopping
   http://www.modified-shop.org

   Copyright (c) 2009 - 2012 modified eCommerce Shopsoftware
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // needs DB_MYSQL_VERSION_MIN and DB_MARIADB_VERSION_MIN
  // valid: true, false, or null if the version is not recognized
  function get_database_server_version($link = 'db_link') {
    $check_query = xtc_db_query("SELECT VERSION() AS version", $link);
    $check = xtc_db_fetch_array($check_query);
    $full = ((is_array($check) && isset($check['version'])) ? (string)$check['version'] : '');

    $mariadb = (stripos($full, 'mariadb') !== false);
    if ($mariadb === true) {
      // MariaDB before 11.0 prepends 5.5.5- for the replication protocol
      $full = preg_replace('/^5\.5\.5-/', '', $full);
    }

    $version = '';
    if (preg_match('/^(\d+\.\d+\.\d+)/', $full, $matches)) {
      $version = $matches[1];
    }

    $min = (($mariadb === true) ? DB_MARIADB_VERSION_MIN : DB_MYSQL_VERSION_MIN);

    return array(
      'name' => (($mariadb === true) ? 'MariaDB' : 'MySQL'),
      'version' => $version,
      'full' => $full,
      'min' => $min,
      'valid' => (($version != '') ? version_compare($version, $min, '>=') : null),
    );
  }
