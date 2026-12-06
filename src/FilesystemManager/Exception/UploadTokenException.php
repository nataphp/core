<?php
/**
 * NataPHP Framework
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

namespace Nata\FilesystemManager\Exception;

use Nata\Core\Exception;

/**
 * An upload token that is malformed, forged, from another browser or
 * expired (see Nata\FilesystemManager\UploadToken). The message is safe to
 * show to the user.
 */
class UploadTokenException extends Exception {

/**
 * Constructor.
 *
 * @param string $message Message.
 * @param int $code Code (403).
 * @param \Throwable|null $previous Previous exception.
 */
    public function __construct($message, $code = 403, ?\Throwable $previous = null) {
        parent::__construct($message, $code, $previous);
    }

}
