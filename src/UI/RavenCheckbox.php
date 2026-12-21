<?php

namespace Jovian\UIToolkits\Raven\UI;

use Surface\Toolkits\UI\TKCheckbox;

class RavenCheckbox extends TKCheckbox
{
    protected int $widget = 0;

    public function native(): int { return $this->widget; }

    protected function bootstrapNative(): void
    {
        $this->widget = Rwidget_create(R_WIDGET_CHECKBOX);
        $this->applyLabel($this->label);
        $this->applyChecked($this->checked);
        Rcheckbox_set_changed_callback($this->widget, function (int $widget, int $checked): void { $this->toggled($checked !== 0); }, null);
    }

    protected function applyLabel(string $label): void { Rcheckbox_set_text($this->widget, $label); }
    protected function applyChecked(bool $checked): void { Rcheckbox_set_checked($this->widget, $checked ? 1 : 0); }
    protected function applyVisible(bool $visible): void { Rwidget_set_visibility(RavenSlot::outer($this->widget), $visible ? R_VISIBLE : R_COLLAPSED); }
    protected function applyEnabled(bool $enabled): void { Rwidget_set_enabled($this->widget, $enabled ? 1 : 0); }
    protected function destroyNative(): void { if ($this->widget !== 0) { Rwidget_destroy(RavenSlot::outer($this->widget)); $this->widget = 0; } }
}
