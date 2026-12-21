<?php

namespace Jovian\UIToolkits\Raven\UI;

use Surface\Toolkits\UI\TKTable;
use Surface\Contracts\Toolkits\UI\TableColumn;

class RavenTable extends TKTable
{
    protected int $handle = 0;

    public function native(): int { return $this->handle; }

    protected function bootstrapNative(): void
    {
        $this->handle = Rwidget_create(R_WIDGET_TABLE);
        Rtable_set_selection_changed_callback($this->handle, function (): void {
            $row = Rtable_get_selected($this->handle);
            if ($row >= 0) {
                $this->rowSelected($row);
            }
        }, null);
        $this->applyColumns($this->columns);
        $this->applyRows($this->rows);
    }

    protected function applyColumns(array $columns): void
    {
        Rtable_clear_columns($this->handle);
        foreach ($columns as $col) {
            if (!$col instanceof TableColumn) {
                continue;
            }
            Rtable_add_column($this->handle, $col->title, (float) ($col->width ?? 120));
        }
    }

    protected function applyRows(array $rows): void
    {
        Rtable_clear_rows($this->handle);
        foreach ($rows as $rowIndex => $row) {
            Rtable_add_row($this->handle, null);
            foreach ($this->columns as $colIndex => $col) {
                if (!$col instanceof TableColumn) {
                    continue;
                }
                Rtable_set_cell($this->handle, $rowIndex, $colIndex, (string) ($row[$col->id] ?? ''));
            }
        }
    }

    protected function applySelectedRow(?int $index): void
    {
        if (is_null($index) || $index < 0) {
            Rtable_clear_selection($this->handle);
        } else {
            Rtable_set_selected($this->handle, $index);
        }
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
            Rtable_set_selection_changed_callback($this->handle, null, null);
            Rwidget_destroy(RavenSlot::outer($this->handle));
            $this->handle = 0;
        }
    }
}
