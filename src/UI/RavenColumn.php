<?php

namespace Jovian\UIToolkits\Raven\UI;

use Jovian\UIToolkits\Raven\UI\Concerns\HoldsChildren;
use Jovian\UIToolkits\Raven\UI\Concerns\PadsThroughABorder;
use Surface\Toolkits\UI\TKColumn;

class RavenColumn extends TKColumn
{
    use HoldsChildren;
    use PadsThroughABorder;

    protected int $widget = 0;

    public function native(): int
    {
        return $this->widget;
    }

    protected function bootstrapNative(): void
    {
        $this->widget = Rwidget_create(R_WIDGET_VBOX);
        $this->applySpacing($this->spacing);
        $this->applyPadding($this->padding);
    }

    protected function applyVisible(bool $visible): void
    {
        Rwidget_set_visibility(RavenSlot::outer($this->widget), $visible ? R_VISIBLE : R_COLLAPSED);
    }

    protected function applyEnabled(bool $enabled): void
    {
        Rwidget_set_enabled($this->widget, $enabled ? 1 : 0);
    }

    protected function destroyNative(): void
    {
        if ($this->widget !== 0) {
            Rwidget_destroy(RavenSlot::outer($this->widget));
            $this->widget = 0;
        }
    }
}
