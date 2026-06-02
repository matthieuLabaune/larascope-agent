<?php

namespace Larascope\Agent\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Larascope\Agent\Support\LogReader;
use Larascope\Agent\Support\Payload;

class SecurityController
{
    public function __invoke(): JsonResponse
    {
        $incidents = [];
        $checks = [];

        $isProduction = app()->environment('production');
        $debug = (bool) config('app.debug');
        $appUrl = (string) config('app.url');
        $appKey = (string) config('app.key');

        $checks['app_debug'] = $debug;
        if ($isProduction && $debug) {
            $incidents[] = Payload::incident('debug-in-prod', 'critical', 'APP_DEBUG activé en production', 'Expose les traces et variables sensibles.');
        }

        $checks['app_key_set'] = $appKey !== '';
        if ($appKey === '') {
            $incidents[] = Payload::incident('missing-app-key', 'critical', 'APP_KEY manquante', 'Le chiffrement Laravel est cassé sans clé.');
        }

        $envExposed = is_file(public_path('.env'));
        $checks['env_file_exposed'] = $envExposed;
        if ($envExposed) {
            $incidents[] = Payload::incident('env-exposed', 'critical', 'Fichier .env exposé publiquement', 'public/.env est accessible.');
        }

        $usesHttps = str_starts_with(strtolower($appUrl), 'https://');
        $checks['app_url_https'] = $usesHttps;
        if ($isProduction && ! $usesHttps && $appUrl !== '') {
            $incidents[] = Payload::incident('no-https', 'warning', 'APP_URL non HTTPS en production', $appUrl);
        }

        $secureCookies = (bool) config('session.secure');
        $checks['secure_session_cookie'] = $secureCookies;
        if ($isProduction && ! $secureCookies) {
            $incidents[] = Payload::incident('insecure-cookie', 'warning', 'Cookie de session non sécurisé', 'session.secure devrait être true en production.');
        }

        $storageWritable = is_writable(storage_path());
        $checks['storage_writable'] = $storageWritable;
        if (! $storageWritable) {
            $incidents[] = Payload::incident('storage-not-writable', 'critical', 'storage/ non inscriptible', 'L\'application ne peut pas écrire ses logs/caches.');
        }

        $failedLogins = $this->failedLoginSpike();
        $checks['no_failed_login_spike'] = $failedLogins < (int) config('larascope.thresholds.failed_login_spike', 10);
        if (! $checks['no_failed_login_spike']) {
            $incidents[] = Payload::incident(
                'failed-login-spike',
                'critical',
                'Pic de connexions échouées',
                $failedLogins.' échecs récents dans les logs — possible attaque par force brute.',
            );
        }

        return Payload::make([
            'environment' => app()->environment(),
            'checks' => $checks,
            'failed_logins_recent' => $failedLogins,
            'score' => $this->score($checks, $isProduction),
        ], $incidents);
    }

    protected function failedLoginSpike(): int
    {
        $count = 0;
        foreach (LogReader::recent(200) as $entry) {
            $msg = strtolower($entry['message'] ?? '');
            if (str_contains($msg, 'failed to authenticate')
                || str_contains($msg, 'authentication failed')
                || str_contains($msg, 'invalid credentials')
                || str_contains($msg, 'login failed')) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * @param  array<string, bool>  $checks
     */
    protected function score(array $checks, bool $isProduction): int
    {
        $passed = 0;
        $total = 0;

        $expectations = [
            'app_debug' => false,
            'app_key_set' => true,
            'env_file_exposed' => false,
            'app_url_https' => $isProduction,
            'secure_session_cookie' => $isProduction,
            'storage_writable' => true,
            'no_failed_login_spike' => true,
        ];

        foreach ($expectations as $key => $expected) {
            if (! array_key_exists($key, $checks)) {
                continue;
            }
            $total++;
            if ($checks[$key] === $expected) {
                $passed++;
            }
        }

        return $total === 0 ? 100 : (int) round($passed / $total * 100);
    }
}
