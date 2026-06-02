<?php

use Larascope\Agent\Support\Redactor;

it('masks common secret formats', function (string $secret) {
    expect(Redactor::scrub("value: {$secret}"))->not->toContain($secret);
})->with([
    'DB_PASSWORD=sup3rSecret',
    '"api_key":"abcd1234efgh5678"',
    'Bearer eyJhbGciOiJIUzI1NiJ9.payloadpart.signaturepart',
    'AKIAIOSFODNN7EXAMPLE',
    'sk_live_abcdef0123456789',
    'ghp_abcdefghijklmnopqrstuvwxyz0123456789',
]);

it('leaves ordinary text untouched', function () {
    expect(Redactor::scrub('User 42 viewed /dashboard'))->toBe('User 42 viewed /dashboard');
});
