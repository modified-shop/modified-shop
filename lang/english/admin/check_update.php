<?php
/* --------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   --------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommerce(customers.php,v 1.13 2002/06/15); www.oscommerce.com
   (c) 2003 nextcommerce (customers.php,v 1.8 2003/08/15); www.nextcommerce.org
   (c) 2006 xt:Commerce; www.xt-commerce.com

   Released under the GNU General Public License
   --------------------------------------------------------------*/

define('HEADING_TITLE', 'Software Update');
define('HEADING_SUBTITLE', 'Update Check');

define('TEXT_HEADING_STATUS', 'Update status');
define('TEXT_HEADING_INSTALLED', 'Installed');
define('TEXT_HEADING_VERSION_INTEGRATED', 'Version integrated');
define('TEXT_HEADING_VERSION_AVAILABLE', 'Version available');
define('TEXT_HEADING_ACTION', 'Action');

define('IMAGE_ICON_STATUS_OK','up to date');
define('IMAGE_ICON_STATUS_UPDATE','update necessary');
define('IMAGE_ICON_STATUS_INSTALLED','installed');
define('IMAGE_ICON_STATUS_INACTIVE','inactive');
define('IMAGE_ICON_STATUS_NOT_INSTALLED','not installed');

define('BUTTON_MODULE_DOWNLOAD','Module Download');
define('BUTTON_OFFER','Request update offer');
define('BUTTON_AUTOUPDATER','Autoupdater');

define('TEXT_INFO_UPDATE_OK','<div class="success_message">Your version is up to date, no update is required.</div>');
define('TEXT_INFO_UPDATE_NEEDED','<div class="error_message">Your version is no longer up to date, an update is required.</div>');

define('ERROR_CORRUPTED_FILE', 'Corrupted download file');
define('ERROR_UPDATE_NOT_POSSIBLE', 'Automatic update not possible');
define('ERROR_MOVE_INSTALLER', 'The existing installer could not be moved. It is unchanged.');
define('ERROR_REPLACE_INSTALLER', 'The new installer could not be put in place. An existing installer is back in its place.');
define('ERROR_RESTORE_INSTALLER', 'The new installer could not be put in place and the existing installer could not be moved back. The existing installer is in %s. Move it back to _installer and then delete the folder %s.');
define('ERROR_CREATE_UPDATE_STAGE', 'The folder %s for the update could not be created. If it is left over from an earlier run, delete it once no update is running and start the update again.');
