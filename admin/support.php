<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

require('includes/application_top.php');
require_once(DIR_FS_INC.'filter_external_html.inc.php');

// include needed functions
require_once(DIR_FS_INC.'xtc_php_mail.inc.php');
require_once(DIR_FS_INC.'check_version_update.inc.php');

// include needed classes
require_once(DIR_FS_CATALOG.DIR_WS_CLASSES.'modified_api.php');

/**
 * check_support_response()
 *
 * @param mixed $response answer of the support endpoint
 * @return array the answer with filtered texts, empty if the structure does not fit
 */
function check_support_response($response) {
  if (!is_array($response)
      || !isset($response['form'], $response['privacy'], $response['mail'], $response['stack'])
      || !is_array($response['form'])
      || !is_array($response['privacy'])
      || !is_array($response['mail'])
      || !is_array($response['stack'])
      || !isset($response['mail']['address'], $response['privacy']['name'])
      || !is_string($response['mail']['address'])
      || !is_string($response['privacy']['name'])
      || !preg_match('/^[A-Za-z0-9._%+-]+@modified-shop\.org$/D', $response['mail']['address'])
      || !preg_match('/^[A-Za-z0-9_]{1,40}$/D', $response['privacy']['name'])
      )
  {
    return array();
  }

  $support = array(
    'description' => filter_external_html(isset($response['description']) ? $response['description'] : ''),
    'warning' => filter_external_html(isset($response['warning']) ? $response['warning'] : ''),
    'stack' => array(
      'success' => filter_external_html(isset($response['stack']['success']) ? $response['stack']['success'] : ''),
      'error' => filter_external_html(isset($response['stack']['error']) ? $response['stack']['error'] : ''),
    ),
    'mail' => array('address' => $response['mail']['address']),
    'privacy' => array(
      'name' => $response['privacy']['name'],
      'text' => filter_external_html(isset($response['privacy']['text']) ? $response['privacy']['text'] : ''),
      'required' => !empty($response['privacy']['required']),
    ),
    'form' => array(),
  );

  foreach (array('name', 'subject') as $key) {
    $value = (isset($response['mail'][$key]) && is_string($response['mail'][$key])) ? $response['mail'][$key] : '';
    $support['mail'][$key] = preg_replace('/[\x00-\x1F\x7F]+/', ' ', strip_tags($value));
  }

  foreach ($response['form'] as $data) {
    if (!is_array($data)
        || !isset($data['name'], $data['field'])
        || !is_string($data['name'])
        || !is_string($data['field'])
        || !preg_match('/^[A-Za-z0-9_]{1,40}$/D', $data['name'])
        )
    {
      continue;
    }

    // the field is a format with the placeholders for name and value, nothing else
    $placeholders = str_replace('%%', '', $data['field']);
    if (preg_match('/%(?!s)/', $placeholders) || substr_count($placeholders, '%s') > 2) {
      continue;
    }

    $support['form'][] = array(
      'name' => $data['name'],
      'field' => $data['field'],
      'text' => filter_external_html(isset($data['text']) ? $data['text'] : ''),
      'required' => !empty($data['required']),
    );
  }

  return ((count($support['form']) > 0) ? $support : array());
}

modified_api::reset();
$response = check_support_response(modified_api::request('modified/support/'.$_SESSION['language_code']));

$error = false;
$error_field = array();

if (isset($_GET['module']) && $_GET['module'] != '') {
  $_POST['subject'] = 'Update '.strtoupper($_GET['module']);
}

if (isset($_GET['action'])) {
  switch ($_GET['action']) {
    case 'send':
      if (count($response) < 1) {
        break;
      }

      if (isset($response['form']) 
          && is_array($response['form'])
          )
      {
        foreach ($response['form'] as $data) {
          if ($data['required'] == true
              && (!isset($_POST[$data['name']])
                  || $_POST[$data['name']] == ''
                  )
              )
          {
            $error = true;
            $error_field[$data['name']] = true;
          }        
        }
      }
      
      if (isset($response['privacy'])
          && $response['privacy']['required'] == true
          && (!isset($_POST[$response['privacy']['name']])
              || $_POST[$response['privacy']['name']] != 'true'
              )
          )
      {
        $error = true;
        $error_field[$response['privacy']['name']] = true;
        
      }

      if ($error === false) {
        $system_informations = array(
          'PHP Version' => phpversion(),
          'Shop Domain' => HTTP_SERVER.DIR_WS_CATALOG,
          'Shop Version' => PROJECT_VERSION,
          'DB Version' => DB_VERSION,
        );
        $message_array = array_merge($_POST, $system_informations);
        
        if (isset($_SESSION['CSRFName']) && isset($message_array[$_SESSION['CSRFName']])) {
          unset($message_array[$_SESSION['CSRFName']]);
        }
        
        $message = '';
        foreach ($message_array as $k => $v) {
          $message .= $k . ': ' . xtc_db_prepare_input($v). "\n";
        }
        
        $content = check_version_update(false);
        foreach ($content['details'] as $heading => $modules) {
          foreach ($modules as $module => $data) {
            $message .= $data['title'] . ': ' . xtc_db_prepare_input($data['shop'].' / '.$data['version']). "\n";
          }
        }
        
        xtc_php_mail(EMAIL_SUPPORT_ADDRESS, 
                     EMAIL_SUPPORT_NAME, 
                     $response['mail']['address'], 
                     $response['mail']['name'], 
                     EMAIL_SUPPORT_FORWARDING_STRING, 
                     EMAIL_SUPPORT_REPLY_ADDRESS, 
                     EMAIL_SUPPORT_REPLY_ADDRESS_NAME, 
                     '', 
                     '', 
                     $response['mail']['subject'].STORE_NAME, 
                     nl2br(filter_external_text($message, $_SESSION['language_charset'])), 
                     $message);
        
        $messageStack->add_session($response['stack']['success'], 'success');
        xtc_redirect(xtc_href_link(basename($PHP_SELF)));
      } else {
        $messageStack->add($response['stack']['error'], 'warning');
      }
      break;
  }
}

require (DIR_WS_INCLUDES.'head.php');
?>
  <style type="text/css">
    .error {
      background:#F2DEDE !important;
    }
    .information_message {
      margin: 10px 0 0 0;
      color: #555;
      background-color: #fff3cd;
      border: 1px solid #efb600;
      padding:10px;
    }
    table.support_table {
      margin: 5px 0 10px 0;    
    }
    table.support_table tr td {
      vertical-align:top;    
    }
    table.support_table tr td:first-child {
      padding-top:15px;    
    }
    table.support_table textarea {
      -moz-box-sizing: border-box;
      -webkit-box-sizing: border-box;
      box-sizing: border-box;
      background-color: #fafafa;
      border-color: #c6c6c6 #dadada #eaeaea;
      -webkit-border-radius: 2px;
      -moz-border-radius: 2px;
      border-radius: 2px;
      border-style: solid;
      border-width: 1px;
      color: #000;
      padding: 6px 4px;
    }
    .privacy {
      margin: 0px 0px 10px 0;    
      padding:8px;
    }
    .privacy label {
      cursor:pointer;    
    }
    .privacy a {
      font-size:12px !important;
      color:#AF417E !important;    
    }
    table.privacy_table tr td {
      padding:0;
      vertical-align:top;    
    }
    table.privacy_table tr td:first-child {
      width:26px;    
    }
    table.privacy_table tr td:first-child input[type=checkbox] {
      margin: 1px 0px 0px -1px;    
    }
  </style>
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
          <div id="support">
            <div class="pageHeadingImage"><?php echo xtc_image(DIR_WS_ICONS.'heading/icon_news.png'); ?></div>
            <div class="pageHeading pdg2"><?php echo HEADING_TITLE; ?></div>
            <span class="main"><?php echo HEADING_SUBTITLE; ?></span>
            <div class="clear"></div>
            
            <div class="div_box brd-none pdg2">
              <?php
              if (!is_array($response) || count($response) < 1) {
                echo '<div class="description">'.TEXT_SUPPORT_ALTERNATIVE.'</div>';
              } else {
                ?>
                <div class="description"><?php echo $response['description']; ?></div>
                <div class="information_message"><?php echo $response['warning']; ?></div>
                <?php echo xtc_draw_form('mail', basename($PHP_SELF), xtc_get_all_get_params(array('action')).'action=send'); ?>
                  <table class="tableConfig borderall support_table">
                  <?php
                    foreach ($response['form'] as $data) {
                      ?>
                      <tr>
                        <td class="dataTableConfig col-left"><?php echo $data['text']; ?></td>
                        <td class="dataTableConfig col-single-right<?php echo ((isset($error_field[$data['name']])) ? ' error' : ''); ?>"><?php echo filter_external_html(sprintf($data['field'], $data['name'], filter_external_text(((isset($_POST[$data['name']]) && is_string($_POST[$data['name']])) ? $_POST[$data['name']] : ''), $_SESSION['language_charset'])), 'UTF-8', true); ?></td>
                      </tr>
                      <?php
                    }
                  ?>
                  </table>
                  
                  <div class="privacy<?php echo ((isset($error_field[$response['privacy']['name']])) ? ' error' : ''); ?>">
                    <table class="privacy_table">
                      <tr>
                        <td><?php echo '<input type="checkbox" name="'.$response['privacy']['name'].'" value="true" '.((isset($_POST[$response['privacy']['name']])) ? 'id="accept_privacy" checked="checked"' : 'id="accept_privacy"').'>'; ?></td>
                        <td><label for="accept_privacy"><?php echo $response['privacy']['text']; ?></label></td>
                      </tr>
                    </table>
                  </div>
                  
                  <div class="smallText mrg5 txta-r"><?php echo '<input type="submit" class="button" onclick="this.blur();" value="' . BUTTON_SEND_EMAIL . '"/>'; ?></div>
                </form>
                <?php
              }
              ?>
            </div>
            
          </div>
        </td>
        <!-- body_text_eof //-->
      </tr>
    </table>
    <!-- body_eof //-->
    <!-- footer //-->
    <?php require(DIR_WS_INCLUDES . 'footer.php'); ?>
    <!-- footer_eof //-->
  </body>
</html>
<?php require(DIR_WS_INCLUDES . 'application_bottom.php'); ?>