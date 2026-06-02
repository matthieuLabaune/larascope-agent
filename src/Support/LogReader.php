<?php

namespace Larascope\Agent\Support;

class LogReader
{
    /**
     * Parse the most recent Laravel log entries.
     *
     * @return array<int, array{timestamp: string, env: string, level: string, message: string}>
     */
    public static function recent(int $limit = 50, ?string $levelFilter = null, ?string $glob = null): array
    {
        $path = $glob !== null ? self::mostRecent($glob) : self::activeLogFile();

        if ($path === null || ! is_readable($path)) {
            return [];
        }

        $lines = self::tail($path, 4000);
        $entries = [];
        $pattern = '/^\[(?<ts>\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}[^\]]*)\]\s+(?<env>\w+)\.(?<level>\w+):\s*(?<msg>.*)$/';

        foreach ($lines as $line) {
            if (preg_match($pattern, $line, $m) === 1) {
                $entries[] = [
                    'timestamp' => $m['ts'],
                    'env' => $m['env'],
                    'level' => strtolower($m['level']),
                    'message' => Redactor::scrub(trim($m['msg'])),
                ];
            }
        }

        if ($levelFilter !== null && $levelFilter !== '') {
            $wanted = strtolower($levelFilter);
            $entries = array_values(array_filter($entries, fn (array $e): bool => $e['level'] === $wanted));
        }

        return array_slice(array_reverse($entries), 0, $limit);
    }

    /**
     * Most recently modified file matching a glob (or a literal path).
     */
    protected static function mostRecent(string $glob): ?string
    {
        $files = array_values(array_filter(glob($glob) ?: [], 'is_file'));
        if ($files === []) {
            return is_file($glob) ? $glob : null;
        }

        usort($files, fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));

        return $files[0];
    }

    /**
     * Resolve the log file to read: the single `laravel.log`, or the most
     * recently modified `laravel-*.log` when the project uses the daily channel.
     */
    protected static function activeLogFile(): ?string
    {
        $single = storage_path('logs/laravel.log');

        if (is_file($single)) {
            return $single;
        }

        $daily = glob(storage_path('logs/laravel-*.log')) ?: [];

        if ($daily === []) {
            return null;
        }

        usort($daily, fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));

        return $daily[0];
    }

    /**
     * Read the last N lines of a file without loading the whole thing.
     *
     * @return array<int, string>
     */
    protected static function tail(string $path, int $maxLines): array
    {
        $size = filesize($path);
        if ($size === false) {
            return [];
        }

        $chunk = min($size, 512 * 1024);
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return [];
        }

        fseek($handle, -$chunk, SEEK_END);
        $data = fread($handle, $chunk) ?: '';
        fclose($handle);

        $lines = preg_split('/\r?\n/', $data) ?: [];

        return array_slice($lines, -$maxLines);
    }
}
