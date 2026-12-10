<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  class CustomersAuthMail {

    // the texts of lang/<language>/extra/customers_auth_mail.php by constant name, without defining them:
    // a constant keeps the language of the first mail, one request can send mails in several languages
    public static function texts($language) {
      static $texts = array();
      if (!is_string($language) || preg_match('/^[a-z0-9_]+$/D', $language) !== 1 || !defined('DIR_FS_CATALOG')) {
        return array();
      }
      if (!isset($texts[$language])) {
        $texts[$language] = array();
        $file = DIR_FS_CATALOG.'lang/'.$language.'/extra/customers_auth_mail.php';
        $content = (is_file($file) ? file_get_contents($file) : false);
        if (is_string($content) && preg_match_all('/define\(\'(CUSTOMERS_AUTH_MAIL_[A-Z0-9_]+)\',\s*\'((?:[^\'\\\\]|\\\\.)*)\'\)/', $content, $matches, PREG_SET_ORDER)) {
          foreach ($matches as $match) {
            $texts[$language][$match[1]] = strtr($match[2], array('\\\\' => '\\', '\\\'' => '\''));
          }
        }
      }
      return $texts[$language];
    }


    // false without a template or when the mail cannot be sent
    public static function send($to_email, $to_name, $subject, $template, $vars = array(), $language = '') {
      if (!is_string($to_email) || trim($to_email) === '' || !class_exists('Smarty')) {
        return false;
      }

      if (!is_string($language) || $language === '') {
        $language = ((isset($_SESSION['language']) && is_string($_SESSION['language'])) ? $_SESSION['language'] : 'english');
      }

      $html_file = CustomersAuthTemplate::mail($template, $language, 'html');
      $txt_file = CustomersAuthTemplate::mail($template, $language, 'txt');
      if ($html_file === '' || $txt_file === '') {
        return false;
      }

      $smarty = new Smarty();
      if (defined('RUN_MODE_ADMIN')) {
        $smarty->template_dir = DIR_FS_CATALOG.'templates';
        $smarty->compile_dir = DIR_FS_CATALOG.'templates_c';
        $smarty->config_dir = DIR_FS_CATALOG.'lang';
      }
      $smarty->caching = 0;
      $smarty->assign('language', $language);
      $smarty->assign('tpl_path', HTTP_SERVER.DIR_WS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/');
      $smarty->assign('logo_path', HTTP_SERVER.DIR_WS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/img/');
      if (is_array($vars)) {
        foreach ($vars as $key => $value) {
          $smarty->assign((string)$key, $value);
        }
      }

      try {
        $html_mail = $smarty->fetch($html_file);
        $txt_mail = $smarty->fetch($txt_file);
      } catch (Throwable $e) {
        return false;
      }

      if (!function_exists('xtc_php_mail')) {
        require_once(DIR_FS_INC.'xtc_php_mail.inc.php');
      }

      // the mailer takes the language of the session for its signature, so the session has the language of the mail meanwhile
      $session_language = self::use_language($language);
      if ($session_language === null) {
        return false;
      }
      try {
        $sent = (xtc_php_mail(EMAIL_SUPPORT_ADDRESS,
                              EMAIL_SUPPORT_NAME,
                              $to_email,
                              (string)$to_name,
                              '',
                              EMAIL_SUPPORT_REPLY_ADDRESS,
                              EMAIL_SUPPORT_REPLY_ADDRESS_NAME,
                              '',
                              '',
                              (string)$subject,
                              $html_mail,
                              $txt_mail,
                              1
                              ) === true);
      } catch (Throwable $e) {
        // an exception of the mailer is a mail that did not go out, so the caller drops its link or code
        $sent = false;
      }
      self::restore_language($session_language);
      return $sent;
    }


    // sets the language values of the session to $language; the old values, false when nothing changed,
    // null when the row could not be read: the mail would get the signature of another language
    private static function use_language($language) {
      if (isset($_SESSION['language']) && $_SESSION['language'] === $language) {
        return false;
      }
      $language_query = xtc_db_query("SELECT languages_id, code, language_charset
                                        FROM ".TABLE_LANGUAGES."
                                       WHERE directory = '".xtc_db_input($language)."'");
      $row = xtc_db_fetch_array($language_query);
      if ($row === false) {
        return null;
      }
      if (!is_array($row)) {
        return false;
      }
      $old = array('main' => (isset($GLOBALS['main']) ? $GLOBALS['main'] : null));
      foreach (array('language', 'language_charset', 'language_code', 'languages_id') as $key) {
        $old[$key] = (isset($_SESSION[$key]) ? $_SESSION[$key] : null);
      }
      $_SESSION['language'] = $language;
      $_SESSION['language_charset'] = $row['language_charset'];
      $_SESSION['language_code'] = $row['code'];
      $_SESSION['languages_id'] = $row['languages_id'];
      return $old;
    }


    private static function restore_language($old) {
      if (!is_array($old)) {
        return;
      }
      foreach (array('language', 'language_charset', 'language_code', 'languages_id') as $key) {
        if ($old[$key] === null) {
          unset($_SESSION[$key]);
        } else {
          $_SESSION[$key] = $old[$key];
        }
      }
      // the mailer makes a main object in the language of the mail when the request has none
      $GLOBALS['main'] = $old['main'];
    }

  }
