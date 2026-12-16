<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommerce www.oscommerce.com
   (c) 2003	 nextcommerce www.nextcommerce.org
   (c) 2005 xt:Commerce

   XTC-NEWSLETTER_RECIPIENTS RC1 - Contribution for XT-Commerce http://www.xt-commerce.com
   by Matthias Hinsche http://www.gamesempire.de

   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

define('NL_REG_MAIL_ADMIN', false);

// include needed function
require_once (DIR_FS_INC.'ip_clearing.inc.php');
require_once (DIR_FS_INC.'xtc_php_mail.inc.php');

// include needed classes
require_once (DIR_FS_CATALOG.'includes/classes/modified_captcha.php');


class newsletter {

  var $message;
  var $message_class;
  var $auto;
  var $remove;
  var $vlCode;
  var $mod_captcha;

  function __construct() {
    $this->auto = false;
    $this->remove = false;
    
    $captcha_class = CAPTCHA_MOD_CLASS;
    $this->mod_captcha = $captcha_class::getInstance();
  }


  function RemoveFromList($key, $mail) {
    if (!xtc_not_null($key) && $this->remove === false) {
      $this->message = TEXT_EMAIL_ACTIVE_ERROR;
      $this->message_class = 'error';
    } else {
      $where = '';
      if ($this->remove === false) {
        $where = " AND mail_key = '".xtc_db_input($key)."' ";
      }
      $check_mail_query = xtc_db_query("SELECT customers_email_address,
                                               customers_id,
                                               mail_key
                                          FROM ".TABLE_NEWSLETTER_RECIPIENTS."
                                         WHERE MD5(customers_email_address) = '".xtc_db_input($mail)."'
                                               ".$where);
      if (xtc_db_num_rows($check_mail_query) > 0) {
        $check_mail = xtc_db_fetch_array($check_mail_query);
        // the address stays subscribed while a newsletter service or the update failed
        if ($this->RemoveAddress($check_mail['customers_email_address'], $where) !== true) {
          $this->message = TEXT_EMAIL_DEL_ERROR;
          $this->message_class = 'error';
          return;
        }

        $this->message = TEXT_EMAIL_DEL;
        $this->message_class = 'info';
      } else {
        $this->message = TEXT_EMAIL_DEL_ERROR;
        $this->message_class = 'error';
      }
    }
  }


  // the history and the newsletter services get the unsubscription as well; false when a service or the update fails
  function RemoveAddress($mail, $where = '') {
    global $LoggingManager;

    // the address stays subscribed while a newsletter service still has it, a retry finds it
    if ($this->sendRequestMail($mail, 'unsubscribe', false) === false) {
      return false;
    }

    $sql_data_array = array (
      'mail_status' => '2',
      'mail_key' => '',
      'date_added' => '0000-00-00 00:00:00',
      'ip_date_added' => '',
      'date_confirmed' => '0000-00-00 00:00:00',
      'ip_date_confirmed' => '',
    );
    if (xtc_db_perform(TABLE_NEWSLETTER_RECIPIENTS, $sql_data_array, 'update', "customers_email_address = '".xtc_db_input($mail)."'".$where) === false) {
      return false;
    }

    // the history follows the unsubscription, a failed entry does not undo it
    if ($this->addHistory($mail, 'unsubscribe') === false) {
      $LoggingManager->log('ERROR', 'Newsletter history entry failed');
    }
    return true;
  }


  function addHistory($mail, $action) {
    $sql_data_array = array(
      'customers_email_address' => $mail,
      'customers_action' => $action,
      'ip_address' => ((defined('RUN_MODE_ADMIN')) ? 'Admin' : ip_clearing($_SESSION['tracking']['ip'])),
      'date_added' => 'now()'
    );
    return (xtc_db_perform(TABLE_NEWSLETTER_RECIPIENTS_HISTORY, $sql_data_array) !== false);
  }


  // subscribed or unconfirmed addresses of an account, also one it used before a change of its address; false on a failed query
  // rows linked by id before the account was created are not its own; customers_date_added changes with a new primary address, the info date does not
  static function CustomerAddresses($customers_id) {
    $check_mail_query = xtc_db_query("SELECT nr.customers_email_address
                                        FROM ".TABLE_NEWSLETTER_RECIPIENTS." nr
                                        JOIN ".TABLE_CUSTOMERS." c
                                             ON c.customers_id = '".(int)$customers_id."'
                                   LEFT JOIN ".TABLE_CUSTOMERS_INFO." ci
                                             ON ci.customers_info_id = c.customers_id
                                       WHERE (nr.customers_email_address = c.customers_email_address
                                              OR (nr.customers_id = c.customers_id
                                                  AND (ci.customers_info_date_account_created IS NULL
                                                       OR nr.date_added >= ci.customers_info_date_account_created)))
                                         AND nr.mail_status != '2'");
    if ($check_mail_query === false) {
      return false;
    }
    $addresses = array();
    while ($check_mail = xtc_db_fetch_array($check_mail_query)) {
      $addresses[] = $check_mail['customers_email_address'];
    }
    return $addresses;
  }


  // for the deletion of an account on request; false when a statement or a newsletter service failed, the account is then kept
  function RemoveCustomer($customers_id) {
    global $LoggingManager;

    $addresses = newsletter::CustomerAddresses($customers_id);
    if (!is_array($addresses)) {
      // the SQL error itself is a warning, which the default log level drops
      $LoggingManager->log('ERROR', 'Newsletter unsubscribe failed', array('customers_id' => (int)$customers_id));
      return false;
    }
    foreach ($addresses as $mail) {
      try {
        if ($this->RemoveAddress($mail) !== true) {
          $LoggingManager->log('ERROR', 'Newsletter unsubscribe failed', array('customers_id' => (int)$customers_id));
          return false;
        }
      } catch (Throwable $e) {
        // error level, the default log level drops warnings; no exception object or message, they can hold the API credentials and the address
        $LoggingManager->log('ERROR', 'Newsletter unsubscribe failed', array('customers_id' => (int)$customers_id, 'type' => get_class($e), 'code' => $e->getCode(), 'file' => $e->getFile(), 'line' => $e->getLine()));
        return false;
      }
    }
    return true;
  }


  function ActivateAddress($key, $mail) {
    if (!xtc_not_null($key)) {
      $this->message = TEXT_EMAIL_ACTIVE_ERROR;
      $this->message_class = 'error';
    } else {
      $check_mail_query = xtc_db_query("SELECT mail_key,
                                               mail_status,
                                               customers_email_address
                                          FROM ".TABLE_NEWSLETTER_RECIPIENTS."
                                         WHERE MD5(customers_email_address) = '".xtc_db_input($mail)."'");
      if (xtc_db_num_rows($check_mail_query) > 0) {
        $check_mail = xtc_db_fetch_array($check_mail_query);
        if($check_mail['mail_status'] == '1') {
          $this->message = TEXT_EMAIL_EXIST_NEWSLETTER;
          $this->message_class = 'error';
        } elseif ($check_mail['mail_key'] != $_GET['key']) {
          $this->message = TEXT_EMAIL_ACTIVE_ERROR;
          $this->message_class = 'error';
        } else {
          $sql_data_array = array(
            'mail_status' => '1',
            'date_confirmed' => 'now()',
            'ip_date_confirmed' => ip_clearing($_SESSION['tracking']['ip'])
          );
          xtc_db_perform(TABLE_NEWSLETTER_RECIPIENTS, $sql_data_array, 'update', "customers_email_address = '".xtc_db_input($check_mail['customers_email_address'])."'");
          $this->sendRequestMail($check_mail['customers_email_address'], 'subscribe');
          $this->message = TEXT_EMAIL_ACTIVE;
          $this->message_class = 'info';          
        }
      } else {
        $this->message = TEXT_EMAIL_NOT_EXIST;
        $this->message_class = 'error';
      }
    }
  }


  function AddUserAuto($mail) {
    $this->auto = true;
    $this->AddUser('inp', '', $mail);
  }


  function AddUser($check, $postCode, $mail) {
    require_once (DIR_FS_INC.'xtc_validate_email.inc.php');

    if ($check != 'inp' && $check != 'del') {
      $this->message = ERROR_MAIL;
      $this->message_class = 'error';
    } elseif (xtc_validate_email($mail) == false) {
      $this->message = ENTRY_EMAIL_ADDRESS_CHECK_ERROR;
      $this->message_class = 'error';
    } else {
      $this->generateCode();
      if ($this->mod_captcha->validate($postCode) === true || $this->auto === true) {

        if ($check == 'inp') {
          $check_mail_query = xtc_db_query("SELECT customers_email_address,
                                                   mail_status 
                                              FROM ".TABLE_NEWSLETTER_RECIPIENTS."
                                             WHERE customers_email_address = '".xtc_db_input($mail)."'");
          if (xtc_db_num_rows($check_mail_query) > 0) {

            $check_mail = xtc_db_fetch_array($check_mail_query);

            if ($check_mail['mail_status'] != '1') {

              $this->message = TEXT_EMAIL_INPUT;
              $this->message_class = 'info';

              if (SEND_EMAILS_DOUBLE_OPT_IN == 'true' && SEND_EMAILS == 'true') {
                $sql_data_array = array(
                  'mail_key' => $this->vlCode,
                  'mail_status' => '0',
                  'date_added' => 'now()',
                  'ip_date_added' => ip_clearing($_SESSION['tracking']['ip'])
                );
                xtc_db_perform(TABLE_NEWSLETTER_RECIPIENTS, $sql_data_array, 'update', "customers_email_address = '".xtc_db_input($mail)."'");
                $this->sendRequestMail($mail);
              } else {
                $sql_data_array = array(
                  'mail_status' => '1',
                  'mail_key' => $this->vlCode,
                  'date_added' => 'now()',
                  'ip_date_added' => ip_clearing($_SESSION['tracking']['ip']),
                  'date_confirmed' => 'now()',
                  'ip_date_confirmed' => ip_clearing($_SESSION['tracking']['ip'])
                );
                xtc_db_perform(TABLE_NEWSLETTER_RECIPIENTS, $sql_data_array, 'update', "customers_email_address = '".xtc_db_input($mail)."'");
                $this->sendRequestMail($mail, 'subscribe');
                $this->message = TEXT_EMAIL_ACTIVE;
                $this->message_class = 'info';
              }

            } else {
              $this->message = TEXT_EMAIL_EXIST_NEWSLETTER;
              $this->message_class = 'error';
            }
          } else {
            $check_customer_mail_query = xtc_db_query("SELECT customers_id,
                                                              customers_status,
                                                              customers_firstname,
                                                              customers_lastname,
                                                              customers_email_address
                                                         FROM ".TABLE_CUSTOMERS."
                                                        WHERE customers_email_address = '".xtc_db_input($mail)."'");
            if (xtc_db_num_rows($check_customer_mail_query) > 0) {
              $check_customer = xtc_db_fetch_array($check_customer_mail_query);
              $customers_id = $check_customer['customers_id'];
              $customers_status = $check_customer['customers_status'];
              $customers_firstname = $check_customer['customers_firstname'];
              $customers_lastname = $check_customer['customers_lastname'];
            } else {
              $customers_id = '0';
              $customers_status = '1';
              $customers_firstname = TEXT_CUSTOMER_GUEST;
              $customers_lastname = '';
            }

            $sql_data_array = array(
              'customers_email_address' => $mail,
              'customers_id' => $customers_id,
              'customers_status' => $customers_status,
              'customers_firstname' => $customers_firstname,
              'customers_lastname' => $customers_lastname,
              'mail_status' => '0',
              'mail_key' => $this->vlCode,
              'date_added' => 'now()',
              'ip_date_added' => ip_clearing($_SESSION['tracking']['ip'])
            );
            xtc_db_perform(TABLE_NEWSLETTER_RECIPIENTS, $sql_data_array);

            $this->message = TEXT_EMAIL_INPUT;
            $this->message_class = 'info';

            if (SEND_EMAILS_DOUBLE_OPT_IN == 'true' && SEND_EMAILS == 'true') {
              $this->sendRequestMail($mail);
            } else {
              $sql_data_array = array(
                'mail_status' => '1',
                'date_confirmed' => 'now()',
                'ip_date_confirmed' => ip_clearing($_SESSION['tracking']['ip'])
              );
              xtc_db_perform(TABLE_NEWSLETTER_RECIPIENTS, $sql_data_array, 'update', "customers_email_address = '".xtc_db_input($mail)."'");
              $this->sendRequestMail($mail, 'subscribe');
              $this->message = TEXT_EMAIL_ACTIVE;
              $this->message_class = 'info';
            }
          }
        }

        if ($check == 'del') {
          $this->remove = true;
          $this->RemoveFromList('', md5($mail));
        }

      } else {
        $this->message = TEXT_WRONG_CODE;
        $this->message_class = 'error';
      }
    }
  }


  // $history false: the caller writes the entry once the action succeeded
  function sendRequestMail($mail, $action = 'opt_in', $history = true) {
    global $xtPrice, $LoggingManager;
    
    $sendmail = false;
    $hooks_done = true;
    $smarty = new Smarty();
    
    $function = 'xtc_href_link';
    if (function_exists('xtc_href_link_from_admin')) {
      $function = 'xtc_href_link_from_admin';
    }

    if ($history === true) {
      $this->addHistory($mail, $action);
    }
    
    switch ($action) {
      case 'opt_in':
        $sendmail = true;
        $link = $function(FILENAME_NEWSLETTER, 'action=activate&language='.$_SESSION['language_code'].'&email='.md5($mail).'&key='.$this->vlCode, 'NONSSL', false);
        $smarty->assign('EMAIL', xtc_db_input($mail));
        $smarty->assign('LINK', $link);
        
        // one failing service does not stop the others
        foreach(auto_include(DIR_FS_CATALOG.'includes/extra/newsletter/opt_in/','php') as $file) {
          try {
            require_once ($file);
          } catch (Throwable $e) {
            // error level, the default log level drops warnings; no exception object or message, they can hold the API credentials and the address
            $LoggingManager->log('ERROR', 'Newsletter opt-in failed', array('type' => get_class($e), 'code' => $e->getCode(), 'file' => $e->getFile(), 'line' => $e->getLine()));
            $hooks_done = false;
          }
        }
        break;
      
      case 'unsubscribe':
        // once per address, the admin deletes several accounts in one request
        foreach(auto_include(DIR_FS_CATALOG.'includes/extra/newsletter/unsubscribe/','php') as $file) {
          try {
            require ($file);
          } catch (Throwable $e) {
            $LoggingManager->log('ERROR', 'Newsletter unsubscribe failed', array('type' => get_class($e), 'code' => $e->getCode(), 'file' => $e->getFile(), 'line' => $e->getLine()));
            $hooks_done = false;
          }
        }
        break;
        
      case 'subscribe':
        if (ACTIVATE_GIFT_SYSTEM == 'true' 
            && ((defined('MODULE_ORDER_TOTAL_GV_STATUS') && MODULE_ORDER_TOTAL_GV_STATUS == 'true') 
                || (defined('MODULE_ORDER_TOTAL_COUPON_STATUS') && MODULE_ORDER_TOTAL_COUPON_STATUS == 'true')
                )
            )
        {
          if (defined('MODULE_NEWSLETTER_VOUCHER_AMOUNT')
              && MODULE_NEWSLETTER_VOUCHER_AMOUNT > '0'
              && $this->check_gv_coupon_sendt($mail) === false
              ) 
          {
            $sendmail = true;
            require_once (DIR_FS_INC.'create_coupon_code.inc.php');

            if (!isset($xtPrice) || !is_object($xtPrice)) {
              require_once (DIR_FS_CATALOG.'includes/classes/xtcPrice.php');
              $xtPrice = new xtcPrice($_SESSION['currency'], $_SESSION['customers_status']['customers_status_id']);
            }

            $coupon_code = create_coupon_code();
            $sql_data_array = array(
              'coupon_code' => $coupon_code,
              'coupon_type' => 'G',
              'coupon_amount' => MODULE_NEWSLETTER_VOUCHER_AMOUNT,
              'date_created' => 'now()'
            );
            xtc_db_perform(TABLE_COUPONS, $sql_data_array);

            $insert_id = xtc_db_insert_id();
            $sql_data_array = array(
              'coupon_id' => $insert_id,
              'customer_id_sent' => '0',
              'sent_firstname' => 'Newsletter',
              'emailed_to' => $mail,
              'date_sent' => 'now()'
            );
            xtc_db_perform(TABLE_COUPON_EMAIL_TRACK, $sql_data_array);

            $smarty->assign('SEND_GIFT', 'true');
            $smarty->assign('GIFT_AMMOUNT', $xtPrice->xtcFormat(MODULE_NEWSLETTER_VOUCHER_AMOUNT, true));
            $smarty->assign('GIFT_CODE', $coupon_code);
            $smarty->assign('GIFT_LINK', $function(FILENAME_GV_REDEEM, 'gv_no='.$coupon_code, 'NONSSL', false));
          }
          
          if (defined('MODULE_NEWSLETTER_DISCOUNT_COUPON')
              && MODULE_NEWSLETTER_DISCOUNT_COUPON != ''
              && $this->check_gv_coupon_sendt($mail) === false
              ) 
          {
            $coupon_code = MODULE_NEWSLETTER_DISCOUNT_COUPON;
            $coupon_query = xtc_db_query("SELECT * 
                                            FROM ".TABLE_COUPONS." 
                                           WHERE coupon_code = '".xtc_db_input($coupon_code)."'");
            if (xtc_db_num_rows($coupon_query) > 0) {
              $sendmail = true;
              $coupon = xtc_db_fetch_array($coupon_query);
              $coupon_id = $coupon['coupon_id'];
              $coupon_desc_query = xtc_db_query("SELECT * 
                                                   FROM ".TABLE_COUPONS_DESCRIPTION." 
                                                  WHERE coupon_id = '".$coupon_id."' 
                                                    AND language_id = '".(int)$_SESSION['languages_id']."'");
              $coupon_desc = xtc_db_fetch_array($coupon_desc_query);
        
              $sql_data_array = array(
                'coupon_id' => $coupon_id,
                'customer_id_sent' => '0',
                'sent_firstname' => 'Newsletter',
                'emailed_to' => $mail,
                'date_sent' => 'now()'
              );
              xtc_db_perform(TABLE_COUPON_EMAIL_TRACK, $sql_data_array);
        
              $smarty->assign('SEND_COUPON', 'true');
              $smarty->assign('COUPON_DESC', $coupon_desc['coupon_description']);
              // the plain text mail decodes the entities again
              $smarty->assign('COUPON_CODE', encode_htmlspecialchars($coupon['coupon_code'], ENT_NOQUOTES));
            }
          }
        }
        
        // the voucher is already booked, its mail goes out even when a newsletter service fails
        foreach(auto_include(DIR_FS_CATALOG.'includes/extra/newsletter/subscribe/','php') as $file) {
          try {
            require_once ($file);
          } catch (Throwable $e) {
            $LoggingManager->log('ERROR', 'Newsletter subscribe failed', array('type' => get_class($e), 'code' => $e->getCode(), 'file' => $e->getFile(), 'line' => $e->getLine()));
            $hooks_done = false;
          }
        }
        break;
    }
    
    if ($sendmail === true) {
      $smarty->assign('language', $_SESSION['language']);
      $smarty->assign('tpl_path', HTTP_SERVER.DIR_WS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/');
      $smarty->assign('logo_path', HTTP_SERVER.DIR_WS_CATALOG.'templates/'.CURRENT_TEMPLATE.'/img/');
      
      $smarty->caching = 0;
      $html_mail = $smarty->fetch(CURRENT_TEMPLATE.'/mail/'.$_SESSION['language'].'/newsletter_mail.html');
      $txt_mail = $smarty->fetch(CURRENT_TEMPLATE.'/mail/'.$_SESSION['language'].'/newsletter_mail.txt');
      
      xtc_php_mail(EMAIL_SUPPORT_ADDRESS,
                   EMAIL_SUPPORT_NAME,
                   xtc_db_input($mail),
                   '',
                   '',
                   EMAIL_SUPPORT_REPLY_ADDRESS,
                   EMAIL_SUPPORT_REPLY_ADDRESS_NAME,
                   NL_REG_MAIL_ADMIN === true ? EMAIL_SUPPORT_ADDRESS : '',
                   NL_REG_MAIL_ADMIN === true ? EMAIL_SUPPORT_NAME : '',
                   TEXT_EMAIL_SUBJECT,
                   $html_mail,
                   $txt_mail,
                   2
                   );
    }

    return $hooks_done;
  }


  function generateCode() {
    require_once (DIR_FS_INC.'xtc_random_charcode.inc.php');
    $this->vlCode = xtc_random_charcode(32);
  }


  function RemoveLinkAdmin($key,$mail) {
    return HTTP_CATALOG_SERVER.DIR_WS_CATALOG.FILENAME_CATALOG_NEWSLETTER.'?action=remove&email='.md5($mail).'&key='.$key;
  }

  
  function check_gv_coupon_sendt($mail) {
    $check_query = xtc_db_query("SELECT *
                                   FROM ".TABLE_COUPON_EMAIL_TRACK."
                                  WHERE emailed_to = '".xtc_db_input($mail)."'
                                    AND sent_firstname = 'Newsletter'");
    if (xtc_db_num_rows($check_query) > 0) {
      return true;
    }
    return false;
  }

}
