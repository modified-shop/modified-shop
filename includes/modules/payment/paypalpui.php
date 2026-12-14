<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/


// include needed functions
if (!function_exists('xtc_date_short')) {
  require_once(DIR_FS_INC.'xtc_date_short.inc.php');
}

// include needed classes
require_once(DIR_FS_EXTERNAL.'paypal/classes/PayPalPaymentV2.php');


class paypalpui extends PayPalPaymentV2 {

  var $code;
  var $title;
  var $description;
  var $enabled;
  var $tmpOrders;
  var $tmpStatus;
  var $form_action_url;
  var $allowed_zones;
  var $order_status_pending;
  var $order_status_success;

  var $min_order = 5;
  var $max_order = 2500;

  function __construct() {
    global $order;

    $this->allowed_zones = array('DE');

    PayPalPaymentV2::__construct('paypalpui');

    if (PayPalPaymentBase::check_install() === true) {
      $this->tmpOrders = true;
      $this->tmpStatus = (($this->get_config('PAYPAL_ORDER_STATUS_PENDING_ID') > 0) ? $this->get_config('PAYPAL_ORDER_STATUS_PENDING_ID') : DEFAULT_ORDERS_STATUS_ID);
      $this->form_action_url = '';
    }
  }


  function update_status() {
    global $order, $PHP_SELF;
    
    if (strpos(basename($PHP_SELF), 'checkout') !== false) {
      $this->enabled = false;
      if (isset($order->billing['country']['iso_code_2'])
          && in_array($order->billing['country']['iso_code_2'], $this->allowed_zones)
          && in_array($order->info['currency'], array('EUR'))
          && $_SESSION['customers_status']['customers_status_show_price_tax'] == 1
          && $order->content_type == 'physical'
          && $order->info['total'] >= $this->min_order
          && $order->info['total'] <= $this->max_order
          )
      {
        $this->enabled = true;
      }
    }

    parent::update_status();
  }


  function selection() {
    global $order, $messageStack;

    if (!isset($_SESSION['customer_dob'])) {
      $dob_query = xtc_db_query("SELECT *
                                   FROM ".TABLE_CUSTOMERS."
                                  WHERE customers_id = '".(int)$_SESSION['customer_id']."'");
      $dob = xtc_db_fetch_array($dob_query);
      $_SESSION['customer_dob'] = ((strtotime($dob['customers_dob']) !== false && strtotime($dob['customers_dob']) > 0) ? date('Y-m-d', strtotime($dob['customers_dob'])) : '');
    }

    $info = '';
    if ($messageStack->size('paypalpui') > 0) {
      $paypal_smarty = new Smarty();
      $paypal_smarty->assign('language', $_SESSION['language']);
      $paypal_smarty->caching = 0;

      $tpl_file = DIR_FS_EXTERNAL.'paypal/templates/pui_error.html';
      if (is_file(DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/module/paypal/pui_error.html')) {
        $tpl_file = DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/module/paypal/pui_error.html';
      }
      $paypal_smarty->assign('error_message', $messageStack->output('paypalpui'));
      $info = $paypal_smarty->fetch($tpl_file);
    }

    $selection = array(
      'id' => $this->code,
      'module' => $this->title,
      'description' => $info,
      'fields' => array()
    );

    $selection['fields'][] = array(
      'title' => MODULE_PAYMENT_PAYPALPUI_TEXT_DOB,
      'field' => xtc_draw_input_field('dob', (($_SESSION['customer_dob'] != '') ? xtc_date_short($_SESSION['customer_dob']) : ''))
    );

    $selection['fields'][] = array(
      'title' => MODULE_PAYMENT_PAYPALPUI_TEXT_TELEPHONE,
      'field' => xtc_draw_input_field('telephone', ((isset($order->customer['telephone'])) ? $order->customer['telephone'] : ''))
    );

    return $selection;
  }


  function javascript_validation() {
    $js = 'if (payment_value == "' . $this->code . '") {' . "\n" .
          '  var dob = document.getElementById("checkout_payment").dob.value;' . "\n" .
          '  var telephone = document.getElementById("checkout_payment").telephone.value;' . "\n" .
          '  if (dob == "") {' . "\n" .
          '    error_message = error_message + "' . JS_DOB_ERROR . '";' . "\n" .
          '    error = 1;' . "\n" .
          '  }' . "\n" .
          '  if (telephone == "") {' . "\n" .
          '    error_message = error_message + "' . JS_TELEPHONE_ERROR . '";' . "\n" .
          '    error = 1;' . "\n" .
          '  }' . "\n" .
          '}' . "\n";

    return $js;
  }


  function pre_confirmation_check() {
    global $messageStack;

    $dob = xtc_db_prepare_input($_POST['dob']);
    $telephone = xtc_db_prepare_input($_POST['telephone']);

    $error = false;
    $date = xtc_date_raw($dob);
    if (is_numeric($date) == false
        || strlen($date) != 8
        || checkdate(substr($date, 4, 2), substr($date, 6, 2), substr($date, 0, 4)) == false
        )
    {
      $error = true;
      $messageStack->add_session('paypalpui', ENTRY_DATE_OF_BIRTH_ERROR);
    }

    if (strlen($telephone) < ENTRY_TELEPHONE_MIN_LENGTH) {
      $error = true;
      $messageStack->add_session('paypalpui', ENTRY_TELEPHONE_NUMBER_ERROR);
    }

    if ($error === false) {
      $sql_data_array = array(
        'customers_telephone' => $telephone,
        'customers_dob' => xtc_date_raw($dob),
      );
      $_SESSION['customer_dob'] = date('Y-m-d', strtotime($dob));
      xtc_db_perform(TABLE_CUSTOMERS, $sql_data_array, 'update', "customers_id = '".(int)$_SESSION['customer_id']."'");
    } else {
      xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, '', 'SSL'));
    }
  }


  function confirmation() {
    return array ('title' => $this->description);
  }


  function process_button() {
    global $order, $messageStack;

    if ($order->info['total'] < $this->min_order
        || $order->info['total'] > $this->max_order
        )
    {
      $messageStack->add_session('paypalpui', MODULE_PAYMENT_PAYPALPUI_MIN_MAX_AMOUNT);
      xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, '', 'SSL'));
    }

    $_SESSION['paypal'] = array(
      'cartID' => $_SESSION['cart']->cartID,
      'OrderID' => '',
      'FraudNetID' => xtc_random_charcode(32),
      'PayerID' => ''
    );

    $paypal_smarty = new Smarty();
    $paypal_smarty->assign('language', $_SESSION['language']);
    $paypal_smarty->caching = 0;

    $tpl_file = DIR_FS_EXTERNAL.'paypal/templates/pui.html';
    if (is_file(DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/module/paypal/pui.html')) {
      $tpl_file = DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/module/paypal/pui.html';
    }
    $process_button = $paypal_smarty->fetch($tpl_file);

    $error_url = xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL');

    $process_button .= '
      <script type="application/json" fncls="fnparams-dede7cc5-15fd-4c75-a9f4-36c430ee3a99">
        {
          "f": "'.$_SESSION['paypal']['FraudNetID'].'",
          "s": "modified2_checkout-page",
          "sandbox": '.(($this->get_config('PAYPAL_MODE') == 'sandbox') ? 'true' : 'false').'
        }
      </script>
    ';

    $process_button .= sprintf($this->get_js_sdk('true', false, false, true), '
      try {
        loadCustomScript({
          url: "https://c.paypal.com/da/r/fb.js"
        });
      } catch (error) {
        window.location.href = "'.$error_url.'";
      }
    ');

    return $process_button;
  }


  function payment_action() {
    global $order, $messageStack;

    $payment_source = array(
      'processing_instruction' => 'ORDER_COMPLETE_ON_PAYMENT_APPROVAL',
      'payment_source' => array(
        'pay_upon_invoice' => array(
          'name' => array(
            'given_name' => $this->encode_utf8($order->billing['firstname']),
            'surname' => $this->encode_utf8($order->billing['lastname']),
          ),
          'email' => $this->encode_utf8($order->customer['email_address']),
          'birth_date' => $_SESSION['customer_dob'],
          'phone' => array(
            'national_number' => $this->encode_utf8(substr(preg_replace('/[^0-9]/', '', $order->customer['telephone']), 0, 14)),
            'country_code' => '49',
          ),
          'billing_address' => array(
            'address_line_1' => $this->encode_utf8($order->billing['street_address']),
            'address_line_2' => $this->encode_utf8($order->billing['suburb']),
            'admin_area_1' => $this->encode_utf8((isset($order->billing['state']) && $order->billing['state'] != '') ? xtc_get_zone_code($order->billing['country_id'], $order->billing['zone_id'], $order->billing['state']) : ''),
            'admin_area_2' => $this->encode_utf8($order->billing['city']),
            'postal_code' => $this->encode_utf8($order->billing['postcode']),
            'country_code' => $this->encode_utf8($order->billing['country']['iso_code_2'])
          ),
          'experience_context' => array(
            'customer_service_instructions' => array(
              sprintf(MODULE_PAYMENT_PAYPALPUI_TEXT_SERVICE, STORE_OWNER_EMAIL_ADDRESS)
            )
          )
        )
      )
    );

    if ($order->customer['company'] != '') {
      $payment_source['payment_source']['pay_upon_invoice']['billing_address']['address_line_2'] = $this->encode_utf8($order->customer['company']);
      if ($order->customer['suburb'] != '') {
        $payment_source['payment_source']['pay_upon_invoice']['billing_address']['address_line_1'] = $this->encode_utf8($order->customer['street_address'].', '.$order->customer['suburb']);
      }
    }

    $previous_payment = isset($_SESSION['paypal']['OrderID']) ? $_SESSION['paypal']['OrderID'] : '';
    if (!$this->paypal_checkout_available($_SESSION['tmp_oID'], $previous_payment)) {
      $this->stop_paypal_checkout($_SESSION['tmp_oID'], $previous_payment);
    }
    if ($previous_payment !== '') {
      $this->stop_paypal_checkout($_SESSION['tmp_oID'], $previous_payment);
    }

    $orders_id = $_SESSION['tmp_oID'];
    $reference = 'PayPal-Request-Id: '.$this->get_order_request_id().', Invoice ID: '.$this->get_pui_invoice_id();
    $retry_refusal = array();
    $result = $this->CreateOrder($payment_source, true, $retry_refusal);

    if ($result === null) {
      if (isset($retry_refusal['details'][0]['issue'])
          && in_array($retry_refusal['details'][0]['issue'], array('PAYMENT_SOURCE_INFO_CANNOT_BE_VERIFIED', 'PAYMENT_SOURCE_DECLINED_BY_PROCESSOR', 'PAYMENT_SOURCE_CANNOT_BE_USED'), true)
          && defined('MODULE_PAYMENT_PAYPALPUI_'.$retry_refusal['details'][0]['issue'])
          )
      {
        $issue = $retry_refusal['details'][0]['issue'];
        if ($issue == 'PAYMENT_SOURCE_INFO_CANNOT_BE_VERIFIED') {
          $messageStack->add_session('global', MODULE_PAYMENT_PAYPALPUI_PAYMENT_UNCONFIRMED_RETRY_ANSWER);
        }
        $messageStack->add_session('global', constant('MODULE_PAYMENT_PAYPALPUI_'.$issue));
      }

      $_SESSION['paypal_payment_forbidden'][] = $this->code;
      $this->keep_unconfirmed_order('', $orders_id, $reference.' - order creation not confirmed, please check this order in PayPal', MODULE_PAYMENT_PAYPALPUI_PAYMENT_UNCONFIRMED, true);
    }

    if (is_array($result)) {
      if (isset($result['details'][0]['issue']) && is_string($result['details'][0]['issue'])) {
        $issue = $result['details'][0]['issue'];
        if (!in_array($issue, array('PAYMENT_SOURCE_INFO_CANNOT_BE_VERIFIED', 'BILLING_ADDRESS_INVALID', 'SHIPPING_ADDRESS_INVALID'), true)) {
          $_SESSION['paypal_payment_forbidden'][] = $this->code;
        }
        $messageStack->add_session('paypalerror', (defined('MODULE_PAYMENT_PAYPALPUI_'.$issue) ? constant('MODULE_PAYMENT_PAYPALPUI_'.$issue) : MODULE_PAYMENT_PAYPALPUI_TEXT_ERROR_MESSAGE));
      }
      $this->remove_order($orders_id);
      xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
    }

    $_SESSION['paypal']['OrderID'] = $result;
    $wait = 0;
    for ($i = 0; $i <= 10; $i ++) {
      $wait += $i * 0.5;
      sleep((int)$wait);

      $PayPalOrder = $this->GetOrder($result);
      if (!isset($PayPalOrder->id, $PayPalOrder->status) || $PayPalOrder->id !== $result) {
        continue;
      }

      if (in_array($PayPalOrder->status, array('COMPLETED', 'PENDING_APPROVAL'), true)) {
        $_SESSION['paypal']['pui_confirmed_order'] = array(
          'orders_id' => (int)$orders_id,
          'payment_id' => $PayPalOrder->id,
          'status' => $PayPalOrder->status,
        );
        $_SESSION['paypal_payment_forbidden'][] = $this->code;
        xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PROCESS, '', 'SSL'));
      }

      if (in_array($PayPalOrder->status, array('DENIED', 'REVERSED', 'VOIDED'), true)) {
        $_SESSION['paypal_payment_forbidden'][] = $this->code;
        $this->remove_order($orders_id);
        xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
      }
    }

    $_SESSION['paypal_payment_forbidden'][] = $this->code;
    $this->keep_unconfirmed_order($result, $orders_id, 'Order ID: '.$result.', '.$reference.' - payment not confirmed, please check this order in PayPal', MODULE_PAYMENT_PAYPALPUI_PAYMENT_UNCONFIRMED, true);
  }


  function before_send_order() {
    global $insert_id;

    $OrderID = isset($_SESSION['paypal']['OrderID']) ? $_SESSION['paypal']['OrderID'] : '';
    $PayPalOrder = ($OrderID !== '') ? $this->GetOrder($OrderID) : null;
    $confirmed_order = isset($_SESSION['paypal']['pui_confirmed_order']) ? $_SESSION['paypal']['pui_confirmed_order'] : null;
    if ($confirmed_order !== null && (!isset($confirmed_order['orders_id'], $confirmed_order['payment_id'], $confirmed_order['status'])
        || $confirmed_order['orders_id'] !== (int)$insert_id || $confirmed_order['payment_id'] !== $OrderID
        || !in_array($confirmed_order['status'], array('COMPLETED', 'PENDING_APPROVAL'), true))) {
      $this->stop_paypal_checkout($insert_id, $OrderID);
    }

    $comment = 'Order ID: '.$OrderID;
    if ($PayPalOrder === null && $confirmed_order !== null) {
      // Keep the verified order pending until its webhook supplies the payment details.
      $completed = false;
      $comment .= ' - previous PayPal status: '.$confirmed_order['status'].', status refresh unavailable';
    } elseif (isset($PayPalOrder->id, $PayPalOrder->status) && $PayPalOrder->id === $OrderID
              // APPROVED precedes the automatic capture, the webhook completes the order as for PENDING_APPROVAL.
              && in_array($PayPalOrder->status, array('COMPLETED', 'APPROVED', 'PENDING_APPROVAL'), true)) {
      $completed = ($PayPalOrder->status === 'COMPLETED');
    } else {
      $this->stop_paypal_checkout($insert_id, $OrderID);
    }

    $send = true;
    $data = array(
      'orders_id' => $insert_id,
      'payment_id' => $OrderID,
      'payer_id' => isset($PayPalOrder->payer->payer_id) ? $PayPalOrder->payer->payer_id : '',
      'transaction_id' => isset($PayPalOrder->purchase_units[0]->payments->captures[0]->id)
                          ? $PayPalOrder->purchase_units[0]->payments->captures[0]->id : '',
      'send_order' => $send ? 1 : 0,
    );
    $lock_link = $this->lock_pui_order($insert_id);
    if ($lock_link === false) {
      $this->stop_paypal_checkout($insert_id, $OrderID);
    }
    // A webhook may already have completed this purchase while checkout was interrupted.
    // Read under the same lock and leave the recorded payment, status and mail state alone.
    $mapping = $this->get_paypal_mapping($OrderID);
    if ($mapping === false) {
      $saved = false;
    } elseif (is_array($mapping) && (int)$mapping['orders_status'] !== (int)$this->order_status_pending) {
      $status_id = (int)$mapping['orders_status'];
      $saved = ((int)$mapping['orders_id'] === (int)$insert_id && $mapping['payment_class'] === 'paypalpui'
                && $mapping['payment_id'] === $OrderID && !empty($mapping['transaction_id'])
                && ($data['transaction_id'] === '' || $mapping['transaction_id'] === $data['transaction_id'])
                && ($data['payer_id'] === '' || $mapping['payer_id'] === '' || $mapping['payer_id'] === $data['payer_id'])
                && $status_id > 0 && $status_id !== (int)$this->order_status_rejected
                && ($status_id === (int)$this->order_status_success
                    || $status_id === (int)$this->get_config('PAYMENT.CAPTURE.COMPLETED'))
                && $this->paypal_order_available($insert_id));
      $send = true;
    } else {
      $saved = $this->save_paypal_mapping($data, $inserted)
               && (!$completed || $this->FinishOrderPui($insert_id, $PayPalOrder) !== false);
      if ($saved) {
        $status_id = $completed ? $this->order_status_success : $this->order_status_pending;
        // A replay must not overwrite an order status already advanced by a webhook.
        $expected_status = $inserted ? null : $this->order_status_pending;
        $saved = $this->update_order($comment, $status_id, $insert_id, 0, true, $expected_status) > 0;
      }
    }
    if ($lock_link === 'checkout_lock_link') {
      xtc_db_query("SELECT RELEASE_LOCK('".$this->paypal_order_lock_name($insert_id)."')", $lock_link);
    } else {
      xtc_db_close($lock_link);
    }
    if (!$saved) {
      $this->stop_paypal_checkout($insert_id, $OrderID);
    }

    return $send;
  }


  private function can_share_checkout_lock($orders_id) {
    global $db_link, $checkout_lock_link, $checkout_lock;

    $order_lock = 'MODord_'.md5(DB_DATABASE.'|'.TABLE_ORDERS).'_'.(int)$orders_id;
    if ($checkout_lock !== $order_lock || !is_object($checkout_lock_link) || $checkout_lock_link === $db_link) {
      return false;
    }

    $query = xtc_db_query("SELECT VERSION() AS server_version,
                                  IS_USED_LOCK('".$order_lock."') = CONNECTION_ID() AS owns_lock", 'checkout_lock_link');
    $state = ($query !== false) ? xtc_db_fetch_array($query) : false;
    if (empty($state['owns_lock'])) {
      return false;
    }

    // Older servers release the current named lock when acquiring another one.
    $version = $state['server_version'];
    $mariadb = stripos($version, 'MariaDB') !== false;
    if ($mariadb && strpos($version, '5.5.5-') === 0) {
      $version = substr($version, 6);
    }
    return preg_match('/^\d+\.\d+\.\d+/', $version, $match)
           && version_compare($match[0], $mariadb ? '10.0.2' : '5.7.5', '>=');
  }


  private function lock_pui_order($orders_id) {
    global $db_link, $paypal_pui_lock_link;

    $link = 'checkout_lock_link';
    if (!$this->can_share_checkout_lock($orders_id)) {
      $link = 'paypal_pui_lock_link';
      if (is_resource($db_link)) {
        // The legacy mysql wrapper may reuse the session connection. Force a new link.
        $paypal_pui_lock_link = @mysql_connect(DB_SERVER, DB_SERVER_USERNAME, DB_SERVER_PASSWORD, true);
      } else {
        $paypal_pui_lock_link = xtc_db_connect(DB_SERVER, DB_SERVER_USERNAME, DB_SERVER_PASSWORD, DB_DATABASE, $link, false);
      }
      if (!$paypal_pui_lock_link || $paypal_pui_lock_link === $db_link) {
        return false;
      }
    }

    $name = $this->paypal_order_lock_name($orders_id);
    $query = xtc_db_query("SELECT GET_LOCK('".$name."', 10) AS acquired", $link, $info);
    $lock = ($query !== false) ? xtc_db_fetch_array($query) : false;
    if (!is_array($lock) || (int)$lock['acquired'] !== 1) {
      if ($link === 'paypal_pui_lock_link') {
        xtc_db_close($link);
      }
      return false;
    }
    return $link;
  }


  function after_process() {
    unset($_SESSION['paypal']);
    unset($_SESSION['paypal_payment_forbidden']);
  }


  function success() {
    global $last_order;
    
    return $this->get_payment_instructions($last_order);
  }


  function get_error() {
    global $messageStack;
    
    $error = false;
    if ($messageStack->size('paypalerror') > 0) {
      $error = array(
        'error_message' => $messageStack->output('paypalerror')
      );
    }
    
    return $error;
  }


  function install() {
    parent::install();
  }


  function keys() {
    return array(
      'MODULE_PAYMENT_PAYPALPUI_STATUS',
      'MODULE_PAYMENT_PAYPALPUI_ALLOWED',
      'MODULE_PAYMENT_PAYPALPUI_ZONE',
      'MODULE_PAYMENT_PAYPALPUI_SORT_ORDER'
    );
  }

}
