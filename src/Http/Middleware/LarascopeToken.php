<?php

namespace Larascope\Agent\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

class LarascopeToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $allowed = (array) config('larascope.allowed_ips', []);
        if ($allowed !== [] && ! IpUtils::checkIp((string) $request->ip(), $allowed)) {
            return response()->json([
                'ok' => false,
                'error' => 'IP not allowed.',
            ], 403);
        }

        if (config('larascope.require_https', false) && ! $request->secure() && ! $this->isLocal($request)) {
            return response()->json([
                'ok' => false,
                'error' => 'Larascope requires HTTPS.',
            ], 403);
        }

        $expected = config('larascope.token');

        if (empty($expected)) {
            return response()->json([
                'ok' => false,
                'error' => 'Larascope token not configured on this project. Set LARASCOPE_TOKEN.',
            ], 503);
        }

        $provided = $request->bearerToken() ?? $request->header('X-Larascope-Token');

        if (! is_string($provided) || ! hash_equals($expected, $provided)) {
            return response()->json([
                'ok' => false,
                'error' => 'Invalid or missing Larascope token.',
            ], 401);
        }

        return $next($request);
    }

    protected function isLocal(Request $request): bool
    {
        // Behind a proxy the IP is the forwarded (spoofable) client address —
        // never grant the plaintext-HTTP exception in that case.
        if ($request->isFromTrustedProxy()) {
            return false;
        }

        $ip = (string) $request->ip();

        return $ip === '127.0.0.1'
            || $ip === '::1'
            || str_starts_with($ip, '10.')
            || str_starts_with($ip, '192.168.')
            || preg_match('/^172\.(1[6-9]|2\d|3[01])\./', $ip) === 1;
    }
}
