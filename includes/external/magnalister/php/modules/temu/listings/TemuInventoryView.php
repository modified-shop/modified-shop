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
 * (c) 2010 - 2026 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');
require_once(DIR_MAGNALISTER_MODULES.'magnacompatible/listings/MagnaCompatibleInventoryView.php');
require_once(DIR_MAGNALISTER_MODULES.'temu/classes/TemuVariantPriceAlignment.php');

class TemuInventoryView extends MagnaCompatibleInventoryView {

    /** @var bool True when the API signalled that an inventory import is queued. */
    protected $bImportPending = false;

    public function __construct($settings = array()) {
        parent::__construct($settings);
        $this->saveDeletedLocally = false;
    }

    /**
     * Otto-style batch data preparation.
     * Fetches inventory from API, enriches with shop prices/quantities/titles via batch SQL.
     */
    public function prepareInventoryData() {
        global $magnaConfig;

        $aGetInventoryResult = $this->getInventory();

        // Check import-pending flag from API
        if ($aGetInventoryResult !== false && !empty($aGetInventoryResult['IMPORT_PENDING'])) {
            $this->bImportPending = true;
        }

        if (($aGetInventoryResult === false) || empty($aGetInventoryResult['DATA'])) {
            return;
        }

        $this->renderableData = $aGetInventoryResult['DATA'];
        $language = $magnaConfig['db'][$this->magnasession['mpID']]['temu.lang'];

        // Collect unique SKUs for batch query
        $SKUarr = array();
        foreach ($this->renderableData as $item) {
            $SKUarr[] = $item['SKU'];
        }
        $SKUarr = array_unique($SKUarr);

        // Handle character encoding (utf8mb3/mb4 normalization)
        $character_set_client = MagnaDB::gi()->mysqlVariableValue('character_set_client');
        $character_set_system = MagnaDB::gi()->mysqlVariableValue('character_set_system');
        if (('utf8mb3' == $character_set_client) || ('utf8mb4' == $character_set_client)) {
            $character_set_client = 'utf8';
        }
        if (('utf8mb3' == $character_set_system) || ('utf8mb4' == $character_set_system)) {
            $character_set_system = 'utf8';
        }
        if (('utf8' == $character_set_system) && ('utf8' != $character_set_client)) {
            arrayEntitiesToLatin1($SKUarr);
        }

        // Build escaped SKU list for SQL
        $SKUlist = '';
        foreach ($SKUarr as $currentSKU) {
            $SKUlist .= ", '".MagnaDB::gi()->escape($currentSKU)."'";
        }
        $SKUlist = ltrim($SKUlist, ', ');

        if (!empty($SKUlist)) {
            // Batch query: simple products
            if ('artNr' == getDBConfigValue('general.keytype', '0')) {
                $ShopDataForSimpleItems = MagnaDB::gi()->fetchArray('
                    SELECT DISTINCT p.products_model SKU, p.products_id products_id,
                           CAST(p.products_quantity AS SIGNED) ShopQuantity, p.products_price ShopPrice,
                           pd.products_name ShopTitle
                      FROM '.TABLE_PRODUCTS.' p, '.TABLE_PRODUCTS_DESCRIPTION.' pd
                     WHERE p.products_id=pd.products_id
                           AND pd.language_id='.$language.'
                           AND p.products_model IN ('.$SKUlist.')
                ');
            } else {
                $ShopDataForSimpleItems = MagnaDB::gi()->fetchArray('
                    SELECT DISTINCT CONCAT(\'ML\',p.products_id) SKU, p.products_id products_id,
                           CAST(p.products_quantity AS SIGNED) ShopQuantity, p.products_price ShopPrice,
                           pd.products_name ShopTitle
                      FROM '.TABLE_PRODUCTS.' p, '.TABLE_PRODUCTS_DESCRIPTION.' pd
                     WHERE p.products_id=pd.products_id
                           AND pd.language_id='.$language.'
                           AND CONCAT(\'ML\',p.products_id) IN ('.$SKUlist.')
                ');
                $ShopDataForSimpleItems2 = MagnaDB::gi()->fetchArray('
                    SELECT DISTINCT p.products_id SKU, p.products_id products_id,
                           CAST(p.products_quantity AS SIGNED) ShopQuantity, p.products_price ShopPrice,
                           pd.products_name ShopTitle
                      FROM '.TABLE_PRODUCTS.' p, '.TABLE_PRODUCTS_DESCRIPTION.' pd
                     WHERE p.products_id=pd.products_id
                           AND pd.language_id='.$language.'
                           AND p.products_id IN ('.$SKUlist.')
                ');
                if (!empty($ShopDataForSimpleItems2)) {
                    $ShopDataForSimpleItems = array_merge($ShopDataForSimpleItems, $ShopDataForSimpleItems2);
                }
            }

            // Batch query: variation products
            if (getDBConfigValue('general.options', '0', 'old') == 'gambioProperties') {
                if ('artNr' == getDBConfigValue('general.keytype', '0')) {
                    $selectSku = "CONCAT(p.products_model, '-', ppc.combi_model)";
                    $ShopDataForVariationItems = MagnaDB::gi()->fetchArray("
                        SELECT DISTINCT ".$selectSku." AS SKU,
                               ".$selectSku." AS SKUDeprecated,
                               ppc.products_id AS products_id, '' AS variation_attributes,
                               CAST(ppc.combi_quantity AS SIGNED) AS ShopQuantity,
                               ppc.combi_price + p.products_price AS ShopPrice,
                               pd.products_name AS ShopTitle
                          FROM products_properties_combis ppc, ".TABLE_PRODUCTS." p, ".TABLE_PRODUCTS_DESCRIPTION." pd
                         WHERE     ppc.products_id = p.products_id
                               AND ppc.products_id = pd.products_id
                               AND pd.language_id = '$language'
                               AND ".$selectSku." IN (".$SKUlist.")");
                } else {
                    $ShopDataForVariationItems = array();
                    foreach ($SKUarr as $sku) {
                        $combisId = magnaSKU2aID($sku, false, true);
                        $ShopDataForVariationItems[] = MagnaDB::gi()->fetchRow("
                            SELECT '$sku' AS SKU, '$sku' AS SKUDeprecated,
                                   ppc.products_id AS products_id, '' AS variation_attributes,
                                   CAST(ppc.combi_quantity AS SIGNED) AS ShopQuantity,
                                   ppc.combi_price + p.products_price AS ShopPrice,
                                   pd.products_name AS ShopTitle
                              FROM products_properties_combis ppc, ".TABLE_PRODUCTS." p, ".TABLE_PRODUCTS_DESCRIPTION." pd
                             WHERE ppc.products_id=p.products_id
                                   AND ppc.products_id=pd.products_id
                                   AND pd.language_id='$language'
                                   AND ppc.products_properties_combis_id = '$combisId'");
                    }
                }
            } else {
                $aSkusWithExistingMaster = array();
                foreach ($this->renderableData as $item) {
                    if ((int)magnaSKU2pID(empty($item['MasterSKU']) ? $item['SKU'] : $item['MasterSKU']) !== 0) {
                        $aSkusWithExistingMaster[] = MagnaDB::gi()->escape($item['SKU']);
                    }
                }
                if (empty($aSkusWithExistingMaster)) {
                    $ShopDataForVariationItems = array();
                } else {
                    if (('utf8' == $character_set_system) && ('utf8' != $character_set_client)) {
                        arrayEntitiesToLatin1($aSkusWithExistingMaster);
                    }
                    $sSkusWithExistingMaster = '"'.implode('", "', $aSkusWithExistingMaster).'"';
                    $ShopDataForVariationItems = MagnaDB::gi()->fetchArray('
                        SELECT DISTINCT v.'.mlGetVariationSkuField().' AS SKU, v.variation_products_model AS SKUDeprecated,
                            v.products_id products_id, variation_attributes,
                            CAST(v.variation_quantity AS SIGNED) ShopQuantity, v.variation_price + p.products_price ShopPrice, pd.products_name ShopTitle
                        FROM '.TABLE_MAGNA_VARIATIONS.' v, '.TABLE_PRODUCTS.' p, '.TABLE_PRODUCTS_DESCRIPTION.' pd
                        WHERE v.products_id=p.products_id
                            AND v.products_id=pd.products_id
                            AND pd.language_id='.$language.'
                            AND (
                                    v.'.mlGetVariationSkuField().' IN ('.$sSkusWithExistingMaster.')
                                    OR v.variation_products_model IN ('.$sSkusWithExistingMaster.')
                            )
                    ');
                }
            }

            // Merge into lookup by SKU
            $ShopDataForItemsBySKU = array();
            foreach ($ShopDataForSimpleItems as $ShopDataForSimpleItem) {
                $ShopDataForItemsBySKU[$ShopDataForSimpleItem['SKU']] = $ShopDataForSimpleItem;
                unset($ShopDataForItemsBySKU[$ShopDataForSimpleItem['SKU']]['SKU']);
                $ShopDataForItemsBySKU[$ShopDataForSimpleItem['SKU']]['ShopVarText'] = '';
            }
            foreach ($ShopDataForVariationItems as &$ShopDataForVariationItem) {
                if (('utf8' == $character_set_system) && ('utf8' != $character_set_client)) {
                    $ShopDataForVariationItem['SKU'] = utf8_encode($ShopDataForVariationItem['SKU']);
                }
                $ShopDataForItemsBySKU[$ShopDataForVariationItem['SKU']] = $ShopDataForVariationItem;
                unset($ShopDataForItemsBySKU[$ShopDataForVariationItem['SKU']]['SKU']);
                $ShopDataForItemsBySKU[$ShopDataForVariationItem['SKUDeprecated']] = &$ShopDataForItemsBySKU[$ShopDataForVariationItem['SKU']];
            }
        } else {
            $ShopDataForItemsBySKU = array();
        }

        // Enrich each inventory item with shop data
        foreach ($this->renderableData as &$item) {
            // Parse marketplace title from ProductData JSON
            $itemProductData = json_decode($item['ProductData'], true);
            if (is_array($itemProductData) && isset($itemProductData[0]['Title'])) {
                $item['MarketplaceTitle'] = $itemProductData[0]['Title'];
            } elseif (is_array($itemProductData) && isset($itemProductData['productName'])) {
                $item['MarketplaceTitle'] = $itemProductData['productName'];
            } else {
                $item['MarketplaceTitle'] = '---';
            }
            $item['MarketplaceTitleShort'] = (mb_strlen($item['MarketplaceTitle'], 'UTF-8') > $this->settings['maxTitleChars'] + 2)
                ? (fixHTMLUTF8Entities(mb_substr($item['MarketplaceTitle'], 0, $this->settings['maxTitleChars'], 'UTF-8')).'&hellip;')
                : fixHTMLUTF8Entities($item['MarketplaceTitle']);

            // Parse timestamps
            $item['DateAdded'] = isset($item['DateAdded']) ? strtotime($item['DateAdded']) : 0;
            $item['LastSync'] = isset($item['DateUpdated']) ? strtotime($item['DateUpdated']) : 0;

            // Enrich with shop data
            if (isset($ShopDataForItemsBySKU[$item['SKU']])) {
                $item['ProductsID'] = $ShopDataForItemsBySKU[$item['SKU']]['products_id'];
                $item['ShopQuantity'] = $ShopDataForItemsBySKU[$item['SKU']]['ShopQuantity'];
                $item['ShopPrice'] = $ShopDataForItemsBySKU[$item['SKU']]['ShopPrice'];
                $item['Title'] = $ShopDataForItemsBySKU[$item['SKU']]['ShopTitle'];
                $item['TitleShort'] = (mb_strlen($item['Title'], 'UTF-8') > $this->settings['maxTitleChars'] + 2)
                    ? (fixHTMLUTF8Entities(mb_substr($item['Title'], 0, $this->settings['maxTitleChars'], 'UTF-8')).'&hellip;')
                    : (fixHTMLUTF8Entities($item['Title']));
                $item['ShopVarText'] = isset($ShopDataForItemsBySKU[$item['SKU']]['ShopVarText'])
                    ? $ShopDataForItemsBySKU[$item['SKU']]['ShopVarText']
                    : '&nbsp;';
            } else {
                $item['ShopQuantity'] = $item['ShopPrice'] = $item['Title'] = $item['TitleShort'] = '&mdash;';
                $item['ShopVarText'] = '&nbsp;';
                $item['ProductsID'] = 0;
            }
        }
        unset($item);

        $this->addPriceAlignments();
    }

    /**
     * Colour price of clothing sizes: builds the colour groups once per master of the page
     * and stores the badge data in the rows whose price the alignment overrides
     * ($item['PriceAlignment']). Nothing is loaded while the setting is off. A failing
     * build only drops the badge.
     */
    protected function addPriceAlignments() {
        if (empty($this->renderableData) || !is_array($this->renderableData)) {
            return;
        }
        try {
            $oAlignment = $this->createPriceAlignment();
            $sMode = $oAlignment->getMode();
            if ($sMode === TemuPriceAlignment::MODE_DISABLED) {
                return;
            }
            $aGroupsByMaster = array();
            foreach (array_keys($this->renderableData) as $mKey) {
                $aRow = $this->renderableData[$mKey];
                $pID = isset($aRow['ProductsID']) ? (int)$aRow['ProductsID'] : 0;
                if ($pID <= 0 || !isset($aRow['SKU'])) {
                    continue;
                }
                if (!array_key_exists($pID, $aGroupsByMaster)) {
                    $aGroupsByMaster[$pID] = $this->loadAlignedPrices($oAlignment, $pID);
                }
                $aBadge = self::alignmentBadgeData($aGroupsByMaster[$pID], $aRow['SKU']);
                if ($aBadge !== null) {
                    $aBadge['mode'] = $sMode;
                    $this->renderableData[$mKey]['PriceAlignment'] = $aBadge;
                }
            }
        } catch (MagnaException $oEx) {
            $oEx->setCriticalStatus(false);
        } catch (Exception $oEx) {
            // the badge is optional
        } catch (Throwable $oEx) {
            // the badge is optional
        }
    }

    /**
     * @return TemuVariantPriceAlignment
     */
    protected function createPriceAlignment() {
        return new TemuVariantPriceAlignment($this->mpID);
    }

    /**
     * @param TemuVariantPriceAlignment $oAlignment
     * @param int $pID master products_id
     * @return array see TemuVariantPriceAlignment::getAlignedPrices(); array() on any error
     */
    protected function loadAlignedPrices($oAlignment, $pID) {
        try {
            $aGroup = $oAlignment->getAlignedPrices($pID);
            if (!is_array($aGroup) || $oAlignment->isUnresolved($pID)) {
                return array();
            }
            return $aGroup;
        } catch (MagnaException $oEx) {
            $oEx->setCriticalStatus(false);
        } catch (Exception $oEx) {
            // no badge for this master
        } catch (Throwable $oEx) {
            // no badge for this master
        }
        return array();
    }

    /**
     * Badge data of a row: only for a SKU whose price the alignment overrides.
     *
     * @param array $aGroup aligned prices of the master (getAlignedPrices())
     * @param string $sSku SKU of the inventory row
     * @return array|null array('aligned' => float, 'sizes' => string[] the SKUs of the
     *                    colour on Temu); null: no badge
     */
    public static function alignmentBadgeData($aGroup, $sSku) {
        if (!is_array($aGroup) || empty($aGroup)) {
            return null;
        }
        // the Temu row can spell the SKU differently from the shop
        $sKey = TemuVariantPriceAlignment::findSku($aGroup, $sSku);
        if ($sKey === null || !is_array($aGroup[$sKey]) || empty($aGroup[$sKey]['overridden'])) {
            return null;
        }
        $aOwn = $aGroup[$sKey];
        if (!isset($aOwn['aligned']) || !is_numeric($aOwn['aligned']) || (float)$aOwn['aligned'] <= 0
            || !isset($aOwn['colourKey'])
        ) {
            return null;
        }
        $aSizes = array();
        foreach ($aGroup as $mSku => $aEntry) {
            if (is_array($aEntry) && !empty($aEntry['onTemu']) && isset($aEntry['colourKey'])
                && $aEntry['colourKey'] === $aOwn['colourKey']
            ) {
                $aSizes[] = (isset($aEntry['temuSku']) && (string)$aEntry['temuSku'] !== '')
                    ? (string)$aEntry['temuSku']
                    : (string)$mSku;
            }
        }
        return array('aligned' => round((float)$aOwn['aligned'], 2), 'sizes' => $aSizes);
    }

    /**
     * Colour price badge of a row, '' when it has none. Never throws.
     *
     * @param array $item
     * @return string
     */
    protected function getAlignmentBadge($item) {
        if (empty($item['PriceAlignment']) || !is_array($item['PriceAlignment'])) {
            return '';
        }
        try {
            $aBadge = $item['PriceAlignment'];
            $sCurrency = isset($item['Currency']) ? $item['Currency'] : $this->mpCurrency;
            $sPrice = $this->simplePrice->setPriceAndCurrency($aBadge['aligned'], $sCurrency)->format();
            return self::renderAlignmentBadge($sPrice, isset($aBadge['mode']) ? $aBadge['mode'] : '',
                isset($aBadge['sizes']) ? $aBadge['sizes'] : array());
        } catch (Exception $oEx) {
            return '';
        } catch (Throwable $oEx) {
            return '';
        }
    }

    /**
     * @param string $sPriceHtml formatted price (HTML)
     * @param string $sMode TemuPriceAlignment::MODE_*
     * @param string[] $aSizes SKUs of the colour on Temu (plain text)
     * @return string badge HTML; the SKUs are escaped
     */
    public static function renderAlignmentBadge($sPriceHtml, $sMode, $aSizes) {
        if ($sMode === TemuPriceAlignment::MODE_LOWEST) {
            $sModeText = defined('ML_TEMU_PRICEALIGN_MODE_LOWEST') ? ML_TEMU_PRICEALIGN_MODE_LOWEST : 'lowest of the colour';
        } else {
            $sModeText = defined('ML_TEMU_PRICEALIGN_MODE_HIGHEST') ? ML_TEMU_PRICEALIGN_MODE_HIGHEST : 'highest of the colour';
        }
        $sBadge = defined('ML_TEMU_PRICEALIGN_BADGE') ? ML_TEMU_PRICEALIGN_BADGE : 'Colour price %s (%s)';
        $sText = sprintf($sBadge, $sPriceHtml, $sModeText);

        $sTitle = '';
        if (is_array($aSizes) && !empty($aSizes)) {
            $sSizes = defined('ML_TEMU_PRICEALIGN_BADGE_SIZES') ? ML_TEMU_PRICEALIGN_BADGE_SIZES : 'Sizes of this colour on Temu: %s';
            // the runtime text can hold entities: plain text first, then escape it once
            $sSizes = html_entity_decode($sSizes, ENT_QUOTES, 'UTF-8');
            $aPlain = array();
            foreach ($aSizes as $mSize) {
                $aPlain[] = (string)$mSize;
            }
            $sTitle = ' title="'.self::escapeAttribute(sprintf($sSizes, implode(', ', $aPlain))).'"';
        }
        return '<div class="ml-temu-price-badge ml-temu-pricealign-badge" style="margin-top:3px;font-size:11px;color:#2c6fbb;"'
            .$sTitle.'>'.$sText.'</div>';
    }

    /**
     * @param string $sText plain text, UTF-8 or Latin-1
     * @return string the text escaped for an HTML attribute
     */
    protected static function escapeAttribute($sText) {
        $sText = (string)$sText;
        $sOut = htmlspecialchars($sText, ENT_QUOTES, 'UTF-8');
        if ($sOut === '' && $sText !== '') {
            // not valid UTF-8: the shop text is Latin-1
            if (function_exists('mlUtf8Encode')) {
                $sOut = htmlspecialchars(mlUtf8Encode($sText), ENT_QUOTES, 'UTF-8');
            } elseif (function_exists('mb_convert_encoding')) {
                $sOut = htmlspecialchars(mb_convert_encoding($sText, 'UTF-8', 'ISO-8859-1'), ENT_QUOTES, 'UTF-8');
            } else {
                $sOut = htmlspecialchars($sText, ENT_QUOTES, 'ISO-8859-1');
            }
        }
        return $sOut;
    }

    /**
     * Override to show import-pending message when API signals inventory import is queued.
     */
    public function renderInventoryTable() {
        if (empty($this->renderableData)) {
            $this->prepareInventoryData();
        }

        if ($this->bImportPending && empty($this->renderableData) && empty($this->search)) {
            return '<table class="magnaframe"><tbody><tr><td>'.ML_TEMU_INVENTORY_IMPORT_PENDING.'</td></tr></tbody></table>';
        }

        return parent::renderInventoryTable();
    }

    /**
     * Same actions box as MagnaCompatibleInventoryView, but the delete confirmation also says
     * what Temu does with a variant selection: selected variants of a product are taken off
     * sale, the product itself is deleted only when all of its variants are selected.
     */
    public function renderActionBox() {
        global $_modules;

        $left = (!empty($this->renderableData) ?
            '<input type="button" class="ml-button" value="'.ML_BUTTON_LABEL_DELETE.'" id="listingDelete" name="listing[delete]"/>' :
            ''
        );
        $right = '<table class="right"><tbody>
            '.(in_array(getDBConfigValue($this->magnasession['currentPlatform'] . '.stocksync.tomarketplace', $this->mpID), array('abs', 'auto'))
                ? '<tr><td><input type="submit" class="ml-button fullWidth smallmargin" name="refreshStock" value="'.ML_BUTTON_REFRESH_STOCK.'"/></td></tr>'
                : ''
            ).'
        </tbody></table>';

        // html2url() url-encodes the whole text (quotes and line breaks included), so it is safe
        // inside the JS string literal and decodeURIComponent() restores the blank line.
        $sConfirm = html2url(
            sprintf(ML_GENERIC_DELETE_LISTINGS, $_modules[$this->marketplace]['title'])
            ."\n\n".ML_TEMU_DELETE_SELECTED_VARIANTS_HINT
        );

        ob_start();?>
<script type="text/javascript">/*<![CDATA[*/
$(document).ready(function() {
    $('#listingDelete').click(function() {
        if (($('#csinventory input[type="checkbox"]:checked').length > 0) &&
            confirm(decodeURIComponent(<?php echo "'".$sConfirm."'"; ?>))
        ) {
            $('#action').val('delete');
            $(this).parents('form').submit();
        }
    });
});
/*]]>*/</script>
<?php
        $js = ob_get_contents();
        ob_end_clean();

        if (($left == '') && ($right == '')) {
            return '';
        }
        return '
            <input type="hidden" id="action" name="action" value="">
            <input type="hidden" name="timestamp" value="'.time().'">
            <table class="actions">
                <thead><tr><th>'.ML_LABEL_ACTIONS.'</th></tr></thead>
                <tbody><tr><td>
                    <table style="table-layout:fixed"><tbody><tr>
                        <td class="firstChild">'.$left.'</td>
                        <td style="text-align:center"><label for="tfSearch">'.ML_LABEL_SEARCH.':</label>
                            <input id="tfSearch" name="tfSearch" type="text" value="'.fixHTMLUTF8Entities($this->search, ENT_COMPAT).'"/>
                            <input type="submit" class="ml-button" value="'.ML_BUTTON_LABEL_GO.'" name="search_go" /></td>
                        <td class="lastChild">'.$right.'</td>
                    </tr></tbody></table>
                </td></tr></tbody>
            </table>
            '.$js;
    }

    protected function getFields() {
        return array(
            'SKU' => array(
                'Label' => ML_LABEL_SKU,
                'Sorter' => 'sku',
                'Getter' => 'getSKU',
                'Field' => null,
            ),
            'ShopTitle' => array(
                'Label' => ML_LABEL_SHOP_TITLE,
                'Sorter' => null,
                'Getter' => 'getTitle',
                'Field' => null,
            ),
            'Price' => array(
                'Label' => ML_TEMU_PRICE_SHOP_TEMU,
                'Sorter' => 'price',
                'Getter' => 'getItemPrice',
                'Field' => null,
            ),
            'Quantity' => array(
                'Label' => ML_STOCK_SHOP_STOCK_TEMU.'<br />'.ML_LAST_SYNC,
                'Sorter' => null,
                'Getter' => 'getItemQuantity',
                'Field' => null,
            ),
            'DateAdded' => array(
                'Label' => ML_GENERIC_CHECKINDATE,
                'Sorter' => 'dateadded',
                'Getter' => 'getItemDateAdded',
                'Field' => null,
            ),
            'Status' => array(
                'Label' => ML_GENERIC_STATUS,
                'Sorter' => null,
                'Getter' => 'getItemStatus',
                'Field' => null,
            ),
            'Note' => array(
                'Label' => ML_TEMU_NOTE_LABEL,
                'Sorter' => null,
                'Getter' => 'getItemNote',
                'Field' => null,
            ),
        );
    }

    protected function getSKU($item) {
        if ($item['ProductsID'] > 0) {
            $addStyle = ($item['Title'] === '&mdash;') ? 'style="color:#900;"' : '';
            return '<td><a '.$addStyle.' class="ml-js-noBlockUi" href="categories.php?pID='.$item['ProductsID'].'&action=new_product" target="_blank" title="'.ML_LABEL_EDIT.'">'.fixHTMLUTF8Entities($item['SKU'], ENT_COMPAT).'</a></td>';
        }
        return '<td style="color:#900;">'.fixHTMLUTF8Entities($item['SKU'], ENT_COMPAT).'</td>';
    }

    /**
     * FEAT-015: render the price-review badge for a row (parallel to the product
     * status). Returns '' for price_none / missing. The localized label is HTML
     * (may contain entities) and is NOT escaped; the reject reason is untrusted
     * and IS escaped into the title attribute.
     *
     * @param array $item
     * @return string
     */
    protected function getPriceBadge($item) {
        $status = isset($item['PriceDisplayStatus']) ? $item['PriceDisplayStatus'] : '';
        if ($status === '' || $status === 'price_none') {
            return '';
        }

        $label = $this->localizeApiLabel(isset($item['PriceDisplayLabel']) ? $item['PriceDisplayLabel'] : '');

        if ($status === 'price_pending') {
            $suffix = '';
            if (isset($item['PendingBasePrice']) && $item['PendingBasePrice'] !== null && $item['PendingBasePrice'] !== ''
                && isset($item['PendingCurrency']) && $item['PendingCurrency'] !== null && $item['PendingCurrency'] !== '') {
                $suffix = ' &mdash; '.$this->simplePrice->setPriceAndCurrency($item['PendingBasePrice'], $item['PendingCurrency'])->format();
            }
            return '<div class="ml-temu-price-badge" style="margin-top:3px;font-size:11px;color:#e67e00;">&#9203; '.$label.$suffix.'</div>';
        }

        if ($status === 'price_rejected') {
            $reason = (isset($item['PriceRejectReason']) && $item['PriceRejectReason'] !== null && $item['PriceRejectReason'] !== '')
                ? $item['PriceRejectReason'] : '';
            $title = ($reason !== '') ? ' title="'.htmlspecialchars($reason, ENT_QUOTES).'"' : '';
            return '<div class="ml-temu-price-badge" style="margin-top:3px;font-size:11px;color:#e31e1c;"'.$title.'>&#9940; '.$label.'</div>';
        }

        return '';
    }

    /**
     * Two-line price column, mirroring MetroInventoryView::getItemPrice():
     *
     *     <shop gross> / &mdash;
     *     <shop net>   / <temu net>  [price badge]
     *
     * Temu is a NET marketplace: the API returns only `Price`, which IS the net
     * BasePrice we upload — there is no marketplace gross price, so that cell stays a
     * dash instead of showing a figure Temu never confirmed. METRO's "(inkl. Versand)"
     * hint has no Temu equivalent either: shipping lives in a marketplace-side template
     * and only its opaque CostTemplateId (LFT-…) is known here.
     *
     * addTaxByPID() mutates the shared SimplePrice, so every cell re-sets the price
     * before formatting.
     *
     * @param array $item
     * @return string
     */
    protected function getItemPrice($item) {
        $item['Currency'] = isset($item['Currency']) ? $item['Currency'] : $this->mpCurrency;

        if ($item['ShopPrice'] > 0) {
            // ShopPrice is products_price (net in the shop DB) — the value we upload/sync.
            $sShopNetPrice = $this->simplePrice->setPriceAndCurrency($item['ShopPrice'], $this->mpCurrency)->format();
            $sShopGrossPrice = ($item['ProductsID'] > 0)
                ? $this->simplePrice->setPriceAndCurrency($item['ShopPrice'], $this->mpCurrency)
                    ->addTaxByPID($item['ProductsID'])->format()
                : '&mdash;';
        } else {
            $sShopNetPrice = $sShopGrossPrice = '&mdash;';
        }

        $sTemuNetPrice = (isset($item['Price']) && (0 != $item['Price']))
            ? $this->simplePrice->setPriceAndCurrency($item['Price'], $item['Currency'])->format()
            : '&mdash;';

        return '<td>'.$sShopGrossPrice.' / &mdash;'
              .'<br>'.$sShopNetPrice.' / '.$sTemuNetPrice.$this->getPriceBadge($item).$this->getAlignmentBadge($item).'</td>';
    }

    protected function getItemQuantity($item) {
        $sLastSync = ($item['LastSync'] > 0)
            ? date("d.m.Y", $item['LastSync']).' &nbsp;&nbsp;<span class="small">'.date("H:i", $item['LastSync']).'</span>'
            : '&mdash;';
        return '<td>'.$item['ShopQuantity'].' / '.$item['Quantity'].'<br />'.$sLastSync.'</td>';
    }

    /**
     * Override required: prepareInventoryData() already converts DateAdded to a Unix timestamp,
     * so the parent's strtotime() call would produce wrong results on an integer.
     */
    protected function getItemDateAdded($item) {
        return '<td>'.date("d.m.Y", $item['DateAdded']).' &nbsp;&nbsp;<span class="small">'.date("H:i", $item['DateAdded']).'</span></td>';
    }

    /**
     * Localize an API-provided label of the form "Human Text\n\n[i18n_key]".
     * Resolves the constant ML_TEMU_<UPPER(key)> and falls back to the human
     * text (bracket stripped) when the constant is not defined. Labels with no
     * bracket are returned trimmed and unchanged. Result is HTML (values may
     * contain entities) — do NOT html-escape the return value.
     *
     * @param string $label
     * @return string
     */
    protected function localizeApiLabel($label) {
        if (!is_string($label) || $label === '') {
            return '';
        }
        if (preg_match('/^(.*?)\s*\[([a-z0-9_]+)\]\s*$/s', $label, $aMatch)) {
            $sText  = trim($aMatch[1]);
            $sConst = 'ML_TEMU_'.strtoupper($aMatch[2]);
            if (defined($sConst)) {
                $sTranslated = constant($sConst);
                if ($sTranslated !== '') {
                    return $sTranslated;
                }
            }
            return $sText;
        }
        return trim($label);
    }

    protected function getItemStatus($item) {
        $displayLabel = isset($item['DisplayLabel']) ? $item['DisplayLabel'] : '';
        if ($displayLabel !== '') {
            return '<td>'.$this->localizeApiLabel($displayLabel).'</td>';
        }
        $status = isset($item['Status']) ? $item['Status'] : '';
        $statusMap = array(
            'Active'     => ML_TEMU_STATUS_ACTIVE,
            'InActive'   => ML_TEMU_STATUS_INACTIVE,
            'Incomplete' => ML_TEMU_STATUS_INCOMPLETE,
            'Draft'      => ML_TEMU_STATUS_DRAFT,
            'Deleted'    => ML_TEMU_STATUS_DELETED,
        );
        if (isset($statusMap[$status])) {
            return '<td>'.$statusMap[$status].'</td>';
        }
        return '<td>'.htmlspecialchars($status).'</td>';
    }

    protected function getItemNote($item) {
        $subStatus = isset($item['SubStatus']) ? $item['SubStatus'] : '';
        $noteMap = array(
            'ACTIVE_AT_RISK'           => ML_TEMU_NOTE_ACTIVE_AT_RISK,
            'CLOSE'                    => ML_TEMU_NOTE_CLOSE,
            'BLOCK'                    => ML_TEMU_NOTE_BLOCK,
            'OUT_OF_STOCK'             => ML_TEMU_NOTE_OUT_OF_STOCK,
            'PRICING_UNDER_ASSESSMENT' => ML_TEMU_NOTE_PRICING_UNDER_ASSESSMENT,
            'AUDIT_IN_PROCESS'         => ML_TEMU_NOTE_AUDIT_IN_PROCESS,
            'PRICING_FAILURE'          => ML_TEMU_NOTE_PRICING_FAILURE,
            'PRODUCT_TO_BE_COMPLETE'   => ML_TEMU_NOTE_PRODUCT_TO_BE_COMPLETE,
            'DELETE_PRICE_TERMINATION' => ML_TEMU_NOTE_DELETE_PRICE_TERMINATION,
        );
        $aNotes = array();
        if (isset($noteMap[$subStatus])) {
            $aNotes[] = $noteMap[$subStatus];
        }

        // Message stored by the API for this product (upload warnings, Seller Center guidance,
        // failed price/stock updates). Untrusted text, so it is escaped.
        $lastError = isset($item['LastError']) && is_string($item['LastError']) ? trim($item['LastError']) : '';
        if ($lastError !== '') {
            $aNotes[] = '<div class="ml-temu-last-error" style="font-size:11px;color:#e67e00;">'
                .nl2br(htmlspecialchars($lastError, ENT_QUOTES, 'UTF-8'))
                .'</div>';
        }

        return '<td>'.implode('', $aNotes).'</td>';
    }
}
