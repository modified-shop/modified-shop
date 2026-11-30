<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommerce(whos_online.php,v 1.8 2003/02/21); www.oscommerce.com
   (c) 2003 nextcommerce (xtc_update_whos_online.inc.php,v 1.4 2003/08/13); www.nextcommerce.org
   (c) 2006 XT-Commerce (xtc_update_whos_online.inc.php 899 2005-04-29)

   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // include needed functions
  require_once (DIR_FS_INC.'ip_clearing.inc.php');
  require_once (DIR_FS_INC.'strip_session_id_from_url.inc.php');

  function xtc_update_whos_online() {
    global $PHP_SELF;
    
    if (defined('MODULE_WHOS_ONLINE_STATUS') && MODULE_WHOS_ONLINE_STATUS == 'false') {
      return;
    }

    if (in_array(basename($PHP_SELF), array('ajax.php', 'display_vvcodes.php'))
        || strpos($PHP_SELF, 'callback/') !== false
        || strpos($PHP_SELF, 'api/') !== false
        )
    {
      return;
    }
    
    $crawler = 0; 
    if (isset($_SESSION['customer_id'])) {
      $wo_customer_id = (int)$_SESSION['customer_id'];
      $wo_full_name = xtc_db_prepare_input($_SESSION['customer_first_name'] . ' ' . $_SESSION['customer_last_name']);
    } else {
      $wo_customer_id = '';
      $crawler = xtc_check_agent(true);
      if ($crawler !== 0) {
        $wo_full_name = '['.TEXT_SEARCH_ENGINE_AGENT.'] ('.$crawler.')';
      } else {
        $wo_full_name = TEXT_GUEST;
      }
    }

    $wo_cart_status = 0; 
    if ($crawler !== 0) {
      $wo_session_id = 'BOT|'.substr(md5($crawler), 4);
    } else {
      // only the hash, the admin finds the session through it, a missing id stays empty
      $wo_session_id = ((xtc_session_id() != '') ? xtc_session_hash(xtc_session_id()) : '');
      $wo_cart_status = ((isset($_SESSION['cart']) && is_object($_SESSION['cart']) && $_SESSION['cart']->count_contents() > 0) ? 1 : 0);
    }

    $wo_ip_address = xtc_db_prepare_input($_SESSION['tracking']['ip']);
    // file and Redis sessions from before the update may still hold a session id or a link key in these urls
    $wo_last_page_url = xtc_db_prepare_input(strip_session_id_from_url((string)end($_SESSION['tracking']['pageview_history']), array('key')));
    $wo_referer = xtc_db_prepare_input(strip_session_id_from_url((string)$_SESSION['tracking']['http_referer']['url'], array('key')));

    $current_time = time();
    $time_last_click = 900;
    if (defined('WHOS_ONLINE_TIME_LAST_CLICK')) {
      $time_last_click = (int)WHOS_ONLINE_TIME_LAST_CLICK;
    }
    $xx_mins_ago = (time() - $time_last_click);

    // remove entries that have expired
    xtc_db_query("DELETE FROM " . TABLE_WHOS_ONLINE . " WHERE time_last_click < '" . $xx_mins_ago . "'");

    // an existing row takes the referer too, a cleaned session value replaces one stored before
    xtc_db_query("INSERT INTO " . TABLE_WHOS_ONLINE . " (customer_id, full_name, session_id, time_entry, ip_address, time_last_click, last_page_url, http_referer, cart_status)
                       VALUES ('". (int)$wo_customer_id ."', '".xtc_db_input($wo_full_name)."', '".xtc_db_input($wo_session_id)."', '".xtc_db_input($current_time)."', '".xtc_db_input($wo_ip_address)."', '".xtc_db_input($current_time)."', '".xtc_db_input($wo_last_page_url)."', '".xtc_db_input($wo_referer)."', '".(int)$wo_cart_status."')
                       ON DUPLICATE KEY UPDATE customer_id = '".(int)$wo_customer_id."', full_name = '".xtc_db_input($wo_full_name)."', ip_address = '".xtc_db_input($wo_ip_address)."', time_last_click = '".xtc_db_input($current_time)."', last_page_url = '".xtc_db_input($wo_last_page_url)."', http_referer = '".xtc_db_input($wo_referer)."', cart_status = '".(int)$wo_cart_status."'");

  }
