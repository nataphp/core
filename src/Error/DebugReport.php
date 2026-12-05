<?php
/**
 * NataPHP Framework
 *
 * @copyright     Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\Error;

use Nata\Core\Configure;
use Throwable;

/**
 * What the debug error page shows about an exception: the exception and its
 * causes, each frame of the stack with its code and arguments, the SQL of a
 * database error, the request, the session, the route and the environment;
 * and the same as plain text, to copy into an issue or a chat.
 *
 * Only built when `debug` is on. Values whose key looks secret (passwords,
 * tokens, keys, cookies...) are masked, and so are the Authorization and
 * Cookie headers; PHP already hides #[\SensitiveParameter] arguments.
 */
class DebugReport {

/**
 * Lines of code shown around each frame's line.
 */
    public const CONTEXT_LINES = 7;

/**
 * Frames whose code is read (the rest show only their call).
 */
    public const MAX_EXCERPTS = 30;

/**
 * What replaces a masked value.
 */
    public const MASK = '••••••••';

/**
 * Keys whose value is masked.
 */
    protected const SECRET_KEY = '/pass|secret|token|api[-_]?key|private[-_]?key|auth|cookie|csrf|signature|salt|credential|session[-_]?id|^pin$|cvv|card[-_]?number|iban/i';

/**
 * Headers whose value is masked.
 */
    protected const SECRET_HEADERS = ['authorization', 'proxy-authorization', 'cookie', 'x-api-key', 'x-auth-token', 'x-csrf-token'];

    protected Throwable $_exception;

    protected $_request;

/**
 * @param \Throwable $exception Exception
 * @param \Nata\Http\Request|null $request Request, if there is one
 */
    public function __construct(Throwable $exception, $request = null) {
        $this->_exception = $exception;
        $this->_request = $request;
    }

/**
 * Everything the page shows.
 *
 * @return array
 */
    public function toArray(): array {
        $report = [
            'exception' => $this->_describe($this->_exception),
            'previous' => [],
            'frames' => $this->frames($this->_exception),
            'sql' => $this->sql($this->_exception),
            'request' => $this->request(),
            'session' => $this->session(),
            'route' => $this->route(),
            'environment' => $this->environment(),
        ];

        $previous = $this->_exception->getPrevious();
        while ($previous !== null && count($report['previous']) < 10) {
            $report['previous'][] = $this->_describe($previous) + ['frames' => $this->frames($previous, false)];
            $previous = $previous->getPrevious();
        }

        $report['text'] = $this->toText($report);

        return $report;
    }

/**
 * Class, message, file and line of an exception.
 *
 * @param \Throwable $exception Exception
 * @return array
 */
    protected function _describe(Throwable $exception): array {
        return [
            'class' => get_class($exception),
            'shortClass' => substr(strrchr('\\' . get_class($exception), '\\'), 1),
            'message' => $exception->getMessage(),
            'code' => $exception->getCode(),
            'file' => $exception->getFile(),
            'path' => Debugger::trimPath($exception->getFile()),
            'line' => $exception->getLine(),
        ];
    }

/**
 * The stack: the line that threw first, then each call that led to it.
 *
 * @param \Throwable $exception Exception
 * @param bool $withCode Read the code around each line
 * @return array
 */
    public function frames(Throwable $exception, bool $withCode = true): array {
        $frames = [[
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'call' => null,
            'args' => [],
        ]];

        // Each trace entry is a call made from file:line; the function it
        // names is the one that was running in the frame above
        foreach ($exception->getTrace() as $index => $entry) {
            $call = ($entry['class'] ?? '') . ($entry['type'] ?? '') . ($entry['function'] ?? '');
            $frames[$index]['call'] = $call . '()';
            $frames[$index]['args'] = array_map([$this, 'exportArgument'], $entry['args'] ?? []);
            $frames[] = [
                'file' => $entry['file'] ?? null,
                'line' => $entry['line'] ?? null,
                'call' => null,
                'args' => [],
            ];
        }
        if (end($frames)['file'] === null) {
            array_pop($frames);
        }

        foreach ($frames as $index => &$frame) {
            $frame['index'] = $index;
            $frame['path'] = $frame['file'] ? Debugger::trimPath($frame['file']) : '[internal]';
            $frame['origin'] = $this->_origin($frame['file']);
            $frame['code'] = $withCode && $index < static::MAX_EXCERPTS ? $this->excerpt($frame['file'], $frame['line']) : [];
        }

        return $frames;
    }

/**
 * Whether a file is the app's, the framework's or a dependency's.
 *
 * @param string|null $file File
 * @return string app, framework, vendor or internal
 */
    protected function _origin(?string $file): string {
        if ($file === null) {
            return 'internal';
        }
        $file = str_replace('\\', '/', $file);
        $core = str_replace('\\', '/', dirname(__DIR__)) . '/';
        if (str_starts_with($file, $core) || str_contains($file, '/vendor/nataphp/core/')) {
            return 'framework';
        }
        if (str_contains($file, '/vendor/')) {
            return 'vendor';
        }
        return 'app';
    }

/**
 * Lines of a file around a line, numbered.
 *
 * @param string|null $file File
 * @param int|null $line Line
 * @param int $context Lines before and after
 * @return array<int, array{number: int, code: string, current: bool}>
 */
    public function excerpt(?string $file, ?int $line, int $context = self::CONTEXT_LINES): array {
        if (!$file || !$line || !is_file($file) || !is_readable($file)) {
            return [];
        }

        $lines = @file($file, FILE_IGNORE_NEW_LINES);
        if ($lines === false || !isset($lines[$line - 1])) {
            return [];
        }

        $excerpt = [];
        $first = max(1, $line - $context);
        $last = min(count($lines), $line + $context);
        for ($number = $first; $number <= $last; $number++) {
            $excerpt[] = [
                'number' => $number,
                'code' => rtrim($lines[$number - 1], "\r"),
                'current' => $number === $line,
            ];
        }

        return $excerpt;
    }

/**
 * Short text of an argument value.
 *
 * @param mixed $value Value
 * @return string
 */
    public function exportArgument($value): string {
        if ($value instanceof \SensitiveParameterValue) {
            return static::MASK;
        }
        if (is_object($value)) {
            return get_class($value);
        }
        if (is_array($value)) {
            return 'array(' . count($value) . ')';
        }
        if (is_string($value)) {
            $short = mb_strlen($value) > 80 ? mb_substr($value, 0, 80) . '…' : $value;
            return "'" . str_replace(["\r", "\n"], ['\r', '\n'], $short) . "'";
        }
        return var_export($value, true);
    }

/**
 * SQL and parameters of a database error.
 *
 * @param \Throwable $exception Exception
 * @return array|null
 */
    public function sql(Throwable $exception): ?array {
        for ($error = $exception; $error !== null; $error = $error->getPrevious()) {
            if (method_exists($error, 'getQuery') && is_object($query = $error->getQuery()) && method_exists($query, 'getSQL')) {
                $params = method_exists($query, 'getParams') ? $query->getParams() : [];
                return [
                    'sql' => $query->getSQL(),
                    'params' => array_map(fn ($value) => is_scalar($value) || $value === null ? $value : $this->exportArgument($value), (array)$params),
                ];
            }
        }
        return null;
    }

/**
 * The request: method, URL, client, headers, query, data, cookies.
 *
 * @return array|null
 */
    public function request(): ?array {
        $request = $this->_request;
        if ($request === null) {
            if (PHP_SAPI === 'cli') {
                return ['method' => 'CLI', 'url' => implode(' ', $_SERVER['argv'] ?? [])] + array_fill_keys(['ip', 'referer', 'headers', 'query', 'data', 'cookies', 'files'], null);
            }
            return null;
        }

        $read = function (callable $read, $default = null) {
            try {
                return $read();
            } catch (Throwable $error) {
                return $default;
            }
        };

        $headers = (array)$read(fn () => $request->header(), []);
        foreach ($headers as $name => $value) {
            if (in_array(strtolower((string)$name), static::SECRET_HEADERS, true)) {
                $headers[$name] = static::MASK;
            }
        }
        ksort($headers);

        $cookies = (array)$read(fn () => $request->cookies(), []);

        return [
            'method' => (string)$read(fn () => $request->method(), env('REQUEST_METHOD')),
            'url' => (string)$read(fn () => $request->scheme() . '://' . $request->host() . $request->here(), env('REQUEST_URI')),
            'ip' => (string)$read(fn () => $request->clientIp(), env('REMOTE_ADDR')),
            'referer' => (string)$read(fn () => $request->referer(), ''),
            'headers' => $headers,
            'query' => $this->mask((array)$read(fn () => $request->query(), [])),
            'data' => $this->mask((array)$read(fn () => $request->data(), [])),
            'cookies' => array_fill_keys(array_keys($cookies), static::MASK),
            'files' => array_map(fn ($file) => is_array($file) ? array_intersect_key($file, array_flip(['name', 'type', 'size', 'error'])) : $file, $_FILES),
        ];
    }

/**
 * The session's data, if a session is open (none is started for this).
 *
 * @return array|null
 */
    public function session(): ?array {
        if (session_status() !== PHP_SESSION_ACTIVE || !isset($_SESSION)) {
            return null;
        }
        return $this->mask($_SESSION);
    }

/**
 * Route parameters of the request.
 *
 * @return array|null
 */
    public function route(): ?array {
        if ($this->_request === null || !isset($this->_request->params) || !is_array($this->_request->params)) {
            return null;
        }
        $params = $this->_request->params;
        unset($params['_Token'], $params['_csrfToken']);

        return $this->mask($params);
    }

/**
 * PHP, framework and server.
 *
 * @return array
 */
    public function environment(): array {
        $start = $_SERVER['REQUEST_TIME_FLOAT'] ?? null;

        return [
            'NataPHP' => defined('VERSION') ? VERSION : null,
            'PHP' => PHP_VERSION . ' (' . PHP_SAPI . ')',
            'OS' => PHP_OS_FAMILY . ' ' . php_uname('r'),
            'Server' => env('SERVER_SOFTWARE') ?: null,
            'debug' => var_export(Configure::read('debug'), true),
            'development' => var_export(Configure::read('development'), true),
            'Database.config' => Configure::read('Database.config'),
            'Timezone' => date_default_timezone_get(),
            'Memory peak' => round(memory_get_peak_usage(true) / 1048576, 1) . ' MB',
            'Time' => $start ? round((microtime(true) - $start) * 1000) . ' ms' : null,
            'Included files' => count(get_included_files()),
        ];
    }

/**
 * Values with the secret ones masked, nested arrays and objects shortened.
 *
 * @param array $values Values
 * @param int $depth Levels left
 * @return array
 */
    public function mask(array $values, int $depth = 4): array {
        foreach ($values as $key => $value) {
            if (is_string($key) && preg_match(static::SECRET_KEY, $key)) {
                $values[$key] = static::MASK;
            } elseif (is_array($value)) {
                $values[$key] = $depth > 1 ? $this->mask($value, $depth - 1) : 'array(' . count($value) . ')';
            } elseif (is_object($value)) {
                $values[$key] = method_exists($value, 'toArray') && $depth > 1
                    ? ['(' . get_class($value) . ')' => $this->mask((array)$value->toArray(), $depth - 1)]
                    : get_class($value);
            }
        }
        return $values;
    }

/**
 * The report as plain text.
 *
 * @param array $report What toArray() gives
 * @return string
 */
    public function toText(array $report): string {
        $exception = $report['exception'];
        $text = sprintf("%s: %s\nat %s:%d\n", $exception['class'], $exception['message'], $exception['path'], $exception['line']);

        foreach ($report['previous'] as $previous) {
            $text .= sprintf("\nCaused by %s: %s\nat %s:%d\n", $previous['class'], $previous['message'], $previous['path'], $previous['line']);
        }

        if ($report['sql']) {
            $text .= "\nSQL:\n" . $report['sql']['sql'] . "\n";
            if ($report['sql']['params']) {
                $text .= 'Params: ' . json_encode($report['sql']['params'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
            }
        }

        $text .= "\nStack:\n";
        foreach ($report['frames'] as $frame) {
            $text .= sprintf("#%d %s%s%s\n",
                $frame['index'],
                $frame['path'],
                $frame['line'] ? ':' . $frame['line'] : '',
                $frame['call'] ? '  ' . preg_replace('/\(\)$/', '(' . implode(', ', $frame['args']) . ')', $frame['call']) : ''
            );
        }

        foreach ($report['frames'] as $frame) {
            if ($frame['code']) {
                $text .= sprintf("\nCode at %s:%d:\n", $frame['path'], $frame['line']);
                foreach ($frame['code'] as $line) {
                    $text .= sprintf("%s%5d | %s\n", $line['current'] ? '>' : ' ', $line['number'], $line['code']);
                }
                break;
            }
        }

        if ($report['request']) {
            $request = $report['request'];
            $text .= sprintf("\nRequest: %s %s\n", $request['method'], $request['url']);
            foreach (['query', 'data'] as $part) {
                if (!empty($request[$part])) {
                    $text .= ucfirst($part) . ': ' . json_encode($request[$part], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR) . "\n";
                }
            }
        }
        if ($report['route']) {
            $text .= 'Route: ' . json_encode($report['route'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR) . "\n";
        }

        $text .= "\nEnvironment:\n";
        foreach ($report['environment'] as $name => $value) {
            if ($value !== null) {
                $text .= sprintf("%s: %s\n", $name, $value);
            }
        }

        return $text;
    }

}
