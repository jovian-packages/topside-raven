<?php

namespace Jovian\UIToolkits\Raven\UI;

use Surface\Toolkits\UI\TKLabel;

class RavenLabel extends TKLabel
{
    protected int $widget = 0;

    public function native(): int
    {
        return $this->widget;
    }

    protected function bootstrapNative(): void
    {
        $this->widget = Rwidget_create(R_WIDGET_LABEL);
        $this->applyText($this->text);

        // Raven draws a label's text from its top edge, so the label is centered in its slot, not stretched.
        Rslot_set_valign($this->widget, R_VALIGN_CENTER);
    }

    protected function applyText(string $text): void
    {
        Rlabel_set_text($this->widget, $text);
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
