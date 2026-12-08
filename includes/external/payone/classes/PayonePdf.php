<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

class PayonePdf {

  public static function customerId() {
    if (!isset($_SESSION['customer_id'])
        || (!is_int($_SESSION['customer_id']) && !is_string($_SESSION['customer_id']))
        || !ctype_digit((string)$_SESSION['customer_id'])
        )
    {
      return 0;
    }

    return (int)$_SESSION['customer_id'];
  }


  public static function download($url, $file, $userpwd = '') {
    if (!is_string($url) || strncasecmp($url, 'https://', 8) !== 0 || !function_exists('curl_init')) {
      return false;
    }

    $directory = realpath(dirname($file));
    if ($directory === false || !is_writable($directory)) {
      return false;
    }

    $temp = @tempnam($directory, 'payone_pdf_');
    if ($temp === false) {
      return false;
    }

    $fp = (dirname($temp) === $directory ? @fopen($temp, 'wb') : false);
    if ($fp === false) {
      @unlink($temp);
      return false;
    }

    $ch = curl_init();
    $success = false;
    $expected_size = -1;
    if ($ch !== false) {
      curl_setopt($ch, CURLOPT_URL, $url);
      curl_setopt($ch, CURLOPT_FILE, $fp);
      if ($userpwd !== '') {
        curl_setopt($ch, CURLOPT_USERPWD, $userpwd);
      }
      curl_setopt($ch, CURLOPT_TIMEOUT, 5);
      $success = (curl_exec($ch) === true && curl_getinfo($ch, CURLINFO_HTTP_CODE) == 200);
      $expected_size = curl_getinfo($ch, CURLINFO_CONTENT_LENGTH_DOWNLOAD);
      // BOF - Close the cURL resource on PHP versions < 8.0
      if (PHP_VERSION_ID < 80000) {
        curl_close($ch);
      }
      // EOF - Close the cURL resource on PHP versions < 8.0
    }

    $flushed = fflush($fp);
    $stat = fstat($fp);
    $closed = fclose($fp);
    if ($success && $flushed && $closed
        && $stat !== false && ($expected_size < 0 || $stat['size'] == $expected_size)
        && self::isValid($temp) && @rename($temp, $file)
        )
    {
      return true;
    }

    @unlink($temp);
    return false;
  }


  public static function isValid($file) {
    $fp = self::open($file);
    if ($fp === false) {
      return false;
    }

    fclose($fp);
    return true;
  }


  public static function open($file) {
    if (!is_file($file)) {
      return false;
    }

    $fp = @fopen($file, 'rb');
    if ($fp === false) {
      return false;
    }

    $stat = fstat($fp);
    if ($stat !== false
        && $stat['size'] > 14
        && preg_match('/\A%PDF-[0-9]\.[0-9][\r\n]\z/', fread($fp, 9))
        && fseek($fp, max(0, $stat['size'] - 1024)) === 0
        && preg_match('/(?:\r\n|\r|\n)%%EOF[\x00\x09\x0A\x0C\x0D\x20]*\z/', fread($fp, min(1024, $stat['size'])))
        && rewind($fp)
        )
    {
      return $fp;
    }

    fclose($fp);
    return false;
  }
}
