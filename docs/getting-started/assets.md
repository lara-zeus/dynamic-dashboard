---
title: Assets
weight: 3
---

## Compiling assets

We use [Tailwind CSS](https://tailwindcss.com/) and custom themes by Filament. Make sure you are familiar with [Tailwind CSS configuration](https://tailwindcss.com/docs/configuration) and how to build a custom [Filament theme](https://filamentphp.com/docs/5.x/styling/overview).

### Custom Classes

You need to add these files to your Tailwind source paths:

* Frontend:

```js
content: [
    //...
    './vendor/lara-zeus/dynamic-dashboard/resources/views/themes/**/*.blade.php',
    './vendor/lara-zeus/dynamic-dashboard/src/Enums/Columns.php',
]
```

* Filament:

```js
content: [
    //...
    './vendor/lara-zeus/dynamic-dashboard/resources/views/filament/**/*.blade.php',
    './vendor/lara-zeus/dynamic-dashboard/src/Enums/Columns.php',
]
```

### Customizing the Frontend Views

First, publish the config file:

```bash
php artisan vendor:publish --tag=zeus-config
```

Then change the default layout in the file `zeus.php`:

```php
'layout' => 'components.layouts.app',
// assuming your layout is in `resources/views/components/layouts/app`
```

This will give you full control over the asset files, header, and footer.

If needed, you can publish the Blade views for all Zeus packages:

```bash
php artisan vendor:publish --tag=zeus-views
```
