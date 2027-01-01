<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // the one lock connection of a request: a second lock on the session's connection would release the session lock on
  // MySQL before 5.7.5, and a connection that is never persistent lets go of its locks with every end of the request;
  // the checkout keeps the lock of its attempt on it as well. A failed attempt to open it is tried again by the next
  // call, so one fault does not stop a run over many orders; $retire closes it, which lets go of all its locks
  function xtc_order_lock_link($retire = false) {
    static $connected = null;

    if ($retire === true) {
      if ($connected === true) {
        xtc_db_close('order_lock_link');
      }
      $GLOBALS['order_lock_link'] = null;
      $connected = null;
      return null;
    }

    if ($connected !== true) {
      $connected = is_object(xtc_db_connect(DB_SERVER, DB_SERVER_USERNAME, DB_SERVER_PASSWORD, DB_DATABASE, 'order_lock_link', false));
      // the connection waits idle while the request books and mails on its own connection, a short wait_timeout of the
      // server would close it and drop the locks; it ends with the request anyway. A server may cap or refuse the value,
      // the connection serves all the same, the checkout learns of a lost lock before it books or completes
      if ($connected === true) {
        // MySQL 8 takes only an unsigned value
        xtc_db_query("SET SESSION wait_timeout = GREATEST(@@SESSION.wait_timeout, CAST(28800 AS UNSIGNED))", 'order_lock_link');
      }
    }

    return $connected;
  }

  // true only while the lock connection still holds the named lock, a closed connection has let go of it; the query
  // also counts as activity of the idle connection
  function xtc_order_lock_held($lock_name) {
    if (xtc_order_lock_link() !== true) {
      return false;
    }
    $held_query = xtc_db_query("SELECT IS_USED_LOCK('".xtc_db_input($lock_name)."') = CONNECTION_ID() AS lock_held", 'order_lock_link');
    $held = (($held_query !== false) ? xtc_db_fetch_array($held_query) : false);

    return (is_array($held) && isset($held['lock_held']) && $held['lock_held'] == '1');
  }

  // the lock of an order, the same for the checkout, callbacks and webhooks: true when this request holds it, false
  // when another request still holds it after $timeout seconds, null without a lock connection; a request holds one
  // order lock at a time, because old servers keep one named lock per connection and would drop the first one. A module
  // may lock the order the checkout of the same request holds: the calls are counted, the outermost unlock lets go
  function xtc_order_lock($orders_id, $timeout = 0, $release = false) {
    static $locked_id = 0;
    static $depth = 0;

    $orders_id = (int)$orders_id;

    if ($release === true) {
      if ($orders_id < 1 || $orders_id != $locked_id) {
        return false;
      }
      if ($depth > 1) {
        $depth--;
        return true;
      }
      $depth = 0;
      // without an answer the lock may be held or gone: the request locks no order until its next lock has closed the
      // connection (-1); the state is set before the query, a query hook may end it with an exception after the server
      // let go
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
    if ($locked_id == -1) {
      // a lock without its answer: closing the connection lets go of it, this lock takes a new one
      xtc_order_lock_link(true);
      $locked_id = 0;
    }
    if ($locked_id != 0) {
      if ($locked_id != $orders_id) {
        return false;
      }
      $depth++;
      return true;
    }
    if (xtc_order_lock_link() !== true) {
      return null;
    }

    // a lock without its answer may be held all the same, also when a query hook ends the query with an exception: until
    // an answer tells otherwise or the next lock closes the connection, the request locks no other order (-1)
    $locked_id = -1;
    $lock_query = xtc_db_query("SELECT GET_LOCK('".xtc_db_input(xtc_order_lock_name($orders_id))."', ".max(0, (int)$timeout).") AS order_lock", 'order_lock_link');
    $lock = (($lock_query !== false) ? xtc_db_fetch_array($lock_query) : false);
    if (is_array($lock) && isset($lock['order_lock']) && $lock['order_lock'] == '1') {
      $locked_id = $orders_id;
      $depth = 1;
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
