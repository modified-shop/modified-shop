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

  /**
   * @return string next to the settings and outside the database like them
   */
  function admin_gate_attempts_file() {
    return DIR_FS_CATALOG.'includes/data/admin_gate_attempts.php';
  }

  /**
   * Failed password checks per admin account, for the prompt and the module form.
   *
   * check: seconds the account is still locked
   * count: counts an attempt before its password is checked, so parallel requests cannot
   *        pass the limit; seconds the account is still locked, 0 when the check may run
   * reset: after a correct password
   * clear: forgets every account, after a new password
   *
   * -1: the counter cannot be read or written or is damaged, no password may be checked
   *
   * @param int $customer_id
   * @param string $action
   * @return int
   */
  function admin_gate_attempts($customer_id, $action) {
    // five failures lock, every further one twice as long, at most a day
    $limit = 5;
    $lock = 900;
    $keep = 86400;

    $file = admin_gate_attempts_file();
    $created = !is_file($file);
    if ($created && $action != 'count') {
      // the first failure creates the file
      return (($action == 'check' && !is_writable(dirname($file))) ? -1 : 0);
    }

    // the check only reads: a counter that became read-only keeps its locks;
    // checked first, the error handler of the shop logs a failed fopen() despite the @
    $mode = (($action == 'check') ? 'r' : 'c+');
    $usable = ($created ? is_writable(dirname($file)) : (($mode == 'r') ? is_readable($file) : is_writable($file)));
    $handle = ($usable ? @fopen($file, $mode) : false);
    if ($handle === false) {
      return -1;
    }
    if (!flock($handle, (($action == 'check') ? LOCK_SH : LOCK_EX))) {
      fclose($handle);
      return -1;
    }
    if ($created) {
      @chmod($file, 0600);
    }

    $now = time();
    $accounts = array();
    $content = stream_get_contents($handle);
    $data = ((is_string($content) && strpos($content, admin_gate_header()) === 0) ? json_decode(substr($content, strlen(admin_gate_header())), true) : null);
    // only the file this call created is empty
    $valid = (is_array($data) || ($created && $content === ''));
    if (is_array($data)) {
      foreach ($data as $id => $entry) {
        // every entry in full: one the counter cannot read may hold a lock
        if (preg_match('/^[0-9]+\z/', (string)$id) !== 1 || !is_array($entry) || !isset($entry['failures'], $entry['last'], $entry['until'])
            || !is_int($entry['failures']) || !is_int($entry['last']) || !is_int($entry['until'])
            )
        {
          $valid = false;
          break;
        }
        // forgotten a day after the last failure and the end of its lock, so a day lock does not reset the counter
        if (max($entry['last'], $entry['until']) > $now - $keep) {
          $accounts[(string)$id] = array('failures' => $entry['failures'], 'last' => $entry['last'], 'until' => $entry['until']);
        }
      }
    }
    // a damaged file may have held locks and stays as it is; clear drops them anyway
    if ($valid === false && $action != 'clear') {
      flock($handle, LOCK_UN);
      fclose($handle);
      return -1;
    }

    $key = (string)(int)$customer_id;
    $wait = (isset($accounts[$key]) ? max(0, $accounts[$key]['until'] - $now) : 0);

    if ($action == 'count' && $wait == 0) {
      $entry = (isset($accounts[$key]) ? $accounts[$key] : array('failures' => 0, 'last' => 0, 'until' => 0));
      $entry['failures']++;
      $entry['last'] = $now;
      if ($entry['failures'] >= $limit) {
        $entry['until'] = $now + min($lock << min($entry['failures'] - $limit, 7), $keep);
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
      $content = admin_gate_header().json_encode((object)$accounts);
      // written over the old content, cut only afterwards: a write that fails at once keeps the last
      // state, a partial one leaves a damaged file the next call refuses
      if (!rewind($handle) || fwrite($handle, $content) !== strlen($content) || !fflush($handle) || !ftruncate($handle, strlen($content))) {
        $wait = -1;
      }
    } elseif ($wait == 0 && !is_writable($file)) {
      // no lock to show, but the next attempt could not be counted
      $wait = -1;
    }
    flock($handle, LOCK_UN);
    fclose($handle);

    return $wait;
  }
