<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // outside the database: SQL must not be able to switch the prompt off or add a user
  define('ADMIN_GATE_FILE', DIR_FS_CATALOG.'includes/data/admin_gate.php');
  // one file per user, so users can be added and removed via FTP
  define('ADMIN_GATE_USERS', DIR_FS_CATALOG.'includes/data/admin_gate_users/');
  // the files are read as data, a request to them ends at once
  define('ADMIN_GATE_HEADER', "<?php exit; ?>\n");
  // bcrypt cost of new hashes, the default of PHP before 8.4 is 10
  define('ADMIN_GATE_COST', 12);

  /**
   * Settings of the admin password prompt.
   *
   * installed: the settings file exists
   * valid:     the file could be read; an installed but invalid file locks the admin
   * users:     every file in ADMIN_GATE_USERS, see admin_gate_user()
   * accounts:  customer ids by user name; a user without an entry opens every admin account
   * dates:     created and changed by user name, set by the users page, only shown there
   * active:    switched on and at least one user file; an empty folder switches the prompt off
   * usable:    at least one user can pass the prompt
   * token:     form token of the prompt and the module, independent of the CSRF setting of the shop
   *
   * @return array
   */
  function admin_gate_settings() {
    $settings = array(
      'installed' => false,
      'valid' => false,
      'status' => false,
      'changed' => '',
      'users' => admin_gate_users(),
      'accounts' => array(),
      'dates' => array(),
    );

    if (is_file(ADMIN_GATE_FILE)) {
      $settings['installed'] = true;
      $content = (is_readable(ADMIN_GATE_FILE) ? file_get_contents(ADMIN_GATE_FILE) : false);
      if (is_string($content) && strpos($content, ADMIN_GATE_HEADER) === 0) {
        $data = json_decode(substr($content, strlen(ADMIN_GATE_HEADER)), true);
        if (is_array($data) && isset($data['status']) && is_bool($data['status']) && (!array_key_exists('accounts', $data) || is_array($data['accounts']))) {
          $settings['valid'] = true;
          $settings['status'] = $data['status'];
          $settings['changed'] = ((isset($data['changed']) && is_string($data['changed'])) ? $data['changed'] : '');
          if (isset($data['accounts'])) {
            foreach ($data['accounts'] as $name => $ids) {
              // a broken entry binds the user to no account, never to all
              $settings['accounts'][(string)$name] = admin_gate_account_ids($ids);
            }
          }
          // only shown, a broken entry is left out
          if (isset($data['dates']) && is_array($data['dates'])) {
            foreach ($data['dates'] as $name => $dates) {
              foreach (array('created', 'changed') as $key) {
                if (is_array($dates) && isset($dates[$key]) && is_string($dates[$key]) && preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}\z/', $dates[$key]) === 1) {
                  $settings['dates'][(string)$name][$key] = $dates[$key];
                }
              }
            }
          }
        }
      }
    }
    foreach ($settings['users'] as $name => $user) {
      if (isset($settings['accounts'][(string)$name])) {
        $settings['users'][$name]['accounts'] = $settings['accounts'][(string)$name];
      }
      $dates = (isset($settings['dates'][(string)$name]) ? $settings['dates'][(string)$name] : array());
      // a user from FTP has no date of its own
      $settings['users'][$name]['created'] = (isset($dates['created']) ? $dates['created'] : '');
      // a password replaced via FTP changes the file only
      $changed = (isset($dates['changed']) ? strtotime($dates['changed']) : false);
      $settings['users'][$name]['changed'] = (($user['mtime'] > 0 && ($changed === false || $user['mtime'] > $changed)) ? date('Y-m-d H:i:s', $user['mtime']) : (isset($dates['changed']) ? $dates['changed'] : ''));
    }

    $settings['usable'] = false;
    foreach ($settings['users'] as $user) {
      if ($user['valid'] === true) {
        $settings['usable'] = true;
      }
    }
    $settings['active'] = ($settings['valid'] === true && $settings['status'] === true && count($settings['users']) > 0);

    if (!isset($_SESSION['admin_gate_token']) || !is_string($_SESSION['admin_gate_token'])) {
      $_SESSION['admin_gate_token'] = bin2hex(function_exists('random_bytes') ? random_bytes(16) : openssl_random_pseudo_bytes(16));
    }
    $settings['token'] = $_SESSION['admin_gate_token'];

    return $settings;
  }

  /**
   * @param mixed $ids
   * @return array positive customer ids, sorted
   */
  function admin_gate_account_ids($ids) {
    $result = array();
    if (is_array($ids)) {
      foreach ($ids as $id) {
        if ((is_int($id) || (is_string($id) && preg_match('/^[0-9]+\z/', $id) === 1)) && (int)$id > 0) {
          $result[] = (int)$id;
        }
      }
    }
    $result = array_values(array_unique($result));
    sort($result);

    return $result;
  }

  /**
   * @param array $user from admin_gate_user()
   * @param mixed $customer_id
   * @return bool the user may release this admin account
   */
  function admin_gate_allows($user, $customer_id) {
    return ($user['valid'] === true
            && ($user['accounts'] === null || in_array((int)$customer_id, $user['accounts'], true))
            );
  }

  /**
   * @param string $hash
   * @return bool not a bcrypt hash of at least ADMIN_GATE_COST, a higher cost from htpasswd -C stays
   */
  function admin_gate_needs_rehash($hash) {
    return (preg_match('/^\$2y\$([0-9]{2})\$/', $hash, $match) !== 1 || (int)$match[1] < ADMIN_GATE_COST);
  }

  /**
   * @param mixed $name
   * @return bool the name may be used as a file name
   */
  function admin_gate_user_name($name) {
    return (is_string($name) && preg_match('/^[a-z0-9][a-z0-9._-]{2,31}\z/', $name) === 1);
  }

  /**
   * @return array every user file by name, sorted
   */
  function admin_gate_users() {
    $users = array();
    $files = (is_dir(ADMIN_GATE_USERS) ? glob(ADMIN_GATE_USERS.'*.php') : false);
    if (is_array($files)) {
      foreach ($files as $file) {
        $name = basename($file, '.php');
        $users[$name] = admin_gate_user($name);
      }
    }
    ksort($users);

    return $users;
  }

  /**
   * A user file holds the header and a password hash in the next line, written by the module,
   * by htpasswd -nB or by password_hash(). A line "name:hash" from htpasswd counts as the hash.
   *
   * valid:  the name is allowed and the file holds a hash
   * header: the file starts with the header, written again with it at the next login
   * accounts: null for every admin account, else the customer ids from the settings
   *
   * @param string $name
   * @return array
   */
  function admin_gate_user($name) {
    $user = array('name' => $name, 'valid' => false, 'hash' => '', 'header' => false, 'mtime' => 0, 'created' => '', 'changed' => '', 'accounts' => null);
    $file = ADMIN_GATE_USERS.$name.'.php';
    if (!admin_gate_user_name($name) || !is_file($file) || !is_readable($file)) {
      return $user;
    }

    $content = file_get_contents($file);
    if (!is_string($content)) {
      return $user;
    }
    $user['mtime'] = (int)filemtime($file);
    // an editor on Windows may end the header line with \r\n
    $user['header'] = (strpos($content, trim(ADMIN_GATE_HEADER)) === 0);
    $hash = trim($user['header'] ? substr($content, strlen(trim(ADMIN_GATE_HEADER))) : $content);
    if (strpos($hash, ':') !== false) {
      $hash = substr($hash, strpos($hash, ':') + 1);
    }

    $info = password_get_info($hash);
    // password_get_info() knows only $2y$, password_verify() checks $2a$ and $2b$ as well
    if ($info['algoName'] !== 'unknown' || preg_match('/^\$2[aby]\$[0-9]{2}\$[.\/A-Za-z0-9]{53}\z/', $hash) === 1) {
      $user['valid'] = true;
      $user['hash'] = $hash;
    }

    return $user;
  }

  /**
   * Written to a temporary file first, the rename never leaves a half written user.
   *
   * @param string $name
   * @param string $hash
   * @return bool
   */
  function admin_gate_user_write($name, $hash) {
    if (!admin_gate_user_name($name) || !is_string($hash) || $hash === '') {
      return false;
    }

    $dir = rtrim(ADMIN_GATE_USERS, '/');
    if (!is_dir($dir)) {
      // the rights of includes/data/, so the FTP account can manage the users like there
      $mode = (@fileperms(dirname($dir)) & 0777);
      if (!@mkdir($dir, ($mode ? $mode : 0755)) && !is_dir($dir)) {
        return false;
      }
      @chmod($dir, ($mode ? $mode : 0755));
    }
    // tempnam() would fall back to the temp folder of the system
    if (!is_writable($dir)) {
      return false;
    }

    // tempnam() creates the file for the owner only, without the .php the folder scan skips it
    $tmp = @tempnam($dir, 'admin_gate');
    if ($tmp === false) {
      return false;
    }
    if (@file_put_contents($tmp, ADMIN_GATE_HEADER.$hash."\n") === false || !@rename($tmp, ADMIN_GATE_USERS.$name.'.php')) {
      @unlink($tmp);
      return false;
    }

    return true;
  }

  /**
   * Value of $_SESSION['admin_gate'] for the logged in admin released by this user.
   *
   * @param string $name
   * @param string $hash
   * @return string
   */
  function admin_gate_release($name, $hash) {
    return (isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : 0).':'.$name.':'.hash('sha256', $hash);
  }

  /**
   * A release lasts while its user exists with the same password and still opens this account,
   * deleting or replacing the user file ends every session this user released.
   *
   * @param array $settings
   * @return bool
   */
  function admin_gate_released($settings) {
    if (!isset($_SESSION['admin_gate']) || !is_string($_SESSION['admin_gate'])) {
      return false;
    }
    $parts = explode(':', $_SESSION['admin_gate']);
    if (count($parts) != 3
        || !isset($settings['users'][$parts[1]])
        || !admin_gate_allows($settings['users'][$parts[1]], (isset($_SESSION['customer_id']) ? $_SESSION['customer_id'] : 0))
        )
    {
      return false;
    }

    return hash_equals(admin_gate_release($parts[1], $settings['users'][$parts[1]]['hash']), $_SESSION['admin_gate']);
  }
