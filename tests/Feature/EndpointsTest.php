<?php

it('rejects requests without a valid token', function () {
    $this->getJson('/larascope/health')->assertUnauthorized();
    $this->getJson('/larascope/health', ['Authorization' => 'Bearer wrong'])->assertUnauthorized();
});

it('serves the standard envelope on every endpoint', function (string $endpoint) {
    $this->getJson("/larascope/{$endpoint}", ['Authorization' => 'Bearer test-token'])
        ->assertOk()
        ->assertJsonStructure(['ok', 'generated_at', 'data', 'incidents'])
        ->assertJsonPath('ok', true);
})->with(['capabilities', 'health', 'pulse', 'stats', 'connections', 'logs', 'security']);

it('detects no Pulse and reports the log fallback', function () {
    $this->getJson('/larascope/pulse', ['Authorization' => 'Bearer test-token'])
        ->assertOk()
        ->assertJsonPath('data.source', 'logs')
        ->assertJsonPath('data.pulse.available', false);
});

it('enforces an IP allowlist when configured', function () {
    config(['larascope.allowed_ips' => ['10.0.0.0/8']]);

    $this->getJson('/larascope/health', ['Authorization' => 'Bearer test-token'])->assertStatus(403);
});
