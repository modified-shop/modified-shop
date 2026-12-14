<?php
/**
 * Standalone test: a purge reaches past the answer the connector already holds for this request.
 *
 * Run: php magnalister/php/modules/temu/tests/TemuCategoryDetailsPurgeWireTest.php
 *
 * MagnaConnector::submitRequest() keeps every raw answer for the rest of the PHP request, under a
 * key of its own. When the save of a preparation read the category details over the network and
 * the verify then reported a learned compliance field, the purge must fetch the details again;
 * replaying the kept answer would bring back the old attribute list, write it to the file cache
 * for another day and drop the value of the new field. Here submitRequest() runs for real; only
 * the transport (curlRequest) is replaced.
 */

error_reporting(E_ALL);

define('_VALID_XTC', true);
define('DIR_MAGNALISTER_MODULES', dirname(__FILE__) . '/stubs/');
define('DIR_MAGNALISTER_INCLUDES', dirname(__FILE__) . '/stubs/');
$sCacheRoot = sys_get_temp_dir() . '/ml-temu-purge-wire-test-' . getmypid() . '/';
@mkdir($sCacheRoot . 'cache/', 0777, true);
define('DIR_MAGNALISTER_FS', $sCacheRoot);
define('DIR_MAGNALISTER', $sCacheRoot);
define('MAGNA_DEBUG', false);
define('LOCAL_CLIENT_VERSION', 'test');
define('CLIENT_BUILD_VERSION', 'test');
define('SHOPSYSTEM', 'test');

function arrayEntitiesToUTF8(&$aArray) {}

class MLShop {
	public static function gi() { return new self(); }
	public function getBaseUrl() { return 'http://shop.test/'; }
}

require_once(dirname(dirname(dirname(dirname(__FILE__)))) . '/lib/MagnaConnector.php'); // real connector
require_once(dirname(dirname(__FILE__)) . '/TemuHelper.php'); // real TemuHelper

/** The real connector; only the network is replaced: answers from a queue, counting the calls. */
class WireConnector extends MagnaConnector {
	public $aAnswers = array();
	public $iCalls = 0;

	public function __construct() {}

	public static function install() {
		$o = new self();
		MagnaConnector::$instance = $o;
		return $o;
	}

	protected function curlRequest($url, $request, $useSSL = true) {
		return $this->answer();
	}

	protected function file_post_contents($url, $request, $stripHeaders = true) {
		return $this->answer();
	}

	private function answer() {
		$this->iCalls++;
		return '{#' . base64_encode(json_encode(array_shift($this->aAnswers))) . '#}';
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

$aLearned = array('prop_121' => true, 'compliance_gov_209_1' => true);

echo "purge after the same request was sent in this PHP request\n";
$o = WireConnector::install();
$o->aAnswers = array(answerWith(array('prop_121')), answerWith(array('prop_121', 'compliance_gov_209_1')));
check('the save reads the old key list over the network', TemuHelper::getCategoryAttributeKeys(43705, '10802') === array('prop_121' => true) && $o->iCalls === 1);
TemuHelper::purgeCategoryDetailsCache(43705, '10802');
check('the purge asks the service again', $o->iCalls === 2);
check('this request then has the learned field', TemuHelper::getCategoryAttributeKeys(43705, '10802') === $aLearned);
$o = WireConnector::install(); // next page request: empty memory, same file cache
check('the next request has the learned field from the file cache', TemuHelper::getCategoryAttributeKeys(43705, '10802') === $aLearned && $o->iCalls === 0);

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
