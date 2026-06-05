<?php

namespace Larascope\Agent\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Larascope\Agent\Support\LogReader;
use Larascope\Agent\Support\Payload;

class LogsController
{
    public function __invoke(Request $request): JsonResponse
    {
        $level = $request->query('level');
        $limit = (int) $request->query('limit', 100);
        $limit = max(1, min($limit, 1000));
        $offset = max(0, (int) $request->query('offset', 0));

        $files = $this->availableFiles();
        $requested = (string) $request->query('file', 'laravel');
        $glob = $files[$requested]['path'] ?? null;

        $entries = LogReader::recent($limit, is_string($level) ? $level : null, $glob, $offset);

        $errorCount = count(array_filter(
            $entries,
            fn (array $e): bool => in_array($e['level'], ['error', 'critical', 'alert', 'emergency'], true),
        ));

        return Payload::make([
            'file' => $requested,
            'available_files' => array_values(array_map(
                fn (array $f, string $name): array => ['name' => $name, 'label' => $f['label']],
                $files,
                array_keys($files),
            )),
            'level_filter' => $level,
            'offset' => $offset,
            'count' => count($entries),
            'error_count' => $errorCount,
            'entries' => $entries,
        ]);
    }

    /**
     * @return array<string, array{label: string, path: string|null}>
     */
    protected function availableFiles(): array
    {
        $files = ['laravel' => ['label' => 'Laravel', 'path' => null]];

        foreach ((array) config('larascope.logs.files', []) as $entry) {
            if (! isset($entry['name'], $entry['path'])) {
                continue;
            }
            $files[(string) $entry['name']] = [
                'label' => (string) ($entry['label'] ?? $entry['name']),
                'path' => (string) $entry['path'],
            ];
        }

        return $files;
    }
}
