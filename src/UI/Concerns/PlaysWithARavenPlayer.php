<?php

namespace Jovian\UIToolkits\Raven\UI\Concerns;

/**
 * A media widget over one of Raven's players, which Raven turns once a frame and which tells what
 * changed from there. A person may use the widget's controls, so the volume and whether it is muted are
 * the player's own.
 */
trait PlaysWithARavenPlayer
{
    protected int $player = 0;

    /** Whether the last mail said that it plays. */
    private bool $toldPlaying = false;

    /** Where to go once the source is open, which Raven does not remember itself. */
    private ?float $awaitedPlace = null;

    /** The timer that reads the place again after a move, or 0. */
    private int $reading = 0;

    /** Sets the controls to what the player does. */
    abstract protected function follow(): void;

    public function position(): float
    {
        return $this->awaitedPlace ?? Rmedia_player_get_position($this->player);
    }

    public function duration(): ?float
    {
        $duration = Rmedia_player_get_duration($this->player);

        return ($duration > 0.0) ? $duration : null;
    }

    public function setVolume(float $volume): static
    {
        $this->hear();

        return parent::setVolume($volume);
    }

    public function volume(): float
    {
        $this->hear();

        return parent::volume();
    }

    public function setMuted(bool $muted): static
    {
        $this->hear();

        return parent::setMuted($muted);
    }

    public function isMuted(): bool
    {
        $this->hear();

        return parent::isMuted();
    }

    protected function listenToPlayer(int $player): void
    {
        $this->player = $player;
        Rmedia_player_set_event_callback($player, function (int $player, int $event): void {
            $this->happened($event);
        }, null);
    }

    protected function applySource(?string $source): void
    {
        $this->toldPlaying = false;
        $this->awaitedPlace = null;

        // A source that cannot be opened is told of by the player, as one that stops playing is.
        if (is_null($source)) {
            Rmedia_player_close($this->player);
        } elseif (preg_match('#^[a-z][a-z0-9+.-]*://#i', $source) === 1) {
            Rmedia_player_load_url($this->player, $source);
        } else {
            Rmedia_player_load_file($this->player, $source);
        }
    }

    protected function applyPlay(): void
    {
        Rmedia_player_play($this->player);
    }

    protected function applyPause(): void
    {
        Rmedia_player_pause($this->player);
    }

    protected function applySeek(float $seconds): void
    {
        if (Rmedia_player_get_state($this->player) === R_MEDIA_LOADING) {
            $this->awaitedPlace = $seconds;
        } else {
            Rmedia_player_seek($this->player, $seconds);
        }
    }

    protected function applyVolume(float $volume): void
    {
        Rmedia_player_set_volume($this->player, $volume);
    }

    protected function applyMuted(bool $muted): void
    {
        Rmedia_player_set_muted($this->player, $muted ? R_TRUE : R_FALSE);
    }

    protected function applyLoop(bool $loop): void
    {
        Rmedia_player_set_loop($this->player, $loop ? R_TRUE : R_FALSE);
    }

    protected function happened(int $event): void
    {
        if ($event === R_MEDIA_EVENT_LOADED) {
            if (!is_null($this->awaitedPlace)) {
                Rmedia_player_seek($this->player, $this->awaitedPlace);
                $this->awaitedPlace = null;
            }
        } elseif ($event === R_MEDIA_EVENT_STATE) {
            $this->look(Rmedia_player_get_state($this->player));
        } elseif ($event === R_MEDIA_EVENT_ERROR) {
            $this->toldPlaying = false;
            $this->failed(Rmedia_player_get_error($this->player) ?: "[{$this->source}] could not be played.");
        } elseif (($event === R_MEDIA_EVENT_TIME) && !$this->toldPlaying) {
            $this->readPlaceAgain();
        }
    }

    protected function letPlayerGo(): void
    {
        Rmedia_player_set_event_callback($this->player, null, null);
        $this->player = 0;

        if ($this->reading !== 0) {
            Rtimer_destroy($this->reading);
            $this->reading = 0;
        }
    }

    /**
     * Moved while it does not play, GStreamer says the old place for a moment, and Raven tells of a place
     * only once. The controls are set again when the new one is known.
     */
    private function readPlaceAgain(): void
    {
        if ($this->reading === 0) {
            $this->reading = Rtimer_create(0.2, R_FALSE, function (): void {
                $this->reading = 0;
                $this->follow();
            }, null);
        }
    }

    /**
     * Posts what the player does now, when it is not what was last told.
     */
    private function look(int $state): void
    {
        if (!$this->toldPlaying && ($state === R_MEDIA_PLAYING)) {
            $this->toldPlaying = true;
            $this->startedPlaying();
        } elseif ($this->toldPlaying && ($state === R_MEDIA_PAUSED)) {
            $this->toldPlaying = false;
            $this->paused();
        } elseif ($this->toldPlaying && ($state === R_MEDIA_ENDED)) {
            $this->toldPlaying = false;
            $this->ended();
        }
    }

    /**
     * Takes over the volume a person set with the controls. Raven keeps it in fewer digits than PHP.
     */
    private function hear(): void
    {
        if ($this->player !== 0) {
            $volume = Rmedia_player_get_volume($this->player);

            if (abs($volume - $this->volume) > 0.0001) {
                $this->volume = $volume;
            }

            $this->muted = Rmedia_player_is_muted($this->player) === R_TRUE;
        }
    }
}
