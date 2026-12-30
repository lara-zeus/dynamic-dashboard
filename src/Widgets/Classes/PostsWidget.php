<?php

namespace LaraZeus\DynamicDashboard\Widgets\Classes;

use Filament\Facades\Filament;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use LaraZeus\DynamicDashboard\Concerns\InteractWithWidgets;
use LaraZeus\DynamicDashboard\Contracts\Widget;
use LaraZeus\DynamicDashboard\Facades\DynamicDashboard;
use LaraZeus\Sky\SkyServiceProvider;

class PostsWidget implements Widget
{
    use InteractWithWidgets;

    public function enabled(): bool
    {
        return class_exists(SkyServiceProvider::class) && Filament::hasPlugin('zeus-sky');
    }

    public function form(): Block
    {
        return Block::make('posts')
            ->label(__('zeus-dynamic-dashboard::dynamic-dashboard.posts'))
            ->schema([
                Tabs::make('posts_tabs')
                    ->schema([
                        Tab::make('posts')
                            ->label(__('zeus-dynamic-dashboard::dynamic-dashboard.posts'))
                            ->schema([
                                TextInput::make('limit')
                                    ->numeric()
                                    ->default(5),
                                Select::make('orderBy')
                                    ->options([
                                        'id' => __('zeus-dynamic-dashboard::dynamic-dashboard.id'),
                                        'created_at' => __('zeus-dynamic-dashboard::dynamic-dashboard.created_at'),
                                        'published_at' => __('zeus-dynamic-dashboard::dynamic-dashboard.published_at'),
                                    ])
                                    ->default('id'),
                                Select::make('orderDir')
                                    ->label(__('zeus-dynamic-dashboard::dynamic-dashboard.order_direction'))
                                    ->options([
                                        'asc' => __('zeus-dynamic-dashboard::dynamic-dashboard.asc'),
                                        'desc' => __('zeus-dynamic-dashboard::dynamic-dashboard.desc'),
                                    ])
                                    ->default('desc'),

                                Select::make('category')
                                    ->options(static fn (): array => DynamicDashboard::skyTags('category')
                                        ->pluck('name', 'id')
                                        ->all()),

                                Toggle::make('show_thumbnail')->label(__('zeus-dynamic-dashboard::dynamic-dashboard.show_thumbnail')),
                                Toggle::make('show_description')->label(__('zeus-dynamic-dashboard::dynamic-dashboard.show_description')),
                            ]),
                        $this->defaultOptionsTab(),
                        ...$this->extraWidgetTabs(),
                    ]),
            ]);
    }

    public function viewData(array $data): array
    {
        $postModel = config('zeus-sky.models.Post');
        $posts = $postModel::query();

        if ($data['category'] !== null) {
            $category = static::resolveCategory($data['category']);
            if ($category !== null) {
                $posts = $category->postsPublished();
            }
        }

        if (is_string($postModel) && method_exists($postModel, 'media')) {
            $posts = $posts->with('media');
        }

        $posts->when($data['limit'], function ($q) use ($data) {
            return $q->take($data['limit']);
        });
        $posts->when($data['orderBy'], function ($q) use ($data) {
            return $q->orderBy($data['orderBy'], $data['orderDir']);
        });

        return [
            'posts' => $posts->get(),
        ];
    }

    protected static function resolveCategory(mixed $categoryId): mixed
    {
        $tagModel = config('zeus-sky.models.Tag');

        return once(static fn (): mixed => $tagModel::where('type', 'category')->find($categoryId));
    }
}
