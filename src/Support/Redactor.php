<?php

namespace Larascope\Agent\Support;

class Redactor
{
    private const MASK = '«redacted»';

    /**
     * Mask secrets in a string before it is transmitted off the server.
     */
    public static function scrub(?string $text): string
    {
        $text = (string) $text;

        if ($text === '' || ! config('larascope.redact.enabled', true)) {
            return $text;
        }

        $patterns = self::patterns();

        if (config('larascope.redact.mask_emails', false)) {
            $patterns[] = '/[\w.+-]+@[\w-]+\.[\w.-]{2,}/';
        }

        foreach (array_merge($patterns, (array) config('larascope.redact.patterns', [])) as $pattern) {
            $replaced = preg_replace($pattern, self::MASK, $text);
            if (is_string($replaced)) {
                $text = $replaced;
            }
        }

        return $text;
    }

    /**
     * @return array<int, string>
     */
    private static function patterns(): array
    {
        return [
            // Bearer / Basic tokens (run first so "Authorization: Bearer <tok>" is fully masked)
            '/\b(?:Bearer|Basic)\s+\K[A-Za-z0-9._\-\/+=]{8,}/i',
            // key = value / "key": "value" for sensitive keys (value masked, key kept)
            '/(?:password|passwd|pwd|secret|token|api[_-]?key|apikey|authorization|access[_-]?key|client[_-]?secret|private[_-]?key|app[_-]?key|db[_-]?password)["\']?\s*[=:]\s*["\']?\K[^\s"\',&}\]]+/i',
            // AWS access key id
            '/\bAKIA[0-9A-Z]{16}\b/',
            // Laravel app key
            '/\bbase64:[A-Za-z0-9+\/=]{30,}/',
            // JWT (header.payload.signature)
            '/\beyJ[A-Za-z0-9_\-]+\.[A-Za-z0-9_\-]+\.[A-Za-z0-9_\-]+/',
            // Stripe / common prefixed provider keys
            '/\b(?:sk|rk|pk)_(?:live|test)_[A-Za-z0-9]{10,}/',
            // GitHub tokens
            '/\bgh[posru]_[A-Za-z0-9]{20,}/',
            // Slack tokens
            '/\bxox[baprs]-[A-Za-z0-9-]{10,}/',
            // Google API keys
            '/\bAIza[0-9A-Za-z_\-]{20,}/',
        ];
    }
}
