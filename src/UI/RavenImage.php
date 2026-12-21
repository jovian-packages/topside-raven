<?php

namespace Jovian\UIToolkits\Raven\UI;

use Surface\Toolkits\UI\TKImage;

class RavenImage extends TKImage
{
    protected int $handle = 0;

    /** The texture the image shows, or null when it shows none. */
    protected ?int $texture = null;

    public function native(): int { return $this->handle; }

    protected function bootstrapNative(): void
    {
        $this->handle = Rwidget_create(R_WIDGET_IMAGE);
        if (!is_null($this->file)) {
            $this->applyFile($this->file);
        }
    }

    protected function applyFile(?string $file): void
    {
        $this->releaseTexture();

        if (!is_null($file) && is_file($file)) {
            $texture = Rtexture_create_from_file($file);
            if ($texture !== R_INVALID_ID) {
                $this->texture = $texture;
            }
        }

        Rimage_set_texture($this->handle, $this->texture ?? R_INVALID_ID);
    }

    private function releaseTexture(): void
    {
        if (!is_null($this->texture)) {
            Rimage_set_texture($this->handle, R_INVALID_ID);
            Rtexture_destroy($this->texture);
            $this->texture = null;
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
        $this->releaseTexture();
        if ($this->handle !== 0) {
            Rwidget_destroy(RavenSlot::outer($this->handle));
            $this->handle = 0;
        }
    }
}
