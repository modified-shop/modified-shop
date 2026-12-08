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
  
  
  // include needed classes
  require_once(DIR_FS_CATALOG.'includes/classes/modified_api.php');


  class internetmarke
  {
      var $code;
      var $title;
      var $description;
      var $sort_order;
      var $enabled;
      var $version;
      var $_check;

      function __construct() 
      {          
          $this->version = '1.21';
          $this->code = 'internetmarke';
          $this->title = MODULE_INTERNETMARKE_TEXT_TITLE;
          $this->description = MODULE_INTERNETMARKE_TEXT_DESCRIPTION;
          $this->sort_order = ((defined('MODULE_INTERNETMARKE_SORT_ORDER')) ? MODULE_INTERNETMARKE_SORT_ORDER : '');
          $this->enabled = ((defined('MODULE_INTERNETMARKE_STATUS') && MODULE_INTERNETMARKE_STATUS == 'true') ? true : false);
          if ($this->enabled) {
              $this->description .= '<hr><br>'.MODULE_INTERNETMARKE_TEXT_DESCRIPTION_UPLOAD;
              $this->description .= '<br><a class="button" href="'.xtc_href_link(FILENAME_MODULE_EXPORT, xtc_get_all_get_params(array('action', 'subaction', 'module')).'action=save&subaction=im_update&module='.$this->code).'" />'.BUTTON_IM_UPDATE.'</a><br><hr>';
              if (MODULE_INTERNETMARKE_CARRIER_STATUS != 'true') {
                $this->description .= '<br>'.MODULE_INTERNETMARKE_TEXT_DESCRIPTION_CARRIER;
                $this->description .= '<br><a class="button" href="'.xtc_href_link(FILENAME_MODULE_EXPORT, xtc_get_all_get_params(array('action', 'subaction', 'module')).'action=save&subaction=im_install&module='.$this->code).'" />'.BUTTON_IM_INSTALL.'</a><br><hr>';
              }
          }
      }

      function process($file) 
      {
          global $messageStack;
          
          $product_selection = (!isset($_GET['subaction'])
              || !in_array($_GET['subaction'], array('im_update', 'im_install'), true));
          if ($product_selection && !empty($_POST)) {
            if (isset($_POST['pageformats_rendered'])) {
              $pageformats = $this->normalizeIntegerArray(isset($_POST['pageformats']) ? $_POST['pageformats'] : array());
              xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                               SET configuration_value = '".xtc_db_input(implode(',', $pageformats))."'
                             WHERE configuration_key = 'MODULE_INTERNETMARKE_PAGEFORMATS'");
            }
            
            xtc_db_query("UPDATE `internetmarke` SET SEL = 0");
            $prices = $this->normalizeIntegerArray(isset($_POST['price']) ? $_POST['price'] : array());
            if (count($prices) > 0) {
               xtc_db_query("UPDATE `internetmarke`
                                SET SEL = 1
                              WHERE PROID IN (".implode(',', $prices).")");
             
            }
          }
          
          if (isset($_GET['subaction'])) {
            switch ($_GET['subaction']) {
              case 'im_update':
                modified_api::reset();
                $response = modified_api::request('internetmarke/pplupdate');
                $request_url = is_array($response) && isset($response['requestURL']) && is_scalar($response['requestURL'])
                  ? trim((string)$response['requestURL']) : '';
                $ppl_file_content = $this->downloadPriceList($request_url);
                if (!is_string($ppl_file_content) || trim($ppl_file_content) === '') {
                  $messageStack->add_session(MODULE_INTERNETMARKE_TEXT_UPDATE_ERROR, 'error');
                  break;
                }

                $handle = @fopen('php://temp', 'w+b');
                if ($handle === false) {
                  $messageStack->add_session(MODULE_INTERNETMARKE_TEXT_UPDATE_ERROR, 'error');
                  break;
                }
                if (@fwrite($handle, $ppl_file_content) !== strlen($ppl_file_content) || !rewind($handle)) {
                  fclose($handle);
                  $messageStack->add_session(MODULE_INTERNETMARKE_TEXT_UPDATE_ERROR, 'error');
                  break;
                }

                $products = array();
                while (($data = fgetcsv($handle, 4096, ';', '"', '\\')) !== false) {
                  if (!isset($data[2], $data[4], $data[5])) {
                    continue;
                  }

                  $product_id = trim($data[2]);
                  if (!ctype_digit($product_id)) {
                    continue;
                  }

                  // PROID is a signed MySQL INT.
                  $product_id = filter_var(ltrim($product_id, '0'), FILTER_VALIDATE_INT, array('options' => array('min_range' => 1, 'max_range' => 2147483647)));
                  $price = str_replace(',', '.', trim($data[5]));
                  if ($product_id === false || !is_numeric($price) || !is_finite((float)$price) || (float)$price <= 0) {
                    continue;
                  }

                  $products[$product_id] = array(
                    'PRODNAME' => encode_utf8($data[4], 'ISO-8859-15'),
                    'PROPR' => $price,
                  );
                }
                $read_complete = feof($handle);
                fclose($handle);

                if (!$read_complete || count($products) === 0) {
                  $messageStack->add_session(MODULE_INTERNETMARKE_TEXT_UPDATE_ERROR, 'error');
                  break;
                }

                foreach ($products as $product_id => $product) {
                  $import_query = xtc_db_query("INSERT INTO `internetmarke` (`PROID`, `PRODNAME`, `PROPR`)
                                                VALUES ('".(int)$product_id."',
                                                        '".xtc_db_input($product['PRODNAME'])."',
                                                        '".xtc_db_input($product['PROPR'])."')
                                                ON DUPLICATE KEY UPDATE
                                                  `PRODNAME` = VALUES(`PRODNAME`),
                                                  `PROPR` = VALUES(`PROPR`)");
                  if ($import_query === false) {
                    $messageStack->add_session(MODULE_INTERNETMARKE_TEXT_UPDATE_ERROR, 'error');
                    break 2;
                  }
                }

                $cleanup_query = xtc_db_query("DELETE FROM `internetmarke`
                                                    WHERE PROID NOT IN (".implode(',', array_keys($products)).")");
                $messageStack->add_session(
                  $cleanup_query !== false ? MODULE_INTERNETMARKE_TEXT_UPDATE_SUCCESS : MODULE_INTERNETMARKE_TEXT_UPDATE_ERROR,
                  $cleanup_query !== false ? 'success' : 'error'
                );
                break;
              
              case 'im_install':
                if (MODULE_INTERNETMARKE_CARRIER_STATUS != 'true') {  
                  $sql_data_array = array(
                    'carrier_name' => 'Deutsche Post',
                    'carrier_tracking_link' => 'https://www.deutschepost.de/sendung/simpleQueryResult.html?form.sendungsnummer=$1&form.einlieferungsdatum_tag=$3&form.einlieferungsdatum_monat=$4&form.einlieferungsdatum_jahr=$5',
                    'carrier_date_added' => 'now()',
                  );
                  xtc_db_perform(TABLE_CARRIERS, $sql_data_array);
                  $carrier_id = xtc_db_insert_id();
            
                  xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                                   SET configuration_value = '".(int)$carrier_id."'
                                 WHERE configuration_key = 'MODULE_INTERNETMARKE_CARRIER'");

                  xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                                   SET configuration_value = 'true'
                                 WHERE configuration_key = 'MODULE_INTERNETMARKE_CARRIER_STATUS'");
                }
                break;
            }
          }
      }

      private function downloadPriceList($request_url)
      {
          if (filter_var($request_url, FILTER_VALIDATE_URL) === false
              || strtolower((string)parse_url($request_url, PHP_URL_SCHEME)) !== 'https'
              )
          {
            return false;
          }

          $curl = curl_init($request_url);
          if ($curl === false || !curl_setopt_array($curl, array(
              CURLOPT_RETURNTRANSFER => true,
              CURLOPT_TIMEOUT => 3,
              CURLOPT_FOLLOWLOCATION => true,
              CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
              CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
              CURLOPT_SSL_VERIFYPEER => true,
              CURLOPT_SSL_VERIFYHOST => 2,
              )))
          {
            return false;
          }

          $content = curl_exec($curl);
          return curl_getinfo($curl, CURLINFO_HTTP_CODE) === 200 ? $content : false;
      }

      function display() 
      {
          global $messageStack;
          
          require_once(DIR_FS_EXTERNAL.'internetmarke/internetmarke.php');
          $internetmarke = new mod_internetmarke();
                    
          $formats_string = '';
          if (MODULE_INTERNETMARKE_PORTO_USER != ''
              && MODULE_INTERNETMARKE_PORTO_PASS != ''
              && !$internetmarke->getError()
              )
          {
            $formats_array = explode(',', MODULE_INTERNETMARKE_PAGEFORMATS);
            $PageFormats = $internetmarke->getPageFormats();
            if (count($PageFormats) > 0) {
              $formats_string = xtc_draw_hidden_field('pageformats_rendered', '1');
              foreach ($PageFormats as $data) {
                $formats_string .= xtc_draw_checkbox_field('pageformats[]', $data['id'], in_array($data['id'], $formats_array)).' '.encode_htmlspecialchars($data['text']).'<br>';
              }
            }
          }
          
          $price_string = '';
          $price_query = xtc_db_query("SELECT *
                                         FROM `internetmarke`");
          while ($price = xtc_db_fetch_array($price_query)) {
            $price_string .= xtc_draw_checkbox_field('price[]', $price['PROID'], ($price['SEL'] != 0)).' '.encode_htmlspecialchars($price['PRODNAME']).'<br>';
          }
          
          return array(
            'text' => (($formats_string != '') ? 
                        MODULE_INTERNETMARKE_PAGEFORMAT_TITLE.
                        MODULE_INTERNETMARKE_PAGEFORMAT_DESC.
                        $formats_string : '').
                      (($price_string != '') ? 
                        MODULE_INTERNETMARKE_PRICE_TITLE.
                        MODULE_INTERNETMARKE_PRICE_DESC.
                        $price_string : '').
                      '<br>' . xtc_button(BUTTON_REVIEW_APPROVE) . '&nbsp;' .
                      xtc_button_link(BUTTON_CANCEL, xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $_GET['set'] . '&module='.$this->code))
          );
      }

      function check() 
      {
          if (!isset($this->_check)) {
            if (defined('MODULE_INTERNETMARKE_STATUS')) {
              $this->_check = true;
            } else {
              $check_query = xtc_db_query("SELECT configuration_value 
                                             FROM " . TABLE_CONFIGURATION . " 
                                            WHERE configuration_key = 'MODULE_INTERNETMARKE_STATUS'");
              $this->_check = xtc_db_num_rows($check_query);
            }
          }
          return $this->_check;
      }

      function install() 
      {
          xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, set_function, date_added) VALUES ('MODULE_INTERNETMARKE_STATUS', 'false',  '6', '1', 'xtc_cfg_select_option(array(\'true\', \'false\'), ', now())");  
          xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_INTERNETMARKE_PARTNER_KEY_PHASE', '1',  '6', '1', now())");
          xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_INTERNETMARKE_PORTO_USER', '',  '6', '1', now())");
          xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_INTERNETMARKE_PORTO_PASS', '',  '6', '1', now())");
          xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_INTERNETMARKE_CARRIER_STATUS', 'false',  '6', '1', now())");
          xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, set_function, use_function, date_added) VALUES ('MODULE_INTERNETMARKE_CARRIER', '',  '6', '1', 'xtc_cfg_select_carrier(', 'xtc_cfg_display_carrier', now())");
          xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_INTERNETMARKE_PAGEFORMATS', '',  '6', '1', now())");

          xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_INTERNETMARKE_COMPANY', '',  '6', '1', now())");
          xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_INTERNETMARKE_FIRSTNAME', '',  '6', '1', now())");
          xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_INTERNETMARKE_LASTNAME', '',  '6', '1', now())");
          xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_INTERNETMARKE_SUBURB', '',  '6', '1', now())");
          xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_INTERNETMARKE_STREET', '',  '6', '1', now())");
          xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_INTERNETMARKE_PLZ', '',  '6', '1', now())");
          xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_INTERNETMARKE_CITY', '',  '6', '1', now())");
          $this->install_db();
      }

      function normalizeIntegerArray($values)
      {
          $result = array();
          if (!is_array($values)) {
            return $result;
          }

          foreach ($values as $value) {
            if (is_int($value)) {
              $value = (int)$value;
            } elseif (is_string($value) && ctype_digit($value)) {
              $value = (int)$value;
            } else {
              continue;
            }

            if ($value > 0) {
              $result[$value] = $value;
            }
          }

          return array_values($result);
      }

      function remove()
      {
          xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key LIKE 'MODULE_INTERNETMARKE_%'");
          $this->uninstall_db();
      }

      function keys() 
      {
          return array(
            'MODULE_INTERNETMARKE_STATUS',
            'MODULE_INTERNETMARKE_PORTO_USER',
            'MODULE_INTERNETMARKE_PORTO_PASS',
            'MODULE_INTERNETMARKE_CARRIER',

            'MODULE_INTERNETMARKE_COMPANY',
            'MODULE_INTERNETMARKE_FIRSTNAME',
            'MODULE_INTERNETMARKE_LASTNAME',
            'MODULE_INTERNETMARKE_STREET',
            'MODULE_INTERNETMARKE_SUBURB',
            'MODULE_INTERNETMARKE_PLZ',
            'MODULE_INTERNETMARKE_CITY',
          );
      }
      
      function install_db() 
      {
          xtc_db_query("CREATE TABLE IF NOT EXISTS `internetmarke` (
                          `PROID` int(11) NOT NULL,
                          `PRODNAME` varchar(128) NOT NULL,
                          `PROPR` double(15,4) NOT NULL,
                          `SEL` tinyint(1) NOT NULL DEFAULT '0',
                          UNIQUE KEY `PROID` (`PROID`)
                        )");

          $table_array = array(
            array('column' => 'external', 'default' => 'INT(1) NOT NULL'),
            array('column' => 'im_orders_id', 'default' => 'INT(11)'),
            array('column' => 'im_url', 'default' => 'VARCHAR(512)'),
          );
          foreach ($table_array as $table) {
            $check_query = xtc_db_query("SHOW COLUMNS FROM ".TABLE_ORDERS_TRACKING." LIKE '".xtc_db_input($table['column'])."'");
            if (xtc_db_num_rows($check_query) < 1) {
              xtc_db_query("ALTER TABLE ".TABLE_ORDERS_TRACKING." ADD ".$table['column']." ".$table['default']."");
            }
          }
      }
      
      function uninstall_db() 
      {
          xtc_db_query("DROP TABLE `internetmarke`");
          xtc_db_query("ALTER TABLE " . TABLE_ORDERS_TRACKING . " DROP `im_orders_id`;");
          xtc_db_query("ALTER TABLE " . TABLE_ORDERS_TRACKING . " DROP `im_url`;");
      }
  }
  
  if (!function_exists('xtc_cfg_select_carrier')) {
    function xtc_cfg_select_carrier($cfg_value, $cfg_key) {
      $carriers = array();
      $carriers_query = xtc_db_query("SELECT carrier_id, 
                                             carrier_name 
                                        FROM ".TABLE_CARRIERS." 
                                    ORDER BY carrier_sort_order ASC");
      while ($carrier = xtc_db_fetch_array($carriers_query)) {
        $carriers[] = array('id' => $carrier['carrier_id'], 'text' => $carrier['carrier_name']);
      }

      return xtc_draw_pull_down_menu('configuration['.$cfg_key.']', $carriers, $cfg_value);
    }    
  }

  if (!function_exists('xtc_cfg_display_carrier')) {
    function xtc_cfg_display_carrier($cfg_value) {
      $carriers = array();
      $carriers_query = xtc_db_query("SELECT carrier_name 
                                        FROM ".TABLE_CARRIERS." 
                                       WHERE carrier_id = '".(int)$cfg_value."'");
      if (xtc_db_num_rows($carriers_query) > 0) {
        $carrier = xtc_db_fetch_array($carriers_query);
        return $carrier['carrier_name'];
      }
    }
  }
