<?php
/* -----------------------------------------------------------------------------------------
   modified eCommerce Shopsoftware
   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

function cao_equals($known, $supplied)
{
  if (!is_string($known) || !is_string($supplied)) {
    return false;
  }
  if (function_exists('hash_equals')) {
    return hash_equals($known, $supplied);
  }
  $length = strlen($known);
  if ($length !== strlen($supplied)) {
    return false;
  }
  $difference = 0;
  for ($i = 0; $i < $length; $i++) {
    $difference |= ord($known[$i]) ^ ord($supplied[$i]);
  }
  return $difference === 0;
}

function cao_request_id($request, $key, $default = false)
{
  if (!isset($request[$key])) {
    return $default;
  }
  if (!is_string($request[$key])) {
    return false;
  }
  $value = trim($request[$key]);
  if ($value === '') {
    return $default;
  }
  if (!preg_match('/^-?[0-9]+$/D', $value)) {
    return false;
  }
  $id = (int)$value;
  $negative = ($value[0] === '-');
  $digits = ltrim($negative ? substr($value, 1) : $value, '0');
  $normalized = ($digits === '') ? '0' : (($negative ? '-' : '').$digits);
  return ((string)$id === $normalized) ? $id : false;
}

function cao_post_id($key, $default = false)
{
  return cao_request_id($_POST, $key, $default);
}

function cao_find_language($id, $directory, $fallback_id = 0)
{
  $default = defined('DEFAULT_LANGUAGE') ? DEFAULT_LANGUAGE : '';
  $query = xtc_db_query("SELECT languages_id, directory, code
                          FROM ".TABLE_LANGUAGES."
                      ORDER BY (languages_id = '".(int)$id."') DESC,
                               (directory = '".xtc_db_input($directory)."') DESC,
                               (languages_id = '".(int)$fallback_id."') DESC,
                               (code = '".xtc_db_input($default)."') DESC,
                               sort_order
                         LIMIT 1");
  return xtc_db_fetch_array($query);
}

function cao_log_lines($data, $prefix = '')
{
  $lines = '';
  foreach ($data as $key => $value) {
    $key = str_replace(array("\r", "\n", '='), array(' ', ' ', '_'), (string)$key);
    $name = ($prefix === '') ? $key : $prefix.'['.$key.']';
    if (preg_match('/pass|(?:^|\[)(?:pw|token|sec)(?:\]|$)/i', $name)) {
      $lines .= $name." => ***\r\n";
    } elseif (is_array($value)) {
      $lines .= cao_log_lines($value, $name);
    } elseif (is_scalar($value)) {
      $lines .= $name.' => '.str_replace(array("\r", "\n"), array(' ', ' '), (string)$value)."\r\n";
    }
  }
  return $lines;
}

function cao_log_output($data)
{
  $data = preg_replace('/^([^\r\n=]*(?:pass|\bpw\b|\btoken\b|\bsec\b)[^\r\n=]*) => [^\r\n]*/mi', '$1 => ***', (string)$data);
  return htmlspecialchars($data, ENT_QUOTES | (defined('ENT_SUBSTITUTE') ? constant('ENT_SUBSTITUTE') : 0), CHARSET);
}

function cao_image_type($name, $temp_file, $accept_svg = false)
{
  if (!is_string($name) || !is_string($temp_file) || $name !== basename($name)
      || strpos($name, '\\') !== false || strpos($name, "\0") !== false) {
    return false;
  }
  $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
  if ($extension === 'svg' && $accept_svg && function_exists('finfo_open')) {
    $fileinfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($fileinfo !== false) {
      $mime = finfo_file($fileinfo, $temp_file);
      finfo_close($fileinfo);
      return $mime === 'image/svg+xml' ? $mime : false;
    }
    return false;
  }
  $types = array(
    'jpg' => IMAGETYPE_JPEG, 'jpeg' => IMAGETYPE_JPEG, 'jpe' => IMAGETYPE_JPEG,
    'gif' => IMAGETYPE_GIF, 'png' => IMAGETYPE_PNG, 'bmp' => IMAGETYPE_BMP,
    'tif' => array(IMAGETYPE_TIFF_II, IMAGETYPE_TIFF_MM),
    'tiff' => array(IMAGETYPE_TIFF_II, IMAGETYPE_TIFF_MM),
  );
  if (!isset($types[$extension])) {
    return false;
  }
  $details = @getimagesize($temp_file);
  return (is_array($details) && in_array($details[2], (array)$types[$extension], true))
         ? $details['mime'] : false;
}

function cao_upload_image($key, $destination, $extensions = null, $mime_types = null)
{
  if (!isset($_FILES[$key]) || !is_array($_FILES[$key])) {
    return false;
  }
  $file = $_FILES[$key];
  if (!isset($file['name'], $file['tmp_name'], $file['error'])
      || $file['error'] !== UPLOAD_ERR_OK || !is_string($file['tmp_name'])
      || !is_uploaded_file($file['tmp_name'])) {
    return false;
  }
  if (!is_array($extensions)) {
    $extensions = array('jpg', 'jpeg', 'jpe', 'gif', 'png', 'bmp', 'tif', 'tiff');
  }
  $mime = cao_image_type($file['name'], $file['tmp_name'], in_array('svg', $extensions, true));
  if ($mime === false) {
    return false;
  }
  // The historical upload class accepts extensions. Newer classes also take MIME types.
  $_FILES[$key]['type'] = $mime;
  if ($mime_types === null) {
    // BOF - Shop < 3.0.0: CAO replaces an existing file with the same name.
    $filename = $file['name'];
    if (!is_dir($destination) || !@move_uploaded_file($file['tmp_name'], $destination.$filename)) {
      return false;
    }
    @chmod($destination.$filename, 0644);
    return (object)array('filename' => $filename);
    // EOF - Shop < 3.0.0
  }
  $upload = xtc_try_upload($key, $destination, '644', $extensions, $mime_types);
  return ($upload && !is_uploaded_file($file['tmp_name'])) ? $upload : false;
}
