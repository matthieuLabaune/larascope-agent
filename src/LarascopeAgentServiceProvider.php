<?php

namespace Larascope\Agent;

use Illuminate\Support\Facades\Route;
use Larascope\Agent\Console\GenerateTokenCommand;
use Larascope\Agent\Http\Controllers\CapabilitiesController;
use Larascope\Agent\Http\Controllers\ConnectionsController;
use Larascope\Agent\Http\Controllers\HealthController;
use Larascope\Agent\Http\Controllers\LogsController;
use Larascope\Agent\Http\Controllers\PulseController;
use Larascope\Agent\Http\Controllers\SecurityController;
use Larascope\Agent\Http\Controllers\StatsController;
use Larascope\Agent\Http\Middleware\LarascopeToken;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class LarascopeAgentServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('larascope-agent')
            ->hasConfigFile('larascope')
            ->hasCommand(GenerateTokenCommand::class);
    }

    public function packageBooted(): void
    {
        if (! config('larascope.enabled', true)) {
            return;
        }

        Route::group([
            'prefix' => config('larascope.prefix', 'larascope'),
            'middleware' => array_merge(
                (array) config('larascope.middleware', ['api']),
                ['throttle:'.config('larascope.rate_limit', '60,1')],
                [LarascopeToken::class],
            ),
        ], function (): void {
            Route::get('capabilities', CapabilitiesController::class)->name('larascope.capabilities');
            Route::get('health', HealthController::class)->name('larascope.health');
            Route::get('pulse', PulseController::class)->name('larascope.pulse');
            Route::get('stats', StatsController::class)->name('larascope.stats');
            Route::get('connections', ConnectionsController::class)->name('larascope.connections');
            Route::get('logs', LogsController::class)->name('larascope.logs');
            Route::get('security', SecurityController::class)->name('larascope.security');
        });
    }
}
