<?php
/**
 * Standalone tests for the colour price of clothing variants in the upload (TemuCheckinSubmit)
 * and in the verify of the prepare (TemuVerifier).
 *
 * Run: php magnalister/php/modules/temu/tests/TemuCheckinAlignTest.php
 *
 * The real TemuCheckinSubmit (on the upload base stub), TemuVerifier, TemuHelper, colour group
 * builder and TemuPriceAlignment build the payload against fakes: the shop product loader
 * (MLProduct), the API connector (records VerifyAddItems / GetInventoryBySKUs and answers them
 * from fixtures), the config, the database and the stored variation matching. Nothing leaves the
 * process.
 */

error_reporting(E_ALL);

define('_VALID_XTC', true);
define('DIR_MAGNALISTER_MODULES', dirname(__FILE__) . '/stubs/');
define('DIR_MAGNALISTER_INCLUDES', dirname(__FILE__) . '/stubs/');
define('TABLE_MAGNA_COMPAT_ERRORLOG', 'magnalister_magnacompat_errorlog');
define('TABLE_MAGNA_TEMU_PREPARE', 'magnalister_temu_prepare');
define('TABLE_MAGNA_TEMU_CATEGORIES', 'magnalister_temu_categories_marketplace');
define('HTTP_CATALOG_SERVER', 'https://shop.example');
define('DIR_WS_CATALOG', '/shop/');
define('ML_HEADLINE_SUBMIT_PRODUCTS', 'Submitting the data');
define('ML_TEMU_COMPLIANCE_UPLOAD_HEADLINE', 'Sending compliance data');
define('ML_TEMU_CHECKIN_NOTICES_HEADLINE', 'Compliance notes');
define('ML_TEMU_PRICEALIGN_NOTICES_HEADLINE', 'Notes');
// the German runtime text, with HTML entities as in lang/german.php
define('ML_TEMU_PRICEALIGN_NOTICE_NOT_ALIGNED', 'Die Farbpreise von %s wurden nicht angeglichen: %s. Jede Gr&ouml;&szlig;e beh&auml;lt ihren eigenen Preis.');

/** Config fake: $GLOBALS['__cfg'][mpID][key]; a missing key gives the default, as the real one. */
$GLOBALS['__cfg'] = array();
function getDBConfigValue($sKey, $mpID, $mDefault = null) {
	$iMp = (int)$mpID;
	if (isset($GLOBALS['__cfg'][$iMp]) && array_key_exists($sKey, $GLOBALS['__cfg'][$iMp])) {
		return $GLOBALS['__cfg'][$iMp][$sKey];
	}
	return $mDefault;
}

function getCurrencyFromMarketplace($mpID) {
	return 'EUR';
}

class MagnaException extends Exception {
	public $blCritical = true;
	protected $aResponse = array();
	public function __construct($sMessage = '', $aResponse = array()) {
		parent::__construct($sMessage);
		$this->aResponse = $aResponse;
	}
	public function setCriticalStatus($b) { $this->blCritical = $b; }
	public function getResponse() { return $this->aResponse; }
}

class TemuMarketplace {
	public static function getRegionalUnits($mpID) { return array(); }
}

/** Product loader fake: products by id. */
class MLProduct {
	protected static $oInstance = null;
	public static $aProducts = array();
	public static function gi() {
		if (self::$oInstance === null) { self::$oInstance = new self(); }
		return self::$oInstance;
	}
	public function setLanguage($iLang) { return $this; }
	public function setPriceConfig($aConfig) { return $this; }
	public function setQuantityConfig($aConfig) { return $this; }
	public function useMultiDimensionalVariations($bl) { return $this; }
	public function getProductById($pID, $aOptions = array()) {
		return isset(self::$aProducts[$pID]) ? self::$aProducts[$pID] : false;
	}
}

/**
 * Connector fake: records every request. GetInventoryBySKUs is answered from $aTemu or fails
 * with $oInventoryError; VerifyAddItems gets $aVerifyReply, or $oVerifyError is thrown.
 */
class MagnaConnector {
	protected static $oInstance = null;
	public static $aSent = array();
	public static $aTemu = array();
	public static $oInventoryError = null;
	public static $aVerifyReply = array();
	public static $oVerifyError = null;
	public static $aVariationDetails = array();
	public static function gi() {
		if (self::$oInstance === null) { self::$oInstance = new self(); }
		return self::$oInstance;
	}
	public function setTimeOutInSeconds($i) { }
	public function resetTimeOut() { }
	public function submitRequest($aRequest) {
		self::$aSent[] = $aRequest;
		if ($aRequest['ACTION'] === 'GetInventoryBySKUs') {
			if (self::$oInventoryError !== null) {
				throw self::$oInventoryError;
			}
			$aRows = array();
			foreach ($aRequest['DATA'] as $aItem) {
				foreach (self::$aTemu as $aRow) {
					if (strtolower($aRow['SKU']) === strtolower($aItem['SKU'])) {
						$aRows[] = $aRow;
					}
				}
			}
			return array('STATUS' => 'SUCCESS', 'DATA' => $aRows);
		}
		if ($aRequest['ACTION'] === 'VerifyAddItems') {
			if (self::$oVerifyError !== null) {
				throw self::$oVerifyError;
			}
			return self::$aVerifyReply;
		}
		throw new Exception('unexpected request in test: ' . $aRequest['ACTION']);
	}
	public function submitRequestCached($aRequest, $iLifetime, $blPurge = false) {
		if ($aRequest['ACTION'] === 'GetCategoryDetails') {
			return array('DATA' => array('variation_details' => self::$aVariationDetails));
		}
		return array('DATA' => array());
	}
}

/** Database fake: prepare rows and category types; records the writes. */
class MagnaDB {
	protected static $oInstance = null;
	public static $aPrepare = array();
	public static $aCatType = array();
	public static $aCategoryReads = 0;
	public static $aUpdates = array();
	public static $aInserts = array();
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
			self::$aCategoryReads++;
			return array_key_exists($a[1], self::$aCatType) ? array('CatType' => self::$aCatType[$a[1]]) : false;
		}
		return false;
	}
	public function insert($sTable, $aRow) { self::$aInserts[] = array($sTable, $aRow); return true; }
	public function update($sTable, $aRow, $aWhere) { self::$aUpdates[] = array($sTable, $aRow, $aWhere); return true; }
}

$GLOBALS['_MagnaSession'] = array('mpID' => 43705);

require_once(dirname(dirname(__FILE__)) . '/TemuHelper.php'); // real TemuHelper
require_once(dirname(dirname(__FILE__)) . '/checkin/TemuCheckinSubmit.php'); // real TemuCheckinSubmit
require_once(dirname(dirname(__FILE__)) . '/classes/TemuVerifier.php'); // real TemuVerifier
require_once(dirname(dirname(__FILE__)) . '/classes/TemuVariantPriceAlignment.php'); // real builder

/** Opens the upload hooks; a test can hand it a builder. */
class TestTemuCheckinSubmit extends TemuCheckinSubmit {
	public $oInjected = null;
	public function append($pID, $product, &$data) { $this->appendAdditionalData($pID, $product, $data); }
	public function result($aResult) { $this->processSubmitResult($aResult); }
	public function dialogs() { return $this->getFinalDialogs(); }
	public function &session() { return $this->submitSession; }
	protected function getPriceAlignment($mpID) {
		if ($this->oInjected !== null) {
			return $this->oInjected;
		}
		return parent::getPriceAlignment($mpID);
	}
}

/** A builder that fails while building: with an Exception, or with a PHP 7 Error. */
class ThrowingAlignment extends TemuVariantPriceAlignment {
	public $blError = false;
	public function getAlignedPrices($pID, $aUploadItems = null) {
		if ($this->blError) {
			throw new Error('type error in the builder');
		}
		throw new Exception('builder failed');
	}
}

/** A builder that records whether it was asked. */
class RecordingAlignment extends TemuVariantPriceAlignment {
	public $iCalls = 0;
	public function alignUploadItems($pID, $aItems, $sProductLabel = '') {
		$this->iCalls++;
		return parent::alignUploadItems($pID, $aItems, $sProductLabel);
	}
}

$GLOBALS['__pass'] = 0; $GLOBALS['__fail'] = 0;
function check($label, $cond) {
	if ($cond) { $GLOBALS['__pass']++; echo "  PASS  $label\n"; }
	else       { $GLOBALS['__fail']++; echo "  FAIL  $label\n"; }
}

// ---------------------------------------------------------------------------------------------
// Fixtures: master 7 (T-shirt, clothing category 30469), red S 10 / M 13, blue S 9 / M 9.5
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
	)),
);
MagnaConnector::$aVariationDetails = array(
	array('id' => 1001, 'type' => 'select', 'specList' => array(array('specId' => 'R1', 'specName' => 'Red'), array('specId' => 'B1', 'specName' => 'Blue'))),
	array('id' => 3001, 'type' => 'selectAndText', 'specList' => array()),
);

function variant($sSku, $mPrice, $sColour, $sSize) {
	$aColour = $sColour === 'R' ? array('11', 'Rot') : array('12', 'Blau');
	$aSize = array('S' => '21', 'M' => '22');
	return array('VariationId' => $sSku, 'MarketplaceSku' => $sSku, 'Price' => $mPrice, 'Quantity' => 1, 'Variation' => array(
		array('NameId' => '1', 'Name' => 'Farbe', 'ValueId' => $aColour[0], 'Value' => $aColour[1]),
		array('NameId' => '2', 'Name' => 'Groesse', 'ValueId' => $aSize[$sSize], 'Value' => $sSize),
	));
}

function reset_world($sMode = 'highest', $sPriceSync = 'auto') {
	$GLOBALS['__cfg'] = array($GLOBALS['MP'] => array('temu.price.alignvariants' => $sMode, 'temu.inventorysync.price' => $sPriceSync));
	TemuLongtextStore::$aStored = array(TemuLongtextStore::FIELD_SHOP_VARIATION => json_encode($GLOBALS['aDims']));
	TemuLongtextStore::$aRow = array();
	MLProduct::$aProducts = array(7 => array('ProductId' => 7, 'Title' => 'T-Shirt', 'ProductsModel' => 'TS', 'Price' => 10, 'Quantity' => 4,
		'Variations' => array(
			variant('RED-S', 10, 'R', 'S'),
			variant('RED-M', 13, 'R', 'M'),
			variant('BLUE-S', 9, 'B', 'S'),
			variant('BLUE-M', 9.5, 'B', 'M'),
		)));
	MagnaConnector::$aSent = array();
	MagnaConnector::$aTemu = array();
	MagnaConnector::$oInventoryError = null;
	MagnaConnector::$aVerifyReply = array('STATUS' => 'SUCCESS', 'DATA' => array());
	MagnaConnector::$oVerifyError = null;
	MagnaDB::$aPrepare = array(7 => array('products_id' => 7, 'mpID' => $GLOBALS['MP'], 'PrepareType' => 'Apply',
		'SKU' => 'TS', 'Title' => 'T-Shirt', 'Description' => 'Desc', 'PrimaryCategory' => '30469', 'Images' => '',
		'EAN' => '', 'Price' => 10, 'Verified' => 'OK'));
	MagnaDB::$aCatType = array('30469' => '0', '10802' => '1', '555' => null);
	MagnaDB::$aCategoryReads = 0;
	MagnaDB::$aUpdates = array();
	MagnaDB::$aInserts = array();
	TemuVerifier::$aPriceAlignments = array();
}

/** A new upload run (first request), optionally "Upload compliance only". */
function newUpload($blComplianceOnly = false) {
	$_POST = $blComplianceOnly ? array('temu_compliance_only' => '1') : array();
	$o = new TestTemuCheckinSubmit(array('marketplace' => 'temu'));
	$o->init('ADD');
	return $o;
}

/** The submit items of master 7, by SKU. */
function upload($o) {
	$data = array('price' => 10, 'quantity' => 4, 'currency' => 'EUR');
	$o->append(7, array(), $data);
	$aItems = isset($data['submit']['SKU']) ? array($data['submit']) : $data['submit'];
	$aOut = array();
	foreach ($aItems as $aItem) {
		$aOut[$aItem['SKU']] = $aItem;
	}
	return $aOut;
}

function prices($aItems) {
	$aOut = array();
	foreach ($aItems as $sSku => $aItem) {
		$aOut[$sSku] = array($aItem['BasePrice'], $aItem['StandardPrice']);
	}
	return $aOut;
}

function inventoryRequests() {
	$i = 0;
	foreach (MagnaConnector::$aSent as $a) {
		if ($a['ACTION'] === 'GetInventoryBySKUs') { $i++; }
	}
	return $i;
}

$aOwn = array('RED-S' => array(10.0, 10.0), 'RED-M' => array(13.0, 13.0), 'BLUE-S' => array(9.0, 9.0), 'BLUE-M' => array(9.5, 9.5));

// ---------------------------------------------------------------------------------------------
echo "== Upload: colour price ==\n";
reset_world('highest');
$o = newUpload();
$aItems = upload($o);
check('four variant items', array_keys($aItems) === array('RED-S', 'RED-M', 'BLUE-S', 'BLUE-M'));
check('BasePrice and StandardPrice get the colour price', prices($aItems) === array(
	'RED-S' => array(13.0, 13.0), 'RED-M' => array(13.0, 13.0), 'BLUE-S' => array(9.5, 9.5), 'BLUE-M' => array(9.5, 9.5)));
check('the rest of an item is kept (colour spec, master SKU, stock)', TemuPriceAlignment::colourKey($aItems['RED-S']['SpecDetails']) === 'id:R1'
	&& $aItems['RED-S']['MasterSKU'] === 'TS' && $aItems['RED-S']['Quantity'] === 1);
check('with the price sync on, the upload asks no inventory', inventoryRequests() === 0);
$aDialogs = $o->dialogs();
check('no notices, no dialog', $aDialogs === array());

reset_world('lowest');
$aItems = upload(newUpload());
check('lowest: red 10, blue 9', prices($aItems) === array(
	'RED-S' => array(10.0, 10.0), 'RED-M' => array(10.0, 10.0), 'BLUE-S' => array(9.0, 9.0), 'BLUE-M' => array(9.0, 9.0)));

echo "== Upload: no alignment ==\n";
reset_world('disabled');
check('disabled: own prices', prices(upload(newUpload())) === $aOwn);
reset_world('highest');
MagnaDB::$aPrepare[7]['PrimaryCategory'] = '10802';
check('not clothing: own prices', prices(upload(newUpload())) === $aOwn);

echo "== Upload: compliance only ==\n";
reset_world('highest');
$o = newUpload(true);
$o->oInjected = new RecordingAlignment($MP);
check('compliance only: own prices', prices(upload($o)) === $aOwn);
check('compliance only: the alignment is not asked', $o->oInjected->iCalls === 0);

echo "== Upload: the alignment fails -> own prices ==\n";
reset_world('highest');
$o = newUpload();
$o->oInjected = new ThrowingAlignment($MP);
check('exception: own prices', prices(upload($o)) === $aOwn);
$aSession = $o->session();
check('exception: the dialog says why, as plain text', isset($aSession['temuNotices'][0])
	&& $aSession['temuNotices'][0] === "Die Farbpreise von T-Shirt (TS) wurden nicht angeglichen: builder failed. Jede Größe behält ihren eigenen Preis.");
$aDialogs = $o->dialogs();
check('price notes: neutral headline', count($aDialogs) === 1 && $aDialogs[0]['headline'] === 'Notes');
check('the note is escaped once in the dialog', strpos($aDialogs[0]['message'], 'Gr&ouml;&szlig;e') === false && strpos($aDialogs[0]['message'], 'Größe') !== false);

reset_world('highest');
$o = newUpload();
$o->oInjected = new ThrowingAlignment($MP);
$o->oInjected->blError = true;
check('PHP error: own prices', prices(upload($o)) === $aOwn);

reset_world('highest');
MagnaDB::$aCatType['30469'] = null;
$o = newUpload();
check('category type unknown: own prices', prices(upload($o)) === $aOwn);
$aSession = $o->session();
check('category type unknown: the dialog names the reason', count($aSession['temuNotices']) === 1
	&& strpos($aSession['temuNotices'][0], 'T-Shirt (TS)') !== false && strpos($aSession['temuNotices'][0], '30469') !== false);

reset_world('highest');
MagnaDB::$aCatType['30469'] = null;
MLProduct::$aProducts[7]['Variations'] = array();
$o = newUpload();
$aSimple = upload($o);
$aSession = $o->session();
check('simple product, category type unknown: one item with its own price', count($aSimple) === 1);
check('simple product, category type unknown: no notice', empty($aSession['temuNotices']));

echo "== Upload: price sync off -> Temu prices fixed ==\n";
reset_world('highest', 'no');
MagnaConnector::$aTemu = array(
	array('SKU' => 'RED-S', 'Price' => 11, 'MarketplaceStatus' => 'active', 'PriceDisplayStatus' => ''),
	array('SKU' => 'BLUE-S', 'Price' => 9, 'MarketplaceStatus' => 'Active', 'PriceDisplayStatus' => ''),
);
$aItems = upload(newUpload());
check('one inventory lookup', inventoryRequests() === 1);
check('a listed size keeps its Temu price and decides its colour', prices($aItems) === array(
	'RED-S' => array(11.0, 11.0), 'RED-M' => array(11.0, 11.0), 'BLUE-S' => array(9.0, 9.0), 'BLUE-M' => array(9.0, 9.0)));

reset_world('highest', 'no');
MagnaConnector::$oInventoryError = new MagnaException('timeout');
$o = newUpload();
check('inventory lookup fails: own prices', prices(upload($o)) === $aOwn);
check('inventory lookup fails: the error is not critical', MagnaConnector::$oInventoryError->blCritical === false);
$aSession = $o->session();
check('inventory lookup fails: noted', count($aSession['temuNotices']) === 1 && strpos($aSession['temuNotices'][0], 'timeout') !== false);

echo "== Upload: dialog headline ==\n";
reset_world('highest');
$o = newUpload();
$o->result(array('ERRORS' => array(array('ERRORLEVEL' => 'WARNING', 'ERRORMESSAGE' => 'Compliance item missing'))));
$aDialogs = $o->dialogs();
check('only compliance notices: headline as before', count($aDialogs) === 1 && $aDialogs[0]['headline'] === 'Compliance notes');
$o->oInjected = new ThrowingAlignment($MP);
upload($o);
$aDialogs = $o->dialogs();
check('compliance and price notices: one dialog, neutral headline', count($aDialogs) === 1 && $aDialogs[0]['headline'] === 'Notes'
	&& substr_count($aDialogs[0]['message'], '<li>') === 2);
$o->init('ADD');
check('a new run starts without price notes', $o->dialogs() === array());

echo "== Verify ==\n";
reset_world('highest');
MagnaConnector::$aVerifyReply = array('STATUS' => 'SUCCESS', 'DATA' => array(),
	'ERRORS' => array(array('ERRORLEVEL' => 'WARNING', 'ERRORMESSAGE' => 'Compliance item missing')));
$aRes = TemuVerifier::verifyPID($MP, 7);
$aVerify = MagnaConnector::$aSent[count(MagnaConnector::$aSent) - 1];
$aSent = array();
foreach ($aVerify['DATA'] as $aItem) { $aSent[$aItem['SKU']] = $aItem; }
check('verify sends the colour prices', $aVerify['ACTION'] === 'VerifyAddItems' && prices($aSent) === array(
	'RED-S' => array(13.0, 13.0), 'RED-M' => array(13.0, 13.0), 'BLUE-S' => array(9.5, 9.5), 'BLUE-M' => array(9.5, 9.5)));
check('verify ok, the reply warning is kept', $aRes['ok'] === true && $aRes['warnings'] === array('Compliance item missing'));

reset_world('highest');
MagnaDB::$aCatType['30469'] = null;
MagnaConnector::$aVerifyReply = array('STATUS' => 'SUCCESS', 'DATA' => array(),
	'ERRORS' => array(array('ERRORLEVEL' => 'WARNING', 'ERRORMESSAGE' => 'Compliance item missing')));
$aRes = TemuVerifier::verifyPID($MP, 7);
check('verify: the price note survives the reply', count($aRes['warnings']) === 2
	&& $aRes['warnings'][0] === 'Compliance item missing' && strpos($aRes['warnings'][1], 'Die Farbpreise von T-Shirt (TS)') === 0);
check('verify: the price note does not fail the product', $aRes['ok'] === true);

reset_world('highest');
MagnaDB::$aCatType['30469'] = null;
MagnaConnector::$oVerifyError = new MagnaException('[val_verification_failed]', array('ERRORS' => array(
	array('ERRORLEVEL' => 'ERROR', 'ERRORMESSAGE' => 'Base Price too low'),
	array('ERRORLEVEL' => 'WARNING', 'ERRORMESSAGE' => 'Compliance item missing'),
)));
$aRes = TemuVerifier::verifyPID($MP, 7);
check('verify error: the price note survives the failed reply', $aRes['ok'] === false && count($aRes['warnings']) === 2
	&& strpos($aRes['warnings'][1], 'Die Farbpreise') === 0);

reset_world('highest');
TemuVerifier::$aPriceAlignments[$MP] = new ThrowingAlignment($MP);
$aRes = TemuVerifier::verifyPID($MP, 7);
$aVerify = MagnaConnector::$aSent[count(MagnaConnector::$aSent) - 1];
$aSent = array();
foreach ($aVerify['DATA'] as $aItem) { $aSent[$aItem['SKU']] = $aItem; }
check('verify: the alignment fails -> own prices are verified', prices($aSent) === $aOwn);
check('verify: the failure is noted', count($aRes['warnings']) === 1 && strpos($aRes['warnings'][0], 'builder failed') !== false);

reset_world('highest');
TemuVerifier::verifyPID($MP, 7);
TemuVerifier::verifyPID($MP, 7);
check('verify: one builder per marketplace and request', count(TemuVerifier::$aPriceAlignments) === 1 && MagnaDB::$aCategoryReads === 1);

echo "\n" . ($GLOBALS['__fail'] === 0 ? "ALL PASS" : "FAILURES") . ": {$GLOBALS['__pass']} passed, {$GLOBALS['__fail']} failed\n";
exit($GLOBALS['__fail'] === 0 ? 0 : 1);
