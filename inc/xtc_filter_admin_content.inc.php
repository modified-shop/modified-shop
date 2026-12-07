<?php
/* modified eCommerce Shopsoftware. Released under the GNU General Public License. */
require_once(DIR_FS_INC.'xtc_remove_active_content.inc.php');

function xtc_filter_admin_content_fields(&$fields, &$removed) {
  static $keys = array('products_name',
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
                                  'products_ean',
                                  );
  static $keys_keep = array('customers_status_name',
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
                                       'products_model',
                                       'products_manufacturers_model',
                                       'products_ean',
                                       );
  static $keys_number = array('products_model',
                                         'products_manufacturers_model',
                                         'products_ean',
                                         );
  static $keys_text = array('memo_title',
                                       'memo_text',
                                       );
  if (!is_array($fields) || (defined('ADMIN_ALLOW_SCRIPT_CONTENT') && in_array(ADMIN_ALLOW_SCRIPT_CONTENT, array(true, 'true', 1, '1'), true))) {
    return;
  }
  foreach ($fields as $name => $value) {
    $key = preg_replace('/^[0-9]+_(model|ean)$/', 'products_$1', (string)$name);
    if (!in_array($key, $keys, true)) continue;
    if (!xtc_remove_active_content_available()) {
      throw new RuntimeException('HTML filter unavailable. Check the installation before saving.');
    }
    if (in_array($key, $keys_number, true)) {
      $fields[$name] = xtc_remove_active_content_number($value, $removed, true);
    } elseif (in_array($key, $keys_keep, true)) {
      $fields[$name] = xtc_remove_active_content_keep($value, $removed, !in_array($key, $keys_text, true));
    } else {
      $fields[$name] = xtc_remove_active_content($value, $removed);
    }
  }
}
