<?php
 /*-------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   --------------------------------------------------------------
   Released under the GNU General Public License
   --------------------------------------------------------------*/   
  
  defined( '_VALID_XTC' ) or die( 'Direct Access to this location is not allowed.' );

  require_once(DIR_FS_INC.'encode_order_model_number.inc.php');
  ?>
  
  <div class="pageHeadingImage"><?php echo xtc_image(DIR_WS_ICONS.'heading/icon_orders.png'); ?></div>
  <div class="pageHeading pdg2"><?php echo TABLE_HEADING_ORDERS_ID.': ' . $oID . ' - ' . xtc_datetime_short($order->info['date_purchased']); ?></div>
  <div class="main pdg2"><?php echo HEADING_TITLE; ?></div>

  <div class="div_box mrg5">
    <div id="buttons_top_block">
    <div class="clear" style="padding-bottom: 5px; display: inline-block; width: 100%;">
      <div class="flt-l" style="margin-left: 5px;">     
        <a class="button" href="<?php echo xtc_href_link(FILENAME_ORDERS, xtc_get_all_get_params(array('action')));?>"><?php echo BUTTON_BACK; ?></a>
        <a class="button" href="<?php echo xtc_href_link(FILENAME_ORDERS_EDIT, 'oID='.$oID.'&cID=' . $order->customer['ID']);?>"><?php echo BUTTON_EDIT ?></a>        
      </div>
      <div class="flt-r">
        <?php
          $prev_query = xtc_db_query("SELECT orders_id FROM ".TABLE_ORDERS." WHERE orders_id < '".(int)$oID."' ORDER BY orders_id DESC LIMIT 1");
          if (xtc_db_num_rows($prev_query) == 1) {
            $prev = xtc_db_fetch_array($prev_query);  
            echo '<a class="button" href="'.xtc_href_link(FILENAME_ORDERS, xtc_get_all_get_params(array('oID')).'oID='.$prev['orders_id']).'">' . PREVNEXT_BUTTON_PREV . '</a>';
          }
          $next_query = xtc_db_query("SELECT orders_id FROM ".TABLE_ORDERS." WHERE orders_id > '".(int)$oID."' ORDER BY orders_id ASC LIMIT 1");
          if (xtc_db_num_rows($next_query) == 1) {
            $next = xtc_db_fetch_array($next_query);  
            echo '<a class="button" href="'.xtc_href_link(FILENAME_ORDERS, xtc_get_all_get_params(array('oID')).'oID='.$next['orders_id']).'">' . PREVNEXT_BUTTON_NEXT . '</a>';
          }
        ?>
      </div>
    </div>
    </div>

    <!-- BOC CUSTOMERS INFO BLOCK -->
    <div id="customers_info_block">
    <table cellspacing="0" cellpadding="2" class="table">
      <tr>
        <td valign="top" style="border-right: 1px solid #a3a3a3;">
          <table width="100%" border="0" cellspacing="0" cellpadding="2">
            <?php if ($order->customer['csID']!='') { ?>
            <tr>
              <td class="main bg_notice" valign="top"><b><?php echo ENTRY_CID; ?></b></td>
              <td class="main bg_notice"><?php echo $order->customer['csID']; ?></td>
            </tr>
            <?php } ?>
            <tr>
              <td class="main" valign="top"><b><?php echo ENTRY_CUSTOMER; ?></b></td>
              <td class="main"><b><?php echo ENTRY_CUSTOMERS_ADDRESS; ?></b><br /><?php echo xtc_address_format($order->customer['format_id'], $order->customer, 1, '', '<br />'); ?></td>
            </tr>
            <tr>
              <td colspan="2"><?php echo xtc_draw_separator('pixel_trans.gif', '1', '5'); ?></td>
            </tr>
            <?php // an order of a deleted account has no customer for memos
            if ((int)$order->customer['ID'] > 0) { ?>
            <tr>
              <td class="main" valign="top"><b><?php echo CUSTOMERS_MEMO; ?></b></td>
            <?php
              // memo query
              $memo_query = xtc_db_query("SELECT count(*) AS count
                                            FROM ".TABLE_CUSTOMERS_MEMO."
                                           WHERE customers_id=".$order->customer['ID']);
              $memo_count = xtc_db_fetch_array($memo_query);
            ?>
              <td class="main">
                <b><?php echo $memo_count['count']; ?></b>  
                <?php
                include_once(DIR_WS_MODULES.'iframe_box.php');
                echo '<a style="cursor:pointer; font-size: 11px;" href="javascript:iframeBox_show(0, \''.TITLE_MEMO.'\',\''.FILENAME_POPUP_MEMO.'\', \'&cID='.$order->customer['ID'].'\');" >('.DISPLAY_MEMOS.')</a>';
                ?>
              </td>
            </tr>
            <?php } ?>
            <tr>
              <td class="main"><b><?php echo ENTRY_TELEPHONE; ?></b></td>
              <td class="main"><?php echo encode_htmlspecialchars($order->customer['telephone']); ?></td>
            </tr>
            <tr>
              <td class="main"><b><?php echo ENTRY_EMAIL_ADDRESS; ?></b></td>
              <td class="main"><?php echo '<a href="' . xtc_href_link(FILENAME_MAIL, xtc_get_all_get_params(array('customer', 'action')).'customer='.$order->customer['email_address']) . '" style="font-size: 11px;">' . $order->customer['email_address'] . '</a>'; ?></td>
            </tr>
            <tr>
              <td class="main"><b><?php echo ENTRY_CUSTOMERS_STATUS; ?></b></td>
              <td class="main"><?php echo $order->customer['status_name']; ?></td>
            </tr>
            <tr>
              <td class="main"><b><?php echo ENTRY_CUSTOMERS_VAT_ID; ?></b></td>
              <td class="main"><?php echo encode_htmlspecialchars($order->customer['vat_id']); ?></td>
            </tr>
            <?php if (SAVE_IP_LOG != 'false') { ?>
            <tr>
              <td class="main bg_notice" valign="top"><b><?php echo IP; ?></b></td>
              <td class="main bg_notice"><b><?php echo $order->customer['cIP']; ?></b></td>
            </tr>
            <?php } ?>
          </table>
        </td>
          <?php
          $address_add_class = '';
          if ($order->delivery['name'] != $order->customer['name'] ||
              $order->delivery['postcode'] != $order->customer['postcode'] ||
              $order->delivery['city'] != $order->customer['city'] ||
              $order->delivery['street_address'] != $order->customer['street_address']
              )
          {
            $address_add_class = ' bg_notice';
            if (strpos($order->info['shipping_class'], 'selfpickup') !== false) {
              $address_add_class = ' bg_warning';
            }
          }
          ?>
        <td class="main<?php echo $address_add_class; ?>" valign="top" style="border-right: 1px solid #a3a3a3;">
          <b><?php echo ((strpos($order->info['shipping_class'], 'selfpickup') !== false) ? ENTRY_PICKUP_ADDRESS : ENTRY_SHIPPING_ADDRESS); ?></b><br />
           <?php echo xtc_address_format($order->delivery['format_id'], $order->delivery, 1, '', '<br />'); ?>
        </td>
        <td valign="top" class="main">
          <b><?php echo ENTRY_BILLING_ADDRESS; ?></b><br />
          <?php echo xtc_address_format($order->billing['format_id'], $order->billing, 1, '', '<br />'); ?>
        </td>
      </tr>
    </table>
    </div>
    <!-- EOC CUSTOMERS INFO BLOCK -->

    <!-- BOC PAYMENT BLOCK -->
    <div id="payment_block">
    <table border="0" cellspacing="0" cellpadding="2" class="table">
      <tr>
        <td>
          <table border="0" cellspacing="0" cellpadding="2">
            <tr>
              <td class="main" style="width:140px;"><b><?php echo ENTRY_LANGUAGE; ?></b></td>
              <td class="main"><?php echo $lang_img = xtc_image(DIR_WS_LANGUAGES . $order->info['language'].'/admin/images/'.$lang_array['image'], $order->info['language']) .'&nbsp;&nbsp;'. $order->info['language']; ?></td>
            </tr>
            <?php
              if ($order->info['shipping_method'] != '') {
              ?>
                <tr>
                  <td class="main"><b><?php echo ENTRY_SHIPPING_METHOD; ?></b></td>
                  <td class="main"><?php echo shipping::shipping_title($order->info['shipping_class'], $order->info['shipping_method']) . ' ('.$order->info['shipping_class'].')'; ?></td>
                </tr>
              <?php
              }

              if ($order->info['payment_method'] != '') {
              ?>
                <tr>
                  <td class="main"><b><?php echo ENTRY_PAYMENT_METHOD; ?></b></td>
                  <td class="main"><?php echo payment::payment_title($order->info['payment_method'], $order->info['order_id']) . ' ('.$order->info['payment_method'].')'; ?></td>
                </tr>
              <?php
              }
            
              foreach(auto_include(DIR_FS_ADMIN.'includes/extra/modules/orders/orders_info_payment/','php') as $file) require ($file);
            ?>
          </table>
        </td>
      </tr>
    </table>
    </div>
    <!-- EOC PAYMENT BLOCK -->

    <!-- BOC ORDER BLOCK -->
    <div id="order_block">
    <div class="heading"><?php echo TEXT_ORDER; ?></div>
    <table cellspacing="0" cellpadding="2" class="table">
      <tr class="dataTableHeadingRow">
        <td class="dataTableHeadingContent" colspan="2"><?php echo TABLE_HEADING_PRODUCTS; ?></td>
        <td class="dataTableHeadingContent"><?php echo TABLE_HEADING_PRODUCTS_MODEL; ?></td>
        <td class="dataTableHeadingContent" align="right"><?php echo TABLE_HEADING_PRICE_EXCLUDING_TAX; ?></td>
        <?php if (isset($order->products[0]) && $order->products[0]['allow_tax'] == '1') { ?>
        <td class="dataTableHeadingContent" align="right"><?php echo TABLE_HEADING_TAX; ?></td>
        <td class="dataTableHeadingContent" align="right"><?php echo TABLE_HEADING_PRICE_INCLUDING_TAX; ?></td>
        <td class="dataTableHeadingContent" align="right"><?php echo TABLE_HEADING_TOTAL_INCLUDING_TAX; ?></td>
        <?php  } else { ?>
        <td class="dataTableHeadingContent" align="right"><?php echo TABLE_HEADING_TOTAL_EXCLUDING_TAX; ?></td>
        <?php } ?>
      </tr>
      <?php
      for ($i = 0, $n = sizeof($order->products); $i < $n; $i ++) {
        $attr_count = isset($order->products[$i]['attributes']) ? count($order->products[$i]['attributes']) : 0;
        
        $check_query = xtc_db_query("SELECT *
                                       FROM ".TABLE_PRODUCTS." p
                                       JOIN ".TABLE_PRODUCTS_DESCRIPTION." pd
                                            ON p.products_id = pd.products_id
                                               AND pd.language_id = '".(int)$_SESSION['languages_id']."'
                                      WHERE p.products_status = 1
                                        AND p.products_id = '".(int)$order->products[$i]['id']."'");
        if (xtc_db_num_rows($check_query) < 1) {
          $link = xtc_href_link(FILENAME_CATEGORIES, 'action=new_product&pID='.(int)$order->products[$i]['id']);
        } else {
          $params = array();        
          if ($attr_count > 0) {
            foreach ($order->products[$i]['attributes'] as $attributes) {
              $params[$attributes['orders_products_options_id']] = $attributes['orders_products_options_values_id'];
            }
          }
          $link = xtc_catalog_href_link('product_info.php', 'products_id='.xtc_get_uprid($order->products[$i]['id'], $params));
        }
        
        echo '          <tr class="dataTableRow">'.PHP_EOL;
        echo '            <td class="dataTableContent" valign="top" align="right">'.$order->products[$i]['qty'].'&nbsp;x&nbsp;</td>'.PHP_EOL;
        echo '            <td class="dataTableContent" valign="top">'.PHP_EOL;
        echo '              <a href="'.$link.'" target="_blank">'.$order->products[$i]['name'].'</a>';
        if ($attr_count > 0) {
          for ($j = 0; $j < $attr_count; $j ++) {
            echo '<br /><nobr><i>&nbsp; - '.$order->products[$i]['attributes'][$j]['option'].': '.$order->products[$i]['attributes'][$j]['value'].'</i></nobr> ';
          }
        }
        if (ACTIVATE_SHIPPING_STATUS == 'true') {
          echo '<br /><nobr><i>&nbsp; - '.SHIPPING_TIME.$order->products[$i]['shipping_time'].'</i></nobr> ';
        }
        if (defined('MODULE_GUARANTEE_LABELS_STATUS') && MODULE_GUARANTEE_LABELS_STATUS == 'true') {
          require_once(DIR_FS_INC.'guarantee_labels_order.inc.php');
          // the order may name a language the shop no longer has
          guarantee_labels_language($_SESSION['language']);
          $guarantee_labels_text = guarantee_labels_order_text($order->info['order_id'], $order->products[$i]['orders_products_id']);
          if ($guarantee_labels_text !== false) {
            echo '<br /><nobr><i>&nbsp; - '.$guarantee_labels_text['label']['html'].'</i></nobr> ';
          }
        }
        echo '            </td>'.PHP_EOL;
        echo '            <td class="dataTableContent" valign="top">';
        echo ($order->products[$i]['model'] != '') ? encode_order_model_number($order->products[$i]['model'], $order->products[$i]['opid']) : '<br />';
        // attribute models
        $attr_model_delimiter = defined('ATTRIBUTE_MODEL_DELIMITER') ? ATTRIBUTE_MODEL_DELIMITER : '<br />';
        if ($attr_count > 0) {
          for ($j = 0; $j < $attr_count; $j ++) {
            $model = $order->products[$i]['attributes'][$j]['attributes_model'];
            if ($model == '') {
              $model = xtc_get_attributes_model($order->products[$i]['id'], $order->products[$i]['attributes'][$j]['value'],$order->products[$i]['attributes'][$j]['option'], $lang);
            }
            echo (($model != '') ? $attr_model_delimiter . encode_model_number($model) : '<br />');
          }
        }
        echo '&nbsp;</td>'.PHP_EOL;
        echo '            <td class="dataTableContent" align="right" valign="top">'.format_price($order->products[$i]['price'], 1, $order->info['currency'], $order->products[$i]['allow_tax'], $order->products[$i]['tax']).'</td>'.PHP_EOL;
        if ($order->products[$i]['allow_tax'] == '1') {
          echo '            <td class="dataTableContent" align="right" valign="top">'.xtc_display_tax_value($order->products[$i]['tax']).'%</td>'.PHP_EOL;
          echo '            <td class="dataTableContent" align="right" valign="top"><b>'.format_price($order->products[$i]['price'], 1, $order->info['currency'], 0, 0).'</b></td>'.PHP_EOL;
        }
          echo '            <td class="dataTableContent" align="right" valign="top"><b>'.format_price(($order->products[$i]['final_price']), 1, $order->info['currency'], 0, 0).'</b></td>'.PHP_EOL;
          echo '          </tr>'.PHP_EOL;
      }
      ?>
      <tr>
        <td align="right" colspan="7">
           <table border="0" cellspacing="0" cellpadding="2">
            <?php
              for ($i = 0, $n = sizeof($order->totals); $i < $n; $i ++) {
                echo '                <tr>'.PHP_EOL.'                  <td align="right" class="smallText">'.$order->totals[$i]['title'].'</td>'.PHP_EOL;
                echo '                  <td align="right" class="smallText">'.$order->totals[$i]['text'].'</td>'.PHP_EOL;
                echo '                </tr>'.PHP_EOL;
              }
            ?>
          </table>
        </td>
      </tr>
    </table>
    </div>
    <!-- EOC ORDER BLOCK -->

    <!-- BOC DOWNLOAD BLOCK -->
    <?php
    $downloads_query = xtc_db_query("SELECT op.products_name, 
                                            opd.orders_products_download_id, 
                                            opd.orders_products_filename, 
                                            opd.download_count,
                                            opd.orders_products_id,
                                            if(opd.download_maxdays = 0, current_date, date(o.date_purchased)) + interval opd.download_maxdays + 1 day - interval 1 second download_expiry 
                                       FROM ".TABLE_ORDERS." o
                                       JOIN ".TABLE_ORDERS_PRODUCTS." op 
                                            on op.orders_id = o.orders_id
                                       JOIN ".TABLE_ORDERS_PRODUCTS_DOWNLOAD." opd 
                                            on opd.orders_products_id = op.orders_products_id
                                      WHERE o.orders_id = '".$order->info['orders_id']."'
                                        AND opd.orders_products_filename != ''
                                        AND o.customers_id = '".$order->customer['id']."'");

    if (xtc_db_num_rows($downloads_query) > 0) {
      ?>
      <div id="download_block">
      <div class="heading"><?php echo TEXT_DOWNLOADS; ?></div>
      <table cellspacing="0" cellpadding="2" class="table">
        <tr class="dataTableHeadingRow">
          <td class="dataTableHeadingContent"><?php echo TABLE_HEADING_PRODUCTS; ?></td>
          <td class="dataTableHeadingContent"><?php echo TABLE_HEADING_FILENAME; ?></td>
          <td class="dataTableHeadingContent"><?php echo TABLE_HEADING_EXPIRES; ?></td>
          <td class="dataTableHeadingContent"><?php echo TABLE_HEADING_DOWNLOADS; ?></td>
          <td class="dataTableHeadingContent"><?php echo TABLE_HEADING_DAYS; ?></td>
          <td class="dataTableHeadingContent"><?php echo TABLE_HEADING_ACTION; ?></td>
        </tr>
        <?php
        while ($downloads = xtc_db_fetch_array($downloads_query)) {
          echo '<tr class="dataTableRow">' . xtc_draw_form('downloads', FILENAME_ORDERS, xtc_get_all_get_params(array('action')) . 'action=downloads').xtc_draw_hidden_field('orders_products_download_id', $downloads['orders_products_download_id']).xtc_draw_hidden_field('date_purchased', strtotime($order->info['date_purchased'])).PHP_EOL;
          echo '  <td class="dataTableContent">'.$downloads['products_name'].'</td>'.PHP_EOL;
          echo '  <td class="dataTableContent">'.$downloads['orders_products_filename'].'</td>'.PHP_EOL;
          echo '  <td class="dataTableContent"><span class="'.(($downloads['download_expiry'] < $order->info['date_purchased']) ? 'col-red' : 'col-green').'">'.xtc_datetime_short($downloads['download_expiry']).'</span></td>'.PHP_EOL;
          echo '  <td class="dataTableContent">'.xtc_draw_input_field('download_count', $downloads['download_count'], 'style="width:30px;"').'</td>'.PHP_EOL;
          echo '  <td class="dataTableContent">'.xtc_draw_input_field('download_maxdays', '', 'style="width:30px;"').'</td>'.PHP_EOL;
          echo '  <td class="dataTableContent"><input type="submit" class="button" onclick="this.blur();" value="'.BUTTON_UPDATE.'"/></td>'.PHP_EOL;
          echo '</form></tr>';
        }
        ?>
      </table>
      </div>
      <?php
    }
    ?>
    <!-- EOC DOWNLOAD BLOCK -->

    <!-- BOC WITHDRAW BLOCK -->
    <?php
    if (defined('MODULE_WITHDRAW_STATUS')
        && MODULE_WITHDRAW_STATUS == 'true'
        )
    {
      $orders_withdraw_products_query = xtc_db_query("SELECT op.*,
                                                             ow.*,
                                                             owp.products_quantity
                                                        FROM ".TABLE_ORDERS_PRODUCTS." op
                                                        JOIN ".TABLE_ORDERS_WITHDRAW." ow
                                                             ON ow.orders_id = op.orders_id
                                                        JOIN ".TABLE_ORDERS_WITHDRAW_PRODUCTS." owp
                                                             ON owp.orders_withdraw_id = ow.orders_withdraw_id
                                                                AND owp.orders_products_id = op.orders_products_id
                                                       WHERE op.orders_id = '".(int)$oID."'");
      if (xtc_db_num_rows($orders_withdraw_products_query) > 0) {
        ?>
        <div id="withdraw_block">
        <div class="heading"><?php echo TABLE_HEADING_WITHDRAW; ?></div>
        <table cellspacing="0" cellpadding="2" class="table">
          <tr class="dataTableHeadingRow">
            <td class="dataTableHeadingContent" colspan="2"><?php echo TABLE_HEADING_PRODUCTS; ?></td>
            <td class="dataTableHeadingContent" style="width:20%"><?php echo TABLE_HEADING_PRODUCTS_MODEL; ?></td>
            <td class="dataTableHeadingContent" style="width:15%"><?php echo TABLE_HEADING_DATE; ?></td>
          </tr>
          <?php
          while ($orders_withdraw_products = xtc_db_fetch_array($orders_withdraw_products_query)) {
            echo '<tr class="dataTableRow">'.PHP_EOL;
            echo '  <td class="dataTableContent" valign="top" align="right">'.$orders_withdraw_products['products_quantity'].'&nbsp;x&nbsp;</td>'.PHP_EOL;
            echo '  <td class="dataTableContent" valign="top">'.$orders_withdraw_products['products_name'];
            $attributes_query = xtc_db_query("SELECT *
                                                FROM ".TABLE_ORDERS_PRODUCTS_ATTRIBUTES."
                                               WHERE orders_id = '".(int)$oID."'
                                                 AND orders_products_id = '".$orders_withdraw_products['orders_products_id']."'");
            if (xtc_db_num_rows($attributes_query) > 0) {
              while ($attribtues = xtc_db_fetch_array($attributes_query)) {
                echo '<br /><nobr><i>&nbsp; - '.$attribtues['products_options'].': '.$attribtues['products_options_values'].'</i></nobr> ';
              }
            }
            echo '  </td>'.PHP_EOL;
            echo '  <td class="dataTableContent" valign="top">'.encode_order_model_number($orders_withdraw_products['products_model'], $orders_withdraw_products['orders_products_id']).'</td>'.PHP_EOL;
            echo '  <td class="dataTableContent" valign="top">'.xtc_datetime_short($orders_withdraw_products['date_added']).'</td>'.PHP_EOL;
            echo '</tr>'.PHP_EOL;
          }
          ?>
        </table>
        </div>
        <?php
      }
    }
    ?>
    <!-- EOC WITHDRAW BLOCK -->

    <?php
      foreach(auto_include(DIR_FS_ADMIN.'includes/extra/modules/orders/orders_info_blocks/','php') as $file) require ($file);
    ?>

    <!-- BOC ORDER TRACK & TRACE BLOCK -->
    <div id="track_trace_block">
    <div class="heading"><?php echo TABLE_HEADING_TRACK_TRACE; ?></div>
    <?php echo xtc_draw_form('carriers', FILENAME_ORDERS, xtc_get_all_get_params(array('action')) . 'action=inserttracking'); ?>
    <table cellspacing="0" cellpadding="5" class="table borderall">
      <tr>
        <td class="smallText" align="center" style="width:100px;"><strong><?php echo TABLE_HEADING_CARRIER; ?></strong></td>
        <td class="smallText" align="center"><strong><?php echo TABLE_HEADING_PARCEL_LINK; ?></strong></td>
        <td class="smallText" align="center" style="width:100px;"><strong><?php echo TABLE_HEADING_DATE; ?></strong></td>
        <td class="smallText" align="center" style="width:150px;"><strong><?php echo TABLE_HEADING_ACTION; ?></strong></td>
      </tr>
      <?php
        $tracking_array = get_tracking_link($oID, $lang_code);
        if (count($tracking_array) > 0) {
          foreach($tracking_array as $tracking) {
            ?>
            <tr>
              <td class="smallText" align="center"><?php echo $tracking['carrier_name']; ?></td>
              <td class="smallText" align="left"><a href="<?php echo $tracking['tracking_link']; ?>" target="_blank"><?php echo $tracking['parcel_id']; ?></a></td>
              <td class="smallText" align="center"><?php echo xtc_date_short($tracking['date_added']); ?></td>
              <td class="smallText" align="center">
              <?php
                if (!isset($tracking['external']) || $tracking['external'] == '0') {
                  echo '<a onclick="return postLink(this, event);" href="'.xtc_href_link(FILENAME_ORDERS, 'oID='.$oID.'&tID='.$tracking['tracking_id'].'&action=deletetracking').'">'.xtc_image(DIR_WS_ICONS.'cross.gif', ICON_DELETE).'</a>'.PHP_EOL;
                }
              ?>
              </td>
            <tr>
            <?php
          }
        }
      ?>
      <tr>
        <td class="smallText" align="center"><?php echo xtc_draw_pull_down_menu('carrier_id', $carriers); ?></td>
        <td class="smallText" align="center" colspan="2"><?php echo xtc_draw_input_field('parcel_id', '' ,'style="width: 99%"'); ?></td>
        <td class="smallText" align="center"><input class="button btnbox no_top_margin no_bottom_margin" type="submit" value="<?php echo BUTTON_INSERT; ?>"></td>
      </tr>
    </table>
    </form>
    </div>
    <!-- EOC ORDER TRACK & TRACE BLOCK -->

    <!-- BOC ORDER HISTORY BLOCK -->
    <div id="order_history_block">
    <div class="heading"><?php echo TEXT_ORDER_HISTORY; ?></div>
    <table cellspacing="0" cellpadding="5" class="table borderall">
      <tr>
        <td class="smallText" align="center"><b><?php echo TABLE_HEADING_DATE_ADDED; ?></b></td>
        <td class="smallText" align="center"><b><?php echo TABLE_HEADING_CUSTOMER_NOTIFIED; ?></b></td>
        <td class="smallText" align="center"><b><?php echo TABLE_HEADING_STATUS; ?></b></td>
        <td class="smallText" align="center"><b><?php echo TABLE_HEADING_COMMENTS; ?></b></td>
        <td class="smallText" align="center"><b><?php echo TABLE_HEADING_COMMENTS_SENT; ?></b></td>
      </tr>
      <?php
        $orders_history_query = xtc_db_query("SELECT orders_status_id,
                                                     date_added,
                                                     customer_notified,
                                                     comments,
                                                     comments_sent
                                                FROM ".TABLE_ORDERS_STATUS_HISTORY."
                                               WHERE orders_id = ".$oID."
                                            ORDER BY date_added");
        $count = xtc_db_num_rows($orders_history_query);
        if ($count) {
          while ($orders_history = xtc_db_fetch_array($orders_history_query)) {
            $orders_history['comments'] = xtc_db_output($orders_history['comments']);
            
            $count--;
            $class = ($count == 0) ? ' last_row' : '';
            echo '                <tr>'.PHP_EOL;
            echo '                  <td class="smallText'.$class.'" align="center">'.xtc_datetime_short($orders_history['date_added']).'</td>'.PHP_EOL;
            echo '                  <td class="smallText'.$class.'" align="center">';
            if ($orders_history['customer_notified'] == '1') {
              echo xtc_image(DIR_WS_ICONS.'tick.gif').'</td>'.PHP_EOL;
            } else {
              echo xtc_image(DIR_WS_ICONS.'cross.gif').'</td>'.PHP_EOL;
            }
            echo '            <td class="smallText'. $class.'">';
            if($orders_history['orders_status_id']!='0') {
              echo array_key_exists($orders_history['orders_status_id'], $orders_status_array) ? $orders_status_array[$orders_history['orders_status_id']] : '';
            }else{
              echo '<span class="col-red">'.TEXT_VALIDATING.'</span>';
            }
            echo '</td>'.PHP_EOL;
            echo '                  <td class="smallText'.$class.'">'.(($orders_history['comments'] != '') ? nl2br($orders_history['comments']) : '&nbsp;').'</td>'. PHP_EOL;                 
            echo '                  <td class="smallText'.$class.'" align="center">';
            if ($orders_history['comments_sent'] == '1') {
              echo xtc_image(DIR_WS_ICONS.'tick.gif').'</td>'.PHP_EOL;
            } else {
              echo xtc_image(DIR_WS_ICONS.'cross.gif').'</td>'.PHP_EOL;
            }
            echo '</tr>'.PHP_EOL;
           }
        } else {
          echo '                <tr>'.PHP_EOL.'            <td class="smallText" colspan="5">'.TEXT_NO_ORDER_HISTORY.'</td>'.PHP_EOL.'                </tr>'.PHP_EOL;
        }
      ?>
      </tr>
    </table>
    </div>
    <!-- EOC ORDER HISTORY BLOCK -->

    <!-- BOC ORDER STATE BLOCK -->
    <?php
      require_once(DIR_FS_INC.'xtc_get_order_state.inc.php');
      $order_state = xtc_get_order_state($oID);
      if ($order_state !== false) {
        // a value without a name shows its number
        $order_state_name = function ($type, $value) {
          $constant = 'TEXT_ORDER_'.strtoupper($type).'_STATE_'.(int)$value;
          return (defined($constant) ? constant($constant) : (int)$value);
        };
        $order_state_change = function ($type, $old, $new) use ($order_state_name) {
          return $order_state_name($type, $old).(($old != $new) ? ' &rarr; '.$order_state_name($type, $new) : '');
        };
        ?>
        <div id="order_state_block">
        <div class="heading"><?php echo TEXT_ORDER_STATE; ?></div>
        <table border="0" cellspacing="0" cellpadding="2" class="table">
          <tr>
            <td class="main" style="width:140px;"><b><?php echo TEXT_ORDER_STATE_CHECKOUT; ?></b></td>
            <td class="main"><?php echo $order_state_name('checkout', $order_state['checkout']); ?></td>
          </tr>
          <tr>
            <td class="main"><b><?php echo TEXT_ORDER_STATE_PAYMENT; ?></b></td>
            <td class="main"><?php echo $order_state_name('payment', $order_state['payment']).(xtc_not_null($order_state['payment_date']) ? ' ('.xtc_datetime_short($order_state['payment_date']).')' : ''); ?></td>
          </tr>
        </table>
        <?php
          $order_state_log_query = xtc_db_query("SELECT date_added,
                                                        actor,
                                                        checkout_state_old,
                                                        checkout_state_new,
                                                        payment_state_old,
                                                        payment_state_new,
                                                        reference
                                                   FROM ".TABLE_ORDERS_STATE_LOG."
                                                  WHERE orders_id = '".(int)$oID."'
                                               ORDER BY orders_state_log_id");
          // a log that cannot be read is left out, it would look empty
          if ($order_state_log_query !== false) {
        ?>
        <table cellspacing="0" cellpadding="5" class="table borderall">
          <tr>
            <td class="smallText" align="center"><b><?php echo TABLE_HEADING_DATE_ADDED; ?></b></td>
            <td class="smallText" align="center"><b><?php echo TABLE_HEADING_ORDER_STATE_ACTOR; ?></b></td>
            <td class="smallText" align="center"><b><?php echo TEXT_ORDER_STATE_CHECKOUT; ?></b></td>
            <td class="smallText" align="center"><b><?php echo TEXT_ORDER_STATE_PAYMENT; ?></b></td>
            <td class="smallText" align="center"><b><?php echo TABLE_HEADING_ORDER_STATE_REFERENCE; ?></b></td>
          </tr>
          <?php
            $count = xtc_db_num_rows($order_state_log_query);
            if ($count) {
              while ($order_state_log = xtc_db_fetch_array($order_state_log_query)) {
                $count--;
                $class = ($count == 0) ? ' last_row' : '';
                echo '                <tr>'.PHP_EOL;
                echo '                  <td class="smallText'.$class.'" align="center">'.xtc_datetime_short($order_state_log['date_added']).'</td>'.PHP_EOL;
                echo '                  <td class="smallText'.$class.'" align="center">'.xtc_db_output($order_state_log['actor']).'</td>'.PHP_EOL;
                echo '                  <td class="smallText'.$class.'">'.$order_state_change('checkout', $order_state_log['checkout_state_old'], $order_state_log['checkout_state_new']).'</td>'.PHP_EOL;
                echo '                  <td class="smallText'.$class.'">'.$order_state_change('payment', $order_state_log['payment_state_old'], $order_state_log['payment_state_new']).'</td>'.PHP_EOL;
                echo '                  <td class="smallText'.$class.'">'.(($order_state_log['reference'] != '') ? xtc_db_output($order_state_log['reference']) : '&nbsp;').'</td>'.PHP_EOL;
                echo '                </tr>'.PHP_EOL;
              }
            } else {
              echo '                <tr>'.PHP_EOL.'                  <td class="smallText" colspan="5">'.TEXT_NO_ORDER_STATE_LOG.'</td>'.PHP_EOL.'                </tr>'.PHP_EOL;
            }
          ?>
        </table>
        <?php
          }
        ?>
        </div>
        <?php
      }
    ?>
    <!-- EOC ORDER STATE BLOCK -->

    <!-- BOC ORDER BOOKINGS BLOCK -->
    <?php
      // what the checkout booked for the order and whether it came back; a record in doubt needs the shop to check its counter
      require_once(DIR_FS_CATALOG.'includes/classes/order_bookings.php');
      // a failed column check still asks for the records, without the columns the query fails and shows nothing
      if (order_bookings::available() !== false) {
        $order_bookings_query = xtc_db_query("SELECT ob.orders_products_id,
                                                     ob.class,
                                                     ob.reference_id,
                                                     ob.value,
                                                     ob.state,
                                                     ob.date_added,
                                                     op.products_name,
                                                     opa.products_options,
                                                     opa.products_options_values,
                                                     c.coupon_code
                                                FROM ".TABLE_ORDERS_BOOKINGS." ob
                                           LEFT JOIN ".TABLE_ORDERS_PRODUCTS." op
                                                     ON op.orders_products_id = ob.orders_products_id
                                                        AND op.orders_id = ob.orders_id
                                           LEFT JOIN ".TABLE_ORDERS_PRODUCTS_ATTRIBUTES." opa
                                                     ON opa.orders_products_attributes_id = ob.reference_id
                                                        AND opa.orders_products_id = ob.orders_products_id
                                                        AND ob.class = 'attributes'
                                           LEFT JOIN ".TABLE_COUPONS." c
                                                     ON c.coupon_id = ob.reference_id
                                                        AND ob.class = 'ot_coupon'
                                               WHERE ob.orders_id = '".(int)$oID."'
                                            ORDER BY ob.orders_bookings_id");
        if ($order_bookings_query !== false && xtc_db_num_rows($order_bookings_query) > 0) {
          $order_booking_classes = array(
            'products' => TEXT_ORDER_BOOKING_CLASS_PRODUCTS,
            'attributes' => TEXT_ORDER_BOOKING_CLASS_ATTRIBUTES,
            'products_ordered' => TEXT_ORDER_BOOKING_CLASS_PRODUCTS_ORDERED,
            'products_status' => TEXT_ORDER_BOOKING_CLASS_PRODUCTS_STATUS,
            'specials' => TEXT_ORDER_BOOKING_CLASS_SPECIALS,
            'ot_gv' => TEXT_ORDER_BOOKING_CLASS_OT_GV,
            'ot_coupon' => TEXT_ORDER_BOOKING_CLASS_OT_COUPON,
          );
          $order_booking_states = array(
            order_bookings::OPEN => TEXT_ORDER_BOOKING_STATE_10,
            order_bookings::WORKING => TEXT_ORDER_BOOKING_STATE_20,
            order_bookings::BOOKED => TEXT_ORDER_BOOKING_STATE_30,
            order_bookings::UNCLEAR => TEXT_ORDER_BOOKING_STATE_40,
            order_bookings::CANCELLED => TEXT_ORDER_BOOKING_STATE_50,
            order_bookings::REVERTED => TEXT_ORDER_BOOKING_STATE_70,
          );
          // the switch-off belongs to the article, not to a position
          $order_booking_products = array();
          $order_booking_products_query = xtc_db_query("SELECT products_id,
                                                               products_name
                                                          FROM ".TABLE_ORDERS_PRODUCTS."
                                                         WHERE orders_id = '".(int)$oID."'");
          while ($order_booking_product = xtc_db_fetch_array($order_booking_products_query)) {
            $order_booking_products[$order_booking_product['products_id']] = $order_booking_product['products_name'];
          }
          ?>
          <div id="order_bookings_block">
          <div class="heading"><?php echo TEXT_ORDER_BOOKINGS; ?></div>
          <table cellspacing="0" cellpadding="5" class="table borderall">
            <tr>
              <td class="smallText" align="center"><b><?php echo TABLE_HEADING_DATE_ADDED; ?></b></td>
              <td class="smallText" align="center"><b><?php echo TABLE_HEADING_ORDER_BOOKING_CLASS; ?></b></td>
              <td class="smallText" align="center"><b><?php echo TABLE_HEADING_ORDER_BOOKING_TARGET; ?></b></td>
              <td class="smallText" align="center"><b><?php echo TABLE_HEADING_ORDER_BOOKING_VALUE; ?></b></td>
              <td class="smallText" align="center"><b><?php echo TABLE_HEADING_ORDER_BOOKING_STATE; ?></b></td>
            </tr>
            <?php
              $count = xtc_db_num_rows($order_bookings_query);
              while ($order_booking = xtc_db_fetch_array($order_bookings_query)) {
                $count--;
                $class = ($count == 0) ? ' last_row' : '';
                switch ($order_booking['class']) {
                  case 'products_status':
                    $order_booking_target = ((isset($order_booking_products[$order_booking['reference_id']])) ? $order_booking_products[$order_booking['reference_id']] : '#'.(int)$order_booking['reference_id']);
                    break;
                  case 'ot_gv':
                    $order_booking_target = '#'.(int)$order_booking['reference_id'];
                    break;
                  case 'ot_coupon':
                    $order_booking_target = ((xtc_not_null($order_booking['coupon_code'])) ? $order_booking['coupon_code'] : '#'.(int)$order_booking['reference_id']);
                    break;
                  default:
                    $order_booking_target = ((xtc_not_null($order_booking['products_name'])) ? $order_booking['products_name'] : '#'.(int)$order_booking['reference_id']);
                    if (xtc_not_null($order_booking['products_options'])) {
                      $order_booking_target .= ' ('.$order_booking['products_options'].': '.$order_booking['products_options_values'].')';
                    }
                    break;
                }
                // the voucher amount is stored in the default currency of its checkout; an amount of another class keeps
                // its decimals, as one of a module derived from ot_gv
                $order_booking_value = (($order_booking['class'] == 'ot_gv' || (float)$order_booking['value'] != (int)$order_booking['value']) ? preg_replace('/(\.\d\d)0+$/', '$1', number_format((float)$order_booking['value'], 4, '.', '')) : (int)$order_booking['value']).(($order_booking['class'] == 'ot_gv') ? ' ('.TEXT_ORDER_BOOKING_DEFAULT_CURRENCY.')' : '');
                echo '                <tr>'.PHP_EOL;
                echo '                  <td class="smallText'.$class.'" align="center">'.((xtc_not_null($order_booking['date_added'])) ? xtc_datetime_short($order_booking['date_added']) : '&nbsp;').'</td>'.PHP_EOL;
                echo '                  <td class="smallText'.$class.'">'.((isset($order_booking_classes[$order_booking['class']])) ? $order_booking_classes[$order_booking['class']] : xtc_db_output($order_booking['class'])).'</td>'.PHP_EOL;
                echo '                  <td class="smallText'.$class.'">'.xtc_db_output($order_booking_target).'</td>'.PHP_EOL;
                echo '                  <td class="smallText'.$class.'" align="right">'.$order_booking_value.'</td>'.PHP_EOL;
                echo '                  <td class="smallText'.$class.'">'.((isset($order_booking_states[(int)$order_booking['state']])) ? $order_booking_states[(int)$order_booking['state']] : (int)$order_booking['state']).'</td>'.PHP_EOL;
                echo '                </tr>'.PHP_EOL;
              }
            ?>
          </table>
          </div>
          <?php
        }
      }
    ?>
    <!-- EOC ORDER BOOKINGS BLOCK -->

    <!-- BOC ORDER DUTIES BLOCK -->
    <?php
      // the mails of the order and whether one was handed over; a mail in progress may have gone out or not
      require_once(DIR_FS_CATALOG.'includes/classes/order_duties.php');
      $order_duties = new order_duties($oID);
      $order_duty_rows = array();
      foreach ($order_duties->rows() as $order_duty) {
        // a row older than the order was left by a deleted order with the same number
        if ($order_duty->current === true) {
          $order_duty_rows[] = $order_duty;
        }
      }
      if (count($order_duty_rows) > 0) {
        $order_duty_classes = array(
          order_duties::ORDER_MAIL => TEXT_ORDER_DUTY_CLASS_ORDER_MAIL,
          order_duties::copy_class(order_duties::ORDER_MAIL) => TEXT_ORDER_DUTY_CLASS_ORDER_MAIL_COPY,
          order_duties::ORDER_RECEIPT => TEXT_ORDER_DUTY_CLASS_ORDER_RECEIPT,
          order_duties::copy_class(order_duties::ORDER_RECEIPT) => TEXT_ORDER_DUTY_CLASS_ORDER_RECEIPT_COPY,
          order_duties::SEPA_MAIL => TEXT_ORDER_DUTY_CLASS_SEPA_MAIL,
        );
        $order_duty_states = array(
          order_duties::OPEN => TEXT_ORDER_DUTY_STATE_10,
          order_duties::WORKING => TEXT_ORDER_DUTY_STATE_20,
          order_duties::DONE => TEXT_ORDER_DUTY_STATE_30,
          order_duties::UNCLEAR => TEXT_ORDER_DUTY_STATE_40,
          order_duties::CANCELLED => TEXT_ORDER_DUTY_STATE_50,
        );
        $order_duty_markers = array(
          'paypal_instructions' => TEXT_ORDER_DUTY_MARKER_PAYPAL_INSTRUCTIONS,
          'payone_clearing' => TEXT_ORDER_DUTY_MARKER_PAYONE_CLEARING,
          'payone_mandate' => TEXT_ORDER_DUTY_MARKER_PAYONE_MANDATE,
          'banktransfer_sepa' => TEXT_ORDER_DUTY_MARKER_BANKTRANSFER_SEPA,
        );
        $order_duty_working = false;
        ?>
        <div id="order_duties_block">
        <div class="heading"><?php echo TEXT_ORDER_DUTIES; ?></div>
        <table cellspacing="0" cellpadding="5" class="table borderall">
          <tr>
            <td class="smallText" align="center"><b><?php echo TABLE_HEADING_ORDER_BOOKING_CLASS; ?></b></td>
            <td class="smallText" align="center"><b><?php echo TABLE_HEADING_ORDER_BOOKING_STATE; ?></b></td>
            <td class="smallText" align="center"><b><?php echo TABLE_HEADING_ORDER_DUTY_ATTEMPTS; ?></b></td>
            <td class="smallText" align="center"><b><?php echo TABLE_HEADING_ORDER_DUTY_COMPLETED; ?></b></td>
            <td class="smallText" align="center"><b><?php echo TABLE_HEADING_ORDER_DUTY_FAILED; ?></b></td>
            <td class="smallText" align="center"><b><?php echo TABLE_HEADING_ORDER_DUTY_DATE_ADDED; ?></b></td>
            <td class="smallText" align="center"><b><?php echo TABLE_HEADING_ORDER_DUTY_DATE_COMPLETED; ?></b></td>
            <td class="smallText" align="center"><b><?php echo TABLE_HEADING_ORDER_DUTY_LAST_MODIFIED; ?></b></td>
            <td class="smallText" align="center"><b><?php echo TABLE_HEADING_ORDER_DUTY_MARKERS; ?></b></td>
          </tr>
          <?php
            foreach ($order_duty_rows as $order_duty) {
              // no last_row here, it has the colour of the notice
              $class = '';
              if ($order_duty->state === order_duties::WORKING) {
                $order_duty_working = true;
                $class .= ' bg_notice';
              }
              echo '          <tr>'.PHP_EOL;
              echo '            <td class="smallText'.$class.'">'.((isset($order_duty_classes[$order_duty->class])) ? $order_duty_classes[$order_duty->class] : xtc_db_output($order_duty->class)).'</td>'.PHP_EOL;
              echo '            <td class="smallText'.$class.'">'.((isset($order_duty_states[$order_duty->state])) ? $order_duty_states[$order_duty->state] : $order_duty->state).'</td>'.PHP_EOL;
              echo '            <td class="smallText'.$class.'" align="right">'.$order_duty->attempts.'</td>'.PHP_EOL;
              echo '            <td class="smallText'.$class.'" align="right">'.$order_duty->completed.'</td>'.PHP_EOL;
              echo '            <td class="smallText'.$class.'" align="right">'.$order_duty->failed.'</td>'.PHP_EOL;
              foreach (array($order_duty->date_added, $order_duty->date_completed, $order_duty->last_modified) as $order_duty_date) {
                echo '            <td class="smallText'.$class.'" align="center">'.(($order_duty_date !== null) ? xtc_datetime_short($order_duty_date) : '&nbsp;').'</td>'.PHP_EOL;
              }
              // the data the last mail handed over carried, markers with an id as their number per name
              $order_duty_data = array();
              $order_duty_counts = array();
              foreach ($order_duty->markers as $order_duty_marker) {
                if (strpos($order_duty_marker, ':') !== false) {
                  $order_duty_name = substr($order_duty_marker, 0, strpos($order_duty_marker, ':'));
                  $order_duty_counts[$order_duty_name] = ((isset($order_duty_counts[$order_duty_name])) ? $order_duty_counts[$order_duty_name] : 0) + 1;
                } else {
                  $order_duty_data[] = ((isset($order_duty_markers[$order_duty_marker])) ? $order_duty_markers[$order_duty_marker] : xtc_db_output($order_duty_marker));
                }
              }
              foreach ($order_duty_counts as $order_duty_name => $order_duty_count) {
                $order_duty_data[] = (($order_duty_name == 'download') ? sprintf(TEXT_ORDER_DUTY_MARKER_DOWNLOAD, $order_duty_count) : xtc_db_output($order_duty_name).': '.$order_duty_count);
              }
              echo '            <td class="smallText'.$class.'">'.((count($order_duty_data) > 0) ? implode('<br />', $order_duty_data) : '&nbsp;').'</td>'.PHP_EOL;
              echo '          </tr>'.PHP_EOL;
            }
          ?>
        </table>
        <?php
          if ($order_duty_working === true) {
            echo '<div class="smallText">'.TEXT_ORDER_DUTY_WORKING_INFO.'</div>';
          }
        ?>
        </div>
        <?php
      }
    ?>
    <!-- EOC ORDER DUTIES BLOCK -->

    <!-- BOC ORDER STATUS BLOCK -->
    <div id="order_status_block">
    <div class="heading"><?php echo TEXT_ORDER_STATUS; ?></div>
    <?php echo xtc_draw_form('status', FILENAME_ORDERS, xtc_get_all_get_params(array('action')) . 'action=update_order'); ?>
    <table cellspacing="0" cellpadding="2" class="table">
      <tr>
        <td class="main"><b><?php echo TABLE_HEADING_COMMENTS; ?></b></td>
      </tr>
      <tr>
        <td class="main"><?php echo xtc_draw_textarea_field('comments', 'soft', '60', '8', ''); ?></td>
      </tr>
      <tr>
        <td><?php echo xtc_draw_separator('pixel_trans.gif', '1', '10'); ?></td>
      </tr>
      <tr>
        <td class="main"><b><?php echo ENTRY_STATUS; ?></b> <?php echo xtc_draw_pull_down_menu('status', $orders_statuses, $order->info['orders_status']); ?></td>
      </tr>
      <?php
        if (count($tracking_array) > 0) {
          ?>
          <tr>
            <td><?php echo xtc_draw_separator('pixel_trans.gif', '1', '10'); ?></td>
          </tr>
          <tr>
            <td class="main"><b><?php echo ENTRY_SEND_TRACKING_INFO; ?></b></td>
          </tr>
          <?php
          foreach($tracking_array as $tracking) {
            echo '<tr><td class="main">'.xtc_draw_checkbox_field('tracking_id[]', $tracking['tracking_id'], false).' '.$tracking['parcel_id'].'</td></tr>';
          }
          ?>
          <tr>
            <td><?php echo xtc_draw_separator('pixel_trans.gif', '1', '10'); ?></td>
          </tr>
          <?php
        }
        /* magnalister v2.0.0 */
        if (function_exists('magnaExecute')) magnaExecute('magnaRenderOrderStatusSync', array(), array('order_details.php'));
        /* END magnalister */
      ?>
      <tr>
        <td>
          <table border="0" cellspacing="0" cellpadding="2">
            <tr>
              <td class="main"><b><?php echo ENTRY_NOTIFY_CUSTOMER; ?></b></td>
              <td class="main" style="width:40px;"><?php echo xtc_draw_checkbox_field('notify', '', true); ?></td>
              <td class="main"><b><?php echo ENTRY_NOTIFY_COMMENTS; ?></b></td>
              <td class="main" style="width:40px;"><?php echo xtc_draw_checkbox_field('notify_comments', '', true); ?></td>
            </tr>
          </table>
          <div style="float:right; margin: 10px 0 0;"><input type="submit" class="button" name="update" value="<?php echo BUTTON_UPDATE; ?>"></div>
          <div style="float:right; margin: 10px 0 0;"><a class="button" href="Javascript:void(0)" onclick="email_popup()"><?php echo 'E-Mail '.BUTTON_PREVIEW; ?></a></div>
          <input type="hidden" name="email_preview" value="">
        </td>
      </tr>
    </table>
    </form>
    </div>
    <!-- EOC ORDER STATUS BLOCK -->

    <!-- BOC BUTTONS BLOCK -->
    <div id="buttons_block">
    <table class="table" style="margin-bottom:10px;border: none !important;">
      <tr>
        <td>
          <div class="flt-l"> 
            <a class="button" href="<?php echo xtc_href_link(FILENAME_ORDERS, 'oID='.$oID.((isset($_GET['page'])) ? '&page='.$_GET['page'] : '')); ?>"><?php echo BUTTON_BACK;?></a>
          </div>
          <div class="flt-r"> 
            <?php
            if (defined('MODULE_ORDER_MAIL_STEP_STATUS') && MODULE_ORDER_MAIL_STEP_STATUS == 'true') {
              echo '<a class="button" onclick="return postLink(this, event);" href="'.xtc_href_link(FILENAME_ORDERS, xtc_get_all_get_params(array ('oID', 'action')).'oID='.$oID.'&action=send_order_mail&site=1').'">'.BUTTON_ORDER_MAIL_STEP.'</a>';
            }
            ?>
            <a class="button" onclick="return postLink(this, event);" href="<?php echo xtc_href_link(FILENAME_ORDERS, xtc_get_all_get_params(array ('oID', 'action')).'oID='.$oID.'&action=send&site=1'); ?>"><?php echo BUTTON_ORDER_CONFIRMATION; ?></a>
            <?php
            if (ACTIVATE_GIFT_SYSTEM == 'true' 
                && (int)$order->customer['ID'] > 0
                && ((defined('MODULE_ORDER_TOTAL_GV_STATUS') && MODULE_ORDER_TOTAL_GV_STATUS == 'true') 
                    || (defined('MODULE_ORDER_TOTAL_COUPON_STATUS') && MODULE_ORDER_TOTAL_COUPON_STATUS == 'true')
                    )
                )
            {
              echo '<a class="button" href="'.xtc_href_link(FILENAME_GV_MAIL, xtc_get_all_get_params(array ('cID', 'action')).'cID='.$order->customer['ID']).'">'.BUTTON_SEND_COUPON.'</a>';
            }
            if (defined('MODULE_INVOICE_NUMBER_STATUS') 
                && MODULE_INVOICE_NUMBER_STATUS == 'True'
                && $order->info['ibn_billnr'] == ''
                )
            {
              echo '<a class="button ibillnr-btn" onclick="return postLink(this, event);" href="'.xtc_href_link(FILENAME_ORDERS, xtc_get_all_get_params(array ('oID', 'action')).'oID='.$oID.'&action=custom&subaction=set_ibillnr').'">'.BUTTON_BILL.'</a>';
            }
            ?>
            <a class="button" href="Javascript:void(0)" onclick="window.open('<?php echo xtc_href_link(FILENAME_PRINT_ORDER,'oID='.$oID); ?>', 'popup', 'toolbar=no,location=no,directories=no,status=no,menubar=no,scrollbars=yes,resizable=yes,copyhistory=no, width=800, height=750')"><?php echo BUTTON_INVOICE; ?></a>
            <a class="button" href="Javascript:void(0)" onclick="window.open('<?php echo xtc_href_link(FILENAME_PRINT_PACKINGSLIP,'oID='.$oID); ?>', 'popup', 'toolbar=no,location=no,directories=no,status=no,menubar=no,scrollbars=yes,resizable=yes,copyhistory=no, width=800, height=750')"><?php echo BUTTON_PACKINGSLIP; ?></a>
          </div>
        </td>
      </tr>
    </table>
    </div>
    <!-- EOC BUTTONS BLOCK -->
  </div>
  
  <?php 
  foreach(auto_include(DIR_FS_ADMIN.'includes/extra/modules/orders/orders_info_blocks_end/','php') as $file) require ($file);
