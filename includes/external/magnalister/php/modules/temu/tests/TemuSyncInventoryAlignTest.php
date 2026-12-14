<?php
/**
 * Standalone tests for the colour price of clothing variants in the Temu price sync.
 *
 * Run: php magnalister/php/modules/temu/tests/TemuSyncInventoryAlignTest.php
 *
 * The real TemuSyncInventory, colour group builder, TemuHelper and TemuPriceAlignment run on the
 * sync base stub (one GetInventory page per syncPage() call) and on fakes: the shop product
 * loader (MLProduct), the API connector (GetInventoryBySKUs answered from a fixture "Temu
 * inventory"), the config, the database, the own sync price (SimplePrice) and the stored
 * variation matching. Nothing leaves the process.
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

/** Product loader fake: products by id, counts the loads. */
class MLProduct {
	protected static $oInstance = null;
	public static $aProducts = array();
	public static $aLoads = array();
	public static function gi() {
		if (self::$oInstance === null) { self::$oInstance = new self(); }
		return self::$oInstance;
	}
	public function setLanguage($iLang) { return $this; }
	public function setPriceConfig($aConfig) { return $this; }
	public function useMultiDimensionalVariations($bl) { return $this; }
	public function resetOptions() { return $this; }
	public function getProductById($pID, $aOptions = array()) {
		self::$aLoads[] = $pID;
		return isset(self::$aProducts[$pID]) ? self::$aProducts[$pID] : false;
	}
}

/** Connector fake: GetInventoryBySKUs answered from $aTemu (case-insensitive, Temu spelling). */
class MagnaConnector {
	protected static $oInstance = null;
	public static $aTemu = array();
	public static $aSent = array();
	public static $aVariationDetails = array();
	public static function gi() {
		if (self::$oInstance === null) { self::$oInstance = new self(); }
		return self::$oInstance;
	}
	public function setTimeOutInSeconds($i) { }
	public function resetTimeOut() { }
	public function submitRequest($aRequest) {
		self::$aSent[] = $aRequest;
		$aRows = array();
		foreach ($aRequest['DATA'] as $aItem) {
			foreach (self::$aTemu as $aRow) {
				if (strtolower($aRow['SKU']) === strtolower(trim($aItem['SKU']))) {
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

/** Database fake for the prepare-row and category-type queries of the builder. */
class MagnaDB {
	protected static $oInstance = null;
	public static $aPrepare = array();
	public static $aCatType = array();
	public static function gi() {
		if (self::$oInstance === null) { self::$oInstance = new self(); }
		return self::$oInstance;
	}
	public function escape($s) { return addslashes($s); }
	public function fetchRow($sQuery) {
		if (strpos($sQuery, TABLE_MAGNA_TEMU_PREPARE) !== false && preg_match("/products_id = '(\\d+)'/", $sQuery, $a)) {
			return isset(self::$aPrepare[(int)$a[1]]) ? self::$aPrepare[(int)$a[1]] : false;
		}
		if (strpos($sQuery, TABLE_MAGNA_TEMU_CATEGORIES) !== false && preg_match("/CategoryID = '([^']*)'/", $sQuery, $a)) {
			return array_key_exists($a[1], self::$aCatType) ? array('CatType' => self::$aCatType[$a[1]]) : false;
		}
		return false;
	}
}

/** The own sync price of a row (SimplePrice): a fixture price per products_id / attribute id. */
class FakeSimplePrice {
	public static $aPrices = array(); // 'pID|aID' => price
	protected $pID = 0;
	protected $aID = 0;
	public function setPriceFromDB($pID, $mpID) { $this->pID = (int)$pID; $this->aID = 0; return $this; }
	public function addAttributeSurcharge($aID) { $this->aID = (int)$aID; return $this; }
	public function addLump($f) { return $this; }
	public function finalizePrice($pID, $mpID, $aConfig = array()) { return $this; }
	public function getPrice() {
		$sKey = $this->pID.'|'.$this->aID;
		return isset(self::$aPrices[$sKey]) ? self::$aPrices[$sKey] : 0;
	}
}

require_once(dirname(dirname(__FILE__)) . '/crons/TemuSyncInventory.php'); // real TemuSyncInventory

/** Opens the sync for the tests: price and stock sync switches, the stock of the shop. */
class TestSync extends TemuSyncInventory {
	public static $aShopQuantity = array(); // SKU => stock
	public function __construct($mpID, $blSyncPrice = true, $blSyncStock = true) {
		parent::__construct($mpID, 'temu');
		$this->syncPrice = $blSyncPrice;
		$this->syncStock = $blSyncStock;
		$this->config = array('QuantityType' => 'stock');
		$this->simplePrice = new FakeSimplePrice();
	}
	protected function calcNewQuantity() {
		return isset(self::$aShopQuantity[$this->cItem['SKU']]) ? self::$aShopQuantity[$this->cItem['SKU']] : 0;
	}
	public function setAlignment($o) { $this->oPriceAlignment = $o; }
	public function setDebugLevel($i) { $this->_debugLevel = $i; }
}

/** A builder that fails while building. */
class ThrowingAlignment extends TemuVariantPriceAlignment {
	public function getAlignedPrices($pID, $aUploadItems = null) {
		throw new Exception('builder failed');
	}
}

$GLOBALS['__pass'] = 0; $GLOBALS['__fail'] = 0;
function check($label, $cond) {
	if ($cond) { $GLOBALS['__pass']++; echo "  PASS  $label\n"; }
	else       { $GLOBALS['__fail']++; echo "  FAIL  $label\n"; }
}

// ---------------------------------------------------------------------------------------------
// Fixtures: master 7 (T-shirt, clothing category 30469), colours red and blue, sizes S/M/L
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

/** A GetInventory row of the sync page. */
function pageRow($sSku, $fPrice, $iQuantity = 1, $aExtra = array()) {
	return array_merge(array('SKU' => $sSku, 'Price' => $fPrice, 'Quantity' => $iQuantity, 'Status' => 'ACTIVE'), $aExtra);
}

/**
 * Fresh world. Shop: red S 10 / M 13 / L 11, blue S 9 / M 9.5. Temu: red S 10, red M 12,
 * red L not published, blue S 9, blue M 9.5 (inactive). Highest: red 13, blue 9.5.
 */
function reset_world($sMode = 'highest') {
	$GLOBALS['__cfg'] = array($GLOBALS['MP'] => array('temu.price.alignvariants' => $sMode, 'temu.inventorysync.price' => 'auto'));
	TemuLongtextStore::$aStored = array(TemuLongtextStore::FIELD_SHOP_VARIATION => json_encode($GLOBALS['aDims']));
	MLProduct::$aProducts = array(7 => array('ProductId' => 7, 'Price' => 10, 'Variations' => array(
		variant('RED-S', 10, 'R', 'S'),
		variant('RED-M', 13, 'R', 'M'),
		variant('RED-L', 11, 'R', 'L'),
		variant('BLUE-S', 9, 'B', 'S'),
		variant('BLUE-M', 9.5, 'B', 'M'),
	)));
	MLProduct::$aLoads = array();
	MagnaConnector::$aTemu = array(
		temuRow('RED-S', 10), temuRow('RED-M', 12), temuRow('RED-L', 11, 'incomplete'),
		temuRow('BLUE-S', 9), temuRow('BLUE-M', 9.5, 'inactive'),
	);
	MagnaConnector::$aSent = array();
	MagnaDB::$aPrepare = array(7 => array('products_id' => 7, 'PrimaryCategory' => '30469', 'Verified' => 'OK'));
	MagnaDB::$aCatType = array('30469' => '0', '10802' => '1', '555' => null);
	MagnaCompatibleSyncInventory::$aSkuMap = array(
		'RED-S' => array('pID' => 7, 'aID' => 1), 'red-s' => array('pID' => 7, 'aID' => 1),
		'RED-M' => array('pID' => 7, 'aID' => 2), 'RED-L' => array('pID' => 7, 'aID' => 3),
		'BLUE-S' => array('pID' => 7, 'aID' => 4), 'BLUE-M' => array('pID' => 7, 'aID' => 5),
	);
	// the own sync price of a row (SimplePrice, with special offer): differs from the shop variant price
	FakeSimplePrice::$aPrices = array('7|1' => 8.5, '7|2' => 13, '7|3' => 11, '7|4' => 9, '7|5' => 9.5);
	TestSync::$aShopQuantity = array('RED-S' => 1, 'RED-M' => 1, 'RED-L' => 1, 'BLUE-S' => 1, 'BLUE-M' => 1);
	return new TestSync($GLOBALS['MP']);
}

/** The items of the UpdateItems requests of a sync, by SKU (later requests win). */
function sentItems($oSync) {
	$aOut = array();
	foreach ($oSync->aSubmitted as $aBatch) {
		foreach ($aBatch as $aItem) {
			$aOut[$aItem['SKU']] = $aItem;
		}
	}
	return $aOut;
}

function sentPrice($oSync, $sSku) {
	$aItems = sentItems($oSync);
	return (isset($aItems[$sSku]) && array_key_exists('BasePrice', $aItems[$sSku])) ? $aItems[$sSku]['BasePrice'] : null;
}

function countSent($oSync, $sSku) {
	$i = 0;
	foreach ($oSync->aSubmitted as $aBatch) {
		foreach ($aBatch as $aItem) {
			if ($aItem['SKU'] === $sSku && array_key_exists('BasePrice', $aItem)) { $i++; }
		}
	}
	return $i;
}

// ---------------------------------------------------------------------------------------------
echo "== Aligned price and sibling push ==\n";
$o = reset_world('highest');
$o->syncPage(array(pageRow('RED-S', 10), pageRow('BLUE-S', 9)));
check('one UpdateItems for the page', count($o->aSubmitted) === 1);
check('RED-S gets the colour price 13 (not its own sync price 8.5)', sentPrice($o, 'RED-S') === 13.0);
check('RED-M (on Temu at 12, not on this page) is pushed with 13', sentPrice($o, 'RED-M') === 13.0);
$aItems = sentItems($o);
check('the pushed sibling item has only SKU and BasePrice', isset($aItems['RED-M']) && array_keys($aItems['RED-M']) === array('SKU', 'BasePrice'));
check('RED-L (not published on Temu) is not pushed', !isset($aItems['RED-L']));
check('BLUE-S gets the colour price 9.5', sentPrice($o, 'BLUE-S') === 9.5);
check('BLUE-M (inactive, already 9.5) is not pushed', !isset($aItems['BLUE-M']));
check('the price key is BasePrice, never Price', !array_key_exists('Price', $aItems['RED-S']) && !array_key_exists('Price', $aItems['RED-M']));
// the variants, then the product for the shop values of the matching (not rebuilt again)
check('the master is loaded once (plus its matching values) and looked up once', count(MLProduct::$aLoads) === 2 && count(MagnaConnector::$aSent) === 1);

echo "== Each SKU once per process ==\n";
// the next page still shows the old Temu prices (UpdateItems are queued)
$o->syncPage(array(pageRow('RED-M', 12), pageRow('RED-S', 10)));
check('no price for RED-M on a later page: it was pushed in this run', sentPrice($o, 'RED-M') === 13.0 && countSent($o, 'RED-M') === 1);
check('no second price for RED-S in this run', countSent($o, 'RED-S') === 1);
check('stock-only page sends nothing when the stock is unchanged', count($o->aSubmitted) === 1);
check('a later page reuses the groups of the master', count(MLProduct::$aLoads) === 2 && count(MagnaConnector::$aSent) === 1);
$o->syncPage(array(pageRow('RED-S', 10, 0)));
$aLast = $o->aSubmitted[count($o->aSubmitted) - 1];
check('a pushed SKU still syncs its stock', count($aLast) === 1 && $aLast[0]['SKU'] === 'RED-S' && $aLast[0]['Quantity'] === 1 && !array_key_exists('BasePrice', $aLast[0]));

echo "== A new process pushes again (repeated push is idempotent) ==\n";
$o2 = new TestSync($MP);
$o2->syncPage(array(pageRow('RED-S', 10)));
check('the new run sends RED-S 13 again', sentPrice($o2, 'RED-S') === 13.0);
check('the new run pushes RED-M 13 again (same price)', sentPrice($o2, 'RED-M') === 13.0);

echo "== Sibling merged into the item of the same page ==\n";
$o = reset_world('highest');
TestSync::$aShopQuantity['RED-M'] = 4;
$o->syncPage(array(pageRow('RED-S', 10), pageRow('RED-M', 12, 1)));
$aItems = sentItems($o);
check('RED-M is one item with stock and colour price', isset($aItems['RED-M']) && $aItems['RED-M']['Quantity'] === 4 && $aItems['RED-M']['BasePrice'] === 13.0);
$iRedM = 0;
foreach ($o->aSubmitted[0] as $aItem) { if ($aItem['SKU'] === 'RED-M') { $iRedM++; } }
check('RED-M is not appended a second time', $iRedM === 1);

echo "== Unchanged prices: nothing sent ==\n";
$o = reset_world('highest');
MagnaConnector::$aTemu = array(
	temuRow('RED-S', 13), temuRow('RED-M', 13), temuRow('RED-L', 11, 'incomplete'),
	temuRow('BLUE-S', 9.5), temuRow('BLUE-M', 9.5, 'inactive'),
);
$o->syncPage(array(pageRow('RED-S', 13), pageRow('BLUE-S', 9.5)));
check('no UpdateItems when every size has its colour price and the stock is unchanged', $o->aSubmitted === array());

echo "== Pending price counts ==\n";
$o = reset_world('highest');
MagnaConnector::$aTemu[1] = temuRow('RED-M', 12, 'active', array('PriceDisplayStatus' => 'price_pending', 'PendingBasePrice' => 13));
$o->syncPage(array(pageRow('RED-S', 13, 1, array('PriceDisplayStatus' => 'price_pending', 'PendingBasePrice' => '13.00'))));
check('a row whose pending price is the colour price sends no price', sentPrice($o, 'RED-S') === null);
check('a sibling whose pending price is the colour price is not pushed', sentPrice($o, 'RED-M') === null);

echo "== SKU spelled differently on Temu ==\n";
$o = reset_world('highest');
MagnaConnector::$aTemu[1] = temuRow('red-m', 12);
$o->syncPage(array(pageRow('red-s', 10)));
check('the row "red-s" gets the colour price of RED-S', sentPrice($o, 'red-s') === 13.0);
check('the sibling is pushed as Temu spells it', sentPrice($o, 'red-m') === 13.0 && sentPrice($o, 'RED-M') === null);

echo "== Queued upload (PENDING_*) ==\n";
$o = reset_world('highest');
TestSync::$aShopQuantity['RED-S'] = 3;
$o->syncPage(array(pageRow('RED-S', 10, 1, array('Status' => 'PENDING_ADD'))));
$aItems = sentItems($o);
check('no price for a queued row', !array_key_exists('BasePrice', $aItems['RED-S']));
check('its stock is synced', $aItems['RED-S']['Quantity'] === 3);
check('no sibling push from a queued row', !isset($aItems['RED-M']));

echo "== Unresolved master: stock only ==\n";
$o = reset_world('highest');
MagnaDB::$aCatType['30469'] = null;
TestSync::$aShopQuantity['RED-S'] = 2;
$o->syncPage(array(pageRow('RED-S', 10), pageRow('BLUE-S', 9)));
$aItems = sentItems($o);
check('no price for any size of an unresolved master', !array_key_exists('BasePrice', $aItems['RED-S']) && !isset($aItems['BLUE-S']));
check('its stock is synced', $aItems['RED-S']['Quantity'] === 2);
check('the reason is stored once per master', count($o->aStored) === 1 && $o->aStored[0][0] === 'PriceAlignment'
	&& strpos($o->aStored[0][1], 'product 7') !== false && strpos($o->aStored[0][1], '30469') !== false);

$o = reset_world('highest');
MLProduct::$aProducts[7] = false;
$o->syncPage(array(pageRow('RED-S', 10)));
check('the product cannot be loaded: no price (the own price would undo the colour price)', sentPrice($o, 'RED-S') === null);
check('the product cannot be loaded: reason stored', count($o->aStored) === 1);

echo "== Simple clothing product (no shop variants) ==\n";
$o = reset_world('highest');
// one SKU, prepared in the clothing category with colour and size (the stored matching keeps the dims)
MLProduct::$aProducts = array(8 => array('ProductId' => 8, 'Price' => 20, 'Variations' => array()));
MagnaDB::$aPrepare[8] = array('products_id' => 8, 'PrimaryCategory' => '30469', 'Verified' => 'OK');
MagnaCompatibleSyncInventory::$aSkuMap['TEE-1'] = array('pID' => 8, 'aID' => 0);
FakeSimplePrice::$aPrices['8|0'] = 21;
MagnaConnector::$aTemu = array(temuRow('TEE-1', 20));
$o->syncPage(array(pageRow('TEE-1', 20)));
check('simple clothing product: its own sync price 21 is sent', sentPrice($o, 'TEE-1') === 21);
check('simple clothing product: nothing stored as unresolved', $o->aStored === array());
check('simple clothing product: no inventory lookup', MagnaConnector::$aSent === array());

$o = reset_world('highest');
MLProduct::$aProducts = array(8 => array('ProductId' => 8, 'Price' => 20, 'Variations' => array()));
MagnaDB::$aPrepare[8] = array('products_id' => 8, 'PrimaryCategory' => '555', 'Verified' => 'OK');
MagnaCompatibleSyncInventory::$aSkuMap['TEE-1'] = array('pID' => 8, 'aID' => 0);
FakeSimplePrice::$aPrices['8|0'] = 21;
MagnaConnector::$aTemu = array(temuRow('TEE-1', 20));
$o->syncPage(array(pageRow('TEE-1', 20)));
check('simple product, category type unknown: its own sync price 21 is sent', sentPrice($o, 'TEE-1') === 21);
check('simple product, category type unknown: nothing stored as unresolved', $o->aStored === array());

echo "== The builder fails: no price, stock synced ==\n";
$o = reset_world('highest');
$o->setAlignment(new ThrowingAlignment($MP));
TestSync::$aShopQuantity['RED-S'] = 5;
$o->syncPage(array(pageRow('RED-S', 10)));
$aItems = sentItems($o);
check('no price after a failure', !array_key_exists('BasePrice', $aItems['RED-S']) && $aItems['RED-S']['Quantity'] === 5);
check('the failure is stored', count($o->aStored) === 1 && strpos($o->aStored[0][1], 'builder failed') !== false);

echo "== No group: own sync price as before ==\n";
$o = reset_world('disabled');
$o->syncPage(array(pageRow('RED-S', 10)));
check('disabled: own sync price 8.5', sentPrice($o, 'RED-S') === 8.5);
check('disabled: nothing loaded, nothing looked up', MLProduct::$aLoads === array() && MagnaConnector::$aSent === array());

$o = reset_world('highest');
MagnaDB::$aPrepare[7]['PrimaryCategory'] = '10802';
$o->syncPage(array(pageRow('RED-S', 10)));
check('not clothing: own sync price 8.5', sentPrice($o, 'RED-S') === 8.5 && sentPrice($o, 'RED-M') === null);
check('not clothing: variants not loaded', MLProduct::$aLoads === array());

$o = reset_world('highest');
MagnaCompatibleSyncInventory::$aSkuMap['OTHER'] = array('pID' => 7, 'aID' => 9);
FakeSimplePrice::$aPrices['7|9'] = 20;
$o->syncPage(array(pageRow('OTHER', 10)));
check('a row of the master that is not a shop variant keeps its own sync price', sentPrice($o, 'OTHER') === 20);

echo "== Price sync off ==\n";
$o = reset_world('highest');
$o = new TestSync($MP, false, true);
$o->syncPage(array(pageRow('RED-S', 10)));
check('price sync off: no price, nothing loaded', sentPrice($o, 'RED-S') === null && MLProduct::$aLoads === array());

echo "== Lowest ==\n";
$o = reset_world('lowest');
$o->syncPage(array(pageRow('RED-M', 12)));
check('lowest: RED-M gets 10', sentPrice($o, 'RED-M') === 10.0);
check('lowest: RED-S (already 10) is not pushed', sentPrice($o, 'RED-S') === null);

echo "== Logging ==\n";
$o = reset_world('highest');
$o->setDebugLevel(MagnaCompatibleSyncInventory::DBGLV_MED);
$o->syncPage(array(pageRow('RED-S', 10), pageRow('RED-M', 12)));
$iSummary = 0;
foreach ($o->aLog as $sLine) {
	if (strpos($sLine, 'Price alignment of product 7 (highest)') !== false) { $iSummary++; $sSummary = $sLine; }
}
check('one group summary per master and run', $iSummary === 1);
check('the summary names the overridden sizes', isset($sSummary) && strpos($sSummary, 'RED-S 10.00 -> 13.00') !== false && strpos($sSummary, '2 colour group(s)') !== false);
$o = reset_world('highest');
$o->syncPage(array(pageRow('RED-S', 10)));
$blSummary = false;
foreach ($o->aLog as $sLine) {
	if (strpos($sLine, 'colour group(s)') !== false) { $blSummary = true; }
}
check('no group summary below the medium debug level', !$blSummary);

echo "\n" . ($GLOBALS['__fail'] === 0 ? "ALL PASS" : "FAILURES") . ": {$GLOBALS['__pass']} passed, {$GLOBALS['__fail']} failed\n";
exit($GLOBALS['__fail'] === 0 ? 0 : 1);
