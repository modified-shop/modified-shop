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

/**
 * Pure, stateless helper for Temu's "same colour = same price" rule for clothing
 * variants. Given per-variant prices grouped by a colour key, it sets every
 * variant of a colour to the highest or lowest valid price of that colour.
 * Prices already listed on Temu ("fixed") decide the target of their colour.
 * No shop, DB or API access - testable on its own. PHP 5.2 style.
 */
class TemuPriceAlignment {

	const MODE_DISABLED = 'disabled';
	const MODE_HIGHEST  = 'highest';
	const MODE_LOWEST   = 'lowest';

	/** Temu's parent spec id of the colour attribute. */
	const COLOUR_PARENT_SPEC_ID = 1001;

	/**
	 * @param array  $aVariants index => array('key' => string, 'price' => mixed, 'fixed' => bool (optional))
	 *                          A variant without a key (null or '') keeps its price.
	 * @param string $sMode     one of MODE_DISABLED|MODE_HIGHEST|MODE_LOWEST
	 * @return array            index => array('price' => mixed, 'wasOverridden' => bool)
	 */
	public static function align($aVariants, $sMode) {
		$aResult = array();
		if (!is_array($aVariants)) {
			return $aResult;
		}

		if ($sMode !== self::MODE_HIGHEST && $sMode !== self::MODE_LOWEST) {
			foreach ($aVariants as $iIndex => $aVariant) {
				$aResult[$iIndex] = array('price' => self::priceOf($aVariant), 'wasOverridden' => false);
			}
			return $aResult;
		}

		// Per colour: min or max over the valid (numeric, > 0) prices. A colour
		// with at least one valid fixed price takes its target from those only.
		$aAllTarget   = array();
		$aFixedTarget = array();
		foreach ($aVariants as $aVariant) {
			$sKey   = self::keyOf($aVariant);
			$mPrice = self::priceOf($aVariant);
			if ($sKey === '' || !self::isValidPrice($mPrice)) {
				continue;
			}
			$fPrice = (float)$mPrice;
			self::merge($aAllTarget, $sKey, $fPrice, $sMode);
			if (is_array($aVariant) && !empty($aVariant['fixed'])) {
				self::merge($aFixedTarget, $sKey, $fPrice, $sMode);
			}
		}

		foreach ($aVariants as $iIndex => $aVariant) {
			$sKey   = self::keyOf($aVariant);
			$mPrice = self::priceOf($aVariant);
			if ($sKey === '' || !self::isValidPrice($mPrice)) {
				$aResult[$iIndex] = array('price' => $mPrice, 'wasOverridden' => false);
				continue;
			}
			$fTarget      = array_key_exists($sKey, $aFixedTarget) ? $aFixedTarget[$sKey] : $aAllTarget[$sKey];
			$blOverridden = abs((float)$mPrice - $fTarget) > 0.00001;
			$aResult[$iIndex] = array('price' => $blOverridden ? $fTarget : $mPrice, 'wasOverridden' => $blOverridden);
		}

		return $aResult;
	}

	/**
	 * Colour key of a variant from its Temu SpecDetails: 'id:<specId>', else
	 * 'name:<lower-cased trimmed specName>'; null when it has no colour.
	 *
	 * @param array $aSpecDetails list of array('parentSpecId' => .., 'specId' => .., 'specName' => ..)
	 * @return string|null
	 */
	public static function colourKey($aSpecDetails) {
		if (!is_array($aSpecDetails)) {
			return null;
		}
		foreach ($aSpecDetails as $aSpec) {
			if (!is_array($aSpec) || !isset($aSpec['parentSpecId']) || !is_numeric($aSpec['parentSpecId'])
				|| (int)$aSpec['parentSpecId'] !== self::COLOUR_PARENT_SPEC_ID
			) {
				continue;
			}
			if (isset($aSpec['specId']) && $aSpec['specId'] !== '') {
				return 'id:'.$aSpec['specId'];
			}
			$sName = isset($aSpec['specName']) ? self::lower(trim((string)$aSpec['specName'])) : '';
			return $sName === '' ? null : 'name:'.$sName;
		}
		return null;
	}

	/**
	 * @param mixed $mValue stored setting value
	 * @return string MODE_HIGHEST or MODE_LOWEST for exactly those values, else MODE_DISABLED
	 */
	public static function normaliseMode($mValue) {
		if ($mValue === self::MODE_HIGHEST || $mValue === self::MODE_LOWEST) {
			return $mValue;
		}
		return self::MODE_DISABLED;
	}

	/**
	 * Lower-cases UTF-8 text; plain strtolower() when mbstring is missing.
	 *
	 * @param string $sValue
	 * @return string
	 */
	public static function lower($sValue) {
		if (function_exists('mb_strtolower')) {
			return mb_strtolower($sValue, 'UTF-8');
		}
		return strtolower($sValue);
	}

	protected static function keyOf($aVariant) {
		if (!is_array($aVariant) || !isset($aVariant['key'])) {
			return '';
		}
		return (string)$aVariant['key'];
	}

	protected static function priceOf($aVariant) {
		return (is_array($aVariant) && isset($aVariant['price'])) ? $aVariant['price'] : null;
	}

	protected static function isValidPrice($mPrice) {
		return is_numeric($mPrice) && (float)$mPrice > 0;
	}

	protected static function merge(&$aTarget, $sKey, $fPrice, $sMode) {
		if (!array_key_exists($sKey, $aTarget)) {
			$aTarget[$sKey] = $fPrice;
		} elseif ($sMode === self::MODE_HIGHEST) {
			$aTarget[$sKey] = max($aTarget[$sKey], $fPrice);
		} else {
			$aTarget[$sKey] = min($aTarget[$sKey], $fPrice);
		}
	}
}
