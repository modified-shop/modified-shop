<?php    
  // without an address SuperMailer is not set up, the shop treats it like a switched off module
  if (defined('MODULE_SUPERMAILER_STATUS') && MODULE_SUPERMAILER_STATUS == 'True' && trim(MODULE_SUPERMAILER_EMAIL_ADDRESS) != '') {
    require_once(DIR_FS_INC.'xtc_validate_email.inc.php');
    // the mail helper reports success for the archive copy alone, an address it cannot use would go unnoticed
    if (!xtc_validate_email(MODULE_SUPERMAILER_EMAIL_ADDRESS)) {
      throw new Exception('SuperMailer address invalid');
    }

    $txt_mail_arr = array(
      'EMail' => $mail,
      'RG' => MODULE_SUPERMAILER_GROUP,
    );
  
    $txt_mail = '';
    foreach(array_keys($txt_mail_arr) as $key){    
      $txt_mail .= $key . ': ' . $txt_mail_arr[$key] . "\n";
    }
    $txt_mail .= '[NOSIGNATUR]';
  
    $supermailer_sent = xtc_php_mail($mail,
                 '',
                 MODULE_SUPERMAILER_EMAIL_ADDRESS,
                 '',
                 '',
                 $mail,
                 '',
                 '',
                 '',
                 'UNSUBSCRIBE',
                 $txt_mail,
                 nl2br($txt_mail)
                 );
    // the request never reached SuperMailer, so the shop keeps the address subscribed as well
    if (!$supermailer_sent) {
      throw new Exception('SuperMailer unsubscribe mail failed');
    }
  }
?>