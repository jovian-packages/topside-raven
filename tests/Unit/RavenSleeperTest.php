<?php

use Voyager\Config\Repository;
use Voyager\Core\RenderedInstance;
use Surface\Windowing\LibraryPoller;
use Voyager\IOPools\Resources\WakeSource;
use Voyager\IOPools\Waiter\Wakes\Readable;
use Voyager\Workflows\Runtimes\LoopRuntime;
use Voyager\IOPools\WorkerPools\Thread\ThreadSupport;
use Voyager\Contracts\IOPools\LoopResources\Sleepable;
use Surface\Windowing\ThreadWokenSleeper;
use Jovian\UIToolkits\Raven\Windowing\RavenWindowBridge;

function ravenSleeperBridge(): RavenWindowBridge
{
    $app = new RenderedInstance(dirname(__DIR__, 2));
    $app->registerInstance('config', new Repository(['ui-toolkits' => ['libraries' => ['raven' => ['r_init' => ['backend' => 'default']]]]]));

    return test()->bridge = new RavenWindowBridge($app);
}

function ravenLoopDescriptor(): int
{
    return LoopRuntime::standalone()->loop()->descriptor();
}

// A child writes to the loop's pipe while Raven waits. Check delivery, independent of scheduler speed.
function ravenHearsPipe(object $resource): bool
{
    $loop = LoopRuntime::standalone()->loop();

    $child = proc_open(['/bin/sh', '-c', 'sleep 0.15; printf x'], [1 => ['pipe', 'w']], $pipes);
    stream_set_blocking($pipes[1], false);

    $source = new class($pipes[1]) extends WakeSource {
        public ?string $received = null;

        public function __construct(public mixed $stream) {}

        public function wakes(): array
        {
            return is_null($this->received) ? [new Readable($this->stream)] : [];
        }

        public function woke(array $fired): void
        {
            $this->received = fread($this->stream, 8);
        }
    };

    $loop->resource('library', $resource);
    $loop->resource('pipe', $source);
    $expired = false;
    $guard = $loop->at(10.0, function () use (&$expired) { $expired = true; });

    try {
        $loop->until(function () use ($source, &$expired) {
            return $expired || !is_null($source->received);
        });

        return $source->received === 'x';
    } finally {
        $guard->cancel();
        $loop->forget('pipe');
        $loop->forget('library');
        fclose($pipes[1]);
        proc_close($child);
    }
}

afterEach(function () {
    ThreadSupport::flush();

    if(isset($this->bridge))
    {
        $this->bridge->takeOffline();
        $this->bridge->forgetResource();
    }
});

it('makes a sleeper from factoryResource() when given a descriptor on a PHP that runs threads', function() {
    $resource = ravenSleeperBridge()->factoryResource(ravenLoopDescriptor());

    expect(ThreadSupport::probe()->supported)->toBeTrue()
        ->and($resource)->toBeInstanceOf(ThreadWokenSleeper::class)
        ->and($resource)->toBeInstanceOf(Sleepable::class)
        ->and($resource->watching())->toBeFalse();
})->skip(fn() => !ThreadSupport::probe()->supported, 'this PHP cannot run a second thread');

it('makes a polled resource from factoryResource() when given no descriptor', function() {
    expect(ravenSleeperBridge()->factoryResource())->toBeInstanceOf(LibraryPoller::class);
});

it('makes a polled resource from factoryResource() on a PHP that cannot run threads', function() {
    ThreadSupport::pretend(false, 'ext-parallel is not loaded');

    expect(ravenSleeperBridge()->factoryResource(ravenLoopDescriptor()))->toBeInstanceOf(LibraryPoller::class);
});

it('wakes with the loop while the library is online', function() {
    $bridge = ravenSleeperBridge();
    $bridge->bringOnline();
    $resource = $bridge->factoryResource(ravenLoopDescriptor());

    expect(ravenHearsPipe($resource))->toBeTrue()
        ->and($resource->watching())->toBeTrue();
})->skip(fn() => !ThreadSupport::probe()->supported, 'this PHP cannot run a second thread');

it('wakes with the loop while the library is offline, with no thread', function() {
    $resource = ravenSleeperBridge()->factoryResource(ravenLoopDescriptor());

    expect(ravenHearsPipe($resource))->toBeTrue()
        ->and($resource->watching())->toBeFalse();
})->skip(fn() => !ThreadSupport::probe()->supported, 'this PHP cannot run a second thread');

it('leaves raven running when its wake thread ends', function() {
    $bridge = ravenSleeperBridge();
    $bridge->bringOnline();
    $resource = $bridge->factoryResource(ravenLoopDescriptor());
    expect(ravenHearsPipe($resource))->toBeTrue();

    $resource->release();

    expect($resource->watching())->toBeFalse()
        ->and((bool) Ris_initialized())->toBeTrue()
        ->and($bridge->commit())->toBeTrue();
})->skip(fn() => !ThreadSupport::probe()->supported, 'this PHP cannot run a second thread');

it('ends its wake thread when the library goes offline and starts it again when it comes back', function() {
    $bridge = ravenSleeperBridge();
    $bridge->bringOnline();
    $resource = $bridge->factoryResource(ravenLoopDescriptor());
    expect(ravenHearsPipe($resource))->toBeTrue();

    expect($resource->watching())->toBeTrue()
        ->and($bridge->takeOffline())->toBeTrue()
        ->and($resource->watching())->toBeFalse()
        ->and($bridge->bringOnline())->toBeTrue()
        ->and(ravenHearsPipe($resource))->toBeTrue()
        ->and($resource->watching())->toBeTrue();
})->skip(fn() => !ThreadSupport::probe()->supported, 'this PHP cannot run a second thread');

it('hands back the same resource until the descriptor changes or the resource is forgotten', function() {
    $bridge = ravenSleeperBridge();
    $descriptor = LoopRuntime::standalone()->loop()->descriptor();
    $another = $descriptor + 1;
    $resource = $bridge->factoryResource($descriptor);

    expect($bridge->factoryResource($descriptor))->toBe($resource)
        ->and($bridge->factoryResource($another))->not->toBe($resource);

    $resource = $bridge->factoryResource($another);
    $bridge->forgetResource();

    expect($bridge->factoryResource($another))->not->toBe($resource);
});
