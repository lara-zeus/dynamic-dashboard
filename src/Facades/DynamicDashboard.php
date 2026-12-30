<?php

namespace LaraZeus\DynamicDashboard\Facades;

use Filament\Facades\Filament;
use Filament\Forms\Components\Builder\Block;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;
use LaraZeus\DynamicDashboard\Contracts\Widget;
use LaraZeus\DynamicDashboard\DynamicDashboardPlugin;
use LaraZeus\Sky\SkyPlugin;
use Symfony\Component\Finder\Finder;

class DynamicDashboard extends Facade
{
    public const DEFAULT_OPTIONS_TAB_META = 'zeus_default_options_tab';

    public const EXTRA_WIDGET_TAB_META = 'zeus_extra_widget_tab';

    protected static function getFacadeAccessor(): string
    {
        return 'dynamic-dashboard';
    }

    public static function loadClasses(string $path, string $namespace): array
    {
        $classes = [];
        $path = array_unique(Arr::wrap($path));

        foreach ((new Finder)->in($path)->files() as $className) {
            $classes[] = $namespace . $className->getFilenameWithoutExtension();
        }

        return $classes;
    }

    public static function skyTags(?string $type = null): Collection
    {
        $model = class_exists(SkyPlugin::class) && Filament::hasPlugin('zeus-sky')
            ? SkyPlugin::get()->getModel('Tag')
            : config('zeus-sky.models.Tag');

        $tags = once(static function () use ($model): Collection {
            if (! is_string($model) || ! class_exists($model)) {
                return collect();
            }

            return $model::query()
                ->whereIn('type', ['category', 'faq', 'library'])
                ->get();
        });

        if ($type === null) {
            return $tags;
        }

        return $tags->where('type', $type)->values();
    }

    public static function available(): array
    {
        $coreWidgets = self::collectWidgets(__DIR__ . '/../Widgets/Classes', 'LaraZeus\\DynamicDashboard\\Widgets\\Classes\\');
        $appWidgets = self::collectWidgets(app_path('Zeus/Widgets'), 'App\\Zeus\\Widgets\\');
        $allFilamentWidgets = self::filamentWidgets();

        $widgets = collect();

        if (! $coreWidgets->isEmpty()) {
            $widgets = $widgets->merge($coreWidgets);
        }

        if (! $appWidgets->isEmpty()) {
            $widgets = $widgets->merge($appWidgets);
        }

        if (! $allFilamentWidgets->isEmpty()) {
            $widgets = $widgets->merge($allFilamentWidgets);
        }

        return $widgets->sortBy('sort')->toArray();
    }

    public static function filamentWidgets(): Collection
    {
        return collect(
            self::setLayout(Filament::getCurrentOrDefaultPanel()->getWidgets())
        );
    }

    public static function collectWidgets(string $path, string $namespace): Collection
    {
        if (! is_dir($path)) {
            return collect();
        }

        $classes = self::loadClasses($path, $namespace);
        $allWidgets = self::setLayout($classes);

        return new Collection($allWidgets);
    }

    protected static function setLayout(array $classes): array
    {
        $allWidgets = [];

        foreach ($classes as $widget) {
            $widgetClass = new $widget;

            if ($widgetClass instanceof Widget && $widgetClass->enabled()) {
                $allWidgets[] = static::applyExtraWidgetTabs($widgetClass->form(), $widgetClass);
            }
        }

        return $allWidgets;
    }

    protected static function applyExtraWidgetTabs(Block $block, Widget $widget): Block
    {
        $panel = Filament::getCurrentOrDefaultPanel();

        if (! $panel?->hasPlugin('zeus-dynamic-dashboard')) {
            return $block;
        }

        $plugin = $panel->getPlugin('zeus-dynamic-dashboard');

        if (! $plugin instanceof DynamicDashboardPlugin) {
            return $block;
        }

        $components = $block->getDefaultChildComponents();

        if (! is_array($components)) {
            return $block;
        }

        foreach ($components as $component) {
            if (! $component instanceof Tabs) {
                continue;
            }

            $tabs = $component->getDefaultChildComponents();

            if (! is_array($tabs)) {
                break;
            }

            $tabs = array_values($tabs);

            foreach ($tabs as $existingTab) {
                if ($existingTab instanceof Tab && $existingTab->getMeta(static::EXTRA_WIDGET_TAB_META) === true) {
                    break 2;
                }
            }

            $extraTabs = $plugin->getExtraWidgetTabs($widget);

            if ($extraTabs === []) {
                break;
            }

            $extraTabs = array_map(
                fn (Tab $tab): Tab => $tab->meta(static::EXTRA_WIDGET_TAB_META, true),
                $extraTabs,
            );

            $optionsIndex = null;

            foreach ($tabs as $index => $existingTab) {
                if ($existingTab instanceof Tab && $existingTab->getMeta(static::DEFAULT_OPTIONS_TAB_META) === true) {
                    $optionsIndex = $index;

                    break;
                }
            }

            if ($optionsIndex !== null) {
                array_splice($tabs, $optionsIndex + 1, 0, $extraTabs);
            } else {
                $tabs = [...$tabs, ...$extraTabs];
            }

            $component->schema($tabs);

            break;
        }

        return $block;
    }
}
