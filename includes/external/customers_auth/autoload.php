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

      // lbuchs/WebAuthn 2.2.0 (MIT) in includes/external/customers_auth/WebAuthn/: src/ and LICENSE of
      // https://codeload.github.com/lbuchs/WebAuthn/tar.gz/refs/tags/v2.2.0 (SHA-256 33eb82b72a1c22034a8e7bf0faf0b7c30eb125705e2ce1095121b0440329d38a),
      // unchanged; an update replaces the folder. The prefix lbuchs\WebAuthn\ maps to the folder like PSR-4.
      if (strpos($class_path, 'lbuchs\\WebAuthn\\') === 0) {
        $relative = substr($class_path, strlen('lbuchs\\WebAuthn\\'));
        if (preg_match('/^[A-Za-z0-9_]+(\\\\[A-Za-z0-9_]+)*$/D', $relative)) {
          $file = __DIR__.'/WebAuthn/'.str_replace('\\', '/', $relative).'.php';
          if (is_file($file)) {
            require_once($file);
          }
        }
      }
    });
  }
