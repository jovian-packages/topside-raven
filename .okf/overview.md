---
type: Package
title: jovian/topside-raven
description: Raven connection for venusian/topside 0.12 — identity, requires, classes, container binding, logging.
resource: composer.json
tags: [raven, toolkit, package]
status: draft
generated: { by: codex, at: 2026-12-21T21:22:42+00:00 }
sources:
  - id: composer
    resource: composer.json
    title: Package manifest
  - id: bridge
    resource: src/Windowing/RavenWindowBridge.php
    title: RavenWindowBridge
  - id: api
    resource: src/Windowing/RavenWindowingAPI.php
    title: RavenWindowingAPI
  - id: provider
    resource: src/Providers/RavenServiceProvider.php
    title: RavenServiceProvider
---

# Identity

| Field | Value |
|---|---|
| Composer | `jovian/topside-raven` **0.12.0**, alias `dev-main` → `0.12.x-dev` |
| PHP | `~8.4.27\|\|^8.5.12` |
| Namespace | `Jovian\UIToolkits\Raven\` → `src/` |
| Provider | `Providers\RavenServiceProvider` (`extra.venusian.providers`) |
| Container | `RavenWindowBridge` singleton (`window-bridge:raven`), `RavenToolkitBridge` singleton (`toolkit-bridge:raven`) |

# Requires

Split components only.[^composer]

| Package | Why |
|---|---|
| `ext-mbstring` | Convert text input with `mb_chr()` |
| `venusian-surface/input` ^0.12.0 | Register the window input driver |
| `ext-raven` ^0.11.2 or ^0.12.0 | the Raven bindings every call in `RavenWindowingAPI` goes to; 0.11.2 is the first with `Rmedia_player_*` and `Rvideo_view_*` |
| `venusian-surface/contracts` ^0.12.0 | a `venusian/topside` component: the windowing and drawing contracts, value objects and states |
| `venusian-surface/drawing` ^0.12.0 | a `venusian/topside` component: `PixelSurface`, `ShaderSurface` |
| `venusian-surface/toolkits` ^0.12.0 | a `venusian/topside` component: `ToolkitAPI`, `ToolkitLibraryConnectionBridge`, `Kit`, `ToolkitMailbox` |
| `venusian-surface/windowing` ^0.12.0 | a `venusian/topside` component: the base classes the bridge, its API, its windows and any sleeper extend |
| `venusian-voyager/contracts` ^0.12.0 | a `venusian/framework` component: `FrameworkCore`, `LoopResource` |
| `venusian-voyager/nuts-and-bolts` ^0.12.0 | a `venusian/framework` component: `ServiceProvider`, `device_os_family()` |

PIE builds libraven into the extension. The 0.12.x branch currently reports 0.11.2. Tests register a small ext-yuv converter for the single texture format Raven accepts.

# Classes

| Class | Role |
|---|---|
| `Windowing\RavenWindowBridge` | extends `Surface\Windowing\WindowingLibraryConnectionBridge`; `bringOnline()` / `takeOffline()` |
| `Windowing\RavenWindowingAPI` | extends `Surface\Windowing\WindowingAPI`; Raven's calls for starting, windows, viewports and frames |
| `Drawing\TexturePixels` | shows a pixel surface's frames as a texture on a viewport, for `RavenWindow` and `RavenCanvas`, which implement `OutputsPixels`. The format is `ABGR8888_STRAIGHT`, so an application names a muxing driver that makes it, through Topside’s muxing manager. Raven takes the whole texture each frame, by address: an ext-raven from before its commit `36e51e8` takes only a string and shows nothing |
| `Toolkits\RavenToolkitBridge` | extends `Surface\Toolkits\ToolkitLibraryConnectionBridge`; alias `toolkit-bridge:raven` |
| `UI\RavenVideo` | `TKVideo` over Raven's `VideoView`, with Raven's own controls over the picture; 320 by 180 until its style or container sizes it |
| `UI\RavenAudio` | `TKAudio` over a Raven media player, with a row made here: play or pause, the time, the place, mute and volume. Without `controls` the row is collapsed and the recording still plays |
| `UI\Concerns\PlaysWithARavenPlayer` | what both share: the player's events become the widget's mail, a seek asked for while the source opens waits for it, and a person's volume and mute are read back from the player. After a move while paused the controls are set again 0.2 s later, as GStreamer tells the old place for a moment |
| `Toolkits\RavenToolkitAPI` | extends `Surface\Toolkits\ToolkitAPI`; native toolkit calls separate from windowing |
| `Providers\RavenServiceProvider` | merges and publishes the config, binds the bridges |
| `Actions\macOS\RemoveDockIcon` | takes the process out of the Dock on a Mac with ext-appkit loaded |

`RavenWindowingAPI`:[^api]

| Method | Does |
|---|---|
| `init(string $backend)` | `true` when Raven is running: already, or after `Rinit()` on the `R_BACKEND_*` constant the name maps to; `false` for a name Raven has no constant for |
| `isInitialized()` | `Ris_initialized()` |
| `shutdown()` | `Rshutdown()` when running; `true` when Raven is left stopped |
| `lastError()` | `Rerror_get_last()` through `Rerror_to_string()`, with its detail |

# Container

`RavenServiceProvider::register()` → `registerSingleton(RavenWindowBridge::class, ...)`, `alias(RavenWindowBridge::class, 'window-bridge:raven')`.[^provider] `app('window-bridge:raven')` → the bridge, built with the application.

# Config

`config/raven.php` → `windowing.libraries.raven` and `ui-toolkits.libraries.raven`. Keys: [configuration](/configuration.md). Publish tag `surface-config`.

# Errors

The bridge throws nothing of its own: `bringOnline()` and `takeOffline()` answer `bool`.[^bridge] A `false` is logged as a warning through the application's `log` service; what each one carries: [connecting](/connecting.md).

# Related

* [connecting](/connecting.md) · [configuration](/configuration.md) · [testing](/runbooks/testing.md)

[^composer]: Package manifest
[^bridge]: RavenWindowBridge
[^api]: RavenWindowingAPI
[^provider]: RavenServiceProvider
