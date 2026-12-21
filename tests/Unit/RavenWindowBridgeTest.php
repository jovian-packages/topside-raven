<?php

use Psr\Log\AbstractLogger;
use Voyager\Config\Repository;
use Voyager\Core\RenderedInstance;
use Jovian\UIToolkits\Raven\Windowing\RavenWindowBridge;

/**
 * An application holding only config and a logger that keeps what it is given.
 */
function ravenApp(array $config = []): RenderedInstance
{
    $app = new RenderedInstance(dirname(__DIR__, 2));
    $app->registerInstance('config', new Repository($config));
    $app->registerInstance('log', new class extends AbstractLogger {
        public array $records = [];

        public function log($level, string|Stringable $message, array $context = []): void
        {
            $this->records[] = ['level' => $level, 'message' => (string) $message, 'context' => $context];
        }
    });

    return $app;
}

function ravenBridge(string $backend = 'default', ?RenderedInstance &$app = null): RavenWindowBridge
{
    $app = ravenApp([
        'ui-toolkits' => ['libraries' => ['raven' => ['r_init' => ['backend' => $backend]]]],
    ]);

    return new RavenWindowBridge($app);
}

afterEach(function () {
    ravenBridge()->takeOffline();
});

it('brings the raven library online with bringOnline()', function() {
    $bridge = ravenBridge();

    expect($bridge->bringOnline())->toBeTrue()
        ->and((bool) Ris_initialized())->toBeTrue();
});

it('takes the raven library offline with takeOffline()', function() {
    $bridge = ravenBridge();
    $bridge->bringOnline();

    expect($bridge->takeOffline())->toBeTrue()
        ->and((bool) Ris_initialized())->toBeFalse();
});

it('returns true when calling bringOnline() when calling it a second time after the first bringOnline() returns true.', function() {
    $bridge = ravenBridge();

    expect($bridge->bringOnline())->toBeTrue()
        ->and($bridge->bringOnline())->toBeTrue();
});

it('returns true when calling takeOffline() when calling it a second time after the first takeOffline() returns true.', function() {
    $bridge = ravenBridge();
    $bridge->bringOnline();

    expect($bridge->takeOffline())->toBeTrue()
        ->and($bridge->takeOffline())->toBeTrue();
});

it('returns true when going online, coming offline then back online.', function() {
    $bridge = ravenBridge();

    expect($bridge->bringOnline())->toBeTrue()
        ->and($bridge->takeOffline())->toBeTrue()
        ->and($bridge->bringOnline())->toBeTrue()
        ->and((bool) Ris_initialized())->toBeTrue();
});

it('returns false from bringOnline() when the configured backend is one raven does not have, and logs why', function() {
    $bridge = ravenBridge('nonsense', $app);

    expect($bridge->bringOnline())->toBeFalse()
        ->and((bool) Ris_initialized())->toBeFalse()
        ->and($app->make('log')->records)->toHaveCount(1)
        ->and($app->make('log')->records[0]['level'])->toBe('warning')
        ->and($app->make('log')->records[0]['context']['backend'])->toBe('nonsense');
});

it('answers online from a second bridge once the first brought the library online', function() {
    $first = ravenBridge();
    $second = ravenBridge();
    $first->bringOnline();

    expect($second->bringOnline())->toBeTrue()
        ->and($second->takeOffline())->toBeTrue()
        ->and($first->takeOffline())->toBeTrue();
});
