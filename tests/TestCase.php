<?php

declare(strict_types=1);

namespace Rslanzi\PortosSdk\Tests;

use Illuminate\Auth\GenericUser;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Testbench;
use Rslanzi\PortosSdk\SupportServiceProvider;
use Rslanzi\PortosSdk\Tests\Support\CurrentTenantResolver;
use Rslanzi\PortosSdk\Tests\Support\FakeHub;

abstract class TestCase extends Testbench
{
    public FakeHub $hub;

    protected function setUp(): void
    {
        parent::setUp();

        CurrentTenantResolver::$tenantId = null;
        CurrentTenantResolver::$canViewShared = false;
        $this->hub = new FakeHub;
        $this->hub->install();
    }

    protected function getPackageProviders($app): array
    {
        return [LivewireServiceProvider::class, SupportServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('support.api_url', 'https://hub.test');
        $app['config']->set('support.api_token', 'secret-token');
        $app['config']->set('support.retry_delay_ms', 0);
        $app['config']->set('support.widget.locale', 'it');
    }

    public function signIn(string $id = '1'): GenericUser
    {
        $user = new GenericUser(['id' => $id, 'name' => "User {$id}", 'email' => "u{$id}@example.test", 'remember_token' => null]);
        $this->actingAs($user);

        return $user;
    }

    /** A multi-tenant host: the tenant comes from the application, never from the request. */
    public function useTenant(string $tenantId, bool $canViewShared = false): void
    {
        config(['support.tenant_resolver' => CurrentTenantResolver::class, 'support.tenancy_required' => true]);
        CurrentTenantResolver::$tenantId = $tenantId;
        CurrentTenantResolver::$canViewShared = $canViewShared;
    }
}
