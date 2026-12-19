<?php

declare(strict_types=1);

namespace Xumaflux\Silverleaf;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\ServiceProvider;

class SilverleafServiceProvider extends ServiceProvider
{
    /**
     * All the singletons that should be registered.
     *
     * @var list<class-string>
     */
    public $singletons = [
        SilverleafLogger::class,
    ];

    /**
     * Bootstrap services.
     *
     * @return void
     * @throws \Illuminate\Contracts\Container\BindingResolutionException
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/silverleaf.php' => $this->app->configPath('silverleaf.php'),
            ]);
        }

        if (Config::boolean('silverleaf.enabled', false)) {
            $this->app->make(SilverleafLogger::class)->subscribeEvent();
        }
    }

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/silverleaf.php', 'silverleaf');
    }
}
