<?php

declare(strict_types=1);

use Rslanzi\PortosSdk\Context\AuthUserContextResolver;
use Rslanzi\PortosSdk\Context\NullTenantContextResolver;

return [
    'enabled' => env('SUPPORT_ENABLED', true),
    'api_url' => env('SUPPORT_API_URL'),
    'api_token' => env('SUPPORT_API_TOKEN'),

    'user_resolver' => AuthUserContextResolver::class,
    'tenant_resolver' => NullTenantContextResolver::class,
    // True for multi-tenant applications: without a resolved tenant every operation is denied.
    'tenancy_required' => false,

    'app_version' => env('SUPPORT_APP_VERSION'),
    'timeout' => 8,
    'connect_timeout' => 3,
    'retries' => 2,
    'retry_delay_ms' => 200,

    // Applied to the download route. Add your tenancy middleware here.
    'route_middleware' => ['web', 'auth'],

    'widget' => [
        // bottom-right, bottom-left, or none when the host draws its own button (see README).
        'position' => 'bottom-right',
        'primary_color' => '#0f766e',
        'label' => null,
        'logo_url' => env('SUPPORT_LOGO_URL'),
        'locale' => null, // null follows the application's language
        // Where dates are read. Null: the host application timezone.
        'timezone' => env('SUPPORT_TIMEZONE'),
    ],
];
