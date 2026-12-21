<?php

namespace Jovian\UIToolkits\Raven\Toolkits;

use Surface\Toolkits\ToolkitLibraryConnectionBridge;
use Surface\Contracts\Toolkits\Menus\NativeMenuBar;
use Surface\Contracts\Toolkits\UI\TKRow;
use Surface\Contracts\Toolkits\UI\TKFlow;
use Surface\Contracts\Toolkits\UI\TKGrid;
use Surface\Contracts\Toolkits\UI\TKLink;
use Surface\Contracts\Toolkits\UI\TKTree;
use Surface\Contracts\Toolkits\UI\TKFixed;
use Surface\Contracts\Toolkits\UI\TKImage;
use Surface\Contracts\Toolkits\UI\TKLabel;
use Surface\Contracts\Toolkits\UI\TKAudio;
use Surface\Contracts\Toolkits\UI\TKTable;
use Surface\Contracts\Toolkits\UI\TKVideo;
use Surface\Contracts\Toolkits\UI\TKSpacer;
use Surface\Contracts\Toolkits\UI\TKButton;
use Surface\Contracts\Toolkits\UI\TKCanvas;
use Surface\Contracts\Toolkits\UI\TKColumn;
use Surface\Contracts\Toolkits\UI\TKSlider;
use Surface\Contracts\Toolkits\UI\TKToggle;
use Surface\Contracts\Toolkits\UI\TKOverlay;
use Surface\Contracts\Toolkits\UI\TKSpinner;
use Surface\Contracts\Toolkits\UI\TKTabView;
use Surface\Contracts\Toolkits\UI\TKWebView;
use Surface\Contracts\Toolkits\UI\TKCheckbox;
use Surface\Contracts\Toolkits\UI\TKComboBox;
use Surface\Contracts\Toolkits\UI\TKDropdown;
use Surface\Contracts\Toolkits\UI\TKListView;
use Surface\Contracts\Toolkits\UI\TKTextArea;
use Surface\Contracts\Toolkits\UI\TKSeparator;
use Surface\Contracts\Toolkits\UI\TKSplitView;
use Surface\Contracts\Toolkits\UI\TKTextInput;
use Surface\Contracts\Toolkits\UI\TKDatepicker;
use Surface\Contracts\Toolkits\UI\TKScrollView;
use Surface\Contracts\Toolkits\UI\TKProgressBar;
use Surface\Contracts\Toolkits\UI\TKToggleButton;
use Surface\Contracts\Toolkits\UI\TKCollectionView;
use Surface\Contracts\Toolkits\UI\TKSegmentedControl;
use Surface\Contracts\Windowing\MixedFunctionWindow;
use Jovian\UIToolkits\Raven\Menus\RavenMenuBar;
use Jovian\UIToolkits\Raven\UI\RavenRow;
use Jovian\UIToolkits\Raven\UI\RavenFlow;
use Jovian\UIToolkits\Raven\UI\RavenGrid;
use Jovian\UIToolkits\Raven\UI\RavenLink;
use Jovian\UIToolkits\Raven\UI\RavenTree;
use Jovian\UIToolkits\Raven\UI\RavenFixed;
use Jovian\UIToolkits\Raven\UI\RavenImage;
use Jovian\UIToolkits\Raven\UI\RavenLabel;
use Jovian\UIToolkits\Raven\UI\RavenAudio;
use Jovian\UIToolkits\Raven\UI\RavenTable;
use Jovian\UIToolkits\Raven\UI\RavenVideo;
use Jovian\UIToolkits\Raven\UI\RavenSpacer;
use Jovian\UIToolkits\Raven\UI\RavenButton;
use Jovian\UIToolkits\Raven\UI\RavenCanvas;
use Jovian\UIToolkits\Raven\UI\RavenColumn;
use Jovian\UIToolkits\Raven\UI\RavenSlider;
use Jovian\UIToolkits\Raven\UI\RavenToggle;
use Jovian\UIToolkits\Raven\UI\RavenOverlay;
use Jovian\UIToolkits\Raven\UI\RavenSpinner;
use Jovian\UIToolkits\Raven\UI\RavenTabView;
use Jovian\UIToolkits\Raven\UI\RavenWebView;
use Jovian\UIToolkits\Raven\UI\RavenCheckbox;
use Jovian\UIToolkits\Raven\UI\RavenComboBox;
use Jovian\UIToolkits\Raven\UI\RavenDropdown;
use Jovian\UIToolkits\Raven\UI\RavenListView;
use Jovian\UIToolkits\Raven\UI\RavenTextArea;
use Jovian\UIToolkits\Raven\UI\RavenSeparator;
use Jovian\UIToolkits\Raven\UI\RavenSplitView;
use Jovian\UIToolkits\Raven\UI\RavenTextInput;
use Jovian\UIToolkits\Raven\UI\RavenDatepicker;
use Jovian\UIToolkits\Raven\UI\RavenScrollView;
use Jovian\UIToolkits\Raven\UI\RavenProgressBar;
use Jovian\UIToolkits\Raven\UI\RavenToggleButton;
use Jovian\UIToolkits\Raven\UI\RavenCollectionView;
use Jovian\UIToolkits\Raven\UI\RavenSegmentedControl;

class RavenToolkitBridge extends ToolkitLibraryConnectionBridge
{
    public function toolkit(): string
    {
        return 'raven';
    }

    public function makeMenuBar(?MixedFunctionWindow $window = null): ?NativeMenuBar
    {
        $native = $window?->nativeWindow();

        return new RavenMenuBar(is_int($native) ? $native : null, $this->menuCoordinator->isMac());
    }

    protected function wireAPILibrary(): void
    {
        $this->api = new RavenToolkitAPI();
    }

    protected function registerPrimitives(): void
    {
        $this->registerPrimitive(TKColumn::class, RavenColumn::class)
            ->registerPrimitive(TKRow::class, RavenRow::class)
            ->registerPrimitive(TKLabel::class, RavenLabel::class)
            ->registerPrimitive(TKButton::class, RavenButton::class)
            ->registerPrimitive(TKTextInput::class, RavenTextInput::class)
            ->registerPrimitive(TKTextArea::class, RavenTextArea::class)
            ->registerPrimitive(TKCheckbox::class, RavenCheckbox::class)
            ->registerPrimitive(TKToggle::class, RavenToggle::class)
            ->registerPrimitive(TKToggleButton::class, RavenToggleButton::class)
            ->registerPrimitive(TKSegmentedControl::class, RavenSegmentedControl::class)
            ->registerPrimitive(TKDropdown::class, RavenDropdown::class)
            ->registerPrimitive(TKComboBox::class, RavenComboBox::class)
            ->registerPrimitive(TKDatepicker::class, RavenDatepicker::class)
            ->registerPrimitive(TKSlider::class, RavenSlider::class)
            ->registerPrimitive(TKProgressBar::class, RavenProgressBar::class)
            ->registerPrimitive(TKSpinner::class, RavenSpinner::class)
            ->registerPrimitive(TKSeparator::class, RavenSeparator::class)
            ->registerPrimitive(TKLink::class, RavenLink::class)
            ->registerPrimitive(TKImage::class, RavenImage::class)
            ->registerPrimitive(TKScrollView::class, RavenScrollView::class)
            ->registerPrimitive(TKSplitView::class, RavenSplitView::class)
            ->registerPrimitive(TKTabView::class, RavenTabView::class)
            ->registerPrimitive(TKGrid::class, RavenGrid::class)
            ->registerPrimitive(TKFlow::class, RavenFlow::class)
            ->registerPrimitive(TKFixed::class, RavenFixed::class)
            ->registerPrimitive(TKOverlay::class, RavenOverlay::class)
            ->registerPrimitive(TKListView::class, RavenListView::class)
            ->registerPrimitive(TKCollectionView::class, RavenCollectionView::class)
            ->registerPrimitive(TKTable::class, RavenTable::class)
            ->registerPrimitive(TKTree::class, RavenTree::class)
            ->registerPrimitive(TKSpacer::class, RavenSpacer::class)
            ->registerPrimitive(TKCanvas::class, RavenCanvas::class)
            ->registerPrimitive(TKVideo::class, RavenVideo::class)
            ->registerPrimitive(TKAudio::class, RavenAudio::class);

        if (function_exists('Rsystem_web_view_is_supported') && Rsystem_web_view_is_supported() === 1) {
            $this->registerPrimitive(TKWebView::class, RavenWebView::class);
        }
    }
}
