# Upload (`'element' => 'upload'`)

Class `Nata\Form\Element\Upload`, extends `Nata\Form\Element`. A drop zone
for one file or a list of files (Dropzone, driven by `nata.form.js`). The
files never travel with the form: the browser sends each file straight to the
file storage (an S3/R2 bucket or the app's local store) with a presigned URL,
and the form posts only a description of each stored file (path, store, name,
MIME type, size…) in hidden inputs. On a valid submission the element checks
every stored file again, moves it from `uploads/tmp/` to `uploads/`, and the
model gets an array per file: one array for a single upload, a list of arrays
for a multiple one.

Common options (label, description, `required`, `attrs`, `disabled`…) are in
[Elements](../elements.md#common-options).

## Example

```php
namespace App\Form\Users;

use Nata\Form\Form;

class Profile extends Form {

    public function initialize() {
        // One picture, square, at least 400 px wide
        $this->add([
            'element' => 'upload',
            'name' => 'picture',
            'label' => __('Picture'),
            'accept' => 'jpg,jpeg,png,webp',
            'maxSize' => '2MB',
            'aspectRatio' => '1:1',
            'minWidth' => 400,
        ]);

        // Up to 10 documents with a cover and an editable caption
        $this->add([
            'element' => 'upload',
            'name' => 'attachments',
            'label' => __('Attachments'),
            'accept' => 'pdf,jpg,png',
            'max' => 10,
            'maxSize' => '20MB',
            'store' => 'documents',      // a store of Filesystem.storage.stores
            'featured' => 1,
            'editMetadata' => [
                ['key' => 'caption', 'label' => __('Caption'), 'type' => 'textarea'],
            ],
        ]);
    }

}
```

`add()` returns the element, so a method that has no configuration key can be
chained (see [Options](#options)).

```smarty
{Form->open form='Users/Profile'}
    {Form->field name='picture'}
    {Form->field name='attachments' description=__('PDF or images, 20 MB each.')}
    {Form->buttons}
{Form->close}
```

## Options

The element's own options. Sizes take bytes (`2097152`) or a readable size
(`'2MB'`, `'500KB'`, `'1G'`).

| Option | Type | Default | Effect |
|---|---|---|---|
| `accept` | string\|array | `['jpeg', 'jpg', 'png', 'gif', 'svg']` | Allowed types: extensions (`'pdf'`, `'.pdf'`), MIME types (`'application/pdf'`), wildcards (`'image/*'`) or a top-level type (`'image'`); a comma-separated string or an array. `'*'` (or `'*/*'`) allows every type except `refuse`. Sent to the browser as `data-accepted-files` (Dropzone's file picker filter), put in the upload token, and checked against the stored file on submit. |
| `refuse` | string\|array | `['php', 'x-php', 'js', 'exe', 'x-dosexec', 'x-msdownload']` | Refused types, same syntax. **Only used when `accept` is `'*'`**: with an `accept` list, anything not in it is refused already. |
| `store` | string | `Filesystem.storage.defaultStore` | The FileStorage store the files go to (`'local'`, `'s3'`, any store of `Filesystem.storage.stores`). Comes from the token on the server, never from the request. |
| `max` | int | `1` | Maximum number of files. Above 1 the upload is multiple (unless `multiple` says otherwise). |
| `min` | int | `null` | Minimum number of files, checked only when at least one file is posted: add `required` to refuse an empty field. |
| `multiple` | bool | `max > 1` | Whether the value is a list. `'multiple' => true` alone does **not** raise `max` (still 1): set `max`. `false` forces `max` to 1. |
| `maxSize` | int\|string | the smallest of `upload_max_filesize`, `post_max_size` and `memory_limit` | Maximum size of each file. Checked by the browser, by the presign endpoint (declared size), by the local store's PUT, and on submit (stored size). Set it explicitly: the files do not go through PHP, so the php.ini limits are only a fallback (and `memory_limit = -1` makes the default throw, see [Tips](#tips)). |
| `dimensions` | string | `null` | Exact image size, `'WIDTHxHEIGHT'` (`'1200x630'`), or `'WIDTH'` / `'WIDTHx'` for the width only. |
| `minWidth`, `maxWidth`, `minHeight`, `maxHeight` | int | `null` | Image size limits, in pixels. |
| `aspectRatio` | string | `null` | Exact reduced ratio, `'W:H'` (`'16:9'`, `'1:1'`); 1920×1080 matches `'16:9'`, 1366×768 does not (its reduced ratio is `683:384`). |
| `portrait` | bool | `null` | Image taller than wide (a square is refused). |
| `landscape` | bool | `null` | Image wider than tall (a square is refused). |
| `featured` | bool\|int | `false` | Adds a "Cover" button to each file: `true` or `1` for one cover, an int `N` for up to N featured files. The first file becomes the cover when none is. Posted as `featured` (1/0) per file. Ignored when `max` is 1. |
| `draggable` | bool | `true` | Reorder the files by drag and drop (posted as `position`). Only with `max` > 1. `'draggable' => false` in the configuration is **ignored** (see [Tips](#tips) for the work-around). |
| `editMetadata` | array\|false | `[]` | Per-file fields the user edits in a dialog after the upload: a list of `['key' => …, 'label' => …, 'type' => 'text'\|'textarea'\|<input type>]`. The key must be one of the posted keys (`caption`, `description`, `name`): the dialog writes into that hidden input. |
| `dztheme` | string | `'default'` | Look of the drop zone: `'default'` (drop area with the limits as text), `'small'` (a "Pick files" button after the zone), `'avatar'` (updates an `<img>` given by `data-preview-target`; see [Client side](#client-side)). Any other name gets the default behaviour and the class `dztheme-<name>`. |
| `afterMove` | Closure | `null` | Called after each file is moved to `uploads/`: `function (Upload $element, File $file, array $data)`. Return an array with a `path` to replace the file's data, anything else to keep it. |
| `importToRepositoryOnSubmittion` | bool | `true` | `false` leaves the files in `uploads/tmp/` after a valid submission (the model gets the tmp paths): move them yourself. |
| `files` | array | the value | The files shown in the drop zone, instead of the value. |

Options that are read but have **no effect** in this version: `chunking`,
`chunkSize`, `chunkParallelUploads` and `parallelUploads` (written as `data-*`
attributes; the script uploads each file in one PUT, without chunks),
`resize` (stored, never used: images are not resized), `importOnSubmittion`
(stored, never used). The image cropper (`cropper()`, and the
`data-cropper-*` attributes always written) has no client code; `cropper` is
not a configuration key either.

Methods without a configuration key (call them on the element `add()`
returns): `cropper()`, `parallelUploads()`, `editMetadata()`, `draggable()`,
`importToRepositoryOnSubmittion()`. Read-only helpers: `files()`,
`readableMaxFileSize()` (`"2 MB"`), `uploadToken()`, `jsonEncodedFiles()`.

## Validation

The browser filters by type, size and number of files before sending. The
server checks again, in this order, when the form is submitted:

1. Empty field (no file, all removed): `required` decides, as for any element
   (`"This field is required!"`). `min` is not checked on an empty field.
2. A posted array must be the uploader's: one file or a list, each with a
   `path` and a `store` and no PHP upload array (`tmp_name`). Otherwise
   `"Invalid upload data. Use the upload control to select a file."` (A
   posted string is not checked at all and reaches the model as is: if the
   column could take one, refuse it in a `validation` callback.)
3. Number of files: `min` (`"You need to upload at least %d files"`), `max`
   (`"Maximum number of files of "%d""`).
4. Each file, the first failure is the field's error:
   - the path is relative, has no `..` nor a null byte, and is either a new
     upload (`uploads/tmp/…`) or a file the record already has (the model's
     value before the request). Any other path, even with an `id`:
     `"Invalid file path."` A user can not attach another record's file, nor
     a file of the server;
   - the posted store is the field's: `"Store mismatch for uploaded file."`;
   - the file exists in the store: `"Uploaded file is no longer available."`
     (`"The file storage could not be reached. Please try again."` when the
     store fails, logged);
   - MIME type and extension found, size within `maxSize` (the message is
     PHP's `UPLOAD_ERR_FORM_SIZE` text), type allowed by `accept`/`refuse`,
     checked on the stored file's MIME type, not on the name the browser
     gave: `"File "photo.heic" is not allowed. Allowed files are: jpg, png"`;
   - for raster images, `minWidth`… `maxHeight` (`"Image is too small."`,
     `"Image is too big."`), `dimensions` (`"Image with invalid size."`),
     `aspectRatio` (`"Wrong image aspect ratio."`), `portrait`/`landscape`
     (`"Wrong image orientation."`).

The image rules are **only** checked here: the browser shows them as text in
the drop zone but uploads any image (the presign endpoint does not know the
dimensions). A wrong image is refused at submit time, next to the field.

A `validation` callback, `parse` and the length rules of the base element run
as for any element; `parse` gets the posted array.

## Value

What is posted, for a field `picture` of a form `Users` (hidden inputs the
script adds per file; the empty `remove-me` input is always there so an empty
field is posted too):

```
Users[picture]                  (empty: the field when no file is left)
Users[picture][path]            uploads/tmp/image/3f2a1/3f2a1…c9.png
Users[picture][store]           local
Users[picture][hash]            3f2a1…c9            (SHA-256 of the file)
Users[picture][name]            me.png              (also basename)
Users[picture][mime] [size] [width] [height]
Users[picture][id] [featured] [position] [caption] [description]
```

With `max` > 1 each file is under its hash, `Users[attachments][<sha256>][path]`…

The model gets, after a valid submission:

```php
// max = 1: $form->data('picture')
$picture = [
    'path' => 'uploads/image/3f2a1/3f2a1…c9.png',  // moved out of uploads/tmp/
    'store' => 'local',
    'name' => 'me.png',
    'basename' => 'me.png',
    'hash' => '3f2a1…c9',
    'mime' => 'image/png',      // the stored file's, not the browser's
    'size' => 48213,            // the stored file's
    'width' => 400,             // raster images and videos, read from the file
    'height' => 400,
    'id' => '', 'featured' => '0', 'position' => '0', 'caption' => '', 'description' => '',
];

// max > 1: a list (keys 0, 1, …) of such arrays, in the posted order
$attachments = [$picture /* , … */];
```

`path`, `store`, `mime`, `size`, `width` and `height` are set by the server;
the other keys are as posted (the browser can change them): never trust `id`,
`hash` or `name` to find another record. The `afterMove` callback can add or
replace keys (a thumbnail path, the id of a `files` row you created).

On an edit form the model's value fills the drop zone: an array with a
`path` (or an Entity), or a list of them. Each gets `_preview`, the full URL
of the file for jpeg/jpg/png/gif/webp images (`FileStorage::url()`), the path
for other files (they get an icon with their extension). A file of the
record is posted back with its own path and store and accepted as is (not
moved), in the store it was saved in (the `store` of its row in the value),
even when that is not the element's store: files the application moved to
another store after the upload keep working. A row without `store` is in the
element's store. A new upload (`uploads/tmp/…`) must be in the element's store.
For one file, the array must have a `hash` key to be shown (see
[Tips](#tips)). `_joinData` (`featured`, `position`, `caption`,
`description`) of a belongsToMany is read, and the files are sorted by
`_joinData.position`.

Removing a file in the drop zone removes its hidden inputs: the file is no
longer in the value. The element never deletes anything from the store, a
replaced or removed file stays there (see [Tips](#tips)).

`(string)$element` is meant to give `"%d files"`; see the inconsistencies in
[Tips](#tips) before relying on it.

## Rendering

Widget `upload` (`Nata\Form\Widget\Upload`): a hidden input that keeps the
field in the post, and a `<div>` the script turns into the drop zone. The
`<div>` is not a form control, so the label is a `<span id="…-label">` named
by `aria-labelledby`. Theme class key: `upload` (empty in `nata` and
`daisyui`). `{Form->field name='picture'}`, theme `nata`, token shortened:

```html
<div class="form-group f-picture w-full mb-5">
  <div class="nata-field-head mb-1.5"><span id="f-picture-label" class="…">Picture</span></div>
  <input name="f[picture]" type="hidden" class="remove-me">
  <div id="f-picture" class="form-file-uploader dropzone-previews"
       aria-labelledby="f-picture-label" aria-describedby="f-picture-error"
       data-param-name="f[picture]" data-accepted-files=".jpg,.jpeg,.png,.webp"
       data-refused-files=".php,.x-php,.js,.exe,.x-dosexec,.x-msdownload"
       data-max-files="1" data-max-filesize="2097152" data-store="local"
       data-upload-token="01a257d5-e881-7dd8-….eyJmb3JtIjoi….991t-yU0…"
       data-auto-process-queue="true" data-upload-multiple="false" data-multiple="false"
       data-chunk-size="2097152" data-chunk-parallel-uploads="1" data-parallel-uploads="5"
       data-auto-discover="false" data-disabled="false" data-min-width="400"
       data-aspect-ratio="1:1" data-featured="false" data-draggable="false"
       data-files="[]" data-dztheme="default"
       data-cropper-required="1" data-cropper-quality="1" data-cropper-aspect-ratio="1:1" …></div>
  <div id="f-picture-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
</div>
```

With a saved file, `data-files` carries it (JSON, HTML-escaped):
`data-files="{&quot;id&quot;:7,&quot;path&quot;:&quot;uploads\/old.png&quot;,…,&quot;_preview&quot;:&quot;https:\/\/cdn.example.com\/uploads\/old.png&quot;}"`.
A disabled field (`'disabled' => true`, or a disabled form) has
`data-disabled="true"` and no `data-upload-token`.

Render options work as on any field: `class` adds to the `<div>`, `attrs`
sets any `data-*` the script reads, and wins over the element's:

```smarty
{Form->field name='picture' attrs=['data-dztheme' => 'avatar', 'data-preview-target' => '#avatar-img', 'data-clickable' => '#avatar-btn']}
```

`{Form->control name='picture'}` gives the hidden input and the `<div>`.

## Client side

### Scripts and assets

`nata.form.js` starts every `.form-file-uploader` of the page on load
(`nata.form.components.upload.init()`), and again for new group rows. A page
without the form bundle can use the standalone bundle
`nata.upload.global.min.js`, which exposes `window.Upload`:

```html
<script src="/nata/nata.upload.global.min.js"></script>
<script>
    Upload.init('#f-picture', { maxFilesize: 5 * 1024 * 1024 }).then(([upload]) => { /* ready */ });
</script>
```

The script loads Dropzone (`/nata/vendor/dropzone/dropzone.min.js` and its
CSS) and `/nata/nata.upload.min.css` itself, under `<html data-base-url>`.
Nothing to add to the layout.

### The upload, file by file

1. A file is dropped or picked. Dropzone checks the type (`data-accepted-files`),
   the size (`data-max-filesize`) and the free slots (`data-max-files`).
2. The script computes the file's SHA-256 (it reads the whole file in memory)
   and POSTs JSON to `/upload/presigned-form-upload-url` (or `data-presign-url`):
   `name, type, mime, size, width, height, extension, store, sha256, formName,
   field, token`, with the `X-CSRF-Token` header.
3. The answer `{url, path, store}` gives a presigned URL; the file is sent
   with a raw `PUT` (`Content-Type` = the file's type) to the bucket or to the
   app's local store. An answer with `fields` is sent as a multipart `POST`
   (presigned POST policy) instead.
4. On success the hidden inputs of the file are added to the preview, its
   buttons (Remove, Cover, Edit) are enabled, and the order is kept for
   dragging.

While a file uploads, **every** `[type="submit"]` of the document is disabled
(class `nata-upload-processing`), so the form can not be sent with a
half-uploaded file. A failed file shows a dialog (`nata.dialog.alert`, or the
console without `nata.min.js`) with the endpoint's message.

### `data-*` attributes

What `_readConfig()` reads from the `<div>` (written by the element, or set
with `attrs`):

| Attribute | Default | Use |
|---|---|---|
| `data-param-name` | `file` | Base name of the hidden inputs (the field's HTML name). |
| `data-param-prepend-name` | | Prefix: inputs are named `<prepend>[<param-name>]…`. |
| `data-accepted-files` | | Dropzone's type filter and the file picker's `accept`. |
| `data-max-files` | `1` | Slots. |
| `data-max-filesize` | `10` | Bytes (the element always writes it). |
| `data-multiple` | | Inputs under `[<sha256>]` when true. |
| `data-store` | | Store sent to the endpoint (the token's wins). |
| `data-upload-token` | | The field's token (read raw). |
| `data-presign-url` | `/upload/presigned-form-upload-url` | Another presign endpoint (through `nata.router.url()`). |
| `data-form-name` | | Sent to the endpoint as `formName`. |
| `data-files` | | Files already there (JSON list). |
| `data-featured`, `data-draggable`, `data-edit-metadata` | | As the options. |
| `data-dimensions`, `data-aspect-ratio`, `data-min-width`, `data-max-width`, `data-min-height`, `data-max-height`, `data-portrait`, `data-landscape` | | Shown as text in the drop zone (default theme); not enforced by the browser. |
| `data-dztheme` | `default` | `default`, `small`, `avatar`. |
| `data-preview-target` | | `avatar` theme: selector of the `<img>` to update. Its closest `.relative` parent gets a remove button. |
| `data-clickable` | | Selector of an element that opens the file picker (the `small` theme sets it to its button). |
| `data-disabled` | | No picking, no buttons, no information text. |

Written by the element but not read by the script: `data-refused-files`,
`data-auto-process-queue`, `data-upload-multiple`, `data-chunking`,
`data-chunk-size`, `data-chunk-parallel-uploads`, `data-parallel-uploads`,
`data-auto-discover`, `data-cropper-*`.

### JavaScript API

The class is `window.Upload` with the standalone bundle (`Upload.js` as an
ES module in a build of your own):

```js
const [upload] = await Upload.init('#f-picture', {
    maxFiles: 3,                        // any key of the table above, camelCase (CONFIG_KEYS)
    dropzone: { thumbnailWidth: 240 },  // passed as is to new Dropzone()
    cssHref: false,                     // do not inject nata.upload.min.css (or another URL)
});
Upload.getInstance('#f-picture');       // the instance of an element, or null
upload.ready;                           // Promise resolved with the instance
upload.destroy();                       // back to the bare <div>; new Upload(el).init() mounts it again
upload.el._dropzone;                    // the Dropzone instance
```

`nata.form.components.upload.init(container)` and `.destroy(container)` do the
same for every uploader inside a container selector. One instance per element:
`new Upload(el)` on a mounted element returns the existing instance.

### Events

Dispatched on the `<div>`, bubbling (`event.detail`):

| Event | Detail | When |
|---|---|---|
| `nata:upload:before:init` | `{}` | Before mounting. |
| `nata:upload:after:init` | `{}` or `{reused: true}` | Mounted (or already mounted). |
| `nata:upload:before:upload` | `{file}` | A file was added (also each existing file shown on load). |
| `nata:upload:success` | `{file, repository}` | Stored; `repository` is the data of the hidden inputs. |
| `nata:upload:error` | `{file, error}` | Refused or failed; `error` is `[title, message]`. |
| `nata:upload:after:upload` | `{file}` | Finished, with or without success. |
| `nata:upload:state:change` | `{from, to, reason[, file]}` | `idle→ready`, `ready→uploading`, `uploading→ready`, `active→destroyed`. |
| `nata:form:upload:change` | `{type}` | Legacy: `added`, `removed`, `sending`, `complete`, `success`, `error`, `sorted`… Not fired while the existing files are shown. The form's change detection listens to it. |

```js
document.addEventListener('nata:upload:success', (event) => {
    const { file, repository } = event.detail;
    console.log(file.name, 'stored at', repository.path);
});
```

In a repeatable group, a new row's uploader is emptied (`data-files="[]"`)
and gets the row's id and name (`nata:form:group:after:clear`).

### Texts and translation

The uploader's texts go through `window.__()` / `window.__n()` of
`nata.min.js`, so they are translated by the app's JavaScript dictionaries
(`public/i18n/<lang>.js`, written by the `generate_i18n_js` command from the
app's catalogues). Without `nata.min.js` the English texts are shown, with
their placeholders filled. The msgids to translate:

```
Upload files!                     Maximum: <strong>%s</strong>
Limit of <strong>%d</strong>      Pick a file / Pick files
Remove   Cover   Edit   Edit Details   Cancel   Done   File %s
Image must have the exact size of <strong>%spx</strong>
Image must have aspect ratio <strong>%s</strong>
Image with minimum height of <strong>%dpx</strong>      (and maximum, width)
File is too big. Max filesize: %s.        You can't upload files of this type.
You can not upload any more files.        Upload disabled
File %s not uploaded       Upload failed.       Could not get upload URL.
Error calculating file hash or requesting URL.
```

The server's messages (`__()` in PHP, presign endpoint and validation) are
in the app's PHP catalogue as usual.

## Server side

### Storage

The store is a FileStorage store:

```php
// config/bootstrap.inc.php
Configure::write('Filesystem.storage', [
    'defaultStore' => 's3',
    'stores' => [
        'local' => ['adapter' => 'Local', 'root' => WWW_ROOT, 'endpoint' => 'https://www.example.com'],
        's3' => [
            'adapter' => 'AwsS3',
            'bucket' => 'example-media',
            'region' => 'eu-west-1',
            'publicKey' => env('S3_KEY'),
            'secretKey' => env('S3_SECRET'),
            'acl' => 'private',
        ],
    ],
]);
```

The adapters of the core are `Local`, `AwsS3`, `CloudflareR2`,
`DigitalOceanSpaces` and `Hetzner`.

Paths: a new file goes to
`uploads/tmp/<mime top level>/<first 5 of sha256>/<sha256>.<ext>`
(`uploads/tmp/image/3f2a1/3f2a1…c9.png`) and, on a valid submission, to the
same path without `tmp/`. The name comes from the content: the same file
uploaded twice is one object (the move overwrites).

- **S3, R2, Spaces, Hetzner**: the presigned URL is a `PutObject` with the
  `Content-Type` signed. The bucket's CORS must allow `PUT` from the app's
  origin with the `Content-Type` header. The bucket does not enforce the
  size nor the type: the element checks the stored object on submit.
- **Local**: the presigned URL points at the app,
  `/upload/presigned-put?store=…&key=…&mime=…&expires=…&maxSize=…&signature=…`
  (`uploadUrl` of the store's configuration), signed with `Security.salt`.
  `Nata\Controller\Upload::presignedPut()` takes the raw body: no session nor
  CSRF token needed (the `CsrfProtection` middleware skips it), the signature
  is the authorization; too big (declared or real) is `413`.
- Videos: on submit an MP4/QuickTime file gets its `moov` atom moved to the
  front (faststart, when `ffmpeg` is available) so it streams, and its width
  and height are read.

### The presign endpoint

`POST /upload/presigned-form-upload-url`, `Nata\Controller\Upload::presignedFormUploadUrl()`
(an app's `App\Controller\Upload` extending it replaces it). It answers JSON.

1. CSRF is checked (by the `CsrfProtection` middleware, or by the action
   when the middleware is not there): the request needs the `X-CSRF-Token`
   header.
2. With a `token` (every form rendered by NataPHP 2.1 or later), the field's
   upload token decides. It is verified (signature, browser, age), then the
   request must fit its rules:

   | Answer | When |
   |---|---|
   | `403 {"error": "Invalid upload token."}` | forged, changed, or from another browser |
   | `403 {"error": "The upload token expired. Reload the page."}` | older than `Filesystem.uploadToken.expires` |
   | `400 Invalid file data.` | no valid sha256, extension (1-16 `[a-z0-9]`), MIME type or size |
   | `422 The file is too big.` | declared size above the field's `maxSize` |
   | `422 This type of file is not allowed.` | extension/MIME not allowed by `accept`/`refuse` |
   | `429 Too many files for this field. Reload the page.` | more than `max` × `presignsPerFile` URLs for this token |
   | `503 The file storage could not be reached. Please try again.` | the store failed (logged) |
   | `200 {"success": true, "url": …, "path": …, "store": …}` | |

   The store comes from the token, never from the request. No login is
   required: whoever may see the form may upload to it, within its rules.
   The form (its controller's authorization) decides who sees it.
3. Without a token (a page rendered before 2.1, custom JavaScript;
   deprecated): `Filesystem.presign.authorize` (a callable that gets the
   controller and returns a bool) or the app's `Auth` component
   (`isAuthorized()`) decides; refused, it answers `{"error": "Unauthorized"}`
   with status 200. In this mode the store is taken from the request.

### The upload token

`Nata\FilesystemManager\UploadToken`, written in `data-upload-token` when the
field is rendered (not for a disabled field):

```
<UUIDv7>.<rules: base64url JSON>.<HMAC-SHA256, base64url>
rules: {"form":"Users","field":"picture","store":"local","accept":["jpg","png"],
        "refuse":[…],"maxSize":2097152,"max":1}
```

Nothing is stored on the server. The UUIDv7 carries the issue time; the HMAC
(keyed with `Security.salt`) covers the id, the rules and the browser's CSRF
token, so a token can not be changed nor used from another browser. A cache
(`__nata_upload_tokens__`, APCu then files) counts the URLs given per token.

| Configuration | Default | |
|---|---|---|
| `Filesystem.uploadToken.expires` | `7200` | Seconds a token lasts. It must cover the time to fill in the form. |
| `Filesystem.uploadToken.presignsPerFile` | `3` | URLs per allowed file (replace a file, retry). |
| `Filesystem.presign.expires` | `'+10 minutes'` | Life of each presigned URL. |
| `Filesystem.presign.authorize` | | Tokenless requests only (deprecated). |

### The form, with and without AJAX

The files are stored before the form is sent, so the form itself carries no
file: no `allowFiles`, no `multipart/form-data`.

- **AJAX** (the default of `nata.form.js`): the hidden inputs are sent with
  the other fields (JSON). On errors the drop zone keeps its files; the
  field's error goes in `#<id>-error`. The element's JSON in the answer has
  `files` (its current files).
- **Native POST** (`data-nata-no-ajax`, a `formtarget`, or a form without
  AJAX): the same hidden inputs are posted. When the page comes back with
  errors, the files posted are shown again from `uploads/tmp/` (for a single
  file; see [Tips](#tips) for multiple ones).
- **Without JavaScript** there is no drop zone: the field can not be filled.

In the controller nothing is special:

```php
public function edit($id) {
    $user = $this->Users->get($id);
    $form = $this->Form->get('Users/Profile', ['data' => $user]);
    if ($form->submitted() && $form->isValid()) {
        // The files are already in uploads/, with the data the server read
        $picture = $form->data('picture');  // ['path' => 'uploads/image/…', 'store' => 'local', …]
        // … save $form->data() as usual
    }
    $this->set(compact('form'));
}
```

## Tips

- **Set `maxSize` explicitly.** The default is the smallest php.ini limit,
  which has nothing to do with a direct-to-bucket upload, and with
  `memory_limit = -1` computing it throws `NataException: No unit type.`
  when the field is rendered.
- **Drop `svg` unless you need it.** It is in the default `accept` list, and
  an SVG served from your own domain can run script. For photos:
  `'accept' => 'jpg,jpeg,png,webp'`.
- **`multiple` alone is not enough**: `'multiple' => true` keeps `max` at 1.
  Write `'max' => 20`.
- **Make it required with a minimum**: `'min' => 2` lets an empty field
  through; add `'required' => true`.
- **Show the required cue only for new records**: `'showRequired' => true`
  on the element and a `validation` callback, or the render option
  `show_required=true`, as for any element.
- **Turning drag-and-drop off**: `'draggable' => false` is ignored by the
  configuration (it is read with a truthy check). Use the method,
  `$this->add([...])->draggable(false);`, or `'attrs' => ['data-draggable' => false]`.
- **Saved single file not shown on edit**: the drop zone shows one file only
  when its array has a `hash` key (otherwise it is encoded as a JSON object
  and the script ignores it). Keep the `hash` the form posts in your table,
  or give the element a list before rendering:
  `$form->elements()->get('picture')->files([$user->picture]);`
- **Multiple upload after a native POST with errors**: the posted files are
  keyed by hash and come back as a JSON object, which the script ignores, so
  the user has to pick them again. AJAX forms are not affected.
- **Clean up.** The element never deletes: a file removed or replaced in the
  drop zone stays in `uploads/`, and a file uploaded to a form that was never
  sent stays in `uploads/tmp/`. Delete the old file in your model when the
  path changes, and expire `uploads/tmp/` (an S3/R2 lifecycle rule on the
  prefix, or a scheduled job for the local store).
- **Post-process files** in `afterMove`: it runs once per new file, after the
  move, on valid submissions only.

  ```php
  $this->add([
      'element' => 'upload',
      'name' => 'attachments',
      'max' => 10,
      'afterMove' => function (\Nata\Form\Element\Upload $element, \Nata\FilesystemManager\File $file, array $data) {
          $data['original_name'] = $data['name'];
          $data['name'] = \Nata\Utility\Inflector::slug(pathinfo($data['name'], PATHINFO_FILENAME), '-');
          return $data; // must keep 'path'
      },
  ]);
  ```

- **Your own presign endpoint**: `'attrs' => ['data-presign-url' => '/media/presign']`.
  Answer `{url, path, store}` like the core's, and keep the `uploads/tmp/`
  prefix (the element accepts new files only there).
- **Image rules are server-side only**: tell the user in `description`
  ("Square, at least 400 px") so they do not find out at submit time.
- **`(string)$element`** throws a `TypeError` when the field has no value,
  and with a value it gives `"%d files"` with the placeholder unfilled (and
  for one file it counts the keys of its array): do not print the element
  itself.
- Orientation: the server refuses a square image for `portrait` and for
  `landscape`; the drop zone text does not say so.
