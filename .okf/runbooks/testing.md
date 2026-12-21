---
type: Runbook
title: Testing
description: Exercise Raven in isolated PHP processes against a live display or headless capture.
tags: [testing, pest, raven]
status: draft
generated: { by: codex, at: 2026-12-21T21:22:42+00:00 }
---

# Prerequisites

Use the [PIE instructions](../../README.md#install) for the target PHP. Check `php --ri raven` before Composer. The bindings need the media functions introduced in 0.11.2. Linux playback uses system GStreamer and its codecs through Raven itself.

Load mbstring, POSI and YUV. Use epoll on Linux or kqueue on macOS for a real loop descriptor. Verify the modules in the same CLI that runs Pest. Thread-only cases need ZTS and parallel.

# Workbench

From the repository root run

```bash
workbench="$(mktemp -d)"
cp -R composer.json config src tests "$workbench/"
cd "$workbench"
composer update --prefer-stable --no-interaction --no-progress
php -d memory_limit=128M vendor/bin/pest --ci tests/Unit/RavenWindowBridgeTest.php
```

Keep the published version constraints. Discard the workbench after testing.

# Displays and isolation

Run one file per process. Raven owns process-wide state. On macOS obtain Angel's go-ahead for visible windows and run each approved file alone, once. Window, WindowOpen, Commit and several feature tests create windows. Use `RAVEN_HEADLESS=1` for offscreen window capture where supported. Leave that flag unset for sleeper tests and native viewport checks.

- RavenDrawingSurfaceTest and RavenCanvasTest need a native child window. On Linux run under X11 with Vulkan. The canvas needs a settled layout before allocating a frame for its pixel dimensions.
- RavenPresentTest and RavenCanvasTest use POSI buffers and a test-only ext-yuv converter through Topside's muxing manager. Check both changed and unchanged pixels.
- RavenToolkitWidgetsTest exercises control events, dialogs, resize and muted audio and video playback. The Linux runner supplies GStreamer, MP4 demuxing, H.264 and AAC decoding and WAV parsing.
- RavenSleeperTest checks pipe delivery. Five tests skip on NTS. Run this file separately with ZTS and parallel to verify the thread path.

# CI

PIE builds Raven in a fresh directory under `RUNNER_TEMP`. The job points a temporary INI file at the built module, checks it with `php --ri raven` and exports the scan path for Composer and Pest. Keep `pie build` here. A system-wide `pie install` can prompt for sudo after a successful build, which fails on a non-interactive runner.

[tests.yml](../../.github/workflows/tests.yml) runs all Unit and Feature files separately on Xvfb with PHP 8.4, 8.5 and 8.6. Each job checks the exact default-branch push result when main receives a push. Only verified success permits reuse. Tags skip tests. Pull requests and manual dispatches get fresh runs.
