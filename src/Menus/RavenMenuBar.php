<?php

namespace Jovian\UIToolkits\Raven\Menus;

use Closure;
use Jovian\UIToolkits\Raven\Windowing\RavenWindowFrame;
use Surface\Toolkits\Menus\Item;
use Surface\Toolkits\Menus\About;
use Surface\Toolkits\Menus\Menu;
use Surface\Toolkits\Menus\Choice;
use Surface\Toolkits\Menus\Toggle;
use Surface\Toolkits\Menus\Separator;
use Surface\Toolkits\Menus\StandardItem;
use Surface\Contracts\Toolkits\Menus\MenuNode;
use Surface\Contracts\Toolkits\Menus\StandardKind;
use Surface\Contracts\Toolkits\Menus\NativeMenuBar;
use Surface\Contracts\Toolkits\Menus\MenuDefinition;

class RavenMenuBar implements NativeMenuBar
{
    protected int $bar = 0;

    /** @var array<string, list<int>> */
    protected array $itemsById = [];

    protected bool $released = false;

    protected bool $shown = false;

    /** What Quit in the system's application menu runs; null when the bar has no Quit item. */
    protected ?Closure $quit = null;

    /** The bar whose Quit the action app.quit is bound to. */
    private static ?self $boundQuit = null;

    public function __construct(
        protected ?int $window = null,
        protected ?bool $mac = null,
    ) {
        $this->mac ??= PHP_OS_FAMILY === 'Darwin';
        $this->bar = Rwidget_create(R_WIDGET_MENU_BAR);
        Rmenu_bar_set_native($this->bar, $this->mac ? 1 : 0);
    }

    public function widget(): int
    {
        return $this->bar;
    }

    /**
     * @return list<int>
     */
    public function itemsFor(string $id): array
    {
        return $this->itemsById[$id] ?? [];
    }

    public function sync(MenuDefinition $bar, bool $mac, Closure $onActivate): void
    {
        if ($this->released) {
            return;
        }

        if ($this->bar !== 0) {
            $this->frame()?->removeMenuBar($this->bar);
            Rwidget_destroy($this->bar);
        }

        $this->bar = Rwidget_create(R_WIDGET_MENU_BAR);
        Rmenu_bar_set_native($this->bar, $mac ? 1 : 0);
        $this->itemsById = [];
        $this->quit = null;

        $application = null;
        $first = null;

        foreach ($bar->menus() as $menu) {
            if (!$menu instanceof Menu || !$menu->shownOn($mac)) {
                continue;
            }

            // On macOS Raven puts the application's menu first in the system's bar itself, named
            // for the process, with About, Hide and Quit in it: ours is not added beside it.
            if ($mac && $menu->application && is_null($application)) {
                $application = $menu;

                continue;
            }

            $handle = Rmenu_add_menu($this->bar, $menu->title);
            $this->populateMenu($handle, $menu->items, $menu->enabled, $mac, $onActivate);
            $first ??= $handle;

            if (!is_null($menu->id)) {
                $this->itemsById[$menu->id] = [$handle];
            }
        }

        if (!is_null($application)) {
            $kept = [];

            foreach ($application->items as $node) {
                if ($node instanceof Separator || !$node->shownOn(true)) {
                    continue;
                }

                if ($node instanceof StandardItem && $node->standard === StandardKind::QUIT) {
                    // Raven's own Quit runs the action app.quit, bound to this in show().
                    if ($application->enabled && $node->enabled) {
                        $this->quit = static fn() => $onActivate($node->id, null);
                    }

                    continue;
                }

                // Raven's menu has its own About, Hide, Hide Others and Show All.
                $covered = $node instanceof About || ($node instanceof StandardItem && in_array(
                    $node->standard,
                    [StandardKind::ABOUT, StandardKind::HIDE, StandardKind::HIDE_OTHERS, StandardKind::SHOW_ALL],
                    true,
                ));

                if (!$covered) {
                    $kept[] = $node;
                }
            }

            if ($kept !== []) {
                // Raven's menu takes no item of ours: what it has no place for goes in the first
                // menu, or in a menu of the application's own when the bar has no other.
                $first ??= Rmenu_add_menu($this->bar, $application->title);
                $this->populateMenu($first, $kept, $application->enabled, $mac, $onActivate);
            }
        }

        // A sync makes a new bar: one that was showing takes the old one's place in the window.
        if ($this->shown) {
            $this->frame()?->showMenuBar($this->bar);
        }
    }

    /**
     * Raven shows the first menu bar in a window's tree: in the bar of the system on macOS while
     * the window is the active one, and at the top of the window elsewhere. So showing a bar is
     * putting it in its window.
     */
    public function show(): void
    {
        if ($this->released || $this->bar === 0) {
            return;
        }

        $this->shown = true;
        $this->frame()?->showMenuBar($this->bar);
        Rwidget_set_visibility($this->bar, R_VISIBLE);

        if (!is_null($this->quit)) {
            // A function bound to app.quit replaces Raven's own, which ends Raven at once: Quit
            // in the system's application menu is then a quit the application is asked for.
            $quit = $this->quit;
            Raction_bind('app.quit', static function () use ($quit): void {
                $quit();
            }, null);
            self::$boundQuit = $this;
        }
    }

    protected function frame(): ?RavenWindowFrame
    {
        return (is_null($this->window) || $this->window === 0) ? null : RavenWindowFrame::of($this->window);
    }

    public function release(): void
    {
        if ($this->released) {
            return;
        }

        $this->released = true;

        if ($this->bar !== 0) {
            $this->frame()?->removeMenuBar($this->bar);
            Rwidget_destroy($this->bar);
            $this->bar = 0;
        }

        if (self::$boundQuit === $this) {
            Raction_unbind('app.quit');
            self::$boundQuit = null;
        }

        $this->quit = null;
        $this->shown = false;
        $this->itemsById = [];
    }

    public function supports(StandardKind $kind): bool
    {
        return !$kind->isMacOnly() || $this->mac;
    }

    /**
     * @param list<MenuNode> $nodes
     */
    protected function populateMenu(
        int $target,
        array $nodes,
        bool $ancestorsEnabled,
        bool $mac,
        Closure $onActivate,
    ): void {
        foreach ($nodes as $node) {
            if (!$node->shownOn($mac)) {
                continue;
            }

            if ($node instanceof Separator) {
                Rmenu_add_separator($target);

                continue;
            }

            if ($node instanceof Menu) {
                $submenu = Rmenu_add_menu($target, $node->title);
                $this->populateMenu($submenu, $node->items, $ancestorsEnabled && $node->enabled, $mac, $onActivate);

                if (!is_null($node->id)) {
                    $this->itemsById[$node->id] = [$submenu];
                }

                continue;
            }

            if ($node instanceof Item || $node instanceof StandardItem || $node instanceof About) {
                $item = Rmenu_add_item($target, (string) $node->label);
                Rwidget_set_enabled($item, ($ancestorsEnabled && $node->enabled) ? 1 : 0);

                if (!($node instanceof About) && !is_null($node->shortcut)) {
                    Rmenu_item_set_shortcut_text($item, $node->shortcut->toSpec());
                }

                Rmenu_item_set_clicked_callback($item, static fn() => $onActivate($node->id, null), null);
                $this->itemsById[$node->id] = [$item];

                continue;
            }

            if ($node instanceof Toggle) {
                $item = Rmenu_add_item($target, $node->label);
                Rmenu_item_set_checkable($item, 1);
                Rmenu_item_set_checked($item, $node->checked ? 1 : 0);
                Rwidget_set_enabled($item, ($ancestorsEnabled && $node->enabled) ? 1 : 0);

                if (!is_null($node->shortcut)) {
                    Rmenu_item_set_shortcut_text($item, $node->shortcut->toSpec());
                }

                Rmenu_item_set_clicked_callback($item, static fn() => $onActivate($node->id, null), null);
                $this->itemsById[$node->id] = [$item];

                continue;
            }

            if ($node instanceof Choice) {
                $enabled = ($ancestorsEnabled && $node->enabled) ? 1 : 0;
                $items = [];

                foreach ($node->options as $optionValue => $optionLabel) {
                    $value = (string) $optionValue;
                    $item = Rmenu_add_item($target, $optionLabel);
                    Rmenu_item_set_checkable($item, 1);
                    Rmenu_item_set_checked($item, $node->selected === $value ? 1 : 0);
                    Rwidget_set_enabled($item, $enabled);
                    Rmenu_item_set_clicked_callback($item, static fn() => $onActivate($node->id, $value), null);
                    $items[] = $item;
                }

                $this->itemsById[$node->id] = $items;
            }
        }
    }
}
