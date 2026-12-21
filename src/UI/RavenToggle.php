<?php

namespace Jovian\UIToolkits\Raven\UI;

use Surface\Toolkits\UI\TKToggle;

class RavenToggle extends TKToggle
{
    protected int $widget = 0;

    public function native(): int { return $this->widget; }

    protected function bootstrapNative(): void
    {
        $this->widget = Rwidget_create(R_WIDGET_CHECKBOX);
        Rcheckbox_set_style($this->widget, R_CHECKBOX_SWITCH);
        $this->applyOn($this->on);
        Rcheckbox_set_changed_callback($this->widget, function (int $widget, int $checked): void { $this->toggled($checked !== 0); }, null);
    }

    protected function applyOn(bool $on): void { Rcheckbox_set_checked($this->widget, $on ? 1 : 0); }
    protected function applyVisible(bool $visible): void { Rwidget_set_visibility(RavenSlot::outer($this->widget), $visible ? R_VISIBLE : R_COLLAPSED); }
    protected function applyEnabled(bool $enabled): void { Rwidget_set_enabled($this->widget, $enabled ? 1 : 0); }
    protected function destroyNative(): void { if ($this->widget !== 0) { Rwidget_destroy(RavenSlot::outer($this->widget)); $this->widget = 0; } }
}
