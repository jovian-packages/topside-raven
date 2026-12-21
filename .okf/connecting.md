---
type: Guide
title: Bringing Raven online
description: bringOnline() and takeOffline() on RavenWindowBridge — what online means for Raven, the process-wide mark, the Dock icon on macOS, what is logged.
tags: [raven, online, offline, dock, logging]
status: draft
generated: { by: codex, at: 2026-12-21T21:22:42+00:00 }
sources:
  - id: bridge
    resource: src/Windowing/RavenWindowBridge.php
    title: RavenWindowBridge
  - id: api
    resource: src/Windowing/RavenWindowingAPI.php
    title: RavenWindowingAPI
  - id: tests
    resource: tests/Unit/RavenWindowBridgeTest.php
    title: bridge tests
  - id: dock
    resource: src/Actions/macOS/RemoveDockIcon.php
    title: RemoveDockIcon
---

# Online

`bringOnline()`:[^bridge]

1. Already online in this process → `true`, nothing called.
2. `init($backend)` with `r_init.backend` from [configuration](/configuration.md).[^api]
3. `true` when Raven is running; otherwise `false` and a warning carrying the backend name and Raven's last error.

`Rinit()` on a running library fails (`R_ERROR_INVALID_OPERATION`, `Rinit: already initialized`), so `init()` asks `Ris_initialized()` first.

# Offline

`takeOffline()` refuses shutdown while any window is provisioned. It releases the sleeper before stopping Raven, clears the process mark and runs `RemoveDockIcon` on success.[^bridge]

`Rinit()` works again after `Rshutdown()`: online → offline → online works.[^tests]

# One mark for the process

Raven is started once for the whole process. Whether it is online is kept by `WindowingLibraryConnectionBridge`, once per bridge class: `occupied()` reads it, `occupy()` writes it. Two `RavenWindowBridge` objects give the same answer, and the second one's `bringOnline()` calls nothing.[^tests]

# Dock icon on macOS

`Rinit()` makes the process a Dock application on macOS; `Rshutdown()` leaves the icon. `takeOffline()` removes it through `RemoveDockIcon`.[^dock] The next `Rinit()` brings it back with no call from the package (watched through `lsappinfo`, Darwin 24.4).

`RemoveDockIcon::run()` acts only when `device_os_family()` is `mac` and the appkit extension is loaded: it sets the shared `NSApplication` to the `PROHIBITED` activation policy and answers whether it reads back. Anywhere else it does nothing and answers `false`. The package does not require ext-appkit.[^dock]

# Logged

`logFailure()` on the base class: a `warning` through `app('log')`, when the application has one.[^bridge]

| Call | When it answers `false` | Context |
|---|---|---|
| `bringOnline()` | Raven is not running after `init()` | `backend`, `reason` |
| `takeOffline()` | Raven still running after `shutdown()` | `reason` |

# Related

* [overview](/overview.md) · [configuration](/configuration.md)

[^bridge]: RavenWindowBridge
[^api]: RavenWindowingAPI
[^tests]: bridge tests
[^dock]: RemoveDockIcon
