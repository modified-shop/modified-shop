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

      return (xtc_php_mail(EMAIL_SUPPORT_ADDRESS,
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
    }

  }
