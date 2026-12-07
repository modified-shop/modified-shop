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

class tax_eel {

  var $code;
  var $title;
  var $description;
  var $sort_order;
  var $enabled;
  var $properties;
  var $_check;

  function __construct() {
    $this->code = 'tax_eel';
    $this->title = MODULE_TAX_EEL_TEXT_TITLE;
    $this->description = MODULE_TAX_EEL_TEXT_DESCRIPTION;
    $this->enabled = ((defined('MODULE_TAX_EEL_STATUS') && MODULE_TAX_EEL_STATUS == 'true') ? true : false);
    $this->sort_order = '';
    
    $this->properties['button_update'] = '<a class="button btnbox" onclick="this.blur();" href="' . xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $_GET['set'] . '&module=' . $this->code . '&action=update') . '">' . BUTTON_UPDATE. '</a>';
  }
 
  function process() {
    $this->update();
  }

  // display
  function display() {
    return array('text' => '<div align="center">' . MODULE_TAX_EEL_TEXT_DESCRIPTION_PROCESSED . xtc_button_link(BUTTON_CANCEL, xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $_GET['set'] . '&module=' . $this->code)) . '</div>');
  }

  // check
  function check() {
    if (!isset($this->_check)) {
      if (defined('MODULE_TAX_EEL_STATUS')) {
        $this->_check = true;
      } else {
        $check_query = xtc_db_query("SELECT configuration_value 
                                       FROM " . TABLE_CONFIGURATION . " 
                                      WHERE configuration_key = 'MODULE_TAX_EEL_STATUS'");
        $this->_check = xtc_db_num_rows($check_query);
      }
    }
    return $this->_check;
  }
  
  function update() {
    global $messageStack;

    require_once(DIR_FS_INC.'get_tax_eu_rates.inc.php');

    if (!$this->update_rates()) {
      if (defined('MODULE_TAX_EEL_ERROR_API')) {
        $messageStack->add_session(MODULE_TAX_EEL_ERROR_API);
      }

      return false;
    }
  }

  function update_rates() {
    $api_rates = get_tax_eu_rates($complete);
    if ($api_rates === false) {
      return false;
    }

    $countries = tax_eu_db_ids(TABLE_COUNTRIES, 'countries_id', 'countries_iso_code_2');
    if ($countries === false) {
      return false;
    }

    $tax_rates = array();
    foreach ($api_rates as $country => $rates) {
      if (!isset($countries[$country], $rates[1]) || $rates[1] === '') {
        $complete = false;
        continue;
      }
      $tax_rates[$country] = $rates[1];
    }
    if (count($tax_rates) == 0) {
      return false;
    }

    $zone_ids = tax_eu_db_ids(TABLE_GEO_ZONES, 'geo_zone_id');
    if ($zone_ids === false) {
      return false;
    }

    if (defined('MODULE_TAX_EEL_TAX_CLASS_ID') && MODULE_TAX_EEL_TAX_CLASS_ID !== '') {
      $class_id = tax_eu_positive_id(MODULE_TAX_EEL_TAX_CLASS_ID);
      $classes = tax_eu_db_ids(TABLE_TAX_CLASS, 'tax_class_id');
      if ($class_id === false || $classes === false || !isset($classes[$class_id])) {
        return false;
      }
    } else {
      $data = array(
        'tax_class_title' => 'DE::Standardsatz VP||EN::Default rate VP',
        'tax_class_description' => 'DE::elektronisch erbrachte Leistungen||EN::Services provided electronically',
        'date_added' => 'now()',
        'sort_order' => '99',
      );
      if (!xtc_db_perform(TABLE_TAX_CLASS, $data)) {
        return false;
      }

      $class_id = tax_eu_positive_id(xtc_db_insert_id());
      if ($class_id === false || !tax_eu_save_config('MODULE_TAX_EEL_TAX_CLASS_ID', $class_id)) {
        return false;
      }
    }

    $zones = defined('MODULE_TAX_EEL_GEO_ZONES') ? tax_eu_parse_geo_zones(MODULE_TAX_EEL_GEO_ZONES) : array();
    $original_zones = $zones;
    foreach ($tax_rates as $country => $rate) {
      $configured_zone = isset($zones[$country], $zone_ids[$zones[$country]]);
      if ($configured_zone) {
        $zone_id = $zones[$country];
      } else {
        $name = sprintf('DE::Steuerzone VP - %s||EN::Tax zone VP - %s', $country, $country);
        $zone_id = tax_eu_find_or_create_zone($name, '');
        if ($zone_id === false) {
          $complete = false;
          continue;
        }
      }

      $where = 'zone_country_id = '.(int)$countries[$country].' AND geo_zone_id = '.(int)$zone_id;
      $query = xtc_db_query("SELECT association_id FROM ".TABLE_ZONES_TO_GEO_ZONES." WHERE ".$where);
      if ($query === false) {
        $complete = false;
        continue;
      }

      if (xtc_db_num_rows($query) == 0 && !$configured_zone) {
        $data = array(
          'zone_country_id' => $countries[$country],
          'zone_id' => '0',
          'geo_zone_id' => $zone_id,
          'date_added' => 'now()',
        );
        if (!xtc_db_perform(TABLE_ZONES_TO_GEO_ZONES, $data)) {
          $complete = false;
          continue;
        }
      }

      if (!tax_eu_save_rate($zone_id, $class_id, $rate, '99')) {
        $complete = false;
      }

      $zones[$country] = $zone_id;
    }

    if ($zones !== $original_zones && !tax_eu_save_geo_zones('MODULE_TAX_EEL_GEO_ZONES', $zones)) {
      $complete = false;
    }

    return $complete;
  }

  // install
  function install() {
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, set_function, date_added) VALUES ('MODULE_TAX_EEL_STATUS', 'true',  '6', '1', 'xtc_cfg_select_option(array(\'true\', \'false\'), ', now())");
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_TAX_EEL_TAX_CLASS_ID', '',  '6', '1', now())");
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_TAX_EEL_GEO_ZONES', '',  '6', '1', now())");
    $this->update();
  }
    
  // remove
  function remove() {
    xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key LIKE 'MODULE_TAX_EEL_%'");
    
    $tax_query = xtc_db_query("SELECT tax_zone_id, 
                                      tax_class_id
                                 FROM ".TABLE_TAX_RATES."
                                WHERE tax_priority = '99'");
    while ($tax = xtc_db_fetch_array($tax_query)) {
      xtc_db_query("DELETE FROM ".TABLE_GEO_ZONES." WHERE geo_zone_id = '".$tax['tax_zone_id']."'");
      xtc_db_query("DELETE FROM ".TABLE_ZONES_TO_GEO_ZONES." WHERE geo_zone_id = '".$tax['tax_zone_id']."'");      
      xtc_db_query("DELETE FROM ".TABLE_TAX_CLASS." WHERE tax_class_id = '".$tax['tax_class_id']."'");      
    }
    
    xtc_db_query("DELETE FROM ".TABLE_TAX_RATES." WHERE tax_priority = '99'");
  }

  // keys
  function keys() {  
    return array();
  }
}
