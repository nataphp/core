<?php
/**
 * NataPHP Framework.
 *
 * Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright     Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 * @link          http://nataphp.com NataPHP Project
 * @since         NataPHP 2.0.0
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\Http\Middleware;

use InvalidArgumentException;
use InvalidCsrfTokenException;
use Nata\Core\ConfigAwareTrait;
use Nata\Http\Request;
use Nata\Http\Response;
use Nata\Http\Runner;
use Nata\Http\Server\MiddlewareInterface;
use Nata\Utility\Security;

/**
 * CSRF protection (it replaces the Csrf component).
 *
 * Keeps a random token in a cookie and, on every request that is not GET, HEAD
 * or OPTIONS, compares it with the form field (_csrfToken) or the X-CSRF-Token
 * header; if they differ, it throws InvalidCsrfTokenException (403) before the
 * controller runs. The token is in $request->params['_csrfToken'], where the
 * Form component reads it to add the hidden field.
 *
 * Add it after Routing, so `skip` can look at the controller and action, and
 * after CheckMaintenanceMode, so a POST during maintenance gets that page:
 *
 * ```
 * $middlewareQueue->add(new Routing(['configDir' => $this->_configDir]));
 * $middlewareQueue->add(new CsrfProtection([
 *     // Webhooks and APIs: no cookie, no check
 *     'skip' => fn (Request $request) => $request->params['controller'] === 'Webhooks',
 * ]));
 * ```
 *
 * Config:
 *
 * - cookieName: the cookie with the token.
 * - expiry: the cookie's lifetime (0 = the browser session; '+90 days').
 * - secure: the Secure flag; null turns it on in HTTPS requests.
 * - httpOnly: the HttpOnly flag (false: nata.js reads the cookie for fetch()).
 * - sameSite: the SameSite policy.
 * - field: the form field with the token.
 * - skip: callable(Request): bool; true leaves the request alone: no cookie and
 *   no check (public pages without a session, webhooks, APIs with a key).
 */
class CsrfProtection implements MiddlewareInterface {

    use ConfigAwareTrait;

/**
 * Request param with what happened: 'checked' or 'skipped'.
 */
    public const STATUS_PARAM = '_csrfProtection';

/**
 * Default config.
 *
 * @var array
 */
    protected $_defaultConfig = [
        'cookieName' => 'csrfToken',
        'expiry' => 0,
        'secure' => null,
        'httpOnly' => false,
        'sameSite' => 'strict',
        'field' => '_csrfToken',
        'skip' => null,
    ];

/**
 * Constructor.
 *
 * @param array $options Config (see the class).
 * @throws \InvalidArgumentException when skip is not callable.
 */
    public function __construct(array $options = []) {
        $this->config($options);
        $skip = $this->config('skip');
        if ($skip !== null && !is_callable($skip)) {
            throw new InvalidArgumentException('The CsrfProtection "skip" option must be a callable.');
        }
    }

/**
 * Checks the request (or skips it) and passes it on.
 *
 * @param \Nata\Http\Request $request Request.
 * @param \Nata\Http\Response $response Response.
 * @param \Nata\Http\Runner $next Next middleware.
 * @return \Nata\Http\Response
 * @throws \InvalidCsrfTokenException when the token is missing or wrong.
 */
    public function process(Request $request, Response $response, Runner $next) {
        $skip = $this->config('skip');
        if (($skip !== null && $skip($request)) || static::isSignedUpload($request)) {
            $request->params[static::STATUS_PARAM] = 'skipped';
        } else {
            $this->protect($request, $response);
        }

        return $next->process($request, $response, $next);
    }

/**
 * Whether the request is the browser's PUT of a presigned upload to a Local
 * store (Upload::presignedPut()). Its signed URL is the authorization, as a
 * presigned S3 URL is, and the browser sends it without the CSRF header (the
 * same request it sends to S3 or R2); the action checks the signature.
 *
 * @param \Nata\Http\Request $request Request.
 * @return bool
 */
    public static function isSignedUpload(Request $request): bool {
        $normalize = fn ($value) => strtolower(str_replace(['-', '_'], '', (string)$value));

        return $request->is('put')
            && empty($request->params['plugin'])
            && $normalize($request->params['controller'] ?? '') === 'upload'
            && $normalize($request->params['action'] ?? '') === 'presignedput'
            && is_string($request->query('signature'));
    }

/**
 * Checks the request's token, or sets the cookie on a GET without one.
 * Runs once per request.
 *
 * @param \Nata\Http\Request $request Request.
 * @param \Nata\Http\Response $response Response (gets the cookie).
 * @return void
 * @throws \InvalidCsrfTokenException when the token is missing or wrong.
 */
    public function protect(Request $request, Response $response) {
        if (!empty($request->params[static::STATUS_PARAM])) {
            return;
        }
        $request->params[static::STATUS_PARAM] = 'checked';

        $cookie = $request->cookies($this->_config['cookieName']);
        if ($cookie) {
            $request->params['_csrfToken'] = $cookie;
        }

        if ($request->is('requested')) {
            return;
        }

        if ($request->is('get') && $cookie === null) {
            $this->_setCookie($request, $response);
            return;
        }

        // Every method but the safe ones: a list of unsafe methods let any other
        // method through without a token
        if (!$request->is(['get', 'head', 'options'])) {
            $this->_validateToken($request);
            $request->data($this->_config['field'], null);
        }
    }

/**
 * Sets the cookie with a new token (also in $request->params['_csrfToken']).
 *
 * @param \Nata\Http\Request $request Request.
 * @param \Nata\Http\Response $response Response.
 * @return void
 */
    protected function _setCookie(Request $request, Response $response) {
        $value = hash('sha512', Security::randomBytes(16), false);
        $request->params['_csrfToken'] = $value;

        $secure = $this->_config['secure'];
        if ($secure === null) {
            $secure = $request->is('ssl');
        }
        $response->cookie([
            'name' => $this->_config['cookieName'],
            'value' => $value,
            'expire' => $this->_config['expiry'],
            'path' => $request->webroot,
            'secure' => $secure,
            'sameSite' => $this->_config['sameSite'],
            'httpOnly' => $this->_config['httpOnly'],
        ]);
    }

/**
 * Compares the cookie with the form field or the X-CSRF-Token header.
 *
 * @param \Nata\Http\Request $request Request.
 * @return void
 * @throws \InvalidCsrfTokenException when the token is missing or wrong.
 */
    protected function _validateToken(Request $request) {
        $cookie = $request->cookies($this->_config['cookieName']);
        $post = $request->data($this->_config['field']);
        $header = $request->getHeaderLine('X-CSRF-Token');

        if (!$cookie) {
            throw new InvalidCsrfTokenException('Missing CSRF token cookie');
        }

        $postMatches = is_string($post) && hash_equals($cookie, $post);
        $headerMatches = is_string($header) && hash_equals($cookie, $header);
        if (!$postMatches && !$headerMatches) {
            throw new InvalidCsrfTokenException('CSRF token mismatch.');
        }
    }

}
