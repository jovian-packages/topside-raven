<?php

namespace Jovian\UIToolkits\Raven\UI;

use Surface\Toolkits\UI\TKProgressBar;

class RavenProgressBar extends TKProgressBar
{
    protected int $widget = 0;

    public function native(): int { return $this->widget; }

    protected function bootstrapNative(): void
    {
        $this->widget = Rwidget_create(R_WIDGET_PROGRESSBAR);
        $this->applyFraction($this->fraction);
    }

    protected function applyFraction(?float $fraction): void
    {
        Rprogress_bar_set_value($this->widget, $fraction ?? 0.0);
    }

    protected function applyVisible(bool $visible): void { Rwidget_set_visibility(RavenSlot::outer($this->widget), $visible ? R_VISIBLE : R_COLLAPSED); }
    protected function applyEnabled(bool $enabled): void { Rwidget_set_enabled($this->widget, $enabled ? 1 : 0); }
    protected function destroyNative(): void { if ($this->widget !== 0) { Rwidget_destroy(RavenSlot::outer($this->widget)); $this->widget = 0; } }
}
