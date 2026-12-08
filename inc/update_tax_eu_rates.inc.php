<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  function update_tax_eu_rates() {
    // countries that follow the tax rates of another country
    $additional_countries = array(
      'FR' => array(
        'MC', // Monaco
      ),
    );

    // include needed functions
    require_once(DIR_FS_INC.'get_tax_eu_rates.inc.php');

    // the response is fetched and checked for both tax modules in one place
    $api_rates_array = get_tax_eu_rates($success);

    if ($api_rates_array === false) {
      return false;
    }

    $countries_array = array();
    $countries_query = xtc_db_query("SELECT countries_id,
                                            countries_iso_code_2
                                       FROM ".TABLE_COUNTRIES."
                                   ORDER BY countries_name");
    if ($countries_query === false) {
      return false;
    }

    while ($countries = xtc_db_fetch_array($countries_query)) {
      $countries_array[$countries['countries_iso_code_2']] = (int)$countries['countries_id'];
    }

    $tax_classes_array = array();
    $tax_classes_query = xtc_db_query("SELECT tax_class_id
                                         FROM ".TABLE_TAX_CLASS);
    if ($tax_classes_query === false) {
      return false;
    }

    while ($tax_classes = xtc_db_fetch_array($tax_classes_query)) {
      $tax_classes_array[] = (int)$tax_classes['tax_class_id'];
    }

    $geo_zone_ids_array = array();
    $geo_zones_query = xtc_db_query("SELECT geo_zone_id
                                       FROM ".TABLE_GEO_ZONES);
    if ($geo_zones_query === false) {
      return false;
    }

    while ($geo_zones = xtc_db_fetch_array($geo_zones_query)) {
      $geo_zone_ids_array[] = (int)$geo_zones['geo_zone_id'];
    }

    // a truncated or stale configuration value must not point at a wrong zone,
    // an entry that does not survive this is treated as missing and looked up again
    $geo_zones_array = array();
    if (defined('MODULE_TAX_EU_GEO_ZONES') && MODULE_TAX_EU_GEO_ZONES != '') {
      $geozones = preg_split("/[:,]/", MODULE_TAX_EU_GEO_ZONES);
      for ($i=0, $n=count($geozones); $i+1<$n; $i+=2) {
        if (preg_match('/^[A-Z]{2}$/D', $geozones[$i]) === 1
            && ctype_digit($geozones[$i+1])
            && in_array((int)$geozones[$i+1], $geo_zone_ids_array)
            )
        {
          $geo_zones_array[$geozones[$i]] = (int)$geozones[$i+1];
        }
      }
    }

    // only what this shop actually knows can be written
    $normalized = array();

    foreach ($api_rates_array as $iso_code_2 => $rates_array) {
      if (!isset($countries_array[$iso_code_2])) {
        $success = false;
        continue;
      }

      // an unknown tax class discards the country, the rest of it would be incomplete
      $classes_known = true;
      foreach ($rates_array as $tax_class_id => $tax_rate) {
        if (!in_array($tax_class_id, $tax_classes_array)) {
          $classes_known = false;
          break;
        }
      }

      if ($classes_known === false) {
        $success = false;
        continue;
      }

      $countries_to_update = array($countries_array[$iso_code_2]);
      if (isset($additional_countries[$iso_code_2])) {
        foreach ($additional_countries[$iso_code_2] as $iso_code_2_additional) {
          if (!isset($countries_array[$iso_code_2_additional])) {
            $success = false;
            continue;
          }

          $countries_to_update[] = $countries_array[$iso_code_2_additional];
        }
      }

      $normalized[$iso_code_2] = array(
        'countries' => $countries_to_update,
        'rates' => $rates_array,
      );
    }

    // nothing usable came back, so nothing is written at all
    if (count($normalized) == 0) {
      return false;
    }

    foreach ($normalized as $iso_code_2 => $country_data) {
      if (!isset($geo_zones_array[$iso_code_2])) {
        $check_query = xtc_db_query("SELECT geo_zone_id
                                       FROM ".TABLE_GEO_ZONES."
                                      WHERE geo_zone_name LIKE ('%Steuerzone ".xtc_db_input($iso_code_2)."%')");
        if ($check_query === false) {
          $success = false;
          continue;
        }

        if (xtc_db_num_rows($check_query) == 0) {
          $sql_data_array = array(
            'geo_zone_name' => sprintf('DE::Steuerzone %s||EN::Tax zone %s', $iso_code_2, $iso_code_2),
            'geo_zone_description' => sprintf('DE::Steuerzone %s||EN::Tax zone %s', $iso_code_2, $iso_code_2),
            'date_added' => 'now()'
          );
          if (xtc_db_perform(TABLE_GEO_ZONES, $sql_data_array) === false) {
            $success = false;
            continue;
          }

          $geo_zones_array[$iso_code_2] = (int)xtc_db_insert_id();
        } else {
          $check = xtc_db_fetch_array($check_query);
          $geo_zones_array[$iso_code_2] = (int)$check['geo_zone_id'];
        }
      }

      // xtc_get_tax_rate() adds up every existing zone of an address, its country wide rows and those of
      // its region, whatever the class or priority: an address of the zone that another zone already taxes
      // for a class the zone taxes after this run would pay both rates, so nothing is written for it.
      // these are the classes with a rate in the answer and the classes of the zone the answer does not
      // name; an empty rate removes its class from the zone
      $classes_list = implode(', ', array_map('intval', array_keys($country_data['rates'])));
      $zone_classes = "SELECT tax_class_id FROM ".TABLE_TAX_RATES." WHERE tax_zone_id = ".(int)$geo_zones_array[$iso_code_2];
      $written_classes = array();
      foreach ($country_data['rates'] as $tax_class_id => $tax_rate) {
        if ($tax_rate != '') {
          $written_classes[] = (int)$tax_class_id;
        }
      }
      $taxed_after = "(tr.tax_class_id IN (".$zone_classes.") AND tr.tax_class_id NOT IN (".$classes_list."))";
      if (count($written_classes) > 0) {
        $taxed_after = "(tr.tax_class_id IN (".implode(', ', $written_classes).") OR ".$taxed_after.")";
      }
      $double_query = xtc_db_query("SELECT z2gz.zone_country_id
                                      FROM ".TABLE_ZONES_TO_GEO_ZONES." z2gz
                                      JOIN ".TABLE_GEO_ZONES." gz
                                           ON gz.geo_zone_id = z2gz.geo_zone_id
                                      JOIN ".TABLE_ZONES_TO_GEO_ZONES." own
                                           ON own.zone_country_id = z2gz.zone_country_id
                                          AND own.geo_zone_id = ".(int)$geo_zones_array[$iso_code_2]."
                                          AND (own.zone_id = 0 OR z2gz.zone_id = 0 OR own.zone_id = z2gz.zone_id)
                                      JOIN ".TABLE_TAX_RATES." tr
                                           ON tr.tax_zone_id = z2gz.geo_zone_id
                                          AND ".$taxed_after."
                                     WHERE z2gz.geo_zone_id <> ".(int)$geo_zones_array[$iso_code_2]);
      if ($double_query === false || xtc_db_num_rows($double_query) > 0) {
        $success = false;
        continue;
      }

      // the zone holds one rate per class: with several rows of a class the update or the removal
      // reaches only one of them, and an assignment of the country makes all of them count
      $several_query = xtc_db_query("SELECT tax_class_id
                                       FROM ".TABLE_TAX_RATES."
                                      WHERE tax_zone_id = ".(int)$geo_zones_array[$iso_code_2]."
                                   GROUP BY tax_class_id
                                     HAVING COUNT(*) > 1");
      if ($several_query === false || xtc_db_num_rows($several_query) > 0) {
        $success = false;
        continue;
      }

      // rows of the zone that reach one address twice, a country wide row and a region row or two rows
      // of one region, would add up every rate written here
      $twice_query = xtc_db_query("SELECT z2gz.association_id
                                     FROM ".TABLE_ZONES_TO_GEO_ZONES." z2gz
                                     JOIN ".TABLE_ZONES_TO_GEO_ZONES." other
                                          ON other.zone_country_id = z2gz.zone_country_id
                                         AND other.geo_zone_id = z2gz.geo_zone_id
                                         AND other.association_id <> z2gz.association_id
                                         AND (z2gz.zone_id = 0 OR other.zone_id = 0 OR z2gz.zone_id = other.zone_id)
                                    WHERE z2gz.geo_zone_id = ".(int)$geo_zones_array[$iso_code_2]);
      if ($twice_query === false || xtc_db_num_rows($twice_query) > 0) {
        $success = false;
        continue;
      }

      // the rates come first, a failed write must not leave the country in a zone without them
      $rates_complete = true;
      foreach ($country_data['rates'] as $tax_class_id => $tax_rate) {
        $check_query = xtc_db_query("SELECT tax_rates_id
                                       FROM ".TABLE_TAX_RATES."
                                      WHERE tax_class_id = ".(int)$tax_class_id."
                                        AND tax_zone_id = ".(int)$geo_zones_array[$iso_code_2]);
        if ($check_query === false) {
          $success = $rates_complete = false;
          continue;
        }

        if (xtc_db_num_rows($check_query) == 0 && $tax_rate != '') {
          $sql_data_array = array(
            'tax_zone_id' => (int)$geo_zones_array[$iso_code_2],
            'tax_class_id' => (int)$tax_class_id,
            'tax_priority' => '1',
            'tax_rate' => $tax_rate,
            'tax_description' => sprintf('DE::MwSt. %s%%||EN::VAT %s%%', $tax_rate, $tax_rate),
            'date_added' => 'now()'
          );
          if (xtc_db_perform(TABLE_TAX_RATES, $sql_data_array) === false) {
            $success = $rates_complete = false;
          }
        } else {
          $check = xtc_db_fetch_array($check_query);

          if (isset($check['tax_rates_id'])) {
            if ($tax_rate != '') {
              if (xtc_db_query("UPDATE ".TABLE_TAX_RATES."
                                   SET tax_rate = '".$tax_rate."',
                                       tax_description = '".xtc_db_input(sprintf('DE::MwSt. %s%%||EN::VAT %s%%', $tax_rate, $tax_rate))."',
                                       last_modified = now()
                                 WHERE tax_rates_id = ".(int)$check['tax_rates_id']) === false) {
                $success = $rates_complete = false;
              }
            } else {
              if (xtc_db_query("DELETE FROM ".TABLE_TAX_RATES." WHERE tax_rates_id = ".(int)$check['tax_rates_id']) === false) {
                $success = $rates_complete = false;
              }
            }
          }
        }
      }

      if ($rates_complete === false) {
        continue;
      }

      // a zone without countries taxes nobody yet: a rate of a class the answer does not name may be left
      // from a run whose removal failed, and the first assignment would make it count unconfirmed.
      // a row left from a deleted country or region does not count, the zone is then treated as not in effect;
      // a deleted region still taxes a saved address that refers to it, the checkout reads its zone id from the address
      $unconfirmed_query = xtc_db_query("SELECT tr.tax_rates_id
                                           FROM ".TABLE_TAX_RATES." tr
                                          WHERE tr.tax_zone_id = ".(int)$geo_zones_array[$iso_code_2]."
                                            AND tr.tax_class_id NOT IN (".$classes_list.")
                                            AND NOT EXISTS (SELECT 1
                                                              FROM ".TABLE_ZONES_TO_GEO_ZONES." z2gz
                                                              JOIN ".TABLE_COUNTRIES." c
                                                                   ON c.countries_id = z2gz.zone_country_id
                                                             WHERE z2gz.geo_zone_id = tr.tax_zone_id
                                                               AND (z2gz.zone_id = 0
                                                                    OR EXISTS (SELECT 1
                                                                                 FROM ".TABLE_ZONES." z
                                                                                WHERE z.zone_id = z2gz.zone_id
                                                                                  AND z.zone_country_id = z2gz.zone_country_id
                                                                              )
                                                                    OR EXISTS (SELECT 1
                                                                                 FROM ".TABLE_ADDRESS_BOOK." ab
                                                                                WHERE ab.entry_zone_id = z2gz.zone_id
                                                                                  AND ab.entry_country_id = z2gz.zone_country_id
                                                                              )
                                                                   )
                                                           )");
      if ($unconfirmed_query === false || xtc_db_num_rows($unconfirmed_query) > 0) {
        $success = false;
        continue;
      }

      foreach ($country_data['countries'] as $zone_country_id) {
        $check_query = xtc_db_query("SELECT z2gz.zone_id,
                                            z.zone_id AS region_id,
                                            (SELECT 1
                                               FROM ".TABLE_ADDRESS_BOOK." ab
                                              WHERE ab.entry_zone_id = z2gz.zone_id
                                                AND ab.entry_country_id = z2gz.zone_country_id
                                              LIMIT 1) AS address_ref
                                       FROM ".TABLE_ZONES_TO_GEO_ZONES." z2gz
                                  LEFT JOIN ".TABLE_ZONES." z
                                            ON z.zone_id = z2gz.zone_id
                                           AND z.zone_country_id = z2gz.zone_country_id
                                      WHERE z2gz.zone_country_id = ".(int)$zone_country_id."
                                        AND z2gz.geo_zone_id = ".(int)$geo_zones_array[$iso_code_2]);
        if ($check_query === false) {
          $success = false;
          continue;
        }

        if (xtc_db_num_rows($check_query) > 0) {
          // rows of deleted regions tax only the saved addresses that still refer to them, without one the update does not decide for them
          $assigned = false;
          while ($check = xtc_db_fetch_array($check_query)) {
            if ((int)$check['zone_id'] == 0 || $check['region_id'] !== null || $check['address_ref'] !== null) {
              $assigned = true;
            }
          }
          if ($assigned === false) {
            $success = false;
          }
          continue;
        }

        // xtc_get_tax_rate() adds up the country wide zone and the requested region,
        // so an assignment that already taxes the country has to be moved instead
        // of joined by a second one. the zone is found through its rates, because a
        // zone name is free text in the admin. a rate of any class counts, the zone
        // may tax a class an earlier run could not write yet; a zone with only rates of
        // the EEL module (priority 99) stays apart. regions count too: a new country
        // wide row would apply on top of every one of them.
        // a zone flagged geo_zone_info counts even without rates. it marks a country
        // as outside the tax area, and get_allow_tax() drops the tax of an order for
        // it, which contradicts the rates this module is about to write
        $check_query = xtc_db_query("SELECT DISTINCT z2gz.geo_zone_id
                                       FROM ".TABLE_ZONES_TO_GEO_ZONES." z2gz
                                       JOIN ".TABLE_GEO_ZONES." gz
                                            ON gz.geo_zone_id = z2gz.geo_zone_id
                                  LEFT JOIN ".TABLE_TAX_RATES." tr
                                            ON tr.tax_zone_id = z2gz.geo_zone_id
                                           AND (tr.tax_priority IS NULL OR tr.tax_priority <> 99)
                                      WHERE z2gz.zone_country_id = ".(int)$zone_country_id."
                                        AND z2gz.geo_zone_id <> ".(int)$geo_zones_array[$iso_code_2]."
                                        AND (tr.tax_rates_id IS NOT NULL
                                             OR gz.geo_zone_info = '1'
                                            )");
        if ($check_query === false) {
          $success = false;
          continue;
        }

        // several taxing zones are a hand made setup, moving one of them would be a
        // guess and adding a country wide row would raise every region
        if (xtc_db_num_rows($check_query) > 1) {
          $success = false;
          continue;
        }

        $source_zone_id = 0;
        if (xtc_db_num_rows($check_query) == 1) {
          $check = xtc_db_fetch_array($check_query);
          $source_zone_id = (int)$check['geo_zone_id'];

          // a rate of the old zone for a class the answer does not cover would be gone after the move,
          // also one of a deleted class: its id may still be in use, the checkout does not ask for the class.
          // a zone with rates of the EEL module is not moved at all
          $lost_query = xtc_db_query("SELECT tax_rates_id
                                        FROM ".TABLE_TAX_RATES."
                                       WHERE tax_zone_id = ".$source_zone_id."
                                         AND (tax_priority = 99
                                              OR tax_class_id NOT IN (".$classes_list.")
                                             )");
          if ($lost_query === false || xtc_db_num_rows($lost_query) > 0) {
            $success = false;
            continue;
          }

          // the rows move together: a country wide row and a region row, or two rows of one region,
          // tax an address twice in the new zone, also when the old zone only marked it without rates
          $twice_query = xtc_db_query("SELECT mv.association_id
                                         FROM ".TABLE_ZONES_TO_GEO_ZONES." mv
                                         JOIN ".TABLE_ZONES_TO_GEO_ZONES." other
                                              ON other.zone_country_id = mv.zone_country_id
                                             AND other.geo_zone_id = mv.geo_zone_id
                                             AND other.association_id <> mv.association_id
                                             AND (mv.zone_id = 0 OR other.zone_id = 0 OR mv.zone_id = other.zone_id)
                                        WHERE mv.zone_country_id = ".(int)$zone_country_id."
                                          AND mv.geo_zone_id = ".$source_zone_id);
          if ($twice_query === false || xtc_db_num_rows($twice_query) > 0) {
            $success = false;
            continue;
          }

          // rows of deleted regions tax only the saved addresses that still refer to them, without one they would not tax the country either
          $live_query = xtc_db_query("SELECT mv.association_id
                                        FROM ".TABLE_ZONES_TO_GEO_ZONES." mv
                                   LEFT JOIN ".TABLE_ZONES." z
                                             ON z.zone_id = mv.zone_id
                                            AND z.zone_country_id = mv.zone_country_id
                                       WHERE mv.zone_country_id = ".(int)$zone_country_id."
                                         AND mv.geo_zone_id = ".$source_zone_id."
                                         AND (mv.zone_id = 0
                                              OR z.zone_id IS NOT NULL
                                              OR EXISTS (SELECT 1
                                                           FROM ".TABLE_ADDRESS_BOOK." ab
                                                          WHERE ab.entry_zone_id = mv.zone_id
                                                            AND ab.entry_country_id = mv.zone_country_id
                                                        )
                                             )");
          if ($live_query === false || xtc_db_num_rows($live_query) < 1) {
            $success = false;
            continue;
          }
        }

        // the zones the country keeps must not tax a class of the new zone for the same address, also not
        // one an earlier run has written there: a new row is country wide, moved rows keep their region
        $overlap = "AND z2gz.zone_id IS NOT NULL";
        if ($source_zone_id > 0) {
          $overlap = "AND EXISTS (SELECT 1
                                    FROM ".TABLE_ZONES_TO_GEO_ZONES." mv
                                   WHERE mv.zone_country_id = z2gz.zone_country_id
                                     AND mv.geo_zone_id = ".$source_zone_id."
                                     AND (mv.zone_id = 0 OR z2gz.zone_id = 0 OR mv.zone_id = z2gz.zone_id)
                                 )";
        }
        $kept_query = xtc_db_query("SELECT z2gz.association_id
                                      FROM ".TABLE_ZONES_TO_GEO_ZONES." z2gz
                                      JOIN ".TABLE_GEO_ZONES." gz
                                           ON gz.geo_zone_id = z2gz.geo_zone_id
                                      JOIN ".TABLE_TAX_RATES." tr
                                           ON tr.tax_zone_id = z2gz.geo_zone_id
                                          AND tr.tax_class_id IN (".$zone_classes.")
                                     WHERE z2gz.zone_country_id = ".(int)$zone_country_id."
                                       AND z2gz.geo_zone_id NOT IN (".(int)$geo_zones_array[$iso_code_2].", ".$source_zone_id.")
                                       ".$overlap);
        if ($kept_query === false || xtc_db_num_rows($kept_query) > 0) {
          $success = false;
          continue;
        }

        if ($source_zone_id > 0) {
          if (xtc_db_query("UPDATE ".TABLE_ZONES_TO_GEO_ZONES."
                               SET geo_zone_id = ".(int)$geo_zones_array[$iso_code_2].",
                                   last_modified = now()
                             WHERE zone_country_id = ".(int)$zone_country_id."
                               AND geo_zone_id = ".$source_zone_id) === false) {
            $success = false;
          }

          continue;
        }

        // nothing taxes this country for these classes yet
        $sql_data_array = array(
          'zone_country_id' => (int)$zone_country_id,
          'zone_id' => '0',
          'geo_zone_id' => (int)$geo_zones_array[$iso_code_2],
          'date_added' => 'now()'
        );
        if (xtc_db_perform(TABLE_ZONES_TO_GEO_ZONES, $sql_data_array) === false) {
          $success = false;
        }
      }
    }

    $configuration = array();
    foreach ($geo_zones_array as $key => $val) {
      $configuration[] = $key.':'.$val;
    }
    if (xtc_db_query("UPDATE ".TABLE_CONFIGURATION."
                         SET configuration_value = '".xtc_db_input(implode(',', $configuration))."'
                       WHERE configuration_key = 'MODULE_TAX_EU_GEO_ZONES'") === false) {
      $success = false;
    }

    return $success;
  }
