<?php
/**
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
 * (c) 2010 - 2026 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

$queries = array();
$functions = array();

/**
 * Index for lookups by article number in magnalister_ebay_properties.
 *
 * With general.keytype = artNr the eBay module reads and deletes prepare rows by
 * (mpID, products_model). The existing UniqueEntry key (mpID, products_id, products_model)
 * only helps with mpID there, so every such query scanned all rows of the marketplace.
 * Saving a bulk preparation does this once per item.
 */
function ebay_add_index_mpid_products_model() {
    $oDB = MagnaDB::gi();

    if (!$oDB->tableExists(TABLE_MAGNA_EBAY_PROPERTIES)) {
        return;
    }

    $aIndexes = $oDB->fetchArray('SHOW INDEX FROM `'.TABLE_MAGNA_EBAY_PROPERTIES.'`');
    if (is_array($aIndexes)) {
        foreach ($aIndexes as $aIndex) {
            if ($aIndex['Key_name'] == 'mpID_products_model') {
                return;
            }
        }
    }

    $oDB->query('ALTER TABLE `'.TABLE_MAGNA_EBAY_PROPERTIES.'` ADD INDEX `mpID_products_model` (`mpID`, `products_model`)');
}

$functions[] = 'ebay_add_index_mpid_products_model';
