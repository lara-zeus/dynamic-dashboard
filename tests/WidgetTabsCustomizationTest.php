<?php

use Filament\Facades\Filament;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Panel;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use LaraZeus\DynamicDashboard\Contracts\Widget;
use LaraZeus\DynamicDashboard\DynamicDashboardPlugin;
use LaraZeus\DynamicDashboard\Facades\DynamicDashboard;
use LaraZeus\DynamicDashboard\Filament\Resources\LayoutResource;
use LaraZeus\DynamicDashboard\Filament\Resources\LayoutResource\Pages\CreateLayout;
use LaraZeus\DynamicDashboard\Livewire\Layouts;
use LaraZeus\DynamicDashboard\Models\Layout;
use LaraZeus\DynamicDashboard\Tests\Fixtures\DummyFilamentWidget;
use LaraZeus\DynamicDashboard\Tests\Fixtures\DummyWidget;
use LaraZeus\DynamicDashboard\Tests\Fixtures\User;
use LaraZeus\DynamicDashboard\Widgets\Classes\ContactWidget;
use LaraZeus\DynamicDashboard\Widgets\Classes\HeadingWidget;
use LaraZeus\DynamicDashboard\Widgets\Classes\ImageWidget;
use LaraZeus\SEO\SEOServiceProvider;

use function Pest\Livewire\livewire;

function extractWidgetTabs(Block $block): array
{
    $tabsComponent = collect($block->getDefaultChildComponents())
        ->first(fn (mixed $component): bool => $component instanceof Tabs);

    expect($tabsComponent)->toBeInstanceOf(Tabs::class);

    return array_values($tabsComponent->getDefaultChildComponents());
}

function extractTabFieldNames(Tab $tab): array
{
    return collect($tab->getDefaultChildComponents())
        ->filter(fn (mixed $component): bool => $component instanceof Field)
        ->map(fn (Field $field): string => $field->getName())
        ->values()
        ->all();
}

function findHiddenWidgetFields(array $components): array
{
    $fields = [];

    foreach ($components as $component) {
        if ($component instanceof Hidden && $component->getName() === 'widget') {
            $fields[] = $component;

            continue;
        }

        if ($component instanceof Section && $component->hasChildSchemaConfiguration('default')) {
            $children = $component->getDefaultChildComponents();

            if (is_array($children)) {
                $fields = [...$fields, ...findHiddenWidgetFields($children)];
            }
        }
    }

    return $fields;
}

beforeEach(function (): void {
    $this->originalPanel = Filament::getCurrentOrDefaultPanel();
    $this->originalWidgets = $this->originalPanel->getWidgets();
});

afterEach(function (): void {
    Filament::setCurrentPanel($this->originalPanel);
    $this->originalPanel->widgets($this->originalWidgets);

    $plugin = $this->originalPanel->getPlugin('zeus-dynamic-dashboard');

    if ($plugin instanceof DynamicDashboardPlugin) {
        $plugin
            ->defaultOptionsTab(null)
            ->extraWidgetTabs([])
            ->blockPickerColumns(null)
            ->blockPickerWidth(null);
    }
});

it('preserves default options tab behavior with no customization configured', function (): void {
    $tabs = extractWidgetTabs((new HeadingWidget)->form());

    expect($tabs)->toHaveCount(2);

    $optionsTab = $tabs[1];

    expect($optionsTab)->toBeInstanceOf(Tab::class)
        ->and($optionsTab->getLabel())->toBe(__('zeus-dynamic-dashboard::dynamic-dashboard.options'))
        ->and($optionsTab->getMeta(DynamicDashboard::DEFAULT_OPTIONS_TAB_META))->toBeTrue()
        ->and(extractTabFieldNames($optionsTab))->toBe(['title', 'sort', 'widget']);

    $components = $optionsTab->getDefaultChildComponents();

    expect($components[1])->toBeInstanceOf(Hidden::class)
        ->and($components[1]->getName())->toBe('sort')
        ->and($components[1]->getDefaultState())->toBe(1);

    $hiddenFields = findHiddenWidgetFields($components);

    expect($hiddenFields)->toHaveCount(1)
        ->and($hiddenFields[0]->getDefaultState())->toBe(HeadingWidget::class);
});

it('appends static extraWidgetTabs after defaultOptionsTab across core, dummy, filament, and legacy app widgets', function (): void {
    $plugin = DynamicDashboardPlugin::get();
    $plugin->extraWidgetTabs([
        Tab::make('visibility')
            ->label('Visibility')
            ->schema([
                Toggle::make('hide_on_mobile'),
            ]),
        Tab::make('analytics')
            ->label('Analytics')
            ->schema([
                TextInput::make('event_name'),
            ]),
    ]);

    $originalAppPath = app()->path();
    $tempAppPath = sys_get_temp_dir() . '/zeus-dynamic-dashboard-test-' . getmypid() . '-' . uniqid();
    $appWidgetsDir = $tempAppPath . '/Zeus/Widgets';
    $widgetFile = $appWidgetsDir . '/LegacyCustomWidget.php';
    File::ensureDirectoryExists($appWidgetsDir);
    File::copy(__DIR__ . '/Fixtures/LegacyCustomWidget.stub', $widgetFile);
    app()->useAppPath($tempAppPath);

    try {
        if (! class_exists('App\\Zeus\\Widgets\\LegacyCustomWidget')) {
            require_once $widgetFile;
        }

        $this->originalPanel->widgets([DummyFilamentWidget::class]);

        $available = collect(DynamicDashboard::available())
            ->keyBy(fn (Block $block): string => $block->getName());

        foreach (['paragraph', 'image', 'legacy_custom'] as $blockName) {
            expect($available->has($blockName))->toBeTrue();

            $tabs = extractWidgetTabs($available->get($blockName));
            $labels = array_map(fn (Tab $tab): mixed => $tab->getLabel(), $tabs);

            expect($labels)->toHaveCount(4)
                ->and($labels[1])->toBe(__('zeus-dynamic-dashboard::dynamic-dashboard.options'))
                ->and($labels[2])->toBe('Visibility')
                ->and($labels[3])->toBe('Analytics');
        }

        expect($available->has('DummyFilamentWidget'))->toBeTrue();

        $dummyLabels = array_map(
            fn (Tab $tab): mixed => $tab->getLabel(),
            extractWidgetTabs($available->get('DummyFilamentWidget')),
        );

        expect($dummyLabels)->toBe([
            __('zeus-dynamic-dashboard::dynamic-dashboard.options'),
            'Visibility',
            'Analytics',
        ]);

        $directDummyLabels = array_map(
            fn (Tab $tab): mixed => $tab->getLabel(),
            extractWidgetTabs((new DummyWidget)->form()),
        );

        expect($directDummyLabels)->toBe([
            __('zeus-dynamic-dashboard::dynamic-dashboard.options'),
            'Visibility',
            'Analytics',
        ]);
    } finally {
        app()->useAppPath($originalAppPath);
        File::deleteDirectory($tempAppPath);
    }
});

it('includes all extraWidgetTabs without duplicates when widgets call extraWidgetTabs directly', function (): void {
    $plugin = DynamicDashboardPlugin::get();
    $plugin->extraWidgetTabs([
        Tab::make('visibility')->label('Visibility')->schema([Toggle::make('hide_on_mobile')]),
        Tab::make('tracking')->label('Tracking')->schema([TextInput::make('tracking_id')]),
    ]);

    $this->originalPanel->widgets([DummyFilamentWidget::class]);

    $available = collect(DynamicDashboard::available())
        ->keyBy(fn (Block $block): string => $block->getName());

    $headingTabs = extractWidgetTabs($available->get('paragraph'));
    $headingLabels = array_map(fn (Tab $tab): mixed => $tab->getLabel(), $headingTabs);

    expect($headingLabels)->toBe([
        __('zeus-dynamic-dashboard::dynamic-dashboard.paragraph'),
        __('zeus-dynamic-dashboard::dynamic-dashboard.options'),
        'Visibility',
        'Tracking',
    ]);

    $dummyTabs = extractWidgetTabs($available->get('DummyFilamentWidget'));
    $dummyLabels = array_map(fn (Tab $tab): mixed => $tab->getLabel(), $dummyTabs);

    expect($dummyLabels)->toBe([
        __('zeus-dynamic-dashboard::dynamic-dashboard.options'),
        'Visibility',
        'Tracking',
    ]);

    $directDummyTabs = extractWidgetTabs((new DummyWidget)->form());
    $directDummyLabels = array_map(fn (Tab $tab): mixed => $tab->getLabel(), $directDummyTabs);

    expect($directDummyLabels)->toBe([
        __('zeus-dynamic-dashboard::dynamic-dashboard.options'),
        'Visibility',
        'Tracking',
    ]);
});

it('clones extra tabs and child fields independently across widgets', function (): void {
    $sharedTab = Tab::make('shared')
        ->label('Shared')
        ->schema([
            TextInput::make('shared_field'),
        ]);

    DynamicDashboardPlugin::get()->extraWidgetTabs([$sharedTab]);

    $headingTabs = extractWidgetTabs((new HeadingWidget)->form());
    $imageTabs = extractWidgetTabs((new ImageWidget)->form());

    $headingExtraTab = $headingTabs[2];
    $imageExtraTab = $imageTabs[2];

    expect($headingExtraTab)->not->toBe($imageExtraTab)
        ->and($headingExtraTab)->not->toBe($sharedTab)
        ->and($headingExtraTab->getDefaultChildComponents()[0])
        ->not->toBe($imageExtraTab->getDefaultChildComponents()[0])
        ->and($headingExtraTab->getDefaultChildComponents()[0])
        ->not->toBe($sharedTab->getDefaultChildComponents()[0]);
});

it('supports closure-based extraWidgetTabs receiving the Widget instance', function (): void {
    DynamicDashboardPlugin::get()->extraWidgetTabs(
        fn (Widget $widget): array => $widget instanceof HeadingWidget
            ? [Tab::make('seo')->label('SEO')->schema([TextInput::make('anchor_id')])]
            : [],
    );

    $headingTabs = extractWidgetTabs((new HeadingWidget)->form());
    $imageTabs = extractWidgetTabs((new ImageWidget)->form());

    expect($headingTabs)->toHaveCount(3)
        ->and($headingTabs[2]->getLabel())->toBe('SEO')
        ->and($imageTabs)->toHaveCount(2);
});

it('replaces defaultOptionsTab schema with static array while appending cloned widget hidden fields', function (): void {
    $sharedField = TextInput::make('custom_title');

    DynamicDashboardPlugin::get()->defaultOptionsTab([$sharedField]);

    $headingOptions = (new HeadingWidget)->defaultOptionsTab();
    $imageOptions = (new ImageWidget)->defaultOptionsTab();

    expect(extractTabFieldNames($headingOptions))->toBe(['custom_title', 'widget'])
        ->and(extractTabFieldNames($imageOptions))->toBe(['custom_title', 'widget'])
        ->and($headingOptions->getDefaultChildComponents()[0])->not->toBe($imageOptions->getDefaultChildComponents()[0])
        ->and($headingOptions->getDefaultChildComponents()[0])->not->toBe($sharedField)
        ->and($headingOptions->getDefaultChildComponents()[1]->getDefaultState())->toBe(HeadingWidget::class)
        ->and($imageOptions->getDefaultChildComponents()[1]->getDefaultState())->toBe(ImageWidget::class);
});

it('resets nested un-scoped Hidden widget field default without duplicating it', function (): void {
    DynamicDashboardPlugin::get()->defaultOptionsTab([
        Section::make('Settings')
            ->schema([
                TextInput::make('css_class'),
                Hidden::make('widget')->default('Wrong\\Class'),
            ]),
    ]);

    $optionsTab = (new HeadingWidget)->defaultOptionsTab();
    $hiddenFields = findHiddenWidgetFields($optionsTab->getDefaultChildComponents());

    expect($optionsTab->getDefaultChildComponents())->toHaveCount(1)
        ->and($hiddenFields)->toHaveCount(1)
        ->and($hiddenFields[0]->getDefaultState())->toBe(HeadingWidget::class);
});

it('appends root-level Hidden widget field when nested Hidden widget field is statePath-scoped', function (): void {
    DynamicDashboardPlugin::get()->defaultOptionsTab([
        Section::make('meta')
            ->statePath('meta')
            ->schema([
                Hidden::make('widget')->default('Scoped\\Class'),
            ]),
    ]);

    $optionsTab = (new HeadingWidget)->defaultOptionsTab();
    $components = $optionsTab->getDefaultChildComponents();

    expect($components)->toHaveCount(2)
        ->and($components[1])->toBeInstanceOf(Hidden::class)
        ->and($components[1]->getName())->toBe('widget')
        ->and($components[1]->getDefaultState())->toBe(HeadingWidget::class);

    $scopedHidden = $components[0]->getDefaultChildComponents()[0];

    expect($scopedHidden->getDefaultState())->toBe('Scoped\\Class');
});

it('replaces defaultOptionsTab with static Tab, clones per widget, preserves widget hidden field, and places extra tabs right after it', function (): void {
    $customTab = Tab::make('settings')
        ->label('Settings')
        ->icon('heroicon-o-cog-6-tooth')
        ->schema([
            TextInput::make('css_class'),
        ]);

    DynamicDashboardPlugin::get()
        ->defaultOptionsTab($customTab)
        ->extraWidgetTabs([
            Tab::make('visibility')->label('Visibility')->schema([Toggle::make('hide_on_mobile')]),
        ]);

    $originalAppPath = app()->path();
    $tempAppPath = sys_get_temp_dir() . '/zeus-dynamic-dashboard-test-' . getmypid() . '-' . uniqid();
    $appWidgetsDir = $tempAppPath . '/Zeus/Widgets';
    $widgetFile = $appWidgetsDir . '/LegacyCustomWidget.php';
    File::ensureDirectoryExists($appWidgetsDir);
    File::copy(__DIR__ . '/Fixtures/LegacyCustomWidget.stub', $widgetFile);
    app()->useAppPath($tempAppPath);

    try {
        if (! class_exists('App\\Zeus\\Widgets\\LegacyCustomWidget')) {
            require_once $widgetFile;
        }

        $available = collect(DynamicDashboard::available())
            ->keyBy(fn (Block $block): string => $block->getName());

        $headingTabs = extractWidgetTabs($available->get('paragraph'));
        $imageTabs = extractWidgetTabs($available->get('image'));
        $legacyTabs = extractWidgetTabs($available->get('legacy_custom'));

        expect($headingTabs[1])->not->toBe($imageTabs[1])
            ->and($headingTabs[1])->not->toBe($customTab)
            ->and($headingTabs[1]->getLabel())->toBe('Settings')
            ->and($headingTabs[1]->getIcon())->toBe('heroicon-o-cog-6-tooth')
            ->and($headingTabs[1]->getMeta(DynamicDashboard::DEFAULT_OPTIONS_TAB_META))->toBeTrue()
            ->and(array_map(fn (Tab $tab): mixed => $tab->getLabel(), $legacyTabs))->toBe([
                'Content',
                'Settings',
                'Visibility',
            ]);

        $headingHidden = findHiddenWidgetFields($headingTabs[1]->getDefaultChildComponents());
        $imageHidden = findHiddenWidgetFields($imageTabs[1]->getDefaultChildComponents());

        expect($headingHidden[0]->getDefaultState())->toBe(HeadingWidget::class)
            ->and($imageHidden[0]->getDefaultState())->toBe(ImageWidget::class);
    } finally {
        app()->useAppPath($originalAppPath);
        File::deleteDirectory($tempAppPath);
    }
});

it('supports closure-based defaultOptionsTab returning a modified Tab, replacement array, or null', function (): void {
    $plugin = DynamicDashboardPlugin::get();

    $plugin->defaultOptionsTab(function (Tab $tab, array $schema, Widget $widget): Tab {
        expect($widget)->toBeInstanceOf(HeadingWidget::class)
            ->and($schema)->toHaveCount(3);

        return $tab
            ->label('Custom Settings')
            ->schema([
                ...$schema,
                TextInput::make('css_class'),
            ]);
    });

    $modifiedTab = (new HeadingWidget)->defaultOptionsTab();

    expect($modifiedTab->getLabel())->toBe('Custom Settings')
        ->and(extractTabFieldNames($modifiedTab))->toBe(['title', 'sort', 'widget', 'css_class'])
        ->and($modifiedTab->getMeta(DynamicDashboard::DEFAULT_OPTIONS_TAB_META))->toBeTrue();

    $plugin->defaultOptionsTab(fn (Tab $tab, array $schema, Widget $widget): array => [
        TextInput::make('replacement_field'),
    ]);

    $arrayTab = (new HeadingWidget)->defaultOptionsTab();

    expect($arrayTab->getLabel())->toBe(__('zeus-dynamic-dashboard::dynamic-dashboard.options'))
        ->and(extractTabFieldNames($arrayTab))->toBe(['replacement_field', 'widget'])
        ->and(findHiddenWidgetFields($arrayTab->getDefaultChildComponents())[0]->getDefaultState())
        ->toBe(HeadingWidget::class);

    $plugin->defaultOptionsTab(fn (Tab $tab, array $schema, Widget $widget): ?Tab => null);

    $defaultTab = (new HeadingWidget)->defaultOptionsTab();

    expect($defaultTab->getLabel())->toBe(__('zeus-dynamic-dashboard::dynamic-dashboard.options'))
        ->and(extractTabFieldNames($defaultTab))->toBe(['title', 'sort', 'widget']);
});

it('reflects customizations when called directly and falls back cleanly when plugin is not registered on a panel', function (): void {
    DynamicDashboardPlugin::get()
        ->defaultOptionsTab([TextInput::make('only_custom')])
        ->extraWidgetTabs([Tab::make('extra')->label('Extra')->schema([])]);

    $headingTabs = extractWidgetTabs((new HeadingWidget)->form());
    $dummyOptions = (new DummyWidget)->defaultOptionsTab();

    expect($headingTabs)->toHaveCount(3)
        ->and(extractTabFieldNames($headingTabs[1]))->toBe(['only_custom', 'widget'])
        ->and($headingTabs[2]->getLabel())->toBe('Extra')
        ->and(extractTabFieldNames($dummyOptions))->toBe(['only_custom', 'widget']);

    $emptyPanel = Panel::make()->id('empty-panel');
    Filament::setCurrentPanel($emptyPanel);

    $fallbackTabs = extractWidgetTabs((new DummyWidget)->form());

    expect($fallbackTabs)->toHaveCount(1)
        ->and(extractTabFieldNames($fallbackTabs[0]))->toBe(['title', 'sort', 'widget']);
});

it('renders Layouts livewire component without error when widget data omits title', function (): void {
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

    $user = User::create([
        'name' => 'Admin',
        'email' => 'admin@example.com',
        'password' => 'password',
    ]);

    app()->register(SEOServiceProvider::class);

    Layout::create([
        'user_id' => $user->id,
        'layout_title' => 'Home',
        'layout_slug' => 'new-page',
        'widgets' => [
            'headerColumn' => [
                [
                    'type' => 'paragraph',
                    'data' => [
                        'widget' => HeadingWidget::class,
                        'content' => 'Hello without title',
                        'sort' => 1,
                    ],
                ],
            ],
        ],
        'is_active' => 1,
    ]);

    livewire(Layouts::class)
        ->assertOk()
        ->assertSee('Hello without title');
});

it('applies blockPickerColumns and blockPickerWidth from the plugin to LayoutResource builders', function (): void {
    DynamicDashboardPlugin::get()
        ->blockPickerColumns(['sm' => 2, 'lg' => 3])
        ->blockPickerWidth('4xl');

    expect(DynamicDashboardPlugin::get()->getBlockPickerColumns())->toBe(['sm' => 2, 'lg' => 3])
        ->and(DynamicDashboardPlugin::get()->getBlockPickerWidth())->toBe('4xl');

    $livewire = livewire(CreateLayout::class)->instance();
    $schema = LayoutResource::form($livewire->form);

    $grid = collect($schema->getComponents())->first(fn (mixed $component): bool => $component instanceof Grid);
    $builders = collect($grid?->getDefaultChildComponents() ?? [])
        ->filter(fn (mixed $component): bool => $component instanceof Builder)
        ->values();

    expect($builders)->not->toBeEmpty();

    foreach ($builders as $builder) {
        expect($builder->getBlockPickerColumns('sm'))->toBe(2)
            ->and($builder->getBlockPickerColumns('lg'))->toBe(3)
            ->and($builder->getBlockPickerWidth())->toBe('4xl');
    }
});

it('defines ContactWidget form and disables it when Wind plugin is not installed', function (): void {
    $widget = new ContactWidget;

    expect($widget->enabled())->toBeFalse();

    $block = $widget->form();

    expect($block)->toBeInstanceOf(Block::class)
        ->and($block->getName())->toBe('contact');

    $tabs = extractWidgetTabs($block);

    expect($tabs)->toHaveCount(2)
        ->and(extractTabFieldNames($tabs[0]))->toBe(['department_slug'])
        ->and(extractTabFieldNames($tabs[1]))->toBe(['title', 'sort', 'widget']);

    expect(view()->exists('zeus::themes.zeus.dynamic-dashboard.widgets.ContactWidget'))->toBeTrue();
});

it('renders widgets in saved builder order rather than sorting by legacy sort field', function (): void {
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

    $user = User::create([
        'name' => 'Admin',
        'email' => 'admin@example.com',
        'password' => 'password',
    ]);

    app()->register(SEOServiceProvider::class);

    Layout::create([
        'user_id' => $user->id,
        'layout_title' => 'Ordered',
        'layout_slug' => 'new-page',
        'widgets' => [
            'headerColumn' => [
                [
                    'type' => 'paragraph',
                    'data' => [
                        'widget' => HeadingWidget::class,
                        'title' => null,
                        'content' => 'FIRST_WIDGET',
                        'sort' => 99,
                    ],
                ],
                [
                    'type' => 'paragraph',
                    'data' => [
                        'widget' => HeadingWidget::class,
                        'title' => null,
                        'content' => 'SECOND_WIDGET',
                        'sort' => 1,
                    ],
                ],
            ],
        ],
        'is_active' => 1,
    ]);

    livewire(Layouts::class)
        ->assertOk()
        ->assertSeeInOrder(['FIRST_WIDGET', 'SECOND_WIDGET']);
});
