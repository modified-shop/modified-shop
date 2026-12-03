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
      // come back; only once the module update completed the event table, whose records the return checks
      if ($this->get_config('PAYPAL_WEBHOOK_EVENT_TABLE', false) == '1') {
        $link = $this->link_payment($result, $_SESSION['tmp_oID']);
        if ($link !== 'new' && $link !== 'existing') {
          $this->LoggingManager->log('WARNING', 'Payment link not saved', array('order_id' => $result, 'orders_id' => (int)$_SESSION['tmp_oID']));
        }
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

    // cancel pp order
    $this->remove_order($_SESSION['tmp_oID']);
    xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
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
    
    $link_where = "payment_id = '".xtc_db_input($_SESSION['paypal']['OrderID'])."'
                   AND orders_id = '".(int)$insert_id."'";
    $link_sql = "SELECT paypal_id
                   FROM ".TABLE_PAYPAL_PAYMENT."
                  WHERE ".$link_where;
    $link_query = xtc_db_query($link_sql);
    if ($link_query === false) {
      // read once more, a failed read cannot tell a missing link from an existing one
      $link_query = xtc_db_query($link_sql);
    }
    $linked = ($link_query === false || xtc_db_num_rows($link_query) > 0);
    if ($linked === true) {
      if ($link_query === false) {
        // only an update, a second row for the same PayPal order would hide the first one from the webhook; without a
        // link from the creation the order stays unlinked, the merchant links it
        $this->LoggingManager->log('ERROR', 'Payment link not read', array('order_id' => $_SESSION['paypal']['OrderID'], 'orders_id' => (int)$insert_id));
      }
      // the link of the creation gets its references and the mail state of the return
      xtc_db_query("UPDATE ".TABLE_PAYPAL_PAYMENT."
                       SET payer_id = '".xtc_db_input($_SESSION['paypal']['PayerID'])."',
                           transaction_id = IF(transaction_id = '', '".xtc_db_input($transaction_id)."', transaction_id),
                           send_order = IF(send_order < 0, '".(int)$_SESSION['paypal']['send']."', send_order)
                     WHERE ".$link_where, 'db_link', $link_info);
      if (!is_array($link_info) || $link_info['success'] !== true) {
        // send_order stays -1, the webhook sends no order mail; the merchant sends it
        $this->LoggingManager->log('ERROR', 'Payment link not updated', array('order_id' => $_SESSION['paypal']['OrderID'], 'orders_id' => (int)$insert_id));
      }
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

    // a late return: the webhook recorded an event of this order already and PayPal does not deliver it again, so an
    // event that sets a status decides it and the order mail goes out here; read after the link update, while the
    // webhook reads the mail state after its record, so one of both sends the mail
    $notified = 0;
    $keep_status = false;
    $events = (($linked === true) ? $this->webhook_events($insert_id) : false);
    if ($events === null) {
      // the webhook may have handled an event already, even with the status of the creation: the mail goes out under
      // the claim, the status stays
      $this->LoggingManager->log('WARNING', 'Webhook events not read', array('orders_id' => (int)$insert_id));
    }
    if ($events === null || (is_array($events) && (int)$events['events'] > 0)) {
      $keep_status = ($events === null || (int)$events['deciding'] > 0);

      if (is_object($PayPalOrder)
          && isset($PayPalOrder->status)
          && $PayPalOrder->status == 'COMPLETED'
          && isset($PayPalOrder->purchase_units[0]->payments->captures[0]->status)
          && $PayPalOrder->purchase_units[0]->payments->captures[0]->status == 'COMPLETED'
          )
      {
        // the mail shows the bank details, the webhook may not have stored them yet
        $this->FinishOrderPui($insert_id, $PayPalOrder);
        if ($this->pui_instructions_saved($insert_id) !== true) {
          // the mail stays pending, a later delivery of an open event sends it, otherwise the merchant
          $this->LoggingManager->log('ERROR', 'Order mail pending', array('orders_id' => (int)$insert_id, 'reason' => 'payment instructions not saved'));
        } else {
          // the same claim as in the webhook, only one of both sends
          xtc_db_query("UPDATE ".TABLE_PAYPAL_PAYMENT."
                           SET send_order = 3
                         WHERE ".$link_where."
                           AND send_order = 1", 'db_link', $sending_info);
          if (is_array($sending_info) && $sending_info['success'] === true && (int)$sending_info['affected_rows'] == 1) {
            require_once(DIR_FS_INC.'send_order_mail.inc.php');
            $customer_mail_sent = false;
            $mail_processed = send_order_mail($insert_id, false, false, $customer_mail_sent);
            xtc_db_query("UPDATE ".TABLE_PAYPAL_PAYMENT."
                             SET send_order = '".(($mail_processed === true) ? 0 : 2)."'
                           WHERE ".$link_where, 'db_link', $sent_info);
            $notified = (($customer_mail_sent === true) ? 1 : 0);
            if (!is_array($sent_info) || $sent_info['success'] !== true) {
              // send_order stays 3: no second mail, the merchant checks this order with the delivery result
              $this->LoggingManager->log('ERROR', 'Order mail state not saved', array('orders_id' => (int)$insert_id, 'mail_processed' => $mail_processed, 'customer_mail_sent' => $customer_mail_sent));
            }
            if ($mail_processed !== true) {
              // no delivery of a handled event follows, the merchant sends the mail
              $this->LoggingManager->log('ERROR', 'Order mail not sent', array('orders_id' => (int)$insert_id, 'customer_mail_sent' => $customer_mail_sent));
            }
          } elseif (!is_array($sending_info) || $sending_info['success'] !== true) {
            $this->LoggingManager->log('ERROR', 'Order mail not sent', array('orders_id' => (int)$insert_id));
          }
        }
      } elseif (!is_object($PayPalOrder) || !isset($PayPalOrder->status)) {
        // without the order the mail stays pending, a later capture event still sends it
        $this->LoggingManager->log('ERROR', 'Order mail pending', array('orders_id' => (int)$insert_id));
      }
    }

    // the status moves only from the status of the creation and only while no event that sets a status is recorded,
    // which also holds for an event recorded after the read
    $status_entry = -1;
    if ($keep_status !== true && (int)$status_id != (int)$this->tmpStatus) {
      $status_entry = $this->update_order('Order ID: '.$_SESSION['paypal']['OrderID'], $status_id, $insert_id, $notified, false, $this->tmpStatus, is_array($events));
    }
    if ($status_entry === -1) {
      // the status is the webhook's, applied or about to be applied, or stays the one of the creation
      $this->add_order_history('Order ID: '.$_SESSION['paypal']['OrderID'], $insert_id, $notified);
    }
    unset($_SESSION['paypal']);
    // only the own block is lifted, another module stays blocked after its unconfirmed payment
    if (isset($_SESSION['paypal_payment_forbidden']) && is_array($_SESSION['paypal_payment_forbidden'])) {
      $_SESSION['paypal_payment_forbidden'] = array_values(array_diff($_SESSION['paypal_payment_forbidden'], array($this->code)));
    }
  }


  // the events of the order the webhook recorded, which it does only after the checkout window and before it handles
  // one; read only for an order linked at its creation, which has the event table; null when they cannot be read.
  // deciding counts those that set a status, applied or still being applied
  private function webhook_events($orders_id) {
    $events_query = xtc_db_query("SELECT COUNT(*) AS events,
                                         IFNULL(SUM(orders_status >= 0), 0) AS deciding
                                    FROM ".TABLE_PAYPAL_WEBHOOK_EVENT."
                                   WHERE orders_id = '".(int)$orders_id."'");
    if ($events_query === false || xtc_db_num_rows($events_query) < 1) {
      return null;
    }

    return xtc_db_fetch_array($events_query);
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
