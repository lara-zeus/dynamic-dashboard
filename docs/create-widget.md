---
title: Create Widget
weight: 5
---

## Create Custom Widget

Add any custom widget you want.

Create the widget using the following command, passing the name of the widget:

```bash
php artisan make:zeus-widget Forms
```

this will create two files:
`FormsWidget.php`
to define all fields you want to store it with the widget

`FormsWidget.blade.php`
the view to be rendered on the frontend

## Customization
check out the contract `LaraZeus\DynamicDashboard\Widgets\Widget.php` and see all the available methods.

> Existing custom widgets continue to work unchanged with panel-level `extraWidgetTabs()` and `defaultOptionsTab()` customization. Newly scaffolded widgets include `...$this->extraWidgetTabs()` right after `$this->defaultOptionsTab()`.

## Avoiding Duplicate Queries

Dynamic Dashboard renders every registered widget `Block` across multiple layout columns (and users can add the same widget more than once on a page). To avoid running the same database query repeatedly during a single request:

1. **Use lazy closures for `Select::options()`**: Pass a `Closure` instead of executing a query directly inside `form()`, so options are only fetched when needed.
2. **Memoize with Laravel's `once()` inside a `static` helper**: Laravel's `once()` keys its cache by the calling object (`$this`) when invoked from an instance method. Calling `once()` inside a `static` method ensures every instance of your widget across every column shares the same cached result (and stays Octane-safe):

```php
Select::make('category_id')
    ->options(static fn (): array => static::categoryOptions());

protected static function categoryOptions(): array
{
    return once(static fn (): array => Category::query()
        ->pluck('name', 'id')
        ->all());
}
```

3. **Batch shared models in one `once()` call**: If several widgets read different types from the same table (such as `Tag` records for `category`, `faq`, and `library`), load them together once and filter the collection in memory—for example, `DynamicDashboard::skyTags('category')`.
4. **Memoize repeated `viewData()` lookups**: When the same widget appears multiple times with the same key (such as a category ID or menu handle), wrap the lookup in a `static` `once()` helper so repeated calls hit memory:

```php
protected static function resolveCategory(int | string $categoryId): ?Category
{
    return once(static fn (): ?Category => Category::find($categoryId));
}
```

> In Pest or PHPUnit tests that modify database records between tests in the same process, call `Illuminate\Support\Once::flush()` in `setUp()` / `beforeEach()` so memoized values do not leak across tests.
