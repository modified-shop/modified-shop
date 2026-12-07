<?php
/* -----------------------------------------------------------------------------------------
   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  function xtc_read_session_fields($data, $fields) {
    $values = array();
    if (!is_string($data) || $data === '') {
      return $values;
    }

    $offset = 0;
    $length = strlen($data);
    $format = ini_get('session.serialize_handler');
    $legacy_undefined = version_compare(PHP_VERSION, '7.2.0', '<');

    if ($format === 'php_serialize') {
      if ($data[0] !== 'a' || !xtc_read_session_value($data, $offset, $fields, $values, 0) || $offset !== $length) {
        return array();
      }

      return $values;
    }

    while ($offset < $length) {
      if ($format === 'php_binary') {
        $size = ord($data[$offset++]);
        $undefined = ($size & 128) !== 0;
        $size &= 127;
        if ($size > $length - $offset) {
          return array();
        }
        $key = substr($data, $offset, $size);
        $offset += $size;
      } else {
        $separator = strpos($data, '|', $offset);
        if ($separator === false) {
          return array();
        }
        $undefined = ($legacy_undefined && $data[$offset] === '!');
        $key = substr($data, $offset, $separator - $offset);
        $offset = $separator + 1;
      }

      if ($undefined) {
        continue;
      }

      $field = isset($fields[$key]) ? $fields[$key] : false;
      if (!xtc_read_session_value($data, $offset, $field, $value, 0)) {
        return array();
      }
      if ($field !== false) {
        $values[$key] = $value;
      }
    }

    return $values;
  }

  // Walk PHP's serialization format without instantiating any stored objects or following references.
  // BOF - 1.06 through 3.3.0: read only the fields needed by the shop on all supported PHP versions.
  function xtc_read_session_value($data, &$offset, $fields, &$value, $depth) {
    $value = null;
    $length = strlen($data);
    if ($depth > 64 || $offset >= $length) {
      return false;
    }

    if (preg_match('/\G(?:N;|([bidrR]):([^;]*);)/', $data, $match, 0, $offset)) {
      $offset += strlen($match[0]);
      if (isset($match[1])) {
        switch ($match[1]) {
          case 'b':
            if ($match[2] !== '0' && $match[2] !== '1') {
              return false;
            }
            $value = ($match[2] === '1');
            break;
          case 'i':
            if (!preg_match('/^-?[0-9]+\z/', $match[2])) {
              return false;
            }
            $value = (int)$match[2];
            break;
          case 'd':
            if (!is_numeric($match[2]) && !in_array($match[2], array('INF', '-INF', 'NAN'), true)) {
              return false;
            }
            $value = is_numeric($match[2]) ? (float)$match[2] : null;
            break;
          default:
            return (bool)preg_match('/^[1-9][0-9]*\z/', $match[2]);
        }
      }

      return true;
    }

    // Serialized strings and class names carry a byte count and may contain delimiters.
    $type = $data[$offset];
    if (strpos('sEOC', $type) !== false) {
      if (!preg_match('/\G[sEOC]:([0-9]+):"/', $data, $match, 0, $offset)) {
        return false;
      }
      $offset += strlen($match[0]);
      $size = (int)$match[1];
      if ($size >= $length - $offset || $data[$offset + $size] !== '"') {
        return false;
      }
      if ($type === 's' && $fields !== false) {
        $value = substr($data, $offset, $size);
      }
      $offset += $size + 1;
      if ($type === 's' || $type === 'E') {
        return ($offset < $length && $data[$offset++] === ';');
      }
    }

    if (!preg_match(($type === 'a' ? '/\Ga:([0-9]+):\{/' : '/\G:([0-9]+):\{/'), $data, $match, 0, $offset)
        || strpos('aOC', $type) === false) {
      return false;
    }

    $offset += strlen($match[0]);
    $size = (int)$match[1];
    if ($type === 'C') {
      if ($size >= $length - $offset) {
        return false;
      }
      $offset += $size;
    } else {
      if ($size > ($length - $offset) / 4) {
        return false;
      }

      if (is_array($fields)) {
        $value = array();
      }
      for ($i = 0; $i < $size; $i++) {
        if (!xtc_read_session_value($data, $offset, true, $key, $depth + 1) || (!is_string($key) && !is_int($key))) {
          return false;
        }
        $field = false;
        if (is_array($fields)) {
          $field = isset($fields[$key]) ? $fields[$key] : (isset($fields['*']) ? $fields['*'] : false);
        }
        if (!xtc_read_session_value($data, $offset, $field, $entry, $depth + 1)) {
          return false;
        }
        if ($field !== false) {
          $value[$key] = $entry;
        }
      }
    }

    return ($offset < $length && $data[$offset++] === '}');
  }
  // EOF - 1.06 through 3.3.0

  function xtc_read_session_cart($session_data) {
    $data = xtc_read_session_fields($session_data, array(
      'currency' => true,
      'customers_status' => array('customers_status_id' => true),
      'cart' => array(
        'contents' => array('*' => array('qty' => true)),
        'total' => true,
      ),
    ));
    if (!isset($data['currency'], $data['customers_status']['customers_status_id'], $data['cart'])
        || !is_string($data['currency']) || !preg_match('/^[a-zA-Z0-9]{3}\z/', $data['currency'])
        || !is_array($data['cart']) || !is_numeric($data['customers_status']['customers_status_id'])) {
      return '';
    }

    $cart = &$data['cart'];
    $cart['contents'] = (isset($cart['contents']) && is_array($cart['contents'])) ? $cart['contents'] : array();
    $cart['total'] = (isset($cart['total']) && is_numeric($cart['total']) && is_finite((float)$cart['total'])) ? $cart['total'] : 0;

    return $data;
  }

  function xtc_read_session_cart_products($contents, $active_only) {
    $products = array();
    $names = array();
    $conditions = $active_only ? " AND p.products_status = '1'".(defined('PRODUCTS_CONDITIONS_P') ? PRODUCTS_CONDITIONS_P : '') : '';
    foreach ($contents as $products_id => $item) {
      if (!isset($item['qty']) || !is_numeric($item['qty']) || !is_finite((float)$item['qty']) || $item['qty'] <= 0
          || !preg_match('/^[0-9]+(?=\{|\z)/', (string)$products_id, $parts)) {
        continue;
      }
      $products_id = (int)$parts[0];
      if (!isset($names[$products_id])) {
        $names[$products_id] = false;
        $query = xtc_db_query("SELECT pd.products_name
                                FROM ".TABLE_PRODUCTS_DESCRIPTION." pd
                                JOIN ".TABLE_PRODUCTS." p ON p.products_id = pd.products_id
                               WHERE p.products_id = '".$products_id."'
                                 AND pd.language_id = '".(int)$_SESSION['languages_id']."'"
                                   .$conditions);
        if ($product = xtc_db_fetch_array($query)) {
          $names[$products_id] = $product['products_name'];
        }
      }
      if ($names[$products_id] !== false) {
        $products[] = array('quantity' => $item['qty'], 'name' => $names[$products_id]);
      }
    }

    return $products;
  }
