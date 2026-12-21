# jovian/topside-raven

Build windows, menus and controls in [Venusian Topside](https://github.com/VenusianPHP/topside) with Raven. A window can host widgets or stage a drawing surface. A canvas embeds a surface alongside other controls.

## Requirements

- Linux or macOS with PHP `~8.4.27 || ^8.5.12`, including PHP 8.6, and `ext-mbstring`.
- [ext-raven](https://github.com/php-io-extensions/raven) `^0.11.2 || ^0.12.0`. The extension includes libraven. The 0.11.1 release lacks the media bindings.
- A graphical session for native windows. Linux needs X11 headers for the build and a Vulkan implementation for rendering. Raven uses GStreamer for Linux media playback and AVFoundation on macOS.

## Install

Install Raven with [PIE](https://github.com/php/pie). The extension's `0.12.x-dev` branch currently reports version 0.11.2. With PHP 8.4 or 8.5 on PATH, run

```bash
pie install php-io-extensions/raven:0.12.x-dev
php --ri raven
```

For PHP 8.6, PIE 1.4.4 needs a compatible host interpreter. With PHP 8.6's build tools on PATH, use PHP 8.5 to run the PIE PHAR. The flag below maps the older Zend offset macro used by Raven to its standard C equivalent.

```bash
CPPFLAGS=-DXtOffsetOf=offsetof php8.5 /path/to/pie.phar install \
  --with-php-config="$(command -v php-config)" --with-phpize-path="$(command -v phpize)" \
  php-io-extensions/raven:0.12.x-dev
php --ri raven
```

Once the Composer release is available, add it to your Topside project.

```bash
composer require jovian/topside-raven:^0.12.0
```

## Configure

Venusian discovers [RavenServiceProvider](src/Providers/RavenServiceProvider.php) through Composer. Select Raven for the services your application uses.

```dotenv
DEFAULT_WINDOWING_ENGINE=raven
UI_TOOLKITS_DEFAULT_LIBRARY=raven
RAVEN_BACKEND=default
```

The provider registers the window and toolkit bridges and the `raven` input driver. The application shell starts the session and adds resources to the event loop. Keep that work in the shell.

## Use

Inside a running shell with the Raven window bridge online, open a widget window and add a label. Here `$app` is the application container.

```php
use Surface\Contracts\Windowing\WindowOptions;

$window = $app['window-bridge:raven']->window('main');
if (!$window->open(new WindowOptions(title: 'Raven', width: 480, height: 240))) {
    throw new RuntimeException('Could not open the Raven window.');
}

$kit = $app['toolkit-bridge:raven']->kit($window);
$kit->column('root', spacing: 6, padding: 8)->label('greeting', 'Hello Raven');
```

Keep the window open while the shell handles events. Close it with `$window->close()` before taking the bridge offline.

- **Drawing.** For a dedicated drawing window, queue a surface before calling `stage()`. Shader surfaces need a native viewport. Pixel surfaces use tightly packed `ABGR8888_STRAIGHT` rows. Configure a Topside pixel converter when your painter outputs another format.
- **Input.** The driver handles keys, text and pointer events from Raven windows. It declines system-wide input monitoring.
- **Event loop.** Raven polls by default. A loop descriptor and ZTS PHP with `ext-parallel` allow a wake thread to interrupt Raven's wait.

## Testing

The [test runbook](.okf/runbooks/testing.md) covers POSI, YUV, loop descriptors, native viewports and media playback. [CI](.github/workflows/tests.yml) runs the unit and feature files on Ubuntu 24.04 with PHP 8.4, 8.5 and 8.6 under Xvfb.

See [SECURITY.md](SECURITY.md) for private reporting and [LICENSE](LICENSE) for the MIT license.
