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
  // a broken template through the error handler instead of throwing, the handler before this one still logs it
  function xtc_template_render($render) {
    $reported = false;
    $previous = null;
    $previous = set_error_handler(function ($errno, $errstr, $errfile = '', $errline = 0) use (&$reported, &$previous) {
      $reported = true;
      return (is_callable($previous) ? call_user_func($previous, $errno, $errstr, $errfile, $errline) : false);
    }, E_USER_ERROR | E_USER_WARNING);
    try {
      $result = call_user_func($render);
    } catch (Throwable $e) {
      $result = false;
    }
    restore_error_handler();

    return (($reported === true) ? false : $result);
  }
