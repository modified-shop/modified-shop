<?php
/**
 * Standalone regression tests for Temu variation-dimension → SpecDetails resolution.
 *
 * Run: php magnalister/php/modules/temu/tests/TemuVariationSpecTest.php
 *
 * Covers the two defects fixed alongside the freetext SpecDetails fix:
 *  - Shop-backed variation dims (Code = products_id / title / database_value, or UseShopValues
 *    with no scalar Values) must be resolved via the shop-value resolver instead of being dropped
 *    from SpecDetails — on the simple/base path AND the per-variant path.
 *  - A database_value matching stores Values as the associative {Table, Column, Alias} config; it
 *    must NOT be mistaken for a Shop/Marketplace mapping list.
 *
 * Also covers the per-variant SpecDetails outside the upload:
 *  - buildSubmitItems() sends the same payload as before buildVariantSpecDetails() was split off
 *    (golden payload of a master with two variation dimensions).
 *  - buildVariantSpecDetails() returns the SpecDetails the upload sends, keyed by MarketplaceSku,
 *    and passes its purge flag to the product load (getProductDataForMatching()).
 *
 * The real production classes are loaded standalone via a tiny stub tree (tests/stubs/) so no
 * shop framework / DB is required; the shop-value lookup is injected as a mock.
 */

error_reporting(E_ALL);

define('_VALID_XTC', true);
define('DIR_MAGNALISTER_MODULES', dirname(__FILE__) . '/stubs/');
define('DIR_MAGNALISTER_INCLUDES', dirname(__FILE__) . '/stubs/');
define('HTTP_CATALOG_SERVER', 'https://shop.example');
define('DIR_WS_CATALOG', '/shop/');

// Fakes for the upload payload tests (Test 4+): config, currency, product load and the cached
// category requests. The pure tests above do not reach any of them.
function getDBConfigValue($sKey, $mpID, $mDefault = null) {
	return $mDefault;
}

function getCurrencyFromMarketplace($mpID) {
	return 'EUR';
}

/** Records every product load with its options. */
class MLProduct {
	public static $aLoads = array();
	public static function gi() { return new self(); }
	public function setLanguage($iLang) { return $this; }
	public function getProductById($pID, $aOptions = array()) {
		self::$aLoads[] = array('pID' => $pID, 'options' => $aOptions);
		return array('ProductId' => $pID, 'Title' => 'Shirt');
	}
}

/** Cached category requests: the variation details of the fixture category, the CI attribute names. */
class MagnaConnector {
	public static $aVariationDetails = array();
	public static function gi() { return new self(); }
	public function submitRequestCached($aRequest, $iLifetime, $blPurge = false) {
		if ($aRequest['ACTION'] === 'GetCategoryDetails') {
			return array('DATA' => array('variation_details' => self::$aVariationDetails));
		}
		if ($aRequest['ACTION'] === 'GetCategoryIndependentAttributes') {
			return array('DATA' => array('attributes' => array('Shipping Template' => array('name' => 'CostTemplateId'))));
		}
		throw new Exception('unexpected request in test');
	}
}

require_once(dirname(dirname(__FILE__)) . '/TemuHelper.php'); // real TemuHelper (+ real resolver via stub)
require_once(dirname(dirname(__FILE__)) . '/classes/TemuPriceAlignment.php');

/**
 * Mock shop-value resolver — mirrors the real convertMatchingToNameValue() cases the tests need
 * (products_id, title, database_value) and records which dimensions it was asked to resolve.
 */
class MockAttrMatch {
	public $receivedKeys = array();
	public function convertMatchingToNameValue($aMatching, $aProductData, $bLimit = false) {
		$this->receivedKeys = array_keys($aMatching);
		$aOut = array();
		foreach ($aMatching as $sKey => $aAttr) {
			$sCode = isset($aAttr['Code']) ? $aAttr['Code'] : '';
			switch ($sCode) {
				case 'products_id':   $aOut[$sKey] = $aProductData['ProductId']; break;
				case 'title':         $aOut[$sKey] = $aProductData['Title'];     break;
				case 'database_value':$aOut[$sKey] = 'DBVAL_' . $aAttr['Values']['Column']; break;
				default:              $aOut[$sKey] = isset($aAttr['Values']) && !is_array($aAttr['Values']) ? $aAttr['Values'] : '';
			}
		}
		return $aOut;
	}
}

$GLOBALS['__pass'] = 0; $GLOBALS['__fail'] = 0;
function check($label, $cond) {
	if ($cond) { $GLOBALS['__pass']++; echo "  PASS  $label\n"; }
	else       { $GLOBALS['__fail']++; echo "  FAIL  $label\n"; }
}

$aProductData = array('ProductId' => 2, 'Title' => 'Gambio Manual', 'ProductsModel' => 'test');

// A representative set of variation dimensions covering every matching shape.
$aDims = array(
	'variation_dim_100' => array('Code' => 'freetext',       'Values' => '12', 'AttributeName' => 'Quantity'),
	'variation_dim_200' => array('Code' => 'products_id', 'UseShopValues' => true, 'AttributeName' => 'Color'),
	'variation_dim_300' => array('Code' => 'title',                              'AttributeName' => 'Style'),
	'variation_dim_400' => array('Code' => 'database_value',
	                             'Values' => array('Table' => 'products', 'Column' => 'products_ean', 'Alias' => 'ean'),
	                             'AttributeName' => 'Material'),
	'variation_dim_500' => array('Code' => '2', 'UseShopValues' => true, 'AttributeName' => 'Size',
	                             'Values' => array(
	                                 1 => array('Shop' => array('Key' => '1', 'Value' => 'S'),
	                                            'Marketplace' => array('Key' => 'S', 'Value' => 'S')),
	                             )),
);

echo "== Test 1: resolveVariationDimsShopValues classification & resolution ==\n";
$oMock = new MockAttrMatch();
$aResolved = TemuHelper::resolveVariationDimsShopValues($aDims, $aProductData, $oMock);

// P1#1: shop-attribute-coded dims are resolved (not dropped).
check('products_id resolved to shop ProductId (2)', isset($aResolved['variation_dim_200']['Values']) && (string)$aResolved['variation_dim_200']['Values'] === '2');
check('title resolved to shop Title',               isset($aResolved['variation_dim_300']['Values']) && $aResolved['variation_dim_300']['Values'] === 'Gambio Manual');
// P1#2: database_value config is routed to the resolver (not treated as a mapping list).
check('database_value routed to resolver',          in_array('variation_dim_400', $oMock->receivedKeys, true));
check('database_value resolved value injected',     isset($aResolved['variation_dim_400']['Values']) && $aResolved['variation_dim_400']['Values'] === 'DBVAL_products_ean');
check('resolved dims re-coded as freetext',         $aResolved['variation_dim_200']['Code'] === 'freetext' && $aResolved['variation_dim_400']['Code'] === 'freetext');
// Untouched shapes: scalar freetext + genuine Shop/Marketplace mapping list must NOT be resolved.
check('freetext scalar NOT sent to resolver',       !in_array('variation_dim_100', $oMock->receivedKeys, true));
check('genuine mapping list NOT sent to resolver',  !in_array('variation_dim_500', $oMock->receivedKeys, true));
check('mapping list left untouched',                is_array($aResolved['variation_dim_500']['Values']) && isset($aResolved['variation_dim_500']['Values'][1]['Shop']));

echo "== Test 2: buildSpecDetails emits every dimension (nothing dropped) ==\n";
$aSpec = TemuHelper::buildSpecDetails($aResolved); // empty $aVariationDetails → legacy placement
$aParents = array();
foreach ($aSpec as $e) { $aParents[(int)$e['parentSpecId']] = $e; }
check('Quantity (100) present',      isset($aParents[100]));
check('Color/products_id (200) present', isset($aParents[200]));
check('Style/title (300) present',   isset($aParents[300]));
check('Material/database (400) present', isset($aParents[400]));
check('Size/mapping (500) present',  isset($aParents[500]));

echo "== Test 3: per-variant resolver keeps SpecDetails on every child SKU ==\n";
// Two variants; the shop-backed dims are product-level (same across combos), the mapping axis differs.
foreach (array('S', 'M') as $sVariantSize) {
	$aVarValByDim = array(500 => $sVariantSize); // this variant's value on the Size axis
	$aChildSpec = TemuVariantSpecResolver::resolve($aResolved, $aVarValByDim, array());
	$aChildParents = array();
	foreach ($aChildSpec as $e) { $aChildParents[(int)$e['parentSpecId']] = true; }
	check("variant $sVariantSize: products_id (200) present", isset($aChildParents[200]));
	check("variant $sVariantSize: database (400) present",    isset($aChildParents[400]));
}

// Fixture master for the upload payload: two variation dimensions (colour 1001 with preset ids,
// size 3001 with shop values and a custom name) and one literal dimension; variants with a
// missing colour mapping, an unreadable price, own images, an empty SKU and a non-array entry.
$iFixMpID = 43705;
$iFixPID  = 7;
$aFixPrepare = array(
	'SKU'             => 'SHIRT',
	'Title'           => 'Shirt',
	'Description'     => 'Desc',
	'PrimaryCategory' => '30469',
	'EAN'             => '',
	'Price'           => 9,
	'Images'          => json_encode(array('front.jpg', 'back.jpg')),
);
$aFixBase = array('price' => 9.99, 'quantity' => 20, 'currency' => 'EUR');
$aFixDims = array(
	'variation_dim_1001' => array('Code' => '1', 'AttributeName' => 'Farbe', 'Values' => array(
		array('Shop' => array('Key' => '11', 'Value' => 'Rot'),  'Marketplace' => array('Key' => 'R1', 'Value' => 'Red')),
		array('Shop' => array('Key' => '12', 'Value' => 'Blau'), 'Marketplace' => array('Key' => 'B1', 'Value' => 'Blue')),
	)),
	'variation_dim_3001' => array('Code' => '2', 'AttributeName' => 'Groesse', 'UseShopValues' => true, 'Values' => array(
		array('Shop' => array('Key' => '21', 'Value' => 'S'), 'Marketplace' => array('Key' => '', 'Value' => '')),
		array('Shop' => array('Key' => '22', 'Value' => 'M'), 'Marketplace' => array('Key' => 'M-ID', 'Value' => 'M')),
	)),
	'variation_dim_400' => array('Code' => 'freetext', 'Values' => '1.5', 'AttributeName' => 'Weight'),
	'prop_77' => array('Code' => 'freetext', 'Values' => 'Cotton'),
);
$aFixVariationDetails = array(
	array('id' => 1001, 'type' => 'select', 'specList' => array(array('specId' => 'R1', 'specName' => 'Red'), array('specId' => 'B1', 'specName' => 'Blue'))),
	array('id' => 3001, 'type' => 'selectAndText', 'specList' => array(array('specId' => 'M-ID', 'specName' => 'M'))),
);
$aFixVariants = array(
	array('VariationId' => 'v1', 'MarketplaceSku' => 'SHIRT-RED-S', 'Price' => 10, 'Quantity' => 3, 'EAN' => '4000000000011',
	      'Variation' => array(array('NameId' => '1', 'Name' => 'Farbe', 'ValueId' => '11', 'Value' => 'Rot'), array('NameId' => '2', 'Name' => 'Groesse', 'ValueId' => '21', 'Value' => 'S'))),
	array('VariationId' => 'v2', 'MarketplaceSku' => 'SHIRT-RED-M', 'Price' => '12.499', 'Quantity' => '4',
	      'Variation' => array(array('NameId' => '1', 'Name' => 'Farbe', 'ValueId' => '11', 'Value' => 'Rot'), array('NameId' => '2', 'Name' => 'Groesse', 'ValueId' => '22', 'Value' => 'M'))),
	array('VariationId' => 'v3', 'MarketplaceSku' => 'SHIRT-BLUE-S', 'Price' => 11.004, 'Quantity' => 0,
	      'Variation' => array(array('NameId' => '1', 'Name' => 'Farbe', 'ValueId' => '12', 'Value' => 'Blau'), array('NameId' => '2', 'Name' => 'Groesse', 'ValueId' => '21', 'Value' => 'S'))),
	array('VariationId' => 'v4', 'MarketplaceSku' => 'SHIRT-GREEN-S', 'Price' => 'n/a', 'Quantity' => 1,
	      'Variation' => array(array('NameId' => '1', 'Name' => 'Farbe', 'ValueId' => '13', 'Value' => 'Gruen'), array('NameId' => '2', 'Name' => 'Groesse', 'ValueId' => '21', 'Value' => 'S'))),
	'junk',
	array('VariationId' => 'v6', 'MarketplaceSku' => '', 'Price' => 13, 'Quantity' => 2,
	      'Variation' => array(array('NameId' => '1', 'Name' => 'Colour', 'ValueId' => '12', 'Value' => 'Blue'), array('NameId' => '2', 'Name' => 'Size', 'ValueId' => '22', 'Value' => 'M'))),
);
$aFixPictures = array(array('VariationId' => 'v3', 'Images' => array('blue.jpg')));

/** Sets the stored matching of the fixture master; a CI matching makes the base item load the product too. */
function useFixtureStore($aDims) {
	TemuLongtextStore::$aStored = array(TemuLongtextStore::FIELD_SHOP_VARIATION => json_encode($aDims));
	TemuLongtextStore::$aRow = array('CategoryIndependentShopVariationId' => json_encode(array(
		'Shipping Template' => array('Code' => 'freetext', 'Values' => 'LFT-1'),
	)));
	MagnaConnector::$aVariationDetails = $GLOBALS['aFixVariationDetails'];
	MLProduct::$aLoads = array();
}

echo "== Test 4: upload payload of a variant master is unchanged (golden) ==\n";
useFixtureStore($aFixDims);
$aItems = TemuHelper::buildSubmitItems($iFixMpID, $iFixPID, $aFixPrepare, $aFixBase, $aFixVariants, $aFixPictures);
// Captured from buildSubmitItems() before the per-variant SpecDetails moved into their own
// function (same output on PHP 7.4 and 8.5). The md5 of serialize() also pins the value types
// (int vs float), which JSON does not show.
$sGoldenItems = '[{"SKU":"SHIRT-RED-S","ProductName":"Shirt : Rot : S","Description":"Desc","CatId":"30469","EAN":"4000000000011","StandardPrice":10,"BasePrice":10,"Currency":"EUR","Quantity":3,"Images":["front.jpg","back.jpg"],"MasterDetailImage":["front.jpg","back.jpg"],"CategoryIndependentAttributes":{"CostTemplateId":"LFT-1"},"CostTemplateId":"LFT-1","MasterSKU":"SHIRT","MasterProductName":"Shirt","SpecDetails":[{"parentSpecId":1001,"specId":"R1"},{"parentSpecId":3001,"specName":"S"},{"parentSpecId":400,"specId":1.5}]},{"SKU":"SHIRT-RED-M","ProductName":"Shirt : Rot : M","Description":"Desc","CatId":"30469","EAN":"","StandardPrice":12.5,"BasePrice":12.5,"Currency":"EUR","Quantity":4,"Images":["front.jpg","back.jpg"],"MasterDetailImage":["front.jpg","back.jpg"],"CategoryIndependentAttributes":{"CostTemplateId":"LFT-1"},"CostTemplateId":"LFT-1","MasterSKU":"SHIRT","MasterProductName":"Shirt","SpecDetails":[{"parentSpecId":1001,"specId":"R1"},{"parentSpecId":3001,"specName":"M-ID"},{"parentSpecId":400,"specId":1.5}]},{"SKU":"SHIRT-BLUE-S","ProductName":"Shirt : Blau : S","Description":"Desc","CatId":"30469","EAN":"","StandardPrice":11,"BasePrice":11,"Currency":"EUR","Quantity":0,"Images":["https:\/\/shop.example\/shop\/blue.jpg"],"MasterDetailImage":["front.jpg","back.jpg"],"CategoryIndependentAttributes":{"CostTemplateId":"LFT-1"},"CostTemplateId":"LFT-1","MasterSKU":"SHIRT","MasterProductName":"Shirt","SpecDetails":[{"parentSpecId":1001,"specId":"B1"},{"parentSpecId":3001,"specName":"S"},{"parentSpecId":400,"specId":1.5}]},{"SKU":"SHIRT-GREEN-S","ProductName":"Shirt : Gruen : S","Description":"Desc","CatId":"30469","EAN":"","StandardPrice":9.99,"BasePrice":9.99,"Currency":"EUR","Quantity":1,"Images":["front.jpg","back.jpg"],"MasterDetailImage":["front.jpg","back.jpg"],"CategoryIndependentAttributes":{"CostTemplateId":"LFT-1"},"CostTemplateId":"LFT-1","MasterSKU":"SHIRT","MasterProductName":"Shirt","SpecDetails":[{"parentSpecId":3001,"specName":"S"},{"parentSpecId":400,"specId":1.5}]},{"SKU":"SHIRT","ProductName":"Shirt : Blue : M","Description":"Desc","CatId":"30469","EAN":"","StandardPrice":13,"BasePrice":13,"Currency":"EUR","Quantity":2,"Images":["front.jpg","back.jpg"],"MasterDetailImage":["front.jpg","back.jpg"],"CategoryIndependentAttributes":{"CostTemplateId":"LFT-1"},"CostTemplateId":"LFT-1","MasterSKU":"SHIRT","MasterProductName":"Shirt","SpecDetails":[{"parentSpecId":1001,"specId":"B1"},{"parentSpecId":3001,"specName":"M-ID"},{"parentSpecId":400,"specId":1.5}]}]';
$sGoldenLoads = '[{"pID":7,"options":{"sameVariationsToAttributes":true,"purgeVariations":true}},{"pID":7,"options":{"sameVariationsToAttributes":true,"purgeVariations":true}}]';
check('payload equals the golden payload (JSON)', json_encode($aItems) === $sGoldenItems);
check('payload equals the golden payload (types)', md5(serialize($aItems)) === '8b84be35deb66d7c41d93e51c93a9d28');
check('product loads and their options are unchanged', json_encode(MLProduct::$aLoads) === $sGoldenLoads);

echo "== Test 5: buildVariantSpecDetails gives the SpecDetails the upload sends ==\n";
$aUploadSpecs = array();
foreach ($aItems as $aItem) {
	$aUploadSpecs[$aItem['SKU']] = isset($aItem['SpecDetails']) ? $aItem['SpecDetails'] : array();
}
useFixtureStore($aFixDims);
$aSpecs = TemuHelper::buildVariantSpecDetails($iFixMpID, $iFixPID, $aFixPrepare, $aFixVariants);
check('keyed by MarketplaceSku, variant without SKU and non-array entry left out',
	array_keys($aSpecs) === array('SHIRT-RED-S', 'SHIRT-RED-M', 'SHIRT-BLUE-S', 'SHIRT-GREEN-S'));
$blSame = true;
foreach ($aSpecs as $sSku => $aSpec) {
	if (serialize($aSpec) !== serialize($aUploadSpecs[$sSku])) {
		$blSame = false;
	}
}
check('every SpecDetails equals the uploaded one (values and types)', $blSame);
check('a variant without a colour mapping has no colour entry', TemuPriceAlignment::colourKey($aSpecs['SHIRT-GREEN-S']) === null);
check('colour keys: red sizes share one, blue differs',
	TemuPriceAlignment::colourKey($aSpecs['SHIRT-RED-S']) === 'id:R1'
	&& TemuPriceAlignment::colourKey($aSpecs['SHIRT-RED-M']) === 'id:R1'
	&& TemuPriceAlignment::colourKey($aSpecs['SHIRT-BLUE-S']) === 'id:B1');
check('only one product load (no base payload built)', count(MLProduct::$aLoads) === 1);

useFixtureStore($aFixDims);
check('no variants: empty', TemuHelper::buildVariantSpecDetails($iFixMpID, $iFixPID, $aFixPrepare, array()) === array()
	&& TemuHelper::buildVariantSpecDetails($iFixMpID, $iFixPID, $aFixPrepare, null) === array());
check('no variants: no product load', count(MLProduct::$aLoads) === 0);
useFixtureStore(array('prop_77' => array('Code' => 'freetext', 'Values' => 'Cotton')));
check('no variation_dim_* matching: empty', TemuHelper::buildVariantSpecDetails($iFixMpID, $iFixPID, $aFixPrepare, $aFixVariants) === array());
check('no variation_dim_* matching: no product load', count(MLProduct::$aLoads) === 0);

useFixtureStore($aFixDims);
MagnaConnector::$aVariationDetails = array();
$aSpecs = TemuHelper::buildVariantSpecDetails($iFixMpID, $iFixPID, $aFixPrepare, $aFixVariants);
check('without category details: legacy specId placement',
	$aSpecs['SHIRT-RED-S'] === array(
		array('parentSpecId' => 1001, 'specId' => 'R1'), array('parentSpecId' => 3001, 'specId' => 'S'), array('parentSpecId' => 400, 'specId' => 1.5),
	));

echo "== Test 6: purge flag of the product load ==\n";
useFixtureStore($aFixDims);
TemuHelper::buildVariantSpecDetails($iFixMpID, $iFixPID, $aFixPrepare, $aFixVariants, false);
check('purge off: product loaded without purge', count(MLProduct::$aLoads) === 1
	&& MLProduct::$aLoads[0]['options']['purgeVariations'] === false
	&& MLProduct::$aLoads[0]['options']['sameVariationsToAttributes'] === true);
useFixtureStore($aFixDims);
TemuHelper::buildVariantSpecDetails($iFixMpID, $iFixPID, $aFixPrepare, $aFixVariants);
check('default: product loaded with purge', MLProduct::$aLoads[0]['options']['purgeVariations'] === true);
MLProduct::$aLoads = array();
TemuHelper::getProductDataForMatching($iFixMpID, $iFixPID);
TemuHelper::getProductDataForMatching($iFixMpID, $iFixPID, false);
check('getProductDataForMatching: default purges, false does not',
	MLProduct::$aLoads[0]['options']['purgeVariations'] === true && MLProduct::$aLoads[1]['options']['purgeVariations'] === false);

echo "\n" . ($GLOBALS['__fail'] === 0 ? "ALL PASS" : "FAILURES") . ": {$GLOBALS['__pass']} passed, {$GLOBALS['__fail']} failed\n";
exit($GLOBALS['__fail'] === 0 ? 0 : 1);
