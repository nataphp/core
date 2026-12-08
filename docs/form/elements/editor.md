# Editor (`'element' => 'editor'`)

Class `Nata\Form\Element\Editor`, extends `Nata\Form\Element\Textarea`. A
rich-text field: a `<textarea>` that `nata.form.js` hides and replaces with a
Quill 2 editor. The HTML the editor produces is copied into the textarea and
posted as one string (`<p>Hello <strong>world</strong></p>`); the model gets
that string, or `''` when the editor is empty. With a `toolbar` configuration
the editor offers only the buttons you list and keeps only their formats,
and an `image` button uploads pictures to the file storage, as the
[upload](upload.md) element does.

**The HTML is not sanitized by the server.** See [Validation](#validation).

Common options are in [Elements](../elements.md#common-options); the
textarea's own (`rows`, `allowUrls`, `translate`, addons) in
[Textarea](textarea.md).

## Example

```php
namespace App\Form\News;

use Nata\Form\Form;

class Article extends Form {

    public function initialize() {
        // Quill's default toolbar
        $this->add([
            'element' => 'editor',
            'name' => 'summary',
            'label' => __('Summary'),
        ]);

        // A toolbar of its own, with images
        $this->add([
            'element' => 'editor',
            'name' => 'body',
            'label' => __('Text'),
            'required' => true,
            'toolbar' => [
                'headings' => [2 => __('Title'), 3 => __('Subtitle')],
                'buttons' => ['bold', 'italic', '|', 'link', 'bullet', 'ordered', 'blockquote', '|', 'image', 'clean'],
                'label' => __('Text formatting'),
            ],
            'image' => ['accept' => 'jpg,png,webp', 'maxSize' => '2MB', 'max' => 10],
        ]);
    }

}
```

Use the array form of `add()`: `$this->add('body', [...])` (a name and an
array) creates a *group* named `body`, not an element.

```smarty
{Form->field name='summary'}
{Form->field name='body' description=__('Images: JPG, PNG or WebP, 2 MB at most.')}
```

## Options

| Option | Type | Default | Effect |
|---|---|---|---|
| `toolbar` | array\|false | `null` | `null`/`false`: Quill's default toolbar (headings 1–3, bold, italic, underline, strike, link, quote, code block, lists, clear) and every Quill format. An array: the core's accessible toolbar with only these controls, and only their formats are kept (pasted text loses the others). Keys below. |
| `image` | array | see below | Upload rules of the toolbar's `image` button: `store`, `accept`, `maxSize`, `max`. Without the `image` button they are not used. |

`toolbar` keys:

| Key | Type | Default | |
|---|---|---|---|
| `buttons` | string[] | `[]` | In order, from `bold`, `italic`, `underline`, `strike`, `link`, `bullet`, `ordered`, `blockquote`, `code-block`, `image`, `clean`, and `'|'` for a separator (`Editor::BUTTONS`). An unknown name throws `InvalidArgumentException`. Separators at the ends or doubled are dropped. |
| `headings` | array | `[]` | `level => label`, levels 1 to 6 (else `InvalidArgumentException`). Adds a "Text style" select before the buttons. A heading of another level (pasted, or typed as `# `) becomes the nearest configured one. |
| `paragraph` | string | `"Paragraph"` | Label of the normal text in the style select. |
| `label` | string | `"Text formatting"` | Accessible name of the toolbar (`aria-label`). |
| `classes` | array | `[]` | Extra classes, added to the core's `nata-editor-*` ones: `toolbar`, `group`, `separator`, `style`, `label`, `select`, `button`, `status`, `dialog`, `dialogTitle`, `dialogLabel`, `dialogInput`, `dialogHint`, `dialogActions`, `dialogButton`, `dialogConfirm`. |

`image` keys:

| Key | Type | Default | |
|---|---|---|---|
| `store` | string | `Filesystem.storage.defaultStore` (or `local`) | Store the images go to. |
| `accept` | string\|array | `['jpg', 'jpeg', 'png', 'gif', 'webp']` (`Editor::IMAGE_TYPES`) | Extensions or MIME types (`image/*` too). Only images are ever accepted. |
| `maxSize` | int\|string | the smallest of `upload_max_filesize`, `post_max_size`, `memory_limit` | Per image, bytes or `'2MB'`. |
| `max` | int | `20` | Images per submission (at least 1). |

Methods: `toolbar()`, `image()` (the rules with their defaults),
`hasImageButton()`, `uploadToken()`.

The textarea option `'editor' => true` on a plain `textarea` element also
gets the Quill editor (class `form-text-editor`), with the default toolbar
only, a `<label for>` and no image handling: prefer this element.

## Validation

The textarea's rules apply to the HTML string: `required` (an empty editor
posts `''`), `maxLength`/`minLength` (they count the markup too: `<p>` is 3
characters), `allowUrls => false` (`"URLs are not allowed."`, also for links).

With the `image` button, each `<img>` of the text that has
`data-nata-path` (an image uploaded with the button) is checked:

| Error | When |
|---|---|
| `Too many images in the text (maximum: %d).` | more than `image.max` |
| `Invalid file path.` | not under `uploads/tmp/`, or with `..` or `\` |
| `Store mismatch for uploaded file.` | `data-nata-store` is not the field's store |
| `Uploaded file is no longer available.` | missing in the store |
| `This type of file is not allowed.` | not an image, or not in `accept` (checked on the stored file's MIME type) |
| `The file is too big.` | above `maxSize` |
| `The file storage could not be reached. Please try again.` | the store failed (logged) |

Images without `data-nata-path` (an external URL already in the text) are
not checked.

**Nothing removes unsafe HTML.** The toolbar limits what the editor
produces, but a request can post any HTML (`<script>`, `onclick=…`), and the
element passes it to the model unchanged. Sanitize it with an allowlist
sanitizer of your choice, in `parse` (it runs before the validation, and its
result is what is validated and saved). Keep `<img>`'s `src` (with `blob:`),
`alt`, `data-nata-path` and `data-nata-store`, or the uploaded images are
lost:

```php
$this->add([
    'element' => 'editor',
    'name' => 'body',
    'toolbar' => ['buttons' => ['bold', 'italic', 'link', 'image']],
    // \App\Utility\HtmlCleaner: your allowlist sanitizer
    'parse' => fn ($html) => is_string($html) ? \App\Utility\HtmlCleaner::clean($html) : $html,
]);
```

Print the value unescaped only after that.

## Value

- Posted: the HTML of the editor, as a string (an array per language when
  `translate`). The script writes it into the textarea on every change and
  again before an AJAX submission. An empty editor (`<p><br></p>`) posts `''`.
- Model: that string, after `parse`. After a valid submission each uploaded
  image is moved from `uploads/tmp/…` to `uploads/…` and its tag rewritten
  with the file's URL, without the upload attributes:

  ```html
  <!-- posted -->
  <img src="blob:https://example.com/9b1…" alt="The square" data-nata-path="uploads/tmp/image/3f2a1/3f2a1….png" data-nata-store="local">
  <!-- saved -->
  <img src="https://cdn.example.com/uploads/image/3f2a1/3f2a1….png" alt="The square">
  ```

- Shown: the model's HTML goes into the textarea (escaped) and Quill loads
  it.

## Rendering

Widget `editor` (the core's `Textarea` widget). The textarea is hidden by
the script, so the label is a `<span id="…-label">` named by
`aria-labelledby`, not a `<label for>`. The toolbar configuration and the
image rules go in `data-*`. `{Form->field name='body'}` with a
`maxLength` of 5000, theme `nata`, token shortened:

```html
<div class="form-group f-body w-full mb-5">
  <div class="nata-field-head mb-1.5"><span id="f-body-label" class="…">Text<span class="text-red-500 ml-0.5" aria-hidden="true">*</span></span></div>
  <textarea id="f-body" name="f[body]" class="… form-text-editor" rows="3" required maxlength="5000"
            aria-labelledby="f-body-label" aria-describedby="f-body-counter f-body-error"
            data-editor-toolbar="{&quot;buttons&quot;:[&quot;bold&quot;,&quot;italic&quot;,&quot;|&quot;,&quot;link&quot;,…,&quot;image&quot;],&quot;headings&quot;:{&quot;2&quot;:&quot;Title&quot;,&quot;3&quot;:&quot;Subtitle&quot;},&quot;paragraph&quot;:null,&quot;label&quot;:&quot;Text formatting&quot;,&quot;classes&quot;:{}}"
            data-upload-token="01a257d7-c1d0-7012-….eyJmb3JtIjoi….lpIsBm…"
            data-upload-accept="jpg,png,webp" data-upload-max-size="2097152" data-upload-store="local"></textarea>
  <span id="f-body-counter" class="…" data-nata-counter-for="f-body" data-max="5000" data-limit-class="text-red-500">0/5000</span>
  <div id="f-body-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
</div>
```

Without `toolbar` there is no `data-editor-toolbar` and no token. A disabled
field has no token either. In `daisyui` the textarea gets
`class="textarea textarea-bordered w-full form-text-editor"`. The theme's
class key is `textarea`; it styles the hidden textarea, not Quill.

## Client side

`nata.form.js` (`nata.form.components.editor.init()`) turns every
`textarea.form-text-editor` into an editor on load and for new group rows.
It loads `/nata/vendor/quill/quill.js` and `quill.snow.css`, and
`/nata/nata.editor.min.css` for a configured toolbar, under
`<html data-base-url>`.

- The editor (`div.nata-quill-editor`, Quill's `.ql-editor` inside) follows
  the textarea: `role="textbox"`, `aria-multiline`, and `aria-describedby`,
  `aria-invalid`, `aria-required` and `disabled` copied from the textarea and
  kept in step (a MutationObserver), so an AJAX error marks the editor too.
- Configured toolbar (`div.nata-editor-toolbar`, before the editor):
  `role="toolbar"`, one tab stop (arrows, Home and End move between the
  controls), buttons with translated `aria-label` and `aria-pressed`
  following the selection, a labelled style select, and a
  `div.nata-editor-status` (`role="status"`) after the editor for the
  messages. `nata.editor.css` has no specificity: a theme restyles it
  without `!important`.
- Link: a `<dialog>` asks the address. `http(s):`, `mailto:`, `tel:`, paths
  and anchors are kept, a bare domain gets `https://`, `javascript:` and
  other schemes are refused. With nothing selected the address is inserted
  as the link text. On a link the button removes it.
- Image (button, or an image dropped or pasted in the editor): checked in
  the browser (type, `maxSize`), sent like an upload (SHA-256, POST to
  `/upload/presigned-form-upload-url` with the field's token, then `PUT` or
  POST to the URL given), then a dialog asks the alternative text (empty for
  a decorative image; cancel inserts nothing). The image is shown from a
  `blob:` URL until the form is saved. The presign endpoint, the token and
  their limits are the upload element's: see
  [Upload, Server side](upload.md#server-side).
- In a group, the editors of a row are destroyed before the row is cloned
  and started again in the new row.

Texts (through `window.__()`, translated by the app's JavaScript
dictionaries): `Text formatting`, `Text style`, `Paragraph`, `Bold`,
`Italic`, `Underline`, `Strikethrough`, `Insert link`, `Bulleted list`,
`Numbered list`, `Quote`, `Code block`, `Insert image`, `Clear formatting`,
`Link address`, `Insert`, `Cancel`, `Image description (alternative text)`,
`Describe the image for those who can not see it. Leave it empty if the
image is only decorative.`, `Uploading the image…`, `Image inserted.`,
`Could not upload the image.`, `This type of image is not allowed.`,
`The image is too big (maximum: %s).`, `Images can not be added to this text.`

## Tips

- **Sanitize** (see [Validation](#validation)). The toolbar is a
  convenience, not a security boundary.
- **Prefer a configured toolbar.** Only the formats you allow survive a
  paste from Word or a web page, headings are limited to your levels, and
  links are checked. With Quill's default toolbar an image dropped or pasted
  goes into the text as a base64 `data:` URL, a large string in your column.
- **Set `image.maxSize`.** As for uploads, the default comes from php.ini,
  and `memory_limit = -1` makes it throw when the field is rendered.
- **Length limits count markup.** For a limit on the visible text, use a
  `validation` callback on `strip_tags()`, or a generous `maxLength`.
- **Uploaded images are moved only on a valid submission**, and nothing
  deletes the images of a text that is removed or edited, nor those left in
  `uploads/tmp/` by a text never saved: expire `uploads/tmp/` (bucket
  lifecycle rule or a scheduled job).
- **Labels**: the label is a `<span>`, so clicking it does not focus the
  editor, and the editor reads its accessible name only from a `<label for>`
  or an `aria-label`: add `'attrs' => ['aria-label' => __('Text')]` if your
  screen-reader users need the name on the editable area.
- The image button always uses `/upload/presigned-form-upload-url`; unlike
  the upload element there is no `data-presign-url` for it.
