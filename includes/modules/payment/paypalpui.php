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
      $this->tmpStatus = (int) (($this->get_config('PAYPAL_ORDER_STATUS_PENDING_ID') > 0) ? $this->get_config('PAYPAL_ORDER_STATUS_PENDING_ID') : DEFAULT_ORDERS_STATUS_ID);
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

    // check for existing FraudNetID
    if (empty($_SESSION['paypal']['FraudNetID'])) {
      $this->LoggingManager->log('WARNING', 'PUI payment_action aborted', array('reason' => 'missing FraudNetID'));
      $messageStack->add_session('paypalpui', MODULE_PAYMENT_PAYPALPUI_TEXT_ERROR_MESSAGE);
      xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, '', 'SSL'));
    }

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

    $result = $this->CreateOrder($payment_source, true);

    if (is_array($result)
        && isset($result['details'][0]['issue'])
        && $result['details'][0]['issue'] == 'DEVICE_DATA_NOT_AVAILABLE'
        )
    {
      // FraudNet device data may not have reached PayPal yet, give it a moment and retry once
      $this->LoggingManager->log('WARNING', 'PUI CreateOrder retry', array('reason' => 'DEVICE_DATA_NOT_AVAILABLE'));
      sleep(2);
      $result = $this->CreateOrder($payment_source, true);
    }

    // without an answer PayPal may have taken the order, the same request id returns it instead of a second one
    if (!is_array($result) && $result == '') {
      // the log names both references for the diagnosis of this attempt
      $this->LoggingManager->log('WARNING', 'PUI CreateOrder retry', array('reason' => 'no answer', 'request_id' => $this->get_order_request_id(), 'invoice_id' => $this->get_config('PAYPAL_CONFIG_INVOICE_PREFIX').$_SESSION['tmp_oID']));
      sleep(2);
      $result = $this->CreateOrder($payment_source, true);

      // an error on the repeat may concern the repeat itself (#3035 shows one next to a taken invoice), only an order id settles the first request
      if (is_array($result) || $result == '') {
        // Ratepay requires its notice for these refusals, also when they answer the repeat
        if (is_array($result)
            && isset($result['details'][0]['issue'])
            && in_array($result['details'][0]['issue'], array('PAYMENT_SOURCE_INFO_CANNOT_BE_VERIFIED', 'PAYMENT_SOURCE_DECLINED_BY_PROCESSOR', 'PAYMENT_SOURCE_CANNOT_BE_USED'), true)
            && defined('MODULE_PAYMENT_PAYPALPUI_'.$result['details'][0]['issue'])
            )
        {
          // its request to try again answers the repeat, not the kept order
          if ($result['details'][0]['issue'] == 'PAYMENT_SOURCE_INFO_CANNOT_BE_VERIFIED') {
            $messageStack->add_session('global', MODULE_PAYMENT_PAYPALPUI_PAYMENT_UNCONFIRMED_RETRY_ANSWER);
          }
          $messageStack->add_session('global', constant('MODULE_PAYMENT_PAYPALPUI_'.$result['details'][0]['issue']));
        }

        // PayPal may still complete the order, so it keeps its bookings and the same attempt cannot pay twice
        $_SESSION['paypal_payment_forbidden'][] = $this->code;
        $this->keep_unconfirmed_order('', 'PayPal-Request-Id: '.$this->get_order_request_id().', Invoice ID: '.$this->get_config('PAYPAL_CONFIG_INVOICE_PREFIX').$_SESSION['tmp_oID'].' - order creation not confirmed, please check this order in PayPal', MODULE_PAYMENT_PAYPALPUI_PAYMENT_UNCONFIRMED, true);
      }
    }

    if (is_array($result)) {
      $disable = false;
      if (isset($result['details'])
          && is_array($result['details'])
          && isset($result['details'][0])
          )
      {
        if (!in_array($result['details'][0]['issue'], array('PAYMENT_SOURCE_INFO_CANNOT_BE_VERIFIED', 'BILLING_ADDRESS_INVALID', 'SHIPPING_ADDRESS_INVALID'))) {
          $disable = true;
        }
        $messageStack->add_session('paypalerror', (defined('MODULE_PAYMENT_PAYPALPUI_'.$result['details'][0]['issue']) ? constant('MODULE_PAYMENT_PAYPALPUI_'.$result['details'][0]['issue']) : MODULE_PAYMENT_PAYPALPUI_TEXT_ERROR_MESSAGE));
      }
    } else {
      $_SESSION['paypal']['OrderID'] = $result;

      // linked before the wait for the decision, so the webhook finds the order also when the customer does not
      // come back; without the link it finds the order through its invoice id
      $link = $this->link_payment($result, $_SESSION['tmp_oID']);
      if ($link !== 'new' && $link !== 'existing') {
        $this->LoggingManager->log('WARNING', 'Payment link not saved', array('order_id' => $result, 'orders_id' => (int)$_SESSION['tmp_oID']));
      }
    }

    if ($_SESSION['paypal']['OrderID'] == '') {
      if ($disable === true) {
        $_SESSION['paypal_payment_forbidden'][] = $this->code;
      }
      $this->remove_order($_SESSION['tmp_oID']);
      xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
    }

    $refused = false;
    $wait = 0;
    for ($i = 0; $i <= 10; $i ++) {
      $wait += $i * 0.5;
      sleep($wait);

      $PayPalOrder = $this->GetOrder($_SESSION['paypal']['OrderID']);
      if (!is_object($PayPalOrder)
          || !isset($PayPalOrder->status)
          )
      {
        continue;
      }

      if ($PayPalOrder->status == 'COMPLETED' || $PayPalOrder->status == 'PENDING_APPROVAL') {

        if ($PayPalOrder->status == 'COMPLETED') {
          $this->FinishOrderPui($_SESSION['tmp_oID'], $PayPalOrder);
        }

        // a customer who never arrives at the return cannot start a second PayPal order, after_process() lifts it;
        // checkout_process.php builds the module without update_status(), so the return itself still completes
        $_SESSION['paypal_payment_forbidden'][] = $this->code;
        xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PROCESS, '', 'SSL'));
      } elseif (in_array($PayPalOrder->status, array('DENIED', 'REVERSED', 'VOIDED'), true)) {
        $refused = true;
        break;
      }
    }

    $_SESSION['paypal_payment_forbidden'][] = $this->code;

    // PayPal took the order, only a refusal shows that it will not complete it
    if ($refused === false) {
      $this->keep_unconfirmed_order($_SESSION['paypal']['OrderID'], '', MODULE_PAYMENT_PAYPALPUI_PAYMENT_UNCONFIRMED, true);
    }

    // the refusal books back once: whoever sets send_order 4 on the link books back, also when the link was not
    // saved before; a webhook that set it already has booked back, and a later one books back nothing more
    xtc_db_query("UPDATE ".TABLE_PAYPAL_PAYMENT."
                     SET send_order = 4
                   WHERE payment_id = '".xtc_db_input($_SESSION['paypal']['OrderID'])."'
                     AND orders_id = '".(int)$_SESSION['tmp_oID']."'
                     AND send_order IN (-1, 1)", 'db_link', $refused_info);
    $book_back = (is_array($refused_info) && $refused_info['success'] === true && (int)$refused_info['affected_rows'] == 1);
    if ($book_back === false) {
      $link_query = xtc_db_query("SELECT paypal_id,
                                         send_order
                                    FROM ".TABLE_PAYPAL_PAYMENT."
                                   WHERE payment_id = '".xtc_db_input($_SESSION['paypal']['OrderID'])."'");
      $link = (($link_query !== false && xtc_db_num_rows($link_query) > 0) ? xtc_db_fetch_array($link_query) : false);
      if ($link !== false && in_array((int)$link['send_order'], array(-1, 1), true)) {
        // the mark was not saved, one more try; otherwise the webhook books back later
        xtc_db_query("UPDATE ".TABLE_PAYPAL_PAYMENT."
                         SET send_order = 4
                       WHERE paypal_id = '".(int)$link['paypal_id']."'
                         AND send_order IN (-1, 1)", 'db_link', $refused_info);
        $book_back = (is_array($refused_info) && $refused_info['success'] === true && (int)$refused_info['affected_rows'] == 1);
      } elseif ($link_query !== false && $link === false) {
        xtc_db_query("INSERT IGNORE INTO ".TABLE_PAYPAL_PAYMENT."
                                  (orders_id, payment_id, payer_id, transaction_id, send_order)
                           VALUES ('".(int)$_SESSION['tmp_oID']."', '".xtc_db_input($_SESSION['paypal']['OrderID'])."', '', '', '4')", 'db_link', $refused_info);
        $book_back = (is_array($refused_info) && $refused_info['success'] === true && (int)$refused_info['affected_rows'] == 1);
      }
    }

    if ($book_back === true) {
      // cancel pp order
      $this->remove_order($_SESSION['tmp_oID']);
    } else {
      $this->LoggingManager->log('WARNING', 'Invoice refused, booked back elsewhere or link not saved', array('order_id' => $_SESSION['paypal']['OrderID'], 'orders_id' => (int)$_SESSION['tmp_oID']));
    }
    xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
  }


  // a return to an order whose invoice PayPal refused meanwhile completes nothing, the refusal booked it back
  function before_process() {
    global $messageStack;

    if (isset($_SESSION['tmp_oID']) && is_numeric($_SESSION['tmp_oID'])) {
      $refused_query = xtc_db_query("SELECT paypal_id
                                       FROM ".TABLE_PAYPAL_PAYMENT."
                                      WHERE orders_id = '".(int)$_SESSION['tmp_oID']."'
                                        AND send_order = '4'");
      if ($refused_query === false) {
        // without the answer the return does not complete, the customer tries again
        xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'checkout_error=running', 'SSL'));
      }
      if (xtc_db_num_rows($refused_query) > 0) {
        unset($_SESSION['paypal']);
        unset($_SESSION['tmp_oID']);
        unset($_SESSION['payment_nonce']);
        $messageStack->add_session('paypalerror', MODULE_PAYMENT_PAYPALPUI_PAYMENT_SOURCE_DECLINED_BY_PROCESSOR);
        xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
      }
    }

    return parent::before_process();
  }


  function before_send_order() {    
    $_SESSION['paypal']['send'] = 1;
    return true;
  }


  function after_process() {
    global $insert_id;

    $PayPalOrder = $this->GetOrder($_SESSION['paypal']['OrderID']);

    $transaction_id = '';
    $status_id = $this->order_status_pending;
    
    if (is_object($PayPalOrder)
        && isset($PayPalOrder->status)
        )
    {
      if ($PayPalOrder->status == 'COMPLETED') {
        $status_id = $this->order_status_success;
      }

      if (isset($PayPalOrder->purchase_units[0]->payments)) {
        $transaction_id = $PayPalOrder->purchase_units[0]->payments->captures[0]->id;
      }

      if (isset($PayPalOrder->payer->payer_id)) {
        $_SESSION['paypal']['PayerID'] = $PayPalOrder->payer->payer_id;
      }
    }
    
    $webhook_done = false;
    $link_query = xtc_db_query("SELECT paypal_id,
                                       send_order
                                  FROM ".TABLE_PAYPAL_PAYMENT."
                                 WHERE payment_id = '".xtc_db_input($_SESSION['paypal']['OrderID'])."'
                                   AND orders_id = '".(int)$insert_id."'");
    if ($link_query !== false && xtc_db_num_rows($link_query) > 0) {
      // the link of the creation gets its references; a mail state the webhook moved on stays
      $link = xtc_db_fetch_array($link_query);
      // the webhook handled the decision before the customer came back (mail sent or under way, or refused),
      // its status stays; a pending mail (1) leaves the status to this return
      $webhook_done = in_array((int)$link['send_order'], array(0, 2, 3, 4), true);
      xtc_db_query("UPDATE ".TABLE_PAYPAL_PAYMENT."
                       SET payer_id = '".xtc_db_input($_SESSION['paypal']['PayerID'])."',
                           transaction_id = IF(transaction_id = '', '".xtc_db_input($transaction_id)."', transaction_id),
                           send_order = IF(send_order < 0, '".(int)$_SESSION['paypal']['send']."', send_order)
                     WHERE paypal_id = '".(int)$link['paypal_id']."'");
    } else {
      $sql_data_array = array(
        'orders_id' => $insert_id,
        'payment_id' => $_SESSION['paypal']['OrderID'],
        'payer_id' => $_SESSION['paypal']['PayerID'],
        'transaction_id' => $transaction_id,
        'send_order' => $_SESSION['paypal']['send'],
      );
      xtc_db_perform(TABLE_PAYPAL_PAYMENT, $sql_data_array);
    }

    if ($webhook_done === true) {
      $this->add_order_history('Order ID: '.$_SESSION['paypal']['OrderID'], $insert_id);
    } else {
      $this->update_order('Order ID: '.$_SESSION['paypal']['OrderID'], $status_id, $insert_id);
    }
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
