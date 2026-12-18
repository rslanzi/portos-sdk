<?php

declare(strict_types=1);

namespace Rslanzi\SaasSupportSdk\Http\Exceptions;

/** The Hub understood the request and refused it. */
final class HubRejectedException extends SupportException
{
    /** @param array<string, list<string>> $errors */
    public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        public readonly array $errors = [],
    ) {
        parent::__construct("Support Desk refused the request: {$status} {$errorCode}");
    }
}
