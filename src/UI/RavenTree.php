<?php

namespace Jovian\UIToolkits\Raven\UI;

use Surface\Toolkits\UI\TKTree;
use Surface\Contracts\Toolkits\UI\TreeNode;

class RavenTree extends TKTree
{
    protected int $handle = 0;

    /** @var array<string, int> node id => Raven tree item handle */
    protected array $itemHandles = [];

    /** @var array<int, string> Raven tree item handle => node id */
    protected array $idByHandle = [];

    public function native(): int { return $this->handle; }

    protected function bootstrapNative(): void
    {
        $this->handle = Rwidget_create(R_WIDGET_TREE_VIEW);
        Rtree_view_set_selection_changed_callback($this->handle, function (): void {
            $sel = Rtree_view_get_selected_item($this->handle);
            if (isset($this->idByHandle[$sel])) {
                $this->nodeSelected($this->idByHandle[$sel]);
            }
        }, null);
        $this->applyNodes($this->nodes);
    }

    protected function applyNodes(array $nodes): void
    {
        Rtree_view_clear_items($this->handle);
        $this->itemHandles = [];
        $this->idByHandle = [];
        $this->addNodes($nodes, R_INVALID_ID);
    }

    /**
     * @param list<TreeNode> $nodes
     */
    private function addNodes(array $nodes, int $parentItem): void
    {
        foreach ($nodes as $node) {
            $item = Rtree_view_add_item($this->handle, $parentItem, $node->label);
            $this->itemHandles[$node->id] = $item;
            $this->idByHandle[$item] = $node->id;
            if ($node->children !== []) {
                $this->addNodes($node->children, $item);
            }
            Rtree_item_set_expanded($item, $node->expanded ? 1 : 0);
        }
    }

    protected function applySelected(?string $id): void
    {
        if (is_null($id) || !isset($this->itemHandles[$id])) {
            Rtree_view_clear_selection($this->handle);
        } else {
            Rtree_view_set_selected_item($this->handle, $this->itemHandles[$id]);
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
            Rtree_view_set_selection_changed_callback($this->handle, null, null);
            Rwidget_destroy(RavenSlot::outer($this->handle));
            $this->handle = 0;
        }
    }
}
