<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // runs a template rendering and gives its result, or false when it threw or reported an error; Smarty 2 reports
  // a broken template as E_USER_ERROR or E_USER_WARNING instead of throwing. Every message still goes to the handler
  // before this one, so the shop log keeps it
  function xtc_template_render($render) {
    $reported = false;
    $previous = null;
    $previous = set_error_handler(function ($errno, $errstr, $errfile = '', $errline = 0) use (&$reported, &$previous) {
      if (($errno & (E_USER_ERROR | E_USER_WARNING)) != 0) {
        $reported = true;
      }
      return (is_callable($previous) ? call_user_func($previous, $errno, $errstr, $errfile, $errline) : false);
    });
    try {
      $result = call_user_func($render);
    } catch (Throwable $e) {
      $result = false;
    }
    restore_error_handler();

    return (($reported === true) ? false : $result);
  }
