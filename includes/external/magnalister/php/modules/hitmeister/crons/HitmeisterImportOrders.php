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
 * $Id$
 *
 * (c) 2010 - 2011 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

require_once(DIR_MAGNALISTER_MODULES.'magnacompatible/crons/MagnaCompatibleImportOrders.php');

class HitmeisterImportOrders extends MagnaCompatibleImportOrders {
	
    /** @var bool true if magnalister added 'blacklisted-' to the customer's address of the current order */
    protected $blBlacklistPrefixAdded = false;

    public function __construct($mpID, $marketplace) {
        parent::__construct($mpID, $marketplace);
        if (getDBConfigValue('general.options', '0', 'old') != 'gambioProperties') {
            $this->multivariationsEnabled = true;
        } else {
            $this->gambioPropertiesEnabled = true;
        }
    }

    /**
     * Return all config keys.
     *
     * @return array
     */
	protected function getConfigKeys() {
		$keys = parent::getConfigKeys();
		$keys['OrderStatusOpen'] = array (
			'key' => 'orderstatus.open',
			'default' => '2',
		);
		$keys['FbkStatus'] = array(
			'key' => 'orderstatus.fbk',
			'default' => '3',
		);

		return $keys;
	}

    /**
     * Return the new order status depending on the fulfillment type.
     *
     * @return string
     */
	protected function getOrdersStatus() {
		if (is_array($this->o['magnaOrders']) &&
			array_key_exists('FulfillmentType', $this->o['magnaOrders']) &&
			'fulfilled_by_kaufland' == $this->o['magnaOrders']['FulfillmentType']
		) {
			return $this->config['FbkStatus'];
		}

		return $this->config['OrderStatusOpen'];
	}

    /**
     * Determines if the stock needs to be reduced due to settings.
     *
     * Either relative stock synchronization without fbk orders, or including them, otherwise not.
     *
     * @return bool
     */
    protected function hasReduceStock() {
        return
            ('rel' == $this->config['StockSync.FromMarketplace'] &&
                (!is_array($this->o['magnaOrders']) ||
                    !array_key_exists('FulfillmentType', $this->o['magnaOrders']) ||
                    'fulfilled_by_kaufland' != $this->o['magnaOrders']['FulfillmentType']))
            || 'fbk' == $this->config['StockSync.FromMarketplace'];
    }

    /**
     * Is "Blacklist Kaufland customer e-mail address" switched on in the order import config?
     *
     * @return bool
     */
    protected function isMailAddressBlacklistEnabled() {
        return (bool)getDBConfigValue(array($this->marketplace.'.mailaddress.blacklist', 'val'), $this->mpID, false);
    }

    /**
     * Should the customer's e-mail address of the current order get the 'blacklisted-' prefix?
     *
     * @param string $sEmail
     * @return bool
     */
    protected function needsBlacklistPrefix($sEmail) {
        return $this->isMailAddressBlacklistEnabled()
            && !empty($sEmail)
            && strpos($sEmail, 'blacklisted-') !== 0;
    }

    /**
     * With the blacklist on, a buyer's account was created as 'blacklisted-<address>'.
     * Use that account again for the buyer's next orders instead of creating a new one.
     */
    protected function processCustomer() {
        $this->blBlacklistPrefixAdded = false;
        $sEmail = $this->o['customer']['customers_email_address'];
        if ($this->needsBlacklistPrefix($sEmail) && is_array($this->getCustomer('blacklisted-'.$sEmail))) {
            if ($this->verbose) echo __FUNCTION__.": existing account blacklisted-".$sEmail." is used\n";
            $this->o['customer']['customers_email_address'] = 'blacklisted-'.$sEmail;
            $this->blBlacklistPrefixAdded = true;
        }
        parent::processCustomer();
    }

    /**
     * Add 'blacklisted-' to the e-mail address of the new customer account if configured so,
     * so that e-mails sent by the shop do not reach the Kaufland buyer.
     *
     * @return mixed
     */
    protected function insertCustomer() {
        if ($this->needsBlacklistPrefix($this->o['customer']['customers_email_address'])) {
            if ($this->verbose) echo __FUNCTION__.": ".$this->marketplace.".mailaddress.blacklist == true\n";
            $this->o['customer']['customers_email_address'] = 'blacklisted-'.$this->o['customer']['customers_email_address'];
            $this->blBlacklistPrefixAdded = true;
        }

        return parent::insertCustomer();
    }

    /**
     * The promotion mail is opt-in (mail.send), so it goes to the real address: without the
     * 'blacklisted-' prefix if magnalister added it. An address that came from Kaufland like that stays as it is.
     */
    protected function sendPromoMail() {
        if (($this->config['MailSend'] != 'true') || (get_class($this->db) == 'MagnaTestDB')) {
            return;
        }
        $sEmail = $this->o['customer']['customers_email_address'];
        if ($this->blBlacklistPrefixAdded) {
            $sEmail = substr($sEmail, strlen('blacklisted-'));
        }
        sendSaleConfirmationMail($this->mpID, $sEmail, $this->generatePromoMailContent());
    }

    /**
     * Add 'blacklisted-' to the order's e-mail address if configured so.
     * The shop's order status mails (e.g. "shipped") are sent to this address.
     */
    protected function doBeforeInsertOrder() {
        if ($this->needsBlacklistPrefix($this->o['order']['customers_email_address'])) {
            if ($this->verbose) echo __FUNCTION__.": ".$this->marketplace.".mailaddress.blacklist == true\n";
            $this->o['order']['customers_email_address'] = 'blacklisted-'.$this->o['order']['customers_email_address'];
        }
    }

    protected function additionalProductsIdentification() {
		$ean = $this->p['products_ean'];
		unset($this->p['products_ean']);
		if ($this->p['products_id'] == 0) {
			$pim = MagnaDB::gi()->fetchRow('
				SELECT products_id, products_model FROM '.TABLE_PRODUCTS.'
				 WHERE products_ean = "'.$ean.'"
			');
			if (false !== $pim) {
				$this->p['products_id'] = $pim['products_id'];
				$this->p['products_model'] = $pim['products_model'];
			}
		}
		if ((!isset($this->p['products_name']) || empty($this->p['products_name'])) && ($this->p['products_id'] != 0)) {
			$this->p['products_name'] = MagnaDB::gi()->fetchOne('
				SELECT pd.products_name
				  FROM '.TABLE_PRODUCTS_DESCRIPTION.'pd, '.TABLE_LANGUAGES.' l
				 WHERE pd.products_id = "'.$this->p['products_id'].'"
					   AND pd.language_id = l.languages_id
					   AND l.code = "'.strtolower($this->o['orderInfo']['BuyerCountryISO']).'"
			');
			if ($this->p['products_name'] == false) {
                # Fallback for default language
                if (defined('ML_GAMBIO_41_NEW_CONFIG_TABLE')) {
                    $languageId = MagnaDB::gi()->fetchOne("
                        SELECT `languages_id`
                          FROM ".TABLE_LANGUAGES." l, ".TABLE_CONFIGURATION." c
                         WHERE     l.`code` = c.`value`
                               AND c.`key` = 'configuration/DEFAULT_LANGUAGE'
                    ");
                } else {
                    $languageId = MagnaDB::gi()->fetchOne("
                        SELECT `languages_id`
                          FROM ".TABLE_LANGUAGES." l, ".TABLE_CONFIGURATION." c 
                        WHERE l.`code` = c.`configuration_value` 
                        AND c.`configuration_key` = 'DEFAULT_LANGUAGE'
                    ");
                }
				$this->p['products_name'] = MagnaDB::gi()->fetchOne('
					SELECT products_name
					  FROM '.TABLE_PRODUCTS_DESCRIPTION.'
					 WHERE pd.products_id = "'.$this->p['products_id'].'"
						   AND language_id = '.$languageId
				);
			}
		}
		if (empty($this->p['products_name'])) {
			$this->p['products_name'] = $ean;
		}
	}
	
}
