<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  /**
   * admin_action_rule_pages()
   *
   * the admin pages under the rule with the values of action and saction that only read.
   * A page can name further parameters that start an action in the same way, e.g. special of the content manager.
   * Every other value on these pages needs the posted form, a page that is not named is left as it is.
   * A file in admin/includes/extra/admin_action_rule/ can add, change or remove an entry of $pages
   *
   * @return array
   */
  function admin_action_rule_pages() {
    static $pages;

    if (!isset($pages)) {
      $list = array('action' => array('delete', 'edit', 'new'), 'saction' => array());
      $none = array('action' => array(), 'saction' => array());

      $pages = array(
        'backup' => array('action' => array('backup', 'delete', 'download', 'restore', 'restorelocal'), 'saction' => array()),
        'banner_manager' => $list,
        'blacklist_logs' => $list,
        'campaigns' => $list,
        'categories' => array('action' => array('edit_category', 'edit_crossselling', 'list', 'multi_action', 'new_category', 'new_product', 'new_product_preview'), 'saction' => array()),
        // the merchant comes back from CleverReach by link, the page checks the state of its session
        'cleverreach' => array('action' => array('connect', 'connect_return'), 'saction' => array()),
        'configuration' => $none,
        'content_manager' => array('action' => array('delete', 'edit', 'edit_content_manager_content', 'edit_email_content', 'edit_products_content', 'list', 'new', 'new_content_manager_content', 'new_email_content', 'new_products_content'), 'saction' => array(), 'special' => array('file_flag'), 'id' => array()),
        'cookie_consent' => array('action' => array('delete_option', 'edit_option', 'list', 'new_option'), 'saction' => array('delete_value', 'edit_value', 'new_value')),
        'countries' => $list,
        'cross_sell_groups' => $list,
        'csv_backend' => $none,
        'currencies' => $list,
        'customers_group' => $none,
        'customers_status' => $list,
        'geo_zones' => array('action' => array('delete_zone', 'edit_zone', 'list', 'new_zone'), 'saction' => array('delete', 'edit', 'new')),
        'gv_mail' => $none,
        'languages' => $list,
        'logs' => array('action' => array('delete', 'download'), 'saction' => array()),
        'mail' => $none,
        'manufacturers' => $list,
        // the page checks where the first step of a module and the return from a mail provider come from
        'module_export' => array('action' => array('backup', 'edit', 'module_processing_do', 'oauth_return', 'ready', 'remove', 'restore'), 'saction' => array(), 'moduleaction' => array()),
        'module_newsletter' => array('action' => array('edit', 'new'), 'saction' => array()),
        'modules' => array('action' => array('backup', 'edit', 'remove', 'restore'), 'saction' => array()),
        'newsletter_recipients' => array('action' => array('delete', 'edit', 'export'), 'saction' => array()),
        'orders' => array('action' => array('delete', 'edit', 'storno'), 'saction' => array()),
        'orders_edit' => array('action' => array('product_search'), 'saction' => array()),
        'orders_status' => $list,
        'parcel_carriers' => $list,
        'paypal_banner' => $none,
        // the merchant comes back from PayPal by link, the page checks the state of its session
        'paypal_config' => array('action' => array('callback'), 'saction' => array()),
        'paypal_module' => array('action' => array('edit'), 'saction' => array()),
        'paypal_profile' => array('action' => array('edit', 'new'), 'saction' => array()),
        'paypal_webhook' => array('action' => array('edit', 'new'), 'saction' => array()),
        'products_vpe' => $list,
        'reviews' => $list,
        'scheduled_tasks' => $list,
        'server_info' => array('action' => array('nginx_config'), 'saction' => array()),
        'shipcloud_pickup' => $none,
        'shipping_status' => $list,
        'specials' => array('action' => array('delete', 'edit', 'multi_action', 'new'), 'saction' => array()),
        'stats_products_purchased' => array('action' => array('orders'), 'saction' => array()),
        'stats_products_viewed' => $none,
        'support' => $none,
        'tax_classes' => $list,
        'tax_rates' => $list,
        'trustedshops' => $list,
        'whos_online' => $none,
        'zones' => $list,
      );

      if (defined('DIR_FS_ADMIN')) {
        foreach (auto_include(DIR_FS_ADMIN.'includes/extra/admin_action_rule/', 'php') as $file) require_once ($file);
      }
    }

    return $pages;
  }


  /**
   * admin_action_rule()
   *
   * an action that is not read-only came from its form: a POST, with the form token when the
   * token system is on. Otherwise action, saction and the further parameters of the page are removed
   * before the page handles them
   *
   * @param string $page  file name of the admin page
   * @return boolean  false when a value was removed
   */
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
    // a page that is excluded from the token check takes a POST without the token, as before
    if (isset($GLOBALS['CSRFOptional'])
        && $GLOBALS['CSRFOptional'] === true
        && isset($_SERVER['REQUEST_METHOD'])
        && $_SERVER['REQUEST_METHOD'] == 'POST'
        )
    {
      return true;
    }

    $allowed = true;
    foreach (array_unique(array_merge(array('action', 'saction'), array_keys($pages[$page]))) as $key) {
      if (!isset($_GET[$key]) || $_GET[$key] === '') {
        continue;
      }
      if (!is_string($_GET[$key])
          || !isset($pages[$page][$key])
          || !is_array($pages[$page][$key])
          || !in_array($_GET[$key], $pages[$page][$key], true)
          )
      {
        unset($_GET[$key]);
        $allowed = false;
      }
    }

    return $allowed;
  }
