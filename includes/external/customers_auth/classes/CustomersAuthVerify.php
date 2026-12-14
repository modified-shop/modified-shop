<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // resend of the confirmation mail from the account page, same rules as create_account.php (action verify_resend)
  // every statement is atomic on its own, there are no transactions
  class CustomersAuthVerify {

    // 60 seconds between two mails, 5 mails until 15 minutes pass without one
    const GAP = 60;
    const MAX = 5;
    const WINDOW = 900;


    // the shop asks for the confirmation and can send the mail
    public static function enabled() {
      return (defined('ACCOUNT_EMAIL_VERIFY')
              && in_array(ACCOUNT_EMAIL_VERIFY, array('optional', 'required'), true)
              && defined('SEND_EMAILS') && SEND_EMAILS == 'true'
              );
    }


    // true when the address of the regular account waits for its confirmation
    public static function pending($customers_id) {
      if (!self::enabled()) {
        return false;
      }
      $check_query = xtc_db_query("SELECT customers_id
                                     FROM ".TABLE_CUSTOMERS."
                                    WHERE customers_id = '".(int)$customers_id."'
                                      AND account_type = '0'
                                      AND customers_email_verified IS NULL
                                      AND customers_email_verify_key != ''");
      return is_array(xtc_db_fetch_array($check_query));
    }


    // true when a mail was sent; the caller shows the same answer either way
    // $password_time must be the password version of the session, like in the core
    public static function resend($customers_id, $password_time) {
      $customers_id = (int)$customers_id;
      $password_time = (int)$password_time;
      if ($customers_id < 1 || !self::enabled()) {
        return false;
      }

      $check_query = xtc_db_query("SELECT customers_email_address
                                     FROM ".TABLE_CUSTOMERS."
                                    WHERE customers_id = '".$customers_id."'
                                      AND account_type = '0'
                                      AND customers_email_verified IS NULL
                                      AND customers_email_verify_key != ''
                                      AND customers_password_time = '".$password_time."'");
      $check_customer = xtc_db_fetch_array($check_query);
      if (!is_array($check_customer)) {
        return false;
      }

      if (!function_exists('xtc_random_charcode') && defined('DIR_FS_INC')) {
        require_once(DIR_FS_INC.'xtc_random_charcode.inc.php');
      }
      if (!function_exists('send_email_verify_mail') && defined('DIR_FS_INC')) {
        require_once(DIR_FS_INC.'send_email_verify_mail.inc.php');
      }
      $valid_time = (defined('EMAIL_VERIFY_VALID_TIME') ? EMAIL_VERIFY_VALID_TIME : 24 * 60 * 60);
      $email_token = xtc_random_charcode(32);

      $min_gap = date('Y-m-d H:i:s', time() - self::GAP);
      $count_reset = date('Y-m-d H:i:s', time() - self::WINDOW);
      $reset_expr = "(customers_email_verify_time IS NULL OR customers_email_verify_time <= '".$count_reset."')";

      // customers_email_verify_count comes first, MySQL evaluates the assignments left to right
      xtc_db_query("UPDATE ".TABLE_CUSTOMERS."
                       SET customers_email_verify_count = IF(".$reset_expr.", 1, customers_email_verify_count + 1),
                           customers_email_verify_key = '".xtc_db_input(hash('sha256', $email_token))."',
                           customers_email_verify_time = '".date('Y-m-d H:i:s')."'
                     WHERE customers_id = '".$customers_id."'
                       AND account_type = '0'
                       AND customers_email_verified IS NULL
                       AND customers_email_verify_key != ''
                       AND customers_password_time = '".$password_time."'
                       AND (customers_email_verify_time IS NULL OR customers_email_verify_time <= '".$min_gap."')
                       AND (".$reset_expr." OR customers_email_verify_count < ".self::MAX.")", 'db_link', $query_info);
      if ($query_info['affected_rows'] !== 1) {
        return false;
      }

      // false when the mailer refused the mail; a helper without a result counts as sent
      return (send_email_verify_mail($customers_id, $check_customer['customers_email_address'], $email_token, $valid_time) !== false);
    }
  }
