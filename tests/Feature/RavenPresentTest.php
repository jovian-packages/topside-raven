<?php

use Psr\Log\AbstractLogger;
use Surface\Muxing\PixelMuxerManager;
use Voyager\Config\Repository;
use Voyager\Core\RenderedInstance;
use Surface\Drawing\PixelSurface;
use Surface\Muxing\MuxingServiceProvider;
use Surface\Contracts\Drawing\PixelFormat;
use Surface\Contracts\Drawing\PixelMemory;
use Surface\Contracts\Drawing\SurfaceGeometry;
use Surface\Contracts\Drawing\Commands\Rect;
use Surface\Contracts\Painting\PaintsMemory;
use Surface\Contracts\Windowing\WindowOptions;
use Surface\Contracts\Drawing\StateMachines\AttachmentStatus;
use Jovian\UIToolkits\Raven\Tests\Fixtures\RavenPixels;
use Jovian\UIToolkits\Raven\Windowing\RavenWindowBridge;

/*
 * One real window in the whole file: its one test stages it and asserts everything on it.
 */

it('shows a staged pixel surface\'s frames, whole and then one rectangle, and lets the texture go at close()', function () {
    $app = new RenderedInstance(dirname(__DIR__, 2));
    $app->registerInstance('config', new Repository([
        'muxing' => ['drivers' => ['yuv'], 'routes' => []],
        'ui-toolkits' => ['libraries' => ['raven' => ['r_init' => ['backend' => 'default']]]],
    ]));
    $app->registerInstance('log', $log = new class extends AbstractLogger {
        public array $records = [];

        public function log($level, string|Stringable $message, array $context = []): void
        {
            $this->records[] = (string) $message;
        }
    });
    (new MuxingServiceProvider($app))->register();
    $app->get(PixelMuxerManager::class)->extend('yuv', fn() => new RavenPixels());

    $bridge = new RavenWindowBridge($app);
    $bridge->bringOnline();

    try {
        $surface = new PixelSurface();
        $window = $bridge->window('main')->queueSurface($surface)->stage(new WindowOptions(width: 320, height: 240));
        $bridge->commit();

        $native = $window->id();
        $size = $surface->geometry();

        expect($surface->status())->toBe(AttachmentStatus::ATTACHED, implode(' ', $log->records))
            ->and([$size->width, $size->height])->toBe([(int) round(320 * $size->scale), (int) round(240 * $size->scale)])
            ->and($size->format)->toBe(PixelFormat::ABGR8888_STRAIGHT)
            ->and($surface->backing()->handle)->toBeNull()
            ->and($surface->backing()->memory)->toBeNull();

        $painted = posi_mem_alloc($size->width * $size->height * 4);
        $frame = new class ($painted, $size) implements PaintsMemory {
            public array $changed = [];

            public function __construct(private int $address, private SurfaceGeometry $size) {}

            public function memory(): ?PixelMemory
            {
                return new PixelMemory($this->address, $this->size->width * 4);
            }

            public function geometry(): ?SurfaceGeometry
            {
                return new SurfaceGeometry($this->size->width, $this->size->height, $this->size->scale, PixelFormat::ARGB8888);
            }

            public function formats(): array
            {
                return [PixelFormat::ARGB8888];
            }

            public function repainted(): array
            {
                return $this->changed;
            }
        };
        $shown = function (int $x, int $y) use ($native, $bridge): string {
            $bridge->commit(0.05);
            $capture = Rwindow_capture($native, $across, $down);

            return bin2hex(substr($capture, ($y * $across + $x) * 4, 3));
        };

        posi_mem_write($painted, str_repeat(pack('V', 0xFF2040C0), $size->width * $size->height));

        expect($surface->present($frame))->toBeTrue(implode(' ', $log->records))
            ->and($shown(5, 5))->toBe('2040c0')
            ->and($shown($size->width - 5, $size->height - 5))->toBe('2040c0');

        posi_mem_write($painted, str_repeat(pack('V', 0xFF10E030), $size->width * $size->height));
        $frame->changed = [new Rect(20.0, 20.0, 40.0, 40.0)];

        expect($surface->present($frame))->toBeTrue(implode(' ', $log->records))
            ->and($shown(40, 40))->toBe('10e030')
            ->and($shown(5, 5))->toBe('2040c0');

        posi_mem_free($painted);

        $window->close();

        expect($surface->status())->toBe(AttachmentStatus::DETACHED)
            ->and($window->id())->toBe(0);
    } finally {
        $bridge->window('main')->close();
        $bridge->takeOffline();
    }
});
