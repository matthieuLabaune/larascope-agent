<?php

namespace Larascope\Agent\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Larascope\Agent\Support\Capabilities;
use Larascope\Agent\Support\Payload;
use Throwable;

class StatsController
{
    public function __invoke(): JsonResponse
    {
        if (! Capabilities::databaseUp()) {
            return Payload::make(['available' => false, 'reason' => 'database_unreachable', 'metrics' => []]);
        }

        $metrics = [];

        foreach ($this->configuredStats() as $stat) {
            $table = $stat['table'] ?? null;
            if (! is_string($table) || ! Capabilities::tableExists($table)) {
                continue;
            }

            $metrics[] = [
                'label' => (string) ($stat['label'] ?? ucfirst($table)),
                'value' => $this->count($table),
            ];
        }

        return Payload::make([
            'available' => true,
            'metrics' => array_values(array_filter($metrics, fn (array $m): bool => $m['value'] !== null)),
        ]);
    }

    /**
     * @return array<int, array{label?: string, table?: string}>
     */
    protected function configuredStats(): array
    {
        $configured = (array) config('larascope.stats', []);

        if (config('larascope.stats_include_users', true) && Capabilities::tableExists('users')) {
            $alreadyListed = collect($configured)->contains(fn ($s): bool => ($s['table'] ?? null) === 'users');
            if (! $alreadyListed) {
                array_unshift($configured, ['label' => 'Utilisateurs', 'table' => 'users']);
            }
        }

        return $configured;
    }

    protected function count(string $table): ?int
    {
        try {
            return (int) DB::table($table)->count();
        } catch (Throwable) {
            return null;
        }
    }
}
