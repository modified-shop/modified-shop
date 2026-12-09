<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   XT-Commerce - community made shopping
   http://www.xt-commerce.com

   Copyright (c) 2003 XT-Commerce
   -----------------------------------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommerce(gv_queue.php,v 1.2.2.1 2003/04/27); www.oscommerce.com

   Released under the GNU General Public License
   -----------------------------------------------------------------------------------------
   Third Party contributions:

   Credit Class/Gift Vouchers/Discount Coupons (Version 5.10)
   http://www.oscommerce.com/community/contributions,282
   Copyright (c) Strider | Strider@oscworks.com
   Copyright (c  Nick Stanko of UkiDev.com, nick@ukidev.com
   Copyright (c) Andre ambidex@gmx.net
   Copyright (c) 2001,2002 Ian C Wilson http://www.phesis.org

   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/


define('HEADING_TITLE', 'Gift Voucher Release Queue');

define('TABLE_HEADING_CUSTOMERS', 'Customers');
define('TABLE_HEADING_ORDERS_ID', 'Order-No.');
define('TABLE_HEADING_VOUCHER_VALUE', 'Voucher Value');
define('TABLE_HEADING_DATE_PURCHASED', 'Date Purchased');
define('TABLE_HEADING_ACTION', 'Action');

define('TEXT_REDEEM_COUPON_MESSAGE_HEADER', 'You recently purchased a Gift Voucher from our online store.' . "\n"
                                          . 'For security reasons this was not made immediately available to you.' . "\n"
                                          . 'However this amount has now been released. You can now visit our store' . "\n"
                                          . 'and send the value via E-Mail to someone else' . "\n\n");

define('TEXT_REDEEM_COUPON_MESSAGE_AMOUNT', 'The Gift Voucher(s) you purchased are worth %s' . "\n\n");

define('TEXT_REDEEM_COUPON_MESSAGE_BODY', '');
define('TEXT_REDEEM_COUPON_MESSAGE_FOOTER', '');
define('TEXT_REDEEM_COUPON_SUBJECT', 'Gift Voucher Purchase');
define('TEXT_INFO_DELETE_INTRO', 'Delete this Gift Voucher?');
define('TEXT_INFO_REDEEM_INTRO', 'Redeem this Gift Voucher?');
define('ERROR_GV_QUEUE_RELEASE_FAILED', 'The balance for this gift voucher could not be credited. The gift voucher stays in the queue.');
define('ERROR_GV_QUEUE_RELEASE_UNKNOWN', 'The release of the gift voucher of order %s worth %s (queue entry %s) failed. Its state is unknown: the gift voucher may already be marked as released, or the balance may already be credited. Please check the queue and the balance of the customer before you release the gift voucher again.');
define('ERROR_GV_QUEUE_RELEASE_CHANGED', 'The gift voucher of order %s (queue entry %s) changed during the release, for example through a cancellation of the order. This release booked nothing. Please check the entry in the queue.');
define('ERROR_GV_QUEUE_RELEASE_MAIL', 'The email to the customer for this gift voucher could not be prepared. The gift voucher stays in the queue. Please check the email template gift_accepted of the template.');
?>