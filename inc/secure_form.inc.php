<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware - community made shopping
   http://www.modified-shop.org

   Copyright (c) 2009 - 2012 modified eCommerce Shopsoftware
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

// include needed function
require_once (DIR_FS_INC . 'xtc_create_password.inc.php');

function secure_form($case = '') {
  // the delete confirmation has its own token, so it leaves the token of the other forms alone
  if ($case == 'address_book_delete') {
    $data = array(
      'n' => xtc_RandomString(6),
      'k' => xtc_RandomString(32),
      'f' => time(),
      't' => time() + SESSION_LIFE_CUSTOMERS,
    );
    
    $_SESSION['SFDName'] = $data['n'];
    $_SESSION['SFDToken'] = base64_encode(json_encode($data));
    
    return xtc_draw_hidden_field($_SESSION['SFDName'], $_SESSION['SFDToken']);
  }
  
  // create CSRF Token
  if (!isset($_SESSION['SFName'])
      || !isset($_SESSION['SFToken'])
      )
  {
    if (!isset($_SESSION['SFUsed'])) {
      $_SESSION['SFUsed'] = 0;
    }
    
    $gap = 4;
    if (isset($_SESSION['customer_id']) || $_SESSION['SFUsed'] > 0) {
      $gap = 2;
    }
    
    switch ($case) {
      case 'newsletter':
      case 'password_double_opt':
      case 'customers_auth_email':
      case 'customers_auth_recovery':
        $gap = 2;
        break;
    }
    
    $data = array(
      'n' => xtc_RandomString(6),
      'k' => xtc_RandomString(32),
      'f' => time() + $gap,
      't' => time() + SESSION_LIFE_CUSTOMERS,
    );
    
    $_SESSION['SFName'] = $data['n'];
    $_SESSION['SFToken'] = base64_encode(json_encode($data));
    $_SESSION['SFUsed'] ++;
  }
  
  return xtc_draw_hidden_field($_SESSION['SFName'], $_SESSION['SFToken']);
}

function check_secure_form($params, $case = '') {
  $valid = true;
  
  $prefix = ($case == 'address_book_delete' ? 'SFD' : 'SF');
  
  if (!isset($_SESSION[$prefix.'Name'])) {
    $valid = false;
  }

  if (!isset($_SESSION[$prefix.'Token'])) {
    $valid = false;
  }

  if ($prefix == 'SF' && !isset($_SESSION['SFUsed'])) {
    $valid = false;
  }
  
  if ($valid === true
      && !isset($params[$_SESSION[$prefix.'Name']])
      )
  {
    $valid = false;
  }

  if ($valid === true
      && $params[$_SESSION[$prefix.'Name']] != $_SESSION[$prefix.'Token']
      )
  {
    $valid = false;
  }
  
  if ($valid === true
      && xtc_check_agent() == 1
      )
  {
    $valid = false;
  }
  
  if ($valid === true) {
    $data = json_decode(base64_decode($_SESSION[$prefix.'Token']), true);
    
    if ($data['f'] > time()) {
      $valid = false;
    }

    if ($data['t'] < time()) {
      $valid = false;
    }
  }
  
  if ($valid === true && $prefix == 'SF') {
    unset($_SESSION['SFUsed']);
  }
  
  unset($_SESSION[$prefix.'Name']);
  unset($_SESSION[$prefix.'Token']);

  return $valid;
}
?>