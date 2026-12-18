<?php

declare(strict_types=1);

namespace Rslanzi\SaasSupportSdk\Context;

use Illuminate\Contracts\Container\Container;
use Rslanzi\SaasSupportSdk\Contracts\TenantContextResolver;
use Rslanzi\SaasSupportSdk\Contracts\UserContextResolver;

/** Resolved again on every call: a tenant switch or a sign out takes effect immediately. */
final readonly class ContextResolver
{
    public function __construct(private Container $container) {}

    /** @throws ContextUnavailableException */
    public function resolve(): SupportContext
    {
        $users = $this->container->make((string) config('support.user_resolver'));
        $tenants = $this->container->make((string) config('support.tenant_resolver'));

        if (! $users instanceof UserContextResolver || ! $tenants instanceof TenantContextResolver) {
            throw new ContextUnavailableException('The configured resolvers do not implement the SDK contracts.');
        }

        $user = $users->resolve();
        $tenant = $tenants->resolve();

        if ($tenant === null && config('support.tenancy_required')) {
            throw new ContextUnavailableException('A tenant is required and none was resolved.');
        }

        return new SupportContext($user, $tenant);
    }
}
