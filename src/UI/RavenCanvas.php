<?php

namespace Jovian\UIToolkits\Raven\UI;

use Surface\Toolkits\UI\TKCanvas;
use Surface\Drawing\PixelSurface;
use Surface\Drawing\ShaderSurface;
use Surface\Contracts\Drawing\PixelMemory;
use Surface\Contracts\Drawing\OutputsPixels;
use Surface\Contracts\Drawing\Commands\Rect;
use Surface\Contracts\Drawing\DrawingSurface;
use Surface\Contracts\Drawing\SurfaceBacking;
use Surface\Contracts\Drawing\SurfaceGeometry;
use Jovian\UIToolkits\Raven\Drawing\TexturePixels;
use Jovian\UIToolkits\Raven\Windowing\RavenWindowingAPI;

/**
 * A viewport widget hosting a drawing surface, in the viewport mode that suits the surface.
 *
 * A pixel surface is shown as a texture, which Raven draws like any widget: it is clipped by a scroll
 * box and drawn over by what is above it. The surface is told the texture's format, and there is no
 * handle to give. A staged window shows its pixels the same way (TexturePixels).
 *
 * A shader surface is given a native child window of the window system's own, as a stage is. Raven
 * keeps that window on the widget and neither clips it nor draws over it.
 */
class RavenCanvas extends TKCanvas implements OutputsPixels
{
    protected int $viewport = 0;

    /** Shows the pixels a pixel surface is handed on the viewport; null for any other canvas. */
    private ?TexturePixels $pixels = null;

    private ?RavenWindowingAPI $api = null;

    public function native(): int
    {
        return $this->viewport;
    }

    protected function bootstrapNative(): void
    {
        $this->viewport = Rwidget_create(R_WIDGET_VIEWPORT);

        if ($this->hosted() instanceof PixelSurface) {
            $this->pixels = new TexturePixels();
        }
    }

    /**
     * A native viewport is the same whatever draws on it, so Raven has no creation switch for a named
     * graphics API.
     */
    protected function unsuited(DrawingSurface $surface): ?string
    {
        return (($surface instanceof ShaderSurface) && !is_null($surface->api))
            ? "Raven has no creation switch for [{$surface->api}]"
            : null;
    }

    protected function realized(): bool
    {
        return Rwidget_get_window($this->viewport) !== R_INVALID_ID;
    }

    /**
     * The viewport's size in pixels after its last layout and its window's pixels per point. A pixel
     * surface is also told the layout of the texture it is shown as.
     */
    protected function measure(): SurfaceGeometry
    {
        $geometry = $this->api()->measure(Rwidget_get_window($this->viewport), $this->viewport);

        return is_null($this->pixels)
            ? $geometry
            : new SurfaceGeometry($geometry->width, $geometry->height, $geometry->scale, TexturePixels::format());
    }

    /**
     * Shows the pixels on the canvas; all of them, whatever changed. What could not be shown is logged with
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
            $this->logFailure("Canvas [{$this->path()}] showed no pixels: {$refusal}.");
        }

        return is_null($refusal);
    }

    /**
     * A shader surface is given the handle of the viewport's child window, which Raven makes the first
     * time it is asked for and refuses where the window system gives it none. A pixel surface is given
     * neither a handle nor memory: Raven copies the pixels it is handed into its texture.
     */
    protected function back(DrawingSurface $surface): ?SurfaceBacking
    {
        if (!$surface instanceof ShaderSurface) {
            return new SurfaceBacking();
        }

        $handle = Rviewport_set_native($this->viewport, R_TRUE) ? $this->api()->nativeHandle($this->viewport) : null;

        return $handle ? new SurfaceBacking($handle) : null;
    }

    protected function applyVisible(bool $visible): void
    {
        Rwidget_set_visibility(RavenSlot::outer($this->viewport), $visible ? R_VISIBLE : R_COLLAPSED);
    }

    protected function applyEnabled(bool $enabled): void
    {
        Rwidget_set_enabled($this->viewport, $enabled ? 1 : 0);
    }

    protected function destroyNative(): void
    {
        $this->pixels?->release();
        $this->pixels = null;

        if ($this->viewport !== 0) {
            Rwidget_destroy(RavenSlot::outer($this->viewport));
            $this->viewport = 0;
        }
    }

    /**
     * Raven's calls for measuring a viewport and reading its native handle, which a stage uses too.
     */
    private function api(): RavenWindowingAPI
    {
        return $this->api ??= new RavenWindowingAPI();
    }
}
