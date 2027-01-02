<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
 	 based on:
	  (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
	  (c) 2002-2003 osCommerce - www.oscommerce.com
	  (c) 2001-2003 TheMedia, Dipl.-Ing Thomas Plänkers - http://www.themedia.at & http://www.oscommerce.at
	  (c) 2003 XT-Commerce - community made shopping http://www.xt-commerce.com
    (c) 2013 Gambio GmbH - http://www.gambio.de
  
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

require_once (DIR_FS_EXTERNAL.'payone/php/Payone/Bootstrap.php');

class PayoneModified {
	const EMPTY_ARRAY_VALUE = '__PAYONE_EMPTY_ARRAY__';
	const TRANSACTION_STATUS_ERROR_NONE = '';
	const TRANSACTION_STATUS_ERROR_PERSISTENCE = 'persistence';
	// a new attempt waits this long for the TxStatus of an unanswered request
	const UNANSWERED_CHECKOUT_MINUTES = 10;
	const CHECKOUT_APPROVED_STATUS = array('APPROVED', 'APPOINTED', 'CAPTURE', 'PAID');

	protected static $transaction_status_support_ready = false;
	protected $transaction_status_error = self::TRANSACTION_STATUS_ERROR_NONE;

	protected $_client_api_url;
	protected $_frontend_url;
	protected $_server_api_url;
  
  public $integrator_version = '1.30';
  public $api_version = '3.10';
  public $logging = false;
  
  var $amount;
  var $order;
  var $invtrans;
  
	public function __construct() {
		$this->_client_api_url = 'https://secure.pay1.de/client-api/';
		$this->_frontend_url = 'https://secure.pay1.de/frontend/';
		$this->_server_api_url = 'https://api.pay1.de/post-gateway/';

		$bootstrap = new Payone_Bootstrap();
		$bootstrap->init();
		
		$global_config = $this->getConfig('global');
		$this->logging = ((isset($global_config['logging']) && $global_config['logging'] == 'true') ? true : false);
	}

	public function log($message) {
	  if ($this->logging === true) {
      error_log(date('d/m/Y H:i:s').' | '.$message."\n", 3, DIR_FS_LOG.'mod_payone_'.date('Y-m-d').'.log');
    }
	}

	public function getPayoneConfig() {
		$payone_config = new Payone_Config();
		
		$payone_config->setValue('api/default/protocol/loggers/Payone_Protocol_Logger_ModifiedLog/mode', 'api');
		
		$payone_config->setValue('transaction_status/default/protocol/loggers/Payone_Protocol_Logger_ModifiedLog/mode', 'transactions');

		return $payone_config;
	}

  public function checkConfig() {
    $check_query = xtc_db_query("SHOW TABLES LIKE 'payone_config'");
    if (xtc_db_num_rows($check_query) > 0) {
      return true;
    }
    
    return false;
  }
  
  public function installConfig() {
    if ($this->checkConfig() === false) {
      include(DIR_FS_EXTERNAL.'payone/install/payone_install.php');
    }
		return $this->installTransactionStatusSupport();
  }
  
	public function getStatusNames() {
		$names = array(
		  'approved', 
      'appointed', 
      'capture', 
      'paid', 
      'failed',
      'underpaid', 
      'cancelation', 
      'refund', 
      'debit', 
      'transfer', 
      'reminder', 
      'vauthorization', 
      'vsettlement', 
      'invoice',
    );
		
		return $names;
	}

	public function getPaymentTypes() {
	  $payment_types = array(
		  'creditcard' => array(
		    'visa', 
        'mastercard', 
        'amex', 
        'cartebleue', 
        'dinersclub', 
        'discover', 
        'jcb', 
        'maestro',
      ),
      'onlinetransfer' => array(
        'sofortueberweisung', 
        'giropay', 
        'eps', 
        'pfefinance', 
        'pfcard', 
        'ideal',
      ),
      'ewallet' => array(
        'paypal',
        'paydirekt',
      ),
      'accountbased' => array(
        'lastschrift', 
        'invoice', 
        'prepay', 
        'cod',
        'payolution_debit',
        'payolution_invoice',
      ),
      'installment' => array(
        'billsafe', 
        'commerzfinanz',
        'klarna',
        'payolution_financing',
        'payolution_monthly',
      ),
		);
		
		return $payment_types;
	}

	public function getBankGroups() {
	  $bankgroups_array = array();
	  
	  $bankgroups_query = xtc_db_query("SELECT * FROM `payone_bankgroups` ORDER BY bank_name");
	  while ($bankgroups = xtc_db_fetch_array($bankgroups_query)) {
	    $bankgroups_array[$bankgroups['identifier']][$bankgroups['bank_code']] = $bankgroups['bank_name'];
	  }

		return $bankgroups_array;
	}

  public function getSepaCountries() {
    $sepa_countries_array = array();
    
    $sepa_countries_query = xtc_db_query("SELECT * FROM `payone_sepa_countries` ORDER BY countries_name");
    while ($sepa_countries = xtc_db_fetch_array($sepa_countries_query)) {
      $sepa_countries_array[] = $sepa_countries;
    }
    
    return $sepa_countries_array;
  }

	protected function _getDefaultConfig() {
		$config = array(
			'orders_status' => array(
				'tmp' => '1',
			),
			'orders_status_redirect' => array(
				'url' => array(
					'tmp' => '',
				),
				'timeout' => array(
					'tmp' => '30',
				),
			),

			'global' => array(
				'merchant_id' => 'no_id',
				'portal_id' => 'no_id',
				'subaccount_id' => 'no_id',
				'key' => 'no_key',
				'operating_mode' => 'test',
				'authorization_method' => 'auth',
				'send_cart' => 'false',
			),

			'address_check' => array(
				'active' => 'false',
				'operating_mode' => 'test', // test | live
				'billing_address' => 'none', // none | basic | person
				'delivery_address' => 'none', // none | basic | person
				'automatic_correction' => 'no', // no | yes | user
				'error_mode' => 'abort', // abort | reenter | check | continue
				'min_cart_value' => '0',
				'max_cart_value' => '10000',
				'validity' => '3',
				'pstatus' => array(
					'nopcheck' => 'green',
					'fullnameknown' => 'green',
					'lastnameknown' => 'green',
					'nameunknown' => 'green',
					'nameaddrambiguity' => 'green',
					'undeliverable' => 'green',
					'dead' => 'green',
					'postalerror' => 'green',
				),
			),

			'credit_risk' => array(
				'active' => 'false',
				'operating_mode' => 'test',
				'timeofcheck' => 'before',
				'typeofcheck' => 'iscorehard',
				'newclientdefault' => 'green',
				'validity' => '3',
				'min_cart_value' => '100',
				'max_cart_value' => '5000',
				'checkforgenre' => array(),
				'error_mode' => 'continue',
				'notice' => array(
					'active' => 'false',
				),
				'confirmation' => array(
					'active' => 'false',
				),
				'abtest' => array(
					'active' => 'false',
					'value' => '3',
				),
			),
		);

		foreach($this->getStatusNames() as $sname) {
			$config['orders_status'][$sname] = '1';
			$config['orders_status_redirect']['url'][$sname] = '';
			$config['orders_status_redirect']['timeout'][$sname] = '30';
		}

		return $config;
	}

	protected function _getGenreModuleMapping() {
		$mapping = array(
			'creditcard' => 'cc',
			'onlinetransfer' => 'otrans',
			'ewallet' => 'wlt',
			'accountbased' => 'account',
			'installment' => 'installment',
		);
		return $mapping;
	}

	public function _getKlarnaCountries() {
		$KlarnaCountries = array('DE', 'AT', 'NL', 'DK', 'FI', 'NO', 'SE');
    return $KlarnaCountries;
	}

	protected function _getPaymentGenreDefaultConfig($genre) {
		$payment_types = $this->getPaymentTypes();
		$valid_genres = array_keys($payment_types);
		if (!in_array($genre, $valid_genres)) {
			throw new Exception('invalid payment genre '.$genre);
		}
		$default_config = $this->_getDefaultConfig();
		$configuration = array(
			'genre' => $genre,
			'global_override' => 'false',
			'global' => $default_config['global'],
			'name' => ((defined('PAYGENRE_'.strtoupper($genre))) ? constant('PAYGENRE_'.strtoupper($genre)) : $genre).' '.uniqid(),
			'active' => 'false',
			'order' => 0,
			'min_cart_value' => 0,
			'max_cart_value' => 5000,
			'operating_mode' => 'test',
			'countries' => array(),
			'allow_red' => 'false',
			'allow_yellow' => 'false',
			'allow_green' => 'true',
			'genre_specific' => array(),
		);

		foreach($payment_types[$genre] as $pt) {
			$configuration['types'][$pt]['active'] = 'false';
			$configuration['types'][$pt]['name'] = 'paymenttype_'.$pt;
		}

		switch($genre) {
			case 'creditcard':
				$configuration['genre_specific']['check_cav'] = 'false';
				break;
			case 'accountbased':
				$configuration['genre_specific']['check_bankdata'] = 'none';
				$configuration['genre_specific']['sepa_account_countries'] = array();
				$configuration['genre_specific']['sepa_display_ktoblz'] = 'false';
				$configuration['genre_specific']['sepa_use_managemandate'] = 'false';
				$configuration['genre_specific']['sepa_download_pdf'] = 'false';
				break;
			case 'onlinetransfer':
			case 'ewallet':
			  break;
			case 'installment':
				$configuration['genre_specific']['klarna'] = array(
				  'storeid' => '',
          'countries' => array()
        );
				break;
		}
		return $configuration;
	}

	public function getConfig($identifier = null) {				
    if ($this->checkConfig()) {
      $configuration_flat = array();
      $query = xtc_db_query("SELECT * FROM `payone_config`");
      while($row = xtc_db_fetch_array($query)) {
        $configuration_flat[$row['path']] = $row['value'];
      }
      $configuration = $this->_inflateArray($configuration_flat);

      $default_config = $this->_getDefaultConfig();

      $configuration = $this->mergeConfigs($default_config, $configuration);
			foreach ($configuration as $config_identifier => $genre_config) {
				if (strpos($config_identifier, 'paymentgenre_') === 0
				    && is_array($genre_config)
				    && isset($genre_config['genre'])
				    && in_array($genre_config['genre'], array_keys($this->getPaymentTypes()))
				    )
				{
					$configuration[$config_identifier] = $this->mergeConfigs(
						$this->_getPaymentGenreDefaultConfig($genre_config['genre']),
						$genre_config
					);
				}
			}
      if (!empty($identifier) && array_key_exists($identifier, $configuration)) {
        return $configuration[$identifier];
      }
      else {
        return $configuration;
      }
		} else {
		  return array();
		}
	}

	public function getGenresConfig() {
		$config = $this->getConfig();
		$genre_configs = array();
		$order_array = array();
		foreach($config as $topkey => $data) {
			if (strpos($topkey, 'paymentgenre') === false) {
				continue;
			}
			$order_key = sprintf('%05d_%s', $data['order'], $topkey);
			$order_array[$order_key] = $topkey;
		}
		ksort($order_array);
		foreach($order_array as $sort_key => $top_key) {
			$genre_configs[$top_key] = $config[$top_key];
		}
		return $genre_configs;
	}

	public function setConfig($configuration) {
		$flatconfig = $this->_flattenArray($configuration);
		xtc_db_query("TRUNCATE `payone_config`");
		foreach($flatconfig as $path => $value) {
			xtc_db_query("INSERT INTO `payone_config` SET `path` = '".xtc_db_input($path)."', `value` = '".xtc_db_input($value)."'");
		}
    
		//$this->adjustSortOrders();
	}

	public function adjustSortOrders() {
		$gconfig = $this->getGenresConfig();
		$module_mapping = $this->_getGenreModuleMapping();
		foreach($gconfig as $gc) {
			$module = $module_mapping[$gc['genre']];
			$query = "UPDATE `configuration` SET `configuration_value` = ".(int)$gc['order']." WHERE `configuration_key` = 'MODULE_PAYMENT_PAYONE_".strtoupper($module)."_SORT_ORDER'";
			xtc_db_query($query);
		}
		$modules_order_result = xtc_db_query("SELECT `configuration_key`  FROM `configuration` WHERE `configuration_key` LIKE 'module_payment_%_sort_order' order by configuration_value asc");
		$payment_modules = array();
		while($row = xtc_db_fetch_array($modules_order_result)) {
			$module = strtolower(preg_replace('/MODULE_PAYMENT_(.*)_SORT_ORDER/', '$1', $row['configuration_key']));
			$payment_modules[] = $module.'.php';
		}
		xtc_db_query("UPDATE `configuration` SET `configuration_value` = '".xtc_db_input(implode(';', $payment_modules))."' WHERE `configuration_key` = 'MODULE_PAYMENT_INSTALLED'");
	}

	protected function isListArray($value) {
		return is_array($value)
		       && (empty($value) || array_keys($value) === range(0, count($value) - 1));
	}

	public function mergeConfigs($old_config, $new_config) {
		if (is_array($old_config) && $new_config === '') {
			return array();
		}

		if (!is_array($new_config)) {
			return $old_config;
		}

		if ($this->isListArray($old_config) && $this->isListArray($new_config)) {
			return array_values(array_unique($new_config));
		}

		$merged = array();
		foreach($old_config as $key => $value) {
			if (array_key_exists($key, $new_config)) {
				if (is_array($value)) {
					$merged[$key] = $this->mergeConfigs($value, $new_config[$key]);
				} else {
					$merged[$key] = $new_config[$key];
				}
			} else {
				$merged[$key] = $value;
			}
		}

		foreach($new_config as $key => $value) {
			if (!array_key_exists($key, $old_config)) {
				$merged[$key] = $value;
			}
		}

		return $merged;
	}

	protected function _flattenArray($input, $prefix = '') {
		$divider = '/';
		if (!empty($prefix)) {
			$prefix .= $divider;
		}
		$output = array();
		foreach($input as $key => $value) {
			if (is_array($value)) {
				if (empty($value)) {
					$output[$prefix.$key] = self::EMPTY_ARRAY_VALUE;
				}
				else {
					$flattened = $this->_flattenArray($value, $key);
					foreach($flattened as $fkey => $fvalue) {
						$output[$prefix.$fkey] = $fvalue;
					}
				}
			}
			else {
				$output[$prefix.$key] = $value;
			}
		}
		return $output;
	}

	protected function _inflateArray($input) {
		$divider = '/';
		$output = array();
		foreach($input as $key => $value) {
			$keys = explode($divider, $key);
			$subarray =& $output;
			while(count($keys) > 1) {
				$subkey = array_shift($keys);
				if (is_array($subarray) && array_key_exists($subkey, $subarray) && !is_array($subarray[$subkey])) {
					$subarray[$subkey] = array();
				}
				$subarray =& $subarray[$subkey];
			}
			$final_key = array_shift($keys);
			$subarray[$final_key] = (($value === self::EMPTY_ARRAY_VALUE) ? array() : $value);
		}
		return $output;
	}

	public function dumpConfig() {
		try {
			$random = bin2hex(random_bytes(16));
		} catch (Exception $e) {
			return false;
		}
		$t_filename = DIR_FS_LOG.'mod_payone_config_'.$random.'.log';
		$t_fh = @fopen($t_filename, 'x');
		if ($t_fh == false)
		{
			return false;
		}
		if (!@chmod($t_filename, 0600)) {
			fclose($t_fh);
			@unlink($t_filename);
			return false;
		}
		$config_array = $this->getConfig();
		$config_flat_array = $this->_flattenArray($config_array);
		foreach($config_flat_array as $cfg_key => $cfg_value)
		{
			if (preg_match('#(^|/)[^/]*(key|password|pwd)$#i', $cfg_key)) {
				$cfg_value = '[FILTERED]';
			}
			fwrite($t_fh, $cfg_key. "\t". $cfg_value ."\n");
		}
		fclose($t_fh);
		return $t_filename;
	}

	public function addPaymentGenreConfig($genre) {
		$genre_config = $this->_getPaymentGenreDefaultConfig($genre);
		$identifier = 'paymentgenre_'.uniqid();
		$configuration = $this->getConfig();
		$configuration[$identifier] = $genre_config;
		$this->setConfig($configuration);
	}

	public function getPaymentGenreIdentifiers() {
		$configuration = $this->getConfig();
		$config_identifiers = array_keys($configuration);
		$paymentgenre_identifiers = array();
		foreach($config_identifiers as $ci) {
			if (strpos($ci, 'paymentgenre_') === 0) {
				$paymentgenre_identifiers[] = $ci;
			}
		}
		return $paymentgenre_identifiers;
	}

	public function getTypesForGenre($genre_identifier) {
		$pgenre = $this->getConfig($genre_identifier);
		$types = array();
		if ($pgenre['genre'] == 'creditcard') {
			$cctypes = array(
			  'visa' => 'V', 
        'mastercard' => 'M', 
        'amex' => 'A', 
        'cartebleue' => 'B', 
        'dinersclub' => 'D', 
        'discover' => 'C', 
        'jcb' => 'J', 
        'maestro' => 'O',
      );
			foreach($cctypes as $cctype => $shorttype) {
				if ($pgenre['types'][$cctype]['active'] != 'true') {
					continue;
				}
				$types[] = array(
					'typekey' => $cctype,
					'shorttype' => $shorttype,
					'typename' => $pgenre['types'][$cctype]['name'],
				);
			}
		}

		return $types;
	}

	public function getStandardParameters($request = null, $config_override = null) {
		$config = $this->getConfig('global');
		if ($config_override != null) {
			$config = array_merge($config, $config_override);
		}

    require_once(DIR_FS_INC.'get_database_version.inc.php');
    $db_version = get_database_version();

		$params = array(
			'mid' => $config['merchant_id'],
			'portalid' => $config['portal_id'],
			'aid' => $config['subaccount_id'],
			'mode' => $config['operating_mode'],
			'responsetype' => 'REDIRECT',
			'encoding' => 'ISO-8859-1',
			'language' => strtolower($_SESSION['language_code']),
			'solution_name' => PROJECT_VERSION,
			'solution_version' => $db_version['full'],
			'integrator_name' => 'Modified',
			'integrator_version' => $this->integrator_version,
			'api_version' => $this->api_version,
		);
		if ($request !== null) {
			$params['request'] = $request;
		}
		return $params;
	}

	public function computeHash($params, $key) {
		$hash_keys = array('access_aboperiod', 'access_aboprice', 'access_canceltime', 'access_expiretime', 'access_period', 'access_price', 'access_starttime',
			'access_vat', 'accesscode', 'accessname', 'addresschecktype', 'aid', 'amount', 'backurl', 'booking_date', 'checktype', 'clearingtype', 'consumerscoretype',
			'currency', 'customerid', 'document_date', 'due_time', 'eci', 'encoding', 'errorurl', 'exiturl', 'invoice_deliverymode', 'invoiceappendix',
			'invoiceid', 'mid', 'mode', 'narrative_text', 'param', 'portalid', 'productid', 'reference', 'request', 'responsetype', 'settleaccount',
			'settleperiod', 'settletime', 'storecarddata', 'successurl', 'userid', 'vaccountname', 'vreference');
		$varnum_hash_keys = array('de[\d+]', 'id[\d+]', 'no[\d+]', 'pr[\d+]', 'ti[\d+]', 'va[\d+]');
		$hash_data = array();
		foreach($params as $pkey => $pvalue) {
			if (in_array($pkey, $hash_keys) || preg_match('/^(de|id|no|pr|ti|va)\[\d+\]$/', $pkey) == 1) {
				$hash_data[$pkey] = $pvalue;
			}
		}
		ksort($hash_data);
		$hash_string = implode('', $hash_data);
		$hash_string .= $key;
		$hash = md5($hash_string);
		
		return $hash;
	}

	public function getFormActionURL() {
		return $this->_client_api_url;
	}

	public function retrieveSepaMandate($file_reference) {
		$global_config = $this->getConfig('global');
		$standard_parameters = $this->getStandardParameters();
		$builder = new Payone_Builder($this->getPayoneConfig());
		$service = $builder->buildServiceManagementGetFile();
		$request_data = array(
      'key' => $global_config['key'],
      'file_reference' => $file_reference,
      'file_type' => 'SEPA_MANDATE',
      'file_format' => 'PDF',
    );
		$params = array_merge($standard_parameters, $request_data);
		$request = new Payone_Api_Request_GetFile($params);
		$result = $service->getFile($request);
		if ($result instanceof Payone_Api_Response_Management_GetFile) {
			$t_pdf_data = $result->getRawResponse();
			// left by a request that was killed before it could remove its file
			foreach (scandir(DIR_FS_LOG) ?: array() as $old_file) {
				if (preg_match('/^sepa_mandate_[0-9]*_[0-9a-f]{32}\.pdf$/D', $old_file) && @filemtime(DIR_FS_LOG.$old_file) < time() - 3600) {
					@unlink(DIR_FS_LOG.$old_file);
				}
			}
			// only for the mails of this request; log/ is not public, and cache/ can be emptied before they read the file
			$mandate_filename = 'sepa_mandate_'.$_SESSION['customer_id'].'_'.bin2hex(random_bytes(16)).'.pdf';
			register_shutdown_function(function ($mandate_file) {
				if (is_file($mandate_file)) {
					unlink($mandate_file);
				}
			}, DIR_FS_LOG.$mandate_filename);
			$bytes_written = file_put_contents(DIR_FS_LOG.$mandate_filename, $t_pdf_data);
			if ($bytes_written === false) {
				$this->log('ERROR writing mandate file '.DIR_FS_LOG.$mandate_filename);
				return false;
			} else {
				$this->log('SEPA mandate written to '.$mandate_filename.' ('.$bytes_written.' bytes)');
				return $mandate_filename;
			}
		} else {
			return false;
		}
	}

	public function getAvailablePaymentGenres() {
		$config = $this->getGenresConfig();
		$available = array();

		$cart_value = $_SESSION['cart']->show_total();
		$billto_address = $this->_getAddressBookEntry($_SESSION['billto'], $_SESSION['customer_id']);

		foreach($config as $topkey => $pgconfig) {
			if ($pgconfig['active'] != 'true') {
				continue;
			}
			if ($pgconfig['min_cart_value'] > $cart_value || $pgconfig['max_cart_value'] < $cart_value) {
				$this->log("$topkey cart value out of range");
				continue;
			}
			if (!is_array($pgconfig['countries']) || !in_array($billto_address['countries_iso_code_2'], $pgconfig['countries'])) {
				continue;
			}
			$available[$topkey] = $pgconfig;
		}

		return $available;
	}

	protected function _getAddressBookEntry($ab_id, $customers_id = null) {
		$query = "SELECT ab.*, 
		                 c.customers_telephone, 
		                 DATE(c.customers_dob) AS dob_date, 
		                 cy.* 
		            FROM ".TABLE_ADDRESS_BOOK." ab
			     LEFT JOIN ".TABLE_CUSTOMERS." c 
			               ON c.customers_id = ab.customers_id
			     LEFT JOIN ".TABLE_COUNTRIES." cy 
			               ON cy.countries_id = ab.entry_country_id
			         WHERE ab.address_book_id = '".(int)$ab_id."'";
			         
		if ($customers_id !== null) {
			$query .= " AND c.customers_id = '".(int)$customers_id."'";
		}

		/* we need uncached data here because the database entry may have changed within the current request */
		$result = xtc_db_query($query, 'db_link');
		$entry = false;
		while($row = xtc_db_fetch_array($result)) {
			$entry = $row;
		}
		return $entry;
	}

	public function getAddressBookEntry($ab_id, $customer_id = null) {
		return $this->_getAddressBookEntry($ab_id, $customer_id);
	}

	public function getAddressHash($ab_id) {
		$hash_fields = array(
		  'entry_gender', 
      'entry_company', 
      'entry_firstname', 
      'entry_lastname', 
      'entry_street_address', 
      'entry_suburb',
      'entry_postcode', 
      'entry_city', 
      'entry_state', 
      'entry_country_id', 
      'entry_zone_id',
    );
		$ab_entry = $this->_getAddressBookEntry($ab_id);
		$hash_input = '';
		foreach($hash_fields as $key) {
			$value = $ab_entry[$key];
			$hash_input .= $value;
		}
		$hash = md5($hash_input);
		return $hash;
	}

	protected function checkTransactionStatusSupport() {
		if (self::$transaction_status_support_ready === true) {
			return true;
		}

		$table_query = xtc_db_query("SHOW TABLES LIKE 'payone_transaction_credentials'");
		if ($table_query === false || xtc_db_num_rows($table_query) !== 1) {
			return false;
		}

		$task_query = xtc_db_query("SELECT tasks_id
		                              FROM scheduled_tasks
		                             WHERE tasks = 'payone_txstatus'
		                             LIMIT 1");
		if ($task_query === false || xtc_db_num_rows($task_query) !== 1) {
			return false;
		}

		self::$transaction_status_support_ready = true;
		return true;
	}

	protected function hasInstalledPaymentModule() {
		$query = xtc_db_query("SELECT configuration_key
		                         FROM ".TABLE_CONFIGURATION."
		                        WHERE configuration_key LIKE 'MODULE_PAYMENT_PAYONE%_STATUS'
		                        LIMIT 1");
		return $query !== false && xtc_db_num_rows($query) > 0;
	}

	public function prepareTransactionStatusSupport($payment_module_installed = false) {
		if ($this->checkTransactionStatusSupport()) {
			return true;
		}
		if ($payment_module_installed !== true && !$this->hasInstalledPaymentModule()) {
			return null;
		}
		return $this->installTransactionStatusSupport();
	}

	protected function installTransactionStatusSupport() {
		$table_created = xtc_db_query("CREATE TABLE IF NOT EXISTS `payone_transaction_credentials` (
			  `orders_id` int(10) unsigned NOT NULL,
			  `txid` varchar(100) NOT NULL,
			  `portalid` varchar(64) NOT NULL,
			  `aid` varchar(64) NOT NULL,
			  `credential_hash` char(64) NOT NULL,
			  `created` datetime DEFAULT NULL,
			  PRIMARY KEY (`orders_id`,`txid`)
			)");
		if ($table_created === false) {
			return false;
		}

		$task_created = xtc_db_query("INSERT INTO scheduled_tasks
		              (time_next, time_offset, time_regularity, time_unit, status, edit, tasks)
		              VALUES
		              (0, 0, 1, 'm', 1, 0, 'payone_txstatus')
		              ON DUPLICATE KEY UPDATE
		                time_regularity = VALUES(time_regularity),
		                time_unit = VALUES(time_unit),
		                status = VALUES(status),
		                edit = VALUES(edit)");
		if ($task_created === false) {
			return false;
		}

		self::$transaction_status_support_ready = true;
		return true;
	}

	protected function saveTransactionCredential($orders_id, $txid, $credential) {
		$credential_identity = $this->getCredentialIdentity($credential);
		if ($credential_identity === false) {
			$this->log("cannot bind credentials to transaction $txid / order $orders_id");
			return false;
		}
		return $this->saveTransactionCredentialIdentity($orders_id, $txid, $credential_identity);
	}

	// the identity holds no key, so it may wait in the session
	public function getCredentialIdentity($credential) {
		if (!is_array($credential)
		    || empty($credential['portal_id'])
		    || empty($credential['subaccount_id'])
		    || empty($credential['key'])
		    || $credential['key'] === 'no_key'
		    )
		{
			return false;
		}
		return array(
			'portalid' => (string)$credential['portal_id'],
			'aid' => (string)$credential['subaccount_id'],
			'credential_hash' => hash('sha256', md5((string)$credential['key'])),
		);
	}

	protected function saveTransactionCredentialIdentity($orders_id, $txid, $credential) {
		$result = xtc_db_query("REPLACE INTO payone_transaction_credentials
		                        (orders_id, txid, portalid, aid, credential_hash, created)
		                        VALUES
		                        ('".(int)$orders_id."',
		                         '".xtc_db_input($txid)."',
		                         '".xtc_db_input($credential['portalid'])."',
		                         '".xtc_db_input($credential['aid'])."',
		                         '".xtc_db_input($credential['credential_hash'])."',
		                         now())");
		return $result !== false;
	}

	protected function getTransactionCredential($orders_id, $txid) {
		$credential = $this->readTransactionCredential($orders_id, $txid);
		return (($credential === null) ? false : $credential);
	}

	// false: there are no credentials, null: they could not be read
	protected function readTransactionCredential($orders_id, $txid) {
		$query = xtc_db_query("SELECT portalid, aid, credential_hash
		                         FROM payone_transaction_credentials
		                        WHERE orders_id = '".(int)$orders_id."'
		                          AND txid = '".xtc_db_input($txid)."'
		                        LIMIT 1");
		if ($query === false) {
			return null;
		}
		return ((xtc_db_num_rows($query) === 1) ? xtc_db_fetch_array($query) : false);
	}

	protected function bindStoredTransactionCredential($orders_id, $txid) {
		$query = xtc_db_query("SELECT s.payone_txstatus_id
		                         FROM payone_txstatus s
		                         JOIN payone_txstatus_data d_txid
		                           ON d_txid.payone_txstatus_id = s.payone_txstatus_id
		                          AND d_txid.`key` = 'txid'
		                          AND d_txid.`value` = '".xtc_db_input($txid)."'
		                        WHERE s.orders_id = '".(int)$orders_id."'
		                     ORDER BY s.payone_txstatus_id
		                        LIMIT 1");
		if ($query === false || xtc_db_num_rows($query) !== 1) {
			return false;
		}

		$row = xtc_db_fetch_array($query);
		$txstatus = $this->getStoredTransactionStatus($row['payone_txstatus_id']);
		if ($txstatus === false
		    || empty($txstatus['portalid'])
		    || empty($txstatus['aid'])
		    || empty($txstatus['_modified_credential_hash'])
		    )
		{
			return false;
		}

		return $this->saveTransactionCredentialIdentity($orders_id, $txid, array(
			'portalid' => $txstatus['portalid'],
			'aid' => $txstatus['aid'],
			'credential_hash' => $txstatus['_modified_credential_hash'],
		));
	}

	protected function getConfiguredCredentials($config, $active_only = true) {
		$credentials = array();
		if (isset($config['global']) && is_array($config['global'])) {
			$credentials[] = $config['global'];
		}

		foreach($config as $identifier => $genre_config) {
			if (strpos($identifier, 'paymentgenre_') === 0
			    && isset($genre_config['global'])
			    && is_array($genre_config['global'])
			    && ($active_only === false
			        || (isset($genre_config['global_override']) && $genre_config['global_override'] === 'true'))
			    )
			{
				$credentials[] = $genre_config['global'];
			}
		}

		return $credentials;
	}

	protected function getTransactionGlobalConfig($orders_id, $txid) {
		$transaction_query = xtc_db_query("SELECT payone_transactions_id
		                                     FROM payone_transactions
		                                    WHERE orders_id = '".(int)$orders_id."'
		                                      AND txid = '".xtc_db_input($txid)."'
		                                    LIMIT 1");
		if (xtc_db_num_rows($transaction_query) < 1) {
			return false;
		}

		$config = $this->getConfig();
		$transaction_credential = $this->getTransactionCredential($orders_id, $txid);
		if ($transaction_credential === false) {
			return ((isset($config['global']) && is_array($config['global'])) ? $config['global'] : false);
		}

		foreach($this->getConfiguredCredentials($config, false) as $credential) {
			if (empty($credential['key'])
			    || empty($credential['portal_id'])
			    || empty($credential['subaccount_id'])
			    )
			{
				continue;
			}
			$credential_identity = array(
				'portalid' => (string)$credential['portal_id'],
				'aid' => (string)$credential['subaccount_id'],
				'credential_hash' => hash('sha256', md5((string)$credential['key'])),
			);
			if ($this->transactionStatusCredentialMatches($transaction_credential, $credential_identity)) {
				return $credential;
			}
		}

		return false;
	}

	public function saveTransaction($orders_id, $status, $txid, $userid, $credential = array()) {
	  $sql_data_transactions_array = array(
	    'orders_id' => (int)$orders_id,
      'status' => $status,
      'txid' => $txid,
      'userid' => $userid,
      'created' => 'now()',
      'last_modified' => 'now()',
    );
    if (isset($_SESSION['payone_installment']['installment_type'])) {
      $sql_data_transactions_array['type'] = $_SESSION['payone_installment']['installment_type'];
    } elseif (isset($_SESSION['payone_elv']['elv_type'])) {
      $sql_data_transactions_array['type'] = $_SESSION['payone_elv']['elv_type'];
    } elseif (isset($_SESSION['payone_invoice']['invoice_type'])) {
      $sql_data_transactions_array['type'] = $_SESSION['payone_invoice']['invoice_type'];
	  }
	  xtc_db_perform('payone_transactions', $sql_data_transactions_array);  
		$this->log("transaction saved: orders_id $orders_id, status $status, txid $txid, userid $userid");
		// false: the caller has bound the credentials already
		if ($credential !== false && !$this->saveTransactionCredential($orders_id, $txid, $credential)) {
			$this->log("could not bind credentials to transaction $txid / order $orders_id");
		}
		$this->processDeferredTransactionStatus($orders_id, $txid);
	}

	// one statement, so the transaction status, its latest applied callback and any unfinished
	// callback come from the same read and a callback running in parallel cannot mix them up
	public function isTransactionApprovedForCheckout($orders_id) {
		$approved_status = self::CHECKOUT_APPROVED_STATUS;

		$query = xtc_db_query("SELECT t.status,
		                              (SELECT d.`value`
		                                 FROM payone_txstatus_data d
		                                WHERE d.`key` = 'transaction_status'
		                                  AND d.payone_txstatus_id = (SELECT MAX(x.payone_txstatus_id)
		                                                                FROM payone_txstatus x
		                                                                JOIN payone_txstatus_data x_txid
		                                                                  ON x_txid.payone_txstatus_id = x.payone_txstatus_id
		                                                                 AND x_txid.`key` = 'txid'
		                                                           LEFT JOIN payone_txstatus_data x_applied
		                                                                  ON x_applied.payone_txstatus_id = x.payone_txstatus_id
		                                                                 AND x_applied.`key` = '_modified_applied'
		                                                           LEFT JOIN payone_txstatus_data x_processed
		                                                                  ON x_processed.payone_txstatus_id = x.payone_txstatus_id
		                                                                 AND x_processed.`key` = '_modified_processed'
		                                                               WHERE x.orders_id = t.orders_id
		                                                                 AND x_txid.`value` = t.txid
		                                                                 AND (x_applied.`value` = '1'
		                                                                      OR (x_applied.payone_txstatus_data_id IS NULL
		                                                                          AND (x_processed.`value` = '1'
		                                                                               OR x_processed.payone_txstatus_data_id IS NULL))))
		                              ) AS transaction_status,
		                              (SELECT COUNT(*)
		                                 FROM payone_txstatus u
		                                 JOIN payone_txstatus_data u_txid
		                                   ON u_txid.payone_txstatus_id = u.payone_txstatus_id
		                                  AND u_txid.`key` = 'txid'
		                                 JOIN payone_txstatus_data u_sequence
		                                   ON u_sequence.payone_txstatus_id = u.payone_txstatus_id
		                                  AND u_sequence.`key` = 'sequencenumber'
		                            LEFT JOIN payone_txstatus_data u_applied
		                                   ON u_applied.payone_txstatus_id = u.payone_txstatus_id
		                                  AND u_applied.`key` = '_modified_applied'
		                            LEFT JOIN payone_txstatus_data u_processed
		                                   ON u_processed.payone_txstatus_id = u.payone_txstatus_id
		                                  AND u_processed.`key` = '_modified_processed'
		                                WHERE u.orders_id = t.orders_id
		                                  AND u_txid.`value` = t.txid
		                                  AND ((u_applied.payone_txstatus_data_id IS NOT NULL
		                                        AND u_applied.`value` != '1')
		                                       OR (u_applied.payone_txstatus_data_id IS NULL
		                                           AND u_processed.payone_txstatus_data_id IS NOT NULL
		                                           AND u_processed.`value` != '1'))
		                                  AND (u_processed.payone_txstatus_data_id IS NULL
		                                       OR u_processed.`value` != '1')
		                              ) AS unfinished
		                         FROM payone_transactions t
		                        WHERE t.orders_id = '".(int)$orders_id."'");
		while ($transaction = xtc_db_fetch_array($query)) {
			$status = strtoupper((string)$transaction['status']);
			if (!in_array($status, $approved_status, true)) {
				continue;
			}
			if ($status === 'APPROVED') {
				return true;
			}
			// a callback that could not be applied completely may have left this status behind
			if ((int)$transaction['unfinished'] > 0) {
				continue;
			}
			if ($transaction['transaction_status'] === null
			    || strtolower((string)$transaction['transaction_status']) !== 'pending'
			    )
			{
				return true;
			}
		}
		return false;
	}

	// an unanswered (pre)authorization keeps a row without txid, its TxStatus names the txid later;
	// false while that row, its credentials or the adoption of a waiting TxStatus could not be written
	public function saveUnansweredTransaction($orders_id, $credential_identity) {
		// the credentials go in first, a row without them could never adopt its TxStatus
		$request_credential = $this->readTransactionCredential($orders_id, '');
		if ($request_credential === null
		    || ($request_credential === false
		        && (!is_array($credential_identity)
		            || !$this->saveTransactionCredentialIdentity($orders_id, '', $credential_identity)))
		    )
		{
			return false;
		}
		$unanswered = $this->hasUnansweredTransaction($orders_id);
		if ($unanswered === null) {
			return false;
		}
		if ($unanswered === false) {
			$this->saveTransaction($orders_id, 'UNKNOWN', '', '', false);
			if ($this->hasUnansweredTransaction($orders_id) !== true) {
				return false;
			}
		}
		// the TxStatus can arrive while the request still waits for its answer
		$txid = $this->adoptUnansweredTransaction($orders_id);
		if ($txid === null) {
			return false;
		}
		if ($txid !== false) {
			$this->processTransactionStatus($orders_id, $txid);
		}
		return true;
	}

	// null: the row could not be read
	public function hasUnansweredTransaction($orders_id) {
		$query = xtc_db_query("SELECT payone_transactions_id
		                         FROM payone_transactions
		                        WHERE orders_id = '".(int)$orders_id."'
		                          AND txid = ''
		                          AND status = 'UNKNOWN'
		                        LIMIT 1");
		if ($query === false) {
			return null;
		}
		return (xtc_db_num_rows($query) > 0);
	}

	// a recent unfinished checkout of the customer that PAYONE has not answered, still processes or has accepted after all
	public function getUnansweredCheckout($customers_id) {
		$query = xtc_db_query("SELECT o.orders_id
		                         FROM ".TABLE_ORDERS." o
		                         JOIN payone_transactions t
		                           ON t.orders_id = o.orders_id
		                          AND t.txid = ''
		                          AND t.status = 'UNKNOWN'
		                        WHERE o.customers_id = '".(int)$customers_id."'
		                          AND o.orders_date_finished IS NULL
		                          AND t.created > DATE_SUB(now(), INTERVAL ".(int)self::UNANSWERED_CHECKOUT_MINUTES." MINUTE)
		                     ORDER BY o.orders_id DESC");
		// without this read the shop cannot tell whether the customer has a request in doubt
		if ($query === false) {
			return array('orders_id' => 0, 'accepted' => false);
		}
		while ($row = xtc_db_fetch_array($query)) {
			$state = $this->getUnansweredCheckoutState($row['orders_id']);
			if ($state === false
			    || (int)$state['answered'] < 1
			    || (int)$state['unprocessed'] > 0
			    || $this->hasPendingTransactionForCheckout($row['orders_id'])
			    )
			{
				return array('orders_id' => (int)$row['orders_id'], 'accepted' => false);
			}
			if ($this->isTransactionApprovedForCheckout($row['orders_id'])) {
				return array('orders_id' => (int)$row['orders_id'], 'accepted' => true);
			}
			// an approved status the checks above did not confirm is pending or could not be read;
			// a callback that ran during the checks may have shown them a half applied status
			if ((int)$state['approved'] > 0
			    || $this->getUnansweredCheckoutState($row['orders_id']) !== $state
			    )
			{
				return array('orders_id' => (int)$row['orders_id'], 'accepted' => false);
			}
		}
		return false;
	}

	// a TxStatus still being written has no processed marker yet, so it counts as unprocessed
	protected function getUnansweredCheckoutState($orders_id) {
		$query = xtc_db_query("SELECT (SELECT COUNT(*)
		                                 FROM payone_transactions a
		                                WHERE a.orders_id = '".(int)$orders_id."'
		                                  AND a.txid != ''
		                                  AND a.status != 'UNKNOWN') AS answered,
		                              (SELECT COUNT(*)
		                                 FROM payone_transactions b
		                                WHERE b.orders_id = '".(int)$orders_id."'
		                                  AND b.txid != ''
		                                  AND b.status IN ('".implode("', '", self::CHECKOUT_APPROVED_STATUS)."')) AS approved,
		                              (SELECT COUNT(*)
		                                 FROM payone_txstatus s
		                            LEFT JOIN payone_txstatus_data p
		                                   ON p.payone_txstatus_id = s.payone_txstatus_id
		                                  AND p.`key` = '_modified_processed'
		                                WHERE s.orders_id = '".(int)$orders_id."'
		                                  AND (p.payone_txstatus_data_id IS NULL
		                                       OR p.`value` != '1')) AS unprocessed,
		                              (SELECT MAX(payone_txstatus_id)
		                                 FROM payone_txstatus
		                                WHERE orders_id = '".(int)$orders_id."') AS last_txstatus_id");
		if ($query === false) {
			return false;
		}
		return xtc_db_fetch_array($query);
	}

	// only a TxStatus sent with the credentials of the unanswered request may name its txid;
	// false: nothing to adopt, null: the check or the write failed and has to be repeated
	protected function adoptUnansweredTransaction($orders_id) {
		$orders_id = (int)$orders_id;
		$request_credential = $this->readTransactionCredential($orders_id, '');
		if ($request_credential === null) {
			return null;
		}
		if ($request_credential === false) {
			return false;
		}
		if (!$this->acquireTransactionStatusLock($orders_id, '')) {
			return null;
		}

		try {
			$marker_query = xtc_db_query("SELECT t.*
			                                FROM payone_transactions t
			                               WHERE t.orders_id = '".$orders_id."'
			                                 AND t.txid = ''
			                                 AND t.status = 'UNKNOWN'
			                                 AND NOT EXISTS (SELECT 1
			                                                   FROM payone_transactions x
			                                                  WHERE x.orders_id = t.orders_id
			                                                    AND x.txid != '')
			                               LIMIT 1");
			if ($marker_query === false) {
				return null;
			}
			if (xtc_db_num_rows($marker_query) < 1) {
				return false;
			}
			$marker = xtc_db_fetch_array($marker_query);

			$status_query = xtc_db_query("SELECT payone_txstatus_id
			                                FROM payone_txstatus
			                               WHERE orders_id = '".$orders_id."'
			                            ORDER BY payone_txstatus_id");
			if ($status_query === false) {
				return null;
			}
			$read_failed = false;
			while ($row = xtc_db_fetch_array($status_query)) {
				$txstatus = $this->getStoredTransactionStatus($row['payone_txstatus_id']);
				if ($txstatus === false) {
					$read_failed = true;
					continue;
				}
				if (empty($txstatus['txid'])
				    || !isset($txstatus['portalid'], $txstatus['aid'], $txstatus['_modified_credential_hash'])
				    )
				{
					continue;
				}
				$status_credential = array(
					'portalid' => $txstatus['portalid'],
					'aid' => $txstatus['aid'],
					'credential_hash' => $txstatus['_modified_credential_hash'],
				);
				if (!$this->transactionStatusCredentialMatches($request_credential, $status_credential)) {
					continue;
				}

				$txid = (string)$txstatus['txid'];
				$sql_data_transactions_array = array(
					'orders_id' => $orders_id,
					'status' => 'UNKNOWN',
					'txid' => $txid,
					'userid' => ((isset($txstatus['userid'])) ? $txstatus['userid'] : ''),
					'created' => 'now()',
					'last_modified' => 'now()',
				);
				if (isset($marker['type'])) {
					$sql_data_transactions_array['type'] = $marker['type'];
				}
				if (xtc_db_perform('payone_transactions', $sql_data_transactions_array) === false) {
					return null;
				}
				if (!$this->saveTransactionCredentialIdentity($orders_id, $txid, $request_credential)) {
					$this->log("could not bind credentials to transaction $txid / order $orders_id");
				}
				$this->log("TxStatus named txid $txid for the unanswered request of order $orders_id");
				return $txid;
			}
			return (($read_failed === true) ? null : false);
		} finally {
			$this->releaseTransactionStatusLock($orders_id, '');
		}
	}

	public function hasPendingTransactionForCheckout($orders_id) {
		foreach($this->getLatestAppliedTransactionStatusByTxid($orders_id) as $txstatus) {
			if (isset($txstatus['transaction_status'])
			    && strtolower((string)$txstatus['transaction_status']) === 'pending'
			    )
			{
				return true;
			}
		}
		return false;
	}

	protected function getLatestAppliedTransactionStatusByTxid($orders_id) {
		$known_transactions = array();
		$query = xtc_db_query("SELECT txid
		                         FROM payone_transactions
		                        WHERE orders_id = '".(int)$orders_id."'");
		while ($transaction = xtc_db_fetch_array($query)) {
			$known_transactions[(string)$transaction['txid']] = true;
		}

		$latest_transaction_status = array();
		foreach($this->getTransactionStatus($orders_id, true) as $txstatus) {
			$txid = ((isset($txstatus['data']['txid'])) ? (string)$txstatus['data']['txid'] : '');
			if (isset($known_transactions[$txid])) {
				$latest_transaction_status[$txid] = $txstatus['data'];
			}
		}
		return $latest_transaction_status;
	}

	public function getOrdersData($orders_id) {
		$data = array();
		// transaction data
		// the row of an unanswered request comes last, the admin shows the first one
		$tx_query = xtc_db_query("SELECT * FROM `payone_transactions` WHERE `orders_id` = '".(int)$orders_id."' ORDER BY (`txid` = ''), `payone_transactions_id`");
		$data['transactions'] = array();
		while($tx_row = xtc_db_fetch_array($tx_query)) {
			$data['transactions'][] = $tx_row;
		}

		$data['transaction_status'] = $this->getTransactionStatus($orders_id);

		return $data;
	}

	protected function sendTransactionStatus($url, $params, $timeout) {
    if ($timeout == '' || $timeout < 1) {
      $timeout = 30;
    }
    $urlArray = parse_url($url);

    $urlHost = $urlArray['host'];
    $urlPath = ((isset($urlArray['path'])) ? $urlArray['path'] : '');
    $urlScheme = ((isset($urlArray['scheme'])) ? $urlArray['scheme'] : 'http');
    $urlQuery = ((isset($urlArray['query'])) ? '?' . $urlArray['query'] : '');

    $curl = curl_init($urlScheme . "://" . $urlHost . $urlPath . $urlQuery);

    curl_setopt($curl, CURLOPT_POST, 1);
    curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($params, null, '&'));
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, TRUE);
    curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, TRUE);
    curl_setopt($curl, CURLOPT_TIMEOUT, (int)$timeout);

    curl_exec($curl);

    if (curl_error($curl)) {
      $this->log("sendTransactionStatus error ".curl_errno($curl) . ": " . curl_error($curl));
    } elseif (curl_getinfo($curl, CURLINFO_HTTP_CODE) != 200) {
      $this->log("sendTransactionStatus invalid HTTP status ".curl_getinfo($curl, CURLINFO_HTTP_CODE));
    } else {
      $this->log("sendTransactionStatus success");
    }
  }

	protected function getTransactionStatusCredential($txstatus, $config) {
		foreach($this->getConfiguredCredentials($config) as $credential) {
			if (empty($credential['key'])
			    || $credential['key'] == 'no_key'
			    || empty($credential['portal_id'])
			    || $credential['portal_id'] == 'no_id'
			    || empty($credential['subaccount_id'])
			    || $credential['subaccount_id'] == 'no_id'
			    )
			{
				continue;
			}

			if (hash_equals(md5((string)$credential['key']), strtolower((string)$txstatus['key']))
			    && hash_equals((string)$credential['portal_id'], (string)$txstatus['portalid'])
			    && hash_equals((string)$credential['subaccount_id'], (string)$txstatus['aid'])
			    )
			{
				return array(
					'portalid' => (string)$credential['portal_id'],
					'aid' => (string)$credential['subaccount_id'],
					'credential_hash' => hash('sha256', md5((string)$credential['key'])),
				);
			}
		}

		return false;
	}

	protected function getTransactionStatusCredentialIdentity($txstatus) {
		return array(
			'portalid' => (string)$txstatus['portalid'],
			'aid' => (string)$txstatus['aid'],
			'credential_hash' => hash('sha256', strtolower((string)$txstatus['key'])),
		);
	}

	protected function transactionStatusCredentialMatches($transaction_credential, $status_credential) {
		return hash_equals((string)$transaction_credential['portalid'], (string)$status_credential['portalid'])
		       && hash_equals((string)$transaction_credential['aid'], (string)$status_credential['aid'])
		       && hash_equals((string)$transaction_credential['credential_hash'], (string)$status_credential['credential_hash']);
	}

	protected function getTransactionStatusEventHash($txstatus) {
		$event_data = array();
		foreach($txstatus as $key => $value) {
			if ($key === 'key' || strpos($key, '_modified_') === 0) {
				continue;
			}
			$event_data[$key] = ((is_array($value)) ? implode('||', $value) : (string)$value);
		}
		ksort($event_data);
		return hash('sha256', serialize($event_data));
	}

	protected function storeTransactionStatus($txstatus, $credential_hash) {
		$sql_data_status_array = array(
			'orders_id' => (int)$txstatus['reference'],
			'received' => 'now()',
		);
		if (xtc_db_perform('payone_txstatus', $sql_data_status_array) === false) {
			return false;
		}
		$txstatus_id = (int)xtc_db_insert_id();
		if ($txstatus_id <= 0) {
			return false;
		}

		// the markers go in first, a half written status must never count as applied
		$txstatus_data = array(
			'_modified_credential_hash' => $credential_hash,
			'_modified_event_hash' => $this->getTransactionStatusEventHash($txstatus),
			'_modified_processed' => '0',
			'_modified_applied' => '0',
		);
		$queue_data = array();
		foreach($txstatus as $key => $value) {
			if ($key === 'key' || strpos($key, '_modified_') === 0) {
				continue;
			}
			$value = ((is_array($value)) ? implode('||', $value) : $value);
			// txid and sequencenumber hand the status to the processing queue, so they go in last
			if ($key === 'txid' || $key === 'sequencenumber') {
				$queue_data[$key] = $value;
				continue;
			}
			$txstatus_data[$key] = $value;
		}
		// the request order does not matter here, the queue needs the sequence number before the txid
		foreach(array('sequencenumber', 'txid') as $key) {
			if (isset($queue_data[$key])) {
				$txstatus_data[$key] = $queue_data[$key];
			}
		}

		foreach($txstatus_data as $key => $value) {
			$result = xtc_db_query("INSERT INTO payone_txstatus_data (payone_txstatus_id, `key`, `value`)
			                        VALUES ('".$txstatus_id."', '".xtc_db_input($key)."', '".xtc_db_input($value)."')");
			if ($result === false) {
				$this->deleteTransactionStatus($txstatus_id);
				return false;
			}
		}
		return $txstatus_id;
	}

	// there is no rollback, so a status that could not be written completely is removed again
	protected function deleteTransactionStatus($txstatus_id) {
		$txstatus_id = (int)$txstatus_id;
		if ($txstatus_id <= 0) {
			return;
		}
		xtc_db_query("DELETE FROM payone_txstatus_data WHERE payone_txstatus_id = '".$txstatus_id."'");
		xtc_db_query("DELETE FROM payone_txstatus WHERE payone_txstatus_id = '".$txstatus_id."'");
	}

	protected function getStoredTransactionStatus($txstatus_id) {
		$txstatus = array();
		$query = xtc_db_query("SELECT `key`, `value`
		                         FROM payone_txstatus_data
		                        WHERE payone_txstatus_id = '".(int)$txstatus_id."'");
		if ($query === false) {
			return false;
		}
		while ($row = xtc_db_fetch_array($query)) {
			$txstatus[$row['key']] = $row['value'];
		}
		return $txstatus;
	}

	protected function markTransactionStatusProcessed($txstatus_id, $applied = false) {
		// the applied marker comes first, a status that is only half marked is repeated instead of lost
		if ($applied === true) {
			$applied_result = xtc_db_query("UPDATE payone_txstatus_data
			                                SET `value` = '1'
			                              WHERE payone_txstatus_id = '".(int)$txstatus_id."'
			                                AND `key` = '_modified_applied'");
			if ($applied_result === false) {
				return false;
			}
		}
		$processed = xtc_db_query("UPDATE payone_txstatus_data
		                            SET `value` = '1'
		                          WHERE payone_txstatus_id = '".(int)$txstatus_id."'
		                            AND `key` = '_modified_processed'");
		if ($processed === false) {
			return false;
		}
		return true;
	}

	// the lock of the order for all its transactions, also against its checkout; the checkout of this request may
	// hold it already
	protected function acquireTransactionStatusLock($orders_id, $txid) {
		require_once(DIR_FS_INC.'xtc_order_lock.inc.php');
		return (xtc_order_lock($orders_id, 120) === true);
	}

	protected function releaseTransactionStatusLock($orders_id, $txid) {
		xtc_order_unlock($orders_id);
	}

	protected function isTransactionStatusEventProcessed($txstatus_id, $orders_id, $txid, $event_hash) {
		$query = xtc_db_query("SELECT s.payone_txstatus_id
		                         FROM payone_txstatus s
		                         JOIN payone_txstatus_data d_txid
		                           ON d_txid.payone_txstatus_id = s.payone_txstatus_id
		                          AND d_txid.`key` = 'txid'
		                          AND d_txid.`value` = '".xtc_db_input($txid)."'
		                    LEFT JOIN payone_txstatus_data d_processed
		                           ON d_processed.payone_txstatus_id = s.payone_txstatus_id
		                          AND d_processed.`key` = '_modified_processed'
		                        WHERE s.orders_id = '".(int)$orders_id."'
		                          AND s.payone_txstatus_id != '".(int)$txstatus_id."'
		                          AND (d_processed.`value` = '1'
		                               OR d_processed.payone_txstatus_data_id IS NULL)");
		if ($query === false) {
			return null;
		}
		while ($row = xtc_db_fetch_array($query)) {
			$processed_status = $this->getStoredTransactionStatus($row['payone_txstatus_id']);
			if ($processed_status === false) {
				return null;
			}
			$processed_hash = ((isset($processed_status['_modified_event_hash']))
				? (string)$processed_status['_modified_event_hash']
				: $this->getTransactionStatusEventHash($processed_status));
			if (hash_equals($processed_hash, $event_hash)) {
				return true;
			}
		}
		return false;
	}

	protected function getLatestAppliedTransactionStatusSequence($orders_id, $txid) {
		$query = xtc_db_query("SELECT MAX(CAST(d_sequence.`value` AS UNSIGNED)) AS max_sequence
		                         FROM payone_txstatus s
		                         JOIN payone_txstatus_data d_txid
		                           ON d_txid.payone_txstatus_id = s.payone_txstatus_id
		                          AND d_txid.`key` = 'txid'
		                          AND d_txid.`value` = '".xtc_db_input($txid)."'
		                         JOIN payone_txstatus_data d_sequence
		                           ON d_sequence.payone_txstatus_id = s.payone_txstatus_id
		                          AND d_sequence.`key` = 'sequencenumber'
		                    LEFT JOIN payone_txstatus_data d_processed
		                           ON d_processed.payone_txstatus_id = s.payone_txstatus_id
		                          AND d_processed.`key` = '_modified_processed'
		                    LEFT JOIN payone_txstatus_data d_applied
		                           ON d_applied.payone_txstatus_id = s.payone_txstatus_id
		                          AND d_applied.`key` = '_modified_applied'
		                        WHERE s.orders_id = '".(int)$orders_id."'
		                          AND (d_applied.`value` = '1'
		                               OR (d_applied.payone_txstatus_data_id IS NULL
		                                   AND (d_processed.`value` = '1'
		                                        OR d_processed.payone_txstatus_data_id IS NULL)))");
		if ($query === false) {
			return false;
		}
		$row = xtc_db_fetch_array($query);
		return (($row === false || $row['max_sequence'] === null) ? null : (int)$row['max_sequence']);
	}

	protected function applyTransactionStatus($txstatus_id, $txstatus, $config) {
		$orders_id = (int)$txstatus['reference'];
		$txid = (string)$txstatus['txid'];
		$txaction = strtolower((string)$txstatus['txaction']);
		$public_txstatus = array();
		foreach($txstatus as $name => $value) {
			if ($name !== 'key' && strpos($name, '_modified_') !== 0) {
				$public_txstatus[$name] = $value;
			}
		}
		$sql_data_transactions_array = array(
			'status' => strtoupper($txaction),
			'last_modified' => 'now()',
		);
		if (xtc_db_perform('payone_transactions', $sql_data_transactions_array, 'update', "orders_id='".$orders_id."' AND txid='".xtc_db_input($txid)."'") === false) {
			return false;
		}

		if (in_array($txaction, $this->getStatusNames(), true)) {
			if (isset($config['orders_status'][$txaction]) && (int)$config['orders_status'][$txaction] > 0) {
				$orders_status_id = (int)$config['orders_status'][$txaction];
				// the condition keeps a repeated callback from moving a status that already matches
				$update_query = xtc_db_query("UPDATE ".TABLE_ORDERS."
				                                 SET orders_status = '".$orders_status_id."',
				                                     last_modified = now()
				                               WHERE orders_id = '".$orders_id."'
				                                 AND orders_status != '".$orders_status_id."'");
				if ($update_query === false) {
					return false;
				}

				// the comment names the status the entry belongs to, that is what a retry recognises
				$history_comment = xtc_db_input(STATUS_UPDATED_BY_PAYONE.' (TxStatus '.(int)$txstatus_id.')');
				// a status this callback moved just now earns its entry, a repeat only stays silent
				// while its own entry is still the last word on the order
				$duplicate_check = '';
				if (xtc_db_affected_rows() < 1) {
					$duplicate_check = " AND NOT EXISTS (SELECT 1
					                                       FROM ".TABLE_ORDERS_STATUS_HISTORY." h
					                                      WHERE h.orders_id = s.orders_id
					                                        AND h.orders_status_id = '".$orders_status_id."'
					                                        AND h.comments = '".$history_comment."'
					                                        AND NOT EXISTS (SELECT 1
					                                                          FROM ".TABLE_ORDERS_STATUS_HISTORY." h2
					                                                         WHERE h2.orders_id = h.orders_id
					                                                           AND h2.orders_status_history_id > h.orders_status_history_id))";
				}
				$history_query = xtc_db_query("INSERT INTO ".TABLE_ORDERS_STATUS_HISTORY." (orders_id,
				                                                                            orders_status_id,
				                                                                            date_added,
				                                                                            customer_notified,
				                                                                            comments,
				                                                                            comments_sent)
				                                    SELECT s.orders_id,
				                                           '".$orders_status_id."',
				                                           now(),
				                                           '0',
				                                           '".$history_comment."',
				                                           '0'
				                                      FROM payone_txstatus s
				                                     WHERE s.payone_txstatus_id = '".(int)$txstatus_id."'"
				                                     .$duplicate_check);
				if ($history_query === false) {
					return false;
				}
			}
		}

		$message_parts = array();
		foreach($public_txstatus as $name => $value) {
			$value = ((is_array($value)) ? implode('||', $value) : $value);
			$message_parts[] = "$name=$value";
		}
		list($msec, $sec) = explode(' ', microtime());
		$sql_data_array = array(
			'event_id' => (int)(($sec + $msec) * 1000),
			'date_created' => 'now()',
			'log_count' => '0',
			'log_level' => '0',
			'message' => implode('|', $message_parts),
			'customers_id' => '0',
		);
		if (xtc_db_perform('payone_transactions_log', $sql_data_array) === false
		    || !$this->markTransactionStatusProcessed($txstatus_id, true)
		    )
		{
			return false;
		}

		if (in_array($txaction, $this->getStatusNames(), true)
		    && !empty($config['orders_status_redirect']['url'][$txaction])
		    )
		{
			$this->sendTransactionStatus($config['orders_status_redirect']['url'][$txaction], $public_txstatus, $config['orders_status_redirect']['timeout'][$txaction]);
		}
		return true;
	}

	protected function processStoredTransactionStatus($txstatus_id, $config = null) {
		$txstatus = $this->getStoredTransactionStatus($txstatus_id);
		if ($txstatus === false) {
			return false;
		}
		$orders_id = ((isset($txstatus['reference'])) ? (int)$txstatus['reference'] : 0);
		$txid = ((isset($txstatus['txid'])) ? (string)$txstatus['txid'] : '');
		if ($orders_id <= 0 || $txid === '') {
			$this->log("cannot process invalid stored TxStatus $txstatus_id");
			return false;
		}
		return $this->processTransactionStatus($orders_id, $txid, $config);
	}

	public function processTransactionStatus($orders_id, $txid, $config = null) {
		$orders_id = (int)$orders_id;
		$txid = (string)$txid;
		if ($orders_id <= 0 || $txid === '') {
			return false;
		}
		if (!$this->acquireTransactionStatusLock($orders_id, $txid)) {
			$this->log("could not acquire TxStatus lock for transaction $txid / order $orders_id");
			return false;
		}

		try {
			$transaction_query = xtc_db_query("SELECT payone_transactions_id
			                                     FROM payone_transactions
			                                    WHERE orders_id = '".$orders_id."'
			                                      AND txid = '".xtc_db_input($txid)."'
			                                    LIMIT 1");
			if (xtc_db_num_rows($transaction_query) < 1) {
				return false;
			}

			$transaction_credential = $this->getTransactionCredential($orders_id, $txid);
			if ($transaction_credential === false
			    && $this->bindStoredTransactionCredential($orders_id, $txid)
			    )
			{
				$transaction_credential = $this->getTransactionCredential($orders_id, $txid);
			}
			if ($transaction_credential === false) {
				$this->log("missing credential binding for transaction $txid / order $orders_id");
				return false;
			}

			if ($config === null) {
				$config = $this->getConfig();
			}
			$latest_applied_sequence = $this->getLatestAppliedTransactionStatusSequence($orders_id, $txid);
			if ($latest_applied_sequence === false) {
				return false;
			}

			do {
				$pending = array();
				$query = xtc_db_query("SELECT s.payone_txstatus_id
				                         FROM payone_txstatus s
				                         JOIN payone_txstatus_data d_txid
				                           ON d_txid.payone_txstatus_id = s.payone_txstatus_id
				                          AND d_txid.`key` = 'txid'
				                          AND d_txid.`value` = '".xtc_db_input($txid)."'
				                         JOIN payone_txstatus_data d_processed
				                           ON d_processed.payone_txstatus_id = s.payone_txstatus_id
				                          AND d_processed.`key` = '_modified_processed'
				                          AND d_processed.`value` = '0'
				                         JOIN payone_txstatus_data d_sequence
				                           ON d_sequence.payone_txstatus_id = s.payone_txstatus_id
				                          AND d_sequence.`key` = 'sequencenumber'
				                        WHERE s.orders_id = '".$orders_id."'
				                        ORDER BY CAST(d_sequence.`value` AS UNSIGNED), s.payone_txstatus_id");
				while ($row = xtc_db_fetch_array($query)) {
					$pending[] = (int)$row['payone_txstatus_id'];
				}

				foreach($pending as $pending_txstatus_id) {
					$txstatus = $this->getStoredTransactionStatus($pending_txstatus_id);
					if ($txstatus === false) {
						return false;
					}
					$status_credential = array(
						'portalid' => ((isset($txstatus['portalid'])) ? $txstatus['portalid'] : ''),
						'aid' => ((isset($txstatus['aid'])) ? $txstatus['aid'] : ''),
						'credential_hash' => ((isset($txstatus['_modified_credential_hash'])) ? $txstatus['_modified_credential_hash'] : ''),
					);
					if (!$this->transactionStatusCredentialMatches($transaction_credential, $status_credential)) {
						if (!$this->markTransactionStatusProcessed($pending_txstatus_id)) {
							return false;
						}
						$this->log("stored TxStatus credential mismatch for transaction $txid / order $orders_id");
						continue;
					}

					$event_hash = ((isset($txstatus['_modified_event_hash']))
						? (string)$txstatus['_modified_event_hash']
						: $this->getTransactionStatusEventHash($txstatus));
					$event_processed = $this->isTransactionStatusEventProcessed($pending_txstatus_id, $orders_id, $txid, $event_hash);
					if ($event_processed === null) {
						return false;
					}
					if ($event_processed === true) {
						if (!$this->markTransactionStatusProcessed($pending_txstatus_id)) {
							return false;
						}
						$this->log("ignored duplicate TxStatus event for transaction $txid / order $orders_id");
						continue;
					}

					$sequence = ((isset($txstatus['sequencenumber']) && ctype_digit((string)$txstatus['sequencenumber']))
						? (int)$txstatus['sequencenumber']
						: null);
					if ($sequence === null) {
						if (!$this->markTransactionStatusProcessed($pending_txstatus_id)) {
							return false;
						}
						$this->log("ignored TxStatus without valid sequence for transaction $txid / order $orders_id");
						continue;
					}
					// PAYONE can send different events with the same sequence number.
					if ($latest_applied_sequence !== null && $sequence < $latest_applied_sequence) {
						if (!$this->markTransactionStatusProcessed($pending_txstatus_id)) {
							return false;
						}
						$this->log("ignored obsolete TxStatus sequence $sequence for transaction $txid / order $orders_id");
						continue;
					}

					if (!$this->applyTransactionStatus($pending_txstatus_id, $txstatus, $config)) {
						$this->log("could not apply TxStatus $pending_txstatus_id for transaction $txid / order $orders_id");
						return false;
					}
					if ($latest_applied_sequence === null || $sequence > $latest_applied_sequence) {
						$latest_applied_sequence = $sequence;
					}
				}
			} while (count($pending) > 0);
			return true;
		} finally {
			$this->releaseTransactionStatusLock($orders_id, $txid);
		}
	}

	public function processPendingTransactionStatuses($limit = 50) {
		$limit = max(1, min(500, (int)$limit));
		$pending = array();
		$query = xtc_db_query("SELECT s.orders_id,
		                              d_txid.`value` AS txid,
		                              MIN(s.payone_txstatus_id) AS first_status_id
		                         FROM payone_txstatus s
		                         JOIN payone_txstatus_data d_txid
		                           ON d_txid.payone_txstatus_id = s.payone_txstatus_id
		                          AND d_txid.`key` = 'txid'
		                         JOIN payone_txstatus_data d_processed
		                           ON d_processed.payone_txstatus_id = s.payone_txstatus_id
		                          AND d_processed.`key` = '_modified_processed'
		                          AND d_processed.`value` = '0'
		                         JOIN payone_transactions t
		                           ON t.orders_id = s.orders_id
		                          AND t.txid = d_txid.`value`
		                     GROUP BY s.orders_id, d_txid.`value`
		                     ORDER BY first_status_id
		                        LIMIT ".$limit);
		while ($row = xtc_db_fetch_array($query)) {
			$pending[] = array(
				'orders_id' => (int)$row['orders_id'],
				'txid' => (string)$row['txid'],
			);
		}

		$config = $this->getConfig();
		foreach($pending as $transaction) {
			$this->processTransactionStatus($transaction['orders_id'], $transaction['txid'], $config);
		}
		return count($pending);
	}

	protected function processDeferredTransactionStatus($orders_id, $txid) {
		$this->processTransactionStatus($orders_id, $txid);
	}

	public function saveTransactionStatus($txstatus, $process = true) {
		$this->transaction_status_error = self::TRANSACTION_STATUS_ERROR_NONE;
		$required = array('reference', 'txid', 'txaction', 'key', 'portalid', 'aid', 'sequencenumber');
		foreach($required as $parameter) {
			if (!isset($txstatus[$parameter]) || !is_scalar($txstatus[$parameter]) || $txstatus[$parameter] === '') {
				$this->log("received TxStatus w/o required parameter $parameter!");
				return false;
			}
		}

		if (!ctype_digit((string)$txstatus['reference'])
		    || !ctype_digit((string)$txstatus['txid'])
		    || !ctype_digit((string)$txstatus['sequencenumber'])
		    || strlen((string)$txstatus['key']) !== 32
		    || !ctype_xdigit((string)$txstatus['key'])
		    )
		{
			$this->log('received TxStatus with invalid parameter format!');
			return false;
		}

		$orders_id = (int)$txstatus['reference'];
		$txid = (string)$txstatus['txid'];
		$transaction_query = xtc_db_query("SELECT payone_transactions_id
		                                     FROM payone_transactions
		                                    WHERE orders_id = '".$orders_id."'
		                                      AND txid = '".xtc_db_input($txid)."'
		                                    LIMIT 1");
		$transaction_exists = (xtc_db_num_rows($transaction_query) > 0);
		$config = $this->getConfig();
		$status_credential = false;
		if ($transaction_exists) {
			$transaction_credential = $this->getTransactionCredential($orders_id, $txid);
			if ($transaction_credential !== false) {
				// Keep callbacks valid after a key rotation by checking the credential bound to the transaction.
				$status_credential = $this->getTransactionStatusCredentialIdentity($txstatus);
				if (!$this->transactionStatusCredentialMatches($transaction_credential, $status_credential)) {
					$this->log("received TxStatus with credentials not assigned to transaction $txid / order $orders_id!");
					return false;
				}
			}
			if ($transaction_credential === false) {
				$status_credential = $this->getTransactionStatusCredential($txstatus, $config);
				if ($status_credential === false) {
					$this->log("received TxStatus with invalid credentials! TxStatus will not be processed.");
					return false;
				}
				if (!$this->saveTransactionCredentialIdentity($orders_id, $txid, $status_credential)) {
					$this->transaction_status_error = self::TRANSACTION_STATUS_ERROR_PERSISTENCE;
					$this->log("could not bind authenticated TxStatus credentials to transaction $txid / order $orders_id");
					return false;
				}
				$this->log("bound authenticated TxStatus credentials to legacy transaction $txid / order $orders_id");
			}
		} else {
			// an unanswered request keeps its credentials, a key rotated since then stays valid for it
			$request_credential = $this->readTransactionCredential($orders_id, '');
			if ($request_credential === null) {
				$this->transaction_status_error = self::TRANSACTION_STATUS_ERROR_PERSISTENCE;
				$this->log("could not read the request credentials of order $orders_id for TxStatus $txid");
				return false;
			}
			$status_credential = $this->getTransactionStatusCredentialIdentity($txstatus);
			if ($request_credential === false
			    || !$this->transactionStatusCredentialMatches($request_credential, $status_credential)
			    )
			{
				$status_credential = $this->getTransactionStatusCredential($txstatus, $config);
			}
			if ($status_credential === false) {
				$this->log("received TxStatus with invalid credentials! TxStatus will not be processed.");
				return false;
			}
		}

		$txstatus_id = $this->storeTransactionStatus($txstatus, $status_credential['credential_hash']);
		if ($txstatus_id === false) {
			$this->transaction_status_error = self::TRANSACTION_STATUS_ERROR_PERSISTENCE;
			$this->log("could not persist TxStatus for transaction $txid / order $orders_id");
			return false;
		}
		// an unanswered request learns its txid from this TxStatus
		if (!$transaction_exists) {
			$adopted_txid = $this->adoptUnansweredTransaction($orders_id);
			if ($adopted_txid === null) {
				// without TSOK PAYONE sends the TxStatus again, nothing else would retry the adoption
				$this->transaction_status_error = self::TRANSACTION_STATUS_ERROR_PERSISTENCE;
				$this->log("could not adopt TxStatus for transaction $txid / order $orders_id");
				return false;
			}
			if ($adopted_txid !== $txid) {
				$this->log("deferred TxStatus for transaction $txid / order $orders_id until the transaction is stored");
				return true;
			}
		}

		if ($process === true) {
			$this->processStoredTransactionStatus($txstatus_id, $config);
		}
		return true;
	}

	public function getTransactionStatusError() {
		return $this->transaction_status_error;
	}

	public function getTransactionStatus($orders_id, $applied_only = false) {
		// get metadata first
		$txstatus = array();
		$applied_join = '';
		$applied_where = '';
		if ($applied_only === true) {
			$processed_join = " LEFT JOIN payone_txstatus_data d_processed
			                     ON d_processed.payone_txstatus_id = s.payone_txstatus_id
			                    AND d_processed.`key` = '_modified_processed'";
			$applied_join = $processed_join." LEFT JOIN payone_txstatus_data d_applied
			                                  ON d_applied.payone_txstatus_id = s.payone_txstatus_id
			                                 AND d_applied.`key` = '_modified_applied'";
			$applied_where = " AND (d_applied.`value` = '1'
			                              OR (d_applied.payone_txstatus_data_id IS NULL
			                                  AND (d_processed.`value` = '1' OR d_processed.payone_txstatus_data_id IS NULL)))";
		}
		$txstatus_query = xtc_db_query("SELECT DISTINCT s.*
		                                  FROM payone_txstatus s
		                                  ".$applied_join."
		                                 WHERE s.orders_id = '".(int)$orders_id."'
		                                  ".$applied_where."
		                              ORDER BY s.payone_txstatus_id");
		while($txstatus_row = xtc_db_fetch_array($txstatus_query)) {
			$txstatus_row['data'] = array();
			$txstatus[] = $txstatus_row;
		}

		// get details
		foreach($txstatus as $idx => $txs) {
			$txstatusdata_query = xtc_db_query("SELECT * FROM `payone_txstatus_data` WHERE payone_txstatus_id = '".(int)$txs['payone_txstatus_id']."'");
			while($txsd_row = xtc_db_fetch_array($txstatusdata_query)) {
				if (strpos($txsd_row['key'], '_modified_') !== 0) {
					$txstatus[$idx]['data'][$txsd_row['key']] = $txsd_row['value'];
				}
			}
		}

		return $txstatus;
	}

	public function getCaptureData($orders_id) {
		// a transaction can be captured if it is "appointed"
		$capture_data = false; // i.e. cannot be captured
		$orders_data = $this->getOrdersData($orders_id);
		$known_transactions = array();
		foreach($orders_data['transactions'] as $transaction) {
			$known_transactions[(string)$transaction['txid']] = true;
		}
		foreach($this->getTransactionStatus($orders_id, true) as $tstatus) {
			if (isset($tstatus['data']['txaction']) 
			    && strtoupper($tstatus['data']['txaction']) == 'APPOINTED'
			    && isset($tstatus['data']['txid'])
			    && isset($known_transactions[(string)$tstatus['data']['txid']])
			    )
			{
				$capture_data = array(
					'txid' => $tstatus['data']['txid'],
					'price' => $tstatus['data']['price'],
					'portalid' => $tstatus['data']['portalid'],
					'aid' => $tstatus['data']['aid'],
					'currency' => $tstatus['data']['currency'],
					'sequencenumber' => $tstatus['data']['sequencenumber'],
				);
			}
		}

		return $capture_data;
	}

	protected function _getNextSequencenumber($txid) {
		$query = "SELECT MAX(CAST(d_sequence.`value` AS UNSIGNED)) AS max_sequence
			            FROM payone_txstatus s
			            JOIN payone_txstatus_data d_txid
			              ON d_txid.payone_txstatus_id = s.payone_txstatus_id
			             AND d_txid.`key` = 'txid'
			             AND d_txid.`value` = '".xtc_db_input($txid)."'
			            JOIN payone_txstatus_data d_sequence
			              ON d_sequence.payone_txstatus_id = s.payone_txstatus_id
			             AND d_sequence.`key` = 'sequencenumber'
			       LEFT JOIN payone_txstatus_data d_processed
			              ON d_processed.payone_txstatus_id = s.payone_txstatus_id
			             AND d_processed.`key` = '_modified_processed'
			       LEFT JOIN payone_txstatus_data d_applied
			              ON d_applied.payone_txstatus_id = s.payone_txstatus_id
			             AND d_applied.`key` = '_modified_applied'
			           WHERE d_applied.`value` = '1'
			              OR (d_applied.payone_txstatus_data_id IS NULL
			                  AND (d_processed.`value` = '1' OR d_processed.payone_txstatus_data_id IS NULL))";
		$result = xtc_db_query($query);
		$row = xtc_db_fetch_array($result);
		return ((int)$row['max_sequence'] + 1);
	}

	protected function getTransactionRequestError($message) {
		$this->log($message);
		return new Payone_Api_Response_Error(array(
			'status' => 'ERROR',
			'errorcode' => 'CONFIGURATION',
			'errormessage' => $message,
			'customermessage' => $message,
		));
	}

  protected function _getInvoicingTransaction($data) {
    global $order;
    
    $this->amount = 0;
    $this->order = $order;
    $this->invtrans = new Payone_Api_Request_Parameter_Invoicing_Transaction();
    
    $p = 0;
    $products = array();
    for ($i = 0, $n = sizeof($this->order->products); $i < $n; $i ++) {
      foreach ($data['positions'] as $position) {
        if ($this->order->products[$i]['opid'] == $position['pid']) {
          $products[$p] = $this->order->products[$i];
          if ($this->order->products[$i]['qty'] >= $position['qty']) {
            $products[$p]['qty'] = $position['qty'];
          }
          $this->amount += $products[$p]['qty'] * $products[$p]['price'];
          $p ++;
        }
      }
    }
		$this->_getInvoicingTransaction_products($products);
		
		$p = 0;
		$totaldata = array('data' => array());
		for ($i = 0, $n = sizeof($this->order->totals); $i < $n; $i ++) {
      foreach ($data['totals'] as $total) {
        if ($this->order->totals[$i]['class'] == $total['class']) {
          $totaldata['data'][$p] = array('TITLE' => $this->order->totals[$i]['title'],
                                         'TEXT' => $this->order->totals[$i]['text'],
                                         'VALUE' => $this->order->totals[$i]['value'],
                                         'CLASS' => $this->order->totals[$i]['class'],
                                         );
          $this->amount += $totaldata['data'][$p]['VALUE'];
          $p ++;
        }
      }		
		}
		$this->_getInvoicingTransaction_totals($totaldata);
				
		return $this->invtrans;
  }
  
  public function _getInvoicingTransaction_products($products) {
		foreach($products as $product) {
			$item = new Payone_Api_Request_Parameter_Invoicing_Item();
			$item->setIt('goods');
			$item->setId($product['id']);
			$item->setPr(round($product['price'], 2));
			$item->setNo($product['qty']);
			$item->setDe($product['name']);
			$item->setVa(round($product['tax'], 2));
			$this->invtrans->addItem($item);
		}  
  }

  public function _getInvoicingTransaction_totals($totaldata) {
		foreach($totaldata['data'] as $td) {
		  switch ($td['CLASS']) {
		    case 'ot_shipping':
				  $item = new Payone_Api_Request_Parameter_Invoicing_Item();
          $item->setIt('shipment');
          $item->setId('SHIPMENT');
          $item->setPr(round($td['VALUE'], 2));
          $item->setNo(1);
          $item->setDe(strip_tags($td['TITLE']));
          $item->setVa($this->_get_order_total_tax('MODULE_SHIPPING_', $this->order->info['shipping_class']));
          $this->invtrans->addItem($item);
          break;
          
				case 'ot_payment':
				  $item = new Payone_Api_Request_Parameter_Invoicing_Item();
				  if ($td['VALUE'] > 0) {
            $item->setIt('handling');
            $item->setId('HANDLING');
          } else {
            $item->setIt('voucher');
            $item->setId('VCHRDSCNT');
          }
          $item->setPr(round($td['VALUE'], 2));
          $item->setNo(1);
          $item->setDe(strip_tags($td['TITLE']));
          $item->setVa(0);
          $this->invtrans->addItem($item);
          break;
          
        case 'ot_coupon':
        case 'ot_discount':
        case 'ot_gv':
        case 'ot_ps_fee':
        case 'ot_loworderfee':
        case 'ot_cod_fee':
        case 'ot_shippingfee':
				  $item = new Payone_Api_Request_Parameter_Invoicing_Item();
				  if ($td['VALUE'] > 0) {
            $item->setIt('handling');
            $item->setId('HANDLING');
          } else {
            $item->setIt('voucher');
            $item->setId('VCHRDSCNT');
          }
          $item->setPr(round($td['VALUE'], 2));
          $item->setNo(1);
          $item->setDe(strip_tags($td['TITLE']));
          $item->setVa($this->_get_order_total_tax('MODULE_ORDER_TOTAL_', $td['CLASS']));
          $this->invtrans->addItem($item);
          break;
			}
		}    
  }

  protected function _get_order_total_tax($path, $type) {
  
    require_once (DIR_FS_INC.'xtc_get_tax_rate.inc.php');

    if (!isset($this->order->customer['zone_id'])) {
      $customers_info = $this->_get_customers_infos($this->order->customer['id'], $this->order->delivery['country_iso_2'], ((isset($this->order->info['orders_id'])) ? $this->order->info['orders_id'] : 0));
    } else {
      $customers_info = array('country_id' => $this->order->customer['country']['id'],
                              'zone_id' => $this->order->customer['zone_id']);
    }
        
    $class = explode('_', $type);
    if (defined(strtoupper($path.$class[0].'_TAX_CLASS'))) {
      return xtc_get_tax_rate(constant(strtoupper('MODULE_SHIPPING_'.$class[0].'_TAX_CLASS')), $customers_info['country_id'], $customers_info['zone_id']);
    } else {
      return '0';
    }
  }

  protected function _get_customers_infos($customers_id, $delivery_country_iso_code_2, $orders_id = 0) {
    $countries_query = xtc_db_query("SELECT c.countries_id
                                      FROM  " . TABLE_COUNTRIES . " c
                                     WHERE c.countries_iso_code_2  = '" . $delivery_country_iso_code_2 . "'");
    $countries = xtc_db_fetch_array($countries_query);

    $zone_id = '';
    if ($countries['countries_id'] > 0) {
      $zones_query = xtc_db_query("SELECT z.zone_id
                                      FROM " . TABLE_ORDERS . " o,
                                           " . TABLE_ZONES . " z
                                     WHERE ".(($orders_id > 0) ? "o.orders_id = '".(int)$orders_id."'" : "o.customers_id = '".(int)$customers_id."'")."
                                       AND z.zone_country_id = '" . $countries['countries_id'] . "'
                                       AND z.zone_name = o.delivery_state");
      $zones = xtc_db_fetch_array($zones_query);
      $zone_id = $zones['zone_id'];
    }

    $customers_info_array = array('country_id' => $countries['countries_id'],
                                  'zone_id' => $zone_id
                                  );

    return $customers_info_array;
  }

	public function captureAmount($data) {
		$this->log("capturing transaction ".((isset($data['txid'])) ? $data['txid'] : 'unknown'));

		if (!isset($data['oID'], $data['txid'])
		    || !is_scalar($data['oID'])
		    || !is_scalar($data['txid'])
		    || !ctype_digit((string)$data['oID'])
		    || !ctype_digit((string)$data['txid'])
		    )
		{
			return $this->getTransactionRequestError('Invalid PAYONE capture transaction data');
		}
		$global_config = $this->getTransactionGlobalConfig((int)$data['oID'], (string)$data['txid']);
		if ($global_config === false) {
			return $this->getTransactionRequestError('No configured PAYONE credentials match the capture transaction');
		}

		$standard_parameters = $this->getStandardParameters('capture', $global_config);
		unset($standard_parameters['responsetype']);
		unset($standard_parameters['successurl']);
		unset($standard_parameters['errorurl']);
		unset($standard_parameters['hash']);
		
		$request_parameters = array(
			'aid' => $global_config['subaccount_id'],
			'key' => $global_config['key'],
		);
		$params = array_merge($standard_parameters, $request_parameters);

		$builder = new Payone_Builder($this->getPayoneConfig());
		$service = $builder->buildServicePaymentCapture();

		$request = new Payone_Api_Request_Capture($params);
		$request->setTxid($data['txid']);
		$request->setPortalid($global_config['portal_id']);
		$request->setSequencenumber($this->_getNextSequencenumber($data['txid']));
		$request->setCurrency($data['currency']);
    
    if (isset($data['positions'])) {
		  $request->setInvoicing($this->_getInvoicingTransaction($data));
		  $request->setAmount(round($this->amount, 2));
		} else {
		  $request->setAmount(round($data['amount'], 2));
		}
		
		$response = $service->capture($request);
    
    if ($response instanceof Payone_Api_Response_Capture_Approved) {
      $this->log("SUCCESS capture response ".$response->getStatus());
    } else if ($response instanceof Payone_Api_Response_Error) {
      $this->log("ERROR capture response ".$response->getStatus());
    }
    		
		return $response;
	}

	public function refundAmount($data) {
		$this->log("refunding transaction ".((isset($data['txid'])) ? $data['txid'] : 'unknown'));
		
		if (!isset($data['oID'], $data['txid'])
		    || !is_scalar($data['oID'])
		    || !is_scalar($data['txid'])
		    || !ctype_digit((string)$data['oID'])
		    || !ctype_digit((string)$data['txid'])
		    )
		{
			return $this->getTransactionRequestError('Invalid PAYONE refund transaction data');
		}
		$global_config = $this->getTransactionGlobalConfig((int)$data['oID'], (string)$data['txid']);
		if ($global_config === false) {
			return $this->getTransactionRequestError('No configured PAYONE credentials match the refund transaction');
		}
		
		$standard_parameters = $this->getStandardParameters('debit', $global_config);
		unset($standard_parameters['responsetype']);
		unset($standard_parameters['successurl']);
		unset($standard_parameters['errorurl']);
		unset($standard_parameters['hash']);
		
		$request_parameters = array(
			'aid' => $global_config['subaccount_id'],
			'key' => $global_config['key'],
		);
		$params = array_merge($standard_parameters, $request_parameters);
		
		$builder = new Payone_Builder($this->getPayoneConfig());
		$service = $builder->buildServicePaymentDebit();
		
		$request = new Payone_Api_Request_Debit($params);
		$request->setCurrency($data['currency']);
		$request->setSequencenumber($this->_getNextSequencenumber($data['txid']));
		$request->setTxid($data['txid']);

    if (isset($data['positions'])) {
		  $request->setInvoicing($this->_getInvoicingTransaction($data));
		  $request->setAmount((round($this->amount, 2) * (-1)));
		} else {
		  $request->setAmount((round($data['amount'], 2) * (-1)));
		}
		
		if (false && !empty($data['bankaccount'])) {
			$payment = new Payone_Api_Request_Parameter_Refund_PaymentMethod_BankAccount();
			$payment->setBankaccount($data['bankaccount']);
			$payment->setBankbranchcode($data['bankbranchcode']);
			$payment->setBankcheckdigit($data['bankcheckdigit']);
			$payment->setBankcode($data['bankcode']);
			$payment->setBankcountry($data['bankcountry']);
			$request->setPayment($payment);
		}
		
		$response = $service->debit($request);
		
    if ($response instanceof Payone_Api_Response_Debit_Approved) {
      $this->log("SUCCESS refunding response ".$response->getStatus());
    } else if ($response instanceof Payone_Api_Response_Error) {
      $this->log("ERROR refunding response ".$response->getStatus());
    }
		
		return $response;
	}

	public function getBillToCountry() {
		if (!(isset($_SESSION['billto']) && is_numeric($_SESSION['billto']))) {
			return '';
		}
		$ab_id = $_SESSION['billto'];
		$customer_id = $_SESSION['customer_id'];
		$query = "SELECT ab.*, 
		                 c.* 
		            FROM ".TABLE_ADDRESS_BOOK." ab 
		       left join ".TABLE_COUNTRIES." c 
		                 on c.countries_id = ab.entry_country_id
			         WHERE ab.address_book_id = '".(int)$ab_id."' 
			           AND ab.customers_id = '".(int)$customer_id."'";
		$result = xtc_db_query($query);
		$country = '';
		while($row = xtc_db_fetch_array($result)) {
			$country = $row['countries_iso_code_2'];
		}
		return $country;
	}

	public function getClearingData($orders_id) {
		$result = xtc_db_query("SELECT * FROM `payone_clearingdata` WHERE `orders_id` = '".(int)$orders_id."'");
		$cd = false;
		while($row = xtc_db_fetch_array($result)) {
			$cd = $row;
		}
		return $cd;
	}

	public function addressCheck($ab_id, $checktype = 'BA') {
		$global_config = $this->getConfig('global');
		$config = $this->getConfig('address_check');
		$cdata = $this->_getAddressBookEntry($ab_id);

		if ($cdata === false) {
			throw new Exception('invalid address book entry');
		}

		$standard_parameters = $this->getStandardParameters();
		$builder = new Payone_Builder($this->getPayoneConfig());
		$service = $builder->buildServiceVerificationAddressCheck();
		$requestData = array(
			'key' => $global_config['key'],
			'addresschecktype' => $checktype, // BA|PE|NO (basic | person | no)
		);
		$addressData = array(
			'firstname' => $cdata['entry_firstname'],
			'lastname' => $cdata['entry_lastname'],
			'company' => $cdata['entry_company'],
			'street' => $cdata['entry_street_address'],
			'zip' => $cdata['entry_postcode'],
			'city' => $cdata['entry_city'],
			'country' => $cdata['countries_iso_code_2'],
			'birthday' => ((!empty($cdata['dob_date'])) ? date('Ymd', strtotime($cdata['dob_date'])) : ''),
			'telephonenumber' => $cdata['customers_telephone'],
		);
		$address_hash = md5(implode('', $addressData));
		$response = $this->_retrieveCachedAddressCheckResponse($address_hash);
		if ($response == false) {
			$this->log("addressCheck cache miss");
			$requestData = array_merge($standard_parameters, $requestData, $addressData);
			$request = new Payone_Api_Request_AddressCheck($requestData);
			$this->log("addressCheck hash: ".$address_hash."\n");
			$this->log("addressCheck request");
			$response = $service->check($request);
			$this->log("addressCheck response ".$response->getStatus());
		} else {
			$this->log("addressCheck cache hit");
		}
		if ($response instanceof Payone_Api_Response_AddressCheck_Valid || $response instanceof Payone_Api_Response_AddressCheck_Invalid) {
			$this->_storeAddressCheckResponse($response, $ab_id, $address_hash);
		}
		
    return $response;
	}

	protected function _retrieveCachedAddressCheckResponse($address_hash) {
		$config = $this->getConfig('address_check');
		$cache_days = $config['validity'];
		$query = "SELECT * 
		            FROM `payone_ac_cache` 
		           WHERE address_hash = '".xtc_db_input($address_hash)."' 
		             AND received >= DATE_SUB(NOW(), INTERVAL ".(int)$cache_days." DAY)";
		$cached_response = false;
		$result = xtc_db_query($query);
		while($row = xtc_db_fetch_array($result)) {
			if (empty($row['errorcode'])) {
				$cached_response = new Payone_Api_Response_AddressCheck_Valid($row);
			}
			else {
				$cached_response = new Payone_Api_Response_AddressCheck_Invalid($row);
			}
		}
		return $cached_response;
	}

	protected function _storeAddressCheckResponse($response, $ab_id, $address_hash) {
		if ($response instanceof Payone_Api_Response_AddressCheck_Valid) {
			$sql_data_array = array(
				'address_hash' => $address_hash,
				'address_book_id' => (int)$ab_id,
				'secstatus' => (int)$response->getSecstatus(),
				'status' => $response->getStatus(),
				'personstatus' => $response->getPersonstatus(),
				'street' => $response->getStreet(),
				'streetname' => $response->getStreetname(),
				'streetnumber' => $response->getStreetnumber(),
				'zip' => $response->getZip(),
				'city' => $response->getCity(),
			);
		}
		else if ($response instanceof Payone_Api_Response_AddressCheck_Invalid) {
			$sql_data_array = array(
				'address_hash' => $address_hash,
				'address_book_id' => (int)$ab_id,
				'secstatus' => (int)$response->getSecstatus(),
				'status' => $response->getStatus(),
				'errorcode' => $response->getErrorcode(),
				'errormessage' => $response->getErrormessage(),
				'customermessage' => $response->getCustomerMessage(),
			);
		}
		
		xtc_db_query("DELETE FROM `payone_ac_cache` WHERE address_hash = '".xtc_db_input($address_hash)."'");
		xtc_db_perform('payone_ac_cache', $sql_data_array);
	}

	public function scoreCustomer($ab_id) {
		$global_config = $this->getConfig('global');
		$config = $this->getConfig('credit_risk');
		$cdata = $this->_getAddressBookEntry($ab_id);

		if ($cdata === false) {
			throw new Exception('invalid address book entry');
		}

		switch($config['typeofcheck']) {
			case 'iscorehard':
				$scoretype = 'IH';
				break;
			case 'iscoreall':
				$scoretype = 'IA';
				break;
			case 'iscorebscore':
				$scoretype = 'IB';
				break;
			default:
				$scoretype = 'IH';
		}

		$standard_parameters = $this->getStandardParameters();
		$builder = new Payone_Builder($this->getPayoneConfig());
		$service = $builder->buildServiceVerificationConsumerscore();
		$requestData = array(
			'key' => $global_config['key'],
			'addresschecktype' => 'NO', // BA|PE|NO (basic | person | no)
			'consumerscoretype' => $scoretype, // IH|IA|IB (hart | alle | alle+boni)
		);
		$addressData = array(
			'firstname' => $cdata['entry_firstname'],
			'lastname' => $cdata['entry_lastname'],
			'company' => $cdata['entry_company'],
			'street' => $cdata['entry_street_address'],
			'zip' => $cdata['entry_postcode'],
			'city' => $cdata['entry_city'],
			'country' => $cdata['countries_iso_code_2'],
			'birthday' => ((!empty($cdata['dob_date'])) ? date('Ymd', strtotime($cdata['dob_date'])) : ''),
			'telephonenumber' => $cdata['customers_telephone'],
		);
		$address_hash = md5(implode('', $addressData));
		$response = $this->_retrieveCachedCreditRiskResponse($address_hash, $scoretype);
		if ($response == false) {
			$this->log("creditRisk cache miss");
			$requestData = array_merge($standard_parameters, $requestData, $addressData);
			$request = new Payone_Api_Request_Consumerscore($requestData);
			$this->log("scoreCustomer request");
			$response = $service->score($request);
			$this->log("scoreCustomer response ".$response->getStatus());
		}
		else {
			$this->log("creditRisk cache hit");
		}
		if ($response instanceof Payone_Api_Response_Consumerscore_Valid || $response instanceof Payone_Api_Response_Consumerscore_Invalid) {
			$this->_storeCreditRiskResponse($response, $ab_id, $address_hash, $scoretype);
			return $response;
		}
		else {
			return false;
		}
	}

	protected function _retrieveCachedCreditRiskResponse($address_hash, $scoretype) {
		$config = $this->getConfig('credit_risk');
		$cache_days = $config['validity'];
		$query = "SELECT * 
		            FROM `payone_cr_cache` 
		           WHERE address_hash = '".xtc_db_input($address_hash)."' 
		             AND `scoretype` = '".xtc_db_input($scoretype)."' 
		             AND `received` >= DATE_SUB(NOW(), INTERVAL ".(int)$cache_days." DAY)";
		$cached_response = false;
		$result = xtc_db_query($query);
		while($row = xtc_db_fetch_array($result)) {
			if (empty($row['errorcode'])) {
				$cached_response = new Payone_Api_Response_Consumerscore_Valid($row);
			}
			else {
				$cached_response = new Payone_Api_Response_Consumerscore_Invalid($row);
			}
		}
		return $cached_response;
	}

	protected function _storeCreditRiskResponse($response, $ab_id, $address_hash, $scoretype) {
		if ($response instanceof Payone_Api_Response_Consumerscore_Valid) {
			$sql_data_array = array(
				'address_hash' => $address_hash,
				'address_book_id' => (int)$ab_id,
				'scoretype' => $scoretype,
				'secstatus' => (int)$response->getSecstatus(),
				'status' => $response->getStatus(),
				'score' => $response->getScore(),
				'scorevalue' => $response->getScorevalue(),
				'secscore' => $response->getSecscore(),
				'personstatus' => $response->getPersonstatus(),
				'firstname' => $response->getFirstname(),
				'lastname' => $response->getLastname(),
				'street' => $response->getStreet(),
				'streetname' => $response->getStreetname(),
				'streetnumber' => $response->getStreetnumber(),
				'zip' => $response->getZip(),
				'city' => $response->getCity(),
			);
		}
		else if ($response instanceof Payone_Api_Response_Consumerscore_Invalid) {
			$sql_data_array = array(
				'address_hash' => $address_hash,
				'address_book_id' => (int)$ab_id,
				'scoretype' => $scoretype,
				'secstatus' => (int)$response->getSecstatus(),
				'status' => $response->getStatus(),
				'errorcode' => $response->getErrorcode(),
				'errormessage' => $response->getErrormessage(),
				'customermessage' => $response->getCustomerMessage(),
			);
		}

		xtc_db_query("DELETE FROM `payone_cr_cache` WHERE address_hash = '".xtc_db_input($address_hash)."'");
		xtc_db_perform('payone_cr_cache', $sql_data_array);
	}

	public function getLogsCount($mode, $date_start = null, $date_end = null, $search = null) {
	  if ($this->checkConfig() === false) {
	    return 0;
	  }
		$table = (($mode == 'api') ? 'payone_api_log' : 'payone_transactions_log');
		$query = "SELECT COUNT(*) AS logs_count
		            FROM ".$table." l
		       LEFT JOIN ".TABLE_ORDERS." o
		                 ON o.customers_id = l.customers_id AND l.customers_id > 0";
		
		if ($date_start !== null && $date_end !== null) {
			$query .= " WHERE l.date_created BETWEEN '".date('Y-m-d 00:00:00', ($date_start))."' AND '".date('Y-m-d 23:59:59', ($date_end))."'";
		}
		
		if ($search != null) {
		  if (stripos($query, 'WHERE') === false) {
		    $query .= " WHERE ";
		  } else {
		    $query .= " AND ";
		  }
		  $query .= " (l.event_id LIKE '%".xtc_db_input($search)."%' OR o.customers_name LIKE '%".xtc_db_input($search)."%')";
		}
		
		$query .= " GROUP BY event_id";
		
		$result = xtc_db_query($query);
		
		$count = 0;
		while ($row = xtc_db_fetch_array($result)) {
		  $count += 1;
		}

		return $count;
	}

	public function getLogs($mode, $limit, $offset, $date_start = null, $date_end = null, $search = null) {
	  if ($this->checkConfig() === false) {
	    return array();
	  }
		$table = (($mode == 'api') ? 'payone_api_log' : 'payone_transactions_log');
		$query = "SELECT l.event_id, 
		                 l.date_created, 
		                 l.customers_id, 
		                 o.customers_name
		            FROM ".$table." l
			     LEFT JOIN ".TABLE_ORDERS." o 
			               ON o.customers_id = l.customers_id AND l.customers_id > 0 ";

		if ($date_start !== null && $date_end !== null) {
			$query .= "WHERE l.date_created BETWEEN '".date('Y-m-d 00:00:00', ($date_start))."' AND '".date('Y-m-d 23:59:59', ($date_end))."' ";
		}

		if ($search != null) {
		  if (stripos($query, 'WHERE') === false) {
		    $query .= " WHERE ";
		  } else {
		    $query .= " AND ";
		  }
		  $query .= " (l.event_id LIKE '%".xtc_db_input($search)."%' OR o.customers_name LIKE '%".xtc_db_input($search)."%')";
		}

		$query .= "GROUP BY l.event_id 
		           ORDER BY l.date_created ASC 
		           LIMIT ".$limit." OFFSET ".$offset;
		
		$result = xtc_db_query($query);
		$logs = array();
		while($row = xtc_db_fetch_array($result)) {
			$logs[] = $row;
		}
		
		return $logs;
	}

	public function getLogData($mode, $event_id) {
		$table = (($mode == 'api') ? 'payone_api_log' : 'payone_transactions_log');
		$query = xtc_db_query("SELECT * FROM ".$table." WHERE event_id = ".(int)$event_id." ORDER BY log_count");
		$data = array();
		while($row = xtc_db_fetch_array($query)) {
			$row['message'] = $this->_splitLogMessage($row['message']);
			$data[] = $row;
		}
		return $data;
	}

	protected function _splitLogMessage($message) {
		$parts = explode('|', $message);
		$message = array();
		foreach($parts as $part) {
			list($name, $value) = explode('=', $part);
			$message[$name] = $value;
		}
		return $message;
	}

  public function build_html($template, $content) {
    $module_smarty = new Smarty();
    $module_smarty->template_dir = DIR_FS_EXTERNAL.'payone/templates/';

    $module_smarty->assign('language', $_SESSION['language']);
    $module_smarty->assign('content_data', $content);

    $module_smarty->caching = 0;
    $module = $module_smarty->fetch($template);
    
    return $module;
  }
}
