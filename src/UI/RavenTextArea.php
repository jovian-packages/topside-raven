<?php

namespace Jovian\UIToolkits\Raven\UI;

use Surface\Toolkits\UI\TKTextArea;

class RavenTextArea extends TKTextArea
{
    protected int $widget = 0;

    public function native(): int { return $this->widget; }

    protected function bootstrapNative(): void
    {
        $this->widget = Rwidget_create(R_WIDGET_TEXT_EDITOR);
        $this->applyValue($this->value);
        Rtext_editor_set_changed_callback($this->widget, function (): void { $this->changed((string) Rtext_editor_get_text($this->widget)); }, null);
    }

    protected function applyValue(string $value): void { Rtext_editor_set_text($this->widget, $value); }
    protected function applyReadOnly(bool $readOnly): void { Rtext_editor_set_read_only($this->widget, $readOnly ? 1 : 0); }
    protected function applyVisible(bool $visible): void { Rwidget_set_visibility(RavenSlot::outer($this->widget), $visible ? R_VISIBLE : R_COLLAPSED); }
    protected function applyEnabled(bool $enabled): void { Rwidget_set_enabled($this->widget, $enabled ? 1 : 0); }
    protected function destroyNative(): void { if ($this->widget !== 0) { Rwidget_destroy(RavenSlot::outer($this->widget)); $this->widget = 0; } }
}
