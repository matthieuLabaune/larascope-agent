<?php

return [
    /*
     | Master switch. When false, the agent registers no routes at all.
     */
    'enabled' => env('LARASCOPE_ENABLED', true),

    /*
     | Bearer token required on every request. Generate with:
     | php artisan larascope:token
     */
    'token' => env('LARASCOPE_TOKEN'),

    /*
     | Route prefix and middleware applied to all agent endpoints.
     */
    'prefix' => env('LARASCOPE_PREFIX', 'larascope'),

    'middleware' => ['api'],

    /*
     | Rate limit applied to every agent endpoint, as "max,perMinutes".
     | Throttles brute-force attempts against the token. Default 60/min.
     */
    'rate_limit' => env('LARASCOPE_RATE_LIMIT', '60,1'),

    /*
     | When true, the agent refuses plaintext HTTP requests (except from
     | local/private addresses). Turn this on in production behind HTTPS.
     */
    'require_https' => env('LARASCOPE_REQUIRE_HTTPS', false),

    /*
     | Optional IP allowlist (comma-separated IPs or CIDRs). When set, only
     | these addresses may reach the agent — on top of the token. Leave empty
     | to rely on the token alone (e.g. for a mobile client on a dynamic IP).
     */
    'allowed_ips' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('LARASCOPE_ALLOWED_IPS', ''))
    ))),

    /*
     | Secret redaction. Sensitive values are masked in log lines / SQL / error
     | details BEFORE they leave the server — the same approach Sentry & co use.
     | Add your own PCRE patterns to `patterns`. Emails are masked only if
     | `mask_emails` is true.
     */
    'redact' => [
        'enabled' => env('LARASCOPE_REDACT', true),
        'mask_emails' => env('LARASCOPE_REDACT_EMAILS', false),
        'patterns' => [
            //
        ],
    ],

    /*
     | Thresholds used to derive incidents from raw metrics.
     */
    'thresholds' => [
        'slow_query_ms' => env('LARASCOPE_SLOW_QUERY_MS', 500),
        'disk_warning_percent' => 85,
        'disk_critical_percent' => 95,
        'failed_login_window_minutes' => 15,
        'failed_login_spike' => 10,
    ],

    /*
     | Application stats surfaced on the /larascope/stats endpoint. Each entry
     | counts rows of a table. `users` is auto-included when present.
     | Example:
     |   ['label' => 'Commandes', 'table' => 'orders'],
     |   ['label' => 'Liens', 'table' => 'links'],
     */
    'stats' => [
        //
    ],

    'stats_include_users' => true,

    /*
     | Extra named log files exposed via /larascope/logs?file=<name>, on top of
     | the default Laravel log. Lets you monitor only specific channels.
     | Example:
     |   ['name' => 'security', 'label' => 'Sécurité', 'path' => storage_path('logs/security-*.log')],
     */
    'logs' => [
        'files' => [
            //
        ],
    ],

    /*
     | Per-IP / connection monitoring (/larascope/connections). Points at a log
     | that records request IPs (e.g. an access log, or a security log that
     | embeds "ip":"x.x.x.x"). If null, the agent auto-detects a security-*.log.
     */
    'access' => [
        'log' => env('LARASCOPE_ACCESS_LOG'),
        'window_minutes' => env('LARASCOPE_ACCESS_WINDOW', 60),
        'scan_threshold' => env('LARASCOPE_SCAN_THRESHOLD', 50),
    ],
];
