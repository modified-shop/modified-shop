<?php
/* --------------------------------------------------------------
   $Id$

   XT-Commerce - community made shopping
   http://www.xt-commerce.com

   Copyright (c) 2003 XT-Commerce
   --------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommercecoding standards www.oscommerce.com

   Released under the GNU General Public License
   --------------------------------------------------------------*/

  require('includes/application_top.php');
  require_once(DIR_FS_INC.'admin_form_posted.inc.php');
  require_once(DIR_FS_INC.'customers_account_locked.inc.php');
  $memo_customer_id = (isset($_GET['cID']) ? (int)$_GET['cID'] : (isset($_GET['ID']) ? (int)$_GET['ID'] : 0));
  $memo_account_locked = customers_account_locked($memo_customer_id);
  include(DIR_FS_LANGUAGES . $_SESSION['language'] . '/admin/customers.php');

  if (isset($_GET['action'])) {
    switch ($_GET['action']) {

      case 'save':
        if ($memo_account_locked || !admin_form_posted() || !isset($_POST['memo_title'], $_POST['memo_text'])
            || !is_string($_POST['memo_title']) || !is_string($_POST['memo_text'])) {
          $messageStack->add((defined('ERROR_ADMIN_ACTION_TOKEN') ? ERROR_ADMIN_ACTION_TOKEN : 'The form has expired. Reload the page and try again.'), 'warning');
          break;
        }
        $memo_title = xtc_db_prepare_input($_POST['memo_title']);
        $memo_text = xtc_db_prepare_input($_POST['memo_text']);

        if ($memo_text != '' && $memo_title != '' ) {
          $sql_data_array = array(
            'customers_id' => $memo_customer_id,
            'memo_date' => date("Y-m-d"),
            'memo_title' =>$memo_title,
            'memo_text' => nl2br($memo_text),
            'poster_id' => (int)$_SESSION['customer_id']
          );
          xtc_db_perform(TABLE_CUSTOMERS_MEMO, $sql_data_array);
        }
        xtc_redirect(xtc_href_link('popup_memo.php', xtc_get_all_get_params(array('action'))));
        break;

      case 'edit':
        if (isset($_GET['special']) && $_GET['special'] == 'remove_memo') {
          if (!$memo_account_locked && admin_form_posted() && isset($_GET['mID'], $_GET['cID'])) {
            xtc_db_query("DELETE FROM ".TABLE_CUSTOMERS_MEMO." WHERE memo_id = '".(int)$_GET['mID']."' AND customers_id = '".(int)$_GET['cID']."'");
          } else {
            $messageStack->add_session((defined('ERROR_ADMIN_ACTION_TOKEN') ? ERROR_ADMIN_ACTION_TOKEN : 'The form has expired. Reload the page and try again.'), 'warning');
          }
        }
        xtc_redirect(xtc_href_link('popup_memo.php', xtc_get_all_get_params(array('action','special','mID'))));
        break;
    }
  }

  require (DIR_WS_INCLUDES.'head.php');
?>
</head>
<?php
  if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST)) {
    $messageStack->add((defined('ERROR_ADMIN_ACTION_TOKEN') ? ERROR_ADMIN_ACTION_TOKEN : 'The form has expired. Reload the page and try again.'), 'warning');
  }
?>

  <body>
<?php
  if (isset($messageStack) && is_object($messageStack) && $messageStack->size > 0) {
    echo '<div class="clear"></div>'.$messageStack->output();
  }
?>
<?php if ($memo_account_locked) { echo (defined('ERROR_CUSTOMERS_ADMIN_ACCOUNT') ? ERROR_CUSTOMERS_ADMIN_ACCOUNT : 'Accounts with admin status can only be changed by administrators with the right to manage admin rights.'); } else { ?>

    <div class="pageHeadingImage"><?php echo xtc_image(DIR_WS_ICONS.'heading/icon_customers.png'); ?></div>
    <div class="flt-l">
      <div class="pageHeading"><?php echo TITLE_MEMO; ?></div>
      <div class="main pdg2"><?php echo BOX_HEADING_CUSTOMERS; ?></div>
    </div>
    <?php echo xtc_draw_form('customers_memo', 'popup_memo.php', 'action=save&cID='.(int)$_GET['cID'], 'post'); ?>  
      <table class="tableConfig borderall">
        <tr>
        <?php
          require(DIR_WS_INCLUDES.'modules/customer_memo.php');
        ?>
        </tr>
      </table>
    </form>
  <?php } ?>
</body>
</html>