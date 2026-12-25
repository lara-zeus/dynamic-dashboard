<?php

namespace LaraZeus\DynamicDashboard\Tests\Fixtures;

use Filament\Widgets\Widget as FilamentWidget;
use Illuminate\Contracts\View\View;
use LaraZeus\DynamicDashboard\Concerns\InteractWithWidgets;
use LaraZeus\DynamicDashboard\Contracts\Widget;

class DummyFilamentWidget extends FilamentWidget implements Widget
{
    use InteractWithWidgets;

    public function render(): View
    {
        return view('zeus::themes.zeus.dynamic-dashboard.widgets.ImageWidget', [
            'data' => [],
        ]);
    }
}
