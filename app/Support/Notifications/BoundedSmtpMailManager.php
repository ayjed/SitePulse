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

        return $transport instanceof EsmtpTransport && $transport->getStream() instanceof SocketStream;
    }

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

        // Symfony disables certificate and hostname verification when this option resolves to false.
        $verifyPeer = $config['verify_peer'] ?? true;
        if ($verifyPeer !== '' && ! filter_var($verifyPeer, FILTER_VALIDATE_BOOLEAN)) {
            throw new InvalidArgumentException('SMTP certificate and hostname verification must remain enabled.');
        }

        // Laravel treats the URL scheme as the driver and merges query options last.
        // SMTPS uses the SMTP factory with an explicit implicit-TLS scheme.
        $config['transport'] = 'smtp';
        if ($driver === 'smtps') {
            $config['scheme'] = 'smtps';
        }
        $config['timeout'] = self::socketTimeout($config['timeout'] ?? null);

        return $config;
    }
}
