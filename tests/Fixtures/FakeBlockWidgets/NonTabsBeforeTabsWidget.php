<?php

namespace LaraZeus\DynamicDashboard\Tests\Fixtures\FakeBlockWidgets;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Widgets\Widget as FilamentWidget;
use LaraZeus\DynamicDashboard\Concerns\InteractWithWidgets;
use LaraZeus\DynamicDashboard\Contracts\Widget;

class NonTabsBeforeTabsWidget extends FilamentWidget implements Widget
{
    use InteractWithWidgets;

    public function form(): Block
    {
        return Block::make('non_tabs_before_tabs')
            ->schema([
                TextInput::make('lead'),
                Tabs::make('custom_tabs')
                    ->schema([
                        Tab::make('main')
                            ->label('Main')
                            ->schema([
                                TextInput::make('body'),
                            ]),
                    ]),
            ]);
    }
}
