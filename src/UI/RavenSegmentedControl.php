<?php

namespace Jovian\UIToolkits\Raven\UI;

use Surface\Toolkits\UI\TKSegmentedControl;

class RavenSegmentedControl extends TKSegmentedControl
{
    protected int $widget = 0;

    /** @var list<int> */
    protected array $buttons = [];

    public function native(): int { return $this->widget; }

    protected function bootstrapNative(): void
    {
        $this->widget = Rwidget_create(R_WIDGET_HBOX);
        $this->applySegments($this->segments);
        $this->applySelected($this->selected);
    }

    protected function applySegments(array $segments): void
    {
        foreach ($this->buttons as $btn) {
            Rwidget_remove_child($this->widget, $btn);
            Rwidget_destroy($btn);
        }
        $this->buttons = [];

        foreach ($segments as $index => $label) {
            $btn = Rwidget_create(R_WIDGET_BUTTON);
            Rbutton_set_text($btn, $label);
            Rbutton_set_clicked_callback($btn, function () use ($index): void { $this->changed($index); }, null);
            Rwidget_add_child($this->widget, $btn);
            $this->buttons[] = $btn;
        }
    }

    protected function applySelected(int $index): void
    {
        foreach ($this->buttons as $i => $btn) {
            Rbutton_set_style($btn, $i === $index ? R_BUTTON_PRIMARY : R_BUTTON_DEFAULT);
        }
    }

    protected function applyVisible(bool $visible): void { Rwidget_set_visibility(RavenSlot::outer($this->widget), $visible ? R_VISIBLE : R_COLLAPSED); }
    protected function applyEnabled(bool $enabled): void { Rwidget_set_enabled($this->widget, $enabled ? 1 : 0); }
    protected function destroyNative(): void { if ($this->widget !== 0) { Rwidget_destroy(RavenSlot::outer($this->widget)); $this->widget = 0; } }
}
