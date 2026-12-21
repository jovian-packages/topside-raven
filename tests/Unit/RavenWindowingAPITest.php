<?php

use Jovian\UIToolkits\Raven\Windowing\RavenWindowingAPI;

afterEach(function () {
    new RavenWindowingAPI()->shutdown();
});

it('returns false when calling isInitialized() before init()', function() {
    $api = new RavenWindowingAPI();

    expect($api->isInitialized())->toBeFalse();
});

it('returns true when calling init() with a backend raven has', function() {
    $api = new RavenWindowingAPI();

    expect($api->init('default'))->toBeTrue()
        ->and($api->isInitialized())->toBeTrue();
});

it('returns true when calling init() a second time', function() {
    $api = new RavenWindowingAPI();
    $api->init('default');

    expect($api->init('default'))->toBeTrue()
        ->and($api->isInitialized())->toBeTrue();
});

it('returns false when calling init() with a backend raven does not have', function() {
    $api = new RavenWindowingAPI();

    expect($api->init('nonsense'))->toBeFalse()
        ->and($api->isInitialized())->toBeFalse();
});

it('returns true when calling shutdown() and leaves raven stopped', function() {
    $api = new RavenWindowingAPI();
    $api->init('default');

    expect($api->shutdown())->toBeTrue()
        ->and($api->isInitialized())->toBeFalse()
        ->and($api->shutdown())->toBeTrue();
});
