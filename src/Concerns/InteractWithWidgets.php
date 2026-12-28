<?php

namespace LaraZeus\DynamicDashboard\Concerns;

use Filament\Facades\Filament;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Widgets\Widget;
use Illuminate\Contracts\View\View;
use LaraZeus\DynamicDashboard\DynamicDashboardPlugin;
use LaraZeus\DynamicDashboard\Facades\DynamicDashboard;

trait InteractWithWidgets
{
    public function enabled(): bool
    {
        return true;
    }

    public function renderWidget(array $data): string | View
    {
        $widgetClass = new $data['widget'];

        $view = app('dynamic-dashboardTheme') . '.widgets.' . last(explode('\\', $data['widget']));

        if ($widgetClass instanceof Widget) {
            $view = app('dynamic-dashboardTheme') . '.widgets.filament';
            // return Blade::render('');
        }

        $data = array_merge($data, $this->viewData($data));

        return view($view)
            ->with('data', array_merge($data, $this->viewData($data)))
            ->render();
    }

    public function viewData(array $data): array
    {
        return [];
    }

    public function defaultOptionsTab(): Tab
    {
        $schema = [
            TextInput::make('title')
                ->helperText(__('zeus-dynamic-dashboard::dynamic-dashboard.optional'))
                ->label(__('zeus-dynamic-dashboard::dynamic-dashboard.widget_title'))
                ->nullable(),
            Hidden::make('sort')->default(1),
            Hidden::make('widget')->default(get_called_class()),
        ];

        $tab = Tab::make('options')
            ->label(__('zeus-dynamic-dashboard::dynamic-dashboard.options'))
            ->meta(DynamicDashboard::DEFAULT_OPTIONS_TAB_META, true)
            ->schema($schema);

        $plugin = $this->resolveDynamicDashboardPlugin();

        if ($plugin === null) {
            return $tab;
        }

        $custom = $plugin->getDefaultOptionsTab($this, $tab, $schema);

        if ($custom instanceof Tab) {
            $custom->meta(DynamicDashboard::DEFAULT_OPTIONS_TAB_META, true);
            $components = $custom->getDefaultChildComponents();

            if (is_array($components)) {
                $custom->schema($this->ensureWidgetHiddenField($components, get_called_class()));
            }

            return $custom;
        }

        if (is_array($custom)) {
            return $tab->schema($this->ensureWidgetHiddenField($custom, get_called_class()));
        }

        return $tab;
    }

    /**
     * @return array<int, Tab>
     */
    public function extraWidgetTabs(): array
    {
        $plugin = $this->resolveDynamicDashboardPlugin();

        if ($plugin === null) {
            return [];
        }

        return array_map(
            fn (Tab $tab): Tab => $tab->meta(DynamicDashboard::EXTRA_WIDGET_TAB_META, true),
            $plugin->getExtraWidgetTabs($this),
        );
    }

    public function form(): Block
    {
        $widgetId = str(__CLASS__)->explode('\\')->last();

        return Block::make($widgetId)
            ->label(str($widgetId)->snake(' ')->title())
            ->schema([
                Tabs::make($widgetId . '_tabs')
                    ->schema([
                        $this->defaultOptionsTab(),
                        ...$this->extraWidgetTabs(),
                    ]),
            ]);
    }

    protected function resolveDynamicDashboardPlugin(): ?DynamicDashboardPlugin
    {
        $panel = Filament::getCurrentOrDefaultPanel();

        if (! $panel?->hasPlugin('zeus-dynamic-dashboard')) {
            return null;
        }

        $plugin = $panel->getPlugin('zeus-dynamic-dashboard');

        return $plugin instanceof DynamicDashboardPlugin ? $plugin : null;
    }

    protected function ensureWidgetHiddenField(array $components, string $widgetClass): array
    {
        $hasWidgetField = false;
        $this->syncWidgetHiddenField($components, $widgetClass, $hasWidgetField);

        if (! $hasWidgetField) {
            $components[] = Hidden::make('widget')->default($widgetClass);
        }

        return $components;
    }

    protected function syncWidgetHiddenField(array $components, string $widgetClass, bool &$hasWidgetField): void
    {
        foreach ($components as $component) {
            if ($component instanceof Hidden && $component->getName() === 'widget') {
                $component->default($widgetClass);
                $hasWidgetField = true;

                continue;
            }

            if (
                $component instanceof Component
                && ! $component instanceof Field
                && blank($component->getStatePath(isAbsolute: false))
                && $component->hasChildSchemaConfiguration('default')
            ) {
                $children = $component->getDefaultChildComponents();

                if (is_array($children)) {
                    $this->syncWidgetHiddenField($children, $widgetClass, $hasWidgetField);
                }
            }
        }
    }
}
