<?php

namespace Jovian\UIToolkits\Raven\UI;

use Surface\Toolkits\UI\TKGrid;
use Surface\Toolkits\UI\TKPrimitive;

class RavenGrid extends TKGrid
{
    protected int $handle = 0;

    public function native(): int { return $this->handle; }

    protected function bootstrapNative(): void
    {
        $this->handle = Rwidget_create(R_WIDGET_GRID);
        Rpanel_set_spacing($this->handle, (float) $this->spacing);
    }

    protected function applySpacing(int $spacing): void
    {
        Rpanel_set_spacing($this->handle, (float) $spacing);
    }

    protected function applyVisible(bool $visible): void
    {
        Rwidget_set_visibility(RavenSlot::outer($this->handle), $visible ? R_VISIBLE : R_COLLAPSED);
    }

    protected function applyEnabled(bool $enabled): void
    {
        Rwidget_set_enabled($this->handle, $enabled ? 1 : 0);
    }

    protected function attachChildNative(TKPrimitive $child): void
    {
        $native = RavenSlot::of($child);
        if ($native !== 0) {
            Rwidget_add_child($this->handle, $native);
            $this->relayoutGrid();
        }
    }

    protected function detachChildNative(TKPrimitive $child): void
    {
        $native = RavenSlot::of($child);
        if ($native !== 0) {
            Rwidget_remove_child($this->handle, $native);
            $this->relayoutGrid();
        }
    }

    protected function reorderChildNative(TKPrimitive $child, int $index): void
    {
        $this->relayoutGrid();
    }

    /** Sets a child's slot again after a border took its place. */
    public function placeChildAgain(TKPrimitive $child): void
    {
        $this->relayoutGrid();
    }

    protected function destroyNative(): void
    {
        if ($this->handle !== 0) {
            Rwidget_destroy(RavenSlot::outer($this->handle));
            $this->handle = 0;
        }
    }

    private function relayoutGrid(): void
    {
        $cols = max(1, $this->columns);
        $i = 0;
        foreach ($this->children as $child) {
            $native = RavenSlot::of($child);
            if ($native !== 0) {
                Rslot_set_grid($native, $i % $cols, intdiv($i, $cols));
                $i++;
            }
        }
    }
}
