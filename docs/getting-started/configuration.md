---
title: Configuration
weight: 2
---

## Configuration

To configure the Dynamic Dashboard plugin, you can pass the configuration to the plugin in your `AdminPanelProvider`.

These are all the available options and their default values:

```php
DynamicDashboardPlugin::make()
    ->models([
        'Layout' => \LaraZeus\DynamicDashboard\Models\Layout::class,
    ])
    ->enums([
        'Columns' => \LaraZeus\DynamicDashboard\Enums\Columns::class,
    ])
    ->uploadDisk('public')
    ->uploadDirectory('layouts')
    ->navigationGroupLabel('Dynamic Dashboard')
    ->navigationSort(null)
    ->hideResources([])
    ->setDefaultLayout('new-page')
    ->blockPickerColumns(null)
    ->blockPickerWidth(null)
    ->defaultOptionsTab(null)
    ->extraWidgetTabs([])
    ->defaultOptionsTab(null)
    ->extraWidgetTabs([])
```

### Navigation Sort

Customize the navigation sort order of `LayoutResource` (default: `20`) using `navigationSort()`, which accepts an `int`, an array mapping resource class names to sort orders (or closures), or a `Closure`:

```php
use LaraZeus\DynamicDashboard\Filament\Resources\LayoutResource;

// Single integer for all resources
DynamicDashboardPlugin::make()
    ->navigationSort(10);

// Per-resource map
DynamicDashboardPlugin::make()
    ->navigationSort([
        LayoutResource::class => 10,
    ]);

// Closure receiving the resource class
DynamicDashboardPlugin::make()
    ->navigationSort(fn (?string $resource): ?int => $resource === LayoutResource::class ? 10 : null);
```
