<?php

use App\Exceptions\BlockedDestinationException;
use App\Support\SafeHttp\CanonicalUrlValidator;
use App\Support\SafeHttp\IpAddressPolicy;

test('IpAddressPolicy rejects whitespace, empty, malformed, out-of-range, bracketed, and zoned IP inputs', function (string $input) {
    $policy = new IpAddressPolicy;

    expect($policy->normalizeIp($input))->toBeNull()
        ->and($policy->isBlocked($input))->toBeTrue();
})->with([
    'empty string' => '',
    'leading space' => ' 8.8.8.8',
    'trailing space' => '8.8.8.8 ',
    'ipv4 octet overflow' => '256.1.1.1',
    'bracketed public ipv6' => '[2606:4700:4700::1111]',
    'zoned ipv6' => 'fe80::1%eth0',
    'non-ip hostname' => 'example.com',
]);

test('IpAddressPolicy compresses expanded public IPv6 and rejects IPv4-mapped public IPv6 addresses', function () {
    $policy = new IpAddressPolicy;

    expect($policy->normalizeIp('2606:4700:4700:0000:0000:0000:0000:1111'))->toBe('2606:4700:4700::1111')
        ->and($policy->assertAllowed('2606:4700:4700:0000:0000:0000:0000:1111'))->toBe('2606:4700:4700::1111')
        ->and($policy->isBlocked('::ffff:8.8.8.8'))->toBeTrue();
});

test('IpAddressPolicy allows public IPv4 boundary neighbors around 10/8 and 192.168/16', function (string $ip) {
    $policy = new IpAddressPolicy;

    expect($policy->isBlocked($ip))->toBeFalse()
        ->and($policy->assertAllowed($ip))->toBe($ip);
})->with([
    'below 10.0.0.0/8' => '9.255.255.255',
    'above 10.255.255.255' => '11.0.0.0',
    'below 192.168.0.0/16' => '192.167.255.255',
    'above 192.168.255.255' => '192.169.0.0',
]);

test('CanonicalUrlValidator enforces MAX_URL_LENGTH boundary and rejects control characters', function () {
    $validator = new CanonicalUrlValidator;

    $prefix = 'https://example.com/';
    $maxValid = $prefix.str_repeat('a', CanonicalUrlValidator::MAX_URL_LENGTH - strlen($prefix));
    $tooLong = $maxValid.'a';

    expect($validator->validate($maxValid)->url)->toBe($maxValid)
        ->and(fn () => $validator->validate($tooLong))->toThrow(BlockedDestinationException::class)
        ->and(fn () => $validator->validate("https://example.com/\x00health"))->toThrow(BlockedDestinationException::class)
        ->and(fn () => $validator->validate('https://example.com/a b'))->toThrow(BlockedDestinationException::class)
        ->and(fn () => $validator->validate("https://example.com/\x7F"))->toThrow(BlockedDestinationException::class);
});

test('CanonicalUrlValidator strips default ports, preserves cross-scheme ports, strips fragments, and normalizes IPv6', function () {
    $validator = new CanonicalUrlValidator;

    expect($validator->validate('http://example.com:80/health#top')->url)->toBe('http://example.com/health')
        ->and($validator->validate('https://example.com:443?ok=1#section')->url)->toBe('https://example.com/?ok=1')
        ->and($validator->validate('http://example.com:443/health')->url)->toBe('http://example.com:443/health')
        ->and($validator->validate('https://example.com:80/health')->url)->toBe('https://example.com:80/health')
        ->and($validator->validate('http://[2606:4700:4700:0:0:0:0:1111]:8080/health')->url)
        ->toBe('http://[2606:4700:4700::1111]:8080/health')
        ->and(fn () => $validator->validate('http://[2606:4700:4700::1111/health'))
        ->toThrow(BlockedDestinationException::class);
});

test('CanonicalUrlValidator resolves redirect edge cases safely', function () {
    $validator = new CanonicalUrlValidator;
    $current = $validator->validate('https://example.com/dir/sub/page?x=1');

    expect($validator->resolveRedirectTarget($current, '#frag'))->toBe('https://example.com/dir/sub/page?x=1')
        ->and($validator->resolveRedirectTarget($current, '?page=2'))->toBe('https://example.com/dir/sub/page?page=2')
        ->and($validator->resolveRedirectTarget($current, '../../../../root'))->toBe('https://example.com/root')
        ->and($validator->resolveRedirectTarget($current, '/ok?next=a\\b'))->toBe('https://example.com/ok?next=a\\b')
        ->and($validator->resolveRedirectTarget($current, 'gopher://example.com/1'))->toBe('gopher://example.com/1')
        ->and(fn () => $validator->resolveRedirectTarget($current, ''))->toThrow(BlockedDestinationException::class)
        ->and(fn () => $validator->resolveRedirectTarget($current, '/bad\\path?a=1'))->toThrow(BlockedDestinationException::class)
        ->and(fn () => $validator->resolveRedirectTarget($current, '/space path'))->toThrow(BlockedDestinationException::class);
});
