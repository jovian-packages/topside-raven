<?php

namespace Jovian\UIToolkits\Raven\Windowing;

use Surface\Windowing\Window;
use Surface\Drawing\PixelSurface;
use Surface\Contracts\Drawing\PixelMemory;
use Surface\Contracts\Drawing\OutputsPixels;
use Surface\Contracts\Drawing\Commands\Rect;
use Surface\Contracts\Drawing\DrawingSurface;
use Surface\Contracts\Drawing\SurfaceBacking;
use Surface\Contracts\Drawing\SurfaceGeometry;
use Surface\Contracts\Windowing\WindowOptions;
use Surface\Contracts\Windowing\MixedFunctionWindow;
use Surface\Contracts\Windowing\StateMachines\HybridWindowState;
use Surface\Contracts\Windowing\StateMachines\ProvisioningStatus;
use Surface\Contracts\Windowing\StateMachines\StagedWindowState;
use Surface\Contracts\Windowing\StateMachines\WindowState;
use Jovian\UIToolkits\Raven\Drawing\TexturePixels;

class RavenWindow extends Window implements MixedFunctionWindow, OutputsPixels
{
    protected int $window = 0;

    public function toolkit(): string
    {
        return 'raven';
    }

    public function nativeWindow(): ?int
    {
        return ($this->status() === ProvisioningStatus::HYBRID && $this->window !== 0) ? $this->window : null;
    }

    /**
     * The viewport that is a staged window's whole content when it has a surface; 0 otherwise.
     */
    protected int $viewport = 0;

    /** Shows the pixels a staged pixel surface is handed on the viewport; null for any other window. */
    private ?TexturePixels $pixels = null;

    public function stage(WindowOptions $options = new WindowOptions()): static
    {
        $this->provision($options, new StagedWindowState($this->drawingSurface()), 'stage');

        return $this;
    }

    public function open(WindowOptions $options = new WindowOptions()): bool
    {
        return $this->provision($options, new HybridWindowState(), 'open');
    }

    /**
     * Makes the library's window and shows it, which staging and opening both start with.
     *
     * @param WindowState $becomes the state the window takes when it is made
     * @param string $asked what was asked of the window, for the log when it is refused
     */
    private function provision(WindowOptions $options, WindowState $becomes, string $asked): bool
    {
        $results = false;
        $surface = $becomes->surface;
        $refusal = $this->refusal($options, $asked == 'open') ?? $this->api()->unsuited($surface);

        if($refusal)
        {
            $this->bridge->logFailure("Raven did not {$asked} window [{$this->name}]: {$refusal}.");
        }
        else
        {
            $api = $this->api();
            $window = $api->createWindow($options);
            $viewport = ($window && $surface) ? $api->createViewport($window, !$surface instanceof PixelSurface) : 0;

            if($window && $surface && !$viewport)
            {
                $this->bridge->logFailure("Raven did not {$asked} window [{$this->name}]: it made no viewport for the surface.", ['reason' => $api->lastError()]);
                $api->closeWindow($window);
            }
            elseif($window)
            {
                $this->window = $window;
                $this->viewport = $viewport;
                $this->pixels = ($surface instanceof PixelSurface) ? new TexturePixels() : null;
                $this->title = $options->title;
                Rwindow_set_close_callback($this->window, function (): int {
                    $this->closeRequested();

                    return 0;
                }, null);
                $results = $this->provisioned($becomes);

                if(!$results)
                {
                    Rwindow_set_close_callback($this->window, null, null);
                    $api->closeWindow($window);
                    $this->window = 0;
                    $this->viewport = 0;
                    $this->pixels = null;
                }
            }
            else
            {
                $this->bridge->logFailure("Raven did not {$asked} window [{$this->name}].", ['reason' => $api->lastError()]);
            }
        }

        return $results;
    }

    public function close(): static
    {
        if($this->window)
        {
            $this->runBeforeClose();
            Rwindow_set_close_callback($this->window, null, null);

            if($this->api()->closeWindow($this->window))
            {
                $this->pixels?->release();
                $this->pixels = null;
                $this->window = 0;
                $this->viewport = 0;
                $this->unprovisioned();
            }
            else
            {
                $this->bridge->logFailure("Raven did not close window [{$this->name}]: Raven still has it.");
            }
        }

        return $this;
    }

    /**
     * Raven's id for the window while it is up, staged or open; 0 otherwise.
     */
    public function id(): int
    {
        return $this->window;
    }

    protected function applyTitle(string $title): void
    {
        if ($this->window !== 0) {
            Rwindow_set_title($this->window, $title);
        }
    }

    protected function readFocused(): bool
    {
        return $this->window !== 0 && Rwindow_is_active($this->window) === 1;
    }

    protected function measure(): SurfaceGeometry
    {
        if ($this->viewport) {
            $geometry = $this->api()->measure($this->window, $this->viewport);

            return is_null($this->pixels)
                ? $geometry
                : new SurfaceGeometry($geometry->width, $geometry->height, $geometry->scale, TexturePixels::format());
        }
        if ($this->window !== 0) {
            $w = 0;
            $h = 0;
            Rwindow_get_size($this->window, $w, $h);

            return new SurfaceGeometry((int) $w, (int) $h, 1.0);
        }

        return new SurfaceGeometry(0, 0);
    }

    /**
     * A shader surface is given the native handle of the viewport's child window. A pixel surface is given
     * neither a handle nor memory: Raven copies the pixels it is handed into its texture.
     */
    protected function back(DrawingSurface $surface): ?SurfaceBacking
    {
        if ($surface instanceof PixelSurface) {
            return new SurfaceBacking();
        }

        $handle = $this->viewport ? $this->api()->nativeHandle($this->viewport) : null;

        return $handle ? new SurfaceBacking($handle) : null;
    }

    /**
     * Shows the pixels on the window; all of them, whatever changed. What could not be shown is logged with
     * its reason.
     */
    public function output(PixelMemory $pixels, Rect ...$changed): bool
    {
        $geometry = $this->drawingSurface()?->geometry();
        $refusal = match (true) {
            is_null($this->pixels) || is_null($geometry) => 'it shows no pixel surface',
            default => $this->pixels->show($this->viewport, $geometry, $pixels),
        };

        if ($refusal) {
            $this->bridge->logFailure("Window [{$this->name}] showed no pixels: {$refusal}.");
        }

        return is_null($refusal);
    }

    private function api(): RavenWindowingAPI
    {
        /** @var RavenWindowingAPI $api */
        $api = $this->bridge->api();

        return $api;
    }
}
