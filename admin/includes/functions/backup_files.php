<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

// resolved path of an entry of the backup directory or of a folder in it, false when it leads elsewhere
function backup_entry_path($entry, $folder = '') {
  if (version_compare(PHP_VERSION, '5.3.0', '>=')) {
    clearstatcache(true);
  } else {
    clearstatcache();
  }
  $dir = realpath(DIR_FS_BACKUP);
  if ($dir !== false && $folder != '') {
    // the folder itself has to lie in the backup directory
    $dir = backup_entry_path($folder);
  }
  if ($dir === false
      || !is_string($entry)
      || $entry === ''
      || basename($entry) !== $entry
      || preg_match('/[\\\\\x00-\x1f\x7f]/', $entry)
      )
  {
    return false;
  }
  $path = realpath($dir . DIRECTORY_SEPARATOR . $entry);

  return (($path !== false && dirname($path) === $dir) ? $path : false);
}

// lstat() of an entry: the entry itself, also when a link was placed since the check
function backup_entry_stat($entry, $folder = '') {
  $path = backup_entry_path($entry, $folder);
  clearstatcache();
  $stat = (($path !== false) ? @lstat($path) : false);
  if (!is_array($stat)) {
    return false;
  }
  $stat['is_file'] = (($stat['mode'] & 0170000) == 0100000);
  $stat['is_dir'] = (($stat['mode'] & 0170000) == 0040000);

  return $stat;
}

// true when the stream is the regular file that the path names itself, not the target of a link placed since the check
function backup_entry_opened($fp, $path) {
  if (version_compare(PHP_VERSION, '5.3.0', '>=')) {
    clearstatcache(true);
  } else {
    clearstatcache();
  }
  $opened = fstat($fp);
  $entry = @lstat($path);

  // without a file number the identity cannot be confirmed
  return (is_array($opened)
          && is_array($entry)
          && realpath($path) === $path
          && ($entry['mode'] & 0170000) == 0100000
          && $opened['ino'] != 0
          && $opened['dev'] == $entry['dev']
          && $opened['ino'] == $entry['ino']);
}

// size of the regular files of a backup folder with one of the endings, a link counts nothing
function backup_folder_size($folder, $endings) {
  $total = 0;
  $dir = backup_entry_path($folder);
  if ($dir !== false) {
    // the resolved path is no pattern: the names are read and compared
    $files_array = @scandir($dir);
    foreach ((is_array($files_array) ? $files_array : array()) as $sqlfile) {
      $ending = strrpos($sqlfile, '.');
      if ($ending < 1 || $sqlfile[0] == '.' || !in_array(substr($sqlfile, $ending + 1), $endings, true)) {
        continue;
      }
      clearstatcache();
      $stat = @lstat($dir . DIRECTORY_SEPARATOR . $sqlfile);
      if (is_array($stat) && ($stat['mode'] & 0170000) == 0100000) {
        $total += $stat['size'];
      }
    }
    // the folder may have been replaced meanwhile
    if (version_compare(PHP_VERSION, '5.3.0', '>=')) {
    clearstatcache(true);
  } else {
    clearstatcache();
  }
    if (realpath($dir) !== $dir) {
      $total = 0;
    }
  }

  return $total;
}

// Open only the regular file inside the backup folder that was selected.
function backup_open_file($entry, $folder = '') {
  $path = backup_entry_path($entry, $folder);
  if ($path === false || !is_file($path) || ($fp = @fopen($path, 'rb')) === false) {
    return false;
  }
  if (!backup_entry_opened($fp, $path)) {
    fclose($fp);
    return false;
  }
  return $fp;
}

function backup_restore_ignore_query_warning() {
  // Native driver warnings may contain part of a backup statement.
  return true;
}

function backup_restore_query($sql_command, &$restore, $legacy_mysql = false, $allow_failure = false) {
  global $db_link;

  $mysqli = !$legacy_mysql && defined('DB_MYSQL_TYPE') && DB_MYSQL_TYPE == 'mysqli';
  $errno = 0;
  $sqlstate = '';
  // Keep the active connection and intercept only warnings from executing this statement.
  set_error_handler('backup_restore_ignore_query_warning', E_WARNING);
  try {
    $result = $mysqli ? mysqli_query($db_link, $sql_command) : mysql_query($sql_command, $db_link);
    if ($result === false && !$allow_failure) {
      $errno = (int)($mysqli ? mysqli_errno($db_link) : mysql_errno($db_link));
      $sqlstate = $mysqli ? mysqli_sqlstate($db_link) : '';
    }
  } catch (mysqli_sql_exception $exception) {
    $result = false;
    $errno = (int)$exception->getCode();
    if (method_exists($exception, 'getSqlState')) {
      $sqlstate = $exception->getSqlState();
    }
  }
  restore_error_handler();
  if ($result !== false || $allow_failure) {
    return $result;
  }

  $position = $restore['compressed'] ? gztell($restore['filehandle']) : ftell($restore['filehandle']);
  $restore['compressed'] ? gzclose($restore['filehandle']) : fclose($restore['filehandle']);
  unset($_SESSION['restore']);

  // Report only fixed SQL keywords and error metadata. A dump or error message can contain shop data.
  $statement = preg_match('/\A\s*(ALTER|CREATE|DELETE|DROP|INSERT|LOCK|REPLACE|SELECT|SET|SHOW|TRUNCATE|UNLOCK|UPDATE)\b/i', $sql_command, $match)
    ? strtoupper($match[1]) : 'SQL';
  $message = 'Database restore stopped: '.$statement.' statement failed';
  if ($position !== false) {
    $message .= ' at SQL stream byte '.$position;
  }
  if ($errno > 0) {
    $message .= ' (database error '.$errno;
    if (preg_match('/\A[A-Z0-9]{5}\z/', $sqlstate) && $sqlstate !== '00000') {
      $message .= ', SQLSTATE '.$sqlstate;
    }
    $message .= ')';
  }

  error_log($message);
  if (!headers_sent()) {
    header('HTTP/1.1 500 Internal Server Error');
    header('Content-Type: text/plain; charset=UTF-8');
  }
  die($message.'.');
}
