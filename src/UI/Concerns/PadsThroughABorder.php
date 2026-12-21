<?php

namespace Jovian\UIToolkits\Raven\UI\Concerns;

use Jovian\UIToolkits\Raven\UI\RavenSlot;
use Surface\Contracts\Toolkits\UI\Insets;

/**
 * Spacing and padding for a Raven box, which has a spacing of its own and is padded by a border.
 */
trait PadsThroughABorder
{
    protected function applySpacing(int $spacing): void
    {
        Rpanel_set_spacing($this->native(), (float) $spacing);
    }

    protected function applyPadding(Insets $padding): void
    {
        if (RavenSlot::border($this->native()) !== 0 || !$padding->equals(new Insets())) {
            Rborder_set_padding(
                RavenSlot::ensureBorder($this),
                (float) $padding->left,
                (float) $padding->top,
                (float) $padding->right,
                (float) $padding->bottom,
            );
        }
    }
}
