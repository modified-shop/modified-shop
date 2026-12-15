<?php
defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

// Test stub — the variation-spec tests do not exercise it at all.
class SimplePrice {

	/**
	 * TemuHelper::loadPriceSettings() wraps this and hands the result to
	 * MLProduct::setPriceConfig(), which is itself a fixture in the tests that reach this
	 * far, so an empty config is enough.
	 *
	 * @param int $mpId
	 * @return array
	 */
	public static function loadPriceSettings($mpId) {
		return array();
	}
}
