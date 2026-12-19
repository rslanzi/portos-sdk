<?php

declare(strict_types=1);

namespace Rslanzi\PortosSdk\Livewire;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;
use Rslanzi\PortosSdk\Context\ContextResolver;
use Rslanzi\PortosSdk\Context\ContextUnavailableException;
use Rslanzi\PortosSdk\Context\SupportContext;
use Rslanzi\PortosSdk\Http\Exceptions\HubRejectedException;
use Rslanzi\PortosSdk\Http\Exceptions\HubUnavailableException;
use Rslanzi\PortosSdk\Http\Exceptions\SupportException;
use Rslanzi\PortosSdk\Http\SupportClient;

/**
 * The support drawer. Ticket data is fetched at every render and never stored in the component;
 * the context is resolved at every action and compared with the one the draft was written in.
 */
final class Widget extends Component
{
    use WithFileUploads;

    private const string HUB_DOWN = 'support.hub_down';

    /** 100 messages per page. */
    private const int MAX_MESSAGE_PAGES = 20;

    #[Locked]
    public bool $enabled = false;

    public bool $open = false;

    #[Locked]
    public string $screen = 'list';

    #[Locked]
    public ?string $ticketId = null;

    public string $search = '';

    public string $stateFilter = '';

    public int $page = 1;

    public string $category = '';

    public string $subject = '';

    public string $body = '';

    public string $impact = '';

    public bool $shared = false;

    public string $reply = '';

    /** @var array<int, mixed> */
    public array $files = [];

    #[Locked]
    public int $unread = 0;

    #[Locked]
    public string $notice = '';

    /** @var array<string, string> temporary file name => Hub upload id, so a retry sends the same request */
    #[Locked]
    public array $uploaded = [];

    #[Locked]
    public string $draftKey = '';

    #[Locked]
    public string $fingerprint = '';

    /** @var array<string, string> */
    #[Locked]
    public array $diagnostics = [];

    public function mount(?string $module = null, ?string $correlationId = null): void
    {
        $context = $this->resolveContext();

        if ($context === null) {
            return;
        }

        $this->enabled = true;
        $this->fingerprint = $context->fingerprint();
        $this->draftKey = (string) Str::uuid();
        // Route name or path only: never the query string, which may hold personal data.
        $this->diagnostics = array_filter([
            'route' => Str::limit(request()->route()?->getName() ?? '/'.ltrim(request()->path(), '/'), 190, ''),
            'module' => Str::limit((string) $module, 100, ''),
            'correlation_id' => Str::limit((string) $correlationId, 100, ''),
            'app_version' => Str::limit((string) config('support.app_version'), 50, ''),
        ]);
    }

    /** Also opened by the host application, with `Livewire.dispatch('support-open')`. */
    #[On('support-open')]
    public function openPanel(): void
    {
        if (! $this->enabled) {
            return;
        }

        $this->open = true;
        $this->attempt(fn (SupportContext $context, SupportClient $client) => $client->sync($context));
    }

    public function close(): void
    {
        $this->open = false;
    }

    public function showList(): void
    {
        $this->go('list');
    }

    public function newTicket(): void
    {
        $this->go('new');
    }

    public function showTicket(string $ticketId): void
    {
        $this->attempt(function (SupportContext $context, SupportClient $client) use ($ticketId): void {
            $client->markRead($context, $ticketId);
            $this->go('ticket');
            $this->ticketId = $ticketId;
        });
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedStateFilter(): void
    {
        $this->page = 1;
    }

    public function createTicket(): void
    {
        $this->attempt(function (SupportContext $context, SupportClient $client): void {
            $this->validate([
                'category' => ['required', 'string'],
                'subject' => ['required', 'string', 'max:200'],
                'body' => ['required', 'string', 'max:10000'],
                'impact' => ['in:,low,medium,high'],
                ...$this->fileRules(),
            ], $this->validationMessages(), $this->fieldNames());

            $ticket = $client->createTicket($context, [
                'category' => $this->category,
                'subject' => $this->subject,
                'message' => $this->body,
                'impact' => $this->impact ?: null,
                'visibility' => $this->shared ? 'tenant' : 'private',
                'upload_ids' => $this->uploadFiles($context, $client),
                'context' => $this->diagnostics,
            ], $this->draftKey);

            $this->resetDraft();
            $this->go('ticket');
            $this->ticketId = (string) $ticket['id'];
        });
    }

    public function sendReply(): void
    {
        $this->attempt(function (SupportContext $context, SupportClient $client): void {
            if ($this->ticketId === null) {
                return;
            }

            $this->validate(['reply' => ['required', 'string', 'max:10000'], ...$this->fileRules()], $this->validationMessages(), $this->fieldNames());
            $client->reply($context, $this->ticketId, $this->reply, $this->uploadFiles($context, $client), $this->draftKey);
            $this->resetDraft();
        });
    }

    public function reopen(): void
    {
        $this->attempt(function (SupportContext $context, SupportClient $client): void {
            if ($this->ticketId !== null) {
                $client->reopen($context, $this->ticketId);
            }
        });
    }

    /** Called after the page has loaded, so a slow or absent Hub never delays the host. */
    public function refreshUnread(): void
    {
        $context = $this->enabled ? $this->resolveContext() : null;

        // Runs on every page of the host: a Hub that is down must not keep its workers busy.
        if ($context === null || Cache::has(self::HUB_DOWN)) {
            return;
        }

        try {
            $this->unread = count(array_filter(app(SupportClient::class)->ticketsOnce($context)['data'], fn (array $ticket): bool => (bool) $ticket['unread']));
            // For a button the host draws itself.
            $this->dispatch('support-unread', count: $this->unread);
        } catch (SupportException $exception) {
            if ($exception instanceof HubUnavailableException) {
                Cache::put(self::HUB_DOWN, true, 60);
            }

            Log::warning('Portos unread count failed', ['reason' => $exception->getMessage()]);
        }
    }

    public function render(): View
    {
        $data = ['tickets' => null, 'ticket' => null, 'messages' => [], 'config' => null];

        if ($this->enabled && $this->open) {
            $this->attempt(function (SupportContext $context, SupportClient $client) use (&$data): void {
                if ($this->screen === 'list') {
                    $data['tickets'] = $client->tickets($context, $this->search ?: null, $this->stateFilter ?: null, max(1, $this->page));
                }

                if ($this->screen === 'new') {
                    $data['config'] = $client->widgetConfig($context);
                }

                if ($this->screen === 'ticket' && $this->ticketId !== null) {
                    $data['ticket'] = $client->ticket($context, $this->ticketId);
                    $data['messages'] = $this->conversation($context, $client, $this->ticketId);
                }
            }, rendering: true);
        }

        return view('support::widget', [...$data, 'locale' => $this->locale()]);
    }

    /** @return list<array<string, mixed>> */
    private function conversation(SupportContext $context, SupportClient $client, string $ticketId): array
    {
        $messages = [];
        $page = 1;

        do {
            $result = $client->messages($context, $ticketId, $page);
            $messages = [...$messages, ...$result['data']];
        } while ($page++ < min((int) ($result['meta']['last_page'] ?? 1), self::MAX_MESSAGE_PAGES));

        return $messages;
    }

    private function go(string $screen): void
    {
        if ($screen !== $this->screen) {
            $this->resetDraft();
        }

        $this->screen = $screen;
        $this->ticketId = null;
        $this->resetErrorBag();
    }

    private function resetDraft(): void
    {
        $this->reset('category', 'subject', 'body', 'impact', 'shared', 'reply', 'files', 'uploaded');
        $this->draftKey = (string) Str::uuid();
    }

    private function resolveContext(): ?SupportContext
    {
        if (! config('support.enabled') || blank(config('support.api_url')) || blank(config('support.api_token'))) {
            return null;
        }

        try {
            return app(ContextResolver::class)->resolve();
        } catch (ContextUnavailableException $exception) {
            Log::debug('Support widget hidden', ['reason' => $exception->getMessage()]);

            return null;
        }
    }

    /** @param Closure(SupportContext, SupportClient): mixed $work */
    private function attempt(Closure $work, bool $rendering = false): void
    {
        if (! $rendering) {
            $this->notice = '';
        }

        $context = $this->enabled ? $this->resolveContext() : null;

        if ($context === null) {
            $this->enabled = false;

            return;
        }

        if (! hash_equals($this->fingerprint, $context->fingerprint())) {
            $this->resetDraft();
            $this->screen = 'list';
            $this->ticketId = null;
            $this->search = '';
            $this->unread = 0;
            $this->fingerprint = $context->fingerprint();
            $this->notice = 'Your context changed: the previous view was closed.';

            // The pending action belonged to the previous user or tenant.
            if (! $rendering) {
                return;
            }
        }

        try {
            $work($context, app(SupportClient::class));
        } catch (HubRejectedException $exception) {
            $this->explain($exception);
        } catch (SupportException $exception) {
            Log::warning('Portos unavailable', ['reason' => $exception->getMessage()]);
            $this->notice = 'Support is temporarily unreachable. Your text is kept: try again shortly.';
        }
    }

    private function explain(HubRejectedException $exception): void
    {
        if ($exception->errorCode === 'tickets.idempotency_conflict') {
            $this->go('list');
            $this->resetDraft();
            $this->notice = 'Your previous attempt had already been received. Check the list before sending again.';

            return;
        }

        if ($exception->errorCode === 'tickets.invalid_upload') {
            $this->uploaded = [];
        }

        $fields = ['message' => $this->screen === 'new' ? 'body' : 'reply', 'subject' => 'subject', 'category' => 'category', 'file' => 'files'];

        foreach ($exception->errors as $field => $messages) {
            $this->addError($fields[$field] ?? 'files', $messages[0] ?? '');
        }

        $this->notice = match ($exception->status) {
            403 => 'This action is not allowed.',
            404 => 'Not found.',
            409 => 'The ticket changed in the meantime.',
            default => 'The request was not accepted. Check the fields and try again.',
        };
    }

    /**
     * The widget speaks its own language, whatever the locale of the host.
     *
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'required' => $this->translate('Fill in the :attribute field.'),
            'max' => $this->translate('The :attribute field is too long or too large.'),
            'mimes' => $this->translate('Only PDF, PNG, JPEG and TXT files are accepted.'),
            'file' => $this->translate('The file could not be uploaded.'),
            'in' => $this->translate('Choose one of the listed values.'),
        ];
    }

    /** @return array<string, string> */
    private function fieldNames(): array
    {
        return array_map($this->translate(...), [
            'category' => 'Category',
            'subject' => 'Subject',
            'body' => 'Description',
            'impact' => 'Impact',
            'reply' => 'Your answer',
            'files' => 'Attachments',
            'files.*' => 'Attachments',
        ]);
    }

    private function translate(string $key): string
    {
        $text = __("support::widget.{$key}", [], $this->locale());

        return is_string($text) ? $text : $key;
    }

    /** @return array<string, list<string>> */
    private function fileRules(): array
    {
        return [
            'files' => ['array', 'max:5'],
            'files.*' => ['file', 'max:10240', 'mimes:pdf,png,jpg,jpeg,txt'],
        ];
    }

    /** @return list<string> */
    private function uploadFiles(SupportContext $context, SupportClient $client): array
    {
        $ids = [];

        foreach ($this->files as $file) {
            if ($file instanceof UploadedFile) {
                $ids[] = $this->uploaded[$file->getFilename()] ??= $client->upload($context, $file);
            }
        }

        return $ids;
    }

    private function locale(): string
    {
        return (string) (config('support.widget.locale') ?: app()->getLocale());
    }
}
