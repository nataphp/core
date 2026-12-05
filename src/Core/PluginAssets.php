<?php
/**
 * NataPHP Framework
 *
 * Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright     Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 * @link          http://nataphp.com NataPHP Project
 * @since         NataPHP 1.5.0
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\Core;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Nata\Utility\Inflector;

/**
 * Copies the public files of the plugins installed with Composer.
 *
 * Every installed package of type nataphp-plugin with "extra.nataphp.public":
 * true gets its public/ folder copied to public/plugin/<plugin-name>/ of the
 * project (Site → public/plugin/site/, MyMenus → public/plugin/my-menus/), the
 * same place as `plugin assets`. It does not matter whether the app loads the
 * plugin or how it is configured: installing the package is enough.
 *
 * Runs from Composer (scripts/sync-plugin-assets.php, post-install-cmd and
 * post-update-cmd) without booting the app: it needs no .env, no database and
 * no cache. Files are overwritten; files no longer in the package are left.
 */
class PluginAssets {

/**
 * Copy the public files of every installed plugin that declares them.
 *
 * @param string $projectRoot Project root (the folder with public/ and vendor/).
 * @param string|null $vendorDir Vendor dir; default <projectRoot>/vendor.
 * @return array<string, int> Files copied, by plugin name.
 * @throws \RuntimeException When a folder cannot be created or a file cannot be copied.
 */
    public static function sync(string $projectRoot, ?string $vendorDir = null): array {
        $projectRoot = rtrim(str_replace(['/', '\\'], DS, $projectRoot), DS) . DS;
        $vendorDir = $vendorDir ?? $projectRoot . 'vendor';

        $copied = [];
        foreach (ComposerPlugins::descriptors($vendorDir) as $descriptor) {
            $source = $descriptor['path'] . 'public';
            if (!$descriptor['public'] || !is_dir($source)) {
                continue;
            }
            $target = $projectRoot . 'public' . DS . 'plugin' . DS . Inflector::dasherize($descriptor['name']);
            $copied[$descriptor['name']] = static::_copyFolder($source, $target);
        }

        return $copied;
    }

/**
 * Copy a folder tree, overwriting files that exist.
 *
 * @param string $source Source folder.
 * @param string $target Target folder (created when missing).
 * @return int Files copied.
 * @throws \RuntimeException When a folder cannot be created or a file cannot be copied.
 */
    protected static function _copyFolder(string $source, string $target): int {
        static::_makeFolder($target);

        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        $sourceLength = strlen($source) + 1;
        $count = 0;
        foreach ($items as $item) {
            $path = $target . DS . substr($item->getPathname(), $sourceLength);
            if ($item->isDir()) {
                static::_makeFolder($path);
                continue;
            }
            if (!copy($item->getPathname(), $path)) {
                throw new RuntimeException(sprintf('Could not copy %s to %s.', $item->getPathname(), $path));
            }
            $count++;
        }

        return $count;
    }

/**
 * Create a folder (and its parents) when missing.
 *
 * @param string $path Folder.
 * @return void
 * @throws \RuntimeException When it cannot be created.
 */
    protected static function _makeFolder(string $path): void {
        if (!is_dir($path) && !mkdir($path, 0775, true) && !is_dir($path)) {
            throw new RuntimeException(sprintf('Could not create the folder %s.', $path));
        }
    }

}
