<?php

namespace Jovian\UIToolkits\Raven\UI;

use DateTimeImmutable;
use Surface\Toolkits\UI\TKDatepicker;

class RavenDatepicker extends TKDatepicker
{
    protected int $handle = 0;

    public function native(): int { return $this->handle; }

    protected function bootstrapNative(): void
    {
        $this->handle = Rwidget_create(R_WIDGET_DATE_PICKER);
        Rdate_picker_set_changed_callback($this->handle, function (): void {
            $y = 0;
            $m = 0;
            $d = 0;
            Rdate_picker_get_date($this->handle, $y, $m, $d);
            if ($y > 0 && $m > 0 && $d > 0) {
                $this->changed(new DateTimeImmutable(sprintf('%04d-%02d-%02d', $y, $m, $d)));
            }
        }, null);
        $this->applyDate($this->date);
    }

    protected function applyDate(DateTimeImmutable $date): void
    {
        Rdate_picker_set_date($this->handle, (int) $date->format('Y'), (int) $date->format('m'), (int) $date->format('d'));
    }

    protected function applyVisible(bool $visible): void
    {
        Rwidget_set_visibility(RavenSlot::outer($this->handle), $visible ? R_VISIBLE : R_COLLAPSED);
    }

    protected function applyEnabled(bool $enabled): void
    {
        Rwidget_set_enabled($this->handle, $enabled ? 1 : 0);
    }

    protected function destroyNative(): void
    {
        if ($this->handle !== 0) {
            Rdate_picker_set_changed_callback($this->handle, null, null);
            Rwidget_destroy(RavenSlot::outer($this->handle));
            $this->handle = 0;
        }
    }
}
