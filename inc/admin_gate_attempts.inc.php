<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  require_once(DIR_FS_INC.'admin_gate_settings.inc.php');

  // next to the settings and outside the database like them
  define('ADMIN_GATE_ATTEMPTS_FILE', DIR_FS_CATALOG.'includes/data/admin_gate_attempts.php');
  define('ADMIN_GATE_ATTEMPTS_LIMIT', 5);
  define('ADMIN_GATE_ATTEMPTS_LOCK', 900);
  define('ADMIN_GATE_ATTEMPTS_KEEP', 86400);

  /**
   * Failed password checks per admin account, for the prompt and the module form.
   *
   * check: seconds the account is still locked
   * count: counts an attempt before its password is checked, so parallel requests cannot
   *        pass the limit; seconds the account is still locked, 0 when the check may run
   * reset: after a correct password
   * clear: forgets every account, after a new password
   *
   * @param int $customer_id
   * @param string $action
   * @return int
   */
  function admin_gate_attempts($customer_id, $action) {
    $created = !is_file(ADMIN_GATE_ATTEMPTS_FILE);
    if ($created && $action != 'count') {
      return 0;
    }

    // a counter that cannot be kept leaves the delay of every failed attempt
    $handle = (($created && !is_writable(dirname(ADMIN_GATE_ATTEMPTS_FILE))) ? false : @fopen(ADMIN_GATE_ATTEMPTS_FILE, 'c+'));
    if ($handle === false) {
      return 0;
    }
    if (!flock($handle, (($action == 'check') ? LOCK_SH : LOCK_EX))) {
      fclose($handle);
      return 0;
    }
    if ($created) {
      @chmod(ADMIN_GATE_ATTEMPTS_FILE, 0600);
    }

    $now = time();
    $accounts = array();
    $content = stream_get_contents($handle);
    $data = ((is_string($content) && strpos($content, ADMIN_GATE_HEADER) === 0) ? json_decode(substr($content, strlen(ADMIN_GATE_HEADER)), true) : array());
    if (is_array($data)) {
      foreach ($data as $id => $entry) {
        if (is_array($entry) && isset($entry['failures'], $entry['last'], $entry['until'])) {
          $entry = array('failures' => (int)$entry['failures'], 'last' => (int)$entry['last'], 'until' => (int)$entry['until']);
          // forgotten a day after the last failure and the end of its lock, so a day lock does not reset the counter
          if (max($entry['last'], $entry['until']) > $now - ADMIN_GATE_ATTEMPTS_KEEP) {
            $accounts[(string)$id] = $entry;
          }
        }
      }
    }

    $key = (string)(int)$customer_id;
    $wait = (isset($accounts[$key]) ? max(0, $accounts[$key]['until'] - $now) : 0);

    if ($action == 'count' && $wait == 0) {
      $entry = (isset($accounts[$key]) ? $accounts[$key] : array('failures' => 0, 'last' => 0, 'until' => 0));
      $entry['failures']++;
      $entry['last'] = $now;
      if ($entry['failures'] >= ADMIN_GATE_ATTEMPTS_LIMIT) {
        // every further failure locks again, twice as long, at most a day
        $entry['until'] = $now + min(ADMIN_GATE_ATTEMPTS_LOCK << min($entry['failures'] - ADMIN_GATE_ATTEMPTS_LIMIT, 7), ADMIN_GATE_ATTEMPTS_KEEP);
      }
      $accounts[$key] = $entry;
    } elseif ($action == 'reset') {
      unset($accounts[$key]);
      $wait = 0;
    } elseif ($action == 'clear') {
      $accounts = array();
      $wait = 0;
    }

    if ($action != 'check') {
      ftruncate($handle, 0);
      rewind($handle);
      fwrite($handle, ADMIN_GATE_HEADER.json_encode((object)$accounts));
      fflush($handle);
    }
    flock($handle, LOCK_UN);
    fclose($handle);

    return $wait;
  }
