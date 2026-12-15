<?php
defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

require_once(DIR_MAGNALISTER_MODULES.'magnacompatible/crons/MagnaCompatibleSyncInventory.php');
require_once(DIR_MAGNALISTER_MODULES.'temu/TemuHelper.php');
require_once(DIR_MAGNALISTER_MODULES.'temu/classes/TemuVariantPriceAlignment.php');

class TemuSyncInventory extends MagnaCompatibleSyncInventory {

	/** @var TemuVariantPriceAlignment|null colour price of clothing variants, one per run */
	protected $oPriceAlignment = null;

	/** @var array match key of a SKU => price sent for it in this run (the row can still show the old price) */
	protected $aPushedPrices = array();

	/** @var array 'master|colour' => true, the colours whose other sizes were collected in this run */
	protected $aVisitedColours = array();

	/** @var array SKU => price, other sizes of a colour sent with the current page */
	protected $aSiblingPrices = array();

	/** @var array master id => true, the masters whose alignment was logged in this run */
	protected $aLoggedMasters = array();

	public function __construct($mpID, $marketplace, $limit = 100) {
		parent::__construct($mpID, $marketplace, $limit);
	}

	protected function calcNewQuantity() {
		if ($this->config['QuantityType'] == 'infinity') {
			return -1;
		}
		return parent::calcNewQuantity();
	}

	public function process() {
		parent::process();
	}

	/**
	 * Temu requires the NET price. The base updatePrice() calls
	 * SimplePrice::finalizePrice() without a config, which defaults to IncludeTax=true (GROSS).
	 * Override to pass the Temu price config (IncludeTax=false) as the $extra argument so the
	 * synced price is NET — same value the AddItems/VerifyAddItems payload sends. Mirrors the
	 * MetroSyncInventory net pattern.
	 */
	protected function updatePrice() {
		if (!$this->syncPrice) return false;

		// Clothing: every size of a colour has the colour price (setting "price.alignvariants").
		$aAligned = $this->getAlignedPriceOfRow();
		if ($aAligned['mode'] === 'none') {
			return false;
		}
		if ($aAligned['mode'] === 'aligned') {
			return $this->alignedPriceUpdate($aAligned['price']);
		}

		$data = false;
		$aNetConfig = TemuHelper::loadPriceSettings($this->mpID); // valid config, IncludeTax=false → NET

		if ($this->blMultiDimVariations && $this->config['VarType'] == 'old') {
			if ($this->cItem['aID'] > 0) {
				if (!in_array($this->cItem['pID'], $this->aPidVariationsCalculated)) {
					setProductVariations($this->cItem['pID'], getDBConfigValue($this->marketplace.'.lang', $this->mpID));
					$this->aPidVariationsCalculated[] = $this->cItem['pID'];
				}
				$varPriceAdd = MagnaDB::gi()->fetchOne('
					SELECT variation_price FROM '.TABLE_MAGNA_VARIATIONS.'
					WHERE products_id = \''.$this->cItem['pID'].'\'
					'.(($this->config['KeyType'] == 'artNr')
					? 'AND marketplace_sku = \''.$this->cItem['SKU'].'\''
					: 'AND marketplace_id = \''.$this->cItem['SKU'].'\'')
				);
			} else {
				$varPriceAdd = 0;
			}
			$price = $this->simplePrice
				->setPriceFromDB($this->cItem['pID'], $this->mpID)
				->addLump($varPriceAdd)
				->finalizePrice($this->cItem['pID'], $this->mpID, $aNetConfig)
				->getPrice();
		} else {
			$price = $this->simplePrice
				->setPriceFromDB($this->cItem['pID'], $this->mpID)
				->addAttributeSurcharge($this->cItem['aID'])
				->finalizePrice($this->cItem['pID'], $this->mpID, $aNetConfig)
				->getPrice();
		}

		if (($price > 0) && ((float)$this->cItem['Price'] != $price)) {
			$this->log("\n\t".'Price (net) changed (old: '.$this->cItem['Price'].'; new: '.$price.')');
			$data = $price;
		} else {
			$this->log("\n\t".'Price (net) not changed ('.$price.')');
		}
		return $data;
	}

	/**
	 * The price of the current row when its master has colour groups.
	 *
	 * @return array array('mode' => 'own', 'price' => null): no colour group, the own price is synced;
	 *               array('mode' => 'aligned', 'price' => float): the colour price;
	 *               array('mode' => 'none', 'price' => null): no price in this run (the groups of the
	 *               master could not be built, a queued upload, or the price was sent already).
	 *               Stock is synced in every case.
	 */
	protected function getAlignedPriceOfRow() {
		$aOwn = array('mode' => 'own', 'price' => null);
		$aNone = array('mode' => 'none', 'price' => null);
		$pID = (int)$this->cItem['pID'];
		$sRowSku = isset($this->cItem['SKU']) ? (string)$this->cItem['SKU'] : '';
		if ($pID <= 0 || trim($sRowSku) === '') {
			return $aOwn;
		}
		$sError = null;
		$aGroup = array();
		try {
			$oAlignment = $this->getPriceAlignment();
			if ($oAlignment->getMode() === TemuPriceAlignment::MODE_DISABLED) {
				return $aOwn;
			}
			$aGroup = $oAlignment->getAlignedPrices($pID);
			if ($oAlignment->isUnresolved($pID)) {
				$sError = implode('; ', $oAlignment->getUnresolvedReasons($pID));
			} else {
				$this->logAlignment($pID, $oAlignment, $aGroup);
			}
		} catch (MagnaException $oEx) {
			$oEx->setCriticalStatus(false);
			$sError = $oEx->getMessage();
		} catch (Exception $oEx) {
			$sError = $oEx->getMessage();
		} catch (Throwable $oEx) {
			$sError = $oEx->getMessage();
		}
		if ($sError !== null) {
			// an own price could undo an aligned price on Temu
			$this->logUnresolved($pID, ($sError === '') ? 'unknown reason' : $sError);
			return $aNone;
		}
		if (!is_array($aGroup) || empty($aGroup)) {
			return $aOwn;
		}
		$sSku = TemuVariantPriceAlignment::findSku($aGroup, $sRowSku);
		if ($sSku === null) {
			return $aOwn;
		}
		if (isset($this->cItem['Status']) && strpos((string)$this->cItem['Status'], 'PENDING_') === 0) {
			// a queued upload carries the queued (aligned) price; an own price would undo it
			$this->log("\n\t".'Price not synced: the upload of the SKU is queued');
			return $aNone;
		}
		if (array_key_exists(TemuVariantPriceAlignment::matchKey($sRowSku), $this->aPushedPrices)) {
			$this->log("\n\t".'Price not synced: the colour price was sent in this run');
			return $aNone;
		}
		$this->collectSiblingPushes($pID, $aGroup, $sSku);
		$mAligned = $aGroup[$sSku]['aligned'];
		if (!is_numeric($mAligned) || (float)$mAligned <= 0) {
			return $aNone;
		}
		return array('mode' => 'aligned', 'price' => round((float)$mAligned, 2));
	}

	/**
	 * Sends the colour price of the current row only when it differs from the price that
	 * counts on Temu (the pending price while a price review is pending).
	 *
	 * @param float $fPrice
	 * @return float|false
	 */
	protected function alignedPriceUpdate($fPrice) {
		$mTemuPrice = $this->getRowTemuPrice();
		if (($mTemuPrice !== null) && (round($mTemuPrice, 2) == round($fPrice, 2))) {
			$this->log("\n\t".'Price (net, colour price) not changed ('.$fPrice.')');
			return false;
		}
		$this->log("\n\t".'Price (net, colour price) changed (old: '.$this->cItem['Price'].'; new: '.$fPrice.')');
		$this->aPushedPrices[TemuVariantPriceAlignment::matchKey($this->cItem['SKU'])] = $fPrice;
		return $fPrice;
	}

	/**
	 * @return float|null the price of the current row that counts on Temu
	 */
	protected function getRowTemuPrice() {
		if (isset($this->cItem['PriceDisplayStatus']) && ($this->cItem['PriceDisplayStatus'] === 'price_pending')
			&& isset($this->cItem['PendingBasePrice']) && is_numeric($this->cItem['PendingBasePrice'])
		) {
			return (float)$this->cItem['PendingBasePrice'];
		}
		return (isset($this->cItem['Price']) && is_numeric($this->cItem['Price'])) ? (float)$this->cItem['Price'] : null;
	}

	/**
	 * The first row of a colour in a run: every other size of that colour that is on Temu
	 * with a price other than the colour price is sent with the current page (see
	 * submitStockBatch()), also sizes the sync does not reach in this run.
	 *
	 * @param int    $pID
	 * @param array  $aGroup see TemuVariantPriceAlignment::getAlignedPrices()
	 * @param string $sSku   key of the current row in $aGroup
	 */
	protected function collectSiblingPushes($pID, $aGroup, $sSku) {
		if (!isset($aGroup[$sSku]['colourKey']) || $aGroup[$sSku]['colourKey'] === null) {
			return;
		}
		$sColourKey = (string)$aGroup[$sSku]['colourKey'];
		$sVisitedKey = (int)$pID.'|'.$sColourKey;
		if (isset($this->aVisitedColours[$sVisitedKey])) {
			return;
		}
		$this->aVisitedColours[$sVisitedKey] = true;
		$sRowMatchKey = TemuVariantPriceAlignment::matchKey($sSku);
		foreach ($aGroup as $mSiblingSku => $aSibling) {
			$sSiblingSku = (string)$mSiblingSku;
			$sMatchKey = TemuVariantPriceAlignment::matchKey($sSiblingSku);
			if ($sMatchKey === $sRowMatchKey
				|| !isset($aSibling['colourKey']) || (string)$aSibling['colourKey'] !== $sColourKey
				|| empty($aSibling['onTemu'])
				|| !isset($aSibling['temuPrice']) || !is_numeric($aSibling['temuPrice'])
				|| array_key_exists($sMatchKey, $this->aPushedPrices)
				// never send an empty or zero price
				|| !is_numeric($aSibling['aligned']) || (float)$aSibling['aligned'] <= 0
			) {
				continue;
			}
			$fAligned = round((float)$aSibling['aligned'], 2);
			if (round((float)$aSibling['temuPrice'], 2) == $fAligned) {
				continue;
			}
			// the SKU as Temu spells it
			$sSendSku = (isset($aSibling['temuSku']) && (string)$aSibling['temuSku'] !== '') ? (string)$aSibling['temuSku'] : $sSiblingSku;
			$this->aSiblingPrices[$sSendSku] = $fAligned;
			$this->aPushedPrices[$sMatchKey] = $fAligned;
		}
	}

	/**
	 * Adds the sizes collected by collectSiblingPushes() to the UpdateItems of this page:
	 * into the item of the same SKU when there is one, else as an item of its own.
	 */
	protected function submitStockBatch() {
		foreach ($this->aSiblingPrices as $mSku => $fPrice) {
			$sSku = (string)$mSku;
			$sMatchKey = TemuVariantPriceAlignment::matchKey($sSku);
			$blInBatch = false;
			foreach ($this->stockBatch as $iKey => $aItem) {
				if (isset($aItem['SKU']) && TemuVariantPriceAlignment::matchKey($aItem['SKU']) === $sMatchKey) {
					if (!array_key_exists('BasePrice', $aItem)) {
						$this->stockBatch[$iKey]['BasePrice'] = $fPrice;
					}
					$blInBatch = true;
					break;
				}
			}
			if (!$blInBatch) {
				$this->stockBatch[] = array('SKU' => $sSku, 'BasePrice' => $fPrice);
			}
			$this->log("\n\t".'Price (net) aligned with its colour: SKU '.$sSku.' :: '.$fPrice);
		}
		$this->aSiblingPrices = array();
		parent::submitStockBatch();
	}

	/**
	 * @return TemuVariantPriceAlignment
	 */
	protected function getPriceAlignment() {
		if ($this->oPriceAlignment === null) {
			$this->oPriceAlignment = new TemuVariantPriceAlignment($this->mpID);
		}
		return $this->oPriceAlignment;
	}

	/**
	 * One line per master and run: mode, category and the sizes whose price the alignment
	 * changes; the notices of the build (a size whose price cannot be read).
	 *
	 * @param int                       $pID
	 * @param TemuVariantPriceAlignment $oAlignment
	 * @param array                     $aGroup
	 */
	protected function logAlignment($pID, $oAlignment, $aGroup) {
		if (isset($this->aLoggedMasters[$pID])) {
			return;
		}
		$this->aLoggedMasters[$pID] = true;
		foreach ($oAlignment->getNotices($pID) as $sNotice) {
			$this->log("\n\t".'Price alignment of product '.$pID.': '.$sNotice);
		}
		if (empty($aGroup) || ($this->_debugLevel < self::DBGLV_MED)) {
			return;
		}
		$aColours = array();
		$aOverridden = array();
		foreach ($aGroup as $mSku => $aEntry) {
			if (!empty($aEntry['onTemu']) && isset($aEntry['colourKey'])) {
				$aColours[(string)$aEntry['colourKey']] = true;
			}
			if (!empty($aEntry['overridden'])) {
				$sOwn = is_numeric($aEntry['own']) ? number_format((float)$aEntry['own'], 2, '.', '') : 'n/a';
				$aOverridden[] = (string)$mSku.' '.$sOwn.' -> '.number_format((float)$aEntry['aligned'], 2, '.', '');
			}
		}
		$this->log("\n\t".'Price alignment of product '.$pID.' ('.$oAlignment->getMode().'): '
			.count($aColours).' colour group(s), '
			.(empty($aOverridden) ? 'no price overridden' : implode(', ', $aOverridden)));
	}

	/**
	 * One line per master and run whose colour groups could not be built; kept in the
	 * sync log file too, as the debug output is off in a normal run.
	 *
	 * @param int    $pID
	 * @param string $sReason
	 */
	protected function logUnresolved($pID, $sReason) {
		if (isset($this->aLoggedMasters[$pID])) {
			return;
		}
		$this->aLoggedMasters[$pID] = true;
		$sLine = 'Price alignment of product '.$pID.' could not be checked ('.$sReason.'): no price is sent for its variants in this run';
		$this->log("\n\t".$sLine);
		$this->storeLogging('PriceAlignment', $sLine);
	}

	/**
	 * The base sync writes the stock into $data['NewQuantity'] = array('Mode' => 'SET', 'Value' => n)
	 * and the price into $data['Price']; the Temu API reads the stock from `Quantity` (like OTTO, Metro
	 * and Etsy) and the price from `BasePrice` (net), consistent with the AddItems payload. Convert
	 * both here (Temu-only, no change to the shared base class).
	 */
	protected function updateCustomFields(&$data) {
		if (array_key_exists('NewQuantity', $data)) {
			$data['Quantity'] = $data['NewQuantity']['Value'];
			unset($data['NewQuantity']);
		}
		if (array_key_exists('Price', $data)) {
			$data['BasePrice'] = $data['Price'];
			unset($data['Price']);
		}
	}

	protected function uploadItems() {
		/* Do nothing - upload handled by checkin only */
	}
}
