<?php
/**
 * Database Session save handler. Allows saving session information into a model.
 *
 * CakePHP(tm) : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright     Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link          https://cakephp.org CakePHP(tm) Project
 * @since         2.0.0
 * @license       https://opensource.org/licenses/mit-license.php MIT License
 */
namespace Nata\Http\Session;

use Nata\ORM\TableRegistry;
use Nata\ORM\Entity;
use SessionHandlerInterface;

/**
 * Http\Session\Database provides methods to be used with Session.
 */
class Database implements SessionHandlerInterface {

/**
 * Reference to the table handling the session data
 *
 * @var \Cake\ORM\Table
 */
    protected $_table;

/**
 * Number of seconds to mark the session as expired
 *
 * @var int
 */
    protected $_timeout;

/**
 * Whether or not the gc has been called to cleanup expired sessions.
 *
 * @var bool
 */
    protected static $_gc = false;

/**
 * Probability of garbage collection.
 * The numerator is the probability, the denominator is the divisor.
 *
 * @var int
 */
    protected $_gcProbability = 3;


/**
 * Constructor. Looks at Session configuration information and
 * sets up the session model.
 *
 * @param array $config The configuration for this engine. It requires the 'model'
 * key to be present corresponding to the Table to use for managing the sessions.
 */
    public function __construct(array $config = []) {
        $config += [
            'model' => 'NataHttpSessions'
        ];

        $this->_table = TableRegistry::get($config['model']);
        $this->_timeout = (int)ini_get('session.gc_maxlifetime');
    }

/**
 * Set the timeout value for sessions.
 *
 * Primarily used in testing.
 *
 * @param int $timeout The timeout duration.
 * @return $this
 */
    public function setTimeout($timeout) {
        $this->_timeout = $timeout;
        return $this;
    }

/**
 * Method called on open of a database session.
 *
 * @param string $savePath The path where to store/retrieve the session.
 * @param string $name The session name.
 * @return bool Success
 */
    public function open($savePath, $name): bool {
        return true;
    }

/**
 * Method called on close of a database session.
 *
 * @return bool Success
 */
    public function close(): bool {
        return true;
    }

/**
 * Method used to read from a database session.
 *
 * @param string|int $id ID that uniquely identifies session in database.
 * @return string Session data or empty string if it does not exist.
 */
    public function read($id): string {
        if (empty($id)) {
            return '';
        }

        $result = $this->_table
            ->find('all')
            ->select(['data'])
            ->andWhere([$this->_table->primaryKey() => $id])
            ->hydrate(false)
            ->first();

        if (empty($result)) {
            return '';
        }

        if (is_string($result['data'])) {
            return $result['data'];
        }

        $session = stream_get_contents($result['data']);
        if ($session === false) {
            return '';
        }

        return $session;
    }

/**
 * Helper function called on write for database sessions.
 *
 * @param string|int $id ID that uniquely identifies session in database.
 * @param mixed $data The data to be saved.
 * @return bool True for successful write, false otherwise.
 */
    public function write($id, $data): bool {
        if (!$id) {
            return false;
        }

        // Probability of 5% of running
        if (!(time() % (100 - 5) !== 0)) {
            $this->gc(0);
        }

        $expires = time() + $this->_timeout;
        $entity = new Entity([
            $this->_table->primaryKey() => $id,
            'data' => $data,
            'expires' => $expires
        ]);
        if (!$this->_table->save($entity)) {
            return false;
        }
        return !$entity->hasErrors();
    }

/**
 * Method called on the destruction of a database session.
 *
 * @param string|int $id ID that uniquely identifies session in database.
 * @return bool True for successful delete, false otherwise.
 */
    public function destroy($id): bool {
        $this->_table->delete(new Entity(
            [$this->_table->primaryKey() => $id],
            ['markNew' => false]
        ));
        return true;
    }

/**
 * Helper function called on gc for database sessions.
 *
 * @param int $maxlifetime Sessions that have not updated for the last maxlifetime seconds will be removed.
 * @return int|false Number of sessions removed (0 when this call does not collect), or false on failure.
 */
    public function gc($maxlifetime): int|false {
        if (($this->_gcProbability === 100) || !(time() % (100 - $this->_gcProbability) !== 0)) {
            $removed = $this->_table->deleteAll(['expires <' => time()]);
            static::$_gc = true;
            return $removed === false ? false : (int)$removed;
        }
        return 0;
    }

}
