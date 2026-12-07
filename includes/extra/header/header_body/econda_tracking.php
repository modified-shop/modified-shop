<?php
// ECONDA TRACKING
if (TRACKING_ECONDA_ACTIVE=='true') {
    if (!isset($_SESSION['econda_visit_id']) || !is_string($_SESSION['econda_visit_id'])
        || !preg_match('/^[0-9a-f]{32}$/D', $_SESSION['econda_visit_id'])) {
        $bytes = false;
        if (function_exists('random_bytes')) {
            $bytes = random_bytes(16);
        } elseif (function_exists('openssl_random_pseudo_bytes')) {
            $strong = false;
            $bytes = openssl_random_pseudo_bytes(16, $strong);
            if (!$strong) {
                $bytes = false;
            }
        }
        $_SESSION['econda_visit_id'] = is_string($bytes) && strlen($bytes) === 16 ? bin2hex($bytes) : '';
    }
    echo '<script type="text/javascript"><!--'.PHP_EOL.
        '  var emos_kdnr="'. TRACKING_ECONDA_ID. '";'.PHP_EOL.
        '//--></script>'.PHP_EOL.
        '<a name="emos_sid" rel="'. $_SESSION['econda_visit_id'].'"></a>'.PHP_EOL.
        '<a name="emos_name" title="siteid" rel="'. (int)$_SESSION['languages_id'].'" rev=""></a>'.PHP_EOL;
}
?>