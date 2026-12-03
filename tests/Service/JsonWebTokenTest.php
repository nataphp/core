<?php
/**
 * NATAPHP – JsonWebToken service: secret, expiration, signature, audience, refresh.
 */

namespace Nata\Test\Service;

use Exception;
use Nata\Service\Auth\JsonWebToken;
use PHPUnit\Framework\TestCase;

/**
 * - Without a secret, tokens were signed with an empty key: anyone could forge one.
 * - valid() did not check `exp`: a token expired a year ago was valid.
 * - refresh() called a method that does not exist.
 * - With an issuer configured, the audience was never written nor checked.
 * - The signature was compared with ===, and the algorithm was the one the token named.
 */
class JsonWebTokenTest extends TestCase {

    private const SECRET = 'a-secret-of-at-least-thirty-two-bytes';

    private function _jwt(array $config = []): JsonWebToken {
        return new JsonWebToken($config + ['secret' => self::SECRET]);
    }

    private function _sign(array $payload, array $header = ['alg' => 'HS256', 'typ' => 'JWT'], string $secret = self::SECRET): string {
        $encode = fn (array $data) => rtrim(strtr(base64_encode(json_encode($data)), '+/', '-_'), '=');
        $unsigned = $encode($header) . '.' . $encode($payload);
        $signature = rtrim(strtr(base64_encode(hash_hmac('sha256', $unsigned, $secret, true)), '+/', '-_'), '=');

        return $unsigned . '.' . $signature;
    }

    public function testNoSecretNoToken(): void {
        $this->expectException(Exception::class);
        (new JsonWebToken())->payload(['sub' => 1])->generate();
    }

    public function testShortSecretNoToken(): void {
        $this->expectException(Exception::class);
        $this->_jwt(['secret' => 'short'])->payload(['sub' => 1])->generate();
    }

    public function testValidToken(): void {
        $jwt = $this->_jwt();
        $token = $jwt->payload(['sub' => 1])->generate();

        $this->assertTrue($jwt->valid($token));
        $this->assertFalse($jwt->expired($token));
        $this->assertSame(1, $jwt->decodePayload($token)['sub']);
    }

    public function testExpiredTokenIsNotValid(): void {
        $jwt = $this->_jwt();
        $token = $this->_sign(['sub' => 1, 'iat' => time() - 3600, 'exp' => time() - 60]);

        $this->assertFalse($jwt->valid($token));
        $this->assertTrue($jwt->expired($token));
        $this->assertTrue($jwt->needsRenewal($token));
        $this->assertNull($jwt->refresh($token));
    }

    public function testTokenWithoutExpirationOnlyWithoutExpirationTime(): void {
        $token = $this->_sign(['sub' => 1]);

        $this->assertFalse($this->_jwt()->valid($token));
        $this->assertTrue($this->_jwt(['expirationTime' => null])->valid($token));
    }

    public function testForgedTokensAreNotValid(): void {
        $jwt = $this->_jwt();
        $payload = ['sub' => 1, 'exp' => time() + 60];

        $this->assertFalse($jwt->valid($this->_sign($payload, secret: 'another-secret-of-thirty-two-bytes!')));
        $this->assertFalse($jwt->valid($this->_sign($payload, secret: '')));
        $this->assertFalse($jwt->valid($this->_sign($payload, ['alg' => 'HS512', 'typ' => 'JWT'])));
        $this->assertFalse($jwt->valid(substr($this->_sign($payload), 0, -2)));
        $this->assertFalse($jwt->valid('not.a.token'));
        $this->assertFalse($jwt->valid('nodots'));
    }

    public function testIssuerAndAudience(): void {
        $jwt = $this->_jwt(['issuer' => 'Nata', 'audience' => 'app']);
        $token = $jwt->payload(['sub' => 1])->generate();

        $this->assertSame('app', $jwt->decodePayload($token)['aud']);
        $this->assertTrue($jwt->valid($token));
        $this->assertFalse($this->_jwt(['issuer' => 'Nata', 'audience' => 'other'])->valid($token));
        $this->assertFalse($this->_jwt(['issuer' => 'Other', 'audience' => 'app'])->valid($token));
    }

    public function testRefresh(): void {
        $jwt = $this->_jwt();
        $token = $this->_sign(['sub' => 7, 'iat' => time() - 3600, 'exp' => time() + 60]);

        $refreshed = $jwt->refresh($token);

        $this->assertIsString($refreshed);
        $this->assertTrue($jwt->valid($refreshed));
        $this->assertSame(7, $jwt->decodePayload($refreshed)['sub']);
        $this->assertGreaterThan(time() + 3600, $jwt->decodePayload($refreshed)['exp']);
    }

}
