<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // the transitions of a duty row and the rule whether a mail goes out, without the database
  class order_duty_rules {

    const START = 'start';
    const SENT = 'sent';
    const FAILED = 'failed';

    // per event the counter it raises, the state of a new row and the states it changes; any other state stays
    private const EVENTS = array(
      self::START => array(
        'counter' => 'attempts',
        'date' => '',
        'new' => order_duties::WORKING,
        'states' => array(order_duties::OPEN => order_duties::WORKING),
      ),
      self::SENT => array(
        'counter' => 'completed',
        'date' => 'date_completed',
        'new' => order_duties::DONE,
        'states' => array(
          order_duties::OPEN => order_duties::DONE,
          order_duties::WORKING => order_duties::DONE,
          order_duties::UNCLEAR => order_duties::DONE,
        ),
      ),
      self::FAILED => array(
        'counter' => 'failed',
        'date' => '',
        'new' => order_duties::OPEN,
        'states' => array(order_duties::WORKING => order_duties::OPEN),
      ),
    );


    static function known($event) {
      return (is_string($event) && isset(self::EVENTS[$event]));
    }


    // the state after the event, null as the state before means no row; null for an unknown event
    static function next($state, $event) {
      if (!self::known($event)) {
        return null;
      }
      if ($state === null) {
        return self::EVENTS[$event]['new'];
      }
      $state = (int)$state;
      return (isset(self::EVENTS[$event]['states'][$state]) ? self::EVENTS[$event]['states'][$state] : $state);
    }


    static function counter($event) {
      return (self::known($event) ? self::EVENTS[$event]['counter'] : '');
    }


    // the date column the event sets, empty for none
    static function date($event) {
      return (self::known($event) ? self::EVENTS[$event]['date'] : '');
    }


    // the new state as an SQL expression on the column of the old one
    static function sql($event, $column = 'state') {
      if (!self::known($event)) {
        return $column;
      }
      $sql = 'CASE '.$column;
      foreach (self::EVENTS[$event]['states'] as $before => $after) {
        $sql .= ' WHEN '.(int)$before.' THEN '.(int)$after;
      }
      return $sql.' ELSE '.$column.' END';
    }


    // only a row done of this order stops a mail, unless the mail carries a marker the last one handed over lacked;
    // the administration always sends
    static function locks($duty, $forced, $markers = array()) {
      return ($forced !== true
              && $duty instanceof order_duty
              && $duty->state === order_duties::DONE
              && $duty->current === true
              && count(array_diff((is_array($markers) ? $markers : array()), $duty->markers)) == 0
              );
    }

  }
