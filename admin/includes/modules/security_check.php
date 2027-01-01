<?php
/* --------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   --------------------------------------------------------------
   based on:
   (c) 2003 nextcommerce (security_check.php,v 1.2 2003/08/23); www.nextcommerce.org
   (c) 2006 xt-commerce (security_check.php 1221 2005-09-20); www.xt-commerce.com
   (c) 2011 WEB-Shop Software http://www.webs.de/

   Released under the GNU General Public License
   --------------------------------------------------------------*/

defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

define('SSL_VERSION_MIN', '1.2');
define('PHP_VERSION_MIN', '8.0.0');
define('PHP_VERSION_MAX', '8.5.99');
define('DB_MYSQL_VERSION_MIN', '8.0.0');
define('DB_MARIADB_VERSION_MIN', '10.2.4');

require_once (DIR_FS_INC.'get_database_version.inc.php');
require_once (DIR_FS_INC.'get_database_server_version.inc.php');
require_once (DIR_WS_INCLUDES.'file_permissions.php');

$check = array();
$warnings = array();

/*******************************************************************************
 ** check Database Version
 ******************************************************************************/
$db_version_check = get_database_version();
if ($db_version_check['full'] !== constant('DB_VERSION')) {
  $check[] = sprintf(ERROR_DB_VERSION_UPDATE_INFO, $db_version_check['full'], constant('DB_VERSION'));
}

if (!empty($check)) {
  $warnings[] = ERROR_DB_VERSION_UPDATE.'<ul><li>'.implode('</li><li>',$check).'</li></ul>';
}

/*******************************************************************************
 ** check countries without tax zone assignment
 ******************************************************************************/
$check = array();
$countries_without_tax_zone_query = xtc_db_query(
  "SELECT c.countries_name,
          c.countries_iso_code_2
     FROM ".TABLE_COUNTRIES." c
    WHERE c.status = 1
      AND NOT EXISTS (
            SELECT 1
              FROM ".TABLE_ZONES_TO_GEO_ZONES." z
              JOIN ".TABLE_GEO_ZONES." g
                ON g.geo_zone_id = z.geo_zone_id
             WHERE z.zone_country_id = c.countries_id
          )
 ORDER BY c.countries_name"
);
while ($country = xtc_db_fetch_array($countries_without_tax_zone_query)) {
  $check[] = encode_htmlentities($country['countries_name'])
             .' ('.encode_htmlentities($country['countries_iso_code_2']).')';
}

if (!empty($check)) {
  $warnings[] = sprintf(
    WARNING_COUNTRIES_WITHOUT_TAX_ZONE,
    xtc_href_link(FILENAME_GEO_ZONES)
  ).'<ul><li>'.implode('</li><li>', $check).'</li></ul>';
}

/*******************************************************************************
 ** check file permissions
 ******************************************************************************/
if (WARN_CONFIG_WRITEABLE == 'true') {
  $check = array();
  foreach($configFiles as $file) {
    if (is_file($file) && is_writable($file)) {
      $check[] = $file;
    }
  }
  if (!empty($check)) {
    $warnings[] = '<p>'.TEXT_FILE_WARNING_WRITABLE.'</p><ul><li>'.implode('</li><li>',$check).'</li></ul>';
  }
}

if (WARN_FILES_WRITEABLE == 'true') {
  $check = array();
  foreach($writeableFiles as $file) {
    if (is_file($file) && !is_writable($file)) {
      $check[] = $file;
    }
  }
  if (!empty($check)) {
    $warnings[] = '<p>'.TEXT_FILE_WARNING.'</p><ul><li>'.implode('</li><li>',$check).'</li></ul>';
  }
}

if(defined('MODULE_JANOLAW_STATUS') && MODULE_JANOLAW_STATUS == 'True' && defined('MODULE_JANOLAW_TYPE') && MODULE_JANOLAW_TYPE == 'File') {
  $check = array();
  foreach($writeableJanolawFiles as $file) {
    if (is_file($file) && !is_writable($file)) {
      $check[] = $file;
    }
  }
  if (!empty($check)) {
    $warnings[] = '<p>'.TEXT_FILE_WARNING.'</p><ul><li>'.implode('</li><li>',$check).'</li></ul>';
  }
}

/*******************************************************************************
 ** check folder permissions
 ******************************************************************************/

// writeable dirs - only check if dir exists
if (WARN_DIRS_WRITEABLE == 'true') {
  $check = array();
  foreach($writeableDirs as $dir) {
    if (is_dir($dir) && !is_writable($dir)) {
      $check[] = $dir;
    }
  }
  if (!empty($check)) {
    $warnings[] = '<p>'.TEXT_FOLDER_WARNING.'</p><ul><li>'.implode('</li><li>',$check).'</li></ul>';
  }
}

/* //for further use
  // non writeable dirs
  $check = array();
  foreach($nonWriteableDirs as $dir) {
    if (is_dir($dir) && is_writable($dir)) {
      $check[] = $dir;
    }
  }
  if (!empty($check)) {
    $warnings[] = '<p>'.TEXT_FOLDER_WARNING_IS_WRITEABLE.'</p><ul><li>'.implode('</li><li>',$check).'</li></ul>';
  }
*/ //for further use

/*******************************************************************************
 ** check for configured payment and shipping modules
 ******************************************************************************/
$query = xtc_db_query('-- security_check payment
                      select configuration_key, configuration_value
                      from '.TABLE_CONFIGURATION.'
                      where configuration_key in (\'MODULE_PAYMENT_INSTALLED\', \'MODULE_SHIPPING_INSTALLED\')');
while ($check = xtc_db_fetch_array($query)) {
  if ($check['configuration_value'] == '') {
    switch($check['configuration_key']) {
    case 'MODULE_PAYMENT_INSTALLED' :
      $warnings[] = '<p>'.sprintf(TEXT_PAYMENT_ERROR,xtc_href_link(FILENAME_MODULES, 'set=payment')).'</p>';
      break;
    case 'MODULE_SHIPPING_INSTALLED' :
      $warnings[] = '<p>'.sprintf(TEXT_SHIPPING_ERROR,xtc_href_link(FILENAME_MODULES, 'set=shipping')).'</p>';
      break;
    }
  }
}

/*******************************************************************************
 ** Email adress check:
 ******************************************************************************/
require_once(DIR_FS_INC.'parse_multi_language_value.inc.php');
$lang_check = xtc_get_languages();

$check = array();
$emails = array('STORE_OWNER_EMAIL_ADDRESS',
                'EMAIL_BILLING_ADDRESS',
                'EMAIL_BILLING_REPLY_ADDRESS',
                'CONTACT_US_EMAIL_ADDRESS',
                'EMAIL_SUPPORT_ADDRESS'
);
foreach($emails as $name) {
  $email = constant($name);
  for ($i=0, $n=count($lang_check); $i<$n; $i++) {
    $email = parse_multi_language_value($email, $lang_check[$i]['code']);
    if (empty($email) or !xtc_validate_email($email)){
      include_once(DIR_FS_LANGUAGES .$_SESSION['language'] . '/admin/configuration.php');
      $checks[] = sprintf(ERROR_EMAIL_CHECK_INFO,constant($name.'_TITLE'), $email);
    }
  }
}
if (!empty($checks)) {
  $warnings[] = ERROR_EMAIL_CHECK.'<ul><li>'.implode('</li><li>', $checks).'</li></ul>';
}

/** ----------------------------------------------------------------------------
 ** Check for enabled FILE options on MySQL database - possible injection
 ** ------------------------------------------------------------------------- */
/* //for further use
$sql = '-- admin/includes/modules/security_check FILE perms
  show grants';
$stmt = xtc_db_query($sql);
while ($row = xtc_db_fetch_array($stmt)) {
  $key = key($row);
  if (strpos($row[$key], 'ALL PRIVILEGES') !== false or
      strpos($row[$key], 'FILE') !== false and
      strpos($row[$key], 'FILE') < strpos($row[$key], ' TO ')) {
    $warnings[] = WARNING_DB_FILE_PRIVILEGES;
    break;
  }
  // we are only interested in the user privileges - not for the DB
  break;
}
*/

/*******************************************************************************
 ** umlaut domain
 ******************************************************************************/
if (filter_var(HTTP_SERVER, FILTER_VALIDATE_URL) === false
    || filter_var(HTTPS_SERVER, FILTER_VALIDATE_URL) === false
    )
{
  $warnings[] = WARNING_DOMAIN_INVALID;
}

/*******************************************************************************
 ** register_globals = off check:
 ******************************************************************************/
$registerGlobals = ini_get('register_globals');
// see notes for boolean values: http://php.net/manual/en/function.ini-get.php
if (($registerGlobals == '1') || (strtolower($registerGlobals) == 'on')) {
  $warnings[] = WARNING_REGISTER_GLOBALS;
}

/*******************************************************************************
 ** duplicate configuration check:
 ******************************************************************************/
if (isset($duplicate_configuration) 
    && count($duplicate_configuration) > 0 
    && isset($_POST['action']) 
    && $_POST['action'] == 'delete_duplicate_configuration'
    ) 
{
  xtc_db_query("DELETE FROM ".TABLE_CONFIGURATION."
                      USING configuration, configuration as duplicate
                  WHERE NOT configuration.configuration_id = duplicate.configuration_id
                        AND configuration.configuration_id > duplicate.configuration_id
                        AND configuration.configuration_key = duplicate.configuration_key");
  
  unset($duplicate_configuration);
}

if (isset($duplicate_configuration) && count($duplicate_configuration) > 0) {
  foreach ($duplicate_configuration as $key) {
    $warnings[] = TEXT_DUPLICATE_CONFIG_ERROR.$key.'<br/>';
  }
  $warnings[] = xtc_draw_form('configuration', basename($PHP_SELF)).xtc_draw_hidden_field('action', 'delete_duplicate_configuration').'<input class="button" type="submit" value="'.BUTTON_DELETE.'"/></form>';
} else {
  $check_unique = xtc_db_query("SHOW INDEX FROM ".TABLE_CONFIGURATION." WHERE key_name = 'idx_configuration_key'");
  if (xtc_db_num_rows($check_unique) < 1) {
    xtc_db_query("ALTER TABLE ".TABLE_CONFIGURATION." ADD UNIQUE idx_configuration_key (configuration_key)");
  }
}

/*******************************************************************************
 ** newsfeed check:
 ******************************************************************************/
if (isset($_POST['action']) 
    && $_POST['action'] == 'delete_newsfeed'
    ) 
{
  $time = time();
  xtc_db_query("UPDATE ".TABLE_CONFIGURATION." SET configuration_value = '".$time."' WHERE configuration_key = 'NEWSFEED_LAST_UPDATE'");
  xtc_db_query("UPDATE ".TABLE_CONFIGURATION." SET configuration_value = '".$time."' WHERE configuration_key = 'NEWSFEED_LAST_UPDATE_TRY'");

} elseif (defined('NEWSFEED_LAST_UPDATE_TRY')
          && abs((int)NEWSFEED_LAST_UPDATE_TRY - (int)NEWSFEED_LAST_UPDATE) >= 3600
          && time() - (int)NEWSFEED_LAST_UPDATE > 86400
          )
{
  $warnings[] = RSS_FEED_NOT_REACHABLE;
  $warnings[] = xtc_draw_form('configuration', basename($PHP_SELF)).xtc_draw_hidden_field('action', 'delete_newsfeed').'<input class="button" type="submit" value="OK"/></form>';
}

/*******************************************************************************
 ** requirements check:
 ******************************************************************************/
require_once(DIR_WS_MODULES.'check_requirements.php');
foreach ($requirement_array as $k => $requirement) {
  if ($requirement['status'] !== true
      && $requirement['status'] !== null
      )
  {
    $warnings[] = sprintf(WARNING_REQUIREMENTS, $requirement['name'], $requirement['version'], $requirement['version_min'], $requirement['version_max']);
  }
}

/*******************************************************************************
 ** requirements modules configure:
 ******************************************************************************/
// a CleverReach connection made before the app of modified, the merchant has to connect again
if (defined('MODULE_CLEVERREACH_STATUS') && MODULE_CLEVERREACH_STATUS == 'true') {
  require_once(DIR_FS_EXTERNAL.'CleverReach/classes/cleverreach_connection.php');
  $cleverreach_connection = new cleverreach_connection();
  // a connection over the app goes first, client ID and secret may be left from before
  if ($cleverreach_connection->status() == 'legacy') {
    $cleverreach_page = BOX_HEADING_PARTNER_MODULES.' &gt; '.BOX_CLEVERREACH;
    $cleverreach_access = get_admin_access($_SESSION['customer_id']);
    if (isset($cleverreach_access['cleverreach']) && $cleverreach_access['cleverreach'] == '1') {
      $cleverreach_page = '<a href="'.xtc_href_link(FILENAME_CLEVERREACH).'">'.$cleverreach_page.'</a>';
    }
    $warnings[] = sprintf(WARNING_CLEVERREACH_LEGACY, $cleverreach_page);
  }
}

/*******************************************************************************
 ** shipcloud events check:
 ******************************************************************************/
if (defined('MODULE_SHIPCLOUD_STATUS') && MODULE_SHIPCLOUD_STATUS == 'True') {
  // the notice names orders and its OK counts for the whole shop
  $shipcloud_access = get_admin_access($_SESSION['customer_id']);
  if (isset($shipcloud_access['orders']) && $shipcloud_access['orders'] == '1') {
    // the last attempt of an event: the next one and a count change it
    $shipcloud_attempt = "MD5(CONCAT_WS('-', se.tracking_id, se.event_type, se.event_count, se.attempts, se.date_added))";

    if (isset($_POST['action'])
        && $_POST['action'] == 'delete_shipcloud_events'
        && isset($_POST['shown'])
        && is_array($_POST['shown'])
        )
    {
      // only the failed attempts the notice showed
      xtc_db_query("UPDATE ".TABLE_SHIPCLOUD_EVENTS." se
                       SET se.attempts = 0
                     WHERE se.attempts > 0
                       AND ".$shipcloud_attempt." IN ('".implode("', '", array_map('xtc_db_input', array_filter($_POST['shown'], 'is_string')))."')");
    }

    // a single attempt may still be running; without its tracking entry an event is no longer delivered in vain
    $shipcloud_orders = array();
    $shipcloud_shown = '';
    $shipcloud_query = xtc_db_query("SELECT se.orders_id,
                                            ".$shipcloud_attempt." AS attempt,
                                            (se.pending_from IS NULL
                                             OR se.date_added < NOW() - INTERVAL 10 MINUTE) AS failed
                                       FROM ".TABLE_SHIPCLOUD_EVENTS." se
                                       JOIN ".TABLE_ORDERS_TRACKING." ortr
                                            ON ortr.tracking_id = se.tracking_id
                                      WHERE se.attempts > 0
                                        AND (se.attempts > 1
                                             OR se.date_added < NOW() - INTERVAL 10 MINUTE)
                                   ORDER BY se.orders_id DESC");
    while ($shipcloud = xtc_db_fetch_array($shipcloud_query)) {
      $shipcloud_id = (int)$shipcloud['orders_id'];
      if (!isset($shipcloud_orders[$shipcloud_id])) {
        if (count($shipcloud_orders) == 10) {
          $shipcloud_orders[] = '&hellip;';
          break;
        }
        $shipcloud_orders[$shipcloud_id] = '<a href="'.xtc_href_link(FILENAME_ORDERS, 'oID='.$shipcloud_id.'&action=edit').'">'.$shipcloud_id.'</a>';
      }
      // the last attempt may still be running after one that failed, "OK" leaves it
      if ($shipcloud['failed'] == '1') {
        $shipcloud_shown .= xtc_draw_hidden_field('shown[]', $shipcloud['attempt']);
      }
    }
    if (count($shipcloud_orders) > 0) {
      $warnings[] = sprintf(WARNING_SHIPCLOUD_EVENTS, implode(', ', $shipcloud_orders));
      $warnings[] = xtc_draw_form('shipcloud_events', basename($PHP_SELF)).xtc_draw_hidden_field('action', 'delete_shipcloud_events').$shipcloud_shown.'<input class="button" type="submit" value="OK"/></form>';
    }
  }
}

require_once(DIR_FS_EXTERNAL.'paypal/classes/PayPalAdmin.php');
$paypal = new PayPalAdmin();

if ($paypal->check_webhooks() === true) {
  $warnings[] = TEXT_PAYPAL_ERROR_WEBHOOKS;
}

/*******************************************************************************
 ** output warnings:
 ******************************************************************************/
if (!empty($warnings)) {
?>
<div id="security_info" style="margin:0 5px 6px">
  <div style="float: left; width: 125px;"><?php echo xtc_image(DIR_WS_ICONS.'big_warning.png', ICON_WARNING, 106, 93); ?></div>
  <div style="float: left; width: 85%;"><?php echo implode('<br>', $warnings) ?></div>
  <div style="clear: both"></div>
</div>
<?php
}

/*******************************************************************************
 ** web server rules check, runs in the browser:
 ******************************************************************************/
require_once(DIR_WS_CLASSES.'webserver_rules.php');
$webserver_rules = new webserver_rules();

// admins without access to Server Info get the warning without the link
$webserver_rules_access = get_admin_access($_SESSION['customer_id']);
$webserver_rules_link = (isset($webserver_rules_access['server_info']) && $webserver_rules_access['server_info'] == '1') ? '<a href="'.xtc_href_link(FILENAME_SERVER_INFO).'">Server Info</a>' : 'Server Info';
?>
<div id="webserver_check_warning" style="display:none; margin:0 5px 6px">
  <div style="float: left; width: 125px;"><?php echo xtc_image(DIR_WS_ICONS.'big_warning.png', ICON_WARNING, 106, 93); ?></div>
  <div style="float: left; width: 85%;"><?php echo sprintf(WARNING_WEBSERVER_RULES, $webserver_rules_link); ?><ul id="webserver_check_files"></ul></div>
  <div style="clear: both"></div>
</div>
<script type="text/javascript" src="includes/javascript/webserver_check.js"></script>
<script type="text/javascript">
  webserver_check_cached(<?php echo json_encode($webserver_rules->check_files()); ?>, function (exposed) {
    if (exposed === null || exposed.length === 0) {
      return;
    }
    var list = document.getElementById('webserver_check_files');
    exposed.forEach(function (url) {
      var item = document.createElement('li');
      item.textContent = url;
      list.appendChild(item);
    });
    document.getElementById('webserver_check_warning').style.display = 'block';
  }, false);
</script>
