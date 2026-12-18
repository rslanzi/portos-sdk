<?php

declare(strict_types=1);

namespace Rslanzi\SaasSupportSdk\Context;

use Illuminate\Contracts\Auth\Factory;
use Rslanzi\SaasSupportSdk\Contracts\UserContextResolver;

/** Default resolver: the default guard, with `name` and `email` attributes. */
final readonly class AuthUserContextResolver implements UserContextResolver
{
    public function __construct(private Factory $auth) {}

    public function resolve(): ExternalUserContext
    {
        $user = $this->auth->guard()->user() ?? throw new ContextUnavailableException('No authenticated user.');
        $attribute = fn (string $name): ?string => is_string($value = data_get($user, $name)) && $value !== '' ? $value : null;
        $id = (string) $user->getAuthIdentifier();

        return new ExternalUserContext($id, $attribute('name') ?? $id, $attribute('email'));
    }
}
