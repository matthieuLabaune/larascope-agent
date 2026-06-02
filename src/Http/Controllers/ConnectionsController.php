<?php

namespace Larascope\Agent\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Larascope\Agent\Support\IpAggregator;
use Larascope\Agent\Support\Payload;

class ConnectionsController
{
    public function __invoke(): JsonResponse
    {
        $summary = IpAggregator::summary();
        $incidents = [];

        if ($summary['available']) {
            $threshold = (int) config('larascope.access.scan_threshold', 50);
            $topIp = $summary['top_ips'][0] ?? null;

            if ($topIp !== null && $topIp['count'] >= $threshold) {
                $incidents[] = Payload::incident(
                    'ip-flood-'.$topIp['ip'],
                    $topIp['count'] >= $threshold * 4 ? 'critical' : 'warning',
                    'Trafic anormal depuis '.$topIp['ip'],
                    $topIp['count'].' requêtes suspectes — possible scan/brute-force.',
                );
            }
        }

        return Payload::make($summary, $incidents);
    }
}
