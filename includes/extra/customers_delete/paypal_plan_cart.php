<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  if (defined('MODULE_SHOPPING_CART_PAYPAL_PLAN_CART_STATUS')) {
    if (xtc_db_query("DELETE FROM `customers_basket_plans` WHERE customers_id = '".(int)$customers_id."'") === false) {
      $customers_delete_error = true;
    }
    if (xtc_db_query("DELETE FROM `customers_wishlist_plans` WHERE customers_id = '".(int)$customers_id."'") === false) {
      $customers_delete_error = true;
    }
  }
