<?php

namespace Jovian\UIToolkits\Raven\UI;

use Surface\Toolkits\UI\TKSeparator;

class RavenSeparator extends TKSeparator
{
    protected int $handle = 0;

    public function native(): int { return $this->handle; }

    protected function bootstrapNative(): void
    {
        $this->handle = Rwidget_create(R_WIDGET_SEPARATOR);
        Rseparator_set_orientation($this->handle, $this->horizontal ? R_HORIZONTAL : R_VERTICAL);
    }

    protected function applyVisible(bool $visible): void
    {
        Rwidget_set_visibility(RavenSlot::outer($this->handle), $visible ? R_VISIBLE : R_COLLAPSED);
    }

    protected function applyEnabled(bool $enabled): void
    {
        Rwidget_set_enabled($this->handle, $enabled ? 1 : 0);
    }

    protected function destroyNative(): void
    {
        if ($this->handle !== 0) {
            Rwidget_destroy(RavenSlot::outer($this->handle));
            $this->handle = 0;
        }
    }
}
