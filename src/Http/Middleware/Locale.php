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
 * @since         NataPHP 1.0.0
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\Http\Middleware;

use Nata\Http\Runner;
use Nata\Http\Request;
use Nata\Http\Response;
use Nata\Http\Server\MiddlewareInterface;
use Nata\I18n\I18n;
use Nata\I18n\L10n;

/**
 * Chooses the language of a request, among the application's languages
 * (`I18n::locales()`), from the first of:
 *
 * 1. the `language` of the route (`/:language/…`), when the middleware comes
 *    after `Routing`;
 * 2. the query parameter (`query` option, off by default), which also stores
 *    the choice in the cookie;
 * 3. the cookie (`cookie` option, `locale` by default);
 * 4. the `Accept-Language` header (`acceptLanguage` option);
 * 5. the default locale.
 *
 * The response says the language it is in (`Content-Language`, the locale
 * when the action ends, so a controller may still change it, e.g. to the
 * signed-in user's language in `beforeFilter()`), and `Vary: Accept-Language`
 * when the header chose it.
 */
class Locale implements MiddlewareInterface {

/**
 * Options.
 *
 * @var array
 */
    protected array $_options;

/**
 * Constructor.
 *
 * @param array $options Options:
 *  - `enabled` (true): false lets the request through untouched.
 *  - `locales` (null): the languages to choose from; null for `I18n::locales()`.
 *  - `query` (false): a query parameter that chooses the language (e.g. `lang`).
 *  - `cookie` ('locale'): the cookie that keeps the choice; false for none.
 *  - `cookieExpire` ('+1 year'): how long the cookie lasts.
 *  - `acceptLanguage` (true): negotiate the Accept-Language header.
 *  - `headers` (true): send Content-Language (and Vary when negotiated).
 */
    public function __construct(array $options = []) {
        $this->_options = $options + [
            'enabled' => true,
            'locales' => null,
            'query' => false,
            'cookie' => 'locale',
            'cookieExpire' => '+1 year',
            'acceptLanguage' => true,
            'headers' => true,
        ];
    }

/**
 * Sets the locale of the request, then marks the response with it.
 *
 * @param \Nata\Http\Request $request Request.
 * @param \Nata\Http\Response $response Response.
 * @param \Nata\Http\Runner $next Next middleware.
 * @return \Nata\Http\Response
 */
    public function process(Request $request, Response $response, Runner $next) {
        if (!$this->_options['enabled']) {
            return $next->process($request, $response, $next);
        }

        [$locale, $source] = $this->resolve($request);
        I18n::locale($locale);
        // For what comes after, the Cache middleware's key among them.
        $request->params['_locale'] = I18n::locale();

        if ($source === 'query' && $this->_options['cookie']) {
            $response->cookie([
                'name' => $this->_options['cookie'],
                'value' => $locale,
                'expire' => $this->_options['cookieExpire'],
                'path' => '/',
                'sameSite' => 'lax',
                'httpOnly' => true,
                'secure' => $request->is('ssl'),
            ]);
        }

        $response = $next->process($request, $response, $next);

        if ($this->_options['headers'] && $response instanceof Response) {
            $response->header('Content-Language', I18n::locale());
            if ($source === 'acceptLanguage') {
                $vary = trim((string)$response->header('Vary'));
                if (stripos($vary, 'Accept-Language') === false) {
                    $response->header('Vary', $vary === '' ? 'Accept-Language' : $vary . ', Accept-Language');
                }
            }
        }

        return $response;
    }

/**
 * The locale of a request and where it came from (route, query, cookie,
 * acceptLanguage or default).
 *
 * @param \Nata\Http\Request $request Request.
 * @return array{0: string, 1: string}
 */
    public function resolve(Request $request): array {
        $locales = $this->locales();

        $candidates = [
            'route' => $request->params['language'] ?? null,
            'query' => $this->_options['query'] ? $request->query($this->_options['query']) : null,
            'cookie' => $this->_options['cookie'] ? $request->cookies($this->_options['cookie']) : null,
        ];
        foreach ($candidates as $source => $value) {
            if (is_string($value) && ($code = $this->_match($value, $locales)) !== null) {
                return [$code, $source];
            }
        }

        if ($this->_options['acceptLanguage']) {
            foreach ($request->acceptLanguage() as $language) {
                if (($code = $this->_match($language, $locales)) !== null) {
                    return [$code, 'acceptLanguage'];
                }
            }
        }

        $default = I18n::defaultLocale();
        return [in_array($default, $locales, true) || !$locales ? $default : $locales[0], 'default'];
    }

/**
 * The languages to choose from, as catalog codes.
 *
 * @return list<string>
 */
    public function locales(): array {
        if ($this->_options['locales'] === null) {
            return I18n::locales();
        }
        $codes = [];
        foreach ((array)$this->_options['locales'] as $locale) {
            if (($code = L10n::resolve($locale)) !== null) {
                $codes[] = $code;
            }
        }
        return array_values(array_unique($codes));
    }

/**
 * The code of a language among the locales: itself, or its language
 * (pt-PT → pt).
 *
 * @param string $language Language.
 * @param list<string> $locales Locales.
 * @return string|null
 */
    protected function _match(string $language, array $locales): ?string {
        $code = L10n::resolve($language);
        if ($code === null) {
            return null;
        }
        if (in_array($code, $locales, true)) {
            return $code;
        }
        $base = strstr($code, '-', true);
        if ($base !== false && in_array($base, $locales, true)) {
            return $base;
        }
        return null;
    }

}
