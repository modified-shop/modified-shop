<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   based on:
   (c) 2003	 nextcommerce (write_customers_status.php,v 1.8 2003/08/1); www.nextcommerce.org
   (c) 2006 xtCommerce (write_customers_status.php)

   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------

   based on Third Party contribution:
   Customers Status v3.x  (c) 2002-2003 Copyright Elari elari@free.fr | www.unlockgsm.com/dload-osc/ | CVS : http://cvs.sourceforge.net/cgi-bin/viewcvs.cgi/elari/?sortby=date#dirlist

   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // the file is also included inside functions, so the global has to be imported
  global $PHP_SELF;

  // include needed function
  require_once(DIR_FS_INC.'get_customers_status_by_id.inc.php');
  
  // write customers status in session
  // on logoff the guest status is needed before define_conditions.php freezes the sql conditions
  if (isset($_SESSION['customer_id']) && basename($PHP_SELF) != FILENAME_LOGOFF) {
    $customer_status_query = xtc_db_query("SELECT *
                                             FROM " . TABLE_CUSTOMERS . "
                                            WHERE customers_id = '" . (int)$_SESSION['customer_id'] . "'");

    if (xtc_db_num_rows($customer_status_query) == 1) {
      $customer_status = xtc_db_fetch_array($customer_status_query);
      
      if ($_SESSION['customer_time'] != $customer_status['customers_password_time']) {
        xtc_session_destroy();
        $link = xtc_href_link(FILENAME_LOGIN, 'action=relogin', 'SSL');
        if (defined('RUN_MODE_ADMIN')) {
          $link = xtc_catalog_href_link(FILENAME_LOGIN, 'action=relogin', 'SSL');
        } elseif (!empty($GLOBALS['relogin_same_page']) && $_SERVER['REQUEST_METHOD'] == 'GET') {
          // a page that opens a link from a mail opens again, in the new session
          $link = (($GLOBALS['request_type'] == 'SSL') ? HTTPS_SERVER : HTTP_SERVER).$_SERVER['REQUEST_URI'];
        }
        xtc_redirect($link);
      }
      
      // the admin may convert a guest account while it is logged in
      $_SESSION['account_type'] = $customer_status['account_type'];

      if ($customer_status['customers_status'] == '0' && !defined('RUN_MODE_ADMIN')) {
        $_SESSION['customers_status'] = get_customers_status_by_id(DEFAULT_CUSTOMERS_STATUS_ID_ADMIN);
        
        // additional 
        $_SESSION['customers_status']['customers_status_id'] = DEFAULT_CUSTOMERS_STATUS_ID_ADMIN;
        $_SESSION['customers_status']['customers_status'] = $customer_status['customers_status'];
      } else {
        $_SESSION['customers_status'] = get_customers_status_by_id($customer_status['customers_status']);
        
        // additional 
        $_SESSION['customers_status']['customers_status_id'] = $customer_status['customers_status'];
        $_SESSION['customers_status']['customers_status'] = $customer_status['customers_status'];

        // a guest account may not use the payment and shipping modules the visitors may not use either, nor write reviews without their right
        if ($customer_status['account_type'] == '1' && $customer_status['customers_status'] != DEFAULT_CUSTOMERS_STATUS_ID_GUEST) {
          $visitor_status = get_customers_status_by_id(DEFAULT_CUSTOMERS_STATUS_ID_GUEST);
          if (is_array($visitor_status)) {
            foreach (array('customers_status_payment_unallowed', 'customers_status_shipping_unallowed') as $unallowed_key) {
              $_SESSION['customers_status'][$unallowed_key] = implode(',', array_filter(array(trim((string)$_SESSION['customers_status'][$unallowed_key]), trim((string)$visitor_status[$unallowed_key])), 'strlen'));
            }
            foreach (array('customers_status_write_reviews', 'customers_status_reviews_status') as $reviews_key) {
              $_SESSION['customers_status'][$reviews_key] = min((int)$_SESSION['customers_status'][$reviews_key], (int)$visitor_status[$reviews_key]);
            }
          }
        }
      }
    } else {
      unset($_SESSION['customer_id']);
      if (defined('RUN_MODE_ADMIN')) {
        xtc_redirect(xtc_catalog_href_link(FILENAME_LOGOFF));
      }
      xtc_redirect(xtc_href_link(FILENAME_LOGOFF, '', 'SSL'));
    }
  } else {
    $_SESSION['customers_status'] = get_customers_status_by_id(DEFAULT_CUSTOMERS_STATUS_ID_GUEST);
    
    // additional 
    $_SESSION['customers_status']['customers_status_id'] = DEFAULT_CUSTOMERS_STATUS_ID_GUEST;
    $_SESSION['customers_status']['customers_status'] = DEFAULT_CUSTOMERS_STATUS_ID_GUEST;
  }
?>