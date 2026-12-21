<?php

namespace Jovian\UIToolkits\Raven\UI;

use Surface\Toolkits\UI\TKTextInput;

class RavenTextInput extends TKTextInput
{
    protected int $widget = 0;

    public function native(): int { return $this->widget; }

    protected function bootstrapNative(): void
    {
        $this->widget = Rwidget_create(R_WIDGET_TEXT_INPUT);
        $this->applyValue($this->value);
        $this->applyPlaceholder($this->placeholder);
        Rtext_input_set_changed_callback($this->widget, function (int $widget, string $text): void { $this->changed($text); }, null);
        Rtext_input_set_committed_callback($this->widget, function (int $widget, string $text): void { $this->submitted($text); }, null);
    }

    protected function applyValue(string $value): void { Rtext_input_set_text($this->widget, $value); }
    protected function applyPlaceholder(?string $placeholder): void { Rtext_input_set_placeholder($this->widget, $placeholder ?? ''); }
    protected function applyVisible(bool $visible): void { Rwidget_set_visibility(RavenSlot::outer($this->widget), $visible ? R_VISIBLE : R_COLLAPSED); }
    protected function applyEnabled(bool $enabled): void { Rwidget_set_enabled($this->widget, $enabled ? 1 : 0); }
    protected function destroyNative(): void { if ($this->widget !== 0) { Rwidget_destroy(RavenSlot::outer($this->widget)); $this->widget = 0; } }
}
