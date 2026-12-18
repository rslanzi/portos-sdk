<?php

declare(strict_types=1);

use Rslanzi\SaasSupportSdk\Context\ContextResolver;
use Rslanzi\SaasSupportSdk\Context\ContextUnavailableException;
use Rslanzi\SaasSupportSdk\Http\Exceptions\HubRejectedException;
use Rslanzi\SaasSupportSdk\Http\Exceptions\HubUnavailableException;
use Rslanzi\SaasSupportSdk\Http\SupportClient;

beforeEach(function (): void {
    $this->signIn('7');
    $this->context = fn () => app(ContextResolver::class)->resolve();
    $this->client = fn (): SupportClient => app(SupportClient::class);
});

it('sends credential and server side context, syncing an unknown user once', function (): void {
    ($this->client)()->tickets(($this->context)());

    $request = $this->hub->requests[array_key_last($this->hub->requests)];
    expect($request->header('Authorization'))->toBe(['Bearer secret-token'])
        ->and($request->header('X-Support-User-Id'))->toBe(['7'])
        ->and($request->hasHeader('X-Support-Tenant-Id'))->toBeFalse()
        ->and($this->hub->count('PUT', 'identity'))->toBe(1);
});

it('sends the tenant and the permission of the host', function (): void {
    $this->useTenant('acme', canViewShared: true);

    ($this->client)()->tickets(($this->context)());

    $request = $this->hub->requests[array_key_last($this->hub->requests)];
    expect($request->header('X-Support-Tenant-Id'))->toBe(['acme'])->and($request->header('X-Support-Tenant-View'))->toBe(['1']);
});

it('denies everything when a required tenant cannot be resolved', function (): void {
    config(['support.tenancy_required' => true]);

    ($this->context)();
})->throws(ContextUnavailableException::class);

it('denies a guest', function (): void {
    auth()->logout();

    ($this->context)();
})->throws(ContextUnavailableException::class);

it('reports an unreachable Hub after retrying', function (): void {
    $this->hub->offline = true;

    ($this->client)()->tickets(($this->context)());
})->throws(HubUnavailableException::class);

it('never lets an id from the browser reach another endpoint', function (string $id): void {
    expect(fn () => ($this->client)()->ticket(($this->context)(), $id))->toThrow(HubRejectedException::class);
    expect($this->hub->requests)->toBe([]);
})->with(['../identity', 'a/b', 'a?x=1', '']);

it('refuses a plain http Hub in production', function (): void {
    config(['support.api_url' => 'http://hub.test']);
    app()->detectEnvironment(fn (): string => 'production');

    ($this->client)()->tickets(($this->context)());
})->throws(HubUnavailableException::class);
