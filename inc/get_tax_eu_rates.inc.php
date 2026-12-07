<?php
/* -----------------------------------------------------------------------------------------
   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

function get_tax_eu_rates(&$complete) {
  require_once(DIR_FS_CATALOG.'includes/classes/modified_api.php');

  modified_api::reset();
  // Keep the original field types so only an explicit empty string can remove a rate.
  $response = modified_api::request('modified/tax/', '', 5, false);
  $complete = true;

  if (!is_array($response) || count($response) == 0) {
    $complete = false;
    return false;
  }

  $rates = array();
  $seen = array();
  foreach ($response as $countries) {
    if (!is_array($countries) || count($countries) == 0) {
      $complete = false;
      continue;
    }

    foreach ($countries as $country => $country_rates) {
      if (!is_string($country) || preg_match('/^[A-Z]{2}$/D', $country) !== 1) {
        $complete = false;
        continue;
      }

      if (isset($seen[$country])) {
        unset($rates[$country]);
        $complete = false;
        continue;
      }
      $seen[$country] = true;

      if (!is_array($country_rates) || count($country_rates) == 0) {
        $complete = false;
        continue;
      }

      $normalized = array();
      foreach ($country_rates as $tax_class_id => $tax_rate) {
        if (tax_eu_positive_id($tax_class_id) === false
            || (!is_string($tax_rate) && !is_int($tax_rate) && !is_float($tax_rate))
            || ($tax_rate !== '' && preg_match('/^[0-9]{1,3}(\.[0-9]{1,4})?$/D', (string)$tax_rate) !== 1)
            )
        {
          $normalized = array();
          break;
        }

        $normalized[(int)$tax_class_id] = (string)$tax_rate;
      }

      if (count($normalized) == 0) {
        $complete = false;
        continue;
      }
      $rates[$country] = $normalized;
    }
  }

  return count($rates) > 0 ? $rates : false;
}

function tax_eu_positive_id($id) {
  // Tax class, country and zone identifiers use signed INT columns.
  if ((!is_int($id) && !is_string($id))
      || preg_match('/^[1-9][0-9]{0,9}$/D', (string)$id) !== 1
      || (strlen((string)$id) == 10 && strcmp((string)$id, '2147483647') > 0)
      )
  {
    return false;
  }

  return (int)$id;
}

function tax_eu_db_ids($table, $column, $key_column = null) {
  $ids = array();
  $columns = $column.($key_column === null ? '' : ', '.$key_column);
  $query = xtc_db_query("SELECT ".$columns." FROM ".$table);
  if ($query === false) {
    return false;
  }

  while ($row = xtc_db_fetch_array($query)) {
    $id = tax_eu_positive_id($row[$column]);
    if ($id === false) {
      continue;
    }

    $key = $key_column === null ? $id : $row[$key_column];
    if (array_key_exists($key, $ids)) {
      // A country code must point to one shop country.
      $ids[$key] = null;
      continue;
    }
    $ids[$key] = $id;
  }

  return $ids;
}

function tax_eu_parse_geo_zones($configuration) {
  $zones = array();
  foreach (explode(',', $configuration) as $mapping) {
    if (preg_match('/^([A-Z]{2}):([1-9][0-9]{0,9})$/D', $mapping, $parts) === 1) {
      $id = tax_eu_positive_id($parts[2]);
      if ($id !== false) {
        $zones[$parts[1]] = $id;
      }
    }
  }

  return $zones;
}

function tax_eu_save_config($key, $value) {
  return xtc_db_perform(TABLE_CONFIGURATION, array('configuration_value' => $value), 'update', "configuration_key = '".xtc_db_input($key)."'");
}

function tax_eu_save_geo_zones($key, $zones) {
  $configuration = array();
  foreach ($zones as $country => $zone_id) {
    $configuration[] = $country.':'.$zone_id;
  }

  return tax_eu_save_config($key, implode(',', $configuration));
}

function tax_eu_find_or_create_zone($name, $description, $legacy_pattern = '') {
  $zone_id = tax_eu_find_zone($name, $legacy_pattern);

  return $zone_id === 0 ? tax_eu_create_zone($name, $description) : $zone_id;
}

function tax_eu_find_zone($name, $legacy_pattern = '') {
  $where = "geo_zone_name = '".xtc_db_input($name)."'";
  if ($legacy_pattern !== '') {
    $where .= " OR geo_zone_name LIKE '".xtc_db_input($legacy_pattern)."'";
  }
  $query = xtc_db_query("SELECT geo_zone_id FROM ".TABLE_GEO_ZONES." WHERE ".$where);
  if ($query === false || xtc_db_num_rows($query) > 1) {
    return false;
  }

  if (xtc_db_num_rows($query) == 1) {
    $row = xtc_db_fetch_array($query);
    return tax_eu_positive_id($row['geo_zone_id']);
  }

  return 0;
}

function tax_eu_create_zone($name, $description) {
  $data = array(
    'geo_zone_name' => $name,
    'geo_zone_description' => $description,
    'date_added' => 'now()',
  );
  if (xtc_db_perform(TABLE_GEO_ZONES, $data) === false) {
    return false;
  }

  return tax_eu_positive_id(xtc_db_insert_id());
}

function tax_eu_save_rate($zone_id, $class_id, $rate, $priority) {
  $where = 'tax_zone_id = '.(int)$zone_id.' AND tax_class_id = '.(int)$class_id;
  $query = xtc_db_query("SELECT tax_rates_id
                           FROM ".TABLE_TAX_RATES."
                          WHERE ".$where."
                       ORDER BY tax_rates_id");
  if ($query === false) {
    return false;
  }

  $existing = xtc_db_fetch_array($query);
  if ($rate === '') {
    return !$existing || xtc_db_query("DELETE FROM ".TABLE_TAX_RATES." WHERE tax_rates_id = ".(int)$existing['tax_rates_id']) !== false;
  }

  $data = array(
    'tax_rate' => $rate,
    'tax_description' => sprintf('DE::MwSt. %s%%||EN::VAT %s%%', $rate, $rate),
  );
  if ($existing) {
    if ($priority === '99') {
      $data['tax_priority'] = $priority;
    } else {
      $where = 'tax_rates_id = '.(int)$existing['tax_rates_id'];
    }
    $data['last_modified'] = 'now()';

    return xtc_db_perform(TABLE_TAX_RATES, $data, 'update', $where);
  }

  $data['tax_zone_id'] = $zone_id;
  $data['tax_class_id'] = $class_id;
  $data['tax_priority'] = $priority;
  $data['date_added'] = 'now()';

  return xtc_db_perform(TABLE_TAX_RATES, $data);
}
