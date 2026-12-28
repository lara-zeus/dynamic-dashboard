<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use LaraZeus\DynamicDashboard\DynamicDashboardPlugin;
use LaraZeus\DynamicDashboard\Filament\Pages\DynamicDashboard as DynamicDashboardPage;
use LaraZeus\DynamicDashboard\Filament\Resources\LayoutResource;
use LaraZeus\DynamicDashboard\Filament\Resources\LayoutResource\Pages\CreateLayout;
use LaraZeus\DynamicDashboard\Filament\Resources\LayoutResource\Pages\EditLayout;
use LaraZeus\DynamicDashboard\Filament\Resources\LayoutResource\Pages\ListLayout;
use LaraZeus\DynamicDashboard\Livewire\Layouts;
use LaraZeus\DynamicDashboard\Models\Layout;
use LaraZeus\DynamicDashboard\Tests\Fixtures\User;
use LaraZeus\SEO\SEOServiceProvider;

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

    $this->user = User::create([
        'name' => 'Admin',
        'email' => 'admin@example.com',
        'password' => 'password',
    ]);

    $this->actingAs($this->user);
});

it('can list and create layouts through LayoutResource', function (): void {
    livewire(ListLayout::class)
        ->assertOk();

    livewire(CreateLayout::class)
        ->assertOk()
        ->fillForm([
            'layout_title' => 'My New Dashboard',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $layout = Layout::first();

    expect($layout)->not->toBeNull()
        ->and($layout->layout_slug)->toBe('my-new-dashboard')
        ->and(LayoutResource::getNavigationLabel())->toBeString()
        ->and(LayoutResource::getNavigationGroup())->toBeString()
        ->and(LayoutResource::shouldRegisterNavigation())->toBeTrue();
});

it('mounts DynamicDashboard page with user layout and fallback slug layout', function (): void {
    $fallbackLayout = Layout::create([
        'user_id' => 999,
        'layout_title' => 'Fallback',
        'layout_slug' => 'new-page',
        'widgets' => [],
        'is_active' => 1,
    ]);

    livewire(DynamicDashboardPage::class)
        ->assertOk()
        ->assertSet('dashLayout.id', $fallbackLayout->id)
        ->assertActionExists('edit');

    $userLayout = Layout::create([
        'user_id' => $this->user->id,
        'layout_title' => 'User Layout',
        'layout_slug' => 'user-layout',
        'widgets' => [],
        'is_active' => 1,
    ]);

    livewire(DynamicDashboardPage::class)
        ->assertOk()
        ->assertSet('dashLayout.id', $userLayout->id);
});

it('renders the frontend Layouts livewire component', function (): void {
    app()->register(SEOServiceProvider::class);

    Layout::create([
        'user_id' => $this->user->id,
        'layout_title' => 'Home',
        'layout_slug' => 'new-page',
        'widgets' => [],
        'is_active' => 1,
    ]);

    livewire(Layouts::class)
        ->assertOk();
});

it('supports customizing navigation sort on LayoutResource', function (): void {
    $plugin = DynamicDashboardPlugin::get();

    expect(LayoutResource::getNavigationSort())->toBe(20);

    $plugin->navigationSort(5);
    expect(LayoutResource::getNavigationSort())->toBe(5);

    $plugin->navigationSort([LayoutResource::class => 42]);
    expect(LayoutResource::getNavigationSort())->toBe(42);

    $plugin->navigationSort(fn (?string $resource): ?int => $resource === LayoutResource::class ? 99 : null);
    expect(LayoutResource::getNavigationSort())->toBe(99);

    $plugin->navigationSort(null);
    expect(LayoutResource::getNavigationSort())->toBe(20);
});

it('uses route name prefix for LayoutResource open actions', function (): void {
    Route::get('/prefixed/{slug?}', Layouts::class)->name('custom.landing-page');
    Route::get('/closure/{slug?}', Layouts::class)->name('closure.landing-page');
    app('router')->getRoutes()->refreshNameLookups();

    $layout = Layout::create([
        'user_id' => $this->user->id,
        'layout_title' => 'Prefixed Layout',
        'layout_slug' => 'prefixed-layout',
        'widgets' => [],
        'is_active' => 1,
    ]);

    $plugin = DynamicDashboardPlugin::get();

    try {
        expect($plugin->getRouteNamePrefix())->toBeNull();

        livewire(ListLayout::class)
            ->assertOk()
            ->assertTableActionHasUrl('show', route('landing-page', $layout->layout_slug), $layout);

        livewire(EditLayout::class, ['record' => $layout->getRouteKey()])
            ->assertOk()
            ->assertActionHasUrl('view', route('landing-page', ['slug' => $layout->layout_slug]));

        $plugin->routePrefix('custom.');
        expect($plugin->getRouteNamePrefix())->toBe('custom.');

        livewire(ListLayout::class)
            ->assertOk()
            ->assertTableActionHasUrl('show', route('custom.landing-page', $layout->layout_slug), $layout);

        livewire(EditLayout::class, ['record' => $layout->getRouteKey()])
            ->assertOk()
            ->assertActionHasUrl('view', route('custom.landing-page', ['slug' => $layout->layout_slug]));

        $plugin->routePrefix(fn (): string => 'closure.');
        expect($plugin->getRouteNamePrefix())->toBe('closure.');

        livewire(ListLayout::class)
            ->assertOk()
            ->assertTableActionHasUrl('show', route('closure.landing-page', $layout->layout_slug), $layout);

        livewire(EditLayout::class, ['record' => $layout->getRouteKey()])
            ->assertOk()
            ->assertActionHasUrl('view', route('closure.landing-page', ['slug' => $layout->layout_slug]));
    } finally {
        $plugin->routePrefix(null);
    }
});
