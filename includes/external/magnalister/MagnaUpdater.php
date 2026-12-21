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

# Rueckgabewerte
define('MagnaUpdaterUpdatedFiles', 1000);
define('MagnaUpdaterNoUpdateNeeded', 1001);
define('MagnaUpdaterWroteFiles', 1005);

define('MagnaUpdaterFailedOnUpdatingFiles', 3003);
define('MagnaUpdaterFailedOnLoadingFileList', 3004);
define('MagnaUpdaterFailedOnLoadingFile', 3005);
define('MagnaUpdaterFailedOnWritingFile', 3006);
define('MagnaUpdaterSpecialFileListInvalid', 3007);

define('MagnaUpdaterDirectoryNotWritable', 3008);
define('MagnaUpdaterFileNotWritable', 3009);

define('MagnaUpdaterSafeMode', 3020);

define('MagnaUpdaterManifestInvalid', 3010);
define('MagnaUpdaterFileListNotSigned', 3011);
define('MagnaUpdaterFileSignatureMismatch', 3012);

class MagnaUpdater {
	const DEBUG = false;
	/* First line of the signed message, see ManifestSigner::SIGNATURE_CONTEXT in the update server handlers. */
	const MANIFEST_SIGNATURE_CONTEXT = "magnalister-update-manifest-v1\n";
	const ECHO_LOG = false;
	
	private $updaterRoot = '';
	private $updaterAllErrors = array();
	private $magnaUpdateDir = '';
	private $currentClientVersion = array();
	private $localClientVersion = array();
	private $paths = array();
	
	private $fileQueue = array();

	/* The checked manifest of this update (see loadManifest()), or null before the first update with signing keys. */
	private $manifest = null;
	
	private $logFile = '';
	
	private $dirsToIgnore = array (
		'contribs', 'Receipts', 'logs'
	);
	private $filesToIgnore = array (
		'.', '..', '.svn', '.htaccess', 'php.ini', 'magnabundle.dat', 'magnadevconf.php'
	);
	
	private $cgiHack = false;
	
	# Konstruktor
	#
	public function __construct($currentClientVersion, $localClientVersion, $paths = array()) {
		/* Wird intern zum Erzeugen von releases recycled. */
		if (empty($paths)) {
			$this->paths = array (
				'DIR_FS_DOCUMENT_ROOT' => DIR_FS_DOCUMENT_ROOT,
				'DIR_FS_ADMIN' => DIR_FS_ADMIN,
				'DIR_MAGNALISTER' => DIR_MAGNALISTER_FS,
			);
		} else {
			$this->paths = $paths;
		}
		# File-Stammordner auf dem Magna-Server.
		$this->updaterRoot = MAGNA_UPDATE_FILEURL;
		$this->magnaUpdateDir = MAGNA_PLUGIN_DIR;
		$this->currentClientVersion = $currentClientVersion;
		$this->localClientVersion = $localClientVersion;
		
		$this->cgiHack = isset($_SERVER['GATEWAY_INTERFACE']) && (stripos($_SERVER['GATEWAY_INTERFACE'], 'cgi') !== false);
		$this->cgiHack = false;
		
		if (is_dir($this->paths['DIR_MAGNALISTER'].'logs/') && is_writable($this->paths['DIR_MAGNALISTER'].'logs/')) {
			$this->logFile = $this->paths['DIR_MAGNALISTER'].'logs/MagnaUpdate.txt';
			file_put_contents($this->logFile, '=== UPDATE START ['.date('Y-m-d H:i:s')."] ===\n");
		}
	}
	
	public function checkMinimalFilePermissions($list = 'permissions.list') {
		$isWritable = true; /* hope for the best, fear the rest */
		if (!is_writable($this->paths['DIR_MAGNALISTER'])) {
			$this->updaterAllErrors[] = array(
				'file' => $this->paths['DIR_MAGNALISTER'],
				'error' => MagnaUpdaterDirectoryNotWritable
			);
			return false; /* no need to check anything beyond that */
		}
		if (file_exists($this->paths['DIR_MAGNALISTER'].$list)) {	
			$fileList = $this->getFileList($this->paths['DIR_MAGNALISTER'].$list, true);
			if (is_array($fileList) && !empty($fileList)) {
				foreach ($fileList as $file => $md5hash) {
					if (file_exists($this->paths['DIR_MAGNALISTER'].$file) && !is_writable($this->paths['DIR_MAGNALISTER'].$file)) {
						$this->updaterAllErrors[] = array(
							'file' => $this->paths['DIR_MAGNALISTER'].$file, 
							'error' => is_dir($this->paths['DIR_MAGNALISTER'].$file)
								? MagnaUpdaterDirectoryNotWritable
								: MagnaUpdaterFileNotWritable
						);
						$isWritable = false;
					}
				}
			}
		}
		return $isWritable;
	}

	public function checkFilePermissions() {
		$isWritable = $this->checkMinimalFilePermissions('files.list');
		
		if (file_exists($this->paths['DIR_MAGNALISTER'].'specialfiles.list')) {
			$fileList = $this->getFileList($this->paths['DIR_MAGNALISTER'].'specialfiles.list', true);
			if (is_array($fileList) && !empty($fileList)) {
				foreach ($fileList as $fileName => $md5hash) {
					list($fileName, $where, $destination) = explode("\t", $fileName);
					if (($fileName != '') && ($where != '') && ($destination != '')) {
						if ($where == 'root') {
							$destination = $this->paths['DIR_FS_DOCUMENT_ROOT'].$destination;
						} else if ($where == 'admin') {
							$destination = $this->paths['DIR_FS_ADMIN'].$destination;
						} else {
							/* meh. whatever */
							continue;
						}
						#echo $destination.' :: ';
						if (!is_writable($destination)) {
							#echo 'OK'."<br>\n";
							$this->updaterAllErrors[] = array(
								'file' => str_replace($_SERVER['DOCUMENT_ROOT'].'/', '', $destination),
								'error' => MagnaUpdaterFileNotWritable
							);
							$isWritable = false;
						} else {
							#echo 'FAIL'."<br>\n";
						}
					}
				}
			}
		}
		return $isWritable;
	}
	
	public function update() {
		if (MAGNA_SAFE_MODE) {
			$this->updaterAllErrors[] = array('file' => '&mdash;', 'error' => MagnaUpdaterSafeMode);
			return MagnaUpdaterSafeMode;
		}
		
		ignore_user_abort('1');
		
		if (!$this->loadManifest()) {
			@file_put_contents($this->paths['DIR_MAGNALISTER'].'UpdaterError', serialize($this->getUpdaterAllErrors()));
			return MagnaUpdaterFailedOnUpdatingFiles;
		}
		
		$updateAllFilesSuccess = $this->updateAllFiles() === true;
		$updateSpecialFilesSuccess = $this->updateSpecialFiles() === true;
		
		$success = false;
		
		$this->log('$updateAllFilesSuccess :: '.($updateAllFilesSuccess ? 'true' : 'false')."\n");
		$this->log('$updateSpecialFilesSuccess :: '.($updateSpecialFilesSuccess ? 'true' : 'false')."\n");
		
		if ($updateAllFilesSuccess && $updateSpecialFilesSuccess) {
			$success = $this->flushFileQueue();
		}
		
		$this->log('$success :: '.($success ? 'true' : 'false')."\n");
		
		if ($success) {
			if (file_exists($this->paths['DIR_MAGNALISTER'].'UpdaterError')) {
				@unlink($this->paths['DIR_MAGNALISTER'].'UpdaterError');
			}
			# Neue Versionsnummer speichern.
			$version = $this->currentClientVersion;
			if ($this->manifest !== null) {
				// Channel and build of the checked manifest, for the check against older builds
				// (fetchManifest()). CLIENT_BUILD_VERSION comes from the unsigned ClientVersion answer and
				// may even come from another update server, so it is not used for that check.
				$version['CHANNEL'] = $this->manifest['channel'];
				if ($this->manifest['build'] !== false) {
					$version['MANIFEST_BUILD'] = $this->manifest['build'];
				}
			}
			if (function_exists('json_encode')) {
				$blob = json_encode($version);
			} else {
				$blob = encodeClientVersion($version);
			}
			file_put_contents($this->paths['DIR_MAGNALISTER'].'ClientVersion', $blob);
			return MagnaUpdaterUpdatedFiles;
		}
		
		@file_put_contents($this->paths['DIR_MAGNALISTER'].'UpdaterError', serialize($this->getUpdaterAllErrors()));
		return MagnaUpdaterFailedOnUpdatingFiles;
	}

	/**
	 * Loads the signed manifest of this update server (manifest.list, see generate_dirlist.php in the update server
	 * handlers) and checks it: signature with the keys installed in the shop (UpdateSigningKeys.php), format, channel
	 * and shop system of the update URL, and no older build within the same channel.
	 *
	 * Self-contained on purpose: magnalister.php has its own copy (magnaLoadUpdateManifest()). During an update the
	 * magnalister.php already installed runs together with this MagnaUpdater.php just downloaded, so they must not
	 * share a class or function: PHP would keep the older one, and this file would call what it does not have.
	 *
	 * Without installed keys (the first update to a version with signed updates) the update runs without a check, as
	 * before.
	 *
	 * @return bool false if the update must not run.
	 */
	private function loadManifest() {
		$this->manifest = null;
		$pluginDir = $this->paths['DIR_MAGNALISTER'];
		if (!is_file($pluginDir.'UpdateSigningKeys.php')) {
			$this->log(__METHOD__.' :: no signing keys installed, update without check'."\n");
			return true;
		}
		$error = '';
		$manifest = $this->fetchManifest($pluginDir, $error);
		if ($manifest === false) {
			$this->log(__METHOD__.' :: '.$error."\n");
			$this->updaterAllErrors[] = array(
				'file' => 'manifest.list ('.htmlspecialchars($error, ENT_QUOTES, 'UTF-8').')',
				'error' => MagnaUpdaterManifestInvalid
			);
			return false;
		}
		$this->manifest = $manifest;
		return true;
	}

	/**
	 * @return array|false array('channel', 'system', 'build', 'files' => path => sha256, 'targets'), or false.
	 */
	private function fetchManifest($pluginDir, &$error) {
		// Always the keys installed in the shop, never keys from this download (see UpdateSigningKeys.php).
		$keys = include($pluginDir.'UpdateSigningKeys.php');
		if (!is_array($keys) || empty($keys)) {
			$error = 'no update signing keys installed';
			return false;
		}
		if (!function_exists('openssl_verify')) {
			$error = 'PHP extension openssl is missing';
			return false;
		}
		// The same query as for files.list (see getFileList()), so that both list the same files.
		$url = $this->updaterRoot.'magnalister/manifest.list';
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
		if (openssl_verify(self::MANIFEST_SIGNATURE_CONTEXT.$manifestJson, $signature, $keys[$envelope['key']], OPENSSL_ALGO_SHA256) !== 1) {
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
		$parts = array_values(array_filter(explode('/', (string)parse_url($this->updaterRoot, PHP_URL_PATH)), 'strlen'));
		$count = count($parts);
		$channel = ($count >= 2) ? $parts[$count - 2] : '';
		$system = ($count >= 2) ? $parts[$count - 1] : '';
		if (($manifest['channel'] !== $channel) || ($manifest['system'] !== $system)) {
			$error = 'manifest is for '.$manifest['channel'].'/'.$manifest['system'].', not for '.$channel.'/'.$system;
			return false;
		}
		// No older build within the same channel, compared with the build of the last checked manifest
		// (MANIFEST_BUILD). A change of the channel (e.g. from "updatedebug" back to "update") may go to a lower build.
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
	 * Whether content is exactly the file of the manifest. Path relative to the update URL, e.g. "magnalister/init.php".
	 */
	private function manifestMatches($path, $content) {
		if (!isset($this->manifest['files'][$path]) || !is_string($this->manifest['files'][$path]) || !is_string($content)) {
			return false;
		}
		return hash_equals(strtolower($this->manifest['files'][$path]), hash('sha256', $content));
	}

	/**
	 * The signed target of a special file: array(base, path), base "root" or "admin", or false.
	 */
	private function manifestTargetOf($path) {
		if (!isset($this->manifest['targets'][$path]) || !is_array($this->manifest['targets'][$path])
			|| (count($this->manifest['targets'][$path]) !== 2)
		) {
			return false;
		}
		return array_values($this->manifest['targets'][$path]);
	}

	/**
	 * The file lists of the update (magnalister/*.list). The update server generates them on every request, so they are
	 * not in the manifest. They are only read as data (file names and hashes for the update and the permission check)
	 * and never executed, so they may be written without a check. Every other file must be in the manifest.
	 */
	private static function isUnsignedDataFile($path) {
		return in_array($path, array (
			'magnalister/files.list',
			'magnalister/manifest.list',
			'magnalister/permissions.list',
			'magnalister/specialfiles.list',
		), true);
	}

	/**
	 * Whether a path from a file list may be used to write in the shop: relative, without "..", backslash, drive letter
	 * or NUL. The file lists are not signed, so this is checked for every entry, directories included.
	 */
	private static function isSafeRelativePath($path) {
		if (!is_string($path) || ($path === '') || ($path[0] === '/') || (strpbrk($path, "\\:\0") !== false)) {
			return false;
		}
		return !in_array('..', explode('/', $path), true);
	}

	/**
	 * Whether a file list holds exactly the files of the manifest under a prefix. The lists themselves are not signed:
	 * a changed list could add a file, or drop one, which cleanDir() would then delete.
	 *
	 * @param array  $files     The file names of the list (relative to the prefix), directories end with "/".
	 * @param string $prefix    "magnalister/" for files.list, "" for specialfiles.list.
	 * @param string $listName  For the error message.
	 */
	private function fileListMatchesManifest($files, $prefix, $listName) {
		if ($this->manifest === null) {
			return true;
		}
		$listed = array();
		foreach ($files as $file) {
			if ($file === '') {
				continue;
			}
			// Every entry is used to write (files) or to create (directories) below the plugin directory.
			if (!self::isSafeRelativePath($file)) {
				$this->log(__METHOD__.' :: '.$listName.' has an unsafe path: '.$file."\n");
				$this->updaterAllErrors[] = array('file' => $listName, 'error' => MagnaUpdaterFileListNotSigned);
				return false;
			}
			if ((substr($file, -1) === '/') || self::isUnsignedDataFile($prefix.$file)) {
				continue;
			}
			$listed[$prefix.$file] = true;
		}
		$signed = array();
		foreach (array_keys($this->manifest['files']) as $path) {
			// The same files as skipped in the list above, so that both sides compare alike.
			if (!is_string($path) || (substr($path, -1) === '/') || self::isUnsignedDataFile($path)) {
				continue;
			}
			// A special file is one with a signed target, wherever it lies in the update tree (also below magnalister/).
			$isSpecialFile = isset($this->manifest['targets'][$path]);
			if (($prefix === 'magnalister/') ? !$isSpecialFile : $isSpecialFile) {
				$signed[$path] = true;
			}
		}
		$difference = array_merge(array_keys(array_diff_key($listed, $signed)), array_keys(array_diff_key($signed, $listed)));
		if (empty($difference)) {
			return true;
		}
		$this->log(__METHOD__.' :: '.$listName.' differs from the manifest: '.implode(', ', array_slice($difference, 0, 20))."\n");
		$this->updaterAllErrors[] = array('file' => $listName, 'error' => MagnaUpdaterFileListNotSigned);
		return false;
	}

	/**
	 * Whether specialfiles.list holds exactly the special files of the manifest, each once and with its signed target
	 * (base and path). Special files are written outside the plugin directory, so the target matters as much as the
	 * content: otherwise a changed list could write a signed file to another place in the shop.
	 *
	 * @param array $items The lines of the list without hash: "name\tbase\tpath".
	 */
	private function specialFileListMatchesManifest($items) {
		if ($this->manifest === null) {
			return true;
		}
		$names = array();
		foreach ($items as $item) {
			$parts = explode("\t", $item);
			if ((count($parts) !== 3)
				|| !self::isSafeRelativePath($parts[0])
				|| !self::isSafeRelativePath($parts[2])
				|| isset($names[$parts[0]])
				|| ($this->manifestTargetOf($parts[0]) !== array($parts[1], $parts[2]))
			) {
				$this->log(__METHOD__.' :: specialfiles.list does not match the manifest: '.str_replace("\t", ' ', $item)."\n");
				$this->updaterAllErrors[] = array('file' => 'specialfiles.list', 'error' => MagnaUpdaterFileListNotSigned);
				return false;
			}
			$names[$parts[0]] = true;
		}
		return $this->fileListMatchesManifest(array_keys($names), '', 'specialfiles.list');
	}

	# Den kompletten Fehlerspeicher auslesen.
	#
	public function getUpdaterAllErrors() {
		return $this->updaterAllErrors;
	}

	protected function log($message) {
		if (self::ECHO_LOG) {
			echo nl2br(htmlspecialchars($message));
			flush();
		}
		if (!empty($this->logFile)) {
			file_put_contents($this->logFile, $message, FILE_APPEND);
		}
	}

	private function mkdir($dir, $mode) {
		$this->log(__METHOD__.' ['.(is_writable($dir) ? 'W' : (is_readable($dir) ? 'R' : 'X')).'] :: '.$dir."\n");
		
		if (self::DEBUG) {
			return true;
		}
		
		return @mkdir($dir, $mode, true);
	}
	
	private function queueFileContents($path, $contents) {
		$base = dirname($path);
		$isWritable = (file_exists($path) && is_writable($path)) || (!file_exists($path) && file_exists($base) && is_writable($base));
		
		$this->log(__METHOD__.' [Q'.($isWritable ? 'W' : 'X').'] :: '.$path."\n");
		
		if ($this->cgiHack) {
			echo str_repeat(' ', 500);
			flush();
		}
		
		$this->fileQueue[$path] = $contents;
		
		return $isWritable;
	}
	
	private function filePutContents($path, $contents) {
		$this->log(__METHOD__.' :: '.$path."\n");
		
		if (self::DEBUG) {
			return true;
		}
		
		if ($this->cgiHack) {
			echo str_repeat(' ', 500);
			flush();
		}
		return file_put_contents($path, $contents);
	}
	
	protected function flushFileQueue() {
		#$this->log(__METHOD__.' :: '.print_r(array_keys($this->fileQueue), true)."\n");
		
		if (empty($this->fileQueue)) {
			return true;
		}
		foreach ($this->fileQueue as $path => $contents) {
			$this->filePutContents($path, $contents);
			unset($this->fileQueue[$path]);
		}
		
		return true;
	}
	
	# Ein File aktualisieren.
	#
	private function updateFile($origin, $name, $destination = false, $md5hash = '0') {
		/* a call to set_time_limit restarts the timeout counter from zero. */
		#$this->log(__METHOD__.' :: '.print_r(func_get_args(), true)."\n");
		
		@set_time_limit((int)ini_get('max_execution_time')); // (int) - type must be strict in PHP >8.1
		
		if ($destination === false) {
			$destination = $this->paths['DIR_MAGNALISTER'].$name;
		}
		$errFileName = str_replace($_SERVER['DOCUMENT_ROOT'].'/', '', $destination);
		
		# Existiert das Zielverzeichnis?
		$dir = (substr($destination, -1) == '/') ? $destination : dirname($destination);
		if (!is_dir($dir)) {
			$this->mkdir($dir, 0777);
		}

		if (substr($destination, -1) == '/') {
			return MagnaUpdaterWroteFiles;
		}
		/*
		echo '<pre>'.print_r(array(
			'name' => $name,
			'dest' => $destination,
			'md5'  => $md5hash,
		), true).'</pre>';
		//*/
		// The path in the manifest is relative to the update URL.
		$manifestPath = (string)substr($origin.$name, strlen($this->updaterRoot));
		$checkManifest = ($this->manifest !== null) && !self::isUnsignedDataFile($manifestPath);
		if ($checkManifest) {
			// The md5 of the file lists is not signed: an installed file is only kept if it matches the manifest.
			if (file_exists($destination) && $this->manifestMatches($manifestPath, file_get_contents($destination))) {
				return MagnaUpdaterWroteFiles;
			}
		} else if (file_exists($destination) && ($md5hash != '0') && (md5(file_get_contents($destination)) == $md5hash)) {
			return MagnaUpdaterWroteFiles;
		}

		$tdata = fileGetContents($origin.$name, $foobar, -1);
		if ($tdata === false) {
		// happened that it didn't succeed at first, wait a bit
			usleep(rand(300000, 987654));
			$tdata = fileGetContents($origin.$name, $foobar, -1);
		}
		if ($tdata === false) {
			$this->updaterAllErrors[] = array('file' => $name, 'error' => MagnaUpdaterFailedOnLoadingFile);
			return MagnaUpdaterFailedOnLoadingFile;
		}
		
		// Only content that matches the signed manifest is written.
		if ($checkManifest) {
			if (!$this->manifestMatches($manifestPath, $tdata)) {
				$this->log(__METHOD__.' :: does not match the manifest: '.$manifestPath."\n");
				$this->updaterAllErrors[] = array('file' => $name, 'error' => MagnaUpdaterFileSignatureMismatch);
				return MagnaUpdaterFileSignatureMismatch;
			}
		}
		
		# File lokal speichern.
		if ($this->queueFileContents($destination, $tdata) === false) {
			$this->updaterAllErrors[] = array('file' => $errFileName, 'error' => MagnaUpdaterFileNotWritable);
			return MagnaUpdaterFileNotWritable;
		}

		# Erfolgreich geschrieben
		return MagnaUpdaterWroteFiles;
	}

	private function arrayTrim(&$value) {
		$value = trim($value);
	}

	private function getFileList($path, $local = false) {
		# File-Liste laden
		if ($local) {
			$fileList = file_get_contents($path);
		} else {
			/* Pass a "special" GET parameter on to the file list URL, if one was given. */
			if (array_key_exists('special', $_GET) && $_GET['special'] !== null) {
				$path .= '?'.$_GET['special'];
			}
			
			$fileList = fileGetContents($path, $foobar, -1);
		}
		if ($fileList === false) {
			$this->updaterAllErrors[] = array('file' => $path, 'error' => MagnaUpdaterFailedOnLoadingFileList);
			return MagnaUpdaterFailedOnLoadingFileList;
		}
		$fileList = explode("\n", str_replace(array("\r\n", "\r"), "\n", $fileList));
		
		$newFileList = array();
		$canMD5 = function_exists('md5');
		if (empty($fileList)) {
			return MagnaUpdaterFailedOnLoadingFileList;
		}

		foreach ($fileList as $item) {
			if (empty($item)) continue;
			$item = explode("\t", $item);

			if (is_array($item)) {
				array_walk($item, array($this, 'arrayTrim'));
				$md5hash = array_pop($item);
				$newFileList[implode("\t", $item)] = $canMD5 ? $md5hash : '0';
			} else {
				$newFileList[$item] = null;
			}
		}
		
		unset($fileList);
		unset($item);
		
		return $newFileList;
	}

	# Alle Files aktualisieren.
	#
	private function updateAllFiles() {
		$fileList = $this->getFileList($this->updaterRoot.'magnalister/files.list');
		if (!is_array($fileList)) {
			return $fileList;
		}
		if (!$this->fileListMatchesManifest(array_keys($fileList), 'magnalister/', 'files.list')) {
			return MagnaUpdaterFileListNotSigned;
		}

		# Files durchgehen
		$errorOccured = false;

		foreach ($fileList as $fileName => $md5hash) {
			if ($fileName == '') continue;
			if ($this->updateFile($this->updaterRoot.'magnalister/', $fileName, false, $md5hash) != MagnaUpdaterWroteFiles) {
				$errorOccured = true;
			}
		}

		if ($errorOccured === false) {
			# Kein Fehler aufgetreten
			# alle Dateien die NICHT in der FileList stehen loeschen
			//echo '<pre>'.print_r($fileList, true).'</pre>';
			//flush();
			$this->cleanDir($fileList);
		}

		return !$errorOccured;
	}

	private function updateSpecialFiles () {
		$fileList = $this->getFileList($this->updaterRoot.'magnalister/specialfiles.list');
		if (!is_array($fileList)) {
			return $fileList;
		}
		if (!$this->specialFileListMatchesManifest(array_keys($fileList))) {
			return MagnaUpdaterFileListNotSigned;
		}
		
		# Files durchgehen
		$errorOccured = false;
		foreach ($fileList as $fileName => $md5sum) {
			list($fileName, $where, $destination) = explode("\t", $fileName);
			if (($fileName != '') && ($where != '') && ($destination != '')) {
				if ($where == 'root') {
					$destination = $this->paths['DIR_FS_DOCUMENT_ROOT'].$destination;
				} else if ($where == 'admin') {
					$destination = $this->paths['DIR_FS_ADMIN'].$destination;
				} else {
					$errorOccured = true;
					$this->updaterAllErrors[] = array('file' => 'specialfiles.list', 'error' => MagnaUpdaterSpecialFileListInvalid);
					continue;
				}
				if ($this->updateFile($this->updaterRoot, $fileName, $destination, $md5sum) != MagnaUpdaterWroteFiles) {
					$errorOccured = true;
				}
			}
		}
		
		return !$errorOccured;
	}

	# Loescht alle Dateien in DIR_MAGNALISTER die nicht im $filesToKeep
	# array stehen.
	private function cleanDir($filesToKeep = array(), $subdirPath = '') {
		//echo '<pre>'.print_r($filesToKeep, true).'</pre>';
		$path = rtrim($this->paths['DIR_MAGNALISTER'], '/').$subdirPath;
		$relPath = ($subdirPath != '') ? ltrim($subdirPath, '/').'/' : '';

		if (!is_dir($path)) return;
		if (!$dirhandle = @opendir($path)) return;
		$filesCleaned = 0;
		
		$saveFiles = array_flip($this->filesToIgnore);
		$chmodDirs = array();
	
		while (false !== ($filename = readdir($dirhandle))) {
			if (array_key_exists($filename, $saveFiles)) continue;
			$filepath = $path.'/'.$filename;
			
			if (in_array($filename, $this->dirsToIgnore) && ($subdirPath == '')) {
				$chmodDirs[] = $filepath;
				continue;
			}
			
			if (is_file($filepath) && !array_key_exists($relPath.$filename, $filesToKeep)) {
				@unlink($filepath);
				++$filesCleaned;
			}
			if (is_dir($filepath)) {
				$filesCleaned += $this->cleanDir($filesToKeep, $subdirPath.'/'.$filename);
				if (!array_key_exists(substr($subdirPath.'/'.$filename, 1).'/', $filesToKeep)) {
					@rmdir($filepath);
				}
			}
		}
		if (!empty($chmodDirs)) {
			foreach ($chmodDirs as $p) {
				if (!file_exists($p)) continue;
				try {
					@chmod($p, 0777);
				} catch (Exception $e) { }
			}
		}
		return $filesCleaned;
	}
	
	private function runSQLScript($path) {
		$errors = array();
		include($path);
		
		global $localBuild;
		$localBuild = array_key_exists('CLIENT_BUILD_VERSION', $this->localClientVersion)
			? $this->localClientVersion['CLIENT_BUILD_VERSION']
			: 0;
		if (isset($queries) && !empty($queries)) {
			foreach ($queries as $query) {
				$query = trim(str_replace("\t", '', str_replace("\t\t", "    ", $query)));
				//echo print_m($query);
				if (MagnaDB::gi()->query($query) === false) {
					$errors[] = $query;
				}
			}
		}
		if (isset($functions) && !empty($functions)) {
			foreach ($functions as $function) {
				$function();
			}
		}
	}
	
	public function updateDatabase() {
		require_once(DIR_MAGNALISTER_FS_INCLUDES.'lib/MagnaDB.php');

		if (!defined('DB_SERVER_CHARSET')) {
			define('DB_SERVER_CHARSET', 'utf8');
		}
		MagnaDB::gi()->setCharset(DB_SERVER_CHARSET);

		if (!defined('DB_SERVER_ENGINE')) {
			define('DB_SERVER_ENGINE', 'MyISAM');
		}
		MagnaDB::gi()->query('SET default_storage_engine = '.DB_SERVER_ENGINE);

		$dbDir = DIR_MAGNALISTER_FS.'db/';
		if (!$dirhandle = @opendir($dbDir)) {
			return false;
		}
		$sqlFiles = array();
		while (false !== ($filename = readdir($dirhandle))) {
			if (!preg_match('/^[0-9]*\.sql\.php$/', $filename)) continue;
			$sqlFiles[] = $filename;
		}
		sort($sqlFiles);
		
		if (!MagnaDB::gi()->tableExists(TABLE_MAGNA_CONFIG)) {
			$file = array_shift($sqlFiles);
			$errors = $this->runSQLScript($dbDir.$file);
			if (!empty($errors)) {
				return $errors;
			}
			$keyColName = 'mkey';
			MagnaDB::gi()->insert(TABLE_MAGNA_CONFIG, array(
				$keyColName => 'CurrentDBVersion',
				'value' => (int)substr($file, 0, strpos($file, '.'))
			));
		} else {
			$row = MagnaDB::gi()->fetchRow('SELECT * FROM `'.TABLE_MAGNA_CONFIG.'` LIMIT 1');
			if (array_key_exists('key', $row)) {
				$keyColName = 'key';
			} else {
				$keyColName = 'mkey';
			}
		}

		$currentDBVersion = (int)MagnaDB::gi()->fetchOne(
			'SELECT `value` FROM `'.TABLE_MAGNA_CONFIG.'` WHERE `'.$keyColName.'`=\'CurrentDBVersion\' LIMIT 1'
		);
		if (isset($_GET['dbupdate']) && ($_GET['dbupdate'] == 'true')) {
			$currentDBVersion = 0;
		}
		foreach ($sqlFiles as $file) {
			$id = substr($file, 0, strpos($file, '.'));
			if (!ctype_digit($id)) continue;
			$id = (int)$id;
			if ($id <= $currentDBVersion) continue;
			
			$errors = $this->runSQLScript($dbDir.$file);
			if (!empty($errors)) {
				return $errors;
			}
		}
		if (isset($id) && ($id > 0)) {
			MagnaDB::gi()->insert(TABLE_MAGNA_CONFIG, array(
				'mkey' => 'CurrentDBVersion',
				'value' => $id
			), true);
		}
		return true;
	}
	
}
