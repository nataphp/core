<?php
/**
 * NataPHP Framework
 *
 * @copyright     Copyright (c) Sérgio Dinis Lopes (http://nataphp.com)
 * @link          http://nataphp.com NataPHP Project
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\Test\Form;

use InvalidArgumentException;
use Nata\Form\ProofOfWork;
use PHPUnit\Framework\TestCase;

/**
 * ProofOfWork: a signed challenge, with or without work.
 */
class ProofOfWorkTest extends TestCase {

/**
 * Solve a challenge as the browser does: the first nonce whose SHA-256 of
 * "<challenge>:<nonce>" starts with `bits` zero bits.
 *
 * @param string $challenge Challenge.
 * @param int $bits Zero bits.
 * @return string Challenge with its nonce.
 */
    public static function solve(string $challenge, int $bits): string {
        for ($nonce = 0; ; $nonce++) {
            if (ProofOfWork::zeroBits(hash('sha256', $challenge . ':' . $nonce, true)) >= $bits) {
                return $challenge . '.' . $nonce;
            }
        }
    }

/**
 * A solved challenge passes and gives its salt; without the work, with a
 * wrong nonce or forged, it does not.
 *
 * @return void
 */
    public function testWork(): void {
        $pow = new ProofOfWork(['bits' => 8, 'secret' => 's']);
        $challenge = $pow->challenge();
        $this->assertMatchesRegularExpression('/^[0-9a-f]{24}\.8\.[0-9a-f]{64}$/', $challenge);
        $this->assertNotSame($challenge, $pow->challenge(), 'Each form shown has its own');

        $solved = static::solve($challenge, 8);
        $this->assertSame(substr($challenge, 0, 24), $pow->verify($solved));
        $this->assertNull($pow->reason());

        $this->assertNull($pow->verify($challenge));
        $this->assertSame(ProofOfWork::REASON_POW, $pow->reason());

        // A nonce that does not do the work
        for ($nonce = 0; ProofOfWork::zeroBits(hash('sha256', $challenge . ':' . $nonce, true)) >= 8; $nonce++);
        $this->assertNull($pow->verify($challenge . '.' . $nonce));
        $this->assertSame(ProofOfWork::REASON_POW, $pow->reason());

        // Fewer bits than signed, another secret, garbage
        $this->assertNull($pow->verify(preg_replace('/\.8\./', '.0.', $challenge)));
        $this->assertSame(ProofOfWork::REASON_TOKEN, $pow->reason());
        $this->assertNull((new ProofOfWork(['bits' => 8, 'secret' => 'other']))->verify($solved));
        $this->assertSame(ProofOfWork::REASON_TOKEN, $pow->reason());
        foreach ([null, '', 'x', ['a'], $challenge . '.x'] as $value) {
            $this->assertNull($pow->verify($value));
            $this->assertSame(ProofOfWork::REASON_TOKEN, $pow->reason());
        }
    }

/**
 * With 0 bits there is no work: the challenge is only an id.
 *
 * @return void
 */
    public function testNoWork(): void {
        $pow = new ProofOfWork(['bits' => 0, 'secret' => 's']);
        $challenge = $pow->challenge();
        $this->assertSame(substr($challenge, 0, 24), $pow->verify($challenge));
    }

/**
 * The challenge's own bits are checked, so a form shown before the
 * difficulty changed passes.
 *
 * @return void
 */
    public function testTheChallengesBits(): void {
        $solved = static::solve((new ProofOfWork(['bits' => 4, 'secret' => 's']))->challenge(), 4);
        $this->assertNotNull((new ProofOfWork(['bits' => 12, 'secret' => 's']))->verify($solved));
    }

/**
 * Leading zero bits.
 *
 * @return void
 */
    public function testZeroBits(): void {
        $this->assertSame(0, ProofOfWork::zeroBits("\x80"));
        $this->assertSame(7, ProofOfWork::zeroBits("\x01\xff"));
        $this->assertSame(12, ProofOfWork::zeroBits("\x00\x0f"));
        $this->assertSame(16, ProofOfWork::zeroBits("\x00\x00"));
    }

/**
 * Bits out of range, or no secret.
 *
 * @return void
 */
    public function testInvalidOptions(): void {
        foreach ([['bits' => 25, 'secret' => 's'], ['bits' => -1, 'secret' => 's'], ['secret' => '']] as $options) {
            try {
                new ProofOfWork($options);
                $this->fail('Refused: ' . json_encode($options));
            } catch (InvalidArgumentException $exception) {
                $this->assertStringContainsString('ProofOfWork', $exception->getMessage());
            }
        }
    }
}
