<?php
/**
 * NataPHP Framework
 *
 * @copyright     Copyright (c) Sérgio Dinis Lopes (http://nataphp.com)
 * @link          http://nataphp.com NataPHP Project
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\Form;

use InvalidArgumentException;
use Nata\Core\Configure;

/**
 * A signed challenge for a form shown, with an optional proof of work: the
 * browser (nata.form.js, in a Web Worker) finds a nonce whose SHA-256 of
 * "<challenge>:<nonce>" starts with `bits` zero bits, about 2^bits hashes
 * (16 bits: a fraction of a second on a phone), and sends it back.
 *
 * The challenge is `salt.bits.hmac` (a random salt, so each form shown has
 * its own id for a one-time use, kept by the caller); solved, the browser
 * sends `salt.bits.hmac.nonce`. With 0 bits there is no work, only the id.
 * No session, cookie or third-party script.
 *
 * ```php
 * $pow = new ProofOfWork(['bits' => 16]);
 * $challenge = $pow->challenge();    // in the form, data-nata-pow="16"
 * $id = $pow->verify($posted);       // the salt, or null: $pow->reason()
 * ```
 */
class ProofOfWork {

/**
 * Reason: no challenge, or one not signed by this server.
 *
 * @var string
 */
    const REASON_TOKEN = 'token';

/**
 * Reason: the work was not done (no nonce, or a wrong one).
 *
 * @var string
 */
    const REASON_POW = 'pow';

/**
 * Highest number of bits accepted (2^24 hashes is already seconds of work).
 *
 * @var int
 */
    const MAX_BITS = 24;

/**
 * Zero bits the hash must start with (0: no work).
 *
 * @var int
 */
    protected int $_bits;

/**
 * HMAC secret.
 *
 * @var string
 */
    protected string $_secret;

/**
 * Why the last verify() returned null.
 *
 * @var string|null
 */
    protected ?string $_reason = null;

/**
 * Constructor.
 *
 * Options: `bits` (default 16; 0 for no work) and `secret` (default
 * `Security.salt`).
 *
 * @param array $options Options.
 * @throws \InvalidArgumentException Without a secret, or with bits out of 0-24.
 */
    public function __construct(array $options = []) {
        $options += ['bits' => 16, 'secret' => Configure::read('Security.salt')];
        if (!is_string($options['secret']) || $options['secret'] === '') {
            throw new InvalidArgumentException('ProofOfWork needs a secret: set Security.salt or pass the "secret" option.');
        }
        $bits = (int)$options['bits'];
        if ($bits < 0 || $bits > static::MAX_BITS) {
            throw new InvalidArgumentException(sprintf('ProofOfWork: bits must be between 0 and %d.', static::MAX_BITS));
        }
        $this->_bits = $bits;
        $this->_secret = $options['secret'];
    }

/**
 * Zero bits asked for.
 *
 * @return int
 */
    public function bits(): int {
        return $this->_bits;
    }

/**
 * A new challenge, for a form being shown now.
 *
 * @return string `salt.bits.hmac`
 */
    public function challenge(): string {
        $signed = bin2hex(random_bytes(12)) . '.' . $this->_bits;
        return $signed . '.' . $this->_sign($signed);
    }

/**
 * Check a posted challenge (and its nonce, when there is work).
 *
 * The bits are the challenge's own (signed), so a form shown before the
 * difficulty changed is still checked as it was asked.
 *
 * @param mixed $value Posted value: `salt.bits.hmac[.nonce]`.
 * @return string|null The challenge's salt (its id, for a one-time use), or
 *     null (reason() tells why).
 */
    public function verify($value): ?string {
        $this->_reason = null;
        if (!is_string($value) || !preg_match('/^([0-9a-f]{24})\.(\d{1,2})\.([0-9a-f]{64})(?:\.(\d{1,16}))?$/', $value, $parts)) {
            $this->_reason = static::REASON_TOKEN;
            return null;
        }
        [, $salt, $bits, $hmac] = $parts;
        $nonce = $parts[4] ?? null;
        if (!hash_equals($this->_sign($salt . '.' . $bits), $hmac)) {
            $this->_reason = static::REASON_TOKEN;
            return null;
        }
        if ((int)$bits > 0) {
            $challenge = $salt . '.' . $bits . '.' . $hmac;
            if ($nonce === null || static::zeroBits(hash('sha256', $challenge . ':' . $nonce, true)) < (int)$bits) {
                $this->_reason = static::REASON_POW;
                return null;
            }
        }
        return $salt;
    }

/**
 * Why the last verify() returned null: "token" or "pow".
 *
 * @return string|null
 */
    public function reason(): ?string {
        return $this->_reason;
    }

/**
 * Leading zero bits of a binary string.
 *
 * @param string $binary Bytes (a raw hash).
 * @return int
 */
    public static function zeroBits(string $binary): int {
        $bits = 0;
        $length = strlen($binary);
        for ($i = 0; $i < $length; $i++) {
            $byte = ord($binary[$i]);
            if ($byte === 0) {
                $bits += 8;
                continue;
            }
            for ($mask = 0x80; ($byte & $mask) === 0; $mask >>= 1) {
                $bits++;
            }
            break;
        }
        return $bits;
    }

/**
 * HMAC of a challenge's signed part.
 *
 * @param string $signed `salt.bits`
 * @return string
 */
    protected function _sign(string $signed): string {
        return hash_hmac('sha256', 'pow|' . $signed, $this->_secret);
    }
}
