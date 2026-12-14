<?php
defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

// Test stub — only the state the Temu inventory view reads; no DB, API or session access.
class MagnaCompatibleInventoryView {
	protected $renderableData = array();
	protected $simplePrice = null;
	protected $mpCurrency = 'EUR';
	protected $mpID = 0;
	protected $settings = array();
	protected $magnasession = array();
	protected $marketplace = 'temu';
	protected $search = '';
	protected $saveDeletedLocally = true;

	public function __construct($settings = array()) {
		$this->settings = $settings;
		$this->mpID = isset($settings['mpID']) ? (int)$settings['mpID'] : 0;
	}

	public function renderInventoryTable() {
		return '';
	}
}
