<?php

namespace LaraZeus\WindPro;

use Filament\Contracts\Plugin;
use Filament\Panel;
use LaraZeus\DynamicDashboard\Tests\Fixtures\OptionalPlugins\FakeDepartmentModel;

class WindProPlugin implements Plugin
{
    public bool $departmentsEnabled = true;

    public function getId(): string
    {
        return 'zeus-wind-pro';
    }

    public function register(Panel $panel): void {}

    public function boot(Panel $panel): void {}

    public static function get(): self
    {
        /** @var self $plugin */
        $plugin = filament('zeus-wind-pro');

        return $plugin;
    }

    public static function getModel(string $model): string
    {
        return FakeDepartmentModel::class;
    }

    public function hasDepartmentResource(): bool
    {
        return $this->departmentsEnabled;
    }
}
