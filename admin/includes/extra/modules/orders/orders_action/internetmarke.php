<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

  if (defined('MODULE_INTERNETMARKE_STATUS') && MODULE_INTERNETMARKE_STATUS == 'true') {
    if (isset($_GET['subaction'])) {
      switch ($_GET['subaction']) {
        case 'im_insert':
          $oID = (int)$_GET['oID'];
          require_once(DIR_FS_EXTERNAL.'internetmarke/internetmarke.php');
          $internetmarke = new mod_internetmarke($oID);
          if ($internetmarke->getError() === false) {
            $internetmarke->createLabel($_POST);
          }
          xtc_redirect(xtc_href_link(FILENAME_ORDERS, xtc_get_all_get_params(array('action','subaction')).'action=edit'));              
          break;

        case 'im_download':
          $imID = (int)$_GET['imID'];
          $oID = (int)$_GET['oID'];
          require_once(DIR_FS_EXTERNAL.'internetmarke/internetmarke.php');
          $internetmarke = new mod_internetmarke($oID);
          if ($internetmarke->getError() === false) {
            $internetmarke->getLabel($imID);
          }
          xtc_redirect(xtc_href_link(FILENAME_ORDERS, xtc_get_all_get_params(array('action','subaction')).'action=edit'));
          break;
       
        case 'im_delete':
          if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $id_options = array('options' => array('min_range' => 1));
            $tracking_id = filter_var($_GET['tID'] ?? null, FILTER_VALIDATE_INT, $id_options);
            $oID = filter_var($_GET['oID'] ?? null, FILTER_VALIDATE_INT, $id_options);
            $deleted = false;
            if ($tracking_id !== false && $oID !== false) {
              $delete_query = xtc_db_query("DELETE FROM ".TABLE_ORDERS_TRACKING."
                                                  WHERE tracking_id = '".$tracking_id."'
                                                    AND orders_id = '".$oID."'
                                                    AND external = 1
                                                    AND im_orders_id > 0");
              $deleted = ($delete_query !== false && xtc_db_affected_rows() === 1);
            }

            if ($deleted) {
              $messageStack->add_session(TEXT_IM_LABEL_DELETED, 'success');
            } elseif (defined('TEXT_IM_LABEL_TRACKING_DELETE_ERROR')) {
              $messageStack->add_session(TEXT_IM_LABEL_TRACKING_DELETE_ERROR, 'warning');
            }
          }
          xtc_redirect(xtc_href_link(FILENAME_ORDERS, xtc_get_all_get_params(array('action', 'subaction', 'tID')).'action=edit'));
          break;
      }
    }
  }
?>