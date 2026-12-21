---
type: Configuration
title: Configuration
description: r_init.backend — the renderer backend Raven starts on, by name.
resource: config/raven.php
tags: [raven, config, publish, provider]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-09T22:25:00Z }
sources:
  - id: config
    resource: config/raven.php
    title: raven config
  - id: provider
    resource: src/Providers/RavenServiceProvider.php
    title: RavenServiceProvider
  - id: bridge
    resource: src/Windowing/RavenWindowBridge.php
    title: RavenWindowBridge
  - id: api
    resource: src/Windowing/RavenWindowingAPI.php
    title: RavenWindowingAPI
---

# Keys

`config/raven.php`, merged under `ui-toolkits.libraries.raven`.[^provider]

| Key | Default | Meaning |
|---|---|---|
| `r_init.backend` | `env('RAVEN_BACKEND', 'default')` | the backend `Rinit()` starts on |

The bridge reads the key in its constructor; with no config bound it falls back to `['r_init' => ['backend' => 'default']]`.[^bridge]

# Backend names

A name, not a constant, so the config file loads where the extension is not loaded. `RavenWindowingAPI::init()` maps it to `R_BACKEND_` + the name in upper case:[^api]

| Name | Constant |
|---|---|
| `default` | `R_BACKEND_DEFAULT` |
| `metal` | `R_BACKEND_METAL` |
| `vulkan` | `R_BACKEND_VULKAN` |
| `webgl` | `R_BACKEND_WEBGL` |
| `null` | `R_BACKEND_NULL` |
| `custom` | `R_BACKEND_CUSTOM` |

A name with no constant → `bringOnline()` is `false`, Raven is not started, a warning is logged.

# Publish

`surface-config` → the application's config path.[^provider]

# Related

* [overview](/overview.md) · [connecting](/connecting.md)

[^config]: raven config
[^provider]: RavenServiceProvider
[^bridge]: RavenWindowBridge
[^api]: RavenWindowingAPI
