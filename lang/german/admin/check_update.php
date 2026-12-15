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

define('HEADING_TITLE', 'Software Aktualisierung');
define('HEADING_SUBTITLE', 'Update Check');

define('TEXT_HEADING_STATUS', 'Update Status');
define('TEXT_HEADING_INSTALLED', 'Installiert');
define('TEXT_HEADING_VERSION_INTEGRATED', 'Version integriert');
define('TEXT_HEADING_VERSION_AVAILABLE', 'Version verf&uuml;gbar');
define('TEXT_HEADING_ACTION', 'Aktion');

define('IMAGE_ICON_STATUS_OK','aktuell');
define('IMAGE_ICON_STATUS_UPDATE','update notwendig');
define('IMAGE_ICON_STATUS_INSTALLED','installiert');
define('IMAGE_ICON_STATUS_INACTIVE','inaktiv');
define('IMAGE_ICON_STATUS_NOT_INSTALLED','nicht installiert');

define('BUTTON_MODULE_DOWNLOAD','Modul Download');
define('BUTTON_OFFER','Update Angebot anfordern');
define('BUTTON_AUTOUPDATER','Autoupdater &ouml;ffnen');

define('TEXT_INFO_UPDATE_OK','<div class="success_message">Ihre Version ist aktuell, es ist kein Update erforderlich.</div>');
define('TEXT_INFO_UPDATE_NEEDED','<div class="error_message">Ihre Version ist nicht mehr aktuell, es ist ein Update erforderlich.</div>');

define('ERROR_CORRUPTED_FILE', 'Datei konnte nicht entpackt werden');
define('ERROR_UPDATE_NOT_POSSIBLE', 'Automatisches Update nicht m&ouml;glich');
define('ERROR_MOVE_INSTALLER', 'Der vorhandene Installer konnte nicht verschoben werden. Er ist unver&auml;ndert.');
define('ERROR_REPLACE_INSTALLER', 'Der neue Installer konnte nicht eingesetzt werden. Ein vorhandener Installer ist wieder an seinem Platz.');
define('ERROR_RESTORE_INSTALLER', 'Der neue Installer konnte nicht eingesetzt werden und der vorhandene Installer nicht zur&uuml;ckverschoben werden. Der vorhandene Installer liegt in %s. Verschieben Sie ihn zur&uuml;ck nach _installer und l&ouml;schen Sie danach den Ordner %s.');
define('ERROR_CREATE_UPDATE_STAGE', 'Der Ordner %s f&uuml;r das Update konnte nicht angelegt werden. Falls er aus einem fr&uuml;heren Lauf stammt, l&ouml;schen Sie ihn, sobald kein Update mehr l&auml;uft, und starten Sie das Update erneut.');
