<?php

declare(strict_types=1);

namespace Rslanzi\SaasSupportSdk\Contracts;

use Rslanzi\SaasSupportSdk\Context\ExternalTenantContext;

/** Tells the tenant the signed in user is currently authorized on, from the host's tenancy. */
interface TenantContextResolver
{
    /** Null when there is no tenant. Never read the tenant from request input. */
    public function resolve(): ?ExternalTenantContext;
}
