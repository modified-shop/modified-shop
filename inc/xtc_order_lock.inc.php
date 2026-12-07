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
      // server would close it and drop the locks; it ends with the request anyway. A server may cap the value without an
      // error, an hour is still far more than a checkout request runs; below that the connection is not used
      if ($connected === true) {
        $connected = false;
        if (xtc_db_query("SET SESSION wait_timeout = GREATEST(@@SESSION.wait_timeout, 28800)", 'order_lock_link') !== false) {
          $timeout_query = xtc_db_query("SELECT @@SESSION.wait_timeout AS wait_timeout", 'order_lock_link');
          $timeout = (($timeout_query !== false) ? xtc_db_fetch_array($timeout_query) : false);
          $connected = (is_array($timeout) && isset($timeout['wait_timeout']) && (int)$timeout['wait_timeout'] >= 3600);
        }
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
      // without an answer the lock may be held or gone: the request locks no order any more, also not this one (-1);
      // the state is set before the query, a query hook may end it with an exception after the server let go
      $locked_id = -1;
      $release_query = xtc_db_query("SELECT RELEASE_LOCK('".xtc_db_input(xtc_order_lock_name($orders_id))."') AS order_unlock", 'order_lock_link');
      $release_lock = (($release_query !== false) ? xtc_db_fetch_array($release_query) : false);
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

    // a lock without its answer may be held all the same, also when a query hook ends the query with an exception: until
    // an answer tells otherwise the request locks no other order (-1)
    $locked_id = -1;
    $lock_query = xtc_db_query("SELECT GET_LOCK('".xtc_db_input(xtc_order_lock_name($orders_id))."', ".max(0, (int)$timeout).") AS order_lock", 'order_lock_link');
    $lock = (($lock_query !== false) ? xtc_db_fetch_array($lock_query) : false);
    if (is_array($lock) && isset($lock['order_lock']) && $lock['order_lock'] == '1') {
      $locked_id = $orders_id;
      return true;
    }
    if (is_array($lock)) {
      $locked_id = 0;
    } else {
      // it is let go, and only a confirmed release frees the request for another order
      $release_query = xtc_db_query("SELECT RELEASE_LOCK('".xtc_db_input(xtc_order_lock_name($orders_id))."') AS order_unlock", 'order_lock_link');
      $release_lock = (($release_query !== false) ? xtc_db_fetch_array($release_query) : false);
      if (is_array($release_lock)) {
        $locked_id = 0;
      }
    }

    return (($lock_query === false) ? null : false);
  }

  // releases only the lock this request holds
  function xtc_order_unlock($orders_id) {
    return xtc_order_lock($orders_id, 0, true);
  }

  // named locks are server wide, the name carries the database because two shops on one server share order numbers
  function xtc_order_lock_name($orders_id) {
    return 'MODord_'.md5(DB_DATABASE.'|'.TABLE_ORDERS).'_'.(int)$orders_id;
  }
