<?php

use Filament\Forms\Components\Builder\Block;
use Filament\Panel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use LaraZeus\DynamicDashboard\DynamicDashboardPlugin;
use LaraZeus\DynamicDashboard\Enums\Columns;
use LaraZeus\DynamicDashboard\Facades\DynamicDashboard;
use LaraZeus\DynamicDashboard\Models\Layout;
use LaraZeus\DynamicDashboard\Tests\Fixtures\CountingViewDataWidget;
use LaraZeus\DynamicDashboard\Tests\Fixtures\DummyFilamentWidget;
use LaraZeus\DynamicDashboard\Tests\Fixtures\DummyWidget;
use LaraZeus\DynamicDashboard\Tests\Fixtures\User;

it('configures default layout and boots the plugin', function (): void {
    $plugin = DynamicDashboardPlugin::make()
        ->setDefaultLayout('custom-layout');

    expect($plugin->getDefaultLayout())->toBe('custom-layout')
        ->and($plugin->getId())->toBe('zeus-dynamic-dashboard');

    $plugin->boot(Panel::make()->id('test'));
});

it('returns translated labels, spans, and classes for all Columns enum cases', function (): void {
    foreach (Columns::cases() as $column) {
        expect($column->getLabel())->toBeString()->not->toBeEmpty()
            ->and($column->span())->toBeInt()->toBeGreaterThan(0)
            ->and($column->class())->toStartWith('md:col-span-');
    }
});

it('defines Layout user relationship', function (): void {
    Schema::dropIfExists('layouts');
    Schema::dropIfExists('users');

    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->timestamps();
    });

    $migration = include __DIR__ . '/../database/migrations/create_layouts_table.php.stub';
    $migration->up();

    config()->set('auth.providers.users.model', User::class);

    $user = User::create([
        'name' => 'Owner',
        'email' => 'owner@example.com',
        'password' => 'password',
    ]);

    $layout = Layout::create([
        'user_id' => $user->id,
        'layout_title' => 'Test',
        'layout_slug' => 'test',
        'widgets' => [],
    ]);

    expect($layout->user->id)->toBe($user->id);
});

it('renders and builds forms with InteractWithWidgets', function (): void {
    $widget = new DummyWidget;

    expect($widget->enabled())->toBeTrue()
        ->and($widget->viewData([]))->toBe([])
        ->and($widget->form())->toBeInstanceOf(Block::class);

    $rendered = $widget->renderWidget([
        'widget' => DummyFilamentWidget::class,
    ]);

    expect($rendered)->toBeString();
});

it('calls viewData only once when rendering a widget', function (): void {
    $widget = new CountingViewDataWidget;

    $widget->renderWidget([
        'widget' => DummyFilamentWidget::class,
    ]);

    expect($widget->viewDataCalls)->toBe(1);
});

it('exposes facade accessor and merges app and filament widgets', function (): void {
    $accessor = (new ReflectionMethod(DynamicDashboard::class, 'getFacadeAccessor'))
        ->invoke(null);

    expect($accessor)->toBe('dynamic-dashboard');

    $originalAppPath = app()->path();
    $tempAppPath = sys_get_temp_dir() . '/zeus-dynamic-dashboard-coverage-' . getmypid() . '-' . uniqid();
    $appWidgetsDir = $tempAppPath . '/Zeus/Widgets';
    File::ensureDirectoryExists($appWidgetsDir);
    $widgetFile = $appWidgetsDir . '/TempCoverageWidget.php';
    File::put($widgetFile, <<<'PHP'
<?php

namespace App\Zeus\Widgets;

use LaraZeus\DynamicDashboard\Concerns\InteractWithWidgets;
use LaraZeus\DynamicDashboard\Contracts\Widget;

class TempCoverageWidget implements Widget
{
    use InteractWithWidgets;
}
PHP);

    app()->useAppPath($tempAppPath);

    try {
        if (! class_exists('App\\Zeus\\Widgets\\TempCoverageWidget')) {
            require_once $widgetFile;
        }

        filament()->getCurrentOrDefaultPanel()->widgets([DummyFilamentWidget::class]);

        $available = DynamicDashboard::available();

        expect($available)->toBeArray()->not->toBeEmpty();
    } finally {
        app()->useAppPath($originalAppPath);
        File::deleteDirectory($tempAppPath);
    }
});
