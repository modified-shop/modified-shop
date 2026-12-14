<?php
/**
 * Standalone tests: reading the reply of "Upload compliance only" (UploadCompliance).
 *
 * Run: php magnalister/php/modules/temu/tests/TemuComplianceOnlyResultsTest.php
 *
 * The service answers per product (MasterSKU): sent, queued (Temu is still working on the
 * product, the compliance data goes out with the next content update), skipped (the product is
 * not on Temu yet) or failed. Skipped and failed products are errors of the run; queued ones are
 * notices; sent ones need no message. The upload counts products, so the SKUs of each selected
 * product must be found to tell which product a result belongs to.
 */

error_reporting(E_ALL);

define('_VALID_XTC', true);
define('DIR_MAGNALISTER_MODULES', dirname(__FILE__) . '/stubs/');
define('DIR_MAGNALISTER_INCLUDES', dirname(__FILE__) . '/stubs/');

require_once(dirname(dirname(__FILE__)) . '/TemuHelper.php'); // real TemuHelper

$GLOBALS['__pass'] = 0; $GLOBALS['__fail'] = 0;
function check($label, $cond) {
	if ($cond) { $GLOBALS['__pass']++; echo "  PASS  $label\n"; }
	else       { $GLOBALS['__fail']++; echo "  FAIL  $label\n"; }
}

echo "readComplianceResults\n";
$aRead = TemuHelper::readComplianceResults(array(
	'MLT-DW-PORC12'  => array('Status' => 'sent', 'Message' => ''),
	'MLT-DW-STONE16' => array('Status' => 'queued', 'Message' => 'Temu is still working on the product; the compliance data is sent with its next update.'),
	'MLT-CL-VNECK'   => array('Status' => 'skipped', 'Message' => 'Upload the product first: it is not on Temu yet.'),
	'MLT-DW-CER18'   => array('Status' => 'failed', 'Message' => '[MLT-DW-CER18] Temu refused the compliance data: invalid GPSR.'),
	'12345'          => array('Status' => 'failed', 'Message' => ''),
));
check('sent products are listed', $aRead['sent'] === array('MLT-DW-PORC12'));
check('a queued product is a notice with its SKU', $aRead['queued'] === array(
	'MLT-DW-STONE16' => '[MLT-DW-STONE16] Temu is still working on the product; the compliance data is sent with its next update.',
));
check('skipped and failed products are errors, the SKU added once', $aRead['failed'] === array(
	'MLT-CL-VNECK' => '[MLT-CL-VNECK] Upload the product first: it is not on Temu yet.',
	'MLT-DW-CER18' => '[MLT-DW-CER18] Temu refused the compliance data: invalid GPSR.',
	'12345'        => '[12345]',
));
$aUnknown = TemuHelper::readComplianceResults(array('X-1' => array('Status' => 'something new')));
check('an unknown status counts as failed', isset($aUnknown['failed']['X-1']));
check('no results, nothing to report', TemuHelper::readComplianceResults(null) === array('sent' => array(), 'queued' => array(), 'failed' => array()));

echo "masterSkusOfSubmit\n";
check('a simple item', TemuHelper::masterSkusOfSubmit(array('SKU' => 'MLT-DW-PORC12', 'MasterSKU' => 'MLT-DW-PORC12')) === array('MLT-DW-PORC12'));
check('variant items give their master once', TemuHelper::masterSkusOfSubmit(array(
	array('SKU' => 'MLT-DW-CER18-black', 'MasterSKU' => 'MLT-DW-CER18'),
	array('SKU' => 'MLT-DW-CER18-red', 'MasterSKU' => 'MLT-DW-CER18'),
)) === array('MLT-DW-CER18'));
check('an item without a master gives its SKU', TemuHelper::masterSkusOfSubmit(array('SKU' => 'OLD-1')) === array('OLD-1'));
check('a numeric SKU comes back as a string', TemuHelper::masterSkusOfSubmit(array('SKU' => 12345)) === array('12345'));
check('nothing to read', TemuHelper::masterSkusOfSubmit(null) === array());

echo "withComplianceFlag\n";
// The service offers compliance to a v2 plugin only when the request says the plugin can show it.
check('the flag is added', TemuHelper::withComplianceFlag(array('ACTION' => 'AddItems', 'MODE' => 'ADD'))
	=== array('ACTION' => 'AddItems', 'MODE' => 'ADD', 'COMPLIANCE' => 1));
check('the flag is not doubled', TemuHelper::withComplianceFlag(array('ACTION' => 'X', 'COMPLIANCE' => 1)) === array('ACTION' => 'X', 'COMPLIANCE' => 1));

echo "\n";
if ($GLOBALS['__fail'] > 0) {
	echo "FAILED: {$GLOBALS['__pass']} passed, {$GLOBALS['__fail']} failed\n";
	exit(1);
}
echo "ALL PASS: {$GLOBALS['__pass']} passed, 0 failed\n";
