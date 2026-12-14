<?php
/**
 * Standalone tests for the colour price helper of clothing variants (TemuPriceAlignment).
 *
 * Run: php magnalister/php/modules/temu/tests/TemuPriceAlignmentTest.php
 *
 * Covers: highest / lowest / disabled, invalid prices, a colour of one size, fixed (listed)
 * prices deciding the target, variants without a colour key, the colour key from SpecDetails
 * (spec id, spec name, missing) and the mode normalising.
 */

error_reporting(E_ALL);

define('_VALID_XTC', true);

require_once(dirname(dirname(__FILE__)) . '/classes/TemuPriceAlignment.php');

$GLOBALS['__pass'] = 0; $GLOBALS['__fail'] = 0;
function check($label, $cond) {
	if ($cond) { $GLOBALS['__pass']++; echo "  PASS  $label\n"; }
	else       { $GLOBALS['__fail']++; echo "  FAIL  $label\n"; }
}

/** One column of the align() result, in input order. */
function col($aResult, $sField) {
	$aOut = array();
	foreach ($aResult as $aRow) {
		$aOut[] = $aRow[$sField];
	}
	return $aOut;
}

echo "== highest / lowest ==\n";
$a = TemuPriceAlignment::align(array(
	array('key' => 'id:10', 'price' => 10.0), array('key' => 'id:10', 'price' => 12.0), array('key' => 'id:20', 'price' => 9.0),
), 'highest');
check('highest: every size of a colour gets its maximum', col($a, 'price') === array(12.0, 12.0, 9.0));
check('highest: only the changed size is overridden', col($a, 'wasOverridden') === array(true, false, false));

$a = TemuPriceAlignment::align(array(
	array('key' => 'id:10', 'price' => 10.0), array('key' => 'id:10', 'price' => 12.0),
), 'lowest');
check('lowest: every size of a colour gets its minimum', col($a, 'price') === array(10.0, 10.0));
check('lowest: only the changed size is overridden', col($a, 'wasOverridden') === array(false, true));

$a = TemuPriceAlignment::align(array(
	array('key' => 'k', 'price' => '10.00'), array('key' => 'k', 'price' => '12.5'),
), 'highest');
check('numeric strings are prices, an unchanged one keeps its value', col($a, 'price') === array(12.5, '12.5'));

echo "== disabled / unknown mode ==\n";
foreach (array('disabled', null, 'foo', 'HIGHEST') as $mMode) {
	$a = TemuPriceAlignment::align(array(
		array('key' => 'k', 'price' => 10.0), array('key' => 'k', 'price' => 12.0),
	), $mMode);
	$sLabel = var_export($mMode, true);
	check("mode $sLabel keeps own prices", col($a, 'price') === array(10.0, 12.0));
	check("mode $sLabel overrides nothing", col($a, 'wasOverridden') === array(false, false));
}

echo "== invalid prices ==\n";
$aIn = array(0, '', 'abc', -1, null, 11.0);
$aVariants = array();
foreach ($aIn as $mPrice) {
	$aVariants[] = array('key' => 'k', 'price' => $mPrice);
}
$a = TemuPriceAlignment::align($aVariants, 'highest');
check('invalid prices take no part and keep their value', col($a, 'price') === $aIn);
check('invalid prices are not overridden', col($a, 'wasOverridden') === array(false, false, false, false, false, false));

$a = TemuPriceAlignment::align(array(array('key' => 'k'), array('key' => 'k', 'price' => 5.0)), 'lowest');
check('a variant without price key gets null and is not overridden', $a[0] === array('price' => null, 'wasOverridden' => false));

echo "== one size, no colour key, keys kept ==\n";
$a = TemuPriceAlignment::align(array(array('key' => 'k', 'price' => 7.5)), 'highest');
check('a colour of one size is not overridden', col($a, 'price') === array(7.5) && col($a, 'wasOverridden') === array(false));

$a = TemuPriceAlignment::align(array(
	array('key' => null, 'price' => 30.0), array('key' => '', 'price' => 40.0), array('price' => 50.0),
	array('key' => 'k', 'price' => 10.0), array('key' => 'k', 'price' => 20.0),
), 'highest');
check('variants without a colour key keep their price', col($a, 'price') === array(30.0, 40.0, 50.0, 20.0, 20.0));
check('variants without a colour key do not join a group', col($a, 'wasOverridden') === array(false, false, false, true, false));

$a = TemuPriceAlignment::align(array('SKU-B' => array('key' => 'k', 'price' => 3.0), 'SKU-A' => array('key' => 'k', 'price' => 4.0)), 'highest');
check('result keeps the input keys and order', array_keys($a) === array('SKU-B', 'SKU-A') && $a['SKU-B']['price'] === 4.0);
check('empty input gives empty result', TemuPriceAlignment::align(array(), 'highest') === array());
check('non-array input gives empty result', TemuPriceAlignment::align(null, 'highest') === array());

echo "== fixed (listed) prices ==\n";
$a = TemuPriceAlignment::align(array(
	array('key' => 'k', 'price' => 15.0, 'fixed' => true), array('key' => 'k', 'price' => 20.0),
), 'highest');
check('highest: a fixed price decides its colour', col($a, 'price') === array(15.0, 15.0) && col($a, 'wasOverridden') === array(false, true));

$a = TemuPriceAlignment::align(array(
	array('key' => 'k', 'price' => 15.0, 'fixed' => true), array('key' => 'k', 'price' => 10.0),
), 'lowest');
check('lowest: a fixed price decides its colour', col($a, 'price') === array(15.0, 15.0) && col($a, 'wasOverridden') === array(false, true));

$a = TemuPriceAlignment::align(array(
	array('key' => 'k', 'price' => 11.0, 'fixed' => true),
	array('key' => 'k', 'price' => 12.0, 'fixed' => true),
	array('key' => 'k', 'price' => 10.0),
), 'highest');
check('fixed prices that disagree are aligned by the mode', col($a, 'price') === array(12.0, 12.0, 12.0));
check('fixed prices that disagree: overridden flags', col($a, 'wasOverridden') === array(true, false, true));

$a = TemuPriceAlignment::align(array(
	array('key' => 'k', 'price' => 0, 'fixed' => true), array('key' => 'k', 'price' => 10.0), array('key' => 'k', 'price' => 12.0),
), 'highest');
check('an invalid fixed price does not decide the target', col($a, 'price') === array(0, 12.0, 12.0));
check('an invalid fixed price: overridden flags', col($a, 'wasOverridden') === array(false, true, false));

$a = TemuPriceAlignment::align(array(
	array('key' => 'a', 'price' => 15.0, 'fixed' => true), array('key' => 'b', 'price' => 20.0), array('key' => 'b', 'price' => 25.0),
), 'lowest');
check('a fixed price only decides its own colour', col($a, 'price') === array(15.0, 20.0, 20.0));

echo "== colour key ==\n";
check('spec id wins', TemuPriceAlignment::colourKey(array(array('parentSpecId' => 1001, 'specId' => 3))) === 'id:3');
check('spec id wins over a spec name', TemuPriceAlignment::colourKey(array(array('parentSpecId' => 1001, 'specId' => 3, 'specName' => 'Red'))) === 'id:3');
check('spec name trimmed and lower-cased', TemuPriceAlignment::colourKey(array(array('parentSpecId' => '1001', 'specName' => '  Red '))) === 'name:red');
check('empty spec id falls back to the name', TemuPriceAlignment::colourKey(array(array('parentSpecId' => 1001, 'specId' => '', 'specName' => 'ROT'))) === 'name:rot');
if (function_exists('mb_strtolower')) {
	check('non-ASCII names are lower-cased', TemuPriceAlignment::colourKey(array(array('parentSpecId' => 1001, 'specName' => "\xC3\x84PFELGR\xC3\x9CN"))) === "name:\xC3\xA4pfelgr\xC3\xBCn");
}
check('other dimension only: no colour', TemuPriceAlignment::colourKey(array(array('parentSpecId' => 3001, 'specId' => 5))) === null);
check('colour without value: no colour', TemuPriceAlignment::colourKey(array(array('parentSpecId' => 1001))) === null);
check('colour with a blank name: no colour', TemuPriceAlignment::colourKey(array(array('parentSpecId' => 1001, 'specName' => '   '))) === null);
check('empty SpecDetails: no colour', TemuPriceAlignment::colourKey(array()) === null);
check('non-array SpecDetails: no colour', TemuPriceAlignment::colourKey(null) === null);
check('non-numeric parent id is ignored', TemuPriceAlignment::colourKey(array(array('parentSpecId' => 'colour', 'specId' => 1))) === null);
check('the colour entry is picked among others', TemuPriceAlignment::colourKey(array(
	array('parentSpecId' => 3001, 'specId' => 5), 'junk', array('parentSpecId' => 1001, 'specId' => 7),
)) === 'id:7');
check('constant: colour parent spec id is 1001', TemuPriceAlignment::COLOUR_PARENT_SPEC_ID === 1001);

echo "== mode normalising ==\n";
check('highest stays highest', TemuPriceAlignment::normaliseMode('highest') === 'highest');
check('lowest stays lowest', TemuPriceAlignment::normaliseMode('lowest') === 'lowest');
foreach (array(null, '', ' HIGHEST', 'Highest', 'x', 'disabled', 1, true, array('val' => 'highest')) as $mValue) {
	check('normaliseMode(' . str_replace("\n", '', var_export($mValue, true)) . ') is disabled', TemuPriceAlignment::normaliseMode($mValue) === 'disabled');
}

echo "\n" . ($GLOBALS['__fail'] === 0 ? "ALL PASS" : "FAILURES") . ": {$GLOBALS['__pass']} passed, {$GLOBALS['__fail']} failed\n";
exit($GLOBALS['__fail'] === 0 ? 0 : 1);
