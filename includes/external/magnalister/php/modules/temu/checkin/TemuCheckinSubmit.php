<?php
defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

require_once(DIR_MAGNALISTER_MODULES.'magnacompatible/checkin/MagnaCompatibleCheckinSubmit.php');

class TemuCheckinSubmit extends MagnaCompatibleCheckinSubmit {

	protected $ignoreErrors = true;
	protected $aRegionalUnits = array();

	/** @var TemuVariantPriceAlignment|null colour price of clothing variants, one per request */
	protected $oPriceAlignment = null;

	public function __construct($settings = array()) {
		parent::__construct($settings);
		global $_MagnaSession;
		$this->aRegionalUnits = TemuMarketplace::getRegionalUnits($_MagnaSession['mpID']);
	}

	public function init($mode, $items = -1) {
		parent::init($mode, $items);
		// "Upload compliance only" (TemuSummaryView): the later batches come without the POST,
		// so the choice lives in the submit session, reset on every start.
		$this->submitSession['complianceOnly'] = ($mode === 'ADD') && !empty($_POST['temu_compliance_only']);
		$this->submitSession['temuNotices'] = array();
		$this->submitSession['temuPriceNotices'] = false;
	}

	/**
	 * @return bool true while "Upload compliance only" runs
	 */
	protected function isComplianceOnly() {
		return !empty($this->submitSession['complianceOnly']);
	}

	/**
	 * "Upload compliance only" sends one product per request: the service sends each product's
	 * compliance data and files to Temu while the plugin waits, within a time limit made for one
	 * product. A larger batch would run past it and fail as a whole.
	 */
	public function submit($abort = false) {
		if ($this->isComplianceOnly()) {
			$this->settings['itemsPerBatch'] = 1;
		}
		return parent::submit($abort);
	}

	/**
	 * "Upload compliance only" sends the same items with the UploadCompliance action: the service
	 * sends only their compliance data to Temu, no price, stock, content or sale status.
	 */
	protected function generateRequestHeader() {
		if ($this->isComplianceOnly()) {
			return TemuHelper::withComplianceFlag(array('ACTION' => 'UploadCompliance'));
		}
		return TemuHelper::withComplianceFlag(parent::generateRequestHeader());
	}

	/**
	 * Upload: errors go to the Error Log, the warnings (missing compliance) are shown at the end.
	 * "Upload compliance only": per-product results.
	 */
	protected function processSubmitResult($result) {
		if ($this->isComplianceOnly()) {
			$this->processComplianceResults($result);
			return;
		}
		foreach (TemuHelper::processCheckinErrors($result, $this->mpID) as $aWarning) {
			$this->addNotice($aWarning['message']);
		}
	}

	/**
	 * Skipped and failed products go to the Error Log and are not counted as submitted; queued
	 * ones are shown at the end; sent ones need no message.
	 *
	 * @param array $result UploadCompliance reply
	 */
	protected function processComplianceResults($result) {
		$aRead = TemuHelper::readComplianceResults(isset($result['DATA']['Results']) ? $result['DATA']['Results'] : array());
		foreach ($aRead['failed'] as $sSku => $sMessage) {
			MagnaDB::gi()->insert(TABLE_MAGNA_COMPAT_ERRORLOG, array(
				'mpID'           => $this->mpID,
				'origin'         => 'UploadCompliance',
				'errormessage'   => $sMessage,
				'dateadded'      => gmdate('Y-m-d H:i:s'),
				'additionaldata' => serialize(array('SKU' => (string)$sSku)),
			));
		}
		if (!empty($aRead['failed'])) {
			foreach ($this->selection as $pID => $aData) {
				foreach (TemuHelper::masterSkusOfSubmit(isset($aData['submit']) ? $aData['submit'] : null) as $sSku) {
					if (isset($aRead['failed'][$sSku])) {
						$this->badItems[] = $pID;
						unset($this->selection[$pID]);
						break;
					}
				}
			}
		}
		foreach ($aRead['queued'] as $sMessage) {
			$this->addNotice($sMessage);
		}
	}

	/**
	 * @param string $sMessage Shown once in the dialog at the end of the upload
	 */
	protected function addNotice($sMessage) {
		if (!isset($this->submitSession['temuNotices']) || !is_array($this->submitSession['temuNotices'])) {
			$this->submitSession['temuNotices'] = array();
		}
		if (($sMessage !== '') && !in_array($sMessage, $this->submitSession['temuNotices'], true)) {
			$this->submitSession['temuNotices'][] = $sMessage;
		}
	}

	protected function getFinalDialogs() {
		$aDialogs = parent::getFinalDialogs();
		if (!empty($this->submitSession['temuNotices'])) {
			$sList = '';
			foreach ($this->submitSession['temuNotices'] as $sNotice) {
				$sList .= '<li>'.htmlspecialchars($sNotice, ENT_QUOTES, 'UTF-8').'</li>';
			}
			$aDialogs[] = array(
				// the dialog also lists colour price notes: a neutral headline then
				'headline' => empty($this->submitSession['temuPriceNotices'])
					? ML_TEMU_CHECKIN_NOTICES_HEADLINE
					: ML_TEMU_PRICEALIGN_NOTICES_HEADLINE,
				'message'  => '<ul>'.$sList.'</ul>',
			);
		}
		return $aDialogs;
	}

	public function renderBasicHTMLStructure() {
		$html = parent::renderBasicHTMLStructure();
		if ($this->isComplianceOnly()) {
			$html = str_replace(
				'<span id="headline">'.ML_HEADLINE_SUBMIT_PRODUCTS.'</span>',
				'<span id="headline">'.ML_TEMU_COMPLIANCE_UPLOAD_HEADLINE.'</span>',
				$html
			);
		}
		return $html;
	}

	protected function setUpMLProduct() {
		parent::setUpMLProduct();
		MLProduct::gi()->setPriceConfig(TemuHelper::loadPriceSettings($this->mpID));
		MLProduct::gi()->setQuantityConfig(TemuHelper::loadQuantitySettings($this->mpID));
		// FEAT-014: load variants so the checkin can emit one payload item per variant.
		// Simple products return no Variations (unaffected); products without variation-dim
		// matching fall back to a single item inside TemuHelper::buildSubmitItems().
		MLProduct::gi()->useMultiDimensionalVariations(true);
		MLProduct::gi()->setOptions(array(
			'includeVariations'          => true,
			'sameVariationsToAttributes' => false,
			'purgeVariations'            => true,
			// Gambio properties store variations in products_properties_combis. Without this flag
			// MLProduct takes the multi-dim path (fetchMultiVariations), finds nothing for a
			// properties-based product, and the upload collapses to a single master item (all
			// variants missing). Mirror OttoCheckinSubmit::setUpMLProduct().
			'useGambioProperties'        => (getDBConfigValue('general.options', '0', 'old') == 'gambioProperties'),
		));
	}

	protected function appendAdditionalData($pID, $product, &$data) {
		global $_MagnaSession;
		$mpID = $_MagnaSession['mpID'];

		$aPrepare = MagnaDB::gi()->fetchRow("
			SELECT * FROM ".TABLE_MAGNA_TEMU_PREPARE."
			 WHERE mpID = '".$mpID."' AND products_id = '".(int)$pID."' AND PrepareType = 'Apply'
		");
		if (empty($aPrepare)) {
			return;
		}
		$aBase = array(
			'price'    => isset($data['price']) ? $data['price'] : null,
			'quantity' => isset($data['quantity']) ? $data['quantity'] : null,
			'currency' => isset($data['currency']) ? $data['currency'] : null,
		);

		// Load the MLProduct variants (config already set in setUpMLProduct); build one payload
		// item per variant (or a single item for simple / non-variation-prepared products).
		$aMLProduct = MLProduct::gi()->getProductById((int)$pID);
		$aVariants  = (is_array($aMLProduct) && !empty($aMLProduct['Variations'])) ? $aMLProduct['Variations'] : null;

		$aVariationPictures = (is_array($aMLProduct) && !empty($aMLProduct['VariationPictures'])) ? $aMLProduct['VariationPictures'] : null;

		$aItems = TemuHelper::buildSubmitItems($mpID, $pID, $aPrepare, $aBase, $aVariants, $aVariationPictures);
		$aItems = $this->alignVariantPrices($mpID, $pID, $aMLProduct, $aItems);

		// One item → assoc payload (as before). Many → numeric list; preSubmit() flattens the
		// per-product nesting that CheckinSubmit::sendRequest introduces (DATA[] = $data['submit']).
		$data['submit'] = (count($aItems) === 1) ? $aItems[0] : $aItems;
	}

	/**
	 * Clothing: every size of a colour gets the colour price (setting "price.alignvariants").
	 * Not in "Upload compliance only", which sends no price. When the alignment fails, the
	 * items keep their own prices and the dialog at the end says why.
	 *
	 * @param int        $mpID
	 * @param int        $pID
	 * @param array|bool $aMLProduct the loaded master, names the product in the notices
	 * @param array      $aItems     payload items of the master
	 * @return array the items
	 */
	protected function alignVariantPrices($mpID, $pID, $aMLProduct, $aItems) {
		if ($this->isComplianceOnly()) {
			return $aItems;
		}
		try {
			$oAlignment = $this->getPriceAlignment($mpID);
			$aResult = $oAlignment->alignUploadItems($pID, $aItems, TemuVariantPriceAlignment::productLabel($pID, $aMLProduct));
		} catch (Exception $oEx) {
			return $aItems;
		} catch (Throwable $oEx) {
			return $aItems;
		}
		foreach ($aResult['notices'] as $sNotice) {
			$this->submitSession['temuPriceNotices'] = true;
			$this->addNotice($sNotice);
		}
		return $aResult['items'];
	}

	/**
	 * @param int $mpID
	 * @return TemuVariantPriceAlignment one per request, so its caches serve the whole batch
	 */
	protected function getPriceAlignment($mpID) {
		if ($this->oPriceAlignment === null) {
			require_once(DIR_MAGNALISTER_MODULES.'temu/classes/TemuVariantPriceAlignment.php');
			$this->oPriceAlignment = new TemuVariantPriceAlignment($mpID);
		}
		return $this->oPriceAlignment;
	}

	/**
	 * FEAT-014: CheckinSubmit::sendRequest() pushes each product's $data['submit'] into
	 * DATA[]. For variant products $data['submit'] is a LIST of items, so DATA ends up
	 * with a nested level. Flatten so DATA is a flat array of item payloads (works for
	 * any mix of simple items and per-variant lists across selected products).
	 */
	protected function preSubmit(&$request) {
		parent::preSubmit($request);
		if (empty($request['DATA']) || !is_array($request['DATA'])) {
			return;
		}
		$aFlat = array();
		foreach ($request['DATA'] as $mEntry) {
			if (!is_array($mEntry)) {
				continue;
			}
			if (isset($mEntry['SKU'])) {
				$aFlat[] = $mEntry;            // single item
			} else {
				foreach ($mEntry as $mItem) { // nested list of variant items
					if (is_array($mItem)) {
						$aFlat[] = $mItem;
					}
				}
			}
		}
		$request['DATA'] = $aFlat;
	}

	// NOTE: no afterSendRequest() override is needed for the "X of Y items submitted" counter.
	// CheckinSubmit::sendRequest() raises it by count($this->selection) — i.e. per PRODUCT, not
	// per payload item — so emitting N variant items for one product cannot inflate it.

	protected function generateRedirectURL($state) {
		return toURL(array(
			'mp'   => $this->realUrl['mp'],
			'mode' => ($state == 'fail') ? 'errorlog' : 'listings',
		), true);
	}

	protected function postSubmit() {
		parent::postSubmit();
		if ($this->isComplianceOnly()) {
			return; // nothing was uploaded, only the compliance data of products already on Temu
		}
		foreach ($this->selection as $pID => $data) {
			MagnaDB::gi()->update(TABLE_MAGNA_TEMU_PREPARE, array(
				'Transferred' => 1,
			), array(
				'mpID' => $this->mpID,
				'products_id' => (int)$pID,
				'PrepareType' => 'Apply',
			));
		}
	}
}
