<?php
/**
 * Test stub for the generic upload (MagnaCompatibleCheckinSubmit / CheckinSubmit).
 *
 * Keeps only what TemuCheckinSubmit builds on: the settings with the batch size, the submit
 * session, the selection of the current batch and the failed products. submit() records the batch
 * size it would read the selection with, instead of reading the selection and calling the service.
 */
class MagnaCompatibleCheckinSubmit {

	/** @var int|null Batch size of the last submit() */
	public static $iLastBatchSize = null;

	protected $settings = array();
	protected $submitSession = array();
	protected $selection = array();
	protected $badItems = array();
	protected $mpID = 43705;

	public function __construct($settings = array()) {
		$this->settings = array_merge(array('itemsPerBatch' => 50), $settings);
	}

	public function init($mode, $items = -1) {
		$this->submitSession = array(
			'state' => array('total' => $items, 'submitted' => 0, 'success' => 0, 'failed' => 0),
			'mode' => $mode,
		);
	}

	public function submit($abort = false) {
		self::$iLastBatchSize = $this->settings['itemsPerBatch'];
		return '{}';
	}

	protected function generateRequestHeader() {
		return array('ACTION' => 'AddItems', 'MODE' => $this->submitSession['mode']);
	}

	protected function preSubmit(&$request) {}

	protected function postSubmit() {}

	protected function getFinalDialogs() {
		return array();
	}

	public function renderBasicHTMLStructure() {
		return '<h1 id="threeDots"><span id="headline">'.ML_HEADLINE_SUBMIT_PRODUCTS.'</span></h1>';
	}
}
