# rslanzi/portos-sdk

Support widget and server-side client that connect a Laravel application to Portos. The browser talks only to your SaaS: your SaaS talks to the Hub.

## Requirements

PHP 8.3+, Laravel 13, Livewire 4.

## Installation

The package is not published yet: install it from a folder (or a Git repository).

```bash
composer config repositories.portos-sdk path ../portos-sdk
composer require rslanzi/portos-sdk:@dev
php artisan vendor:publish --tag=support-config
```

```dotenv
SUPPORT_API_URL=https://support.example.test
SUPPORT_API_TOKEN=""          # installation credential, server only; quoted because it contains "|"
SUPPORT_APP_VERSION=1.0.0
```

Issue the credential from the Hub back office (Products, installation, new credential). One per installation and environment.

In production `SUPPORT_API_URL` must use `https`: over plain `http` nothing is sent and the widget reports support as unreachable.

In the layout, for authenticated users:

```blade
<livewire:support.widget />
{{-- or, with diagnostic context --}}
<livewire:support.widget module="invoices" :correlation-id="$requestId" />
```

The layout must load Livewire (included by default on pages that have a component).

## Identity without tenants

The default configuration is enough: the user of the default guard, with `name` and `email`. The identifier is `getAuthIdentifier()`; it must stay stable.

If your users live on another guard, or have no `name` and `email` attributes, write your own resolver:

```php
namespace App\Support;

use Rslanzi\PortosSdk\Context\ContextUnavailableException;
use Rslanzi\PortosSdk\Context\ExternalUserContext;
use Rslanzi\PortosSdk\Contracts\UserContextResolver;

final class UserResolver implements UserContextResolver
{
    public function resolve(): ExternalUserContext
    {
        $member = auth('members')->user()
            ?? throw new ContextUnavailableException('No authenticated member.');

        return new ExternalUserContext(
            id: (string) $member->getKey(),   // stable, never the email
            name: $member->full_name,
            email: $member->contact_email,
        );
    }
}
```

```php
// config/support.php
'user_resolver' => App\Support\UserResolver::class,
'route_middleware' => ['web', 'auth:members'],
```

## Multi-tenant identity

```php
namespace App\Support;

use Rslanzi\PortosSdk\Context\ExternalTenantContext;
use Rslanzi\PortosSdk\Contracts\TenantContextResolver;

final class TenantResolver implements TenantContextResolver
{
    public function resolve(): ?ExternalTenantContext
    {
        $user = auth()->user();
        $team = $user?->currentTeam;

        // Only a tenant the user really belongs to; never an ID taken from the request.
        if ($team === null || ! $user->belongsToTeam($team)) {
            return null;
        }

        return new ExternalTenantContext(
            id: (string) $team->getKey(),
            name: $team->name,
            canViewShared: $user->can('viewCompanyTickets', $team),
        );
    }
}
```

```php
// config/support.php
'tenant_resolver' => App\Support\TenantResolver::class,
'tenancy_required' => true,   // without a resolved tenant, everything is denied
'route_middleware' => ['web', 'auth', 'tenant'],
```

If tenancy depends on a middleware (subdomain, route parameter), register it for Livewire requests too, otherwise the widget actions run without a tenant:

```php
Livewire::addPersistentMiddleware([App\Http\Middleware\SetTenant::class]);
```

## Behaviour

- The context is recomputed on every action. If the user or tenant changes, the draft and the open ticket are discarded.
- Hub unreachable: the SaaS page works, the text stays in the widget, sending again does not duplicate. The unread counter pauses for 60 seconds.
- The unread counter looks only at the first page of tickets (the 25 most recently active).
- Attachments go through the SaaS (`/support/attachments/{id}`) and are always downloaded, never opened in the browser.
- Attachments: up to 5 per message, 10 MiB each, PDF, PNG, JPEG or TXT. The SaaS's PHP and Livewire upload limits apply too.

## Customisation

`config/support.php`:

| Key | Default | Meaning |
| --- | --- | --- |
| `widget.position` | `bottom-right` | `bottom-right`, `bottom-left` or `none` |
| `widget.primary_color`, `widget.label`, `widget.logo_url` | teal, none, `SUPPORT_LOGO_URL` | appearance |
| `widget.locale` | application's language | `it` or `en` |
| `widget.timezone` | `SUPPORT_TIMEZONE`, else the application's | time zone for dates |
| `timeout`, `connect_timeout` | 8, 3 seconds | calls to the Hub |
| `retries`, `retry_delay_ms` | 2, 200 ms | only for requests that are safe to repeat |

To change views or texts, publish them:

```bash
php artisan vendor:publish --tag=support-views
php artisan vendor:publish --tag=support-lang
```

Styles are inline with the `ssw-` prefix: a strict Content Security Policy must allow them.

### Your own button

With `'position' => 'none'` the floating button disappears. Keep the component in the layout, once; your application's button opens it with an event and receives the number of unread replies:

```blade
<button type="button"
    x-data="{ unread: 0 }"
    x-on:support-unread.window="unread = $event.detail.count"
    x-on:click="Livewire.dispatch('support-open')">
    Support <span x-show="unread" x-text="'(' + unread + ')'"></span>
</button>
```

If the button sits in a dialog or modal panel, close it before opening support, otherwise it covers it.

## Removal

`SUPPORT_ENABLED=false` hides the widget. To remove it: delete the Blade tag and run `composer remove`. The package creates no tables.

## Development

```bash
composer install
composer check
```

See [CONTRIBUTING.md](CONTRIBUTING.md). Report vulnerabilities privately as described in [SECURITY.md](SECURITY.md).

## License

[MIT](LICENSE).
