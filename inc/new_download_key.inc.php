<?php
/* modified eCommerce Shopsoftware. Released under the GNU General Public License. */

function xtc_new_download_key() {
  if (function_exists('random_bytes')) {
    return bin2hex(random_bytes(16));
  }
  if (function_exists('openssl_random_pseudo_bytes')) {
    $strong = false;
    $bytes = openssl_random_pseudo_bytes(16, $strong);
    if ($strong && is_string($bytes) && strlen($bytes) === 16) {
      return bin2hex($bytes);
    }
  }
  $fp = @fopen('/dev/urandom', 'rb');
  if ($fp !== false) {
    $bytes = fread($fp, 16);
    fclose($fp);
    if (is_string($bytes) && strlen($bytes) === 16) {
      return bin2hex($bytes);
    }
  }
  throw new RuntimeException('No secure random source for the download key.');
}
