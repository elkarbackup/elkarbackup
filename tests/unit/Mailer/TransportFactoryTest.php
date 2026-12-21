<?php

namespace App\Tests\Unit\Mailer;

use App\Mailer\TransportFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\Transport\NullTransport;
use Symfony\Component\Mailer\Transport\SendmailTransport;
use Symfony\Component\Mailer\Transport\Smtp\Auth\CramMd5Authenticator;
use Symfony\Component\Mailer\Transport\Smtp\Auth\LoginAuthenticator;
use Symfony\Component\Mailer\Transport\Smtp\Auth\PlainAuthenticator;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

class TransportFactoryTest extends TestCase
{
    private function factory(array $params): TransportFactory
    {
        $p = $params + [
            'transport' => 'smtp', 'host' => 'mail.example.org', 'port' => null, 'encryption' => null,
            'user' => null, 'password' => null, 'authMode' => null,
        ];

        return new TransportFactory($p['transport'], $p['host'], $p['port'], $p['encryption'], $p['user'], $p['password'], $p['authMode']);
    }

    private function smtp(array $params): EsmtpTransport
    {
        $transport = $this->factory($params)->create();
        $this->assertInstanceOf(EsmtpTransport::class, $transport);

        return $transport;
    }

    public function testUnsetPortAndEncryptionUsePlainPort25LikeSwiftmailer()
    {
        $stream = $this->smtp([])->getStream();

        $this->assertSame('mail.example.org', $stream->getHost());
        $this->assertSame(25, $stream->getPort());
        $this->assertFalse($stream->isTLS());
    }

    public function testSslUsesImplicitTlsOn465()
    {
        $stream = $this->smtp(['encryption' => 'ssl'])->getStream();

        $this->assertSame(465, $stream->getPort());
        $this->assertTrue($stream->isTLS());
    }

    public function testTlsKeepsTheGivenPortWithoutImplicitTls()
    {
        $stream = $this->smtp(['encryption' => 'tls', 'port' => '587'])->getStream();

        $this->assertSame(587, $stream->getPort());
        $this->assertFalse($stream->isTLS());
    }

    public function testEmptyValuesCountAsUnset()
    {
        $transport = $this->smtp(['host' => '', 'port' => '', 'encryption' => '', 'user' => '', 'authMode' => '']);

        $this->assertSame('localhost', $transport->getStream()->getHost());
        $this->assertSame(25, $transport->getStream()->getPort());
        $this->assertSame('', $transport->getUsername());
    }

    public function testCredentialsArePassed()
    {
        $transport = $this->smtp(['user' => 'eb', 'password' => 'secret']);

        $this->assertSame('eb', $transport->getUsername());
        $this->assertSame('secret', $transport->getPassword());
    }

    public function testGmailUsesSmtpsOnGmailHost()
    {
        $stream = $this->smtp(['transport' => 'gmail', 'host' => 'ignored'])->getStream();

        $this->assertSame('smtp.gmail.com', $stream->getHost());
        $this->assertSame(465, $stream->getPort());
        $this->assertTrue($stream->isTLS());
    }

    public function testNonSmtpTransports()
    {
        $this->assertInstanceOf(SendmailTransport::class, $this->factory(['transport' => 'sendmail'])->create());
        $this->assertInstanceOf(NullTransport::class, $this->factory(['transport' => 'null'])->create());
        $this->assertSame('native', $this->factory(['transport' => 'mail'])->createDsn()->getScheme());
    }

    /**
     * @dataProvider authModes
     */
    public function testAuthModes(?string $mode, ?string $expectedClass)
    {
        $authenticators = $this->factory(['authMode' => $mode])->createAuthenticators();

        if (null === $expectedClass) {
            $this->assertNull($authenticators);
        } else {
            $this->assertCount(1, $authenticators);
            $this->assertInstanceOf($expectedClass, $authenticators[0]);
        }
    }

    public function authModes(): array
    {
        return [
            'automatic' => [null, null],
            'plain' => ['plain', PlainAuthenticator::class],
            'login' => ['login', LoginAuthenticator::class],
            'cram-md5' => ['cram-md5', CramMd5Authenticator::class],
        ];
    }

    /**
     * @dataProvider unsupported
     */
    public function testUnsupportedValuesAreRejected(array $params, string $message)
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $this->factory($params)->create();
    }

    public function unsupported(): array
    {
        return [
            'encryption' => [['encryption' => 'starttls'], '"starttls" mailer encryption'],
            'transport' => [['transport' => 'ses'], '"ses" mailer transport'],
            'ntlm' => [['authMode' => 'ntlm'], '"ntlm" mailer authentication mode'],
        ];
    }
}
