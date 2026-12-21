# Agent guidance — jovian/topside-raven

1. Read [the package index](.okf/index.md) and the relevant Topside contracts. Keep the provider responsible for configuration, bridge registration and input driver registration. Each application shell starts its own kind of session and attaches its resources to the event loop.
2. Raven runs once per process. Respect the difference between staging a drawing surface and opening a widget window. Release surfaces and windows before shutdown. Stop the wake thread before Raven exits.
3. Install libraven through the PIE package `php-io-extensions/raven`. Check the actual extension version and media functions. Keep sibling Jovian drivers out of Composer, tests and CI. Pixel conversion in tests belongs in the test fixture using ext-yuv.
4. Follow [the testing runbook](.okf/runbooks/testing.md). Work in a disposable copy and run each test file in its own process. On macOS obtain Angel's go-ahead before opening visible windows. Use one window at a time. Preserve real media, event, native viewport and partial-frame checks. Avoid timing thresholds and machine-specific assertions.
5. Keep three Ubuntu jobs for PHP 8.4, 8.5 and 8.6. Preserve branch-only pushes, exact-commit reuse on main, cancellation and full manual runs. Verify dependencies before Composer and keep Xvfb for native handles.
6. Update the README and knowledge notes with public behaviour or dependency changes. Update the security model when access to input, media or native resources changes.
