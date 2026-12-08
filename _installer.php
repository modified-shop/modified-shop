<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2022 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // set the level of error reporting
  @ini_set('display_errors', false);
  error_reporting(0);
  
  // needed defines  
  define('DIR_FS_CATALOG', __DIR__.DIRECTORY_SEPARATOR);
  
  // check needed classes
  if (!class_exists('ZipArchive') || !function_exists('curl_init')) {
    die('The ZipArchive and cURL extensions are required.');
  }

  // true if the token is an empty string literal and the expression ends right behind it
  function installer_is_empty_value($tokens, $i, $ends) {
    return (isset($tokens[$i + 1])
            && is_array($tokens[$i])
            && $tokens[$i][0] == T_CONSTANT_ENCAPSED_STRING
            && strlen($tokens[$i][1]) == 2
            && in_array($tokens[$i + 1], $ends, true)
            );
  }

  // reads the database settings of a configure file without running it, the file loads half the shop
  function installer_is_configured($file) {
    if (!is_file($file)) {
      return false;
    }
    $content = @file_get_contents($file);
    if ($content === false) {
      return true;
    }

    if (!function_exists('token_get_all')) {
      return (strpos($content, 'DB_SERVER_USERNAME') !== false || strpos($content, 'DB_DATABASE') !== false);
    }

    $tokens = array();
    foreach (token_get_all($content) as $token) {
      if (!is_array($token) || !in_array($token[0], array(T_WHITESPACE, T_COMMENT, T_DOC_COMMENT))) {
        $tokens[] = $token;
      }
    }

    $names = array('DB_SERVER_USERNAME', 'DB_DATABASE');
    for ($i = 0, $n = count($tokens); $i < $n; $i++) {
      $value = false;
      if (is_array($tokens[$i])
          && strtolower(ltrim($tokens[$i][1], '\\')) == 'define'
          && isset($tokens[$i + 3])
          && $tokens[$i + 1] === '('
          && is_array($tokens[$i + 2])
          && $tokens[$i + 2][0] == T_CONSTANT_ENCAPSED_STRING
          && in_array(substr($tokens[$i + 2][1], 1, -1), $names)
          && $tokens[$i + 3] === ','
          )
      {
        $value = $i + 4;
      } elseif (is_array($tokens[$i]) && $tokens[$i][0] == T_CONST) {
        // one const statement can declare several constants, walk them up to the ';'
        $depth = 0;
        for ($j = $i + 1; $j < $n; $j++) {
          if ($depth == 0) {
            if ($tokens[$j] === ';') {
              break;
            }
            if (is_array($tokens[$j])
                && in_array($tokens[$j][1], $names)
                && isset($tokens[$j + 2])
                && $tokens[$j + 1] === '='
                && !installer_is_empty_value($tokens, $j + 2, array(',', ';'))
                )
            {
              return true;
            }
          }
          // commas inside brackets, e.g. array('a', 'b'), do not separate declarations
          if (in_array($tokens[$j], array('(', '[', '{'), true)
              || (is_array($tokens[$j]) && in_array($tokens[$j][0], array(T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES)))
              )
          {
            $depth++;
          } elseif (in_array($tokens[$j], array(')', ']', '}'), true)) {
            $depth--;
          }
        }
      }

      // anything but an empty string literal, e.g. getenv(), counts as configured
      if ($value !== false && !installer_is_empty_value($tokens, $value, array(')', ','))) {
        return true;
      }
    }

    return false;
  }

  // the web installer is only meant for an empty webspace and must not overwrite an installed shop
  $configure_files = array(DIR_FS_CATALOG.'includes/local/configure.php', DIR_FS_CATALOG.'includes/configure.php');
  // configure.php also loads these files, a shop may keep its database settings there
  $extra_configure_files = glob(DIR_FS_CATALOG.'includes/extra/configure/*.php');
  if (is_array($extra_configure_files)) {
    $configure_files = array_merge($configure_files, $extra_configure_files);
  }
  foreach ($configure_files as $configure) {
    if (installer_is_configured($configure)) {
      @unlink(__FILE__);
      die('Shop is already installed, the web installer has been removed');
    }
  }
  

  function rrmdir($dir) {
    $path = DIR_FS_CATALOG.rtrim($dir, DIRECTORY_SEPARATOR);
    if (is_link($path) || is_file($path)) {
      unlink($path);
    } elseif (is_dir($path)) {
      foreach (new DirectoryIterator($path) as $file) {
        if (!$file->isDot()) {
          rrmdir($dir.DIRECTORY_SEPARATOR.$file->getFilename());
        }
      }
      rmdir($path);
    }
  }

  function installer_package_url($url) {
    return is_string($url)
           && preg_match('~^https://(?:[A-Za-z0-9-]+\.)*modified-shop\.org(?:[/?][\x21-\x7E]*)?$~D', $url)
           && strpos($url, '\\') === false;
  }

  function installer_package_name($name) {
    return is_string($name) && preg_match('/^[A-Za-z0-9_][A-Za-z0-9._-]*\.zip$/D', $name);
  }

  function installer_package_fetch($url, $stream = null, $timeout = 10) {
    for ($redirects = 0; $redirects <= 5 && installer_package_url($url); $redirects++) {
      $handle = curl_init($url);
      if ($handle === false) {
        return false;
      }

      curl_setopt_array($handle, array(
        CURLOPT_RETURNTRANSFER => $stream === null,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_USERAGENT => 'modified.eCommerce.Shopsoftware'
      ));
      if ($stream !== null) {
        curl_setopt($handle, CURLOPT_FILE, $stream);
      }
      $result = curl_exec($handle);
      $status = curl_getinfo($handle, CURLINFO_HTTP_CODE);
      if ($result !== false && $status >= 200 && $status < 300) {
        return $result;
      }
      if ($result === false || $status < 300 || $status >= 400 || !defined('CURLINFO_REDIRECT_URL')) {
        return false;
      }

      $url = curl_getinfo($handle, CURLINFO_REDIRECT_URL);
      if ($stream !== null && (!ftruncate($stream, 0) || !rewind($stream))) {
        return false;
      }
    }

    return false;
  }

  function installer_package_extract($archive, $directory) {
    $zip = new ZipArchive();
    if ($zip->open($archive, ZipArchive::CHECKCONS) !== true) {
      return false;
    }

    for ($i = 0; $i < $zip->numFiles; $i++) {
      $entry = $zip->getNameIndex($i);
      if (!is_string($entry)
          || $entry === ''
          || strpbrk($entry, "\\:\x00") !== false
          || $entry[0] === '/'
          || preg_match('~(?:^|/)\.{1,2}(?:/|$)~', $entry)
          ) {
        $zip->close();
        return false;
      }

      if (method_exists($zip, 'getExternalAttributesIndex')
          && $zip->getExternalAttributesIndex($i, $system, $attributes)
          && $system == 3
          && (($attributes >> 16) & 0170000) == 0120000
          ) {
        $zip->close();
        return false;
      }
    }

    $extracted = $zip->extractTo($directory);
    return $zip->close() && $extracted;
  }

  if (function_exists('set_time_limit')) {
    set_time_limit(0);
  }
  $result = installer_package_fetch('https://api.modified-shop.org/modified/version/install/');
  $response = ($result === false) ? null : json_decode($result, true);
  if (!is_array($response)
      || !isset($response['download'], $response['filename'])
      || !installer_package_url($response['download'])
      || !installer_package_name($response['filename'])
      ) {
    die('Invalid response from Install API');
  }

  $stage = 'installer-download';
  if (!@mkdir(DIR_FS_CATALOG.$stage, 0700)) {
    die('Could not create the installation directory "installer-download" in the shop directory. '
        .'If it is left over from an earlier run, remove it only after confirming that no installation is running.');
  }

  $archive = DIR_FS_CATALOG.$stage.'/'.$response['filename'];
  $extracted = DIR_FS_CATALOG.$stage.'/install';
  $stream = @fopen($archive, 'wb');
  $downloaded = false;
  if ($stream !== false) {
    $downloaded = installer_package_fetch($response['download'], $stream);
    fclose($stream);
  }
  $shoproot = $extracted.'/'.substr($response['filename'], 0, -4).'/shoproot';
  if ($downloaded === false || !installer_package_extract($archive, $extracted)
      || !is_file($shoproot.'/_installer/index.php')) {
    rrmdir($stage);
    die('Could not read the installation package');
  }

  foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($shoproot, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $entry) {
    $target = DIR_FS_CATALOG.substr($entry->getPathname(), strlen($shoproot) + 1);
    if (is_link($target)
        || ($entry->isDir() && !is_dir($target) && !mkdir($target, 0755))
        || ($entry->isFile() && $target !== __FILE__ && !rename($entry->getPathname(), $target))) {
      rrmdir($stage);
      die('Could not install one or more package files');
    }
  }
  rrmdir($stage);
  @unlink(__FILE__);
  header('Location: _installer');
