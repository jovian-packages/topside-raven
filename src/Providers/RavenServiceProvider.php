<?php

namespace Jovian\UIToolkits\Raven\Providers;

use ReflectionException;
use Surface\Input\InputManager;
use Jovian\UIToolkits\Raven\Input\RavenInput;
use Voyager\Contracts\Core\FrameworkCore;
use Voyager\NutsAndBolts\ServiceProvider;
use Jovian\UIToolkits\Raven\Toolkits\RavenToolkitBridge;
use Jovian\UIToolkits\Raven\Windowing\RavenWindowBridge;

class RavenServiceProvider extends ServiceProvider
{
    /**
     * @throws ReflectionException
     */
    public function register(): void
    {
        $this->mergeConfigs();
        $this->registerSingletons();
        $this->registerInput();
    }

    public function boot(): void
    {
        $this->publishConfigs();
    }

    protected function configs(): array
    {
        $dir = dirname(__DIR__, 2).'/config';

        return array_map(fn($path) => "{$dir}/{$path}.php", [
            'windowing.libraries.raven' => 'raven',
            'ui-toolkits.libraries.raven' => 'raven',
        ]);
    }

    protected function mergeConfigs(): void
    {
        foreach ($this->configs() as $key => $path) {
            $this->mergeConfigFrom($path, $key);
        }
    }

    protected function publishConfigs(): void
    {
        $published = [];
        foreach ($this->configs() as $key => $path) {

            $published[$path] = $this->app->configPath("{$key}.php");
        }

        $this->publishes($published, 'surface-config');
    }

    /**
     * @throws ReflectionException
     */
    protected function registerSingletons(): void
    {
        $this->app->registerSingleton(RavenWindowBridge::class, fn(FrameworkCore $app) => new RavenWindowBridge($app));
        $this->app->alias(RavenWindowBridge::class, 'window-bridge:raven');

        $this->app->registerSingleton(RavenToolkitBridge::class, fn(FrameworkCore $app) => new RavenToolkitBridge($app));
        $this->app->alias(RavenToolkitBridge::class, 'toolkit-bridge:raven');
    }

    /**
     * Adds Raven's input driver to topside's manager, for the keys and mouse of Raven's windows, staged
     * or holding widgets.
     */
    protected function registerInput(): void
    {
        $this->callAfterResolving(
            InputManager::class,
            fn(InputManager $drivers) => $drivers->extend(
                'raven',
                fn(FrameworkCore $app) => new RavenInput($app->make(RavenWindowBridge::class)),
            ),
        );
    }
}
