<?php

namespace LaraZeus\DynamicDashboard\Tests\Fixtures\FakeBlockWidgets;

use Filament\Forms\Components\Builder\Block;
use Filament\Schemas\Schema;
use Filament\Widgets\Widget as FilamentWidget;
use LaraZeus\DynamicDashboard\Concerns\InteractWithWidgets;
use LaraZeus\DynamicDashboard\Contracts\Widget;

class SchemaBlockWidget extends FilamentWidget implements Widget
{
    use InteractWithWidgets;

    public function form(): Block
    {
        return Block::make('schema_block')
            ->schema(fn (): Schema => Schema::make());
    }
}
