<?php

namespace LaraZeus\DynamicDashboard\Widgets\Classes;

use Filament\Facades\Filament;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use LaraZeus\DynamicDashboard\Concerns\InteractWithWidgets;
use LaraZeus\DynamicDashboard\Contracts\Widget;
use LaraZeus\Wind\WindPlugin;
use LaraZeus\Wind\WindServiceProvider;
use LaraZeus\WindPro\WindProPlugin;
use LaraZeus\WindPro\WindProServiceProvider;

class ContactWidget implements Widget
{
    use InteractWithWidgets;

    public function enabled(): bool
    {
        return $this->hasWindPro() || $this->hasWind();
    }

    public function form(): Block
    {
        return Block::make('contact')
            ->label(__('zeus-dynamic-dashboard::dynamic-dashboard.contact'))
            ->schema([
                Tabs::make('contact_tabs')
                    ->schema([
                        Tab::make('contact')
                            ->label(__('zeus-dynamic-dashboard::dynamic-dashboard.contact'))
                            ->schema([
                                Select::make('department_slug')
                                    ->label(__('zeus-dynamic-dashboard::dynamic-dashboard.department'))
                                    ->options(function (): array {
                                        if ($this->hasWindPro()) {
                                            // @phpstan-ignore-next-line
                                            return WindProPlugin::getModel('Department')::pluck('name', 'slug')->toArray();
                                        }

                                        // @phpstan-ignore-next-line
                                        return WindPlugin::get()->getModel('Department')::pluck('name', 'slug')->toArray();
                                    })
                                    ->visible(function (): bool {
                                        if ($this->hasWindPro()) {
                                            // @phpstan-ignore-next-line
                                            return WindProPlugin::get()->hasDepartmentResource();
                                        }

                                        // @phpstan-ignore-next-line
                                        return WindPlugin::get()->hasDepartmentResource();
                                    })
                                    ->nullable(),
                            ]),
                        $this->defaultOptionsTab(),
                        ...$this->extraWidgetTabs(),
                    ]),
            ]);
    }

    protected function hasWindPro(): bool
    {
        return class_exists(WindProServiceProvider::class) && Filament::hasPlugin('zeus-wind-pro');
    }

    protected function hasWind(): bool
    {
        return class_exists(WindServiceProvider::class) && Filament::hasPlugin('zeus-wind');
    }
}
