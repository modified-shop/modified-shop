<?php
  defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

  ## Payone
  if (isset($_GET['subaction']) 
      && $_GET['subaction'] == 'payoneaction'
      ) 
  {
    include (DIR_FS_EXTERNAL.'payone/modules/orders_payone_action.php');
    // without the session lock the message is on this page, a redirect would lose it
    if (!isset($payone_action_busy)) {
      xtc_redirect(xtc_href_link(FILENAME_ORDERS, xtc_get_all_get_params(array('action', 'subaction')).'action=edit'));
    }
    // the order list of this answer builds its links from these
    unset($_GET['action'], $_GET['subaction']);
  }
?>