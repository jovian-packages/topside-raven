<?php

use Psr\Log\AbstractLogger;
use Voyager\Config\Repository;
use Voyager\Core\RenderedInstance;
use Surface\Drawing\PixelSurface;
use Surface\Drawing\ShaderSurface;
use Surface\Contracts\Toolkits\UI\Fill;
use Surface\Contracts\Toolkits\UI\Style;
use Surface\Muxing\PixelMuxerManager;
use Surface\Muxing\MuxingServiceProvider;
use Surface\Contracts\Drawing\PixelFormat;
use Surface\Contracts\Drawing\PixelMemory;
use Surface\Contracts\Drawing\SurfaceGeometry;
use Surface\Contracts\Drawing\Commands\Rect;
use Surface\Contracts\Painting\PaintsMemory;
use Jovian\UIToolkits\Raven\Tests\Fixtures\RavenPixels;
use Surface\Contracts\Drawing\NativeHandleKind;
use Surface\Contracts\Windowing\WindowOptions;
use Surface\Contracts\Toolkits\Mail\Views\CanvasResized;
use Surface\Contracts\Toolkits\Mail\Views\CanvasAttached;
use Surface\Contracts\Drawing\StateMachines\AttachmentStatus;
use Jovian\UIToolkits\Raven\UI\RavenCanvas;
use Jovian\UIToolkits\Raven\Toolkits\RavenToolkitBridge;
use Jovian\UIToolkits\Raven\Windowing\RavenWindowBridge;

/*
 * ONE real window in the whole file: this test opens it and asserts everything on it. It runs on
 * Raven's default backend, since only a real window system gives a viewport a child window.
 */

it('hosts a shader surface on a native viewport and a pixel surface as a texture, keeps them in line with their widgets, and lets them go', function () {
    $app = new RenderedInstance(dirname(__DIR__, 2));
    $app->registerInstance('config', new Repository(['muxing' => ['drivers' => ['yuv'], 'routes' => []], 'ui-toolkits' => ['libraries' => ['raven' => ['r_init' => ['backend' => 'default']]]]]));
    $log = new class extends AbstractLogger {
        public array $records = [];

        public function log($level, string|Stringable $message, array $context = []): void
        {
            $this->records[] = (string) $message;
        }
    };
    $app->registerInstance('log', $log);

    (new MuxingServiceProvider($app))->register();
    $app->get(PixelMuxerManager::class)->extend('yuv', fn() => new RavenPixels());

    $windowBridge = new RavenWindowBridge($app);
    expect($windowBridge->bringOnline())->toBeTrue();
    $toolkitBridge = new RavenToolkitBridge($app);

    try {
        $window = $windowBridge->window('main');
        expect($window->open(new WindowOptions(title: 'Raven canvas', width: 480, height: 360)))->toBeTrue();

        $native = $window->nativeWindow();
        $own = new RNativeWindow();
        Rwindow_get_native_handle($native, $own);
        $kind = match ($own->system) {
            R_WINDOW_SYSTEM_COCOA => NativeHandleKind::COCOA_LAYER,
            R_WINDOW_SYSTEM_WAYLAND => NativeHandleKind::WAYLAND_SURFACE,
            default => NativeHandleKind::X11_WINDOW,
        };

        $kit = $toolkitBridge->kit($window);
        $root = $kit->column('root');
        $fill = Style::empty()->withFill(Fill::BOTH);

        // A shader surface: claimed when the canvas is built, attached once the viewport is in the window.
        $shader = new ShaderSurface();
        /** @var RavenCanvas $canvas */
        $canvas = $root->canvas('stage', $shader);
        $canvas->setStyle($fill);

        // A pixel surface beside it, shown as a texture.
        $pixel = new PixelSurface();
        /** @var RavenCanvas $picture */
        $picture = $root->canvas('picture', $pixel);
        $picture->setStyle($fill);

        expect($canvas)->toBeInstanceOf(RavenCanvas::class)
            ->and($shader->host())->toBe($canvas)
            ->and($shader->status())->toBe(AttachmentStatus::DETACHED)
            ->and($pixel->host())->toBe($picture);

        $mail = [];
        // Attaching the native child can trigger another layout. Size the frame only
        // after both surfaces have stayed drawable for a complete turn without resizing.
        $settled = false;
        for ($turn = 0; $turn < 60 && !$settled; $turn++) {
            $before = [$shader->generation(), $pixel->generation()];
            $windowBridge->commit(0.02);
            array_push($mail, ...$toolkitBridge->mailbox()->drain());
            $settled = $canvas->drawable() && $picture->drawable()
                && $before === [$shader->generation(), $pixel->generation()];
        }
        expect($settled)->toBeTrue(implode(' ', $log->records));

        $viewport = $canvas->native();
        Rviewport_get_pixel_size($viewport, $width, $height);
        $geometry = $shader->geometry();
        $attached = array_values(array_filter($mail, static fn (object $m): bool => $m instanceof CanvasAttached));

        expect($canvas->drawable())->toBeTrue(implode(' ', $log->records))
            ->and($shader->status())->toBe(AttachmentStatus::ATTACHED)
            ->and($geometry->scale)->toBe(Rwindow_get_scale($native))
            ->and([$geometry->width, $geometry->height])->toBe([$width, $height])
            ->and($geometry->width)->toBe((int) round(480 * $geometry->scale))
            ->and($geometry->format)->toBeNull()
            ->and($shader->backing()->handle->kind)->toBe($kind)
            ->and($shader->backing()->handle->address)->not->toBe(0)
            ->and($shader->backing()->handle->address)->not->toBe($own->window)
            ->and($shader->backing()->memory)->toBeNull()
            ->and(array_map(static fn (CanvasAttached $m): string => $m->path, $attached))->toEqualCanonicalizing(['root.stage', 'root.picture']);

        Rviewport_get_pixel_size($picture->native(), $pictureWidth, $pictureHeight);

        expect($picture->drawable())->toBeTrue(implode(' ', $log->records))
            ->and([$pixel->geometry()->width, $pixel->geometry()->height])->toBe([$pictureWidth, $pictureHeight])
            ->and($pixel->geometry()->format)->toBe(PixelFormat::ABGR8888_STRAIGHT)
            ->and($pixel->backing()->handle)->toBeNull()
            ->and($pixel->backing()->memory)->toBeNull();

        // A painted frame is shown on the canvas, then one whose changed rectangle is another color.
        $size = $pixel->geometry();
        $bytes = $size->width * $size->height * 4;
        $painted = posi_mem_alloc($bytes);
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

        // The color the window shows at a pixel of the canvas, which is the lower of the two.
        $shown = function (int $x, int $y) use ($native, $windowBridge, $size): string {
            $windowBridge->commit(0.05);
            $capture = Rwindow_capture($native, $across, $down);

            return bin2hex(substr($capture, (($down - $size->height + $y) * $across + $x) * 4, 3));
        };

        posi_mem_write($painted, str_repeat(pack('V', 0xFF2040C0), $size->width * $size->height));

        expect($pixel->present($frame))->toBeTrue(implode(' ', $log->records))
            ->and($shown(5, 5))->toBe('2040c0')
            ->and($shown($size->width - 5, $size->height - 5))->toBe('2040c0');

        posi_mem_write($painted, str_repeat(pack('V', 0xFF10E030), $size->width * $size->height));
        $frame->changed = [new Rect(20.0, 20.0, 40.0, 40.0)];

        expect($pixel->present($frame))->toBeTrue(implode(' ', $log->records))
            ->and($shown(40, 40))->toBe('10e030')
            ->and($shown(5, 5))->toBe('2040c0');

        // The window grows: each surface is reshaped the turn its viewport is, and each canvas says so.
        $before = $shader->generation();
        Rwindow_set_size($native, 640, 500);

        $mail = [];
        for ($turn = 0; $turn < 60 && $shader->geometry()->width == $geometry->width; $turn++) {
            $windowBridge->commit(0.05);
            array_push($mail, ...$toolkitBridge->mailbox()->drain());
        }

        Rviewport_get_pixel_size($viewport, $width, $height);
        $resized = array_values(array_filter($mail, static fn (object $m): bool => ($m instanceof CanvasResized) && ($m->uuid == $canvas->uuid())));

        expect($shader->generation())->toBeGreaterThan($before)
            ->and([$shader->geometry()->width, $shader->geometry()->height])->toBe([$width, $height])
            ->and($shader->geometry()->width)->toBe((int) round(640 * $geometry->scale))
            ->and($shader->backing()->handle->address)->not->toBe(0)
            ->and($pixel->geometry()->width)->toBe($shader->geometry()->width)
            ->and($resized)->not->toBeEmpty()
            ->and([end($resized)->width, end($resized)->height])->toBe([$width, $height]);

        // A named graphics API has no creation switch: the canvas is built with nothing to host.
        $named = new ShaderSurface('vulkan');
        $refused = $root->canvas('refused', $named);

        expect($refused->drawingSurface())->toBeNull()
            ->and($named->host())->toBeNull()
            ->and(implode(' ', $log->records))->toContain('Canvas [root.refused] did not take its surface: Raven has no creation switch for [vulkan].');

        // Removing the canvas lets the surface go before Raven destroys the viewport and its child window.
        $canvas->remove();

        expect($shader->status())->toBe(AttachmentStatus::DETACHED)
            ->and($shader->host())->toBeNull()
            ->and(Rwidget_is_valid($viewport))->toBe(0);

        // Closing the window removes what is in it, so the other surface is let go as well.
        $window->close();

        expect($picture->isRemoved())->toBeTrue()
            ->and($pixel->status())->toBe(AttachmentStatus::DETACHED)
            ->and($pixel->host())->toBeNull();
    } finally {
        $windowBridge->window('main')->close();
        $windowBridge->takeOffline();
        if (isset($painted)) {
            posi_mem_free($painted);
        }
    }
});
