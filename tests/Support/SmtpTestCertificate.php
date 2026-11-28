<?php

namespace Tests\Support;

use RuntimeException;

final class SmtpTestCertificate
{
    private function __construct(private readonly string $directory) {}

    public static function create(string $variant): self
    {
        $directory = sys_get_temp_dir().'/sitepulse-smtp-'.bin2hex(random_bytes(8));
        if (! mkdir($directory, 0700)) {
            throw new RuntimeException('Could not create the temporary SMTP certificate directory.');
        }
        $fixture = new self($directory);

        try {
            $host = $variant === 'mismatch' ? '127.0.0.2' : '127.0.0.1';
            $openssl = $directory.'/openssl.cnf';
            $config = <<<CONF
                [req]
                default_bits = 2048
                distinguished_name = dn
                [dn]
                [ca]
                basicConstraints = critical,CA:TRUE
                keyUsage = critical,keyCertSign,cRLSign
                [server]
                basicConstraints = critical,CA:FALSE
                keyUsage = critical,digitalSignature
                extendedKeyUsage = serverAuth
                subjectAltName = IP:{$host}
                CONF;
            if (file_put_contents($openssl, $config) === false) {
                throw new RuntimeException('Could not write the SMTP fixture certificate configuration.');
            }
            $options = [
                'config' => $openssl,
                'private_key_bits' => 2048,
                'private_key_type' => OPENSSL_KEYTYPE_EC,
                'curve_name' => 'prime256v1',
                'digest_alg' => 'sha256',
            ];
            $caKey = openssl_pkey_new($options);
            $key = openssl_pkey_new($options);
            if ($caKey === false || $key === false) {
                throw new RuntimeException('Could not generate SMTP fixture keys.');
            }
            $caRequest = openssl_csr_new(['commonName' => 'SitePulse SMTP fixture CA'], $caKey, $options);
            $request = openssl_csr_new(['commonName' => $host], $key, $options);
            if ($caRequest === false || $request === false) {
                throw new RuntimeException('Could not generate SMTP fixture certificate requests.');
            }
            $ca = openssl_csr_sign($caRequest, null, $caKey, 2, $options + ['x509_extensions' => 'ca'], 1);
            if ($ca === false) {
                throw new RuntimeException('Could not sign the SMTP fixture CA.');
            }
            $leaf = openssl_csr_sign($request, $ca, $caKey, $variant === 'expired' ? 0 : 1, $options + ['x509_extensions' => 'server'], 2);
            if ($leaf === false || ! openssl_x509_export($ca, $caPem) || ! openssl_x509_export($leaf, $certPem)
                || ! openssl_pkey_export($key, $keyPem, null, $options)) {
                throw new RuntimeException('Could not export SMTP fixture certificate material.');
            }
            if (file_put_contents($fixture->caPath(), $caPem) === false || file_put_contents($fixture->bundlePath(), $certPem.$keyPem) === false) {
                throw new RuntimeException('Could not store SMTP fixture certificate material.');
            }

            if ($variant === 'expired') {
                $validUntil = openssl_x509_parse($leaf)['validTo_time_t'];
                while (time() <= $validUntil) {
                    usleep(50_000);
                }
            }

            return $fixture;
        } catch (\Throwable $error) {
            $fixture->remove();
            throw $error;
        }
    }

    public function caPath(): string
    {
        return $this->directory.'/ca.pem';
    }

    public function bundlePath(): string
    {
        return $this->directory.'/server.pem';
    }

    public function remove(): void
    {
        foreach ([$this->caPath(), $this->bundlePath(), $this->directory.'/openssl.cnf'] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        rmdir($this->directory);
    }
}
