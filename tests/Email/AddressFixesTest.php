<?php
/**
 * NATAPHP – line breaks in email addresses and names (SMTP command and header
 * injection), the name of to()/cc()/bcc()/replyTo(), AddressCollection's
 * strict option.
 */

namespace Nata\Test\Email;

use InvalidArgumentException;
use Nata\Email\Address;
use Nata\Email\AddressCollection;
use Nata\Email\Mailer\Message;
use Nata\Email\Mailer\Transport\Smtp;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class AddressFixesTest extends TestCase {

    /**
     * SMTP commands of the envelope (MAIL FROM, RCPT TO) for a message.
     */
    private function envelope(Message $message): array {
        $smtp = new class extends Smtp {
            public array $commands = [];
            protected function _command(string $command, array $expectedCodes) {
                $this->commands[] = $command;
                return ['250 OK'];
            }
        };
        $method = new ReflectionMethod($smtp, '_sendEnvelope');
        $method->setAccessible(true);
        $method->invoke($smtp, $message);

        return $smtp->commands;
    }

    private function headers(Message $message): array {
        $method = new ReflectionMethod(Smtp::class, '_buildHeaders');
        $method->setAccessible(true);
        return $method->invoke(new Smtp(), $message);
    }

    // A "\r\n" in an address given to to()/cc()/bcc() reached RCPT TO as a
    // second SMTP command (on Linux PHP_EOL is "\n", so "\r" stayed too)
    public function testLineBreaksDoNotAddSmtpCommands(): void {
        $message = new Message();
        $message->from('site@example.com');
        $message->to("a@example.com>\r\nRCPT TO:<intruso@example.org");
        $message->addTo(["b@example.com\nDATA" => 'B']);
        $message->bcc("c@example.com\r");

        foreach ($this->envelope($message) as $command) {
            $this->assertDoesNotMatchRegularExpression('/[\r\n]/', $command);
        }
    }

    public function testLineBreaksDoNotAddHeaders(): void {
        $message = new Message();
        $message->from('site@example.com', "Site\r\nBcc: intruso@example.org");
        $message->to('a@example.com', "Ana\r\nBcc: intruso@example.org");
        $message->replyTo(["r@example.com\r\nBcc: intruso@example.org" => 'R']);

        foreach ($this->headers($message) as $name => $value) {
            $this->assertDoesNotMatchRegularExpression('/[\r\n]\S/', (string)$value, $name); // v1.6.0: "\nBcc:"
        }
        // The name stays one quoted name, on the same line
        $this->assertSame('"Ana Bcc: intruso@example.org" <a@example.com>', $this->headers($message)['To']);
    }

    public function testAddressParts(): void {
        $address = new Address("Ana\r\n Silva <ANA@Example.com>");
        $this->assertSame('ana@example.com', $address->email());
        $this->assertSame('Ana Silva', $address->personal());

        $address = new Address('a@example.com', "Ana\nBcc: x@y.z");
        $this->assertSame('Ana Bcc: x@y.z', $address->personal());

        $address = (new Address())->email('sem-arroba');
        $this->assertTrue($address->isEmpty()); // v1.6.0: undefined array key warning

        $address = (new Address())->mailbox("a\r\n")->host("example.com\n");
        $this->assertSame('a@example.com', $address->email());
    }

    // Message::_setEmail() called add($email, $name), but add() takes one
    // argument: the name was lost
    public function testTheNameOfToCcBccReplyToIsKept(): void {
        $message = new Message();
        $message->to('a@example.com', 'Ana');
        $message->addTo('b@example.com', 'Bruno');
        $message->cc('c@example.com', 'Carla');
        $message->bcc('d@example.com', 'Diana');
        $message->replyTo('e@example.com', 'Eva');

        $this->assertSame('Ana <a@example.com>, Bruno <b@example.com>', $message->to()->getRfc822()); // v1.6.0: no names
        $this->assertSame('Carla <c@example.com>', $message->cc()->getRfc822());
        $this->assertSame('Diana', $message->bcc()->first()->personal());
        $this->assertSame('Eva <e@example.com>', $message->replyTo()->getRfc822());

        $message->to(['f@example.com' => 'Filipa', 'g@example.com']);
        $this->assertSame('Filipa <f@example.com>, g@example.com', $message->to()->getRfc822());
    }

    // The 'strict' option of the constructor was never assigned; count() was
    // always 0
    public function testStrictOption(): void {
        $this->assertCount(2, new AddressCollection(['a@example.com', 'nao valido@example.com'])); // v1.6.0: 0

        $this->expectException(InvalidArgumentException::class);
        new AddressCollection(['a@example.com', 'nao valido@example.com'], ['strict' => true]);
    }

}
