<?php
/**
 * Standalone tests: the upload run of "Upload compliance only" (TemuCheckinSubmit).
 *
 * Run: php magnalister/php/modules/temu/tests/TemuComplianceOnlySubmitTest.php
 *
 * The run uses the generic upload: the first request starts it (init), every further batch is an
 * ajax request that only has the submit session. These tests pin that the choice survives in the
 * session, that the request names UploadCompliance and carries the compliance flag, that the
 * service is asked for one product per request (it sends each product to Temu while the plugin
 * waits, with a time limit made for one product), that failed products are not counted as sent,
 * and that queued products and upload warnings reach the dialog at the end.
 */

error_reporting(E_ALL);

define('_VALID_XTC', true);
define('DIR_MAGNALISTER_MODULES', dirname(__FILE__) . '/stubs/');
define('DIR_MAGNALISTER_INCLUDES', dirname(__FILE__) . '/stubs/');
define('TABLE_MAGNA_COMPAT_ERRORLOG', 'magnalister_magnacompat_errorlog');
define('TABLE_MAGNA_TEMU_PREPARE', 'magnalister_temu_prepare');
define('ML_HEADLINE_SUBMIT_PRODUCTS', 'Submitting the data');
define('ML_TEMU_COMPLIANCE_UPLOAD_HEADLINE', 'Sending compliance data');
define('ML_TEMU_CHECKIN_NOTICES_HEADLINE', 'Compliance notes');

/** Records the rows the upload writes. */
class MagnaDB {
	public static $aInserts = array();
	public static $aUpdates = array();
	public static function gi() { return new self(); }
	public function insert($sTable, $aRow) { self::$aInserts[] = array($sTable, $aRow); return true; }
	public function update($sTable, $aRow, $aWhere) { self::$aUpdates[] = array($sTable, $aRow, $aWhere); return true; }
}

class TemuMarketplace {
	public static function getRegionalUnits($mpID) { return array(); }
}

$GLOBALS['_MagnaSession'] = array('mpID' => 43705);

require_once(dirname(dirname(__FILE__)) . '/TemuHelper.php'); // real TemuHelper
require_once(dirname(dirname(__FILE__)) . '/checkin/TemuCheckinSubmit.php'); // real TemuCheckinSubmit

/** Opens the hooks the generic upload calls, and lets a test seed the batch and the session. */
class TestTemuCheckinSubmit extends TemuCheckinSubmit {
	public function header() { return $this->generateRequestHeader(); }
	public function result($aResult) { $this->processSubmitResult($aResult); }
	public function finish() { $this->postSubmit(); }
	public function dialogs() { return $this->getFinalDialogs(); }
	public function setSelection($aSelection) { $this->selection = $aSelection; }
	public function selection() { return $this->selection; }
	public function badItems() { return $this->badItems; }
	public function &session() { return $this->submitSession; }
	public function useSession(&$aSession) { $this->submitSession = &$aSession; }
}

$GLOBALS['__pass'] = 0; $GLOBALS['__fail'] = 0;
function check($label, $cond) {
	if ($cond) { $GLOBALS['__pass']++; echo "  PASS  $label\n"; }
	else       { $GLOBALS['__fail']++; echo "  FAIL  $label\n"; }
}

/** Starts a run like the first request does, and returns its submit session. */
function startRun($sMode, $aPost) {
	$_POST = $aPost;
	$o = new TestTemuCheckinSubmit(array('marketplace' => 'temu'));
	$o->init($sMode);
	$aSession = $o->session();
	return $aSession;
}

/** A later batch: a new object on the stored session, without the POST. */
function nextBatch(&$aSession) {
	$_POST = array();
	$o = new TestTemuCheckinSubmit(array('marketplace' => 'temu'));
	$o->useSession($aSession);
	return $o;
}

echo "starting a run\n";
$aSession = startRun('ADD', array('checkin_add' => '', 'temu_compliance_only' => '1'));
check('the compliance-only choice is kept in the session', !empty($aSession['complianceOnly']));
$aSession = startRun('ADD', array('checkin_add' => '', 'temu_compliance_only' => '0'));
check('the upload button starts a normal upload', empty($aSession['complianceOnly']));
$aSession = startRun('PURGE', array('checkin_purge' => '', 'temu_compliance_only' => '1'));
check('a purge is never compliance-only', empty($aSession['complianceOnly']));

echo "request\n";
$aSession = startRun('ADD', array('checkin_add' => '', 'temu_compliance_only' => '1'));
$o = nextBatch($aSession);
check('a later batch still sends UploadCompliance with the flag', $o->header() === array('ACTION' => 'UploadCompliance', 'COMPLIANCE' => 1));
$aNormal = startRun('ADD', array('checkin_add' => ''));
$o = nextBatch($aNormal);
check('a normal upload sends AddItems with the flag', $o->header() === array('ACTION' => 'AddItems', 'MODE' => 'ADD', 'COMPLIANCE' => 1));

echo "batch size\n";
$o = nextBatch($aSession);
$o->submit();
check('compliance-only asks the service for one product per request', MagnaCompatibleCheckinSubmit::$iLastBatchSize === 1);
$o = nextBatch($aNormal);
$o->submit();
check('a normal upload keeps its batch size', MagnaCompatibleCheckinSubmit::$iLastBatchSize === 50);

echo "results\n";
MagnaDB::$aInserts = array();
$o = nextBatch($aSession);
$o->setSelection(array(
	15 => array('submit' => array('SKU' => 'MLT-DW-PORC12', 'MasterSKU' => 'MLT-DW-PORC12')),
	14 => array('submit' => array('SKU' => 'MLT-DW-STONE16', 'MasterSKU' => 'MLT-DW-STONE16')),
	16 => array('submit' => array(
		array('SKU' => 'MLT-DW-CER18-black', 'MasterSKU' => 'MLT-DW-CER18'),
		array('SKU' => 'MLT-DW-CER18-red', 'MasterSKU' => 'MLT-DW-CER18'),
	)),
));
$o->result(array('STATUS' => 'SUCCESS', 'DATA' => array('Results' => array(
	'MLT-DW-PORC12'  => array('Status' => 'sent', 'Message' => ''),
	'MLT-DW-STONE16' => array('Status' => 'failed', 'Message' => 'No compliance data is prepared for this product.'),
	'MLT-DW-CER18'   => array('Status' => 'queued', 'Message' => 'Temu is still working on the product.'),
))));
check('the failed product is not counted as sent', array_keys($o->selection()) === array(15, 16));
check('the failed product counts as failed', $o->badItems() === array(14));
check('the failed product is in the Error Log', count(MagnaDB::$aInserts) === 1
	&& MagnaDB::$aInserts[0][1]['origin'] === 'UploadCompliance'
	&& MagnaDB::$aInserts[0][1]['errormessage'] === '[MLT-DW-STONE16] No compliance data is prepared for this product.');
$aDialogs = $o->dialogs();
check('the queued product is shown at the end', count($aDialogs) === 1
	&& strpos($aDialogs[0]['message'], '[MLT-DW-CER18] Temu is still working on the product.') !== false);

MagnaDB::$aUpdates = array();
$o->finish();
check('compliance-only does not mark the products as transferred', MagnaDB::$aUpdates === array());

echo "normal upload\n";
MagnaDB::$aInserts = array();
$o = nextBatch($aNormal);
$o->setSelection(array(15 => array('submit' => array('SKU' => 'MLT-DW-PORC12'))));
$o->result(array('STATUS' => 'SUCCESS', 'ERRORS' => array(
	array('ERRORLEVEL' => 'WARNING', 'ERRORMESSAGE' => '[MLT-DW-PORC12] Temu requires actual photos for this product.'),
)));
check('an upload warning is not written to the Error Log', MagnaDB::$aInserts === array());
$aDialogs = $o->dialogs();
check('an upload warning is shown at the end', count($aDialogs) === 1
	&& strpos($aDialogs[0]['message'], 'Temu requires actual photos') !== false);
MagnaDB::$aUpdates = array();
$o->finish();
check('a normal upload marks the products as transferred', count(MagnaDB::$aUpdates) === 1 && MagnaDB::$aUpdates[0][1] === array('Transferred' => 1));

echo "headline\n";
$o = nextBatch($aSession);
check('the compliance-only run has its own headline', strpos($o->renderBasicHTMLStructure(), 'Sending compliance data') !== false);
$o = nextBatch($aNormal);
check('a normal upload keeps the headline', strpos($o->renderBasicHTMLStructure(), 'Submitting the data') !== false);

echo "\n";
if ($GLOBALS['__fail'] > 0) {
	echo "FAILED: {$GLOBALS['__pass']} passed, {$GLOBALS['__fail']} failed\n";
	exit(1);
}
echo "ALL PASS: {$GLOBALS['__pass']} passed, 0 failed\n";
