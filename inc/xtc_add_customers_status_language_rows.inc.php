<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  /**
   * xtc_add_customers_status_language_rows()
   *
   * a customer group needs a row in every language of the shop; a missing row becomes a copy
   * of a row in an admin language, whose settings the form keeps current, the default language
   * first, then by sort order
   *
   * @param int $language_id language of the rows
   * @param int|null $customers_status_id only this group, null for every group
   */
  function xtc_add_customers_status_language_rows($language_id, $customers_status_id = null) {
    require_once(DIR_FS_INC.'get_column_length.inc.php');

    $missing_query = xtc_db_query("SELECT DISTINCT cs.customers_status_id
                                     FROM " . TABLE_CUSTOMERS_STATUS . " cs
                                LEFT JOIN " . TABLE_CUSTOMERS_STATUS . " csl
                                          ON csl.customers_status_id = cs.customers_status_id
                                             AND csl.language_id = '" . (int)$language_id . "'
                                    WHERE csl.customers_status_id IS NULL
                                          " . (($customers_status_id !== null) ? "AND cs.customers_status_id = '" . (int)$customers_status_id . "'" : ''));
    while ($missing = xtc_db_fetch_array($missing_query)) {
      $source_query = xtc_db_query("SELECT cs.*
                                      FROM " . TABLE_CUSTOMERS_STATUS . " cs
                                      JOIN " . TABLE_LANGUAGES . " l
                                           ON l.languages_id = cs.language_id
                                     WHERE cs.customers_status_id = '" . (int)$missing['customers_status_id'] . "'
                                  ORDER BY (l.status_admin = '1') DESC,
                                           (l.code = '" . xtc_db_input(DEFAULT_LANGUAGE) . "') DESC,
                                           l.sort_order
                                     LIMIT 1");
      if (!$sql_data_array = xtc_db_fetch_array($source_query)) {
        continue;
      }
      $source_language_id = (int)$sql_data_array['language_id'];

      // the name is unique within a language, and nobody may edit it in a language without the admin flag
      $name = $sql_data_array['customers_status_name'];
      for ($try = 1; ; $try++) {
        $name_query = xtc_db_query("SELECT customers_status_id
                                      FROM " . TABLE_CUSTOMERS_STATUS . "
                                     WHERE language_id = '" . (int)$language_id . "'
                                       AND customers_status_name = '" . xtc_db_input($sql_data_array['customers_status_name']) . "'
                                     LIMIT 1");
        if (xtc_db_num_rows($name_query) < 1) {
          break;
        }
        // every try has its own suffix, so a free name turns up
        $suffix = ' (' . (int)$missing['customers_status_id'] . (($try > 1) ? '-' . $try : '') . ')';
        $length = max(get_column_length(TABLE_CUSTOMERS_STATUS, 'customers_status_name') - strlen($suffix), 0);
        $short = ((function_exists('mb_substr') && mb_check_encoding($name, 'UTF-8')) ? mb_substr($name, 0, $length, 'UTF-8') : substr($name, 0, $length));
        $sql_data_array['customers_status_name'] = $short . $suffix;
      }

      // copied in SQL, xtc_db_perform() would store an empty value for NULL
      $columns = array();
      foreach (array_keys($sql_data_array) as $column) {
        if ($column == 'language_id') {
          $columns[$column] = "'" . (int)$language_id . "'";
        } elseif ($column == 'customers_status_name') {
          $columns[$column] = "'" . xtc_db_input($sql_data_array['customers_status_name']) . "'";
        } else {
          $columns[$column] = "`" . $column . "`";
        }
      }
      xtc_db_query("INSERT INTO " . TABLE_CUSTOMERS_STATUS . " (`" . implode("`, `", array_keys($columns)) . "`)
                         SELECT " . implode(", ", $columns) . "
                           FROM " . TABLE_CUSTOMERS_STATUS . "
                          WHERE customers_status_id = '" . (int)$missing['customers_status_id'] . "'
                            AND language_id = '" . $source_language_id . "'");
    }
  }
