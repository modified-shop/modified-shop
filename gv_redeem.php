<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project (earlier name of osCommerce)
   (c) 2002-2003 osCommerce (gv_redeem.php,v 1.3.2.1 2003/04/18); www.oscommerce.com
   (c) 2006 XT-Commerce
   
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

require ('includes/application_top.php');

if (ACTIVATE_GIFT_SYSTEM != 'true') {
  xtc_redirect(FILENAME_DEFAULT);
}

// if the customer is not logged on, redirect them to the login page
if (!isset($_SESSION['customer_id'])) {
  xtc_redirect(xtc_href_link(FILENAME_LOGIN, '', 'SSL'));
}

// smarty
$smarty = new Smarty();

// check for a voucher number in the url
if (isset($_GET['gv_no'])) {
	$error = true;
	$gv_query = xtc_db_query("SELECT c.coupon_id, 
	                                 c.coupon_amount 
	                            FROM ".TABLE_COUPONS." c
	                            JOIN ".TABLE_COUPON_EMAIL_TRACK." et 
	                                 ON c.coupon_id = et.coupon_id
	                           WHERE coupon_code = '".xtc_db_input($_GET['gv_no'])."'
	                             AND c.coupon_type = 'G'");
	if (xtc_db_num_rows($gv_query) > 0) {
		$coupon = xtc_db_fetch_array($gv_query);
		$redeem_query = xtc_db_query("SELECT coupon_id 
		                                FROM ".TABLE_COUPON_REDEEM_TRACK." 
		                               WHERE coupon_id = '".$coupon['coupon_id']."'
		                                 AND redeem_date <> '0000-00-00 00:00:00'");
		if (xtc_db_num_rows($redeem_query) == 0) {
			// check for required session variables
			$_SESSION['gv_id'] = $coupon['coupon_id'];
			$error = false;
		} else {
			$error = true;
		}
	}
} else {
	xtc_redirect(FILENAME_DEFAULT);
}

// a guest account is deleted after the order or at logoff, its credit would be lost
if ($error === false && (!isset($_SESSION['account_type']) || $_SESSION['account_type'] != '0')) {
	$error = true;
	$smarty->assign('error_message', GUEST_REDEEM_NOT_ALLOWED);
	unset($_SESSION['gv_id']);
}

if ($error === false) {
	// only the request that switches the code off redeems it, in the same statement as the credit and the receipt
	require_once (DIR_FS_INC.'xtc_gv_redeem_code.inc.php');
	$gv_redeemed = xtc_gv_redeem_code($_SESSION['customer_id'], $_SESSION['gv_id'], (isset($_SESSION['tracking']['ip']) ? $_SESSION['tracking']['ip'] : ''));
	if ($gv_redeemed !== true) {
		$error = true;
		if ($gv_redeemed === null) {
			// nothing was booked, the code can be redeemed later
			$smarty->assign('error_message', (defined('ERROR_GV_SEND_BOOKING') ? ERROR_GV_SEND_BOOKING : 'The voucher could not be booked. Please try again later.'));
		}
	}
	unset($_SESSION['gv_id']);
}

// build breadcrumb
$breadcrumb->add(NAVBAR_GV_REDEEM);

// include header
require (DIR_WS_INCLUDES . 'header.php');

// include boxes
$display_mode = 'gv';
require (DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/source/boxes.php');

// if we get here then either the url gv_no was not set or it was invalid
// so output a message.
// the amount exists only for a found voucher, the templates show it only on success
if ($error === false && isset($coupon['coupon_amount'])) {
  $smarty->assign('coupon_amount', $xtPrice->xtcFormat($coupon['coupon_amount'], true, 0, true));
}
$smarty->assign('error', $error);
$smarty->assign('LINK_DEFAULT', '<a href="'.xtc_href_link(FILENAME_DEFAULT).'">'.xtc_image_button('button_continue.gif', IMAGE_BUTTON_CONTINUE).'</a>');
$smarty->assign('language', $_SESSION['language']);

$smarty->caching = 0;
$main_content = $smarty->fetch(CURRENT_TEMPLATE.'/module/gv_redeem.html');

$smarty->assign('language', $_SESSION['language']);
$smarty->assign('main_content', $main_content);
$smarty->caching = 0;
if (!defined('RM'))
	$smarty->load_filter('output', 'note');
$smarty->display(CURRENT_TEMPLATE.'/index.html');
include ('includes/application_bottom.php');