<?php

namespace Jovian\UIToolkits\Raven\UI;

use Surface\Toolkits\UI\TKVideo;
use Jovian\UIToolkits\Raven\UI\Concerns\PlaysWithARavenPlayer;

/**
 * Raven's VideoView, with Raven's controls over the picture. It is 320 by 180 until its style or its
 * container gives it a size; Raven would give it the size of each source once that is open.
 */
class RavenVideo extends TKVideo
{
    use PlaysWithARavenPlayer;

    protected int $widget = 0;

    public function native(): int
    {
        return $this->widget;
    }

    protected function bootstrapNative(): void
    {
        $this->widget = Rvideo_view_create();
        Rwidget_set_size($this->widget, 320.0, 180.0);
        $this->listenToPlayer(Rvideo_view_get_player($this->widget));
    }

    protected function applyControls(bool $controls): void
    {
        Rvideo_view_set_controls($this->widget, $controls ? R_TRUE : R_FALSE);
    }

    protected function applyVisible(bool $visible): void
    {
        Rwidget_set_visibility(RavenSlot::outer($this->widget), $visible ? R_VISIBLE : R_COLLAPSED);
    }

    protected function applyEnabled(bool $enabled): void
    {
        Rwidget_set_enabled($this->widget, $enabled ? 1 : 0);
    }

    /**
     * Raven's controls follow the player by themselves; told their full screen state, they do so now.
     */
    protected function follow(): void
    {
        Rvideo_view_set_fullscreen($this->widget, Rvideo_view_is_fullscreen($this->widget));
    }

    protected function destroyNative(): void
    {
        if ($this->widget !== 0) {
            $this->letPlayerGo();
            Rwidget_destroy(RavenSlot::outer($this->widget));
            $this->widget = 0;
        }
    }
}
