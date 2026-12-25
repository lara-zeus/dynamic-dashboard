---
title: Installation
weight: 1
---

## Composer

You can install the package via composer:

```bash
composer require lara-zeus/dynamic-dashboard
```

## Publish

For your convenience, we created one command to publish them all:

```bash
php artisan dynamic-dashboard:publish
```

The command will publish the following: config, views, translations, and zeus assets.

You can pass the `--force` option to force publishing all the files, which helps when updating the package.

## Migrations

To publish the migration files:

```bash
php artisan vendor:publish --tag=zeus-dynamic-dashboard-migrations
```

## Assets

To publish the assets files for the frontend:

```bash
php artisan vendor:publish --tag=zeus-assets
```

## Run Migration

Finally, run the migration:

```bash
php artisan migrate
```
