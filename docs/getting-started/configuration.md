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
    ->hideResources([])
    ->setDefaultLayout('new-page')
    ->blockPickerColumns(null)
    ->blockPickerWidth(null)
    ->defaultOptionsTab(null)
    ->extraWidgetTabs([])
    ->defaultOptionsTab(null)
    ->extraWidgetTabs([])
```
