<?php

declare(strict_types=1);

namespace Rslanzi\SaasSupportSdk\Tests\Support;

use Rslanzi\SaasSupportSdk\Context\ExternalTenantContext;
use Rslanzi\SaasSupportSdk\Contracts\TenantContextResolver;

final class CurrentTenantResolver implements TenantContextResolver
{
    public static ?string $tenantId = null;

    public static bool $canViewShared = false;

    public function resolve(): ?ExternalTenantContext
    {
        return self::$tenantId === null ? null : new ExternalTenantContext(self::$tenantId, 'Acme', self::$canViewShared);
    }
}
