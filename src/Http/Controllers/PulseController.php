<?php

namespace Larascope\Agent\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Larascope\Agent\Support\LogReader;
use Larascope\Agent\Support\Payload;
use Larascope\Agent\Support\PulseReader;
use Throwable;

class PulseController
{
    public function __invoke(Request $request): JsonResponse
    {
        // Window in minutes (default 1h, up to 7 days) so the app can match the
        // period the user sees in Laravel Pulse's own dashboard.
        $window = (int) $request->query('window', 60);
        $window = max(5, min($window, 10080));

        $incidents = [];

        $failedJobs = $this->failedJobs();
        if ($failedJobs > 0) {
            $incidents[] = Payload::incident(
                'failed-jobs',
                $failedJobs >= 5 ? 'critical' : 'warning',
                $failedJobs.' job(s) en échec',
                'Table failed_jobs',
            );
        }

        $pulse = PulseReader::recent($window);
        $windowLabel = $window >= 1440 ? round($window / 1440).'j' : ($window >= 60 ? round($window / 60).'h' : $window.'min');

        if ($pulse['available']) {
            $exceptionCount = $pulse['counts']['exception'] ?? 0;
            $lastException = $pulse['top']['exception'][0]['key'] ?? null;

            if ($exceptionCount > 0) {
                $incidents[] = Payload::incident(
                    'pulse-exceptions',
                    $exceptionCount >= 10 ? 'critical' : 'warning',
                    $exceptionCount.' exception(s) (Pulse, '.$windowLabel.')',
                    (string) $lastException,
                );
            }

            $slowQueries = $pulse['counts']['slow_query'] ?? 0;
            if ($slowQueries >= 10) {
                $incidents[] = Payload::incident(
                    'pulse-slow-queries',
                    'warning',
                    $slowQueries.' requête(s) lente(s) (Pulse, '.$windowLabel.')',
                    (string) ($pulse['top']['slow_query'][0]['key'] ?? ''),
                );
            }
        } else {
            $errorEntries = array_values(array_filter(
                LogReader::recent(100),
                fn (array $e): bool => in_array($e['level'], ['error', 'critical', 'alert', 'emergency'], true),
            ));
            $exceptionCount = count($errorEntries);
            $lastException = $errorEntries[0]['message'] ?? null;

            if ($exceptionCount > 0) {
                $incidents[] = Payload::incident(
                    'recent-exceptions',
                    $exceptionCount >= 10 ? 'critical' : 'warning',
                    $exceptionCount.' erreur(s) récente(s) dans les logs',
                    (string) $lastException,
                );
            }
        }

        return Payload::make([
            'source' => $pulse['available'] ? 'pulse' : 'logs',
            'failed_jobs' => $failedJobs,
            'pending_jobs' => $this->pendingJobs(),
            'recent_exception_count' => $exceptionCount,
            'last_exception' => $lastException,
            'memory_peak_mb' => round(memory_get_peak_usage(true) / 1048576, 1),
            'pulse' => $pulse,
        ], $incidents);
    }

    protected function failedJobs(): int
    {
        try {
            if (Schema::hasTable('failed_jobs')) {
                return (int) DB::table('failed_jobs')->count();
            }
        } catch (Throwable) {
            // ignore — table or connection unavailable
        }

        return 0;
    }

    protected function pendingJobs(): ?int
    {
        try {
            if (Schema::hasTable('jobs')) {
                return (int) DB::table('jobs')->count();
            }
        } catch (Throwable) {
            // ignore
        }

        return null;
    }
}
