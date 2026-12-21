<?php

use Jovian\UIToolkits\Raven\Menus\RavenMenuBar;
use Surface\Toolkits\Menus\Item;
use Surface\Toolkits\Menus\Menu;
use Surface\Toolkits\Menus\Choice;
use Surface\Toolkits\Menus\Toggle;
use Surface\Toolkits\Menus\MenuBar;
use Surface\Toolkits\Menus\Separator;
use Surface\Toolkits\Menus\StandardItem;

it('builds, updates, and releases a native Raven menu bar from a MenuBar DTO', function () {
    $bar = MenuBar::make(
        Menu::make(
            'File',
            Item::make('New', 'file.new'),
            Separator::make(),
            Toggle::make('Wrap', 'view.wrap', true),
            Choice::make('view.theme', ['light' => 'Light', 'dark' => 'Dark'], 'dark'),
            StandardItem::quit(),
        ),
    );

    $native = new RavenMenuBar(null, true);
    $native->sync($bar, true, function (string $id, bool|string|null $value = null): void {});

    expect($native->widget())->not->toBe(0)
        ->and($native->itemsFor('file.new'))->toHaveCount(1)
        ->and($native->itemsFor('view.wrap'))->toHaveCount(1)
        ->and($native->itemsFor('view.theme'))->toHaveCount(2)
        ->and($native->itemsFor('standard.quit'))->toHaveCount(1);

    $native->release();

    expect($native->widget())->toBe(0)
        ->and($native->itemsFor('file.new'))->toBe([]);
});
