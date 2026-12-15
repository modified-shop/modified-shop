<?php
defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

require_once(DIR_MAGNALISTER_MODULES.'magnacompatible/checkin/MagnaCompatibleSummaryView.php');
require_once(DIR_MAGNALISTER_MODULES.'temu/TemuHelper.php');

class TemuSummaryView extends MagnaCompatibleSummaryView {

	public function __construct($settings = array()) {
		parent::__construct($settings);
	}

	/**
	 * Override to skip GetInventoryBySKUs API call.
	 * Temu does not support this API action (same as V3 which disables MarketplaceSyncFilter).
	 * All product data comes from local database tables.
	 */
	protected function additionalInitialisation() {
		// Intentionally empty — do not call parent::additionalInitialisation()
		// which calls GetInventoryBySKUs and causes a fatal MagnaException for Temu.
	}

	protected function getAdditionalHeadlines() {
		return str_replace(
			array(ML_MAGNACOMPAT_LABEL_MP_PRICE_SHORT, ML_LABEL_BRUTTO),
			array(ML_TEMU_PRICE_FOR_TEMU, ML_LABEL_NETTO),
			parent::getAdditionalHeadlines());
	}

	protected function extendProductAttributes($pID, &$data) {
		global $_MagnaSession;
		// Temu requires the NET price. The base computes $data['price'] GROSS
		// (addTaxByPID) and reads the markup from temu.price.factor instead of
		// temu.price.addvalue. This price is serialized into the selection and later
		// wins over the prepare row in TemuHelper::buildSubmitData() ($aBase['price']),
		// so it must be NET here — the submit-side price config never touches it.
		if (!isset($data['price']) || ($data['price'] === null)) {
			$data['price'] = $this->simplePrice->setFinalPriceFromDB(
				$pID, $_MagnaSession['mpID'], TemuHelper::loadPriceSettings($_MagnaSession['mpID'])
			)->getPrice();
		}
		parent::extendProductAttributes($pID, $data);
		// maxquantity cap ONLY — mirror OttoSummaryView. The base already applies
		// temu.quantity.type/value + price config; do NOT re-apply via getQuantityForTemu.
		$iMaxQuantity = getDBConfigValue('temu.maxquantity', $_MagnaSession['mpID'], 0);
		if (($iMaxQuantity > 0) && ($iMaxQuantity < $data['quantity'])) {
			$data['quantity'] = $iMaxQuantity;
		}
	}

	/**
	 * Adds the gray "Upload compliance only" button on the row of the upload button, left of it.
	 * It submits the summary form like the upload button, with temu_compliance_only = 1, so the
	 * upload sends only the compliance data (TemuCheckinSubmit). The other rows of the button
	 * table get an empty cell to stay aligned.
	 *
	 * @param string $html The upload actions (button table, dialogs, script)
	 */
	public function setAdditionalActions($html) {
		$sButton = '<input type="button" class="fullWidth ml-button smallmargin" value="'.ML_TEMU_BUTTON_UPLOAD_COMPLIANCE_ONLY.'" id="temu_checkin_compliance_only"/>'
			.'<input type="hidden" name="temu_compliance_only" id="temuComplianceOnly" value="0" autocomplete="off"/>';
		$sNeedle = '<td class="textleft">';
		$iPos = strpos($html, $sNeedle);
		if ($iPos === false) {
			$html .= $sButton;
		}
		$blFirstRow = true;
		while ($iPos !== false) {
			$sCell = $blFirstRow ? $sNeedle.$sButton.'</td>' : '<td></td>';
			$html = substr($html, 0, $iPos).$sCell.substr($html, $iPos);
			$iPos = strpos($html, $sNeedle, $iPos + strlen($sCell) + strlen($sNeedle));
			$blFirstRow = false;
		}
		ob_start();
?>
<script type="text/javascript">/*<![CDATA[*/
$(document).ready(function() {
	$('#temu_checkin_compliance_only').click(function() {
		// Posted under the upload button's name, so the upload starts as usual.
		$('#temuComplianceOnly').val('1');
		execSubmit(document.getElementById('checkin_add'));
	});
});
/*]]>*/</script>
<?php
		$html .= ob_get_contents();
		ob_end_clean();
		parent::setAdditionalActions($html);
	}

	/**
	 * Adds a note under the actions that explains both upload buttons.
	 *
	 * @return string
	 */
	public function renderSelection() {
		$html = parent::renderSelection();
		if (isset($this->settings['mode']) && ($this->settings['mode'] == 'administrate')) {
			return $html;
		}
		$sNote = '
			<div class="ml-temu-checkin-note">
				<p><strong>'.ML_BUTTON_LABEL_CHECKIN_ADD.':</strong> '.ML_TEMU_CHECKIN_NOTE_ADD.'</p>
				<p><strong>'.ML_TEMU_BUTTON_UPLOAD_COMPLIANCE_ONLY.':</strong> '.ML_TEMU_UPLOAD_COMPLIANCE_ONLY_INFO.'</p>
			</div>
			<style>
				.ml-temu-checkin-note { margin-top: 8px; font-size: 12px; line-height: 18px; color: #555555; }
				.ml-temu-checkin-note p { margin: 0 0 6px 0; }
				.ml-temu-checkin-note p:last-child { margin-bottom: 0; }
			</style>';
		// In the info row under the actions; after the form when that row is not found.
		$iPos = strpos($html, '<span id="amountSelectedProducts">');
		$iEnd = ($iPos === false) ? false : strpos($html, '</td>', $iPos);
		if ($iEnd === false) {
			return $html.$sNote;
		}
		return substr($html, 0, $iEnd).$sNote.substr($html, $iEnd);
	}
}
