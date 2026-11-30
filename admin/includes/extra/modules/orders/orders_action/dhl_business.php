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

  if (defined('MODULE_DHL_BUSINESS_STATUS') && MODULE_DHL_BUSINESS_STATUS == 'True') {
    if (isset($_GET['subaction']) && $_GET['subaction'] == 'createlabel') {
      require_once(DIR_FS_EXTERNAL.'dhl/DHLBusinessShipment.php');
      $oID = (int)$_POST['oID'];
      $dhl = new DHLBusinessShipment($_POST);
      $response = $dhl->CreateLabel($oID);
      
      if (is_array($response['message']) && count($response['message']) > 0) {
        foreach ($response['message'] as $error => $messages) {
          foreach ($messages as $message) {
            $messageStack->add_session($message, 'warning');
          }
        }
      }
            
      if (is_array($response['label']) && count($response['label']) > 0) {
        $_SESSION['DHLparcel_id'] = array_column($response['label'], 'parcel_id');
        $messageStack->add_session(TEXT_DHL_BUSINESS_CREATE_SUCCESS, 'success');
        
        if ($_POST['status_update'] > 0) {
          $check_query = xtc_db_query("SELECT *
                                         FROM ".TABLE_ORDERS_TRACKING."
                                        WHERE parcel_id IN ('".xtc_db_input(implode("', '", $_SESSION['DHLparcel_id']))."')
                                          AND orders_id = '".(int)$oID."'
                                          AND dhl_label_url != ''");
          if (xtc_db_num_rows($check_query) > 0) {            
            $order = new order($oID);
            require_once(DIR_FS_CATALOG.DIR_WS_CLASSES.'xtcPrice.php');
            $xtPrice = new xtcPrice($order->info['currency'], $order->info['status']);

            $lang_query = xtc_db_query("SELECT *
                                          FROM " . TABLE_LANGUAGES . "
                                         WHERE directory = '" . xtc_db_input($order->info['language']) . "'");
            $lang_array = xtc_db_fetch_array($lang_query);
            $lang = $lang_array['languages_id'];
            $lang_code = $lang_array['code'];

            $status = $_POST['status_update'];
            $comments = sprintf(TEXT_DHL_BUSINESS_ORDER_COMMENT, implode(', ', $_SESSION['DHLparcel_id']));
            $order_updated = false;
            $_POST['notify'] = 'on';
            $_POST['notify_comments'] = 'off';
            $_POST['tracking_id'] = array_column($response['label'], 'tracking_id');

            include (DIR_WS_MODULES.'orders_update.php');
        
            if ($order_updated) {
              $messageStack->add_session(SUCCESS_ORDER_UPDATED, 'success');
            }
          }
        }
      } 
      xtc_redirect(xtc_href_link(FILENAME_ORDERS, xtc_get_all_get_params(array('action', 'subaction')).'action=edit'));
    }

    // shipcloud removes its entries with the same subaction: only a DHL entry of this order is taken here
    $dhl_tracking = false;
    if (isset($_GET['subaction']) && $_GET['subaction'] == 'deletetracking') {
      $tracking_id = (int)$_GET['tID'];
      $tracking_links_query = xtc_db_query("SELECT * 
                                              FROM ".TABLE_ORDERS_TRACKING."
                                             WHERE tracking_id = '".(int)$tracking_id."'
                                               AND orders_id = '".(int)$oID."'
                                               AND external = '2'");
      $tracking_links = xtc_db_fetch_array($tracking_links_query);
      $dhl_tracking = is_array($tracking_links);
    }
    if ($dhl_tracking === true) {
      require_once(DIR_FS_EXTERNAL.'dhl/DHLBusinessShipment.php');
      $dhl = new DHLBusinessShipment(array());
      $response = $dhl->DeleteLabel($tracking_links['parcel_id']);
      
      if (is_array($response['message']) && count($response['message']) > 0) {
        foreach ($response['message'] as $error => $messages) {
          foreach ($messages as $message) {
            $messageStack->add_session($message, 'warning');
          }
        }
      }

      // keep the entry as long as DHL has not confirmed the cancellation
      if ($response['deleted'] !== true) {
        // a language pack without this text gets the English one
        defined('TEXT_DHL_BUSINESS_DELETE_ERROR') OR define('TEXT_DHL_BUSINESS_DELETE_ERROR', 'DHL did not confirm the cancellation of the label, the entry has been kept. After the end-of-day closing a label can no longer be cancelled. If the label is already cancelled in the DHL business customer portal, you can <a href="%s">remove the entry from the shop only</a>.');
        // the link whose href is the removal is posted, whichever language file brings the text
        $dhl_delete_link = xtc_href_link(FILENAME_ORDERS, 'oID='.(int)$oID.'&tID='.(int)$tracking_id.'&action=deletetracking');
        $dhl_delete_posted = false;
        $dhl_delete_error = preg_replace_callback('/<a((?:\s+[^\s"\'>\/=]+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'>]+))?)*)\s*>/i', function ($tag) use ($dhl_delete_link, &$dhl_delete_posted) {
          preg_match_all('/([^\s"\'>\/=]+)(?:\s*=\s*("[^"]*"|\'[^\']*\'|[^\s"\'>]+))?/', $tag[1], $attributes, PREG_SET_ORDER);
          $href = '';
          $onclick = null;
          $others = '';
          foreach ($attributes as $attribute) {
            $value = (isset($attribute[2]) ? $attribute[2] : '');
            $quote = '';
            if ($value != '' && ($value[0] == '"' || $value[0] == "'")) {
              $quote = $value[0];
              $value = substr($value, 1, -1);
            }
            if (strtolower($attribute[1]) == 'onclick') {
              if ($onclick === null) {
                // the handler goes into double quotes
                $onclick = (($quote == "'") ? str_replace('"', '&quot;', $value) : $value);
              }
              continue;
            }
            if (strtolower($attribute[1]) == 'href') {
              $href = $value;
            }
            $others .= ' '.$attribute[0];
          }
          if ($dhl_delete_posted === true || $href !== $dhl_delete_link) {
            return $tag[0];
          }
          $dhl_delete_posted = true;
          $post = 'return postLink(this, event);';
          if ($onclick !== null && trim($onclick) != '') {
            // the handler of the translation runs first. It can stop the link (false, preventDefault) or post it itself:
            // the helpers of the shop are handed in, confirmLink() as confirmPostLink() with its text and title
            $post = 'var posted = false,'
                   .' post = function (link, e) { posted = true; return postLink(link, e); },'
                   .' confirmPost = function (message, title, link) { posted = true; return confirmPostLink(message, title, link); };'
                   // the line break ends a line comment at the end of the handler
                   .' if ((function (event, postLink, confirmPostLink, confirmLink) { '.$onclick."\n".' }).call(this, event, post, confirmPost, confirmPost) === false'
                   .' || posted || event.defaultPrevented) { return false; } '
                   .$post;
          }
          return '<a onclick="'.$post.'"'.$others.'>';
        }, sprintf(TEXT_DHL_BUSINESS_DELETE_ERROR, $dhl_delete_link));
        $messageStack->add_session($dhl_delete_error, 'warning');
      } else {
        xtc_db_query("DELETE FROM ".TABLE_ORDERS_TRACKING." WHERE tracking_id = '".(int)$tracking_id."'");
        $messageStack->add_session(TEXT_DHL_BUSINESS_DELETE_SUCCESS, 'success');
      
        $check_query = xtc_db_query("SELECT *
                                       FROM ".TABLE_ORDERS_STATUS_HISTORY."
                                      WHERE orders_id = '".(int)$oID."'
                                        AND comments LIKE ('".xtc_db_input(sprintf(TEXT_DHL_BUSINESS_ORDER_COMMENT, $tracking_links['parcel_id']))."')
                                        AND customer_notified = 1
                                   ORDER BY orders_status_history_id DESC
                                      LIMIT 1");
        if (xtc_db_num_rows($check_query) > 0) {
          $check = xtc_db_fetch_array($check_query);
          
          $order = new order($oID);
          require_once(DIR_FS_CATALOG.DIR_WS_CLASSES.'xtcPrice.php');
          $xtPrice = new xtcPrice($order->info['currency'], $order->info['status']);

          $orders_status_query = xtc_db_query("SELECT *
                                                 FROM ".TABLE_ORDERS_STATUS_HISTORY."
                                                WHERE orders_id = '".(int)$oID."'
                                                  AND orders_status_history_id < '".$check['orders_status_history_id']."'
                                             ORDER BY orders_status_history_id DESC
                                                LIMIT 1");
          $orders_status = xtc_db_fetch_array($orders_status_query);

          $lang_query = xtc_db_query("SELECT *
                                        FROM " . TABLE_LANGUAGES . "
                                       WHERE directory = '" . xtc_db_input($order->info['language']) . "'");
          $lang_array = xtc_db_fetch_array($lang_query);
          $lang = $lang_array['languages_id'];
          $lang_code = $lang_array['code'];

          $status = $orders_status['orders_status_id'];
          $comments = sprintf(TEXT_DHL_BUSINESS_ORDER_COMMENT_DELETED, $tracking_links['parcel_id']);
          $order_updated = false;
          $_POST['notify'] = 'on';
          $_POST['notify_comments'] = 'on';
    
          include (DIR_WS_MODULES.'orders_update.php');
      
          if ($order_updated) {
            $messageStack->add_session(SUCCESS_ORDER_UPDATED, 'success');
          }
        }
      }

      xtc_redirect(xtc_href_link(FILENAME_ORDERS, xtc_get_all_get_params(array('action', 'tID', 'subaction')).'action=edit'));
    }
  }
