<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

defined( '_VALID_XTC' ) or die( 'Direct Access to this location is not allowed.' );

class tax_eu
{
  var $code;
  var $title;
  var $description;
  var $sort_order;
  var $enabled;
  var $properties;
  var $_check;

  var $additional_countries;

  function __construct() {
    $this->code = 'tax_eu';
    $this->title = MODULE_TAX_EU_TEXT_TITLE;
    $this->description = MODULE_TAX_EU_TEXT_DESCRIPTION;
    $this->sort_order = ((defined('MODULE_TAX_EU_SORT_ORDER')) ? MODULE_TAX_EU_SORT_ORDER : '');
    $this->enabled = ((defined('MODULE_TAX_EU_STATUS') && MODULE_TAX_EU_STATUS == 'true') ? true : false);

    $this->properties['button_update'] = '<a class="button btnbox" onclick="this.blur();" href="' . xtc_href_link(FILENAME_MODULE_EXPORT, 'set=system&module=' . $this->code . '&action=update') . '">' . BUTTON_UPDATE. '</a>';
    
    $this->additional_countries = array(
      'FR' => array(
        'MC', // Monaco
      ),
    );
  }

  function process($file) {
    //do nothing
  }

  function display() {
    return array('text' => '<div align="center">' . MODULE_TAX_EU_TEXT_DESCRIPTION_PROCESSED . xtc_button_link(BUTTON_CANCEL, xtc_href_link(FILENAME_MODULE_EXPORT, 'set=' . $_GET['set'] . '&module=' . $this->code)) . '</div>');
  }

  function check() {
    if (!isset($this->_check)) {
      if (defined('MODULE_TAX_EU_STATUS')) {
        $this->_check = true;
      } else {
        $check_query = xtc_db_query("SELECT configuration_value 
                                       FROM " . TABLE_CONFIGURATION . " 
                                      WHERE configuration_key = 'MODULE_TAX_EU_STATUS'");
        $this->_check = xtc_db_num_rows($check_query);
      }
    }
    return $this->_check;
  }

  function update() {
    global $messageStack;

    require_once(DIR_FS_INC.'get_tax_eu_rates.inc.php');

    if (!$this->update_rates($this->additional_countries, true)) {
      if (defined('MODULE_TAX_EU_ERROR_API')) {
        $messageStack->add_session(MODULE_TAX_EU_ERROR_API);
      }

      return false;
    }
  }

  function update_rates($additional_countries, $remove_empty_rates) {
    $api_rates = get_tax_eu_rates($complete);
    if ($api_rates === false) {
      return false;
    }

    $countries = tax_eu_db_ids(TABLE_COUNTRIES, 'countries_id', 'countries_iso_code_2');
    $classes = tax_eu_db_ids(TABLE_TAX_CLASS, 'tax_class_id');
    $zone_ids = tax_eu_db_ids(TABLE_GEO_ZONES, 'geo_zone_id');
    if ($countries === false || $classes === false || $zone_ids === false) {
      return false;
    }

    $zones = defined('MODULE_TAX_EU_GEO_ZONES') ? tax_eu_parse_geo_zones(MODULE_TAX_EU_GEO_ZONES) : array();
    $original_zones = $zones;
    $eel_class_id = defined('MODULE_TAX_EEL_TAX_CLASS_ID') ? tax_eu_positive_id(MODULE_TAX_EEL_TAX_CLASS_ID) : false;
    foreach ($api_rates as $country => $rates) {
      if (!isset($countries[$country])
          || count(array_diff_key($rates, $classes)) > 0
          || count(array_diff($rates, array(''))) == 0
          )
      {
        $complete = false;
        continue;
      }

      $name = sprintf('DE::Steuerzone %s||EN::Tax zone %s', $country, $country);
      $zone_id = isset($zones[$country], $zone_ids[$zones[$country]])
        ? $zones[$country]
        : tax_eu_find_zone($name, '%Steuerzone '.$country.'%');
      if ($zone_id === false) {
        $complete = false;
        continue;
      }

      $country_ids = array($countries[$country]);
      if (isset($additional_countries[$country])) {
        foreach ($additional_countries[$country] as $additional_country) {
          if (isset($countries[$additional_country])) {
            $country_ids[] = $countries[$additional_country];
          }
        }
      }

      $sources = array();
      foreach ($country_ids as $country_id) {
        $source_zone_id = $this->plan_tax_zone($country_id, $zone_id, $rates, $remove_empty_rates, $eel_class_id);
        if ($source_zone_id === false) {
          $complete = false;
          continue 2;
        }
        if ($source_zone_id !== null) {
          $sources[$country_id] = $source_zone_id;
        }
      }

      if ($zone_id === 0) {
        $zone_id = tax_eu_create_zone($name, $name);
        if ($zone_id === false) {
          $complete = false;
          continue;
        }
      }

      foreach ($rates as $class_id => $rate) {
        if (($rate !== '' || $remove_empty_rates)
            && !tax_eu_save_rate($zone_id, $class_id, $rate, '1')
            )
        {
          $complete = false;
          continue 2;
        }
      }

      foreach ($sources as $country_id => $source_zone_id) {
        if (!$this->update_tax_zone($country_id, $zone_id, $source_zone_id)) {
          $complete = false;
          continue 2;
        }
      }

      $zones[$country] = $zone_id;
    }

    if ($zones !== $original_zones && !tax_eu_save_geo_zones('MODULE_TAX_EU_GEO_ZONES', $zones)) {
      $complete = false;
    }

    return $complete;
  }

  function plan_tax_zone($country_id, $zone_id, $rates, $remove_empty_rates, $eel_class_id) {
    $country_id = (int)$country_id;
    $zone_id = (int)$zone_id;
    $query = xtc_db_query("SELECT z2gz.geo_zone_id, z2gz.zone_id, gz.geo_zone_info, tr.tax_class_id, tr.tax_priority
                           FROM ".TABLE_ZONES_TO_GEO_ZONES." z2gz
                           JOIN ".TABLE_GEO_ZONES." gz ON gz.geo_zone_id = z2gz.geo_zone_id
                      LEFT JOIN ".TABLE_TAX_RATES." tr ON tr.tax_zone_id = z2gz.geo_zone_id
                          WHERE z2gz.zone_country_id = ".$country_id);
    if ($query === false) {
      return false;
    }

    $goods_zones = array();
    $eel_zones = array();
    $complete = true;
    while ($row = xtc_db_fetch_array($query)) {
      $assigned_zone_id = (int)$row['geo_zone_id'];
      if ($assigned_zone_id === $zone_id) {
        return null;
      }

      $class_id = (int)$row['tax_class_id'];
      $has_goods = $class_id > 0;
      if ($has_goods && ($class_id === $eel_class_id || (int)$row['tax_priority'] === 99)) {
        $eel_zones[$assigned_zone_id] = true;
        $has_goods = false;
      }
      if ($has_goods || (int)$row['geo_zone_info'] === 1) {
        $goods_zones[$assigned_zone_id] = true;
        if ($row['zone_id'] === null || (int)$row['zone_id'] !== 0
            || ($has_goods && (!isset($rates[$class_id]) || ($rates[$class_id] === '' && !$remove_empty_rates)))
            )
        {
          $complete = false;
        }
      }
    }

    if (!$complete || count($goods_zones) > 1 || count(array_intersect_key($goods_zones, $eel_zones)) > 0) {
      return false;
    }

    return count($goods_zones) > 0 ? key($goods_zones) : 0;
  }

  function update_tax_zone($country_id, $zone_id, $source_zone_id) {
    $country_id = (int)$country_id;
    $zone_id = (int)$zone_id;
    if ($source_zone_id !== 0) {
      return xtc_db_query("UPDATE ".TABLE_ZONES_TO_GEO_ZONES."
                               SET geo_zone_id = ".$zone_id.", last_modified = now()
                             WHERE zone_country_id = ".$country_id."
                               AND zone_id = 0
                               AND geo_zone_id = ".(int)$source_zone_id) !== false;
    }

    $data = array(
      'zone_country_id' => $country_id,
      'zone_id' => '0',
      'geo_zone_id' => $zone_id,
      'date_added' => 'now()',
    );

    return xtc_db_perform(TABLE_ZONES_TO_GEO_ZONES, $data) !== false;
  }

  function install() {
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, set_function, date_added) VALUES ('MODULE_TAX_EU_STATUS', 'true',  '6', '1', 'xtc_cfg_select_option(array(\'true\', \'false\'), ', now())");
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_TAX_EU_TAX_CLASS_ID', '',  '6', '1', now())");
    xtc_db_query("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_key, configuration_value, configuration_group_id, sort_order, date_added) VALUES ('MODULE_TAX_EU_GEO_ZONES', '',  '6', '1', now())");
    $this->update();
  }

  function remove() {
    xtc_db_query("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key LIKE 'MODULE_TAX_EU_%'");

    $geo_zones_array = array();
    if (defined('MODULE_TAX_EU_GEO_ZONES')) {
      $geozones = preg_split("/[:,]/", MODULE_TAX_EU_GEO_ZONES); 
      for ($i=0, $n=count($geozones); $i<$n; $i+=2) {
        $geo_zones_array[$geozones[$i]] = $geozones[$i+1];
      }    
    }

    $check_query = xtc_db_query("SELECT *
                                   FROM ".TABLE_GEO_ZONES."
                                  WHERE geo_zone_name LIKE ('%Steuerzone EU%')");
    if (xtc_db_num_rows($check_query) == 0) {
      $sql_data_array = array(
        'geo_zone_name' => 'DE::Steuerzone EU||EN::Tax zone EU',
        'geo_zone_description' => 'DE::Steuerzone EU||EN::Tax zone EU',
        'date_added' => 'now()'
      );
      xtc_db_perform(TABLE_GEO_ZONES, $sql_data_array);
      $geo_zone_id = xtc_db_insert_id();
      $action = 'insert';
    } else {
      $check = xtc_db_fetch_array($check_query);
      $geo_zone_id = $check['geo_zone_id'];
    }

    foreach ($geo_zones_array as $iso_code_2 => $tax_zone_id) {
      xtc_db_query("UPDATE ".TABLE_ZONES_TO_GEO_ZONES."
                       SET geo_zone_id = ".$geo_zone_id.",
                           last_modified = now()
                     WHERE geo_zone_id = ".$tax_zone_id);

      xtc_db_query("DELETE FROM ".TABLE_GEO_ZONES." WHERE geo_zone_id = '".$tax_zone_id."'");
      xtc_db_query("DELETE FROM ".TABLE_TAX_RATES." WHERE tax_zone_id = '".$tax_zone_id."'");      
    }    
  }

  // keys
  function keys() {  
    return array();
  }
}
