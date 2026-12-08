<?php
/* -----------------------------------------------------------------------------------------
   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  function admin_action_rule_pages() {
    static $pages;
    if (!isset($pages)) {
      $list = array('action' => array('delete', 'edit', 'new'), 'saction' => array());
      $none = array('action' => array(), 'saction' => array());
      $pages = array(
        'backup' => array('action' => array('backup', 'delete', 'download', 'restore', 'restorelocal')),
        'banner_manager' => $list,
        'blacklist_logs' => $list,
        'campaigns' => $list,
        'configuration' => $none,
        'content_manager' => array(
          'action' => array('delete', 'edit', 'edit_content_manager_content', 'edit_email_content',
                           'edit_products_content', 'list', 'new', 'new_content_manager_content',
                           'new_email_content', 'new_products_content'),
          'special' => array('file_flag'),
          'id' => array(),
        ),
        'countries' => $list,
        'cross_sell_groups' => $list,
        'csv_backend' => $none,
        'currencies' => $list,
        'customers_group' => $none,
        'customers_status' => $list,
        'econda' => $none,
        'geo_zones' => array('action' => array('delete_zone', 'edit_zone', 'list', 'new_zone'), 'saction' => array('delete', 'edit', 'new')),
        'gv_mail' => array('action' => array('edit', 'preview')),
        'languages' => $list,
        'logs' => array('action' => array('delete', 'download')),
        'mail' => array('action' => array('edit', 'preview')),
        'manufacturers' => $list,
        'newsletter_recipients' => array('action' => array('delete', 'edit', 'export')),
        'orders' => array('action' => array('delete', 'edit', 'storno', 'search', 'custom_action', 'easybill')),
        'orders_status' => $list,
        'parcel_carriers' => $list,
        'products_vpe' => $list,
        'reviews' => array('action' => array('delete', 'edit', 'preview')),
        'scheduled_tasks' => $list,
        'server_info' => array('action' => array('nginx_config')),
        'shipcloud_pickup' => $none,
        'shipping_status' => $list,
        'specials' => array('action' => array('delete', 'edit', 'multi_action', 'new')),
        'stats_products_purchased' => array('action' => array('orders')),
        'stats_products_viewed' => $none,
        'support' => $none,
        'tax_classes' => $list,
        'tax_rates' => $list,
        'trustedshops' => $list,
        'whos_online' => array('action' => array('edit', 'new')),
        'zones' => $list
      );

      if (defined('DIR_FS_ADMIN') && function_exists('auto_include')) {
        foreach (auto_include(DIR_FS_ADMIN.'includes/extra/admin_action_rule/', 'php') as $file) {
          require_once($file);
        }
      }
    }
    return $pages;
  }

  function admin_action_rule($page) {
    $pages = admin_action_rule_pages();
    $page = basename($page, '.php');
    if (!isset($pages[$page]) || !is_array($pages[$page])) {
      return true;
    }

    require_once(DIR_FS_INC.'admin_form_posted.inc.php');
    if (admin_form_posted()) {
      return true;
    }
    if (isset($GLOBALS['CSRFOptional'])
        && $GLOBALS['CSRFOptional'] === true
        && isset($_SERVER['REQUEST_METHOD'])
        && $_SERVER['REQUEST_METHOD'] === 'POST') {
      return true;
    }

    $accepted = true;
    foreach (array_unique(array_merge(array('action', 'saction'), array_keys($pages[$page]))) as $key) {
      if (!isset($_GET[$key]) || $_GET[$key] === '') {
        continue;
      }
      if (!isset($pages[$page][$key]) || !is_array($pages[$page][$key])
          || !is_string($_GET[$key]) || !in_array($_GET[$key], $pages[$page][$key], true)) {
        unset($_GET[$key]);
        $accepted = false;
      }
    }
    return $accepted;
  }
