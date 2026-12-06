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
 * @since         NataPHP 2.1.0
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\FilesystemManager;

use Nata\Core\Configure;
use Nata\FilesystemManager\Exception\UploadTokenException;

/**
 * The token of an upload field: it lets the browser ask the presign endpoint
 * for upload URLs, within the field's rules.
 *
 * The form's Upload element issues it when the form is rendered; the endpoint
 * (Nata\Controller\Upload) verifies it on every file. Nothing is stored:
 *
 * ```
 * <uuid7>.<rules, base64url JSON>.<HMAC-SHA256, base64url>
 * ```
 *
 * - The UUIDv7 carries the moment it was issued (its first 48 bits, in ms):
 *   the token's age is read from it.
 * - The rules are the field's: form, field, store, accepted and refused
 *   types, maximum size and number of files.
 * - The HMAC (keyed with Security.salt) covers the UUID, the rules and the
 *   binding (the browser's CSRF token): a token changed in any way, or used
 *   from another browser, is refused.
 *
 * Config (`Filesystem.uploadToken`):
 *
 * - expires: seconds a token lasts (default 7200). It must cover the time the
 *   person takes to fill in the form: every file of the field uses it.
 * - presignsPerFile: presigned URLs a token gives per file the field allows
 *   (default 3: replacing a file, retrying a failed upload).
 */
class UploadToken {

/**
 * Seconds a token lasts by default.
 */
    public const DEFAULT_EXPIRES = 7200;

/**
 * Presigned URLs per allowed file, by default.
 */
    public const DEFAULT_PRESIGNS_PER_FILE = 3;

/**
 * Issues a token for the given rules.
 *
 * @param array $rules The field's rules: form, field, store, accept, refuse,
 *   maxSize, max (see Nata\Form\Element\Upload::uploadToken()).
 * @param string $binding What ties the token to the browser (its CSRF token).
 * @param int|null $now Time in milliseconds (tests).
 * @return string
 */
    public static function issue(array $rules, string $binding, ?int $now = null): string {
        $id = static::uuid7($now);
        $payload = static::_base64UrlEncode(json_encode($rules, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        return $id . '.' . $payload . '.' . static::_signature($id, $payload, $binding);
    }

/**
 * Verifies a token and returns its id, rules and age.
 *
 * @param string $token Token.
 * @param string $binding The browser's binding (its CSRF token).
 * @param int|null $now Time in milliseconds (tests).
 * @return array{id: string, rules: array, issuedAt: int}
 * @throws \Nata\FilesystemManager\Exception\UploadTokenException when it is
 *   malformed, forged, from another browser or expired.
 */
    public static function verify(string $token, string $binding, ?int $now = null): array {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new UploadTokenException('Malformed upload token.');
        }
        [$id, $payload, $signature] = $parts;

        $issuedAt = static::uuid7Time($id);
        if ($issuedAt === null) {
            throw new UploadTokenException('Malformed upload token.');
        }
        if (!hash_equals(static::_signature($id, $payload, $binding), $signature)) {
            throw new UploadTokenException('Invalid upload token.');
        }

        $now ??= (int)floor(microtime(true) * 1000);
        $expires = (int)(Configure::read('Filesystem.uploadToken.expires') ?? static::DEFAULT_EXPIRES);
        // A token from the future (clock skew of more than a minute) is not trusted either
        if ($issuedAt > $now + 60000 || $now - $issuedAt > $expires * 1000) {
            throw new UploadTokenException('The upload token expired. Reload the page.');
        }

        $rules = json_decode((string)static::_base64UrlDecode($payload), true);
        if (!is_array($rules)) {
            throw new UploadTokenException('Malformed upload token.');
        }

        return ['id' => $id, 'rules' => $rules, 'issuedAt' => $issuedAt];
    }

/**
 * Whether a file of this extension and mime type is allowed by the rules'
 * accepted and refused types (extensions, mime types or `type/*`), as the
 * Upload element checks the stored file on submit.
 *
 * @param array $rules Rules.
 * @param string $extension Extension, without the dot.
 * @param string $mime Mime type.
 * @return bool
 */
    public static function allowsType(array $rules, string $extension, string $mime): bool {
        $accept = $rules['accept'] ?? null;
        if ($accept && $accept !== '*') {
            foreach ((array)$accept as $type) {
                if (static::_typeMatches((string)$type, $extension, $mime)) {
                    return true;
                }
            }
            return false;
        }

        foreach ((array)($rules['refuse'] ?? []) as $type) {
            if (static::_typeMatches((string)$type, $extension, $mime)) {
                return false;
            }
        }
        return true;
    }

/**
 * A UUIDv7 (RFC 9562): 48 bits of Unix time in milliseconds, then random bits.
 *
 * @param int|null $now Time in milliseconds.
 * @return string
 */
    public static function uuid7(?int $now = null): string {
        $now ??= (int)floor(microtime(true) * 1000);
        $bytes = substr(pack('J', $now), 2) . random_bytes(10);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x70); // version 7
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80); // RFC 9562 variant
        $hex = bin2hex($bytes);

        return sprintf('%s-%s-%s-%s-%s', substr($hex, 0, 8), substr($hex, 8, 4), substr($hex, 12, 4), substr($hex, 16, 4), substr($hex, 20));
    }

/**
 * The time (Unix, in milliseconds) a UUIDv7 was made; null if it is not one.
 *
 * @param string $uuid UUID.
 * @return int|null
 */
    public static function uuid7Time(string $uuid): ?int {
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $uuid)) {
            return null;
        }
        $hex = substr(str_replace('-', '', $uuid), 0, 12);

        return (int)hexdec($hex);
    }

/**
 * Whether one accepted/refused type matches the file.
 *
 * @param string $type Extension, mime type or `type/*`.
 * @param string $extension Extension, without the dot.
 * @param string $mime Mime type.
 * @return bool
 */
    protected static function _typeMatches(string $type, string $extension, string $mime): bool {
        $type = strtolower(trim($type));
        if ($type === '') {
            return false;
        }
        $topLevel = strtolower(explode('/', $mime)[0]);
        if (!str_contains($type, '/')) {
            // An extension, or a top-level type ("image"), as File::is() takes it
            return $type === strtolower(ltrim($extension, '.')) || $type === $topLevel;
        }
        if (str_ends_with($type, '/*')) {
            return substr($type, 0, -2) === $topLevel;
        }
        return Mimetype::is($type, strtolower($mime));
    }

/**
 * The token's signature.
 *
 * @param string $id UUID.
 * @param string $payload Encoded rules.
 * @param string $binding Binding.
 * @return string
 */
    protected static function _signature(string $id, string $payload, string $binding): string {
        $key = (string)Configure::read('Security.salt');

        return static::_base64UrlEncode(hash_hmac('sha256', "nata.upload-token\n" . $id . "\n" . $payload . "\n" . $binding, $key, true));
    }

/**
 * Base64url without padding.
 *
 * @param string $data Data.
 * @return string
 */
    protected static function _base64UrlEncode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

/**
 * Decodes base64url.
 *
 * @param string $data Data.
 * @return string|false
 */
    protected static function _base64UrlDecode(string $data) {
        return base64_decode(strtr($data, '-_', '+/'), true);
    }

}
