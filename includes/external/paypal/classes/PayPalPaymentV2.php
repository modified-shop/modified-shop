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
  defined('TABLE_PAYPAL_TRACKING_STATE') OR define('TABLE_PAYPAL_TRACKING_STATE', 'paypal_tracking_state');
  defined('TABLE_PAYPAL_VAULT') OR define('TABLE_PAYPAL_VAULT', 'paypal_vault');

  // include needed functions
  require_once(DIR_FS_EXTERNAL.'paypal/functions/PayPalFunctions.php');
  require_once(DIR_FS_INC.'xtc_random_charcode.inc.php');
  require_once(DIR_FS_INC.'get_country_id.inc.php');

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
        $this->logHttpException('GenerateClientToken', $ex);
      } catch (PayPalHttp\IOException $ex) {
        $this->logIOException('GenerateClientToken', $ex);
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
        // use the cached generic token if no customer relation is required
        if (is_null($customer_id)
            && isset($client->authInjector)
            && $client->authInjector instanceof PayPalAuthInjector
            )
        {
          return $client->authInjector->getAccessToken();
        }

        $accessTokenResponse = $client->execute(new AccessTokenRequest($this->GetEnvironment(), NULL, $customer_id));
        $accessToken = $accessTokenResponse->result;
        return new AccessToken($accessToken->access_token, $accessToken->id_token, $accessToken->token_type, $accessToken->expires_in);

      } catch (PayPalHttp\HttpException $ex) {
        $this->logHttpException('GenerateUserToken', $ex);
      } catch (PayPalHttp\IOException $ex) {
        $this->logIOException('GenerateUserToken', $ex);
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'GenerateUserToken', array('exception' => $ex));
      }
    }


    function CreateOrder($payment_source = array(), $error = false) {
      global $order, $xtPrice;

      $requires_shipping = $this->order_requires_shipping($order);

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
          $purchase_unit['invoice_id'] = $this->get_config('PAYPAL_CONFIG_INVOICE_PREFIX').$_SESSION['tmp_oID'];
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
        // virtual orders have no shipping address to send PayPal at all
        if ($requires_shipping === true) {
          if ($order->delivery === false) {
            $order->delivery = $order->billing;
          }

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

      $experience_context = array(
        'cancel_url' => $this->link_encoding(xtc_href_link('callback/paypal/error.php', 'payment_error='.$this->code.'&'.xtc_session_name().'='.xtc_session_id(), 'SSL', false)),
        'return_url' => $this->link_encoding(xtc_href_link(FILENAME_CHECKOUT_PROCESS, xtc_session_name().'='.xtc_session_id(), 'SSL', false)),
      );

      // the card experience context only supports the redirect urls
      if ($pm_source != 'card') {
        $experience_context = array_merge(array(
          'brand_name' => $this->encode_utf8(STORE_NAME),
          'locale' => $locale_array[0].'-'.strtoupper($locale_array[1]),
          'landing_page' => 'LOGIN',
          'user_action' => 'CONTINUE',
        ), $experience_context);
      }

      $request = new OrdersCreateRequest();
      $request->payPalRequestId($this->get_order_request_id());
      $request->prefer('return=representation');
      $request->body = array(
        'intent' => $this->intent,
        'purchase_units' => array($purchase_unit),
        'payment_source' => array(
          $pm_source => array(
            'experience_context' => $experience_context
          )
        )
      );

      if ($pm_source != 'card') {
        if ($requires_shipping === false && $this->code != 'paypalexpress') {
          $request->body['payment_source'][$pm_source]['experience_context']['shipping_preference'] = 'NO_SHIPPING';
        } elseif ($requires_shipping === true
                  && (isset($_SESSION['customer_id'])
                  || $this->code == 'paypalapplepay'
                  || $this->code == 'paypalgooglepay'
                  )
                  )
        {
          $request->body['payment_source'][$pm_source]['experience_context']['shipping_preference'] = 'SET_PROVIDED_ADDRESS';
        }
      }

      if (isset($payer) && $pm_source == 'paypal') {
        $request->body['payment_source']['paypal'] = array_merge($request->body['payment_source']['paypal'], $payer);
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
          'callback_events' => array('SHIPPING_ADDRESS', 'SHIPPING_OPTIONS'),
          'callback_url' => $this->link_encoding(xtc_href_link('ajax.php', 'ext=get_shipping_methods&'.xtc_session_name().'='.xtc_session_id(), 'SSL', false)),
        );
      }

      if ($this->code == 'paypalpui') {
        $request->payPalClientMetadataId($_SESSION['paypal']['FraudNetID']);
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
        $this->logHttpException('CreateOrder', $ex);
        // only a 4xx answer proves that PayPal refused the order, without an answer it may exist
        if ($error === true && $ex->statusCode >= 400 && $ex->statusCode < 500) {
          $details = json_decode($ex->getMessage(), true);
          return ((is_array($details)) ? $details : array());
        }
      } catch (PayPalHttp\IOException $ex) {
        $this->logIOException('CreateOrder', $ex);
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'CreateOrder', array('exception' => $ex));
      }
    }


    // the request id keeps CreateOrder idempotent, a repeated request returns the order of the first one
    function get_order_request_id() {
      $request_nonce = ((isset($_SESSION['payment_nonce'])) ? $_SESSION['payment_nonce'] : '');

      return md5($this->code.$_SESSION['cart']->cartID.$request_nonce);
    }


    function CreateRecurringOrder($source, $order_id, $vault_id) {
      global $xtPrice;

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
          'payer_id' => $response->result->payer->payer_id,
          'transaction_id' => $response->result->purchase_units[0]->payments->captures[0]->id,
          'send_order' => 1,
        );
        xtc_db_perform(TABLE_PAYPAL_PAYMENT, $sql_data_array);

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
        $this->logHttpException('CreateOrder', $ex);
      } catch (PayPalHttp\IOException $ex) {
        $this->logIOException('CreateOrder', $ex);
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
        $this->logHttpException('CaptureOrder', $ex);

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
      } catch (PayPalHttp\IOException $ex) {
        $this->logIOException('CaptureOrder', $ex);
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'CaptureOrder', array('exception' => $ex));
        if ($error === true) {
          return json_decode($ex->getMessage(), true);
        }
      }

      $PayPalOrder = $this->GetOrder($OrderID);

      if (is_object($PayPalOrder)
          && isset($PayPalOrder->status)
          && $PayPalOrder->status == 'PAYER_ACTION_REQUIRED'
          )
      {
        $this->redirectOrder($PayPalOrder->links, 'payer-action');
      }

      if ($this->is_payment_confirmed($PayPalOrder)) {
        $this->LoggingManager->log('WARNING', 'CaptureOrder recovered', array('order_id' => $OrderID));
        return $PayPalOrder;
      }

      if ($this->is_payment_unknown($PayPalOrder, $ex)) {
        $this->keep_unconfirmed_order($OrderID);
      }

      if (isset($insert_id) && (int)$insert_id > 0) {
        $this->unlink_payment($OrderID, $insert_id);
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

      unset($_SESSION['paypal']);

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
          return $this->capture_authorization($response->result);
        }
        return $response->result;

      } catch (PayPalHttp\HttpException $ex) {
        $this->logHttpException('AuthorizeOrder', $ex);
        if ($error === true) {
          return json_decode($ex->getMessage(), true);
        }
      } catch (PayPalHttp\IOException $ex) {
        $this->logIOException('AuthorizeOrder', $ex);
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'AuthorizeOrder', array('exception' => $ex));
        if ($error === true) {
          return json_decode($ex->getMessage(), true);
        }
      }

      $PayPalOrder = $this->GetOrder($OrderID);

      if (is_object($PayPalOrder)
          && isset($PayPalOrder->status)
          && $PayPalOrder->status == 'PAYER_ACTION_REQUIRED'
          )
      {
        $this->redirectOrder($PayPalOrder->links, 'payer-action');
      }

      if ($this->is_payment_confirmed($PayPalOrder)) {
        $this->LoggingManager->log('WARNING', 'AuthorizeOrder recovered', array('order_id' => $OrderID));

        if ($this->get_config('PAYPAL_CAPTURE_MANUELL') == '0'
            && $error === false
            && !isset($PayPalOrder->purchase_units[0]->payments->captures)
            )
        {
          return $this->capture_authorization($PayPalOrder);
        }
        return $PayPalOrder;
      }

      if ($this->is_payment_unknown($PayPalOrder, $ex)) {
        $this->keep_unconfirmed_order($OrderID);
      }

      if (isset($insert_id) && (int)$insert_id > 0) {
        $this->unlink_payment($OrderID, $insert_id);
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

      unset($_SESSION['paypal']);

      xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
    }


    function CaptureAuthorizedOrder($authorize_id, $amount, $currency, $final_capture = false, $request_id = '') {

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

      if ($request_id != '') {
        // PayPal answers a repeat with the same id without capturing again
        $request->payPalRequestId($request_id);
      }

      try {
        $response = $client->execute($request);
        return $response->result;

      } catch (PayPalHttp\HttpException $ex) {
        $this->logHttpException('CaptureAuthorizedOrder', $ex);

        return $ex;
      } catch (PayPalHttp\IOException $ex) {
        $this->logIOException('CaptureAuthorizedOrder', $ex);
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'CaptureAuthorizedOrder', array('exception' => $ex));
      }
    }


    function PatchOrder($orderID) {
      global $insert_id, $order;

      if (xtc_not_null($insert_id)) {
        $order = new order($insert_id);
      }

      // virtual orders have no shipping address to send PayPal at all
      $has_shipping = $this->order_requires_shipping($order);
      if ($order->delivery === false) {
        $order->delivery = $order->billing;
      }

      // auth
      $client = $this->GetClient();

      if ($has_shipping) {
        $shipping_address = array(
          'address_line_1' => $this->encode_utf8($order->delivery['street_address']),
          'address_line_2' => $this->encode_utf8($order->delivery['suburb']),
          'admin_area_1' => $this->encode_utf8((isset($order->delivery['state']) && $order->delivery['state'] != '') ? xtc_get_zone_code($order->delivery['country_id'], ((isset($order->delivery['zone_id'])) ? $order->delivery['zone_id'] : 0), $order->delivery['state']) : ''), // state
          'admin_area_2' => $this->encode_utf8($order->delivery['city']), // city
          'postal_code' => $this->encode_utf8($order->delivery['postcode']),
          'country_code' => $this->encode_utf8((isset($order->delivery['country']['iso_code_2'])) ? $order->delivery['country']['iso_code_2'] : $order->delivery['country_iso_2'])
        );

        if ($order->delivery['company'] != '') {
          $shipping_address['address_line_2'] = $this->encode_utf8($order->delivery['company']);
          if ($order->delivery['suburb'] != '') {
            $shipping_address['address_line_1'] = $this->encode_utf8($order->delivery['street_address'].', '.$order->delivery['suburb']);
          }
        }
      }

      $total = ((isset($order->info['pp_total'])) ? $order->info['pp_total'] : $order->info['total']);

      // an order whose totals are gone leaves an empty string behind, patching it would send a wrong amount
      if (!is_numeric($total)) {
        $this->LoggingManager->log('WARNING', 'PatchOrder aborted', array(
          'reason' => 'order total not numeric',
          'order_id' => $orderID,
          'total' => $total,
        ));
        return false;
      }
      $total = (float)$total;

      if (!isset($order->info['pp_total'])
          && (($_SESSION['customers_status']['customers_status_show_price_tax'] == 0
               && $_SESSION['customers_status']['customers_status_add_tax_ot'] == 1
               ) || ($_SESSION['customers_status']['customers_status_show_price_tax'] == 0
                     && $_SESSION['customers_status']['customers_status_add_tax_ot'] == 0
                     && $order->delivery['country_id'] == STORE_COUNTRY
                     )
              )
          )
      {
        $total += $order->info['tax'];
      }

      $this->set_number_format($order->info['currency']);

      // check if a shipping object already exists on the order
      $existing_order = $this->GetOrder($orderID);
      if (!is_object($existing_order)
          || !isset($existing_order->purchase_units[0])
          )
      {
        $this->LoggingManager->log('WARNING', 'PatchOrder aborted', array(
          'reason' => 'PayPal order unavailable',
          'order_id' => $orderID,
        ));
        return false;
      }
      $existing_shipping = ((isset($existing_order->purchase_units[0]->shipping)) ? $existing_order->purchase_units[0]->shipping : null);

      $request = new OrdersPatchRequest($orderID);
      $request->body = array(
        array(
          'op' => 'replace',
          'path' => "/purchase_units/@reference_id=='default'/amount",
          'value' => array (
            'currency_code' => $this->encode_utf8($order->info['currency']),
            'value' => sprintf($this->numberFormat, round($total, 2))
          )
        ),
      );

      // PayPal rejects removing the shipping object, so a virtual order just keeps it
      if ($has_shipping) {
        $request->body[] = array(
          'op' => ((isset($existing_shipping->name)) ? 'replace' : 'add'),
          'path' => "/purchase_units/@reference_id=='default'/shipping/name",
          'value' => array(
            'full_name' => $this->encode_utf8($order->delivery['firstname'].' '.$order->delivery['lastname'])
          )
        );
        $request->body[] = array(
          'op' => ((isset($existing_shipping->address)) ? 'replace' : 'add'),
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
        $client->execute($request);
        return true;

      } catch (PayPalHttp\HttpException $ex) {
        $this->logHttpException('PatchOrder', $ex);
      } catch (PayPalHttp\IOException $ex) {
        $this->logIOException('PatchOrder', $ex);
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'PatchOrder', array('exception' => $ex));
      }

      return false;
    }


    function refundOrder($captureId, $amount, $currency, $comment, $request_id = '') {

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

      if ($request_id != '') {
        // PayPal answers a repeat with the same id without refunding again
        $request->payPalRequestId($request_id);
      }

      try {
        $response = $client->execute($request);
        return $response->result;

      } catch (PayPalHttp\HttpException $ex) {
        $this->logHttpException('refundOrder', $ex);

        return $ex;
      } catch (PayPalHttp\IOException $ex) {
        $this->logIOException('refundOrder', $ex);
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'refundOrder', array('exception' => $ex));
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


    private function logHttpException($operation, PayPalHttp\HttpException $exception) {
      $this->LoggingManager->log('WARNING', $operation, array(
        'status_code' => $exception->statusCode,
        'headers' => $exception->headers,
        'message' => $exception->getMessage(),
        'exception' => $exception,
      ));
    }


    private function logIOException($operation, PayPalHttp\IOException $exception) {
      $this->LoggingManager->log('WARNING', $operation, array(
        'error_code' => $exception->getCode(),
        'message' => $exception->getMessage(),
        'exception' => $exception,
      ));
    }


    private function capture_authorization($PayPalOrder) {
      global $insert_id;

      $order = new order($insert_id);
      $this->CaptureAuthorizedOrder($PayPalOrder->purchase_units[0]->payments->authorizations[0]->id, $order->info['pp_total'], $order->info['currency'], true);
      $CapturedOrder = $this->GetOrder($_SESSION['paypal']['OrderID']);

      return ((is_object($CapturedOrder)) ? $CapturedOrder : $PayPalOrder);
    }


    // PayPal holds the money although the answer to the request got lost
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


    // a 4xx answer proves that PayPal refused the request, unless it refused the repeat of a processed one
    private function is_payment_unknown($PayPalOrder, $exception) {
      if ($exception instanceof PayPalHttp\HttpException
          && $exception->statusCode >= 400
          && $exception->statusCode < 500
          )
      {
        $details = json_decode($exception->getMessage());
        $issue = ((isset($details->details) && is_array($details->details) && isset($details->details[0]->issue)) ? $details->details[0]->issue : '');

        if (!in_array($issue, array('ORDER_ALREADY_CAPTURED', 'ORDER_ALREADY_AUTHORIZED'), true)) {
          return false;
        }

        // only the payment itself can disprove the earlier request
        return (!isset($PayPalOrder->purchase_units[0]->payments->captures[0]->status)
                && !isset($PayPalOrder->purchase_units[0]->payments->authorizations[0]->status));
      }

      return !isset($PayPalOrder->status);
    }


    // the money may have moved, so the order stays for the webhook or the merchant
    protected function keep_unconfirmed_order($OrderID, $comment = '', $message = '', $close_checkout = false) {
      global $insert_id, $tmp, $order_total_modules, $messageStack;

      $this->LoggingManager->log('WARNING', 'Payment not confirmed, order kept', array(
        'order_id' => $OrderID,
        'orders_id' => ((isset($insert_id)) ? (int)$insert_id : 0),
      ));

      if (isset($insert_id) && (int)$insert_id > 0) {
        $check_sql = "SELECT paypal_id
                        FROM ".TABLE_PAYPAL_PAYMENT."
                       WHERE payment_id = '".xtc_db_input($OrderID)."'";
        $check_query = xtc_db_query($check_sql);
        if ($check_query === false) {
          // read once more, a failed read cannot tell a missing link from an existing one
          $check_query = xtc_db_query($check_sql);
        }
        // a creation without an answer has no PayPal order id to store yet; a failed read only updates, a second
        // row for the same PayPal order would hide the first one from the webhook
        if ($OrderID != '' && $check_query === false) {
          // without a link from the creation the order stays unlinked, the merchant links it
          $this->LoggingManager->log('ERROR', 'Payment link not read', array(
            'order_id' => $OrderID,
            'orders_id' => (int)$insert_id,
          ));
        }
        if ($OrderID != '' && $check_query !== false && xtc_db_num_rows($check_query) < 1) {
          $sql_data_array = array(
            'orders_id' => (int)$insert_id,
            'payment_id' => $OrderID,
            'payer_id' => '',
            'transaction_id' => '',
            'send_order' => 1,
          );
          xtc_db_perform(TABLE_PAYPAL_PAYMENT, $sql_data_array);
        } else {
          // linked before the capture, the confirmation is still left to the webhook; a mail state the webhook set stays
          xtc_db_query("UPDATE ".TABLE_PAYPAL_PAYMENT."
                           SET send_order = 1
                         WHERE payment_id = '".xtc_db_input($OrderID)."'
                           AND orders_id = '".(int)$insert_id."'
                           AND send_order = '-1'", 'db_link', $send_info);
          if (!is_array($send_info) || $send_info['success'] !== true) {
            $this->LoggingManager->log('ERROR', 'Payment link not updated', array(
              'order_id' => $OrderID,
              'orders_id' => (int)$insert_id,
            ));
          }
        }

        $this->update_order((($comment != '') ? $comment : 'Order ID: '.$OrderID.' - payment not confirmed, please check this order in PayPal'), $this->order_status_pending, $insert_id);

        // a module that pays before the completion block has not done its steps yet
        if (!empty($tmp)) {
          if (isset($_SESSION['disable_products']) && count($_SESSION['disable_products']) > 0) {
            require_once(DIR_FS_CATALOG.'includes/classes/order_bookings.php');
            $order_bookings = new order_bookings($insert_id);
            $order_bookings->book_sold_out($_SESSION['disable_products']);
          }
          $_SESSION['disable_products'] = array();

          if (is_object($order_total_modules)) {
            $order_total_modules->apply_credit();
            $order_total_modules->clear_posts();
          }
        }

        // the payment of the kept order may have gone through, the module does not take a second one in this session
        if (!isset($_SESSION['paypal_payment_forbidden']) || !is_array($_SESSION['paypal_payment_forbidden'])) {
          $_SESSION['paypal_payment_forbidden'] = array();
        }
        if (!in_array($this->code, $_SESSION['paypal_payment_forbidden'])) {
          $_SESSION['paypal_payment_forbidden'][] = $this->code;
        }
        $close_checkout = true;
      }

      // an own text reaches the customer on any page, also when the kept order left nothing to pay
      if ($message != '') {
        $messageStack->add_session('global', $message);
      } elseif ($close_checkout !== true) {
        $_SESSION['paypal_payment_error'] = 'PAYMENT_UNCONFIRMED';
      }
      unset($_SESSION['paypal']);

      // the kept order holds the cart and its checkout choices, so neither an old confirmation form nor another payment method orders it again
      if ($close_checkout === true) {
        $_SESSION['cart']->reset(true);
        unset($_SESSION['sendto']);
        unset($_SESSION['billto']);
        unset($_SESSION['shipping']);
        unset($_SESSION['comments']);
        unset($_SESSION['payment']);
        unset($_SESSION['payment_nonce']);
        unset($_SESSION['tmp_oID']);
        // the notice goes in the link, so the shopping cart shows it also when the return came without the session cookie
        xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, (($message == '') ? 'checkout_error=payment_unconfirmed' : ''), 'SSL'));
      }

      xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
    }


    function GetOrder($OrderID, $params = NULL) {

      // auth
      $client = $this->GetClient();

      $request = new OrdersGetRequest($OrderID, $params);

      try {
        $response = $client->execute($request);
        return $response->result;

      } catch (PayPalHttp\HttpException $ex) {
        $this->logHttpException('GetOrder', $ex);
      } catch (PayPalHttp\IOException $ex) {
        $this->logIOException('GetOrder', $ex);
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'GetOrder', array('exception' => $ex));
      }
    }


    function GetOrderDetails($order_id) {
      $OrderID = $this->getOrderID($order_id);

      if ($OrderID != '') {
        $response = $this->GetOrder($OrderID);
        // a shipping object can carry contact data only, without any address
        if (isset($response->purchase_units[0]->shipping->address)) {
          $response->purchase_units[0]->shipping->address_array = $this->parse_address($response->purchase_units[0]->shipping);
        }

        return $response;
      }
    }


    function CheckLiabilityShift($OrderID) {
      $order = $this->GetOrder($OrderID, 'fields=payment_source');

      // no 3D secure was performed at all (e.g. card issued outside the PSD2/SCA area)
      if (isset($order->payment_source->card)
          && !isset($order->payment_source->card->authentication_result)
          )
      {
        return ($this->get_config('MODULE_PAYMENT_' . strtoupper($this->code) . '_EXTEND_CARDS') == '1');
      }

      if (isset($order->payment_source->card->authentication_result)) {
        $authentication_result = $order->payment_source->card->authentication_result;

        if (isset($authentication_result->liability_shift)) {
          // with 3D secure
          if ($authentication_result->liability_shift == 'POSSIBLE'
              && isset($authentication_result->three_d_secure->enrollment_status)
              && $authentication_result->three_d_secure->enrollment_status == 'Y'
              && isset($authentication_result->three_d_secure->authentication_status)
              && in_array($authentication_result->three_d_secure->authentication_status, array('Y', 'A'))
              )
          {
            return true;
          }

          // without 3D secure
          if ($this->get_config('MODULE_PAYMENT_' . strtoupper($this->code) . '_EXTEND_CARDS') == '1'
              && $authentication_result->liability_shift == 'NO'
              && isset($authentication_result->three_d_secure->enrollment_status)
              && in_array($authentication_result->three_d_secure->enrollment_status, array('N', 'U', 'B'))
              )
          {
            return true;
          }
        }
      }

      return false;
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

      // fail closed when PayPal cannot be reached or returns no payment source
      if (!is_object($order) || !isset($order->payment_source)) {
        $this->LoggingManager->log('WARNING', 'Google Pay order check failed', array(
          'reason' => 'no payment source',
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
      // a shop order has one PayPal order: one linked before (the checkout was started again for the same order) is
      // taken over when PayPal confirms its payment, an unreadable one keeps the order, an unpaid one gives way;
      // what cannot be read keeps the order as well, nothing is removed that may be paid
      $PayPalOrder = null;
      $earlier_query = xtc_db_query("SELECT payment_id
                                       FROM ".TABLE_PAYPAL_PAYMENT."
                                      WHERE orders_id = '".(int)$order_id."'
                                        AND payment_id <> '".xtc_db_input($_SESSION['paypal']['OrderID'])."'
                                      LIMIT 1");
      if ($earlier_query === false) {
        $this->keep_unconfirmed_order($_SESSION['paypal']['OrderID']);
      }
      if (xtc_db_num_rows($earlier_query) > 0) {
        $earlier = xtc_db_fetch_array($earlier_query);
        $EarlierOrder = $this->GetOrder($earlier['payment_id']);
        if (!is_object($EarlierOrder) || !isset($EarlierOrder->status)) {
          $this->keep_unconfirmed_order($earlier['payment_id']);
        }
        if ($this->is_payment_confirmed($EarlierOrder)) {
          $_SESSION['paypal']['OrderID'] = $earlier['payment_id'];
          $PayPalOrder = $EarlierOrder;
        } elseif ($this->retire_payment($earlier['payment_id'], $order_id) !== true) {
          // PayPal shows no payment for it, but its link stays: the order is not paid a second way
          $this->keep_unconfirmed_order($earlier['payment_id']);
        }
      }

      $OrderID = $_SESSION['paypal']['OrderID'];

      // the PayPal order belongs to this shop order and to no other one before anything changes it at PayPal,
      // so the webhook finds the order whatever fails after the payment
      $link = $this->link_payment($OrderID, $order_id);
      if ($link == 'error') {
        $this->keep_unconfirmed_order($OrderID);
      }
      if ($link === false) {
        $this->LoggingManager->log('ERROR', 'FinishOrder aborted', array(
          'reason' => 'payment link not saved',
          'order_id' => $OrderID,
        ));
        $this->remove_order($order_id);
        unset($_SESSION['paypal']);
        xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
      }

      // the checkout is called again for its order: what PayPal processed already is taken over, nothing is paid twice
      $result = false;
      if ($link == 'existing') {
        if (!is_object($PayPalOrder)) {
          $PayPalOrder = $this->GetOrder($OrderID);
        }
        if (!is_object($PayPalOrder) || !isset($PayPalOrder->status)) {
          // the outcome stays unclear, order and link stay for the webhook
          $this->keep_unconfirmed_order($OrderID);
        }
        if ($PayPalOrder->status == 'PAYER_ACTION_REQUIRED') {
          $this->redirectOrder($PayPalOrder->links, 'payer-action');
        }
        if ($this->is_payment_confirmed($PayPalOrder)) {
          $result = $this->confirmed_payment($PayPalOrder, $order_id);
        }
      }

      if ($result === false) {
        $abort = '';
        if ($this->PatchOrder($OrderID) !== true) {
          // PayPal refuses to patch a completed order, a payment it confirmed is taken over as it is;
          // an order PayPal does not show keeps its outcome open for the webhook
          $PayPalOrder = $this->GetOrder($OrderID);
          if (!is_object($PayPalOrder) || !isset($PayPalOrder->status)) {
            $this->keep_unconfirmed_order($OrderID);
          }
          if ($this->is_payment_confirmed($PayPalOrder)) {
            $result = $this->confirmed_payment($PayPalOrder, $order_id);
          } else {
            $abort = 'PatchOrder failed';
          }
        } elseif ($this->capture_allowed($OrderID) !== true) {
          $abort = 'capture not allowed';
        } elseif ($this->intent == 'CAPTURE') {
          $result = $this->CaptureOrder($OrderID);
        } else {
          $result = $this->AuthorizeOrder($OrderID);
        }

        if ($abort != '') {
          $this->LoggingManager->log('WARNING', 'FinishOrder aborted', array(
            'reason' => $abort,
            'order_id' => $OrderID,
          ));
          // nothing was paid for this order, its link goes with it whatever its state
          $this->retire_payment($OrderID, $order_id);
          $this->remove_order($order_id);
          unset($_SESSION['paypal']);
          xtc_redirect(xtc_href_link(FILENAME_CHECKOUT_PAYMENT, 'payment_error='.$this->code, 'SSL'));
        }
      }

      if (isset($result->purchase_units[0]->payments->captures)) {
        $result->transaction_id = $result->purchase_units[0]->payments->captures[0]->id;
        $result->transaction_status = $result->purchase_units[0]->payments->captures[0]->status;
      } else {
        $result->transaction_id = $result->purchase_units[0]->payments->authorizations[0]->id;
        $result->transaction_status = $result->purchase_units[0]->payments->authorizations[0]->status;
      }

      if (isset($result->payer->payer_id)) {
        $_SESSION['paypal']['PayerID'] = $result->payer->payer_id;
      }

      $PayPalOrder = $this->GetOrder($_SESSION['paypal']['OrderID']);
      $sql_data_array = array();
      if (isset($PayPalOrder->purchase_units[0]->shipping->email_address)) {
        $sql_data_array['customers_email_address'] = $PayPalOrder->purchase_units[0]->shipping->email_address;
      }
      if (isset($PayPalOrder->purchase_units[0]->shipping->phone_number)) {
        $sql_data_array['customers_telephone'] = $this->format_phone_number($PayPalOrder->purchase_units[0]->shipping->phone_number);
      }
      if (count($sql_data_array) > 0) {
        xtc_db_perform(TABLE_ORDERS, $sql_data_array, 'update', "orders_id = '".(int)$order_id."'");
      }

      $status_id = $this->order_status_pending;
      if ($result->status == 'COMPLETED') {
        if ($result->transaction_status == 'COMPLETED') {
          $status_id = $this->order_status_success;
        }
      }
      // the status first, send_order 0 releases the order to the webhook; a checkout called again after its status
      // write does not write it twice
      $entry_query = false;
      if ($link == 'existing') {
        $entry_query = xtc_db_query("SELECT orders_status_history_id
                                       FROM ".TABLE_ORDERS_STATUS_HISTORY."
                                      WHERE orders_id = '".(int)$order_id."'
                                        AND comments = '".xtc_db_input('Order ID: '.$_SESSION['paypal']['OrderID'])."'
                                      LIMIT 1");
      }
      if ($entry_query === false || xtc_db_num_rows($entry_query) < 1) {
        $this->update_order('Order ID: '.$_SESSION['paypal']['OrderID'], $status_id, $order_id);
      }

      // the checkout sends the confirmation, so a pending webhook retry ends; a mail of unknown outcome (3) stays
      xtc_db_query("UPDATE ".TABLE_PAYPAL_PAYMENT."
                       SET payer_id = '".xtc_db_input((isset($_SESSION['paypal']['PayerID'])) ? $_SESSION['paypal']['PayerID'] : '')."',
                           transaction_id = '".xtc_db_input($result->transaction_id)."',
                           send_order = IF(send_order = 3, 3, 0)
                     WHERE payment_id = '".xtc_db_input($_SESSION['paypal']['OrderID'])."'", 'db_link', $reference_info);
      if (!is_array($reference_info) || $reference_info['success'] !== true) {
        // the link stays, the webhook learns the transaction id from PayPal
        $this->LoggingManager->log('ERROR', 'Payment reference not saved', array(
          'order_id' => $_SESSION['paypal']['OrderID'],
          'transaction_id' => $result->transaction_id,
          'orders_id' => (int)$order_id,
        ));
      }

      unset($_SESSION['paypal']);

      return $result;
    }


    // a payment module checks its own conditions here, right before PayPal captures or authorizes the payment
    protected function capture_allowed($OrderID) {
      return true;
    }


    // the payment PayPal confirmed for this order without a new request; an authorization is captured
    // when the module captures at once
    private function confirmed_payment($PayPalOrder, $order_id) {
      $this->LoggingManager->log('WARNING', 'FinishOrder resumed', array(
        'order_id' => $PayPalOrder->id,
        'orders_id' => (int)$order_id,
      ));

      if ($this->intent != 'CAPTURE'
          && $this->get_config('PAYPAL_CAPTURE_MANUELL') == '0'
          && !isset($PayPalOrder->purchase_units[0]->payments->captures)
          )
      {
        return $this->capture_authorization($PayPalOrder);
      }

      return $PayPalOrder;
    }


    // a PayPal order of this shop order that PayPal shows unpaid gives way to a new one, whatever its link state;
    // true once its link is gone
    private function retire_payment($OrderID, $order_id) {
      xtc_db_query("DELETE FROM ".TABLE_PAYPAL_PAYMENT."
                          WHERE payment_id = '".xtc_db_input($OrderID)."'
                            AND orders_id = '".(int)$order_id."'", 'db_link', $retire_info);

      return (is_array($retire_info) && $retire_info['success'] === true);
    }


    // PayPal shows no payment for this order, the link written before the capture goes with the shop order
    protected function unlink_payment($OrderID, $order_id) {
      xtc_db_query("DELETE FROM ".TABLE_PAYPAL_PAYMENT."
                          WHERE payment_id = '".xtc_db_input($OrderID)."'
                            AND orders_id = '".(int)$order_id."'
                            AND send_order = '-1'");
    }


    // 'new' or 'existing' once the PayPal order belongs to this shop order and to no other one, 'error' when the
    // link cannot be read, false otherwise; send_order -1 tells the webhook that the checkout is still running
    protected function link_payment($OrderID, $order_id) {
      $check_query = xtc_db_query("SELECT orders_id
                                     FROM ".TABLE_PAYPAL_PAYMENT."
                                    WHERE payment_id = '".xtc_db_input($OrderID)."'");
      if ($check_query === false) {
        return 'error';
      }
      if (xtc_db_num_rows($check_query) > 0) {
        $check = xtc_db_fetch_array($check_query);

        return (((int)$check['orders_id'] == (int)$order_id) ? 'existing' : false);
      }

      xtc_db_query("INSERT INTO ".TABLE_PAYPAL_PAYMENT."
                                (orders_id, payment_id, payer_id, transaction_id, send_order)
                         VALUES ('".(int)$order_id."', '".xtc_db_input($OrderID)."', '', '', '-1')", 'db_link', $query_info);

      return ((is_array($query_info) && $query_info['success'] === true && $query_info['affected_rows'] == 1) ? 'new' : false);
    }


    function FinishOrderPui($order_id, $PayPalOrder = '') {
      $check_query = xtc_db_query("SELECT *
                                     FROM ".TABLE_PAYPAL_INSTRUCTIONS."
                                    WHERE orders_id = '".(int)$order_id."'");
      // a failed read stores nothing, a second row would follow
      if ($check_query !== false && xtc_db_num_rows($check_query) < 1) {
        if (!is_object($PayPalOrder)) {
          $OrderID = $this->getOrderID($order_id);
          if ($OrderID != '') {
            $PayPalOrder = $this->GetOrder($OrderID);
          }
        }

        if (is_object($PayPalOrder)) {
          if (isset($PayPalOrder->payment_source->pay_upon_invoice)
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
            xtc_db_perform(TABLE_PAYPAL_INSTRUCTIONS, $sql_data_array);
          }

          if (isset($PayPalOrder->purchase_units[0]->payments)) {
            $sql_data_array = array(
              'transaction_id' => $PayPalOrder->purchase_units[0]->payments->captures[0]->id,
            );
            xtc_db_perform(TABLE_PAYPAL_PAYMENT, $sql_data_array, 'update', "orders_id = '".(int)$order_id."'");
          }

          return $PayPalOrder;
        }
      }
    }


    // the order mail of Pay upon Invoice shows the stored bank details, false also when they cannot be read
    function pui_instructions_saved($order_id) {
      $check_query = xtc_db_query("SELECT orders_id
                                     FROM ".TABLE_PAYPAL_INSTRUCTIONS."
                                    WHERE orders_id = '".(int)$order_id."'
                                    LIMIT 1");

      return ($check_query !== false && xtc_db_num_rows($check_query) > 0);
    }


    function AddOrderTracking($orders_id, $tracking_id) {
      $result = $this->send_order_tracking($orders_id, $tracking_id);

      if ($result['state'] == 'sent') {
        return $result['response'];
      }

      // shown in the admin, a text of PayPal is encoded, a text of the shop is already HTML
      return array(($result['provider']) ? encode_htmlspecialchars((string)$result['message'], ENT_QUOTES) : $result['message']);
    }


    // for the scheduled task, which must not send an entry again before it is due
    function ProcessOrderTracking($orders_id, $tracking_id) {
      try {
        $result = $this->send_order_tracking($orders_id, $tracking_id);
      } catch (Throwable $ex) {
        // one broken entry must not end the run for all the others
        $this->LoggingManager->log('WARNING', 'ProcessOrderTracking', array('exception' => $ex));
        $result = $this->tracking_result('retry', TEXT_PAYPAL_TRACKING_NOT_SENT);
      }

      $this->remember_tracking_state($tracking_id, $result);
    }


    private function tracking_result($state, $message, $response = null, $provider = false) {
      return array('state' => $state, 'message' => $message, 'response' => $response, 'provider' => $provider);
    }


    private function send_order_tracking($orders_id, $tracking_id) {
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
      if (xtc_db_num_rows($tracking_query) < 1) {
        return $this->tracking_result('failed', TEXT_PAYPAL_TRACKING_NOT_SENT);
      }
      $tracking = xtc_db_fetch_array($tracking_query);

      if (trim($tracking['parcel_id']) == '') {
        return $this->tracking_result('failed', TEXT_PAYPAL_TRACKING_NOT_SENT);
      }

      // only ids of the old REST API contain a hyphen, Orders v2 answers them with a 404
      if (strpos($tracking['payment_id'], '-') !== false) {
        return $this->send_legacy_order_tracking($orders_id, $tracking_id);
      }

      $PayPalOrder = $this->GetOrder($tracking['payment_id']);
      if (!isset($PayPalOrder->status)) {
        return $this->tracking_result('retry', TEXT_PAYPAL_TRACKING_NOT_SENT);
      }

      $capture = $this->get_tracking_capture($PayPalOrder, $tracking['transaction_id']);

      // PayPal's documentation disagrees on PENDING, waiting for the final state is safe either way
      if ($capture === false || $capture->status == 'PENDING') {
        return $this->tracking_result('deferred', TEXT_PAYPAL_TRACKING_NO_CAPTURE);
      }

      if (!in_array($capture->status, array('COMPLETED', 'PARTIALLY_REFUNDED'), true)) {
        return $this->tracking_result('failed', TEXT_PAYPAL_TRACKING_NOT_SENT.' ('.encode_htmlspecialchars((string)$capture->status, ENT_QUOTES).')');
      }

      $carrier = $this->get_tracking_carrier($tracking['carrier_name']);

      // auth
      $client = $this->GetClient();

      $request = new OrdersTrackRequest($tracking['payment_id']);

      $request->body = array_merge($carrier, array(
        'capture_id' => $capture->id,
        'tracking_number' => $tracking['parcel_id'],
        'notify_payer' => false
      ));

      try {
        $response = $client->execute($request);

        // not xtc_db_perform: a manual and a scheduled run can finish the same entry at once
        xtc_db_query("INSERT IGNORE INTO ".TABLE_PAYPAL_TRACKING."
                                  (tracking_id, orders_id, transaction_id, tracking_number, carrier, trackers_id, date_added)
                           VALUES ('".(int)$tracking['tracking_id']."',
                                   '".(int)$tracking['orders_id']."',
                                   '".xtc_db_input($capture->id)."',
                                   '".xtc_db_input($tracking['parcel_id'])."',
                                   '".xtc_db_input($carrier['carrier'])."',
                                   '".xtc_db_input($this->get_tracker_id($response->result, $capture->id, $tracking['parcel_id']))."',
                                   now())");

        return $this->tracking_result('sent', '', $response->result);

      } catch (PayPalHttp\HttpException $ex) {
        $this->logHttpException('AddOrderTracking', $ex);

        // these answers do not change when the same request is sent again
        $state = ((in_array((int)$ex->statusCode, array(400, 404, 409, 422), true)) ? 'failed' : 'retry');

        $details = json_decode($ex->getMessage());
        $provider = isset($details->details[0]->description);
        return $this->tracking_result($state, (($provider) ? $details->details[0]->description : TEXT_PAYPAL_TRACKING_NOT_SENT), null, $provider);

      } catch (PayPalHttp\IOException $ex) {
        $this->logIOException('AddOrderTracking', $ex);
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'AddOrderTracking', array('exception' => $ex));
      }

      return $this->tracking_result('retry', TEXT_PAYPAL_TRACKING_NOT_SENT);
    }


    private function send_legacy_order_tracking($orders_id, $tracking_id) {
      require_once(DIR_FS_EXTERNAL.'paypal/classes/PayPalInfo.php');

      $paypal = new PayPalInfo($this->code);
      $response = $paypal->addTracking($orders_id, $tracking_id);

      if (is_array($response) && count($response) > 0) {
        return $this->tracking_result('failed', implode(' ', $response));
      }

      $check_query = xtc_db_query("SELECT tracking_id
                                     FROM ".TABLE_PAYPAL_TRACKING."
                                    WHERE tracking_id = '".(int)$tracking_id."'");

      return ((xtc_db_num_rows($check_query) > 0) ? $this->tracking_result('sent', '') : $this->tracking_result('retry', TEXT_PAYPAL_TRACKING_NOT_SENT));
    }


    private function get_tracking_capture($PayPalOrder, $transaction_id) {
      if (!isset($PayPalOrder->purchase_units[0]->payments->captures)
          || !is_array($PayPalOrder->purchase_units[0]->payments->captures)
          || count($PayPalOrder->purchase_units[0]->payments->captures) < 1
          )
      {
        return false;
      }

      $captures = $PayPalOrder->purchase_units[0]->payments->captures;
      foreach ($captures as $capture) {
        if ($capture->id == $transaction_id) {
          return $capture;
        }
      }

      // an authorized payment stores the id of the authorization, the capture came later
      foreach (array('COMPLETED', 'PARTIALLY_REFUNDED', 'PENDING') as $status) {
        foreach ($captures as $capture) {
          if ($capture->status == $status) {
            return $capture;
          }
        }
      }

      return $captures[0];
    }


    // a repeated number is answered with all trackers, the last one need not be this shipment
    private function get_tracker_id($PayPalOrder, $capture_id, $tracking_number) {
      $trackers_id = $capture_id.'-'.$tracking_number;

      if (isset($PayPalOrder->purchase_units[0]->shipping->trackers)
          && is_array($PayPalOrder->purchase_units[0]->shipping->trackers)
          )
      {
        foreach ($PayPalOrder->purchase_units[0]->shipping->trackers as $tracker) {
          if (strcasecmp($tracker->id, $trackers_id) == 0) {
            return $tracker->id;
          }
        }
      }

      return $trackers_id;
    }


    private function remember_tracking_state($tracking_id, $result) {
      if ($result['state'] == 'sent') {
        xtc_db_query("DELETE FROM ".TABLE_PAYPAL_TRACKING_STATE."
                            WHERE tracking_id = '".(int)$tracking_id."'");
        return;
      }

      $attempts = 1;
      $state_query = xtc_db_query("SELECT attempts
                                     FROM ".TABLE_PAYPAL_TRACKING_STATE."
                                    WHERE tracking_id = '".(int)$tracking_id."'");
      if (xtc_db_num_rows($state_query) > 0) {
        $tracking_state = xtc_db_fetch_array($state_query);
        $attempts += (int)$tracking_state['attempts'];
      }

      // only a refusal by PayPal is final, an outage or a late capture must not end an entry
      $state = $result['state'];
      $hours = (($state == 'deferred') ? 24 : min(24, pow(2, $attempts - 1)));

      if ($state == 'failed') {
        $this->LoggingManager->log('WARNING', 'Tracking not sent again', array(
          'tracking_id' => (int)$tracking_id,
          'message' => $result['message'],
        ));
      }

      xtc_db_query("REPLACE INTO ".TABLE_PAYPAL_TRACKING_STATE."
                                 (tracking_id, state, attempts, next_attempt, last_error, last_modified)
                          VALUES ('".(int)$tracking_id."',
                                  '".xtc_db_input($state)."',
                                  '".(int)$attempts."',
                                  DATE_ADD(now(), INTERVAL ".(int)$hours." HOUR),
                                  '".xtc_db_input(mb_substr($result['message'], 0, 255))."',
                                  now())");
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
          $this->set_tracking_cancelled($tracking_id);
        } catch (PayPalHttp\HttpException $ex) {
          $this->logHttpException('PatchOrderTracking', $ex);
        } catch (PayPalHttp\IOException $ex) {
          $this->logIOException('PatchOrderTracking', $ex);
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
        $this->logHttpException('GetVaultDetails', $ex);
      } catch (PayPalHttp\IOException $ex) {
        $this->logIOException('GetVaultDetails', $ex);
      } catch (Exception $ex) {
        $this->LoggingManager->log('DEBUG', 'GetVaultDetails', array('exception' => $ex));
      }
    }


    function parse_address($address) {
      if (isset($address->name->full_name)) {
        $name = explode(' ', $address->name->full_name, 2);
      } else {
        $name = array(
          ((isset($address->name->given_name)) ? $address->name->given_name : ''),
          ((isset($address->name->surname)) ? $address->name->surname : '')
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

      $data = $this->get_country_state_from_iso($data);

      return $data;
    }


    function format_phone_number($phone_number) {
      $national_number = ((isset($phone_number->national_number)) ? trim($phone_number->national_number) : '');
      if ($national_number == '') {
        return '';
      }

      $country_code = ((isset($phone_number->country_code)) ? ltrim(trim($phone_number->country_code), '+') : '');
      if ($country_code != '' && substr($national_number, 0, 1) != '+') {
        return '+'.$country_code.$national_number;
      }

      return $national_number;
    }


    function parse_contact($contact) {
      $data = array(
        'name' => trim((isset($contact['givenName']) ? $contact['givenName'] : '') . ' ' . (isset($contact['familyName']) ? $contact['familyName'] : '')),
        'company' => '',
        'firstname' => (isset($contact['givenName']) ? $contact['givenName'] : ''),
        'lastname' => (isset($contact['familyName']) ? $contact['familyName'] : ''),
        'street_address' => (isset($contact['addressLines'][0]) ? $contact['addressLines'][0] : ''),
        'suburb' => (isset($contact['addressLines'][1]) ? $contact['addressLines'][1] : ''),
        'state' => (isset($contact['administrativeArea']) ? $contact['administrativeArea'] : ''),
        'city' => (isset($contact['locality']) ? $contact['locality'] : ''),
        'postcode' => (isset($contact['postalCode']) ? $contact['postalCode'] : ''),
        'country_iso_code_2' => (isset($contact['countryCode']) ? strtoupper($contact['countryCode']) : ''),
      );

      $data = $this->get_country_state_from_iso($data);

      return $data;
    }


    // maps PayPal's own callback address shape onto the wallet contact shape used by parse_contact()
    function callback_address_to_contact($address) {
      $contact = array(
        'addressLines' => array(),
        'locality' => (isset($address['admin_area_2']) ? $address['admin_area_2'] : ''),
        'administrativeArea' => (isset($address['admin_area_1']) ? $address['admin_area_1'] : ''),
        'postalCode' => (isset($address['postal_code']) ? $address['postal_code'] : ''),
        'countryCode' => (isset($address['country_code']) ? $address['country_code'] : ''),
      );

      foreach (array('address_line_1', 'address_line_2') as $line_key) {
        if (isset($address[$line_key]) && trim($address[$line_key]) != '') {
          $contact['addressLines'][] = $address[$line_key];
        }
      }

      return $contact;
    }


    function apply_address_to_delivery($order, $address) {
      $address_keys = array(
        'name',
        'company',
        'firstname',
        'lastname',
        'street_address',
        'suburb',
        'state',
        'city',
        'postcode',
        'country_id',
        'country',
        'zone_id',
      );

      foreach ($address_keys as $address_key) {
        $order->delivery[$address_key] = $address[$address_key];
      }
      $order->delivery['country_iso_2'] = $address['country_iso_code_2'];
      $order->delivery['shipping'] = $address['country'];
      $order->delivery['shipping']['zone_id'] = $address['zone_id'];
      $order->delivery['delivery_zone'] = $address['country_iso_code_2'];

      return $order;
    }


    function get_country_state_from_iso($data) {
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
          xtc_redirect($link->href);
          break;
        }
      }
    }

  }
