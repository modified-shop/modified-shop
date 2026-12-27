<?php
/* --------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   --------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommerce(new_attributes_functions); www.oscommerce.com
   (c) 2003 nextcommerce (new_attributes_include.php,v 1.11 2003/08/21); www.nextcommerce.org
   (c) 2006 XT-Commerce

   Released under the GNU General Public License
   --------------------------------------------------------------
   Third Party contributions:
   New Attribute Manager v4b        Autor: Mike G | mp3man@internetwork.net | http://downloads.ephing.com

   Released under the GNU General Public License
   --------------------------------------------------------------*/
  
  defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

  define('ATTR_EQ_PREFIX', (defined('MODULE_PRICE_WEIGHT_PREFIX_STATUS') && MODULE_PRICE_WEIGHT_PREFIX_STATUS == 'true'  ? true : false));
  
  $pageTitle = TITLE_EDIT.': ' . xtc_get_products_name($_GET['current_product_id']);

  // include needed functions
  require_once(DIR_FS_INC . 'xtc_get_tax_rate.inc.php');
  require_once(DIR_FS_INC . 'xtc_get_tax_class_id.inc.php');
  require_once(DIR_FS_INC . 'xtc_format_filesize.inc.php');
  
  // include needed classes
  require(DIR_FS_CATALOG.DIR_WS_CLASSES . 'xtcPrice.php');
  
  $xtPrice = new xtcPrice(DEFAULT_CURRENCY,$_SESSION['customers_status']['customers_status_id']);

  $noStylingClass = '';
  $noStyling = '';
  if (!defined('NEW_ATTRIBUTES_STYLING') || (defined('NEW_ATTRIBUTES_STYLING') && NEW_ATTRIBUTES_STYLING != 'true')) {
    $noStylingClass = ' class="noStyling" ';
    $noStyling = ' noStyling';
  }

  $option_order_by = 'products_options_sortorder';

  // the value ends up in ORDER BY, so map it instead of taking it over
  if (isset($_GET['option_order_by']) && $_GET['option_order_by']) {
    switch ($_GET['option_order_by']) {
      case 'products_options_sortorder':
        $option_order_by = 'products_options_sortorder';
        break;
      case 'products_options_id':
        $option_order_by = 'products_options_id';
        break;
      case 'products_options_name':
        $option_order_by = 'products_options_name';
        break;
    }
    $_POST['current_product_id'] = (int)$_GET['current_product_id'];
  }
  
  $options = array();
  $options[] = array ('id' => 'products_options_sortorder', 'text' => TEXT_SORTORDER);
  $options[] = array ('id' => 'products_options_id', 'text' => TEXT_OPTION_ID);
  $options[] = array ('id' => 'products_options_name', 'text' => TEXT_OPTION_NAME);
  $options_dropdown_order = xtc_draw_pull_down_menu('selected', $options, $option_order_by, $noStylingClass.'onchange="go_option()" ') ."\n";

  $prefix_array = array(
    array('id' => '+', 'text' => '&nbsp;+&nbsp;'),
    array('id' => '-', 'text' => '&nbsp;-&nbsp;')
  );
  
  if (ATTR_EQ_PREFIX === true) {
    $prefix_array[] = array('id' => '=', 'text' => '&nbsp;=&nbsp;');
  }

  //Anzahl Spalten
  $colspan = 8;

  function checkAttribute($current_value_id, $current_pid, $current_product_option_id) {
    global $attr_array, $attr_dl_array;

    $attributes_query = xtc_db_query("SELECT *
                                        FROM ".TABLE_PRODUCTS_ATTRIBUTES."
                                       WHERE options_values_id = '" . (int)$current_value_id . "'
                                         AND products_id = '" . (int)$current_pid . "'
                                         AND options_id = '" . (int)$current_product_option_id . "'");

    $isFound = xtc_db_num_rows($attributes_query);

    $attr_array = array();
    $attr_dl_array = array();

    if ($isFound > 0) {
      while($attributes = xtc_db_fetch_array($attributes_query)) {
        $attr_array = $attributes;
        
        $downloads_query = xtc_db_query("SELECT products_attributes_maxdays,
                                                products_attributes_filename,
                                                products_attributes_maxcount
                                           FROM ".TABLE_PRODUCTS_ATTRIBUTES_DOWNLOAD."
                                          WHERE products_attributes_id = '" . $attributes['products_attributes_id'] . "'");
        if (xtc_db_num_rows($downloads_query) > 0) {
          $attr_dl_array = xtc_db_fetch_array($downloads_query);
        }
      }
      return true;
    } else {      
      return false;
    }
  }

  function rowClass($i) {
    $class1 = 'attributes-odd';
    $class2 = 'attributes-even';
    if ($i%2) {
      return $class1;
    } else {
     return $class2;
    }
  }

require (DIR_WS_INCLUDES.'head.php');
?>
  <link rel="stylesheet" type="text/css" href="includes/css/new_attributes.css">
  <script type="text/javascript" src="includes/javascript/jquery.new_attributes.js"></script>
  <script type="text/javascript" src="includes/general.js"></script>
  <script type="text/javascript">
  <!--
  function go_option() {
    if (document.option_order_by.selected.options[document.option_order_by.selected.selectedIndex].value != "none") {
      location = "<?php echo xtc_href_link(FILENAME_PRODUCTS_ATTRIBUTES, 'option_page=' . (isset($_GET['option_page']) ? (int)$_GET['option_page'] : 1)).'&current_product_id='. (int)$_POST['current_product_id'].$iframe; ?>&option_order_by="+document.option_order_by.selected.options[document.option_order_by.selected.selectedIndex].value;
    }
  }
  //-->
  </script>
</head>
<body>
  <!-- header //-->
  <?php 
	if (!isset($_GET['iframe'])) {
	  require(DIR_WS_INCLUDES . 'header.php'); 
	} elseif (isset($messageStack) && is_object($messageStack) && $messageStack->size > 0) {
	  // the header prints the notes, the iframe has none
	  echo '<div class="fixed_messageStack">'.$messageStack->output().'</div>';
	}
	?>
  <!-- header_eof //-->
  <!-- body //-->
  <table class="tableBody">
    <tr>
      <?php //left_navigation
      if (USE_ADMIN_TOP_MENU == 'false' && !isset($_GET['iframe'])) {
        echo '<td class="columnLeft2">'.PHP_EOL;
        echo '<!-- left_navigation //-->'.PHP_EOL;       
        require_once(DIR_WS_INCLUDES . 'column_left.php');
        echo '<!-- left_navigation eof //-->'.PHP_EOL; 
        echo '</td>'.PHP_EOL;      
      }
      ?>
      <!-- body_text //-->
      <td class="boxCenter">
        <table class="tableCenter collapse">
          <tr>
            <td>
              <div class="pageHeading pdg2"><?php echo $pageTitle; ?></div>
              <div class="main pdg2">
                <?php echo SORT_ORDER;
                echo xtc_draw_form('option_order_by', FILENAME_PRODUCTS_ATTRIBUTES, '', 'post');
                echo $options_dropdown_order; 
                ?>
                </form>
              </div>

              <?php echo xtc_draw_form('SUBMIT_ATTRIBUTES', FILENAME_PRODUCTS_ATTRIBUTES . str_replace('&','?',$iframe), '', 'post', 'id="SUBMIT_ATTRIBUTES" enctype="multipart/form-data"'); ?>
              <input type="hidden" name="current_product_id" value="<?php echo (int)$_POST['current_product_id']; ?>">
              <input type="hidden" name="action" value="change">
              <input type="hidden" name="values_languages_id" value="<?php echo (int)$_SESSION['languages_id']; ?>">
              <?php
              echo '<input type="hidden" name="products_options_id" value="' . (isset($products_options_id) ? $products_options_id : '')  . '">';
              echo xtc_draw_hidden_field('option_order_by', $option_order_by);
              $_POST['cpath'] = isset($_GET['cpath']) ? $_GET['cpath'] : (isset($_POST['cpath']) ? $_POST['cpath']: '') ;
              if ($_POST['cpath'] != '') {
                $param ='cPath='. $_POST['cpath'] . '&current_product_id='. (int)$_POST['current_product_id'] . $oldaction.$oldpage ;
                echo xtc_draw_hidden_field('cpath', $_POST['cpath']);
                // an empty value would make xtc_draw_hidden_field() fall back to $GLOBALS and resurrect the stripped prefix
                echo '<input type="hidden" name="oldaction" value="' . encode_htmlspecialchars(str_replace('&oldaction=','',$oldaction)) . '">';
                echo '<input type="hidden" name="page" value="' . encode_htmlspecialchars(str_replace('&page=','',$oldpage)) . '">';
              } else {
                $param = '';
              }
              ?>

              <div class="main" style="margin:10px 0;">
                <a class="button button_save" style="display:none;"><?php echo ATTR_SAVE_ACTIVE;?></a>
                <?php
                  echo xtc_button(BUTTON_SAVE,'submit','name="button_submit"');
                  if (!isset($_GET['iframe'])) {
                    echo '&emsp;'. xtc_button_link(BUTTON_BACK, xtc_href_link(FILENAME_CATEGORIES, $param));
                  }
                ?>
              </div>

              <div id="attributes">
              <?php  
                $attr_get_vpe = xtc_db_query("SELECT products_vpe_id, 
                                                     products_vpe_name 
                                                FROM products_vpe 
                                               WHERE language_id = '" . (int)$_SESSION['languages_id'] . "'
                                            ");
                $attr_vpe_data = array(array('id' => 0, 'text' => ''));
                while($attr_vpe = xtc_db_fetch_array($attr_get_vpe)) {
                  $attr_vpe_data[] = array('id' => $attr_vpe['products_vpe_id'], 'text' => $attr_vpe['products_vpe_name']);
                }

                // Lets get all of the possible options
                $options_query = xtc_db_query("SELECT *
                                                 FROM ".TABLE_PRODUCTS_OPTIONS."
                                                WHERE language_id = '" . (int)$_SESSION['languages_id'] . "'
                                             ORDER BY ". $option_order_by.", products_options_id ASC");
                $options_num_rows = xtc_db_num_rows($options_query);
  
                $products_tax_rate = xtc_get_tax_rate(xtc_get_tax_class_id($_POST['current_product_id']));
                $countOptions = $countValues = 0;
                $rows_options_id = array();

                if ($options_num_rows > 0) {
                  while ($options = xtc_db_fetch_array($options_query)) {
                    $countOptions ++;
                    
                    $current_product_option_name = $options['products_options_name'];
                    $current_product_option_id = $options['products_options_id'];
                    
                    // Print the Option Name
                    $output = '<div style="margin-bottom:20px;clear:both;">';
                    $output .= '<table id="attrtable-'.$current_product_option_id.'" class="attributes collapse">'. PHP_EOL;
                    $output .= '<thead>'. PHP_EOL;
                    $output .= '<tr id="oid-' . $current_product_option_id . '" class="dataTableHeadingRow">'. PHP_EOL;
                    $rows_options_id[] = 'oid-' . $current_product_option_id;
                    $output .= '<th class="dataTableHeadingContent txta-l nobr" style="width:150px;">'.xtc_draw_checkbox_field('set_'.$current_product_option_id, $current_product_option_id, false, '', 'class="select_all'.$noStyling.'"' .' disabled="disabled"').'&nbsp;&nbsp;<strong style="padding-right:10px;">' . $current_product_option_name . '</strong></th>'. PHP_EOL;
                    $output .= '<th class="dataTableHeadingContent" style="width:95px"><strong>'.SORT_ORDER.'</strong></th>'. PHP_EOL;
                    $output .= '<th class="dataTableHeadingContent" style="width:135px"><strong>'.ATTR_MODEL.'</strong></th>'. PHP_EOL;
                    $output .= '<th class="dataTableHeadingContent" style="width:135px"><strong>'.ATTR_EAN.'</strong></th>'. PHP_EOL;
                    $output .= '<th class="dataTableHeadingContent" style="width:100px"><strong>'.ATTR_STOCK.'</strong></th>'. PHP_EOL;
                    $output .= '<th class="dataTableHeadingContent" style="width:180px"><strong>'.ATTR_VPE.'</strong></th>'. PHP_EOL;
                    $output .= '<th class="dataTableHeadingContent" style="min-width:135px;"><strong>'.ATTR_WEIGHT.'&nbsp;&nbsp;&nbsp;</strong></th>'. PHP_EOL;
                    $output .= '<th class="dataTableHeadingContent" style="min-width:135px;"><strong>'.ATTR_PRICE.'&nbsp;&nbsp;&nbsp;</strong></th>'. PHP_EOL;
    
                    foreach(auto_include(DIR_FS_ADMIN.'includes/extra/modules/new_attributes/new_attributes_include_th/','php') as $file) require ($file);
    
                    $output .= '</tr>'. PHP_EOL;
                    $output .= '</thead>'. PHP_EOL;
      
                    $output .= '<tbody>'. PHP_EOL;

                    // Find all of the Current Option's Available Values
                    $options_values_query = xtc_db_query("SELECT pov2po.products_options_id, 
                                                                 pov2po.products_options_values_id, 
                                                                 pov.products_options_values_name
                                                            FROM ".TABLE_PRODUCTS_OPTIONS_VALUES_TO_PRODUCTS_OPTIONS." pov2po 
                                                       LEFT JOIN ".TABLE_PRODUCTS_OPTIONS_VALUES." pov
                                                                 ON pov2po.products_options_values_id = pov.products_options_values_id
                                                           WHERE pov2po.products_options_id = '" . (int)$current_product_option_id . "' 
                                                             AND pov.language_id = '" . (int)$_SESSION['languages_id'] . "'
                                                        ORDER BY pov.products_options_values_sortorder, pov.products_options_values_id ASC");
        
                    $options_values_num_rows = xtc_db_num_rows($options_values_query);
      
                    $isChecked = false;

                    if ($options_values_num_rows > 0) {
                      $i = 0;
                      while ($options_values = xtc_db_fetch_array($options_values_query)) {
                        $countValues ++;
                        $i ++;
                        
                        $current_value_id = $options_values['products_options_values_id'];
                        $current_value_name = $options_values['products_options_values_name'];

                        $isSelected = checkAttribute($current_value_id, $_POST['current_product_id'], $current_product_option_id);
                        $rowClass = rowClass($i) . ' oid-'.$current_product_option_id;
                        $checked = ($isSelected) ? true : false;
                        $disable = ($checked === false) ? ' disabled="true" ' : ' ';
          
                        if ($isSelected) {
                          $isChecked = true;
                        }

                        $attr_array['options_values_price'] = (isset($attr_array['options_values_price']) ? $attr_array['options_values_price'] : 0);
          
                        // brutto Admin
                        if (PRICE_IS_BRUTTO == 'true') {
                          $attribute_value_price_calculate = xtc_round($attr_array['options_values_price'] * ((100 + $products_tax_rate) / 100),PRICE_PRECISION);
                          // brutto Admin Price netto
                          $attribute_value_price_calculate_netto = '<span style="font-size:11px">&nbsp;'.TEXT_NETTO .'<strong>'. xtc_round($attr_array['options_values_price'],PRICE_PRECISION).'</strong></span>  ';
                        } else {
                          $attribute_value_price_calculate = xtc_round($attr_array['options_values_price'],PRICE_PRECISION);
                          $attribute_value_price_calculate_netto = '';
                        }
  
                        // Print the Current Value Name
                        $output .= '<tr class="' . $rowClass . '">'. PHP_EOL;
                        //1st col
                        $output .= '<td class="main nobr">'. PHP_EOL;
                        $output .= xtc_draw_checkbox_field('optionValues[]', $current_value_id, $checked, '', 'class="cbx_optval cb check_'.$current_product_option_id.$noStyling.'"').'&nbsp;&nbsp;' . $current_value_name . '&nbsp;&nbsp;'. PHP_EOL;
                        $output .= '</td>'. PHP_EOL;
          
                        $output .= '<td class="main nobr"><input'.$disable.'type="text" name="' . $current_value_id . '_sortorder" value="' . (isset($attr_array['sortorder'])?$attr_array['sortorder']:'') . '" size="8"></td>'. PHP_EOL;
                        $output .= '<td class="main nobr"><input'.$disable.'type="text" name="' . $current_value_id . '_model" value="' . (isset($attr_array['attributes_model'])?htmlspecialchars((string)$attr_array['attributes_model'], ENT_COMPAT, 'ISO-8859-1'):'') . '" size="15"></td>'. PHP_EOL;
                        $output .= '<td class="main nobr"><input'.$disable.'type="text" name="' . $current_value_id . '_ean" value="' . (isset($attr_array['attributes_ean'])?htmlspecialchars((string)$attr_array['attributes_ean'], ENT_COMPAT, 'ISO-8859-1'):'') . '" size="15"></td>'. PHP_EOL;
                        $output .= '<td class="main nobr"><input'.$disable.'type="text" name="' . $current_value_id . '_stock" value="' . (isset($attr_array['attributes_stock'])?$attr_array['attributes_stock']:'') . '" size="10"></td>'. PHP_EOL;
                    
                        //VPE
                        $output .= '<td class="main nobr" align="left"><input'.$disable.'type="text" name="' . $current_value_id . '_vpe_value" value="' . (isset($attr_array['attributes_vpe_value'])? (float)$attr_array['attributes_vpe_value']:'') . '" size="10"> '. PHP_EOL;
                        $output .=  xtc_draw_pull_down_menu($current_value_id . '_vpe_id',$attr_vpe_data,(isset($attr_array['attributes_vpe_id'])?$attr_array['attributes_vpe_id']:''), $noStylingClass . $disable). PHP_EOL;
                        $output .=  '</td>'. PHP_EOL;
          
                        //Weight
                        $output .= '<td class="main nobr">'. PHP_EOL;
                        $output .= xtc_draw_pull_down_menu($current_value_id . '_weight_prefix', $prefix_array, (isset($attr_array['weight_prefix'])?$attr_array['weight_prefix']:''), $noStylingClass . $disable). PHP_EOL;
                        $output .= '<input'.$disable.'type="text" name="' . $current_value_id . '_weight" value="' . (isset($attr_array['options_values_weight']) ? $attr_array['options_values_weight'] : '') . '" size="10">'. PHP_EOL;
                        $output .= '</td>'. PHP_EOL;
              
                        ///Price
                        $output .= '<td class="main nobr">'. PHP_EOL;
                        $output .= xtc_draw_pull_down_menu($current_value_id . '_prefix', $prefix_array, (isset($attr_array['price_prefix'])?$attr_array['price_prefix']:''), $noStylingClass . $disable). PHP_EOL;
                        $output .= '<input'.$disable.'type="text" name="' . $current_value_id . '_price" value="' . $attribute_value_price_calculate . '" size="10">'. $attribute_value_price_calculate_netto. PHP_EOL;
                        $output .= '</td>'. PHP_EOL;
          
                        foreach(auto_include(DIR_FS_ADMIN.'includes/extra/modules/new_attributes/new_attributes_include_td/','php') as $file) require ($file);
    
                        $output .= '</tr>'. PHP_EOL;
          
                        // Download function 
                        $download_file = isset($attr_dl_array['products_attributes_filename']) ? $attr_dl_array['products_attributes_filename'] : '';
                        if (strtoupper($current_product_option_name) == 'DOWNLOADS' || $download_file != '') {
                          $downloads_array = xtc_getDownloads();
                          // without an entry for the stored state the browser sends the first file of the list
                          if ($isSelected && !in_array($download_file, array_column($downloads_array, 'id'), true)) {
                            array_unshift($downloads_array, array('id' => $download_file, 'text' => $download_file));
                          }
                          $output .= '<tr class="downloads ' . $rowClass . '">'. PHP_EOL;
                          $output .= '<td class="main">&nbsp;</td>';
                          $output .= '<td class="main" colspan="'.(int)($colspan - 1) .'" style="white-space: nowrap; background: #ccc; padding: 4px;">'.xtc_draw_pull_down_menu($current_value_id . '_download_file', $downloads_array, $download_file, $noStylingClass . $disable). PHP_EOL;
                          $output .= '&nbsp;&nbsp;&nbsp;'.DL_COUNT.' <input'.$disable.'type="text" name="' . $current_value_id . '_download_count" value="' . (isset($attr_dl_array['products_attributes_maxcount'])?$attr_dl_array['products_attributes_maxcount']:'') . '" size="6">'. PHP_EOL;
                          $output .= '&nbsp;&nbsp;&nbsp;'.DL_EXPIRE.' <input'.$disable.'type="text" name="' . $current_value_id . '_download_expire" value="' . (isset($attr_dl_array['products_attributes_maxdays'])?$attr_dl_array['products_attributes_maxdays']:'') . '" size="6"></td>'. PHP_EOL;
                          $output .= '</tr>'. PHP_EOL;
                        }

                        if ($i == $options_values_num_rows) $i = 0;
                      }
                    } else {
                      $output .= '<tr>'. PHP_EOL;
                      $output .= '<td class="main"><small>No values under this option.</small></td>'. PHP_EOL;
                      $output .= '</tr>'. PHP_EOL;
                    }
                    if ($isChecked) {
                      $output = str_replace('dataTableHeadingContent','dataTableHeadingContent attr-chk',$output);
                    }
                    $output .= '</tbody>'. PHP_EOL;
                    $output .= '</table></div>'. PHP_EOL;
                    echo $output;
                  }
                }
                echo '<div class="pdg2"><small>Options: ' . $countOptions . ' | Values: ' . $countValues . '</small></div>';
              ?>
              </div>

              <div class="main" style="margin:10px 0;">
                <a class="button button_save" style="display:none;"><?php echo ATTR_SAVE_ACTIVE;?></a>
                <?php
                  echo xtc_button(BUTTON_SAVE,'submit','name="button_submit"');
                  // an entry without a row would make saving delete the attributes of that option
                  $get_options_id = (isset($_GET['options_id']) && is_string($_GET['options_id'])) ? array_intersect(explode(',', $_GET['options_id']), $rows_options_id) : array();
                  echo (count($get_options_id) > 0) ? '<input type="hidden" name="get_options_id" value="'.implode(',', $get_options_id).'">'. PHP_EOL : '';
                  if (!isset($_GET['iframe'])) {
                    echo '&emsp;'. xtc_button_link(BUTTON_BACK, xtc_href_link(FILENAME_CATEGORIES, $param));
                  }
                ?>
              </div>

              </form>
            </td>
          </tr>
        </table>
      </td>
      <!-- body_text_eof //-->
    </tr> 
  </table> 
  <!-- body_eof //-->
  <!-- footer //-->
  <?php 
	if (!isset($_GET['iframe'])) {
	  require(DIR_WS_INCLUDES . 'footer.php');
  }		
  ?>
  <!-- footer_eof //-->
</body>
</html>
<?php require(DIR_WS_INCLUDES . 'application_bottom.php'); ?>