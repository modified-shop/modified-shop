<?php
/* modified eCommerce Shopsoftware. Released under the GNU General Public License. */

function xtc_check_address_country($address_book_id, $customers_id) {
  $query = xtc_db_query("SELECT c.countries_id
                            FROM " . TABLE_ADDRESS_BOOK . " ab
                            JOIN " . TABLE_COUNTRIES . " c
                              ON c.countries_id = ab.entry_country_id AND c.status = '1'
                           WHERE ab.customers_id = '" . (int)$customers_id . "'
                             AND ab.address_book_id = '" . (int)$address_book_id . "'");

  return ($query !== false && xtc_db_num_rows($query) == 1);
}

function xtc_forget_checkout_shipping_address() {
  unset($_SESSION['sendto'], $_SESSION['shipping'], $_SESSION['delivery_zone']);
  if (!empty($_SESSION['paypal']['PayerID'])) {
    $_SESSION['shipping'] = '';
  }
}

function xtc_checkout_shipping_country_error() {
  return defined('ERROR_CHECKOUT_SHIPPING_COUNTRY_DISABLED')
         ? ERROR_CHECKOUT_SHIPPING_COUNTRY_DISABLED
         : 'We do not ship to the country of the selected shipping address. Please choose another address.';
}
