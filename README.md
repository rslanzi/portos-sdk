# rslanzi/saas-support-sdk

Widget di assistenza e client server-side per collegare un'applicazione Laravel al Support Desk. Il browser parla solo con il SaaS: il SaaS parla con l'Hub.

## Requisiti

PHP 8.3+, Laravel 13, Livewire 4.

## Installazione

Il package non è pubblicato: si installa da cartella (o da repository Git privato).

```bash
composer config repositories.support-sdk path ../support-sdk
composer require rslanzi/saas-support-sdk:@dev
php artisan vendor:publish --tag=support-config
```

```dotenv
SUPPORT_API_URL=https://support.example.test
SUPPORT_API_TOKEN=            # credenziale dell'installazione, solo sul server
SUPPORT_APP_VERSION=1.0.0
```

La credenziale si emette dal back office dell'Hub (Prodotti, installazione, nuova credenziale). Una per installazione e ambiente.

Nel layout, per gli utenti autenticati:

```blade
<livewire:support.widget />
{{-- oppure, con contesto diagnostico --}}
<livewire:support.widget module="invoices" :correlation-id="$requestId" />
```

Il layout deve caricare Livewire (incluso di default nelle pagine che hanno un componente).

## Identità senza tenant

Basta la configurazione predefinita: utente dal guard di default, con `name` ed `email`. L'identificativo è `getAuthIdentifier()`; deve restare stabile.

## Identità multi-tenant

```php
namespace App\Support;

use Rslanzi\SaasSupportSdk\Context\ExternalTenantContext;
use Rslanzi\SaasSupportSdk\Contracts\TenantContextResolver;

final class TenantResolver implements TenantContextResolver
{
    public function resolve(): ?ExternalTenantContext
    {
        $user = auth()->user();
        $team = $user?->currentTeam;

        // Solo un tenant di cui l'utente fa davvero parte; mai un ID preso dalla richiesta.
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
'tenancy_required' => true,   // senza tenant risolto, tutto negato
'route_middleware' => ['web', 'auth', 'tenant'],
```

Se la tenancy dipende da un middleware (sottodominio, parametro di rotta), va registrato anche per le richieste di Livewire, altrimenti le azioni del widget girano senza tenant:

```php
Livewire::addPersistentMiddleware([App\Http\Middleware\SetTenant::class]);
```

## Comportamento

- Il contesto è ricalcolato a ogni azione. Se cambia utente o tenant, bozza e ticket aperto vengono scartati.
- Hub non raggiungibile: la pagina del SaaS funziona, il testo resta nel widget, il nuovo invio non duplica. Il contatore non letti si ferma per 60 secondi.
- Gli allegati passano dal SaaS (`/support/attachments/{id}`) e sono sempre scaricati, mai aperti nel browser.
- Caricamento file: valgono anche i limiti di upload di PHP e Livewire del SaaS (10 MiB per file).

## Personalizzazione

`config/support.php`: posizione, colore, etichetta, logo, lingua (`it`, `en`). Viste e testi: `--tag=support-views`, `--tag=support-lang`. Gli stili sono in linea con prefisso `ssw-`: con una Content Security Policy stretta vanno autorizzati.

## Rimozione

`SUPPORT_ENABLED=false` nasconde il widget. Per rimuoverlo: togliere il tag Blade e `composer remove`. Il package non crea tabelle.

## Sviluppo

```bash
composer install
composer check
```
