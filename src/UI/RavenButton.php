<?php

namespace Jovian\UIToolkits\Raven\UI;

use Surface\Toolkits\UI\TKButton;

class RavenButton extends TKButton
{
    protected int $widget = 0;

    public function native(): int
    {
        return $this->widget;
    }

    protected function bootstrapNative(): void
    {
        $this->widget = Rwidget_create(R_WIDGET_BUTTON);
        $this->applyLabel($this->label);
        Rbutton_set_clicked_callback($this->widget, function (): void {
            $this->clicked();
        }, null);
    }

    protected function applyLabel(string $label): void
    {
        Rbutton_set_text($this->widget, $label);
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
