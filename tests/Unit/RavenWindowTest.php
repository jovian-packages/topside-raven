<?php

use Psr\Log\AbstractLogger;
use Voyager\Config\Repository;
use Voyager\Core\RenderedInstance;
use Surface\Contracts\Windowing\WindowOptions;
use Surface\Contracts\Windowing\MixedFunctionWindow;
use Surface\Contracts\Windowing\StateMachines\ProvisioningStatus;
use Jovian\UIToolkits\Raven\Windowing\RavenWindow;
use Jovian\UIToolkits\Raven\Windowing\RavenWindowBridge;

/*
 * One real window in the whole file: one test stages it and asserts everything on it. The other tests
 * hand out windows without making one, or are refused before one is made.
 */

/**
 * An online bridge over an application holding only config and a logger that keeps what it is given.
 */
function onlineRavenBridge(): RavenWindowBridge
{
    $app = new RenderedInstance(dirname(__DIR__, 2));
    $app->registerInstance('config', new Repository(['ui-toolkits' => ['libraries' => ['raven' => ['r_init' => ['backend' => 'default']]]]]));
    $app->registerInstance('log', new class extends AbstractLogger {
        public array $records = [];

        public function log($level, string|Stringable $message, array $context = []): void
        {
            $this->records[] = ['level' => $level, 'message' => (string) $message, 'context' => $context];
        }
    });

    $bridge = new RavenWindowBridge($app);
    $bridge->bringOnline();

    return test()->bridge = $bridge;
}

/**
 * The library's own window behind one of the package's windows.
 */
function ravenNative(RavenWindow $window): mixed
{
    return (fn() => $this->window)->call($window);
}

afterEach(function () {
    $this->bridge->window('main')->close();
    $this->bridge->takeOffline();
});

it('hands out an unprovisioned mixed function window', function() {
    $window = onlineRavenBridge()->window('main');

    expect($window)->toBeInstanceOf(RavenWindow::class)
        ->and($window)->toBeInstanceOf(MixedFunctionWindow::class)
        ->and($window->name)->toBe('main')
        ->and($window->status())->toBe(ProvisioningStatus::UNPROVISIONED);
});

it('hands out the same window for the same name', function() {
    $bridge = onlineRavenBridge();

    expect($bridge->window('main'))->toBe($bridge->window('main'))
        ->and($bridge->window('main'))->not->toBe($bridge->window('second'));
});

it('stages one window, keeps it staged when asked to stage or open it again, and closes it', function() {
    $bridge = onlineRavenBridge();
    $window = $bridge->window('main');

    expect($window->stage(new WindowOptions(title: 'staged by test', width: 320, height: 240)))->toBe($window)
        ->and($window->status())->toBe(ProvisioningStatus::STAGED);

    $native = ravenNative($window);

    Rwindow_get_size($native, $width, $height);

    expect((bool) Rwindow_is_valid($native))->toBeTrue()
        ->and(Rwindow_get_title($native))->toBe('staged by test')
        ->and([$width, $height])->toBe([320, 240]);

    expect($window->open())->toBeFalse()
        ->and($window->stage()->status())->toBe(ProvisioningStatus::STAGED)
        ->and(ravenNative($window))->toBe($native)
        ->and($bridge->takeOffline())->toBeFalse()
        ->and($bridge->online())->toBeTrue();

    expect($window->close())->toBe($window)
        ->and($window->status())->toBe(ProvisioningStatus::UNPROVISIONED)
        ->and(ravenNative($window))->toBe(0)
        ->and(!Rwindow_is_valid($native))->toBeTrue()
        ->and($bridge->takeOffline())->toBeTrue();
});

it('refuses a size that is not positive', function() {
    $window = onlineRavenBridge()->window('main');

    expect($window->stage(new WindowOptions(width: 0))->status())->toBe(ProvisioningStatus::UNPROVISIONED)
        ->and($window->open(new WindowOptions(height: -1)))->toBeFalse()
        ->and($window->status())->toBe(ProvisioningStatus::UNPROVISIONED)
        ->and(ravenNative($window))->toBe(0);
});

it('refuses to stage or open a window while the library is offline', function() {
    $bridge = onlineRavenBridge();
    $bridge->takeOffline();
    $window = $bridge->window('main');

    expect($window->stage()->status())->toBe(ProvisioningStatus::UNPROVISIONED)
        ->and($window->open())->toBeFalse()
        ->and($window->status())->toBe(ProvisioningStatus::UNPROVISIONED)
        ->and(ravenNative($window))->toBe(0);
});
