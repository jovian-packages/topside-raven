<?php

namespace Jovian\UIToolkits\Raven\UI\Concerns;

use Surface\Toolkits\UI\TKPrimitive;
use Jovian\UIToolkits\Raven\UI\RavenSlot;

/**
 * Adds, removes and moves a container's children, each by the widget that sits in its slot.
 */
trait HoldsChildren
{
    protected function attachChildNative(TKPrimitive $child): void
    {
        $slot = RavenSlot::of($child);
        if ($slot !== 0) {
            Rwidget_add_child($this->native(), $slot);
        }
    }

    protected function detachChildNative(TKPrimitive $child): void
    {
        $slot = RavenSlot::of($child);
        if ($slot !== 0) {
            Rwidget_remove_child($this->native(), $slot);
        }
    }

    protected function reorderChildNative(TKPrimitive $child, int $index): void
    {
        $slot = RavenSlot::of($child);
        if ($slot !== 0) {
            Rwidget_remove_child($this->native(), $slot);
            Rwidget_insert_child($this->native(), $slot, $index);
        }
    }
}
