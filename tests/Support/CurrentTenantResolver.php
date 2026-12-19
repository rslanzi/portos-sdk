<?php

declare(strict_types=1);

namespace Rslanzi\PortosSdk\Tests\Support;

use Rslanzi\PortosSdk\Context\ExternalTenantContext;
use Rslanzi\PortosSdk\Contracts\TenantContextResolver;

final class CurrentTenantResolver implements TenantContextResolver
{
    public static ?string $tenantId = null;

    public static bool $canViewShared = false;

    public function resolve(): ?ExternalTenantContext
    {
        return self::$tenantId === null ? null : new ExternalTenantContext(self::$tenantId, 'Acme', self::$canViewShared);
    }
}
