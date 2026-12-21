<?php

namespace Jovian\UIToolkits\Raven\UI;

use Surface\Toolkits\UI\TKDropdown;

class RavenDropdown extends TKDropdown
{
    protected int $widget = 0;

    public function native(): int { return $this->widget; }

    protected function bootstrapNative(): void
    {
        $this->widget = Rwidget_create(R_WIDGET_COMBO_BOX);
        $this->applyOptions($this->options);
        $this->applySelected($this->selected);
        Rcombo_box_set_changed_callback($this->widget, function (int $widget, int $index): void { $this->changed($index); }, null);
    }

    protected function applyOptions(array $options): void
    {
        Rcombo_box_clear_items($this->widget);
        foreach ($options as $option) {
            Rcombo_box_add_item($this->widget, $option);
        }
    }

    protected function applySelected(int $index): void
    {
        if ($index >= 0) {
            Rcombo_box_set_selected($this->widget, $index);
        }
    }

    protected function applyVisible(bool $visible): void { Rwidget_set_visibility(RavenSlot::outer($this->widget), $visible ? R_VISIBLE : R_COLLAPSED); }
    protected function applyEnabled(bool $enabled): void { Rwidget_set_enabled($this->widget, $enabled ? 1 : 0); }
    protected function destroyNative(): void { if ($this->widget !== 0) { Rwidget_destroy(RavenSlot::outer($this->widget)); $this->widget = 0; } }
}
