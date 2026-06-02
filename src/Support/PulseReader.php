<?php

namespace Larascope\Agent\Support;

use Illuminate\Support\Facades\DB;
use Throwable;

class PulseReader
{
    /**
     * Read recent Laravel Pulse activity straight from the `pulse_entries`
     * table (raw entries kept within Pulse's retention window).
     *
     * @return array{
     *     available: bool,
     *     window_minutes: int,
     *     counts: array<string, int>,
     *     top: array<string, array<int, array{key: string, count: int, max_value: int|null}>>,
     * }
     */
    public static function recent(int $windowMinutes = 60): array
    {
        if (! Capabilities::hasPulse()) {
            return ['available' => false, 'window_minutes' => $windowMinutes, 'counts' => [], 'top' => []];
        }

        try {
            $since = now()->subMinutes($windowMinutes)->getTimestamp();

            $counts = DB::table('pulse_entries')
                ->where('timestamp', '>=', $since)
                ->selectRaw('type, count(*) as aggregate')
                ->groupBy('type')
                ->pluck('aggregate', 'type')
                ->map(fn ($v): int => (int) $v)
                ->all();

            $top = [];
            foreach (['exception', 'slow_query', 'slow_request', 'slow_job', 'slow_outgoing_request'] as $type) {
                if (($counts[$type] ?? 0) === 0) {
                    continue;
                }

                $top[$type] = DB::table('pulse_entries')
                    ->where('type', $type)
                    ->where('timestamp', '>=', $since)
                    ->selectRaw('`key`, count(*) as occurrences, max(`value`) as max_value')
                    ->groupBy('key')
                    ->orderByDesc('occurrences')
                    ->limit(5)
                    ->get()
                    ->map(fn ($row): array => [
                        'key' => self::truncate((string) $row->key),
                        'count' => (int) $row->occurrences,
                        'max_value' => $row->max_value !== null ? (int) $row->max_value : null,
                    ])
                    ->all();
            }

            return [
                'available' => true,
                'window_minutes' => $windowMinutes,
                'counts' => $counts,
                'top' => $top,
            ];
        } catch (Throwable $e) {
            return [
                'available' => false,
                'window_minutes' => $windowMinutes,
                'counts' => [],
                'top' => [],
                'error' => class_basename($e),
            ];
        }
    }

    protected static function truncate(string $value, int $length = 160): string
    {
        $value = Redactor::scrub(trim(preg_replace('/\s+/', ' ', $value) ?? $value));

        return mb_strlen($value) > $length ? mb_substr($value, 0, $length).'…' : $value;
    }
}
