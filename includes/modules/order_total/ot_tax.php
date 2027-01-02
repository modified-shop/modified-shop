<?php
/* -----------------------------------------------------------------------------------------
   $Id$   

   XT-Commerce - community made shopping
   http://www.xt-commerce.com

   Copyright (c) 2003 XT-Commerce
   -----------------------------------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommerce(ot_tax.php,v 1.14 2003/02/14); www.oscommerce.com  
   (c) 2003	 nextcommerce (ot_tax.php,v 1.11 2003/08/24); www.nextcommerce.org

   Released under the GNU General Public License 
   ---------------------------------------------------------------------------------------*/

  require_once(DIR_FS_INC.'clean_html_output.inc.php');
  require_once(DIR_FS_INC.'xtc_get_tax_description.inc.php');
 
  class ot_tax {

    var $code;
    var $title;
    var $description;
    var $enabled;
    var $sort_order;
    var $output;
    var $_check;
    var $order_total;

    function __construct() {    	
      $this->code = 'ot_tax';
      $this->title = MODULE_ORDER_TOTAL_TAX_TITLE;
      $this->description = MODULE_ORDER_TOTAL_TAX_DESCRIPTION;
      $this->enabled = ((defined('MODULE_ORDER_TOTAL_TAX_STATUS') && MODULE_ORDER_TOTAL_TAX_STATUS == 'true') ? true : false);
      $this->sort_order = ((defined('MODULE_ORDER_TOTAL_TAX_SORT_ORDER')) ? MODULE_ORDER_TOTAL_TAX_SORT_ORDER : '');

      $this->output = array();
    }

    function process() {
      global $order;

      $this->order_total = $order->info['total'];
      $this->write_output();
    }

    // order_total calls it again if a module after this one changed the tax
    function write_output() {
      global $order, $xtPrice, $main, $PHP_SELF;

      $this->output = array();

      if ($_SESSION['customers_status']['customers_status_show_price_tax'] == 0 
          && $_SESSION['customers_status']['customers_status_add_tax_ot'] == 0
          && $order->delivery['country_id'] != STORE_COUNTRY
          ) 
      {
        $order->info['allow_tax'] = 4; //merchant EU, shipping to EU
      }

      if ($main->getDeliveryDutyInfo($order->delivery['country']['iso_code_2'])) {
        $order->info['allow_tax'] = 0; //customer, shipping outside EU
      }

      foreach ($order->info['tax_groups'] as $key => $value) {
        if ($value > 0) {
          // the text for a page belongs to the key as it is, so it is taken before the prefix changes
          $title = xtc_get_tax_description_html($key);
          if (defined('MODULE_ORDER_TOTAL_SUBTOTAL_NO_TAX_STATUS')
              && MODULE_ORDER_TOTAL_SUBTOTAL_NO_TAX_STATUS == 'true'
              && strpos(basename($PHP_SELF), 'checkout') !== false
              && $xtPrice->xtcRemoveCurr($this->order_total) >= $_SESSION['customers_status']['customers_status_show_tax_total']
              )
          {
            $key = str_replace(TAX_ADD_TAX, TAX_NO_TAX, $key);
            $title = str_replace(TAX_ADD_TAX, TAX_NO_TAX, $title);
          }

          if ($_SESSION['customers_status']['customers_status_show_price_tax'] != 0) {
            $order->info['allow_tax'] = 1; //customer
            // the key is also the lookup for the tax rate, so it is cleaned only for the title;
            // 254: the title column of the order totals takes 255 characters
            $this->output[] = array('title' => clean_html_output($title, 254) . ':',
                                    'text' => $xtPrice->xtcFormat($value,true),
                                    'value' => $xtPrice->xtcFormat($value, false));
          }

          if ($_SESSION['customers_status']['customers_status_show_price_tax'] == 0 
              && $_SESSION['customers_status']['customers_status_add_tax_ot'] == 1
              ) 
          {
            $order->info['allow_tax'] = 2; //merchant
            $this->output[] = array('title' => clean_html_output($title, 254) .':',
                                    'text' => $xtPrice->xtcFormat($value,true),
                                    'value' => $xtPrice->xtcFormat($value, false));
          }

          if ($_SESSION['customers_status']['customers_status_show_price_tax'] == 0 
              && $_SESSION['customers_status']['customers_status_add_tax_ot'] == 0
              && $order->delivery['country_id'] == STORE_COUNTRY
              ) 
          {
            $order->info['allow_tax'] = 3; //merchant EU, shipping to store country
            $this->output[] = array('title' => clean_html_output($title, 254) .':',
                                    'text' => $xtPrice->xtcFormat($value,true),
                                    'value' => $xtPrice->xtcFormat($value, false));
          }
        }
      }
    }

    function check() {
      if (!isset($this->_check)) {
        if (defined('MODULE_ORDER_TOTAL_TAX_STATUS')) {
          $this->_check = true;
        } else {
          $check_query = xtc_db_query("select configuration_value from " . TABLE_CONFIGURATION . " where configuration_key = 'MODULE_ORDER_TOTAL_TAX_STATUS'");
          $this->_check = xtc_db_num_rows($check_query);
        }
      }
      return $this->_check;
    }

    function keys() {
      return array(
        'MODULE_ORDER_TOTAL_TAX_STATUS', 
        'MODULE_ORDER_TOTAL_TAX_SORT_ORDER'
      );
    }

    function install() {
      xtc_db_query("insert into " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, set_function, date_added) values ('MODULE_ORDER_TOTAL_TAX_STATUS', 'true', '6', '1','xtc_cfg_select_option(array(\'true\', \'false\'), ', now())");
      xtc_db_query("insert into " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) values ('MODULE_ORDER_TOTAL_TAX_SORT_ORDER', '50', '6', '2', now())");
    }

    function remove() {
      xtc_db_query("delete from " . TABLE_CONFIGURATION . " where configuration_key in ('" . implode("', '", $this->keys()) . "')");
    }
  }
