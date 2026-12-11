<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
  -----------------------------------------------------------------------------------------
   based on:
   (c) 2003 nextcommerce (content_preview.php,v 1.2 2003/08/25); www.nextcommerce.org
   (c) 2006 XT-Commerce

   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

require ('includes/application_top.php');

// inactive content only for the preview of an admin with access to the content manager
$content_preview = false;
if (isset($_GET['preview'])
    && isset($_SESSION['customer_id'])
    && $_SESSION['customers_status']['customers_status'] == '0'
    )
{
  require_once(DIR_FS_INC.'get_admin_access.inc.php');
  $admin_access = get_admin_access($_SESSION['customer_id']);
  $content_preview = (isset($admin_access['content_manager']) && $admin_access['content_manager'] == '1');
}

// the preview button names the version of the content group
$content_index = (($content_preview === true && isset($_GET['coIndex']) && is_numeric($_GET['coIndex'])) ? (int)$_GET['coIndex'] : '');

$content_data = $main->getContentData(((isset($_GET['coID'])) ? (int)$_GET['coID'] : 0), '', '', $content_preview, '', $content_index);

if (!isset($_GET['coID']) || $_GET['coID'] == '' || count($content_data) < 1) {
  die('Direct Access to this location is not allowed.');
}

$popup_smarty = new Smarty();
$popup_smarty->assign('language', $_SESSION['language']);
$popup_smarty->assign('tpl_path', DIR_WS_BASE.'templates/'.CURRENT_TEMPLATE.'/');
$popup_smarty->assign('html_params', ((TEMPLATE_HTML_ENGINE == 'xhtml') ? ' '.HTML_PARAMS : ' lang="'.$_SESSION['language_code'].'"'));
$popup_smarty->assign('doctype', ((TEMPLATE_HTML_ENGINE == 'xhtml') ? ' PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd"' : ''));
$popup_smarty->assign('charset', $_SESSION['language_charset']);
$popup_smarty->assign('link_close', 'javascript:window.close()');
$popup_smarty->assign('title', htmlspecialchars($content_data['content_heading'], ENT_QUOTES, strtoupper($_SESSION['language_charset'])));
if (DIR_WS_BASE == '') {
  $popup_smarty->assign('base', (($request_type == 'SSL') ? HTTPS_SERVER : HTTP_SERVER) . DIR_WS_CATALOG);
}

$popup_smarty->assign('content_heading', $content_data['content_heading']);
$popup_smarty->assign('content_text', $content_data['content_text']);

$popup_smarty->caching = 0;
$popup_smarty->display(CURRENT_TEMPLATE.'/module/popup_content.html');
