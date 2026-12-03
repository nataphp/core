<?php
/**
 * NATAPHP – Form authentication: username OR email, password rehash.
 */

namespace Nata\Test\Auth;

use Nata\Auth\Authenticate\Form;
use Nata\Core\Configure;
use Nata\Database\ConnectionManager;
use Nata\Http\Request;
use Nata\Http\Response;
use Nata\ORM\TableRegistry;
use PHPUnit\Framework\TestCase;

/**
 * - The username fields (username, email) were joined by AND: a user could only
 *   log in by typing a value that was both their username and their email.
 * - With none of the username fields in the table, the query had no condition
 *   and found the first user.
 * - needsPasswordRehash() was never set, so it was always false.
 */
class FormAuthenticateTest extends TestCase {

    private static int $_count = 0;

    private array $_savedPost = [];

    protected function setUp(): void {
        TableRegistry::clear();
        $name = 'form_auth_' . (++self::$_count);
        ConnectionManager::config($name, ['driver' => 'pdo_sqlite', 'memory' => true, 'dbname' => $name]);
        Configure::write('Database.config', $name);
        $db = ConnectionManager::get($name)->getDoctrineConnection();
        $db->executeStatement('CREATE TABLE members (id INTEGER PRIMARY KEY AUTOINCREMENT, username VARCHAR(50), email VARCHAR(100), password VARCHAR(255), active INTEGER)');

        $hash = password_hash('segredo', PASSWORD_DEFAULT);
        $old = password_hash('antiga', PASSWORD_BCRYPT, ['cost' => 4]);
        $db->insert('members', ['username' => 'ana', 'email' => 'ana@exemplo.pt', 'password' => $hash, 'active' => 1]);
        $db->insert('members', ['username' => 'rui', 'email' => 'rui@exemplo.pt', 'password' => $old, 'active' => 1]);
        $db->insert('members', ['username' => 'eva', 'email' => 'eva@exemplo.pt', 'password' => $hash, 'active' => 0]);

        $this->_savedPost = $_POST;
        Configure::write('App', ['base' => '', 'baseUrl' => false, 'dir' => 'src', 'webroot' => 'public', 'encoding' => 'UTF-8']);
        Configure::write('Session', ['defaults' => 'php', 'cookie' => 'test']);
    }

    protected function tearDown(): void {
        $_POST = $this->_savedPost;
        Configure::delete('Session');
    }

    private function login(string $username, string $password, array $config = []): array|false {
        $_POST = ['username' => $username, 'password' => $password];
        $this->auth = new Form($config + ['userModel' => 'Members']);
        return $this->auth->authenticate(new Request('/login'), new Response());
    }

    private Form $auth;

    public function testLogsInWithUsernameOrEmail(): void {
        $this->assertSame('ana', $this->login('ana', 'segredo')['username'] ?? null);
        $this->assertSame('ana', $this->login('ana@exemplo.pt', 'segredo')['username'] ?? null); // v1.4.0: false
        $this->assertFalse($this->login('ana', 'errada'));
        $this->assertFalse($this->login('ninguem', 'segredo'));
    }

    public function testPasswordIsNotReturned(): void {
        $this->assertArrayNotHasKey('password', $this->login('ana', 'segredo'));
    }

    public function testScopeStillApplies(): void {
        $scope = ['scope' => ['Members.active' => 1]];
        $this->assertFalse($this->login('eva', 'segredo', $scope));
        $this->assertFalse($this->login('eva@exemplo.pt', 'segredo', $scope));
        $this->assertSame('ana', $this->login('ana@exemplo.pt', 'segredo', $scope)['username'] ?? null);
    }

    public function testNoUsernameFieldFindsNobody(): void {
        $fields = ['fields' => ['username' => ['login'], 'password' => 'password']];
        $this->assertFalse($this->login('qualquer', 'segredo', $fields)); // v1.4.0: the first user, ana
    }

    public function testNeedsPasswordRehash(): void {
        $this->assertNotFalse($this->login('rui', 'antiga', ['passwordHasher' => ['className' => 'Php', 'hashType' => PASSWORD_BCRYPT, 'hashOptions' => ['cost' => 10]]]));
        $this->assertTrue($this->auth->needsPasswordRehash()); // v1.4.0: false

        $this->assertNotFalse($this->login('ana', 'segredo'));
        $this->assertFalse($this->auth->needsPasswordRehash());
    }

}
