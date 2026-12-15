<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   (c) 2012 by www.rpa-com.de
   
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/
   
defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

$value_limits['SESSION_LIFE_ADMIN'] = array('min' => 1440, 'max' => 14400);
$value_limits['SESSION_LIFE_CUSTOMERS'] = array('min' => 1440, 'max' => 14400);
$value_limits['WHOS_ONLINE_TIME_LAST_CLICK'] = array('min' => 900, 'max' => 43200);
$value_limits['MODULE_CAPTCHA_LOGIN_NUM'] = array('min' => 0, 'max' => 10);

$value_limits['MAX_DISPLAY_SPECIAL_PRODUCTS'] = array('min' => 1);
$value_limits['MAX_DISPLAY_SEARCH_RESULTS'] = array('min' => 1);
$value_limits['MAX_DISPLAY_ADVANCED_SEARCH_RESULTS'] = array('min' => 1);
$value_limits['MAX_DISPLAY_SEARCH_AC_RESULTS'] = array('min' => 1, 'max' => 20);
$value_limits['MAX_DISPLAY_PRODUCTS_NEW'] = array('min' => 1);
$value_limits['MAX_DISPLAY_PAGE_LINKS'] = array('min' => 1);
$value_limits['MAX_DISPLAY_NEW_PRODUCTS'] = array('min' => 0);
$value_limits['MAX_DISPLAY_PRODUCTS_STARTPAGE'] = array('min' => 0);

$value_limits['DELETE_GUEST_ACCOUNT_DAYS'] = array('min' => 1);

// customer groups for accounts, the admin status 0 is none
$value_limits['DEFAULT_CUSTOMERS_STATUS_ID_GUEST'] = array('min' => 1);
$value_limits['DEFAULT_CUSTOMERS_STATUS_ID'] = array('min' => 1);
$value_limits['DEFAULT_CUSTOMERS_VAT_STATUS_ID'] = array('min' => 1);
$value_limits['DEFAULT_CUSTOMERS_VAT_STATUS_ID_LOCAL'] = array('min' => 1);

$value_limits['STORE_DB_SLOW_QUERY_TIME'] = array('min' => 0);
$value_limits['STORE_PAGE_PARSE_TIME_THRESHOLD'] = array('min' => 0);
$value_limits['SECURITY_CODE_LENGTH'] = array('min' => 0);

$value_limits['REVIEW_TEXT_MIN_LENGTH'] = array('min' => 0);

$value_limits['NEW_SIGNUP_GIFT_VOUCHER_AMOUNT'] = array('min' => 0);
$value_limits['MODULE_NEWSLETTER_VOUCHER_AMOUNT'] = array('min' => 0);

$value_limits['MAX_DISPLAY_ALSO_PURCHASED_ORDERS'] = array('min' => 1);
$value_limits['MAX_DISPLAY_BESTSELLERS_DAYS'] = array('min' => 0);

$value_limits['SEARCH_MIN_LENGTH'] = array('min' => 1);
$value_limits['SEARCH_AC_MIN_LENGTH'] = array('min' => 1);

$value_limits['SHIPPING_BOX_WEIGHT'] = array('min' => 0);

$value_limits['META_MIN_KEYWORD_LENGTH'] = array('min' => 0);
$value_limits['META_MAX_KEYWORD_LENGTH'] = array('min' => 0);
$value_limits['META_DESCRIPTION_LENGTH'] = array('min' => 0);
$value_limits['META_KEYWORDS_NUMBER'] = array('min' => 0);

$value_limits['ENTRY_STATE_MIN_LENGTH'] = array('min' => 0, 'max' => 0);

$value_limits['ENTRY_PASSWORD_MIN_LENGTH'] = array(
  'min' => 1,
  'max' => (defined('ENTRY_PASSWORD_MAX_LENGTH') ? (int)ENTRY_PASSWORD_MAX_LENGTH : 72),
);
$value_limits['ENTRY_PASSWORD_MAX_LENGTH'] = array(
  'min' => max(8, (defined('ENTRY_PASSWORD_MIN_LENGTH') ? (int)ENTRY_PASSWORD_MIN_LENGTH : 8)),
  'max' => (defined('PASSWORD_HMAC') && PASSWORD_HMAC !== '' ? 4096 : 72),
);
