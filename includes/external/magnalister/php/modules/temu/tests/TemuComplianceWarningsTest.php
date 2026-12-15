<?php
/**
 * Standalone tests: warnings of the service are not errors.
 *
 * Run: php magnalister/php/modules/temu/tests/TemuComplianceWarningsTest.php
 *
 * The service reports compliance items a product still misses (GPSR, certificates, actual photos,
 * …) as ERRORS[] entries with ERRORLEVEL WARNING while STATUS stays SUCCESS. They must never fail
 * a preparation or land in the Error Log as errors: the product is valid, Temu only asks for more
 * information. These tests pin that collectApiErrors() leaves warnings and notices out, that
 * collectApiWarnings() returns them, and that the upload does not write them to the Error Log.
 */

error_reporting(E_ALL);

define('_VALID_XTC', true);
define('DIR_MAGNALISTER_MODULES', dirname(__FILE__) . '/stubs/');
define('DIR_MAGNALISTER_INCLUDES', dirname(__FILE__) . '/stubs/');
define('TABLE_MAGNA_COMPAT_ERRORLOG', 'magnalister_magnacompat_errorlog');

/** Records the Error Log rows the upload writes. */
class MagnaDB {
	public static $aInserts = array();
	public static function gi() { return new self(); }
	public function insert($sTable, $aRow) { self::$aInserts[] = array($sTable, $aRow); return true; }
}

require_once(dirname(dirname(__FILE__)) . '/TemuHelper.php'); // real TemuHelper
require_once(dirname(dirname(__FILE__)) . '/classes/TemuVerifier.php'); // real TemuVerifier

$GLOBALS['__pass'] = 0; $GLOBALS['__fail'] = 0;
function check($label, $cond) {
	if ($cond) { $GLOBALS['__pass']++; echo "  PASS  $label\n"; }
	else       { $GLOBALS['__fail']++; echo "  FAIL  $label\n"; }
}

function messagesOf($aRecords) {
	$aOut = array();
	foreach ($aRecords as $aRec) {
		$aOut[] = $aRec['message'];
	}
	return $aOut;
}

$sWarnGpsr = '[MLT-DW-PORC12] Temu requires GPSR for this product: Manufacturer.';
$sWarnPhoto = '[MLT-DW-PORC12] Temu requires actual photos for this product.';

// A verify that went through with two compliance warnings: no per-SKU errors.
$aWarningsOnly = array(
	'STATUS' => 'SUCCESS',
	'ERRORS' => array(
		array('ERRORLEVEL' => 'WARNING', 'ERRORMESSAGE' => $sWarnGpsr, 'APIACTION' => 'VerifyAddItems'),
		array('ERRORLEVEL' => 'WARNING', 'ERRORMESSAGE' => $sWarnPhoto, 'APIACTION' => 'VerifyAddItems'),
		array('ERRORLEVEL' => 'NOTICE', 'ERRORMESSAGE' => 'Stock was clamped to 0.', 'APIACTION' => 'VerifyAddItems'),
	),
	'DATA' => array('Success' => 1, 'Failed' => 0, 'Errors' => array()),
);

echo "collectApiErrors\n";
check('warnings and notices are not errors', TemuHelper::collectApiErrors($aWarningsOnly, 'VerifyAddItems') === array());

$aFatalAndWarning = array(
	'STATUS' => 'ERROR',
	'ERRORS' => array(
		array('ERRORLEVEL' => 'WARNING', 'ERRORMESSAGE' => $sWarnGpsr),
		array('ERRORLEVEL' => 'FATAL', 'ERRORMESSAGE' => 'Verification failed for 1 product.', 'ERRORDATA' => array('SKU' => 'MLT-DW-PORC12')),
	),
);
$aErrors = TemuHelper::collectApiErrors($aFatalAndWarning, 'VerifyAddItems');
check('a fatal entry is still an error', messagesOf($aErrors) === array('Verification failed for 1 product.'));
check('the fatal entry keeps its SKU', isset($aErrors[0]['sku']) && $aErrors[0]['sku'] === 'MLT-DW-PORC12');

$aNoLevel = array('ERRORS' => array(array('ERRORMESSAGE' => 'Something went wrong.')));
check('an entry without a level stays an error', messagesOf(TemuHelper::collectApiErrors($aNoLevel)) === array('Something went wrong.'));

$aDetailAndWarning = array(
	'ERRORS' => array(array('ERRORLEVEL' => 'WARNING', 'ERRORMESSAGE' => $sWarnGpsr)),
	'DATA' => array('Errors' => array('MLT-DW-PORC12' => array('Base Price is missing.'))),
);
check('per-SKU errors still win', messagesOf(TemuHelper::collectApiErrors($aDetailAndWarning)) === array('[MLT-DW-PORC12] Base Price is missing.'));

echo "collectApiWarnings\n";
$aWarnings = TemuHelper::collectApiWarnings($aWarningsOnly, 'VerifyAddItems');
check('both warnings are returned, the notice is not', messagesOf($aWarnings) === array($sWarnGpsr, $sWarnPhoto));
check('a warning keeps its origin', isset($aWarnings[0]['origin']) && $aWarnings[0]['origin'] === 'VerifyAddItems');
check('warnings next to per-SKU errors are returned too', messagesOf(TemuHelper::collectApiWarnings($aDetailAndWarning)) === array($sWarnGpsr));

$aWarningWithSku = array('ERRORS' => array(
	array('ERRORLEVEL' => 'WARNING', 'ERRORMESSAGE' => 'Temu requires a certificate.', 'ERRORDATA' => array('SKU' => 'MLT-CL-CREW')),
));
check('a warning without the SKU in its text gets the [SKU] prefix', messagesOf(TemuHelper::collectApiWarnings($aWarningWithSku)) === array('[MLT-CL-CREW] Temu requires a certificate.'));
check('a lowercase level counts too', messagesOf(TemuHelper::collectApiWarnings(array('ERRORS' => array(
	array('ERRORLEVEL' => 'warning', 'ERRORMESSAGE' => $sWarnGpsr),
)))) === array($sWarnGpsr));
check('no ERRORS, no warnings', TemuHelper::collectApiWarnings(array('STATUS' => 'SUCCESS')) === array());
check('not an array, no warnings', TemuHelper::collectApiWarnings(false) === array());

echo "processCheckinErrors\n";
MagnaDB::$aInserts = array();
$aUploadWarnings = TemuHelper::processCheckinErrors($aWarningsOnly, 43705);
check('upload warnings are not written to the Error Log', MagnaDB::$aInserts === array());
check('upload warnings are returned to the caller', messagesOf($aUploadWarnings) === array($sWarnGpsr, $sWarnPhoto));

MagnaDB::$aInserts = array();
TemuHelper::processCheckinErrors($aFatalAndWarning, 43705);
check('an upload error is still written to the Error Log', count(MagnaDB::$aInserts) === 1
	&& MagnaDB::$aInserts[0][1]['errormessage'] === 'Verification failed for 1 product.');

echo "TemuVerifier::readReply\n";
$aRead = TemuVerifier::readReply($aWarningsOnly);
check('a reply with warnings only has no errors', $aRead['errors'] === array());
check('a reply with warnings only returns the warning texts', $aRead['warnings'] === array($sWarnGpsr, $sWarnPhoto));
check('no learned field without the flag', $aRead['fieldsAdded'] === false);

$aRead = TemuVerifier::readReply(array(
	'STATUS' => 'SUCCESS',
	'ERRORS' => array(array('ERRORLEVEL' => 'WARNING', 'ERRORMESSAGE' => $sWarnGpsr)),
	'DATA'   => array('ComplianceFieldsAdded' => true),
));
check('a learned compliance field is reported', $aRead['fieldsAdded'] === true);

$aRead = TemuVerifier::readReply(array(
	'STATUS' => 'SUCCESS',
	'ERRORS' => array(
		array('ERRORLEVEL' => 'WARNING', 'ERRORMESSAGE' => $sWarnGpsr),
		array('ERRORLEVEL' => 'WARNING', 'ERRORMESSAGE' => $sWarnGpsr),
	),
));
check('the same warning twice is returned once', $aRead['warnings'] === array($sWarnGpsr));

$aRead = TemuVerifier::readReply($aFatalAndWarning);
check('an exception response keeps errors and warnings apart',
	$aRead['errors'] === array('Verification failed for 1 product.') && $aRead['warnings'] === array($sWarnGpsr));
$aRead = TemuVerifier::readReply('not a reply');
check('a broken reply reads as empty', $aRead === array('errors' => array(), 'warnings' => array(), 'fieldsAdded' => false, 'errorRecords' => array()));

echo "\n";
if ($GLOBALS['__fail'] > 0) {
	echo "FAILED: {$GLOBALS['__pass']} passed, {$GLOBALS['__fail']} failed\n";
	exit(1);
}
echo "ALL PASS: {$GLOBALS['__pass']} passed, 0 failed\n";
