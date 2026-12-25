<?php

use App\Exceptions\BlockedDestinationException;
use App\Support\SafeHttp\BatchCheckTarget;
use App\Support\SafeHttp\Contracts\DnsResolverInterface;
use App\Support\SafeHttp\Contracts\HttpTransportInterface;
use App\Support\SafeHttp\SafeHttpClient;
use App\Support\SafeHttp\SafeHttpFailureReason;
use App\Support\SafeHttp\TransportRequest;
use App\Support\SafeHttp\TransportResponse;

test('SafeHttpClient rejects empty or control-character User-Agent strings', function (string $userAgent) {
    expect(fn () => new SafeHttpClient(userAgent: $userAgent))
        ->toThrow(InvalidArgumentException::class);
})->with([
    'empty' => [''],
    'newline' => ["SitePulse/1.0\nInjected: bad"],
    'carriage return' => ["SitePulse/1.0\r"],
    'null byte' => ["SitePulse/1.0\0"],
]);

test('SafeHttpClient rejects out-of-bounds timeouts and unsupported HTTP methods', function () {
    $client = new SafeHttpClient;

    expect(fn () => $client->request('https://example.test', timeoutSeconds: 1))
        ->toThrow(InvalidArgumentException::class);
    expect(fn () => $client->request('https://example.test', timeoutSeconds: 16))
        ->toThrow(InvalidArgumentException::class);
    expect(fn () => $client->request('https://example.test', method: 'POST'))
        ->toThrow(InvalidArgumentException::class);
});

test('SafeHttpClient::checkBatch validates deadlines, target types, and returns empty array for empty targets', function () {
    $client = new SafeHttpClient;

    expect($client->checkBatch([]))->toBe([]);

    $target = new BatchCheckTarget(1, 'https://example.test');

    expect(fn () => $client->checkBatch([$target], softDeadlineSeconds: 0))
        ->toThrow(InvalidArgumentException::class);
    expect(fn () => $client->checkBatch([$target], softDeadlineSeconds: 10, hardDeadlineSeconds: 5))
        ->toThrow(InvalidArgumentException::class);
    expect(fn () => $client->checkBatch([$target], softDeadlineNs: 200, hardDeadlineNs: 100))
        ->toThrow(InvalidArgumentException::class);
    expect(fn () => $client->checkBatch(['not-a-target']))
        ->toThrow(InvalidArgumentException::class);
});

test('SafeHttpClient::checkBatch marks all targets as soft_deadline cancelled when soft deadline has already elapsed', function () {
    $nowNs = 1_000_000_000;
    $client = new SafeHttpClient(monotonicClockNs: static fn (): int => $nowNs);

    $targets = [
        new BatchCheckTarget(10, 'https://first.example.test'),
        new BatchCheckTarget(20, 'https://second.example.test'),
    ];

    $outcomes = $client->checkBatch(
        targets: $targets,
        softDeadlineNs: $nowNs,
        hardDeadlineNs: $nowNs + 5_000_000_000,
    );

    expect($outcomes)->toHaveCount(2)
        ->and($outcomes[0]->cancelled)->toBeTrue()
        ->and($outcomes[0]->cancellationReason)->toBe('soft_deadline')
        ->and($outcomes[0]->result)->toBeNull()
        ->and($outcomes[1]->cancelled)->toBeTrue()
        ->and($outcomes[1]->cancellationReason)->toBe('soft_deadline')
        ->and($outcomes[1]->result)->toBeNull();
});

test('SafeHttpClient truncates multibyte UTF-8 error messages and reported URLs without splitting characters', function () {
    $longSuffix = str_repeat('é', 260);

    $dns = new class implements DnsResolverInterface
    {
        public function resolve(string $hostname): array
        {
            return ['93.184.216.34'];
        }
    };

    $transport = new class($longSuffix) implements HttpTransportInterface
    {
        public function __construct(private readonly string $suffix) {}

        public function send(TransportRequest $request): TransportResponse
        {
            throw new BlockedDestinationException("Blocked {$this->suffix}");
        }
    };

    $client = new SafeHttpClient(dnsResolver: $dns, transport: $transport);

    $longUrl = 'https://example.test/'.$longSuffix;
    $result = $client->check($longUrl);

    expect($result->succeeded)->toBeFalse()
        ->and($result->failureReason)->toBe(SafeHttpFailureReason::SSRF_BLOCKED)
        ->and(mb_check_encoding((string) $result->errorMessage, 'UTF-8'))->toBeTrue()
        ->and(mb_strlen((string) $result->errorMessage, 'UTF-8'))->toBe(255)
        ->and(str_ends_with((string) $result->errorMessage, '...'))->toBeTrue()
        ->and(mb_check_encoding((string) $result->finalUrl, 'UTF-8'))->toBeTrue()
        ->and(mb_strlen((string) $result->finalUrl, 'UTF-8'))->toBe(255)
        ->and(str_ends_with((string) $result->finalUrl, '...'))->toBeTrue();
});
