<?php

/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/


chdir('../../');
include('includes/application_top.php');

// include needed classes
require_once(DIR_WS_CLASSES . 'order.php');
require_once(DIR_FS_EXTERNAL . 'paypal/classes/PayPalPaymentV2.php');


// shared guest-checkout callback for wallet cart flows
$allowed_wallet_payment_methods = array('paypalapplepay', 'paypalgooglepay');

$payment_method = (isset($_GET['payment_method'])
                   && is_string($_GET['payment_method'])
                   && in_array($_GET['payment_method'], $allowed_wallet_payment_methods, true)
                   ) ? $_GET['payment_method'] : '';
$session_payment_method = (isset($_SESSION['paypal']['payment_method'])
                           && is_string($_SESSION['paypal']['payment_method'])
                           ) ? $_SESSION['paypal']['payment_method'] : '';
$module_status = 'MODULE_PAYMENT_' . strtoupper($payment_method) . '_STATUS';
$module_installed = ($payment_method != ''
                     && defined('MODULE_PAYMENT_INSTALLED')
                     && in_array($payment_method . '.php', explode(';', MODULE_PAYMENT_INSTALLED), true)
                     );
$module_enabled = ($module_installed
                   && defined($module_status)
                   && strtolower(constant($module_status)) == 'true'
                   );

if ($payment_method == ''
    || $session_payment_method !== $payment_method
    || $module_enabled !== true
    )
{
    $log_payment_method = in_array($session_payment_method, $allowed_wallet_payment_methods, true)
                          ? $session_payment_method
                          : (in_array($payment_method, $allowed_wallet_payment_methods, true) ? $payment_method : 'paypalgooglepay');
    $paypal = new PayPalPaymentV2($log_payment_method);
    $paypal->LoggingManager->log('WARNING', 'Wallet callback aborted', array(
      'reason' => 'payment method mismatch or disabled module',
      'payment_method' => $payment_method,
      'session_payment_method' => $session_payment_method,
      'module_installed' => $module_installed,
      'module_enabled' => $module_enabled,
      'order_id' => (isset($_SESSION['paypal']['OrderID']) ? $_SESSION['paypal']['OrderID'] : null),
    ));
    PayPalPaymentBase::clear_wallet_checkout_state();
    xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, '', 'NONSSL'));
}

if ($payment_method != ''
    && isset($_SESSION['paypal'])
    && isset($_SESSION['paypal']['OrderID'])
    && isset($_SESSION['paypal']['contact']['shipping'])
    )
{
    $paypal = new PayPalPaymentV2($payment_method);
    $PayPalOrder = $paypal->GetOrder($_SESSION['paypal']['OrderID']);

    if (!is_object($PayPalOrder)
        || !isset($PayPalOrder->status)
        || !in_array($PayPalOrder->status, array('COMPLETED', 'APPROVED'), true)
        )
    {
      $paypal->LoggingManager->log('WARNING', 'Wallet callback aborted', array(
        'reason' => 'order status',
        'status' => ((is_object($PayPalOrder) && isset($PayPalOrder->status)) ? $PayPalOrder->status : null),
        'order_id' => $_SESSION['paypal']['OrderID'],
      ));
      PayPalPaymentBase::clear_wallet_checkout_state();
      xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'payment_error=' . $paypal->code, 'NONSSL'));
    }

    $requires_shipping = $paypal->order_requires_shipping();
    if ($requires_shipping === true) {
      $paypal_shipping = isset($PayPalOrder->purchase_units[0]->shipping)
                         ? $PayPalOrder->purchase_units[0]->shipping
                         : null;

      if (!is_object($paypal_shipping)
          || !isset($paypal_shipping->address)
          || trim((isset($paypal_shipping->name->full_name) ? $paypal_shipping->name->full_name : '')) == ''
          || trim((isset($paypal_shipping->address->address_line_1) ? $paypal_shipping->address->address_line_1 : '')) == ''
          || trim((isset($paypal_shipping->address->postal_code) ? $paypal_shipping->address->postal_code : '')) == ''
          || trim((isset($paypal_shipping->address->admin_area_2) ? $paypal_shipping->address->admin_area_2 : '')) == ''
          || trim((isset($paypal_shipping->address->country_code) ? $paypal_shipping->address->country_code : '')) == ''
          )
      {
        $paypal->LoggingManager->log('WARNING', 'Wallet callback aborted', array(
          'reason' => 'incomplete PayPal shipping address',
          'order_id' => $_SESSION['paypal']['OrderID'],
        ));
        PayPalPaymentBase::clear_wallet_checkout_state();
        xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'payment_error=' . $paypal->code, 'NONSSL'));
      }

      $shipping_address = $paypal->parse_address($paypal_shipping);
    } else {
      $shipping_address = $paypal->parse_contact($_SESSION['paypal']['contact']['shipping']);
    }
    $billing_address = (isset($_SESSION['paypal']['contact']['billing'])) ? $paypal->parse_contact($_SESSION['paypal']['contact']['billing']) : $shipping_address;

    $customers_data = array();
    foreach ($shipping_address as $key => $value) {
      $customers_data['delivery']['delivery_' . $key] = $value;
      $customers_data['plain'][$key] = $value;
    }
    foreach ($billing_address as $key => $value) {
      $customers_data['customers']['customers_' . $key] = $value;
      $customers_data['payment']['payment_' . $key] = $value;
    }
    $customers_data['info']['gender'] = '';
    $customers_data['info']['dob'] = '';
    $customers_data['info']['email_address'] = (isset($_SESSION['paypal']['contact']['shipping']['emailAddress'])) ? $_SESSION['paypal']['contact']['shipping']['emailAddress'] : '';
    $customers_data['info']['telephone'] = (isset($_SESSION['paypal']['contact']['shipping']['phoneNumber'])) ? $_SESSION['paypal']['contact']['shipping']['phoneNumber'] : '';
    $customers_data = $paypal->decode_utf8($customers_data);

    if (!isset($_SESSION['customer_id'])
        && defined('ACCOUNT_TELEPHONE_OPTIONAL')
        && ACCOUNT_TELEPHONE_OPTIONAL == 'false'
        && strlen($customers_data['info']['telephone']) < ENTRY_TELEPHONE_MIN_LENGTH
        )
    {
      $paypal->LoggingManager->log('WARNING', 'Wallet callback aborted', array(
        'reason' => 'missing required telephone',
        'order_id' => $_SESSION['paypal']['OrderID'],
      ));
      PayPalPaymentBase::clear_wallet_checkout_state();
      xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'payment_error=' . $paypal->code, 'NONSSL'));
    }

    // the order below drops products that are no longer available and gives the cart a new ID; dropped first, the
    // checks of the quote and of the cart see the cart the order is built from
    $_SESSION['cart']->get_products();

    // whether the sheet's quote belongs to this cart, decided before a guest account below gives the cart a new ID
    $wallet_quote = PayPalPaymentBase::wallet_quote_valid();

    if (!isset($_SESSION['customer_id'])
        && $customers_data['info']['email_address'] != ''
        )
    {
      // Wallet contact data originates in the browser and must not be used
      // for a passwordless login to an existing customer account.
      $paypal->create_account($customers_data, true);
    }

    if (!isset($_SESSION['customer_id'])
        || !isset($_SESSION['paypal']['cartID'])
        || $_SESSION['paypal']['cartID'] != $_SESSION['cart']->cartID
        )
    {
      $paypal->LoggingManager->log('WARNING', 'Wallet callback aborted', array(
        'reason' => 'customer/cart mismatch',
        'has_customer_id' => isset($_SESSION['customer_id']),
        'cart_id_match' => (isset($_SESSION['paypal']['cartID']) ? ($_SESSION['paypal']['cartID'] == $_SESSION['cart']->cartID) : null),
      ));
      PayPalPaymentBase::clear_wallet_checkout_state();
      xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'payment_error=' . $paypal->code, 'NONSSL'));
    }

    // the wallet paid, its sheet's shipping (ajax.php?ext=get_shipping_methods) becomes the one of the checkout;
    // without a quote for this cart the shipping page asks, a download-only cart gets none below
    if ($wallet_quote === true) {
      $_SESSION['shipping'] = $_SESSION['paypal']['shipping'];
    } else {
      unset($_SESSION['shipping']);
    }

    // sendto
    $_SESSION['sendto'] = $paypal->get_shipping_address($_SESSION['customer_id'], $customers_data['delivery']);
    $_SESSION['delivery_zone'] = $shipping_address['country_iso_code_2'];

    $order = new order();

    if ($order->content_type == 'virtual'
        || ($order->content_type == 'virtual_weight')
        || ($_SESSION['cart']->count_contents_virtual() == 0)
        )
    {
      $_SESSION['shipping'] = false;
      $_SESSION['sendto'] = false;
    } elseif ($order->delivery['country']['iso_code_2'] != '') {
      $_SESSION['delivery_zone'] = $order->delivery['country']['iso_code_2'];
      if (isset($order->delivery['delivery_zone']) && $order->delivery['delivery_zone'] != '') {
        $_SESSION['delivery_zone'] = $order->delivery['delivery_zone'];
      }
    }

    // register a random ID in the session to check throughout the checkout procedure
    // against alterations in the shopping cart contents
    $_SESSION['cartID'] = $_SESSION['cart']->cartID;

    // payment; a coverage from an earlier checkout would discard the paid wallet on the confirmation page
    $_SESSION['payment'] = $paypal->code;
    unset($_SESSION['credit_covers']);

    // billto
    $_SESSION['billto'] = $_SESSION['customer_default_address_id'];

    // as the payment page does it, a cart without shipping gets the billing address as delivery address; without
    // one the price class falls back to the customer's country in the session, old after an edit of the address
    if (!isset($_SESSION['sendto']) || $_SESSION['sendto'] == '') {
      $_SESSION['sendto'] = $_SESSION['billto'];
    }

    if ($order->billing['country']['iso_code_2'] != '') {
      $_SESSION['billing_zone'] = $order->billing['country']['iso_code_2'];
    }

    // paypal
    $_SESSION['paypal']['payment_modules'] = $paypal->code . '.php';
    if (isset($PayPalOrder->payer->payer_id)) {
      $_SESSION['paypal']['PayerID'] = $PayPalOrder->payer->payer_id;
    }

    $_SESSION['paypal']['wallet_express'] = true;

    // Apple Pay requires the order to complete straight from its payment sheet
    if ($paypal->code == 'paypalapplepay') {
      // without the confirmation page its payment module checks run here,
      // on an order that already knows the billing address
      $order = new order();
      if ($order->billing['country']['iso_code_2'] != '') {
        $_SESSION['billing_zone'] = $order->billing['country']['iso_code_2'];
      }

      require_once(DIR_WS_CLASSES . 'payment.php');
      $payment_modules = new payment($paypal->code);
      $payment_modules->update_status();

      if (!isset($GLOBALS[$paypal->code])
          || !is_object($GLOBALS[$paypal->code])
          || $GLOBALS[$paypal->code]->enabled !== true
          )
      {
        $paypal->LoggingManager->log('WARNING', 'Wallet callback aborted', array(
          'reason' => 'payment module not available for this customer',
          'order_id' => $_SESSION['paypal']['OrderID'],
        ));
        PayPalPaymentBase::clear_wallet_checkout_state();
        xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'payment_error=' . $paypal->code, 'NONSSL'));
      }

      xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PROCESS, '', 'SSL'));
    }

    // Google Pay continues to the confirmation page, which collects the
    // shop's mandatory confirmations before the order is created and captured
    xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_CONFIRMATION, 'conditions=true', 'SSL'));
} else {
    $paypal = new PayPalPaymentV2(($payment_method != '') ? $payment_method : 'paypalgooglepay');
    $paypal->LoggingManager->log('WARNING', 'Wallet callback aborted', array(
      'reason' => 'missing prerequisites',
      'payment_method' => $payment_method,
      'has_session_paypal' => isset($_SESSION['paypal']),
      'has_order_id' => isset($_SESSION['paypal']['OrderID']),
      'has_shipping_contact' => isset($_SESSION['paypal']['contact']['shipping']),
    ));
    PayPalPaymentBase::clear_wallet_checkout_state();
    xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, '', 'NONSSL'));
}
