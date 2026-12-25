<?php

use App\Support\Console\CliOption;

test('CliOption::parsePositiveInt accepts positive integers and trimmed decimal strings', function (mixed $input, int $expected) {
    expect(CliOption::parsePositiveInt($input))->toBe($expected);
})->with([
    'int 1' => [1, 1],
    'int 50' => [50, 50],
    'string 1' => ['1', 1],
    'trimmed string' => [' 42 ', 42],
]);

test('CliOption::parsePositiveInt rejects zero, negative, leading-zero, non-numeric, and overflowing values', function (mixed $input) {
    expect(CliOption::parsePositiveInt($input))->toBeNull();
})->with([
    'null' => [null],
    'bool' => [true],
    'array' => [['1']],
    'empty string' => [''],
    'whitespace' => ['   '],
    'int zero' => [0],
    'negative int' => [-5],
    'string zero' => ['0'],
    'negative string' => ['-1'],
    'leading zero' => ['05'],
    'plus sign' => ['+5'],
    'decimal' => ['1.5'],
    'alphabetic' => ['abc'],
    '64-bit overflow' => ['999999999999999999999'],
]);
