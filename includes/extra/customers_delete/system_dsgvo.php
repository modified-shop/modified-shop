<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // a later account with the same id would otherwise not be asked for its consent
  if (defined('MODULE_SYSTEM_DSGVO_STATUS')) {
    if (xtc_db_query("DELETE FROM `customers_dsgvo` WHERE customers_id = '".(int)$customers_id."'") === false) {
      $customers_delete_error = true;
    }
  }
