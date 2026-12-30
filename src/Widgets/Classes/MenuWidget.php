<?php

namespace LaraZeus\DynamicDashboard\Widgets\Classes;

use Filament\Facades\Filament;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use LaraZeus\DynamicDashboard\Concerns\InteractWithWidgets;
use LaraZeus\DynamicDashboard\Contracts\Widget;
use LaraZeus\Sky\SkyPlugin;
use LaraZeus\Sky\SkyServiceProvider;

class MenuWidget implements Widget
{
    use InteractWithWidgets;

    public function enabled(): bool
    {
        return class_exists(SkyServiceProvider::class) && Filament::hasPlugin('zeus-sky');
    }

    public function form(): Block
    {
        return Block::make('Menu')
            ->label(__('zeus-dynamic-dashboard::dynamic-dashboard.menu'))
            ->schema([
                Tabs::make('Menu_tabs')
                    ->schema([
                        Tab::make('Menu')
                            ->label(__('zeus-dynamic-dashboard::dynamic-dashboard.menu'))
                            ->schema([
                                Select::make('menu_slug')
                                    ->required()
                                    ->options(static fn (): array => static::menuOptions()),
                                Select::make('menu_dir')
                                    ->default('vertical')
                                    ->options([
                                        'vertical' => __('zeus-dynamic-dashboard::dynamic-dashboard.vertical'),
                                        'horizontal' => __('zeus-dynamic-dashboard::dynamic-dashboard.horizontal'),
                                    ]),
                            ]),
                        $this->defaultOptionsTab(),
                        ...$this->extraWidgetTabs(),
                    ]),
            ]);
    }

    public function viewData(array $data): array
    {
        return [
            'menu' => ($data['menu_slug'] !== null) ? static::resolveMenu($data['menu_slug']) : null,
        ];
    }

    protected static function menuOptions(): array
    {
        // @phpstan-ignore-next-line
        $model = SkyPlugin::get()->getModel('Navigation');

        return once(static fn (): array => $model::pluck('name', 'handle')->all());
    }

    protected static function resolveMenu(string $menuSlug): mixed
    {
        $model = config('zeus-sky.models.Navigation');

        return once(static fn (): mixed => $model::fromHandle($menuSlug));
    }
}
