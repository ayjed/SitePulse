<?php

use App\Support\SafeHttp\BoundedBodyBuffer;

test('defaults to 512000 byte limit with empty buffer state', function () {
    $buffer = new BoundedBodyBuffer;

    expect($buffer->maxBytes)->toBe(512000)
        ->and($buffer->contents())->toBe('')
        ->and($buffer->storedBytes())->toBe(0)
        ->and($buffer->totalBytesSeen())->toBe(0)
        ->and($buffer->isTruncated())->toBeFalse();
});

test('rejects negative maximum buffer sizes', function () {
    expect(fn () => new BoundedBodyBuffer(-1))->toThrow(InvalidArgumentException::class);
    expect(fn () => new BoundedBodyBuffer(-512))->toThrow(InvalidArgumentException::class);
});

test('empty chunks return zero without marking the buffer truncated', function () {
    $buffer = new BoundedBodyBuffer(16);

    expect($buffer->append(''))->toBe(0)
        ->and($buffer->contents())->toBe('')
        ->and($buffer->storedBytes())->toBe(0)
        ->and($buffer->totalBytesSeen())->toBe(0)
        ->and($buffer->isTruncated())->toBeFalse();
});

test('accumulates sequential chunks up to the exact boundary without truncating', function () {
    $buffer = new BoundedBodyBuffer(10);

    expect($buffer->append('abcd'))->toBe(4)
        ->and($buffer->append('ef'))->toBe(2)
        ->and($buffer->append('ghij'))->toBe(4)
        ->and($buffer->contents())->toBe('abcdefghij')
        ->and($buffer->storedBytes())->toBe(10)
        ->and($buffer->totalBytesSeen())->toBe(10)
        ->and($buffer->isTruncated())->toBeFalse();
});

test('truncates partial overflowing chunk, aborts transfer, and tracks total bytes seen on later chunks', function () {
    $buffer = new BoundedBodyBuffer(8);

    expect($buffer->append('12345'))->toBe(5)
        ->and($buffer->append('67890123'))->toBe(0)
        ->and($buffer->isTruncated())->toBeTrue()
        ->and($buffer->contents())->toBe('12345678')
        ->and($buffer->storedBytes())->toBe(8)
        ->and($buffer->totalBytesSeen())->toBe(13);

    expect($buffer->append('extra'))->toBe(0)
        ->and($buffer->append(''))->toBe(0)
        ->and($buffer->contents())->toBe('12345678')
        ->and($buffer->storedBytes())->toBe(8)
        ->and($buffer->totalBytesSeen())->toBe(18)
        ->and($buffer->isTruncated())->toBeTrue();
});

test('zero-byte buffer accepts empty chunks and immediately aborts on any payload byte', function () {
    $buffer = new BoundedBodyBuffer(0);

    expect($buffer->append(''))->toBe(0)
        ->and($buffer->isTruncated())->toBeFalse()
        ->and($buffer->append('a'))->toBe(0)
        ->and($buffer->contents())->toBe('')
        ->and($buffer->storedBytes())->toBe(0)
        ->and($buffer->totalBytesSeen())->toBe(1)
        ->and($buffer->isTruncated())->toBeTrue();
});

test('truncating immediately after hitting exact limit marks buffer truncated without losing stored bytes', function () {
    $buffer = new BoundedBodyBuffer(4);

    expect($buffer->append('test'))->toBe(4)
        ->and($buffer->isTruncated())->toBeFalse()
        ->and($buffer->append('!'))->toBe(0)
        ->and($buffer->contents())->toBe('test')
        ->and($buffer->storedBytes())->toBe(4)
        ->and($buffer->totalBytesSeen())->toBe(5)
        ->and($buffer->isTruncated())->toBeTrue();
});

test('handles arbitrary binary bytes accurately using byte length rather than character count', function () {
    $buffer = new BoundedBodyBuffer(5);
    $multibyte = "\xC3\xA9\xC3\xA9\xC3\xA9"; // 3 UTF-8 characters, 6 raw bytes

    expect($buffer->append($multibyte))->toBe(0)
        ->and($buffer->storedBytes())->toBe(5)
        ->and($buffer->totalBytesSeen())->toBe(6)
        ->and(strlen($buffer->contents()))->toBe(5)
        ->and($buffer->isTruncated())->toBeTrue();
});
