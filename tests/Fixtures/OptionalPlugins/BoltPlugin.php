<?php

namespace LaraZeus\Bolt;

use LaraZeus\DynamicDashboard\Tests\Fixtures\OptionalPlugins\FakeBoltFormModel;

class BoltPlugin
{
    public static function getModel(string $model): string
    {
        return FakeBoltFormModel::class;
    }
}
