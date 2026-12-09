<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  if (defined('MODULE_GOOGLE_ANALYTICS_STATUS')
      && MODULE_GOOGLE_ANALYTICS_STATUS == 'true'
      && ((defined('MODULE_GOOGLE_ANALYTICS_TAG_ID') && MODULE_GOOGLE_ANALYTICS_TAG_ID != '')
          || (defined('MODULE_GOOGLE_ANALYTICS_ADS_ID') && MODULE_GOOGLE_ANALYTICS_ADS_ID != '')
          )
      && ((defined('MODULE_GOOGLE_ANALYTICS_COUNT_ADMIN') && MODULE_GOOGLE_ANALYTICS_COUNT_ADMIN == 'true' && $_SESSION['customers_status']['customers_status_id'] == '0')
          || $_SESSION['customers_status']['customers_status_id'] != '0'
          )
      && $shop_is_offline === false
      )
  {
    $tagId = (defined('MODULE_GOOGLE_ANALYTICS_TAG_ID')) ? MODULE_GOOGLE_ANALYTICS_TAG_ID : '';
    $adsId = (defined('MODULE_GOOGLE_ANALYTICS_ADS_ID')) ? MODULE_GOOGLE_ANALYTICS_ADS_ID : '';

    $beginCode = "
<script>
  var gTagCounter = 0;
  window.dataLayer = window.dataLayer || [];
  dataLayer.push({ ecommerce: null });
  function gtag(){dataLayer.push(arguments);}";

    $analyticsCode = "
  gtag('js', new Date());";

    if ($tagId != '') {
      $analyticsCode .= "
  gtag('config', '".$tagId."', {
    anonymize_ip: true,
    link_attribution: ".((MODULE_GOOGLE_ANALYTICS_LINKID == 'true') ? 'true' : 'false').",
    allow_google_signals: ".((MODULE_GOOGLE_ANALYTICS_DISPLAY == 'true') ? 'true' : 'false')."
  });";
    }

    if ($adsId != '') {
      $analyticsCode .= "
  gtag('config', '".$adsId."', {
    anonymize_ip: true,
    allow_enhanced_conversions: true
  });";
    }

    $endCode = "
</script>
";

    $addCode = $conversionCode = null;
    if (isset($site_error)) {
      $addCode = getErrorGoogleAnalytics($site_error);
    } else {
      switch (basename($PHP_SELF)) {
        case FILENAME_CHECKOUT_SHIPPING:
          $addCode = getCheckoutGoogleAnalytics();
          break;
        case FILENAME_CHECKOUT_PAYMENT:
          $addCode = getShippingGoogleAnalytics();
          break;
        case FILENAME_CHECKOUT_CONFIRMATION:
          $addCode = getPaymentGoogleAnalytics();
          break;
        case FILENAME_CHECKOUT_SUCCESS:
          if (!in_array('GTAG-'.$last_order, $_SESSION['tracking']['order'])) {
            // without a measurement id the purchase event is dropped below and must not mark the order
            if ($tagId != '' && MODULE_GOOGLE_ANALYTICS_ECOMMERCE == 'true') {
              $addCode = getOrderDetailsGoogleAnalytics();
            }

            // the ads conversion is independent of the analytics ecommerce setting
            if (MODULE_GOOGLE_ANALYTICS_ADS_CONVERSION_ID != '') {
              $conversionCode = getConversionGoogleAnalytics();
            }

            if ($addCode !== null || $conversionCode !== null) {
              $_SESSION['tracking']['order'][] = 'GTAG-'.$last_order;
            }
          }
          break;
        case FILENAME_SHOPPING_CART:
          $addCode = getCartDetailsGoogleAnalytics();
          break;
        case FILENAME_PRODUCT_INFO:
          $addCode = getProductDetailsGoogleAnalytics();
          break;
        case FILENAME_DEFAULT:
          if ((isset($_GET['cPath']) && $_GET['cPath'] != '')
              || (isset($_GET['manufacturers_id']) && $_GET['manufacturers_id'] != '')
              )
          {
            $addCode = getListingDetailsGoogleAnalytics();
          } else {
            $addCode = getStartpageGoogleAnalytics();
          }
          break;
        case FILENAME_SPECIALS:
        case FILENAME_PRODUCTS_NEW:
        case FILENAME_ADVANCED_SEARCH_RESULT:
          $addCode = getListingDetailsGoogleAnalytics();
          break;
      }
    }

    // the ga4 events need a measurement id, the ads conversion does not
    if ($tagId == '') {
      $addCode = null;
    }
    $addCode .= $conversionCode;

    $consent_allowed = (defined('MODULE_COOKIE_CONSENT_STATUS') && MODULE_COOKIE_CONSENT_STATUS == 'true') ? 'denied' : 'granted';

    $consentDefaultCode = "
  gtag('consent', 'default', {
    ad_storage: '".$consent_allowed."',
    ad_user_data: '".$consent_allowed."',
    ad_personalization: '".$consent_allowed."',
    analytics_storage: '".$consent_allowed."'
  });";
        
    $consentAddCode = $consentPushCode = null;
    if (defined('MODULE_COOKIE_CONSENT_STATUS') 
        && MODULE_COOKIE_CONSENT_STATUS == 'true' 
        )
    {
      // the ads consent is its own service, it must not depend on the analytics one
      if (in_array(3, $_SESSION['tracking']['allowed']) || defined('COOKIE_CONSENT_NO_TRACKING')) {
        $consentCode = "
  gtag('consent', 'update', {
    analytics_storage: 'granted'
  });";

        if (isset($_SESSION['tracking']['allow'][3]) && $_SESSION['tracking']['allow'][3] == true) {
          $consentAddCode .= $consentCode;
        } else {
          $consentPushCode .= '<script async data-type="text/javascript" type="as-oil" data-purposes="3" data-managed="as-oil">';
          $consentPushCode .= "gTagCounter ++;";
          $consentPushCode .= $consentCode;
          $consentPushCode .= $endCode;
        }
      }

      if (in_array(8, $_SESSION['tracking']['allowed'])) {
        $consentCode = "
  gtag('consent', 'update', {
    ad_storage: 'granted',
    ad_user_data: 'granted',
    ad_personalization: 'granted'
  });";

        if (isset($_SESSION['tracking']['allow'][8]) && $_SESSION['tracking']['allow'][8] == true) {
          $consentAddCode .= $consentCode;
        } else {
          $consentPushCode .= '<script async data-type="text/javascript" type="as-oil" data-purposes="8" data-managed="as-oil">';
          $consentPushCode .= "gTagCounter ++;";
          $consentPushCode .= $consentCode;
          $consentPushCode .= $endCode;
        }
      }

      if ($consentPushCode && $addCode) {
        $consentPushCode .= "<script>";
        $consentPushCode .= "
function pushgTagEventAction() {";
        $consentPushCode .= $addCode;
        $consentPushCode .= "
  dataLayer.push({
    event: 'consent_ready'
  });";
        $consentPushCode .= "
}";
        $consentPushCode .= $endCode;
      }
    }

    // output    
    $output = $beginCode . $consentDefaultCode . $analyticsCode;
    
    if ($consentAddCode) {
      $output .= $consentAddCode;
    }

    $output .= "
  dataLayer.push({
    event: 'consent_ready'
  });";

    if ($addCode) {
      $output .= $addCode;
    }
    
    $output .= $endCode;
    
    if ($consentPushCode) {
      $output .= $consentPushCode;
    }
    
    $output .= '<script async src="https://www.googletagmanager.com/gtag/js?id='.(($tagId != '') ? $tagId : $adsId).'"></script>';

    if (COMPRESS_JAVASCRIPT == 'true') {
      require_once(DIR_FS_EXTERNAL.'compactor/compactor.php');
      $compactor = new Compactor(array('compress_css' => false, 'compress_scripts' => true));
      $output = $compactor->squeeze($output);
    }
    
    echo $output.PHP_EOL;
  }

  /*
   * FUNCTIONS
   */
  function getStartpageGoogleAnalytics() {
    $addCode = "
  gtag('event', 'view_home');";

    return $addCode;
  }


  function getErrorGoogleAnalytics($site_error) {
    $addCode = "
  gtag('event', 'view_error', {
    error: '".$site_error."'
  });";

    return $addCode;
  }


  function getProductDetailsGoogleAnalytics() {
    global $product, $xtPrice;

    $addCode = "
  gtag('event', 'view_item', {
    currency: '".$_SESSION['currency']."',
    value: ".numberFormatGoogleAnalytics($xtPrice->xtcGetPrice($product->data['products_id'], false, 1, $product->data['products_tax_class_id'])).",
    items: [".getItemDetailsGoogleAnalytics($product->data, false)."
    ]
  });";

    return $addCode;
  }


  function getListingDetailsGoogleAnalytics() {
    $split_obj = array('listing_split', 'specials_split', 'products_new_split');
    foreach ($split_obj as $object) {
      global ${$object};
      if (isset(${$object}) && is_object(${$object})) {
        break;
      }
    }

    if (isset(${$object}) && is_object(${$object})) {
      $products_array = array();
      $listing_query = xtDBquery(${$object}->sql_query);
      while ($listing = xtc_db_fetch_array($listing_query, true)) {
        $products_array[] = getItemDetailsGoogleAnalytics($listing, false);
      }

      $addCode = "
  gtag('event', 'view_item_list', {
    items: [".implode(',', $products_array)."
    ]
  });";

    } else {

      $addCode = "
  gtag('event', 'view_category');";

    }

    return $addCode;
  }


  function getCartDetailsGoogleAnalytics() {
    if ($_SESSION['cart']->count_contents() > 0) {
      $products_array = array();
      $products = $_SESSION['cart']->get_products();
      for ($i = 0, $n = sizeof($products); $i < $n; $i ++) {
        $products_array[] = getItemDetailsGoogleAnalytics($products[$i]);
      }

      $addCode = "
  gtag('event', 'view_cart', {
    currency: '".$_SESSION['currency']."',
    value: ".numberFormatGoogleAnalytics($_SESSION['cart']->show_total()).",
    items: [".implode(',', $products_array)."
    ]
  });";

      return $addCode;
    }
  }


  function getCheckoutGoogleAnalytics() {
    global $order;

    if (isset($order->products)
        && is_array($order->products)
        && count($order->products) > 0
        )
    {
      $products_array = array();
      $products = $order->products;
      for ($i = 0, $n = sizeof($products); $i < $n; $i ++) {
        $products_array[] = getItemDetailsGoogleAnalytics($products[$i]);
      }

      $addCode = "
  gtag('event', 'begin_checkout', {
    currency: '".$_SESSION['currency']."',
    value: ".numberFormatGoogleAnalytics($_SESSION['cart']->show_total()).",
    items: [".implode(',', $products_array)."
    ]
  });";

      return $addCode;
    }
  }


  function getShippingGoogleAnalytics() {
    global $order;

    if (isset($order->products)
        && is_array($order->products)
        && count($order->products) > 0
        )
    {
      $products_array = array();
      $products = $order->products;
      for ($i = 0, $n = sizeof($products); $i < $n; $i ++) {
        $products_array[] = getItemDetailsGoogleAnalytics($products[$i]);
      }

      $addCode = "
  gtag('event', 'add_shipping_info', {
    currency: '".$order->info['currency']."',
    value: ".numberFormatGoogleAnalytics($order->info['total']).",
    shipping_tier: '".$order->info['shipping_class']."',
    items: [".implode(',', $products_array)."
    ]
  });";

      return $addCode;
    }
  }


  function getPaymentGoogleAnalytics() {
    global $order;

    if (isset($order->products)
        && is_array($order->products)
        && count($order->products) > 0
        )
    {
      $products_array = array();
      $products = $order->products;
      for ($i = 0, $n = sizeof($products); $i < $n; $i ++) {
        $products_array[] = getItemDetailsGoogleAnalytics($products[$i]);
      }

      $addCode = "
  gtag('event', 'add_payment_info', {
    currency: '".$order->info['currency']."',
    value: ".numberFormatGoogleAnalytics($order->info['total']).",
    payment_type: '".$order->info['payment_class']."',
    items: [".implode(',', $products_array)."
    ]
  });";

      return $addCode;
    }
  }


  function getOrderDetailsGoogleAnalytics() {
    global $last_order;

    require_once (DIR_WS_CLASSES . 'order.php');
    $order = new order($last_order);

    if (isset($order->products)
        && is_array($order->products)
        && count($order->products) > 0
        )
    {
      $addItem = array();
      $products = $order->products;
      for ($i = 0, $n = sizeof($products); $i < $n; $i ++) {
        $addItem[] = getItemDetailsGoogleAnalytics($products[$i]);
      }

      $addCode = "
  gtag('event', 'purchase', {
    transaction_id: '".$order->info['orders_id']."',
    currency: '".$order->info['currency']."',
    value: ".numberFormatGoogleAnalytics($order->info['pp_total']).",
    tax: ".numberFormatGoogleAnalytics($order->info['pp_tax']).",
    shipping: ".numberFormatGoogleAnalytics($order->info['pp_shipping']).",
    items: [".implode(',', $addItem)."
    ]
  });";

      return $addCode;
    }
  }


  // json_encode needs utf-8 and escapes everything above ascii, which is safe in any page charset
  function jsonValueGoogleAnalytics($value) {
    $json = json_encode((string)encode_utf8($value, get_default_charset(), true));

    return ($json === false) ? '""' : $json;
  }


  function getConversionGoogleAnalytics() {
    global $last_order;

    require_once (DIR_WS_CLASSES . 'order.php');
    $order = new order($last_order);

    $addCode = "
  gtag('set', 'user_data', {
    sha256_email_address: '".hash('sha256', strtolower(trim($order->customer['email_address'])))."',
    address: {
      sha256_first_name: '".hash('sha256', strtolower(trim($order->customer['firstname'])))."',
      sha256_last_name: '".hash('sha256', strtolower(trim($order->customer['lastname'])))."',
      street: ".jsonValueGoogleAnalytics($order->customer['street_address']).",
      city: ".jsonValueGoogleAnalytics($order->customer['city']).",
      region: ".jsonValueGoogleAnalytics($order->customer['state']).",
      postal_code: ".jsonValueGoogleAnalytics($order->customer['postcode']).",
      country: ".jsonValueGoogleAnalytics($order->customer['country_iso_2'])."
    }
  });
  gtag('event', 'conversion', {
    send_to: '".MODULE_GOOGLE_ANALYTICS_ADS_CONVERSION_ID."',
    transaction_id: '".$order->info['orders_id']."',
    currency: '".$order->info['currency']."',
    value: ".numberFormatGoogleAnalytics($order->info['pp_total'])."
  });";
  
    return $addCode;
  }


  function getItemDetailsGoogleAnalytics($data, $use_qty=true) {
    global $xtPrice, $PHP_SELF;

    $item = array();
    foreach ($data as $k => $v) {
      $k = str_replace('products_', '', $k);
      $item[$k] = $v;
    }

    if (strpos($PHP_SELF, 'checkout') === false
        && strpos($PHP_SELF, 'shopping_cart') === false
        )
    {
      $item['price'] = $xtPrice->xtcGetPrice($item['id'], false, 1, $item['tax_class_id']);
    }
    
    $index = defined('MODULE_GOOGLE_ANALYTICS_ITEM_ID') ? MODULE_GOOGLE_ANALYTICS_ITEM_ID : 'model';
    $item_data = "
      {
        item_id: '".str_replace(array('<', '>'), array('\\x3C', '\\x3E'), addslashes($item[$index]))."',
        item_name: '".addslashes($item['name'])."',
        price: ".numberFormatGoogleAnalytics($item['price']).",
        quantity: ".(($use_qty && isset($item['quantity']) && $item['quantity'] > 0) ? $item['quantity'] : 1)."
      }";

    return $item_data;
  }


  function numberFormatGoogleAnalytics($price) {
    return number_format((float)$price, 2, '.', '');
  }
