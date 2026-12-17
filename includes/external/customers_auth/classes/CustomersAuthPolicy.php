<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // which level and which methods apply to an account, read from the settings of the module
  class CustomersAuthPolicy {

    private static $methods = array('password', 'totp', 'passkey', 'email_link', 'email_code');


    // false when the account does not exist, an exception when it cannot be read
    public static function customer($customers_id) {
      $customer_query = xtc_db_query("SELECT customers_id,
                                             customers_status,
                                             account_type,
                                             customers_email_address,
                                             customers_firstname,
                                             customers_lastname,
                                             customers_gender,
                                             customers_password,
                                             customers_password_time
                                        FROM ".TABLE_CUSTOMERS."
                                       WHERE customers_id = '".(int)$customers_id."'");
      // a failed read is no missing account: no row gives null, a failure false
      $customer = xtc_db_fetch_array($customer_query);
      if ($customer === false) {
        throw new RuntimeException('customers_auth: the customer '.(int)$customers_id.' could not be read');
      }
      return (is_array($customer) ? $customer : false);
    }


    public static function is_admin($customer) {
      return (is_array($customer) && isset($customer['customers_status']) && (string)$customer['customers_status'] === '0');
    }


    public static function method_enabled($method, $admin) {
      if (!in_array($method, self::$methods, true)) {
        return false;
      }
      $constant = 'MODULE_CUSTOMERS_AUTH_'.(($admin === true) ? 'ADMIN_' : '').strtoupper($method);
      return (defined($constant) && constant($constant) == 'true');
    }


    // a strong method the account page can set up here: a passkey, or the app with the key of the module; without the
    // password method the app alone keeps no way to confirm and the page asks for a passkey first
    public static function can_enroll($admin) {
      return (CustomersAuthPasskey::available($admin)
              || (self::method_enabled('totp', $admin) && self::method_enabled('password', $admin) && CustomersAuthCrypto::available())
              );
    }


    // true when the shop or the group of the account requires a strong method
    public static function duty($customer) {
      if (!is_array($customer)) {
        return false;
      }

      if (self::is_admin($customer)) {
        return (MODULE_CUSTOMERS_AUTH_ADMIN_STRONG_REQUIRED == 'true');
      }

      if (MODULE_CUSTOMERS_AUTH_STRONG_REQUIRED == 'true') {
        return true;
      }

      if (isset($customer['customers_status'])) {
        $status = (int)$customer['customers_status'];
        foreach (explode(',', (string)MODULE_CUSTOMERS_AUTH_STRONG_GROUPS) as $group) {
          if ($status > 0 && trim($group) !== '' && (int)trim($group) === $status) {
            return true;
          }
        }
      }
      return false;
    }


    // passkeys only count while the method is offered to the account's block, else the
    // account could neither use them nor set up anything else
    public static function has_strong_method($account) {
      if (CustomersAuthAccount::has_totp($account)) {
        return true;
      }
      if (!is_array($account) || !isset($account['customers_id'])) {
        return false;
      }
      return self::has_passkey_method(self::customer($account['customers_id']), $account);
    }


    // at least one passkey of any domain of the shop and the method on for the block of the account
    private static function has_passkey_method($customer, $account) {
      if (!is_array($customer) || !is_array($account) || !isset($account['customers_id'])) {
        return false;
      }
      return (self::method_enabled('passkey', self::is_admin($customer)) && CustomersAuthPasskey::count_all($account['customers_id']) > 0);
    }


    // a passkey of this address that signs in now: the method on for the block of the account, SSL, domain and key,
    // and a stored key the shop can check
    private static function has_local_passkey($customer, $account) {
      if (!is_array($customer) || !is_array($account) || !isset($account['customers_id'])) {
        return false;
      }
      return (CustomersAuthPasskey::available(self::is_admin($customer)) && CustomersAuthPasskey::count_usable($account['customers_id']) > 0);
    }


    // false when the passkey is not one of the account or when the account would lose its required access
    public static function can_remove_passkey($customer, $account, $passkey_id) {
      if (!is_array($customer) || !is_array($account) || !isset($customer['customers_id'])) {
        return false;
      }

      $customers_id = (int)$customer['customers_id'];
      if (!CustomersAuthPasskey::owned($customers_id, $passkey_id)) {
        return false;
      }

      // only a passkey whose key the shop can check is a way here; the others count like passkeys of other domains
      $usable = CustomersAuthPasskey::usable_ids($customers_id);
      $local = count($usable);
      $total = CustomersAuthPasskey::count_all($customers_id);

      // a passkey of another domain or with a key the shop cannot check is no way here; the last passkey of all may be
      // the only way of the account there
      if (!in_array((int)$passkey_id, $usable, true)) {
        if ($total > 1) {
          return true;
        }
        // the last passkey of all: as below, a duty keeps it while the app is missing or cannot be read
        return (self::keeps_ways($customer, $account, array('passkeys' => 0, 'passkeys_other' => 0))
                && !(self::duty($customer) && !CustomersAuthTotp::readable($customers_id, $account)));
      }

      // other usable passkeys of this address remain: no restriction
      if ($local > 1) {
        return true;
      }

      // with another passkey left the level stays strong, the password alone would not sign in here;
      // without a password the e-mail login with the app may be the way that is left
      if (!self::keeps_ways($customer, $account, array('passkeys' => 0, 'passkeys_other' => $total - 1))) {
        return false;
      }
      // the passkey itself makes the level strong; only a duty keeps the last way
      return !(self::duty($customer) && !CustomersAuthTotp::readable($customers_id, $account));
    }


    // the rule for every change of the ways: afterwards an account with a strong method has a way to sign in and a way
    // to confirm at this address, one without has a way to sign in. $change holds the state after the change: 'password'
    // (usable), 'passkeys' (count at this address with a key the shop can check), 'passkeys_other' (the other ones),
    // 'totp', 'email' (an e-mail login usable). Such another passkey makes the level strong but neither signs in nor confirms here,
    // the password or the e-mail then need the app. The password and a passkey confirm; with the password method on
    // the e-mail login with the app counts as well, it is a strong login that may set a password
    public static function keeps_ways($customer, $account, $change = array()) {
      if (!is_array($customer) || !is_array($account) || !isset($customer['customers_id'])) {
        return false;
      }
      $admin = self::is_admin($customer);
      $password_method = self::method_enabled('password', $admin);
      $passkey_method = self::method_enabled('passkey', $admin);
      $password = (array_key_exists('password', $change) ? (bool)$change['password'] : (empty($account['password_removed']) && $password_method));
      $local = (array_key_exists('passkeys', $change) ? (int)$change['passkeys'] : CustomersAuthPasskey::count_usable($customer['customers_id']));
      $other = (array_key_exists('passkeys_other', $change)
                ? (int)$change['passkeys_other']
                : max(0, CustomersAuthPasskey::count_all($customer['customers_id']) - CustomersAuthPasskey::count_usable($customer['customers_id']))
                );
      // a passkey signs in and confirms only while the shop can use it (SSL, domain, key); its level follows the switch
      $passkey = ($local > 0 && CustomersAuthPasskey::available($admin));
      // a stored app makes the level strong, it signs in and confirms only while its secret can be read
      $totp_stored = (array_key_exists('totp', $change) ? (bool)$change['totp'] : CustomersAuthAccount::has_totp($account));
      $totp = (array_key_exists('totp', $change) ? (bool)$change['totp'] : CustomersAuthTotp::readable($customer['customers_id'], $account));
      $email = (array_key_exists('email', $change) ? (bool)$change['email'] : self::email_login($customer, $account));

      // the level as required_level() sees it; without a passkey of this address the app is the only second factor
      $strong = ($totp_stored || ($local + $other > 0 && $passkey_method));
      $login = ($passkey || (($password || $email) && (!$strong || $totp)));
      $confirm = ($passkey || ($password && (!$strong || $totp)) || ($password_method && $email && $totp));
      return ($login && (!$strong || $confirm));
    }


    // an e-mail login that works: mails on, an address, the switches of the shop and of the account, $except left out,
    // and a sign-in mail the shop can build; a support recovery in progress does not count, it ends with the state of the account
    public static function email_login($customer, $account, $except = '') {
      if (!defined('SEND_EMAILS') || SEND_EMAILS != 'true' || !isset($customer['customers_email_address']) || trim((string)$customer['customers_email_address']) === '') {
        return false;
      }
      $admin = self::is_admin($customer);
      foreach (array('email_link', 'email_code') as $method) {
        // the code needs the key of the module for its HMAC, without it the request sends no code
        if ($method != $except && self::method_enabled($method, $admin) && empty($account[$method.'_off'])
            && ($method != 'email_code' || CustomersAuthEmailLogin::code_ready())
            ) {
          return CustomersAuthEmailLogin::mail_ready();
        }
      }
      return false;
    }


    // the ways to confirm a security change: the password, with TOTP also its code, or a passkey; an e-mail
    // proves only the mailbox, which may sign in already, so it confirms nothing
    public static function confirm_ways($customer, $account) {
      $ways = array('password' => false, 'password_totp' => false, 'passkey' => false);
      if (!is_array($customer) || !is_array($account) || !isset($customer['customers_id'])) {
        return $ways;
      }

      $admin = self::is_admin($customer);
      // the switch of the module counts: with the password off for this kind of account it confirms nothing
      $has_password = (empty($account['password_removed'])
                       && self::method_enabled('password', $admin)
                       && isset($customer['customers_password'])
                       && (string)$customer['customers_password'] !== ''
                       );
      $has_totp = CustomersAuthAccount::has_totp($account);
      // like has_strong_method(): passkeys of a switched off method neither confirm nor block the basic ways
      $passkey_method = self::method_enabled('passkey', $admin);
      // a strong method makes the level strong, so the password alone confirms nothing; that holds for a passkey of
      // another domain as well, only a passkey of this domain confirms here
      $strong = ($has_totp || ($passkey_method && CustomersAuthPasskey::count_all($customer['customers_id']) > 0));

      $ways['password'] = ($has_password && !$strong);
      // the code of an app whose secret cannot be read confirms nothing
      $ways['password_totp'] = ($has_password && CustomersAuthTotp::readable($customer['customers_id'], $account));
      $ways['passkey'] = ($passkey_method && CustomersAuthPasskey::count_usable($customer['customers_id']) > 0 && CustomersAuthPasskey::show_ui($admin));
      return $ways;
    }


    // 'strong' or 'basic': a duty or a strong method of the account
    public static function required_level($customer, $account) {
      return ((self::duty($customer) || CustomersAuthAccount::has_totp($account) || self::has_passkey_method($customer, $account)) ? 'strong' : 'basic');
    }


    // without a usable password and a strong method the e-mail login is the only factor of the account;
    // it may set up the first passkey or app without a confirmation
    public static function first_method_by_email($customer, $account) {
      if (!is_array($customer) || !is_array($account)) {
        return false;
      }
      $password = (empty($account['password_removed']) && self::method_enabled('password', self::is_admin($customer)));
      return (!$password && !self::has_strong_method($account));
    }


    // TOTP may go unless a duty needs it; only a passkey of this address and of an active method takes its place.
    // The account keeps its ways without the app: with a passkey of another domain alone no second factor is left here
    public static function can_remove_totp($customer, $account) {
      if (self::duty($customer) && !self::has_local_passkey($customer, $account)) {
        return false;
      }
      return self::keeps_ways($customer, $account, array('totp' => false));
    }

  }
