<?php
// Module installation and activation, shared with the security update.
function security_update_module_shop_version() { return '3.3.1'; }
function security_update_module_manifest($version) {
  if ($version !== security_update_module_shop_version()) throw new Exception('Die Shopversion ist unbekannt.');
  return array(
    'classes' => array(
      'klarna_directbanktransfer' => array('klarna', 'includes/modules/payment/klarna_directbanktransfer.php'),
      'klarna_directdebit' => array('klarna', 'includes/modules/payment/klarna_directdebit.php'),
      'klarna_paylater' => array('klarna', 'includes/modules/payment/klarna_paylater.php'),
      'klarna_paynow' => array('klarna', 'includes/modules/payment/klarna_paynow.php'),
      'klarna_payovertime' => array('klarna', 'includes/modules/payment/klarna_payovertime.php'),
      'mcp_creditcard' => array('micropayment', 'includes/modules/payment/mcp_creditcard.php'),
      'mcp_debit' => array('micropayment', 'includes/modules/payment/mcp_debit.php'),
      'mcp_ebank2pay' => array('micropayment', 'includes/modules/payment/mcp_ebank2pay.php'),
      'mcp_giropay' => array('micropayment', 'includes/modules/payment/mcp_giropay.php'),
      'mcp_paypal' => array('micropayment', 'includes/modules/payment/mcp_paypal.php'),
      'mcp_paysafecard' => array('micropayment', 'includes/modules/payment/mcp_paysafecard.php'),
      'mcp_prepay' => array('micropayment', 'includes/modules/payment/mcp_prepay.php'),
      'mcp_service' => array('micropayment', 'includes/external/micropayment/class.micropayment_method.php'),
      'payone_cc' => array('payone', 'includes/modules/payment/payone_cc.php'),
      'payone_cod' => array('payone', 'includes/modules/payment/payone_cod.php'),
      'payone_elv' => array('payone', 'includes/modules/payment/payone_elv.php'),
      'payone_installment' => array('payone', 'includes/modules/payment/payone_installment.php'),
      'payone_invoice' => array('payone', 'includes/modules/payment/payone_invoice.php'),
      'payone_otrans' => array('payone', 'includes/modules/payment/payone_otrans.php'),
      'payone_paydirekt' => array('payone', 'includes/modules/payment/payone_paydirekt.php'),
      'payone_prepay' => array('payone', 'includes/modules/payment/payone_prepay.php'),
      'payone_wlt' => array('payone', 'includes/modules/payment/payone_wlt.php'),
      'paypal' => array('paypal', 'includes/modules/payment/paypal.php'),
      'paypalacdc' => array('paypal', 'includes/modules/payment/paypalacdc.php'),
      'paypalapplepay' => array('paypal', 'includes/modules/payment/paypalapplepay.php'),
      'paypalbancontact' => array('paypal', 'includes/modules/payment/paypalbancontact.php'),
      'paypalblik' => array('paypal', 'includes/modules/payment/paypalblik.php'),
      'paypalcard' => array('paypal', 'includes/modules/payment/paypalcard.php'),
      'paypalcart' => array('paypal', 'includes/modules/payment/paypalcart.php'),
      'paypalclassic' => array('paypal', 'includes/modules/payment/paypalclassic.php'),
      'paypaleps' => array('paypal', 'includes/modules/payment/paypaleps.php'),
      'paypalexpress' => array('paypal', 'includes/modules/payment/paypalexpress.php'),
      'paypalgooglepay' => array('paypal', 'includes/modules/payment/paypalgooglepay.php'),
      'paypalideal' => array('paypal', 'includes/modules/payment/paypalideal.php'),
      'paypallink' => array('paypal', 'includes/modules/payment/paypallink.php'),
      'paypalmybank' => array('paypal', 'includes/modules/payment/paypalmybank.php'),
      'paypalplus' => array('paypal', 'includes/modules/payment/paypalplus.php'),
      'paypalpluslink' => array('paypal', 'includes/modules/payment/paypalpluslink.php'),
      'paypalprzelewy' => array('paypal', 'includes/modules/payment/paypalprzelewy.php'),
      'paypalpui' => array('paypal', 'includes/modules/payment/paypalpui.php'),
      'paypalsepa' => array('paypal', 'includes/modules/payment/paypalsepa.php'),
      'paypalsubscription' => array('paypal', 'includes/modules/payment/paypalsubscription.php'),
      'paypaltrustly' => array('paypal', 'includes/modules/payment/paypaltrustly.php'),
      'shipcloud' => array('shipcloud', 'admin/includes/modules/system/shipcloud.php'),
      'zettle_categories' => array('zettle', 'admin/includes/modules/categories/zettle_categories.php'),
    ),
    'base' => array(
      'klarna' => array(
        'includes/external/klarna/classes/KlarnaPaymentBase.php',
        'includes/external/klarna/classes/KlarnaPayment.php',
        'callback/klarna/notification.php',
      ),
      'micropayment' => array(
        'includes/external/micropayment/class.micropayment_method.php',
        'includes/external/micropayment/class.micropayment_helper.php',
        'callback/micropayment/notification.php',
        'callback/micropayment/cleanup.php',
      ),
      'payone' => array(
        'includes/external/payone/classes/PayoneModified.php',
        'includes/external/payone/classes/PayonePayment.php',
        'includes/external/payone/install/payone_install.php',
        'callback/payone/payone_callback.php',
      ),
      'paypal' => array(
        'includes/external/paypal/classes/PayPalPaymentBase.php',
        'includes/external/paypal/classes/PayPalPayment.php',
        'includes/external/paypal/classes/PayPalPaymentV2.php',
      ),
      'shipcloud' => array(
        'callback/shipcloud/callback.php',
      ),
      'zettle' => array(
        'includes/external/paypal/classes/PayPalZettle.php',
        'api/zettle/webhook.php',
      ),
    ),
    'files' => array(
      'admin/includes/modules/categories/zettle_categories.php' => '1253af0952bfe806aa96e87deb87f71dda1790e8a69713ab2fa898baefa4d250',
      'admin/includes/modules/system/shipcloud.php' => '5f4955c0ec9afa23c60d53042f234f9fbd97f53736b88d0a6a4b266f66c9a6b4',
      'api/zettle/webhook.php' => '7a517f1af6051fd79a646c5e6ed005c0866222c61f49860fac1c9b1bffa8495f',
      'callback/klarna/notification.php' => '8c7f76e3de995de54ccfc2dbb4004fd0ba517d3b21908a491fa53f3c106a537c',
      'callback/micropayment/cleanup.php' => '96d8e2fa3b042a8d75630e0238bb9aeeaa40e577bfd8196cce4610da232d20e0',
      'callback/micropayment/notification.php' => '99034be4237452dcefb0d1685c8347e78eab40a5ede0a0966c3f87a076583425',
      'callback/payone/payone_callback.php' => '6d44ac7d7f6eea204a43594ed1bce18d1a35ba96fee6290d3e8a91973a1e1a3a',
      'callback/shipcloud/callback.php' => '868ac3552cbf0f08138addae24d78b75e942390d06fcaeb6e66ca2c3511d6b47',
      'includes/external/klarna/classes/KlarnaPayment.php' => '82ddb9bcb48f619f8bdcb901de01f7ee8c2de33be5bf36a1109fc420c9f8f22d',
      'includes/external/klarna/classes/KlarnaPaymentBase.php' => '4dce23854012d635c3e09873ab43bb5be4023d351d3afecbe517ed25dc2c8f8b',
      'includes/external/micropayment/class.micropayment_helper.php' => '16f41bfa95045f5c52cc4c04b4c7b1e0813b8fb036d3dd86272e8557c05987d3',
      'includes/external/micropayment/class.micropayment_method.php' => 'c76185785179f838fe92e52ec63490166a668ec8b853b1b354be196cd5c4b2d6',
      'includes/external/payone/classes/PayoneModified.php' => '2c7e2ae2d376d85de49972039224ae6305a279d7b49898917c2e3844dff06fa9',
      'includes/external/payone/classes/PayonePayment.php' => '45ec4d5309daae1ed7e9b170b3d105f8ec240c1e43c535d8d18c30b97d0857dc',
      'includes/external/payone/install/payone_install.php' => '9c1f025e6ccf729aed4a8c58397085f326c22da21ec9e2a59136b14a0447be4c',
      'includes/external/paypal/classes/PayPalPayment.php' => 'a3ebd09f13b7e7df451b41baba3e278e45f4b71a1c5171020af40e3ad981875a',
      'includes/external/paypal/classes/PayPalPaymentBase.php' => '73136e6808a1ff7be17dc7a906da1db45e1b60b401047670ee8dad437dfd999b',
      'includes/external/paypal/classes/PayPalPaymentV2.php' => '3c5539fcf7067d470812d3b69991fa1b08092c76abd5fef48e4dc28fd65c072c',
      'includes/external/paypal/classes/PayPalZettle.php' => '250510997a084a2eaa81a25f4b94ba46e9a425aafe2f313defe42d6e6fd93f14',
      'includes/modules/payment/klarna_directbanktransfer.php' => '32f02cdcae97bc4c3bfbba19e9fc2c8d6ee3760914d6a05a00d4b544d33adde4',
      'includes/modules/payment/klarna_directdebit.php' => '92c1dedeb0a6534bb501539e344a1e718618e8b5f4bd6efd9182dfe870742bcc',
      'includes/modules/payment/klarna_paylater.php' => 'ef9f1a82f5b61db2dae78384a508eb4694291e3440de0b716a01546dd1a7c472',
      'includes/modules/payment/klarna_paynow.php' => 'af537798e93de4e282b050cd653db20c98554704e8a63db9ec601919ea18cf3e',
      'includes/modules/payment/klarna_payovertime.php' => '09f87fef9088d6af7a385142321d2451154bc81ca9c45b237860971960298409',
      'includes/modules/payment/mcp_creditcard.php' => '1b02cf65935460972562cfdbacb8a1c043e885a0df0f6b9ff571524f65239238',
      'includes/modules/payment/mcp_debit.php' => 'a025479436e33282a62b05c97f077b7b31f531a7b7202eda7fb481fd055cabce',
      'includes/modules/payment/mcp_ebank2pay.php' => '8cce2886c1a5ec9bac8b40cd06c163d9ef8ecdfdca76f8bfa8bbd67f84e59469',
      'includes/modules/payment/mcp_giropay.php' => '14612096b365b5b63d43ef6c1e785935a644eb73ed389d366cba6742db703d56',
      'includes/modules/payment/mcp_paypal.php' => 'b0070202a56f8709609b6fcf7ce1a02fe7cb9cb0ffde6e9afc643d31058d8fa7',
      'includes/modules/payment/mcp_paysafecard.php' => 'c9c7cda29c7056438edc6322bd5fd2c43c28f3cc42932fd969888db20c0afcf6',
      'includes/modules/payment/mcp_prepay.php' => '12030bf0b47606b4f16c55e54e0a0bdb3162f50b7b4c1192a1f799cb5f8635d0',
      'includes/modules/payment/payone_cc.php' => 'be01ddb1ee366c62a0edd1cb6ea0831b4b6ba97b7bfa7ab62485635bd99717c7',
      'includes/modules/payment/payone_cod.php' => '96af0e7d6196ebe6bd433f1a6ebbe789e500267468ac89a2c900ee7a59832eaa',
      'includes/modules/payment/payone_elv.php' => 'e0f50bdd7cfe52c13379c3db52cd0fdb0d7c136be70b364955879df9171731a9',
      'includes/modules/payment/payone_installment.php' => '30660184046a71159f21c762dddcdb38f483e49bfa0a359fee3895833eb19508',
      'includes/modules/payment/payone_invoice.php' => '05bf5db53da8901fbb5e49857f104d9251ab1ed05a85fdd93bfbe2213bcbf0b0',
      'includes/modules/payment/payone_otrans.php' => '7150ef04456731e760e8c70cfe86e99c29fd16f2f32b239651b780e9b310ed27',
      'includes/modules/payment/payone_paydirekt.php' => '43a89c55b2b012ecc35fede72cf73399fe554c9f2b46d5df929580b67b250079',
      'includes/modules/payment/payone_prepay.php' => 'c0613d52c8e293596956c90b01f1c393d742177fdaeb25e9c2b62c77c95eaffb',
      'includes/modules/payment/payone_wlt.php' => 'ec43eb95e2508d72dcfb8551fb31ebdcaf9a50baf8cc7348748398dc3a6813c4',
      'includes/modules/payment/paypal.php' => 'add397e18f471760d8ef8d26fe2b58d8981de548e041c97e96bec557e4c44953',
      'includes/modules/payment/paypalacdc.php' => 'e1dfb0cb2a0f210f2826121310ae7a7c367bb23389ba0b421ff6b29047910444',
      'includes/modules/payment/paypalapplepay.php' => '6626cb072fb134d07cdcc68c18e5d824094bbb3a87eb2758a4abe6ac637cd99a',
      'includes/modules/payment/paypalbancontact.php' => 'f08c3540d4120fdc9de258ae3b7ecaf076bea7e1d2d04eee9db1a2ab259ccff2',
      'includes/modules/payment/paypalblik.php' => '6c2303b47138722a62748c11dffb19b8c0598a915e80f336f9f493400e88ead7',
      'includes/modules/payment/paypalcard.php' => 'dd90b28d06f0a34638709cd584d4f0b279c99ab55d1076d542f7e9653961a49f',
      'includes/modules/payment/paypalcart.php' => 'f59b738c82e9d4dfb90cea9220020d02e3049dbc4a40675a150ded391a8e9741',
      'includes/modules/payment/paypalclassic.php' => '00ecda7172c201bc4a80ac253df1267dda543d22c28dd379be58848ee99edbbd',
      'includes/modules/payment/paypaleps.php' => '990567a01c20f37ec693bb211f213ec94771f5ece647d28f60d7ac2d390cb97d',
      'includes/modules/payment/paypalexpress.php' => 'd17087f4fb8c7f950996340fdf415767d64bf93722eb7f7ed1eb590816e88427',
      'includes/modules/payment/paypalgooglepay.php' => 'cee43984ee37d3d27a7ecfb44e714d5d08401f2181c9142b5a11350780ef370b',
      'includes/modules/payment/paypalideal.php' => 'e2384338aef917ef40fea830306028f01c10b2e3dce6cacbea9893bf429b7de9',
      'includes/modules/payment/paypallink.php' => '3a43cace46857aba20eeecfb5a5e6004c0bb402a82903052f5c494511ade60a6',
      'includes/modules/payment/paypalmybank.php' => 'fb9551a780bcbd6916ebbc95c356ae1424358bba291ee69b903b01c66fdad158',
      'includes/modules/payment/paypalplus.php' => '17a74c29d42b10d8413ba9489c3e7da08c6cd9a35ca5764f9716d5384412d60d',
      'includes/modules/payment/paypalpluslink.php' => 'db024becca73d795cad55bb4434695031769727112fa3205a63101f44a4c0bb1',
      'includes/modules/payment/paypalprzelewy.php' => 'b046099723e4eff3bc6b77afaae592244aa2a152b796324317d3e113271e4226',
      'includes/modules/payment/paypalpui.php' => '16a72327722517c4c3bb08db30a0e2adc9a24fec8ae5f05584e6207fc19294cf',
      'includes/modules/payment/paypalsepa.php' => '7b29bbb4a7981fd301f04b49144fea98f9ddda884b083daebe660b1d2154d2eb',
      'includes/modules/payment/paypalsubscription.php' => '564d65254e616021aaa605c87e92781922077d0d61a3797e1a3af90e7df6fec1',
      'includes/modules/payment/paypaltrustly.php' => '71b655405a915685cd1713b744259f8d43a11a395d989e1041c3c86d071d1bcd',
    ),
  );
}
function security_update_file_path_ok($relative) {
  if (!is_string($relative) || $relative === '' || preg_match('/[\x00-\x1f\x7f:|]/', $relative) || strpos($relative, chr(92)) !== false) return false;
  foreach (explode('/', $relative) as $part) {
    if ($part === '' || $part === '.' || $part === '..' || $part === '.DS_Store' || $part === '__MACOSX' || strpos($part, '._') === 0) return false;
  }
  return true;
}

function security_update_file_path_stat($root, $relative) {
  if (!security_update_file_path_ok($relative)) return false;
  clearstatcache();
  $parts = explode('/', $relative);
  $last = count($parts) - 1;
  $path = $root;
  foreach ($parts as $index => $part) {
    $path .= '/' . $part;
    $status = @lstat($path);
    if ($status === false) return null;
    $type = $status['mode'] & 0170000;
    if ($index !== $last && $type !== 0040000) return false;
  }
  if ($type !== 0100000 || $status['nlink'] != 1) return false;
  return $status;
}

function security_update_file_same_stat($first, $second) {
  if (!is_array($first) || !is_array($second)) return false;
  foreach (array('dev', 'ino', 'mode', 'nlink', 'size', 'mtime', 'ctime') as $field) {
    if ($first[$field] !== $second[$field]) return false;
  }
  return true;
}

function security_update_file_read($root, $relative, $limit = 8388608) {
  $before = security_update_file_path_stat($root, $relative);
  if (!is_array($before)) return $before;
  if ($before['size'] < 0 || $before['size'] > $limit) return false;
  $size = $before['size'];
  $fp = @fopen($root . '/' . $relative, 'rb');
  if (!$fp) return false;
  if (!security_update_file_same_stat($before, @fstat($fp))) {
    fclose($fp);
    return false;
  }

  $data = '';
  while (strlen($data) <= $size) {
    $chunk = @fread($fp, min(65536, $size + 1 - strlen($data)));
    if ($chunk === false || $chunk === '') break;
    $data .= $chunk;
  }
  $opened = @fstat($fp);
  fclose($fp);
  if (strlen($data) !== $size || !security_update_file_same_stat($before, $opened)
      || !security_update_file_same_stat($before, security_update_file_path_stat($root, $relative))) return false;
  return array('body' => $data, 'mtime' => $before['mtime'], 'dev' => $before['dev'], 'ino' => $before['ino']);
}

function security_update_module_class_key($key) {
  if ($key === 'MODULE_SHIPCLOUD_STATUS') return 'shipcloud';
  if ($key === 'MODULE_CATEGORIES_ZETTLE_CATEGORIES_STATUS') return 'zettle_categories';
  if (preg_match('/^MODULE_PAYMENT_([A-Z0-9_]+)_STATUS$/D', $key, $matches)) return strtolower($matches[1]);
  return '';
}
function security_update_module_family($class) {
  foreach (array('paypal'=>'paypal', 'klarna'=>'klarna', 'mcp_'=>'micropayment', 'payone'=>'payone',
                 'zettle'=>'zettle', 'shipcloud'=>'shipcloud') as $prefix=>$family) {
    if (strpos($class, $prefix) === 0) return $family;
  }
  return '';
}
function security_update_module_read($path) {
  $root = realpath(DIR_FS_CATALOG);
  if ($root === false) return false;
  $base = rtrim($root, '/');
  if (strpos($path, 'admin/') === 0) {
    if (defined('DIR_FS_ADMIN')) {
      $base = rtrim(DIR_FS_ADMIN, '/');
    } elseif (defined('DIR_ADMIN')) {
      $base = rtrim(DIR_FS_CATALOG, '/') . '/' . trim(DIR_ADMIN, '/');
    } else {
      $base = dirname($_SERVER['SCRIPT_FILENAME']);
    }
    $catalog = rtrim(DIR_FS_CATALOG, '/') . '/';
    $document = defined('DIR_FS_DOCUMENT_ROOT') ? rtrim(DIR_FS_DOCUMENT_ROOT, '/') . '/' : $catalog;
    // Resolve only the configured shop prefix. Keep the admin and module paths exact.
    foreach (array_unique(array($catalog, $document)) as $prefix) {
      if (strpos($base, $prefix) === 0 && realpath($prefix) === $root) {
        $base = rtrim($root, '/') . substr($base, strlen($prefix) - 1);
        break;
      }
    }
    $path = substr($path, 6);
  }
  $name = $base . '/' . $path;
  if (strpos($name, $root . '/') === 0) {
    $relative = substr($name, strlen($root) + 1);
    $read = security_update_file_read($root, $relative, 2097152);
  } else {
    // A configured, relocated admin directory must itself be a real directory.
    if (realpath($base) !== $base) return false;
    $relative = $name;
    if (substr($name, 0, 1) !== '/') return false;
    $read = security_update_file_read('', substr($name, 1), 2097152);
  }
  if (!is_array($read)) return false;
  return array('path'=>$relative, 'actual'=>hash('sha256', $read['body']),
               'normalized'=>hash('sha256', str_replace("\r\n", "\n", $read['body'])));
}
function security_update_module_paths($info, $family, $classes) {
  if (!isset($info['base'][$family])) return false;
  $paths = $info['base'][$family];
  foreach ($classes as $class) {
    if (!isset($info['classes'][$class]) || $info['classes'][$class][0] !== $family) return false;
    $paths[] = $info['classes'][$class][1];
  }
  $paths = array_unique($paths);
  sort($paths, SORT_STRING);
  return $paths;
}
// A disabled payment method still owns its tables. Match every installed class and its shared code.
function security_update_module_states($version) {
  $info = security_update_module_manifest($version);
  $states = array_fill_keys(array_keys($info['base']), 'absent');
  $installed = array();
  $status = array();
  $lists = array();
  $rows = security_update_query("SELECT configuration_key, configuration_value FROM " . security_update_mt('configuration') .
                                " WHERE RIGHT(configuration_key,7)='_STATUS' OR configuration_key IN
                                  ('MODULE_PAYMENT_INSTALLED','MODULE_CATEGORIES_INSTALLED','MODULE_EXPORT_INSTALLED','MODULE_SYSTEM_INSTALLED')");
  while ($row = security_update_row($rows)) {
    $key = strtoupper($row['configuration_key']);
    $value = $row['configuration_value'];
    $classes = array();
    if (substr($key, -10) === '_INSTALLED') {
      foreach (explode(';', (string)$value) as $file) {
        if (substr($file, -4) === '.php') $classes[] = strtolower(substr($file, 0, -4));
      }
      if (isset($lists[$key])) {
        // The module manager cannot choose reliably between two installed-module lists.
        foreach (array_merge($lists[$key], $classes) as $class) {
          $family = security_update_module_family($class);
          if (isset($states[$family])) $states[$family] = 'unknown';
        }
      }
      $lists[$key] = $classes;
    } else {
      $class = security_update_module_class_key($key);
      $family = security_update_module_family($class);
      if (!isset($states[$family])) continue;
      if (isset($status[$class]) || !is_string($value) || !in_array(strtolower($value), array('0','1','true','false'), true)) {
        $states[$family] = 'unknown';
      }
      $status[$class] = true;
      $classes[] = $class;
    }
    foreach ($classes as $class) {
      $family = security_update_module_family($class);
      if (!isset($states[$family])) continue;
      if (isset($info['classes'][$class])) {
        $installed[$family][$class] = $class;
      } else {
        $states[$family] = 'unknown';
      }
    }
  }
  // The standalone PAYONE configuration page can install the schema before the first payment method.
  if (!isset($installed['payone']) && security_update_mone("SELECT 1 FROM information_schema.TABLES
      WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=" . security_update_mq(security_update_table('payone_config')))) {
    $installed['payone'] = array();
  }
  foreach ($installed as $family=>$classes) {
    if ($states[$family] === 'unknown') continue;
    $states[$family] = 'installed';
    // The shared Micropayment service has no separate payment class in this version.
    if ($family === 'micropayment' && count($classes) > 1) unset($classes['mcp_service']);
    $files = array();
    foreach ($classes ?: array('') as $class) {
      $snapshot = security_update_module_snapshot($version, $info, $family, $class, $files);
      if (!$snapshot) {
        $states[$family] = 'unknown';
        break;
      }
      if ($snapshot['different']) {
        try {
          $approved = security_update_review_row(security_update_review_key($family, $class));
        } catch (Exception $e) { $approved = ''; }
        if ($approved !== $snapshot['digest']) {
          $states[$family] = 'unknown';
          break;
        }
      }
    }
  }
  return $states;
}
function security_update_module_snapshot($version, $info, $module, $class, &$reads = array()) {
  $paths = security_update_module_paths($info, $module, $class === '' ? array() : array($class));
  if ($paths === false) return false;
  $files = array();
  $different = array();
  foreach ($paths as $path) {
    if (!array_key_exists($path, $reads)) $reads[$path] = security_update_module_read($path);
    $read = $reads[$path];
    if (!$read) return false;
    $files[$path] = array($read['path'], $info['files'][$path], $read['actual']);
    if ($read['normalized'] !== $info['files'][$path]) $different[] = $files[$path];
  }
  $digest = hash('sha256', serialize(array('2026-12-04', $version, $module, $class, $files)));
  return array('digest'=>$digest, 'different'=>$different);
}
function security_update_review_table($create) {
  $config = security_update_table('configuration');
  $name = 'security_module_file_reviews';
  if ($config !== 'configuration') $name .= '_' . substr(hash('sha256', $config), 0, 24);
  if (security_update_table($name) !== $name) throw new Exception('Die Zuordnung der Nachweistabelle ist nicht eindeutig.');
  $table = security_update_ident($name);
  $label = 'modified shop module file reviews 2026-12-04';
  $row = security_update_mone('SELECT TABLE_TYPE,TABLE_COMMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=' . security_update_mq($name));
  if (!$row) {
    if (!$create) return false;
    security_update_query('CREATE TABLE ' . $table . ' (review_scope VARBINARY(64) NOT NULL PRIMARY KEY, file_digest VARBINARY(64) NOT NULL) COMMENT=' . security_update_mq($label));
    return security_update_review_table(false);
  }
  $plan = security_update_mstart();
  $schema = security_update_mtable($plan, $name, false);
  if ($row['TABLE_TYPE'] !== 'BASE TABLE' || $row['TABLE_COMMENT'] !== $label || !$schema || $plan['blockers'] ||
      count($schema['cols']) !== 2 || !isset($schema['cols']['review_scope'], $schema['cols']['file_digest']) ||
      !security_update_mmatches($schema['cols']['review_scope'], 'varbinary(64) not null') ||
      !security_update_mmatches($schema['cols']['file_digest'], 'varbinary(64) not null') ||
      $schema['keys'] !== array('PRIMARY'=>array(true, array('review_scope')))) {
    throw new Exception('Die Tabelle für Dateinachweise hat eine unerwartete Struktur.');
  }
  return $table;
}
function security_update_review_row($key) {
  $table = security_update_review_table(false);
  if ($table === false) return '';
  $rows = security_update_query('SELECT file_digest FROM ' . $table . ' WHERE review_scope=' . security_update_mq($key) . ' LIMIT 2');
  $row = security_update_row($rows);
  if (!$row) return '';
  if (security_update_row($rows) || !is_string($row['file_digest']) || !preg_match('/^[a-f0-9]{64}$/D', $row['file_digest'])) {
    throw new Exception('Der gespeicherte Dateinachweis ist nicht eindeutig.');
  }
  return $row['file_digest'];
}
function security_update_review_key($module, $class) {
  return hash('sha256', serialize(array(realpath(DIR_FS_CATALOG), security_update_table('configuration'), $module, $class)));
}
function security_update_review_status($class) {
  if ($class === '') {
    // The independent PAYONE setup page has no payment method status.
    $row = security_update_mone("SELECT COUNT(*) AS n FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='payone_config'");
    return (string)$row['n'];
  }
  $key = $class === 'shipcloud' ? 'MODULE_SHIPCLOUD_STATUS' : ($class === 'zettle_categories' ?
    'MODULE_CATEGORIES_ZETTLE_CATEGORIES_STATUS' : 'MODULE_PAYMENT_' . strtoupper($class) . '_STATUS');
  $rows = security_update_query('SELECT configuration_value FROM ' . security_update_mt('configuration') .
                               ' WHERE configuration_key=' . security_update_mq($key) . ' LIMIT 2');
  $row = security_update_row($rows);
  if (!$row) return 'absent';
  $value = $row['configuration_value'];
  if (security_update_row($rows) || !is_string($value) || !in_array(strtolower($value), array('0','1','true','false'), true)) {
    throw new Exception('Der gespeicherte Modulstatus ist nicht eindeutig.');
  }
  return $value;
}
function security_update_review_html($value) {
  return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
function security_update_review_page($title, $conflict) {
  if (!headers_sent()) {
    if ($conflict) header('HTTP/1.1 409 Conflict');
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
  }
  echo '<!doctype html><html lang="de"><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . $title . '</title>';
  echo '<style>body{font:1rem/1.5 system-ui,sans-serif;max-width:48rem;margin:1.5rem auto;padding:0 1rem}li{margin:.75rem 0}code{overflow-wrap:anywhere;word-break:break-all}button{font:inherit;padding:.45em .85em}</style><h1>' . $title . '</h1>';
}
function security_update_review_offer($version, $module, $class, $snapshot, $prior) {
  if (!defined('SECURITY_UPDATE_MODULE_PAGE') || empty($_SESSION['customer_id']) ||
      !isset($_SESSION['customers_status']['customers_status_id']) || (string)$_SESSION['customers_status']['customers_status_id'] !== '0') {
    security_update_module_stop($module, 'Der Modulstand weicht von den Originaldateien ab. Prüfe die Dateien und schließe die Installation oder Aktivierung in der Modulverwaltung ab.');
  }
  require_once(DIR_FS_INC . 'admin_write_guard.inc.php');
  $field = admin_write_token_field();
  if ($field === '') security_update_module_stop($module, 'Der Prüfvorgang konnte nicht gestartet werden.');
  $page = SECURITY_UPDATE_MODULE_PAGE;
  $set = isset($_GET['set']) && is_string($_GET['set']) && preg_match('/^[a-z_]{1,32}$/D', $_GET['set']) ? $_GET['set'] : '';
  $pending = array('page'=>$page, 'owner'=>(string)$_SESSION['customer_id'], 'version'=>$version, 'module'=>$module,
                   'class'=>$class, 'set'=>$set, 'digest'=>$snapshot['digest'], 'prior'=>$prior, 'status'=>security_update_review_status($class));
  $id = hash('sha256', serialize($pending));
  $_SESSION['security_module_review'] = $pending;
  security_update_review_page('Moduldateien prüfen', true);
  echo '<p>' . security_update_review_html(strtoupper($module) . ' · Shopversion ' . $version) . '</p>';
  echo '<p>Vergleiche jede aufgeführte Datei mit der Originaldatei aus dem vollständigen Shop-Paket für Version ' . security_update_review_html($version) . '. Übernimm fehlende Sicherheitsänderungen und starte die Prüfung nach jeder Korrektur neu.</p><ul>';
  foreach ($snapshot['different'] as $file) {
    echo '<li><code>' . security_update_review_html($file[0]) . '</code><details><summary>SHA-256 anzeigen</summary><p>Shopdatei: <code>' .
      $file[2] . '</code></p><p>Vergleichsfassung (Zeilenenden LF): <code>' . $file[1] . '</code></p></details></li>';
  }
  echo '</ul><form method="post" action="' . $page . '?action=security_module_review">' . $field;
  if (defined('CSRF_TOKEN_SYSTEM') && CSRF_TOKEN_SYSTEM == 'true' && isset($_SESSION['CSRFName'], $_SESSION['CSRFToken'])) {
    echo '<input type="hidden" name="' . security_update_review_html($_SESSION['CSRFName']) . '" value="' . security_update_review_html($_SESSION['CSRFToken']) . '">';
  }
  echo '<input type="hidden" name="security_module_request" value="' . $id . '">';
  echo '<p><label><input type="checkbox" required name="security_module_compared" value="1"> Ich habe jede aufgeführte Datei manuell verglichen und die erforderlichen Sicherheitsänderungen geprüft.</label></p>';
  echo '<button type="submit">Dateistand bestätigen</button></form></html>';
  exit;
}
function security_update_review_confirm() {
  require_once(DIR_FS_INC . 'admin_write_guard.inc.php');
  admin_write_require_token();
  $allowed = array('admin_write_token', 'security_module_request', 'security_module_compared');
  if (defined('CSRF_TOKEN_SYSTEM') && CSRF_TOKEN_SYSTEM == 'true') {
    if (!isset($_SESSION['CSRFName'], $_SESSION['CSRFToken'], $_POST[$_SESSION['CSRFName']]) ||
        $_POST[$_SESSION['CSRFName']] !== $_SESSION['CSRFToken']) admin_write_reject();
    $allowed[] = $_SESSION['CSRFName'];
  }
  if (array_diff(array_keys($_GET), array('action')) || array_diff(array_keys($_POST), $allowed) || !empty($_FILES) ||
      !isset($_POST['security_module_compared'], $_POST['security_module_request'], $_SESSION['security_module_review']) ||
      $_POST['security_module_compared'] !== '1') admin_write_reject();
  $p = $_SESSION['security_module_review'];
  if ($p['page'] !== SECURITY_UPDATE_MODULE_PAGE || $p['owner'] !== (string)$_SESSION['customer_id'] ||
      $p['version'] !== security_update_module_shop_version() || hash('sha256', serialize($p)) !== $_POST['security_module_request']) admin_write_reject();
  unset($_SESSION['security_module_review']);
  $module = $p['module'];
  $ok = false;
  try {
    $db = security_update_mone('SELECT DATABASE() AS db_name');
    $lock = security_update_mq('modified_sec_20261204_' . md5($db['db_name'] . '/' . security_update_table('configuration')));
    $acquired = security_update_mone('SELECT GET_LOCK(' . $lock . ',0) AS ok');
    if (!$acquired || $acquired['ok'] != 1) security_update_module_stop($module, 'Eine andere Datenbankaktualisierung ist aktiv. Starte den Vorgang erneut.');
    $key = security_update_review_key($module, $p['class']);
    $current = security_update_review_row($key);
    $snapshot = security_update_module_snapshot($p['version'], security_update_module_manifest($p['version']), $module, $p['class']);
    if ($snapshot && $snapshot['different'] && $snapshot['digest'] === $p['digest'] &&
        security_update_review_status($p['class']) === $p['status'] && ($current === $p['prior'] || $current === $p['digest'])) {
      $table = security_update_review_table(true);
      if ($table === false) throw new Exception('Die Tabelle für Dateinachweise fehlt.');
      if ($current === '') {
        security_update_query('INSERT INTO ' . $table . ' (review_scope,file_digest) VALUES (' . security_update_mq($key) . ',' . security_update_mq($p['digest']) . ')');
      } elseif ($current !== $p['digest']) {
        security_update_query('UPDATE ' . $table . ' SET file_digest=' . security_update_mq($p['digest']) .
                              ' WHERE review_scope=' . security_update_mq($key) . ' AND file_digest=' . security_update_mq($current));
      }
      $ok = security_update_review_row($key) === $p['digest'];
    }
  } catch (Exception $e) { $ok = false; }
  if (isset($acquired) && $acquired && $acquired['ok'] == 1) {
    try { security_update_query('SELECT RELEASE_LOCK(' . $lock . ')'); } catch (Exception $e) { $ok = false; }
  }
  if (!$ok) security_update_module_stop($module, 'Der Dateistand, Modulstatus oder gespeicherte Nachweis konnte nicht bestätigt werden. Starte den Vorgang erneut.');
  security_update_review_page('Dateistand bestätigt', false);
  echo '<p>Starte die gewünschte Installation, Aktivierung oder Wiederherstellung erneut. Die Modulverwaltung prüft dabei den Dateistand und die Datenbank.</p>';
  $params = array();
  if ($p['set'] !== '') $params[] = 'set=' . rawurlencode($p['set']);
  if ($p['class'] !== '') $params[] = 'module=' . rawurlencode($p['class']);
  echo '<p><a href="' . security_update_review_html($p['page'] . ($params ? '?' . implode('&', $params) : '')) . '">Zur Modulverwaltung</a></p></html>';
  exit;
}
function security_update_query($sql) {
  global $db_link;
  $result = is_object($db_link) && is_a($db_link, 'mysqli')
    ? @mysqli_query($db_link, $sql) : @mysql_query($sql, $db_link);
  if ($result === false) throw new Exception('Datenbankabfrage fehlgeschlagen.');
  return $result;
}
function security_update_row($result) {
  if (is_object($result)) return mysqli_fetch_assoc($result);
  return mysql_fetch_assoc($result);
}
function security_update_escape($value) {
  global $db_link;
  return is_object($db_link) && is_a($db_link, 'mysqli')
    ? mysqli_real_escape_string($db_link, $value) : mysql_real_escape_string($value, $db_link);
}
function security_update_ident($identifier) {
  if (!is_string($identifier) || $identifier === '' || strlen($identifier) > 64 || strpos($identifier,"\0") !== false) {
    throw new Exception('Ungültiger Tabellenname.');
  }
  return '`' . str_replace('`','``',$identifier) . '`';
}
function security_update_table($name) {
  $constant = 'TABLE_' . strtoupper($name);
  return defined($constant) ? constant($constant) : $name;
}
function security_update_module_stop($module, $reason) {
  if (!headers_sent()) {
    header('HTTP/1.1 409 Conflict');
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
  }
  echo '<!doctype html><meta charset="UTF-8"><title>Modul prüfen</title><h1>Modul prüfen</h1><p>';
  echo htmlspecialchars(strtoupper($module) . ': ' . $reason, ENT_QUOTES, 'UTF-8');
  echo '</p><p>Die Aktivierung wurde angehalten. Prüfe den Modulstand und die Tabellen. Kehre anschließend zur Modulverwaltung zurück.</p>';
  exit;
}
function security_update_require_module($module, $installing, $class = '') {
  $version = security_update_module_shop_version();
  $info = security_update_module_manifest($version);
  // Nested installation hooks use the actual class already selected by the module manager.
  if ($class === '' && isset($GLOBALS['security_update_install_class'][$module])) $class = $GLOBALS['security_update_install_class'][$module];
  if ($class === '' && !defined('SECURITY_UPDATE_MODULE_PAGE') && isset($_GET['module']) && is_string($_GET['module']) &&
      isset($info['classes'][$_GET['module']]) && $info['classes'][$_GET['module']][0] === $module) $class = $_GET['module'];
  $snapshot = security_update_module_snapshot($version, $info, $module, $class);
  if (!$snapshot) security_update_module_stop($module, 'Der Modulstand weicht von den geprüften Shopdateien ab. Eine erwartete Datei fehlt oder lässt sich nicht sicher lesen.');
  if ($snapshot['different']) {
    try {
      $prior = security_update_review_row(security_update_review_key($module, $class));
      if ($prior !== $snapshot['digest']) security_update_review_offer($version, $module, $class, $snapshot, $prior);
    } catch (Exception $e) {
      security_update_module_stop($module, 'Der Modulstand weicht von den geprüften Shopdateien ab. Prüfe den gespeicherten Dateinachweis und den Modulstatus.');
    }
  }
  try {
    if ($installing && $module === 'payone') {
      $row = security_update_mone("SELECT COUNT(*) AS n, SUM(TABLE_NAME='payone_config') AS config_present FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND LEFT(TABLE_NAME,7)='payone_'");
      if ($row['n'] && !$row['config_present']) {
        security_update_module_stop($module, 'Ein früherer Tabellenbestand ohne PAYONE-Konfiguration ist vorhanden. Prüfe diese Tabellen vor der Installation.');
      }
    }
    if ($installing) {
      $plan = security_update_mbuild($version, $module, true);
      if ($plan['blockers']) security_update_module_stop($module, implode(' ', $plan['blockers']));
    } else {
      security_update_mlocked($version, $module);
    }
  } catch (Exception $e) {
    security_update_module_stop($module, 'Die Datenbankprüfung ist fehlgeschlagen. ' .
      (strpos($e->getMessage(), 'SQLSTATE') === false && !is_a($e, 'mysqli_sql_exception') ? $e->getMessage() : 'Prüfe die Struktur und Berechtigungen.'));
  }
  return true;
}
function security_update_check_activation($config, $selected = '') {
  $info = security_update_module_manifest(security_update_module_shop_version());
  foreach ($config as $key=>$value) {
    $class = security_update_module_class_key($key);
    if (!isset($info['classes'][$class]) || ($selected !== '' && $selected !== $class)) continue;
    $module = $info['classes'][$class][0];
    if (is_array($value)) security_update_module_stop($module, 'Der neue Modulstatus ist nicht eindeutig.');
    if (!is_string($value) || !in_array(strtolower($value), array('1','true'), true)) continue;
    try {
      $rows = security_update_query('SELECT configuration_value FROM ' . security_update_mt('configuration') .
                                    ' WHERE configuration_key=' . security_update_mq($key) . ' LIMIT 2');
      $row = security_update_row($rows);
      if ($row && (security_update_row($rows) || !is_string($row['configuration_value']) ||
          !in_array(strtolower($row['configuration_value']), array('0','1','false','true'), true))) {
        security_update_module_stop($module, 'Der gespeicherte Modulstatus ist nicht eindeutig.');
      }
      if ($row && $row['configuration_value'] === $value) {
        // Leave the active row alone, including if another administrator disables it during this save.
        unset($config[$key]);
        continue;
      }
    } catch (Exception $e) {
      security_update_module_stop($module, 'Der gespeicherte Modulstatus konnte nicht gelesen werden.');
    }
    security_update_require_module($module, false, $class);
  }
  return $config;
}
function security_update_check_install($class) {
  $info = security_update_module_manifest(security_update_module_shop_version());
  $class = strtolower($class);
  if (isset($info['classes'][$class])) {
    $module = $info['classes'][$class][0];
    $GLOBALS['security_update_install_class'][$module] = $class;
    security_update_require_module($module, true, $class);
  }
}
function security_update_migration_data($version) {
  switch ($version) {
    case '3.3.1':
      return array('create'=>array('payone_transaction_credentials'=>array('ddl'=>'(
  orders_id INT UNSIGNED NOT NULL,
  txid VARCHAR(100) NOT NULL,
  portalid VARCHAR(64) NOT NULL,
  aid VARCHAR(64) NOT NULL,
  credential_hash CHAR(64) NOT NULL,
  created DATETIME DEFAULT NULL,
  PRIMARY KEY (orders_id, txid)
)','columns'=>array('orders_id'=>'INT UNSIGNED NOT NULL','txid'=>'VARCHAR(100) NOT NULL','portalid'=>'VARCHAR(64) NOT NULL','aid'=>'VARCHAR(64) NOT NULL','credential_hash'=>'CHAR(64) NOT NULL','created'=>'DATETIME DEFAULT NULL'),'indexes'=>array('PRIMARY'=>array(true,array('orders_id','txid')))),'paypal_webhook_event'=>array('ddl'=>'(
  event_id varchar(128) NOT NULL,
  orders_id int(11) NOT NULL,
  orders_status_history_id int(11) NOT NULL,
  date_added datetime NOT NULL,
  create_time bigint(20) DEFAULT NULL,
  last_entry int(11) NOT NULL DEFAULT 0,
  write_after int(11) NOT NULL DEFAULT -1,
  orders_status int(11) NOT NULL DEFAULT -1,
  notified tinyint(1) NOT NULL DEFAULT 0,
  summary text,
  PRIMARY KEY (event_id),
  KEY idx_date_added (date_added),
  KEY idx_orders_id (orders_id)
)','columns'=>array('event_id'=>'varchar(128) NOT NULL','orders_id'=>'int(11) NOT NULL','orders_status_history_id'=>'int(11) NOT NULL','date_added'=>'datetime NOT NULL','create_time'=>'bigint(20) DEFAULT NULL','last_entry'=>'int(11) NOT NULL DEFAULT 0','write_after'=>'int(11) NOT NULL DEFAULT -1','orders_status'=>'int(11) NOT NULL DEFAULT -1','notified'=>'tinyint(1) NOT NULL DEFAULT 0','summary'=>'text'),'indexes'=>array('PRIMARY'=>array(true,array('event_id')),'idx_date_added'=>array(false,array('date_added')),'idx_orders_id'=>array(false,array('orders_id')))),'shipcloud_order_events'=>array('ddl'=>'(
  shipcloud_event_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  orders_id INT NOT NULL,
  tracking_id INT NOT NULL,
  shipment_id VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  event_type VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  event_number INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (shipcloud_event_id),
  UNIQUE KEY shipcloud_order_event (orders_id, tracking_id, shipment_id, event_type, event_number)
)','columns'=>array('shipcloud_event_id'=>'INT UNSIGNED NOT NULL AUTO_INCREMENT','orders_id'=>'INT NOT NULL','tracking_id'=>'INT NOT NULL','shipment_id'=>'VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL','event_type'=>'VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL','event_number'=>'INT UNSIGNED NOT NULL','created_at'=>'DATETIME NOT NULL'),'indexes'=>array('PRIMARY'=>array(true,array('shipcloud_event_id')),'shipcloud_order_event'=>array(true,array('orders_id','tracking_id','shipment_id','event_type','event_number')))),'paypal_zettle_events'=>array('ddl'=>'(
  `event_hash` char(40) NOT NULL,
  `booked` int(1) NOT NULL DEFAULT 0,
  `date_added` datetime NOT NULL,
  PRIMARY KEY (`event_hash`),
  KEY `idx_date_added` (`date_added`)
) ENGINE=InnoDB','columns'=>array('event_hash'=>'char(40) NOT NULL','booked'=>'int(1) NOT NULL DEFAULT 0','date_added'=>'datetime NOT NULL'),'indexes'=>array('PRIMARY'=>array(true,array('event_hash')),'idx_date_added'=>array(false,array('date_added'))))),'modules'=>array('micropayment'=>array(),'klarna'=>array(),'payone'=>array('task'=>true),'paypal'=>array('payment_unique'=>true,'webhook'=>true),'shipcloud'=>array('external'=>true),'zettle'=>array('events'=>true,'product_key'=>true)));
  }
  throw new Exception('Die Shopversion ist unbekannt.');
}
// Use the same schema checks during installation, activation and the shop update.
function security_update_mq($value) {
  return "'" . security_update_escape($value) . "'";
}
function security_update_mt($logical) {
  return security_update_ident(security_update_table($logical));
}
function security_update_mone($sql) {
  return security_update_row(security_update_query($sql));
}
function security_update_mstart() {
  return array('tables'=>array(), 'steps'=>array(), 'warnings'=>array(), 'blockers'=>array(),
               'modules'=>array(), 'manual_modules'=>array(), 'operations'=>array(), 'schema'=>array());
}
function security_update_mblock(&$p, $message) {
  if (!in_array($message, $p['blockers'], true)) $p['blockers'][] = $message;
}
function security_update_mstep(&$p, $label, $sql) {
  $p['steps'][] = $label;
  $p['operations'][] = $sql;
}
function security_update_mtable(&$p, $logical, $backup) {
  $name = security_update_table($logical);
  if ($backup && !in_array($name, $p['tables'], true)) $p['tables'][] = $name;
  if (array_key_exists($logical, $p['schema'])) return $p['schema'][$logical];
  $where = ' WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ' . security_update_mq($name);
  $row = security_update_mone('SELECT TABLE_TYPE,ENGINE FROM information_schema.TABLES' . $where);
  if (!$row) {
    $p['schema'][$logical] = false;
    return false;
  }
  if ($row['TABLE_TYPE'] != 'BASE TABLE') security_update_mblock($p, 'Als Tabelle erwartet: ' . $name . '. Bitte die Zuordnung prüfen.');
  $schema = array('engine'=>$row['ENGINE'], 'cols'=>array(), 'keys'=>array());
  $rows = security_update_query('SELECT COLUMN_NAME,COLUMN_TYPE,DATA_TYPE,IS_NULLABLE,CHARACTER_MAXIMUM_LENGTH,COLLATION_NAME,CHARACTER_SET_NAME,COLUMN_DEFAULT,EXTRA,COLUMN_COMMENT FROM information_schema.COLUMNS' . $where);
  while ($row = security_update_row($rows)) $schema['cols'][$row['COLUMN_NAME']] = $row;
  $rows = security_update_query('SELECT INDEX_NAME,COLUMN_NAME,SUB_PART,NON_UNIQUE FROM information_schema.STATISTICS' . $where . ' ORDER BY INDEX_NAME,SEQ_IN_INDEX');
  while ($row = security_update_row($rows)) {
    $index = $row['INDEX_NAME'];
    if (!isset($schema['keys'][$index])) $schema['keys'][$index] = array(!(int)$row['NON_UNIQUE'], array());
    $schema['keys'][$index][1][] = $row['SUB_PART'] === null ? $row['COLUMN_NAME'] : $row['COLUMN_NAME'] . '(' . $row['SUB_PART'] . ')';
  }
  $p['schema'][$logical] = $schema;
  return $schema;
}
function security_update_mbase(&$p, $table, $columns, $backup, $installing) {
  $schema = security_update_mtable($p, $table, $backup);
  if (!$schema && $installing) return false;
  if (!$schema || array_diff($columns, array_keys($schema['cols']))) {
    security_update_mblock($p, 'Die erwartete Tabelle oder eine benötigte Spalte fehlt: ' . security_update_table($table) . '. Bitte den Installationsstand prüfen.');
    return false;
  }
  return $schema;
}
function security_update_mdefault($val) {
  if ($val === null) return null;
  if (strtoupper($val) === 'NULL') return null;
  if (substr($val, 0, 1) === "'" && substr($val, -1) === "'") return str_replace("''", "'", substr($val, 1, -1));
  return $val;
}
function security_update_mtype($type) {
  return preg_replace('/\b(tinyint|smallint|mediumint|int|bigint)\([0-9]+\)/i', '$1', strtolower($type));
}
function security_update_mmatches($column, $definition) {
  $def = strtolower($definition);
  $parts = explode(' ', $def);
  $type = $parts[0] . (strpos($def, ' unsigned') !== false ? ' unsigned' : '');
  if (security_update_mtype($column['COLUMN_TYPE']) !== security_update_mtype($type)) return false;
  if (($column['IS_NULLABLE'] === 'NO') !== (strpos($def, 'not null') !== false)) return false;
  if ((strpos($column['EXTRA'], 'auto_increment') !== false) !== (strpos($def, 'auto_increment') !== false)) return false;
  if (stripos($column['EXTRA'], 'generated') !== false && strtoupper($column['EXTRA']) !== 'DEFAULT_GENERATED') return false;
  if (preg_match('/character set (\w+)/', $def, $m) && $column['CHARACTER_SET_NAME'] !== $m[1]) return false;
  if (preg_match('/collate (\w+)/', $def, $m) && $column['COLLATION_NAME'] !== $m[1]) return false;
  if (preg_match('/\bdefault\s+(\S+)/', $def, $m)) {
    $actual = security_update_mdefault($column['COLUMN_DEFAULT']);
    $wanted = security_update_mdefault($m[1]);
    if ($wanted === 'current_timestamp') return strtolower(rtrim((string)$actual, '()')) === $wanted;
    if ($actual !== $wanted) return false;
  }
  return true;
}
function security_update_mcol(&$p, $table, $schema, $col, $def, $canAdd) {
  if (!$schema) return;
  $label = security_update_table($table) . '.' . $col;
  if (!isset($schema['cols'][$col]) && $canAdd) {
    security_update_mstep($p, 'Spalte ergänzen: ' . $label, 'ALTER TABLE ' . security_update_mt($table) . ' ADD ' . security_update_ident($col) . ' ' . $def);
  } elseif (!isset($schema['cols'][$col]) || !security_update_mmatches($schema['cols'][$col], $def)) {
    security_update_mblock($p, 'Die Spalte ' . $label . ' weicht vom erwarteten Modul- oder Shopstand ab. Bitte die Definition prüfen.');
  }
}
function security_update_mhasindex($schema, $unique, $fields) {
  foreach ($schema['keys'] as $name=>$key) {
    if ($key[0] === $unique && $key[1] === $fields) return true;
  }
  return false;
}
function security_update_mkey(&$p, $table, $schema, $name, $unique, $fields, $canAdd) {
  // An equivalent full index with a different name implements the same constraint.
  if ($name === 'PRIMARY') {
    if (isset($schema['keys']['PRIMARY']) && $schema['keys']['PRIMARY'] === array(true, $fields)) return;
  } elseif (security_update_mhasindex($schema, $unique, $fields)) return;
  if (!$canAdd || isset($schema['keys'][$name])) {
    security_update_mblock($p, 'Der Index ' . security_update_table($table) . '.' . $name . ' fehlt oder hat eine abweichende Definition.');
    return;
  }
  $cols = array_map('security_update_ident', $fields);
  security_update_mstep($p, 'Index ergänzen: ' . security_update_table($table) . '.' . $name, 'ALTER TABLE ' . security_update_mt($table) . ' ADD ' . ($unique ? 'UNIQUE ' : '') . 'KEY ' . security_update_ident($name) . ' (' . implode(',', $cols) . ')');
}
function security_update_mcreate(&$p, $data, $table, $addCols, $addKeys) {
  $model = $data['create'][$table];
  $schema = security_update_mtable($p, $table, true);
  if (!$schema) {
    security_update_mstep($p, 'Tabelle anlegen: ' . security_update_table($table), 'CREATE TABLE ' . security_update_mt($table) . ' ' . $model['ddl']);
    return;
  }
  if ($table !== 'paypal_zettle_events' && stripos($model['ddl'], 'ENGINE=InnoDB') !== false && strcasecmp($schema['engine'], 'InnoDB') !== 0) {
    security_update_mblock($p, 'Die Tabelle ' . security_update_table($table) . ' benötigt InnoDB. Bitte die vorhandenen Daten prüfen.');
  }
  foreach ($model['columns'] as $col=>$def) security_update_mcol($p, $table, $schema, $col, $def, in_array($col, $addCols, true));
  foreach ($model['indexes'] as $name=>$key) security_update_mkey($p, $table, $schema, $name, $key[0], $key[1], in_array($name, $addKeys, true));
}
function security_update_mconfig(&$p, $key, $valueSql, $group, $sort, $functions) {
  $cols = array('configuration_key','configuration_value','configuration_group_id','sort_order','date_added');
  if ($functions) $cols = array_merge($cols, array('set_function','use_function'));
  if (!security_update_mbase($p, 'configuration', $cols, true, false)) return false;
  $where = ' WHERE configuration_key = ' . security_update_mq($key);
  $rows = security_update_query('SELECT configuration_value FROM ' . security_update_mt('configuration') . $where . ' LIMIT 2');
  $row = security_update_row($rows);
  if ($row) {
    if (security_update_row($rows)) security_update_mblock($p, 'Die Einstellung ' . $key . ' kommt mehrfach vor. Bitte die Einträge prüfen.');
    return $row;
  }
  $values = array(security_update_mq($key), $valueSql, (int)$group, (int)$sort, 'NOW()');
  if ($functions) {
    $values[] = security_update_mq($functions[0]);
    $values[] = $functions[1] === null ? 'NULL' : security_update_mq($functions[1]);
  }
  security_update_mstep($p, 'Einstellung ergänzen: ' . $key, 'INSERT INTO ' . security_update_mt('configuration') . ' (' . implode(',', $cols) . ') VALUES (' . implode(',', $values) . ')');
  return false;
}
function security_update_mpaypal(&$p, $data, $flags, $installing) {
  $table = 'paypal_payment';
  $schema = security_update_mbase($p, $table, array('orders_id','payment_id'), true, $installing);
  if ($schema) {
    $col = $schema['cols']['payment_id'];
    if ($col['DATA_TYPE'] !== 'varchar' || $col['IS_NULLABLE'] !== 'NO' || $col['CHARACTER_MAXIMUM_LENGTH'] != 64) {
      security_update_mblock($p, 'Die PayPal-Zahlungszuordnung hat eine unbekannte Definition. Bitte den Modulstand prüfen.');
    } elseif (!security_update_mhasindex($schema, true, array('payment_id'))) {
      $quoted = security_update_mt($table);
      $duplicates = security_update_query('SELECT DISTINCT p.orders_id FROM ' . $quoted . ' p JOIN (SELECT payment_id FROM ' . $quoted . ' GROUP BY payment_id HAVING COUNT(*) > 1) d ON p.payment_id = d.payment_id ORDER BY p.orders_id LIMIT 21');
      $ids = array();
      while ($r = security_update_row($duplicates)) $ids[] = (string)(int)$r['orders_id'];
      if ($ids) {
        $more = count($ids) > 20 ? ' (weitere vorhanden)' : '';
        security_update_mblock($p, 'Mehrfache PayPal-Zahlungszuordnungen. Betroffene Bestellnummern: ' . implode(', ', array_slice($ids, 0, 20)) . $more . '. Bitte mit den Zahlungsbelegen abgleichen.');
      } elseif (isset($schema['keys']['idx_payment_id']) && $schema['keys']['idx_payment_id'] !== array(false,array('payment_id'))) {
        security_update_mblock($p, 'Der PayPal-Index idx_payment_id hat eine abweichende Definition. Bitte den Modulstand prüfen.');
      } else {
        $drop = isset($schema['keys']['idx_payment_id']) ? 'DROP INDEX idx_payment_id, ' : '';
        security_update_mstep($p, 'PayPal-Zahlungszuordnungen eindeutig machen', 'ALTER TABLE ' . $quoted . ' ' . $drop . 'ADD UNIQUE KEY idx_payment_id (payment_id)');
      }
    }
    if (!empty($flags['send_order'])) security_update_mcol($p, $table, $schema, 'send_order', 'INT NOT NULL DEFAULT 0', true);
  }
  security_update_mcreate($p, $data, 'paypal_webhook_event', array('create_time','last_entry','write_after','orders_status','notified','summary'), array('idx_orders_id'));
}
function security_update_mmodule(&$p, $data, $module, $installing) {
  if (!isset($data['modules'][$module])) throw new Exception('Das Modul ist unbekannt.');
  $flags = $data['modules'][$module];
  switch ($module) {
    case 'paypal':
      security_update_mpaypal($p, $data, $flags, $installing);
      break;
    case 'klarna':
      $schema = security_update_mbase($p, 'klarna_payments', array('orders_id','klarna_order_id'), true, $installing);
      foreach (array('fraud_status'=>16,'notify_token'=>64,'payment_method'=>32) as $col=>$length) {
        security_update_mcol($p, 'klarna_payments', $schema, $col, "VARCHAR(" . $length . ") NOT NULL DEFAULT ''", true);
      }
      foreach (array('PENDING','REJECTED') as $status) {
        security_update_mconfig($p, 'MODULE_PAYMENT_KLARNA_' . $status . '_STATUS_ID', "'0'", 6, 0, array('xtc_cfg_pull_down_order_statuses(', 'xtc_get_order_status_name'));
      }
      break;
    case 'micropayment':
      // These table names are literal in the method installer and callback.
      if (security_update_table('micropayment_log') !== 'micropayment_log' || security_update_table('micropayment_orders') !== 'micropayment_orders') {
        security_update_mblock($p, 'Die Micropayment-Tabellenzuordnung weicht vom Modul ab. Bitte den Modulstand prüfen.');
        break;
      }
      $schema = security_update_mbase($p, 'micropayment_log', array('id','order_id','auth','amount','function','created'), true, $installing);
      $logPresent = (bool)$schema;
      if ($schema) {
        security_update_mcol($p, 'micropayment_log', $schema, 'processed', 'TINYINT(1) NOT NULL DEFAULT 0', true);
        security_update_mkey($p, 'micropayment_log', $schema, 'PRIMARY', true, array('id'), false);
      }
      $schema = security_update_mbase($p, 'micropayment_orders', array('order_id','payment_method','createdon'), false, $installing);
      if ($schema) security_update_mkey($p, 'micropayment_orders', $schema, 'PRIMARY', true, array('order_id'), false);
      if ($installing && (!$logPresent || !$schema)) {
        $service = security_update_review_status('mcp_service');
        $existing = $logPresent ? 'micropayment_log' : 'micropayment_orders';
        if ($service !== 'absent' || (($logPresent || $schema) && security_update_mone('SELECT 1 FROM ' . security_update_mt($existing) . ' LIMIT 1'))) {
          security_update_mblock($p, 'Ein registrierter Micropayment-Dienst oder vorhandene Zahlungsdaten haben keine vollständigen Modultabellen. Bitte die Daten prüfen.');
        }
      }
      break;
    case 'payone':
      $required = array('payone_config'=>array('path','value'), 'payone_transactions'=>array('orders_id','txid','status','userid'),
                        'payone_txstatus'=>array('payone_txstatus_id','orders_id','received'),
                        'payone_txstatus_data'=>array('payone_txstatus_id','key','value'),
                        'payone_transactions_log'=>array('event_id','message','customers_id'));
      foreach ($required as $table=>$fields) {
        $schema = security_update_mbase($p, $table, $fields, $table === 'payone_transactions' && !empty($flags['transaction_type']), $installing);
        if ($table === 'payone_transactions' && !empty($flags['transaction_type'])) {
          security_update_mcol($p, $table, $schema, 'type', isset($schema['cols']['type']) ? 'VARCHAR(64) NOT NULL' : "VARCHAR(64) NOT NULL DEFAULT ''", true);
        }
      }
      security_update_mcreate($p, $data, 'payone_transaction_credentials', array(), array());
      if (!empty($flags['task'])) {
        $fields = array('time_next','time_offset','time_regularity','time_unit','status','edit','tasks');
        $schema = security_update_mbase($p, 'scheduled_tasks', $fields, true, false);
        if ($schema) {
          security_update_mkey($p, 'scheduled_tasks', $schema, 'idx_tasks', true, array('tasks'), false);
          if (!security_update_mone("SELECT tasks FROM " . security_update_mt('scheduled_tasks') . " WHERE tasks='payone_txstatus' LIMIT 1")) {
            security_update_mstep($p, 'PAYONE-Aufgabe registrieren', 'INSERT INTO ' . security_update_mt('scheduled_tasks') . ' (' . implode(',', $fields) . ") VALUES (0,0,1,'m',1,0,'payone_txstatus')");
          }
        }
      }
      break;
    case 'shipcloud':
      security_update_mbase($p, 'orders', array('orders_id'), false, false);
      $fields = array('orders_id','tracking_id','sc_id');
      if (!empty($flags['external'])) $fields[] = 'external';
      // shipcloud's installer adds its own sc_id to an existing shop table.
      if ($installing) $fields = array_diff($fields, array('sc_id','external'));
      security_update_mbase($p, 'orders_tracking', $fields, false, $installing);
      if (security_update_mtable($p, 'shipcloud_events', false)) security_update_mblock($p, 'Eine ältere shipcloud-Ereignistabelle ist vorhanden. Bitte die Einträge zuerst abgleichen.');
      security_update_mcreate($p, $data, 'shipcloud_order_events', array(), array());
      $schema = security_update_mbase($p, 'orders_status_history', array('orders_id'), true, false);
      if ($schema) {
        security_update_mcol($p, 'orders_status_history', $schema, 'shipcloud_event_id', 'INT UNSIGNED NULL', true);
        if (isset($schema['cols']['shipcloud_event_id']) && !security_update_mhasindex($schema, true, array('shipcloud_event_id'))) {
          $dup = security_update_mone('SELECT 1 FROM ' . security_update_mt('orders_status_history') . ' WHERE shipcloud_event_id IS NOT NULL GROUP BY shipcloud_event_id HAVING COUNT(*) > 1 LIMIT 1');
          if ($dup) security_update_mblock($p, 'Mehrere Einträge der Bestellhistorie verwenden dieselbe shipcloud-Ereignisnummer. Bitte die Einträge abgleichen.');
        }
        security_update_mkey($p, 'orders_status_history', $schema, 'shipcloud_event_id', true, array('shipcloud_event_id'), true);
      }
      break;
    case 'zettle':
      if (!empty($flags['events'])) {
        security_update_mcreate($p, $data, 'paypal_zettle_events', array(), array());
      }
      security_update_mzettle($p, $installing);
      break;
  }
}
function security_update_mzettle(&$p, $installing) {
  $table = 'paypal_zettle_to_products';
  $schema = security_update_mbase($p, $table, array('products_uuid','products_id','stock','status','bulk'), true, $installing);
  if ($schema) {
    $primary = isset($schema['keys']['PRIMARY']) ? $schema['keys']['PRIMARY'][1] : array();
    $old = $primary === array('products_uuid') && !isset($schema['cols']['zettle_id']);
    if ($old) {
      foreach (array('products_uuid'=>'VARCHAR(64) NOT NULL','products_id'=>'INT NOT NULL','stock'=>'INT NOT NULL','status'=>'INT NOT NULL','bulk'=>'INT NOT NULL') as $col=>$def) {
        security_update_mcol($p, $table, $schema, $col, $def, false);
      }
      $foreign = security_update_mone('SELECT 1 FROM information_schema.KEY_COLUMN_USAGE WHERE REFERENCED_TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME=' . security_update_mq(security_update_table($table)) . " AND REFERENCED_COLUMN_NAME='products_uuid' LIMIT 1");
      if ($foreign) security_update_mblock($p, 'Ein Fremdschlüssel verweist auf die bisherige Zettle-Produktkennung. Bitte die Zuordnung prüfen.');
      foreach ($schema['cols'] as $col) {
        if (stripos($col['EXTRA'], 'auto_increment') !== false) security_update_mblock($p, 'Die Zettle-Produkttabelle hat bereits eine andere automatische Nummerierung.');
      }
      security_update_mstep($p, 'Zettle-Produktzuordnungen nummerieren', 'ALTER TABLE ' . security_update_mt($table) . ' DROP PRIMARY KEY, ADD zettle_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST');
    } else {
      security_update_mkey($p, $table, $schema, 'PRIMARY', true, array('zettle_id'), false);
      security_update_mcol($p, $table, $schema, 'zettle_id', 'INT NOT NULL AUTO_INCREMENT', false);
    }
    foreach (array('products_uuid','bulk') as $col) security_update_mkey($p, $table, $schema, 'idx_' . $col, false, array($col), true);
  }
  $table = 'paypal_zettle_import';
  $schema = security_update_mbase($p, $table, array('zettle_id','import_uuid'), true, $installing);
  if ($schema) {
    security_update_mkey($p, $table, $schema, 'PRIMARY', true, array('zettle_id'), false);
    if (security_update_mmatches($schema['cols']['zettle_id'], 'INT NOT NULL')) {
      if (security_update_mone('SELECT 1 FROM ' . security_update_mt($table) . ' WHERE zettle_id <= 0 LIMIT 1')) {
        security_update_mblock($p, 'Zettle-Importnummern mit einem Wert bis null müssen vor einer automatischen Nummerierung geprüft werden.');
      } else {
        security_update_mstep($p, 'Zettle-Importnummer automatisch vergeben', 'ALTER TABLE ' . security_update_mt($table) . ' MODIFY zettle_id INT NOT NULL AUTO_INCREMENT');
      }
    } else {
      security_update_mcol($p, $table, $schema, 'zettle_id', 'INT NOT NULL AUTO_INCREMENT', false);
    }
  }
}
function security_update_mbuild($version, $module, $installing) {
  $data = security_update_migration_data($version);
  $p = security_update_mstart();
  security_update_mmodule($p, $data, $module, $installing);
  return $p;
}
function security_update_mpublic($p) {
  unset($p['schema'], $p['operations']);
  return $p;
}
function security_update_mlocked($version, $module) {
  $row = security_update_mone('SELECT DATABASE() AS db_name');
  $lock = security_update_mq('modified_sec_20261204_' . md5($row['db_name'] . '/' . security_update_table('configuration')));
  $acquired = security_update_mone('SELECT GET_LOCK(' . $lock . ',0) AS ok');
  if (!$acquired || $acquired['ok'] != 1) throw new Exception('Eine andere Datenbankaktualisierung ist aktiv. Bitte später erneut prüfen.');
  $mode = null;
  $error = false;
  $reason = '';
  try {
    $p = security_update_mbuild($version, $module, false);
    if ($p['blockers']) {
      $reason = implode(' ', $p['blockers']);
      throw new Exception($reason);
    }
    if ($p['operations']) {
      $row = security_update_mone('SELECT @@SESSION.sql_mode AS current_mode');
      $mode = $row['current_mode'];
      // Old shop tables may contain all-zero date defaults. Retain the other session modes.
      $compatible = array_diff(explode(',', $mode), array('TRADITIONAL','NO_ZERO_DATE','NO_ZERO_IN_DATE'));
      security_update_query('SET SESSION sql_mode=' . security_update_mq(implode(',', $compatible)));
      foreach ($p['operations'] as $i=>$sql) {
        $reason = 'Datenbankschritt fehlgeschlagen: ' . $p['steps'][$i] . '. Bitte im Wartungsmodus erneut prüfen.';
        security_update_query($sql);
      }
      $reason = '';
    }
    $p = security_update_mbuild($version, $module, false);
    if ($p['blockers'] || $p['steps']) {
      $reason = 'Die Abschlussprüfung der Datenbank meldet offene Schritte. Bitte den Shop im Wartungsmodus lassen.';
      throw new Exception($reason);
    }
  } catch (Exception $e) { $error = true; }
  if ($mode !== null) {
    try { security_update_query('SET SESSION sql_mode=' . security_update_mq($mode)); } catch (Exception $e) { $error = true; }
  }
  try { security_update_query('SELECT RELEASE_LOCK(' . $lock . ')'); } catch (Exception $e) { $error = true; }
  if ($error) throw new Exception($reason !== '' ? $reason : 'Die Datenbankaktualisierung ist fehlgeschlagen. Bitte die Datenbankverbindung und die Tabellen prüfen.');
  return security_update_mpublic($p);
}
function security_update_module_schema($module, $apply, $installing = false, &$reason = null) {
  $reason = '';
  try {
    $version = security_update_module_shop_version();
    if ($apply && !$installing) {
      security_update_mlocked($version, $module);
      return true;
    }
    $p = security_update_mbuild($version, $module, $installing);
    if ($p['blockers']) {
      $reason = implode(' ', $p['blockers']);
      return false;
    }
    return $installing || !$p['steps'];
  } catch (Exception $e) {
    $reason = is_a($e, 'mysqli_sql_exception') ? 'Bitte die Struktur und Datenbankberechtigungen prüfen.' : $e->getMessage();
    return false;
  }
}
