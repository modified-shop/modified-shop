<?php
/**
 * Standalone tests for the colour price badge of clothing sizes in the Temu inventory view.
 *
 * Run: php magnalister/php/modules/temu/tests/TemuInventoryAlignBadgeTest.php
 *
 * The real TemuInventoryView runs on a stub base view; the colour group builder is a fake
 * (subclass of the real one) that returns fixture groups. Nothing leaves the process.
 */

error_reporting(E_ALL);

define('_VALID_XTC', true);
define('DIR_MAGNALISTER_MODULES', dirname(__FILE__) . '/stubs/');
define('DIR_MAGNALISTER_INCLUDES', dirname(__FILE__) . '/stubs/');

// Runtime texts as the German file has them: HTML entities in the texts.
define('ML_TEMU_PRICEALIGN_BADGE', 'Farbpreis %s (%s)');
define('ML_TEMU_PRICEALIGN_MODE_HIGHEST', 'h&ouml;chster der Farbe');
define('ML_TEMU_PRICEALIGN_MODE_LOWEST', 'niedrigster der Farbe');
define('ML_TEMU_PRICEALIGN_BADGE_SIZES', 'Gr&ouml;&szlig;en dieser Farbe auf Temu: %s');

function getDBConfigValue($sKey, $mpID, $mDefault = null) {
	return $mDefault;
}

class MagnaException extends Exception {
	public $blCritical = true;
	public function setCriticalStatus($b) { $this->blCritical = $b; }
}

require_once(dirname(dirname(__FILE__)) . '/listings/TemuInventoryView.php'); // real view

$GLOBALS['__pass'] = 0; $GLOBALS['__fail'] = 0;
function check($label, $cond) {
	if ($cond) { $GLOBALS['__pass']++; echo "  PASS  $label\n"; }
	else       { $GLOBALS['__fail']++; echo "  FAIL  $label\n"; }
}

/** Price formatter fake: "<price> EUR"; can be told to throw. */
class FakeViewPrice {
	public $fPrice = 0.0;
	public $blThrow = false;
	public function setPriceAndCurrency($fPrice, $sCurrency) {
		if ($this->blThrow) { throw new Exception('price formatter failed'); }
		$this->fPrice = (float)$fPrice;
		return $this;
	}
	public function addTaxByPID($pID) { $this->fPrice = $this->fPrice * 1.19; return $this; }
	public function format() { return number_format($this->fPrice, 2, ',', '.').' EUR'; }
}

/** Builder fake: groups per master from a fixture; a fixture entry can be an exception. */
class FakeAlignment extends TemuVariantPriceAlignment {
	public $sMode = 'highest';
	public $aGroups = array();
	public $aUnresolved = array();
	public $aCalls = array();
	public function getMode() { return $this->sMode; }
	public function getAlignedPrices($pID, $aUploadItems = null) {
		$this->aCalls[] = (int)$pID;
		$mGroup = isset($this->aGroups[$pID]) ? $this->aGroups[$pID] : array();
		if (is_object($mGroup)) { throw $mGroup; }
		return $mGroup;
	}
	public function isUnresolved($pID) { return !empty($this->aUnresolved[$pID]); }
}

class TestableTemuInventoryView extends TemuInventoryView {
	public $mAlignment = null;
	public function setRows($aRows) { $this->renderableData = $aRows; }
	public function getRows() { return $this->renderableData; }
	public function runAlign() { $this->addPriceAlignments(); }
	public function setPrice($oPrice) { $this->simplePrice = $oPrice; }
	public function badge($item) { return $this->getAlignmentBadge($item); }
	public function priceCell($item) { return $this->getItemPrice($item); }
	protected function createPriceAlignment() {
		if ($this->mAlignment instanceof Exception) { throw $this->mAlignment; }
		return $this->mAlignment;
	}
}

function entry($fOwn, $fAligned, $sColour, $blOverridden, $blOnTemu, $sTemuSku = null) {
	return array('own' => $fOwn, 'aligned' => $fAligned, 'colourKey' => $sColour, 'overridden' => $blOverridden,
		'changesOwnPrice' => $blOverridden, 'onTemu' => $blOnTemu, 'temuPrice' => null, 'temuSku' => $sTemuSku);
}

function pageRows() {
	return array(
		array('SKU' => 'SHIRT-RED-S', 'ProductsID' => 10, 'Price' => 10),
		array('SKU' => 'shirt-red-m', 'ProductsID' => 10, 'Price' => 12), // Temu spells it in lower case
		array('SKU' => 'SHIRT-RED-L', 'ProductsID' => 10, 'Price' => 14),
		array('SKU' => 'SHIRT-BLUE-S', 'ProductsID' => 10, 'Price' => 9),
		array('SKU' => 'PANTS-1', 'ProductsID' => 20, 'Price' => 30),
		array('SKU' => 'UNKNOWN', 'ProductsID' => 0, 'Price' => 5),
	);
}

function shirtGroup() {
	return array(
		'SHIRT-RED-S'  => entry(10.0, 14.0, 'id:1', true, true, 'SHIRT-RED-S'),
		'SHIRT-RED-M'  => entry(12.0, 14.0, 'id:1', true, true, 'shirt-red-m'),
		'SHIRT-RED-L'  => entry(14.0, 14.0, 'id:1', false, true, 'SHIRT-RED-L'),
		'SHIRT-RED-XL' => entry(13.0, 14.0, 'id:1', true, false), // not on Temu
		'SHIRT-BLUE-S' => entry(9.0, 9.0, 'id:2', false, true, 'SHIRT-BLUE-S'),
	);
}

function newView($oAlignment) {
	$oView = new TestableTemuInventoryView(array('mpID' => 43716));
	$oView->setPrice(new FakeViewPrice());
	$oView->mAlignment = $oAlignment;
	return $oView;
}

echo "== Test 1: setting off: nothing is loaded ==\n";
$oAlign = new FakeAlignment(43716);
$oAlign->sMode = 'disabled';
$oAlign->aGroups = array(10 => shirtGroup());
$oView = newView($oAlign);
$oView->setRows(pageRows());
$oView->runAlign();
check('no group is built', empty($oAlign->aCalls));
$blAny = false;
foreach ($oView->getRows() as $aRow) { if (isset($aRow['PriceAlignment'])) { $blAny = true; } }
check('no row has a badge', !$blAny);

echo "== Test 2: one build per master of the page ==\n";
$oAlign = new FakeAlignment(43716);
$oAlign->aGroups = array(10 => shirtGroup(), 20 => array());
$oView = newView($oAlign);
$oView->setRows(pageRows());
$oView->runAlign();
check('masters 10 and 20 built once each, rows without a shop product skipped', $oAlign->aCalls === array(10, 20));
$aRows = $oView->getRows();
check('overridden size has the badge data', isset($aRows[0]['PriceAlignment']) && $aRows[0]['PriceAlignment']['aligned'] === 14.0);
check('the badge data holds the mode', isset($aRows[0]['PriceAlignment']['mode']) && $aRows[0]['PriceAlignment']['mode'] === 'highest');
check('SKU spelled differently on Temu still matches', isset($aRows[1]['PriceAlignment']));
check('size not overridden: no badge', !isset($aRows[2]['PriceAlignment']));
check('other colour, not overridden: no badge', !isset($aRows[3]['PriceAlignment']));
check('master without group: no badge', !isset($aRows[4]['PriceAlignment']));
check('row without shop product: no badge', !isset($aRows[5]['PriceAlignment']));
check('the rows keep their data', $aRows[0]['SKU'] === 'SHIRT-RED-S' && $aRows[5]['SKU'] === 'UNKNOWN' && count($aRows) === 6);
check('sizes: the colour on Temu, as Temu spells them',
	$aRows[0]['PriceAlignment']['sizes'] === array('SHIRT-RED-S', 'shirt-red-m', 'SHIRT-RED-L'));

echo "== Test 3: a failing build drops only its badges ==\n";
$oAlign = new FakeAlignment(43716);
$oAlign->aGroups = array(10 => new Exception('inventory down'), 20 => array('PANTS-1' => entry(30.0, 35.0, 'id:9', true, true)));
$oView = newView($oAlign);
$oView->setRows(pageRows());
$oView->runAlign();
$aRows = $oView->getRows();
check('exception of master 10: no badge for it', !isset($aRows[0]['PriceAlignment']) && !isset($aRows[1]['PriceAlignment']));
check('master 20 still gets its badge', isset($aRows[4]['PriceAlignment']) && $aRows[4]['PriceAlignment']['aligned'] === 35.0);

$oMagnaEx = new MagnaException('api down');
$oAlign = new FakeAlignment(43716);
$oAlign->aGroups = array(10 => $oMagnaEx);
$oView = newView($oAlign);
$oView->setRows(pageRows());
$oView->runAlign();
check('MagnaException is not critical (no page error)', $oMagnaEx->blCritical === false);

if (class_exists('Error')) {
	$oAlign = new FakeAlignment(43716);
	$oAlign->aGroups = array(10 => new Error('fatal in builder'), 20 => array('PANTS-1' => entry(30.0, 35.0, 'id:9', true, true)));
	$oView = newView($oAlign);
	$oView->setRows(pageRows());
	$blThrown = false;
	try { $oView->runAlign(); } catch (Throwable $oEx) { $blThrown = true; }
	$aRows = $oView->getRows();
	check('an Error in the builder does not escape', !$blThrown);
	check('after an Error the next master still gets its badge', isset($aRows[4]['PriceAlignment']));
}

$oView = newView(new Exception('cannot create'));
$oView->setRows(pageRows());
$blThrown = false;
try { $oView->runAlign(); } catch (Exception $oEx) { $blThrown = true; }
check('builder cannot be created: no exception, rows untouched', !$blThrown && $oView->getRows() === pageRows());

echo "== Test 4: unresolved master: no badge ==\n";
$oAlign = new FakeAlignment(43716);
$oAlign->aGroups = array(10 => shirtGroup());
$oAlign->aUnresolved = array(10 => true);
$oView = newView($oAlign);
$oView->setRows(pageRows());
$oView->runAlign();
$aRows = $oView->getRows();
check('unresolved: no badge', !isset($aRows[0]['PriceAlignment']));

echo "== Test 5: badge data ==\n";
check('empty group: null', TemuInventoryView::alignmentBadgeData(array(), 'A') === null);
check('SKU not in group: null', TemuInventoryView::alignmentBadgeData(shirtGroup(), 'OTHER') === null);
$aGroup = shirtGroup();
$aGroup['SHIRT-RED-S']['aligned'] = null;
check('unreadable aligned price: null', TemuInventoryView::alignmentBadgeData($aGroup, 'SHIRT-RED-S') === null);
$aData = TemuInventoryView::alignmentBadgeData(shirtGroup(), ' SHIRT-RED-S ');
check('trimmed SKU matches', is_array($aData) && $aData['aligned'] === 14.0);

echo "== Test 6: rendering ==\n";
$sHtml = TemuInventoryView::renderAlignmentBadge('14,00 EUR', 'highest', array('SHIRT-RED-S', 'shirt-red-m'));
check('highest: text with price and mode', strpos($sHtml, '>Farbpreis 14,00 EUR (h&ouml;chster der Farbe)</div>') !== false);
check('tooltip lists the sizes, entities decoded once',
	strpos($sHtml, 'title="Größen dieser Farbe auf Temu: SHIRT-RED-S, shirt-red-m"') !== false);
$sHtml = TemuInventoryView::renderAlignmentBadge('9,00 EUR', 'lowest', array());
check('lowest: mode text', strpos($sHtml, '(niedrigster der Farbe)') !== false);
check('no sizes: no tooltip', strpos($sHtml, 'title=') === false);
$sHtml = TemuInventoryView::renderAlignmentBadge('1,00 EUR', 'highest', array('A"><script>x</script>', "B'&C"));
check('SKUs are escaped in the tooltip', strpos($sHtml, '<script>') === false
	&& strpos($sHtml, 'A&quot;&gt;&lt;script&gt;x&lt;/script&gt;, B&#039;&amp;C') !== false);
$sLatin1 = "R\xF6ck-M"; // Latin-1 shop SKU
$sHtml = TemuInventoryView::renderAlignmentBadge('1,00 EUR', 'highest', array($sLatin1));
check('Latin-1 SKU still shows in the tooltip', strpos($sHtml, 'Röck-M') !== false);

echo "== Test 7: price cell ==\n";
$oView = newView(new FakeAlignment(43716));
$aItem = array('SKU' => 'SHIRT-RED-S', 'ProductsID' => 10, 'ShopPrice' => 10, 'Price' => 10,
	'PriceDisplayStatus' => 'price_pending', 'PriceDisplayLabel' => 'Pending');
$sCell = $oView->priceCell($aItem);
check('without badge data: no colour badge', strpos($sCell, 'ml-temu-pricealign-badge') === false);
$aItem['PriceAlignment'] = array('aligned' => 14.0, 'sizes' => array('SHIRT-RED-S'), 'mode' => 'highest');
$sCell = $oView->priceCell($aItem);
$iReview = strpos($sCell, 'ml-temu-price-badge"');
$iAlign = strpos($sCell, 'ml-temu-pricealign-badge');
check('colour badge after the price review badge', $iReview !== false && $iAlign !== false && $iAlign > $iReview);
check('colour badge shows the formatted colour price', strpos($sCell, 'Farbpreis 14,00 EUR') !== false);
$oPrice = new FakeViewPrice();
$oView->setPrice($oPrice);
$oPrice->blThrow = true;
check('price formatter fails: no badge, no exception', $oView->badge($aItem) === '');

echo "\n" . ($GLOBALS['__fail'] === 0 ? "ALL PASS" : "FAILURES") . ": {$GLOBALS['__pass']} passed, {$GLOBALS['__fail']} failed\n";
exit($GLOBALS['__fail'] === 0 ? 0 : 1);
