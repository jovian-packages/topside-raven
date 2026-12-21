<?php

namespace Jovian\UIToolkits\Raven\Toolkits;

use Jovian\UIToolkits\Raven\Windowing\RavenWindowFrame;
use Jovian\UIToolkits\Raven\UI\RavenSlot;
use Closure;
use REvent;
use RFileDialogDesc;
use Surface\Toolkits\ToolkitAPI;
use Surface\Toolkits\ToolkitLibraryConnectionBridge;
use Surface\Contracts\Toolkits\Dialogs\Alert;
use Surface\Contracts\Toolkits\Dialogs\SaveRequest;
use Surface\Contracts\Toolkits\UI\Corners;
use Surface\Contracts\Toolkits\UI\Cursor;
use Surface\Contracts\Toolkits\UI\Insets;
use Surface\Contracts\Toolkits\UI\Style;
use Surface\Contracts\Toolkits\UI\TextAlign;
use Surface\Contracts\Toolkits\UI\TKColumn;
use Surface\Contracts\Toolkits\UI\TKLabel;
use Surface\Contracts\Toolkits\UI\TKPrimitive;
use Surface\Contracts\Toolkits\UI\TKPrimitiveGroup;
use Surface\Contracts\Toolkits\UI\TKTransition;
use Surface\Contracts\Toolkits\UI\Transition;
use Surface\Contracts\Windowing\MixedFunctionWindow;

class RavenToolkitAPI extends ToolkitAPI
{
    /** @var array<string, true> kits already logged for Raven transition limitations */
    protected array $loggedTransitionNote = [];

    public function mountRootContent(MixedFunctionWindow $window, TKColumn $content): void
    {
        $nativeWindow = $window->nativeWindow();
        $nativeWidget = $content->native();

        if (is_int($nativeWindow) && is_int($nativeWidget) && $nativeWindow !== 0 && $nativeWidget !== 0) {
            RavenWindowFrame::of($nativeWindow)->showContent($nativeWidget);
        }
    }

    public function unmountRootContent(MixedFunctionWindow $window, TKColumn $content): void
    {
        $nativeWindow = $window->nativeWindow();

        $nativeWidget = $content->native();

        if (is_int($nativeWindow) && is_int($nativeWidget) && $nativeWindow !== 0) {
            RavenWindowFrame::of($nativeWindow)->removeContent($nativeWidget);
        }
    }

    public function applyStyle(TKPrimitive $primitive, Style $style, Style $before): void
    {
        $handle = $primitive->native();
        if (!is_int($handle) || $handle === 0) {
            return;
        }

        $this->applyBorder($primitive, $style, $before);
        RavenSlot::place(RavenSlot::outer($handle), $style, $before);

        if ($style->minSize !== $before->minSize && !is_null($style->minSize)) {
            Rwidget_set_min_size($handle, (float) $style->minSize->width, (float) $style->minSize->height);
        }

        if ($style->maxSize !== $before->maxSize && !is_null($style->maxSize)) {
            Rwidget_set_max_size($handle, (float) $style->maxSize->width, (float) $style->maxSize->height);
        }

        if ($style->clip !== $before->clip && !is_null($style->clip)) {
            Rwidget_set_clipping($handle, $style->clip ? 1 : 0);
        }

        if ($style->color !== $before->color && !is_null($style->color)) {
            $c = $style->color;
            Rwidget_set_color($handle, R_COLOR_TEXT, $c->r / 255.0, $c->g / 255.0, $c->b / 255.0, $c->a / 255.0);
        }

        if ($style->font !== $before->font && !is_null($style->font) && $primitive instanceof TKLabel) {
            Rlabel_set_text_size($handle, $style->font->size);
        }

        if ($style->textAlign !== $before->textAlign && !is_null($style->textAlign) && $primitive instanceof TKLabel) {
            $align = match ($style->textAlign) {
                TextAlign::LEFT => R_TEXT_ALIGN_LEFT,
                TextAlign::CENTER => R_TEXT_ALIGN_CENTER,
                TextAlign::RIGHT => R_TEXT_ALIGN_RIGHT,
            };
            Rlabel_set_text_align($handle, $align);
        }

        if ($style->wrap !== $before->wrap && !is_null($style->wrap) && $primitive instanceof TKLabel) {
            Rlabel_set_wrap($handle, $style->wrap ? 1 : 0);
        }

        if ($style->tooltip !== $before->tooltip) {
            Rwidget_set_tooltip($handle, $style->tooltip);
        }

        if ($style->cursor !== $before->cursor && !is_null($style->cursor)) {
            Rwidget_set_cursor($handle, $style->cursor === Cursor::POINTER ? R_CURSOR_HAND : R_CURSOR_DEFAULT);
        }
    }

    /**
     * Padding, background, corners and outline, which Raven draws with a border around the widget. One
     * that the style no longer gives is taken off the border again.
     */
    private function applyBorder(TKPrimitive $primitive, Style $style, Style $before): void
    {
        $given = static fn (Style $of): bool => !is_null($of->padding) || !is_null($of->background) || !is_null($of->cornerRadius) || !is_null($of->border);
        if (!$given($style) && !$given($before)) {
            return;
        }

        $border = RavenSlot::ensureBorder($primitive);

        if ($style->padding !== $before->padding) {
            $p = $style->padding ?? new Insets();
            Rborder_set_padding($border, (float) $p->left, (float) $p->top, (float) $p->right, (float) $p->bottom);
        }

        if ($style->background !== $before->background) {
            $c = $style->background;
            is_null($c)
                ? Rborder_set_background($border, 0.0, 0.0, 0.0, 0.0)
                : Rborder_set_background($border, $c->r / 255.0, $c->g / 255.0, $c->b / 255.0, $c->a / 255.0);
        }

        if ($style->cornerRadius !== $before->cornerRadius) {
            $corners = $style->cornerRadius ?? Corners::parse(0);
            Rborder_set_corner_radius($border, (float) $corners->topLeft, (float) $corners->topRight, (float) $corners->bottomRight, (float) $corners->bottomLeft);
        }

        if ($style->border !== $before->border) {
            $b = $style->border;
            is_null($b)
                ? Rborder_set_outline($border, 0.0, 0.0, 0.0, 0.0, 0.0)
                : Rborder_set_outline($border, (float) $b->width, $b->color->r / 255.0, $b->color->g / 255.0, $b->color->b / 255.0, $b->color->a / 255.0);
        }
    }

    public function beginTransition(TKPrimitive $primitive, Transition $transition, bool $appearing): void
    {
        $kitKey = $primitive->kit()->name();
        if (!isset($this->loggedTransitionNote[$kitKey])) {
            $this->loggedTransitionNote[$kitKey] = true;
            $bridge = $primitive->kit()->bridge();
            if ($bridge instanceof ToolkitLibraryConnectionBridge) {
                $bridge->logFailure('Raven plays appear transitions with its own duration and hides immediately on disappear.');
            }
        }

        $handle = $primitive->native();
        if (!$appearing || !is_int($handle) || $handle === 0) {
            return;
        }

        $kind = match ($transition->kind) {
            TKTransition::FADE => R_TRANSITION_FADE,
            TKTransition::SLIDE_DOWN => R_TRANSITION_FLY_DOWN,
            TKTransition::MOVE_RIGHT => R_TRANSITION_SLIDE_LEFT,
        };
        $outer = RavenSlot::outer($handle);
        Rwidget_set_transition($outer, $kind, 0.0);
        if (function_exists('Rwidget_play_transition')) {
            Rwidget_play_transition($outer);
        }
    }

    public function endTransition(TKPrimitive $primitive, bool $appeared): void {}

    public function watchClicks(TKPrimitiveGroup $group, bool $watching): void
    {
        $handle = $group->native();
        if (!is_int($handle) || $handle === 0) {
            return;
        }

        Rwidget_set_event_callback($handle, null, null);
        Rwidget_set_hit_testable($handle, 0);

        // Its padding is part of what is clicked, so the border listens when there is one.
        $handle = RavenSlot::outer($handle);
        if (!$watching) {
            Rwidget_set_event_callback($handle, null, null);
            Rwidget_set_hit_testable($handle, 0);

            return;
        }

        Rwidget_set_hit_testable($handle, 1);
        Rwidget_set_event_callback($handle, static function (int $widget, REvent $event) use ($group): int {
            if ($event->type === R_EVENT_MOUSE_UP) {
                $group->containerClicked();
            }

            return 0;
        }, null);
    }

    public function openLink(string $url): bool
    {
        return Ropen_url($url) === 1;
    }

    /**
     * Asks where to save through Raven's own file dialog, which writes nothing: it answers with
     * the path chosen, or null when the person cancels.
     */
    public function showSaveDialog(MixedFunctionWindow $window, SaveRequest $request, Closure $answered): void
    {
        $nativeWindow = $window->nativeWindow();
        $desc = new RFileDialogDesc(
            parent: is_int($nativeWindow) ? $nativeWindow : R_INVALID_ID,
            title: $request->title,
            directory: $request->folder,
            file_name: $request->name === '' ? null : $request->name,
        );

        $path = Rfile_dialog_save($desc);
        $answered(is_string($path) && $path !== '' ? $path : null);
    }

    /**
     * Raven's message box offers four fixed sets of buttons, so an alert with its own button
     * titles is shown as a Raven dialog: the message, the detail, and one button for each title.
     * A button closes the dialog with its index plus one; Raven closes it with 0 on Escape, which
     * answers with the alert's cancel button, or its default when it has none.
     */
    public function showAlertDialog(MixedFunctionWindow $window, Alert $alert, Closure $answered): void
    {
        $nativeWindow = $window->nativeWindow();
        $dismissed = $alert->cancel >= 0 ? $alert->cancel : $alert->default;

        if (!is_int($nativeWindow) || Rwindow_is_valid($nativeWindow) !== 1) {
            $answered($dismissed);

            return;
        }

        $content = Rwidget_create(R_WIDGET_VBOX);
        Rpanel_set_spacing($content, 12.0);
        Rwidget_set_name($content, 'alert');

        $message = Rlabel_create($alert->message);
        Rlabel_set_wrap($message, 1);
        Rwidget_add_child($content, $message);

        if ($alert->detail !== '') {
            $detail = Rlabel_create($alert->detail);
            Rlabel_set_wrap($detail, 1);
            Rwidget_add_child($content, $detail);
        }

        $buttons = Rwidget_create(R_WIDGET_HBOX);
        Rpanel_set_spacing($buttons, 8.0);
        foreach (array_values($alert->buttons) as $index => $title) {
            $button = Rbutton_create($title);
            Rwidget_set_name($button, "alert-button-{$index}");
            Rbutton_set_style($button, $index === $alert->default ? R_BUTTON_PRIMARY : R_BUTTON_DEFAULT);
            Rbutton_set_clicked_callback($button, static function (int $clicked) use ($index): void {
                Rdialog_close($clicked, $index + 1);
            }, null);
            Rwidget_add_child($buttons, $button);
        }
        Rwidget_add_child($content, $buttons);

        Rdialog_open($nativeWindow, $content, static function (int $closed, int $result) use ($answered, $dismissed): void {
            $answered($result > 0 ? $result - 1 : $dismissed);
        }, null);
    }

    public function showAboutPanel(MixedFunctionWindow $window, string $name, string $version): void
    {
        $nativeWindow = $window->nativeWindow();
        if (is_int($nativeWindow) && $nativeWindow !== 0) {
            Rmessage_box($nativeWindow, "About {$name}", "{$name} {$version}", R_MESSAGE_OK);
        }
    }
}
