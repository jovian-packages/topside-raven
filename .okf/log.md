# jovian/topside-raven Update Log

## 2026-12-22

* **0.12.1** requires `ext-raven` `^0.12.0` alone; the 0.12.0 release still accepted 0.11.2. Raven 0.12.0 builds on PHP 8.6 as it is, so the offset macro flag is gone from the README and CI. CI checks that the built extension reports 0.12.

## 2026-12-21

* **0.12.0** uses published Surface and Voyager 0.12 components and Pest 5. PIE's Raven 0.12.x branch provides ext-raven 0.11.2. The PHP 8.6 build uses the standard C offset macro and a PHP 8.5 PIE host.
* **Tests** use ext-yuv directly through a test-only pixel converter. The event-loop checks verify delivery without elapsed-time thresholds. On macOS each NTS run on PHP 8.4, 8.5 and 8.6 passed 33 headless tests with five thread skips. All eight sleeper tests passed separately on PHP 8.4 ZTS. The PHP 8.6 native drawing-surface file passed three tests. The initial canvas run exposed a layout change after attachment, so the fixture now waits for stable surface generations before preparing its frame. The PHP 8.6 canvas rerun passed all 45 assertions.
* **CI** runs the Unit and Feature files in separate processes on virtual X11 displays across three Ubuntu jobs. See [testing](runbooks/testing.md).

## 2026-12-15
* **Media**: `RavenVideo` and `RavenAudio` play `<Video>` and `<Audio>` with Raven's own media player (AVFoundation on the Mac, GStreamer on Linux), step 6 of `designs/media.md` in venusian/topside. Requires `ext-raven` ^0.11.2. The recording's controls are set when the player tells of a change and when the application moves it; after a move while paused they are read again 0.2 s later, which GStreamer needs. `RavenToolkitWidgetsTest` plays both. [overview](/overview.md), [testing](/runbooks/testing.md)

## 2026-12-14
* **Labels**: Raven draws a label's text from the label's top edge and has no vertical text setting, so `RavenLabel` is centered in its slot and lines up with the controls beside it; inside a border it is centered there, and the border fills the slot. An `align` in the style still decides. [testing](/runbooks/testing.md)
* **Padding, background, corners, outline and spacing**: a Raven box has a spacing of its own (`Rpanel_set_spacing`) and no padding. A primitive given padding, a background, rounded corners or an outline is put inside a Raven border, and the border takes its place in the parent (`RavenSlot`). Containers add, move, hide and destroy `RavenSlot::of($child)`, never `$child->native()`; a container whose slots hold more than the style says sets them again in `placeChildAgain()`. The border is made transparent, as Raven gives one its theme's panel color. `RavenFixed` places children by slot. `RavenToolkitWidgetsTest` reads the positions back: gamingpc, NTS and ZTS, and the Mac, headless. [testing](/runbooks/testing.md)
* **Presenting**: a staged window and a canvas show a pixel surface's frames (`OutputsPixels`) through `TexturePixels`, step 6 of `designs/pixel-muxing.md` in venusian/topside. A pixel surface's stage has a viewport in texture mode and no handle; a shader surface's stays native. The format stated is `ABGR8888_STRAIGHT`. `RavenPresentTest` and `RavenCanvasTest` read the colors back with `Rwindow_capture()`: gamingpc, NTS and ZTS; `RavenPresentTest` also on the Mac, headless. [overview](/overview.md), [testing](/runbooks/testing.md)
* **Input**: `RavenInput`, topside's `raven` input driver: the window's event hook for keys, text and the mouse, before any widget. Requires `venusian-surface/input`. `RavenInputTest` passed on the Mac and gamingpc. [input](/input.md)

## 2026-12-10
* **Requirements**: `composer.json` requires what `src/` imports: `venusian-surface/contracts`, `drawing` and `windowing` from 0.11.6, `venusian-voyager/contracts` and `nuts-and-bolts` from 0.11.2. `ext-appkit` is suggested for the Dock action; `ext-posi` is dropped, nothing uses it. [overview](/overview.md)
* **Drawing surface**: the window hosts a `Surface\Contracts\Drawing\DrawingSurface` queued before `stage()` (design `designs/drawing-surface.md` in venusian/topside). A stage with a surface has a `VIEWPORT` widget in native mode (`Rviewport_set_native`) as the window's whole content; every surface is given the handle of that child window from `Rviewport_get_native_handle`: its `CAMetalLayer` on Cocoa (`COCOA_LAYER`), its window id with the `Display*` on X11, its `wl_surface` with the `wl_display` on Wayland. A stage whose viewport cannot go native is refused and its window closed. Raven lends no memory and has no creation switch for a named API, so a named one is refused before a window is made. Size: `Rviewport_get_pixel_size`, `Rwindow_get_scale`. `open()` refuses while a surface is queued. Requires `venusian-surface/drawing`. [testing](/runbooks/testing.md)

## 2026-12-09
* **Creation**: bundle seeded for the connection phase of 0.11 — [overview](/overview.md), [connecting](/connecting.md), [configuration](/configuration.md), [testing](/runbooks/testing.md). `RavenWindowBridge` over `RavenWindowingAPI`; 12 passed on Homebrew PHP 8.4 ZTS.
