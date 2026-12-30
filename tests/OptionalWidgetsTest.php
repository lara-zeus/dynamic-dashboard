<?php

use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Panel;
use Filament\Schemas\Components\Tabs;
use LaraZeus\DynamicDashboard\DynamicDashboardPlugin;
use LaraZeus\DynamicDashboard\Tests\Fixtures\OptionalPlugins\FakeSkyModel;
use LaraZeus\DynamicDashboard\Tests\Fixtures\OptionalPlugins\FakeSkyPostWithMediaModel;
use LaraZeus\DynamicDashboard\Widgets\Classes\ContactWidget;
use LaraZeus\DynamicDashboard\Widgets\Classes\FaqWidget;
use LaraZeus\DynamicDashboard\Widgets\Classes\FormsWidget;
use LaraZeus\DynamicDashboard\Widgets\Classes\LibraryWidget;
use LaraZeus\DynamicDashboard\Widgets\Classes\MenuWidget;
use LaraZeus\DynamicDashboard\Widgets\Classes\PostsWidget;
use LaraZeus\Sky\SkyPlugin;
use LaraZeus\Wind\WindPlugin;
use LaraZeus\WindPro\WindProPlugin;

beforeEach(function (): void {
    $this->originalPanel = Filament::getCurrentOrDefaultPanel();
});

afterEach(function (): void {
    Filament::setCurrentPanel($this->originalPanel);
});

it('supports ContactWidget with Wind plugin', function (): void {
    require_once __DIR__ . '/Fixtures/OptionalPlugins/WindServiceProvider.php';
    require_once __DIR__ . '/Fixtures/OptionalPlugins/WindPlugin.php';

    $windPlugin = new WindPlugin;
    $panel = Panel::make()
        ->id('wind-test-panel')
        ->plugins([
            DynamicDashboardPlugin::make(),
            $windPlugin,
        ]);

    Filament::setCurrentPanel($panel);

    $widget = new ContactWidget;

    expect($widget->enabled())->toBeTrue();

    $tabs = collect($widget->form()->getDefaultChildComponents())
        ->first(fn (mixed $component): bool => $component instanceof Tabs)
        ->getDefaultChildComponents();

    /** @var Select $select */
    $select = $tabs[0]->getDefaultChildComponents()[0];

    expect($select)->toBeInstanceOf(Select::class)
        ->and($select->getOptions())->toBe(['sales' => 'Sales', 'support' => 'Support'])
        ->and($select->isVisible())->toBeTrue();

    $windPlugin->departmentsEnabled = false;

    expect($select->isVisible())->toBeFalse();
});

it('supports ContactWidget with Wind Pro plugin', function (): void {
    require_once __DIR__ . '/Fixtures/OptionalPlugins/WindProServiceProvider.php';
    require_once __DIR__ . '/Fixtures/OptionalPlugins/WindProPlugin.php';

    $windProPlugin = new WindProPlugin;
    $panel = Panel::make()
        ->id('wind-pro-test-panel')
        ->plugins([
            DynamicDashboardPlugin::make(),
            $windProPlugin,
        ]);

    Filament::setCurrentPanel($panel);

    $widget = new ContactWidget;

    expect($widget->enabled())->toBeTrue();

    $tabs = collect($widget->form()->getDefaultChildComponents())
        ->first(fn (mixed $component): bool => $component instanceof Tabs)
        ->getDefaultChildComponents();

    /** @var Select $select */
    $select = $tabs[0]->getDefaultChildComponents()[0];

    expect($select)->toBeInstanceOf(Select::class)
        ->and($select->getOptions())->toBe(['sales' => 'Sales', 'support' => 'Support'])
        ->and($select->isVisible())->toBeTrue();

    $windProPlugin->departmentsEnabled = false;

    expect($select->isVisible())->toBeFalse();
});

it('supports Sky widgets (Menu, Posts, Faq, Library) when Sky plugin is active', function (): void {
    require_once __DIR__ . '/Fixtures/OptionalPlugins/SkyServiceProvider.php';
    require_once __DIR__ . '/Fixtures/OptionalPlugins/SkyPlugin.php';

    config()->set('zeus-sky.models', [
        'Navigation' => FakeSkyModel::class,
        'Post' => FakeSkyModel::class,
        'Tag' => FakeSkyModel::class,
        'Faq' => FakeSkyModel::class,
        'Library' => FakeSkyModel::class,
    ]);

    $panel = Panel::make()
        ->id('sky-test-panel')
        ->plugins([
            DynamicDashboardPlugin::make(),
            new SkyPlugin,
        ]);

    Filament::setCurrentPanel($panel);

    $menuWidget = new MenuWidget;
    expect($menuWidget->enabled())->toBeTrue()
        ->and($menuWidget->form()->getName())->toBe('Menu')
        ->and($menuWidget->viewData(['menu_slug' => 'main-menu'])['menu'])->toBe(['handle' => 'main-menu'])
        ->and($menuWidget->viewData(['menu_slug' => null])['menu'])->toBeNull();

    $postsWidget = new PostsWidget;
    expect($postsWidget->enabled())->toBeTrue()
        ->and($postsWidget->form()->getName())->toBe('posts')
        ->and($postsWidget->viewData([
            'category' => 1,
            'limit' => 5,
            'orderBy' => 'id',
            'orderDir' => 'desc',
        ])['posts'])->toHaveCount(1)
        ->and($postsWidget->viewData([
            'category' => null,
            'limit' => null,
            'orderBy' => null,
            'orderDir' => 'desc',
        ])['posts'])->toHaveCount(1);

    $faqWidget = new FaqWidget;
    expect($faqWidget->enabled())->toBeTrue()
        ->and($faqWidget->form()->getName())->toBe('Faq')
        ->and($faqWidget->viewData(['faq_cat' => 'general'])['faqs'])->toHaveCount(1)
        ->and($faqWidget->viewData(['faq_cat' => null])['faqs'])->toBeNull();

    $libraryWidget = new LibraryWidget;
    expect($libraryWidget->enabled())->toBeTrue()
        ->and($libraryWidget->form()->getName())->toBe('Library')
        ->and($libraryWidget->viewData(['library_slug' => 'general'])['library'])->toHaveCount(1)
        ->and($libraryWidget->viewData(['library_slug' => null])['library'])->toBeNull();
});

it('supports FormsWidget when Bolt service provider is present', function (): void {
    require_once __DIR__ . '/Fixtures/OptionalPlugins/BoltServiceProvider.php';
    require_once __DIR__ . '/Fixtures/OptionalPlugins/BoltPlugin.php';

    $formsWidget = new FormsWidget;

    expect($formsWidget->enabled())->toBeTrue()
        ->and($formsWidget->form()->getName())->toBe('Forms');
});

it('eager-loads media in PostsWidget when the Post model defines a media relationship', function (): void {
    FakeSkyPostWithMediaModel::$eagerLoaded = [];

    config()->set('zeus-sky.models', [
        'Post' => FakeSkyPostWithMediaModel::class,
        'Tag' => FakeSkyPostWithMediaModel::class,
    ]);

    $postsWidget = new PostsWidget;

    $postsWidget->viewData([
        'category' => null,
        'limit' => 5,
        'orderBy' => 'id',
        'orderDir' => 'desc',
    ]);

    expect(FakeSkyPostWithMediaModel::$eagerLoaded)->toBe(['media']);

    FakeSkyPostWithMediaModel::$eagerLoaded = [];

    $postsWidget->viewData([
        'category' => 1,
        'limit' => 5,
        'orderBy' => 'id',
        'orderDir' => 'desc',
    ]);

    expect(FakeSkyPostWithMediaModel::$eagerLoaded)->toBe(['media']);
});

it('does not break PostsWidget when the Post model has no media relationship', function (): void {
    config()->set('zeus-sky.models', [
        'Post' => FakeSkyModel::class,
        'Tag' => FakeSkyModel::class,
    ]);

    $postsWidget = new PostsWidget;

    $result = $postsWidget->viewData([
        'category' => null,
        'limit' => 5,
        'orderBy' => 'id',
        'orderDir' => 'desc',
    ]);

    expect($result['posts'])->toHaveCount(1);
});
