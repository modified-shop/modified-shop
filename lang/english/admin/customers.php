<?php
/* --------------------------------------------------------------
   $Id$   

   XT-Commerce - community made shopping
   http://www.xt-commerce.com

   Copyright (c) 2003 XT-Commerce
   --------------------------------------------------------------
   based on: 
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommerce(customers.php,v 1.13 2002/06/15); www.oscommerce.com 
   (c) 2003 nextcommerce (customers.php,v 1.8 2003/08/15); www.nextcommerce.org

   Released under the GNU General Public License 
   --------------------------------------------------------------*/

define('HEADING_TITLE', 'Customers');
define('HEADING_TITLE_SEARCH', 'Search:');

define('TABLE_HEADING_CUSTOMERSCID','Customer ID');
define('TABLE_HEADING_FIRSTNAME', 'Firstname');
define('TABLE_HEADING_LASTNAME', 'Lastname');
define('TABLE_HEADING_COUNTRY_NAME', 'Country');
define('TABLE_HEADING_ACCOUNT_CREATED', 'created');
define('TABLE_HEADING_ACTION', 'Action');
define('TABLE_HEADING_EDIT','Edit');

define('TEXT_DATE_ACCOUNT_CREATED', 'Account Created:');
define('TEXT_DATE_ACCOUNT_LAST_MODIFIED', 'Last Modified:');
define('TEXT_INFO_DATE_LAST_LOGON', 'Last Logon:');
define('TEXT_INFO_NUMBER_OF_LOGONS', 'Number of Logons:');
define('TEXT_INFO_COUNTRY', 'Country:');
define('TEXT_INFO_NUMBER_OF_REVIEWS', 'Number of Reviews:');
define('TEXT_DELETE_INTRO', 'Are you sure you want to delete this customer?');
define('TEXT_DELETE_REVIEWS', 'Delete %s review(s)');
define('TEXT_INFO_HEADING_DELETE_CUSTOMER', 'Delete Customer');
define('ERROR_CUSTOMERS_DELETE_FAILED', 'These customers could not be deleted completely: %s. The accounts still exist, some data such as the link to their orders is already removed. Delete the accounts again.');
define('ERROR_CUSTOMERS_DELETE_NEWSLETTER_FAILED', 'These customers were not deleted because the newsletter unsubscription failed: %s. The accounts remain with their orders and reviews, the error log names the cause. Try again later or delete the accounts without unsubscribing them from the newsletter.');
define('TYPE_BELOW', 'Type below');
define('PLEASE_SELECT', 'Select One');
define('HEADING_TITLE_STATUS','Customers Group');
define('TEXT_ALL_CUSTOMERS','All Groups');
define('TEXT_INFO_HEADING_STATUS_CUSTOMER','Customers Group');
define('TABLE_HEADING_NEW_VALUE','New Status');
define('TABLE_HEADING_DATE_ADDED','Date');
define('TEXT_NO_CUSTOMER_HISTORY','--no modification yet--');
define('TABLE_HEADING_GROUPIMAGE','Icon');
define('ENTRY_MEMO','Memo');
define('TEXT_DATE','Date');
define('TEXT_TITLE','Title');
define('TEXT_POSTER','Poster');
define('ENTRY_PASSWORD_CUSTOMER','Password:');
define('TABLE_HEADING_ACCOUNT_TYPE','Account');
define('TEXT_ACCOUNT','Yes');
define('TEXT_GUEST','No');
define('NEW_ORDER','New order?');
define('ENTRY_PAYMENT_UNALLOWED','Unallowed paymentmodules:');
define('ENTRY_SHIPPING_UNALLOWED','Unallowed shippingmodules:');
define('ENTRY_NEW_PASSWORD','New Password:');

// NEU HINZUGEFUEGT 04.12.2008 - UMSATZANZEIGE BEI KUNDEN 03.12.2008
define('TABLE_HEADING_UMSATZ','total revenue');

// BOF - web28 - 2010-05-28 - added  customers_email_address
define('TABLE_HEADING_EMAIL','Email');
// EOF - web28 - 2010-05-28 - added  customers_email_address

define('TEXT_INFO_HEADING_ADRESS_BOOK', 'Addressbook');
define('TEXT_INFO_DELETE', '<b>Delete this address book entry?</b>');
define('TEXT_INFO_DELETE_DEFAULT', '<b>The address book entry can not be deleted!</b>'); 

define('TABLE_HEADING_AMOUNT','Credit');
define('WARNING_CUSTOMER_ALREADY_EXISTS', 'The guest account can not be converted to a customer account. This email address is already in use for a customer account.');
define('TEXT_CONVERT_GUEST_ACCOUNT', 'Convert guest account to customer account');
define('TEXT_KEEP_CUSTOMERS_STATUS', 'Keep the current customer group');
define('ERROR_CUSTOMERS_STATUS_NOT_SAVED', 'The customer group and account type of %s (customer ID %s) were not changed because saving failed. Please try again.');
define('WARNING_CUSTOMERS_OWN_SESSION_VERSION', 'The change was saved, but the new session version could not be confirmed. You may have to sign in again.');

define('TEXT_INFO_HEADING_STATUS_NEW_ORDER','New order');
define('TEXT_INFO_PAYMENT','Payment:');
define('TEXT_INFO_SHIPPING','Shipping:');
define('TEXT_INFO_NO_SHIPPING','No shipping method available. Install a shipping module with a language file for this language to create an order.');
define('ERROR_NEW_ORDER_NO_DEFAULT_ADDRESS', 'This customer account has no default address. Add a default address in the address book before you create an order.');
define('ERROR_NEW_ORDER_FAILED', 'The order could not be created.');
define('WARNING_CUSTOMERS_STATUS_BUSY', 'The customer group and account type of at least one account were not changed. Either another process is working on the account, for example the deletion of a guest account, or the database did not allow a further connection. Please try again.');
define('TEXT_INFO_NEWSLETTER_AT_REGISTRATION', 'Newsletter at registration:');
define('TEXT_INFO_NEWSLETTER_STATUS', 'Newsletter subscribed:');

define('TEXT_ACTIVE_ELEMENT','Active Element');
define('TEXT_MARKED_ELEMENTS','Marked Elements');
define('TEXT_INFO_HEADING_DELETE_ELEMENTS', 'Delete Elements');
define('TEXT_INFO_HEADING_STATUS_ELEMENTS', 'Customers Group Elements');
define('TEXT_DELETE_REVIEWS_ELEMENTS', 'Delete reviews');
define('TEXT_DELETE_NEWSLETTER', 'Unsubscribe the email address from the newsletter');
define('TEXT_DELETE_NEWSLETTER_ELEMENTS', 'Unsubscribe the email addresses from the newsletter');

define('TEXT_INFO_DATE','Date');
define('TEXT_INFO_IP','IP');
define('TEXT_INFO_REFID','RefID');
?>