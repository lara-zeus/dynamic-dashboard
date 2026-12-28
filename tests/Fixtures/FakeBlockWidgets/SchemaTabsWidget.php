<?php

namespace LaraZeus\DynamicDashboard\Tests\Fixtures\FakeBlockWidgets;

use Filament\Forms\Components\Builder\Block;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;
use Filament\Widgets\Widget as FilamentWidget;
use LaraZeus\DynamicDashboard\Concerns\InteractWithWidgets;
use LaraZeus\DynamicDashboard\Contracts\Widget;

class SchemaTabsWidget extends FilamentWidget implements Widget
{
    use InteractWithWidgets;

    public function form(): Block
    {
        return Block::make('schema_tabs')
            ->schema([
                Tabs::make('schema_tabs_inner')
                    ->schema(fn (): Schema => Schema::make()),
            ]);
    }
}
