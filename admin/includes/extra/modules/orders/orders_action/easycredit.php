<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

  if (isset($_GET['subaction']) 
      && $_GET['subaction'] == 'teambankaction'
      ) 
  {
    include (DIR_FS_EXTERNAL.'Teambank/modules/orders_teambank_action.php');
    // without the session lock the message is on this page, a redirect would lose it
    if (!isset($teambank_action_busy)) {
      xtc_redirect(xtc_href_link(FILENAME_ORDERS, xtc_get_all_get_params(array('action', 'subaction')).'action=edit'));
    }
    // the order list of this answer builds its links from these
    unset($_GET['action'], $_GET['subaction']);
  }
