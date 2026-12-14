<?php
/**
 * 888888ba                 dP  .88888.                    dP
 * 88    `8b                88 d8'   `88                   88
 * 88aaaa8P' .d8888b. .d888b88 88        .d8888b. .d8888b. 88  .dP  .d8888b.
 * 88   `8b. 88ooood8 88'  `88 88   YP88 88ooood8 88'  `"" 88888"   88'  `88
 * 88     88 88.  ... 88.  .88 Y8.   .88 88.  ... 88.  ... 88  `8b. 88.  .88
 * dP     dP `88888P' `88888P8  `88888'  `88888P' `88888P' dP   `YP `88888P'
 *
 *                          m a g n a l i s t e r
 *                                      boost your Online-Shop
 *
 * -----------------------------------------------------------------------------
 * (c) 2010 - 2026 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */
defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

require_once(DIR_MAGNALISTER_MODULES.'temu/TemuHelper.php');
require_once(dirname(__FILE__).'/TemuPriceAlignment.php');

/**
 * Builds the colour groups of one Temu master product and aligns their prices
 * (Temu clothing rule: every size of a colour has the same base price).
 *
 * A group holds the master's shop variants that are on Temu, plus the variants
 * being uploaded. It is built only when the setting "price.alignvariants" is on
 * and the master's prepared category is clothing (local CatType 0). The upload,
 * the verify, the price sync and the Inventory view read their prices from here.
 *
 * Use one instance per marketplace and PHP process (request or cron run): the
 * caches below last as long as the instance. Every shop and API access goes
 * through a protected method, so a test can replace it.
 */
class TemuVariantPriceAlignment {

	/** GetInventoryBySKUs takes at most this many SKUs per request. */
	const INVENTORY_CHUNK_SIZE = 200;

	/** Receive timeout of one GetInventoryBySKUs request, in seconds. */
	const INVENTORY_TIMEOUT = 15;

	/** Temu's price review state in which PendingBasePrice is the price that counts. */
	const PRICE_DISPLAY_PENDING = 'price_pending';

	/** Marketplace states of a SKU that has a price on Temu ("on Temu"). */
	protected static $aOnTemuStatuses = array('active', 'inactive', 'delisted');

	/** @var int */
	protected $mpID = 0;

	/** @var array category id => true (clothing), false (other) or null (unknown) */
	protected $aApparelByCategory = array();

	/** @var array category id => true, the categories whose skip was logged */
	protected $aSkipLogged = array();

	/** @var array master id => build state, see newState() */
	protected $aState = array();

	/** @var array master id => (SKU => GetInventoryBySKUs row, or false when Temu does not know the SKU) */
	protected $aInventoryByMaster = array();

	/** @var array master id => array('prices' => array, 'state' => array), builds without upload items */
	protected $aAlignedByMaster = array();

	/**
	 * @param int|string $mpID Temu marketplace id
	 */
	public function __construct($mpID) {
		$this->mpID = (int)$mpID;
	}

	/**
	 * @return string TemuPriceAlignment::MODE_*, MODE_DISABLED for a missing or unknown value
	 */
	public function getMode() {
		return TemuPriceAlignment::normaliseMode(
			getDBConfigValue('temu.price.alignvariants', $this->mpID, TemuPriceAlignment::MODE_DISABLED)
		);
	}

	/**
	 * Whether the automatic price sync runs, read as the sync cron reads it:
	 * the marketplace key, else the global key, else off.
	 *
	 * @return bool
	 */
	public function isPriceSyncOn() {
		$mValue = getDBConfigValue('temu.inventorysync.price', $this->mpID);
		if ($mValue === null) {
			$mValue = getDBConfigValue('inventorysync.price', 0);
		}
		return $mValue == 'auto';
	}

	/**
	 * A category is clothing when its local CatType is 0. Cached per process.
	 *
	 * @param string $sCatId Temu category id
	 * @return bool|null true: clothing, false: other or no category, null: unknown
	 *                   (no local row, CatType NULL or the query failed)
	 */
	public function isApparel($sCatId) {
		$sCatId = trim((string)$sCatId);
		if ($sCatId === '') {
			return false;
		}
		if (!array_key_exists($sCatId, $this->aApparelByCategory)) {
			$mApparel = null;
			try {
				$mType = $this->fetchCategoryType($sCatId);
				if (is_numeric($mType)) {
					$mApparel = ((int)$mType === 0);
				}
			} catch (Exception $oEx) {
				$this->log(0, 'price alignment: the type of category '.$sCatId.' could not be read: '.$oEx->getMessage());
			} catch (Throwable $oEx) {
				$this->log(0, 'price alignment: the type of category '.$sCatId.' could not be read: '.$oEx->getMessage());
			}
			$this->aApparelByCategory[$sCatId] = $mApparel;
		}
		return $this->aApparelByCategory[$sCatId];
	}

	/**
	 * Aligned prices of the colour groups of a master.
	 *
	 * @param int        $pID          shop products_id of the master
	 * @param array|null $aUploadItems null: price sync and views; the master's variants are
	 *        loaded and the result is cached per process. Else the payload items of the
	 *        upload or verify (each with SKU, BasePrice, SpecDetails, CatId): they are the
	 *        group, nothing is loaded. With the price sync on no inventory lookup is made then.
	 * @return array SKU => array('own' => mixed, 'aligned' => mixed, 'colourKey' => string|null,
	 *         'overridden' => bool, 'changesOwnPrice' => bool, 'onTemu' => bool,
	 *         'temuPrice' => float|null, 'temuSku' => string|null);
	 *         array() when the setting is off, the category is not clothing, no variant has a
	 *         colour, or the build is unresolved (see isUnresolved()).
	 *         Keys are the trimmed SKUs (look a Temu SKU up with findSku()).
	 *         'own': the price the variant has without alignment (shop price; null when
	 *         unreadable). 'changesOwnPrice': 'aligned' differs from 'own' (2 decimals); the
	 *         upload uses it. 'overridden': alignment changed the price the SKU would have
	 *         without it: its own price, or its Temu price while that is fixed (price sync off)
	 *         or its own price is unreadable; the sync and the Inventory badge use it.
	 *         'temuSku': the SKU as Temu spells it, null when not on Temu or not looked up.
	 */
	public function getAlignedPrices($pID, $aUploadItems = null) {
		$pID = (int)$pID;
		if ($this->getMode() === TemuPriceAlignment::MODE_DISABLED) {
			$this->aState[$pID] = $this->newState();
			return array();
		}
		if ($aUploadItems !== null) {
			$this->aState[$pID] = $this->newState();
			return $this->buildGroups($pID, is_array($aUploadItems) ? $aUploadItems : array());
		}
		if (!array_key_exists($pID, $this->aAlignedByMaster)) {
			$this->aState[$pID] = $this->newState();
			$aPrices = $this->buildGroups($pID, null);
			if ($this->isUnresolved($pID)) {
				$aPrices = array();
			}
			$this->aAlignedByMaster[$pID] = array('prices' => $aPrices, 'state' => $this->aState[$pID]);
		}
		// isUnresolved() & co. describe the result returned, also from the cache
		$this->aState[$pID] = $this->aAlignedByMaster[$pID]['state'];
		return $this->aAlignedByMaster[$pID]['prices'];
	}

	/**
	 * Whether the last build of the master could not be completed: the category type is
	 * unknown, the Temu inventory or the variants could not be read. The price sync then
	 * sends no price for the master in this run. False for "no group by design".
	 *
	 * @param int $pID
	 * @return bool
	 */
	public function isUnresolved($pID) {
		$aReasons = $this->getState($pID, 'reasons');
		return !empty($aReasons);
	}

	/**
	 * @param int $pID
	 * @return string[] why the last build of the master is unresolved; empty when it is not
	 */
	public function getUnresolvedReasons($pID) {
		return $this->getState($pID, 'reasons');
	}

	/**
	 * @param int $pID
	 * @return string[] what the merchant should know about the last build of the master
	 *                  (a variant on Temu whose price cannot be read); not reasons
	 */
	public function getNotices($pID) {
		return $this->getState($pID, 'notices');
	}

	/**
	 * @param int $pID
	 * @return string[] log lines of the last build of the master (group summary, skip)
	 */
	public function getLogLines($pID) {
		return $this->getState($pID, 'log');
	}

	/**
	 * The upload or verify items of a master with the colour price: BasePrice and
	 * StandardPrice of a size are replaced when the alignment changes its own price.
	 * Never throws: when the alignment fails, the items keep their own prices.
	 *
	 * @param int    $pID           shop products_id of the master
	 * @param array  $aItems        payload items of the master (see TemuHelper::buildSubmitItems())
	 * @param string $sProductLabel how the notices name the product (plain text)
	 * @return array array('items' => array the items, 'notices' => string[] plain-text
	 *               notices for the merchant, e.g. why the prices were not aligned)
	 */
	public function alignUploadItems($pID, $aItems, $sProductLabel = '') {
		$sProductLabel = trim((string)$sProductLabel);
		if ($sProductLabel === '') {
			$sProductLabel = 'product '.(int)$pID;
		}
		if (!is_array($aItems) || empty($aItems)) {
			return array('items' => $aItems, 'notices' => array());
		}
		$aNotices = array();
		$sError = null;
		$aAligned = array();
		try {
			$aAligned = $this->getAlignedPrices($pID, $aItems);
			foreach ($this->getNotices($pID) as $sNotice) {
				$aNotices[] = $sProductLabel.': '.$sNotice;
			}
			if ($this->isUnresolved($pID)) {
				$sError = implode('; ', $this->getUnresolvedReasons($pID));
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
			$sText = defined('ML_TEMU_PRICEALIGN_NOTICE_NOT_ALIGNED')
				? ML_TEMU_PRICEALIGN_NOTICE_NOT_ALIGNED
				: 'The colour prices of %s were not aligned: %s. Each size keeps its own price.';
			$aNotices[] = sprintf($sText, $sProductLabel, $sError);
			return array('items' => $aItems, 'notices' => self::plainTexts($aNotices));
		}
		if (is_array($aAligned) && !empty($aAligned)) {
			foreach ($aItems as $mKey => $aItem) {
				if (!is_array($aItem) || !isset($aItem['SKU'])) {
					continue;
				}
				// the result is keyed by the trimmed SKU, as Temu stores it
				$sSku = trim((string)$aItem['SKU']);
				if (isset($aAligned[$sSku]) && !empty($aAligned[$sSku]['changesOwnPrice'])
					&& is_numeric($aAligned[$sSku]['aligned']) && (float)$aAligned[$sSku]['aligned'] > 0
				) {
					$fPrice = round((float)$aAligned[$sSku]['aligned'], 2);
					$aItems[$mKey]['BasePrice'] = $fPrice;
					$aItems[$mKey]['StandardPrice'] = $fPrice;
				}
			}
		}
		return array('items' => $aItems, 'notices' => self::plainTexts($aNotices));
	}

	/**
	 * How the notices name a product: its name with its model number, else the model
	 * number, else its id.
	 *
	 * @param int        $pID
	 * @param array|bool $aProduct MLProduct product array (Title, ProductsModel)
	 * @return string plain text
	 */
	public static function productLabel($pID, $aProduct) {
		$sTitle = (is_array($aProduct) && isset($aProduct['Title'])) ? trim((string)$aProduct['Title']) : '';
		$sModel = (is_array($aProduct) && isset($aProduct['ProductsModel'])) ? trim((string)$aProduct['ProductsModel']) : '';
		if ($sTitle === '') {
			return ($sModel === '') ? 'product '.(int)$pID : $sModel;
		}
		return ($sModel === '') ? $sTitle : $sTitle.' ('.$sModel.')';
	}

	/**
	 * @param string[] $aTexts texts that can hold HTML entities (runtime texts)
	 * @return string[] the texts as plain text, for a caller that escapes them
	 */
	protected static function plainTexts($aTexts) {
		$aOut = array();
		foreach ($aTexts as $sText) {
			$aOut[] = html_entity_decode((string)$sText, ENT_QUOTES, 'UTF-8');
		}
		return $aOut;
	}

	/**
	 * The key of a SKU in a result of getAlignedPrices(): the trimmed SKU, else the key that
	 * differs from it only in letter case (Temu matches SKUs case-insensitively).
	 *
	 * @param array $aGroup see getAlignedPrices()
	 * @param mixed $sSku
	 * @return string|null null when the SKU is not in the result
	 */
	public static function findSku($aGroup, $sSku) {
		if (!is_array($aGroup)) {
			return null;
		}
		$sSku = trim((string)$sSku);
		if ($sSku === '') {
			return null;
		}
		if (array_key_exists($sSku, $aGroup)) {
			return $sSku;
		}
		$sMatchKey = self::matchKey($sSku);
		foreach (array_keys($aGroup) as $mKey) {
			if (self::matchKey($mKey) === $sMatchKey) {
				return (string)$mKey;
			}
		}
		return null;
	}

	/**
	 * @param mixed $mSku
	 * @return string the SKU as the API compares it: trimmed, lower case
	 */
	public static function matchKey($mSku) {
		return TemuPriceAlignment::lower(trim((string)$mSku));
	}

	/**
	 * @param int        $pID
	 * @param array|null $aUploadItems see getAlignedPrices()
	 * @return array see getAlignedPrices()
	 */
	protected function buildGroups($pID, $aUploadItems) {
		$blUpload = ($aUploadItems !== null);

		// The master's prepare row, whatever its Verified value: a failed re-prepare of a
		// product on Temu must not switch the alignment off.
		$aPrepare = $this->loadPrepareRow($pID);
		if (!is_array($aPrepare)) {
			$aPrepare = array();
		}
		$sCatId = isset($aPrepare['PrimaryCategory']) ? trim((string)$aPrepare['PrimaryCategory']) : '';
		if ($sCatId === '' && $blUpload) {
			foreach ($aUploadItems as $aItem) {
				if (is_array($aItem) && isset($aItem['CatId']) && trim((string)$aItem['CatId']) !== '') {
					$sCatId = trim((string)$aItem['CatId']);
					break;
				}
			}
		}
		$this->aState[$pID]['category'] = $sCatId;
		if ($sCatId === '') {
			return array();
		}
		$aPrepare['PrimaryCategory'] = $sCatId;

		// The category is checked before the variants are loaded: a product that is not
		// clothing costs one query per category and process.
		$mApparel = $this->isApparel($sCatId);
		if ($mApparel === null) {
			// Only a product with variants has a colour group: a simple product keeps its own
			// price, gets no notice and keeps its price in the sync.
			if (!$this->hasVariants($pID, $aUploadItems)) {
				$this->log($pID, 'price alignment skipped: product '.$pID.' has no variants');
				return array();
			}
			$this->markUnresolved($pID, $this->reasonText('CATEGORY_UNKNOWN', $sCatId,
				'the type of Temu category %s is not known'));
			return array();
		}
		if ($mApparel === false) {
			if (!isset($this->aSkipLogged[$sCatId])) {
				$this->aSkipLogged[$sCatId] = true;
				$this->log($pID, 'price alignment skipped: category '.$sCatId.' is not clothing');
			}
			return array();
		}

		// SKU => array('price', 'SpecDetails', 'upload')
		$aGroup = array();
		// SKU => member whose price cannot be read; it keeps its colour
		$aUnpriced = array();
		if ($blUpload) {
			$this->addToGroup($aGroup, $aUploadItems, 'BasePrice', true);
		} else {
			$aMembers = $this->loadMembers($pID, $aPrepare);
			if ($aMembers === false) {
				return array();
			}
			foreach ($aMembers as $aMember) {
				if (!empty($aMember['priceFailed'])) {
					if (TemuPriceAlignment::colourKey($aMember['SpecDetails']) !== null) {
						$aUnpriced[$aMember['SKU']] = $aMember;
					}
				} else {
					$this->addToGroup($aGroup, array($aMember), 'price', false);
				}
			}
		}
		$blHasColour = !empty($aUnpriced);
		foreach ($aGroup as $aEntry) {
			if (TemuPriceAlignment::colourKey($aEntry['SpecDetails']) !== null) {
				$blHasColour = true;
				break;
			}
		}
		if (!$blHasColour) {
			$this->log($pID, 'price alignment (product '.$pID.', category '.$sCatId.'): no variant with a colour');
			return array();
		}

		// While the price sync is off, the plugin may not change a price that is on Temu:
		// such a price is fixed and decides the target of its colour. The upload sends every
		// variant of the master, so with the price sync on it needs no lookup.
		$blListedPricesFixed = !$this->isPriceSyncOn();
		$aInventory = array();
		if (!$blUpload || $blListedPricesFixed) {
			$aSkus = array();
			foreach (array_merge(array_keys($aGroup), array_keys($aUnpriced)) as $mSku) {
				$aSkus[] = (string)$mSku;
			}
			$sError = null;
			try {
				$aInventory = $this->getInventoryRows($pID, $aSkus);
			} catch (MagnaException $oEx) {
				$oEx->setCriticalStatus(false);
				$sError = $oEx->getMessage();
			} catch (Exception $oEx) {
				$sError = $oEx->getMessage();
			} catch (Throwable $oEx) {
				$sError = $oEx->getMessage();
			}
			if ($sError !== null) {
				$this->markUnresolved($pID, $this->reasonText('INVENTORY', '',
					'the Temu inventory could not be read', $sError));
				return array();
			}
		}

		$aUnpricedNotice = array(); // SKU => notice without its end
		foreach ($aUnpriced as $mSku => $aMember) {
			$sSku = (string)$mSku;
			$fTemuPrice = (isset($aInventory[$sSku]) && $this->isOnTemu($aInventory[$sSku]))
				? $this->getEffectiveTemuPrice($aInventory[$sSku])
				: null;
			if ($fTemuPrice === null || $fTemuPrice <= 0) {
				continue; // not on Temu: no price there that its colour has to keep
			}
			$aGroup[$sSku] = array('price' => null, 'SpecDetails' => $aMember['SpecDetails'], 'upload' => false, 'unpriced' => true);
			$sNotice = 'the price of variant '.$sSku.' could not be read';
			if ($blListedPricesFixed) {
				$this->addNotice($pID, $sNotice.': its Temu price '.$this->formatPrice($fTemuPrice).' counts for its colour');
			} else {
				// with the price sync on, what it gets is known after the alignment
				$aUnpricedNotice[$sSku] = $sNotice;
			}
		}

		$aPrices = array();
		$aAlignInput = array();
		foreach ($aGroup as $mSku => $aEntry) {
			$sSku = (string)$mSku;
			$aRow = isset($aInventory[$sSku]) ? $aInventory[$sSku] : null;
			$blListed = ($aRow !== null && $this->isOnTemu($aRow));
			// An upload item that is not on Temu yet still counts as a member of its colour.
			$blOnTemu = ($aEntry['upload'] || $blListed);
			$fTemuPrice = $blListed ? $this->getEffectiveTemuPrice($aRow) : null;
			$sColourKey = TemuPriceAlignment::colourKey($aEntry['SpecDetails']);
			$aPrices[$sSku] = array(
				'own'        => $aEntry['price'],
				'aligned'    => $aEntry['price'],
				'colourKey'  => $sColourKey,
				'overridden' => false,
				'onTemu'     => $blOnTemu,
				'temuPrice'  => $fTemuPrice,
				'temuSku'    => ($blListed && isset($aRow['SKU'])) ? trim((string)$aRow['SKU']) : null,
			);
			if ($blOnTemu && $sColourKey !== null) {
				$blFixed = ($blListed && $blListedPricesFixed && $fTemuPrice !== null && $fTemuPrice > 0);
				$aAlignInput[$sSku] = array(
					'key'   => $sColourKey,
					// A variant whose price cannot be read only counts while its Temu price is
					// fixed. With the price sync on, its Temu price is what the sync sent: as an
					// input it would hold the colour price in place.
					'price' => $blFixed ? $fTemuPrice : $aEntry['price'],
					'fixed' => $blFixed,
				);
			}
		}

		$sMode = $this->getMode();
		$aAlignedPrices = TemuPriceAlignment::align($aAlignInput, $sMode);
		// the target of a colour is the aligned price of any of its valid input prices
		$aTargetOfColour = array();
		foreach ($aAlignedPrices as $mSku => $aAligned) {
			$mInput = $aAlignInput[$mSku]['price'];
			if (is_numeric($mInput) && (float)$mInput > 0) {
				$aTargetOfColour[$aAlignInput[$mSku]['key']] = (float)$aAligned['price'];
			}
		}
		$aLog = array();
		foreach ($aAlignedPrices as $mSku => $aAligned) {
			$sSku = (string)$mSku;
			if (!empty($aGroup[$sSku]['unpriced']) && !is_numeric($aAlignInput[$sSku]['price'])) {
				// follows its colour; alone in it, it keeps its Temu price
				$fTemuPrice = (float)$aPrices[$sSku]['temuPrice'];
				$sKey = $aAlignInput[$sSku]['key'];
				$fTarget = isset($aTargetOfColour[$sKey]) ? $aTargetOfColour[$sKey] : $fTemuPrice;
				$aAligned = array('price' => $fTarget, 'wasOverridden' => abs($fTarget - $fTemuPrice) > 0.00001);
				if (isset($aUnpricedNotice[$sSku])) {
					$this->addNotice($pID, $aUnpricedNotice[$sSku].(isset($aTargetOfColour[$sKey])
						? ': it takes the price of its colour ('.$this->formatPrice($fTarget).')'
						: ': no other size of its colour has a price, its Temu price '.$this->formatPrice($fTemuPrice).' stays'));
				}
			}
			$aPrices[$sSku]['aligned'] = $aAligned['price'];
			$aPrices[$sSku]['overridden'] = (bool)$aAligned['wasOverridden'];
			$aLog[] = $sSku.' ['.$aPrices[$sSku]['colourKey'].'] '.var_export($aPrices[$sSku]['own'], true)
				.' -> '.var_export($aAligned['price'], true);
		}

		// Whether the price sent for the SKU differs from its own price. Not 'overridden':
		// for a fixed SKU that is measured against its Temu price.
		foreach ($aPrices as $sSku => $aPrice) {
			$aPrices[$sSku]['changesOwnPrice'] = (is_numeric($aPrice['own']) && is_numeric($aPrice['aligned'])
				&& round((float)$aPrice['aligned'], 2) !== round((float)$aPrice['own'], 2));
		}
		$this->log($pID, 'price alignment ('.$sMode.', category '.$sCatId.', product '.$pID.'): '
			.(empty($aLog) ? 'no colour group on Temu' : implode(', ', $aLog)));

		return $aPrices;
	}

	/**
	 * @param array  $aGroup    SKU => array('price', 'SpecDetails', 'upload'), by reference
	 * @param array  $aRows     upload items or members
	 * @param string $sPriceKey key of the price in a row
	 * @param bool   $blUpload
	 */
	/**
	 * Whether the product has shop variants, asked only for a category of unknown type. The
	 * upload sends one item per variant, so its items tell it; otherwise the product is loaded.
	 * A product that cannot be loaded counts as having variants, so it stays unresolved.
	 *
	 * @param int        $pID
	 * @param array|null $aUploadItems
	 * @return bool
	 */
	protected function hasVariants($pID, $aUploadItems) {
		if ($aUploadItems !== null) {
			return count($aUploadItems) > 1;
		}
		try {
			$aMaster = $this->loadMaster($pID);
		} catch (Exception $oEx) {
			return true;
		} catch (Throwable $oEx) {
			return true;
		}
		if (!is_array($aMaster)) {
			return true;
		}
		return isset($aMaster['Variations']) && is_array($aMaster['Variations']) && !empty($aMaster['Variations']);
	}

	protected function addToGroup(&$aGroup, $aRows, $sPriceKey, $blUpload) {
		foreach ($aRows as $aRow) {
			if (!is_array($aRow)) {
				continue;
			}
			// Temu stores the SKU trimmed.
			$sSku = isset($aRow['SKU']) ? trim((string)$aRow['SKU']) : '';
			if ($sSku === '') {
				continue;
			}
			$aGroup[$sSku] = array(
				'price'       => isset($aRow[$sPriceKey]) ? $aRow[$sPriceKey] : null,
				'SpecDetails' => (isset($aRow['SpecDetails']) && is_array($aRow['SpecDetails'])) ? $aRow['SpecDetails'] : array(),
				'upload'      => $blUpload,
			);
		}
	}

	/**
	 * The master's shop variants with the price the upload sends and their SpecDetails.
	 *
	 * @param int   $pID
	 * @param array $aPrepare prepare row of the master
	 * @return array|false list of array('SKU', 'price', 'SpecDetails'), plus 'priceFailed' => true
	 *                     for a variant whose price cannot be read; false when unresolved
	 */
	protected function loadMembers($pID, $aPrepare) {
		$sError = null;
		$aMaster = null;
		try {
			$aMaster = $this->loadMaster($pID);
		} catch (Exception $oEx) {
			$sError = $oEx->getMessage();
		} catch (Throwable $oEx) {
			$sError = $oEx->getMessage();
		}
		if ($sError === null && !is_array($aMaster)) {
			$sError = 'the product could not be loaded';
		}
		if ($sError !== null) {
			$this->markUnresolved($pID, $this->reasonText('VARIANTS', '', 'the variants of the product could not be read', $sError));
			return false;
		}

		$aVariants = (isset($aMaster['Variations']) && is_array($aMaster['Variations'])) ? $aMaster['Variations'] : array();
		try {
			if (empty($aVariants)) {
				// No shop variants: the upload sends one master item, so there is no colour
				// group and the own price counts, also for a simple product prepared with
				// variation dimensions (clothing categories require them). The variants are
				// rebuilt on load, so an empty list means the product has none.
				$this->log($pID, 'price alignment (product '.$pID.'): no shop variants');
				return array();
			}
			$aSpecs = $this->buildVariantSpecs($pID, $aPrepare, $aVariants);
		} catch (Exception $oEx) {
			$sError = $oEx->getMessage();
		} catch (Throwable $oEx) {
			$sError = $oEx->getMessage();
		}
		if ($sError !== null) {
			$this->markUnresolved($pID, $this->reasonText('VARIANTS', '', 'the variants of the product could not be read', $sError));
			return false;
		}

		$aMembers = array();
		foreach ($aVariants as $aVariant) {
			if (!is_array($aVariant) || !isset($aVariant['MarketplaceSku'])) {
				continue;
			}
			$sRawSku = (string)$aVariant['MarketplaceSku'];
			$sSku = trim($sRawSku);
			if ($sSku === '') {
				continue;
			}
			$aMember = array(
				'SKU'         => $sSku,
				'price'       => null,
				'SpecDetails' => (isset($aSpecs[$sRawSku]) && is_array($aSpecs[$sRawSku])) ? $aSpecs[$sRawSku] : array(),
			);
			// The price the upload sends for a variant.
			if (isset($aVariant['Price']) && is_numeric($aVariant['Price'])) {
				$aMember['price'] = round((float)$aVariant['Price'], 2);
			} else {
				$aMember['priceFailed'] = true;
				$this->log($pID, 'price alignment: the price of variant '.$sSku.' could not be read');
			}
			$aMembers[] = $aMember;
		}
		return $aMembers;
	}

	/**
	 * GetInventoryBySKUs rows of the SKUs; each SKU of a master is looked up at most once
	 * per process. A reply row goes to the requested SKU it spells exactly, else to the
	 * first requested SKU without a row that differs from it only in letter case.
	 *
	 * @param int      $pID
	 * @param string[] $aSkus
	 * @return array SKU => row, only the SKUs Temu knows
	 * @throws Exception when the lookup failed
	 */
	protected function getInventoryRows($pID, $aSkus) {
		$aKnown = isset($this->aInventoryByMaster[$pID]) ? $this->aInventoryByMaster[$pID] : array();
		$aMissing = array();
		foreach ($aSkus as $sSku) {
			if (!array_key_exists($sSku, $aKnown)) {
				$aMissing[] = $sSku;
			}
		}
		if (!empty($aMissing)) {
			$aRows = $this->fetchInventoryBySkus($aMissing);
			$aRequestedByMatchKey = array();
			foreach ($aMissing as $sSku) {
				$aKnown[$sSku] = false;
				$aRequestedByMatchKey[self::matchKey($sSku)][] = $sSku;
			}
			$aUnmatched = array();
			foreach ($aRows as $aRow) {
				if (!is_array($aRow) || !isset($aRow['SKU'])) {
					continue;
				}
				$sReplySku = trim((string)$aRow['SKU']);
				if (in_array($sReplySku, $aMissing, true)) {
					$aKnown[$sReplySku] = $aRow;
				} else {
					$aUnmatched[] = $aRow;
				}
			}
			foreach ($aUnmatched as $aRow) {
				$sMatchKey = self::matchKey($aRow['SKU']);
				if (!isset($aRequestedByMatchKey[$sMatchKey])) {
					continue;
				}
				foreach ($aRequestedByMatchKey[$sMatchKey] as $sSku) {
					if ($aKnown[$sSku] === false) {
						$aKnown[$sSku] = $aRow;
						break;
					}
				}
			}
			$this->aInventoryByMaster[$pID] = $aKnown;
		}
		$aOut = array();
		foreach ($aSkus as $sSku) {
			if (isset($aKnown[$sSku]) && $aKnown[$sSku] !== false) {
				$aOut[$sSku] = $aKnown[$sSku];
			}
		}
		return $aOut;
	}

	/**
	 * @param array $aRow GetInventoryBySKUs row
	 * @return bool
	 */
	protected function isOnTemu($aRow) {
		return is_array($aRow) && isset($aRow['MarketplaceStatus'])
			&& in_array(strtolower((string)$aRow['MarketplaceStatus']), self::$aOnTemuStatuses, true);
	}

	/**
	 * The price that counts on Temu: the pending price while a price review is pending,
	 * else the live price.
	 *
	 * @param array $aRow GetInventoryBySKUs row
	 * @return float|null
	 */
	protected function getEffectiveTemuPrice($aRow) {
		if (isset($aRow['PriceDisplayStatus']) && $aRow['PriceDisplayStatus'] === self::PRICE_DISPLAY_PENDING
			&& isset($aRow['PendingBasePrice']) && $aRow['PendingBasePrice'] !== ''
		) {
			$mPrice = $aRow['PendingBasePrice'];
		} else {
			$mPrice = isset($aRow['Price']) ? $aRow['Price'] : null;
		}
		return is_numeric($mPrice) ? (float)$mPrice : null;
	}

	/**
	 * The master's prepare row (one per master), whatever its Verified value.
	 *
	 * @param int $pID
	 * @return array|false
	 */
	protected function loadPrepareRow($pID) {
		return MagnaDB::gi()->fetchRow("
			SELECT products_id, PrimaryCategory, Verified
			  FROM ".TABLE_MAGNA_TEMU_PREPARE."
			 WHERE mpID = '".(int)$this->mpID."' AND products_id = '".(int)$pID."' AND PrepareType = 'Apply'
		");
	}

	/**
	 * @param string $sCatId
	 * @return mixed the local CatType of the category, null when there is no row
	 */
	protected function fetchCategoryType($sCatId) {
		$aRow = MagnaDB::gi()->fetchRow("
			SELECT CatType
			  FROM ".TABLE_MAGNA_TEMU_CATEGORIES."
			 WHERE CategoryID = '".MagnaDB::gi()->escape($sCatId)."'
			 LIMIT 1
		");
		return (is_array($aRow) && array_key_exists('CatType', $aRow)) ? $aRow['CatType'] : null;
	}

	/**
	 * The master with its variants, priced and loaded as the upload and the verify load it.
	 * The options are passed for this call only: the persistent options of the shared
	 * MLProduct instance stay as they are.
	 *
	 * @param int $pID
	 * @return array|false MLProduct product array (Variations, Price, ...)
	 */
	protected function loadMaster($pID) {
		$iLang = getDBConfigValue('temu.lang', $this->mpID,
			isset($_SESSION['magna']['selected_language']) ? $_SESSION['magna']['selected_language'] : 2);
		return MLProduct::gi()
			->setLanguage($iLang)
			->setPriceConfig(TemuHelper::loadPriceSettings($this->mpID))
			->useMultiDimensionalVariations(true)
			->getProductById((int)$pID, array(
				'includeVariations'          => true,
				'sameVariationsToAttributes' => false,
				// rebuild the stored variations, so attribute prices are fresh (once per master and process)
				'purgeVariations'            => true,
				'useGambioProperties'        => (getDBConfigValue('general.options', '0', 'old') == 'gambioProperties'),
			));
	}

	/**
	 * SpecDetails per variant as the upload sends them. The variants were just rebuilt by
	 * loadMaster(), so the second product load does not rebuild them again.
	 *
	 * @param int   $pID
	 * @param array $aPrepare
	 * @param array $aVariants
	 * @return array MarketplaceSku => SpecDetails
	 */
	protected function buildVariantSpecs($pID, $aPrepare, $aVariants) {
		return TemuHelper::buildVariantSpecDetails($this->mpID, $pID, $aPrepare, $aVariants, false);
	}

	/**
	 * GetInventoryBySKUs for the SKUs, at most INVENTORY_CHUNK_SIZE per request.
	 *
	 * @param string[] $aSkus
	 * @return array the DATA rows of all requests
	 * @throws Exception when a request failed
	 */
	protected function fetchInventoryBySkus($aSkus) {
		$aRows = array();
		$oConnector = MagnaConnector::gi();
		foreach (array_chunk(array_values($aSkus), self::INVENTORY_CHUNK_SIZE) as $aChunk) {
			$aData = array();
			foreach ($aChunk as $sSku) {
				$aData[] = array('SKU' => (string)$sSku);
			}
			$oConnector->setTimeOutInSeconds(self::INVENTORY_TIMEOUT);
			try {
				$aResponse = $oConnector->submitRequest(array(
					'ACTION'        => 'GetInventoryBySKUs',
					'SUBSYSTEM'     => 'Temu',
					'MARKETPLACEID' => $this->mpID,
					'DATA'          => $aData,
				));
			} catch (Exception $oEx) {
				$oConnector->resetTimeOut();
				throw $oEx;
			} catch (Throwable $oEx) {
				$oConnector->resetTimeOut();
				throw $oEx;
			}
			$oConnector->resetTimeOut();
			if (!is_array($aResponse) || (isset($aResponse['DATA']) && !is_array($aResponse['DATA']))) {
				throw new Exception('GetInventoryBySKUs gave an invalid reply');
			}
			// a reply without DATA: none of the SKUs is known
			if (isset($aResponse['DATA'])) {
				foreach ($aResponse['DATA'] as $aRow) {
					$aRows[] = $aRow;
				}
			}
		}
		return $aRows;
	}

	/**
	 * Text of an unresolved reason: the runtime text when it is defined, else English.
	 *
	 * @param string $sCode    suffix of ML_TEMU_PRICEALIGN_REASON_*
	 * @param string $sArg     value for %s
	 * @param string $sDefault English text with %s
	 * @param string $sDetail  error message appended in brackets
	 * @return string
	 */
	protected function reasonText($sCode, $sArg, $sDefault, $sDetail = '') {
		$sConstant = 'ML_TEMU_PRICEALIGN_REASON_'.$sCode;
		$sText = defined($sConstant) ? constant($sConstant) : $sDefault;
		if (strpos($sText, '%s') !== false) {
			$sText = sprintf($sText, $sArg);
		}
		if ((string)$sDetail !== '') {
			$sText .= ' ('.$sDetail.')';
		}
		return $sText;
	}

	/**
	 * @return array a build state
	 */
	protected function newState() {
		return array('reasons' => array(), 'notices' => array(), 'log' => array(), 'category' => '');
	}

	/**
	 * @param int    $pID
	 * @param string $sKey key of a build state
	 * @return mixed the value of the last build of the master
	 */
	protected function getState($pID, $sKey) {
		$pID = (int)$pID;
		$aState = isset($this->aState[$pID]) ? $this->aState[$pID] : $this->newState();
		return $aState[$sKey];
	}

	/**
	 * @param int    $pID
	 * @param string $sReason
	 */
	protected function markUnresolved($pID, $sReason) {
		$this->aState[(int)$pID]['reasons'][] = $sReason;
		$this->log($pID, 'price alignment of product '.(int)$pID.' unresolved: '.$sReason);
	}

	/**
	 * @param int    $pID
	 * @param string $sNotice
	 */
	protected function addNotice($pID, $sNotice) {
		$this->aState[(int)$pID]['notices'][] = $sNotice;
		$this->log($pID, 'price alignment of product '.(int)$pID.': '.$sNotice);
	}

	/**
	 * Keeps a log line with the last build of the master (see getLogLines()).
	 *
	 * @param int    $pID 0 for lines that belong to no master
	 * @param string $sMessage
	 */
	protected function log($pID, $sMessage) {
		$pID = (int)$pID;
		if ($pID > 0) {
			$this->aState[$pID]['log'][] = $sMessage;
		}
	}

	/**
	 * @param float $fPrice
	 * @return string the price with two decimals
	 */
	protected function formatPrice($fPrice) {
		return number_format((float)$fPrice, 2, '.', '');
	}
}
