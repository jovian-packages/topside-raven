<?php

use Psr\Log\AbstractLogger;
use Voyager\Config\Repository;
use Voyager\Core\RenderedInstance;
use Surface\NutsAndBolts\Color;
use Surface\Contracts\Toolkits\Dialogs\Alert;
use Surface\Contracts\Toolkits\UI\CollectionItem;
use Surface\Contracts\Toolkits\UI\Corners;
use Surface\Contracts\Toolkits\UI\Insets;
use Surface\Contracts\Toolkits\UI\ListRow;
use Surface\Contracts\Toolkits\UI\Style;
use Surface\Contracts\Toolkits\UI\TableColumn;
use Surface\Contracts\Toolkits\UI\TreeNode;
use Surface\Contracts\Toolkits\Mail\Views\AudioEnded;
use Surface\Contracts\Toolkits\Mail\Views\AudioPlaying;
use Surface\Contracts\Toolkits\Mail\Views\VideoEnded;
use Surface\Contracts\Toolkits\Mail\Views\VideoFailed;
use Surface\Contracts\Toolkits\Mail\Views\VideoPaused;
use Surface\Contracts\Toolkits\Mail\Views\VideoPlaying;
use Surface\Contracts\Toolkits\Mail\Views\ButtonClicked;
use Surface\Contracts\Toolkits\Mail\Views\ValueChanged;
use Surface\Contracts\Toolkits\Mail\Views\TextSubmitted;
use Surface\Contracts\Toolkits\Mail\Views\TextChanged;
use Surface\Contracts\Toolkits\Mail\Views\TabSelected;
use Surface\Contracts\Toolkits\Mail\Views\SelectionChanged;
use Surface\Contracts\Toolkits\Mail\Views\SplitMoved;
use Surface\Contracts\Toolkits\Mail\Views\RowSelected;
use Surface\Contracts\Toolkits\Mail\Views\NodeSelected;
use Surface\Contracts\Toolkits\Mail\Views\ItemActivated;
use Surface\Contracts\Toolkits\Mail\Views\DateChanged;
use Surface\Contracts\Toolkits\Mail\Views\PrimitiveClicked;
use Surface\Contracts\Toolkits\Mail\Views\Toggled;
use Surface\Contracts\Toolkits\Mail\Windows\AlertAnswered;
use Surface\Contracts\Toolkits\Mail\Windows\WindowCloseRequested;
use Surface\Contracts\Toolkits\Mail\Windows\WindowFocused;
use Surface\Contracts\Toolkits\Mail\Windows\WindowResized;
use Surface\Contracts\Windowing\WindowOptions;
use Surface\Contracts\Windowing\StateMachines\ProvisioningStatus;
use Jovian\UIToolkits\Raven\UI\RavenSlot;
use Jovian\UIToolkits\Raven\Toolkits\RavenToolkitBridge;
use Jovian\UIToolkits\Raven\Windowing\RavenWindowBridge;

/*
 * Gate G3 & G4 for Raven on R_BACKEND_NULL: no drawing. On Linux Raven still opens its window on the display.
 */

it('builds every registered Raven primitive headless, reads values back natively, and reports window notices (G3 + G4)', function () {
    $app = new RenderedInstance(dirname(__DIR__, 2));
    $app->registerInstance('config', new Repository([
        'windowing' => [
            'libraries' => [
                'raven' => [
                    'r_init' => ['backend' => 'null'],
                ],
            ],
        ],
    ]));
    $log = new class extends AbstractLogger {
        public array $records = [];
        public function log($level, string|Stringable $message, array $context = []): void
        {
            $this->records[] = (string) $message;
        }
    };
    $app->registerInstance('log', $log);

    $windowBridge = new RavenWindowBridge($app);
    expect($windowBridge->bringOnline())->toBeTrue();
    $toolkitBridge = new RavenToolkitBridge($app);

    try {
        $window = $windowBridge->window('main');
        expect($window->open(new WindowOptions(title: 'G3/G4 Raven', width: 1200, height: 900)))->toBeTrue();

        $kit = $toolkitBridge->kit($window)->confirmClose();
        $columns = $kit->column('root', spacing: 6, padding: 8)->row('columns', 12);
        $root = $columns->column('controls', 6);
        $lists = $columns->column('lists', 6);
        $boxes = $columns->column('boxes', 6);

        // Style + border wrapper readback
        $label = $root->label('lbl', 'Hello Raven');
        $label->setStyle(
            Style::empty()
                ->withBackground(Color::hex('#223344'))
                ->withCornerRadius(Corners::parse(8))
                ->withClip(true),
        );
        expect($label->native())->toBeGreaterThan(0)
            ->and(RavenSlot::border($label->native()))->toBeGreaterThan(0)
            ->and(Rwidget_get_parent(RavenSlot::border($label->native())))->toBe($root->native());

        // A clickable container, near the top so the click lands inside the window.
        $clicky = $root->column('clicky');
        $clicky->label('inside', 'Click me');
        $clicky->setClickable(true);

        $btn = $root->button('btn', 'Tap');
        $input = $root->textInput('inp', 'abc', 'hint');
        $area = $root->textArea('area', 'body');
        $cb = $root->checkbox('cb', 'Accept', true);
        $toggle = $root->toggle('tog', true);
        $tbtn = $root->toggleButton('tbtn', 'Pin', true);
        $seg = $root->segmentedControl('seg', ['A', 'B', 'C'], 1);
        $dd = $root->dropdown('dd', ['One', 'Two'], 1);
        $combo = $root->comboBox('combo', 'val', ['val', 'other']);
        $dp = $root->datepicker('dp', new DateTimeImmutable('2026-12-11'));
        $slider = $root->slider('sl', 0.0, 100.0, 42.0);
        $prog = $root->progressBar('pb', 0.5);
        $spin = $root->spinner('sp', true);
        $sep = $root->separator('sep', true);
        $spacer = $root->spacer('gap');
        $link = $root->link('lnk', 'NASA', 'https://nasa.gov');
        $img = $root->image('img', null);

        // Datepicker native readback
        $y = 0; $m = 0; $d = 0;
        Rdate_picker_get_date($dp->native(), $y, $m, $d);
        expect([$y, $m, $d])->toBe([2026, 12, 11]);

        // Table native readback
        $table = $lists->table('tbl', [new TableColumn('name', 'Name')], [['name' => 'Alpha'], ['name' => 'Beta']]);
        expect(Rtable_get_row_count($table->native()))->toBe(2)
            ->and(Rtable_get_cell($table->native(), 1, 0))->toBe('Beta');
        $table->setSelectedRow(1);
        expect(Rtable_get_selected($table->native()))->toBe(1);

        // Tree native readback
        $tree = $lists->tree('tree', [new TreeNode('root1', 'Root', [new TreeNode('child1', 'Child')], expanded: true)]);
        expect(Rtree_view_get_item_count($tree->native()))->toBeGreaterThanOrEqual(1);

        // ListView native readback
        $list = $lists->listView('list', [new ListRow('r1', 'First'), new ListRow('r2', 'Second')]);
        expect(Rlist_view_get_item_count($list->native()))->toBe(2);
        $list->setSelected('r2');
        expect(Rlist_view_get_selected($list->native()))->toBe(1);

        // CollectionView (TileView) native readback
        $cv = $lists->collectionView('cv', [new CollectionItem('c1', 'Tile 1'), new CollectionItem('c2', 'Tile 2')]);
        expect(Rtile_view_get_count($cv->native()))->toBe(2);
        $cv->setSelected('c2');
        expect(Rtile_view_is_selected($cv->native(), 1))->toBe(1);

        // Containers + TabView native readback
        $row = $boxes->row('r', 4);
        $overlay = $boxes->overlay('ov');
        $scroll = $boxes->scrollView('sv');
        $split = $boxes->splitView('split', true, 0.5);
        $split->label('left', 'Left pane');
        $split->label('right', 'Right pane');
        $tabs = $boxes->tabView('tabs', ['First', 'Second'], 0);
        $tabs->label('t1', 'Tab 1');
        $tabs->label('t2', 'Tab 2');
        $tabs->setSelected(1);
        expect(Rtab_view_get_tab_count($tabs->native()))->toBe(2)
            ->and(Rtab_view_get_active($tabs->native()))->toBe(1);

        $grid = $boxes->grid('grid', 2, 4);
        $flow = $boxes->flow('flow', 4);
        $fixed = $boxes->fixed('fixed');
        $placed = $fixed->label('placed', 'Placed');
        $fixed->placeChild($placed, 30, 20);

        // A row of controls, as a view builds one: padded, spaced, and given a background later on.
        $bar = $boxes->row('bar', 14, Insets::parse('12 18'));
        $first = $bar->label('first', 'Animate');
        $second = $bar->label('second', 'Speed');
        $next = $bar->button('next', 'Next photo');
        $second->setStyle(Style::empty()->withBackground(Color::hex('#223344'))->withPadding(Insets::parse('2 5')));

        // Each simple widget's value, read back from Raven itself.
        expect(Rwidget_get_type($btn->native()))->toBe(R_WIDGET_BUTTON)
            ->and(Rtest_get_text($btn->native()))->toBe('Tap')
            ->and(Rtext_input_get_text($input->native()))->toBe('abc')
            ->and(Rtext_editor_get_text($area->native()))->toBe('body')
            ->and(Rcheckbox_get_text($cb->native()))->toBe('Accept')
            ->and(Rcheckbox_is_checked($cb->native()))->toBe(1)
            ->and(Rcheckbox_is_checked($toggle->native()))->toBe(1)
            ->and(Rwidget_get_type($tbtn->native()))->toBe(R_WIDGET_BUTTON)
            ->and(Rwidget_get_child_count($seg->native()))->toBe(3)
            ->and(Rcombo_box_get_item_count($dd->native()))->toBe(2)
            ->and(Rcombo_box_get_item_text($dd->native(), 1))->toBe('Two')
            ->and(Rcombo_box_get_selected($dd->native()))->toBe(1)
            ->and(Rcombo_box_is_editable($combo->native()))->toBe(1)
            ->and(Rcombo_box_get_text($combo->native()))->toBe('val')
            ->and(Rslider_get_value($slider->native()))->toBe(42.0)
            ->and(Rprogress_bar_get_value($prog->native()))->toBe(0.5)
            ->and(Rwidget_get_type($spin->native()))->toBe(R_WIDGET_PROGRESSBAR)
            ->and(Rwidget_get_type($sep->native()))->toBe(R_WIDGET_SEPARATOR)
            ->and(Rwidget_get_type($spacer->native()))->toBe(R_WIDGET_SPACER)
            ->and(Rtest_get_text($link->native()))->toBe('NASA')
            ->and(Rwidget_get_type($img->native()))->toBe(R_WIDGET_IMAGE)
            ->and(Rwidget_get_type($row->native()))->toBe(R_WIDGET_HBOX)
            ->and(Rwidget_get_type($overlay->native()))->toBe(R_WIDGET_OVERLAY)
            ->and(Rwidget_get_type($scroll->native()))->toBe(R_WIDGET_SCROLL_BOX)
            ->and(Rwidget_get_type($split->native()))->toBe(R_WIDGET_SPLITTER)
            ->and(Rpanel_get_spacing($grid->native()))->toBe(4.0)
            ->and(Rpanel_get_spacing($flow->native()))->toBe(4.0)
            ->and(Rwidget_is_valid($fixed->native()))->toBe(1);

        // A value changed through the contract shows on the widget.
        $combo->setValue('typed in');
        $slider->setValue(7.0);
        $cb->setChecked(false);
        $area->setReadOnly(true);
        expect(Rcombo_box_get_text($combo->native()))->toBe('typed in')
            ->and(Rslider_get_value($slider->native()))->toBe(7.0)
            ->and(Rcheckbox_is_checked($cb->native()))->toBe(0)
            ->and(Rwidget_is_enabled($area->native()))->toBe(1);

        // What a person does, raised through Raven's own test input.
        // The link is not clicked: a click opens its address in the browser.
        $windowBridge->commit(0.01);

        // Where the styled widgets landed in the window.
        $rect = static function (int $widget): array {
            $x = $y = $width = $height = 0.0;
            Rwidget_get_rect($widget, $x, $y, $width, $height);

            return [$x, $y, $width, $height];
        };
        [$barX, $barY, , $barHeight] = $rect(RavenSlot::outer($bar->native()));
        [$firstX, $firstY, $firstWidth] = $rect($first->native());
        [$secondX, $secondY, , $secondHeight] = $rect($second->native());
        [, $nextY, , $nextHeight] = $rect($next->native());
        $firstHeight = $rect($first->native())[3];
        [$fixedX, $fixedY] = $rect($fixed->native());
        [$placedX, $placedY] = $rect($placed->native());
        $middle = $nextY + $nextHeight / 2;
        expect([$firstX - $barX, $nextY - $barY])->toBe([18.0, 12.0])
            ->and($nextHeight)->toBeGreaterThan($firstHeight)
            ->and($firstY + $firstHeight / 2)->toEqualWithDelta($middle, 0.5)
            ->and($secondY + $secondHeight / 2)->toEqualWithDelta($middle, 0.5)
            ->and($secondX - ($firstX + $firstWidth))->toBe(14.0 + 5.0)
            ->and($barHeight)->toBe(12.0 + $nextHeight + 12.0)
            ->and([$placedX - $fixedX, $placedY - $fixedY])->toBe([30.0, 20.0]);

        // Hidden, it gives up its whole place; moved and removed, its border goes with it.
        $bar->hide();
        $second->moveTo(0);
        $windowBridge->commit(0.01);
        expect(Rwidget_get_visibility(RavenSlot::border($bar->native())))->toBe(R_COLLAPSED)
            ->and(Rwidget_get_child($bar->native(), 0))->toBe(RavenSlot::border($second->native()));
        $border = RavenSlot::border($second->native());
        $second->remove();
        expect(Rwidget_get_child_count($bar->native()))->toBe(2)
            ->and(Rwidget_is_valid($border))->toBe(0);

        $early = array_map(static fn(object $m): string => $m::class, $toolkitBridge->mailbox()->drain());
        Rwindow_focus($window->nativeWindow());
        $windowBridge->commit(0.01);
        $early = array_merge($early, array_map(static fn(object $m): string => $m::class, $toolkitBridge->mailbox()->drain()));
        expect(Rwindow_is_active($window->nativeWindow()))->toBe(1)
            ->and($window->focused())->toBeTrue()
            ->and($early)->toContain(WindowFocused::class);

        expect(Rtest_click($btn->native()))->toBe(1)
            ->and(Rtest_click($cb->native()))->toBe(1)
            ->and(Rtest_click($tbtn->native()))->toBe(1)
            ->and(Rtest_click($clicky->native()))->toBe(1);
        $windowBridge->commit(0.01);

        $widgetMail = array_map(static fn(object $m): string => $m::class, $toolkitBridge->mailbox()->drain());
        expect($widgetMail)->toContain(ButtonClicked::class)
            ->and($widgetMail)->toContain(Toggled::class)
            ->and($widgetMail)->toContain(PrimitiveClicked::class)
            ->and(Rcheckbox_is_checked($cb->native()))->toBe(1)
            ->and($tbtn->isPressed())->toBeFalse();

        // What a person types, drags and picks, raised through Raven's test input.
        Rtest_type_text($input->native(), '!');
        Rtest_key($input->native(), R_KEY_ENTER, 0);
        $area->setReadOnly(false);
        Rtest_type_text($area->native(), '!');
        Rtest_drag($slider->native(), 40.0, 0.0);
        Rtest_click(Rwidget_get_child($seg->native(), 0));
        Rtest_key($dd->native(), R_KEY_UP, 0);
        Rtest_click_at($table->native(), 20.0, 40.0, 0, 1, 0);
        Rtest_click_at($tree->native(), 30.0, 10.0, 0, 1, 0);
        Rtest_click_at($list->native(), 20.0, 10.0, 0, 2, 0);
        Rtest_click_at($cv->native(), 20.0, 20.0, 0, 2, 0);
        Rtest_click_at($tabs->native(), 20.0, 10.0, 0, 1, 0);
        $before = $split->position();
        Rtest_drag($split->native(), 40.0, 0.0);
        Rtest_click($dp->native());
        Rtest_key($window->nativeWindow(), R_KEY_RIGHT, 0);
        Rtest_key($window->nativeWindow(), R_KEY_ENTER, 0);
        $windowBridge->commit(0.05);

        $byPath = [];
        foreach ($toolkitBridge->mailbox()->drain() as $m) {
            $byPath[$m->path ?? ''][] = $m::class;
        }
        $y = 0; $mo = 0; $d = 0;
        Rdate_picker_get_date($dp->native(), $y, $mo, $d);

        expect($byPath[$input->path()] ?? [])->toBe([TextChanged::class, TextSubmitted::class])
            ->and($input->value())->toBe(Rtext_input_get_text($input->native()))
            ->and($input->value())->toContain('!')
            ->and($byPath[$area->path()] ?? [])->toBe([TextChanged::class])
            ->and($area->value())->toBe(Rtext_editor_get_text($area->native()))
            ->and($area->value())->toContain('!')
            ->and($byPath[$slider->path()] ?? [])->toContain(ValueChanged::class)
            ->and($slider->value())->toBe(Rslider_get_value($slider->native()))
            ->and($slider->value())->not->toBe(7.0)
            ->and($byPath[$seg->path()] ?? [])->toBe([SelectionChanged::class])
            ->and($seg->selected())->toBe(0)
            ->and($byPath[$dd->path()] ?? [])->toBe([SelectionChanged::class])
            ->and($dd->selected())->toBe(0)
            ->and($byPath[$table->path()] ?? [])->toBe([RowSelected::class])
            ->and($table->selectedRow())->toBe(Rtable_get_selected($table->native()))
            ->and($byPath[$tree->path()] ?? [])->toBe([NodeSelected::class])
            ->and($tree->selected())->toBe('root1')
            ->and($byPath[$list->path()] ?? [])->toBe([ItemActivated::class])
            ->and($list->selected())->toBe('r1')
            ->and($byPath[$cv->path()] ?? [])->toBe([ItemActivated::class])
            ->and($byPath[$tabs->path()] ?? [])->toBe([TabSelected::class])
            ->and($tabs->selected())->toBe(0)
            ->and($byPath[$split->path()] ?? [])->toContain(SplitMoved::class)
            ->and($split->position())->toBeGreaterThan($before)
            ->and($byPath[$dp->path()] ?? [])->toBe([DateChanged::class])
            ->and($dp->date()->format('Y-n-j'))->toBe("{$y}-{$mo}-{$d}")
            ->and($dp->date()->format('Y-m-d'))->not->toBe('2026-12-11');

        // A video and a recording, muted, play with their controls to the end. The video is paused with
        // the button a person would press, and moved while it is paused.
        $temporary = tempnam(sys_get_temp_dir(), 'recording');
        $recording = $temporary.'.wav';
        rename($temporary, $recording);
        file_put_contents($recording, 'RIFF'.pack('V', 16036).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 8000, 16000, 2, 16)
            .'data'.pack('V', 16000).str_repeat("\0", 16000));

        $media = $columns->column('media', spacing: 6);
        $video = $media->video('clip', dirname(__DIR__).'/Fixtures/red-then-blue.mp4');
        $video->setMuted(true)->setControls(true)->play();
        $audio = $media->audio('talk', $recording);
        expect(Rwidget_get_visibility($audio->native()))->toBe(R_COLLAPSED);
        $audio->setMuted(true)->setControls(true)->play();
        $missing = $media->video('missing', '/no/such/film.mp4');

        $heard = [];
        $until = static function (object $widget, string $class) use ($windowBridge, $toolkitBridge, &$heard): void {
            for ($turn = 0; $turn < 500 && !in_array($class, $heard[$widget->path()] ?? [], true); $turn++) {
                $windowBridge->commit(0.02);
                foreach ($toolkitBridge->mailbox()->drain() as $m) {
                    $heard[$m->path ?? ''][] = $m::class;
                }
            }
        };
        $until($video, VideoPlaying::class);
        expect(Rtest_click(Rtest_find($video->native(), 'controls/play')))->toBe(1);
        $until($video, VideoPaused::class);
        expect($video->isPlaying())->toBeFalse()
            ->and($video->isMuted())->toBeTrue()
            ->and($video->duration())->toEqualWithDelta(1.0, 0.05)
            ->and(array_slice($rect($video->native()), 2))->toBe([320.0, 180.0])
            ->and(Rwidget_get_visibility($audio->native()))->toBe(R_VISIBLE);
        $video->seek(0.5);
        Rtest_click(Rtest_find($video->native(), 'controls/play'));
        $until($video, VideoEnded::class);
        $until($audio, AudioEnded::class);

        expect($heard[$video->path()])->toBe([VideoPlaying::class, VideoPaused::class, VideoPlaying::class, VideoEnded::class])
            ->and($heard[$audio->path()])->toBe([AudioPlaying::class, AudioEnded::class])
            ->and($heard[$missing->path()])->toBe([VideoFailed::class]);

        // An alert with its own three buttons, answered by clicking the second.
        $answer = null;
        $kit->alert(new Alert('Remove this picture?', 'It stays in the library.', ['Remove', 'Keep', 'Cancel'], default: 1, cancel: 2), function (AlertAnswered $mail) use (&$answer): void {
            $answer = $mail->button;
        });
        expect(Rwindow_has_dialog($window->nativeWindow()))->toBe(1)
            ->and($answer)->toBeNull()
            ->and(Rtest_get_text(Rtest_find($window->nativeWindow(), 'alert/alert-button-1')))->toBe('Keep');
        Rtest_click(Rtest_find($window->nativeWindow(), 'alert/alert-button-1'));
        $windowBridge->commit(0.05);
        $toolkitBridge->mailbox()->drain();
        expect($answer)->toBe(1)
            ->and(Rwindow_has_dialog($window->nativeWindow()))->toBe(0);

        // G4: the title and the size, set and read through Raven.
        $kit->setTitle('Renamed Raven');
        expect(Rwindow_get_title($window->nativeWindow()))->toBe('Renamed Raven');

        Rwindow_set_size($window->nativeWindow(), 640, 500);
        $resized = [];
        for ($turn = 0; $turn < 60 && $resized === []; $turn++) {
            $windowBridge->commit(0.05);
            $resized = array_values(array_filter($toolkitBridge->mailbox()->drain(), static fn(object $m): bool => $m instanceof WindowResized));
        }
        expect($resized)->toHaveCount(1)
            ->and([$resized[0]->width, $resized[0]->height])->toBe([640, 500]);

        // Raven's own close asks the window's close callback first; the kit refuses, so the window stays.
        Rwindow_close($window->nativeWindow());
        $windowBridge->commit(0.05);
        expect($window->status())->toBe(ProvisioningStatus::HYBRID)
            ->and(Rwindow_is_valid($window->nativeWindow()))->toBe(1);
        $mail = $toolkitBridge->mailbox()->drain();
        $classes = array_map(static fn(object $m): string => $m::class, $mail);
        expect($classes)->toContain(WindowCloseRequested::class);

        $window->close();
        expect($window->status())->toBe(ProvisioningStatus::UNPROVISIONED);
    } finally {
        $windowBridge->window('main')->close();
        $windowBridge->takeOffline();
        if (isset($recording) && is_file($recording)) {
            unlink($recording);
        }
    }
});
