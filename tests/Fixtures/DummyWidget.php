<?php

namespace LaraZeus\DynamicDashboard\Tests\Fixtures;

use LaraZeus\DynamicDashboard\Concerns\InteractWithWidgets;
use LaraZeus\DynamicDashboard\Contracts\Widget;

class DummyWidget implements Widget
{
    use InteractWithWidgets;
}
