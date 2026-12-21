<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // functions, not constants: the admin defines every key of the configuration table as a constant before

  /**
   * @return string outside the database: SQL must not be able to switch the prompt off or add a user
   */
  function admin_gate_file() {
    return DIR_FS_CATALOG.'includes/data/admin_gate.php';
  }

  /**
   * @return string one file per user, so users can be added and removed via FTP
   */
  function admin_gate_users_dir() {
    return DIR_FS_CATALOG.'includes/data/admin_gate_users/';
  }

  /**
   * @return string the files are read as data, a request to them ends at once
   */
  function admin_gate_header() {
    return "<?php exit; ?>\n";
  }

  /**
   * @return int bcrypt cost of new hashes, the default of PHP before 8.4 is 10
   */
  function admin_gate_cost() {
    return 12;
  }

  /**
   * @param bool $ran set by the prompt
   * @return bool the prompt ran in this request, the module page shows whether it really runs
   */
  function admin_gate_hook($ran = false) {
    static $hook = false;
    if ($ran === true) {
      $hook = true;
    }
    return $hook;
  }

  /**
   * @return bool the admin right "admingate" exists, install() adds it and remove() drops it;
   *              true as well when the database cannot tell
   */
  function admin_gate_column() {
    // information_schema: during a restore the table may be gone for a moment
    $column_query = xtc_db_query("SELECT COUNT(*) AS total
                                    FROM information_schema.COLUMNS
                                   WHERE TABLE_SCHEMA = DATABASE()
                                     AND TABLE_NAME = '".TABLE_ADMIN_ACCESS."'
                                     AND COLUMN_NAME = 'admingate'");
    $column = (($column_query !== false) ? xtc_db_fetch_array($column_query) : false);
    // only a count read from the database proves the module gone, an error locks
    return (!is_array($column) || !isset($column['total']) || (int)$column['total'] > 0);
  }

  /**
   * Settings of the admin password prompt.
   *
   * installed:  the settings file exists, or PHP cannot list its folder while the admin right exists
   * valid:      the file could be read; an installed but invalid file locks the admin
   * data_read:  false when the settings file may exist but PHP cannot reach it
   * release:    key of the releases, new each time the prompt is switched on
   * users:      every file in admin_gate_users_dir(), see admin_gate_user()
   * users_read: the users folder is missing or could be read
   * accounts:   customer ids by user name; a user without an entry opens every admin account
   * dates:      created and changed by user name, set by the users page, only shown there
   * active:     switched on and at least one user file or a users folder that cannot be read;
   *             only an empty or missing folder switches the prompt off
   * usable:     at least one user can pass the prompt
   * token:      form token of the prompt and the module, independent of the CSRF setting of the shop
   *
   * @return array
   */
  function admin_gate_settings() {
    $users = admin_gate_users();
    $settings = array(
      'installed' => false,
      'valid' => false,
      'data_read' => true,
      'status' => false,
      'release' => '',
      'changed' => '',
      'users' => (is_array($users) ? $users : array()),
      'users_read' => is_array($users),
      'accounts' => array(),
      'dates' => array(),
    );

    if (is_file(admin_gate_file())) {
      $settings['installed'] = true;
      $content = (is_readable(admin_gate_file()) ? file_get_contents(admin_gate_file()) : false);
      if (is_string($content) && strpos($content, admin_gate_header()) === 0) {
        $data = json_decode(substr($content, strlen(admin_gate_header())), true);
        if (is_array($data) && isset($data['status']) && is_bool($data['status']) && (!array_key_exists('accounts', $data) || is_array($data['accounts']))) {
          $settings['valid'] = true;
          $settings['status'] = $data['status'];
          $settings['release'] = ((isset($data['release']) && is_string($data['release']) && preg_match('/^[a-f0-9]{32}\z/', $data['release']) === 1) ? $data['release'] : '');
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
    } elseif (is_dir(dirname(admin_gate_file()))) {
      // is_file() is false as well when PHP may not enter the folder: a listed file exists; a folder
      // PHP cannot list leaves the admin right as the marker, a shop without the module keeps its admin
      $names = (is_readable(dirname(admin_gate_file())) ? scandir(dirname(admin_gate_file())) : false);
      if (!is_array($names) || in_array(basename(admin_gate_file()), $names, true)) {
        $settings['data_read'] = false;
        $settings['installed'] = (is_array($names) || admin_gate_column());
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
    $settings['active'] = ($settings['valid'] === true && $settings['status'] === true && (count($settings['users']) > 0 || $settings['users_read'] === false));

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
   * @return bool a bcrypt hash below admin_gate_cost(); Argon2 and a higher cost from htpasswd -C stay
   */
  function admin_gate_needs_rehash($hash) {
    return (preg_match('/^\$2[aby]\$([0-9]{2})\$/', $hash, $match) === 1 && (int)$match[1] < admin_gate_cost());
  }

  /**
   * @param mixed $name
   * @return bool the name may be used as a file name
   */
  function admin_gate_user_name($name) {
    return (is_string($name) && preg_match('/^[a-z0-9][a-z0-9._-]{2,31}\z/', $name) === 1);
  }

  /**
   * @return array|false every user file by name, sorted; false for a folder that cannot be read
   */
  function admin_gate_users() {
    $users = array();
    $dir = admin_gate_users_dir();
    if (is_dir($dir)) {
      // glob() returns an empty list for a folder it cannot read, that would switch the prompt off
      $files = (is_readable($dir) ? @scandir($dir) : false);
      if (!is_array($files)) {
        return false;
      }
      foreach ($files as $file) {
        // a hidden file is no user, like for glob()
        if (substr($file, 0, 1) !== '.' && substr($file, -4) === '.php') {
          $name = substr($file, 0, -4);
          $users[$name] = admin_gate_user($name);
        }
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
    $file = admin_gate_users_dir().$name.'.php';
    if (!admin_gate_user_name($name) || !is_file($file) || !is_readable($file)) {
      return $user;
    }

    $content = file_get_contents($file);
    if (!is_string($content)) {
      return $user;
    }
    $user['mtime'] = (int)filemtime($file);
    // an editor on Windows may end the header line with \r\n
    $user['header'] = (strpos($content, trim(admin_gate_header())) === 0);
    $hash = trim($user['header'] ? substr($content, strlen(trim(admin_gate_header()))) : $content);
    if (strpos($hash, ':') !== false) {
      $hash = substr($hash, strpos($hash, ':') + 1);
    }

    $info = password_get_info($hash);
    // password_get_info() knows only $2y$, password_verify() checks $2a$ and $2b$ as well;
    // bcrypt takes the cost 04 to 31 only, a user with another one could never pass
    if (substr($hash, 0, 2) === '$2' ? preg_match('/^\$2[aby]\$(0[4-9]|[12][0-9]|3[01])\$[.\/A-Za-z0-9]{53}\z/', $hash) === 1 : $info['algoName'] !== 'unknown') {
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

    $dir = rtrim(admin_gate_users_dir(), '/');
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
    if (@file_put_contents($tmp, admin_gate_header().$hash."\n") === false || !@rename($tmp, admin_gate_users_dir().$name.'.php')) {
      @unlink($tmp);
      return false;
    }

    return true;
  }

  /**
   * @return string the file of admin_gate_lock()
   */
  function admin_gate_lock_file() {
    return dirname(admin_gate_file()).'/admin_gate_lock.php';
  }

  /**
   * Install, remove and every save of the module run one at a time, from the first read to the last write:
   * two admins who save at once both keep their change. The prompt takes it to write a user file.
   *
   * @param bool $wait false returns at once while another request holds the lock
   * @return resource|false
   */
  function admin_gate_lock($wait = true) {
    $file = admin_gate_lock_file();
    // checked first, the error handler of the shop logs a failed fopen() despite the @
    $created = !is_file($file);
    $handle = (($created ? (is_dir(dirname($file)) && is_writable(dirname($file))) : is_writable($file)) ? @fopen($file, 'c') : false);
    if ($handle !== false && !flock($handle, ($wait ? LOCK_EX : LOCK_EX | LOCK_NB))) {
      fclose($handle);
      $handle = false;
    }
    if ($handle !== false && $created) {
      @chmod($file, 0600);
    }
    return $handle;
  }

  /**
   * @param resource $handle from admin_gate_lock()
   */
  function admin_gate_unlock($handle) {
    flock($handle, LOCK_UN);
    fclose($handle);
  }

  /**
   * Value of $_SESSION['admin_gate'] for the logged in admin released by this user.
   * Signed with the hash for this session id: copied into another session it releases nothing.
   * The key of the settings is new each time the prompt is switched on, that ends every release before.
   *
   * @param string $name
   * @param string $hash
   * @param string $key release of admin_gate_settings()
   * @return string
   */
  function admin_gate_release($name, $hash, $key) {
    $customer_id = (isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : 0);
    return $customer_id.':'.$name.':'.hash_hmac('sha256', session_id().':'.$customer_id.':'.$name.':'.$key, $hash);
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

    return hash_equals(admin_gate_release($parts[1], $settings['users'][$parts[1]]['hash'], $settings['release']), $_SESSION['admin_gate']);
  }
