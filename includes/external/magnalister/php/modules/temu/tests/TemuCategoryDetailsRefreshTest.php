<?php
/**
 * Standalone tests: a purged cached request is fetched again, and the Temu category details are
 * refreshed after the service added a compliance field to the category.
 *
 * Run: php magnalister/php/modules/temu/tests/TemuCategoryDetailsRefreshTest.php
 *
 * When a verify makes the service learn a compliance field Temu requires for a category
 * (DATA.ComplianceFieldsAdded), the category's attribute list changes. The plugin keeps that list
 * for 24 hours (MagnaConnector::submitRequestCached), and the preparation save and the upload drop
 * every value whose key is not in the list. Without a refresh, the value of the new field would be
 * dropped silently for a day. These tests pin that a purge fetches the request again, keeps the new
 * answer for the rest of the request and for later requests, and that the Temu helper purges
 * exactly the cached GetCategoryDetails request the key list is read from.
 */

error_reporting(E_ALL);

define('_VALID_XTC', true);
define('DIR_MAGNALISTER_MODULES', dirname(__FILE__) . '/stubs/');
define('DIR_MAGNALISTER_INCLUDES', dirname(__FILE__) . '/stubs/');
$sCacheRoot = sys_get_temp_dir() . '/ml-temu-refresh-test-' . getmypid() . '/';
@mkdir($sCacheRoot . 'cache/', 0777, true);
define('DIR_MAGNALISTER_FS', $sCacheRoot);

require_once(dirname(dirname(dirname(dirname(__FILE__)))) . '/lib/MagnaConnector.php'); // real connector
require_once(dirname(dirname(__FILE__)) . '/TemuHelper.php'); // real TemuHelper

/**
 * The real connector with the network replaced: answers from a queue and counts the calls.
 * Encoding is kept deterministic (JSON of the fields) so equal fields give the same cache key.
 */
class TestConnector extends MagnaConnector {
	public $aAnswers = array();
	public $aSent = array();

	public function __construct() {}

	/** Install as the instance MagnaConnector::gi() returns; a new one simulates the next page request. */
	public static function install() {
		$o = new self();
		MagnaConnector::$instance = $o;
		return $o;
	}

	public function submitRequest($requestFields) {
		$this->aSent[] = $requestFields;
		return array_shift($this->aAnswers);
	}

	protected function finalizeRequestFields($requestFields) {
		return $requestFields;
	}

	protected function encodeRequest($requestFields) {
		return json_encode($requestFields);
	}
}

$GLOBALS['__pass'] = 0; $GLOBALS['__fail'] = 0;
function check($label, $cond) {
	if ($cond) { $GLOBALS['__pass']++; echo "  PASS  $label\n"; }
	else       { $GLOBALS['__fail']++; echo "  FAIL  $label\n"; }
}

function answerWith($aAttributeKeys) {
	$aAttributes = array();
	foreach ($aAttributeKeys as $sKey) {
		$aAttributes[$sKey] = array('title' => $sKey);
	}
	return array('STATUS' => 'SUCCESS', 'DATA' => array('attributes' => $aAttributes));
}

$aFields = array('ACTION' => 'GetCategoryDetails', 'SUBSYSTEM' => 'Temu', 'MARKETPLACEID' => 43705, 'DATA' => array('CategoryID' => '10802'));
$aOld = answerWith(array('prop_121'));
$aNew = answerWith(array('prop_121', 'compliance_gov_209_1'));

echo "MagnaConnector::submitRequestCached purge\n";
$o = TestConnector::install();
$o->aAnswers = array($aOld, $aNew);
check('first call fetches', MagnaConnector::gi()->submitRequestCached($aFields, 86400) === $aOld && count($o->aSent) === 1);
check('second call is served from the cache', MagnaConnector::gi()->submitRequestCached($aFields, 86400) === $aOld && count($o->aSent) === 1);
check('a purge fetches again', MagnaConnector::gi()->submitRequestCached($aFields, 86400, true) === $aNew && count($o->aSent) === 2);
check('after the purge this request gets the new answer', MagnaConnector::gi()->submitRequestCached($aFields, 86400) === $aNew && count($o->aSent) === 2);

$o = TestConnector::install(); // next page request: empty in-memory cache, same file cache
check('a later request gets the new answer from the file cache', MagnaConnector::gi()->submitRequestCached($aFields, 86400) === $aNew && count($o->aSent) === 0);

$o->aAnswers = array(array('STATUS' => 'ERROR', 'ERRORS' => array(array('ERRORLEVEL' => 'FATAL', 'ERRORMESSAGE' => 'timeout'))), $aOld);
MagnaConnector::gi()->submitRequestCached($aFields, 86400, true);
$o = TestConnector::install();
$o->aAnswers = array($aOld);
check('a failed purge leaves no stale answer behind', MagnaConnector::gi()->submitRequestCached($aFields, 86400) === $aOld && count($o->aSent) === 1);

echo "TemuHelper::purgeCategoryDetailsCache\n";
$o = TestConnector::install();
$o->aAnswers = array($aOld, $aNew);
// Start from a filled cache: the key list is read once with the old attributes.
@unlink(DIR_MAGNALISTER_FS . 'cache/apicache_' . md5(json_encode($aFields) . '_cached') . '.json');
check('the key list has the old keys', TemuHelper::getCategoryAttributeKeys(43705, '10802') === array('prop_121' => true));
check('the key list stays cached', TemuHelper::getCategoryAttributeKeys(43705, '10802') === array('prop_121' => true) && count($o->aSent) === 1);
TemuHelper::purgeCategoryDetailsCache('43705', '10802');
check('the purge sends the same request again', count($o->aSent) === 2 && $o->aSent[1] === $o->aSent[0]);
check('the category details are asked with the compliance flag', isset($o->aSent[0]['COMPLIANCE']) && $o->aSent[0]['COMPLIANCE'] === 1);
check('the key list has the learned compliance field', TemuHelper::getCategoryAttributeKeys(43705, '10802') === array('prop_121' => true, 'compliance_gov_209_1' => true));
check('no request for an empty category', TemuHelper::purgeCategoryDetailsCache(43705, '') === false && count($o->aSent) === 2);

// Clean up the file cache of this run.
foreach ((array)glob(DIR_MAGNALISTER_FS . 'cache/*') as $sFile) {
	@unlink($sFile);
}
@rmdir(DIR_MAGNALISTER_FS . 'cache');
@rmdir(DIR_MAGNALISTER_FS);

echo "\n";
if ($GLOBALS['__fail'] > 0) {
	echo "FAILED: {$GLOBALS['__pass']} passed, {$GLOBALS['__fail']} failed\n";
	exit(1);
}
echo "ALL PASS: {$GLOBALS['__pass']} passed, 0 failed\n";
