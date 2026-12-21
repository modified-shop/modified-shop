<?php
  /* --------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   --------------------------------------------------------------
   Released under the GNU General Public License
   --------------------------------------------------------------*/

  // the core checks the right customers_auth_support (admin_access column = page name) in application_top
  require('includes/application_top.php');
  require_once(DIR_FS_INC.'xtc_datetime_short.inc.php');

  $action = (isset($_GET['action']) && is_string($_GET['action'])) ? $_GET['action'] : '';

  // in the charset of the shop, a fixed UTF-8 returns an empty string for ISO-8859-15 text
  function customers_auth_support_h($string) {
    return htmlspecialchars((string)$string, ENT_QUOTES, get_default_encoding(''));
  }

  function customers_auth_support_time($time) {
    return xtc_datetime_short(date('Y-m-d H:i:s', (int)$time));
  }

  function customers_auth_support_length($text) {
    return (function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text));
  }

  // regular account by ID or e-mail address, 0 if there is none; a read error throws
  function customers_auth_support_find($search) {
    $search = trim((string)$search);
    if ($search === '' || strlen($search) > 255) {
      return 0;
    }
    $where = (ctype_digit($search)
              ? "customers_id = '".(int)$search."'"
              : "customers_email_address = '".xtc_db_input($search)."'");
    $query = xtc_db_query("SELECT customers_id
                             FROM ".TABLE_CUSTOMERS."
                            WHERE ".$where."
                              AND account_type = '0'
                            LIMIT 1");
    // no row gives null, a failed read false
    $row = xtc_db_fetch_array($query);
    if ($row === false) {
      throw new RuntimeException('customers_auth: the search for an account failed');
    }
    return (is_array($row) ? (int)$row['customers_id'] : 0);
  }

  // the name of a staff member for the log
  function customers_auth_support_admin_name($admin_id) {
    static $names = array();
    $admin_id = (int)$admin_id;
    if ($admin_id < 1) {
      return TEXT_ADMIN_SYSTEM;
    }
    if (!isset($names[$admin_id])) {
      $query = xtc_db_query("SELECT customers_firstname, customers_lastname
                               FROM ".TABLE_CUSTOMERS."
                              WHERE customers_id = '".$admin_id."'");
      $row = xtc_db_fetch_array($query);
      $names[$admin_id] = (is_array($row) ? trim($row['customers_firstname'].' '.$row['customers_lastname']).' ' : '').'(ID '.$admin_id.')';
    }
    return $names[$admin_id];
  }

  function customers_auth_support_row($label, $content) {
    return '<tr class="dataTableRow">
              <td class="dataTableContent" style="width:260px;vertical-align:top;"><b>'.$label.'</b></td>
              <td class="dataTableContent" style="vertical-align:top;">'.$content.'</td>
            </tr>';
  }

  // the text of an error of release() and resend(); $locked is the state read afterwards: true, false or null (unknown)
  function customers_auth_support_message($error, $action, $locked) {
    switch ($error) {
      case 'reason':
        return sprintf(ERROR_REASON, CustomersAuthSupport::REASON_MIN);
      case 'confirm':
        return ERROR_CONFIRM;
      case 'denied':
        return ERROR_DENIED;
      case 'customer':
        return ERROR_CUSTOMER;
      case 'lock':
        return ERROR_BUSY;
      case 'method':
        return ERROR_METHOD;
      case 'mail_texts':
        return ERROR_MAIL_TEXTS;
      case 'mail_off':
        return ERROR_MAIL_OFF;
      case 'log':
        return ERROR_LOG;
      case 'harden':
        return ERROR_HARDEN;
      case 'session':
        return ERROR_SESSION;
      case 'mail':
        return ERROR_SUPPORT_MAIL;
      case 'store':
        return ERROR_STORE;
      case 'state':
        if ($action == 'release') {
          return ($locked === true ? ERROR_STATE_LOCKED : ($locked === false ? ERROR_STATE_WRITE : ERROR_EXCEPTION));
        }
        return ($locked === false ? ERROR_STATE_OPEN : ERROR_EXCEPTION);
      default:
        // exception: it can come before the lock
        return ($locked === true ? ERROR_EXCEPTION_LOCKED : ($locked === false ? ERROR_EXCEPTION_OPEN : ERROR_EXCEPTION));
    }
  }

  $ca_mail_on = (defined('SEND_EMAILS') && SEND_EMAILS == 'true');
  // the link of a release opens login_auth.php, which works only while the customer sign-in is on
  $ca_auth_on = CustomersAuthSession::active();
  $ca_admin_id = (isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : 0);
  // the reason is a TEXT column; the form and the check stay far below it
  $ca_reason_max = 2000;
  $ca_reason = '';
  $ca_customers_id = 0;

  // every change is a POST; the core checks the CSRF token of the form
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($action, array('release', 'resend'), true)) {
    $ca_customers_id = (isset($_POST['customers_id']) && is_string($_POST['customers_id'])) ? (int)$_POST['customers_id'] : 0;
    $ca_reason = (isset($_POST['reason']) && is_string($_POST['reason'])) ? $_POST['reason'] : '';
    $ca_confirmed = (isset($_POST['confirm_address']) && $_POST['confirm_address'] === '1');

    $ca_error = '';
    $ca_customer = false;
    if (!$ca_auth_on) {
      $ca_error = 'auth_off';
    } elseif (customers_auth_support_length($ca_reason) > $ca_reason_max) {
      $ca_error = 'reason_long';
    } elseif ($action == 'release' && !$ca_confirmed) {
      $ca_error = 'confirm';
    } else {
      try {
        $ca_customer = CustomersAuthPolicy::customer($ca_customers_id);
        $ca_done = ($action == 'release'
                    ? CustomersAuthSupport::release($ca_customers_id, $ca_admin_id, $ca_reason)
                    : CustomersAuthSupport::resend($ca_customers_id, $ca_admin_id, $ca_reason)
                    );
        $ca_error = ($ca_done ? '' : CustomersAuthSupport::last_error());
      } catch (RuntimeException $e) {
        // nothing ran: the customer could not be read
        $ca_error = 'read';
      }
    }

    if ($ca_error == '') {
      $messageStack->add_session(sprintf(($action == 'release' ? SUCCESS_RELEASED : SUCCESS_RESENT), customers_auth_support_h($ca_customer['customers_email_address'])), 'success');
      xtc_redirect(xtc_href_link(FILENAME_CUSTOMERS_AUTH_SUPPORT, 'cID='.$ca_customers_id));
    }

    if ($ca_error == 'auth_off') {
      $ca_message = ERROR_AUTH_OFF;
    } elseif ($ca_error == 'reason_long') {
      $ca_message = sprintf(ERROR_REASON_LONG, $ca_reason_max);
    } elseif ($ca_error == 'read') {
      $ca_message = ERROR_READ;
    } else {
      // these can leave the account locked or changed: read its state for the text, the page shows it after the redirect
      $ca_changed = in_array($ca_error, array('state', 'harden', 'session', 'mail', 'store', 'exception'), true);
      $ca_locked_now = null;
      if ($ca_changed) {
        try {
          $ca_account = CustomersAuthAccount::get($ca_customers_id);
          $ca_locked_now = !empty($ca_account['state']);
        } catch (RuntimeException $e) {
          $ca_locked_now = null;
        }
      }
      $ca_message = customers_auth_support_message($ca_error, $action, $ca_locked_now);
      if ($ca_changed) {
        $messageStack->add_session($ca_message, 'error');
        xtc_redirect(xtc_href_link(FILENAME_CUSTOMERS_AUTH_SUPPORT, 'cID='.$ca_customers_id));
      }
    }
    // nothing changed: the form stays with the typed reason
    $messageStack->add($ca_message, 'error');
  }

  // the account to show: after a refused POST, by ID from the link, or by the search
  $ca_search = (isset($_GET['search']) && is_string($_GET['search'])) ? trim($_GET['search']) : '';
  if ($ca_customers_id < 1 && isset($_GET['cID']) && is_string($_GET['cID'])) {
    $ca_customers_id = (int)$_GET['cID'];
  }

  // everything the page shows is read here, the message stack is rendered by the header
  $ca_found = true;
  $ca_view = false;
  $ca_entries = false;
  try {
    if ($ca_customers_id < 1 && $ca_search !== '') {
      $ca_customers_id = customers_auth_support_find($ca_search);
    }
    if ($ca_customers_id > 0) {
      $ca_customer = CustomersAuthPolicy::customer($ca_customers_id);
      if (is_array($ca_customer) && (string)$ca_customer['account_type'] === '0') {
        $ca_account = CustomersAuthAccount::get($ca_customers_id);
        $ca_locked = !empty($ca_account['state']);
        $ca_passkeys = CustomersAuthPasskey::count_all($ca_customers_id);
        $ca_codes = CustomersAuthRecovery::left($ca_customers_id);

        $ca_group_query = xtc_db_query("SELECT customers_status_name
                                          FROM ".TABLE_CUSTOMERS_STATUS."
                                         WHERE customers_status_id = '".(int)$ca_customer['customers_status']."'
                                           AND language_id = '".(int)$_SESSION['languages_id']."'");
        $ca_group = xtc_db_fetch_array($ca_group_query);

        $ca_link_query = xtc_db_query("SELECT token_hash, expires
                                         FROM ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                                        WHERE customers_id = '".$ca_customers_id."'
                                          AND request_type = '".CustomersAuthSupport::TYPE_LINK."'");
        // no row gives null, a failed read false
        $ca_link = xtc_db_fetch_array($ca_link_query);
        if ($ca_link === false) {
          throw new RuntimeException('customers_auth: the support link of the account '.$ca_customers_id.' could not be read');
        }
        $ca_link_expires = (is_array($ca_link) ? CustomersAuthTime::unix($ca_link['expires']) : 0);
        $ca_link_ok = (is_array($ca_link) && $ca_link['token_hash'] !== '' && $ca_link_expires >= time());

        $ca_is_admin = CustomersAuthPolicy::is_admin($ca_customer);
        $ca_view = true;
      } else {
        $ca_found = false;
      }
    } elseif ($ca_search !== '') {
      $ca_found = false;
    }
  } catch (RuntimeException $e) {
    $ca_view = false;
    $messageStack->add(ERROR_READ, 'error');
  }

  // a history that cannot be read must not look short
  if ($ca_view) {
    try {
      $ca_entries = CustomersAuthSupport::entries($ca_customers_id, 50);
    } catch (RuntimeException $e) {
      $ca_entries = false;
      $messageStack->add(ERROR_LOG_READ, 'error');
    }
  }

  if (!$ca_found) {
    $messageStack->add(TEXT_NOT_FOUND, 'warning');
  }
  if (!$ca_auth_on) {
    $messageStack->add(WARNING_AUTH_OFF, 'warning');
  } elseif (!$ca_mail_on) {
    $messageStack->add(WARNING_MAIL_OFF, 'warning');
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
      <table class="tableCenter">
        <tr>
          <td class="boxCenterLeft">
<?php
  // search
  echo xtc_draw_form('customers_auth_support_search', FILENAME_CUSTOMERS_AUTH_SUPPORT, '', 'get');
  echo '<table class="tableBoxCenter collapse">';
  echo '<tr class="dataTableHeadingRow"><td class="dataTableHeadingContent" colspan="2">'.TABLE_HEADING_SEARCH.'</td></tr>';
  echo customers_auth_support_row(TEXT_SEARCH_LABEL,
    '<input type="text" name="search" value="'.customers_auth_support_h($ca_search).'" size="40" maxlength="255" /> '
    .'<input type="submit" class="button" onclick="this.blur();" value="'.customers_auth_support_h(BUTTON_SUPPORT_SEARCH).'" />'
    .'<br /><span class="main">'.TEXT_SEARCH_INFO.'</span>');
  echo customers_auth_support_row(TABLE_HEADING_PROCESS,
    TEXT_PROCESS_INFO
    .'<details class="customers_auth_process" style="margin:6px 0 0 0;"><summary style="cursor:pointer;"><b>'.TEXT_PROCESS_SHOW.'</b></summary>'
    .'<div style="max-width:800px;">'.decode_utf8(CustomersAuthSupport::process_html(isset($_SESSION['language_code']) ? $_SESSION['language_code'] : '')).'</div>'
    .'</details>');
  echo '</table>';
  echo '</form>';

  if ($ca_view) {
    $ca_name = trim($ca_customer['customers_firstname'].' '.$ca_customer['customers_lastname']);

    // account
    echo '<table class="tableBoxCenter collapse">';
    echo '<tr class="dataTableHeadingRow"><td class="dataTableHeadingContent" colspan="2">'.TABLE_HEADING_ACCOUNT.'</td></tr>';
    echo customers_auth_support_row(TEXT_LABEL_CUSTOMER, customers_auth_support_h($ca_name).' (ID '.(int)$ca_customers_id.')'.($ca_is_admin ? ' &ndash; <b>'.TEXT_ADMIN_ACCOUNT.'</b>' : ''));
    echo customers_auth_support_row(TEXT_LABEL_EMAIL, customers_auth_support_h($ca_customer['customers_email_address']));
    echo customers_auth_support_row(TEXT_LABEL_GROUP, customers_auth_support_h(is_array($ca_group) ? $ca_group['customers_status_name'] : $ca_customer['customers_status']));
    echo customers_auth_support_row(TEXT_LABEL_STATE, $ca_locked ? '<b>'.TEXT_STATE_LOCKED.'</b>' : TEXT_STATE_OPEN);
    echo customers_auth_support_row(TEXT_LABEL_PASSWORD, !empty($ca_account['password_removed']) ? TEXT_PASSWORD_REMOVED : TEXT_PASSWORD_SET);
    echo customers_auth_support_row(TEXT_LABEL_PASSKEYS, (int)$ca_passkeys);
    echo customers_auth_support_row(TEXT_LABEL_TOTP, CustomersAuthAccount::has_totp($ca_account) ? TEXT_YES : TEXT_NO);
    echo customers_auth_support_row(TEXT_LABEL_CODES, (int)$ca_codes);
    if ($ca_locked) {
      echo customers_auth_support_row(TEXT_LABEL_LINK, $ca_link_ok ? sprintf(TEXT_LINK_VALID, customers_auth_support_time($ca_link_expires)) : TEXT_LINK_NONE);
    }
    echo '</table>';

    // release or new link
    $ca_denied = '';
    if (!CustomersAuthSupport::can_release($ca_admin_id, $ca_customer)) {
      $ca_denied = ((int)$ca_customers_id === 1 ? TEXT_DENIED_MAIN : ($ca_is_admin ? TEXT_DENIED_ADMIN : TEXT_DENIED_GENERIC));
    }

    echo '<table class="tableBoxCenter collapse">';
    echo '<tr class="dataTableHeadingRow"><td class="dataTableHeadingContent" colspan="2">'.TABLE_HEADING_RELEASE.'</td></tr>';
    if ($ca_denied !== '') {
      echo customers_auth_support_row(TABLE_HEADING_RELEASE, $ca_denied);
    } elseif (!$ca_auth_on) {
      echo customers_auth_support_row(TABLE_HEADING_RELEASE, WARNING_AUTH_OFF);
    } elseif (!$ca_mail_on) {
      echo customers_auth_support_row(TABLE_HEADING_RELEASE, WARNING_MAIL_OFF);
    } else {
      echo '<tr><td colspan="2">';
      echo xtc_draw_form('customers_auth_support_action', FILENAME_CUSTOMERS_AUTH_SUPPORT, 'action='.($ca_locked ? 'resend' : 'release'));
      echo xtc_draw_hidden_field('customers_id', $ca_customers_id);
      echo '<table class="collapse" style="width:100%;">';
      echo customers_auth_support_row(TABLE_HEADING_RELEASE, ($ca_locked ? TEXT_RESEND_INFO : TEXT_RELEASE_INFO));
      echo customers_auth_support_row(TEXT_LABEL_TARGET, customers_auth_support_h($ca_customer['customers_email_address']));
      echo customers_auth_support_row(TEXT_LABEL_REASON,
        '<textarea name="reason" cols="70" rows="5" minlength="'.CustomersAuthSupport::REASON_MIN.'" maxlength="'.$ca_reason_max.'" required="required">'.customers_auth_support_h($ca_reason).'</textarea>'
        .'<br /><span class="main">'.sprintf(TEXT_REASON_INFO, CustomersAuthSupport::REASON_MIN, $ca_reason_max).'</span>');
      if (!$ca_locked) {
        echo customers_auth_support_row(TEXT_LABEL_CONFIRM, '<label><input type="checkbox" name="confirm_address" value="1" required="required" /> '.TEXT_CONFIRM_ADDRESS.'</label>');
      }
      echo customers_auth_support_row('', '<input type="submit" class="button" onclick="this.blur();" value="'.customers_auth_support_h($ca_locked ? BUTTON_SUPPORT_RESEND : BUTTON_SUPPORT_RELEASE).'" />');
      echo '</table>';
      echo '</form>';
      echo '</td></tr>';
    }
    echo '</table>';

    // log
    $ca_labels = array(
      'release' => TEXT_ACTION_RELEASE,
      'link_resent' => TEXT_ACTION_LINK_RESENT,
      'completed' => TEXT_ACTION_COMPLETED,
      'expired' => TEXT_ACTION_EXPIRED,
    );
    echo '<table class="tableBoxCenter collapse">';
    echo '<tr class="dataTableHeadingRow">
            <td class="dataTableHeadingContent">'.TABLE_HEADING_TIME.'</td>
            <td class="dataTableHeadingContent">'.TABLE_HEADING_ACTION.'</td>
            <td class="dataTableHeadingContent">'.TABLE_HEADING_ADMIN.'</td>
            <td class="dataTableHeadingContent">'.TABLE_HEADING_REASON.'</td>
            <td class="dataTableHeadingContent">'.TABLE_HEADING_TARGET.'</td>
          </tr>';
    if ($ca_entries === false) {
      echo '<tr class="dataTableRow"><td class="dataTableContent" colspan="5"><b>'.ERROR_LOG_READ.'</b></td></tr>';
    } elseif (count($ca_entries) == 0) {
      echo '<tr class="dataTableRow"><td class="dataTableContent" colspan="5">'.TEXT_LOG_EMPTY.'</td></tr>';
    } else {
      foreach ($ca_entries as $ca_entry) {
        echo '<tr class="dataTableRow">
                <td class="dataTableContent" style="vertical-align:top;">'.customers_auth_support_time($ca_entry['date_added']).'</td>
                <td class="dataTableContent" style="vertical-align:top;">'.(isset($ca_labels[$ca_entry['action']]) ? $ca_labels[$ca_entry['action']] : customers_auth_support_h($ca_entry['action'])).'</td>
                <td class="dataTableContent" style="vertical-align:top;">'.customers_auth_support_h(customers_auth_support_admin_name($ca_entry['admin_id'])).'</td>
                <td class="dataTableContent" style="vertical-align:top;">'.nl2br(customers_auth_support_h($ca_entry['reason'])).'</td>
                <td class="dataTableContent" style="vertical-align:top;">'.customers_auth_support_h($ca_entry['target_email']).'</td>
              </tr>';
      }
      if (count($ca_entries) >= 50) {
        echo '<tr class="dataTableRow"><td class="dataTableContent" colspan="5">'.sprintf(TEXT_LOG_LIMIT, 50).'</td></tr>';
      }
    }
    echo '</table>';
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
