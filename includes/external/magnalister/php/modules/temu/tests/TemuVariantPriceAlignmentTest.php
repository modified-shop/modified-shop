<?php
/**
 * Standalone tests for the colour group builder of clothing variants (TemuVariantPriceAlignment).
 *
 * Run: php magnalister/php/modules/temu/tests/TemuVariantPriceAlignmentTest.php
 *
 * The real builder, TemuHelper, TemuPriceAlignment and the variant spec resolver run against
 * fakes: the shop product loader (MLProduct), the API connector (a queue answering
 * GetInventoryBySKUs from a fixture "Temu inventory"), the config, the database and the stored
 * variation matching (TemuLongtextStore stub). Nothing leaves the process.
 */

error_reporting(E_ALL);

define('_VALID_XTC', true);
define('DIR_MAGNALISTER_MODULES', dirname(__FILE__) . '/stubs/');
define('DIR_MAGNALISTER_INCLUDES', dirname(__FILE__) . '/stubs/');
define('TABLE_MAGNA_TEMU_PREPARE', 'magnalister_temu_prepare');
define('TABLE_MAGNA_TEMU_CATEGORIES', 'magnalister_temu_categories_marketplace');

/** Config fake: $GLOBALS['__cfg'][mpID][key]; a missing key gives the default, as the real one. */
$GLOBALS['__cfg'] = array();
function getDBConfigValue($sKey, $mpID, $mDefault = null) {
	$iMp = (int)$mpID;
	if (isset($GLOBALS['__cfg'][$iMp]) && array_key_exists($sKey, $GLOBALS['__cfg'][$iMp])) {
		return $GLOBALS['__cfg'][$iMp][$sKey];
	}
	return $mDefault;
}

class MagnaException extends Exception {
	public $blCritical = true;
	public function setCriticalStatus($b) { $this->blCritical = $b; }
}

/** Product loader fake: products by id, records every load and every resetOptions() call. */
class MLProduct {
	protected static $oInstance = null;
	public static $aProducts = array();
	public static $aLoads = array();
	public static $iResetOptions = 0;
	public static $aCalls = array();
	public static function gi() {
		if (self::$oInstance === null) { self::$oInstance = new self(); }
		return self::$oInstance;
	}
	public function setLanguage($iLang) { self::$aCalls[] = 'setLanguage'; return $this; }
	public function setPriceConfig($aConfig) { self::$aCalls[] = 'setPriceConfig'; return $this; }
	public function useMultiDimensionalVariations($bl) { self::$aCalls[] = 'useMultiDimensionalVariations'; return $this; }
	public function resetOptions() { self::$iResetOptions++; return $this; }
	public function getProductById($pID, $aOptions = array()) {
		self::$aLoads[] = array('pID' => $pID, 'options' => $aOptions);
		$mProduct = isset(self::$aProducts[$pID]) ? self::$aProducts[$pID] : false;
		if ($mProduct instanceof Exception) {
			throw $mProduct;
		}
		return $mProduct;
	}
}

/** Connector fake: GetInventoryBySKUs answered from $aTemu (case-insensitive, Temu spelling), or a queued exception. */
class MagnaConnector {
	protected static $oInstance = null;
	public static $aTemu = array();
	public static $aSent = array();
	public static $aTimeouts = array();
	public static $oThrow = null;
	public static $aVariationDetails = array();
	public static function gi() {
		if (self::$oInstance === null) { self::$oInstance = new self(); }
		return self::$oInstance;
	}
	public function setTimeOutInSeconds($i) { self::$aTimeouts[] = 'set:' . $i; }
	public function resetTimeOut() { self::$aTimeouts[] = 'reset'; }
	public function submitRequest($aRequest) {
		self::$aSent[] = $aRequest;
		if (self::$oThrow !== null) {
			throw self::$oThrow;
		}
		$aRows = array();
		$aSeen = array();
		foreach ($aRequest['DATA'] as $aItem) {
			$sKey = strtolower(trim($aItem['SKU']));
			foreach (self::$aTemu as $aRow) {
				if (strtolower($aRow['SKU']) === $sKey && !isset($aSeen[$aRow['SKU']])) {
					$aSeen[$aRow['SKU']] = true;
					$aRows[] = $aRow;
				}
			}
		}
		return array('STATUS' => 'SUCCESS', 'DATA' => $aRows);
	}
	public function submitRequestCached($aRequest, $iLifetime, $blPurge = false) {
		if ($aRequest['ACTION'] === 'GetCategoryDetails') {
			return array('DATA' => array('variation_details' => self::$aVariationDetails));
		}
		throw new Exception('unexpected request in test');
	}
}

/** Database fake for the default prepare-row and category-type queries. */
class MagnaDB {
	protected static $oInstance = null;
	public static $aQueries = array();
	public static $aPrepare = array();
	public static $aCatType = array();
	public static function gi() {
		if (self::$oInstance === null) { self::$oInstance = new self(); }
		return self::$oInstance;
	}
	public function escape($s) { return addslashes($s); }
	public function fetchRow($sQuery) {
		self::$aQueries[] = $sQuery;
		if (strpos($sQuery, TABLE_MAGNA_TEMU_PREPARE) !== false && preg_match("/products_id = '(\\d+)'/", $sQuery, $a)) {
			return isset(self::$aPrepare[(int)$a[1]]) ? self::$aPrepare[(int)$a[1]] : false;
		}
		if (strpos($sQuery, TABLE_MAGNA_TEMU_CATEGORIES) !== false && preg_match("/CategoryID = '([^']*)'/", $sQuery, $a)) {
			return array_key_exists($a[1], self::$aCatType) ? array('CatType' => self::$aCatType[$a[1]]) : false;
		}
		return false;
	}
}

require_once(dirname(dirname(__FILE__)) . '/classes/TemuVariantPriceAlignment.php'); // real builder

/** Counts the calls of the seams that read the database. */
class TestableAlignment extends TemuVariantPriceAlignment {
	public $iPrepareReads = 0;
	public $iCategoryReads = 0;
	protected function loadPrepareRow($pID) {
		$this->iPrepareReads++;
		return parent::loadPrepareRow($pID);
	}
	protected function fetchCategoryType($sCatId) {
		$this->iCategoryReads++;
		return parent::fetchCategoryType($sCatId);
	}
	public function reason($sCode, $sArg, $sDefault, $sDetail = '') {
		return $this->reasonText($sCode, $sArg, $sDefault, $sDetail);
	}
}

$GLOBALS['__pass'] = 0; $GLOBALS['__fail'] = 0;
function check($label, $cond) {
	if ($cond) { $GLOBALS['__pass']++; echo "  PASS  $label\n"; }
	else       { $GLOBALS['__fail']++; echo "  FAIL  $label\n"; }
}

// ---------------------------------------------------------------------------------------------
// Fixtures
// ---------------------------------------------------------------------------------------------
$MP = 43705;

$aDims = array(
	'variation_dim_1001' => array('Code' => '1', 'AttributeName' => 'Farbe', 'Values' => array(
		array('Shop' => array('Key' => '11', 'Value' => 'Rot'),  'Marketplace' => array('Key' => 'R1', 'Value' => 'Red')),
		array('Shop' => array('Key' => '12', 'Value' => 'Blau'), 'Marketplace' => array('Key' => 'B1', 'Value' => 'Blue')),
	)),
	'variation_dim_3001' => array('Code' => '2', 'AttributeName' => 'Groesse', 'UseShopValues' => true, 'Values' => array(
		array('Shop' => array('Key' => '21', 'Value' => 'S'), 'Marketplace' => array('Key' => '', 'Value' => '')),
		array('Shop' => array('Key' => '22', 'Value' => 'M'), 'Marketplace' => array('Key' => '', 'Value' => '')),
		array('Shop' => array('Key' => '23', 'Value' => 'L'), 'Marketplace' => array('Key' => '', 'Value' => '')),
	)),
);
MagnaConnector::$aVariationDetails = array(
	array('id' => 1001, 'type' => 'select', 'specList' => array(array('specId' => 'R1', 'specName' => 'Red'), array('specId' => 'B1', 'specName' => 'Blue'))),
	array('id' => 3001, 'type' => 'selectAndText', 'specList' => array()),
);

/** A shop variant: colour 'R' (Rot) or 'B' (Blau), size S/M/L. */
function variant($sSku, $mPrice, $sColour, $sSize) {
	$aColour = $sColour === 'R' ? array('11', 'Rot') : array('12', 'Blau');
	$aSize = array('S' => '21', 'M' => '22', 'L' => '23');
	return array('MarketplaceSku' => $sSku, 'Price' => $mPrice, 'Quantity' => 1, 'Variation' => array(
		array('NameId' => '1', 'Name' => 'Farbe', 'ValueId' => $aColour[0], 'Value' => $aColour[1]),
		array('NameId' => '2', 'Name' => 'Groesse', 'ValueId' => $aSize[$sSize], 'Value' => $sSize),
	));
}

function temuRow($sSku, $fPrice, $sStatus = 'active', $aExtra = array()) {
	return array_merge(array('SKU' => $sSku, 'Price' => $fPrice, 'MarketplaceStatus' => $sStatus, 'PriceDisplayStatus' => ''), $aExtra);
}

/** Upload items as buildSubmitItems() makes them, from shop variants. */
function uploadItems($aVariants, $sCatId) {
	// built like the upload builds them; the product loads of this fixture step are not counted
	$aLoads = MLProduct::$aLoads;
	$aSpecs = TemuHelper::buildVariantSpecDetails($GLOBALS['MP'], 7, array('PrimaryCategory' => $sCatId), $aVariants, false);
	$aItems = array();
	foreach ($aVariants as $aV) {
		$aItems[] = array('SKU' => $aV['MarketplaceSku'], 'BasePrice' => round((float)$aV['Price'], 2), 'StandardPrice' => round((float)$aV['Price'], 2),
			'CatId' => $sCatId, 'SpecDetails' => $aSpecs[$aV['MarketplaceSku']]);
	}
	MLProduct::$aLoads = $aLoads;
	return $aItems;
}

/** Fresh world: master 7 (clothing, five variants), config, Temu inventory; returns a new builder. */
function reset_world($sMode = 'highest', $mPriceSync = 'auto') {
	$GLOBALS['__cfg'] = array($GLOBALS['MP'] => array('temu.price.alignvariants' => $sMode));
	if ($mPriceSync !== null) {
		$GLOBALS['__cfg'][$GLOBALS['MP']]['temu.inventorysync.price'] = $mPriceSync;
	}
	TemuLongtextStore::$aStored = array(TemuLongtextStore::FIELD_SHOP_VARIATION => json_encode($GLOBALS['aDims']));
	MLProduct::$aProducts = array(7 => array('ProductId' => 7, 'Price' => 10, 'Variations' => array(
		variant('RED-S', 10, 'R', 'S'),
		variant('RED-M', 12, 'R', 'M'),
		variant('RED-L', 11, 'R', 'L'),
		variant('BLUE-S', 9, 'B', 'S'),
		variant('BLUE-M', 9.5, 'B', 'M'),
	)));
	MLProduct::$aLoads = array();
	MLProduct::$iResetOptions = 0;
	MLProduct::$aCalls = array();
	MagnaConnector::$aTemu = array(
		temuRow('RED-S', 10), temuRow('RED-M', 12), temuRow('RED-L', 11, 'incomplete'),
		temuRow('BLUE-S', 9), temuRow('BLUE-M', 9.5, 'inactive'),
	);
	MagnaConnector::$aSent = array();
	MagnaConnector::$aTimeouts = array();
	MagnaConnector::$oThrow = null;
	MagnaDB::$aQueries = array();
	MagnaDB::$aPrepare = array(7 => array('products_id' => 7, 'PrimaryCategory' => '30469', 'Verified' => 'OK'));
	MagnaDB::$aCatType = array('30469' => '0', '10802' => '1', '555' => null);
	return new TestableAlignment($GLOBALS['MP']);
}

function inventoryRequests() {
	$i = 0;
	foreach (MagnaConnector::$aSent as $a) {
		if ($a['ACTION'] === 'GetInventoryBySKUs') { $i++; }
	}
	return $i;
}

// ---------------------------------------------------------------------------------------------
echo "== Mode and price sync flag ==\n";
$o = reset_world('highest');
check('mode highest', $o->getMode() === 'highest');
$GLOBALS['__cfg'][$MP]['temu.price.alignvariants'] = 'lowest';
check('mode lowest', $o->getMode() === 'lowest');
$GLOBALS['__cfg'][$MP]['temu.price.alignvariants'] = 'HIGHEST';
check('an unknown value is disabled', $o->getMode() === 'disabled');
unset($GLOBALS['__cfg'][$MP]['temu.price.alignvariants']);
check('a missing value is disabled', $o->getMode() === 'disabled');

$o = reset_world('highest', 'auto');
check('price sync: marketplace key auto = on', $o->isPriceSyncOn() === true);
$o = reset_world('highest', 'no');
$GLOBALS['__cfg'][0] = array('inventorysync.price' => 'auto');
check('price sync: marketplace key no = off, the global key is not read', $o->isPriceSyncOn() === false);
$o = reset_world('highest', null);
$GLOBALS['__cfg'][0] = array('inventorysync.price' => 'auto');
check('price sync: no marketplace key, global auto = on', $o->isPriceSyncOn() === true);
$o = reset_world('highest', null);
check('price sync: no key at all = off (as the cron, not the form default)', $o->isPriceSyncOn() === false);

echo "== Disabled ==\n";
$o = reset_world('disabled');
check('disabled: no prices', $o->getAlignedPrices(7) === array());
check('disabled: nothing read, loaded or asked', $o->iPrepareReads === 0 && count(MLProduct::$aLoads) === 0 && count(MagnaConnector::$aSent) === 0);
check('disabled: upload items unchanged', $o->getAlignedPrices(7, uploadItems(MLProduct::$aProducts[7]['Variations'], '30469')) === array());
check('disabled: not unresolved', $o->isUnresolved(7) === false);

echo "== Category ==\n";
$o = reset_world();
check('CatType 0 is clothing', $o->isApparel('30469') === true);
check('CatType 1 is not clothing', $o->isApparel('10802') === false);
check('CatType NULL is unknown', $o->isApparel('555') === null);
check('no local row is unknown', $o->isApparel('999') === null);
check('no category is not clothing', $o->isApparel('') === false);
$iReads = $o->iCategoryReads;
$o->isApparel('30469'); $o->isApparel('999');
check('category types are cached per process (also unknown)', $o->iCategoryReads === $iReads);
check('the category query reads CatType by CategoryID',
	strpos(MagnaDB::$aQueries[0], 'SELECT CatType') !== false && strpos(MagnaDB::$aQueries[0], "CategoryID = '30469'") !== false);

$o = reset_world();
MagnaDB::$aPrepare[7]['PrimaryCategory'] = '10802';
check('not clothing: no prices', $o->getAlignedPrices(7) === array());
check('not clothing: not unresolved', $o->isUnresolved(7) === false);
check('not clothing: variants not loaded, inventory not asked', count(MLProduct::$aLoads) === 0 && count(MagnaConnector::$aSent) === 0);
check('not clothing: skip logged', count($o->getLogLines(7)) === 1 && strpos(implode('', $o->getLogLines(7)), 'not clothing') !== false);

$o = reset_world();
MagnaDB::$aPrepare[7]['PrimaryCategory'] = '999';
check('category unknown: no prices', $o->getAlignedPrices(7) === array());
check('category unknown: unresolved with the category in the reason',
	$o->isUnresolved(7) && strpos(implode(' ', $o->getUnresolvedReasons(7)), '999') !== false);
check('category unknown: the product is loaded once to see that it has variants', count(MLProduct::$aLoads) === 1);
check('category unknown: upload gets no prices either',
	$o->getAlignedPrices(7, uploadItems(MLProduct::$aProducts[7]['Variations'], '999')) === array() && $o->isUnresolved(7));

$o = reset_world();
MagnaDB::$aPrepare[7]['PrimaryCategory'] = '555';
check('category type NULL, upload of a product with variants: unresolved',
	$o->getAlignedPrices(7, uploadItems(MLProduct::$aProducts[7]['Variations'], '555')) === array() && $o->isUnresolved(7)
	&& count(MLProduct::$aLoads) === 0);

$o = reset_world();
MagnaDB::$aPrepare[7]['PrimaryCategory'] = '555';
MLProduct::$aProducts[7]['Variations'] = array();
check('category unknown, simple product (sync): no prices, not unresolved, no notice',
	$o->getAlignedPrices(7) === array() && !$o->isUnresolved(7) && $o->getNotices(7) === array());
check('category unknown, simple product (sync): skip logged, no inventory request',
	strpos(implode('', $o->getLogLines(7)), 'has no variants') !== false && count(MagnaConnector::$aSent) === 0);

$o = reset_world();
MagnaDB::$aPrepare[7]['PrimaryCategory'] = '555';
$aOne = uploadItems(array(variant('TEE', 20, 'R', 'S')), '555');
check('category unknown, simple product (upload, one item): not unresolved, product not loaded',
	$o->getAlignedPrices(7, $aOne) === array() && !$o->isUnresolved(7) && count(MLProduct::$aLoads) === 0);

$o = reset_world();
MagnaDB::$aPrepare[7]['PrimaryCategory'] = '555';
MLProduct::$aProducts[7] = new Exception('broken');
check('category unknown, product cannot be loaded: unresolved (no price)', $o->getAlignedPrices(7) === array() && $o->isUnresolved(7));

$o = reset_world();
unset(MagnaDB::$aPrepare[7]);
check('no prepare row: no prices, not unresolved', $o->getAlignedPrices(7) === array() && !$o->isUnresolved(7));
check('no prepare row: variants not loaded', count(MLProduct::$aLoads) === 0);
check('the prepare query reads the Apply row of the master on this marketplace',
	strpos(MagnaDB::$aQueries[0], "mpID = '43705'") !== false && strpos(MagnaDB::$aQueries[0], "products_id = '7'") !== false
	&& strpos(MagnaDB::$aQueries[0], "PrepareType = 'Apply'") !== false && strpos(MagnaDB::$aQueries[0], 'Verified =') === false);

echo "== Clothing, price sync on (sync path) ==\n";
$o = reset_world('highest', 'auto');
$a = $o->getAlignedPrices(7);
check('every variant is in the result', array_keys($a) === array('RED-S', 'RED-M', 'RED-L', 'BLUE-S', 'BLUE-M'));
check('result keys', array_keys($a['RED-S']) === array('own', 'aligned', 'colourKey', 'overridden', 'onTemu', 'temuPrice', 'temuSku', 'changesOwnPrice'));
check('highest: RED-S takes the red price on Temu (12)', $a['RED-S']['aligned'] == 12 && $a['RED-S']['overridden'] && $a['RED-S']['changesOwnPrice']);
check('highest: RED-M keeps its price', $a['RED-M']['aligned'] == 12 && !$a['RED-M']['overridden'] && !$a['RED-M']['changesOwnPrice']);
check('RED-L is not on Temu (incomplete): no influence, own price', $a['RED-L']['onTemu'] === false && $a['RED-L']['aligned'] == 11 && !$a['RED-L']['overridden']);
check('an inactive variant counts: BLUE-S takes 9.5', $a['BLUE-S']['aligned'] == 9.5 && $a['BLUE-S']['overridden']);
check('colour keys from the SpecDetails', $a['RED-S']['colourKey'] === 'id:R1' && $a['BLUE-M']['colourKey'] === 'id:B1');
check('own prices are the shop prices', $a['RED-S']['own'] == 10 && $a['BLUE-M']['own'] == 9.5);
check('Temu price and Temu SKU', $a['RED-S']['temuPrice'] === 10.0 && $a['RED-S']['temuSku'] === 'RED-S' && $a['RED-L']['temuSku'] === null);
check('one inventory request with every SKU, own timeout set and reset',
	inventoryRequests() === 1 && count(MagnaConnector::$aSent[0]['DATA']) === 5
	&& MagnaConnector::$aSent[0]['SUBSYSTEM'] === 'Temu' && MagnaConnector::$aSent[0]['MARKETPLACEID'] === 43705
	&& MagnaConnector::$aTimeouts === array('set:15', 'reset'));
check('not unresolved, no notices', !$o->isUnresolved(7) && $o->getNotices(7) === array());
check('group summary logged', strpos(implode('', $o->getLogLines(7)), 'RED-S [id:R1] 10.0 -> 12.0') !== false);

echo "== Members are loaded as the upload loads them ==\n";
check('the master is loaded with purge, variants and the Temu price config',
	MLProduct::$aLoads[0]['pID'] === 7 && MLProduct::$aLoads[0]['options']['purgeVariations'] === true
	&& MLProduct::$aLoads[0]['options']['includeVariations'] === true && MLProduct::$aLoads[0]['options']['sameVariationsToAttributes'] === false
	&& in_array('setPriceConfig', MLProduct::$aCalls, true) && in_array('setLanguage', MLProduct::$aCalls, true));
check('the second load (shop values of the matching) does not rebuild the variations again',
	count(MLProduct::$aLoads) === 2 && MLProduct::$aLoads[1]['options']['purgeVariations'] === false);
check('resetOptions() is never called', MLProduct::$iResetOptions === 0);

echo "== Per-process cache ==\n";
$aAgain = $o->getAlignedPrices(7);
check('second call: same result', $aAgain === $a);
check('second call: no load, no request, no query', count(MLProduct::$aLoads) === 2 && inventoryRequests() === 1 && $o->iPrepareReads === 1);
MLProduct::$aProducts[9] = MLProduct::$aProducts[7];
MagnaDB::$aPrepare[9] = array('products_id' => 9, 'PrimaryCategory' => '30469', 'Verified' => 'OK');
$o->getAlignedPrices(9);
check('a second master of the same category: category read once', $o->iCategoryReads === 1);

echo "== Lowest ==\n";
$o = reset_world('lowest', 'auto');
$a = $o->getAlignedPrices(7);
check('lowest: RED-M takes 10', $a['RED-M']['aligned'] == 10 && $a['RED-M']['overridden'] && $a['RED-S']['aligned'] == 10 && !$a['RED-S']['overridden']);
check('lowest: BLUE-M takes 9', $a['BLUE-M']['aligned'] == 9 && $a['BLUE-M']['overridden']);

echo "== Price sync off: Temu prices are fixed ==\n";
$o = reset_world('highest', 'no');
MagnaConnector::$aTemu = array(temuRow('RED-S', 13), temuRow('RED-M', 12), temuRow('BLUE-S', 9), temuRow('BLUE-M', 9.5, 'inactive'));
$a = $o->getAlignedPrices(7);
check('sync path: the red colour takes the highest Temu price (13)', $a['RED-S']['aligned'] == 13 && $a['RED-M']['aligned'] == 13);
check('RED-S keeps its Temu price: not overridden, but changes its own price',
	$a['RED-S']['overridden'] === false && $a['RED-S']['changesOwnPrice'] === true);
check('RED-M is raised from its Temu price', $a['RED-M']['overridden'] === true);
check('RED-L (not on Temu) has no influence', $a['RED-L']['onTemu'] === false && $a['RED-L']['aligned'] == 11);

$o = reset_world('highest', 'no');
MagnaConnector::$aTemu = array(temuRow('RED-S', 13), temuRow('RED-M', 12), temuRow('BLUE-S', 9), temuRow('BLUE-M', 9.5, 'inactive'));
$aItems = uploadItems(MLProduct::$aProducts[7]['Variations'], '30469');
$a = $o->getAlignedPrices(7, $aItems);
check('upload: the new size follows the Temu price of its colour', $a['RED-L']['aligned'] == 13 && $a['RED-L']['changesOwnPrice'] && $a['RED-L']['onTemu'] === true);
check('upload: a re-uploaded size gets the colour price fixed on Temu', $a['RED-S']['aligned'] == 13 && $a['RED-S']['changesOwnPrice']);
check('upload: a size on Temu is looked up (Temu SKU, price)', $a['RED-M']['temuSku'] === 'RED-M' && $a['RED-M']['temuPrice'] === 12.0);
check('upload: the inventory was asked, the master was not loaded', inventoryRequests() === 1 && count(MLProduct::$aLoads) === 0);
check('upload: resetOptions() is never called', MLProduct::$iResetOptions === 0);

$o = reset_world('lowest', 'no');
MagnaConnector::$aTemu = array();
$a = $o->getAlignedPrices(7, uploadItems(MLProduct::$aProducts[7]['Variations'], '30469'));
check('first upload with the sync off: aligns over the uploaded sizes', $a['RED-M']['aligned'] == 10 && $a['RED-L']['aligned'] == 10 && $a['BLUE-M']['aligned'] == 9);

echo "== Price sync on: upload ==\n";
$o = reset_world('highest', 'auto');
$a = $o->getAlignedPrices(7, uploadItems(MLProduct::$aProducts[7]['Variations'], '30469'));
check('upload, sync on: own prices decide (RED max 12, BLUE max 9.5)',
	$a['RED-S']['aligned'] == 12 && $a['RED-L']['aligned'] == 12 && $a['RED-M']['aligned'] == 12 && $a['BLUE-S']['aligned'] == 9.5);
check('upload, sync on: every upload item counts as on Temu', $a['RED-L']['onTemu'] === true);
check('upload, sync on: no inventory request, no product load', count(MagnaConnector::$aSent) === 0 && count(MLProduct::$aLoads) === 0);
check('upload, sync on: no Temu data', $a['RED-S']['temuPrice'] === null && $a['RED-S']['temuSku'] === null);

$o = reset_world('highest', 'auto');
MagnaDB::$aPrepare[7]['PrimaryCategory'] = '';
$a = $o->getAlignedPrices(7, uploadItems(MLProduct::$aProducts[7]['Variations'], '30469'));
check('upload: an empty prepared category falls back to the CatId of the items', $a['RED-S']['aligned'] == 12);

echo "== Pending price ==\n";
$o = reset_world('highest', 'no');
MagnaConnector::$aTemu = array(temuRow('RED-S', 10), temuRow('RED-M', 12),
	temuRow('BLUE-S', 9, 'active', array('PriceDisplayStatus' => 'price_pending', 'PendingBasePrice' => '9.8')), temuRow('BLUE-M', 9.5));
$a = $o->getAlignedPrices(7);
check('a pending price counts as the Temu price', $a['BLUE-S']['temuPrice'] === 9.8);
check('and decides the colour while fixed', $a['BLUE-M']['aligned'] == 9.8 && $a['BLUE-S']['aligned'] == 9.8 && !$a['BLUE-S']['overridden']);

echo "== SKU spelling ==\n";
$o = reset_world('highest', 'auto');
MagnaConnector::$aTemu = array(temuRow('RED-S', 10), temuRow('red-m', 12), temuRow('BLUE-S', 9), temuRow('BLUE-M', 9.5));
$a = $o->getAlignedPrices(7);
check('a Temu row spelled in another case is matched', $a['RED-M']['onTemu'] === true && $a['RED-M']['temuSku'] === 'red-m' && $a['RED-S']['aligned'] == 12);
check('findSku: exact', TemuVariantPriceAlignment::findSku($a, 'RED-M') === 'RED-M');
check('findSku: trimmed and any case', TemuVariantPriceAlignment::findSku($a, ' red-m ') === 'RED-M');
check('findSku: unknown and empty', TemuVariantPriceAlignment::findSku($a, 'GREEN-S') === null && TemuVariantPriceAlignment::findSku($a, ' ') === null);
check('findSku: exact spelling wins', TemuVariantPriceAlignment::findSku(array('ab' => 1, 'AB' => 2), 'AB') === 'AB');
check('findSku: numeric SKU key comes back as a string', TemuVariantPriceAlignment::findSku(array(123 => 1), ' 123') === '123');

echo "== Inventory lookup fails ==\n";
$o = reset_world('highest', 'auto');
MagnaConnector::$oThrow = new MagnaException('timeout');
check('sync path: no prices', $o->getAlignedPrices(7) === array());
check('unresolved, reason says the inventory', $o->isUnresolved(7) && strpos(implode(' ', $o->getUnresolvedReasons(7)), 'inventory could not be read (timeout)') !== false);
check('the API error is not critical', MagnaConnector::$oThrow->blCritical === false);
check('the timeout is reset after the error', MagnaConnector::$aTimeouts === array('set:15', 'reset'));
check('cached: still unresolved without a new request', $o->getAlignedPrices(7) === array() && $o->isUnresolved(7) && inventoryRequests() === 1);

$o = reset_world('highest', 'no');
MagnaConnector::$oThrow = new Exception('broken');
check('upload with the sync off: own prices (no result)', $o->getAlignedPrices(7, uploadItems(MLProduct::$aProducts[7]['Variations'], '30469')) === array());
check('upload: unresolved', $o->isUnresolved(7));

echo "== No shop variants (simple product) ==\n";
$o = reset_world();
MLProduct::$aProducts[7]['Variations'] = array();
check('simple clothing product prepared with variation dimensions: no group', $o->getAlignedPrices(7) === array());
check('... and not unresolved, so the sync sends its own price', !$o->isUnresolved(7) && $o->getUnresolvedReasons(7) === array());
check('... and no inventory request', count(MagnaConnector::$aSent) === 0);

$o = reset_world();
MLProduct::$aProducts[7]['Variations'] = array();
TemuLongtextStore::$aStored = array(TemuLongtextStore::FIELD_SHOP_VARIATION => json_encode(array('prop_77' => array('Code' => 'freetext', 'Values' => 'Cotton'))));
check('no variants and no variation dimensions (simple product): no group, not unresolved',
	$o->getAlignedPrices(7) === array() && !$o->isUnresolved(7) && count(MagnaConnector::$aSent) === 0);

$o = reset_world();
TemuLongtextStore::$aStored = array();
check('variants but no variation dimensions: no colour, no group, no request',
	$o->getAlignedPrices(7) === array() && !$o->isUnresolved(7) && count(MagnaConnector::$aSent) === 0);

$o = reset_world();
MLProduct::$aProducts[7] = false;
check('the product cannot be loaded: unresolved', $o->getAlignedPrices(7) === array() && $o->isUnresolved(7));

$o = reset_world();
MLProduct::$aProducts[7] = new Exception('Please set a language first.');
check('the product load throws: unresolved with the error',
	$o->getAlignedPrices(7) === array() && strpos(implode(' ', $o->getUnresolvedReasons(7)), 'Please set a language first.') !== false);

echo "== Failed re-prepare ==\n";
$o = reset_world('highest', 'auto');
MagnaDB::$aPrepare[7]['Verified'] = 'ERROR';
$a = $o->getAlignedPrices(7);
check('a prepare row that is not verified still aligns', isset($a['RED-S']) && $a['RED-S']['aligned'] == 12);

echo "== Variant whose price cannot be read ==\n";
$o = reset_world('highest', 'no');
MLProduct::$aProducts[7]['Variations'][1]['Price'] = 'n/a'; // RED-M, on Temu at 12
MagnaConnector::$aTemu = array(temuRow('RED-S', 10), temuRow('RED-M', 12), temuRow('BLUE-S', 9), temuRow('BLUE-M', 9.5));
$a = $o->getAlignedPrices(7);
check('sync off: its Temu price counts for its colour', $a['RED-S']['aligned'] == 12 && $a['RED-M']['aligned'] == 12 && $a['RED-M']['own'] === null);
check('sync off: it keeps its colour, not overridden, no own-price change', $a['RED-M']['colourKey'] === 'id:R1' && !$a['RED-M']['overridden'] && !$a['RED-M']['changesOwnPrice']);
check('sync off: notice, not a reason', !$o->isUnresolved(7) && count($o->getNotices(7)) === 1
	&& strpos(implode(' ', $o->getNotices(7)), 'its Temu price 12.00 counts for its colour') !== false);

$o = reset_world('highest', 'auto');
MLProduct::$aProducts[7]['Variations'][1]['Price'] = 'n/a';
MagnaConnector::$aTemu = array(temuRow('RED-S', 10), temuRow('RED-M', 12), temuRow('BLUE-S', 9), temuRow('BLUE-M', 9.5));
$a = $o->getAlignedPrices(7);
check('sync on: it takes the price of its colour', $a['RED-M']['aligned'] == 10 && $a['RED-M']['overridden'] && $a['RED-S']['aligned'] == 10);
check('sync on: notice tells the price it gets', strpos(implode(' ', $o->getNotices(7)), 'it takes the price of its colour (10.00)') !== false);

$o = reset_world('highest', 'auto');
MLProduct::$aProducts[7]['Variations'][3]['Price'] = null; // BLUE-S, alone on Temu in blue
MagnaConnector::$aTemu = array(temuRow('RED-S', 10), temuRow('RED-M', 12), temuRow('BLUE-S', 9));
$a = $o->getAlignedPrices(7);
check('sync on, alone in its colour: keeps its Temu price', $a['BLUE-S']['aligned'] == 9 && !$a['BLUE-S']['overridden']);
check('sync on, alone: notice says it stays', strpos(implode(' ', $o->getNotices(7)), 'its Temu price 9.00 stays') !== false);

$o = reset_world('highest', 'auto');
MLProduct::$aProducts[7]['Variations'][2]['Price'] = 'x'; // RED-L, not on Temu
$a = $o->getAlignedPrices(7);
check('not on Temu: left out', !isset($a['RED-L']) && $o->getNotices(7) === array() && $a['RED-S']['aligned'] == 12);

echo "== Chunks of 200 ==\n";
$o = reset_world('highest', 'auto');
$aMany = array();
for ($i = 0; $i < 450; $i++) {
	$aMany[] = variant('RED-' . $i, 10 + ($i % 3), 'R', 'S');
}
MLProduct::$aProducts[8] = array('ProductId' => 8, 'Price' => 10, 'Variations' => $aMany);
MagnaDB::$aPrepare[8] = array('products_id' => 8, 'PrimaryCategory' => '30469', 'Verified' => 'OK');
MagnaConnector::$aTemu = array(temuRow('RED-0', 10), temuRow('RED-449', 10));
$a = $o->getAlignedPrices(8);
check('450 SKUs: three requests of 200, 200 and 50', inventoryRequests() === 3
	&& count(MagnaConnector::$aSent[0]['DATA']) === 200 && count(MagnaConnector::$aSent[1]['DATA']) === 200 && count(MagnaConnector::$aSent[2]['DATA']) === 50);
check('timeout set and reset per request', count(MagnaConnector::$aTimeouts) === 6);
check('rows of every chunk are used', $a['RED-0']['onTemu'] && $a['RED-449']['onTemu'] && !$a['RED-1']['onTemu']);

echo "== Inventory rows are cached per master ==\n";
$o = reset_world('highest', 'no');
$o->getAlignedPrices(7);
$o->getAlignedPrices(7, uploadItems(MLProduct::$aProducts[7]['Variations'], '30469'));
check('an upload after the sync path asks no SKU again', inventoryRequests() === 1);

echo "== Reason texts ==\n";
$o = reset_world();
check('without the runtime text: the English text', $o->reason('INVENTORY', '', 'the Temu inventory could not be read', 'timeout')
	=== 'the Temu inventory could not be read (timeout)');
define('ML_TEMU_PRICEALIGN_REASON_TESTONLY', 'Kategorie %s unbekannt');
check('with the runtime text: the runtime text with its value', $o->reason('TESTONLY', '999', 'category %s unknown') === 'Kategorie 999 unbekannt');

echo "\n" . ($GLOBALS['__fail'] === 0 ? "ALL PASS" : "FAILURES") . ": {$GLOBALS['__pass']} passed, {$GLOBALS['__fail']} failed\n";
exit($GLOBALS['__fail'] === 0 ? 0 : 1);
