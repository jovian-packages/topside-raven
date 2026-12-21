<?php

use Psr\Log\AbstractLogger;
use Voyager\Config\Repository;
use Voyager\Core\RenderedInstance;
use Surface\Drawing\PixelSurface;
use Surface\Drawing\ShaderSurface;
use Surface\Contracts\Drawing\NativeHandleKind;
use Surface\Contracts\Windowing\WindowOptions;
use Surface\Contracts\Drawing\StateMachines\AttachmentStatus;
use Surface\Contracts\Windowing\StateMachines\ProvisioningStatus;
use Jovian\UIToolkits\Raven\Windowing\RavenWindowBridge;

/*
 * One real window in the whole file: the first test stages it and asserts everything on it. The other
 * tests are refusals, which open none.
 */

/**
 * An online bridge over an application holding only config and a logger that keeps what it is given.
 */
function surfaceRavenBridge(): RavenWindowBridge
{
    $app = new RenderedInstance(dirname(__DIR__, 2));
    $app->registerInstance('config', new Repository(['ui-toolkits' => ['libraries' => ['raven' => ['r_init' => ['backend' => 'default']]]]]));
    $app->registerInstance('log', test()->log = new class extends AbstractLogger {
        public array $records = [];

        public function log($level, string|Stringable $message, array $context = []): void
        {
            $this->records[] = (string) $message;
        }
    });

    $bridge = new RavenWindowBridge($app);
    $bridge->bringOnline();

    return test()->bridge = $bridge;
}

/**
 * The kind of handle the window system Raven is running on gives a native viewport.
 */
function ravenHandleKind(int $window): NativeHandleKind
{
    $native = new RNativeWindow();
    Rwindow_get_native_handle($window, $native);

    return match($native->system) {
        R_WINDOW_SYSTEM_COCOA => NativeHandleKind::COCOA_LAYER,
        R_WINDOW_SYSTEM_WAYLAND => NativeHandleKind::WAYLAND_SURFACE,
        default => NativeHandleKind::X11_WINDOW,
    };
}

afterEach(function () {
    $this->bridge->window('main')->close();
    $this->bridge->takeOffline();
});

it('gives a surface the handle of a native viewport that is the window\'s whole content, and detaches it at close()', function() {
    $bridge = surfaceRavenBridge();
    $surface = new ShaderSurface();
    $window = $bridge->window('main')->queueSurface($surface)->stage(new WindowOptions(width: 320, height: 240));
    $bridge->commit();

    $native = (fn() => $this->window)->call($window);
    $viewport = (fn() => $this->viewport)->call($window);
    $geometry = $surface->geometry();
    $handle = $surface->backing()->handle;

    $own = new RNativeWindow();
    Rwindow_get_native_handle($native, $own);

    expect($window->status())->toBe(ProvisioningStatus::STAGED, implode(' ', $this->log->records))
        ->and($surface->status())->toBe(AttachmentStatus::ATTACHED)
        ->and($surface->host())->toBe($window)
        ->and($window->drawable())->toBeTrue()
        ->and(Rwindow_get_content($native))->toBe($viewport)
        ->and($geometry->scale)->toBe(Rwindow_get_scale($native))
        ->and([$geometry->width, $geometry->height])->toBe([(int) round(320 * $geometry->scale), (int) round(240 * $geometry->scale)])
        ->and($geometry->format)->toBeNull()
        ->and($handle->kind)->toBe(ravenHandleKind($native))
        ->and($handle->address)->not->toBe(0)
        ->and($handle->address)->not->toBe($own->window)
        ->and($surface->backing()->memory)->toBeNull();

    $attached = $surface->generation();
    $window->close();

    expect($window->status())->toBe(ProvisioningStatus::UNPROVISIONED)
        ->and($surface->status())->toBe(AttachmentStatus::DETACHED)
        ->and($surface->generation())->toBeGreaterThan($attached)
        ->and($window->drawingSurface())->toBe($surface)
        ->and((fn() => $this->viewport)->call($window))->toBe(0);
});

it('refuses a named graphics API, having no creation switch for one, before making a window', function() {
    $bridge = surfaceRavenBridge();
    $surface = new ShaderSurface('vulkan');
    $window = $bridge->window('main')->queueSurface($surface)->stage();

    expect($window->status())->toBe(ProvisioningStatus::UNPROVISIONED)
        ->and((fn() => $this->window)->call($window))->toBe(0)
        ->and($surface->status())->toBe(AttachmentStatus::DETACHED)
        ->and($window->drawingSurface())->toBe($surface)
        ->and(implode(' ', $this->log->records))->toContain('Raven has no creation switch for [vulkan]');
});

it('refuses to open a window while a surface is queued for a stage, before making one', function() {
    $bridge = surfaceRavenBridge();
    $surface = new PixelSurface();
    $window = $bridge->window('main')->queueSurface($surface);

    expect($window->open())->toBeFalse()
        ->and((fn() => $this->window)->call($window))->toBe(0)
        ->and($window->status())->toBe(ProvisioningStatus::UNPROVISIONED)
        ->and($window->drawingSurface())->toBe($surface)
        ->and(implode(' ', $this->log->records))->toContain('a surface is queued for a stage');
});
