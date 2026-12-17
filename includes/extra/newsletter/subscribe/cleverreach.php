<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  if (defined('MODULE_CLEVERREACH_STATUS') && MODULE_CLEVERREACH_STATUS == 'true') {
    // include needed classes
    require_once(DIR_FS_EXTERNAL.'CleverReach/classes/cleverreach_connection.php');

    // a failure ends up in the newsletter class
    $cleverreach = new cleverreach_connection();
    $apiManager = $cleverreach->api();

    if ($apiManager !== null) {
      $data = $apiManager->getSubscriber($mail, MODULE_CLEVERREACH_GROUP);
      
      if (isset($data['error'])) {
        $newsletter_query = xtc_db_query("SELECT * 
                                            FROM ".TABLE_NEWSLETTER_RECIPIENTS." 
                                           WHERE customers_email_address = '".xtc_db_input($mail)."'");
        $newsletter = xtc_db_fetch_array($newsletter_query);

        $apiManager->createSubscriber(
          $mail,
          MODULE_CLEVERREACH_GROUP, 
          true,
          array(
            'firstname' => encode_utf8($newsletter['customers_firstname'], $_SESSION['language_charset'], true),
            'lastname' => encode_utf8($newsletter['customers_lastname'], $_SESSION['language_charset'], true)
          )
        );
      } elseif ($data['active'] !== true) {
        $apiManager->setSubscriberStatus($mail, MODULE_CLEVERREACH_GROUP, true);
      }
    }
  }
