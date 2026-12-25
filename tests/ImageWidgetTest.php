<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use LaraZeus\DynamicDashboard\DynamicDashboardPlugin;
use LaraZeus\DynamicDashboard\Filament\Resources\LayoutResource\Pages\EditLayout;
use LaraZeus\DynamicDashboard\Models\Layout;
use LaraZeus\DynamicDashboard\Tests\Fixtures\User;
use LaraZeus\DynamicDashboard\Widgets\Classes\ImageWidget;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    config()->set('auth.providers.users.model', User::class);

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

    $disk = DynamicDashboardPlugin::get()->getUploadDisk();
    Storage::fake($disk);

    $this->user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
    ]);

    $this->actingAs($this->user);
});

it('allows saving an existing image widget file path even when builder re-keys items', function (): void {
    $disk = DynamicDashboardPlugin::get()->getUploadDisk();
    $existingPath = 'dynamic-dashboard/existing-banner.png';
    Storage::disk($disk)->put($existingPath, 'fake-image-content');

    $layout = Layout::create([
        'user_id' => $this->user->id,
        'layout_title' => 'Main Dashboard',
        'layout_slug' => 'main-dashboard',
        'widgets' => [
            'headerColumn' => [
                [
                    'type' => 'image',
                    'data' => [
                        'url' => $existingPath,
                        'alt' => 'Original banner',
                    ],
                ],
            ],
            'leftColumn' => [],
            'middleColumn' => [],
            'rightColumn' => [],
            'footerColumn' => [],
        ],
    ]);

    livewire(EditLayout::class, ['record' => $layout->getRouteKey()])
        ->assertOk()
        ->fillForm([
            'layout_title' => 'Updated Dashboard',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $layout->refresh();

    expect($layout->layout_title)->toBe('Updated Dashboard')
        ->and($layout->widgets['headerColumn'][0]['data']['url'])->toBe($existingPath);
});

it('rejects a tampered image widget file path that is not stored on the layout', function (): void {
    $disk = DynamicDashboardPlugin::get()->getUploadDisk();
    $existingPath = 'dynamic-dashboard/existing-banner.png';
    $tamperedPath = 'dynamic-dashboard/other-tenant-secret.png';
    Storage::disk($disk)->put($existingPath, 'fake-image-content');
    Storage::disk($disk)->put($tamperedPath, 'secret-content');

    $layout = Layout::create([
        'user_id' => $this->user->id,
        'layout_title' => 'Main Dashboard',
        'layout_slug' => 'main-dashboard',
        'widgets' => [
            'headerColumn' => [
                [
                    'type' => 'image',
                    'data' => [
                        'url' => $existingPath,
                        'alt' => 'Original banner',
                    ],
                ],
            ],
            'leftColumn' => [],
            'middleColumn' => [],
            'rightColumn' => [],
            'footerColumn' => [],
        ],
    ]);

    $component = livewire(EditLayout::class, ['record' => $layout->getRouteKey()])
        ->assertOk();

    $headerWidgets = $component->get('data.widgets.headerColumn');
    $uuid = array_key_first($headerWidgets);

    expect($uuid)->toBeString();

    $headerWidgets[$uuid]['data']['url'] = [$tamperedPath];

    $component
        ->set('data.widgets.headerColumn', $headerWidgets)
        ->call('save')
        ->assertHasErrors(["data.widgets.headerColumn.{$uuid}.data.url"]);

    $layout->refresh();

    expect($layout->widgets['headerColumn'][0]['data']['url'])->toBe($existingPath);
});

it('collects image paths from json strings and rejects non-model or invalid widget data', function (): void {
    $widget = new ImageWidget;
    $collector = new ReflectionMethod($widget, 'collectOriginalImagePaths');

    $json = json_encode([
        'headerColumn' => [
            [
                'type' => 'image',
                'data' => ['url' => 'dynamic-dashboard/from-json.png'],
            ],
        ],
    ]);

    expect($collector->invoke($widget, $json))->toBe(['dynamic-dashboard/from-json.png'])
        ->and($collector->invoke($widget, null))->toBe([]);

    $block = $widget->form();
    $tabs = $block->getDefaultChildComponents()[0];
    $tab = $tabs->getDefaultChildComponents()[0];
    $upload = $tab->getDefaultChildComponents()[0];
    $upload->container(Filament\Schemas\Schema::make());

    expect($upload->isFilePathAuthorized('dynamic-dashboard/any.png'))->toBeFalse();
});
