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
 * @since         NataPHP 3.13.0
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\Command;

use Nata\Console\Arguments;
use Nata\Console\Command;
use Nata\Console\Io;
use Nata\Console\OptionParser;
use Nata\Core\App;
use Nata\I18n\Extractor;

/**
 * Finds the messages to translate in the application (src/ and templates/
 * by default) and writes one template per domain
 * (resources/locales/<domain>.pot); with --update it also adds the missing
 * messages, untranslated, to each language's <domain>.po.
 *
 * php bin/nata.php i18n_extract
 * php bin/nata.php i18n_extract --update
 * php bin/nata.php i18n_extract --path src,templates,plugins/Shop --output resources/locales
 */
class I18nExtract extends Command {

/**
 * Command description.
 *
 * @var string
 */
    protected $_description = 'Find the messages to translate and write the .pot templates (and update the .po files).';

/**
 * Build option parser.
 *
 * @param OptionParser $optionParser Option parser
 * @return OptionParser
 */
    protected function _buildOptionParser(OptionParser $optionParser): OptionParser {
        $optionParser->setDescription($this->_description)
            ->addOption('path', [
                'short' => 'p',
                'help' => 'Folders or files to scan, separated by commas (relative to the application).',
                'default' => 'src,templates',
            ])
            ->addOption('output', [
                'short' => 'o',
                'help' => 'Folder of the .pot files and of the language folders.',
                'default' => 'resources/locales',
            ])
            ->addOption('update', [
                'short' => 'u',
                'help' => 'Add the missing messages to the <domain>.po of each language folder.',
                'boolean' => true,
                'default' => false,
            ]);

        return $optionParser;
    }

/**
 * Execute command.
 *
 * @param Arguments $args Arguments
 * @param Io $io Console Input/output
 * @return int|null Exit code
 */
    public function execute(Arguments $args, Io $io): ?int {
        $root = rtrim(App::path(''), '/\\');
        $paths = [];
        foreach (array_filter(array_map('trim', explode(',', (string)$args->getOption('path')))) as $path) {
            $paths[] = $this->_absolute($path, $root);
        }
        $output = $this->_absolute((string)$args->getOption('output'), $root);

        $extractor = (new Extractor($root))->scan($paths);
        $messages = $extractor->messages();
        if (!$messages) {
            $io->warning('No messages found in ' . implode(', ', $paths));
            return Command::CODE_SUCCESS;
        }
        if (!is_dir($output) && !mkdir($output, 0775, true)) {
            $io->error('Cannot create ' . $output);
            return Command::CODE_ERROR;
        }

        foreach ($messages as $domain => $domainMessages) {
            file_put_contents($output . DS . $domain . '.pot', $extractor->pot($domain));
            $io->success(sprintf('%s.pot: %d messages', $domain, count($domainMessages)));

            if (!$args->getOption('update')) {
                continue;
            }
            foreach (glob($output . DS . '*' . DS . $domain . '.po') ?: [] as $po) {
                [$contents, $added] = $extractor->update((string)file_get_contents($po), $domain);
                if ($added > 0) {
                    file_put_contents($po, $contents);
                }
                $io->out(sprintf('  %s: %d added', substr($po, strlen($output) + 1), $added));
            }
        }

        return Command::CODE_SUCCESS;
    }

/**
 * A path relative to the application, made absolute.
 *
 * @param string $path Path.
 * @param string $root Application root.
 * @return string
 */
    protected function _absolute(string $path, string $root): string {
        $path = rtrim($path, '/\\');
        if (preg_match('#^([A-Za-z]:)?[/\\\\]#', $path)) {
            return $path;
        }
        return $root . DS . App::ds($path);
    }

}
