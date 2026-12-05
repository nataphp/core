<?php
/**
 * NataPHP Framework
 *
 * Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 * Copyright (c) Cake Software Foundation, Inc. (http://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright     Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 * @link          http://nataphp.com NataPHP Project
 * @since         NataPHP 1.0.0
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\FilesystemManager\FileStorage\Adapter;

use Nata\Core\App;
use Nata\FilesystemManager\File;
use Nata\FilesystemManager\FileStorage\Adapter;
use Nata\Routing\Router;

/**
 * Local file storage adapter.
 */
class Local extends Adapter {

/**
 * Default config.
 *
 * @var array
 */
    protected $_defaultConfig = [
        'pathTemplate' => 'uploads/{mime_top_level}/{sha256_5}/{sha256}{extension}',
        'prefix' => '',
        'root' => 'public',
        'endpoint' => null,
    ];

/**
 * Directory exists cache.
 * Used to avoid checking for directory existence.
 *
 * @var array
 */
    protected $_dirExists = [];

/**
 * File already exists - return null and set error
 *
 * @var string
 */
    public const STRATEGY_ERROR = 'error';

/**
 * File already exists - return path as if saved
 *
 * @var string
 */
    public const STRATEGY_IGNORE = 'ignore';

/**
 * File already exists - overwrite existing file
 *
 * @var string
 */
    public const STRATEGY_OVERWRITE = 'overwrite';


/**
 * Get full file path.
 *
 * @param string $path File path/key
 * @param array $options Options
 * @return string|null
 */
    public function get(string $path, array $options = []): ?string {
        return $this->_fullPathOf($path);
    }

/**
 * Put file into local storage.
 *
 * Options:
 * - mime: File mime type
 * - dryRun: Return full path without writing file
 * - existingFileStrategy: Strategy to use when file already exists:
 *   - error: Return null and set error
 *   - ignore: Return path as if saved
 *   - overwrite: Overwrite existing file
 *
 *
 * @param string $path File path
 * @param string $contents File contents
 * @return string Full path to the file
 */
    public function put(string $path, string $contents, array $options = []): ?string {
        $options += [
            'mime' => null,
            'dryRun' => false,
            'existingFileStrategy' => self::STRATEGY_IGNORE,
        ];

        $basePath = $this->_getBasePath();
        $this->_lastUsedPath = $path;

        $key = $this->_keyOf($path);
        if ($key === null) {
            $this->_setError(sprintf("Invalid path '%s': outside the store.", $path));
            return null;
        }

        $fullPath = $this->_getFullFilePath($basePath, $key, false);
        if ($options['dryRun'] === true) {
            return $fullPath;
        }

        $fullPath = $this->_getFullFilePath($basePath, $key, true);
        if (file_exists($fullPath)) {
            if ($options['existingFileStrategy'] === self::STRATEGY_IGNORE) {
                return $fullPath;
            }
            if ($options['existingFileStrategy'] === self::STRATEGY_ERROR) {
                $this->_setError(sprintf("File '%s' already exists.", $fullPath));
                return null;
            }
        }

        if (!file_put_contents($fullPath, $contents)) {
            $this->_setError(sprintf("Error writing file '%s'.", $fullPath));
            return null;
        }

        return $fullPath;
    }

/**
 * Delete file.
 *
 * @param File|string $file File
 * @return bool
 */
    public function delete($file): bool {
        // It always returned false: FileStorage::delete() did nothing and
        // move() left the original behind
        $path = $file instanceof \Nata\FilesystemManager\File ? $file->pwd() : (string)$file;

        $fullPath = $this->_fullPathOf($path);
        if ($fullPath === null) {
            $this->_setError(sprintf("Invalid path '%s': outside the store.", $path));
            return false;
        }
        if (!is_file($fullPath)) {
            return false;
        }
        if (!@unlink($fullPath)) {
            $this->_setError(sprintf("Error deleting file '%s'.", $fullPath));
            return false;
        }

        return true;
    }

/**
 * Check if file exists.
 *
 * @param string $path File path
 * @return bool
 */
    public function exists(string $path): bool {
        $fullPath = $this->_fullPathOf($path);
        return $fullPath !== null && file_exists($fullPath);
    }

/**
 * Information about a stored file (see Adapter::info()). The SHA-256 is
 * computed from the file; there is no ETag nor metadata.
 *
 * @param string $path File path
 * @return array|null Information, or null when the file does not exist
 */
    public function info(string $path): ?array {
        $fullPath = $this->_fullPathOf($path);
        if ($fullPath === null || !is_file($fullPath)) {
            return null;
        }
        return [
            'size' => (int)filesize($fullPath),
            'etag' => null,
            'mime' => null,
            'modified' => (int)filemtime($fullPath),
            'metadata' => [],
            'checksumSha256' => hash_file('sha256', $fullPath),
        ];
    }

/**
 * Contents of a stored file.
 *
 * @param string $path File path
 * @return string|null Contents, or null when the file does not exist
 */
    public function read(string $path): ?string {
        $fullPath = $this->_fullPathOf($path);
        if ($fullPath === null || !is_file($fullPath)) {
            return null;
        }
        $contents = file_get_contents($fullPath);
        return $contents === false ? null : $contents;
    }

/**
 * Full path of a path/key of the store.
 *
 * @param string $path File path/key, or full path inside the store
 * @return string|null Full path, or null when the path leaves the store
 */
    private function _fullPathOf(string $path): ?string {
        $key = $this->_keyOf($path);
        if ($key === null) {
            return null;
        }
        return $this->_getFullFilePath($this->_getBasePath(), $key);
    }

/**
 * Key (path relative to the root) of a path/key, or null when it leaves the store.
 *
 * A key with a `..` segment, a null byte, or a full path outside the root is
 * refused: `put('../../x')` wrote outside the store, and `read()`, `info()`
 * and `exists()` took any full path of the server.
 *
 * @param string $path File path/key, or full path inside the store
 * @return string|null Key
 */
    private function _keyOf(string $path): ?string {
        if ($path === '' || str_contains($path, "\0")) {
            return null;
        }

        $path = App::normalize($path);
        if ($this->_isFullFilePath($path)) {
            $basePath = rtrim(App::normalize($this->_getBasePath()), '/') . '/';
            $sameStart = App::isWindows()
                ? strncasecmp($path, $basePath, strlen($basePath)) === 0
                : str_starts_with($path, $basePath);
            if (!$sameStart) {
                return null;
            }
            $path = substr($path, strlen($basePath));
        }

        $key = ltrim($path, '/');
        foreach (explode('/', $key) as $segment) {
            if ($segment === '..') {
                return null;
            }
        }

        return $key === '' ? null : $key;
    }

/**
 * Get file public URL.
 *
 * @param string $path Path/key
 * @param array $options Options
 * @return string
 */
    public function url(string $path, array $options = []): ?string {
        $options += [
            'endpoint' => null,
        ];

        if (str_contains($path, '/public/')) {
            [$abs, $path] = explode('/public/', $path);
        }

        $path = '/' . ltrim($path, '/');

        $endpoint = $options['endpoint'] ?? $this->config('endpoint');
        if ($endpoint) {
            return $endpoint . $path;
        }

        return Router::url($path, true);
    }

/**
 * Get key from full path.
 *
 * @param string $fullPath Full path
 * @return string
 */
    public function path(string $fullPath): string {
        if (!$this->_isFullFilePath($fullPath)) {
            return $fullPath;
        }
        $basePath = $this->_getBasePath();
        $key = str_replace($basePath, '', $fullPath);
        return ltrim(App::normalize($key), '/');
    }

/**
 * Get free space in storage repository.
 *
 * @return int|null Size in bytes or null on failure
 */
    public function freeSpace(): ?int {
        // The root may not exist yet (it is created on the first put): unknown, not zero.
        $basePath = $this->_getBasePath();
        $freeSpace = is_dir($basePath) ? @disk_free_space($basePath) : false;

        return $freeSpace === false ? null : (int)$freeSpace;
    }

/**
 * Get full file path.
 *
 * It will make sure that all folders in relative path are present.
 *
 * @param string $basePath Source file/name
 * @param string $relativePath Source file/name
 * @param bool $createDir Create directory if not exists
 * @return string File full path in repository
 */
    private function _getFullFilePath(string $basePath, string $relativePath, bool $createDir = false): string {
        $basePath = rtrim($basePath, '/');
        $relativePath = App::normalize($relativePath);
        $relativePath = ltrim($relativePath, '/');

        $parts = explode('/', $relativePath);
        array_pop($parts);
        $path = '';
        for ($i = 0; $i < count($parts); $i++) {
            $path .= '/' . $parts[$i];
            if (isset($this->_dirExists[$path])) {
                continue;
            }

            if ($createDir === false) {
                continue;
            }

            $this->_makeDir($basePath . '/' . $path);

            $this->_dirExists[$path] = true;
        }
        return $basePath . '/' . $relativePath;
    }

/**
 * Check if given path is a full file path.
 *
 * @param string $path Source file/name
 * @return bool
 */
    private function _isFullFilePath(string $path): bool {
        $path = App::normalize($path);
        if (App::isWindows() === true) {
            // A drive at the start ("C:/…"), not ":/" anywhere in the key
            return preg_match('#^[A-Za-z]:/#', $path) === 1;
        }
        return substr($path, 0, 1) === '/';
    }

/**
 * Make directory.
 *
 * @param string $path Directory path
 * @return void
 */
    private function _makeDir(string $path) {
        if (is_dir($path)) {
            return;
        }
        // Recursive: the store root itself may not exist yet. The second is_dir()
        // covers a concurrent request creating it in between.
        if (!mkdir($path, 0775, true) && !is_dir($path)) {
            $this->_setError(sprintf("Unable to create directory '%s'.", $path));
        }
    }

/**
 * Get base path.
 *
 * @return string Base path
 */
    private function _getBasePath() {
        $basePath = $this->config('root');
        // Absolute ("/srv/…", and "C:/…" on Windows): used as given
        if ($this->_isFullFilePath($basePath)) {
            return $basePath;
        }
        return App::normalize(App::path($basePath));
    }

}
