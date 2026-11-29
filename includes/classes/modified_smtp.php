<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

use PHPMailer\PHPMailer\SMTP;

  // PHPMailer uses one set of TLS options for all hosts, so a server on this machine gets the relaxed options per connection
  class modified_smtp extends SMTP {

    public function connect($host, $port = null, $timeout = 30, $options = []) {
      if (self::isLoopback($host)) {
        $options = array_replace_recursive((array)$options, array(
          'ssl' => array(
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true
          )
        ));
      }
      return parent::connect($host, $port, $timeout, $options);
    }

    // localhost, ::1 or an IPv4 address of 127.0.0.0/8, a host name that only starts with 127. does not count
    public static function isLoopback($host) {
      $host = trim(strtolower(preg_replace('#^[a-z]+://#', '', strtolower(trim((string)$host)))), '[]');
      if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
        // every spelling of ::1, and ::ffff:127.x.x.x
        $binary = inet_pton($host);
        return ($binary === inet_pton('::1')
                || (substr($binary, 0, 12) === str_repeat("\0", 10)."\xff\xff" && ord($binary[12]) === 127)
                );
      }
      return ($host == 'localhost'
              || (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false && strpos($host, '127.') === 0)
              );
    }
  }
