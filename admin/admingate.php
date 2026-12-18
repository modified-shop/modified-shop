<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // users of the admin password prompt; the file name is the admin right "admingate"
  require('includes/application_top.php');

  require_once(DIR_FS_INC.'admin_gate_settings.inc.php');
  $admin_gate_lang = DIR_FS_LANGUAGES.basename($_SESSION['language']).'/modules/system/admin_gate.php';
  include_once(is_file($admin_gate_lang) ? $admin_gate_lang : DIR_FS_LANGUAGES.'english/modules/system/admin_gate.php');
  require_once(DIR_FS_ADMIN.'includes/modules/system/admin_gate.php');

  $admin_gate_module = new admin_gate();

  $action = ((isset($_GET['action']) && is_string($_GET['action'])) ? $_GET['action'] : '');
  // the hash of the name: the file name of a user from FTP may hold any character
  $uID = ((isset($_GET['uID']) && is_string($_GET['uID']) && preg_match('/^[a-f0-9]{40}$/', $_GET['uID'])) ? $_GET['uID'] : '');

  $admin_gate_modes = array('insert' => 'insert', 'save' => 'update', 'deleteconfirm' => 'delete');
  $admin_gate_post = false;
  if (isset($admin_gate_modes[$action])) {
    if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
      $admin_gate_post = $admin_gate_module->raw_post();
      $admin_gate_error = $admin_gate_module->save_user($admin_gate_post, $admin_gate_modes[$action], $uID);
      if ($admin_gate_error === '') {
        $messageStack->add_session(MODULE_ADMIN_GATE_TEXT_USERS_SAVED, 'success');
        if ($action == 'insert') {
          $uID = sha1(strtolower(trim($admin_gate_post['admin_gate_user'])));
        }
        xtc_redirect(xtc_href_link($admin_gate_module->page(), (($action != 'deleteconfirm') ? 'uID='.$uID : '')));
      }
      // no redirect: the box keeps the input, like the other forms of the admin
      $messageStack->add($admin_gate_error, 'error');
    }
    $admin_gate_back = array('insert' => 'new', 'save' => 'edit', 'deleteconfirm' => 'delete');
    $action = (($admin_gate_post !== false) ? $admin_gate_back[$action] : '');
  }

  $admin_gate = admin_gate_settings();
  $admin_gate_admins = $admin_gate_module->admins();

  // the given user, else the first one like the other lists of the admin
  $admin_gate_selected = false;
  foreach ($admin_gate['users'] as $name => $user) {
    if ($admin_gate_selected === false && ($uID === '' || $uID === sha1((string)$name)) && $action != 'new') {
      $admin_gate_selected = $user;
      $admin_gate_selected['name'] = (string)$name;
    }
  }
  if ($admin_gate_selected === false && $action != 'new') {
    $action = '';
  }
  // only the file name of a user from FTP may be invalid, such a user can only be deleted
  if ($action == 'edit' && !admin_gate_user_name($admin_gate_selected['name'])) {
    $action = '';
  }

  /**
   * @param int $id
   * @param array $admins
   * @return string
   */
  function admin_gate_account_label($id, $admins) {
    return (isset($admins[$id])
            ? 'ID '.(int)$id.': '.encode_htmlspecialchars($admins[$id], ENT_QUOTES)
            : sprintf(MODULE_ADMIN_GATE_TEXT_ACCOUNT_GONE, (int)$id)
            );
  }

  /**
   * @param array|null $bound customer ids, null for every account
   * @param array $admins
   * @param string $separator
   * @return string
   */
  function admin_gate_scope_text($bound, $admins, $separator) {
    if ($bound === null) {
      return MODULE_ADMIN_GATE_SCOPE_ALL;
    }
    $scope = array();
    foreach ($bound as $id) {
      $scope[] = admin_gate_account_label($id, $admins);
    }
    return ((count($scope) > 0) ? implode($separator, $scope) : MODULE_ADMIN_GATE_SCOPE_NONE);
  }

  /**
   * @param array|null $bound customer ids, null for every account
   * @param array $admins
   * @return string
   */
  function admin_gate_scope_fields($bound, $admins) {
    $ids = (($bound === null) ? array() : $bound);
    $html = '<label>'.xtc_draw_radio_field('admin_gate_scope', 'all', ($bound === null)).' '.MODULE_ADMIN_GATE_SCOPE_OPTION_ALL.'</label><br />'.
            '<label>'.xtc_draw_radio_field('admin_gate_scope', 'accounts', ($bound !== null)).' '.MODULE_ADMIN_GATE_SCOPE_OPTION_ACCOUNTS.'</label><br />';
    // an account that lost its admin status stays visible, so it can be taken away
    foreach (array_unique(array_merge(array_keys($admins), $ids)) as $id) {
      $html .= '<label>'.xtc_draw_checkbox_field('admin_gate_accounts[]', (int)$id, in_array((int)$id, $ids, true)).' '.admin_gate_account_label($id, $admins).'</label><br />';
    }
    return $html;
  }

  /**
   * @param array|false $post input of a failed save
   * @param array|null $bound stored customer ids, null for every account
   * @return array|null
   */
  function admin_gate_posted_scope($post, $bound) {
    if ($post === false) {
      return $bound;
    }
    return ((isset($post['admin_gate_scope']) && $post['admin_gate_scope'] === 'accounts')
            ? admin_gate_account_ids(isset($post['admin_gate_accounts']) ? $post['admin_gate_accounts'] : array())
            : null
            );
  }

  require (DIR_WS_INCLUDES.'head.php');
?>
  </head>
<body>
  <!-- header //-->
  <?php require(DIR_WS_INCLUDES . 'header.php'); ?>
  <!-- header_eof //-->
  <!-- body //-->
  <table class="tableBody">
    <tr>
      <?php //left_navigation
      if (USE_ADMIN_TOP_MENU == 'false') {
        echo '<td class="columnLeft2">'.PHP_EOL;
        echo '<!-- left_navigation //-->'.PHP_EOL;
        require_once(DIR_WS_INCLUDES . 'column_left.php');
        echo '<!-- left_navigation eof //-->'.PHP_EOL;
        echo '</td>'.PHP_EOL;
      }
      ?>
      <!-- body_text //-->
      <td class="boxCenter">
        <div class="pageHeadingImage"><?php echo xtc_image(DIR_WS_ICONS.'heading/icon_configuration.png'); ?></div>
        <div class="pageHeading"><?php echo MODULE_ADMIN_GATE_TEXT_TITLE; ?></div>
        <div class="main pdg2 flt-l"><?php echo MODULE_ADMIN_GATE_USERS_TITLE; ?></div>
        <?php
        if ($admin_gate['installed'] === false) {
          echo '<div class="clear main pdg2">'.sprintf(MODULE_ADMIN_GATE_TEXT_PAGE_NOT_INSTALLED, xtc_href_link(FILENAME_MODULE_EXPORT, 'set=system&module=admin_gate')).'</div>';
        } else {
          ?>
        <table class="tableCenter">
          <tr>
            <td class="boxCenterLeft">
              <table class="tableBoxCenter collapse">
                <tr class="dataTableHeadingRow">
                  <td class="dataTableHeadingContent"><?php echo MODULE_ADMIN_GATE_HEADING_USER; ?></td>
                  <td class="dataTableHeadingContent"><?php echo MODULE_ADMIN_GATE_HEADING_SCOPE; ?></td>
                  <td class="dataTableHeadingContent txta-r"><?php echo MODULE_ADMIN_GATE_HEADING_ACTION; ?>&nbsp;</td>
                </tr>
                <?php
                if (count($admin_gate['users']) == 0) {
                  echo '<tr class="dataTableRow"><td class="dataTableContent" colspan="3">'.MODULE_ADMIN_GATE_TEXT_PAGE_NO_USERS.'</td></tr>'."\n";
                }
                foreach ($admin_gate['users'] as $name => $user) {
                  $name = (string)$name;
                  $link = xtc_href_link($admin_gate_module->page(), 'uID='.sha1($name));
                  $selected = ($admin_gate_selected !== false && $admin_gate_selected['name'] === $name);
                  if ($selected) {
                    echo '<tr class="dataTableRowSelected" onmouseover="this.style.cursor=\'pointer\'" onclick="document.location.href=\''.(admin_gate_user_name($name) ? xtc_href_link($admin_gate_module->page(), 'uID='.sha1($name).'&action=edit') : $link).'\'">'."\n";
                  } else {
                    echo '<tr class="dataTableRow" onmouseover="this.className=\'dataTableRowOver\';this.style.cursor=\'pointer\'" onmouseout="this.className=\'dataTableRow\'" onclick="document.location.href=\''.$link.'\'">'."\n";
                  }
                  ?>
                  <td class="dataTableContent"<?php echo (($admin_gate_module->user_state($user) !== '') ? ' style="color:#a94442;"' : ''); ?>><b><?php echo $admin_gate_module->html($name); ?></b></td>
                  <td class="dataTableContent"><?php echo admin_gate_scope_text($user['accounts'], $admin_gate_admins, '<br />'); ?></td>
                  <td class="dataTableContent txta-r"><?php if ($selected) { echo xtc_image(DIR_WS_IMAGES . 'icon_arrow_right.gif', ICON_ARROW_RIGHT); } else { echo '<a href="' . $link . '">' . xtc_image(DIR_WS_IMAGES . 'icon_arrow_grey.gif', IMAGE_ICON_INFO) . '</a>'; } ?>&nbsp;</td>
                </tr>
                  <?php
                }
                ?>
              </table>
              <?php
              if ($action == '') {
                ?>
              <div class="pdg2 flt-r smallText"><?php echo '<a class="button" onclick="this.blur();" href="' . xtc_href_link($admin_gate_module->page(), 'action=new') . '">' . BUTTON_INSERT . '</a>'; ?></div>
                <?php
              }
              ?>
            </td>
            <?php
            $heading = array();
            $contents = array();
            $cancel = xtc_href_link($admin_gate_module->page(), (($admin_gate_selected !== false) ? 'uID='.sha1($admin_gate_selected['name']) : ''));
            switch ($action) {
              case 'new':
                $heading[] = array('text' => '<b>' . MODULE_ADMIN_GATE_TEXT_INFO_HEADING_NEW . '</b>');
                $contents = array('form' => xtc_draw_form('admin_gate', $admin_gate_module->page(), 'action=insert', 'post', 'autocomplete="off"') . $admin_gate_module->token_field($admin_gate));
                $contents[] = array('text' => '<br />' . MODULE_ADMIN_GATE_USER_TITLE . '<br />' . xtc_draw_input_field('admin_gate_user', ((isset($admin_gate_post['admin_gate_user']) && is_string($admin_gate_post['admin_gate_user'])) ? $admin_gate_post['admin_gate_user'] : ''), 'maxlength="32" autocomplete="off" autocapitalize="none" spellcheck="false" required', false, 'text', false) . '<br />' . MODULE_ADMIN_GATE_USER_DESC);
                $contents[] = array('text' => '<br />' . MODULE_ADMIN_GATE_NEW_TITLE . '<br />' . xtc_draw_password_field('admin_gate_new', '', false, 'maxlength="72" minlength="' . admin_gate::MIN_LENGTH . '" autocomplete="new-password" required') . '<br />' . sprintf(MODULE_ADMIN_GATE_NEW_DESC, admin_gate::MIN_LENGTH));
                $contents[] = array('text' => '<br />' . MODULE_ADMIN_GATE_REPEAT_TITLE . '<br />' . xtc_draw_password_field('admin_gate_repeat', '', false, 'maxlength="72" autocomplete="new-password" required'));
                $contents[] = array('text' => '<br />' . MODULE_ADMIN_GATE_SCOPE_TITLE . '<br />' . admin_gate_scope_fields(admin_gate_posted_scope($admin_gate_post, null), $admin_gate_admins) . '<br />' . MODULE_ADMIN_GATE_SCOPE_DESC);
                $contents[] = array('text' => '<br />' . $admin_gate_module->confirm_fields());
                $contents[] = array('align' => 'center', 'text' => '<input type="submit" class="button" onclick="this.blur();" value="' . BUTTON_INSERT . '"/> <a class="button" onclick="this.blur();" href="' . $cancel . '">' . BUTTON_CANCEL . '</a>');
                break;

              case 'edit':
                $heading[] = array('text' => '<b>' . MODULE_ADMIN_GATE_TEXT_INFO_HEADING_EDIT . '</b>');
                $contents = array('form' => xtc_draw_form('admin_gate', $admin_gate_module->page(), 'uID=' . sha1($admin_gate_selected['name']) . '&action=save', 'post', 'autocomplete="off"') . $admin_gate_module->token_field($admin_gate));
                $contents[] = array('text' => '<br /><b>' . $admin_gate_module->html($admin_gate_selected['name']) . '</b>');
                $contents[] = array('text' => '<br />' . MODULE_ADMIN_GATE_NEW_TITLE . '<br />' . xtc_draw_password_field('admin_gate_new', '', false, 'maxlength="72" minlength="' . admin_gate::MIN_LENGTH . '" autocomplete="new-password"') . '<br />' . sprintf(MODULE_ADMIN_GATE_NEW_DESC, admin_gate::MIN_LENGTH) . ' ' . MODULE_ADMIN_GATE_NEW_KEEP_DESC);
                $contents[] = array('text' => '<br />' . MODULE_ADMIN_GATE_REPEAT_TITLE . '<br />' . xtc_draw_password_field('admin_gate_repeat', '', false, 'maxlength="72" autocomplete="new-password"'));
                $contents[] = array('text' => '<br />' . MODULE_ADMIN_GATE_SCOPE_TITLE . '<br />' . admin_gate_scope_fields(admin_gate_posted_scope($admin_gate_post, $admin_gate_selected['accounts']), $admin_gate_admins) . '<br />' . MODULE_ADMIN_GATE_SCOPE_DESC);
                $contents[] = array('text' => '<br />' . $admin_gate_module->confirm_fields());
                $contents[] = array('align' => 'center', 'text' => '<input type="submit" class="button" onclick="this.blur();" value="' . BUTTON_UPDATE . '"/> <a class="button" onclick="this.blur();" href="' . $cancel . '">' . BUTTON_CANCEL . '</a>');
                break;

              case 'delete':
                $heading[] = array('text' => '<b>' . MODULE_ADMIN_GATE_TEXT_INFO_HEADING_DELETE . '</b>');
                $contents = array('form' => xtc_draw_form('admin_gate', $admin_gate_module->page(), 'uID=' . sha1($admin_gate_selected['name']) . '&action=deleteconfirm', 'post', 'autocomplete="off"') . $admin_gate_module->token_field($admin_gate));
                $contents[] = array('text' => MODULE_ADMIN_GATE_TEXT_INFO_DELETE_INTRO);
                $contents[] = array('text' => '<br /><b>' . $admin_gate_module->html($admin_gate_selected['name']) . '</b>');
                $contents[] = array('text' => '<br />' . $admin_gate_module->confirm_fields());
                $contents[] = array('align' => 'center', 'text' => '<input type="submit" class="button" onclick="this.blur();" value="' . BUTTON_DELETE . '"/> <a class="button" onclick="this.blur();" href="' . $cancel . '">' . BUTTON_CANCEL . '</a>');
                break;

              default:
                if ($admin_gate_selected !== false) {
                  $heading[] = array('text' => '<b>' . $admin_gate_module->html($admin_gate_selected['name']) . '</b>');
                  $contents[] = array('align' => 'center', 'text' => (admin_gate_user_name($admin_gate_selected['name']) ? '<a class="button" onclick="this.blur();" href="' . xtc_href_link($admin_gate_module->page(), 'uID=' . sha1($admin_gate_selected['name']) . '&action=edit') . '">' . BUTTON_EDIT . '</a> ' : '') . '<a class="button" onclick="this.blur();" href="' . xtc_href_link($admin_gate_module->page(), 'uID=' . sha1($admin_gate_selected['name']) . '&action=delete') . '">' . BUTTON_DELETE . '</a>');
                  $contents[] = array('text' => '<br />' . MODULE_ADMIN_GATE_HEADING_SCOPE . ':<br />' . admin_gate_scope_text($admin_gate_selected['accounts'], $admin_gate_admins, '<br />'));
                  $dates = (($admin_gate_selected['created'] !== '') ? '<br />' . MODULE_ADMIN_GATE_TEXT_CREATED . ' ' . xtc_datetime_short($admin_gate_selected['created']) : '') .
                           (($admin_gate_selected['changed'] !== '') ? '<br />' . MODULE_ADMIN_GATE_TEXT_CHANGED . ' ' . xtc_datetime_short($admin_gate_selected['changed']) : '');
                  if ($dates !== '') {
                    $contents[] = array('text' => $dates);
                  }
                  if ($admin_gate_module->user_state($admin_gate_selected) !== '') {
                    $contents[] = array('text' => '<br /><span style="color:#a94442;"><b>' . MODULE_ADMIN_GATE_HEADING_STATE . ':</b> ' . $admin_gate_module->user_state($admin_gate_selected) . '</span>');
                  }
                }
                break;
            }

            if ((xtc_not_null($heading)) && (xtc_not_null($contents))) {
              echo '            <td class="boxRight">' . "\n";
              $box = new box;
              echo $box->infoBox($heading, $contents);
              echo '            </td>' . "\n";
            }
            ?>
          </tr>
        </table>
          <?php
        }
        ?>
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
<?php require(DIR_WS_INCLUDES . 'application_bottom.php'); ?>
