<?php

namespace Larascope\Agent\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Larascope\Agent\Support\Capabilities;
use Larascope\Agent\Support\Payload;

class CapabilitiesController
{
    public function __invoke(): JsonResponse
    {
        return Payload::make(Capabilities::detect());
    }
}
