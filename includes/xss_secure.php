<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Based on:
   (c) 2001 by the Post-Nuke Development Team - http://www.postnuke.com/
   (c) 2003 XT-Commerce
   -----------------------------------------------------------------------------------------
   Original Author of file: Jim McDonald
   Purpose of file: The PostNuke API

   Protects better diverse attempts of Cross-Site Scripting attacks
   thanks to webmedic, Timax, larsneo.
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   -----------------------------------------------------------------------------------------*/

//TEST: newsletter.php?email=%3C/script%3E%3Cscript%3Ealert%281%29%3C/script%3E
//############  KONFIGURATION ##############//
defined('XSS_SEND_LOG') OR define('XSS_SEND_LOG', false); //default: false
defined('XSS_WRITE_LOG') OR define('XSS_WRITE_LOG', true); //default: true
defined('XSS_BLACKLIST') OR define('XSS_BLACKLIST', true); //default: true
defined('XSS_BLACKLIST_TIME') OR define('XSS_BLACKLIST_TIME', 3600); // time to block IP in seconds. default: 3600
// A single request may have been initiated by someone other than the IP owner.
defined('XSS_AUTO_BLACKLIST') OR define('XSS_AUTO_BLACKLIST', false);
//############  KONFIGURATION ##############//


function xss_secure($params_arr, $ip, $type) 
{
    foreach ($params_arr as $key => $secvalue) {
        if (is_string($key)) {
            xss_secure_params($key, $ip, $type);
        }
        if (is_array($secvalue)) {
            xss_secure($secvalue, $ip, $type);
        } elseif (is_string($secvalue)) {
            xss_secure_params($secvalue, $ip, $type);
        }
    }
}


function xss_contains_active_content($value)
{
    // Detection supplements, but cannot replace, escaping at the output context.
    if (xss_contains_active_html($value)) {
        return true;
    }
    // InputFilter can expose encoded tags after removing their surrounding markup.
    $decoded = html_entity_decode($value, ENT_NOQUOTES | (defined('ENT_HTML401') ? ENT_HTML401 : 0), 'UTF-8');
    if ($decoded !== $value && xss_contains_active_html($decoded)) {
        return true;
    }
    $decoded = html_entity_decode($value, ENT_QUOTES | (defined('ENT_HTML401') ? ENT_HTML401 : 0), 'UTF-8');
    if ($decoded !== $value && xss_contains_active_html($decoded)) {
        return true;
    }
    // HTML5 also recognizes uppercase LT/GT and legacy forms without a semicolon.
    $html5 = defined('ENT_HTML5') ? html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8') : $value;
    $html5 = str_ireplace(array('&LT;', '&GT;'), array('<', '>'), $html5);
    $html5 = preg_replace(array('~&lt(?![a-z0-9])~i', '~&gt(?![a-z0-9])~i'), array('<', '>'), $html5);
    if ($html5 !== $value && xss_contains_active_html($html5)) {
        return true;
    }
    if (strpbrk($value, '<&') === false) {
        return false;
    }
    // Admin uses a different class under the same case-insensitive name.
    if ((defined('RUN_MODE_ADMIN') && RUN_MODE_ADMIN === true)
            || (class_exists('InputFilter', false)
                && (!method_exists('InputFilter', 'process') || !method_exists('InputFilter', 'safeSQL')))) {
        return false;
    }

    // Removing a comment or text element can expose previously inert markup.
    require_once (__DIR__.'/../inc/html_encoding.php');
    if (!class_exists('InputFilter', false)) {
        require_once (__DIR__.'/classes/class.inputfilter.php');
    }
    static $filter;
    if (!isset($filter)) {
        $filter = new InputFilter();
    }
    $filtered = $filter->process($value);
    // Nested request values pass through process() without safeSQL().
    if ($filtered !== $value && xss_contains_active_html($filtered)) {
        return true;
    }
    $filtered = $filter->safeSQL($filtered);
    return $filtered !== $value && xss_contains_active_html($filtered);
}


function xss_contains_active_html($value)
{
    if (strpos($value, '<') === false) {
        return false;
    }

    $offset = 0;
    $length = strlen($value);
    $text_element = '';
    while ($offset < $length) {
        if ($text_element !== '') {
            if ($text_element === 'plaintext') {
                break;
            }
            $matched = preg_match('~</'.preg_quote($text_element, '~').'(?=[\x09\x0a\x0c\x0d />])~i', $value, $closing, PREG_OFFSET_CAPTURE, $offset);
            if ($matched === false) {
                return true;
            }
            if ($matched === 0) {
                break;
            }
            $offset = $closing[0][1];
            $text_element = '';
        } else {
            $offset = strpos($value, '<', $offset);
            if ($offset === false) {
                break;
            }
        }

        if (substr($value, $offset, 4) === '<!--') {
            $matched = preg_match('~\G-?>|--!?>~', $value, $closing, PREG_OFFSET_CAPTURE, $offset + 4);
            if ($matched === false) {
                return true;
            }
            if ($matched === 0) {
                break;
            }
            $offset = $closing[0][1] + strlen($closing[0][0]);
            continue;
        }
        // Document declarations depend on the surrounding page's parser state.
        if (strncasecmp(substr($value, $offset, 9), '<!DOCTYPE', 9) === 0) {
            return true;
        }
        if (substr($value, $offset, 2) === '<!' || substr($value, $offset, 2) === '<?') {
            $end = strpos($value, '>', $offset + 2);
            if ($end === false) {
                break;
            }
            $offset = $end + 1;
            continue;
        }

        $matched = preg_match('~\G<(/?)([a-z][^\x09\x0a\x0c\x0d />]*)~i', $value, $tag, PREG_OFFSET_CAPTURE, $offset);
        if ($matched === 0) {
            if (substr($value, $offset, 2) === '</') {
                $end = strpos($value, '>', $offset + 2);
                if ($end === false) {
                    break;
                }
                $offset = $end + 1;
            } else {
                $offset++;
            }
            continue;
        }
        if ($matched === false) {
            return true;
        }
        $name = strtolower($tag[2][0]);
        if (in_array($name, array('script', 'object', 'iframe', 'embed', 'applet', 'meta', 'base', 'style', 'svg', 'math', 'noscript'), true)) {
            return true;
        }

        // Scan values without recursive regex matching, which can fail on long tags.
        $start = $tag[0][1] + strlen($tag[0][0]);
        $quote = '';
        $has_attribute = false;
        $before_value = false;
        $unquoted_value = false;
        for ($end = $start; $end < $length; $end++) {
            $character = $value[$end];
            if ($quote !== '') {
                if ($character === $quote) {
                    $quote = '';
                }
                continue;
            }
            if ($character === '>') {
                break;
            }
            $whitespace = strpos(" \t\n\r\f", $character) !== false;
            if ($unquoted_value) {
                if ($whitespace) {
                    $unquoted_value = false;
                }
            } elseif ($before_value) {
                if (!$whitespace) {
                    $before_value = false;
                    if ($character === '"' || $character === "'") {
                        $quote = $character;
                    } else {
                        $unquoted_value = true;
                    }
                }
            } elseif ($character === '=' && $has_attribute) {
                $has_attribute = false;
                $before_value = true;
            } elseif ($character === '/') {
                $has_attribute = false;
            } elseif (!$whitespace) {
                $has_attribute = true;
            }
        }
        $attributes = html_entity_decode(substr($value, $start, $end - $start), ENT_QUOTES | (defined('ENT_HTML5') ? ENT_HTML5 : 0), 'UTF-8');
        $offset = $end + 1;
        if ($tag[1][0] === '' && in_array($name, array('textarea', 'title', 'xmp', 'noembed', 'noframes', 'plaintext'), true)) {
            $text_element = $name;
        }
        if (preg_match('~(?:^|[\s/"\'])(?:on[a-z][a-z0-9_:-]*|srcdoc)\s*=~i', $attributes) !== 0) {
            return true;
        }
        $attributes = preg_replace('/[\x00-\x20\x7f]/', '', $attributes);
        if ((!defined('ENT_HTML5') && preg_match('~&(?:#[0-9]+|#x[0-9a-f]+|[a-z][a-z0-9]+);~i', $attributes))
                || $attributes === null
                || preg_match('~(?:javascript|vbscript):~i', $attributes) !== 0
                || preg_match('~(?:href|src|action|formaction)=["\']?data:~i', $attributes) !== 0) {
            return true;
        }
    }
    return false;
}


function xss_secure_params($secvalue, $ip, $type) 
{
    if (!in_array($type, array('get', 'post', 'cookie'), true) || !xss_contains_active_content($secvalue)) {
        return;
    }

    if (XSS_WRITE_LOG === true) {
        xss_log_hack_attempt(__FILE__, __LINE__, 'XSS detection', 'Active content in '.$type.' parameters.');
    }
    if (XSS_BLACKLIST === true && XSS_AUTO_BLACKLIST === true) {
        xss_add_blacklist($ip);
    }
    header('Location: '.XSS_BASE.(XSS_BLACKLIST === true ? 'error.html' : 'index.php'));
    exit();
}


function xss_log_hack_attempt($detecting_file = '(no filename available)',
                              $detecting_line = 0,
                              $hack_type = '(no type given)',
                              $message = '(no message given)')
{
    $method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '';
    $script = basename(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
    // Allowlisted metadata keeps credentials and request contents out of every log sink.
    $entry = array(
        'time' => date('c'),
        'type' => $hack_type,
        'message' => $message,
        'file' => basename($detecting_file),
        'line' => (int)$detecting_line,
        'ip' => xtc_get_ip_address(),
        'method' => in_array($method, array('GET', 'POST', 'HEAD', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'), true) ? $method : '',
        'script' => preg_match('/\A[a-z0-9_.-]+\.php\z/i', $script) ? $script : '',
        'get_count' => count(isset($_GET) ? $_GET : array()),
        'post_count' => count(isset($_POST) ? $_POST : array()),
        'cookie_count' => count(isset($_COOKIE) ? $_COOKIE : array())
    );
    return xss_write_log(json_encode($entry));
}


function xss_write_log($text)
{
  $written = false;
  if (function_exists('gzencode')) {
    $data = gzencode($text."\n");
    if ($data !== false) {
      // Append a complete gzip member under one lock to avoid interleaved streams.
      $written = @file_put_contents(XSS_PATH.'log/xss_attacks_'.date('Y-m-d').'.log.gz', $data, FILE_APPEND | LOCK_EX) === strlen($data);
    }
  }
  if (!$written) {
    error_log('XSS protection: unable to write the security log.');
  }

  if (XSS_SEND_LOG === true) {
    $directory = realpath(XSS_PATH.'log');
    $mail_file = $directory !== false && is_writable($directory) ? @tempnam($directory, 'xss_attacks_') : false;
    if ($mail_file === false) {
      error_log('XSS protection: unable to queue the security email.');
      return false;
    }
    $queued = dirname($mail_file) === $directory
              && @file_put_contents($mail_file, $text, LOCK_EX) === strlen($text)
              && @rename($mail_file, $mail_file.'.mail');
    if (!$queued) {
      @unlink($mail_file);
      error_log('XSS protection: unable to queue the security email.');
      return false;
    }
  }
  return $written;
}


function xss_mask_ip_address($address, $mask_type = '')
{
  $packed = @inet_pton($address);
  if ($packed === false || !in_array($mask_type, array('', 'xxx', 'xxxx'), true)) {
    return '';
  }
  if ($mask_type === '') {
    $mask_type = strlen($packed) === 4 || substr($packed, 0, 12) === str_repeat("\0", 10)."\xff\xff" ? 'xxx' : 'xxxx';
  }
  if ($mask_type === 'xxx') {
    if (strlen($packed) === 16 && substr($packed, 0, 12) !== str_repeat("\0", 10)."\xff\xff") {
      return '';
    }
    $octets = unpack('C4', substr($packed, -4));
    array_pop($octets);
    return (strlen($packed) === 16 ? '::ffff:' : '').implode('.', $octets).'.xxx';
  }
  if (strlen($packed) !== 16) {
    return '';
  }
  $groups = str_split(bin2hex($packed), 4);
  array_pop($groups);
  foreach ($groups as $index => $group) {
    $group = ltrim($group, '0');
    $groups[$index] = ($group === '' ? '0' : $group);
  }

  return implode(':', $groups).':xxxx';
}


function xss_normalize_blacklist_ip($ip)
{
  $address = xtc_normalize_ip_address($ip);
  if ($address !== '' || !is_string($ip)) {
    return $address;
  }
  // The stored suffix determines the width, even if inet_ntop() changes notation.
  if (preg_match('/\A(?:[0-9a-f:]+:)?(?:[0-9]{1,3}\.){3}xxx\z/i', $ip)) {
    $address = xtc_normalize_ip_address(substr($ip, 0, -3).'0');
    return xss_mask_ip_address($address, 'xxx');
  } elseif (preg_match('/\A[0-9a-f:]+:xxxx\z/i', $ip)) {
    $address = xtc_normalize_ip_address(substr($ip, 0, -4).'0');
    return xss_mask_ip_address($address, 'xxxx');
  }
  return '';
}


function xss_read_blacklist_stream($fp)
{
  $blacklist_arr = array();
  $oldest = time() - XSS_BLACKLIST_TIME;
  while (($line = @fgets($fp, 4096)) !== false) {
    $entry = explode(';', rtrim($line, "\r\n"));
    if (count($entry) !== 2) {
      continue;
    }
    $ip = xss_normalize_blacklist_ip($entry[0]);
    $timestamp = filter_var($entry[1], FILTER_VALIDATE_INT, array('options' => array('min_range' => 0)));
    if ($ip !== '' && $timestamp !== false && $timestamp > $oldest) {
      $blacklist_arr[$ip] = $timestamp;
    }
  }
  return feof($fp) ? $blacklist_arr : false;
}


function xss_add_blacklist($ip)
{
  $ip = xtc_normalize_ip_address($ip);
  return $ip !== '' && xss_write_blacklist(array($ip => time()));
}


function xss_write_blacklist($entries, $remove_ips = array())
{
  $fp = @fopen(XSS_PATH.'log/xss_blacklist.log', 'c+b');
  if ($fp === false) {
    error_log('XSS protection: unable to open the blacklist for writing.');
    return false;
  }
  $ok = false;
  if (@flock($fp, LOCK_EX)) {
    $current = xss_read_blacklist_stream($fp);
    if ($current !== false) {
      foreach ($remove_ips as $ip) {
        unset($current[xss_normalize_blacklist_ip($ip)]);
      }
      foreach ($entries as $ip => $timestamp) {
        $ip = xss_normalize_blacklist_ip($ip);
        $timestamp = filter_var($timestamp, FILTER_VALIDATE_INT, array('options' => array('min_range' => 0)));
        if ($ip !== '' && $timestamp !== false && $timestamp > time() - XSS_BLACKLIST_TIME) {
          $current[$ip] = $timestamp;
        }
      }
      $data = '';
      foreach ($current as $ip => $timestamp) {
        $data .= $ip.';'.$timestamp."\r\n";
      }
      if (@rewind($fp)) {
        $length = strlen($data);
        $offset = 0;
        $ok = true;
        while ($offset < $length) {
          $written = @fwrite($fp, substr($data, $offset));
          if ($written === false || $written === 0) {
            $ok = false;
            break;
          }
          $offset += $written;
        }
        if ($ok) {
          $ok = @ftruncate($fp, $length) && @fflush($fp);
        }
      }
    }
    @flock($fp, LOCK_UN);
  }
  fclose($fp);
  if (!$ok) {
    error_log('XSS protection: unable to update the blacklist.');
  }
  return $ok;
}


function xss_read_blacklist()
{
  $blacklist_file = XSS_PATH.'log/xss_blacklist.log';
  if (!is_file($blacklist_file)) {
    return array();
  }
  $fp = @fopen($blacklist_file, 'rb');
  if ($fp === false) {
    error_log('XSS protection: unable to open the blacklist for reading.');
    return array();
  }
  $result = array();
  if (@flock($fp, LOCK_SH)) {
    $read = xss_read_blacklist_stream($fp);
    if ($read !== false) {
      $result = $read;
    } else {
      error_log('XSS protection: unable to read the blacklist.');
    }
    @flock($fp, LOCK_UN);
  } else {
    error_log('XSS protection: unable to lock the blacklist.');
  }
  fclose($fp);
  return $result;
}


define('XSS_PATH', str_replace('\\', '/', dirname(__DIR__)).'/');
require_once (XSS_PATH.'inc/set_php_self.inc.php');
require_once (XSS_PATH.'inc/xtc_get_ip_address.inc.php');
require_once (XSS_PATH.'inc/ip_clearing.inc.php');

$ssl_proxy = '';
if (xtc_is_trusted_proxy(isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '')
    && isset($_SERVER['HTTP_X_FORWARDED_HOST'], $_SERVER['HTTP_HOST'])
    && preg_match('/\A[a-z0-9.-]+(?::[0-9]+)?\z/i', $_SERVER['HTTP_HOST'])) {
  $ssl_proxy = '/'.$_SERVER['HTTP_HOST'];
}
define('XSS_BASE', $ssl_proxy.preg_replace('~/+~', '/', str_replace('\\', '/', dirname(set_php_self())).'/'));

$ip = xtc_get_ip_address();
if (XSS_BLACKLIST === true && $ip !== '') {
  $blacklist_arr = xss_read_blacklist();
  // the blacklist holds normalized addresses, so the client address has to be
  // normalized as well before either form is looked up
  $address = xtc_normalize_ip_address($ip);
  if ($address === '') {
    $address = $ip;
  }
  if (isset($blacklist_arr[$address])
      || isset($blacklist_arr[xss_mask_ip_address($address)])
      || isset($blacklist_arr[xss_mask_ip_address($address, 'xxxx')])) {
    header('Location: '.XSS_BASE.'error.html');
    exit();
  }
}

xss_secure(isset($_POST) ? $_POST : array(), $ip, 'post');
xss_secure(isset($_GET) ? $_GET : array(), $ip, 'get');
xss_secure(isset($_COOKIE) ? $_COOKIE : array(), $ip, 'cookie');
?>