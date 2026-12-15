<?php
defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

/**
 * Test stub for the generic configuration page (MagnaCompatibleConfigure).
 *
 * Keeps only the list of form files, the same list as the real class, so TemuConfigure can be
 * loaded standalone and its getFormFiles() checked.
 */
class MagnaCompatibleConfigure {
	public function __construct() {}

	protected function getFormFiles() {
		return array (
			'login', 'prepare', 'checkin',
			'price', 'inventorysync', 'orders',
			'setImagePath'
		);
	}
}
