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
   *
   * @param mixed $value
   * @return string
   */
  function admin_gate_password($value) {
    if (!is_string($value)) {
      return '';
    }

    if ($value !== '' && preg_match('//u', $value) !== 1) {
      if (function_exists('iconv')) {
        $value = iconv('ISO-8859-15', 'UTF-8', $value);
      } elseif (function_exists('mb_convert_encoding')) {
        $value = mb_convert_encoding($value, 'UTF-8', 'ISO-8859-15');
      } else {
        $value = utf8_encode($value);
      }
    }

    return (string)$value;
  }
