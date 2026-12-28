<?php

namespace LaraZeus\Sky;

use Filament\Contracts\Plugin;
use Filament\Panel;
use LaraZeus\DynamicDashboard\Tests\Fixtures\OptionalPlugins\FakeSkyModel;

class SkyPlugin implements Plugin
{
    public function getId(): string
    {
        return 'zeus-sky';
    }

    public function register(Panel $panel): void {}

    public function boot(Panel $panel): void {}

    public static function get(): self
    {
        /** @var self $plugin */
        $plugin = filament('zeus-sky');

        return $plugin;
    }

    public function getModel(string $model): string
    {
        return FakeSkyModel::class;
    }
}
