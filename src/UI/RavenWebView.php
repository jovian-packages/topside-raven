<?php

namespace Jovian\UIToolkits\Raven\UI;

use Surface\Toolkits\UI\TKWebView;

class RavenWebView extends TKWebView
{
    protected int $handle = 0;

    public function native(): int { return $this->handle; }

    protected function bootstrapNative(): void
    {
        $this->handle = Rsystem_web_view_create();
        Rsystem_web_view_set_event_callback($this->handle, function (int $widget, int $event): void {
            if ($event === R_SYSTEM_WEB_VIEW_LOADED) {
                $this->loaded(Rsystem_web_view_get_url($this->handle) ?? ($this->url ?? ''));
            } elseif ($event === R_SYSTEM_WEB_VIEW_FAILED) {
                $this->failed(Rsystem_web_view_get_error($this->handle) ?? 'The page could not be loaded.');
            }
        }, null);

        if (!is_null($this->url)) {
            $this->applyUrl($this->url);
        }
    }

    protected function applyUrl(string $url): void
    {
        Rsystem_web_view_load_url($this->handle, $url);
    }

    protected function applyHtml(string $html, ?string $baseUrl): void
    {
        Rsystem_web_view_load_html($this->handle, $html, $baseUrl);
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
            Rsystem_web_view_set_event_callback($this->handle, null, null);
            Rwidget_destroy(RavenSlot::outer($this->handle));
            $this->handle = 0;
        }
    }
}
