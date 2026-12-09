<?PHP
/* --------------------------------------------------------------
   $Id: psapi_import.php

   XT-Commerce - community made shopping
   http://www.xt-commerce.com

   Copyright (c) 2003 XT-Commerce
   --------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommercecoding standards (a typical file) www.oscommerce.com

   Released under the GNU General Public License
   --------------------------------------------------------------*/
  //VERSION

$modulVersion = "1.0";
require('includes/application_top.php');
require_once(DIR_FS_INC.'admin_action_token.inc.php');
require('includes/haendlerbund/haendlerbund_importer.php');

if(isset($_GET['api_konfiguration']) && $_GET["api_konfiguration"] == 1) {
  // the check sends the posted key to the provider, so it needs the admin token, also with CSRF_TOKEN_SYSTEM off
  if (isset($_POST['admin_action_token']) && admin_action_token($_POST['admin_action_token'])) {
    $contentimporter = new haendlerbund_importer();
    echo $contentimporter->process(1);
  } else {
    echo "<br /><p align='center' style='color:red'>Die Pr&uuml;fung wurde nicht ausgef&uuml;hrt. <br />Bitte laden Sie die Seite neu und versuchen Sie es erneut.<input type='hidden' name='api_check_ok' id='api_check_ok' value='0' data-retry='1' /></p>";
  }
} else {
  require (DIR_WS_INCLUDES.'head.php');
?>

<link href="includes/haendlerbund/css/main.css" rel="stylesheet" type="text/css" />
<link href="https://fonts.googleapis.com/css?family=Cuprum" rel="stylesheet" type="text/css" />

<?php
// BOF - Tomcraft - 2014-08-13 - jquery-1.8.3.min.js already global available via "/admin/includes/head.php"
/*
<script src="includes/haendlerbund/jquery-1.4.4.js" type="text/javascript"></script>
*/
// EOF - Tomcraft - 2014-08-13 - jquery-1.8.3.min.js already global available via "/admin/includes/head.php"
?>
<script type="text/javascript" src="includes/haendlerbund/jquery.smartWizard.min.js"></script>
<?php
// custom.js posts the API check with the tokens of the admin session
$haendlerbund_token = 'admin_action_token='.admin_action_token();
if (defined('CSRF_TOKEN_SYSTEM') && CSRF_TOKEN_SYSTEM == 'true' && isset($_SESSION['CSRFName']) && isset($_SESSION['CSRFToken'])) {
  $haendlerbund_token .= '&'.rawurlencode((string)$_SESSION['CSRFName']).'='.rawurlencode((string)$_SESSION['CSRFToken']);
}
?>
<script type="text/javascript">var haendlerbund_token = <?php echo json_encode($haendlerbund_token); ?>;</script>
<script type="text/javascript" src="includes/haendlerbund/custom.js"></script>

</head>
<body marginwidth="0" marginheight="0" topmargin="0" bottommargin="0" leftmargin="0" rightmargin="0" bgcolor="#FFFFFF">
		<!-- header //-->
		<?php require(DIR_WS_INCLUDES . 'header.php'); ?>
		<!-- header_eof //-->
		<!-- body //-->
		<table border="0" width="100%" cellspacing="2" cellpadding="2">
			<tr>
				<td class="columnLeft2" width="<?php echo BOX_WIDTH; ?>" valign="top">
					<table border="0" width="<?php echo BOX_WIDTH; ?>" cellspacing="1" cellpadding="1" class="columnLeft">
						<!-- left_navigation //-->
						<?php require(DIR_WS_INCLUDES . 'column_left.php'); ?>
						<!-- left_navigation_eof //-->
					</table>
				</td>
				<!-- body_text //-->
				<td width="100%" valign="top">
					<table border="0" width="100%" cellspacing="0" cellpadding="0">
						<tr>
							<td>
								<table border="0" width="100%" cellspacing="0" cellpadding="0">
									<tr>
										<td width="290"><a href="https://hblegaltechgmbh.sjv.io/c/7281565/3890287/49049" target="_blank"><img src="includes/haendlerbund/images/haendlerbund_logo.png" hspace="0" vspace="0" style="padding:10px" /></a></td>
									</tr>
								</table>
							</td>
						</tr>
						<tr>
							<td><div style="background-color:#387CB0; height:5px;"></div></td>
						</tr>
						<tr>
							<td width="100%" valign="top">
								<br/>
								<?PHP
								$contentimporter = new haendlerbund_importer();
								echo $contentimporter->process(0);
								echo $contentimporter->getImportForm();
								?>
							</td>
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
<?php require(DIR_WS_INCLUDES . 'application_bottom.php');
}
?>
