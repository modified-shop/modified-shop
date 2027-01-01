<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License 
   ---------------------------------------------------------------------------------------*/

class Inputfilter {
    private $params = false;
    private $active_content_removed = false;
    private $active_content_unfiltered = false;

    // admin fields that the storefront or the admin prints as HTML
    private $content_keys = array('products_name',
                                  'products_heading_title',
                                  'products_description',
                                  'products_short_description',
                                  'products_order_description',
                                  'categories_name',
                                  'categories_heading_title',
                                  'categories_description',
                                  'categories_short_description',
                                  'manufacturers_name',
                                  'manufacturers_title',
                                  'manufacturers_description',
                                  'manufacturers_short_description',
                                  'manufacturers_add_description',
                                  'content_title',
                                  'content_heading',
                                  'content_text',
                                  'cont_title',
                                  'file_comment',
                                  'html_text',
                                  'offline_msg',
                                  'cookies_name',
                                  'cookies_description',
                                  'coupon_desc',
                                  'options_name',
                                  'options_description',
                                  'values_name',
                                  'values_description',
                                  'products_options_name',
                                  'products_options_values_name',
                                  'products_model',
                                  'products_manufacturers_model',
                                  'products_vpe_name',
                                  'shipping_status_name',
                                  'orders_status_name',
                                  'cross_sell_group_name',
                                  'customers_status_name',
                                  'coupon_name',
                                  'banners_title',
                                  'tax_description',
                                  'tax_class_title',
                                  'tax_class_description',
                                  'geo_zone_name',
                                  'geo_zone_description',
                                  'campaigns_name',
                                  'memo_title',
                                  'memo_text',
                                  'symbol_left',
                                  'symbol_right',
                                  'ot_title',
                                  'products_ean',
                                  );

    // short names and labels with narrow columns: a value that loses nothing is stored as typed,
    // the cleaner would write &amp; for & and the text would no longer fit
    private $content_keys_keep = array('customers_status_name',
                                       'coupon_name',
                                       'banners_title',
                                       'tax_description',
                                       'tax_class_title',
                                       'tax_class_description',
                                       'geo_zone_name',
                                       'geo_zone_description',
                                       'campaigns_name',
                                       'memo_title',
                                       'memo_text',
                                       'symbol_left',
                                       'symbol_right',
                                       'ot_title',
                                       'products_model',
                                       'products_manufacturers_model',
                                       'products_ean',
                                       );

    // of the short list, the numbers: the shop prints them as text, see xtc_remove_active_content_number()
    private $content_keys_number = array('products_model',
                                         'products_manufacturers_model',
                                         'products_ean',
                                         );

    // of the short list, the text columns: they take the text of the cleaner whatever its length
    private $content_keys_text = array('memo_title',
                                       'memo_text',
                                       );

    // characters of the columns in the installer; 0: the texts of all languages share the column,
    // the room for one of them is not known. See xtc_remove_active_content_fit()
    private $content_keys_length = array('products_name' => 255,
                                         'products_heading_title' => 255,
                                         // 255 for the shop, the categories of the cookie consent have less
                                         'categories_name' => 128,
                                         'categories_heading_title' => 255,
                                         'manufacturers_name' => 255,
                                         'manufacturers_title' => 255,
                                         'cont_title' => 255,
                                         'cookies_name' => 128,
                                         'options_name' => 128,
                                         'values_name' => 128,
                                         'products_options_name' => 255,
                                         'products_options_values_name' => 255,
                                         'products_vpe_name' => 32,
                                         'shipping_status_name' => 128,
                                         'orders_status_name' => 128,
                                         'cross_sell_group_name' => 255,
                                         'customers_status_name' => 32,
                                         'coupon_name' => 32,
                                         'banners_title' => 255,
                                         'tax_description' => 0,
                                         'tax_class_title' => 0,
                                         'tax_class_description' => 0,
                                         'geo_zone_name' => 0,
                                         'geo_zone_description' => 0,
                                         'campaigns_name' => 32,
                                         'symbol_left' => 12,
                                         'symbol_right' => 12,
                                         'ot_title' => 255,
                                         );

    public function __construct()
    {
        $this->params = array();
    }

    public function removeActiveContent($value, $keep = false, $fit = true, $number = false, $length = null)
    {
        require_once(DIR_FS_CATALOG.'inc/xtc_remove_active_content.inc.php');

        if (!xtc_remove_active_content_available()) {
            // the value stays as it is, the admin gets an error
            $this->active_content_unfiltered = true;
            return $value;
        }

        $removed = false;
        // $keep: what the cleaner only spells its own way stays as typed, see xtc_remove_active_content_keep();
        // $fit: the value does not get longer than typed, so what fits its column still fits
        $filter = function ($value) use ($keep, $fit, $number, &$removed) {
            if ($number === true) {
                return xtc_remove_active_content_number($value, $removed, $fit);
            }
            return (($keep === true) ? xtc_remove_active_content_keep($value, $removed, $fit) : xtc_remove_active_content($value, $removed));
        };
        $clean = $filter($value);
        $value = (($length !== null) ? xtc_remove_active_content_fit($value, $clean, $length, $filter) : $clean);
        if ($removed === true) {
            $this->active_content_removed = true;
        }

        return $value;
    }

    public function activeContentRemoved()
    {
        return $this->active_content_removed;
    }

    public function activeContentUnfiltered()
    {
        return $this->active_content_unfiltered;
    }

    public function validate($source)
    {
        $this->params = $source;
        $this->inputValidate();
        
        return $this->params;
    }

    public function removeTags($value)
    {
        return strip_tags($value) == $value ? $value : '';
        //return preg_replace('/<[^>]*>/', ' ', $value) == $value ? $value : ''; //alternative zu stip_tags
    }

    public function validateCPath($value)
    {
        return preg_replace('/[^0-9_]/','',$value);
    }

    public function validateNumeric($value)
    {
        return preg_replace('/[^0-9]/','',$value);
    }

    public function validateSigns($value)
    {
        return preg_replace('/[^0-9a-zA-Z_-]/','',$value);
    }

    public function validateSessionID($value)
    {
        return preg_replace('/[^0-9a-zA-Z]/','',$value);
    }

    public function validatePrice($value)
    {
        if (is_array($value)) {
            foreach ($value as $k => $v) {
                $value[$k] = $this->validatePrice($v);
            }
        } else {
            $value = str_replace(',', '.', preg_replace('/[^0-9,.%]/','',$value));
        }

        return $value;
    }
    
    private function inputValidate()
    {
        require_once(DIR_FS_CATALOG.'inc/get_session_name.inc.php');
        $session_name = get_session_name();

        if (is_array($this->params)) {
            foreach($this->params as $key => $value ) {
                switch($key) {
                  //remove tags
                  case 'search':
                  case 'search_email':                      
                  case 'searchoption':
                  case 'search_optionsname':
                  case 'product_search':
                      $this->params[$key] = $this->removeTags($value);
                      break;
                  //numeric
                  case 'page':
                  case 'value_page':
                  case 'option_page':
                  case 'option_id':
                  case 'value_id':
                  case 'oID':
                  case 'pID':
                  case 'gID':
                  case 'coID':
                  case 'tID':
                  case 'zID':
                  case 'cID':
                  case 'lID':
                  case 'ID':
                  case 'mID':
                  case 'rID':
                  case 'sID':
                  case 'bID':
                  case 'current_product_id':
                      $this->params[$key] = $this->validateNumeric($value);
                      break;
                  //0-9a-zA-Z _ -
                  case 'action':
                  case 'last_action':
                  case 'oldaction':
                  case 'set':
                  case 'module':
                      $this->params[$key] = $this->validateSigns($value);
                      break;
                  //cPath
                  case 'cPath':
                  case 'cpath':
                      $this->params[$key] = $this->validateCPath($value);
                      break;
                  case 'info':
                  case 'MODsid':
                  case $session_name:
                      $this->params[$key] = $this->validateSessionID($value);
                      break;
                  default:
                    //price
                    if (defined('RUN_MODE_ADMIN')) {
                      $keys = array('products_vpe_value',
                                    'products_uvp',
                                    'products_discount_allowed',
                                    'customers_status_min_order',
                                    'customers_status_max_order',
                                    'customers_status_discount',
                                    'customers_status_ot_discount',
                                    'tax_rate',
                                    'coupon_amount',
                                    'coupon_min_order',
                                    'NEW_SIGNUP_GIFT_VOUCHER_AMOUNT',
                                    );
                      if (in_array($key, $keys) ||
                          substr($key, -6) == '_price' ||
                          substr($key, -7) == '_weight' ||
                          substr($key, 0, 14) == 'products_price' ||
                          substr($key, 0, 14) == 'specials_price' ||
                          substr($key, 0, 16) == 'products_staffel'
                          ) 
                      {
                        $this->params[$key] = $this->validatePrice($value);
                      }

                      //active content
                      // the attribute manager posts the numbers of an option value as <options_values_id>_model and _ean
                      $content_key = preg_replace('/^[0-9]+_(model|ean)$/', 'products_$1', (string)$key);
                      if ((!defined('ADMIN_ALLOW_SCRIPT_CONTENT') || !in_array(ADMIN_ALLOW_SCRIPT_CONTENT, array(true, 'true', 1, '1'), true))
                          && in_array($content_key, $this->content_keys)
                          )
                      {
                        $this->params[$key] = $this->removeActiveContent($value, in_array($content_key, $this->content_keys_keep), !in_array($content_key, $this->content_keys_text), in_array($content_key, $this->content_keys_number), ((isset($this->content_keys_length[$content_key])) ? $this->content_keys_length[$content_key] : null));
                      }
                    }
                  break;
                }
            }
        }
    }
}
?>