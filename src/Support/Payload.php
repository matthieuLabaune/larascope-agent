<?php

namespace Larascope\Agent\Support;

use Illuminate\Http\JsonResponse;

class Payload
{
    /**
     * Build the standard Larascope response envelope.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array{id: string, severity: string, title: string, detail?: string}>  $incidents
     */
    public static function make(array $data, array $incidents = []): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'generated_at' => now()->toIso8601String(),
            'data' => $data,
            'incidents' => array_values($incidents),
        ]);
    }

    /**
     * @return array{id: string, severity: string, title: string, detail: string}
     */
    public static function incident(string $id, string $severity, string $title, string $detail = ''): array
    {
        return [
            'id' => $id,
            'severity' => $severity,
            'title' => $title,
            'detail' => $detail,
        ];
    }
}
