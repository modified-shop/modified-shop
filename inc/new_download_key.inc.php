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

/* Called for a row from the order owner's or administrator's download list. */
function xtc_complete_download_key($download_id, $key) {
  if ($key !== null && $key !== '') {
    return $key;
  }
  $download_id = (int)$download_id;
  $new_key = xtc_new_download_key();
  xtc_db_query("UPDATE ".TABLE_ORDERS_PRODUCTS_DOWNLOAD."
                   SET download_key = '".$new_key."'
                 WHERE orders_products_download_id = '".$download_id."'
                   AND (download_key IS NULL OR download_key = '')");
  // A concurrent request might have filled the same empty row first.
  $result = xtc_db_query("SELECT download_key FROM ".TABLE_ORDERS_PRODUCTS_DOWNLOAD."
                           WHERE orders_products_download_id = '".$download_id."'");
  $row = xtc_db_fetch_array($result);
  if (!is_array($row) || empty($row['download_key'])) {
    throw new RuntimeException('Could not store a download key.');
  }
  return $row['download_key'];
}
