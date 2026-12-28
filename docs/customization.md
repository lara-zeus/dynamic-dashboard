---
title: Customization
weight: 4
---

to customize the layout, you can change the default layout in the `zeus.php` config file

```php
'layout' => 'zeus::components.app',
```

## Publishing the default layout

or if you don't have a layout yet, you can publish the default one:

```bash
php artisan vendor:publish --tag=zeus-views
```

## Publishing Translations

to customize the translations:

```bash
php artisan vendor:publish --tag=zeus-dynamic-dashboard-translations
```

## Widget Tabs Customization

You can append extra tabs to every widget or replace/customize the default Options tab from your `AdminPanelProvider` using `DynamicDashboardPlugin`.

### Appending Extra Tabs

Use `extraWidgetTabs()` to insert custom tabs immediately after each widget's default Options tab. Extra tabs are automatically applied to built-in widgets, Filament widgets, and custom widgets under `app/Zeus/Widgets/*`.

Pass a static array of `Tab` components (cloned automatically per widget for Octane safety):

```php
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs\Tab;
use LaraZeus\DynamicDashboard\DynamicDashboardPlugin;

DynamicDashboardPlugin::make()
    ->extraWidgetTabs([
        Tab::make('visibility')
            ->label('Visibility')
            ->schema([
                Toggle::make('hide_on_mobile'),
            ]),
    ]);
```

Or pass a closure receiving `Widget $widget` to conditionally add tabs per widget:

```php
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs\Tab;
use LaraZeus\DynamicDashboard\Contracts\Widget;
use LaraZeus\DynamicDashboard\DynamicDashboardPlugin;
use LaraZeus\DynamicDashboard\Widgets\Classes\HeadingWidget;

DynamicDashboardPlugin::make()
    ->extraWidgetTabs(fn (Widget $widget): array => $widget instanceof HeadingWidget
        ? [
            Tab::make('seo')
                ->label('SEO')
                ->schema([
                    TextInput::make('anchor_id'),
                ]),
        ]
        : []
    );
```

### Customizing the Default Options Tab

Use `defaultOptionsTab()` to customize or replace the default Options tab. It accepts:

- A static `array` of schema components (replaces the default tab's fields)
- A static `Tab` instance (replaces the tab's label, icon, and schema; cloned per widget)
- A closure receiving `Tab $tab, array $schema, Widget $widget` that returns a `Tab`, an `array` of components, or `null` to keep the default tab

```php
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs\Tab;
use LaraZeus\DynamicDashboard\Contracts\Widget;
use LaraZeus\DynamicDashboard\DynamicDashboardPlugin;

DynamicDashboardPlugin::make()
    ->defaultOptionsTab(function (Tab $tab, array $schema, Widget $widget): Tab {
        return $tab
            ->label('Settings')
            ->schema([
                ...$schema,
                TextInput::make('css_class'),
            ]);
    });
```

> **Note:** Dynamic Dashboard automatically preserves a root-level `Hidden::make('widget')` field defaulted to each widget's class (resetting its default if you include one at the root or inside an un-scoped layout component, or appending one if omitted or nested inside a `statePath`-scoped container). The default views guard `title`, so both `title` and `sort` are optional when using a custom Options tab.

