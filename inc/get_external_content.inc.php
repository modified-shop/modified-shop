<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware - community made shopping
   http://www.modified-shop.org

   Copyright (c) 2009 - 2012 modified eCommerce Shopsoftware
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/
  
  
  function get_external_content($url, $timeout='3', $rss=true) {
    $data = '';
    // BOF: PHP before 5.6 needs cURL for verified HTTPS fallback.
    $verified_stream = stripos($url, 'https://') !== 0 || version_compare(PHP_VERSION, '5.6.0', '>=');
    // EOF: PHP before 5.6 needs cURL for verified HTTPS fallback.

    if (function_exists('curl_version') && is_array(curl_version())) {
      $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
            curl_setopt($ch, CURLOPT_HEADER, FALSE);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, TRUE);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
      
      $data = curl_exec($ch);
      curl_close($ch);

      if ($data && !check_valid_xml($data, $rss)) {
        $data = '';
      }
    }
    
    if ($verified_stream && $data == '' && function_exists('file_get_contents')) {
      $opts = array('http' => array('method' => "GET", 'header' => "Content-Type: text/html; charset=UTF-8", 'timeout' => $timeout), 'ssl' => array('verify_peer' => true, 'verify_peer_name' => true));
      $context = stream_context_create($opts); 
      $data = @file_get_contents($url, false, $context);

      if ($data && !check_valid_xml($data, $rss)) {
        $data = '';
      }
    }
    
    if ($verified_stream && $data == '' && function_exists('fopen')) {
      ini_set('default_socket_timeout', $timeout);  
      $fp = @fopen($url, 'r', false, stream_context_create(array('ssl' => array('verify_peer' => true, 'verify_peer_name' => true))));
      if (is_resource($fp)) {
        $data = @stream_get_contents($fp);
        fclose($fp);
      }

      if ($data && !check_valid_xml($data, $rss)) {
        $data = '';
      }
    }
        
    return $data;
  }
  
  function check_valid_xml($data, $rss) {
    if (!$rss) {
      return true;
    }

    // BOF: Do not load external declarations while checking XML from a remote server.
    if (!is_string($data) || strpos($data, "\0") !== false || stripos($data, '<!DOCTYPE') !== false) {
      return false;
    }

    if (!defined('LIBXML_NONET')) {
      return false;
    }

    if (function_exists('simplexml_load_string')) {
      return @simplexml_load_string($data, 'SimpleXMLElement', LIBXML_NONET) !== false;
    }

    if (class_exists('DOMDocument')) {
      $xml = new DOMDocument();
      return @$xml->loadXML($data, LIBXML_NONET);
    }

    return false;
    // EOF: Do not load external declarations while checking XML from a remote server.
  }
?>