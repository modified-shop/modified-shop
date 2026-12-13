<?php
  /*-------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   --------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommerce(shopping_cart.php,v 1.71 2003/02/14); www.oscommerce.com
   (c) 2003 nextcommerce (shopping_cart.php,v 1.24 2003/08/17); www.nextcommerce.org
   (c) 2006 xt:Commerce; www.xt-commerce.com

   Released under the GNU General Public License
   --------------------------------------------------------------
   Third Party contribution:
   OSC German Banktransfer v0.85a Autor:  Dominik Guder <osc@guder.org>
   Customers Status v3.x  (c) 2002-2003 Copyright Elari elari@free.fr
   credit card encryption functions for the catalog module
   BMC 2003 for the CC CVV Module

   Released under the GNU General Public License
   --------------------------------------------------------------*/

require ('includes/application_top.php');

// include needed functions
require_once (DIR_FS_INC.'xtc_validate_vatid_status.inc.php');
require_once (DIR_FS_INC.'xtc_get_attributes_model.inc.php');
require_once (DIR_FS_INC.'xtc_php_mail.inc.php');
require_once (DIR_FS_INC.'get_tracking_link.inc.php');
require_once (DIR_FS_INC.'get_order_total.inc.php');
require_once (DIR_FS_INC.'get_customers_gender.inc.php');

// include needed classes
require_once (DIR_WS_CLASSES.'order.php');
require_once (DIR_WS_CLASSES.'currencies.php');
require_once (DIR_FS_CATALOG.DIR_WS_CLASSES.'xtcPrice.php');
require_once (DIR_FS_CATALOG.DIR_WS_CLASSES.'payment.php');
require_once (DIR_FS_CATALOG.DIR_WS_CLASSES.'shipping.php');

//split page results
if (!defined('MAX_DISPLAY_ORDER_RESULTS')) {
  define('MAX_DISPLAY_ORDER_RESULTS', 30);
}

// initiate template engine for mail
$smarty = new Smarty();
$currencies = new currencies();

$order_exists = false;
$oID = isset($_GET['oID']) ? (int)$_GET['oID'] : '';
$action = (isset($_GET['action']) ? xtc_db_prepare_input($_GET['action']) : '');
$search = (isset($_GET['search']) ? xtc_db_prepare_input($_GET['search']) : '');
$search_id = (isset($_GET['search_id']) ? xtc_db_prepare_input($_GET['search_id']) : '');
$email_preview = isset($_POST['email_preview']) && $_POST['email_preview'] == 1 ? true : false;

if ($email_preview) {
  $action = 'update_order';
}

if (($action == 'edit' || $action == 'update_order') && $oID) {
  $orders_query = xtc_db_query("SELECT orders_id
                                  FROM ".TABLE_ORDERS."
                                 WHERE orders_id = '".$oID."'");
  if (xtc_db_num_rows($orders_query) == 1) {
    $order_exists = true;
  } else {
    $messageStack->add(sprintf(ERROR_ORDER_DOES_NOT_EXIST, $oID), 'error');
  }
}

// search
if ($search_id != '') {
  $where = $join = '';
  if (defined('MODULE_INVOICE_NUMBER_STATUS') 
      && MODULE_INVOICE_NUMBER_STATUS == 'True'
      )
  {
     $where .= " OR o.ibn_billnr LIKE '%".xtc_db_input($search_id)."%' ";
  }
  $orders_query_raw = "SELECT o.*,
                              s.orders_status_name
                         FROM ".TABLE_ORDERS." o
                    LEFT JOIN ".TABLE_ORDERS_STATUS." s
                              ON o.orders_status = s.orders_status_id 
                                 AND s.language_id = '".(int)$_SESSION['languages_id']."'
                        WHERE (o.orders_id LIKE '%".xtc_db_input($search_id)."%'
                               ".$where.")
                     ORDER BY o.orders_id DESC";
  $orders_search_query = xtc_db_query($orders_query_raw);

  if (xtc_db_num_rows($orders_search_query) != 1) {
    if (defined('MODULE_MAGNALISTER_STATUS')
        && MODULE_MAGNALISTER_STATUS == 'True'
        )
    {
      $join .= " LEFT JOIN magnalister_orders mo
                           ON o.orders_id = mo.orders_id ";
      $where .= " OR mo.special LIKE '%".xtc_db_input($search_id)."%' ";
    }
    $orders_query_raw = "SELECT o.*,
                                s.orders_status_name
                           FROM ".TABLE_ORDERS." o
                                ".$join."
                      LEFT JOIN ".TABLE_ORDERS_STATUS." s
                                ON o.orders_status = s.orders_status_id 
                                   AND s.language_id = '".(int)$_SESSION['languages_id']."'
                          WHERE (o.orders_id LIKE '%".xtc_db_input($search_id)."%'
                                 OR o.orders_ident_key LIKE '%".xtc_db_input($search_id)."%'
                                 OR o.comments LIKE '%".xtc_db_input($search_id)."%'
                                 ".$where.")
                       ORDER BY o.orders_id DESC";    
    $orders_search_query = xtc_db_query($orders_query_raw);
  }

  if (xtc_db_num_rows($orders_search_query) == 1) {
    $orders_search = xtc_db_fetch_array($orders_search_query);
    
    xtc_redirect(xtc_href_link(FILENAME_ORDERS, 'action=edit&oID='.$orders_search['orders_id']));
  }
}

if ($order_exists) {
  $order = new order($oID);
  if (trim($order->info['language']) == '') $order->info['language'] = $_SESSION['language'];
  
  $xtPrice = new xtcPrice($order->info['currency'], $order->info['status']);

  $lang_query = xtc_db_query("SELECT *
                                FROM " . TABLE_LANGUAGES . "
                               WHERE directory = '" . xtc_db_input($order->info['language']) . "'");
  $lang_array = xtc_db_fetch_array($lang_query);
  $lang = $lang_array['languages_id'];
  $lang_code = $lang_array['code'];
  $lang_charset = $lang_array['language_charset'];
}

// carriers
$carriers = array();
$carriers_query = xtc_db_query("SELECT carrier_id, 
                                       carrier_name 
                                  FROM ".TABLE_CARRIERS." 
                              ORDER BY carrier_sort_order ASC");
while ($carrier = xtc_db_fetch_array($carriers_query)) {
  $carriers[] = array(
    'id' => $carrier['carrier_id'],
    'text' => $carrier['carrier_name']
  );
}

// orders status
$orders_statuses = array();
$orders_status_lang_array = array();
$orders_status_query = xtc_db_query("SELECT orders_status_id,
                                            orders_status_name,
                                            language_id
                                       FROM ".TABLE_ORDERS_STATUS."
                                   ORDER BY sort_order");
while ($orders_status = xtc_db_fetch_array($orders_status_query)) {
  if ($orders_status['language_id'] == $_SESSION['languages_id']) {
    $orders_statuses[] = array(
      'id' => $orders_status['orders_status_id'],
      'text' => $orders_status['orders_status_name']
    );
  }
  $orders_status_lang_array[$orders_status['language_id']][$orders_status['orders_status_id']] = $orders_status['orders_status_name'];
}
$orders_status_array = $orders_status_lang_array[$_SESSION['languages_id']];

// action
switch ($action) {
  case 'send':
  case 'send_order_mail':
    require_once(DIR_FS_INC.'send_order_mail.inc.php');
    $order_mail_sent = send_order_mail($oID, true);

    $orders_query = xtc_db_query("SELECT orders_status
                                    FROM ".TABLE_ORDERS."
                                   WHERE orders_id = '".(int)$oID."'");
    if (xtc_db_num_rows($orders_query) < 1) {
      xtc_redirect(xtc_href_link(FILENAME_ORDERS));
    }
    $orders = xtc_db_fetch_array($orders_query);

    // neither status nor history may claim a mail the customer never got
    if ($order_mail_sent !== true) {
      $messageStack->add_session(ERROR_ORDER_SEND, 'error');
      if (isset($_GET['site']) && $_GET['site'] == 1) {
        xtc_redirect(xtc_href_link(FILENAME_ORDERS, 'oID='.$oID.'&action=edit'));
      } else {
        xtc_redirect(xtc_href_link(FILENAME_ORDERS, 'oID='.$oID));
      }
    }

    $orders_status_id = (($orders['orders_status'] < 1) ? DEFAULT_ORDERS_STATUS_ID : $orders['orders_status']);
    $comments = encode_utf8(decode_htmlentities(COMMENT_SEND_ORDER_BY_ADMIN));

    if (defined('MODULE_ORDER_MAIL_STEP_STATUS')
        && MODULE_ORDER_MAIL_STEP_STATUS == 'true'
        )
    {
      if ($action == 'send') {
        $orders_status_id = (($orders['orders_status'] != MODULE_ORDER_MAIL_STEP_ORDERS_STATUS_ID) ? MODULE_ORDER_MAIL_STEP_ORDERS_STATUS_ID : $orders['orders_status']);
        $messageStack->add_session(SUCCESS_ORDER_SEND, 'success');
      } else {
        $comments = encode_utf8(decode_htmlentities(COMMENT_SEND_ORDER_MAIL_STEP));
        $messageStack->add_session(SUCCESS_ORDER_MAIL_STEP_SEND, 'success');
      }
    } else {
      $messageStack->add_session(SUCCESS_ORDER_SEND, 'success');
    }

    $sql_data_array = array(
      'orders_status' => (int)$orders_status_id,
      'last_modified' => 'now()'
    );
    xtc_db_perform(TABLE_ORDERS, $sql_data_array, 'update', "orders_id = '".(int)$oID."'");

    $sql_data_array = array(
      'orders_id' => (int)$oID,
      'orders_status_id' => (int)$orders_status_id,
      'date_added' => 'now()',
      'customer_notified' => '1',
      'comments' => $comments,
    );
    xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array);

    if (isset($_GET['site']) && $_GET['site'] == 1) {
      xtc_redirect(xtc_href_link(FILENAME_ORDERS, 'oID='.$oID.'&action=edit'));
    } else {
      xtc_redirect(xtc_href_link(FILENAME_ORDERS, 'oID='.$oID));
    }
    break;
  
  case 'update_order':
    // without the form data the order would be set to status 0
    if (!isset($_POST['status'])) {
      xtc_redirect(xtc_href_link(FILENAME_ORDERS, xtc_get_all_get_params(array ('action')).'action=edit'));
    }
    // the update checks the value, a cast here would turn a list into status 1
    $status = $_POST['status'];
    $comments = xtc_db_prepare_input($_POST['comments']);
    $order_updated = false;
    include (DIR_WS_MODULES.'orders_update.php');
    if ($order_updated) {
      $messageStack->add_session(SUCCESS_ORDER_UPDATED, 'success');
    } else {
      $messageStack->add_session(WARNING_ORDER_NOT_UPDATED, 'warning');
    }
    xtc_redirect(xtc_href_link(FILENAME_ORDERS, xtc_get_all_get_params(array ('action')).'action=edit'));
    break;

  case 'deleteconfirm':
    // records in doubt stop the first delete of an order with the message, also when a payment module kept it; the next
    // delete of that order goes on
    $remove_checked = isset($_SESSION['orders_remove_checked'][(int)$oID]);
    if (xtc_remove_order($oID, ((isset($_POST['restock'])) ? $_POST['restock'] : false), ((STOCK_CHECKOUT_UPDATE_PRODUCTS_STATUS == 'true') ? true : false), (isset($_POST['revert']) && $_POST['revert'] == 'on'), $remove_checked) === false) {
      $_SESSION['orders_remove_checked'][(int)$oID] = true;
      $messageStack->add_session(ERROR_ORDER_NOT_REMOVED, 'error');
      xtc_redirect(xtc_href_link(FILENAME_ORDERS, xtc_get_all_get_params(array('action'))));
    }
    unset($_SESSION['orders_remove_checked'][(int)$oID]);
    xtc_redirect(xtc_href_link(FILENAME_ORDERS, xtc_get_all_get_params(array ('oID', 'action'))));
    break;

  case 'stornoconfirm':
    if (xtc_reverse_order($oID, ((isset($_POST['restock'])) ? $_POST['restock'] : false), (int)$_POST['status_storno'], ((STOCK_CHECKOUT_UPDATE_PRODUCTS_STATUS == 'true') ? true : false), (isset($_POST['revert']) && $_POST['revert'] == 'on')) === false) {
      $messageStack->add_session(WARNING_ORDER_NOT_REVERSED, 'warning');
    }
    xtc_redirect(xtc_href_link(FILENAME_ORDERS, xtc_get_all_get_params(array('action'))));
    break;
    
  case 'inserttracking':
    $oID = (int)$_GET['oID'];
    $carrier_id = xtc_db_prepare_input($_POST['carrier_id']);
    $parcel_id = xtc_db_prepare_input($_POST['parcel_id']);
    $sql_data_array = array(
      'orders_id' => $oID,
      'carrier_id' => $carrier_id,
      'parcel_id' => $parcel_id,
      'date_added' => 'now()'
    );
    xtc_db_perform(TABLE_ORDERS_TRACKING, $sql_data_array);
    xtc_redirect(xtc_href_link(FILENAME_ORDERS, xtc_get_all_get_params(array('action')).'action=edit'));              
    break;
    
  case 'deletetracking':
    $tracking_id = (int)$_GET['tID'];
    xtc_db_query("DELETE FROM ".TABLE_ORDERS_TRACKING." WHERE tracking_id = '".(int)$tracking_id."'");
    xtc_redirect(xtc_href_link(FILENAME_ORDERS, xtc_get_all_get_params(array('action')).'action=edit'));
    break;

  case 'downloads':
    $sql_data_array = array('download_count' => (int)$_POST['download_count']);
    if (isset($_POST['download_maxdays']) && preg_replace('/\s/', '', $_POST['download_maxdays']) != '') {
      $sql_data_array['download_maxdays'] = floor((strtotime('+'.(int)$_POST['download_maxdays'].' day') - (int)$_POST['date_purchased']) / 86400);
    }
    xtc_db_perform(TABLE_ORDERS_PRODUCTS_DOWNLOAD, $sql_data_array, 'update', "orders_products_download_id = '".(int)$_POST['orders_products_download_id']."'");
    xtc_redirect(xtc_href_link(FILENAME_ORDERS, xtc_get_all_get_params(array('action')).'action=edit'));
    break;

  case 'custom':
    foreach(auto_include(DIR_FS_ADMIN.'includes/extra/modules/orders/orders_action/','php') as $file) require ($file);
    break;
}

  require (DIR_WS_INCLUDES.'head.php');
  ?>
  <style type="text/css">
    .table{width: 100%; border: 1px solid #a3a3a3; margin-bottom:20px; background: #f3f3f3; padding:2px;}
    .heading{font-family: Verdana, Arial, sans-serif; font-size: 12px; font-weight: bold; padding:2px; }
    .last_row{background-color: #fff0cf;}
    textarea#comments{width:99%;}
  </style>
  <script type="text/javascript" src="includes/javascript/email_preview.js"></script>
</head>
<body>
  <!-- header //-->
  <?php require(DIR_WS_INCLUDES . 'header.php'); ?>
  <!-- header_eof //-->
  <!-- body //-->
  <table class="tableBody">
    <tr>
      <?php //left_navigation
      if (USE_ADMIN_TOP_MENU == 'false') {
        echo '<td class="columnLeft2">'.PHP_EOL;
        echo '<!-- left_navigation //-->'.PHP_EOL;       
        require_once(DIR_WS_INCLUDES . 'column_left.php');
        echo '<!-- left_navigation eof //-->'.PHP_EOL; 
        echo '</td>'.PHP_EOL;      
      }
      ?>
      <!-- body_text //-->
      <td class="boxCenter">
      <?php      
      if ($action == 'edit' && ($order_exists)) {
        include (DIR_WS_MODULES.'orders_info_blocks.php');
      } elseif ($action == 'custom_action') {
        include ('orders_actions.php');
      } else {
        include (DIR_WS_MODULES.'orders_listing.php');
      }
      ?>
      </td>
      <!-- body_text_eof //-->
    </tr>
  </table>
  <!-- body_eof //-->
  <!-- footer //-->
  <?php require(DIR_WS_INCLUDES . 'footer.php'); ?>
  <!-- footer_eof //-->
  <br />
</body>
</html>
<?php require(DIR_WS_INCLUDES . 'application_bottom.php'); ?>