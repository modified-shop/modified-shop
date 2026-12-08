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

  // PHPMailer passes the same options to each host. Set the TLS policy per connection.
  class modified_smtp extends SMTP {
    private $verifyPeer = true;

    public function connect($host, $port = null, $timeout = 30, $options = array()) {
      $this->verifyPeer = !self::isLoopback($host);

      // BOF - Older PHPMailer can fall back to a socket without TLS context options.
      if ($this->verifyPeer && preg_match('#^(?:ssl|tls)://#i', $host) && !$this->canVerifyTLS()) {
        return false;
      }
      // EOF - Older PHPMailer can fall back to a socket without TLS context options.

      $options = array_replace_recursive((array)$options, array(
        'ssl' => array(
          'verify_peer' => $this->verifyPeer,
          'verify_peer_name' => $this->verifyPeer,
          'allow_self_signed' => !$this->verifyPeer,
        ),
      ));
      return parent::connect($host, $port, $timeout, $options);
    }

    // BOF - Apply the same requirement to STARTTLS on older PHP/PHPMailer.
    public function startTLS() {
      if ($this->verifyPeer && !$this->canVerifyTLS()) {
        return false;
      }
      return parent::startTLS();
    }

    private function canVerifyTLS() {
      if (!function_exists('stream_socket_client') || version_compare(PHP_VERSION, '5.6.0', '<')) {
        $this->setError('SMTP certificate and name verification require PHP 5.6 or later and stream_socket_client');
        return false;
      }
      return true;
    }
    // EOF - Apply the same requirement to STARTTLS on older PHP/PHPMailer.

    public static function isLoopback($host) {
      $host = trim(strtolower(preg_replace('#^[a-z]+://#i', '', trim((string)$host))), '[]');
      if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
        $binary = inet_pton($host);
        return ($binary === inet_pton('::1')
                || (substr($binary, 0, 12) === str_repeat("\0", 10)."\xff\xff" && ord($binary[12]) === 127)
                );
      }
      return ($host === 'localhost'
              || (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false && strpos($host, '127.') === 0)
              );
    }
  }
