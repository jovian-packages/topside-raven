# Security Policy

## Supported versions

Venusian is pre-1.0. No 0.x release receives security fixes or advisories. Fixes land in the
next release line. Security support starts with 1.0.

| Version | Security fixes |
|---------|----------------|
| < 1.0   | No             |

## Reporting a vulnerability

Please don't open a public issue for a security problem.

Use **Report a vulnerability** on this repository's **Security** tab to report it privately. If that isn't available, email **info@projectsaturnstudios.com**.

Include what you found, the affected version, and steps to reproduce. Reports are read and
weighed for the release line in development. Before 1.0 there is no response-time commitment.

## Security model

- **Window input.** Key and text events can contain sensitive data. Avoid recording raw events or including them in reports. Raven's input driver listens to the application's own windows.
- **Files and media.** Restrict file paths and media locations to sources the application is allowed to open. Raven delegates playback to platform libraries. Keep the native extension, operating system and codecs updated.
- **Native resources.** Treat window handles, texture addresses, dimensions and row strides as trusted application data. Keep backing memory alive through presentation. Detach surfaces and close windows before shutting down the library.
- **Reports.** Include the OS and window system, PHP version and thread mode, Raven extension and library versions, backend and a minimal reproducer. Replace private recordings, screenshots and credentials with synthetic examples.
