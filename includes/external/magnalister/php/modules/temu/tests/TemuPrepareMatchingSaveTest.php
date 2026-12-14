<?php
/**
 * Standalone regression tests for the per-product matching written by the prepare form
 * (TemuReactHelper::saveToApplyTable and saveCategoryIndependentMatching).
 *
 * Run: php magnalister/php/modules/temu/tests/TemuPrepareMatchingSaveTest.php
 *
 * Background 1 (category matching): a product without its own category matching is shown with the category template
 * (Attributes Matching tab). The first per-product save of that form - for example the one
 * attribute the form normalises by itself after loading - was merged into an EMPTY matching
 * instead of that template, because the save request names its category only as
 * ml[variationGroup] and a product that was never prepared has no prepare row to read the
 * category from. The product then held just that one attribute; at Save the template was no
 * longer seeded (the product "has" a matching) and the template's other values - a multiselect,
 * the variation attribute - never reached the upload ("Food Contact Material is missing",
 * "Each variation must have at least 1 attribute").
 *
 * Background 2 (category-independent matching): one bulk preparation edits a single form for the
 * whole selection, but its category-independent saves (weight, dimensions, handling time ...) are
 * posted from the prepare screen, where the request does not resolve the selection. They were
 * written to the first selected product only, and every other product of the bulk run was
 * verified without them ("Weight must be greater than 0", "Handling Time is required").
 */

error_reporting(E_ALL);

define('_VALID_XTC', true);
define('DIR_MAGNALISTER_MODULES', dirname(__FILE__).'/stubs/');
define('DIR_MAGNALISTER_INCLUDES', dirname(__FILE__).'/stubs/');
define('TABLE_MAGNA_SELECTION', 'magnalister_selection');
define('TABLE_MAGNA_TEMU_PREPARE', 'magnalister_temu_prepare');
define('TABLE_MAGNA_TEMU_VARIANTMATCHING', 'magnalister_temu_variantmatching');

/**
 * Database fixture: the category templates, the prepare selection and the prepare row's
 * category. Declared before the helper is loaded so the real class is never reached.
 */
class MagnaDB {

	/** @var array category id => template JSON (Attributes Matching tab) */
	public static $aTemplates = array();

	/** @var array product ids of the 'prepare' selection */
	public static $aSelection = array();

	/** @var string|false PrimaryCategory of the product's prepare row (false = no row) */
	public static $mPrepareCategory = false;

	private static $oInstance = null;

	public static function gi() {
		if (self::$oInstance === null) { self::$oInstance = new self(); }
		return self::$oInstance;
	}

	public function escape($s) { return addslashes($s); }

	public function fetchOne($sQuery) {
		if (strpos($sQuery, 'GET_LOCK') !== false || strpos($sQuery, 'RELEASE_LOCK') !== false) {
			return '1';
		}
		if (strpos($sQuery, 'PrimaryCategory') !== false) {
			return self::$mPrepareCategory;
		}
		return false;
	}

	public function fetchRow($sQuery) {
		if (strpos($sQuery, TABLE_MAGNA_TEMU_VARIANTMATCHING) !== false
			&& preg_match("/MpIdentifier = ['\"]([^'\"]*)['\"]/", $sQuery, $aMatch)
			&& isset(self::$aTemplates[$aMatch[1]])
		) {
			// The category template is read as "data", the category-independent one as "ShopVariation".
			return array('data' => self::$aTemplates[$aMatch[1]], 'ShopVariation' => self::$aTemplates[$aMatch[1]]);
		}
		return false;
	}

	public function fetchArray($sQuery, $blSingleField = false) {
		if (strpos($sQuery, TABLE_MAGNA_SELECTION) !== false && strpos($sQuery, "'prepare'") !== false) {
			return self::$aSelection;
		}
		return array();
	}

	public function query($sQuery) { return true; }
	public function update($sTable, $aData, $aWhere) { return true; }

	/** @var array rows written to a template table by batchinsert() */
	public static $aTemplateWrites = array();

	public function batchinsert($sTable, $aRows, $blIgnore = false, $aUpdateFields = array()) {
		foreach ($aRows as $aRow) { self::$aTemplateWrites[] = $aRow; }
		return true;
	}
}

/** The service is not reachable: category lookups fail open, as they do on an API outage. */
class MagnaConnector {
	public static function gi() { return new self(); }
	public function submitRequestCached($aRequest, $iLifeTime = 0) { throw new Exception('offline'); }
	public function submitRequest($aRequest) { throw new Exception('offline'); }
}

require_once(dirname(dirname(__FILE__)).'/classes/TemuReactHelper.php');

$GLOBALS['__pass'] = 0; $GLOBALS['__fail'] = 0;
function check($label, $cond) {
	if ($cond) { $GLOBALS['__pass']++; echo "  PASS  $label\n"; }
	else       { $GLOBALS['__fail']++; echo "  FAIL  $label\n"; }
}

/** @return array product id => decoded ShopVariation of the last write per product */
function writtenShopVariation() {
	$aOut = array();
	foreach (TemuLongtextStore::$aWritten as $aWrite) {
		if ($aWrite[1] === TemuLongtextStore::FIELD_SHOP_VARIATION) {
			$aOut[$aWrite[0]] = json_decode($aWrite[2], true);
		}
	}
	return $aOut;
}

/** Runs one save on the Product Preparation screen (view=apply) for the given selection. */
function saveOnPrepareScreen($aSelection, $aChange, $sCategory) {
	TemuLongtextStore::$aWritten = array();
	MagnaDB::$aSelection = $aSelection;
	$_GET['view'] = 'apply';
	$oHelper = new TemuReactHelper(43705, 0);
	$oHelper->saveToApplyTable($aChange, array('variationGroup' => $sCategory));
	return writtenShopVariation();
}

// Category 10802 template: a single-select, a multiselect and a variation attribute.
MagnaDB::$aTemplates['10802'] = json_encode(array(
	'prop_121' => array('Code' => 'attribute_value', 'Values' => '2148', 'Kind' => 'Matching',
	                    'Required' => true, 'DataType' => 'select', 'AttributeName' => 'Material'),
	'prop_8319' => array('Code' => 'attribute_value', 'Values' => array('540126', '540128'), 'Kind' => 'Matching',
	                     'Required' => true, 'DataType' => 'multiselect', 'AttributeName' => 'Food Contact Material'),
	'variation_dim_1001' => array('Code' => 'freetext', 'Values' => 'White', 'AttributeName' => 'Color'),
));

// The one attribute the form saves by itself after loading (single-select, normalised value).
$aMaterialChange = array(
	'prop_121' => array('Code' => 'attribute_value', 'Values' => '2148', 'Kind' => 'Matching',
	                    'Required' => false, 'DataType' => 'select', 'AttributeName' => 'Material'),
);

echo "== Test 1: product never prepared - the first save starts from the category template ==\n";
TemuLongtextStore::$aStored = array();
MagnaDB::$mPrepareCategory = false;
$aWritten = saveOnPrepareScreen(array(14), $aMaterialChange, '10802');
check('a ShopVariation was written for product 14', isset($aWritten[14]) && is_array($aWritten[14]));
check('the saved attribute is there with its new value', isset($aWritten[14]['prop_121']['Required']) && $aWritten[14]['prop_121']['Required'] === false);
check('the template multiselect is kept (Food Contact Material)', isset($aWritten[14]['prop_8319']['Values']) && $aWritten[14]['prop_8319']['Values'] === array('540126', '540128'));
check('the template variation attribute is kept (Color)', isset($aWritten[14]['variation_dim_1001']['Values']) && $aWritten[14]['variation_dim_1001']['Values'] === 'White');

echo "== Test 2: bulk preparation of two never-prepared products - both start from the template ==\n";
$aWritten = saveOnPrepareScreen(array(14, 16), $aMaterialChange, '10802');
check('both products written', isset($aWritten[14], $aWritten[16]));
check('product 16 keeps the template multiselect', isset($aWritten[16]['prop_8319']));
check('product 16 keeps the template variation attribute', isset($aWritten[16]['variation_dim_1001']));

echo "== Test 3: product with its own matching - the save merges into it, not into the template ==\n";
TemuLongtextStore::$aStored = array(TemuLongtextStore::FIELD_SHOP_VARIATION => json_encode(array(
	'prop_121' => array('Code' => 'attribute_value', 'Values' => '2150', 'Kind' => 'Matching', 'AttributeName' => 'Material'),
	'prop_7317' => array('Code' => 'freetext', 'Values' => 'own', 'AttributeName' => 'Own attribute'),
)));
$aWritten = saveOnPrepareScreen(array(14), $aMaterialChange, '10802');
check('own attribute kept', isset($aWritten[14]['prop_7317']['Values']) && $aWritten[14]['prop_7317']['Values'] === 'own');
check('changed attribute updated', isset($aWritten[14]['prop_121']['Values']) && $aWritten[14]['prop_121']['Values'] === '2148');
check('template not mixed into an existing matching', !isset($aWritten[14]['prop_8319']) && !isset($aWritten[14]['variation_dim_1001']));
TemuLongtextStore::$aStored = array();

echo "== Test 4: removing an attribute from a never-prepared product keeps the rest of the template ==\n";
$aWritten = saveOnPrepareScreen(array(14), array('prop_8319' => null), '10802');
check('removed attribute is gone', isset($aWritten[14]) && !isset($aWritten[14]['prop_8319']));
check('the other template values stay', isset($aWritten[14]['prop_121'], $aWritten[14]['variation_dim_1001']));

/** @return array product id => decoded category-independent matching of the last write per product */
function writtenCategoryIndependent() {
	$aOut = array();
	foreach (TemuLongtextStore::$aWritten as $aWrite) {
		if ($aWrite[1] === TemuLongtextStore::FIELD_CATEGORY_INDEPENDENT) {
			$aOut[$aWrite[0]] = json_decode($aWrite[2], true);
		}
	}
	return $aOut;
}

/**
 * Runs one category-independent save as the prepare screen posts it: view=prepare (the request
 * does not carry view=apply) and the first selected product as customIdentifier.
 */
function saveCategoryIndependentOnPrepareScreen($aSelection, $iCustomIdentifier, $aChange) {
	TemuLongtextStore::$aWritten = array();
	MagnaDB::$aTemplateWrites = array();
	MagnaDB::$aSelection = $aSelection;
	$_GET['view'] = 'prepare';
	$oHelper = new TemuReactHelper(43705, $iCustomIdentifier);
	$oHelper->saveCategoryIndependentMatching($aChange);
	return writtenCategoryIndependent();
}

// Global category-independent template (Attributes Matching tab).
MagnaDB::$aTemplates['category_independent_attributes'] = json_encode(array(
	'Weight'        => array('Code' => 'weight_value', 'AttributeName' => 'Weight'),
	'Length'        => array('Code' => 'freetext', 'Values' => '15', 'AttributeName' => 'Length'),
	'Handling Time' => array('Code' => 'attribute_value', 'Values' => '1', 'AttributeName' => 'Handling Time'),
));
$aWeightFromDatabase = array('Weight' => array(
	'Code' => 'database_value', 'Values' => array('Table' => 'products', 'Column' => 'products_weight', 'Alias' => ''),
	'AttributeName' => 'Weight',
));
TemuLongtextStore::$aStored = array();

echo "== Test 5: bulk preparation - a category-independent save reaches every selected product ==\n";
$aWritten = saveCategoryIndependentOnPrepareScreen(array(14, 16), 14, $aWeightFromDatabase);
check('product 14 written', isset($aWritten[14]['Weight']['Code']) && $aWritten[14]['Weight']['Code'] === 'database_value');
check('product 16 written as well', isset($aWritten[16]['Weight']['Code']) && $aWritten[16]['Weight']['Code'] === 'database_value');
check('product 16 also gets the rest of the matching (handling time)', isset($aWritten[16]['Handling Time']['Values']) && $aWritten[16]['Handling Time']['Values'] === '1');

echo "== Test 6: no selection - the single product of the save is written ==\n";
$aWritten = saveCategoryIndependentOnPrepareScreen(array(), 14, $aWeightFromDatabase);
check('only product 14 written', array_keys($aWritten) === array(14));

echo "== Test 7: Attributes Matching tab (no product) - the template is written, no product ==\n";
$aWritten = saveCategoryIndependentOnPrepareScreen(array(14, 16), 0, $aWeightFromDatabase);
check('no product written', empty($aWritten));
check('template written', count(MagnaDB::$aTemplateWrites) === 1 && MagnaDB::$aTemplateWrites[0]['MpIdentifier'] === 'category_independent_attributes');

echo "\n".($GLOBALS['__fail'] === 0 ? "ALL PASS" : "FAILURES").": {$GLOBALS['__pass']} passed, {$GLOBALS['__fail']} failed\n";
exit($GLOBALS['__fail'] === 0 ? 0 : 1);
