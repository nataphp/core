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
 * @since         NataPHP 1.0.0
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */
namespace Nata\Database\Query\QueryFunction;

use Nata\Database\Query\QueryFunction;

/**
 * The functions of MySQL and MariaDB.
 *
 * What Doctrine's MySQL platform already writes (CHAR_LENGTH() for length(),
 * CONCAT(), LOCATE(), DATE_ADD()…) comes from it through QueryFunction; a
 * function MySQL writes its own way and Doctrine does not cover goes here.
 */
class MySql extends QueryFunction {
}
