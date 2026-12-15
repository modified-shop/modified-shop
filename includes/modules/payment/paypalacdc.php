<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/


// include needed classes
require_once(DIR_FS_EXTERNAL.'paypal/classes/PayPalPaymentV2.php');


class paypalacdc extends PayPalPaymentV2 {

  var $code;
  var $description;
  var $enabled;
  var $tmpOrders;
  var $tmpStatus;
  var $form_action_url;
  var $allowed_zones;

  function __construct() {
    global $order;

    $this->allowed_zones = array('AU', 'AT', 'BE', 'BG', 'CA', 'CN', 'CY', 'CZ', 'DE', 'DK', 'EE', 'FI', 'FR', 'GR', 'HK', 'HU', 'IE', 'IT', 'JP', 'LV', 'LI', 'LT', 'LU', 'MT', 'NL', 'NO', 'PL', 'PT', 'RO', 'SG', 'SK', 'SI', 'ES', 'SE', 'GB', 'US');

    PayPalPaymentV2::__construct('paypalacdc');

    if (PayPalPaymentBase::check_install() === true) {
      $this->tmpOrders = true;
      $this->tmpStatus = (int) (($this->get_config('PAYPAL_ORDER_STATUS_PENDING_ID') > 0) ? $this->get_config('PAYPAL_ORDER_STATUS_PENDING_ID') : DEFAULT_ORDERS_STATUS_ID);
      $this->form_action_url = '';
    }
  }


  function update_status() {
    global $order;

    if ($order->info['currency'] == 'MXN') {
      $this->allowed_zones[] = 'MX';
    }
    
    $this->enabled = false;
    if (isset($order->billing['country']['iso_code_2'])
        && in_array($order->billing['country']['iso_code_2'], $this->allowed_zones)
        && in_array($order->info['currency'], array('EUR'))
        )
    {
      $this->enabled = true;
    }

    parent::update_status();
  }


  function confirmation() {
    return array ('title' => $this->description);
  }


  function process_button() {
    global $order, $smarty;
    
    $paypal_smarty = new Smarty();
    $paypal_smarty->assign('language', $_SESSION['language']);
    $paypal_smarty->caching = 0;

    if ($this->get_config('MODULE_PAYMENT_'.strtoupper($this->code).'_SAVE_PAYMENT') == '1'
        && function_exists('css_button')
        && isset($_SESSION['account_type'])
        && $_SESSION['account_type'] == '0'
        )
    {
      $paypal_smarty->assign('SAVE_PAYMENT_CHECKBOX', xtc_draw_checkbox_field('save_payment', 'save_payment', false, 'id="save_payment"').xtc_draw_hidden_field('payment_method', $this->code));
    
      $vault_id = $this->getVaultId($_SESSION['customer_id'], 'card');
      if (!is_null($vault_id)) {
        $result = $this->GetVaultDetails($vault_id);          
        
        if (isset($result->id) 
            && $result->id == $vault_id
            && isset($result->payment_source->card)
            )
        {          
          $card_details = array(
            'last_digits' => $result->payment_source->card->last_digits,
            'brand' => $result->payment_source->card->brand,
            'expiry' => $result->payment_source->card->expiry,
          );
          
          $button = xtc_image_submit('button_confirm_order.gif', '%s', ' id="button_checkout_confirmation_vault"');
          $button = str_replace(array('title="%s"', '%s</button>'), array('title="'.IMAGE_BUTTON_CONFIRM_ORDER.'"', IMAGE_BUTTON_CONFIRM_ORDER.'</button>'), $button);
          $button = str_replace('%s', sprintf('Kaufen mit <span class="brand">%s</span> <span class="expiry">%s</span> <span class="last_digits">%s</span>', $card_details['brand'], $card_details['expiry'], $card_details['last_digits']), $button);
            
          $paypal_smarty->assign('VAULT_FORM_ACTION', xtc_draw_form('checkout_confirmation_vault', xtc_href_link(FILENAME_CHECKOUT_PROCESS, '', 'SSL'), 'post', 'name="checkout_confirmation_vault"').xtc_draw_hidden_field('payment_method', $this->code));
          $paypal_smarty->assign('VAULT_BUTTON', $button);
          $paypal_smarty->assign('VAULT_FORM_END', '</form>');
          
          $smarty->clear_assign('CHECKOUT_BUTTON');
          $smarty->clear_assign('CHECKOUT_FORM_END');
          
          $paypal_smarty->assign('CHECKOUT_BUTTON', xtc_image_submit('button_confirm_order.gif', IMAGE_BUTTON_CONFIRM_ORDER, ' id="button_checkout_confirmation"'));
          $paypal_smarty->assign('CHECKOUT_FORM_END', '</form>');
        }
      }
    }
    
    $tpl_file = DIR_FS_EXTERNAL.'paypal/templates/acdc.html';
    if (is_file(DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/module/paypal/acdc.html')) {
      $tpl_file = DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/module/paypal/acdc.html';
    }
    $process_button = $paypal_smarty->fetch($tpl_file);

    $tpl_file = DIR_FS_EXTERNAL.'paypal/templates/pui_error.html';
    if (is_file(DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/module/paypal/pui_error.html')) {
      $tpl_file = DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/module/paypal/pui_error.html';
    }
    $paypal_smarty->assign('error_message', addslashes(TEXT_PAYPAL_ERROR_NOT_AVAILABLE));
    $info = $paypal_smarty->fetch($tpl_file);
    $info = trim(str_replace(array("\r", "\n"), '', $info));

    $order_url = DIR_WS_BASE.'ajax.php?ext=create_paypal_order&payment_method='.$this->code;
    $error_url = xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL');

    $process_button .= sprintf($this->get_js_sdk('true'), "
      var el_acdc_error = document.querySelector('#apms_error');
      var el_acdc_overlay = document.querySelector('.apms_overlay');
      var el_checkout_confirmation = document.querySelector('#checkout_confirmation');
      var el_button_checkout_confirmation = document.querySelector('#button_checkout_confirmation');

      for (let i = 0; i < el_checkout_confirmation.children.length; i++) {
        if (el_checkout_confirmation.children[i].className != 'apms_form'
            && el_checkout_confirmation.children[i].tagName != 'apms_alternate'
            && el_checkout_confirmation.children[i].className.indexOf('apms_notice') < 0
            && el_checkout_confirmation.children[i].tagName != 'SCRIPT'
            && el_checkout_confirmation.children[i].tagName != 'LINK'
            )
        {
          el_checkout_confirmation.children[i].classList.add('el_payment_confirmation');
        }
      }
      var el_payment_confirmation = document.querySelector('.el_payment_confirmation');
      var el_payment_confirmation_style = window.getComputedStyle(el_payment_confirmation, null).display;

      el_button_checkout_confirmation.addEventListener('click', (event) => {
        el_acdc_error.innerHTML = '';
        el_acdc_error.style = 'display: none';
        el_acdc_overlay.style = 'display: block';
      });

      const cardFields = paypal.CardFields({
        createOrder: function () {
          var formdata = $('#checkout_confirmation').serializeArray();
          formdata.push({name: 'paypal_ajax_token', value: '".$this->get_ajax_token()."'});
          return $.ajax({
            type: 'POST',
            url: '".$order_url."',
            data: formdata,
            dataType: 'json'
          });
        },
        onApprove: function (data) {
          $.get('".DIR_WS_BASE."ajax.php', {ext: 'check_paypal_order', payment_method: 'paypalacdc'}, function(result) {
            if (result === true) {
              // redirect to complete order
              document.dispatchEvent(new Event('checkout:processing'));
              window.location.href = '".xtc_href_link(FILENAME_CHECKOUT_PROCESS, '', 'SSL')."';
            } else {
              var msg = '".decode_htmlentities(MODULE_PAYMENT_PAYPALACDC_TEXT_ERROR_MSG)."';
              display_error_acdc(msg);
            }
          }).fail(function() {
            var msg = '".decode_htmlentities(MODULE_PAYMENT_PAYPALACDC_TEXT_ERROR_MSG)."';
            display_error_acdc(msg);
          });
        },
        onError: function (err) {
          var msg = '".decode_htmlentities(MODULE_PAYMENT_PAYPALACDC_TEXT_ERROR_MSG)."';
          display_error_acdc(msg);
        },
        style: {
          'input': {
            'height': '42px',
            'font-size': '14px',
          },
          '.invalid': {
            'color': '#e74c3c'
          }
        }
      });

      if (cardFields.isEligible()) {
        Promise.all([
          cardFields.NumberField({
            placeholder: '".decode_htmlentities(MODULE_PAYMENT_PAYPALACDC_TEXT_CARDNUMBER_PLACEHOLDER)."'
          }).render('#card-number'),
          cardFields.ExpiryField({
            placeholder: '".decode_htmlentities(MODULE_PAYMENT_PAYPALACDC_TEXT_EXPIRATION_PLACEHOLDER)."'
          }).render('#expiration-date'),
          cardFields.CVVField({
            placeholder: '".decode_htmlentities(MODULE_PAYMENT_PAYPALACDC_TEXT_CVV_PLACEHOLDER)."'
          }).render('#cvv'),
          cardFields.NameField({
            placeholder: '".decode_htmlentities(MODULE_PAYMENT_PAYPALACDC_TEXT_CARDHOLDER_PLACEHOLDER)."'
          }).render('#card-holder')
        ]).then(function () {
          el_acdc_overlay.style = 'display: none';

          el_checkout_confirmation.addEventListener('submit', (event) => {
            event.preventDefault();

            cardFields.submit({
              billingAddress: {
                addressLine1: '".$this->encode_utf8($order->billing['street_address'])."',
                ".(($order->billing['suburb'] != '') ? "addressLine2: '".$this->encode_utf8($order->billing['suburb'])."'," : '')."
                ".((isset($order->billing['state']) && $order->billing['state'] != '') ? "adminArea1: '".$this->encode_utf8(xtc_get_zone_code($order->billing['country_id'], $order->billing['zone_id'], $order->billing['state']))."'," : '')."
                adminArea2: '".$this->encode_utf8($order->billing['city'])."',
                postalCode: '".$this->encode_utf8($order->billing['postcode'])."',
                countryCode: '".$this->encode_utf8($order->billing['country']['iso_code_2'])."'
              }
            }).catch(function (err) {
              console.log(err);
              var msg = '".decode_htmlentities(MODULE_PAYMENT_PAYPALACDC_TEXT_ERROR_MSG)."';
              display_error_acdc(msg);
            });
          });
        }).catch(function (err) {
          console.log(err);
          var msg = '".decode_htmlentities(MODULE_PAYMENT_PAYPALACDC_TEXT_ERROR_MSG)."';
          display_error_acdc(msg);
        });
      } else {
        // redirects if the merchant isn't eligible
        window.location.href = '".$error_url."';
      }

      function display_error_acdc(msg) {
        el_acdc_overlay.style = 'display: none';
        el_acdc_error.style = 'display: block';
        el_payment_confirmation.style = 'display: ' + el_payment_confirmation_style;
        el_acdc_error.innerHTML = msg;
      }
    ", "$('#checkout_confirmation').replaceWith('".$info."');");

    return $process_button;
  }

  
  function before_process() {
    global $messageStack;
    
    if (isset($_POST['payment_method'])
        && $_POST['payment_method'] == $this->code
        )
    {
      $vault_id = $this->getVaultId($_SESSION['customer_id'], 'card');
      
      if (!is_null($vault_id)) {
        $payment_source = array(
          'payment_source' => array(
            'card' => array(
              'vault_id' => $vault_id,
              'attributes' => array(
                'verification' => array(
                  'method' => 'SCA_WHEN_REQUIRED',
                )
              ),
              'stored_credential' => array(
                'payment_initiator' => 'CUSTOMER',
                'payment_type' => 'UNSCHEDULED',
                'usage' => 'SUBSEQUENT',
              )
            )
          )
        );

        $_SESSION['paypal'] = array(
          'cartID' => $_SESSION['cart']->cartID,
          'OrderID' => $this->CreateOrder($payment_source)
        );

        if ($_SESSION['paypal']['OrderID'] == '') {
          xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
        }        
      } else {
        xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
      }
    }
  }
  
  
  function payment_action() {
    global $insert_id, $tmp;

    if (!isset($_SESSION['paypal']['OrderID'])) {
      // cancel pp order
      unset($_SESSION['paypal']);
      $this->remove_order($_SESSION['tmp_oID']);
      xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
    }

    $result = $this->FinishOrder($insert_id);
    // a pending capture or an authorization is money PayPal holds, the webhook reports the outcome
    if ($result->status == 'COMPLETED' && in_array($result->transaction_status, array('COMPLETED', 'PENDING', 'CREATED'), true)) {
      $tmp = false;
      return;
    }

    // cancel pp order
    unset($_SESSION['paypal']);
    $this->remove_order($_SESSION['tmp_oID']);
    xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
  }


  // the configured liability-shift policy for card fields and vault cards, checked by FinishOrder() right before
  // PayPal captures; a payment PayPal confirmed already is not checked again
  protected function capture_allowed($OrderID) {
    return ($this->CheckLiabilityShift($OrderID) === true);
  }


  // a checkout called again for its kept order skips payment_action(), the payment of a request that ended
  // before its completion is finished here
  function before_send_order() {
    if (isset($_SESSION['paypal']['OrderID'])) {
      $this->payment_action();
    }

    return false;
  }


  function after_process() {
    unset($_SESSION['paypal']);
  }


  function success() {
    return false;
  }


  function install() {
    parent::install();
  }


  function keys() {
    return array(
      'MODULE_PAYMENT_PAYPALACDC_STATUS',
      'MODULE_PAYMENT_PAYPALACDC_ALLOWED',
      'MODULE_PAYMENT_PAYPALACDC_ZONE',
      'MODULE_PAYMENT_PAYPALACDC_SORT_ORDER'
    );
  }

}
