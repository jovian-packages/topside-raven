<?php

namespace Jovian\UIToolkits\Raven\UI;

use Surface\Toolkits\UI\TKLink;

class RavenLink extends TKLink
{
    protected int $widget = 0;

    public function native(): int { return $this->widget; }

    protected function bootstrapNative(): void
    {
        $this->widget = Rwidget_create(R_WIDGET_BUTTON);
        $this->applyText($this->text);
        Rbutton_set_clicked_callback($this->widget, function (): void { $this->clicked(); }, null);
    }

    protected function applyText(string $text): void { Rbutton_set_text($this->widget, $text); }
    protected function applyUrl(string $url): void { Rwidget_set_tooltip($this->widget, $url); }
    protected function applyVisible(bool $visible): void { Rwidget_set_visibility(RavenSlot::outer($this->widget), $visible ? R_VISIBLE : R_COLLAPSED); }
    protected function applyEnabled(bool $enabled): void { Rwidget_set_enabled($this->widget, $enabled ? 1 : 0); }
    protected function destroyNative(): void { if ($this->widget !== 0) { Rwidget_destroy(RavenSlot::outer($this->widget)); $this->widget = 0; } }
}
