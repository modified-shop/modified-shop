<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // Runs in the admin right after the session start. The file manager and the database
  // backup leave application_top.php before its end hook, this point covers them too.
  if (!defined('RUN_MODE_ADMIN') || !defined('DIR_FS_ADMIN')) {
    return;
  }

  require_once(DIR_FS_INC.'admin_gate_settings.inc.php');
  // the module page shows whether the prompt really runs
  admin_gate_hook(true);
  $admin_gate = admin_gate_settings();

  if ($admin_gate['installed'] === false
      || ($admin_gate['valid'] === true && $admin_gate['active'] === false)
      || !isset($_SESSION['customer_id'])
      || ($admin_gate['valid'] === true && admin_gate_released($admin_gate))
      )
  {
    unset($admin_gate);
    return;
  }

  // read from the database: the session gets the status of a fresh login only later in this request;
  // every column, customers_password_time exists from 2.0.6.0 on
  $admin_gate_query = xtc_db_query("SELECT *
                                      FROM ".TABLE_CUSTOMERS."
                                     WHERE customers_id = '".(int)$_SESSION['customer_id']."'");
  // a failed query locks below, it must not pass the admin
  $admin_gate_customer = (($admin_gate_query !== false) ? xtc_db_fetch_array($admin_gate_query) : array('customers_status' => '0'));
  if (!is_array($admin_gate_customer)
      || (string)$admin_gate_customer['customers_status'] !== '0'
      // a login revoked by a new password, write_customers_status.php ends it later in this request;
      // it must not count failed attempts against the account
      || (array_key_exists('customers_password_time', $admin_gate_customer) && (isset($_SESSION['customer_time']) ? $_SESSION['customer_time'] : null) != $admin_gate_customer['customers_password_time'])
      )
  {
    // not an admin, the shop handles the request as before
    unset($admin_gate, $admin_gate_query, $admin_gate_customer);
    return;
  }

  // admin/backup_restore.php boots without this hook and only asks for this token, an
  // unreleased session must not keep a restore it opened before
  unset($_SESSION['SECName'], $_SESSION['SECToken']);

  // settings the prompt cannot work with lock the admin until they are fixed via FTP
  $admin_gate_ready = ($admin_gate_query !== false && $admin_gate['valid'] === true && $admin_gate['usable'] === true);

  require_once(DIR_FS_INC.'admin_gate_attempts.inc.php');
  $admin_gate_error = false;
  $admin_gate_name = '';
  $admin_gate_user = false;
  $admin_gate_wait = ($admin_gate_ready ? admin_gate_attempts($_SESSION['customer_id'], 'check') : 0);
  if ($admin_gate_ready && $admin_gate_wait == 0 && isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // read raw: the input filter has changed $_POST already, a password may contain "&"
    parse_str((string)file_get_contents('php://input'), $admin_gate_post);
    if (isset($admin_gate_post['admin_gate_password']) && is_string($admin_gate_post['admin_gate_password'])) {
      require_once(DIR_FS_INC.'admin_gate_password.inc.php');
      $admin_gate_token = ((isset($admin_gate_post['admin_gate_token']) && is_string($admin_gate_post['admin_gate_token'])) ? $admin_gate_post['admin_gate_token'] : '');
      $admin_gate_name = ((isset($admin_gate_post['admin_gate_user']) && is_string($admin_gate_post['admin_gate_user'])) ? strtolower(trim($admin_gate_post['admin_gate_user'])) : '');
      if (hash_equals($admin_gate['token'], $admin_gate_token)) {
        $admin_gate_wait = admin_gate_attempts($_SESSION['customer_id'], 'count');
        if ($admin_gate_wait == 0) {
          $admin_gate_password = admin_gate_password($admin_gate_post['admin_gate_password']);
          $admin_gate_user = ((admin_gate_user_name($admin_gate_name) && isset($admin_gate['users'][$admin_gate_name]) && admin_gate_allows($admin_gate['users'][$admin_gate_name], $_SESSION['customer_id'])) ? $admin_gate['users'][$admin_gate_name] : false);
          if ($admin_gate_user === false) {
            // an unknown name or a user of other accounts takes as long as a wrong password and gets the same answer
            password_hash($admin_gate_password, PASSWORD_BCRYPT, array('cost' => admin_gate_cost()));
          }
        }
        if ($admin_gate_wait == 0 && $admin_gate_user !== false && password_verify($admin_gate_password, $admin_gate_user['hash'])) {
          admin_gate_attempts($_SESSION['customer_id'], 'reset');
          // a weak bcrypt hash from htpasswd is written anew while the password is known, a file without the header gets it and keeps its hash
          if (admin_gate_needs_rehash($admin_gate_user['hash']) || $admin_gate_user['header'] === false) {
            $admin_gate_hash = (admin_gate_needs_rehash($admin_gate_user['hash']) ? password_hash($admin_gate_password, PASSWORD_BCRYPT, array('cost' => admin_gate_cost())) : $admin_gate_user['hash']);
            // under the lock of the module and only while the file still holds the checked hash: a user deleted
            // or changed meanwhile stays as the admin left it; a busy lock leaves it to the next login
            $admin_gate_lock = admin_gate_lock(false);
            if ($admin_gate_lock !== false) {
              $admin_gate_now = admin_gate_user($admin_gate_name);
              if (is_string($admin_gate_hash) && $admin_gate_now['valid'] === true && hash_equals($admin_gate_now['hash'], $admin_gate_user['hash'])
                  && admin_gate_user_write($admin_gate_name, $admin_gate_hash))
              {
                $admin_gate_user['hash'] = $admin_gate_hash;
              }
              admin_gate_unlock($admin_gate_lock);
            }
          }
          $_SESSION['admin_gate'] = admin_gate_release($admin_gate_name, $admin_gate_user['hash'], $admin_gate['release']);
          session_write_close();
          // a single leading slash keeps the redirect on this host
          header('Location: /'.ltrim((string)$_SERVER['REQUEST_URI'], '/'), true, 303);
          exit;
        }
      }
      if ($admin_gate_wait == 0) {
        sleep(1);
        // the attempt that reaches the limit locks at once
        $admin_gate_wait = admin_gate_attempts($_SESSION['customer_id'], 'check');
      }
      $admin_gate_error = true;
    }
  }

  // a counter the server cannot keep lets no password through, like settings the prompt cannot work with
  if ($admin_gate_wait < 0) {
    $admin_gate_ready = false;
  }

  if ($admin_gate_wait > 0) {
    // a locked account keeps no session: a session taken over ends here, a new one needs the shop login
    if (function_exists('xtc_session_destroy')) {
      xtc_session_destroy();
    } else {
      session_destroy();
    }
  }

  $admin_gate_languages = (defined('DIR_FS_LANGUAGES') ? DIR_FS_LANGUAGES : DIR_FS_CATALOG.'lang/');
  $admin_gate_language = ((isset($_SESSION['language']) && is_string($_SESSION['language'])) ? basename($_SESSION['language']) : '');
  include_once($admin_gate_languages.$admin_gate_language.'/modules/system/admin_gate.php');

  http_response_code($admin_gate_ready ? (($admin_gate_wait > 0) ? 429 : 401) : 503);
  header('Content-Type: text/html; charset=utf-8');
  header('Cache-Control: no-store');
  header('X-Robots-Tag: noindex, nofollow');
  ?>
<!DOCTYPE html>
<html lang="<?php echo ((isset($_SESSION['language_code']) && preg_match('/^[a-z]{2}$/', $_SESSION['language_code'])) ? $_SESSION['language_code'] : 'en'); ?>">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo MODULE_ADMIN_GATE_TEXT_PROMPT_TITLE; ?></title>
    <style>
      /* the look of login_admin.php */
      * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
      }
      body {
        font: 14px/22px sans-serif, Tahoma;
        background: #fff;
        color: #333;
      }
      #layout_login {
        margin: 50px auto;
        padding: 15px;
        background: #fff;
        border: 1px solid #e1e1e1;
        box-shadow: 0 0 15px #ccc;
        max-width: 400px;
      }
      h1 {
        font-size: 16px;
        line-height: 20px;
        font-weight: 800;
        color: #444;
        margin: 0 0 15px;
        padding: 0 0 5px;
        border-bottom: 1px solid #e1e1e1;
        text-transform: uppercase;
      }
      .field_item_1 {
        padding: 5px 0;
      }
      .field_text {
        display: block;
        font-size: 11px;
        line-height: 15px;
        font-weight: 600;
        padding: 0 1px 2px;
        color: #555;
      }
      .field_item_1:focus-within .field_text {
        color: #333;
      }
      input[type=text], input[type=password] {
        width: 100%;
        height: 44px;
        padding: 11px;
        font: 14px/20px sans-serif, Tahoma;
        color: #555;
        background: #f2f2f2;
        border: 1px solid #d9d9d9;
        border-radius: 4px;
        -webkit-appearance: none;
        appearance: none;
        transition: all 0.3s ease-in-out;
      }
      input[type=text]:hover, input[type=password]:hover {
        border-color: #999;
      }
      input[type=text]:focus, input[type=password]:focus {
        background: #fff;
        border-color: #999;
        color: #333;
        outline: 0 none;
      }
      .buttons {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 10px;
      }
      .login, .cancel {
        padding: 10px 25px;
        font: 800 12px/18px sans-serif, Tahoma;
        text-transform: uppercase;
        text-decoration: none;
        text-align: center;
        border: 1px solid #333;
        border-radius: 4px;
        cursor: pointer;
      }
      .login {
        color: #fff;
        background: #333;
      }
      .cancel {
        color: #333;
        background: #fff;
      }
      .login:hover, .cancel:hover {
        opacity: 0.8;
      }
      .errormessage {
        font-size: 12px;
        line-height: 18px;
        color: #e32828;
        background: #fff3f3;
        padding: 10px;
        margin-bottom: 10px;
      }
    </style>
  </head>
  <body>
    <div id="layout_login">
      <h1><?php echo MODULE_ADMIN_GATE_TEXT_PROMPT_TITLE; ?></h1>
      <?php if ($admin_gate_ready && $admin_gate_wait > 0) { ?>
        <div class="errormessage"><p class="err"><?php echo sprintf(MODULE_ADMIN_GATE_TEXT_PROMPT_BLOCKED, max(1, ceil($admin_gate_wait / 60))); ?></p></div>
        <div class="buttons"><a class="cancel" href="<?php echo htmlspecialchars(HTTP_SERVER . DIR_WS_CATALOG, ENT_QUOTES, 'UTF-8'); ?>"><?php echo MODULE_ADMIN_GATE_TEXT_PROMPT_CANCEL; ?></a></div>
      <?php } elseif ($admin_gate_ready) { ?>
        <?php if ($admin_gate_error === true) { ?>
          <div class="errormessage"><p class="err"><?php echo MODULE_ADMIN_GATE_TEXT_PROMPT_ERROR; ?></p></div>
        <?php } ?>
        <form method="post" action="">
          <input type="hidden" name="admin_gate_token" value="<?php echo htmlspecialchars($admin_gate['token'], ENT_QUOTES, 'UTF-8'); ?>">
          <div class="field_item_1"><label><span class="field_text"><?php echo MODULE_ADMIN_GATE_TEXT_PROMPT_USER; ?></span><input type="text" name="admin_gate_user" value="<?php echo (admin_gate_user_name($admin_gate_name) ? $admin_gate_name : ''); ?>" autocomplete="username" autocapitalize="none" spellcheck="false" required<?php echo (admin_gate_user_name($admin_gate_name) ? '' : ' autofocus'); ?>></label></div>
          <div class="field_item_1"><label><span class="field_text"><?php echo MODULE_ADMIN_GATE_TEXT_PROMPT_PASSWORD; ?></span><input type="password" name="admin_gate_password" autocomplete="current-password" required<?php echo (admin_gate_user_name($admin_gate_name) ? ' autofocus' : ''); ?>></label></div>
          <div class="buttons"><a class="cancel" href="<?php echo htmlspecialchars(HTTP_SERVER . DIR_WS_CATALOG, ENT_QUOTES, 'UTF-8'); ?>"><?php echo MODULE_ADMIN_GATE_TEXT_PROMPT_CANCEL; ?></a><button type="submit" class="login"><?php echo MODULE_ADMIN_GATE_TEXT_PROMPT_SUBMIT; ?></button></div>
        </form>
      <?php } else { ?>
        <?php if ($admin_gate_query === false) { ?>
          <div class="errormessage"><p class="err"><?php echo MODULE_ADMIN_GATE_TEXT_ERROR_DATABASE; ?></p></div>
        <?php } elseif ($admin_gate_wait < 0) { ?>
          <div class="errormessage"><p class="err"><?php echo sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_ATTEMPTS, htmlspecialchars(str_replace(DIR_FS_CATALOG, '', admin_gate_attempts_file()), ENT_QUOTES, 'UTF-8')); ?></p></div>
        <?php } elseif ($admin_gate['data_read'] === false || ($admin_gate['valid'] === true && $admin_gate['users_read'] === false)) { ?>
          <div class="errormessage"><p class="err"><?php echo sprintf(MODULE_ADMIN_GATE_TEXT_ERROR_ACCESS, htmlspecialchars(str_replace(DIR_FS_CATALOG, '', (($admin_gate['data_read'] === false) ? dirname(admin_gate_file()).'/' : admin_gate_users_dir())), ENT_QUOTES, 'UTF-8')); ?></p></div>
        <?php } elseif ($admin_gate['valid'] === true) { ?>
          <div class="errormessage"><p class="err"><?php echo sprintf(MODULE_ADMIN_GATE_TEXT_PROMPT_NO_USER, htmlspecialchars(str_replace(DIR_FS_CATALOG, '', admin_gate_users_dir()), ENT_QUOTES, 'UTF-8')); ?></p></div>
        <?php } else { ?>
          <div class="errormessage"><p class="err"><?php echo sprintf(MODULE_ADMIN_GATE_TEXT_PROMPT_LOCKED, htmlspecialchars(str_replace(DIR_FS_CATALOG, '', admin_gate_file()), ENT_QUOTES, 'UTF-8')); ?></p></div>
        <?php } ?>
        <div class="buttons"><a class="cancel" href="<?php echo htmlspecialchars(HTTP_SERVER . DIR_WS_CATALOG, ENT_QUOTES, 'UTF-8'); ?>"><?php echo MODULE_ADMIN_GATE_TEXT_PROMPT_CANCEL; ?></a></div>
      <?php } ?>
    </div>
  </body>
</html>
<?php
  exit;
