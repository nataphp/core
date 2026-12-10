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
use LogicException;
use Nata\Core\Configure;

/**
 * Bot trap for public forms, without session or cookie.
 *
 * Two checks, both on the posted data:
 *
 * 1. a text field people never see (moved off screen, out of the tab order,
 *    `aria-hidden`) and bots fill in;
 * 2. a token with the time the form was shown, signed with HMAC: a post
 *    without a valid token, or sent less than `minSeconds` after the form was
 *    shown, is a bot.
 *
 * With `names`, the trap's name changes each time the form is shown: one of
 * those names, chosen at random and signed in the token, so a bot written for
 * the site cannot skip a known name. Keep them plausible (a bot fills a field
 * that looks real) and away from what browsers autofill (name, email, phone,
 * address, company), or a person's browser falls into the trap.
 *
 * The token has no upper age: a person may leave the page open for hours, and
 * a bot that can fetch the page can always fetch a fresh token. Pair it with a
 * rate limit (`Nata\Cache\RateLimiter`).
 *
 * The secret defaults to `Security.salt`. The field and token live outside
 * the namespace of a Nata form: read them from the raw request data. A Nata
 * form does all of this with its `botProtection` option.
 *
 * ```php
 * // controller, when showing the form
 * $this->set('honeypot', (new Honeypot())->html());
 *
 * // controller, when receiving it
 * $honeypot = new Honeypot();
 * if ($honeypot->isBot($this->request->data())) {
 *     Log::write('debug', 'Proposal refused: ' . $honeypot->reason());
 *     // answer as if it had worked, so the bot learns nothing
 * }
 * ```
 */
class Honeypot {

/**
 * Reasons given by reason().
 */
    const REASON_FILLED = 'filled';
    const REASON_MISSING = 'missing';
    const REASON_TOKEN = 'token';
    const REASON_TOO_FAST = 'too_fast';

/**
 * Name of the trap field (without `names`). Something a bot wants to fill.
 *
 * @var string
 */
    protected string $_field;

/**
 * Names the trap takes, one per form shown (empty: always `$_field`).
 *
 * @var string[]
 */
    protected array $_names;

/**
 * Names of `names` the trap never takes: the form's own fields.
 *
 * @var string[]
 */
    protected array $_exclude;

/**
 * Name of the hidden token field.
 *
 * @var string
 */
    protected string $_tokenField;

/**
 * Minimum seconds between showing and posting the form.
 *
 * @var int
 */
    protected int $_minSeconds;

/**
 * Whether a post without the trap field is a bot (a browser always sends it,
 * empty).
 *
 * @var bool
 */
    protected bool $_requireField;

/**
 * HMAC secret.
 *
 * @var string
 */
    protected string $_secret;

/**
 * Current Unix time (replaceable in tests).
 *
 * @var callable(): int
 */
    protected $_clock;

/**
 * Why the last isBot() call returned true (null when it returned false).
 *
 * @var string|null
 */
    protected ?string $_reason = null;

/**
 * Constructor.
 *
 * Options: `field` (default "website"), `names` (names the trap takes, one
 * at random per form shown; default none: always `field`), `exclude` (names
 * of `names` never taken, such as the form's own fields; they stay in the
 * signature, so a token is checked the same whatever the form holds when it
 * is posted), `tokenField`
 * (default "_hp"), `minSeconds` (default 3), `requireField` (a post without
 * the trap field is a bot; default false), `secret` (default `Security.salt`)
 * and `clock` (callable returning the Unix time; default time()).
 *
 * @param array $options Options.
 * @throws \InvalidArgumentException Without a secret, or with an invalid name.
 */
    public function __construct(array $options = []) {
        $options += [
            'field' => 'website',
            'names' => [],
            'exclude' => [],
            'tokenField' => '_hp',
            'minSeconds' => 3,
            'requireField' => false,
            'secret' => Configure::read('Security.salt'),
            'clock' => null,
        ];
        if (!is_string($options['secret']) || $options['secret'] === '') {
            throw new InvalidArgumentException('Honeypot needs a secret: set Security.salt or pass the "secret" option.');
        }

        $this->_field = (string)$options['field'];
        $this->_names = array_values(array_unique(array_map('strval', (array)$options['names'])));
        foreach ($this->_names as $name) {
            if (!preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $name) || $name === (string)$options['tokenField']) {
                throw new InvalidArgumentException(sprintf('Honeypot: "%s" is not a valid name for the trap field.', $name));
            }
        }
        $this->_exclude = array_map('strval', (array)$options['exclude']);
        $this->_tokenField = (string)$options['tokenField'];
        $this->_minSeconds = max(0, (int)$options['minSeconds']);
        $this->_requireField = (bool)$options['requireField'];
        $this->_secret = $options['secret'];
        $this->_clock = $options['clock'] ?? 'time';
    }

/**
 * A new token for a form being shown now. With `names`, use fields(): the
 * token names its own trap.
 *
 * @return string "<timestamp>.<hmac>", or "<timestamp>.<name index>.<hmac>" with `names`
 */
    public function token(): string {
        return $this->fields()['token'];
    }

/**
 * Names and token, for templates that write their own markup.
 *
 * @return array{field: string, tokenField: string, token: string}
 */
    public function fields(): array {
        $time = (string)(int)($this->_clock)();
        if ($this->_names === []) {
            $field = $this->_field;
            $token = $time . '.' . $this->_sign($time);
        } else {
            $free = array_keys(array_diff($this->_names, $this->_exclude));
            if ($free === []) {
                throw new LogicException('Honeypot: every name of "names" is excluded (the form has fields with all of them).');
            }
            $index = (string)$free[random_int(0, count($free) - 1)];
            $field = $this->_names[$index];
            $token = $time . '.' . $index . '.' . $this->_sign($time . '.' . $index);
        }

        return [
            'field' => $field,
            'tokenField' => $this->_tokenField,
            'token' => $token,
        ];
    }

/**
 * Markup of the trap field and the token, to print inside the <form>.
 * Moved off screen, not with `display: none`, which some bots skip: by the
 * class `nata-hp` (in nata.form.css) and the extra classes given, and by
 * inline CSS for a page without either. A Content-Security-Policy without
 * 'unsafe-inline' ignores the inline CSS, so such a page needs the class's
 * CSS (or its own, through `$class`). The trap is out of the tab order and
 * its box is `aria-hidden`, so neither the keyboard nor a screen reader
 * reaches it.
 *
 * @param string $label Label of the trap field, read by nobody but bots.
 * @param string|null $id Id of the trap field (default "hp-<name>"): give one
 *     per form when a page has two.
 * @param string $class Extra classes of the box that hide it (a theme's).
 * @return string HTML.
 */
    public function html(string $label = 'Website', ?string $id = null, string $class = ''): string {
        $fields = $this->fields();
        $field = htmlspecialchars($fields['field'], ENT_QUOTES, 'UTF-8');
        $id = htmlspecialchars($id ?? 'hp-' . $fields['field'], ENT_QUOTES, 'UTF-8');
        $class = trim('nata-hp ' . $class);
        return '<div class="' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '" aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden">'
            . '<label for="' . $id . '">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</label>'
            . '<input type="text" id="' . $id . '" name="' . $field . '" value="" tabindex="-1" autocomplete="off">'
            . '</div>'
            . '<input type="hidden" name="' . htmlspecialchars($this->_tokenField, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars($fields['token'], ENT_QUOTES, 'UTF-8') . '">';
    }

/**
 * Whether the posted data comes from a bot.
 *
 * @param array $data Raw request data (the trap and token are top-level keys).
 * @return bool True for a bot; reason() tells why.
 */
    public function isBot(array $data): bool {
        $this->_reason = null;

        // Without names the trap is known before the token: checked first
        if ($this->_names === [] && $this->_trapRefused($data, $this->_field)) {
            return true;
        }

        $token = $data[$this->_tokenField] ?? null;
        $pattern = $this->_names === [] ? '/^(\d{1,12})\.([0-9a-f]{64})$/' : '/^(\d{1,12})\.(\d{1,3})\.([0-9a-f]{64})$/';
        if (!is_string($token) || !preg_match($pattern, $token, $parts)) {
            return $this->_refuse(static::REASON_TOKEN);
        }
        $signed = $this->_names === [] ? $parts[1] : $parts[1] . '.' . $parts[2];
        if (!hash_equals($this->_sign($signed), end($parts))) {
            return $this->_refuse(static::REASON_TOKEN);
        }

        if ($this->_names !== []) {
            if (!isset($this->_names[(int)$parts[2]])) {
                return $this->_refuse(static::REASON_TOKEN);
            }
            if ($this->_trapRefused($data, $this->_names[(int)$parts[2]])) {
                return true;
            }
        }

        $elapsed = (int)($this->_clock)() - (int)$parts[1];
        if ($elapsed < $this->_minSeconds) {
            return $this->_refuse(static::REASON_TOO_FAST);
        }

        return false;
    }

/**
 * Why the last isBot() said yes: "filled", "missing", "token" or "too_fast".
 *
 * @return string|null Reason, or null when it said no.
 */
    public function reason(): ?string {
        return $this->_reason;
    }

/**
 * Whether the trap field refuses the post: filled, or missing when it is
 * required.
 *
 * @param array $data Raw request data.
 * @param string $field Name of the trap.
 * @return bool True when refused (the reason is recorded).
 */
    protected function _trapRefused(array $data, string $field): bool {
        if (!array_key_exists($field, $data)) {
            return $this->_requireField ? $this->_refuse(static::REASON_MISSING) : false;
        }
        $trap = $data[$field];
        if (!is_string($trap) || trim($trap) !== '') {
            return $this->_refuse(static::REASON_FILLED);
        }
        return false;
    }

/**
 * HMAC of a timestamp (and, with `names`, of the trap's index), bound to the
 * field names so a token of one form does not pass another.
 *
 * @param string $signed Timestamp, or "timestamp.index".
 * @return string Hex HMAC-SHA256.
 */
    protected function _sign(string $signed): string {
        $names = $this->_names === [] ? $this->_field : implode(',', $this->_names);
        return hash_hmac('sha256', 'honeypot|' . $names . '|' . $this->_tokenField . '|' . $signed, $this->_secret);
    }

/**
 * Record the reason and say "bot".
 *
 * @param string $reason Reason.
 * @return bool True.
 */
    protected function _refuse(string $reason): bool {
        $this->_reason = $reason;
        return true;
    }

}
