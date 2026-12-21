<?php

namespace Jovian\UIToolkits\Raven\Drawing;

use Surface\Contracts\Drawing\PixelMemory;
use Surface\Contracts\Drawing\PixelFormat;
use Surface\Contracts\Drawing\SurfaceGeometry;

/**
 * Shows pixels as a texture on a viewport widget, for a canvas and a staged window alike.
 *
 * Raven takes the whole texture each time, whatever changed, and copies it before it returns.
 */
class TexturePixels
{
    /** The texture the viewport shows; 0 until pixels are first shown. */
    private int $texture = 0;

    /**
     * The layout of a Raven texture: red, green, blue and alpha, a byte each, not multiplied by alpha.
     */
    public static function format(): PixelFormat
    {
        return PixelFormat::ABGR8888_STRAIGHT;
    }

    /**
     * Shows the pixels on the viewport. Answers why nothing was shown, or null.
     */
    public function show(int $viewport, SurfaceGeometry $geometry, PixelMemory $pixels): ?string
    {
        if ($pixels->pitch !== $geometry->width * 4) {
            return 'Raven takes only rows that lie end to end';
        }

        if ($this->texture !== 0) {
            Rtexture_update($this->texture, $pixels->address, $geometry->width, $geometry->height);

            return null;
        }

        $this->texture = Rtexture_create_from_pixels($pixels->address, $geometry->width, $geometry->height);

        if ($this->texture === 0) {
            return 'Raven made no texture of the pixels';
        }

        Rviewport_set_texture($viewport, $this->texture);

        return null;
    }

    /**
     * Destroys the texture. A viewport that showed it shows nothing.
     */
    public function release(): void
    {
        if ($this->texture !== 0 && Rtexture_is_valid($this->texture)) {
            Rtexture_destroy($this->texture);
        }

        $this->texture = 0;
    }
}
