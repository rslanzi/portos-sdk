<?php

declare(strict_types=1);

namespace Rslanzi\SaasSupportSdk\Context;

final readonly class SupportContext
{
    public function __construct(
        public ExternalUserContext $user,
        public ?ExternalTenantContext $tenant = null,
    ) {}

    /** Changes when the user or the tenant does; safe to keep in the page. */
    public function fingerprint(): string
    {
        return hash_hmac('sha256', (string) json_encode([$this->user->id, $this->tenant?->id]), (string) config('app.key'));
    }
}
