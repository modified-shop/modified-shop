<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // downloads
  $downloads_query = xtc_db_query("SELECT opd.orders_id,
                                          opd.orders_products_id, 
                                          opd.orders_products_filename,
                                          opd.orders_products_download_id,
                                          o.customers_id, 
                                          o.customers_email_address
                                     FROM ".TABLE_ORDERS_PRODUCTS_DOWNLOAD." opd 
                                     JOIN ".TABLE_ORDERS." o 
                                          ON o.orders_id = opd.orders_id
                                    WHERE download_key = ''");
  if (xtc_db_num_rows($downloads_query) > 0) {
    while ($downloads = xtc_db_fetch_array($downloads_query)) {
      $download_key = bin2hex(random_bytes(16));
      xtc_db_query("UPDATE ".TABLE_ORDERS_PRODUCTS_DOWNLOAD."
                       SET download_key = '".xtc_db_input($download_key)."'
                     WHERE orders_products_download_id = '".(int)$downloads['orders_products_download_id']."'");
    }
  }

  // data of deleted accounts, the database can give their id to a new account
  $orphan_query_array = array(
    TABLE_ORDERS => "UPDATE ".TABLE_ORDERS." o
                LEFT JOIN ".TABLE_CUSTOMERS." c
                          ON c.customers_id = o.customers_id
                      SET o.customers_id = 0
                    WHERE o.customers_id > 0
                      AND c.customers_id IS NULL",
    TABLE_COUPON_GV_QUEUE => "UPDATE ".TABLE_COUPON_GV_QUEUE." q
                         LEFT JOIN ".TABLE_CUSTOMERS." c
                                   ON c.customers_id = q.customer_id
                               SET q.customer_id = 0
                             WHERE q.customer_id > 0
                               AND c.customers_id IS NULL",
    TABLE_COUPON_REDEEM_TRACK => "UPDATE ".TABLE_COUPON_REDEEM_TRACK." t
                             LEFT JOIN ".TABLE_CUSTOMERS." c
                                       ON c.customers_id = t.customer_id
                                   SET t.customer_id = 0
                                 WHERE t.customer_id > 0
                                   AND c.customers_id IS NULL",
    TABLE_COUPON_EMAIL_TRACK => "UPDATE ".TABLE_COUPON_EMAIL_TRACK." t
                            LEFT JOIN ".TABLE_CUSTOMERS." c
                                      ON c.customers_id = t.customer_id_sent
                                  SET t.customer_id_sent = 0
                                WHERE t.customer_id_sent > 0
                                  AND c.customers_id IS NULL",
    TABLE_REVIEWS => "UPDATE ".TABLE_REVIEWS." r
                 LEFT JOIN ".TABLE_CUSTOMERS." c
                           ON c.customers_id = r.customers_id
                       SET r.customers_id = NULL
                     WHERE r.customers_id > 0
                       AND c.customers_id IS NULL",
    // the subscription stays, like on the deletion of an account
    TABLE_NEWSLETTER_RECIPIENTS => "UPDATE ".TABLE_NEWSLETTER_RECIPIENTS." nr
                               LEFT JOIN ".TABLE_CUSTOMERS." c
                                         ON c.customers_id = nr.customers_id
                                     SET nr.customers_id = 0
                                   WHERE nr.customers_id > 0
                                     AND c.customers_id IS NULL",
    TABLE_CUSTOMERS_INFO => "DELETE i
                               FROM ".TABLE_CUSTOMERS_INFO." i
                          LEFT JOIN ".TABLE_CUSTOMERS." c
                                    ON c.customers_id = i.customers_info_id
                              WHERE c.customers_id IS NULL",
    TABLE_COUPON_GV_CUSTOMER => "DELETE g
                                   FROM ".TABLE_COUPON_GV_CUSTOMER." g
                              LEFT JOIN ".TABLE_CUSTOMERS." c
                                        ON c.customers_id = g.customer_id
                                  WHERE c.customers_id IS NULL",
    // admin_access also holds the row groups
    TABLE_ADMIN_ACCESS => "DELETE a
                             FROM ".TABLE_ADMIN_ACCESS." a
                        LEFT JOIN ".TABLE_CUSTOMERS." c
                                  ON c.customers_id = a.customers_id
                            WHERE c.customers_id IS NULL
                              AND a.customers_id REGEXP '^[0-9]+$'",
  );
  // the database update creates the support log only after this step, a missing table has no rows;
  // a failed check keeps the statement, so a missing table is reported instead of passed over
  $support_log_query = xtc_db_query("SHOW TABLES LIKE '".str_replace('_', '\_', TABLE_CUSTOMERS_AUTH_SUPPORT_LOG)."'");
  if ($support_log_query === false || xtc_db_num_rows($support_log_query) > 0) {
    $orphan_query_array[TABLE_CUSTOMERS_AUTH_SUPPORT_LOG] = "UPDATE ".TABLE_CUSTOMERS_AUTH_SUPPORT_LOG." l
                                                        LEFT JOIN ".TABLE_CUSTOMERS." c
                                                                  ON c.customers_id = l.customers_id
                                                              SET l.customers_id = 0
                                                            WHERE l.customers_id > 0
                                                              AND c.customers_id IS NULL";
  }
  $orphan_array = array(
    TABLE_ADDRESS_BOOK,
    TABLE_CUSTOMERS_BASKET,
    TABLE_CUSTOMERS_BASKET_ATTRIBUTES,
    TABLE_CUSTOMERS_IP,
    TABLE_CUSTOMERS_MEMO,
    TABLE_CUSTOMERS_STATUS_HISTORY,
    TABLE_PRODUCTS_NOTIFICATIONS,
  );
  // module tables only while the module is installed, its install cleans them again
  if (defined('MODULE_CHECKOUT_EXPRESS_STATUS')) {
    $orphan_array[] = TABLE_CUSTOMERS_CHECKOUT;
  }
  if (defined('MODULE_SYSTEM_DSGVO_STATUS')) {
    $orphan_array[] = 'customers_dsgvo';
  }
  if (defined('MODULE_WISHLIST_SYSTEM_STATUS')) {
    $orphan_array[] = TABLE_CUSTOMERS_WISHLIST;
    $orphan_array[] = TABLE_CUSTOMERS_WISHLIST_ATTRIBUTES;
  }
  if (defined('MODULE_SHOPPING_CART_PAYPAL_PLAN_CART_STATUS')) {
    $orphan_array[] = 'customers_basket_plans';
    $orphan_array[] = 'customers_wishlist_plans';
  }
  foreach ($orphan_array as $orphan_table) {
    $orphan_query_array[$orphan_table] = "DELETE t
                                            FROM `".$orphan_table."` t
                                       LEFT JOIN ".TABLE_CUSTOMERS." c
                                                 ON c.customers_id = t.customers_id
                                           WHERE c.customers_id IS NULL";
  }
  // each statement only touches rows of missing accounts, the caller reports the failed ones for a new run
  $system_update_error = array();
  foreach ($orphan_query_array as $orphan_table => $orphan_query) {
    if (xtc_db_query($orphan_query) === false) {
      $system_update_error[] = $orphan_table;
    }
  }

  // whos online
  $primary = false;
  $whosonline_query = xtc_db_query("SHOW INDEX FROM ".TABLE_WHOS_ONLINE);
  while ($whosonline = xtc_db_fetch_array($whosonline_query)) {
    if ($whosonline['Key_name'] == 'PRIMARY' && $whosonline['Column_name'] == 'session_id') {
      $primary = true;
    }
  }

  if ($primary === false) {
    xtc_db_query("TRUNCATE ".TABLE_WHOS_ONLINE);
    xtc_db_query("ALTER TABLE ".TABLE_WHOS_ONLINE." ADD PRIMARY KEY (session_id)");
  }

  if (defined('MODULE_ORDER_TOTAL_COUPON_SPECIAL_PRICES')) {
    $status = MODULE_ORDER_TOTAL_COUPON_SPECIAL_PRICES == 'false' ? 0 : 1;
    xtc_db_query("UPDATE ".TABLE_COUPONS."
                     SET coupon_specials = '".$status."'");
  }
  
  // exclude payments
  if (defined('MODULE_EXCLUDE_PAYMENT_NUMBER')) {
    for ($i = 1; $i <= MODULE_EXCLUDE_PAYMENT_NUMBER; $i ++) {
      xtc_db_query("UPDATE " . TABLE_CONFIGURATION . "
                       SET set_function = 'xtc_cfg_checkbox_unallowed_module(\'shipping\', \'configuration[MODULE_EXCLUDE_PAYMENT_SHIPPING_".$i."]\','
                     WHERE configuration_key = 'MODULE_EXCLUDE_PAYMENT_SHIPPING_".$i."'");

      xtc_db_query("UPDATE " . TABLE_CONFIGURATION . "
                       SET set_function = 'xtc_cfg_checkbox_unallowed_module(\'payment\', \'configuration[MODULE_EXCLUDE_PAYMENT_PAYMENT_".$i."]\','
                     WHERE configuration_key = 'MODULE_EXCLUDE_PAYMENT_PAYMENT_".$i."'");
    }
  }

  // personal offer
  $customers_status_query = xtc_db_query("SELECT *
                                            FROM ".TABLE_CUSTOMERS_STATUS."
                                        GROUP BY customers_status_id");
  while ($customers_status = xtc_db_fetch_array($customers_status_query)) {
    $check_query = xtc_db_query("SHOW KEYS 
                                      FROM ".TABLE_PERSONAL_OFFERS_BY.$customers_status['customers_status_id']." 
                                     WHERE Key_name = 'idx_quantity'");
    if (xtc_db_num_rows($check_query) < 1) {
      xtc_db_query("ALTER TABLE ".TABLE_PERSONAL_OFFERS_BY.$customers_status['customers_status_id']."  ADD KEY `idx_quantity` (`quantity`)");
    }
  }

  // customer groups, the admin wrote the rows only for languages with the admin flag
  require_once(DIR_FS_INC.'xtc_add_customers_status_language_rows.inc.php');
  $customers_status_languages_query = xtc_db_query("SELECT languages_id
                                                      FROM ".TABLE_LANGUAGES."
                                                     WHERE status = '1'
                                                        OR status_admin = '1'");
  while ($customers_status_languages = xtc_db_fetch_array($customers_status_languages_query)) {
    xtc_add_customers_status_language_rows($customers_status_languages['languages_id']);
  }

  // update tax rates
  $tax_class_id_array = array(
    '1' => 'DE::Standardsatz||EN::Standard rate',
    '2' => 'DE::ermäßigter Satz 1||EN::reduced rate 1',
    '3' => 'DE::ermäßigter Satz 2||EN::reduced rate 2',
    '4' => 'DE::stark ermäßigter Satz||EN::highly reduced rate',
    '5' => 'DE::Zwischensatz||EN::Intermediate rate',
  );

  xtc_db_query("ALTER TABLE ".TABLE_TAX_CLASS." MODIFY tax_class_title VARCHAR(255) NOT NULL");

  foreach ($tax_class_id_array as $tax_class_id => $tax_class_title) {                                        
    $tax_class_title = decode_utf8($tax_class_title);

    $check_query = xtc_db_query("SELECT *
                                   FROM ".TABLE_TAX_CLASS."
                                  WHERE tax_class_id = ".$tax_class_id);
    if (xtc_db_num_rows($check_query) == 0) {
      $sql_data_array = array(
        'tax_class_id' => $tax_class_id,
        'tax_class_title' => $tax_class_title,
        'date_added' => 'now()'
      );
      xtc_db_perform(TABLE_TAX_CLASS, $sql_data_array);
    } else {
      $check = xtc_db_fetch_array($check_query);
      if ($check['tax_class_title'] != $tax_class_title) {
        xtc_db_query("UPDATE ".TABLE_TAX_CLASS."
                         SET tax_class_title = '".xtc_db_input($tax_class_title)."'
                       WHERE tax_class_id = ".$tax_class_id);
      }
    }
  }
  
  // delete duplicate content
  if (defined('REVIEWS_PURCHASED_INFOS')
      && REVIEWS_PURCHASED_INFOS != ''
      )
  {
    $content_query = xtc_db_query("SELECT *
                                     FROM ".TABLE_CONTENT_MANAGER."
                                    WHERE content_title = '".xtc_db_input('Information on the authenticity of customer reviews')."'");
    if (xtc_db_num_rows($content_query) > 1) {
      while ($content = xtc_db_fetch_array($content_query)) {
        if ($content['content_group'] != REVIEWS_PURCHASED_INFOS) {
          xtc_db_query("DELETE FROM ".TABLE_CONTENT_MANAGER."
                              WHERE content_group = '".(int)$content['content_group']."'");
        }
      }
    }
  }
  
  // install new configurations
  if (file_exists(DIR_FS_CATALOG.DIR_ADMIN.'includes/configuration_installer.php')) {
    define('_VALID_XTC', true);
    include(DIR_FS_CATALOG.DIR_ADMIN.'includes/configuration_installer.php');
  }
  
  // check phpfastcache
  if (is_dir(DIR_FS_EXTERNAL.'phpfastcache') && !is_dir(DIR_FS_EXTERNAL.'Phpfastcache')) {
    rename(DIR_FS_EXTERNAL.'phpfastcache', DIR_FS_EXTERNAL.'Phpfastcache');
  }
  
  // update htaccess
  if (is_file(DIR_FS_CATALOG.'.htaccess')) {
    $rewrite = false;
  
    $htaccess = file(DIR_FS_CATALOG.'.htaccess');
    if (is_array($htaccess)) {
      $file = '';
      foreach ($htaccess as $line) {
        if (preg_match('#^ErrorDocument[\s]+([0-9]+)[\s]+\/sitemap\.html\?error\=([0-9]+)$#', $line, $matches)) {
          $line = sprintf("ErrorDocument %s /error.php?error=%s\n", $matches[1], $matches[2]);
          $rewrite = true;
        }
        $file .= $line;
      }
    
      if ($rewrite === true) {
        file_put_contents(DIR_FS_CATALOG.'.htaccess', $file);
      }
    }
  }

  // delete old tracking group
  xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                   SET configuration_group_id = '6'
                 WHERE configuration_group_id = '24'");
  
  // set shipping title
  xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                   SET configuration_value = 'shipping_default'
                 WHERE configuration_key = 'SHOW_SHIPPING_MODULE_TITLE'
                   AND configuration_value = 'standard'");

  // scheduled task
  $scheduled_tasks_array = array();
  $scheduled_query = xtc_db_query("SELECT *
                                     FROM ".TABLE_SCHEDULED_TASKS);
  while ($scheduled = xtc_db_fetch_array($scheduled_query)) {
    $scheduled_tasks_array[] = $scheduled['tasks'];
  }
  
  if (defined('MODULE_SITEMAPORG_STATUS')
      && !in_array('export_sitemap', $scheduled_tasks_array)
      )
  {
    xtc_db_query("INSERT INTO " . TABLE_SCHEDULED_TASKS . " (time_regularity, time_unit, status, tasks) VALUES ('1', 'd',  '".((MODULE_SITEMAPORG_STATUS == 'True') ? 1 : 0)."', 'export_sitemap')");
  }

  if (defined('MODULE_SHOPVOTE_STATUS')
      && !in_array('shopvote_import', $scheduled_tasks_array)
      )
  {
    xtc_db_query("INSERT INTO " . TABLE_SCHEDULED_TASKS . " (time_regularity, time_unit, status, tasks) VALUES ('1', 'h',  '".((MODULE_SHOPVOTE_STATUS == 'true') ? 1 : 0)."', 'shopvote_import')");
  }

  if (defined('MODULE_TRUSTEDSHOPS_STATUS')
      && !in_array('trustedshops_import', $scheduled_tasks_array)
      )
  {
    $check_query = xtc_db_query("SELECT *
                                   FROM ".TABLE_TRUSTEDSHOPS."
                                  WHERE product_sticker_api = 1
                                    AND status = 1");
    xtc_db_query("INSERT INTO " . TABLE_SCHEDULED_TASKS . " (time_regularity, time_unit, status, tasks) VALUES ('1', 'h',  '".((xtc_db_num_rows($check_query) > 0) ? 1 : 0)."', 'trustedshops_import')");
  }

  if (defined('MODULE_AVALEX_STATUS')
      && !in_array('avalex_update', $scheduled_tasks_array)
      )
  {
    xtc_db_query("INSERT INTO " . TABLE_SCHEDULED_TASKS . " (time_regularity, time_unit, status, tasks) VALUES ('1', 'h',  '".((MODULE_AVALEX_STATUS == 'True') ? 1 : 0)."', 'avalex_update')");
  }

  if (defined('MODULE_JANOLAW_STATUS')
      && !in_array('janolaw_update', $scheduled_tasks_array)
      )
  {
    xtc_db_query("INSERT INTO " . TABLE_SCHEDULED_TASKS . " (time_regularity, time_unit, status, tasks) VALUES ('1', 'h',  '".((MODULE_JANOLAW_STATUS == 'True') ? 1 : 0)."', 'janolaw_update')");
  }

  if (defined('MODULE_PROTECTEDSHOPS_STATUS')
      && !in_array('protectedshops_update', $scheduled_tasks_array)
      )
  {
    xtc_db_query("INSERT INTO " . TABLE_SCHEDULED_TASKS . " (time_regularity, time_unit, status, tasks) VALUES ('1', 'h',  '".((MODULE_PROTECTEDSHOPS_STATUS == 'true') ? 1 : 0)."', 'protectedshops_update')");
  }

  if (defined('MODULE_MAGNALISTER_STATUS')
      && !in_array('magnalister', $scheduled_tasks_array)
      )
  {
    xtc_db_query("INSERT INTO " . TABLE_SCHEDULED_TASKS . " (time_regularity, time_unit, status, tasks) VALUES ('15', 'm',  '".((MODULE_MAGNALISTER_STATUS == 'True') ? 1 : 0)."', 'magnalister')");
  }

  if (defined('MODULE_TAX_EU_STATUS')
      && !in_array('tax_eu_maintenance', $scheduled_tasks_array)
      )
  {
    xtc_db_query("INSERT INTO " . TABLE_SCHEDULED_TASKS . " (time_regularity, time_unit, status, tasks) VALUES ('1', 'd',  '".((MODULE_TAX_EU_STATUS == 'true') ? 1 : 0)."', 'tax_eu_maintenance')");
  }

  if (defined('MODULE_PAYMENT_PAYPAL_SECRET')
      && !in_array('paypal_tracking', $scheduled_tasks_array)
      )
  {
    $check_query = xtc_db_query("SELECT * 
                                   FROM ".TABLE_CONFIGURATION."
                                  WHERE configuration_key LIKE 'MODULE_PAYMENT_PAYPAL%_STATUS' 
                                    AND configuration_value = 'True'");
    xtc_db_query("INSERT INTO " . TABLE_SCHEDULED_TASKS . " (time_regularity, time_unit, status, tasks) VALUES ('1', 'h',  '".((xtc_db_num_rows($check_query) > 0) ? 1 : 0)."', 'paypal_tracking')");
  }

  // sitemap
  if (defined('MODULE_SITEMAPORG_STATUS')) {
    xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                     SET use_function = 'xtc_get_email_language_names',
                         set_function = 'xtc_cfg_input_email_language;MODULE_SITEMAPORG_FILE'
                   WHERE configuration_key = 'MODULE_SITEMAPORG_FILE'");
  }
    
  // reviews
  if (defined('MODULE_TRUSTEDSHOPS_STATUS') || defined('MODULE_SHOPVOTE_STATUS')) {
    $table_array = array(
      array('table' => TABLE_REVIEWS, 'column' => 'external_id', 'default' => 'VARCHAR(256)'),
      array('table' => TABLE_REVIEWS, 'column' => 'external_source', 'default' => 'VARCHAR(32)'),
    );
    foreach ($table_array as $table) {
      $check_query = xtc_db_query("SHOW COLUMNS FROM ".$table['table']." LIKE '".xtc_db_input($table['column'])."'");
      if (xtc_db_num_rows($check_query) < 1) {
        xtc_db_query("ALTER TABLE ".$table['table']." ADD ".$table['column']." ".$table['default']."");
      }
    }

    $table_array = array(
      array('table' => TABLE_REVIEWS, 'column' => 'external_id', 'name' => 'idx_external_id'),
      array('table' => TABLE_REVIEWS, 'column' => 'external_source', 'name' => 'idx_external_source'),
    );
    foreach ($table_array as $table) {
      $check_query = xtc_db_query("SHOW INDEX FROM ".$table['table']." WHERE Column_name = '".xtc_db_input($table['column'])."'");
      if (xtc_db_num_rows($check_query) < 1) {
        xtc_db_query("ALTER TABLE ".$table['table']." ADD INDEX ".$table['name']." (".$table['column'].")");            
      }
    }
  }
  
  // delete invalid geo_zones
  xtc_db_query("DELETE z2gz 
                  FROM ".TABLE_ZONES_TO_GEO_ZONES." z2gz 
             LEFT JOIN ".TABLE_GEO_ZONES." gz 
                       ON gz.geo_zone_id = z2gz.geo_zone_id 
                 WHERE gz.geo_zone_id IS NULL");
  
  // reset paypal allowed zones
  $paypal_module_array = array(
    'MODULE_PAYMENT_PAYPALACDC_ALLOWED',
    'MODULE_PAYMENT_PAYPALBANCONTACT_ALLOWED',
    'MODULE_PAYMENT_PAYPALBLIK_ALLOWED',
    'MODULE_PAYMENT_PAYPALEPS_ALLOWED',
    'MODULE_PAYMENT_PAYPALGIROPAY_ALLOWED',
    'MODULE_PAYMENT_PAYPALIDEAL_ALLOWED',
    'MODULE_PAYMENT_PAYPALMYBANK_ALLOWED',
    'MODULE_PAYMENT_PAYPALPRZELEWY_ALLOWED',
    'MODULE_PAYMENT_PAYPALPUI_ALLOWED',
    'MODULE_PAYMENT_PAYPALTRUSTLY_ALLOWED',
  );
  
  foreach ($paypal_module_array as $paypal_module) {
    if (defined($paypal_module)) {
      xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                       SET configuration_value = ''
                     WHERE configuration_key = '".xtc_db_input($paypal_module)."'");
    }
  }
  
  // rename config key
  $config_array = array(
    'MAX_DISPLAY_CONTENT_MANAGER' => 'MAX_DISPLAY_CONTENT_MANAGER_RESULTS',
    'MAX_DISPLAY_CROSS_SELL_GROUPS' => 'MAX_DISPLAY_CROSS_SELL_GROUPS_RESULTS',
    'MAX_DISPLAY_CURRENCIES' => 'MAX_DISPLAY_CURRENCIES_RESULTS',
    'MAX_DISPLAY_CUSTOMERS_STATUS' => 'MAX_DISPLAY_CUSTOMERS_STATUS_RESULTS',
    'MAX_DISPLAY_LIST_CUSTOMERS' => 'MAX_DISPLAY_CUSTOMERS_RESULTS',
    'MAX_DISPLAY_LANGUAGES' => 'MAX_DISPLAY_LANGUAGES_RESULTS',
    'MAX_DISPLAY_NEWSLETTER_RECIPIENTS' => 'MAX_DISPLAY_NEWSLETTER_RECIPIENTS_RESULTS',
    'MAX_DISPLAY_ORDERS_STATUS' => 'MAX_DISPLAY_ORDERS_STATUS_RESULTS',
    'MAX_DISPLAY_PARCEL_CARRIER' => 'MAX_DISPLAY_PARCEL_CARRIER_RESULTS',
    'MAX_DISPLAY_PRODUCTS_VPE' => 'MAX_DISPLAY_PRODUCTS_VPE_RESULTS',
    'MAX_DISPLAY_SHIPPING_STATUS' => 'MAX_DISPLAY_SHIPPING_STATUS_RESULTS',
    'MAX_DISPLAY_STATS_STATS_PRODUCTS_PURCHASED_RESULTS' => 'MAX_DISPLAY_STATS_PRODUCTS_PURCHASED_RESULTS',
    'MAX_DISPLAY_TAX_CLASSES' => 'MAX_DISPLAY_TAX_CLASSES_RESULTS',

    'MODULE_DHL_STATUS' => 'MODULE_DHL_BUSINESS_STATUS',
    'MODULE_DHL_USER' => 'MODULE_DHL_BUSINESS_USER',
    'MODULE_DHL_SIGNATURE' => 'MODULE_DHL_BUSINESS_SIGNATURE',
    'MODULE_DHL_EKP' => 'MODULE_DHL_BUSINESS_EKP',
    'MODULE_DHL_ACCOUNT' => 'MODULE_DHL_BUSINESS_ACCOUNT',
    'MODULE_DHL_PREFIX' => 'MODULE_DHL_BUSINESS_PREFIX',
    'MODULE_DHL_WEIGHT_CN23' => 'MODULE_DHL_BUSINESS_WEIGHT_CN23',
    'MODULE_DHL_NOTIFICATION' => 'MODULE_DHL_BUSINESS_NOTIFICATION',
    'MODULE_DHL_STATUS_UPDATE' => 'MODULE_DHL_BUSINESS_STATUS_UPDATE',
    'MODULE_DHL_CODING' => 'MODULE_DHL_BUSINESS_CODING',
    'MODULE_DHL_PRODUCT' => 'MODULE_DHL_BUSINESS_PRODUCT',
    'MODULE_DHL_RETOURE' => 'MODULE_DHL_BUSINESS_RETOURE',
    'MODULE_DHL_PERSONAL' => 'MODULE_DHL_BUSINESS_PERSONAL',
    'MODULE_DHL_NO_NEIGHBOUR' => 'MODULE_DHL_BUSINESS_NO_NEIGHBOUR',
    'MODULE_DHL_AVS' => 'MODULE_DHL_BUSINESS_AVS',
    'MODULE_DHL_IDENT' => 'MODULE_DHL_BUSINESS_IDENT',
    'MODULE_DHL_PARCEL_OUTLET' => 'MODULE_DHL_BUSINESS_PARCEL_OUTLET',
    'MODULE_DHL_BULKY' => 'MODULE_DHL_BUSINESS_BULKY',
    'MODULE_DHL_DISPLAY_LABEL' => 'MODULE_DHL_BUSINESS_DISPLAY_LABEL',
    'MODULE_DHL_PREMIUM' => 'MODULE_DHL_BUSINESS_PREMIUM',
    'MODULE_DHL_ENDORSEMENT' => 'MODULE_DHL_BUSINESS_ENDORSEMENT',
    'MODULE_DHL_COMPANY' => 'MODULE_DHL_BUSINESS_COMPANY',
    'MODULE_DHL_FIRSTNAME' => 'MODULE_DHL_BUSINESS_FIRSTNAME',
    'MODULE_DHL_LASTNAME' => 'MODULE_DHL_BUSINESS_LASTNAME',
    'MODULE_DHL_ADDRESS' => 'MODULE_DHL_BUSINESS_ADDRESS',
    'MODULE_DHL_POSTCODE' => 'MODULE_DHL_BUSINESS_POSTCODE',
    'MODULE_DHL_CITY' => 'MODULE_DHL_BUSINESS_CITY',
    'MODULE_DHL_TELEPHONE' => 'MODULE_DHL_BUSINESS_TELEPHONE',
    'MODULE_DHL_ACCOUNT_OWNER' => 'MODULE_DHL_BUSINESS_ACCOUNT_OWNER',
    'MODULE_DHL_ACCOUNT_NUMBER' => 'MODULE_DHL_BUSINESS_ACCOUNT_NUMBER',
    'MODULE_DHL_BANK_CODE' => 'MODULE_DHL_BUSINESS_BANK_CODE',
    'MODULE_DHL_BANK_NAME' => 'MODULE_DHL_BUSINESS_BANK_NAME',
    'MODULE_DHL_IBAN' => 'MODULE_DHL_BUSINESS_IBAN',
    'MODULE_DHL_BIC' => 'MODULE_DHL_BUSINESS_BIC',
  );

  // google analytics
  if (defined('TRACKING_GOOGLEANALYTICS_ID')
      && TRACKING_GOOGLEANALYTICS_ID != ''
      )
  {
    $config_array['TRACKING_GOOGLEANALYTICS_ACTIVE'] = 'MODULE_GOOGLE_ANALYTICS_STATUS';
    $config_array['TRACKING_GOOGLEANALYTICS_ID'] = 'MODULE_GOOGLE_ANALYTICS_TAG_ID';
    $config_array['TRACKING_GOOGLE_LINKID'] = 'MODULE_GOOGLE_ANALYTICS_LINKID';
    $config_array['TRACKING_GOOGLE_DISPLAY'] = 'MODULE_GOOGLE_ANALYTICS_DISPLAY';
    $config_array['TRACKING_GOOGLE_ECOMMERCE'] = 'MODULE_GOOGLE_ANALYTICS_ECOMMERCE';
    
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, set_function, date_added) VALUES ('MODULE_GOOGLE_ANALYTICS_ADS_ID', '',  '6', '1', '', now())");
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, set_function, date_added) VALUES ('MODULE_GOOGLE_ANALYTICS_ADS_CONVERSION_ID', '',  '6', '1', '', now())");
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, set_function, date_added) VALUES ('MODULE_GOOGLE_ANALYTICS_COUNT_ADMIN', '".TRACKING_COUNT_ADMIN_ACTIVE."',  '6', '1', 'xtc_cfg_select_option(array(\'true\', \'false\'), ', now())");
  }
  
  // matomo
  if (defined('TRACKING_PIWIK_ID')
      && TRACKING_PIWIK_ID != ''
      )
  {
    $config_array['TRACKING_PIWIK_ACTIVE'] = 'MODULE_MATOMO_ANALYTICS_STATUS';
    $config_array['TRACKING_PIWIK_ID'] = 'MODULE_MATOMO_ANALYTICS_ID';
    $config_array['TRACKING_PIWIK_LOCAL_PATH'] = 'MODULE_MATOMO_ANALYTICS_LOCAL_PATH';
    $config_array['TRACKING_PIWIK_GOAL'] = 'MODULE_MATOMO_ANALYTICS_GOAL';
    
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, set_function, date_added) VALUES ('MODULE_MATOMO_ANALYTICS_COUNT_ADMIN', '".TRACKING_COUNT_ADMIN_ACTIVE."',  '6', '1', 'xtc_cfg_select_option(array(\'true\', \'false\'), ', now())");
  }

  // facebook
  if (defined('TRACKING_FACEBOOK_ID')
      && TRACKING_FACEBOOK_ID != ''
      )
  {
    $config_array['TRACKING_FACEBOOK_ACTIVE'] = 'MODULE_FACEBOOK_PIXEL_STATUS';
    $config_array['TRACKING_FACEBOOK_ID'] = 'MODULE_FACEBOOK_PIXEL_ID';
    
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, set_function, date_added) VALUES ('MODULE_FACEBOOK_PIXEL_COUNT_ADMIN', '".TRACKING_COUNT_ADMIN_ACTIVE."',  '6', '1', 'xtc_cfg_select_option(array(\'true\', \'false\'), ', now())");
  }
  
  // google conversion tracking, moved to the google analytics module
  if (defined('GOOGLE_CONVERSION')
      && GOOGLE_CONVERSION == 'true'
      && defined('GOOGLE_CONVERSION_ID')
      && GOOGLE_CONVERSION_ID != ''
      )
  {
    $conversion_id = 'AW-'.GOOGLE_CONVERSION_ID;
    $conversion_label = $conversion_id;
    if (defined('GOOGLE_CONVERSION_LABEL') && GOOGLE_CONVERSION_LABEL != '') {
      $conversion_label .= '/'.GOOGLE_CONVERSION_LABEL;
    }

    // never overwrite a value the shop owner has already entered
    xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                     SET configuration_value = '".xtc_db_input($conversion_id)."'
                   WHERE configuration_key = 'MODULE_GOOGLE_ANALYTICS_ADS_ID'
                     AND configuration_value = ''");
    xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                     SET configuration_value = '".xtc_db_input($conversion_label)."'
                   WHERE configuration_key = 'MODULE_GOOGLE_ANALYTICS_ADS_CONVERSION_ID'
                     AND configuration_value = ''");

    // without a measurement id the module only emits the ads tag, which is what
    // the legacy tag did, so switching it on collects nothing new
    if (!defined('MODULE_GOOGLE_ANALYTICS_TAG_ID') || MODULE_GOOGLE_ANALYTICS_TAG_ID == '') {
      xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                       SET configuration_value = 'true'
                     WHERE configuration_key = 'MODULE_GOOGLE_ANALYTICS_STATUS'");
    }
  }

  // afterbuy, the configuration group became a system module
  if (defined('AFTERBUY_ACTIVATED')) {
    $afterbuy_keys = array(
      'AFTERBUY_ACTIVATED' => 'MODULE_AFTERBUY_STATUS',
      'AFTERBUY_PARTNERID' => 'MODULE_AFTERBUY_PARTNERID',
      'AFTERBUY_PARTNERPASS' => 'MODULE_AFTERBUY_PARTNERPASS',
      'AFTERBUY_USERID' => 'MODULE_AFTERBUY_USERID',
      'AFTERBUY_ORDERSTATUS' => 'MODULE_AFTERBUY_ORDERSTATUS',
      'AFTERBUY_DEALERS' => 'MODULE_AFTERBUY_DEALERS',
      'AFTERBUY_IGNORE_GROUPE' => 'MODULE_AFTERBUY_IGNORE_GROUPS',
    );

    // a shop that never set the interface up gets no module, only the keys go
    $afterbuy_in_use = (AFTERBUY_ACTIVATED == 'true'
                        || (defined('AFTERBUY_PARTNERID') && AFTERBUY_PARTNERID != '')
                        );

    if ($afterbuy_in_use === true) {
      $afterbuy_sort_order = 1;
      foreach ($afterbuy_keys as $afterbuy_old_key => $afterbuy_new_key) {
        if (!defined($afterbuy_new_key)) {
          xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                           SET configuration_key = '".$afterbuy_new_key."',
                               configuration_group_id = '6',
                               sort_order = '".$afterbuy_sort_order."'
                         WHERE configuration_key = '".$afterbuy_old_key."'");
        }
        $afterbuy_sort_order++;
      }

      // the group ids were typed into a text field, the module offers the groups as checkboxes
      $afterbuy_set_function = 'xtc_cfg_multi_checkbox(\'xtc_get_customers_statuses_no_admin\', \'chr(44)\',';
      xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                       SET set_function = '".xtc_db_input($afterbuy_set_function)."'
                     WHERE configuration_key IN ('MODULE_AFTERBUY_DEALERS', 'MODULE_AFTERBUY_IGNORE_GROUPS')");

      // MODULE_AFTERBUY_ORDER_MAIL is new, and the update from 1.0.6.4 to 2.0.0.0 deletes
      // AFTERBUY_DEALERS and AFTERBUY_IGNORE_GROUPE, so for that upgrade path the rename above
      // finds nothing and the module would end up with part of its settings missing
      $afterbuy_status_function = 'xtc_cfg_select_option(array(\'true\', \'false\'), ';
      $afterbuy_defaults = array(
        'MODULE_AFTERBUY_STATUS' => array('value' => 'false', 'sort_order' => 1, 'set_function' => $afterbuy_status_function, 'use_function' => ''),
        'MODULE_AFTERBUY_PARTNERID' => array('value' => '', 'sort_order' => 2, 'set_function' => '', 'use_function' => ''),
        'MODULE_AFTERBUY_PARTNERPASS' => array('value' => '', 'sort_order' => 3, 'set_function' => '', 'use_function' => ''),
        'MODULE_AFTERBUY_USERID' => array('value' => '', 'sort_order' => 4, 'set_function' => '', 'use_function' => ''),
        'MODULE_AFTERBUY_ORDERSTATUS' => array('value' => '1', 'sort_order' => 5, 'set_function' => 'xtc_cfg_pull_down_order_statuses(', 'use_function' => 'xtc_get_order_status_name'),
        'MODULE_AFTERBUY_DEALERS' => array('value' => '', 'sort_order' => 6, 'set_function' => $afterbuy_set_function, 'use_function' => ''),
        'MODULE_AFTERBUY_IGNORE_GROUPS' => array('value' => '', 'sort_order' => 7, 'set_function' => $afterbuy_set_function, 'use_function' => ''),
        'MODULE_AFTERBUY_ORDER_MAIL' => array('value' => 'true', 'sort_order' => 8, 'set_function' => $afterbuy_status_function, 'use_function' => ''),
      );

      // a key renamed above is in the table but not defined as a constant, so ask the table
      foreach ($afterbuy_defaults as $afterbuy_key => $afterbuy_default) {
        $afterbuy_key_query = xtc_db_query("SELECT configuration_id
                                              FROM ".TABLE_CONFIGURATION."
                                             WHERE configuration_key = '".$afterbuy_key."'");
        if (xtc_db_num_rows($afterbuy_key_query) > 0) {
          continue;
        }

        $sql_data_array = array(
          'configuration_key' => $afterbuy_key,
          'configuration_value' => $afterbuy_default['value'],
          'configuration_group_id' => 6,
          'sort_order' => $afterbuy_default['sort_order'],
          'set_function' => $afterbuy_default['set_function'],
          'use_function' => $afterbuy_default['use_function'],
          'date_added' => 'now()',
        );
        xtc_db_perform(TABLE_CONFIGURATION, $sql_data_array);
      }
    }

    xtc_db_query("DELETE FROM ".TABLE_CONFIGURATION."
                   WHERE configuration_key IN ('".implode("', '", array_keys($afterbuy_keys))."')");
  }

  // keep the group as long as a third party still uses it
  $afterbuy_group_query = xtc_db_query("SELECT configuration_id FROM " . TABLE_CONFIGURATION . " WHERE configuration_group_id = '21' LIMIT 1");
  if (xtc_db_num_rows($afterbuy_group_query) == 0) {
    xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION_GROUP . " WHERE configuration_group_id = '21' AND configuration_group_title = 'Afterbuy'");
  }

  // rename config key
  foreach ($config_array as $old_config => $new_config) {
    if (!defined($new_config)) {
      xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                       SET configuration_key = '".$new_config."'
                     WHERE configuration_key = '".$old_config."'");
    }
    xtc_db_query("DELETE FROM ".TABLE_CONFIGURATION." WHERE configuration_key = '".$old_config."'");
  }

  // delete old configuration
  xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'TRACKING_COUNT_ADMIN_ACTIVE'");
  xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'TRACKING_GOOGLEANALYTICS_ACTIVE'");
  xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'TRACKING_GOOGLEANALYTICS_ID'");
  xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'TRACKING_GOOGLE_LINKID'");
  xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'TRACKING_GOOGLE_DISPLAY'");
  xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'TRACKING_GOOGLE_ECOMMERCE'");
  xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'TRACKING_PIWIK_ACTIVE'");
  xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'TRACKING_PIWIK_ID'");
  xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'TRACKING_PIWIK_LOCAL_PATH'");
  xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'TRACKING_PIWIK_GOAL'");
  xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'TRACKING_FACEBOOK_ACTIVE'");
  xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'TRACKING_FACEBOOK_ID'");

  xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'GOOGLE_CONVERSION'");
  xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'GOOGLE_CONVERSION_ID'");
  xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'GOOGLE_CONVERSION_LABEL'");
  xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'GOOGLE_LANG'");

  // keep the group as long as a third party still uses it
  $conversion_query = xtc_db_query("SELECT configuration_id FROM " . TABLE_CONFIGURATION . " WHERE configuration_group_id = '19' LIMIT 1");
  if (xtc_db_num_rows($conversion_query) == 0) {
    xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION_GROUP . " WHERE configuration_group_id = '19' AND configuration_group_title = 'Google Conversion'");
  }

  xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'MODULE_PAYMENT_EUSTANDARDTRANSFER_ACCNAM'");
  xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'MODULE_PAYMENT_EUSTANDARDTRANSFER_ACCNUM'");

  xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'MODULE_ORDER_TOTAL_COUPON_SPECIAL_PRICES'");
  xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'MODULE_ORDER_TOTAL_LOWORDERFEE_LOW_ORDER_FEE'");

  xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'MODULE_DHL_BUSINESS_PRODUCT'");

  xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'MODULE_SITEMAPORG_EXPORT'");
  xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'MODULE_SITEMAPORG_LANGUAGE'");
  
  // add columns
  $table_array = array(
    array('table' => TABLE_ADMIN_ACCESS, 'group' => 9, 'column' => 'paypal_info', 'default' => 'INT(1) NOT NULL DEFAULT 0', 'after' => 'blacklist_logs'),
    array('table' => TABLE_ADMIN_ACCESS, 'group' => 9, 'column' => 'paypal_module', 'default' => 'INT(1) NOT NULL DEFAULT 0', 'after' => 'paypal_info'),
    array('table' => TABLE_ADMIN_ACCESS, 'group' => 5, 'column' => 'newsletter_recipients', 'default' => 'INT(1) NOT NULL DEFAULT 0', 'after' => 'paypal_module'),
    array('table' => TABLE_ADMIN_ACCESS, 'group' => 9, 'column' => 'semknox', 'default' => 'INT(1) NOT NULL DEFAULT 0', 'after' => 'newsletter_recipients'),
    array('table' => TABLE_ADMIN_ACCESS, 'group' => 9, 'column' => 'dhl', 'default' => 'INT(1) NOT NULL DEFAULT 0', 'after' => 'semknox'),
    array('table' => TABLE_PRODUCTS, 'column' => 'products_garan_duration', 'default' => 'DECIMAL(4,1) NULL', 'after' => 'products_manufacturers_model'),
    array('table' => TABLE_PRODUCTS_CONTENT, 'column' => 'content_type', 'default' => "VARCHAR(32) NOT NULL DEFAULT ''", 'after' => 'content_link'),
  );
  foreach ($table_array as $table) {
    $columns_array = array();
    $check_query = xtc_db_query("SHOW COLUMNS FROM ".$table['table']);
    while ($check = xtc_db_fetch_array($check_query)) {
      $columns_array[] = $check['Field'];
    }
    
    if (!in_array($table['column'], $columns_array)) {
      if (!isset($table['after']) || in_array($table['after'], $columns_array)) {
        xtc_db_query("ALTER TABLE ".$table['table']." ADD ".$table['column']." ".$table['default'].((isset($table['after'])) ? " AFTER ".$table['after'] : ''));
      
        if (isset($table['group'])) {
          xtc_db_query("UPDATE ".$table['table']." SET ".$table['column']." = 1 WHERE customers_id = 1");
          xtc_db_query("UPDATE ".$table['table']." SET ".$table['column']." = ".$table['group']." WHERE customers_id = 'groups'");
        }
      }
    }
  }

  // withdrawal form
  if (defined('MODULE_WITHDRAW_STATUS')) {
    $check_query = xtc_db_query("SELECT configuration_id
                                  FROM ".TABLE_CONFIGURATION."
                                 WHERE configuration_key = 'MODULE_WITHDRAW_B2B_CUSTOMERS_STATUS'");
    if (xtc_db_num_rows($check_query) < 1) {
      xtc_db_perform(TABLE_CONFIGURATION, array(
        'configuration_key' => 'MODULE_WITHDRAW_B2B_CUSTOMERS_STATUS',
        'configuration_value' => '',
        'configuration_group_id' => '6',
        'sort_order' => '2',
        'set_function' => 'xtc_cfg_multi_checkbox(\'xtc_get_customers_statuses_no_admin\', \'chr(44)\',',
        'date_added' => 'now()',
      ));
    }

    xtc_db_query("CREATE TABLE IF NOT EXISTS ".TABLE_ORDERS_WITHDRAW_TOKEN." (
                   `orders_withdraw_token_id` int(11) NOT NULL AUTO_INCREMENT,
                   `orders_id` int(11) NOT NULL,
                   `token` varchar(32) NOT NULL,
                   `date_added` datetime NOT NULL,
                   `date_expires` datetime NOT NULL,
                   PRIMARY KEY (`orders_withdraw_token_id`),
                   UNIQUE KEY `idx_token` (`token`),
                   UNIQUE KEY `idx_orders_id` (`orders_id`)
                   )");

    // failed order lookups of the form, counted per ip and per e-mail address
    xtc_db_query("CREATE TABLE IF NOT EXISTS ".TABLE_ORDERS_WITHDRAW_ATTEMPTS." (
                   `orders_withdraw_attempts_id` int(11) NOT NULL AUTO_INCREMENT,
                   `customers_ip` varchar(50) NOT NULL DEFAULT '',
                   `customers_email_address` varchar(255) NOT NULL DEFAULT '',
                   `date_added` datetime NOT NULL,
                   PRIMARY KEY (`orders_withdraw_attempts_id`),
                   KEY `idx_customers_ip` (`customers_ip`),
                   KEY `idx_customers_email_address` (`customers_email_address`(64)),
                   KEY `idx_date_added` (`date_added`)
                   )");

    $check_query = xtc_db_query("SHOW KEYS
                                  FROM ".TABLE_ORDERS_WITHDRAW_PRODUCTS."
                                 WHERE Key_name = 'idx_orders_products_id'");
    if (xtc_db_num_rows($check_query) < 1) {
      xtc_db_query("ALTER TABLE ".TABLE_ORDERS_WITHDRAW_PRODUCTS." ADD KEY `idx_orders_products_id` (`orders_products_id`)");
    }
  }

  // cookie consent
  if (defined('MODULE_COOKIE_CONSENT_STATUS')) {
    $languages = array();
    $defined_cookies = array();
  
    $qr = xtc_db_query("SELECT * FROM " . TABLE_LANGUAGES);
    while ($row = xtc_db_fetch_array($qr)) {
      $languages[$row['languages_id']] = $row;
    }

    // the cookie settings link left the templates and needs a content page of its own now
    if (!defined('MODULE_COOKIE_CONSENT_CONTENT')) {
      $content_group = 0;
      $content_query = xtc_db_query("SELECT content_group
                                       FROM ".TABLE_CONTENT_MANAGER."
                                      WHERE content_file = 'cookie_consent.php'
                                   ORDER BY content_group
                                      LIMIT 1");
      if (xtc_db_num_rows($content_query) > 0) {
        $content = xtc_db_fetch_array($content_query);
        $content_group = (int)$content['content_group'];
      } else {
        $defined_texts = array(
          'german' => array(
            'title'   => 'Cookie-Einstellungen',
            'heading' => 'Cookie-Einstellungen',
            'text'    => '<p>Hier können Sie Ihre Entscheidung über die eingesetzten Cookies jederzeit einsehen und ändern.</p>'
          ),
          'english' => array(
            'title'   => 'Cookie settings',
            'heading' => 'Cookie settings',
            'text'    => '<p>Here you can review and change your decision about the cookies in use at any time.</p>'
          )
        );

        $next_query = xtc_db_query("SELECT MAX(content_group) AS content_group
                                      FROM ".TABLE_CONTENT_MANAGER);
        $next = xtc_db_fetch_array($next_query);
        $content_group = (int)$next['content_group'] + 1;

        $sort_query = xtc_db_query("SELECT MAX(sort_order) AS sort_order
                                      FROM ".TABLE_CONTENT_MANAGER."
                                     WHERE parent_id = '0'");
        $sort = xtc_db_fetch_array($sort_query);
        $sort_order = (int)$sort['sort_order'] + 1;

        $content_status = ((strtolower(MODULE_COOKIE_CONSENT_STATUS) == 'true') ? '1' : '0');

        // without the customer groups the group check hides the page for everybody
        $group_ids = '';
        $groups_query = xtc_db_query("SELECT DISTINCT customers_status_id
                                        FROM ".TABLE_CUSTOMERS_STATUS);
        while ($group = xtc_db_fetch_array($groups_query)) {
          $group_ids .= 'c_'.(int)$group['customers_status_id'].'_group,';
        }

        foreach ($languages as $language_id => $language) {
          $texts = (isset($defined_texts[$language['directory']]) ? $defined_texts[$language['directory']] : $defined_texts['english']);

          $sql_data_array = array(
            'group_ids'       => $group_ids,
            'languages_id'    => $language_id,
            'content_title'   => decode_utf8($texts['title'], $language['language_charset']),
            'content_heading' => decode_utf8($texts['heading'], $language['language_charset']),
            'content_text'    => decode_utf8($texts['text'], $language['language_charset']),
            'sort_order'      => $sort_order,
            'file_flag'       => '1',
            'content_file'    => 'cookie_consent.php',
            'content_status'  => $content_status,
            'content_group'   => $content_group,
            'content_delete'  => '0',
            'content_active'  => '1',
            'date_added'      => 'now()'
          );
          xtc_db_perform(TABLE_CONTENT_MANAGER, $sql_data_array);
        }
      }

      xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, set_function, use_function, date_added) VALUES ('MODULE_COOKIE_CONSENT_CONTENT', '".$content_group."', '6', '5', 'xtc_cfg_select_content_module(', 'xtc_cfg_display_content', now())");
    }

    // holds the content rows left inactive by the module, so only it brings them back
    if (!defined('MODULE_COOKIE_CONSENT_CONTENT_HIDDEN')) {
      // a page left inactive because the module is off has to come back when it is switched on
      $hidden = array();
      if (strtolower(MODULE_COOKIE_CONSENT_STATUS) != 'true') {
        $hidden_query = xtc_db_query("SELECT content_id
                                        FROM ".TABLE_CONTENT_MANAGER."
                                       WHERE content_file = 'cookie_consent.php'
                                         AND content_status = '0'");
        while ($hidden_content = xtc_db_fetch_array($hidden_query)) {
          $hidden[] = (int)$hidden_content['content_id'];
        }
      }

      xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_COOKIE_CONSENT_CONTENT_HIDDEN', '".implode(',', $hidden)."', '6', '6', now())");
    }
  
    // Trustedshops
    $defined_cookies[] = array(
      'id'        => 10,
      'category'  => 2,
      'name'      => array(
        1 => 'Trusted Shops Trustbadge',
        2 => 'Trusted Shops Trustbadge'
      ),
      'desc'      => array(
        1 => 'This is a quality seal. It offers the Trusted Shops guarantee and automatically collects reviews.',
        2 => 'Dies ist ein Qualitätssiegel. Es bietet die Trusted-Shops-Garantie und sammelt automatisch Bewertungen.'
      ),
      'cookies'   => '',
      'sort_order'=> 1,
      'status'    => 0,
      'fixed'     => 1
    );
  
    foreach ($defined_cookies as $row) {
      $check_query = xtc_db_query("SELECT *
                                     FROM ".TABLE_COOKIE_CONSENT_COOKIES."
                                    WHERE cookies_id = '".$row['id']."'");
      if (xtc_db_num_rows($check_query) < 1) {
        foreach ($languages as $language_id => $language) {
          if (array_key_exists($language_id, $row['name'])) {
            $sql_data = array(
              'cookies_id'          => $row['id'],
              'categories_id'       => $row['category'],
              'cookies_name'        => decode_utf8($row['name'][$language_id], $language['language_charset']),
              'cookies_description' => decode_utf8($row['desc'][$language_id], $language['language_charset']),
              'cookies_list'        => $row['cookies'],
              'sort_order'          => $row['sort_order'],
              'languages_id'        => $language_id,
              'status'              => $row['status'],
              'date_added'          => 'now()',
              'fixed'               => $row['fixed']
            );
            xtc_db_perform(TABLE_COOKIE_CONSENT_COOKIES, $sql_data);
          }
        }
      }
    }
  }
