<?php
/**
 * NATAPHP-6 – Auth::setUser() renews the session id (session fixation).
 */

namespace Nata\Test\Controller;

use Nata\Controller\Controller;
use Nata\Core\Configure;
use Nata\Http\Request;
use Nata\Http\Response;
use Nata\Http\Session;
use PHPUnit\Framework\TestCase;

/**
 * setUser() only wrote the user to the session, so a session id fixed before
 * the login stayed valid and authenticated afterwards.
 */
class AuthSetUserTest extends TestCase {

    public function testSetUserRenewsTheSessionId(): void {
        Configure::write('App', ['base' => '', 'baseUrl' => false, 'dir' => 'src', 'webroot' => 'public', 'encoding' => 'UTF-8']);
        Configure::write('Session', ['defaults' => 'php', 'cookie' => 'test']);

        // In-memory session that counts renewals: the real one does not renew in the CLI
        $session = new class extends Session {
            public array $data = [];
            public int $renewals = 0;
            public function __construct() {}
            public function read($name = null) { return $name === null ? $this->data : ($this->data[$name] ?? null); }
            public function write($name, $value = null, $timeout = null) { $this->data[$name] = $value; return true; }
            public function check($name = null) { return isset($this->data[$name]); }
            public function delete($name) { unset($this->data[$name]); }
            public function renew() { $this->renewals++; }
        };
        $request = new class($session) extends Request {
            public function __construct(Session $session) {
                parent::__construct('/', false);
                $this->_session = $session;
            }
        };

        $controller = new Controller($request, new Response());
        $controller->loadComponent('Auth')->setUser(['id' => 1]);

        $this->assertSame(['id' => 1], $session->read('Auth.User'));
        $this->assertSame(1, $session->renewals);
    }

}
