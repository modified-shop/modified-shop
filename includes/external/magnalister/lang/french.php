<?php
/*
 * 888888ba                 dP  .88888.                    dP
 * 88    `8b                88 d8'   `88                   88
 * 88aaaa8P' .d8888b. .d888b88 88        .d8888b. .d8888b. 88  .dP  .d8888b.
 * 88   `8b. 88ooood8 88'  `88 88   YP88 88ooood8 88'  `"" 88888"   88'  `88
 * 88     88 88.  ... 88.  .88 Y8.   .88 88.  ... 88.  ... 88  `8b. 88.  .88
 * dP     dP `88888P' `88888P8  `88888'  `88888P' `88888P' dP   `YP `88888P'
 *
 *                          m a g n a l i s t e r
 *                                      boost your Online-Shop
 *
 * -----------------------------------------------------------------------------
 * (c) 2010 - 2025 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

// ==================== Generic content ====================

define('ML_ADDITIONAL_OPTIONS', 'Additional Options');
define('ML_SELECT_OTTO_SUGGESTED_CARRIER', 'Carrier suggested by OTTO');
define('ML_ADDON_BOOK_SUCCESS', 'The AddOn has been booked succesfully. You will receive a confirmation e-mail.');
define('ML_ATTRIBUTES_MATCHING_FIELD_WEIGHT_VALUE', 'Item weight value');
define('ML_ATTRIBUTES_MATCHING_FIELD_WEIGHT_UNIT', 'Item weight unit');
define('ML_BUTTON_LABEL_ABORT', 'Cancel');
define('ML_BUTTON_LABEL_ACCEPT_COSTS', 'Chargeable Accept');
define('ML_BUTTON_LABEL_BACK_TO_CHECKIN', 'Back');
define('ML_BUTTON_LABEL_ADMINISTRATE_TEMPLATES', 'Administrate template');
define('ML_BUTTON_LABEL_CHECKIN_ADD', 'Add / update item');
define('ML_BUTTON_LABEL_CHECKIN_PURGE', 'Replace inventory completely');
define('ML_BUTTON_LABEL_CLOSE', 'close');
define('ML_BUTTON_LABEL_ACCEPT', 'Accept');
define('ML_BUTTON_LABEL_DELETE', 'Delete');
define('ML_BUTTON_LABEL_DELETE_ENTIRE_PROTOCOL', 'Delete the entire protocol.');
define('ML_BUTTON_LABEL_EXPERTVIEW', 'Expert Settings');
define('ML_BUTTON_LABEL_REVERT', 'Undo prepare');
define('ML_BUTTON_LABEL_GO', 'Go');
define('ML_BUTTON_LABEL_BACK', 'Back');
define('ML_BUTTON_LABEL_NO', 'No');
define('ML_BUTTON_RESTORE_DEFAULTS', 'Restore Default');
define('ML_BUTTON_LABEL_REFRESH', 'Update');
define('ML_BUTTON_LABEL_BACK_TO_TEMPLATEADMIN', 'Back to template administration');
define('ML_BUTTON_LABEL_RESET', 'Reset');
define('ML_BUTTON_LABEL_SUMMARY', 'Summary');
define('ML_BUTTON_LABEL_RETRY', 'Retry listing');
define('ML_BUTTON_LABEL_YES', 'Yes');
define('ML_BUTTON_LABEL_REVERT_FOR_SELECTION', 'Reset preparation for selected Items');
define('ML_BUTTON_LABEL_DELETE_COMPLETE_LOG', 'Delete the history.');
define('ML_BUTTON_LABEL_SAVE_DATA', 'Save Data');
define('ML_BUTTON_LABEL_SAVE_AND_NEXT', 'Save and Next');
define('ML_BUTTON_RELOAD_INVENTORY', 'Refresh Inventory-Display');
define('ML_BUTTON_REFRESH_STOCK', 'Refresh Stock for All Items');
define('ML_COMPARISON_SHOPPING_FIELD_DESCRIPTION', 'Product description');
define('ML_COMPARISON_SHOPPING_FIELD_ITEM_DESCRIPTION', 'Item description');
define('ML_COMPARISON_SHOPPING_FIELD_FSK_18', 'for adults only (FSK 18)');
define('ML_COMPARISON_SHOPPING_FIELD_BRAND', 'Brand');
define('ML_COMPARISON_SHOPPING_FIELD_IMAGE1', 'Image-URL');
define('ML_COMPARISON_SHOPPING_FIELD_IMAGE_URL', 'Image-URL');
define('ML_COMPARISON_SHOPPING_FIELD_ITEM_ID', 'Item ID');
define('ML_COMPARISON_SHOPPING_FIELD_ITEM_NAME', 'Item title');
define('ML_COMPARISON_SHOPPING_FIELD_ITEM_STOCK_QTY', 'Stock');
define('ML_COMPARISON_SHOPPING_FIELD_ITEM_STOCK_QTY_HOVER', 'must be greater than 0');
define('ML_COMPARISON_SHOPPING_FIELD_ITEM_URL', 'Item-URL');
define('ML_COMPARISON_SHOPPING_FIELD_MANUFACTURER_NAME', 'Manufacturer');
define('ML_COMPARISON_SHOPPING_FIELD_ITEM_WEIGHT', 'Shipping weight');
define('ML_COMPARISON_SHOPPING_FIELD_ITEM_TAX', 'V.A.T.');
define('ML_COMPARISON_SHOPPING_FIELD_MINIMUM_ORDER_QUANTITY', 'Minimum order quantity');
define('ML_COMPARISON_SHOPPING_FIELD_POSSIBLE_AMOUNT_INTERVAL', 'Possible quantity scaling');
define('ML_COMPARISON_SHOPPING_FIELD_MODEL_NUMBER', 'Item number');
define('ML_COMPARISON_SHOPPING_FIELD_EAN', 'EAN');
define('ML_COMPARISON_SHOPPING_FIELD_PRICE', 'Price');
define('ML_COMPARISON_SHOPPING_FIELD_CURRENCY', 'Currency');
define('ML_COMPARISON_SHOPPING_FIELD_PRICE_STATUS', 'Item price status');
define('ML_COMPARISON_SHOPPING_FIELD_DELIVERY_TIME', 'Delivery time');
define('ML_COMPARISON_SHOPPING_FIELD_QUANTITY', 'Stock');
define('ML_COMPARISON_SHOPPING_FIELD_QUANTITY_HOVER', 'must be more than 0');
define('ML_COMPARISON_SHOPPING_FIELD_SHIPPING_PRICE', 'Shipping costs');
define('ML_COMPARISON_SHOPPING_FIELD_SHIPPING_TIME', 'Shipping time');
define('ML_COMPARISON_SHOPPING_FIELD_SKU', 'Product ID');
define('ML_COMPARISON_SHOPPING_FIELD_ITEM_TITLE', 'Item title');
define('ML_COMPARISON_SHOPPING_FIELD_VPE_UNIT', 'Packaging unit (unit)');
define('ML_COMPARISON_SHOPPING_FIELD_VPE_VALUE', 'Packaging unit (value)');
define('ML_COMPARISON_SHOPPING_FIELD_WEIGHT', 'Item weight');
define('ML_COMPARISON_SHOPPING_FIELD_VPE', 'Packaging unit');
define('ML_COMPARISON_SHOPPING_LABEL_ARTICLE_SHIPPING_COSTS', 'Shipping costs of item');
define('ML_COMPARISON_SHOPPING_LABEL_PATH_TO_CSV_TABLE', 'Direction to your CSV table');
define('ML_COMPARISON_SHOPPING_LABEL_CONFIG', 'Use value from configuration');
define('ML_COMPARISON_SHOPPING_LABEL_STD', 'Use value from marketplace');
define('ML_COMPARISON_SHOPPING_LABEL_MISSING_FIELDS', 'Missing Fields');
define('ML_COMPARISON_SHOPPING_LABEL_LUMP', 'General (taken from right field)');
define('ML_COMPARISON_SHOPPING_TEXT_NO_CSV_TABLE_YET', 'No CSV table generated yet.');
define('ML_CSHOPPING_TEXT_RECONCILIATION_OF_INVENTORY', 'The inventory update is processed time-delayed by the marketplace (up to 24 hours). Due to this reason, displaying differences are possible.');
define('ML_CONFIG_INVALID_RANGE', 'Number not in range');
define('ML_GENERIC_PREPARE', 'Prepare Items');
define('ML_GENERIC_AUTOMATIC_ORDER_MP', 'This (%s) marketplace order has been imported automatically by magnalister.');
define('ML_GENERIC_AUTOMATIC_ORDER_MP_SHORT', 'Automated order imported by magnalister(%s)');
define('ML_GENERIC_BOOKED', 'Reserved');
define('ML_GENERIC_COULD_NOT_DELETE', 'Couldn\'t be deleted');
define('ML_GENERIC_BUTTON_RESET_DESCRIPTION', 'Remove preparation for item description');
define('ML_GENERIC_ERROR_ORDERSYNC_FAILED', 'The order status could not be synchronized');
define('ML_GENERIC_CATEGORIES_CHOOSE', 'Choose');
define('ML_GENERIC_PREPARE_BUTTON_UNPREPARE', 'Remove preparation');
define('ML_GENERIC_CATEGORIES_MARKETPLACE_CATEGORIE', 'Marketplace category');
define('ML_GENERIC_CATEGORIES_MARKETPLACE_STORE_CATEGORIE', 'Shop category');
define('ML_GENERIC_CHECKIN', 'Upload Items');
define('ML_GENERIC_CONFIGURATION', 'Configuration');
define('ML_GENERIC_CHECKINDATE', 'Upload Date');
define('ML_GENERIC_DELETEDDATE', 'Deletion date');
define('ML_GENERIC_COMMISSIONDATE', 'Notification Time');
define('ML_GENERIC_STATUS', 'Status');
define('ML_GENERIC_CONDITION_NOTE', 'Condition Note');
define('ML_GENERIC_SHIPPING', 'Shipping Details');
define('ML_GENERIC_DELETE_ERROR_MESSAGES', 'Do you really want to delete the selected error messages?');
define('ML_GENERIC_CONFIRM_DELETE_ENTIRE_ERROR_PROTOCOL', 'Do you really want to delete the whole error protocol irrevocably?');
define('ML_GENERIC_EACH', 'Each');
define('ML_GENERIC_TOTAL', 'Total');
define('ML_GENERIC_ERRORLOG', 'Error Log');
define('ML_GENERIC_VARIANTEN_MATCHING', 'Attributes Matching');
define('ML_GENERIC_ERROR_CODE', 'Error code');
define('ML_GENERIC_ERROR_MESSAGES', 'Error message');
define('ML_GENERIC_ERROR_PRODUCTS_WITHOUT_MODEL_EXIST', 'We recognized items with no or double item number. Due to this reason, you can not submit any items: You\'ve selected "Item number (Shop) = SKU (Marketplace). To set empty item numbers automatically, or to set double numbers unique, please click <a href="#LINK#"><b>here</b></a>.<br><br>
As another option, you can select "Product ID (Shop) = SKU (Marketplace)" in the section "Synchronization of Number Ranges".');
define('ML_GENERIC_ERROR_TRACKING_CODE_MATCHING', 'To use tracking code matching, the Carrier must be always set or matched');
define('ML_GENERIC_ERROR_UNABLE_TO_LOAD_PREPARE_DATA', 'Could not load the prepared Item data. This is an Error, please contact magnalister support.');
define('ML_GENERIC_TEXT_NO_PREPARED_PRODUCTS', 'No prepared Items found. Before you can upload Items, please prepare them, using the &quotPrepare Items&quot; or &quot;Category Matching&quot; Tab.<br />If you already have prepared some Items, please check in the Shop&apos;s Product view, whether these Items are set to Inactive.');
define('ML_GENERIC_ERROR_WRONG_CURRENCY', 'The currency of the marketplace (%s) differs from the default currency of the shop (%s).  The conversion factor is set in the configuration tab.');
define('ML_GENERIC_ERROR_CURRENCY_NOT_IN_SHOP', 'The currency of the marketplace does not exist in the shop. Please define the marketplace currency in the shop settings, to upload items to the marketplace .');
define('ML_GENERIC_FILTER_MP_SYNC_INVENTORY', 'Synchronize Items to Marketplace Inventory');
define('ML_GENERIC_AUTOMATIC_ORDER', 'This marketplace order has been imported automatically by magnalister.');
define('ML_GENERIC_INVENTORY', 'Inventory');
define('ML_GENERIC_DELETED', 'Deleted');
define('ML_GENERIC_INVENTORY_STATUS', 'Status');
define('ML_GENERIC_STATUS_PRODUCT_IS_CREATED', 'Item creation in progress');
define('ML_GENERIC_INVENTORY_STATUS_ACTIVE', 'Active');
define('ML_GENERIC_INVENTORY_STATUS_INACTIVE', 'Inactive');
define('ML_GENERIC_INVENTORY_STATUS_EXPIRED', 'Expired');
define('ML_GENERIC_INVENTORY_STATUS_DRAFT', 'Draft');
define('ML_GENERIC_INVENTORY_STATUS_PENDING_NEW', 'Item creation in progress');
define('ML_GENERIC_INVENTORY_STATUS_PENDING_UPDATE', 'Item update in progress');
define('ML_GENERIC_INVENTORY_STATUS_SOLD_OUT', 'Sold out');
define('ML_GENERIC_INVENTORY_STATUS_TRANSFERRED', 'Transferred');
define('ML_GENERIC_ITEM_DESCRIPTION', 'Description');
define('ML_GENERIC_CONDITION', 'Condition');
define('ML_GENERIC_LABEL_ADDITIONAL_HELP', 'Additional Information');
define('ML_GENERIC_ERROR_DETAILS', 'Error details');
define('ML_GENERIC_LABEL_LISTINGTIME', 'Listing time from-till');
define('ML_GENERIC_LABEL_STATUS', 'Status');
define('ML_GENERIC_LABEL_ORIGIN', 'Origin');
define('ML_GENERIC_DONT_MATCH', 'don&apos;t match');
define('ML_GENERIC_LABEL_PRICE', 'Calculated Price <small>(as configured)</small>');
define('ML_GENERIC_IMAGES', 'Pictures');
define('ML_GENERIC_LISTINGS', 'Current Inventory');
define('ML_GENERIC_LOWEST_PRICE', 'Price-Hit');
define('ML_GENERIC_LISTING_DURATION', 'Listing duration');
define('ML_GENERIC_PREPARE_SETTINGS', 'Product details');
define('ML_GENERIC_MANUFACTURER', 'Manufacturer');
define('ML_GENERIC_MANUFACTURER_NAME', 'Manufacturer');
define('ML_GENERIC_MANUFACTURER_PARTNO', 'Model number');
define('ML_GENERIC_MODEL_NUMBER', 'Item Number');
define('ML_GENERIC_MP_CATEGORY', '%marketplace% Category');
define('ML_GENERIC_USE_CATEGORY_BUTTON', 'Please use the choice button on the right');
define('ML_GENERIC_NO_DELETED_ITEMS_IN_TIMEFRAME', 'In this period no items had been deleted');
define('ML_GENERIC_NO_DELETED_ITEMS_YET', 'No items deleted yet');
define('ML_GENERIC_NO_ERRORS_YET', 'No error details available');
define('ML_GENERIC_ERROR_RECOMMENDATIONS', 'magnalister error handling hints');
define('ML_GENERIC_NO_IMAGE', 'No picture');
define('ML_GENERIC_TAKE_ALL_IMAGES', 'Use all images');
define('ML_GENERIC_NO_INVENTORY', 'The inventory is empty at this moment');
define('ML_GENERIC_NO_INVENTORY_ITEMS', 'No shipments found');
define('ML_GENERIC_EAN', 'EAN');
define('ML_GENERIC_NO_TESTMAIL_SENT', 'The test mail hasn\'t been sent because the email template hasn\'t been configured properly. Please correct all fields');
define('ML_GENERIC_TESTMAIL_SENT_FAIL', 'The test mail couldn\'t be sent because an error occured.');
define('ML_GENERIC_OLD_PRICE', 'Old price');
define('ML_GENERIC_REASON', 'Reason');
define('ML_GENERIC_ORDER_DETAILS_CURRENCY_CONVERSION_LABEL', 'Currence conversion');
define('ML_GENERIC_ORDER_DETAILS_CURRENCY_CONVERSION_TEXT',  'Currency: {#Currency#} &nbsp;&nbsp;&nbsp;&nbsp; Exchange ratio: {#CurrencyValue#} &nbsp;&nbsp;&nbsp;&nbsp; Value in default currency ({#DefaultCurrency#}): {#Value#}');
define('ML_GENERIC_ORDER_THROUGH_COMPARISON_SHOPPING', 'The customer of this order became aware of your shop by %s.');
define('ML_GENERIC_STATUS_LOGIN_SAVED', 'The access informations had been submitted successfully to the magnalister service.');
define('ML_GENERIC_PRICE', 'Price');
define('ML_GENERIC_CURRENCY_EUR', 'EUR');
define('ML_GENERIC_PRODUCTDESCRIPTION', 'Item description');
define('ML_GENERIC_MY_PRODUCTDESCRIPTION', 'My item description');
define('ML_GENERIC_PRODUCTDETAILS', 'Product Details');
define('ML_GENERIC_ITEM_TITLE', 'Title');
define('ML_GENERIC_QTY', 'Qty');
define('ML_GENERIC_ITEM', 'Item');
define('ML_GENERIC_QUANTITY', 'Qty');
define('ML_GENERIC_REJECTED', 'Rejected');
define('ML_GENERIC_FAILED', 'Failed Attemps');
define('ML_GENERIC_SHIPPING_COST_ADDITIONAL', 'Extra Charge for Shipping costs');
define('ML_GENERIC_SHIPPING_COST_IN_CURRENCY', 'Shipping costs in %s');
define('ML_GENERIC_SHIPPING_TIME', 'Dispatch Time');
define('ML_GENERIC_TESTMAIL_SENT', 'Test mail has been sent.');
define('ML_GENERIC_STATUS_LOGIN_SAVEERROR', 'The access data could not be submitted to the magnalister-service.');
define('ML_GENERIC_DELETE_LISTINGS', 'Do you really want to delete the selected items?');
define('ML_GENERIC_DELETE_LISTINGS_ASYNCHRONIOUS', 'Do you really want to delete the selected products from %s? Please note that processing may take up to one hour before the changes become visible on the marketplace.');
define('ML_GENERIC_STATUS_OFFER_IS_CREATED', 'Offer creation in progress');
define('ML_GENERIC_FILTER_MP_SYNC_DELETED', 'Synchronize deleted Items');
define('ML_GENERIC_STATUS_PRODUCT_IS_UPDATED', 'Item update in progress');
define('ML_GENERIC_STATUS_OFFER_IS_UPDATED', 'Offer update in progress');
define('ML_GENERIC_STORE', 'Store');
define('ML_GENERIC_VORBEREITUNG', 'Preparation');
define('ML_GENERIC_WEIGHT', 'Weight');
define('ML_GENERIC_SHIPPING_COST', 'Shipping costs');
define('ML_LABEL_GENERIC_SETTINGS', 'General Settings');
define('ML_TEXT_GENERIC_SAFE_MODE', 'The Safe Mode restriction is activated on your system. Therefore it is not possible to run updates automatically. To update magnalister manually, please download the current version from <a href="'.MAGNA_PUBLIC_SERVER.'" title="magnalister website">magnalister website</a> and copy the directory <i>files/</i> from the unzipped archive into the root directory of your shop. Alternatively, contact your server administrator and ask for disabling the Safe Mode restriction permanently. <br /><br />If you wish, we can install the update for a small installation fee <a href="'.MAGNA_PUBLIC_SERVER.'frontend/installation_pricing.php" title="magnalister Seite">(see prices</a>).');
define('ML_CONFIG_MUST_CONTAIN', 'Must contain %s');
define('ML_CONFIG_INVALID_CHARS', 'Contains invalid strings');
define('ML_CONFIG_NOT_FLOAT', 'Not a number');
define('ML_CONFIG_NOT_EMPTY', 'Must not be left blank');
define('ML_CONFIG_DIR_NOT_WRITABLE', 'Directory does not exist or is not readable and writable');
define('ML_COUNTRY_AUSTRALIA', 'Australia');
define('ML_COUNTRY_AUSTRIA', 'Austria');
define('ML_COUNTRY_BELGIUM_DUTCH', 'Belgium (dutch)');
define('ML_COUNTRY_BELGIUM_FRENCH', 'Belgium (french)');
define('ML_COUNTRY_CANADA', 'Canada (english)');
define('ML_COUNTRY_CANADA_FRENCH', 'Canada (french)');
define('ML_COUNTRY_CHINA', 'China');
define('ML_COUNTRY_FRANCE', 'France');
define('ML_COUNTRY_GERMANY', 'Germany');
define('ML_COUNTRY_HONGKONG', 'Hongkong');
define('ML_COUNTRY_INDIA', 'India');
define('ML_COUNTRY_IRELAND', 'Ireland');
define('ML_COUNTRY_ITALY', 'Italy');
define('ML_COUNTRY_MALAYSIA', 'Malaysia');
define('ML_COUNTRY_NETHERLANDS', 'Netherlands');
define('ML_COUNTRY_PHILIPPINES', 'Philippines');
define('ML_COUNTRY_POLAND', 'Poland');
define('ML_COUNTRY_SINGAPORE', 'Singapore');
define('ML_COUNTRY_SPAIN', 'Spain');
define('ML_COUNTRY_SWEDEN', 'Sweden');
define('ML_COUNTRY_SWITZERLAND', 'Switzerland');
define('ML_COUNTRY_TAIWAN', 'Taiwan');
define('ML_COUNTRY_UK', 'United Kingdom');
define('ML_COUNTRY_USA', 'USA');
define('ML_CSHOPPING_TEXT_FIRST_CHECKIN', 'Your items have been submitted successfully. Last step: Please inform  %1$s about the new directory for your CSV table, to activate the items there. <br /><br />	<span class="tt">%2$s</span><br /><br />You can find the directory later under the  %1$s &rarr;  configuration-tab. %1$s will give you more information, how to proceed.');
define('ML_COMPARISON_SHOPPING_ERROR_INCOMPLETE_DATA', 'Error during listing process occurred. Following items could not be listed, due to missing informations. You can edit the item by clicking the item-title.');
define('ML_DELETION_BUTTON', 'Deletion button');
define('ML_NOT_BY_ML', 'extrernal (not ml)');
define('ML_DUPLCIATE_HOVERTEXTS', 'Please save the configuration / preparation before adding or removing rows');
define('ML_ATTRIBUTES_MATCHING_FIELD_WEIGHT_AND_UNIT', 'Item weight (value and unit as text)');
define('ML_ERROR_ACCESS_DENIED_TO_SERVICE_LAYER_TEXT', 'You don\'t have a permission to use the magnalister service layer. Please contact the '.MAGNA_SUPPORT_URL.' support.');
define('ML_ERROR_API', 'The magnalister-Service-Layer reports an error. Your request could not be processed.');
define('ML_ERROR_SAVE', 'Error saving data');
define('ML_ERROR_UNAUTHED', 'Your shop URL could not be authenticated. Please make sure your entered PassPhrase and Shop-URL (login-area on www.magnalister.com) are correct.');
define('ML_ERROR_CANNOT_CONNECT_TO_SERVICE_LAYER_HEADLINE', 'Error during magnalister service layer request');
define('ML_ERROR_CANNOT_CONNECT_TO_SERVICE_LAYER_TEXT', 'The magnalister-Service-Layer either is not available at this moment, or your request failed. If the problem still occurs, please contact our support '.MAGNA_SUPPORT_URL.'.');
define('ML_ERROR_COULD_NOT_LOAD_LOCAL_CLIENTVERSION', 'No file \'ClientVersion\' found on the shop server.');
define('ML_ERROR_FTP_CANNOT_CONNECT', 'Es kann &uuml;ber die von Ihnen angegeben Zugangsdaten keine Verbindung zu Ihrem Server hergestellt werden. 
	Bitte &uuml;berpr&uuml;fen Sie die FTP-Zugangsdaten. Sollte der Fehler weiterhin bestehen, wenden Sie sich bitte an den Support von '.MAGNA_SUPPORT_URL.'.');
define('ML_ERROR_CREATING_REQUEST', 'An error occured while creating the data for transfer');
define('ML_ERROR_NO_SHIPPINGTIME_MATCHING', 'Shipping time matching is not available for this shop system');
define('ML_ERROR_CS_CHECKIN_FEW', 'During the listing process an error occurred. Only %d of %d items have been exported.');
define('ML_ERROR_CS_CHECKIN_NONE', 'During the listing process an error occurred. None of %d items have been exported.');
define('ML_ERROR_FTP_INCOMPLETE_DATA', 'FTP server can be established, but the shop directory was not found. Please verify the shop directory. Further help by our support: '.MAGNA_SUPPORT_URL.'.');
define('ML_ERROR_FTP_NOT_WORKY_CAUSE_OF_RETARDED_PHPCONFIG', 'The FTP data could not be saved due to server restrictions.
    Due to the Safe Mode settings, automated updates are only possible via FTP client. Alternatively, you can ask your server provider to
    deactivate Safe Mode in order to perform automatic updates. If you have any questions, please contact support
    at '.MAGNA_SUPPORT_URL.' or your server provider.');
define('ML_ERROR_FTP_PATH_DOES_NOT_MATCH', 'The connection to your FTP server can be established, but the shop directory was not found. Please verify the shop directory. Further help by our support: '.MAGNA_SUPPORT_URL.'.');
define('ML_ERROR_FTP_PERMISSION_DENIED', 'The connection to your FTP server can be established, but the FTP user has no writing permissions. Please verify the writing permissions. Further help by our support: '.MAGNA_SUPPORT_URL.'.');
define('ML_ERROR_GD_LIB_MISSING', 'The GD2 library is not installed. This library is needed to resize pictures and create statistics graphs.');
define('ML_CONFIG_NOT_INT', 'Not an integer');
define('ML_ERROR_INVALID_NUMBER', 'No valid number.');
define('ML_ERROR_WRONG_DEFAULT_CURRENCY', 'You are trying to list your items on a marketplace, that requires %1$s as currency. Your default currency is not %1$s!<br/>
Due to this reason, you can not list your items into this marketplace. Please change your default currency, to solve the issue.');
define('ML_ERROR_INVALID_PASSWORD', 'Invalid password. Please verify your access data. To avoid sources of error, please enter the passwort by your keyboard and do not copy & paste.');
define('ML_ERROR_LABEL_LEVEL', 'Level');
define('ML_ERROR_LABEL_TYPE', 'Type');
define('ML_ERROR_LABEL_SUBSYSTEM', 'Subsystem');
define('ML_ERROR_LABEL_MESSAGE', 'Message');
define('ML_ERROR_LISTINGS_USED_UNKOWN', 'Used listings can not be displayed due to an error.');
define('ML_SUCCESS_CS_CHECKIN_ALL', 'All %d items have been listed successfully.');
define('ML_ERROR_MARKETPLACE_TIMEOUT', 'The interface for this marketplace is not available at the moment. If this message persists for a long time, check if there\'s more information on the start page of the magnalister plugin, or contact the magnalister support. ');
define('ML_ERROR_NO_CATEGORIES_FOUND', 'No categories found.');
define('ML_ERROR_NO_JAVASCRIPT', '<h2>No JavaScript</h2>
	<p>To use magnalister, you need a browser that supports JavaScript.</p>
	<p>Recommended:<ul>
		<li>Firefox</li>
		<li>Safari</li>
		<li>Google Chrome</li>
	</ul></p>');
define('ML_ERROR_OLD_BROWSER', '<h2>Browser obsolete</h2>
	<p>To use magnalister, you need a browser that is state of the art</p>
	<p>Recommended:</p>
	<ul>
		<li>Firefox</li>
		<li>Safari</li>
		<li>Google Chrome</li>
	</ul>');
define('ML_ERROR_SUBMIT_PRODUCTS', 'An error occured while submitting items to the magnalister-service-layer. Please try again later. If the error does not disappear within the next few hours, please contact us: '.MAGNA_SUPPORT_URL.'.');
define('ML_ERROR_MISSING_CURRENCY', 'The currency of the marketplace (%s), you\'ve choosen in the configuration-tab, is different from the default currency of your shop (%s).<br /><br />
Please enhance the required currency in "Currencies", to use the marketplace.');
define('ML_ERROR_UNKNOWN', 'Unknown Error');
define('ML_ERROR_LABEL_API_FUNCTION', 'API-Function');
define('ML_EXPIRED', 'expired');
define('ML_FORMAT_DATE',  'Y-m-d');
define('ML_OPTION_ADDTEXT_DEFAULT', '(default)');
define('ML_GAMBIO_45_VARS_CALC_DESC', 'ML_GAMBIO_45_VARS_CALC_DESC');
define('ML_GAMBIO_TILL_45_VARS_CALC_DESC', 'ML_GAMBIO_TILL_45_VARS_CALC_DESC');
define('ML_GAMBIO_USE_EXTRAOPTS', 'ML_GAMBIO_USE_EXTRAOPTS');
define('ML_GAMBIO_USE_GAMBIOVARS', 'ML_GAMBIO_USE_GAMBIOVARS');
define('ML_NOTICE_PLACE_PASSPHRASE', 'Please enter your PassPhrase. You receive your PassPhrase after 
    <a href="'.MAGNA_PUBLIC_SERVER.'freetest/%s" title=Try It Free Now" target="_blank">registration</a>
    on '.str_replace('http://', 'www.', MAGNA_PUBLIC_SERVER).'login, and by email.');
define('ML_TEXT_CHANGELOG_LEGEND', '<strong>Basic notes on column <i>Project</i>:</strong>
<br><br>
magnalister is available for numerous shop-systems and is being distinguished into web-shop related implementations and processes (<i>Plugin</i>), that are executed there, and implementations and processes, that are executed on magnalister’s servers (<i>API</i>
). To apply Plugin-related deployments, you need to update magnalister.
<br><br>
<i>V2</i> stands for changes for osCommerce-based shop-systems, like xt:commerce 3, modified, Gambio and osCommerce itself.
<br><br>
<i>V2Veyton</i> stands for changes, that are related to the xt:Commerce 4 shop-system and <i>V3</i> stands for all of the rest of the magnalister supported systems, like Magento, Prestashop and shopware. '
);
define('ML_NOTICE_SUBMIT_PRODUCTS', 'This process can need a few minutes. Please do not reload the browser during the process.');
define('ML_STATUS_SUBMIT_PRODUCTS', '{1} of {2} submitted {3} total.');
define('ML_GENERAL_VARIATION_THEME', 'Variation design');
define('ML_GENERAL_VARIATION_THEME_SKIP_VARIATIONS', 'Upload master Item only');
define('ML_GENERAL_VARMATCH_ADDITIONAL_CATEGORY_LABEL', 'Additional category');
define('ML_GENERAL_VARMATCH_DONT_TRANSMIT', 'Do not transfer');
define('ML_GENERAL_VARMATCH_AJAX_ERROR', 'An error has occured.');
define('ML_GENERAL_VARMATCH_SELECT_VARIANT_GROUP', 'Please choose a variation group.');
define('ML_GENERAL_VARMATCH_ALL_ATTRIBS_MUST_BE_DEFINED', 'Please assing shop attributes to each %marketplace% attribute.');
define('ML_GENERAL_VARMATCH_PLEASE_SELECT', 'Please choose...');
define('ML_GENERAL_VARMATCH_ALL_SELECT', 'All');
define('ML_GENERAL_VARMATCH_AUTO_MATCHING', 'Auto Matching');
define('ML_GENERAL_VARMATCH_ALREADY_MATCHED', '(already matched)');
define('ML_GENERAL_VARMATCH_ATTRIBUTE_CHANGED_ON_MP', 'Caution: %marketplace% has changed or removed some attribute values, which were already matched. Please check the matchings and assign some values anew, if necessary.');
define('ML_GENERAL_VARMATCH_ATTRIBUTE_DIFFERENT_ON_PRODUCT', 'Note: You have set this value differently from the global attribute matching. This different value will be transferred to the marketplace.');
define('ML_GENERAL_VARMATCH_ATTRIBUTE_DELETED_ON_MP', 'This attribute has been removed or changed on %marketplace%. Therefore, all matchings for this attribute have been removed.');
define('ML_GENERAL_VARMATCH_ATTRIBUTE_DELETED_ON_SHOP', 'This attribute has been removed or changed in the shop. Therefore, all matchings for this attribute have been removed. If needed, find an other shop attribute to match.');
define('ML_GENERAL_VARMATCH_ATTRIBUTE_VALUE_DELETED_ON_MP', 'This attribute value has been removed or changed on %marketplace%. Therefore, all matchings for this attribute have been removed.');
define('ML_GENERAL_VARMATCH_ATTRIBUTE_VALUE_DELETED_ON_SHOP', 'This attribute value has been removed or changed in the shop. Therefore, all matchings for this attribute have been removed. Please match an other value.');
define('ML_GENERAL_VARMATCH_AUTO_MATCHED', ' - (auto assigned)');
define('ML_GENERAL_VARMATCH_FREE_TEXT', ' - (own values)');
define('ML_GENERAL_VARMATCH_CATEGORY_INFO', '<b>Note</b>: The fields marked with <span class="bull">&bull;</span> are mandatory.');
define('ML_GENERAL_VARMATCH_CHOOSE_MP_VALUE', 'Use  %marketplace% attribute value.');
define('ML_GENERAL_VARMATCH_CATEGORY_WITHOUT_ATTRIBUTES_INFO', '%marketplace% does not support any attributes for the selected category.');
define('ML_GENERAL_VARMATCH_CHOOSE_DB_VALUE', 'Choose database values (for experts)');
define('ML_GENERAL_VARMATCH_CHANGE_ATTRIBUTE_INFO', 'Please undo all matchings before changing attributes.');
define('ML_GENERAL_VARMATCH_MP_VALUE', '%marketplace% value');
define('ML_GENERAL_VARMATCH_CHOOSE_DB_ALIAS', 'Alias id ');
define('ML_GENERAL_VARMATCH_CHOOSE_DB_TABLE', 'Choose table: ');
define('ML_GENERAL_VARMATCH_SELECT_TABLE_PLACEHOLDER', 'Select table...');
define('ML_GENERAL_VARMATCH_SELECT_COLUMN_PLACEHOLDER', 'Select column...');
define('ML_GENERAL_VARMATCH_SELECT_TABLE_FIRST_PLACEHOLDER', 'Select table first...');
define('ML_GENERAL_VARMATCH_CHOOSE_DB_COLUMN', 'Choose column: ');
define('ML_GENERAL_VARMATCH_DB_MATCHING_INFO', 'Database matching (for experts): \'Choose table\' = the table in your shop database that contains the desired value. \'Choose column\' = the column of that table whose value is sent to the marketplace. \'Alias products_id\' = the column that links the table to the product (default: products_id; alternatively e.g. manufacturers_id). For each product the value is resolved via SELECT [column] FROM [table] WHERE [alias] = products_id.');
define('ML_GENERAL_VARMATCH_DELETE_CUSTOM_BTN_TITLE', 'Delete the variation matching group');
define('ML_GENERAL_VARMATCH_DELETE_CUSTOM_BTN_CONTENT', 'Do you really want to remove the custom group?<br />All variation matchings included will be also deleted.');
define('ML_GENERAL_VARMATCH_ERROR_CUSTOM_ATTRIBUTE_NAME_INVALID', 'Custom attribute %attributeName% can not be the same as any predefined %marketplace% attribute or other custom attribute. Please choose different name.');
define('ML_GENERAL_VARMATCH_ERROR_MESSAGE_FREE_TEXT', ': The freetext field cannot be empty.');
define('ML_GENERAL_VARMATCH_ERROR_MESSAGE_REQUIRED', 'The attribute "%attribute_name%" is mandatory. Please assign all values.');
define('ML_GENERAL_VARMATCH_ERROR_EMPTY_CUSTOM_ATTRIBUTE_NAME', 'Name of custom attribute cannot be empty. Please choose the attribute name.');
define('ML_GENERAL_VARMATCH_FREE_TEXT_LABEL', 'Specify your own values');
define('ML_GENERAL_VARMATCH_ADDITIONAL_ATTRIBUTE_LABEL', 'Own attribute');
define('ML_GENERAL_VARMATCH_MATCHNIG_TABLE', 'Matched');
define('ML_GENERAL_VARMATCH_MANUALY_MATCHED', ' - (manually assigned)');
define('ML_GENERAL_VARMATCH_MAX_NUMBER_OF_ADDITIONAL_ATTRIBUTES_EXCEEDED', 'Number of allowed additional attributes exceeded.');
define('ML_GENERAL_VARMATCH_CHOOSE_VARIATION_THEME', 'Choose variation theme');
define('ML_GENERAL_VARMATCH_MP_ATTRIBUTE', '%marketplace% Attributes');
define('ML_GENERAL_VARMATCH_MP_OPTIONAL_ATTRIBUTE', '%marketplace% Optional Attributes');
define('ML_GENERAL_VARMATCH_MP_CUSTOM_ATTRIBUTE', '%marketplace% Custom Attribute');
define('ML_GENERAL_VARMATCH_DEFINE_NAME', 'Please specify an identifier.');
define('ML_GENERAL_VARMATCH_MULTISELECTHINT', 'Press CMD and choose all attributes to be transferred');
define('ML_GENERAL_VARMATCH_MY_WEBSHOP_ATTRIB', 'Matching of attributes and attribiute values');
define('ML_GENERAL_VARMATCH_WEBSHOP_ATTRIB', 'Web Shop Attribute');
define('ML_GENERAL_VARMATCH_PRODUCTS_PREPARED_DIFFERENTLY', 'Please note that some of the items in the category "%category_name%" have been matched differently under "Prepare Items". They will be transferred to the marketplace as stored in the preparation.');
define('ML_GENERAL_INVENTORY_IS_SPLIT', 'Is Split');
define('ML_GENERAL_VARMATCH_RESET_MATCHING', 'Undo matching');
define('ML_GENERAL_VARMATCH_MANUAL_MATCHING', 'Specify your own values');
define('ML_GENERAL_VARMATCH_SAVED_SUCCESSFULLY', 'All selected values have been matched successfully. You can now prepare products using the matched attributes, or continue with the attribute matching.');
define('ML_GENERAL_VARMATCH_NOTICE_NOT_ALL_AUTO_MATCHED', 'Some of the selected values could not be matched. Not matched values are displayed as drop down fields. Matched values can be already used in the product preparation.');
define('ML_GENERAL_VARMATCH_SAVE_BUTTON', 'SAVE AND CLOSE');
define('ML_GENERAL_VARMATCH_ADD_RULE', 'Add Rule');
define('ML_GENERAL_VARMATCH_DELETE_RULE', 'Delete Rule');
define('ML_GENERAL_VARMATCH_CI_TITLE', '%marketplace% Category-Independent Attributes');
define('ML_GENERAL_VARMATCH_SELECT_CATEGORY', 'Please select a variation group');
define('ML_GENERAL_VARMATCH_SEPARATOR_LINE', '------------------------------------------------------');
define('ML_GENERAL_VARMATCH_ADDITIONAL_OPTIONS', 'More Options');
define('ML_GENERAL_VARMATCH_SHOP_VALUE', 'Shop value');
define('ML_GENERAL_VARMATCH_RESET_INFO', 'Are you sure you want to undo the matching?');
define('ML_GENERAL_VARMATCH_RESET_MATCHING_CONFIRM', 'Reset all matched attributes for this category?');
define('ML_GENERAL_VARMATCH_RESET_MATCHING_PRODUCTS_CONFIRM', 'Reset the matched attributes for the selected product(s)? The category matching stays untouched.');
define('ML_GENERAL_VARMATCH_RESET_SUCCESS', 'Attribute matching reset successfully');
define('ML_GENERAL_VARMATCH_RESET_ERROR', 'Error');
define('ML_GENERAL_VARMATCH_TITLE', 'Select a variation group of %marketplace%');
define('ML_VARIATION', 'Variations');
define('ML_ERROR_NOT_EURO_AS_DEFAULT_CURRENCY', 'Euro is not the default currency.');
define('ML_HEADLINE_MAIN', 'magnalister');
define('ML_HEADLINE_MORE_MODULES', 'More marketplace&hellip; connections');
define('ML_HEADLINE_NOT_YET_BOOKED', 'Marketplace not activated yet.');
define('ML_HEADLINE_NEWS', 'News');
define('ML_HEADLINE_UPDATE', 'Important update');
define('ML_HEADLINE_WELCOME', 'Welcome');
define('ML_LABEL_CATEGORY_TOP', 'Top');
define('ML_HINT_HEADLINE_CONFIRM_PURGE', 'Replace Inventory completely?');
define('ML_POPUP_NOT_AVAILABLE', 'This function is not available.');
define('ML_HINT_NO_PRODUCTS_SELECTED', 'You must select at least one product, before you are able to proceed with this action.');
define('ML_HINT_HEADLINE_EXCEEDING_INCLUSIVE_LISTINGS', 'Exceeding uploads/imports');
define('ML_HITCOUNTER_SHORT', 'Visitor Counter');
define('ML_INTERNAL_API_TIMEOUT', 'Time out for API call.');
define('ML_INTERNAL_API_TLS_ERROR', 'The secure connection (HTTPS) to the magnalister server %s failed: %s. magnalister only sends data over a verified, encrypted connection. Please ask your hosting provider to check that the server supports TLS 1.2, that cURL or the PHP extension openssl is available and that the server time is correct.');
define('ML_INTERNAL_API_CONNECTION_ERROR', 'The connection to the magnalister server %s failed: %s. Please try again in a few minutes.');
define('ML_RATE_FREETRIAL', 'Trial period');
define('ML_INTERNAL_INVALID_RESPONSE', 'Service layer response invalid.');
define('ML_INTERNAL_API_CALL_UNSUCCESSFULL', 'API call failed.');
define('ML_LAARY_ERROR_NO_REGION_SELECTED', 'No region selected.');
define('ML_INTERNAL_EMPTY_RESPONSE', 'Service layer response is empty.');
define('ML_LABEL_ACCOUNTING_NAME', 'Bank name');
define('ML_LABEL_ORDER_TOTAL_COD_FEE', 'Cash on delivery');
define('ML_LABEL_ACCOUNTING_NUMBER', 'Account number');
define('ML_LABEL_ACCOUNTING_BLZ', 'Bank code');
define('ML_LABEL_ACTION', 'Action');
define('ML_LABEL_ACTIONS', 'Actions');
define('ML_LABEL_ACTIVATE', 'Activate');
define('ML_LABEL_INFO', 'Info');
define('ML_LABEL_ALL', 'All');
define('ML_LABEL_NO_DATA', 'No Data');
define('ML_LABEL_AMOUNT_PRODUCTS', 'Amount of items');
define('ML_LABEL_TEMPLATE', 'Template');
define('ML_LABEL_ARTICLE_NUMBER', 'Item number');
define('ML_LABEL_DETAILS', 'Details');
define('ML_LABEL_ART_NR', 'Item-number');
define('ML_LABEL_ART_NR_SHORT', 'Item No.');
define('ML_LABEL_BRAND', 'Brand');
define('ML_LABEL_SUBCATEGORY', 'Sub-Category');
define('ML_LABEL_CARRIER', 'Carrier');
define('ML_LABEL_CARRIER_NONE', 'no carrier');
define('ML_LABEL_CATEGORY_PATH', 'Category Path');
define('ML_LABEL_PRODUCT_NAME', 'Name of item');
define('ML_LABEL_CHOICE', 'Selection');
define('ML_LABEL_CHOOSE', 'Select');
define('ML_LABEL_COPYLEFT', 'Copyright &copy; 2010-'.date('Y').' RedGecko GmbH. All rights reserved.');
define('ML_LABEL_SOLD_OUT', 'out of stock');
define('ML_LABEL_DATA_CANNOT_BE_FETCHED', 'Data cannot be retrieved');
define('ML_LABEL_SHIPPINGCOSTS_EQ_ARTICLEWEIGHT', 'Shipping cost = item weight');
define('ML_LABEL_DATA_PREPARED', 'Items Prepared');
define('ML_LABEL_SHOP_PRICE_NETTO', 'Shop Price (Net)');
define('ML_LABEL_DESELECT_ALL_PRODUCTS', 'Remove all items');
define('ML_LABEL_DESELECT_ALL_PRODUCTS_OF_CATEGORY', 'Remove all items of this category');
define('ML_LABEL_DETAILS_FOR', 'Details for');
define('ML_LABEL_PRODUCTS_IMAGES', 'Product images');
define('ML_LABEL_MAIN_IMAGE', 'Main image');
define('ML_LABEL_DO_NOT_CHANGE', 'Do not change');
define('ML_LABEL_SHIPPING_TIME_SHOP', 'Shipping time shop');
define('ML_LABEL_EDIT', 'Edit');
define('ML_LABEL_AMOUNT_SELECTED_PRODUCTS', 'Amount of selected items');
define('ML_LABEL_ESTIMATED_ARRIVAL_DATE', 'Estimated Arrival Time');
define('ML_LABEL_DONT_USE', 'Do not use');
define('ML_LABEL_IMPORTANT', 'Important');
define('ML_LABEL_UNKNOWN', 'unknown');
define('ML_LABEL_INCL', 'incl.');
define('ML_LABEL_MISSING_DATA', 'Missing data');
define('ML_LABEL_INVALID', 'invalid');
define('ML_LABEL_NO_SEARCH_RESULTS', 'no search results');
define('ML_LABEL_LISTINGS_USED_THIS_MONTH', 'Used uploads/imports this month');
define('ML_LABEL_LISTINGS_UPGRADE_HEADLINE', 'Upgrade?');
define('ML_LABEL_LOADS_PLEASE_WAIT', 'ML_LABEL_LOADS_PLEASE_WAIT');
define('ML_LABEL_IMPORT_NOW', 'Import now');
define('ML_LABEL_MAINCATEGORY', 'Main-Category');
define('ML_LABEL_TRACKINGCODE', 'Trackingcode');
define('ML_LABEL_MARKETPLACE_PAYMENT_METHOD', 'Payment type');
define('ML_LABEL_MARKETPLACE_SHIPPING_METHOD', 'Shipping type');
define('ML_LABEL_MARKETPLACE_SHIPPING_TIME', 'Shipping time');
define('ML_LABEL_MARKETPLACE_SHIPPING_TIME_VALUE', 'Within the next %s days');
define('ML_LABEL_MORE_MODULES', 'Additional marketplaces');
define('ML_LABEL_SAVED_SUCCESSFULLY', 'Saved successfully');
define('ML_LABEL_NETTO', 'Net');
define('ML_LABEL_CATEGORY', 'Category');
define('ML_LABEL_NOT_YET_KNOWN', 'not yet known');
define('ML_LABEL_CURRENT_PAGE', 'Current Page');
define('ML_LABEL_NO_ENTIRES_FOUND', 'No entries found');
define('ML_LABEL_CONFIG_TYPE_DUPLICATE_STANDARD', 'Standard');
define('ML_LABEL_NO_PRODUCTS_SELECTABLE', 'No items selectable');
define('ML_LABEL_SORT_ASCENDING', 'Sort ascending');
define('ML_LABEL_NO_SELECTION', 'No selection');
define('ML_LABEL_NONE_DEFINED_ON_MP', 'None defined on the Marketplace.');
define('ML_LABEL_OLD', 'Old');
define('ML_LABEL_NEW', 'New');
define('ML_LABEL_OLD_QUANTITY', 'Old amount');
define('ML_LABEL_ATTENTION', 'Attention');
define('ML_LABEL_ORDER_TOTAL_COUNTRY_CHARGE', 'Country Charge');
define('ML_LABEL_IN_QUEUE', 'in queue');
define('ML_LABEL_ORDER_TOTAL_COUPON', 'Coupon');
define('ML_LABEL_ORDER_TOTAL_DISCOUNT', 'Discount');
define('ML_LABEL_OVERWRITE_OLD_TEMPLATE', 'Overwrite old template:');
define('ML_LABEL_TEMPLATE_TITLE', 'Title of template:');
define('ML_LABEL_PAGE', 'Page');
define('ML_LABEL_INFORMATION', 'Information');
define('ML_LABEL_PARENT', 'Parent article');
define('ML_LABEL_MARKETPLACE_ORDER_ID', 'Marketplace Order Number');
define('ML_LABEL_PAYMENT_METHOD', 'Payment details');
define('ML_LABEL_ACCOUNTING_OWNER', 'Account holder');
define('ML_LABEL_PRODUCT', 'Item');
define('ML_LABEL_EMPTY', 'Empty');
define('ML_LABEL_PRODUCTS_ID', 'ProductID');
define('ML_LABEL_LABEL', 'Label');
define('ML_LABEL_PRODUCTS_WITH_INVALID_MODELNR', 'Items with missing or double item numbers');
define('ML_LABEL_NOT_SET', 'no item number set');
define('ML_LABEL_PRODUCT_ID', 'Product ID');
define('ML_LABEL_TAB_IDENT', 'Tab-Description (optional)' );
define('ML_LABEL_PROMISE_DATE', 'Shipped latest');
define('ML_LABEL_ORDER_CANCELLED', 'Order cancelled');
define('ML_LABEL_QUANTITY_AVAILABLE', 'Quantity available');
define('ML_LABEL_NEW_QUANTITY', 'New amount');
define('ML_LABEL_RATE', 'Rate');
define('ML_LABEL_NOTE', 'Note');
define('ML_LABEL_REFRESH', 'Get values from config');
define('ML_LABEL_STEP', 'Step');
define('ML_LABEL_REFUSE_DATE', 'Order refuse date');
define('ML_LABEL_ACCEPT_DATE', 'Order accept date');
define('ML_LABEL_REVISION', 'Revision');
define('ML_LABEL_DATE', 'Date');
define('ML_LABEL_SAVED', 'saved');
define('ML_LABEL_INFOS', 'Infos');
define('ML_LABEL_SEARCH', 'Search');
define('ML_LABEL_PRODUCTS', 'Items');
define('ML_LABEL_SELECTED_CATEGORIES', 'Selected categories');
define('ML_LABEL_MATCH_CATEGORIES', 'Match categories');
define('ML_LABEL_SELECT_ALL_PRODUCTS', 'Add all items');
define('ML_LABEL_SELECT_ALL_PRODUCTS_OF_CATEGORY', 'Add all items to this category');
define('ML_LABEL_SELECT_PRODUCT', 'Add item');
define('ML_LABEL_DESELECT_PRODUCT', 'Remove item');
define('ML_LABEL_SELECT_TABLE_FIRST', 'Please select table first');
define('ML_LABEL_HISTORY', 'History');
define('ML_LABEL_SHIPPING_DATE', 'Shipping Date');
define('ML_LABEL_SHIPMETHOD', 'ML_LABEL_SHIPMETHOD');
define('ML_LABEL_SHOP_PAYMENT_METHODS', 'Shop&apos;s payment methods');
define('ML_MESSAGE_BEFORE_UPDATE_TITLE', 'magnalister Update');
define('ML_LABEL_SHOP_PRICE', 'Shop Price');
define('ML_LABEL_SHOP_QUANTITY', 'Shop Stock');
define('ML_LABEL_SHOP_PRICE_BRUTTO', 'Shop Price (Gross)');
define('ML_LABEL_BRUTTO', 'Gross');
define('ML_LABEL_SHOP_TAXES', 'Shop Tax rates');
define('ML_LABEL_DONT_SUBMIT', 'Don\'t submit');
define('ML_LABEL_SKU', 'SKU');
define('ML_LABEL_EAN', 'EAN');
define('ML_LABEL_SKU_NOT_IN_SHOP', 'A product with this SKU can\'t be found in the Shop\'s database');
define('ML_LABEL_SORT_DESCENDING', 'Sort descending');
define('ML_LABEL_CATEGORIES_PRODUCTS', 'Categories / Items');
define('ML_LABEL_SYNC_INVENTORY_LOG', '[Protocol Start] Inventory Syncronisation: Shop > Marketplace');
define('ML_LABEL_SYNC_CONTINUE_MODE', ' in Continue mode');
define('ML_LABEL_SYNC_ORDERSTATUS', 'Synchronize orders');
define('ML_MESSAGE_BEFORE_SYNC_ORDERSTATUS_TITLE', 'Order Status Synchronization');
define('ML_LABEL_TAX_REDUCED', 'Reduced');
define('ML_LABEL_TAX_FREE', 'tax free');
define('ML_LABEL_TEMPLATE_SAVE_AS_NEW', 'Save as new template');
define('ML_LABEL_NO_TEMPLATES_YET', 'No templates available yet');
define('ML_LABEL_TEMPLATE_X_SAVED', 'Template %s has been saved.');
define('ML_LABEL_TEMPLATE_EXISTS', 'This template already exists. Please use another name.');
define('ML_LABEL_TITLE', 'Title');
define('ML_LABEL_SHOP_TITLE', 'Shop Title');
define('ML_LABEL_TITLE_FOR_TEMPLATE', 'Please enter a name for the template.');
define('ML_LABEL_TEMPLATE_X_OVERWRITTEN', 'Template %s has been overwritten.');
define('ML_LABEL_TITLE_MAY_NOT_BE_EMPTY', 'The title must not be empty. Please enter a valid title.');
define('ML_LABEL_CANT_SAVE_TEMPLATE_BC_NO_PROD', 'Template cannot not be saved, because it must contain at least one product.');
define('ML_LABEL_TOPIC', 'Topic');
define('ML_LABEL_PROJECT', 'Project');
define('ML_LABEL_TO_SELECTION_SELECT_ADD', 'add');
define('ML_LABEL_TO_SELECTION_SELECT_ADD_PAGE', 'choose all items on this page');
define('ML_LABEL_TO_SELECTION_SELECT_ADD_FILTERED', 'choose all items (filtered)');
define('ML_LABEL_TO_SELECTION_SELECT_SUB', 'remove');
define('ML_LABEL_TO_SELECTION_SELECT_SUB_PAGE', 'Unselect all items on this page');
define('ML_LABEL_TO_SELECTION_SELECT_SUB_ALL', 'Unselect all items ');
define('ML_LABEL_UNCHECK_SELECTION', 'Deselect all');
define('ML_LABEL_CUSTOMERSID', 'Customers ID');
define('ML_LABEL_UNLIMITED', 'unlimited');
define('ML_LABEL_SHOP_LANGUAGE', 'Shop\'s language');
define('ML_LABEL_UPDATE', 'Update (get the newest version of the magnalister plugin)');
define('ML_LABEL_BLANKET_FROM_RIGHT_FIELD', 'Flat rate from right field');
define('ML_LABEL_USE_STANDARD', 'Use standard');
define('ML_LABEL_TAX_STANDARD', 'Standard');
define('ML_LABEL_USE_TEMPLATE', 'Use Template:');
define('ML_LABEL_QUANTITY', 'Quantity');
define('ML_MAGNACOMPAT_CATEGORYMATCHING_ASSIGN_MP_CAT', 'Assign marketplace category');
define('ML_MAGNACOMPAT_LABEL_CATEGORY', 'Marketplace category');
define('ML_MAGNACOMPAT_ERROR_ACCESS_DENIED', 'The login details for %s appear to be incorrect: The
        magnalister server cannot establish a connection with the login details.
        Please check the login details stored in the configuration and
        correct them if necessary.');
define('ML_MAGNACOMPAT_LABEL_ERROR', '%s reports');
define('ML_MAGNACOMPAT_LABEL_CATMATCH_PREPARE_COMPLETE', 'Complete');
define('ML_MAGNACOMPAT_LABEL_CATMATCH_PREPARE_INCOMPLETE', 'Incomplete');
define('ML_MAGNACOMPAT_LABEL_MP_PRICE_SHORT', 'My marketplace price');
define('ML_MAGNACOMPAT_LABEL_MP_ITEMID', 'Marketplace ID');
define('ML_MAGNACOMPAT_LABEL_PREPARED', 'Prepared');
define('ML_MAGNACOMPAT_LABEL_CATMATCH_NOT_PREPARED', 'Not prepared.');
define('ML_MESSAGE_BEFORE_IMPORT_ORDERS_TITLE', 'Order Import');
define('ML_MESSAGE_BEFORE_IMPORT_ORDERS_TEXT', 'All available marketplace orders are now being imported into the webshop. The process takes 1-5 minutes.<br /><br />The process also runs automatically in the background in 30-60 minute intervals.');
define('ML_MESSAGE_BEFORE_SYNC_INVENTORY_TITLE', 'Price- and Stock Synchronization');
define('ML_MESSAGE_BEFORE_SYNC_INVENTORY_TEXT', 'All available prices and stock quantities are now transmitted from the webshop to the marketplaces. The process takes normally 1-120 minutes and initiates a protocol window.<br /><br />The process also runs in the background at 4 hour intervals.');
define('ML_MESSAGE_BEFORE_SYNC_ORDERSTATUS_TEXT', 'All available order statuses, are now transmitted from the webshop to the marketplaces. The process takes 3-10 minutes.<br /><br />The process also runs in the background in 30-60 minute intervals.');
define('ML_LABEL_LISTINGSBASED', 'Listings based');
define('ML_MESSAGE_BEFORE_UPDATE_TEXT', 'The magnalister plugin now updates to the newest version. This process takes 1-3 minutes.');
define('ML_MESSAGE_UPDATE_DISABLED_GAMBIOCLOUD', 'The magnalister update function is disabled for Gambio Cloud: magnalister is regularly updated by Gambio. If you have any questions, please contact support@magnalister.com');
define('ML_MESSAGE_BEFORE_XTMC_UPDATE_TEXT', 'The xt:MultiConnect plugin now updates to the newest version. This process takes 1-3 minutes.');
define('ML_LABEL_IMPORT_ORDERS', 'Import orders');
define('ML_MESSAGE_BEFORE_XTMC_UPDATE_TITLE', 'xt:MultiConnect Update');
define('ML_OPTION_DELETED_ARTICLES_ENUM_NOT', 'not existing in %s');
define('ML_MODULE_GLOBAL_CONFIG', 'Global Configuration');
define('ML_MODULE_STATISTICS', 'Statistics');
define('ML_MODULE_GUIDE', 'Help');
define('ML_MODULE_ROOKIE', 'Rookie');
define('ML_MODULE_LAARY', 'Laary.eu');

define('ML_NO_INVOICE_UPLOAD_FROM_SHOP', '{#marketplace#} ({#mpID#}): No upload of invoices from the shop (disabled by configuration)');
define('ML_UPLOADINVOICE_ERROR_PATHNOTEXISTS', 'Attention: The server path “{#ConfigPath#}” does not exist. Please check the server path selected for invoices and credit notes in the {#marketplace#} marketplace configuration under “{#ConfigFieldLabel#}”.');
define('ML_OPTION_DELETED_ARTICLES_ENUM_', 'not yet transferred to %s');
define('ML_OPTION_DELETED_ARTICLES_ENUM_EMPTY', 'exists in %s');
define('ML_OPTION_DELETED_ARTICLES_ENUM_EXPIRED', 'finalized: by end of auction');
define('ML_LABEL_TO_SELECTION_SELECT', 'Selection');
define('ML_OPTION_DELETED_ARTICLES_ENUM_NOTML', false);
define('MAGNA_LABEL_INCL', 'incl. ');
define('ML_OPTION_DELETED_ARTICLES_ENUM_SYNC', 'finalized: by stock sync.');
define('ML_OPTION_DELETED_ARTICLES_ENUM_BUTTON', 'finalized: by manual delete');
define('ML_OPTION_FILTER_ARTICLES_ACTIVE', 'Show items available on %s');
define('ML_OPTION_FILTER_ARTICLES_DELETEDBY_SYNC', 'Show ended items through inventory sync.');
define('ML_OPTION_FILTER_ARTICLES_ALL', 'Show all');
define('ML_OPTION_DELETED_ARTICLES_ENUM_DEFAULT', 'show all');
define('ML_OPTION_FILTER_ARTICLES_DELETEDBY_BUTTON', 'Show ended items though manually deletion');
define('ML_OPTION_FILTER_ARTICLES_DELETEDBY_EXPIRED', 'Show ended items through expiring');
define('ML_OPTION_FILTER_ARTICLES_NOTTRANSFERRED_1YEAR', 'Show items not transfered to %s for at least 1 year');
define('ML_OPTION_FILTER_ARTICLES_NOTACTIVE', 'Shop items not available on %s');
define('ML_OPTION_FILTER_CATEGORY_ARTICLES_ALL', 'Filter: Categories');
define('ML_OPTION_FILTER_LASTPREPARED_ARTICLES_ALL', 'Filter: Prepared on (date)');
define('ML_OPTION_FILTER_LASTPREPARED_DATE_FORMAT', 'd.m.Y | H:i \U\h\r');
define('ML_OPTION_FILTER_ARTICLES_NOTTRANSFERRED', 'Show items not transfered to %s');
define('ML_OPTION_FILTER_PREPARESTATUS_ARTICLES_ALL', 'Filter: preparing status');
define('ML_OPTION_FILTER_PREPARESTATUS_ARTICLES_NOTPREPARED', 'not prepared');
define('ML_OPTION_FILTER_PREPARESTATUS_ARTICLES_FAILED', 'preparation failed');
define('ML_OPTION_FILTER_PREPARESTATUS_ARTICLES_PREPARED', 'prepared');
define('ML_OPTION_FILTER_PRODUCTSTATUS_ARTICLES_ALL', 'Filter: product status');
define('ML_OPTION_FILTER_PRODUCTSTATUS_ARTICLES_ACTIVE', 'active');
define('ML_OPTION_FILTER_PRODUCTSTATUS_ARTICLES_INACTIVE', 'inactive');
define('ML_LABEL_STATS_ORDERS_PER_MARKETPLACE_PERCENT', 'Orders per Marketplace (in Percent)');
define('ML_PLACEHOLDER_MERCHANT_ID', 'ML_PLACEHOLDER_MERCHANT_ID');
define('ML_LABEL_ORDER_ID', 'Order Number');
define('ML_PROPERTY', 'Properties');
define('ML_PRODUCT_DEFAULT_FIELDS', 'Product default fields');
define('ML_RATE_BUSINESS12', 'Business 12');
define('ML_RATE_ULTIMATE2', 'Ultimate 2');
define('ML_RATE_END', '%s. Contract terminated (%s).');
define('ML_RATE_CONTINUE', '%s');
define('ML_RATE_FLAT12', 'Flat 12');
define('ML_RATE_XTCM_BASIC6', 'xt:MultiConnect Basic');
define('ML_RATE_ROOKIE', 'Rookie');
define('ML_RATE_BUSINESS2', 'Business 2');
define('ML_RATE_SWITCH', '%s &ndash; valid until %s. Then switch to applied %s service plan.');
define('ML_RATE_SWITCH_TRIAL', 'Trial period until %s. Service plan after trial period: %s');
define('ML_RATE_ULTIMATE12', 'Ultimate 12');
define('ML_RATE_FLAT2', 'Flat 2');
define('ML_RATE_XTCM_LIGHT6', 'xt:MultiConnect Light');
define('ML_RATE_XTCM_PREMIUM6', 'xt:MultiConnect Premium');
define('ML_SELECT_MARKETPLACE_SUGGESTED_CARRIER', 'Carrier suggested by merkatplace');
define('ML_CARRIER_TEXTFIELD', 'Manually enter a carrier name for all orders into the text field on the right');
define('ML_SHIPMETHOD_TEXTFIELD', 'Manually enter a shipping method for all orders into the text field on the right');
define('ML_LABEL_SYNC_LOG', 'ML_LABEL_SYNC_LOG');
define('ML_STATUS_FILTER_SYNC_ITEM', 'Synchronising data with the magnalister server');
define('ML_STATUS_FILTER_SYNC_CONTENT', 'Please wait a moment...');
define('ML_STATUS_SUBMIT_PRODUCTS_SUMMARY', '{1} of {2} items submitted successfully.');
define('ML_STATUS_SUBMIT_PHP_ERROR', 'An error occurred during generating the request.');
define('ML_TEXT_BUTTON_CHECKIN_ADD', 'If you push <span class="button">'.ML_BUTTON_LABEL_CHECKIN_ADD.'</span>,the table . Bzw. wenn die Artikel schon in der CSV sind, werden sie 
	&uuml;berschrieben/aktualisiert.');
define('ML_TEXT_BUTTON_CHECKIN_PURGE', 'When you click <span class="button">'.ML_BUTTON_LABEL_CHECKIN_PURGE.'</span>, the items listed before will be deleted. Only the chosen items will be listed on the marketplace.');
define('ML_TEXT_CONFIG_SAVED_SUCCESSFULLY', 'Configuration saved successfully.');
define('ML_TEXT_CONFIRM_GAMBIO_PROPS_TO_OPTIONS_45_CHANGE_TEXT', 'ML_TEXT_CONFIRM_GAMBIO_PROPS_TO_OPTIONS_45_CHANGE_TEXT');
define('ML_TEXT_WARNING_AUTO_EXCHANGE_RATE_UPDATE', 'By activating, the currency settings in your web-shop will be updated and overwritten with the current Yahoo Finance exchange-rate.<br /> In consequence, this affects your foreign currency in the web-shop frontend.<br /><br /> The following magnalister functions trigger the exchange-rate update:<ul> <li>Order import</li> <li>Preparation of products</li> <li>Upload of products</li> <li>Synchronization of stock and prices</li></ul><br />&nbsp;Activate?');
define('ML_TEXT_CONFIRM_GAMBIO_PROPS_TO_OPTIONS_TILL_45_CHANGE_TEXT', 'ML_TEXT_CONFIRM_GAMBIO_PROPS_TO_OPTIONS_TILL_45_CHANGE_TEXT');
define('ML_TITLE_WARNING_AUTO_EXCHANGE_RATE_UPDATE', '<b>Caution</b>');
define('ML_TEXT_CONFIRM_OPTIONS_CHANGE_TITLE', 'Caution');
define('ML_TEXT_CONFIRM_OPTIONS_CHANGE_TEXT', 'Please be aware that this setting has an essential influence on the processing in ERPs, and on the synchronization of stocks and prices of Item Variations between the shop and the marketplaces. <br><br>If you change this setting, while you have already uploaded Items with Variations from your shop to a marketplace, the synchronization won\'t be possible for the previously uploaded Items.');
define('ML_TEXT_CONFIRM_SKU_CHANGE_TEXT', 'Please be aware that this setting has an essential influence on the processing in ERPs, and on the synchronization of stocks and prices between the shop and the marketplaces. <br><br>If you change this setting, while you have already uploaded Items from your shop to a marketplace, the synchronization won\'t be possible for the previously uploaded Items.');
define('ML_TEXT_WARNING', 'Warning');
define('ML_TEXT_FILLOUT_CONFIG_FORM', 'Please fill in all fields.');
define('ML_TEXT_GLOBALCONFIG_SAVED_SUCCESSFULLY', 'The configuration was saved successfully. Please select a marketplace on the left for further setup.');
define('ML_TEXT_CONFIG_SAVED_SEMI_SUCCESSFULLY', 'Some changes could not be saved, because they are erroneous. Please adjust all data, which are highlighted red on the left site.<br />The old data have been recovered.');
define('ML_TEXT_IMPORTANT_UPDATE', 'A new version (%s) of magnalister is available.
	The new version isn\'t downwardly compatible to the former system. An update is necessary! Please click #here# to update magnalister. <br/>
	<b>Important:<b> Make a backup of your shop (files and database) before you proceed. 
	Individual changes to the magnalister source code will be lost by the update.');
define('ML_TEXT_IMPORTANT_UPDATE_SAFE_MODE', 'A new version (%s) of magnalister is available.
	The new version isn\'t downwardly compatible to the former system. An update is necessary!<br/><br/>
	'.ML_TEXT_GENERIC_SAFE_MODE.'<br/><br/>
	<b>Important:<b> Make a backup of your shop (files and database) before you proceed. 
	Individual changes to the magnalister source code will be lost by the update.');
define('ML_TEXT_LISTING_ALMOST_EMPTY', 'Only %s%% of your monthly uploads/imports left .<br/>
	You can easily upgrade your magnalister<a target="_blank" href="'.MAGNA_PUBLIC_SERVER.'frontend/login.php/rateupgrade:%d" title="service plan">service plan</a>retroactively to the beginning of the month.');
define('ML_TEXT_LISTING_EXCEEDED', 'You\'ve exceeded your monthly uploads/imports by %s .<br/>
	You can easily upgrade your magnalister<a target="_blank" href="'.MAGNA_PUBLIC_SERVER.'frontend/login.php/rateupgrade:%d" title="service plan">service plan</a>retroactively to the beginning of the month.');
define('ML_TEXT_LISTING_GOING_TO_EXCEED', 'You are in process to exceed your monthly inclusive listings by %d. In the case of exceeding your uploads/imports, we will charge additional <a target="_blank" href="'.MAGNA_PUBLIC_SERVER.'frontend/rate.php" title="fees">fees</a><br/>
	You can easily upgrade your magnalister<a target="_blank" href="'.MAGNA_PUBLIC_SERVER.'frontend/login.php/rateupgrade:%d" title="service plan">service plan</a>retroactively to the beginning of the month.');
define('ML_TEXT_LISTING_GOING_TO_EXCEED_GAMBIO_CLOUD', 'Watch out! You are exceeding the upload limit of your plan (20 product uploads and order imports combined per month). If you continue to upload this product, regular prices for the plan chosen by you will apply (Business, Ultimate, Flat).');
define('ML_TEXT_CURRENT_MODULE_NOT_BOOKED', 'To activate <b>%s</b>, please login  
    <a href="'.MAGNA_PUBLIC_SERVER.'frontend/login.php" title="login" target=_blank">'.str_replace('http://', 'www.', MAGNA_PUBLIC_SERVER).'login</a> here. After login choose "My Shops" and apply for more marketplaces');
define('ML_TEXT_MAKE_YOUR_CHOISE', 'Please select your marketplace above.');
define('ML_TEXT_PLEASE_WAIT', 'Please wait');
define('ML_TEXT_MORE_MODULES', '<p>You didn\'t apply for more marketplaces, or no more marketplaces are available at this moment.</p>
	<p>To apply for more marketplaces, please got to www.magnalister.com, 
	   <a href="'.MAGNA_PUBLIC_SERVER.'frontend/login.php" title="login" target=_blank">'.str_replace('http://', 'www.', MAGNA_PUBLIC_SERVER).'log in</a>, choose "My Shops" and apply for more marketplaces by the edit button.</p>
	<p>In the case you want to connect to a marketplace, that isn\'t available at this moment, please let us know about your needs by our <a href="'.MAGNA_PUBLIC_SERVER.'support" title="Support" target="_blank">'.str_replace('http://', 'www.', MAGNA_PUBLIC_SERVER).'support form</a></p>');
define('ML_TEXT_UPDATEDEBUG_CONFIRM', 'You have requested the switch to the debug version of magnalister. It is used by magnalister support to find errors. After the switch, the next update installs the debug version. Please only confirm if magnalister support asked you to.');
define('ML_BUTTON_LABEL_UPDATEDEBUG_CONFIRM', 'Switch to debug version');
define('ML_TEXT_NEW_VERSION', 'A new version (%s) of magnalister is available. For updating please click #here#.<br />
	<b>Important:<b> As a precaution please backup your shop files and database before you proceed.
	Individual changes to the magnalister source code will be lost by the update.');
define('ML_TEXT_NEW_VERSION_SAFE_MODE', 'A new version (%s) of magnalister is available.<br /><br />
	'.ML_TEXT_GENERIC_SAFE_MODE.'<br /><br />
	<b>Important:<b> Make a backup of your shop (files and database) before you proceed. 
	Individual changes to the magnalister source code will be lost by the update.');
define('ML_TEXT_ORDERS_IMPORTED', 'Orders imported');
define('ML_TEXT_CONFIRM_SKU_CHANGE_TITLE', 'Warning!');
define('ML_TEXT_TAB_IDENT', 'Defines the description for the marketplaces tabs, for better tagging');
define('ML_TEXT_FTP_CORRECT', 'FTP access data verified and saved.');
define('ML_TEXT_TEMPLATE_INFO', 'You can save a summary of items by a template. Before you list these items, you can adjust the most necessary parameters.');
define('ML_TEXT_CONFIRM_PURGE', 'You are in process to replace your inventory completely by selected items. Do you really want to proceed?');
define('ML_TEXT_UPDATE_SHOP_CHANGES', 'This update makes it necessary to edit the original sources of your shop.<br /><br />
	Please download <a target="_blank" href="'.MAGNA_PUBLIC_SERVER.'frontend/download.php" title="latest version">latest version</a>
	of magnalister and follow the upgrade guide.<br /><br />Alternatively you can send an installation order to our support-team:<br />Therefore, please log into <a href="'.MAGNA_PUBLIC_SERVER.'frontend/login.php" title="Kunden Login" target=_blank">'.str_replace('http://', 'www.', MAGNA_PUBLIC_SERVER).'login</a>, and submit the upgrade order.<br />Please feel free to contact our support-team, if you have further questions: <a href="'.MAGNA_PUBLIC_SERVER.'support" title="Support" target="_blank">'.str_replace('http://', 'www.', MAGNA_PUBLIC_SERVER).'support</a>.');
define('ML_TEXT_UPDATE_SUCCESS', 'The update has been installed successfully.  Changes at a glance:
    <a href='.toURL(array('module' => 'viewchangelog')).' title="Changelog">Changelog</a> .');
define('ML_TOPTEN_DELETE_DESC', 'Choose multiple entries by holding down the CTRL key.');
define('ML_TOPTEN_DELETE_INFO', 'Top Ten categories have been deleted.');
define('ML_TOPTEN_INIT_HEAD', 'Initialize');
define('ML_TOPTEN_INIT_DESC', 'To fill an empty category quick selection from pre-prepared articles, please click on the “Initialize” button.');
define('ML_TOPTEN_INIT_INFO', 'Top Ten categories have been initialized.');
define('ML_TOPTEN_DELETE_HEAD', 'Delete');
define('ML_TOPTEN_MANAGE', 'Manage');
define('ML_TOPTEN_MANAGE_HEAD', 'Manage Top Ten Categories');
define('ML_TOPTEN_TEXT', 'Top Ten Categories');
define('ML_HOOD_LABEL_LISTINGDURATION_DAYS_1', '1 day');
define('ML_UPLOADINVOICE_ERROR_MOVETODESTINATIONDIRECTORY_FAILED', 'The invoice/credit note “{#ReceiptFileName#}” could not be moved to the destination folder on the server ({#ConfigDestinationPath#}). Please check the read and write permissions for the relevant folders and files on your server!');
define('ML_UPLOADINVOICE_FILEBROWSER_HEADLINE', 'File Manager');
define('ML_UPLOADINVOICE_ERP_NOT_AVAILABLE_GAMBIOCLOUD', 'Transmitting invoices created by third-party systems (e.g. ERP) is not available for Gambio Cloud shops. No invoices are transmitted at the moment. Please choose another invoice transmission option and save the configuration.');
define('ML_UPLOADINVOICE_ERROR_MULTIPLERECEIPTSFORONEORDER', 'Attention: There is a duplicate invoice or credit note for “{#ConfigFieldLabel#}” (shop order ID: {#ShopOrderId#}). Please delete the duplicate accordingly.');
define('ML_UPLOADINVOICE_ERROR_NORECEIPTSFORONEORDER', 'Please note that there is no invoice or credit note in “{#ConfigFieldLabel#}” for shop order ID: {#ShopOrderId#}. magnalister is therefore unable to assign an invoice/credit note to the shop order and send it to {#marketplace#}.');
define('ML_UPLOADINVOICE_FILEBROWSER_INFORMATION', 'Please note that only directories with correct read and write access rights are displayed here.');
define('ML_WORKING_DAY', 'working day');
define('ML_WORKING_DAYS', 'working days');
define('STATUS_FILTER_SYNC_SUCCESS', 'Synchronisation completed.');
define('ML_ERROR_LABEL', 'Error');
define('ML_COMPARISON_SHOPPING_FIELD_DAPARTO_USAGE', 'Usage (KBA)');
define('ML_COMPARISON_SHOPPING_FIELD_DAPARTO_USAGE_HOVER', 'Identical with EAN');
define('ML_SAME_WORKING_DAY', 'On the same working day');
define('ML_DAYS', 'Days');
define('ML_LAST_SYNC', 'Last stock synchro');
define('ML_LABEL_SYNC_INVENTORY', 'Synchronize stock and prices');
define('ML_SYNCHRONIZATION', 'Stock synchro');
define('ML_ERROR_NOTE_CATEGORY_NOT_SELECTED', 'Please choose a category');
define('ML_LABEL_PRODUCTS_WITH_MULTIPLE_EAN', 'Products with multiple assigned EAN');
define('ML_BUTTON_LABEL_OK', 'OK');
define('ML_HEADLINE_STATS', "Statistics");
define('ML_HEADLINE_SUBMIT_PRODUCTS', 'Submitting data');
define('ML_LABEL_STATS_ORDERS', 'Orders');
define('ML_LABEL_DELIVERY_METHOD', 'Shipping method');
define('ML_LABEL_STATS_PERCENT_OF_ORDERS', '% of Orders');
define('ML_LABEL_STATS_ORDERS_PER_MARKETPLACE', 'Orders per Marketplace');
define('ML_MATCH_TEXT_TO_SHIPPING_MODULE', 'Match shipping method with entries from webshop shipping module');
define('ML_MATCH_CARRIER_TO_DB', 'Match shipping carrier from a database field');
define('ML_MATCH_TEMU_CARRIER_TO_SHIPPING_MODULE', 'Match a Temu carrier to the shop shipping method');
define('ML_GENERAL_VARMATCH_MULTI_SELECT', 'Multiselect');

// React Component Translations (added for new attribute matching UI)
define('ML_GENERAL_VARMATCH_ENTER_FREETEXT', 'Enter custom value');
define('ML_GENERAL_VARMATCH_USE_SHOP_VALUES', 'Use shop values');
define('ML_GENERAL_VARMATCH_REQUIRED_ATTRIBUTES_TITLE', '%marketplace% Required Attributes');
define('ML_GENERAL_VARMATCH_ATTRIBUTES_MATCHING_TITLE', 'Attributes Matching');
define('ML_GENERAL_VARMATCH_OPTIONAL_ATTRIBUTES_TITLE', '%marketplace% Optional Attributes');
define('ML_GENERAL_VARMATCH_OPTIONAL_ATTRIBUTE_MATCHING', 'Optional Attribute Matching');
define('ML_GENERAL_VARMATCH_SAVE_SUCCESS', 'Attribute matching saved successfully');
define('ML_GENERAL_VARMATCH_ADD_OPTIONAL_ATTRIBUTE', 'Add optional attribute');
define('ML_GENERAL_VARMATCH_SELECT_OPTIONAL_ATTRIBUTE', 'Select an optional attribute...');
define('ML_GENERAL_VARMATCH_REMOVE_OPTIONAL_ATTRIBUTE', 'Remove optional attribute');
define('ML_GENERAL_VARMATCH_NO_MORE_OPTIONAL_ATTRIBUTES', 'No more optional attributes available');
define('ML_GENERAL_VARMATCH_VALUE_MATCHING_TITLE', 'Value Matching');
define('ML_GENERAL_VARMATCH_VALUE_MATCHING_DESCRIPTION', 'Map your shop attribute values to Amazon attribute values:');
define('ML_GENERAL_VARMATCH_SHOP_VALUE_COLUMN', 'Shop Value');
define('ML_GENERAL_VARMATCH_AMAZON_VALUE_COLUMN', 'Amazon Value');
define('ML_GENERAL_VARMATCH_ACTION_COLUMN', 'Action');
define('ML_GENERAL_VARMATCH_LOADING_SHOP_VALUES', 'Loading shop attribute values...');
define('ML_GENERAL_VARMATCH_LOAD_ERROR_MESSAGE', 'Error loading shop attribute values');
define('ML_GENERAL_VARMATCH_NO_SHOP_VALUES_MESSAGE', 'The selected shop attribute has no values to match');
define('ML_GENERAL_VARMATCH_USE_SHOP_VALUES_CHECKBOX', 'Use value provided by web shop');
define('ML_GENERAL_VARMATCH_USE_SHOP_VALUES_DESCRIPTION', 'Shop attribute values will be transferred directly to Amazon without manual matching');
define('ML_GENERAL_VARMATCH_AUTO_MATCH_RESULTS', 'Auto-Match Results:');
define('ML_GENERAL_VARMATCH_EXACT_MATCHES', 'Exact match(es)');
define('ML_GENERAL_VARMATCH_NO_MATCHES', 'No match(es)');
define('ML_GENERAL_VARMATCH_SEARCH_MATCHINGS', 'Search matchings...');
define('ML_GENERAL_VARMATCH_SHOWING_RESULTS', 'Showing');
define('ML_GENERAL_VARMATCH_OF', 'of');
define('ML_GENERAL_VARMATCH_MATCHINGS', 'matchings');
define('ML_GENERAL_VARMATCH_CLEAR_ALL_MATCHINGS', 'Clear all matchings');
define('ML_GENERAL_VARMATCH_MAKE_CUSTOM_ENTRY', 'Make custom entry');
define('ML_GENERAL_VARMATCH_ENTER_CUSTOM_AMAZON_VALUE', 'Enter custom Amazon value');
define('ML_GENERAL_VARMATCH_REMOVE_MATCHING_ROW', 'Remove matching row');
define('ML_GENERAL_VARMATCH_SELECT_AMAZON_VALUE', 'Select Amazon value...');
define('ML_GENERAL_VARMATCH_ENTER_AMAZON_VALUE', 'Enter Amazon value');
define('ML_GENERAL_VARMATCH_FIX_ERRORS', 'Please fix the following errors:');

// Database value input translations (v2 only)
define('ML_GENERAL_VARMATCH_DATABASE_TABLE_LABEL', 'Table');
define('ML_GENERAL_VARMATCH_DATABASE_COLUMN_LABEL', 'Column');
define('ML_GENERAL_VARMATCH_DATABASE_ALIAS_LABEL', 'Alias');
define('ML_GENERAL_VARMATCH_DATABASE_TABLE_PLACEHOLDER', 'Enter table name');
define('ML_GENERAL_VARMATCH_DATABASE_COLUMN_PLACEHOLDER', 'Enter column name');
define('ML_GENERAL_VARMATCH_DATABASE_ALIAS_PLACEHOLDER', 'Enter product ID alias');

// ==================== Meinpaket ====================

define('ML_MODULE_MEINPAKET', 'MeinPaket.de');
define('ML_MEINPAKET_CATEGORYMATCHING_ASSIGN_MP_CAT', 'Assign Meinpaket category');
define('ML_MEINPAKET_CATEGORYMATCHING_ASSIGN_SHOP_CAT', 'Assign Meinpaket Store category');
define('ML_MEINPAKET_CATEGORY_MATCHING', 'Category Matching');
define('ML_MEINPAKET_VARIANT_MATCHING', 'Variant-Matching');
define('ML_MEINPAKET_DO_NOT_USE_VARIATIONS', 'ML_MEINPAKET_DO_NOT_USE_VARIATIONS');
define('ML_MEINPAKET_ERROR_CATEGORY', 'ML_MEINPAKET_ERROR_CATEGORY');
define('ML_MEINPAKET_ERROR_CHECKIN_VARIATION_CONFIG_CANNOT_CALC_VARIATIONS', 'ML_MEINPAKET_ERROR_CHECKIN_VARIATION_CONFIG_CANNOT_CALC_VARIATIONS');
define('ML_MEINPAKET_ERROR_ACCESS_DENIED', 'The login details for Meinpaket appear to be incorrect: The
        magnalister server cannot establish a connection with the login details.
        Please check the login details stored in the configuration and
        correct them if necessary.');
define('ML_MEINPAKET_ERROR_CHECKIN_VARIATION_CONFIG_EMPTY', 'ML_MEINPAKET_ERROR_CHECKIN_VARIATION_CONFIG_EMPTY');
define('ML_MEINPAKET_ERROR_CHECKIN_VARIATION_CONFIG_MISSING_NAMEID', 'ML_MEINPAKET_ERROR_CHECKIN_VARIATION_CONFIG_MISSING_NAMEID');
define('ML_MEINPAKET_LABEL_CATEGORY', 'Meinpaket category');
define('ML_MEINPAKET_LABEL_MEINPAKET_CATEGORY', 'ML_MEINPAKET_LABEL_MEINPAKET_CATEGORY');
define('ML_MEINPAKET_LABEL_CATMATCH_PREPARE_COMPLETE', 'Complete');
define('ML_MEINPAKET_LABEL_CATMATCH_PREPARE_INCOMPLETE', 'Not complete');
define('ML_MEINPAKET_LABEL_MEINPAKETID', 'MeinPaketID');
define('ML_MEINPAKET_LABEL_ORDER_ID', 'MeinPaket Order Number');
define('ML_MEINPAKET_LABEL_PURGE_VARIANTS', 'ML_MEINPAKET_LABEL_PURGE_VARIANTS');
define('ML_MEINPAKET_LABEL_CATMATCH_NOT_PREPARED', 'Not yet prepared');
define('ML_MEINPAKET_LABEL_SELECTED_SHOP_VAR', 'ML_MEINPAKET_LABEL_SELECTED_SHOP_VAR');
define('ML_MEINPAKET_LABEL_SELECTED_MEINPAKET_VARS', 'ML_MEINPAKET_LABEL_SELECTED_MEINPAKET_VARS');
define('ML_MEINPAKET_LABEL_SHOP_CATEGORY', 'ML_MEINPAKET_LABEL_SHOP_CATEGORY');
define('ML_MEINPAKET_SHIPPING_DETAILS', 'ML_MEINPAKET_SHIPPING_DETAILS');
define('ML_MEINPAKET_LABEL_SHOP_VARIANTS', 'ML_MEINPAKET_LABEL_SHOP_VARIANTS');
define('ML_MEINPAKET_LABEL_MEINPAKET_VARIANTS', 'ML_MEINPAKET_LABEL_MEINPAKET_VARIANTS');
define('ML_MEINPAKET_SHIPPING_DETAILS_SHIPPINGCOST', 'ML_MEINPAKET_SHIPPING_DETAILS_SHIPPINGCOST');
define('ML_MEINPAKET_SHIPPING_DETAILS_SHIPPINGCOSTFIXED', 'ML_MEINPAKET_SHIPPING_DETAILS_SHIPPINGCOSTFIXED');
define('ML_MEINPAKET_SHIPPING_DETAILS_SHIPPINGTYPE', 'ML_MEINPAKET_SHIPPING_DETAILS_SHIPPINGTYPE');
define('ML_MEINPAKET_LABEL_PREPARED', 'Prepared');
define('ML_MEINPAKET_VARIATIONCONFIG', 'ML_MEINPAKET_VARIATIONCONFIG');
define('ML_MEINPAKET_LABEL_MP_PRICE_SHORT', 'My Meinpaket price');
define('ML_MEINPAKET_VARMATCH_DEFINE_NAME', 'ML_MEINPAKET_VARMATCH_DEFINE_NAME');
define('ML_MEINPAKET_VARMATCH_AJAX_ERROR', 'ML_MEINPAKET_VARMATCH_AJAX_ERROR');
define('ML_MEINPAKET_VARMATCH_DELETE_CUSTOM_BTN_CANCEL', 'Cancel');
define('ML_MEINPAKET_VARMATCH_DELETE_CUSTOM_BTN_CONTENT', 'ML_MEINPAKET_VARMATCH_DELETE_CUSTOM_BTN_CONTENT');
define('ML_MEINPAKET_VARMATCH_DELETE_CUSTOM_BTN_OK', 'ML_MEINPAKET_VARMATCH_DELETE_CUSTOM_BTN_OK');
define('ML_MEINPAKET_VARMATCH_MP_VALUE', 'ML_MEINPAKET_VARMATCH_MP_VALUE');
define('ML_MEINPAKET_VARMATCH_DONT_TRANSMIT', 'ML_MEINPAKET_VARMATCH_DONT_TRANSMIT');
define('ML_MEINPAKET_VARMATCH_PLEASE_SELECT', 'ML_MEINPAKET_VARMATCH_PLEASE_SELECT');
define('ML_MEINPAKET_VARMATCH_SHOP_VALUE', 'ML_MEINPAKET_VARMATCH_SHOP_VALUE');
define('ML_MEINPAKET_VARMATCH_SELECT_VARIANT_GROUP', 'ML_MEINPAKET_VARMATCH_SELECT_VARIANT_GROUP');
define('ML_MEINPAKET_VARMATCH_ALL_ATTRIBS_MUST_BE_DEFINED', 'ML_MEINPAKET_VARMATCH_ALL_ATTRIBS_MUST_BE_DEFINED');
define('ML_MEINPAKET_VARMATCH_WEBSHOP_ATTRIB', 'ML_MEINPAKET_VARMATCH_WEBSHOP_ATTRIB');
define('ML_MEINPAKET_VARMATCH_DELETE_CUSTOM_BTN_TITLE', 'ML_MEINPAKET_VARMATCH_DELETE_CUSTOM_BTN_TITLE');

// ==================== Ayn24 ====================

define('ML_MODULE_AYN24', 'ayn24.pl');
define('ML_AYN24_CATEGORY_MATCHING', 'ML_AYN24_CATEGORY_MATCHING');
define('ML_AYN24_CATEGORYMATCHING_ASSIGN_SHOP_CAT', 'ML_AYN24_CATEGORYMATCHING_ASSIGN_SHOP_CAT');
define('ML_AYN24_LABEL_CATEGORY', 'ML_AYN24_LABEL_CATEGORY');
define('ML_AYN24_ERROR_ACCESS_DENIED', 'The login details for AYN24 appear to be incorrect: The
        magnalister server cannot establish a connection with the login details.
        Please check the login details stored in the configuration and
        correct them if necessary.');
define('ML_AYN24_VARMATCH_DEFINE_NAME', 'ML_AYN24_VARMATCH_DEFINE_NAME');
define('ML_AYN24_ERROR_CHECKIN_VARIATION_CONFIG_MISSING_NAMEID', 'ML_AYN24_ERROR_CHECKIN_VARIATION_CONFIG_MISSING_NAMEID');
define('ML_AYN24_ERROR_CHECKIN_VARIATION_CONFIG_CANNOT_CALC_VARIATIONS', 'ML_AYN24_ERROR_CHECKIN_VARIATION_CONFIG_CANNOT_CALC_VARIATIONS');
define('ML_AYN24_LABEL_AYN24_CATEGORY', 'ML_AYN24_LABEL_AYN24_CATEGORY');
define('ML_AYN24_LABEL_SHOP_CATEGORY', 'ML_AYN24_LABEL_SHOP_CATEGORY');
define('ML_AYN24_LABEL_CATMATCH_NOT_PREPARED', 'ML_AYN24_LABEL_CATMATCH_NOT_PREPARED');
define('ML_AYN24_LABEL_CATMATCH_PREPARE_COMPLETE', 'ML_AYN24_LABEL_CATMATCH_PREPARE_COMPLETE');
define('ML_AYN24_LABEL_CATMATCH_PREPARE_INCOMPLETE', 'ML_AYN24_LABEL_CATMATCH_PREPARE_INCOMPLETE');
define('ML_AYN24_CATEGORYMATCHING_ASSIGN_MP_CAT', 'ML_AYN24_CATEGORYMATCHING_ASSIGN_MP_CAT');
define('ML_AYN24_LABEL_MEINPAKET_VARIANTS', 'ML_AYN24_LABEL_MEINPAKET_VARIANTS');
define('ML_AYN24_LABEL_SELECTED_SHOP_VAR', 'ML_AYN24_LABEL_SELECTED_SHOP_VAR');
define('ML_AYN24_LABEL_MP_PRICE_SHORT', 'ML_AYN24_LABEL_MP_PRICE_SHORT');
define('ML_AYN24_LABEL_AYN24ID', 'ML_AYN24_LABEL_AYN24ID');
define('ML_AYN24_LABEL_ORDER_ID', 'ML_AYN24_LABEL_ORDER_ID');
define('ML_AYN24_ERROR_CHECKIN_VARIATION_CONFIG_EMPTY', 'ML_AYN24_ERROR_CHECKIN_VARIATION_CONFIG_EMPTY');
define('ML_AYN24_LABEL_PREPARED', 'ML_AYN24_LABEL_PREPARED');
define('ML_AYN24_VARIATIONCONFIG', 'ML_AYN24_VARIATIONCONFIG');
define('ML_AYN24_LABEL_SELECTED_MEINPAKET_VARS', 'ML_AYN24_LABEL_SELECTED_MEINPAKET_VARS');
define('ML_AYN24_LABEL_PURGE_VARIANTS', 'ML_AYN24_LABEL_PURGE_VARIANTS');
define('ML_AYN24_SHIPPING_DETAILS', 'ML_AYN24_SHIPPING_DETAILS');
define('ML_AYN24_SHIPPING_DETAILS_SHIPPINGCOST', 'ML_AYN24_SHIPPING_DETAILS_SHIPPINGCOST');
define('ML_AYN24_SHIPPING_DETAILS_SHIPPINGCOSTFIXED', 'ML_AYN24_SHIPPING_DETAILS_SHIPPINGCOSTFIXED');
define('ML_AYN24_SHIPPING_DETAILS_SHIPPINGTYPE', 'ML_AYN24_SHIPPING_DETAILS_SHIPPINGTYPE');
define('ML_AYN24_VARIANT_MATCHING', 'ML_AYN24_VARIANT_MATCHING');
define('ML_AYN24_LABEL_SHOP_VARIANTS', 'ML_AYN24_LABEL_SHOP_VARIANTS');
define('ML_AYN24_VARMATCH_AJAX_ERROR', 'ML_AYN24_VARMATCH_AJAX_ERROR');
define('ML_AYN24_VARMATCH_SELECT_VARIANT_GROUP', 'ML_AYN24_VARMATCH_SELECT_VARIANT_GROUP');
define('ML_AYN24_VARMATCH_ALL_ATTRIBS_MUST_BE_DEFINED', 'ML_AYN24_VARMATCH_ALL_ATTRIBS_MUST_BE_DEFINED');
define('ML_AYN24_VARMATCH_PLEASE_SELECT', 'ML_AYN24_VARMATCH_PLEASE_SELECT');
define('ML_AYN24_VARMATCH_DELETE_CUSTOM_BTN_OK', 'ML_AYN24_VARMATCH_DELETE_CUSTOM_BTN_OK');
define('ML_AYN24_VARMATCH_DELETE_CUSTOM_BTN_CANCEL', 'Cancel');
define('ML_AYN24_VARMATCH_DELETE_CUSTOM_BTN_TITLE', 'ML_AYN24_VARMATCH_DELETE_CUSTOM_BTN_TITLE');
define('ML_AYN24_VARMATCH_DELETE_CUSTOM_BTN_CONTENT', 'ML_AYN24_VARMATCH_DELETE_CUSTOM_BTN_CONTENT');
define('ML_AYN24_VARMATCH_DONT_TRANSMIT', 'ML_AYN24_VARMATCH_DONT_TRANSMIT');
define('ML_AYN24_VARMATCH_WEBSHOP_ATTRIB', 'ML_AYN24_VARMATCH_WEBSHOP_ATTRIB');
define('ML_AYN24_VARMATCH_SHOP_VALUE', 'ML_AYN24_VARMATCH_SHOP_VALUE');
define('ML_AYN24_VARMATCH_MP_VALUE', 'AYN-24 Value');

// ==================== Amazon ====================

define('ML_ERROR_AMAZON_WRONG_SELLER_CENTRAL_LOGIN', 'The access data for your Amazon account seem to be false: The
   magnalister-server can not connect to the amazon-server with these settings. Please check your data: As long as a connection can not be established, you are not able to transfer you items or import orders.');
define('ML_ERROR_MISSING_PRODUCTS_EAN', 'Your shop system has no product fields for EAN codes. Amazon requires EANs to sell new products. Please enhance your shop system, to create new products. magnalister can support you: '.MAGNA_SUPPORT_URL.'.');
define('ML_AMAZON_PRODUCT_PREPARE', 'Prepare Products');
define('ML_AMAZONSHIPPINGLABEL_LABEL_TO_SELECTION_SELECT', 'Selection (%d selected)');
define('ML_AMAZONSHIPPINGLABEL_LABEL_TO_SELECTION_SELECT_ADD_PAGE', 'Choose orders from this page');
define('ML_AMAZONSHIPPINGLABEL_LABEL_TO_SELECTION_SELECT_ADD_FILTERED', 'Choose all orders (filtered)');
define('ML_AMAZONSHIPPINGLABEL_LABEL_TO_SELECTION_SELECT_SUB_PAGE', 'Undo selection on this page');
define('ML_AMAZONSHIPPINGLABEL_LABEL_TO_SELECTION_SELECT_SUB_ALL', 'Undo selection (all orders)');
define('ML_AMAZON_SHIPPING_TEMPLATE', 'Shipping template');
define('ML_AMAZON_B2B_ACTIVATE_DISABLED_NOTIFICATION', 'To use Amazon Business, activate it in the configuration.');
define('ML_AMAZON_B2B_PRODUCT_TAX_CODE', 'Product Tax Code');
define('ML_AMAZON_B2B_ACTIVATE_INFO', 'When enabled, items can be transmitted to Amazon for business-to-business sales as configured below. <b>Please ensure that your Amazon account is activated for Amazon Business. </b> Otherwise, uploading B2B items will result in errors.');
define('ML_AMAZON_B2B_ACTIVATE_NOTIFICATION', 'To use Amazon Business, you need to activate it in your Amazon account.  <b>Please ensure that your Amazon account is activated for Amazon Business. </b> Otherwise, uploading B2B items will result in errors.<br>To activate your account for Amazon Business, please follow the instructions at <a href="https://sellercentral.amazon.com/business/b2bregistration" target="_blank">this link</a>.');
define('ML_AMAZON_B2B_QUANTITY_DISCOUNT_DO_NOT_USE', ' Don&apos;t use');
define('ML_AMAZON_B2B_QUANTITY_DISCOUNT_TIER', 'Discount proce tier');
define('ML_AMAZON_B2B_QUANTITY_DISCOUNT_PERCENT', 'Percent');
define('ML_AMAZON_B2B_QUANTITY_DISCOUNT_FIXED', 'Fixed');
define('ML_AMAZON_B2B_QUANTITY_DISCOUNT_TYPE', 'Calculation of graduated prices');
define('ML_AMAZON_B2B_QUANTITY_DISCOUNT_TYPE_INFO', '<b>Volume pricing</b><br>
          Volume pricing refers to discounted prices available to business customers when purchasing
          larger quantities. Sellers participating in the Amazon
          Business Seller Program can define corresponding minimum quantities
          and price discounts.<br><br>
          <b>Example</b>:
          For a product that costs $100, the following
          percentage discounts (for business customers) could be defined:
          <table><tr>
              <th style="background-color: #ddd;">Minimum quantity</th>
              <th style="background-color: #ddd;">Discount</th>
              <th style="background-color: #ddd;">Final price per item</th>
                  <tr><td>5 (or more)</td><td style="text-align: right;">10</td><td style="text-align: right;">$90</td></tr>
                  <tr><td>8 (or more)</td><td style="text-align: right;">12</td><td style="text-align: right;">$88</td></tr>
                  <tr><td>12 (or more)</td><td style="text-align: right;">15</td><td style="text-align: right;">$85</td></tr>
                  <tr><td>20 (or more)</td><td style="text-align: right;">20</td><td style="text-align: right;">$80</td></tr>
          </table>');
define('ML_AMAZON_B2B_SELL_TO', 'Sell to');
define('ML_AMAZON_B2B_SELL_TO_INFO', 'If <i>B2B Only</i> is selected, uploaded products will only be visible to business customers. Otherwise, they will be visible to both business and private customers.');
define('ML_AMAZON_B2B_SELL_TO_B2B', 'B2B only');
define('ML_AMAZON_B2B_SELL_TO_ALL', 'B2B and B2C');
define('ML_AMAZON_B2B_TITLE', 'Amazon Business (B2B)');
define('ML_AMAZON_B2B_ACTIVATE', 'Activate Amazon B2B');
define('ML_AMAZON_BUSINESS_B2B_B2C', 'B2B and B2C');
define('ML_AMAZON_LABEL_INVENTORY_TYPE', 'Inventory type');
define('ML_AMAZON_BUSINESS_LABEL_PRICE', 'Business price');
define('ML_AMAZON_BUSINESS_ALL', 'Filter (Business Feature)');
define('ML_AMAZON_BUSINESS_STANDARD', 'Standard');
define('ML_AMAZON_BUSINESS_B2B', 'B2B');
define('ML_AMAZON_BUTTON_APPLY_DELETE', 'Neutralize Preparation');
define('ML_AMAZON_PRODUCT_MATHCED_NO', 'Items not prepared');
define('ML_AMAZON_BUTTON_PREPARE', 'Prepare to sell');
define('ML_AMAZON_BUTTON_SELECTED', 'Sell selected');
define('ML_AMAZON_CATEGORY_MATCHED_ALL', 'All items prepared successfully');
define('ML_AMAZON_CATEGORY_MATCHED_INCOMPLETE', 'Items prepared fractionally');
define('ML_AMAZON_CATEGORY_MATCHED_NONE', 'No items prepared');
define('ML_AMAZON_CATEGORY_MATCHED_FALUTY', 'No items prepared successfully');
define('ML_AMAZON_CONDITION_DESCRIPTION', 'Description of condition');
define('ML_AMAZON_X_CHARS_LEFT', '%s chars left');
define('ML_AMAZON_ERROR_APPLY_CANNOT_FETCH_SUBCATS', 'Can not load subcategory');
define('ML_AMAZON_ERROR_CURRENCY_NOT_IN_SHOP', 'The currency of the marketplace does not exist in the shop. Please enter the currency of the marketplace in the shop, to upload products on Amazon.');
define('ML_AMAZON_ERROR_ORDERSYNC_FAILED', 'The order status could not be synchronized. Please check the Amazon error log for details.');
define('ML_AMAZON_TEXT_STRIKEPRICE_ONLYIF_SPECIALPRICE', 'If the main prize is a special prize, the “normal” prize will be transferred as a strikethrough prize.<br/><br/>Activate special prices?');
define('ML_AMAZON_ERROR_UNABLE_TO_LOAD_PREPARE_DATA', 'The prepared products can not be loaded. Please contact the magnalister support.');
define('ML_AMAZON_FROMWEBSHOP_APPLY_KEYWORDS', 'Always use keywords from web shop (meta keywords)');
define('ML_AMAZON_TEXT_APPLY_DATA_INCOMPLETE', 'Some required fields had not been filled. Please adjust by clicking "'.
	ML_AMAZON_BUTTON_PREPARE.'"');
define('ML_AMAZON_INVENTORY_TYPE_ALL', 'Filter (inventory type)');
define('ML_AMAZON_INVENTORY_TYPE_MFN', 'MFN');
define('ML_AMAZON_INVENTORY_TYPE_FBA', 'FBA');
define('ML_AMAZON_SHIPPINGLABEL_FILTER_ORDERTYPE_DEFAULT', 'Filter (FulfillmentChannel)');
define('ML_AMAZON_ITEMS_PREPARED', 'Items are prepared');
define('ML_AMAZON_ITEMS_NOT_PREPARED', 'Items are not prepared');
define('ML_AMAZON_LABEL_PREPARED_SUCCESS', 'Product has been prepared successfully and can be uploaded.');
define('ML_AMAZON_LABEL_PREPARED_SUCCESS_MULTI', 'Products have been prepared successfully and can be uploaded.');
define('ML_AMAZON_LABEL_ADDITIONAL_DATA', 'Regarding');
define('ML_AMAZON_LABEL_LEADTIME_TO_SHIP', 'Shipping time');
define('ML_AMAZON_LABEL_ADD_FAIL', 'Listing process failed');
define('ML_AMAZON_LABEL_EDIT_WAIT', 'Item updated');
define('ML_AMAZON_LABEL_ADD_WAIT', 'In Queue');
define('ML_AMAZON_LABEL_ADD_DONE', 'Listing process completed');
define('ML_AMAZON_LABEL_AMAZON_PRICE', 'My Amazon Price (gross)');
define('ML_AMAZON_LABEL_AMAZON_PRICE_SHORT', 'My Amazon Price');
define('ML_AMAZON_LABEL_APPLY_ADDITIONAL_DETAILS', 'Additions details (recommended)');
define('ML_AMAZON_LABEL_APPLY_NOT_PREPARED', 'Not prepared');
define('ML_AMAZON_LABEL_APPLY_BROWSENODES', 'Browsenodes');
define('ML_AMAZON_LABEL_VARIATION_THEME', 'Variation-Design');
define('ML_AMAZON_LABEL_APPLY_BULLETPOINTS', 'Bulletpoints');
define('ML_AMAZON_LABEL_APPLY_BROWSENODE_NOT_SELECTED', 'Not allocated');
define('ML_AMAZON_LABEL_APPLY_PLEASE_SELECT', 'Please choose');
define('ML_AMAZON_LABEL_APPLY_KEYWORDS', 'General Keywords');
define('ML_AMAZON_INFO_APPLY_KEYWORDS', '<h3>Optimize product ranking with Amazon keywords</h3>
<br>
General keywords are used to optimize the ranking and for better filterability on Amazon. They are stored with the product invisibly, when uploaded.
<br><br>
<h2>Options for the Submission of General Keywords</h2>

1. Always use up-to-date keywords from the web shop (meta keywords): 
<br><br>
Here, the keywords are taken from the meta keywords field of the corresponding product in the web shop and submitted to Amazon.
<br><br>
2. Manually enter general keywords in magnalister 
<br><br>
If you do not want to use the meta keywords stored in the web shop product, you can enter your own keywords in the empty text field provided by magnalister.
<br><br>
<b>Important Notes:</b>
<ul><li>
If you enter keywords manually, separate them with a space (not a comma!). The maximum length of all keywords (rule of thumb: 1 character = 1 byte. Exception: special characters such as Ä, Ö, Ü = 2 bytes) may not exceed 250 bytes.
</li><li>
If the keywords of your web shop product are separated by commas, magnalister automatically converts these commas into spaces when uploading the product. The limitation to 250 bytes also applies here.
</li><li>
If the allowed byte count is exceeded, Amazon may return an error message after the product upload, which can be viewed in the magnalister error log. Please note that it can take up to 60 minutes until error messages are displayed in the magnalister error log.
</li><li>
Submission of Platinum Keywords: Transfer of Platinum Keywords: If you are an Amazon Platinum seller, please inform the magnalister support about it. We will then activate the submission of Platinum keywords. magnalister uses the general keywords and adopts them 1:1. General keywords and Platinum keywords are therefore identical.
</li><li>
If you want to transfer Platinum keywords to Amazon that differ from the "General Keywords", use the magnalister attribute matching under "Prepare Items" -> "Create New Products" -> "Amazon Optional Attributes". To do so, select "Platinum keywords 1-5" from the list of available Amazon attributes and match the corresponding web shop attribute.
</li><li>
In addition to general keywords, there are other Amazon-relevant keywords (e.g. thesaurus attribute keywords, target group keywords or topic keywords), which you can also be submitted to Amazon via attribute matching.
</li></ul>'
);
define('ML_AMAZON_LABEL_APPLY_PREPARE_COMPLETE', 'Complete');
define('ML_AMAZON_LABEL_APPLY_PREPARE_INCOMPLETE', 'Incomplete');
define('ML_AMAZON_LABEL_APPLY_REQUIRED_ATTRIBUTES', 'Required Variations');
define('ML_AMAZON_LABEL_APPLY_ATTRIBUTES', 'Attributes');
define('ML_AMAZON_LABEL_APPLY_SELECT_MAIN_SUB_CAT_FIRST', 'Please select main and subcategory first');
define('ML_AMAZON_LABEL_APPLY_SELECT_MAIN_CAT_FIRST', 'Please select main category first');
define('ML_AMAZON_LABEL_APPLY_SINGLE', 'Create new products &ndash; Preparation');
define('ML_AMAZON_LABEL_APPLY_MULTI', 'Multiple creating of new products &ndash; Preparation');
define('ML_AMAZON_LABEL_AUTOMATIC_MATCHING', 'Automatic Matching');
define('ML_AMAZON_BUTTON_MATCHING_DELETE', 'Delete matching');
define('ML_AMAZON_LABEL_BATCHID', 'BatchID');
define('ML_AMAZON_LABEL_PRODUCT_IN_AMAZON', 'Your Offer at Amazon');
define('ML_AMAZON_LABEL_DELETE_FAIL', 'Deleting process failed');
define('ML_AMAZON_LABEL_IN_INVENTORY', 'Current inventory');
define('ML_AMAZON_LABEL_DELETE_WAIT', 'Emarked as deleted');
define('ML_AMAZON_LABEL_DELETE_DONE', 'Deleting process completed');
define('ML_AMAZON_LABEL_GIFT_PAPER', 'Gift paper');
define('ML_AMAZON_LABEL_GIFT_MESSAGE', 'Gift message');
define('ML_AMAZON_LABEL_LAST_REPORT', 'Last amazon report');
define('ML_AMAZON_LABEL_LAST_INVENTORY_CHANGE', 'Last change of inventory');
define('ML_AMAZON_LABEL_MATCH', 'Match');
define('ML_AMAZON_LABEL_MANUAL_MATCHING', 'Manual Matching');
define('ML_AMAZON_LABEL_MISSING_FIELDS', 'Missing fields');
define('ML_AMAZON_LABEL_INCOMPLETE', 'incomplete');
define('ML_AMAZON_LABEL_NO_INVENTORY', 'Currently no amazon reports are available.');
define('ML_AMAZON_LABEL_SIMILAR_PRODUCTS', 'Similar offers on Amazon');
define('ML_AMAZON_LABEL_OLD_AMAZON_PRICE_SHORT', 'My old Amazon Price');
define('ML_AMAZON_LABEL_MATCHED', 'Matched');
define('ML_AMAZON_LABEL_PREPARE_IS_APPLIED', 'Create new products');
define('ML_AMAZON_LABEL_APPLY_EMPTY', 'No items with EAN found. Amazon requires a valid EAN-code to list new items, that are not listed in the Amazon catalog.');
define('ML_AMAZON_LABEL_PREPARE_KIND', 'Format of Preparation');
define('ML_AMAZON_LABEL_PREPARE_IS_MATCHED', 'matched');
define('ML_AMAZON_LABEL_PRODUCT_AT_AMAZON', 'Item on Amazon');
define('ML_AMAZON_LABEL_ONLY_NOT_MATCHED', 'Only not matched');
define('ML_AMAZON_LABEL_SAME_PRODUCTS', 'Same offers on Amazon');
define('ML_AMAZON_LABEL_TITLE', 'Amazon Title');
define('ML_AMAZON_LABEL_STRIKEPRICE_ONLYIF_SPECIALPRICE', 'Activate special prices');
define('AMAZON_ORDERLIST_CUSTOMER_NAME_LABEL', 'Customet&apos;s Name');
define('ML_AMAZON_NEW_SEARCH_QUERY', 'New Search Query');
define('ML_AMAZON_ENTER_ASIN_DIRECTLY', 'ASIN');
define('ML_AMAZON_PRODUCTGROUP', 'Article Group');
define('ML_AMAZON_CATEGORY', 'Amazon Category');
define('ML_AMAZON_PRODUCT_MATCHED_FAULTY', 'Items not prepared successfully');
define('ML_AMAZON_PRODUCT_MATCHED_OK', 'Items prepared successfully');
define('ML_AMAZON_PRODUCT_MATCHING', 'Products Matching');
define('ML_AMAZON_NEW_ITMES', 'Create New Products');
define('ML_AMAZON_SHIPPINGLABEL', 'Shipping fee');
define('ML_AMAZON_SHIPPINGLABEL_OVERVIEW', 'Shipping Label Overview');
define('ML_AMAZON_SHIPPINGLABEL_DELETE', 'Delete');
define('ML_AMAZON_SHIPPINGLABEL_FILTER_STATUS_DEFAULT', 'Filter (Payment demanded)');
define('ML_AMAZON_SHIPPINGLABEL_DOWNLOAD', 'Download shipping label');
define('ML_AMAZON_SHIPPINGLABEL_CANCEL', 'Cancel');
define('ML_AMAZON_SHIPPINGLABEL_FILTER_ORDERTYPE_BUSINESS', 'Amazon Business (B2B)');
define('ML_AMAZON_SHIPPINGLABEL_FILTER_ORDERTYPE_FBA', 'Fulfillment by Amazon (FBA)');
define('ML_AMAZON_SHIPPINGLABEL_FILTER_ORDERTYPE_MFN', 'Standard (Fulfillment by seller)');
define('ML_AMAZON_SHIPPINGLABEL_FILTER_ORDERTYPE_MFNPRIME', 'Prime by seller (MFN Prime)');
define('ML_AMAZON_SHIPPINGLABEL_FILTER_ORDERTYPE_PRIME_SAMEDAY', 'Prime Same Day');
define('ML_AMAZON_SHIPPINGLABEL_FILTER_ORDERTYPE_PRIME_NEXTDAY', 'Prime Next Day');
define('ML_AMAZON_SHIPPINGLABEL_FILTER_ORDERTYPE_PRIME_SECONDDAY', 'Prime Second Day');
define('ML_AMAZON_PRODUCT_MATCHING_POPUP_INFO_MAX_ALLOWED_PRODUCTS', 'For technical reasons, it\s not possible to match more than %d items manually at once!');
define('ML_AMAZON_SHIPPING_TIME_DEFAULT_VALUE', 'Standard processing time (Amazon)');
define('ML_AMAZON_SHIPPING_TIME_SAMEDAY_VALUE', 'Same day');
define('ML_AMAZON_SHIPPINGLABEL_FILTER_STATUS_FULL', 'complete');
define('ML_AMAZON_SHIPPINGLABEL_FILTER_STATUS_PARTLY', 'partly');
define('ML_AMAZON_SHIPPINGLABEL_FILTER_STATUS_NOT', 'not');
define('ML_AMAZON_SHIPPINGLABEL_FORM_WEIGHT_NOTICE', '(item weight, including package)');
define('ML_AMAZON_SHIPPINGLABEL_FORM_CARRIERNAME', 'Carrier');
define('ML_AMAZON_SHIPPINGLABEL_SHIPPINMETHOD_DELIVERYTIME', 'Estimated delivery time');
define('ML_AMAZON_SHIPPINGLABEL_FORM_PACKAGE_CARRIERWILLPICKUP_LABEL', 'Package pickup');
define('ML_AMAZON_SHIPPINGLABEL_FORM_PACKAGE_DELIVERYEXPIRIENCE_LABEL', 'Delivery condition');
define('ML_AMAZON_SHIPPINGLABEL_FORM_PACKAGE_SENDERADDRESS_LABEL', 'Sender address');
define('ML_AMAZON_SHIPPINGLABEL_SHIPPINGMETHOD_EXTRADITIONWARNING_LABEL', 'Evidence of delivery');
define('ML_AMAZON_SHIPPINGLABEL_FORM_PACKAGE_SIZE_LABEL', 'Package size');
define('ML_AMAZON_SHIPPINGLABEL_FORM_PACKAGE_DIMENSION_LABEL', 'Package dimensions');
define('ML_AMAZON_SHIPPINGLABEL_FORM_PRDUCTNAME', 'Product name');
define('ML_AMAZON_SHIPPINGLABEL_FORM_SENT', 'Item already sent');
define('ML_AMAZON_SHIPPINGLABEL_FORM_QUANTITY', 'Items contained');
define('ML_AMAZON_SHIPPINGLABEL_FORM_SHIPPING_INFORMATION_LABEL', 'Shippüing information');
define('ML_AMAZON_SHIPPINGLABEL_ORDERLIST_AMAZONORDERID', 'Amazon order number');
define('ML_AMAZON_SHIPPINGLABEL_ORDERLIST_BUYERNAME', 'Buyer');
define('ML_AMAZON_SHIPPINGLABEL_ORDERLIST_CURRENTSTATUS_CANCELLED', 'Cancelled');
define('ML_AMAZON_SHIPPINGLABEL_ORDERLIST_SHIPPINGSTATUS', 'Amazon shipping status');
define('ML_AMAZON_SHIPPINGLABEL_ORDERLIST_CURRENTSTATUS_OPEN', 'Open');
define('ML_AMAZON_SHIPPINGLABEL_ORDERLIST_CURRENTSTATUS_SHIPPED', 'Sent');
define('ML_AMAZON_SHIPPINGLABEL_ORDERLIST_PRICE', 'Complete price');
define('ML_AMAZON_SHIPPINGLABEL_ORDERLIST_CURRENTSTATUS', 'Amazon order status');
define('ML_AMAZON_SHIPPINGLABEL_OVERVIEW_CANCELSHIPPINGLABLE', 'ML_Amazon_Shippinglabel_Overview_CancelShippingLable');
define('ML_AMAZON_SHIPPINGLABEL_CONFIRM', 'Purchase shipping fee & confirm shipping');
define('ML_AMAZON_SHIPPINGLABEL_OVERVIEW_POPUP_AFTERCONFIRM_INFOCONTENT', 'The parcel labels for the requested shipping charges have been generated.<br>'.'To download the labels, click on the “DOWNLOAD” button.<br>');
define('ML_AMAZON_SHIPPINGLABEL_OVERVIEW_CREATEDDATE', 'Shipping fee requested');
define('ML_AMAZON_SHIPPINGLABEL_OVERVIEW_SENDERANDTRACKINGID', 'Seller / Tracking ID');
define('ML_AMAZON_SHIPPINGLABEL_DOWNLOAD_TITLE', 'Download shipping label');
define('ML_AMAZON_SHIPPINGLABEL_PACKAGE_HEIGHT', 'Height');
define('ML_AMAZON_SHIPPINGLABEL_FORM_CUSTOMER_NAME_LABEL', 'Buyer name');
define('ML_AMAZON_SHIPPINGLABEL_PACKAGE_LENGTH', 'Length');
define('ML_AMAZON_SHIPPINGLABEL_PACKAGE_WIDTH', 'Width');
define('ML_AMAZON_SHIPPINGLABEL_RECEIVER', 'Receiver');
define('ML_AMAZON_SHIPPINGLABEL_SHIPPINGDATE', 'Shipping date');
define('ML_AMAZON_SHIPPINGLABEL_SHIPPINGMETHOD_SHIPPINGMETHODOFCUTOMER_LABEL', 'Buyer\'s shipping method');
define('ML_AMAZON_SHIPPINGLABEL_SHIPPINGMETHOD_DISCLAIMER_LABEL', 'Disclaimer');
define('ML_AMAZON_SHIPPINGLABEL_SHIPPINGMETHOD_STANDARDSERVICE_LABEL', 'Specify standard service options');
define('ML_AMAZON_SHIPPINGLABEL_SUMMARY_STATISTIC', '{1} von {2} order(s) have been sumbittet to the marketplace');
define('ML_AMAZON_SHIPPINGLABEL_SHIPPINGMETHOD_WARNING_SHIPPINGSERVICENOTAVAILABLE', 'Unfortunately, the transport service providers currently available cannot offer a suitable shipping method for this conditions.');
define('ML_AMAZON_SHIPPINGLABEL_OVERVIEW_DELETESHIPPINGLABLE', 'ML_Amazon_Shippinglabel_Overview_DeleteShippingLable');
define('ML_AMAZON_SHIPPINGLABEL_SHIPPINMETHOD_AMOUNT', 'Costs');
define('ML_AMAZON_SHIPPINGLABEL_SHIPPINMETHOD_COMMENT', 'Comment');
define('ML_AMAZON_SHIPPINGLABEL_UNITPRICE', 'Base price');
define('ML_AMAZON_SHIPPINGLABEL_TOTALPRICE', 'Shipping cost total');
define('ML_AMAZON_SHIPPINGLABEL_UPLOAD', 'Buy Shipping Label');
define('ML_AMAZON_SHIPPINGLABEL_UPLOAD_ORDERLIST', 'Orders');
define('ML_AMAZON_SHIPPINGLABEL_UPLOAD_FORM', 'Information about the packages');
define('ML_AMAZON_SHIPPINGLABEL_UPLOAD_SHIPPINGMETHOD', 'Show shipping methods');
define('ML_AMAZON_SHIPPINGLABEL_UPLOAD_SUMMARY', 'Summary');
define('ML_AMAZON_SHIPPINGLABEL_ORDERLIST_PURCHASEDATE', 'Purchase date');
define('ML_AMAZON_SHIPPINGLABEL_WEIGHT', 'Weight');
define('ML_AMAZON_SHIPPINGLABEL_CARRIERNAME', 'Carrier');
define('ML_AMAZON_SHIPPING_SUCCESS', '');
define('ML_AMAZON_SHIPPINGLABEL_POPUP_AFTERCONFIRM_INFOCONTENT', 'The parcel labels for the requested shipping charges have been generated. To download the labels, click on the “DOWNLOAD” button. Under “Parcel overview,” you can request the labels again.');
define('ML_AMAZON_SHIPPING_TEMPLATE_PREPARE_INFO', 'Under “Configuration -> Item Preparation,” you can enter the various shipping groups.');
define('ML_AMAZON_TAX_CLASSES', 'Amazon Tax classes');
define('ML_AMAZON_BUSINESS_LABEL_FEATURE', 'Business feature');
define('ML_AMAZON_TEXT_APPLY_BRAND', 'Brand oder manufacturer of the product');
define('ML_AMAZON_TEXT_APPLY_MANUFACTURER_PARTNO', 'Please enter the model number of the manufacturer');
define('ML_AMAZON_TEXT_APPLY_PRODUCTDESCRIPTION', 'Maximum 2000 characters. A few HTML-tags and attributes are allowed (they count as characters, too).');
define('ML_AMAZON_TEXT_APPLY_KEYWORDS', 'Separate single keywords with spaces (not comma!)
<br><br>
All keywords together may not exceed 250 bytes (1 character = 1 byte. Exception: special characters like Ä, Ö, Ü = 2 bytes)
');
define('ML_AMAZON_TEXT_APPLY_PRODUCTS_IMAGES', 'Maximum 9 product images');
define('ML_AMAZON_TEXT_APPLY_BULLETPOINTS', 'Key-Features of the product (e.g. &quot;Glossy surface&quot;, &quot;Golden knobs&quot;)<br /><br />You can prefill the fields by entering the values comma separated in the meta description.<br />Maximum 500 characters.');
define('ML_AMAZON_TEXT_APPLY_REQUIERD_EAN', 'Not necessary, when variations are saved with EAN');
define('ML_AMAZON_ERROR_WRONG_CURRENCY', 'The Amazon currency chosen in the configuration (%s) deviates from the default currency setting in your shop (%s). The price is automatically converted into the appropriate currency. The conversion factor is taken from the currency settings.');
define('ML_AMAZON_TEXT_APPLY_REQUIERD_FIELDS', '<b>Hint:</b> The <span class="bull">&bull;</span> marked fields are required fields and must be filled.');
define('ML_AMAZON_TEXT_APPLY_MANUFACTURER_NAME', 'Manufacturer of the product');
define('ML_AMAZON_TEXT_AUTOMATIC_MATCHING_DESC', 'Items, selected by checkbox, are processed in background. Your shop item will be matched automatically with an Amazon item by the EAN code.');
define('ML_AMAZON_TEXT_AUTOMATIC_MATCHING_CONFIRM', 'Please note: The automated matching is processed exclusively by the EAN code. Probably items from Amazon are matched, containing a bad description or low resolution image. The matching process is faster than the manual matching process, but has the disadvantage of background processes. <br /><br />
RedGecko accepts no liability for properness of matched items.');
define('ML_AMAZON_TEXT_CHECKIN_DELAY', 'Please note: The listing or deleting process on Amazon can take up to 12 hours.');
define('ML_AMAZON_TEXT_REFRESH_REQUEST_SEND', 'Your updating process has been submitted. Please note: The process on Amazon can take up to 1 hour, before a new report is available.');
define('ML_AMAZON_TEXT_GET_TOKEN_HEADER', 'Authorize magnalister for Amazon');
define('ML_AMAZON_TEXT_GET_TOKEN', 'Your consent is required to use magnalister in conjunction with Amazon.
By authorizing magnalister in your Seller Central portal, you allow us to interact with your Amazon store.
Specifically, this means: querying orders, uploading products, synchronizing inventories, and much more.
    <br />
    <br />
    To authorize magnalister, please follow these steps:<br />
    <ol>
        <li>After you have selected the Amazon site and clicked on Request Token, a window to Amazon will open immediately after this message window. Please log in there.</li>
        <li>Follow the instructions on Amazon and complete the authorization process.</li>
        <li>Then click on “Continue to item preparation.”</li>
    </ol>
    <br />
    <strong>Important:</strong> Once you have requested your token, you may no longer change your Amazon site. If you have mistakenly selected the 
    wrong Amazon site and have already requested your token, select the correct site and request a new token. <br />
    <br />
    <strong>Note:</strong> magnalister may process non-personal data transmitted to and from Amazon for internal statistical purposes.');
define('ML_AMAZON_TEXT_MATCHING_NO_ITEMS_SELECTED', 'You did not select any items yet.');
define('ML_AMAZON_TEXT_AUTOMATIC_MATCHING_SUMMARY', '%d items matched successfully. <br/ ><br/ >
	%d items could not be matched.<br />
	%d items could not be matched, due to more than one matching result (EAN).
	<div style="display: none">The process lasted %s.</div>');
define('ML_AMAZON_TEXT_NO_MATCHED_PRODUCTS', 'No items have been prepared for Amazon yet. You can prepare items by selecting the "Product Matching" tab.');
define('ML_AMAZON_TEXT_MANUALLY_MATCHING_DESC', 'Items, selected by checkbox, are tried to be matched with Amazon items by ASIN, EAN or title.<br /><br />A results page with detailed informations will be displayed after the searching process. Within the results page, you can select individually which search result should be matched to your shop item. The process is very accurate, but time consuming.');
define('ML_AMAZON_TEXT_REMATCH', 'Chosen items have been matched already. To match them again, you must check the checkbox option &quot;'.ML_LABEL_ALL.'&quot; next to
	&quot;'.ML_AMAZON_LABEL_MANUAL_MATCHING.'&quot;.');
define('ML_AMAZON_USE_PRICE_FROM_SHOP', 'Reset to shop price');
define('ML_AMAZON_LABEL_ERRORMESSAGE_FROM_A', 'Amazon is reporting following error');
define('ML_MATCH_AMAZON_CARRIER_TO_SHIPPING_MODULE', 'Match shipping carriers suggested by Amazon with carriers defined in webshop system (shipping module)');
define('ML_MODULE_AMAZON', 'Amazon');
define('ML_SELECT_AMAZON_SUGGESTED_CARRIER', 'Shipping carriers suggested by Amazon');
define('ML_AMAZON_CONF_QUANTITY_TIER_ERROR', 'Amazon Business (B2B): The configuration for B2B graduated price tier %s is not correct!');

// ==================== Bepado ====================

define('ML_BEPADO_LABEL', 'Bepado');
define('ML_BEPADO_LABEL_SHIPPINGTIME', 'Shipping');
define('ML_BEPADO_LABEL_ERROR', 'bepado reports: ');
define('ML_BEPADO_USE_MATCHING', 'Use matching');

// ==================== Billiger ====================

define('ML_BILLIGER_SAME_PRODUCT_THERE', 'This item in billiger.de');
define('ML_MODULE_BILLIGER', 'billiger.de');

// ==================== Cdiscount ====================

define('ML_MODULE_CDISCOUNT', 'Cdiscount');
define('ML_CDISCOUNT_SHIPPINGTYPE_STANDARD', 'Shipping standard');
define('ML_CDISCOUNT_SAME_PRODUCT_THERE', 'This product on Cdiscount.com');
define('ML_CDISCOUNT_SHIPPINGTYPE_REGISTERED', 'Shipping registered');
define('ML_CDISCOUNT_AGE_RATING', 'Age restriction');
define('ML_CDISCOUNT_CONDITION', 'Condition');
define('ML_CDISCOUNT_CATEGORY_ATTRIBUTES', 'Category attributes');
define('ML_CDISCOUNT_CATEGORY_NO_ATTRIBUTES', 'No attributes available for this category');
define('ML_CDISCOUNT_CATEGORY_INFO', 'Your account is not activated for the category that are greyed out. Please contact Cdiscount to unlock them');
define('ML_MATCH_CDISCOUNT_CARRIER_TO_SHIPPING_MODULE', 'Match transport companies suggested by Cdiscount to shipping providers from the webshop shipping costs module');
define('ML_CDISCOUNT_COMMENT', 'Hint to your article');
define('ML_CDISCOUNT_UPLOAD_EXPLANATION', 'Uploaded articles which has an EAN known by Cdiscount will usually be listed within an hour on Cdiscount.
<br /><br />
EAN-articles that are not already listet on Cdiscount will be transferred every night starting midnight by magnalister.');
define('ML_CDISCOUNT_DESCRIPTION', 'Description');
define('ML_CDISCOUNT_MARKETING_DESCRIPTION', 'Marketing description');
define('ML_CDISCOUNT_ERROR_CATEGORY_ATTRIBUTE', ' (Category attribute) is mandatory and can\'t be empty.');
define('ML_CDISCOUNT_INVENTORY_STATUS', 'Status');
define('ML_CDISCOUNT_ERROR_EAN', 'Please specify an EAN');
define('ML_CDISCOUNT_ERROR_TITLE', 'Please specify a title');
define('ML_CDISCOUNT_ERROR_REPARATIONTIME', 'The shipping time must be a number between 1 and 10.');
define('ML_CDISCOUNT_ERROR_SHIPPINGTIME_ORDER', 'Minimum shipping time must be less than maximum shipping time.');
define('ML_CDISCOUNT_ERROR_SHIPPING', 'Error in shipping configuration');
define('ML_CDISCOUNT_ERROR_CATEGORY', 'Please select a category.');
define('ML_CDISCOUNT_ERROR_SUBTITLE', 'Please specify a subtitle');
define('ML_CDISCOUNT_ERROR_DESCRIPTION', 'Please specify an item description');
define('ML_CDISCOUNT_HELP_PREPARATION_TIME', 'Preparation time for deliver product. It must be in days between 1 and 10.');
define('ML_CDISCOUNT_VARMATCH_MANDATORY_INFO', 'Size and color attributes are mandatory for Cdiscount variations.<br> 
If you want your item to be uploaded as item with variations, please provide both size and color. <br>
Otherwise if one of these two attributes is missing, your variations will be uploaded as separate items with attribute list in item title (e.g. Item title "Nike T-Shirt Size: M"). ');
define('ML_CDISCOUNT_HELP_SHIPPING_TRACKED', 'Standard way of shipping. Additional shipping fee is when you allow to apply cheaper shipping fees if the customer orders several products in the same order.');
define('ML_CDISCOUNT_HELP_SHIPPING_REGISTERED', 'Standard way of shipping. Additional shipping fee is when you allow to apply cheaper shipping fees if the customer orders several products in the same order.');
define('ML_CDISCOUNT_ITEM_NAME_TITLE', 'Title');
define('ML_CDISCOUNT_SUBTITLE', 'Subtitle');
define('ML_CDISCOUNT_LABEL_CDISCOUNT_PRICE', 'Calculated  price (acc. to Configuration)');
define('ML_CDISCOUNT_LABEL_ITEM_ID', 'Item ID');
define('ML_CDISCOUNT_TEXT_AUTOMATIC_MATCHING_SUMMARY', '%d articles successfully matched  <br/><br/>
%d articles could not be matched .<br/>
%d articles with multiple outcome.');
define('ML_CDISCOUNT_LABEL_LAST_REPORT', 'Last report from Cdiscount');
define('ML_CDISCOUNT_TEXT_CHECKIN_DELAY', 'Please note: The listing or deleting process on Cdiscount can take up to 2 hours.');
define('ML_CDISCOUNT_LABEL_NOT_MATCHED', 'Do not match');
define('ML_CDISCOUNT_SEARCH_BY_TITLE', 'Search by title');
define('ML_CDISCOUNT_LABEL_ORDER_ID', 'Order number (Cdiscount)');
define('ML_CDISCOUNT_IS_PORN', 'Porn');
define('ML_CDISCOUNT_LABEL_PREPARATION_TIME', 'Preparation Time (in days 1-10)');
define('ML_CDISCOUNT_LABEL_PRICE', 'Price on Cdiscount');
define('ML_CDISCOUNT_LABEL_SHIPPING_ADDITIONAL_FEE', 'Additional fee (&#8364;)');
define('ML_CDISCOUNT_INVENTORY_STATUS_PENDING_UPDATE', 'Cdiscount is updating item');
define('ML_CDISCOUNT_LABEL_SHIPPING_FEE', 'Fee (&#8364;)');
define('ML_CDISCOUNT_INVENTORY_STATUS_PENDING_NEW', 'Cdiscount is processing item');
define('ML_CDISCOUNT_LABEL_SHIPPING_REGISTERED', 'Shipping Registered');
define('ML_CDISCOUNT_TEXT_AUTOMATIC_MATCHING_DESC', 'Items, selected by checkbox, are processed in background. Your shop item will be matched automatically with a Cdiscount item by the EAN code.');
define('ML_CDISCOUNT_LABEL_SHIPPING_STANDARD', 'Shipping Standard');
define('ML_CDISCOUNT_INVENTORY_STATUS_ACTIVE', 'Active');
define('ML_CDISCOUNT_LABEL_SHIPPING_TRACKED', 'Shipping Tracked');
define('ML_CDISCOUNT_TEXT_MANUALLY_MATCHING_DESC', 'Trying to match the chosen items on Cdiscount by EAN and title.<br /><br />
You will receive a detailed report about all matches, where you can choose which of them are correct.<br /><br />
The processing may take some time.');
define('ML_CDISCOUNT_LABEL_TITLE', 'Cdiscount title');
define('ML_CDISCOUNT_LABEL_PRODUCT_AT_CDISCOUNT', 'Product in Cdiscount');
define('ML_CDISCOUNT_MARKETING_DESCRIPTION_HELP', 'The marketing description must describe the product. It appears in the tab "Pr&#233;sentation produit". It must not content offers data (guarantee, price, shipping, packaging ...). HTML code is allowed.');
define('ML_CDISCOUNT_VARMATCH_MP_ATTRIBUTE', '%marketplace% mandatory attribute');
define('ML_CDISCOUNT_MARKETING_DESCRIPTION_VALIDATION', 'Max. 5000 characters.');
define('ML_CDISCOUNT_DESCRIPTION_HELP', 'The product description must describe the product. It appears at the top of the product sheet under the wording. It must not content offers data. (Guarantuee, price, shipping, packaging...), html code or others codes.');
define('ML_CDISCOUNT_MAX_4_IMAGES', 'Cdiscount allows the upload of a maximum of 4 images per item.<br/><br/>In addition: For each uploaded variant, a maximum of four images are also allowed.');
define('ML_CDISCOUNT_SHIPPINGFEE', 'Fee (&#8364;)');
define('ML_CDISCOUNT_MULTI_MATCHING', 'Multi matching');
define('ML_CDISCOUNT_CURRENCY', 'EUR');
define('ML_CDISCOUNT_PRICE', 'Price');
define('ML_CDISCOUNT_CATEGORY', 'Cdiscount category');
define('ML_CDISCOUNT_SEARCH_BY_EAN', 'Search by EAN');
define('ML_CDISCOUNT_SINGLE_MATCHING', 'Single matching');
define('ML_CDISCOUNT_SHIPPINGFEE_ADDITIONAL', 'Additional fee (&#8364;)');
define('ML_CDISCOUNT_HELP_SHIPPING_STANDARD', 'Standard way of shipping. Additional shipping fee is when you allow to apply cheaper shipping fees if the customer orders several products in the same order.');
define('ML_CDISCOUNT_SHIPPINGTYPE_TRACKED', 'Shipping tracked');
define('ML_CDISCOUNT_SUBTITLE_VALIDATION', 'Subtitle max. 132 characters');
define('ML_CDISCOUNT_DESCRIPTION_VALIDATION', 'Max. 420 characters');
define('ML_CDISCOUNT_TEXT_AUTOMATIC_MATCHING_CONFIRM', 'Please note: The automated matching is processed exclusively by the EAN code. Probably items from Cdiscount are matched, containing a bad description or low resolution image. The matching process is faster than the manual matching process, but has the disadvantage of background processes. <br /><br />
RedGecko accepts no liability for properness of matched items.');
define('ML_CDISCOUNT_UNIT_ATTRIBUTES', 'Overall settings');
define('ML_CDISCOUNT_PRODUCT_DETAILS', 'Product details');
define('ML_CDISCOUNT_VARMATCH_MP_VALUE', 'Cdiscount value');
define('ML_CDISCOUNT_TITLE_VALIDATION', 'Title max. 132 characters');
define('ML_STOCK_SHOP_STOCK_CDISCOUNT', 'Stock<br /> Shop / Cdiscount');
define('ML_CDISCOUNT_ERROR_PRODUCTS_WITHDOUBLE_EAN_EXIST', 'Some products have the same EAN code.<br />
Cdiscount ordnet Produkte nach der EAN zu, daher kann ein mehrfaches Vergeben dazu f&uuml;hren, dass Lageranzahlen und Preise nicht korrekt zugewiesen werden k&ouml;nnen.<br /><br />
Bitte &auml;ndern Sie die EANs, so dass keine davon mehrfach vergeben wird.');

// ==================== Check24 ====================

define('ML_CHECK24_SHIPPING', 'Shipping');
define('ML_CHECK24_ERROR_SHIPPING_COST', 'Shipping costs cannot be empty');
define('ML_CHECK24_OPTIONAL_SHIPPING_DATA', 'Optional shipping data');
define('ML_CHECK24_DELIVERY_MODE', 'Delivery mode');
define('ML_CHECK24_SHIPPING_COST', 'Shipping costs');
define('ML_CHECK24_SHIPPING_TIME', 'Shipping time');
define('ML_CHECK24_TEXT_AFTER_UPLOAD', '<br> Items are not immediately online. Please check your inventory and error log in 30minutes.');
define('ML_CHECK24_2MEN_HANDLING', 'Delivery to the installation site');
define('ML_CHECK24_2MEN_HANDLING_INFO', 'prices are expected');
define('ML_CHECK24_INSTALLATION_SERVICE', 'Installation service');
define('ML_CHECK24_INSTALLATION_SERVICE_INFO', 'prices are expected');
define('ML_CHECK24_REMOVAL_OLD_ITEM', 'Removal of old devices');
define('ML_CHECK24_REMOVAL_OLD_ITEM_INFO', 'prices are expected');
define('ML_CHECK24_REMOVAL_PACKAGING', 'Removal of packaging');
define('ML_CHECK24_REMOVAL_PACKAGING_INFO', 'prices are expected');
define('ML_CHECK24_AVAILABLE_SERVICE_PRODUCT_IDS', 'Available additional services');
define('ML_CHECK24_LOGISTICS_PROVIDER', 'Logistics provider');
define('ML_CHECK24_CUSTOM_TARIFFS_NUMBER', 'TARIC number');
define('ML_CHECK24_RETURN_SHIPPING_COSTS', 'Return shipping costs');

// ==================== Crowdfox ====================

define('ML_CROWDFOX_DELIVERY_COST_INFO', 'Delivery costs of your offer (the most favourable) (numeric field, period or comma separated).');
define('ML_CROWDFOX_GTIN', 'GTIN');
define('ML_CROWDFOX_DELIVERY_TIME_INFO', 'Delivery time of your offer. (Max. 50 characters). Example: 1-3 working days.');
define('ML_CROWDFOX_DELIVERY_COST', 'Delivery cost (EUR)');
define('ML_CROWDFOX_ERROR_SHIPPING_COST', 'ML_CROWDFOX_ERROR_SHIPPING_COST');
define('ML_CROWDFOX_ERROR_SHIPPING_TIME', 'ML_CROWDFOX_ERROR_SHIPPING_TIME');
define('ML_CROWDFOX_ERROR_TITLE', 'ML_CROWDFOX_ERROR_TITLE');
define('ML_CROWDFOX_ERROR_DESCRIPTION', 'ML_CROWDFOX_ERROR_DESCRIPTION');
define('ML_CROWDFOX_GTIN_INFO', 'Global Trade Item number Including: EAN, ISBN, UPS and JAN. You get this number from the respective manufacturer or from your supplier. (13 digits)
This field guarantees a proper integration of your products in Crowdfox system.');
define('ML_CROWDFOX_IMAGES_INFO', 'max. 4 product images');
define('ML_CROWDFOX_SHIPPING_METHOD', 'Shipping method');
define('ML_CROWDFOX_LABEL_PRICE', 'Crowdfox Price');
define('ML_STOCK_SHOP_STOCK_CROWDFOX', 'Stock quantity<br />Shop / Crowdfox');
define('ML_CROWDFOX_LABEL_TITLE', 'Crowdfox Title');
define('ML_CROWDFOX_LABEL_ITEM_ID', 'Crowdfox Item ID');
define('ML_CROWDFOX_MAX_IMAGES_ERROR', 'ML_CROWDFOX_MAX_IMAGES_ERROR');
define('ML_CROWDFOX_IMAGES_REQUIRE_ERROR', 'ML_CROWDFOX_IMAGES_REQUIRE_ERROR');
define('ML_CROWDFOX_MPN', 'ML_CROWDFOX_MPN');
define('ML_CROWDFOX_UPLOAD_EXPLANATION', 'ML_CROWDFOX_UPLOAD_EXPLANATION');
define('ML_CROWDFOX_NO_GTIN', 'ML_CROWDFOX_NO_GTIN');
define('ML_CROWDFOX_OBLIGATION_INFO', 'ML_CROWDFOX_OBLIGATION_INFO');
define('ML_CROWDFOX_BRAND', 'ML_CROWDFOX_BRAND');
define('ML_CROWDFOX_TITLE_MAXLENGTH', 'Title up to 255 characters');
define('ML_CROWDFOX_DESCRIPTION_MAXLENGTH', 'max. 5000 characters');
define('ML_ERROR_CROWDFOX_USERNAME', 'ML_ERROR_CROWDFOX_USERNAME');
define('ML_ERROR_CROWDFOX_COMPANYNAME', 'ML_ERROR_CROWDFOX_COMPANYNAME');
define('ML_CROWDFOX_OBLIGATION_INFO_LABEL', 'ML_CROWDFOX_OBLIGATION_INFO_LABEL');
define('ML_MODULE_CROWDFOX', 'CrowdFox');
define('CROWDFOX_INVENTORY_INFO', 'CROWDFOX_INVENTORY_INFO');

// ==================== Dawanda ====================

define('ML_MODULE_DAWANDA', 'DaWanda');
define('ML_DAWANDA_CATEGORY', 'DaWanda categories');
define('ML_DAWANDA_MARKETPLACE_PRODUCT_COLORS', 'Product colors');
define('ML_DAWANDA_LABEL_ERROR', 'DaWanda reports: ');
define('ML_DAWANDA_LABEL_SHIPPINGTIME', 'Shipping');
define('ML_DAWANDA_LABEL_LANGUAGE', 'DaWanda Language');
define('ML_DAWANDA_LABEL_RETURNPOLICY', 'Return policy');
define('ML_DAWANDA_LABEL_PRODUCTTYPE', 'Product type');
define('ML_DAWANDA_UPLOAD_EXPLANATION', 'ML_DAWANDA_UPLOAD_EXPLANATION');
define('ML_DAWANDA_MARKETPLACE_PRODUCT_COLOR', 'Product color');
define('ML_DAWANDA_MARKETPLACE_PRODUCT_COLORS_NO_CHOOSE', 'No color');
define('ML_DAWANDA_PREPARE_LISTING_DURATION_RENEW_ENABLED', 'Automatic relisting each 120 days');
define('ML_DAWANDA_PREPARE_LISTING_DURATION_RENEW_DISABLED', 'No automatic relisting');
define('ML_DAWANDA_SHIPPING_SERVICE', 'Shipping profile');
define('ML_DAWANDA_NO_SHIPPING_SERVICE_AVAILABLE', 'No Shipping profiles found');

// ==================== Ebay ====================

define('ML_MODULE_EBAY', 'eBay');
define('ML_EBAY_TEXT_REQUEST_TOKEN_INFO', 'Press the button to request an authentification Token from eBay. The Token is necessary
 to use a tool like magnalister for listing and managing items on eBay. The button opens a new browser window, which shows an eBay page. Please login and follow the instructions there, to connect your shop with eBay via 
magnalister');
define('ML_EBAY_LABEL_PREPARE_STATE', 'Preparation status');
define('ML_EBAY_CONDITION_GOOD', 'used, good');
define('ML_EBAY_CONDITION_FOR_PARTS_OR_NOT_WORKING', 'for parts or not working');
define('ML_EBAY_CONDITION_ACCEPTABLE', 'used, acceptable');
define('ML_EBAY_PAYMENT_MOCC', 'MoneyTransfer');
define('ML_EBAY_TEXT_NO_MATCHED_PRODUCTS', 'No items had been prepared yet. Before you can submit items, please prepare them on the tab  \"Prepare Items\". All prepared items will be displayed here to select and to upload to eBay. <br><br>If you are missing items, that you already had prepared, you need to check, whether these items are inactive - depends on settings under the Configuration-tab.');
define('ML_EBAY_PRIVATE_LISTING_YES_NO', 'Buyers / Bidders list not public');
define('ML_EBAY_ARTNO', 'Item number');
define('ML_EBAY_PRODUCTS_ID', 'Products ID');
define('ML_EBAY_AUTOPAY', 'If activated, require immediate payment when buyer uses Buy It Now');
define('ML_EBAY_AUTOPAY_SHORT', 'AutoPay');
define('ML_EBAY_AUTOPAY_YES_NO', 'Require immediate payment when buyer uses Buy It Now');
define('ML_EBAY_BASIC_HITCOUNTER', 'simple');
define('ML_EBAY_BESTPRICE_SHORT', 'Best Price');
define('ML_EBAY_BUTTON_MATCHING_DELETE', 'Undo Matching');
define('ML_EBAY_LABEL_CREATE_SIMILAR', 'Add a similar Product to eBay Catalog');
define('ML_EBAY_BUTTON_MATCH_PREPARE_PRODUCTS', 'Save Matching and Prepare Products');
define('ML_EBAY_BUTTON_UNPREPARE', 'Undo Prepare Items');
define('ML_EBAY_BUTTON_PREPARE', 'Prepare Items');
define('ML_EBAY_BUTTON_MATCH_PREPARE_PRODUCT', 'Save Matching and Prepare Product');
define('ML_EBAY_BUTTON_RESET_DESCRIPTION', 'Reset item description');
define('ML_EBAY_BUTTON_RESET_PARTLY', 'Reset (parts of) item preparation');
define('ML_EBAY_CALCULATED', 'calculated');
define('ML_EBAY_PRICE_CALCULATED', 'Calculated price <small>(acc. to config)</small>');
define('ML_EBAY_CATEGORY', 'eBay Category');
define('ML_EBAY_CATEGORY_DESC', 'eBay category');
define('ML_EBAY_CATEGORY_PREPARED_ALL', 'This category contains only successfully prepared items');
define('ML_EBAY_PRODUCT_MATCHED_NO', 'This product has yet not been prepared');
define('ML_EBAY_CATEGORY_PREPARED_FAULTY', 'This category contains some items which could not be successfully prepared');
define('ML_EBAY_CATEGORY_PREPARED_INCOMPLETE', 'This category contains some successfully prepared items');
define('ML_EBAY_CAUSES_COSTS', 'causes extra fees');
define('ML_EBAY_PICTURE_SETTINGS', 'Image Settings');
define('ML_EBAY_CHOOSE', 'choose');
define('ML_EBAY_DELETE', 'delete');
define('ML_EBAY_CONDITION_AS_NEW', 'used, like new');
define('ML_EBAY_CONDITION_EXCELLENT_REFURBISHED', 'excellent - refurbished');
define('ML_EBAY_CONDITION_GOOD_REFURBISHED', 'good - refurbished');
define('ML_EBAY_CONDITION_SELLER_REFURBISHED', 'seller refurbished');
define('ML_EBAY_CONDITION_MANUF_REFURBISHED', 'manufacturer refurbished');
define('ML_EBAY_CONDITION_CERTIFIED_REFURBISHED', 'certified - refurbished');
define('ML_EBAY_CONDITION_NEW_OTHER', 'new, other (see details) / new without box');
define('ML_EBAY_CONDITION_NEW_WITH_DEFECTS', 'new with defects');
define('ML_EBAY_CONDITION_USED', 'used');
define('ML_EBAY_CONDITION_VERY_GOOD', 'used, very good');
define('ML_EBAY_CONDITION_VERY_GOOD_REFURBISHED', 'very good -refurbished');
define('ML_EBAY_DESCRIPTION_FROM_SHOP', 'Item description from the shop');
define('ML_EBAY_MOBILEDESCRIPTION_IF_DEFINED', 'description summary for mobile, if defined');
define('ML_EBAY_DISPATCH_ONE_DAY', '1 Day');
define('ML_EBAY_DISPATCH_TIME', 'Maximum Dispatch Time');
define('ML_EBAY_DISPATCH_ON_SAME_DAY', 'on the same day');
define('ML_EBAY_DO_NOT_USE_VARIATION_PICS', 'Don&apos;t upload variation images');
define('ML_EBAY_LABEL_PICTUREPACK_PURGE', 'Always replace images');
define('ML_EBAY_EDIT_MAIN_DESCRIPTION', 'Edit main Item description');
define('ML_EBAY_PRODUCTS_DESCRIPTION', 'Product\'s description');
define('ML_EBAY_ENTER_EPID_DIRECTLY', 'EPID Lookup');
define('ML_EBAY_LABEL_MANUAL_MATCHING', 'Manual Matching');
define('ML_EBAY_ENTIRE_LIFETIME', 'entire listing time');
define('ML_EBAY_ERROR_CREATE_TOKEN_LINK_HEADLINE', 'Token link could not be established');
define('ML_EBAY_ERROR_CREATE_TOKEN_LINK_TEXT', 'eBay-connection failed. Please reload the page.<br><br>If the error appears again, please contact magnalister support.');
define('ML_EBAY_ERROR_NO_SUITABLE_ITEMS_CHECK_LANGUAGE', 'No suitable Items found. <br /><br />
None of the Items chosen contains complete data. <br />
Please check whether the Items have names and descriptions in the language selected. If not, create descriptions or select an other language in the magnalister eBay configuration.');
define('ML_EBAY_EST_UNTIL', 'expected resolution time');
define('ML_EBAY_HINT_BUSINESS_POLICIES_PAYMENT', '<span style="color:red">Payment profile, as set in the Business Policies on eBay</span>');
define('ML_EBAY_FEATURED_DURATION', 'Featured First Duration');
define('ML_EBAY_LABEL_RESET_PREPARE_SUBTITLE', 'Reset item subtitle');
define('ML_EBAY_FREEZE_PRICE', 'Freeze price (no synchronisation)');
define('ML_EBAY_PRICE_FROZEN_TOOLTIP', 'The price has been frozen when prepared this item, and it will not change.');
define('ML_EBAY_GAMBIO_VARIATIONPICS_EXPLANATION', 'Gambio supports variation images as for version 2.1, if you set the estimation of variations to &quot;Gambio properties&quot; in magnalister&apos;s &quot;Global Configuration&quot;.<br /><br />');
define('ML_EBAY_LABEL_ATTRIBUTES_FOR', 'Variations for');
define('ML_EBAY_HIDDEN_HITCOUNTER', 'hidden');
define('ML_EBAY_BESTPRICE', 'If active, buyers can suggest other prices');
define('ML_EBAY_HINT_BUSINESS_POLICIES_SHIPPING', '<span style="color:red">Shipping profile, as set in the Business Policies on eBay</span>');
define('ML_EBAY_HINT_BUSINESS_POLICIES_RETURN', '<span style="color:red">Return Policy profile, as set in the Business Policies on eBay</span>');
define('ML_EBAY_INVENTORY_STATUS_PENDING_UPDATE', 'Item Update in Progress<br /><span class="small">magnalister processing</span>');
define('ML_EBAY_INVENTORY_STATUS_WAITING_CATALOG', 'Product is in Review on eBay');
define('ML_EBAY_ITEM_CONDITION_DESCRIPTION', 'Description of the Condition');
define('ML_EBAY_ITEM_CONDITION_DESCRIPTION_INFO', 'Additional information about the item condition. Not displayed for states like &quot;New&quot; or &quot;New with ...&quot;.');
define('ML_EBAY_GALLERY_PICTURES', 'Gallery Pictures');
define('ML_EBAY_ITEM_CONDITION_DESCRIPTORS', 'Item condition details');
define('ML_EBAY_ITEM_CONDITION_DESCRIPTORS_INFO', 'Additional information about the item condition (for some categories)');
define('ML_EBAY_LABEL_APPLIED_CATALOG', 'ePID Product<br /><span class="small">(Catalog assignment mandatory)</span><br />new ePID entry proposed');
define('ML_EBAY_LABEL_CATALOG_VARIATIONS', 'ePID Product with Variations<br /><span class="small">(catalog matching required)</span>');
define('ML_EBAY_LABEL_BUSINESS_POLICIES_SHIPPING', 'Business Policies: Shipping Profile');
define('ML_EBAY_NOTE_DISABLED_BC_OF_BUSINESSPOLICIES_PAYMENT', '<b>Note</b>:<br />This field is not editable, because you use eBay Business Policies. Please choose the payment profile in the selection field above.');
define('ML_EBAY_LABEL_CHANGE_SITE', 'Change eBay Site');
define('ML_EBAY_TEXT_CHANGE_SITE', 'You have choosed a new eBay Site. This influences some other settings, e.g. Payment and Shipping options, which depend on the eBay Site. Do you want to submit the change?');
define('ML_EBAY_LABEL_CREATE_PRODUCT', 'Add a <b>new Product</b> to eBay Catalog');
define('ML_EBAY_DONT_MATCH_DONT_PREPARE', 'Don&apos;t match and don&apos;t prepare');
define('ML_EBAY_LABEL_EBAYERROR', 'eBay Error %s');
define('ML_EBAY_LABEL_PREPARED_SUCCESS', 'Products have been prepared successfully and can be uploaded.');
define('ML_EBAY_LABEL_GALLERY_FEATURED', 'Featured First');
define('ML_EBAY_LABEL_RESET_PREPARE_TITLE', 'Reset item title');
define('ML_EBAY_LABEL_LINK_OPENS_NEW_WINDOW', '(opens a new window)');
define('ML_EBAY_TEXT_REMATCH', 'Chosen items have been matched already. To match them again, you must check the checkbox option &quot;'.ML_LABEL_ALL.'&quot; next to &quot;'.ML_EBAY_LABEL_MANUAL_MATCHING.'&quot;.');
define('ML_EBAY_LABEL_LISTINGDURATION_DAYS_120', '120 days');
define('ML_EBAY_LABEL_LISTINGDURATION_GTC', 'unlimited');
define('ML_EBAY_LABEL_LISTINGDURATION_DAYS_14', '14 days');
define('ML_EBAY_LABEL_LISTINGDURATION_DAYS_28', '28 days');
define('ML_EBAY_LABEL_LISTINGDURATION_DAYS_3', '3 days');
define('ML_EBAY_LABEL_LISTINGDURATION_DAYS_5', '5 days');
define('ML_EBAY_LABEL_LISTINGDURATION_DAYS_30', '30 days');
define('ML_EBAY_LABEL_LISTINGDURATION_DAYS_60', '60 days');
define('ML_EBAY_LABEL_LISTINGDURATION_DAYS_7', '7 days');
define('ML_EBAY_LABEL_LISTINGDURATION_DAYS_10', '10 days');
define('ML_EBAY_LABEL_MPN', 'Manufacturer&apos;s Part Number');
define('ML_EBAY_LABEL_PRODUCT_AT_EBAY', 'Product on eBay');
define('ML_EBAY_LABEL_NO_INTL_SHIPPING', 'No international shipping');
define('ML_EBAY_LABEL_BUSINESS_POLICIES_PAYMENT', 'Business Policies: Payment Profile');
define('ML_EBAY_LABEL_ONLY_NOT_PREPARED', 'Only unprepared Items');
define('ML_EBAY_CATEGORY_PREPARED_NONE', 'No prepared Items in this category');
define('ML_EBAY_LABEL_PREPARE', 'Prepare Selected');
define('ML_EBAY_LABEL_PREPARED', 'Prepared');
define('ML_EBAY_LABEL_PREPARED_CATALOG', 'ePID Product<br /><span class="small">(catalog matching required)</span>');
define('ML_EBAY_LABEL_PREPARED_NO_CATALOG', 'Own Data<br /><span class="small">(catalog matching not required)</span>');
define('ML_EBAY_LABEL_PREPARED_SUCCESS_MULTI', 'Products have been prepared successfully and can be uploaded.');
define('ML_EBAY_LABEL_PREPARE_SAVE_PROGRESS', '%1$s of %2$s products saved. Please wait, this continues automatically &hellip;');
define('ML_EBAY_LABEL_USE_SHOP_TITLE', 'Use product title from web shop');
define('ML_EBAY_LABEL_USE_SHOP_DESCRIPTION', 'Use product description from web shop');
define('ML_EBAY_INFO_USE_SHOP_TITLE_DESCRIPTION', 'Title and description are built from the shop data and the eBay templates (configuration) at upload time. They are then not stored in the preparation.');
define('ML_EBAY_LABEL_ADDITEM_COSTS', 'The Items have been prepared successfully. The estimated listing fee for the prepared Items is %01.2f Euro.');
define('ML_EBAY_LABEL_PRODUCT_APPLIED', 'ePID product, self proposed');
define('ML_EBAY_LABEL_PRODUCT_AUTO_APPLIED', 'ePID product, proposed automatically');
define('ML_EBAY_LABEL_PRODUCT_AUTO_MATCHED', 'Matched automatically');
define('ML_EBAY_LABEL_PRODUCT_MANUAL_MATCHED', 'Matched manually');
define('ML_EBAY_LABEL_PRODUCT_REJECTED', 'Rejected by eBay');
define('ML_EBAY_VAT', 'VAT Rate');
define('ML_EBAY_LABEL_PRODUCT_SUBMITTED', 'eBay Catalog Proposal');
define('ML_EBAY_LABEL_PRODUCT_IN_REVIEW', 'In review on eBay');
define('ML_EBAY_LABEL_PROD_INFOS', 'Activate product info');
define('ML_EBAY_TEXT_SET_PROD_INFOS', 'Pre-filled eBay product information can be shown only if EAN is submitted. Activate EAN?');
define('ML_EBAY_LABEL_RESET_PREPARE_DESCRIPTION', 'Reset item description');
define('ML_TEXT_WARNING_EBAY_GALLERY_FEATURED_COSTS', '<b>Featured First</b> is a <span style="color:red;">chargeable</span> function, available only for Top Sellers on the German eBay Site. Please <span style="color:red;">ensure that you have the rights to use this function</span> before you activate it. Advantages:<ul><li>Your Item get a better position within the search, so that it has a greater chance to appear on the first page.</li><li>There is a Top Offer area on each search page, which displays randomly chosen &quot;Featured First&quot; Items.</li><li>All the Gallery Plus features are included (a pop-up window with a bigger view of the item, when the customer points with the mouse on the item within the search result list)</li></ul>');
define('ML_EBAY_LABEL_RESET_PREPARE_EPID', 'Reset Matching');
define('ML_EBAY_LABEL_UNPREPARE', 'Undo complete preparation');
define('ML_EBAY_LABEL_RESET_PREPARE_PICTURES', 'Reset image selection');
define('ML_EBAY_LABEL_RESET_PREPARE_STRIKEPRICES', 'Reset strike prices');
define('ML_EBAY_LABEL_TITLE', 'eBay Title');
define('ML_EBAY_LABEL_GTIN', 'Bar Code (UPC, EAN or ISBN)');
define('ML_EBAY_LABEL_USE_SUBTITLE_YES_NO', 'Submit a subtitle');
define('ML_EBAY_LABEL_USE_GALLERY_YES_NO', 'Submit a gallery picture');
define('ML_EBAY_LISTINGTYPE_FIXEDPRICEITEM', 'Fixed price');
define('ML_EBAY_LISTINGTYPE_STORESFIXEDPRICE', 'Fixed price (eBay Store)');
define('ML_EBAY_MAIN_GALLERY_PICTURE_CAUSES_COSTS', 'Gallery picture (causes an extra fee)');
define('ML_EBAY_DESCRIPTION', 'Description');
define('ML_EBAY_MAIN_PICTURE_COMPLETE_URL', 'Main picture (complete URL)');
define('ML_EBAY_MAIN_PICTURE_COMPLETE_URL_PP_FOR_MORE', 'Main picture (complete URL)<br />Use our <b>Picture Pack</b> to upload multiple pictures');
define('ML_EBAY_MOBILE_DESCRIPTION', 'Short description for mobile devices');
define('ML_EBAY_EDIT_MOBILE_DESCRIPTION', 'Edit short description for mobile devices');
define('ML_EBAY_MORE_PICS', 'second picture. You can add #PICTURE3#, #PICTURE4# and so on, as much as you have in the shop. Everything will be replaced.');
define('ML_EBAY_AUCTION_SETTINGS', 'Listing Settings');
define('ML_EBAY_NEW_ERRORS_OCCURED_CHECK_ERRORLOG', 'eBay has returned error messages in the last 5 minutes. Please check the Error Log');
define('ML_EBAY_N_PENDING_UPDATES_ESTIMATED_TIME_M', '%s items are being synchronized currently. Remaining time: approx. %s minutes.');
define('ML_EBAY_NEW_SEARCH_QUERY', 'New Search');
define('ML_EBAY_NOTE_DISABLED_BC_OF_BUSINESSPOLICIES_SHIPPING', '<b>Note</b>:<br />This field is not editable, because you use eBay Business Policies. Please choose the shipping profile in the selection field above.');
define('ML_EBAY_NOTE_DISABLED_BC_OF_BUSINESSPOLICIES_RETURN', '<b>Note</b>:<br />This field is not editable, because you use eBay Business Policies. Please choose the return policies profile in the selection field above.');
define('ML_EBAY_NOTE_MOBILE_DESC_CONSTRAINTS', '<span style="color:red">Notes</span>:<ul><li>No HTML allowed, except line breaks and lists. The description must not be longer than 800 characters, a line break counts as 50 characters.</li><li>The short description for mobile will be inserted into the main description. Please set the placeholder #MOBILEDESCRIPTION# at the place where you want to have it.</li></ul>');
define('ML_EBAY_POPUP_MOBILEDESC', 'The mobile description summary is shown also within the main description. With the placeholder #MOBILEDESCRIPTION# you can specify, at which place it will be shown.<br/><br/>Please don&apos;t use the same placeholders in the main description and the mobile description. Otherwise we filter out these placeholders from the main description, to omit double content.');
define('ML_EBAY_NOTE_PRODUCT_MATCHED', '<div class="successBox"><b class="error">Note</b>: For this Category, an ePID (eBay Product ID) is mandatory. The ePID has been already assigned.</div>');
define('ML_EBAY_PRICE_FOR_EBAY_LONG', 'Price on eBay');
define('ML_EBAY_NOTE_PRODUCT_REQUIRED_SHORT', '<b>Note</b>: This category requires an eBay product ID. Refer to info icon for details.');
define('ML_EBAY_NOTE_PRODUCT_REQUIRED', 'For this Category, eBay requires that on eBay existing products are matched via an ePID.<ul><li>magnalister automatically takes care of the matching process via UPC/EAN</li><li>If a corresponding offer and ePID cannot be found yet in the eBay catalog, the product will automatically be requested as a new product on eBay. After this process, check the status inside the &quot;inventory&quot; tab as well as in the error log.</li></ul>');
define('ML_EBAY_NOTE_VARIATIONS_ENABLED', '<div class="successBox"><b>Note</b>: For this eBay category, variations are used, if desired (configuration setting) and available.</div>');
define('ML_EBAY_NOTE_VARIATIONS_DISABLED', '<div class="errorBox"><b class="error">Note</b>: For this category, eBay does not allow variations. Just de main item will be transferred.</div>');
define('ML_EBAY_NOTE_VARIATIONS_OFF_IN_CONFIG', '<div class="noticeBox"><b>Note</b>: &quot;Transfer variations&quot; is switched off in the eBay configuration. The variations of this item will therefore not be transferred to eBay, only the main item will be uploaded. Matched variation attributes (e.g. size) will then be missing from the listing.</div>');
define('ML_EBAY_NO_CONDITIONS_APPLICABLE_FOR_CAT', 'This category does not allow to specify an Item condition');
define('ML_EBAY_LABEL_PREPARE_KIND', 'Preparation mode');
define('ML_EBAY_NO_HITCOUNTER', 'none');
define('ML_EBAY_PRIVATE_LISTING', 'If active, others can\'t see the buyers or bidders list');
define('ML_EBAY_N_PENDING_UPDATES_TITLE_ITEMS', 'Price and Stock Synchronization ');
define('ML_EBAY_N_PENDING_UPDATES_TITLE_PRODUCTDETAILUPDATES', 'eBay Product Details: ');
define('ML_EBAY_ORDER_PAID', "Payment on eBay received\n(via magnalister)");
define('ML_EBAY_ORDER_PAID_PUI', "magnalister processing:\nPayment received on eBay\n(PayPal Payment Upon Invoice)");
define('ML_EBAY_PAYMENT_CASH', 'CashOnPickup');
define('ML_EBAY_PAYMENT_COD', 'CashOnDemand');
define('ML_EBAY_PAYMENT_AMEX', 'AmericanExpress');
define('ML_EBAY_PAYMENT_ELV', 'DirectDebit');
define('ML_EBAY_PAYMENT_INVOICE', 'PaymentUponInvoice(eBay)');
define('ML_EBAY_PAYMENT_VISA', 'Visa');
define('ML_EBAY_PAYMENT_CC', 'CreditCard');
define('ML_EBAY_PICTURE', 'eBay Picture');
define('ML_EBAY_MAIN_PICTURES', 'Pictures');
define('ML_EBAY_PLACEHOLDERS', 'Placeholders available');
define('ML_EBAY_ITEM_NAME_TITLE', 'Title (name of the item)');
define('ML_EBAY_PLUS', 'only available if this feature is activated on eBay');
define('ML_EBAY_PLUS_ORDER', 'This is an <span style="color:green;">Bay Plus</span> order.');
define('ML_EBAY_PLUS_ORDER_WRONG_SHIPPING', 'The chosen Shipping Service is not eligible for eBay Plus.');
define('ML_EBAY_START_TIME_SHORT', 'Start Time<br/>(if prefilled)');
define('ML_EBAY_PLUS_SHORT', 'eBay Plus');
define('ML_EBAY_PLUS_YES_NO', 'set &apos;eBay Plus&apos; for this Item');
define('ML_EBAY_PP_TRANSACTION_ID', 'PayPal Transaction ID');
define('ML_EBAY_ORDER_DETAIL_INFORMATION_TO_EBAY_SELLER_HUB', 'ML_EBAY_ORDER_DETAIL_INFORMATION_TO_EBAY_SELLER_HUB');
define('ML_EBAY_PRICE', 'Price');
define('ML_EBAY_PRICE_FOR_EBAY_SHORT', 'Price for eBay');
define('ML_EBAY_PRICE_CALCULATED_TOOLTIP', 'The price is calculated as specified in the configuration.');
define('ML_EBAY_BUYITNOW_PRICE', 'BuyItNow Price');
define('ML_EBAY_PRICE_PER_VPE', 'Price per packaging unit');
define('ML_EBAY_SHORTDESCRIPTION_FROM_SHOP', 'Short description from the shop');
define('ML_EBAY_PRIMARY_CATEGORY', 'primary category');
define('ML_EBAY_SECONDARY_CATEGORY', 'secondary category');
define('ML_EBAY_PRODUCT_DETAILS', 'Product details');
define('ML_EBAY_MAX_80_CHARS', 'Product\'s name, max. 80 characters<br />possible Placeholders:<br />#BASEPRICE# - Price per unit<br />Please consider the <span style="color:red;">Info text in the Configuration</span> (on Template Product name) for Baseprice details.');
define('ML_EBAY_PRODUCT_PREPARED_FAULTY', 'This product could not be successfully prepared');
define('ML_EBAY_PRODUCT_PREPARED_FAULTY_BUT_MP', 'This product has not yet been prepared, but it exists on the marketplace.');
define('ML_EBAY_PRODUCT_PREPARED_OK', 'This product has been succesfully prepared.');
define('ML_EBAY_PUI_MSG_TO_BUYER', "eBay Payment Upon Invoice, ebay&apos;s message for the Customewr:\n");
define('ML_LABEL_EBAY_SALES_RECORD_NUMBER', 'Sales record number');
define('ML_EBAY_RETRO_HITCOUNTER', 'retro-style');
define('ML_EBAY_BESTPRICE_YES_NO', 'Activate \'Best Price\' (only for items without variations)');
define('ML_EBAY_SEARCH_NO_RESULT', 'The search request to eBay Catalog gave no result');
define('ML_EBAY_NOTE_NOT_MATCHED_VARIATIONS', 'Variants are transmitted to eBay even if you choose &quot;don&apos;t match.&quot; Please note the following differences:<br /><br /><ol><li>An UPC/EAN code is stored in the product variant in your online shop.<br /><br />In this case, magnalister tries to match an appropriate product from the eBay catalog via UPC/EAN. If this process is successful, the variant is linked with an ePID and will be published on eBay.<br /><br />If no product from the catalog can definitely be matched via EAN, magnalister automatically requests the variant to be included in the eBay catalog. Once eBay approves the variant, it is automatically published on the marketplace.<br /><br /></li><li>No UPC/EAN code stored in the product variant<br /><br />In this case, product matching with the eBay catalog was not possible and eBay gives you an error message. You will find these messages in the &quot;Inventory&quot; tab under &quot;Error Log.&quot;</li></ol>');
define('ML_EBAY_SHIPPING_DOMESTIC', 'Domestic Shipping');
define('ML_EBAY_SHIPPING_DOMESTIC_DESC', 'Domestic shipping services offered');
define('ML_EBAY_SHIPPING_INTL_OPTIONAL', 'International Shipping (optional)');
define('ML_EBAY_SHIPPING_INTL_DESC', 'International shipping services offered');
define('ML_EBAY_SHIPPING_PROFILE', 'Shipping Profile');
define('ML_EBAY_SHIPPING_DISCOUNT', 'Promotional Shipping Discount');
define('ML_EBAY_SITE', 'eBay Site (e.g. USA or UK) on which you list');
define('ML_EBAY_PRIVATE_LISTING_SHORT', 'Private Listing');
define('ML_EBAY_SITE_MOTORS', 'eBay Motors');
define('ML_EBAY_START_TIME', 'Normally, an eBay Item gets online when submitted. But you can also set a later starting time (causes extra costs).');
define('ML_EBAY_ONLY_B2B_CATS', '<b>Note</b>: You have set in the configuration, that you want to sell only to business customers. Therefore, only categories which allow this are displayed.');
define('ML_EBAY_STORE_CATEGORY', 'eBay store category');
define('ML_EBAY_SECONDARY_STORE_CATEGORY', 'secondary eBay store category');
define('ML_EBAY_STRIKE_PRICES', 'Strike Prices');
define('ML_EBAY_ERROR_CHINESE_PRICE_CONSTANT_MIN', 'The pre-defined start price must be at least 1. eBay does not accept lower start prices. 1.00 has been saved.');
define('ML_EBAY_STRIKEPRICE_CALCULATED', 'Calculated strike price <small>(as configured)</small>');
define('ML_EBAY_SUBMIT_ADD_TEXT_ASYNC_EXPLANATION', '<b>Note about processing time and activation:</b><br /><br />Processing takes several seconds per item.<br /><br />eBay needs 5-10 seconds to process each item. If using the image package, add the same time per image.<br /><br />The data are uploaded to our servers, and then from there to eBay.<br /><br />You can always check the processing status via the inventory tab. Possible error reports after processing will be shown in the &quot;error log&quot; tab.');
define('ML_EBAY_ERROR_VARMATCH_FAILED', 'None of the Variations could be matched correctly. Please check the entries for eBay attributes (variations)');
define('ML_EBAY_SUBMIT_ADD_TEXT_ZERO_STOCK_ITEMS_REMOVED', 'Items with 0 stock have been omitted');
define('ML_EBAY_SUBMIT_ADD_TEXT_ZERO_STOCK_ITEMS_ONLY_UPDATED', 'New Items with 0 stock won&apos;t be uploaded (but updates of existing Items do work)');
define('ML_EBAY_SUBTITLE', 'Subtitle');
define('ML_EBAY_SUBTITLE_MAX_55_CHARS', 'Subtitle, up to 55 characters');
define('ML_EBAY_TEXT_REQUEST_TOKEN', 'Apply the eBay Token');
define('ML_ERROR_EBAY_WRONG_TOKEN', 'eBay-access failed: The eBay-Token is invaild or missing.');
define('ML_EBAY_TEXT_TOKEN_EXPIRES_AT', 'Token is vaild until %s ');
define('ML_EBAY_BUTTON_TOKEN_NEW', 'Apply / Change Token');
define('ML_EBAY_TEXT_TOKEN_LINK_1', 'ML_EBAY_TEXT_TOKEN_LINK_1');
define('ML_EBAY_TEXT_TOKEN_LINK_2', 'Get the Token from eBay');
define('ML_EBAY_TEXT_TOKEN_NOT_AVAILABLE_YET', 'No Token stored, or Token could not be saved. Please apply for a new eBay-Token.');
define('ML_EBAY_TEXT_TOKEN_INVALID', 'eBay-Token expired or invalid. Please apply for a new eBay-Token.');
define('ML_EBAY_USE_STRIKE_PRICES', 'Use Strike Through Prices');
define('ML_EBAY_PRICE_FOR_EBAY', 'The price which the item will have on eBay');
define('ML_EBAY_VARIATION_PICTURE', 'Variation Images');
define('ML_EBAY_VAT_HINT', 'VAT rate in % for this Item');
define('ML_EBAY_INVENTORY_STATUS_PENDING_UPLOAD', 'Item Upload in Progress<br /><span class="small">magnalister processing</span>');
define('ML_EBAY_WEIGHT_FROM_SHOP', 'Product weight');
define('ML_EBAY_FIRST_PIC', 'first picture');
define('ML_EBAY_YOUR_CHINESE_PRICE', 'Your start price');
define('ML_EBAY_YOUR_FIXED_PRICE', 'Your eBay price');
define('ML_EBAY_YOUR_PRICE_IF_OTHER', 'Your eBay price<br />(if other)');
define('ML_EBAY_FREEZE_PRICE_TOOLTIP', 'Blue = freeze price (so that it won\'t be changed when you change the shop\'s price)');
define('ML_LABEL_EBAY_DELETION_REASON', 'Deletion reason');
define('ML_LABEL_EBAY_ENDTIME', 'Ended on');
define('ML_EBAY_CONDITION_NEW', 'new / new with box');
define('ML_LABEL_EBAY_ITEM_ID', 'eBay ItemID');
define('ML_LABEL_EBAY_EPID', 'eBay Product ID');
define('ML_LABEL_EBAY_LISTINGTIME', 'Listing time from-till');
define('ML_LABEL_EBAY_STARTTIME', 'Listed on');
define('ML_LABEL_EBAY_PRIMARY_CATEGORY', 'Main Category');
define('ML_LABEL_EBAY_SECONDARY_CATEGORY', 'Secondary Category');
define('ML_LABEL_EBAY_STORE_CATEGORY', 'eBay Store Category');
define('ML_EBAY_PRODUCTDETAIL_PREFILLED', 'These data come from the shop database (individually for each product). To change the data, please edit the product in your shop.');
define('ML_LABEL_EBAY_TITLE', 'eBay Title');
define('ML_PRICE_SHOP_PRICE_EBAY', 'Price in shop / on eBay');
define('ML_LABEL_SYNC_EBAY_LISTING_DETAILS', 'Synchronize eBay Mandatory Product Details');
define('ML_MESSAGE_BEFORE_SYNC_EBAY_DETAILS_TITLE', 'EAN- und MPN Synchronization');
define('ML_MESSAGE_BEFORE_SYNC_EBAY_DETAILS_TEXT', 'All available UPC/EANs and MPNs are now transmitted from the webshop to the marketplaces. The process initiates a protocol window and takes normally 30-120 minutes.');
define('ML_STOCK_SHOP_STOCK_EBAY', 'Stock in shop / on eBay');
define('ML_TITLE_EBAY_IMPORT_ONLY_PAID_ORDERS', 'Please note');
define('ML_TEXT_WARNING_EBAY_IMPORT_ONLY_PAID_ORDERS', 'By activating this function, orders from eBay are only being imported, when they are marked on eBay as &quot;Paid&quot;. In case of PayPal orders, this happens automatically. In case of money transfer, the order must be set on eBay as &quot;Paid&quot; accordingly.<ul> <li>Benefit: The imported order is not changeable any more, since it is completed. Data like shipping address and shipping costs are being submitted from 1:1 as ordered. Surveillance of changes and updating in the online store is not necessary anymore.</li> <li>Disadvantage: It happens sometimes, that a customer pays hours or even days after purchase. In these cases, the order reaches your Shop very late.</li> </ul><br />Effects for the processing within the magnalister plugin:<ul> <li>We don&apos;t combine eBay orders within the plugin anymore.</li> <li>We don&apos;t update the orders (sums, addresses, statuses), once imported. Please set the "Open Order Status in Shop" (the status orders get when imported) to Paid.</li> <li>The synchronisation of shipping status works like before.</li></ul><br/><b>Note</b>: It can happen that just in the moment when you activate the function, one or more combined orders are already partly imported. We cannot avoid that these orders arrive in 2 parts (you would have to correct it manually).<br/><br/>&nbsp;Activate?');
define('ML_EBAY_DURATION_SHORT', 'Duration');
define('ML_EBAY_LABEL_SHIPPING_COSTS', 'Shipping costs');
define('ML_EBAY_PAYMENT_METHODS', 'Payment Methods');
define('ML_EBAY_LISTING_TYPE', 'Selling Format');
define('ML_EBAY_LISTINGTYPE_CHINESE', 'Chinese auction');
define('ML_EBAY_LABEL_PICTUREPACK_PURGE_TEXT', 'Replace images, even if the URL doesn&apos;t change');
define('ML_EBAY_ENABLE_GALLERY_PICTURES', 'Enable gallery pictures (&quot;Plus&quot; can <span style="color:red;">cause fees</span> on eBay in some categories)');
define('ML_EBAY_LABEL_EBAY_PRICE', 'eBay Price');
define('ML_EBAY_LABEL_PICTUREPACK_PURGE_RIGHTTEXT', 'If you switch this off, existing Pictures will be used, which can speed up the upload process.');
define('ML_EBAY_LABEL_EACH_ONE_MORE', 'each additional item');
define('ML_EBAY_LABEL_SELECT_CATEGORY', 'Category');
define('ML_EBAY_ITEM_CONDITION', 'Item\'s Condition');
define('ML_EBAY_BUYITNOW', '"BuyItNow" Price');
define('ML_EBAY_DURATION', 'Duration of Auction');
define('ML_EBAY_PAYMENT_METHODS_OFFERED', 'Payment methods offered');
define('ML_EBAY_ITEM_CONDITION_INFO', 'Item\'s condition (needed for the most eBay categories)');
define('ML_EBAY_PICTUREPACK_PROPERTY', 'Variation Dimension for Images');
define('ML_TITLE_EBAY_WARNING_GALLERY_PLUS_COST', 'Please note');
define('ML_EBAY_LABEL_PRODUCT_MATCHING', 'Product Matching');
define('ML_EBAY_LABEL_PREPARED_NO_MATCH', 'Own Product Data');
define('ML_EBAY_LABEL_LISTINGDURATION_DAYS_1', '1 day');
define('ML_TEXT_WARNING_EBAY_GALLERY_PLUS_COSTS', 'Gallery Plus means a  pop-up window with a bigger view of the item, when the customer points with the mouse on the item within the search result list. Please note that the image size must be <b>at least 800x800 px</b>.<br /><br />The usage of <b>Gallery Plus</b> can <span style="color:red">cause extra fees</span> in some eBay categories. See <a href="http://pages.ebay.com/help/sell/gallery-upgrade.html" target="_blank">eBay help page</a> for details.<br /><br />RedGecko GmbH is not responsible for any costs caused.<br /><br />Please confirm with &apos;yes&apos; if you want to proceed, or cancel with &apos;no&apos;.');
define('ML_TITLE_EBAY_WARNING_STRIKE_PRICE_REQUIREMENTS', 'Activating Strike Prices');
define('ML_TEXT_EBAY_WARNING_STRIKE_PRICE_REQUIREMENTS', '<b>Please note</b>: Strike prices are only available on eBay for merchants with <b>premium</b> or <b>platinum</b> stores (for more details on the different eBay store options, see the eBay help pages).<br /><br />If you do not use an eBay plan that includes eBay strike prices and you still try to upload strike price items, <b>eBay will reject these items with an error message</b>.');
define('ML_EBAY_BUYER_USERNAME',  'Buyer&apos;s eBay Username');
define('ML_EBAY_SELLER_USERNAME', 'Our eBay Username         ');

// ==================== Etsy ====================

define('ML_MODULE_ETSY', 'Etsy');
define('ML_ETSY_ISSUPLY_NO', 'A finished product');
define('ML_ETSY_ISSUPLY_YES', 'A supply or tool to make things');
define('ML_ETSY_LABEL_TITLE', 'Etsy Title');
define('ML_TITLE_ETSY_WARNING_ZERO_STOCK_COST', 'Automatic Synchronization incl. Zero-Stock (recommended)');
define('ML_ETSY_MAX_PICTURES', 'Maximum 10 images');
define('ML_ETSY_WHO_MADE', 'Who did it?');
define('ML_ETSY_SHIPPING_TEMPLATE', 'Shipping template');
define('ML_ETSY_RETURN_POLICY', 'Etsy Return Policy');
define('ML_ETSY_PRICE_SHOP_ETSY', 'Price Shop / Etsy');
define('ML_ETSY_STOCK_FOR_ETSY', 'Quantity for Etsy');
define('ML_ETSY_LISTING_ID', 'Etsy Listing Id');
define('ML_ETSY_STOCK_SHOP_ETSY', 'Quantity Shop / Etsy');
define('ML_ETSY_PRICE_FOR_ETSY', 'Price for Etsy');
define('ML_ETSY_WHEN_MADE_1700S', '1700s');
define('ML_ETSY_WHEN_MADE_2002_2009', '2002-2009');
define('ML_ETSY_WHEN_MADE_1800S', '1800s');
define('ML_ETSY_WHEN_MADE_1900S', '1900s');
define('ML_ETSY_WHEN_MADE_1910S', '1910s');
define('ML_ETSY_WHEN_MADE_1920S', '1920s');
define('ML_ETSY_WHEN_MADE_1930S', '1930s');
define('ML_ETSY_WHEN_MADE_1940S', '1940s');
define('ML_ETSY_WHEN_MADE_1950S', '1950s');
define('ML_ETSY_WHEN_MADE_1960S', '1960s');
define('ML_ETSY_WHEN_MADE_1970S', '1970s');
define('ML_ETSY_WHEN_MADE_1980S', '1980s');
define('ML_ETSY_WHEN_MADE_1990S', '1990s');
define('ML_ETSY_WHEN_MADE_BEFORE_2004', 'Before 2004');
define('ML_ETSY_WHEN_MADE_2000_2003', '2000-2003');
define('ML_ETSY_WHEN_MADE_2004_2009', '2004-2009');
define('ML_ETSY_WHEN_MADE_2000_2009', '2000-2009');
define('ML_ETSY_WHEN_MADE_2010_2018', '2010-2018');
define('ML_ETSY_WHEN_MADE_2010_2019', '2010-2019');
define('ML_ETSY_WHEN_MADE_2020_2023', '2020-2023');
define('ML_ETSY_WHEN_MADE_BEFORE_1700', 'Before 1700');
define('ML_ETSY_WHEN_MADE_BEFORE_2002', 'Before 2002');
define('ML_ETSY_WHEN_MADE_MADE_TO_ORDER', 'Made to order');
define('ML_ETSY_ISSUPLY', 'What is it?');
define('ML_ETSY_WHO_MADE_I_DID', 'I did');
define('ML_ETSY_WHO_MADE_COLLECTIVE', 'A member of my shop');
define('ML_ETSY_WHO_MADE_SOMEONE_ELSE', 'Another company or person');
define('ML_ETSY_WHEN_MADE', 'When did you make it?');
define('ML_ETSY_WHEN_MADE_1999_1999', '1999-1999');
define('ML_ETSY_WHEN_MADE_1990_1998', '1990-1998');
define('ML_ETSY_WHEN_MADE_BEFORE_1999', 'Before 1999');
define('ML_ETSY_WHEN_MADE_BEFORE_2000', 'Before 2000');
define('ML_TEXT_ETSY_WARNING_ZERO_STOCK_COST', 'This option causes you offers to reactivate as soon as the Quantity in your Shop is > 0. If the quantity goes to 0, offers are deactivated. Please note that reactivation of offers is subject to fee on Etsy ');
define('ML_TITLE_ETSY_WARNING_USE_DUMMY_DATA', 'Use Dummy Addresses');
define('ML_TEXT_ETSY_WARNING_USE_DUMMY_DATA', 'Etsy doesn\'t provide buyer addresses to new merchants (after February 2024) via API. If you activate this checkbox, we will use placeholder data, so that the order can be imported to your shop.<br /><br /><strong>WARNING:</strong> If you use this function, set the status of imported Etsy orders so that no automatic processing happens until you correct the address manually.');
define('ML_ETSY_PROCESSING_PROFILE', 'Etsy Processing Profiles');
define('ML_ETSY_PROCESSING_PROFILE_HELP', '
A Processing Profile defines how and when your order and its product will be prepared and shipped to the customer. In Etsy this includes options like:
<ul>
    <li>"<strong>Ready to Ship</strong>" - the product is already made and can be shipped immediately</li>
    <li>"<strong>Made to Order</strong>" - the product is created after purchase</li>
</ul>
<strong>Creating Processing Profiles:</strong><br>
New Processing Profiles must be created directly on Etsy:<br>
→ <a href="https://www.etsy.com/your/shops/me/tools/shipping-profiles" target="_blank">https://www.etsy.com/your/shops/me/tools/shipping-profiles</a><br>
or in the Etsy portal under <strong>Settings → Shipping Settings</strong>.<br>
After creating them on Etsy, wait a few minutes and refresh this page (F5) so the profiles appear here.<br><br>
The Processing Profile helps buyers understand the expected shipping time for each product.
');
define('ML_ETSY_READINESS_STATE_READY_TO_SHIP', 'Ready To Ship');
define('ML_ETSY_READINESS_STATE_MADE_TO_ORDER', 'Made To Order');
define('ML_ETSY_EMPTY_LIST_PROCESSING_PROFILES', 'Please create a processing profile first in your Etsy account');

/* Etsy Processing Profile Notice */
define('ML_ETSY_PROCESSING_PROFILE_NOTICE_HTML', '
<h3>Important Notice After Update: Processing Profiles Required</h3>
<p><strong>Why is this step necessary?</strong></p>
<p>Etsy now requires processing profiles for all items. These profiles contain important information such as:</p>
<ul>
    <li>Are your items made to order or ready to ship? This information helps buyers estimate how quickly they can expect shipping.</li>
    <li>Minimum and maximum processing time</li>
</ul>
<p><strong>What do you need to do now?</strong></p>
<ol>
    <li>Create processing profiles directly in Etsy:<br>
        &rarr; <a href="https://www.etsy.com/your/shops/me/tools/shipping-profiles" target="_blank">https://www.etsy.com/your/shops/me/tools/shipping-profiles</a><br>
        or in the Etsy portal under <strong>Settings &rarr; Shipping settings</strong></li>
    <li>Wait a few minutes for the profiles to synchronize</li>
    <li>Refresh the magnalister page (F5)</li>
    <li>Go to <strong>Configuration &rarr; Product Preparation &rarr; Processing Profiles</strong> and select your default profile</li>
    <li>Then you can prepare and upload your items again</li>
</ol>
<p><strong>Status of your items:</strong> All existing items have been marked as "Preparation required again" and must be prepared again after configuring the processing profile before they can be uploaded.</p>
<p><em>You can hide this message by clicking the Close button.</em></p>
');

// ==================== Fyndiq ====================

define('ML_FYNDIQ_CURRENCY', 'ML_FYNDIQ_CURRENCY');
define('ML_FYNDIQ_TITLE_MAXLENGTH', 'ML_FYNDIQ_TITLE_MAXLENGTH');
define('ML_FYNDIQ_DESCRIPTION', 'ML_FYNDIQ_DESCRIPTION');
define('ML_FYNDIQ_ERROR_CATEGORY_ATTRIBUTE', 'ML_FYNDIQ_ERROR_CATEGORY_ATTRIBUTE');
define('ML_FYNDIQ_ERROR_DESCRIPTION', 'Please specify an item description');
define('ML_FYNDIQ_ERROR_TITLE', 'Please specify a title');
define('ML_FYNDIQ_ERROR_SHIPPING_COST', 'ML_FYNDIQ_ERROR_SHIPPING_COST');
define('ML_FYNDIQ_INVENTORY_REJECT_MESSAGE', 'ML_FYNDIQ_INVENTORY_REJECT_MESSAGE');
define('ML_FYNDIQ_PRE_UPLOAD_POPUP', 'ML_FYNDIQ_PRE_UPLOAD_POPUP');
define('ML_FYNDIQ_ITEM_NAME_TITLE', 'ML_FYNDIQ_ITEM_NAME_TITLE');
define('ML_FYNDIQ_LABEL_ATTRIBUTES', 'ML_FYNDIQ_LABEL_ATTRIBUTES');
define('ML_FYNDIQ_LABEL_FYNDIQ_PRICE', 'ML_FYNDIQ_LABEL_FYNDIQ_PRICE');
define('ML_FYNDIQ_MARKETPLACE_PREIS', 'ML_FYNDIQ_MARKETPLACE_PREIS');
define('ML_FYNDIQ_LABEL_IDENTIFIERS', 'ML_FYNDIQ_LABEL_IDENTIFIERS');
define('ML_FYNDIQ_LABEL_TAXES', 'ML_FYNDIQ_LABEL_TAXES');
define('ML_FYNDIQ_PRICE', 'ML_FYNDIQ_PRICE');
define('ML_FYNDIQ_PRODUCT_DETAILS', 'ML_FYNDIQ_PRODUCT_DETAILS');
define('ML_FYNDIQ_SHIPPING', 'ML_FYNDIQ_SHIPPING');
define('ML_FYNDIQ_SHIPPING_COST', 'ML_FYNDIQ_SHIPPING_COST');
define('ML_FYNDIQ_SHIPPING_TIME', 'ML_FYNDIQ_SHIPPING_TIME');
define('ML_FYNDIQ_SUBTITLE', 'ML_FYNDIQ_SUBTITLE');
define('ML_FYNDIQ_UPLOAD_EXPLANATION', 'ML_FYNDIQ_UPLOAD_EXPLANATION');
define('ML_FYNDIQ_HTML_TAGS', 'ML_FYNDIQ_HTML_TAGS');
define('ML_FYNDIQ_LABEL_BRANDS', 'ML_FYNDIQ_LABEL_BRANDS');

// ==================== Googleshopping ====================

define('ML_GOOGLESHOPPING_TARGET_COUNTRY_NAME_BR', 'ML_GOOGLESHOPPING_TARGET_COUNTRY_NAME_BR');
define('ML_GOOGLESHOPPING_TARGET_COUNTRY_NAME_UK', 'ML_GOOGLESHOPPING_TARGET_COUNTRY_NAME_UK');
define('ML_GOOGLESHOPPING_TARGET_COUNTRY_NAME_JP', 'ML_GOOGLESHOPPING_TARGET_COUNTRY_NAME_JP');
define('ML_GOOGLESHOPPING_TARGET_COUNTRY_NAME_FR', 'ML_GOOGLESHOPPING_TARGET_COUNTRY_NAME_FR');
define('ML_GOOGLESHOPPING_TARGET_COUNTRY_NAME_CN', 'ML_GOOGLESHOPPING_TARGET_COUNTRY_NAME_CN');
define('ML_GOOGLESHOPPING_TARGET_COUNTRY_CODE_UK', 'ML_GOOGLESHOPPING_TARGET_COUNTRY_CODE_UK');
define('ML_GOOGLESHOPPING_TARGET_COUNTRY_NAME_US', 'ML_GOOGLESHOPPING_TARGET_COUNTRY_NAME_US');
define('ML_GOOGLESHOPPING_TARGET_COUNTRY_NAME_IT', 'ML_GOOGLESHOPPING_TARGET_COUNTRY_NAME_IT');
define('ML_GOOGLESHOPPING_TARGET_COUNTRY_CODE_US', 'ML_GOOGLESHOPPING_TARGET_COUNTRY_CODE_US');
define('ML_GOOGLESHOPPING_TARGET_COUNTRY_NAME_AU', 'ML_GOOGLESHOPPING_TARGET_COUNTRY_NAME_AU');
define('ML_GOOGLESHOPPING_TARGET_COUNTRY_NAME_MEX', 'ML_GOOGLESHOPPING_TARGET_COUNTRY_NAME_MEX');
define('ML_GOOGLESHOPPING_PRICE', 'Price');
define('ML_GOOGLESHOPPING_TARGET_COUNTRY_NAME_EU', 'ML_GOOGLESHOPPING_TARGET_COUNTRY_NAME_EU');
define('ML_GOOGLESHOPPING_TARGET_COUNTRY_CODE_JP', 'ML_GOOGLESHOPPING_TARGET_COUNTRY_CODE_JP');
define('ML_GOOGLESHOPPING_TARGET_COUNTRY_CODE_MEX', 'ML_GOOGLESHOPPING_TARGET_COUNTRY_CODE_MEX');
define('ML_GOOGLESHOPPING_BUTTON_PREPARE', 'Prepare');
define('ML_GOOGLESHOPPING_LABEL_PREPARE', 'Preparation Type');
define('ML_GOOGLESHOPPING_BUTTON_TOKEN_NEW', 'Apply / Change Token');
define('ML_GOOGLESHOPPING_BUTTON_UNPREPARE', 'Cancel preparation for complete selection');
define('ML_GOOGLESHOPPING_BUTTON_RESET_DESCRIPTION', 'Cancel preparation for item description');
define('ML_GOOGLESHOPPING_COMMENT', 'Notes on your product');
define('ML_GOOGLESHOPPING_PREORDER', 'Preorder');
define('ML_GOOGLESHOPPING_CURRENCY', 'ML_GOOGLESHOPPING_CURRENCY');
define('ML_GOOGLESHOPPING_DESCRIPTION', 'Description');
define('ML_GOOGLESHOPPING_BRAND', 'Brand');
define('ML_GOOGLESHOPPING_ERROR_CATEGORY', 'Please choose a category');
define('ML_GOOGLESHOPPING_ITEM_NAME_TITLE', 'Title');
define('ML_GOOGLESHOPPING_LABEL_GOOGLESHOPPING_PRICE', 'Calculated price <small>(acc. to Config)</small>');
define('ML_GOOGLESHOPPING_PRODUCT_DETAILS', 'Product Details');
define('ML_GOOGLESHOPPING_LABEL_TARGET_COUNTRY', 'ML_GOOGLESHOPPING_LABEL_TARGET_COUNTRY');
define('ML_GOOGLESHOPPING_SUBTITLE', 'Subtitle');
define('ML_GOOGLESHOPPING_LABEL_ONLY_NOT_PREPARED', 'Only Items which are not yet prepared');
define('ML_GOOGLESHOPPING_TARGET_COUNTRY_CODE_AU', 'ML_GOOGLESHOPPING_TARGET_COUNTRY_CODE_AU');
define('ML_GOOGLESHOPPING_TARGET_COUNTRY_CODE_BR', 'ML_GOOGLESHOPPING_TARGET_COUNTRY_CODE_BR');
define('ML_GOOGLESHOPPING_TARGET_COUNTRY_CODE_CN', 'ML_GOOGLESHOPPING_TARGET_COUNTRY_CODE_CN');
define('ML_GOOGLESHOPPING_TARGET_COUNTRY_CODE_DE', 'ML_GOOGLESHOPPING_TARGET_COUNTRY_CODE_DE');
define('ML_GOOGLESHOPPING_TARGET_COUNTRY_CODE_EU', 'ML_GOOGLESHOPPING_TARGET_COUNTRY_CODE_EU');
define('ML_GOOGLESHOPPING_TARGET_COUNTRY_CODE_FR', 'ML_GOOGLESHOPPING_TARGET_COUNTRY_CODE_FR');
define('ML_GOOGLESHOPPING_TARGET_COUNTRY_CODE_IT', 'ML_GOOGLESHOPPING_TARGET_COUNTRY_CODE_IT');
define('ML_GOOGLESHOPPING_TARGET_COUNTRY_NAME_DE', 'ML_GOOGLESHOPPING_TARGET_COUNTRY_NAME_DE');
define('ML_GOOGLESHOPPING_UPLOAD_EXPLANATION', 'The uploaded items usually appear on Google within two hours. The items are then also available in your Google merchant account.');
define('ML_GOOGLESHOPPING_NEW_ITMES', 'Apply New Products');

// ==================== Guenstiger ====================

define('ML_MODULE_GETDEAL', 'getdeal.de');
define('ML_GETDEAL_SAME_PRODUCT_THERE', 'This item in getdeal.de');
define('ML_GUENSTIGER_SAME_PRODUCT_THERE', 'This item in guenstiger.de');
define('ML_MODULE_GUENSTIGER', 'guenstiger.de');

// ==================== Hitmeister ====================

define('ML_HITMEISTER_MARKETPLACE_NAME', 'Kaufland');
define('ML_HITMEISTER_ERROR_DESCRITPION', 'ML_HITMEISTER_ERROR_DESCRITPION'); //never used
define('ML_HITMEISTER_VARMATCH_ADDITIONAL_CATEGORY_LABEL', 'ML_HITMEISTER_VARMATCH_ADDITIONAL_CATEGORY_LABEL'); //never used
define('ML_HITMEISTER_VARMATCH_FREE_TEXT_LABEL', 'ML_HITMEISTER_VARMATCH_FREE_TEXT_LABEL'); //never used
define('ML_HITMEISTER_VARMATCH_ADDITIONAL_ATTRIBUTE_LABEL', 'ML_HITMEISTER_VARMATCH_ADDITIONAL_ATTRIBUTE_LABEL'); //never used
define('ML_HITMEISTER_VARMATCH_DEFINE_NAME', 'ML_HITMEISTER_VARMATCH_DEFINE_NAME'); //never used
define('ML_HITMEISTER_VARMATCH_SELECT_VARIANT_GROUP', 'ML_HITMEISTER_VARMATCH_SELECT_VARIANT_GROUP'); //never used
define('ML_HITMEISTER_VARMATCH_AJAX_ERROR', 'ML_HITMEISTER_VARMATCH_AJAX_ERROR'); //never used
define('ML_HITMEISTER_VARMATCH_DELETE_CUSTOM_BTN_OK', 'ML_HITMEISTER_VARMATCH_DELETE_CUSTOM_BTN_OK'); //never used
define('ML_HITMEISTER_SUBTITLE', 'ML_HITMEISTER_SUBTITLE'); //never used
define('ML_HITMEISTER_NOT_CONFIGURED_IN_KAUFLAND_DE_ACCOUNT', 'not configured in your Kaufland account');
define('ML_HITMEISTER_AGE_RATING', 'Age constraint');
define('ML_HITMEISTER_CONDITION', 'Item Condition');
define('ML_HITMEISTER_CATEGORY', 'Kaufland category');
define('ML_HITMEISTER_LABEL_TITLE', 'Kaufland title');
define('ML_HITMEISTER_CATEGORY_INFO', 'ML_HITMEISTER_CATEGORY_INFO'); //never used
define('ML_HITMEISTER_LABEL_ITEM_ID', 'Item ID');
define('ML_HITMEISTER_CATEGORY_NO_ATTRIBUTES', 'No attributes for this category');
define('ML_HITMEISTER_EAN', 'EAN');
define('ML_HITMEISTER_COMMENT', 'Further notes about the item');
define('ML_HITMEISTER_UPLOAD_EXPLANATION', '<b>Note</b>:<br /><br />
Uploaded items whose EAN is already known on Kaufland are usually placed on Kaufland within one hour.
<br /><br />
EAN items that are not yet listed on Kaufland are transmitted by magnalister every night from 00:00.
<br /><br />
For quality assurance, the data is reviewed and processed manually by Kaufland. Processing there can take 2-4 working days. You can check the status at any time in your Kaufland administration.');
define('ML_HITMEISTER_CURRENCY', 'EUR');
define('ML_HITMEISTER_CATEGORY_ATTRIBUTES', 'Category-specific attributes');
define('ML_HITMEISTER_DESCRIPTION', 'Description');
define('ML_HITMEISTER_PRICE', 'Kaufland price');
define('ML_HITMEISTER_ERROR_CATEGORY_ATTRIBUTE', 'ML_HITMEISTER_ERROR_CATEGORY_ATTRIBUTE'); //never used
define('ML_HITMEISTER_INVENTORY_STATUS', 'Status');
define('ML_HITMEISTER_ERROR_PRODUCTS_WITHDOUBLE_EAN_EXIST', 'There are products with a duplicate EAN.<br />
Kaufland assigns products by their EAN, so using the same EAN multiple times can result in stock quantities and prices not being assigned correctly.<br /><br />
Please change the EANs so that none of them is used more than once.');
define('ML_HITMEISTER_UNIT_ATTRIBUTES', 'General Settings');
define('ML_HITMEISTER_ERROR_TITLE', 'Products without a title were skipped.');
define('ML_HITMEISTER_ERROR_DESCRIPTION', 'Products without an item description were skipped.');
define('ML_HITMEISTER_INVENTORY_STATUS_ACTIVE', 'Active');
define('ML_HITMEISTER_INVENTORY_STATUS_PENDING_NEW', 'Item is being created');
define('ML_HITMEISTER_INVENTORY_STATUS_PENDING_UPDATE', 'Item is being updated');
define('ML_HITMEISTER_TEXT_MANUALLY_MATCHING_DESC', 'An attempt is made to match the shop items selected by checkbox with items on Kaufland via EAN and title.<br/ ><br/ >
	You receive a detailed result about successful or unsuccessful search hits and can individually select which hit should be matched.<br/ ><br/ >
	The processing is very precise, but also time-consuming.');
define('ML_HITMEISTER_KEYWORDS', 'Keywords');
define('ML_HITMEISTER_KEYWORDS_INFO', 'Keywords for price search engines (not shown, meta data only), plain text, up to 1024 characters.');
define('ML_HITMEISTER_LABEL_LAST_REPORT', 'Last Kaufland report');
define('ML_HITMEISTER_TEXT_CHECKIN_DELAY', 'Please note that it can take up to two hours until listing and deletion operations are fully processed by Kaufland.');
define('ML_HITMEISTER_LABEL_ORDER_ID', 'Kaufland.de Order No.');
define('ML_HITMEISTER_IS_PORN', 'Porn');
define('ML_HITMEISTER_LABEL_PRODUCT_AT_HITMEISTER', 'Item on Kaufland');
define('ML_HITMEISTER_LABEL_NOT_MATCHED', 'Don&apos;t match');
define('ML_HITMEISTER_PRODUCT_DETAILS', 'Item details');
define('ML_HITMEISTER_ITEM_NAME_TITLE', 'Title');
define('ML_HITMEISTER_SAME_PRODUCT_THERE', 'This item on Kaufland.de');
define('ML_HITMEISTER_LABEL_HITMEISTER_PRICE', 'My Kaufland.de Price');
define('ML_HITMEISTER_LABEL_HITMEISTER_PRICE_SHORT', 'Kaufland price');
define('ML_HITMEISTER_LABEL_CHANGE_SITE', 'Change Kaufland site');
define('ML_HITMEISTER_TEXT_CHANGE_SITE', 'You have selected a different Kaufland site. This affects further options, as the Kaufland country sites may offer different currencies as well as payment and shipping methods. Items are then listed on the new country site and only synchronized there, and orders are also only imported from there. Do you want to apply the new setting?');
define('ML_HITMEISTER_SEARCH_BY_TITLE', 'Title search');
define('ML_HITMEISTER_SEARCH_BY_EAN', 'EAN search');
define('ML_HITMEISTER_SHIPPINGTIME', 'Shipping Time');
define('ML_HITMEISTER_HANDLINGTIME', 'Handling Time');
define('ML_HITMEISTER_SHIPPINGTIME_BECOMES_HANDLINGTIME', '<span style="font-weight:bold">Note</span><br /><br /><span style="font-weight:normal">As of May 2023, there is no shipping time from-to at Kaufland.de, but only the handling time (time until shipment). The valid values for this are from 0 to 100 working days. We prefill them with the minimum handling time. You can always adjust the value as needed.</span>');
define('ML_HITMEISTER_SHIPPINGTIME_HM', 'Shipping Time at Kaufland.de');
define('ML_HITMEISTER_HANDLINGTIME_HM', 'Handling Time at Kaufland.de');
define('ML_HITMEISTER_SINGLE_MATCHING', 'Single matching');
define('ML_HITMEISTER_MULTI_MATCHING', 'Multi matching');
define('ML_HITMEISTER_TEXT_AUTOMATIC_MATCHING_DESC', 'The shop items selected by checkbox are processed automatically in the background:
	The item is automatically matched via its stored EAN with the EAN of an existing Kaufland item.<br/ ><br/ >
	This requires the EAN numbers to be maintained for each item.');
define('ML_HITMEISTER_TEXT_AUTOMATIC_MATCHING_CONFIRM', 'Please note that automatic matching is performed exclusively by comparing the EAN number.
	It is possible that items from Kaufland are matched whose descriptions or product images are of inferior quality. Therefore, matching can lead to a worse result than manual matching.<br/ ><br/ >
	RedGecko GmbH therefore accepts no liability for the correctness of the matched products.');
define('ML_HITMEISTER_TEXT_AUTOMATIC_MATCHING_SUMMARY', '%d items were matched successfully. <br/ ><br/ >
	%d items could not be matched successfully.<br />
	Of these, %d with multiple results.');
define('ML_HITMEISTER_ERROR_EAN', 'Products without an EAN were skipped.');
define('ML_HITMEISTER_TITLE_WARNING_ALLOW_MULTIPLE_EAN', 'Warning');
define('ML_HITMEISTER_TEXT_WARNING_ALLOW_MULTIPLE_EAN', 'Kaufland identifies products by their EAN. All offers with the same EAN are assigned to the same product.<br/><br/>Please allow duplicate EANs <b>only</b> if you actually carry <b>the same item multiple times</b> (with different item numbers) in your shop, e.g. if it is a used item in different conditions.<br/><br/>Allow duplicate EANs?');
define('ML_HITMEISTER_USE_SHIPPINGTIME_MATCHING', 'Use shipping time matching');
define('ML_HITMEISTER_DELIVERY_COUNTRY', 'Item is sent from');
define('ML_HITMEISTER_WAREHOUSE', 'Warehouse');
define('ML_HITMEISTER_WAREHOUSE_DEFAULT', 'Seller\'s default warehouse');
define('ML_HITMEISTER_VARMATCH_ALL_ATTRIBS_MUST_BE_DEFINED', 'ML_HITMEISTER_VARMATCH_ALL_ATTRIBS_MUST_BE_DEFINED'); //never used
define('ML_HITMEISTER_VARMATCH_ALL_SELECT', 'ML_HITMEISTER_VARMATCH_ALL_SELECT'); //never used
define('ML_HITMEISTER_VARMATCH_AUTO_MATCHED', 'ML_HITMEISTER_VARMATCH_AUTO_MATCHED'); //never used
define('ML_HITMEISTER_VARMATCH_AUTO_MATCHING', 'ML_HITMEISTER_VARMATCH_AUTO_MATCHING'); //never used
define('ML_HITMEISTER_VARMATCH_CHANGE_ATTRIBUTE_INFO', 'ML_HITMEISTER_VARMATCH_CHANGE_ATTRIBUTE_INFO'); //never used
define('ML_HITMEISTER_VARMATCH_DELETE_CUSTOM_BTN_CANCEL', 'ML_HITMEISTER_VARMATCH_DELETE_CUSTOM_BTN_CANCEL'); //never used
define('ML_HITMEISTER_VARMATCH_DELETE_CUSTOM_BTN_TITLE', 'ML_HITMEISTER_VARMATCH_DELETE_CUSTOM_BTN_TITLE'); //never used
define('ML_HITMEISTER_VARMATCH_DELETE_CUSTOM_BTN_CONTENT', 'ML_HITMEISTER_VARMATCH_DELETE_CUSTOM_BTN_CONTENT'); //never used
define('ML_HITMEISTER_VARMATCH_DONT_TRANSMIT', 'ML_HITMEISTER_VARMATCH_DONT_TRANSMIT'); //never used
define('ML_HITMEISTER_VARMATCH_ERROR_MESSAGE_FREE_TEXT', 'ML_HITMEISTER_VARMATCH_ERROR_MESSAGE_FREE_TEXT'); //never used
define('ML_HITMEISTER_VARMATCH_ERROR_MESSAGE_REQUIRED', 'ML_HITMEISTER_VARMATCH_ERROR_MESSAGE_REQUIRED'); //never used
define('ML_HITMEISTER_VARMATCH_FREE_TEXT', 'ML_HITMEISTER_VARMATCH_FREE_TEXT'); //never used
define('ML_HITMEISTER_VARMATCH_MANUALY_MATCHED', 'ML_HITMEISTER_VARMATCH_MANUALY_MATCHED'); //never used
define('ML_HITMEISTER_VARMATCH_MANUAL_MATCHING', 'ML_HITMEISTER_VARMATCH_MANUAL_MATCHING'); //never used
define('ML_HITMEISTER_VARMATCH_MATCHNIG_TABLE', 'ML_HITMEISTER_VARMATCH_MATCHNIG_TABLE'); //never used
define('ML_HITMEISTER_VARMATCH_PLEASE_SELECT', 'ML_HITMEISTER_VARMATCH_PLEASE_SELECT'); //never used
define('ML_HITMEISTER_VARMATCH_RESET_INFO', 'ML_HITMEISTER_VARMATCH_RESET_INFO'); //never used
define('ML_HITMEISTER_VARMATCH_MP_VALUE', 'ML_HITMEISTER_VARMATCH_MP_VALUE'); //never used
define('ML_HITMEISTER_VARMATCH_RESET_MATCHING', 'ML_HITMEISTER_VARMATCH_RESET_MATCHING'); //never used
define('ML_HITMEISTER_VARMATCH_SHOP_VALUE', 'ML_HITMEISTER_VARMATCH_SHOP_VALUE'); //never used
define('ML_HITMEISTER_VARMATCH_WEBSHOP_ATTRIB', 'ML_HITMEISTER_VARMATCH_WEBSHOP_ATTRIB'); //never used
define('ML_HITMEISTER_WEIGHT', 'Weight');
define('ML_HITMEISTER_VPE', 'ML_HITMEISTER_VPE'); //never used
define('ML_MODULE_HITMEISTER', 'Kaufland.de');
define('ML_STOCK_SHOP_STOCK_HITMEISTER', 'Stock <br />Shop / Kaufland.de');

// ==================== Hood ====================

define('ML_HOOD_CONDITION_FOR_PARTS_OR_NOT_WORKING', 'As replacement part / broken');
define('ML_HOOD_PICTURE', 'ML_HOOD_PICTURE');
define('ML_HOOD_MAIN_PICTURE_COMPLETE_URL', 'ML_HOOD_MAIN_PICTURE_COMPLETE_URL');
define('ML_HOOD_ADDITIONAL_FEATURES', 'ML_HOOD_ADDITIONAL_FEATURES');
define('ML_HOOD_FEATURE_BOLD_TITLE', 'ML_HOOD_FEATURE_BOLD_TITLE');
define('ML_HOOD_BASIC_HITCOUNTER', 'ML_HOOD_BASIC_HITCOUNTER');
define('ML_HOOD_RETRO_HITCOUNTER', 'ML_HOOD_RETRO_HITCOUNTER');
define('ML_HOOD_BESTPRICE', 'ML_HOOD_BESTPRICE');
define('ML_HOOD_START_TIME_SHORT', 'ML_HOOD_START_TIME_SHORT');
define('ML_HOOD_BESTPRICE_SHORT', 'ML_HOOD_BESTPRICE_SHORT');
define('ML_HOOD_BESTPRICE_YES_NO', 'ML_HOOD_BESTPRICE_YES_NO');
define('ML_HOOD_BUTTON_UNPREPARE', 'Undo Prepare Items');
define('ML_HOOD_BUTTON_RESET_DESCRIPTION', 'ML_HOOD_BUTTON_RESET_DESCRIPTION');
define('ML_HOOD_BUYITNOW', 'ML_HOOD_BUYITNOW');
define('ML_HOOD_LABEL_STARTPRICE', 'ML_HOOD_LABEL_STARTPRICE');
define('ML_HOOD_CATEGORY', 'ML_HOOD_CATEGORY');
define('ML_HOOD_CATEGORY_DESC', 'ML_HOOD_CATEGORY_DESC');
define('ML_HOOD_CATEGORY_PREPARED_ALL', 'ML_HOOD_CATEGORY_PREPARED_ALL');
define('ML_HOOD_PRODUCT_MATCHED_NO', 'ML_HOOD_PRODUCT_MATCHED_NO');
define('ML_HOOD_CATEGORY_PREPARED_FAULTY', 'ML_HOOD_CATEGORY_PREPARED_FAULTY');
define('ML_HOOD_CATEGORY_PREPARED_INCOMPLETE', 'ML_HOOD_CATEGORY_PREPARED_INCOMPLETE');
define('ML_HOOD_CAUSES_COSTS', 'ML_HOOD_CAUSES_COSTS');
define('ML_HOOD_DESCRIPTION', 'ML_HOOD_DESCRIPTION');
define('ML_HOOD_CONDITION_GOOD', 'Used, good');
define('ML_HOOD_CONDITION_LIKE_NEW', 'ML_HOOD_CONDITION_LIKE_NEW');
define('ML_HOOD_CONDITION_VERY_GOOD', 'Used, like new');
define('ML_HOOD_CONDITION_MANUF_REFURBISHED', 'Refurbished from manufacturer');
define('ML_HOOD_CONDITION_NEW_OTHER', 'New / Other (see article description)');
define('ML_HOOD_CONDITION_NEW_WITH_DEFECTS', 'New with flaws');
define('ML_HOOD_CONDITION_REFURBISHED', 'ML_HOOD_CONDITION_REFURBISHED');
define('ML_HOOD_CONDITION_DEFECT', 'ML_HOOD_CONDITION_DEFECT');
define('ML_HOOD_CONDITION_SELLER_REFURBISHED', 'Refurbished from seller');
define('ML_HOOD_CONDITION_USED', 'Used');
define('ML_HOOD_CONDITION_USED_GOOD', 'ML_HOOD_CONDITION_USED_GOOD');
define('ML_HOOD_CONDITION_ACCEPTABLE', 'Used, acceptable');
define('ML_HOOD_DELETE', 'ML_HOOD_DELETE');
define('ML_HOOD_SHIPPING_DOMESTIC', 'ML_HOOD_SHIPPING_DOMESTIC');
define('ML_HOOD_DESCRIPTION_FROM_SHOP', 'ML_HOOD_DESCRIPTION_FROM_SHOP');
define('ML_HOOD_FIRST_PIC', 'ML_HOOD_FIRST_PIC');
define('ML_HOOD_DURATION_SHORT', 'ML_HOOD_DURATION_SHORT');
define('ML_HOOD_PAYMENT_METHODS', 'ML_HOOD_PAYMENT_METHODS');
define('ML_HOOD_ENABLE_GALLERY_PICTURES', 'ML_HOOD_ENABLE_GALLERY_PICTURES');
define('ML_HOOD_LABEL_HOOD_PRICE', 'ML_HOOD_LABEL_HOOD_PRICE');
define('ML_HOOD_FEATURE_BACK_GROUND_COLOR', 'ML_HOOD_FEATURE_BACK_GROUND_COLOR');
define('ML_HOOD_FEATURE_GALLERY', 'ML_HOOD_FEATURE_GALLERY');
define('ML_HOOD_FEATURE_CATEGORY', 'ML_HOOD_FEATURE_CATEGORY');
define('ML_HOOD_FEATURE_HOME_PAGE', 'ML_HOOD_FEATURE_HOME_PAGE');
define('ML_HOOD_FEATURE_HOME_PAGE_IMAGE', 'ML_HOOD_FEATURE_HOME_PAGE_IMAGE');
define('ML_HOOD_FEATURE_XXLIMAGE', 'ML_HOOD_FEATURE_XXLIMAGE');
define('ML_HOOD_FEATURE_NOADS', 'ML_HOOD_FEATURE_NOADS');
define('ML_HOOD_LABEL_CHANGE_SITE', 'ML_HOOD_LABEL_CHANGE_SITE');
define('ML_HOOD_FREEZE_PRICE', 'ML_HOOD_FREEZE_PRICE');
define('ML_HOOD_PRICE_FROZEN_TOOLTIP', 'ML_HOOD_PRICE_FROZEN_TOOLTIP');
define('ML_HOOD_HIDDEN_HITCOUNTER', 'ML_HOOD_HIDDEN_HITCOUNTER');
define('ML_HOOD_NOTE_VARIATIONS_ENABLED', 'ML_HOOD_NOTE_VARIATIONS_ENABLED');
define('ML_HOOD_IMPORTONLYPAID_HOODPAY_POPUP', 'You have activated HoodPay. This means that all orders that arrive at magnalister are paid.');
define('ML_HOOD_ORDER_PAID', "magnalister processing:\nPayment received on Hood.");
define('ML_HOOD_IMPORTONLYPAID_LABEL', 'Import only „Paid“-marked orders');
define('ML_HOOD_IMPORTONLYPAID_DESC', '<p>By activating this function, orders from Hood are only being imported, when they are marked on Hood as „Paid“. In case of PayPal, Amazon Pay or Sofort&uuml;berweisung, this happens automatically. Otherwise, the order must be set on Hood as „Paid“ accordingly.</p><p><strong>Benefit:</strong>
The imported order can be sent immediately.</p>');
define('ML_HOOD_IMPORTONLYPAID_RIGHTLABEL', 'Import orders only when completely paid.');
define('ML_HOOD_IMPORTONLYPAID_HOODPAY_POPUP_TITLE', 'HoodPay activated');
define('ML_HOOD_ITEM_CONDITION_INFO', 'ML_HOOD_ITEM_CONDITION_INFO');
define('ML_HOOD_GALLERY_PICTURES', 'ML_HOOD_GALLERY_PICTURES');
define('ML_HOOD_ITEM_NAME_TITLE', 'ML_HOOD_ITEM_NAME_TITLE');
define('ML_HOOD_ARTNO', 'ML_HOOD_ARTNO');
define('ML_HOOD_LABEL_EACH_ONE_MORE', 'ML_HOOD_LABEL_EACH_ONE_MORE');
define('ML_HOOD_LISTINGTYPE_CLASSIC', 'ML_HOOD_LISTINGTYPE_CLASSIC');
define('ML_HOOD_LABEL_LISTINGDURATION_DAYS_14', '14 days');
define('ML_HOOD_LABEL_LISTINGDURATION_GTC', 'ML_HOOD_LABEL_LISTINGDURATION_GTC');
define('ML_HOOD_LABEL_LISTINGDURATION_DAYS_3', '3 days');
define('ML_HOOD_LABEL_LISTINGDURATION_DAYS_5', '5 days');
define('ML_HOOD_LABEL_LISTINGDURATION_DAYS_7', '7 days');
define('ML_HOOD_LABEL_LISTINGDURATION_DAYS_10', '10 days');
define('ML_HOOD_LABEL_ONLY_NOT_PREPARED', 'ML_HOOD_LABEL_ONLY_NOT_PREPARED');
define('ML_HOOD_CATEGORY_PREPARED_NONE', 'ML_HOOD_CATEGORY_PREPARED_NONE');
define('ML_HOOD_LABEL_PREPARED', 'Prepared items');
define('ML_HOOD_BUTTON_PREPARE', 'Prepare');
define('ML_HOOD_LABEL_SELECT_CATEGORY', 'Choose category');
define('ML_HOOD_LABEL_SHIPPING_COSTS', 'Shipping costs');
define('ML_HOOD_LISTINGTYPE_BUYITNOW', 'Fixed price');
define('ML_HOOD_LISTINGTYPE_SHOPPRODUCT', 'Fixed price (Hood Store)');
define('ML_HOOD_LISTING_TYPE', 'ML_HOOD_LISTING_TYPE');
define('ML_HOOD_DURATION', 'ML_HOOD_DURATION');
define('ML_HOOD_MAIN_GALLERY_PICTURE_CAUSES_COSTS', 'ML_HOOD_MAIN_GALLERY_PICTURE_CAUSES_COSTS');
define('ML_HOOD_MORE_PICS', 'ML_HOOD_MORE_PICS');
define('ML_HOOD_AUCTION_SETTINGS', 'ML_HOOD_AUCTION_SETTINGS');
define('ML_HOOD_NOTE_VARIATIONS_DISABLED', 'ML_HOOD_NOTE_VARIATIONS_DISABLED');
define('ML_HOOD_PRICE_FOR_HOOD_LONG', 'ML_HOOD_PRICE_FOR_HOOD_LONG');
define('ML_HOOD_PAYMENT_METHODS_OFFERED', 'ML_HOOD_PAYMENT_METHODS_OFFERED');
define('ML_HOOD_ITEM_CONDITION', 'ML_HOOD_ITEM_CONDITION');
define('ML_HOOD_PICTURES', 'ML_HOOD_PICTURES');
define('ML_HOOD_PICTURES_DESC', 'ML_HOOD_PICTURES_DESC');
define('ML_HOOD_PICTURE_PATH', 'ML_HOOD_PICTURE_PATH');
define('ML_HOOD_AGE_PROTECTION', 'ML_HOOD_AGE_PROTECTION');
define('ML_HOOD_PRICE_CALCULATED', 'ML_HOOD_PRICE_CALCULATED');
define('ML_HOOD_PRICE_FOR_HOOD', 'ML_HOOD_PRICE_FOR_HOOD');
define('ML_HOOD_PRICE_CALCULATED_TOOLTIP', 'ML_HOOD_PRICE_CALCULATED_TOOLTIP');
define('ML_HOOD_BUYITNOW_PRICE', 'ML_HOOD_BUYITNOW_PRICE');
define('ML_HOOD_PRICE_FOR_HOOD_SHORT', 'ML_HOOD_PRICE_FOR_HOOD_SHORT');
define('ML_HOOD_CALCULATED', 'ML_HOOD_CALCULATED');
define('ML_HOOD_PRICE_PER_VPE', 'ML_HOOD_PRICE_PER_VPE');
define('ML_HOOD_SHORTDESCRIPTION_FROM_SHOP', 'ML_HOOD_SHORTDESCRIPTION_FROM_SHOP');
define('ML_HOOD_PRIMARY_CATEGORY', 'ML_HOOD_PRIMARY_CATEGORY');
define('ML_HOOD_SECONDARY_CATEGORY', 'ML_HOOD_SECONDARY_CATEGORY');
define('ML_HOOD_PRIVATE_LISTING_YES_NO', 'ML_HOOD_PRIVATE_LISTING_YES_NO');
define('ML_HOOD_PRIVATE_LISTING', 'ML_HOOD_PRIVATE_LISTING');
define('ML_HOOD_PRODUCTS_DESCRIPTION', 'ML_HOOD_PRODUCTS_DESCRIPTION');
define('ML_HOOD_PLACEHOLDERS', 'ML_HOOD_PLACEHOLDERS');
define('ML_HOOD_PRODUCTS_ID', 'ML_HOOD_PRODUCTS_ID');
define('ML_HOOD_PRICE', 'ML_HOOD_PRICE');
define('ML_HOOD_PRODUCT_DETAILS', 'Item details');
define('ML_HOOD_TITLE_MAX_CHARS', 'ML_HOOD_TITLE_MAX_CHARS');
define('ML_HOOD_PRODUCT_PREPARED_FAULTY', 'ML_HOOD_PRODUCT_PREPARED_FAULTY');
define('ML_HOOD_PRODUCT_PREPARED_OK', 'ML_HOOD_PRODUCT_PREPARED_OK');
define('ML_HOOD_SHIPPING_DOMESTIC_DESC', 'ML_HOOD_SHIPPING_DOMESTIC_DESC');
define('ML_HOOD_SHIPPING_INTL_OPTIONAL', 'ML_HOOD_SHIPPING_INTL_OPTIONAL');
define('ML_HOOD_SHIPPING_INTL_DESC', 'ML_HOOD_SHIPPING_INTL_DESC');
define('ML_HOOD_LABEL_HOODERROR', 'ML_HOOD_LABEL_HOODERROR');
define('ML_HOOD_SHORTDESCRIPTION', 'Short description');
define('ML_HOOD_SHORTDESCRIPTION_MAX_CHARS', 'Subtitle');
define('ML_HOOD_SITE', 'ML_HOOD_SITE');
define('ML_HOOD_PRIVATE_LISTING_SHORT', 'ML_HOOD_PRIVATE_LISTING_SHORT');
define('ML_HOOD_SPECIAL_MODEL', 'ML_HOOD_SPECIAL_MODEL');
define('ML_HOOD_SPECIAL_MODEL_NONE', 'ML_HOOD_SPECIAL_MODEL_NONE');
define('ML_HOOD_SPECIAL_MODEL_INFO', 'ML_HOOD_SPECIAL_MODEL_INFO');
define('ML_HOOD_SPECIAL_MODEL_INFO_PRIVATE', 'ML_HOOD_SPECIAL_MODEL_INFO_PRIVATE');
define('ML_HOOD_SPECIAL_MODEL_WARNING', 'ML_HOOD_SPECIAL_MODEL_WARNING');
define('ML_HOOD_LABEL_NO_INTL_SHIPPING', 'No shipping abroad');
define('ML_HOOD_SPECIAL_MODEL_YES', 'ML_HOOD_SPECIAL_MODEL_YES');
define('ML_HOOD_SPECIAL_MODEL_YES_NOGBASE', 'ML_HOOD_SPECIAL_MODEL_YES_NOGBASE');
define('ML_HOOD_START_TIME', 'ML_HOOD_START_TIME');
define('ML_HOOD_NO_HITCOUNTER', 'ML_HOOD_NO_HITCOUNTER');
define('ML_HOOD_STORE_CATEGORY', 'ML_HOOD_STORE_CATEGORY');
define('ML_HOOD_SECONDARY_STORE_CATEGORY', 'ML_HOOD_SECONDARY_STORE_CATEGORY');
define('ML_HOOD_SUBTITLE', 'Subtitle');
define('ML_HOOD_SUBTITLE_MAX_CHARS', 'Subtitle, max. 100 chars');
define('ML_HOOD_SUBTITLE_USE_YES_NO', 'Submit subtitle');
define('ML_HOOD_SUBTITLE_MULTIPREPARE_NOTICE', 'ML_HOOD_SUBTITLE_MULTIPREPARE_NOTICE');
define('ML_HOOD_TERTIARY_STORE_CATEGORY', 'ML_HOOD_TERTIARY_STORE_CATEGORY');
define('ML_HOOD_CHOOSE', 'ML_HOOD_CHOOSE');
define('ML_HOOD_TEXT_CHANGE_SITE', 'ML_HOOD_TEXT_CHANGE_SITE');
define('ML_HOOD_LABEL_PROD_INFOS', 'ML_HOOD_LABEL_PROD_INFOS');
define('ML_HOOD_TEXT_NO_MATCHED_PRODUCTS', 'ML_HOOD_TEXT_NO_MATCHED_PRODUCTS');
define('ML_HOOD_LABEL_PREPARE', 'Prepare');
define('ML_HOOD_TEXT_SET_PROD_INFOS', 'ML_HOOD_TEXT_SET_PROD_INFOS');
define('ML_HOOD_SUBMIT_ADD_TEXT_ZERO_STOCK_ITEMS_REMOVED', 'ML_HOOD_SUBMIT_ADD_TEXT_ZERO_STOCK_ITEMS_REMOVED');
define('ML_HOOD_YOUR_CLASSIC_PRICE', 'ML_HOOD_YOUR_CLASSIC_PRICE');
define('ML_HOOD_YOUR_FIXED_PRICE', 'ML_HOOD_YOUR_FIXED_PRICE');
define('ML_HOOD_YOUR_PRICE_IF_OTHER', 'ML_HOOD_YOUR_PRICE_IF_OTHER');
define('ML_HOOD_FREEZE_PRICE_TOOLTIP', 'ML_HOOD_FREEZE_PRICE_TOOLTIP');
define('ML_LABEL_HOOD_LISTINGTIME', 'ML_LABEL_HOOD_LISTINGTIME');
define('ML_HOOD_CONDITION_NEW', 'ML_HOOD_CONDITION_NEW');
define('ML_LABEL_HOOD_PRIMARY_CATEGORY', 'Primary category');
define('ML_LABEL_HOOD_SECONDARY_CATEGORY', 'Secondary category');
define('ML_LABEL_HOOD_SALES_RECORD_NUMBER', 'Sales record number');
define('ML_HOOD_LABEL_ADDITEM_COSTS', 'The item preparation has been saved successfully. The listing fee for the tested item is %01.2f Euro.');
define('ML_LABEL_HOOD_STORE_CATEGORY', 'Hood Store category');
define('ML_LABEL_HOOD_ITEM_ID', 'ML_LABEL_HOOD_ITEM_ID');
define('ML_LABEL_HOOD_TITLE', 'ML_LABEL_HOOD_TITLE');
define('ML_PRICE_SHOP_PRICE_HOOD', 'ML_PRICE_SHOP_PRICE_HOOD');
define('ML_MODULE_HOOD', 'Hood');
define('ML_STOCK_SHOP_STOCK_HOOD', 'ML_STOCK_SHOP_STOCK_HOOD');
define('ML_LABEL_HOOD_DELETION_REASON', 'ML_LABEL_HOOD_DELETION_REASON');
define('ML_HOOD_LABEL_USE_SHORTDESCRIPTION_YES_NO', 'ML_HOOD_LABEL_USE_SHORTDESCRIPTION_YES_NO');
define('ML_HOOD_LABEL_USE_GALLERY_YES_NO', 'ML_HOOD_LABEL_USE_GALLERY_YES_NO');

// ==================== Idealo ====================

define('ML_IDEALO_SAME_PRODUCT_THERE', 'This item in idealo.de');
define('ML_MODULE_IDEALO', 'idealo.de');
define('ML_IDEALO_CHECKOUT_ERROR', 'Under &bdquo;Item Preparation&ldquo; you want to enable &bdquo;idealo Direktkauf&ldquo; for the item preparation. This is only possible if you have been activated for Direktkauf by idealo and have entered the corresponding credentials under &bdquo;idealo Direktkauf&ldquo;.');
define('ML_IDEALO_METHODS_NOT_AVAILABLE', 'Please first enter and save the Direktkauf token under &bdquo;Order Import Credentials&ldquo;');
define('ML_IDEALO_PRODUCT_DETAILS', 'Product details');
define('ML_IDEALO_ITEM_NAME_TITLE', 'Title');
define('ML_IDEALO_DESCRIPTION', 'Description');
define('ML_IDEALO_LABEL_CHECKOUT_ACTIVE', 'Idealo Direktkauf');
define('ML_IDEALO_INFO_CHECKOUT_ACTIVE', 'Activate Idealo Checkout in order to receive orders from Idealo and synchronize order status in your shop.');
define('ML_IDEALO_INFO_TWOMANHANDLINGFEE', 'For items with the shipping type &#8222;Spedition&ldquo;, the user can order the additional service &#8222;Delivery to the placement location&ldquo; in idealo Direktkauf. Unlike the usual forwarding service, the goods are not delivered to the curbside but to the desired placement location. The specified costs are charged with the total price. Please enter the costs incl. VAT.<br /><br />If this field is left empty, this option will not be offered in idealo Direktkauf.');
define('ML_IDEALO_INFO_DISPOSALFEE', 'For items with the shipping type &#8222;Spedition&ldquo; and the option &#8222;Delivery to the placement location&ldquo; selected, the user can order the additional service &#8222;Old appliance pickup&ldquo; in idealo Direktkauf. The old appliance is taken away by the carrier and disposed of. The specified costs are charged with the total price. Please enter the costs incl. VAT. <br /><br />If this field is left empty, this option will not be offered in idealo Direktkauf.');
define('ML_IDEALO_LABEL_CHECKOUT_ACTIVE_2', 'Apply idealo Direktkauf to the selected products');
define('ML_IDEALO_LABEL_PAYMENT_METHOD', 'Payment method');
define('ML_IDEALO_INFO_PAYMENT_METHOD', 'Payment method is only applied if you activate Idealo Checkout. You will be able to specify which payment method you want to be used for specific product.');
define('ML_IDEALO_LABEL_SHIPPING_METHOD', 'Shipping method');
define('ML_IDEALO_INFO_SHIPPING_METHOD', 'Shipping method is only applied if you activate Idealo Checkout. You will be able to specify which shipping method you are using for specific product.');
define('ML_IDEALO_LABEL_SHIPPING_COUNTRY', 'Shipping to');
define('ML_IDEALO_LABEL_SHIPPING_COST', 'Shipping costs');
define('ML_IDEALO_INFO_SHIPPING_COST', 'The shipping costs are first calculated from the shipping method. If this returns no result, the value entered here is used.
With the shipping cost module "Flat rate", the value entered here is also used.');
define('ML_IDEALO_LABEL_DELIVERY_TIME', 'Delivery time');
define('ML_IDEALO_LABEL_DELIVERY_TIME_FROM_SHOP', 'Always take from web shop');
define('ML_IDEALO_LABEL_FORWARDING_CARRIER_INFO', 'Applies only to the shipping type "Spedition"');
define('ML_IDEALO_LABEL_DIRECT_CHECKOUT', 'Direktkauf');
define('ML_IDEALO_LABEL_DIRECT_FULFILLMENT_TYPE', 'Shipping method');
define('ML_IDEALO_LABEL_DIRECT_TWO_MAN_HANDLING_FEE', 'Direktkauf Spedition - Delivery cost to placement location');
define('ML_IDEALO_LABEL_DIRECT_DISPOSAL_FEE', 'Direktkauf Spedition - Cost of old appliance pickup');
define('ML_IDEALO_OPTION_DIRECT_FULFILLMENTTYPE_SPEDITION', 'Spedition');
define('ML_IDEALO_OPTION_DIRECT_FULFILLMENTTYPE_PACKETDIENST', 'Parcel service');
define('ML_IDEALO_OPTION_DIRECT_FULFILLMENTTYPE_DOWNLOAD', 'Download');
define('ML_IDEALO_LABEL_DELIVERY_TIME_MANUAL', 'Flat rate (from right field)');
define('ML_IDEALO_INFO_DELIVERY_TIME', 'Please specify delivery times as precisely as possible. Online retailers are legally obliged to inform the consumer, based on the delivery time information, when the goods will arrive. As a result, the still widespread information such as &bdquo;ready to ship&ldquo; or &bdquo;available&ldquo; is no longer permitted. Likewise, no relativizing additions such as &bdquo;probably&ldquo; or &bdquo;usually&ldquo; may be used. Please therefore specify delivery times in working days where possible, e.g. &bdquo;Delivery in 1-3 working days&ldquo;.');
define('ML_IDEALO_LABEL_SHIPPING_CURRENCY', 'EUR');
define('ML_IDEALO_TEXT_APPLY_PRODUCTS_IMAGES', 'Maximum 3 product images');
define('ML_IDEALO_LABEL_ITEM_CONDITION_TYPE', 'Item condition');
define('ML_IDEALO_LABEL_ITEM_CONDITION', 'Specific condition');
define('ML_IDEALO_CONDITIONTYPE_NEW', 'New');
define('ML_IDEALO_CONDITIONTYPE_AS_NEW', 'As good as new');
define('ML_IDEALO_CONDITIONTYPE_REFURBISHED', 'Refurbished');
define('ML_IDEALO_CONDITIONTYPE_USED', 'Used');
define('ML_IDEALO_CONDITION_EXCELLENT', 'Excellent');
define('ML_IDEALO_CONDITION_VERY_GOOD', 'Very good');
define('ML_IDEALO_CONDITION_GOOD', 'Good');
define('ML_IDEALO_CONDITION_ACCEPTABLE', 'Acceptable');
define('ML_IDEALO_LABEL_FREE_RETURN_DAYS', 'Free returns (days)');
define('ML_IDEALO_LABEL_EEC_SPECTRUM', 'Energy efficiency spectrum');
define('ML_IDEALO_LABEL_EEC_EFFICIENCY_CLASS', 'Energy efficiency class');
define('ML_IDEALO_LABEL_EEC_LABEL_URL', 'Energy label URL');
define('ML_IDEALO_LABEL_EEC_DATA_SHEET_URL', 'Product data sheet URL');
define('ML_IDEALO_LABEL_EEC_VERSION', 'EEC version');
define('ML_IDEALO_PAYMENTMETHOD_OPTION_GROUPS', '
    {
        "PAYPAL": "PayPal",
        "CREDITCARD": "Credit card",
        "SOFORT": "Sofort&uuml;berweisung",
        "PRE": "payment in advance",
        "COD": "cash on delivery",
        "BANKENTER": "bank enter",
        "BILL": "bill",
        "GIROPAY": "Giropay",
        "CLICKBUY": "Click&Buy",
        "SKRILL": "Skrill"
    }
');
define('ML_IDEALO_ACTIVATE_CHECKOUT_POPUP_TITLE', 'idealo Direktkauf');
define('ML_IDEALO_ACTIVATE_CHECKOUT_POPUP_CONTENT', 'To use this feature, please activate idealo Direktkauf under "idealo Direktkauf".');
define('ML_IDEALO_ACTIVATE_CHECKOUT_Old_TOKEN_POPUP_TITLE', 'Switch to idealo Direktkauf Merchant Order API v2');
define('ML_IDEALO_ACTIVATE_CHECKOUT_Old_TOKEN_POPUP_CONTENT', 'Since 01/01/2021, magnalister supports the idealo Direktkauf Merchant Order API v2. The Merchant Order API v1 will be shut down soon.<br><br>Please generate a &ldquo;Client ID&rdquo; and a &ldquo;Client Password&rdquo; in your idealo Business Account and enter the data in the magnalister idealo configuration under &ldquo;Credentials&rdquo; -> &ldquo;idealo Direktkauf&rdquo;.<br><br>You can find instructions for the changeover in the info icon next to &ldquo;Use idealo Direktkauf&rdquo;.');

// ==================== Kelkoo ====================

define('ML_MODULE_KELKOO', 'kelkoo');
define('ML_KELKOO_SAME_PRODUCT_THERE', 'This item on kelkoo.de');


// ==================== Metro ====================

define('ML_METRO_LABEL_BUSINESSMODEL', 'ML_METRO_LABEL_BUSINESSMODEL');
define('ML_METRO_LABEL_FREIGHTFORWARDING', 'ML_METRO_LABEL_FREIGHTFORWARDING');
define('ML_METRO_LABEL_PROCESSINGTIME', 'ML_METRO_LABEL_PROCESSINGTIME');
define('ML_METRO_LABEL_MAXPROCESSINGTIME', 'ML_METRO_LABEL_MAXPROCESSINGTIME');
define('ML_METRO_LABEL_PROCESSINGTIME_HELP', 'ML_METRO_LABEL_PROCESSINGTIME_HELP');
define('ML_METRO_LABEL_MAXPROCESSINGTIME_HELP', 'ML_METRO_LABEL_MAXPROCESSINGTIME_HELP');
define('ML_METRO_LABEL_SHIPPINGPROFILE', 'ML_METRO_LABEL_SHIPPINGPROFILE');
define('ML_METRO_STOCK_FOR_METRO', 'ML_METRO_STOCK_FOR_METRO');
define('ML_METRO_LISTING_ID', 'ML_METRO_LISTING_ID');
define('ML_METRO_PRICE_SHOP_METRO', 'ML_METRO_PRICE_SHOP_METRO');
define('ML_METRO_PREPARE_PRODUCT_DESCRIPTION_INFO', 'ML_METRO_PREPARE_PRODUCT_DESCRIPTION_INFO');
define('ML_METRO_PREPARE_PRODUCT_IMAGES_INFO', 'ML_METRO_PREPARE_PRODUCT_IMAGES_INFO');
define('ML_METRO_PREPARE_PRODUCT_GTIN_INFO', 'ML_METRO_PREPARE_PRODUCT_GTIN_INFO');
define('ML_METRO_PREPARE_PRODUCT_MANUFACTURER_INFO', 'ML_METRO_PREPARE_PRODUCT_MANUFACTURER_INFO');
define('ML_METRO_PREPARE_PRODUCT_MPN_INFO', 'ML_METRO_PREPARE_PRODUCT_MPN_INFO');
define('ML_METRO_PREPARE_PRODUCT_BRAND_INFO', 'ML_METRO_PREPARE_PRODUCT_BRAND_INFO');
define('ML_METRO_PREPARE_PRODUCT_MSRP_INFO', 'ML_METRO_PREPARE_PRODUCT_MSRP_INFO');
define('ML_METRO_PREPARE_PRODUCT_KEY_FEATURE_INFO', 'ML_METRO_PREPARE_PRODUCT_KEY_FEATURE_INFO');
define('ML_METRO_PREPARE_PRODUCT_TITLE_INFO', 'ML_METRO_PREPARE_PRODUCT_TITLE_INFO');
define('ML_METRO_PREPARE_PRODUCT_SHORTDESCRIPTION_INFO', 'ML_METRO_PREPARE_PRODUCT_SHORTDESCRIPTION_INFO');
define('ML_METRO_PRICE_FOR_METRO', 'ML_METRO_PRICE_FOR_METRO');
define('ML_METRO_LABEL_TITLE', 'ML_METRO_LABEL_TITLE');
define('ML_METRO_PRODUCT_DETAILS', 'ML_METRO_PRODUCT_DETAILS');
define('ML_METRO_PRODUCT_TITLE', 'ML_METRO_PRODUCT_TITLE');
define('ML_METRO_PRODUCT_GENERALSETTINGS', 'ML_METRO_PRODUCT_GENERALSETTINGS');
define('ML_METRO_LABEL_SELECT_CATEGORY', 'ML_METRO_LABEL_SELECT_CATEGORY');
define('ML_METRO_PRODUCT_GTIN', 'ML_METRO_PRODUCT_GTIN');
define('ML_METRO_PRODUCT_MANUFACTURER', 'ML_METRO_PRODUCT_MANUFACTURER');
define('ML_METRO_PRODUCT_IMAGES', 'ML_METRO_PRODUCT_IMAGES');
define('ML_METRO_SHORTDESCRIPTION', 'ML_METRO_SHORTDESCRIPTION');
define('ML_METRO_PRODUCT_MPN', 'ML_METRO_PRODUCT_MPN');
define('ML_METRO_PRODUCT_BRAND', 'ML_METRO_PRODUCT_BRAND');
define('ML_METRO_PRODUCT_MSRP', 'ML_METRO_PRODUCT_MSRP');
define('ML_METRO_PRODUCT_KEYFEATURE', 'ML_METRO_PRODUCT_KEYFEATURE');
define('ML_METRO_STATUS_PRODUCT_IS_PENDING_DELETE', 'ML_METRO_STATUS_PRODUCT_IS_PENDING_DELETE');
define('ML_METRO_DELETED_OFFER_PURGE_INFO', 'ML_METRO_DELETED_OFFER_PURGE_INFO');
define('ML_METRO_STOCK_SHOP_METRO', 'ML_METRO_STOCK_SHOP_METRO');
define('ML_METRO_ERROR_GTIN', 'ML_METRO_ERROR_GTIN');
define('ML_MODULE_METRO', 'METRO');

// ==================== Otto ====================

define('ML_OTTO_PRODUCT_DETAILS', 'ML_OTTO_PRODUCT_DETAILS');
define('ML_OTTO_CATEGORY_ATTRIBUTES_INFO', 'ML_OTTO_CATEGORY_ATTRIBUTES_INFO');
define('ML_OTTO_CATEGORY_INDEPENDENT_ATTRIBUTES', 'ML_OTTO_CATEGORY_INDEPENDENT_ATTRIBUTES');
define('ML_OTTO_CATEGORY_INDEPENDENT_ATTRIBUTES_INFO', 'ML_OTTO_CATEGORY_INDEPENDENT_ATTRIBUTES_INFO');
define('ML_OTTO_CATEGORY_INDEPENDENT_ATTRIBUTES_REQUIRED', 'ML_OTTO_CATEGORY_INDEPENDENT_ATTRIBUTES_REQUIRED');
define('ML_OTTO_CATEGORY_INDEPENDENT_ATTRIBUTES_OTIONAL_INFO', 'ML_OTTO_CATEGORY_INDEPENDENT_ATTRIBUTES_OTIONAL_INFO');
define('ML_OTTO_LABEL_APPLY_PLEASE_SELECT', 'ML_OTTO_LABEL_APPLY_PLEASE_SELECT');
define('ML_OTTO_CATEGORY_INDEPENDENT_ATTRIBUTES_REQUIRED_INFO', 'ML_OTTO_CATEGORY_INDEPENDENT_ATTRIBUTES_REQUIRED_INFO');
define('ML_OTTO_CATEGORY_INDEPENDENT_ATTRIBUTES_OTIONAL', 'ML_OTTO_CATEGORY_INDEPENDENT_ATTRIBUTES_OTIONAL');
define('ML_OTTO_DELETED_OFFER_PURGE_INFO', 'ML_OTTO_DELETED_OFFER_PURGE_INFO');
define('ML_OTTO_CATEGORY_ATTRIBUTES', 'ML_OTTO_CATEGORY_ATTRIBUTES');
define('ML_OTTO_LABEL_MATCHING_OPTIONS', 'ML_OTTO_LABEL_MATCHING_OPTIONS');
define('ML_OTTO_LABEL_MATCHED_VALUES', 'ML_OTTO_LABEL_MATCHED_VALUES');
define('ML_OTTO_LABEL_OTTO_VALUE', 'ML_OTTO_LABEL_OTTO_VALUE');
define('ML_OTTO_LABEL_SHOP_VALUE', 'ML_OTTO_LABEL_SHOP_VALUE');
define('ML_OTTO_LABEL_OTTO_VALUES', 'ML_OTTO_LABEL_OTTO_VALUES');
define('ML_OTTO_LABEL_SHOP_VALUES', 'ML_OTTO_LABEL_SHOP_VALUES');
define('ML_OTTO_LABEL_PAGINATION_FIRST', 'ML_OTTO_LABEL_PAGINATION_FIRST');
define('ML_OTTO_LABEL_PAGINATION_LAST', 'ML_OTTO_LABEL_PAGINATION_LAST');
define('ML_OTTO_LABEL_PROCESSINGTIME', 'ML_OTTO_LABEL_PROCESSINGTIME');
define('ML_OTTO_LABEL_FREIGHTFORWARDING', 'ML_OTTO_LABEL_FREIGHTFORWARDING');
define('ML_OTTO_LABEL_SELECT_CATEGORY_PLACEHOLDER', 'ML_OTTO_LABEL_SELECT_CATEGORY_PLACEHOLDER');
define('ML_OTTO_LABEL_SELECT_CATEGORY_POPUP_WARNING', 'ML_OTTO_LABEL_SELECT_CATEGORY_POPUP_WARNING');
define('ML_OTTO_LABEL_SHIPPINGPROFILE', 'ML_OTTO_LABEL_SHIPPINGPROFILE');
define('ML_OTTO_STOCK_FOR_OTTO', 'ML_OTTO_STOCK_FOR_OTTO');
define('ML_OTTO_LISTING_ID', 'ML_OTTO_LISTING_ID');
define('ML_OTTO_PRICE_SHOP_OTTO', 'ML_OTTO_PRICE_SHOP_OTTO');
define('ML_OTTO_PREPARE_PRODUCT_DELIVERY', 'ML_OTTO_PREPARE_PRODUCT_DELIVERY');
define('ML_OTTO_PREPARE_PRODUCT_DELIVERY_TYPE', 'ML_OTTO_PREPARE_PRODUCT_DELIVERY_TYPE');
define('ML_OTTO_PREPARE_PRODUCT_DELIVERY_TIME', 'ML_OTTO_PREPARE_PRODUCT_DELIVERY_TIME');
define('ML_OTTO_PREPARE_PRODUCT_PARCEL', 'ML_OTTO_PREPARE_PRODUCT_PARCEL');
define('ML_OTTO_PREPARE_PRODUCT_DESCRIPTION_INFO', 'ML_OTTO_PREPARE_PRODUCT_DESCRIPTION_INFO');
define('ML_OTTO_PREPARE_PRODUCT_IMAGES_INFO', 'ML_OTTO_PREPARE_PRODUCT_IMAGES_INFO');
define('ML_OTTO_PREPARE_PRODUCT_FORWARDER_PREFERREDLOCATION', 'ML_OTTO_PREPARE_PRODUCT_FORWARDER_PREFERREDLOCATION');
define('ML_OTTO_PREPARE_PRODUCT_FORWARDER_CURBSIDE', 'ML_OTTO_PREPARE_PRODUCT_FORWARDER_CURBSIDE');
define('ML_OTTO_PREPARE_PRODUCT_GENERAL_SETTINGS', 'ML_OTTO_PREPARE_PRODUCT_GENERAL_SETTINGS');
define('ML_OTTO_PRODUCT_TITLE', 'ML_OTTO_PRODUCT_TITLE');
define('ML_OTTO_PREPARE_PRODUCT_TITLE_INFO', 'ML_OTTO_PREPARE_PRODUCT_TITLE_INFO');
define('ML_OTTO_PRODUCT_IMAGES', 'ML_OTTO_PRODUCT_IMAGES');
define('ML_OTTO_PRICE_FOR_OTTO', 'ML_OTTO_PRICE_FOR_OTTO');
define('ML_OTTO_LABEL_TITLE', 'ML_OTTO_LABEL_TITLE');
define('ML_OTTO_PRODUCT_GENERALSETTINGS', 'ML_OTTO_PRODUCT_GENERALSETTINGS');
define('ML_OTTO_LABEL_SELECT_CATEGORY', 'ML_OTTO_LABEL_SELECT_CATEGORY');
define('ML_OTTO_STATUS_PRODUCT_IS_CREATED', 'ML_OTTO_STATUS_PRODUCT_IS_CREATED');
define('ML_OTTO_STATUS_PRODUCT_IS_CREATING', 'ML_OTTO_STATUS_PRODUCT_IS_CREATING');
define('ML_OTTO_STATUS_PRODUCT_IS_PENDING_DELETE', 'ML_OTTO_STATUS_PRODUCT_IS_PENDING_DELETE');
define('ML_OTTO_STATUS_PRODUCT_IS_PENDING_CREATION', 'ML_OTTO_STATUS_PRODUCT_IS_PENDING_CREATION');
define('ML_OTTO_STATUS_PRODUCT_IS_PENDING_UPDATE', 'ML_OTTO_STATUS_PRODUCT_IS_PENDING_UPDATE');
define('ML_MATCH_OTTO_CARRIER_TO_SHIPPING_MODULE', 'ML_MATCH_OTTO_CARRIER_TO_SHIPPING_MODULE');
define('ML_OTTO_STOCK_SHOP_OTTO', 'ML_OTTO_STOCK_SHOP_OTTO');
define('ML_OTTO_ERROR_GTIN', 'ML_OTTO_ERROR_GTIN');
define('ML_OTTO_ERROR_CODE', 'OTTO Error Code');

// ==================== Preissuchmaschine ====================

define('ML_MODULE_PREISSUCHMASCHINE', 'preissuchmaschine.de');
define('ML_PREISSUCHMASCHINE_SAME_PRODUCT_THERE', 'This item on preissuchmaschine.de');

// ==================== Priceminister ====================

define('ML_PRICEMINISTER_UNIT_ATTRIBUTES', 'General Settings');
define('ML_MODULE_PRICEMINISTER', 'PriceMinister');
define('ML_PRICEMINISTER_CONDITION', 'Condition');
define('ML_PRICEMINISTER_PRICE', 'Price');
define('ML_PRICEMINISTER_DESCRIPTION', 'Description');
define('ML_PRICEMINISTER_PICTURE_SIZE', 'Maximum 10 images. Images should be at least 480x640 in resolution.');
define('ML_PRICEMINISTER_EAN', 'EAN');
define('ML_PRICEMINISTER_ERROR_EAN', 'Please specify an EAN');
define('ML_PRICEMINISTER_ERROR_ORDERSTATUS_AUTOACCEPTANCE', 'Please note: You have deacivated the automatic order confirmation. PriceMinister doesn&apos;t provide the shipping costs for not confirmed orders, therefore the PriceMinister orders will be created in your shop without shipping costs. We recommend to activate the automatic order confirmation.');
define('ML_PRICEMINISTER_ERROR_PRODUCTS_WITHDOUBLE_EAN_EXIST', 'Some of the EAN&apos;s are assigned to multiple products each.<br />
PriceMinister use EAN to matching products automatically, therefore a multiple assignments can cause wrong product matching.<br /><br />

Please change the EAN&apos;s, so that none of them is assigned to more than one item.');
define('ML_PRICEMINISTER_ERROR_TITLE', 'Please specify a title');
define('ML_PRICEMINISTER_ERROR_DESCRIPTION', 'Please specify an item description');
define('ML_PRICEMINISTER_INVENTORY_STATUS_PENDING_UPDATE', 'Updating the item');
define('ML_PRICEMINISTER_INVENTORY_STATUS_ACTIVE', 'Active');
define('ML_PRICEMINISTER_LABEL_LAST_REPORT', 'Last report from PriceMinister');
define('ML_PRICEMINISTER_INVENTORY_STATUS_PENDING_NEW', 'Creating the item');
define('ML_PRICEMINISTER_LABEL_NOT_MATCHED', 'do not match');
define('ML_PRICEMINISTER_SEARCH_BY_KW', 'Search by keawords');
define('ML_PRICEMINISTER_LABEL_PRICE', 'PriceMinister Price');
define('ML_PRICEMINISTER_LABEL_ITEM_ID', 'PriceMinister Item ID');
define('ML_PRICEMINISTER_LABEL_PRICEMINISTER_PRICE', 'Calculated price <small>(as configured)</small>');
define('ML_PRICEMINISTER_CURRENCY', 'EUR');
define('ML_PRICEMINISTER_LABEL_TITLE', 'PriceMinister Title');
define('ML_PRICEMINISTER_PRODUCT_DETAILS', 'Product Details');
define('ML_PRICEMINISTER_ITEM_NAME_TITLE', 'Title');
define('ML_PRICEMINISTER_SEARCH_BY_EAN', 'Search by EAN');
define('ML_PRICEMINISTER_SEARCH_BY_CATEGORY', 'Search by category');
define('ML_PRICEMINISTER_SEARCH_BY_MPPRODUCTID', 'Search by PriceMinister Item ID');
define('ML_PRICEMINISTER_MULTI_MATCHING', 'Multi matching');
define('ML_PRICEMINISTER_SUBCATEGORIES', 'PriceMinister subcategories');
define('ML_PRICEMINISTER_NOT_MATCHED_CATEGORY', 'In order to perform product matching for selected products, please first match category attributes in "Varianten Matching" tab for following categories:');
define('ML_PRICEMINISTER_TEXT_AUTOMATIC_MATCHING_CONFIRM', 'Please note: The automatic matching works by alignment of EAN&apos;s. It can happen that the items found on PriceMinister have worse pictures or descriptions, than your item. Therefore, the usage of automatic matching may give worse results than manual matching.<br/ ><br/ >
RedGecko GmbH takes  no responsibility for the correctness of the matching result.');
define('ML_PRICEMINISTER_TEXT_AUTOMATIC_MATCHING_DESC', 'The chosen items are processed automatically: Each item will be matched with an Item on PriceMinister with the same EAN, if found.<br/ ><br/ >
This requires that each of the chosen items has an EAN stored in the shop.');
define('ML_PRICEMINISTER_TEXT_AUTOMATIC_MATCHING_SUMMARY', '%d items have been matched<br/ ><br/ >
%d items could not be succesfully matched, %d of them because of multiple results.');
define('ML_PRICEMINISTER_TEXT_AUTOMATIC_MATCHING_SUMMARY_CATEGORIES', '<br/>You need to match this categories: %s.');
define('ML_PRICEMINISTER_DESCRIPTION_MAXLENGTH', 'Up to 4000 characters.');
define('ML_PRICEMINISTER_TEXT_CHECKIN_DELAY', 'Please note that it can take up to 2 hours for PriceMinister to fully process all uploads and removals.');
define('ML_PRICEMINISTER_TEXT_MANUALLY_MATCHING_DESC', 'Trying to match the chosen items on PriceMinister by EAN and title.<br /><br />
You will receive a detailed report about all matches, where you can choose which of them are correct.<br /><br />
The processing may take some time.');
define('ML_PRICEMINISTER_TITLE_MAXLENGTH', 'Title up to 200 characters');
define('ML_PRICEMINISTER_SINGLE_MATCHING', 'Single matching');
define('ML_PRICEMINISTER_UPLOAD_EXPLANATION', '<b>Note</b>:<br /><br />
Uploaded items are usually placed within one hour on PriceMinister. After that, you can see items on your PriceMinister management page.');
define('ML_STOCK_SHOP_STOCK_PRICEMINISTER', 'Stock quantity<br />Shop / PriceMinister');
define('ML_PRICEMINISTER_INVENTORY_STATUS', 'Status');

// ==================== Ricardo ====================

define('ML_RICARDO_ERROR_DESCRITPION', 'ML_RICARDO_ERROR_DESCRITPION');
define('ML_RICARDO_TEXT_REQUEST_TOKEN', 'ML_RICARDO_TEXT_REQUEST_TOKEN');
define('ML_RICARDO_ERROR_DATE', 'ML_RICARDO_ERROR_DATE');
define('ML_RICARDO_ARTICLES_FEE', 'ML_RICARDO_ARTICLES_FEE');
define('ML_RICARDO_ARTICLE_FEE_CALCULATING', 'Please note that ricardo.ch has generally limited every merchant to 100 simultaneous offers, however, ricardo.ch can customize this limit individually for every merchant. Prior to uploading, please check whether your products are exceeding this limit. At the earliest, you can check your error log 30 minutes after uploading.<br><br>Do you want to upload your products now?'
);
define('ML_RICARDO_ARTICLE_CONDITION', 'ML_RICARDO_ARTICLE_CONDITION');
define('ML_RICARDO_START_PRICE', 'ML_RICARDO_START_PRICE');
define('ML_RICARDO_AUCTION_HAS_BIDS_TOOLTIP', 'ML_RICARDO_AUCTION_HAS_BIDS_TOOLTIP');
define('ML_RICARDO_LABEL_LAST_REPORT', 'Last Ricardo report');
define('ML_RICARDO_AVAILABILITY_LABEL', 'ML_RICARDO_AVAILABILITY_LABEL');
define('ML_RICARDO_FIRST_PROMOTION', 'ML_RICARDO_FIRST_PROMOTION');
define('ML_RICARDO_BUTTON_TOKEN_NEW', 'ML_RICARDO_BUTTON_TOKEN_NEW');
define('ML_RICARDO_LABEL_TEXT', 'ML_RICARDO_LABEL_TEXT');
define('ML_RICARDO_BUYING_MODE', 'ML_RICARDO_BUYING_MODE');
define('ML_RICARDO_LANGUAGE_GERMAN', 'ML_RICARDO_LANGUAGE_GERMAN');
define('ML_RICARDO_CURRENCY', 'ML_RICARDO_CURRENCY');
define('ML_RICARDO_CUMULATIVE', 'ML_RICARDO_CUMULATIVE');
define('ML_RICARDO_DESCRIPTION', 'ML_RICARDO_DESCRIPTION');
define('ML_RICARDO_PRICE', 'ML_RICARDO_PRICE');
define('ML_RICARDO_EBAY_WRONG_TOKEN', 'ML_RICARDO_EBAY_WRONG_TOKEN');
define('ML_RICARDO_ERROR_CREATE_TOKEN_LINK_HEADLINE', 'ML_RICARDO_ERROR_CREATE_TOKEN_LINK_HEADLINE');
define('ML_RICARDO_ENABLE_BUY_NOW_PRICE_LABEL', 'ML_RICARDO_ENABLE_BUY_NOW_PRICE_LABEL');
define('ML_RICARDO_AFTER_DELETE', 'ML_RICARDO_AFTER_DELETE');
define('ML_RICARDO_END_TIME', 'ML_RICARDO_END_TIME');
define('ML_RICARDO_DAYS', 'ML_RICARDO_DAYS');
define('ML_RICARDO_ERROR_ARTICLE_FEE', 'ML_RICARDO_ERROR_ARTICLE_FEE');
define('ML_RICARDO_TITLE_MAXLENGTH', 'ML_RICARDO_TITLE_MAXLENGTH');
define('ML_RICARDO_ERROR_CATEGORY', 'ML_RICARDO_ERROR_CATEGORY');
define('ML_RICARDO_ERROR_TITLE', 'Please specify a title');
define('ML_RICARDO_ERROR_CREATE_TOKEN_LINK_TEXT', 'ML_RICARDO_ERROR_CREATE_TOKEN_LINK_TEXT');
define('ML_RICARDO_TEXT_TOKEN_NOT_AVAILABLE_YET', 'ML_RICARDO_TEXT_TOKEN_NOT_AVAILABLE_YET');
define('ML_RICARDO_ERROR_DESCRIPTION', 'Please specify an item description');
define('ML_RICARDO_ERROR_WARRANTY', 'ML_RICARDO_ERROR_WARRANTY');
define('ML_RICARDO_ERROR_GTIN', 'ML_RICARDO_ERROR_GTIN');
define('ML_RICARDO_ERROR_IMAGES', 'ML_RICARDO_ERROR_IMAGES');
define('ML_RICARDO_ERROR_INCREMENT', 'ML_RICARDO_ERROR_INCREMENT');
define('ML_RICARDO_ERROR_PAYMENT', 'ML_RICARDO_ERROR_PAYMENT');
define('ML_RICARDO_ERROR_PAYMENTDETAILS', 'ML_RICARDO_ERROR_PAYMENTDETAILS');
define('ML_RICARDO_ERROR_PRICE_SIGNAL', 'ML_RICARDO_ERROR_PRICE_SIGNAL');
define('ML_RICARDO_VARIATIONDETAILS_TEMPLATE', 'ML_RICARDO_VARIATIONDETAILS_TEMPLATE');
define('ML_RICARDO_ERROR_SHIPPING', 'ML_RICARDO_ERROR_SHIPPING');
define('ML_RICARDO_ERROR_START_PRICE', 'ML_RICARDO_ERROR_START_PRICE');
define('ML_RICARDO_INCREMENT', 'ML_RICARDO_INCREMENT');
define('ML_RICARDO_BUY_NOW_PRICE', 'ML_RICARDO_BUY_NOW_PRICE');
define('ML_RICARDO_LABEL_ITEM_ID', 'ML_RICARDO_LABEL_ITEM_ID');
define('ML_RICARDO_LABEL_BID_COUNT', 'ML_RICARDO_LABEL_BID_COUNT');
define('ML_RICARDO_LABEL_LANGUAGE_2', 'ML_RICARDO_LABEL_LANGUAGE_2');
define('ML_RICARDO_LANGUAGE', 'ML_RICARDO_LANGUAGE');
define('ML_RICARDO_LABEL_SHIPPINGTIME', 'ML_RICARDO_LABEL_SHIPPINGTIME');
define('ML_RICARDO_LABEL_DESCRIPTIONTEMPLATES', 'ML_RICARDO_LABEL_DESCRIPTIONTEMPLATES');
define('ML_RICARDO_LABEL_SYNC_PRICE', 'ML_RICARDO_LABEL_SYNC_PRICE');
define('ML_RICARDO_TEXT_PRICE', 'ML_RICARDO_TEXT_PRICE');
define('ML_RICARDO_LABEL_SYNC_QUANTITY', 'ML_RICARDO_LABEL_SYNC_QUANTITY');
define('ML_RICARDO_TEXT_QUANTITY', 'ML_RICARDO_TEXT_QUANTITY');
define('ML_RICARDO_LABEL_TEMPLATES', 'ML_RICARDO_LABEL_TEMPLATES');
define('ML_RICARDO_LABEL_NOTEMPLATES', 'ML_RICARDO_LABEL_NOTEMPLATES');
define('ML_RICARDO_LANGUAGE_FRENCH', 'ML_RICARDO_LANGUAGE_FRENCH');
define('ML_RICARDO_PRODUCT_DETAILS', 'ML_RICARDO_PRODUCT_DETAILS');
define('ML_RICARDO_MAX_RELIST_COUNT', 'ML_RICARDO_MAX_RELIST_COUNT');
define('ML_RICARDO_MAX_RELIST_COUNT_LABEL', 'ML_RICARDO_MAX_RELIST_COUNT_LABEL');
define('ML_RICARDO_MAX_RELIST_COUNT_UNLIMITED', 'ML_RICARDO_MAX_RELIST_COUNT_UNLIMITED');
define('ML_RICARDO_ITEM_NAME_TITLE', 'ML_RICARDO_ITEM_NAME_TITLE');
define('ML_RICARDO_PAYMENT_DETAILS', 'ML_RICARDO_PAYMENT_DETAILS');
define('ML_RICARDO_PAYMENT_DETAILS_LABEL', 'ML_RICARDO_PAYMENT_DETAILS_LABEL');
define('ML_RICARDO_PICTURE_PATH', 'ML_RICARDO_PICTURE_PATH');
define('ML_RICARDO_PICTURE', 'ML_RICARDO_PICTURE');
define('ML_RICARDO_SECOND_PROMOTION', 'ML_RICARDO_SECOND_PROMOTION');
define('ML_RICARDO_PROMOTION_COST', 'ML_RICARDO_PROMOTION_COST');
define('ML_RICARDO_SHIPPING_DETAILS', 'ML_RICARDO_SHIPPING_DETAILS');
define('ML_RICARDO_AVAILABILITY', 'ML_RICARDO_AVAILABILITY');
define('ML_RICARDO_START_DATE', 'ML_RICARDO_START_DATE');
define('ML_RICARDO_DURATION', 'ML_RICARDO_DURATION');
define('ML_RICARDO_SUBTITLE', 'ML_RICARDO_SUBTITLE');
define('ML_RICARDO_LABEL_LANGUAGE', 'ML_RICARDO_LABEL_LANGUAGE');
define('ML_RICARDO_SUBTITLE_MAXLENGTH', 'ML_RICARDO_SUBTITLE_MAXLENGTH');
define('ML_RICARDO_AUCTION_HAS_BIDS', 'ML_RICARDO_AUCTION_HAS_BIDS');
define('ML_RICARDO_TEXT_AFTER_UPLOAD', 'ML_RICARDO_TEXT_AFTER_UPLOAD');
define('ML_RICARDO_TEXT_APPLY_PRODUCTS_IMAGES', 'ML_RICARDO_TEXT_APPLY_PRODUCTS_IMAGES');
define('ML_RICARDO_TEXT_CHECKIN_DELAY', 'ML_RICARDO_TEXT_CHECKIN_DELAY');
define('ML_RICARDO_PRODUCTS_NOT_SYNCRONIZED', 'The marketplace is now validating your data. Please check the tab "Error-Log" after approximately 30 minutes for possible feedback.<br>Please note that ricardo.ch has availability limits and stock limits. You can not publish more than 100 active offers at the same time on ricardo.ch and the stock of each product cannot exceed 999 units. Please check the error log in addition to your ricardo account for corresponding information of exceeding limits.');
define('ML_RICARDO_TEXT_TOKEN_INVALID', 'ML_RICARDO_TEXT_TOKEN_INVALID');
define('ML_RICARDO_TEXT_TOKEN_EXPIRES_AT', 'ML_RICARDO_TEXT_TOKEN_EXPIRES_AT');
define('ML_RICARDO_WARRANTY', 'ML_RICARDO_WARRANTY');
define('ML_RICARDO_WARRANTY_REFERENCE', 'ML_RICARDO_WARRANTY_REFERENCE');

// ==================== Tradoria ====================

define('ML_MODULE_TRADORIA', 'Rakuten');
define('ML_TRADORIA_UPLOAD_EXPLANATION', 'ML_TRADORIA_UPLOAD_EXPLANATION');


// ==================== Twenga ====================

define('ML_MODULE_TWENGA', 'Twenga');
define('ML_TWENGA_SAME_PRODUCT_THERE', 'ML_TWENGA_SAME_PRODUCT_THERE');

// ==================== Yatego ====================

define('ML_YAGETO_ERROR_ACCESS_DENIED', 'The login details for Yatego appear to be incorrect: The
        magnalister server cannot establish a connection with the login details.
        Please check the login details stored in the configuration and
        correct them if necessary.');
define('ML_YAGETO_TEXT_SPECIAL_FILTER', 'Please pay attention: Yatego filters can affect the amount of successfull listings, just like your Yatego maximum quota for item-listings.');
define('ML_YAGETO_ERROR_CANNOT_DL_CATEGORIES', 'Yatego categories could not be imported from the Yatego server.');
define('ML_YAGETO_ERROR_CATEGORIES_NOT_IMPORTED_YET', 'Yatego categories have not been imported yet.');
define('ML_YATEGO_SAME_PRODUCT_THERE', 'This item at Yatego');
define('ML_MODULE_YATEGO', 'Yatego');
define('ML_MODULE_DAPARTO', 'Daparto');
define('ML_YATEGO_CATEGORY_MATCHING', 'Category Matching');
define('ML_YATEGO_ERROR_SAVING_INVALID_YATEGO_CATS', 'Request invalid (Yatego categories incorrect). Please retry the matching process.');
define('ML_YATEGO_ERROR_SAVING_INVALID_SHOP_CAT', 'Request invalid (shop category invalid). Please retry the matching process.');
define('ML_YATEGO_ERROR_SAVING_INVALID_YATEGO_CATS_ALL', 'Request invalid (all Yatego categories invalid). Please retry matching process.');
define('ML_YATEGO_ERROR_REQUEST_INVALID', 'Request invalid');
define('ML_YATEGO_HINT_HEADLINE_PURGE_CATEGORIES', 'Update Yatego Categories');
define('ML_YATEGO_TEXT_PURGE_CATEGORIES', 'Yatego categories are updated on the 1st of a month.<br /><br />
<b>Hint:</b> Yatego changes their categories occasionally. These categories will be unmatched and need to be matched again. Please click "OK" zu refresh the Yatego categories now.');
define('ML_YATEGO_LABEL_INVALID_CATEGORIES', 'Orphaned categories');
define('ML_YATEGO_LABEL_YATEGO_PRICE', 'My Yatego Price');
define('ML_YATEGO_LABEL_ORDER_ID', 'Yatego Order-Number');
define('ML_YATEGO_LABEL_PURGE_CATEGORIES', 'Update Yatego-Categories');
define('ML_YATEGO_LABEL_SELECTED_SHOP_CAT', 'Chosen Shop Categories');
define('ML_YATEGO_LABEL_SELECTED_YATEGO_CATS', 'Default Yatego Categories');
define('ML_YATEGO_LABEL_SHOP_CATEGORIES', 'Shop Categories');
define('ML_YATEGO_LABEL_YATEGO_CATEGORIES', 'Yatego Categories');
define('ML_YATEGO_MESSAGE_NOT_YET_SAVED', 'Yatego categoried have not been saved yet. Drop or continue?');
define('ML_YATEGO_MESSAGE_SELECT_SHOP_CAT_FIRST', 'Please select shop category first.');
define('ML_YATEGO_MESSAGE_ONLY_ONE_SUBCAT', 'Matching error: Please allocate a shop-category to only one sub-category of the middle-category.');
define('ML_YATEGO_ERROR_WHILE_SAVING', 'Saving process could not be executed. Please retry.');
define('ML_YATEGO_MESSAGE_SAVE_SELECT_SHOP_CAT_FIRST', 'Saving process can not be finished due to missing matching: Please match shop-category to Yatego-category first.');
define('ML_YATEGO_MESSAGE_MATCHING_SAVED', 'Matching saved successfully.');
define('ML_YATEGO_TEXT_DELETED_INVALID_CATEGORY_MATCHINGS', 'Yatego changed (some) categories. The affected categories have been deleted. Please match the following cateories again:');


/* {# Temu #} */
define('ML_MODULE_TEMU', 'Temu');
define('ML_TEMU_PRODUCT_PREPARE', 'Product Preparation');
define('ML_TEMU_NEW_ITEMS', 'Add New Products');
define('ML_TEMU_SHIPPINGLABEL', 'Shipping Labels');
define('ML_TEMU_SHIPPINGLABEL_UPLOAD', 'Upload');
define('ML_TEMU_SHIPPINGLABEL_OVERVIEW', 'Overview');
define('ML_TEMU_LABEL_PRODUCT_DATA', 'Product data');
define('ML_TEMU_LABEL_TITLE', 'Title');
define('ML_TEMU_LABEL_DESCRIPTION', 'Description');
define('ML_TEMU_LABEL_BULLETPOINTS', 'Bullet Points');
define('ML_TEMU_LABEL_SKU', 'SKU');
define('ML_TEMU_LABEL_EAN', 'EAN / GTIN');
define('ML_TEMU_LABEL_PRICE', 'Price');
define('ML_TEMU_LABEL_MSRP_PRICE', 'MSRP Price');
define('ML_TEMU_LABEL_MAIN_IMAGE', 'Main Image');
define('ML_TEMU_LABEL_IMAGES', 'Additional Images');
define('ML_TEMU_LABEL_PROCESSING_TIME', 'Processing Time (Days)');
define('ML_TEMU_LABEL_SHIPPING_TYPE', 'Shipping Type');
define('ML_TEMU_LABEL_COST_TEMPLATE', 'Cost Template');
define('ML_TEMU_LABEL_SHIPMENT_LIMIT_DAY', 'Shipment Limit (Days)');
define('ML_TEMU_LABEL_CATEGORY', 'Temu Category');
define('ML_TEMU_LABEL_VARIATION_THEME', 'Variation Theme');
define('ML_TEMU_LABEL_VARIATION_TITLE', 'Variation');
define('ML_TEMU_LABEL_VARIATION_ALL_OPTIONAL_NOTE', 'All variation attributes for this category are optional. However, you still need to select at least one variation attribute.');
define('ML_TEMU_LABEL_VARIATION_SPECDETAILS_REQUIRED', 'Please select at least one variation attribute.');
define('ML_TEMU_LABEL_FULFILLMENT_MODE', 'Fulfillment Mode');
define('ML_TEMU_LABEL_FULFILLMENT_AUTO', 'Auto (Temu buys shipping)');
define('ML_TEMU_LABEL_FULFILLMENT_SELF', 'Self-fulfilled (Seller ships)');
define('ML_TEMU_LABEL_WAREHOUSE', 'Warehouse');
define('ML_TEMU_LABEL_CARRIER', 'Carrier');
define('ML_TEMU_LABEL_TRACKING_NUMBER', 'Tracking Number');
define('ML_TEMU_LABEL_PACKAGE_WEIGHT', 'Package Weight');
define('ML_TEMU_LABEL_PACKAGE_LENGTH', 'Package Length');
define('ML_TEMU_LABEL_PACKAGE_WIDTH', 'Package Width');
define('ML_TEMU_LABEL_PACKAGE_HEIGHT', 'Package Height');
define('ML_TEMU_LABEL_LOGISTICS_TYPE', 'Logistics Type');
define('ML_TEMU_LABEL_REGION', 'Region');
define('ML_TEMU_LABEL_MALL_ID', 'Mall ID');
define('ML_TEMU_LABEL_TOKEN_EXPIRES', 'Token Expires');
define('ML_TEMU_LABEL_PRICE_SCOPE', 'Base Price Management');
define('ML_TEMU_STATUS_SCOPE_GRANTED', 'Granted');
define('ML_TEMU_STATUS_SCOPE_MISSING', 'Not granted');
define('ML_TEMU_HINT_SCOPE_CONSEQUENCE', 'Without it Temu rejects every price magnalister submits, so product prices cannot be synchronised and the price settings have no effect. Stock synchronisation is not affected.');
define('ML_TEMU_HINT_SCOPE_MISSING', 'Grant magnalister the "Base Price Management" permission in the authorisation settings of your Temu Seller Center, then disconnect here and connect again.');
define('ML_TEMU_BUTTON_TOKEN_REVOKE', 'Disconnect account');
define('ML_TEMU_REVOKE_CONFIRM_HEADLINE', 'Disconnect Temu account?');
define('ML_TEMU_REVOKE_CONFIRM_TEXT', 'The stored access data for this Temu account will be deleted. magnalister can no longer import orders or send products, prices and stock until you connect an account again.');
define('ML_TEMU_REVOKE_CONFIRM_IRREVERSIBLE', 'This cannot be undone. To continue selling on Temu you have to connect again, either with the same account or with a different one.');
define('ML_TEMU_ERROR_REVOKE_TOKEN_HEADLINE', 'Disconnecting failed');
define('ML_TEMU_ERROR_REVOKE_TOKEN_TEXT', 'The Temu account could not be disconnected. Please try again in a moment.');
define('ML_TEMU_ERROR_MISSING_SCOPE_HEADLINE', 'Authorisation refused: a permission is missing');
define('ML_TEMU_ERROR_MISSING_SCOPE_TEXT', 'The last authorisation did not include every permission magnalister needs, so it was not kept. Grant the missing permission to magnalister in your Temu Seller Center and connect again.');
define('ML_TEMU_LABEL_IMPORT_PENDING', 'Import Pending Orders');
define('ML_TEMU_LABEL_EMAIL_BLACKLISTING', 'Suppress Customer Emails');
define('ML_TEMU_LABEL_BUY_SHIPPING', 'Buy-Shipping Defaults');
define('ML_TEMU_LABEL_USE_BUY_SHIPPING', 'Use Buy Shipping');
define('ML_TEMU_HINT_USE_BUY_SHIPPING', 'Enable Temu Buy Shipping. When enabled, Temu purchases shipping labels automatically (Auto fulfillment). When disabled, you ship orders yourself (Self fulfillment).');
define('ML_TEMU_LABEL_BUYSHIPPING_WEIGHT', 'Default Weight');
define('ML_TEMU_HINT_BUYSHIPPING_WEIGHT', 'Default package weight for Buy Shipping label purchase.');
define('ML_TEMU_LABEL_BUYSHIPPING_WEIGHT_UNIT', 'Weight Unit');
define('ML_TEMU_LABEL_BUYSHIPPING_LENGTH', 'Default Length');
define('ML_TEMU_HINT_BUYSHIPPING_DIMENSIONS', 'Default package dimensions for Buy Shipping label purchase.');
define('ML_TEMU_LABEL_BUYSHIPPING_WIDTH', 'Default Width');
define('ML_TEMU_LABEL_BUYSHIPPING_HEIGHT', 'Default Height');
define('ML_TEMU_LABEL_BUYSHIPPING_DIMENSION_UNIT', 'Dimension Unit');
define('ML_TEMU_LABEL_BUYSHIPPING_SHIP_LATER', 'Ship Later');
define('ML_TEMU_HINT_BUYSHIPPING_SHIP_LATER', 'If enabled, shipment confirmation is delayed after the shipping label is purchased.');
define('ML_TEMU_LABEL_BUYSHIPPING_LOGISTICS_TYPE', 'Logistics Type');
define('ML_TEMU_HINT_BUYSHIPPING_LOGISTICS_TYPE', 'Select the logistics service type for Buy Shipping.');
define('ML_TEMU_LABEL_VAT', 'VAT');
define('ML_TEMU_LABEL_SHIPPING_PARCEL', 'Parcel');
define('ML_TEMU_LABEL_SHIPPING_FORWARDER', 'Forwarder');
define('ML_TEMU_CONFIG_ACCOUNT', 'Account');
define('ML_TEMU_CONFIG_PREPARE', 'Prepare');
define('ML_TEMU_CONFIG_PRICE_STOCK', 'Price & Stock');
define('ML_TEMU_CONFIG_ORDERS', 'Orders');
define('ML_TEMU_ERROR_TOKEN_EXPIRED', 'Your Temu API token has expired. Please reconnect your account.');
define('ML_TEMU_ERROR_TOKEN_EXPIRING', 'Your Temu API token will expire in %s days. Please renew it soon.');
define('ML_TEMU_ERROR_NOT_AUTHED', 'Not connected to Temu. Please connect your account in the configuration.');
define('ML_TEMU_ERROR_NO_CATEGORY', 'Please select a Temu category.');
define('ML_TEMU_ERROR_NO_TITLE', 'Please enter a product title.');
define('ML_TEMU_NOTICE_COMPLIANCE_FIELDS_ADDED', 'Temu asks for more compliance information in this category. The preparation was saved; the new fields are shown below. Fill them in and save again.');
define('ML_TEMU_BUTTON_UPLOAD_COMPLIANCE_ONLY', 'Upload compliance only');
define('ML_TEMU_CHECKIN_NOTE_ADD', 'Uploads the selected, prepared products to Temu with all their data: content, images, attributes, price, stock and compliance data. Products that are not on Temu yet are created, products already on Temu are updated.');
define('ML_TEMU_UPLOAD_COMPLIANCE_ONLY_INFO', 'Sends only the compliance data (GPSR, governance attributes, certificates, actual photos, user manual) of the selected products that are already on Temu. Content, price, stock and sale status stay unchanged. Use it when Temu asks for compliance information or has rejected it.');
define('ML_TEMU_COMPLIANCE_UPLOAD_HEADLINE', 'Sending compliance data');
define('ML_TEMU_CHECKIN_NOTICES_HEADLINE', 'Compliance notes');
define('ML_TEMU_VARMATCH_SAVE_FAILED', 'Saving the attribute matching failed &mdash; your changes have NOT been saved. Please try again.');
define('ML_TEMU_CONNECT_BUTTON', 'Connect to Temu');
define('ML_TEMU_DISCONNECT_BUTTON', 'Disconnect from Temu');
define('ML_TEMU_HINT_IMPORT_PENDING', 'If enabled, orders with status "Pending" (payment not yet confirmed) will also be imported.');
define('ML_TEMU_HINT_EMAIL_BLACKLISTING', 'If enabled, customer email addresses will be prefixed with "blacklisted-" to prevent your shop from sending emails to Temu customers.');
define('ML_TEMU_HINT_FULFILLMENT_MODE', 'Auto: Temu purchases shipping labels. Self: You ship the orders yourself.');
define('ML_TEMU_SHIPPING_UPLOAD_TITLE', 'Confirm Shipments');
define('ML_TEMU_SHIPPING_OVERVIEW_TITLE', 'Shipment Overview');
define('ML_TEMU_SHIPPING_CONFIRM', 'Confirm Shipment');
define('ML_TEMU_SHIPPING_SERVICE', 'Shipping Service');

// Shipping Label - Breadcrumb
define('ML_TEMU_SHIPPINGLABEL_UPLOAD_ORDERLIST', '1. Orders');
define('ML_TEMU_SHIPPINGLABEL_UPLOAD_FORM', '2. Package Details');
define('ML_TEMU_SHIPPINGLABEL_UPLOAD_SHIPPINGMETHOD', '3. Shipping Methods');
define('ML_TEMU_SHIPPINGLABEL_UPLOAD_SUMMARY', '4. Summary');

// Shipping Label - Order List columns
define('ML_TEMU_SHIPPINGLABEL_ORDERLIST_PURCHASEDATE', 'Import Date');
define('ML_TEMU_SHIPPINGLABEL_ORDERLIST_MORDERID', 'Temu Order ID');
define('ML_TEMU_SHIPPINGLABEL_ORDERLIST_SHOPORDERID', 'Shop Order ID');
define('ML_TEMU_SHIPPINGLABEL_ORDERLIST_PAYMENTTYPE', 'Payment Type');
define('ML_TEMU_SHIPPINGLABEL_ORDERLIST_PACKAGESN', 'Package SN');

// Shipping Label - Form columns
define('ML_TEMU_SHIPPINGLABEL_FORM_PRODUCTNAME', 'Product');
define('ML_TEMU_SHIPPINGLABEL_FORM_WEIGHT', 'Weight (kg)');
define('ML_TEMU_SHIPPINGLABEL_FORM_LENGTH', 'Length (cm)');
define('ML_TEMU_SHIPPINGLABEL_FORM_WIDTH', 'Width (cm)');
define('ML_TEMU_SHIPPINGLABEL_FORM_HEIGHT', 'Height (cm)');
define('ML_TEMU_SHIPPINGLABEL_FORM_SHIPPINGDATE', 'Shipping Date');
define('ML_TEMU_SHIPPINGLABEL_FORM_QUANTITY', 'Quantity');
define('ML_TEMU_SHIPPINGLABEL_FORM_SENT', 'Sent');
define('ML_TEMU_SHIPPINGLABEL_FORM_CARRIERNAME', 'Carrier');

// Shipping Label - Shipping Method columns
define('ML_TEMU_SHIPPINGLABEL_SHIPPINGMETHOD_AMOUNT', 'Price');
define('ML_TEMU_SHIPPINGLABEL_SHIPPINGMETHOD_ESTIMATE', 'Estimated Delivery');
define('ML_TEMU_SHIPPINGLABEL_SHIPPINGMETHOD_DELIVERYTIME', 'Delivery Time');

// Shipping Label - Summary columns
define('ML_TEMU_SHIPPINGLABEL_SUMMARY_RECEIVER', 'Order');
define('ML_TEMU_SHIPPINGLABEL_SUMMARY_SHIPPINGDATE', 'Shipping Date');
define('ML_TEMU_SHIPPINGLABEL_SUMMARY_WEIGHT', 'Weight');
define('ML_TEMU_SHIPPINGLABEL_SUMMARY_CARRIERNAME', 'Carrier');
define('ML_TEMU_SHIPPINGLABEL_SUMMARY_TOTALPRICE', 'Total Price');
define('ML_TEMU_SHIPPINGLABEL_SUMMARY_ESTIMATE', 'Estimated Delivery');

// Shipping Label - Overview columns
define('ML_TEMU_SHIPPINGLABEL_OVERVIEW_CREATEDDATE', 'Created');
define('ML_TEMU_SHIPPINGLABEL_OVERVIEW_SHIPPINGSTATUS', 'Status');
define('ML_TEMU_SHIPPINGLABEL_OVERVIEW_SENDERANDTRACKINGID', 'Carrier / Tracking');
define('ML_TEMU_SHIPPINGLABEL_OVERVIEW_COMMENT', 'Comment');
define('ML_TEMU_SHIPPINGLABEL_OVERVIEW_ERRORNOTE', 'Shipping label creation failed. Please check the error log.');
define('ML_TEMU_SHIPPINGLABEL_OVERVIEW_CANCELSHIPPINGLABEL', 'Shipment(s) cancelled successfully.');
define('ML_TEMU_SHIPPINGLABEL_OVERVIEW_DELETESHIPPINGLABEL', 'Shipment(s) deleted from list.');
define('ML_TEMU_SHIPPINGLABEL_OVERVIEW_DOWNLOADSHIPPINGLABEL', 'Download');

// Shipping Label - Popup
define('ML_TEMU_SHIPPINGLABEL_POPUP_AFTERCONFIRM', 'Shipping labels are being generated. Please check the Overview tab for status and download links.');
define('ML_TEMU_SHIPPINGLABEL_SHIPPINGMETHOD_NOSERVICE', 'Unfortunately, no suitable shipping method is available for these conditions.');

// Temu shipping label — isolated aliases of the Amazon label strings
define('ML_TEMU_SHIPPINGLABEL_CANCEL', ML_AMAZON_SHIPPINGLABEL_CANCEL);
define('ML_TEMU_SHIPPINGLABEL_CONFIRM', 'Create shipping label');
define('ML_TEMU_SHIPPINGLABEL_DELETE', ML_AMAZON_SHIPPINGLABEL_DELETE);
define('ML_TEMU_SHIPPINGLABEL_DOWNLOAD', ML_AMAZON_SHIPPINGLABEL_DOWNLOAD);
define('ML_TEMU_SHIPPINGLABEL_DOWNLOAD_TITLE', ML_AMAZON_SHIPPINGLABEL_DOWNLOAD_TITLE);
define('ML_TEMU_SHIPPINGLABEL_OVERVIEW_POPUP_AFTERCONFIRM_INFOCONTENT', ML_AMAZON_SHIPPINGLABEL_OVERVIEW_POPUP_AFTERCONFIRM_INFOCONTENT);
define('ML_TEMU_SHIPPINGLABEL_SUMMARY_STATISTIC', ML_AMAZON_SHIPPINGLABEL_SUMMARY_STATISTIC);
define('ML_TEMU_SHIPPINGLABEL_LABEL_TO_SELECTION_SELECT', ML_AMAZONSHIPPINGLABEL_LABEL_TO_SELECTION_SELECT);
define('ML_TEMU_SHIPPINGLABEL_LABEL_TO_SELECTION_SELECT_ADD_FILTERED', ML_AMAZONSHIPPINGLABEL_LABEL_TO_SELECTION_SELECT_ADD_FILTERED);
define('ML_TEMU_SHIPPINGLABEL_LABEL_TO_SELECTION_SELECT_ADD_PAGE', ML_AMAZONSHIPPINGLABEL_LABEL_TO_SELECTION_SELECT_ADD_PAGE);
define('ML_TEMU_SHIPPINGLABEL_LABEL_TO_SELECTION_SELECT_SUB_ALL', ML_AMAZONSHIPPINGLABEL_LABEL_TO_SELECTION_SELECT_SUB_ALL);
define('ML_TEMU_SHIPPINGLABEL_LABEL_TO_SELECTION_SELECT_SUB_PAGE', ML_AMAZONSHIPPINGLABEL_LABEL_TO_SELECTION_SELECT_SUB_PAGE);

define('ML_STOCK_SHOP_STOCK_TEMU', 'Stock <br />Shop / Temu');
define('ML_TEMU_PRODUCT_MATCHED_NO', 'Product not prepared');
define('ML_TEMU_PRODUCT_PREPARED_OK', 'Product prepared successfully');
define('ML_TEMU_PRODUCT_PREPARED_FAULTY', 'Product preparation has errors');
define('ML_TEMU_CANCELLATION_REASON', 'Cancellation Reason');

/* Temu Inventory */
define('ML_TEMU_PRICE_SHOP_TEMU', 'Shop Price / Temu Price<br>Shop Price (net) / Temu net price');
define('ML_TEMU_STOCK_FOR_TEMU', 'Temu Stock');
define('ML_TEMU_PRICE_FOR_TEMU', 'Temu Price');
define('ML_TEMU_NOTE_LABEL', 'Note');
define('ML_TEMU_STATUS_ACTIVE', 'Active');
define('ML_TEMU_STATUS_INACTIVE', 'Inactive');
define('ML_TEMU_STATUS_INCOMPLETE', 'Incomplete');
define('ML_TEMU_STATUS_DRAFT', 'Draft');
define('ML_TEMU_STATUS_DELETED', 'Deleted');

// FEAT-015: Inventory Status column — API DisplayStatus ids (localize the [inv_status_*] bracket keys)
define('ML_TEMU_INV_STATUS_LIVE_IMPORTED',        'Active');
define('ML_TEMU_INV_STATUS_LIVE',                 'Active');
define('ML_TEMU_INV_STATUS_CREATING',             'Uploading&hellip;');
define('ML_TEMU_INV_STATUS_CREATING_AUDIT',       'Temu auditing');
define('ML_TEMU_INV_STATUS_CREATING_PRICING',     'Temu reviewing pricing');
define('ML_TEMU_INV_STATUS_AUDITING',             'Auditing');
define('ML_TEMU_INV_STATUS_AUDIT_FAILED_DATA',    'Audit failed: data');
define('ML_TEMU_INV_STATUS_AUDIT_FAILED_PRICING', 'Audit failed: pricing');
define('ML_TEMU_INV_STATUS_DELETED',              'Deleted');
define('ML_TEMU_INV_STATUS_DELETED_BY_MERCHANT',  'Deleted on Temu');
define('ML_TEMU_INV_STATUS_DELETED_BY_PRICING',   'Deleted by Temu (pricing)');
define('ML_TEMU_INV_STATUS_DELISTED',             'Off-shelf');
define('ML_TEMU_INV_STATUS_DRAFT',                'Draft (Seller Center)');
define('ML_TEMU_INV_STATUS_ERROR',                'Error: imported row missing marketplace status');
define('ML_TEMU_INV_STATUS_FAILED',               'Upload failed');
define('ML_TEMU_INV_STATUS_HARD_DELETED',         'Permanently deleted');
define('ML_TEMU_INV_STATUS_INACTIVE',             'Inactive on Temu');
define('ML_TEMU_INV_STATUS_INCOMPLETE',           'Incomplete');
define('ML_TEMU_INV_STATUS_MAYBE_DELETED',        'Possibly deleted');
define('ML_TEMU_INV_STATUS_NOT_FOUND',            'Not found on marketplace');
define('ML_TEMU_INV_STATUS_PENDING_CREATION',     'Waiting for upload to Temu');
define('ML_TEMU_INV_STATUS_PENDING_UPDATE',       'Waiting for update');
define('ML_TEMU_INV_STATUS_SYNCING',              'Syncing marketplace status&hellip;');
define('ML_TEMU_INV_STATUS_UNKNOWN',              'Unknown');
define('ML_TEMU_INV_STATUS_UPDATING',             'Updating&hellip;');
define('ML_TEMU_INV_STATUS_WAITING',              'In queue');
define('ML_TEMU_INV_STATUS_PENDING_DELETION',     'Deletion pending');

// FEAT-015: Price badge under the Price column (parallel to the product status)
define('ML_TEMU_INV_PRICE_STATUS_PRICE_PENDING',  'Price update under review');
define('ML_TEMU_INV_PRICE_STATUS_PRICE_REJECTED', 'Price update rejected');

// Colour price of clothing variants (same price for every size of a colour)
define('ML_TEMU_PRICEALIGN_BADGE', 'Colour price %s (%s)'); // price, mode text
define('ML_TEMU_PRICEALIGN_MODE_HIGHEST', 'highest of the colour');
define('ML_TEMU_PRICEALIGN_MODE_LOWEST', 'lowest of the colour');
define('ML_TEMU_PRICEALIGN_BADGE_SIZES', 'Sizes of this colour on Temu: %s'); // SKU list
define('ML_TEMU_PRICEALIGN_NOTICES_HEADLINE', 'Notes');
define('ML_TEMU_PRICEALIGN_NOTICE_NOT_ALIGNED', 'The colour prices of %s were not aligned: %s. Each size keeps its own price.'); // product, reason
define('ML_TEMU_PRICEALIGN_REASON_CATEGORY_UNKNOWN', 'the type of Temu category %s is not known');
define('ML_TEMU_PRICEALIGN_REASON_INVENTORY', 'the Temu inventory could not be read');
define('ML_TEMU_PRICEALIGN_REASON_VARIANTS', 'the variants of the product could not be read');

define('ML_TEMU_NOTE_ACTIVE_AT_RISK', 'Active but at risk');
define('ML_TEMU_NOTE_CLOSE', 'Closed');
define('ML_TEMU_NOTE_BLOCK', 'Blocked');
define('ML_TEMU_NOTE_OUT_OF_STOCK', 'Out of Stock');
define('ML_TEMU_NOTE_PRICING_UNDER_ASSESSMENT', 'Pricing under assessment');
define('ML_TEMU_NOTE_AUDIT_IN_PROCESS', 'Audit in process');
define('ML_TEMU_NOTE_PRICING_FAILURE', 'Pricing failure');
define('ML_TEMU_NOTE_PRODUCT_TO_BE_COMPLETE', 'Product to be completed');
define('ML_TEMU_NOTE_DELETE_PRICE_TERMINATION', 'Deleted (price termination)');
define('ML_TEMU_DELETE_SELECTED_VARIANTS_HINT', 'Temu cannot delete individual variants. If you select only some variants of a product, those are taken off sale and hidden from buyers, while the remaining variants stay online. The product itself is deleted only when you select all of its variants.');
define('ML_TEMU_INVENTORY_IMPORT_PENDING', 'The inventory import is currently in progress. Please try again in a few minutes.');

/* Temu OAuth Authentication */
define('ML_TEMU_LABEL_SELECT_REGION', 'Select Region');
define('ML_TEMU_HINT_SELECT_REGION', 'Select the region where your Temu shop is registered. The token link will be generated based on this region.');
define('ML_TEMU_BUTTON_TOKEN_NEW', 'Request Token');
define('ML_TEMU_BUTTON_TOKEN_RENEW', 'Renew Token');
define('ML_TEMU_BUTTON_TOKEN_CONNECTED', 'Connected');
define('ML_TEMU_STATUS_CONNECTED', 'Successfully connected to Temu');
define('ML_TEMU_ERROR_CREATE_TOKEN_LINK_HEADLINE', 'Error creating token link');
define('ML_TEMU_ERROR_CREATE_TOKEN_LINK_TEXT', 'The token link could not be created. Please try again later.');

// Order-status cancel config (Temu supports only "Out of Stock" cancellations — mirrors v3)
define('ML_TEMU_ORDERSTATUS_CANCELLED_LABEL', 'Order cancelled due to out of stock with');
define('ML_TEMU_ORDERSTATUS_CANCELLED_DESC', '<h3>&#9888;&#65039; Important Notes on Temu Cancellations: </h3>
<p><strong>Supported Reasons:</strong> Magnalister currently only supports "Out of Stock" cancellations. To cancel an order due to Fraud or Wrong Address, please process it directly in your Temu Seller Center, as Temu requires you to upload evidence.</p>
<p><strong>"Out of Stock" Prerequisite:</strong> Before canceling an "Out of Stock" order here, Temu requires that the item be removed from your active sales list. We plan to automate this in a future update, but for now, please manually remove the product from your Temu sales list first before clicking cancel.</p>');


// Order status sync: mandatory fulfillment configuration (parity with v3)
define('ML_TEMU_CONFIG_ORDERSTATUS_INCOMPLETE_HEADING', 'Order status synchronization is active but the fulfillment configuration is incomplete. Shipping confirmations will NOT be transmitted to Temu until the following settings are configured:');
define('ML_TEMU_CONFIG_ORDERSTATUS_CARRIER_REQUIRED', 'Shipping carrier ("Carrier" in the self-fulfillment section) &mdash; required in every fulfillment mode.');
define('ML_TEMU_CONFIG_ORDERSTATUS_WAREHOUSE_REQUIRED', 'Warehouse ("Warehouse ID" in the general shipment settings).');
define('ML_TEMU_CONFIG_ORDERSTATUS_WAREHOUSE_UNAVAILABLE', 'Warehouse &mdash; the list could not be loaded from Temu. Please check the connection to your Temu account and reload the page.');
define('ML_TEMU_CONFIG_ORDERSTATUS_WAREHOUSE_NONE_IN_ACCOUNT', 'Warehouse &mdash; this Temu account has no warehouse yet. Please create one in the Temu Seller Center first.');
define('ML_TEMU_WAREHOUSE_GROUP_OTHER_COUNTRY', 'Other countries');
define('ML_TEMU_CONFIG_ORDERSTATUS_LOGISTICSTYPE_REQUIRED', 'Buy-Shipping logistics type ("Preferred Logistics Type") &mdash; required while Buy Shipping is enabled.');

// Amazon: confirmation shown before the FBA VID report VAT option is switched on
define('ML_AMAZON_FBA_VIDR_CONFIRM', '<p><b>VAT data for FBA orders (VID report)</b></p><p>Prerequisite: the Amazon VCS program must be activated in your Seller Central.</p><p>For FBA orders, Amazon usually delivers the order data without any VAT information. The actual tax rates, the buyer&rsquo;s VAT ID and the company name are only contained in the VAT Invoice Data Report (VIDR), which Amazon provides with a delay.</p><p>With this option, magnalister retrieves the VID report automatically. An FBA order is only released for import once the matching report data has arrived; the tax data from it is then applied to the order.</p><p><b>Important:</b></p><ul><li>If VCS is not activated in your Seller Central, Amazon produces no VID report.</li><li>The import of an FBA order is delayed until Amazon delivers the report data.</li><li>If no VID data is available after 48 hours, the order is imported anyway &ndash; then without the tax data from the report.</li><li>The option affects FBA orders (AFN) only, not self-fulfilled orders (MFN).</li></ul><p>Do you want to activate the automatic retrieval of the VID report data?</p>');
define('ML_AMAZON_FBA_VIDR_ACTIVATE_BUTTON', 'Activate');

// Global configuration, "Estimation of Variations": option labels for Gambio GX 4.5 and newer
define('ML_GLOBAL_CONFIG_OPTIONS_GAMBIO45_ATTRIBUTES', 'use additional options');
define('ML_GLOBAL_CONFIG_OPTIONS_GAMBIO45_PROPERTIES', 'use Gambio variants');
define('ML_GLOBAL_CONFIG_OPTIONS_GAMBIO45_DESC', 'Depending on the selection, either Gambio additional options (formerly &quot;attributes&quot;) or Gambio variants (formerly &quot;properties&quot;) are used to determine Item variations.<br /><br />
				      <strong>We strongly recommend using Gambio variants.</strong> Since Gambio GX 4.5, additional options lack some fields that the former attributes still had, among them the EAN and the base price. This information can then not be transferred to the marketplaces.<br /><br />
				      <strong>Caution!</strong> The synchronisation of stocks and prices for Variations depends on this setting. Please <strong>don\'t change this setting</strong> if you have already uploaded Variation items via magnalister. Otherwise, the synchronisation won\'t work for the "old" items.');
