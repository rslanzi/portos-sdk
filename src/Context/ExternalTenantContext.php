<?php

declare(strict_types=1);

namespace Rslanzi\SaasSupportSdk\Context;

final readonly class ExternalTenantContext
{
    /** Set $canViewShared only for users the host allows to read the tenant's shared tickets. */
    public function __construct(
        public string $id,
        public ?string $name = null,
        public bool $canViewShared = false,
    ) {}
}
