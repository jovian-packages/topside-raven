<?php

namespace Jovian\UIToolkits\Raven\UI;

use Jovian\UIToolkits\Raven\UI\Concerns\HoldsChildren;
use Surface\Toolkits\UI\TKScrollView;

class RavenScrollView extends TKScrollView
{
    use HoldsChildren;

    protected int $widget = 0;

    public function native(): int { return $this->widget; }

    protected function bootstrapNative(): void
    {
        $this->widget = Rwidget_create(R_WIDGET_SCROLL_BOX);
        $this->kit->onSettle(function (): void {
            if ($this->isRemoved() || $this->widget === 0) {
                return;
            }
            $x = 0.0;
            $y = 0.0;
            Rscroll_box_get_offset($this->widget, $x, $y);
            $nx = (int) round((float) $x);
            $ny = (int) round((float) $y);
            if ($nx !== $this->offset[0] || $ny !== $this->offset[1]) {
                $this->scrolled($nx, $ny, $this->viewport[0], $this->viewport[1]);
            }
        });
    }
    protected function applyVisible(bool $visible): void { Rwidget_set_visibility(RavenSlot::outer($this->widget), $visible ? R_VISIBLE : R_COLLAPSED); }
    protected function applyEnabled(bool $enabled): void { Rwidget_set_enabled($this->widget, $enabled ? 1 : 0); }

    protected function destroyNative(): void { if ($this->widget !== 0) { Rwidget_destroy(RavenSlot::outer($this->widget)); $this->widget = 0; } }
}
