<?php

namespace LaraZeus\DynamicDashboard\Tests\Fixtures\OptionalPlugins;

use Illuminate\Support\Collection;

class FakeBoltFormModel
{
    public static function pluck(string $column, ?string $key = null): Collection
    {
        return collect([
            'feedback' => 'Feedback Form',
        ]);
    }
}
