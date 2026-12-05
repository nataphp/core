<?php

declare(strict_types=1);

/**
 * Copy the public files of the NataPHP plugins installed with Composer
 * ("extra.nataphp.public": true) into public/plugin/<plugin-name>/.
 *
 * Add it to the app's composer.json, after sync-nata-assets.php:
 *
 *   "post-install-cmd": ["@php vendor/nataphp/core/scripts/sync-plugin-assets.php"],
 *   "post-update-cmd": ["@php vendor/nataphp/core/scripts/sync-plugin-assets.php"]
 *
 * Composer runs scripts from the project root. The app is not booted: no .env,
 * database or cache is needed (Nata\Core\PluginAssets).
 */

use Nata\Core\PluginAssets;

$projectRoot = getcwd() ?: dirname(__DIR__, 3);
$autoload = $projectRoot . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, "[sync-plugin-assets] vendor/autoload.php not found in {$projectRoot}. Skipping.\n");
    exit(0);
}
if (!defined('DS')) {
    define('DS', DIRECTORY_SEPARATOR);
}
require $autoload;

try {
    $copied = PluginAssets::sync($projectRoot);
} catch (Throwable $exception) {
    fwrite(STDERR, '[sync-plugin-assets] ' . $exception->getMessage() . "\n");
    exit(1);
}

if ($copied === []) {
    fwrite(STDOUT, "[sync-plugin-assets] No installed plugin has public files.\n");
    exit(0);
}
foreach ($copied as $plugin => $count) {
    fwrite(STDOUT, "[sync-plugin-assets] {$plugin}: {$count} files copied to public/plugin/.\n");
}
