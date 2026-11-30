<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/


  // set all directories to be deleted                     
  $unlink_dir = array(
    '_installer/buttons',
    '_installer/images/buttons',
    '_installer/inc',
    '_installer/includes/css',
    '_installer/includes/javascript',
    '_installer/includes/templates',
    '_installer/language',
    DIR_ADMIN.'includes/local',
    DIR_ADMIN.'includes/haendlerbund/images/_notes',
    DIR_ADMIN.'includes/modules/carp',
    DIR_ADMIN.'includes/modules/ckeditor/plugins/flash',
    DIR_ADMIN.'includes/modules/ckeditor/plugins/wsc',
    DIR_ADMIN.'includes/modules/email_preview',
    DIR_ADMIN.'includes/modules/export/idealo_lib',
    DIR_ADMIN.'includes/modules/fckeditor',
    DIR_ADMIN.'includes/modules/filemanager/js/cors',
    DIR_ADMIN.'includes/modules/invoice_number',
    DIR_ADMIN.'includes/modules/kcfinder',
    DIR_ADMIN.'includes/modules/magpierss',
    DIR_ADMIN.'includes/safeterms',
    DIR_ADMIN.'includes/xsbooster',
    DIR_ADMIN.'rss',
    'api/easybill', 
    'api/easymarketing',
    'api/findologic',
    'api/trustedshops',
    'callback/billpay',
    'callback/masterpayment',
    'callback/moneybookers',
    'callback/pn_sofortueberweisung',
    'callback/sofort',
    'callback/worldpay',
    'callback/xtbooster',
    'export/easybill',
    'export/idealo',
    'export/idealo_realtime',
    'images/icons/moneybookers',
    'images/infobox',
    'includes/classes/nusoap',
    'includes/classes/Smarty_2.6.22',
    'includes/classes/Smarty_2.6.26',
    'includes/classes/Smarty_2.6.27',
    'includes/external/billpay', 
    'includes/external/billsafe', 
    'includes/external/easybill', 
    'includes/external/easycredit', 
    'includes/external/econda',
    'includes/external/findologic',
    'includes/external/internetmarke',
    'includes/external/klarna/KITT',
    'includes/external/klarna/api',
    'includes/external/klarna/template',
    'includes/external/magnalister/js/marketplaces/ayn24',
    'includes/external/magnalister/php/modules/ayn24',
    'includes/external/magnalister/php/modules/laary',
    'includes/external/magnalister/php/modules/meinpaket',
    'includes/external/masterpayment',
    'includes/external/nusoap',
    'includes/external/payone/php/Payone/Log4php',
    'includes/external/paypal/lib/Psr',
    'includes/external/phpfastcache/3.0.0',
    'includes/external/phpfastcache/_extensions',
    'includes/external/phpfastcache/bin',
    'includes/external/phpfastcache/src',
    'includes/external/Phpfastcache/3.0.0',
    'includes/external/Phpfastcache/_extensions',
    'includes/external/Phpfastcache/Autoload',
    'includes/external/Phpfastcache/bin',
    'includes/external/Phpfastcache/Drivers/Arangodb',
    'includes/external/Phpfastcache/Drivers/Cookie',
    'includes/external/Phpfastcache/Drivers/Couchbase',
    'includes/external/Phpfastcache/Drivers/Couchdb',
    'includes/external/Phpfastcache/Drivers/Devfalse',
    'includes/external/Phpfastcache/Drivers/Devtrue',
    'includes/external/Phpfastcache/Drivers/Dynamodb',
    'includes/external/Phpfastcache/Drivers/Firestore',
    'includes/external/Phpfastcache/Drivers/Mongodb',
    'includes/external/Phpfastcache/Drivers/Solr',
    'includes/external/Phpfastcache/src',
    'includes/external/phpmailer/language',
    'includes/external/Psr/Http/Factory',
    'includes/external/shopgate',
    'includes/external/shopgate/shopgate_library',
    'includes/external/sofort',
    'includes/extra/default/categories_content',
    'includes/econda',
    'includes/iclear',
    'includes/janolaw',
    'includes/masterpayment',
    'includes/modules/payment/klarna',
    'includes/nusoap',
    'includes/shopgate',
    'shopstat',
    'sseq-filter',
    'sseq-lib',
    'callback/sofort/library',
    'callback/sofort/ressources',
    'xtc_installer',
  );


  if (!isset($unlinked_files)) {
    $unlinked_files = array(
      'error' => array(
        'files' => array(),
        'dir' => array(),
      ),
      'success' => array(
        'files' => array(),
        'dir' => array(),
      ),
    );
  }
  foreach ($unlink_dir as $unlink) {
    if (trim($unlink) != '' && is_dir(DIR_FS_DOCUMENT_ROOT.$unlink)) {  
      rrmdir($unlink);
    }
  }
?>