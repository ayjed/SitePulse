<?php

use App\Support\Dashboard\DetailCursor;
use Illuminate\Pagination\Cursor;

test('issue returns null for a null cursor', function () {
    expect(DetailCursor::issue(null, 'checks:1'))->toBeNull();
});

test('issue and accept round-trip a valid canonical cursor within the asOf boundary', function () {
    $cursor = new Cursor(['checked_at' => '2026-12-01 12:00:00', 'id' => 15], true);
    $token = DetailCursor::issue($cursor, 'checks:1');

    expect($token)->toBeString()
        ->and(DetailCursor::accept($token, 'checked_at', '2026-12-01 12:00:00', 'checks:1'))
        ->toBe($cursor->encode());
});

test('accept rejects cursor tokens signed for a different scope', function () {
    $cursor = new Cursor(['checked_at' => '2026-12-01 12:00:00', 'id' => 15], true);
    $token = DetailCursor::issue($cursor, 'checks:1');

    expect(DetailCursor::accept($token, 'checked_at', '2026-12-01 12:00:00', 'checks:2'))->toBe('')
        ->and(DetailCursor::accept($token, 'checked_at', '2026-12-01 12:00:00', 'incidents:1'))->toBe('');
});

test('accept rejects tampered signatures and payloads', function () {
    $cursor = new Cursor(['checked_at' => '2026-12-01 12:00:00', 'id' => 15], true);
    $token = (string) DetailCursor::issue($cursor, 'checks:1');
    [$payload, $sig] = explode('.', $token, 2);

    $flippedSig = ($sig[0] === 'a' ? 'b' : 'a').substr($sig, 1);
    $tamperedPayload = (new Cursor(['checked_at' => '2026-12-01 12:00:00', 'id' => 16], true))->encode();

    expect(DetailCursor::accept("{$payload}.{$flippedSig}", 'checked_at', '2026-12-01 12:00:00', 'checks:1'))->toBe('')
        ->and(DetailCursor::accept("{$tamperedPayload}.{$sig}", 'checked_at', '2026-12-01 12:00:00', 'checks:1'))->toBe('');
});

test('accept rejects non-strings, oversized tokens, and malformed formats', function (mixed $token) {
    expect(DetailCursor::accept($token, 'checked_at', '2026-12-01 12:00:00', 'checks:1'))->toBe('');
})->with([
    'null' => [null],
    'array' => [['token']],
    'integer' => [123],
    'empty string' => [''],
    'missing signature' => ['eyJjaGVja2VkX2F0IjoiMjAyNi0xMi0wMSAxMjowMDowMCJ9'],
    'uppercase hex signature' => ['abc.'.str_repeat('A', 64)],
    'oversized token' => [str_repeat('a', 128).'.'.str_repeat('0', 64)],
]);

test('accept rejects timestamps after asOf and invalid calendar dates', function (string $time) {
    $cursor = new Cursor(['checked_at' => $time, 'id' => 1], true);
    $token = DetailCursor::issue($cursor, 'checks:1');

    expect(DetailCursor::accept($token, 'checked_at', '2026-12-01 12:00:00', 'checks:1'))->toBe('');
})->with([
    'future timestamp' => ['2026-12-01 12:00:01'],
    'invalid calendar date' => ['2026-02-30 12:00:00'],
    'wrong date format' => ['2026-12-01T12:00:00Z'],
]);

test('accept rejects invalid id, wrong column name, extra fields, and non-boolean direction', function (array $params, bool $direction) {
    $encoded = rtrim(strtr(base64_encode((string) json_encode(array_merge($params, ['_pointsToNextItems' => $direction]))), '+/', '-_'), '=');
    $sig = hash_hmac('sha256', "sitepulse:monitor-detail|checks:1|{$encoded}", app('encrypter')->getKey());

    expect(DetailCursor::accept("{$encoded}.{$sig}", 'checked_at', '2026-12-01 12:00:00', 'checks:1'))->toBe('');
})->with([
    'zero id' => [['checked_at' => '2026-12-01 12:00:00', 'id' => 0], true],
    'negative id' => [['checked_at' => '2026-12-01 12:00:00', 'id' => -5], true],
    'string id' => [['checked_at' => '2026-12-01 12:00:00', 'id' => '1'], true],
    'wrong column' => [['started_at' => '2026-12-01 12:00:00', 'id' => 1], true],
    'extra field' => [['checked_at' => '2026-12-01 12:00:00', 'id' => 1, 'extra' => 1], true],
]);

test('accept rejects non-canonical key order even when properly signed', function () {
    $payload = json_encode([
        'id' => 15,
        'checked_at' => '2026-12-01 12:00:00',
        '_pointsToNextItems' => true,
    ]);
    $encoded = rtrim(strtr(base64_encode((string) $payload), '+/', '-_'), '=');
    $sig = hash_hmac('sha256', "sitepulse:monitor-detail|checks:1|{$encoded}", app('encrypter')->getKey());

    expect(DetailCursor::accept("{$encoded}.{$sig}", 'checked_at', '2026-12-01 12:00:00', 'checks:1'))->toBe('');
});
