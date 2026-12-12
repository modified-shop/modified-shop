<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // security notices by mail: kind and time of the change, never a code, secret or token
  class CustomersAuthNotify {

    private static $types = array('password_changed', 'password_reset', 'totp_added', 'totp_removed', 'recovery_new', 'passkey_added', 'passkey_removed', 'recovery_done', 'recovery_used', 'totp_blocked');


    // true when the mail was sent; a failure never aborts the caller
    public static function send($customers_id, $type) {
      try {
        if (!in_array($type, self::$types, true) || !defined('SEND_EMAILS') || SEND_EMAILS != 'true') {
          return false;
        }

        $customer = CustomersAuthPolicy::customer($customers_id);
        if (!is_array($customer) || trim((string)$customer['customers_email_address']) === '') {
          return false;
        }

        $language = ((isset($_SESSION['language']) && is_string($_SESSION['language'])) ? $_SESSION['language'] : 'english');
        $subject_constant = 'CUSTOMERS_AUTH_MAIL_SUBJECT_'.strtoupper($type);
        $text_constant = 'CUSTOMERS_AUTH_MAIL_TEXT_'.strtoupper($type);
        if (!defined($text_constant)) {
          self::load_language($language);
        }
        if (!defined($subject_constant) || !defined($text_constant)) {
          return false;
        }

        $page = (defined('FILENAME_ACCOUNT_SECURITY') ? FILENAME_ACCOUNT_SECURITY : 'account_security.php');
        $link = ((defined('RUN_MODE_ADMIN') && function_exists('xtc_catalog_href_link'))
                 ? xtc_catalog_href_link($page, '', 'SSL', false)
                 : xtc_href_link($page, '', 'SSL', false));

        $date = date('Y-m-d H:i:s');
        if (!function_exists('xtc_datetime_short') && defined('DIR_FS_INC')) {
          require_once(DIR_FS_INC.'xtc_datetime_short.inc.php');
        }
        if (function_exists('xtc_datetime_short') && defined('DATE_TIME_FORMAT')) {
          $date = xtc_datetime_short($date);
        }

        return CustomersAuthMail::send($customer['customers_email_address'],
                                       trim($customer['customers_firstname'].' '.$customer['customers_lastname']),
                                       constant($subject_constant),
                                       'customers_auth_security_notice',
                                       array(
                                         'NAME' => trim($customer['customers_firstname'].' '.$customer['customers_lastname']),
                                         'TYPE' => $type,
                                         // the text of a used code names the codes that are left
                                         'TYPE_TEXT' => ($type == 'recovery_used' ? sprintf(constant($text_constant), CustomersAuthRecovery::left($customers_id)) : constant($text_constant)),
                                         'DATE' => $date,
                                         'LINK' => $link,
                                       ),
                                       $language
                                       );
      } catch (Throwable $e) {
        return false;
      }
    }


    // the admin does not load the extra language files of the shop
    private static function load_language($language) {
      if (!CustomersAuthTemplate::valid_language($language) || !defined('DIR_FS_CATALOG')) {
        return;
      }
      $file = DIR_FS_CATALOG.'lang/'.$language.'/extra/customers_auth_mail.php';
      // require_once of a file PHP cannot read ends the request
      if (is_file($file) && is_readable($file)) {
        require_once($file);
      }
    }

  }
