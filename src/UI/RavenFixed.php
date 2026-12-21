<?php

namespace Jovian\UIToolkits\Raven\UI;

use Jovian\UIToolkits\Raven\UI\Concerns\HoldsChildren;
use Surface\Toolkits\UI\TKFixed;
use Surface\Contracts\Toolkits\UI\TKPrimitive as PrimitiveContract;

class RavenFixed extends TKFixed
{
    use HoldsChildren;

    protected int $widget = 0;

    /** @var array<string, array{0: int, 1: int, 2: ?int, 3: ?int}> where each child was placed, by uuid */
    private array $frames = [];

    public function native(): int { return $this->widget; }

    protected function bootstrapNative(): void { $this->widget = Rwidget_create(R_WIDGET_OVERLAY); }

    protected function applyChildFrame(PrimitiveContract $child, int $x, int $y, ?int $width, ?int $height): void
    {
        $this->frames[$child->uuid()] = [$x, $y, $width, $height];
        $this->placeChildAgain($child);
    }

    /** Puts a child at its place: a slot in the top left corner, held off it by x and y. */
    public function placeChildAgain(PrimitiveContract $child): void
    {
        $slot = RavenSlot::of($child);
        if ($slot !== 0 && isset($this->frames[$child->uuid()])) {
            [$x, $y, $width, $height] = $this->frames[$child->uuid()];
            Rslot_set_halign($slot, R_HALIGN_LEFT);
            Rslot_set_valign($slot, R_VALIGN_TOP);
            Rslot_set_padding($slot, (float) $x, (float) $y, 0.0, 0.0);
            Rwidget_set_size($slot, (float) ($width ?? -1), (float) ($height ?? -1));
        }
    }

    protected function applyVisible(bool $visible): void { Rwidget_set_visibility(RavenSlot::outer($this->widget), $visible ? R_VISIBLE : R_COLLAPSED); }
    protected function applyEnabled(bool $enabled): void { Rwidget_set_enabled($this->widget, $enabled ? 1 : 0); }

    protected function destroyNative(): void { if ($this->widget !== 0) { Rwidget_destroy(RavenSlot::outer($this->widget)); $this->widget = 0; } }
}
