<?php

namespace App\Mailer;

use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\Smtp\Auth\AuthenticatorInterface;
use Symfony\Component\Mailer\Transport\Smtp\Auth\CramMd5Authenticator;
use Symfony\Component\Mailer\Transport\Smtp\Auth\LoginAuthenticator;
use Symfony\Component\Mailer\Transport\Smtp\Auth\PlainAuthenticator;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\TransportInterface;

/**
 * Builds the mail transport from the mailer_* parameters, which keep the meaning they had
 * with Swiftmailer: parameters.yaml, the Docker env vars and the parameters form stay valid.
 */
class TransportFactory
{
    private $transport;
    private $host;
    private $port;
    private $encryption;
    private $user;
    private $password;
    private $authMode;
    private $logger;

    public function __construct(
        ?string $transport,
        ?string $host,
        $port,
        ?string $encryption,
        ?string $user,
        ?string $password,
        ?string $authMode,
        ?LoggerInterface $logger = null
    ) {
        $this->transport = self::nullIfEmpty($transport) ?? 'smtp';
        $this->host = self::nullIfEmpty($host) ?? 'localhost';
        $this->port = null === self::nullIfEmpty($port) ? null : (int) $port;
        $this->encryption = self::nullIfEmpty($encryption);
        $this->user = self::nullIfEmpty($user);
        $this->password = self::nullIfEmpty($password);
        $this->authMode = self::nullIfEmpty($authMode);
        $this->logger = $logger;
    }

    public function create(): TransportInterface
    {
        $transport = (new Transport(Transport::getDefaultFactories(null, null, $this->logger)))
            ->fromDsnObject($this->createDsn());

        $authenticators = $this->createAuthenticators();
        if ($transport instanceof EsmtpTransport && null !== $authenticators) {
            $transport->setAuthenticators($authenticators);
        }

        return $transport;
    }

    public function createDsn(): Dsn
    {
        switch ($this->transport) {
            case 'smtp':
                if (!\in_array($this->encryption, ['ssl', 'tls', null], true)) {
                    throw new \InvalidArgumentException(sprintf('The "%s" mailer encryption is not supported, use "ssl", "tls" or none.', $this->encryption));
                }
                // symfony/mailer would pick implicit TLS on 465 for an unset port; Swiftmailer used 25.
                $port = $this->port ?? ('ssl' === $this->encryption ? 465 : 25);
                $scheme = 'ssl' === $this->encryption ? 'smtps' : 'smtp';

                return new Dsn($scheme, $this->host, $this->user, $this->password, $port);
            case 'gmail':
                return new Dsn('smtps', 'smtp.gmail.com', $this->user, $this->password, 465);
            case 'sendmail':
                return new Dsn('sendmail', 'default');
            case 'mail':
                // PHP's mail() has no symfony/mailer transport; native uses the same sendmail_path.
                return new Dsn('native', 'default');
            case 'null':
                return new Dsn('null', 'null');
            default:
                throw new \InvalidArgumentException(sprintf('The "%s" mailer transport is not supported, use "smtp", "gmail", "sendmail" or "mail".', $this->transport));
        }
    }

    /**
     * @return AuthenticatorInterface[]|null null keeps symfony/mailer's choice among what the server offers
     */
    public function createAuthenticators(): ?array
    {
        switch ($this->authMode) {
            case null:
                return null;
            case 'plain':
                return [new PlainAuthenticator()];
            case 'login':
                return [new LoginAuthenticator()];
            case 'cram-md5':
                return [new CramMd5Authenticator()];
            default:
                throw new \InvalidArgumentException(sprintf('The "%s" mailer authentication mode is not supported, use "plain", "login", "cram-md5" or none.', $this->authMode));
        }
    }

    private static function nullIfEmpty($value)
    {
        return (null === $value || '' === $value) ? null : $value;
    }
}
