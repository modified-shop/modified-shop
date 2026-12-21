<?php
/**
 * 888888ba                 dP  .88888.                    dP                
 * 88    `8b                88 d8'   `88                   88                
 * 88aaaa8P' .d8888b. .d888b88 88        .d8888b. .d8888b. 88  .dP  .d8888b. 
 * 88   `8b. 88ooood8 88'  `88 88   YP88 88ooood8 88'  `"" 88888"   88'  `88 
 * 88     88 88.  ... 88.  .88 Y8.   .88 88.  ... 88.  ... 88  `8b. 88.  .88 
 * dP     dP `88888P' `88888P8  `88888'  `88888P' `88888P' dP   `YP `88888P' 
 *
 *                          m a g n a l i s t e r
 *                                      boost your Online-Shop
 *
 * -----------------------------------------------------------------------------
 * $Id$
 *
 * (c) 2010 - 2012 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

defined('E_RECOVERABLE_ERROR') OR define('E_RECOVERABLE_ERROR', 0x1000);
defined('E_DEPRECATED')        OR define('E_DEPRECATED',        0x2000);
defined('E_USER_DEPRECATED')   OR define('E_USER_DEPRECATED',   0x4000);
defined('PHP_INT_MAX')         OR define('PHP_INT_MAX',     2147483647); // for PHP < 5.0.5

/* Developer defines */
if (file_exists(dirname(__FILE__).'/magnadevconf.php')) {
	require_once(dirname(__FILE__).'/magnadevconf.php');
}

/**
 * Defines
 */
defined('MAGNA_DEBUG')         OR define('MAGNA_DEBUG', false);
defined('MAGNA_SHOW_WARNINGS') OR define('MAGNA_SHOW_WARNINGS', false);
defined('MAGNA_SHOW_FATAL')    OR define('MAGNA_SHOW_FATAL', false);
define('MAGNALISTER_PLUGIN', true);

$safe_mode = strtolower(ini_get('safe_mode'));
switch ($safe_mode) {
	case 'on':
	case 'yes':
	case 'true': {
		define('MAGNA_SAFE_MODE', true);
		break;
	}
	default: {
		define('MAGNA_SAFE_MODE', (bool)((int)$safe_mode));
		break;
	}
}
unset($safe_mode);

function magnaHandleFatalError() {
	$errorOccured = false;
	if (version_compare(PHP_VERSION, '5.2.0', '>=')) {
		$le = error_get_last();
		if (empty($le)) return;
		if (((E_NOTICE | E_USER_NOTICE | E_WARNING | E_USER_WARNING | 
		      E_DEPRECATED | E_USER_DEPRECATED | E_STRICT) & $le['type']) == 0
		) {
			echo '<pre>'.print_r(error_get_last(), true).'</pre>';
			$errorOccured = true;
		}
	} else {
		global $php_errormsg;
		if (empty($php_errormsg)) return;
		echo '<pre>'.$php_errormsg.'</pre>';
		$errorOccured = true;
	}
	if ($errorOccured) {
		if (version_compare(PHP_VERSION, '5.2.5', '>=')) {
			echo '<pre>'.print_r(debug_backtrace(false), true).'</pre>';
		} else {
			echo '<pre>'.print_r(debug_backtrace(), true).'</pre>';
		}
	}
}

if (MAGNA_DEBUG && (MAGNA_SHOW_WARNINGS || MAGNA_SHOW_FATAL)) {
	ini_set("display_errors", 1);
	register_shutdown_function('magnaHandleFatalError');
	if (version_compare(PHP_VERSION, '5.2.0', '<')) {
		ini_set('track_errors', 1);
	}
}

define('MAGNA_CALLBACK_MODE', 'UTILITY');
define('MAGNA_IN_ADMIN', true);

$_backup = array (
	'REQUEST' => $_REQUEST,
	'GET'     => $_GET,
	'POST'    => $_POST,
	'COOKIE'  => $_COOKIE
);

date_default_timezone_set(@date_default_timezone_get());

#ob_start(); # avoid output from broken files, so that our ajax requests don't fail.
require_once(dirname(__FILE__).'/includes/application_top.php');
#ob_end_clean();

/*
$constants = get_defined_constants(true);
print_r($constants['user']);
die();
*/

/* Kein MagicQuotes mist mitmachen... */
$_REQUEST = $_backup['REQUEST'];
$_GET     = $_backup['GET'];
$_POST    = $_backup['POST'];
$_COOKIE  = $_backup['COOKIE'];

unset($_backup);

/**
 * The token that authorizes a plugin update: the CSRF token of the shop if it has one, otherwise a token of the
 * plugin kept in the session.
 *
 * @return array array(name, value)
 */
function magnaUpdateToken() {
	if (isset($_SESSION['CSRFName']) && isset($_SESSION['CSRFToken'])
		&& is_string($_SESSION['CSRFName']) && ($_SESSION['CSRFName'] !== '')
	) {
		return array($_SESSION['CSRFName'], (string)$_SESSION['CSRFToken']);
	}
	if (empty($_SESSION['magna_UpdateToken']) || !is_string($_SESSION['magna_UpdateToken'])) {
		$_SESSION['magna_UpdateToken'] = function_exists('random_bytes')
			? bin2hex(random_bytes(16))
			: md5(uniqid(mt_rand(), true).session_id());
	}
	return array('magna_update_token', $_SESSION['magna_UpdateToken']);
}

/**
 * Whether this request is a POST that carries the valid update token (see magnaUpdateToken()).
 */
function magnaHasValidUpdateToken() {
	if (!isset($_SERVER['REQUEST_METHOD']) || (strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST')) {
		return false;
	}
	$token = magnaUpdateToken();
	return isset($_POST[$token[0]])
		&& is_string($_POST[$token[0]])
		&& ($token[1] !== '')
		&& hash_equals($token[1], $_POST[$token[0]]);
}

/**
 * Whether this request asks for a plugin update. Only a POST with update=true and a valid token counts, so that a
 * prepared link cannot make the shop download and overwrite plugin files.
 */
function magnaIsUpdateRequested() {
	return isset($_POST['update']) && ($_POST['update'] === 'true') && magnaHasValidUpdateToken();
}

// Both checked before the CSRF token of the shop is removed from $_POST below.
define('MAGNA_UPDATE_TOKEN_VALID', magnaHasValidUpdateToken());
define('MAGNA_UPDATE_REQUESTED', magnaIsUpdateRequested());

/*
 * An older init.php (e.g. after switching back from 'updatedebug' to 'update', before this version is released) only
 * looks at $_GET['update']. Pass the decision on in that form, so that it runs the full update after a valid POST, and
 * ignores an update=true from a plain link.
 */
if (MAGNA_UPDATE_REQUESTED) {
	$_GET['update'] = $_REQUEST['update'] = 'true';
} else {
	unset($_GET['update'], $_REQUEST['update']);
}

// remove CSRF Token from magnalister post data -> used to store date directly into database
//  IdealoProductPrepare L58 saveProperties($_POST)
if (   array_key_exists('CSRFName', $_SESSION)
    && array_key_exists('CSRFToken', $_SESSION)
    && array_key_exists($_SESSION['CSRFName'], $_POST)
) {
    $_postCSRFBackup = $_POST;
    unset($_POST[$_SESSION['CSRFName']]);
}

/*
 * The update path on the magnalister server. Only two values are accepted:
 *  - 'update':      the regular plugin version, and the fallback for any other value.
 *  - 'updatedebug': a debug build of the plugin. We need it to debug problems in customer shops that we cannot
 *                   reproduce on our test systems. Only api.magnalister.com (Zeus) provides this path; other
 *                   servers answer with 404, and then the update stops with an error.
 * The value is kept in the session. A value already in the session is checked again on every request, because an older
 * session may still hold an arbitrary path.
 * ?UPDATE_PATH=update switches back at once. ?UPDATE_PATH=updatedebug only asks: admin_view_top.php shows a box, and
 * only its POST with the update token switches to the debug build. A prepared link alone must not lead to an update with
 * the debug build.
 */
function magnaSanitizeUpdatePath($path) {
	$path = is_string($path) ? trim($path, '/') : '';
	return in_array($path, array('update', 'updatedebug'), true) ? $path : 'update';
}
$magnaUpdatePath = magnaSanitizeUpdatePath(isset($_SESSION['magna_UPDATE_PATH']) ? $_SESSION['magna_UPDATE_PATH'] : 'update');
if (MAGNA_UPDATE_TOKEN_VALID && isset($_POST['magna_UPDATE_PATH_confirm'])) {
	$magnaUpdatePath = magnaSanitizeUpdatePath($_POST['magna_UPDATE_PATH_confirm']);
	unset($_SESSION['magna_UPDATE_PATH_pending']);
} else if (isset($_GET['UPDATE_PATH'])) {
	if (magnaSanitizeUpdatePath($_GET['UPDATE_PATH']) === 'update') {
		$magnaUpdatePath = 'update';
		unset($_SESSION['magna_UPDATE_PATH_pending']);
	} else if ($magnaUpdatePath !== 'updatedebug') {
		$_SESSION['magna_UPDATE_PATH_pending'] = 'updatedebug';
	}
}
$_SESSION['magna_UPDATE_PATH'] = $magnaUpdatePath.'/';
unset($magnaUpdatePath);

//define('FILENAME_MAGNALISTER', basename($_SERVER['SCRIPT_NAME']));
defined('MAGNA_SERVICE_URL') OR define('MAGNA_SERVICE_URL', 'https://api.magnalister.com/');
define('MAGNA_PUBLIC_SERVER', 'https://magnalister.com/');
define('MAGNA_PLUGIN_DIR', 'magnalister/');
define('DIR_MAGNALISTER_ABSOLUTE', dirname(__FILE__).'/');
define('DIR_MAGNALISTER', 'includes/'.MAGNA_PLUGIN_DIR);
	
if (defined('DIR_FS_EXTERNAL') && is_dir(DIR_FS_EXTERNAL.'magnalister/') && defined('DIR_WS_EXTERNAL')) {
	define('DIR_MAGNALISTER_FS', DIR_FS_EXTERNAL.'magnalister/');
	define('DIR_MAGNALISTER_WS', DIR_WS_EXTERNAL.'magnalister/');
} else {
	define('DIR_MAGNALISTER_FS', dirname(__FILE__).'/includes/magnalister/');
	define('DIR_MAGNALISTER_WS', 'includes/magnalister/');
}

define('MAGNA_UPDATE_PATH', $_SESSION['magna_UPDATE_PATH'].'oscommerce/');
defined('MAGNA_UPDATE_FILEURL') OR define('MAGNA_UPDATE_FILEURL', MAGNA_SERVICE_URL.MAGNA_UPDATE_PATH);
define('MAGNA_SUPPORT_URL', '<a href="'.MAGNA_PUBLIC_SERVER.'" title="'.MAGNA_PUBLIC_SERVER.'">'.MAGNA_PUBLIC_SERVER.'</a>');

#echo 'DIR_MAGNALISTER_FS: '.DIR_MAGNALISTER_FS."<br>\n";
#echo 'DIR_MAGNALISTER_WS: '.DIR_MAGNALISTER_WS."<br>\n";

if (MAGNA_SHOW_WARNINGS) {
	error_reporting(E_ALL | E_STRICT);
}

if (defined('PROJECT_VERSION') && !defined('_VALID_XTC')) {
	define('_VALID_XTC', true);
}

function __ml_useCURL($bl = null) {
	global $__ml_useCURL;
	
	$d = isset($_SESSION['ML_UseCURL']) && is_array($_SESSION['ML_UseCURL'])
		? $_SESSION['ML_UseCURL']
		: (isset($__ml_useCURL) && is_array($__ml_useCURL)
			? $__ml_useCURL
			: array ()
		);
	
	if (!isset($d['ForceCURL']) || !isset($d['UseCURL'])) {
		$d = array (
			'ForceCURL' => false,
			'UseCURL' => function_exists('curl_init')
		);
	}
	
	/* read */
	if ($bl === null) {
		if (defined('MAGNA_USE_CURL') && is_bool(MAGNA_USE_CURL)) {
			return MAGNA_USE_CURL;
		}
		if (isset($d['ForceCURL']) && ($d['ForceCURL'] === true)) {
			// READ ForceCURL === true
			return true;
		}
		if (isset($d['UseCURL']) && is_bool($d['UseCURL'])) {
			// READ UseCURL (bool)
			return $d['UseCURL'];
		}
		//echo "NO READ\n";
		return function_exists('curl_init');
		
	/* write */
	} else {
		if ($bl === 'ForceCURL') {
			$d['ForceCURL'] = true;
			$d['UseCURL'] = true;
		} else if ($d['ForceCURL'] !== true) {
			$d['UseCURL'] = (bool)$bl;
		}

		if (!empty($_SESSION)) {
			//echo "WRITE SESSION\n";
			$_SESSION['ML_UseCURL'] = $d;
		} else {
			//echo "WRITE GLOBAL\n";
			$__ml_useCURL = $d;
		}
		return $d['UseCURL'];
	}
}

/**
 * The list of trusted root certificates shipped with the module (Mozilla, via curl.se). It is used when the
 * certificate store of the server cannot verify the magnalister server.
 *
 * @return string|bool The path, or false when the file is not there (yet).
 */
function magnaCaBundleFile() {
	if (!defined('DIR_MAGNALISTER_FS')) {
		return false;
	}
	$file = DIR_MAGNALISTER_FS.'resource/cacert.pem';
	return is_readable($file) ? $file : false;
}

/**
 * Whether the shipped root certificates are used for the rest of this PHP process, because the certificate store of
 * the server could not verify the magnalister server.
 */
function magnaUseCaBundle($set = null) {
	static $use = false;
	if ($set !== null) {
		$use = (bool)$set;
	}
	return $use;
}

/**
 * The magnalister servers are only reached over HTTPS: an http:// URL is switched to https:// on the same host.
 */
function magnaToHttps($path) {
	if (stripos($path, 'http://') === 0) {
		return 'https://'.substr($path, 7);
	}
	return $path;
}

/**
 * cURL errors after which the shipped root certificates are tried: the certificate could not be verified
 * (CURLE_PEER_FAILED_VERIFICATION = 51, CURLE_SSL_CACERT = 60, CURLE_SSL_CACERT_BADFILE = 77,
 * CURLE_SSL_ISSUER_ERROR = 83), or CURLE_SSL_CONNECT_ERROR (35), which some TLS libraries (NSS, Schannel, older
 * GnuTLS) report for a failed certificate check. None of them is worth a retry with the same settings.
 */
function magnaIsCertificateError($errno) {
	return in_array((int)$errno, array(35, 51, 60, 77, 83));
}

/**
 * One cURL request over HTTPS with a verified certificate chain and host name. No retry, and no change to the
 * shared cURL setting.
 *
 * @param string|bool $caFile     The shipped root certificates, or false for the store of the server.
 * @param int         $httpStatus The HTTP status of the answer, 0 if there was none.
 * @return string|bool The content (HTTP 2xx only), or false.
 */
function magnaCurlGetVerified($path, $timeout, $caFile, &$errno, &$warnings, &$httpStatus = null) {
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, $path);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
	curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
	if ($caFile !== false) {
		curl_setopt($ch, CURLOPT_CAINFO, $caFile);
	}
	// An SSL version from an old setting is only used when it asks for at least TLS 1.2 (CURL_SSLVERSION_TLSv1_2 = 6).
	if (defined('MAGNA_CURLOPT_SSLVERSION') && ((int)MAGNA_CURLOPT_SSLVERSION >= 6)) {
		curl_setopt($ch, CURLOPT_SSLVERSION, MAGNA_CURLOPT_SSLVERSION);
	}
	curl_setopt($ch, CURLOPT_HEADER, 0);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	if ($timeout > 0) {
		curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeout);
	}
	$return = curl_exec($ch);
	$errno = curl_errno($ch);
	$warnings = curl_error($ch);
	// A status only counts when the transfer completed: a break after the status line (timeout, reset) is a network
	// error, and must still allow the retry and the fallback to the PHP stream.
	$httpStatus = ($errno == 0) ? (int)curl_getinfo($ch, CURLINFO_HTTP_CODE) : 0;
	curl_close($ch);
	if ($errno != 0) {
		return false;
	}
	// Only a 2xx answer is content. Anything else, e.g. the 404 page of a server without this update path, must never
	// be saved as a plugin file.
	if (($httpStatus < 200) || ($httpStatus > 299)) {
		$warnings = 'HTTP status '.$httpStatus;
		return false;
	}
	return $return;
}

/**
 * One read over a PHP stream: a local file, or a URL over HTTPS with a verified certificate chain and host name.
 *
 * @param string|bool $caFile   The shipped root certificates, or false for the store of the server.
 * @param bool        $tlsError Whether a URL failed at TLS (certificate, handshake) and not on the network.
 * @return string|bool The content, or false.
 */
function magnaStreamGetVerified($path, $timeout, $caFile, &$warnings, &$tlsError) {
	$isUrl = (bool)preg_match('#^[a-z]+://#i', $path);
	$options = array();
	if ($timeout > 0) {
		$options['http'] = array('timeout' => $timeout);
	}
	if ($isUrl) {
		$options['ssl'] = array(
			'verify_peer' => true,
			'verify_peer_name' => true,
			'allow_self_signed' => false,
			'SNI_enabled' => true,
			'disable_compression' => true,
		);
		if ($caFile !== false) {
			$options['ssl']['cafile'] = $caFile;
		}
	}
	// PHP reports the reason only as warnings: collect them for this call.
	$collected = array();
	set_error_handler(function ($level, $message) use (&$collected) {
		$collected[] = $message;
		return true;
	});
	$return = empty($options)
		? file_get_contents($path)
		: file_get_contents($path, false, stream_context_create($options));
	restore_error_handler();
	$warnings = implode("\n", $collected);
	$tlsError = $isUrl
		&& ($return === false)
		&& (bool)preg_match('/certificate|SSL operation failed|SSL routines|crypto|handshake|did not match/i', $warnings);
	return $return;
}

/**
 * Reads a local file, or a URL over HTTPS with a verified certificate chain and host name.
 */
function fileGetContentsPHP($path, &$warnings = null, $timeout = 10) {
	$isUrl = (bool)preg_match('#^[a-z]+://#i', $path);
	if ($isUrl && (stripos($path, 'https://') !== 0)) {
		$warnings = 'only HTTPS URLs are loaded';
		return false;
	}
	if ($isUrl && !extension_loaded('openssl')) {
		$warnings = 'PHP extension openssl is missing';
		return false;
	}

	$timeout_ts = time() + $timeout;
	$next_try = false;
	$tlsError = false;
	do {
		if ($next_try) usleep(rand(500000, 1500000));
		$caFile = ($isUrl && magnaUseCaBundle()) ? magnaCaBundleFile() : false;
		$return = magnaStreamGetVerified($path, $timeout, $caFile, $warnings, $tlsError);
		// The server answered with an HTTP error (PHP fails on 4xx/5xx): asking again gives the same answer. PHP also
		// writes "HTTP request failed!" when no status line arrived at all (timeout, reset): that one is retried.
		$httpError = ($return === false) && (bool)preg_match('~HTTP request failed! *HTTP/\S+ +\d{3}~i', (string)$warnings);
		// The certificate store of the server may be missing or outdated: try the shipped one, and keep it.
		$retryWithCaBundle = ($return === false) && $tlsError && ($caFile === false) && (magnaCaBundleFile() !== false);
		if ($retryWithCaBundle) {
			magnaUseCaBundle(true);
		} else {
			$next_try = true;
		}
	} while ((false === $return) && ($retryWithCaBundle || (!$tlsError && !$httpError && (time() < $timeout_ts))));

	return $return;
}

/**
 * Loads a URL with cURL over HTTPS with a verified certificate chain and host name. There is no plain HTTP.
 */
function fileGetContentsCURL($path, &$warnings = null, $timeout = 10, &$httpStatus = null) {
	$useCURL = __ml_useCURL();
	if ($useCURL === false) {
		$warnings = 'cURL disabled';
		return false;
	}

	if (!function_exists('curl_init') || (stripos($path, 'https://') !== 0)) {
		return false;
	}
	$cURLVersion = curl_version();
	if (   !is_array($cURLVersion)
	    || !array_key_exists('version', $cURLVersion)
	    || !isset($cURLVersion['protocols'])
	    || !in_array('https', $cURLVersion['protocols'])
	) {
		$warnings = 'cURL without HTTPS';
		return false;
	}

	$timeout_ts = time() + $timeout;
	$next_try = false;
	$errno = 0;
	$httpStatus = 0;
	do {
		if ($next_try) usleep(rand(500000, 1500000));
		$caFile = magnaUseCaBundle() ? magnaCaBundleFile() : false;
		$return = magnaCurlGetVerified($path, $timeout, $caFile, $errno, $warnings, $httpStatus);
		// The certificate store of the server may be missing or outdated: try the shipped one, and keep it.
		$retryWithCaBundle = ($return === false) && magnaIsCertificateError($errno) && ($caFile === false) && (magnaCaBundleFile() !== false);
		if ($retryWithCaBundle) {
			magnaUseCaBundle(true);
		} else {
			$next_try = true;
		}
	// No retry once the server has answered with an HTTP error: it would give the same answer again.
	} while (($return === false) && ($retryWithCaBundle || (!magnaIsCertificateError($errno) && ($httpStatus == 0) && (time() < $timeout_ts))));

	if ($errno == CURLE_OPERATION_TIMEOUTED) {
		__ml_useCURL(false);
	}
	if (!empty($return)) {
		__ml_useCURL('ForceCURL');
	}

	return $return;
}

/**
 * Loads a local file or a file from the magnalister server. URLs are only loaded over verified HTTPS. When cURL
 * cannot (e.g. built against an old OpenSSL), the PHP stream tries, with the same checks.
 */
function fileGetContents($path, &$warnings = null, $timeout = 10) {
	$path = magnaToHttps($path);
	$httpStatus = 0;
	if (($contents = fileGetContentsCURL($path, $warnings, $timeout, $httpStatus)) !== false) {
		return $contents;
	}
	// The server answered, but with an HTTP error: the PHP stream would only get the same answer.
	if ($httpStatus > 0) {
		return false;
	}
	return fileGetContentsPHP($path, $warnings, $timeout);
}

function echoDiePage($title, $content, $style = '', $showbacklink = true) {
	echo '<!doctype html>
<html>
	<head>
		<meta charset="UTF-8">
		<title>magnalister :: '.$title.'</title>
		<style>
			body { max-width: 600px; padding: 20px; font: 12px sans-serif; line-height: 16px; color: #333334;}
			h1{ font-size: 130%; letter-spacing: -0.5px; }
			a { color: #E31A1C; text-decoration: none; }
			a:hover { text-decoration: underline; }
			'.$style.'
		</style>
	</head>
	<body>
		<h1>'.$title.'</h1>
		<p>'.$content.'</p>
		'.(($showbacklink && isset($_SERVER['HTTP_REFERER']))
			? (($_SESSION['language'] == 'german')
				? '<a href="'.htmlspecialchars($_SERVER['HTTP_REFERER'], ENT_QUOTES, 'UTF-8').'" title="Zur&uuml;ck">Zur&uuml;ck</a>'
				: '<a href="'.htmlspecialchars($_SERVER['HTTP_REFERER'], ENT_QUOTES, 'UTF-8').'" title="Back">Back</a>'
			)
			: ''
		).'
	</body>
</html>';
	include_once(DIR_WS_INCLUDES . 'application_bottom.php');
	exit();	
}

if (version_compare(PHP_VERSION, '5.0.0', '<')) {
	echoDiePage(
		(($_SESSION['language'] == 'german') ? 'PHP Version zu alt' : 'PHP version too old'),
		(($_SESSION['language'] == 'german') ?
			'Ihre PHP-Version ('.PHP_VERSION.') ist zu alt. Sie ben&ouml;tigen mindestens PHP Version 5.0 oder h&ouml;her.' :
			'Your PHP version ('.PHP_VERSION.') is too old. You need at least PHP version 5.0 or higher.'
		)
	);
}

/* ZOMG... why is that even possible. This is grist to the mill of all php haters.
 * We have to check if the locale settings of php are converting the representation of
 * floats to something that contains a ',' instead of a '.'.
 * ... because , works so well with databases etc :-/
 */
$str = (string)(float)3.1415;
if (strpos($str, ',') !== false) {
	setlocale(LC_NUMERIC, 'en_US');
	$str = (string)(float)3.1415;
	if (strpos($str, ',') !== false) {
		echo '';
		echoDiePage(
			(($_SESSION['language'] == 'german') ? 'Fehlerhafte Darstellung von Gleitkommazahlen' : 'Wrong representation of floats'),
			(($_SESSION['language'] == 'german')
				? 'Die Gleitkommazahlen wie 3.1415 werden mit einem "," statt einem "." dargestellt. Dieses Verhalten konnte nicht automatisch korrigiert werden. '.
				  'Bitte kontaktieren Sie Ihren Serveradministrator um dieses Verhalten abzustellen.'
				: 'Floats are represented with "," instead of ".". The behavior could not be changed. Please contact your administrator to fix this issue.'
			)
		);
	}
}
unset($str);

/* Alles ueber diesem Kommentar muss PHP 4 kompatibel sein! */
if (MAGNA_SAFE_MODE && !file_exists(DIR_MAGNALISTER_FS.'ClientVersion')) {
	echoDiePage(
		'Safe Mode '.(($_SESSION['language'] == 'german') ? 'Beschr&auml;nkung aktiv' : 'Restriction active'),
		(($_SESSION['language'] == 'german') ?
			'Die PHP Safe-Mode Beschr&auml;nkung auf Ihrem Server ist aktiv. Daher ist es nicht m&ouml;glich, automatische Updates zu machen. Um den magnalister manuell zu 
			 aktualisieren, laden Sie sich bitte die aktuelle Version aus dem
			 <a href="'.MAGNA_PUBLIC_SERVER.'" title="magnalister Seite">magnalister Download-Bereich</a> herunter, und entpacken den Ordner "files" aus dem ZIP-Archiv in das
			 Wurzelverzeichnis Ihres Shops. Kontaktieren Sie alternativ Ihren Server-Administrator und bitten Sie ihn, den Safe-Mode dauerhaft abzuschalten, um das Update per 	
			 Knopfdruck ausf&uuml;hren zu k&ouml;nnen. <br /><br />Gerne installieren wir Ihnen das manuelle Update auch gegen eine geringe Update-Pauschale (siehe http://www.magnalister.com/frontend/installation_pricing.php).' :
			'The PHP Save Mode restriction is active. That\'s why it is not possible to make automatic upgrades. To upgrade the magnalister manually, please
			 download the current version from <a href="'.MAGNA_PUBLIC_SERVER.'" title="magnalister.com">magnalister.com</a> and extract the contents
			 of the zip archive into the root directory of your shop or contact your server administrator and ask if the Safe Mode Restriction can be 
			 switched off permanently.'
		)
	);
}

if (!MAGNA_SAFE_MODE && !is_writable(DIR_MAGNALISTER_FS)) {
	echoDiePage(
		DIR_MAGNALISTER_WS.' '.(($_SESSION['language'] == 'german') ? 'kann nicht geschrieben werden' : 'is not writable'),
		(($_SESSION['language'] == 'german') ?
			'Das Verzeichnis <tt>'.DIR_MAGNALISTER_WS.'</tt> kann nicht vom Webserver geschrieben werden.<br/>
			 Dies ist allerdings zwingend notwendig um den magnalister verwenden zu k&ouml;nnen.' :
			'The directory <tt>'.DIR_MAGNALISTER_WS.'</tt> is not writable by the webserver.<br/>
			 This is however required to use the magnalister.'
		)
	);
}

$requiredFiles = array (
	'init.php',
	'MagnaUpdater.php'
);

if (!MAGNA_SAFE_MODE && MAGNA_DEBUG && isset($_GET['PurgeFiles'])) {
	$_SESSION['MagnaPurge'] = ($_GET['PurgeFiles'] == 'true') ? true : false;
} else {
	if (MAGNA_SAFE_MODE || !MAGNA_DEBUG || !isset($_SESSION['MagnaPurge'])) {
		$_SESSION['MagnaPurge'] = false;
	}
}

/**
 * Loads the signed manifest of the update server (manifest.list, see generate_dirlist.php in the update server
 * handlers) and checks it: signature with the keys installed in the shop (UpdateSigningKeys.php), format, channel and
 * shop system of the update URL, and no older build within the same channel.
 *
 * MagnaUpdater.php has its own copy of this check, on purpose. During an update the magnalister.php that is already
 * installed runs together with the MagnaUpdater.php just downloaded, so they must not share a class or function: PHP
 * would keep the older one, and the newer file would call what it does not have.
 *
 * @param string $error The reason (English), when the manifest cannot be used.
 * @return array|false array('channel', 'system', 'build', 'files' => path => sha256, 'targets'), or false.
 */
function magnaLoadUpdateManifest($updateUrl, $pluginDir, &$error) {
	$error = '';
	// Always the keys installed in the shop, never keys from this download (see UpdateSigningKeys.php).
	$keys = is_file($pluginDir.'UpdateSigningKeys.php') ? include($pluginDir.'UpdateSigningKeys.php') : array();
	if (!is_array($keys) || empty($keys)) {
		$error = 'no update signing keys installed';
		return false;
	}
	if (!function_exists('openssl_verify')) {
		$error = 'PHP extension openssl is missing';
		return false;
	}
	// The same query as for files.list (see MagnaUpdater::getFileList()), so that both list the same files.
	$url = $updateUrl.'magnalister/manifest.list';
	if (isset($_GET['special']) && is_string($_GET['special']) && ($_GET['special'] !== '')) {
		$url .= '?'.$_GET['special'];
	}
	$warnings = '';
	$raw = fileGetContents($url, $warnings, 30);
	if ($raw === false) {
		$error = 'manifest could not be loaded'.(($warnings != '') ? ' ('.$warnings.')' : '');
		return false;
	}
	$envelope = json_decode($raw, true);
	if (!is_array($envelope)
		|| !isset($envelope['manifest'], $envelope['signature'], $envelope['key'])
		|| !is_string($envelope['manifest']) || !is_string($envelope['signature']) || !is_string($envelope['key'])
	) {
		$error = 'manifest answer is invalid';
		return false;
	}
	if (!isset($keys[$envelope['key']])) {
		$error = 'manifest is signed with an unknown key ('.$envelope['key'].')';
		return false;
	}
	$manifestJson = base64_decode($envelope['manifest'], true);
	$signature = base64_decode($envelope['signature'], true);
	if (($manifestJson === false) || ($signature === false)) {
		$error = 'manifest answer is invalid';
		return false;
	}
	if (openssl_verify("magnalister-update-manifest-v1\n".$manifestJson, $signature, $keys[$envelope['key']], OPENSSL_ALGO_SHA256) !== 1) {
		$error = 'manifest signature is invalid';
		return false;
	}
	$manifest = json_decode($manifestJson, true);
	if (!is_array($manifest)
		|| !isset($manifest['format'], $manifest['channel'], $manifest['system'], $manifest['files'], $manifest['targets'])
		|| ($manifest['format'] !== 1)
		|| !is_array($manifest['files'])
		|| !is_array($manifest['targets'])
	) {
		$error = 'manifest format is not supported';
		return false;
	}
	// A correctly signed manifest of another channel or shop system must not be accepted for this one.
	$parts = array_values(array_filter(explode('/', (string)parse_url($updateUrl, PHP_URL_PATH)), 'strlen'));
	$count = count($parts);
	$channel = ($count >= 2) ? $parts[$count - 2] : '';
	$system = ($count >= 2) ? $parts[$count - 1] : '';
	if (($manifest['channel'] !== $channel) || ($manifest['system'] !== $system)) {
		$error = 'manifest is for '.$manifest['channel'].'/'.$manifest['system'].', not for '.$channel.'/'.$system;
		return false;
	}
	// No older build within the same channel, compared with the build of the last checked manifest (MANIFEST_BUILD).
	// A change of the channel (e.g. from "updatedebug" back to "update") may go to a lower build.
	$build = (isset($manifest['build']) && is_int($manifest['build'])) ? $manifest['build'] : false;
	$local = is_file($pluginDir.'ClientVersion') ? json_decode((string)file_get_contents($pluginDir.'ClientVersion'), true) : array();
	if (($build !== false) && is_array($local)
		&& isset($local['CHANNEL'], $local['MANIFEST_BUILD'])
		&& ($local['CHANNEL'] === $channel)
		&& ((int)$local['MANIFEST_BUILD'] > $build)
	) {
		$error = 'build '.$build.' is older than the installed build '.(int)$local['MANIFEST_BUILD'].' of channel '.$channel;
		return false;
	}
	return array(
		'channel' => $channel,
		'system' => $system,
		'build' => $build,
		'files' => $manifest['files'],
		'targets' => $manifest['targets'],
	);
}

/**
 * Checks a downloaded update file (init.php, MagnaUpdater.php) against the signed manifest, before it is written.
 * The manifest is loaded once per request.
 *
 * Before the first update to a version with signed updates the shop has no keys yet: then the file is accepted without
 * a check, as before. Otherwise the request ends with an error page if the file cannot be checked or does not match.
 *
 * @param string $path Path relative to the update URL, e.g. "magnalister/init.php".
 */
function magnaVerifyUpdateFile($path, $content) {
	static $manifest = null;
	if (!is_file(DIR_MAGNALISTER_FS.'UpdateSigningKeys.php')) {
		return;
	}
	$german = ($_SESSION['language'] == 'german');
	if ($manifest === null) {
		$error = '';
		$manifest = magnaLoadUpdateManifest(MAGNA_UPDATE_FILEURL, DIR_MAGNALISTER_FS, $error);
		if ($manifest === false) {
			echoDiePage(
				$german ? 'Update kann nicht gepr&uuml;ft werden' : 'Update cannot be verified',
				($german
					? 'Die Signatur des Updates von <tt>'.MAGNA_UPDATE_FILEURL.'</tt> kann nicht gepr&uuml;ft werden. Das Update wird deshalb nicht installiert.'
					: 'The signature of the update from <tt>'.MAGNA_UPDATE_FILEURL.'</tt> cannot be verified, so the update is not installed.'
				).'<br />'.htmlspecialchars($error, ENT_QUOTES, 'UTF-8')
			);
		}
	}
	if (!isset($manifest['files'][$path]) || !is_string($manifest['files'][$path]) || !is_string($content)
		|| !hash_equals(strtolower($manifest['files'][$path]), hash('sha256', $content))
	) {
		echoDiePage(
			$german ? 'Update-Datei ung&uuml;ltig' : 'Invalid update file',
			$german
				? 'Die Datei <tt>'.htmlspecialchars($path, ENT_QUOTES, 'UTF-8').'</tt> passt nicht zur Signatur des Updates. Sie wird nicht installiert.'
				: 'The file <tt>'.htmlspecialchars($path, ENT_QUOTES, 'UTF-8').'</tt> does not match the signature of the update, so it is not installed.'
		);
	}
}

if (!MAGNA_SAFE_MODE) {
	// Download and check both files first, then write them, so that a failed check leaves the installed files alone.
	$downloadedFiles = array();
	foreach ($requiredFiles as $file) {
		$doDownload = MAGNA_UPDATE_REQUESTED || ($_SESSION['MagnaPurge'] === true);
		$scriptPath = MAGNA_UPDATE_FILEURL.'magnalister/'.$file;
		if ($doDownload || !file_exists(DIR_MAGNALISTER_FS.$file)) {
			$scriptContent = fileGetContents($scriptPath, $foo, 30);
			if ($scriptContent === false) {
				echoDiePage(
					$scriptPath.' '.(
						($_SESSION['language'] == 'german') ? 
							'kann nicht geladen werden' : 
							'can\'t be loaded'
					),
					(($_SESSION['language'] == 'german') ?
						'Die Datei <tt>'.$scriptPath.'</tt> kann nicht heruntergeladen werden.' :
						'The File <tt>'.$scriptPath.'</tt> can not be downloaded.'
					)
				);
			}
			magnaVerifyUpdateFile('magnalister/'.$file, $scriptContent);
			$downloadedFiles[$file] = $scriptContent;
		}
	}
	foreach ($downloadedFiles as $file => $scriptContent) {
		if (@file_put_contents(DIR_MAGNALISTER_FS.$file, $scriptContent) === false) {
			echoDiePage(
				DIR_MAGNALISTER_WS.$file.' '.(
					($_SESSION['language'] == 'german') ? 
						'kann nicht gespeichert werden' : 
						'can\'t be loaded'
				),
				(($_SESSION['language'] == 'german') ?
					'Die Datei <tt>'.DIR_MAGNALISTER_WS.$file.'</tt> kann nicht gespeichert werden.' :
					'The File <tt>'.DIR_MAGNALISTER_WS.$file.'</tt> can not be saved.'
				)
			);
		}
	}
	unset($downloadedFiles, $scriptContent);
}

/**
 * Magnalister Core
 */
include_once(DIR_MAGNALISTER_FS.'init.php');

// restore post date of removed CSRF Token from magnalister post data -> used to store date directly into database L118
if (isset($_postCSRFBackup)) {
    $_POST = $_postCSRFBackup;
}

include_once(DIR_WS_INCLUDES.'application_bottom.php');
