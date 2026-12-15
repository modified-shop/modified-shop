<?php
  /* --------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   --------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommerce(customers.php,v 1.76 2003/05/04); www.oscommerce.com
   (c) 2003   nextcommerce (customers.php,v 1.22 2003/08/24); www.nextcommerce.org
   (c) 2006 XT-Commerce (customers.php 1296 2005-10-08)

   Released under the GNU General Public License
   --------------------------------------------------------------
   Third Party contribution:
   Customers Status v3.x  (c) 2002-2003 Copyright Elari elari@free.fr | www.unlockgsm.com/dload-osc/ | CVS : http://cvs.sourceforge.net/cgi-bin/viewcvs.cgi/elari/?sortby=date#dirlist

   Released under the GNU General Public License
   --------------------------------------------------------------*/

  require ('includes/application_top.php');
  require_once(DIR_FS_INC.'admin_form_posted.inc.php');
  require_once(DIR_FS_INC.'customers_account_locked.inc.php');
  require_once(DIR_FS_INC.'xtc_remove_customer.inc.php');
  require_once(DIR_FS_INC.'xtc_customer_lock.inc.php');
  
  require(DIR_WS_INCLUDES . 'get_states.php');

  require_once (DIR_FS_INC.'xtc_validate_vatid_status.inc.php');
  require_once (DIR_FS_INC.'xtc_get_geo_zone_code.inc.php');
  require_once (DIR_FS_INC.'xtc_encrypt_password.inc.php');
  require_once (DIR_FS_INC.'xtc_password_time_update.inc.php');
  require_once (DIR_FS_INC.'xtc_js_lang.php');
  require_once (DIR_FS_INC.'ip_clearing.inc.php');
  require_once (DIR_FS_INC.'get_customers_gender.inc.php');
  require_once (DIR_FS_INC.'xtc_get_address_format_id.inc.php');
  require_once (DIR_FS_INC.'xtc_count_customer_address_book_entries.inc.php');
  
  // split page results
  if(!defined('MAX_DISPLAY_LIST_CUSTOMERS')) {
    define('MAX_DISPLAY_LIST_CUSTOMERS', 100);
  }

  // customers totals
  require(DIR_WS_CLASSES . 'currencies.php');
  $currencies = new currencies();

  $customers_statuses_array = xtc_get_customers_statuses();
  // changes all $customers_statuses_array[xx] to $customers_statuses_id_array[xx]  in html section
  $customers_statuses_id_array = array();
  for ($i=0;$n=sizeof($customers_statuses_array),$i<$n;$i++) {
    $customers_statuses_id_array[$customers_statuses_array[$i]['id']] = $customers_statuses_array[$i];
  }

  $processed = false;
  $error = false;
  $entry_password_bcrypt_error = false;
  $entry_vat_error_text = '';
  $action = (isset($_GET['action']) ? $_GET['action'] : '');
  $saction = (isset($_GET['saction']) ? $_GET['saction'] : '');
  $customers_id = (isset($_GET['cID']) ? (int)$_GET['cID'] : 0);
  $page = (isset($_GET['page']) ? (int)$_GET['page'] : 1);

  if (isset($_GET['special']) && $_GET['special'] == 'remove_memo') {
    // deleting needs the form with its token, not a link
    // only a memo of this account, and of an account with admin status only with the right for it
    if (admin_form_posted() && !customers_account_locked($customers_id)) {
      $mID = xtc_db_prepare_input($_GET['mID']);
      xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_MEMO." WHERE memo_id = '".(int)$mID."' AND customers_id = '".$customers_id."'");
    }
    xtc_redirect(xtc_href_link(FILENAME_CUSTOMERS, xtc_get_all_get_params(array('cID', 'action', 'special')).'cID='.$customers_id.'&action=edit'));
  }

  if (($action == 'edit' || $action == 'update') && !(($customers_id == 1 && $_SESSION['customer_id'] == 1) || $customers_id != 1)) {
    xtc_redirect(xtc_href_link(FILENAME_CUSTOMERS, ''));
  }

  // these actions change data: they need their form or a posted link with the token
  if (in_array($action, array('new_order_confirm', 'delete_confirm_adressbook', 'update_default_adressbook', 'statusconfirm', 'deleteconfirm'), true)
      && !admin_form_posted()
      )
  {
    $messageStack->add_session((defined('ERROR_ADMIN_ACTION_TOKEN') ? ERROR_ADMIN_ACTION_TOKEN : 'The form has expired. Reload the page and try again.'), 'warning');
    xtc_redirect(xtc_href_link(FILENAME_CUSTOMERS, xtc_get_all_get_params(array('action', 'address_book_id', 'default'))));
  }

  // only whole numbers above zero, each one once
  function customers_id_list($ids) {
    $list = array();
    foreach ((array)$ids as $id) {
      if (is_scalar($id) && ctype_digit((string)$id) && (int)$id > 0) {
        $list[(int)$id] = (int)$id;
      }
    }

    return array_values($list);
  }

  if (in_array($action, array('edit', 'update', 'delete_confirm_adressbook', 'update_default_adressbook'), true)
      && customers_account_locked($customers_id)
      )
  {
    $messageStack->add_session((defined('ERROR_CUSTOMERS_ADMIN_ACCOUNT') ? ERROR_CUSTOMERS_ADMIN_ACCOUNT : 'Accounts with admin status can only be changed by administrators with the right to manage admin rights.'), 'warning');
    xtc_redirect(xtc_href_link(FILENAME_CUSTOMERS, xtc_get_all_get_params(array('action', 'saction', 'edit', 'address_book_id', 'default'))));
  }

  if ($action) {
    switch ($action) {
      case 'new_order_confirm':
        // shipping and payment module name a language file, here or when the order is edited:
        // only what the menus of the form offer, an installed module or no payment
        if (!isset($_POST['shipping'])
            || !is_string($_POST['shipping'])
            || !in_array($_POST['shipping'].'.php', explode(';', MODULE_SHIPPING_INSTALLED), true)
            || !isset($_POST['payment'])
            || !is_string($_POST['payment'])
            || ($_POST['payment'] != 'no_payment' && !in_array($_POST['payment'].'.php', explode(';', MODULE_PAYMENT_INSTALLED), true))
            )
        {
          xtc_redirect(xtc_href_link(FILENAME_CUSTOMERS, xtc_get_all_get_params(array('cID', 'action')).'cID='.$customers_id));
        }

        // customers
        $customers1_query = xtc_db_query("SELECT * FROM ".TABLE_CUSTOMERS." WHERE customers_id = '".$customers_id."'");
        $customers1 = xtc_db_fetch_array($customers1_query);

        // customers default address
        $customers_query = xtc_db_query("SELECT * FROM ".TABLE_ADDRESS_BOOK."
                                          WHERE customers_id = '".$customers_id."'
                                            AND address_book_id =  '".(is_array($customers1) ? (int)$customers1['customers_default_address_id'] : 0)."'");
        $customers = xtc_db_fetch_array($customers_query);

        // the order takes account, billing and delivery data from the default address
        if (!is_array($customers)) {
          $messageStack->add_session(ERROR_NEW_ORDER_NO_DEFAULT_ADDRESS, 'error');
          xtc_redirect(xtc_href_link(FILENAME_CUSTOMERS, xtc_get_all_get_params(array('cID', 'action')).'cID='.$customers_id));
        }

        // countries
        $country_query = xtc_db_query("SELECT countries_name, countries_iso_code_2, address_format_id
                                         FROM ".TABLE_COUNTRIES."
                                        WHERE countries_id = '".$customers['entry_country_id']."'");
        $country = xtc_db_fetch_array($country_query);

        // customers status
        $stat_query = xtc_db_query("SELECT * FROM ".TABLE_CUSTOMERS_STATUS." WHERE customers_status_id = '".(int)$customers1['customers_status']."' AND language_id = '".(int)$_SESSION['languages_id']."'");
        $stat = xtc_db_fetch_array($stat_query);

        if (is_file(DIR_FS_LANGUAGES . $_SESSION['language'] . '/modules/shipping/' . $_POST['shipping'] . '.php')) {
          require_once(DIR_FS_LANGUAGES . $_SESSION['language'] . '/modules/shipping/' . $_POST['shipping'] . '.php');
        }

        $sql_data_array = array (
            'customers_id' => xtc_db_prepare_input($customers['customers_id']),
            'customers_cid' => xtc_db_prepare_input($customers1['customers_cid']),
            'customers_vat_id' => xtc_db_prepare_input($customers1['customers_vat_id']),
            'customers_status' => xtc_db_prepare_input($customers1['customers_status']),
            'customers_status_name' => xtc_db_prepare_input($stat['customers_status_name']),
            'customers_status_image' => xtc_db_prepare_input($stat['customers_status_image']),
            'customers_status_discount' => xtc_db_prepare_input($stat['customers_status_discount']),
            'customers_name' => xtc_db_prepare_input($customers['entry_firstname'].' '.$customers['entry_lastname']),
            'customers_lastname' => xtc_db_prepare_input($customers['entry_lastname']),
            'customers_firstname' => xtc_db_prepare_input($customers['entry_firstname']),
            'customers_gender' => xtc_db_prepare_input($customers['entry_gender']),
            'customers_company' => xtc_db_prepare_input($customers['entry_company']),
            'customers_street_address' => xtc_db_prepare_input($customers['entry_street_address']),
            'customers_suburb' => xtc_db_prepare_input($customers['entry_suburb']),
            'customers_city' => xtc_db_prepare_input($customers['entry_city']),
            'customers_postcode' => xtc_db_prepare_input($customers['entry_postcode']),
            'customers_state' => xtc_db_prepare_input(xtc_get_zone_code($customers['entry_country_id'], $customers['entry_zone_id'], $customers['entry_state'])),
            'customers_country' => xtc_db_prepare_input($country['countries_name']),
            'customers_telephone' => xtc_db_prepare_input($customers1['customers_telephone']),
            'customers_email_address' => xtc_db_prepare_input($customers1['customers_email_address']),
            'customers_country_iso_code_2' => xtc_db_prepare_input($country['countries_iso_code_2']),
            'customers_address_format_id' => xtc_db_prepare_input($country['address_format_id']),
            'delivery_name' => xtc_db_prepare_input($customers['entry_firstname'].' '.$customers['entry_lastname']),
            'delivery_lastname' => xtc_db_prepare_input($customers['entry_lastname']),
            'delivery_firstname' => xtc_db_prepare_input($customers['entry_firstname']),
            'delivery_gender' => xtc_db_prepare_input($customers['entry_gender']),
            'delivery_company' => xtc_db_prepare_input($customers['entry_company']),
            'delivery_street_address' => xtc_db_prepare_input($customers['entry_street_address']),
            'delivery_suburb' => xtc_db_prepare_input($customers['entry_suburb']),
            'delivery_city' => xtc_db_prepare_input($customers['entry_city']),
            'delivery_postcode' => xtc_db_prepare_input($customers['entry_postcode']),
            'delivery_state' => xtc_db_prepare_input(xtc_get_zone_code($customers['entry_country_id'], $customers['entry_zone_id'], $customers['entry_state'])),
            'delivery_country' => xtc_db_prepare_input($country['countries_name']),
            'delivery_country_iso_code_2' => xtc_db_prepare_input($country['countries_iso_code_2']),
            'delivery_address_format_id' => xtc_db_prepare_input($country['address_format_id']),
            'billing_name' => xtc_db_prepare_input($customers['entry_firstname'].' '.$customers['entry_lastname']),
            'billing_lastname' => xtc_db_prepare_input($customers['entry_lastname']),
            'billing_firstname' => xtc_db_prepare_input($customers['entry_firstname']),
            'billing_gender' => xtc_db_prepare_input($customers['entry_gender']),
            'billing_company' => xtc_db_prepare_input($customers['entry_company']),
            'billing_street_address' => xtc_db_prepare_input($customers['entry_street_address']),
            'billing_suburb' => xtc_db_prepare_input($customers['entry_suburb']),
            'billing_city' => xtc_db_prepare_input($customers['entry_city']),
            'billing_postcode' => xtc_db_prepare_input($customers['entry_postcode']),
            'billing_state' => xtc_db_prepare_input(xtc_get_zone_code($customers['entry_country_id'], $customers['entry_zone_id'], $customers['entry_state'])),
            'billing_country' => xtc_db_prepare_input($country['countries_name']),
            'billing_country_iso_code_2' => xtc_db_prepare_input($country['countries_iso_code_2']),
            'billing_address_format_id' => xtc_db_prepare_input($country['address_format_id']),
            'payment_method' => xtc_db_prepare_input($_POST['payment']),
            'comments' => '',
            'date_purchased' => 'now()',
            'orders_status' => DEFAULT_ORDERS_STATUS_ID,
            'currency' => DEFAULT_CURRENCY,
            'currency_value' => '1.0000',
            'account_type' => $customers1['account_type'],
            'payment_class' => xtc_db_prepare_input($_POST['payment']),
            'shipping_method' => constant('MODULE_SHIPPING_'.strtoupper($_POST['shipping']).'_TEXT_TITLE'),
            'shipping_class' => xtc_db_prepare_input($_POST['shipping']).'_'.xtc_db_prepare_input($_POST['shipping']),
            'customers_ip' => ip_clearing($_SESSION['tracking']['ip']),
            'language' => $_SESSION['language'],
            'languages_id' => $_SESSION['languages_id'],
            'orders_source' => 'admin'
          );

        // the following rows need the id of this order
        if (xtc_db_perform(TABLE_ORDERS, $sql_data_array) === false) {
          $messageStack->add_session(ERROR_NEW_ORDER_FAILED, 'error');
          xtc_redirect(xtc_href_link(FILENAME_CUSTOMERS, xtc_get_all_get_params(array('cID', 'action')).'cID='.$customers_id));
        }
        $orders_id = xtc_db_insert_id();

        $sql_data_array = array (
            'orders_id' => (int)$orders_id,
            'orders_status_id' => DEFAULT_ORDERS_STATUS_ID,
            'date_added' => 'now()',
            'customer_notified' => '0',
            'comments' => '',
          );
        xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array);

        require_once (DIR_FS_LANGUAGES.$_SESSION['language'].'/modules/order_total/ot_total.php');
        $sql_data_array = array(
            'orders_id' => (int)$orders_id,
            'title' => MODULE_ORDER_TOTAL_TOTAL_TITLE.':',
            'text' => '0',
            'value' => '0',
            'class' => 'ot_total',
            'sort_order' => MODULE_ORDER_TOTAL_TOTAL_SORT_ORDER
          );
        xtc_db_perform(TABLE_ORDERS_TOTAL, $sql_data_array);

        require_once (DIR_FS_LANGUAGES.$_SESSION['language'].'/modules/order_total/ot_shipping.php');
        $sql_data_array = array(
            'orders_id' => (int)$orders_id,
            'title' => constant('MODULE_SHIPPING_'.strtoupper($_POST['shipping']).'_TEXT_TITLE').':',
            'text' => '0',
            'value' => '0',
            'class' => 'ot_shipping',
            'sort_order' => MODULE_ORDER_TOTAL_SHIPPING_SORT_ORDER
          );
        xtc_db_perform(TABLE_ORDERS_TOTAL, $sql_data_array);

        require_once (DIR_FS_LANGUAGES.$_SESSION['language'].'/modules/order_total/ot_subtotal.php');
        $sql_data_array = array(
            'orders_id' => (int)$orders_id,
            'title' => MODULE_ORDER_TOTAL_SUBTOTAL_TITLE.':',
            'text' => '0',
            'value' => '0',
            'class' => 'ot_subtotal',
            'sort_order' => MODULE_ORDER_TOTAL_SUBTOTAL_SORT_ORDER
          );
        xtc_db_perform(TABLE_ORDERS_TOTAL, $sql_data_array);

        // the notice belongs to the order from the start, the admin can send a confirmation
        // before the first position exists
        require_once(DIR_FS_INC.'guarantee_labels_snapshot.inc.php');
        guarantee_labels_notice_snapshot($orders_id, $_SESSION['language'], $customers1['customers_status']);

        // a broken language, renderer or archive must not end in the log alone
        foreach (guarantee_labels_snapshot_failures() as $guarantee_labels_error) {
          $messageStack->add_session(sprintf(ERROR_GUARANTEE_LABELS_SNAPSHOT_FAILED, encode_htmlspecialchars($guarantee_labels_error)), 'error');
        }

        xtc_redirect(xtc_href_link(FILENAME_ORDERS, 'oID='.(int)$orders_id.'&action=edit'));
        break;

      case 'delete_confirm_adressbook' :
          // the default address stays, also one that became the default after the confirmation was shown
          xtc_db_query("DELETE FROM ".TABLE_ADDRESS_BOOK."
                              WHERE address_book_id = '".(int) $_GET['address_book_id']."'
                                AND customers_id = '".$customers_id."'
                                AND NOT EXISTS (SELECT 1
                                                  FROM ".TABLE_CUSTOMERS."
                                                 WHERE customers_id = '".$customers_id."'
                                                   AND customers_default_address_id = '".(int) $_GET['address_book_id']."')");
          xtc_redirect(xtc_href_link(FILENAME_CUSTOMERS, xtc_get_all_get_params(array ('cID', 'action', 'delete_confirm_adressbook')).'cID='.(int)$customers_id));
          break;

       case 'update_default_adressbook' :
          $address_book_query = xtc_db_query("SELECT entry_gender AS customers_gender,
                                                     entry_firstname AS customers_firstname,
                                                     entry_lastname AS customers_lastname
                                                FROM ".TABLE_ADDRESS_BOOK."
                                               WHERE address_book_id = '".(int) $_GET['default']."'
                                                 AND customers_id = '".$customers_id."'");
          $address_book_array = xtc_db_fetch_array($address_book_query);
          // the address can be gone since the list was shown
          if (!is_array($address_book_array)) {
            xtc_redirect(xtc_href_link(FILENAME_CUSTOMERS, xtc_get_all_get_params(array ('cID', 'action', 'update_default_adressbook', 'default')).'cID='.$customers_id.'&action=address_book'));
          }

          if (ACCOUNT_GENDER != 'true') {
            unset($address_book_array['customers_gender']);
          }

          $sql_data_array = array (
              'customers_default_address_id' => (int) $_GET['default'],
              'customers_last_modified' => 'now()'
            );
          $sql_data_array = array_merge($address_book_array,$sql_data_array);
          xtc_db_perform(TABLE_CUSTOMERS, $sql_data_array, 'update', "customers_id = '". $customers_id ."'");

          xtc_redirect(xtc_href_link(FILENAME_CUSTOMERS, xtc_get_all_get_params(array ('cID', 'action', 'update_default_adressbook', 'default')).'cID='.$customers_id.'&action=address_book'));
          break;

      case 'statusconfirm' :    
        // the bulk form with nothing selected must not fall back to the account of the URL
        if (!isset($_POST['multi_customers_confirm']) && !isset($_POST['multi_customers_form']) && (int)$customers_id > 0) {
          $_POST['multi_customers_confirm'] = array($customers_id);
        }
        
        // a missing status would read as 0, the admin status; only a group that exists is stored, an empty one keeps the groups
        $keep_status = (isset($_POST['customers_status']) && $_POST['customers_status'] === '');
        if (isset($_POST['multi_customers_confirm'])
            && is_array($_POST['multi_customers_confirm'])
            && ($keep_status
                || (isset($_POST['customers_status'])
                    && is_scalar($_POST['customers_status'])
                    && ctype_digit((string)$_POST['customers_status'])
                    && xtc_db_num_rows(xtc_db_query("SELECT customers_status_id
                                                      FROM ".TABLE_CUSTOMERS_STATUS."
                                                     WHERE customers_status_id = '".(int)$_POST['customers_status']."'
                                                     LIMIT 1")) > 0
                    )
                )
            )
        {
          $locked = false;
          $busy = false;
          foreach (customers_id_list($_POST['multi_customers_confirm']) as $customers_id) {
            // also giving an account the admin status needs the right
            if (customers_account_locked($customers_id, true)
                || (!$keep_status && (int)$_POST['customers_status'] == 0 && !customers_manage_admins())
                )
            {
              $locked = true;
              continue;
            }
            // a guest account can be removed at this time, at its logoff, after its order or by the scheduled task
            if (xtc_customer_lock($customers_id) !== true) {
              $busy = true;
              continue;
            }
            $error = false;
            $convert = false;
            $check_status_query = xtc_db_query("SELECT customers_firstname,
                                                       customers_lastname,
                                                       customers_email_address,
                                                       customers_status,
                                                       account_type,
                                                       member_flag
                                                  FROM ".TABLE_CUSTOMERS."
                                                 WHERE customers_id = '".$customers_id."'");
            $check_status = xtc_db_fetch_array($check_status_query);
            // gone when the removal had the lock first
            if (!is_array($check_status)) {
              xtc_customer_lock($customers_id, true);
              continue;
            }

            // the group does not change the account type: a guest account becomes a customer account on request, the admin status needs one too
            if ($check_status['account_type'] == '1'
                && ((isset($_POST['convert_account']) && $_POST['convert_account'] == '1') || (!$keep_status && (int)$_POST['customers_status'] == 0))
                )
            {
              $check_existing_customer_query = xtc_db_query("SELECT customers_id
                                                               FROM ".TABLE_CUSTOMERS."
                                                              WHERE customers_email_address = '".xtc_db_input($check_status['customers_email_address'])."'
                                                                AND account_type = '0'
                                                                AND customers_id != '".$customers_id."'");
              if (xtc_db_num_rows($check_existing_customer_query) > 0) {
                $error = true;
                $messageStack->add_session(WARNING_CUSTOMER_ALREADY_EXISTS, 'warning');
              } else {
                $convert = true;
              }
            }

            $status_changed = (!$keep_status && $check_status['customers_status'] != (int)$_POST['customers_status']);
            $query_info = null;
            if ($convert === true && $status_changed === false) {
              xtc_db_perform(TABLE_CUSTOMERS, array('account_type' => '0'), 'update', "customers_id = '".$customers_id."'", 'db_link', $query_info);
              if (!is_array($query_info) || $query_info['success'] !== true) {
                $messageStack->add_session(sprintf(ERROR_CUSTOMERS_STATUS_NOT_SAVED, encode_htmlspecialchars($check_status['customers_firstname'].' '.$check_status['customers_lastname']), $customers_id), 'error');
              }
            }

            if ($status_changed === true) {
              $sql_data_array = array('customers_status' => (int)$_POST['customers_status']);

              if ($error === false) {
                // account type and group in one statement: a request that stops in between leaves no customer account in the old group
                xtc_db_perform(TABLE_CUSTOMERS, array_merge($sql_data_array, (($convert === true) ? array('account_type' => '0') : array())), 'update', "customers_id = '".$customers_id."'", 'db_link', $query_info);
                // newsletter, admin access and history follow only a saved customer row
                if (!is_array($query_info) || $query_info['success'] !== true) {
                  $messageStack->add_session(sprintf(ERROR_CUSTOMERS_STATUS_NOT_SAVED, encode_htmlspecialchars($check_status['customers_firstname'].' '.$check_status['customers_lastname']), $customers_id), 'error');
                  xtc_customer_lock($customers_id, true);
                  continue;
                }

                // update customers status in newsletters_recipients
                xtc_db_perform(TABLE_NEWSLETTER_RECIPIENTS, $sql_data_array, 'update', "customers_id = '".$customers_id."'"); 
                    
                // create insert for admin access table if customers status is set to 0
                if ($_POST['customers_status'] == 0) {
                  xtc_db_query("INSERT INTO  ".TABLE_ADMIN_ACCESS." (customers_id) VALUES ('".$customers_id."')");
                } else {
                  xtc_db_query("DELETE FROM ".TABLE_ADMIN_ACCESS." WHERE customers_id = '".$customers_id."'");
                }
                $sql_data_array = array('customers_id' => $customers_id,
                                        'new_value' => (int)$_POST['customers_status'],
                                        'old_value' => $check_status['customers_status'],
                                        'date_added' => 'now()',
                                        'customer_notified' => '0');
                xtc_db_perform(TABLE_CUSTOMERS_STATUS_HISTORY, $sql_data_array);  
              }        
            }
            xtc_customer_lock($customers_id, true);
          }
          if ($busy === true) {
            $messageStack->add_session(WARNING_CUSTOMERS_STATUS_BUSY, 'warning');
          }
          if ($locked === true) {
            $messageStack->add_session((defined('ERROR_CUSTOMERS_ADMIN_ACCOUNT') ? ERROR_CUSTOMERS_ADMIN_ACCOUNT : 'Accounts with admin status can only be changed by administrators with the right to manage admin rights.'), 'warning');
          }
        }
        xtc_redirect(xtc_href_link(FILENAME_CUSTOMERS, xtc_get_all_get_params(array('cID', 'action')).'cID='.$customers_id));
        break;

      case 'update' :
        if (ACCOUNT_GENDER == 'true') $customers_gender = xtc_db_prepare_input($_POST['customers_gender']);
        $customers_firstname = xtc_db_prepare_input($_POST['customers_firstname']);
        $customers_lastname = xtc_db_prepare_input($_POST['customers_lastname']);
        $entry_street_address = xtc_db_prepare_input($_POST['entry_street_address']);
        if (ACCOUNT_SUBURB == 'true') $entry_suburb = xtc_db_prepare_input($_POST['entry_suburb']);
        $entry_postcode = xtc_db_prepare_input($_POST['entry_postcode']);
        $entry_city = xtc_db_prepare_input($_POST['entry_city']);
        $entry_country_id = xtc_db_prepare_input($_POST['entry_country_id']);
        if (ACCOUNT_COMPANY == 'true') $entry_company = xtc_db_prepare_input($_POST['entry_company']);
        if (ACCOUNT_STATE == 'true') $entry_state = xtc_db_prepare_input($_POST['entry_state']);
        $customers_default_address_id = xtc_db_prepare_input($_POST['customers_default_address_id']);
        $address_book_id = (isset($_POST['address_book_id']) ? (int)$_POST['address_book_id'] : 0);
                
        if (!$saction) {
          $customers_cid = xtc_db_prepare_input($_POST['customers_cid']);
          $customers_email_address = xtc_db_prepare_input($_POST['customers_email_address']);
          $customers_status = xtc_db_prepare_input($_POST['customers_status']);
          $customers_vat_id = xtc_db_prepare_input($_POST['customers_vat_id']);
          $customers_vat_id_status = (isset($_POST['customers_vat_id_status']) ? xtc_db_prepare_input($_POST['customers_vat_id_status']) : '');
          $customers_telephone = xtc_db_prepare_input($_POST['customers_telephone']);
          if (ACCOUNT_FAX == 'true') $customers_fax = xtc_db_prepare_input($_POST['customers_fax']);
          if (ACCOUNT_DOB == 'true') $customers_dob = xtc_db_prepare_input($_POST['customers_dob']);
          $memo_title = xtc_db_prepare_input($_POST['memo_title']);
          $memo_text = xtc_db_prepare_input($_POST['memo_text']);
          $payment_unallowed = implode(',', (isset($_POST['payment_unallowed']) && is_array($_POST['payment_unallowed']) ? $_POST['payment_unallowed'] : array()));
          $shipping_unallowed = implode(',', (isset($_POST['shipping_unallowed']) && is_array($_POST['shipping_unallowed']) ? $_POST['shipping_unallowed'] : array()));
          $password = xtc_db_prepare_input($_POST['customers_password']);
          /*
          $amount = xtc_db_prepare_input($_POST['amount']);
          if ($amount != '') {
            $sql_data_array = array('customer_id' => $customers_id,
                                    'amount' => $amount
                                    );
            $check_gv_query = xtc_db_query("SELECT * FROM " . TABLE_COUPON_GV_CUSTOMER . " WHERE customer_id = '".$customers_id."'");
            if (xtc_db_num_rows($check_gv_query) > 0) {
              xtc_db_perform(TABLE_COUPON_GV_CUSTOMER, $sql_data_array, 'update', "customer_id = '".$customers_id."'");
            } else {
              xtc_db_perform(TABLE_COUPON_GV_CUSTOMER, $sql_data_array);
            }
          }*/
        }
        
        // reset error flag
        $error = false;
        
        $entry_memo_title_error = false;
        $entry_memo_text_error = false;
        if (isset($memo_text) && ($memo_text != '' || $memo_title != '')) {
          if ($memo_text != '' && $memo_title == '') {
            $error = true;
            $entry_memo_title_error = true;
          }
          if ($memo_text == '' && $memo_title != '') {
            $error = true;
            $entry_memo_text_error = true;
          }
          if ($error === false) {
            // stored like in the memo window, the display takes the added break out again
            $memo_stored = nl2br($memo_text);
            if (strlen($memo_stored) > 65535) {
              // the breaks would push the text over the size of the column: it stays plain with LF as line end.
              // A break tag typed at the end of a line gets a space behind it, the display would take it for an added one
              $memo_plain = preg_replace('#<br />(?=\n)#', '<br /> ', preg_replace('/\r\n|\n\r|\r/', "\n", $memo_text));
              $memo_stored = ((strlen($memo_plain) > 65535) ? $memo_text : $memo_plain);
            }
            $sql_data_array = array ('customers_id' => $customers_id,
                                     'memo_date' => date("Y-m-d"),
                                     'memo_title' => $memo_title,
                                     'memo_text' => $memo_stored,
                                     'poster_id' => (int)$_SESSION['customer_id']
                                    );
            xtc_db_perform(TABLE_CUSTOMERS_MEMO, $sql_data_array);
          }
        }
        
        if (strlen($customers_firstname) < ENTRY_FIRST_NAME_MIN_LENGTH) {
          $error = true;
          $entry_firstname_error = true;
        } else {
          $entry_firstname_error = false;
        }

        if (strlen($customers_lastname) < ENTRY_LAST_NAME_MIN_LENGTH) {
          $error = true;
          $entry_lastname_error = true;
        } else {
          $entry_lastname_error = false;
        }

        if (strlen($entry_street_address) < ENTRY_STREET_ADDRESS_MIN_LENGTH) {
          $error = true;
          $entry_street_address_error = true;
        } else {
          $entry_street_address_error = false;
        }

        if (strlen($entry_postcode) < ENTRY_POSTCODE_MIN_LENGTH) {
          $error = true;
          $entry_post_code_error = true;
        } else {
          $entry_post_code_error = false;
        }

        if (strlen($entry_city) < ENTRY_CITY_MIN_LENGTH) {
          $error = true;
          $entry_city_error = true;
        } else {
          $entry_city_error = false;
        }

        if ($entry_country_id == false) {
          $error = true;
          $entry_country_error = true;
        } else {
          $entry_country_error = false;
        }

        if (ACCOUNT_STATE == 'true') {
          if ($entry_country_error == true) {
            $entry_state_error = true;
          } else {
            $zone_id = 0;
            $entry_state_error = false;
            $check_query = xtc_db_query("SELECT count(*) as total 
                                           FROM ".TABLE_ZONES." 
                                          WHERE zone_country_id = '".xtc_db_input($entry_country_id)."'");
            $check_value = xtc_db_fetch_array($check_query);
            $entry_state_has_zones = ($check_value['total'] > 0);
            if ($entry_state_has_zones == true) {
              $zone_query = xtc_db_query("SELECT zone_id 
                                            FROM ".TABLE_ZONES." 
                                           WHERE zone_country_id = '".xtc_db_input($entry_country_id)."' 
                                             AND zone_name = '".xtc_db_input($entry_state)."'");
              if (xtc_db_num_rows($zone_query) == 1) {
                $zone_values = xtc_db_fetch_array($zone_query);
                $zone_id = $zone_values['zone_id'];
              } else {
                $zone_query = xtc_db_query("SELECT zone_id 
                                              FROM ".TABLE_ZONES." 
                                             WHERE zone_country_id = '".xtc_db_input($entry_country_id)."' 
                                               AND zone_code = '".xtc_db_input($entry_state)."'");
                if (xtc_db_num_rows($zone_query) >= 1) {
                  $zone_values = xtc_db_fetch_array($zone_query);
                  $zone_id = $zone_values['zone_id'];
                } else {
                  $error = true;
                  $entry_state_error = true;
                }
              }
            }
          }
        }
        
        if (!$saction) {
          if (ACCOUNT_DOB == 'true') {
            $entry_date_of_birth_error = false;
            $date = xtc_date_raw($customers_dob);
            if (is_numeric($date) == false
                || strlen($date) != 8
                || checkdate(substr($date, 4, 2), substr($date, 6, 2), substr($date, 0, 4)) == false
                )
            {
              $error = $entry_date_of_birth_error = true;
            }
          }

          // New VAT Check
          if (xtc_get_geo_zone_code($entry_country_id) != '6') {
            require_once(DIR_FS_CATALOG.DIR_WS_CLASSES.'vat_validation.php');
            $vatID = new vat_validation($customers_vat_id, $customers_id, '', $entry_country_id);
            $customers_vat_id_status = isset($vatID->vat_info['vat_id_status']) ? $vatID->vat_info['vat_id_status'] : '';
            // display correct error code of VAT ID check
            switch ($customers_vat_id_status) {
              case '0' :// 'VAT invalid'
                $entry_vat_error_text = TEXT_VAT_FALSE;
                break;
              case '1' :// 'VAT valid'
                $entry_vat_error_text = TEXT_VAT_TRUE;
                break;
              case '2' :// 'SOAP ERROR: Connection to host not possible, europe.eu down?'
                $entry_vat_error_text = TEXT_VAT_CONNECTION_NOT_POSSIBLE;
                break;
              case '8' :// 'unknown country'
                $entry_vat_error_text = TEXT_VAT_UNKNOWN_COUNTRY;
                break;
              case '93' :// 'MS_MAX_CONCURRENT_REQ' => 'The maximum number of concurrent requests has been reached'
                $entry_vat_error_text = TEXT_VAT_MAX_CONCURRENT_REQ;
                break;
              case '94' :// 'INVALID_INPUT' => 'The provided CountryCode is invalid or the VAT number is empty'
                $entry_vat_error_text = TEXT_VAT_INVALID_INPUT;
                break;
              case '95' :// 'SERVICE_UNAVAILABLE' => 'The SOAP service is unavailable, try again later'
                $entry_vat_error_text = TEXT_VAT_SERVICE_UNAVAILABLE;
                break;
              case '96' :// 'MS_UNAVAILABLE' => 'The Member State service is unavailable, try again later or with another Member State'
                $entry_vat_error_text = TEXT_VAT_MS_UNAVAILABLE;
                break;
              case '97' :// 'TIMEOUT' => 'The Member State service could not be reached in time, try again later or with another Member State',
                $entry_vat_error_text = TEXT_VAT_TIMEOUT;
                break;
              case '98' :// 'SERVER_BUSY' => 'The service cannot process your request. Try again later.'
                $entry_vat_error_text = TEXT_VAT_SERVER_BUSY;
                break;
              case '99' :// 'no PHP5 SOAP support'
                $entry_vat_error_text = TEXT_VAT_NO_PHP5_SOAP_SUPPORT;
                break;
              default:
                $entry_vat_error_text = '';
                break;
            }
            if (isset($vatID->vat_info['error']) && $vatID->vat_info['error']==1){
              $entry_vat_error = true;
              $error = true;
            }
          }

          if (strlen($customers_email_address) < ENTRY_EMAIL_ADDRESS_MIN_LENGTH) {
            $error = true;
            $entry_email_address_error = true;
          } else {
            $entry_email_address_error = false;
          }

          if (!xtc_validate_email($customers_email_address)) {
            $error = true;
            $entry_email_address_check_error = true;
          } else {
            $entry_email_address_check_error = false;
          }

          if (ACCOUNT_TELEPHONE_OPTIONAL == 'false' && strlen($customers_telephone) < ENTRY_TELEPHONE_MIN_LENGTH) {
            $error = true;
            $entry_telephone_error = true;
          } else {
            $entry_telephone_error = false;
          }

          $password_charset = isset($_SESSION['language_charset']) && $_SESSION['language_charset'] != ''
                              ? $_SESSION['language_charset']
                              : 'UTF-8';
          $password_length = mb_strlen($password, $password_charset);
          $password_exceeds_bcrypt_limit = (!defined('PASSWORD_HMAC') || PASSWORD_HMAC === '')
                                           && strlen($password) > 72;
          $entry_password_bcrypt_error = $password_exceeds_bcrypt_limit;
          if ($password_length > 0
              && ($password_length < ENTRY_PASSWORD_MIN_LENGTH
                  || $password_length > ENTRY_PASSWORD_MAX_LENGTH
                  || $password_exceeds_bcrypt_limit
                 )
              )
          {
            $error = true;
            $entry_password_error = true;
          } else {
            $entry_password_error = false;
          }
        
          // only a customer account needs an address no other account uses
          $check_account_query = xtc_db_query("SELECT account_type
                                                 FROM ".TABLE_CUSTOMERS."
                                                WHERE customers_id = '".(int)$customers_id."'");
          $check_account = xtc_db_fetch_array($check_account_query);
          if (!is_array($check_account) || $check_account['account_type'] != '1') {
            $check_email = xtc_db_query("SELECT customers_email_address
                                          FROM ".TABLE_CUSTOMERS."
                                         WHERE customers_email_address = '".xtc_db_input($customers_email_address)."'
                                           AND account_type = '0'
                                           AND customers_id != '".$customers_id."'");
            if (xtc_db_num_rows($check_email)) {
              $error = true;
              $entry_email_address_exists = true;
            } else {
              $entry_email_address_exists = false;
            }
          }
        }
        
        if ($error == false) {
          if (!$saction) {
            $sql_data_array = array (
                'customers_firstname' => $customers_firstname,
                'customers_cid' => $customers_cid,
                'customers_vat_id' => $customers_vat_id,
                'customers_vat_id_status' => $customers_vat_id_status,
                'customers_lastname' => $customers_lastname,
                'customers_email_address' => $customers_email_address,
                'customers_telephone' => ((isset($customers_telephone)) ? $customers_telephone : ''),
                'customers_fax' => ((isset($customers_fax)) ? $customers_fax : ''),
                'payment_unallowed' => $payment_unallowed,
                'shipping_unallowed' => $shipping_unallowed,
                'customers_last_modified' => 'now()'
              );

            if ($password != '') {
              $sql_data_array['customers_password'] = xtc_encrypt_password($password);
            }

            // a new password or address set here makes pending changes and reset links void
            $stored_customer_query = xtc_db_query("SELECT customers_email_address
                                                     FROM ".TABLE_CUSTOMERS."
                                                    WHERE customers_id = '".(int)$customers_id."'");
            $stored_customer = xtc_db_fetch_array($stored_customer_query);
            $customers_email_changed = (is_array($stored_customer) && mb_strtolower(trim($stored_customer['customers_email_address'])) != mb_strtolower(trim($customers_email_address)));
            if ($password != '' || $customers_email_changed === true) {
              $sql_data_array['customers_email_address_new'] = '';
              $sql_data_array['customers_email_request_key'] = '';
              $sql_data_array['customers_email_request_time'] = 'null';
              $sql_data_array['password_request_key'] = '';
              $sql_data_array['password_request_time'] = 'null';
            }
            // the new address is not confirmed, the account is not blocked either
            if ($customers_email_changed === true) {
              $sql_data_array['customers_email_verified'] = 'null';
              $sql_data_array['customers_email_verify_key'] = '';
              $sql_data_array['customers_email_verify_time'] = 'null';
              $sql_data_array['customers_email_verify_count'] = 0;
            }
            if (ACCOUNT_GENDER == 'true') {
              $sql_data_array['customers_gender'] = $customers_gender;
            }
            if (ACCOUNT_DOB == 'true') {
              $sql_data_array['customers_dob'] = xtc_date_raw($customers_dob);
            }

            if ($password != '' || $customers_email_changed === true) {
              // a new password or login address ends the sessions of the account, an admin who changes the own account goes on
              $customer_time = xtc_password_time_update($customers_id, $sql_data_array, "customers_default_address_id = '".$address_book_id."'");
              if ($customer_time !== false && $_SESSION['customer_id'] == $customers_id) {
                if ((int)$customer_time > 0) {
                  $_SESSION['customer_time'] = $customer_time;
                } else {
                  // a version that could not be read must not replace the session value, 0 would end this session
                  $own_session_unconfirmed = true;
                }
              }
            } else {
              xtc_db_perform(TABLE_CUSTOMERS, $sql_data_array, 'update', "customers_id = '".$customers_id."' AND customers_default_address_id = '".$address_book_id."'");
            }

            xtc_db_query("UPDATE ".TABLE_CUSTOMERS_INFO."
                             SET customers_info_date_account_last_modified = now()
                           WHERE customers_info_id = '".$customers_id."'");
          }
          $sql_data_array = array (
              'entry_firstname' => $customers_firstname,
              'entry_lastname' => $customers_lastname,
              'entry_street_address' => $entry_street_address,
              'entry_postcode' => $entry_postcode,
              'entry_city' => $entry_city,
              'entry_country_id' => $entry_country_id,
              'address_last_modified' => 'now()'
            );

          if (ACCOUNT_GENDER == 'true') {
            $sql_data_array['entry_gender'] = $customers_gender;
          }
          if (ACCOUNT_COMPANY == 'true') {
            $sql_data_array['entry_company'] = $entry_company;
          }
          if (ACCOUNT_SUBURB == 'true') {
            $sql_data_array['entry_suburb'] = $entry_suburb;
          }
          if (ACCOUNT_STATE == 'true') {
            $sql_data_array['entry_zone_id'] = (int)$zone_id;
            $sql_data_array['entry_state'] = $entry_state;
          }
          if ($saction == 'new') {
            $sql_data_array['address_date_added'] = 'now()';
            $sql_data_array['customers_id'] = $customers_id;
            xtc_db_perform(TABLE_ADDRESS_BOOK, $sql_data_array, 'insert');
          } else {
            xtc_db_perform(TABLE_ADDRESS_BOOK, $sql_data_array, 'update', "customers_id = '".$customers_id."' AND address_book_id = '".xtc_db_input($address_book_id)."'");
          }
          if (isset($own_session_unconfirmed) && $own_session_unconfirmed === true) {
            // the session ends with the next request and takes a session message along, so the notice is shown on this page;
            // without $cInfo the edit view loads the saved record, the posted form holds arrays the view cannot show
            $messageStack->add((defined('WARNING_CUSTOMERS_OWN_SESSION_VERSION') ? WARNING_CUSTOMERS_OWN_SESSION_VERSION : 'The change was saved, but the new session version could not be confirmed. You may have to sign in again.'), 'warning');
          } else {
            xtc_redirect(xtc_href_link(FILENAME_CUSTOMERS, xtc_get_all_get_params(array ('cID', 'action', 'saction', 'edit')).'cID='.$customers_id.(($saction) ? '&action=address_book' : '')));
          }

        }  elseif ($error == true) {

          // unset memo to avoid duplicate entry
          if ($entry_memo_title_error === false && $entry_memo_text_error === false) {
            unset($_POST['memo_title']);
            unset($_POST['memo_text']);
          }
          
          // unallowd payment/shipping must be comma separated
          if (isset($payment_unallowed)) $_POST['payment_unallowed'] = $payment_unallowed;
          if (isset($shipping_unallowed)) $_POST['shipping_unallowed'] = $shipping_unallowed;

          $cInfo = new objectInfo($_POST);
          $processed = true;
        }
        break;

      case 'deleteconfirm' :
        // the bulk form with nothing selected must not fall back to the account of the URL
        if (!isset($_POST['multi_customers_confirm']) && !isset($_POST['multi_customers_form']) && (int)$customers_id > 0) {
          $_POST['multi_customers_confirm'] = array($customers_id);
        }
        
        if (isset($_POST['multi_customers_confirm']) && is_array($_POST['multi_customers_confirm'])) {
          $locked = false;
          $delete_failed = array();
          $newsletter_failed = array();
          // the subscription is a consent of its own, it ends only on request
          $newsletter = false;
          if (isset($_POST['delete_newsletter']) && $_POST['delete_newsletter'] == 'on') {
            require_once (DIR_FS_CATALOG.DIR_WS_CLASSES.'class.newsletter.php');
            $newsletter = new newsletter();
          }
          foreach (customers_id_list($_POST['multi_customers_confirm']) as $customers_id) {
            if (customers_account_locked($customers_id, true)) {
              $locked = true;
              continue;
            }
            // first, so a failing newsletter service keeps the reviews
            $newsletter_removed = (!is_object($newsletter) || $newsletter->RemoveCustomer($customers_id) === true);
            if ($newsletter_removed === true && isset($_POST['delete_reviews']) && $_POST['delete_reviews'] == 'on') {
              $reviews_query = xtc_db_query("SELECT reviews_id FROM ".TABLE_REVIEWS." WHERE customers_id = '".$customers_id."'");
              while ($reviews = xtc_db_fetch_array($reviews_query)) {
                xtc_db_query("DELETE FROM ".TABLE_REVIEWS_DESCRIPTION." WHERE reviews_id = '".$reviews['reviews_id']."'");
              }
              xtc_db_query("DELETE FROM ".TABLE_REVIEWS." WHERE customers_id = '".$customers_id."'");
            } elseif ($newsletter_removed === true) {
              xtc_db_query("UPDATE ".TABLE_REVIEWS." SET customers_id = null WHERE customers_id = '".$customers_id."'");
            }
            if ($newsletter_removed !== true
                || xtc_remove_customer($customers_id) !== true
                )
            {
              // every failed step keeps the customers row, the name is still there
              $failed_query = xtc_db_query("SELECT customers_firstname, customers_lastname FROM ".TABLE_CUSTOMERS." WHERE customers_id = '".$customers_id."'");
              $failed = (($failed_query !== false) ? xtc_db_fetch_array($failed_query) : false);
              $failed_name = (is_array($failed) ? encode_htmlspecialchars($failed['customers_firstname'].' '.$failed['customers_lastname']).' ' : '').'(ID '.$customers_id.')';
              // a failed unsubscription stops before any other data of the account
              if ($newsletter_removed !== true) {
                $newsletter_failed[] = $failed_name;
              } else {
                $delete_failed[] = $failed_name;
              }
            }
          }
          if ($locked === true) {
            $messageStack->add_session((defined('ERROR_CUSTOMERS_ADMIN_ACCOUNT') ? ERROR_CUSTOMERS_ADMIN_ACCOUNT : 'Accounts with admin status can only be changed by administrators with the right to manage admin rights.'), 'warning');
          }
          if (count($newsletter_failed) > 0) {
            $messageStack->add_session(sprintf(ERROR_CUSTOMERS_DELETE_NEWSLETTER_FAILED, implode(', ', $newsletter_failed)), 'error');
          }
          if (count($delete_failed) > 0) {
            $messageStack->add_session(sprintf(ERROR_CUSTOMERS_DELETE_FAILED, implode(', ', $delete_failed)), 'error');
          }
        }
        xtc_redirect(xtc_href_link(FILENAME_CUSTOMERS, xtc_get_all_get_params(array ('cID', 'action'))));
        break;
    }
  }

  require (DIR_WS_INCLUDES.'head.php');
  ?>
  <script type="text/javascript" src="includes/general.js"></script>
  <script type="text/javascript" src="includes/javascript/categories.js"></script>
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
      if ($action == 'edit' || $action == 'update') {
        include (DIR_WS_MODULES.'customers_edit.php');
      } else {
        include (DIR_WS_MODULES.'customers_listing.php');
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
