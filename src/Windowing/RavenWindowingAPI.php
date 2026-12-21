<?php

namespace Jovian\UIToolkits\Raven\Windowing;

use RNativeWindow;
use Surface\Contracts\Windowing\WindowOptions;
use Surface\Drawing\ShaderSurface;
use Surface\Windowing\WindowingAPI;
use Surface\Contracts\Drawing\NativeHandle;
use Surface\Contracts\Drawing\DrawingSurface;
use Surface\Contracts\Drawing\SurfaceGeometry;
use Surface\Contracts\Drawing\NativeHandleKind;

class RavenWindowingAPI extends WindowingAPI
{
    /**
     * Starts Raven on the named backend: default, metal, vulkan, webgl, null or custom.
     *
     * @return bool whether Raven is running, which it also is when it was started before
     */
    public function init(string $backend): bool
    {
        $results = $this->isInitialized();

        if(!$results)
        {
            $constant = 'R_BACKEND_'.strtoupper($backend);

            if(defined($constant))
            {
                $results = (bool) Rinit(constant($constant));
            }
        }

        return $results;
    }

    public function isInitialized(): bool
    {
        return (bool) Ris_initialized();
    }

    /**
     * @return bool whether Raven is left stopped
     */
    public function shutdown(): bool
    {
        if($this->isInitialized())
        {
            Rshutdown();
        }

        return !$this->isInitialized();
    }

    /**
     * Why Raven's last call failed, in Raven's own words.
     */
    public function lastError(): string
    {
        $error = Rerror_get_last($detail, $severity);

        return trim(Rerror_to_string($error).' '.$detail);
    }

    /**
     * A window with these options. Raven shows a window as it creates it.
     *
     * @return int the window's handle, or 0 when Raven made none
     */
    public function createWindow(WindowOptions $options): int
    {
        $flags = R_WINDOW_DEFAULT;

        if(!$options->resizable)
        {
            $flags |= R_WINDOW_NO_RESIZE;
        }

        if(!$options->bordered)
        {
            $flags |= R_WINDOW_BORDERLESS;
        }

        return Rwindow_create($options->title, $options->width, $options->height, $flags);
    }

    /**
     * Why Raven cannot make a window to suit the surface, or null when it can. A native viewport is the
     * same whatever draws on it, so Raven has no creation switch for a named graphics API.
     */
    public function unsuited(?DrawingSurface $surface): ?string
    {
        return (($surface instanceof ShaderSurface) && !is_null($surface->api))
            ? "Raven has no creation switch for [{$surface->api}]"
            : null;
    }

    /**
     * Makes a viewport the window's whole content. In native mode it is a child of the window system's
     * own, which Raven keeps on the widget and does not draw over; otherwise Raven draws what it shows.
     *
     * @return int the viewport's handle, or 0 when the window system gave Raven no child window
     */
    public function createViewport(int $window, bool $native): int
    {
        $viewport = Rwidget_create(R_WIDGET_VIEWPORT);

        if($viewport)
        {
            Rwindow_set_content($window, $viewport);

            if($native && !Rviewport_set_native($viewport, R_TRUE))
            {
                $viewport = 0;
            }
        }

        return $viewport;
    }

    /**
     * The viewport's size in pixels after its last layout, and the window's pixels per point.
     */
    public function measure(int $window, int $viewport): SurfaceGeometry
    {
        Rviewport_get_pixel_size($viewport, $width, $height);

        return new SurfaceGeometry((int) $width, (int) $height, Rwindow_get_scale($window));
    }

    /**
     * The native handle of the viewport's child window: the layer of its view on macOS, its window id
     * and the Xlib Display on X11, its wl_surface and the wl_display on Wayland.
     */
    public function nativeHandle(int $viewport): ?NativeHandle
    {
        $native = new RNativeWindow();
        $filled = (bool) Rviewport_get_native_handle($viewport, $native);

        [$kind, $display] = match($filled ? $native->system : R_WINDOW_SYSTEM_NONE) {
            R_WINDOW_SYSTEM_COCOA => [NativeHandleKind::COCOA_LAYER, 0],
            R_WINDOW_SYSTEM_X11 => [NativeHandleKind::X11_WINDOW, $native->display],
            R_WINDOW_SYSTEM_WAYLAND => [NativeHandleKind::WAYLAND_SURFACE, $native->display],
            default => [null, 0],
        };

        return ($kind && ($native->window != 0)) ? new NativeHandle($kind, $native->window, $display) : null;
    }

    /**
     * @return bool whether the handle no longer names a window
     */
    public function closeWindow(int $window): bool
    {
        Rwindow_destroy($window);

        return !$this->windowIsValid($window);
    }

    public function windowIsValid(int $window): bool
    {
        return (bool) Rwindow_is_valid($window);
    }

    /**
     * Has Raven handle its waiting events and draw a frame of its windows, sleeping up to $wait seconds
     * first when it has nothing to do.
     */
    public function processEvents(float $wait): void
    {
        Rwait_frame($wait);
    }
}
