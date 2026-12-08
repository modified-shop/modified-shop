<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

function get_payone_pdf() {
  global $session_started;

  header('Cache-Control: private, no-store');
  header('X-Content-Type-Options: nosniff');

  if (empty($session_started) || !defined('SQL_CACHEDIR') || !defined('DIR_FS_EXTERNAL')) {
    header('HTTP/1.1 404 Not Found');
    exit();
  }

  require_once(DIR_FS_EXTERNAL.'payone/classes/PayonePdf.php');
  $customer_id = PayonePdf::customerId();
  $doc = (isset($_GET['doc']) ? $_GET['doc'] : '');
  $filename = '';

  if ($customer_id > 0 && $doc === 'contract') {
    $key = (isset($_GET['key']) && is_string($_GET['key']) ? $_GET['key'] : '');
    if (preg_match('/\A[a-f0-9]{32}\z/', $key)
        && isset($_SESSION['payone_installment']['contracts'][$key]['customer_id'], $_SESSION['payone_installment']['contracts'][$key]['filename'])
        && $_SESSION['payone_installment']['contracts'][$key]['customer_id'] === $customer_id
        && preg_match('/\Acontract_[a-f0-9]{64}\.pdf\z/', $_SESSION['payone_installment']['contracts'][$key]['filename'])
        )
    {
      $filename = $_SESSION['payone_installment']['contracts'][$key]['filename'];
    }
  } elseif ($customer_id > 0 && $doc === 'sepa_mandate'
            && isset($_SESSION['payone_elv_sepa_mandate_customer_id'])
            && $_SESSION['payone_elv_sepa_mandate_customer_id'] === $customer_id
            )
  {
    $filename = 'sepa_mandate.pdf';
  }

  $fp = ($filename !== '' ? PayonePdf::open(SQL_CACHEDIR.$filename) : false);
  if ($fp === false) {
    header('HTTP/1.1 404 Not Found');
    exit();
  }

  // Drop the gzip buffer so Content-Length matches the body.
  while (ob_get_level() > 0 && @ob_end_clean()) {
  }

  $stat = fstat($fp);
  header('Content-Type: application/pdf');
  header('Content-Disposition: attachment; filename="'.$filename.'"');
  header('Content-Length: '.$stat['size']);
  fpassthru($fp);
  fclose($fp);
  exit();
}
