<?php
/**
 * NATAPHP-7 – Request::clientIp() ignores headers the client can send.
 */

namespace Nata\Test\Http;

use Nata\Core\Configure;
use Nata\Http\Request;
use Nata\Utility\IpAddress;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * clientIp() trusted Client-IP and ClientAddress (and, with $safe = false,
 * X-Forwarded-For) from anyone, so a client could pick its own IP. Now it is
 * REMOTE_ADDR, or the proxy header only from a configured trusted proxy.
 */
class RequestClientIpTest extends TestCase {

    private const CLOUDFLARE = ['173.245.48.0/20', '104.16.0.0/13', '2400:cb00::/32'];

    private array $savedServer = [];

    protected function setUp(): void {
        $this->savedServer = $_SERVER;
        Configure::delete('Http');
    }

    protected function tearDown(): void {
        $_SERVER = $this->savedServer;
        Configure::delete('Http');
    }

    private function request(array $server): Request {
        foreach (['REMOTE_ADDR', 'SERVER_ADDR', 'HTTP_PC_REMOTE_ADDR', 'HTTP_CLIENT_IP', 'HTTP_CLIENTADDRESS', 'HTTP_X_FORWARDED_FOR', 'HTTP_CF_CONNECTING_IP'] as $name) {
            unset($_SERVER[$name]);
        }
        foreach ($server as $name => $value) {
            $_SERVER[$name] = $value;
        }

        return (new ReflectionClass(Request::class))->newInstanceWithoutConstructor();
    }

    public function testClientHeadersNeverReplaceRemoteAddress(): void {
        $request = $this->request([
            'REMOTE_ADDR' => '203.0.113.9',
            'HTTP_CLIENT_IP' => '198.51.100.1',
            'HTTP_CLIENTADDRESS' => '198.51.100.2',
            'HTTP_X_FORWARDED_FOR' => '198.51.100.3',
            'HTTP_CF_CONNECTING_IP' => '198.51.100.4',
        ]);

        $this->assertSame('203.0.113.9', $request->clientIp()); // v1.1.9: '198.51.100.2'
        $this->assertSame('203.0.113.9', $request->clientIp(false)); // v1.1.9: '198.51.100.2'
    }

    public function testPcRemoteAddrNeverReplacesRemoteAddress(): void {
        // env('REMOTE_ADDR') took the PC-Remote-Addr header when REMOTE_ADDR was
        // SERVER_ADDR (a proxy on the same machine)
        $request = $this->request([
            'REMOTE_ADDR' => '127.0.0.1',
            'SERVER_ADDR' => '127.0.0.1',
            'HTTP_PC_REMOTE_ADDR' => '198.51.100.5',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.9',
        ]);
        $this->assertSame('127.0.0.1', $request->clientIp());

        Configure::write('Http', ['trustedProxies' => ['127.0.0.1']]);
        $this->assertSame('203.0.113.9', $request->clientIp());
    }

    public function testProxyHeaderOnlyFromTrustedProxies(): void {
        Configure::write('Http', ['trustedProxies' => self::CLOUDFLARE, 'clientIpHeader' => 'CF-Connecting-IP']);

        $fromCloudflare = $this->request(['REMOTE_ADDR' => '173.245.48.10', 'HTTP_CF_CONNECTING_IP' => '198.51.100.4']);
        $this->assertSame('198.51.100.4', $fromCloudflare->clientIp());

        $fromCloudflareIpv6 = $this->request(['REMOTE_ADDR' => '2400:cb00:2049:1::a29f:1', 'HTTP_CF_CONNECTING_IP' => '2001:db8::5']);
        $this->assertSame('2001:db8::5', $fromCloudflareIpv6->clientIp());

        $direct = $this->request(['REMOTE_ADDR' => '203.0.113.9', 'HTTP_CF_CONNECTING_IP' => '198.51.100.4']);
        $this->assertSame('203.0.113.9', $direct->clientIp());

        $otherHeader = $this->request(['REMOTE_ADDR' => '173.245.48.10', 'HTTP_X_FORWARDED_FOR' => '198.51.100.3']);
        $this->assertSame('173.245.48.10', $otherHeader->clientIp());
    }

    public function testForwardedForIsReadFromTheRight(): void {
        Configure::write('Http', ['trustedProxies' => ['127.0.0.1', '10.0.0.0/8']]);

        // The client prepended a fake address; the proxy appended the real one.
        $request = $this->request(['REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => '198.51.100.66, 203.0.113.9, 10.0.0.2']);
        $this->assertSame('203.0.113.9', $request->clientIp());

        $onlyProxies = $this->request(['REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => '10.0.0.3, 10.0.0.2']);
        $this->assertSame('127.0.0.1', $onlyProxies->clientIp());
    }

    public function testInvalidOrMissingHeaderFallsBackToRemoteAddress(): void {
        Configure::write('Http', ['trustedProxies' => ['127.0.0.1']]);

        $this->assertSame('127.0.0.1', $this->request(['REMOTE_ADDR' => '127.0.0.1'])->clientIp());
        $this->assertSame('127.0.0.1', $this->request(['REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => 'not-an-ip'])->clientIp());
        $this->assertSame('127.0.0.1', $this->request(['REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => '203.0.113.9, garbage'])->clientIp());
        $this->assertSame('', $this->request([])->clientIp());
    }

    public function testInRange(): void {
        $this->assertTrue(IpAddress::inRange('173.245.63.255', '173.245.48.0/20'));
        $this->assertFalse(IpAddress::inRange('173.245.64.0', '173.245.48.0/20'));
        $this->assertTrue(IpAddress::inRange('10.1.2.3', '0.0.0.0/0'));
        $this->assertTrue(IpAddress::inRange('10.1.2.3', '10.1.2.3'));
        $this->assertTrue(IpAddress::inRange('2400:cb00::1', '2400:cb00::/32'));
        $this->assertFalse(IpAddress::inRange('2400:cb00::1', '173.245.48.0/20'));
        $this->assertFalse(IpAddress::inRange('garbage', '173.245.48.0/20'));
        $this->assertFalse(IpAddress::inRange('10.1.2.3', '10.0.0.0/33'));
        $this->assertFalse(IpAddress::inRange('10.1.2.3', '10.0.0.0/x'));
    }

}
