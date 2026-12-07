<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // the one lock connection of a request, opened once: a second lock on the session's connection would release the
  // session lock on MySQL before 5.7.5, and a connection that is never persistent lets go of its locks with every
  // end of the request; the checkout keeps the lock of its attempt on it as well
  function xtc_order_lock_link() {
    static $connected = null;

    if ($connected === null) {
      $connected = is_object(xtc_db_connect(DB_SERVER, DB_SERVER_USERNAME, DB_SERVER_PASSWORD, DB_DATABASE, 'order_lock_link', false));
      // the connection waits idle while the request books and mails on its own connection, a short wait_timeout of the
      // server would close it and drop the locks; it ends with the request anyway, and without the setting it is not used
      if ($connected === true) {
        $connected = (xtc_db_query("SET SESSION wait_timeout = GREATEST(@@SESSION.wait_timeout, 28800)", 'order_lock_link') !== false);
      }
    }

    return $connected;
  }

  // the lock of an order, the same for the checkout, callbacks and webhooks: true when this request holds it, false
  // when another request still holds it after $timeout seconds, null without a lock connection; a request holds one
  // order lock at a time, because old servers keep one named lock per connection and would drop the first one
  function xtc_order_lock($orders_id, $timeout = 0, $release = false) {
    static $locked_id = 0;

    $orders_id = (int)$orders_id;

    if ($release === true) {
      if ($orders_id < 1 || $orders_id != $locked_id) {
        return false;
      }
      // without an answer the lock may still be held, and no other order may be locked
      $release_query = xtc_db_query("SELECT RELEASE_LOCK('".xtc_db_input(xtc_order_lock_name($orders_id))."') AS order_unlock", 'order_lock_link');
      if ($release_query === false) {
        return false;
      }
      $release_lock = xtc_db_fetch_array($release_query);
      if (!is_array($release_lock)) {
        return false;
      }
      $locked_id = 0;
      return (isset($release_lock['order_unlock']) && $release_lock['order_unlock'] == '1');
    }

    if ($orders_id < 1) {
      return false;
    }
    if ($locked_id != 0) {
      return ($locked_id == $orders_id);
    }
    if (xtc_order_lock_link() !== true) {
      return null;
    }

    $lock_query = xtc_db_query("SELECT GET_LOCK('".xtc_db_input(xtc_order_lock_name($orders_id))."', ".max(0, (int)$timeout).") AS order_lock", 'order_lock_link');
    if ($lock_query === false) {
      return null;
    }
    $lock = xtc_db_fetch_array($lock_query);
    if (is_array($lock) && isset($lock['order_lock']) && $lock['order_lock'] == '1') {
      $locked_id = $orders_id;
      return true;
    }
    // a lock without its answer may be held all the same, it is let go so the request holds none it does not know of
    if (!is_array($lock)) {
      xtc_db_query("SELECT RELEASE_LOCK('".xtc_db_input(xtc_order_lock_name($orders_id))."')", 'order_lock_link');
    }

    return false;
  }

  // releases only the lock this request holds
  function xtc_order_unlock($orders_id) {
    return xtc_order_lock($orders_id, 0, true);
  }

  // named locks are server wide, the name carries the database because two shops on one server share order numbers
  function xtc_order_lock_name($orders_id) {
    return 'MODord_'.md5(DB_DATABASE.'|'.TABLE_ORDERS).'_'.(int)$orders_id;
  }
