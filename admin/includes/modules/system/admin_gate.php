<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  defined( '_VALID_XTC' ) or die( 'Direct Access to this location is not allowed.' );

  require_once(DIR_FS_INC.'admin_gate_settings.inc.php');
  require_once(DIR_FS_INC.'admin_gate_password.inc.php');
  require_once(DIR_FS_INC.'admin_gate_attempts.inc.php');

  /**
   * Status of the admin password prompt in includes/extra/modules/set_language_sessions/admin_gate.php,
   * the users are managed on admin/admingate.php.
   * Everything lives in admin_gate_file() and admin_gate_users_dir(), the module has no configuration keys.
   * Changes need the admin right RIGHT and the login password of the admin.
   */
  class admin_gate {

    const MIN_LENGTH = 12;
    // column in admin_access, granted on the admin rights page
    const RIGHT = 'admingate';
    // the main admin, who always holds the right
    const MAIN_ADMIN = 1;
    // group "Konfiguration" on the admin rights page, like module_export
    const RIGHT_GROUP = 8;

    var $code;
    var $title;
    var $description;
    var $sort_order;
    var $enabled;
    var $_check;
    var $version;
    var $properties;
    // see may_change()
    var $right;
    // save_status() switched the prompt on, process() reports the release
    var $switched_on = false;

    function __construct() {
      $this->version = '1.0.0';
      $this->code = 'admin_gate';
      $this->title = MODULE_ADMIN_GATE_TEXT_TITLE;
      $this->description = sprintf(MODULE_ADMIN_GATE_TEXT_DESCRIPTION, $this->file_name(), $this->file_name(admin_gate_users_dir()));
      $this->sort_order = '';
      $this->properties = array();

      $settings = admin_gate_settings();
      $this->enabled = ($settings['active'] === true);

      // only for the module being looked at, the list instantiates every module; without one it shows the first
      if (!isset($_GET['module']) || $_GET['module'] === '' || $_GET['module'] === $this->code) {
        $state = $this->state($settings);
        $this->description .= (($state !== '') ? '<br /><br />'.$state : '');

        // module_export.php shows it from 2.0.7.0 on, older versions reach the page via the menu;
        // without the column the page refuses everyone, saving the module brings it back
        if ($settings['installed'] === true && $this->may_change() === true && $this->right_column()) {
          $this->properties['button_update'] = '<a class="button btnbox" onclick="this.blur();" href="'.xtc_href_link($this->page()).'">'.MODULE_ADMIN_GATE_TEXT_BUTTON_CONFIG.'</a>';
        }

        $remove = MODULE_ADMIN_GATE_TEXT_REMOVE_INFO;
        if ($settings['installed'] === true && $this->may_change() === true) {
          $remove .= '<br /><br />'.$this->token_field($settings).$this->confirm_fields();
        } elseif ($settings['installed'] === true) {
          $remove .= '<br /><br /><span style="color:#a94442;"><b>'.sprintf(($this->right_column() ? MODULE_ADMIN_GATE_TEXT_STATE_NO_RIGHT : MODULE_ADMIN_GATE_TEXT_STATE_RIGHT_GONE), self::RIGHT).'</b></span>';
        }
        $this->properties['remove'] = array($remove);
      }
    }

    function process($file) {
      global $messageStack;

      if (!isset($_GET['action']) || $_GET['action'] !== 'save' || !isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
      }

      $error = $this->save_status($this->raw_post());
      if ($error !== '') {
        $messageStack->add_session($error, 'error');
        xtc_redirect(xtc_href_link(FILENAME_MODULE_EXPORT, 'set=system&module='.$this->code.'&action=edit'));
      }

      // switched on: save_status() keeps this session released and ends every other release
      $messageStack->add_session(MODULE_ADMIN_GATE_TEXT_SAVED.(($this->switched_on === true) ? ' '.MODULE_ADMIN_GATE_TEXT_SAVED_RELEASED : ''), 'success');
    }

    function display() {
      $settings = admin_gate_settings();

      // without the right only the state, save_status() refuses as well
      if ($this->may_change() === false) {
        return array('text' => $this->state($settings).
                               '<br /><div align="center">'.xtc_button_link(BUTTON_BACK, xtc_href_link(FILENAME_MODULE_EXPORT, 'set=system&module='.$this->code)).'</div>');
      }

      $new_select = (defined('NEW_SELECT_CHECKBOX') && NEW_SELECT_CHECKBOX == 'true');

      // markup of xtc_cfg_select_option(), outside configuration[] so module_export.php stores nothing
      $status = ($new_select ? '<span class="cfg_select_option">' : '');
      foreach (array('true', 'false') as $i => $option) {
        $id = 'admin_gate_status'.($i ? '_'.$i : '');
        $checked = (($settings['status'] ? 'true' : 'false') === $option);
        $status .= '<input id="'.$id.'" type="radio" name="admin_gate_status" value="'.$option.'"'.($checked ? ' checked' : '').'>'.
                   '<label for="'.$id.'" class="'.($checked ? 'cfg_so_before ' : '').'cfg_sov_'.$option.'">'.xtc_multi_lang_values($option).'</label>'.
                   ($new_select ? '' : '<br/>');
      }
      $status .= ($new_select ? '</span>' : '');

      return array('text' => $this->token_field($settings).
                             '<b>'.MODULE_ADMIN_GATE_STATUS_TITLE.'</b><br />'.MODULE_ADMIN_GATE_STATUS_DESC.'<br />'.$status.'<br /><br />'.
                             $this->confirm_fields().
                             $this->state($settings).
                             '<br /><div align="center">'.xtc_button(BUTTON_SAVE).
                             xtc_button_link(BUTTON_CANCEL, xtc_href_link(FILENAME_MODULE_EXPORT, 'set=system&module='.$this->code)).'</div>');
    }

    function check() {
      if (!isset($this->_check)) {
        $this->_check = (is_file(admin_gate_file()) ? 1 : 0);
      }
      return $this->_check;
    }

    function install() {
      global $messageStack;

      // module_export.php calls this for an installed module too, that would switch the prompt off without the right
      if (is_file(admin_gate_file())) {
        return;
      }

      $error = $this->requirements();
      $lock = (($error === '') ? $this->lock() : false);
      if ($error === '' && $lock === false) {
        $error = $this->lock_error();
      }
      // another request installed it in the meantime
      if ($error === '' && is_file(admin_gate_file())) {
        $this->unlock($lock);
        return;
      }
      // the accounts of earlier users went with the settings, a new installation starts without them
      if ($error === '') {
        $users = admin_gate_users();
        $error = (is_array($users) ? $this->delete_users($users) : sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_ACCESS, $this->file_name(admin_gate_users_dir())));
      }
      // the right first, the settings file last: it marks the module installed, a failed step leaves it
      // uninstalled for another try
      $column = true;
      if ($error === '') {
        $column = $this->right_column();
        if (!$this->add_right()) {
          $error = sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_ADD_RIGHT, self::RIGHT);
        }
      }
      if ($error === '' && !$this->write_settings(false, array(), array())) {
        $error = sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_WRITE, $this->file_name());
      }
      // without the settings file the column would mark the module installed for a folder PHP cannot list;
      // only a column this call added
      if ($error !== '' && !$column && $this->right_column()) {
        xtc_db_query("ALTER TABLE ".TABLE_ADMIN_ACCESS." DROP `".self::RIGHT."`");
      }
      // locks from an earlier installation belong to its users
      admin_gate_attempts(0, 'clear');
      if ($lock !== false) {
        $this->unlock($lock);
      }
      if ($error !== '') {
        $messageStack->add_session($error, 'error');
      }
    }

    function remove() {
      global $messageStack;

      // the empty lock file stays: deleted, a request waiting on it would run beside the next one
      $lock = $this->lock();
      $error = (($lock !== false) ? $this->uninstall() : $this->lock_error());
      if ($lock !== false) {
        $this->unlock($lock);
      }
      if ($error !== '') {
        $messageStack->add_session($error, 'error');
      }
    }

    /**
     * Removes settings, users, counter and right; under the lock of remove().
     *
     * @return string the error, empty when the module is gone
     */
    function uninstall() {
      // removing switches the prompt off, so it needs the right and the password like the switch
      $settings = admin_gate_settings();
      // the users of a folder that cannot be read would stay
      $error = (($settings['users_read'] === false) ? sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_ACCESS, $this->file_name(admin_gate_users_dir())) : $this->verify($this->raw_post(), $settings));
      if ($error !== '') {
        return $error;
      }

      // checked before anything changes
      if (is_file(admin_gate_file()) && !is_writable(dirname(admin_gate_file()))) {
        return sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_DELETE, $this->file_name());
      }
      // the users folder moves aside in one step and comes back while the settings stay:
      // a failed removal keeps every user; checked first, the shop logs a failed rename() despite the @
      $users = rtrim(admin_gate_users_dir(), '/');
      if (is_dir($users) && (!is_writable($users) || !is_writable(dirname($users)))) {
        return sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_DELETE, $this->file_name(admin_gate_users_dir()));
      }
      $aside = '';
      if (is_dir($users)) {
        $aside = dirname($users).'/.'.basename($users).'.'.bin2hex(function_exists('random_bytes') ? random_bytes(8) : openssl_random_pseudo_bytes(8));
        if (!@rename($users, $aside)) {
          return sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_DELETE, $this->file_name(admin_gate_users_dir()));
        }
      }
      if (is_file(admin_gate_file()) && !@unlink(admin_gate_file())) {
        // settings without the users folder would switch the prompt off
        if ($aside !== '' && !@rename($aside, $users)) {
          return sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_DELETE, $this->file_name($aside.'/'));
        }
        return sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_DELETE, $this->file_name());
      }

      // removed from here on, the rest clears up
      if ($aside !== '') {
        $names = ((is_readable($aside) && is_writable($aside)) ? scandir($aside) : false);
        $left = !is_array($names);
        foreach ((is_array($names) ? $names : array()) as $name) {
          // the users and the files a failed delete left, other files stay where they were
          if (substr($name, -4) === '.php' && is_file($aside.'/'.$name) && !@unlink($aside.'/'.$name)) {
            $left = true;
          }
        }
        $rest = (is_readable($aside) ? scandir($aside) : false);
        if (is_array($rest) && count($rest) == 2) {
          @rmdir($aside);
        } elseif (!@rename($aside, $users)) {
          $error = sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_DELETE, $this->file_name($aside.'/'));
        } elseif ($left) {
          $error = sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_DELETE, $this->file_name(admin_gate_users_dir()));
        }
      }
      if (is_file(admin_gate_attempts_file()) && is_writable(dirname(admin_gate_attempts_file()))) {
        @unlink(admin_gate_attempts_file());
      }

      // a new installation grants the right to the main admin only
      if ($this->right_column()) {
        xtc_db_query("ALTER TABLE ".TABLE_ADMIN_ACCESS." DROP `".self::RIGHT."`");
      }
      return $error;
    }

    function keys() {
      return array();
    }

    /**
     * @param array $users by name
     * @return string the error, empty when every file is gone
     */
    function delete_users($users) {
      foreach ($users as $name => $user) {
        $file = admin_gate_users_dir().$name.'.php';
        // checked first, the error handler of the shop logs a failed unlink() despite the @
        if (!is_writable(admin_gate_users_dir()) || !@unlink($file)) {
          return sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_DELETE, $this->file_name($file));
        }
      }
      return '';
    }

    /**
     * Switches the prompt on or off; needs the right and the login password, also to switch it off.
     *
     * @param array $post the raw form
     * @return string error, empty when saved
     */
    function save_status($post) {
      $lock = $this->lock();
      if ($lock === false) {
        return $this->lock_error();
      }
      $error = $this->change_status($post);
      $this->unlock($lock);
      return $error;
    }

    /**
     * @param array $post the raw form
     * @return string error, empty when saved
     */
    function change_status($post) {
      $settings = admin_gate_settings();
      if ($settings['installed'] === false) {
        return sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_WRITE, $this->file_name());
      }
      // without the users the settings would lose their accounts
      if ($settings['users_read'] === false) {
        return sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_ACCESS, $this->file_name(admin_gate_users_dir()));
      }

      $error = $this->verify($post, $settings);
      if ($error !== '') {
        return $error;
      }

      $status = $settings['status'];
      $field = ((isset($post['admin_gate_status']) && is_string($post['admin_gate_status'])) ? $post['admin_gate_status'] : '');
      if ($field === 'true' || $field === 'false') {
        $status = ($field === 'true');
      }

      // the admin who switches it on would be locked out at the next login
      if ($status === true && !$this->own_access($settings['users'])) {
        return MODULE_ADMIN_GATE_TEXT_ERROR_NO_USER;
      }

      // gone after restoring a database from before the installation, see may_change();
      // before the settings, a failure leaves the prompt and the release of this session as they were
      if (!$this->right_column() && !$this->add_right()) {
        // a column without the grants would lock out the main admin as well
        if ($this->right_column()) {
          xtc_db_query("ALTER TABLE ".TABLE_ADMIN_ACCESS." DROP `".self::RIGHT."`");
        }
        return sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_ADD_RIGHT, self::RIGHT);
      }

      // switched on with a new key: no release from an earlier time switched on holds
      $release = (($status === true && $settings['status'] === false) ? bin2hex(function_exists('random_bytes') ? random_bytes(16) : openssl_random_pseudo_bytes(16)) : $settings['release']);
      if (!$this->write_settings($status, $settings['accounts'], $settings['dates'], null, $release)) {
        return sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_WRITE, $this->file_name());
      }
      $this->switched_on = ($status === true && $settings['status'] === false);

      $this->release('');

      return '';
    }

    /**
     * Creates, changes or deletes one user of admin/admingate.php; needs the right and the login password.
     *
     * @param array $post the raw form
     * @param string $mode insert, update or delete
     * @param string $uid sha1 of the user name, for update and delete
     * @return string error, empty when saved
     */
    function save_user($post, $mode, $uid = '') {
      $lock = $this->lock();
      if ($lock === false) {
        return $this->lock_error();
      }
      $error = $this->change_user($post, $mode, $uid);
      $this->unlock($lock);
      return $error;
    }

    /**
     * @param array $post the raw form
     * @param string $mode insert, update or delete
     * @param string $uid sha1 of the user name, for update and delete
     * @return string error, empty when saved
     */
    function change_user($post, $mode, $uid = '') {
      $settings = admin_gate_settings();
      if ($settings['installed'] === false) {
        return sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_WRITE, $this->file_name());
      }
      // without the users the settings would lose their accounts
      if ($settings['users_read'] === false) {
        return sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_ACCESS, $this->file_name(admin_gate_users_dir()));
      }

      $error = $this->verify($post, $settings);
      if ($error !== '') {
        return $error;
      }

      $users = $settings['users'];
      $accounts = $settings['accounts'];
      $dates = $settings['dates'];
      if ($mode === 'insert') {
        $name = ((isset($post['admin_gate_user']) && is_string($post['admin_gate_user'])) ? strtolower(trim($post['admin_gate_user'])) : '');
        if (!admin_gate_user_name($name)) {
          return MODULE_ADMIN_GATE_TEXT_ERROR_USER_NAME;
        }
        if (isset($users[$name])) {
          return MODULE_ADMIN_GATE_TEXT_ERROR_USER_EXISTS;
        }
      } else {
        $name = $this->user_by_id($users, $uid);
        if ($name === '') {
          return MODULE_ADMIN_GATE_TEXT_ERROR_USER_GONE;
        }
        // the file name of a user from FTP may hold any character, such a user can only be deleted
        if ($mode === 'update' && !admin_gate_user_name($name)) {
          return MODULE_ADMIN_GATE_TEXT_ERROR_USER_NAME;
        }
      }

      $hash = '';
      if ($mode === 'delete') {
        unset($users[$name], $accounts[$name], $dates[$name]);
      } else {
        $new = admin_gate_password((isset($post['admin_gate_new']) ? $post['admin_gate_new'] : ''), $this->charset());
        $repeat = admin_gate_password((isset($post['admin_gate_repeat']) ? $post['admin_gate_repeat'] : ''), $this->charset());
        // a changed user keeps the password when both fields stay empty
        if ($mode === 'insert' || $new !== '' || $repeat !== '') {
          // characters, not bytes
          if (preg_match_all('/./us', $new, $chars) < self::MIN_LENGTH) {
            return sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_SHORT, self::MIN_LENGTH);
          }
          // bcrypt ignores everything after 72 bytes
          if (strlen($new) > 72) {
            return MODULE_ADMIN_GATE_TEXT_ERROR_LONG;
          }
          if ($new !== $repeat) {
            return MODULE_ADMIN_GATE_TEXT_ERROR_REPEAT;
          }
          $hash = password_hash($new, PASSWORD_BCRYPT, array('cost' => admin_gate_cost()));
          if (!is_string($hash)) {
            return sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_WRITE, $this->file_name(admin_gate_users_dir().$name.'.php'));
          }
        }

        $ids = null;
        if (isset($post['admin_gate_scope']) && $post['admin_gate_scope'] === 'accounts') {
          $ids = admin_gate_account_ids(isset($post['admin_gate_accounts']) ? $post['admin_gate_accounts'] : array());
          // admins only, and the accounts the user had, one of them may have lost its admin status
          $known = array_keys($this->admins());
          if ($mode === 'update' && is_array($users[$name]['accounts'])) {
            $known = array_merge($known, $users[$name]['accounts']);
          }
          $ids = array_values(array_intersect($ids, $known));
          if (count($ids) == 0) {
            return MODULE_ADMIN_GATE_TEXT_ERROR_NO_ACCOUNT;
          }
        }

        if ($mode === 'insert') {
          $users[$name] = admin_gate_user($name);
        }
        if ($hash !== '') {
          $users[$name]['valid'] = true;
          $users[$name]['hash'] = $hash;
        }
        $users[$name]['accounts'] = $ids;
        unset($accounts[$name]);
        if ($ids !== null) {
          $accounts[$name] = $ids;
        }
        if ($mode === 'insert') {
          $dates[$name] = array('created' => date('Y-m-d H:i:s'));
        }
        $dates[$name]['changed'] = date('Y-m-d H:i:s');
      }

      // a switched on prompt that no longer opens this account would lock the admin out at the next login
      if ($settings['status'] === true && !$this->own_access($users)) {
        return MODULE_ADMIN_GATE_TEXT_ERROR_NO_USER;
      }

      // moved aside first: a user left over from a failed delete keeps the accounts it had;
      // hidden for the users scan, with .php a request to it still ends at the header
      $aside = '';
      if ($mode === 'delete') {
        $file = admin_gate_users_dir().$name.'.php';
        $aside = admin_gate_users_dir().'.'.sha1((string)$name).'.'.bin2hex(function_exists('random_bytes') ? random_bytes(8) : openssl_random_pseudo_bytes(8)).'.php';
        // checked first, the error handler of the shop logs a failed rename() despite the @
        if (!is_writable(admin_gate_users_dir()) || !@rename($file, $aside)) {
          return sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_DELETE, $this->file_name($file));
        }
      }
      // the accounts before the password: a new user never opens every account, not even for a moment
      if (!$this->write_settings($settings['status'], $accounts, $dates, array_keys($users), $settings['release'])) {
        // the user stays as it was
        if ($aside !== '') {
          @rename($aside, $file);
        }
        return sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_WRITE, $this->file_name());
      }
      if ($aside !== '') {
        @unlink($aside);
      }
      if ($hash !== '') {
        if (!admin_gate_user_write($name, $hash)) {
          // the accounts as before, a file uploaded later under this name must not inherit them
          $this->write_settings($settings['status'], $settings['accounts'], $settings['dates'], array_keys($settings['users']), $settings['release']);
          return sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_WRITE, $this->file_name(admin_gate_users_dir().$name.'.php'));
        }
        // the locks counted guesses against the password before; a new user leaves the locks of other accounts
        if ($mode === 'update') {
          admin_gate_attempts(0, 'clear');
        }
      }

      $this->release(($mode === 'delete') ? '' : $name);

      return '';
    }

    /**
     * @param array $users
     * @param string $uid sha1 of the user name, the name of a file may hold any character
     * @return string the name, empty when no user matches
     */
    function user_by_id($users, $uid) {
      foreach ($users as $name => $user) {
        if (is_string($uid) && $uid !== '' && hash_equals(sha1((string)$name), $uid)) {
          return (string)$name;
        }
      }
      return '';
    }

    /**
     * An admin who may change the prompt passes it: a release that still holds,
     * else the given user, else the first user that opens this account.
     *
     * @param string $name
     */
    function release($name) {
      $settings = admin_gate_settings();
      if (admin_gate_released($settings)) {
        return;
      }
      foreach (array_merge(array($name), array_keys($settings['users'])) as $user_name) {
        if ($user_name !== '' && isset($settings['users'][$user_name]) && admin_gate_allows($settings['users'][$user_name], $this->customer_id())) {
          $_SESSION['admin_gate'] = admin_gate_release($user_name, $settings['users'][$user_name]['hash'], $settings['release']);
          return;
        }
      }
    }

    /**
     * @param array $users
     * @return bool at least one of the users opens the account of this session
     */
    function own_access($users) {
      foreach ($users as $user) {
        if (admin_gate_allows($user, $this->customer_id())) {
          return true;
        }
      }
      return false;
    }

    /**
     * @return array label by customer id of every admin account
     */
    function admins() {
      $admins = array();
      $admin_query = xtc_db_query("SELECT customers_id,
                                          customers_firstname,
                                          customers_lastname,
                                          customers_email_address
                                     FROM ".TABLE_CUSTOMERS."
                                    WHERE customers_status = '0'
                                 ORDER BY customers_id");
      while ($admin = xtc_db_fetch_array($admin_query)) {
        $admins[(int)$admin['customers_id']] = trim($admin['customers_firstname'].' '.$admin['customers_lastname']).' ('.$admin['customers_email_address'].')';
      }
      return $admins;
    }

    /**
     * @return string file name of the users page
     */
    function page() {
      return (defined('FILENAME_ADMIN_GATE') ? FILENAME_ADMIN_GATE : 'admingate.php');
    }

    /**
     * Form token, the right and the login password of the admin.
     *
     * @param array $post the raw form
     * @param array $settings
     * @return string error, empty when the form may change the settings
     */
    function verify($post, $settings) {
      $token = ((isset($post['admin_gate_token']) && is_string($post['admin_gate_token'])) ? $post['admin_gate_token'] : '');
      if (!hash_equals($settings['token'], $token)) {
        return MODULE_ADMIN_GATE_TEXT_ERROR_TOKEN;
      }

      if ($this->may_change() === false) {
        return sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_RIGHT, self::RIGHT);
      }

      $customer_id = $this->customer_id();
      // counted before the check like in the prompt, both share the limit of the account
      $wait = admin_gate_attempts($customer_id, 'count');
      if ($wait == 0) {
        if ($this->login_password(isset($post['admin_gate_confirm_password']) ? $post['admin_gate_confirm_password'] : '')) {
          admin_gate_attempts($customer_id, 'reset');
          return '';
        }
        sleep(1);
        $wait = admin_gate_attempts($customer_id, 'check');
        if ($wait == 0) {
          return MODULE_ADMIN_GATE_TEXT_ERROR_CONFIRM;
        }
      }
      // like the prompt: no password is checked without the counter
      if ($wait < 0) {
        return sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_ATTEMPTS, $this->file_name(admin_gate_attempts_file()));
      }
      return sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_BLOCKED, max(1, ceil($wait / 60)));
    }

    /**
     * @return string charset of the admin pages, their forms post in it
     */
    function charset() {
      return ((isset($_SESSION['language_charset']) && is_string($_SESSION['language_charset']) && $_SESSION['language_charset'] !== '') ? $_SESSION['language_charset'] : 'utf-8');
    }

    /**
     * @return int the admin of this session
     */
    function customer_id() {
      return (isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : 0);
    }

    /**
     * @return bool the admin of this session holds the right
     */
    function may_change() {
      if (!isset($this->right)) {
        $this->right = false;
        $customer_id = $this->customer_id();
        if ($customer_id > 0 && $this->right_column()) {
          $access_query = xtc_db_query("SELECT `".self::RIGHT."` FROM ".TABLE_ADMIN_ACCESS." WHERE customers_id = '".$customer_id."'");
          $access = xtc_db_fetch_array($access_query);
          $this->right = (is_array($access) && $access[self::RIGHT] == '1');
        } elseif ($customer_id > 0) {
          // a database restored from before the installation lacks the column, the main admin can still save
          $this->right = ($customer_id === self::MAIN_ADMIN);
        }
      }
      return $this->right;
    }

    /**
     * @return bool
     */
    function right_column() {
      $column_query = xtc_db_query("SHOW COLUMNS FROM ".TABLE_ADMIN_ACCESS." LIKE '".self::RIGHT."'");
      return (xtc_db_num_rows($column_query) > 0);
    }

    /**
     * Column for the admin rights page, granted to the main admin and the admin of this session.
     *
     * @return bool the column exists and the grants were written
     */
    function add_right() {
      $done = true;
      if (!$this->right_column()) {
        $done = (xtc_db_query("ALTER TABLE ".TABLE_ADMIN_ACCESS." ADD `".self::RIGHT."` INT(1) NOT NULL DEFAULT 0") !== false
                 && xtc_db_query("UPDATE ".TABLE_ADMIN_ACCESS." SET `".self::RIGHT."` = '".self::RIGHT_GROUP."' WHERE customers_id = 'groups'") !== false);
      }
      $done = ($done && xtc_db_query("UPDATE ".TABLE_ADMIN_ACCESS."
                                         SET `".self::RIGHT."` = '1'
                                       WHERE customers_id IN ('".self::MAIN_ADMIN."', '".$this->customer_id()."')") !== false);
      $this->right = null;
      return ($done && $this->right_column());
    }

    /**
     * @return string the file of lock()
     */
    function lock_file() {
      return dirname(admin_gate_file()).'/admin_gate_lock.php';
    }

    /**
     * Install, remove and every save run one at a time, from the first read to the last write:
     * two admins who save at once both keep their change.
     *
     * @return resource|false
     */
    function lock() {
      $file = $this->lock_file();
      // checked first, the error handler of the shop logs a failed fopen() despite the @
      $created = !is_file($file);
      $handle = (($created ? (is_dir(dirname($file)) && is_writable(dirname($file))) : is_writable($file)) ? @fopen($file, 'c') : false);
      if ($handle !== false && !flock($handle, LOCK_EX)) {
        fclose($handle);
        $handle = false;
      }
      if ($handle !== false && $created) {
        @chmod($file, 0600);
      }
      return $handle;
    }

    /**
     * @param resource $handle from lock()
     */
    function unlock($handle) {
      flock($handle, LOCK_UN);
      fclose($handle);
    }

    /**
     * @return string why lock() failed: the folder when the file does not exist yet
     */
    function lock_error() {
      if (!is_file($this->lock_file())) {
        return sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_DIR, $this->file_name(dirname($this->lock_file())).'/');
      }
      return sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_WRITE, $this->file_name($this->lock_file()));
    }

    /**
     * @param mixed $value the raw form value
     * @return bool the login password of the admin of this session
     */
    function login_password($value) {
      require_once(DIR_FS_INC.'xtc_validate_password.inc.php');

      if (!is_string($value) || $value === '') {
        return false;
      }
      $customer_query = xtc_db_query("SELECT customers_password
                                        FROM ".TABLE_CUSTOMERS."
                                       WHERE customers_id = '".$this->customer_id()."'
                                         AND customers_status = '0'");
      $customer = xtc_db_fetch_array($customer_query);
      if (!is_array($customer) || (string)$customer['customers_password'] === '') {
        return false;
      }

      // as typed, and as the login of the shop reads it; the form may post ISO-8859-15
      $plains = array();
      foreach (array($value, admin_gate_password($value, $this->charset())) as $plain) {
        $plains[] = $plain;
        $plains[] = $this->login_input($plain);
        // shop 2.0.0.0 to 2.0.5.1 removed tags with strip_tags()
        $plains[] = $this->login_input($plain, true);
      }
      foreach (array_unique($plains) as $plain) {
        // without a customer id the check writes no new hash to the account
        if ($plain !== '' && xtc_validate_password($plain, $customer['customers_password'], false) === true) {
          return true;
        }
      }
      return false;
    }

    /**
     * What process() and safeSQL() of includes/classes/class.inputfilter.php and xtc_db_prepare_input() in login.php
     * make of a password; that class cannot be loaded next to the input filter of the admin.
     *
     * @param string $value
     * @param bool $strip_tags the filter of shop 2.0.0.0 to 2.0.5.1
     * @return string
     */
    function login_input($value, $strip_tags = false) {
      $value = $this->login_decode($value);
      do {
        $before = $value;
        if (strpos($value, "\0") !== false || strpos($value, '\u0000') !== false || in_array(strtolower(trim($value)), array('null', 'now()'), true)) {
          $value = '';
        } else {
          $value = ($strip_tags ? strip_tags($value) : preg_replace('~<\S[^<>]*>~', '', $value));
        }
      } while ($value != $before);
      $value = stripslashes($this->login_decode($value));

      return trim(stripslashes($value));
    }

    /**
     * @param string $value
     * @return string
     */
    function login_decode($value) {
      if ($value != '') {
        $value = (function_exists('decode_htmlentities') ? decode_htmlentities($value, ENT_QUOTES) : html_entity_decode($value, ENT_QUOTES));
        $value = preg_replace_callback('/&#(\d+);/m', function ($m) { return chr($m[1]); }, $value);
        $value = preg_replace_callback('/&#x([a-f0-9]+);/mi', function ($m) { return chr(hexdec($m[1])); }, $value);
      }
      return $value;
    }

    /**
     * @param bool $status
     * @param array $accounts customer ids by user name
     * @param array $dates created and changed by user name
     * @param array $names users the accounts and dates are kept for, null for the files in admin_gate_users_dir()
     * @param string $release key of the releases, see admin_gate_release()
     * @return bool
     */
    function write_settings($status, $accounts, $dates, $names = null, $release = '') {
      $dir = dirname(admin_gate_file());
      if (!is_dir($dir) || !is_writable($dir)) {
        return false;
      }

      // an entry of a user deleted via FTP must not bind a new user of the same name
      if ($names === null) {
        $users = admin_gate_users();
        // a folder that cannot be read would drop every account
        if (!is_array($users)) {
          return false;
        }
        $names = array_keys($users);
      }
      $keep = $keep_dates = array();
      foreach ($names as $name) {
        if (isset($accounts[(string)$name])) {
          $keep[(string)$name] = array_values($accounts[(string)$name]);
        }
        if (isset($dates[(string)$name])) {
          $keep_dates[(string)$name] = $dates[(string)$name];
        }
      }

      $data = json_encode(array('status' => ($status === true), 'release' => (string)$release, 'changed' => date('Y-m-d H:i:s'), 'accounts' => (object)$keep, 'dates' => (object)$keep_dates));
      if (!is_string($data)) {
        return false;
      }

      // tempnam() creates the file for the owner only; the rename never leaves a half written file
      $tmp = @tempnam($dir, 'admin_gate');
      if ($tmp === false) {
        return false;
      }
      if (@file_put_contents($tmp, admin_gate_header().$data) === false || !@rename($tmp, admin_gate_file())) {
        @unlink($tmp);
        return false;
      }

      return true;
    }

    /**
     * @return string error when the server cannot run the module, empty otherwise
     */
    function requirements() {
      if (!function_exists('password_hash') || !function_exists('hash_equals')) {
        return MODULE_ADMIN_GATE_TEXT_ERROR_PHP;
      }
      foreach (array(dirname(admin_gate_file()), rtrim(admin_gate_users_dir(), '/')) as $dir) {
        if ((!is_dir($dir) && $dir === dirname(admin_gate_file())) || (is_dir($dir) && !is_writable($dir))) {
          return sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_DIR, $this->file_name($dir).'/');
        }
      }
      return '';
    }

    /**
     * @param array $settings
     * @return string what needs action, empty when everything works
     */
    function state($settings) {
      $lines = array();

      if (!admin_gate_hook()) {
        $lines[] = MODULE_ADMIN_GATE_TEXT_STATE_NO_HOOK;
      }
      $requirements = $this->requirements();
      if ($requirements !== '') {
        $lines[] = $requirements;
      }

      if ($settings['installed'] === true && !$this->right_column()) {
        // a database restored from before the installation, see may_change()
        $lines[] = sprintf(MODULE_ADMIN_GATE_TEXT_STATE_RIGHT_GONE, self::RIGHT);
      } elseif ($settings['installed'] === true && $this->may_change() === false) {
        $lines[] = sprintf(MODULE_ADMIN_GATE_TEXT_STATE_NO_RIGHT, self::RIGHT);
      }

      if ($settings['installed'] === true && $settings['valid'] === false) {
        $lines[] = sprintf(MODULE_ADMIN_GATE_TEXT_STATE_INVALID, $this->file_name());
      } elseif ($settings['installed'] === true) {
        if ($settings['status'] === true && $settings['active'] === false) {
          $lines[] = MODULE_ADMIN_GATE_TEXT_STATE_ON_NO_USERS;
        }
        $usable = $own = 0;
        foreach ($settings['users'] as $user) {
          $usable += ($user['valid'] ? 1 : 0);
          $own += (admin_gate_allows($user, $this->customer_id()) ? 1 : 0);
        }
        if ($settings['users_read'] === false) {
          $lines[] = sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_ACCESS, $this->file_name(admin_gate_users_dir()));
        } elseif ($own == 0) {
          $lines[] = (($usable > 0) ? sprintf(MODULE_ADMIN_GATE_TEXT_STATE_USERS, $usable, $own) : MODULE_ADMIN_GATE_TEXT_STATE_NO_USERS);
        }
        if ($settings['active'] === true && !$this->restore_checked()) {
          $lines[] = MODULE_ADMIN_GATE_TEXT_STATE_NO_RESTORE;
        }
      }

      $html = '';
      foreach ($lines as $line) {
        $html .= '<div class="main" style="color:#a94442;"><b>'.$line.'</b></div>';
      }

      return $html;
    }

    /**
     * @param array $user
     * @return string what is wrong with the file of the user, empty when it is fine
     */
    function user_state($user) {
      if (!admin_gate_user_name($user['name'])) {
        return MODULE_ADMIN_GATE_TEXT_USER_BAD_NAME;
      }
      if ($user['valid'] === false) {
        return MODULE_ADMIN_GATE_TEXT_USER_BAD_HASH;
      }
      return (($user['header'] === false) ? MODULE_ADMIN_GATE_TEXT_USER_NO_HEADER : '');
    }

    /**
     * admin/backup_restore.php boots without the prompt, the file in its hook folder checks the release there
     *
     * @return bool
     */
    function restore_checked() {
      return is_file(DIR_FS_ADMIN.'includes/extra/backup_restore/admin_gate.php');
    }

    /**
     * @return string
     */
    function confirm_fields() {
      return '<b>'.MODULE_ADMIN_GATE_CONFIRM_TITLE.'</b><br />'.MODULE_ADMIN_GATE_CONFIRM_DESC.'<br />'.
             // the name tells the admin log to mask it
             '<input type="password" name="admin_gate_confirm_password" class="inputModule" autocomplete="current-password" required><br /><br />';
    }

    /**
     * @param array $settings
     * @return string
     */
    function token_field($settings) {
      return '<input type="hidden" name="admin_gate_token" value="'.htmlspecialchars($settings['token'], ENT_QUOTES, 'UTF-8').'">';
    }

    /**
     * A file name from the folder, shown in any charset of the admin.
     *
     * @param string $value
     * @return string
     */
    function html($value) {
      return htmlspecialchars(preg_replace('/[^\x20-\x7e]/', '?', $value), ENT_QUOTES);
    }

    /**
     * Read raw: the admin input filter has changed $_POST already, a password may contain "&".
     *
     * @return array
     */
    function raw_post() {
      $post = array();
      if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        parse_str((string)file_get_contents('php://input'), $post);
      }
      return $post;
    }

    /**
     * @param string|null $path null for the settings file
     * @return string the path relative to the shop
     */
    function file_name($path = null) {
      return str_replace(DIR_FS_CATALOG, '', (($path === null) ? admin_gate_file() : $path));
    }

  }
