<?php
  /* --------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   --------------------------------------------------------------
   Released under the GNU General Public License
   --------------------------------------------------------------*/

  require('includes/application_top.php');
  require_once(DIR_FS_INC.'xtc_get_customers_statuses.inc.php');

  $set = (isset($_GET['set']) && is_string($_GET['set'])) ? $_GET['set'] : 'customers';
  if (!in_array($set, array('customers', 'admins', 'check', 'data'))) {
    $set = 'customers';
  }
  $action = (isset($_GET['action']) && is_string($_GET['action'])) ? $_GET['action'] : '';

  // up to this many accounts a save checks one by one with CustomersAuthPolicy::keeps_ways()
  $ca_recheck_limit = 200;

  // the values of the block that failed its checks, so the form shows what was typed
  $ca_posted = array();

  // like admin accounts on the customers page: their settings need the right for the admin rights
  function customers_auth_manage_admins() {
    require_once(DIR_FS_INC.'get_admin_access.inc.php');
    $admin_access = get_admin_access($_SESSION['customer_id']);

    return (isset($admin_access['accounting']) && $admin_access['accounting'] == 1);
  }


  // in the charset of the shop, a fixed UTF-8 returns an empty string for ISO-8859-15 text
  function customers_auth_h($string, $double_encode = true) {
    return htmlspecialchars((string)$string, ENT_QUOTES, get_default_encoding(''), $double_encode);
  }

  // a row missing in the configuration shows empty, saving names it
  function customers_auth_setting($name) {
    if (defined('MODULE_CUSTOMERS_AUTH_'.$name)) {
      return (string)constant('MODULE_CUSTOMERS_AUTH_'.$name);
    }
    return '';
  }

  function customers_auth_flag($name) {
    return (customers_auth_setting($name) === 'true');
  }

  // the form shows the rejected input first, then the stored value
  function customers_auth_form_value($prefix, $name) {
    global $ca_posted;
    if (isset($ca_posted[$prefix.$name])) {
      return $ca_posted[$prefix.$name];
    }
    return customers_auth_setting($prefix.$name);
  }

  // passkeys can sign in at this address; the switch of the block comes with the settings to check, so passkeys
  // that are off in both blocks still count when a save switches them on again
  function customers_auth_passkey_ready() {
    return CustomersAuthPasskey::usable();
  }

  // true when the account has a passkey of any domain, like CustomersAuthPasskey::count_all(); $local counts only
  // the passkeys of this address: domain of the shop and handle of the account (customers_auth as a), without the key
  // that count_usable() also reads
  function customers_auth_passkey_sql($local = false) {
    if ($local !== true) {
      return 'EXISTS (SELECT 1 FROM '.TABLE_CUSTOMERS_AUTH_PASSKEYS.' p WHERE p.customers_id = c.customers_id)';
    }
    if (!customers_auth_passkey_ready()) {
      return '1 = 0';
    }
    return "EXISTS (SELECT 1 FROM ".TABLE_CUSTOMERS_AUTH_PASSKEYS." p
                     WHERE p.customers_id = c.customers_id
                       AND p.rp_id = '".xtc_db_input(CustomersAuthPasskey::rp_id())."'
                       AND a.user_handle != ''
                       AND p.user_handle = a.user_handle)";
  }

  // accounts with passkey and password, without TOTP and recovery (aliases c and a): the passkey makes their level strong,
  // without the customer sign-in they fall back to the password; like has_strong_method() only where the method is on
  function customers_auth_strong_passkey_sql() {
    $blocks = array();
    if (customers_auth_flag('PASSKEY')) {
      $blocks[] = 'c.customers_status != 0';
    }
    if (customers_auth_flag('ADMIN_PASSKEY')) {
      $blocks[] = 'c.customers_status = 0';
    }
    if (count($blocks) == 0) {
      return '1 = 0';
    }
    return '(a.password_removed = 0 AND a.totp_time IS NULL AND a.state = 0
             AND ('.implode(' OR ', $blocks).')
             AND '.customers_auth_passkey_sql().')';
  }

  function customers_auth_https() {
    return (defined('HTTPS_SERVER')
            && strpos((string)HTTPS_SERVER, 'https://') === 0
            && defined('ENABLE_SSL')
            && (ENABLE_SSL === true || ENABLE_SSL === 'true')
            );
  }

  // CustomersAuthPasskey::usable() without the switch of the module, which the switch itself turns on later
  function customers_auth_passkey_possible() {
    return (CustomersAuthPasskey::rp_id() !== ''
            && strtolower((string)parse_url(trim((string)HTTPS_SERVER), PHP_URL_SCHEME)) === 'https'
            && defined('ENABLE_SSL')
            && (ENABLE_SSL === true || ENABLE_SSL === 'true')
            && CustomersAuthPasskey::openssl_ready()
            && CustomersAuthCrypto::available()
            );
  }

  // CustomersAuthPolicy::can_enroll() for the switches $on of a block: a passkey where the address allows it, or the
  // app with the password and the key. A duty and a support recovery both set up their method this way
  function customers_auth_can_enroll($on) {
    return (($on['PASSKEY'] && customers_auth_passkey_possible())
            || ($on['TOTP'] && $on['PASSWORD'] && CustomersAuthCrypto::available())
            );
  }

  // like CustomersAuthAdminLock: seconds without a request after which the shop ends an admin session
  function customers_auth_admin_session_life() {
    return max(60, (defined('SESSION_LIFE_ADMIN') ? (int)SESSION_LIFE_ADMIN : (int)SESSION_LIFE_ADMIN_DEFAULT));
  }

  // the session ends once it is idle for its lifetime, the lock only after more than its minutes: a second must lie between
  function customers_auth_check_lock($minutes, &$errors) {
    $life = customers_auth_admin_session_life();
    if (!preg_match('/^[0-9]{1,6}$/', (string)$minutes) || (int)$minutes < 5 || (int)$minutes > 60) {
      $errors[] = sprintf(ERROR_RANGE, TEXT_LABEL_ADMIN_LOCK, 5, 60);
    } elseif ((int)$minutes * 60 + 1 >= $life) {
      $errors[] = sprintf(ERROR_LOCK_SESSION_LIFE, (int)$minutes, (int)floor(($life - 2) / 60), $life);
    }
  }

  // regular accounts of one block; $join is none, inner or left (customers_auth as a)
  function customers_auth_count($admin, $join = 'none', $where = '') {
    $sql = "SELECT COUNT(*) AS total
              FROM ".TABLE_CUSTOMERS." c ".
              (($join == 'inner') ? "INNER JOIN ".TABLE_CUSTOMERS_AUTH." a ON a.customers_id = c.customers_id " : '').
              (($join == 'left') ? "LEFT JOIN ".TABLE_CUSTOMERS_AUTH." a ON a.customers_id = c.customers_id " : '')."
             WHERE c.account_type = 0
               AND c.customers_status ".($admin ? '= 0' : '!= 0').
               (($where != '') ? " AND (".$where.")" : '');
    $query = xtc_db_query($sql);
    $row = xtc_db_fetch_array($query);
    return (int)$row['total'];
  }

  function customers_auth_count_passkeys($admin) {
    $query = xtc_db_query("SELECT COUNT(*) AS total
                             FROM ".TABLE_CUSTOMERS_AUTH_PASSKEYS." p
                       INNER JOIN ".TABLE_CUSTOMERS." c ON c.customers_id = p.customers_id
                            WHERE c.account_type = 0
                              AND c.customers_status ".($admin ? '= 0' : '!= 0'));
    $row = xtc_db_fetch_array($query);
    return (int)$row['total'];
  }

  function customers_auth_group_ids() {
    $ids = array();
    $query = xtc_db_query("SELECT DISTINCT customers_status_id FROM ".TABLE_CUSTOMERS_STATUS." WHERE customers_status_id != 0");
    while ($row = xtc_db_fetch_array($query)) {
      $ids[(int)$row['customers_status_id']] = true;
    }
    return $ids;
  }

  function customers_auth_post_flag($name) {
    return (isset($_POST['auth'][$name]) && $_POST['auth'][$name] === 'true') ? 'true' : 'false';
  }

  // whole numbers only; the message names the range
  function customers_auth_post_int($name, $min, $max, $label, &$errors) {
    $raw = (isset($_POST['auth'][$name]) && is_string($_POST['auth'][$name])) ? trim($_POST['auth'][$name]) : '';
    if (!preg_match('/^[0-9]{1,6}$/', $raw) || (int)$raw < $min || (int)$raw > $max) {
      $errors[] = sprintf(ERROR_RANGE, $label, $min, $max);
      return $raw;
    }
    return (string)(int)$raw;
  }

  // reads and validates one block from the post; the keys of the result carry the block prefix
  function customers_auth_read_block($admin, &$errors) {
    $prefix = ($admin ? 'ADMIN_' : '');
    $values = array();
    foreach (array('PASSWORD', 'TOTP', 'PASSKEY', 'EMAIL_LINK', 'EMAIL_CODE', 'STRONG_REQUIRED') as $name) {
      $values[$prefix.$name] = customers_auth_post_flag($prefix.$name);
    }

    if ($admin) {
      $values['ADMIN_LOCK'] = customers_auth_post_int('ADMIN_LOCK', 5, 60, TEXT_LABEL_ADMIN_LOCK, $errors);
    } else {
      $groups = array();
      $known = customers_auth_group_ids();
      $posted = (isset($_POST['auth']['STRONG_GROUPS']) && is_array($_POST['auth']['STRONG_GROUPS'])) ? $_POST['auth']['STRONG_GROUPS'] : array();
      foreach ($posted as $id) {
        if (!is_string($id) || !preg_match('/^[1-9][0-9]{0,10}$/', $id) || !isset($known[(int)$id])) {
          $errors[] = ERROR_GROUP_UNKNOWN;
          break;
        }
        $groups[(int)$id] = (int)$id;
      }
      ksort($groups);
      $values['STRONG_GROUPS'] = implode(',', $groups);
    }

    return $values;
  }

  // CustomersAuthPolicy::keeps_ways() as SQL for the switches in $flags (customers as c, customers_auth as a left joined):
  // an account with a strong method keeps a way to sign in and to confirm, one without a way to sign in; a passkey
  // of another domain makes the level strong but is no way at the address of the shop
  // $local false: without the passkeys of this address, they still make the level strong
  function customers_auth_ways_sql($flags, $local = true) {
    $mail = (defined('SEND_EMAILS') && SEND_EMAILS == 'true');
    $password = ($flags['PASSWORD'] ? 'COALESCE(a.password_removed, 0) = 0' : '1 = 0');
    $passkey = (($flags['PASSKEY'] && $local) ? customers_auth_passkey_sql(true) : '1 = 0');
    $passkey_any = ($flags['PASSKEY'] ? customers_auth_passkey_sql() : '1 = 0');
    $email = array();
    if ($mail && $flags['EMAIL_LINK']) {
      $email[] = 'COALESCE(a.email_link_off, 0) = 0';
    }
    if ($mail && $flags['EMAIL_CODE']) {
      $email[] = 'COALESCE(a.email_code_off, 0) = 0';
    }
    $email = ((count($email) > 0) ? "(TRIM(c.customers_email_address) != '' AND (".implode(' OR ', $email)."))" : '1 = 0');
    $totp = "(a.totp_time IS NOT NULL AND COALESCE(a.totp_secret, '') != '')";

    $strong = '('.$totp.' OR '.$passkey_any.')';
    $login = '('.$passkey.' OR (('.$password.' OR '.$email.') AND (NOT '.$strong.' OR '.$totp.')))';
    $confirm = '('.$passkey.' OR ('.$password.' AND (NOT '.$strong.' OR '.$totp.'))'.($flags['PASSWORD'] ? ' OR ('.$email.' AND '.$totp.')' : '').')';
    return '('.$login.' AND (NOT '.$strong.' OR '.$confirm.'))';
  }

  // the SQL cannot read an app secret, the mail package or a passkey key and may find accounts that have no way already;
  // keeps_ways() checks them under the stored settings. The number that keep their ways now, false when a read fails
  function customers_auth_recheck_ways($admin, $where) {
    $query = xtc_db_query("SELECT c.customers_id
                             FROM ".TABLE_CUSTOMERS." c
                        LEFT JOIN ".TABLE_CUSTOMERS_AUTH." a ON a.customers_id = c.customers_id
                            WHERE c.account_type = 0
                              AND c.customers_status ".($admin ? '= 0' : '!= 0')."
                              AND (".$where.")");
    $ids = array();
    while ($row = xtc_db_fetch_array($query)) {
      $ids[] = (int)$row['customers_id'];
    }
    if ($row === false) {
      return false;
    }
    return customers_auth_keeping_ways($ids);
  }

  // how many of the accounts $ids keep their ways under the stored settings, false when a read fails
  function customers_auth_keeping_ways($ids) {
    $count = 0;
    try {
      foreach ($ids as $customers_id) {
        $customer = CustomersAuthPolicy::customer($customers_id);
        if (is_array($customer) && CustomersAuthPolicy::keeps_ways($customer, CustomersAuthAccount::get($customers_id))) {
          $count++;
        }
      }
    } catch (RuntimeException $e) {
      return false;
    }
    return $count;
  }

  // the accounts of $where without a passkey the login can use here, in one read: domain, handle and key as in
  // CustomersAuthPasskey::usable_ids(). Their ids, false when the read fails
  function customers_auth_unusable_passkeys($admin, $where) {
    $query = xtc_db_query("SELECT c.customers_id,
                                  a.user_handle,
                                  k.public_key
                             FROM ".TABLE_CUSTOMERS." c
                        LEFT JOIN ".TABLE_CUSTOMERS_AUTH." a ON a.customers_id = c.customers_id
                        LEFT JOIN ".TABLE_CUSTOMERS_AUTH_PASSKEYS." k ON k.customers_id = c.customers_id
                                  AND k.rp_id = '".xtc_db_input(CustomersAuthPasskey::rp_id())."'
                                  AND k.user_handle = a.user_handle
                            WHERE c.account_type = 0
                              AND c.customers_status ".($admin ? '= 0' : '!= 0')."
                              AND (".$where.")
                         ORDER BY c.customers_id");
    $ids = array();
    $current = 0;
    $usable = true;
    while ($row = xtc_db_fetch_array($query)) {
      if ((int)$row['customers_id'] !== $current) {
        if (!$usable) {
          $ids[] = $current;
        }
        $current = (int)$row['customers_id'];
        $usable = false;
      }
      if (!$usable && $row['public_key'] !== null
          && preg_match('/^[0-9a-f]{64}$/D', (string)$row['user_handle']) === 1
          && CustomersAuthPasskey::public_key_valid($row['public_key'])
          ) {
        $usable = true;
      }
    }
    if ($row === false) {
      return false;
    }
    if (!$usable) {
      $ids[] = $current;
    }
    return $ids;
  }

  // the checks against the stored accounts; $new holds the values of one block
  function customers_auth_check_block($admin, $new, &$errors) {
    global $ca_recheck_limit;

    $errors_before = count($errors);
    $prefix = ($admin ? 'ADMIN_' : '');
    $block = ($admin ? TEXT_BLOCK_ADMINS : TEXT_BLOCK_CUSTOMERS);
    $on = array();
    foreach (array('PASSWORD', 'TOTP', 'PASSKEY', 'EMAIL_LINK', 'EMAIL_CODE') as $name) {
      $on[$name] = ($new[$prefix.$name] === 'true');
    }
    $was = array();
    foreach (array('PASSWORD', 'TOTP', 'PASSKEY', 'EMAIL_LINK', 'EMAIL_CODE') as $name) {
      $was[$name] = customers_auth_flag($prefix.$name);
    }

    $required = ($new[$prefix.'STRONG_REQUIRED'] === 'true') || (!$admin && $new['STRONG_GROUPS'] !== '');
    if ($required && !$on['TOTP'] && !$on['PASSKEY']) {
      $errors[] = sprintf(ERROR_STRONG_WITHOUT_METHOD, $block);
    } elseif ($required && !customers_auth_can_enroll($on)) {
      // without it every account of the block would wait in the setup and could set nothing up
      $errors[] = sprintf(ERROR_STRONG_UNAVAILABLE, $block);
    }

    // an account in a support recovery has no method left and sets up a new strong one with its link
    if (customers_auth_can_enroll($was) && !customers_auth_can_enroll($on)) {
      $count = customers_auth_count($admin, 'inner', 'a.state = 1');
      if ($count > 0) {
        $errors[] = sprintf(ERROR_RECOVERY_IN_USE, $block, $count);
      }
    }

    // a passkey is a way only where the login can offer it, also for a block without accounts yet
    $passkey = ($on['PASSKEY'] && customers_auth_passkey_possible());
    $passkey_hint = (($on['PASSKEY'] && !$passkey) ? ' '.TEXT_PASSKEY_NOT_COUNTED : '');
    if (!$on['PASSWORD'] && !$on['EMAIL_LINK'] && !$on['EMAIL_CODE'] && !$passkey) {
      $errors[] = sprintf(ERROR_NO_LOGIN_METHOD, $block).$passkey_hint;
    } elseif (!$on['PASSWORD'] && !$passkey && !(defined('SEND_EMAILS') && SEND_EMAILS == 'true')) {
      // magic link and code need the mail, also when the switch goes on with stored settings
      $errors[] = sprintf(ERROR_NO_LOGIN_METHOD_MAIL, $block).$passkey_hint;
    } elseif (!$on['PASSWORD'] && !$passkey && $on['TOTP']) {
      // only password plus code or a passkey confirm a change; the e-mail login sets up the first method but removes nothing
      $errors[] = sprintf(ERROR_NO_CONFIRM_WAY, $block).$passkey_hint;
    }

    if ($was['TOTP'] && !$on['TOTP']) {
      $count = customers_auth_count($admin, 'inner', 'a.totp_time IS NOT NULL');
      if ($count > 0) {
        $errors[] = sprintf(ERROR_TOTP_IN_USE, $block, $count);
      }
    }

    if ($was['PASSKEY'] && !$on['PASSKEY']) {
      $count = customers_auth_count($admin, 'inner', 'a.password_removed = 1 AND '.customers_auth_passkey_sql());
      if ($count > 0) {
        $errors[] = sprintf(ERROR_PASSKEY_IN_USE, $block, $count);
      }
    }

    if (($was['EMAIL_LINK'] || $was['EMAIL_CODE']) && !$on['EMAIL_LINK'] && !$on['EMAIL_CODE']) {
      $count = customers_auth_count($admin, 'inner', 'a.password_removed = 1 AND NOT ('.customers_auth_passkey_sql().')');
      if ($count > 0) {
        $errors[] = sprintf(ERROR_EMAIL_IN_USE, $block, $count);
      }
    }

    // without a password the account needs a passkey or an email method that is still on
    $login_changed = false;
    foreach ($on as $name => $value) {
      if ($name != 'TOTP' && $value !== $was[$name]) {
        $login_changed = true;
      }
    }
    if (!$on['PASSWORD'] && $login_changed) {
      // an e-mail method counts only with mails on and where the account has not switched it off
      $mail = (defined('SEND_EMAILS') && SEND_EMAILS == 'true');
      $email_sql = array();
      if ($mail && $on['EMAIL_LINK']) {
        $email_sql[] = 'COALESCE(a.email_link_off, 0) = 0';
      }
      if ($mail && $on['EMAIL_CODE']) {
        $email_sql[] = 'COALESCE(a.email_code_off, 0) = 0';
      }
      $where = 'NOT ('.(count($email_sql) > 0 ? implode(' OR ', $email_sql) : '1 = 0').') AND NOT ('.($on['PASSKEY'] ? customers_auth_passkey_sql() : '1 = 0').')';
      $count = customers_auth_count($admin, 'left', $where);
      if ($count > 0) {
        $errors[] = sprintf(ERROR_PASSWORD_IN_USE, $block, $count);
      }

      // a strong account confirms only with password plus code or a passkey, an e-mail code does not count
      $passkey_sql = ($on['PASSKEY'] ? customers_auth_passkey_sql() : '1 = 0');
      $count = customers_auth_count($admin, 'inner', 'a.totp_time IS NOT NULL AND NOT ('.$passkey_sql.')');
      if ($count > 0) {
        $errors[] = sprintf(ERROR_PASSWORD_TOTP_IN_USE, $block, $count);
      }

    }

    // every other combination by the rule itself: no change may take the last way of an account that still has one
    if (count($errors) == $errors_before) {
      $where = customers_auth_ways_sql($was).' AND NOT '.customers_auth_ways_sql($on);
      $count = customers_auth_count($admin, 'left', $where);
      if ($count > $ca_recheck_limit) {
        $errors[] = sprintf(ERROR_WAYS_IN_USE, $block, $count).' '.sprintf(TEXT_WAYS_NOT_RECHECKED, $ca_recheck_limit);
      } elseif ($count > 0) {
        $checked = customers_auth_recheck_ways($admin, $where);
        if ($checked === false) {
          $errors[] = sprintf(ERROR_WAYS_IN_USE, $block, $count).' '.TEXT_WAYS_RECHECK_FAILED;
        } elseif ($checked > 0) {
          $errors[] = sprintf(ERROR_WAYS_IN_USE, $block, $checked);
        }
      }
    }

    // the SQL takes a passkey of this address without its key: an account that keeps its way only through such passkeys
    // loses it when the login can use none. One read of the keys covers all accounts, keeps_ways() runs up to the limit
    if (count($errors) == $errors_before && $on['PASSKEY']) {
      $where = customers_auth_ways_sql($was, false).' AND NOT '.customers_auth_ways_sql($on, false).' AND '.customers_auth_ways_sql($on);
      $unusable = customers_auth_unusable_passkeys($admin, $where);
      if ($unusable === false) {
        $errors[] = sprintf(ERROR_WAYS_IN_USE, $block, customers_auth_count($admin, 'left', $where)).' '.TEXT_WAYS_RECHECK_FAILED;
      } elseif (count($unusable) > $ca_recheck_limit) {
        $errors[] = sprintf(ERROR_WAYS_IN_USE, $block, count($unusable)).' '.sprintf(TEXT_WAYS_NOT_RECHECKED, $ca_recheck_limit);
      } elseif (count($unusable) > 0) {
        $checked = customers_auth_keeping_ways($unusable);
        if ($checked === false) {
          $errors[] = sprintf(ERROR_WAYS_IN_USE, $block, count($unusable)).' '.TEXT_WAYS_RECHECK_FAILED;
        } elseif ($checked > 0) {
          $errors[] = sprintf(ERROR_WAYS_IN_USE, $block, $checked);
        }
      }
    }

    if ($admin) {
      customers_auth_check_lock($new['ADMIN_LOCK'], $errors);
    }
  }

  function customers_auth_write($values) {
    foreach ($values as $name => $value) {
      xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                       SET configuration_value = '".xtc_db_input($value)."',
                           last_modified = NOW()
                     WHERE configuration_key = '".xtc_db_input('MODULE_CUSTOMERS_AUTH_'.$name)."'");
    }
  }

  // the rows come with the installation or the update of the shop; the page never invents them
  function customers_auth_missing($names) {
    $missing = array();
    foreach ($names as $name) {
      $query = xtc_db_query("SELECT configuration_key FROM ".TABLE_CONFIGURATION." WHERE configuration_key = '".xtc_db_input('MODULE_CUSTOMERS_AUTH_'.$name)."'");
      if (xtc_db_num_rows($query) == 0) {
        $missing[] = 'MODULE_CUSTOMERS_AUTH_'.$name;
      }
    }
    return $missing;
  }

  // the stored values of one block, in the form of customers_auth_read_block()
  function customers_auth_stored_block($admin) {
    $prefix = ($admin ? 'ADMIN_' : '');
    $values = array();
    foreach (array('PASSWORD', 'TOTP', 'PASSKEY', 'EMAIL_LINK', 'EMAIL_CODE', 'STRONG_REQUIRED') as $name) {
      $values[$prefix.$name] = (customers_auth_flag($prefix.$name) ? 'true' : 'false');
    }
    if ($admin) {
      $values['ADMIN_LOCK'] = customers_auth_setting('ADMIN_LOCK');
    } else {
      $values['STRONG_GROUPS'] = customers_auth_setting('STRONG_GROUPS');
    }
    return $values;
  }

  // accounts that lose access or protection without the customer sign-in, of every group and account type;
  // false when the read fails
  function customers_auth_dependent() {
    $strong_passkey = customers_auth_strong_passkey_sql();
    $query = xtc_db_query("SELECT COUNT(*) AS total,
                                  COALESCE(SUM(a.password_removed = 1), 0) AS password_removed,
                                  COALESCE(SUM(a.totp_time IS NOT NULL), 0) AS totp,
                                  COALESCE(SUM(a.state = 1), 0) AS state,
                                  COALESCE(SUM(a.password_removed = 1 AND ".customers_auth_passkey_sql()."), 0) AS passkeys,
                                  COALESCE(SUM(".$strong_passkey."), 0) AS strong_passkeys
                             FROM ".TABLE_CUSTOMERS_AUTH." a
                             JOIN ".TABLE_CUSTOMERS." c
                                  ON c.customers_id = a.customers_id
                            WHERE a.password_removed = 1
                               OR a.totp_time IS NOT NULL
                               OR a.state = 1
                               OR ".$strong_passkey);
    $row = xtc_db_fetch_array($query);
    if (!is_array($row)) {
      return false;
    }
    $dependent = array();
    foreach (array('total', 'password_removed', 'totp', 'state', 'passkeys', 'strong_passkeys') as $key) {
      $dependent[$key] = (isset($row[$key]) ? (int)$row[$key] : 0);
    }
    return $dependent;
  }

  // no key and no stored secret: creates the key like the repeat of a replacement, which also deletes the recovery
  // codes of accounts without a passkey; '' or the text of the error
  function customers_auth_create_key() {
    $key_status = CustomersAuthCrypto::key_status();
    if ($key_status['source'] != 'none' || CustomersAuthCrypto::key_lost()) {
      return ERROR_KEY_CREATE_BLOCKED;
    }
    $dir = DIR_FS_EXTERNAL.'customers_auth/secret/';
    if (!is_dir($dir) || !is_writable($dir)) {
      return ERROR_KEY_REPLACE_NOT_WRITABLE;
    }
    if (!CustomersAuthLock::get('key_rotation', 5)) {
      return ERROR_KEY_LOCK;
    }
    $replace = CustomersAuthCrypto::replace_lost_key();
    CustomersAuthLock::release();
    // not_lost: a parallel request created the key in between
    if ($replace['status'] == 'ok' || ($replace['status'] == 'not_lost' && CustomersAuthCrypto::available())) {
      return '';
    }
    return ERROR_KEY_CREATE_FAILED;
  }

  function customers_auth_post_button($parameters, $label) {
    return xtc_draw_form('customers_auth_action', FILENAME_CUSTOMERS_AUTH, $parameters, 'post', 'style="display:inline;"')
           .xtc_draw_hidden_field('confirmed', '1')
           .'<input type="submit" class="button" onclick="this.blur();" value="'.customers_auth_h($label, false).'" />'
           .'</form>';
  }

  // re-encrypts every TOTP secret with the current key version, in small batches
  function customers_auth_reencrypt_all(&$done, &$failed) {
    $done = 0;
    $failed = 0;
    $last = 0;
    do {
      $query = xtc_db_query("SELECT customers_id, totp_secret
                               FROM ".TABLE_CUSTOMERS_AUTH."
                              WHERE customers_id > ".(int)$last."
                                AND totp_secret != ''
                           ORDER BY customers_id
                              LIMIT 200");
      $rows = xtc_db_num_rows($query);
      while ($row = xtc_db_fetch_array($query)) {
        $last = (int)$row['customers_id'];
        $new = CustomersAuthCrypto::reencrypt($row['totp_secret'], (string)$row['customers_id']);
        if ($new === false) {
          $failed++;
        } elseif ($new !== $row['totp_secret']) {
          // the old value in the condition keeps a secret that changed meanwhile untouched
          xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH."
                           SET totp_secret = '".xtc_db_input($new)."'
                         WHERE customers_id = ".(int)$row['customers_id']."
                           AND totp_secret = '".xtc_db_input($row['totp_secret'])."'");
          if (xtc_db_affected_rows() > 0) {
            $done++;
          }
        }
      }
    } while ($rows == 200);
  }

  function customers_auth_secrets_outdated($version) {
    if ((int)$version < 1) {
      return 0;
    }
    $query = xtc_db_query("SELECT COUNT(*) AS total
                             FROM ".TABLE_CUSTOMERS_AUTH."
                            WHERE totp_secret != ''
                              AND totp_secret NOT LIKE 'v".(int)$version.":%'");
    $row = xtc_db_fetch_array($query);
    return (int)$row['total'];
  }

  // why HTTPS_SERVER gives no domain for passkeys; CustomersAuthPasskey::rp_id() decides, this only names the reason
  function customers_auth_server_reason() {
    $parts = ((defined('HTTPS_SERVER') && is_string(HTTPS_SERVER)) ? parse_url(trim(HTTPS_SERVER)) : false);
    if (!is_array($parts) || !isset($parts['host']) || !is_string($parts['host']) || $parts['host'] === '') {
      return TEXT_PASSKEY_REASON_HOST;
    }
    if (isset($parts['user']) || isset($parts['pass'])) {
      return TEXT_PASSKEY_REASON_USER;
    }
    if (isset($parts['query']) || isset($parts['fragment'])) {
      return TEXT_PASSKEY_REASON_QUERY;
    }
    if (isset($parts['path']) && $parts['path'] !== '' && $parts['path'] !== '/') {
      return TEXT_PASSKEY_REASON_PATH;
    }
    $host = $parts['host'];
    if (preg_match('/[^\x00-\x7F]/', $host) === 1) {
      if (!function_exists('idn_to_ascii')) {
        return TEXT_PASSKEY_REASON_IDN;
      }
      $host = idn_to_ascii($host, IDNA_NONTRANSITIONAL_TO_ASCII, INTL_IDNA_VARIANT_UTS46);
      if (!is_string($host)) {
        return TEXT_PASSKEY_REASON_HOST;
      }
    }
    if (substr($host, -1) === '.') {
      return TEXT_PASSKEY_REASON_DOT;
    }
    if ($host[0] === '[' || filter_var($host, FILTER_VALIDATE_IP) !== false) {
      return TEXT_PASSKEY_REASON_IP;
    }
    return TEXT_PASSKEY_REASON_HOST;
  }

  // why passkeys do not sign in here, empty when CustomersAuthPasskey::available() holds for a block
  function customers_auth_passkey_reasons() {
    if (CustomersAuthPasskey::available(false) || CustomersAuthPasskey::available(true)) {
      return array();
    }
    $reasons = array();
    if (!CustomersAuthSession::active()) {
      $reasons[] = TEXT_PASSKEY_REASON_STATUS;
    }
    if (!customers_auth_flag('PASSKEY') && !customers_auth_flag('ADMIN_PASSKEY')) {
      $reasons[] = TEXT_PASSKEY_REASON_OFF;
    }
    if (CustomersAuthPasskey::rp_id() === '') {
      $reasons[] = customers_auth_server_reason();
    } elseif (strtolower((string)parse_url(trim((string)HTTPS_SERVER), PHP_URL_SCHEME)) !== 'https' || !defined('ENABLE_SSL') || (ENABLE_SSL !== true && ENABLE_SSL !== 'true')) {
      $reasons[] = TEXT_PASSKEY_REASON_HTTPS;
    }
    if (!extension_loaded('openssl')) {
      $reasons[] = TEXT_PASSKEY_REASON_OPENSSL;
    } elseif (!CustomersAuthCrypto::available()) {
      $reasons[] = TEXT_PASSKEY_REASON_KEY;
    }
    // what is left of available(): functions of openssl the server switched off
    if (count($reasons) == 0) {
      $reasons[] = TEXT_PASSKEY_REASON_OTHER;
    }
    return $reasons;
  }

  // the shop checks its token only when a form posts data, so every change needs a post
  $ca_actions = array('status_on', 'status_off', 'save_customers', 'save_admins', 'save_data', 'key_create', 'key_new_version', 'key_reencrypt', 'key_replace');
  if (in_array($action, $ca_actions) && ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_array($_POST) || count($_POST) == 0)) {
    $action = '';
  }

  // the key also protects the second factor of the admin accounts
  if (in_array($action, array('key_create', 'key_new_version', 'key_reencrypt', 'key_replace')) && !customers_auth_manage_admins()) {
    $messageStack->add_session(ERROR_KEY_RIGHT, 'error');
    xtc_redirect(xtc_href_link(FILENAME_CUSTOMERS_AUTH, 'set=data'));
  }

  if (xtc_not_null($action)) {
    switch ($action) {
      case 'status_on':
      case 'status_off':
        $on = ($action == 'status_on');
        $errors = array();
        $names = array('STATUS');
        if ($on) {
          $names = array_merge($names, array_keys(customers_auth_stored_block(false)), array_keys(customers_auth_stored_block(true)));
        }
        $missing = customers_auth_missing($names);
        if (!customers_auth_manage_admins()) {
          // the switch also brings the admin lock and the second factor in the repair access
          $errors[] = ERROR_STATUS_RIGHT;
        } elseif (customers_auth_flag('STATUS') === $on) {
          // a repeated post changes nothing
        } elseif (count($missing) > 0) {
          $errors[] = sprintf(ERROR_SETTING_MISSING, implode(', ', $missing));
        } elseif (!$on) {
          $dependent = customers_auth_dependent();
          if ($dependent === false) {
            $errors[] = ERROR_STATUS_READ.' '.ERROR_STATUS_EMERGENCY;
          } elseif ($dependent['total'] > 0) {
            $errors[] = sprintf(ERROR_STATUS_DEPENDENT,
                                $dependent['total'],
                                $dependent['password_removed'],
                                $dependent['totp'],
                                $dependent['state'],
                                $dependent['passkeys'],
                                $dependent['strong_passkeys']
                                ).' '.ERROR_STATUS_EMERGENCY;
          } else {
            customers_auth_write(array('STATUS' => 'false'));
            $messageStack->add_session(SUCCESS_STATUS_OFF, 'success');
          }
        } else {
          if (!customers_auth_https()) {
            $errors[] = ERROR_STATUS_HTTPS;
          }
          if (!extension_loaded('openssl')) {
            $errors[] = ERROR_STATUS_OPENSSL;
          } elseif (CustomersAuthCrypto::key_lost()) {
            $errors[] = ERROR_STATUS_KEY_LOST;
          } elseif (count($errors) == 0 && CustomersAuthCrypto::key_status()['source'] == 'none') {
            $key_error = customers_auth_create_key();
            if ($key_error != '') {
              $errors[] = $key_error;
            } else {
              $messageStack->add_session(SUCCESS_KEY_CREATED, 'success');
            }
          }
          if (count($errors) == 0 && !CustomersAuthCrypto::available()) {
            $errors[] = ERROR_STATUS_KEY;
          }
          if (count($errors) == 0) {
            // the stored settings must hold their own rules; the accounts were checked when they were saved
            $block_errors = array();
            customers_auth_check_block(false, customers_auth_stored_block(false), $block_errors);
            customers_auth_check_block(true, customers_auth_stored_block(true), $block_errors);
            if (count($block_errors) > 0) {
              $errors[] = ERROR_STATUS_SETTINGS;
              $errors = array_merge($errors, $block_errors);
            }
          }
          if (count($errors) == 0) {
            customers_auth_write(array('STATUS' => 'true'));
            $messageStack->add_session(SUCCESS_STATUS_ON, 'success');
          }
        }
        foreach ($errors as $error) {
          $messageStack->add_session($error, 'error');
        }
        xtc_redirect(xtc_href_link(FILENAME_CUSTOMERS_AUTH, 'set='.$set));
        break;

      case 'key_create':
        $key_error = customers_auth_create_key();
        if ($key_error != '') {
          $messageStack->add_session($key_error, 'error');
        } else {
          $messageStack->add_session(SUCCESS_KEY_CREATED, 'success');
        }
        xtc_redirect(xtc_href_link(FILENAME_CUSTOMERS_AUTH, 'set=data'));
        break;

      case 'save_customers':
      case 'save_admins':
        $admin = ($action == 'save_admins');
        if ($admin && !customers_auth_manage_admins()) {
          $messageStack->add(ERROR_ADMINS_RIGHT, 'error');
          break;
        }
        $errors = array();
        $new = customers_auth_read_block($admin, $errors);
        if (count($errors) == 0) {
          customers_auth_check_block($admin, $new, $errors);
        }
        $missing = customers_auth_missing(array_keys($new));
        if (count($missing) > 0) {
          $errors[] = sprintf(ERROR_SETTING_MISSING, implode(', ', $missing));
        }
        if (count($errors) > 0) {
          foreach ($errors as $error) {
            $messageStack->add($error, 'error');
          }
          $ca_posted = $new;
          break;
        }
        customers_auth_write($new);
        $messageStack->add_session(SUCCESS_SAVED, 'success');
        xtc_redirect(xtc_href_link(FILENAME_CUSTOMERS_AUTH, 'set='.($admin ? 'admins' : 'customers')));
        break;

      case 'save_data':
        $errors = array();
        $log_months = customers_auth_post_int('LOG_MONTHS', 1, 120, TEXT_LABEL_LOG_MONTHS, $errors);
        if (count(customers_auth_missing(array('LOG_MONTHS'))) > 0) {
          $errors[] = sprintf(ERROR_SETTING_MISSING, 'MODULE_CUSTOMERS_AUTH_LOG_MONTHS');
        }
        if (count($errors) > 0) {
          foreach ($errors as $error) {
            $messageStack->add($error, 'error');
          }
          $ca_posted = array('LOG_MONTHS' => $log_months);
          $set = 'data';
          break;
        }
        customers_auth_write(array('LOG_MONTHS' => $log_months));
        $messageStack->add_session(SUCCESS_SAVED, 'success');
        xtc_redirect(xtc_href_link(FILENAME_CUSTOMERS_AUTH, 'set=data'));
        break;

      case 'key_new_version':
      case 'key_reencrypt':
        if (!CustomersAuthCrypto::available()) {
          $messageStack->add_session(ERROR_KEY_UNAVAILABLE, 'error');
        } elseif ($action == 'key_new_version' && CustomersAuthCrypto::key_status()['source'] != 'file') {
          $messageStack->add_session(ERROR_KEY_SOURCE, 'error');
        } elseif (!CustomersAuthLock::get('key_rotation', 5)) {
          // one rotation at a time
          $messageStack->add_session(ERROR_KEY_LOCK, 'error');
        } else {
          $version = true;
          if ($action == 'key_new_version') {
            $version = CustomersAuthCrypto::add_key_version();
            if ($version === false) {
              $messageStack->add_session(ERROR_KEY_ADD, 'error');
            } else {
              $messageStack->add_session(sprintf(SUCCESS_KEY_ADDED, (int)$version), 'success');
            }
          }
          if ($version !== false) {
            $done = 0;
            $failed = 0;
            customers_auth_reencrypt_all($done, $failed);
            if ($failed > 0) {
              $messageStack->add_session(sprintf(ERROR_REENCRYPT_FAILED, $failed, $done), 'error');
            } else {
              $messageStack->add_session(sprintf(SUCCESS_REENCRYPTED, $done), 'success');
            }
          }
          CustomersAuthLock::release();
        }
        xtc_redirect(xtc_href_link(FILENAME_CUSTOMERS_AUTH, 'set=data'));
        break;

      case 'key_replace':
        if (!isset($_POST['confirm_key_replace']) || $_POST['confirm_key_replace'] !== '1') {
          $messageStack->add(ERROR_KEY_REPLACE_CONFIRM, 'error');
          $set = 'data';
          break;
        }
        // the same lock as the key rotation
        if (!CustomersAuthLock::get('key_rotation', 5)) {
          $messageStack->add_session(ERROR_KEY_LOCK, 'error');
          xtc_redirect(xtc_href_link(FILENAME_CUSTOMERS_AUTH, 'set=data'));
        }
        // checked again under the lock: only a lost key from the key file may be replaced
        $replace = CustomersAuthCrypto::replace_lost_key();
        CustomersAuthLock::release();
        if ($replace['status'] == 'ok') {
          trigger_error('customers_auth: lost key replaced by admin '.(int)$_SESSION['customer_id'].', '.(int)$replace['discarded'].' TOTP setups discarded, recovery codes of accounts without passkey deleted', E_USER_WARNING);
          $messageStack->add_session(sprintf(SUCCESS_KEY_REPLACED, (int)$replace['discarded']), 'success');
        } elseif ($replace['status'] == 'failed') {
          trigger_error('customers_auth: lost key not replaced by admin '.(int)$_SESSION['customer_id'].', '.(int)$replace['discarded'].' TOTP setups discarded, recovery codes not deleted or key file not written', E_USER_WARNING);
          $messageStack->add_session(sprintf(ERROR_KEY_REPLACE_FAILED, (int)$replace['discarded']), 'error');
        } else {
          $reasons = array('not_lost' => ERROR_KEY_REPLACE_NOT_LOST, 'constant' => ERROR_KEY_REPLACE_CONSTANT, 'not_writable' => ERROR_KEY_REPLACE_NOT_WRITABLE);
          $messageStack->add_session(isset($reasons[$replace['status']]) ? $reasons[$replace['status']] : ERROR_KEY_REPLACE_NOT_LOST, 'error');
        }
        xtc_redirect(xtc_href_link(FILENAME_CUSTOMERS_AUTH, 'set=data'));
        break;
    }
  }

  // one row of a settings table
  function customers_auth_row($label, $control, $info = '') {
    return '<tr class="dataTableRow">
              <td class="dataTableContent" style="width:260px;vertical-align:top;"><b>'.$label.'</b></td>
              <td class="dataTableContent" style="vertical-align:top;">'.$control.'</td>
              <td class="dataTableContent" style="vertical-align:top;">'.$info.'</td>
            </tr>';
  }

  function customers_auth_check_row($state, $label, $text) {
    $icons = array('ok' => array('tick.gif', TEXT_STATE_OK), 'warn' => array('warning.gif', TEXT_STATE_WARN), 'error' => array('cross.gif', TEXT_STATE_ERROR), 'info' => array('', ''));
    $icon = ($icons[$state][0] != '') ? xtc_image(DIR_WS_ICONS.$icons[$state][0], $icons[$state][1]) : '';
    return '<tr class="dataTableRow">
              <td class="dataTableContent" style="width:260px;vertical-align:top;"><b>'.$label.'</b></td>
              <td class="dataTableContent" style="width:30px;vertical-align:top;">'.$icon.'</td>
              <td class="dataTableContent" style="vertical-align:top;">'.$text.'</td>
            </tr>';
  }

  // the methods and limits of one block as a form
  function customers_auth_block_form($admin) {
    $prefix = ($admin ? 'ADMIN_' : '');
    $form = ($admin ? 'save_admins' : 'save_customers');
    $html = xtc_draw_form('customers_auth_settings', FILENAME_CUSTOMERS_AUTH, 'set='.($admin ? 'admins' : 'customers').'&action='.$form);
    $html .= '<p class="main">'.($admin ? TEXT_ADMINS_INFO : TEXT_CUSTOMERS_INFO).'</p>';
    $html .= '<table class="tableBoxCenter collapse">';
    $html .= '<tr class="dataTableHeadingRow">
                <td class="dataTableHeadingContent">'.TABLE_HEADING_SETTING.'</td>
                <td class="dataTableHeadingContent">'.TABLE_HEADING_VALUE.'</td>
                <td class="dataTableHeadingContent">'.TABLE_HEADING_INFO.'</td>
              </tr>';

    $methods = array(
      'PASSWORD' => array(TEXT_METHOD_PASSWORD, TEXT_METHOD_PASSWORD_INFO),
      'TOTP' => array(TEXT_METHOD_TOTP, TEXT_METHOD_TOTP_INFO),
      'PASSKEY' => array(TEXT_METHOD_PASSKEY, TEXT_METHOD_PASSKEY_INFO),
      'EMAIL_LINK' => array(TEXT_METHOD_EMAIL_LINK, TEXT_METHOD_EMAIL_LINK_INFO),
      'EMAIL_CODE' => array(TEXT_METHOD_EMAIL_CODE, TEXT_METHOD_EMAIL_CODE_INFO),
    );
    foreach ($methods as $name => $texts) {
      $html .= customers_auth_row(
        $texts[0],
        '<label>'.xtc_draw_checkbox_field('auth['.$prefix.$name.']', 'true', (customers_auth_form_value($prefix, $name) === 'true')).' '.TEXT_ENABLED.'</label>',
        $texts[1]
      );
    }

    $html .= customers_auth_row(
      TEXT_LABEL_STRONG_REQUIRED,
      '<label>'.xtc_draw_checkbox_field('auth['.$prefix.'STRONG_REQUIRED]', 'true', (customers_auth_form_value($prefix, 'STRONG_REQUIRED') === 'true')).' '.TEXT_ENABLED.'</label>',
      ($admin ? TEXT_STRONG_REQUIRED_ADMINS_INFO : TEXT_STRONG_REQUIRED_CUSTOMERS_INFO)
    );

    if (!$admin) {
      // by number like CustomersAuthPolicy::duty(), so a stored 02 stays checked and a save keeps its duty
      $selected = array();
      foreach (explode(',', customers_auth_form_value('', 'STRONG_GROUPS')) as $group) {
        $selected[(int)trim($group)] = true;
      }
      $groups = '';
      foreach (xtc_get_customers_statuses() as $status) {
        if ((int)$status['id'] == 0) {
          continue;
        }
        $groups .= '<label>'.xtc_draw_checkbox_field('auth[STRONG_GROUPS][]', (int)$status['id'], isset($selected[(int)$status['id']])).' '.customers_auth_h($status['text'], false).'</label><br />';
      }
      $html .= customers_auth_row(TEXT_LABEL_STRONG_GROUPS, $groups, TEXT_STRONG_GROUPS_INFO);
    }

    if ($admin) {
      $html .= customers_auth_row(
        TEXT_LABEL_ADMIN_LOCK,
        xtc_draw_input_field('auth[ADMIN_LOCK]', customers_auth_form_value('', 'ADMIN_LOCK'), 'size="4" maxlength="2"', false, 'text', false).' '.TEXT_UNIT_MINUTES,
        sprintf(TEXT_ADMIN_LOCK_INFO, customers_auth_admin_session_life())
      );
    }

    $html .= '</table>';
    if ($admin && !customers_auth_manage_admins()) {
      $html .= '<p class="main">'.TEXT_ADMINS_RIGHT.'</p>';
    } else {
      $html .= '<p class="main txta-r"><input type="submit" class="button" onclick="this.blur();" value="'.BUTTON_SAVE.'" /></p>';
    }
    $html .= '</form>';
    return $html;
  }

  require(DIR_WS_INCLUDES.'head.php');
?>
</head>
<body>
<?php require(DIR_WS_INCLUDES.'header.php'); ?>
<table class="tableBody">
  <tr>
    <?php
    if (USE_ADMIN_TOP_MENU == 'false') {
      echo '<td class="columnLeft2">'.PHP_EOL;
      require_once(DIR_WS_INCLUDES.'column_left.php');
      echo '</td>'.PHP_EOL;
    }
    ?>
    <td class="boxCenter">
      <div class="pageHeadingImage"><?php echo xtc_image(DIR_WS_ICONS.'heading/icon_customers.png'); ?></div>
      <div class="pageHeading pdg2 flt-l"><?php echo HEADING_TITLE; ?><br />
        <div class="main pdg2 flt-l"><?php echo HEADING_SUBTITLE; ?></div>
      </div>
      <div class="clear"></div>
<?php
  // the switch stands above the tabs, so every tab shows it
  $status_on = customers_auth_flag('STATUS');
  if (customers_auth_manage_admins()) {
    $status_control = customers_auth_post_button('set='.$set.'&action='.($status_on ? 'status_off' : 'status_on'), $status_on ? BUTTON_SWITCH_OFF : BUTTON_SWITCH_ON);
  } else {
    $status_control = TEXT_STATUS_RIGHT;
  }
  echo '<table class="tableBoxCenter collapse" style="margin:10px 0 20px 0;">
          <tr class="dataTableHeadingRow"><td class="dataTableHeadingContent" colspan="3">'.TABLE_HEADING_STATUS.'</td></tr>
          <tr class="dataTableRow">
            <td class="dataTableContent" style="width:20px;vertical-align:top;">'.xtc_image(DIR_WS_ICONS.($status_on ? 'tick.gif' : 'cross.gif'), $status_on ? TEXT_STATUS_SHORT_ON : TEXT_STATUS_SHORT_OFF).'</td>
            <td class="dataTableContent" style="vertical-align:top;">'.($status_on ? TEXT_STATUS_ON : TEXT_STATUS_OFF).'</td>
            <td class="dataTableContent txta-r" style="width:30%;vertical-align:top;">'.$status_control.'</td>
          </tr>
        </table>';

  // same submenu tabs the module overview uses
  $tabs = array('customers' => TAB_CUSTOMERS, 'admins' => TAB_ADMINS, 'check' => TAB_CHECK, 'data' => TAB_DATA);
  $tab_links = array();
  foreach ($tabs as $key => $label) {
    $tab_links[] = '<a class="submenutab'.(($key == $set) ? ' activ' : '').'" href="'.xtc_href_link(FILENAME_CUSTOMERS_AUTH, 'set='.$key).'">'.$label.'</a>';
  }
  echo '<div class="submenu cf">'.implode(' ', $tab_links).'</div>';
  echo '<div class="clear"></div>';
?>
      <table class="tableCenter">
        <tr>
          <td class="boxCenterLeft">
<?php
  switch ($set) {

    case 'customers':
      echo customers_auth_block_form(false);
      break;

    case 'admins':
      echo customers_auth_block_form(true);
      break;

    case 'check':
      echo '<table class="tableBoxCenter collapse">';
      echo '<tr class="dataTableHeadingRow">
              <td class="dataTableHeadingContent">'.TABLE_HEADING_CHECK.'</td>
              <td class="dataTableHeadingContent"></td>
              <td class="dataTableHeadingContent">'.TABLE_HEADING_RESULT.'</td>
            </tr>';

      // status of the customer sign-in
      if (customers_auth_flag('STATUS')) {
        echo customers_auth_check_row('ok', TEXT_CHECK_MODULE, TEXT_MODULE_ON);
      } else {
        echo customers_auth_check_row('warn', TEXT_CHECK_MODULE, TEXT_MODULE_OFF);
      }

      // https
      if (customers_auth_https()) {
        echo customers_auth_check_row('ok', TEXT_CHECK_HTTPS, TEXT_HTTPS_OK);
      } else {
        echo customers_auth_check_row('error', TEXT_CHECK_HTTPS, TEXT_HTTPS_MISSING);
      }

      // passkeys at the address of the shop
      $passkey_reasons = customers_auth_passkey_reasons();
      if (count($passkey_reasons) == 0) {
        echo customers_auth_check_row('ok', TEXT_CHECK_PASSKEY, sprintf(TEXT_PASSKEY_OK, customers_auth_h(CustomersAuthPasskey::rp_id())));
      } else {
        echo customers_auth_check_row('warn', TEXT_CHECK_PASSKEY, sprintf(TEXT_PASSKEY_UNAVAILABLE, customers_auth_h(defined('HTTPS_SERVER') ? HTTPS_SERVER : '')).'<br />'.implode('<br />', $passkey_reasons));
      }

      // openssl and sodium
      if (extension_loaded('openssl')) {
        echo customers_auth_check_row('ok', TEXT_CHECK_OPENSSL, TEXT_EXTENSION_LOADED);
      } else {
        echo customers_auth_check_row('error', TEXT_CHECK_OPENSSL, TEXT_OPENSSL_MISSING);
      }
      echo customers_auth_check_row('info', TEXT_CHECK_SODIUM, extension_loaded('sodium') ? TEXT_EXTENSION_LOADED : TEXT_SODIUM_MISSING);

      // key
      $key_status = CustomersAuthCrypto::key_status();
      if (CustomersAuthCrypto::key_lost()) {
        echo customers_auth_check_row('error', TEXT_CHECK_KEY, TEXT_KEY_LOST);
      } elseif ($key_status['source'] == 'none' || (int)$key_status['version'] < 1) {
        echo customers_auth_check_row('error', TEXT_CHECK_KEY, TEXT_KEY_NONE.(($key_status['error'] != '') ? ' '.customers_auth_h($key_status['error']) : ''));
      } elseif ($key_status['error'] != '') {
        echo customers_auth_check_row('error', TEXT_CHECK_KEY, customers_auth_h($key_status['error']));
      } else {
        echo customers_auth_check_row('ok', TEXT_CHECK_KEY, sprintf(($key_status['source'] == 'constant') ? TEXT_KEY_CONSTANT : TEXT_KEY_FILE, (int)$key_status['version']));
      }

      // password values
      $password_values = array(
        'ENTRY_PASSWORD_MIN_LENGTH' => 15,
        'POLICY_MIN_LOWER_CHARS' => 0,
        'POLICY_MIN_UPPER_CHARS' => 0,
        'POLICY_MIN_NUMERIC_CHARS' => 0,
        'POLICY_MIN_SPECIAL_CHARS' => 0,
      );
      $deviations = array();
      foreach ($password_values as $key => $target) {
        $current = defined($key) ? (int)constant($key) : -1;
        $deviates = ($key == 'ENTRY_PASSWORD_MIN_LENGTH') ? ($current < $target) : ($current != $target);
        if ($deviates) {
          $deviations[] = customers_auth_h($key).': '.(($current < 0) ? '-' : $current).' ('.(($key == 'ENTRY_PASSWORD_MIN_LENGTH') ? '&ge; ' : '').$target.')';
        }
      }
      if (count($deviations) == 0) {
        echo customers_auth_check_row('ok', TEXT_CHECK_PASSWORD, TEXT_PASSWORD_OK);
      } else {
        echo customers_auth_check_row('warn', TEXT_CHECK_PASSWORD, TEXT_PASSWORD_DEVIATION.'<br />'.implode('<br />', $deviations));
      }

      // pepper
      if (defined('PASSWORD_HMAC') && PASSWORD_HMAC !== '') {
        echo customers_auth_check_row('info', TEXT_CHECK_PASSWORD_HMAC, TEXT_PASSWORD_HMAC_SET);
      } else {
        echo customers_auth_check_row('info', TEXT_CHECK_PASSWORD_HMAC, TEXT_PASSWORD_HMAC_EMPTY);
      }

      // email verification
      $verify = defined('ACCOUNT_EMAIL_VERIFY') ? (string)ACCOUNT_EMAIL_VERIFY : 'false';
      echo customers_auth_check_row(($verify == 'false') ? 'warn' : 'ok', TEXT_CHECK_EMAIL_VERIFY, sprintf(TEXT_EMAIL_VERIFY, customers_auth_h($verify)));

      // email change
      $enabled = (defined('ACCOUNT_EMAIL_CHANGE_VERIFY') && ACCOUNT_EMAIL_CHANGE_VERIFY === 'true');
      echo customers_auth_check_row(
        $enabled ? 'ok' : 'warn',
        TEXT_CHECK_EMAIL_CHANGE_VERIFY,
        $enabled ? TEXT_SETTING_ON : TEXT_SETTING_OFF
      );
      echo '</table>';
      echo '<p class="main">'.TEXT_CHECK_INFO.'</p>';
      break;

    case 'data':
      // accounts per method and block
      $metrics = array(
        array(TEXT_DATA_ACCOUNTS, 'none', ''),
        array(TEXT_DATA_PASSWORD, 'left', 'COALESCE(a.password_removed, 0) = 0'),
        array(TEXT_DATA_TOTP, 'inner', 'a.totp_time IS NOT NULL'),
        array(TEXT_DATA_PASSKEY, 'none', customers_auth_passkey_sql()),
        array(TEXT_DATA_EMAIL_LINK, 'left', 'COALESCE(a.email_link_off, 0) = 0'),
        array(TEXT_DATA_EMAIL_CODE, 'left', 'COALESCE(a.email_code_off, 0) = 0'),
      );
      // every table with its texts in a block of its own, so the parts stand apart
      echo '<style>.customers_auth_section { margin:0 0 30px 0; padding:0 0 20px 0; border-bottom:1px solid #ddd; } .customers_auth_section:last-child { border-bottom:0; } .customers_auth_section p.main { margin:10px 0 0 0; }</style>';
      echo '<div class="customers_auth_section">';
      echo '<table class="tableBoxCenter collapse">';
      echo '<tr class="dataTableHeadingRow">
              <td class="dataTableHeadingContent">'.TABLE_HEADING_METHOD.'</td>
              <td class="dataTableHeadingContent txta-r">'.TEXT_BLOCK_CUSTOMERS.'</td>
              <td class="dataTableHeadingContent txta-r">'.TEXT_BLOCK_ADMINS.'</td>
            </tr>';
      foreach ($metrics as $metric) {
        echo '<tr class="dataTableRow">
                <td class="dataTableContent">'.$metric[0].'</td>
                <td class="dataTableContent txta-r">'.customers_auth_count(false, $metric[1], $metric[2]).'</td>
                <td class="dataTableContent txta-r">'.customers_auth_count(true, $metric[1], $metric[2]).'</td>
              </tr>';
      }
      echo '<tr class="dataTableRow">
              <td class="dataTableContent">'.TEXT_DATA_PASSKEYS_TOTAL.'</td>
              <td class="dataTableContent txta-r">'.customers_auth_count_passkeys(false).'</td>
              <td class="dataTableContent txta-r">'.customers_auth_count_passkeys(true).'</td>
            </tr>';
      echo '</table>';
      echo '<p class="main">'.TEXT_DATA_INFO.'</p>';
      echo '</div>';

      // accounts that lose access or protection without the customer sign-in
      $dependent = array(
        array(TEXT_DEPENDENT_PASSWORD_REMOVED, 'a.password_removed = 1'),
        array(TEXT_DEPENDENT_TOTP, 'a.totp_time IS NOT NULL'),
        array(TEXT_DEPENDENT_RECOVERY, 'a.state = 1'),
        array(TEXT_DEPENDENT_PASSKEY, 'a.password_removed = 1 AND '.customers_auth_passkey_sql()),
        array(TEXT_DEPENDENT_STRONG_PASSKEY, customers_auth_strong_passkey_sql()),
        array(TEXT_DEPENDENT_ALL, 'a.password_removed = 1 OR a.totp_time IS NOT NULL OR a.state = 1 OR '.customers_auth_strong_passkey_sql()),
      );
      echo '<div class="customers_auth_section">';
      echo '<table class="tableBoxCenter collapse">';
      echo '<tr class="dataTableHeadingRow">
              <td class="dataTableHeadingContent">'.TABLE_HEADING_DEPENDENT.'</td>
              <td class="dataTableHeadingContent txta-r">'.TEXT_BLOCK_CUSTOMERS.'</td>
              <td class="dataTableHeadingContent txta-r">'.TEXT_BLOCK_ADMINS.'</td>
            </tr>';
      foreach ($dependent as $entry) {
        echo '<tr class="dataTableRow">
                <td class="dataTableContent">'.$entry[0].'</td>
                <td class="dataTableContent txta-r">'.customers_auth_count(false, 'inner', $entry[1]).'</td>
                <td class="dataTableContent txta-r">'.customers_auth_count(true, 'inner', $entry[1]).'</td>
              </tr>';
      }
      echo '</table>';
      echo '<p class="main">'.TEXT_DEPENDENT_INFO.'</p>';
      echo '</div>';

      // key
      $key_replace = '';
      echo '<div class="customers_auth_section">';
      echo '<table class="tableBoxCenter collapse">';
      echo '<tr class="dataTableHeadingRow"><td class="dataTableHeadingContent" colspan="2">'.TABLE_HEADING_KEY.'</td></tr>';
      $key_status = CustomersAuthCrypto::key_status();
      $sources = array('constant' => TEXT_KEY_SOURCE_CONSTANT, 'file' => TEXT_KEY_SOURCE_FILE, 'none' => TEXT_KEY_SOURCE_NONE);
      $outdated = ((int)$key_status['version'] > 0) ? customers_auth_secrets_outdated($key_status['version']) : 0;
      echo '<tr class="dataTableRow"><td class="dataTableContent">'.TEXT_KEY_SOURCE.'</td><td class="dataTableContent">'.(isset($sources[$key_status['source']]) ? $sources[$key_status['source']] : customers_auth_h($key_status['source'])).'</td></tr>';
      echo '<tr class="dataTableRow"><td class="dataTableContent">'.TEXT_KEY_VERSION.'</td><td class="dataTableContent">'.(int)$key_status['version'].' ('.customers_auth_h(implode(', ', array_map('intval', (array)$key_status['versions']))).')</td></tr>';
      echo '<tr class="dataTableRow"><td class="dataTableContent">'.TEXT_KEY_OUTDATED.'</td><td class="dataTableContent">'.$outdated.'</td></tr>';
      if ($key_status['error'] != '') {
        echo '<tr class="dataTableRow"><td class="dataTableContent">'.TEXT_KEY_ERROR.'</td><td class="dataTableContent">'.customers_auth_h($key_status['error']).'</td></tr>';
      }
      $key_buttons = '';
      $key_right = customers_auth_manage_admins();
      if (!$key_right) {
        $key_buttons = TEXT_KEY_RIGHT;
      } elseif (CustomersAuthCrypto::available()) {
        if ($key_status['source'] == 'file') {
          $key_buttons .= customers_auth_post_button('set=data&action=key_new_version', BUTTON_KEY_NEW_VERSION).' ';
        }
        if ($outdated > 0) {
          $key_buttons .= customers_auth_post_button('set=data&action=key_reencrypt', BUTTON_KEY_REENCRYPT);
        }
      }
      // the replacement is offered only for a lost key
      if (CustomersAuthCrypto::key_lost()) {
        echo '<tr class="dataTableRow"><td class="dataTableContent" colspan="2"><b>'.TEXT_KEY_LOST.'</b></td></tr>';
        $replace_blocked = CustomersAuthCrypto::replace_blocked();
        if ($replace_blocked == 'constant') {
          echo '<tr class="dataTableRow"><td class="dataTableContent" colspan="2">'.TEXT_KEY_REPLACE_CONSTANT.'</td></tr>';
        } elseif ($replace_blocked == 'not_writable') {
          echo '<tr class="dataTableRow"><td class="dataTableContent" colspan="2">'.TEXT_KEY_REPLACE_NOT_WRITABLE.'</td></tr>';
        } elseif ($replace_blocked == '' && $key_right) {
          $key_replace = xtc_draw_form('customers_auth_key_replace', FILENAME_CUSTOMERS_AUTH, 'set=data&action=key_replace')
                         .'<p class="main">'.TEXT_KEY_REPLACE_INFO.'</p>'
                         .'<p class="main"><label>'.xtc_draw_checkbox_field('confirm_key_replace', '1', false).' '.TEXT_KEY_REPLACE_CONFIRM.'</label></p>'
                         .'<p class="main txta-r"><input type="submit" class="button" onclick="this.blur();" value="'.BUTTON_KEY_REPLACE.'" /></p>'
                         .'</form>';
        }
      } elseif ($key_status['source'] == 'none') {
        // a new shop, or the repeat after a replacement that failed
        echo '<tr class="dataTableRow"><td class="dataTableContent" colspan="2">'.TEXT_KEY_CREATE_INFO.($key_right ? '<br /><br />'.customers_auth_post_button('set=data&action=key_create', BUTTON_KEY_CREATE) : '').'</td></tr>';
      }
      echo '<tr class="dataTableRow"><td class="dataTableContent" colspan="2">'.(($key_status['source'] == 'constant') ? TEXT_KEY_CONSTANT_INFO : TEXT_KEY_FILE_INFO).'<br /><br />'.$key_buttons.'</td></tr>';
      echo '</table>';
      if ($key_replace != '') {
        echo $key_replace;
      }
      echo '</div>';

      // retention of the support log
      $log_query = xtc_db_query("SELECT COUNT(*) AS total FROM ".TABLE_CUSTOMERS_AUTH_SUPPORT_LOG);
      $log_row = xtc_db_fetch_array($log_query);
      $log_count = (int)$log_row['total'];
      echo '<div class="customers_auth_section">';
      echo xtc_draw_form('customers_auth_data', FILENAME_CUSTOMERS_AUTH, 'set=data&action=save_data');
      echo '<table class="tableBoxCenter collapse">';
      echo '<tr class="dataTableHeadingRow"><td class="dataTableHeadingContent" colspan="3">'.TABLE_HEADING_RETENTION.'</td></tr>';
      echo customers_auth_row(
        TEXT_LABEL_LOG_MONTHS,
        xtc_draw_input_field('auth[LOG_MONTHS]', customers_auth_form_value('', 'LOG_MONTHS'), 'size="4" maxlength="3"', false, 'text', false).' '.TEXT_UNIT_MONTHS,
        sprintf(TEXT_LOG_MONTHS_INFO, $log_count)
      );
      echo '</table>';
      echo '<p class="main txta-r"><input type="submit" class="button" onclick="this.blur();" value="'.BUTTON_SAVE.'" /></p>';
      echo '</form>';
      echo '</div>';
      break;
  }
?>
          </td>
        </tr>
      </table>

    </td>
  </tr>
</table>
<?php require(DIR_WS_INCLUDES.'footer.php'); ?>
<br />
</body>
</html>
<?php require(DIR_WS_INCLUDES.'application_bottom.php'); ?>
