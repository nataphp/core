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
 * @since         NataPHP 3.11.0
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */
namespace Nata\Database\Query\QueryFunction;

use Nata\Database\Query\FunctionExpression;
use Nata\Database\Query\QueryFunction;

/**
 * The functions of SQLite that Doctrine's SQLite platform does not write
 * (concat(), substring(), dateAdd()… come from it through QueryFunction).
 */
class Sqlite extends QueryFunction {

/**
 * The greatest of the arguments: MAX() with several arguments.
 *
 * @param mixed ...$arguments Columns, values, expressions.
 * @return \Nata\Database\Query\FunctionExpression
 */
    public function greatest(mixed ...$arguments): FunctionExpression {
        $this->_atLeast('greatest', $arguments, 2);
        return $this->_make('MAX(%s)', $arguments);
    }

/**
 * The least of the arguments: MIN() with several arguments.
 *
 * @param mixed ...$arguments Columns, values, expressions.
 * @return \Nata\Database\Query\FunctionExpression
 */
    public function least(mixed ...$arguments): FunctionExpression {
        $this->_atLeast('least', $arguments, 2);
        return $this->_make('MIN(%s)', $arguments);
    }
}
