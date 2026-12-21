<?php

namespace Jovian\UIToolkits\Raven\UI;

use Surface\Toolkits\UI\TKTabView;
use Surface\Toolkits\UI\TKPrimitive;

class RavenTabView extends TKTabView
{
    protected int $handle = 0;

    public function native(): int { return $this->handle; }

    protected function bootstrapNative(): void
    {
        $this->handle = Rwidget_create(R_WIDGET_TAB_VIEW);
        Rtab_view_set_changed_callback($this->handle, function (int $widget, int $index): void {
            $this->tabChanged($index);
        }, null);
    }

    protected function applySelected(int $index): void
    {
        Rtab_view_set_active($this->handle, $index);
    }

    protected function applyTitles(array $titles): void
    {
        $i = 0;
        foreach ($this->children as $child) {
            $native = RavenSlot::of($child);
            if ($native !== 0 && isset($titles[$i])) {
                Rtab_view_set_tab_title($this->handle, $native, $titles[$i]);
            }
            $i++;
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
            $idx = max(0, count($this->children) - 1);
            $title = $this->titles[$idx] ?? $child->name();
            Rtab_view_add_tab($this->handle, $title, $native);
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
        $index = array_search($child, array_values($this->children), true);
        Rtab_view_set_tab_title($this->handle, RavenSlot::of($child), $this->titles[$index] ?? $child->name());
    }

    protected function destroyNative(): void
    {
        if ($this->handle !== 0) {
            Rtab_view_set_changed_callback($this->handle, null, null);
            Rwidget_destroy(RavenSlot::outer($this->handle));
            $this->handle = 0;
        }
    }
}
