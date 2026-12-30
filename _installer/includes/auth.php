<?php
  /* --------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   ----------------------------------------------------------------
   Released under the GNU General Public License
   --------------------------------------------------------------*/

  function check_auth() {
    if (!isset($_SESSION['auth']) || $_SESSION['auth'] === false) {
      // the administration started the update, see admin/check_update.php
      if (is_file(DIR_FS_INC.'installer_proof.inc.php')) {
        require_once(DIR_FS_INC.'installer_proof.inc.php');
        if (installer_proof_take('update', 60) !== false) {
          return true;
        }
      }

      if (isset($_POST) && count($_POST) > 0) {
        // include functions
        require_once(DIR_FS_INC.'auto_include.inc.php');
        require_once(DIR_WS_INCLUDES . 'database_tables.php');
  
        require_once (DIR_FS_INC.'xtc_not_null.inc.php');
        require_once (DIR_FS_INC.'xtc_validate_password.inc.php');

        // Database
        $db_type = get_mysql_type();
        require_once (DIR_FS_INC.'db_functions_'.$db_type.'.inc.php');
        require_once (DIR_FS_INC.'db_functions.inc.php');

        // make a connection to the database... now
        xtc_db_connect() or die('Unable to connect to database server!');
  
        $email_address = ((isset($_POST['email_address']) && is_string($_POST['email_address'])) ? xtc_db_prepare_input($_POST['email_address']) : '');
        $password = installer_read_password($_POST['password'] ?? '');
        $password_typed = ((isset($_POST['password']) && is_string($_POST['password'])) ? $_POST['password'] : '');
      
        // check if email exists
        $check_customer_query = xtc_db_query("SELECT customers_id, 
                                                     customers_password
                                                FROM ".TABLE_CUSTOMERS." 
                                               WHERE customers_email_address = '".xtc_db_input($email_address)."' 
                                                 AND customers_status = '0'
                                                 AND account_type = '0'");

        if (xtc_db_num_rows($check_customer_query) > 0) {
          // change password field
          xtc_db_query("ALTER TABLE ".TABLE_CUSTOMERS." MODIFY customers_password VARCHAR(255) NOT NULL");

          // Check that password is good
          $check_customer = xtc_db_fetch_array($check_customer_query);      
          if (xtc_validate_password($password, $check_customer['customers_password'], false) !== true) {
            // step 2 of earlier versions stored the password as typed
            $password = $password_typed;
            if (xtc_validate_password($password, $check_customer['customers_password'], false) !== true) {
              return false;
            }
          }

          // the second factor as in login_admin.php, shops before 3.4.0 do not have it
          if (is_file(DIR_FS_EXTERNAL.'customers_auth/autoload.php')) {
            require_once(DIR_FS_EXTERNAL.'customers_auth/autoload.php');
            if (!CustomersAuthRepair::check($check_customer, $password)) {
              return false;
            }
          }
        } else {
          return false;
        }
      } else {
        return false;
      }
    }
    return true;
  }

  function show_auth() {
    global $PHP_SELF;
    
    define('_MODIFIED_SHOP_LOGIN', true);

    // the form is a german file of the old shop, so the message goes into its output; other installer forms send a token
    if (isset($_POST['email_address']) && isset($_POST['password']) && !isset($_POST['installer_token'])) {
      require_once(DIR_FS_INSTALLER.'lang/german.php');
      ob_start(function ($page) {
        return preg_replace('/<\/h1>/', '$0<div role="alert" style="margin:0 0 10px 0; padding:10px; color:#a94442; background:#f2dede; border:solid 1px #ebccd1; border-radius:4px;">'.ERROR_ADMIN_LOGIN.'</div>', $page, 1);
      });
    }

    include(DIR_FS_CATALOG.'includes/login_admin.php');
    exit();
  }
  
  function check_db() {
    // include functions
    require_once(DIR_FS_INC.'auto_include.inc.php');
    require_once(DIR_WS_INCLUDES . 'database_tables.php');

    require_once (DIR_FS_INC.'xtc_not_null.inc.php');
    require_once (DIR_FS_INC.'xtc_validate_password.inc.php');

    // Database
    $db_type = get_mysql_type();
    require_once (DIR_FS_INC.'db_functions_'.$db_type.'.inc.php');
    require_once (DIR_FS_INC.'db_functions.inc.php');

    $check_db = false;
    if (DB_SERVER_USERNAME != '') {
      // make a connection to the database... now
      $check_db = xtc_db_connect();
      
      // an installed shop without database connection must not skip the login
      if ($check_db === false) {
        die('Unable to connect to database server!');
      }

      if ($check_db !== false) {
        $check_db = false;
        
        $check_table = xtc_db_query("SHOW TABLES WHERE `Tables_in_".DB_DATABASE."` = '".TABLE_CUSTOMERS."'");
        if (xtc_db_num_rows($check_table) > 0) {     
          $check_query = xtc_db_query("SELECT *
                                         FROM ".TABLE_CUSTOMERS);
          if (xtc_db_num_rows($check_query) > 0) {
            $check_db = true;
            
            // save session handler
            save_session_handler();
          }
        }
      }
    }
  
    return $check_db;
  } 
