<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 array(www.modified-shop.org)
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/


  // compatibillity
  defined('DIR_WS_BASE') OR define('DIR_WS_BASE', '');

  // database tables
  defined('TABLE_PAYPAL_PAYMENT') OR define('TABLE_PAYPAL_PAYMENT', 'paypal_payment');
  defined('TABLE_PAYPAL_CONFIG') OR define('TABLE_PAYPAL_CONFIG', 'paypal_config');
  defined('TABLE_PAYPAL_INSTRUCTIONS') OR define('TABLE_PAYPAL_INSTRUCTIONS', 'paypal_instructions');
  defined('TABLE_PAYPAL_TRACKING') OR define('TABLE_PAYPAL_TRACKING', 'paypal_tracking');
  defined('TABLE_PAYPAL_VAULT') OR define('TABLE_PAYPAL_VAULT', 'paypal_vault');

  // include needed functions
  require_once(DIR_FS_EXTERNAL.'paypal/functions/PayPalFunctions.php');
  require_once(DIR_FS_INC.'xtc_random_charcode.inc.php');

  // include needed classes
  require_once(DIR_FS_EXTERNAL.'paypal/classes/PayPalPaymentBase.php');
  require_once(DIR_FS_CATALOG.'includes/classes/class.logger.php');

  use PayPalClient\PayPalClient;
  use PayPalCheckoutSdk\Core\PayPalHttpClient;
  use PayPalCheckoutSdk\Core\AccessToken;
  use PayPalCheckoutSdk\Core\AccessTokenRequest;
  use PayPalCheckoutSdk\Core\SandboxEnvironment;
  use PayPalCheckoutSdk\Core\ProductionEnvironment;
  use PayPalCheckoutSdk\Core\GenerateClientTokenRequest;
  use PayPalCheckoutSdk\Orders\OrdersCreateRequest;
  use PayPalCheckoutSdk\Orders\OrdersGetRequest;
  use PayPalCheckoutSdk\Orders\OrdersCaptureRequest;
  use PayPalCheckoutSdk\Orders\OrdersPatchRequest;
  use PayPalCheckoutSdk\Orders\OrdersAuthorizeRequest;
  use PayPalCheckoutSdk\Orders\OrdersConfirmRequest;
  use PayPalCheckoutSdk\Orders\OrdersTrackRequest;
  use PayPalCheckoutSdk\Orders\OrdersPatchTrackRequest;
  use PayPalCheckoutSdk\Payments\CapturesRefundRequest;
  use PayPalCheckoutSdk\Payments\AuthorizationsCaptureRequest;
  use PayPalCheckoutSdk\Vault\VaultGetRequest;
  
  // language
  if (is_file(DIR_FS_EXTERNAL.'paypal/lang/'.$_SESSION['language'].'.php')) {
    require_once(DIR_FS_EXTERNAL.'paypal/lang/'.$_SESSION['language'].'.php');
  } else {
    require_once(DIR_FS_EXTERNAL.'paypal/lang/english.php');
  }


  class PayPalPaymentV2 extends PayPalPaymentBase {

    var $code;
    var $loglevel;
    var $logmode;
    var $LoggingManager;
    var $intent;

    function __construct($class) {
      $this->loglevel = ((PayPalPaymentBase::check_install() === true) ? $this->get_config('PAYPAL_LOG_LEVEL') : 'INFO'); 
      $this->logmode = ((PayPalPaymentBase::check_install() === true) ? $this->get_config('PAYPAL_MODE') : 'paypal'); 
      $this->LoggingManager = new LoggingManager(DIR_FS_LOG.'mod_paypal_%s_'.((defined('RUN_MODE_ADMIN')) ? 'admin_' : '').'%s.log', $this->logmode, strtolower($this->loglevel));

      PayPalPaymentBase::init($class);
    }
    
    
    function GenerateClientToken() {
      // auth
      $client = $this->GetClient();
    
      $request = new GenerateClientTokenRequest();

      try {
        $response = $client->execute($request);
        return $response->result;
        
      } catch (PayPalHttp\HttpException $ex) {
        $this->LoggingManager->log('WARNING', 'GenerateClientToken', array('exception' => $ex));
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'GenerateClientToken', array('exception' => $ex));
      }
    }
    

    function GenerateUserToken() {
      // auth
      $client = $this->GetClient();
      
      $customer_id = NULL;
      if (isset($_SESSION['customer_id'])
          && $this->get_config('MODULE_PAYMENT_'.strtoupper($this->code).'_SAVE_PAYMENT') == 1
          )
      {
        $customer_id = $this->getCustomerId($_SESSION['customer_id']);
      }
      
      try {
        $accessTokenResponse = $client->execute(new AccessTokenRequest($this->GetEnvironment(), NULL, $customer_id));
        $accessToken = $accessTokenResponse->result;
        return new AccessToken($accessToken->access_token, $accessToken->id_token, $accessToken->token_type, $accessToken->expires_in);
        
      } catch (PayPalHttp\HttpException $ex) {
        $this->LoggingManager->log('WARNING', 'GenerateUserToken', array('exception' => $ex));
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'GenerateUserToken', array('exception' => $ex));
      }
    }
    
        
    function CreateOrder($payment_source = array(), $error = false, &$retry_refusal = null) {
      global $order, $xtPrice;
      
      // auth
      $client = $this->GetClient();
            
      // shipping cost
      $order->info['shipping_cost'] = 0;
      
      $this->set_number_format($order->info['currency']);
      
      $purchase_unit = array(
        'description' => $this->encode_utf8(mb_substr(MODULE_PAYMENT_PAYPAL_TEXT_ORDER, 0, 127)),
        'soft_descriptor' => $this->encode_utf8(mb_substr(STORE_NAME, 0, 22)),
        'amount' => array(
          'value' => sprintf($this->numberFormat, round(($order->info['total'] + $order->info['shipping_cost']), 2)),
          'currency_code' => $this->encode_utf8($order->info['currency'])
        )
      );

      if (($_SESSION['customers_status']['customers_status_show_price_tax'] == 0 
           && $_SESSION['customers_status']['customers_status_add_tax_ot'] == 1
           ) || ($_SESSION['customers_status']['customers_status_show_price_tax'] == 0 
                 && $_SESSION['customers_status']['customers_status_add_tax_ot'] == 0 
                 && $order->delivery['country_id'] == STORE_COUNTRY
                 )
          ) 
      {
        $purchase_unit['amount']['value'] = sprintf($this->numberFormat, round(($order->info['total'] + $order->info['shipping_cost'] + $order->info['tax']), 2));
      }
      
      $pm_source = 'paypal';
      if ($this->code == 'paypalpui') {
        $pm_source = 'pay_upon_invoice';
        $order_total = $this->calculate_total(2);
        // the unrounded parts tell a rounding difference from one in the parts themselves
        $exact_parts = $exact_total = $exact_scale = 0;
        // a voucher that recalculates the tax also lowers it, which the breakdown cannot show (#3373, #3368)
        $voucher_tax = false;
        foreach ($order_total as $total) {
          if ($total['code'] == 'ot_gv'
              && $total['value'] != 0
              && defined('MODULE_ORDER_TOTAL_GV_CALC_TAX')
              && MODULE_ORDER_TOTAL_GV_CALC_TAX == 'Standard'
              )
          {
            $voucher_tax = true;
          }
          switch ($total['code']) {
            case 'ot_subtotal':
            case 'ot_subtotal_no_tax':
            case 'ot_tax':
              break;
            case 'ot_shipping':
              $exact_parts += $total['value'];
              $exact_scale += abs($total['value']);
              $purchase_unit['amount']['breakdown']['shipping'] = array(
                'value' => sprintf($this->numberFormat, round($total['value'], 2)),
                'currency_code' => $this->encode_utf8($order->info['currency'])
              );
              break;
            case 'ot_total':
              $exact_total = $total['value'];
              $purchase_unit['amount']['value'] = sprintf($this->numberFormat, round($total['value'], 2));
              break;
            default:
              $exact_parts += $total['value'];
              $exact_scale += abs($total['value']);
              if ($total['value'] > 0) {
                if (!isset($purchase_unit['amount']['breakdown']['handling'])) {
                  $purchase_unit['amount']['breakdown']['handling'] = array(
                    'value' => sprintf($this->numberFormat, round($total['value'], 2)),
                    'currency_code' => $this->encode_utf8($order->info['currency'])
                  );
                } else {
                  $purchase_unit['amount']['breakdown']['handling']['value'] += sprintf($this->numberFormat, round($total['value'], 2));
                }
              } else {
                if (!isset($purchase_unit['amount']['breakdown']['discount'])) {
                  $purchase_unit['amount']['breakdown']['discount'] = array(
                    'value' => sprintf($this->numberFormat, round(abs($total['value']), 2)),
                    'currency_code' => $this->encode_utf8($order->info['currency'])
                  );
                } else {
                  $purchase_unit['amount']['breakdown']['discount']['value'] += sprintf($this->numberFormat, round(abs($total['value']), 2));
                }
              }
              break;
          }
        }

        $sum_net = $sum_tax = array();
        $roundings = count($order_total);
        $purchase_unit['items'] = array();
        foreach ($order->products as $product) {
          $exact_parts += $product['final_price'];
          $exact_scale += abs($product['final_price']);
          // net and tax of each piece are rounded
          $roundings += 2 * $product['qty'];
          $product['price_net'] = $product['final_price'];
          $product['tax_value'] = 0;
          $product['single_price_net'] = $product['price'];
          $product['single_tax_value'] = 0;
          if ($_SESSION['customers_status']['customers_status_show_price_tax'] == 1 && $product['tax'] > 0) {
            $product['price_net'] = round($xtPrice->xtcRemoveTax($product['final_price'], $product['tax']), 2);
            $product['tax_value'] = round($xtPrice->xtcGetTax($product['final_price'], $product['tax']), 2);
            $product['single_price_net'] = round($xtPrice->xtcRemoveTax($product['price'], $product['tax']), 2);
            $product['single_tax_value'] = round($xtPrice->xtcGetTax($product['price'], $product['tax']), 2);
          }

          $product['tax'] = (string)$product['tax'];
          if (!isset($sum_net[$product['tax']])) $sum_net[$product['tax']] = 0;
          if (!isset($sum_tax[$product['tax']])) $sum_tax[$product['tax']] = 0;

          $sum_net[$product['tax']] += $product['price_net'];
          $sum_tax[$product['tax']] += $product['tax_value'];

          $item = array(
            'name' => $this->encode_utf8($product['name']),
            'category' => 'PHYSICAL_GOODS',
            'unit_amount' => array(
              'value' => sprintf($this->numberFormat, $product['single_price_net']),
              'currency_code' => $this->encode_utf8($order->info['currency'])
            ),
            'tax' => array(
              'value' => sprintf($this->numberFormat, $product['single_tax_value']),
              'currency_code' => $this->encode_utf8($order->info['currency'])
            ),
            'tax_rate' => sprintf($this->numberFormat, round($product['tax'], 2)),
            'quantity' => $product['qty'],
          );

          $purchase_unit['items'][] = $item;
        }

        if ($this->get_config('PAYPAL_ADD_CART_DETAILS') == '0') {
          $purchase_unit['items'] = array();

          foreach ($sum_net as $tax => $sum) {
            $item = array(
              'name' => $this->encode_utf8(MODULE_PAYMENT_PAYPAL_TEXT_ORDER),
              'category' => 'PHYSICAL_GOODS',
              'unit_amount' => array(
                'value' => sprintf($this->numberFormat, $sum_net[$tax]),
                'currency_code' => $this->encode_utf8($order->info['currency'])
              ),
              'tax' => array(
                'value' => sprintf($this->numberFormat, $sum_tax[$tax]),
                'currency_code' => $this->encode_utf8($order->info['currency'])
              ),
              'tax_rate' => sprintf($this->numberFormat, $tax),
              'quantity' => 1,
            );

            $purchase_unit['items'][] = $item;
          }

          // with the voucher tax the summary also stays as before, the last tax group only
          if ($voucher_tax === true) {
            $purchase_unit['items'] = array_slice($purchase_unit['items'], -1);
          }
        }

        // PayPal checks both totals against the items as they are sent, in whole cents;
        // with the voucher tax the request stays as before, so it is not made to balance with the tax before the voucher
        $item_total = $tax_total = 0;
        if ($voucher_tax === true) {
          $item_total = round(array_sum($sum_net) * 100);
          $tax_total = round(array_sum($sum_tax) * 100);
        } else {
          foreach ($purchase_unit['items'] as $item) {
            $item_total += round($item['unit_amount']['value'] * 100) * $item['quantity'];
            $tax_total += round($item['tax']['value'] * 100) * $item['quantity'];
          }
        }
        $purchase_unit['amount']['breakdown']['item_total'] = array(
          'value' => sprintf($this->numberFormat, $item_total / 100),
          'currency_code' => $this->encode_utf8($order->info['currency'])
        );
        $purchase_unit['amount']['breakdown']['tax_total'] = array(
          'value' => sprintf($this->numberFormat, $tax_total / 100),
          'currency_code' => $this->encode_utf8($order->info['currency'])
        );

        // each part is rounded on its own and can miss the rounded amount by a cent, PayPal rejects that;
        // a voucher that also lowers the tax leaves a difference in the parts, that one is not a rounding,
        // and even a small one counts once it moves the total to another cent
        if ($voucher_tax === false
            && abs($exact_parts - $exact_total) < 0.001
            && $this->round_sum($exact_parts, $exact_scale) == $this->round_sum($exact_total, $exact_scale)
            )
        {
          $this->reconcile_breakdown($purchase_unit['amount'], $roundings);
        }

        if (isset($_SESSION['tmp_oID'])) {
          $purchase_unit['invoice_id'] = $this->get_pui_invoice_id();
        }
      } elseif ($this->code == 'paypalacdc') {
        $pm_source = 'card';
      }
 
      if (isset($payment_source['payment_source'])
          && is_array($payment_source['payment_source'])
          && count($payment_source['payment_source']) == 1
          )
      {
        $pm_source = key($payment_source['payment_source']);        
      }
     
      if (isset($_SESSION['customer_id'])) {
        $purchase_unit['shipping'] = array(
          'name' => array(
            'full_name' => $this->encode_utf8($order->delivery['firstname'].' '.$order->delivery['lastname']),
          ),
          'email_address' => $this->encode_utf8($order->customer['email_address']),
          'address' => array(
            'address_line_1' => $this->encode_utf8($order->delivery['street_address']),
            'address_line_2' => $this->encode_utf8($order->delivery['suburb']),
            'admin_area_1' => $this->encode_utf8((isset($order->delivery['state']) && $order->delivery['state'] != '') ? xtc_get_zone_code($order->delivery['country_id'], $order->delivery['zone_id'], $order->delivery['state']) : ''), // state
            'admin_area_2' => $this->encode_utf8($order->delivery['city']), // city
            'postal_code' => $this->encode_utf8($order->delivery['postcode']),
            'country_code' => $this->encode_utf8($order->delivery['country']['iso_code_2'])
          )
        );

        if ($order->delivery['company'] != '') {
          $purchase_unit['shipping']['address']['address_line_2'] = $this->encode_utf8($order->delivery['company']);
          if ($order->delivery['suburb'] != '') {
            $purchase_unit['shipping']['address']['address_line_1'] = $this->encode_utf8($order->delivery['street_address'].', '.$order->delivery['suburb']);
          }
        }

        $payer = array(
          'email_address' => $this->encode_utf8($order->customer['email_address']),
          'name' => array(
            'given_name' => $this->encode_utf8($order->customer['firstname']),
            'surname' => $this->encode_utf8($order->customer['lastname'])
          ),
          'address' => array(
            'address_line_1' => $this->encode_utf8($order->customer['street_address']),
            'address_line_2' => $this->encode_utf8($order->customer['suburb']),
            'admin_area_1' => $this->encode_utf8((isset($order->customer['state']) && $order->customer['state'] != '') ? xtc_get_zone_code($order->customer['country_id'], $order->customer['zone_id'], $order->customer['state']) : ''), // state
            'admin_area_2' => $this->encode_utf8($order->customer['city']), // city
            'postal_code' => $this->encode_utf8($order->customer['postcode']),
            'country_code' => $this->encode_utf8($order->customer['country']['iso_code_2'])
          )
        );

        if ($order->customer['company'] != '') {
          $payer['address']['address_line_2'] = $this->encode_utf8($order->customer['company']);
          if ($order->customer['suburb'] != '') {
            $payer['address']['address_line_1'] = $this->encode_utf8($order->customer['street_address'].', '.$order->customer['suburb']);
          }
        }
      }
      
      $locale_array = preg_split("/[-_]/", strtolower($_SESSION['language_code']));
      if (count($locale_array) == 1) {
        $locale_array[1] = $locale_array[0];
        if ($locale_array[1] == 'en') {
          $locale_array[1] = 'GB';
        }
      }
      
      $request = new OrdersCreateRequest();
      if ($this->code != 'paypalpui') {
        $request->payPalRequestId(md5($this->code.$_SESSION['cart']->cartID));
      }
      $request->prefer('return=representation');
      $request->body = array(
        'intent' => $this->intent,
        'purchase_units' => array($purchase_unit),
        'payment_source' => array(
          $pm_source => array(
            'experience_context' => array(
              'brand_name' => $this->encode_utf8(STORE_NAME),
              'locale' => $locale_array[0].'-'.strtoupper($locale_array[1]),
              'landing_page' => 'LOGIN',
              'user_action' => 'CONTINUE',
              'cancel_url' => $this->link_encoding(xtc_href_link('callback/paypal/error.php', 'payment_error='.$this->code.'&'.xtc_session_name().'='.xtc_session_id(), 'SSL', false)),
              'return_url' => $this->link_encoding(xtc_href_link(FILENAME_CHECKOUT_PROCESS, xtc_session_name().'='.xtc_session_id(), 'SSL', false)),
            )
          )
        ) 
      );
      
      if (isset($_SESSION['customer_id'])) {
        $request->body['payment_source'][$pm_source]['experience_context']['shipping_preference'] = 'SET_PROVIDED_ADDRESS';
      }
      
      if (isset($payer)) {
        $request->body['payer'] = $payer;
      }
      
      if (count($payment_source) > 0) {
        $request->body = array_merge_recursive($request->body, $payment_source);
      }

      if ($this->code == 'paypal') {
        $request->body['payment_source'][$pm_source]['experience_context']['contact_preference'] = 'UPDATE_CONTACT_INFO';

        if (defined('MODULE_PRODUCTS_ABO_STATUS') 
            && MODULE_PRODUCTS_ABO_STATUS == 'true'
            )
        {
          $items = $sum_net = $sum_tax = array();
          foreach ($order->products as $product) {
            $product['price_net'] = $product['final_price'];
            $product['tax_value'] = 0;
            $product['single_price_net'] = $product['price'];
            $product['single_tax_value'] = 0;
            if ($_SESSION['customers_status']['customers_status_show_price_tax'] == 1 && $product['tax'] > 0) {
              $product['price_net'] = round($xtPrice->xtcRemoveTax($product['final_price'], $product['tax']), 2);
              $product['tax_value'] = round($xtPrice->xtcGetTax($product['final_price'], $product['tax']), 2);
              $product['single_price_net'] = round($xtPrice->xtcRemoveTax($product['price'], $product['tax']), 2);
              $product['single_tax_value'] = round($xtPrice->xtcGetTax($product['price'], $product['tax']), 2);
            }
            
            $product['tax'] = (string)$product['tax'];
            if (!isset($sum_net[$product['tax']])) $sum_net[$product['tax']] = 0;
            if (!isset($sum_tax[$product['tax']])) $sum_tax[$product['tax']] = 0;
            
            if (isset($product['attributes'])
                && is_array($product['attributes'])
                && count($product['attributes']) > 0
                )
            {
              foreach ($product['attributes'] as $attributes) {
                if ($attributes['option_id'] == (int)MODULE_PRODUCTS_ABO_OPTION_ID
                    && $attributes['value_id'] == (int)MODULE_PRODUCTS_ABO_VALUES_ID
                    )
                {
                  $sum_net[$product['tax']] += $product['price_net'];
                  $sum_tax[$product['tax']] += $product['tax_value'];

                  $items[] = array(
                    'description' => $this->encode_utf8($product['name']),
                    'quantity' => $product['qty']
                  );
                }
              }
            }
          }
          
          if (count($items) > 0) {
            $request->body['payment_source'][$pm_source]['attributes'] = array(
              'vault' => array(
                'store_in_vault' => 'ON_SUCCESS',
                'usage_type' => 'MERCHANT',
                'customer_type' => 'CONSUMER',
                'permit_multiple_payment_tokens' => true,
              )
            );
            $request->body['payment_source'][$pm_source]['permit_multiple_payment_tokens'] = 'false';
            $request->body['payment_source'][$pm_source]['usage_type'] = 'MERCHANT';
            $request->body['payment_source'][$pm_source]['customer_type'] = 'CONSUMER';
            $request->body['payment_source'][$pm_source]['usage_pattern'] = 'SUBSCRIPTION_PREPAID';
            $request->body['payment_source'][$pm_source]['shipping'] = $purchase_unit['shipping'];
            $request->body['payment_source'][$pm_source]['billing_plan']['billing_cycles'] = array(
              array(
                'tenure_type' => 'REGULAR',
                'pricing_scheme' => array(
                  'pricing_model' => 'VARIABLE',
                  'price' => array(
                    'value' => sprintf($this->numberFormat, array_sum($sum_net)),
                    'currency_code' => $this->encode_utf8($order->info['currency'])
                  ),
                ),
                'frequency' => array(
                  'interval_unit' => 'DAY',
                  'interval_count' => $_SESSION['orders_frequency'],
                ),
                'total_cycles' => '0',
                'sequence' => '1',
                'start_date' => date('Y-m-d'),
              )
            );

            $request->body['payment_source'][$pm_source]['billing_plan']['product'] = $items;
            $request->body['payment_source'][$pm_source]['billing_plan']['name'] = $this->encode_utf8(STORE_NAME);
          }
        }
      }
            
      if ($this->code == 'paypalexpress') {
        $request->body['payment_source'][$pm_source]['experience_context']['contact_preference'] = 'UPDATE_CONTACT_INFO';
        $request->body['payment_source'][$pm_source]['experience_context']['shipping_preference'] = 'GET_FROM_FILE';
        $request->body['payment_source'][$pm_source]['experience_context']['order_update_callback_config'] = array(
          'callback_events' => array('SHIPPING_OPTIONS'),
          'callback_url' => $this->link_encoding(xtc_href_link('ajax.php', 'ext=get_shipping_methods&'.xtc_session_name().'='.xtc_session_id(), 'SSL', false)),
        );
      }
            
      if ($this->code == 'paypalpui') {
        $request_id = $this->get_order_request_id();
        $request->payPalRequestId($request_id);
        $request->payPalClientMetadataId($_SESSION['paypal']['FraudNetID']);
        if ($error === true) {
          return $this->create_pui_order($client, $request, $request_id, $retry_refusal);
        }
      }

      try {
        $response = $client->execute($request);

        if ($this->code == 'paypalacdc'
            && $response->result->status == 'PAYER_ACTION_REQUIRED'
            )
        {
          $_SESSION['paypal'] = array(
            'cartID' => $_SESSION['cart']->cartID,
            'OrderID' => $response->result->id
          );
          
          $this->redirectOrder($response->result->links, 'payer-action');
        }

        return $response->result->id;
        
      } catch (PayPalHttp\HttpException $ex) {
        $this->LoggingManager->log('WARNING', 'CreateOrder', array('exception' => $ex));
        if ($error === true) {
          return json_decode($ex->getMessage(), true);
        }      
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'CreateOrder', array('exception' => $ex));
        if ($error === true) {
          return json_decode($ex->getMessage(), true);
        }
      }
    }


    protected function get_pui_invoice_id() {
      return $this->get_config('PAYPAL_CONFIG_INVOICE_PREFIX').$_SESSION['tmp_oID'];
    }


    // Keep the request id tied to this local invoice and checkout attempt.
    protected function get_order_request_id() {
      $request_nonce = isset($_SESSION['payment_nonce']) ? $_SESSION['payment_nonce'] : '';

      return md5($this->code.'|'.$_SESSION['cart']->cartID.'|'.$_SESSION['tmp_oID'].'|'.$request_nonce);
    }


    private function create_pui_order($client, $request, $request_id, &$retry_refusal) {
      $retry_refusal = array();
      for ($attempt = 0; $attempt < 2; $attempt++) {
        try {
          $response = $client->execute($request);
          if (isset($response->result->id) && is_string($response->result->id) && $response->result->id !== '') {
            return $response->result->id;
          }
        } catch (PayPalHttp\HttpException $ex) {
          $this->LoggingManager->log('WARNING', 'CreateOrder', array('exception' => $ex));
          // A 4xx response to the first call is a refusal. A refusal of the retry leaves the first result open.
          if ($ex->statusCode >= 400 && $ex->statusCode < 500) {
            $details = json_decode($ex->getMessage(), true);
            $details = is_array($details) ? $details : array();
            if ($attempt === 0) {
              return $details;
            }
            $retry_refusal = $details;
          }
        } catch (Exception $ex) {
          $this->LoggingManager->log('DEBUG', 'CreateOrder', array('exception' => $ex));
        }

        if ($attempt === 0) {
          $this->LoggingManager->log('WARNING', 'PUI CreateOrder retry', array(
            'reason' => 'no answer',
            'request_id' => $request_id,
            'invoice_id' => $request->body['purchase_units'][0]['invoice_id'],
          ));
          sleep(2);
        }
      }
    }
    

    function CreateRecurringOrder($source, $order_id, $vault_id) {
      global $xtPrice;
      
      if (!$this->paypal_order_available($order_id)) {
        return false;
      }
      $existing = xtc_db_query("SELECT payment_id FROM ".TABLE_PAYPAL_PAYMENT."
                                WHERE orders_id = '".(int)$order_id."' LIMIT 1", 'db_link', $query_info);
      if ($existing === false || xtc_db_num_rows($existing) > 0) {
        return false;
      }

      $order = new order($order_id);
      
      // auth
      $client = $this->GetClient();

      $request = new OrdersCreateRequest();
      $request->payPalRequestId(md5($this->code.$order_id));
      $request->prefer('return=representation');

      $purchase_unit = array(
        'description' => $this->encode_utf8(mb_substr(MODULE_PAYMENT_PAYPAL_TEXT_ORDER, 0, 127)),
        'soft_descriptor' => $this->encode_utf8(mb_substr(STORE_NAME, 0, 22)),
        'invoice_id' => $this->get_config('PAYPAL_CONFIG_INVOICE_PREFIX').$order_id,
        'amount' => array(
          'value' => sprintf($this->numberFormat, round(($order->info['pp_total']), 2)),
          'currency_code' => $this->encode_utf8($order->info['currency'])
        )
      );

      $request->body = array(
        'intent' => 'CAPTURE',
        'purchase_units' => array($purchase_unit),
        'payment_source' => array(
          $source => array(
            'vault_id' => $vault_id,
            'stored_credential' => array(
              'payment_initiator' => 'MERCHANT',
              'usage' => 'SUBSEQUENT',
              'usage_pattern' => 'SUBSCRIPTION_PREPAID',              
            )
          )
        ) 
      );
      
      try {
        $response = $client->execute($request);

        $sql_data_array = array(
          'orders_id' => $order_id,
          'payment_id' => $response->result->id,
          'payer_id' => isset($response->result->payer->payer_id) ? $response->result->payer->payer_id : '',
          'transaction_id' => isset($response->result->purchase_units[0]->payments->captures[0]->id)
                              ? $response->result->purchase_units[0]->payments->captures[0]->id : '',
          'send_order' => 1,
        );
        if (!$this->save_paypal_mapping($sql_data_array)) {
          $this->record_paypal_recovery($order_id, $sql_data_array['payment_id']);
          return false;
        }

        if (defined('MODULE_PRODUCTS_ABO_STATUS') 
            && MODULE_PRODUCTS_ABO_STATUS == 'true'
            )
        {
          foreach ($order->products as $product) {
            if (isset($product['attributes'])
                && is_array($product['attributes'])
                && count($product['attributes']) > 0
                )
            {
              foreach ($product['attributes'] as $attributes) {
                if ($attributes['orders_products_options_id'] == (int)MODULE_PRODUCTS_ABO_OPTION_ID
                    && $attributes['orders_products_options_values_id'] == (int)MODULE_PRODUCTS_ABO_VALUES_ID
                    )
                {
                  xtc_db_query("UPDATE ".TABLE_ORDERS."
                                   SET orders_recurring_status = 1
                                 WHERE orders_id = '".(int)$order_id."'");
                  break;
                }
              }
            }
          }
        }
      } catch (PayPalHttp\HttpException $ex) {
        $this->LoggingManager->log('WARNING', 'CreateOrder', array('exception' => $ex));
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'CreateOrder', array('exception' => $ex));
      }
    }


    function CaptureOrder($OrderID, $error = false) {
      global $insert_id;
      
      // auth
      $client = $this->GetClient();

      $request = new OrdersCaptureRequest($OrderID);
      $request->prefer('return=representation');
      
      try {
        $response = $client->execute($request);
        return $response->result;
        
      } catch (PayPalHttp\HttpException $ex) {
        $this->LoggingManager->log('WARNING', 'CaptureOrder', array('exception' => $ex));

        $details = json_decode($ex->getMessage());
        if (isset($details->details)
            && is_array($details->details)
            && isset($details->details[0])
            && isset($details->details[0]->issue)
            && $details->details[0]->issue == 'PAYER_ACTION_REQUIRED'
            )
        {
          $this->redirectOrder($details->links, 'payer-action');
        }
      
        if ($error === true) {
          return json_decode($ex->getMessage(), true);
        }      
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'CaptureOrder', array('exception' => $ex));
        if ($error === true) {
          return json_decode($ex->getMessage(), true);
        }
      }
      
      $PayPalOrder = $this->GetOrder($OrderID);

      if (isset($PayPalOrder->status, $PayPalOrder->links) && $PayPalOrder->status == 'PAYER_ACTION_REQUIRED') {
        $this->redirectOrder($PayPalOrder->links, 'payer-action');
      }
      
      if ($this->is_payment_confirmed($PayPalOrder)) {
        $this->LoggingManager->log('WARNING', 'CaptureOrder recovered', array('order_id' => $OrderID));
        return $PayPalOrder;
      }

      if ($this->is_payment_unknown($PayPalOrder, $ex) || !$this->paypal_order_unpaid($PayPalOrder, $OrderID)) {
        $this->keep_unconfirmed_order($OrderID);
      }

      if (isset($insert_id) && (int)$insert_id > 0) {
        if (!$this->unlink_payment($OrderID, $insert_id)) {
          @$this->stop_paypal_checkout($insert_id, $OrderID);
        }
        $this->remove_order($insert_id);
      }

      $details = json_decode($ex->getMessage());
      if (isset($details->details)
          && is_array($details->details)
          && isset($details->details[0])
          && isset($details->details[0]->issue)
          )
      {
        $_SESSION['paypal_payment_error'] = strtoupper($details->details[0]->issue);
      }
      
      if (!empty($this->paypal_order_locks)) {
        $this->release_paypal_order_locks();
      }
      xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL')); 
    }


    function AuthorizeOrder($OrderID, $error = false) {
      global $insert_id;
      
      // auth
      $client = $this->GetClient();

      $request = new OrdersAuthorizeRequest($OrderID);
      $request->body = '{}';
      $request->prefer('return=representation');
            
      try {
        $response = $client->execute($request);

        if ($this->get_config('PAYPAL_CAPTURE_MANUELL') == '0' && $error === false) {
          return $this->capture_authorization($response->result, $OrderID);
        }
        return $response->result;
        
      } catch (PayPalHttp\HttpException $ex) {
        $this->LoggingManager->log('WARNING', 'AuthorizeOrder', array('exception' => $ex));
        if ($error === true) {
          return json_decode($ex->getMessage(), true);
        }      
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'AuthorizeOrder', array('exception' => $ex));
        if ($error === true) {
          return json_decode($ex->getMessage(), true);
        }      
      }

      $PayPalOrder = $this->GetOrder($OrderID);

      if (isset($PayPalOrder->status, $PayPalOrder->links) && $PayPalOrder->status == 'PAYER_ACTION_REQUIRED') {
        $this->redirectOrder($PayPalOrder->links, 'payer-action');
      }

      if ($this->is_payment_confirmed($PayPalOrder)) {
        $this->LoggingManager->log('WARNING', 'AuthorizeOrder recovered', array('order_id' => $OrderID));

        if ($this->get_config('PAYPAL_CAPTURE_MANUELL') == '0'
            && !isset($PayPalOrder->purchase_units[0]->payments->captures[0])
            )
        {
          return $this->capture_authorization($PayPalOrder, $OrderID);
        }
        return $PayPalOrder;
      }

      if ($this->is_payment_unknown($PayPalOrder, $ex) || !$this->paypal_order_unpaid($PayPalOrder, $OrderID)) {
        $this->keep_unconfirmed_order($OrderID);
      }

      if (isset($insert_id) && (int)$insert_id > 0) {
        if (!$this->unlink_payment($OrderID, $insert_id)) {
          @$this->stop_paypal_checkout($insert_id, $OrderID);
        }
        $this->remove_order($insert_id);
      }

      $details = json_decode($ex->getMessage());
      if (isset($details->details)
          && is_array($details->details)
          && isset($details->details[0])
          && isset($details->details[0]->issue)
          )
      {
        $_SESSION['paypal_payment_error'] = strtoupper($details->details[0]->issue);
      }
       
      if (!empty($this->paypal_order_locks)) {
        $this->release_paypal_order_locks();
      }
      xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL')); 
    }


    function CaptureAuthorizedOrder($authorize_id, $amount, $currency, $final_capture = false) {
      
      // auth
      $client = $this->GetClient();
      
      $this->set_number_format($currency);
      
      $request = new AuthorizationsCaptureRequest($authorize_id);
      $request->body = array(
        'amount' => array(
          'value' => sprintf($this->numberFormat, $amount),
          'currency_code' => $this->encode_utf8($currency)
        )
      );
      
      if ($final_capture == true) {
        $request->body['final_capture'] = true;
      }
      
      try {
        $response = $client->execute($request);
        return $response->result;
        
      } catch (PayPalHttp\HttpException $ex) {
        $this->LoggingManager->log('WARNING', 'CaptureAuthorizedOrder', array('exception' => $ex));
        
        return $ex;
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'CaptureAuthorizedOrder', array('exception' => $ex));
      }
    }
    
    
    function PatchOrder($orderID) {
      global $insert_id, $order;
      if (xtc_not_null($insert_id)) {
        $order = new order($insert_id);
      }

      $total = (isset($order->info['pp_total'])) ? $order->info['pp_total'] : null;
      if (!xtc_not_null($insert_id) && $total === null && isset($order->info['total'])) {
        $total = $order->info['total'];
      }

      if (!is_numeric($total) || !isset($order->info['currency'])) {
        $this->LoggingManager->log('WARNING', 'PatchOrder aborted', array(
          'reason' => 'order total unavailable',
          'order_id' => $orderID,
        ));
        return false;
      }
      $total = (float)$total;

      if (!xtc_not_null($insert_id)
          && !isset($order->info['pp_total'])
          && $_SESSION['customers_status']['customers_status_show_price_tax'] == 0
          && ($_SESSION['customers_status']['customers_status_add_tax_ot'] == 1
              || (isset($order->delivery['country_id']) && $order->delivery['country_id'] == STORE_COUNTRY)
              )
          )
      {
        if (!isset($order->info['tax']) || !is_numeric($order->info['tax'])) {
          return false;
        }
        $total += (float)$order->info['tax'];
      }
      if (!is_finite($total) || $total < 0) {
        return false;
      }

      $this->set_number_format($order->info['currency']);
      $request = new OrdersPatchRequest($orderID);
      $request->body = array(
        array(
          'op' => 'replace',
          'path' => "/purchase_units/@reference_id=='default'/amount",
          'value' => array(
            'currency_code' => $this->encode_utf8($order->info['currency']),
            'value' => sprintf($this->numberFormat, round($total, 2))
          )
        )
      );

      if ($this->order_requires_shipping($order)) {
        $existing_order = $this->GetOrder($orderID);
        if (!isset($existing_order->purchase_units[0])) {
          return false;
        }
        $existing_shipping = isset($existing_order->purchase_units[0]->shipping)
                             ? $existing_order->purchase_units[0]->shipping : null;

        $shipping_address = array(
          'address_line_1' => $this->encode_utf8($order->delivery['street_address']),
          'address_line_2' => $this->encode_utf8($order->delivery['suburb']),
          'admin_area_1' => $this->encode_utf8((isset($order->delivery['state']) && $order->delivery['state'] != '') ? xtc_get_zone_code($order->delivery['country_id'], ((isset($order->delivery['zone_id'])) ? $order->delivery['zone_id'] : 0), $order->delivery['state']) : ''), // state
          'admin_area_2' => $this->encode_utf8($order->delivery['city']), // city
          'postal_code' => $this->encode_utf8($order->delivery['postcode']),
          'country_code' => $this->encode_utf8((isset($order->customer['country']['iso_code_2'])) ? $order->customer['country']['iso_code_2'] : $order->delivery['country_iso_2'])
        );

        if ($order->delivery['company'] != '') {
          $shipping_address['address_line_2'] = $this->encode_utf8($order->delivery['company']);
          if ($order->delivery['suburb'] != '') {
            $shipping_address['address_line_1'] = $this->encode_utf8($order->delivery['street_address'].', '.$order->delivery['suburb']);
          }
        }

        $request->body[] = array(
          'op' => isset($existing_shipping->name) ? 'replace' : 'add',
          'path' => "/purchase_units/@reference_id=='default'/shipping/name",
          'value' => array(
            'full_name' => $this->encode_utf8($order->delivery['firstname'].' '.$order->delivery['lastname'])
          )
        );
        $request->body[] = array(
          'op' => isset($existing_shipping->address) ? 'replace' : 'add',
          'path' => "/purchase_units/@reference_id=='default'/shipping/address",
          'value' => $shipping_address
        );
      }

      if (xtc_not_null($insert_id)) {
        $request->body[] = array(
          'op' => 'add',
          'path' => "/purchase_units/@reference_id=='default'/invoice_id",
          'value' => $this->get_config('PAYPAL_CONFIG_INVOICE_PREFIX').$insert_id
        );
      }

      try {
        $response = $this->GetClient()->execute($request);
        return (isset($response->statusCode) && $response->statusCode >= 200 && $response->statusCode < 300);
      } catch (PayPalHttp\HttpException $ex) {
        $this->LoggingManager->log('WARNING', 'PatchOrder', array('exception' => $ex));
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'PatchOrder', array('exception' => $ex));
      }
      return false;
    }


    function refundOrder($captureId, $amount, $currency, $comment) {
      
      // auth
      $client = $this->GetClient();

      $request = new CapturesRefundRequest($captureId);
      $request->body = array(
        'amount' => array(
          'value' => $amount,
          'currency_code' => $this->encode_utf8($currency)
        ),
      );
      
      if ($comment != '') {
        $request->body['note_to_payer'] = $this->encode_utf8($comment);
      }
      
      try {
        $response = $client->execute($request);
        return $response->result;
        
      } catch (PayPalHttp\HttpException $ex) {
        $this->LoggingManager->log('WARNING', 'refundOrder', array('exception' => $ex));
        
        return $ex;
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'refundOrder', array('exception' => $ex));
      }
    }


    // Capture and authorization can complete while the response is lost.
    protected function is_payment_confirmed($PayPalOrder) {
      if (!isset($PayPalOrder->status) || $PayPalOrder->status != 'COMPLETED') {
        return false;
      }

      if (isset($PayPalOrder->purchase_units[0]->payments->captures[0]->status)) {
        return in_array($PayPalOrder->purchase_units[0]->payments->captures[0]->status, array('COMPLETED', 'PENDING'), true);
      }

      if (isset($PayPalOrder->purchase_units[0]->payments->authorizations[0]->status)) {
        return in_array($PayPalOrder->purchase_units[0]->payments->authorizations[0]->status, array('CREATED', 'PENDING'), true);
      }

      return false;
    }


    private function is_payment_unknown($PayPalOrder, $exception) {
      if ($exception instanceof PayPalHttp\HttpException
          && $exception->statusCode >= 400
          && $exception->statusCode < 500
          )
      {
        $details = json_decode($exception->getMessage());
        $issue = (isset($details->details) && is_array($details->details) && isset($details->details[0]->issue))
                 ? $details->details[0]->issue : '';

        if (!in_array($issue, array('ORDER_ALREADY_CAPTURED', 'ORDER_ALREADY_AUTHORIZED'), true)) {
          return false;
        }

        return (!isset($PayPalOrder->purchase_units[0]->payments->captures[0]->status)
                && !isset($PayPalOrder->purchase_units[0]->payments->authorizations[0]->status));
      }

      return !isset($PayPalOrder->status);
    }


    private function capture_authorization($PayPalOrder, $OrderID) {
      global $insert_id;

      if (!isset($PayPalOrder->purchase_units[0]->payments->authorizations[0]->id)
          || !isset($insert_id)
          || (int)$insert_id < 1
          )
      {
        return $PayPalOrder;
      }

      // The authorize response can omit purchase-unit fields returned by GetOrder.
      if (!$this->payment_matches_order($PayPalOrder, $OrderID, $insert_id)) {
        $AuthorizedOrder = $this->GetOrder($OrderID);
        if (!$this->is_payment_confirmed($AuthorizedOrder)
            || !$this->payment_matches_order($AuthorizedOrder, $OrderID, $insert_id)
            )
        {
          return $PayPalOrder;
        }
        if (isset($AuthorizedOrder->purchase_units[0]->payments->captures[0])) {
          return $AuthorizedOrder;
        }
        $PayPalOrder = $AuthorizedOrder;
      }
      if ($PayPalOrder->purchase_units[0]->payments->authorizations[0]->status !== 'CREATED') {
        return $PayPalOrder;
      }

      $order = new order($insert_id);
      if (!isset($order->info['pp_total'], $order->info['currency'])
          || !is_numeric($order->info['pp_total'])
          || !is_finite((float)$order->info['pp_total'])
          || $order->info['pp_total'] < 0
          )
      {
        return $PayPalOrder;
      }

      $this->CaptureAuthorizedOrder($PayPalOrder->purchase_units[0]->payments->authorizations[0]->id, $order->info['pp_total'], $order->info['currency'], true);
      $CapturedOrder = $this->GetOrder($OrderID);

      return (isset($CapturedOrder->purchase_units[0]->payments->captures[0]->id)) ? $CapturedOrder : $PayPalOrder;
    }


    private function cancel_payment_checkout($order_id, $OrderID = '') {
      if ($OrderID !== '' && !$this->unlink_payment($OrderID, $order_id)) {
        @$this->stop_paypal_checkout($order_id, $OrderID);
      }
      $this->remove_order($order_id);
      unset($_SESSION['paypal']);
      unset($_SESSION['tmp_oID']);
      unset($_SESSION['payment_nonce']);
      if (!empty($this->paypal_order_locks)) {
        $this->release_paypal_order_locks();
      }
      xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
    }


    // Keep an order for reconciliation when the provider may hold the money.
    protected function keep_unconfirmed_order($OrderID, $orders_id = null, $comment = '', $message = '', $close_checkout = false) {
      global $insert_id, $tmp, $order_total_modules, $messageStack;

      $orders_id = ($orders_id !== null) ? (int)$orders_id : ((isset($insert_id)) ? (int)$insert_id : 0);
      if ($orders_id < 1) {
        @$this->stop_paypal_checkout($orders_id, $OrderID);
      }
      $this->LoggingManager->log('WARNING', 'Payment not confirmed, order kept', array(
        'order_id' => $OrderID,
        'orders_id' => $orders_id,
      ));

      if ($orders_id > 0) {
        $payment_inserted = ($OrderID === '');
        $mapping = null;
        if ($OrderID !== '') {
          $data = array('orders_id' => $orders_id, 'payment_id' => $OrderID, 'send_order' => -1);
          if (!$this->ensure_paypal_send_order() || !@$this->save_paypal_mapping($data, $payment_inserted)) {
            @$this->stop_paypal_checkout($orders_id, $OrderID);
          }
          $mapping = @$this->get_paypal_mapping($OrderID);
          if (!is_array($mapping) || (int)$mapping['orders_id'] !== $orders_id) {
            @$this->stop_paypal_checkout($orders_id, $OrderID);
          }
        }
        $provisional = is_array($mapping) && (int)$mapping['send_order'] === -1;
        if ($payment_inserted || $provisional) {
          $comment = ($comment !== '') ? $comment : 'Order ID: '.$OrderID.' - payment not confirmed, please check this order in PayPal';
          if (!$this->write_checkout_status($OrderID, $orders_id, $this->order_status_pending, $comment)) {
            @$this->stop_paypal_checkout($orders_id, $OrderID);
          }

          // Temporary orders have not reached the final stock and credit bookkeeping yet.
          if (!empty($tmp)) {
            if (!empty($_SESSION['disable_products']) && is_array($_SESSION['disable_products'])) {
              xtc_db_query("UPDATE ".TABLE_PRODUCTS."
                               SET products_status = '0'
                             WHERE products_id IN (".implode(', ', array_map('intval', $_SESSION['disable_products'])).")");
            }
            $_SESSION['disable_products'] = array();

            if (is_object($order_total_modules)) {
              $order_total_modules->apply_credit();
              $order_total_modules->clear_posts();
            }
          }
          if ($provisional && !$this->release_payment($OrderID, $orders_id, 1)) {
            @$this->stop_paypal_checkout($orders_id, $OrderID);
          }
        }
      }

      if ($message != '') {
        $messageStack->add_session('global', $message);
      } else {
        $_SESSION['paypal_payment_error'] = 'PAYMENT_UNCONFIRMED';
      }
      unset($_SESSION['paypal']);
      unset($_SESSION['tmp_oID']);
      unset($_SESSION['payment_nonce']);

      // The order holds the former cart contents and checkout choices.
      if ($close_checkout === true) {
        $_SESSION['cart']->reset(true);
        unset($_SESSION['sendto']);
        unset($_SESSION['billto']);
        unset($_SESSION['shipping']);
        unset($_SESSION['comments']);
        unset($_SESSION['payment']);
        $redirect_url = xtc_href_link(FILENAME_SHOPPING_CART, '', 'SSL');
      } else {
        $redirect_url = xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL');
      }

      if (!empty($this->paypal_order_locks)) {
        $this->release_paypal_order_locks();
      }
      xtc_redirect($redirect_url);
    }


    function GetOrder($OrderID, $params = NULL) {

      // auth
      $client = $this->GetClient();

      $request = new OrdersGetRequest($OrderID, $params);
      
      try {
        $response = $client->execute($request);
        return $response->result;
          
      } catch (PayPalHttp\HttpException $ex) {
        $this->LoggingManager->log('WARNING', 'GetOrder', array('exception' => $ex));
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'GetOrder', array('exception' => $ex));
      }
    }
    
    
    function GetOrderDetails($order_id) {
      $OrderID = $this->getOrderID($order_id);
      
      if ($OrderID != '') {
        $response = $this->GetOrder($OrderID);
        if (isset($response->purchase_units[0]->shipping)) {
          $response->purchase_units[0]->shipping->address_array = $this->parse_address($response->purchase_units[0]->shipping);
        }
        
        return $response;
      }
    }
        
    
    function CheckGooglePayLiabilityShift($OrderID) {
      $order = $this->GetOrder($OrderID, 'fields=payment_source');

      if (isset($order->payment_source->google_pay->card->authentication_result)) {
        $authentication_result = $order->payment_source->google_pay->card->authentication_result;

        if (isset($authentication_result->liability_shift)
            && $authentication_result->liability_shift == 'POSSIBLE'
            && isset($authentication_result->three_d_secure->enrollment_status)
            && $authentication_result->three_d_secure->enrollment_status == 'Y'
            && isset($authentication_result->three_d_secure->authentication_status)
            && in_array($authentication_result->three_d_secure->authentication_status, array('Y', 'A'), true)
            )
        {
          return true;
        }
      }

      return false;
    }


    // server-side counterpart of the browser check, so a direct call of the success URL cannot skip it
    function CheckGooglePayOrder($OrderID) {
      $order = $this->GetOrder($OrderID, 'fields=payment_source');

      // fail closed when PayPal cannot be reached or returns no Google Pay payment source
      if (!is_object($order)
          || !isset($order->payment_source->google_pay)
          || !is_object($order->payment_source->google_pay)
          )
      {
        $this->LoggingManager->log('WARNING', 'Google Pay order check failed', array(
          'reason' => 'no Google Pay payment source',
          'order_id' => $OrderID,
        ));
        return false;
      }

      // no 3D Secure was performed (e.g. device token), nothing to verify
      if (!isset($order->payment_source->google_pay->card->authentication_result)) {
        return true;
      }

      if ($this->CheckGooglePayLiabilityShift($OrderID) !== true) {
        $this->LoggingManager->log('WARNING', 'Google Pay liability shift check failed', array(
          'order_id' => $OrderID,
        ));
        return false;
      }

      return true;
    }


    function FinishOrder($order_id) {
      global $insert_id;

      $OrderID = isset($_SESSION['paypal']['OrderID']) && is_string($_SESSION['paypal']['OrderID'])
                 ? $_SESSION['paypal']['OrderID'] : '';
      if (!isset($insert_id) || (int)$insert_id !== (int)$order_id || !@$this->paypal_checkout_available($order_id, '')) {
        @$this->stop_paypal_checkout($order_id, $OrderID);
      }
      if (!$this->lock_paypal_order($order_id)) {
        xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
        return false;
      }
      if (!$this->ensure_paypal_send_order()
          || !@$this->paypal_checkout_available($order_id, '')
          || ($OrderID !== '' && isset($_SESSION['paypal_payment_recovery']['payment_id'])
              && $_SESSION['paypal_payment_recovery']['payment_id'] === $OrderID)
          )
      {
        @$this->stop_paypal_checkout($order_id, $OrderID);
      }

      $owner_query = @xtc_db_query("SELECT orders_id FROM ".TABLE_ORDERS."
                                   WHERE orders_id = '".(int)$order_id."'
                                     AND customers_id = '".(isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : 0)."'
                                     AND payment_class = '".xtc_db_input($this->code)."'", 'db_link', $owner_info);
      if ($owner_query === false || xtc_db_num_rows($owner_query) !== 1) {
        @$this->stop_paypal_checkout($order_id, $OrderID);
      }

      $mapping = ($OrderID !== '') ? @$this->get_paypal_mapping($OrderID) : null;
      if ($mapping === false || (is_array($mapping) && (int)$mapping['orders_id'] !== (int)$order_id)) {
        @$this->stop_paypal_checkout($order_id, $OrderID);
      }
      $earlier_query = @xtc_db_query("SELECT payment_id FROM ".TABLE_PAYPAL_PAYMENT."
                                      WHERE orders_id = '".(int)$order_id."' LIMIT 2", 'db_link', $earlier_info);
      if ($earlier_query === false || xtc_db_num_rows($earlier_query) > 1) {
        @$this->stop_paypal_checkout($order_id, $OrderID);
      }
      $result = null;
      $earlier = xtc_db_fetch_array($earlier_query);
      if ($earlier && $earlier['payment_id'] !== $OrderID) {
        $earlier_id = $earlier['payment_id'];
        $earlier_mapping = @$this->get_paypal_mapping($earlier_id);
        if ($mapping !== null || !is_array($earlier_mapping) || (int)$earlier_mapping['orders_id'] !== (int)$order_id) {
          @$this->stop_paypal_checkout($order_id, $earlier_id);
        }
        $earlier_order = $this->GetOrder($earlier_id);
        if ($this->is_payment_confirmed($earlier_order)
            || ($OrderID === '' && isset($earlier_order->id) && $earlier_order->id === $earlier_id)
            )
        {
          $OrderID = $earlier_id;
          $_SESSION['paypal']['OrderID'] = $OrderID;
          unset($_SESSION['paypal']['PayerID']);
          $mapping = $earlier_mapping;
          $result = $earlier_order;
        } elseif (!$this->paypal_order_unpaid($earlier_order, $earlier_id)
                  || !$this->unlink_payment($earlier_id, $order_id)) {
          @$this->stop_paypal_checkout($order_id, $earlier_id);
        }
      }
      if ($OrderID === '') {
        $this->cancel_payment_checkout($order_id);
        return false;
      }

      if ($mapping === null) {
        $data = array('orders_id' => $order_id, 'payment_id' => $OrderID, 'send_order' => -1);
        if (!@$this->save_paypal_mapping($data, $inserted) || !$inserted) {
          @$this->stop_paypal_checkout($order_id, $OrderID);
        }
      } else {
        if ((int)$mapping['send_order'] >= 2) {
          @$this->stop_paypal_checkout($order_id, $OrderID);
        }
        if ($result === null) {
          $result = $this->GetOrder($OrderID);
        }
        if (!isset($result->id, $result->status) || $result->id !== $OrderID) {
          $this->keep_unconfirmed_order($OrderID, $order_id);
        }
        if ($result->status === 'PAYER_ACTION_REQUIRED' && isset($result->links)) {
          $this->redirectOrder($result->links, 'payer-action');
        }
      }

      $patched = false;
      if ($this->is_payment_confirmed($result)) {
        $result = $this->confirmed_payment($result, $OrderID, $order_id, $mapping);
      } elseif ($mapping !== null && (!$this->paypal_order_unpaid($result, $OrderID) || $mapping['transaction_id'] !== '')) {
        $this->keep_unconfirmed_order($OrderID, $order_id);
      } elseif ($this->PatchOrder($OrderID) !== true) {
        $result = $this->GetOrder($OrderID);
        if ($this->is_payment_confirmed($result)) {
          $result = $this->confirmed_payment($result, $OrderID, $order_id, $mapping);
        } elseif (!$this->paypal_order_unpaid($result, $OrderID)) {
          $this->keep_unconfirmed_order($OrderID, $order_id);
        } else {
          $this->cancel_payment_checkout($order_id, $OrderID);
          return false;
        }
      } elseif ($this->capture_allowed($OrderID) !== true) {
        $this->cancel_payment_checkout($order_id, $OrderID);
        return false;
      } else {
        $patched = true;
        $result = ($this->intent == 'CAPTURE') ? $this->CaptureOrder($OrderID) : $this->AuthorizeOrder($OrderID);
      }

      if (!$this->is_payment_confirmed($result)) {
        $this->keep_unconfirmed_order($OrderID, $order_id);
      }
      if (!$this->payment_matches_order($result, $OrderID, $order_id, $patched)) {
        $details = $this->GetOrder($OrderID);
        if (!$this->is_payment_confirmed($details) || !$this->payment_matches_order($details, $OrderID, $order_id)) {
          @$this->stop_paypal_checkout($order_id, $OrderID);
        }
        $result = $details;
      }
      $payments = $result->purchase_units[0]->payments;
      $payment = isset($payments->captures[0]) ? $payments->captures[0] : $payments->authorizations[0];
      $result->transaction_id = $payment->id;
      $result->transaction_status = $payment->status;

      if (isset($result->payer->payer_id)) {
        $_SESSION['paypal']['PayerID'] = $result->payer->payer_id;
      }
 
      $PayPalOrder = $this->GetOrder($OrderID);
      if (!isset($PayPalOrder->id) || $PayPalOrder->id !== $OrderID) {
        $PayPalOrder = null;
      }
      $sql_data_array = array();
      if (isset($PayPalOrder->purchase_units[0]->shipping->email_address)) {
        $sql_data_array['customers_email_address'] = $PayPalOrder->purchase_units[0]->shipping->email_address;
      }
      if (isset($PayPalOrder->purchase_units[0]->shipping->phone_number)) {
        $sql_data_array['customers_telephone'] = $PayPalOrder->purchase_units[0]->shipping->phone_number->national_number;
      }
      if (count($sql_data_array) > 0) {
        xtc_db_perform(TABLE_ORDERS, $sql_data_array, 'update', "orders_id = '".(int)$order_id."'");
      }
      
      $sql_data_array = array(
        'orders_id' => $order_id,
        'payment_id' => $OrderID,
        'payer_id' => isset($_SESSION['paypal']['PayerID']) ? $_SESSION['paypal']['PayerID'] : '',
        'transaction_id' => $result->transaction_id,
      );
      if (!@$this->save_paypal_mapping($sql_data_array, $payment_inserted, true)) {
        @$this->stop_paypal_checkout($order_id, $OrderID);
      }
      
      $status_id = $this->order_status_pending;
      if ($result->status == 'COMPLETED') {
        if ($result->transaction_status == 'COMPLETED') {
          $status_id = $this->order_status_success;
        }
      }
      if (!$this->write_checkout_status($OrderID, $order_id, $status_id, 'Order ID: '.$OrderID)
          || !$this->release_payment($OrderID, $order_id, 0)
          )
      {
        @$this->stop_paypal_checkout($order_id, $OrderID);
      }
      $this->unlock_paypal_order($order_id);
      unset($_SESSION['paypal']);
      
      return $result;
    }


    // The local total and the invoice patched before the payment identify a recovered checkout.
    function payment_matches_order($PayPalOrder, $OrderID, $order_id, $patched = false) {
      if (!isset($PayPalOrder->id, $PayPalOrder->purchase_units)
          || $PayPalOrder->id !== $OrderID
          || !is_array($PayPalOrder->purchase_units)
          || count($PayPalOrder->purchase_units) !== 1
          )
      {
        return false;
      }

      $order = new order($order_id);
      if (!isset($order->info['pp_total'], $order->info['currency'])
          || !is_numeric($order->info['pp_total'])
          || !is_finite((float)$order->info['pp_total'])
          || $order->info['pp_total'] < 0
          )
      {
        return false;
      }
      $currency = $order->info['currency'];
      $this->set_number_format($currency);
      $format = $this->numberFormat;
      $expected = sprintf($format, round((float)$order->info['pp_total'], 2));
      $unit = $PayPalOrder->purchase_units[0];
      $invoice = $this->get_config('PAYPAL_CONFIG_INVOICE_PREFIX').(int)$order_id;
      if ((!$patched || isset($unit->invoice_id)) && (!isset($unit->invoice_id) || (string)$unit->invoice_id !== $invoice)) {
        return false;
      }
      $payment = isset($unit->payments->captures[0]) ? $unit->payments->captures[0]
                 : (isset($unit->payments->authorizations[0]) ? $unit->payments->authorizations[0] : null);
      if ((!$patched && !isset($unit->amount)) || !isset($payment->id, $payment->amount)
          || !is_string($payment->id) || $payment->id === '') {
        return false;
      }
      $amounts = isset($unit->amount) ? array($unit->amount, $payment->amount) : array($payment->amount);
      foreach ($amounts as $amount) {
        if (!isset($amount->value, $amount->currency_code)
            || !is_scalar($amount->value)
            || !preg_match('/^[0-9]+(?:\.[0-9]+)?$/D', (string)$amount->value)
            || $amount->currency_code !== $currency
            || (float)$amount->value !== (float)$expected
            )
        {
          return false;
        }
      }

      return true;
    }


    protected function capture_allowed($OrderID) {
      return true;
    }


    private function confirmed_payment($PayPalOrder, $OrderID, $order_id, $mapping) {
      if (!$this->payment_matches_order($PayPalOrder, $OrderID, $order_id)) {
        @$this->stop_paypal_checkout($order_id, $OrderID);
      }
      $this->LoggingManager->log('WARNING', 'FinishOrder resumed', array(
        'order_id' => $OrderID,
        'orders_id' => (int)$order_id,
      ));

      if ($this->intent !== 'CAPTURE'
          && ($mapping === null || $mapping['transaction_id'] === '')
          && $this->get_config('PAYPAL_CAPTURE_MANUELL') == '0'
          && !isset($PayPalOrder->purchase_units[0]->payments->captures[0])
          && $PayPalOrder->purchase_units[0]->payments->authorizations[0]->status === 'CREATED'
          )
      {
        return $this->capture_authorization($PayPalOrder, $OrderID);
      }

      return $PayPalOrder;
    }


    private function paypal_order_unpaid($PayPalOrder, $OrderID) {
      return isset($PayPalOrder->id, $PayPalOrder->status, $PayPalOrder->purchase_units[0])
             && $PayPalOrder->id === $OrderID
             && in_array($PayPalOrder->status, array('CREATED', 'SAVED', 'APPROVED', 'VOIDED'), true)
             && empty($PayPalOrder->purchase_units[0]->payments->captures)
             && empty($PayPalOrder->purchase_units[0]->payments->authorizations);
    }


    // Only retire an unpaid reference belonging to this shop order.
    protected function unlink_payment($OrderID, $order_id) {
      $mapping = @$this->get_paypal_mapping($OrderID);
      if ($mapping === null) {
        return true;
      }
      if (!is_array($mapping) || (int)$mapping['orders_id'] !== (int)$order_id
          || $mapping['transaction_id'] !== '' || (int)$mapping['send_order'] >= 2
          )
      {
        return false;
      }
      $result = @xtc_db_query("DELETE FROM ".TABLE_PAYPAL_PAYMENT."
                              WHERE paypal_id = '".(int)$mapping['paypal_id']."'
                                AND orders_id = '".(int)$order_id."'
                                AND BINARY payment_id = '".xtc_db_input($OrderID)."'
                                AND (transaction_id IS NULL OR transaction_id = '') AND send_order < 2", 'db_link', $unlink_info);

      return $result !== false && @$this->get_paypal_mapping($OrderID) === null;
    }


    private function release_payment($OrderID, $order_id, $send_order) {
      $result = @xtc_db_query("UPDATE ".TABLE_PAYPAL_PAYMENT."
                                 SET send_order = '".(int)$send_order."'
                               WHERE orders_id = '".(int)$order_id."'
                                 AND BINARY payment_id = '".xtc_db_input($OrderID)."'
                                 AND send_order IN (".(($send_order === 1) ? '-1' : '-1, 0, 1').")", 'db_link', $send_info);
      if ($result === false) {
        return false;
      }
      $mapping = @$this->get_paypal_mapping($OrderID);

      return is_array($mapping) && (int)$mapping['orders_id'] === (int)$order_id && (int)$mapping['send_order'] === $send_order;
    }


    private function write_checkout_status($OrderID, $order_id, $status_id, $comment) {
      $entry = @xtc_db_query("SELECT orders_status_history_id FROM ".TABLE_ORDERS_STATUS_HISTORY."
                              WHERE orders_id = '".(int)$order_id."'
                                AND orders_status_id = '".(int)$status_id."'
                                AND BINARY comments = '".xtc_db_input($comment)."' LIMIT 1", 'db_link', $entry_info);
      if ($entry === false) {
        return false;
      }
      if (xtc_db_num_rows($entry) > 0) {
        return true;
      }
      $mapping = ($OrderID !== '') ? @$this->get_paypal_mapping($OrderID) : null;
      if ($OrderID !== '' && (!is_array($mapping) || (int)$mapping['orders_id'] !== (int)$order_id)) {
        return false;
      }
      $expected_status = isset($mapping['orders_status']) ? (int)$mapping['orders_status'] : null;

      return $this->update_order($comment, $status_id, $order_id, 0, true, $expected_status) > 0;
    }
    

    function FinishOrderPui($order_id, $PayPalOrder = '') {
      if (!is_object($PayPalOrder)) {
        $OrderID = $this->getOrderID($order_id);
        $PayPalOrder = ($OrderID !== '') ? $this->GetOrder($OrderID) : null;
      }
      if (!isset($PayPalOrder->id)) {
        return false;
      }

      $mapping = array(
        'orders_id' => $order_id,
        'payment_id' => $PayPalOrder->id,
        'transaction_id' => isset($PayPalOrder->purchase_units[0]->payments->captures[0]->id)
                            ? $PayPalOrder->purchase_units[0]->payments->captures[0]->id : '',
      );
      if (!$this->save_paypal_mapping($mapping, $inserted, true)) {
        return false;
      }

      $check_query = xtc_db_query("SELECT * FROM ".TABLE_PAYPAL_INSTRUCTIONS."
                                    WHERE orders_id = '".(int)$order_id."'", 'db_link', $query_info);
      if ($check_query === false) {
        return false;
      }
      if (xtc_db_num_rows($check_query) < 1
          && isset($PayPalOrder->payment_source->pay_upon_invoice->deposit_bank_details)
          )
      {
        $sql_data_array = array(
          'orders_id' => $order_id,
          'method' => $this->code,
          'amount' => $PayPalOrder->purchase_units[0]->amount->value,
          'currency' => $PayPalOrder->purchase_units[0]->amount->currency_code,
          'reference' => $PayPalOrder->payment_source->pay_upon_invoice->payment_reference,
          'date' => date('Y-m-d', strtotime('+30 days')),
          'name' => $PayPalOrder->payment_source->pay_upon_invoice->deposit_bank_details->bank_name,
          'holder' => $PayPalOrder->payment_source->pay_upon_invoice->deposit_bank_details->account_holder_name,
          'iban' => $PayPalOrder->payment_source->pay_upon_invoice->deposit_bank_details->iban,
          'bic' => $PayPalOrder->payment_source->pay_upon_invoice->deposit_bank_details->bic,
        );
        if (xtc_db_perform(TABLE_PAYPAL_INSTRUCTIONS, $sql_data_array) === false) {
          return false;
        }
      }

      return $PayPalOrder;
    }


    function AddOrderTracking($orders_id, $tracking_id) {
      $tracking_query = xtc_db_query("SELECT pp.*,
                                             ot.*,
                                             c.carrier_name
                                        FROM ".TABLE_PAYPAL_PAYMENT." pp
                                        JOIN ".TABLE_ORDERS_TRACKING." ot
                                             ON ot.orders_id = pp.orders_id
                                                AND ot.tracking_id = '".xtc_db_input($tracking_id)."'
                                        JOIN ".TABLE_CARRIERS." c
                                             ON c.carrier_id = ot.carrier_id
                                       WHERE pp.orders_id = '".(int)$orders_id."'");
      if (xtc_db_num_rows($tracking_query) > 0) {
        $tracking = xtc_db_fetch_array($tracking_query);
  
        // auth
        $client = $this->GetClient();
  
        $OrderID = $this->getOrderID($orders_id);
        
        $request = new OrdersTrackRequest($OrderID);
        
        $request->body = array(
          'capture_id' => $tracking['transaction_id'],
          'tracking_number' => $tracking['parcel_id'],
          'carrier' => strtoupper($tracking['carrier_name']),
          'notify_payer' => false
        );
        
        try {
          $response = $client->execute($request);
          
          end($response->result->purchase_units[0]->shipping->trackers);
          $key = key($response->result->purchase_units[0]->shipping->trackers);
          
          $sql_data_array = array(
            'tracking_id' => $tracking['tracking_id'],
            'orders_id' => $tracking['orders_id'],
            'transaction_id' => $tracking['transaction_id'],
            'tracking_number' => $tracking['parcel_id'],
            'carrier' => strtoupper($tracking['carrier_name']),
            'trackers_id' => $response->result->purchase_units[0]->shipping->trackers[$key]->id,
            'date_added' => 'now()',
          );
          xtc_db_perform(TABLE_PAYPAL_TRACKING, $sql_data_array);

          return $response->result;
          
        } catch (PayPalHttp\HttpException $ex) {
          $this->LoggingManager->log('WARNING', 'AddOrderTracking', array('exception' => $ex));
        } catch (Exception $ex) {
          $this->LoggingManager->log('DEBUG', 'AddOrderTracking', array('exception' => $ex));
        }
      }
    }


    function PatchOrderTracking($orders_id, $tracking_id) {
      $tracking_query = xtc_db_query("SELECT *
                                        FROM ".TABLE_PAYPAL_TRACKING."
                                       WHERE orders_id = '".(int)$orders_id."'
                                         AND tracking_id = '".(int)$tracking_id."'");
      if (xtc_db_num_rows($tracking_query) > 0) {
        $tracking = xtc_db_fetch_array($tracking_query);
  
        // auth
        $client = $this->GetClient();

        $OrderID = $this->getOrderID($orders_id);
  
        $request = new OrdersPatchTrackRequest($OrderID, $tracking['trackers_id']);
        $request->body = array(
          array(
            'op' => 'replace',
            'path' => '/status',
            'value' => 'CANCELLED',
          ),
        );
        
        try {
          $response = $client->execute($request);
  
          xtc_db_query("DELETE FROM ".TABLE_PAYPAL_TRACKING."
                              WHERE tracking_id = '".(int)$tracking_id."'");
        } catch (PayPalHttp\HttpException $ex) {
          $this->LoggingManager->log('WARNING', 'PatchOrderTracking', array('exception' => $ex));
        } catch (Exception $ex) {
          $this->LoggingManager->log('DEBUG', 'PatchOrderTracking', array('exception' => $ex));
        }
      }
    }

    
    function GetVaultDetails($vault_id) {
      // auth
      $client = $this->GetClient();
    
      $request = new VaultGetRequest($vault_id);

      try {
        $response = $client->execute($request);
        return $response->result;
        
      } catch (PayPalHttp\HttpException $ex) {
        $this->LoggingManager->log('WARNING', 'GetVaultDetails', array('exception' => $ex));
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'GetVaultDetails', array('exception' => $ex));
      }
    }

    
    function parse_address($address) {
      if (isset($address->name->full_name)) {
        $name = explode(' ', $address->name->full_name, 2);
      } else {
        $name = array(
          $address->name->given_name,
          $address->name->surname
        );
      }
      
      $data = array(
        'name' => implode(' ', $name),
        'company' => '',
        'firstname' => $name[0],
        'lastname' => ((isset($name[1])) ? $name[1] : ''),
        'street_address' => ((isset($address->address->address_line_1)) ? $address->address->address_line_1 : ''),
        'suburb' => ((isset($address->address->address_line_2)) ? $address->address->address_line_2 : ''),
        'state' => ((isset($address->address->admin_area_1)) ? $address->address->admin_area_1 : ''),
        'city' => ((isset($address->address->admin_area_2)) ? $address->address->admin_area_2 : ''),
        'postcode' => ((isset($address->address->postal_code)) ? $address->address->postal_code : ''),
        'country_iso_code_2' => ((isset($address->address->country_code)) ? $address->address->country_code : ''),
      );

      $country_iso_query = xtc_db_query("SELECT countries_id,
                                                countries_name,
                                                countries_iso_code_2,
                                                countries_iso_code_3
                                           FROM ".TABLE_COUNTRIES." 
                                          WHERE countries_iso_code_2 = '".xtc_db_input($data['country_iso_code_2'])."'");
      $country_iso = xtc_db_fetch_array($country_iso_query);
      $data['country_id'] = $country_iso['countries_id'];
      $data['country'] = array(
        'id' => $country_iso['countries_id'],
        'title' => $country_iso['countries_name'],
        'iso_code_2' => $country_iso['countries_iso_code_2'],
        'iso_code_3' => $country_iso['countries_iso_code_3'],
      );

      $data['zone_id'] = 0;
      $check_query = xtc_db_query("SELECT count(*) AS total 
                                     FROM ".TABLE_ZONES." 
                                    WHERE zone_country_id = '".(int)$data['country_id']."'");
      $check = xtc_db_fetch_array($check_query);
      $entry_state_has_zones = ($check['total'] > 0);
      if ($entry_state_has_zones == true) {
          $zone_query = xtc_db_query("SELECT DISTINCT zone_id
                                                 FROM ".TABLE_ZONES."
                                                WHERE zone_country_id = '".(int)$data['country_id'] ."'
                                                  AND (zone_id = '" . (int)$data['state'] . "'
                                                       OR zone_code = '" . xtc_db_input($data['state']) . "'
                                                       OR zone_name LIKE '" . xtc_db_input($data['state']) . "%'
                                                       )");
        if (xtc_db_num_rows($zone_query) == 1) {
          $zone = xtc_db_fetch_array($zone_query);
          $data['zone_id'] = $zone['zone_id'];
        } else {
          $data['state'] = '';
        }
      }
      
      return $data;
    }


    function getOrderID($order_id) {
      $orders_query = xtc_db_query("SELECT p.payment_id
                                      FROM ".TABLE_PAYPAL_PAYMENT." p
                                      JOIN ".TABLE_ORDERS." o
                                           ON p.orders_id = o.orders_id
                                     WHERE p.orders_id = '".(int)$order_id."'");
      if (xtc_db_num_rows($orders_query) > 0) {
        $orders = xtc_db_fetch_array($orders_query);
        return $orders['payment_id'];
      }    
    }
    
    
    function getCustomerId($customer_id) {
      $customers_query = xtc_db_query("SELECT *
                                         FROM ".TABLE_PAYPAL_VAULT."
                                        WHERE customers_id = '".(int)$customer_id."'");
      if (xtc_db_num_rows($customers_query) > 0) {
        $customers = xtc_db_fetch_array($customers_query);
        return $customers['paypal_customers_id'];
      }
      
      return NULL;
    }


    function getVaultId($customer_id, $payment_source = 'paypal') {
      $vault_query = xtc_db_query("SELECT *
                                     FROM ".TABLE_PAYPAL_VAULT."
                                    WHERE customers_id = '".(int)$customer_id."'
                                      AND payment_source = '".xtc_db_input($payment_source)."'");
      if (xtc_db_num_rows($vault_query) > 0) {
        $vault = xtc_db_fetch_array($vault_query);
        return $vault['vault_id'];
      }
      
      return NULL;
    }


    function redirectOrder($links, $action) {
      foreach ($links as $link) {
        if ($link->rel == $action) {
          if ($action === 'payer-action' && !empty($this->paypal_order_locks) && isset($link->href) && is_string($link->href) && $link->href !== '') {
            $this->release_paypal_order_locks();
          }
          xtc_redirect($link->href);
          break;
        }
      }
    }


    private function round_sum($value, $scale) {
      // the float error of a sum grows with its largest parts, not with the result;
      // 13 significant digits of those parts keep it out of the cent
      $decimals = 12 - (int)floor(log10(max($scale, 1)));

      return round(round($value, $decimals), 2);
    }


    private function reconcile_breakdown(&$amount, $roundings) {
      $parts = 0;
      foreach ($amount['breakdown'] as $field => $part) {
        $parts += ((in_array($field, array('discount', 'shipping_discount'))) ? -1 : 1) * (int)round($part['value'] * 100);
      }
      $difference = (int)round($amount['value'] * 100) - $parts;

      // only what the rounding can explain, at most half a cent per rounded value
      if ($difference == 0 || abs($difference) > ceil($roundings / 2)) {
        return;
      }

      // the amount stays the order total, the difference goes into handling or discount
      $field = (($difference > 0) ? 'handling' : 'discount');
      $cents = abs($difference);
      if (isset($amount['breakdown'][$field])) {
        $cents += (int)round($amount['breakdown'][$field]['value'] * 100);
      }
      $amount['breakdown'][$field] = array(
        'value' => sprintf($this->numberFormat, $cents / 100),
        'currency_code' => $amount['currency_code']
      );
    }
  }
