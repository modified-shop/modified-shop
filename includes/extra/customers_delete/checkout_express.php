<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  if (defined('MODULE_CHECKOUT_EXPRESS_STATUS')) {
    if (xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_CHECKOUT." WHERE customers_id = '".(int)$customers_id."'") === false) {
      $customers_delete_error = true;
    }
  }
