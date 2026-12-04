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
  require_once(DIR_FS_INC.'get_external_content.inc.php');
  require_once(DIR_FS_INC.'xtc_get_countries.inc.php');

  // include needed classes
  require_once(DIR_WS_CLASSES.'order.php');
  require_once(DIR_WS_CLASSES.'order_total.php');
  require_once(DIR_FS_EXTERNAL.'paypal/classes/PayPalPaymentV2.php');


  // PayPal's documented merchant decline for a callback it cannot fulfil
  function paypal_shipping_decline($issue) {
    http_response_code(422);

    return array(
      'name' => 'UNPROCESSABLE_ENTITY',
      'details' => array(
        array('issue' => $issue),
      ),
    );
  }


  // PayPal names no event in the callback, so the quoted address is what tells them apart
  function paypal_shipping_address_key($contact) {
    $parts = array();
    foreach (array('countryCode', 'postalCode', 'administrativeArea', 'locality') as $field) {
      $parts[] = (isset($contact[$field]) ? strtoupper(trim($contact[$field])) : '');
    }

    return implode('|', $parts);
  }


  // exclude_payment names the payment modules a shipping module rules out, this reads the pairs backwards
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
      if (!defined('MODULE_EXCLUDE_PAYMENT_PAYMENT_'.$i)
          || !defined('MODULE_EXCLUDE_PAYMENT_SHIPPING_'.$i)
          )
      {
        continue;
      }

      $payment_modules = explode(',', preg_replace("'[\r\n\s]+'", '', constant('MODULE_EXCLUDE_PAYMENT_PAYMENT_'.$i)));
      if (!in_array($payment_code, $payment_modules, true)) {
        continue;
      }

      $shipping_modules = explode(',', preg_replace("'[\r\n\s]+'", '', constant('MODULE_EXCLUDE_PAYMENT_SHIPPING_'.$i)));
      $excluded = array_merge($excluded, array_filter($shipping_modules));
    }

    return array_unique($excluded);
  }


  function get_shipping_methods() {
    global $order, $xtPrice;

    $request_json = get_external_content('php://input', 3, false);
    $request = json_decode($request_json, true);

    $paypal = new PayPalPaymentV2('paypalexpress');

    if (!isset($request['id'])
        || !isset($_SESSION['paypal']['OrderID'])
        || $_SESSION['paypal']['OrderID'] != $request['id']
        )
    {
      $paypal->LoggingManager->log('WARNING', 'Wallet get_shipping_methods aborted', array(
        'reason' => 'order id mismatch',
        'request_id' => (isset($request['id']) ? $request['id'] : null),
        'session_order_id' => (isset($_SESSION['paypal']['OrderID']) ? $_SESSION['paypal']['OrderID'] : null),
      ));
      return;
    }

    $session_backup = array();
    foreach (array('customer_id', 'sendto', 'billto', 'country_zone') as $session_key) {
      if (array_key_exists($session_key, $_SESSION)) {
        $session_backup[$session_key] = $_SESSION[$session_key];
      }
    }

    // the coupon as the checkout has it, the order totals of the quote may drop it for this request
    $quote_cc_id = (isset($_SESSION['cc_id']) ? $_SESSION['cc_id'] : null);

    $wallet_session = null;
    // only a quote whose calculation completed becomes the wallet's, a failed one gives the country back
    $quote_calculated = false;
    $quote_country = (array_key_exists('country', $_SESSION) ? array('country' => $_SESSION['country']) : array());
    try {
      unset($_SESSION['customer_id']);
      unset($_SESSION['sendto']);
      unset($_SESSION['billto']);
      unset($_SESSION['country_zone']);

      // a wallet quotes with its own payment method, its shipping stays apart from a running checkout
      if (isset($_SESSION['paypal']['payment_method'])
          && in_array($_SESSION['paypal']['payment_method'], array('paypalapplepay', 'paypalgooglepay'), true)
          )
      {
        // the price class is built below, once the sheet's address is known
        $wallet_session = PayPalPaymentBase::begin_wallet_context($_SESSION['paypal']['payment_method'], false);
      }

      // only PayPal's own callback understands a decline response, the wallets expect a purchase unit
      $is_paypal_callback = false;

      // a failed address must not count as quoted, otherwise its retry looks like an option event
      $quoted_address = isset($_SESSION['paypal']['contact']['shipping_quoted_address'])
                        && is_array($_SESSION['paypal']['contact']['shipping_quoted_address'])
                        ? $_SESSION['paypal']['contact']['shipping_quoted_address']
                        : array();

      // the address of the previous call, so that a return to an earlier one still reads as a change
      $previous_address = isset($_SESSION['paypal']['contact']['shipping_quote'])
                          && is_array($_SESSION['paypal']['contact']['shipping_quote'])
                          ? $_SESSION['paypal']['contact']['shipping_quote']
                          : array();

      // the address whose own address event was declined, so that its retry keeps that event
      $declined_address = isset($_SESSION['paypal']['contact']['shipping_declined_address'])
                          && is_array($_SESSION['paypal']['contact']['shipping_declined_address'])
                          ? $_SESSION['paypal']['contact']['shipping_declined_address']
                          : array();

      if (isset($request['shipping_contact']) && is_array($request['shipping_contact'])) {
        // Apple Pay / Google Pay post the wallet contact shape
        $_SESSION['paypal']['contact']['shipping_quote'] = $request['shipping_contact'];
      } elseif (isset($request['shipping_address']) && is_array($request['shipping_address'])) {
        // PayPal's server-side shipping callback posts its own address shape
        $is_paypal_callback = true;
        $_SESSION['paypal']['contact']['shipping_quote'] = $paypal->callback_address_to_contact($request['shipping_address']);
      }

      $shipping_contact = isset($_SESSION['paypal']['contact']['shipping_quote'])
                          && is_array($_SESSION['paypal']['contact']['shipping_quote'])
                          ? $_SESSION['paypal']['contact']['shipping_quote']
                          : array();
      $country_code = isset($shipping_contact['countryCode']) ? trim($shipping_contact['countryCode']) : '';
      $postcode = isset($shipping_contact['postalCode']) ? trim($shipping_contact['postalCode']) : '';

      // only the country is load bearing here, countries without a postal code system stay quotable
      if ($country_code == '') {
        $paypal->LoggingManager->log('WARNING', 'Wallet get_shipping_methods aborted', array(
          'reason' => 'missing country code',
          'postcode' => $postcode,
        ));
        return;
      }

      $shipping_contact['countryCode'] = strtoupper($country_code);
      $shipping_contact['postalCode'] = $postcode;
      $_SESSION['paypal']['contact']['shipping_quote'] = $shipping_contact;

      // an option event has to match both the last successful quote and the call before it,
      // and must never be an address whose own address event was already declined
      $current_key = paypal_shipping_address_key($shipping_contact);
      $address_changed = ($current_key !== paypal_shipping_address_key($quoted_address)
                          || $current_key !== paypal_shipping_address_key($previous_address)
                          || $current_key === paypal_shipping_address_key($declined_address));

      // parse_contact() resolves the iso code without looking at the country status, so check it here.
      // without this a disabled destination silently quotes for STORE_COUNTRY further down
      $shipping_address = $paypal->parse_contact($shipping_contact);
      if (empty($shipping_address['country_id'])
          || xtc_get_countriesList($shipping_address['country_id']) === false
          )
      {
        $paypal->LoggingManager->log('WARNING', 'Wallet get_shipping_methods aborted', array(
          'reason' => 'unknown or disabled country',
          'country_code' => $shipping_contact['countryCode'],
          'country_id' => (isset($shipping_address['country_id']) ? $shipping_address['country_id'] : null),
        ));
        return ($is_paypal_callback === true) ? paypal_shipping_decline('COUNTRY_ERROR') : null;
      }
      $_SESSION['country'] = $shipping_address['country_id'];

      if (isset($request['shipping_option'])
          && is_array($request['shipping_option'])
          && isset($request['shipping_option']['id'])
          && is_scalar($request['shipping_option']['id'])
          )
      {
        $shipping_option_id = (string)$request['shipping_option']['id'];
      }

      $countries_id = STORE_COUNTRY;
      if (isset($_SESSION['customer_country_id'])) {
        $countries = xtc_get_countriesList($_SESSION['customer_country_id']);
        if ($countries !== false) {
          $countries_id = $countries['countries_id'];
        }
      }

      // the destination is known active by now, so this resolves rather than substitutes it
      if (isset($_SESSION['country'])) {
        $countries = xtc_get_countriesList($_SESSION['country']);
        $countries_id = (($countries !== false) ? $countries['countries_id'] : $countries_id);
        $_SESSION['country'] = $countries_id;
      }

      // the region has to be known before prices, taxes and totals are calculated; the finally block removes it
      if (!empty($shipping_address['zone_id'])) {
        $_SESSION['country_zone'] = array(
          'country_id' => $_SESSION['country'],
          'zone_id' => (int)$shipping_address['zone_id'],
        );
      }

      // reinitialize the price class to get the correct prices
      $xtPrice = new xtcPrice($_SESSION['currency'], $_SESSION['customers_status']['customers_status_id']);
      $_SESSION['cart']->calculate();

      // a wallet quotes its shipping like the shipping page, before a payment is chosen; what the order totals
      // change without a shipping yet, like a coupon below its minimum, stays out of the totals below
      $quote_keys = array_merge(array('payment'), PayPalPaymentBase::order_total_keys());
      $quote_session = null;
      if (is_array($wallet_session)) {
        $quote_session = PayPalPaymentBase::save_session_keys($quote_keys);
        unset($_SESSION['payment']);
      }

      $order = $paypal->apply_address_to_delivery($paypal->set_order_object(), $shipping_address);

      $quotes = $paypal->get_shipping_data(true);

      if (is_array($quote_session)) {
        PayPalPaymentBase::restore_session_keys($quote_keys, $quote_session);
      }

      // the payment method is fixed before the buyer picks a shipping option, so offer no excluded one
      $payment_code = ((isset($_SESSION['paypal']['payment_method'])) ? $_SESSION['paypal']['payment_method'] : $paypal->code);
      $excluded_shipping = paypal_shipping_excluded_modules($payment_code);

      $shipping_option = array();
      $shipping_session = array();
      if (is_array($quotes) && count($quotes) > 0) {
        foreach ($quotes as $quote) {
          if (!isset($quote['error'])
              && !in_array($quote['id'], $excluded_shipping, true)
              )
          {
            foreach ($quote['methods'] as $methods) {
              // a method without cost would reach PayPal as a free option
              if (!isset($methods['cost'])) {
                continue;
              }
              if ($_SESSION['customers_status']['customers_status_show_price_tax'] == 0 || !isset($quote['tax'])) {
                $quote['tax'] = 0;
              }
              $methods['price'] = $xtPrice->xtcFormat($xtPrice->xtcAddTax($methods['cost'], $quote['tax'], false), false);

              $id = sprintf("%u", crc32($quote['id'].'_'.$methods['id']));
              $shipping_option[] = array(
                'id' => $id,
                'amount' => array(
                  'currency_code' => $_SESSION['currency'],
                  'value' => sprintf($paypal->numberFormat, $methods['price'])
                ),
                'type' => 'SHIPPING',
                'label' => decode_htmlentities($paypal->encode_utf8($quote['module'].(($methods['title'] != '') ? ' ('.$methods['title'].')' : ''))),
                'selected' => false
              );

              $shipping_session[$id] = array(
                'id' => $quote['id'].'_'.$methods['id'],
                'title' => $quote['module'],
                'cost' => $methods['cost']
              );
            }
          }
        }
      }

      if (empty($shipping_option)) {
        // a cart with nothing to ship has no options by design, that is not an unserviceable address
        $requires_shipping = $paypal->order_requires_shipping($order);

        $paypal->LoggingManager->log('INFO', 'Wallet get_shipping_methods no options', array(
          'country' => (isset($_SESSION['country']) ? $_SESSION['country'] : null),
          'requires_shipping' => $requires_shipping,
        ));

        // the address cannot be served, do not keep quoting the method picked for the previous one.
        // the last successfully quoted address stays as it is, a retry has to stay the same event
        $_SESSION['shipping'] = false;
        $order = $paypal->apply_address_to_delivery($paypal->set_order_object(), $shipping_address);
        $quote_calculated = true;

        if ($is_paypal_callback === true && $requires_shipping === true) {
          $issue = ($address_changed === false && isset($shipping_option_id)) ? 'METHOD_UNAVAILABLE' : 'ADDRESS_ERROR';
          if ($issue == 'ADDRESS_ERROR') {
            $_SESSION['paypal']['contact']['shipping_declined_address'] = $shipping_contact;
          }

          return paypal_shipping_decline($issue);
        }
      } else {
        // a previously chosen method can be gone after an address change, fall back to the first one
        if (!isset($shipping_option_id) || !isset($shipping_session[$shipping_option_id])) {
          if (isset($shipping_option_id)) {
            $paypal->LoggingManager->log('INFO', 'Wallet get_shipping_methods option unavailable', array(
              'requested' => $shipping_option_id,
              'available' => implode(', ', array_keys($shipping_session)),
            ));

            // the buyer picked this method for this very address, do not quietly swap it for another
            if ($is_paypal_callback === true && $address_changed === false) {
              return paypal_shipping_decline('METHOD_UNAVAILABLE');
            }
          }
          $shipping_option_id = $shipping_option[0]['id'];
        }

        foreach ($shipping_option as $key => $option) {
          $shipping_option[$key]['selected'] = ($option['id'] == $shipping_option_id);
        }

        $_SESSION['shipping'] = $shipping_session[$shipping_option_id];
        $order = $paypal->apply_address_to_delivery($paypal->set_order_object(), $shipping_address);
        $quote_calculated = true;
        $_SESSION['paypal']['contact']['shipping_quoted_address'] = $shipping_contact;
        unset($_SESSION['paypal']['contact']['shipping_declined_address']);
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

      return array(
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
    } finally {
      // the customer and the addresses come back also when the wallet context fails to end
      try {
        if (is_array($wallet_session)) {
          // the checkout takes the shipping chosen in the sheet only once the wallet paid; its zone stays with it,
          // a shipping module limited to some zones is loaded only for an allowed one
          if ($quote_calculated === true
              && isset($_SESSION['paypal'])
              && is_array($_SESSION['paypal'])
              )
          {
            foreach (array('shipping', 'delivery_zone') as $wallet_key) {
              if (array_key_exists($wallet_key, $_SESSION)) {
                $_SESSION['paypal'][$wallet_key] = $_SESSION[$wallet_key];
              }
            }
            // the quote holds for the cart and the coupon it was calculated with, also after a cart change in the
            // open sheet; a coupon changes the subtotal of price based shipping tiers
            if (array_key_exists('shipping', $_SESSION)) {
              $_SESSION['paypal']['shipping_cartID'] = $_SESSION['cart']->cartID;
              $_SESSION['paypal']['shipping_cc_id'] = $quote_cc_id;
            }
          }
          // a failed calculation keeps the last quote together with the country it was quoted for
          if ($quote_calculated !== true) {
            unset($_SESSION['country']);
            if (array_key_exists('country', $quote_country)) {
              $_SESSION['country'] = $quote_country['country'];
            }
          }
          PayPalPaymentBase::end_wallet_context($wallet_session);
        }
      } finally {
        foreach (array('customer_id', 'sendto', 'billto', 'country_zone') as $session_key) {
          unset($_SESSION[$session_key]);
          if (array_key_exists($session_key, $session_backup)) {
            $_SESSION[$session_key] = $session_backup[$session_key];
          }
        }
      }
    }
  }
