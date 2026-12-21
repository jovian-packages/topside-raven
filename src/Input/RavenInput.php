<?php

namespace Jovian\UIToolkits\Raven\Input;

use REvent;
use Surface\Contracts\Input\Key;
use Surface\Contracts\Input\Modifiers;
use Surface\Contracts\Input\PointerSink;
use Surface\Contracts\Input\KeyboardSink;
use Surface\Contracts\Input\PointerButton;
use Surface\Contracts\Input\WatchesPointers;
use Surface\Contracts\Input\WatchesKeyboards;
use Surface\Contracts\Windowing\NativeWindow;
use Jovian\UIToolkits\Raven\Windowing\RavenWindow;
use Jovian\UIToolkits\Raven\Windowing\RavenWindowBridge;

/**
 * Raven's input driver. The window's event hook sees every key, text and mouse event of the window
 * before any widget, and lets each go on. Raven reads no game controllers. Raven's positions are its
 * logical units, a point divided by its own interface scale, so they are multiplied by Rget_ui_scale().
 */
class RavenInput implements WatchesKeyboards, WatchesPointers
{
    /** @var array<int, array{window: RavenWindow, keyboard: ?KeyboardSink, pointer: ?PointerSink, text: bool}> by Raven's window id */
    protected array $watched = [];

    public function __construct(
        protected RavenWindowBridge $bridge,
    ) {}

    public function watchKeyboard(?NativeWindow $window, KeyboardSink $sink): bool
    {
        return $this->watch($window, 'keys', 'keyboard', $sink);
    }

    public function unwatchKeyboard(?NativeWindow $window): void
    {
        $this->unwatch($window, 'keyboard');
    }

    /**
     * Raven always reports typed text, so text entry is this driver's own: text reaches the sink only
     * while it is on.
     */
    public function textEntry(?NativeWindow $window, bool $on): bool
    {
        $id = ($window instanceof RavenWindow) ? $window->id() : 0;
        $watched = isset($this->watched[$id]['keyboard']);

        if($watched)
        {
            $this->watched[$id]['text'] = $on;
        }

        return $watched;
    }

    public function watchPointer(?NativeWindow $window, PointerSink $sink): bool
    {
        return $this->watch($window, 'mouse', 'pointer', $sink);
    }

    public function unwatchPointer(?NativeWindow $window): void
    {
        $this->unwatch($window, 'pointer');
    }

    protected function watch(?NativeWindow $window, string $device, string $kind, object $sink): bool
    {
        $id = (($window instanceof RavenWindow) && ($window->bridge() === $this->bridge)) ? $window->id() : 0;

        if($id == 0)
        {
            $this->bridge->logFailure(is_null($window)
                ? "Raven did not watch the machine's {$device}: Raven reports them only for its own windows."
                : "Raven did not watch the {$device} of window [{$window->name()}]: it is not an open or staged Raven window.");
        }
        else
        {
            if(!isset($this->watched[$id]))
            {
                $this->watched[$id] = ['window' => $window, 'keyboard' => null, 'pointer' => null, 'text' => false];
                Rwindow_set_event_hook($id, fn(int $from, ?REvent $event, mixed $data): int => $this->take($id, $event), null);
            }

            $this->watched[$id][$kind] = $sink;
        }

        return $id != 0;
    }

    protected function unwatch(?NativeWindow $window, string $kind): void
    {
        $id = ($window instanceof RavenWindow) ? $window->id() : 0;

        if(isset($this->watched[$id]))
        {
            $this->watched[$id][$kind] = null;

            if($kind == 'keyboard')
            {
                $this->watched[$id]['text'] = false;
            }

            if(is_null($this->watched[$id]['keyboard']) && is_null($this->watched[$id]['pointer']))
            {
                Rwindow_set_event_hook($id, null, null);
                unset($this->watched[$id]);
            }
        }
    }

    /**
     * Hands an event to the window's sinks, and always lets Raven deliver it to its widgets.
     */
    protected function take(int $id, ?REvent $event): int
    {
        $keyboard = $this->watched[$id]['keyboard'] ?? null;
        $pointer = $this->watched[$id]['pointer'] ?? null;
        $type = $event?->type;

        if($keyboard && in_array($type, [R_EVENT_KEY_DOWN, R_EVENT_KEY_UP], true))
        {
            $key = $this->key($event->key);

            if($key)
            {
                $keyboard->key($key, $type == R_EVENT_KEY_DOWN, $this->modifiers($event->modifiers), $event->repeat != 0);
            }
        }
        elseif($keyboard && ($type == R_EVENT_TEXT) && ($this->watched[$id]['text'] ?? false))
        {
            $text = mb_chr($event->codepoint, 'UTF-8');

            if(is_string($text))
            {
                $keyboard->text($text);
            }
        }
        elseif($pointer && in_array($type, [R_EVENT_MOUSE_MOVE, R_EVENT_MOUSE_DOWN, R_EVENT_MOUSE_UP], true))
        {
            $scale = Rget_ui_scale();
            $pointer->moved($event->x * $scale, $event->y * $scale);
            $button = match($event->button) {
                R_MOUSE_LEFT => PointerButton::LEFT,
                R_MOUSE_RIGHT => PointerButton::RIGHT,
                R_MOUSE_MIDDLE => PointerButton::MIDDLE,
                R_MOUSE_X1 => PointerButton::BACK,
                R_MOUSE_X2 => PointerButton::FORWARD,
                default => null,
            };

            if($button && ($type != R_EVENT_MOUSE_MOVE))
            {
                $pointer->button($button, $type == R_EVENT_MOUSE_DOWN);
            }
        }
        elseif($pointer && ($type == R_EVENT_MOUSE_WHEEL))
        {
            // Raven's wheel x is positive to the left on macOS and X11 (cocoa_platform.m:576,
            // x11_platform.c:1685), so it is negated, as the other drivers turn it. A precise wheel is in
            // Raven's lines of 48 logical units (platform.h:253, cocoa_platform.m:576-578), made points.
            $scale = Rget_ui_scale();
            $points = ($event->wheel_precise != 0) ? 48.0 * $scale : 1.0;
            $pointer->moved($event->x * $scale, $event->y * $scale);
            $pointer->scrolled(-$event->wheel_x * $points, $event->wheel_y * $points, $event->wheel_precise != 0);
        }

        return R_FALSE;
    }

    /**
     * Raven's key. On macOS Raven names it from the key code, so it is the key's place; on X11 and
     * Wayland from the active layout's symbol, so a letter key follows the layout there.
     */
    protected function key(int $key): ?Key
    {
        $letter = (($key >= R_KEY_A) && ($key <= R_KEY_Z)) ? Key::tryFrom('Key'.chr($key)) : null;
        $digit = (($key >= R_KEY_0) && ($key <= R_KEY_9)) ? Key::tryFrom('Digit'.chr($key)) : null;
        $function = (($key >= R_KEY_F1) && ($key <= R_KEY_F12)) ? Key::tryFrom('F'.($key - R_KEY_F1 + 1)) : null;
        $numpad = (($key >= R_KEY_KP_0) && ($key <= R_KEY_KP_9)) ? Key::tryFrom('Numpad'.($key - R_KEY_KP_0)) : null;

        return $letter ?? $digit ?? $function ?? $numpad ?? match($key) {
            R_KEY_SPACE => Key::SPACE,
            R_KEY_APOSTROPHE => Key::QUOTE,
            R_KEY_COMMA => Key::COMMA,
            R_KEY_MINUS => Key::MINUS,
            R_KEY_PERIOD => Key::PERIOD,
            R_KEY_SLASH => Key::SLASH,
            R_KEY_SEMICOLON => Key::SEMICOLON,
            R_KEY_EQUAL => Key::EQUAL,
            R_KEY_LEFT_BRACKET => Key::BRACKET_LEFT,
            R_KEY_BACKSLASH => Key::BACKSLASH,
            R_KEY_RIGHT_BRACKET => Key::BRACKET_RIGHT,
            R_KEY_GRAVE => Key::BACKQUOTE,
            R_KEY_ESCAPE => Key::ESCAPE,
            R_KEY_ENTER => Key::ENTER,
            R_KEY_TAB => Key::TAB,
            R_KEY_BACKSPACE => Key::BACKSPACE,
            R_KEY_INSERT => Key::INSERT,
            R_KEY_DELETE => Key::DELETE,
            R_KEY_RIGHT => Key::ARROW_RIGHT,
            R_KEY_LEFT => Key::ARROW_LEFT,
            R_KEY_DOWN => Key::ARROW_DOWN,
            R_KEY_UP => Key::ARROW_UP,
            R_KEY_PAGE_UP => Key::PAGE_UP,
            R_KEY_PAGE_DOWN => Key::PAGE_DOWN,
            R_KEY_HOME => Key::HOME,
            R_KEY_END => Key::END,
            R_KEY_CAPS_LOCK => Key::CAPS_LOCK,
            R_KEY_PRINT_SCREEN => Key::PRINT_SCREEN,
            R_KEY_PAUSE => Key::PAUSE,
            R_KEY_KP_DECIMAL => Key::NUMPAD_DECIMAL,
            R_KEY_KP_DIVIDE => Key::NUMPAD_DIVIDE,
            R_KEY_KP_MULTIPLY => Key::NUMPAD_MULTIPLY,
            R_KEY_KP_SUBTRACT => Key::NUMPAD_SUBTRACT,
            R_KEY_KP_ADD => Key::NUMPAD_ADD,
            R_KEY_KP_ENTER => Key::NUMPAD_ENTER,
            R_KEY_LEFT_SHIFT => Key::SHIFT_LEFT,
            R_KEY_LEFT_CTRL => Key::CONTROL_LEFT,
            R_KEY_LEFT_ALT => Key::ALT_LEFT,
            R_KEY_LEFT_SUPER => Key::META_LEFT,
            R_KEY_RIGHT_SHIFT => Key::SHIFT_RIGHT,
            R_KEY_RIGHT_CTRL => Key::CONTROL_RIGHT,
            R_KEY_RIGHT_ALT => Key::ALT_RIGHT,
            R_KEY_RIGHT_SUPER => Key::META_RIGHT,
            R_KEY_MENU => Key::CONTEXT_MENU,
            default => null,
        };
    }

    /**
     * Raven's modifiers; on macOS its Ctrl is the Control key and its Super the Command key
     * (cocoa_platform.m:95-97), as topside's control and meta are.
     */
    protected function modifiers(int $bits): Modifiers
    {
        return new Modifiers(
            ($bits & R_MOD_SHIFT) != 0,
            ($bits & R_MOD_CTRL) != 0,
            ($bits & R_MOD_ALT) != 0,
            ($bits & R_MOD_SUPER) != 0,
        );
    }
}
