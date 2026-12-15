<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommerce(checkout_success.php,v 1.48 2003/02/17); www.oscommerce.com
   (c) 2003	nextcommerce (checkout_success.php,v 1.14 2003/08/17); www.nextcommerce.org
   (c) 2003 XT-Commerce

   Released under the GNU General Public License
   -----------------------------------------------------------------------------------------
   Third Party contribution:

   Credit Class/Gift Vouchers/Discount Coupons (Version 5.10)
   http://www.oscommerce.com/community/contributions,282
   Copyright (c) Strider | Strider@oscworks.com
   Copyright (c  Nick Stanko of UkiDev.com, nick@ukidev.com
   Copyright (c) Andre ambidex@gmx.net
   Copyright (c) 2001,2002 Ian C Wilson http://www.phesis.org

   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

// the redirect after the return from a payment provider carries the session id: a browser without the cookie
// gets its session for this request. The setting for cookies stays, so the page puts the id into no link or form
define('SESSION_ID_FROM_REQUEST', true);

include ('includes/application_top.php');

if (isset ($_GET['action']) && ($_GET['action'] == 'update')) {
	if ($_POST['account_type'] != 1) {
    xtc_redirect(xtc_href_link(FILENAME_DEFAULT),'NONSSL');
  } else {
    xtc_redirect(xtc_href_link(FILENAME_LOGOFF), 'NONSSL');
  }
}

// if the customer is not logged on, redirect them to the shopping cart page
if (!isset ($_SESSION['customer_id'])) {
  xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART), 'NONSSL');
}

// the order this session completed, without one the newest order of the customer, for a payment
// whose notification completed it in another session
// a checkout stopped at its voucher debit keeps status 0 and no completion date, it is no result to show
$orders_query = xtc_db_query("SELECT orders_id
                                FROM ".TABLE_ORDERS."
                               WHERE customers_id = '".(int)$_SESSION['customer_id']."'
                                 ".((isset($_SESSION['last_order']) && (int)$_SESSION['last_order'] > 0)
                                    ? "AND orders_id = '".(int)$_SESSION['last_order']."'"
                                    : "AND unix_timestamp(date_purchased) > (unix_timestamp(now()) - '".(int)SESSION_LIFE_CUSTOMERS."')")."
                                 AND NOT (orders_status = '0' AND orders_date_finished IS NULL)
                            ORDER BY orders_id DESC
                               LIMIT 1");

// if no order exists for customer redirect them to the shopping cart page
if (xtc_db_num_rows($orders_query) < 1) {
  xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART), 'NONSSL');
}

// include needed classes
require_once(DIR_WS_CLASSES.'order.php');

// create smarty elements
$smarty = new Smarty();

$orders = xtc_db_fetch_array($orders_query);

$order = new order($orders['orders_id']);
$last_order = $orders['orders_id'];

$_SESSION['customer_gid'] = $_SESSION['customer_id'];

// load the selected payment module
require_once (DIR_WS_CLASSES . 'payment.php');
$payment_modules = new payment($order->info['payment_class']);
$smarty->assign('PAYMENT_INFO', $payment_modules->success());

$smarty->assign('FORM_ACTION', xtc_draw_form('order', xtc_href_link(FILENAME_CHECKOUT_SUCCESS, 'action=update', 'SSL')).xtc_draw_hidden_field('account_type', $_SESSION['account_type']));
$smarty->assign('BUTTON_CONTINUE', xtc_image_submit('button_continue.gif', IMAGE_BUTTON_CONTINUE));
$smarty->assign('FORM_END', '</form>');

$popup_params = $main->getPopupParams();
$smarty->assign('BUTTON_PRINT', xtc_image_button('print.gif', TEXT_PRINT, 'style="cursor:pointer" onclick="javascript:window.open(\''.xtc_href_link(FILENAME_PRINT_ORDER, 'oID='.(int)$last_order, 'SSL').'\', \'popup\', \'toolbar=no,location=no,directories=no,status=no,menubar=no,scrollbars=yes,resizable=yes,copyhistory=no,  '.(defined('TPL_POPUP_PRODUCT_PRINT_SIZE') ? TPL_POPUP_PRODUCT_PRINT_SIZE : POPUP_PRINT_ORDER_SIZE).'\')"'));
$smarty->assign('BUTTON_PRINT_LAYER', '<a title="'.TEXT_PRINT.'" target="_blank" class="'.$popup_params['link_class'].'" rel="nofollow" href="'.xtc_href_link(FILENAME_PRINT_ORDER, 'oID='.(int)$last_order.$popup_params['link_parameters'], 'SSL'). '"/>'. xtc_image_button('print.gif', TEXT_PRINT) .'</a>');
// where cookies are required the print view takes no session from the address and would refuse the order.
// A shop that works without cookies has the id in the link, there the button stays
if (isset($session_id_from_request) && $session_id_from_request === true && SESSION_FORCE_COOKIE_USE != 'False') {
  $smarty->assign('BUTTON_PRINT', '');
  $smarty->assign('BUTTON_PRINT_LAYER', '');
}

// GV Code
if (ACTIVATE_GIFT_SYSTEM == 'true' 
    && ((defined('MODULE_ORDER_TOTAL_GV_STATUS') && MODULE_ORDER_TOTAL_GV_STATUS == 'true') 
        || (defined('MODULE_ORDER_TOTAL_COUPON_STATUS') && MODULE_ORDER_TOTAL_COUPON_STATUS == 'true')
        )
    )
{
  $gv_query = xtc_db_query("SELECT amount 
                              FROM ".TABLE_COUPON_GV_CUSTOMER." 
                             WHERE customer_id='".(int)$_SESSION['customer_id']."'");
  if ($gv_result = xtc_db_fetch_array($gv_query)) {
    if ($gv_result['amount'] > 0) {
      $smarty->assign('GV_SEND_LINK', xtc_href_link(FILENAME_GV_SEND));
    }
  }
}

// Downloads
if (DOWNLOAD_ENABLED == 'true') {
	include (DIR_WS_MODULES.'downloads.php');
}

if (isset($_SESSION['NO_SHIPPING']) && $_SESSION['NO_SHIPPING'] === true) {
  $smarty->assign('NO_SHIPPING', $_SESSION['NO_SHIPPING']);
}

//delete Guests from Database
if ($_SESSION['account_type'] == '1') {
  if (DELETE_GUEST_ACCOUNT == 'true') {
    // the database decides: the admin may have converted the account while the guest was logged in
    xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS." WHERE customers_id = '".(int)$_SESSION['customer_id']."' AND account_type = 1", 'db_link', $query_info);
    // the count of this statement, a db_query hook runs its own queries after it
    if (is_array($query_info) && $query_info['affected_rows'] === 1) {
      xtc_db_query("DELETE FROM ".TABLE_ADDRESS_BOOK." WHERE customers_id = '".(int)$_SESSION['customer_id']."'");
      xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_INFO." WHERE customers_info_id = '".(int)$_SESSION['customer_id']."'");
      xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_IP." WHERE customers_id = '".(int)$_SESSION['customer_id']."'");
    }
  } 
  $customer_id = $_SESSION['customer_id'];
  
  xtc_session_reset();
  $_SESSION['customer_gid'] = $customer_id;

  // write customers status guest in session again
  require (DIR_WS_INCLUDES.'write_customers_status.php');
}

// build breadcrumb
$breadcrumb->add(NAVBAR_TITLE_1_CHECKOUT_SUCCESS);
$breadcrumb->add(NAVBAR_TITLE_2_CHECKOUT_SUCCESS);

// include header
require (DIR_WS_INCLUDES . 'header.php');

// include boxes
$display_mode = 'checkout';
require (DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/source/boxes.php');

$smarty->assign('language', $_SESSION['language']);
$main_content = $smarty->fetch(CURRENT_TEMPLATE.'/module/checkout_success.html');
$smarty->assign('main_content', $main_content);

$smarty->caching = 0;
if (!defined('RM'))
  $smarty->load_filter('output', 'note');
$smarty->display(CURRENT_TEMPLATE.'/index.html');
include ('includes/application_bottom.php');