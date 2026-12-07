<?php
  /* --------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   --------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project (earlier name of osCommerce)
   (c) 2002-2003 osCommerce, www.oscommerce.com
   (c) 2003  nextcommerce, www.nextcommerce.org
   (c) 2006      xt:Commerce, www.xt-commerce.com

   Released under the GNU General Public License
   --------------------------------------------------------------*/
  defined( '_VALID_XTC' ) or die( 'Direct Access to this location is not allowed.' );
  
  define('NEW_ADMIN_STYLE',true);
  
  if (defined('ADMIN_HEADER_X_FRAME_OPTIONS') && ADMIN_HEADER_X_FRAME_OPTIONS == 'true') { 
   header('X-Frame-Options: SAMEORIGIN'); // only in an iframe of the same site 
  }	  
?>
<!DOCTYPE html>
<html <?php echo HTML_PARAMS; ?>>
<head>
  <meta http-equiv="Content-Type" content="text/html; charset=<?php echo $_SESSION['language_charset']; ?>">
  <title><?php echo TITLE; ?></title>
<script type="text/javascript">
<?php
  require_once(DIR_FS_INC.'admin_write_guard.inc.php');
  $admin_write_pages = admin_write_actions();
  $admin_write_servers = array();
  foreach (array('HTTP_SERVER', 'HTTPS_SERVER') as $server_name) {
    if (defined($server_name)) {
      $server = parse_url(constant($server_name));
      if (isset($server['host'])) {
        $admin_write_servers[] = strtolower($server['host']) . (isset($server['port']) ? ':'.$server['port'] : '');
      }
    }
  }
?>
var adminWriteServers = <?php echo json_encode($admin_write_servers); ?>;
var adminWriteActions = <?php echo json_encode($admin_write_pages); ?>;
var adminWriteToken = <?php echo json_encode(admin_action_token()); ?>;
function adminWritePage(link) {
  return link.pathname.substring(link.pathname.lastIndexOf('/') + 1);
}
function adminWriteAddToken(form, link) {
  if (Object.prototype.hasOwnProperty.call(adminWriteActions, adminWritePage(link)) &&
      typeof adminWriteToken === 'string') {
    var field = document.createElement('input');
    field.type = 'hidden';
    field.name = 'admin_write_token';
    field.value = adminWriteToken;
    form.appendChild(field);
  }
}
function adminWriteLink(link) {
  var page = adminWritePage(link);
  if (!Object.prototype.hasOwnProperty.call(adminWriteActions, page) ||
      (link.host !== window.location.host && adminWriteServers.indexOf(link.host) === -1) ||
      link.pathname.substring(0, link.pathname.lastIndexOf('/') + 1) !==
        window.location.pathname.substring(0, window.location.pathname.lastIndexOf('/') + 1)) {
    return false;
  }
  var values = new URLSearchParams(link.search);
  return adminWriteActions[page].indexOf(values.get('action')) !== -1 ||
    (page === 'categories.php' && values.get('function') === 'delete');
}
document.addEventListener('click', function (event) {
  if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey ||
      event.shiftKey || event.altKey) {
    return;
  }
  var link = event.target;
  while (link && link.tagName !== 'A') {
    link = link.parentNode;
  }
  if (link && adminWriteLink(link)) {
    event.preventDefault();
    postLink(link, event);
  }
});
function postLink(link, e) {
  if (e && e.stopPropagation) {
    e.stopPropagation();
  }
  var folder = window.location.pathname.substring(0, window.location.pathname.lastIndexOf('/') + 1);
  var form = document.createElement('form');
  form.method = 'post';
  form.action = window.location.protocol + '//' + window.location.host + folder
    + link.pathname.substring(link.pathname.lastIndexOf('/') + 1) + link.search;
  <?php if (defined('CSRF_TOKEN_SYSTEM') && CSRF_TOKEN_SYSTEM == 'true' && isset($_SESSION['CSRFName'], $_SESSION['CSRFToken'])) { ?>
  var input = document.createElement('input');
  input.type = 'hidden';
  input.name = <?php echo json_encode((string)$_SESSION['CSRFName']); ?>;
  input.value = <?php echo json_encode((string)$_SESSION['CSRFToken']); ?>;
  form.appendChild(input);
  <?php } ?>
  adminWriteAddToken(form, link);
  document.body.appendChild(form);
  form.submit();
  return false;
}
function confirmPostLink(message, title, link, e) {
  if (e && e.stopPropagation) {
    e.stopPropagation();
  }
  if (typeof jQuery !== 'undefined' && typeof jQuery.confirm === 'function') {
    jQuery.confirm({
      title: title || 'Information',
      content: message || ' ',
      confirmButton: js_button_ok,
      cancelButton: js_button_cancel,
      columnClass: 'jalert-width',
      animation: 'none',
      confirm: function () { postLink(link); }
    });
    return false;
  }
  return window.confirm(message) && postLink(link);
}
</script>

  <meta http-equiv="pragma" content="no-cache">
  <link rel="shortcut icon" href="<?php echo ((is_dir(DIR_FS_ADMIN.DIR_WS_IMAGES.'favicon/') && is_file(DIR_FS_ADMIN.DIR_WS_IMAGES.'favicon/favicon.ico')) ? DIR_WS_IMAGES.'favicon/favicon.ico?v='.filemtime(DIR_FS_ADMIN.DIR_WS_IMAGES.'favicon/favicon.ico') : DIR_WS_IMAGES.'favicon.ico?v='.filemtime(DIR_FS_ADMIN.DIR_WS_IMAGES.'favicon.ico')); ?>" />
  <link rel="stylesheet" type="text/css" href="includes/stylesheet.css?v=<?php echo filemtime(DIR_FS_ADMIN.'includes/stylesheet.css'); ?>">  
  <link rel="stylesheet" type="text/css" href="includes/searchbar_menu/searchbar_menu.css?v=<?php echo filemtime(DIR_FS_ADMIN.'includes/searchbar_menu/searchbar_menu.css'); ?>" />
  <link rel="stylesheet" type="text/css" href="includes/css/tooltip.css?v=<?php echo filemtime(DIR_FS_ADMIN.'includes/css/tooltip.css'); ?>">
  <link rel="stylesheet" type="text/css" href="includes/css/jquery-confirm.css?v=<?php echo filemtime(DIR_FS_ADMIN.'includes/css/jquery-confirm.css'); ?>" />
  <?php if (NEW_SELECT_CHECKBOX == 'true') { ?>
  <link rel="stylesheet" type="text/css" href="includes/css/sumoselect_mod.css?v=<?php echo filemtime(DIR_FS_ADMIN.'includes/css/sumoselect_mod.css'); ?>" />
  <link rel="stylesheet" type="text/css" href="includes/css/checks.css?v=<?php echo filemtime(DIR_FS_ADMIN.'includes/css/checks.css'); ?>" />
  <link rel="stylesheet" type="text/css" href="includes/css/fileinput.css?v=<?php echo filemtime(DIR_FS_ADMIN.'includes/css/fileinput.css'); ?>" />
  <?php } ?>
  <?php 
  if (USE_ADMIN_TOP_MENU != 'false') {
    echo '<link rel="stylesheet" type="text/css" href="includes/css/topmenu.css?v='.filemtime(DIR_FS_ADMIN.'includes/css/topmenu.css').'" />'. PHP_EOL;
  } else {
    echo '<link rel="stylesheet" type="text/css" href="includes/css/liststyle_left.css?v='.filemtime(DIR_FS_ADMIN.'includes/css/liststyle_left.css').'" />'. PHP_EOL;
  }
  if (USE_ADMIN_FIXED_TOP != 'true') {
    echo '<link rel="stylesheet" type="text/css" href="includes/css/fixed_top_none.css?v='.filemtime(DIR_FS_ADMIN.'includes/css/fixed_top_none.css').'" />'. PHP_EOL;
  }
  foreach(auto_include(DIR_FS_ADMIN.'includes/extra/css/','php') as $file) require ($file);
  ?>

  <!--[if lt IE 9]><script src="includes/javascript/html5.js"></script><![endif]-->
  
  <script type="text/javascript" src="includes/javascript/jquery-1.8.3.min.js"></script>  
  <?php if (NEW_SELECT_CHECKBOX == 'true') { ?>
  <script type="text/javascript" src="includes/javascript/jquery.sumoselect_mod.js"></script>
  <script type="text/javascript">
    $(document).ready(function () {
      $('.SlectBox').not('.noStyling').SumoSelect({ createElems: 'mod', placeholder: '-'});
      $('.disableInputField').val('');
      $('.fileInput').change(function() {
        var basename_val = $(this).val().split(/[\\/]/).pop();
        $('#finput_'+ $(this).attr('id')).val(basename_val);
      });
    });
   </script>
  <?php } ?>
  <script type="text/javascript" src="includes/javascript/jquery-confirm.js"></script>
  <script type="text/javascript">
  /* <![CDATA[ */
    var js_button_yes = '<?php echo YES;?>';
    var js_button_no = '<?php echo NO;?>';
    var js_button_cancel = '<?php echo BUTTON_CANCEL;?>';
    var js_button_ok = '<?php echo BUTTON_REVIEW_APPROVE;?>';
    var js_submit;
    
    function ButtonClicked(button) {
      js_submit = button ;
    } 
    
    function alert(message, title) {
      title = title || 'Information';
      $.alert({
        title: title,
        content: (message ? message : ' '),
        confirmButton: js_button_ok,
        columnClass: 'jalert-width',
        animation: 'none',
        confirm: function(){

        }
      });
    }  

    function confirmLink(message, title, link) {
      title = title || 'Information';
      $.confirm({
        title: title,
        content: (message ? message : ' '),
        confirmButton: js_button_ok,
        cancelButton: js_button_cancel,
        columnClass: 'jalert-width',
        animation: 'none',
        confirm: function () {
          if (typeof link !== 'undefined') {
            location.href = link;
          }
        }
      });
      return false;
    }  

    function confirmSubmit(message, title, form) { 
      title = title || 'Information'; 
      $.confirm({
        keyboardEnabled: true,
        title: title,
        content: (message ? message : ' '),
        confirmButton: js_button_yes,
        cancelButton: js_button_no,
        columnClass: 'jconfirm-width',
        animation: 'none',
        confirm: function () {
          if (typeof js_submit !== 'undefined') {
            var addElement = $("<input type='hidden'/>");
            addElement.attr("name", js_submit.name).val(js_submit.value).appendTo(form);
          }
          form.submit();
          if (typeof js_submit !== 'undefined') {
            addElement.remove();
          }
        },
        cancel: function () {
          var fimages = $("[name='products_image'],[name^='mo_pics_']");
          if (fimages) {
            fimages.prop( "disabled", false );
          }
        }
      });
      return false;
    } 
  /*]]>*/
  </script>
  <?php 
  foreach(auto_include(DIR_FS_ADMIN.'includes/extra/javascript/','php') as $file) require ($file);
  ?>