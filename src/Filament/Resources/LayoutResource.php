<?php

namespace LaraZeus\DynamicDashboard\Filament\Resources;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use LaraZeus\DynamicDashboard\DynamicDashboardPlugin;
use LaraZeus\DynamicDashboard\Facades\DynamicDashboard;
use LaraZeus\DynamicDashboard\Filament\Resources\LayoutResource\Pages\CreateLayout;
use LaraZeus\DynamicDashboard\Filament\Resources\LayoutResource\Pages\EditLayout;
use LaraZeus\DynamicDashboard\Filament\Resources\LayoutResource\Pages\ListLayout;

class LayoutResource extends Resource
{
    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-cloud';

    public static function getNavigationSort(): ?int
    {
        return DynamicDashboardPlugin::get()->getNavigationSort(static::class, 20);
    }

    public static function shouldRegisterNavigation(): bool
    {
        return DynamicDashboardPlugin::get()->isResourceVisible(static::class);
    }

    public static function getModel(): string
    {
        return DynamicDashboardPlugin::get()->getModel('Layout');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components(function () {
                $form = $widgetsForm = [];

                $form[] = Fieldset::make('mainComponents')
                    ->columnSpanFull()
                    ->label(__('zeus-dynamic-dashboard::dynamic-dashboard.title_and_slug'))
                    ->schema([
                        TextInput::make('layout_title')
                            ->label(__('zeus-dynamic-dashboard::dynamic-dashboard.dashboard_title'))
                            ->live(onBlur: true)
                            ->required()
                            ->afterStateUpdated(function (Set $set, $state, string $context) {
                                if ($context === 'edit') {
                                    return;
                                }

                                $set('layout_slug', Str::slug($state));
                            }),
                        TextInput::make('layout_slug')
                            ->required()
                            ->label(__('zeus-dynamic-dashboard::dynamic-dashboard.slug')),
                    ]);

                $columns = DynamicDashboardPlugin::get()->getEnum('Columns')::cases();
                $blockPickerColumns = DynamicDashboardPlugin::get()->getBlockPickerColumns();
                $blockPickerWidth = DynamicDashboardPlugin::get()->getBlockPickerWidth();
                $blocks = DynamicDashboard::available();

                foreach ($columns as $column) {
                    $columnBlocks = array_map(
                        fn (Block $block): Block => $block->getClone(),
                        $blocks,
                    );

                    $builder = Builder::make('widgets.' . $column->value)
                        ->columnSpan($column->span())
                        ->hiddenLabel()
                        ->collapsed()
                        ->collapsible()
                        ->cloneable()
                        ->addActionLabel(__('zeus-dynamic-dashboard::dynamic-dashboard.add_dashboard'))
                        ->blocks($columnBlocks);

                    if ($blockPickerColumns !== null) {
                        $builder->blockPickerColumns($blockPickerColumns);
                    }

                    if ($blockPickerWidth !== null) {
                        $builder->blockPickerWidth($blockPickerWidth);
                    }

                    $widgetsForm[] = $builder;
                }

                $form[] = Grid::make()
                    ->columnSpanFull()
                    ->columns(12)
                    ->schema($widgetsForm);

                return $form;
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('layout_title')
                    ->sortable()
                    ->searchable()
                    ->toggleable()
                    ->label(__('zeus-dynamic-dashboard::dynamic-dashboard.title')),
                TextColumn::make('layout_slug')
                    ->sortable()
                    ->searchable()
                    ->toggleable()
                    ->label(__('zeus-dynamic-dashboard::dynamic-dashboard.slug')),

                ToggleColumn::make('is_active')
                    ->toggleable()
                    ->label(__('zeus-dynamic-dashboard::dynamic-dashboard.is_active')),

                TextColumn::make('user.name')
                    ->sortable()
                    ->searchable()
                    ->toggleable()
                    ->label(__('zeus-dynamic-dashboard::dynamic-dashboard.user')),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                ActionGroup::make([
                    EditAction::make('edit')
                        ->label(__('zeus-dynamic-dashboard::dynamic-dashboard.edit')),

                    Action::make('show')
                        ->color('warning')
                        ->label(__('zeus-dynamic-dashboard::dynamic-dashboard.view_dashboard'))
                        ->icon('heroicon-o-arrow-top-right-on-square')
                        ->tooltip(__('zeus-dynamic-dashboard::dynamic-dashboard.view_dashboard'))
                        ->url(fn ($record): string => route(DynamicDashboardPlugin::get()->getRouteNamePrefix() . 'landing-page', $record->layout_slug))
                        ->openUrlInNewTab(),
                    DeleteAction::make('delete')->label(__('zeus-dynamic-dashboard::dynamic-dashboard.delete')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLayout::route('/'),
            'edit' => EditLayout::route('/{record}/edit'),
            'create' => CreateLayout::route('/create'),
        ];
    }

    public static function getLabel(): string
    {
        return __('zeus-dynamic-dashboard::dynamic-dashboard.dashboard');
    }

    public static function getPluralLabel(): string
    {
        return __('zeus-dynamic-dashboard::dynamic-dashboard.dashboards');
    }

    public static function getNavigationLabel(): string
    {
        return __('zeus-dynamic-dashboard::dynamic-dashboard.dashboards');
    }

    public static function getNavigationGroup(): ?string
    {
        return DynamicDashboardPlugin::get()->getNavigationGroupLabel();
    }
}
