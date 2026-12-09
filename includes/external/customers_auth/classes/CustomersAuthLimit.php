<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // failure counters per account or IP; the key is a hash, so no IP address is stored
  // every statement is atomic on its own, there are no transactions
  class CustomersAuthLimit {

    // password: 5 failures per account, then 5 minutes pause
    const PASSWORD_MAX = 5;
    const PASSWORD_WINDOW = 900;
    const PASSWORD_PAUSE = 300;

    // any login failure per IP: 20 within 15 minutes, then 15 minutes pause
    const IP_MAX = 20;
    const IP_WINDOW = 900;
    const IP_PAUSE = 900;


    // HMAC with a subkey of the module, so a leaked table does not reveal addresses; SHA-256 without a key
    // IPv6 counts per /64, an empty IP is one shared bucket
    public static function key($action, $scope, $value) {
      $value = (string)$value;
      if ($scope === 'ip') {
        $value = self::ip_bucket($value);
      }
      $data = $action.'|'.$scope.'|'.$value;

      $subkey = CustomersAuthCrypto::subkey('limit');
      if (is_string($subkey) && $subkey !== '') {
        return hash_hmac('sha256', $data, $subkey);
      }
      return hash('sha256', $data);
    }


    private static function ip_bucket($ip) {
      $packed = (($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP) !== false) ? inet_pton($ip) : false);
      if ($packed === false || strlen($packed) !== 16) {
        return $ip;
      }
      // an IPv4 address in IPv6 notation counts as the IPv4 address
      if (substr($packed, 0, 12) === "\0\0\0\0\0\0\0\0\0\0\xff\xff") {
        return inet_ntop(substr($packed, 12));
      }
      return bin2hex(substr($packed, 0, 8)).'::/64';
    }


    // with $max, a full count of the window whose pause write failed starts the pause now
    public static function blocked($action, $scope, $value, $max = 0, $window = 0, $pause = 0) {
      $key = self::key($action, $scope, $value);
      $limit_query = xtc_db_query("SELECT fail_count, first_time, blocked_until
                                     FROM ".TABLE_CUSTOMERS_AUTH_LIMITS."
                                    WHERE limit_key = '".$key."'");
      // a failed read counts as a running pause: no row gives null, a failure false
      $limit = xtc_db_fetch_array($limit_query);
      if ($limit === false) {
        return true;
      }
      if (!is_array($limit)) {
        return false;
      }
      $now = time();
      if (CustomersAuthTime::unix($limit['blocked_until']) > $now) {
        return true;
      }
      if ($max > 0
          && $limit['blocked_until'] === null
          && (int)$limit['fail_count'] >= (int)$max
          && CustomersAuthTime::unix($limit['first_time']) >= $now - (int)$window
          )
      {
        self::start_pause($key, $max, $now, $pause);
        return true;
      }
      return false;
    }


    // a mark of hold(): true while it runs, false without it, null when it cannot be read
    public static function held($action, $scope, $value) {
      $limit_query = xtc_db_query("SELECT blocked_until
                                     FROM ".TABLE_CUSTOMERS_AUTH_LIMITS."
                                    WHERE limit_key = '".self::key($action, $scope, $value)."'");
      $limit = xtc_db_fetch_array($limit_query);
      if ($limit === false) {
        return null;
      }
      return (is_array($limit) && CustomersAuthTime::unix($limit['blocked_until']) > time());
    }


    // the sign-in pause of the current IP; fail() counts it
    public static function ip_blocked() {
      return self::blocked('login', 'ip', xtc_get_ip_address(), self::IP_MAX, self::IP_WINDOW, self::IP_PAUSE);
    }


    // counts one failure, returns true when the pause is active afterwards; a failure that is not counted counts as pause
    public static function fail($action, $scope, $value, $max, $window, $pause) {
      $key = self::key($action, $scope, $value);
      $now = time();
      $now_sql = CustomersAuthTime::sql($now);

      xtc_db_query("INSERT IGNORE INTO ".TABLE_CUSTOMERS_AUTH_LIMITS."
                      (limit_key, fail_count, first_time, blocked_until)
                    VALUES
                      ('".$key."', 0, ".$now_sql.", NULL)", 'db_link', $query_info);
      if ($query_info['success'] !== true) {
        return true;
      }

      // a finished window or a finished pause starts over; without it the failures of the old window would count
      xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_LIMITS."
                       SET fail_count = 0,
                           first_time = ".$now_sql.",
                           blocked_until = NULL
                     WHERE limit_key = '".$key."'
                       AND (blocked_until IS NULL OR blocked_until <= ".$now_sql.")
                       AND (first_time IS NULL
                            OR first_time < ".CustomersAuthTime::sql($now - (int)$window)."
                            OR blocked_until IS NOT NULL)", 'db_link', $query_info);
      if ($query_info['success'] !== true) {
        return true;
      }

      xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_LIMITS."
                       SET fail_count = fail_count + 1
                     WHERE limit_key = '".$key."'", 'db_link', $query_info);
      if ($query_info['success'] !== true) {
        return true;
      }

      // a running pause is not extended
      xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_LIMITS."
                       SET blocked_until = ".CustomersAuthTime::sql($now + (int)$pause)."
                     WHERE limit_key = '".$key."'
                       AND fail_count >= ".(int)$max."
                       AND (blocked_until IS NULL OR blocked_until <= ".$now_sql.")", 'db_link', $query_info);
      if ($query_info['success'] !== true) {
        return true;
      }

      return self::blocked($action, $scope, $value);
    }


    // takes one attempt before the check, so parallel requests cannot exceed the maximum
    // false while the pause runs or the maximum is used; the attempt counts as a failure until reset() follows the success
    public static function reserve($action, $scope, $value, $max, $window, $pause) {
      $key = self::key($action, $scope, $value);
      $now = time();
      $now_sql = CustomersAuthTime::sql($now);

      // a parallel success may delete the row between the steps, so the first miss gets one more round
      for ($round = 0; $round < 2; $round++) {
        xtc_db_query("INSERT IGNORE INTO ".TABLE_CUSTOMERS_AUTH_LIMITS."
                        (limit_key, fail_count, first_time, blocked_until)
                      VALUES
                        ('".$key."', 0, ".$now_sql.", NULL)", 'db_link', $query_info);
        if ($query_info['success'] !== true) {
          return false;
        }

        // a finished window or a finished pause starts over
        xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_LIMITS."
                         SET fail_count = 0,
                             first_time = ".$now_sql.",
                             blocked_until = NULL
                       WHERE limit_key = '".$key."'
                         AND (blocked_until IS NULL OR blocked_until <= ".$now_sql.")
                         AND (first_time IS NULL
                              OR first_time < ".CustomersAuthTime::sql($now - (int)$window)."
                              OR blocked_until IS NOT NULL)", 'db_link', $query_info);
        if ($query_info['success'] !== true) {
          return false;
        }

        // the conditional update decides, only affected_rows 1 may check
        xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_LIMITS."
                         SET fail_count = fail_count + 1
                       WHERE limit_key = '".$key."'
                         AND (blocked_until IS NULL OR blocked_until <= ".$now_sql.")
                         AND fail_count < ".(int)$max, 'db_link', $query_info);
        if ($query_info['affected_rows'] === 1) {
          break;
        }

        $row_query = xtc_db_query("SELECT fail_count
                                     FROM ".TABLE_CUSTOMERS_AUTH_LIMITS."
                                    WHERE limit_key = '".$key."'");
        // no row gives null, a failure false; a failed read counts as a running pause
        $row = xtc_db_fetch_array($row_query);
        if ($row === false) {
          return false;
        }
        if (is_array($row)) {
          // a pause whose write failed starts now, otherwise the full count would hold until the window ends
          self::start_pause($key, $max, $now, $pause);
          return false;
        }
        if ($round === 1) {
          return false;
        }
      }

      // the last attempt starts the pause, a success deletes the row again
      return self::start_pause($key, $max, $now, $pause);
    }


    // a running pause is not extended
    private static function start_pause($key, $max, $now, $pause) {
      xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_LIMITS."
                       SET blocked_until = ".CustomersAuthTime::sql($now + (int)$pause)."
                     WHERE limit_key = '".$key."'
                       AND fail_count >= ".(int)$max."
                       AND (blocked_until IS NULL OR blocked_until <= ".CustomersAuthTime::sql($now).")", 'db_link', $query_info);
      return ($query_info['success'] === true);
    }


    // pauses in a row of an action whose pause grows. They live in a row of their own under the action
    // '<action>_pauses': fail_count is the number, blocked_until the time until the row counts; false when it cannot be read
    public static function pauses($action, $scope, $value) {
      $pauses_query = xtc_db_query("SELECT fail_count
                                      FROM ".TABLE_CUSTOMERS_AUTH_LIMITS."
                                     WHERE limit_key = '".self::key($action.'_pauses', $scope, $value)."'
                                       AND blocked_until > ".CustomersAuthTime::sql(time()));
      // no row gives null, a failure false
      $pauses = xtc_db_fetch_array($pauses_query);
      if ($pauses === false) {
        return false;
      }
      return (is_array($pauses) ? (int)$pauses['fail_count'] : 0);
    }


    // the pause for the next lock: $pause doubled for every pause in a row, at most $pause_max; false when the pauses cannot be read
    public static function grown_pause($action, $scope, $value, $pause, $pause_max) {
      $pause = max(1, (int)$pause);
      $pause_max = max($pause, (int)$pause_max);
      $pauses = self::pauses($action, $scope, $value);
      if ($pauses === false) {
        return false;
      }
      while ($pauses > 0 && $pause < $pause_max) {
        $pause *= 2;
        $pauses--;
      }
      return min($pause, $pause_max);
    }


    // counts a pause that has started and returns the number of pauses in a row;
    // the row counts for $lifetime seconds after its last pause, a success resets it with reset()
    // false when the row cannot be prepared; the pause is not counted then
    public static function count_pause($action, $scope, $value, $lifetime) {
      $key = self::key($action.'_pauses', $scope, $value);
      $now = time();
      $now_sql = CustomersAuthTime::sql($now);

      xtc_db_query("INSERT IGNORE INTO ".TABLE_CUSTOMERS_AUTH_LIMITS."
                      (limit_key, fail_count, first_time, blocked_until)
                    VALUES
                      ('".$key."', 0, ".$now_sql.", NULL)", 'db_link', $query_info);
      if ($query_info['success'] !== true) {
        return false;
      }

      // a row that no longer counts starts over; without it an old row would grow the next pause
      xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_LIMITS."
                       SET fail_count = 0,
                           first_time = ".$now_sql."
                     WHERE limit_key = '".$key."'
                       AND (blocked_until IS NULL OR blocked_until <= ".$now_sql.")", 'db_link', $query_info);
      if ($query_info['success'] !== true) {
        return false;
      }

      // the count stays far below the size of the column, the pause has reached its maximum long before
      xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_LIMITS."
                       SET fail_count = fail_count + 1
                     WHERE limit_key = '".$key."'
                       AND fail_count < 100");
      xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_LIMITS."
                       SET blocked_until = ".CustomersAuthTime::sql($now + (int)$lifetime)."
                     WHERE limit_key = '".$key."'");

      return self::pauses($action, $scope, $value);
    }


    // sets a mark that blocked() reports for $seconds, e.g. "the notice of this row is sent"
    public static function hold($action, $scope, $value, $seconds) {
      $key = self::key($action, $scope, $value);
      $now = time();
      $now_sql = CustomersAuthTime::sql($now);
      xtc_db_query("INSERT IGNORE INTO ".TABLE_CUSTOMERS_AUTH_LIMITS."
                      (limit_key, fail_count, first_time, blocked_until)
                    VALUES
                      ('".$key."', 0, ".$now_sql.", NULL)");
      xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_LIMITS."
                       SET blocked_until = ".CustomersAuthTime::sql($now + (int)$seconds)."
                     WHERE limit_key = '".$key."'");
    }


    public static function reset($action, $scope, $value) {
      xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_AUTH_LIMITS."
                          WHERE limit_key = '".self::key($action, $scope, $value)."'");
    }

  }
