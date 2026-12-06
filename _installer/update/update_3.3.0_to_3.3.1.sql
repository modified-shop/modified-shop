# -----------------------------------------------------------------------------------------
#  $Id$
#
#  modified eCommerce Shopsoftware
#  http://www.modified-shop.org
#
#  Copyright (c) 2009 - 2013 [www.modified-shop.org]
#  -----------------------------------------------------------------------------------------

#GTB - 2026-07-20 - changed database_version
INSERT INTO `database_version` (`version`, `date_added`) VALUES ('MOD_3.3.1', NOW());

#GTB - 2026-07-27 - preserve country IDs and settings and ensure missing non-EU tax-zone assignments
INSERT INTO `countries`
  (`countries_name`, `countries_iso_code_2`, `countries_iso_code_3`, `address_format_id`, `status`, `required_zones`, `sort_order`)
VALUES
  ('Republic of South Sudan', 'SS', 'SSD', 1, 1, 0, 100),
  ('Democratic Republic of the Congo', 'CD', 'COD', 1, 1, 0, 100),
  ('Bonaire', 'BQ', 'BES', 1, 1, 0, 100)
ON DUPLICATE KEY UPDATE
  `countries_name` = VALUES(`countries_name`),
  `countries_iso_code_3` = VALUES(`countries_iso_code_3`);

INSERT INTO `zones_to_geo_zones`
  (`zone_country_id`, `zone_id`, `geo_zone_id`, `last_modified`, `date_added`)
SELECT
  c.`countries_id`,
  0,
  g.`geo_zone_id`,
  NULL,
  NOW()
FROM `countries` AS c
JOIN `geo_zones` AS g
  ON g.`geo_zone_id` = 6
LEFT JOIN `zones_to_geo_zones` AS z
  ON z.`zone_country_id` = c.`countries_id`
 AND z.`zone_id` = 0
 AND z.`geo_zone_id` = g.`geo_zone_id`
WHERE c.`countries_iso_code_2` IN ('SS', 'CD', 'BQ')
  AND z.`association_id` IS NULL
ORDER BY c.`countries_id`;

#Tomcraft - 2026-07-27 - restore scheduled task defaults without replacing its primary key
INSERT INTO `scheduled_tasks`
  (`time_next`, `time_offset`, `time_regularity`, `time_unit`, `status`, `edit`, `tasks`)
VALUES
  (0, 0, 1, 'd', 0, 1, 'customers_ip_maintenance')
ON DUPLICATE KEY UPDATE
  `time_next` = VALUES(`time_next`),
  `time_offset` = VALUES(`time_offset`),
  `time_regularity` = VALUES(`time_regularity`),
  `time_unit` = VALUES(`time_unit`),
  `status` = VALUES(`status`),
  `edit` = VALUES(`edit`);

#Tomcraft - 2026-07-27 - ensure countries and missing non-EU tax-zone assignments from previous updates
INSERT INTO `countries`
  (`countries_name`, `countries_iso_code_2`, `countries_iso_code_3`, `address_format_id`, `status`, `required_zones`, `sort_order`)
VALUES
  ('Serbia', 'RS', 'SRB', 1, 1, 0, 100),
  ('Montenegro', 'ME', 'MNE', 1, 1, 0, 100),
  ('Kosovo', 'CS', 'SCG', 1, 1, 0, 100)
ON DUPLICATE KEY UPDATE
  `countries_name` = VALUES(`countries_name`),
  `countries_iso_code_3` = VALUES(`countries_iso_code_3`);

#Tomcraft - 2026-07-27 - ensure historical tax-zone assignments without fixed association IDs
INSERT INTO `zones_to_geo_zones`
  (`zone_country_id`, `zone_id`, `geo_zone_id`, `last_modified`, `date_added`)
SELECT
  c.`countries_id`,
  0,
  g.`geo_zone_id`,
  NULL,
  NOW()
FROM `countries` AS c
JOIN `geo_zones` AS g
  ON g.`geo_zone_id` = 6
LEFT JOIN `zones_to_geo_zones` AS z
  ON z.`zone_country_id` = c.`countries_id`
 AND z.`zone_id` = 0
 AND z.`geo_zone_id` = g.`geo_zone_id`
WHERE c.`countries_iso_code_2` IN ('RS', 'ME', 'CS')
  AND z.`association_id` IS NULL
ORDER BY c.`countries_id`;

#GTB - 2026-07-20 - set index to speed up admin dashboard turnover query
ALTER TABLE `orders_total` ADD INDEX `idx_class` (`class`, `orders_id`);

#GTB - 2026-07-23 - update iso codes for some countries
UPDATE `countries` SET `countries_iso_code_3` = 'AUS' WHERE countries_iso_code_2 = 'AU' AND countries_iso_code_3 = 'AUD';
UPDATE `countries` SET `countries_iso_code_3` = 'ROU' WHERE countries_iso_code_2 = 'RO' AND countries_iso_code_3 = 'ROM';
UPDATE `countries` SET `countries_name` = 'Timor-Leste', `countries_iso_code_2` = 'TL', `countries_iso_code_3` = 'TLS' WHERE countries_iso_code_2 = 'TP' AND countries_iso_code_3 = 'TMP';

#GTB - 2026-07-23 - migrate TP to TL in saved shipping module country lists (East Timor iso code change above)
UPDATE `configuration` SET `configuration_value` = TRIM(BOTH ',' FROM REPLACE(CONCAT(',', `configuration_value`, ','), ',TP,', ',TL,')) WHERE `configuration_key` = 'MODULE_SHIPPING_DHL_COUNTRIES_10';
UPDATE `configuration` SET `configuration_value` = TRIM(BOTH ',' FROM REPLACE(CONCAT(',', `configuration_value`, ','), ',TP,', ',TL,')) WHERE `configuration_key` = 'MODULE_SHIPPING_CHP_COUNTRIES_7';
UPDATE `configuration` SET `configuration_value` = TRIM(BOTH ',' FROM REPLACE(CONCAT(',', `configuration_value`, ','), ',TP,', ',TL,')) WHERE `configuration_key` = 'MODULE_SHIPPING_AP_COUNTRIES_5';

#GTB - 2026-07-24 - update DPD tracking link
UPDATE `carriers` SET `carrier_tracking_link` = 'https://my.dpd.de/redirect.aspx?action=2&parcelno=$1&locale=$2' WHERE `carrier_tracking_link` = 'https://extranet.dpd.de/cgi-bin/delistrack?pknr=$1+&typ=1&lang=$2';

#GTB - 2026-08-17 - move orphaned guest account cleanup out of the session gc into its own scheduled task (#3087)
INSERT INTO `scheduled_tasks`
  (`time_next`, `time_offset`, `time_regularity`, `time_unit`, `status`, `edit`, `tasks`)
VALUES
  (0, 0, 1, 'd', 1, 0, 'guest_account_maintenance')
ON DUPLICATE KEY UPDATE
  `time_next` = VALUES(`time_next`),
  `time_offset` = VALUES(`time_offset`),
  `time_regularity` = VALUES(`time_regularity`),
  `time_unit` = VALUES(`time_unit`),
  `status` = VALUES(`status`),
  `edit` = VALUES(`edit`);

#GTB - 2026-08-17 - backfill orders.languages_id for orders placed before this column existed (added 2014-01-05, never backfilled), so order::getOrderData() can read it directly
UPDATE `orders` AS o
JOIN `languages` AS l ON l.`directory` = o.`language`
SET o.`languages_id` = l.`languages_id`
WHERE o.`languages_id` = 0;

#GTB - 2026-08-24 - add withdrawal form content page for every language, but only if no content page uses withdraw.php yet
INSERT INTO `content_manager`
  (`categories_id`, `parent_id`, `group_ids`, `languages_id`, `content_title`, `content_heading`, `content_text`, `sort_order`, `file_flag`, `content_file`, `content_status`, `content_group`, `content_delete`, `content_meta_title`, `content_meta_description`, `content_meta_keywords`, `content_meta_robots`, `content_active`, `content_group_index`, `date_added`, `last_modified`)
SELECT
  0,
  0,
  '',
  l.`languages_id`,
  IF(l.`directory` = 'german', 'Vertrag widerrufen', 'Withdraw contract'),
  IF(l.`directory` = 'german', 'Widerruf erklären', 'Declare withdrawal'),
  IF(l.`directory` = 'german', '<p>Unser Widerrufsformular bietet Ihnen eine einfache Möglichkeit, Ihren Vertrag innerhalb der gesetzlichen Widerrufsfrist zu widerrufen.</p><p>Nach Eingang Ihres Widerrufs erhalten Sie von uns eine Bestätigung über den Erhalt.</p>', '<p>Our withdrawal form gives you an easy way to withdraw from your contract within the statutory withdrawal period.</p><p>Once we have received your withdrawal, we will send you a confirmation of receipt.</p>'),
  0,
  1,
  'withdraw.php',
  0,
  g.`content_group`,
  0,
  '', '', '', '',
  '1',
  0,
  NOW(),
  NULL
FROM `languages` AS l
CROSS JOIN (SELECT COALESCE(MAX(`content_group`), 0) + 1 AS `content_group`,
                   COALESCE(SUM(`content_file` = 'withdraw.php'), 0) AS `already_installed`
              FROM `content_manager`) AS g
WHERE g.`already_installed` = 0;

#GTB - 2026-08-25 - removed worldpay junior
DELETE FROM `configuration` WHERE `configuration_key` IN (
  'MODULE_PAYMENT_WORLDPAY_JUNIOR_STATUS',
  'MODULE_PAYMENT_WORLDPAY_JUNIOR_ALLOWED',
  'MODULE_PAYMENT_WORLDPAY_JUNIOR_INSTALLATION_ID',
  'MODULE_PAYMENT_WORLDPAY_JUNIOR_CALLBACK_PASSWORD',
  'MODULE_PAYMENT_WORLDPAY_JUNIOR_MD5_PASSWORD',
  'MODULE_PAYMENT_WORLDPAY_JUNIOR_TRANSACTION_METHOD',
  'MODULE_PAYMENT_WORLDPAY_JUNIOR_TESTMODE',
  'MODULE_PAYMENT_WORLDPAY_JUNIOR_ZONE',
  'MODULE_PAYMENT_WORLDPAY_JUNIOR_PREPARE_ORDER_STATUS_ID',
  'MODULE_PAYMENT_WORLDPAY_JUNIOR_ORDER_STATUS_ID',
  'MODULE_PAYMENT_WORLDPAY_JUNIOR_SORT_ORDER'
);

#GTB - 2026-08-25 - remove leftovers of the older worldpay module, whose uninstall never deleted MD5KEY and USEMD5
DELETE FROM `configuration` WHERE `configuration_key` IN (
  'MODULE_PAYMENT_WORLDPAY_STATUS',
  'MODULE_PAYMENT_WORLDPAY_ID',
  'MODULE_PAYMENT_WORLDPAY_MODE',
  'MODULE_PAYMENT_WORLDPAY_ALLOWED',
  'MODULE_PAYMENT_WORLDPAY_USEMD5',
  'MODULE_PAYMENT_WORLDPAY_MD5KEY',
  'MODULE_PAYMENT_WORLDPAY_USEPREAUTH',
  'MODULE_PAYMENT_WORLDPAY_PREAUTH',
  'MODULE_PAYMENT_WORLDPAY_ZONE',
  'MODULE_PAYMENT_WORLDPAY_SORT_ORDER',
  'MODULE_PAYMENT_WORLDPAY_ORDER_STATUS_ID'
);

UPDATE `configuration`
   SET `configuration_value` = TRIM(BOTH ';' FROM REPLACE(REPLACE(CONCAT(';', `configuration_value`, ';'), ';worldpay_junior.php;', ';'), ';worldpay.php;', ';'))
 WHERE `configuration_key` = 'MODULE_PAYMENT_INSTALLED';

#GTB - 2026-08-27 - added orders_source to track where an order came from (shop, admin, api, third party)
ALTER TABLE `orders` ADD `orders_source` VARCHAR(32) NOT NULL DEFAULT '' AFTER `content_type`;
ALTER TABLE `orders` ADD INDEX `idx_orders_source` (`orders_source`);

#GTB - 2026-07-27 - speed up startpage product selection
ALTER TABLE `products`
  ADD INDEX `idx_products_startpage_status_sort` (`products_startpage`, `products_status`, `products_startpage_sort`);

#GTB - 2026-07-27 - speed up bestseller aggregation
ALTER TABLE `orders_products`
  ADD INDEX `idx_orders_products_bestsellers` (`orders_id`, `products_id`, `products_quantity`);

ALTER TABLE `products`
  ADD INDEX `idx_products_status_ordered` (`products_status`, `products_ordered`);

#GTB - 2026-07-27 - speed up upcoming products selection
ALTER TABLE `products`
  ADD INDEX `idx_products_status_date_available` (`products_status`, `products_date_available`);

#GTB - 2026-09-08 - speed up new products selection
ALTER TABLE `products`
  ADD INDEX `idx_products_status_date_added` (`products_status`, `products_date_added`);

#GTB - 2026-09-08 - speed up reviews box
ALTER TABLE `reviews`
  ADD INDEX `idx_reviews_status_date_added` (`reviews_status`, `date_added`);

#GTB - 2026-09-08 - speed up specials box
ALTER TABLE `specials`
  ADD INDEX `idx_specials_status_expires` (`status`, `expires_date`);

#GTB - 2026-09-08 - speed up product tag filter lookup
ALTER TABLE `products_tags`
  ADD INDEX `idx_options_values_products` (`options_id`, `values_id`, `products_id`);

#GTB - 2026-09-08 - speed up content and information box menus
ALTER TABLE `content_manager`
  ADD INDEX `idx_content_menu` (`languages_id`, `file_flag`, `content_status`, `content_active`, `parent_id`, `sort_order`);

#Tomcraft - 2026-10-10 - add explicit opt-in for coupons without an expiry date
ALTER TABLE `coupons` ADD `coupon_no_expiry` INT(1) NOT NULL DEFAULT 0 AFTER `coupon_expire_date`;

#GTB - 2026-10-08 - hash password reset keys and count reset requests per account
ALTER TABLE `customers`
  MODIFY `password_request_key` VARCHAR(64) NOT NULL;

ALTER TABLE `customers`
  ADD `password_request_count` INT(11) NOT NULL DEFAULT 0 AFTER `password_request_time`;

#GTB - 2026-10-08 - confirm a changed email address before it replaces the old one
ALTER TABLE `customers`
  ADD `customers_email_address_new` VARCHAR(255) NOT NULL DEFAULT '' AFTER `customers_email_address`,
  ADD `customers_email_request_key` VARCHAR(64) NOT NULL DEFAULT '' AFTER `customers_email_address_new`,
  ADD `customers_email_request_time` DATETIME NULL AFTER `customers_email_request_key`;

#GTB - 2026-10-08 - store the registration confirmation of the email address
ALTER TABLE `customers`
  ADD `customers_email_verified` DATETIME NULL AFTER `customers_email_request_time`,
  ADD `customers_email_verify_key` VARCHAR(64) NOT NULL DEFAULT '' AFTER `customers_email_verified`,
  ADD `customers_email_verify_time` DATETIME NULL AFTER `customers_email_verify_key`,
  ADD `customers_email_verify_count` INT(11) NOT NULL DEFAULT 0 AFTER `customers_email_verify_time`;

#GTB - 2026-11-12 - remove the SSL session ID check, the TLS session ID is no stable client identifier
DELETE FROM `configuration` WHERE `configuration_key` = 'SESSION_CHECK_SSL_SESSION_ID';

#GTB - 2026-11-30 - remove the export compression setting, the export has not used it since 2013
DELETE FROM `configuration` WHERE `configuration_key` = 'COMPRESS_EXPORT';

#GTB - 2026-11-25 - record the voucher debit and the specials quantity of an order, so a removed order can take them back
CREATE TABLE IF NOT EXISTS `orders_bookings` (
  `orders_bookings_id` INT(11) NOT NULL AUTO_INCREMENT,
  `orders_id` INT(11) NOT NULL,
  `orders_products_id` INT(11) NOT NULL DEFAULT 0,
  `class` VARCHAR(32) NOT NULL,
  `reference_id` INT(11) NOT NULL,
  `reference_date` DATETIME DEFAULT NULL,
  `value` DECIMAL(15,4) NOT NULL,
  PRIMARY KEY (`orders_bookings_id`),
  KEY `idx_orders_id` (`orders_id`)
);

#GTB - 2026-11-25 - mark a special the checkout switched off, so a removed order can switch it back on
ALTER TABLE `specials` ADD `specials_sold_out` INT(1) NOT NULL DEFAULT 0 AFTER `status`;

#GTB - 2026-11-30 - removed econda tracking
DELETE FROM `configuration` WHERE `configuration_key` IN ('TRACKING_ECONDA_ACTIVE', 'TRACKING_ECONDA_ID');
DELETE FROM `configuration_group` WHERE `configuration_group_id` = 23;
ALTER TABLE `admin_access` DROP `econda`;

#GTB - 2026-11-29 - count the failed e-mail checks of a guest download link
ALTER TABLE `orders_products_download`
  ADD `download_check_count` INT(11) NOT NULL DEFAULT 0 AFTER `download_key`,
  ADD `download_check_time` DATETIME DEFAULT NULL AFTER `download_check_count`;

#GTB - 2026-12-02 - record the checkout and the payment state of an order and log their changes
ALTER TABLE `orders`
  ADD `orders_checkout_state` INT(3) NOT NULL DEFAULT 0 AFTER `orders_date_finished`,
  ADD `orders_payment_state` INT(3) NOT NULL DEFAULT 0 AFTER `orders_checkout_state`,
  ADD `orders_payment_state_date` DATETIME DEFAULT NULL AFTER `orders_payment_state`,
  ADD KEY `idx_orders_checkout_state` (`orders_checkout_state`),
  ADD KEY `idx_orders_payment_state` (`orders_payment_state`);

CREATE TABLE IF NOT EXISTS `orders_state_log` (
  `orders_state_log_id` INT(11) NOT NULL AUTO_INCREMENT,
  `orders_id` INT(11) NOT NULL,
  `date_added` DATETIME NOT NULL,
  `actor` VARCHAR(32) NOT NULL,
  `checkout_state_old` INT(3) NOT NULL,
  `checkout_state_new` INT(3) NOT NULL,
  `payment_state_old` INT(3) NOT NULL,
  `payment_state_new` INT(3) NOT NULL,
  `reference` VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`orders_state_log_id`),
  KEY `idx_orders_id` (`orders_id`)
);

#GTB - 2026-12-06 - remove expired Who's Online entries in a scheduled task, kept inactive, a second run keeps the merchant's choice (#3923)
INSERT INTO `scheduled_tasks`
  (`time_next`, `time_offset`, `time_regularity`, `time_unit`, `status`, `edit`, `tasks`)
VALUES
  (0, 0, 5, 'm', 0, 1, 'whos_online_maintenance')
ON DUPLICATE KEY UPDATE
  `edit` = VALUES(`edit`);

# Keep an empty line at the end of this file for the db_updater to work properly

