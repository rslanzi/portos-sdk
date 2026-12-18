<?php

declare(strict_types=1);

namespace Rslanzi\SaasSupportSdk\Context;

final readonly class ExternalUserContext
{
    /** $id must be a stable identifier of the host application, never the email. */
    public function __construct(
        public string $id,
        public string $name,
        public ?string $email = null,
    ) {}
}
