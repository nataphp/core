<?php
/**
 * The upload field's token: a UUIDv7 (its age), the field's rules and an
 * HMAC tying both to the browser. Nothing is stored.
 */

namespace Nata\Test\FilesystemManager;

use Nata\Core\Configure;
use Nata\FilesystemManager\Exception\UploadTokenException;
use Nata\FilesystemManager\UploadToken;
use PHPUnit\Framework\TestCase;

class UploadTokenTest extends TestCase {

    private const RULES = ['form' => 'Profile', 'field' => 'photo', 'store' => 'r2', 'accept' => ['jpg', 'image/png'], 'refuse' => null, 'maxSize' => 1000, 'max' => 2];

    private $_salt;

    protected function setUp(): void {
        $this->_salt = Configure::read('Security.salt');
        Configure::write('Security.salt', 'a-test-salt-that-is-long-enough-0123456789');
    }

    protected function tearDown(): void {
        Configure::write('Security.salt', $this->_salt);
        Configure::delete('Filesystem.uploadToken');
    }

    public function testUuid7CarriesItsTime(): void {
        $uuid = UploadToken::uuid7(1765000000123);

        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $uuid);
        $this->assertSame(1765000000123, UploadToken::uuid7Time($uuid));
        $this->assertNotSame($uuid, UploadToken::uuid7(1765000000123));
        $this->assertNull(UploadToken::uuid7Time('0190f0f0-0000-4000-8000-000000000000'));
    }

    public function testAnIssuedTokenIsVerified(): void {
        $token = UploadToken::issue(self::RULES, 'csrf-1');

        $verified = UploadToken::verify($token, 'csrf-1');

        $this->assertSame(self::RULES, $verified['rules']);
        $this->assertSame(UploadToken::uuid7Time($verified['id']), $verified['issuedAt']);
    }

    public function testChangedRulesAreRefused(): void {
        [$id, , $signature] = explode('.', UploadToken::issue(self::RULES, 'csrf-1'));
        $bigger = rtrim(strtr(base64_encode(json_encode(['maxSize' => PHP_INT_MAX] + self::RULES)), '+/', '-_'), '=');

        $this->expectException(UploadTokenException::class);
        UploadToken::verify($id . '.' . $bigger . '.' . $signature, 'csrf-1');
    }

    public function testATokenFromAnotherBrowserIsRefused(): void {
        $token = UploadToken::issue(self::RULES, 'csrf-1');

        $this->expectException(UploadTokenException::class);
        UploadToken::verify($token, 'csrf-2');
    }

    public function testAnExpiredTokenIsRefused(): void {
        Configure::write('Filesystem.uploadToken.expires', 60);
        $now = 1765000000000;
        $token = UploadToken::issue(self::RULES, 'csrf-1', $now);

        $this->assertSame(self::RULES, UploadToken::verify($token, 'csrf-1', $now + 59000)['rules']);
        $this->expectExceptionMessage('expired');
        UploadToken::verify($token, 'csrf-1', $now + 61000);
    }

    public function testATokenFromTheFutureIsRefused(): void {
        $token = UploadToken::issue(self::RULES, 'csrf-1', 1765000000000 + 120000);

        $this->expectException(UploadTokenException::class);
        UploadToken::verify($token, 'csrf-1', 1765000000000);
    }

    public function testAnotherSaltInvalidatesTheToken(): void {
        $token = UploadToken::issue(self::RULES, 'csrf-1');
        Configure::write('Security.salt', 'another-salt-0123456789-0123456789');

        $this->expectException(UploadTokenException::class);
        UploadToken::verify($token, 'csrf-1');
    }

    public function testMalformedTokensAreRefused(): void {
        foreach (['', 'a.b', 'not-a-uuid.e30.sig', 'a.b.c.d'] as $token) {
            try {
                UploadToken::verify($token, 'csrf-1');
                $this->fail('Accepted: ' . $token);
            } catch (UploadTokenException $exception) {
                $this->assertSame(403, $exception->getCode());
            }
        }
    }

    public function testAllowedTypes(): void {
        $this->assertTrue(UploadToken::allowsType(self::RULES, 'jpg', 'image/jpeg'));
        $this->assertTrue(UploadToken::allowsType(self::RULES, 'png', 'image/png'));
        $this->assertFalse(UploadToken::allowsType(self::RULES, 'gif', 'image/gif'));
        $this->assertFalse(UploadToken::allowsType(self::RULES, 'php', 'application/x-php'));

        $images = ['accept' => ['image/*']];
        $this->assertTrue(UploadToken::allowsType($images, 'webp', 'image/webp'));
        $this->assertFalse(UploadToken::allowsType($images, 'pdf', 'application/pdf'));

        $topLevel = ['accept' => ['video']];
        $this->assertTrue(UploadToken::allowsType($topLevel, 'mp4', 'video/mp4'));

        $refused = ['accept' => null, 'refuse' => ['exe', 'application/x-php']];
        $this->assertTrue(UploadToken::allowsType($refused, 'pdf', 'application/pdf'));
        $this->assertFalse(UploadToken::allowsType($refused, 'exe', 'application/octet-stream'));
        $this->assertFalse(UploadToken::allowsType($refused, 'txt', 'application/x-php'));

        $this->assertTrue(UploadToken::allowsType(['accept' => '*'], 'zip', 'application/zip'));
    }

}
