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

  // send only attachments of visible products and allowed customer groups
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
      $filename = get_content_file_path($content_data['content_file'], 'products', 'file');

      if ($filename !== false) {
        xtc_db_query("UPDATE ".TABLE_PRODUCTS_CONTENT."
                         SET content_read = content_read + 1
                       WHERE content_id = '".(int)$content_id."'");

        // create a browser filename without changing the original file
        $timestamp = str_replace(array('.', ' '), '', microtime());
        $extension = '';
        $suffix = substr((string)strstr($content_data['content_file'], '.'), 1);
        if (preg_match('/^[A-Za-z0-9]{1,10}(\.[A-Za-z0-9]{1,10}){0,2}$/D', $suffix)) {
          $extension = '.'.$suffix;
        } else {
          $suffix = pathinfo($content_data['content_file'], PATHINFO_EXTENSION);
          if (preg_match('/^[A-Za-z0-9]{1,10}$/D', $suffix)) {
            $extension = '.'.$suffix;
          }
        }

        header("Content-type: application/force-download");
        header("Content-Disposition: attachment; filename=\"".$timestamp.$extension."\"");
        readfile($filename);
        exit();
      }
    }
  }
?>