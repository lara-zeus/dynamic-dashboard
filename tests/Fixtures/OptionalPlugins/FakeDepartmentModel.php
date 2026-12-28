<?php

namespace LaraZeus\DynamicDashboard\Tests\Fixtures\OptionalPlugins;

use Illuminate\Support\Collection;

class FakeDepartmentModel
{
    public static function pluck(string $column, ?string $key = null): Collection
    {
        return collect([
            'sales' => 'Sales',
            'support' => 'Support',
        ]);
    }
}
