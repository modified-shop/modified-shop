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
  require_once(DIR_FS_INC.'get_country_id.inc.php');
  require_once(DIR_FS_INC.'xtc_get_countries.inc.php');

  require_once(DIR_FS_INC.'xtc_get_countries.inc.php');

  // include needed classes
  require_once(DIR_WS_CLASSES.'order.php');
  require_once(DIR_WS_CLASSES.'order_total.php');
  require_once(DIR_FS_EXTERNAL.'paypal/classes/PayPalPaymentV2.php');

  
  function paypal_shipping_decline($issue) {
    http_response_code(422);
    return array(
      'name' => 'UNPROCESSABLE_ENTITY',
      'details' => array(array('issue' => $issue)),
    );
  }


  // Read exclude_payment rules in reverse because PayPal already chose a payment module.
  function paypal_shipping_excluded_modules($payment_code) {
    $excluded = array();

    if (!defined('MODULE_EXCLUDE_PAYMENT_STATUS')
        || MODULE_EXCLUDE_PAYMENT_STATUS != 'True'
        || !defined('MODULE_EXCLUDE_PAYMENT_NUMBER')
        )
    {
      return $excluded;
    }

    for ($i = 1; $i <= MODULE_EXCLUDE_PAYMENT_NUMBER; $i++) {
      if (!defined('MODULE_EXCLUDE_PAYMENT_PAYMENT_'.$i) || !defined('MODULE_EXCLUDE_PAYMENT_SHIPPING_'.$i)) {
        continue;
      }

      $payment_modules = explode(',', preg_replace("'[\r\n\s]+'", '', constant('MODULE_EXCLUDE_PAYMENT_PAYMENT_'.$i)));
      if (in_array($payment_code, $payment_modules, true)) {
        $shipping_modules = explode(',', preg_replace("'[\r\n\s]+'", '', constant('MODULE_EXCLUDE_PAYMENT_SHIPPING_'.$i)));
        $excluded = array_merge($excluded, array_filter($shipping_modules));
      }
    }

    return array_unique($excluded);
  }


  function get_shipping_methods() {
    global $order, $xtPrice;
    
    $request_json = file_get_contents('php://input');
    if ($request_json === false || $request_json === '') {
      return;
    }

    $request = json_decode($request_json, true);
    
    if (!isset($request['id'])
        || !isset($_SESSION['paypal']['OrderID'])
        || $_SESSION['paypal']['OrderID'] != $request['id']
        )
    {
      return;
    }

    $country_id = isset($_SESSION['country']) ? (int)$_SESSION['country'] : 0;
    if (isset($request['shipping_address'])) {
      if (!isset($request['shipping_address']['country_code'])
          || !is_string($request['shipping_address']['country_code'])
          || !preg_match('/^[a-z]{2}$/iD', $request['shipping_address']['country_code'])
          )
      {
        return paypal_shipping_decline('COUNTRY_ERROR');
      }
      $country_id = (int)get_country_id(strtoupper($request['shipping_address']['country_code']));
      if ($country_id < 1) {
        return paypal_shipping_decline('COUNTRY_ERROR');
      }
    }
    if ($country_id > 0 && xtc_get_countriesList($country_id) === false) {
      return paypal_shipping_decline('COUNTRY_ERROR');
    }

    if (isset($_SESSION['customer_id'])) {
      $customer_id = $_SESSION['customer_id'];
    }
    unset($_SESSION['customer_id']);
    unset($_SESSION['sendto']);
    unset($_SESSION['billto']);
    
    $paypal = new PayPalPaymentV2('paypalexpress');
    
    if ($country_id > 0) {
      $_SESSION['country'] = $country_id;
    }
 
    if (isset($request['shipping_option']['id']) && is_scalar($request['shipping_option']['id'])) {
      $shipping_option_id = (string)$request['shipping_option']['id'];
    }

    $countries_id = STORE_COUNTRY;
    if (isset($_SESSION['customer_country_id'])) {
      $countries = xtc_get_countriesList($_SESSION['customer_country_id']);
      if ($countries !== false) {
        $countries_id = $countries['countries_id'];
      }
    }
  
    if (isset($_SESSION['country'])) {
      $countries = xtc_get_countriesList($_SESSION['country']);
      $countries_id = (($countries !== false) ? $countries['countries_id'] : $countries_id);
      $_SESSION['country'] = $countries_id;
    }

    $order = $paypal->set_order_object();
        
    $quotes = $paypal->get_shipping_data(true);
    $excluded_shipping = paypal_shipping_excluded_modules($paypal->code);
    $selected_shipping = false;

    $shipping_option = array();
    if (is_array($quotes) && count($quotes) > 0) {
      foreach ($quotes as $quote) {
        if (!isset($quote['error']) && !in_array($quote['id'], $excluded_shipping, true)) {
          foreach ($quote['methods'] as $methods) {
            if ($_SESSION['customers_status']['customers_status_show_price_tax'] == 0 || !isset($quote['tax'])) {
              $quote['tax'] = 0;
            }
            $methods['price'] = $xtPrice->xtcFormat($xtPrice->xtcAddTax($methods['cost'], $quote['tax'], false), false);						
  
            $selected = false;
            $id = sprintf("%u", crc32($quote['id'].'_'.$methods['id']));
            if ((isset($shipping_option_id) && $shipping_option_id == $id)
                || !isset($shipping_option_id)
                )
            {
              $selected = true;
              $shipping_option_id = $id;
            }          
            $shipping_option[] = array(
              'id' => $id,
              'amount' => array(
                'currency_code' => $_SESSION['currency'],
                'value' => sprintf($paypal->numberFormat, $methods['price'])
              ),
              'type' => 'SHIPPING',
              'label' => decode_htmlentities($paypal->encode_utf8($quote['module'].(($methods['title'] != '') ? ' ('.$methods['title'].')' : ''))),
              'selected' => $selected
            );
            
            if ($selected === true) {
              $selected_shipping = true;
              $_SESSION['shipping'] = array (
                'id' => $quote['id'].'_'.$methods['id'], 
                'title' => $quote['module'], 
                'cost' => $methods['cost']
              );
              $order = $paypal->set_order_object();
            }
          }
        }
      }
    }
    
    if ($paypal->order_requires_shipping($order) && !$selected_shipping) {
      if (isset($customer_id)) {
        $_SESSION['customer_id'] = $customer_id;
      }
      $_SESSION['shipping'] = false;
      return paypal_shipping_decline(empty($shipping_option) ? 'ADDRESS_ERROR' : 'METHOD_UNAVAILABLE');
    }

    $total = $order->info['total'];
    if (($_SESSION['customers_status']['customers_status_show_price_tax'] == 0 
         && $_SESSION['customers_status']['customers_status_add_tax_ot'] == 1
         ) || ($_SESSION['customers_status']['customers_status_show_price_tax'] == 0 
               && $_SESSION['customers_status']['customers_status_add_tax_ot'] == 0 
               && $order->delivery['country_id'] == STORE_COUNTRY
               )
        ) 
    {
      $total += $order->info['tax'];
    }
 
    if (isset($customer_id)) {
      $_SESSION['customer_id'] = $customer_id;
    }
     
    $response = array(
      'id' => $request['id'],
      'purchase_units' => array(
        array(
          'reference_id' => $request['purchase_units'][0]['reference_id'],
          'amount' => array(
            'currency_code' => $_SESSION['currency'],
            'value' => sprintf($paypal->numberFormat, $total),
          ),
          'shipping_options' => $shipping_option,
        )
      )
    );
        
    return $response;
  }
