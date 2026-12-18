<?php

declare(strict_types=1);

namespace Rslanzi\SaasSupportSdk\Tests\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/** Behaves like API v1 where the SDK depends on it: identity sync, scoping and idempotency. */
final class FakeHub
{
    /** @var list<Request> */
    public array $requests = [];

    /** @var array<string, true> */
    public array $identities = [];

    /** @var array<string, array<string, mixed>> */
    public array $tickets = [];

    /** @var array<string, array{hash: string, id: string}> */
    private array $keys = [];

    private int $uploads = 0;

    public bool $offline = false;

    public int $attempts = 0;

    public int $pageSize = 100;

    /** The next write succeeds on the Hub but its answer never arrives. */
    public bool $loseNextAnswer = false;

    public function install(): void
    {
        Http::fake(function (Request $request) {
            $this->attempts++;

            if ($this->offline) {
                throw new ConnectionException('offline');
            }

            $this->requests[] = $request;

            return $this->handle($request);
        });
    }

    public function count(string $method, string $path): int
    {
        return count(array_filter($this->requests, fn (Request $request): bool => $request->method() === $method
            && parse_url($request->url(), PHP_URL_PATH) === "/api/v1/{$path}"));
    }

    private function handle(Request $request): mixed
    {
        $path = mb_substr((string) parse_url($request->url(), PHP_URL_PATH), mb_strlen('/api/v1/'));
        $owner = ($request->header('X-Support-Tenant-Id')[0] ?? '-').'|'.$request->header('X-Support-User-Id')[0];
        $method = $request->method();

        if ($path === 'identity') {
            $this->identities[$owner] = true;

            return Http::response(null, 204);
        }

        if (! isset($this->identities[$owner])) {
            return $this->error(409, 'customers.identity_not_synced');
        }

        $mine = array_filter($this->tickets, fn (array $ticket): bool => $ticket['owner'] === $owner);

        if ($path === 'widget/config') {
            return Http::response(['data' => [
                'categories' => [['key' => 'bug_report', 'label' => 'Bug']],
                'tenant_sharing' => false,
                'attachments' => ['max_files' => 5, 'max_kilobytes' => 10240],
            ]]);
        }

        if ($path === 'uploads') {
            return Http::response(['data' => ['id' => 'upload'.++$this->uploads]], 201);
        }

        if ($path === 'tickets' && $method === 'GET') {
            return Http::response(['data' => array_values($mine), 'meta' => ['current_page' => 1, 'last_page' => 1]]);
        }

        if ($path === 'tickets') {
            return $this->once($request, $owner, function () use ($request, $owner): string {
                $id = 'T'.(count($this->tickets) + 1);
                $this->tickets[$id] = [
                    'id' => $id, 'owner' => $owner, 'reference' => "SD-{$id}", 'subject' => $request['subject'],
                    'state' => 'new', 'unread' => false, 'can_reply' => true, 'can_reopen' => false, 'last_activity_at' => '2026-12-18T10:00:00+00:00',
                    'messages' => [$this->message($request['message'])],
                ];

                return $id;
            });
        }

        if (str_starts_with($path, 'attachments/')) {
            return Http::response('file-content', 200, ['Content-Disposition' => 'attachment; filename=log.txt', 'Content-Type' => 'text/html']);
        }

        [, $id] = explode('/', $path);
        $action = explode('/', $path)[2] ?? null;

        if (! isset($mine[$id])) {
            return $this->error(404, 'not_found');
        }

        return match (true) {
            $action === 'messages' && $method === 'GET' => $this->pageOfMessages($request, $id),
            $action === 'messages' => $this->once($request, $owner, function () use ($request, $id): string {
                $this->tickets[$id]['messages'][] = $this->message($request['message']);

                return $id;
            }),
            $action === 'read' => Http::response(null, 204),
            default => Http::response(['data' => $this->tickets[$id]]),
        };
    }

    private function pageOfMessages(Request $request, string $id): mixed
    {
        $pages = array_chunk($this->tickets[$id]['messages'], $this->pageSize);
        $page = (int) ($request['page'] ?? 1);

        return Http::response(['data' => $pages[$page - 1] ?? [], 'meta' => ['current_page' => $page, 'last_page' => count($pages)]]);
    }

    private function once(Request $request, string $owner, \Closure $work): mixed
    {
        $key = $owner.'|'.$request->header('Idempotency-Key')[0];
        $hash = hash('sha256', $request->body());

        if (isset($this->keys[$key]) && $this->keys[$key]['hash'] !== $hash) {
            return $this->error(409, 'tickets.idempotency_conflict');
        }

        $this->keys[$key] ??= ['hash' => $hash, 'id' => $work()];

        if ($this->loseNextAnswer) {
            // Every automatic retry of this request is lost too.
            $this->offline = true;
            $this->loseNextAnswer = false;

            throw new ConnectionException('timeout');
        }

        return Http::response(['data' => $this->tickets[$this->keys[$key]['id']]], 201);
    }

    /** @return array<string, mixed> */
    private function message(string $body): array
    {
        return ['id' => uniqid(), 'author_kind' => 'customer', 'author_name' => 'Me', 'body' => $body, 'created_at' => '2026-12-18T10:00:00+00:00', 'attachments' => []];
    }

    private function error(int $status, string $code): mixed
    {
        return Http::response(['code' => $code, 'message' => $code, 'request_id' => 'r'], $status);
    }
}
