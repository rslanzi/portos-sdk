<?php

declare(strict_types=1);

namespace Rslanzi\SaasSupportSdk\Http;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Rslanzi\SaasSupportSdk\Context\SupportContext;
use Rslanzi\SaasSupportSdk\Http\Exceptions\HubRejectedException;
use Rslanzi\SaasSupportSdk\Http\Exceptions\HubUnavailableException;

/**
 * Server side client of the Support Desk API v1. The credential never leaves this class.
 *
 * Only requests that are safe to repeat are retried: reads, the identity sync and writes with an idempotency key.
 */
final readonly class SupportClient
{
    public function __construct(private Factory $http) {}

    public function sync(SupportContext $context): void
    {
        $this->send($context, fn (PendingRequest $request): Response => $request->put('identity', [
            'name' => $context->user->name,
            'email' => $context->user->email,
            'tenant_name' => $context->tenant?->name,
        ]));
    }

    /** @return array<string, mixed> */
    public function widgetConfig(SupportContext $context): array
    {
        return $this->data($this->send($context, fn (PendingRequest $request): Response => $request->get('widget/config')));
    }

    /** @return array{data: list<array<string, mixed>>, meta: array<string, mixed>} */
    public function tickets(SupportContext $context, ?string $search = null, ?string $state = null, int $page = 1): array
    {
        $query = array_filter(['q' => $search, 'filter' => array_filter(['state' => $state]), 'page' => $page]);

        return $this->page($this->send($context, fn (PendingRequest $request): Response => $request->get('tickets', $query)));
    }

    /**
     * First page without retries, for work done while the host page loads.
     *
     * @return array{data: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public function ticketsOnce(SupportContext $context): array
    {
        return $this->page($this->send($context, fn (PendingRequest $request): Response => $request->get('tickets'), retry: false));
    }

    /** @return array<string, mixed> */
    public function ticket(SupportContext $context, string $ticketId): array
    {
        $path = 'tickets/'.$this->id($ticketId);

        return $this->data($this->send($context, fn (PendingRequest $request): Response => $request->get($path)));
    }

    /** @return array{data: list<array<string, mixed>>, meta: array<string, mixed>} */
    public function messages(SupportContext $context, string $ticketId, int $page = 1): array
    {
        $path = 'tickets/'.$this->id($ticketId).'/messages';

        return $this->page($this->send($context, fn (PendingRequest $request): Response => $request->get($path, ['page' => $page, 'per_page' => 100])));
    }

    /**
     * @param  array<string, mixed>  $ticket
     * @return array<string, mixed>
     */
    public function createTicket(SupportContext $context, array $ticket, string $idempotencyKey): array
    {
        return $this->data($this->send($context, fn (PendingRequest $request): Response => $request
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->post('tickets', $ticket)));
    }

    /** @param list<string> $uploadIds */
    public function reply(SupportContext $context, string $ticketId, string $message, array $uploadIds, string $idempotencyKey): void
    {
        $path = 'tickets/'.$this->id($ticketId).'/messages';

        $this->send($context, fn (PendingRequest $request): Response => $request
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->post($path, ['message' => $message, 'upload_ids' => $uploadIds]));
    }

    public function reopen(SupportContext $context, string $ticketId): void
    {
        $path = 'tickets/'.$this->id($ticketId).'/reopen';

        $this->send($context, fn (PendingRequest $request): Response => $request->post($path), retry: false);
    }

    public function markRead(SupportContext $context, string $ticketId): void
    {
        $path = 'tickets/'.$this->id($ticketId).'/read';

        $this->send($context, fn (PendingRequest $request): Response => $request->post($path));
    }

    public function upload(SupportContext $context, UploadedFile $file): string
    {
        $data = $this->data($this->send($context, fn (PendingRequest $request): Response => $request
            ->attach('file', (string) $file->get(), $file->getClientOriginalName())
            ->post('uploads'), retry: false));

        return (string) ($data['id'] ?? '');
    }

    public function download(SupportContext $context, string $attachmentId): Response
    {
        $path = 'attachments/'.$this->id($attachmentId).'/download';

        return $this->send($context, fn (PendingRequest $request): Response => $request->get($path));
    }

    /** Ids come from the browser: anything but letters and digits could reach another endpoint. */
    private function id(string $id): string
    {
        if (preg_match('/^[A-Za-z0-9]{1,40}$/', $id) !== 1) {
            throw new HubRejectedException(404, 'not_found');
        }

        return $id;
    }

    /** @param Closure(PendingRequest): Response $call */
    private function send(SupportContext $context, Closure $call, bool $retry = true): Response
    {
        $response = $this->attempt($context, $call, $retry ? (int) config('support.retries') : 0);

        if ($response->status() === 409 && $response->json('code') === 'customers.identity_not_synced') {
            $this->sync($context);
            $response = $this->attempt($context, $call, 0);
        }

        if ($response->serverError() || $response->status() === 429) {
            throw new HubUnavailableException("Support Desk answered {$response->status()}.");
        }

        if (! $response->successful()) {
            $errors = $response->json('errors');

            throw new HubRejectedException($response->status(), (string) $response->json('code'), is_array($errors) ? $errors : []);
        }

        return $response;
    }

    /** @param Closure(PendingRequest): Response $call */
    private function attempt(SupportContext $context, Closure $call, int $retries): Response
    {
        for ($attempt = 0; ; $attempt++) {
            try {
                $response = $call($this->request($context));

                if (! $response->serverError() || $attempt >= $retries) {
                    return $response;
                }
            } catch (ConnectionException $exception) {
                if ($attempt >= $retries) {
                    throw new HubUnavailableException('Support Desk cannot be reached.', previous: $exception);
                }
            }

            $delay = (int) config('support.retry_delay_ms');
            usleep(($delay * (2 ** $attempt) + random_int(0, $delay)) * 1000);
        }
    }

    private function request(SupportContext $context): PendingRequest
    {
        $url = rtrim((string) config('support.api_url'), '/');

        if (app()->isProduction() && ! str_starts_with($url, 'https://')) {
            throw new HubUnavailableException('SUPPORT_API_URL must use https in production.');
        }

        return $this->http
            ->baseUrl("{$url}/api/v1")
            ->withToken((string) config('support.api_token'))
            ->acceptJson()
            ->timeout((int) config('support.timeout'))
            ->connectTimeout((int) config('support.connect_timeout'))
            ->withOptions(['allow_redirects' => false])
            ->withHeaders(array_filter([
                'X-Support-User-Id' => $context->user->id,
                'X-Support-Tenant-Id' => $context->tenant?->id,
                'X-Support-Tenant-View' => $context->tenant?->canViewShared === true ? '1' : null,
            ], fn (?string $value): bool => $value !== null));
    }

    /** @return array<string, mixed> */
    private function data(Response $response): array
    {
        $data = $response->json('data');

        return is_array($data) ? $data : throw new HubUnavailableException('Unexpected answer from Support Desk.');
    }

    /** @return array{data: list<array<string, mixed>>, meta: array<string, mixed>} */
    private function page(Response $response): array
    {
        $body = $response->json();

        if (! is_array($body) || ! is_array($body['data'] ?? null)) {
            throw new HubUnavailableException('Unexpected answer from Support Desk.');
        }

        return ['data' => array_values($body['data']), 'meta' => is_array($body['meta'] ?? null) ? $body['meta'] : []];
    }
}
