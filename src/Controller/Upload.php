<?php
/**
 * NataPHP Framework
 * Copyright (c) Cake Software Foundation, Inc. (http://cakefoundation.org)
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

namespace Nata\Controller;

use Nata\Cache\Cache;
use Nata\Controller\Controller;
use Nata\Core\Configure;
use Nata\FilesystemManager\Exception\FileStorageException;
use Nata\FilesystemManager\Exception\UploadTokenException;
use Nata\Form\Element\Upload as UploadElement;
use Nata\Http\Middleware\CsrfProtection;
use Nata\FilesystemManager\FileStorage;
use Nata\FilesystemManager\FileStorage\Adapter\Local;
use Nata\FilesystemManager\FileStorage\RelativePathBuilder;
use Nata\FilesystemManager\UploadToken;
use Nata\Log\Log;

/**
 * File storage's handling Controller.
 *
 * Allow to edit/manipulate images, like resizing, croppping, etc using
 * image editor
 */
class Upload extends Controller {

/**
 * File output.
 *
 * @return \Nata\Http\Response
 */
    public function presignedFormUploadUrl() {
        // Checked by the CsrfProtection middleware; without it, here. Loading the
        // old Csrf component here never checked anything: its startup had passed.
        if (empty($this->request->params[CsrfProtection::STATUS_PARAM])) {
            (new CsrfProtection())->protect($this->request, $this->response);
        }

        // The upload field's token (forms rendered by NataPHP 2.1 or later): the
        // form decided who may upload, and its rules come with the token
        $token = $this->request->data('token');
        if (is_string($token) && $token !== '') {
            return $this->_presignWithToken($token);
        }

        // Without a token (a page rendered before 2.1, custom JavaScript): the app
        // decides, as in 2.0. Deprecated: it will be removed.
        if (!$this->_isAuthorized()) {
            return $this->response->json([
                'error' => 'Unauthorized',
            ]);
        }

        $path = RelativePathBuilder::build(
            [
                'mime' => $this->request->data('mime'),
                'name' => $this->request->data('sha256'),
                'extension' => $this->request->data('extension'),
                'sha256' => $this->request->data('sha256'),
                'sha256_5' => substr((string)$this->request->data('sha256'), 0, 5),
            ],
            'uploads/tmp/{mime_top_level}/{sha256_5}/{name}{extension}',
            [
                'checkMissing' => true,
                'before' => '{',
                'after' => '}'
            ]
        );

        if (!$path) {
            return $this->response->json([
                'error' => 'Invalid path',
            ]);
        }

        $store = $this->request->data('store') ?? Configure::read('Filesystem.storage.defaultStore') ?? 'local';
        $url = FileStorage::presignedFormUploadUrl($path, $store, $this->request->data('mime'));

        $fields = [
            'key' => $path,
            'acl' => 'public-read',
            'policy' => 'policy',
            'signature' => 'signature',
            'x-amz-algorithm' => 'AWS4-HMAC-SHA256',
        ];

        return $this->response->json([
            'success' => true,
            'url' => $url,
            'path' => $path,
            'store' => $store,
        ]);
    }

/**
 * Presigned URL for one file of an upload field, within the rules of the
 * field's token: the store comes from the token (not from the request), and
 * the declared type and size must fit the field. The store does not enforce
 * them (see AwsS3::presignedFormUploadUrl()): the Upload element checks the
 * stored file again when the form is submitted.
 *
 * @param string $token The field's upload token.
 * @return \Nata\Http\Response
 */
    protected function _presignWithToken(string $token) {
        try {
            $verified = UploadToken::verify($token, UploadElement::uploadTokenBinding($this->request));
        } catch (UploadTokenException $exception) {
            return $this->_refuse($exception->getMessage(), 403);
        }
        $rules = $verified['rules'];

        $mime = strtolower(trim((string)$this->request->data('mime')));
        if ($mime === '') {
            // What the browser sends as Content-Type for a file without a type
            $mime = 'application/octet-stream';
        }
        $extension = strtolower(ltrim(trim((string)$this->request->data('extension')), '.'));
        $sha256 = strtolower(trim((string)$this->request->data('sha256')));
        $size = $this->request->data('size');
        if (!preg_match('/^[a-f0-9]{64}$/', $sha256)
            || !preg_match('/^[a-z0-9]{1,16}$/', $extension)
            || !preg_match('#^[a-z0-9][a-z0-9.+-]*/[a-z0-9][a-z0-9.+-]*$#', $mime)
            || !is_numeric($size) || (int)$size < 0
        ) {
            return $this->_refuse(__('Invalid file data.'), 400);
        }
        if ((int)$size > (int)($rules['maxSize'] ?? 0)) {
            return $this->_refuse(__('The file is too big.'), 422);
        }
        if (!UploadToken::allowsType($rules, $extension, $mime)) {
            return $this->_refuse(__('This type of file is not allowed.'), 422);
        }

        // A few URLs per file the field allows (replacing a file, retrying a
        // failed upload); beyond that the token is spent
        $cacheConfig = $this->_tokenCacheConfig();
        $counterKey = 'presigns_' . str_replace('-', '', $verified['id']);
        $perFile = (int)(Configure::read('Filesystem.uploadToken.presignsPerFile') ?? UploadToken::DEFAULT_PRESIGNS_PER_FILE);
        $limit = max(1, (int)($rules['max'] ?? 1)) * max(1, $perFile);
        $used = (int)Cache::read($counterKey, $cacheConfig);
        if ($used >= $limit) {
            return $this->_refuse(__('Too many files for this field. Reload the page.'), 429);
        }
        Cache::write($counterKey, $used + 1, $cacheConfig);

        $path = RelativePathBuilder::build(
            [
                'mime' => $mime,
                'name' => $sha256,
                'extension' => '.' . $extension,
                'sha256' => $sha256,
                'sha256_5' => substr($sha256, 0, 5),
            ],
            'uploads/tmp/{mime_top_level}/{sha256_5}/{name}{extension}',
            ['checkMissing' => true, 'before' => '{', 'after' => '}']
        );
        $store = (string)($rules['store'] ?? '');
        if (!$path || $store === '') {
            return $this->_refuse(__('Invalid file data.'), 400);
        }

        try {
            $url = FileStorage::presignedFormUploadUrl($path, $store, $mime, [
                'expires' => Configure::read('Filesystem.presign.expires') ?? '+10 minutes',
                // Only the Local store enforces it (in presignedPut()); S3 and R2 ignore it
                'maxSize' => (int)($rules['maxSize'] ?? 0),
            ]);
        } catch (FileStorageException $exception) {
            Log::write('error', 'Presigned upload URL failed: ' . $exception->getMessage());
            return $this->_refuse(__('The file storage could not be reached. Please try again.'), 503);
        }

        return $this->response->json([
            'success' => true,
            'url' => $url,
            'path' => $path,
            'store' => $store,
        ]);
    }

/**
 * The PUT of a presigned upload to a Local store (Local::presignedFormUploadUrl()):
 * the browser sends the raw file, as it does to S3 or R2. The signed query
 * (store, key, mime, expiry, maximum size) is the authorization, so it needs
 * no session nor CSRF token (CsrfProtection skips it). The Upload element
 * checks the stored file again when the form is submitted, as with S3.
 *
 * @return \Nata\Http\Response
 */
    public function presignedPut() {
        if (!$this->request->is('put')) {
            $this->response->header('Allow', 'PUT');
            return $this->_refuse(__('Method not allowed.'), 405);
        }

        try {
            $params = Local::verifyUploadParams((array)$this->request->query());
            $adapter = FileStorage::store($params['store']);
        } catch (FileStorageException $exception) {
            return $this->_refuse($exception->getMessage(), 403);
        }
        if (!$adapter instanceof Local) {
            return $this->_refuse(__('This store does not take uploads here.'), 403);
        }

        // Refused before reading the body when the browser declares too much
        $declared = env('CONTENT_LENGTH');
        if ($params['maxSize'] !== null && is_numeric($declared) && (int)$declared > $params['maxSize']) {
            return $this->_refuse(__('The file is too big.'), 413);
        }
        $contents = (string)$this->request->input();
        if ($params['maxSize'] !== null && strlen($contents) > $params['maxSize']) {
            return $this->_refuse(__('The file is too big.'), 413);
        }

        // As S3 does, a PUT to the same key replaces the file
        $stored = $adapter->put($params['key'], $contents, [
            'mime' => $params['mime'],
            'existingFileStrategy' => Local::STRATEGY_OVERWRITE,
        ]);
        if ($stored === null) {
            Log::write('error', 'Local presigned upload failed: ' . $adapter->getLastError());
            return $this->_refuse(__('The file could not be stored. Please try again.'), 500);
        }

        $this->response->statusCode(200);
        $this->response->header('ETag', '"' . md5($contents) . '"');
        $this->response->body('');
        return $this->response;
    }

/**
 * A JSON error with an HTTP status.
 *
 * @param string $message Message for the user.
 * @param int $status HTTP status.
 * @return \Nata\Http\Response
 */
    protected function _refuse(string $message, int $status) {
        $this->response->statusCode($status);
        return $this->response->json(['error' => $message]);
    }

/**
 * The cache that counts the URLs given per token; its entries last as long
 * as a token.
 *
 * @return string Cache config name.
 */
    protected function _tokenCacheConfig(): string {
        $name = '__nata_upload_tokens__';
        if (!in_array($name, Cache::configured(), true)) {
            $expires = (int)(Configure::read('Filesystem.uploadToken.expires') ?? UploadToken::DEFAULT_EXPIRES);
            Cache::config($name, [
                'engine' => ['Apc', 'File'],
                'duration' => '+' . max(60, $expires) . ' seconds',
                'prefix' => 'nata_upload_token_',
            ]);
        }
        return $name;
    }

/**
 * Whether the user may upload. By default the app's Auth component decides;
 * an app that authenticates in another way sets a callable in
 * `Filesystem.presign.authorize` (it gets the controller and returns a bool)
 * or extends this controller and replaces this method. Without either, the
 * upload is refused (it was a fatal error without the Auth component).
 *
 * @return bool
 */
    protected function _isAuthorized() {
        $authorize = Configure::read('Filesystem.presign.authorize');
        if (is_callable($authorize)) {
            return (bool)$authorize($this);
        }
        if ($this->components()->has('Auth')) {
            return (bool)$this->Auth->isAuthorized();
        }
        return false;
    }

}
