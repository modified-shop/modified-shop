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
      if (!CustomersAuthTemplate::valid_language($language) || !defined('DIR_FS_CATALOG')) {
        return array();
      }
      if (!isset($texts[$language])) {
        $texts[$language] = array();
        $file = DIR_FS_CATALOG.'lang/'.$language.'/extra/customers_auth_mail.php';
        $content = ((is_file($file) && is_readable($file)) ? file_get_contents($file) : false);
        if (is_string($content)) {
          // define(<name>, <value>) of string literals in either quotes, a value may be joined with '.'
          $tokens = self::tokens($content);
          for ($i = 0, $n = count($tokens); $i + 3 < $n; $i++) {
            // a variable, a method or a function of that name is no call of define()
            if (strtolower($tokens[$i]) !== 'define' || ($i > 0 && in_array(strtolower($tokens[$i - 1]), array('$', '>', ':', 'function'), true))
                || $tokens[$i + 1] !== '(' || !self::is_literal($tokens[$i + 2]) || $tokens[$i + 3] !== ','
                )
            {
              continue;
            }
            $value = '';
            $j = $i + 3;
            do {
              $j++;
              if (!isset($tokens[$j]) || !self::is_literal($tokens[$j])) {
                continue 2;
              }
              $value .= self::literal($tokens[$j]);
              $j++;
            } while (isset($tokens[$j]) && $tokens[$j] === '.');
            $name = self::literal($tokens[$i + 2]);
            if (isset($tokens[$j]) && $tokens[$j] === ')' && strpos($name, 'CUSTOMERS_AUTH_MAIL_') === 0) {
              $texts[$language][$name] = $value;
            }
          }
        }
      }
      return $texts[$language];
    }


    // the parts of PHP code that matter here: strings in either quotes, names and single characters, without the
    // comments; no tokenizer, a shop may run without it
    private static function tokens($content) {
      if (preg_match_all('~\'(?:[^\'\\\\]|\\\\.)*+\'|"(?:[^"\\\\]|\\\\.)*+"|/\*.*?\*/|(?://|#)[^\r\n]*+|[A-Za-z_\x80-\xff][A-Za-z0-9_\x80-\xff]*+|\S~s', $content, $matches) === false) {
        return array();
      }
      $tokens = array();
      foreach ($matches[0] as $token) {
        if ($token[0] !== '#' && strpos($token, '//') !== 0 && strpos($token, '/*') !== 0) {
          $tokens[] = $token;
        }
      }
      return $tokens;
    }


    // a whole string without variables: single quotes always, double quotes without $name, ${ or {$ outside an escape
    private static function is_literal($token) {
      $quote = $token[0];
      if (($quote !== '\'' && $quote !== '"') || strlen($token) < 2 || substr($token, -1) !== $quote) {
        return false;
      }
      return ($quote === '\'' || preg_match('/\$[A-Za-z_\x80-\xff{]|\{\$/', preg_replace('/\\\\./s', '', substr($token, 1, -1))) !== 1);
    }


    // the value of a PHP string literal without variables
    private static function literal($token) {
      $body = substr($token, 1, -1);
      if ($token[0] === '\'') {
        return strtr($body, array('\\\\' => '\\', '\\\'' => '\''));
      }
      return preg_replace_callback('/\\\\(?:([nrtvef\\\\$"])|([0-7]{1,3})|x([0-9A-Fa-f]{1,2})|u\{([0-9A-Fa-f]+)\})/', function ($m) {
        if ($m[1] !== '') {
          $escapes = array('n' => "\n", 'r' => "\r", 't' => "\t", 'v' => "\v", 'e' => "\e", 'f' => "\f", '\\' => '\\', '$' => '$', '"' => '"');
          return $escapes[$m[1]];
        }
        if ($m[2] !== '') {
          return chr(octdec($m[2]) & 255);
        }
        if ($m[3] !== '') {
          return chr(hexdec($m[3]));
        }
        return html_entity_decode('&#x'.$m[4].';', ENT_QUOTES, 'UTF-8');
      }, $body);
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
      // Smarty 2 returns an empty text for a template it could not read; with the signature of the shop the mailer would still send
      if (!is_string($html_mail) || trim($html_mail) === '' || !is_string($txt_mail) || trim($txt_mail) === '') {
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


    // true while a mail in $language can get its language values: the session has them, or the row of the shop was read
    // (also when it has none, the session language stays then). A caller that changes something before the mail checks
    // this first; the row is kept for the request, so the mail reads nothing again
    public static function language_ready($language) {
      return ((isset($_SESSION['language']) && $_SESSION['language'] === $language) || self::language_row($language) !== null);
    }


    // the row of $language in the languages of the shop, false when there is none, null when it could not be read
    private static function language_row($language) {
      static $rows = array();
      if (!is_string($language)) {
        return false;
      }
      if (!array_key_exists($language, $rows)) {
        $language_query = xtc_db_query("SELECT languages_id, code, language_charset
                                          FROM ".TABLE_LANGUAGES."
                                         WHERE directory = '".xtc_db_input($language)."'");
        $row = xtc_db_fetch_array($language_query);
        // a failed read is not kept, the next mail reads again
        if ($row === false) {
          return null;
        }
        $rows[$language] = (is_array($row) ? $row : false);
      }
      return $rows[$language];
    }


    // sets the language values of the session to $language; the old values, false when nothing changed,
    // null when the row could not be read: the mail would get the signature of another language
    private static function use_language($language) {
      if (isset($_SESSION['language']) && $_SESSION['language'] === $language) {
        return false;
      }
      $row = self::language_row($language);
      if ($row === null) {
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
