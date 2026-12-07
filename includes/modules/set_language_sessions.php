<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/
   
$language_not_found = false;

if (isset($_SESSION['language_shop'])) {
  $language_shop_query = xtc_db_query("SELECT languages_id, code, directory, language_charset
                                        FROM ".TABLE_LANGUAGES."
                                       WHERE languages_id = '".(int)$_SESSION['language_shop']."'");
  $language_shop = xtc_db_fetch_array($language_shop_query);
  if (is_array($language_shop)) {
    $_SESSION['language'] = $language_shop['directory'];
    $_SESSION['languages_id'] = $language_shop['languages_id'];
    $_SESSION['language_charset'] = $language_shop['language_charset'];
    $_SESSION['language_code'] = $language_shop['code'];
  } else {
    unset($_SESSION['language'], $_SESSION['languages_id'], $_SESSION['language_code'], $_SESSION['language_charset']);
  }
  unset($_SESSION['language_shop']);
}

foreach(auto_include(DIR_FS_CATALOG.'includes/extra/modules/set_language_sessions/','php') as $file) require_once ($file); 

if (isset($_GET['language'])
    || !isset($_SESSION['language'])
    || !isset($_SESSION['languages_id'])
    || !isset($_SESSION['language_charset'])
    || !isset($_SESSION['language_code'])
    )
{
  require_once (DIR_WS_CLASSES.'language.php');
  
  if (isset($_GET['language'])) {
    $_GET['language'] = xtc_input_validation($_GET['language'], 'lang');
    $lng = new language($_GET['language']);
  } else {
    $lng = new language(DEFAULT_LANGUAGE);
    if (USE_BROWSER_LANGUAGE == 'true') {
      $lng->get_browser_language();
    }
  }
  
  $_SESSION['language'] = $lng->language['directory'];
  $_SESSION['languages_id'] = $lng->language['id'];
  $_SESSION['language_charset'] = $lng->language['language_charset'];
  $_SESSION['language_code'] = $lng->language['code'];

  if (isset($_GET['language']) && !isset($lng->catalog_languages[$_GET['language']])) {
    $_GET['language'] = DEFAULT_LANGUAGE;
    $language_not_found = true;
  }
}

// set default charset
if (!function_exists('set_session_charset')) {
  require_once(DIR_FS_INC.'html_encoding.php');
}
set_session_charset();
