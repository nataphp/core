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
 * @since         1.0.0
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\I18n;

use Nata\Core\App;
use Nata\Core\Plugin;
use Nata\Core\Configure;
use Nata\I18n\L10n;
use Nata\Http\Request;
use Nata\Routing\Router;
use Nata\Utility\Inflector;
use Nata\Filesystem\Folder;
use Nata\Filesystem\File;
use Nata\I18n\Exception\LocaleException;
use Nata\Utility\Text;
use MessageFormatter;
use NataException;
use Exception;
use ArgumentCountError;
use InvalidArgumentException;
use ValueError;

/**
 * Internationalization.
 *
 * I18n handles translation of Text and time format strings.
 */
class I18n {

/**
 * Instance of the L10n class for localization.
 *
 * @var L10n
 */
    public $l10n;

/**
 * Instances of the L10n class for localization.
 *
 * @var array
 */
    protected $_l10n = [];

/**
 * Default domain of translation.
 *
 * @var string
 */
    public static $defaultDomain = 'default';

/**
 * Language used in the strings for translation in the code.
 *
 * @var string
 */
    protected $_sourceLocale = 'en';

/**
 * Current locale used for translations.
 *
 * @var string
 */
    protected $_locale;

/**
 * Language used if for some reason set language/locale it's invalid
 * (e.g. when 'auto' won't match any).
 *
 * @var string
 */
    protected $_defaultLocale = 'en';

/**
 * Translation strings for a specific domain read from the .mo or .po files.
 *
 * @var array
 */
    protected $_domains;

/**
 * Available locales in application
 *
 * @var array
 */
    protected $_available;


/**
 * Cache enabled.
 *
 * @var bool
 */
    protected $_cacheEnabled = true;

/**
 * Translation categories
 *
 * @var array
 */
    protected $_categories = [
        'LC_ALL', 'LC_COLLATE', 'LC_CTYPE', 'LC_MONETARY', 'LC_NUMERIC', 'LC_TIME', 'LC_MESSAGES'
    ];

/**
 * Constants for the translation categories.
 *
 * The constants may be used in translation fetching
 * instead of hardcoded integers.
 * Example:
 * {{{
 *    I18n::translate('NataPHP is awesome.', null, null, I18n::LC_MESSAGES)
 * }}}
 *
 * To keep the code more readable, I18n constants are preferred over
 * hardcoded integers.
 */
/**
 * Constant for LC_ALL.
 *
 * @var int
 */
    const LC_ALL = 0;

/**
 * Constant for LC_COLLATE.
 *
 * @var int
 */
    const LC_COLLATE = 1;

/**
 * Constant for LC_CTYPE.
 *
 * @var int
 */
    const LC_CTYPE = 2;

/**
 * Constant for LC_MONETARY.
 *
 * @var int
 */
    const LC_MONETARY = 3;

/**
 * Constant for LC_NUMERIC.
 *
 * @var int
 */
    const LC_NUMERIC = 4;

/**
 * Constant for LC_TIME.
 *
 * @var int
 */
    const LC_TIME = 5;

/**
 * Constant for LC_MESSAGES.
 *
 * @var int
 */
    const LC_MESSAGES = 6;

/**
 * Escape string
 *
 * @var string
 */
    protected $_escape;

/**
 * Languages whose JavaScript dictionary was checked in this request.
 *
 * @var array<string, true>
 */
    protected $_javascriptChecked = [];

/**
 * Message formatter instances.
 *
 * @var array
 */
    protected $_formatter;

/**
 * Missing messages that will be added.
 *
 * @var array
 */
    protected $_missingMessages = [];

/**
 * Instance of the I18n class.
 *
 * @var array
 */
    private static $_instance = null;


/**
 * Search paths for the locale definition file.
 *
 * @var array
 */
    private static array $_searchPaths = [];

/**
 * Constructor.
 *
 * Use I18n::getInstance() to get the i18n translation object.
 */
    public function __construct() {}

/**
 * Return a static instance of the I18n class
 *
 * @return I18n
 */
    public static function getInstance() {
        if (self::$_instance === null) {
            self::$_instance = new static();
        }
        return self::$_instance;
    }

/**
 * Get the list locale's folders with information for each.
 *
 * @param array|null $available Available locales
 * @return array|I18n Locales in Locale folders when getting, $this when setting
 */
    public static function available($available = null) {
        $_this = static::getInstance();
        if (func_num_args() === 0) {
            if ($_this->_available === null) {
                // Not static::locale(): with no locale set yet, locale() negotiates
                // Accept-Language through this method (infinite recursion). The
                // default locale is enough: the negotiation only returns a locale
                // from this list or the default one.
                $current = $_this->_locale ?? $_this->_defaultLocale;
                $_this->_available = [(string)$current => new L10n($current)];

                $baseLocale = $_this->_sourceLocale;
                if (!empty($baseLocale) && $baseLocale !== $current) {
                    $_this->_available[$baseLocale] = new L10n($baseLocale);
                }

                foreach (static::_localeSearchRoots() as $localeRoot) {
                    $base = rtrim($localeRoot, DS);
                    if ($base === '' || !is_dir($base)) {
                        continue;
                    }
                    $folder = new Folder($base);
                    [$dir] = $folder->read();
                    foreach ($dir as $locale) {
                        if (strpos($locale, '.') !== false) {
                            continue;
                        }

                        $code = L10n::resolve($locale);
                        if ($code === null) {
                            continue;
                        }

                        $_this->_available[$code] ??= new L10n($code);
                    }
                }
            }
            return $_this->_available;
        }

        $_this->_available = (array)$available;

        return $_this;
    }

/**
 * The languages of the application, as catalog codes: Configure
 * `I18n.locales` (e.g. `['pt', 'en']`) when set, else the languages of the
 * locale folders (`available()`). The one list to offer, negotiate and
 * route languages from.
 *
 * @return list<string>
 */
    public static function locales(): array {
        $configured = Configure::read('I18n.locales');
        if (!is_array($configured) || !$configured) {
            return array_map('strval', array_keys(static::available()));
        }
        $codes = [];
        foreach ($configured as $locale) {
            if (($code = L10n::resolve((string)$locale)) !== null) {
                $codes[] = $code;
            }
        }
        return array_values(array_unique($codes));
    }

/**
 * The ICU locale of a language code, for intl (NumberFormatter,
 * IntlDateFormatter, MessageFormatter): `pt` → `pt_PT` (for ICU, `pt` is
 * Brazil: "€ 1.234,50" instead of "1234,50 €"), `pt-br` → `pt_BR`,
 * `en` → `en`. Configure `I18n.intlLocales` (code => ICU locale) changes or
 * adds to the map.
 *
 * @param string|null $code Language code (the current locale by default).
 * @return string
 */
    public static function intlLocale(?string $code = null): string {
        $code ??= (string)static::locale();
        $resolved = L10n::resolve($code) ?? strtolower(str_replace('_', '-', $code));
        $map = (array)Configure::read('I18n.intlLocales') + ['pt' => 'pt_PT'];
        if (isset($map[$resolved])) {
            return (string)$map[$resolved];
        }
        $parts = explode('-', $resolved);
        $language = array_shift($parts);
        return $parts ? $language . '_' . strtoupper(implode('_', $parts)) : $language;
    }

/**
 * Runs a callback in another locale and restores the current one, also when
 * it throws: an email in the recipient's language, an API answer.
 *
 * @param string $locale Locale for the callback.
 * @param callable $callback Callback.
 * @return mixed What the callback returns.
 */
    public static function withLocale(string $locale, callable $callback): mixed {
        $_this = static::getInstance();
        $previous = $_this->_locale;
        $previousL10n = $_this->l10n;
        static::locale($locale);
        try {
            return $callback();
        } finally {
            $_this->_locale = $previous;
            $_this->l10n = $previousL10n;
        }
    }

/**
 * Check if a specific locale is available.
 *
 * @param string $locale Locale to check
 * @return bool
 */
    public static function isAvailable(string $locale): bool {
        $code = L10n::resolve($locale);
        return $code !== null && isset(static::available()[$code]);
    }

/**
 * Language catalog information (alias to L10n::catalog()).
 *
 * @param string $locale Optionally pass the locale to get (defaults to current locale)
 * @return array Data about the catalog language
 */
    public static function catalog($locale = null) {
        // locale() first: it sets the l10n of a request that has none yet.
        $current = static::locale();
        return static::getInstance()->l10n->catalog($locale ?? $current);
    }

/**
 * Set/Get source locale.
 * This is the source locale that's being used in the strings to be translated in the code.
 *
 * @param string $locale Source locale
 * @return $this|string Current source locale when getting, $this when setting
 */
    public static function sourceLocale(?string $locale = null) {
        $_this = static::getInstance();

        if ($locale === null) {
            return $_this->_sourceLocale;
        }

        $default = $_this->_getL10n($locale)->catalog($locale);
        if (empty($default)) {
            throw new LocaleException(sprintf('Source locale "%s" value not found in catalog', $locale));
        }

        $_this->_sourceLocale = $default['code'];

        return $_this;
    }

/**
 * Set/Get default locale (if no locale found, fallsback to default locale).
 *
 * @param string $locale Default locale
 * @return $this|string Current default language when getting, $this when setting
 */
    public static function defaultLocale($locale = null) {
        $_this = static::getInstance();

        if ($locale === null) {
            return $_this->_defaultLocale;
        }

        $default = $_this->_getL10n($locale)->catalog($locale);
        if (empty($default)) {
            throw new LocaleException(sprintf('Default language "%s" value not found in catalog', $locale));
        }

        $_this->_defaultLocale = $default['code'];

        return $_this;
    }

/**
 * Set/Get locale.
 * If set to 'http', 'browser' or 'auto' it will negotiate accepted languages HTTP header.
 *
 * @param string|null $locale Locale to set, or null to get current
 * @return $this|string Current locale string when getting, $this when setting
 */
    public static function locale(?string $locale = null) {
        $_this = static::getInstance();

        if ($locale === null) {
            if ($_this->_locale === null) {
                $httpLang = static::httpLocale();
                $_this->l10n = $_this->_getL10n($httpLang);
                $_this->_locale = $_this->l10n->code;
            }
            return $_this->_locale;
        }

        if ($locale === 'http' || $locale === 'browser' || $locale === 'auto') {
            $locale = static::httpLocale();
        }

        // pt-PT, pt_PT, PT → pt; pt_BR → pt-br; a code the catalog does not
        // know → the default locale (it became English before).
        $locale = L10n::resolve($locale) ?? $_this->_defaultLocale;
        $_this->l10n = $_this->_getL10n($locale);
        $_this->_locale = $_this->l10n->code;

        return $_this;
    }

/**
 * Attempts to find the locale settings based on the HTTP_ACCEPT_LANGUAGE variable.
 *
 * @param string $fallback Fallback locale
 * @param \Nata\Http\Request|null $request The request (the current one by default).
 * @return string Locale
 */
    public static function httpLocale(?string $fallback = null, ?Request $request = null) {
        if ($fallback === null) {
            $fallback = static::defaultLocale();
        }

        $request ??= Router::getRequest(true);
        if (!$request) {
            return $fallback;
        }

        $acceptLanguage = $request->acceptLanguage();
        if (!$acceptLanguage) {
            return $fallback;
        }

        $locales = static::locales();
        foreach ($acceptLanguage as $language) {
            $code = L10n::resolve($language);
            if ($code === null) {
                continue;
            }
            if (in_array($code, $locales, true)) {
                return $code;
            }
            $base = strstr($code, '-', true);
            if ($base !== false && in_array($base, $locales, true)) {
                return $base;
            }
        }

        return $fallback;
    }

/**
 * Used by the translation functions in basics.inc.php
 * Returns a translated string based on current language and translation files stored in locale folder
 *
 * @param string $singular String to translate
 * @param string $plural Plural string (if any)
 * @param string $context String Context (if any)
 * @param string $domain Domain The domain of the translation. Domains are often used by plugin translations.
 *    If null, the default domain will be used.
 * @param string $category Category The integer value of the category to use.
 * @param int $count Count Count is used with $plural to choose the correct plural form.
 * @param string $language Language to translate string to.
 *    If null it checks for language in session followed by Config.language configuration variable.
 * @return string translated string.
 * @throws \Exception When '' is provided as a domain.
 */
    public static function translate($singular, $plural = null, $context = null, $domain = null, int $category = self::LC_MESSAGES, $count = null, $language = null, $appendMissing = false) {
        $_this = I18n::getInstance();

        if (strpos($singular, "\r\n") !== false) {
            $singular = str_replace("\r\n", "\n", $singular);
        }
        if ($plural !== null && strpos($plural, "\r\n") !== false) {
            $plural = str_replace("\r\n", "\n", $plural);
        }

        if (is_numeric($category)) {
            $category = $_this->_categories[$category];
        }

        if ($language === null) {
            $language = static::locale();
        }

        $l10n = $_this->l10n;
        if ($language !== null) {
            $l10n = $_this->_getL10n($language);
        }

        if ($domain === null) {
            $domain = static::$defaultDomain;
        }
        if ($domain === '') {
            throw new Exception('You cannot use "" as a domain.');
        }

        $messages = $_this->_messages($l10n, $domain, $category);

        // Plurals: the rule of the catalogue's Plural-Forms header, else n != 1.
        $plurals = 0;
        if ($count !== null && $plural !== null) {
            $plurals = static::pluralForms($messages['%plural-forms'] ?? null)->index($count);
        }

        if ($context !== null && (isset($messages['msgctxt_' . $context][$singular]) || isset($messages['msgctxt_' . $context][$plural]))) {
            $messages = $messages['msgctxt_' . $context];
        }

        // A plural form asks for the plural message: a translated singular
        // alone is not its translation.
        if ($plurals && !isset($messages[$plural])) {
            return $plural;
        }

        if (isset($messages[$singular])) {
            if ($plurals && ($trans = $messages[$plural]) || ($trans = $messages[$singular])) {
                if (is_array($trans)) {
                    if (isset($trans[$plurals])) {
                        $trans = $trans[$plurals];
                    } else {
                        trigger_error(
                            sprintf(
                                'Missing plural form translation for "%s" in "%s" domain, "%s" locale.' .
                                ' Check your po file for correct plurals and valid Plural-Forms header.',
                                $singular,
                                $domain,
                                $l10n->lang
                            ),
                            E_USER_WARNING
                        );
                        $trans = $trans[0];
                    }
                }

                if (strlen($trans)) {
                    return $trans;
                }

            }
        }

        /*
        if ($appendMissing && !empty($singular)) {
            $_this->_appendMissingMessage($l10n, $domain, $category, $singular, $plural, $context);
        }
        */

        return !empty($plurals) ? $plural : $singular;
    }

/**
 * The messages of a domain in a language, from memory, the cache or the
 * .mo/.po file.
 *
 * @param \Nata\I18n\L10n $l10n Language.
 * @param string $domain Domain.
 * @param string $category Category name.
 * @return array
 */
    protected function _messages(L10n $l10n, string $domain, string $category): array {
        if (!isset($this->_domains[$domain][$l10n->lang]) && $this->_cacheEnabled === true) {
            $cached = static::_fresh(static::_readCompiled($domain, $l10n->lang));
            if (is_array($cached)) {
                $this->_domains[$domain][$l10n->lang] = $cached;
            }
        }

        $compiled = false;
        if (!isset($this->_domains[$domain][$l10n->lang][$category])) {
            $this->_bindTextDomain($l10n, $domain, $category);
            if ($this->_cacheEnabled === true) {
                static::_writeCompiled($domain, $l10n->lang, $this->_domains[$domain][$l10n->lang]);
                $compiled = true;
            }
        }

        // The browser's dictionary is written with the compiled catalogue (or
        // when it is missing), so it never lags behind the .po.
        if ($this->_cacheEnabled === true && $domain === static::$defaultDomain && $category === $this->_categories[self::LC_MESSAGES]
            && !isset($this->_javascriptChecked[$l10n->lang])
        ) {
            $this->_javascriptChecked[$l10n->lang] = true;
            if ($compiled || JavascriptDictionary::missing($l10n->lang)) {
                $messages = $this->_domains[$domain][$l10n->lang];
                JavascriptDictionary::write($l10n->lang, [$domain => $messages], static::pluralForms($messages[$category]['%plural-forms'] ?? null));
            }
        }

        return $this->_domains[$domain][$l10n->lang][$category];
    }

/**
 * Folder of the compiled catalogues: Configure `I18n.compiledPath`, else
 * `TMP/cache/i18n/`; null when there is none (catalogues are then parsed on
 * every request).
 *
 * @return string|null Path with trailing DS.
 */
    public static function compiledPath(): ?string {
        $path = Configure::read('I18n.compiledPath');
        if ($path === null && defined('TMP')) {
            $path = TMP . 'cache' . DS . 'i18n';
        }
        return $path === null || $path === false || $path === '' ? null : rtrim((string)$path, '/\\') . DS;
    }

/**
 * The compiled file of a domain and language.
 *
 * @param string $domain Domain.
 * @param string $lang Language code.
 * @return string|null
 */
    protected static function _compiledFile(string $domain, string $lang): ?string {
        $path = static::compiledPath();
        if ($path === null) {
            return null;
        }
        return $path . preg_replace('/[^A-Za-z0-9_.-]/', '_', $domain . '_' . $lang) . '.php';
    }

/**
 * A compiled catalogue, read with include: OPcache keeps it in shared memory,
 * so it costs no parsing and no unserialize (about 0.2 µs against 290 µs for
 * a serialized one of 1,200 messages).
 *
 * @param string $domain Domain.
 * @param string $lang Language code.
 * @return array|null
 */
    protected static function _readCompiled(string $domain, string $lang): ?array {
        $file = static::_compiledFile($domain, $lang);
        if ($file === null || !is_file($file)) {
            return null;
        }
        $data = include $file;
        return is_array($data) ? $data : null;
    }

/**
 * Writes a compiled catalogue as a PHP file, atomically.
 *
 * @param string $domain Domain.
 * @param string $lang Language code.
 * @param array $data Categories and messages.
 * @return void
 */
    protected static function _writeCompiled(string $domain, string $lang, array $data): void {
        $file = static::_compiledFile($domain, $lang);
        if ($file === null) {
            return;
        }
        $directory = dirname($file);
        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
            return;
        }
        $temporary = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($temporary, '<?php return ' . var_export($data, true) . ";\n") === false) {
            return;
        }
        if (!@rename($temporary, $file)) {
            @unlink($temporary);
            return;
        }
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($file, true);
        }
    }

/**
 * The plural rule of a `Plural-Forms` header (the English rule without one).
 * A header that is not a valid rule gives a warning and the English rule.
 *
 * @param string|null $header The header value.
 * @return \Nata\I18n\PluralForms
 */
    public static function pluralForms(?string $header): PluralForms {
        try {
            return PluralForms::parse($header);
        } catch (InvalidArgumentException $exception) {
            trigger_error($exception->getMessage(), E_USER_WARNING);
            return PluralForms::parse(null);
        }
    }

/**
 * The plural rule of a domain in a language.
 *
 * @param string|null $language Language (the current one by default).
 * @param string|null $domain Domain (the default one by default).
 * @return \Nata\I18n\PluralForms
 */
    public static function pluralRule(?string $language = null, ?string $domain = null): PluralForms {
        $_this = static::getInstance();
        $l10n = $_this->_getL10n($language ?? static::locale());
        $messages = $_this->_messages($l10n, $domain ?? static::$defaultDomain, $_this->_categories[self::LC_MESSAGES]);
        return static::pluralForms($messages['%plural-forms'] ?? null);
    }

/**
 * Used by the translation functions in basics.inc.php.
 * Reverses a translated string to the default language.
 *
 * @param string $singular String to translate
 * @param string $context String Context (if any)
 * @param string $domain Domain The domain of the translation. Domains are often used by plugin translations.
 *    If null, the default domain will be used.
 * @param string $category Category The integer value of the category to use.
 * @param string $language Language to translate string to.
 *    If null it checks for language in session followed by Config.language configuration variable.
 * @return string translated string.
 * @throws \NataException When '' is provided as a domain.
 */
    public static function reverse($singular, $context = null, $domain = null, $category = self::LC_MESSAGES, ?string $language = null) {
        $_this = I18n::getInstance();

        if (str_contains($singular, "\r\n")) {
            $singular = str_replace("\r\n", "\n", $singular);
        }

        if (is_numeric($category)) {
            $category = $_this->_categories[$category];
        }

        $l10n = $_this->_getL10n($language ?? static::locale());

        if ($domain === null) {
            $domain = static::$defaultDomain;
        }

        if ($domain === '') {
            throw new Exception('You cannot use "" as a domain.');
        }

        $messages = $_this->_messages($l10n, $domain, $category)['_reversei18n'] ?? [];
        if ($context !== null && isset($messages['msgctxt_' . $context])) {
            $messages = $messages['msgctxt_' . $context];
        }

        if (!isset($messages[$singular])) {
            return $singular;
        }

        return $messages[$singular];
    }

/**
 * Adds missing message to .po file.
 *
 * @param \Nata\I18n\L10n $l10n Language instance
 * @param string $domain Domain to bind
 * @param string $singular Singular message
 * @param string $plural Plural message
 * @param string $context Context
 * @return void
 */
    protected function _appendMissingMessage(L10n $l10n, string $domain, string $category, string $singular, ?string $plural, ?string $context): void {
        if (!Configure::read('debug')) {
            return;
        }

        [$file, $line] = $this->_getCodeOccurrence();
        $line = sprintf('## %s - %s:%s', $l10n->lang, $file, $line);
        $func = '';

        // Plural
        if ($plural) {
            $func = sprintf('__n("%s", "%s", 0, 0);', $singular, $plural);
            if ($context) {
                $func = sprintf('__nx("%s", "%s", "%s", 0, 0);', $context, $singular, $plural);
            }

            $array = [$singular, $plural];
            $dict[$plural] = $context ? ['_context' => [$context => $array]] : $array;
            $dict[$singular] = $context ? ['_context' => $singular] : $singular;
        // Singular
        } elseif ($singular) {
            $func = sprintf('__("%s");', $singular);
            if ($context) {
                $func = sprintf('__x("%s", "%s");', $context, $singular);
            }
            $dict[$singular] = $context ? ['_context' => $singular, 'msgstr' => $singular] : $singular;
        }

        $this->_domains[$domain][$l10n->lang][$category] = array_merge(
            $this->_domains[$domain][$l10n->lang][$category],
            $dict
        );

        static::_writeCompiled($domain, $l10n->lang, $this->_domains[$domain][$l10n->lang]);

        if (!isset($this->_missingMessages[$domain])) {
            $this->_missingMessages[$domain] = [];
        }

        $this->_missingMessages[$domain][] = [
            'message' => $line . PHP_EOL . $func,
            'lang' => $l10n->lang,
        ];
    }

/**
 * Get the code occurrence.
 * This is used to add missing messages to the .po file.
 *
 * @todo Move to a utility class
 * @return array File and line number
 */
    protected function _getCodeOccurrence(): array {
        $backTrace = debug_backtrace();
        $runtimeReference = $backTrace[2];
        if (str_contains($runtimeReference['file'], 'basics.inc')) {
            $runtimeReference = $backTrace[3];
        }

        $file = str_replace('\\', '/', str_replace(ROOT, '', $runtimeReference['file']));
        return [$file, $runtimeReference['line']];
    }

/**
 * Get the L10n instance.
 * This is used to get the L10n instance for a given locale.
 *
 * @param string|L10n $locale Language/locale
 * @return L10n L10n instance
 */
    protected function _getL10n(string $locale): L10n {
        if ($locale instanceof L10n) {
            return $this->_l10n[$locale->code] = $locale;
        } elseif (!isset($this->_l10n[$locale])) {
            $this->_l10n[$locale] = new L10n($locale);
        }
        return $this->_l10n[$locale];
    }

/**
 * Format string according to pattern.
 * Accepts intl's \MessageFormatter or vprintf arguments.
 *
 * ...
 * // Locale as 'pt'
 * I18n::format('Hoje é {0, date, full}', [new \DateTime()]);
 * 'Hoje é domingo, 28 de fevereiro de 2016'
 * ...
 *
 * ...
 * I18n::format('%d monkeys', array(12)));
 * '12 monkeys'
 * ...
 *
 * @param string $pattern Pattern
 * @param mixed $args Format arguments
 * @return string Formatted message
 */
    public static function format(string $pattern, $args) {
        if (!is_array($args)) {
            $args = array_slice(func_get_args(), 1);
        }

        $formatter = static::getInstance()->formatter();
        if ($formatter && strpos($pattern, '{0') !== false) {
            if ($formatter->setPattern($pattern)) {
                $formatted = $formatter->format($args);
                if ($formatted !== false) {
                    return $formatted;
                }
            }
            trigger_error(sprintf('Cannot format "%s": %s', $pattern, $formatter->getErrorMessage()), E_USER_WARNING);
            return $pattern;
        }

        try {
            return vsprintf($pattern, $args);
        } catch (ValueError|ArgumentCountError $exception) {
            // A translation with a stray % or fewer arguments than it uses:
            // show the text rather than break the page.
            trigger_error(sprintf('Cannot format "%s": %s', $pattern, $exception->getMessage()), E_USER_WARNING);
            return $pattern;
        }
    }

/**
 * Initialize MessageFormatter instance.
 *
 * @return \MessageFormatter Message formatter instance
 */
    public function formatter() {
        $locale = static::locale();
        if (!isset($this->_formatter[$locale])) {
            $formatter = false;
            if (class_exists('\MessageFormatter')) {
                $formatter = new MessageFormatter(static::intlLocale($locale), ' ');
            }
            $this->_formatter[$locale] = $formatter;
        }
        return $this->_formatter[$locale];
    }

/**
 * Clears the domains internal data array. Useful for testing i18n.
 *
 * @return void
 */
    public static function clear() {
        $self = I18n::getInstance();
        $self->_domains = [];
        $self->_available = null;
        $self->_locale = null;
        $self->l10n = null;
        $self->_l10n = [];
        $self->_formatter = [];
        self::$_searchPaths = [];
    }

/**
 * Get the loaded domains cache.
 *
 * @param string $domain Domain name
 * @return array
 */
    public static function domains($domain = null) {
        $self = I18n::getInstance();
        if ($domain === null) {
            return $self->_domains;
        }
        return (isset($self->_domains[$domain]) ? $self->_domains : null);
    }

/**
 * Loads the locale definition file and returns array of translations
 *
 * @param string $locale Locale to load
 * @param string $domain Domain to load
 * @param string $category Category to load
 * @return array Array of translations
 */
    public static function loadDomains(?string $locale = null, ?string $domain = null, string $category = self::LC_MESSAGES) {
        if ($locale === null) {
            $locale = static::locale();
        }

        if ($domain === null) {
            $domain = static::$defaultDomain;
        }

        $_this = static::getInstance();
        $l10n = $_this->_getL10n($locale);

        $_this->_bindTextDomain($l10n, $domain, $category);
        return $_this->_domains[$domain][$l10n->lang][$category];
    }

/**
 * Binds the given domain to a file in the specified directory.
 *
 * @param \Nata\I18n\L10n $l10n Language instance
 * @param string $domain Domain to bind
 * @param string $category Category
 * @return string Domain binded
 */
    protected function _bindTextDomain(L10n $l10n, string $domain, string $category): string {
        $merged = null;
        $files = [];
        foreach (static::_searchPaths($domain) as $directory) {
            foreach ($l10n->languagePath as $lang) {
                $localeDef = $directory . $lang . DS . $category;
                if (is_file($localeDef)) {
                    $definitions = static::loadLocaleDefinition($localeDef);
                    if ($definitions !== false) {
                        $this->_domains[$domain][$l10n->lang][$category] = $definitions;
                        return $domain;
                    }
                }

                $file = $directory . $lang;
                if (is_dir($file . DS . $category)) {
                    $file .= DS . $category;
                }
                $file .= DS . $domain;
                $translations = $this->_loadTranslations($file);
                if ($translations === null) {
                    continue;
                }
                // Every file found adds the messages the ones before it lack:
                // the app over a plugin over the core, the region (pt_br) over
                // its language (por).
                $files[$translations['__file__']] = $translations['__lmf__'];
                unset($translations['__file__'], $translations['__lmf__']);
                $merged = $merged === null ? $translations : static::_mergeMessages($merged, $translations);
            }
        }

        if (!$merged) {
            $this->_domains[$domain][$l10n->lang][$category] = [];
            return $domain;
        }

        $merged['__files__'] = $files;
        $merged['__file__'] = array_key_first($files);
        $merged['__lmf__'] = max($files);
        $this->_domains[$domain][$l10n->lang][$category] = $merged;

        return $domain;
    }

/**
 * Messages of a catalogue with those of another under them: the first wins,
 * also inside contexts and the reverse index.
 *
 * @param array $messages Messages that win.
 * @param array $under Messages under them.
 * @return array
 */
    protected static function _mergeMessages(array $messages, array $under): array {
        foreach ($under as $key => $value) {
            if (!array_key_exists($key, $messages)) {
                $messages[$key] = $value;
            } elseif (is_array($value) && is_array($messages[$key]) && (str_starts_with((string)$key, 'msgctxt_') || $key === '_reversei18n')) {
                $messages[$key] = static::_mergeMessages($messages[$key], $value);
            }
        }
        return $messages;
    }

/**
 * Search paths for the locale definition file.
 *
 * @param string $domain Domain to search for
 * @return array Search paths
 */
    protected function _searchPaths(string $domain): array {
        if (!isset(static::$_searchPaths[$domain])) {
            $paths = [];
            $pluginLocalePath = null;
            $plugins = Plugin::loaded();
            if (!empty($plugins)) {
                foreach ($plugins as $plugin) {
                    $pluginDomain = Inflector::underscore($plugin);
                    if ($pluginDomain === $domain) {
                        $pluginLocalePath = Plugin::path($plugin) . 'resources' . DS . 'locales' . DS;
                        break;
                    }
                }
            }
            // The app's own translations first, so it can change a plugin's
            // or the core's; the core's catalogue last.
            foreach (static::_localeSearchRoots() as $root) {
                $paths[] = $root;
            }
            if ($pluginLocalePath !== null) {
                $paths[] = $pluginLocalePath;
            }
            $corePath = static::corePath();
            if ($domain === static::$defaultDomain && is_dir($corePath)) {
                $paths[] = $corePath;
            }
            static::$_searchPaths[$domain] = array_values(array_unique($paths));
        }
        return static::$_searchPaths[$domain];
    }

/**
 * The core's own catalogue (its messages in the `default` domain), searched
 * after the application's.
 *
 * @return string Absolute path with trailing DS.
 */
    public static function corePath(): string {
        return dirname(__DIR__, 2) . DS . 'resources' . DS . 'locales' . DS;
    }

/**
 * Locale directories for the application (Configure `I18n.localeRoots` + `src/Locale`).
 *
 * @return list<string> Absolute paths with trailing DS
 */
    private static function _localeSearchRoots(): array {
        $roots = [];
        $configured = Configure::read('I18n.localeRoots');
        if (!is_array($configured)) {
            $configured = [];
        }
        foreach ($configured as $root) {
            $normalized = App::ds(rtrim((string)$root, '/\\'));
            if ($normalized !== '' && is_dir($normalized)) {
                $roots[] = $normalized . DS;
            }
        }
        $appLocale = App::path('Locale/');
        $appBase = rtrim($appLocale, DS);
        if ($appBase !== '' && is_dir($appBase)) {
            $roots[] = App::ds($appBase) . DS;
        }

        return array_values(array_unique($roots));
    }

/**
 * Translations read from the cache, or false when a .po/.mo file they came
 * from changed or is gone: an edited translation showed only after the
 * cache was cleared.
 *
 * @param mixed $cached What the cache had for a domain and language
 * @return mixed
 */
    protected static function _fresh($cached) {
        if (!is_array($cached)) {
            return $cached;
        }
        foreach ($cached as $messages) {
            // No file was found: look again, a .po/.mo may have been added since.
            if ($messages === []) {
                return false;
            }
            if (!is_array($messages) || !isset($messages['__file__'])) {
                continue;
            }
            $files = $messages['__files__'] ?? [$messages['__file__'] => $messages['__lmf__'] ?? null];
            foreach ($files as $file => $modified) {
                clearstatcache(true, $file);
                if (!is_file($file) || filemtime($file) !== $modified) {
                    return false;
                }
            }
        }
        return $cached;
    }

/**
 * Loads the binary .mo file and returns array of translations
 *
 * @param string $filename Binary .mo file to load
 * @return mixed Array of translations on success or false on failure
 */
    protected function _loadTranslations($file) {
        $filename = $file . '.mo';
        $translations = null;
        $class = null;
        if (is_file($filename)) {
            $class = 'MoFile';
        } elseif (is_file($file . '.po')) {
            $class = 'PoFile';
            $filename = $file . '.po';
        }
        $className = App::className($class, 'I18n/Parser');
        if ($className) {
            $translations = (new $className($filename))->getMessages();
            $translations['__lmf__'] = filemtime($filename);
            $translations['__file__'] = $filename;
        }
        return $translations;
    }

/**
 * Parses a locale definition file following the POSIX standard.
 *
 * @param string $filename Locale definition filename
 * @return mixed Array of definitions on success or false on failure
 */
    public static function loadLocaleDefinition($filename) {
        if (!$file = fopen($filename, 'r')) {
            return false;
        }

        $definitions = [];
        $comment = '#';
        $escape = '\\';
        $currentToken = false;
        $value = '';
        $_this = I18n::getInstance();
        while ($line = fgets($file)) {
            $line = trim($line);
            if (empty($line) || $line[0] === $comment) {
                continue;
            }
            $parts = preg_split("/[[:space:]]+/", $line);
            if ($parts[0] === 'comment_char') {
                $comment = $parts[1];
                continue;
            }
            if ($parts[0] === 'escape_char') {
                $escape = $parts[1];
                continue;
            }
            $count = count($parts);
            if ($count === 2) {
                $currentToken = $parts[0];
                $value = $parts[1];
            } elseif ($count === 1) {
                $value = is_array($value) ? $parts[0] : $value . $parts[0];
            } else {
                continue;
            }

            $len = strlen($value) - 1;
            if ($value[$len] === $escape) {
                $value = substr($value, 0, $len);
                continue;
            }

            $mustEscape = array($escape . ',', $escape . ';', $escape . '<', $escape . '>', $escape . $escape);
            $replacements = array_map('crc32', $mustEscape);
            $value = str_replace($mustEscape, $replacements, $value);
            $value = explode(';', $value);
            $_this->_escape = $escape;
            foreach ($value as $i => $val) {
                $val = trim($val, '"');
                $val = preg_replace_callback('/(?:<)?(.[^>]*)(?:>)?/', array(&$_this, '_parseLiteralValue'), $val);
                $val = str_replace($replacements, $mustEscape, $val);
                $value[$i] = $val;
            }
            if (count($value) === 1) {
                $definitions[$currentToken] = array_pop($value);
            } else {
                $definitions[$currentToken] = $value;
            }
        }

        return $definitions;
    }

/**
 * Auxiliary function to parse a symbol from a locale definition file.
 *
 * @param string $string Symbol to be parsed
 * @return string parsed symbol
 */
    protected function _parseLiteralValue($string) {
        $string = $string[1];
        if (substr($string, 0, 2) === $this->_escape . 'x') {
            $delimiter = $this->_escape . 'x';
            return implode('', array_map('chr', array_map('hexdec', array_filter(explode($delimiter, $string)))));
        }
        if (substr($string, 0, 2) === $this->_escape . 'd') {
            $delimiter = $this->_escape . 'd';
            return implode('', array_map('chr', array_filter(explode($delimiter, $string))));
        }
        if ($string[0] === $this->_escape && isset($string[1]) && is_numeric($string[1])) {
            $delimiter = $this->_escape;
            return implode('', array_map('chr', array_filter(explode($delimiter, $string))));
        }
        if (substr($string, 0, 3) === 'U00') {
            $delimiter = 'U00';
            return implode('', array_map('chr', array_map('hexdec', array_filter(explode($delimiter, $string)))));
        }
        if (preg_match('/U([0-9a-fA-F]{4})/', $string, $match)) {
            return Text::ascii([hexdec($match[1])]);
        }
        return $string;
    }

/**
 * Constructor.
 *
 * Use I18n::getInstance() to get the i18n translation object.
 */
    public function __destruct() {
        $this->_saveMissingMessages();
    }

/**
 * Returns a Time format definition from corresponding domain
 *
 * @param string $format Format to be translated
 * @param string $domain Domain where format is stored
 * @return mixed translated format string if only value or array of translated strings for corresponding format.
 */
    protected function _saveMissingMessages() {
        $roots = static::_localeSearchRoots();
        $directory = !empty($roots) ? rtrim($roots[0], DS) : rtrim(App::path('Locale/'), DS);
        foreach ($this->_missingMessages as $domain => $functions) {
            $file = $directory . DS . $domain . '.c';
            $poFile = new File($file);

            $messages = '';
            foreach ($functions as $function) {
                $messages .= PHP_EOL . $function['message'];
            }

            $poFile->append($messages);
            $poFile->close();
        }
        $this->_missingMessages = [];
    }

/**
 * Enable or disable cache.
 *
 * @param bool|null $enabled Enable or disable cache
 * @return bool Cache enabled
 */
    public static function cacheEnabled(?bool $enabled = null): bool {
        $_this = static::getInstance();
        if ($enabled === null) {
            return $_this->_cacheEnabled;
        }
        return $_this->_cacheEnabled = $enabled;
    }

/**
 * Returns the language code
 *
 * @return string Language code
 */
    public function __toString(): string {
        return $this->_locale ?? '';
    }

}