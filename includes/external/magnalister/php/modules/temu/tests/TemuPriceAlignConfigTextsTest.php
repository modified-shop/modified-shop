<?php
/**
 * Standalone tests for the colour price setting of clothing variants: form files and texts.
 *
 * Run: php magnalister/php/modules/temu/tests/TemuPriceAlignConfigTextsTest.php
 *
 * Covers:
 *  - config/<lang>/temu/priceAlign.form (german, english, french): valid JSON, the key
 *    temu.price.alignvariants, a selection of disabled / highest / lowest, default disabled,
 *    headline, label and help text.
 *  - TemuConfigure::getFormFiles() loads the form right after the price calculation.
 *  - The runtime texts ML_TEMU_PRICEALIGN_* exist once in german.php and english.php, with the
 *    same set of constants and placeholders (french.php is a link to english.php).
 */

error_reporting(E_ALL);

define('_VALID_XTC', true);
define('DIR_MAGNALISTER_MODULES', dirname(__FILE__) . '/stubs/');

require_once(dirname(dirname(__FILE__)) . '/configure.php'); // real TemuConfigure, stub base class

$GLOBALS['__pass'] = 0; $GLOBALS['__fail'] = 0;
function check($label, $cond) {
	if ($cond) { $GLOBALS['__pass']++; echo "  PASS  $label\n"; }
	else       { $GLOBALS['__fail']++; echo "  FAIL  $label\n"; }
}

$sRoot = dirname(dirname(dirname(dirname(dirname(__FILE__))))); // magnalister/

echo "== form files ==\n";
foreach (array('german', 'english', 'french') as $sLang) {
	$sFile = $sRoot . '/config/' . $sLang . '/temu/priceAlign.form';
	check("$sLang: file exists in the Temu folder", is_file($sFile));
	$aForm = is_file($sFile) ? json_decode(file_get_contents($sFile), true) : null;
	check("$sLang: valid JSON", is_array($aForm));
	$aSection = isset($aForm['pricealign']) ? $aForm['pricealign'] : array();
	$aField   = isset($aSection['fields']['alignvariants']) ? $aSection['fields']['alignvariants'] : array();
	check("$sLang: one section with one field", is_array($aForm) && array_keys($aForm) === array('pricealign')
		&& isset($aSection['fields']) && array_keys($aSection['fields']) === array('alignvariants'));
	check("$sLang: headline", isset($aSection['headline']) && trim($aSection['headline']) !== '');
	check("$sLang: label", isset($aField['label']) && trim($aField['label']) !== '');
	check("$sLang: key", isset($aField['key']) && $aField['key'] === '_#_platform_#_.price.alignvariants');
	check("$sLang: selection", isset($aField['type']) && $aField['type'] === 'selection');
	check("$sLang: default disabled", isset($aField['default']) && $aField['default'] === 'disabled');
	$aValues = isset($aField['values']) && is_array($aField['values']) ? $aField['values'] : array();
	check("$sLang: values disabled / highest / lowest", array_keys($aValues) === array('disabled', 'highest', 'lowest'));
	$blTexts = true;
	foreach ($aValues as $sText) {
		$blTexts = $blTexts && is_string($sText) && trim($sText) !== '';
	}
	check("$sLang: every value has a text", $blTexts && count($aValues) === 3);
	$sDesc = isset($aField['desc']) ? $aField['desc'] : '';
	check("$sLang: help names the Temu error", strpos($sDesc, '150010086') !== false);
	check("$sLang: help has no ticket or task id", !preg_match('/\b(FEAT|BUG)-\d+/', $sDesc));
}

echo "== form file order ==\n";
class TemuConfigureFormFilesProbe extends TemuConfigure {
	public function formFiles() { return $this->getFormFiles(); }
}
$oProbe = new TemuConfigureFormFilesProbe();
$aFiles = $oProbe->formFiles();
$iPrice = array_search('price', $aFiles, true);
check('priceAlign right after price', $iPrice !== false && isset($aFiles[$iPrice + 1]) && $aFiles[$iPrice + 1] === 'priceAlign');
check('priceAlign once', count(array_keys($aFiles, 'priceAlign', true)) === 1);
check('orderStatus still last', end($aFiles) === 'orderStatus');
check('other files unchanged', array_values(array_diff($aFiles, array('priceAlign', 'orderStatus'))) === array(
	'login', 'prepare', 'checkin', 'price', 'inventorysync', 'orders', 'setImagePath',
));

echo "== runtime texts ==\n";
/** ML_TEMU_PRICEALIGN_* name => list of values (one per define) in a lang file. */
function priceAlignDefines($sFile) {
	$aOut = array();
	preg_match_all("/define\\('(ML_TEMU_PRICEALIGN_[A-Z_]+)',\\s*'((?:[^'\\\\]|\\\\.)*)'\\)/", file_get_contents($sFile), $aM, PREG_SET_ORDER);
	foreach ($aM as $aDef) {
		$aOut[$aDef[1]][] = $aDef[2];
	}
	return $aOut;
}
$aEn = priceAlignDefines($sRoot . '/lang/english.php');
$aDe = priceAlignDefines($sRoot . '/lang/german.php');
$aExpected = array(
	'ML_TEMU_PRICEALIGN_BADGE', 'ML_TEMU_PRICEALIGN_MODE_HIGHEST', 'ML_TEMU_PRICEALIGN_MODE_LOWEST',
	'ML_TEMU_PRICEALIGN_BADGE_SIZES', 'ML_TEMU_PRICEALIGN_NOTICES_HEADLINE', 'ML_TEMU_PRICEALIGN_NOTICE_NOT_ALIGNED',
	'ML_TEMU_PRICEALIGN_REASON_CATEGORY_UNKNOWN', 'ML_TEMU_PRICEALIGN_REASON_INVENTORY', 'ML_TEMU_PRICEALIGN_REASON_VARIANTS',
);
foreach (array('english' => $aEn, 'german' => $aDe) as $sLang => $aDefs) {
	$aNames = array_keys($aDefs);
	sort($aNames);
	$aWant = $aExpected;
	sort($aWant);
	check("$sLang: the expected constants", $aNames === $aWant);
	$blOnce = true;
	$blFilled = true;
	foreach ($aDefs as $aValues) {
		$blOnce = $blOnce && count($aValues) === 1;
		$blFilled = $blFilled && trim($aValues[0]) !== '';
	}
	check("$sLang: each defined once", $blOnce);
	check("$sLang: none empty", $blFilled);
}
$blSamePlaceholders = true;
foreach ($aExpected as $sName) {
	if (!isset($aEn[$sName][0]) || !isset($aDe[$sName][0])
		|| substr_count($aEn[$sName][0], '%s') !== substr_count($aDe[$sName][0], '%s')
	) {
		$blSamePlaceholders = false;
	}
}
check('same %s placeholders in both languages', $blSamePlaceholders);
check('badge: price and mode placeholders', isset($aEn['ML_TEMU_PRICEALIGN_BADGE'][0]) && substr_count($aEn['ML_TEMU_PRICEALIGN_BADGE'][0], '%s') === 2);
check('not-aligned notice: product and reason placeholders', isset($aEn['ML_TEMU_PRICEALIGN_NOTICE_NOT_ALIGNED'][0]) && substr_count($aEn['ML_TEMU_PRICEALIGN_NOTICE_NOT_ALIGNED'][0], '%s') === 2);
check('french.php is still a link to english.php', is_link($sRoot . '/lang/french.php') && basename(readlink($sRoot . '/lang/french.php')) === 'english.php');

echo "\n" . ($GLOBALS['__fail'] === 0 ? "ALL PASS" : "FAILURES") . ": {$GLOBALS['__pass']} passed, {$GLOBALS['__fail']} failed\n";
exit($GLOBALS['__fail'] === 0 ? 0 : 1);
