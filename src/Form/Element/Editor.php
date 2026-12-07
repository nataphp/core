<?php
/**
 * NataPHP Framework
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

namespace Nata\Form\Element;

use InvalidArgumentException;
use Nata\Core\Configure;
use Nata\FilesystemManager\Exception\FileStorageException;
use Nata\FilesystemManager\FileStorage;
use Nata\FilesystemManager\UploadToken;
use Nata\Log\Log;
use Nata\Routing\Router;
use Nata\Utility\Number as UtilityNumber;

/**
 * Editor element: a textarea with a rich-text editor (Quill).
 *
 * Without a toolbar configuration the editor has Quill's default toolbar.
 * With one, the browser builds an accessible toolbar with only the given
 * buttons, and the editor keeps only their formats:
 *
 * ```
 * 'toolbar' => [
 *     'headings' => [2 => __('Title'), 3 => __('Subtitle')],
 *     'buttons' => ['bold', 'italic', '|', 'link', 'bullet', 'ordered', 'blockquote', 'image'],
 * ]
 * ```
 *
 * The 'image' button uploads with the field's upload token, like the upload
 * element (rules in 'image': store, accept, maxSize, max). An uploaded image
 * goes to uploads/tmp/; on a valid submission it is moved to uploads/ and its
 * src becomes the file's URL (see afterValidation()).
 */
class Editor extends Textarea {

/**
 * The buttons a toolbar may have ('|' is a separator).
 *
 * @var string[]
 */
    public const BUTTONS = ['bold', 'italic', 'underline', 'strike', 'link', 'bullet', 'ordered', 'blockquote', 'code-block', 'image', 'clean', '|'];

/**
 * Image types the 'image' button accepts by default.
 *
 * @var string[]
 */
    public const IMAGE_TYPES = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

/**
 * Toolbar configuration, or null for Quill's default toolbar.
 *
 * @var array|null
 */
    protected $_toolbar;

/**
 * Upload rules of the 'image' button.
 *
 * @var array
 */
    protected $_image = [];

/**
 * Pseudo-constructor.
 *
 * @param array $config Configuration.
 * @return void
 */
    public function initialize($config) {
        parent::initialize($config);
        $config += ['toolbar' => null, 'image' => null];

        if ($config['toolbar'] !== null) {
            $this->toolbar($config['toolbar']);
        }
        if ($config['image'] !== null) {
            $this->image($config['image']);
        }
    }

/**
 * Get/set the toolbar.
 *
 * Keys: 'buttons' (list of self::BUTTONS), 'headings' (level => label,
 * levels 1 to 6), 'paragraph' (label of the normal text), 'label' (the
 * toolbar's accessible name) and 'classes' (extra classes for 'toolbar',
 * 'group', 'button', 'select', 'separator', 'dialog').
 *
 * @param array|false|null $toolbar Toolbar, or false for Quill's default one.
 * @return $this|array|null
 * @throws \InvalidArgumentException For an unknown button or heading level.
 */
    public function toolbar($toolbar = null) {
        if ($toolbar === null) {
            return $this->_toolbar;
        }
        if ($toolbar === false) {
            $this->_toolbar = null;
            return $this;
        }

        $toolbar += ['buttons' => [], 'headings' => [], 'paragraph' => null, 'label' => null, 'classes' => []];
        foreach ($toolbar['buttons'] as $button) {
            if (!in_array($button, static::BUTTONS, true)) {
                throw new InvalidArgumentException(sprintf('Unknown editor button "%s".', $button));
            }
        }
        foreach (array_keys($toolbar['headings']) as $level) {
            if (!is_int($level) || $level < 1 || $level > 6) {
                throw new InvalidArgumentException(sprintf('Invalid heading level "%s".', $level));
            }
        }
        $this->_toolbar = $toolbar;

        return $this;
    }

/**
 * Get/set the upload rules of the 'image' button: 'store', 'accept'
 * (extensions or mime types), 'maxSize' (bytes or "2MB") and 'max'
 * (images per submission).
 *
 * @param array|null $image Rules.
 * @return $this|array
 */
    public function image(?array $image = null) {
        if ($image === null) {
            return $this->_imageRules();
        }
        $this->_image = $image;

        return $this;
    }

/**
 * Whether the toolbar has the 'image' button.
 *
 * @return bool
 */
    public function hasImageButton(): bool {
        return $this->_toolbar !== null && in_array('image', $this->_toolbar['buttons'], true);
    }

/**
 * The image rules with their defaults.
 *
 * @return array
 */
    protected function _imageRules(): array {
        $rules = $this->_image + [
            'store' => null,
            'accept' => static::IMAGE_TYPES,
            'maxSize' => null,
            'max' => 20,
        ];

        $store = (string)$rules['store'];
        $rules['store'] = $store === ''
            ? (string)(Configure::read('Filesystem.storage.defaultStore') ?? 'local')
            : FileStorage::getStoreName($store);
        $rules['accept'] = array_values(array_map(
            fn($type) => strtolower(ltrim(trim((string)$type), '.')),
            is_array($rules['accept']) ? $rules['accept'] : explode(',', (string)$rules['accept'])
        ));
        if ($rules['maxSize'] === null) {
            $rules['maxSize'] = min(
                UtilityNumber::fromReadableSize(ini_get('upload_max_filesize')),
                UtilityNumber::fromReadableSize(ini_get('post_max_size')),
                UtilityNumber::fromReadableSize(ini_get('memory_limit'))
            );
        } elseif (!is_numeric($rules['maxSize'])) {
            $rules['maxSize'] = UtilityNumber::fromReadableSize($rules['maxSize']);
        }
        $rules['maxSize'] = (int)$rules['maxSize'];
        $rules['max'] = max(1, (int)$rules['max']);

        return $rules;
    }

/**
 * The field's upload token for the 'image' button (see Upload::uploadToken()).
 *
 * @return string
 */
    public function uploadToken(): string {
        $rules = $this->_imageRules();
        $form = $this->form();

        return UploadToken::issue([
            'form' => $form ? $form->id() : null,
            'field' => $this->name(),
            'store' => $rules['store'],
            'accept' => $rules['accept'],
            'refuse' => null,
            'maxSize' => $rules['maxSize'],
            'max' => $rules['max'],
        ], Upload::uploadTokenBinding(Router::getRequest(true)));
    }

/**
 * Before render.
 *
 * @param \Nata\Event\Event $event Event instance
 * @return \Nata\Event\Event
 */
    public function beforeRender($event) {
        parent::beforeRender($event);
        $this->template('textarea');
        $this->attributes()
            ->addClass('form-text-editor');

        if ($this->_toolbar === null) {
            return;
        }

        $toolbar = $this->_toolbar;
        $config = [
            'buttons' => array_values($toolbar['buttons']),
            'headings' => (object)$toolbar['headings'],
            'paragraph' => $toolbar['paragraph'],
            'label' => $toolbar['label'],
            'classes' => (object)$toolbar['classes'],
        ];
        $data = ['editor-toolbar' => json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];

        if ($this->hasImageButton() && !$this->disabled()) {
            $rules = $this->_imageRules();
            $data += [
                'upload-token' => $this->uploadToken(),
                'upload-accept' => implode(',', $rules['accept']),
                'upload-max-size' => $rules['maxSize'],
                'upload-store' => $rules['store'],
            ];
        }
        $this->attributes()->addData($data);
    }

/**
 * Validation: also the images uploaded with the 'image' button.
 *
 * @param string|array $data Data to be validated
 * @return bool
 */
    protected function _valid($data) {
        if (!parent::_valid($data)) {
            return false;
        }
        if (!$this->hasImageButton()) {
            return true;
        }

        $rules = $this->_imageRules();
        $count = 0;
        foreach ((array)$data as $html) {
            if (!is_string($html)) {
                continue;
            }
            foreach ($this->_uploadedImages($html) as $image) {
                if (++$count > $rules['max']) {
                    $this->_error = __('Too many images in the text (maximum: %d).', $rules['max']);
                    return false;
                }
                $error = $this->_imageError($image, $rules);
                if ($error !== null) {
                    $this->_error = $error;
                    return false;
                }
            }
        }

        return true;
    }

/**
 * After a valid submission, move the uploaded images from uploads/tmp/ to
 * uploads/ and point their src to the moved file.
 *
 * @param \Nata\Event\Event $event Form event.
 * @param bool $isValid Validation result.
 * @return void
 */
    public function afterValidation($event, $isValid) {
        if (!$isValid || !$this->hasImageButton() || $this->disabled() || $this->readOnly()) {
            return;
        }

        $data = $this->_data->request();
        $moved = is_array($data)
            ? array_map(fn($html) => is_string($html) ? $this->_moveImages($html) : $html, $data)
            : (is_string($data) ? $this->_moveImages($data) : $data);
        if ($moved === $data) {
            return;
        }

        $this->data()->request($moved);
        $this->_value = null;
        if ($this->_dataManager !== null) {
            $this->_dataManager->model()->set($this->name(), $moved);
        }
    }

/**
 * The images of the text uploaded with the 'image' button: <img> tags with
 * data-nata-path.
 *
 * @param string $html Text.
 * @return array[] Each with 'tag', 'attributes', 'path', 'store'.
 */
    protected function _uploadedImages(string $html): array {
        if (stripos($html, 'data-nata-path') === false) {
            return [];
        }
        preg_match_all('/<img\b[^>]*>/i', $html, $matches);

        $images = [];
        foreach ($matches[0] as $tag) {
            $attributes = $this->_tagAttributes($tag);
            if (!isset($attributes['data-nata-path'])) {
                continue;
            }
            $images[] = [
                'tag' => $tag,
                'attributes' => $attributes,
                'path' => $attributes['data-nata-path'],
                'store' => $attributes['data-nata-store'] ?? '',
            ];
        }

        return $images;
    }

/**
 * The attributes of an HTML tag, decoded.
 *
 * @param string $tag Tag.
 * @return array<string, string>
 */
    protected function _tagAttributes(string $tag): array {
        preg_match_all('/([a-zA-Z_:][-a-zA-Z0-9_:.]*)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+))/', $tag, $matches, PREG_SET_ORDER);

        $attributes = [];
        foreach ($matches as $match) {
            $value = $match[2] !== '' ? $match[2] : (($match[3] ?? '') !== '' ? $match[3] : ($match[4] ?? ''));
            $attributes[strtolower($match[1])] = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return $attributes;
    }

/**
 * Why an uploaded image can not be accepted, or null.
 *
 * @param array $image From _uploadedImages().
 * @param array $rules From _imageRules().
 * @return string|null
 */
    protected function _imageError(array $image, array $rules): ?string {
        $path = $image['path'];
        if (!str_starts_with($path, 'uploads/tmp/') || str_contains($path, '..') || str_contains($path, '\\')) {
            return __('Invalid file path.');
        }
        if ($image['store'] === '' || FileStorage::getStoreName($image['store']) !== $rules['store']) {
            return __('Store mismatch for uploaded file.');
        }

        try {
            $file = FileStorage::exists($path, $rules['store'])
                ? FileStorage::get($path, $rules['store'], ['asObject' => true])
                : null;
        } catch (FileStorageException $exception) {
            Log::write('error', 'Editor image check failed: ' . $exception->getMessage());
            return __('The file storage could not be reached. Please try again.');
        }
        if (!$file) {
            return __('Uploaded file is no longer available.');
        }

        $mime = strtolower((string)$file->mime());
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!str_starts_with($mime, 'image/') || !UploadToken::allowsType($rules, $extension, $mime)) {
            return __('This type of file is not allowed.');
        }
        if ((int)$file->size() > $rules['maxSize']) {
            return __('The file is too big.');
        }

        return null;
    }

/**
 * Move the uploaded images of a text and point their src to the moved files.
 *
 * @param string $html Text.
 * @return string
 */
    protected function _moveImages(string $html): string {
        $rules = $this->_imageRules();
        foreach ($this->_uploadedImages($html) as $image) {
            $finalPath = 'uploads/' . substr($image['path'], strlen('uploads/tmp/'));
            $newFile = FileStorage::move($image['path'], $rules['store'], $rules['store'], $finalPath, [
                'existingFileStrategy' => 'overwrite',
            ]);
            if (!$newFile) {
                Log::write('error', 'Editor image could not be moved: ' . $image['path']);
                continue;
            }
            $url = FileStorage::url($finalPath, $rules['store']);
            if (!$url) {
                continue;
            }
            $html = str_replace($image['tag'], $this->_imageTag($image['attributes'], $url), $html);
        }

        return $html;
    }

/**
 * An <img> tag with a new src, without the upload attributes.
 *
 * @param array<string, string> $attributes Attributes of the uploaded image.
 * @param string $src New src.
 * @return string
 */
    protected function _imageTag(array $attributes, string $src): string {
        unset($attributes['data-nata-path'], $attributes['data-nata-store']);
        $attributes = ['src' => $src] + $attributes;
        $attributes['src'] = $src;

        $tag = '<img';
        foreach ($attributes as $name => $value) {
            $tag .= ' ' . $name . '="' . htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '"';
        }

        return $tag . '>';
    }

}
