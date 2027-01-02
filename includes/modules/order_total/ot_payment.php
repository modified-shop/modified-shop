<?php
/* -----------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------

   based on:
   - Andreas Zimmermann / IT eSolutions http://www.it-esolutions.de
     Copyright (c) 2004 IT eSolutions
   - v. 1.9 (c) by rpa-com.de
    FIX: falsche Steuerberechnung
   - v. 1.8 (c) by rpa-com.de
     FIX: falsche Anzeige von Rabatt/Zuschlag in checkout_payment.php
   - v. 1.7 (c) by rpa-com.de
     Add: Anzeige bei der Zahlungsauswahl JA/NEIN
          Anzeigeart bei Zahlungsauswahl  STANDARD/PREIS
   - v. 1.6 (c) by rpa-com.de
     Fix: falsche Steuerberechnung
   - ot_payment.php
     Estelco - Ebusiness & more http://www.estelco.de
     Copyright (c) 2007 Estelco

   -----------------------------------------------------------
         Released under the GNU General Public License
   -----------------------------------------------------------*/

class ot_payment {

  var $code;
  var $title;
  var $description;
  var $enabled;
  var $sort_order;
  var $output;
  var $_check;

  var $num_payment;
  var $include_shipping;
  var $include_tax;
  var $calculate_tax;
  var $tax_class;
  var $amount;
  var $tax_base;
  var $original_total;
  var $discount;
  var $amounts;
  var $tax_amounts;
  var $show_in_checkout_payment;
  var $show_type;
  var $percentage;
  var $payment;
  var $billing_zone;

  function __construct() {
    global $order;
    
    $this->code = 'ot_payment';
    $this->num_payment = defined('MODULE_ORDER_TOTAL_PAYMENT_NUMBER') ? (int)MODULE_ORDER_TOTAL_PAYMENT_NUMBER : 0;
    $this->title = defined('MODULE_ORDER_TOTAL_PAYMENT_TITLE') ? MODULE_ORDER_TOTAL_PAYMENT_TITLE : '';
    $this->description = defined('MODULE_ORDER_TOTAL_PAYMENT_DESCRIPTION') ? MODULE_ORDER_TOTAL_PAYMENT_DESCRIPTION : '';
    $this->enabled = (defined('MODULE_ORDER_TOTAL_PAYMENT_STATUS') && MODULE_ORDER_TOTAL_PAYMENT_STATUS == 'true') ? true : false;
    $this->sort_order = defined('MODULE_ORDER_TOTAL_PAYMENT_SORT_ORDER') ? MODULE_ORDER_TOTAL_PAYMENT_SORT_ORDER : '';
    $this->include_shipping = defined('MODULE_ORDER_TOTAL_PAYMENT_INC_SHIPPING') ? MODULE_ORDER_TOTAL_PAYMENT_INC_SHIPPING : '';
    $this->include_tax = defined('MODULE_ORDER_TOTAL_PAYMENT_INC_TAX') ? MODULE_ORDER_TOTAL_PAYMENT_INC_TAX : '';
    $this->calculate_tax = defined('MODULE_ORDER_TOTAL_PAYMENT_CALC_TAX') ? MODULE_ORDER_TOTAL_PAYMENT_CALC_TAX : '';
    $this->tax_class = defined('MODULE_ORDER_TOTAL_PAYMENT_TAX_CLASS') ? MODULE_ORDER_TOTAL_PAYMENT_TAX_CLASS : '';
    $this->output = array();
    $this->amount = 0;
    $this->tax_base = 0;
    $this->original_total = 0;
    $this->discount = array();
    $this->amounts = array();
    $this->tax_amounts = array();
    $this->show_in_checkout_payment = defined('MODULE_ORDER_TOTAL_PAYMENT_SHOW_IN_CHECKOUT_PAYMENT') && MODULE_ORDER_TOTAL_PAYMENT_SHOW_IN_CHECKOUT_PAYMENT == 'true' ? true : false;
    $this->show_type = defined('MODULE_ORDER_TOTAL_PAYMENT_SHOW_TYPE') ? MODULE_ORDER_TOTAL_PAYMENT_SHOW_TYPE : '';

    if ($this->check() > 0) {      
      $check_zones_query = xtc_db_query("SELECT * FROM " . TABLE_CONFIGURATION . " WHERE configuration_key LIKE 'MODULE_ORDER_TOTAL_PAYMENT_PERCENTAGE%'");
      $check_zones_rows = xtc_db_num_rows($check_zones_query);

      if ($check_zones_rows != $this->num_payment) {
        $this->install_numbers($check_zones_rows);
      }
    }

    // Rabattfelder
    if ($this->enabled) {
      for ($k=1; $k<=$this->num_payment; $k++) {
        if (defined('MODULE_ORDER_TOTAL_PAYMENT_PERCENTAGE' . $k)
            && defined('MODULE_ORDER_TOTAL_PAYMENT_TYPE' . $k)
            )
        {
          $this->percentage[$k] = constant('MODULE_ORDER_TOTAL_PAYMENT_PERCENTAGE' . $k);
          $this->payment[$k] = constant('MODULE_ORDER_TOTAL_PAYMENT_TYPE' . $k);
        }
      }
    }
    
    $this->billing_zone = '';
    if (isset($order) 
        && is_object($order) 
        && isset($order->billing['country']) 
        && is_array($order->billing['country']) 
        && isset($order->billing['country']['iso_code_2'])
        )
    {
      $this->billing_zone = $order->billing['country']['iso_code_2'];
    }
    if (isset($_SESSION['billing_zone'])) {
      $this->billing_zone = $_SESSION['billing_zone'];
    }
  }

  function process() {
    global $order, $xtPrice, $PHP_SELF;

    $this->tax_amounts = array();
    $allowed_zones = explode(',', MODULE_ORDER_TOTAL_PAYMENT_ALLOWED);

    if ($this->enabled && (in_array($this->billing_zone, $allowed_zones) == true || MODULE_ORDER_TOTAL_PAYMENT_ALLOWED == '')) {
      $this->xtc_order_total();
      $this->calculate_credit();
      if (basename($PHP_SELF) != FILENAME_CHECKOUT_PAYMENT && isset($this->discount['sum']) && $this->discount['sum']!=0) {
        for ($i=1; $i<=$this->num_payment; $i++) {
          if (isset($this->discount['amount' . $i]) && $this->discount['amount' . $i]!=0) {
            $this->output[] = array('title' => (($this->discount['pro' . $i] != 0.0) ? number_format(abs($this->discount['pro' . $i]), 2, $xtPrice->currencies[$_SESSION['currency']]['decimal_point'], '') . ' % ' .
                                               (($this->discount['fee' . $i] != 0) ? (($this->discount['pro' . $i] != 0.0) ? ' +' : '') . $xtPrice->xtcFormat(abs($this->discount['fee' . $i]), true) . ' ' : '') : '') .
                                               (($this->discount['amount' . $i] < 0) ? MODULE_ORDER_TOTAL_PAYMENT_DISCOUNT : MODULE_ORDER_TOTAL_PAYMENT_FEE) . ':',
                                    'text' => ($this->discount['amount' . $i] < 0) ? '<span class="color_ot_total">' . $xtPrice->xtcFormat($this->discount['amount' . $i], true).'</span>' : $xtPrice->xtcFormat($this->discount['amount' . $i], true),
                                    'value' => $this->discount['amount' . $i]
                                    );
            $this->tax_amounts[] = $this->discount['tax' . $i];
            $order->info['payment_tax_shown'] = false; // until ot_tax runs after it
                                    
            $order->info['subtotal'] += $this->discount['amount' . $i];
            $order->info['total'] += $this->discount['amount' . $i];
          }
        }
      }
    }
  }

  function calculate_credit($payment = '') {
    global $order, $xtPrice, $PHP_SELF;

    $discount = array();
    $values = array();

    if ($payment == '' && isset($_SESSION['payment'])) {
      $payment = $_SESSION['payment'];
    }
    
    list($shipping_tax, $tod_shipping) = $this->get_shipping_tax();

    for ($j=1; $j<=$this->num_payment; $j++) {
      $do = false;
      $tod_amount = 0;
      if (strpos($this->percentage[$j], "|") !== false) {
        $strings = explode('|', $this->percentage[$j]);
        $allowed_zones = explode(',', $strings[0]);
        if (!in_array($this->billing_zone, $allowed_zones) == true && $strings[0] != '00') {
          continue;
        }
        $string = $strings[1];
      } else {
        $string = $this->percentage[$j];
      }
      
      $discount_table = (preg_split("/[:,]/" , $string));
      if (count($discount_table) % 2 == 0) {
        for ($i=0; $i<sizeof($discount_table); $i+=2) {
          $discount_table[$i] = $xtPrice->xtcCalculateCurr($discount_table[$i]);
          if (round($this->amount, 2) >= $discount_table[$i]) {
            $values[$j]['minimum'] = $discount_table[$i];
            $fees = preg_split('/&/', $discount_table[$i+1]);
            $values[$j]['percent'] = ((isset($fees[0])) ? $fees[0] : '');
            $values[$j]['fee'] = ((isset($fees[1]) && $fees[1] != '') ? $xtPrice->xtcCalculateCurr($fees[1]) : 0);
          } else {
            break;
          }
        }
      }
      
      if (isset($values[$j]['minimum']) && round($this->amount, 2) >= $values[$j]['minimum']) {
        $od_amount = 0;
        $table = preg_split("/[,]/" , $this->payment[$j]);
        for ($i = 0; $i < count($table); $i++) {
          if ($payment == $table[$i]) $do = true;
        }
        if ($do) {
          $values[$j]['discount'] = $this->get_discount($this->amount, $values[$j]['percent']) + $values[$j]['fee'];
          // Calculate tax reduction if necessary
          // the payment page adds no discount or surcharge to the order, so its tax stays as well
          if ($this->calculate_tax == 'true' && $this->tax_base != 0 && basename($PHP_SELF) != FILENAME_CHECKOUT_PAYMENT) {
            //Reduzierung/Aufschlag Faktor berechnen
            $discount = ($this->tax_base - $values[$j]['discount']) / $this->tax_base;
            // Calculate tax group deductions
            foreach ($order->info['tax_groups'] as $key => $value) {
              //Steuerantei der Versandkosten wenn notwendig entfernen 
              $value -= ((strpos($key, $shipping_tax . '%')) ? $tod_shipping : 0 );
              $god_amount = $value * $discount  - $value;
              $order->info['tax_groups'][$key] += $god_amount; //Steuergruppe korrigieren
              $tod_amount += $god_amount; //hier wird die Steuer aufaddiert
            }
            // Calculate main tax reduction
            $order->info['tax'] += $tod_amount;
          }
          $values[$j]['discount'] = $this->get_discount($this->amount, $values[$j]['percent']) + $values[$j]['fee'];
        }
      }
      ((!isset($this->discount['sum'])) ? $this->discount['sum'] = 0 : '');
      ((!isset($this->discount['amount' . $j])) ? $this->discount['amount' . $j] = 0 : '');
      ((!isset($this->discount['pro' . $j])) ? $this->discount['pro' . $j] = 0 : '');
      ((!isset($this->discount['fee' . $j])) ? $this->discount['fee' . $j] = 0 : '');
      
      $this->discount['sum'] -= ((isset($values[$j]['discount'])) ? $values[$j]['discount'] : 0);
      $this->discount['amount' . $j] = ((isset($values[$j]['discount'])) ? -$values[$j]['discount'] : 0);
      $this->discount['tax' . $j] = $tod_amount;
      $this->discount['pro' . $j] = ((isset($values[$j]['percent'])) ? $values[$j]['percent'] : 0);
      $this->discount['fee' . $j] = ((isset($values[$j]['fee'])) ? $values[$j]['fee'] : 0);
      if ($do && MODULE_ORDER_TOTAL_PAYMENT_BREAK != 'true') {
        break;
      }
    }
  }

  function get_shipping_tax() {
    global $order;

    //Steuerkorrektur für Berechnung ohne Versandkosten
    $shipping_tax = 0;
    if ($this->include_shipping == 'false' && $order->info['shipping_class']) {
      $shipping_modul = explode('_',$order->info['shipping_class']);
      $shipping_tax_class = 0;
      $tax_constant = (($shipping_modul[0] == 'free') ? 'MODULE_ORDER_TOTAL_SHIPPING' : 'MODULE_SHIPPING_'.strtoupper($shipping_modul[0])).'_TAX_CLASS';
      if (defined($tax_constant)) {
        $shipping_tax_class = constant($tax_constant);
      }
      $shipping_tax = xtc_get_tax_rate($shipping_tax_class, $order->delivery['country']['id'], $order->delivery['zone_id']);
      if ($_SESSION['customers_status']['customers_status_show_price_tax'] && !$_SESSION['customers_status']['customers_status_add_tax_ot']) {
        $tod_shipping = $order->info['shipping_cost'] / (100 + $shipping_tax) * $shipping_tax;
      } else {
        $tod_shipping = $order->info['shipping_cost'] / 100 * $shipping_tax;
      }
    } else {
      $tod_shipping = 0;
    }

    // Fix shipping tax (web28), ot_shipping adds none if ot_tax is off
    if ($this->sort_order < MODULE_ORDER_TOTAL_SHIPPING_SORT_ORDER
        || !defined('MODULE_ORDER_TOTAL_TAX_STATUS')
        || MODULE_ORDER_TOTAL_TAX_STATUS != 'true'
        )
    {
      $tod_shipping = 0;
    }

    return array($shipping_tax, $tod_shipping);
  }

  function xtc_order_total() {
    global $order, $xtPrice;
  
    $this->amounts['total'] = 0;

    $order_total = $order->info['total'];
    $shipping_cost = $order->info['shipping_cost'];
        
    if ($this->include_shipping == 'false') $order_total -= $shipping_cost;
    // Check if gift voucher is in cart and adjust total
    $products = $_SESSION['cart']->get_products();
    for ($i=0; $i<sizeof($products); $i++) {
      $t_prid = xtc_get_prid($products[$i]['id']);
      $gv_query = xtc_db_query("SELECT products_price, 
                                       products_tax_class_id, 
                                       products_model 
                                  FROM " . TABLE_PRODUCTS . " 
                                 WHERE products_id = '" . $t_prid . "'");
      $gv_result = xtc_db_fetch_array($gv_query);
      $products_price = $xtPrice->xtcGetPrice($t_prid, false, 1, 0, $gv_result['products_price']);
      $qty = $_SESSION['cart']->get_quantity($products[$i]['id']);
      $products_tax = xtc_get_tax_rate($gv_result['products_tax_class_id']);
      if (!isset($this->amounts[(string)$products_tax])) {
        $this->amounts[(string)$products_tax] = 0;
      }
      $this->amounts[(string)$products_tax] += $products_price * (int)$qty;
      $this->amounts['total'] += $products_price * $qty;
    }
    
    // a rest of the calculation is no base
    $this->tax_base = ((round($order_total, $xtPrice->currencies[$xtPrice->actualCurr]['decimal_places']) != 0) ? $order_total : 0);
    // only gross prices contain the tax, that of the shipping is taken off with it
    if ($this->include_tax == 'false' && $_SESSION['customers_status']['customers_status_show_price_tax'] != 0) {
      list(, $tod_shipping) = $this->get_shipping_tax();
      $order_total -= $order->info['tax'] - $tod_shipping;
    }
    $this->amount = $order_total;
  }

  function get_percent($payment, $type = 'percent') {
    global $order, $xtPrice;
    $string = '';
    $allowed_zones = explode(',', MODULE_ORDER_TOTAL_PAYMENT_ALLOWED);

    if ($this->enabled && (in_array($this->billing_zone, $allowed_zones) == true || MODULE_ORDER_TOTAL_PAYMENT_ALLOWED == '')) {
      $this->calculate_credit($payment);
      if ($this->discount['sum']!=0) {
        for ($i=1; $i<=$this->num_payment; $i++) {
          if ($this->discount['amount' . $i] != 0) {
            if ($type == 'price' || $this->show_type == 'price') {
              $string .= $xtPrice->xtcFormat(abs($this->discount['amount' . $i]), true) . ' ' . (($this->discount['amount' . $i] < 0) ? MODULE_ORDER_TOTAL_PAYMENT_DISCOUNT : MODULE_ORDER_TOTAL_PAYMENT_FEE);
            } else {
              $string .= (($this->discount['pro' . $i] != 0.0) ? number_format(abs($this->discount['pro' . $i]), 2, $xtPrice->currencies[$_SESSION['currency']]['decimal_point'], '') . '% ' : '') .
                         (($this->discount['fee' . $i] != 0) ? (($this->discount['pro' . $i] != 0.0) ? ' +' : '') . $xtPrice->xtcFormat(abs($this->discount['fee' . $i]), true) . ' ' : '') .
                         (($this->discount['amount' . $i] < 0) ? MODULE_ORDER_TOTAL_PAYMENT_DISCOUNT : MODULE_ORDER_TOTAL_PAYMENT_FEE);
            }
            if (MODULE_ORDER_TOTAL_PAYMENT_BREAK != 'true') {
              break;
            }
          }
        }
      }
    }
    return $string;
  }

  function get_discount($value, $percent) {
    global $xtPrice;

    return $xtPrice->xtcFormat($value * (float)$percent / 100, false);
  }
  
  function get_module_cost($payment_modul) {
    if ($this->show_in_checkout_payment) {
      // reset
      $this->discount = array();
      $this->amounts = array();
      return $this->get_percent($payment_modul['id'], $this->show_type);
    }
  }
  
  function check() {
    if (!isset($this->_check)) {
      if (defined('MODULE_ORDER_TOTAL_PAYMENT_STATUS')) {
        $this->_check = true;
      } else {
        $check_query = xtc_db_query("select configuration_value from " . TABLE_CONFIGURATION . " where configuration_key = 'MODULE_ORDER_TOTAL_PAYMENT_STATUS'");
        $this->_check = xtc_db_num_rows($check_query);
      }
    }
    return $this->_check;
  }

  function install() {
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, set_function, date_added) VALUES ('MODULE_ORDER_TOTAL_PAYMENT_STATUS', 'true', '6', '1','xtc_cfg_select_option(array(\'true\', \'false\'), ', now())");
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_ORDER_TOTAL_PAYMENT_ALLOWED', '',   '6', '2', now())");
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_ORDER_TOTAL_PAYMENT_SORT_ORDER', '49', '6', '2', now())");
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) values ('MODULE_ORDER_TOTAL_PAYMENT_NUMBER', '3', '6', '3', now())");

    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, set_function, date_added) VALUES ('MODULE_ORDER_TOTAL_PAYMENT_SHOW_IN_CHECKOUT_PAYMENT', 'false', '6', '100','xtc_cfg_select_option(array(\'true\', \'false\'), ', now())");
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, set_function, date_added) VALUES ('MODULE_ORDER_TOTAL_PAYMENT_SHOW_TYPE', 'default', '6', '101','xtc_cfg_select_option(array(\'default\', \'price\'), ', now())");
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, set_function ,date_added) VALUES ('MODULE_ORDER_TOTAL_PAYMENT_INC_SHIPPING', 'false', '6', '100005', 'xtc_cfg_select_option(array(\'true\', \'false\'), ', now())");
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, set_function ,date_added) VALUES ('MODULE_ORDER_TOTAL_PAYMENT_INC_TAX', 'true', '6', '100006','xtc_cfg_select_option(array(\'true\', \'false\'), ', now())");
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, set_function ,date_added) VALUES ('MODULE_ORDER_TOTAL_PAYMENT_CALC_TAX', 'true', '6', '100005','xtc_cfg_select_option(array(\'true\', \'false\'), ', now())");
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, use_function, set_function, date_added) VALUES ('MODULE_ORDER_TOTAL_PAYMENT_TAX_CLASS', '0','6', '100007', 'xtc_get_tax_class_title', 'xtc_cfg_pull_down_tax_classes(', now())");
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, set_function, date_added) VALUES ('MODULE_ORDER_TOTAL_PAYMENT_BREAK', 'false', '6', '3','xtc_cfg_select_option(array(\'true\', \'false\'), ', now())");
  }

  function install_numbers($number_of_payment) {
                  
    // backup old values
    xtc_backup_configuration($this->keys_number($number_of_payment));

    // add new zone
    if ($number_of_payment <= $this->num_payment) {
      for ($i = (($number_of_payment==0) ? 1 : $number_of_payment); $i <= $this->num_payment; $i ++) {
        $check_zones_query = xtc_db_query("SELECT * FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'MODULE_ORDER_TOTAL_PAYMENT_PERCENTAGE".$i."'");
        if (xtc_db_num_rows($check_zones_query) < 1) {
          xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_ORDER_TOTAL_PAYMENT_PERCENTAGE" . $i . "', '', '6', '" . $i . "1', now())");
          xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_ORDER_TOTAL_PAYMENT_TYPE" . $i . "', '', '6', '" . $i . "2', now())");
        }
      }      
    } else {
      // remove zone
      for ($i = $number_of_payment; $i >= $this->num_payment; $i --) {
        xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'MODULE_ORDER_TOTAL_PAYMENT_PERCENTAGE".$i."'");
        xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'MODULE_ORDER_TOTAL_PAYMENT_TYPE".$i."'");
      }
    }

    // set standard values
    for ($i = 1; $i <= $this->num_payment; $i ++) {
      if ($i == 1) {
        xtc_db_query("UPDATE " . TABLE_CONFIGURATION . " SET configuration_value = '100:4' WHERE configuration_key = 'MODULE_ORDER_TOTAL_PAYMENT_PERCENTAGE1'");
        xtc_db_query("UPDATE " . TABLE_CONFIGURATION . " SET configuration_value = 'moneyorder' WHERE  configuration_key = 'MODULE_ORDER_TOTAL_PAYMENT_TYPE1'");
      }
    }
    
    // restore old values
    xtc_restore_configuration($this->keys_number($this->num_payment));
  }

  function remove() {
    xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key in ('" . implode("', '", $this->keys()) . "')");
  }

  function keys_number($number) {
    $keys_number = array();
    for ($i = 1; $i <= $number; $i ++) {
      $keys_number[$i.'1'] = 'MODULE_ORDER_TOTAL_PAYMENT_PERCENTAGE' . $i;
      $keys_number[$i.'2'] = 'MODULE_ORDER_TOTAL_PAYMENT_TYPE' . $i;
    }
    return $keys_number;
  }

  function keys() {
    $keys = $this->keys_number($this->num_payment);
    $keys[0] = 'MODULE_ORDER_TOTAL_PAYMENT_STATUS';
    $keys[1] = 'MODULE_ORDER_TOTAL_PAYMENT_ALLOWED'; 
    $keys[2] = 'MODULE_ORDER_TOTAL_PAYMENT_SORT_ORDER';
    $keys[3] = 'MODULE_ORDER_TOTAL_PAYMENT_NUMBER';
                  
    $keys[1000] = 'MODULE_ORDER_TOTAL_PAYMENT_SHOW_IN_CHECKOUT_PAYMENT';
    $keys[1001] = 'MODULE_ORDER_TOTAL_PAYMENT_SHOW_TYPE';
    $keys[1002] = 'MODULE_ORDER_TOTAL_PAYMENT_INC_SHIPPING';
    $keys[1003] = 'MODULE_ORDER_TOTAL_PAYMENT_INC_TAX';
    $keys[1004] = 'MODULE_ORDER_TOTAL_PAYMENT_CALC_TAX';
    $keys[1005] = 'MODULE_ORDER_TOTAL_PAYMENT_TAX_CLASS';
    $keys[1006] = 'MODULE_ORDER_TOTAL_PAYMENT_BREAK';

    ksort($keys);
    $keys = array_values($keys);

    return $keys;
  }

}
