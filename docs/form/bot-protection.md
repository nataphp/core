# Bot protection

Spam bots post to public forms: contact, sign-up, newsletter, "ask for a
quote". `Form::botProtection()` catches them on the server without a
CAPTCHA, a third-party script, a cookie or a session. Added in 3.5.0.

A caught submission is not refused with an error. A bot shown an error
tries again and studies the form, so it is answered as if it had worked,
and nothing is saved.

## Turning it on

The protection is turned on form by form. Only public forms get bots, and
a form behind a login has nothing to gain from it. Configure does not turn
it on for the whole app ([defaults for the app](#defaults-for-the-app)).

In the form class:

```php
public function initialize() {
    parent::initialize();
    $this->botProtection(true);
    // elements…
}
```

Or when the controller loads the form:

```php
$form = $this->Form->get('Contact/Web', ['botProtection' => true]);
```

| Value | Protection |
|---|---|
| `false` (default) | off |
| `true` | on |
| an array | on, with the options below (`'enabled'` is `true` or `false`) |

### A form for visitors and signed-in users

A form is usually either public (sign-up, contact) or behind a login, so
turning the protection on in the public ones is enough. For a form that both
use, the controller decides, since it knows who is signed in:

```php
$form = $this->Form->get('Comments/Add');
$form->botProtection(!$this->Auth->user());
```

The `'guests'` value and its `sessionKey` option, which did this inside the
form, were removed in 3.6.0: giving them throws a `FormException`.

## What it checks

Always on, with no JavaScript and no cache needed:

- **A trap field.** A text field hidden off screen, out of the tab order and
  in an `aria-hidden` box, so neither people nor screen readers reach it. A
  bot fills it in. Its name changes with each form shown, among plausible
  names that browsers do not autofill (`website`, `homepage`, `url`,
  `blog`…, `Form::BOT_TRAP_NAMES`), and it never takes the name of one of
  the form's own fields. A submission with the trap filled in, or without
  the field at all, is caught.
- **A signed time.** When the form was shown, signed with `Security.salt`.
  A submission without it, with a forged one, or sent faster than
  `minSeconds` (default 3) is caught.

Three stronger layers, each off until the array asks for it:

```php
$this->botProtection([
    'replay' => true,
    'pow' => true,
    'rateLimit' => [5, 3600],
]);
```

- **`replay`**: each form shown carries a signed id (`_bp`), spent by its
  first valid submission. A bot cannot load the form once and post it a
  thousand times.
- **`pow`**: a proof of work. `true` is 16 bits, or give the bits (1-24).
  The browser finds a number whose SHA-256, with the form's challenge,
  starts with that many zero bits: about 65,000 hashes for 16 bits, roughly
  0.1 s on a computer and under 1 s on a phone. It runs in a Web Worker as
  soon as the page loads, while the person fills the form in. A submission
  without the work is caught, so **a browser without JavaScript is caught
  too**. Turns on `replay`.
- **`rateLimit`**: valid submissions per IP and form. `true` is 5 per hour,
  or give `[hits, seconds]`. It uses `Nata\Cache\RateLimiter`.

Only a **valid** submission spends the id and counts for the rate limit. A
person who gets a validation error, fixes it and sends the same form again
is not caught.

## The cache

`replay`, `pow` and `rateLimit` keep what was spent in a cache
configuration, `rate_limit` by default (option `cache`). It must exist, and
keep its entries at least as long as the rate limit's window. In
`config/bootstrap.inc.php`:

```php
Cache::config('rate_limit', ['engine' => 'File', 'duration' => '+1 hour', 'prefix' => 'app_rl_']);
```

Without it, the first submission of a protected form throws a
`RuntimeException` that names the cache. A spent id is refused while it is
in the cache. After the cache forgets it, the same form shown can be posted
once more, which the rate limit covers.

## The controller

Check `isTrapped()` **before** `isValid()`, and answer with a success that
looks like the real one. Make it slightly different (a full stop for an
exclamation mark, a different page title), so you can tell the two apart in
a report or a screenshot and the bot cannot:

```php
$form = $this->Form->get('Contact/Web');

if ($this->request->is('post')) {
    if ($form->isTrapped()) {
        Log::write('info', sprintf('Contact form: bot (%s)', $form->trapReason()));
        $this->Flash->success(__('Message sent.'));
        return $this->redirect(['action' => 'contact']);
    }
    if ($form->isValid()) {
        // save, send…
        $this->Flash->success(__('Message sent!'));
        return $this->redirect(['action' => 'contact']);
    }
}
```

For a caught submission `isValid()` is `false`, with no error message and no
field validated, so the errors tell the bot nothing either. A controller
that does not check `isTrapped()` shows the bot the form again, without an
error, and saves nothing.

`trapReason()` says why:

| Reason | Layer | The submission |
|---|---|---|
| `filled` | trap | filled the trap field in |
| `missing` | trap | did not send the trap field |
| `token` | time, `replay` | had no signed time or id, or a forged one |
| `too_fast` | time | came sooner than `minSeconds` after the form was shown |
| `pow` | `pow` | had no proof of work, or a wrong one |
| `replay` | `replay` | was a form shown that had already been sent |
| `rate_limit` | `rateLimit` | went over the limit of its IP |

The reasons are also constants: `Honeypot::REASON_FILLED`,
`REASON_MISSING`, `REASON_TOKEN`, `REASON_TOO_FAST`,
`ProofOfWork::REASON_POW`, `Form::TRAP_REPLAY` and `Form::TRAP_RATE_LIMIT`.

`botSignals()` lists signs of a script in the request, to log or to weigh
with your own checks: `no_user_agent`, `http_library` (curl,
python-requests…), `no_accept_language`, `no_sec_fetch`. They never catch a
submission by themselves, because privacy tools and old browsers send
requests like these too.

## The template

Nothing to add. `{Form->close}` (or `{Form->all}`) prints the trap, the
signed time and, with `replay` or `pow`, the id. With `pow` it also prints
`<script src="/nata/nata.pow.min.js" defer>` (with `?v=` and
`Asset.version` when it is set), so a page without `nata.form.min.js` does
the work too. The trap is printed once per form shown, whichever of the two
prints it.

### A Content-Security-Policy

The trap's box is moved off screen in three ways: the class `nata-hp`
(in `nata.form.css`), the theme's `botTrap` classes, and an inline `style`
for a page with neither. A policy without `'unsafe-inline'` in `style-src`
ignores the inline style, and the trap would show: such a page loads
`nata.form.css`, or gives its theme a class its own CSS hides:

```php
Configure::write('Form.themes.site', ['extends' => 'nata', 'classes' => ['botTrap' => 'site-trap']]);
```

```css
.site-trap { position: absolute; left: -10000px; width: 1px; height: 1px; overflow: hidden; }
```

Do not hide it with `display: none`: some bots skip such fields.

A form with its own `<form>` markup and no `{Form->close}` prints it itself,
inside the `<form>`:

```smarty
<form method="post" action="/contact">
    …
    {$form->botTrap()}
</form>
```

Forget it and every submission of that form is caught, silently, as
`missing`.

## In the browser

With `pow`, `nata.pow.min.js` (also inside `nata.form.min.js`; a page with
both binds once):

- starts the work as soon as a challenge is on the page, including one that
  arrives later in an htmx swap or an AJAX answer;
- holds a submission sent before the work is done, native, AJAX or htmx, and
  sends it by itself when it is;
- holds it until `minSeconds` have passed since the form appeared, too, so a
  person whose form the page filled in (a remembered name and phone) is never
  caught as `too_fast`;
- runs the work on the page, in short slices, when a Content-Security-Policy
  blocks workers made from a `blob:`.

Without `pow` there is no script: the trap and the signed time work in any
browser, with or without JavaScript.

## Options

| Option | Default | |
|---|---|---|
| `enabled` | `true` in an array | `true` or `false` |
| `minSeconds` | `3` | seconds between showing and sending |
| `names` | `Form::BOT_TRAP_NAMES` | the names the trap takes |
| `label` | `'Website'` | the trap's label, read by nobody but bots |
| `tokenField` | `'_hp'` | the signed time's field |
| `replay` | `false` | [one submission per form shown](#what-it-checks) |
| `pow` | `false` | `true` (16 bits) or the bits, 1-24 |
| `rateLimit` | `false` | `true` (`[5, 3600]`) or `[hits, seconds]` |
| `cache` | `'rate_limit'` | the [cache](#the-cache) of the three layers above |
| `challengeField` | `'_bp'` | the id's field |
| `script` | `true` | print `nata.pow.min.js` with a `pow` form; `false` when the layout loads it, or `nata.form.min.js`, itself |
| `secret` | `Security.salt` | the HMAC secret |

`botProtection()` with no argument returns the options in force, or `false`
when the protection is off.

## Defaults for the app

`Configure 'Form.botProtection'` holds the app's default options, merged
under each form's. It turns no form on, and anything but an array there
throws, so that no one believes they turned on every form:

```php
Configure::write('Form.botProtection', ['minSeconds' => 4, 'rateLimit' => [10, 3600]]);
```

## Things to know

- **No JavaScript.** Without `pow`, a protected form works without
  JavaScript. With `pow`, it does not: leave `pow` off where every form must
  work without scripts.
- **Too fast without `pow`.** Without the script nothing holds a quick
  submission. A person who sends within `minSeconds` (a short form the page
  filled in) is caught as `too_fast` and gets the fake success. Keep
  `minSeconds` low on such forms, or use `pow`, whose script waits for them.
- **An AJAX form that stays on the page.** With `replay`, a second
  submission from the same page, without reloading it, is a replay: the
  person gets the fake success and the message is lost. Reload or replace
  the form after a valid submission.
- **Multi-step forms** (a cart, a booking flow) are seldom a target: a bot
  has to go through every step first. Protect the forms a bot can post in
  one request.
- **On its own.** `Nata\Form\Honeypot` (the trap and the signed time) and
  `Nata\Form\ProofOfWork` (the signed challenge) can be used outside a form
  of the builder. Their docblocks have the details.
