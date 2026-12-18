<?php

declare(strict_types=1);

namespace Rslanzi\SaasSupportSdk\Context;

use Rslanzi\SaasSupportSdk\Contracts\TenantContextResolver;

/** Default for applications without tenants. */
final class NullTenantContextResolver implements TenantContextResolver
{
    public function resolve(): ?ExternalTenantContext
    {
        return null;
    }
}
