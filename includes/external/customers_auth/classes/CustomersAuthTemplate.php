<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // resolves page and mail templates: template override first, then the module default
  class CustomersAuthTemplate {

    // absolute path of a page template or '' when there is none
    public static function page($name) {
      if (!self::valid_name($name) || !defined('DIR_FS_CATALOG') || !defined('DIR_FS_EXTERNAL')) {
        return '';
      }

      $files = array();
      if (defined('CURRENT_TEMPLATE') && self::valid_template(CURRENT_TEMPLATE)) {
        $files[] = DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/module/customers_auth/'.$name.'.html';
      }
      $files[] = DIR_FS_EXTERNAL.'customers_auth/templates/'.$name.'.html';

      return self::first_file($files);
    }


    // absolute path of a mail template ($type html or txt), english as fallback language, or ''
    public static function mail($name, $language, $type) {
      if (!self::valid_name($name) || ($type !== 'html' && $type !== 'txt') || !defined('DIR_FS_CATALOG') || !defined('DIR_FS_EXTERNAL')) {
        return '';
      }

      $languages = array();
      if (self::valid_language($language)) {
        $languages[] = $language;
      }
      if ($language !== 'english') {
        $languages[] = 'english';
      }

      $files = array();
      foreach ($languages as $lang) {
        if (defined('CURRENT_TEMPLATE') && self::valid_template(CURRENT_TEMPLATE)) {
          $files[] = DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/mail/'.$lang.'/'.$name.'.'.$type;
        }
        $files[] = DIR_FS_EXTERNAL.'customers_auth/mail/'.$lang.'/'.$name.'.'.$type;
      }

      return self::first_file($files);
    }


    // button in the way of the template: a CSS button shows the label itself, a GIF template needs the own GIF with the label in it;
    // $base is the core button that gives look and fallback, $gif the own GIF ('' when the core GIF already shows the label)
    public static function button($base, $gif, $label, $parameters = '', $submit = true) {
      $image = $base;
      if (!function_exists('css_button')
          && $gif != ''
          && self::valid_image($gif)
          && defined('CURRENT_TEMPLATE')
          && self::valid_template(CURRENT_TEMPLATE)
          && isset($_SESSION['language'])
          && self::valid_language($_SESSION['language'])
          && is_file(DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/buttons/'.$_SESSION['language'].'/'.$gif)
          )
      {
        $image = $gif;
      }
      $button = ($submit ? xtc_image_submit($image, $label, $parameters) : xtc_image_button($image, $label, $parameters));
      return (function_exists('css_button') ? self::icon($button, $gif) : $button);
    }


    // a CSS template may give the module buttons own icons in module/customers_auth/button_icons.php,
    // keyed by the name of the GIF; the own icon replaces the one of the core button and stands left
    private static function icon($button, $gif) {
      static $icons = null;
      if ($icons === null) {
        $icons = array();
        if (defined('CURRENT_TEMPLATE') && self::valid_template(CURRENT_TEMPLATE)) {
          $file = DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/module/customers_auth/button_icons.php';
          $list = ((is_file($file) && is_readable($file)) ? include($file) : array());
          $icons = (is_array($list) ? $list : array());
        }
      }

      $key = (self::valid_image($gif) ? substr($gif, 0, -4) : '');
      if ($key == '' || !isset($icons[$key]) || !is_string($icons[$key])) {
        return $button;
      }
      $button = preg_replace('#<span class="cssButtonIcon">.*?</span>#s', '', $button);
      return preg_replace('#(<span class="cssButton [^"]*"[^>]*>)#', '$1<span class="cssButtonIcon">'.str_replace(array('\\', '$'), array('\\\\', '\\$'), $icons[$key]).'</span>', $button, 1);
    }


    // a link around the button, like the core does for buttons without a form; $attributes start with a space
    public static function link_button($href, $base, $gif, $label, $attributes = '') {
      return '<a href="'.$href.'"'.$attributes.'>'.self::button($base, $gif, $label, '', false).'</a>';
    }


    private static function valid_image($image) {
      return (is_string($image) && preg_match('/^[a-z0-9_]+\.gif$/D', $image) === 1);
    }


    private static function valid_name($name) {
      return (is_string($name) && preg_match('/^[a-z0-9_]+$/D', $name) === 1);
    }


    // a folder under lang/ as the language management of the shop allows it (pt-BR as well), no path parts
    public static function valid_language($language) {
      return (is_string($language) && preg_match('/^[A-Za-z0-9_.-]+$/D', $language) === 1 && strpos($language, '..') === false);
    }


    // template folder names come from the shop, this only keeps path parts out
    private static function valid_template($template) {
      return (is_string($template) && preg_match('/^[A-Za-z0-9_\-.]+$/D', $template) === 1 && strpos($template, '..') === false);
    }


    // a file PHP cannot read or without content is no template: Smarty 2 renders the first empty without an error,
    // and an empty mail does not go out
    private static function first_file($files) {
      foreach ($files as $file) {
        if (is_file($file) && is_readable($file)) {
          $content = file_get_contents($file);
          if (is_string($content) && trim($content) !== '') {
            return $file;
          }
        }
      }
      return '';
    }

  }
