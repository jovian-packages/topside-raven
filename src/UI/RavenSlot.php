<?php

namespace Jovian\UIToolkits\Raven\UI;

use Surface\Toolkits\UI\TKLabel;
use Surface\Toolkits\UI\TKSpacer;
use Surface\Toolkits\UI\TKPrimitive;
use Surface\Contracts\Toolkits\UI\Fill;
use Surface\Contracts\Toolkits\UI\Align;
use Surface\Contracts\Toolkits\UI\Style;
use Surface\Toolkits\UI\TKPrimitiveGroup;
use Surface\Contracts\Toolkits\UI\TKPrimitive as PrimitiveContract;

/**
 * Where a primitive sits in its parent.
 *
 * Only Raven's border widget has padding, a background, rounded corners and an outline. A primitive
 * given any of those is put inside a border, and the border takes its place in the parent: it is what
 * is added, moved, hidden, placed and destroyed. A primitive given none of them sits there itself.
 */
final class RavenSlot
{
    /** The border a widget is inside, or 0 when it has none. */
    public static function border(int $widget): int
    {
        $parent = $widget === 0 ? R_INVALID_ID : Rwidget_get_parent($widget);

        return ($parent !== R_INVALID_ID && Rwidget_get_type($parent) === R_WIDGET_BORDER) ? $parent : 0;
    }

    /** The widget that sits in the parent: the border when there is one, the widget itself otherwise. */
    public static function outer(int $widget): int
    {
        return self::border($widget) ?: $widget;
    }

    /** The widget that sits in the parent for a primitive, or 0 when it has no native widget. */
    public static function of(PrimitiveContract $primitive): int
    {
        $native = $primitive->native();

        return is_int($native) ? self::outer($native) : 0;
    }

    /**
     * The border around a primitive, made the first time it is asked for. The border takes over the
     * widget's place and visibility. Raven keeps a slot's settings on the widget in it and does not give
     * them back, so they are set again from the primitive's style and by its container.
     */
    public static function ensureBorder(TKPrimitive $primitive): int
    {
        $widget = $primitive->native();
        $border = self::border($widget);
        if ($border !== 0) {
            return $border;
        }

        $parent = Rwidget_get_parent($widget);
        $border = Rwidget_create(R_WIDGET_BORDER);
        // Raven paints a border in its theme's panel color; this one shows only what its style gives it.
        Rborder_set_background($border, 0.0, 0.0, 0.0, 0.0);
        Rwidget_set_visibility($border, Rwidget_get_visibility($widget));
        Rwidget_set_visibility($widget, R_VISIBLE);

        if ($parent !== R_INVALID_ID) {
            $index = 0;
            while (Rwidget_get_child($parent, $index) !== $widget) {
                $index++;
            }

            Rwidget_remove_child($parent, $widget);
            Rwidget_insert_child($parent, $border, $index);
        }

        Rslot_set_padding($widget, 0.0, 0.0, 0.0, 0.0);
        Rslot_set_halign($widget, R_HALIGN_FILL);
        Rslot_set_valign($widget, $primitive instanceof TKLabel ? R_VALIGN_CENTER : R_VALIGN_FILL);
        Rwidget_add_child($border, $widget);

        // A spacer, and the content of a window, fill what is left unless their style says otherwise.
        if ($primitive instanceof TKSpacer || is_null($primitive->parent())) {
            Rslot_set_fill($border, 1.0);
        }

        self::place($border, $primitive->style(), Style::empty());

        $container = $primitive->parent();
        if (!is_null($container) && $parent !== R_INVALID_ID && method_exists($container, 'placeChildAgain')) {
            $container->placeChildAgain($primitive);
        }

        if ($primitive instanceof TKPrimitiveGroup && $primitive->isClickable()) {
            $primitive->kit()->api()->watchClicks($primitive, true);
        }

        return $border;
    }

    /** Sets what a style says about a widget's place in its parent: fill, alignment and margin. */
    public static function place(int $outer, Style $style, Style $before): void
    {
        if ($style->fill !== $before->fill && !is_null($style->fill)) {
            $style->fill === Fill::NONE ? Rslot_set_auto($outer) : Rslot_set_fill($outer, 1.0);
        }

        if ($style->align !== $before->align && !is_null($style->align)) {
            if (!is_null($style->align->horizontal)) {
                Rslot_set_halign($outer, match ($style->align->horizontal) {
                    Align::START => R_HALIGN_LEFT,
                    Align::CENTER => R_HALIGN_CENTER,
                    Align::END => R_HALIGN_RIGHT,
                    Align::FILL => R_HALIGN_FILL,
                });
            }
            if (!is_null($style->align->vertical)) {
                Rslot_set_valign($outer, match ($style->align->vertical) {
                    Align::START => R_VALIGN_TOP,
                    Align::CENTER => R_VALIGN_CENTER,
                    Align::END => R_VALIGN_BOTTOM,
                    Align::FILL => R_VALIGN_FILL,
                });
            }
        }

        if ($style->margin !== $before->margin && !is_null($style->margin)) {
            $margin = $style->margin;
            Rslot_set_padding($outer, (float) $margin->left, (float) $margin->top, (float) $margin->right, (float) $margin->bottom);
        }
    }
}
