<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // one row of orders_duties as order_duties reads it
  class order_duty {

    var $orders_id = 0;
    var $orders_products_id = 0;
    var $class = '';
    var $reference_id = 0;
    var $state = 0;
    var $attempts = 0;
    var $completed = 0;
    var $failed = 0;
    var $date_added = null;
    var $date_completed = null;
    var $last_modified = null;

    // the markers of the last mail handed over, sorted
    var $markers = array();

    // false for a row older than its order, left by a deleted order whose number came back
    var $current = false;

    function __construct($row = array()) {
      if (!is_array($row)) {
        return;
      }
      foreach (array('orders_id', 'orders_products_id', 'reference_id', 'state', 'attempts', 'completed', 'failed') as $key) {
        if (isset($row[$key])) {
          $this->$key = (int)$row[$key];
        }
      }
      foreach (array('date_added', 'date_completed', 'last_modified') as $key) {
        if (isset($row[$key]) && $row[$key] != '') {
          $this->$key = (string)$row[$key];
        }
      }
      if (isset($row['class'])) {
        $this->class = (string)$row['class'];
      }
      if (isset($row['markers'])) {
        $this->markers = order_duties::markers((string)$row['markers'], false);
      }
      $this->current = (isset($row['current']) && (int)$row['current'] === 1);
    }

  }
