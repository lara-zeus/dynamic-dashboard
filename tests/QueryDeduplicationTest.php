<?php

use Filament\Facades\Filament;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;
use LaraZeus\DynamicDashboard\Facades\DynamicDashboard;
use LaraZeus\DynamicDashboard\Filament\Resources\LayoutResource;
use LaraZeus\DynamicDashboard\Tests\Fixtures\OptionalPlugins\CountingSkyModel;
use LaraZeus\DynamicDashboard\Widgets\Classes\FaqWidget;
use LaraZeus\DynamicDashboard\Widgets\Classes\LibraryWidget;
use LaraZeus\DynamicDashboard\Widgets\Classes\MenuWidget;
use LaraZeus\DynamicDashboard\Widgets\Classes\PostsWidget;

beforeEach(function (): void {
    $this->originalPanel = Filament::getCurrentOrDefaultPanel();
    CountingSkyModel::reset();

    config()->set('zeus-sky.models', [
        'Navigation' => CountingSkyModel::class,
        'Post' => CountingSkyModel::class,
        'Tag' => CountingSkyModel::class,
        'Faq' => CountingSkyModel::class,
        'Library' => CountingSkyModel::class,
    ]);
});

afterEach(function (): void {
    Filament::setCurrentPanel($this->originalPanel);
});

it('loads Sky tags once across PostsWidget, FaqWidget, and LibraryWidget and filters in memory', function (): void {
    $postsBlock = (new PostsWidget)->form();
    $faqBlock = (new FaqWidget)->form();
    $libraryBlock = (new LibraryWidget)->form();

    // Options are lazy: building the form blocks must not query tags.
    expect(CountingSkyModel::$tagQueryCount)->toBe(0);

    $findSelect = function ($block, string $name): Select {
        $tabs = collect($block->getDefaultChildComponents())
            ->first(fn (mixed $component): bool => $component instanceof Tabs)
            ->getDefaultChildComponents();

        return collect($tabs[0]->getDefaultChildComponents())
            ->first(fn (mixed $component): bool => $component instanceof Select && $component->getName() === $name);
    };

    $postsSelect = $findSelect($postsBlock, 'category');
    $faqSelect = $findSelect($faqBlock, 'faq_cat');
    $librarySelect = $findSelect($libraryBlock, 'library_slug');

    expect($postsSelect->getOptions())->toBe([1 => 'News'])
        ->and($faqSelect->getOptions())->toBe(['general-faq' => 'General FAQ'])
        ->and($librarySelect->getOptions())->toBe(['docs' => 'Docs'])
        ->and(CountingSkyModel::$tagQueryCount)->toBe(1);
});

it('deduplicates repeated PostsWidget category lookups across widget instances', function (): void {
    $first = new PostsWidget;
    $second = new PostsWidget;

    $first->viewData(['category' => 1, 'limit' => 5, 'orderBy' => 'id', 'orderDir' => 'desc']);
    $second->viewData(['category' => 1, 'limit' => 5, 'orderBy' => 'id', 'orderDir' => 'desc']);
    $second->viewData(['category' => 2, 'limit' => 5, 'orderBy' => 'id', 'orderDir' => 'desc']);

    expect(CountingSkyModel::$categoryFindCount)->toBe(2);
});

it('deduplicates repeated MenuWidget menu lookups across widget instances', function (): void {
    $first = new MenuWidget;
    $second = new MenuWidget;

    $firstMenu = $first->viewData(['menu_slug' => 'main-menu'])['menu'];
    $secondMenu = $second->viewData(['menu_slug' => 'main-menu'])['menu'];
    $footerMenu = $second->viewData(['menu_slug' => 'footer-menu'])['menu'];

    expect($firstMenu)->toBe(['handle' => 'main-menu'])
        ->and($secondMenu)->toBe(['handle' => 'main-menu'])
        ->and($footerMenu)->toBe(['handle' => 'footer-menu'])
        ->and(CountingSkyModel::$fromHandleCount)->toBe(2);
});

it('returns empty collection from DynamicDashboard::skyTags when Tag model is not configured', function (): void {
    config()->set('zeus-sky.models.Tag', null);

    expect(DynamicDashboard::skyTags())->toBeEmpty()
        ->and(DynamicDashboard::skyTags('category'))->toBeEmpty();
});

it('clones widget blocks per column in LayoutResource form schema', function (): void {
    $schema = LayoutResource::form(Schema::make());

    /** @var Grid $grid */
    $grid = collect($schema->getComponents())
        ->first(fn (mixed $component): bool => $component instanceof Grid);

    $builders = array_values(array_filter(
        $grid->getDefaultChildComponents(),
        fn (mixed $component): bool => $component instanceof Builder,
    ));

    expect(count($builders))->toBeGreaterThanOrEqual(2);

    $firstColumnBlocks = $builders[0]->getDefaultChildComponents();
    $secondColumnBlocks = $builders[1]->getDefaultChildComponents();

    expect($firstColumnBlocks)->not->toBeEmpty()
        ->and($firstColumnBlocks[0])->not->toBe($secondColumnBlocks[0]);
});
