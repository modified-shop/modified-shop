<?php
  defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

  if (defined('MODULE_SHIPCLOUD_STATUS') && MODULE_SHIPCLOUD_STATUS == 'True') {
    if (isset($_GET['subaction'])) {
      switch ($_GET['subaction']) {
        case 'inserttracking':
          $oID = (int)$_GET['oID'];
          require_once(DIR_FS_EXTERNAL.'shipcloud/class.shipcloud.php');
          $shipcloud = new shipcloud($oID);
          $shipcloud->create_label($_POST);
          xtc_redirect(xtc_href_link(FILENAME_ORDERS, xtc_get_all_get_params(array('action','subaction')).'action=edit'));              
          break;
        
        case 'deletetracking':
          $tracking_id = (int)$_GET['tID'];
          // DHL removes its entries with the same subaction: only a shipcloud entry of this order is taken here
          $tracking_query = xtc_db_query("SELECT tracking_id
                                            FROM ".TABLE_ORDERS_TRACKING."
                                           WHERE tracking_id = '".$tracking_id."'
                                             AND orders_id = '".(int)$oID."'
                                             AND external = '1'
                                             AND sc_id != ''");
          if (xtc_db_num_rows($tracking_query) != 1) {
            break;
          }
          require_once(DIR_FS_EXTERNAL.'shipcloud/class.shipcloud.php');
          $shipcloud = new shipcloud($oID);
          // keep the entry as long as the shipment may still exist at shipcloud
          if ($shipcloud->delete_label($tracking_id) === true) {
            xtc_db_query("DELETE FROM ".TABLE_ORDERS_TRACKING." WHERE tracking_id = '".$tracking_id."'");
          } else {
            // a language pack without this text gets the English one
            defined('TEXT_DELETE_SHIPMENT_ERROR') OR define('TEXT_DELETE_SHIPMENT_ERROR', 'shipcloud Label could not be deleted, the shipment has been kept. After the carrier\'s cutoff time a label can no longer be deleted.');
            $messageStack->add_session(TEXT_DELETE_SHIPMENT_ERROR, 'warning');
          }
          xtc_redirect(xtc_href_link(FILENAME_ORDERS, xtc_get_all_get_params(array('action','subaction')).'action=edit'));
          break;
      }
    }
  }
?>