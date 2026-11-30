<?php
/* -----------------------------------------------------------------------------------------
   $Id$   

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   based on: 
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommerce(general.php,v 1.225 2003/05/29); www.oscommerce.com
   (c) 2003	 nextcommerce (xtc_write_user_info.inc.php,v 1.4 2003/08/13); www.nextcommerce.org 
   (c) 2006 XT-Commerce (xtc_write_user_info.inc.php 899 2005-04-29)

   Released under the GNU General Public License 
   ---------------------------------------------------------------------------------------*/

  require_once(DIR_FS_INC.'ip_clearing.inc.php');
  require_once(DIR_FS_INC.'strip_session_id_from_url.inc.php');
  
  function xtc_write_user_info($customer_id) {
    $sql_data_array = array(
      'customers_id' => (int)$customer_id,
      'customers_ip' => ip_clearing($_SESSION['tracking']['ip']),
      'customers_ip_date' => 'now()',
      'customers_host' => $_SESSION['tracking']['http_referer']['host'],
      'customers_advertiser' => ((isset($_SESSION['tracking']['refID'])) ? $_SESSION['tracking']['refID'] : ''),
      // sessions from before the update may still hold a session id or a link key in the referer
      'customers_referer_url' => strip_session_id_from_url((string)$_SESSION['tracking']['http_referer']['url'], array('key')),
    );

    xtc_db_perform(TABLE_CUSTOMERS_IP, $sql_data_array);
  }
?>