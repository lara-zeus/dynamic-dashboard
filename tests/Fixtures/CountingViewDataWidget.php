<?php

namespace LaraZeus\DynamicDashboard\Tests\Fixtures;

use LaraZeus\DynamicDashboard\Concerns\InteractWithWidgets;
use LaraZeus\DynamicDashboard\Contracts\Widget;

class CountingViewDataWidget implements Widget
{
    use InteractWithWidgets;

    public int $viewDataCalls = 0;

    public function viewData(array $data): array
    {
        $this->viewDataCalls++;

        return ['computed' => 'value'];
    }
}
