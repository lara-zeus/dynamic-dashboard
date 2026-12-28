<?php

namespace LaraZeus\DynamicDashboard\Widgets\Classes;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Model;
use LaraZeus\DynamicDashboard\Concerns\InteractWithWidgets;
use LaraZeus\DynamicDashboard\Contracts\Widget;
use LaraZeus\DynamicDashboard\DynamicDashboardPlugin;

class ImageWidget implements Widget
{
    use InteractWithWidgets;

    public function form(): Block
    {
        return Block::make('image')
            ->label(__('zeus-dynamic-dashboard::dynamic-dashboard.image'))
            ->schema([
                Tabs::make('image_tabs')
                    ->schema([
                        Tab::make('image')
                            ->label(__('zeus-dynamic-dashboard::dynamic-dashboard.image'))
                            ->schema([
                                FileUpload::make('url')
                                    ->label(__('zeus-dynamic-dashboard::dynamic-dashboard.image'))
                                    ->disk(DynamicDashboardPlugin::get()->getUploadDisk())
                                    ->directory(DynamicDashboardPlugin::get()->getUploadDirectory())
                                    ->image()
                                    ->imageEditor()
                                    ->required()
                                    ->preventFilePathTampering(
                                        allowFilePathUsing: function (string $file, ?Model $record): bool {
                                            if (! $record instanceof Model) {
                                                return false;
                                            }

                                            return in_array(
                                                $file,
                                                $this->collectOriginalImagePaths($record->getOriginal('widgets')),
                                                strict: true,
                                            );
                                        },
                                    ),

                                TextInput::make('alt')
                                    ->label(__('zeus-dynamic-dashboard::dynamic-dashboard.image_alt_text'))
                                    ->required(),
                            ]),

                        $this->defaultOptionsTab(),
                        ...$this->extraWidgetTabs(),
                    ]),
            ]);
    }

    /**
     * @return array<int, string>
     */
    protected function collectOriginalImagePaths(mixed $widgets): array
    {
        if (is_string($widgets)) {
            $widgets = json_decode($widgets, true, 512, JSON_THROW_ON_ERROR);
        }

        if (! is_array($widgets)) {
            return [];
        }

        $paths = [];

        $url = $widgets['data']['url'] ?? null;

        if (($widgets['type'] ?? null) === 'image' && is_string($url) && filled($url)) {
            $paths[] = $url;
        }

        foreach ($widgets as $value) {
            if (is_array($value)) {
                $paths = [...$paths, ...$this->collectOriginalImagePaths($value)];
            }
        }

        return array_values(array_unique($paths));
    }
}
