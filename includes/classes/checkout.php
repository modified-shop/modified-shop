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
   * The checkout of the current session, kept in the session keys of today.
   *
   * The class has no data of its own. Every method reads or writes $_SESSION, so code that
   * still uses the keys directly sees the same values as code that uses this class.
   * A value that is not scalar, such as an array from POST data, counts as not set when it is
   * read, and a setter given one removes the key. The shipping key holds an array and follows
   * get_shipping_state() instead.
   */
  class checkout {

    // forms of $_SESSION['shipping'], they say what is stored, not whether the cart needs shipping
    const SHIPPING_OPEN = 'open';         // not set, nothing chosen
    const SHIPPING_NONE = 'none';         // false: no shipping stored, as for a virtual cart; methods may still be offered
    const SHIPPING_PENDING = 'pending';   // '': placeholder of the PayPal and Klarna flows, nothing selected
    const SHIPPING_SELECTED = 'selected'; // array with id, title and cost

    /**
     * Address book id of the delivery address
     *
     * @return integer|boolean|null false as the shop stores it for a virtual cart, null if none is chosen
     */
    function get_delivery_address() {
      if (!isset($_SESSION['sendto'])) {
        return null;
      }
      if ($_SESSION['sendto'] === false) {
        return false;
      }
      if (!is_scalar($_SESSION['sendto'])) {
        return null;
      }
      return (int)$_SESSION['sendto'];
    }

    /**
     * @param integer|false $address_book_id false for an order without delivery address
     */
    function set_delivery_address($address_book_id) {
      if ($address_book_id === false) {
        $this->set_no_delivery_address();
        return;
      }
      if (!is_scalar($address_book_id)) {
        unset($_SESSION['sendto']);
        return;
      }
      $_SESSION['sendto'] = (int)$address_book_id;
    }

    /**
     * Marks an order without delivery address, as for a virtual cart
     */
    function set_no_delivery_address() {
      $_SESSION['sendto'] = false;
    }

    function clear_delivery_address() {
      unset($_SESSION['sendto']);
    }

    /**
     * Address book id of the billing address
     *
     * @return integer|null null if none is chosen
     */
    function get_billing_address() {
      if (!isset($_SESSION['billto']) || !is_scalar($_SESSION['billto'])) {
        return null;
      }
      return (int)$_SESSION['billto'];
    }

    /**
     * @param integer $address_book_id
     */
    function set_billing_address($address_book_id) {
      if (!is_scalar($address_book_id)) {
        unset($_SESSION['billto']);
        return;
      }
      $_SESSION['billto'] = (int)$address_book_id;
    }

    function clear_billing_address() {
      unset($_SESSION['billto']);
    }

    /**
     * Which form the shipping key has
     *
     * Any other value counts as open, for example a shipping id without a quote.
     *
     * @return string one of the SHIPPING_* constants
     */
    function get_shipping_state() {
      if (!isset($_SESSION['shipping'])) {
        return self::SHIPPING_OPEN;
      }
      if ($_SESSION['shipping'] === false) {
        return self::SHIPPING_NONE;
      }
      if ($_SESSION['shipping'] === '') {
        return self::SHIPPING_PENDING;
      }
      if (is_array($_SESSION['shipping'])
          && isset($_SESSION['shipping']['id'])
          && isset($_SESSION['shipping']['title'])
          && isset($_SESSION['shipping']['cost'])
          )
      {
        return self::SHIPPING_SELECTED;
      }
      return self::SHIPPING_OPEN;
    }

    /**
     * The selected shipping as stored
     *
     * @return array|null array with id, title and cost, null unless the state is SHIPPING_SELECTED
     */
    function get_shipping() {
      if ($this->get_shipping_state() != self::SHIPPING_SELECTED) {
        return null;
      }
      return $_SESSION['shipping'];
    }

    /**
     * @param array $shipping id, title and cost
     */
    function set_shipping($shipping) {
      if (!is_array($shipping)) {
        unset($_SESSION['shipping']);
        return;
      }
      $_SESSION['shipping'] = $shipping;
    }

    function set_no_shipping() {
      $_SESSION['shipping'] = false;
    }

    function set_shipping_pending() {
      $_SESSION['shipping'] = '';
    }

    function clear_shipping() {
      unset($_SESSION['shipping']);
    }

    /**
     * Class name of the payment module
     *
     * @return string|null 'no_payment' if the credit covers the order, null if none is chosen
     */
    function get_payment() {
      if (!isset($_SESSION['payment']) || !is_scalar($_SESSION['payment'])) {
        return null;
      }
      return (string)$_SESSION['payment'];
    }

    /**
     * @param string $payment class name of the payment module
     */
    function set_payment($payment) {
      if (!is_scalar($payment)) {
        unset($_SESSION['payment']);
        return;
      }
      $_SESSION['payment'] = (string)$payment;
    }

    function clear_payment() {
      unset($_SESSION['payment']);
    }

    /**
     * @return string|null null if none is stored
     */
    function get_comments() {
      if (!isset($_SESSION['comments']) || !is_scalar($_SESSION['comments'])) {
        return null;
      }
      return (string)$_SESSION['comments'];
    }

    /**
     * @param string $comments prepared input
     */
    function set_comments($comments) {
      if (!is_scalar($comments)) {
        unset($_SESSION['comments']);
        return;
      }
      $_SESSION['comments'] = (string)$comments;
    }

    function clear_comments() {
      unset($_SESSION['comments']);
    }

    /**
     * @return integer|null id of the redeemed coupon
     */
    function get_coupon_id() {
      if (!isset($_SESSION['cc_id']) || !is_scalar($_SESSION['cc_id'])) {
        return null;
      }
      return (int)$_SESSION['cc_id'];
    }

    /**
     * The key of the running checkout attempt, today the payment nonce
     *
     * @return string|null
     */
    function get_attempt_key() {
      if (!isset($_SESSION['payment_nonce']) || !is_scalar($_SESSION['payment_nonce'])) {
        return null;
      }
      return (string)$_SESSION['payment_nonce'];
    }

    /**
     * The order the running attempt created
     *
     * @return integer|null
     */
    function get_order_id() {
      if (!isset($_SESSION['tmp_oID']) || !is_numeric($_SESSION['tmp_oID'])) {
        return null;
      }
      return (int)$_SESSION['tmp_oID'];
    }

    /**
     * @param integer $orders_id
     */
    function set_order_id($orders_id) {
      // the same check as get_order_id(), so an empty value is not stored as order 0
      if (!is_numeric($orders_id)) {
        unset($_SESSION['tmp_oID']);
        return;
      }
      $_SESSION['tmp_oID'] = (int)$orders_id;
    }

    function clear_order_id() {
      unset($_SESSION['tmp_oID']);
    }

    /**
     * Drops addresses, shipping, payment and zones, as clear_checkout_session() does
     */
    function clear_selection() {
      require_once(DIR_FS_INC.'clear_checkout_session.inc.php');
      clear_checkout_session();
    }

  }
