# -----------------------------------------------------------------------------------------
#  $Id$
#
#  modified eCommerce Shopsoftware
#  http://www.modified-shop.org
#
#  Copyright (c) 2009 - 2013 [www.modified-shop.org]
#  -----------------------------------------------------------------------------------------

# Invalidate earlier checkpoints before starting or repeating any data changes.
INSERT INTO `configuration` (configuration_key, configuration_value, configuration_group_id, sort_order, date_added)
SELECT 'MODIFIED_UPDATE_3_3_1_STAGE', 'running', 0, 0, NOW() FROM DUAL
 WHERE (SELECT version FROM `database_version` ORDER BY id DESC LIMIT 1) = 'MOD_3.3.0'
ON DUPLICATE KEY UPDATE configuration_value = 'running';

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

# Invalidate sessions once when switching to hashed session identifiers.
DELETE FROM `sessions` WHERE NOT EXISTS (SELECT 1 FROM `configuration` WHERE configuration_key = 'SECURITY_SESSION_KEYS_20261127' AND configuration_value = '1');
DELETE FROM `whos_online` WHERE NOT EXISTS (SELECT 1 FROM `configuration` WHERE configuration_key = 'SECURITY_SESSION_KEYS_20261127' AND configuration_value = '1');
INSERT INTO `configuration` (configuration_key, configuration_value, configuration_group_id, sort_order, date_added)
VALUES ('SECURITY_SESSION_KEYS_20261127', '1', 0, 0, NOW()) ON DUPLICATE KEY UPDATE configuration_value = '1';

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

# The system update and the structure check must finish before the shop can use the new DB version.
INSERT INTO `configuration` (configuration_key, configuration_value, configuration_group_id, sort_order, date_added)
SELECT 'MODIFIED_UPDATE_3_3_1_STAGE', 'sql', 0, 0, NOW() FROM DUAL
 WHERE (SELECT version FROM `database_version` ORDER BY id DESC LIMIT 1) = 'MOD_3.3.0'
ON DUPLICATE KEY UPDATE configuration_value = 'sql';

# Keep an empty line at the end of this file for the db_updater to work properly

