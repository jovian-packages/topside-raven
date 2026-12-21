<?php

namespace Jovian\UIToolkits\Raven\Windowing;

use Jovian\UIToolkits\Raven\UI\RavenSlot;

/**
 * What a toolkit window holds: its menu bar first and its content filling the rest.
 *
 * A Raven window has one content widget, and Raven shows the first menu bar it finds in that
 * widget's tree. So the bar and the content share a vertical box, made the first time either is
 * shown in the window and let go of when both are gone.
 */
class RavenWindowFrame
{
    /** @var array<int, self> by window */
    private static array $frames = [];

    private int $box;

    private int $menuBar = 0;

    private int $content = 0;

    private function __construct(
        private readonly int $window,
    ) {
        $this->box = Rwidget_create(R_WIDGET_VBOX);
        Rwindow_set_content($window, $this->box);
    }

    public static function of(int $window): self
    {
        return self::$frames[$window] ??= new self($window);
    }

    public function showMenuBar(int $menuBar): void
    {
        if ($this->menuBar !== $menuBar) {
            if ($this->menuBar !== 0) {
                Rwidget_remove_child($this->box, $this->menuBar);
            }

            $this->menuBar = $menuBar;
            Rwidget_insert_child($this->box, $menuBar, 0);
        }
    }

    public function removeMenuBar(int $menuBar): void
    {
        if ($this->menuBar === $menuBar) {
            Rwidget_remove_child($this->box, $menuBar);
            $this->menuBar = 0;
            $this->letGoWhenEmpty();
        }
    }

    public function showContent(int $content): void
    {
        if ($this->content !== $content) {
            if ($this->content !== 0) {
                Rwidget_remove_child($this->box, RavenSlot::outer($this->content));
            }

            $this->content = $content;
            Rwidget_add_child($this->box, RavenSlot::outer($content));
            Rslot_set_fill(RavenSlot::outer($content), 1.0);
        }
    }

    public function removeContent(int $content): void
    {
        if ($this->content === $content) {
            Rwidget_remove_child($this->box, RavenSlot::outer($content));
            $this->content = 0;
            $this->letGoWhenEmpty();
        }
    }

    private function letGoWhenEmpty(): void
    {
        if ($this->menuBar === 0 && $this->content === 0) {
            Rwindow_set_content($this->window, R_INVALID_ID);
            Rwidget_destroy($this->box);
            unset(self::$frames[$this->window]);
        }
    }
}
