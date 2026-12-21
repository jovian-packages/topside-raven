<?php

namespace Jovian\UIToolkits\Raven\UI;

use Surface\Toolkits\UI\TKCollectionView;

class RavenCollectionView extends TKCollectionView
{
    protected int $handle = 0;

    public function native(): int { return $this->handle; }

    protected function bootstrapNative(): void
    {
        $this->handle = Rwidget_create(R_WIDGET_TILE_VIEW);
        Rtile_view_set_activated_callback($this->handle, function (int $widget, int $index): void {
            if (isset($this->items[$index])) {
                $this->activated($this->items[$index]->id);
            }
        }, null);
        $this->applyItems($this->items);
    }

    protected function applyItems(array $items): void
    {
        Rtile_view_set_items($this->handle, count($items), function (int $index): string {
            return $this->items[$index]->title ?? '';
        }, null);
    }

    protected function applySelected(?string $id): void
    {
        if (is_null($id)) {
            Rtile_view_clear_selection($this->handle);

            return;
        }

        foreach ($this->items as $idx => $item) {
            if ($item->id === $id) {
                Rtile_view_select_only($this->handle, $idx);

                return;
            }
        }
        Rtile_view_clear_selection($this->handle);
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
            Rtile_view_set_activated_callback($this->handle, null, null);
            Rwidget_destroy(RavenSlot::outer($this->handle));
            $this->handle = 0;
        }
    }
}
