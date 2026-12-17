<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   based on:
   (c) 2003 nextcommerce (xtc_php_mail.inc.php,v 1.17 2003/08/24); www.nextcommerce.org
   (c) 2006 XT-Commerce (xtc_php_mail.inc.php)

   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once(DIR_FS_CATALOG.'includes/classes/class.logger.php');

// include the mail classes
function xtc_php_mail($from_email_address, $from_email_name,
                      $to_email_address, $to_name, $forwarding_to,
                      $reply_address, $reply_address_name,
                      $path_to_attachments, $path_to_more_attachments,
                      $email_subject, $message_body_html, $message_body_plain,
                      $send_priority = 5, $mail_priority = null, $prepared = false,
                      $mail_options = array()
                     )
{
  global $order, $main;

  // confidential: the mail carries a link or code that signs in, no archive copy and no SMTP transcript may keep it.
  // language: directory of the mail language, it replaces the language of the session and of a loaded order
  // recipient_required: the mail counts as sent only with its addressee, forwarding and archive copies alone do not count
  $confidential = (is_array($mail_options) && isset($mail_options['confidential']) && $mail_options['confidential'] === true);
  $recipient_required = ($confidential || (is_array($mail_options) && isset($mail_options['recipient_required']) && $mail_options['recipient_required'] === true));
  $mail_language = ((is_array($mail_options) && isset($mail_options['language']) && is_string($mail_options['language'])) ? $mail_options['language'] : '');

  // include needed function
  require_once(DIR_FS_INC.'xtc_not_null.inc.php');
  require_once(DIR_FS_INC.'parse_multi_language_value.inc.php');
  
  if (!class_exists('Smarty')) {
    require (DIR_FS_EXTERNAL.'smarty/smarty_2/Smarty.class.php');
  }
  $mailsmarty= new Smarty();
  $mailsmarty->caching = 0;
  $mailsmarty->compile_dir = DIR_FS_CATALOG.'templates_c';
  
  //set language parameters
  $lang_data = array(
    'directory' => (isset($_SESSION['language']) ? $_SESSION['language'] : ''),
    'language_charset' => (isset($_SESSION['language_charset']) ? $_SESSION['language_charset'] : ''),
    'code' => (isset($_SESSION['language_code']) ? $_SESSION['language_code'] : ''),
    'languages_id' => (isset($_SESSION['languages_id']) ? $_SESSION['languages_id'] : ''),
  );
  
  $where= '';
  if (empty($lang_data['directory']) 
      || empty($lang_data['language_charset']) 
      || empty($lang_data['code'])
      || empty($lang_data['languages_id'])
      )
  {
     $where = " WHERE code = '".DEFAULT_LANGUAGE."'";
  }
  
  if ($mail_language != '') {
    // read without the cache, its key drops the spaces inside a value, so "eng lish" would share the entry of "english"
    $where = '';
    $lang_query = xtc_db_query("SELECT *
                                  FROM ".TABLE_LANGUAGES."
                                 WHERE directory = '".xtc_db_input($mail_language)."'");
    // the collation may ignore case and trailing spaces, so "ENGLISH" can find "english" too; only the row with
    // exactly this directory counts
    $lang_data = false;
    while ($lang_row = xtc_db_fetch_array($lang_query)) {
      if ($lang_row['directory'] === $mail_language) {
        $lang_data = $lang_row;
        break;
      }
    }
    if (!is_array($lang_data)) {
      return false;
    }
  } elseif (isset($order) && is_object($order) && isset($order->info['language'])) {
    $where = " WHERE directory = '".$order->info['language']."'";
    $customers_status = $order->info['status'];
  }

  if ($where) {
    $lang_query = xtDBquery("SELECT * 
                               FROM ".TABLE_LANGUAGES." 
                                  ".$where);
    $lang_data = xtc_db_fetch_array($lang_query, true);
  }

  // the stored value may be an alias like "utf8", which the html functions and the mail header reject
  if (is_array($lang_data)) {
    $lang_data['language_charset'] = get_default_encoding(isset($lang_data['language_charset']) ? $lang_data['language_charset'] : '');
  }

  // includes main class
  if (!is_object($main)) {
    require_once(DIR_FS_CATALOG.'includes/classes/main.php');
    $main = new main($lang_data['languages_id']);
  }
  
  // set parameters, decoded in the charset of the mail as the session may use another one; a file path keeps its
  // decoding, the names on the disk do not follow the mail
  $from_email_address = parse_multi_language_value($from_email_address, $lang_data['code'], false, $lang_data['language_charset']);
  $from_email_name = parse_multi_language_value($from_email_name, $lang_data['code'], false, $lang_data['language_charset']);
  $to_email_address = parse_multi_language_value($to_email_address, $lang_data['code'], false, $lang_data['language_charset']);
  $to_name = parse_multi_language_value($to_name, $lang_data['code'], false, $lang_data['language_charset']);
  $forwarding_to = parse_multi_language_value($forwarding_to, $lang_data['code'], false, $lang_data['language_charset']);
  $reply_address = parse_multi_language_value($reply_address, $lang_data['code'], false, $lang_data['language_charset']);
  $reply_address_name = parse_multi_language_value($reply_address_name, $lang_data['code'], false, $lang_data['language_charset']);
  $path_to_attachments = parse_multi_language_value($path_to_attachments, $lang_data['code']);
  $email_subject = parse_multi_language_value($email_subject, $lang_data['code'], false, $lang_data['language_charset']);
      
  // load the signatures only, if the appropriate file(s) exists
  $html_signatur = '';
  $txt_signatur = '';
  // a preparation renders only the parts the mail uses: the configured format and the placeholders of its bodies; a
  // prepared mail renders none
  $render_txt = !is_array($prepared);
  $render_html = ($render_txt && ($prepared !== true || EMAIL_USE_HTML == 'true'));
  $render_signatur = ($prepared !== true || strpos($message_body_html, '[NOSIGNATUR]') === false);
  $render_widerruf_html = ($render_html && ($prepared !== true || strpos($message_body_html, '[WIDERRUF]') !== false));
  $render_widerruf_txt = ($render_txt && ($prepared !== true || strpos($message_body_plain, '[WIDERRUF]') !== false));
  if ($render_txt && EMAIL_SIGNATURE_ID != '') {
    $shop_content_data = $main->getContentData(EMAIL_SIGNATURE_ID, $lang_data['languages_id'], ((isset($customers_status)) ? $customers_status : DEFAULT_CUSTOMERS_STATUS_ID_GUEST));    
    $mailsmarty->assign('SIGNATURE_HTML', $shop_content_data['content_text']);
    $mailsmarty->assign('SIGNATURE_TXT', $shop_content_data['content_text']);
  }
  if ($render_html && $render_signatur && file_exists(DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/mail/'.$lang_data['directory'].'/signatur.html')) {
    $html_signatur = $mailsmarty->fetch(DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/mail/'.$lang_data['directory'].'/signatur.html'); 
  }
  if ($render_txt && $render_signatur && file_exists(DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/mail/'.$lang_data['directory'].'/signatur.txt')) {
    $txt_signatur = $mailsmarty->fetch(DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/mail/'.$lang_data['directory'].'/signatur.txt'); 
  }

  $html_widerruf = '';
  $txt_widerruf = '';
  if ($render_widerruf_html && file_exists(DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/mail/'.$lang_data['directory'].'/widerruf.html')) {
    $html_widerruf = $mailsmarty->fetch(DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/mail/'.$lang_data['directory'].'/widerruf.html'); 
  }
  if ($render_widerruf_txt && file_exists(DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/mail/'.$lang_data['directory'].'/widerruf.txt')) {
    $txt_widerruf = $mailsmarty->fetch(DIR_FS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/mail/'.$lang_data['directory'].'/widerruf.txt'); 
  }  

  //Platzhalter [WIDERRUF] durch Widerruf Text ersetzen
  if (strpos($message_body_html,'[WIDERRUF]') !== false) {
    $message_body_html = str_replace('[WIDERRUF]', $html_widerruf, $message_body_html);
  } elseif ($html_widerruf != '') {
    $html_widerruf = '<br />'.$html_widerruf;
  }
  if (strpos($message_body_plain,'[WIDERRUF]') !== false) {
    $message_body_plain = str_replace('[WIDERRUF]', $txt_widerruf, $message_body_plain);
  } elseif ($txt_widerruf != '') {
    $txt_widerruf = "\n".$txt_widerruf;  
  }

  //Platzhalter [NOSIGNATUR] falls keine Signatir notwendig (zB Newsletter)
  if (strpos($message_body_html,'[NOSIGNATUR]') !== false) {
    $message_body_html = str_replace('[NOSIGNATUR]', '', $message_body_html);
    $message_body_plain = str_replace('[NOSIGNATUR]', '', $message_body_plain);
    $html_signatur = '';
    $txt_signatur = '';
  }

  //Platzhalter [SIGNATUR] durch Signatur Text ersetzen
  if (strpos($message_body_html,'[SIGNATUR]') !== false) {
    $message_body_html = str_replace('[SIGNATUR]', $html_signatur, $message_body_html);
    $html_signatur = '';
  } elseif ($html_signatur != '') {
    $html_signatur = '<br />'.$html_signatur;
  }
  if (strpos($message_body_plain,'[SIGNATUR]') !== false) {
    $message_body_plain = str_replace('[SIGNATUR]', $txt_signatur, $message_body_plain);
    $txt_signatur = '';
  } elseif ($txt_signatur != '') {
    $txt_signatur = "\n".$txt_signatur;  
  }

  // decode html2txt
  $html_array = array('<br />', '<br/>', '<br>');
  $txt_array = array(" \n", " \n", " \n");
  $message_body_plain = str_replace($html_array, $txt_array, $message_body_plain.$txt_signatur);
  
  // remove html tags
  $message_body_plain = strip_tags($message_body_plain);
  $message_body_plain = html_entity_decode($message_body_plain, ENT_NOQUOTES, $lang_data['language_charset']);

  // true prepares the mail: it gives the finished bodies and sends nothing, no hook runs; the bodies of a prepared
  // mail are sent as they are, without rendering the signature and the withdrawal again
  if ($prepared === true) {
    return array('html' => $message_body_html.$html_signatur, 'plain' => $message_body_plain);
  }
  if (is_array($prepared)) {
    $message_body_html = $prepared['html'];
    $message_body_plain = $prepared['plain'];
    $html_signatur = '';
  }

  require_once (DIR_FS_EXTERNAL.'phpmailer/PHPMailer.php');
  require_once (DIR_FS_EXTERNAL.'phpmailer/Exception.php');

  $mail = new PHPMailer(false);
  $mail->Debugoutput = new LoggingManager(DIR_FS_LOG.'mod_mailer_%s_'.((defined('RUN_MODE_ADMIN')) ? 'admin_' : '').'%s.log', 'mailer', 'debug');
  $mail->UseSendmailOptions = ((defined('USE_SENDMAIL_OPTIONS') && USE_SENDMAIL_OPTIONS != 'true') ? false : true);
  $mail->CharSet = $lang_data['language_charset'];
  $mail->Priority = $mail_priority;
  $mail->WordWrap = (int)EMAIL_WORD_WRAP;
  
  if (EMAIL_TRANSPORT == 'smtp') {
    require_once (DIR_FS_EXTERNAL.'phpmailer/SMTP.php');
    
    $mail->IsSMTP();
    $mail->SMTPKeepAlive = true;
    $mail->SMTPAuth = (SMTP_AUTH == 'true') ? true : false;
    // 'none' is still stored in shops installed with the old option list
    $mail->AuthType = (defined('SMTP_AUTH_TYPE') && !in_array(SMTP_AUTH_TYPE, array('default', 'none'))) ? SMTP_AUTH_TYPE : '';
    $mail->SMTPSecure = (defined('SMTP_SECURE') && SMTP_SECURE != 'none') ? SMTP_SECURE : '';
    $mail->Port = SMTP_PORT;
    $mail->Username = SMTP_USERNAME;
    $mail->Password = SMTP_PASSWORD;
    $mail->Host = SMTP_MAIN_SERVER.';'.SMTP_BACKUP_SERVER;
    $mail->SMTPAutoTLS = (defined('SMTP_AUTO_TLS') && SMTP_AUTO_TLS == 'true') ? true : false;
    $mail->SMTPDebug = (defined('SMTP_DEBUG')) ? (int)SMTP_DEBUG : 0;

    // a remote server must show a valid certificate for its name, a server on this machine cannot be impersonated
    if (!defined('SMTP_VERIFY_CERTIFICATE') || SMTP_VERIFY_CERTIFICATE != 'false') {
      require_once (DIR_FS_EXTERNAL.'phpmailer/classes/loopback_smtp.php');
      $mail->setSMTPInstance(new loopback_smtp());
    } else {
      $mail->SMTPOptions = array(
        'ssl' => array(
          'verify_peer' => false,
          'verify_peer_name' => false,
          'allow_self_signed' => true
        )
      );
    }
  }

  if (EMAIL_TRANSPORT == 'sendmail') {
    $mail->isSendmail();
    $mail->Sendmail = SENDMAIL_PATH;
  }

  if (EMAIL_TRANSPORT == 'mail') {
    $mail->isMail();
  }

  //Subject
  // the subject is in the charset of the mail already, a conversion to UTF-8 fits a UTF-8 mail only
  $mail->Subject = (($lang_data['language_charset'] == 'UTF-8') ? encode_utf8($email_subject, $lang_data['language_charset']) : $email_subject);

  //Recipients
  $mail->setFrom($from_email_address, $from_email_name);
  // a mail that needs its addressee goes nowhere without it
  if (!$mail->addAddress($to_email_address, $to_name) && $recipient_required) {
    return false;
  }
  $mail->addReplyTo($reply_address, $reply_address_name);

  if ($forwarding_to != '') {
    // PHPMailer adds an international domain only in preSend() and keeps the first address of a mailbox, so a
    // forwarding to the addressee in another form would take its place
    $to_mailbox = array(strtolower(trim($to_email_address)), strtolower($mail->punyencodeAddress(trim($to_email_address))));
    $forwarding = explode(',', $forwarding_to);
    foreach ($forwarding as $forwarding_address) {
      if ($confidential && in_array(strtolower($mail->punyencodeAddress(trim($forwarding_address))), $to_mailbox)) {
        continue;
      }
      $mail->addBCC(trim($forwarding_address));
    }
  }
  if (defined('EMAIL_ARCHIVE_ADDRESS') && !$confidential) {
    $email_archive_address = parse_multi_language_value(trim(EMAIL_ARCHIVE_ADDRESS), $lang_data['code'], false, $lang_data['language_charset']);
    if (trim($email_archive_address) != '') {
      $mail->addBCC(trim($email_archive_address));
    }
  }

  //create attachments array for better handling
  // one entry per file and name: two links to the same file keep both names
  $attachments = array();
  foreach (attachments_array($path_to_attachments,$path_to_more_attachments) as $attachment) {
    $attachments[$attachment."\0".basename($attachment)] = array($attachment, basename($attachment));
  }
  
  $included_files = get_included_files();
  if (is_array($included_files)) {
    $conditions = ((defined('CONTENT_CONDITIONS')) ? CONTENT_CONDITIONS : '');
    if (defined('RUN_MODE_ADMIN') && GROUP_CHECK == 'true') {
      $conditions = " AND group_ids LIKE '%c_".((isset($customers_status)) ? $customers_status : DEFAULT_CUSTOMERS_STATUS_ID_GUEST)."_group%' ";
    }
    $email_query = xtDBquery("SELECT *
                                FROM ".TABLE_EMAIL_CONTENT."
                               WHERE languages_id = '".$lang_data['languages_id']."'
                                     ".$conditions."
                               ORDER BY sort_order, content_id");
    while ($email = xtc_db_fetch_array($email_query, true)) {
      foreach ($included_files as $files) {
        if (strpos($files, $email['email_id'].'.html') !== false) {
          // a stored path must not attach another file of the server
          require_once (DIR_FS_INC.'get_content_file_path.inc.php');
          if (($attachment = get_content_file_path($email['content_file'], 'content', 'file')) !== false) {
            // the mail shows the selected name, not the name of a link target
            $attachments[$attachment."\0".$email['content_file']] = array($attachment, $email['content_file']);
          }
        }
      }
    }
  }
  // add attachments
  foreach ($attachments as $attachment) {
    $mail->addAttachment($attachment[0], $attachment[1]);
  }

  //Content
  if (EMAIL_USE_HTML == 'true') {
    $mail->IsHTML(true);
    $mail->Body = $message_body_html.$html_signatur;
    $mail->AltBody = $message_body_plain;
  } else {
    $mail->IsHTML(false);
    $mail->Body = $message_body_plain;
  }
  $mail->Body = str_replace(chr(0), '', $mail->Body);
  $mail->AltBody = str_replace(chr(0), '', $mail->AltBody);
  $mail->setWordWrap();
  
  $sendmail = true;
  require_once(DIR_FS_INC.'auto_include.inc.php');
  foreach(auto_include(DIR_FS_CATALOG.'includes/extra/php_mail/','php') as $file) require ($file);
  
  if ($sendmail === true) {
    // the SMTP transcript logs each line of the message; set here, as the mail hooks set the level again
    if ($confidential) {
      $mail->SMTPDebug = 0;
    }

    // SMTP fails Send() for a rejected bcc address too, while the addressee still gets the
    // mail, so only the result for the addressee decides. A callback set by a hook still runs.
    $recipient_sent = false;
    $hook_action_function = $mail->action_function;
    $mail->action_function = function ($is_sent, $to, ...$more) use ($mail, $hook_action_function, &$recipient_sent) {
      foreach ($to as $address) {
        if ($is_sent && in_array($address[0], array_column($mail->getToAddresses(), 0))) {
          $recipient_sent = true;
        }
      }
      if (!empty($hook_action_function) && is_callable($hook_action_function)) {
        call_user_func($hook_action_function, $is_sent, $to, ...$more);
      }
    };

    // the callback holds the mailer, left in place it would keep the mailer and its SMTP
    // connection alive past this call
    try {
      if ($recipient_required) {
        // PHPMailer checks an address with an international domain only in preSend(), without the addressee the
        // forwarding addresses alone would get the mail
        $mail_sent = $mail->preSend();
        if ($mail_sent) {
          $to_addresses = array_map('strtolower', array_column($mail->getToAddresses(), 0));
          if (!in_array(strtolower(trim($to_email_address)), $to_addresses)
              && !in_array(strtolower($mail->punyencodeAddress(trim($to_email_address))), $to_addresses)
              )
          {
            return false;
          }
          $mail_sent = $mail->postSend();
        }
      } else {
        $mail_sent = $mail->Send();
      }
    } finally {
      $mail->action_function = $hook_action_function;
    }

    if (!$mail_sent) {
      trigger_error('Mailer Error - '.$mail->ErrorInfo, E_USER_WARNING);
      return $recipient_sent;
    }
  }
  return true;
}

function attachments_array($path_to_attachments,$path_to_more_attachments)
{
  $attachments = array();
  $attachments = check_attachments($attachments,$path_to_attachments);
  $attachments = check_attachments($attachments,$path_to_more_attachments);
  return $attachments;
}

function check_attachments($attachments, $path_to_attachments)
{
  if ($path_to_attachments != '') {
    $path_to_attachments = is_array($path_to_attachments) ? $path_to_attachments : explode(',',$path_to_attachments);
    $num = count($path_to_attachments);
    for($i=0; $i <$num; $i++) {
      $path_to_attachments[$i] = ((strpos($path_to_attachments[$i], DIR_FS_DOCUMENT_ROOT)===false) ? DIR_FS_DOCUMENT_ROOT:'') . trim($path_to_attachments[$i]);
      if (file_exists($path_to_attachments[$i])) {
        $attachments[] = $path_to_attachments[$i];
      }
    }
  }
  return $attachments;
}
