<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use LaraZeus\DynamicDashboard\Models\Layout;
use LaraZeus\DynamicDashboard\Widgets\Classes\ImageWidget;

beforeEach(function (): void {
    Schema::dropIfExists('layouts');

    $migration = include __DIR__ . '/../database/migrations/create_layouts_table.php.stub';
    $migration->up();
});

it('runs the publish command', function (): void {
    $this->artisan('dynamic-dashboard:publish')
        ->expectsOutputToContain('Zeus and Dynamic Dashboard has been Published successfully')
        ->assertExitCode(0);
});

it('updates legacy Rain widget class names to DynamicDashboard', function (): void {
    $layout = Layout::create([
        'user_id' => 1,
        'layout_title' => 'Legacy',
        'layout_slug' => 'legacy',
        'widgets' => [
            'headerColumn' => [
                [
                    'type' => 'image',
                    'data' => [
                        'widget' => 'LaraZeus\Rain\Widgets\Classes\ImageWidget',
                    ],
                ],
            ],
        ],
    ]);

    $this->artisan('dynamic-dashboard:update-class')
        ->assertExitCode(0);

    $layout->refresh();

    expect($layout->widgets['headerColumn'][0]['data']['widget'])
        ->toBe(ImageWidget::class);
});

it('creates a custom widget class and blade view', function (): void {
    $classPath = 'app/Zeus/Widgets/SampleWidget.php';
    $viewPath = 'resources/views/vendor/zeus/themes/zeus/dynamic-dashboard/widgets/' . config('zeus.theme') . '/widgets/SampleWidget.blade.php';

    File::delete($classPath);
    File::delete($viewPath);

    $this->artisan('make:zeus-widget', ['name' => 'Sample'])
        ->expectsOutputToContain('zeus widget created successfully!')
        ->assertExitCode(0);

    expect(File::exists($classPath))->toBeTrue()
        ->and(File::exists($viewPath))->toBeTrue();

    File::deleteDirectory('app');
    File::deleteDirectory('resources/views/vendor');
});

afterEach(function (): void {
    Schema::dropIfExists('layouts');
});
