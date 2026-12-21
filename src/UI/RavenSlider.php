<?php

namespace Jovian\UIToolkits\Raven\UI;

use Surface\Toolkits\UI\TKSlider;

class RavenSlider extends TKSlider
{
    protected int $widget = 0;

    public function native(): int { return $this->widget; }

    protected function bootstrapNative(): void
    {
        $this->widget = Rwidget_create(R_WIDGET_SLIDER);
        Rslider_set_range($this->widget, $this->min, $this->max);
        $this->applyValue($this->value);
        Rslider_set_changed_callback($this->widget, function (int $widget, float $value): void { $this->changed($value); }, null);
    }

    protected function applyValue(float $value): void { Rslider_set_value($this->widget, $value); }
    protected function applyVisible(bool $visible): void { Rwidget_set_visibility(RavenSlot::outer($this->widget), $visible ? R_VISIBLE : R_COLLAPSED); }
    protected function applyEnabled(bool $enabled): void { Rwidget_set_enabled($this->widget, $enabled ? 1 : 0); }
    protected function destroyNative(): void { if ($this->widget !== 0) { Rwidget_destroy(RavenSlot::outer($this->widget)); $this->widget = 0; } }
}
