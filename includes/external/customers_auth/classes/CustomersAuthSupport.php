<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // recovery by the support: release of an account, link by mail, log
  // there are no transactions; every step is consistent on its own and an abort leaves the account locked (state 1), never open
  class CustomersAuthSupport {

    const TYPE_LINK = 'support_link';

    // the link is valid for one hour
    const VALID = 3600;

    // minimum length of the reason
    const REASON_MIN = 20;

    private static $actions = array('release', 'link_resent', 'completed', 'expired');

    private static $error = '';
    private static $customer = false;


    // reason of the last failure, for the admin page and tests: reason, customer, denied, lock, state, harden, session, mail_off, store, mail, log, exception
    public static function last_error() {
      return self::$error;
    }


    // the account row of the last used link, read before it was used up, or false
    public static function last_customer() {
      return self::$customer;
    }


    // $customer is the row of CustomersAuthPolicy::customer(); account 1 is never released, admin accounts only by admin 1
    public static function can_release($admin_id, $customer) {
      if (!is_array($customer) || !isset($customer['customers_id'], $customer['account_type'])) {
        return false;
      }
      $admin_id = (int)$admin_id;
      if ($admin_id < 1 || (int)$customer['customers_id'] < 2 || (string)$customer['account_type'] !== '0') {
        return false;
      }
      if (CustomersAuthPolicy::is_admin($customer)) {
        return ($admin_id === 1 && (int)$customer['customers_id'] !== $admin_id);
      }
      return ((int)$customer['customers_id'] !== $admin_id);
    }


    // true when the account is locked, the link is stored and the mail is sent; see the steps below
    public static function release($customers_id, $admin_id, $reason) {
      self::$error = '';
      $locked = false;
      try {
        $customers_id = (int)$customers_id;
        $customer = self::check_request($customers_id, $admin_id, $reason);
        if ($customer === false) {
          return false;
        }
        // a recovery that ends right now must not open the account behind the release
        $locked = CustomersAuthLock::account($customers_id);
        if (!$locked) {
          return self::fail('lock');
        }
        // read again under the lock: the link goes to the address the account has now
        $customer = self::check_request($customers_id, $admin_id, $reason);
        if ($customer === false) {
          return false;
        }
        $account = CustomersAuthAccount::get($customers_id);
        if (!empty($account['state'])) {
          // a second release would only repeat the first, the new link is the way
          return self::fail('state');
        }
        if (!self::recoverable($customer, $account)) {
          return self::fail('method');
        }
        // without the texts and templates of the mail the account would be locked and nobody gets the link
        $language = self::mail_ready($customer);
        if ($language === false) {
          return self::fail('mail_texts');
        }

        // the entry comes first: no lock without it, a lock that fails afterwards leaves the entry of the attempt
        if (!self::log($customers_id, $admin_id, 'release', $reason, self::address_key($customer['customers_email_address']))) {
          return self::fail('log');
        }
        // 1. lock: from here on no way except the support link works
        if (CustomersAuthAccount::update($customers_id, array('state' => 1)) !== true) {
          return self::fail('state');
        }
        // 2.-5. every access except the link goes; after a failure the resend repeats it
        if (!self::harden($customers_id)) {
          return self::fail('harden');
        }

        // 6. the link, 7. the mail; both name the same end of the link
        $expires = time() + self::VALID;
        $token = self::new_link($customers_id, $customer, $expires);
        if ($token === false) {
          return self::fail('store');
        }
        return self::mail_link($customers_id, $customer, $token, $expires, $language);
      } catch (Throwable $e) {
        return self::fail('exception');
      } finally {
        if ($locked) {
          CustomersAuthLock::release();
        }
      }
    }


    // new link for an account in state 1; the old link is void
    public static function resend($customers_id, $admin_id, $reason) {
      self::$error = '';
      $locked = false;
      try {
        $customers_id = (int)$customers_id;
        $customer = self::check_request($customers_id, $admin_id, $reason);
        if ($customer === false) {
          return false;
        }
        // CustomersAuthRecovery::finish() runs either before (the account is open) or after (its session has ended)
        $locked = CustomersAuthLock::account($customers_id);
        if (!$locked) {
          return self::fail('lock');
        }
        // read again under the lock: the link goes to the address the account has now
        $customer = self::check_request($customers_id, $admin_id, $reason);
        if ($customer === false) {
          return false;
        }
        $account = CustomersAuthAccount::get($customers_id);
        if (empty($account['state'])) {
          return self::fail('state');
        }
        if (!self::recoverable($customer, $account)) {
          return self::fail('method');
        }
        $language = self::mail_ready($customer);
        if ($language === false) {
          return self::fail('mail_texts');
        }

        // an expired link the cleanup has not logged yet gets its entry before the hardening or the new link removes it
        if (!self::log_expired(time(), $customers_id)) {
          return self::fail('log');
        }
        // the entry comes first like in release(): without it nothing changes, a later failure leaves the entry of the attempt
        if (!self::log($customers_id, $admin_id, 'link_resent', $reason, self::address_key($customer['customers_email_address']))) {
          return self::fail('log');
        }
        // a release that stopped half way left accesses behind; the repeat is harmless
        $hardening = self::needs_hardening($customers_id, $account);
        if ($hardening === null || ($hardening && !self::harden($customers_id))) {
          return self::fail('harden');
        }
        // a recovery started with the old link ends as well
        if (CustomersAuthSession::end_other_sessions($customers_id) === false) {
          return self::fail('session');
        }

        $expires = time() + self::VALID;
        $token = self::new_link($customers_id, $customer, $expires);
        if ($token === false) {
          return self::fail('store');
        }
        return self::mail_link($customers_id, $customer, $token, $expires, $language);
      } catch (Throwable $e) {
        return self::fail('exception');
      } finally {
        if ($locked) {
          CustomersAuthLock::release();
        }
      }
    }


    // read only: true for a known, not expired link of an account in state 1
    public static function link_valid($customers_id, $token) {
      self::$error = '';
      try {
        $token_hash = self::token_hash($token);
        $customers_id = (int)$customers_id;
        if ($token_hash === false || $customers_id < 1) {
          return false;
        }
        $customer = CustomersAuthPolicy::customer($customers_id);
        if (!is_array($customer) || (string)$customer['account_type'] !== '0') {
          return false;
        }
        $account = CustomersAuthAccount::get($customers_id);
        if (empty($account['state'])) {
          return false;
        }

        $row_query = xtc_db_query("SELECT token_hash, expires, target_email
                                     FROM ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                                    WHERE customers_id = '".$customers_id."'
                                      AND request_type = '".self::TYPE_LINK."'");
        $row = xtc_db_fetch_array($row_query);
        // a failed read is no wrong link: no row gives null, a failure false
        if ($row === false) {
          self::$error = 'exception';
          return false;
        }
        return (is_array($row)
                && $row['token_hash'] !== ''
                && hash_equals((string)$row['token_hash'], $token_hash)
                && CustomersAuthTime::unix($row['expires']) >= time()
                && hash_equals(self::address_key($row['target_email']), self::address_key($customer['customers_email_address']))
                );
      } catch (Throwable $e) {
        self::$error = 'exception';
        return false;
      }
    }


    // the customers_id or false; a failure counts for the IP limit login
    public static function consume_link($customers_id, $token) {
      self::$error = '';
      self::$customer = false;
      try {
        $customers_id = (int)$customers_id;
        if (CustomersAuthLimit::ip_blocked()) {
          return self::fail('blocked');
        }

        $token_hash = self::token_hash($token);
        $customer = ($customers_id > 0 ? CustomersAuthPolicy::customer($customers_id) : false);
        $account = (is_array($customer) ? CustomersAuthAccount::get($customers_id) : false);
        if ($token_hash === false || !is_array($customer) || (string)$customer['account_type'] !== '0' || empty($account['state'])) {
          return self::fail_link();
        }

        // one conditional update lets only one request use the link
        xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                         SET token_hash = '',
                             code_hash = '',
                             expires = NULL
                       WHERE customers_id = '".$customers_id."'
                         AND request_type = '".self::TYPE_LINK."'
                         AND token_hash = '".$token_hash."'
                         AND target_email = '".xtc_db_input(self::address_key($customer['customers_email_address']))."'
                         AND expires >= ".CustomersAuthTime::sql(time()), 'db_link', $query_info);
        // a failed write is no wrong link, the IP is not counted
        if ($query_info['success'] !== true) {
          return self::fail('store');
        }
        if ($query_info['affected_rows'] !== 1) {
          return self::fail_link();
        }
        self::$customer = $customer;
        return $customers_id;
      } catch (Throwable $e) {
        return self::fail('exception');
      }
    }


    // an expired support link is logged once and its token is cleared; the account stays in state 1
    // false when a link is not logged yet: it keeps its expiry and the next call tries again
    // $customers_id 0 for every account (the cleanup task), otherwise the link of this account
    public static function log_expired($now, $customers_id = 0) {
      $link_query = xtc_db_query("SELECT customers_id, token_hash, expires, target_email
                                    FROM ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                                   WHERE request_type = '".self::TYPE_LINK."'
                                     AND expires IS NOT NULL
                                     AND expires < ".CustomersAuthTime::sql($now).
                                         ((int)$customers_id > 0 ? "
                                     AND customers_id = '".(int)$customers_id."'" : ''));
      $links = array();
      while ($link = xtc_db_fetch_array($link_query)) {
        $links[] = $link;
      }
      // the end gives null, a failed read false
      if ($link === false) {
        return false;
      }

      $ok = true;
      foreach ($links as $link) {
        $expires = CustomersAuthTime::unix($link['expires']);
        if ($expires < 2) {
          continue;
        }
        $row = "customers_id = '".(int)$link['customers_id']."' AND request_type = '".self::TYPE_LINK."'";

        // the conditional update lets only one call log the link, and not a link that was replaced meanwhile;
        // the changed expiry marks the claim, an empty token a link whose entry failed before
        xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                         SET token_hash = '',
                             expires = ".CustomersAuthTime::sql($expires - 1)."
                       WHERE ".$row."
                         AND token_hash = '".xtc_db_input($link['token_hash'])."'
                         AND expires = ".CustomersAuthTime::sql($expires), 'db_link', $query_info);
        if ($query_info['success'] !== true) {
          $ok = false;
          continue;
        }
        if ($query_info['affected_rows'] !== 1) {
          continue;
        }

        // an entry written after the expiry is this one: an earlier call stopped after it
        $logged_query = xtc_db_query("SELECT log_id
                                        FROM ".TABLE_CUSTOMERS_AUTH_SUPPORT_LOG."
                                       WHERE customers_id = '".(int)$link['customers_id']."'
                                         AND action = 'expired'
                                         AND date_added >= ".CustomersAuthTime::sql($expires)."
                                       LIMIT 1");
        // no entry gives null, a failed read false
        $logged = xtc_db_fetch_array($logged_query);
        if ($logged === false) {
          $ok = false;
          continue;
        }
        if (!is_array($logged)) {
          xtc_db_query("INSERT INTO ".TABLE_CUSTOMERS_AUTH_SUPPORT_LOG."
                          (customers_id, admin_id, action, reason, target_email, date_added)
                        VALUES
                          ('".(int)$link['customers_id']."', 0, 'expired', '', '".xtc_db_input($link['target_email'])."', ".CustomersAuthTime::sql($now).")", 'db_link', $query_info);
          if ($query_info['success'] !== true) {
            $ok = false;
            continue;
          }
        }

        xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                         SET expires = NULL
                       WHERE ".$row."
                         AND token_hash = ''
                         AND expires = ".CustomersAuthTime::sql($expires - 1), 'db_link', $query_info);
        if ($query_info['success'] !== true) {
          $ok = false;
        }
      }
      return $ok;
    }


    // one entry of the support log; $action is release, link_resent, completed or expired, $admin_id 0 for the system
    public static function log($customers_id, $admin_id, $action, $reason, $target) {
      if (!in_array($action, self::$actions, true)) {
        return false;
      }
      xtc_db_query("INSERT INTO ".TABLE_CUSTOMERS_AUTH_SUPPORT_LOG."
                      (customers_id, admin_id, action, reason, target_email, date_added)
                    VALUES
                      ('".(int)$customers_id."', '".(int)$admin_id."', '".$action."', '".xtc_db_input((string)$reason)."', '".xtc_db_input(substr((string)$target, 0, 255))."', ".CustomersAuthTime::sql(time()).")", 'db_link', $query_info);
      if ($query_info['success'] !== true) {
        // the action stands, the error log keeps a trace of it
        trigger_error('customers_auth: the support log entry '.$action.' of the account '.(int)$customers_id.' was not written', E_USER_WARNING);
        return false;
      }
      return true;
    }


    // the newest entries of the account first
    public static function entries($customers_id, $limit = 50) {
      $entries = array();
      $entries_query = xtc_db_query("SELECT log_id, customers_id, admin_id, action, reason, target_email, date_added
                                       FROM ".TABLE_CUSTOMERS_AUTH_SUPPORT_LOG."
                                      WHERE customers_id = '".(int)$customers_id."'
                                   ORDER BY date_added DESC, log_id DESC
                                      LIMIT ".max(1, (int)$limit));
      while ($row = xtc_db_fetch_array($entries_query)) {
        $row['date_added'] = CustomersAuthTime::unix($row['date_added']);
        $entries[] = $row;
      }
      // the end gives null, a failure false: a short history must not look complete
      if ($row === false) {
        throw new RuntimeException('customers_auth: the support log of the account '.(int)$customers_id.' could not be read');
      }
      return $entries;
    }


    // end of the recovery by the customer: the account is open again, the link row goes, the log gets 'completed'
    // called by CustomersAuthRecovery::finish() after the new access is secured; a failure here never undoes that
    public static function complete($customers_id) {
      $customers_id = (int)$customers_id;
      try {
        if (CustomersAuthAccount::update($customers_id, array('state' => 0)) !== true) {
          return false;
        }
      } catch (Throwable $e) {
        return false;
      }
      try {
        xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                            WHERE customers_id = '".$customers_id."'
                              AND request_type = '".self::TYPE_LINK."'");
        // the entry is written also when the address cannot be read
        try {
          $customer = CustomersAuthPolicy::customer($customers_id);
        } catch (Throwable $e) {
          $customer = false;
        }
        if (!self::log($customers_id, 0, 'completed', '', (is_array($customer) ? self::address_key($customer['customers_email_address']) : ''))) {
          self::$error = 'log';
          return false;
        }
      } catch (Throwable $e) {
        self::$error = 'log';
        return false;
      }
      return true;
    }


    // the template of the verification process (docs/support_process_<code>.md) as HTML; English when the language has none.
    // Every character beyond ASCII as an entity, so each charset of the admin shows it (ISO-8859-15 has no German quotes)
    public static function process_html($language_code) {
      $code = ((is_string($language_code) && preg_match('/^[a-z]{2}$/', $language_code)) ? $language_code : 'en');
      $file = DIR_FS_EXTERNAL.'customers_auth/docs/support_process_'.$code.'.md';
      if (!is_file($file)) {
        $file = DIR_FS_EXTERNAL.'customers_auth/docs/support_process_en.md';
      }
      $text = (is_file($file) ? (string)file_get_contents($file) : '');

      // only the markdown the template uses: headings, paragraphs, lists, bold and code
      $html = '';
      $type = '';
      $items = array();
      foreach (preg_split('/\R/', $text) as $line) {
        $line = rtrim($line);
        if (preg_match('/^(#{1,2}) (.+)$/', $line, $match)) {
          $new = 'h'.(strlen($match[1]) + 2);
          $content = $match[2];
        } elseif (preg_match('/^- (.+)$/', $line, $match)) {
          $new = 'ul';
          $content = $match[1];
        } elseif (preg_match('/^\d+\. (.+)$/', $line, $match)) {
          $new = 'ol';
          $content = $match[1];
        } else {
          $new = ($line === '' ? '' : 'p');
          $content = $line;
        }
        if ($new !== $type || $new === 'h3' || $new === 'h4') {
          $html .= self::process_block($type, $items);
          $type = $new;
          $items = array();
        }
        if ($new !== '') {
          $items[] = self::process_inline($content);
        }
      }
      return mb_encode_numericentity($html.self::process_block($type, $items), array(0x80, 0x10FFFF, 0, 0x1FFFFF), 'UTF-8');
    }


    private static function process_block($type, $items) {
      if ($type === '' || count($items) == 0) {
        return '';
      }
      if ($type === 'ul' || $type === 'ol') {
        return '<'.$type.'><li>'.implode('</li><li>', $items).'</li></'.$type.'>';
      }
      return '<'.$type.'>'.implode(' ', $items).'</'.$type.'>';
    }


    private static function process_inline($text) {
      $text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
      $text = preg_replace('/\*\*(.+?)\*\*/', '<b>$1</b>', $text);
      return preg_replace('/`([^`]+)`/', '<code>$1</code>', $text);
    }


    // checks of release and resend; the customer row or false
    private static function check_request($customers_id, $admin_id, $reason) {
      $customer = ($customers_id > 0 ? CustomersAuthPolicy::customer($customers_id) : false);
      if (!is_array($customer) || (string)$customer['account_type'] !== '0' || trim((string)$customer['customers_email_address']) === '') {
        return self::fail('customer');
      }
      if (!self::can_release($admin_id, $customer)) {
        return self::fail('denied');
      }
      if (!is_string($reason) || self::length(trim($reason)) < self::REASON_MIN) {
        return self::fail('reason');
      }
      // without the mail nobody gets the link and the account would be locked for nothing
      if (!defined('SEND_EMAILS') || SEND_EMAILS != 'true') {
        return self::fail('mail_off');
      }
      return $customer;
    }


    // CustomersAuthRecovery::finish() with every method the shop can use now: without that the link could open nothing.
    // A passkey needs SSL, the domain and the key, the app needs the key for its secret
    private static function recoverable($customer, $account) {
      $admin = CustomersAuthPolicy::is_admin($customer);
      $best = array(
        'password' => CustomersAuthPolicy::method_enabled('password', $admin),
        'passkeys' => (CustomersAuthPasskey::available($admin) ? 1 : 0),
        'passkeys_other' => 0,
        'totp' => (CustomersAuthPolicy::method_enabled('totp', $admin) && CustomersAuthCrypto::available()),
      );
      return (($best['totp'] || $best['passkeys'] > 0) && CustomersAuthPolicy::keeps_ways($customer, $account, $best));
    }


    // steps 2 to 5 of the release; each one stands alone and can run again; false when one of them failed
    private static function harden($customers_id) {
      // 2. every session ends
      if (CustomersAuthSession::end_other_sessions($customers_id) === false) {
        return false;
      }

      // 3. password: an unknown hash replaces it; a pending address change and a reset link go with it
      if (!function_exists('xtc_encrypt_password') && defined('DIR_FS_INC')) {
        require_once(DIR_FS_INC.'xtc_encrypt_password.inc.php');
      }
      xtc_db_query("UPDATE ".TABLE_CUSTOMERS."
                       SET customers_password = '".xtc_db_input(xtc_encrypt_password(bin2hex(random_bytes(32))))."',
                           customers_email_address_new = '',
                           customers_email_request_key = '',
                           customers_email_request_time = NULL,
                           password_request_key = '',
                           password_request_time = NULL
                     WHERE customers_id = '".(int)$customers_id."'", 'db_link', $query_info);
      // the mark only follows the new hash, otherwise the recovery would keep the old password
      if ($query_info['success'] !== true || CustomersAuthAccount::update($customers_id, array('password_removed' => 1)) !== true) {
        return false;
      }

      // 4. passkeys, TOTP and codes
      xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_AUTH_PASSKEYS."
                          WHERE customers_id = '".(int)$customers_id."'", 'db_link', $query_info);
      if ($query_info['success'] !== true || CustomersAuthTotp::remove($customers_id) !== true || CustomersAuthRecovery::clear($customers_id) !== true) {
        return false;
      }

      // 5. open requests (login, proofs and an old link)
      xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                          WHERE customers_id = '".(int)$customers_id."'", 'db_link', $query_info);
      return ($query_info['success'] === true);
    }


    // true when something of the old access is left in an account in state 1, null when a read fails
    private static function needs_hardening($customers_id, $account) {
      if (empty($account['password_removed']) || CustomersAuthAccount::has_totp($account) || CustomersAuthRecovery::left($customers_id) > 0) {
        return true;
      }
      $queries = array("SELECT customers_id
                          FROM ".TABLE_CUSTOMERS."
                         WHERE customers_id = '".(int)$customers_id."'
                           AND (customers_email_request_key != '' OR password_request_key != '')",
                       "SELECT passkey_id
                          FROM ".TABLE_CUSTOMERS_AUTH_PASSKEYS."
                         WHERE customers_id = '".(int)$customers_id."'
                         LIMIT 1",
                       "SELECT request_type
                          FROM ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                         WHERE customers_id = '".(int)$customers_id."'
                           AND request_type != '".self::TYPE_LINK."'
                         LIMIT 1");
      foreach ($queries as $query) {
        // no row gives null, a failure false
        $row_query = xtc_db_query($query);
        $row = xtc_db_fetch_array($row_query);
        if ($row === false) {
          return null;
        }
        if (is_array($row)) {
          return true;
        }
      }
      return false;
    }


    // stores a new link (it replaces an old one) and returns the token or false; $expires is the timestamp of its end
    private static function new_link($customers_id, $customer, $expires) {
      $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');

      xtc_db_query("INSERT IGNORE INTO ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                      (customers_id, request_type, token_hash, code_hash, expires, code_fail_count, send_count, send_first, send_last, target_email)
                    VALUES
                      ('".(int)$customers_id."', '".self::TYPE_LINK."', '', '', NULL, 0, 0, NULL, NULL, '')", 'db_link', $query_info);
      if ($query_info['success'] !== true) {
        return false;
      }
      xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                       SET token_hash = '".hash('sha256', $token)."',
                           code_hash = '',
                           expires = ".CustomersAuthTime::sql($expires).",
                           code_fail_count = 0,
                           target_email = '".xtc_db_input(self::address_key($customer['customers_email_address']))."'
                     WHERE customers_id = '".(int)$customers_id."'
                       AND request_type = '".self::TYPE_LINK."'", 'db_link', $query_info);
      return ($query_info['affected_rows'] === 1 ? $token : false);
    }


    // what the mail needs and the shop can tell before anything changes: the texts and the templates in the language
    // of the customer; that language or false. The mail takes it, a second read after the lock could fail
    private static function mail_ready($customer) {
      $language = self::mail_language($customer['customers_id']);
      // the language values of the mail are read here and kept, like the last order: no read after the lock
      if (!CustomersAuthMail::language_ready($language)) {
        throw new RuntimeException('customers_auth: the language '.$language.' of the support mail could not be read');
      }
      $texts = CustomersAuthMail::texts($language);
      return ((isset($texts['CUSTOMERS_AUTH_MAIL_SUBJECT_SUPPORT_LINK'], $texts['CUSTOMERS_AUTH_MAIL_TEXT_SUPPORT_LINK'])
               && CustomersAuthTemplate::mail('customers_auth_support_link', $language, 'html') !== ''
               && CustomersAuthTemplate::mail('customers_auth_support_link', $language, 'txt') !== ''
               )
              ? $language
              : false
              );
    }


    // the mail to the address of the account in the language mail_ready() chose; the link has no session id because the admin builds it
    private static function send_mail($customer, $token, $expires, $language) {
      // the texts of the language of this customer, not the constants of the first mail of the request
      $texts = CustomersAuthMail::texts($language);
      if (!isset($texts['CUSTOMERS_AUTH_MAIL_SUBJECT_SUPPORT_LINK'], $texts['CUSTOMERS_AUTH_MAIL_TEXT_SUPPORT_LINK'])) {
        return false;
      }

      $page = (defined('FILENAME_LOGIN_AUTH') ? FILENAME_LOGIN_AUTH : 'login_auth.php');
      $parameters = 'action=support&id='.(int)$customer['customers_id'].'&key='.$token;
      $link = ((defined('RUN_MODE_ADMIN') && function_exists('xtc_catalog_href_link'))
               ? xtc_catalog_href_link($page, $parameters, 'SSL', false)
               : xtc_href_link($page, $parameters, 'SSL', false));

      if (!function_exists('xtc_datetime_short') && defined('DIR_FS_INC') && is_file(DIR_FS_INC.'xtc_datetime_short.inc.php')) {
        require_once(DIR_FS_INC.'xtc_datetime_short.inc.php');
      }
      $date = date('Y-m-d H:i:s');
      $expires = date('Y-m-d H:i:s', $expires);
      if (function_exists('xtc_datetime_short') && defined('DATE_TIME_FORMAT')) {
        $date = xtc_datetime_short($date);
        $expires = xtc_datetime_short($expires);
      }

      $name = trim($customer['customers_firstname'].' '.$customer['customers_lastname']);
      return CustomersAuthMail::send($customer['customers_email_address'],
                                     $name,
                                     $texts['CUSTOMERS_AUTH_MAIL_SUBJECT_SUPPORT_LINK'],
                                     'customers_auth_support_link',
                                     array(
                                       'NAME' => $name,
                                       'INTRO' => $texts['CUSTOMERS_AUTH_MAIL_TEXT_SUPPORT_LINK'],
                                       'LINK' => $link,
                                       'DATE' => $date,
                                       'EXPIRES' => $expires,
                                       'VALID_MINUTES' => (int)(self::VALID / 60),
                                     ),
                                     $language
                                     );
    }


    // the language of the last order of the customer while the shop still has it, else the language of the session
    private static function mail_language($customers_id) {
      $language = ((isset($_SESSION['language']) && is_string($_SESSION['language'])) ? $_SESSION['language'] : 'english');
      if (defined('TABLE_ORDERS')) {
        $order_query = xtc_db_query("SELECT language
                                       FROM ".TABLE_ORDERS."
                                      WHERE customers_id = '".(int)$customers_id."'
                                   ORDER BY orders_id DESC
                                      LIMIT 1");
        $order = xtc_db_fetch_array($order_query);
        // a failed read is no customer without orders: the release or the new link stops before anything changes
        if ($order === false) {
          throw new RuntimeException('customers_auth: the last order of the account '.(int)$customers_id.' could not be read');
        }
        // a language removed from the shop would stop every new link; a pack without the texts stops mail_ready()
        if (is_array($order) && self::language_dir((string)$order['language'])) {
          $language = (string)$order['language'];
        }
      }
      return $language;
    }


    private static function language_dir($language) {
      return (CustomersAuthTemplate::valid_language($language)
              && defined('DIR_FS_CATALOG')
              && is_dir(DIR_FS_CATALOG.'lang/'.$language)
              );
    }


    // SHA-256 of a token in the format of the module or false
    private static function token_hash($token) {
      if (!is_string($token) || preg_match('/^[A-Za-z0-9_\-]{43}$/D', $token) !== 1) {
        return false;
      }
      return hash('sha256', $token);
    }


    // stored and compared in lower case, like the other requests
    // expiry of the stored link while link_valid() would take it with its token, 0 otherwise; $customer from
    // CustomersAuthPolicy::customer(), the lock of the account is the caller's
    public static function link_expires($customer) {
      $row_query = xtc_db_query("SELECT token_hash, expires, target_email
                                   FROM ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                                  WHERE customers_id = '".(int)$customer['customers_id']."'
                                    AND request_type = '".self::TYPE_LINK."'");
      // no row gives null, a failed read false
      $row = xtc_db_fetch_array($row_query);
      if ($row === false) {
        throw new RuntimeException('customers_auth: the support link of the account '.(int)$customer['customers_id'].' could not be read');
      }
      if (!is_array($row) || $row['token_hash'] === ''
          || !hash_equals(self::address_key($row['target_email']), self::address_key($customer['customers_email_address']))
          ) {
        return 0;
      }
      $expires = CustomersAuthTime::unix($row['expires']);
      return (($expires >= time()) ? $expires : 0);
    }


    private static function address_key($email_address) {
      return strtolower(trim((string)$email_address));
    }


    // the link is stored already: an exception while the mail is built counts as a mail that did not go out
    private static function mail_link($customers_id, $customer, $token, $expires, $language) {
      try {
        $sent = self::send_mail($customer, $token, $expires, $language);
      } catch (Throwable $e) {
        $sent = false;
      }
      return ($sent ? true : self::discard($customers_id, $token));
    }


    // a link whose mail did not go out is void, so a copy of the mail opens nothing; always false
    private static function discard($customers_id, $token) {
      xtc_db_query("UPDATE ".TABLE_CUSTOMERS_AUTH_REQUESTS."
                       SET token_hash = '',
                           expires = NULL
                     WHERE customers_id = '".(int)$customers_id."'
                       AND request_type = '".self::TYPE_LINK."'
                       AND token_hash = '".hash('sha256', $token)."'", 'db_link', $query_info);
      trigger_error('customers_auth: the support link of the account '.(int)$customers_id.' was not sent, '
                    .($query_info['success'] === true ? 'the link was dropped' : 'the link could not be dropped and holds until it expires'), E_USER_WARNING);
      return self::fail('mail');
    }


    private static function length($text) {
      return (function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text));
    }


    private static function fail($reason) {
      self::$error = $reason;
      return false;
    }


    private static function fail_link() {
      self::$error = 'invalid';
      CustomersAuthLimit::fail('login', 'ip', xtc_get_ip_address(), CustomersAuthLimit::IP_MAX, CustomersAuthLimit::IP_WINDOW, CustomersAuthLimit::IP_PAUSE);
      return false;
    }

  }
