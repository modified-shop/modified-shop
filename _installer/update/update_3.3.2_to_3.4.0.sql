# -----------------------------------------------------------------------------------------
#  $Id$
#
#  modified eCommerce Shopsoftware
#  http://www.modified-shop.org
#
#  Copyright (c) 2009 - 2013 [www.modified-shop.org]
#  -----------------------------------------------------------------------------------------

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

#GTB - 2026-12-08 - add the task when it is missing, keep the merchant's status and schedule
INSERT INTO `scheduled_tasks`
  (`time_next`, `time_offset`, `time_regularity`, `time_unit`, `status`, `edit`, `tasks`)
VALUES
  (0, 0, 1, 'd', 0, 1, 'customers_ip_maintenance')
ON DUPLICATE KEY UPDATE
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
  `status` = VALUES(`status`),
  `edit` = VALUES(`edit`);

#GTB - 2026-08-17 - backfill orders.languages_id for orders placed before this column existed (added 2014-01-05, never backfilled), so order::getOrderData() can read it directly
UPDATE `orders` AS o
JOIN `languages` AS l ON l.`directory` = o.`language`
SET o.`languages_id` = l.`languages_id`
WHERE o.`languages_id` = 0;

#GTB - 2026-08-24 - add withdrawal form content page for every language without a row in the target group (the group of the withdrawal module, else the lowest group with the page, else a new group); a new row copies the publication and access settings of the first withdraw.php row of that group, else of its first row, and takes its parent from that row, else from the oldest row of the same page with a parent, so a retry after a partial insert writes the same values
INSERT INTO `content_manager`
  (`categories_id`, `parent_id`, `group_ids`, `languages_id`, `content_title`, `content_heading`, `content_text`, `sort_order`, `file_flag`, `content_file`, `content_status`, `content_group`, `content_delete`, `content_meta_title`, `content_meta_description`, `content_meta_keywords`, `content_meta_robots`, `content_active`, `content_group_index`, `date_added`, `last_modified`)
SELECT
  COALESCE(t.`categories_id`, 0),
  COALESCE((SELECT MIN(p2.`content_id`)
              FROM `content_manager` AS p
              JOIN `content_manager` AS p2
                ON p2.`content_group` = p.`content_group`
             WHERE p.`content_id` = (SELECT a.`parent_id`
                                       FROM `content_manager` AS a
                                      WHERE a.`content_group` = t.`content_group`
                                        AND a.`content_group_index` = t.`content_group_index`
                                        AND a.`parent_id` > 0
                                   ORDER BY a.`content_id` = t.`content_id` DESC, a.`content_id`
                                      LIMIT 1)
               AND p2.`languages_id` = l.`languages_id`), 0),
  COALESCE(t.`group_ids`, ''),
  l.`languages_id`,
  IF(l.`directory` = 'german', 'Vertrag widerrufen', 'Withdraw contract'),
  IF(l.`directory` = 'german', 'Widerruf erklären', 'Declare withdrawal'),
  IF(l.`directory` = 'german', '<p>Unser Widerrufsformular bietet Ihnen eine einfache Möglichkeit, Ihren Vertrag innerhalb der gesetzlichen Widerrufsfrist zu widerrufen.</p><p>Nach Eingang Ihres Widerrufs erhalten Sie von uns eine Bestätigung über den Erhalt.</p>', '<p>Our withdrawal form gives you an easy way to withdraw from your contract within the statutory withdrawal period.</p><p>Once we have received your withdrawal, we will send you a confirmation of receipt.</p>'),
  COALESCE(t.`sort_order`, 0),
  COALESCE(t.`file_flag`, 1),
  'withdraw.php',
  COALESCE(t.`content_status`, 0),
  g.`content_group`,
  0,
  '', '', '', COALESCE(t.`content_meta_robots`, ''),
  COALESCE(t.`content_active`, '1'),
  COALESCE(t.`content_group_index`, 0),
  NOW(),
  NULL
FROM `languages` AS l
CROSS JOIN (SELECT x.`content_group`,
                   (SELECT y.`content_id`
                      FROM `content_manager` AS y
                     WHERE y.`content_group` = x.`content_group`
                  ORDER BY y.`content_file` = 'withdraw.php' DESC, y.`content_group_index`, y.`content_id`
                     LIMIT 1) AS `template_id`
              FROM (SELECT COALESCE((SELECT MIN(cm.`content_group`)
                                       FROM `content_manager` AS cm
                                       JOIN `configuration` AS cf
                                         ON cf.`configuration_key` = 'MODULE_WITHDRAW_CONTENT'
                                        AND CAST(cf.`configuration_value` AS BINARY) = CAST(cm.`content_group` AS BINARY)),
                                    MIN(IF(`content_file` = 'withdraw.php', `content_group`, NULL)),
                                    MAX(`content_group`) + 1,
                                    1) AS `content_group`
                      FROM `content_manager`) AS x) AS g
LEFT JOIN `content_manager` AS t
       ON t.`content_id` = g.`template_id`
LEFT JOIN (SELECT DISTINCT `languages_id`, `content_group`
             FROM `content_manager`) AS c
       ON c.`languages_id` = l.`languages_id`
      AND c.`content_group` = g.`content_group`
WHERE c.`languages_id` IS NULL;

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

#GTB - 2026-10-08 - hash password reset keys
ALTER TABLE `customers`
  MODIFY `password_request_key` VARCHAR(64) NOT NULL;

#GTB - 2026-10-08 - confirm a changed email address before it replaces the old one
ALTER TABLE `customers` ADD `customers_email_address_new` VARCHAR(255) NOT NULL DEFAULT '' AFTER `customers_email_address`;
ALTER TABLE `customers` ADD `customers_email_request_key` VARCHAR(64) NOT NULL DEFAULT '' AFTER `customers_email_address_new`;
ALTER TABLE `customers` ADD `customers_email_request_time` DATETIME NULL AFTER `customers_email_request_key`;

#GTB - 2026-10-08 - store the registration confirmation of the email address
ALTER TABLE `customers` ADD `customers_email_verified` DATETIME NULL AFTER `customers_email_request_time`;
ALTER TABLE `customers` ADD `customers_email_verify_key` VARCHAR(64) NOT NULL DEFAULT '' AFTER `customers_email_verified`;
ALTER TABLE `customers` ADD `customers_email_verify_time` DATETIME NULL AFTER `customers_email_verify_key`;
ALTER TABLE `customers` ADD `customers_email_verify_count` INT(11) NOT NULL DEFAULT 0 AFTER `customers_email_verify_time`;

#GTB - 2026-11-12 - remove the SSL session ID check, the TLS session ID is no stable client identifier
DELETE FROM `configuration` WHERE `configuration_key` = 'SESSION_CHECK_SSL_SESSION_ID';

#GTB - 2026-11-30 - remove the export compression setting, the export has not used it since 2013
DELETE FROM `configuration` WHERE `configuration_key` = 'COMPRESS_EXPORT';

#GTB - 2026-11-30 - removed econda tracking
DELETE FROM `configuration` WHERE `configuration_key` IN ('TRACKING_ECONDA_ACTIVE', 'TRACKING_ECONDA_ID');
DELETE FROM `configuration_group` WHERE `configuration_group_id` = 23;
ALTER TABLE `admin_access` DROP `econda`;

#GTB - 2026-12-02 - record the checkout and the payment state of an order and log their changes
ALTER TABLE `orders` ADD `orders_checkout_state` INT(3) NOT NULL DEFAULT 0 AFTER `orders_date_finished`;
ALTER TABLE `orders` ADD `orders_payment_state` INT(3) NOT NULL DEFAULT 0 AFTER `orders_checkout_state`;
ALTER TABLE `orders` ADD `orders_payment_state_date` DATETIME DEFAULT NULL AFTER `orders_payment_state`;
ALTER TABLE `orders` ADD INDEX `idx_orders_checkout_state` (`orders_checkout_state`);
ALTER TABLE `orders` ADD INDEX `idx_orders_payment_state` (`orders_payment_state`);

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

#GTB - 2026-12-09 - remove every Worldpay entry of the installed payment modules, the 3.3.1 statement leaves one of two adjacent entries
UPDATE `configuration`
   SET `configuration_value` = TRIM(BOTH ';' FROM REPLACE(REPLACE(REPLACE(REPLACE(CONCAT(';', `configuration_value`, ';'), ';', ';;'), ';worldpay_junior.php;', ''), ';worldpay.php;', ''), ';;', ';'))
 WHERE `configuration_key` = 'MODULE_PAYMENT_INSTALLED'
   AND (FIND_IN_SET('worldpay_junior.php', REPLACE(`configuration_value`, ';', ',')) > 0
     OR FIND_IN_SET('worldpay.php', REPLACE(`configuration_value`, ';', ',')) > 0);

#GTB - 2026-12-13 - customer sign-in: admin rights for its settings and its support page, like a new installation (#3966)
ALTER TABLE `admin_access` ADD `customers_auth` INT(1) NOT NULL DEFAULT 0 AFTER `avalex`;
ALTER TABLE `admin_access` ADD `customers_auth_support` INT(1) NOT NULL DEFAULT 0 AFTER `customers_auth`;
UPDATE `admin_access` SET `customers_auth` = 1, `customers_auth_support` = 1 WHERE `customers_id` = 1 LIMIT 1;
UPDATE `admin_access` SET `customers_auth` = 2, `customers_auth_support` = 2 WHERE `customers_id` = 'groups' LIMIT 1;

#GTB - 2026-12-13 - customer sign-in: hourly cleanup task, active like in a new installation, a second run keeps the merchant's choice (#3966)
INSERT INTO `scheduled_tasks`
  (`time_next`, `time_offset`, `time_regularity`, `time_unit`, `status`, `edit`, `tasks`)
VALUES
  (0, 0, 1, 'h', 1, 1, 'customers_auth_cleanup')
ON DUPLICATE KEY UPDATE
  `edit` = VALUES(`edit`);

#GTB - 2026-12-15 - the group settings for visitors, new customers and the VAT check list no admin status; a stored admin status or an empty value takes the group of a new installation, the lowest group if that one is missing, the VAT groups take the group for new customers
UPDATE `configuration`
   SET `set_function` = 'xtc_cfg_pull_down_customers_status_list_no_admin('
 WHERE `configuration_key` IN ('DEFAULT_CUSTOMERS_STATUS_ID_GUEST', 'DEFAULT_CUSTOMERS_STATUS_ID', 'DEFAULT_CUSTOMERS_VAT_STATUS_ID', 'DEFAULT_CUSTOMERS_VAT_STATUS_ID_LOCAL');
UPDATE `configuration`
   SET `configuration_value` = (SELECT IF(SUM(`customers_status_id` = 1) > 0, 1, MIN(`customers_status_id`)) FROM `customers_status` WHERE `customers_status_id` > 0)
 WHERE `configuration_key` = 'DEFAULT_CUSTOMERS_STATUS_ID_GUEST'
   AND `configuration_value` IN ('0', '')
   AND EXISTS (SELECT 1 FROM `customers_status` WHERE `customers_status_id` > 0);
UPDATE `configuration`
   SET `configuration_value` = (SELECT IF(SUM(`customers_status_id` = 2) > 0, 2, MIN(`customers_status_id`)) FROM `customers_status` WHERE `customers_status_id` > 0)
 WHERE `configuration_key` = 'DEFAULT_CUSTOMERS_STATUS_ID'
   AND `configuration_value` IN ('0', '')
   AND EXISTS (SELECT 1 FROM `customers_status` WHERE `customers_status_id` > 0);
UPDATE `configuration` AS `vat`
  JOIN `configuration` AS `new_customers` ON `new_customers`.`configuration_key` = 'DEFAULT_CUSTOMERS_STATUS_ID'
   SET `vat`.`configuration_value` = `new_customers`.`configuration_value`
 WHERE `vat`.`configuration_key` IN ('DEFAULT_CUSTOMERS_VAT_STATUS_ID', 'DEFAULT_CUSTOMERS_VAT_STATUS_ID_LOCAL')
   AND `vat`.`configuration_value` IN ('0', '')
   AND `new_customers`.`configuration_value` NOT IN ('0', '');

#GTB - 2026-12-15 - guest accounts never belong to the admin status, they take the group for visitors; their newsletter recipients go first, like a group change in the admin, so only the recipients of these accounts move
UPDATE `newsletter_recipients` AS `recipients`
  JOIN `customers` AS `guests` ON `guests`.`customers_id` = `recipients`.`customers_id`
  JOIN `configuration` AS `visitors` ON `visitors`.`configuration_key` = 'DEFAULT_CUSTOMERS_STATUS_ID_GUEST'
   SET `recipients`.`customers_status` = `visitors`.`configuration_value`
 WHERE `guests`.`account_type` = 1
   AND `guests`.`customers_status` = 0
   AND `recipients`.`customers_status` = 0
   AND `visitors`.`configuration_value` NOT IN ('0', '');
UPDATE `customers` AS `guests`
  JOIN `configuration` AS `visitors` ON `visitors`.`configuration_key` = 'DEFAULT_CUSTOMERS_STATUS_ID_GUEST'
   SET `guests`.`customers_status` = `visitors`.`configuration_value`
 WHERE `guests`.`account_type` = 1
   AND `guests`.`customers_status` = 0
   AND `visitors`.`configuration_value` NOT IN ('0', '');

#GTB - 2026-12-15 - a booking of an order keeps its amount, its state tells whether it holds it, gave it back or is in doubt;
# orders whose checkout records its bookings carry the version of that record
ALTER TABLE `orders_bookings` ADD `state` INT(3) NOT NULL DEFAULT 30 AFTER `value`;
ALTER TABLE `orders_bookings` ADD `date_added` DATETIME DEFAULT NULL AFTER `state`;
ALTER TABLE `orders_bookings` ADD `last_modified` DATETIME DEFAULT NULL AFTER `date_added`;
ALTER TABLE `orders_bookings` ADD INDEX `idx_state` (`state`);
UPDATE `orders_bookings` SET `state` = 70 WHERE `value` = 0 AND `state` = 30 AND `date_added` IS NULL;
ALTER TABLE `orders` ADD `orders_bookings_version` INT(3) NOT NULL DEFAULT 0 AFTER `orders_payment_state_date`;

#GTB - 2026-12-15 - CleverReach: daily renewal of the app connection, active like in a new installation, a second run keeps the merchant's choice
INSERT INTO `scheduled_tasks`
  (`time_next`, `time_offset`, `time_regularity`, `time_unit`, `status`, `edit`, `tasks`)
VALUES
  (0, 0, 1, 'd', 1, 1, 'cleverreach_token')
ON DUPLICATE KEY UPDATE
  `edit` = VALUES(`edit`);

#GTB - 2026-12-20 - every mail of an order gets a row with its attempts, an automatic retry does not send a mail handed over before
CREATE TABLE IF NOT EXISTS `orders_duties` (
  `orders_duties_id` INT(11) NOT NULL AUTO_INCREMENT,
  `orders_id` INT(11) NOT NULL,
  `orders_products_id` INT(11) NOT NULL DEFAULT 0,
  `class` VARCHAR(32) NOT NULL,
  `reference_id` INT(11) NOT NULL DEFAULT 0,
  `value` DECIMAL(15,4) NOT NULL DEFAULT 0,
  `state` INT(3) NOT NULL,
  `attempts` INT(11) NOT NULL DEFAULT 0,
  `completed` INT(11) NOT NULL DEFAULT 0,
  `failed` INT(11) NOT NULL DEFAULT 0,
  `date_added` DATETIME DEFAULT NULL,
  `date_completed` DATETIME DEFAULT NULL,
  `last_modified` DATETIME DEFAULT NULL,
  PRIMARY KEY (`orders_duties_id`),
  UNIQUE KEY `idx_duty` (`orders_id`, `class`, `orders_products_id`, `reference_id`),
  KEY `idx_state` (`state`)
);

#GTB - 2026-12-21 - the markers of the data the last mail carried, a table created before gets the column here
ALTER TABLE `orders_duties` ADD `markers` TEXT NULL AFTER `value`;

#GTB - 2026-12-21 - unix time of the last failed login, the repair access of login_admin.php counts only tries of the last 15 minutes
ALTER TABLE `customers_login` ADD `last_try` INT(11) NOT NULL DEFAULT 0 AFTER `last_modified`;

#GTB - 2026-12-30 - remove the switch of the password for a new e-mail address, the account page always asks for it
DELETE FROM `configuration` WHERE `configuration_key` = 'ACCOUNT_EMAIL_CHANGE_PASSWORD';

#GTB - 2027-01-01 - shipcloud: events of the callback, the module creates the same table when it is installed
CREATE TABLE IF NOT EXISTS `shipcloud_events` (
  `tracking_id` INT(11) NOT NULL,
  `event_type` VARCHAR(64) NOT NULL,
  `event_count` INT(11) NOT NULL DEFAULT 0,
  `orders_id` INT(11) NOT NULL DEFAULT 0,
  `pending_from` INT(11) DEFAULT NULL,
  `date_added` DATETIME NOT NULL,
  PRIMARY KEY (`tracking_id`, `event_type`),
  KEY `idx_orders_id` (`orders_id`)
);

#GTB - 2027-01-01 - shipcloud: a table the callback created before gets the attempts here
ALTER TABLE `shipcloud_events` ADD `attempts` INT(11) NOT NULL DEFAULT 0 AFTER `event_count`;
ALTER TABLE `shipcloud_events` ADD INDEX `idx_attempts` (`attempts`);

#GTB - 2026-12-09 - record the version only after all statements above, a second run adds no row
INSERT INTO `database_version` (`version`, `date_added`)
SELECT 'MOD_3.4.0', NOW() FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `database_version` WHERE `version` = 'MOD_3.4.0');

# Keep an empty line at the end of this file for the db_updater to work properly

