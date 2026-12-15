<?php
/**
 * Standalone regression tests for the image selection written when a product is prepared
 * (TemuProductSaver::preparePropertiesRow).
 *
 * Run: php magnalister/php/modules/temu/tests/TemuPrepareImageFallbackTest.php
 *
 * Background: the prepare form posts an image selection per product, but a BULK preparation has no
 * per-product image widget, so nothing is posted. The row was then written with no Images at all
 * and every product of that bulk run was rejected by the service with "Temu requires at least 1
 * image per SKU. No usable image provided." - even though the products carry images in the shop.
 *
 * The sibling marketplaces fall back to the product's own shop images when the form carries no
 * selection; Temu did not. These tests pin that fallback, and pin that an explicit selection still
 * wins over it.
 *
 * Image values are stored as plain file names: resolveImageUrls() prefixes the configured image
 * path at submit time and leaves absolute URLs alone, so the base path stays configurable after a
 * product has been prepared.
 */

error_reporting(E_ALL);

define('_VALID_XTC', true);
define('DIR_MAGNALISTER_MODULES', dirname(__FILE__).'/stubs/');
define('DIR_MAGNALISTER_INCLUDES', dirname(__FILE__).'/stubs/');
define('TABLE_MAGNA_TEMU_PREPARE', 'magnalister_temu_prepare');
define('TABLE_MAGNA_TEMU_VARIANTMATCHING', 'magnalister_temu_variantmatching');

/**
 * Product fixture: what the shop knows about the article being prepared.
 * Declared before the saver is loaded so the real class is never reached.
 */
class MLProduct {

	/** @var array file names the product carries in the shop */
	public static $aImages = array();

	/** @var array product row returned by getProductById() */
	public static $aProduct = array(
		'ProductsModel' => 'art00',
		'Title'         => 'Peach Floral Print Shift Dress',
		'Description'   => 'desc',
		'EAN'           => '',
		'Price'         => 10.0,
	);

	private static $oInstance = null;

	public static function gi() {
		if (self::$oInstance === null) { self::$oInstance = new self(); }
		return self::$oInstance;
	}

	public function setLanguage($x) { return $this; }
	public function setPriceConfig($x) { return $this; }
	public function getProductById($pID) { return self::$aProduct; }
	public function getAllImagesByProductsId($pID) { return self::$aImages; }
}

function getDBConfigValue($sKey, $mpID = 0, $mDefault = '') {
	return $mDefault;
}

require_once(dirname(dirname(__FILE__)).'/classes/TemuProductSaver.php'); // real saver

/** Exposes the protected row builder. */
class SaverProbe extends TemuProductSaver {
	public function buildRow($pID, $sCategory, $aOverrides = array()) {
		return $this->preparePropertiesRow($pID, $sCategory, $aOverrides);
	}
}

$GLOBALS['__pass'] = 0; $GLOBALS['__fail'] = 0;
function check($label, $cond) {
	if ($cond) { $GLOBALS['__pass']++; echo "  PASS  $label\n"; }
	else       { $GLOBALS['__fail']++; echo "  FAIL  $label\n"; }
}

function imagesOf($aRow) {
	return isset($aRow['Images']) ? json_decode($aRow['Images'], true) : null;
}

$aSession = array('mpID' => 86983); // the constructor takes the session by reference
$oSaver   = new SaverProbe($aSession);

echo "== Test 1: a bulk run with no posted selection falls back to the shop images ==\n";
MLProduct::$aImages = array('peach-1.jpg', 'peach-2.jpg');
$aRow  = $oSaver->buildRow(4, '42505', array()); // no Images key at all - the bulk case
$aImgs = imagesOf($aRow);
check('Images column is written',          is_array($aImgs));
check('both shop images are used',         $aImgs === array('peach-1.jpg', 'peach-2.jpg'));
check('stored as plain names, not URLs',   is_array($aImgs) && strpos($aImgs[0], 'http') !== 0);

echo "== Test 2: an explicit selection still wins over the fallback ==\n";
MLProduct::$aImages = array('shop-a.jpg', 'shop-b.jpg');
$aRow  = $oSaver->buildRow(4, '42505', array('Images' => array('picked.jpg')));
$aImgs = imagesOf($aRow);
check('only the picked image is stored',   $aImgs === array('picked.jpg'));

echo "== Test 3: an empty selection is treated as no selection ==\n";
MLProduct::$aImages = array('shop-a.jpg');
$aRow  = $oSaver->buildRow(4, '42505', array('Images' => array()));
$aImgs = imagesOf($aRow);
check('falls back rather than storing nothing', $aImgs === array('shop-a.jpg'));

echo "== Test 4: a product without any shop image writes an empty selection, not a broken one ==\n";
MLProduct::$aImages = array();
$aRow  = $oSaver->buildRow(4, '42505', array());
$aImgs = imagesOf($aRow);
check('Images is an empty list', $aImgs === array());

echo "== Test 5: the fallback respects the Temu image ceiling ==\n";
$aMany = array();
for ($i = 1; $i <= 60; $i++) { $aMany[] = 'img'.$i.'.jpg'; }
MLProduct::$aImages = $aMany;
$aRow  = $oSaver->buildRow(4, '42505', array());
$aImgs = imagesOf($aRow);
check('capped at the master detail ceiling',
	is_array($aImgs) && count($aImgs) === TemuHelper::MASTER_DETAIL_IMAGE_MAX);
check('kept in order, from the first', is_array($aImgs) && $aImgs[0] === 'img1.jpg');

echo "\n";
if ($GLOBALS['__fail'] === 0) {
	echo "ALL PASS: {$GLOBALS['__pass']} passed, 0 failed\n";
	exit(0);
}
echo "FAILURES: {$GLOBALS['__fail']} failed, {$GLOBALS['__pass']} passed\n";
exit(1);
