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

# Session identifiers change with this release.
DELETE FROM `whos_online`;

# Record voucher debits and special offers reserved by each order.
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

ALTER TABLE `specials` ADD `specials_sold_out` INT(1) NOT NULL DEFAULT 0 AFTER `status`;

ALTER TABLE `customers` ADD `password_request_count` INT(11) NOT NULL DEFAULT 0 AFTER `password_request_time`;

ALTER TABLE `orders_products_download` ADD `download_check_count` INT(11) NOT NULL DEFAULT 0 AFTER `download_key`;
ALTER TABLE `orders_products_download` ADD `download_check_time` DATETIME DEFAULT NULL AFTER `download_check_count`;

# Keep the password limit and certificate settings already selected by the merchant.
INSERT INTO `configuration` (configuration_key, configuration_value, configuration_group_id, sort_order, date_added)
SELECT 'ENTRY_PASSWORD_MAX_LENGTH', '72', 2, 13, NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `configuration` WHERE configuration_key = 'ENTRY_PASSWORD_MAX_LENGTH');
UPDATE `configuration` SET configuration_value = '72'
 WHERE configuration_key = 'ENTRY_PASSWORD_MAX_LENGTH' AND configuration_value REGEXP '^0+$';

INSERT INTO `configuration` (configuration_key, configuration_value, configuration_group_id, sort_order, date_added, set_function)
SELECT 'SMTP_VERIFY_CERTIFICATE', 'true', 12, 8, NOW(), 'xtc_cfg_select_option(array(\'true\', \'false\'),'
  FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `configuration` WHERE configuration_key = 'SMTP_VERIFY_CERTIFICATE');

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
 WHERE `configuration_key` = 'MODULE_PAYMENT_INSTALLED'
   AND (FIND_IN_SET('worldpay_junior.php', REPLACE(`configuration_value`, ';', ',')) > 0
     OR FIND_IN_SET('worldpay.php', REPLACE(`configuration_value`, ';', ',')) > 0);

# Keep an empty line at the end of this file for the db_updater to work properly

