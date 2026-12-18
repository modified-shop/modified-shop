<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  /**
   * The module form posts in the charset of the admin, ISO-8859-15 in older shops,
   * the prompt always in UTF-8. Both are hashed and checked in UTF-8.
   * The form names its charset: the bytes of an ISO-8859-15 password can be valid UTF-8 as well.
   *
   * @param mixed $value
   * @param string $charset of the form
   * @return string
   */
  function admin_gate_password($value, $charset = 'utf-8') {
    if (!is_string($value)) {
      return '';
    }

    if ($value !== '' && !in_array(strtolower((string)$charset), array('utf-8', 'utf8'), true)) {
      if (function_exists('iconv')) {
        $value = iconv($charset, 'UTF-8', $value);
      } elseif (function_exists('mb_convert_encoding')) {
        $value = mb_convert_encoding($value, 'UTF-8', $charset);
      } else {
        $value = utf8_encode($value);
      }
    }

    return (string)$value;
  }
