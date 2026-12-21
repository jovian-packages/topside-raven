<?php

use Voyager\Config\Repository;
use Voyager\Core\RenderedInstance;
use Surface\Windowing\LibraryPoller;
use Voyager\Workflows\Runtimes\LoopRuntime;
use Voyager\IOPools\WorkerPools\Thread\ThreadSupport;
use Voyager\Contracts\IOPools\LoopResources\Tickable;
use Voyager\Contracts\IOPools\LoopResources\Sleepable;
use Jovian\UIToolkits\Raven\Windowing\RavenWindowBridge;

/**
 * A raven bridge that counts how often it is committed.
 */
function ravenPollerBridge(): RavenWindowBridge
{
    $app = new RenderedInstance(dirname(__DIR__, 2));
    $app->registerInstance('config', new Repository(['ui-toolkits' => ['libraries' => ['raven' => ['r_init' => ['backend' => 'default']]]]]));

    return test()->bridge = new class($app) extends RavenWindowBridge {
        public int $commits = 0;

        public function commit(float $wait = 0.0): bool
        {
            $this->commits++;

            return parent::commit($wait);
        }
    };
}

afterEach(function () {
    ThreadSupport::flush();
    $this->bridge->takeOffline();
    $this->bridge->forgetResource();
});

it('makes a polled resource from factoryResource() with no descriptor', function() {
    $resource = ravenPollerBridge()->factoryResource();

    expect($resource)->toBeInstanceOf(LibraryPoller::class)
        ->and($resource)->toBeInstanceOf(Tickable::class)
        ->and($resource)->not->toBeInstanceOf(Sleepable::class);
});

it('ignores a descriptor given to factoryResource() on a PHP that cannot run threads', function() {
    ThreadSupport::pretend(false, 'ext-parallel is not loaded');

    $resource = ravenPollerBridge()->factoryResource(LoopRuntime::standalone()->loop()->descriptor());

    expect($resource)->toBeInstanceOf(LibraryPoller::class)
        ->and($resource)->not->toBeInstanceOf(Sleepable::class);
});

it('commits the bridge once a turn while on a loop', function() {
    $bridge = ravenPollerBridge();
    $bridge->bringOnline();

    $loop = LoopRuntime::standalone()->loop();
    $loop->resource('library', $bridge->factoryResource());

    try {
        $done = false;
        $loop->at(0.0, function () use (&$done) { $done = true; });
        $loop->until(function () use (&$done) { return $done; });
        expect($bridge->commits)->toBe(1);
    } finally {
        $loop->forget('library');
    }
});
