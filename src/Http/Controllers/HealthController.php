<?php

namespace Larascope\Agent\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Larascope\Agent\Support\Payload;
use Throwable;

class HealthController
{
    public function __invoke(): JsonResponse
    {
        $incidents = [];

        $database = $this->checkDatabase();
        if (! $database['up']) {
            $incidents[] = Payload::incident('db-down', 'critical', 'Base de données injoignable', $database['error'] ?? '');
        }

        $cache = $this->checkCache();
        if (! $cache['up']) {
            $incidents[] = Payload::incident('cache-down', 'warning', 'Cache injoignable', $cache['error'] ?? '');
        }

        $disk = $this->checkDisk();
        if ($disk['used_percent'] !== null) {
            $critical = config('larascope.thresholds.disk_critical_percent', 95);
            $warning = config('larascope.thresholds.disk_warning_percent', 85);
            if ($disk['used_percent'] >= $critical) {
                $incidents[] = Payload::incident('disk-critical', 'critical', 'Espace disque critique', $disk['used_percent'].'% utilisé');
            } elseif ($disk['used_percent'] >= $warning) {
                $incidents[] = Payload::incident('disk-warning', 'warning', 'Espace disque faible', $disk['used_percent'].'% utilisé');
            }
        }

        return Payload::make([
            'environment' => app()->environment(),
            'laravel_version' => app()->version(),
            'php_version' => PHP_VERSION,
            'database' => $database,
            'cache' => $cache,
            'disk' => $disk,
        ], $incidents);
    }

    /**
     * @return array{up: bool, driver?: string, error?: string}
     */
    protected function checkDatabase(): array
    {
        try {
            DB::connection()->getPdo();
            DB::connection()->select('select 1');

            return ['up' => true, 'driver' => DB::connection()->getDriverName()];
        } catch (Throwable $e) {
            // Generic class name only — raw DB messages embed DSN / user / host.
            return ['up' => false, 'error' => class_basename($e)];
        }
    }

    /**
     * @return array{up: bool, error?: string}
     */
    protected function checkCache(): array
    {
        try {
            Cache::put('larascope:ping', '1', 5);

            return ['up' => Cache::get('larascope:ping') === '1'];
        } catch (Throwable $e) {
            return ['up' => false, 'error' => class_basename($e)];
        }
    }

    /**
     * @return array{used_percent: float|null, free_bytes: int|null, total_bytes: int|null}
     */
    protected function checkDisk(): array
    {
        $path = storage_path();
        $free = @disk_free_space($path);
        $total = @disk_total_space($path);

        if ($free === false || $total === false || ! $total) {
            return ['used_percent' => null, 'free_bytes' => null, 'total_bytes' => null];
        }

        return [
            'used_percent' => round((1 - $free / $total) * 100, 1),
            'free_bytes' => (int) $free,
            'total_bytes' => (int) $total,
        ];
    }
}
