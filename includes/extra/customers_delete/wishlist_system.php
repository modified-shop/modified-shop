<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  if (defined('MODULE_WISHLIST_SYSTEM_STATUS')) {
    if (xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_WISHLIST." WHERE customers_id = '".(int)$customers_id."'") === false) {
      $customers_delete_error = true;
    }
    if (xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_WISHLIST_ATTRIBUTES." WHERE customers_id = '".(int)$customers_id."'") === false) {
      $customers_delete_error = true;
    }
  }
