<?php

namespace Jovian\UIToolkits\Raven\UI;

use Surface\Toolkits\UI\TKSplitView;
use Surface\Toolkits\UI\TKPrimitive;

class RavenSplitView extends TKSplitView
{
    protected int $handle = 0;

    public function native(): int { return $this->handle; }

    /**
     * Raven's splitter has no callback for a move, so the divider is read each commit turn, as a
     * scroll box's offset is: the first pane's share of the splitter along its axis.
     */
    protected function bootstrapNative(): void
    {
        $this->handle = Rwidget_create(R_WIDGET_SPLITTER);
        $this->kit->onSettle(function (): void {
            $panes = array_values($this->children);
            if ($this->isRemoved() || $this->handle === 0 || count($panes) < 2) {
                return;
            }

            $x = $y = $width = $height = 0.0;
            Rwidget_get_rect($this->handle, $x, $y, $width, $height);
            $total = $this->horizontal ? $width : $height;

            $first = RavenSlot::of($panes[0]);
            if ($total <= 0.0 || $first === 0) {
                return;
            }

            Rwidget_get_rect($first, $x, $y, $width, $height);
            $this->moved(($this->horizontal ? $width : $height) / $total);
        });
    }

    protected function applyPosition(float $fraction): void
    {
        $kids = array_values($this->children);
        if (count($kids) >= 2) {
            $first = RavenSlot::of($kids[0]);
            $second = RavenSlot::of($kids[1]);
            if ($first !== 0 && $second !== 0) {
                $clamped = max(0.05, min(0.95, $fraction));
                Rslot_set_fill($first, $clamped);
                Rslot_set_fill($second, 1.0 - $clamped);
            }
        }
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
            $this->applyPosition($this->position);
        }
    }

    protected function detachChildNative(TKPrimitive $child): void
    {
        $native = RavenSlot::of($child);
        if ($native !== 0) {
            Rwidget_remove_child($this->handle, $native);
        }
    }

    protected function reorderChildNative(TKPrimitive $child, int $index): void {}

    /** Sets a child's slot again after a border took its place. */
    public function placeChildAgain(TKPrimitive $child): void
    {
        $this->applyPosition($this->position);
    }

    protected function destroyNative(): void
    {
        if ($this->handle !== 0) {
            Rwidget_destroy(RavenSlot::outer($this->handle));
            $this->handle = 0;
        }
    }
}
