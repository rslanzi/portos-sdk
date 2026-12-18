<?php

declare(strict_types=1);

namespace Rslanzi\SaasSupportSdk\Contracts;

use Rslanzi\SaasSupportSdk\Context\ContextUnavailableException;
use Rslanzi\SaasSupportSdk\Context\ExternalUserContext;

/** Tells who is signed in to the host application, from its own guard. */
interface UserContextResolver
{
    /** @throws ContextUnavailableException when nobody is signed in */
    public function resolve(): ExternalUserContext;
}
