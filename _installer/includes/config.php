<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/
   
   
  define('MODIFIED_SQL', 'includes/sql/modified.sql');
  
  // config
  define('EMAIL_SQL_ERRORS', 'false');
  define('TEMPLATE_ENGINE','smarty_3');
  define('SEARCH_ENGINE_FRIENDLY_URLS', 'false');
  define('SESSION_FORCE_COOKIE_USE', 'True');
  define('DEFAULT_TEMPLATE', 'tpl_modified_responsive');

  // min / max  
  define('SSL_VERSION_MIN', '1.2');
  define('PHP_VERSION_MIN', '8.0.0');
  define('PHP_VERSION_MAX', '8.5.99');
  define('DB_MYSQL_VERSION_MIN', '8.0.0');
  define('DB_MARIADB_VERSION_MIN', '10.2.4');
  
  // permission
  define('CHMOD_WRITEABLE', 0775);
  define('CHMOD_NONWRITEABLE', 0444);
  
  // update
  define('UPDATE_MAX_RELOADS', 100000000);
    
  define('ENTRY_FIRST_NAME_MIN_LENGTH', 2);
  define('ENTRY_LAST_NAME_MIN_LENGTH', 2);
  define('ENTRY_EMAIL_ADDRESS_MIN_LENGTH', 6);
  define('ENTRY_STREET_ADDRESS_MIN_LENGTH', 4);
  define('ENTRY_POSTCODE_MIN_LENGTH', 4);
  define('ENTRY_CITY_MIN_LENGTH', 3);
  define('ENTRY_PASSWORD_MIN_LENGTH', 8);
  
  define('RM', true);
  define('RUN_MODE_INSTALLER', true);
