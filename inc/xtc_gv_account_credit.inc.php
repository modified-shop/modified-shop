<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // adds an amount in the default currency to the voucher balance of a customer in one statement, so a debit or
  // credit of the same customer at the same moment is kept; true, false on a database error
  function xtc_gv_account_credit($customer_id, $amount) {
    $amount = number_format((float)$amount, 4, '.', '');
    xtc_db_query("INSERT INTO " . TABLE_COUPON_GV_CUSTOMER . " (customer_id, amount)
                       VALUES ('" . (int)$customer_id . "', " . $amount . ")
         ON DUPLICATE KEY UPDATE amount = amount + " . $amount, 'db_link', $query_info);

    return (is_array($query_info) && $query_info['success'] === true);
  }
