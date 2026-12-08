<?php
// Confirm a sensitive profile change. An actual guest has no account password.
function xtc_account_email_reauth($current_account, $new_email) {
  global $messageStack;

  if ($current_account && isset($current_account['customers_email_address'])
      && ($new_email === $current_account['customers_email_address']
          || (isset($current_account['account_type']) && (string)$current_account['account_type'] === '1')
          )
      )
  {
    return '';
  }

  require_once(DIR_FS_INC.'xtc_validate_password.inc.php');
  $password = isset($_POST['email_change_password']) && is_string($_POST['email_change_password'])
              ? xtc_db_prepare_input($_POST['email_change_password'])
              : '';
  if (!$current_account || $password === '' || !isset($current_account['customers_password'])
      || xtc_validate_password($password, $current_account['customers_password'], false) !== true
      )
  {
    $messageStack->add_session('account_edit', xtc_account_email_reauth_label(), 'error');
    xtc_redirect(xtc_href_link(FILENAME_ACCOUNT_EDIT, '', 'SSL'));
    exit;
  }

  // Keep the confirmed credential bound to the same write as the account version.
  return " AND BINARY customers_password = '".xtc_db_input($current_account['customers_password'])."'";
}


function xtc_account_email_reauth_label() {
  $language = isset($_SESSION['language']) ? $_SESSION['language'] : '';

  return $language === 'german' ? 'Aktuelles Passwort bei Wechsel der E-Mail-Adresse' : 'Current password when changing the email address';
}


function xtc_account_email_reauth_field() {
  if (isset($_SESSION['account_type']) && (string)$_SESSION['account_type'] === '1') {
    return '';
  }

  return '<br /><label for="email_change_password">'.xtc_account_email_reauth_label().'</label>'
         .'<input type="password" id="email_change_password" name="email_change_password" autocomplete="current-password" />';
}
