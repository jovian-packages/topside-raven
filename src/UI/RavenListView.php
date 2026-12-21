<?php

namespace Jovian\UIToolkits\Raven\UI;

use Surface\Toolkits\UI\TKListView;
use Surface\Contracts\Toolkits\UI\ListRow;

class RavenListView extends TKListView
{
    protected int $handle = 0;

    public function native(): int { return $this->handle; }

    protected function bootstrapNative(): void
    {
        $this->handle = Rwidget_create(R_WIDGET_LIST_VIEW);
        Rlist_view_set_activated_callback($this->handle, function (int $widget, int $index): void {
            if (isset($this->rows[$index])) {
                $this->activated($this->rows[$index]->id);
            }
        }, null);
        $this->applyRows($this->rows);
    }

    protected function applyRows(array $rows): void
    {
        Rlist_view_clear_items($this->handle);
        foreach ($rows as $row) {
            if (!$row instanceof ListRow) {
                continue;
            }
            $label = is_null($row->subtitle) ? $row->title : "{$row->title} — {$row->subtitle}";
            Rlist_view_add_item($this->handle, $label);
        }
    }

    protected function applySelected(?string $id): void
    {
        if (is_null($id)) {
            Rlist_view_set_selected($this->handle, -1);

            return;
        }

        foreach ($this->rows as $idx => $row) {
            if ($row->id === $id) {
                Rlist_view_set_selected($this->handle, $idx);

                return;
            }
        }
        Rlist_view_set_selected($this->handle, -1);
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
            Rlist_view_set_activated_callback($this->handle, null, null);
            Rwidget_destroy(RavenSlot::outer($this->handle));
            $this->handle = 0;
        }
    }
}
