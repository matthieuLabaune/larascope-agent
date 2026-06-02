<?php

namespace Larascope\Agent\Tests;

use Larascope\Agent\LarascopeAgentServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [LarascopeAgentServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('larascope.token', 'test-token');
    }
}
