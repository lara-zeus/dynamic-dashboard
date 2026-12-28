<?php

use Filament\Facades\Filament;
use Filament\Forms\Components\Builder\Block;
use Filament\Panel;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use LaraZeus\DynamicDashboard\DynamicDashboardPlugin;
use LaraZeus\DynamicDashboard\Facades\DynamicDashboard;
use LaraZeus\DynamicDashboard\Tests\Fixtures\FakeBlockWidgets\NonTabsBeforeTabsWidget;
use LaraZeus\DynamicDashboard\Tests\Fixtures\FakeBlockWidgets\SchemaBlockWidget;
use LaraZeus\DynamicDashboard\Tests\Fixtures\FakeBlockWidgets\SchemaTabsWidget;

beforeEach(function (): void {
    $this->originalPanel = Filament::getCurrentOrDefaultPanel();
    $this->originalWidgets = $this->originalPanel->getWidgets();
});

afterEach(function (): void {
    Filament::setCurrentPanel($this->originalPanel);
    $this->originalPanel->widgets($this->originalWidgets);

    $plugin = $this->originalPanel->getPlugin('zeus-dynamic-dashboard');

    if ($plugin instanceof DynamicDashboardPlugin) {
        $plugin
            ->defaultOptionsTab(null)
            ->extraWidgetTabs([]);
    }
});

it('returns empty array when extraWidgetTabs closure returns a non-array', function (): void {
    $plugin = DynamicDashboardPlugin::get()
        ->extraWidgetTabs(fn (): mixed => null);

    expect($plugin->getExtraWidgetTabs())->toBe([]);
});

it('skips extra tab injection when panel does not have DynamicDashboardPlugin', function (): void {
    $emptyPanel = Panel::make()
        ->id('no-plugin-panel')
        ->widgets([NonTabsBeforeTabsWidget::class]);

    Filament::setCurrentPanel($emptyPanel);

    $widgets = DynamicDashboard::filamentWidgets();

    expect($widgets)->toHaveCount(1);

    $tabs = collect($widgets->first()->getDefaultChildComponents())
        ->first(fn (mixed $component): bool => $component instanceof Tabs);

    expect($tabs->getDefaultChildComponents())->toHaveCount(1);
});

it('handles non-array Block and Tabs schemas and appends extra tabs when no default options tab meta is present', function (): void {
    DynamicDashboardPlugin::get()->extraWidgetTabs([
        Tab::make('extra')->label('Extra')->schema([]),
    ]);

    $this->originalPanel->widgets([
        SchemaBlockWidget::class,
        SchemaTabsWidget::class,
        NonTabsBeforeTabsWidget::class,
    ]);

    $widgets = DynamicDashboard::filamentWidgets()
        ->keyBy(fn (Block $block): string => $block->getName());

    expect($widgets->has('schema_block'))->toBeTrue()
        ->and($widgets->has('schema_tabs'))->toBeTrue()
        ->and($widgets->has('non_tabs_before_tabs'))->toBeTrue();

    $nonTabsBlock = $widgets->get('non_tabs_before_tabs');
    $tabsComponent = collect($nonTabsBlock->getDefaultChildComponents())
        ->first(fn (mixed $component): bool => $component instanceof Tabs);
    $labels = array_map(fn (Tab $tab): mixed => $tab->getLabel(), $tabsComponent->getDefaultChildComponents());

    expect($labels)->toBe(['Main', 'Extra']);
});
