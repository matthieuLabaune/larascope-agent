<?php

namespace Larascope\Agent\Support;

class IpAggregator
{
    /**
     * Aggregate per-IP connection/security activity from the configured access
     * log (or an auto-detected security-*.log).
     *
     * @return array{
     *     available: bool,
     *     source: string|null,
     *     total: int,
     *     distinct_ips: int,
     *     top_ips: array<int, array{ip: string, count: int}>,
     *     types: array<string, int>,
     * }
     */
    public static function summary(): array
    {
        $path = self::resolveLog();

        if ($path === null) {
            return ['available' => false, 'source' => null, 'total' => 0, 'distinct_ips' => 0, 'top_ips' => [], 'types' => []];
        }

        $lines = self::tail($path, 5000);

        $ipCounts = [];
        $types = [];
        $total = 0;

        foreach ($lines as $line) {
            $ip = self::extractIp($line);
            if ($ip === null || self::isPrivate($ip)) {
                continue;
            }

            $ipCounts[$ip] = ($ipCounts[$ip] ?? 0) + 1;
            $total++;

            if (preg_match('/Suspicious request detected:\s*([^{"\n]+)/i', $line, $m) === 1) {
                $type = trim($m[1]);
                $types[$type] = ($types[$type] ?? 0) + 1;
            }
        }

        arsort($ipCounts);
        $top = [];
        foreach (array_slice($ipCounts, 0, 10, true) as $ip => $count) {
            $top[] = ['ip' => $ip, 'count' => $count];
        }

        arsort($types);

        return [
            'available' => true,
            'source' => basename($path),
            'total' => $total,
            'distinct_ips' => count($ipCounts),
            'top_ips' => $top,
            'types' => $types,
        ];
    }

    public static function resolveLog(): ?string
    {
        $configured = config('larascope.access.log');
        if (is_string($configured) && $configured !== '') {
            $matches = glob($configured) ?: [];

            return self::mostRecent($matches);
        }

        // Auto-detect a daily security log (e.g. Spatie / custom security channel).
        $candidates = glob(storage_path('logs/security-*.log')) ?: [];

        return self::mostRecent($candidates);
    }

    /**
     * @param  array<int, string>  $files
     */
    protected static function mostRecent(array $files): ?string
    {
        $files = array_values(array_filter($files, 'is_file'));
        if ($files === []) {
            return null;
        }

        usort($files, fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));

        return $files[0];
    }

    protected static function extractIp(string $line): ?string
    {
        // JSON-embedded: "ip":"1.2.3.4" or "IP":"1.2.3.4"
        if (preg_match('/"ip"\s*:\s*"([0-9a-fA-F.:]+)"/i', $line, $m) === 1) {
            return $m[1];
        }
        // "IP 1.2.3.4 a généré" style aggregate lines
        if (preg_match('/\bIP\s+([0-9.]+)\b/', $line, $m) === 1) {
            return $m[1];
        }
        // Common access-log: leading IP
        if (preg_match('/^([0-9]{1,3}(?:\.[0-9]{1,3}){3})\b/', $line, $m) === 1) {
            return $m[1];
        }

        return null;
    }

    protected static function isPrivate(string $ip): bool
    {
        return $ip === '127.0.0.1'
            || $ip === '::1'
            || str_starts_with($ip, '10.')
            || str_starts_with($ip, '192.168.')
            || preg_match('/^172\.(1[6-9]|2\d|3[01])\./', $ip) === 1;
    }

    /**
     * @return array<int, string>
     */
    protected static function tail(string $path, int $maxLines): array
    {
        $size = filesize($path);
        if ($size === false) {
            return [];
        }

        $chunk = min($size, 1024 * 1024);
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
