<?php
/* -----------------------------------------------------------------------------------------
   modified eCommerce Shopsoftware
   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  function xtc_password_uses_raw_bcrypt() {
    return PASSWORD_DEFAULT === PASSWORD_BCRYPT && (!defined('PASSWORD_HMAC') || PASSWORD_HMAC == '');
  }

  function xtc_password_maximum() {
    $maximum = defined('ENTRY_PASSWORD_MAX_LENGTH') ? (int)ENTRY_PASSWORD_MAX_LENGTH : 0;
    return $maximum > 0 ? $maximum : 72;
  }

  function xtc_password_as_utf8($password) {
    $charset = isset($_SESSION['language_charset']) && is_string($_SESSION['language_charset'])
               ? strtoupper(trim($_SESSION['language_charset']))
               : (defined('CHARSET') ? strtoupper(CHARSET) : 'UTF-8');
    if (in_array($charset, array('ISO-8859-1', 'ISO-8859-15', 'WINDOWS-1252'), true)) {
      if (function_exists('mb_convert_encoding')) {
        return mb_convert_encoding($password, 'UTF-8', $charset);
      }
      // BOF: mbstring was optional before modified-shop 3.0.
      if (function_exists('iconv')) {
        return @iconv($charset, 'UTF-8', $password);
      }
      return preg_match('/^[\x00-\x7F]*$/D', $password) ? $password : false;
      // EOF: mbstring was optional before modified-shop 3.0.
    }
    return preg_match('//u', $password) ? $password : false;
  }

  function xtc_password_error_text($name) {
    if (defined($name)) {
      return constant($name);
    }

    // Also used by an existing installer or language pack that predates the new messages.
    $german = isset($_SESSION['language']) && $_SESSION['language'] == 'german';
    switch ($name) {
      case 'ENTRY_PASSWORD_ERROR_MAX_LENGTH':
        return $german ? 'Ihr Passwort darf aus h&ouml;chstens %s Zeichen bestehen.' : 'Your password must not exceed %s characters.';
      case 'ENTRY_PASSWORD_ERROR_BCRYPT_LENGTH':
        return $german ? 'Ihr Passwort &uuml;berschreitet die 72-Byte-Grenze von bcrypt.' : 'Your password exceeds the 72-byte limit of bcrypt.';
      default:
        return $german ? 'Ihr Passwort enth&auml;lt ung&uuml;ltige Zeichen.' : 'Your password contains invalid characters.';
    }
  }

  function xtc_password_length_errors($password, &$utf8 = null) {
    $utf8 = is_string($password) ? xtc_password_as_utf8($password) : false;
    if ($utf8 === false || (xtc_password_uses_raw_bcrypt() && strpos($password, "\0") !== false)) {
      $utf8 = false;
      return array('invalid_chars' => xtc_password_error_text('ENTRY_PASSWORD_ERROR_INVALID_CHAR'));
    }

    // A validated UTF-8 string has one leading byte per character.
    $length = strlen(preg_replace('/[\x80-\xBF]/', '', $utf8));
    $maximum = xtc_password_maximum();
    $errors = array();
    if ($length < ENTRY_PASSWORD_MIN_LENGTH) {
      $errors['min_length'] = ENTRY_PASSWORD_ERROR;
    }
    if ($maximum > 0 && $length > $maximum) {
      $errors['max_length'] = sprintf(xtc_password_error_text('ENTRY_PASSWORD_ERROR_MAX_LENGTH'), $maximum);
    }
    if (xtc_password_uses_raw_bcrypt() && strlen($password) > 72) {
      $errors['bcrypt_max_bytes'] = xtc_password_error_text('ENTRY_PASSWORD_ERROR_BCRYPT_LENGTH');
    }
    return $errors;
  }
