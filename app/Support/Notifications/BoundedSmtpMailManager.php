<?php

namespace App\Support\Notifications;

use Illuminate\Mail\MailManager;
use InvalidArgumentException;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;

class BoundedSmtpMailManager extends MailManager
{
    public static function socketTimeout(mixed $value): int
    {
        if (! is_int($value) && (! is_string($value) || preg_match('/^[+-]?[0-9]+$/D', trim($value)) !== 1)) {
            return 5;
        }

        return max(1, min(5, (int) $value));
    }

    public function supportsAlerts(): bool
    {
        if ($this->getDefaultDriver() !== 'smtp' || config('mail.to') !== null) {
            return false;
        }

        $transport = $this->mailer('smtp')->getSymfonyTransport();

        return $transport instanceof EsmtpTransport
            && $transport->getStream() instanceof SocketStream
            && ($transport->getStream()->isTLS() || $transport->isTlsRequired());
    }

    /**
     * @return array<string, mixed>
     */
    protected function getConfig(string $name)
    {
        $config = parent::getConfig($name);
        if ($name !== 'smtp') {
            return $config;
        }

        $url = config('mail.mailers.smtp.url');
        $urlScheme = is_string($url) && $url !== '' ? parse_url($url, PHP_URL_SCHEME) : null;
        $driver = $urlScheme === 'smtps' ? 'smtps' : 'smtp';

        if (($urlScheme !== null && ! in_array($urlScheme, ['smtp', 'smtps'], true))
            || ($config['transport'] ?? null) !== $driver) {
            throw new InvalidArgumentException('SitePulse alerts require a valid SMTP configuration.');
        }

        // Laravel merges query options last, so check the resolved scheme and the declared sources.
        $declaredScheme = config('mail.mailers.smtp.scheme');
        $scheme = $config['scheme'] ?? $urlScheme ?? 'smtp';
        if (! in_array($scheme, ['smtp', 'smtps'], true)
            || ($urlScheme !== null && ($scheme !== $urlScheme || ($declaredScheme !== null && $declaredScheme !== $urlScheme)))) {
            throw new InvalidArgumentException('SMTP TLS schemes must agree.');
        }

        foreach (['verify_peer', 'verify_peer_name'] as $option) {
            if (isset($config[$option]) && ! filter_var($config[$option], FILTER_VALIDATE_BOOLEAN)) {
                throw new InvalidArgumentException('SMTP certificate and hostname verification must remain enabled.');
            }
        }

        $requiresTls = filter_var($config['require_tls'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if ((! $requiresTls && ($scheme === 'smtp' || isset($config['require_tls'])))
            || ! filter_var($config['auto_tls'] ?? true, FILTER_VALIDATE_BOOLEAN)) {
            throw new InvalidArgumentException('SMTP requires implicit TLS or mandatory STARTTLS.');
        }

        // SMTPS shares the SMTP factory. Require encryption on the constructed transport in both modes.
        $config['transport'] = 'smtp';
        $config['scheme'] = $scheme;
        $config['require_tls'] = true;
        $config['timeout'] = self::socketTimeout($config['timeout'] ?? null);

        return $config;
    }
}
