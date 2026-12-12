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

require_once (DIR_FS_EXTERNAL.'payone/classes/PayoneModified.php');
require_once (DIR_FS_EXTERNAL.'payone/lang/'.$_SESSION['language'].'.php');

class PayonePayment {

	var $code;
	var $title;
	var $description;
	var $sort_order;
	var $enabled;
	var $info;
	var $form_action_url;
	var $tmpOrders = true;
	var $tmpStatus;
	var $order_status;
  var $_check;

	var $payone;
	var $config;
	var $pg_config;
	var $global_config;
  var $personal_data;
  var $delivery_data;
  var $payment_method;
  var $service;
  var $request;
  var $response;
  var $request_sent;
	
	function __construct() {
		global $order, $PHP_SELF;

		!empty($this->code) OR $this->code = 'payone';
		$this->title = ((defined('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_TITLE')) ? constant('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_TITLE') : ''); 
		$this->description = ((defined('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_DESCRIPTION')) ? constant('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_DESCRIPTION').((defined('RUN_MODE_ADMIN')) ? MODULE_PAYMENT_PAYONE_LP : '') : ''); 
		$this->sort_order = ((defined('MODULE_PAYMENT_'.strtoupper($this->code).'_SORT_ORDER')) ? constant('MODULE_PAYMENT_'.strtoupper($this->code).'_SORT_ORDER') : '');
		$this->enabled = ((defined('MODULE_PAYMENT_'.strtoupper($this->code).'_STATUS') && constant('MODULE_PAYMENT_'.strtoupper($this->code).'_STATUS') == 'True') ? true : false);
		$this->info = ((defined('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_INFO')) ? constant('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_INFO') : ''); 

		$this->payone = new PayoneModified();
		if ($this->check() > 0) {
			if ($this->payone->prepareTransactionStatusSupport(true) !== true) {
				$this->payone->log("PAYONE transaction status support is not available for module $this->code");
				$this->enabled = false;
			}
			$this->config = $this->payone->getConfig();
      $this->tmpStatus = (int) ((isset($this->config['orders_status'])) ? $this->config['orders_status']['tmp'] : -1);
  		$this->order_status = (int) ((isset($this->config['orders_status'])) ? $this->config['orders_status']['paid'] : -1);

      if (strpos(basename($PHP_SELF), 'checkout') !== false) {
        $this->pg_config = $this->config[$this->_getActiveGenreIdentifier()];
        $this->global_config = $this->pg_config['global_override'] == 'true' ? $this->pg_config['global'] : $this->config['global'];
      }
      
      if (!defined('RUN_MODE_ADMIN') && is_object($order)) {        
        $this->update_status();
      }
		}
	}
	
	function _updateOrdersStatus($orders_id, $txid, $txaction, $comment = '') {
		if (in_array($txaction, $this->payone->getStatusNames())) {
		  $orders_query = xtc_db_query("SELECT *
		                                  FROM ".TABLE_ORDERS."
		                                 WHERE orders_id = '".(int)$orders_id."'");
		  $orders = xtc_db_fetch_array($orders_query);
		  $orders_status_id = $orders['orders_status'];
		  if (isset($this->config['orders_status'][$txaction])
		      && $this->config['orders_status'][$txaction] > 0
		      )
		  {
		    $orders_status_id = $this->config['orders_status'][$txaction];
		  }
		  $sql_data_orders_array = array('orders_status' => $orders_status_id,
		                                 'last_modified' => 'now()');
		  xtc_db_perform(TABLE_ORDERS, $sql_data_orders_array, 'update', "orders_id = '".(int)$orders_id."'");
		                            
      $sql_data_array = array('orders_id' => (int)$orders_id,
                              'orders_status_id' => $orders_status_id,
                              'date_added' => 'now()',
                              'customer_notified' => '0',
                              'comments' => xtc_db_input($comment),
                              'comments_sent' => '0'
                              );
      xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array);
		}
	}

	// an approved checkout must not leave the order on the invisible tmp status
	function _liftHiddenOrdersStatus($orders_id) {
		$orders_id = (int)$orders_id;
		if ($orders_id < 1) {
			return;
		}

		$hidden_query = xtc_db_query("SELECT o.orders_status
		                                FROM ".TABLE_ORDERS." o
		                               WHERE o.orders_id = '".$orders_id."'
		                                 AND o.orders_status NOT IN (SELECT s.orders_status_id
		                                                               FROM ".TABLE_ORDERS_STATUS." s)");
		if (xtc_db_num_rows($hidden_query) < 1) {
			return;
		}

		// a configured status can point to a row that was deleted in the meantime
		$valid_orders_status = array();
		$orders_status_query = xtc_db_query("SELECT DISTINCT orders_status_id
		                                       FROM ".TABLE_ORDERS_STATUS);
		while ($orders_status = xtc_db_fetch_array($orders_status_query)) {
			$valid_orders_status[(int)$orders_status['orders_status_id']] = true;
		}

		$orders_status_id = 0;
		$transactions_query = xtc_db_query("SELECT status
		                                      FROM payone_transactions
		                                     WHERE orders_id = '".$orders_id."'
		                                  ORDER BY payone_transactions_id DESC");
		while ($transaction = xtc_db_fetch_array($transactions_query)) {
			$txaction = strtolower((string)$transaction['status']);
			$mapped_status_id = ((isset($this->config['orders_status'][$txaction])) ? (int)$this->config['orders_status'][$txaction] : 0);
			if ($mapped_status_id > 0 && isset($valid_orders_status[$mapped_status_id])) {
				$orders_status_id = $mapped_status_id;
				break;
			}
		}

		if ($orders_status_id < 1) {
			$orders_status_id = (int)DEFAULT_ORDERS_STATUS_ID;
		}

		// without a valid target the order keeps the tmp status instead of moving to the next invisible one
		if ($orders_status_id < 1 || !isset($valid_orders_status[$orders_status_id])) {
			$this->payone->log("no valid orders status to lift orders_id ".$orders_id);
			return;
		}

		// a transaction status can set a real status in parallel, so check the status again
		$update_query = xtc_db_query("UPDATE ".TABLE_ORDERS."
		                                 SET orders_status = '".$orders_status_id."',
		                                     last_modified = now()
		                               WHERE orders_id = '".$orders_id."'
		                                 AND orders_status NOT IN (SELECT s.orders_status_id
		                                                             FROM ".TABLE_ORDERS_STATUS." s)");
		if ($update_query === false || xtc_db_affected_rows() < 1) {
			return;
		}

		$this->payone->log("hidden orders status for orders_id ".$orders_id." lifted to ".$orders_status_id);

		// the history entry belongs to the status the order still carries, not to an overtaken one
		xtc_db_query("INSERT INTO ".TABLE_ORDERS_STATUS_HISTORY." (orders_id,
		                                                          orders_status_id,
		                                                          date_added,
		                                                          customer_notified,
		                                                          comments,
		                                                          comments_sent)
		                   SELECT o.orders_id,
		                          o.orders_status,
		                          now(),
		                          '0',
		                          '".xtc_db_input(STATUS_UPDATED_BY_PAYONE)."',
		                          '0'
		                     FROM ".TABLE_ORDERS." o
		                    WHERE o.orders_id = '".$orders_id."'
		                      AND o.orders_status = '".$orders_status_id."'");
	}

	function _checkRequirements() {
		$out = @constant('MODULE_PAYMENT_'.strtoupper($this->code).'_SYSTEM_REQUIREMENTS').':<br>';
		if (defined('DIR_WS_ADMIN') && strpos($_SERVER['REQUEST_URI'], constant('DIR_WS_ADMIN')) !== false) {
			$has_curl = in_array('curl', get_loaded_extensions());
			$out .= "cURL: ". ($has_curl ? '<span style="color:green">'.@constant('MODULE_PAYMENT_'.strtoupper($this->code).'_OK').'</span>' : '<span style="color:red">'.@constant('MODULE_PAYMENT_'.strtoupper($this->code).'_MISSING').'</span><br>');
		}
		return $out;		
	}
	
	function update_status() {
		global $order;
    
    if (strpos($_SESSION['shipping']['id'], 'selfpickup') !== false
        && $this->code == 'payone_cod'
        )
    {
      $this->enabled = false;
    }
		
		if (($this->enabled == true) && (defined('MODULE_PAYMENT_'.strtoupper($this->code).'_ZONE') && (int)constant('MODULE_PAYMENT_'.strtoupper($this->code).'_ZONE') > 0)) {
			$check_flag = false;
			$check_query = xtc_db_query("SELECT zone_id 
			                               FROM ".TABLE_ZONES_TO_GEO_ZONES." 
			                              WHERE geo_zone_id = '".constant('MODULE_PAYMENT_'.strtoupper($this->code).'_ZONE')."' 
			                                AND zone_country_id = '".$order->billing['country']['id']."' 
			                           ORDER BY zone_id");
			while ($check = xtc_db_fetch_array($check_query)) {
				if ($check['zone_id'] < 1) {
					$check_flag = true;
					break;
				}
				elseif ($check['zone_id'] == $order->billing['zone_id']) {
					$check_flag = true;
					break;
				}
			}

			if ($check_flag == false) {
				$this->enabled = false;
			}
		}
	}
	
	function javascript_validation() {
		return false;
	}

	function _getActiveGenreIdentifier() {
		$available_genres = $this->payone->getAvailablePaymentGenres();
		$active_genre = false;
		foreach($available_genres as $identifier => $ag) {
			if ($ag['genre'] == $this->payone_genre) {
				$active_genre = $identifier;
			}
		}
		return $active_genre;
	}

	function _addressesAreValidated() {
		if ($this->config['address_check']['active'] == 'true') {
		  $addresses_are_validated = ($this->payone->getAddressHash($_SESSION['billto']) == $_SESSION['payone_ac_billing_hash'] 
		                              && $this->payone->getAddressHash($_SESSION['sendto']) == $_SESSION['payone_ac_delivery_hash']);
		}
		else {
			// address check is inactive, treat addresses as validated
			$addresses_are_validated = true;
		}
		return $addresses_are_validated;
	}

  function _credit_risk_check() {
    global $smarty, $breadcrumb, $request_type;
    
    $active_genre = $this->_getActiveGenreIdentifier();
        
    require_once (DIR_FS_EXTERNAL.'payone/classes/PayoneCreditRisk.php');
    $payone_cr = new PayoneCreditRisk($this->code);
  
    // do check
    if (isset($_POST['p1crcheck']) || $this->config['credit_risk']['confirmation']['active'] == 'false') {    
      $payone_cr->credit_risk_check();
      
      if ($this->config['credit_risk']['timeofcheck'] == 'after') {
        $paymentgenre_allowed = false;
        foreach($this->config['credit_risk']['checkforgenre'] as $checkforgenre) {
          if ($checkforgenre == $active_genre) {
            $paymentgenre_allowed = $this->config[$active_genre]['allow_'.$_SESSION['payone_cr_result']] == 'true';
            break;
          }
        }
        if ($paymentgenre_allowed == false) {
          $this->payone->log("credit_risk, after-selection mode: fail");
          $_SESSION['payone_error'] = CREDIT_RISK_FAILED;
          xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
        }
      }
    }
    // show notice for check
    else 
    {
      $main_content = $payone_cr->get_html();
  
      require (DIR_WS_INCLUDES . 'header.php');
      
      $smarty->assign('payonecss', DIR_WS_EXTERNAL.'payone/css/payone.css');
      $smarty->assign('language', $_SESSION['language']);
      $smarty->assign('main_content', $main_content);
      $smarty->caching = 0;
      if (!defined('RM')) $smarty->load_filter('output', 'note');
      $smarty->display(CURRENT_TEMPLATE . '/index.html');

      include ('includes/application_bottom.php');
      exit();		  
    }
  }
  
	function selection() {
		global $PHP_SELF;

		$active_genre = $this->_getActiveGenreIdentifier();
		if ($active_genre === false) {
			return false;
		}
        
    // delete canceled order; only the payment page starts the checkout again, other pages list the methods as well
    if (basename($PHP_SELF) == FILENAME_CHECKOUT_PAYMENT) {
      if (isset($_SESSION['tmp_payone_oID']) && is_numeric($_SESSION['tmp_payone_oID'])) {
        $this->_remove_order($_SESSION['tmp_payone_oID']);
      }
      unset($_SESSION['tmp_payone_oID']);
    }
       
		$pg_cart_min = (int)$this->config[$active_genre]['min_cart_value'];
		$pg_cart_max = (int)$this->config[$active_genre]['max_cart_value'];
		$cart_total = $_SESSION['cart']->show_total();
		if ($cart_total < $pg_cart_min || $cart_total > $pg_cart_max) {
			return false;
		}

		// address check
		$_SESSION['payone_ac_billing_hash'] = ((isset($_SESSION['payone_ac_billing_hash'])) ? $_SESSION['payone_ac_billing_hash'] : '');
		$_SESSION['payone_ac_delivery_hash'] = ((isset($_SESSION['payone_ac_delivery_hash'])) ? $_SESSION['payone_ac_delivery_hash'] : '');
		if (!$this->_addressesAreValidated()) {
			if ($cart_total >= $this->config['address_check']['min_cart_value'] && $cart_total <= $this->config['address_check']['max_cart_value']) {
				$check_required = false;

				if ($this->config['address_check']['billing_address'] != 'none' && $_SESSION['payone_ac_billing_hash'] != $this->payone->getAddressHash($_SESSION['billto'])) {
					$check_required = true;
				}

				if ($this->config['address_check']['delivery_address'] != 'none' && $_SESSION['payone_ac_delivery_hash'] != $this->payone->getAddressHash($_SESSION['sendto'])) {
					$check_required = true;
				}

				if ($check_required) {
					$this->payone->log('selection() redirecting customer '.$_SESSION['customer_id'].' to address check');
					
					global $smarty, $breadcrumb, $request_type;
					
          require_once (DIR_FS_EXTERNAL.'payone/classes/PayoneAddressCheck.php');
          $payone_ac = new PayoneAddressCheck();
          $main_content = $payone_ac->get_html();

          require (DIR_WS_INCLUDES . 'header.php');
          
          $smarty->assign('payonecss', DIR_WS_EXTERNAL.'payone/css/payone.css');
          $smarty->assign('language', $_SESSION['language']);
          $smarty->assign('main_content', $main_content);
          $smarty->caching = 0;
          if (!defined('RM')) $smarty->load_filter('output', 'note');
          $smarty->display(CURRENT_TEMPLATE . '/index.html');

          include ('includes/application_bottom.php');
          exit();          
				}
			}
			else {
				// skip address check, assume addresses as validated
				$_SESSION['payone_ac_billing_hash'] = $this->payone->getAddressHash($_SESSION['billto']);
				$_SESSION['payone_ac_delivery_hash'] = $this->payone->getAddressHash($_SESSION['sendto']);
			}
		}

		// credit check
		if ($this->config['credit_risk']['operating_mode'] == 'test' && isset($_GET['resetcr'])) {
			unset($_SESSION['payone_cr_result']);
			unset($_SESSION['payone_cr_hash']);
		}
		
		$_SESSION['payone_cr_result'] = ((isset($_SESSION['payone_cr_result'])) ? $_SESSION['payone_cr_result'] : $this->config['credit_risk']['newclientdefault']);
		if ($this->config['credit_risk']['active'] == 'true' && $this->config['credit_risk']['timeofcheck'] == 'before') {
			$_SESSION['payone_cr_hash'] = ((isset($_SESSION['payone_cr_hash'])) ? $_SESSION['payone_cr_hash'] : '');
			$credit_risk_checked = ($_SESSION['payone_cr_hash'] == $this->payone->getAddressHash($_SESSION['billto']));
			
			if (!$credit_risk_checked && !isset($_GET['p1crskip'])) {
			  $this->_credit_risk_check();
			}
		}
	
		if ($this->config['credit_risk']['active'] == 'true') {
			if ($this->config[$active_genre]['allow_'.$_SESSION['payone_cr_result']] != 'true') {
				// payment genre not allowed with user's credit score
				return false;
			}
		}

		$selection = array(
			'id' => $this->code,
			'module' => $this->title,
			'description' => $this->description,
			'fields' => array(),
		);
		if (method_exists($this, '_paymentDataForm')) {
			$selection['fields'] = $this->_paymentDataForm($active_genre);
			if (!is_array($selection['fields'])) {
			  return false;
			}
		}

    // delete old session
    unset($_SESSION[$this->code]);
		
		return $selection;
	}

	function pre_confirmation_check() {
		// an unanswered request that could not be stored blocks a new attempt until it is stored
		if (isset($_SESSION['payone_unanswered']['orders_id'])) {
			if ($this->payone->saveUnansweredTransaction($_SESSION['payone_unanswered']['orders_id'], $_SESSION['payone_unanswered']['credential'])) {
				unset($_SESSION['payone_unanswered']);
			} elseif ((time() - (int)$_SESSION['payone_unanswered']['time']) < PayoneModified::UNANSWERED_CHECKOUT_MINUTES * 60) {
				$_SESSION['payone_error'] = PAYONE_NO_ANSWER;
				xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
			} else {
				$this->payone->log("gave up storing the unanswered request of order ".(int)$_SESSION['payone_unanswered']['orders_id']);
				unset($_SESSION['payone_unanswered']);
			}
		}

    // delete tmp order
    if (isset($_SESSION['tmp_payone_oID']) && is_numeric($_SESSION['tmp_payone_oID'])) {
      $this->_remove_order($_SESSION['tmp_payone_oID']);
    }
	  unset($_SESSION['tmp_payone_oID']);
	  unset($_SESSION['tmp_oID']);

		// a new attempt could charge twice while PAYONE has not settled an unanswered one
		$unanswered = $this->payone->getUnansweredCheckout($_SESSION['customer_id']);
		if ($unanswered !== false) {
			$_SESSION['payone_error'] = (($unanswered['accepted'] === true) ? sprintf(PAYONE_NO_ANSWER_ACCEPTED, $unanswered['orders_id']) : PAYONE_NO_ANSWER);
			xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
		}

		if ($this->config['address_check']['active'] == 'true' && !$this->_addressesAreValidated()) {
			$_SESSION['payone_error'] = 'address_changed';
			xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, '', 'SSL'));
		}

		// credit risk check
		$active_genre = $this->_getActiveGenreIdentifier();
    $credit_risk_checked = ((isset($_SESSION['payone_cr_hash'])) ? $_SESSION['payone_cr_hash'] == $this->payone->getAddressHash($_SESSION['billto']) : false);
		if (!$credit_risk_checked && in_array($active_genre, $this->config['credit_risk']['checkforgenre']) && $this->config['credit_risk']['active'] == 'true' && $this->config['credit_risk']['timeofcheck'] == 'after') {
      $this->_credit_risk_check();
      if ($this->config[$active_genre]['allow_'.$_SESSION['payone_cr_result']] != 'true') {
        $_SESSION['payone_error'] = CREDIT_RISK_FAILED;
        xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));				
      }
		}
		return false;
	}

	function confirmation() {
		$confirmation = array(
			'title' => @constant('MODULE_PAYMENT_'.strtoupper($this->code).'_TEXT_DESCRIPTION'),
		);
		return $confirmation;
	}
	
	function refresh() {
	}

	function process_button() {
	}
	
	function payment_action() {
	}

	function getCheckoutSuccessUrl($orders_id) {
		try {
			$return_token = bin2hex(random_bytes(32));
		} catch (Exception $e) {
			$this->payone->log("could not create checkout return token for orders_id ".(int)$orders_id);
			return false;
		}

		if (!isset($_SESSION['payone_checkout_return_tokens'])
		    || !is_array($_SESSION['payone_checkout_return_tokens'])
		    )
		{
			$_SESSION['payone_checkout_return_tokens'] = array();
		}
		$_SESSION['payone_checkout_return_tokens'][(int)$orders_id] = hash('sha256', $return_token);

		return ((ENABLE_SSL == true) ? HTTPS_SERVER : HTTP_SERVER)
		       .DIR_WS_CATALOG
		       .FILENAME_CHECKOUT_PROCESS
		       .'?'.xtc_session_name().'='.xtc_session_id()
		       .'&payone_return_token='.rawurlencode($return_token);
	}

	protected function consumeCheckoutReturnToken($orders_id) {
		if (!isset($_GET['payone_return_token'])
		    || !is_scalar($_GET['payone_return_token'])
		    || !isset($_SESSION['payone_checkout_return_tokens'][(int)$orders_id])
		    )
		{
			return false;
		}

		$expected_hash = (string)$_SESSION['payone_checkout_return_tokens'][(int)$orders_id];
		$valid = hash_equals($expected_hash, hash('sha256', (string)$_GET['payone_return_token']));
		if ($valid) {
			unset($_SESSION['payone_checkout_return_tokens'][(int)$orders_id]);
		}
		return $valid;
	}
  
	function _getInvoicingTransaction($orders_id) {
		global $order;
    
    // first make object
    $this->payone->order = $order;
    $this->payone->invtrans = new Payone_Api_Request_Parameter_Invoicing_Transaction();
    
		$products = $order->products;
		$products_item = $this->payone->_getInvoicingTransaction_products($products);
		
		$totaldata = $order->getTotalData($orders_id);
		$totals_item = $this->payone->_getInvoicingTransaction_totals($totaldata);
				
		return $this->payone->invtrans;
	}

	function before_process() {
		$tmporder_exists = (isset($_SESSION['tmp_oID']) && is_numeric($_SESSION['tmp_oID']));
		if ($this->config['address_check']['active'] == 'true' && !$tmporder_exists && !$this->_addressesAreValidated()) {
			// user changed billto/sendto address since we last checked -> go back to payment selection
			$this->payone->log("address change during checkout detected");
			$_SESSION['payone_error'] = 'address_changed';
			xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error=payone', 'SSL'));
		}
		if ($tmporder_exists && !$this->payone->isTransactionApprovedForCheckout($_SESSION['tmp_oID'])) {
			if ($this->payone->hasPendingTransactionForCheckout($_SESSION['tmp_oID'])
			    || !$this->consumeCheckoutReturnToken($_SESSION['tmp_oID'])
			    )
			{
				$this->payone->log("checkout return for orders_id ".$_SESSION['tmp_oID']." without approved PAYONE transaction");
				$_SESSION['payone_error'] = PAYMENT_ERROR;
				xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error=payone', 'SSL'));
			}
		}
		return false;
	}

	function before_send_order() {
		global $insert_id;

		$this->_liftHiddenOrdersStatus($insert_id);
		return false;
	}

	function after_process() {
	  unset($_SESSION['tmp_payone_oID']);
		unset($_SESSION['payone_checkout_return_tokens']);
	}

	function get_error() {
		if (isset($_SESSION['payone_error'])) {
			$error = array('error' => $_SESSION['payone_error']);
			unset($_SESSION['payone_error']);
			return $error;
		}
		if (isset($_GET['payment_error']) && $_GET['payment_error'] === 'payone_error' && isset($_GET['customermessage']) && $_GET['customermessage'] != '') {
		  $error = array('error' => strip_tags(decode_utf8($_GET['customermessage'])));
		  return $error;
		}
		
		return false;
	}

	function check() {
		if (!isset ($this->_check)) {
			if (defined('MODULE_PAYMENT_'.strtoupper($this->code).'_STATUS')) {
				$this->_check = true;
			} else {
				$check_query = xtc_db_query("select configuration_value from ".TABLE_CONFIGURATION." where configuration_key = 'MODULE_PAYMENT_".	 strtoupper($this->code) ."_STATUS'");
				$this->_check = xtc_db_num_rows($check_query);
			}
		}
		return $this->_check;
	}

	function install() {
		$this->payone->installConfig();
		$config = $this->_configuration();
		$sort_order = 0;
		foreach($config as $key => $sql_data_array) {
		  $sql_data_array['configuration_key'] = 'MODULE_PAYMENT_'.strtoupper($this->code).'_'.$key;
		  $sql_data_array['sort_order'] = $sort_order;
		  $sql_data_array['date_added'] = 'now()';
		  
		  xtc_db_perform(TABLE_CONFIGURATION, $sql_data_array);
			$sort_order++;
		}
	}

	function remove() {
		xtc_db_query("delete from ".TABLE_CONFIGURATION." where configuration_key in ('".implode("', '", $this->keys())."')");
	}

	function keys() {
		$ckeys = array_keys($this->_configuration());
		$keys = array();
		foreach($ckeys as $k) {
			$keys[] = 'MODULE_PAYMENT_'.strtoupper($this->code).'_'.$k;
		}
		return $keys;
	}
	
	function isInstalled() {
		foreach($this->keys() as $key) {
			if (!defined($key)) {
				return false;
			}
		}
		return true;
	}
	
	function _configuration() {
		$config = array(
			'STATUS' => array(
				'configuration_value' => 'True',
				'set_function' => 'xtc_cfg_select_option(array(\'True\', \'False\'), ',
			),
			'ALLOWED' => array(
				'configuration_value' => '',
			),
			'ZONE' => array(
				'configuration_value' => '0',
				'use_function' => 'xtc_get_zone_class_title',
				'set_function' => 'xtc_cfg_pull_down_zone_classes(',
			),
			'SORT_ORDER' => array(
				'configuration_value' => '0',
			),
		);
		
		return $config;
	}

	function _remove_order($order_id) {
		if (isset($_SESSION['payone_checkout_return_tokens'][(int)$order_id])) {
			unset($_SESSION['payone_checkout_return_tokens'][(int)$order_id]);
			if (empty($_SESSION['payone_checkout_return_tokens'])) {
				unset($_SESSION['payone_checkout_return_tokens']);
			}
		}
		// PAYONE may have accepted an unanswered request, only the merchant drops that order;
		// a failed check keeps the order as well
		if ($this->payone->hasUnansweredTransaction($order_id) !== false) {
			$this->payone->log("kept order ".(int)$order_id." of an unanswered request");
			return;
		}
		$check_query = xtc_db_query("SELECT * FROM ".TABLE_ORDERS." WHERE orders_id = '".(int)$order_id."'");
    if (xtc_db_num_rows($check_query) > 0) {
      $check = xtc_db_fetch_array($check_query);
      if ($_SESSION['customer_id'] == $check['customers_id']) {
        require_once(DIR_FS_INC.'xtc_remove_order.inc.php');
        xtc_remove_order((int)$order_id, ((STOCK_LIMITED == 'true') ? 'on' : false), ((STOCK_CHECKOUT_UPDATE_PRODUCTS_STATUS == 'true') ? true : false), true);
      }
    }
  }
  
  function _get_customers_dob($customers_id) {
    $customers_query = xtc_db_query("SELECT customers_dob FROM ".TABLE_CUSTOMERS." WHERE customers_id = '".$customers_id."'");
    $customers = xtc_db_fetch_array($customers_query);
        
    if ($customers['customers_dob'] != '0000-00-00 00:00:00') {
      return date('Ymd', strtotime($customers['customers_dob']));
    }
  }
  
  function _set_customers_standard_params() {
    global $order;

    $this->personal_data->setCustomerid($_SESSION['customer_id']);
    $this->personal_data->setFirstname($order->billing['firstname']);
    $this->personal_data->setLastname($order->billing['lastname']);
    $this->personal_data->setCompany($order->billing['company']);
    $this->personal_data->setStreet($order->billing['street_address']);
    if (method_exists($this->personal_data, 'setAddressaddition')) {
      $this->personal_data->setAddressaddition($order->billing['suburb']);
    }
    $this->personal_data->setZip($order->billing['postcode']);
    $this->personal_data->setCity($order->billing['city']);
    if (isset($order->billing['country_iso_2'])) {
      $this->personal_data->setCountry($order->billing['country_iso_2']);
      $order->billing['country']['iso_code_2'] = $order->billing['country_iso_2'];
    } else {
      $this->personal_data->setCountry($order->billing['country']['iso_code_2']);
    }
    if (method_exists($this->personal_data, 'setState') && in_array($order->billing['country']['iso_code_2'], array('US', 'CA'))) {
      $this->personal_data->setState($order->billing['state']);
    }
    if (method_exists($this->personal_data, 'setVatid')) {
      $this->personal_data->setVatid($_SESSION['customer_vat_id']);
    }
    if (method_exists($this->personal_data, 'setIp')) {
      $this->personal_data->setIp($_SESSION['tracking']['ip']);
    }
    if (method_exists($this->personal_data, 'setTelephonenumber')) {
      $this->personal_data->setTelephonenumber($order->customer['telephone']);
    }
    if (method_exists($this->personal_data, 'setGender')) {
      $this->personal_data->setGender($order->customer['gender']);
    }
    if (method_exists($this->personal_data, 'setBirthday')) {
      $this->personal_data->setBirthday($this->_get_customers_dob($_SESSION['customer_id']));
    }
    $this->personal_data->setEmail($order->customer['email_address']);
    $this->personal_data->setLanguage($_SESSION['language_code']);
  }
  
  function _set_customers_shipping_params() {
    global $order;

		$this->delivery_data->setShippingFirstname($order->delivery['firstname']);
		$this->delivery_data->setShippingLastname($order->delivery['lastname']);
		$this->delivery_data->setShippingCompany($order->delivery['company']);
		$this->delivery_data->setShippingStreet($order->delivery['street_address']);
    $this->delivery_data->setShippingAddressaddition($order->delivery['suburb']);
		$this->delivery_data->setShippingZip($order->delivery['postcode']);
		$this->delivery_data->setShippingCity($order->delivery['city']);
    if (isset($order->delivery['country_iso_2'])) {
      $this->delivery_data->setShippingCountry($order->delivery['country_iso_2']);
      $order->delivery['country']['iso_code_2'] = $order->delivery['country_iso_2'];
    } else {
      $this->delivery_data->setShippingCountry($order->delivery['country']['iso_code_2']);
    }
    if (in_array($order->delivery['country']['iso_code_2'], array('US', 'CA'))) {
      $this->delivery_data->setShippingState($order->delivery['state']);
    }
	}
	
	function _standard_parameters($request='') {
		$genre_identifier = $this->_getActiveGenreIdentifier();
		$genre_config = $this->config[$genre_identifier];
		$this->global_config = (($genre_config['global_override'] == 'true') ? $genre_config['global'] : $this->config['global']);
		
		if ($request == '') {
		  $request = $this->global_config['authorization_method'] == 'auth' ? 'authorization' : 'preauthorization';
		}
		
		$standard_parameters = $this->payone->getStandardParameters($request, $this->global_config);
		unset($standard_parameters['responsetype']);
		unset($standard_parameters['successurl']);
		unset($standard_parameters['errorurl']);
		unset($standard_parameters['hash']);
    
    return $standard_parameters;
  }
  
  function _request_parameters($clearingtype) {
	  global $order, $insert_id;

    $amount = 0;
    if (isset($order->info['pp_total'])) {
      $amount = $order->info['pp_total'];
    } else {
      $amount = $order->info['total'];
      
      if ($_SESSION['customers_status']['customers_status_show_price_tax'] == '0'
          && $_SESSION['customers_status']['customers_status_add_tax_ot'] == '1'
          )
      {
        $amount += $order->info['tax'];
      }
    }
    
		$request_parameters = array(
			'aid' => $this->global_config['subaccount_id'],
			'key' => $this->global_config['key'],
			'clearingtype' => $clearingtype,
			'reference' => $insert_id,
			'amount' => round($amount, 2),
			'currency' => $order->info['currency'],
			'personal_data' => $this->personal_data,
			'delivery_data' => $this->delivery_data,
			'payment' => $this->payment_method,
		);
    
    if ($this->global_config['send_cart'] == 'true') {
      $request_parameters['invoicing'] = $this->_getInvoicingTransaction($insert_id);
    }
    
    return $request_parameters;
  }
  
	function _build_service_authentification($type) {
		$this->request_sent = false;
		try {
			$this->_send_service_authentification($type);
		} catch (Exception $e) {
			$this->response = null;
			// validation and request mapping throw these before the request leaves the shop
			if ($e instanceof Payone_Api_Exception_Request_InvalidMid
			    || $e instanceof Payone_Api_Exception_Request_InvalidPortalid
			    || $e instanceof Payone_Api_Exception_Request_InvalidKey
			    || $e instanceof Payone_Api_Exception_Request_InvalidMode
			    || $e instanceof Payone_Api_Exception_MappingNotFound
			    || $e instanceof Payone_Api_Exception_InvalidUrl
			    || $e instanceof Payone_Api_Exception_InvalidParameters
			    )
			{
				$this->request_sent = false;
			}
			// any other exception may follow a request PAYONE got, so a missing answer is no failure
			$this->payone->log("$type request ".(($this->request_sent === true) ? 'without answer' : 'not sent').": ".get_class($e).' '.$e->getMessage());
		}
	}

	function _send_service_authentification($type) {
		if ($this->params['request'] == 'authorization') {
			$this->service = $this->builder->buildServicePaymentAuthorize();
			$this->params['request'] = 'authorization';
			$this->request = new Payone_Api_Request_Authorization($this->params);
			$this->payone->log("$type authorize request");
			$this->request_sent = true;
			$this->response = $this->service->authorize($this->request);
			$this->payone->log("$type authorize response ".$this->response->getStatus());
		}
		else { // pre-auth
			$this->service = $this->builder->buildServicePaymentPreauthorize();
			$this->params['request'] = 'preauthorization';
			$this->request = new Payone_Api_Request_Preauthorization($this->params);
			$this->payone->log("$type preauthorize request");
			$this->request_sent = true;
			$this->response = $this->service->preauthorize($this->request);
			$this->payone->log("$type preauthorize response ".$this->response->getStatus());
		}	
	}
	
	function _parse_response_payone_api($redirect=true) {
	  global $insert_id;
	  
		// a request that never left the shop failed for sure, its order goes like a declined one
		if ($this->response === null && $this->request_sent === false) {
			$this->payone->log("authorization for order ".(int)$insert_id." not sent");
			$_SESSION['payone_error'] = PAYMENT_ERROR;
			$this->_remove_order($insert_id);
			xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
		}

		if ($this->response instanceof Payone_Api_Response_Preauthorization_Approved || $this->response instanceof Payone_Api_Response_Authorization_Approved) {
			$sql_data_array = array(
				'bankaccountholder' => $this->response->getClearingBankaccountholder(),
				'bankcountry' => $this->response->getClearingBankcountry(),
				'bankaccount' => $this->response->getClearingBankaccount(),
				'bankcode' => $this->response->getClearingBankcode(),
				'bankiban' => $this->response->getClearingBankiban(),
				'bankbic' => $this->response->getClearingBankbic(),
				'bankcity' => $this->response->getClearingBankcity(),
				'bankname' => $this->response->getClearingBankname(),
				'orders_id' => (int)$insert_id
			);
			xtc_db_perform('payone_clearingdata', $sql_data_array);
		}

		if ($this->response instanceof Payone_Api_Response_Preauthorization_Approved) {
			$this->payone->log("preauthorization approved");
			$this->payone->saveTransaction($insert_id, $this->response->getStatus(), $this->response->getTxid(), $this->response->getUserid(), $this->global_config);
			$this->_updateOrdersStatus($insert_id, $this->response->getTxid(), strtolower((string)$this->response->getStatus()), COMMENT_PREAUTH_APPROVED);
		}
		elseif ($this->response instanceof Payone_Api_Response_Authorization_Approved) {
			$this->payone->log("authorization approved");
			$this->payone->saveTransaction($insert_id, $this->response->getStatus(), $this->response->getTxid(), $this->response->getUserid(), $this->global_config);
			$this->_updateOrdersStatus($insert_id, $this->response->getTxid(), strtolower((string)$this->response->getStatus()), COMMENT_AUTH_APPROVED);
		}
		elseif ($this->response instanceof Payone_Api_Response_Authorization_Redirect) {
			$this->payone->log("authorization for order ".$insert_id." initiated, txid = ".$this->response->getTxid());
			if ($this->response->getStatus() == 'REDIRECT') {
				$this->payone->saveTransaction($insert_id, $this->response->getStatus(), $this->response->getTxid(), $this->response->getUserid(), $this->global_config);
				$this->payone->log("redirecting to payment service");
				$this->_updateOrdersStatus($insert_id, $this->response->getTxid(), strtolower((string)$this->response->getStatus()), COMMENT_REDIRECTION_INITIATED);
				$redirect_url = $this->response->getRedirecturl();
				if ($redirect_url != '') {
				  xtc_redirect($redirect_url);
				}
			}
		}
		elseif ($this->response instanceof Payone_Api_Response_Error) {
			$this->payone->log("authorization for order ".$insert_id." failed, status ".$this->response->getStatus().", code ".$this->response->getErrorcode().", message ".$this->response->getErrormessage());
			$this->_updateOrdersStatus($insert_id, '', strtolower((string)$this->response->getStatus()), COMMENT_ERROR);
			$_SESSION['payone_error'] = $this->response->getCustomermessage();
			$this->_remove_order($insert_id);
			if ($this->code === 'payone_installment'
			    && isset($_SESSION[$this->code]['installment_type'])
			    && $_SESSION[$this->code]['installment_type'] === 'klarna'
			    )
			{
			  xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_CONFIRMATION, 'conditions=true&payment_error='.$this->code));
			} else {
			  xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code));
			}
		}
		else {
			$this->_keep_order_without_answer($insert_id);
		}
  }	

	// the order waits for the TxStatus, which names the txid PAYONE gave the request
	function _keep_order_without_answer($orders_id) {
		$this->payone->log("no answer for order ".(int)$orders_id.", waiting for its TxStatus");

		$orders_query = xtc_db_query("SELECT orders_status
		                                FROM ".TABLE_ORDERS."
		                               WHERE orders_id = '".(int)$orders_id."'");
		if (xtc_db_num_rows($orders_query) > 0) {
			$orders = xtc_db_fetch_array($orders_query);
			$sql_data_array = array(
				'orders_id' => (int)$orders_id,
				'orders_status_id' => (int)$orders['orders_status'],
				'date_added' => 'now()',
				'customer_notified' => '0',
				'comments' => COMMENT_NO_ANSWER,
				'comments_sent' => '0',
			);
			xtc_db_perform(TABLE_ORDERS_STATUS_HISTORY, $sql_data_array);
		}
		$credential_identity = $this->payone->getCredentialIdentity($this->global_config);
		if (!$this->payone->saveUnansweredTransaction($orders_id, $credential_identity)) {
			// the session keeps the order until its row is written, the next PAYONE step tries again
			$this->payone->log("could not store the unanswered request of order ".(int)$orders_id.", kept in the session");
			$_SESSION['payone_unanswered'] = array(
				'orders_id' => (int)$orders_id,
				'credential' => $credential_identity,
				'time' => time(),
			);
		}

		unset($_SESSION['tmp_payone_oID']);
		unset($_SESSION['tmp_oID']);
		$_SESSION['payone_error'] = PAYONE_NO_ANSWER;
		xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
	}
	
}
