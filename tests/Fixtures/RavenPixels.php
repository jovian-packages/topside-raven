<?php

namespace Jovian\UIToolkits\Raven\Tests\Fixtures;

use Surface\Contracts\Drawing\Commands\Rect;
use Surface\Contracts\Drawing\PixelFormat;
use Surface\Contracts\Drawing\PixelMemory;
use Surface\Contracts\Drawing\SurfaceGeometry;
use Surface\Contracts\Muxing\PixelConversion;
use Surface\Contracts\Muxing\PixelConverter;

/** Convert the painted region to the tightly packed straight-alpha texture Raven accepts. */
final class RavenPixels implements PixelConverter
{
    public function conversions(): array
    {
        return [new PixelConversion(PixelFormat::ARGB8888, PixelFormat::ABGR8888_STRAIGHT)];
    }

    public function pitch(PixelConversion $conversion, int $width): int
    {
        return $width * 4;
    }

    public function convert(
        PixelConversion $conversion,
        SurfaceGeometry $size,
        PixelMemory $source,
        PixelMemory $target,
        Rect $area,
    ): bool {
        $x = (int) $area->x * 4;
        $y = (int) $area->y;
        $width = (int) $area->width;
        $height = (int) $area->height;
        $from = $source->address + $y * $source->pitch + $x;
        $to = $target->address + $y * $target->pitch + $x;

        return ARGBToABGR($from, $source->pitch, $to, $target->pitch, $width, $height) === 0
            && ARGBUnattenuate($to, $target->pitch, $to, $target->pitch, $width, $height) === 0;
    }

    public function release(): void {}
}
