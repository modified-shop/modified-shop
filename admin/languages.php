<?php
  /* --------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   --------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommerce(languages.php,v 1.33 2003/05/07); www.oscommerce.com
   (c) 2003 nextcommerce (languages.php,v 1.10 2003/08/18); www.nextcommerce.org
   (c) 2006 XT-Commerce (languages.php 1180 2005-08-26)

   Released under the GNU General Public License
   --------------------------------------------------------------*/

  require('includes/application_top.php');

  // an own admin translation may not have the texts yet
  defined('ERROR_LANGUAGE_CODE') or define('ERROR_LANGUAGE_CODE', 'Error: The code may only contain letters, dash and underscore and be at most %s characters long.');
  defined('ERROR_LANGUAGE_CODE_EXISTS') or define('ERROR_LANGUAGE_CODE_EXISTS', 'Error: Another language already uses this code.');
  defined('ERROR_LANGUAGE_DIRECTORY') or define('ERROR_LANGUAGE_DIRECTORY', 'Error: The directory needs a plain name of at most %s characters and must hold the language file of the same name, e.g. lang/english/english.php.');
  defined('ERROR_LANGUAGE_ADMIN_FILES') or define('ERROR_LANGUAGE_ADMIN_FILES', 'Error: As default language the language directory needs the admin language files, e.g. lang/english/admin/english.php and lang/english/admin/buttons.php.');
  defined('ERROR_LANGUAGE_IMAGE') or define('ERROR_LANGUAGE_IMAGE', 'Error: The image must not contain quotes, angle brackets, backslashes, #, ? or .. and may be at most %s characters long.');
  defined('ERROR_LANGUAGE_NOT_SAVED') or define('ERROR_LANGUAGE_NOT_SAVED', 'Error: The language was not saved.');

  //display per page
  $cfg_max_display_results_key = 'MAX_DISPLAY_LANGUAGES_RESULTS';
  $page_max_display_results = xtc_cfg_save_max_display_results($cfg_max_display_results_key);

  $action = (isset($_GET['action']) ? $_GET['action'] : '');
  $page = (isset($_GET['page']) ? (int)$_GET['page'] : 1);

  // the language file the shop loads, or the admin language file with the buttons;
  // only the files count here, so a stored directory with an unusual name is not refused for its name
  function language_files_exist($directory, $admin = false) {
    if (!is_string($directory) || $directory == '') {
      return false;
    }
    if ($admin) {
      return (is_file(DIR_FS_LANGUAGES . $directory . '/admin/' . $directory . '.php')
              && is_file(DIR_FS_LANGUAGES . $directory . '/admin/buttons.php')
              );
    }

    return is_file(DIR_FS_LANGUAGES . $directory . '/' . $directory . '.php');
  }

  // a new or changed value is checked, an unchanged one stays as it is, so an existing language can
  // always be edited; nothing is rewritten or cut by the database, a wrong value stops the save with a message
  if ($action == 'insert' || $action == 'save') {
    require_once(DIR_FS_INC.'xtc_input_validation.inc.php');
    require_once(DIR_FS_INC.'get_column_length.inc.php');
    $check_lID = (($action == 'save' && isset($_GET['lID'])) ? (int)$_GET['lID'] : 0);
    $check_code = ((isset($_POST['code']) && is_string($_POST['code'])) ? xtc_db_prepare_input($_POST['code']) : '');
    $check_directory = ((isset($_POST['directory']) && is_string($_POST['directory'])) ? xtc_db_prepare_input($_POST['directory']) : '');
    $check_image = ((isset($_POST['image']) && is_string($_POST['image'])) ? xtc_db_prepare_input($_POST['image']) : '');
    $check_stored = false;
    if ($action == 'save') {
      $check_query = xtc_db_query("SELECT code, directory, image, status_admin
                                     FROM " . TABLE_LANGUAGES . "
                                    WHERE languages_id = '" . $check_lID . "'");
      $check_stored = xtc_db_fetch_array($check_query);
    }
    $check_errors = array();

    // the code follows the rule of the language switch
    if (!is_array($check_stored) || $check_code !== $check_stored['code']) {
      $code_length = get_column_length(TABLE_LANGUAGES, 'code');
      if ($check_code == '' || xtc_input_validation($check_code, 'lang') !== $check_code || ($code_length > 0 && strlen($check_code) > $code_length)) {
        $check_errors[] = sprintf(ERROR_LANGUAGE_CODE, $code_length);
      } else {
        $check_query = xtc_db_query("SELECT languages_id
                                       FROM " . TABLE_LANGUAGES . "
                                      WHERE code = '" . xtc_db_input($check_code) . "'
                                        AND languages_id != '" . $check_lID . "'");
        if (xtc_db_num_rows($check_query) > 0) {
          $check_errors[] = ERROR_LANGUAGE_CODE_EXISTS;
        }
      }
    }

    // the shop loads the language file of the directory with require_once
    $check_directory_changed = (!is_array($check_stored) || $check_directory !== $check_stored['directory']);
    if ($check_directory_changed) {
      $directory_length = get_column_length(TABLE_LANGUAGES, 'directory');
      if (!preg_match('/^[A-Za-z0-9_.-]+$/', $check_directory)
          || strpos($check_directory, '..') !== false
          || ($directory_length > 0 && strlen($check_directory) > $directory_length)
          || !language_files_exist($check_directory)
          )
      {
        $check_errors[] = sprintf(ERROR_LANGUAGE_DIRECTORY, $directory_length);
      }
    }

    // the shop starts in the default language as well; a changed directory is checked above,
    // an unchanged one could still be without its language file
    if (!$check_directory_changed
        && isset($_POST['default'])
        && $_POST['default'] == 'on'
        && $check_code != DEFAULT_LANGUAGE
        && !language_files_exist($check_directory)
        )
    {
      $check_errors[] = sprintf(ERROR_LANGUAGE_DIRECTORY, get_column_length(TABLE_LANGUAGES, 'directory'));
    }

    // the admin starts in the default language, so it needs the admin language file and the buttons;
    // the admin status only says that texts of this language are edited in the admin
    $check_admin_files = language_files_exist($check_directory, true);
    if (!$check_admin_files
        && ((isset($_POST['default']) && $_POST['default'] == 'on' && $check_code != DEFAULT_LANGUAGE)
            || (is_array($check_stored)
                && $check_directory_changed
                && $check_stored['code'] == DEFAULT_LANGUAGE
                )
            )
        )
    {
      $check_errors[] = ERROR_LANGUAGE_ADMIN_FILES;
    }

    // the image is printed as typed in every flag, so a new value has to work as a relative path as it is
    if ($check_image != '' && (!is_array($check_stored) || $check_image !== $check_stored['image'])) {
      $image_length = get_column_length(TABLE_LANGUAGES, 'image');
      if (preg_match('/["<>#?\\\\\x00-\x1F\x7F]/', $check_image)
          || preg_match('#(^|/)\.\.(/|$)#', $check_image)
          || ($image_length > 0 && mb_strlen($check_image, get_language_charset()) > $image_length)
          )
      {
        $check_errors[] = sprintf(ERROR_LANGUAGE_IMAGE, $image_length);
      }
    }

    if (count($check_errors) > 0) {
      foreach ($check_errors as $check_error) {
        $messageStack->add_session($check_error, 'error');
      }
      xtc_redirect(xtc_href_link(FILENAME_LANGUAGES, 'page=' . $page . (($action == 'save') ? '&lID=' . $check_lID . '&action=edit' : '&action=new')));
    }
  }

  if (xtc_not_null($action)) {
    switch ($action) {
      case 'setlflag':
        $lID = (int)$_GET['lID'];
        $status = (int)$_GET['flag'];
        if ($status == 1) {
          // the shop loads the language file of an active language with require_once
          $lng_query = xtc_db_query("SELECT directory
                                       FROM " . TABLE_LANGUAGES . "
                                      WHERE languages_id = '" . $lID . "'");
          $lng = xtc_db_fetch_array($lng_query);
          if (!is_array($lng) || !language_files_exist($lng['directory'])) {
            require_once(DIR_FS_INC.'get_column_length.inc.php');
            $messageStack->add_session(sprintf(ERROR_LANGUAGE_DIRECTORY, get_column_length(TABLE_LANGUAGES, 'directory')), 'error');
            xtc_redirect(xtc_href_link(FILENAME_LANGUAGES, 'page=' . $page . '&lID=' . $lID));
          }
        }
        xtc_db_query("update " . TABLE_LANGUAGES . " set status = '" . xtc_db_input($status) . "' WHERE languages_id = '" . xtc_db_input($lID) . "'");
        if ($status == 1) {
          // customers of every group may use the language now, each group needs its row
          require_once(DIR_FS_INC.'xtc_add_customers_status_language_rows.inc.php');
          xtc_add_customers_status_language_rows($lID);
        }
        xtc_redirect(xtc_href_link(FILENAME_LANGUAGES, 'page=' . $page . '&lID=' . $lID));
        break;
       case 'setladminflag':
        $lID = (int)$_GET['lID'];
        $status_admin = (int)$_GET['adminflag'];
        if ($status_admin == 1) {
          $lng_query = xtc_db_query("SELECT directory
                                       FROM " . TABLE_LANGUAGES . "
                                      WHERE languages_id = '" . $lID . "'");
          $lng = xtc_db_fetch_array($lng_query);
          // an admin can choose every language with this status in the shop, so the shop needs its file;
          // the admin translation is not needed, the status also opens the texts of the language for editing
          if (!is_array($lng) || !language_files_exist($lng['directory'])) {
            require_once(DIR_FS_INC.'get_column_length.inc.php');
            $messageStack->add_session(sprintf(ERROR_LANGUAGE_DIRECTORY, get_column_length(TABLE_LANGUAGES, 'directory')), 'error');
            xtc_redirect(xtc_href_link(FILENAME_LANGUAGES, 'page=' . $page . '&lID=' . $lID));
          }
        }
        xtc_db_query("update " . TABLE_LANGUAGES . " set status_admin = '" . xtc_db_input($status_admin) . "' WHERE languages_id = '" . xtc_db_input($lID) . "'");
        if ($status_admin == 1) {
          // the customer groups page lists the groups by their row in the admin language
          require_once(DIR_FS_INC.'xtc_add_customers_status_language_rows.inc.php');
          xtc_add_customers_status_language_rows($lID);
        }
        xtc_redirect(xtc_href_link(FILENAME_LANGUAGES, 'page=' . $page . '&lID=' . $lID));
        break;
      case 'insert':
        // a language may only use ENCODE_LANGUAGE_CHARSETS, never store anything else
        $charset_value = get_language_charset(isset($_POST['language_charset']) ? xtc_db_prepare_input($_POST['language_charset']) : '');
        $sql_data_array = array(
            // the name goes into attributes, code, image and directory are checked above
            'name' => str_replace('"', '', strip_tags(xtc_db_prepare_input($_POST['name']))),
            'code' => $check_code,
            'image' => $check_image,
            'directory' => $check_directory,
            'sort_order' => xtc_db_prepare_input($_POST['sort_order']), 
            'language_charset' => $charset_value,
          );
        if (!xtc_db_perform(TABLE_LANGUAGES, $sql_data_array)) {
          // a failed insert must not change anything else, e.g. the default language
          $messageStack->add_session(ERROR_LANGUAGE_NOT_SAVED, 'error');
          xtc_redirect(xtc_href_link(FILENAME_LANGUAGES, 'page=' . $page . '&action=new'));
        }
        $lID = xtc_db_insert_id();

        // create additional customers status
        $customers_status_query=xtc_db_query("SELECT DISTINCT customers_status_id
                                                FROM ".TABLE_CUSTOMERS_STATUS
                                            );
        while ($data=xtc_db_fetch_array($customers_status_query)) {
          $customers_status_data_query = xtc_db_query("SELECT *
                                                         FROM ".TABLE_CUSTOMERS_STATUS."
                                                        WHERE customers_status_id='".$data['customers_status_id']."'");
          $c_data = xtc_db_fetch_array($customers_status_data_query);
          $c_data['language_id'] = $lID;
          xtc_db_perform(TABLE_CUSTOMERS_STATUS, $c_data);
        }
        
        if (isset($_POST['default']) && $_POST['default'] == 'on') {
          xtc_db_query("UPDATE " . TABLE_CONFIGURATION . " 
                           SET configuration_value = '" . xtc_db_input($sql_data_array['code']) . "' 
                         WHERE configuration_key = 'DEFAULT_LANGUAGE'");
        }
        
        unset($_SESSION['language_charset']);
        
        xtc_redirect(xtc_href_link(FILENAME_LANGUAGES, 'page=' . $page . '&lID=' . $lID));
        break;
      case 'save':
        $lID = (int)$_GET['lID'];
       
        // a language may only use ENCODE_LANGUAGE_CHARSETS, never store anything else
        $charset_value = normalize_charset(isset($_POST['language_charset']) ? xtc_db_prepare_input($_POST['language_charset']) : '');

        if ($charset_value === '') {
          // an unusable post must not replace the charset the language already has
          $charset_query = xtc_db_query("SELECT language_charset
                                           FROM " . TABLE_LANGUAGES . "
                                          WHERE languages_id = '" . (int)$lID . "'");
          $charset_current = xtc_db_fetch_array($charset_query);
          $charset_value = get_language_charset(is_array($charset_current) ? $charset_current['language_charset'] : '');
        }

        $sql_data_array = array(
          // the name goes into attributes, code, image and directory are checked above
          'name' => str_replace('"', '', strip_tags(xtc_db_prepare_input($_POST['name']))),
          'code' => $check_code,
          'image' => $check_image,
          'directory' => $check_directory,
          //'status' => xtc_db_prepare_input($_POST['status']),  
          'sort_order' => xtc_db_prepare_input($_POST['sort_order']), 
          'language_charset' => $charset_value,
          //'status_admin' => xtc_db_prepare_input($_POST['status_admin'])
        ); 
        if (!xtc_db_perform(TABLE_LANGUAGES, $sql_data_array, 'update', 'languages_id = \''.$lID.'\'')) {
          // a failed update must not change anything else, e.g. the default language
          $messageStack->add_session(ERROR_LANGUAGE_NOT_SAVED, 'error');
          xtc_redirect(xtc_href_link(FILENAME_LANGUAGES, 'page=' . $page . '&lID=' . $lID . '&action=edit'));
        }
        
        if (isset($_POST['default']) && $_POST['default'] == 'on') {
          xtc_db_query("UPDATE " . TABLE_CONFIGURATION . " 
                           SET configuration_value = '" . xtc_db_input($sql_data_array['code']) . "' 
                         WHERE configuration_key = 'DEFAULT_LANGUAGE'");
        }
        
        unset($_SESSION['language_charset']);
        
        xtc_redirect(xtc_href_link(FILENAME_LANGUAGES, 'page=' . $page . '&lID=' . $lID));
        break;
      case 'deleteconfirm':
        $lID = (int)$_GET['lID'];

        // the confirm step is reachable on its own, so the default language needs its own guard here
        $lng_query = xtc_db_query("SELECT code 
                                     FROM " . TABLE_LANGUAGES . " 
                                    WHERE languages_id = '" . $lID . "'");
        $lng = xtc_db_fetch_array($lng_query);
        if (!is_array($lng) || $lng['code'] == DEFAULT_LANGUAGE) {
          $messageStack->add_session(ERROR_REMOVE_DEFAULT_LANGUAGE, 'error');
          xtc_redirect(xtc_href_link(FILENAME_LANGUAGES, 'page=' . $page));
        }
        unset($lng);

        $language_tables = array(
          TABLE_CATEGORIES_DESCRIPTION => 'language_id',
          TABLE_COUPONS_DESCRIPTION => 'language_id',
          TABLE_CUSTOMERS_STATUS => 'language_id',
          TABLE_ORDERS_STATUS => 'language_id',
          TABLE_PRODUCTS_DESCRIPTION => 'language_id',
          TABLE_PRODUCTS_IMAGES_DESCRIPTION => 'language_id',
          TABLE_PRODUCTS_OPTIONS => 'language_id',
          TABLE_PRODUCTS_OPTIONS_VALUES => 'language_id',
          TABLE_PRODUCTS_VPE => 'language_id',
          TABLE_PRODUCTS_XSELL_GROUPS => 'language_id',
          TABLE_SHIPPING_STATUS => 'language_id',

          TABLE_BANNERS => 'languages_id',
          TABLE_CONTENT_MANAGER => 'languages_id',
          TABLE_CONTENT_MANAGER_CONTENT => 'languages_id',
          TABLE_EMAIL_CONTENT => 'languages_id',
          TABLE_MANUFACTURERS_INFO => 'languages_id',
          TABLE_PRODUCTS_CONTENT => 'languages_id',
          TABLE_PRODUCTS_TAGS_OPTIONS => 'languages_id',
          TABLE_PRODUCTS_TAGS_VALUES => 'languages_id',
        );

        // xtc_db_query() only warns on an error, so every step is checked before the language itself goes
        $delete_failed = false;

        foreach ($language_tables as $language_table => $language_column) {
          if (!xtc_db_query("DELETE FROM " . $language_table . " WHERE " . $language_column . " = '" . $lID . "'")) {
            $delete_failed = true;
          }
        }

        // an order keeps its history, only the reference to the gone language is cleared
        if (!xtc_db_query("UPDATE " . TABLE_ORDERS . " SET languages_id = '0' WHERE languages_id = '" . $lID . "'")) {
          $delete_failed = true;
        }

        // other modules remove their rows of $lID here and set $delete_failed on an error
        foreach(auto_include(DIR_FS_ADMIN.'includes/extra/modules/languages/delete/','php') as $file) require ($file);

        // the language goes last, so an incomplete run can be repeated
        if (!$delete_failed && !xtc_db_query("DELETE FROM " . TABLE_LANGUAGES . " WHERE languages_id = '" . $lID . "'")) {
          $delete_failed = true;
        }

        if ($delete_failed) {
          $messageStack->add_session(ERROR_REMOVE_LANGUAGE_INCOMPLETE, 'error');
        }

        // cached queries still hold rows of the gone language
        require_once(DIR_FS_CATALOG.'includes/modified_cache.php');
        $modified_cache->clear();

        unset($_SESSION['language_charset']);

        xtc_redirect(xtc_href_link(FILENAME_LANGUAGES, 'page=' . $page));
        break;
      case 'delete':
        $lID = (int)$_GET['lID'];
        $lng_query = xtc_db_query("SELECT code 
                                     FROM " . TABLE_LANGUAGES . " 
                                    WHERE languages_id = '" . $lID . "'");
        $lng = xtc_db_fetch_array($lng_query);
        $remove_language = true;
        if ($lng['code'] == DEFAULT_LANGUAGE) {
          $remove_language = false;
          $messageStack->add(ERROR_REMOVE_DEFAULT_LANGUAGE, 'error');
        }
        unset($lng);
        break;
      case 'transfer':
        $lngID_from = (int)$_POST['lngID_from'];
        $lngID_to =(int)$_POST['lngID_to'];
        
        if ($lngID_from != $lngID_to) {
          // create additional categories_description records
          if (isset($_POST['c_desc'])) {
            xtc_db_query("DELETE FROM " . TABLE_CATEGORIES_DESCRIPTION . " WHERE language_id = '" . $lngID_to . "'");
            $categories_query = xtc_db_query("SELECT cd.* 
                                                FROM " . TABLE_CATEGORIES . " c 
                                           LEFT JOIN " . TABLE_CATEGORIES_DESCRIPTION . " cd 
                                                     ON c.categories_id = cd.categories_id 
                                               WHERE cd.language_id = '" . $lngID_from . "'");
            while ($categories = xtc_db_fetch_array($categories_query)) {
              $sql_data_array = $categories;
              $sql_data_array['language_id'] = $lngID_to;
              xtc_db_perform(TABLE_CATEGORIES_DESCRIPTION,$sql_data_array);
            }
          }
          // create additional products_description records
          if (isset($_POST['p_desc'])) {
            xtc_db_query("DELETE FROM " . TABLE_PRODUCTS_DESCRIPTION . " WHERE language_id = '" . $lngID_to . "'");
            $products_query = xtc_db_query("SELECT pd.* 
                                              FROM " . TABLE_PRODUCTS . " p 
                                         LEFT JOIN " . TABLE_PRODUCTS_DESCRIPTION . " pd 
                                                   ON p.products_id = pd.products_id 
                                             WHERE pd.language_id = '" . $lngID_from . "'");
            while ($products = xtc_db_fetch_array($products_query)) {
              $sql_data_array = $products;
              $sql_data_array['language_id'] = $lngID_to;
              xtc_db_perform(TABLE_PRODUCTS_DESCRIPTION,$sql_data_array);
            }
          }
          // create additional products_images_description records
          if (isset($_POST['p_imgdesc'])) {
            xtc_db_query("DELETE FROM " . TABLE_PRODUCTS_IMAGES_DESCRIPTION . " WHERE language_id = '" . $lngID_to . "'");
            $products_query = xtc_db_query("SELECT pid.* 
                                              FROM " . TABLE_PRODUCTS . " p 
                                         LEFT JOIN " . TABLE_PRODUCTS_IMAGES_DESCRIPTION . " pid 
                                                   ON p.products_id = pid.products_id 
                                             WHERE pid.language_id = '" . $lngID_from . "'");
            while ($products = xtc_db_fetch_array($products_query)) {
              $sql_data_array = $products;
              $sql_data_array['language_id'] = $lngID_to;
              xtc_db_perform(TABLE_PRODUCTS_IMAGES_DESCRIPTION,$sql_data_array);
            }
          }
          // create additional products_options records
          if (isset($_POST['p_opt'])) {
            xtc_db_query("DELETE FROM " . TABLE_PRODUCTS_OPTIONS . " WHERE language_id = '" . $lngID_to . "'");
            $products_options_query = xtc_db_query("SELECT * 
                                                      FROM " . TABLE_PRODUCTS_OPTIONS . " 
                                                     WHERE language_id = '" . $lngID_from . "'");
            while ($products_options = xtc_db_fetch_array($products_options_query)) {
              $sql_data_array = $products_options;
              $sql_data_array['language_id'] = $lngID_to;
              xtc_db_perform(TABLE_PRODUCTS_OPTIONS,$sql_data_array);
            }
          }
          // create additional products_options_values records
          if (isset($_POST['p_opt_val'])) {
            xtc_db_query("DELETE FROM " . TABLE_PRODUCTS_OPTIONS_VALUES . " WHERE language_id = '" . $lngID_to . "'");
            $products_options_values_query = xtc_db_query("SELECT * 
                                                             FROM " . TABLE_PRODUCTS_OPTIONS_VALUES . " 
                                                            WHERE language_id = '" . $lngID_from . "'");
            while ($products_options_values = xtc_db_fetch_array($products_options_values_query)) {
              $sql_data_array = $products_options_values;
              $sql_data_array['language_id'] = $lngID_to;
              xtc_db_perform(TABLE_PRODUCTS_OPTIONS_VALUES,$sql_data_array);
            }
          }
          // create additional products_tags_options records
          if (isset($_POST['p_tags_opt'])) {
            xtc_db_query("DELETE FROM " . TABLE_PRODUCTS_TAGS_OPTIONS . " WHERE languages_id = '" . $lngID_to . "'");
            $products_options_query = xtc_db_query("SELECT * 
                                                      FROM " . TABLE_PRODUCTS_TAGS_OPTIONS . " 
                                                     WHERE languages_id = '" . $lngID_from . "'");
            while ($products_options = xtc_db_fetch_array($products_options_query)) {
              $sql_data_array = $products_options;
              $sql_data_array['languages_id'] = $lngID_to;
              xtc_db_perform(TABLE_PRODUCTS_TAGS_OPTIONS,$sql_data_array);
            }
          }
          // create additional products_tags_values records
          if (isset($_POST['p_tags_val'])) {
            xtc_db_query("DELETE FROM " . TABLE_PRODUCTS_TAGS_VALUES . " WHERE languages_id = '" . $lngID_to . "'");
            $products_options_values_query = xtc_db_query("SELECT * 
                                                             FROM " . TABLE_PRODUCTS_TAGS_VALUES . " 
                                                            WHERE languages_id = '" . $lngID_from . "'");
            while ($products_options_values = xtc_db_fetch_array($products_options_values_query)) {
              $sql_data_array = $products_options_values;
              $sql_data_array['languages_id'] = $lngID_to;
              xtc_db_perform(TABLE_PRODUCTS_TAGS_VALUES,$sql_data_array);
            }
          }
          // create additional products_vpe records
          if (isset($_POST['p_vpe'])) {
            xtc_db_query("DELETE FROM " . TABLE_PRODUCTS_VPE . " WHERE language_id = '" . $lngID_to . "'");
            $products_vpe_query = xtc_db_query("SELECT * 
                                                  FROM " . TABLE_PRODUCTS_VPE . " 
                                                 WHERE language_id = '" . $lngID_from . "'");
            while ($products_vpe = xtc_db_fetch_array($products_vpe_query)) {
              $sql_data_array = $products_vpe;
              $sql_data_array['language_id'] = $lngID_to;
              xtc_db_perform(TABLE_PRODUCTS_VPE,$sql_data_array);               
            }
          }
          // create additional manufacturers_info records
          if (isset($_POST['m_info'])) {
            xtc_db_query("DELETE FROM " . TABLE_MANUFACTURERS_INFO . " WHERE languages_id = '" . $lngID_to . "'");
            $manufacturers_query = xtc_db_query("SELECT mi.* 
                                                   FROM " . TABLE_MANUFACTURERS . " m 
                                              LEFT JOIN " . TABLE_MANUFACTURERS_INFO . " mi 
                                                        ON m.manufacturers_id = mi.manufacturers_id 
                                                  WHERE mi.languages_id = '" . $lngID_from . "'");
            while ($manufacturers = xtc_db_fetch_array($manufacturers_query)) {
              $sql_data_array = $manufacturers;
              $sql_data_array['languages_id'] = $lngID_to;
              xtc_db_perform(TABLE_MANUFACTURERS_INFO,$sql_data_array);              
            }
          }
          // create additional orders_status records
          if (isset($_POST['o_status'])) {
            xtc_db_query("DELETE FROM " . TABLE_ORDERS_STATUS . " WHERE language_id = '" . $lngID_to . "'");
            $orders_status_query = xtc_db_query("SELECT * 
                                                   FROM " . TABLE_ORDERS_STATUS . " 
                                                  WHERE language_id = '" . $lngID_from . "'");
            while ($orders_status = xtc_db_fetch_array($orders_status_query)) {
              $sql_data_array = $orders_status;
              $sql_data_array['language_id'] = $lngID_to;
              xtc_db_perform(TABLE_ORDERS_STATUS,$sql_data_array);               
            }
          }
          // create additional shipping_status records
          if (isset($_POST['s_status'])) {
            xtc_db_query("DELETE FROM " . TABLE_SHIPPING_STATUS . " WHERE language_id = '" . $lngID_to . "'");
            $shipping_status_query = xtc_db_query("SELECT * 
                                                     FROM " . TABLE_SHIPPING_STATUS . " 
                                                    WHERE language_id = '" . $lngID_from . "'");
            while ($shipping_status = xtc_db_fetch_array($shipping_status_query)) {
              $sql_data_array = $shipping_status;
              $sql_data_array['language_id'] = $lngID_to;
              xtc_db_perform(TABLE_SHIPPING_STATUS,$sql_data_array); 
            }
          }
          // create additional xsell_groups records
          if (isset($_POST['x_groups'])) {
            xtc_db_query("DELETE FROM " . TABLE_PRODUCTS_XSELL_GROUPS . " WHERE language_id = '" . $lngID_to . "'");
            $xsell_grp_query = xtc_db_query("SELECT * 
                                               FROM " . TABLE_PRODUCTS_XSELL_GROUPS . " 
                                              WHERE language_id = '" . $lngID_from . "'");
            while ($xsell_grp = xtc_db_fetch_array($xsell_grp_query)) {
              $sql_data_array = $xsell_grp;
              $sql_data_array['language_id'] = $lngID_to;
              xtc_db_perform(TABLE_PRODUCTS_XSELL_GROUPS,$sql_data_array); 
            }
          }
          // create additional content_manager records
          if (isset($_POST['c_manager'])) {
            xtc_db_query("DELETE FROM " . TABLE_CONTENT_MANAGER . " WHERE languages_id = '" . $lngID_to . "'");
            $content_manager_query = xtc_db_query("SELECT * 
                                                     FROM " . TABLE_CONTENT_MANAGER . " 
                                                    WHERE languages_id = '" . $lngID_from . "'");
            while ($content_manager = xtc_db_fetch_array($content_manager_query)) {
              $sql_data_array = $content_manager;
              $sql_data_array['languages_id'] = $lngID_to;
              unset($sql_data_array['content_id']);
              xtc_db_perform(TABLE_CONTENT_MANAGER,$sql_data_array);               
            }
          }
          // create additional product_content records
          if (isset($_POST['p_content'])) {
            xtc_db_query("DELETE FROM " . TABLE_PRODUCTS_CONTENT . " WHERE languages_id = '" . $lngID_to . "'");
            $products_content_query = xtc_db_query("SELECT * 
                                                      FROM " . TABLE_PRODUCTS_CONTENT . " 
                                                     WHERE languages_id = '" . $lngID_from . "'");
            while ($products_content = xtc_db_fetch_array($products_content_query)) {
              // a typed attachment belongs to the language of its file, so the new language has
              // to be assigned deliberately instead of inheriting the wrong document
              if (isset($products_content['content_type']) && trim((string)$products_content['content_type']) !== '') {
                continue;
              }

              $sql_data_array = $products_content;
              $sql_data_array['languages_id'] = $lngID_to;
              unset($sql_data_array['content_id']);
              xtc_db_perform(TABLE_PRODUCTS_CONTENT,$sql_data_array);               
            }
          }
          // create additional content_manager_content records
          if (isset($_POST['c_content'])) {
            xtc_db_query("DELETE FROM " . TABLE_CONTENT_MANAGER_CONTENT . " WHERE languages_id = '" . $lngID_to . "'");
            $products_content_query = xtc_db_query("SELECT * 
                                                      FROM " . TABLE_CONTENT_MANAGER_CONTENT . " 
                                                     WHERE languages_id = '" . $lngID_from . "'");
            while ($products_content = xtc_db_fetch_array($products_content_query)) {
              $sql_data_array = $products_content;
              $sql_data_array['languages_id'] = $lngID_to;
              unset($sql_data_array['content_id']);
              xtc_db_perform(TABLE_CONTENT_MANAGER_CONTENT,$sql_data_array);               
            }
          }
          // create additional email_content records
          if (isset($_POST['e_content'])) {
            xtc_db_query("DELETE FROM " . TABLE_EMAIL_CONTENT . " WHERE languages_id = '" . $lngID_to . "'");
            $products_content_query = xtc_db_query("SELECT * 
                                                      FROM " . TABLE_EMAIL_CONTENT . " 
                                                     WHERE languages_id = '" . $lngID_from . "'");
            while ($products_content = xtc_db_fetch_array($products_content_query)) {
              $sql_data_array = $products_content;
              $sql_data_array['languages_id'] = $lngID_to;
              unset($sql_data_array['content_id']);
              xtc_db_perform(TABLE_EMAIL_CONTENT,$sql_data_array);               
            }
          }
          // create additional banners records
          if (isset($_POST['banners'])) {
            xtc_db_query("DELETE FROM " . TABLE_BANNERS . " WHERE languages_id = '" . $lngID_to . "'");
            $banners_query = xtc_db_query("SELECT * 
                                             FROM " . TABLE_BANNERS . " 
                                            WHERE languages_id = '" . $lngID_from . "'");
            while ($banners = xtc_db_fetch_array($banners_query)) {
              $sql_data_array = $banners;
              $sql_data_array['languages_id'] = $lngID_to;
              unset($sql_data_array['banners_id']);
              xtc_db_perform(TABLE_BANNERS,$sql_data_array);               
            }
          }
          // create additional coupons_description records
          if (isset($_POST['co_desc'])) {
            xtc_db_query("DELETE FROM " . TABLE_COUPONS_DESCRIPTION . " WHERE language_id = '" . $lngID_to . "'");
            $coupons_query = xtc_db_query("SELECT cd.* 
                                             FROM " . TABLE_COUPONS . " c 
                                        LEFT JOIN " . TABLE_COUPONS_DESCRIPTION . " cd 
                                                  ON c.coupon_id = cd.coupon_id 
                                            WHERE cd.language_id = '" . $lngID_from . "'");
            while ($coupons = xtc_db_fetch_array($coupons_query)) {
              $sql_data_array = $coupons;
              $sql_data_array['language_id'] = $lngID_to;
              xtc_db_perform(TABLE_COUPONS_DESCRIPTION,$sql_data_array);
            }
          }
          $messageStack->add_session(TEXT_LANGUAGE_TRANSFER_OK, 'success');
        } else {
          $messageStack->add_session(TEXT_LANGUAGE_TRANSFER_ERR, 'error');
        }
        xtc_redirect(xtc_href_link(FILENAME_LANGUAGES, 'page=' . $page));
        break;
    }
  }

  require (DIR_WS_INCLUDES.'head.php');
?>
<style>
.fieldset{
  border: 1px solid #a3a3a3;
  background: #F1F1F1;
}
.transfer{
  margin-top:20px;
}
.SumoSelect.language_charset {
  width: 100%;
}
</style>
</head>
<body>
  <!-- header //-->
  <?php require(DIR_WS_INCLUDES . 'header.php'); ?>
  <!-- header_eof //-->
  <!-- body //-->
  <table class="tableBody">
    <tr>
      <?php //left_navigation
      if (USE_ADMIN_TOP_MENU == 'false') {
        echo '<td class="columnLeft2">'.PHP_EOL;
        echo '<!-- left_navigation //-->'.PHP_EOL;       
        require_once(DIR_WS_INCLUDES . 'column_left.php');
        echo '<!-- left_navigation eof //-->'.PHP_EOL; 
        echo '</td>'.PHP_EOL;      
      }
      ?>
      <!-- body_text //-->
      <td class="boxCenter">
        <div class="pageHeadingImage"><?php echo xtc_image(DIR_WS_ICONS.'heading/icon_configuration.png'); ?></div>
        <div class="pageHeading"><?php echo HEADING_TITLE; ?></div>       
        <div class="main pdg2 flt-l">Configuration</div>
        <table class="tableCenter">
          <tr>
            <td class="boxCenterLeft">
              <table class="tableBoxCenter collapse">
                <tr class="dataTableHeadingRow">
                  <td class="dataTableHeadingContent"><?php echo TABLE_HEADING_LANGUAGE_NAME; ?></td>
                  <td class="dataTableHeadingContent"><?php echo TABLE_HEADING_LANGUAGE_CODE; ?></td>
                  <td class="dataTableHeadingContent"><?php echo TABLE_HEADING_LANGUAGE_STATUS; ?></td>
                  <td class="dataTableHeadingContent"><?php echo TABLE_HEADING_LANGUAGE_STATUS_ADMIN; ?></td>
                  <td class="dataTableHeadingContent txta-r"><?php echo TABLE_HEADING_ACTION; ?>&nbsp;</td>
                </tr>
                <?php
                $languages_query_raw = "SELECT *
                                          FROM " . TABLE_LANGUAGES . " 
                                      ORDER BY sort_order";
                $languages_split = new splitPageResults($page, $page_max_display_results, $languages_query_raw, $languages_query_numrows, 'languages_id', 'lID');
                $languages_query = xtc_db_query($languages_query_raw);

                while ($languages = xtc_db_fetch_array($languages_query)) {
                  if ((!isset($_GET['lID']) || (isset($_GET['lID']) && ($_GET['lID'] == $languages['languages_id']))) && !isset($lInfo) && (substr($action, 0, 3) != 'new')) {
                    $lInfo = new objectInfo($languages);
                  }
                  if (isset($lInfo) && (is_object($lInfo)) && ($languages['languages_id'] == $lInfo->languages_id) ) {
                    echo '<tr class="dataTableRowSelected" onmouseover="this.style.cursor=\'pointer\'" onclick="document.location.href=\'' . xtc_href_link(FILENAME_LANGUAGES, 'page=' . $page . '&lID=' . $lInfo->languages_id . '&action=edit') . '\'">' . "\n";
                  } else {
                    echo '<tr class="dataTableRow" onmouseover="this.className=\'dataTableRowOver\';this.style.cursor=\'pointer\'" onmouseout="this.className=\'dataTableRow\'" onclick="document.location.href=\'' . xtc_href_link(FILENAME_LANGUAGES, 'page=' . $page . '&lID=' . $languages['languages_id']) . '\'">' . "\n";
                  }

                    if (DEFAULT_LANGUAGE == $languages['code']) {
                      echo '<td class="dataTableContent"><b>' . $languages['name'] . ' (' . TEXT_DEFAULT . ')</b></td>' . "\n";
                    } else {
                      echo '<td class="dataTableContent">' . $languages['name'] . '</td>' . "\n";
                    }
                    ?>
                    <td class="dataTableContent"><?php echo $languages['code']; ?></td>                            
                    <td class="dataTableContent">
                      <?php
                      if ($languages['status'] == 1) {
                        echo xtc_image(DIR_WS_IMAGES . 'icon_status_green.gif', IMAGE_ICON_STATUS_GREEN, 12, 12, 'style="margin-left: 5px;"') . '<a onclick="return postLink(this, event);" href="' . xtc_href_link(FILENAME_LANGUAGES, xtc_get_all_get_params(array('page', 'action', 'lID')) . 'action=setlflag&flag=0&lID=' . $languages['languages_id'] . '&page='.$page) . '">' . xtc_image(DIR_WS_IMAGES . 'icon_status_red_light.gif', IMAGE_ICON_STATUS_RED_LIGHT, 12, 12, 'style="margin-left: 5px;"') . '</a>';
                      } else {
                        echo '<a onclick="return postLink(this, event);" href="' . xtc_href_link(FILENAME_LANGUAGES, xtc_get_all_get_params(array('page', 'action', 'lID')) . 'action=setlflag&flag=1&lID=' . $languages['languages_id'].'&page='.$page) . '">' . xtc_image(DIR_WS_IMAGES . 'icon_status_green_light.gif', IMAGE_ICON_STATUS_GREEN_LIGHT, 12, 12, 'style="margin-left: 5px;"') . '</a>' . xtc_image(DIR_WS_IMAGES . 'icon_status_red.gif', IMAGE_ICON_STATUS_RED, 12, 12, 'style="margin-left: 5px;"');
                      }
                      ?>
                    </td>
                    <td class="dataTableContent">
                      <?php
                      if ($languages['status_admin'] == 1) {
                        echo xtc_image(DIR_WS_IMAGES . 'icon_status_green.gif', IMAGE_ICON_STATUS_GREEN, 12, 12, 'style="margin-left: 5px;"') . '<a onclick="return postLink(this, event);" href="' . xtc_href_link(FILENAME_LANGUAGES, xtc_get_all_get_params(array('page', 'action', 'lID')) . 'action=setladminflag&adminflag=0&lID=' . $languages['languages_id'] . '&page='.$page) . '">' . xtc_image(DIR_WS_IMAGES . 'icon_status_red_light.gif', IMAGE_ICON_STATUS_RED_LIGHT, 12, 12, 'style="margin-left: 5px;"') . '</a>';
                      } else {
                        echo '<a onclick="return postLink(this, event);" href="' . xtc_href_link(FILENAME_LANGUAGES, xtc_get_all_get_params(array('page', 'action', 'lID')) . 'action=setladminflag&adminflag=1&lID=' . $languages['languages_id'].'&page='.$page) . '">' . xtc_image(DIR_WS_IMAGES . 'icon_status_green_light.gif', IMAGE_ICON_STATUS_GREEN_LIGHT, 12, 12, 'style="margin-left: 5px;"') . '</a>' . xtc_image(DIR_WS_IMAGES . 'icon_status_red.gif', IMAGE_ICON_STATUS_RED, 12, 12, 'style="margin-left: 5px;"');
                      }
                      ?>
                    </td>                            
                    <td class="dataTableContent txta-r"><?php if (isset($lInfo) && (is_object($lInfo)) && ($languages['languages_id'] == $lInfo->languages_id) ) { echo xtc_image(DIR_WS_IMAGES . 'icon_arrow_right.gif', ICON_ARROW_RIGHT); } else { echo '<a href="' . xtc_href_link(FILENAME_LANGUAGES, 'page=' . $page . '&lID=' . $languages['languages_id']) . '">' . xtc_image(DIR_WS_IMAGES . 'icon_arrow_grey.gif', IMAGE_ICON_INFO) . '</a>'; } ?>&nbsp;</td>
                  </tr>
                  <?php
                }
                ?>                                                
              </table>
                          
              <div class="smallText pdg2 flt-l"><?php echo $languages_split->display_count($languages_query_numrows, $page_max_display_results, $page, TEXT_DISPLAY_NUMBER_OF_LANGUAGES); ?></div>
              <div class="smallText pdg2 flt-r"><?php echo $languages_split->display_links($languages_query_numrows, $page_max_display_results, MAX_DISPLAY_PAGE_LINKS, $page); ?></div>
              <?php echo draw_input_per_page($PHP_SELF,$cfg_max_display_results_key,$page_max_display_results); ?>
             
              <?php
              if (empty($action)) {
                ?>
                <div class="clear"></div>                        
                <div class="smallText pdg2 flt-r"><?php echo '<a class="button" onclick="this.blur();" href="' . xtc_href_link(FILENAME_LANGUAGES, 'page=' . $page . ((isset($lInfo)) ? '&lID=' . $lInfo->languages_id : '') . '&action=new') . '">' . BUTTON_NEW_LANGUAGE . '</a>'; ?></div>
                
                <div class="clear"></div>                
                <div class="transfer main">
                <?php 
                    echo xtc_draw_form('languages', FILENAME_LANGUAGES, 'action=transfer', 'post', 'onsubmit="return confirmSubmit(\'\',\''. TEXT_LANGUAGE_TRANSFER_BTN .' ?\',this)"').PHP_EOL; 
                    echo '<fieldset class="fieldset">'.PHP_EOL;
                    echo '<legend><b>'. TEXT_LANGUAGE_TRANSFER_INFO . '</b></legend>'.PHP_EOL;
                    $lng_query = xtc_db_query("SELECT languages_id, name FROM ".TABLE_LANGUAGES."  ORDER BY sort_order");
                    while ($lng = xtc_db_fetch_array($lng_query)) {
                      $lng_array[] = array ('id' => $lng['languages_id'], 'text' => $lng['name']);
                    }
                    echo '<div class="mrg5">'. xtc_draw_checkbox_field('c_desc', '1', false) . ' ' . TABLE_CATEGORIES_DESCRIPTION . '</div>'.PHP_EOL;
                    echo '<div class="mrg5">'. xtc_draw_checkbox_field('p_desc', '1', false) . ' ' . TABLE_PRODUCTS_DESCRIPTION . '</div>'.PHP_EOL;
                    echo '<div class="mrg5">'. xtc_draw_checkbox_field('p_imgdesc', '1', false) . ' ' . TABLE_PRODUCTS_IMAGES_DESCRIPTION . '</div>'.PHP_EOL;
                    echo '<div class="mrg5">'. xtc_draw_checkbox_field('p_opt', '1', false) . ' ' . TABLE_PRODUCTS_OPTIONS . '</div>'.PHP_EOL;
                    echo '<div class="mrg5">'. xtc_draw_checkbox_field('p_opt_val', '1', false) . ' ' . TABLE_PRODUCTS_OPTIONS_VALUES . '</div>'.PHP_EOL;
                    echo '<div class="mrg5">'. xtc_draw_checkbox_field('p_tags_opt', '1', false) . ' ' . TABLE_PRODUCTS_TAGS_OPTIONS . '</div>'.PHP_EOL;
                    echo '<div class="mrg5">'. xtc_draw_checkbox_field('p_tags_val', '1', false) . ' ' . TABLE_PRODUCTS_TAGS_VALUES . '</div>'.PHP_EOL;
                    echo '<div class="mrg5">'. xtc_draw_checkbox_field('p_vpe', '1', false) . ' ' . TABLE_PRODUCTS_VPE . '</div>'.PHP_EOL;
                    echo '<div class="mrg5">'. xtc_draw_checkbox_field('m_info', '1', false) . ' ' . TABLE_MANUFACTURERS_INFO . '</div>'.PHP_EOL;
                    echo '<div class="mrg5">'. xtc_draw_checkbox_field('o_status', '1', false) . ' ' . TABLE_ORDERS_STATUS . '</div>'.PHP_EOL;
                    echo '<div class="mrg5">'. xtc_draw_checkbox_field('s_status', '1', false) . ' ' . TABLE_SHIPPING_STATUS . '</div>'.PHP_EOL;
                    echo '<div class="mrg5">'. xtc_draw_checkbox_field('x_groups', '1', false) . ' ' . TABLE_PRODUCTS_XSELL_GROUPS . '</div>'.PHP_EOL;
                    echo '<div class="mrg5">'. xtc_draw_checkbox_field('c_manager', '1', false) . ' ' . TABLE_CONTENT_MANAGER . '</div>'.PHP_EOL;
                    echo '<div class="mrg5">'. xtc_draw_checkbox_field('p_content', '1', false) . ' ' . TABLE_PRODUCTS_CONTENT . '</div>'.PHP_EOL;
                    echo '<div class="mrg5">'. xtc_draw_checkbox_field('c_content', '1', false) . ' ' . TABLE_CONTENT_MANAGER_CONTENT . '</div>'.PHP_EOL;
                    echo '<div class="mrg5">'. xtc_draw_checkbox_field('e_content', '1', false) . ' ' . TABLE_EMAIL_CONTENT . '</div>'.PHP_EOL;
                    echo '<div class="mrg5">'. xtc_draw_checkbox_field('banners', '1', false) . ' ' . TABLE_BANNERS . '</div>'.PHP_EOL;
                    echo '<div class="mrg5">'. xtc_draw_checkbox_field('co_desc', '1', false) . ' ' . TABLE_COUPONS_DESCRIPTION . '</div>'.PHP_EOL;
                    echo '<br />'.PHP_EOL;
                    echo '<div class="main important_info mrg5">'.TEXT_LANGUAGE_TRANSFER_INFO2.'</div>';
                    echo '<br />'.PHP_EOL;
                    echo '<div class="mrg5 smallText">'.TEXT_LANGUAGE_TRANSFER_FROM.xtc_draw_pull_down_menu('lngID_from', $lng_array, '' , 'style="width: 135px"').PHP_EOL;
                    echo TEXT_LANGUAGE_TRANSFER_TO. xtc_draw_pull_down_menu('lngID_to', $lng_array, '' , 'style="width: 135px"').PHP_EOL;
                    echo '<input type="submit" class="button" value="' . TEXT_LANGUAGE_TRANSFER_BTN . '" />'.PHP_EOL;
                    echo '</div>'.PHP_EOL;
                    echo '</fieldset>'.PHP_EOL;
                    echo '</form>'.PHP_EOL;
                ?>
                </div>
                <?php
              }
              ?>
            </td>
            <?php
            $heading = array();
            $contents = array();

            $charset_options = array();
            foreach (get_language_charsets() as $language_charset) {
              $charset_options[] = array('id' => $language_charset, 'text' => $language_charset);
            }

            switch ($action) {
              case 'new':
                $heading[] = array('text' => '<b>' . TEXT_INFO_HEADING_NEW_LANGUAGE . '</b>');
                $contents = array('form' => xtc_draw_form('languages', FILENAME_LANGUAGES, 'action=insert'));
                $contents[] = array('text' => TEXT_INFO_INSERT_INTRO);
                $contents[] = array('text' => '<br />' . TEXT_INFO_LANGUAGE_NAME . '<br />' . xtc_draw_input_field('name'));
                $contents[] = array('text' => '<br />' . TEXT_INFO_LANGUAGE_CODE . '<br />' . xtc_draw_input_field('code'));
                $contents[] = array('text' => '<br />' . TEXT_INFO_LANGUAGE_CHARSET . '<br />' . xtc_draw_pull_down_menu('language_charset', $charset_options, get_language_charset()));
                $contents[] = array('text' => '<br />' . TEXT_INFO_LANGUAGE_IMAGE . '<br />' . xtc_draw_input_field('image', 'icon.gif'));
                $contents[] = array('text' => '<br />' . TEXT_INFO_LANGUAGE_DIRECTORY . '<br />' . xtc_draw_input_field('directory'));
                $contents[] = array('text' => '<br />' . TEXT_INFO_LANGUAGE_SORT_ORDER . '<br />' . xtc_draw_input_field('sort_order'));
                $contents[] = array('text' => '<br />' . xtc_draw_checkbox_field('default') . ' ' . TEXT_SET_DEFAULT);
                $contents[] = array('align' => 'center', 'text' => '<br /><input type="submit" class="button" value="' . BUTTON_INSERT . '"/> <a class="button" onclick="this.blur();" href="' . xtc_href_link(FILENAME_LANGUAGES, 'page=' . $page . '&lID=' . (int)$_GET['lID']) . '">' . BUTTON_CANCEL . '</a>');
                break;
              case 'edit':
                $heading[] = array('text' => '<b>' . TEXT_INFO_HEADING_EDIT_LANGUAGE . '</b>');
                $contents = array('form' => xtc_draw_form('languages', FILENAME_LANGUAGES, 'page=' . $page . '&lID=' . $lInfo->languages_id . '&action=save'));
                $contents[] = array('text' => TEXT_INFO_EDIT_INTRO);
                $contents[] = array('text' => '<br />' . TEXT_INFO_LANGUAGE_NAME . '<br />' . xtc_draw_input_field('name', $lInfo->name));
                $contents[] = array('text' => '<br />' . TEXT_INFO_LANGUAGE_CODE . '<br />' . xtc_draw_input_field('code', $lInfo->code));
                $contents[] = array('text' => '<br />' . TEXT_INFO_LANGUAGE_CHARSET . '<br />' . xtc_draw_pull_down_menu('language_charset', $charset_options, get_language_charset($lInfo->language_charset)));
                $contents[] = array('text' => '<br />' . TEXT_INFO_LANGUAGE_IMAGE . '<br />' . xtc_draw_input_field('image', $lInfo->image));
                $contents[] = array('text' => '<br />' . TEXT_INFO_LANGUAGE_DIRECTORY . '<br />' . xtc_draw_input_field('directory', $lInfo->directory));
                $contents[] = array('text' => '<br />' . TEXT_INFO_LANGUAGE_SORT_ORDER . '<br />' . xtc_draw_input_field('sort_order', $lInfo->sort_order));
                if (DEFAULT_LANGUAGE != $lInfo->code)
                  $contents[] = array('text' => '<br />' . xtc_draw_checkbox_field('default') . ' ' . TEXT_SET_DEFAULT);
                $contents[] = array('align' => 'center', 'text' => '<br /><input type="submit" class="button" onclick="this.blur();" value="' . BUTTON_UPDATE . '"/> <a class="button" onclick="this.blur();" href="' . xtc_href_link(FILENAME_LANGUAGES, 'page=' . $page . '&lID=' . $lInfo->languages_id) . '">' . BUTTON_CANCEL . '</a>');
                break;
              case 'delete':
                $heading[] = array('text' => '<b>' . TEXT_INFO_HEADING_DELETE_LANGUAGE . '</b>');
                $contents[] = array('text' => TEXT_INFO_DELETE_INTRO);
                $contents[] = array('text' => '<br /><b>' . $lInfo->name . '</b>');
                $contents[] = array('align' => 'center', 'text' => '<br />' . (($remove_language) ? '<a class="button" onclick="this.blur(); return postLink(this, event);" href="' . xtc_href_link(FILENAME_LANGUAGES, 'page=' . $page . '&lID=' . $lInfo->languages_id . '&action=deleteconfirm') . '">' . BUTTON_DELETE . '</a>' : '') . ' <a class="button" onclick="this.blur();" href="' . xtc_href_link(FILENAME_LANGUAGES, 'page=' . $page . '&lID=' . $lInfo->languages_id) . '">' . BUTTON_CANCEL . '</a>');
                break;
              default:
                if (is_object($lInfo)) {
                  $heading[] = array('text' => '<b>' . $lInfo->name . '</b>');
                  $contents[] = array('align' => 'center', 'text' => '<a class="button" onclick="this.blur();" href="' . xtc_href_link(FILENAME_LANGUAGES, 'page=' . $page . '&lID=' . $lInfo->languages_id . '&action=edit') . '">' . BUTTON_EDIT . '</a> <a class="button" onclick="this.blur();" href="' . xtc_href_link(FILENAME_LANGUAGES, 'page=' . $page . '&lID=' . $lInfo->languages_id . '&action=delete') . '">' . BUTTON_DELETE . '</a>');
                  $contents[] = array('text' => '<br />' . TEXT_INFO_LANGUAGE_NAME . ' ' . $lInfo->name);
                  $contents[] = array('text' => TEXT_INFO_LANGUAGE_CODE . ' ' . $lInfo->code);
                  $contents[] = array('text' => TEXT_INFO_LANGUAGE_CHARSET_INFO . ' ' . $lInfo->language_charset);
                  $contents[] = array('text' => 'Language-ID:' . ' ' . $lInfo->languages_id);
                  $contents[] = array('text' => '<br />' . xtc_image(DIR_WS_LANGUAGES . $lInfo->directory . '/' . $lInfo->image, $lInfo->name));
                  $contents[] = array('text' => '<br />' . TEXT_INFO_LANGUAGE_DIRECTORY . '<br />' . DIR_WS_LANGUAGES . '<b>' . $lInfo->directory . '</b>');
                  $contents[] = array('text' => '<br />' . TEXT_INFO_LANGUAGE_SORT_ORDER . ' ' . $lInfo->sort_order);
                }
                break;
            }

            if ( (xtc_not_null($heading)) && (xtc_not_null($contents)) ) {
              echo '            <td class="boxRight">' . "\n";
              $box = new box;
              echo $box->infoBox($heading, $contents);
              echo '            </td>' . "\n";
            }
            ?>
          </tr>
        </table>
      </td>            
      <!-- body_text_eof //-->
    </tr>
  </table>
  <!-- body_eof //-->
  <!-- footer //-->
  <?php require(DIR_WS_INCLUDES . 'footer.php'); ?>
  <!-- footer_eof //-->
  <br />
</body>
</html>
<?php require(DIR_WS_INCLUDES . 'application_bottom.php'); ?>