<?php
/* modified eCommerce Shopsoftware. Released under the GNU General Public License. */

function xtc_delete_order_download_position($order_id, $position_id, $legacy = false) {
  // The unique position supplies ownership for legacy download rows without an order ID.
  $legacy_order = $legacy ? ' OR opd.orders_id = 0' : '';
  xtc_db_query("DELETE op, opa, opd
                  FROM ".TABLE_ORDERS_PRODUCTS." op
             LEFT JOIN ".TABLE_ORDERS_PRODUCTS_ATTRIBUTES." opa
                       ON opa.orders_products_id = op.orders_products_id
                          AND opa.orders_id = op.orders_id
             LEFT JOIN ".TABLE_ORDERS_PRODUCTS_DOWNLOAD." opd
                       ON opd.orders_products_id = op.orders_products_id
                          AND (opd.orders_id = op.orders_id".$legacy_order.")
                 WHERE op.orders_id = '".(int)$order_id."'
                   AND op.orders_products_id = '".(int)$position_id."'", 'db_link', $deleted);

  return is_array($deleted) && $deleted['success'] && $deleted['affected_rows'] > 0;
}

function xtc_delete_order_download_attribute($order_id, $position_id, $attribute_id, $legacy = false) {
  global $messageStack;

  $legacy_order = $legacy ? ' OR opd.orders_id = 0' : '';
  // The original schema links downloads to a position, without identifying their attribute.
  // Remove its downloads in the same statement only when deleting its last attribute.
  xtc_db_query("DELETE opa, opd
                  FROM ".TABLE_ORDERS_PRODUCTS." op
                  JOIN ".TABLE_ORDERS_PRODUCTS_ATTRIBUTES." opa
                       ON opa.orders_products_id = op.orders_products_id
                          AND opa.orders_id = op.orders_id
             LEFT JOIN ".TABLE_ORDERS_PRODUCTS_ATTRIBUTES." remaining
                       ON remaining.orders_products_id = op.orders_products_id
                          AND remaining.orders_id = op.orders_id
                          AND remaining.orders_products_attributes_id != opa.orders_products_attributes_id
             LEFT JOIN ".TABLE_ORDERS_PRODUCTS_DOWNLOAD." opd
                       ON opd.orders_products_id = op.orders_products_id
                          AND (opd.orders_id = op.orders_id".$legacy_order.")
                          AND remaining.orders_products_attributes_id IS NULL
                 WHERE op.orders_id = '".(int)$order_id."'
                   AND op.orders_products_id = '".(int)$position_id."'
                   AND opa.orders_products_attributes_id = '".(int)$attribute_id."'", 'db_link', $deleted);

  if (!is_array($deleted) || !$deleted['success'] || $deleted['affected_rows'] < 1) {
    return false;
  }

  $downloads = xtc_db_query("SELECT 1
                               FROM ".TABLE_ORDERS_PRODUCTS_DOWNLOAD." opd
                              WHERE opd.orders_products_id = '".(int)$position_id."'
                                AND (opd.orders_id = '".(int)$order_id."'".$legacy_order.")
                              LIMIT 1", 'db_link', $checked);
  if ($downloads !== false && xtc_db_num_rows($downloads) > 0 && is_object($messageStack)) {
    $warning = defined('WARNING_ORDERS_DOWNLOAD_LEFTOVER') ? WARNING_ORDERS_DOWNLOAD_LEFTOVER
             : 'The position still carries downloads. Please check which downloads belong to its remaining attributes.';
    $messageStack->add_session($warning, 'warning');
  }
  return true;
}

function xtc_insert_order_attribute_download($attribute_id, $download) {
  // Only grant the download if the attribute inserted by this edit still belongs to this position.
  $key_column = '';
  $key_value = '';
  if (isset($download['download_key'])) {
    $key_column = ', download_key';
    $key_value = ", '".xtc_db_input($download['download_key'])."'";
  }
  xtc_db_query("INSERT INTO ".TABLE_ORDERS_PRODUCTS_DOWNLOAD."
                     (orders_id, orders_products_id, orders_products_filename, download_maxdays, download_count".$key_column.")
                SELECT opa.orders_id, opa.orders_products_id, '".xtc_db_input($download['orders_products_filename'])."',
                       '".(int)$download['download_maxdays']."', '".(int)$download['download_count']."'".$key_value."
                  FROM ".TABLE_ORDERS_PRODUCTS_ATTRIBUTES." opa
                  JOIN ".TABLE_ORDERS_PRODUCTS." op
                       ON op.orders_products_id = opa.orders_products_id
                          AND op.orders_id = opa.orders_id
                 WHERE opa.orders_products_attributes_id = '".(int)$attribute_id."'
                   AND opa.orders_id = '".(int)$download['orders_id']."'
                   AND opa.orders_products_id = '".(int)$download['orders_products_id']."'");
}
