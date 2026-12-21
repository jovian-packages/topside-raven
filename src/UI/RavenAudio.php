<?php

namespace Jovian\UIToolkits\Raven\UI;

use Surface\Toolkits\UI\TKAudio;
use Jovian\UIToolkits\Raven\UI\Concerns\PlaysWithARavenPlayer;

/**
 * A recording: a player and a row of controls, play or pause, the time, the place in it, and the volume.
 * Raven has controls only over a picture, so the row is made here of the same widgets and icons. Without
 * controls the row is gone from its container, and the recording still plays.
 */
class RavenAudio extends TKAudio
{
    use PlaysWithARavenPlayer {
        happened as private playerHappened;
        applySource as private applyPlayerSource;
        applySeek as private applyPlayerSeek;
        applyVolume as private applyPlayerVolume;
        applyMuted as private applyPlayerMuted;
    }

    protected int $widget = 0;

    protected int $playButton = 0;

    protected int $time = 0;

    protected int $place = 0;

    protected int $muteButton = 0;

    protected int $loudness = 0;

    private int $playIcon = 0;

    private int $muteIcon = 0;

    /** Whether the controls are being set to what the player does, and not by a person. */
    private bool $following = false;

    public function native(): int
    {
        return $this->widget;
    }

    protected function bootstrapNative(): void
    {
        $this->listenToPlayer(Rmedia_player_create());
        $this->widget = Rwidget_create(R_WIDGET_HBOX);
        Rpanel_set_spacing($this->widget, 4.0);
        // As wide as a video; as high as its controls.
        Rwidget_set_size($this->widget, 320.0, -1.0);
        Rwidget_set_visibility($this->widget, R_COLLAPSED);

        [$this->playButton, $this->playIcon] = $this->makeButton('play', function (): void {
            $this->isPlaying() ? $this->pause() : $this->play();
        });

        $this->time = Rwidget_create(R_WIDGET_LABEL);
        $this->addControl($this->time, 'time');

        $this->place = $this->makeSlider('seek', fn (float $seconds) => $this->seek($seconds));
        Rslot_set_fill($this->place, 1.0);

        [$this->muteButton, $this->muteIcon] = $this->makeButton('mute', function (): void {
            $this->setMuted(!$this->isMuted());
        });

        $this->loudness = $this->makeSlider('volume', function (float $volume): void {
            $this->setVolume($volume)->setMuted(false);
        });
        Rwidget_set_size($this->loudness, 72.0, -1.0);
        $this->follow();
    }

    protected function applySource(?string $source): void
    {
        $this->applyPlayerSource($source);
        $this->follow();
    }

    protected function applySeek(float $seconds): void
    {
        $this->applyPlayerSeek($seconds);
        $this->follow();
    }

    protected function applyControls(bool $controls): void
    {
        $this->applyVisible($this->isVisible());
    }

    protected function applyVolume(float $volume): void
    {
        $this->applyPlayerVolume($volume);
        $this->follow();
    }

    protected function applyMuted(bool $muted): void
    {
        $this->applyPlayerMuted($muted);
        $this->follow();
    }

    protected function applyVisible(bool $visible): void
    {
        Rwidget_set_visibility(RavenSlot::outer($this->widget), ($visible && $this->controls) ? R_VISIBLE : R_COLLAPSED);
    }

    protected function applyEnabled(bool $enabled): void
    {
        Rwidget_set_enabled($this->widget, $enabled ? 1 : 0);
    }

    protected function destroyNative(): void
    {
        if ($this->widget !== 0) {
            $player = $this->player;
            $this->letPlayerGo();
            Rmedia_player_destroy($player);
            Rwidget_destroy(RavenSlot::outer($this->widget));
            $this->widget = 0;
        }
    }

    protected function happened(int $event): void
    {
        $this->playerHappened($event);
        $this->follow();
    }

    /**
     * @return array{int, int} the button and the image in it
     */
    private function makeButton(string $name, callable $clicked): array
    {
        $button = Rwidget_create(R_WIDGET_BUTTON);
        $icon = Rwidget_create(R_WIDGET_IMAGE);
        Rwidget_add_child($button, $icon);
        Rwidget_set_size($icon, 18.0, 18.0);
        Rimage_set_tint_text($icon, R_TRUE);
        Rbutton_set_style($button, R_BUTTON_FLAT);
        Rbutton_set_clicked_callback($button, static function () use ($clicked): void {
            $clicked();
        }, null);
        $this->addControl($button, $name);

        return [$button, $icon];
    }

    private function makeSlider(string $name, callable $moved): int
    {
        $slider = Rwidget_create(R_WIDGET_SLIDER);
        Rslider_set_range($slider, 0.0, 1.0);
        Rslider_set_changed_callback($slider, function (int $slider, float $value) use ($moved): void {
            if (!$this->following) {
                $moved($value);
            }
        }, null);
        $this->addControl($slider, $name);

        return $slider;
    }

    private function addControl(int $control, string $name): void
    {
        Rwidget_set_name($control, $name);
        Rwidget_add_child($this->widget, $control);
        Rslot_set_valign($control, R_VALIGN_CENTER);
    }

    protected function follow(): void
    {
        $this->following = true;

        try {
            $duration = $this->duration() ?? 0.0;
            $muted = $this->isMuted();
            Rimage_set_texture($this->playIcon, Ricon_get($this->isPlaying() ? 'pause' : 'play'));
            Rimage_set_texture($this->muteIcon, Ricon_get($muted ? 'volume-off' : 'volume'));
            Rslider_set_range($this->place, 0.0, ($duration > 0.0) ? $duration : 1.0);
            Rslider_set_value($this->place, $this->position());
            Rwidget_set_enabled($this->place, ($duration > 0.0) ? 1 : 0);
            Rslider_set_value($this->loudness, $muted ? 0.0 : $this->volume());
            Rlabel_set_text($this->time, $this->clock($this->position()).' / '.$this->clock($duration));
        } finally {
            $this->following = false;
        }
    }

    private function clock(float $seconds): string
    {
        $seconds = (int) $seconds;

        return ($seconds >= 3600)
            ? sprintf('%d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds, 60) % 60, $seconds % 60)
            : sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60);
    }
}
