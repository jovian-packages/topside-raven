<?php

use Psr\Log\AbstractLogger;
use Surface\Input\Input;
use Surface\Input\InputManager;
use Voyager\Config\Repository;
use Voyager\IOPools\EventLoop;
use Voyager\IOPools\LoopWaiter;
use Voyager\Core\RenderedInstance;
use Voyager\IOPools\ResourceRegistry;
use Surface\Contracts\Input\Key;
use Surface\Contracts\Input\Modifiers;
use Surface\Contracts\Input\PointerButton;
use Surface\Contracts\Input\Mail\KeyPressed;
use Surface\Contracts\Input\Mail\KeyReleased;
use Surface\Contracts\Input\Mail\TextEntered;
use Surface\Contracts\Input\Mail\PointerPressed;
use Surface\Contracts\Input\Mail\PointerScrolled;
use Surface\Contracts\Input\Mail\PointerReleased;
use Surface\Contracts\Windowing\WindowOptions;
use Voyager\IOPools\Waiter\StreamSelectWaiterBackend;
use Voyager\IOPools\PromiseEngines\GuzzlePromiseEngine;
use Surface\Contracts\Windowing\StateMachines\ProvisioningStatus;
use Jovian\UIToolkits\Raven\Input\RavenInput;
use Jovian\UIToolkits\Raven\Windowing\RavenWindowBridge;

/*
 * One real window in the whole file: the first test stages it and asserts everything on it. The other
 * test opens none.
 */

/**
 * A bridge over an application with config, a logger that keeps what it is given, an event loop that
 * keeps what is posted to it, and topside's input manager holding Raven's driver.
 */
function inputRavenBridge(array $input = []): RavenWindowBridge
{
    $app = new RenderedInstance(dirname(__DIR__, 2));
    $app->registerInstance('config', new Repository([
        'ui-toolkits' => ['libraries' => ['raven' => ['r_init' => ['backend' => 'default']]]],
        'input' => $input,
    ]));
    $app->registerInstance('log', test()->log = new class extends AbstractLogger {
        public array $records = [];

        public function log($level, string|Stringable $message, array $context = []): void
        {
            $this->records[] = (string) $message;
        }
    });

    $registry = new ResourceRegistry();
    $app->registerInstance('event-loop', test()->loop = new EventLoop(
        $registry,
        new LoopWaiter($registry, new StreamSelectWaiterBackend(), 5_000_000),
        new GuzzlePromiseEngine(),
    ));

    test()->posted = [];
    $bridge = test()->bridge = new RavenWindowBridge($app);
    $bridge->bringOnline();
    Input::make($app);
    $app->registerSingleton(InputManager::class, fn () => new InputManager($app));
    $app->make(InputManager::class)->extend('raven', fn () => new RavenInput($bridge));

    return $bridge;
}

/**
 * @return list<object>
 */
function ravenMail(string $class): array
{
    test()->posted = [...test()->posted, ...test()->loop->registry->mail()];

    return array_values(array_filter(test()->posted, fn (object $mail): bool => $mail instanceof $class));
}

afterEach(function () {
    Input::close();
    $this->bridge->window('main')->close();
    $this->bridge->takeOffline();
});

it('reads the keys, text and mouse of a staged Raven window through its event hook', function () {
    $bridge = inputRavenBridge();
    $window = $bridge->window('main')->stage(new WindowOptions(width: 320, height: 240));
    $bridge->commit();
    $id = $window->id();

    expect($window->status())->toBe(ProvisioningStatus::STAGED, implode(' ', $this->log->records))
        ->and(Input::watch($window))->toBeTrue()
        ->and(Input::textEntry('main', true))->toBeTrue();

    // Raven's injections go through the same path its platforms' events do, the window's hook first.
    Rwindow_inject_key($id, R_KEY_A, R_TRUE, R_MOD_SHIFT);
    Rwindow_inject_text($id, 'A');
    Rwindow_inject_key($id, R_KEY_A, R_FALSE, 0);

    expect(ravenMail(KeyPressed::class))->toEqual([new KeyPressed('main', Key::KEY_A, new Modifiers(shift: true), false)])
        ->and(ravenMail(TextEntered::class))->toEqual([new TextEntered('main', 'A')])
        ->and(ravenMail(KeyReleased::class))->toEqual([new KeyReleased('main', Key::KEY_A, new Modifiers())]);

    Rwindow_inject_mouse_move($id, 40.5, 20.0);
    Rwindow_inject_mouse_button($id, R_MOUSE_X1, R_TRUE);
    Rwindow_inject_mouse_button($id, R_MOUSE_X1, R_FALSE);
    Rwindow_inject_mouse_wheel($id, 1.0, 2.0);

    expect(ravenMail(PointerPressed::class))->toEqual([new PointerPressed('main', PointerButton::BACK, 40.5, 20.0)])
        ->and(ravenMail(PointerReleased::class))->toEqual([new PointerReleased('main', PointerButton::BACK, 40.5, 20.0)])
        ->and(ravenMail(PointerScrolled::class))->toEqual([new PointerScrolled('main', -1.0, 2.0, false)]);

    // With text entry off, typed text reaches nobody.
    expect(Input::textEntry('main', false))->toBeTrue();
    Rwindow_inject_text($id, 'x');

    expect(ravenMail(TextEntered::class))->toHaveCount(1);

    $window->close();

    expect(Input::keyboard('main'))->toBeNull();
});

it('refuses to watch the machine\'s keys, which Raven reports only for its own windows', function () {
    inputRavenBridge(['keyboard' => ['default' => 'raven']]);

    expect(Input::watchMachine())->toBeFalse()
        ->and($this->log->records)->toContain("Raven did not watch the machine's keys: Raven reports them only for its own windows.");
});
