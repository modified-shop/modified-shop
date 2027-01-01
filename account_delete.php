<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   XT-Commerce - community made shopping
   http://www.xt-commerce.com

   Copyright (c) 2003 XT-Commerce
   -----------------------------------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommerce(account_password.php,v 1.1 2003/05/19); www.oscommerce.com
   (c) 2003 nextcommerce (account_password.php,v 1.14 2003/08/17); www.nextcommerce.org

   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

include ('includes/application_top.php');

// include needed functions
require_once (DIR_FS_INC.'xtc_validate_password.inc.php');
require_once (DIR_FS_INC.'secure_form.inc.php');
require_once (DIR_FS_INC.'clear_checkout_session.inc.php');
require_once (DIR_FS_INC.'xtc_remove_customer.inc.php');
require_once (DIR_WS_CLASSES.'class.newsletter.php');

// the deletion redirects to this page, so the sql conditions are built with the guest group
$success = false;
if (isset($_SESSION['account_deleted'])) {
  unset($_SESSION['account_deleted']);
  $success = true;
}

if (!isset($_SESSION['customer_id']) && $success === false) { 
  xtc_redirect(xtc_href_link(FILENAME_LOGIN, '', 'SSL'));
} elseif (isset($_SESSION['customer_id']) 
          && $_SESSION['account_type'] == '1'
          && GUEST_ACCOUNT_EDIT != 'true'
          )
{ 
  xtc_redirect(xtc_href_link(FILENAME_DEFAULT, '', 'SSL'));
}

// clear session
clear_checkout_session();

if (isset($_SESSION['customer_id']) && $_SESSION['customer_id'] == 1) {
  xtc_redirect(xtc_href_link(FILENAME_DEFAULT),'NONSSL');
}

// create smarty elements
$smarty = new Smarty();

if (isset ($_POST['action']) && ($_POST['action'] == 'process')) {
  $password = ((isset($_POST['password']) && is_string($_POST['password'])) ? xtc_db_prepare_input($_POST['password']) : '');
  $check_customer_query = xtc_db_query("SELECT customers_password
                                          FROM ".TABLE_CUSTOMERS."
                                         WHERE customers_id = '".(int) $_SESSION['customer_id']."'");
  $check_customer = xtc_db_fetch_array($check_customer_query);

  $token_valid = check_secure_form($_POST);
  // an empty field is no attempt
  $password_check = (($token_valid !== false && $password != '') ? CustomersAuthSession::check_password($_SESSION['customer_id'], $password, $check_customer['customers_password']) : 'password');

  if ($token_valid === false) {
    $messageStack->add('account_delete', ENTRY_TOKEN_ERROR);
  } elseif ($password_check !== 'ok') {
    $messageStack->add('account_delete', (($password_check === 'blocked') ? CUSTOMERS_AUTH_ACCOUNT_ERROR_PASSWORD_BLOCKED : TEXT_LOGIN_ERROR));
  } else {
    // the subscription is a consent of its own, it ends only on request
    // first, so a failing newsletter service keeps cart and wishlist
    $newsletter_removed = true;
    if (isset($_POST['newsletter_unsubscribe']) && $_POST['newsletter_unsubscribe'] == '1') {
      $newsletter = new newsletter();
      $newsletter_removed = $newsletter->RemoveCustomer($_SESSION['customer_id']);
    }

    if ($newsletter_removed === true) {
      $_SESSION['cart']->reset(true);
      
      if (defined('MODULE_WISHLIST_SYSTEM_STATUS') && MODULE_WISHLIST_SYSTEM_STATUS == 'true') {
        $_SESSION['wishlist']->reset(true);
      }
    }

    if ($newsletter_removed === true
        && xtc_remove_customer($_SESSION['customer_id']) === true
        )
    {
      // no destroy, the redirect needs the session and its id for the flag below
      xtc_session_reset();
    
      $_SESSION['account_deleted'] = true;
      xtc_redirect(xtc_href_link(FILENAME_ACCOUNT_DELETE, '', 'SSL'));
    }
    $messageStack->add('account_delete', ERROR_ACCOUNT_DELETE_FAILED);
  }
}

// build breadcrumb
$breadcrumb->add(NAVBAR_TITLE_1_ACCOUNT_DELETE, xtc_href_link(FILENAME_ACCOUNT, '', 'SSL'));
$breadcrumb->add(NAVBAR_TITLE_2_ACCOUNT_DELETE, xtc_href_link(FILENAME_ACCOUNT_DELETE, '', 'SSL'));

// include header
require (DIR_WS_INCLUDES.'header.php');

// include boxes
$display_mode = 'account';
require (DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/source/boxes.php');

if ($messageStack->size('account_delete') > 0) {
  $smarty->assign('error_message', $messageStack->output('account_delete'));
}

$smarty->assign('FORM_ACTION', xtc_draw_form('account_delete', xtc_href_link(FILENAME_ACCOUNT_DELETE, '', 'SSL'), 'post').xtc_draw_hidden_field('action', 'process').secure_form('account_delete'));

$smarty->assign('INPUT_PASSWORD', xtc_draw_password_field('password', '', 'autocomplete="current-password"'));

if (isset($_SESSION['customer_id'])) {
  $newsletter_addresses = newsletter::CustomerAddresses($_SESSION['customer_id']);
  if (is_array($newsletter_addresses) && count($newsletter_addresses) > 0) {
    $smarty->assign('CHECKBOX_NEWSLETTER_UNSUBSCRIBE', xtc_draw_checkbox_field('newsletter_unsubscribe', '1', (isset($_POST['newsletter_unsubscribe']) && $_POST['newsletter_unsubscribe'] == '1'), 'id="newsletter_unsubscribe"'));
  }
}

$smarty->assign('BUTTON_BACK', '<a href="'.xtc_href_link(FILENAME_ACCOUNT, '', 'SSL').'">'.xtc_image_button('button_back.gif', IMAGE_BUTTON_BACK).'</a>');
$smarty->assign('BUTTON_SUBMIT', xtc_image_submit('button_continue.gif', IMAGE_BUTTON_CONTINUE));
$smarty->assign('BUTTON_SUBMIT_DELETE', xtc_image_submit('button_save.gif', IMAGE_BUTTON_DELETE));
$smarty->assign('FORM_END', '</form>');
if ($success === true) {
  $smarty->assign('BUTTON_CONTINUE', '<a href="'.xtc_href_link(FILENAME_DEFAULT, '', 'NONSSL').'">'.xtc_image_button('button_continue.gif', IMAGE_BUTTON_CONTINUE).'</a>');
}
$smarty->assign('language', $_SESSION['language']);

$smarty->caching = 0;
$main_content = $smarty->fetch(CURRENT_TEMPLATE.'/module/account_delete.html');

$smarty->assign('main_content', $main_content);
if (!defined('RM'))
  $smarty->load_filter('output', 'note');
$smarty->display(CURRENT_TEMPLATE.'/index.html');
include ('includes/application_bottom.php');