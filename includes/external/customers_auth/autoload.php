<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // registers the loader once, however often the file is required
  if (!defined('CUSTOMERS_AUTH_AUTOLOAD')) {
    define('CUSTOMERS_AUTH_AUTOLOAD', true);

    spl_autoload_register(function ($class_path) {
      $class_path = ltrim((string)$class_path, '\\');

      // modules classes: CustomersAuth*, one file per class
      if (strpos($class_path, 'CustomersAuth') === 0) {
        if (preg_match('/^CustomersAuth[A-Za-z0-9]*$/D', $class_path)) {
          $file = __DIR__.'/classes/'.$class_path.'.php';
          if (is_file($file)) {
            require_once($file);
          }
        }
        return;
      }

      // lbuchs/WebAuthn library in includes/external/lbuchs/WebAuthn/, the namespace is the path like for the other libraries
      if (strpos($class_path, 'lbuchs\\WebAuthn\\') === 0) {
        $relative = substr($class_path, strlen('lbuchs\\WebAuthn\\'));
        if (preg_match('/^[A-Za-z0-9_]+(\\\\[A-Za-z0-9_]+)*$/D', $relative)) {
          $file = dirname(__DIR__).'/lbuchs/WebAuthn/'.str_replace('\\', '/', $relative).'.php';
          if (is_file($file)) {
            require_once($file);
          }
        }
      }
    });
  }
