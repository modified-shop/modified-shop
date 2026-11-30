<?php
/* -----------------------------------------------------------------------------------------
   $Id: xtc_get_download.inc.php 899 2005-04-29 02:40:57Z hhgag $   

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   by Mario Zanier <webmaster@zanier.at>
   based on:
   (c) 2003	 nextcommerce (xtc_get_download.inc.php,v 1.4 2003/08/25); www.nextcommerce.org
   (c) 2003 XT-Commerce
   
   Released under the GNU General Public License 
   ---------------------------------------------------------------------------------------*/
   
  // include needed functions
  require_once (DIR_FS_INC.'get_content_file_path.inc.php');

  // sends a product attachment only when the customer may see the product and the attachment, the browser gets a new file name
  function xtc_get_download($content_id) {

    $content_query = xtc_db_query("SELECT c1.content_file
                                     FROM ".TABLE_PRODUCTS_CONTENT." c1
                                     JOIN ".TABLE_PRODUCTS." p
                                          ON p.products_id = c1.products_id
                                             AND p.products_status = '1'
                                                 ".PRODUCTS_CONDITIONS_P."
                                    WHERE c1.content_id = '".(int)$content_id."'
                                      AND c1.content_file != ''
                                          ".CONTENT_CONDITIONS_C1);

    if (xtc_db_num_rows($content_query) > 0) {

      $content_data = xtc_db_fetch_array($content_query);

      // older rows may hold a path, only a file in media/products/ is sent and script sources stay on the server
      $filename = get_content_file_path($content_data['content_file'], 'products', 'file');

      if ($filename !== false) {

        // update file counter
        xtc_db_query("UPDATE ".TABLE_PRODUCTS_CONTENT."
                         SET content_read = content_read + 1
                       WHERE content_id = '".(int)$content_id."'");

        // create new filename with timestamp
        $timestamp = str_replace('.','',microtime());
        $timestamp = str_replace(' ','',$timestamp);

        // only a plain extension reaches the header, a stored name may hold quotes or other characters
        $extension = '';
        $suffix = substr((string)strstr($content_data['content_file'], '.'), 1);
        if (preg_match('/^[A-Za-z0-9]{1,10}(\.[A-Za-z0-9]{1,10}){0,2}$/D', $suffix)) {
          $extension = '.'.$suffix;
        } elseif (preg_match('/^[A-Za-z0-9]{1,10}$/D', pathinfo($content_data['content_file'], PATHINFO_EXTENSION))) {
          $extension = '.'.pathinfo($content_data['content_file'], PATHINFO_EXTENSION);
        }

        header("Content-type: application/force-download");
        header("Content-Disposition: attachment; filename=\"".$timestamp.$extension."\"");
        readfile($filename);
        exit();
      }
    }
  }
?>