<?php
/* --------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   --------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommerce(categories.php,v 1.140 2003/03/24); www.oscommerce.com
   (c) 2003 nextcommerce (categories.php,v 1.37 2003/08/18); www.nextcommerce.org
   (c) 2006 XT-Commerce

   Released under the GNU General Public License
   --------------------------------------------------------------
   Third Party contribution:
   Enable_Disable_Categories 1.3 Autor: Mikel Williams | mikel@ladykatcostumes.com
   New Attribute Manager v4b Autor: Mike G | mp3man@internetwork.net | http://downloads.ephing.com
   Category Descriptions (Version: 1.5 MS2) Original Author: Brian Lowe <blowe@wpcusrgrp.org> | Editor: Lord Illicious <shaolin-venoms@illicious.net>
   Customers Status v3.x (c) 2002-2003 Copyright Elari elari@free.fr | www.unlockgsm.com/dload-osc/ | CVS : http://cvs.sourceforge.net/cgi-bin/viewcvs.cgi/elari/?sortby=date#dirlist

   Released under the GNU General Public License
   --------------------------------------------------------------*/
  defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

  require_once(DIR_FS_INC.'encode_model_number.inc.php');

  require_once(DIR_FS_LANGUAGES . $_SESSION['language'] . '/admin/categories_specials.php');

  if (is_file('includes/modules/products_attributes_iframe.php')) {
    include_once('includes/modules/products_attributes_iframe.php');
  } 
  if (is_file('includes/modules/products_tags_iframe.php')) {
    include_once('includes/modules/products_tags_iframe.php');
  } 
  
  //display per page
  $cfg_max_display_results_key = 'MAX_DISPLAY_LIST_PRODUCTS';
  $page_max_display_results = xtc_cfg_save_max_display_results($cfg_max_display_results_key);

  define('BOX_CAT_IMAGE_SIZE', '150px');
  $box_cat_image_size = 'style="max-width: '. BOX_CAT_IMAGE_SIZE .'; max-height: '.BOX_CAT_IMAGE_SIZE.';"';
  
  $icon_padding = 'style="padding-right:8px;"';
  
  if (defined('USE_ADMIN_THUMBS_IN_LIST_STYLE')) {
    $admin_thumbs_size = 'style="'.USE_ADMIN_THUMBS_IN_LIST_STYLE.'"';
  } else {
    $admin_thumbs_size = 'style="max-width: 40px; max-height: 40px;"';
  }

  $action = (isset($_GET['action']) ? $_GET['action'] : '');
  $search = (isset($_GET['search']) ? $_GET['search'] : '');
  $search_id = (isset($_GET['search_id']) ? $_GET['search_id'] : '');

  $display_cat = (isset($_GET['display_cat']) && $_GET['display_cat'] == 1 ? true : false);
  $display_categories = (!isset($_GET['display_cat']) || $_GET['display_cat'] == 1 ? true : false);

  // get sorting option and switch accordingly
  $sorting = (isset($_GET['sorting']) ? $_GET['sorting'] : '');
  if (xtc_not_null($sorting)) {
    switch ($sorting) {
      case 'model':
        $catsort    = 'c.sort_order ASC';
        $prodsort   = 'p.products_model ASC';
        break;
      case 'model-desc':
        $catsort    = 'c.sort_order ASC';
        $prodsort   = 'p.products_model DESC';
        break;
      case 'sort':
        $catsort    = 'c.sort_order ASC';
        $prodsort   = ($current_category_id == 0 && !xtc_not_null($search) && !xtc_not_null($search_id)) ? 'p.products_startpage_sort ASC' : 'p.products_sort ASC';
        break;
      case 'sort-desc':
        $catsort    = 'c.sort_order DESC';
        $prodsort   = ($current_category_id == 0 && !xtc_not_null($search) && !xtc_not_null($search_id)) ? 'p.products_startpage_sort DESC' : 'p.products_sort DESC';
        break;
      case 'name':
        $catsort    = 'cd.categories_name ASC';
        $prodsort   = 'pd.products_name ASC';
        break;
      case 'name-desc':
        $catsort    = 'cd.categories_name DESC';
        $prodsort   = 'pd.products_name DESC';
        break;
      case 'status':
        $catsort    = 'c.categories_status ASC';
        $prodsort   = 'p.products_status ASC';
        break;
      case 'status-desc':
        $catsort    = 'c.categories_status DESC';
        $prodsort   = 'p.products_status DESC';
        break;
      case 'price':
        $catsort    = 'c.sort_order ASC';
        $prodsort   = 'price ASC';
        break;
      case 'price-desc':
        $catsort    = 'c.sort_order ASC';
        $prodsort   = 'price DESC';
        break;
      case 'stock':
        $catsort    = 'c.sort_order ASC';
        $prodsort   = 'p.products_quantity ASC';
        break;
      case 'stock-desc':
        $catsort    = 'c.sort_order ASC';
        $prodsort   = 'p.products_quantity DESC';
        break;
      case 'discount':
        $catsort    = 'c.sort_order ASC';
        $prodsort   = 'p.products_discount_allowed ASC';
        break;
      case 'discount-desc':
        $catsort    = 'c.sort_order ASC';
        $prodsort   = 'p.products_discount_allowed DESC';
        break;
      case 'image'         :
        $catsort    = 'c.sort_order ASC';
        $prodsort   = 'p.products_image ASC';
        break;
      case 'image-desc'   :
        $catsort    = 'c.sort_order ASC';
        $prodsort   = 'p.products_image DESC';
        break;
      case 'startpage':
        $catsort    = 'c.sort_order ASC';
        $prodsort   = 'p.products_startpage ASC, p.products_startpage_sort ASC';
        break;
      case 'startpage-desc':
        $catsort    = 'c.sort_order ASC';
        $prodsort   = 'p.products_startpage DESC, p.products_startpage_sort DESC';
        break;
      default:
        $catsort    = 'cd.categories_name ASC';
        $prodsort   = 'pd.products_name ASC';
        break;
    }
  } else {
        $catsort    = 'c.sort_order, cd.categories_name ASC';
        $prodsort   = ($current_category_id == 0 && !xtc_not_null($search) && !xtc_not_null($search_id)) ? 'p.products_startpage_sort, pd.products_name ASC' : 'p.products_sort, pd.products_name ASC';
  }
  
  $catsort .= ', c.categories_id ASC';
  $prodsort .= ', p.products_id ASC';
  
  $category_name = xtc_get_category_data($current_category_id);
  ?>
  <!-- categories_view HTML part begin -->
      <div class="pageHeadingImage"><?php echo xtc_image(DIR_WS_ICONS.'heading/icon_categories.png'); ?></div>
      <div class="flt-l">
        <div class="pageHeading pdg2"><?php echo ((isset($category_name['categories_name'])) ? $category_name['categories_name'] : TEXT_TOP); ?></div>
        <div class="main pdg2"><?php echo $heading_title . sprintf(HEADING_TITLE_CAT_BREADCRUMB, $breadcrumb_html); ?></div>
      </div>
      <?php
      if (defined('CAT_VIEW_DROPDOWN') && CAT_VIEW_DROPDOWN == 'true') {
      ?>
        <div class="smallText pdg2 flt-r">
         <?php
            echo xtc_draw_form('cPath', FILENAME_CATEGORIES, '', 'get');
            echo '<span style="display:inline-block;line-height:30px;vertical-align:top;">' . HEADING_TITLE_GOTO . '</span> ' . xtc_draw_pull_down_menu('cPath', xtc_get_category_tree(), $current_category_id, 'style="margin-top: 3px;" onchange="this.form.submit();"');
            echo xtc_draw_hidden_filter_field('mID', ((isset($_GET['mID'])) ? $_GET['mID'] : ''));
            echo xtc_draw_hidden_filter_field('display_cat', ((isset($_GET['display_cat'])) ? $_GET['display_cat'] : ''));
            echo xtc_draw_hidden_filter_field('status', ((isset($_GET['status'])) ? $_GET['status'] : ''));
            echo xtc_draw_hidden_filter_field('search', ((isset($_GET['search'])) ? $_GET['search'] : ''));
          ?>
          </form>
        </div>
        <div class="smallText pdg2 flt-r" style="margin-right:20px;">
         <?php
            echo xtc_draw_form('mID', FILENAME_CATEGORIES, '', 'get');
            echo '<span style="display:inline-block;line-height:30px;vertical-align:top;">' . HEADING_TITLE_MANUFACTURERS . '</span> ' . xtc_draw_pull_down_menu('mID', array_merge(array(array('id' => '', 'text' => ((isset($_GET['mID']) && $_GET['mID'] != '') ? TEXT_SHOW_ALL_MANUFACTURERS : TEXT_SELECT)), array('id' => 0, 'text' => TEXT_SHOW_NO_MANUFACTURERS)), xtc_get_manufacturers()), ((isset($_GET['mID']) && $_GET['mID'] != '') ? (int)$_GET['mID'] : ''), 'style="margin-top: 3px;" onchange="this.form.submit();"');
            echo xtc_draw_hidden_filter_field('cPath', ((isset($_GET['cPath'])) ? $_GET['cPath'] : ''));
            echo xtc_draw_hidden_filter_field('display_cat', ((isset($_GET['display_cat'])) ? $_GET['display_cat'] : ''));
            echo xtc_draw_hidden_filter_field('status', ((isset($_GET['status'])) ? $_GET['status'] : ''));
            echo xtc_draw_hidden_filter_field('search', ((isset($_GET['search'])) ? $_GET['search'] : ''));
          ?>
          </form>
        </div>
      <?php
      }
      ?> 
      <div class="smallText pdg2 flt-r" style="margin-right:20px;">
       <?php
          $select_data = array(
            array('id' => '', 'text' => ((!isset($_GET['status']) || $_GET['status'] == '') ? TEXT_SELECT : TEXT_SHOW_ALL_PRODUCTS)), 
          );
          $select_data[] = array('id' => '1', 'text' => TEXT_SHOW_ALL_ACTIVE);
          $select_data[] = array('id' => '0', 'text' => TEXT_SHOW_ALL_INACTIVE);
          echo xtc_draw_form('status', FILENAME_CATEGORIES, '', 'get');
          echo '<span style="display:inline-block;line-height:30px;vertical-align:top;">' . TEXT_PRODUCTS_STATUS . '</span> ' . xtc_draw_pull_down_menu('status', $select_data, ((isset($_GET['status']) && $_GET['status'] != '') ? (int)$_GET['status'] : ''), 'style="margin-top: 3px;" onchange="this.form.submit();"');
          echo xtc_draw_hidden_filter_field('cPath', ((isset($_GET['cPath'])) ? $_GET['cPath'] : ''));
          echo xtc_draw_hidden_filter_field('mID', ((isset($_GET['mID'])) ? $_GET['mID'] : ''));
          echo xtc_draw_hidden_filter_field('display_cat', ((isset($_GET['display_cat'])) ? $_GET['display_cat'] : ''));
          echo xtc_draw_hidden_filter_field('search', ((isset($_GET['search'])) ? $_GET['search'] : ''));
        ?>
        </form>
      </div>

      <div class="smallText pdg2 flt-r" style="margin-right:10px;">
        <?php
        echo xtc_draw_form('forminactive', FILENAME_CATEGORIES, '', 'get');
        if (isset($_GET['cPath'])) {
          echo '<input type="hidden" id="cPath" name="cPath" value="' . $cPath . '">';
        }
        echo '<span style="display:inline-block;line-height:30px;vertical-align:top;">'. HEADING_TITLE_SHOW_CATEGORIES .'</span>';
        echo '<div style="display:inline;margin:0px 10px 0px 5px;">' . draw_on_off_selection('display_cat', 'checkbox', $display_categories, 'style="vertical-align:middle;" onclick="this.form.submit();"') . '</div>';
        echo xtc_draw_hidden_filter_field('cPath', ((isset($_GET['cPath'])) ? $_GET['cPath'] : ''));
        echo xtc_draw_hidden_filter_field('mID', ((isset($_GET['mID'])) ? $_GET['mID'] : ''));
        echo xtc_draw_hidden_filter_field('status', ((isset($_GET['status'])) ? $_GET['status'] : ''));
        echo xtc_draw_hidden_filter_field('search', ((isset($_GET['search'])) ? $_GET['search'] : ''));
        ?>
        </form>
      </div>

      <?php
        //multi-actions form STARTS
        if ((isset($_POST['multi_categories']) && xtc_not_null($_POST['multi_categories'])) || (isset($_POST['multi_products']) && xtc_not_null($_POST['multi_products']))) {
          $action_multi = xtc_get_all_get_params(array('cPath', 'action')) . 'action=multi_action_confirm' . (isset($_GET['cPath']) ? '&cPath=' . $cPath : '');
        } else {
          $action_multi = xtc_get_all_get_params(array('cPath', 'action')) . 'action=multi_action'  . (isset($_GET['cPath']) ? '&cPath=' . $cPath : '');
        }
        echo xtc_draw_form('multi_action_form', FILENAME_CATEGORIES, $action_multi, 'post', 'onsubmit="javascript:return CheckMultiForm()"');
        //add current category id in $_POST
        if (isset($_GET['cPath'])) {
          echo '<input type="hidden" id="cPath" name="cPath" value="' . $cPath . '">';
        }
      ?>
      <table class="clear tableCenter collapse">
        <tr>
          <!-- categories & products column STARTS -->
          <td class="boxCenterLeft">
            <!-- categories and products table -->
            <table class="tableBoxCenter collapse">
              <tr class="dataTableHeadingRow">
                <td class="dataTableHeadingContent txta-c" style="width:4%">
                  <?php 
                    echo TABLE_HEADING_EDIT . '<br />'; 
                    echo xtc_draw_checkbox_field('select_all', '1', false, '', 'onclick="javascript:CheckAll(this.checked);"');   
                  ?>
                </td>
                <td class="dataTableHeadingContent txta-c" style="width:10%">
                  <?php echo TABLE_HEADING_PRODUCTS_MODEL.xtc_sorting(FILENAME_CATEGORIES,'model'); ?>
                </td>
                <td class="dataTableHeadingContent txta-c" style="width:10%;">
                  <?php echo TABLE_HEADING_SORT.xtc_sorting(FILENAME_CATEGORIES,'sort'); ?>
                </td>
                <?php
                if (USE_ADMIN_THUMBS_IN_LIST=='true') {
                  ?>
                  <td class="dataTableHeadingContent txta-c" style="width:10%">
                    <?php echo TABLE_HEADING_IMAGE.xtc_sorting(FILENAME_CATEGORIES,'image'); ?>
                  </td>
                  <?php
                }
                ?>
                <td class="dataTableHeadingContent txta-c" style="width:30%">
                  <?php echo TABLE_HEADING_CATEGORIES_PRODUCTS.xtc_sorting(FILENAME_CATEGORIES,'name'); ?>
                </td>
                <?php
                // check Produkt and attributes stock
                if (STOCK_CHECK == 'true') {
                  echo '<td class="dataTableHeadingContent txta-c" style="width:20%">' . TABLE_HEADING_STOCK . xtc_sorting(FILENAME_CATEGORIES,'stock') . '</td>';
                }
                ?>
                <td class="dataTableHeadingContent txta-c" style="width:7%">
                  <?php echo TABLE_HEADING_STATUS.xtc_sorting(FILENAME_CATEGORIES,'status'); ?>
               </td>
               <td class="dataTableHeadingContent txta-c" style="width:7%">
                  <?php echo TABLE_HEADING_STARTPAGE.xtc_sorting(FILENAME_CATEGORIES,'startpage'); ?>
               </td>
               <td class="dataTableHeadingContent txta-c" style="width:10%;white-space:nowrap;">
                  <?php echo TABLE_HEADING_PRICE.xtc_sorting(FILENAME_CATEGORIES,'price'); ?>
               </td>
               <td class="dataTableHeadingContent txta-c" style="width:12%;white-space:nowrap;">
                  <?php echo '%&nbsp;max' . xtc_sorting(FILENAME_CATEGORIES,'discount'); ?>
               </td>
               <td class="dataTableHeadingContent txta-c" style="width:10%">
                  <?php echo TABLE_HEADING_ACTION; ?>
               </td>
             </tr>
             <?php

            $categories_count = 0;
            $rows = 0;
            
            $cPath_back = '';
            if ($display_categories) {
               // ----------------------------------------------------------------------------------------------------- //
               // WHILE loop to display categories STARTS
               // ----------------------------------------------------------------------------------------------------- //
               if (xtc_not_null($search) || xtc_not_null($search_id)) { 
                 $where_search = " AND cd.categories_name like '%" . xtc_db_input($search) . "%' ";
                 if (xtc_not_null($search_id)) {
                   $where_search = " AND c.categories_id = '" . (int)$search_id . "' ";
                 }
                 $search_category = ((int)$current_category_id > 0) ? "AND c.parent_id = '" . (int)$current_category_id ."'" : '';
                 $categories_query = xtc_db_query("SELECT c.categories_id,
                                                          cd.categories_name,
                                                          c.categories_image,
                                                          c.parent_id,
                                                          c.sort_order,
                                                          c.date_added,
                                                          c.last_modified,
                                                          c.categories_status
                                                     FROM " . TABLE_CATEGORIES . " AS c,
                                                          " . TABLE_CATEGORIES_DESCRIPTION . " AS cd
                                                    WHERE c.categories_id = cd.categories_id
                                                          ".$search_category."
                                                          ".$where_search."
                                                      AND cd.language_id = '" . (int)$_SESSION['languages_id'] . "'                                                      
                                                 ORDER BY " . $catsort);
               } else {
                 $categories_query = xtc_db_query("SELECT c.categories_id,
                                                          cd.categories_name,
                                                          c.categories_image,
                                                          c.parent_id,
                                                          c.sort_order,
                                                          c.date_added,
                                                          c.last_modified,
                                                          c.categories_status
                                                     FROM " . TABLE_CATEGORIES . " AS c,
                                                          " . TABLE_CATEGORIES_DESCRIPTION . " AS cd
                                                    WHERE c.parent_id = '" . (int)$current_category_id . "'
                                                      AND c.categories_id = cd.categories_id
                                                      AND cd.language_id = '" . (int)$_SESSION['languages_id'] . "'
                                                 ORDER BY " . $catsort);
               }

              if (!isset($cPath_array)) {
                $cPath_array = array();
              }
              if ($cPath_array) {
                for($i = 0, $n = sizeof($cPath_array) - 1; $i < $n; $i++) {
                  if ($cPath_back == '') {
                    $cPath_back .= $cPath_array[$i];
                  } else {
                   $cPath_back .= '_' . $cPath_array[$i];
                  }
                }
              }
              if ($cPath_back != '') {
                $cPath_back = 'cPath=' . $cPath_back;
              }

              if (count($cPath_array) > 0 && $_GET['cPath'] != '0') {
                ?>
                 <tr class="dataTableRow" onmouseover="this.className='dataTableRowOver';this.style.cursor='pointer'" onmouseout="this.className='dataTableRow'">
                   <td class="categories_view_data txta-c">--</td>
                   <td class="categories_view_data txta-c">--</td>
                   <td class="categories_view_data txta-c">--</td>
                   <?php
                   if ( USE_ADMIN_THUMBS_IN_LIST=='true' ) {
                   ?>
                     <td class="categories_view_data txta-c">--</td>
                   <?php
                   }
                   ?>
                   <td class="categories_view_data txta-l" style="padding-left: 5px;">
                     <?php
                     echo '<a href="' . xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) .$cPath_back). '">'.xtc_image(DIR_WS_ICONS . 'folder_parent.gif', ICON_FOLDER) .' ..</a>';
                     ?>
                   </td>
                   <?php                 
                   if (STOCK_CHECK == 'true') {
                   ?>
                     <td class="categories_view_data txta-c">--</td>
                   <?php
                   }
                   ?>
                   <td class="categories_view_data txta-c">--</td>
                   <td class="categories_view_data txta-c">--</td>
                   <td class="categories_view_data txta-c">--</td>
                   <td class="categories_view_data txta-c">--</td>
                   <td class="categories_view_data txta-c">--</td>
                 </tr>
                 <?php
              }

               while ($categories = xtc_db_fetch_array($categories_query)) {

                 if (xtc_not_null($search)) {
                   $cPath = xtc_get_category_path($categories['parent_id']);
                   $cPath_full = xtc_get_category_path($categories['categories_id']);
                 }

                 $categories_count++;
                 $rows++;
                 if (((!isset($_GET['cID']) || $_GET['cID'] == '') && !isset($_GET['pID']) || (isset($_GET['cID']) && ($_GET['cID'] == $categories['categories_id']))) && !isset($cInfo) && (substr($action, 0, 4) != 'new_') ) {
                   $cInfo = new objectInfo($categories);
                   $cInfo->cPath = $cPath;
                 }
                 if (isset($cInfo) && is_object($cInfo) && ($categories['categories_id'] == $cInfo->categories_id) ) {
                     echo '<tr class="dataTableRowSelected" onmouseover="this.style.cursor=\'pointer\'" data-event="'.xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array ('cID', 'pID', 'action')).'cID='.$cInfo->categories_id.'&action=edit_category').'">' . "\n";
                 } else {
                     echo '<tr class="dataTableRow" onmouseover="this.className=\'dataTableRowOver\';this.style.cursor=\'pointer\'" onmouseout="this.className=\'dataTableRow\'" data-event="'.xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array ('cID', 'pID')).'cID='.$categories['categories_id']).'">' . "\n";
                 }
                 $checked = isset($_POST['multi_categories']) && is_array($_POST['multi_categories']) && in_array($categories['categories_id'], $_POST['multi_categories']) ? true : false; 
                 ?>
                   <td class="categories_view_data txta-c"><?php echo xtc_draw_checkbox_field('multi_categories[]', $categories['categories_id'], $checked); ?></td>
                   <td class="categories_view_data txta-c">--</td>
                   <td class="categories_view_data txta-c"><?php echo $categories['sort_order']; ?></td>
                   <?php
                   if ( USE_ADMIN_THUMBS_IN_LIST=='true' ) {
                     ?>
                     <td class="categories_view_data txta-c">
                       <?php
                       echo xtc_info_image_c($categories['categories_image'], $categories['categories_image'], '','',$admin_thumbs_size);
                       ?>
                     </td>
                     <?php
                   }
                   ?>
                   <td class="categories_view_data txta-l" style="padding-left: 5px;">
                     <?php
                     echo '<a href="' . xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . 'cPath=' . xtc_get_category_path($categories['categories_id'])) . '">' . xtc_image(DIR_WS_ICONS . 'folder.gif', ICON_FOLDER, '', '', $icon_padding) . '</a>';
                     echo '<a href="' . xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . 'cPath=' . $cPath . '&cID=' . $categories['categories_id']. '&action=edit_category') . '">' . xtc_image(DIR_WS_ICONS . 'icon_edit.gif', ICON_EDIT, '', '', $icon_padding) . '</a>';
                     echo '<span style="vertical-align: 3px;">'.$categories['categories_name'].'</span>';
                     ?>
                   </td>
                   <?php
                   // check product and attributes stock
                   if (STOCK_CHECK == 'true') {
                     echo '<td class="categories_view_data txta-c">--</td>';
                   }
                   ?>
                   <td class="categories_view_data txta-c">
                     <?php
                     //show status icons (green & red circle) with links
                     if ($categories['categories_status'] == '1') {
                       echo xtc_image(DIR_WS_IMAGES . 'icon_status_green.gif', IMAGE_ICON_STATUS_GREEN, 12, 12) . '<a onclick="return postLink(this, event);" href="' . xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . 'action=setcflag&flag=0&cID=' . $categories['categories_id'] . '&cPath=' . $cPath) . '">&nbsp;&nbsp;' . xtc_image(DIR_WS_IMAGES . 'icon_status_red_light.gif', IMAGE_ICON_STATUS_RED_LIGHT, 12, 12) . '</a>';
                     } else {
                       echo '<a onclick="return postLink(this, event);" href="' . xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . 'action=setcflag&flag=1&cID=' . $categories['categories_id'] . '&cPath=' . $cPath) . '">' . xtc_image(DIR_WS_IMAGES . 'icon_status_green_light.gif', IMAGE_ICON_STATUS_GREEN_LIGHT, 12, 12) . '</a>&nbsp;&nbsp;' . xtc_image(DIR_WS_IMAGES . 'icon_status_red.gif', IMAGE_ICON_STATUS_RED, 12, 12);
                     }
                     ?>
                   </td>
                   <td class="categories_view_data txta-c">--</td>
                   <td class="categories_view_data txta-c">--</td>
                   <td class="categories_view_data txta-c">--</td>
                   <td class="categories_view_data txta-c">
                     <?php
                     //if active category, show arrow, else show symbol with link (action col)
                     if (isset($cInfo) && (is_object($cInfo)) && ($categories['categories_id'] == $cInfo->categories_id) ) {
                       echo xtc_image(DIR_WS_IMAGES . 'icon_arrow_right.gif', ICON_ARROW_RIGHT);
                     } else {
                       echo '<a href="' . xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . 'cPath=' . $cPath . '&cID=' . $categories['categories_id']) . '">' . xtc_image(DIR_WS_IMAGES . 'icon_arrow_grey.gif', IMAGE_ICON_INFO) . '</a>';
                     }
                     ?>
                   </td>
                 </tr>
               <?php
               // ----------------------------------------------------------------------------------------------------- //
               } // WHILE loop to display categories ENDS
               // ----------------------------------------------------------------------------------------------------- //
             }

             //get products data
             $products_count = 0;
             if (xtc_not_null($search) || xtc_not_null($search_id)) {
               include(DIR_FS_INC . 'xtc_parse_search_string.inc.php');

               //build query
               $add_select = 's.specials_new_products_price,specials_quantity,expires_date,s.status as specials_status,'; 
               
               require_once(DIR_FS_INC.'auto_include.inc.php');
               foreach(auto_include(DIR_FS_ADMIN.'includes/extra/modules/categories_view/products_search/','php') as $file) require ($file);
               
               $add_select .= (defined('ADD_SELECT_PRODUCT') && ADD_SELECT_PRODUCT != '' ? ADD_SELECT_PRODUCT : '');
               
               $select_str = "SELECT DISTINCT $add_select
                                              p.products_tax_class_id,
                                              p.products_id,
                                              p.products_ordered,
                                              p.products_sort,
                                              p.products_quantity,
                                              p.products_image,
                                              p.products_model,
                                              p.products_price,
                                              p.products_discount_allowed,
                                              p.products_date_added,
                                              p.products_last_modified,
                                              p.products_date_available,
                                              p.products_status,
                                              p.products_startpage,
                                              p.products_startpage_sort,
                                              p2c.categories_id,
                                              IFNULL(s.specials_new_products_price, p.products_price) AS price,
                                              pd.products_name ";

               $from_str  = " FROM ".TABLE_PRODUCTS." AS p ";
               $from_str .= "LEFT JOIN ".TABLE_PRODUCTS_DESCRIPTION." AS pd ON (p.products_id = pd.products_id) ";
               $from_str .= "JOIN ".TABLE_PRODUCTS_TO_CATEGORIES." AS p2c ON (p.products_id = p2c.products_id) ";
               if (ADMIN_SEARCH_IN_ATTR == 'true') {
                 $from_str .= "LEFT OUTER JOIN ".TABLE_PRODUCTS_ATTRIBUTES." AS pa ON (p.products_id = pa.products_id) ";
                 $from_str .= "LEFT OUTER JOIN ".TABLE_PRODUCTS_OPTIONS_VALUES." AS pov ON (pa.options_values_id = pov.products_options_values_id) ";
               }
               $from_str .= "LEFT OUTER JOIN ".TABLE_SPECIALS." AS s ON (p.products_id = s.products_id) AND s.status = '1' AND (now() >= s.start_date OR s.start_date IS NULL) ";
               //where-string
               $where_str = " WHERE pd.language_id = '".(int) $_SESSION['languages_id']."'";
               $where_str .= ((int)$current_category_id > 0) ? " AND p2c.categories_id = '" . (int)$current_category_id ."'" : '';

               if (isset($_GET['mID']) && $_GET['mID'] != '') {
                 $where_str .= " AND p.manufacturers_id = '".(int)$_GET['mID']."'";
               }
               if (isset($_GET['status']) && $_GET['status'] != '') {
                 $where_str .= " AND p.products_status = '".(int)$_GET['status']."'";
               }
               
               $products_search_where = '';
               foreach(auto_include(DIR_FS_ADMIN.'includes/extra/modules/categories_view/products_search_where/','php') as $file) require ($file);
               $where_str .= $products_search_where;

               //go for keywords... this is the main search process
               if (xtc_not_null($search)) {
                 if (xtc_parse_search_string(stripslashes($search), $search_keywords)) {
                   $where_str .= " AND ( ";
                   for ($i = 0, $n = sizeof($search_keywords); $i < $n; $i ++) {
                     switch ($search_keywords[$i]) {
                       case '(' :
                       case ')' :
                       case 'and' :
                       case 'or' :
                         $where_str .= " ".$search_keywords[$i]." ";
                         break;
                       default :
                         $ent_keyword = encode_htmlentities($search_keywords[$i]);
                         $ent_keyword = ($ent_keyword != $search_keywords[$i]) ? xtc_db_input($ent_keyword) : false;
                         $keyword = xtc_db_input($search_keywords[$i]);
                         $where_str .= " ( ";
                         $where_str .= "pd.products_keywords LIKE ('%".$keyword."%') ";
                         $where_str .= ($ent_keyword) ? "OR pd.products_keywords LIKE ('%".$ent_keyword."%') " : '';
                         if (ADMIN_SEARCH_IN_DESC == 'true') {
                           $where_str .= "OR pd.products_description LIKE ('%".$keyword."%') ";
                           $where_str .= ($ent_keyword) ? "OR pd.products_description LIKE ('%".$ent_keyword."%') " : '';
                           $where_str .= "OR pd.products_short_description LIKE ('%".$keyword."%') ";
                           $where_str .= ($ent_keyword) ? "OR pd.products_short_description LIKE ('%".$ent_keyword."%') " : '';
                         }
                         $where_str .= "OR pd.products_name LIKE ('%".$keyword."%') ";
                         $where_str .= ($ent_keyword) ? "OR pd.products_name LIKE ('%".$ent_keyword."%') " : '';
                         $where_str .= "OR p.products_model LIKE ('%".$keyword."%') ";
                         $where_str .= ($ent_keyword) ? "OR p.products_model LIKE ('%".$ent_keyword."%') " : '';
                         $where_str .= "OR p.products_manufacturers_model LIKE ('%".$keyword."%') ";
                         $where_str .= ($ent_keyword) ? "OR p.products_manufacturers_model LIKE ('%".$ent_keyword."%') " : '';
                         $where_str .= "OR p.products_ean LIKE ('%".$keyword."%') ";
                         $where_str .= ($ent_keyword) ? "OR p.products_ean LIKE ('%".$ent_keyword."%') " : '';
                         if (defined('ADD_WHERE_SEARCH') && ADD_WHERE_SEARCH != '') {
                            $add_where = explode(',',ADD_WHERE_SEARCH);
                            if (count($add_where)) {
                              foreach($add_where as $entry) {
                                $entry = trim($entry);
                                if ($entry != '') {
                                  $where_str .= "OR ". $entry ." LIKE ('%".$keyword."%') ";
                                  $where_str .= $ent_keyword ? "OR ". $entry ." LIKE ('%".$ent_keyword."%') " : '';
                                }
                              }
                            }
                         }
                         if (ADMIN_SEARCH_IN_ATTR == 'true') {
                           $where_str .= "OR pa.attributes_model LIKE ('%".$keyword."%') ";
                           $where_str .= ($ent_keyword) ? "OR pa.attributes_model LIKE ('%".$ent_keyword."%') " : '';
                           $where_str .= "OR (pov.products_options_values_name LIKE ('%".$keyword."%') ";
                           $where_str .= ($ent_keyword) ? "OR pov.products_options_values_name LIKE ('%".$ent_keyword."%') " : '';
                           $where_str .= "AND pov.language_id = '".(int) $_SESSION['languages_id']."')";
                         }
                         $where_str .= " ) ";
                         break;
                     }
                   }
                   $where_str .= " ) GROUP BY p.products_id ORDER BY " . $prodsort;
                 }
               } elseif (xtc_not_null($search_id)) {
                 $where_str .= " AND p.products_id = '" . (int)$search_id . "' ";
                 $where_str .= " GROUP BY p.products_id ORDER BY " . $prodsort;
               }

               //glue together
               $listing_sql = $select_str.$from_str.$where_str;
               $products_split = new splitPageResults($_GET['page'], $page_max_display_results, $listing_sql, $products_query_numrows, 'p.products_id', 'pID');
               $products_query = xtc_db_query($listing_sql);
             } else {
                $add_where = '';
                $add_join = '';
                //display products from a manufacturer
                if (isset($_GET['mID']) && $_GET['mID'] != '') {
                  $add_where = "WHERE p.manufacturers_id = '".(int)$_GET['mID']."'";
                  if ($current_category_id == 0 && !xtc_not_null($search) && !xtc_not_null($search_id)) {
                    $add_where .= " AND p.products_startpage = 1";
                  } else {                  
                    $add_join = "JOIN " . TABLE_PRODUCTS_TO_CATEGORIES . " p2c ON p.products_id = p2c.products_id AND p2c.categories_id = '" . $current_category_id . "'";
                  }
                //display "products on startpage", no entry in table produtcs_to_categories used
                } elseif ($current_category_id == 0 && !xtc_not_null($search) && !xtc_not_null($search_id)) {
                  $add_where = 'WHERE p.products_startpage = 1';
                //display products in categories
                } else {
                  $add_join = "JOIN " . TABLE_PRODUCTS_TO_CATEGORIES . " p2c ON p.products_id = p2c.products_id AND p2c.categories_id = '" . $current_category_id . "'";
                }
                
                if (isset($_GET['status']) && $_GET['status'] != '') {
                  $add_where .= (($add_where != '') ? " AND" : " WHERE")." p.products_status = '".(int)$_GET['status']."'";
                }
                
                $add_join .= "LEFT OUTER JOIN ".TABLE_SPECIALS." AS s ON (p.products_id = s.products_id) AND s.status = '1' AND (now() >= s.start_date OR s.start_date IS NULL) ";
                $add_select = 's.specials_new_products_price,specials_quantity,expires_date,s.status as specials_status,';
                
                require_once(DIR_FS_INC.'auto_include.inc.php');
                foreach(auto_include(DIR_FS_ADMIN.'includes/extra/modules/categories_view/products_search/','php') as $file) require ($file);
               
                $add_select .= (defined('ADD_SELECT_PRODUCT') && ADD_SELECT_PRODUCT != '' ? ADD_SELECT_PRODUCT : '');
                
                $select_str = "SELECT $add_select
                                      p.products_tax_class_id,
                                      p.products_sort,
                                      p.products_id,
                                      p.products_ordered,
                                      p.products_quantity,
                                      p.products_image,
                                      p.products_model,
                                      p.products_price,
                                      p.products_discount_allowed,
                                      p.products_date_added,
                                      p.products_last_modified,
                                      p.products_date_available,
                                      p.products_status,
                                      p.products_startpage,
                                      p.products_startpage_sort,
                                      IFNULL(s.specials_new_products_price, p.products_price) AS price,
                                      pd.products_name
                                 FROM " . TABLE_PRODUCTS . " p
                            LEFT JOIN " . TABLE_PRODUCTS_DESCRIPTION . " pd ON p.products_id = pd.products_id AND pd.language_id = '" . (int)$_SESSION['languages_id'] . "'
                                      " . $add_join . $add_where ."
                             ORDER BY " . $prodsort;
                
                $products_split = new splitPageResults($_GET['page'], $page_max_display_results, $select_str, $products_query_numrows, 'p.products_id', 'pID');
                $products_query = xtc_db_query($select_str);
             }

             // ----------------------------------------------------------------------------------------------------- //
             // WHILE loop to display products STARTS
             // ----------------------------------------------------------------------------------------------------- //

             $products_row_hooks = auto_include(DIR_FS_ADMIN.'includes/extra/modules/categories_view/products_row/','php');
             while ($products = xtc_db_fetch_array($products_query)) {
               if (xtc_not_null($search)) {
                 $cPath = xtc_get_category_path($products['categories_id']);
               }
               $products_count++;
               $rows++;
               $products_name_suffix = '';
               foreach ($products_row_hooks as $file) require ($file);
               // Get categories_id for product if search
               if (((!isset($_GET['pID']) || $_GET['pID'] == '') && !isset($_GET['cID']) || (isset($_GET['pID']) && $_GET['pID'] == $products['products_id'])) && !isset($pInfo) && !isset($cInfo) && (substr($action, 0, 4) != 'new_') ) {
                 // find out the rating average from customer reviews
                 $reviews_query = xtc_db_query("SELECT (avg(reviews_rating) / 5 * 100) AS average_rating FROM " . TABLE_REVIEWS . " WHERE products_id = '" . (int)$products['products_id'] . "'");
                 $reviews = xtc_db_fetch_array($reviews_query);
                 $pInfo_array = array_merge($products, $reviews);
                 $pInfo = new objectInfo($pInfo_array);
                 $pInfo->cPath = $cPath;
               }
               if (isset($pInfo) && (is_object($pInfo)) && ($products['products_id'] == $pInfo->products_id) ) {
                 echo '<tr class="dataTableRowSelected" onmouseover="this.style.cursor=\'pointer\'" data-event="'.xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array ('pID', 'cID', 'action')).'pID='.$pInfo->products_id.'&action=new_product').'">' . "\n";
               } else {
                 echo '<tr class="dataTableRow" onmouseover="this.className=\'dataTableRowOver\';this.style.cursor=\'pointer\'" onmouseout="this.className=\'dataTableRow\'" data-event="'.xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array ('pID', 'cID', 'action')).'pID='.$products['products_id']).'">' . "\n";
               }
                 //checkbox again after submit and before final submit
                 $is_checked = false;
                 if (isset($_POST['multi_products']) && is_array($_POST['multi_products'])) {
                   if (in_array($products['products_id'], $_POST['multi_products'])) {
                     $is_checked = true;
                   }
                 }
                 ?>
                 <td class="categories_view_data txta-c">
                   <?php echo xtc_draw_checkbox_field('multi_products[]', $products['products_id'], $is_checked); ?>
                 </td>
                 <?php
                 if ($products['products_model'] !='' ) {
                   ?>
                   <td class="categories_view_data txta-c">
                     <?php echo encode_model_number($products['products_model']); ?>
                   </td>
                   <?php
                 } else {
                   ?>
                    <td class="categories_view_data txta-c">--</td>
                   <?php
                 }
                 ?>
                 <td class="categories_view_data txta-c">
                   <?php
                   if ($current_category_id == 0 && !xtc_not_null($search) && !xtc_not_null($search_id)) {
                       echo $products['products_startpage_sort'];
                   } else {
                       echo $products['products_sort'];
                   }
                   ?>
                 </td>
                 <?php
                 if (USE_ADMIN_THUMBS_IN_LIST=='true') { ?>
                   <td class="categories_view_data txta-c">
                     <?php
                     echo xtc_product_thumb_image($products['products_image'], $products['products_name'], '','',$admin_thumbs_size);
                     ?>
                   </td>
                   <?php
                 }
                 ?>
                 <td class="categories_view_data txta-l" style="padding-left: 8px;">
                   <?php
                   echo '<a href="'. xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . 'cPath=' . $cPath . '&pID=' . $products['products_id'] ) . '&action=new_product' . '">' . xtc_image(DIR_WS_ICONS . 'icon_edit.gif', ICON_EDIT, '', '', $icon_padding). '</a>';
                   if (function_exists('attributes_iframe_link')) {
                     echo attributes_iframe_link($products['products_id'], true);
                   } else {
                     echo '<a href="'. xtc_href_link(FILENAME_PRODUCTS_ATTRIBUTES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . 'cpath=' . $cPath . '&current_product_id=' . $products['products_id'] ) . '&action=edit' . '">' . xtc_image(DIR_WS_ICONS . 'icon_edit_attr.gif', BUTTON_EDIT_ATTRIBUTES,'', '', $icon_padding). '</a>';
                   }
                   if (function_exists('tags_iframe_link')) {
                     echo tags_iframe_link($products['products_id'], true);
                   } else {
                     echo '<a href="'. xtc_href_link(FILENAME_PRODUCTS_TAGS, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . 'cpath=' . $cPath . '&current_product_id=' . $products['products_id'] ) . '&action=edit' . '">' . xtc_image(DIR_WS_ICONS . 'icon_edit_tags.gif', TEXT_PRODUCTS_TAGS,'', '', $icon_padding). '</a>';
                   }
                   echo '<span style="vertical-align: 3px;">'.$products['products_name'].$products_name_suffix.'</span>';
                   ?>
                 </td>
                 <?php
                 // check product and attributes stock
                 if (STOCK_CHECK == 'true') { ?>
                   <td class="categories_view_data txta-c">
                     <?php echo check_stock($products['products_id']);
                     echo '&nbsp;'.$products['products_quantity'];
                     ?>
                   </td>
                   <?php
                 }
                 ?>
                 <td class="categories_view_data txta-c">
                   <?php
                   if ($products['products_status'] == '1') {
                     echo xtc_image(DIR_WS_IMAGES . 'icon_status_green.gif', IMAGE_ICON_STATUS_GREEN, 12, 12) . '<a onclick="return postLink(this, event);" href="' . xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . 'action=setpflag&flag=0&pID=' . $products['products_id'] . '&cPath=' . $cPath) . '">&nbsp;&nbsp;' . xtc_image(DIR_WS_IMAGES . 'icon_status_red_light.gif', IMAGE_ICON_STATUS_RED_LIGHT, 12, 12) . '</a>';
                   } else {
                     echo '<a onclick="return postLink(this, event);" href="' . xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . 'action=setpflag&flag=1&pID=' . $products['products_id'] . '&cPath=' . $cPath) . '">' . xtc_image(DIR_WS_IMAGES . 'icon_status_green_light.gif', IMAGE_ICON_STATUS_GREEN_LIGHT, 12, 12) . '&nbsp;&nbsp;</a>' . xtc_image(DIR_WS_IMAGES . 'icon_status_red.gif', IMAGE_ICON_STATUS_RED, 12, 12);
                   }
                   ?>
                 </td>
                 <td class="categories_view_data txta-c">
                   <?php
                   if ($products['products_startpage'] == '1') {
                     echo xtc_image(DIR_WS_IMAGES . 'icon_status_green.gif', IMAGE_ICON_STATUS_GREEN, 12, 12) . '<a onclick="return postLink(this, event);" href="' . xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . 'action=setsflag&flag=0&pID=' . $products['products_id'] . '&cPath=' . $cPath) . '">&nbsp;&nbsp;' . xtc_image(DIR_WS_IMAGES . 'icon_status_red_light.gif', IMAGE_ICON_STATUS_RED_LIGHT, 12, 12) . '</a>';
                   } else {
                     echo '<a onclick="return postLink(this, event);" href="' . xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . 'action=setsflag&flag=1&pID=' . $products['products_id'] . '&cPath=' . $cPath) . '">' . xtc_image(DIR_WS_IMAGES . 'icon_status_green_light.gif', IMAGE_ICON_STATUS_GREEN_LIGHT, 12, 12) . '&nbsp;&nbsp;</a>' . xtc_image(DIR_WS_IMAGES . 'icon_status_red.gif', IMAGE_ICON_STATUS_RED, 12, 12);
                   }
                   ?>
                 </td>
                 <td class="categories_view_data txta-c">
                   <?php
                   $price = $products['products_price'];
                   if (PRICE_IS_BRUTTO == 'true') {
                    $tax_rate = xtc_get_tax_rate($products['products_tax_class_id']);
                    $price = ($price*($tax_rate+100)/100);
                   }
                   if ($products['specials_status'] == 1) {
                     $price_special = $products['specials_new_products_price'];
                     if (PRICE_IS_BRUTTO == 'true') {
                      $price_special = ($price_special*($tax_rate+100)/100);
                     }
                     echo '<div class="oldPrice">'.$currencies->format($price) . '</div>'. 
                     '<div class="specialPrice">'.$currencies->format($price_special) . '</div>';
                   } else {
                     echo $currencies->format($price);
                   }
                   ?>
                 </td>
                 <td class="categories_view_data txta-c">
                   <?php
                   // Show Max Allowed discount
                   echo $products['products_discount_allowed'] . ' %';
                   ?>
                 </td>
                 <td class="categories_view_data txta-c">
                   <?php
                   if (isset($pInfo) && (is_object($pInfo)) && ($products['products_id'] == $pInfo->products_id) ) {
                     echo xtc_image(DIR_WS_IMAGES . 'icon_arrow_right.gif', '');
                   } else {
                     echo '<a href="' . xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . 'cPath=' . $cPath . '&pID=' . $products['products_id']) . '">' . xtc_image(DIR_WS_IMAGES . 'icon_arrow_grey.gif', IMAGE_ICON_INFO) . '</a>';
                   }
                   ?>
                 </td>
               </tr>
               <?php
             // ----------------------------------------------------------------------------------------------------- //
             } //WHILE loop to display products ENDS
             // ----------------------------------------------------------------------------------------------------- //
             ?>              
            </table>             
            <!-- categories and products table ENDS -->
          </td>
          <!-- categories & products column ENDS -->
          <?php
          $heading = array();
          $contents = array();

          switch ($action) {
            case 'multi_action':
              // --------------------
              // multi_move confirm
              // --------------------
              $params = '';
              if (isset($_POST['multi_move']) && xtc_not_null($_POST['multi_move'])) {
                $heading[]  = array('text' => '<b>' . TEXT_INFO_HEADING_MOVE_ELEMENTS . '</b>');
                if (isset($_POST['multi_categories']) && is_array($_POST['multi_categories'])) {
                  foreach ($_POST['multi_categories'] AS $multi_category) {
                    $category = xtc_get_category_data($multi_category);
                    $category_childs   = array('childs_count'   => $catfunc->count_category_childs($multi_category));
                    $category_products = array('products_count' => $catfunc->count_category_products($multi_category, true));
                    $cInfo_array = array_merge($category, $category_childs, $category_products);
                    $cInfo = new objectInfo($cInfo_array);
                    $contents[] = array('text' => '<b>' . $cInfo->categories_name . '</b>');
                    if ($cInfo->childs_count > 0) {
                      $contents[] = array('text' => '<div class="messageStackError">'.sprintf(TEXT_MOVE_WARNING_CHILDS, $cInfo->childs_count).'</div>');
                    }
                    if ($cInfo->products_count > 0) {
                      $contents[] = array('text' => '<div class="messageStackError">'.sprintf(TEXT_MOVE_WARNING_PRODUCTS, $cInfo->products_count).'</div>');
                    }
                  }
                  $category_tree = xtc_get_category_tree();
                  $params = ((isset($cInfo) && is_object($cInfo)) ? '&cID=' . $cInfo->categories_id : '');
                }

                $dispnone = '';
                if (isset($_POST['multi_products']) && is_array($_POST['multi_products'])) {
                  if ($current_category_id != 0) {
                    foreach ($_POST['multi_products'] AS $multi_product) {
                      $contents[] = array('text' => '<b>' . xtc_get_products_name($multi_product) . '</b>');
                      $contents[] = array('text' => xtc_output_generated_category_path($multi_product, 'product'));
                      $contents[] = array('text' => '<hr noshade>');
                    }
                    $category_tree = xtc_get_category_tree('0','','0');
                  } else {
                    $contents[] = array('text' => '<div class="messageStackError">'.TEXT_NO_MOVE_POSSIBLE.'</div>');
                    $dispnone = ' dispnone';
                  }
                  $params = ((isset($pInfo) && is_object($pInfo)) ? '&pID=' . $pInfo->products_id : '');
                }
                
                if (isset($category_tree) && is_array($category_tree)) {
                  $contents[] = array('text' => '<strong>' . TEXT_MOVE_ALL . '</strong>');
                  $contents[] = array('text' => xtc_draw_pull_down_menu('move_to_category_id', $category_tree, $current_category_id));
                }

                //add current category id, for moving products
                $contents[] = array('text' => '<input type="hidden" name="src_category_id" value="' . $current_category_id . '">');
                $contents[] = array('align' => 'center', 'text' => '<input class="button'.$dispnone.'" type="submit" name="multi_move_confirm" value="' . BUTTON_MOVE . '"> <a class="button" href="' . xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . (isset($_GET['cPath']) ? 'cPath=' . $cPath : '') . $params) . '">' . BUTTON_CANCEL . '</a>');
              }
              // multi_move confirm ENDS

              // --------------------
              // multi_delete confirm
              // --------------------
              if (isset($_POST['multi_delete']) && xtc_not_null($_POST['multi_delete'])) {
                $heading[]  = array('text' => '<b>' . TEXT_INFO_HEADING_DELETE_ELEMENTS . '</b>');
                $contents[] = array('text' => '<a class="button" href="javascript:SwitchCheckDeleteConfirm()" onclick="this.blur()">' . BUTTON_REVERSE_SELECTION . '</a>');
                $contents[] = array('text' => '<hr noshade>');

                if (isset($_POST['multi_categories']) && is_array($_POST['multi_categories'])) {
                  foreach ($_POST['multi_categories'] AS $multi_category) {
                    $category = xtc_get_category_data($multi_category);
                    $category_childs   = array('childs_count'   => $catfunc->count_category_childs($multi_category));
                    $category_products = array('products_count' => $catfunc->count_category_products($multi_category, true));
                    $cInfo_array = array_merge($category, $category_childs, $category_products);
                    $cInfo = new objectInfo($cInfo_array);
                    $contents[] = array('text' => '<b>' . $cInfo->categories_name . '</b>');
                    if ($cInfo->childs_count > 0) {
                      $contents[] = array('text' => '<div class="messageStackError">'.sprintf(TEXT_DELETE_WARNING_CHILDS, $cInfo->childs_count).'</div>');
                    }
                    if ($cInfo->products_count > 0) {
                      $contents[] = array('text' => '<div class="messageStackError">'.sprintf(TEXT_DELETE_WARNING_PRODUCTS, $cInfo->products_count).'</div>');
                    }
                    foreach(auto_include(DIR_FS_ADMIN.'includes/extra/modules/categories_view/multi_delete_category/','php') as $file) require ($file);
                  }
                  $params = ((isset($cInfo) && is_object($cInfo)) ? '&cID=' . $cInfo->categories_id : '');
                }

                if (isset($_POST['multi_products']) && is_array($_POST['multi_products'])) {
                  foreach ($_POST['multi_products'] AS $multi_product) {
                    $contents[] = array('text' => '<b>' . xtc_get_products_name($multi_product) . '</b>');
                    $product_categories_string = '';
                    $product_categories = xtc_generate_category_path($multi_product, 'product');
                    for ($i = 0, $n = sizeof($product_categories); $i < $n; $i++) {
                      $category_path = '';
                      for ($j = 0, $k = sizeof($product_categories[$i]); $j < $k; $j++) {
                        $category_path .= $product_categories[$i][$j]['text'] . '&nbsp;&gt;&nbsp;';
                      }
                      $category_path = substr($category_path, 0, -16);
                      $product_categories_string .= xtc_draw_checkbox_field('multi_products_categories['.$multi_product.'][]', $product_categories[$i][sizeof($product_categories[$i])-1]['id'], true) . '&nbsp;' . $category_path . '<br />';
                    }
                    $product_categories_string = substr($product_categories_string, 0, -4);
                    $contents[] = array('text' => $product_categories_string);
                    foreach(auto_include(DIR_FS_ADMIN.'includes/extra/modules/categories_view/multi_delete_product/','php') as $file) require ($file);
                    $contents[] = array('text' => '<hr noshade>');
                  }
                  $params = ((isset($pInfo) && is_object($pInfo)) ? '&pID=' . $pInfo->products_id : '');
                }

                $contents[] = array('align' => 'center', 'text' => '<input class="button" type="submit" name="multi_delete_confirm" value="' . BUTTON_DELETE . '"> <a class="button" href="' . xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . (isset($_GET['cPath']) ? 'cPath=' . $cPath : '') . $params) . '">' . BUTTON_CANCEL . '</a>');
              }
              // multi_delete confirm ENDS

              // --------------------
              // multi_copy confirm
              // --------------------
              if (isset($_POST['multi_copy']) && xtc_not_null($_POST['multi_copy'])) {
                $heading[]  = array('text' => '<b>' . TEXT_INFO_HEADING_COPY_TO . '</b>');
                $contents[] = array('text' => '<a class="button" href="javascript:SwitchCheckCopyConfirm()" onclick="this.blur()">' . BUTTON_REVERSE_SELECTION . '</a>');
                $contents[] = array('text' => '<hr noshade>');
                
                if (isset($_POST['multi_categories']) && is_array($_POST['multi_categories'])) {
                  foreach ($_POST['multi_categories'] AS $multi_category) {
                    $category = xtc_get_category_data($multi_category);
                    $category_childs   = array('childs_count'   => $catfunc->count_category_childs($multi_category));
                    $category_products = array('products_count' => $catfunc->count_category_products($multi_category, true));
                    $cInfo_array = array_merge($category, $category_childs, $category_products);
                    $cInfo = new objectInfo($cInfo_array);
                    $contents[] = array('text' => '<b>' . $cInfo->categories_name . '</b>');
                    if ($cInfo->childs_count > 0) {
                      $contents[] = array('text' => sprintf(TEXT_MOVE_WARNING_CHILDS, $cInfo->childs_count));
                    }
                    if ($cInfo->products_count > 0) {
                      $contents[] = array('text' => sprintf(TEXT_MOVE_WARNING_PRODUCTS, $cInfo->products_count));
                    }
                  }
                  $params = ((isset($cInfo) && is_object($cInfo)) ? '&cID=' . $cInfo->categories_id : '');
                }

                if (isset($_POST['multi_products']) && is_array($_POST['multi_products'])) {
                  foreach ($_POST['multi_products'] AS $multi_product) {
                    $contents[] = array('text' => '<b>' . xtc_get_products_name($multi_product) . '</b>');
                    $contents[] = array('text' => xtc_output_generated_category_path($multi_product, 'product'));
                    $contents[] = array('text' => '<hr noshade>');
                  }
                  $category_tree = xtc_get_category_tree('0','','0');
                  $params = ((isset($pInfo) && is_object($pInfo)) ? '&pID=' . $pInfo->products_id : '');
                } else {
                  $category_tree = xtc_get_category_tree();
                }

                if (QUICKLINK_ACTIVATED == 'true') {
                  $contents[] = array('text' => '<b>'.TEXT_MULTICOPY.'</b><br />'.TEXT_MULTICOPY_DESC);
                  if (isset($_POST['multi_products']) && is_array($_POST['multi_products'])) {
                    $cat_tree = xtc_get_category_tree('0','','0');
                  } else {
                    $cat_tree = xtc_get_category_tree();
                  }
                  $tree='';
                  for ($i=0;$n=sizeof($cat_tree),$i<$n;$i++) {
                    $tree .= xtc_draw_checkbox_field('dest_cat_ids[]', $cat_tree[$i]['id']) . ' ' . $cat_tree[$i]['text'].'<br />';
                  }
                  $contents[] = array('text' => $tree.'<br /><hr noshade>');
                  $contents[] = array('text' => '<b>'.TEXT_SINGLECOPY.'</b><br />'.TEXT_SINGLECOPY_DESC.'<br /><br />');
                }

                $contents[] = array('text' => '<b>' . TEXT_SINGLECOPY_CATEGORY);
                $contents[] = array('text' => xtc_draw_pull_down_menu('dest_category_id', $category_tree, $current_category_id) . '<hr noshade>');
                $contents[] = array('text' => '<strong>' . TEXT_HOW_TO_COPY . '</strong><br />' . xtc_draw_radio_field('copy_as', 'link', true) . ' ' . TEXT_COPY_AS_LINK . '<br />' . xtc_draw_radio_field('copy_as', 'duplicate') . ' ' . TEXT_COPY_AS_DUPLICATE . '<br /><hr noshade>');
                $contents[] = array('text' => TEXT_HOW_TO_LINK . '<br />' . xtc_draw_checkbox_field('link_to_product', 'link_to_product', false, '', 'class="copy_as"') . ' ' . TEXT_HOW_TO_LINK_INFO . '<br /><hr noshade>');
                $contents[] = array('text' => '<strong>' . TEXT_ATTRIBUTE_COPY . '</strong><br />' . xtc_draw_checkbox_field('attr_copy', 'attr_copy', false, '', 'class="copy_as"') . ' ' . TEXT_ATTRIBUTE_COPY_INFO . '<br /><hr noshade>');
                $contents[] = array('text' => '<strong>' . TEXT_CONTENT_COPY . '</strong><br />' . xtc_draw_checkbox_field('cnt_copy', 'cnt_copy', false, '', 'class="copy_as"') . ' ' . TEXT_CONTENT_COPY_INFO . '<br /><hr noshade>');
                $contents[] = array('text' => '<strong>' . TEXT_LINKS_COPY . '</strong><br />' . xtc_draw_checkbox_field('links_copy', 'links_copy', false, '', 'class="copy_as"') . ' ' . TEXT_LINKS_COPY_INFO . '<br /><hr noshade>');
                $contents[] = array('text' => '<strong>' . TEXT_TAGS_COPY . '</strong><br />' . xtc_draw_checkbox_field('tags_copy', 'tags_copy', false, '', 'class="copy_as"') . ' ' . TEXT_TAGS_COPY_INFO . '<br /><hr noshade>');
                $contents[] = array('text' => '<strong>' . TEXT_XSELL_COPY . '</strong><br />' . xtc_draw_checkbox_field('xsell_copy', 'xsell_copy', false, '', 'class="copy_as"') . ' ' . TEXT_XSELL_COPY_INFO . '<br /><hr noshade>');
                $contents[] = array('align' => 'center', 'text' => '<input class="button" type="submit" name="multi_copy_confirm" value="' . BUTTON_COPY . '"> <a class="button" href="' . xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . (isset($_GET['cPath']) ? 'cPath=' . $cPath : '') . $params) . '">' . BUTTON_CANCEL . '</a>');
              }
              // multi_copy confirm ENDS
              break;

            default:
              if ($rows > 0) {
                if (isset($cInfo) && is_object($cInfo)) {
                  // category info box contents
                  $heading[]  = array('text' => '<b>' . $cInfo->categories_name . '</b>');
                  //Multi Element Actions
                  $contents[] = array('align' => 'center', 'text' => '<div style="padding-top: 5px; font-weight: bold; width: 100%;">' . TEXT_MARKED_ELEMENTS . '</div>');
                  $contents[] = array('align' => 'center', 'text' => '<input type="submit" class="button" name="multi_delete" value="'. BUTTON_DELETE . '">'.((!xtc_not_null($search)) ? '&nbsp;<input type="submit" class="button" name="multi_move" value="' . BUTTON_MOVE . '">' : '').'&nbsp;<input type="submit" class="button" name="multi_copy" value="' . BUTTON_COPY . '">');
                  $contents[] = array('align' => 'center', 'text' => '<input type="submit" class="button" name="multi_status_on" value="'. BUTTON_STATUS_ON . '">&nbsp;<input type="submit" class="button" name="multi_status_off" value="' . BUTTON_STATUS_OFF . '">');
                  //Single Element Actions
                  $contents[] = array('align' => 'center', 'text' => '<div style="padding-top: 5px; font-weight: bold; width: 100%; border-top: 1px solid #aaa; margin-top: 5px;">' . TEXT_ACTIVE_ELEMENT . '</div>');
                  $contents[] = array('align' => 'center', 'text' => '<a class="button" href="' . xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . 'cPath=' . $cInfo->cPath . '&cID=' . $cInfo->categories_id . '&action=edit_category') . '">' . BUTTON_EDIT . '</a>');
                  $contents[] = array('align' => 'center', 'text' => '<a class="button" href="' . xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . 'cPath=' . $cInfo->cPath . '_' . $cInfo->categories_id . '&action=new_category') . '">' . BUTTON_NEW_CATEGORIES . '&nbsp;' . TEXT_IN .'<br />' . $cInfo->categories_name .'</a>
                                                                      <a class="button" href="' . xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . 'cPath=' . $cInfo->cPath . '_' . $cInfo->categories_id . '&action=new_product') . '">' . BUTTON_NEW_PRODUCTS . '&nbsp;' . TEXT_IN .'<br />' . $cInfo->categories_name . '</a>');
                  //Insert new Element Actions
                  if (!xtc_not_null($search)) {
                    $contents[] = array('align' => 'center', 'text' => '<div style="padding-top: 5px; font-weight: bold; width: 100%; border-top: 1px solid #aaa; margin-top: 5px;">' . TEXT_INSERT_ELEMENT . '</div>');
                    $buttons_new_elements = '<a class="button" onclick="this.blur()" href="' . xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . 'cPath=' . $cPath . '&action=new_category') . '">' . BUTTON_NEW_CATEGORIES . '</a>';
                    if ($cPath != '0') {
                      $buttons_new_elements .= '&nbsp;';
                      $buttons_new_elements .= '<a class="button" onclick="this.blur()" href="' . xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . 'cPath=' . $cPath . '&action=new_product') . '">' . BUTTON_NEW_PRODUCTS . '</a>';
                    }
                    $contents[] = array('align' => 'center', 'text' => $buttons_new_elements);
                  }
                  //Informations
                  $contents[] = array('align' => 'center', 'text' => '<div style="padding-top: 5px; font-weight: bold; width: 100%; border-top: 1px solid #aaa; margin-top: 5px;">' . TEXT_INFORMATIONS . '</div>');
                  $contents[] = array('text'  => '<div style="padding-left: 10px;">' . TEXT_DATE_ADDED . ' ' . xtc_date_short($cInfo->date_added) . '</div>');
                  if (xtc_not_null($cInfo->last_modified)) {
                    $contents[] = array('text' => '<div style="padding-left: 10px;">' . TEXT_LAST_MODIFIED . ' ' . xtc_date_short($cInfo->last_modified) . '</div>');
                  }
                  $contents[] = array('align' => 'center', 'text' => '<div style="padding: 10px;">' . xtc_info_image_c($cInfo->categories_image, strip_tags($cInfo->categories_name), '','',$box_cat_image_size)   . '</div><div style="padding-bottom: 10px;">' . $cInfo->categories_image . '</div>');
                } elseif (isset($pInfo) && is_object($pInfo)) {
                  // product info box contents
                  $heading[]  = array('text' => '<b>' . xtc_get_products_name($pInfo->products_id, $_SESSION['languages_id']) . '</b>');
                  //Multi Element Actions
                  $contents[] = array('align' => 'center', 'text' => '<div style="padding-top: 5px; font-weight: bold; width: 100%;">' . TEXT_MARKED_ELEMENTS . '</div>');
                  $contents[] = array('align' => 'center', 'text' => xtc_button(BUTTON_DELETE, 'submit', 'name="multi_delete"').((!xtc_not_null($search) && $current_category_id != 0) ? '&nbsp;'.xtc_button(BUTTON_MOVE, 'submit', 'name="multi_move"') : '').'&nbsp;'.xtc_button(BUTTON_COPY, 'submit', 'name="multi_copy"'));
                  $contents[] = array('align' => 'center', 'text' => '<input type="submit" class="button" name="multi_status_on" value="'. BUTTON_STATUS_ON . '">&nbsp;<input type="submit" class="button" name="multi_status_off" value="' . BUTTON_STATUS_OFF . '">');
                  //Single Product Actions
                  $contents[] = array('align' => 'center', 'text' => '<div style="padding-top: 5px; font-weight: bold; width: 100%; border-top: 1px solid #aaa; margin-top: 5px;">' . TEXT_ACTIVE_ELEMENT . '</div>');
                  $contents[] = array('align' => 'center', 
                                      'text' => '<a class="button" href="' . xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . 'cPath=' . $pInfo->cPath . '&pID=' . $pInfo->products_id . '&action=new_product') . '">' . BUTTON_EDIT . '</a>'
                                                 .(function_exists('attributes_iframe_link') ? attributes_iframe_link($pInfo->products_id) :
                                                 '<a href="'.xtc_href_link(FILENAME_PRODUCTS_ATTRIBUTES, 'action=edit&current_product_id='.$pInfo->products_id.'&cpath='.$pInfo->cPath.'&page='.(int)$_GET['page']).'" class="button">' . BUTTON_EDIT_ATTRIBUTES . '</a>'
                                                 )
                                                 .(function_exists('tags_iframe_link') ? tags_iframe_link($pInfo->products_id) :
                                                 '<a href="'.xtc_href_link(FILENAME_PRODUCTS_TAGS, 'action=edit&current_product_id='.$pInfo->products_id.'&cpath='.$pInfo->cPath.'&page='.(int)$_GET['page']).'" class="button">' . TEXT_PRODUCTS_TAGS . '</a>'
                                                 )
                                                 );
                  $contents[] = array('align' => 'center', 
                                      'text' =>  '<a class="button" href="'.xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('action', 'current_product_id', 'cPath', 'pID')).'action=edit_crossselling&last_action=list&current_product_id='.$pInfo->products_id.'&cpath='.$pInfo->cPath).'">' . BUTTON_EDIT_CROSS_SELLING . '</a>
                                                  <a class="button" href="' . xtc_href_link(FILENAME_REVIEWS, xtc_get_all_get_params(array('action', 'pID')).'pID='.$pInfo->products_id.'&cPath='.$pInfo->cPath) . '">' . BUTTON_REVIEWS . '</a>
                                                  <a class="button" href="' . xtc_href_link(FILENAME_CONTENT_MANAGER, xtc_get_all_get_params(array('action', 'pID')).'pID='.$pInfo->products_id.'&cPath='.$pInfo->cPath.'&action=new_products_content&set=product&last_action=list') . '">' . BUTTON_NEW_ATTACHMENT . '</a>'
                                                 );                  
                  //Insert new Element Actions
                  if (!xtc_not_null($search)) {
                    $contents[] = array('align' => 'center', 'text' => '<div style="padding-top: 5px; font-weight: bold; width: 100%; border-top: 1px solid #aaa; margin-top: 5px;">' . TEXT_INSERT_ELEMENT . '</div>');
                    $buttons_new_elements = '<a class="button" onclick="this.blur()" href="' . xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . 'cPath=' . $pInfo->cPath . '&action=new_category') . '">' . BUTTON_NEW_CATEGORIES . '</a>';
                    if ($pInfo->cPath != '0') {
                      $buttons_new_elements .= '&nbsp;';
                      $buttons_new_elements .= '<a class="button" onclick="this.blur()" href="' . xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . 'cPath=' . $pInfo->cPath . '&action=new_product') . '">' . BUTTON_NEW_PRODUCTS . '</a>';
                    }
                    $contents[] = array('align' => 'center', 'text' => $buttons_new_elements);
                  }
                  
                  //Informations
                  $contents[] = array('align' => 'center', 'text' => '<div style="padding-top: 5px; font-weight: bold; width: 100%; border-top: 1px solid #aaa; margin-top: 5px;">' . TEXT_INFORMATIONS . '</div>');
                  $contents[] = array('text'  => '<div style="padding-left: 10px;">' . TEXT_DATE_ADDED . ' ' . xtc_date_short($pInfo->products_date_added) . '</div>' .
                                                 ((xtc_not_null($pInfo->products_last_modified)) ? '<div style="padding-left: 10px;">' . TEXT_LAST_MODIFIED . '&nbsp;' . xtc_date_short($pInfo->products_last_modified) . '</div>' : '') .
                                                 ((date('Y-m-d') < $pInfo->products_date_available) ? '<div style="padding-left: 10px;">' . TEXT_DATE_AVAILABLE . '&nbsp;' . xtc_date_short($pInfo->products_date_available) . '</div>' : '')
                                      );
                  
                  //Quantity
                  $contents[] = array('text' => '<div style="padding-left: 10px;">' .  TEXT_PRODUCTS_ORDERED . '&nbsp;' . $pInfo->products_ordered . '</div><div style="padding-left: 10px;">' .  TEXT_PRODUCTS_QUANTITY_INFO . '&nbsp;' . $pInfo->products_quantity . '</div>');

                  //Price
                  $price = $pInfo->products_price;
                  $price = xtc_round($price,PRICE_PRECISION);
                  $price_string = '' . TEXT_PRODUCTS_PRICE_INFO . '&nbsp;' . $currencies->format($price);
                  if (PRICE_IS_BRUTTO == 'true' && ((isset($_GET['read']) && $_GET['read'] == 'only') || $action != 'new_product_preview')) {
                    $price_netto = xtc_round($price,PRICE_PRECISION);
                    $price = ($price*(xtc_get_tax_rate($pInfo->products_tax_class_id)+100)/100);
                    $price_string = '' . TEXT_PRODUCTS_PRICE_INFO . '&nbsp;' . $currencies->format($price) . '<br/>' . TXT_NETTO . $currencies->format($price_netto);
                  }
                  $contents[] = array('text' => '<div style="padding-left: 10px;">' . $price_string.  '</div><div style="padding-left: 10px;">' . TEXT_PRODUCTS_DISCOUNT_ALLOWED_INFO . '&nbsp;' . $pInfo->products_discount_allowed . ' %</div>');
                  
                  //Specials
                  if ($pInfo->specials_status == 1) {
                    $special_price = $pInfo->specials_new_products_price;
                    $special_price = xtc_round($special_price,PRICE_PRECISION);
                    $specials_price_string = '' . TEXT_SPECIALS_SPECIAL_PRICE . '&nbsp;' . $currencies->format($special_price);
                    if (PRICE_IS_BRUTTO == 'true' && ((isset($_GET['read']) && $_GET['read'] == 'only') || $action != 'new_product_preview')) {
                      $special_price_netto = xtc_round($special_price,PRICE_PRECISION);
                      $special_price = ($special_price*(xtc_get_tax_rate($pInfo->products_tax_class_id)+100)/100);
                      $specials_price_string = '' . TEXT_SPECIALS_SPECIAL_PRICE . '&nbsp;' . $currencies->format($special_price) . '<br/>' . TXT_NETTO . $currencies->format($special_price_netto);
                    }
                    $contents[] = array('text' => '<div class="col-red" style="padding-left: 10px;">' . $specials_price_string .  '</div>'.
                                                  '<div class="col-red" style="padding-left: 10px;">' . TEXT_INFO_EXPIRES_DATE . '&nbsp;' . $pInfo->expires_date . '</div>'.
                                                  ($pInfo->specials_quantity > 0 ? '<div class="col-red" style="padding-left: 10px;">' .  TEXT_SPECIALS_SPECIAL_QUANTITY . '&nbsp;' . $pInfo->specials_quantity . '</div>' : '')
                                        );
                  }
                  
                  //Reviews
                  $contents[] = array('text' => '<div style="padding-left: 10px; padding-bottom: 10px;">' . TEXT_PRODUCTS_AVERAGE_RATING . ' ' . (($pInfo->average_rating != '') ? number_format($pInfo->average_rating, 2) : 0) . '</div>');
                  
                  //Categories
                  $contents[] = array('text' => '<div style="padding-left: 10px; padding-bottom: 10px;">' . TEXT_PRODUCT_LINKED_TO . '<br />' . xtc_output_generated_category_path($pInfo->products_id, 'product') . '</div>');
                  
                  //Image
                  $contents[] = array('align' => 'center', 'text' => '<div style="padding: 10px;">' . xtc_product_thumb_image($pInfo->products_image, $pInfo->products_name)  . '</div><div style="padding-bottom: 10px;">' . $pInfo->products_image.'</div>');
                }
              } else {
                // create category/product info
                $heading[] = array('text' => '<b>' . EMPTY_CATEGORY . '</b>');
                $contents[] = array('text' => sprintf(TEXT_NO_CHILD_CATEGORIES_OR_PRODUCTS, xtc_get_categories_name($current_category_id, $_SESSION['languages_id'])));
                $buttons_new_elements = '<br /><a class="button" onclick="this.blur()" href="' . xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . 'cPath=' . $cPath . '&action=new_category') . '">' . BUTTON_NEW_CATEGORIES . '</a>';
                if ($cPath != '0') {
                  $buttons_new_elements .= '&nbsp;';
                  $buttons_new_elements .= '<a class="button" onclick="this.blur()" href="' . xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) . 'cPath=' . $cPath . '&action=new_product') . '">' . BUTTON_NEW_PRODUCTS . '</a><br /><br />';
                }
                $contents[] = array('align' => 'center', 'text' => $buttons_new_elements);
              }
              break;
          }

          if ((xtc_not_null($heading)) && (xtc_not_null($contents))) {
            //display info box
            echo '<td class="boxRight">' . "\n";
            $box = new box;
            echo $box->infoBox($heading, $contents);
            echo '</td>' . "\n";
          }
          ?>
          </form>
        </tr>
        <tr>
          <td>
            <!-- PAGINATION-->
            <div class="smallText pdg2 flt-l"><?php echo $products_split->display_count($products_query_numrows, $page_max_display_results, $_GET['page'], TEXT_DISPLAY_NUMBER_OF_PRODUCTS); ?></div>
            <div class="smallText pdg2 flt-r"><?php echo $products_split->display_links($products_query_numrows, $page_max_display_results, MAX_DISPLAY_PAGE_LINKS, $_GET['page'], xtc_get_all_get_params(array('page', 'action', 'pID', 'cID')) ); ?></div>
            <?php echo draw_input_per_page($PHP_SELF,$cfg_max_display_results_key,$page_max_display_results); ?>
          </td>
          <td>&nbsp;</td>
        </tr>
        <tr>
          <td>            
            <!-- bottom buttons --> 
            <div style="padding-top:10px;">            
              <div class="smallText flt-l"><?php echo TEXT_CATEGORIES . '&nbsp;' . $categories_count . '<br />' . TEXT_PRODUCTS . '&nbsp;' . $products_count; ?></div>
              <div class="smallText flt-r">
                <?php
                if ($cPath) {
                  echo '<a class="button" onclick="this.blur()" href="' . xtc_href_link(FILENAME_CATEGORIES, xtc_get_all_get_params(array('cPath', 'action', 'pID', 'cID')) .  $cPath_back . '&cID=' . $current_category_id) . '">' . BUTTON_BACK . '</a>&nbsp;';
                }
                echo '<a class="button" href="javascript:SwitchCheck()" onclick="this.blur()">' . BUTTON_REVERSE_SELECTION . '</a>&nbsp;';
                echo '<a class="button" href="javascript:SwitchProducts()" onclick="this.blur()">' . BUTTON_SWITCH_PRODUCTS . '</a>&nbsp;';
                echo '<a class="button" href="javascript:SwitchCategories()" onclick="this.blur()">' . BUTTON_SWITCH_CATEGORIES . '</a>&nbsp;';
                ?>
              </div>
            </div>              
          </td>
          <td>&nbsp;</td>
        </tr>    
      </table>
      
      <script>
        var action = false;
        $('.dataTableRow, .dataTableRowSelected, .dataTableRow a, .dataTableRowSelected a, .dataTableRow .ChkBox, .dataTableRowSelected .ChkBox').on('change, click', function (e) {          
          if (this.nodeName == 'A' || this.nodeName == 'INPUT') {
            action = true;
          }
          if (action === false && this.nodeName == 'TR') {
            var loc = $(this).data('event');
            if (loc !== undefined) {
              window.location.href = loc;
            }
          }
          if (this.nodeName == 'TR') {
            action = false;
          }
        });
        $('input:radio[name="copy_as"]').on('change', function() {
          if ($(this).val() == 'duplicate') {
            $('.copy_as').each(function(){ this.checked = true; });
          } else {
            $('.copy_as').each(function(){ this.checked = false; });
          }
        })
      </script>
