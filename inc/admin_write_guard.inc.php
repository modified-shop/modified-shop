<?php
/* -----------------------------------------------------------------------------------------
   modified eCommerce Shopsoftware
   https://www.modified-shop.org
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

  require_once(DIR_FS_INC.'admin_action_token.inc.php');

  function admin_write_actions() {
    return array(
      'cookie_consent.php' => array('insert_options', 'save_options', 'deleteconfirm_options'),
      'categories.php' => array('setcflag', 'setpflag', 'setsflag', 'insert_category', 'update_category', 'insert_product', 'update_product', 'multi_action_confirm'),
      'module_newsletter.php' => array('save', 'delete', 'send'),
      'newsletter_recipients.php' => array('deleteconfirm', 'remind'),
      'modules.php' => array('save', 'install', 'removeconfirm', 'update', 'backupconfirm', 'restoreconfirm', 'custom'),
      'module_export.php' => array('save', 'install', 'removeconfirm', 'update', 'backupconfirm', 'restoreconfirm', 'custom', 'module_processing_do'),
      'paypal.php' => array('perform'),
      'paypal_module.php' => array('install', 'remove', 'update', 'delete'),
      'paypal_config.php' => array('update', 'status_install'),
      'paypal_banner.php' => array('update'),
      'paypal_profile.php' => array('delete', 'insert', 'update'),
      'paypal_webhook.php' => array('delete', 'insert', 'update'),
      'backup.php' => array('forget', 'deleteconfirm', 'restorelocalnow'),
      'backup_db.php' => array('backupnow', 'readdb'),
      'backup_restore.php' => array('restorenow', 'restoredb', 'convertnow', 'convertdb'),
      'csv_backend.php' => array('upload', 'import', 'export', 'save')
    );
  }

  function admin_write_is_protected($page, $query) {
    $actions = admin_write_actions();
    if (!isset($actions[$page])) {
      return false;
    }
    $action = isset($query['action']) ? $query['action'] : '';
    return in_array($action, $actions[$page], true)
        || ($page === 'cookie_consent.php' && isset($query['saction'])
          && in_array($query['saction'], array('setvaluesflag', 'insert_values', 'save_values', 'deleteconfirm_values'), true))
        || ($page === 'categories.php' && isset($query['function']) && $query['function'] === 'delete')
        || ($page === 'module_newsletter.php' && isset($query['send']) && is_numeric($query['send']));
  }

  function admin_write_token_field() {
    $token = admin_action_token();
    return is_string($token) ? '<input type="hidden" name="admin_write_token" value="'.$token.'">' : '';
  }

  function admin_write_reject() {
    header('HTTP/1.1 403 Forbidden');
    exit(defined('ERROR_ADMIN_ACTION_TOKEN')
      ? ERROR_ADMIN_ACTION_TOKEN
      : 'The form has expired. Reload the page and try again.');
  }

  function admin_write_require_token() {
    if (empty($_SESSION['customer_id'])
        || !isset($_SESSION['customers_status']['customers_status_id'])
        || (string)$_SESSION['customers_status']['customers_status_id'] !== '0'
        || !isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST'
        || !isset($_POST['admin_write_token']) || !is_string($_POST['admin_write_token'])
        || admin_action_token($_POST['admin_write_token']) !== true) {
      admin_write_reject();
    }
  }

  function admin_write_guard($page) {
    if (admin_write_is_protected($page, $_GET)
        || ($page === 'cookie_consent.php' && (
          isset($_POST['MAX_DISPLAY_NUMBER_OF_COOKIE_CATEGORIES'])
          || isset($_POST['MAX_DISPLAY_NUMBER_OF_COOKIE_VALUES'])
        ))
        || ($page === 'categories.php' && (
          isset($_POST['multi_status_on']) || isset($_POST['multi_status_off'])
          || (isset($_GET['action'], $_POST['special']) && $_GET['action'] === 'edit_crossselling')
        ))) {
      admin_write_require_token();
    }
  }

  function admin_write_continue($url) {
    $action = encode_htmlspecialchars(str_replace('&amp;', '&', $url), ENT_QUOTES);
    header('Cache-Control: no-store');
    echo '<!doctype html><html><head><title>Continue</title></head><body>';
    echo '<form method="post" action="'.$action.'">'.admin_write_token_field();
    if (defined('CSRF_TOKEN_SYSTEM') && CSRF_TOKEN_SYSTEM == 'true' && isset($_SESSION['CSRFName'], $_SESSION['CSRFToken'])) {
      echo '<input type="hidden" name="'.htmlspecialchars($_SESSION['CSRFName'], ENT_QUOTES, 'UTF-8').'" value="'
        .htmlspecialchars($_SESSION['CSRFToken'], ENT_QUOTES, 'UTF-8').'">';
    }
    echo '<noscript><button type="submit">'.BUTTON_START.'</button></noscript></form>';
    echo '<script type="text/javascript">document.forms[0].submit();</script></body></html>';
    exit;
  }

  function admin_write_paypal_return($page) {
    $method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '';
    if ($method === 'POST') {
      admin_write_require_token();
      $request = $_POST;
    } elseif ($method === 'GET') {
      $request = $_GET;
    } else {
      admin_write_reject();
    }

    $fields = array('mode', 'merchantIdInPayPal', 'merchantId');
    $values = array();
    foreach ($fields as $field) {
      if (!isset($request[$field]) || !is_string($request[$field]) || $request[$field] === '') {
        admin_write_reject();
      }
      $values[$field] = $request[$field];
    }
    if (!in_array($values['mode'], array('live', 'sandbox'), true)) {
      admin_write_reject();
    }
    if ($method === 'POST') {
      return $values;
    }

    $german = isset($_SESSION['language']) && $_SESSION['language'] === 'german';
    $title = $german ? 'PayPal-Konto best&auml;tigen' : 'Confirm PayPal account';
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    header('X-Frame-Options: DENY');
    echo '<!doctype html><html><head><title>'.$title.'</title></head><body>';
    echo '<h1>'.$title.'</h1>';
    echo xtc_draw_form('paypal_onboarding', $page, 'action=callback', 'post');
    $labels = $german ? array('Umgebung', 'PayPal-Konto-ID', 'PayPal-E-Mail-Adresse')
                      : array('Environment', 'PayPal account ID', 'PayPal email address');
    foreach ($fields as $index => $field) {
      $safe_value = encode_htmlspecialchars($values[$field]);
      echo '<p>'.$labels[$index].' <strong>'.$safe_value.'</strong></p>';
      echo '<input type="hidden" name="'.$field.'" value="'.$safe_value.'">';
    }
    echo '<button type="submit">'.BUTTON_SAVE.'</button> ';
    echo '<a href="'.xtc_href_link($page).'">'.BUTTON_CANCEL.'</a></form></body></html>';
    exit;
  }

  function admin_write_restore_guard($action) {
    admin_write_require_token();
    if (in_array($action, array('restorenow', 'convertnow'), true)) {
      // Verify the live page permission before starting the job. The restore can
      // temporarily remove the access table before a subsequent request.
      $query = xtc_db_query("SELECT `backup` FROM ".TABLE_ADMIN_ACCESS." WHERE customers_id = '".(int)$_SESSION['customer_id']."'");
      $access = xtc_db_fetch_array($query);
      if (!isset($access['backup']) || (string)$access['backup'] !== '1') {
        admin_write_reject();
      }
      return;
    }
    $job = ($action === 'convertdb') ? 'convert' : 'restore';
    if (!in_array($action, array('', 'restoredb', 'convertdb'), true)
        || !isset($_SESSION[$job]['admin_write_owner'])
        || $_SESSION[$job]['admin_write_owner'] !== (int)$_SESSION['customer_id']) {
      admin_write_reject();
    }
  }
