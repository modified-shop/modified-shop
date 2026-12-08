<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  require_once(DIR_FS_INC.'xtc_remove_active_content.inc.php');

  /**
   * clean_html_output()
   *
   * a stored text for HTML output: active content is removed only here,
   * so the stored value stays usable as a key, e.g. the tax description
   *
   * @param string $value
   * @param int $max_length characters the text may have where it is stored again, e.g. as title of an order total
   * @return string
   */
  function clean_html_output($value, $max_length = 0) {
    if (!is_string($value)) {
      return $value;
    }
    if (strpos($value, '<') !== false && !xtc_remove_active_content_available()) {
      // the encoded text is longer, so it ends at the limit as well
      $value = encode_htmlspecialchars($value);
      return (($max_length > 0) ? xtc_remove_active_content_cut($value, (int)$max_length) : $value);
    }

    $removed = false;

    // with $max_length a text that would be longer loses its tags instead of being cut off by the column,
    // and a text that is still too long, also one without tags, ends at the limit
    return xtc_remove_active_content_keep($value, $removed, (int)$max_length);
  }

  // characters as the database counts them
  function clean_html_output_length($value) {
    return xtc_remove_active_content_length($value);
  }
  function clean_stored_order_total_title($title, $class) {
    return (($class === 'ot_tax' || $class === 'ot_coupon') ? clean_html_output($title) : $title);
  }

  function security_output_attribute($value) {
    $charset = (function_exists('get_default_encoding')
                ? get_default_encoding('')
                : (isset($_SESSION['language_charset']) ? $_SESSION['language_charset'] : ENCODE_DEFAULT_CHARSET));
    $flags = ENT_QUOTES | (defined('ENT_HTML5') ? ENT_HTML5 : 0);
    return htmlspecialchars((string)$value, $flags, $charset, false);
  }
?>
