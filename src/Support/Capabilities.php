<?php

namespace Larascope\Agent\Support;

use Composer\InstalledVersions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class Capabilities
{
    /**
     * Packages worth surfacing in the mobile app, in display order.
     *
     * @var array<int, string>
     */
    protected const WATCHED = [
        'laravel/pulse',
        'laravel/telescope',
        'laravel/horizon',
        'laravel/reverb',
        'laravel/sanctum',
        'laravel/fortify',
        'laravel/scout',
        'laravel/nightwatch',
        'spatie/laravel-health',
        'sentry/sentry-laravel',
        'filament/filament',
        'livewire/livewire',
        'inertiajs/inertia-laravel',
    ];

    /**
     * Detect what the monitored app exposes. Package detection is
     * DB-independent (via Composer), so it works even when the database
     * is unreachable.
     *
     * @return array<string, mixed>
     */
    public static function detect(): array
    {
        $packages = self::installedPackages();

        return [
            'laravel_version' => app()->version(),
            'php_version' => PHP_VERSION,
            'environment' => app()->environment(),
            'features' => [
                'health' => true,
                'logs' => true,
                'security' => true,
                'stats' => true,
                'pulse' => isset($packages['laravel/pulse']),
                'telescope' => isset($packages['laravel/telescope']),
                'horizon' => isset($packages['laravel/horizon']),
                'connections' => IpAggregator::resolveLog() !== null,
                'spatie_health' => isset($packages['spatie/laravel-health']),
            ],
            'packages' => $packages,
            'drivers' => [
                'database' => config('database.default'),
                'queue' => config('queue.default'),
                'cache' => config('cache.default'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function installedPackages(): array
    {
        $packages = [];

        foreach (self::WATCHED as $package) {
            try {
                if (InstalledVersions::isInstalled($package)) {
                    $packages[$package] = (string) InstalledVersions::getPrettyVersion($package);
                }
            } catch (Throwable) {
                // composer runtime metadata unavailable for this package
            }
        }

        return $packages;
    }

    public static function hasPulse(): bool
    {
        if (! InstalledVersions::isInstalled('laravel/pulse')) {
            return false;
        }

        // Pulse may live on its own database connection.
        $connection = config('pulse.storage.database.connection') ?: null;

        return self::tableExists('pulse_entries', $connection);
    }

    public static function tableExists(string $table, ?string $connection = null): bool
    {
        try {
            return Schema::connection($connection)->hasTable($table);
        } catch (Throwable) {
            return false;
        }
    }

    public static function databaseUp(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
