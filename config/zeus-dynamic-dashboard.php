<?php

use LaraZeus\DynamicDashboard\Enums\Columns;
use LaraZeus\DynamicDashboard\Filament\Resources\LayoutResource;
use LaraZeus\DynamicDashboard\Models\Layout;

return [
    'domain' => null,

    /**
     * Set the default path prefix for the dynamic dashboard routes.
     */
    'prefix' => 'dynamic-dashboard',

    /**
     * The middleware to apply to all dynamic dashboard routes.
     * For example, add 'auth' to restrict access to authenticated users.
     */
    'middleware' => ['web'],

    /**
     * You can override any model with your own.
     * You can also configure the model per panel in your panel provider using:
     * ->models([ ... ])
     */
    'models' => [
        'Layout' => Layout::class,
    ],

    'resources' => [
        'Layout' => LayoutResource::class,
    ],

    'enums' => [
        'Columns' => Columns::class,
    ],

    'defaultLayout' => 'new-page',
];
