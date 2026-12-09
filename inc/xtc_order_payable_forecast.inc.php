<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // what is left to pay on a fresh calculation of the cart with this payment method and, unless null, this choice of
  // the credit, as the checkout calculates it with a new order and new order total modules; the page keeps its order,
  // its module instances, its cart, its prices and its session
  function xtc_order_payable_forecast($payment, $credit = null) {
    global $order, $xtPrice, $PHP_SELF;

    require_once(DIR_FS_INC.'xtc_order_payable.inc.php');
    require_once(DIR_WS_CLASSES.'order.php');
    require_once(DIR_WS_CLASSES.'order_total.php');

    $page_session = $_SESSION;
    $page_self = $PHP_SELF;
    $page_price = get_object_vars($xtPrice);
    // the order and the order total and shipping modules the calculation instantiates anew
    $page_objects = array();
    foreach ($GLOBALS as $key => $value) {
      if (is_object($value)) {
        $page_objects[$key] = $value;
      }
    }

    try {
      $_SESSION['payment'] = $payment;
      if ($credit !== null) {
        $_SESSION['cot_gv'] = $credit;
      }
      // reading the products may drop some from the cart and the sums are cached in it
      if (isset($page_session['cart']) && is_object($page_session['cart'])) {
        $_SESSION['cart'] = clone $page_session['cart'];
      }
      // ot_payment adds the discount or surcharge of a method on every page but the payment page
      $PHP_SELF = FILENAME_CHECKOUT_PROCESS;
      $order = new order();
      $order_total_modules = new order_total();
      $order_total_modules->process();
      $payable = xtc_order_payable($order);
    } finally {
      foreach ($page_objects as $key => $value) {
        $GLOBALS[$key] = $value;
      }
      // a pickup address sets the tax rates of the order, the order total modules the price display
      foreach ($page_price as $key => $value) {
        $xtPrice->$key = $value;
      }
      $PHP_SELF = $page_self;
      $_SESSION = $page_session;
    }

    return $payable;
  }
