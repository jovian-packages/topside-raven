---
type: Module
title: Input
description: Raven's input driver for topside's Input component — the window's event hook sees every key, text and mouse event before any widget; Raven reads no game controllers.
resource: src/Input/RavenInput.php
tags: [raven, input, keyboard, mouse]
status: draft
generated: { by: claude-code/claude-opus-5-5, at: 2026-12-15T01:30:00Z }
sources:
  - id: driver
    resource: src/Input/RavenInput.php
    title: RavenInput
  - id: test
    resource: tests/Feature/RavenInputTest.php
    title: RavenInputTest
---

# The driver

`RavenInput` implements topside's `WatchesKeyboards` and `WatchesPointers`; Raven reads no game controllers, so an application on Raven names another driver for them. The provider adds it to `Surface\Input\InputManager` as `raven`, made with the container's `RavenWindowBridge`.[^driver]

# How events are seen

`Rwindow_set_event_hook()` on the window (`RavenWindow::id()`) sees every input event of the window, mouse, wheel, keys and text, before any widget (`raven_window.h:811-818`, `window.c:1890-1895`). The hook answers `R_FALSE`, so Raven delivers each as it would. It is set when the window is first watched and taken away when neither device is. A window has one hook, and Raven has no call that reads it, so the driver's is the window's while it watches: an application's own hook on a watched window is replaced, and not put back.[^driver]

- **Keys.** Raven's `R_KEY_*`, mapped in the driver. Raven makes its key from the key code on macOS (`cocoa_platform.m:139-140`), so it is the key's place there; on X11 and Wayland from the active layout's symbol (`x11_platform.c:1615`, `wayland_platform.c:1525`), so a letter key follows the layout there. Its text is right on every layout. On a layout whose letters are not Latin, a Cyrillic or Greek one, X11 and Wayland name a letter key `R_KEY_UNKNOWN` (`x11_platform.c:1612-1621`), so it reports no key, though its text arrives; only Raven, falling back to the first layout group, could name it.
- **Modifiers.** `R_MOD_*`; on macOS Raven's Ctrl is the Control key and its Super the Command key (`cocoa_platform.m:95-97`).
- **Text.** Raven always reports typed text as `R_EVENT_TEXT`, so text entry is the driver's own. The package requires ext-mbstring for `mb_chr()`.
- **Mouse.** A position is Raven's logical units, a point divided by Raven's own interface scale, so it is multiplied by `Rget_ui_scale()`. `R_MOUSE_X1` and `X2` are back and forward. A drag Raven hands to the window system for dragging out of the window takes the pointer before the hook (`window.c:1905`), so a button held into it is let go only by topside's focus rule or the next press.
- **Wheel.** Raven's x is positive to the left on macOS and X11 (`cocoa_platform.m:576`, `x11_platform.c:1685`), so it is negated, as the other drivers turn it; its y is positive away from the person. With `wheel_precise` Raven gives lines of 48 logical units (`platform.h:253`), which are made points.

# Tested

`RavenInputTest` stages one window and drives it with Raven's own inject calls, which go through the window's hook first: a key, text, a move, a button and the wheel, and text with entry off. A refusal opens none. 2 passed on the Mac and gamingpc (X11), 2026-12-14; fnk has no ext-raven. Real keys, typing, a click and the wheel were checked on a staged window on both with Quartz events and xdotool.[^test]

[^driver]: RavenInput
[^test]: RavenInputTest
