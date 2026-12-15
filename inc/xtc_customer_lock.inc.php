<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // serializes the removal of a guest account with its conversion into a customer account, without a transaction on
  // every storage engine; a plain connection of its own like xtc_email_address_lock(), and one customer lock per request
  // at a time, because old servers keep one named lock per connection
  function xtc_customer_lock($customers_id, $release = false) {
    static $lock_name = '';

    if ($release === true) {
      if ($lock_name != '') {
        xtc_db_query("SELECT RELEASE_LOCK('".xtc_db_input($lock_name)."')", 'customer_lock_link');
        xtc_db_close('customer_lock_link');
        $lock_name = '';
      }
      return true;
    }

    $customers_id = (int)$customers_id;
    if ($customers_id < 1 || $lock_name != '') {
      return false;
    }

    // named locks are server wide, the name carries the database of this shop
    $name = 'MODcus_'.md5(DB_DATABASE.'|'.TABLE_CUSTOMERS).'_'.$customers_id;
    if (!is_object(xtc_db_connect(DB_SERVER, DB_SERVER_USERNAME, DB_SERVER_PASSWORD, DB_DATABASE, 'customer_lock_link', false))) {
      return false;
    }

    $lock_query = xtc_db_query("SELECT GET_LOCK('".xtc_db_input($name)."', 10) AS customer_lock", 'customer_lock_link');
    $lock = (($lock_query !== false) ? xtc_db_fetch_array($lock_query) : false);
    if (is_array($lock) && isset($lock['customer_lock']) && $lock['customer_lock'] == '1') {
      $lock_name = $name;
      return true;
    }

    // closing the connection lets go of a lock whose answer got lost
    xtc_db_close('customer_lock_link');
    return false;
  }
