<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
    Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

    
  // include needed functions
  require_once (DIR_FS_INC.'check_country_required_zones.inc.php');
  require_once (DIR_FS_INC.'write_customers_session.inc.php');

  $valid_params = array(
    'gender',
    'firstname',
    'lastname',
    'street_address',
    'postcode',
    'city',
    'country',
    'company',
    'suburb',
    'state',
    'address_book_id',
    'edit_address_book_id',
  );

  // prepare variables
  foreach ($_POST as $key => $value) {
    if ((!isset(${$key}) || !is_object(${$key})) && in_array($key , $valid_params)) {
      ${$key} = (is_array($value) ? '' : xtc_db_prepare_input($value));
    }
  }

  $required_zones = check_country_required_zones($country);

  $process = true;

  if (mb_strlen($firstname, $_SESSION['language_charset']) < ENTRY_FIRST_NAME_MIN_LENGTH) {
    $error = true;
    $messageStack->add('checkout_address', ENTRY_FIRST_NAME_ERROR);
  }

  if (mb_strlen($lastname, $_SESSION['language_charset']) < ENTRY_LAST_NAME_MIN_LENGTH) {
    $error = true;
    $messageStack->add('checkout_address', ENTRY_LAST_NAME_ERROR);
  }

  if (mb_strlen($street_address, $_SESSION['language_charset']) < ENTRY_STREET_ADDRESS_MIN_LENGTH) {
    $error = true;
    $messageStack->add('checkout_address', ENTRY_STREET_ADDRESS_ERROR);
  }

  if (strlen($postcode) < ENTRY_POSTCODE_MIN_LENGTH) {
    $error = true;
    $messageStack->add('checkout_address', ENTRY_POST_CODE_ERROR);
  }

  if (mb_strlen($city, $_SESSION['language_charset']) < ENTRY_CITY_MIN_LENGTH) {
    $error = true;
    $messageStack->add('checkout_address', ENTRY_CITY_ERROR);
  }

  if (ACCOUNT_STATE == 'true') {
    $zone_id = 0;
    $check_query = xtc_db_query("SELECT count(*) AS total  
                                   FROM ".TABLE_ZONES." z 
                                   JOIN ".TABLE_COUNTRIES." c 
                                        ON c.countries_id = z.zone_country_id 
                                           AND c.required_zones = '1' 
                                  WHERE z.zone_country_id = '".(int)$country."'"); 
    $check = xtc_db_fetch_array($check_query);
    $entry_state_has_zones = ($check['total'] > 0);
    if ($entry_state_has_zones == true) {
        $zone_query = xtc_db_query("SELECT DISTINCT zone_id
                                               FROM ".TABLE_ZONES."
                                              WHERE zone_country_id = '".(int)$country ."'
                                                AND (zone_id = '" . (int)$state . "'
                                                     OR zone_code = '" . xtc_db_input($state) . "'
                                                     OR zone_name LIKE '" . xtc_db_input($state) . "%'
                                                     )");
      if (xtc_db_num_rows($zone_query) == 1) {
        $zone = xtc_db_fetch_array($zone_query);
        $zone_id = $zone['zone_id'];
        $state = '';
      } else {
        $error = true;
        $messageStack->add('checkout_address', ENTRY_STATE_ERROR_SELECT);
      }
    } else {
      if (!$required_zones) {
        $state = '';
      } elseif (mb_strlen($state, $_SESSION['language_charset']) < ENTRY_STATE_MIN_LENGTH) {
        $error = true;
        $messageStack->add('checkout_address', ENTRY_STATE_ERROR);
      }
    }
  }

  if ((is_numeric($country) == false) || ($country < 1)) {
    $error = true;
    $messageStack->add('checkout_address', ENTRY_COUNTRY_ERROR);
  } else {
    $check_country_query = xtc_db_query("SELECT countries_id
                                           FROM ".TABLE_COUNTRIES."
                                          WHERE countries_id = '".(int)$country."'
                                            AND status = '1'");
    if (xtc_db_num_rows($check_country_query) < 1) {
      $error = true;
      $messageStack->add('checkout_address', ENTRY_COUNTRY_ERROR);
    }
  }

  if (check_secure_form($_POST) === false) {
    $messageStack->add('checkout_address', ENTRY_TOKEN_ERROR);
    $error = true;
  }

  foreach(auto_include(DIR_FS_CATALOG.'includes/extra/account/checkout_address_check_data/','php') as $file) require ($file);

  if ($error == false) {
    $sql_data_array = array (
      'customers_id' => (int)$_SESSION['customer_id'],
      'entry_firstname' => $firstname,
      'entry_lastname' => $lastname,
      'entry_street_address' => $street_address,
      'entry_postcode' => $postcode,
      'entry_city' => $city,
      'entry_country_id' => (int)$country,
      'address_date_added' => 'now()'
    );

    if (ACCOUNT_GENDER == 'true') {
      $sql_data_array['entry_gender'] = $gender;
    }
    if (ACCOUNT_COMPANY == 'true') {
      $sql_data_array['entry_company'] = $company;
    }
    if (ACCOUNT_SUBURB == 'true') {
      $sql_data_array['entry_suburb'] = $suburb;
    }
    if (ACCOUNT_STATE == 'true') {
      $sql_data_array['entry_zone_id'] = (isset($zone_id) ? (int)$zone_id : 0);
      $sql_data_array['entry_state'] = ((isset($state) && !empty($state)) ? $state : '');
    }

    foreach(auto_include(DIR_FS_CATALOG.'includes/extra/account/checkout_address_data/','php') as $file) require ($file);
    
    // only the customer's own entries can be updated, any other id is stored as a new address
    if (isset($address_book_id) || isset($edit_address_book_id)) {
      $check_address_query = xtc_db_query("SELECT address_book_id
                                             FROM ".TABLE_ADDRESS_BOOK."
                                            WHERE address_book_id = '".((isset($edit_address_book_id)) ? (int)$edit_address_book_id : (int)$address_book_id)."'
                                              AND customers_id = '".(int)$_SESSION['customer_id']."'");
      if (xtc_db_num_rows($check_address_query) < 1) {
        unset($address_book_id, $edit_address_book_id);
      }
    }

    if (isset($address_book_id) || isset($edit_address_book_id)) {
      xtc_db_perform(TABLE_ADDRESS_BOOK, $sql_data_array, 'update', "address_book_id = '".((isset($edit_address_book_id)) ? (int)$edit_address_book_id : (int)$address_book_id)."' AND customers_id = '".(int)$_SESSION['customer_id']."'");
      $new_address_book_id = (int)(isset($edit_address_book_id) ? $edit_address_book_id : $address_book_id);
    } else {
      xtc_db_perform(TABLE_ADDRESS_BOOK, $sql_data_array);      
      $new_address_book_id = xtc_db_insert_id();
    }
    
    if (isset($_POST['primary']) && ($_POST['primary'] == 'on')) {
      xtc_db_query("UPDATE ".TABLE_CUSTOMERS."
                       SET customers_default_address_id = '".(int)$new_address_book_id."'
                     WHERE customers_id = '".(int)$_SESSION['customer_id']."'");
    }

    // the edited entry may be the default address, which has no primary checkbox
    write_customers_session((int)$_SESSION['customer_id']);

    //SWITCH shipping/payment
    switch ($checkout_page) {
      case 'shipping':
        unset($_SESSION['shipping']);
        if (isset($_SESSION['paypal']['PayerID'])
            && $_SESSION['paypal']['PayerID'] != ''
            )
        {
          $_SESSION['shipping'] = '';
        }
        $_SESSION['sendto'] = $new_address_book_id;
        
        if (isset($_POST['primary']) && $_POST['primary'] == 'on') {
          $_SESSION['billto'] = $new_address_book_id;
        }
        xtc_redirect(xtc_href_link($link_checkout_shipping, $params, 'SSL'));
        break;

      case 'payment':
        $_SESSION['billto'] = $new_address_book_id;

        if ($_SESSION['shipping'] === false) {
          $_SESSION['sendto'] = $_SESSION['billto'];
        }
        
        if (isset ($_SESSION['payment']) && !isset($_SESSION['paypal']['PayerID'])) {
          unset($_SESSION['payment']);
        }
        
        if (isset($address_book_id) || isset($edit_address_book_id)) {
          if (isset($_SESSION['paypal']['PayerID'])
              && $_SESSION['paypal']['PayerID'] != ''
              )
          {
            $_SESSION['shipping'] = '';
          } else {
            $link_checkout_payment = FILENAME_CHECKOUT_SHIPPING;
          }
        }
        
        xtc_redirect(xtc_href_link($link_checkout_payment, $params, 'SSL'));          
        break;      
    }       
  }
