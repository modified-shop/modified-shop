<?php
  /* --------------------------------------------------------------
   $Id$   

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   ----------------------------------------------------------------
   Released under the GNU General Public License 
   --------------------------------------------------------------*/

  defined( '_VALID_XTC' ) or die( 'Direct Access to this location is not allowed.' );
  
  if (defined('MODULE_ADMIN_LOG_STATUS') && MODULE_ADMIN_LOG_STATUS == 'true') {
    // a posted link has no fields when the form token is switched off: the links named here are logged also then.
    // With the token switched on the rule has removed the action of a post without it before
    $admin_log_links = array(
      'manufacturers.php' => array('action' => array('setflag')),
      'content_manager.php' => array('special' => array('setaflag', 'setsflag', 'delete', 'delete_product', 'delete_content', 'delete_email')),
      'orders.php' => array('action' => array('send', 'send_order_mail', 'deletetracking', 'custom')),
    );
    $admin_log_link = false;
    if (isset($_SERVER['REQUEST_METHOD'])
        && $_SERVER['REQUEST_METHOD'] == 'POST'
        && isset($admin_log_links[basename($PHP_SELF)])
        )
    {
      foreach ($admin_log_links[basename($PHP_SELF)] as $key => $values) {
        if (isset($_GET[$key]) && is_string($_GET[$key]) && in_array($_GET[$key], $values, true)) {
          $admin_log_link = true;
        }
      }
    }
    if (isset($_POST)
        && (count($_POST) > 0 || $admin_log_link === true)
        )
    {
      $sql_data_array = array();
  
      switch (basename($PHP_SELF)) {
        case 'categories.php':
          if (isset($_POST['products_id'])) {
            $sql_data_array = array(
              'customers_id' => (int)$_SESSION['customer_id'],
              'products_id' => (int)$_POST['products_id'],
            );
          }
          if (isset($_POST['multi_products']) 
              && is_array($_POST['multi_products']) 
              && count($_POST['multi_products']) > 0
              && isset($_POST['multi_delete_confirm'])
              )
          {
            foreach ($_POST['multi_products'] as $products_id) {
              $sql_data_array[] = array(
                'customers_id' => (int)$_SESSION['customer_id'],
                'products_id' => (int)$products_id,
              );
            }
          }
    
          if (isset($_POST['categories_id'])) {
            $sql_data_array = array(
              'customers_id' => (int)$_SESSION['customer_id'],
              'categories_id' => (int)$_POST['categories_id'],
            );
          }
          if (isset($_POST['multi_categories']) 
              && is_array($_POST['multi_categories']) 
              && count($_POST['multi_categories']) > 0
              && isset($_POST['multi_delete_confirm'])
              )
          {
            foreach ($_POST['multi_categories'] as $categories_id) {
              $sql_data_array[] = array(
                'customers_id' => (int)$_SESSION['customer_id'],
                'categories_id' => (int)$categories_id,
              );
            }
          }
          break;
      
        case 'content_manager.php':
          // products, content and e-mail content count their entries on their own, the type keeps them apart from the pages
          // and from older entries, which have none
          $admin_log_content_types = array(
            'delete' => 'pages',
            'setaflag' => 'pages',
            'setsflag' => 'pages',
            'update' => 'pages',
            'insert' => 'pages',
            'delete_product' => 'product',
            'update_products' => 'product',
            'insert_products' => 'product',
            'delete_content' => 'content',
            'update_content_manager' => 'content',
            'insert_content_manager' => 'content',
            'delete_email' => 'email',
            'update_email' => 'email',
            'insert_email' => 'email',
          );
          // another form of a list, e.g. the number per page, belongs to the list of the address
          $admin_log_content_type = ((isset($_GET['set']) && in_array($_GET['set'], array('product', 'content', 'email'), true)) ? $_GET['set'] : 'pages');
          foreach (array('special', 'id') as $key) {
            if (isset($_GET[$key]) && is_string($_GET[$key]) && isset($admin_log_content_types[$_GET[$key]])) {
              $admin_log_content_type = $admin_log_content_types[$_GET[$key]];
            }
          }
          $sql_data_array = array(
            'customers_id' => (int)$_SESSION['customer_id'],
            'content_group' => (int)$_GET['coID'],
            'type' => $admin_log_content_type,
          );
          break;

        case 'manufacturers.php':
          if (isset($_GET['mID']) && $_GET['mID'] != '0') {
            $sql_data_array = array(
              'customers_id' => (int)$_SESSION['customer_id'],
              'manufacturers_id' => (int)$_GET['mID'],
            );
          }
          break;

        case 'modules.php':
        case 'module_export.php':
          $sql_data_array = array(
            'customers_id' => (int)$_SESSION['customer_id'],
            'module' => $_GET['module'],
            'type' => xtc_db_prepare_input($_GET['set']),
          );
          break;

        case 'orders.php':
          $sql_data_array = array(
            'customers_id' => (int)$_SESSION['customer_id'],
            'orders_id' => (int)$_GET['oID'],
          );
          break;

        case 'orders_edit.php':
          $type = 'edit';
          if (isset($_GET['action'])) {
            switch ($_GET['action']) {
              case 'product_ins':
              case 'product_edit':
              case 'product_delete':
                $type = 'products';
                break;
              case 'product_option_ins':
              case 'product_option_edit':
              case 'product_option_delete':
                $type = 'options';
                break;
              case 'address_edit':
                $type = 'address';
                break;
              case 'save_order':
                $type = 'edit';
                break;
              default:
                $type = 'other';
                break;
            }
          }
      
          if (isset($_POST['oID'])) {
            $sql_data_array = array(
              'customers_id' => (int)$_SESSION['customer_id'],
              'orders_id' => (int)$_POST['oID'],
              'type' => $type,
            );
          }
          break;

        case 'configuration.php':
          $sql_data_array = array(
            'customers_id' => (int)$_SESSION['customer_id'],
            'configuration_id' => (int)$_GET['gID'],
          );
          break;
  
      }
  
      if (count($sql_data_array) > 0) {
        // the form token is no part of the change
        $log_data = $_POST;
        if (isset($_SESSION['CSRFName'])) {
          unset($log_data[$_SESSION['CSRFName']]);
        }
        // the settings forms post secrets, they must not end up in the log
        if (in_array(basename($PHP_SELF), array('configuration.php', 'modules.php', 'module_export.php'), true)) {
          $admin_log_keys = array();
          admin_log_collect_keys($log_data, $admin_log_keys);
          $admin_log_password_keys = array();
          // values chosen from a list and the password length limits are no secrets, whatever their name says
          $admin_log_plain_keys = array('ENTRY_PASSWORD_MIN_LENGTH' => true, 'ENTRY_PASSWORD_MAX_LENGTH' => true);
          if (count($admin_log_keys) > 0) {
            $admin_log_query = xtc_db_query("SELECT configuration_key,
                                                    set_function
                                               FROM " . TABLE_CONFIGURATION . "
                                              WHERE configuration_key IN ('" . implode("', '", array_map('xtc_db_input', array_keys($admin_log_keys))) . "')");
            while ($admin_log_row = xtc_db_fetch_array($admin_log_query)) {
              if (strpos((string)$admin_log_row['set_function'], 'password_field') !== false) {
                $admin_log_password_keys[$admin_log_row['configuration_key']] = true;
              } elseif (preg_match('/^xtc_cfg_(select_|pull_down_|multi_checkbox|checkbox_unallowed_module)/', (string)$admin_log_row['set_function'])) {
                $admin_log_plain_keys[$admin_log_row['configuration_key']] = true;
              }
            }
          }
          $log_data = admin_log_mask_secrets($log_data, $admin_log_password_keys, $admin_log_plain_keys);
        }
        // a posted link carries its change in the address
        if (count($log_data) < 1) {
          foreach (array('action', 'subaction', 'special', 'flag', 'coIndex') as $key) {
            if (isset($_GET[$key]) && is_string($_GET[$key])) {
              $log_data[$key] = $_GET[$key];
            }
          }
        }
        $text = base64_encode(serialize($log_data));
        
        if (isset($sql_data_array[0])) {
          foreach ($sql_data_array as $sql_data) {
            $sql_data['text'] = $text;
            $sql_data['date_modified'] = 'now()';
          
            xtc_db_perform('admin_log', $sql_data);
          }
        } else {
          $sql_data_array['text'] = $text;
          $sql_data_array['date_modified'] = 'now()';
        
          xtc_db_perform('admin_log', $sql_data_array);
        }
      }
    }
  }

  function admin_log_collect_keys($data, &$keys) {
    foreach ($data as $key => $value) {
      if (is_string($key)) {
        $keys[$key] = true;
      }
      if (is_array($value)) {
        admin_log_collect_keys($value, $keys);
      }
    }
  }

  // a key is secret by its password field in the configuration or by its name, also for everything below it;
  // the name rule does not apply to known plain keys; the MODULE_API_ prefix of a module is no API setting
  function admin_log_mask_secrets($data, $password_keys, $plain_keys = array(), $secret = false) {
    foreach ($data as $key => $value) {
      $is_secret = ($secret === true
                    || (is_string($key)
                        && (isset($password_keys[$key])
                            || (!isset($plain_keys[$key])
                                && preg_match('/SECRET|PASS|PWD|TOKEN|API_KEY|APIKEY|ACCESS_KEY|SIGNATURE|KEY_PHASE|PRIVATE|(?<!^MODULE)_API(?:_|$)/i', $key)
                                )
                            )
                        )
                    );
      if (is_array($value)) {
        $data[$key] = admin_log_mask_secrets($value, $password_keys, $plain_keys, $is_secret);
      } elseif ($is_secret === true && (string)$value !== '') {
        $data[$key] = '***';
      }
    }
    return $data;
  }
?>