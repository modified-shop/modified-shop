<?php
defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

/**
 * Test stub — the parts of the generic sync (MagnaCompatibleSyncInventory and its cron base)
 * that TemuSyncInventory builds on, without database, shop or API.
 *
 * Like the real base, updateItem() builds $data['NewQuantity'] = array('Mode' => 'SET', 'Value' => n)
 * and $data['Price'], calls updateCustomFields($data) and adds the item to $this->stockBatch;
 * submitStockBatch() hands the batch to updateItems(). The SKU of a row is identified through
 * self::$aSkuMap instead of the shop tables. syncPage() runs one GetInventory page, as
 * syncInventory() does. log() and storeLogging() record their lines, updateItems() records the
 * UpdateItems data it would send.
 */
abstract class MagnaCompatibleSyncInventory {
	const DBGLV_NONE = 0;
	const DBGLV_LOW  = 1;
	const DBGLV_MED  = 2;
	const DBGLV_HIGH = 3;

	/** @var array SKU => array('pID' => int, 'aID' => int), the shop products the rows belong to */
	public static $aSkuMap = array();

	/** @var array log() lines */
	public $aLog = array();
	/** @var array storeLogging() calls: array(type, data) */
	public $aStored = array();
	/** @var array the DATA of every UpdateItems request */
	public $aSubmitted = array();

	protected $mpID = 0;
	protected $marketplace = '';
	protected $config = array();
	protected $simplePrice = null;
	protected $syncStock = false;
	protected $syncPrice = false;
	protected $cItem = array();
	protected $stockBatch = array();
	protected $blMultiDimVariations = false;
	protected $aPidVariationsCalculated = array();
	protected $_debug = false;
	protected $_debugLevel = 0;

	public function __construct($mpID, $marketplace, $limit = 100) {
		$this->mpID = (int)$mpID;
		$this->marketplace = $marketplace;
	}

	protected function log($str) {
		$this->aLog[] = $str;
	}

	protected function storeLogging($sType, $mData) {
		$this->aStored[] = array($sType, $mData);
	}

	protected function identifySKU() {
		$sSku = isset($this->cItem['SKU']) ? $this->cItem['SKU'] : '';
		$this->cItem['pID'] = isset(self::$aSkuMap[$sSku]) ? (int)self::$aSkuMap[$sSku]['pID'] : 0;
		$this->cItem['aID'] = isset(self::$aSkuMap[$sSku]) ? (int)self::$aSkuMap[$sSku]['aID'] : 0;
	}

	protected function calcNewQuantity() {
		return 0;
	}

	protected function updateQuantity() {
		if (!$this->syncStock) return false;
		$curQty = $this->calcNewQuantity();
		if (!isset($this->cItem['Quantity'])) {
			$this->cItem['Quantity'] = 0;
		}
		if ($this->cItem['Quantity'] != $curQty) {
			return array('Mode' => 'SET', 'Value' => (int)$curQty);
		}
		return false;
	}

	protected function updatePrice() {
		return false;
	}

	protected function updateCustomFields(&$data) { }

	final protected function addToBatch($data) {
		if (!empty($data)) {
			if (!isset($data['SKU'])) {
				$data['SKU'] = $this->cItem['SKU'];
			}
			$this->stockBatch[] = $data;
		}
	}

	protected function updateItem() {
		$this->identifySKU();
		if ((int)$this->cItem['pID'] <= 0) {
			return;
		}
		$data = array();
		$qU = $this->updateQuantity();
		if ($qU !== false) {
			$data['NewQuantity'] = $qU;
		}
		$pU = $this->updatePrice();
		if ($pU !== false) {
			$data['Price'] = $pU;
		}
		$this->updateCustomFields($data);
		$this->addToBatch($data);
	}

	protected function updateItems($data) {
		if (!is_array($data) || empty($data)) {
			return false;
		}
		$this->aSubmitted[] = $data;
		return true;
	}

	protected function submitStockBatch() {
		$this->updateItems($this->stockBatch);
	}

	/**
	 * One page of the sync, as syncInventory() runs it.
	 *
	 * @param array $aRows GetInventory rows
	 */
	public function syncPage($aRows) {
		if (!empty($aRows)) {
			$this->stockBatch = array();
			foreach ($aRows as $aRow) {
				$this->cItem = $aRow;
				$this->updateItem();
			}
			$this->submitStockBatch();
		}
	}

	protected function uploadItems() { }

	public function process() { }
}
