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
 * (c) 2010 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

define('ML_LOG_API_REQUESTS', false);

require_once(DIR_MAGNALISTER_INCLUDES . 'lib/functionLib.php');

# Magnalister class
class MagnaConnector {
	const DEFAULT_TIMEOUT_RECEIVE = 30;
	const DEFAULT_TIMEOUT_SEND    = 10;

	/* Version of the transport status kept in the session. A status from older module versions (plain HTTP,
	   socket without TLS) has no or another version and is dropped. */
	const TRANSPORT_STATUS_VERSION = 2;

	/* How often a request that never left the shop is sent again, always over verified HTTPS. */
	const HTTPS_CONNECT_RETRIES = 1;

	protected static $instance = null;

	protected $passPhrase = '';
	protected $language = 'english';
	protected $subsystem = 'Core';
	protected $timeoutrc = self::DEFAULT_TIMEOUT_RECEIVE; /* Receive Timeout in Seconds */
	protected $timeoutsn = self::DEFAULT_TIMEOUT_SEND;    /* Send Timeout in Seconds    */
	protected $apiUrl = '';
	protected $lastRequest = array();
	protected $requestTime = 0;
	protected $addRequestProps = array();
	protected $timePerRequest = array();
	/* use: cURL with HTTPS, otherwise the TLS socket. cainfo: verify with the shipped root certificates. */
	protected $cURLStatus = array ('use' => true, 'force' => false, 'cainfo' => false, 'v' => self::TRANSPORT_STATUS_VERSION);

	protected $cacheShortTime = array();

	/* Upper size (bytes) of a RAW API response string kept in $cacheShortTime.
	   The cache only ever hits when the exact same request is sent twice within
	   one PHP process - that is true for small control calls, never for the paging
	   loops of the order sync, whose OFFSET changes on every iteration. Keeping
	   those multi-megabyte responses around only piles up until memory_limit is
	   hit, so raw strings above this stay uncached. Decoded arrays stored by
	   submitRequestCached() are not measured: those calls are small config
	   lookups and are kept as they were. */
	protected $cacheShortTimeMaxSize = 262144;

	protected function __construct() {
		$this->updatePassPhrase();
		$this->cURLStatusInit();
		
		$this->setApiUrl(MAGNA_SERVICE_URL.MAGNA_API_SCRIPT);
		if (function_exists('getDBConfigValue')) {
			$this->setApiUrl(getDBConfigValue('general.apiurl', 0, ''));
		}
	}

	protected function __clone() {}

	/**
	 * @return MagnaConnector
	 */
	public static function gi() {
		if (self::$instance === null) {
			self::$instance = new self();
		}
		return self::$instance;
	}
	
	public function setApiUrl($apiUrl) {
		if (!empty($apiUrl)) {
			$this->apiUrl = $apiUrl;
		}
		return $this;
	}
	
	public function getApiUrl() {
		return $this->apiUrl;
	}
	
	public function setLanguage($lang) {
		$this->language = $lang;
	}

	public function setSubsystem($subsystem) {
		$this->subsystem = $subsystem;
	}

	public function getSubsystem() {
		return $this->subsystem;
	}

	public function setAddRequestsProps($addReqProps) {
		if (!is_array($addReqProps)) {
			$this->addRequestProps = array();
		} else {
			$this->addRequestProps = $addReqProps;
		}
	}

	public function updatePassPhrase() {
		if (function_exists('getDBConfigValue')) {
			$this->passPhrase = getDBConfigValue('general.passphrase', '0');
		}
	}

	public function setPassPhrase($pp) {
		$this->passPhrase = $pp;
	}

	public function setTimeOutInSeconds($timeout) {
		$this->timeoutrc = $timeout;
	}

	public function resetTimeOut() {
		$this->timeoutrc = self::DEFAULT_TIMEOUT_RECEIVE;
	}

	public function getLastRequest() {
		return $this->lastRequest;
	}
	
	protected function cURLStatusSave() {
		$_SESSION['ML_'.__CLASS__.'_UseCURL'] = $this->cURLStatus;
		if (function_exists('__ml_useCURL')) {
			if ($this->cURLStatus['force']) {
				__ml_useCURL('ForceCURL');
			} else {
				__ml_useCURL($this->cURLStatus['use']);
			}
		}
	}

	protected function cURLStatusInit() {
		$key = 'ML_'.__CLASS__.'_UseCURL';
		// Status saved by an older module version may still point to plain HTTP or to the socket without TLS.
		// It is only taken over when it was written by this transport.
		if (   isset($_SESSION[$key])
		    && is_array($_SESSION[$key])
		    && isset($_SESSION[$key]['use'], $_SESSION[$key]['v'])
		    && ($_SESSION[$key]['v'] === self::TRANSPORT_STATUS_VERSION)
		) {
			$this->cURLStatus = array_merge($this->cURLStatus, $_SESSION[$key]);
			return;
		}

		// Start from the shared cURL setting: MAGNA_USE_CURL, or cURL turned off by the file loader after a timeout.
		if (function_exists('__ml_useCURL')) {
			$use = (bool)__ml_useCURL();
		} else {
			$use = function_exists('curl_init');
			if (defined('MAGNA_USE_CURL') && is_bool(MAGNA_USE_CURL)) {
				$use = MAGNA_USE_CURL;
			}
		}
		// A cURL without HTTPS is no transport for the API, the TLS socket takes over then.
		$this->cURLStatus['use'] = $use && $this->curlSupportsHttps();
		$this->cURLStatusSave();
	}

	protected function curlSupportsHttps() {
		if (!function_exists('curl_init') || !function_exists('curl_version')) {
			return false;
		}
		$cURLVersion = curl_version();
		return is_array($cURLVersion)
			&& isset($cURLVersion['protocols'])
			&& is_array($cURLVersion['protocols'])
			&& in_array('https', $cURLVersion['protocols']);
	}

	/**
	 * The API is only reached over HTTPS. An http:// URL from the configuration or from an older module version is
	 * switched to https:// on the same host.
	 */
	protected function toHttps($url) {
		if (stripos($url, 'http://') === 0) {
			return 'https://'.substr($url, 7);
		}
		return $url;
	}

	/**
	 * The list of trusted root certificates shipped with the module (Mozilla, via curl.se). It is used when the
	 * certificate store of the shop server is missing or cannot verify the API certificate.
	 *
	 * @return string|bool The path, or false when the file is not there.
	 */
	protected function caBundleFile() {
		if (!defined('DIR_MAGNALISTER_FS')) {
			return false;
		}
		$file = DIR_MAGNALISTER_FS.'resource/cacert.pem';
		return is_readable($file) ? $file : false;
	}

	/**
	 * cURL errors that mean the certificate of the API could not be verified (CURLE_PEER_FAILED_VERIFICATION = 51,
	 * CURLE_SSL_CACERT = 60, CURLE_SSL_CACERT_BADFILE = 77, CURLE_SSL_ISSUER_ERROR = 83). The request has not
	 * left the shop then.
	 */
	protected function isCertificateError($errno) {
		return in_array((int)$errno, array(51, 60, 77, 83));
	}

	/**
	 * cURL errors that mean this cURL could not set up TLS with the API: CURLE_UNSUPPORTED_PROTOCOL (1),
	 * CURLE_NOT_BUILT_IN (4), CURLE_SSL_CONNECT_ERROR (35), CURLE_SSL_ENGINE_NOTFOUND (53),
	 * CURLE_SSL_ENGINE_SETFAILED (54), CURLE_SSL_CIPHER (59), CURLE_SSL_ENGINE_INITFAILED (66).
	 * Some TLS libraries (NSS, Schannel, older GnuTLS) also report a failed certificate check as 35.
	 */
	protected function isTlsSetupError($errno) {
		return in_array((int)$errno, array(1, 4, 35, 53, 54, 59, 66));
	}

	/**
	 * An SSL version from MAGNA_CURLOPT_SSLVERSION (an old support setting) is only used when it asks for at least
	 * TLS 1.2 (CURL_SSLVERSION_TLSv1_2 = 6). Lower values could pin an old version that the API does not speak.
	 */
	protected function applySslVersion($connection) {
		if (defined('MAGNA_CURLOPT_SSLVERSION') && ((int)MAGNA_CURLOPT_SSLVERSION >= 6)) {
			curl_setopt($connection, CURLOPT_SSLVERSION, MAGNA_CURLOPT_SSLVERSION);
		}
	}

	/**
	 * Only what is needed to place a TLS error: no passphrase, no request content.
	 */
	protected function diagnosticRequest() {
		$request = array();
		foreach (array('ACTION', 'SUBSYSTEM') as $field) {
			if (isset($this->lastRequest[$field])) {
				$request[$field] = $this->lastRequest[$field];
			}
		}
		return $request;
	}

	/**
	 * The request as callers save it to send it again later. submitRequest() adds the passphrase again then.
	 */
	protected function queueableRequest() {
		$request = $this->lastRequest;
		unset($request['PASSPHRASE']);
		return $request;
	}

	protected function hostOf($url) {
		$host = parse_url($url, PHP_URL_HOST);
		return htmlspecialchars(is_string($host) ? $host : '', ENT_QUOTES);
	}

	/**
	 * Ends a request whose secure connection could not be set up or verified. Nothing has been sent, and nothing is
	 * sent over another way. The error carries no passphrase and no request content.
	 */
	protected function throwTlsError($url, $reason, $curRequestTime) {
		$message = sprintf(
			defined('ML_INTERNAL_API_TLS_ERROR')
				? ML_INTERNAL_API_TLS_ERROR
				: 'The secure connection (HTTPS) to the magnalister server %s failed: %s',
			$this->hostOf($url),
			htmlspecialchars($reason, ENT_QUOTES)
		);
		$e = new MagnaException($message, MagnaException::NO_RESPONSE, $this->diagnosticRequest(), '', $curRequestTime);
		MagnaError::gi()->addMagnaException($e);
		$this->timePerRequest[] = array (
			'request' => $this->diagnosticRequest(),
			'time' => $curRequestTime,
			'status' => 'TLS_ERROR',
		);
		throw $e;
	}

	/**
	 * Ends a request that failed on the network: timeout, DNS, connection refused or reset. The code TIMEOUT lets
	 * callers save the request and send it again later, as they did before.
	 *
	 * @param string $reason Empty for a plain timeout, otherwise the network error.
	 */
	protected function throwTimeout($response, $curRequestTime, $status, $url = '', $reason = '') {
		if ($reason === '') {
			$message = ML_INTERNAL_API_TIMEOUT;
		} else {
			$message = sprintf(
				defined('ML_INTERNAL_API_CONNECTION_ERROR')
					? ML_INTERNAL_API_CONNECTION_ERROR
					: 'The connection to the magnalister server %s failed: %s',
				$this->hostOf($url),
				htmlspecialchars($reason, ENT_QUOTES)
			);
		}
		$e = new MagnaException($message, MagnaException::TIMEOUT, $this->queueableRequest(), $response, $curRequestTime);
		MagnaError::gi()->addMagnaException($e);
		$this->timePerRequest[] = array (
			'request' => $this->queueableRequest(),
			'time' => $curRequestTime,
			'status' => $status,
		);
		throw $e;
	}

	protected function fwrite_stream($fp, $string) {
		for ($written = 0, $len = strlen($string); $written < $len; $written += $fwrite) {
			$fwrite = fwrite($fp, substr($string, $written));
			if ($fwrite === false) {
				return $written;
			}
		}
		return $written;
	}

	/**
	 * Opens a TLS connection that checks the certificate chain and the host name before anything is sent.
	 *
	 * @param string|bool $caFile   The shipped root certificates, or false for the store of the shop server.
	 * @param string      $errstr   The reason when it failed.
	 * @param bool        $tlsError Whether it failed at TLS (certificate, handshake) and not on the network.
	 */
	protected function openTlsSocket($host, $port, $caFile, &$errstr, &$tlsError) {
		$ssl = array (
			'verify_peer' => true,
			'verify_peer_name' => true,
			'peer_name' => $host,
			'allow_self_signed' => false,
			'SNI_enabled' => true,
			'disable_compression' => true,
		);
		if ($caFile !== false) {
			$ssl['cafile'] = $caFile;
		}
		if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
			$ssl['crypto_method'] = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT
				| (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT') ? STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT : 0);
		}
		$errno = 0;
		$errstr = '';
		$tlsError = false;
		// PHP reports the TLS reason only as warnings: collect them for this call.
		$warnings = array();
		set_error_handler(function ($level, $message) use (&$warnings) {
			$warnings[] = $message;
			return true;
		});
		$fp = stream_socket_client(
			'ssl://'.$host.':'.$port, $errno, $errstr, $this->timeoutsn, STREAM_CLIENT_CONNECT,
			stream_context_create(array('ssl' => $ssl))
		);
		restore_error_handler();
		if (!is_resource($fp)) {
			$all = trim($errstr.' '.implode(' ', $warnings));
			$tlsError = (bool)preg_match('/certificate|SSL operation failed|SSL routines|crypto|handshake|did not match/i', $all);
			$errstr = substr(($all !== '') ? $all : 'connection failed', 0, 500);
		}
		return $fp;
	}

	/**
	 * Transport for shops without a usable cURL: a socket over verified TLS. There is no unencrypted way.
	 */
	protected function file_post_contents($url, $request, $stripHeaders = true) {
		$eol = "\r\n";
		$requestTime = microtime(true);

		$url = $this->toHttps($url);
		$parts = parse_url($url);
		if (!is_array($parts) || !isset($parts['scheme'], $parts['host']) || (strtolower($parts['scheme']) !== 'https')) {
			$this->throwTlsError($url, 'no HTTPS address configured', 0);
		}
		if (!extension_loaded('openssl')) {
			$this->throwTlsError($url, 'neither cURL with HTTPS nor the PHP extension openssl is available', 0);
		}
		$port = isset($parts['port']) ? (int)$parts['port'] : 443;
		$path = isset($parts['path']) ? $parts['path'] : '/';

		$login = isset($parts['user']) ? $parts['user'].(isset($parts['pass']) ? ':'.$parts['pass'] : '') : '';
		$headers =
			"POST ".$path." HTTP/1.0".$eol.
			"Host: ".$parts['host'].$eol.
			"Referer: ".MLShop::gi()->getBaseUrl().$eol.
			"User-Agent: MagnaConnect NativeVersion".$eol.
			(($login != '') ? "Authorization: Basic ".base64_encode($login).$eol : '').
			"Content-Type: text/plain".$eol.
			"Content-Length: ".strlen($request).$eol.$eol.
			$request;

		$caFile = $this->cURLStatus['cainfo'] ? $this->caBundleFile() : false;
		$errstr = '';
		$tlsError = false;
		$fp = $this->openTlsSocket($parts['host'], $port, $caFile, $errstr, $tlsError);
		if (!is_resource($fp) && $tlsError && ($caFile === false) && (($caBundle = $this->caBundleFile()) !== false)) {
			// The certificate store of the shop server may be missing or outdated: use the shipped one from now on.
			$this->cURLStatus['cainfo'] = true;
			$this->cURLStatusSave();
			$fp = $this->openTlsSocket($parts['host'], $port, $caBundle, $errstr, $tlsError);
		}
		if (!is_resource($fp)) {
			$curRequestTime = microtime(true) - $requestTime;
			if ($tlsError) {
				$this->throwTlsError($url, $errstr, $curRequestTime);
			}
			$this->throwTimeout('', $curRequestTime, 'TIMEOUT (Send)', $url, $errstr);
		}

		$this->fwrite_stream($fp, $headers);

		// Blocking reads, so that the receive timeout applies.
		stream_set_timeout($fp, $this->timeoutrc);

		$result = '';
		$info = stream_get_meta_data($fp);
		while ((!feof($fp)) && (!$info['timed_out'])) {
			$result .= fgets($fp, 4096);
			$info = stream_get_meta_data($fp);
		}
		fclose($fp);

		$curRequestTime = microtime(true) - $requestTime;

		if ($info['timed_out']) {
			$this->throwTimeout($result, $curRequestTime, 'TIMEOUT (Receive)');
		}

		if ($stripHeaders && (($nlpos = strpos($result, "\r\n\r\n")) !== false)) { // removes headers
			$result = substr($result, $nlpos + 4);
		}

		$this->requestTime += $curRequestTime;

		return $result;
	}

	/**
	 * Tells whether the request left over the connection. Over HTTPS that means the secure connection was up.
	 */
	protected function requestWasSent($connection) {
		return curl_getinfo($connection, CURLINFO_REQUEST_SIZE) > 0;
	}

	/**
	 * Sends the request over HTTPS with a verified certificate chain and host name. There is no fallback to plain
	 * HTTP or to an unverified connection, only to the TLS socket, which verifies the same way.
	 *
	 * @param int $attempt How often this request was already sent again after it could not leave the shop.
	 */
	protected function curlRequest($url, $request, $attempt = 0) {
		if (!$this->cURLStatus['use']) {
			return $this->file_post_contents($url, $request);
		}

		$url = $this->toHttps($url);
		if (stripos($url, 'https://') !== 0) {
			$this->throwTlsError($url, 'no HTTPS address configured', 0);
		}
		$caFile = $this->cURLStatus['cainfo'] ? $this->caBundleFile() : false;

		$connection = curl_init();
		curl_setopt($connection, CURLOPT_URL, $url);
		curl_setopt($connection, CURLOPT_SSL_VERIFYPEER, true);
		curl_setopt($connection, CURLOPT_SSL_VERIFYHOST, 2);
		if ($caFile !== false) {
			curl_setopt($connection, CURLOPT_CAINFO, $caFile);
		}
		$this->applySslVersion($connection);
		curl_setopt($connection, CURLOPT_USERAGENT, "MagnaConnect cURLVersion (SSL)");
		curl_setopt($connection, CURLOPT_FRESH_CONNECT, true);
		curl_setopt($connection, CURLOPT_REFERER, MLShop::gi()->getBaseUrl());
		curl_setopt($connection, CURLOPT_POST, true);
		curl_setopt($connection, CURLOPT_POSTFIELDS, $request);
		curl_setopt($connection, CURLOPT_TIMEOUT, $this->timeoutrc);
		curl_setopt($connection, CURLOPT_CONNECTTIMEOUT, $this->timeoutsn);
		curl_setopt($connection, CURLOPT_RETURNTRANSFER, 1);

		$requestTime = microtime(true);
		$response = curl_exec($connection);
		$curRequestTime = microtime(true) - $requestTime;
		$this->requestTime += $curRequestTime;

		$errno = curl_errno($connection);
		$error = curl_error($connection);
		$sent = $this->requestWasSent($connection);
		curl_close($connection);

		if ($errno == 0) {
			$this->cURLStatus['force'] = true;
			$this->cURLStatusSave();
			return $response;
		}

		/* This detects a very seldom cURL bug, where cURL doesn't close the connection,
		 * even though it received everything in time. The connection is closed just because of
		 * of a timeout. The response is complete, so it is used.
		 */
		if (   ($errno == CURLE_OPERATION_TIMEOUTED)
		    && is_string($response)
		    && (strpos($response, '{#') !== false)
		    && (strpos($response, '#}') !== false)
		) {
			return $response;
		}

		if (   !$sent
		    && ($this->isCertificateError($errno) || ($errno == 35))
		    && ($caFile === false)
		    && ($this->caBundleFile() !== false)
		) {
			// The certificate store of the shop server is missing or cannot verify the API: use the shipped one
			// from now on in this session.
			$this->cURLStatus['cainfo'] = true;
			$this->cURLStatusSave();
			return $this->curlRequest($url, $request, $attempt);
		}

		if ($sent) {
			// The request went out, so it is not sent again here. TIMEOUT lets the caller save it for later.
			if ($errno == CURLE_OPERATION_TIMEOUTED) {
				$this->throwTimeout(is_string($response) ? $response : '', $curRequestTime, 'TIMEOUT (Receive)');
			}
			$this->throwTimeout('', $curRequestTime, 'CONNECTION_ERROR', $url, $error);
		}

		if ($this->isCertificateError($errno)) {
			$this->throwTlsError($url, $error, $curRequestTime);
		}

		if ($this->isTlsSetupError($errno)) {
			if (extension_loaded('openssl')) {
				// This cURL cannot set up TLS with the API, PHP itself may (e.g. cURL built against an old OpenSSL):
				// use the verified TLS socket from now on in this session.
				$this->cURLStatus['use'] = false;
				$this->cURLStatus['force'] = false;
				$this->cURLStatusSave();
				return $this->file_post_contents($url, $request);
			}
			$this->throwTlsError($url, $error, $curRequestTime);
		}

		if ($attempt < self::HTTPS_CONNECT_RETRIES) {
			// The request never left the shop, e.g. a short network failure: send it once more, again over HTTPS.
			return $this->curlRequest($url, $request, $attempt + 1);
		}

		if ($errno == CURLE_OPERATION_TIMEOUTED) {
			$this->throwTimeout('', $curRequestTime, 'TIMEOUT (Send)');
		}
		$this->throwTimeout('', $curRequestTime, 'CONNECTION_ERROR', $url, $error);
	}

	protected function finalizeRequest(&$requestFields) {
		$requestFields['PASSPHRASE'] = $this->passPhrase;
		if (MAGNA_DEBUG) {
			$requestFields['ECHOREQUEST'] = true;
		}
		if (!isset($requestFields['SUBSYSTEM'])) {
			$requestFields['SUBSYSTEM'] = $this->subsystem;
		}
		
		$requestFields['LANGUAGE'] = $this->language;
		$requestFields['CLIENTVERSION'] = LOCAL_CLIENT_VERSION;
		$requestFields['CLIENTBUILDVERSION'] = CLIENT_BUILD_VERSION;
		$requestFields['SHOPSYSTEM'] = SHOPSYSTEM;

        if (defined('SHOPSYSTEM_GAMBIO_CLOUD') && SHOPSYSTEM_GAMBIO_CLOUD === true) {
            $requestFields['SHOPSYSTEM'] = 'gambiocloud';
        }

	}

	protected function decodeResponse($response, $timePerRequest) {
		if (MAGNA_DEBUG && isset($_SESSION['MagnaRAW']) && ($_SESSION['MagnaRAW'] == 'true')) {
			echo print_m($response, $this->apiUrl);
		}

		$startPos = strpos($response, '{#') + 2;
		$endPos = strrpos($response, '#}') - $startPos;
		$cResponse = substr($response, $startPos, $endPos);

		if (version_compare(PHP_VERSION, '5.2.0', '>=')) {
			$result = base64_decode($cResponse, true);
		} else {
			$result = base64_decode($cResponse);
		}

		if ($result !== false) {
			try {
				$result = json_decode($result, true);
			} catch (Exception $e) {}
		}

		if (!is_array($result)) {
			$e = new MagnaException(ML_ERROR_UNKNOWN, MagnaException::UNKNOWN_ERROR, $this->lastRequest, $response, $timePerRequest['time']);
			MagnaError::gi()->addMagnaException($e);
			$timePerRequest['status'] = 'UNKNOWN';
			$this->timePerRequest[] = $timePerRequest;
			throw $e;
		}
		
		if (MAGNA_DEBUG && isset($_SESSION['MagnaRAW']) && ($_SESSION['MagnaRAW'] == 'true')) {
			echo print_m($result);
		}
		
		return $result;
	}
	
	protected function preprocessResult($result, $response, &$timePerRequest) {
		if (!isset($result['STATUS'])) {
			$e = new MagnaException(
				html_entity_decode(ML_INTERNAL_INVALID_RESPONSE, ENT_NOQUOTES), 
				MagnaException::INVALID_RESPONSE, 
				$this->lastRequest, 
				(is_array($result) ? $result : $response),
				$timePerRequest['time']
			);
			MagnaError::gi()->addMagnaException($e);
			$timePerRequest['status'] = 'INVALID_RESPONSE';
			$this->timePerRequest[] = $timePerRequest;
			throw $e;
		}

		if ($result['STATUS'] == 'ERROR') {
			$msg = '';
			if (isset($result['ERRORS'])) {
				foreach ($result['ERRORS'] as $error) {
					if (isset($error['ERRORLEVEL']) && $error['ERRORLEVEL'] == 'FATAL') {
						$msg = $error['ERRORMESSAGE'];
						break;
					}
				}
			}
			$e = new MagnaException(
				($msg != '' ) ? $msg : ML_INTERNAL_API_CALL_UNSUCCESSFULL,
				MagnaException::NO_SUCCESS,
				$this->lastRequest,
				$result,
				$timePerRequest['time']
			);
			$timePerRequest['status'] = 'API_ERROR';
			$this->timePerRequest[] = $timePerRequest;
			MagnaError::gi()->addMagnaException($e);
			throw $e;
		}
		if (array_key_exists('DEBUG', $result)) {
			unset($result['DEBUG']);
		}
		$timePerRequest['status'] = $result['STATUS'];
	}

	protected function getFromShortTimeCache($requestHash) {
		if (isset($this->cacheShortTime[$requestHash])) {
			return $this->cacheShortTime[$requestHash];
		}
		return false;
	}
	
	protected function setShortTimeCache($requestHash, $response) {
		if (is_string($response) && (strlen($response) > $this->cacheShortTimeMaxSize)) {
			return;
		}
		$this->cacheShortTime[$requestHash] = $response;
	}

	/**
	 * Submit a request, reusing an identical response from cache.
	 *
	 * Two cache layers:
	 *   L1 — in-memory, always on, valid for the current request only.
	 *   L2 — persistent file cache under magnalister/cache/, used only when $ttl > 0,
	 *        expiring $ttl seconds after it was written (file mtime).
	 *
	 * Only successful (array) responses are cached — errors/false are never stored.
	 * Pass $ttl = 0 for calls whose result must stay fresh across requests (e.g. IsAuthed):
	 * that keeps the L1 per-request cache but skips persistence.
	 *
	 * Pass $purge = true when the cached answer is known to be out of date: both layers are dropped
	 * and the request is sent again, so this request and the later ones get the new answer.
	 *
	 * @param array $requestFields The request fields
	 * @param int   $ttl Persistent cache lifetime in seconds; 0 disables persistence.
	 * @param bool  $purge Drop the cached answer and fetch it again.
	 * @return array|bool The response, or false on empty/failed request.
	 */
	public function submitRequestCached($requestFields, $ttl = 1800, $purge = false) {
		if (!is_array($requestFields) || empty($requestFields)) {
			return false;
		}
		
		/* Key on the payload that is really sent, not on the caller's raw fields:
		 * finalizeRequest() still adds passphrase, language, subsystem, client
		 * versions and shopsystem. Keying on the raw fields would serve a cached
		 * response after an account, passphrase or admin language change. */
		$requestHash = md5($this->encodeRequest($this->finalizeRequestFields($requestFields)).'_cached');

		if ($purge) {
			// Drop both layers first: a failed fetch must not leave the old answer behind. The whole
			// in-memory cache goes: submitRequest() keeps the raw answer of the same request under a
			// key of its own and would replay it instead of asking the service again.
			$this->cacheShortTime = array();
			$file = $this->getPersistentCacheFile($requestHash);
			if (is_file($file)) {
				@unlink($file);
			}
		}

		// L1: in-memory (this request).
		$cached = $this->getFromShortTimeCache($requestHash);
		if ($cached !== false) {
			return $cached;
		}

		// L2: persistent file cache with TTL.
		$cached = $this->getFromPersistentCache($requestHash, $ttl);
		if ($cached !== false) {
			$this->setShortTimeCache($requestHash, $cached);
			return $cached;
		}

		$result = $this->submitRequest($requestFields);

		/* Cache only successful responses. An empty reply comes back as
		   array('ERRORS' => ...), so is_array() alone would persist a transient
		   failure for the whole TTL - up to 24 h for some callers. */
		if (is_array($result) && empty($result['ERRORS'])) {
			$this->setShortTimeCache($requestHash, $result);
			$this->setPersistentCache($requestHash, $result, $ttl);
		}
		return $result;
	}

	protected function getPersistentCacheFile($requestHash) {
		return DIR_MAGNALISTER_FS.'cache/apicache_'.$requestHash.'.json';
	}

	/**
	 * Read a persisted response if the file exists and is younger than $ttl.
	 * @return array|bool The cached array, or false when disabled/missing/expired.
	 */
	protected function getFromPersistentCache($requestHash, $ttl) {
		if ($ttl <= 0) {
			return false;
		}
		$file = $this->getPersistentCacheFile($requestHash);
		if (!is_file($file)) {
			return false;
		}
		$mtime = @filemtime($file);
		if ($mtime === false || (time() - $mtime) >= $ttl) {
			return false; // expired
		}
		$raw = @file_get_contents($file);
		if ($raw === false || $raw === '') {
			return false;
		}
		$data = json_decode($raw, true);
		return is_array($data) ? $data : false;
	}

	/**
	 * Persist a successful response. No-op when $ttl <= 0 or the cache dir is absent.
	 * Writes atomically (temp file + rename) so concurrent reads never see a partial file.
	 */
	protected function setPersistentCache($requestHash, $response, $ttl) {
		if ($ttl <= 0 || !is_array($response)) {
			return;
		}
		$dir = DIR_MAGNALISTER_FS.'cache/';
		if (!is_dir($dir) || !is_writable($dir)) {
			return; // cache is best-effort; never fatal
		}
		$json = json_encode($response);
		if ($json === false) {
			return;
		}
		$file = $this->getPersistentCacheFile($requestHash);
		$tmp = $file.'.'.getmypid().'.tmp';
		if (@file_put_contents($tmp, $json, LOCK_EX) !== false) {
			@rename($tmp, $file);
		}
	}

	/**
	 * Merge addRequestProps and apply finalizeRequest(): produces the field set
	 * that submitRequest() actually sends, including passphrase, language,
	 * subsystem, client versions and shopsystem.
	 *
	 * @param array $requestFields
	 * @return array The finalized fields.
	 */
	protected function finalizeRequestFields($requestFields) {
		if (!empty($this->addRequestProps)) {
			$requestFields = array_merge(
				$this->addRequestProps,
				$requestFields
			);
		}
		
		$this->finalizeRequest($requestFields);
		
		return $requestFields;
	}
	
	/**
	 * Encode finalized fields into the exact payload that is POSTed to the API.
	 * md5() of the return value is the canonical identity of a request and is
	 * therefore the only correct cache key.
	 *
	 * @param array $requestFields Fields as returned by finalizeRequestFields().
	 * @return string The base64 encoded request.
	 */
	protected function encodeRequest($requestFields) {
		/* Add the shop base URL as the BLACKMAGIC field expected by the API. */
		$requestFields['BLACKMAGIC'] = strtr(
			base64_encode(MLShop::gi()->getBaseUrl()),
			'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/=',
			'tfSX9JY+m0jZCcNp6zW=ydAiL7P4H1BnOwGQrsKlRh8ovFq/gDbUaT3MVEuIx5ek2'
		);
		arrayEntitiesToUTF8($requestFields);
		
		return base64_encode(json_encode($requestFields));
	}
	
	public function submitRequest($requestFields) {
		if (!is_array($requestFields) || empty($requestFields)) {
			return false;
		}
		
		$requestFields = $this->finalizeRequestFields($requestFields);
		
		/* Requests is complete, save it. */
		$this->lastRequest = $requestFields;
		#echo print_m($this->lastRequest, (strpos(DIR_WS_CATALOG, HTTP_SERVER) === 0) ? DIR_WS_CATALOG : HTTP_SERVER.DIR_WS_CATALOG);
		if (ML_LOG_API_REQUESTS) file_put_contents(DIR_MAGNALISTER_FS.'debug.log', print_m($this->lastRequest, 'API Request ('.date('Y-m-d H:i:s').')', true)."\n", FILE_APPEND);
		
		$requestString = $this->encodeRequest($requestFields);
		$requestHash = md5($requestString);
		
		#echo print_m($requestFields['ACTION'].' '.$requestHash);
		
		$_timer = microtime(true);
		$response = $this->getFromShortTimeCache($requestHash);
		if ($response === false) {
			if (function_exists("curl_version")) {
				$response = $this->curlRequest($this->apiUrl, $requestString);
			} else {
				$response = $this->file_post_contents($this->apiUrl, $requestString);
			}
		} else {
			#echo print_m('Cache');
		}
		$timePerRequest = array (
			'apiurl' => $this->apiUrl,
			'request' => $requestFields,
			'time' => microtime(true) - $_timer,
			'status' => 'ERROR'
		);
		
		if (empty($response)) {
			return array ('ERRORS' => array('Empty response from magnalister server'));
		}
		/* Cache only after the empty check, so a failed call is retried instead of
		   being replayed from cache for the rest of this request. */
		$this->setShortTimeCache($requestHash, $response);
		$result = $this->decodeResponse($response, $timePerRequest);
		
		$this->preprocessResult($result, $response, $timePerRequest);
		
		$this->timePerRequest[] = $timePerRequest;
		
		if (isset($result['Client'])) {
			$result['Client'] = array (
				'Connect' => $result['Client'],
			);
		}
		$result['Client']['Time'] = $timePerRequest['time'];
		
		return $result;
	}
	
	public function getRequestTime() {
		return $this->requestTime;
	}
	
	public function getTimePerRequest() {
		return $this->timePerRequest;
	}

}
